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

use stdClass;

/**
 * Design token engine.
 *
 * Resolves preset values plus admin overrides into a token map and renders it
 * as CSS custom properties. The CSS is printed into the page head on every
 * request, so token changes take effect without recompiling SCSS.
 *
 * Specificity note: the block is printed before the theme stylesheet, so the
 * selectors use `html:root` (0,1,1) to win over Bootstrap's compiled `:root`
 * and `html:root[data-bs-theme=dark]` (0,2,1) to win over `[data-bs-theme=dark]`.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tokens {
    /** @var string[] Colour keys that may be overridden in the settings. */
    public const COLOUR_KEYS = [
        'primary', 'accent', 'ink', 'canvas', 'surface',
        'primarydark', 'accentdark', 'inkdark', 'canvasdark', 'surfacedark',
    ];

    /** @var array<string, float> Density multipliers. */
    public const DENSITY = ['compact' => 0.8, 'comfortable' => 1.0, 'airy' => 1.25];

    /** @var array<string, string[]> Style options resolved from preset and settings (first value = neutral default). */
    public const STYLE_OPTIONS = [
        'buttonstyle' => ['solid', 'gradient', 'outline', 'soft'],
        'buttonhover' => ['darken', 'lift', 'glow', 'shift', 'none', 'shine', 'aura'],
        'buttonsize' => ['regular', 'compact', 'large'],
        'buttontransform' => ['none', 'uppercase'],
        'buttonweight' => ['600', '500', '700'],
        'linkeffect' => ['underline', 'rect', 'grow', 'highlight'],
        'cardhover' => ['none', 'lift', 'glow', 'border', 'aura'],
        'accentline' => ['0', '1'],
    ];

    /** @var string[] Element radius settings ('' = derived from the base radius, 'pill' = fully rounded). */
    public const RADIUS_KEYS = ['radiusbutton', 'radiusfield', 'radiuscard', 'radiuschip', 'radiusmenu', 'radiusimage'];

    /** @var string[] Element colour settings (light mode). */
    public const ELEMENT_COLOUR_KEYS = [
        'buttonbg', 'buttonink', 'cardbg', 'cardborder', 'fieldbg', 'fieldborder', 'headingcolour', 'headerbg', 'footerbg',
    ];

    /** @var float[] Allowed modular type scale ratios. */
    public const TYPESCALES = ['1.2', '1.25', '1.333'];

    /** @var string System font stack used as fallback for every family. */
    public const SYSTEM_STACK = 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Helvetica Neue", Arial, sans-serif';

    /**
     * Resolve the effective token values.
     *
     * @param stdClass|null $config Plugin config (defaults to get_config('theme_lyra')).
     * @return array<string, string>
     */
    public static function resolve(?stdClass $config = null): array {
        $config = $config ?? get_config('theme_lyra');
        $tokens = presets::get($config->preset ?? presets::DEFAULT);

        foreach (self::COLOUR_KEYS as $key) {
            $value = colour::normalise($config->{$key} ?? null);
            if ($value !== null) {
                $tokens[$key] = $value;
            }
        }
        foreach (['headingfont', 'bodyfont'] as $key) {
            // Built in, library (lib-*) and uploaded (up-*) fonts; unknown values keep the preset font.
            if (isset($config->{$key}) && $config->{$key} !== '' && fonts::exists((string) $config->{$key})) {
                $tokens[$key] = (string) $config->{$key};
            }
        }
        $allowed = [
            'density' => array_keys(self::DENSITY),
            'shadow' => ['none', 'soft', 'lifted'],
            'typescale' => self::TYPESCALES,
        ];
        foreach ($allowed as $key => $values) {
            // Invalid or empty values keep the preset value.
            if (isset($config->{$key}) && in_array((string) $config->{$key}, $values, true)) {
                $tokens[$key] = (string) $config->{$key};
            }
        }
        if (isset($config->radius) && $config->radius !== '' && is_numeric($config->radius)) {
            $tokens['radius'] = (string) max(0, min(32, (int) $config->radius));
        }
        foreach (self::STYLE_OPTIONS as $key => $values) {
            if (isset($config->{$key}) && in_array((string) $config->{$key}, $values, true)) {
                $tokens[$key] = (string) $config->{$key};
            } else if (!in_array($tokens[$key] ?? null, $values, true)) {
                $tokens[$key] = $values[0];
            }
        }
        foreach (self::RADIUS_KEYS as $key) {
            $value = (string) ($config->{$key} ?? '');
            if ($value === 'pill' || ($value !== '' && is_numeric($value))) {
                $tokens[$key] = $value === 'pill' ? 'pill' : (string) max(0, min(48, (int) $value));
            } else if (!isset($tokens[$key])) {
                $tokens[$key] = '';
            }
        }
        foreach (self::ELEMENT_COLOUR_KEYS as $key) {
            $tokens[$key] = colour::normalise($config->{$key} ?? null) ?? ($tokens[$key] ?? '');
        }
        $tokens['basefontsize'] = (string) max(14, min(20, (int) ($config->basefontsize ?? 16) ?: 16));
        $tokens['containerwidth'] = (string) max(960, min(1680, (int) ($config->containerwidth ?? 1240) ?: 1240));
        $tokens['motion'] = !isset($config->motion) || (bool) $config->motion ? '1' : '0';
        return $tokens;
    }

    /**
     * Derive the colour roles for one colour mode.
     *
     * @param string $primary Primary brand colour.
     * @param string $accent Accent colour.
     * @param string $ink Text colour.
     * @param string $canvas Page background.
     * @param string $surface Card background.
     * @return array<string, string> CSS variable name (without --) => value
     */
    public static function colour_roles(string $primary, string $accent, string $ink, string $canvas, string $surface): array {
        // Keep the exact brand colour for decorative use (--lyra-brand) and derive the interactive
        // primary: if no label colour reaches 4.5:1 on the brand colour, the interactive variant is
        // shifted just far enough that white or dark labels pass WCAG AA.
        $brand = $primary;
        // The dark label candidate is derived from the darker of ink and canvas, so it stays
        // dark in both colour modes (in dark mode the ink colour is light).
        $darklabel = colour::mix(colour::luminance($ink) < colour::luminance($canvas) ? $ink : $canvas, '#000000', 0.4);
        // Brands usually expect white button labels. Keep white when a barely visible shift of the
        // brand colour (contrast between brand and shifted colour at most 1.25:1) reaches AA.
        $whiteprimary = colour::ensure_contrast($brand, '#ffffff', colour::AA_TEXT);
        if (colour::contrast($whiteprimary, '#ffffff') >= colour::AA_TEXT && colour::contrast($brand, $whiteprimary) <= 1.25) {
            $onprimary = '#ffffff';
            $primary = $whiteprimary;
        } else {
            $onprimary = colour::readable_on($brand, '#ffffff', $darklabel);
            if (colour::contrast($onprimary, $brand) < colour::AA_TEXT) {
                $primary = colour::ensure_contrast($brand, $onprimary, colour::AA_TEXT);
            }
        }
        // Tinted backgrounds (sections with "subtle" background, chips): text roles must reach AA there too.
        $isdarkcanvas = colour::luminance($canvas) < 0.2;
        $subtle = colour::mix($isdarkcanvas ? $surface : '#ffffff', $primary, $isdarkcanvas ? 0.22 : 0.09);
        // Body text: WCAG AAA (7:1) on page background and on surfaces.
        $ink = colour::satisfy($ink, [[$canvas, colour::AAA_TEXT], [$surface, colour::AAA_TEXT]]) ?? $ink;
        // Links: AA on the page background and on cards and, so that underlines are not needed,
        // 3:1 against body text (WCAG technique G183). Tinted backgrounds get their own link colour
        // below; requiring both here left no colour in dark mode and underlined every link. Only if
        // no variant of the brand colour can do it, links get a bolder weight as the visual cue besides
        // colour (WCAG technique G182, --lyra-link-weight); underlines are an opt-in setting.
        $linkcolour = colour::satisfy($primary, [
            [$canvas, colour::AA_TEXT], [$surface, colour::AA_TEXT], [$ink, colour::LINK_TO_TEXT],
        ]);
        // A link colour that drifted too far from the brand (ratio > 2.5) is not used either.
        $linkcue = $linkcolour === null || colour::contrast($linkcolour, $primary) > 2.5;
        if ($linkcue) {
            $linkcolour = colour::satisfy($primary, [[$canvas, colour::AA_TEXT], [$surface, colour::AA_TEXT],
                [$subtle, colour::AA_TEXT]]) ?? $ink;
        }
        $linksubtle = colour::satisfy($linkcolour, [[$subtle, colour::AA_TEXT]]) ?? $ink;
        $linkhover = colour::mix($linkcolour, $ink, 0.35);
        $muted = colour::satisfy(colour::mix($ink, $canvas, 0.32), [
            [$canvas, colour::MUTED_TEXT], [$surface, colour::MUTED_TEXT], [$subtle, colour::AA_TEXT],
        ]) ?? $ink;
        $line = colour::mix($ink, $canvas, 0.86);
        $linestrong = colour::satisfy(colour::mix($ink, $canvas, 0.6), [[$canvas, colour::AA_UI], [$surface, colour::AA_UI]])
            ?? $ink;
        $accentstrong = colour::satisfy($accent, [[$canvas, colour::AA_TEXT], [$surface, colour::AA_TEXT],
            [$subtle, colour::AA_TEXT]]) ?? $ink;
        $isdark = colour::luminance($canvas) < 0.2;
        $tintbase = $isdark ? $surface : '#ffffff';
        $focus = colour::satisfy($isdark ? colour::mix($primary, '#ffffff', 0.3) : $linkcolour, [
            [$canvas, colour::AA_UI], [$surface, colour::AA_UI],
        ]) ?? $ink;

        return [
            'lyra-brand' => $brand,
            'lyra-brand-rgb' => colour::rgb_list($brand),
            'lyra-primary' => $primary,
            'lyra-primary-rgb' => colour::rgb_list($primary),
            'lyra-on-primary' => $onprimary,
            'lyra-primary-hover' => colour::mix($primary, $isdark ? '#ffffff' : '#000000', 0.14),
            'lyra-primary-active' => colour::mix($primary, $isdark ? '#ffffff' : '#000000', 0.24),
            'lyra-primary-subtle' => colour::mix($tintbase, $primary, $isdark ? 0.22 : 0.09),
            'lyra-primary-line' => colour::mix($tintbase, $primary, $isdark ? 0.45 : 0.28),
            'lyra-accent' => $accent,
            'lyra-accent-rgb' => colour::rgb_list($accent),
            'lyra-accent-strong' => $accentstrong,
            'lyra-on-accent' => colour::readable_on($accent, '#ffffff', $darklabel),
            'lyra-accent-subtle' => colour::mix($tintbase, $accent, $isdark ? 0.2 : 0.12),
            'lyra-ink' => $ink,
            'lyra-ink-rgb' => colour::rgb_list($ink),
            'lyra-ink-muted' => $muted,
            'lyra-shadow-rgb' => $isdark ? '0, 0, 0' : colour::rgb_list($ink),
            'lyra-canvas' => $canvas,
            'lyra-canvas-rgb' => colour::rgb_list($canvas),
            'lyra-surface' => $surface,
            'lyra-surface-rgb' => colour::rgb_list($surface),
            'lyra-surface-2' => colour::mix($surface, $ink, $isdark ? 0.06 : 0.035),
            'lyra-surface-3' => colour::mix($surface, $ink, $isdark ? 0.12 : 0.07),
            'lyra-line' => $line,
            'lyra-line-strong' => $linestrong,
            'lyra-link' => $linkcolour,
            'lyra-link-decoration' => 'none',
            'lyra-link-weight' => $linkcue ? '600' : 'inherit',
            'lyra-link-subtle' => $linksubtle,
            'lyra-link-subtle-rgb' => colour::rgb_list($linksubtle),
            'lyra-link-hover' => $linkhover,
            'lyra-focus' => $focus,
            // Bootstrap and Moodle Design System bridge.
            'bs-primary' => $primary,
            'bs-primary-rgb' => colour::rgb_list($primary),
            'bs-primary-text-emphasis' => $linkhover,
            'bs-primary-bg-subtle' => colour::mix($tintbase, $primary, $isdark ? 0.22 : 0.09),
            'bs-primary-border-subtle' => colour::mix($tintbase, $primary, $isdark ? 0.45 : 0.28),
            'bs-link-color' => $linkcolour,
            'bs-link-color-rgb' => colour::rgb_list($linkcolour),
            'bs-link-hover-color' => $linkhover,
            'bs-link-hover-color-rgb' => colour::rgb_list($linkhover),
            'bs-body-color' => $ink,
            'bs-body-color-rgb' => colour::rgb_list($ink),
            'bs-emphasis-color' => colour::mix($ink, $isdark ? '#ffffff' : '#000000', 0.5),
            'bs-body-bg' => $canvas,
            'bs-body-bg-rgb' => colour::rgb_list($canvas),
            'bs-secondary-color' => $muted,
            'bs-secondary-bg' => colour::mix($surface, $ink, $isdark ? 0.12 : 0.07),
            'bs-tertiary-bg' => colour::mix($surface, $ink, $isdark ? 0.06 : 0.035),
            'bs-border-color' => $line,
            'bs-heading-color' => $ink,
            'bs-focus-ring-color' => 'rgba(' . colour::rgb_list($focus) . ', .5)',
            'mds-bg-interactive-primary-default' => $primary,
            'mds-bg-interactive-primary-hover' => colour::mix($primary, $isdark ? '#ffffff' : '#000000', 0.14),
            'mds-bg-interactive-primary-active' => colour::mix($primary, $isdark ? '#ffffff' : '#000000', 0.24),
            'mds-border-interactive-primary-default' => $primary,
            'mds-border-interactive-primary-hover' => colour::mix($primary, $isdark ? '#ffffff' : '#000000', 0.14),
            'mds-border-interactive-primary-active' => colour::mix($primary, $isdark ? '#ffffff' : '#000000', 0.24),
        ];
    }

    /**
     * Fluid type scale using clamp() between a 360px and a 1280px viewport.
     *
     * The minimum size uses a fixed 1.2 ratio (small screens), the maximum uses
     * the configured ratio, so headings grow more on wide screens.
     *
     * @param int $basepx Base font size in pixels at the widest viewport.
     * @param float $ratio Modular scale ratio at the widest viewport.
     * @return array<string, string> variable name => clamp() expression
     */
    public static function type_scale(int $basepx, float $ratio): array {
        $minvw = 360;
        $maxvw = 1280;
        $out = [];
        for ($step = -2; $step <= 6; $step++) {
            $min = ($basepx - 1) * (1.18 ** $step);
            $max = $basepx * ($ratio ** $step);
            if ($max < $min) {
                [$min, $max] = [$max, $min];
            }
            $slope = ($max - $min) / ($maxvw - $minvw);
            $intercept = $min - $slope * $minvw;
            $name = 'lyra-step-' . ($step < 0 ? 'n' . abs($step) : $step);
            // The text scale factor is set by the "Adjust display" panel (text size).
            $out[$name] = sprintf(
                'calc(clamp(%srem, %srem + %svw, %srem) * var(--lyra-text-scale, 1))',
                self::num($min / 16),
                self::num($intercept / 16),
                self::num($slope * 100),
                self::num($max / 16)
            );
        }
        return $out;
    }

    /**
     * Font family stacks for the configured heading and body fonts.
     *
     * @param array $tokens Resolved tokens.
     * @param bool $hascustomheading Whether a custom heading font file is uploaded.
     * @param bool $hascustombody Whether a custom body font file is uploaded.
     * @return array{heading: string, body: string}
     */
    public static function font_stacks(array $tokens, bool $hascustomheading = false, bool $hascustombody = false): array {
        $families = [
            'display' => '"Lyra Display", Georgia, "Times New Roman", serif',
            'text' => '"Lyra Text", ' . self::SYSTEM_STACK,
            'brand' => '"Lyra Brand", ' . self::SYSTEM_STACK,
            'system' => self::SYSTEM_STACK,
            'customheading' => '"Lyra Custom Heading", ' . self::SYSTEM_STACK,
            'custombody' => '"Lyra Custom Body", ' . self::SYSTEM_STACK,
        ];
        $heading = $tokens['headingfont'] === 'custom' && $hascustomheading ? 'customheading' : $tokens['headingfont'];
        $body = $tokens['bodyfont'] === 'custom' && $hascustombody ? 'custombody' : $tokens['bodyfont'];
        return [
            'heading' => fonts::stack($heading) ?? $families[$heading] ?? $families['display'],
            'body' => fonts::stack($body) ?? $families[$body] ?? $families['text'],
        ];
    }

    /**
     * Element level colours, gradients and button colours for one colour mode.
     *
     * Admin chosen element colours apply to light mode only; dark mode always derives them from
     * the dark tokens. Every combination that carries text is checked and corrected for WCAG AA.
     *
     * @param array $tokens Resolved tokens.
     * @param array $roles Output of {@see colour_roles()} for the same mode.
     * @param bool $dark Whether this is the dark mode block.
     * @return array<string, string>
     */
    public static function element_roles(array $tokens, array $roles, bool $dark): array {
        $canvas = $roles['lyra-canvas'];
        $surface = $roles['lyra-surface'];
        $ink = $roles['lyra-ink'];
        $custom = static fn(string $key): ?string => (!$dark && !empty($tokens[$key])) ? $tokens[$key] : null;

        // Brand gradient: decorative original (accent to brand, like the logo) and a "strong"
        // variant whose both ends carry white text with at least 4.5:1.
        $accentdeep = colour::satisfy($roles['lyra-accent'], [['#ffffff', colour::AA_TEXT]]) ?? $roles['lyra-primary'];
        $gradientink = colour::contrast($roles['lyra-primary'], '#ffffff') >= colour::AA_TEXT
            && colour::contrast($accentdeep, '#ffffff') >= colour::AA_TEXT ? '#ffffff' : $roles['lyra-on-primary'];

        // Buttons.
        $btnbg = $custom('buttonbg') ?? $roles['lyra-primary'];
        $btnink = $custom('buttonink');
        if ($btnink === null || colour::contrast($btnink, $btnbg) < colour::AA_TEXT) {
            $btnink = $custom('buttonbg') ? colour::readable_on($btnbg, '#ffffff', colour::mix($ink, '#000000', 0.4))
                : $roles['lyra-on-primary'];
        }
        if (colour::contrast($btnink, $btnbg) < colour::AA_TEXT) {
            $btnbg = colour::satisfy($btnbg, [[$btnink, colour::AA_TEXT]]) ?? $roles['lyra-primary'];
        }
        $towards = colour::luminance($btnink) > 0.5 ? '#000000' : '#ffffff';
        $btnhover = colour::satisfy(colour::mix($btnbg, $towards, 0.12), [[$btnink, colour::AA_TEXT]]) ?? $btnbg;
        $btnactive = colour::satisfy(colour::mix($btnbg, $towards, 0.22), [[$btnink, colour::AA_TEXT]]) ?? $btnbg;

        // Cards, fields and headings.
        $cardbg = $custom('cardbg') ?? $surface;
        $cardink = colour::satisfy($ink, [[$cardbg, colour::AAA_TEXT]]) ?? colour::readable_on($cardbg, '#ffffff', '#000000');
        $cardborder = $custom('cardborder') ?? $roles['lyra-line'];
        $fieldbg = $custom('fieldbg') ?? $surface;
        $fieldborder = colour::satisfy($custom('fieldborder') ?? $roles['lyra-line-strong'], [
            [$fieldbg, colour::AA_UI], [$canvas, colour::AA_UI],
        ]) ?? $roles['lyra-line-strong'];
        $heading = colour::satisfy($custom('headingcolour') ?? $ink, [[$canvas, colour::AA_TEXT], [$surface, colour::AA_TEXT]])
            ?? $ink;

        $vars = [
            'lyra-gradient' => 'linear-gradient(90deg, ' . $roles['lyra-accent'] . ', ' . $roles['lyra-brand'] . ')',
            'lyra-gradient-strong' => 'linear-gradient(90deg, ' . $accentdeep . ', ' . $roles['lyra-primary'] . ')',
            'lyra-on-gradient' => $gradientink,
            'lyra-accent-deep' => $accentdeep,
            'lyra-btn-bg' => $btnbg,
            'lyra-btn-bg-rgb' => colour::rgb_list($btnbg),
            'lyra-btn-ink' => $btnink,
            'lyra-btn-hover-bg' => $btnhover,
            'lyra-btn-active-bg' => $btnactive,
            'lyra-card-bg' => $cardbg,
            'lyra-card-ink' => $cardink,
            'lyra-card-border' => $cardborder,
            'lyra-field-bg' => $fieldbg,
            'lyra-field-border' => $fieldborder,
            'lyra-heading' => $heading,
            'bs-heading-color' => $heading,
        ];
        $headerbg = $custom('headerbg');
        if ($headerbg) {
            $vars['lyra-header-bg'] = $headerbg;
            $vars['lyra-header-ink'] = colour::readable_on($headerbg, '#ffffff', colour::mix($ink, '#000000', 0.4));
        }
        $footerbg = $custom('footerbg');
        if ($footerbg) {
            $footerink = colour::readable_on($footerbg, '#ffffff', colour::mix($ink, '#000000', 0.4));
            $vars['lyra-footer-custom-bg'] = $footerbg;
            $vars['lyra-footer-custom-ink'] = $footerink;
            $vars['lyra-footer-custom-muted'] = colour::satisfy(
                colour::mix($footerink, $footerbg, 0.2),
                [[$footerbg, colour::MUTED_TEXT]]
            ) ?? $footerink;
        }
        return $vars;
    }

    /**
     * Element radii and button metrics (mode independent).
     *
     * @param array $tokens Resolved tokens.
     * @return array<string, string>
     */
    public static function element_metrics(array $tokens): array {
        $base = (int) $tokens['radius'];
        $defaults = [
            'radiusbutton' => $base * 0.75, 'radiusfield' => $base * 0.5, 'radiuscard' => $base * 1.5,
            'radiuschip' => 'pill', 'radiusmenu' => $base, 'radiusimage' => $base,
        ];
        $vars = [];
        foreach ($defaults as $key => $default) {
            $value = $tokens[$key] !== '' ? $tokens[$key] : $default;
            $vars['lyra-radius-' . substr($key, 6)] = $value === 'pill' ? '999px' : self::num((float) $value) . 'px';
        }
        $sizes = ['compact' => ['.375rem', '.875rem'], 'regular' => ['.5rem', '1.125rem'], 'large' => ['.75rem', '1.5rem']];
        [$py, $px] = $sizes[$tokens['buttonsize']] ?? $sizes['regular'];
        return $vars + [
            'lyra-btn-py' => $py,
            'lyra-btn-px' => $px,
            'lyra-btn-weight' => $tokens['buttonweight'],
            'lyra-btn-transform' => $tokens['buttontransform'],
            'lyra-btn-tracking' => $tokens['buttontransform'] === 'uppercase' ? '.06em' : '.005em',
        ];
    }

    /**
     * Html attributes that switch style variants (buttons, links, cards, accent line).
     *
     * @param array $tokens Resolved tokens.
     * @return array<string, string>
     */
    public static function style_attributes(array $tokens): array {
        return [
            'data-lyra-btn' => $tokens['buttonstyle'],
            'data-lyra-btnhover' => $tokens['buttonhover'],
            'data-lyra-linkfx' => $tokens['linkeffect'],
            'data-lyra-cardfx' => $tokens['cardhover'],
            'data-lyra-accentline' => $tokens['accentline'],
        ];
    }

    /**
     * Non colour tokens shared by both colour modes.
     *
     * @param array $tokens Resolved tokens.
     * @param array $fonts Output of {@see font_stacks()}.
     * @return array<string, string>
     */
    public static function structural(array $tokens, array $fonts): array {
        $radius = (int) $tokens['radius'];
        $density = self::DENSITY[$tokens['density']];
        $shadows = [
            'none' => ['none', 'none', 'none'],
            'soft' => [
                '0 1px 2px rgba(var(--lyra-shadow-rgb), .05), 0 1px 1px rgba(var(--lyra-shadow-rgb), .03)',
                '0 2px 6px rgba(var(--lyra-shadow-rgb), .05), 0 8px 24px -6px rgba(var(--lyra-shadow-rgb), .08)',
                '0 4px 12px rgba(var(--lyra-shadow-rgb), .06), 0 24px 48px -12px rgba(var(--lyra-shadow-rgb), .16)',
            ],
            'lifted' => [
                '0 1px 3px rgba(var(--lyra-shadow-rgb), .08), 0 1px 2px rgba(var(--lyra-shadow-rgb), .05)',
                '0 4px 10px rgba(var(--lyra-shadow-rgb), .07), 0 12px 32px -8px rgba(var(--lyra-shadow-rgb), .14)',
                '0 8px 20px rgba(var(--lyra-shadow-rgb), .08), 0 32px 64px -16px rgba(var(--lyra-shadow-rgb), .24)',
            ],
        ];
        $shadow = $shadows[$tokens['shadow']] ?? $shadows['soft'];
        $motion = $tokens['motion'] === '1';

        $vars = [
            'lyra-font-heading' => $fonts['heading'],
            'lyra-font-body' => $fonts['body'],
            'lyra-font-mono' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace',
            'lyra-radius-s' => self::num($radius * 0.5) . 'px',
            'lyra-radius-m' => $radius . 'px',
            'lyra-radius-l' => self::num($radius * 1.5) . 'px',
            'lyra-radius-xl' => ($radius * 2) . 'px',
            'lyra-radius-pill' => '999px',
            'lyra-density' => self::num($density),
            'lyra-shadow-1' => $shadow[0],
            'lyra-shadow-2' => $shadow[1],
            'lyra-shadow-3' => $shadow[2],
            'lyra-container' => $tokens['containerwidth'] . 'px',
            'lyra-duration-1' => $motion ? '120ms' : '0ms',
            'lyra-duration-2' => $motion ? '200ms' : '0ms',
            'lyra-duration-3' => $motion ? '320ms' : '0ms',
            'lyra-ease' => 'cubic-bezier(.2, .7, .2, 1)',
            'bs-body-font-family' => $fonts['body'],
            'bs-border-radius' => self::num($radius * 0.75) . 'px',
            'bs-border-radius-sm' => self::num($radius * 0.5) . 'px',
            'bs-border-radius-lg' => $radius . 'px',
            'bs-border-radius-xl' => self::num($radius * 1.5) . 'px',
            'bs-border-radius-xxl' => ($radius * 2) . 'px',
            'bs-border-radius-pill' => '50rem',
            'bs-box-shadow-sm' => $shadow[0],
            'bs-box-shadow' => $shadow[1],
            'bs-box-shadow-lg' => $shadow[2],
        ];
        return array_merge($vars, self::type_scale((int) $tokens['basefontsize'], (float) $tokens['typescale']));
    }

    /**
     * Render the full token style sheet.
     *
     * @param stdClass|null $config Plugin config.
     * @param bool $hascustomheading Custom heading font uploaded.
     * @param bool $hascustombody Custom body font uploaded.
     * @return string CSS without the surrounding style element.
     */
    public static function css(?stdClass $config = null, bool $hascustomheading = false, bool $hascustombody = false): string {
        $config = $config ?? get_config('theme_lyra');
        $tokens = self::resolve($config);
        $fonts = self::font_stacks($tokens, $hascustomheading, $hascustombody);
        $lightroles = self::colour_roles(
            $tokens['primary'],
            $tokens['accent'],
            $tokens['ink'],
            $tokens['canvas'],
            $tokens['surface']
        );
        $light = array_merge(
            self::structural($tokens, $fonts),
            self::element_metrics($tokens),
            $lightroles,
            self::element_roles($tokens, $lightroles, false)
        );
        $darkroles = self::colour_roles(
            $tokens['primarydark'],
            $tokens['accentdark'],
            $tokens['inkdark'],
            $tokens['canvasdark'],
            $tokens['surfacedark']
        );
        $dark = array_merge($darkroles, self::element_roles($tokens, $darkroles, true));
        return 'html:root{' . self::declarations($light) . '}'
            . 'html:root[data-bs-theme=dark]{color-scheme:dark;' . self::declarations($dark) . '}'
            . '@media (prefers-reduced-motion: reduce){html:root{--lyra-duration-1:0ms;--lyra-duration-2:0ms;'
            . '--lyra-duration-3:0ms}}'
            . (($config->linkstyle ?? 'auto') === 'underline'
                ? 'html:root,html:root[data-bs-theme=dark]{--lyra-link-decoration:underline}' : '');
    }

    /**
     * Turn a variable map into CSS declarations.
     *
     * @param array $vars Map.
     * @return string Declarations.
     */
    public static function declarations(array $vars): string {
        $out = '';
        foreach ($vars as $name => $value) {
            // Values come from validated settings only; strip anything that could end the block.
            $value = str_replace(['{', '}', '<', ';'], '', (string) $value);
            $out .= '--' . $name . ':' . $value . ';';
        }
        return $out;
    }

    /**
     * Format a number compactly for CSS.
     *
     * @param float $value Number.
     * @return string Number with at most four decimals and no trailing zeros.
     */
    private static function num(float $value): string {
        $out = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        return $out === '-0' ? '0' : $out;
    }
}
