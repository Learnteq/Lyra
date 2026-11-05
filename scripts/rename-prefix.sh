#!/usr/bin/env bash
# Rename all Lyra components to the fallback prefix "ltlyra" (theme_ltlyra, local_ltlyra,
# block_ltlyra, tiny_ltlyra). Use only if the short names are taken in the plugin directory.
# Run on a clean working tree; review the diff before committing.
set -euo pipefail
cd "$(dirname "$0")/.."
new=${1:-ltlyra}
files=$(grep -rlE --exclude-dir=.git --exclude-dir=dist '(theme|local|block|tiny)_lyra|lyra/' . || true)
for f in $files; do
    sed -i -E "s/\b(theme|local|block|tiny)_lyra\b/\1_${new}/g; s#(theme|local|blocks|tiny)/lyra\b#\1/${new}#g; s#'lyra'#'${new}'#g" "$f"
done
for d in theme local blocks tiny; do
    [ -d "$d/lyra" ] && git mv "$d/lyra" "$d/${new}"
done
find . -path ./.git -prune -o -type f -name '*lyra*.php' -print | while read -r f; do
    git mv "$f" "${f//_lyra/_${new}}" 2>/dev/null || true
done
echo "Renamed to prefix ${new}. CSS class names (lyra-*) and token names (--lyra-*) are intentionally unchanged."
