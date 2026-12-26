#!/usr/bin/env bash
# Builds an installable plugin zip at dist/igw-memory-usage-info-<version>.zip
# using the files tracked in git, minus everything listed in .distignore.
set -euo pipefail

SLUG="igw-memory-usage-info"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

VERSION="$(grep -m1 -E '^\s*\*\s*Version:' igw-memory.php | sed -E 's/.*Version:\s*//' | tr -d '[:space:]')"
STABLE="$(grep -m1 -E '^Stable tag:' readme.txt | sed -E 's/Stable tag:\s*//' | tr -d '[:space:]')"

if [ "$VERSION" != "$STABLE" ]; then
  echo "Version mismatch: igw-memory.php=$VERSION readme.txt Stable tag=$STABLE" >&2
  exit 1
fi

rm -rf build dist
mkdir -p "build/$SLUG" dist

git ls-files -z | while IFS= read -r -d '' f; do
  skip=0
  while IFS= read -r pattern; do
    [ -z "$pattern" ] && continue
    case "$f" in "$pattern"|"$pattern"/*) skip=1; break ;; esac
  done < .distignore
  if [ "$skip" -eq 0 ]; then
    mkdir -p "build/$SLUG/$(dirname "$f")"
    cp "$f" "build/$SLUG/$f"
  fi
done

(cd build && zip -qr "../dist/$SLUG-$VERSION.zip" "$SLUG")
echo "Built dist/$SLUG-$VERSION.zip"
