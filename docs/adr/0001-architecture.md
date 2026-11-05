# ADR 0001: Architecture of Lyra by Learnteq

* Status: accepted
* Date: 2026-11-05
* Deciders: Learnteq UG (haftungsbeschränkt), development team

## 1. Context

Lyra is a theme plus page builder for Moodle that targets universities, corporate
academies, schools, training providers and course marketplaces. It must be light,
fast, accessible (WCAG 2.2 AA / BITV 2.0), privacy friendly (no external requests)
and above all safe to upgrade across Moodle releases.

## 2. Verified platform facts (checked 2026-11-05 against the moodle/moodle Git repository)

| Fact | Value | Source |
|---|---|---|
| Moodle 5.2.0 version number | `2026042000.00` (branch `502`) | `public/version.php` at tag `v5.2.0` |
| Moodle 5.3.0 version number | `2026100500.00` (branch `503`, LTS) | `public/version.php` at tag `v5.3.0` |
| Moodle `main` | `6.0dev`, `2026103000.00` | `public/version.php` on `main` |
| Code layout | Since 5.1 all web code lives below `public/`; plugins go to `public/theme`, `public/local`, `public/blocks`, `public/lib/editor/tiny/plugins` | repository tree |
| PHP | 5.3 requires PHP >= 8.3 | `composer.json`, `admin/environment.xml` |
| Database minimums for 5.3 | PostgreSQL 17, MariaDB 11.4, MySQL 8.4 | `admin/environment.xml` |
| Output hooks available | `before_html_attributes`, `before_standard_head_html_generation`, `before_standard_top_of_body_html_generation`, `before_footer_html_generation`, `before_standard_footer_html_generation`, `after_standard_main_region_html_generation`, `before_http_headers`, `after_http_headers`, `before_requirejs_config`, `before_import_map_config`, `extend_url` | `public/lib/classes/hook/output/` |
| Dark mode | Core feature of Boost since 5.3 (not in 5.2): `theme_boost/enablecolourmodes`, `theme_boost/defaultcolourmode`, user preference `theme_boost_colourmode`. Boost sets `data-bs-theme` and `data-colourmode` on `<html>` through `before_html_attributes`. `colour_mode::is_boost_theme()` is true for every theme that lists `boost` in `$THEME->parents`. | `public/theme/boost/classes/colour_mode.php`, `hook_listener.php` |
| Primary navigation | 5.3: rendered by a core React component (`@moodle/lms/core/nav/PrimaryNav`, partial `core/primarymoremenu`) with a server rendered fallback. 5.2: `core/moremenu`. | `public/lib/templates/` |
| Login | 5.2 and 5.3 use a split layout (`core/login_layout`, `core/login_panel`). | `public/theme/boost/templates/core/` |
| Design tokens in core | Moodle Design System tokens (`--mds-*`) are emitted as CSS custom properties; Bootstrap component variables (`--bs-btn-bg` ...) are compiled to literal values. | `lib/bundles/design-system`, `theme/boost/style/moodle.css` |
| AI subsystem | `core_ai\manager::process_action()`, actions `generate_text`, `summarise_text`, `explain_text`, `generate_image`; placements `aiplacement_courseassist`, `aiplacement_editor`. | `public/ai/` |
| Builder primitives | `core/sortable_list`, `core/fragment`, `core_form/modalform`, `core_form/dynamicform` | `public/lib/amd/src`, `public/lib/form/amd/src` |

Consequences for the version files:

* `$plugin->requires = 2026042000;` (Moodle 5.2.0)
* `$plugin->supported = [502, 503];`
* CI runs against `MOODLE_502_STABLE`, `MOODLE_503_STABLE` and `main` (the latter allowed to fail).

## 3. Component names

The names `theme_lyra`, `local_lyra`, `block_lyra` and `tiny_lyra` were checked on
2026-11-05:

* GitHub (repository names and `$plugin->component` declarations): no collision found.
* moodle.org/plugins could **not** be queried from the build environment (network
  policy). This must be confirmed manually before the first submission to the plugin
  directory.

Decision: we use the short names. If the directory check fails, `scripts/rename-prefix.sh`
renames all four components to the fallback prefix `ltlyra` (`theme_ltlyra` ...)
in one mechanical step. The script is part of the repository and covered by the
clean room audit.

## 4. Decision: exactly four components

```
theme_lyra   Boost child theme. Design system, tokens, layouts, header/footer,
             login, settings, setup wizard. No business logic. Works alone.
local_lyra   Builder engine. Section registry, storage, revisions, customizer,
             landing pages, catalogue, forms, AI assist, import/export, presets.
block_lyra   One block that renders a Lyra page (or one section) inside any
             block region.
tiny_lyra    TinyMCE plugin that inserts styled content components. Output uses
             Bootstrap 5 classes and semantic HTML only.
```

Dependencies point in one direction only:

```
block_lyra ──> local_lyra ──(optional, soft)──> theme_lyra
tiny_lyra  ──> (none)
theme_lyra ──> theme_boost
```

`theme_lyra` never calls `local_lyra` directly. Where the theme offers an integration
point (for example "render the builder page for the front page"), it checks
`core_component::get_component_directory('local_lyra')` and a public API class
(`\local_lyra\api`) and silently falls back to Boost behaviour otherwise.

## 5. Decision: styling strategy (upgrade safety first)

1. **Tokens at runtime, SCSS for structure.** All brand decisions (colours, fonts,
   radius, spacing scale, shadows, density, motion) are CSS custom properties
   `--lyra-*`. They are printed as a small `<style>` block in `<head>` by the
   `before_standard_head_html_generation` hook, so changing a colour in the settings
   takes effect on the next page view without recompiling SCSS and without purging
   theme caches.
