#!/usr/bin/env bash
# Release check: all five test types before a production release (docs/VERSIONING.de.md, rule 7).
# Runs against a test site and writes the QA report docs/qa/QA-<release>.de.md.
#
# Required environment:
#   MOODLE_DIR       Moodle root of the test site (the directory with phpunit.xml and vendor/)
#   LYRA_QA_CONFIG   QA config of that site (see tests/qa/config.example.json)
#   LYRA_QA_ADMIN_PASSWORD, LYRA_QA_STUDENT_PASSWORD, LYRA_QA_TEACHER_PASSWORD
# Optional:
#   BEHAT_CONFIG     behat.yml of the test site: runs the Lyra acceptance tests without JavaScript locally
#   REPORT           report file (default docs/qa/QA-<release>.de.md)
#   CI_RUN           GitHub Actions run id of the full matrix for this commit (integration evidence)
#
# Exit code 1 if any check fails. The report lists every check, also the failed ones.
#
# @copyright 2026 Learnteq UG (haftungsbeschränkt)
# @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
set -uo pipefail
cd "$(dirname "$0")/.."
repo=$(pwd)
: "${MOODLE_DIR:?MOODLE_DIR missing}" "${LYRA_QA_CONFIG:?LYRA_QA_CONFIG missing}"

release=$(sed -n "s/.*->release *= *'\([^']*\)'.*/\1/p" theme/lyra/version.php)
suffix=""
# Before the version bump the changelog starts with "## Unreleased" and names the planned version: pre-release check.
if [ "$(grep -m1 '^## ' CHANGES.md)" = "## Unreleased" ]; then
    planned=$(sed -n '/^## Unreleased/,/^## [0-9]/s/^Planned as \([^ ]*\) .*/\1/p' CHANGES.md | head -1)
    release="${planned:-$release}"
    suffix="-vorab"
fi
report=${REPORT:-docs/qa/QA-${release}${suffix}.de.md}
work=$(mktemp -d)
export LYRA_QA_SHOTS="$work/shots"
mkdir -p "$LYRA_QA_SHOTS"
mkdir -p "$(dirname "$report")"
rows=()
details=()
failed=0

# record <type> <check> <status 0|1> <summary> [detail file]
record() {
    local mark="bestanden"
    if [ "$3" != 0 ]; then mark="**fehlgeschlagen**"; failed=$((failed + 1)); fi
    rows+=("| $1 | $2 | $mark | $4 |")
    if [ "$3" != 0 ] && [ -n "${5:-}" ] && [ -s "$5" ]; then
        details+=("### $2" "" '```' "$(grep -vE '^OK ' "$5" | tail -25)" '```' "")
    fi
    echo "[$mark] $1 / $2: $4"
}

# 1. Unit tests: every Lyra PHPUnit suite of the test site.
for suite in $(grep -o 'testsuite name="[a-z_]*lyra_testsuite"' "$MOODLE_DIR/phpunit.xml" | cut -d'"' -f2); do
    (cd "$MOODLE_DIR" && vendor/bin/phpunit --testsuite "$suite") > "$work/$suite.txt" 2>&1
    status=$?
    summary=$(grep -E '^OK \(|^Tests: ' "$work/$suite.txt" | tail -1)
    record "Unit" "PHPUnit $suite" "$status" "${summary:-keine Ausgabe}" "$work/$suite.txt"
done

# 2. Integration: acceptance tests (Behat) locally without JavaScript, and the full CI matrix.
if [ -n "${BEHAT_CONFIG:-}" ]; then
    (cd "$MOODLE_DIR" && vendor/bin/behat --config "$BEHAT_CONFIG" --format=progress \
        --tags='@local_lyra&&~@javascript,@theme_lyra&&~@javascript,@block_lyra&&~@javascript') > "$work/behat.txt" 2>&1
    status=$?
    record "Integration" "Behat (Lyra, ohne JavaScript)" "$status" "$(grep -E '^[0-9]+ scenarios' "$work/behat.txt" | tail -1)" "$work/behat.txt"
fi
if [ -n "${CI_RUN:-}" ] && command -v gh >/dev/null; then
    jobs=$(gh run view "$CI_RUN" --json jobs --jq '[.jobs[] | .conclusion] | group_by(.) | map("\(.[0]): \(length)") | join(", ")' 2>&1)
    concl=$(gh run view "$CI_RUN" --json conclusion --jq .conclusion 2>&1)
    record "Integration" "Volle CI-Matrix (Lauf $CI_RUN)" "$([ "$concl" = success ] && echo 0 || echo 1)" "$jobs"
