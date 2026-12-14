#!/usr/bin/env bash
# A fast-forward update of the existing SQLite Lightsail test deployment.
set -euo pipefail
sha=${1:?Usage: bash update-lightsail.sh FULL_GIT_COMMIT}
[[ $sha =~ ^[0-9a-f]{40}$ ]] || { echo 'Invalid commit ID.' >&2; exit 1; }
base=/srv/sunoboom-test
database=$base/server/database/database.sqlite
repo=https://github.com/nick-osinskiy/SUNOBOOM.git
sgit() { sudo -n git -c safe.directory="$base" -C "$base" "$@"; }
test "$(sgit remote get-url origin)" = "$repo"
sudo -n test -f "$database"
sgit diff --quiet
sgit diff --cached --quiet
sgit fetch --no-tags origin "$sha"
test "$(sgit rev-parse FETCH_HEAD)" = "$sha"
sgit merge-base --is-ancestor HEAD "$sha"

# SQLite online snapshot; preserves the working database and existing sessions.
sudo -n install -d -m 0700 -o www-data -g www-data /var/backups/sunoboom-test
sudo -n -u www-data php -r '
    $database = new PDO("sqlite:".$argv[1]);
    $database->exec("PRAGMA busy_timeout = 5000");
    $name = "/var/backups/sunoboom-test/db-".gmdate("Ymd-His")."-".bin2hex(random_bytes(4)).".sqlite";
    $database->exec("VACUUM INTO ".$database->quote($name));
    chmod($name, 0600);
    echo "SQLite backup saved.\n";
' "$database"

sgit merge --ff-only "$sha"
cd "$base/server"
sudo -n -u www-data php artisan migrate --force
# Refresh only the static application snapshot (never the database or .env).
sudo -n -u www-data env GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0=safe.directory \
    GIT_CONFIG_VALUE_0="$base" bash "$base/server/stage-frontend.sh"
sudo -n -u www-data chmod -R o-rwx "$base/server/storage/app/frontend"
sudo -n -u www-data php artisan view:clear
sudo -n -u www-data php artisan route:clear
sudo -n systemctl reload php8.3-fpm
echo "SUNOBOOM UPDATED: $sha"
