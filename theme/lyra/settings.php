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
 * Settings for theme_lyra, organised in tabs.
 *
 * Token settings (colours, fonts, radius, density, shadow, motion) take effect
 * immediately and do not purge the theme cache. Only settings that change
 * compiled SCSS or stored files use theme_reset_all_caches as callback.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use theme_lyra\local\presets;

// The main page has to exist in every build of the admin tree, also without its settings: otherwise the
// Appearance tab of the site administration has no link to it. It is added here so that it is listed first.
$settings = new theme_boost_admin_settingspage_tabs('themesettinglyra', get_string('configtitle', 'theme_lyra'));
$ADMIN->add('themes', $settings);

// Live customizer (own page next to the settings).
$ADMIN->add('themes', new admin_externalpage(
    'theme_lyra_customizer',
    get_string('menu_customizer', 'theme_lyra'),
    new moodle_url('/theme/lyra/customizer.php'),
    'moodle/site:config'
));
$ADMIN->add('themes', new admin_externalpage(
    'theme_lyra_fonts',
    get_string('menu_fonts', 'theme_lyra'),
    new moodle_url('/theme/lyra/fonts.php'),
    'moodle/site:config'
));

if ($ADMIN->fulltree) {
    $component = 'theme_lyra';

    $str = static function (string $id) use ($component): string {
        return get_string($id, $component);
    };
    $select = static function (string $name, array $choices, string $default) use ($component, $str) {
        return new admin_setting_configselect("$component/$name", $str($name), $str($name . '_desc'), $default, $choices);
    };
    $checkbox = static function (string $name, int $default) use ($component, $str) {
        return new admin_setting_configcheckbox("$component/$name", $str($name), $str($name . '_desc'), $default);
    };
    $textarea = static function (string $name, string $default = '') use ($component, $str) {
        return new admin_setting_configtextarea(
            "$component/$name",
            $str($name),
            $str($name . '_desc'),
            $default,
            PARAM_RAW,
            60,
            8
        );
    };
    $presetdefault = ['' => $str('frompreset')];

    // Tab: Brand.
    $page = new admin_settingpage('theme_lyra_brand', $str('tab_brand'));
    $page->add(new admin_setting_description(
        'theme_lyra/brandintro',
        '',
        $str('brandintro') . ' ' . html_writer::link(
            new moodle_url('/theme/lyra/setup.php'),
            $str('setupwizard'),
            ['class' => 'btn btn-secondary btn-sm ms-2']
        )
    ));
    $page->add($select('preset', presets::choices(), presets::DEFAULT));
    $page->add(new admin_setting_description(
        'theme_lyra/logos',
        $str('logos'),
        $str('logos_desc') . ' ' . html_writer::link(
            new moodle_url('/admin/settings.php', ['section' => 'logos']),
            $str('logos_link')
        )
    ));
    $settings->add($page);

    // Tab: Colours and typography.
    $page = new admin_settingpage('theme_lyra_colours', $str('tab_colours'));
    $page->add(new admin_setting_heading('theme_lyra/colourslight', $str('colourslight'), $str('colourslight_desc')));
    foreach (['primary', 'accent', 'ink', 'canvas', 'surface'] as $key) {
        $page->add(new \theme_lyra\admin\setting_colour($key));
    }
    $page->add(new admin_setting_heading('theme_lyra/coloursdark', $str('coloursdark'), $str('coloursdark_desc')));
    if ((int) ($CFG->branch ?? 0) < 503) {
        // Moodle 5.0 to 5.2 have no colour modes of their own: Lyra can provide them.
        $page->add($select('darkmodefallback', [
            'off' => $str('darkmodefallback_off'),
            'system' => $str('darkmodefallback_system'),
            'dark' => $str('darkmodefallback_dark'),
        ], 'off'));
        $page->add($checkbox('darkmodeswitch', 1));
    }
    foreach (['primarydark', 'accentdark', 'inkdark', 'canvasdark', 'surfacedark'] as $key) {
        $page->add(new \theme_lyra\admin\setting_colour($key));
    }
    $page->add(new admin_setting_heading('theme_lyra/typography', $str('typography'), ''));
    $page->add(new admin_setting_description("$component/fontlibraryinfo", '', $str('fontlibraryinfo')));
    $page->add($select('headingfont', $presetdefault + \theme_lyra\local\fonts::choices(true), ''));
    $page->add($select('bodyfont', $presetdefault + \theme_lyra\local\fonts::choices(false), ''));
    $setting = new admin_setting_configstoredfile(
        "$component/fontlibrary",
        $str('fontlibrary'),
        $str('fontlibrary_desc'),
        'fontlibrary',
        0,
        ['maxfiles' => 40, 'accepted_types' => ['.woff2', '.woff', '.ttf', '.otf']]
    );
    $setting->set_updatedcallback('theme_lyra_fonts_updated');
    $page->add($setting);
    foreach (['fontheadingfile', 'fontbodyfile'] as $name) {
        $setting = new admin_setting_configstoredfile(
            "$component/$name",
            $str($name),
            $str($name . '_desc'),
            $name,
            0,
            ['maxfiles' => 1, 'accepted_types' => ['.woff2']]
        );
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }
    $page->add($select('basefontsize', ['15' => '15 px', '16' => '16 px', '17' => '17 px', '18' => '18 px'], '16'));
    $page->add($select('typescale', $presetdefault + [
        '1.2' => $str('typescale_minor'), '1.25' => $str('typescale_major'), '1.333' => $str('typescale_fourth'),
    ], ''));
    $settings->add($page);

    // Tab: Layout.
    $page = new admin_settingpage('theme_lyra_layout', $str('tab_layout'));
    $radii = $presetdefault;
    foreach ([0, 4, 6, 8, 12, 16, 20, 24] as $r) {
        $radii[(string) $r] = $r . ' px';
    }
    $page->add($select('radius', $radii, ''));
    $page->add($select('density', $presetdefault + [
        'compact' => $str('density_compact'), 'comfortable' => $str('density_comfortable'), 'airy' => $str('density_airy'),
    ], ''));
    $page->add($select('shadow', $presetdefault + [
        'none' => $str('shadow_none'), 'soft' => $str('shadow_soft'), 'lifted' => $str('shadow_lifted'),
    ], ''));
    $page->add($select(
        'containerwidth',
        ['1120' => '1120 px', '1240' => '1240 px', '1360' => '1360 px', '1520' => '1520 px'],
        '1240'
    ));
    $page->add($checkbox('motion', 1));
    $page->add($select('layoutwidth', ['boxed' => $str('layout_boxed'), 'full' => $str('layout_full')], 'boxed'));
    $page->add($select('linkstyle', ['auto' => $str('linkstyle_auto'), 'underline' => $str('linkstyle_underline')], 'auto'));
    $settings->add($page);

    // Tab: Elements (radius and colours per element).
    $page = new admin_settingpage('theme_lyra_elements', $str('tab_elements'));
    $page->add(new admin_setting_heading('theme_lyra/elementradius', $str('elementradius'), $str('elementradius_desc')));
    $radiuschoices = ['' => $str('radius_auto')];
    foreach ([0, 2, 4, 6, 8, 10, 12, 14, 16, 20, 24, 32] as $r) {
        $radiuschoices[(string) $r] = $r . ' px';
    }
    $radiuschoices['pill'] = $str('radius_pill');
    foreach (\theme_lyra\local\tokens::RADIUS_KEYS as $key) {
        $page->add($select($key, $radiuschoices, ''));
    }
    $page->add(new admin_setting_heading('theme_lyra/elementcolours', $str('elementcolours'), $str('elementcolours_desc')));
    foreach (['cardbg', 'cardborder', 'fieldbg', 'fieldborder', 'headingcolour', 'headerbg', 'footerbg'] as $key) {
        $page->add(new \theme_lyra\admin\setting_colour($key));
    }
    $settings->add($page);

    // Tab: Buttons and effects.
    $page = new admin_settingpage('theme_lyra_buttons', $str('tab_buttons'));
    $page->add(new admin_setting_heading('theme_lyra/buttonsheading', $str('buttons'), $str('buttons_desc')));
    $page->add($select('buttonstyle', $presetdefault + [
        'solid' => $str('buttonstyle_solid'), 'gradient' => $str('buttonstyle_gradient'),
        'outline' => $str('buttonstyle_outline'), 'soft' => $str('buttonstyle_soft'),
    ], ''));
    $page->add($select('buttonhover', $presetdefault + [
        'darken' => $str('buttonhover_darken'), 'lift' => $str('buttonhover_lift'), 'glow' => $str('buttonhover_glow'),
        'shift' => $str('buttonhover_shift'), 'shine' => $str('buttonhover_shine'), 'aura' => $str('buttonhover_aura'),
        'none' => $str('buttonhover_none'),
    ], ''));
    $page->add($select('buttonsize', $presetdefault + [
        'compact' => $str('buttonsize_compact'), 'regular' => $str('buttonsize_regular'), 'large' => $str('buttonsize_large'),
    ], ''));
    $page->add($select('buttonweight', $presetdefault + ['500' => '500', '600' => '600', '700' => '700'], ''));
    $page->add($select('buttontransform', $presetdefault + [
        'none' => $str('buttontransform_none'), 'uppercase' => $str('buttontransform_uppercase'),
    ], ''));
    $page->add(new \theme_lyra\admin\setting_colour('buttonbg'));
    $page->add(new \theme_lyra\admin\setting_colour('buttonink'));
    $page->add(new admin_setting_heading('theme_lyra/effectsheading', $str('effects'), $str('effects_desc')));
    $page->add($select('linkeffect', $presetdefault + [
        'underline' => $str('linkeffect_underline'), 'rect' => $str('linkeffect_rect'),
        'grow' => $str('linkeffect_grow'), 'highlight' => $str('linkeffect_highlight'),
    ], ''));
    $page->add($select('cardhover', $presetdefault + [
        'none' => $str('cardhover_none'), 'lift' => $str('cardhover_lift'), 'glow' => $str('cardhover_glow'),
        'border' => $str('cardhover_border'), 'aura' => $str('cardhover_aura'),
    ], ''));
    $page->add($select('accentline', $presetdefault + ['1' => $str('yes_'), '0' => $str('no_')], ''));
    $settings->add($page);

    // Tab: Header.
    $page = new admin_settingpage('theme_lyra_header', $str('tab_header'));
    $page->add($select('headervariant', [
        'classic' => $str('header_classic'), 'centered' => $str('header_centered'),
        'transparent' => $str('header_transparent'),
    ], 'classic'));
    $page->add($select('headersticky', ['fixed' => $str('sticky_fixed'), 'smart' => $str('sticky_smart')], 'fixed'));
    $page->add($select('headerstyle', [
        'light' => $str('headerstyle_light'), 'glass' => $str('headerstyle_glass'),
        'brand' => $str('headerstyle_brand'), 'dark' => $str('headerstyle_dark'),
    ], 'light'));
    $page->add($select('headernavalign', [
        'start' => $str('align_start'), 'center' => $str('align_center'), 'end' => $str('align_end'),
    ], 'start'));
    $page->add($checkbox('headersitename', 0));
    $page->add($textarea('megamenu'));
    $page->add(new admin_setting_heading('theme_lyra/announcementheading', $str('announcement'), $str('announcement_desc')));
    $page->add(new admin_setting_configtextarea(
        "$component/announcementtext",
        $str('announcementtext'),
        $str('announcementtext_desc'),
        '',
        PARAM_RAW,
        60,
        3
    ));
    $page->add(new admin_setting_configtext(
        "$component/announcementlinktext",
        $str('announcementlinktext'),
        $str('announcementlinktext_desc'),
        '',
        PARAM_TEXT
    ));
    $page->add(new admin_setting_configtext(
        "$component/announcementlinkurl",
        $str('announcementlinkurl'),
        $str('announcementlinkurl_desc'),
        '',
        PARAM_RAW_TRIMMED
    ));
    $page->add($select('announcementstyle', [
        'brand' => $str('announcementstyle_brand'), 'info' => $str('announcementstyle_info'),
        'success' => $str('announcementstyle_success'), 'warning' => $str('announcementstyle_warning'),
    ], 'brand'));
    $page->add($select('announcementaudience', [
        'all' => $str('audience_all'), 'loggedin' => $str('audience_loggedin'), 'guests' => $str('audience_guests'),
    ], 'all'));
    foreach (['announcementstart', 'announcementend'] as $name) {
        $page->add(new admin_setting_configtext(
            "$component/$name",
            $str($name),
            $str('announcementdate_desc'),
            '',
            '/^(\\d{4}-\\d{2}-\\d{2}( \\d{2}:\\d{2})?)?$/'
        ));
    }
    $page->add($checkbox('announcementdismissible', 1));
    $settings->add($page);

    // Tab: Footer.
    $page = new admin_settingpage('theme_lyra_footer', $str('tab_footer'));
    $page->add($select('footerlayout', [
        'columns' => $str('footer_columns'), 'compact' => $str('footer_compact'), 'none' => $str('footer_none'),
    ], 'columns'));
    $page->add(new admin_setting_confightmleditor("$component/footerabout", $str('footerabout'), $str('footerabout_desc'), ''));
    $page->add($textarea('footercolumns'));
    $page->add($textarea('footersocial'));
    $page->add($textarea('footerlegal'));
    $page->add(new admin_setting_configtext(
        "$component/footercopyright",
        $str('footercopyright'),
        $str('footercopyright_desc'),
        '',
        PARAM_TEXT
    ));
    $page->add($select('footerstyle', [
        'dark' => $str('footerstyle_dark'), 'brand' => $str('footerstyle_brand'), 'light' => $str('footerstyle_light'),
    ], 'dark'));
    $page->add($checkbox('footerbacktotop', 1));
    $page->add($checkbox('footerlangmenu', 1));
    $setting = new admin_setting_configstoredfile(
        "$component/footerlogos",
        $str('footerlogos'),
        $str('footerlogos_desc'),
        'footerlogos',
        0,
        ['maxfiles' => 8, 'accepted_types' => ['web_image']]
    );
    $setting->set_updatedcallback('theme_lyra_footerlogos_updated');
    $page->add($setting);
    $settings->add($page);

    // Tab: Login.
    $page = new admin_settingpage('theme_lyra_login', $str('tab_login'));
    $page->add($select('logindesign', [
        'split' => $str('login_split'), 'centered' => $str('login_centered'), 'fullbg' => $str('login_fullbg'),
    ], 'split'));
    $setting = new admin_setting_configstoredfile(
        "$component/loginimage",
        $str('loginimage'),
        $str('loginimage_desc'),
        'loginimage',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.jpg', '.jpeg', '.png', '.webp', '.avif']]
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    $page->add(new admin_setting_configtext(
        "$component/loginheading",
        $str('loginheading'),
        $str('loginheading_desc'),
        '',
        PARAM_TEXT
    ));
    $page->add(new admin_setting_confightmleditor("$component/logintext", $str('logintext'), $str('logintext_desc'), ''));
    $page->add(new admin_setting_heading('theme_lyra/logindesignheading', $str('logindesignoptions'), ''));
    $page->add($select('logincardstyle', [
        'elevated' => $str('logincard_elevated'), 'flat' => $str('logincard_flat'),
        'outlined' => $str('logincard_outlined'), 'glass' => $str('logincard_glass'),
    ], 'elevated'));
    $page->add($select('logincardposition', [
        'center' => $str('align_center'), 'start' => $str('align_start'), 'end' => $str('align_end'),
    ], 'center'));
    $page->add($select('logincardwidth', [
        'narrow' => $str('width_narrow'), 'regular' => $str('width_regular'), 'wide' => $str('width_wide'),
    ], 'regular'));
    $page->add($select('loginpanelstyle', [
        'gradient' => $str('loginpanel_gradient'), 'brand' => $str('loginpanel_brand'), 'dark' => $str('loginpanel_dark'),
    ], 'gradient'));
    $page->add($select('loginpanelwidth', ['35' => '35 %', '45' => '45 %', '55' => '55 %'], '45'));
    $page->add($select('loginoverlay', [
        'light' => $str('overlay_light'), 'medium' => $str('overlay_medium'), 'strong' => $str('overlay_strong'),
    ], 'medium'));
    $page->add($select('loginbackground', [
        'subtle' => $str('loginbg_subtle'), 'canvas' => $str('loginbg_canvas'), 'gradient' => $str('loginbg_gradient'),
    ], 'subtle'));
    $page->add($checkbox('loginlogo', 1));
    $page->add($checkbox('loginshowfooter', 1));
    $page->add(new admin_setting_heading('theme_lyra/loginsecurityheading', $str('loginsecurity'), $str('loginsecurity_desc')));
    $page->add($checkbox('loginfailures', 1));
    $page->add($checkbox('loginfailurenotice', 1));
    $settings->add($page);

    // Tab: Course pages.
    $page = new admin_settingpage('theme_lyra_course', $str('tab_course'));
    $page->add($checkbox('courseheader', 1));
    $page->add($checkbox('courseheaderimage', 1));
    $page->add($checkbox('courseheaderprogress', 1));
    $page->add($checkbox('courseheaderteachers', 1));
    $page->add($checkbox('courseheadercontinue', 1));
    $page->add($checkbox('focusmode', 1));
    $settings->add($page);

    // Tab: Accessibility.
    $page = new admin_settingpage('theme_lyra_a11y', $str('tab_a11y'));
    $page->add($checkbox('a11ypanel', 1));
    $settings->add($page);

    // Tab: Block regions.
    $page = new admin_settingpage('theme_lyra_regions', $str('tab_regions'));
    $page->add(new admin_setting_heading("$component/regionsinfo", '', $str('regionsinfo')));
    $page->add($checkbox('regionsenabled', 1));
    $layouts = [];
    foreach (\theme_lyra\local\regions::LAYOUTS as $layout) {
        $layouts[$layout] = $str('layout_' . $layout);
    }
    $page->add(new admin_setting_configmulticheckbox(
        "$component/regionlayouts",
        $str('regionlayouts'),
        $str('regionlayouts_desc'),
        array_fill_keys(\theme_lyra\local\regions::DEFAULT_LAYOUTS, 1),
        $layouts
    ));
    $columns = [];
    foreach (\theme_lyra\local\regions::COLUMN_OPTIONS as $option) {
        $columns[$option] = $str('regioncolumns_' . $option);
    }
    foreach (\theme_lyra\local\regions::DEFAULT_COLUMNS as $key => $default) {
        $page->add($select('regioncolumns' . $key, $columns, $default));
    }
    $page->add($select('regionbandwidth', [
        'contained' => $str('regionbandwidth_contained'),
        'full' => $str('regionbandwidth_full'),
    ], 'contained'));
    $settings->add($page);

    // Tab: Usability perks.
    $page = new admin_settingpage('theme_lyra_perks', $str('tab_perks'));
    $page->add(new admin_setting_heading("$component/perksinfo", '', $str('perksinfo')));
    foreach (\theme_lyra\local\perks::DEFAULTS as $perk => $default) {
        $page->add($checkbox('perk' . $perk, $default));
    }
    $page->add($textarea('palettelinks'));
    $settings->add($page);

    // Tabs: Catalogue and Builder are provided by local_lyra.
    $haslocal = core_component::get_component_directory('local_lyra') !== null;
    foreach (['catalogue', 'builder'] as $tab) {
        $page = new admin_settingpage('theme_lyra_' . $tab, $str('tab_' . $tab));
        $info = $str($tab . 'info_missing');
        if ($haslocal) {
            $target = $tab === 'builder'
                ? new moodle_url('/local/lyra/manage.php')
                : new moodle_url('/admin/settings.php', ['section' => 'local_lyra_catalogue']);
            $info = $str($tab . 'info_installed') . ' ' . html_writer::link($target, $str($tab . 'info_link'));
        }
        $page->add(new admin_setting_description("theme_lyra/{$tab}info", '', $info));
        $settings->add($page);
    }

    // Tab: Advanced.
    $page = new admin_settingpage('theme_lyra_advanced', $str('tab_advanced'));
    $page->add(new admin_setting_configtextarea(
        "$component/customcss",
        $str('customcss'),
        $str('customcss_desc'),
        '',
        PARAM_RAW,
        60,
        8
    ));
    $setting = new admin_setting_scsscode("$component/scsspre", $str('rawscsspre'), $str('rawscsspre_desc'), '', PARAM_RAW);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    $setting = new admin_setting_scsscode("$component/scss", $str('rawscss'), $str('rawscss_desc'), '', PARAM_RAW);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);
    $settings->add($page);
}

// The page is added at the top of this file: Moodle must not add it a second time.
$settings = null;