fi

# 3. to 5.: browser suites against the test site.
qa() { # qa <type> <check> <script> [args]
    local type=$1 check=$2 script=$3; shift 3
    qacount=$((qacount + 1))
    local out="$work/qa$qacount.txt"
    (cd tests/qa && node "$script" "$@") > "$out" 2>&1
    local status=$?
    local summary
    summary=$(grep -E 'violations|Prüfungen' "$out" | tail -1)
    if [ -z "$summary" ]; then
        summary="$(grep -c '^OK' "$out") Abläufe in Ordnung, $(grep -cE '^  ' "$out") Befunde"
    fi
    record "$type" "$check" "$status" "${summary//|/\\|}" "$out"
}
qacount=0
qa "End-to-End" "Barrierefreiheit (axe, hell und dunkel)" axe.js "$work/axe.json"
qa "End-to-End" "Barrierefreiheit (axe, Handybreite)" axe.js --mobile
qa "End-to-End" "Tastaturbedienung" keyboard.js "$work/keyboard.json"
qa "End-to-End" "Kernabläufe Lernende, Lehrende und Builder" e2e.js "$work/e2e.json"
qa "End-to-End" "Speichern in Builder und Customizer" editor-save.js
qa "Performance" "Budget (CSS, Schriften, Antwortzeit, keine externen Anfragen)" budget.js "$work/budget.json"
(cd tests/qa && node load.js "$work/load.json") > "$work/load.txt" 2>&1
status=$?
record "Performance" "Lasttest" "$status" "$(grep -c '"errors":0' "$work/load.txt") Seiten ohne Fehler" "$work/load.txt"
qa "Sicherheit" "Zugriffsrechte und Eingaben" security.js "$work/security.json"
scripts/cleanroom-audit.sh > "$work/cleanroom.txt" 2>&1
record "Sicherheit" "Clean-Room-Audit" "$?" "$(tail -1 "$work/cleanroom.txt")" "$work/cleanroom.txt"
if (cd "$work" && cp "$repo/tests/qa/package.json" . && npm i --package-lock-only --ignore-scripts -q >/dev/null 2>&1 \
        && npm audit --audit-level=low > audit.txt 2>&1); then
    record "Sicherheit" "Abhängigkeiten (npm audit)" 0 "$(tail -1 "$work/audit.txt")"
else
    record "Sicherheit" "Abhängigkeiten (npm audit)" 1 "$(tail -1 "$work/audit.txt" 2>/dev/null)" "$work/audit.txt"
fi

# Report.
moodle=$(sed -n "s/.*\$release *= *'\([^']*\)'.*/\1/p" "$MOODLE_DIR"/version.php "$MOODLE_DIR"/public/version.php 2>/dev/null | head -1)
{
    echo "# QA-Bericht Lyra $release${suffix:+ (Vorabprüfung vor der Versionserhöhung)}"
    echo
    echo "Erzeugt von \`scripts/release-check.sh\` am $(date '+%d.%m.%Y %H:%M') gegen die Testsite $(node -e "console.log(require('$LYRA_QA_CONFIG').base)") (Moodle $moodle, PHP $(php -r 'echo PHP_VERSION;')), Stand $(git rev-parse --short HEAD) auf \`$(git rev-parse --abbrev-ref HEAD)\`."
    echo
    if [ "$failed" = 0 ]; then
        echo "**Ergebnis: alle Prüfungen bestanden.** Das Release darf veröffentlicht werden (Regel 7 in \`docs/VERSIONING.de.md\`)."
    else
        echo "**Ergebnis: $failed Prüfung(en) fehlgeschlagen.** Kein Release, bis die Befunde behoben und alle Prüfungen erneut bestanden sind."
    fi
    echo
    echo "| Testart | Prüfung | Ergebnis | Zusammenfassung |"
    echo "|---|---|---|---|"
    printf '%s\n' "${rows[@]}"
    echo
    if [ ${#details[@]} -gt 0 ]; then
        echo "## Befunde"
        echo
        printf '%s\n' "${details[@]}"
    fi
    if compgen -G "$LYRA_QA_SHOTS/*.png" >/dev/null; then
        shots="${report%.de.md}-bilder"
        mkdir -p "$shots"
        cp "$LYRA_QA_SHOTS"/*.png "$shots/"
        echo "Bildschirmfotos der fehlgeschlagenen Schritte: \`$shots\`"
    fi
} > "$report"
echo "Bericht: $report ($failed fehlgeschlagen)"
rm -rf "$work"
exit $((failed > 0))
