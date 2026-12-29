# Changes

## Unreleased

- My courses on a phone: the page is no longer wider than the screen on Moodle 5.0.0 (the row of filters wraps), and the heading keeps whole words above the buttons "Manage courses" and "Create course" instead of breaking after every syllable.

## 1.0.0-beta.9.5 (2026-12-27)

Weekly release: access rules found by a security review, readable dark mode on course, activity and quiz pages, and photos as demo images of the page builder. Interface changes: the settings of a published page need the right to publish, and buttons and cards have new optional hover effects. The first fifteen points (security review) were already part of the packages of 1.0.0-beta.9.4, whose notes did not list them.

- Media library: an uploaded file keeps the extension of its real type. Before, a picture named "x.html" was served as a web page and could run script (needs the right to design pages).
- Course grid and category sections: what one logged in user sees is no longer cached for others. Before, a teacher of a hidden course could fill the cache that visitors read.
- Builder: a draft created from a published page keeps sections the editor may not change (custom HTML). Before, publishing it removed them from the live page.
- Forms: hidden pages and sections outside their visibility rules take no submissions; the guest account does not count as logged in.
- Page settings: changing those of a published page (visibility, login requirement, address) needs `local/lyra:publish`.
- Course info page: sections and activities that restrictions hide entirely are left out of the outline.
- Catalogue and course pages: course fields that are visible to teachers only or to nobody are not shown, also when they are selected.
- Progress page: hidden courses are left out for students; no course total when the course does not show its gradebook or something in it is hidden from the student.
- Celebration after a course: only for completed courses; the preference behind it can no longer be set from outside.
- Active days only count what a person does themselves (not teachers, cron or "log in as").
- Privacy: export includes sent invitations and changed pages, welcomes and events; calendar and AI subsystem are named. Events whose calendar entry is deleted are removed.
- Media upload: SVG files with scripts behind a namespace prefix or written as character references are refused.
- Builder: a save no longer overwrites a draft that was saved in another tab or by somebody else; what is typed while saving stays and counts as unsaved.
- Customizer: only the settings changed here are saved; "Reset" after saving returns to the saved state.
- Events: in courses with separate groups, people without access to all groups invite and see only members of their own groups.
- Course header: an uploaded course picture that is not 16:10, such as a square badge, was cut off at top and bottom. It is shown whole now, as on the course cards.
- Site header: the notification and message toggles were only as high as their icon (16 px). They are 32 px high and wide now, like the other icon buttons; the unread counter sits at the icon.
- Dark mode: the availability note of a restricted activity ("Not available unless") kept its light grey bar under light text and could not be read. It uses the Lyra surface now.
- Dark mode: the progress text on the course cards of My courses ("0% complete") kept a fixed dark grey (contrast 3.6:1). It uses the muted ink colour now.
- Dark mode: the completion conditions on an activity page ("To do: Receive a grade") were black on a dark header, and light boxes with dark text (`bg-light text-dark`) kept their dark text on the dark surface. Both are readable now.
- Dark mode: the question list of a quiz (teachers) kept light grey rows and white boxes under light text. It uses the Lyra surfaces now.
- Quiz report: the highlighted words ("highest grade") had the accent colour on light blue (3.8:1, in dark mode 1.4:1). They use the subtle primary surface with the normal text colour now.
- Dark mode: boxes that authors gave a fixed light background in a course or page text (inline style without a text colour) kept the light text of dark mode and were unreadable. They get dark text now; gradients, see-through backgrounds and boxes inside an area with its own text colour are left alone.
- Availability note of a restricted activity: "Show more" and links to other activities had the link colour on the grey bar (4.0:1 in light and dark mode). They take the text colour and an underline now.
- Dark mode: restricted entries of the course index kept a fixed grey on the dark drawer (3.0:1). They use the muted ink colour now.
- New optional effects (Appearance, Lyra, Buttons and effects): the button hover effects "Shine" (a soft band of light crosses the button) and "Aura" (a thin line and a soft glow in the two brand colours), and the card effect "Aura". Nothing changes until they are selected; they use the motion durations, so they stand still for people who prefer reduced motion.
- Page builder: the two demo images (hero and call to action) are photos instead of drawn graphics. Both are CC0 and listed in `thirdpartylibs.xml`.
- Boxed layout: administration pages and reports were as wide as the window, wider than header, footer and the other pages. Their framed content takes the content width now.
- Builder pages (front page): the tabs that administrators see below the header ran from window edge to window edge with a rule below. They follow the content width like the sections now, without the rule.

## 1.0.0-beta.9.4 (2026-12-20)

Weekly release: the assignment grading pages and the grader report on tablets and phones, the grades overview in dark mode, and new end to end checks for grades, feedback and file uploads. Passed the release check with all five test types (report in docs/qa).

