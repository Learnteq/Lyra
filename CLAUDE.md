# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Lyra by Learnteq: four Moodle plugins in one repository, released together with one shared version number.

| Directory | Component | Moodle install path (5.1+ / 5.0) | Role |
|---|---|---|---|
| `theme/lyra` | `theme_lyra` | `public/theme/lyra` / `theme/lyra` | Boost child theme. Works alone. |
| `local/lyra` | `local_lyra` | `public/local/lyra` | Page builder, section registry, catalogue, events, ticker, gamification, forms, AI |
| `blocks/lyra` | `block_lyra` | `public/blocks/lyra` | Shows a builder page in a block. Depends on the exact `local_lyra` version. |
| `tiny/lyra` | `tiny_lyra` | `public/lib/editor/tiny/plugins/lyra` | TinyMCE components that output plain HTML with `lyra-*` classes |

There is no Moodle checkout, `package.json` or Composer file at the root. Nothing here runs on its own: PHPUnit, Behat, the PHP code checker and the SCSS compiler only exist inside a Moodle installation. Locally you can only run `php -l`, shell scripts and the QA scripts against a running site.

## Branches (two Moodle lines)

* `main` is the Moodle 5.2/5.3 line. `MOODLE_500_STABLE` is the Moodle 5.0/5.1 line with releases `<version>+moodle50`. Production for Learnteq runs 5.0.
* Changes land on `main` first and are cherry-picked to `MOODLE_500_STABLE`; the two lines differ in details (for example the card image class in Moodle 5.0 is `.card-img-top`, not `.dashboard-card-img`). Check the rendered markup of the target Moodle version before writing selectors.
* Work on `feature/<topic>` or `fix/<topic>`; never commit to `main` directly. See `CONTRIBUTING.md` for conventional commits and the release process.

## Commands

Everything below runs inside a Moodle checkout with the plugins installed (`public/` prefix from 5.1 on):

```bash
vendor/bin/phpunit --filter theme_lyra                          # one component
vendor/bin/phpunit --filter presets_test                        # one test class (or one method: presets_test::test_name)
vendor/bin/behat --config <behat_dataroot>/behatrun/behat/behat.yml --tags=@theme_lyra
vendor/bin/behat --config <...>/behat.yml --name "Part of the scenario name"   # one scenario
grunt amd --root=public/theme/lyra                              # build ES modules in amd/src
```

Repository scripts (bash, from the repository root):

```bash
scripts/check-versions.sh [vX.Y.Z]   # all four version.php agree, release step allowed after previous CHANGES.md section
scripts/cleanroom-audit.sh           # forbidden vendor names, en dashes, external URLs, tracking snippets
scripts/build-zips.sh                # ZIPs into dist/ (gitignored); root folder inside the ZIP is `lyra`
scripts/release-check.sh             # all five test types, writes docs/qa/QA-<release>.de.md (needs a test site, see docs/qa/README.md)
```

`tests/qa/*.js` (axe, keyboard, load, e2e, security, budget) run against a live Moodle test site configured through `tests/qa/config.json` (gitignored, example in `config.example.json`, passwords from `LYRA_QA_*_PASSWORD` environment variables). Never point them at the production site.

To build a ZIP for another commit than the working tree (used for the 5.0 packages):

```bash
git -c core.autocrlf=false -c core.eol=lf archive --format=zip --prefix=lyra/ -o "dist/theme_lyra-<release>.zip" "<commit>:theme/lyra"
```

## CI

`.github/workflows/ci.yml` uses `moodle-plugin-ci` per component: phplint, phpmd, phpcs (`--max-warnings 0`, line length 132), phpdoc, validate, savepoints, mustache, grunt, PHPUnit (`--fail-on-warning`) and Behat with `--scss-deprecations`. Pull requests run a lean 4-job matrix; the full matrix only runs on demand (`gh workflow run ci.yml --ref <branch> -f full=true`). Docs-only changes start no run. The `theme` job installs `local_lyra` as an extra plugin, and `block_lyra` needs it too.

Behat scenarios run Chrome with a window of at least about 500 px: to test phone widths the steps in `theme/lyra/tests/behat/behat_theme_lyra.php` open the page in a 375 px same-origin iframe (`I open "..." as a Lyra phone page`).

## Architecture

