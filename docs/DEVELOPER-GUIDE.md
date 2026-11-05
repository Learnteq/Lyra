# Lyra developer guide

This guide covers the theme layer (Phase 1). The section API of `local_lyra` (custom
sections with class, Mustache template and JSON schema) is specified in
`docs/adr/0001-architecture.md` section 7 and will be documented here in Phase 2.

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
