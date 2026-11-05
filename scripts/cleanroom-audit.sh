#!/usr/bin/env bash
# Clean room audit: fails when the code base contains names of third party commercial
# themes, en dashes, external asset URLs or tracking snippets.
set -uo pipefail
cd "$(dirname "$0")/.."
status=0
fail() { echo "FAIL: $1"; status=1; }

# Names of commercial themes and their vendors must not appear anywhere (case insensitive).
# The list is stored base64 encoded so that the audit script itself stays clean.
names=$(echo 'ZWR1bXkKY29jb29uCnRyb3ZlCmNyZWF0aXZlaXRlbQp0aGVtZWZvcmVzdAplbnZhdG8K' | base64 -d)
while read -r n; do
    [ -z "$n" ] && continue
    if grep -rniI --exclude-dir=.git --exclude-dir=dist --exclude-dir=node_modules -- "$n" . >/dev/null; then
        fail "forbidden name found: $(echo "$n" | cut -c1-2)***"
    fi
done <<< "$names"

# No en dash in texts, strings or docs.
dash=$(printf '\342\200\223')
if grep -rnI --exclude-dir=.git --exclude-dir=dist -- "$dash" . ; then fail "en dash found"; fi

# No external CDNs or font services in shipped code.
if grep -rnIE --exclude-dir=.git --exclude-dir=dist --exclude-dir=docs --include=*.{php,mustache,scss,js,css} \
    'fonts\.googleapis|fonts\.gstatic|cdn\.jsdelivr|unpkg\.com|cdnjs\.|googletagmanager|google-analytics' . ; then
    fail "external CDN or tracking URL found"
fi

# Every PHP file carries the Learnteq copyright (except language string files, which carry it too).
while IFS= read -r f; do
    grep -q '@copyright  2026 Learnteq UG (haftungsbeschränkt)' "$f" || fail "missing copyright header: $f"
done < <(find theme local blocks tiny -name '*.php' 2>/dev/null)

[ $status -eq 0 ] && echo "Clean room audit passed."
exit $status
