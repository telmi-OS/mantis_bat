#!/usr/bin/env bash

set -euo pipefail

version="${1:-0.1.0}"
if ! [[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+([-+][A-Za-z0-9.-]+)?$ ]]; then
    echo "Expected a release version such as 0.1.0" >&2
    exit 1
fi

module="$(cd "$(dirname "$0")/.." && pwd)"
root="$(cd "$module/../../.." && pwd)"
staging="$(mktemp -d)"
trap 'rm -rf "$staging"' EXIT
package="$staging/crm-core-php"
mkdir -p "$package/storage" "$package/tests" "$root/dist"
cp -R "$module/public" "$module/src" "$package/"
cp "$module/README.md" "$module/CHANGELOG.md" "$package/"
cp "$module/storage/.htaccess" "$module/storage/.gitkeep" "$package/storage/"
cp -R "$module/tests/." "$package/tests/"
archive="$root/dist/mantis-bat-crm-core-php-v${version}.zip"
(cd "$staging" && zip -rq archive.zip crm-core-php -x '*/.DS_Store')
mv "$staging/archive.zip" "$archive"
echo "Created $archive"
