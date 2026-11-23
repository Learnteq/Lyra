#!/usr/bin/env bash
# Verify that all components share one release and one version number,
# that block_lyra depends on the same local_lyra version, that the release is
# an allowed step after the previous release in CHANGES.md (docs/VERSIONING.de.md),
# and, when a tag is given (v1.2.3 or v1.2.3-beta.1), that the release matches the tag.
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
if ! echo "$release" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+(-(alpha|beta|rc)\.[0-9]+(\.[0-9]+)?)?(\+moodle[0-9]+)?$'; then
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
# Release step: compare with the previous section of CHANGES.md.
# Pre-releases count up (beta.7 > beta.8, beta > rc.1). A stable release after
# pre-releases needs a release plan without open items. A new major version
# starts with a pre-release. A version is never released twice.
heading() { sed -n 's/^## \[\{0,1\}\([0-9][^] ]*\).*/\1/p' CHANGES.md | sed -n "${1}p"; }
split() { # release -> "major minor patch pretype prenum suffix"
    local r=$1 suffix="" pre="" num=0
    case "$r" in *+*) suffix=${r#*+}; r=${r%%+*};; esac
    case "$r" in *-*) pre=${r#*-}; r=${r%%-*}; num=${pre#*.}; pre=${pre%%.*};; esac
    echo "${r//./ } ${pre:-stable} $num ${suffix:-none}"
}
# Pre-release numbers count up by one: 9 -> 10, or in sub steps 9 -> 9.1 -> 9.2 (and 9.2 -> 10).
step_ok() { # previous number, new number
    local qa=${1%%.*} qb=0 a=${2%%.*} b=0
    case "$1" in *.*) qb=${1#*.};; esac
    case "$2" in *.*) b=${2#*.};; esac
    { [ "$a" -eq "$qa" ] && [ "$b" -eq $((qb + 1)) ]; } || { [ "$a" -eq $((qa + 1)) ] && [ "$2" = "$a" ]; }
}
rank() { case $1 in alpha) echo 1;; beta) echo 2;; rc) echo 3;; *) echo 4;; esac; }
prev=$(heading 2)
if [ "$(heading 1)" = "$release" ] && [ -n "$prev" ]; then
    read -r ma mi pa pt pn sx <<< "$(split "$release")"
    read -r qma qmi qpa qpt qpn qsx <<< "$(split "$prev")"
    kind=""
    [ "$sx" = "$qsx" ] || { echo "ERROR: suffix of $release differs from $prev"; fail=1; }
    if [ "$ma.$mi.$pa" = "$qma.$qmi.$qpa" ]; then
        if [ "$qpt" = stable ]; then
            echo "ERROR: $ma.$mi.$pa was already released stable ($prev)"; fail=1
        elif [ "$pt" = stable ]; then
            kind="stable release after pre-releases"
            plan="docs/RELEASE-PLAN-$ma.$mi.de.md"
            if [ ! -f "$plan" ]; then
                echo "ERROR: stable $release needs $plan"; fail=1
            elif open=$(awk '/^## 1\./{f=1;next} /^## /{f=0} f && /^\| M[0-9]/' "$plan" \
                | awk -F'|' '{c=$(NF-1); gsub(/^ +| +$/,"",c); if (c ~ /^offen/) print $2}' | tr -d ' ' | paste -sd, -) \
                && [ -n "$open" ]; then
                echo "ERROR: stable $release blocked, open items in $plan: $open (release a pre-release instead)"; fail=1
            fi
        elif [ "$pt" = "$qpt" ] && step_ok "$qpn" "$pn"; then
            kind="pre-release ($qpt.$qpn to $pt.$pn)"
        elif [ "$(rank "$pt")" -gt "$(rank "$qpt")" ] && [ "$pn" = 1 ]; then
            kind="pre-release ($qpt.$qpn to $pt.$pn)"
        else
            qa=${qpn%%.*}; qb=0; case "$qpn" in *.*) qb=${qpn#*.};; esac
            echo "ERROR: $release is no allowed step after $prev (next pre-release: $ma.$mi.$pa-$qpt.$qa.$((qb + 1)) or $ma.$mi.$pa-$qpt.$((qa + 1)))"; fail=1
        fi
    elif [ "$qpt" != stable ]; then
        echo "ERROR: $prev is a pre-release; finish $qma.$qmi.$qpa before starting $ma.$mi.$pa"; fail=1
    elif [ "$ma.$mi.$pa" = "$qma.$qmi.$((qpa + 1))" ]; then
        kind="patch release (bug fixes only)"
    elif [ "$ma.$mi.$pa" = "$qma.$((qmi + 1)).0" ]; then
        kind="minor release (new features, compatible)"
    elif [ "$ma.$mi.$pa" = "$((qma + 1)).0.0" ]; then
        kind="major release (incompatible changes)"
        [ "$pt" != stable ] || { echo "ERROR: major release $release must start with a pre-release (-beta.1)"; fail=1; }
    else
        echo "ERROR: $release skips a version after $prev"; fail=1
    fi
    # One release per week: the date of a new release is at least 7 days after the previous one.
    date_of() { awk -v r="$1" 'index($0, "## " r " (") == 1 || index($0, "## [" r "] (") == 1 {
        if (match($0, /\([0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]\)/)) { print substr($0, RSTART + 1, 10); exit } }' CHANGES.md; }
    d1=$(date_of "$release"); d0=$(date_of "$prev")
    if [ -n "$d1" ] && [ -n "$d0" ]; then
        days=$(( ($(date -ud "$d1" +%s) - $(date -ud "$d0" +%s)) / 86400 ))
        if [ "$days" -lt 7 ]; then
            echo "ERROR: one release per week: $release ($d1) is only $days days after $prev ($d0); earliest $(date -ud "$d0 +7 days" +%F)"; fail=1
        fi
    else
        echo "ERROR: CHANGES.md headings need a date: ## $release (YYYY-MM-DD)"; fail=1
    fi
    [ -n "$kind" ] && [ $fail = 0 ] && echo "Release type: $kind, after $prev"
fi
if [ "${1:-}" != "" ] && [ -n "${d1:-}" ] && [ "$(date -u +%F)" \< "$d1" ]; then
    echo "ERROR: $release is planned for $d1 (one release per week); publish it on or after that day"; fail=1
fi
if [ "${1:-}" != "" ] && [ "${1#v}" != "$release" ]; then
    echo "ERROR: tag $1 does not match release $release"; fail=1
fi
[ $fail = 0 ] && echo "OK: release $release, version $version"
exit $fail
