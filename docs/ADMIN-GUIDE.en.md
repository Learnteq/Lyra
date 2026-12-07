# Lyra: short guide for administrators

This is the English summary of the German administrator guide (`ADMIN-GUIDE.de.md`). The German guide has step-by-step instructions with screenshots; the screenshots show a German interface.

Lyra by Learnteq consists of four Moodle plugins that are installed and updated together:

| Plugin | Purpose |
|---|---|
| **Lyra** (theme_lyra) | The theme: design tokens, five skins, header, footer and login designs, dark mode, accessibility options |
| **Lyra builder** (local_lyra) | Visual page builder for the front page and landing pages, plus course catalogue, forms, events, pop-ups, news ticker, gamification and progress overview |
| **Lyra content** (block_lyra) | Shows a Lyra page or upcoming events as a block |
| **Lyra components** (tiny_lyra) | Ready-made elements in the TinyMCE editor: callouts, columns, accordions, steps, button links |

Every feature can be enabled, configured and disabled. Disabled features produce no output and no extra database queries.

## 1. Installation and updates

1. Download the four ZIP files of a release from GitHub. Use the releases ending in `+moodle50` for Moodle 5.0 and 5.1; the others are for Moodle 5.2 and 5.3.
2. *Site administration > Plugins > Install plugins*: upload `local_lyra` first, then `theme_lyra`, `block_lyra` and `tiny_lyra`.
3. Confirm the database upgrade after each upload.
4. *Site administration > Appearance > Themes*: select Lyra. The setup wizard starts.

Lyra relies on the Moodle cron (scheduled tasks remove expired form submissions and send event invitations). Run `admin/cli/cron.php` every minute.

## 2. Setup wizard

*Appearance > Themes > Lyra > Brand > Setup wizard* asks for the logo (stored in the Moodle logo setting, so it also appears in the app and in emails), the skin, an optional brand colour and the header and login design. Everything can be changed later.

## 3. Theme settings

*Site administration > Appearance > Themes > Lyra*. The settings are split into tabs: Brand, Colours and fonts, Layout, Elements, Buttons & effects, Header, Footer, Login, Course pages, Accessibility, Block regions, Usability, Catalogue, Builder, Advanced.

- Empty fields always mean "use the value of the skin". Choose a skin, then change only what you need.
- Colours, fonts and layout values take effect immediately, without purging caches. Only custom SCSS (tab Advanced) and uploaded files trigger a recompilation.
- Every colour is checked against WCAG 2.2 AA. A warning below a colour means it is too weak for text on that background. Links and buttons automatically use an accessible shade.

**Live customizer** (*Appearance > Themes > Live customizer*): change skin, colours, fonts and shapes and see the result on real pages of your site, on desktop and phone, light and dark. Nothing changes for visitors until you click **Save changes**.

**Font library** (*Appearance > Themes > Font library*): 21 bundled open source fonts (SIL Open Font License) stored on your own server. No requests to Google Fonts or other services. Custom WOFF2 fonts can be uploaded.

## 4. Dark mode

- **Moodle 5.3 and later:** Lyra uses the Moodle colour modes. *Appearance > Themes > Boost*, tab *Experimental settings*: enable **Enable colour mode** and choose the default (Light, Dark or System). People switch the mode in the header.
- **Moodle 5.0 to 5.2:** these versions have no colour modes of their own. *Appearance > Themes > Lyra*, tab *Colours and fonts*, setting **Dark mode on this Moodle version**: Light (the default), Follow the device, or Always dark. With **People choose light or dark** (on by default) everybody can switch with the moon or sun button in the header or under *Colour mode* in the display panel; the choice is stored like the other display settings. Lyra loads nothing from other servers.

The dark mode colours are set in the same tab.

## 5. Lyra builder

*Site administration > Appearance > Lyra builder*:

- **Pages**: create pages from templates, edit them in the visual editor, publish, restore earlier revisions, export and import. Templates contain sample texts, images and figures (for example "98 %" or "24/7"); replace them before publishing.
- **Settings**: choose a published page as the front page, either replacing or above the standard front page content. From Moodle 5.2, *Appearance > Navigation > Enable Home* must be on: new sites start with it off, and Moodle then sends visitors past the front page.
- **Front pages by role** (same settings page): up to five rules that show a different published page on the front page, for example one for learners and one for teachers. Each rule has a page, an audience (everybody, logged in, guests) and optional roles; a person counts when they have the role anywhere on the site. Rules are checked from top to bottom, the first match wins, the default front page is the fallback.
- **News ticker**, **Pop-ups and announcements**, **Course welcome**, **Gamification**, **Progress overview**, **Course catalogue**, **Form**, **AI writing assistant** and **Events**: each has its own settings page with an enable switch.

Details for editors and teachers: `BUILDER-GUIDE.de.md` (German) and `TEACHER-GUIDE.de.md` (German, two pages).

## 6. Permissions

| Capability | Purpose | Default |
|---|---|---|
| `local/lyra:design` | Create pages and edit drafts | Manager |
| `local/lyra:publish` | Publish, restore and delete pages | Manager |
| `local/lyra:viewsubmissions` | View, download and delete form submissions | Manager |
| `local/lyra:useaiassist` | AI writing assistant in the editor | Manager |
| `local/lyra:managecustomhtml` | Section "Custom HTML" (security risk) | nobody |
| `local/lyra:managewelcome` | Welcome text of a course | Teacher, Manager |
| `local/lyra:viewprogress` | Progress overview of other people | Manager |

## 7. AI writing assistant (off by default)

1. Configure an AI provider in *Site administration > General > AI > AI providers* with the action "Generate text".
2. *Lyra builder > AI writing assistant*: enable it.
3. Grant `local/lyra:useaiassist` only to the roles that should use it.

Lyra uses only the Moodle AI subsystem: its providers, logging and AI policy apply. Texts are sent to the provider you configure.

## 8. Privacy

- Lyra makes no external requests and does no tracking. Fonts are served from your site.
- Stored data: focus mode and display preferences, daily activity counts for gamification (deleted after 400 days), event responses, form submissions (deleted after the retention period of each form) and when a pop-up was last seen. All of it is covered by the Moodle privacy API (export and deletion).
- External requests by Moodle itself: the **MathJax** filter loads its scripts from `cdn.jsdelivr.net` by default. Disable the filter if you do not need formulas, host MathJax on your own server, or mention the CDN in your privacy notice.
- YouTube and Vimeo videos in builder pages load only after a click (two-click solution).

## 9. Accessibility

Lyra targets WCAG 2.2 AA: visible focus, skip links, keyboard operable menus and dialogs, reduced motion, right-to-left languages, contrast checks for every colour, and a display panel where each person can set text size, spacing, link underlining, high contrast, reduced motion and a highly legible font. Automated checks (axe, keyboard, load) are in `tests/qa`. They do not replace a test with screen readers or a formal BITV/WCAG audit.

## 10. Uninstall

Switch the theme back to Boost, then uninstall in this order: `tiny_lyra`, `block_lyra`, `theme_lyra`, `local_lyra`. Uninstalling `local_lyra` deletes its data (pages, submissions, events).
