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

namespace local_lyra\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Invite people to a Lyra event: single users, a cohort or all course participants.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class invite_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $event = $this->_customdata['event'];
        $mform->addElement('hidden', 'id', $event->id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'action', 'invite');
        $mform->setType('action', PARAM_ALPHA);

        if ((int) $event->courseid === (int) SITEID) {
            $mform->addElement('autocomplete', 'userids', get_string('invite_users', 'local_lyra'), [], [
                'multiple' => true,
                'ajax' => 'core_user/form_user_selector',
                'valuehtmlcallback' => static fn($userid) => fullname(\core_user::get_user((int) $userid)),
            ]);
        } else {
            $context = \context_course::instance($event->courseid);
            $options = [];
            $users = get_enrolled_users($context, '', 0, 'u.*', 'u.lastname, u.firstname', 0, 1000, true);
            foreach (\local_lyra\engagement\events::in_my_groups((int) $event->courseid, array_keys($users)) as $userid) {
                $options[$userid] = fullname($users[$userid]);
            }
            $mform->addElement(
                'autocomplete',
                'userids',
                get_string('invite_users', 'local_lyra'),
                $options,
                ['multiple' => true]
            );
            $mform->addElement('advcheckbox', 'allparticipants', get_string('invite_allparticipants', 'local_lyra'));
        }
        $mform->setType('userids', PARAM_INT);

        $cohorts = [0 => get_string('none')];
        foreach (\cohort_get_available_cohorts($this->_customdata['context'], COHORT_ALL, 0, 0) as $cohort) {
            $cohorts[$cohort->id] = format_string($cohort->name);
        }
        if (count($cohorts) > 1) {
            $mform->addElement('select', 'cohortid', get_string('invite_cohort', 'local_lyra'), $cohorts);
        }
        $mform->setType('cohortid', PARAM_INT);
        $this->add_action_buttons(false, get_string('invite_send', 'local_lyra'));
    }
}
