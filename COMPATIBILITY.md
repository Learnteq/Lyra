# Compatibility

Status: 1.0.0-beta.4+moodle50 (theme_lyra, local_lyra, block_lyra, tiny_lyra), 2026-11-06.

This is the maintenance branch `MOODLE_500_STABLE` for Moodle 5.0 and 5.1. Moodle 5.2 and 5.3
are supported by `main`.

## Supported platforms and test matrix

| Platform | Supported | Tested |
|---|---|---|
| Moodle 5.3 LTS | yes (primary) | 5.3+ build 20261030: PHPUnit (80 tests), Behat without JavaScript (17 scenarios), Playwright browser tests, axe, Lighthouse |
| Moodle 5.2 | yes | 5.2.4+ build 20261030: install, upgrade, browser smoke tests of all pages, editor, customizer, Tiny components, font library |
| Moodle `main` (6.0dev) | CI only, allowed to fail | not run locally |
| PHP 8.3 | yes | 8.3.6 |
| PHP 8.4 | yes | not available in the build container; CI matrix covers it |
| PostgreSQL | 17 (5.3 minimum), 16 for 5.2 | 16.15 (environment check relaxed in the local test copy only) |
| MariaDB | 11.4 (5.3 minimum) | 10.11.14: all PHPUnit suites and privacy compliance tests pass (environment check relaxed in the local test copy only) |
| MySQL 8.4 | expected (no MySQL specific SQL) | not tested |
| Browsers | current Chrome, Edge, Firefox, Safari | Chromium 1243 (Playwright); other engines not tested |

Notes:
- PostgreSQL 17 and MariaDB 11.4 were not installable in the build container. Lyra uses only the
  Moodle DML API with parameters and no database specific SQL. CI must run on the official minimums.
- Upgrade path: both test sites were upgraded step by step through every Lyra version since 0.1.0;
  `admin/cli/check_database_schema.php` reports "Database structure is ok" on 5.3 and 5.2.
- Behat with JavaScript needs ChromeDriver, which could not be downloaded in the build container.
  The JavaScript scenarios (`@javascript`) run in CI; the same flows were tested with Playwright.

## Moodle 5.0 branch: tested

| Platform | Tested |
|---|---|
| Moodle 5.0.11 (build 20261005), PHP 8.3, PostgreSQL 16 | install, upgrade, PHPUnit (84 tests), browser check of 20 pages as visitor, learner and admin without PHP or JavaScript errors, axe on 10 pages light and dark, desktop and phone (0 violations), keyboard check (no findings) |
| Moodle 5.0 and 5.1, PHP 8.2 and 8.4, PostgreSQL 15 (5.1 minimum, 5.0 needs 14), MariaDB 10.11, MySQL 8.4 | CI matrix of this branch |

## Differences between Moodle 5.0/5.1 and 5.2 handled by this branch

| Area | 5.0 and 5.1 | 5.2 and later | Lyra |
|---|---|---|---|
| Course index drawer heading | no `theme_boost/courseindexdrawerheading` | partial exists | rendered only with `lyra.compat.moodle52` |
| Drawer toggle icons | `t/index_drawer`, `t/blocks_drawer` | `e/sidebar_left`, `e/sidebar_right` | chosen by `lyra.compat.moodle52` |
| Tertiary navigation | overflow menu is a `url_select` (`core/url_select`) | `select_menu` (`core/tertiary_navigation_selector`) | detected by type in `layout/drawers.php` |
| Code location | 5.0: no `public/` folder; 5.1: web code under `public/` | web code under `public/` | install path depends on the Moodle version |

## Overrides and copies of core code

Every place where Lyra copies or overrides core output is listed here. Re-check each
entry on every Moodle upgrade (see `UPGRADING.md`).

