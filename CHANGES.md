# Changes

## local_lyra 0.1.0 and block_lyra 0.1.0 (2026-11-05), Phase 2
- Data model: pages (`local_lyra_page`) and revisions (`local_lyra_revision`, whole page document as JSON); draft, publish, archive (30 kept), rollback, duplicate, JSON import and export.
- Section framework: class + Mustache template + JSON schema per type; strict normalisation (unknown keys dropped, unsafe URLs rejected, HTML cleaned on output); hook `\local_lyra\hook\register_sections` for third party sections.
- Eight sections with variants: hero (split, centered, fullbleed; course search), rich text, features, course grid (grid, list, scroll snap carousel; real courses with visibility), category tiles, key figures (manual or live counts), call to action, FAQ (native details, schema.org FAQPage).
- Per section: spacing, background, width, alignment, anchor, hide per breakpoint; visibility rules (audience, roles, cohorts, languages, time window), evaluated before caching.
- Rendering with MUC cache per revision, section, language and theme revision; course and category events purge data driven output.
- Landing pages `/local/lyra/page.php?slug=...` with draft preview, meta description and noindex; front page integration (replace or above core content); transparent header above a hero.
- Administration: page list, page settings, expert JSON editor with schema reference, revisions; two starter presets (Learnteq Startseite, University home) with own SVG illustrations; CLI `local/lyra/cli/demo.php`.
- block_lyra: renders a published Lyra page in any block region, compact styles for narrow regions.
- Privacy: authorship export and anonymisation.

## 0.3.0 (2026-11-05)
- Default design in the style of the Learnteq logo: mint to blue gradient (`#2BE19E` to `#117DD6`) as accent line, progress and login panel; gradient buttons with an accessible variant (`#19835C` to `#1077CB`, white text 4.5:1 on both ends); generous radii; lift effects.
- Login page: failed attempts of the current browser session with the lockout rule (not account specific, no account enumeration); security notice after login with the number of failed attempts on the account since the last login. Design options: card style, position and width, panel style and width, image overlay, background, logo in the panel, footer on/off.
- Elements tab: corner radius per element (buttons, fields, cards, chips, menus, images) and colours per element (card, field, heading, header and footer background), each corrected to WCAG AA automatically.
- Buttons & effects tab: button style (solid, gradient, outline, soft), hover effect (darken, lift, glow, colour sweep, none), size, weight, capitalisation, own button colours with contrast guard; link effects (underline, highlight box, growing line, marker), card effects (lift, glow, border), brand accent line.

## 0.2.0 (2026-11-05)
- Stricter contrast engine: body text at least 7:1 (WCAG AAA), muted text 5.5:1, links 4.5:1 on page and surface backgrounds, focus rings and field borders 3:1, all in light and dark mode. New solver `colour::satisfy()` finds the closest brand compatible variant.
- Links without underline by default (underline on hover and keyboard focus). Allowed only when links reach 3:1 against body text (WCAG technique G183); otherwise, or when the link colour would drift too far from the brand, Lyra underlines automatically. Option "Links: always underline".
- Layout option "Boxed" or "Full width".
- Header options: style (light, glass, brand, dark), navigation alignment, site name next to logo, announcement bar (scheduled, audience, dismissible, multilang).
- Footer options: style (dark, brand, light), "Back to top" link.
- Moodle extensions without core changes: "Adjust display" panel (text size, spacing per WCAG 1.4.12, link underlines, high contrast, reduced motion, highly legible font; stored per user or in a cookie, applied server side), "Continue learning" button in the course header (next incomplete activity via the completion API).

## 0.1.1 (2026-11-05)
- Learnteq skin now uses the brand values of learnteq.de: `#117DD6` / `#2BE19E`, text `#141B23`, dark `#0C1022`, and the house font Poppins (self hosted, 4 weights, 38 KB).
- New font option "Lyra Brand (Poppins)".
- Brand colour and interactive primary are separated: `--lyra-brand` keeps the exact brand colour, `--lyra-primary` is shifted just enough for AA button labels (white labels are preferred when a barely visible shift suffices).

## 0.1.0 (2026-11-05), Phase 0 and Phase 1

### Phase 0: research and architecture
- Verified Moodle 5.2 (`2026042000`), 5.3 LTS (`2026100500`) and `main` (6.0dev), the output hooks, the core dark mode and the React based primary navigation.
- Component names checked on GitHub (no collision); moodle.org check pending (blocked from the build environment).
- Architecture decision record `docs/adr/0001-architecture.md` with data model for local_lyra.

### Phase 1: theme_lyra
- Boost child theme without core hacks; layouts cascade from Boost.
- Runtime design tokens (`--lyra-*`) printed by an output hook: colours, fonts, fluid type scale, radius, density, depth, motion. Changes apply without recompiling.
- Bridge layer that points Bootstrap component variables and Moodle design system tokens to the Lyra tokens.
- Five skins: Learnteq (default), University, Corporate academy, School, Course marketplace.
- WCAG contrast report for every colour setting; derived link, muted and accent text colours always reach 4.5:1.
- Self hosted variable fonts (Fraunces, Atkinson Hyperlegible Next; SIL OFL), custom WOFF2 upload, no external requests.
- Header in three designs (classic, centered, transparent above hero), fixed or smart sticky, mega menu from custom menu syntax.
- Footer builder: about text, up to four link columns, social links (icon API), partner logos, legal links, copyright, language selector.
- Login in three designs (split with image, centered card, full screen background).
- Course header with image, category, teachers and progress; focus mode stored as user preference.
- Setup wizard (logo, skin, brand colour, header, login) with admin prompt.
- Dark mode through the core colour mode; RTL through logical properties.
- English and German language packs; privacy provider for the focus mode preference.
- PHPUnit tests for colours, tokens, presets (contrast guarantees), link lists, renderer and privacy; Behat features for login designs, focus mode, tokens and dark mode.
