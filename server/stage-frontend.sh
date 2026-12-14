#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
test -s dist/vue/sunoboom-vue.js
test -s dist/vue/sunoboom-vue.css
out=server/storage/app/frontend
mkdir -p "$(dirname "$out")"
stage=$(mktemp -d "$(dirname "$out")/frontend-stage.XXXXXX")
trap 'rm -rf -- "$stage"' EXIT
while IFS= read -r -d '' file; do
  case "$file" in
    index.html|assets/*|core/*|data/*|src/*|*.js|*.css|*.json)
      case "$file" in */*) case "$file" in assets/*|core/*|data/*|src/*) ;; *) continue ;; esac ;; esac
      case "$file" in *.html|*.js|*.css|*.json|*.svg|*.png|*.jpg|*.jpeg|*.webp|*.gif|*.ico|*.woff|*.woff2|*.mp3|*.ogg|*.wav) ;; *) continue ;; esac
      install -D -m644 -- "$file" "$stage/$file"
      ;;
  esac
done < <(git ls-files -z)
install -D -m644 dist/vue/sunoboom-vue.js "$stage/dist/vue/sunoboom-vue.js"
install -D -m644 dist/vue/sunoboom-vue.css "$stage/dist/vue/sunoboom-vue.css"
test -s "$stage/index.html"
# Reuse the public wordmark embedded in the existing app; don't keep a second brand asset.
sed -nE 's~^const SUNOBOOM_LOGO_SRC="data:image/png;base64,([A-Za-z0-9+/=]+)";[[:space:]]*$~\1~p' "$stage/index.html" \
  | base64 -d > "$stage/brand-logo.png"
test -s "$stage/brand-logo.png"
chmod 755 "$stage"
if [[ -e "$out" ]]; then
  old=$(mktemp -d "$(dirname "$out")/frontend-old.XXXXXX")
  mv -- "$out" "$old/previous"
  if ! mv -- "$stage" "$out"; then
    mv -- "$old/previous" "$out"
    rmdir -- "$old"
    exit 1
  fi
  rm -rf -- "$old"
else
  mv -- "$stage" "$out"
fi
