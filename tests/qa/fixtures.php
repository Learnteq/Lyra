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

/**
 * Test data for the browser based QA suites, on a test site only (never on a production site).
 *
 * Creates (or reuses) a course (on a site without one), a learner and a teacher enrolled in it, a
 * published page from every template, an assignment with online text
 * submissions, an assignment with file submissions, a quiz with one question, a forum, a builder test page from the Studio template and
 * a published page with a form. Prints the ids as JSON for the QA config.
 *
 * Usage: php tests/qa/fixtures.php --moodle=/path/to/moodle [--course=2] [--cleanup]
 * With --cleanup the pages left by e2e.js (slug qa-e2e-...) are deleted.
 * Passwords come from LYRA_QA_STUDENT_PASSWORD and LYRA_QA_TEACHER_PASSWORD.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The Moodle path is a parameter, so the script works with any test site (config.php is required below).
// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
define('CLI_SCRIPT', true);

$options = getopt('', ['moodle:', 'course::', 'cleanup']);
if (empty($options['moodle']) || !is_readable($options['moodle'] . '/config.php')) {
    fwrite(STDERR, "Usage: php fixtures.php --moodle=/path/to/moodle [--course=2]\n");
    exit(2);
}
require($options['moodle'] . '/config.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/user/lib.php');

\core\session\manager::set_user(get_admin());
if (isset($options['cleanup'])) {
    $old = $DB->get_records_select('local_lyra_page', $DB->sql_like('slug', ':slug'), ['slug' => 'qa-e2e-%'], '', 'id');
    foreach ($old as $page) {
        \local_lyra\local\page_manager::delete((int) $page->id);
    }
    echo json_encode(['deleted' => count($old)]), "\n";
    exit(0);
}
$courseid = (int) ($options['course'] ?? $DB->get_field_select('course', 'MIN(id)', 'id <> ?', [SITEID]));
if (!$courseid) {
    // A fresh test site: one course with completion tracking.
    require_once($CFG->dirroot . '/course/lib.php');
    $courseid = (int) create_course((object) ['fullname' => 'QA Kurs', 'shortname' => 'QA101',
        'category' => (int) $DB->get_field_select('course_categories', 'MIN(id)', ''), 'enablecompletion' => 1,
        'summary' => 'Kurs für die QA-Prüfungen.', 'summaryformat' => FORMAT_HTML])->id;
}
$course = get_course($courseid);

/**
 * Create or reuse a user and enrol them in the course with a role.
 *
 * @param string $username Username.
 * @param string $passwordenv Environment variable with the password.
 * @param string $role Role shortname.
 * @param stdClass $course Course.
 * @return int User id.
 */
