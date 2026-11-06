#!/usr/bin/env bash
# Verify that all components share one release and one version number,
# that block_lyra depends on the same local_lyra version, and, when a tag
# is given (v1.2.3 or v1.2.3-beta.1), that the release matches the tag.
# Usage: scripts/check-versions.sh [tag]
set -euo pipefail
cd "$(dirname "$0")/.."
COMPONENTS=(theme/lyra local/lyra blocks/lyra tiny/lyra)
field() { sed -n "s/^\$plugin->$2 = '\{0,1\}\([^';]*\)'\{0,1\};/\1/p" "$1/version.php"; }
release=$(field theme/lyra release)
version=$(field theme/lyra version)
fail=0
for dir in "${COMPONENTS[@]}"; do
    r=$(field "$dir" release); v=$(field "$dir" version)
    [ "$r" = "$release" ] || { echo "ERROR: $dir release $r, expected $release"; fail=1; }
    [ "$v" = "$version" ] || { echo "ERROR: $dir version $v, expected $version"; fail=1; }
done
if ! grep -q "'local_lyra' => $version" blocks/lyra/version.php; then
    echo "ERROR: blocks/lyra must depend on local_lyra $version"; fail=1
fi
if ! echo "$release" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+(-(alpha|beta|rc)\.[0-9]+)?(\+moodle[0-9]+)?$'; then
    echo "ERROR: release $release is not semantic versioning"; fail=1
fi
case "$release" in
    *-alpha.*) want=MATURITY_ALPHA;; *-beta.*) want=MATURITY_BETA;;
    *-rc.*) want=MATURITY_RC;; *) want=MATURITY_STABLE;;
esac
for dir in "${COMPONENTS[@]}"; do
    grep -q "maturity = $want;" "$dir/version.php" || { echo "ERROR: $dir maturity must be $want"; fail=1; }
done
if ! grep -q "^## \[\{0,1\}$release" CHANGES.md; then
    echo "ERROR: CHANGES.md has no section for $release"; fail=1
fi
if [ "${1:-}" != "" ] && [ "${1#v}" != "$release" ]; then
    echo "ERROR: tag $1 does not match release $release"; fail=1
fi
[ $fail = 0 ] && echo "OK: release $release, version $version"
exit $fail
