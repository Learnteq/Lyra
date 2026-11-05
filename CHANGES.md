# Changes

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
