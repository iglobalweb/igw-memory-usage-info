#!/usr/bin/env bash
# Builds an installable plugin zip at dist/igw-memory-usage-info-<version>.zip
#
# Uses `git archive`, so the zip holds exactly what GitHub's "Download ZIP"
# holds: committed files minus everything marked export-ignore in
# .gitattributes. Uncommitted changes are NOT included. Pass a ref
# (default HEAD) to build another commit or tag.
set -euo pipefail

SLUG="igw-memory-usage-info"
REF="${1:-HEAD}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

VERSION="$(git show "$REF:igw-memory.php" | grep -m1 -E '^\s*\*\s*Version:' | sed -E 's/.*Version:\s*//' | tr -d '[:space:]')"
STABLE="$(git show "$REF:readme.txt" | grep -m1 -E '^Stable tag:' | sed -E 's/Stable tag:\s*//' | tr -d '[:space:]')"

if [ "$VERSION" != "$STABLE" ]; then
  echo "Version mismatch: igw-memory.php=$VERSION readme.txt Stable tag=$STABLE" >&2
  exit 1
fi

if [ -n "$(git status --porcelain)" ]; then
  echo "Note: you have uncommitted changes; they are not in the zip." >&2
fi

mkdir -p dist
ZIP="dist/$SLUG-$VERSION.zip"
rm -f "$ZIP"
git archive --format=zip --prefix="$SLUG/" -o "$ZIP" "$REF"

bash bin/verify-zip.sh "$ZIP"
echo "Built $ZIP"
