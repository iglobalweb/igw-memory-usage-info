#!/usr/bin/env bash
# Fails if a plugin zip contains anything other than WordPress install files.
# Usage: bin/verify-zip.sh dist/igw-memory-usage-info-2.4.zip
set -euo pipefail

SLUG="igw-memory-usage-info"
ZIP="$1"

# File types a WordPress plugin may ship. Add to this list deliberately.
ALLOWED_EXT='php|css|js|txt|png|jpg|jpeg|gif|svg|webp|ico|mo|po|pot|json|woff|woff2|ttf'

# Dev-only names that must never ship, even with an allowed extension.
DENIED='(^|/)(\.[^/]+|composer\.(json|lock)|package(-lock)?\.json|phpcs\.xml(\.dist)?|phpunit\.xml(\.dist)?|\.wp-env(\.override)?\.json|node_modules|tests?|bin|vendor/bin)(/|$)'

files="$(unzip -Z1 "$ZIP")"
status=0

while IFS= read -r f; do
  [ -z "$f" ] && continue
  case "$f" in
    "$SLUG/"|"$SLUG/"*/) continue ;;          # directories
    "$SLUG/"*) ;;
    *) echo "Outside $SLUG/ folder: $f"; status=1; continue ;;
  esac
  rel="${f#"$SLUG/"}"
  if [[ "$rel" =~ $DENIED ]]; then
    echo "Dev-only file in zip: $f"; status=1
  elif ! [[ "$rel" =~ \.($ALLOWED_EXT)$ ]]; then
    echo "Not a WordPress install file type: $f"; status=1
  fi
done <<< "$files"

for required in igw-memory.php readme.txt; do
  grep -qx "$SLUG/$required" <<< "$files" || { echo "Missing $SLUG/$required"; status=1; }
done

if [ "$status" -ne 0 ]; then
  echo "Zip check FAILED. Mark dev-only paths export-ignore in .gitattributes." >&2
  exit 1
fi

echo "Zip check passed:"
sed 's/^/  /' <<< "$files"
