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
 * English strings for theme_lyra.
 *
 * @package    theme_lyra
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['basefontsize'] = 'Base font size';
$string['basefontsize_desc'] = 'Body text size on wide screens. On small screens the size is reduced slightly and headings scale fluidly.';
$string['bodyfont'] = 'Body font';
$string['bodyfont_desc'] = 'Font for body text, navigation and forms. "Lyra Text" is a highly legible font bundled with the theme.';
$string['brandintro'] = 'Lyra separates design decisions (tokens) from structure. Changes on the tabs Brand, Colours and Layout take effect immediately, without purging caches.';
$string['builderinfo_installed'] = 'The page builder is installed. Its settings are available under Site administration > Plugins > Local plugins > Lyra builder.';
$string['builderinfo_missing'] = 'The page builder (local_lyra) is not installed. The theme works fully without it; install it to design landing pages, the front page and the dashboard visually.';
$string['catalogueinfo_installed'] = 'The course catalogue is provided by the Lyra builder. Configure filters and card layouts in its settings.';
$string['catalogueinfo_missing'] = 'The filterable course catalogue is part of the page builder (local_lyra), which is not installed. Moodle\'s standard course listing is styled by the theme.';
$string['choosereadme'] = 'Lyra by Learnteq is a calm, editorial and accessible theme based on Boost. It offers design tokens, five skins, three header and login designs, a course header, focus mode and full dark mode support.';
$string['colour_accent'] = 'Accent colour';
$string['colour_accent_desc'] = 'Used for highlights and decorative details. Text in the accent colour is automatically darkened to stay readable. Leave empty to use the skin value.';
$string['colour_accentdark'] = 'Accent colour (dark mode)';
$string['colour_accentdark_desc'] = 'Accent colour used in dark mode. Leave empty to use the skin value.';
$string['colour_canvas'] = 'Page background';
$string['colour_canvas_desc'] = 'Background of the page. Leave empty to use the skin value.';
$string['colour_canvasdark'] = 'Page background (dark mode)';
$string['colour_canvasdark_desc'] = 'Background of the page in dark mode. Leave empty to use the skin value.';
$string['colour_ink'] = 'Text colour';
$string['colour_ink_desc'] = 'Main text colour. Muted text, lines and shadows are derived from it. Leave empty to use the skin value.';
$string['colour_inkdark'] = 'Text colour (dark mode)';
$string['colour_inkdark_desc'] = 'Main text colour in dark mode. Leave empty to use the skin value.';
$string['colour_primary'] = 'Brand colour';
$string['colour_primary_desc'] = 'Main brand colour for buttons, links and active states. Hover, active and tint shades are derived automatically. Leave empty to use the skin value.';
$string['colour_primarydark'] = 'Brand colour (dark mode)';
$string['colour_primarydark_desc'] = 'Brand colour used in dark mode, usually a lighter shade of the brand colour. Leave empty to use the skin value.';
$string['colour_surface'] = 'Surface colour';
$string['colour_surface_desc'] = 'Background of cards, blocks, menus and dialogs. Leave empty to use the skin value.';
$string['colour_surfacedark'] = 'Surface colour (dark mode)';
$string['colour_surfacedark_desc'] = 'Background of cards, blocks, menus and dialogs in dark mode. Leave empty to use the skin value.';
$string['colourslight'] = 'Light mode';
$string['colourslight_desc'] = 'Each colour is checked against WCAG 2.2 AA. A warning appears below a colour when its contrast is too low.';
$string['coloursdark'] = 'Dark mode';
$string['coloursdark_desc'] = 'Lyra follows the Moodle colour mode setting (Appearance > Boost > Colour modes, available from Moodle 5.3). These colours are used when dark mode is active.';
$string['configtitle'] = 'Lyra';
$string['containerwidth'] = 'Content width';
$string['containerwidth_desc'] = 'Maximum width of header, footer and builder sections.';
$string['contrast_accenttext'] = 'Accent text on page background (automatically adjusted to {$a})';
$string['contrast_buttontext'] = 'Button text on brand colour';
$string['contrast_fail'] = '{$a->label}: contrast {$a->ratio}:1 is below the required {$a->min}:1. Choose a darker or lighter colour.';
$string['contrast_oncanvas'] = 'On page background';
$string['contrast_onsurface'] = 'On surface';
$string['contrast_pass'] = '{$a->label}: contrast {$a->ratio}:1 (at least {$a->min}:1 required)';
$string['courseheader'] = 'Course header';
$string['courseheader_desc'] = 'Shows a course header with image, category, teachers and progress on the course page.';
$string['courseheaderimage'] = 'Show course image';
$string['courseheaderimage_desc'] = 'Shows the course image from the course settings in the course header.';
$string['courseheaderprogress'] = 'Show progress';
$string['courseheaderprogress_desc'] = 'Shows the completion progress of the current learner when completion tracking is enabled in the course.';
$string['courseheaderteachers'] = 'Show teachers';
$string['courseheaderteachers_desc'] = 'Shows up to three course contacts (Site administration > Appearance > Courses > Course contacts).';
$string['courseprogress'] = 'Your progress';
$string['courseteachers'] = 'Teachers';
$string['customcss'] = 'Custom CSS';
$string['customcss_desc'] = 'CSS added to every page at runtime, without recompiling. Use the Lyra tokens, for example var(--lyra-primary).';
$string['density'] = 'Density';
$string['density_airy'] = 'Airy';
$string['density_comfortable'] = 'Comfortable';
$string['density_compact'] = 'Compact';
$string['density_desc'] = 'Scales the vertical spacing of course sections and builder sections.';
$string['focusmode'] = 'Focus mode';
$string['focusmode_desc'] = 'Offers learners a button on course and activity pages that hides navigation, drawers and footer for distraction free learning.';
$string['font_brand'] = 'Lyra Brand (Poppins, Learnteq house font)';
$string['font_custom'] = 'Uploaded font';
$string['font_display'] = 'Lyra Display (serif)';
$string['font_system'] = 'System font';
$string['font_text'] = 'Lyra Text (sans serif)';
$string['fontbodyfile'] = 'Body font file';
$string['fontbodyfile_desc'] = 'Variable WOFF2 file used when the body font is set to "Uploaded font". The font is served from this site; no external requests.';
$string['fontheadingfile'] = 'Heading font file';
$string['fontheadingfile_desc'] = 'Variable WOFF2 file used when the heading font is set to "Uploaded font".';
$string['footer_columns'] = 'Columns';
$string['footer_compact'] = 'Compact (one row)';
$string['footer_none'] = 'Off (Moodle standard footer only)';
$string['footerabout'] = 'About text';
$string['footerabout_desc'] = 'Short text below the logo in the first footer column.';
$string['footercolumns'] = 'Link columns';
$string['footercolumns_desc'] = 'One entry per line. A line starting with # starts a new column with that heading; other lines are "Text|URL". Up to four columns. Example:<br><code># Learn<br>All courses|/course/index.php<br>Help|https://example.org/help</code>';
$string['footercopyright'] = 'Copyright line';
$string['footercopyright_desc'] = 'Use {year} for the current year and {site} for the site name. Leave empty for "© {year} {site}".';
$string['footerlangmenu'] = 'Language selector';
$string['footerlangmenu_desc'] = 'Shows the language selector in the footer when more than one language is installed.';
$string['footerlayout'] = 'Footer layout';
$string['footerlayout_desc'] = 'Lyra adds a site footer. The Moodle help button and debugging output always remain available.';
$string['footerlegal'] = 'Legal links';
$string['footerlegal_desc'] = 'Links in the bottom row, for example imprint and privacy policy. One "Text|URL" per line.';
$string['footerlogos'] = 'Partner logos';
$string['footerlogos_desc'] = 'Up to eight logos. The file name becomes the alternative text, so name files after the partner, for example "University-of-Example.svg".';
$string['footersocial'] = 'Social media';
$string['footersocial_desc'] = 'One "network|URL" per line. Supported networks: bluesky, facebook, github, instagram, linkedin, mastodon, threads, tiktok, x, xing, youtube, website, email.';
$string['frompreset'] = 'From skin';
$string['header_centered'] = 'Centered logo';
$string['header_classic'] = 'Classic';
$string['header_transparent'] = 'Transparent above hero (front page)';
$string['headingfont'] = 'Heading font';
$string['headingfont_desc'] = 'Font for headings. "Lyra Display" is an expressive serif for an editorial look.';
$string['headersticky'] = 'Sticky behaviour';
$string['headersticky_desc'] = 'Fixed keeps the header always visible. Smart hides it while scrolling down and shows it again when scrolling up, as long as no drawer is open.';
$string['headervariant'] = 'Header design';
$string['headervariant_desc'] = 'The transparent design is used on the front page when it starts with a builder hero; all other pages use the classic design.';
$string['invalidcolour'] = 'Enter a hex colour such as #1f4e79.';
$string['login_centered'] = 'Centered card';
$string['login_fullbg'] = 'Full screen background';
$string['login_split'] = 'Split screen with image';
$string['logindesign'] = 'Login design';
$string['logindesign_desc'] = 'Layout of the login page.';
$string['loginheading'] = 'Login heading';
$string['loginheading_desc'] = 'Heading in the brand panel of the split design. Leave empty to use the site name.';
$string['loginimage'] = 'Login image';
$string['loginimage_desc'] = 'Image for the split and full screen designs. Recommended: at least 1600 px wide, WebP or JPEG.';
$string['logintext'] = 'Login text';
$string['logintext_desc'] = 'Text below the heading in the split design. Moodle\'s instructions setting (auth_instructions) takes precedence when set.';
$string['logos'] = 'Logos';
$string['logos_desc'] = 'Lyra uses the Moodle logo settings, so the same logos appear in the app and in emails.';
$string['logos_link'] = 'Open logo settings';
$string['megamenu'] = 'Mega menu';
$string['megamenu_desc'] = 'Uses the Moodle custom menu syntax. Top level lines open a panel, lines with one dash become column headings, lines with two dashes become links. Example:<br><code>Programmes<br>-Degrees<br>--Bachelor|/local/lyra/page.php?slug=bachelor<br>-Continuing education<br>--Certificates|/course/index.php?categoryid=3</code>';
$string['motion'] = 'Animations';
$string['motion_desc'] = 'Subtle transitions. They are always switched off for people who prefer reduced motion in their operating system.';
$string['percentcomplete'] = '{$a} % complete';
$string['pluginname'] = 'Lyra';
$string['preset'] = 'Skin';
$string['preset_academy'] = 'Corporate academy';
$string['preset_academy_desc'] = 'Focused and efficient, teal and indigo, compact.';
$string['preset_desc'] = 'A skin sets colours, fonts, radius, density and shadows in one click. Individual values on the other tabs override the skin.';
$string['preset_learnteq'] = 'Learnteq';
$string['preset_learnteq_desc'] = 'Ink blue and fresh green from the Learnteq brand, set in Poppins.';
$string['preset_marketplace'] = 'Course marketplace';
$string['preset_marketplace_desc'] = 'Vivid coral and teal, card friendly.';
$string['preset_school'] = 'School';
$string['preset_school_desc'] = 'Friendly violet and sun yellow, generous rounding.';
$string['preset_university'] = 'University';
$string['preset_university_desc'] = 'Navy and brass, serif headings, airy.';
$string['privacy:metadata:preference:focusmode'] = 'Whether the user has switched on focus mode on course pages.';
$string['radius'] = 'Corner radius';
$string['radius_desc'] = 'Base radius for cards, buttons and fields. Smaller and larger radii are derived from it.';
$string['rawscss'] = 'Raw SCSS';
$string['rawscss_desc'] = 'SCSS appended at the end. Changing it recompiles the theme.';
$string['rawscsspre'] = 'Raw initial SCSS';
$string['rawscsspre_desc'] = 'SCSS variables set before Bootstrap is compiled. Changing it recompiles the theme.';
$string['setupdone'] = 'Lyra is set up. You can refine every detail in the theme settings.';
$string['setupfinish'] = 'Apply and finish';
$string['setupintro'] = 'Four short steps and your site has its own look. Everything can be changed later.';
$string['setuplogo'] = 'Logo';
$string['setupprimary'] = 'Brand colour';
$string['setupprimary_help'] = 'Optional. Leave empty to use the colour of the selected skin. The theme warns you on the settings page if the colour does not have enough contrast.';
$string['setupprompt'] = 'Give your site its own look with the Lyra setup wizard.';
$string['setupskip'] = 'Not now';
$string['setupstart'] = 'Start setup';
$string['setupstep_colour'] = '3. Brand colour';
$string['setupstep_layout'] = '4. Header and login';
$string['setupstep_logo'] = '1. Logo';
$string['setupstep_logo_desc'] = 'SVG or PNG with transparent background works best. The logo is stored in the Moodle logo setting.';
$string['setupstep_preset'] = '2. Skin';
$string['setupwizard'] = 'Setup wizard';
$string['shadow'] = 'Depth';
$string['shadow_desc'] = 'Shadow style for cards, menus and dialogs.';
$string['shadow_lifted'] = 'Lifted';
$string['shadow_none'] = 'Flat';
$string['shadow_soft'] = 'Soft';
$string['social_bluesky'] = 'Bluesky';
$string['social_email'] = 'Email';
$string['social_facebook'] = 'Facebook';
$string['social_github'] = 'GitHub';
$string['social_instagram'] = 'Instagram';
$string['social_linkedin'] = 'LinkedIn';
$string['social_mastodon'] = 'Mastodon';
$string['social_threads'] = 'Threads';
$string['social_tiktok'] = 'TikTok';
$string['social_website'] = 'Website';
$string['social_x'] = 'X';
$string['social_xing'] = 'XING';
$string['social_youtube'] = 'YouTube';
$string['sticky_fixed'] = 'Fixed';
$string['sticky_smart'] = 'Smart (hide while scrolling down)';
$string['tab_advanced'] = 'Advanced';
$string['tab_brand'] = 'Brand';
$string['tab_builder'] = 'Builder';
$string['tab_catalogue'] = 'Catalogue';
$string['tab_colours'] = 'Colours and fonts';
$string['tab_course'] = 'Course pages';
$string['tab_footer'] = 'Footer';
$string['tab_header'] = 'Header';
$string['tab_layout'] = 'Layout';
$string['tab_login'] = 'Login';
$string['typescale'] = 'Type scale';
$string['typescale_desc'] = 'Ratio between heading levels on wide screens. Larger ratios create more contrast between headings and text.';
$string['typescale_fourth'] = 'Expressive (1.333)';
$string['typescale_major'] = 'Balanced (1.25)';
$string['typescale_minor'] = 'Subtle (1.2)';
$string['typography'] = 'Typography';
