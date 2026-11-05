#!/usr/bin/env bash
# Build installable ZIP files, one per component, into dist/.
# The ZIP root folder is the plugin folder name Moodle expects (lyra).
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p dist
declare -A COMPONENTS=([theme/lyra]=theme_lyra [local/lyra]=local_lyra [blocks/lyra]=block_lyra [tiny/lyra]=tiny_lyra)
for dir in "${!COMPONENTS[@]}"; do
    [ -d "$dir" ] || continue
    name=${COMPONENTS[$dir]}
    release=$(sed -n "s/^\$plugin->release = '\(.*\)';/\1/p" "$dir/version.php")
    tmp=$(mktemp -d)
    cp -a "$dir" "$tmp/lyra"
    rm -rf "$tmp/lyra/node_modules"
    (cd "$tmp" && zip -qr "$OLDPWD/dist/${name}-${release}.zip" lyra)
    rm -rf "$tmp"
    echo "dist/${name}-${release}.zip"
done