function lyra_qa_user(string $username, string $passwordenv, string $role, stdClass $course): int {
    global $DB, $CFG;
    $user = $DB->get_record('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id]);
    if (!$user) {
        $password = getenv($passwordenv);
        if (!$password) {
            fwrite(STDERR, "Missing $passwordenv for new user $username\n");
            exit(2);
        }
        $id = user_create_user((object) ['username' => $username, 'password' => $password, 'firstname' => 'QA',
            'lastname' => ucfirst($role), 'email' => $username . '@example.com', 'auth' => 'manual', 'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id]);
        $user = $DB->get_record('user', ['id' => $id]);
    }
    $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
    $roleid = $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST);
    enrol_get_plugin('manual')->enrol_user($instance, $user->id, $roleid);
    return (int) $user->id;
}

lyra_qa_user('student1', 'LYRA_QA_STUDENT_PASSWORD', 'student', $course);
lyra_qa_user('teacher1', 'LYRA_QA_TEACHER_PASSWORD', 'editingteacher', $course);

$page = $DB->get_record('local_lyra_page', ['slug' => 'qa-builder']);
$pageid = $page ? (int) $page->id : \local_lyra\local\presets::create_page('studio-startseite', 'qa-builder', 'QA Builder');

$formpage = $DB->get_record('local_lyra_page', ['slug' => 'qa-form']);
if ($formpage) {
    $formpageid = (int) $formpage->id;
} else {
    $formpageid = \local_lyra\local\page_manager::import(
        json_encode(['lyra' => 1, 'title' => 'QA Form', 'pagetype' => 'landing',
        'document' => ['schemaversion' => 1, 'sections' => [['type' => 'form', 'settings' => ['heading' => 'QA']]]]]),
        'qa-form',
        'QA Form'
    );
    \local_lyra\local\page_manager::publish($formpageid, 'QA');
}

/**
 * The data generator of the test framework (test sites only).
 *
 * @return testing_data_generator
 */
function lyra_qa_generator(): testing_data_generator {
    global $CFG;
    require_once($CFG->libdir . '/testing/generator/lib.php');
    if (!class_exists('testing_util')) {
        // Moodle 5.0: not autoloaded yet.
        require_once($CFG->libdir . '/phpunit/classes/util.php');
    }
    return testing_util::get_data_generator();
}

// A published page from every template (for example "kursstart" for the load and budget checks). On a site
// without a front page, the Learnteq template becomes the front page.
foreach (\local_lyra\local\presets::get_all() as $name => $preset) {
    if (!$DB->record_exists('local_lyra_page', ['slug' => $preset['slug'] ?? $name])) {
        $id = \local_lyra\local\presets::create_page($name);
        \local_lyra\local\page_manager::publish($id, 'QA');
        if ($name === 'learnteq-startseite' && !get_config('local_lyra', 'frontpageid')) {
            set_config('frontpageid', $id, 'local_lyra');
        }
    }
}

// Colour mode follows the device, so the dark pass of axe.js really sees dark pages (new sites start light only).
if ((int) $CFG->branch >= 503) {
    set_config('enablecolourmodes', 1, 'theme_boost');
    set_config('defaultcolourmode', 'auto', 'theme_boost');
} else {
    set_config('darkmodefallback', 'system', 'theme_lyra');
}

// Lyra features that are off on a new site but covered by the QA suites: the event pages (rights check of
// event_edit.php) and the ticker (keyboard check of its pause button). Existing ticker texts are kept.
set_config('eventsenabled', 1, 'local_lyra');
set_config('tickerenabled', 1, 'local_lyra');
foreach (['tickerguests', 'tickerinternal'] as $name) {
    if (!get_config('local_lyra', $name)) {
        set_config($name, "QA-Meldung eins\nQA-Meldung zwei", 'local_lyra');
    }
}

// An assignment the learner can submit to again on every run (online text, no draft step).
$submitcmid = $DB->get_field('course_modules', 'id', ['course' => $courseid, 'idnumber' => 'lyra-qa-submit']);
if (!$submitcmid) {
    $submitcmid = lyra_qa_generator()->create_module('assign', ['course' => $courseid,
        'name' => 'QA Abgabe', 'idnumber' => 'lyra-qa-submit', 'submissiondrafts' => 0,
        'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 0])->cmid;
}
// Feedback comments on, also for an assignment created by an earlier version of this script.
$feedback = ['assignment' => $DB->get_field('course_modules', 'instance', ['id' => $submitcmid]),
    'plugin' => 'comments', 'subtype' => 'assignfeedback', 'name' => 'enabled'];
if ($configid = $DB->get_field('assign_plugin_config', 'id', $feedback)) {
    $DB->set_field('assign_plugin_config', 'value', 1, ['id' => $configid]);
} else {
    $DB->insert_record('assign_plugin_config', $feedback + ['value' => 1]);
}

// A quiz with one true or false question (correct answer: true), unlimited attempts.
$quizcmid = $DB->get_field('course_modules', 'id', ['course' => $courseid, 'idnumber' => 'lyra-qa-quiz']);
if (!$quizcmid) {
    require_once($CFG->dirroot . '/mod/quiz/locallib.php');
    $quiz = lyra_qa_generator()->create_module('quiz', ['course' => $courseid, 'name' => 'QA Test',
        'idnumber' => 'lyra-qa-quiz', 'attempts' => 0, 'grade' => 10, 'sumgrades' => 1]);
    $context = context_module::instance($quiz->cmid);
    $category = lyra_qa_generator()->get_plugin_generator('core_question')->create_question_category(['contextid' => $context->id]);
    // Saved like the question form does (the question generator needs PHPUnit on Moodle 5.0).
    $empty = ['text' => '', 'format' => FORMAT_HTML];
    $question = question_bank::get_qtype('truefalse')->save_question(
        (object) ['category' => $category->id, 'qtype' => 'truefalse', 'contextid' => $context->id],
        (object) ['category' => $category->id . ',' . $context->id, 'name' => 'QA Frage',
            'questiontext' => ['text' => 'Lyra ist ein Moodle-Theme.', 'format' => FORMAT_HTML],
            'generalfeedback' => $empty, 'defaultmark' => 1, 'penalty' => 1, 'correctanswer' => 1,
            'feedbacktrue' => $empty, 'feedbackfalse' => $empty, 'showstandardinstruction' => 0]
    );
    quiz_add_quiz_question($question->id, $quiz);
    $quizcmid = $quiz->cmid;
}

// A standard forum in which the learner starts a new discussion on every run.
$forumcmid = $DB->get_field('course_modules', 'id', ['course' => $courseid, 'idnumber' => 'lyra-qa-forum']);
if (!$forumcmid) {
    $forumcmid = lyra_qa_generator()->create_module('forum', ['course' => $courseid, 'name' => 'QA Forum',
        'idnumber' => 'lyra-qa-forum', 'type' => 'general'])->cmid;
}

// An assignment with file submissions only, for the upload flow (one file, no draft step).
$filecmid = $DB->get_field('course_modules', 'id', ['course' => $courseid, 'idnumber' => 'lyra-qa-file']);
if (!$filecmid) {
    $filecmid = lyra_qa_generator()->create_module('assign', ['course' => $courseid,
        'name' => 'QA Datei', 'idnumber' => 'lyra-qa-file', 'submissiondrafts' => 0,
        'assignsubmission_onlinetext_enabled' => 0, 'assignsubmission_file_enabled' => 1,
        'assignsubmission_file_maxfiles' => 1, 'assignsubmission_file_maxsizebytes' => 1048576])->cmid;
}

echo json_encode(['courseid' => $courseid, 'pageid' => $pageid, 'formpageid' => $formpageid,
    'submitcmid' => (int) $submitcmid, 'quizcmid' => (int) $quizcmid, 'forumcmid' => (int) $forumcmid,
    'filecmid' => (int) $filecmid]), "\n";