| Lyra file | Core source | Core version copied | Reason | Diff check |
|---|---|---|---|---|
| `theme/lyra/layout/drawers.php` | `theme/boost/layout/drawers.php` | 5.3+ build 20261030 | Adds the Lyra context (header variant, mega menu, footer, JSON-LD) through `layout_context::extend()`. The Boost part is unchanged and marked with begin/end comments. | `diff <(sed -n '/Begin of Boost logic/,/End of Boost logic/p' theme/lyra/layout/drawers.php) theme/boost/layout/drawers.php` |
| `theme/lyra/templates/drawers.mustache` | `theme/boost/templates/drawers.mustache` | 5.3+ build 20261030 | Additions only: `theme_lyra/header` instead of `theme_boost/navbar`, announcement bar, news ticker, Lyra block regions (band top, above and below the content, band bottom), builder content and the core main content token in one `role="main"` element (`lyra_main_content_token()`), Lyra site footer (a `<footer>` landmark) before `theme_boost/footer`, which sits in a named `<aside>` when the Lyra footer is shown, JSON-LD after `<body>`, `theme_lyra/header` JS init, 5.2/5.3 navigation switches. | `diff theme/boost/templates/drawers.mustache theme/lyra/templates/drawers.mustache` and expect only those hunks plus the doc block. |
| `theme/lyra/templates/header.mustache` | `theme/boost/templates/navbar.mustache` | 5.3+ build 20261030 | Header variants, mega menu slot, focus mode toggle. Reuses `core/primarymoremenu`, `core/user_menu`, `theme_boost/language_menu`, `theme_boost/primary-drawer-mobile` unchanged. | `diff theme/boost/templates/navbar.mustache theme/lyra/templates/header.mustache` |
| `theme/lyra/layout/login.php` + `templates/login.mustache` | `theme/boost/layout/login.php`, `theme/boost/templates/login.mustache`, `core/login_layout` | 5.3+ build 20261030 | Three login designs. Keeps the ids `page`, `page-content`, `region-main`, `region-main-box` and the `.login-container` wrapper that core and Behat rely on. Honours `auth_instructions` like Boost. | Compare structure with `theme/boost/templates/core/login_layout.mustache`. |
| `theme/lyra/classes/local/regions.php` (`$THEME->layouts`) | `theme/boost/config.php` layouts | 5.2 and 5.3 (identical) | Lyra declares the layouts to add its block regions. Files are still taken from Boost where Lyra ships none. | `diff` the layout keys, files, regions and options against `theme/boost/config.php`; `regions_test` checks the structure. |
| `theme/lyra/scss/lyra/_moodle.scss` (mod_assign block) | `mod/assign/styles.css` | 5.0 to 5.3 | mod_assign sets fixed light colours for status cells and grading table rows (`white`, `black`, `#efefef`). In dark mode only, Lyra replaces them with tinted surfaces. | `grep -n "white\|black\|#ef" mod/assign/styles.css` and compare the class names with the block in `_moodle.scss`. |
| `theme/lyra/classes/output/core_renderer.php` | extends `theme_boost\output\core_renderer` | 5.3 | `body_attributes()` adds classes and calls the parent; `full_header()` puts the dashboard greeting after the opening `<header>` of the unchanged parent output and wraps it on course pages; `lyra_main_content_token()` returns the protected `unique_main_content_token`. | Check that both parent methods and the `unique_main_content_token` property still exist, and that the page header still starts with `<header`. |

No core activity, course format, form or block template is overridden.

## Differences between Moodle 5.2 and 5.3 handled by Lyra

| Area | 5.2 | 5.3 | Lyra |
|---|---|---|---|
| Primary navigation partial | `core/moremenu` | `core/primarymoremenu` (React) | `lyra.compat.moodle53` switch in `header.mustache` |
| Secondary navigation partial | `core/moremenu` | `core/secondarymoremenu` | switch in `drawers.mustache` |
| Course index drawer controls block | `drawerheadercontent` | `drawercontrols` | both blocks supplied; the parent template uses the one it knows |
| Colour modes (dark mode) | not available | core feature | from 5.3 the core colour modes apply; on 5.0 to 5.2 the Lyra setting "Dark mode on this Moodle version" (off, follow the device, always dark) sets `data-bs-theme`, and `_moodle.scss` re-points colours that Boost compiles as fixed values (navigation, tabs, section titles, light boxes, tables, `text-dark`) |
| Main region | white card | transparent | made transparent on both |

Mustache loads partials lazily, so a partial that only exists in 5.3 is never requested on 5.2.