- Assignment grading view on tablets: the user selector was wider than in Boost, so the arrows moved to own lines and "next user" disappeared under the grading panel; it keeps 16rem now. The action bar at the bottom had a fixed height, and its second row ("Save and show next", "Reset") was cut off; it grows upwards now and has its own background.
- Assignment submissions overview (grading table): the table is about 1700 px wide and widened the whole page on tablets and desktops, running out of the content card; the filter bar cut off the "Grade" button. The table now scrolls inside the card on every screen, and the filter bar wraps. Moodle's sticky header row no longer covers the first submission inside the scroll frame (this also affected phones).
- Assignment grading view on phones: the previous arrow, the user search and the next arrow share one row instead of three, and the arrows have a 44 px touch target.
- Grader report: in the boxed layout the content card was as wide as the screen and the table ran out of it. The card now grows with the table; the page scrolls sideways as in Boost, so the header row and the name column keep working.
- Tables on phones: screen reader texts inside a scrolling table (the "Actions" heading of the user report on Moodle 5.0) widened the page by a few pixels. They stay at the start edge of the table now.
- Grades overview of learners (user report) in dark mode: Moodle's fixed light cell backgrounds stayed light under light text (about 1.1:1). The table uses the Lyra surfaces and lines now. The black activity icons of grade items were nearly invisible on the dark page (also in Boost); they are inverted like Moodle's other monochrome icons.
- Builder editor on phones (below 576 px): the "Publish" button lay outside the window. The toolbar now takes two rows; "Save draft" and "Publish" share the second row.
- QA: the end to end suite submits an assignment as a learner (online text), and checks the status "submitted" and the text on the assignment page. The QA test data script creates the assignment "QA Abgabe" for it.
- QA: the end to end suite takes a quiz as a learner (start, answer, submit, confirm) and checks that the review page shows the answer as correct. The QA test data script creates the quiz "QA Test" with one true or false question for it.
- QA: the end to end suite starts a forum discussion as a learner, opens it from the list of discussions and finds the message. The QA test data script creates the forum "QA Forum" for it.
- QA: after the teacher has graded the submission, the end to end suite opens the learner's grades overview and checks that it shows the new grade in the row of the assignment (`e2e.grades` in the QA configuration).
- QA: the teacher also writes feedback in the grading view, and the learner finds it on the assignment page. The QA test data script turns on feedback comments for "QA Abgabe", also on sites set up before.
- QA: the test data script sets the colour mode of the test site to follow the device. New sites start light only, so the dark pass of the accessibility check saw light pages; `axe.js` now warns when a page stays light in the dark pass.
- QA: the end to end suite uploads a file as a learner through the file picker (replacing the file of the last run) and finds its name on the submitted assignment. The QA test data script creates the assignment "QA Datei" with file submissions for it (`e2e.upload`).
- QA: the test data script turns on the event pages and the ticker (with two test messages), which are off on a new site, so the rights check of the event editor and the keyboard check of the ticker run there too.
- QA: the popup helper also ends Moodle's user tours. A tour on the first visit of the grader report held the focus, so the keyboard check saw only the tour.
- SCORM start page: the page was at full width while the course page and most activities are limited to the content width, so title and tabs sat in a narrow column above text that ran across the whole window, and the announcement bar was far wider than on the course page. The start page carries Moodle's `limitedwidth` class now (the player and the reports keep full width), so content, bars, footer and drawers follow the same width as on the course page.
- Course header: long course titles ("Pflichtschulung Gleichbehandlung und respektvolles Miteinander") broke over five hyphenated lines in a narrow column next to the picture. The title is one type step smaller (the size of other page titles) and the text column gets 5:2 of the row instead of 3:2.
- Sign in page: the "Log in" button spans the form instead of a small button below two wide fields.
- Course lists (category pages, front page, search): every course is a card with a larger picture beside title and text; before, a 100 px picture hung below the title and the courses ran into each other. In the category tree the top categories are boxes and their courses rows of a list.
- Page titles from 768 px: words are no longer hyphenated ("Selbstorga-nisation").
- News ticker: with few messages on a wide screen the two copies of the list were shorter than the bar, so the end of each loop showed an empty stretch and a jump. Each copy is at least as wide as the window now; the static lists (reduced motion, keyboard browsing) are unchanged.
- Site administration: the Appearance tab had no link to the theme settings, only to the live customizer and the font library (Moodle lists a theme's page only when it exists without its settings being loaded). The three entries are listed together and named "Lyra: ...", with all theme settings first; the builder entry "Settings" is named "Front page" after what it holds. The "Catalogue" and "Builder" tabs link to the pages they mention (the builder tab named a wrong path).
- SCORM start page: since the change to the content width the page showed only the error "Cannot call moodle_page::add_body_class after output has been started". The class is passed to the body attributes now; the tests open the page.
- Page width: course pages, activities and "My courses" were limited to 830 px while the header is as wide as the setting "Content width" (1240 px by default). The content follows that setting now.
- SCORM player: the module ran below the window on laptop screens (Moodle keeps the player at least 680 px high) and left an empty strip on the right. The module frame fills its column, the player ends with the window, and the page header on this page is compact, without the site footer.
- SCORM player on phones: without a contents list the module fills the player again instead of leaving an empty strip below.
- SCORM player: Moodle's navigation bar of the module (previous, next) lay below the player and the window, so the page scrolled to reach it. The module frame leaves room for the bar now; on phones the player also allows for the line of the contents button.
- Icons: SVG fallbacks for every icon of the theme's and the builder's icon maps, for sites without Font Awesome icons.
- News ticker: text of messages with a link sat 4 pixels lower than text of messages without one. Both are on one line now.
- Course cards (front page grid, catalogue, course list, dashboard): an uploaded course picture that is not 16:9, such as a square badge, was cut off at top and bottom. It is shown whole now; generated patterns still fill the card.
- Phones: the course catalogue (with long category names) and the "lost password" page were wider than the screen; both fit now. Breadcrumbs wrap to a new line instead of being shortened to a few letters.
- Dark mode: highlighted search hits were hard to read (contrast 3.7:1); they use the accent colour now.

## 1.0.0-beta.9.3 (2026-12-13)

Weekly release: tablet layout of the header, the course page in editing mode and the builder editor, course header fixes, and a new end to end check for grading. Passed the release check with all five test types (report in docs/qa).

- Header on tablets (768 to 991 px): with a mega menu the main navigation shrank to zero width and the mega menu trigger covered the "More" menu. The navigation keeps room for "More"; as on phones, the level chip and the focus mode button are hidden there (level and points stay in the user menu).
- Course header: a thin line ran along the right and bottom edge, because the colour gradient repeated under the border. In the boxed layout the course header no longer draws a second frame and background inside the framed content card.
- Course header in editing mode: "Bulk edit" starts in line with the course title (it was indented by 26 px).
- Builder editor on tablets: at 768 px the "Publish" button lay outside the window and the preview was cut off on the right (the editor grid grew to the unshortened width of the toolbar and of the page in the preview). The editor now keeps to the window width; between 768 and 1199 px the panel is narrower (20rem) and the toolbar buttons are more compact; below 992 px the device switch of the preview is hidden, as on phones.
- QA: the end to end suite grades a submission in the grader view, saves and reads the grade back after a reload.

## 1.0.0-beta.9.2 (2026-12-06)

Weekly release with the UX sprint (course page, activities, teacher views, messaging, fonts), the optional Studio skin, new builder variants and templates, and the mandatory release check with five test types (unit, integration, end to end, performance, security; report in docs/qa).

- Course page on Moodle 5.3: the section cards and the area behind the activities use the Lyra surfaces instead of Bootstrap's neutral greys, so they keep the brand tint in dark mode. Activity cards sit on the plain surface and stand out from the tinted area.
- Course page on Moodle 5.3: an empty section no longer shows an empty grey band below its title (in editing mode the area stays).
- Moodle 5.3, course page and most activities: with the course index open, the footer reaches both window edges and slides over the floating course index card (the card covered the footer's corner and a strip at the window edge stayed empty).
- Activities with the navigation bar at the bottom (Back, Mark as done, Next): at the end of the page the bar no longer hides the last footer row (legal links, language menu).
- Assignment on phones: the summary table gives the values more room (the label column was fixed at 15em, the values wrapped after one or two words); long labels are hyphenated.
- Quiz and other question pages: the question area uses the Lyra surface instead of the turquoise info colour (dark teal in dark mode); the question info box is rounded on the plain surface, where the "Flag question" link reaches the contrast it lacked on the tint (4.0:1).
- Fonts: Moodle design system components (navigation pills, switches) use the Lyra body font. Every page loaded Noto Sans (36 KB) only for them.
- Fonts: the footer social icons are inline SVG (Font Awesome Free brand icons, CC BY 4.0, listed in thirdpartylibs.xml). Every page loaded the Font Awesome brands font (119 KB) only for these icons.
- Course header in editing mode: the bulk edit button sat in the title row and squeezed the course title into a narrow column (hyphenated over five lines); it now sits below the title.
- Grader report in dark mode: heading, category and average cells use the Lyra surface instead of a neutral dark grey, where the activity links had 4.41:1.
- Assignment grading view: the grade panel uses the Lyra surface. It was fixed light grey, in dark mode under light text (1.08:1); in light mode its links had 4.38:1. The notify checkbox and help icon in the footer meet the 24 px target rule (WCAG 2.5.8).
- Quiz editing in dark mode: the status notice and the section rows use the Lyra surface instead of fixed light backgrounds under light text.
- New skin "Studio" (optional, the default skin is unchanged): Learnteq colours, very round cards (32 px), solid buttons, bold tightly set headings in Figtree, airy spacing without shadows. Light and dark mode checked with axe.
- Moodle 5.3, course page and activities with the course index closed: the course index toggle next to the content no longer covers the ticker. The narrowed announcement has rounded lower corners like the ticker card.
- Pages of limited width (course page, activities, catalogue, profile): the announcement and ticker bars take the width of the content below them instead of running wider (builder pages such as the front page keep full width bars).
- Profile: the card headings use weight 600 instead of the light Bootstrap "lead" style.
- Course catalogue on phones: the search button moves below the field at full width (the placeholder was cut off).
- Calendar legend: icon and text form a row; long names wrap next to the colour icon instead of below it.
- Course information page: the course description follows the facts in the first column, next to the enrolment box (there was a large gap below the facts).
- Messaging page: the app has the card radius, the Lyra line colour and surfaces instead of a square box in Bootstrap light grey (also in dark mode); section headers are tinted.
- Builder: new hero variant "Inset panel" (split layout on a strongly rounded, tinted panel set off from the window edges) and new stats variant "Tiles" (large figures on soft tiles in the primary, accent and neutral colours). Existing pages are unchanged.
- Builder, stats: every figure can have an optional icon (the same set as the features section; default "No icon", existing figures are unchanged). In the tiles variant the icon sits at the top of the tile.
- Builder, media and text: new variants "Image on panel, left" and "Image on panel, right" (the image sits on a strongly rounded, tinted panel). Existing variants are unchanged.
- Builder: new page template "Studio: Startseite" (inset hero with course search, key figure tiles with icons, image and text on rounded panels in turn, current courses) and three new patterns for single sections: "Hero on an inset panel", "Key figures as tiles", "Image on a panel with text".
- Course cards (catalogue, dashboard, My courses, course lists): a quarter more rounding than the skin's cards and flat at rest (no shadow, a fine line); the hover effect of the card effect setting stays.
- New page: the page templates are a picker of cards with a preview image, title and description instead of a plain list (radio buttons, usable with keyboard and screen readers; previews in local/lyra/pix/presets, about 20 KB each).
- Security hardening, new page form: the template choice only accepts letters, digits, hyphens and underscores, and an unknown template is reported as a form error (manipulated values already led to an empty page, never to file access).

## 1.0.0-beta.9.1 (2026-11-29)

Weekly release with corrections from the live check of beta.9 and the design findings of Learnteq (D1 to D4).

- Catalogue cards follow the card effect setting (lift, glow or border) like the other course cards: they gave no hover feedback, although the whole card opens the course.
- Login page, split design on wide screens: the logo shows once, in the image panel; the card no longer repeats it (on phones, without the panel, the card keeps it).
- Login page: the panel logo kept its aspect ratio (it was stretched to the panel width).
- Gradient buttons: no line at the left edge (the gradient now also covers the transparent border).
- Dark mode alerts use the Lyra surfaces and text colour; links in them are readable (the link in the login failure notice had 1.06:1).
- The footer band reaches the window edges on pages with side padding (catalogue, dashboard, activities), also next to a closed drawer.
- Course information page: the enrolment box is a named section of the main content instead of a complementary landmark inside it (found on the live site with axe best practices).

## 1.0.0-beta.9 (2026-11-22)

Corrections from the live check of beta.8, a screen reader simulation (accessibility tree as read by NVDA and VoiceOver) and a Safari check (CSS support of Safari 16.2 and later, iPhone and iPad views):

- Footer language menu: the open list showed light grey text on white. The options now use the page colours; in dark mode native controls (open lists, date pickers, scrollbars) are dark too.
- Screen readers: on the front page the Builder sections are inside the main landmark, so "skip to main content" and landmark navigation reach them.
- Screen readers: the level chip in the header no longer reads its numbers twice ("1 10 Level 1 ...").
- Safari up to version 17: the frosted glass header, login card and overlays keep their blur (prefixed backdrop filter).
- Touch targets (WCAG 2.5.8): language menu in the header, "Back to top" in the footer, the close button of popups and the announcement link are at least 24 pixels high, most 44.
- Release types are checked automatically (docs/VERSIONING.de.md): pre-releases count up, a stable release is blocked while the release plan has open items.
- Screen readers: the Lyra footer is the page footer landmark; Moodle's help button sits in its own region "Help and page information", so there is only one footer landmark. The dashboard greeting belongs to the page header, the course header is a region "Course overview", and the Lyra block regions carry their own names instead of "Blocks" three times.
- Front page: a hidden main heading with the site name when the Builder sections have none (Moodle hides the page heading on the front page).
- Footer: on wide screens the last row keeps clear of Moodle's help button, which covered the language menu at the end of the page.
- Tests: Behat scenario for the front page in both modes (sections visible and inside the main landmark), unit tests for the hidden heading and the region names.
- Fix: the course information page showed the course name under "Teachers" instead of the teachers (the card's teacher text won over the list). Behat check.
- Course cards (catalogue and course grid): the short description no longer shows Markdown bullets; list items are joined with a middle dot.
- Course information page: the completion fact reads "Enabled" instead of repeating its label; the fact tiles take one row each on phones.
- Builder page list: "Edit" as a button, the other actions in a menu (delete last, in red) instead of seven links per row.
- Hero search: one field with the search button inside and one focus ring around both; on phones the button shows a magnifier, the word stays for screen readers.
- The news ticker keeps room to the window edges on full width pages.
- "My progress": five or six key figures fill even rows (3 + 3 instead of 4 + 2).
- Phones: Moodle's help footer below the Lyra footer is a quiet sub line with room for the help button.
- Screen readers: user pictures next to a name no longer repeat the name.
- Catalogue for administrators: courses hidden from learners carry the label "Hidden from students" and a muted image instead of faded text (text contrast below 4.5:1).
- Moodle 5.3: with the course index or the block drawer open, the announcement, the news ticker, the block bands and the footer content take the width of the content; they ran under the drawer, which Moodle 5.3 places next to the content (the ticker label was hidden).
- Moodle 5.3, dark mode: the activity description box in the activity header uses the Lyra surface instead of a near black grey.
- Moodle 5.2 and later: the Builder page list warns administrators when a Lyra front page is set but Moodle's Home page is switched off ("Enable Home", off on new sites), with a link to the setting.

## 1.0.0-beta.8 (2026-11-15)

Release candidate for 1.0.0. Checked on test sites with Moodle 5.3 (the Moodle 5.0 line also on the live site): PHPUnit, the full CI matrix (all supported Moodle versions, PostgreSQL, MariaDB, MySQL, Chrome and Firefox), axe in light and dark mode on desktop and phone, keyboard tests and the update path from beta.7. Corrections since 1.0.0-beta.7:

- Text settings with a translated default (ticker label, course welcome title, catalogue title) are empty by default and show the standard text in the language of each person; values equal to the old default are cleared on update (found in the UI test: an English site title on a German site).
- The setup wizard notice for administrators shows only on the front page, the dashboard, site administration and the Lyra settings, where it no longer covers table actions and forms.
- Phones: the news ticker keeps a little room to the screen edges; on "My progress" the label in the progress ring stays inside the ring; long words in the facts of the course page wrap inside their tile.

- Fix: the main menu marked "Home" as current on course pages and activities. Moodle's menu script sets aria-current on every focused menu item, so Lyra marks the current page by the server class only, and "Home" only on the site home page.
- Focus mode: the rounded news ticker keeps a little room to the window edges.
- Accessibility: the focus ring of menu items follows the rounded pill and is an outline, which forced colour modes keep. The setup notice for administrators steps aside while the keyboard focus is on something below it, and scroll padding keeps focused elements clear of the fixed header and help button (WCAG 2.4.11).
- Update path checked on Moodle 5.0: beta.7 to 2026111404 with real content, no data loss.
- Fix (found on the live site): a light or dark choice could get lost when the server rejected the save (rate limits); Lyra tries once more after a short pause.
- Tests: the keyboard check also accepts a focus ring drawn on ::before.
- Moodle 5.3: the navigation pills of the Moodle design system use the Lyra colours: brand tint and bold text in the body text colour (a link colour fell below 4.5:1 on tinted tab bars) for the current page, a soft tint on hover.
- Docs: learner guide with the light and dark switch, closing the ticker and new screenshots; admin guide with the setting "People can close the ticker". Screenshot tool: no full page capture for areas inside the window (marks were shifted).
- News ticker: rounded bar with room to the header, a filled label chip, round pause and close buttons; the subtle style is a translucent brand tint. New: people can close the ticker (setting "People can close the ticker", on by default); it stays closed for 30 days on that device and shows again when the messages change. The cookie holds only a checksum of the messages.
- Menus: the current page is a filled pill in the brand tint with bold text, without bars; an open mega menu shows the hover pill. The focus ring appears only for keyboard focus and follows the pill (found on the live site: after a click Moodle showed two vertical lines).
- Fix (found on the live site): buttons joined to a field or to other buttons (search fields, button groups), in tables and in the header no longer lift on hover, which tore the search field apart.
- No underline as hover effect anywhere: links change colour, content links get the link effect (new default for every skin: a soft tinted box), footer, ticker, announcement and help popover links get a tint. Links on brand and dark builder sections are bold instead of underlined. Underlines stay only where chosen: display panel, "Always underline" and the link effect "Underline".
- Menus: hover and the current page show a rounded pill behind the text instead of tinting the whole header height; dropdown items are rounded with a little room around them.
- Help button (bottom right) redesigned: 44 px round button on the card surface with a soft shadow and lift on hover. Its popover uses the Lyra surfaces: support and documentation links as menu rows, readable links in both modes (found on the live site: near black links on dark in dark mode). The setup wizard notice for administrators no longer covers the button.
- New (Moodle 5.0 to 5.2): everybody can choose light or dark mode, with a moon or sun button in the header or "Colour mode" in the display panel. The choice is stored like the other display settings; "Automatic" follows the site setting. Setting "People choose light or dark" (on by default) switches it off.
- Links are no longer underlined (found on the live site: in dark mode every link was underlined). Lyra picks a link colour with 4.5:1 to the background and 3:1 to the text; where the brand colour cannot do that, links are set in a bolder weight. Tinted backgrounds get their own link colour. Links are underlined on hover and keyboard focus; the display panel and the setting "Always underline" still underline them.
- Menus: the current item in the main menu, the tabs and dropdown menus stands out with bold text, a brand coloured tint and a bar. Hover shows a soft tint in every header style.
- Fix (found on the live site): in dark mode hovering menu items, tabs (site administration) and calendar days showed a white box with light text, and the course index turned black.
- Fix (found on the live site): the file picker was white with light text in dark mode (11 contrast errors); it uses the Lyra surfaces in both modes, the close cross is visible.
- Fix (found on the live site): the news ticker could not be restarted after pausing.
- Dark mode: the news ticker and announcement bar in the brand style use a tinted surface instead of a glaring light band; the round drawer buttons at the side of the page are dark with a visible icon (WCAG 1.4.11).
- Docs: AI writing assistant described without naming a provider.
- Tests: Behat expects the singular "1 submission"; new scenarios for closing the news ticker.

## 1.0.0-beta.7 (2026-11-14)

- Phones: the month names in the calendar block broke mid-word; on narrow screens only the arrows show, with 44 px touch targets (the links keep their full name for screen readers).
- Fix (found with the live test accounts): Moodle error pages such as "No access" showed the builder front page below the message, so people did not notice the error. Lyra now treats only real front page requests (page type and layout) as the front page.
- Fix (found on the live site): on landing pages, the catalogue, events and the progress page the main menu marked "Home" as active. Lyra's own pages leave it unmarked now (Moodle 5.0 to 5.3).
- New: front pages by role (Lyra builder > Settings). Up to five rules show a different published page on the front page depending on audience and roles, for example for learners and teachers. Off by default; the default front page stays the fallback. Deleting a page removes it from the rules.
- Builder (found on the live site): the ready-made blocks of the section library inserted English sample texts on German sites. German versions of 20 blocks (`local/lyra/patterns/lang/de`); other languages keep English. Language variants such as `de_du` use German.
- Fix (found on the live site): the calendar export of events (.ics) failed with "Call to undefined function send_file()"; the page export could fail the same way.
- Fix: "1 submissions" on the submissions page; singular text for one submission.
- Fix: the visibility options of the editor could fail when the cohort library was not loaded yet.
- Print: buttons print as framed black text (browsers leave out background colours); help button, news ticker and announcement bar are not printed.
- Fix (found on the live site): when links must be underlined (dark mode with some brand colours, or the setting "always underline"), buttons, the main menu and the logo were underlined too. Controls stay without underline now.
- Fix: the footer help button was light grey with a light icon in dark mode on Moodle 5.0 to 5.2.
- Accessibility: the show and hide icons in table headers (participants list) are at least 24 px high (WCAG 2.5.8).
- Live site checked with beta.6 in light and dark mode on 20 pages: no contrast findings.
- Phones: the bulk action menus of the participants list and the user list, and the assignment grading table, no longer widen the page (0 px overflow at 320 and 375 px). The gradebook overview scrolls sideways like in Boost.
- Docs: English short guide for administrators (`docs/ADMIN-GUIDE.en.md`).
- Update path checked on Moodle 5.0: beta.3 to beta.6 step by step with real content, no data loss.

## 1.0.0-beta.6 (2026-11-07)

- Dark mode: light boxes (filters, messages, activity header), tables, `text-dark` and the status cells and grading table of assignments are readable in dark mode. Checked with axe on 20 pages of Moodle 5.0 (activities, calendar, grades, messages, admin pages): no contrast findings left. The assignment colours come from mod_assign itself and also affect Moodle 5.3.
- Accessibility: the letter filter of the participants list (and other reports) keeps targets of at least 24 by 24 px (WCAG 2.5.8).
- Docs: new guide for the Lyra Builder, the content block and the text editor building blocks (`docs/BUILDER-GUIDE.de.md`) with 10 screenshots; the admin guide has guided steps with 9 screenshots and no longer describes the JSON editor as the main editor.
- Docs: short guide for teachers (`docs/TEACHER-GUIDE.de.md`, two pages with 4 screenshots): course welcome, events, Lyra building blocks.
- QA scripts: `LYRA_QA_BROWSER=firefox` or `webkit` (Safari engine) runs the accessibility, keyboard and screenshot checks in other engines.
- `tests/qa/docs-screenshots.js`: `hide` step for page furniture, instant scrolling below the fixed header; shot lists for the admin and builder guides.

## 1.0.0-beta.5 (2026-11-07)

- Dark mode on Moodle 5.0 to 5.2: new setting "Dark mode on this Moodle version" (off, follow the device, always dark; off by default). Moodle 5.3 keeps using its own colour modes. Navigation, course tabs, section titles, quotes and the login background are readable in dark mode on these versions (axe: 0 findings in light and dark on 5.0 and 5.3).
- Fix (staging test): region names in editing mode showed `[[region-...]]` instead of the name.
- Fix (staging test): on phones the level chip and focus button pushed the user menu off the screen; they are hidden below 576 px, the edit switch below 360 px.
- Fix: "Mein Lernerfolg" overflowed phone screens on Moodle 5.0 (progress ring); the tertiary navigation selector of Moodle 5.0 and 5.1, filter actions and the "Collapse all" link wrap on phones.
- Fix: past events were dimmed below the required text contrast; only the date badge turns grey now.
- Docs: MathJax filter loads from a CDN (Moodle core, how to avoid it); sample figures in the "Learnteq Startseite" preset must be replaced.
- GitHub: actions pinned to commits, read-only token by default, no persisted checkout credentials, job time limits, Composer and npm cache, one release run per release with SHA256 checksums, release notes filled from `CHANGES.md`, grouped monthly Dependabot updates, `SECURITY.md`, `.gitattributes` and a guide for the repository settings (`docs/GITHUB-SETTINGS.de.md`).
- CI uses fewer Actions minutes: no runs on merges, release tags run the lean matrix, the full matrix runs only on demand before a release.
- Guide for learners with guided steps and 12 screenshots; `tests/qa/docs-screenshots.js` regenerates them with numbered markers.

## 1.0.0-beta.4 (2026-11-07)

- Fix (found on a Moodle 5.0 site): the login box was framed twice and overflowed narrow screens, because Moodle 5.0 and 5.1 style it as a card of its own with a fixed width.
- Fix: on phones the framed content card ("boxed" layout) touched the screen edges and its text touched the card edge.
- Fix: "Mein Lernerfolg" was wider than phone screens, and long page headings broke inside a word next to the picture and buttons.
- QA scripts wait at most 10 seconds for network quiet, so a development server that keeps a connection open does not stop the run.
- Release workflow: release notes are matched as plain text and exactly, so release names with `+` work and `1.0.0` does not pick up the notes of `1.0.0+moodle50`.
- The maintenance branch `MOODLE_500_STABLE` supports Moodle 5.0 and 5.1 (releases `+moodle50`).

## 1.0.0-beta.3 (2026-11-06)

- Fix: the AI writing assistant could not be used by anyone who had not yet accepted the AI policy of the site. The policy dialog of Moodle opened behind the assistant dialog and could not be reached. The assistant now steps aside for the policy and waits until the acceptance is stored.
- Fix: errors in the media library (for example a rejected SVG) are shown inside the dialog instead of behind it, and a finished upload no longer leaves a pending marker that would stall automated tests.
- Accessibility: the label of the news ticker had too little contrast on light brand colours (3.5:1); it is now framed instead of filled and keeps the contrast of the ticker colour.
- Accessibility: event links in the calendar blocks reach the minimum target size at phone width (WCAG 2.5.8).
- QA scripts in `tests/qa`: accessibility (axe), keyboard and load checks against any Moodle site, configured by a JSON file, passwords from environment variables, exit code 1 on findings.

## 1.0.0-beta.2 (2026-11-06)

- Theme: announcement and footer texts are formatted once and cached (new cache definition `theme_lyra/output`), footer logos are cached until the setting is saved. Building the page layout data takes about 3.6 ms instead of 6.4 ms. Version 2026110901 for all components (new cache definition).
- Catalogue: the access and custom field filters load enrolment methods and field values in batches instead of one query per course. With 3000 courses and both filters: 153 instead of 4340 database queries, 0.29 s instead of 0.82 s.
- Fix: tabs, countdown and video sections lost their JavaScript when the page came from the section cache (every view after the first). Sections now declare their modules and the renderer requires them on every render.
- Keyboard audit of 9 pages and 9 widgets:
  - The news ticker stops and scrolls like a list while a link in it has keyboard focus, so the focused link is never hidden behind the label (WCAG 2.4.11).
  - The password reveal of Lyra withdraws when Moodle adds its own reveal button later (login page showed two buttons).
  - The course index shows a visible focus outline (core only changes the text colour).
- CI: MySQL 8.4 jobs for builder and theme in the full matrix. First full GitHub run: 37 of 37 jobs green (PHP 8.3 and 8.4, Moodle 5.2, 5.3 and main, PostgreSQL 17, MariaDB 11.4, Behat with Chrome and Firefox).
- CI: lean matrix for pull requests, full matrix weekly and for releases; fixes for the PHPDoc, Mustache, Grunt and Moodle 5.2 Behat findings of the first GitHub run.

## 1.0.0-beta.1 (2026-11-06), Phase 5: quality assurance

- Accessibility audit with axe-core (WCAG 2.0 to 2.2 A and AA) on 18 pages in light and dark mode,
  desktop and mobile, with two skins: 0 violations after the fixes.
  - Text colours now also reach 4.5:1 on tinted section backgrounds.
  - Bootstrap badges `text-bg-primary` take their label colour from the contrast engine (affected all Moodle badges in dark mode).
  - Category labels in the catalogue meet AA in dark mode.
  - Links in muted and lead text are underlined (WCAG 1.4.1).
  - Ticker pause button and links reach the minimum target size (WCAG 2.5.8).
- Lighthouse: accessibility 100 and SEO 100 on all public pages; performance on the level of Boost.
  - Meta descriptions for catalogue and course pages.
  - Descriptive text for the announcement link.
  - Own favicon (core looks only in the child theme for `favicon.ico`).
- Performance budget met: theme CSS +9.3 KB gzip over Boost (+1.9 KB inline tokens, about 22 KB with all plugins; budget 40 KB); JavaScript on public pages at most about 9.5 KB gzip (budget 30 KB).
- Behat: 10 new scenarios for pages, catalogue, course information page, forms, events and ticker, plus a data generator `local_lyra > pages`; all 17 non JavaScript scenarios pass.
- Unpublished or unknown pages show a friendly page with status 404 and noindex instead of an error.
- Security review of all entry points, templates and SQL. Names of uploaded fonts are restricted to letters, digits and spaces before they reach CSS.
- MariaDB: all PHPUnit suites pass.

## Phase 4: local_lyra 0.4.0, theme_lyra 0.6.0, tiny_lyra 0.1.0 (2026-11-06)

### Font library (theme_lyra)
- 18 additional open source fonts (SIL Open Font License) ship with the theme, 21 in total: Inter, Source Sans 3, Open Sans, Noto Sans, IBM Plex Sans, DM Sans, Figtree, Nunito, Montserrat, Raleway, Outfit, Playfair Display, Lora, Merriweather, Literata, Lexend, Andika, JetBrains Mono, plus Lyra Brand (Poppins), Lyra Display (Fraunces) and Lyra Text (Atkinson Hyperlegible Next). Variable fonts, each split into Latin and Latin Extended, self hosted, no external requests.
- Font library page (Appearance > Themes > Font library) with live samples, own sample text, style filter and one click choice for headings and body text; the live customizer offers all fonts too.
- Own fonts: upload any number of WOFF2, WOFF, TTF or OTF files; family, weight, style and variable fonts are detected from the file name.
- Only the fonts in use are loaded (and the body font is preloaded). The Learnteq skin keeps Poppins as default for headings and body text.

### Catalogue and course information page (local_lyra)
- Catalogue with search, category, access (self enrolment, guest, free, with fee) and course custom field filters, sorting, paging; works without JavaScript. Optionally replaces the Moodle course list for visitors.
- Course information page for people who are not enrolled: description, key facts, outline, teachers, upcoming events and the fitting enrolment action.

### Forms (local_lyra)
- New section type "Form" with eight field types, required fields, consent text, success message, optional email notification and storage with retention period (deleted automatically).
- Spam protection without external services: honeypot, signed minimum fill time, rate limit; accessible error messages that keep the input.
- Submissions page with table, download (CSV and other formats) and deletion; capability local/lyra:viewsubmissions; Privacy API export and deletion.

### AI writing assistant (local_lyra, off by default)
- "AI" button at text fields of the visual editor: write, improve, shorten, plain language, more inviting, translate. Uses only the Moodle AI subsystem (provider, policy acceptance and logging of the site); capability local/lyra:useaiassist.

### tiny_lyra 0.1.0
- TinyMCE menu "Lyra components": callout boxes (information, tip, caution, important, learning goals), highlight box, two or three columns, expandable sections, numbered steps and button links. Class based HTML that passes the Moodle HTML filter and is styled in every theme.

## Phase 3: local_lyra 0.3.0, theme_lyra 0.5.0 (2026-11-06)

### Visual editor (local_lyra)
- New default editor `/local/lyra/edit.php`: section list with drag and drop (`core/sortable_list`) plus keyboard buttons, settings panel generated from the section schemas (content, design, visibility), live preview in a device frame (desktop, tablet, mobile) through the fragment API (`local_lyra_output_fragment_section`), click a section in the preview to edit it.
- Undo and redo (Ctrl+Z, Ctrl+Y), save with Ctrl+S, publish with confirmation, warning before leaving with unsaved changes.
- Sections can be hidden on the published page without deleting them.
- Media library: upload images (JPEG, PNG, WebP, GIF, SVG without scripts, up to 3 MB) and pick them in image fields.
- Section library with search and categories: every section type plus 20 ready made patterns.
- The JSON editor stays available as expert editor (`expert.php`).
- Web services `local_lyra_save_draft`, `local_lyra_upload_media`, `local_lyra_list_media`. Sections that need a capability (custom HTML) cannot be added or changed without it, also not through the web service.

### New sections (20 in total)
- Image and text (left, right, overlapping), testimonials (cards, large quote), logos, steps (numbered, timeline), team, plans and prices, video (own file or YouTube and Vimeo with two click privacy and transcript), tabs (accessible tabs or accordion), countdown, custom HTML (own capability), divider (line, space, wave).
- New page presets: course launch landing page and school home page.

### Theme
- Live customizer (Site administration > Appearance > Themes > Live customizer): skin, colours for light and dark mode, fonts, shape, buttons and effects with instant preview of real pages (site home, dashboard, catalogue, a course, styleguide), light and dark preview, mobile preview and live contrast check. Values use the same contrast engine as the settings pages; saving needs no theme recompilation.
- Styleguide page (`/theme/lyra/styleguide.php`) with all common components in the current design.

## theme_lyra 0.4.0, local_lyra 0.2.0, block_lyra 0.2.0 (2026-11-06)

### Engagement (local_lyra, every feature with its own switch and settings page)
- News ticker below the header with separate messages for visitors and logged in users, optional site announcements, style, speed and limit; pauses on hover, focus and with its pause button (WCAG 2.2.2), static with reduced motion; also on the login page and in other themes.
- Pop-ups: one before login (login page and site home) and one announcement after login (dashboard or every page); title, rich text, button, frequency (once, per session, daily, always), optional time window; a changed text is shown again. Native `<dialog>`, focus returns to where it was.
- Course welcome: default text for all courses with placeholders `{coursename}`, `{firstname}`, `{fullname}`, own text per course (capability `local/lyra:managewelcome`), learners only or everybody, "show again".
- Gamification: points from completions, courses, badges and active days (weights configurable), levels ("Name|points"), nine achievements, level chip in the header, celebration with confetti after a course completion.
- Progress overview "My progress": level ring, key figures, courses with progress and grade, activity calendar of the last year, recently completed activities, achievements, badges and certificates (mod_customcert if installed); link in profile and optionally in the user menu.
- Events for the site and for courses: stored in the Moodle calendar (also in timeline and calendar exports), place, online link, capacity, responses yes, maybe, no, invitations to people, cohorts or all course participants (Moodle notification), attendee lists, calendar file (.ics). New section type "Events" and block mode "Upcoming events".
- Privacy API covers activity counters, event responses, authorship and preferences; data is removed when courses or users are deleted. Daily counters older than 400 days are removed by a scheduled task.

### Theme 0.4.0
- Four additional block regions per layout: band below the header, above and below the content, band above the footer; blocks arranged in a grid (automatic or 1 to 4 columns), bands in content or full width; choice of layouts. Empty regions are invisible.
- Usability perks, each switchable: quick navigation with Ctrl+K (own courses and key pages, extendable list), show password button where Moodle has none, caps lock warning, dashboard greeting, reading progress bar, marking of external links, copy links to headings.
- Layouts are now declared by Lyra (identical to Boost plus the regions).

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