**Tokens instead of literal colours.** `theme/lyra/classes/local/tokens.php` resolves the admin settings (skin from `presets.php`, brand colours via `colour.php` with WCAG contrast maths, fonts from `fonts.php`) into CSS custom properties `--lyra-*` on `<html>`. The Sass in `theme/lyra/scss/` only references `var(--lyra-*)`; `_bridge.scss` maps Bootstrap component variables to these tokens so plugins need no Lyra specific CSS. `scss/pre.scss` sets compile time Bootstrap defaults (for example `$course-content-maxwidth` follows `--lyra-container`). The live customizer (`classes/local/customizer.php`) renders its preview with the same `tokens::css()`, so preview equals saved result. Preset tests fail when a skin misses WCAG AA.

**Core copies.** `layout/drawers.php`, `templates/drawers.mustache`, `templates/header.mustache` and the login layout are copies of Boost files with marked additions. Every copy and override is listed with a diff command in `COMPATIBILITY.md`; add new overrides there and re-check them on every Moodle upgrade (`UPGRADING.md`). The renderer (`classes/output/core_renderer.php`) calls the parent and adds body classes in `body_attributes()`: the page's own `add_body_class()` throws once output has started, so extra classes go into the `$additionalclasses` list given to the parent. Output hooks live in `classes/hook_listener.php`.

**Builder (`local_lyra`).** A page is a list of sections. A section type is a class extending `\local_lyra\local\section\base`, a JSON schema in `schemas/`, a Mustache template in `templates/sections/` and language strings; plugins register types through the `register_sections` hook (`db/hooks.php`). `schema.php` validates, the editor (`amd/src/editor.js`) builds its forms from the schemas, `page_manager.php` handles drafts, publishing and rollback, `api.php` is the public entry (`render_page()`, `frontpage_html()`, `ticker_html()`, `events_html()`). Section output is cached; override `get_cache_scope()` and `get_cache_key_parts()` when it depends on the viewer. Escape with `$this->text()`, `$this->html()`, `$this->url()`, never print raw settings. `classes/engagement/` holds the feature modules (events, ticker, gamification, activity, popups, progress, forms, catalogue), each with its own enable switch. The catalogue and card styles are in `local/lyra/styles.css`, the theme's counterparts in `theme/lyra/scss/lyra/_catalogue.scss` and `_moodle.scss`.

**Admin pages.** `theme/lyra/settings.php` adds the main page `themesettinglyra` at the top of the file (outside `fulltree`) so the Appearance tab always links to it, and sets `$settings = null` at the end so Moodle does not add it a second time. `local/lyra/settings.php` holds the builder and catalogue settings. The `admin_navigation_test` PHPUnit test guards this.

**Documentation is part of the product.** `docs/DEVELOPER-GUIDE.md` is the API reference (section API, tokens, regions, customizer, fonts); `docs/adr/0001-architecture.md` has the decisions and verified Moodle facts; user guides in `docs/*GUIDE*.de.md` have screenshots that `tests/qa/docs-screenshots.js` regenerates after every interface change.

## Rules that are easy to miss

* Clean room: nothing copied from other themes. Names of commercial themes are forbidden anywhere (the audit script checks); also no en dash characters in texts, strings or docs, and no external URLs or CDN requests (privacy).
* Use logical CSS properties and `--lyra-*` tokens; no `@container`, and mixed unit `clamp()/min()/max()` must be interpolated in Sass: `#{"clamp(1rem, .5rem + 2vw, 2rem)"}`.
* Code and comments in English, admin documentation in German, language strings in EN and DE. GPL header with `@copyright 2026 Learnteq UG (haftungsbeschränkt)`.
* Every release bumps `release`, `version` (`YYYYMMDDXX`) and `maturity` in all four `version.php` files plus the `block_lyra` dependency, and adds a dated section to `CHANGES.md` (`docs/VERSIONING.de.md`: one release per week, no jump to a stable version while the release plan has open items). Interface changes also go into `CHANGES.md` and the guides.
* Budget: at most 40 KB extra CSS (gzip) and 30 KB extra JS.
* Before any production delivery all five test types run on exactly that commit; each finding gets a test that fails before and passes after its fix, and the QA report lists what was not tested (`docs/qa/`, `DEPLOY.md`). Delivery, tags and releases happen only on explicit instruction; no passwords, keys or tokens in the repository.