## Notes on core behaviour

- The visual editor uses `core/sortable_list`, `core/fragment`, `core/ajax` and native `<dialog>`; all are available unchanged in 5.2 and 5.3 (tested on both).

- Moodle 5.3 brings its own password reveal button on the login form (`toggle-sensitive`); the Lyra perk skips fields that already have one and only adds the caps lock warning there.
- `block_instances.defaultregion` is limited to 16 characters; the Lyra region names respect this.

## Hooks used

| Hook | Purpose |
|---|---|
| `core\hook\output\before_standard_head_html_generation` | Runtime design tokens, font preload, custom CSS |
| `core\hook\output\before_html_attributes` | `data-lyra-header`, `data-lyra-sticky`, `data-lyra-focus`, `data-lyra-layout`, `data-lyra-headerstyle` and the display preferences (`data-lyra-textsize` ...) on `<html>` (no flash of wrong layout) |
| `core\hook\output\before_standard_top_of_body_html_generation` | Setup wizard prompt for administrators |

No legacy `*_before_standard_html_head` or `*_before_footer` callbacks are used.

## Dark mode

Lyra uses the core colour mode feature of Boost (`theme_boost/enablecolourmodes`).
It does not add its own switch or preference. `colour_mode::is_boost_theme()` is true
for Lyra because `boost` is its parent, so the core switch, the `data-bs-theme`
attribute and the early "auto" script all work unchanged. Lyra contributes dark values
for its tokens under `html:root[data-bs-theme=dark]`.

## Known core issues affecting themes

| Issue | Effect | Lyra workaround |
|---|---|---|
| RTL stylesheet generation drops the selectors of rules inside `@container` blocks (observed in 5.3+ build 20261030; core's own report builder rule is affected too). | Container queries do not work for right to left languages. | Lyra uses intrinsic layouts (flex wrapping, `auto-fit` grids, media queries) instead of `@container`. To be reported to the Moodle tracker. |
| Core block_myoverview uses a literal white background for `.whitebutton .btn-secondary` (also in Boost dark mode). | White button in dark mode. | `_moodle.scss` points the core class `whitebutton` to the surface token. |
| Boost anchors open drawers to the compiled content width (`$course-content-maxwidth`, rem based). | Changing the content width or the root font size at runtime makes drawers overlap the content. | Boxed only frames the content, full width widens it only without open drawers, and the text size option scales the Lyra type scale instead of the root font size. |
| scssphp's `@extend` resolution emits "Array to string conversion" warnings for `:has()` selectors that contain attribute selectors. | PHP warnings during theme compilation. | Lyra uses the body class `lyra-has-hero` instead of `:has([data-lyra-hero])`. |
| `core/usermenu` JavaScript (5.3+ build 20261030) throws "Cannot read properties of null (reading 'classList')" on window resize for visitors who are not logged in. | Console error only, no visible effect. Same in Boost. | None needed; to be reported to the Moodle tracker. |
| Moodle 5.2 `theme/font.php` serves no files from subfolders of `fonts/` (5.3 does). | Fonts in `fonts/library/` return 404 on 5.2. | Library fonts are stored flat as `fonts/lib-*.woff2`; licences stay in `fonts/library/`. |
| scssphp evaluates `clamp()`/`min()` arithmetic with mixed units. | Compilation error "Incompatible units". | Values with `clamp()`, `min()` or `max()` are interpolated as strings. |

## Core pages checked in this phase

Manually checked with screenshots (Light, Dark, LTR, RTL, 390 px mobile) on Moodle 5.3:
login page (all three designs), dashboard, course page (topics format) as learner and
teacher, course category listing, theme settings, setup wizard.

Not yet checked (planned for Phase 5 with the full matrix): every core course format,
H5P, BigBlueButton, Quiz, Forum, Assignment, Moodle App, Activity overview, and the
plugins Tiles format, Level Up XP, Custom certificate, Questionnaire, Attendance,
Board and Zoom.

## Third party plugins

Rule: plugins use Bootstrap 5 and Moodle standard markup. Lyra styles them through
Bootstrap component variables (`scss/lyra/_bridge.scss`) and design tokens. There are
no plugin specific selectors.
