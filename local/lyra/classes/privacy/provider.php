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
 * - Pages, revisions, course welcome messages and events record who changed them. On deletion the
 *   authorship is anonymised (set to 0) because the content belongs to the site or course.
 * - Daily activity counters (user context) and event invitations and responses (course context,
 *   the site course for site events) are personal data: exported and deleted completely.
 * - Pop-up and celebration preferences are exported as user preferences.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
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
        $collection->add_database_table('local_lyra_activity', [
            'userid' => 'privacy:metadata:local_lyra_activity:userid',
            'day' => 'privacy:metadata:local_lyra_activity:day',
            'hits' => 'privacy:metadata:local_lyra_activity:hits',
        ], 'privacy:metadata:local_lyra_activity');
        $collection->add_database_table('local_lyra_welcome', [
            'usermodified' => 'privacy:metadata:local_lyra_welcome:usermodified',
        ], 'privacy:metadata:local_lyra_welcome');
        $collection->add_database_table('local_lyra_event', [
            'usermodified' => 'privacy:metadata:local_lyra_event:usermodified',
        ], 'privacy:metadata:local_lyra_event');
        $collection->add_database_table('local_lyra_eventresponse', [
            'userid' => 'privacy:metadata:local_lyra_eventresponse:userid',
            'status' => 'privacy:metadata:local_lyra_eventresponse:status',
            'invitedby' => 'privacy:metadata:local_lyra_eventresponse:invitedby',
            'timemodified' => 'privacy:metadata:local_lyra_eventresponse:timemodified',
        ], 'privacy:metadata:local_lyra_eventresponse');
        $collection->add_database_table('local_lyra_formsub', [
            'userid' => 'privacy:metadata:local_lyra_formsub:userid',
            'data' => 'privacy:metadata:local_lyra_formsub:data',
            'timecreated' => 'privacy:metadata:local_lyra_formsub:timecreated',
        ], 'privacy:metadata:local_lyra_formsub');
        $collection->add_user_preference('local_lyra_popup_*', 'privacy:metadata:preference:popup');
        $collection->add_user_preference(\local_lyra\engagement\gamification::CELEBRATE, 'privacy:metadata:preference:celebrate');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:message');
        $collection->add_subsystem_link('core_calendar', [], 'privacy:metadata:calendar');
        $collection->add_subsystem_link('core_ai', [], 'privacy:metadata:ai');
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
        $list->add_from_sql("SELECT p.contextid FROM {local_lyra_page} p
                              JOIN {local_lyra_formsub} f ON f.pageid = p.id
                             WHERE f.userid = :u", ['u' => $userid]);
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx
                              JOIN {local_lyra_activity} a ON a.userid = ctx.instanceid
                             WHERE ctx.contextlevel = :level AND a.userid = :u", ['level' => CONTEXT_USER, 'u' => $userid]);
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx
                              JOIN {local_lyra_welcome} w ON w.courseid = ctx.instanceid AND ctx.contextlevel = :level
                             WHERE w.usermodified = :u", ['level' => CONTEXT_COURSE, 'u' => $userid]);
        $list->add_from_sql(
            "SELECT ctx.id FROM {context} ctx
                              JOIN {local_lyra_event} e ON e.courseid = ctx.instanceid AND ctx.contextlevel = :level
                         LEFT JOIN {local_lyra_eventresponse} r ON r.eventid = e.id
                             WHERE e.usermodified = :u1 OR r.userid = :u2 OR r.invitedby = :u3",
            ['level' => CONTEXT_COURSE, 'u1' => $userid, 'u2' => $userid, 'u3' => $userid]
        );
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
        $userlist->add_from_sql('userid', 'SELECT f.userid FROM {local_lyra_formsub} f
            JOIN {local_lyra_page} p ON p.id = f.pageid WHERE p.contextid = :contextid AND f.userid > 0', $params);
        $context = $userlist->get_context();
        if ($context instanceof \context_user) {
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {local_lyra_activity} WHERE userid = :userid',
                ['userid' => $context->instanceid]
            );
        }
        if ($context instanceof \context_course) {
            $params = ['courseid' => $context->instanceid];
            $userlist->add_from_sql(
                'usermodified',
                'SELECT usermodified FROM {local_lyra_welcome} WHERE courseid = :courseid',
                $params
            );
            $userlist->add_from_sql(
                'usermodified',
                'SELECT usermodified FROM {local_lyra_event} WHERE courseid = :courseid',
                $params
            );
            foreach (['userid', 'invitedby'] as $field) {
                $userlist->add_from_sql($field, "SELECT r.$field FROM {local_lyra_eventresponse} r
                    JOIN {local_lyra_event} e ON e.id = r.eventid WHERE e.courseid = :courseid", $params);
            }
        }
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
            self::export_personal($context, (int) $userid);
            $changed = self::changed_by($context, (int) $userid);
            if (!$revisions && !$changed) {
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
                (object) (['revisions' => $data] + $changed)
            );
        }
    }

    /**
     * Page settings, welcome messages and events that a user changed last in a context.
     *
     * @param \context $context Context.
     * @param int $userid User.
     * @return array
     */
    private static function changed_by(\context $context, int $userid): array {
        global $DB;
        $time = static fn($record) => transform::datetime($record->timemodified);
        $out = [];
        foreach ($DB->get_records('local_lyra_page', ['contextid' => $context->id, 'usermodified' => $userid]) as $page) {
            $out['pages'][] = ['page' => format_string($page->title), 'timemodified' => $time($page)];
        }
        if ($context instanceof \context_course) {
            $params = ['courseid' => $context->instanceid, 'usermodified' => $userid];
            foreach ($DB->get_records('local_lyra_welcome', $params) as $welcome) {
                $out['welcome'][] = ['title' => format_string((string) $welcome->title), 'timemodified' => $time($welcome)];
            }
            foreach ($DB->get_records('local_lyra_event', $params) as $event) {
                $out['events'][] = ['id' => (int) $event->id, 'timemodified' => $time($event)];
            }
        }
        return $out;
    }

    /**
     * Export activity counters and event responses of a user in a context.
     *
     * @param \context $context Context.
     * @param int $userid User.
     */
    private static function export_personal(\context $context, int $userid): void {
        global $DB;
        $submissions = $DB->get_records_sql("SELECT f.id, p.title, f.data, f.timecreated
              FROM {local_lyra_formsub} f JOIN {local_lyra_page} p ON p.id = f.pageid
             WHERE p.contextid = :contextid AND f.userid = :userid", ['contextid' => $context->id, 'userid' => $userid]);
        if ($submissions) {
            writer::with_context($context)->export_data(
                [get_string('privacy:path', 'local_lyra'), get_string('privacy:path:forms', 'local_lyra')],
                (object) ['submissions' => array_map(static fn($f) => [
                    'page' => format_string($f->title),
                    'answers' => json_decode($f->data, true),
                    'timecreated' => transform::datetime($f->timecreated),
                ], array_values($submissions))]
            );
        }
        if ($context instanceof \context_user && (int) $context->instanceid === $userid) {
            $days = $DB->get_records('local_lyra_activity', ['userid' => $userid], 'day ASC', 'day, hits');
            if ($days) {
                writer::with_context($context)->export_data(
                    [get_string('privacy:path', 'local_lyra'), get_string('privacy:path:activity', 'local_lyra')],
                    (object) ['days' => array_map(
                        static fn($d) => ['day' => $d->day, 'hits' => (int) $d->hits],
                        array_values($days)
                    )]
                );
            }
        }
        if ($context instanceof \context_course) {
            // The calendar entry may be gone while the response is still stored.
            $sql = "SELECT r.id, ev.name, ev.timestart, r.status, r.timemodified
                      FROM {local_lyra_eventresponse} r
                      JOIN {local_lyra_event} e ON e.id = r.eventid
                 LEFT JOIN {event} ev ON ev.id = e.calendareventid
                     WHERE e.courseid = :courseid AND ";
            $params = ['courseid' => $context->instanceid, 'userid' => $userid];
            $export = static fn($r) => [
                'event' => format_string((string) $r->name),
                'start' => $r->timestart ? transform::datetime($r->timestart) : '',
                'timemodified' => transform::datetime($r->timemodified),
            ];
            $data = [];
            foreach ($DB->get_records_sql($sql . 'r.userid = :userid', $params) as $r) {
                $data['responses'][] = $export($r) + ['status' => $r->status];
            }
            // Invitations the user sent, without the invited people and their answers.
            foreach ($DB->get_records_sql($sql . 'r.invitedby = :userid', $params) as $r) {
                $data['invitations'][] = $export($r);
            }
            if ($data) {
                writer::with_context($context)->export_data(
                    [get_string('privacy:path', 'local_lyra'), get_string('privacy:path:events', 'local_lyra')],
                    (object) $data
                );
            }
        }
    }

    /**
     * Export user preferences.
     *
     * @param int $userid User.
     */
    public static function export_user_preferences(int $userid): void {
        foreach (get_user_preferences(null, null, $userid) as $name => $value) {
            if (str_starts_with($name, 'local_lyra_popup_') || $name === \local_lyra\engagement\gamification::CELEBRATE) {
                writer::export_user_preference(
                    'local_lyra',
                    $name,
                    $value,
                    get_string(
                        str_starts_with($name, 'local_lyra_popup_') ? 'privacy:metadata:preference:popup'
                        : 'privacy:metadata:preference:celebrate',
                        'local_lyra'
                    )
                );
            }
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
            [$fsql, $fparams] = $DB->get_in_or_equal($pageids);
            $DB->delete_records_select('local_lyra_formsub', "pageid $fsql AND userid > 0", $fparams);
            $DB->set_field('local_lyra_page', 'usermodified', 0, ['contextid' => $context->id]);
            [$insql, $params] = $DB->get_in_or_equal($pageids);
            $DB->set_field_select('local_lyra_revision', 'usercreated', 0, "pageid $insql", $params);
            $DB->set_field_select('local_lyra_revision', 'note', '', "pageid $insql", $params);
        }
        if ($context instanceof \context_user) {
            $DB->delete_records('local_lyra_activity', ['userid' => $context->instanceid]);
        }
        if ($context instanceof \context_course) {
            $DB->set_field('local_lyra_welcome', 'usermodified', 0, ['courseid' => $context->instanceid]);
            $DB->set_field('local_lyra_event', 'usermodified', 0, ['courseid' => $context->instanceid]);
            $DB->delete_records_select(
                'local_lyra_eventresponse',
                'eventid IN (SELECT id FROM {local_lyra_event} WHERE courseid = ?)',
                [$context->instanceid]
            );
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
        foreach ($contextids as $contextid) {
            $context = \context::instance_by_id($contextid, IGNORE_MISSING);
            if ($context instanceof \context_user && in_array((int) $context->instanceid, array_map('intval', $userids), true)) {
                $DB->delete_records('local_lyra_activity', ['userid' => $context->instanceid]);
            }
            if ($context instanceof \context_course) {
                [$usql2, $uparams2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'v');
                $courseparams = ['courseid' => $context->instanceid];
                $DB->set_field_select(
                    'local_lyra_welcome',
                    'usermodified',
                    0,
                    "courseid = :courseid AND usermodified $usql2",
                    $courseparams + $uparams2
                );
                $DB->set_field_select(
                    'local_lyra_event',
                    'usermodified',
                    0,
                    "courseid = :courseid AND usermodified $usql2",
                    $courseparams + $uparams2
                );
                $eventsql = 'eventid IN (SELECT id FROM {local_lyra_event} WHERE courseid = :courseid)';
                $DB->delete_records_select('local_lyra_eventresponse', "$eventsql AND userid $usql2", $courseparams + $uparams2);
                $DB->set_field_select(
                    'local_lyra_eventresponse',
                    'invitedby',
                    0,
                    "$eventsql AND invitedby $usql2",
                    $courseparams + $uparams2
                );
            }
        }
        [$usql, $uparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
        [$csql, $cparams] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED, 'c');
        $DB->set_field_select('local_lyra_page', 'usermodified', 0, "usermodified $usql AND contextid $csql", $uparams + $cparams);
        $pageids = $DB->get_fieldset_select('local_lyra_page', 'id', "contextid $csql", $cparams);
        if ($pageids) {
            [$psql, $pparams] = $DB->get_in_or_equal($pageids, SQL_PARAMS_NAMED, 'p');
            $DB->delete_records_select('local_lyra_formsub', "userid $usql AND pageid $psql", $uparams + $pparams);
            $DB->execute(
                "UPDATE {local_lyra_revision} SET usercreated = 0, note = '' WHERE usercreated $usql AND pageid $psql",
                $uparams + $pparams
            );
        }
    }
}
