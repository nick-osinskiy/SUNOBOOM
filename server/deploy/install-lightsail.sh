#!/usr/bin/env bash
# Installs SUNOBOOM on the owner's Ubuntu 24.04 Lightsail test instance.
# No AWS account changes. The app only serves logins over HTTPS.
set -euo pipefail
ip=${1:?Usage: bash install-lightsail.sh PUBLIC_IPV4}
python3 -c 'import ipaddress,sys; a=ipaddress.IPv4Address(sys.argv[1]); sys.exit(not a.is_global)' "$ip"
if [[ $EUID -eq 0 ]]; then echo 'Run as the ubuntu user, not root.' >&2; exit 1; fi
. /etc/os-release
[[ $ID == ubuntu && $VERSION_ID == 24.04 ]] || { echo 'Expected Ubuntu 24.04 LTS.' >&2; exit 1; }
token=$(curl -fsS --max-time 5 -X PUT -H 'X-aws-ec2-metadata-token-ttl-seconds: 60' http://169.254.169.254/latest/api/token)
reported_ip=$(curl -fsS --max-time 5 -H "X-aws-ec2-metadata-token: $token" http://169.254.169.254/latest/meta-data/public-ipv4)
unset token
[[ $reported_ip == "$ip" ]] || { echo "Lightsail reports $reported_ip, not $ip." >&2; exit 1; }

base=/srv/sunoboom-test
sha=c9eab894456962a60b819e31564d051c6a390a19
repo=https://github.com/nick-osinskiy/SUNOBOOM.git
cert=/etc/letsencrypt/live/sunoboom-test-ip
certbot=/opt/sunoboom-certbot/bin/certbot
challenge=/var/www/sunoboom-test-acme
sudo -n true || { echo 'The ubuntu account cannot run sudo -n without a password; no packages were installed.' >&2; exit 1; }
sudo -n apt-get -o DPkg::Lock::Timeout=180 update
sudo -n apt-get -o DPkg::Lock::Timeout=180 install -y --no-install-recommends \
  ca-certificates git nginx composer unzip python3-venv php8.3-cli php8.3-fpm \
  php8.3-mbstring php8.3-xml php8.3-curl php8.3-sqlite3

if [[ ! -e $base ]]; then
  sudo -n install -d -o "$(id -un)" -g "$(id -gn)" -m 0755 "$base"
fi
if [[ ! -d $base/.git ]]; then
  [[ -z $(ls -A "$base") ]] || { echo "$base is not empty; refusing to overwrite it." >&2; exit 1; }
  git -C "$base" init -q
  git -C "$base" remote add origin "$repo"
fi
[[ $(git -C "$base" remote get-url origin) == "$repo" ]] || { echo 'Unexpected git remote.' >&2; exit 1; }
git -C "$base" fetch --depth 1 origin "$sha"
git -C "$base" checkout --detach "$sha"
cd "$base/server"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
if [[ ! -e .env ]]; then
  (umask 027; sed "s|^APP_URL=.*|APP_URL=https://$ip|" .env.example > .env)
  php artisan key:generate --force
else
  grep -qxF "APP_URL=https://$ip" .env || { echo 'Existing .env has another APP_URL; left untouched.' >&2; exit 1; }
fi
sudo -n chgrp www-data .env
chmod 640 .env
# Keep the database and old data on reruns; recreate only the front-end snapshot.
sudo -n chown "$(id -u):$(id -g)" storage
sudo -n chmod u+rwx storage
if [[ -d storage/app ]]; then sudo -n chown -R "$(id -u):$(id -g)" storage/app; fi
sudo -n chown -R www-data:www-data database bootstrap/cache storage/framework storage/logs
sudo -n -u www-data touch database/database.sqlite
[[ -s "$base/dist/vue/sunoboom-vue.js" && -s "$base/dist/vue/sunoboom-vue.css" ]]
bash stage-frontend.sh
sudo -n chown -R www-data:www-data storage
sudo -n chmod -R o-rwx storage bootstrap/cache database
sudo -n -u www-data php artisan migrate --force
sudo -n systemctl enable --now php8.3-fpm nginx

sudo -n install -d -m 0755 "$challenge"
sudo -n tee /etc/nginx/sites-available/sunoboom-test-http >/dev/null <<NGINX
server {
    listen 80;
    server_name $ip;
    location ^~ /.well-known/acme-challenge/ { root $challenge; try_files \$uri =404; }
    location / { return 301 https://$ip\$request_uri; }
}
NGINX
sudo -n ln -sfn /etc/nginx/sites-available/sunoboom-test-http /etc/nginx/sites-enabled/sunoboom-test-http
sudo -n nginx -t
sudo -n systemctl reload nginx

if [[ ! -x $certbot ]]; then
  sudo -n python3 -m venv /opt/sunoboom-certbot
  sudo -n /opt/sunoboom-certbot/bin/pip install 'certbot>=5.4,<6'
fi
sudo -n "$certbot" certonly --non-interactive --agree-tos --register-unsafely-without-email --keep-until-expiring \
  --preferred-profile shortlived --webroot --webroot-path "$challenge" \
  --cert-name sunoboom-test-ip --ip-address "$ip" --deploy-hook 'systemctl reload nginx'
sudo -n tee /etc/nginx/sites-available/sunoboom-test-https >/dev/null <<NGINX
server {
    listen 443 ssl;
    server_name $ip;
    ssl_certificate $cert/fullchain.pem;
    ssl_certificate_key $cert/privkey.pem;
    root $base/server/public;
    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options DENY always;
    client_max_body_size 1m;
    location / { try_files \$uri /index.php?\$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root/index.php;
        fastcgi_param HTTPS on;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\. { deny all; }
    location ~ \.php$ { return 404; }
}
NGINX
sudo -n ln -sfn /etc/nginx/sites-available/sunoboom-test-https /etc/nginx/sites-enabled/sunoboom-test-https
if ! sudo -n nginx -t; then sudo -n unlink /etc/nginx/sites-enabled/sunoboom-test-https; exit 1; fi
sudo -n systemctl reload nginx
sudo -n tee /etc/systemd/system/sunoboom-cert-renew.service >/dev/null <<'UNIT'
[Unit]
Description=Renew the SUNOBOOM Test IP certificate
[Service]
Type=oneshot
ExecStart=/opt/sunoboom-certbot/bin/certbot renew --quiet --cert-name sunoboom-test-ip
UNIT
sudo -n tee /etc/systemd/system/sunoboom-cert-renew.timer >/dev/null <<'UNIT'
[Unit]
Description=Check the SUNOBOOM certificate twice a day
[Timer]
OnCalendar=*-*-* 03,15:00:00
RandomizedDelaySec=10min
Persistent=true
[Install]
WantedBy=timers.target
UNIT
sudo -n systemctl daemon-reload
sudo -n systemctl enable --now sunoboom-cert-renew.timer

curl_https() { curl --noproxy '*' --fail --silent --show-error --connect-to "$ip:443:127.0.0.1:443" "$@"; }
curl_https "https://$ip/login" | grep -F 'Запросить доступ'
curl_https "https://$ip/access-request" | grep -F 'Отправить заявку'
curl_https "https://$ip/brand/logo.png" | sudo -n cmp - storage/app/frontend/brand-logo.png
[[ $(curl_https -o /dev/null -w '%{http_code}' "https://$ip/SUNOBOOM/") == 302 ]]
echo "SUNOBOOM READY: https://$ip/login"
echo 'If it does not open from your computer, check TCP 443 (HTTPS) in Lightsail Networking.'
