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

namespace theme_lyra\admin;

use theme_lyra\local\colour;
use theme_lyra\local\tokens;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * Colour setting with hex only validation and a WCAG contrast report.
 *
 * An empty value means "use the value of the selected preset".
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_colour extends \admin_setting_configcolourpicker {
    /** @var string Token key this setting overrides (primary, accentdark ...). */
    protected string $tokenkey;

    /**
     * Constructor.
     *
     * @param string $tokenkey Token key, also used as setting name.
     */
    public function __construct(string $tokenkey) {
        $this->tokenkey = $tokenkey;
        parent::__construct(
            'theme_lyra/' . $tokenkey,
            get_string('colour_' . $tokenkey, 'theme_lyra'),
            get_string('colour_' . $tokenkey . '_desc', 'theme_lyra'),
            ''
        );
    }

    /**
     * Accept an empty value or a hex colour only.
     *
     * @param string $data Submitted value.
     * @return string|false Normalised value or false.
     */
    protected function validate($data) {
        $data = trim((string) $data);
        if ($data === '') {
            return '';
        }
        return colour::normalise($data) ?? false;
    }

    /**
     * Render the picker plus the contrast report for the effective colours.
     *
     * @param mixed $data Current value.
     * @param string $query Search query.
     * @return string HTML.
     */
    public function output_html($data, $query = '') {
        $html = parent::output_html($data, $query);
        $report = self::contrast_report($this->tokenkey);
        if ($report === '') {
            return $html;
        }
        // Insert the report before the closing wrapper of the setting description.
        return $html . $report;
    }

    /**
     * Build a contrast report for one colour role.
     *
     * @param string $tokenkey Token key.
     * @return string HTML (may be empty).
     */
    public static function contrast_report(string $tokenkey): string {
        $tokens = tokens::resolve();
        $dark = str_ends_with($tokenkey, 'dark');
        $role = $dark ? substr($tokenkey, 0, -4) : $tokenkey;
        $canvas = $tokens[$dark ? 'canvasdark' : 'canvas'];
        $surface = $tokens[$dark ? 'surfacedark' : 'surface'];
        $value = $tokens[$tokenkey] ?? null;
        if (in_array($tokenkey, ['buttonbg', 'buttonink', 'headingcolour'], true)) {
            return self::element_report($tokenkey, $tokens);
        }
        if (empty($value) || in_array($role, ['canvas', 'surface'], true)) {
            return '';
        }
        $checks = [];
        switch ($role) {
            case 'primary':
                $on = colour::readable_on($value);
                $checks[] = ['label' => get_string('contrast_buttontext', 'theme_lyra'),
                    'ratio' => colour::contrast($value, $on), 'min' => colour::AA_TEXT];
                $checks[] = ['label' => get_string('contrast_oncanvas', 'theme_lyra'),
                    'ratio' => colour::contrast($value, $canvas), 'min' => colour::AA_TEXT];
                break;
            case 'accent':
                // The accent is decorative; text in the accent colour uses an automatically
                // adjusted variant, so report that variant against the text threshold.
                $strong = colour::ensure_contrast($value, $canvas, colour::AA_TEXT);
                $checks[] = ['label' => get_string('contrast_accenttext', 'theme_lyra', $strong),
                    'ratio' => colour::contrast($strong, $canvas), 'min' => colour::AA_TEXT];
                break;
            case 'ink':
                $checks[] = ['label' => get_string('contrast_oncanvas', 'theme_lyra'),
                    'ratio' => colour::contrast($value, $canvas), 'min' => colour::AA_TEXT];
                $checks[] = ['label' => get_string('contrast_onsurface', 'theme_lyra'),
                    'ratio' => colour::contrast($value, $surface), 'min' => colour::AA_TEXT];
                break;
        }
        $out = '';
        foreach ($checks as $check) {
            $pass = $check['ratio'] >= $check['min'];
            $a = (object) ['ratio' => number_format($check['ratio'], 2), 'min' => number_format($check['min'], 1),
                'label' => $check['label']];
            $class = $pass ? 'text-success' : 'alert alert-warning py-1 px-2 mb-0';
            $text = get_string($pass ? 'contrast_pass' : 'contrast_fail', 'theme_lyra', $a);
            $out .= \html_writer::div($text, 'lyra-contrast ' . $class, ['data-region' => 'lyra-contrast']);
        }
        return \html_writer::div($out, 'form-setting offset-sm-3 ps-sm-3 mb-3 d-flex flex-wrap gap-2');
    }

    /**
     * Contrast report for element colours, based on the effective (auto corrected) values.
     *
     * @param string $tokenkey Setting.
     * @param array $tokens Resolved tokens.
     * @return string HTML.
     */
    protected static function element_report(string $tokenkey, array $tokens): string {
        $roles = tokens::colour_roles($tokens['primary'], $tokens['accent'], $tokens['ink'], $tokens['canvas'], $tokens['surface']);
        $elements = tokens::element_roles($tokens, $roles, false);
        if ($tokenkey === 'headingcolour') {
            $ratio = colour::contrast($elements['lyra-heading'], $roles['lyra-canvas']);
            $label = get_string('contrast_oncanvas', 'theme_lyra');
        } else {
            $ratio = colour::contrast($elements['lyra-btn-ink'], $elements['lyra-btn-bg']);
            $label = get_string('contrast_buttontext', 'theme_lyra');
        }
        $a = (object) ['ratio' => number_format($ratio, 2), 'min' => '4.5', 'label' => $label];
        $out = \html_writer::div(get_string('contrast_pass', 'theme_lyra', $a), 'lyra-contrast text-success');
        $chosen = $tokens[$tokenkey] ?? '';
        $effective = $tokenkey === 'headingcolour' ? $elements['lyra-heading']
            : ($tokenkey === 'buttonbg' ? $elements['lyra-btn-bg'] : $elements['lyra-btn-ink']);
        if ($chosen !== '' && colour::normalise($chosen) !== $effective) {
            $out .= \html_writer::div(
                get_string('contrast_adjusted', 'theme_lyra', $effective),
                'lyra-contrast alert alert-warning py-1 px-2 mb-0'
            );
        }
        return \html_writer::div($out, 'form-setting offset-sm-3 ps-sm-3 mb-3 d-flex flex-wrap gap-2');
    }
}
