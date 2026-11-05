<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_lyra\local;

/**
 * Visibility rules of a section: audience, roles, cohorts, languages and time window.
 *
 * Rules are combined with AND. Empty lists mean "no restriction".
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class visibility {
    /** @var string[] Audience values. */
    public const AUDIENCES = ['all', 'loggedin', 'guests'];

    /** @var array<int, int[]> Request cache: user id => role ids assigned anywhere. */
    private static array $roles = [];

    /**
     * Normalise visibility rules.
     *
     * @param mixed $raw Raw rules.
     * @return array Clean rules.
     */
    public static function normalise($raw): array {
        $raw = is_array($raw) ? $raw : [];
        $list = static function ($value, string $param): array {
            $value = is_array($value) ? $value : [];
            $clean = array_map(static fn($v) => clean_param($v, $param), $value);
            return array_values(array_unique(array_filter($clean, static fn($v) => $v !== '' && $v !== 0)));
        };
        return [
            'audience' => in_array($raw['audience'] ?? null, self::AUDIENCES, true) ? $raw['audience'] : 'all',
            'roles' => $list($raw['roles'] ?? [], PARAM_ALPHANUMEXT),
            'cohorts' => $list($raw['cohorts'] ?? [], PARAM_INT),
            // Format check only: a rule for a language that is not installed must not become "everybody".
            'langs' => array_values(array_unique(array_filter(
                is_array($raw['langs'] ?? null) ? array_map('strval', $raw['langs']) : [],
                static fn(string $lang): bool => (bool) preg_match('/^[a-z]{2,3}(_[a-z0-9]+)*$/', $lang)
            ))),
            'from' => max(0, (int) ($raw['from'] ?? 0)),
            'until' => max(0, (int) ($raw['until'] ?? 0)),
        ];
    }

    /**
     * Whether the current user sees a section.
     *
     * @param array $rules Normalised rules.
     * @param int|null $now Timestamp (for tests).
     * @return bool
     */
    public static function is_visible(array $rules, ?int $now = null): bool {
        global $USER, $DB;
        $now = $now ?? time();
        $loggedin = isloggedin() && !isguestuser();
        if (($rules['audience'] === 'loggedin' && !$loggedin) || ($rules['audience'] === 'guests' && $loggedin)) {
            return false;
        }
        if (($rules['from'] && $now < $rules['from']) || ($rules['until'] && $now > $rules['until'])) {
            return false;
        }
        if ($rules['langs'] && !in_array(current_language(), $rules['langs'], true)) {
            return false;
        }
        if ($rules['roles']) {
            if (!$loggedin) {
                return false;
            }
            if (!isset(self::$roles[$USER->id])) {
                self::$roles[$USER->id] = array_map('intval', $DB->get_fieldset_select(
                    'role_assignments',
                    'DISTINCT roleid',
                    'userid = ?',
                    [$USER->id]
                ));
            }
            [$insql, $params] = $DB->get_in_or_equal($rules['roles'], SQL_PARAMS_NAMED);
            $wanted = array_map('intval', $DB->get_fieldset_select('role', 'id', "shortname $insql", $params));
            $adminasmanager = is_siteadmin() && in_array('manager', $rules['roles'], true);
            if (!array_intersect($wanted, self::$roles[$USER->id]) && !$adminasmanager) {
                return false;
            }
        }
        if ($rules['cohorts']) {
            if (!$loggedin) {
                return false;
            }
            [$insql, $params] = $DB->get_in_or_equal($rules['cohorts'], SQL_PARAMS_NAMED);
            $params['userid'] = $USER->id;
            if (!$DB->record_exists_select('cohort_members', "userid = :userid AND cohortid $insql", $params)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether the rules depend on who is looking (used to keep caching correct).
     *
     * @param array $rules Normalised rules.
     * @return bool
     */
    public static function is_restricted(array $rules): bool {
        return $rules['audience'] !== 'all' || $rules['roles'] || $rules['cohorts'] || $rules['langs']
            || $rules['from'] || $rules['until'];
    }

    /**
     * Reset the request cache (tests).
     */
    public static function reset_caches(): void {
        self::$roles = [];
    }
}
