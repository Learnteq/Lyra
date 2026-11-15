# Lyra developer guide

This guide covers the theme layer and the section API of `local_lyra`.

## Repository layout

```
theme/lyra/                 theme_lyra (Boost child theme)
  classes/local/colour.php  colour maths (WCAG contrast, mixing)
  classes/local/presets.php skins
  classes/local/tokens.php  token engine (resolve + render CSS custom properties)
  classes/local/linklist.php parser for footer and link settings
  classes/output/           renderer and layout context
  classes/hook_listener.php output hooks
  layout/                   drawers.php and login.php (see COMPATIBILITY.md)
  scss/pre.scss             compile time Bootstrap defaults
  scss/lyra.scss            structure layer entry point
  scss/lyra/_bridge.scss    Bootstrap component variables -> tokens
docs/                       ADR, guides
scripts/                    build, audit and rename helpers
```

## Design tokens

All brand values are CSS custom properties on `<html>`:

| Group | Tokens |
|---|---|
| Colour roles | `--lyra-brand` (exact brand colour, decorative only), `--lyra-primary` (interactive, AA safe), `--lyra-on-primary`, `--lyra-primary-hover`, `--lyra-primary-active`, `--lyra-primary-subtle`, `--lyra-primary-line`, `--lyra-accent`, `--lyra-accent-strong`, `--lyra-on-accent`, `--lyra-accent-subtle`, `--lyra-ink`, `--lyra-ink-muted`, `--lyra-canvas`, `--lyra-surface`, `--lyra-surface-2`, `--lyra-surface-3`, `--lyra-line`, `--lyra-line-strong`, `--lyra-link`, `--lyra-link-hover`, `--lyra-focus`, and `*-rgb` triplets |
| Typography | `--lyra-font-heading`, `--lyra-font-body`, `--lyra-font-mono`, `--lyra-step-n2` ... `--lyra-step-6` (fluid `clamp()` scale) |
| Shape and depth | `--lyra-radius-s/m/l/xl/pill`, `--lyra-shadow-1/2/3` |
| Space and size | `--lyra-density` (multiplier), `--lyra-container` |
| Motion | `--lyra-duration-1/2/3` (0 ms when motion is off or reduced), `--lyra-ease` |

Rules for SCSS in Lyra and in plugins that want to match Lyra:

* Use tokens, never literal colours. Use `var(--lyra-ink-muted)` for secondary text.
* Use logical properties (`margin-inline-start`, `inset-inline-end`, `border-block-end`).
* Do not use `@container` (see COMPATIBILITY.md, RTL issue) and avoid `:has()` with
  attribute selectors (scssphp warning).
* Interpolate `clamp()`, `min()` and `max()` with mixed units: `padding: #{"clamp(1rem, .5rem + 2vw, 2rem)"};`

Plugins do not need Lyra specific CSS: Bootstrap components already follow the tokens
through the bridge layer.

## Adding a skin

1. Add an entry to `presets::definitions()` with all keys of `presets::base()`.
2. Add `preset_<name>` and `preset_<name>_desc` to both language files.
3. Run the PHPUnit test `presets_test`: it fails if any text, link, muted text or button
   label in the new skin misses WCAG AA in light or dark mode.

## Extending the header or footer

* The header is `templates/header.mustache`. It reuses core partials; keep it that way.
* Additional context goes through `\theme_lyra\output\layout_context::extend()`.
* The footer data comes from `core_renderer::lyra_footer_context()`.

## JavaScript

ES modules in `amd/src`, built with Moodle's Grunt (`grunt amd --root=public/theme/lyra`).
Public pages load two small modules (`theme_lyra/header`, `theme_lyra/focusmode`, together
about 4 KB minified). No jQuery, no framework.

## Tests

```
vendor/bin/phpunit --filter theme_lyra
vendor/bin/behat --config <behat_dataroot>/behatrun/behat/behat.yml --tags=@theme_lyra
```

## Building your own section (local_lyra)

A section type is three files in any plugin, here `local_mysections`:

1. **Class** `classes/lyra/section/pricing.php`

```php
namespace local_mysections\lyra\section;

class pricing extends \local_lyra\local\section\base {
    public static function get_type(): string {
        return 'pricing';
    }

    public static function get_component(): string {
        return 'local_mysections';
    }

    public function export_for_template(\renderer_base $output): array {
        return $this->header_context() + [
            'plans' => array_map(fn($p) => [
                'name' => $this->text($p['name']),
                'price' => $this->text($p['price']),
            ], $this->settings['plans']),
        ];
    }
}
```

2. **Schema** `schemas/pricing.json` (types: string, text, html, url, image, boolean,
   integer, enum, intlist, items)

```json
{
    "type": "pricing",
    "variants": ["cards", "table"],
    "properties": {
        "heading": {"type": "string", "maxLength": 160},
        "plans": {"type": "items", "maxItems": 4, "items": {"properties": {
            "name": {"type": "string"}, "price": {"type": "string"}
        }}}
    }
}
```

3. **Template** `templates/sections/pricing.mustache`, plus the string `section_pricing`.