2. **Bridge layer.** Because Boost compiles Bootstrap component variables to literal
   values, a single SCSS file (`scss/lyra/_bridge.scss`) re-points the Bootstrap
   component variables (`--bs-btn-bg`, `--bs-nav-pills-link-active-bg`, `--bs-link-color-rgb`
   ...) and the relevant `--mds-*` tokens to `--lyra-*` tokens. Plugins that use standard
   Bootstrap markup follow the brand automatically. No plugin specific selectors.
3. **Colour derivation in CSS.** Hover, active and subtle tints are computed with
   `color-mix()` and relative colour syntax, so one brand colour drives all states.
   The PHP side computes contrast ratios only for the settings warning.
4. **Dark mode.** Lyra ships `[data-bs-theme=dark]` token values and relies on the core
   colour mode switch. No own toggle, no own preference.
5. **Logical properties everywhere** (RTL). Stylelint rule bans `left`/`right` physical
   properties in Lyra SCSS.

## 6. Decision: template and renderer overrides

Overrides are allowed only when SCSS, hooks or renderer methods cannot solve the
requirement. Every override is listed in `COMPATIBILITY.md` with the core template,
the core version it was copied from, the reason and a diff command. Phase 1 needs:

* own layout files (`layout/drawers.php`, `layout/login.php`, `layout/frontpage.php`)
  and their layout templates. They compose core partials and are therefore cheap to
  keep in sync.
* `theme_lyra\output\core_renderer` extends `theme_boost\output\core_renderer`
  (body classes, course header, focus mode toggle).
* No override of core activity, course format or form templates.

## 7. Decision: builder rendering model (local_lyra)

* **Server side rendering only.** Every section is a PHP class plus a Mustache template
  plus a JSON schema. The live preview in the customizer calls the Fragment API
  (`local_lyra_output_fragment_section`) and swaps the returned HTML. No client framework.
* **JavaScript budget.** Public pages load at most one small module (`local_lyra/public`,
  lazy features such as counters and tabs). The customizer bundle is loaded only when
  the user is in design mode and has `local/lyra:design`.
* **Section contract.** `\local_lyra\local\section\base` with `get_type()`, `get_schema()`,
  `get_variants()`, `export_for_template()`, `get_cache_scope()`. Third party plugins
  register sections through a hook (`\local_lyra\hook\register_sections`).

## 8. Data model (local_lyra, Phase 2)

```
local_lyra_page
  id, slug (unique), title, pagetype (frontpage|landing|dashboard|login|category|block),
  contextid, publishedrevid (nullable), seo (json), visible, timecreated, timemodified,
  usermodified

local_lyra_revision
  id, pageid (fk), status (draft|published|archived), document (json, long text),
  schemaversion, note, usercreated, timecreated

local_lyra_formsub                        (Phase 4)
  id, pageid (fk), sectionuid, userid (nullable), data (json), fileitemid,
  timecreated, timeexpires

caches (MUC)
  local_lyra/sections   application cache, key = revid + section uid + lang + scope bucket
  local_lyra/ratelimit  application cache for the form spam protection
```

A revision stores the whole page document. This keeps revisions, rollback,
duplication and JSON import/export trivially consistent:

```json
{
  "schemaversion": 1,
  "sections": [
    {
      "uid": "s-6f3a1c",
      "type": "hero",
      "variant": "split",
      "settings": {"heading": "...", "showsearch": true},
      "style": {"background": {"type": "colour", "value": "surface-2"}, "spacing": "l"},
      "visibility": {"audience": "all", "roles": [], "cohorts": [], "langs": [],
                     "from": 0, "until": 0, "devices": ["sm", "md", "lg"]}
    }
  ]
}
```

Visibility is evaluated before the cache lookup, so cached HTML never leaks across
audiences. Sections with user specific data (`get_cache_scope() === 'none'`) are not cached.

## 9. Privacy and security

* `theme_lyra`, `block_lyra`, `tiny_lyra`: `null_provider`.
* `local_lyra`: full provider (form submissions, revision authorship).
* Capabilities: `local/lyra:design`, `local/lyra:publish`, `local/lyra:managecustomhtml`,
  `local/lyra:viewsubmissions`, `local/lyra:useaiassist`.
* No external requests by default: fonts are bundled, no CDN, no analytics.

## 10. Consequences

* Upgrades mainly require re-checking the four layout templates and the bridge
  layer (see `UPGRADING.md`).
* Changing a token is instant; changing the header variant or structural settings
  purges the theme cache (handled by `theme_reset_all_caches` callbacks on those settings only).
* Without `local_lyra` the theme still provides header, footer, login, course header,
  focus mode, presets and dark mode.

## 11. Assumptions (documented instead of asked)

* The "Learnteq" skin uses the brand values published on learnteq.de (Elementor global tokens,
  read 2026-11-05): primary `#117DD6`, accent `#2BE19E`, text `#141B23`, dark `#0C1022`, and the
  house font Poppins (SIL OFL). Because white on `#117DD6` reaches only 4.26:1, the interactive
  primary is shifted to `#1077CB`; the exact brand colour stays available as `--lyra-brand`.
* Fonts: Poppins (Learnteq skin), Fraunces (headings) and Atkinson Hyperlegible Next (text), all SIL OFL 1.1,
  subset to Latin and Latin Extended. Scripts outside that range (Arabic, Hebrew,
  Cyrillic, Greek) fall back to the system font stack.
* The local development site runs on PostgreSQL 16 with a locally relaxed environment
  check, because PostgreSQL 17 could not be installed in the build container. CI must
  use PostgreSQL 17.
