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
package="$staging/mantis-kids-chat-php"
mkdir -p "$package/storage" "$root/dist"
if find "$module/public" "$module/src" -type l -print -quit | grep -q .; then
  echo "Release source contains a symlink" >&2
  exit 1
fi
cp -R "$module/public" "$module/src" "$package/"
cp "$module/README.md" "$module/architecture.md" "$module/operations.md" "$module/privacy-and-security.md" "$module/theming.md" "$package/"
cp "$module/storage/config.example.php" "$package/storage/"
find "$package" \( -name '.DS_Store' -o -name '.env' -o -name 'config.php' -o -name 'config.local.php' -o -name '*.sqlite*' -o -name '*.db' -o -name '*.log' -o -name '*.lock' \) -delete
archive="$root/dist/mantis-bat-kids-chat-php-v${version}.zip"
(cd "$staging" && zip -rq archive.zip mantis-kids-chat-php -x '*/.DS_Store')
mv "$staging/archive.zip" "$archive"
echo "Created $archive"
