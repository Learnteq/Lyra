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

namespace local_lyra\engagement;

use local_lyra\local\document;
use local_lyra\local\page_manager;

/**
 * Forms built with the form section: validation, spam protection, storage with retention and
 * notification.
 *
 * Spam protection without external services: a hidden honeypot field, a minimum fill time
 * signed with the session key and a rate limit per network address hash (5 per 10 minutes).
 * Submissions are stored only when the form says so and are deleted after the retention period.
 *
 * @package    local_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class forms {
    /** @var string[] Field types. */
    public const TYPES = ['text', 'email', 'textarea', 'select', 'checkbox', 'date', 'tel', 'number'];

    /** @var int Minimum seconds between showing and sending a form. */
    public const MINSECONDS = 3;

    /** @var int Submissions per network address and form in 10 minutes. */
    public const RATELIMIT = 5;

    /**
     * Find a form section in the published version of a page.
     *
     * @param int $pageid Page.
     * @param string $uid Section uid.
     * @return array|null Normalised section.
     */
    public static function find(int $pageid, string $uid): ?array {
        $published = \local_lyra\api::get_published($pageid);
        if (!$published || !$published['page']->visible) {
            return null;
        }
        foreach ($published['document']['sections'] as $section) {
            if (
                $section['uid'] === $uid && $section['type'] === 'form' && empty($section['hidden'])
                && \local_lyra\local\visibility::is_visible($section['visibility'])
            ) {
                return $section;
            }
        }
        return null;
    }

    /**
     * Whether the form requires a login that the current user lacks. The guest account is no login.
     *
     * @param array $section Form section.
     * @return bool
     */
    public static function login_missing(array $section): bool {
        return !empty($section['settings']['requirelogin']) && (!isloggedin() || isguestuser());
    }

    /**
     * Signed token with the time the form was shown.
     *
     * @param string $uid Section uid.
     * @param int|null $time Time.
     * @return string
     */
    public static function token(string $uid, ?int $time = null): string {
        $time = $time ?? time();
        return $time . '.' . substr(hash_hmac('sha256', $uid . '|' . $time, sesskey()), 0, 20);
    }

    /**
     * Check the signed token: valid, at least MINSECONDS old and at most a day.
     *
     * @param string $uid Section uid.
     * @param string $token Token.
     * @return bool
     */
    public static function token_valid(string $uid, string $token): bool {
        [$time] = explode('.', $token . '.', 2);
        $time = (int) $time;
        return $time > 0 && hash_equals(self::token($uid, $time), $token)
            && time() - $time >= self::MINSECONDS && time() - $time < DAYSECS;
    }

    /**
     * Rate limit: true when another submission is allowed (and counts it).
     *
     * @param int $pageid Page.
     * @param string $uid Section uid.
     * @return bool
     */
    public static function rate_ok(int $pageid, string $uid): bool {
        $cache = \cache::make('local_lyra', 'ratelimit');
        $key = sha1(getremoteaddr() . '|' . $pageid . '|' . $uid . '|' . get_site_identifier());
        $count = (int) $cache->get($key);
        if ($count >= self::RATELIMIT) {
            return false;
        }
        $cache->set($key, $count + 1);
        return true;
    }

    /**
     * Validate submitted values against the form definition.
     *
     * @param array $settings Section settings.
     * @param array $input Raw values by field index.
     * @param bool $consent Consent checkbox ticked.
     * @return array [clean answers (label, value), errors by field index or "consent"]
     */
    public static function validate(array $settings, array $input, bool $consent): array {
        $answers = [];
        $errors = [];
        foreach ($settings['items'] as $index => $field) {
            $raw = $input[$index] ?? '';
            $raw = is_scalar($raw) ? trim((string) $raw) : '';
            $label = trim($field['label']);
            if ($label === '') {
                continue;
            }
            $value = match ($field['type']) {
                'email' => $raw === '' ? '' : (validate_email($raw) ? $raw : null),
                'number' => $raw === '' ? '' : (is_numeric($raw) ? $raw : null),
                'date' => $raw === '' ? '' : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : null),
                'checkbox' => $raw !== '' ? get_string('yes') : '',
                'select' => $raw === '' ? '' : (in_array($raw, self::options($field), true) ? $raw : null),
                'textarea' => \core_text::substr(clean_param($raw, PARAM_TEXT), 0, 5000),
                default => \core_text::substr(clean_param($raw, PARAM_TEXT), 0, 500),
            };
            if ($value === null) {
                $errors[$index] = get_string('form_invalid', 'local_lyra');
            } else if ($value === '' && $field['required']) {
                $errors[$index] = get_string('form_required', 'local_lyra');
            } else {
                $answers[] = ['label' => $label, 'value' => (string) $value, 'type' => $field['type']];
            }
        }
        if (trim($settings['consent']) !== '' && !$consent) {
            $errors['consent'] = get_string('form_consentrequired', 'local_lyra');
        }
        return [$answers, $errors];
    }

    /**
     * Options of a select field.
     *
     * @param array $field Field.
     * @return string[]
     */
    public static function options(array $field): array {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $field['options']))));
    }

    /**
     * Store and notify.
     *
     * @param int $pageid Page.
     * @param array $section Section.
     * @param array $answers Clean answers.
     * @return int Submission id (0 when not stored).
     */
    public static function submit(int $pageid, array $section, array $answers): int {
        global $DB, $USER;
        $settings = $section['settings'];
        $id = 0;
        if ($settings['store']) {
            $id = (int) $DB->insert_record('local_lyra_formsub', (object) [
                'pageid' => $pageid,
                'sectionuid' => $section['uid'],
                'userid' => isloggedin() && !isguestuser() ? (int) $USER->id : 0,
                'data' => json_encode($answers, JSON_UNESCAPED_UNICODE),
                'timecreated' => time(),
                'timeexpires' => time() + max(1, (int) $settings['retention']) * DAYSECS,
            ]);
        }
        $to = trim($settings['notify']);
        if ($to !== '' && validate_email($to)) {
            $page = page_manager::get($pageid);
            $lines = array_map(static fn($a) => $a['label'] . ': ' . $a['value'], $answers);
            $subject = get_string('form_mailsubject', 'local_lyra', format_string($settings['heading'] ?: $page->title));
            $recipient = \core_user::get_noreply_user();
            $recipient->email = $to;
            $recipient->emailstop = 0;
            $recipient->mailformat = 0;
            $recipient->id = -99;
            email_to_user($recipient, \core_user::get_noreply_user(), $subject, implode("\n", $lines) . "\n\n"
                . (new \core\url('/local/lyra/page.php', ['slug' => $page->slug]))->out(false));
        }
        return $id;
    }

    /**
     * Delete expired submissions.
     *
     * @return int Number deleted.
     */
    public static function cleanup(): int {
        global $DB;
        $count = $DB->count_records_select('local_lyra_formsub', 'timeexpires < ?', [time()]);
        $DB->delete_records_select('local_lyra_formsub', 'timeexpires < ?', [time()]);
        return $count;
    }

    /**
     * Form sections of a page (published and draft), for the submissions page.
     *
     * @param int $pageid Page.
     * @return array uid => heading
     */
    public static function sections(int $pageid): array {
        $out = [];
        $documents = [document::normalise(page_manager::get_draft($pageid)->document)];
        $published = \local_lyra\api::get_published($pageid);
        if ($published) {
            $documents[] = $published['document'];
        }
        foreach ($documents as $doc) {
            foreach ($doc['sections'] as $section) {
                if ($section['type'] === 'form') {
                    $out[$section['uid']] = $section['settings']['heading'] ?: $section['uid'];
                }
            }
        }
        return $out;
    }
}
