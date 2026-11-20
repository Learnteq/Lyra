# Upgrading checklist for new Moodle versions

Run this list for every new Moodle major release and for every Lyra release.

## 1. Versions

- [ ] Read `public/version.php` of the new release and note `$version` and `$branch`.
- [ ] Update `$plugin->supported` (and, if support for the oldest version ends, `$plugin->requires`) in all four `version.php` files.
- [ ] Add the new branch to `.github/workflows/ci.yml`.

## 2. Core output changes

- [ ] Read `public/theme/boost/UPGRADING.md` and `public/lib/UPGRADING.md` (sections Output, Theme, Hooks).
- [ ] For each row in `COMPATIBILITY.md` > "Overrides and copies of core code", run the diff command and port relevant core changes.
- [ ] Check that the hooks listed in `COMPATIBILITY.md` still exist under `public/lib/classes/hook/output/` and keep their method names (`add_html`, `add_attribute`).
- [ ] Check `theme_boost\colour_mode` (dark mode) for renamed settings or preferences.
- [ ] Check `core\navigation\output\primary` and `core/primarymoremenu` (React primary navigation).
- [ ] Check the drawer positions with a drawer open (course index, block drawer): Moodle 5.3 anchors open drawers next to the centred content (`$course-content-maxwidth`) instead of the window edge. Everything Lyra puts directly into `#page` (announcement, ticker, block bands, footer content) must stay clear of them; see `_options.scss`.
- [ ] Check new site settings that hide pages Lyra builds on. Since Moodle 5.2 the Home page ("Enable Home", `enablemyhome`) is off on new sites, so a Lyra front page never shows there; the Builder page list warns about it. Behat sites are new sites: set such settings in the scenario.
- [ ] Check the default home page in Behat: "I am on site homepage" may land on the dashboard; open `/?redirect=0` explicitly.

## 3. SCSS and tokens

- [ ] Compile the theme with developer debugging on and check for warnings.
- [ ] Compare Bootstrap component variables in `theme/boost/style/moodle.css` with `scss/lyra/_bridge.scss` (new components, renamed variables).
- [ ] Check new `--mds-*` design system tokens that should follow the brand colour.
- [ ] Re-test RTL output for `@container` support (see known core issues); remove workarounds once fixed.

## 4. Tests

- [ ] `vendor/bin/phpunit --testsuite theme_lyra_testsuite` (and the other Lyra suites).
- [ ] Behat: `--tags=@theme_lyra` in Light, Dark and with an RTL language.
- [ ] Accessibility check (axe) and Lighthouse on the front page, login, dashboard and a course page.

## 5. Visual check

Light and Dark, LTR and RTL, desktop and 390 px:
login (3 designs), dashboard, my courses, course page (all core formats), quiz attempt,
forum discussion, assignment submission, H5P, gradebook, admin settings, user profile.

## 6. Release

- [ ] Update `CHANGES.md`.
- [ ] Run `scripts/cleanroom-audit.sh` and `scripts/build-zips.sh`.