Register it with a hook listener (`db/hooks.php`):

```php
$callbacks = [[
    'hook' => \local_lyra\hook\register_sections::class,
    'callback' => [\local_mysections\hook_listener::class, 'register'],
]];
// In the listener: $hook->add(\local_mysections\lyra\section\pricing::class);
```

Rules:

* Escape plain text with `$this->text()`, clean rich text with `$this->html()`, resolve URLs
  with `$this->url()`. Never print raw settings.
* Use `$this->heading_tag()` for the section heading (h1 on the first section of a page).
* Override `get_cache_scope()` (return `CACHE_NONE` for personal content) and
  `get_cache_key_parts()` (capability buckets) when the output depends on the viewer.
* Style with `--lyra-*` tokens and Bootstrap fallbacks so the section works without theme_lyra.

## Public API

| Method | Purpose |
|---|---|
| `\local_lyra\api::render_page($pageid, $region)` | Published page as HTML (respects visibility, login, cache) |
| `\local_lyra\api::frontpage_html()` | Front page content (used by theme_lyra) |
| `\local_lyra\api::get_block_pages()` | Pages selectable in block_lyra |
| `\local_lyra\local\page_manager` | Create, save draft, publish, rollback, duplicate, import, export, delete |

## Block regions (theme_lyra 0.4.0)

`\theme_lyra\local\regions` declares the layouts (Boost plus `lyra-top`, `lyra-above`, `lyra-below`, `lyra-bottom`).
Region names must not exceed 16 characters (`block_instances.defaultregion`). The template partial
`theme_lyra/region` renders a region with its add block button; child themes can place the regions
elsewhere by overriding `drawers.mustache`.

## Engagement API (local_lyra 0.2.0)

| Class | Purpose |
|---|---|
| `\local_lyra\engagement\config` | Feature switches (`<feature>enabled`) and settings |
| `\local_lyra\engagement\events` | Events: `save()`, `list()`, `respond()`, `invite()`, `ics()`, `list_context()` |
| `\local_lyra\engagement\gamification` | Points, levels, achievements |
| `\local_lyra\engagement\activity` | Daily activity counter, streaks, heatmap |
| `\local_lyra\engagement\popups` | Pop-up frequencies and dialogs |
| `\local_lyra\engagement\ticker` | News ticker |
| `\local_lyra\engagement\progress` | Progress overview |

Themes other than Lyra can show the ticker and event lists with `\local_lyra\api::ticker_html()` and
`\local_lyra\api::events_html($scope, $limit, $courseid)`.

Note: `SITEID` is a string in Moodle; compare with `(int) SITEID`.

## Visual editor (local_lyra 0.3.0)

The editor (`amd/src/editor.js`) builds its forms from the section schemas. Labels come from the
language pack of the section's component: `prop_<property>`, `prop_<property>_help`,
`opt_<property>_<value>` or `opt_<value>`, `variant_<variant>`, `section_<type>_desc`. Add a
`"category"` to the schema (`header`, `text`, `media`, `courses`, `trust`, `action`) to place a
third party section in the library. Schema types: string, text, html, url, image, boolean, integer,
datetime, enum, intlist, items.

Live preview: the fragment `local_lyra/section` renders one unsaved section (capability
`local/lyra:design` in the page context). Template JavaScript of a section runs inside the preview
frame. Patterns are JSON files in `local/lyra/patterns/` (`category` + `section`).

## Live customizer (theme_lyra 0.5.0)

`\theme_lyra\local\customizer` lists the settings (`GROUPS`), takes labels and choices from the
admin settings and computes the preview with `tokens::css()`, so the preview equals the saved result.
Web services: `theme_lyra_customizer_preview`, `theme_lyra_customizer_save` (`moodle/site:config`).

## Font library (theme_lyra 0.6.0)

`\theme_lyra\local\fonts` holds the shipped fonts (`LIBRARY`), detects uploaded families from file
names (`parse_filename()`), returns stacks and the `@font-face` rules for the fonts in use
(`fontface()`). Font keys: built in (`display`, `text`, `brand`, `system`), `lib-<key>`, `up-<slug>`.
To add a font: put `lib-<key>-latin.woff2` and `lib-<key>-latin-ext.woff2` into `fonts/`, the licence
into `fonts/library/OFL-<key>.txt` and an entry into `LIBRARY`.

## Forms and AI (local_lyra 0.4.0)

`\local_lyra\engagement\forms` validates, protects and stores submissions of the `form` section
(endpoint `form.php`). `\local_lyra\local\ai` builds prompts and calls `core_ai` (action
`generate_text`); web service `local_lyra_ai_generate`.

## tiny_lyra

TinyMCE plugin with dialog based components (`amd/src/commands.js`). Output is plain HTML with
`lyra-*` classes; `styles.css` styles it on pages, `editor_styles.css` inside the editor.

## Versions and releases

Release types (pre-release, patch, minor, major) and their rules are in `docs/VERSIONING.de.md`. `scripts/check-versions.sh` enforces them against the previous section of `CHANGES.md` in every pull request and on release: a stable release is blocked while the release plan has open items.
