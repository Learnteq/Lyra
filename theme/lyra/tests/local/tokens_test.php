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

namespace theme_lyra\local;

/**
 * Tests for the token engine.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(tokens::class)]
final class tokens_test extends \advanced_testcase {
    /**
     * Admin overrides win over preset values; invalid values are ignored.
     */
    public function test_resolve_overrides(): void {
        $config = (object) [
            'preset' => 'university',
            'primary' => '#AA0000',
            'accent' => 'not a colour',
            'radius' => '99',
            'density' => 'bogus',
            'typescale' => '9',
            'basefontsize' => '17',
            'motion' => '0',
        ];
        $tokens = tokens::resolve($config);
        $this->assertSame('#aa0000', $tokens['primary']);
        $this->assertSame(presets::get('university')['accent'], $tokens['accent']);
        $this->assertSame('32', $tokens['radius']);
        $this->assertSame('airy', $tokens['density']);
        $this->assertSame('1.333', $tokens['typescale'], 'Invalid values keep the preset value');
        $this->assertSame('17', $tokens['basefontsize']);
        $this->assertSame('0', $tokens['motion']);
    }

    /**
     * The rendered CSS contains light and dark blocks with the expected specificity.
     */
    public function test_css_output(): void {
        $css = tokens::css((object) ['preset' => 'learnteq', 'motion' => '0']);
        $this->assertStringStartsWith('html:root{', $css);
        $this->assertStringContainsString('html:root[data-bs-theme=dark]{color-scheme:dark;', $css);
        $this->assertStringContainsString('--lyra-brand:#117dd6;', $css);
        $this->assertMatchesRegularExpression('/--bs-primary-rgb:\d+, \d+, \d+;/', $css);
        $this->assertStringContainsString('--lyra-duration-2:0ms;', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringNotContainsString('<', $css);
    }

    /**
     * Declarations cannot break out of the style block.
     */
    public function test_declarations_are_sanitised(): void {
        $out = tokens::declarations(['x' => 'red;}</style><script>']);
        $this->assertSame('--x:red/style>script>;', $out);
    }

    /**
     * The fluid type scale grows monotonically and uses clamp().
     */
    public function test_type_scale(): void {
        $scale = tokens::type_scale(16, 1.25);
        $this->assertCount(9, $scale);
        $previous = 0.0;
        foreach ($scale as $name => $value) {
            $pattern = '/^calc\(clamp\(([0-9.]+)rem, -?[0-9.]+rem \+ [0-9.]+vw, ([0-9.]+)rem\) \* var\(--lyra-text-scale, 1\)\)$/';
            $this->assertMatchesRegularExpression($pattern, $value, $name);
            preg_match('/, ([0-9.]+)rem\) \*/', $value, $m);
            $this->assertGreaterThan($previous, (float) $m[1], $name);
            $previous = (float) $m[1];
        }
        $this->assertStringEndsWith(', 1rem) * var(--lyra-text-scale, 1))', $scale['lyra-step-0']);
    }

    /**
     * Font stacks fall back to bundled fonts when no custom file is uploaded.
     */
    public function test_font_stacks(): void {
        $tokens = presets::get('learnteq');
        $tokens['headingfont'] = 'custom';
        $tokens['bodyfont'] = 'system';
        $fonts = tokens::font_stacks($tokens, false, false);
        $this->assertStringStartsWith('"Lyra Display"', $fonts['heading']);
        $this->assertSame(tokens::SYSTEM_STACK, $fonts['body']);
        $fonts = tokens::font_stacks($tokens, true, false);
        $this->assertStringStartsWith('"Lyra Custom Heading"', $fonts['heading']);
    }

    /**
     * The exact brand colour is kept for decoration, while the interactive primary reaches AA.
     */
    public function test_brand_and_accessible_primary(): void {
        // Learnteq blue: white labels reach only 4.26:1 on it.
        $roles = tokens::colour_roles('#117dd6', '#2be19e', '#141b23', '#f6f9fc', '#ffffff');
        $this->assertSame('#117dd6', $roles['lyra-brand']);
        $this->assertNotSame('#117dd6', $roles['lyra-primary']);
        $this->assertSame('#ffffff', $roles['lyra-on-primary'], 'White labels are kept when a small shift suffices');
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($roles['lyra-on-primary'], $roles['lyra-primary']));
        // A colour that already passes is used unchanged.
        $roles = tokens::colour_roles('#1f4e79', '#e8803a', '#14202e', '#fbfaf7', '#ffffff');
        $this->assertSame('#1f4e79', $roles['lyra-primary']);
    }

    /**
     * The Learnteq preset uses the house font for headings and text.
     */
    public function test_learnteq_preset_uses_brand_font(): void {
        $fonts = tokens::font_stacks(presets::get('learnteq'));
        $this->assertStringStartsWith('"Lyra Brand"', $fonts['heading']);
        $this->assertStringStartsWith('"Lyra Brand"', $fonts['body']);
    }

    /**
     * Custom element colours are corrected to WCAG AA; dark mode ignores them.
     */
    public function test_element_roles_contrast(): void {
        $tokens = tokens::resolve((object) [
            'preset' => 'learnteq', 'buttonbg' => '#7fd3ff', 'buttonink' => '#ffffff', 'headingcolour' => '#cccccc',
            'fieldborder' => '#f0f0f0', 'headerbg' => '#0c1022',
        ]);
        $roles = tokens::colour_roles($tokens['primary'], $tokens['accent'], $tokens['ink'], $tokens['canvas'], $tokens['surface']);
        $el = tokens::element_roles($tokens, $roles, false);
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($el['lyra-btn-ink'], $el['lyra-btn-bg']), 'button');
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($el['lyra-btn-ink'], $el['lyra-btn-hover-bg']), 'button hover');
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($el['lyra-heading'], $roles['lyra-canvas']), 'heading');
        $this->assertGreaterThanOrEqual(3.0, colour::contrast($el['lyra-field-border'], $el['lyra-field-bg']), 'field border');
        $this->assertSame('#ffffff', $el['lyra-header-ink']);
        // Both ends of the strong gradient carry white text.
        $this->assertSame('#ffffff', $el['lyra-on-gradient']);
        $this->assertGreaterThanOrEqual(4.5, colour::contrast($el['lyra-accent-deep'], '#ffffff'));
        // Dark mode does not use light mode element colours.
        $dark = tokens::colour_roles(
            $tokens['primarydark'],
            $tokens['accentdark'],
            $tokens['inkdark'],
            $tokens['canvasdark'],
            $tokens['surfacedark']
        );
        $eldark = tokens::element_roles($tokens, $dark, true);
        $this->assertArrayNotHasKey('lyra-header-bg', $eldark);
        $this->assertSame($dark['lyra-surface'], $eldark['lyra-card-bg']);
    }

    /**
     * The Learnteq preset follows the logo style; settings override presets; invalid values are ignored.
     */
    public function test_style_options(): void {
        $tokens = tokens::resolve((object) ['preset' => 'learnteq']);
        $this->assertSame([
            'data-lyra-btn' => 'gradient', 'data-lyra-btnhover' => 'lift', 'data-lyra-linkfx' => 'rect',
            'data-lyra-cardfx' => 'lift', 'data-lyra-accentline' => '1',
        ], tokens::style_attributes($tokens));
        $tokens = tokens::resolve((object) ['preset' => 'learnteq', 'buttonstyle' => 'outline', 'linkeffect' => 'bogus',
            'radiuschip' => '6', 'radiusbutton' => 'pill']);
        $this->assertSame('outline', $tokens['buttonstyle']);
        $this->assertSame('rect', $tokens['linkeffect']);
        // The effects added later are valid values and reach the attributes.
        $attributes = tokens::style_attributes(tokens::resolve((object) ['buttonhover' => 'shine', 'cardhover' => 'aura']));
        $this->assertSame('shine', $attributes['data-lyra-btnhover']);
        $this->assertSame('aura', $attributes['data-lyra-cardfx']);
        $this->assertSame('aura', tokens::resolve((object) ['buttonhover' => 'aura'])['buttonhover']);
        $metrics = tokens::element_metrics($tokens);
        $this->assertSame('6px', $metrics['lyra-radius-chip']);
        $this->assertSame('999px', $metrics['lyra-radius-button']);
        $this->assertSame('22px', $metrics['lyra-radius-card']);
    }
}
