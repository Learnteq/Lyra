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

namespace local_lyra\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of the Lyra builder.
 *
 * Pages and revisions record who changed them. On deletion the authorship is anonymised
 * (set to 0) because the content belongs to the site, not to the author. Form submissions
 * (Phase 4) will be added here with full export and deletion.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe stored data.
     *
     * @param collection $collection Collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_lyra_page', [
            'usermodified' => 'privacy:metadata:local_lyra_page:usermodified',
            'timemodified' => 'privacy:metadata:local_lyra_page:timemodified',
        ], 'privacy:metadata:local_lyra_page');
        $collection->add_database_table('local_lyra_revision', [
            'usercreated' => 'privacy:metadata:local_lyra_revision:usercreated',
            'timemodified' => 'privacy:metadata:local_lyra_revision:timemodified',
            'note' => 'privacy:metadata:local_lyra_revision:note',
        ], 'privacy:metadata:local_lyra_revision');
        return $collection;
    }

    /**
     * Contexts with data of a user.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql("SELECT DISTINCT p.contextid FROM {local_lyra_page} p
                              LEFT JOIN {local_lyra_revision} r ON r.pageid = p.id
                              WHERE p.usermodified = :u1 OR r.usercreated = :u2", ['u1' => $userid, 'u2' => $userid]);
        return $list;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist List.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $params = ['contextid' => $userlist->get_context()->id];
        $userlist->add_from_sql('usermodified', 'SELECT usermodified FROM {local_lyra_page} WHERE contextid = :contextid', $params);
        $userlist->add_from_sql('usercreated', 'SELECT r.usercreated FROM {local_lyra_revision} r
            JOIN {local_lyra_page} p ON p.id = r.pageid WHERE p.contextid = :contextid', $params);
    }

    /**
     * Export authorship data.
     *
     * @param approved_contextlist $contextlist Contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $revisions = $DB->get_records_sql("SELECT r.id, p.title, p.slug, r.status, r.note, r.timemodified
                FROM {local_lyra_revision} r JOIN {local_lyra_page} p ON p.id = r.pageid
                WHERE p.contextid = :contextid AND r.usercreated = :userid", ['contextid' => $context->id, 'userid' => $userid]);
            if (!$revisions) {
                continue;
            }
            $data = array_map(static fn($r) => [
                'page' => format_string($r->title),
                'slug' => $r->slug,
                'status' => $r->status,
                'note' => $r->note,
                'timemodified' => transform::datetime($r->timemodified),
            ], array_values($revisions));
            writer::with_context($context)->export_data(
                [get_string('privacy:path', 'local_lyra')],
                (object) ['revisions' => $data]
            );
        }
    }

    /**
     * Anonymise authorship in a context for all users.
     *
     * @param \context $context Context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        $pageids = $DB->get_fieldset_select('local_lyra_page', 'id', 'contextid = ?', [$context->id]);
        if ($pageids) {
            $DB->set_field('local_lyra_page', 'usermodified', 0, ['contextid' => $context->id]);
            [$insql, $params] = $DB->get_in_or_equal($pageids);
            $DB->set_field_select('local_lyra_revision', 'usercreated', 0, "pageid $insql", $params);
            $DB->set_field_select('local_lyra_revision', 'note', '', "pageid $insql", $params);
        }
    }

    /**
     * Anonymise authorship of one user.
     *
     * @param approved_contextlist $contextlist Contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        self::anonymise([$contextlist->get_user()->id], $contextlist->get_contextids());
    }

    /**
     * Anonymise authorship of several users in a context.
     *
     * @param approved_userlist $userlist Users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        self::anonymise($userlist->get_userids(), [$userlist->get_context()->id]);
    }

    /**
     * Anonymise authorship.
     *
     * @param int[] $userids Users.
     * @param int[] $contextids Contexts.
     */
    private static function anonymise(array $userids, array $contextids): void {
        global $DB;
        if (!$userids || !$contextids) {
            return;
        }
        [$usql, $uparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
        [$csql, $cparams] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED, 'c');
        $DB->set_field_select('local_lyra_page', 'usermodified', 0, "usermodified $usql AND contextid $csql", $uparams + $cparams);
        $pageids = $DB->get_fieldset_select('local_lyra_page', 'id', "contextid $csql", $cparams);
        if ($pageids) {
            [$psql, $pparams] = $DB->get_in_or_equal($pageids, SQL_PARAMS_NAMED, 'p');
            $DB->execute(
                "UPDATE {local_lyra_revision} SET usercreated = 0, note = '' WHERE usercreated $usql AND pageid $psql",
                $uparams + $pparams
            );
        }
    }
}
