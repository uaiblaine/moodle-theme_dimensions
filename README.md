moodle-theme_dimensions
=======================

[![Moodle Plugin CI](https://github.com/uaiblaine/moodle-theme_dimensions/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/uaiblaine/moodle-theme_dimensions/actions/workflows/ci.yml?query=branch%3Amain)

**A Moodle 5.3 theme built around three moments: finding a course, deciding to take it, and growing in the
competencies it teaches.**

![The category showcase of Educator Academy: the hero, the filter line, a poster for each area and the open area's courses in a panel between the rows](docs/screenshots/camp/01-showcase.png)

Dimensions is a child of [Boost Union](https://github.com/moodle-an-hochschulen/moodle-theme_boost_union): it keeps
every Boost Union setting, template and flavour, and adds its own pages on top. It is the theme of the *dimensions*
family, beside [local_dimensions](https://github.com/uaiblaine/moodle-local_dimensions),
[block_dimensions](https://github.com/uaiblaine/moodle-block_dimensions) and
[block_compass](https://github.com/uaiblaine/moodle-block_compass), with which it shares one design.

The screenshots were taken on Moodle 5.3 with generated demo data, as a learner unless a caption says otherwise.
Each chapter opens with what a person sees; **How it works** under it holds the exact rules.

1. [Find a course](#1-find-a-course) - the category showcase
2. [Decide](#2-decide-the-course-landing-page) - the course landing page
3. [Grow](#3-grow-the-competency-framework-for-the-learner) - the competency framework, for the learner
4. [Teach](#4-teach-the-class-at-a-glance) - the class at a glance
5. [Plan the time](#5-plan-the-time-the-calendar) - the calendar
6. [Read and move around](#6-read-and-move-around) - focus mode and the navigation
7. [Make it yours](#7-make-it-yours) - looks, category branding, dark mode
8. [Run the site](#8-run-the-site) - for administrators
9. [Reference](#reference) - requirements, settings, data stored, capabilities


What only Dimensions does
-------------------------

- **A course catalogue in place of the course index**: areas as posters, one filter line whose every option says how
  many courses it would leave, and a preview that rings those courses before you press.
- **Cards that tell each reader their own way in**: enrolled, open, under review, opening on a date, waiting in a
  program, and the price, including Stripe subscriptions.
- **A landing page per course** that offers only the enrolment methods the reader can use, with a short address you can
  read out over the phone (`/p/batepo`) and a preview card in messaging apps.
- **Related courses chosen by shared competencies**, on the landing page or anywhere through a shortcode.
- **Moodle's competency framework redesigned end to end**: plan cards, a dated evidence timeline, a competency's page in
  a course, and a class report of every learner's rating on every competency.
- **A calendar with a Live view**: one day as a timeline, with what is live now, who is in the room, and schedule
  conflicts per host and per room.
- **A look per person**: each user can pick one of the Boost Union flavours the site offers, and every offered flavour
  is compiled before anyone waits for it.
- **An adaptive dark palette** that reproduces Safari's Adaptive Dark Mode in every browser.
- **Settings export and import with a preview and an undo**, for Dimensions and Boost Union together.


1. Find a course
----------------

### The category showcase

A category page becomes a catalogue: a hero with the category's name, tagline and navigation, then a poster for each
area. Opening a poster shows that area's courses in a panel between the rows. It works without JavaScript; with
JavaScript every choice applies in place.

<details>
<summary>How it works</summary>

With *Category showcase > Show the category showcase* on, `/course/index.php?categoryid=N` is the theme's own page: the
courses of the category and its subcategories as cards or a dense list, with search, state filters, filter groups
built from course custom fields, a start-date filter, a category tree and real paging. The hero shows no count: the
number of courses is shown once, in the filter bar under it.

- **The category's navigation is one row of pills on the hero's lower edge**, in place of Moodle's tabs. *Category*
  comes first, then up to four groups, each a menu of the pages it holds in alphabetical order: *Settings*, *User and
  access*, *Courses and content* and *Competencies*. A group holding a single page for the reader is drawn as that
  page's own pill. Pages the theme does not know, such as those added by other plugins, are listed under *More*, the
  last pill; on a narrow screen the groups that do not fit move into *More* under their own names. The row lists only
  the pages Moodle already offers the reader on that category. The pages it leads to draw the same row, after their
  page header where Moodle's tabs were, with the page itself marked inside its group, and so does the category page
  when the showcase is off; a page whose plugin draws a navigation of its own keeps it. Programs, certifications,
  catalogue sections, home pages and cohort management (the tool_mu plugins), whose index pages switch Moodle's tabs
  off, draw the row too, with an icon of the theme's own in the menus. A reader whose only page would be *Category*
  gets no row; with competencies enabled, Moodle offers every logged-in account *Competency frameworks*, so a
  learner's row is *Category* and that page. Visitors who are not logged in get no row. The menus open with JavaScript
  off too. The theme's map of the pages to their groups (and their icons) is one table,
  `classes/local/category/navgroups.php`.
- **Grouped by area or not, sorted by name or the most recent.** *Organise* holds two independent choices, *Group by*
  (Area, No grouping) and *Sort by* (Name, Most recent, and the two price orders while a priced course is in sight). By
  area, each subcategory is a poster, and its courses open in a panel between the rows, in the order *Sort by* holds
  (the panel's own Recent and A-Z buttons change it too) and with a link to its page. With no grouping, every course of
  the subtree is one list in that order, with the category tree beside it.
- **Only the areas with something for the person** (`theme_dimensions/categoryrelevantareas`, off by default): a
  logged-in person who does not manage categories is offered an area only when somewhere below it they are enrolled,
  have applied, keep a favourite or could join a course. Nothing is hidden: search and the flat listing still find
  every course.
- A category manager styles the hero from *Category appearance*, in the *Settings* menu of the hero's navigation (see
  [Category branding](#category-branding)).
- `/course/index.php` without a category is a **directory** of the top-level categories.
- A category local_unlistedcourses holds **public** has a page for visitors who are not logged in, with forced login
  left on, and the root directory can be opened to visitors too; both are off until an administrator switches them
  on. A category held **unlisted** is withheld from every listing the theme renders.

</details>

### One line for every filter

![The listing narrowed to Online courses: the count in the bar, a chip for the filter, the tree beside the cards](docs/screenshots/camp/02-filtered.png)

Every control sits on one bar. The scopes - *All*, *My courses*, *Open for enrolment*, *Scheduled* - carry their
counts, and whatever narrows the listing becomes a chip you can remove on its own.

![Pointing at the Open for enrolment cell: the courses it would keep are ringed, every other card recedes](docs/screenshots/preview.png)

**Preview before you press.** Pointing at a scope, the star, a panel option, a quick date or a suggestion rings the
cards it would keep and recedes the rest.

<details>
<summary>How it works</summary>

The scope's cells come first; at the bar's end, the number of courses found sits beside a row of icon buttons - the
favourites star, *Filters* with its badge, the start date, *Organise* and *View* (one button whose menu offers Cards or
List) - and the search follows as a button of its own, beside Moodle's actions menu for those who manage the category.
Each icon button names itself in a tooltip under the pointer or the keyboard's focus.

- **The scope** is a set of counted cells. The rarer states, *Under review* and *Free access*, are in the panel under
  *More statuses*; one choice holds across both.
- **The star** shows the reader's favourites, on top of whatever the scope says. Each count is taken with the other
  control applied, so a number is always what pressing it would leave.
- **Chips under the line.** A second row shows only while something narrows the listing: one chip per criterion the
  line does not already show (the search term while the search is folded to its button, a custom field, the period, a
  state from *More statuses*, the tree's category, the price). Each chip removes its own criterion and keeps everything
  else; *Clear all* appears from two criteria up. The sentence behind the count is read to screen readers.
- **The Filters panel** opens under the line with *More statuses* and every group the site configured from course
  custom fields, each option counted. A choice applies at once, and *Show* with the number of results closes the
  panel.
- **The start date** has a button of its own, which opens quick options (Today, Tomorrow, This week, Next week), a
  *From* and a *To* box and a calendar of two months (one on a phone). Days are the site's days, never the browser's.
- **The preview** recedes cards by colour rather than transparency, so they stay legible. It answers to a mouse, a pen
  and keyboard focus, never to a finger, and it decides from what each card states: where a card does not state the
  fact asked about, it marks nothing rather than guess.
- **What each category was left in is remembered** for each reader: the scope, the organisation, the view and the
  filters fill in a bare address. An address that names a criterion always wins, so a shared link means the same to
  whoever opens it.
- **It folds on its own width.** The line measures its own space, not the screen's, and takes the first arrangement
  that fits: one line with the search opening beside the controls, one line with the search over them, or two lines.
  On two lines, as on a phone, the scope scrolls sideways and the panels are bottom sheets. Without JavaScript the line
  wraps, and every control still works as an ordinary form.

</details>

### Search that suggests filters

![Search opens in place and marks the matched letters in the course titles as you type](docs/screenshots/camp/03-search.png)

The search opens in place (or with `/`). Before anything is typed it suggests filters with their counts; as you type it
narrows the listing and marks the matched letters in the course titles.

<details>
<summary>How it works</summary>

The search is a button at every width. Pressed, its field opens beside the controls, or over them where they leave no
room. Typing narrows the suggestions to the filters whose label or group matches, each with the count it would give.
Choosing one applies it and empties the field, which stays open for the next. The eraser empties the field and keeps it
open; Escape, or leaving it empty, folds it back.

</details>

### Cards that answer "can I get in?"

![More information opens the course in a dialogue with the reader's way in](docs/screenshots/dialogue.png)

Each card states the reader's own enrolment state, carries a favourite star and opens a *More information* dialogue.

<details>
<summary>How it works</summary>

The states are the reader's: enrolled, open for enrolment, application under review, access from a date, not yet
released by the reader's program, no enrolment available and more. A course the reader waits for in a program
(enrol_muprog, as local_unlistedcourses reports it) says when the program releases it, counts under *Scheduled*, and
leads to the program page instead of the enrolment page, as does its enrolment page while nothing else would enrol the
reader; its landing page offers *See program*. The star is core's course favourite. With
[tool_courserating](#optional-plugins), a rated course opens its meta line with the rating, and the dialogue adds the
plugin's rating block.

</details>

### Prices and paid courses

![The Inclusion and Wellbeing area as a list: paid courses state their price, From the lowest one where they differ](docs/screenshots/paid.png)

A course sold through enrol_fee or enrol_paypal states its price while enrolment is the reader's next step, and the
*Price* filter and the two price orders appear as soon as a priced course is in sight.

<details>
<summary>How it works</summary>

- Where a course's paid methods differ, the card shows the lowest after "From"; a course with a free way in says
  "Free" when the page also holds a priced course the reader can see. The dialogue adds the price and the paid
  method's access period.
- Where the course's payment account offers, in its currency, nothing but a paygw_stripe subscription, the amount is
  followed by its period ("R$ 49.00 per month"), and the *Price* group adds *Subscription* while such a course is in
  sight (see [paygw_stripe](#optional-plugins)).
- Visitors of a public category get the same prices and the same filter. Payment itself is always core's.

</details>

### On a phone

![The showcase on a phone: the bar's icons on the first line, the scope scrolling sideways on the second](docs/screenshots/phone.png)

The same page on a phone: the filter line folds onto two lines, and the panels open as bottom sheets.


2. Decide: the course landing page
----------------------------------

![The landing page of a paid course: the hero with the area and the name; beside the description, a card offering its two paid ways in with their amounts](docs/screenshots/landing.png)

Each course that opts in gets a page that sells it: a hero, the description written for the public, and an enrolment
card that offers only the ways in the reader can actually use, with the price and what it buys.

<details>
<summary>How it works</summary>

- **Where.** `/theme_dimensions/landing/<courseid>` on a site whose router is configured (and
  `/theme/dimensions/landing.php?id=<courseid>` otherwise); `/enrol/index.php?id=N` forwards to it for a course with a
  model. A course opts in by choosing a page model (*Course*, *Event*, *Trail* or *Selection*) in the *Course landing page* custom
  fields of its settings, which also hold the modality, workload, audience, programme, certification, venue, a reviewed
  public description, a presentation video address, up to four badges and a share picture.
- **A short address you can dictate.** Each page gets a public address that can be read out over the phone
  (`https://<site>/p/batepo`) once Moodle's router is configured. For whoever edits the course, the course notice's
  *Promotion* section holds the addresses with copy buttons.
- **Prices.** A course sold through enrol_fee shows its price in large figures with what core knows about the payment:
  the access period it buys, the gateways core's payment dialogue would offer for its currency, and a note when one of
  them adds a surcharge; its button, *Enrol and pay*, opens core's own payment dialogue. Two to four paid methods
  (enrol_fee, enrol_paypal) are one *Choose how to take part* choice, each named with its amount, and applications join
  it. A visitor of a public course sees the same prices with *Log in to enrol*, never a payment button. On a phone the
  bottom bar keeps the amount beside its button when that button leads to a payment. Where paygw_stripe is one of the
  gateways, the block also says what its configuration means for the buyer: the subscription's period after the
  amount and *Subscribe* on the button when it is the only way to pay, the first period free, whether taxes are
  included, that discount codes are accepted and payment by invoice.
- **Link previews.** The public landing page and the public category page carry Open Graph tags (title, the reviewed
  public description, a 1200x630 preview image, canonical URL, site name, locale), so a shared link unfurls in
  messaging apps and social networks. They are `noindex` unless the site is open to search engines.
- **Guest entry.** A course whose guest access needs no password gets an *Enter as guest* address beside its landing
  page's: a visitor lands on the course as the guest account in one step, while link previews never open a guest
  session.
- **Defaults.** The theme's *Course landing page* settings can give new courses a page model, a modality and a study
  format to start with; a course that already exists never changes when they do. They also choose how the banner is
  drawn (`theme_dimensions/landingheroformat`): as a card in the content column, the default, or full width.
- With [tool_imagepicker](#optional-plugins), every image field of the page offers a crop dialog with the right shape
  for its place.

</details>

### Related courses, by competency

![The end of a landing page, as the administrator: the related courses as cards, the ones sharing the most competencies first](docs/screenshots/related.png)

A landing page ends with the courses that teach the same Moodle competencies, the closest match first.

<details>
<summary>How it works</summary>

Courses linked to the same competencies (for a trail, to the trail's and its courses'), the ones with exactly the same
competencies first, then a course whose completion makes the learner proficient in a shared competency, then the most
overlap. Each reader sees only the courses they may see: a visitor the public ones, an account what the category
showcase lists to it, never a course it is enrolled in or has completed, never a hidden course, and never a frozen one
while context freezing is on. A course turns the band off with its *Related courses* field, or sets it to Manual and
picks which of its competencies the band relates by (kept as framework and competency ID numbers in the hidden field
*Competencies for related courses*, so it travels with a backup); `theme_dimensions/relatedcount` (4 by default, up to
12) caps it. Nothing is shown while competencies are disabled on the site, and nothing is stored or cached.

With the Shortcodes filter ([filter_shortcodes](#optional-plugins)), `[relatedcourses]` draws the same band in any text
the theme draws: a page, a label at the end of a course, a category description. By default it relates to the course
the text belongs to; `course="short name"` names another, and
`framework="ID number" competencies="ID number,ID number"` relates by those competencies (in a course, only those
linked to it), `match="all"` keeping the courses linked to every one; `limit` caps it like the setting.
It names identifiers, never ids, so it survives a backup restored elsewhere. A reference the site does not have draws nothing, and an editor of the text's course or category is told
what was not found; at most four shortcodes are drawn on a page. On a course's own landing page, a shortcode written in
its summary or its audience, programme or certification sections is drawn in the band's place instead of the
automatic band.

</details>


3. Grow: the competency framework, for the learner
--------------------------------------------------

Moodle's competency pages wear the family's design, so local_dimensions, block_dimensions and the theme read as one
product. What a page decides and shows to whom stays core's: the theme restyles and re-renders, nothing else.

### Whose page it is

A manager, a teacher or a mentor who opens a learner's page sees at once whose it is: the picture and the name lead the
page, over what of theirs is open and one fact about it.

<details>
<summary>How it works</summary>

The header stands for Moodle's own on a person's learning plans, plan, competency in a plan, evidence of prior learning and
competency (`/admin/tool/lp/`), and over the learner's breakdown and competency in a course
(`/report/competency/index.php?user=`, `/admin/tool/lp/user_competency_in_course.php`). Under the name it says the plan and
its status, or the identity fields the reader may see (`moodle/site:viewuseridentity`; in a course, only of a learner the
class report lists to them, so a teacher whose enrolment ended and a mentor see none). The fact is the next due date of an
active plan, or how many competencies of the plan or of the course the learner is proficient in, and follows what is done on
the page. Moodle's message and contact buttons are in it.

On the two pages of a course, who may read the class (the class report's own rule, below) has the previous and the next
learner in it, of Moodle's group and in the class report's order, and a picker beside the name that finds any other or leads to the class report;
the group and the activity are in a line under it. Who reads only this learner (a mentor, a parent) has the header without
the others, and a learner's own page there has Moodle's heading. Where Moodle does not name a person to the
reader, the page is Moodle's whole. Nothing is stored, and there is no setting.

</details>

### Learning plans as cards

![The learning plans page: plan cards with a bar for status, favourites, tag filters and search](docs/screenshots/plans.png)

The list of a person's learning plans is drawn as cards, with a bar that narrows them by status, favourites and the
plan templates' tags, sorts them and searches their names.

<details>
<summary>How it works</summary>

Core's list (*Learning plans*, `/admin/tool/lp/plans.php`) is drawn as block_dimensions' plan cards; a click on a card
opens the plan in local_dimensions' plan overview. *Plan card layout* (`theme_dimensions/planscardlayout`, on the
*Competencies* tab; horizontal by default) chooses the cards' layout. The bar filters by status (active, in review,
completed, and drafts where Moodle lets the viewer read them), keeps only one's favourites (the Dimensions block's
star), filters by the plan templates' tags (several values of one tag widen the list, two tags narrow it, each value a
removable chip), sorts by name, due date or last change and searches the plans' names. None of these choices is
stored. Every action of core's (add, edit, complete, reopen, review, delete, the evidence of prior learning) stays, in
each card's menu. After each action the page asks the web service `theme_dimensions_get_plan_cards` for the cards
again, which applies the same rule as the page and keeps nothing.

</details>

### A learner's own plan opens in the plan overview

![The plan overview of local_dimensions: the plan's competencies and the learner's progress in each](docs/screenshots/planoverview.png)

The owner of a plan who opens it, or one of its competencies, lands in local_dimensions' plan overview. Teachers and
managers keep Moodle's pages, where rating and the review workflow are.

<details>
<summary>How it works</summary>

Moodle's page of one learning plan (`/admin/tool/lp/plan.php`) and of one competency in a plan
(`/admin/tool/lp/user_competency_in_plan.php`) send the plan's owner to `/local/dimensions/view-plan.php`, with that
competency open when one was named. Only the owner is sent there: a logged-in account (never the guest) whose plan it
is, decided from the plan itself and never from the address's `userid`, and holding `local/dimensions:view`, which the
overview requires. A form posted to either page, and an address carrying `noredirect=1`, keep Moodle's page. The
setting *Open a learner's own plan in the Dimensions plan overview* (`theme_dimensions/planownerredirect`, on by
default) switches it off.

</details>

### A competency in a course

![A learner's competency in a course: the rating and where it comes from, the scale, the evidence and the linked activities](docs/screenshots/competency.png)

One page answers "is this learner there yet, by whose judgement, and what is new since?", in a learning plan and in a
course.

<details>
<summary>How it works</summary>

`admin/tool/lp/user_competency_in_plan.php` and `user_competency_in_course.php` put the rating first, in the scale's own
words, over one sentence: whether it is the level asked for, and who gave it and when, or that an activity, a course or the
competency's rule set it. That is read in the evidence Moodle lists on the page; when the piece that set the rating is not
listed, the sentence says only the level. Under it is the whole scale, with the learner's place and the first proficient
value marked as the goal; then, when there is some, how many pieces of evidence are newer than the rating; then the
evidence, since the rating and behind it. *Rate*, the review's buttons and the deletion of evidence are there when Moodle
offers them, and the page is drawn again in place after each.

A plan's page lists the plan's other competencies with their ratings and what is new in each; a course's page has them under
the title, with the linked activities and the learning plans at the side. A completed plan shows the ratings it was completed
with and offers no action, the deletion of evidence included, which Moodle offers there. Everything shown is what Moodle's
page exports for the same viewer, or what its page of the competency beside would show them. In the breakdown report's grading dialogue the same competency is a band of four figures over a table. Nothing is
stored, and there is no setting.

Across every competency page, proficiency is never said by colour alone: a rating is a pill with its name and a star;
beside it, *Proficient* (a check) or *Not proficient* (an exclamation) in words; *Not rated* is a pill of its own. The
summaries, evidence cards, progress bars, related competencies, statistics, rating dialogue and navigation panels of
`admin/tool/lp`, `report/competency` and `block_lp` are restyled copies of core's templates that keep every hook core's
scripts and tests read; the larger pages (frameworks, competency trees and pickers, rule configuration) are styled by
the stylesheet alone. Light and dark modes alike, and a Boost Union flavour's brand colour reaches these pages too.

</details>

### The evidence timeline

![The evidence page: prior learning and what the platform recorded, in one list dated by month](docs/screenshots/evidence.png)

The evidence of prior learning and everything the platform recorded about a person's competencies, in one list dated
by month, with filters and a detail beside it.

<details>
<summary>How it works</summary>

Core's *Evidence of prior learning* page (`/admin/tool/lp/user_evidence_list.php`) lists, newest first, the user's
evidence of prior learning (each with the competencies it feeds and their review status) and what the platform
recorded: an activity or a course completed, a rating, a competency rule met, a rating restored with a course. Records
written by other plugins are one quiet line per plugin and month, with their count. A bar chooses what is shown (all,
prior learning, from the platform), filters by a competency, a learning plan, a course or a period, and searches the
titles shown; each criterion in force is a removable chip. A press on a title opens the record beside the list (a
sheet from the bottom on a phone), with core's actions where it has them. None of these choices is stored. Without
JavaScript the page is core's list, dated, in the theme's look.

The platform's records are read by the web service `theme_dimensions_get_user_evidence_feed` (read-only) for whoever
Moodle lets read the user's competencies (`moodle/competency:usercompetencyview` in the user's context, or reading
their learning plans); the theme keeps nothing.

</details>

### Programs

With tool_muprog, the learner's own program page (*My programs* > a program) is drawn by the theme: a hero with the
items complete and the due date, a side card with the status, dates and next step, and the program's content by set.
Where tool_certificate issues the program's certificate, the page links it. A manager's view of another person's
program, and any program over 60 items, keep tool_muprog's own page.


4. Teach: the class at a glance
-------------------------------

### The class report

![The class report as the administrator: figures above, then one row per learner and one column per course competency, each cell a rating](docs/screenshots/classreport.png)

The competency breakdown of a course shows the whole class: one row per learner, one column per competency, each cell
the rating by name, with figures above, filters per competency and downloads.

<details>
<summary>How it works</summary>

The competency breakdown report of a course (`report/competency/index.php`), opened without a learner (from the
course's *Reports* menu, or *All learners* in a learner's picker), lists the course's users holding
`moodle/competency:coursecompetencygradable`, as Moodle's page lists them, in the course's competency order. A
learner's name opens their page (`index.php?id=<course>&user=<learner>`), Moodle's breakdown under the learner's header.
It is a Report Builder report:
sort by the name or any competency, filter on the name (and the identity fields a viewer may see) and per competency,
page, and download in Report Builder's formats.

One line leads it: whose ratings these are (*All learners*, which also finds a learner by name and opens their page) and
a bar with the count, *Filters*, *Columns* (at most 30 competencies at once, the choice and widths kept per reader and
course), *View* (a table or cards; cards on a narrow screen), *Download* and a search by name. *Filters* holds the
activity and the group as well: an activity keeps its own competencies as columns, a group its learners, and the page's
address follows both.

Under it, the figures in one line (*Ratings given*, *Proficient*, *Not rated yet*) and *By competency*, which shows the
three competencies with the fewest proficient learners; *Show all* lists every one by the part of the framework it
belongs to, each part opening and closing on its own.

*Moodle table* in the *View* menu (`index.php?id=<course>&view=table`) shows the same report in Moodle's own table, which
is also what a browser without JavaScript gets, with a button back to the report.

- **Who sees it**: whoever Moodle's page admits for a whole class, asked again on every request and download: access
  to the course, `moodle/competency:coursecompetencyview` or `moodle/competency:coursecompetencymanage`, and
  `moodle/competency:usercompetencyview` in the course context. Someone who reads learners only through a grant on each
  learner (a mentor, a parent) keeps Moodle's one-learner page.
- **Learners**: a learner who opens the report without naming anyone, or naming somebody they may not read, gets their
  own one-learner page, where Moodle's page picks the course's first learner and refuses. So does a learner naming
  somebody they may read but the course does not rate. Teachers, and a mentor or a parent opening a learner of the
  course they may read, are not affected, and there is no setting for it.
- **Groups**: in a course with separate groups, a teacher without `moodle/site:accessallgroups` sees the learners of the
  group chosen in *Filters*, among their own groups, and **none when they are in no group**. A group chosen there is
  for this report: Moodle remembers it for the course's other pages once a learner's page or the Moodle table is opened.
- **Rating**: a teacher holding `moodle/competency:competencygrade` opens Moodle's rating dialogue from a cell; when it
  closes, the report reads its rows and figures again.
- **Web services**: `theme_dimensions_class_report_rows`, `theme_dimensions_class_report_summary`,
  `theme_dimensions_class_report_learners` and `theme_dimensions_set_class_report_preference`. Each asks the report's own
  rule first, so it lists exactly what the page lists to that reader; the three reads keep the session read-only.
- Reading the report writes nothing (Moodle's own page creates a rating row for every competency of the learner it
  shows).

</details>

### The course competencies page

![The course competencies page as the administrator: each competency with its linked activities and the class's proficient, rated and not rated learners](docs/screenshots/coursecompetencies.png)

Core's page of a course's competencies (`/admin/tool/lp/coursecompetencies.php`), in the theme's design, with what completing each activity does for a
competency and, per competency, how the class stands.

<details>
<summary>How it works</summary>

Every action of core's stays: add, remove and reorder competencies, the course outcome of each, the setting that pushes
the course's ratings to the learners' plans, the statistics, the learner's own rating. The theme adds, beside each
linked activity, its outcome as Moodle names it, and:

- to whoever may see the whole class (`moodle/competency:coursecompetencymanage` in the course, or
  `moodle/competency:competencygrade` there when the course is not in separate groups mode or the viewer holds
  `moodle/site:accessallgroups`), per competency, how many of the learners who can be rated there
  (`moodle/competency:coursecompetencygradable`) are proficient, rated but not proficient, and not rated;
- to a learner, whether they completed each linked activity they can see, and how many pieces of their evidence come
  from this course, with the latest one's date. Nobody sees another person's figures.

The class figures are kept in the shared application cache `coursecompetencyclass` (counts per competency per course,
no user id), under revisions in `coursecompetencyrev` renewed by the events that change them; after each of Moodle's
redraws, the read web service `theme_dimensions_get_course_competency_extras` gives the extras back.

</details>


5. Plan the time: the calendar
------------------------------

![The calendar's month as a learner: courses, activities and sessions coloured by type, with filters above the grid](docs/screenshots/calendar.png)

One calendar for the whole site, in **Month**, **Week**, **Trails** and **Live** views, with events coloured by type and
filters that are remembered.

**The Live view** shows one day as a timeline: a row per course (or per category, host or room) against the hours,
what is live now and how many people are in the room, with schedule conflicts marked.

<details>
<summary>How it works</summary>

- **The page** is `/theme/dimensions/calendar.php` (`?view=week` and the other views by address). *Send core's
  calendar to the theme's calendar* (`theme_dimensions/calendarcoreview`, on by default) leads every view of Moodle's
  calendar (`calendar/view.php`, the upcoming view and a course's calendar included) to it, and the calendar export's
  feed (`calendar/export_execute.php`, the subscription URL the export page hands out) is answered by the theme's copy
  of Moodle's script, which leaves out the same category events; switched off, both are Moodle's own again. Where the
  difference matters with the setting off, switch the calendar export off (*Site administration > Appearance >
  Calendar*, untick *Enable calendar export*).
- **The blocks.** Moodle's *Calendar* and *Upcoming events* blocks draw the theme's month (a dot per event key) and a
  short agenda, from the same events and under the keys and filters the reader saved on the page
  (`theme_dimensions/calendarblocks`, on by default). The agenda keeps Moodle's *Upcoming events look-ahead* and
  *Maximum upcoming events* preferences. A site that switches the blocks off should also remove them from the default
  block regions (the Dashboard and the site home), so that every calendar a reader meets follows one set of rules.
- **Event types.** Every event has a type derived from its activity: videoconference (BigBlueButton, Google Meet, Zoom,
  Jitsi), assessment, attendance, other. One colour per event type is set under *Event type colours*; a fill and a text
  colour readable in both modes are derived from it.
- **The Live view** (`theme_dimensions/calendarguide`, on by default, accounts only, a computer's width) reads what the
  meeting, room and quiz services report: running or not, a count, a start. A holder of `theme/dimensions:viewguide`
  also sees the courses of their categories where they are not enrolled, can group by **Host** and **Room**, and sees a
  conflict mark on two sessions that overlap on the same host or room (see [Capabilities](#capabilities)).
- **Trails** draws a learner's trails and, with tool_muprog, programs: their sets, steps and dependencies in reading
  order, each step's state in words.
- **The public calendar** (`theme_dimensions/calendarpublic`, off by default) opens the page to visitors who are not
  logged in, even while the site forces login: the events of the public categories and the public event courses,
  nothing else, each leading to the category's public page or the course's landing page; descriptions as text,
  without images. The page draws them from one address per half,
  `/theme_dimensions/calendar/public/{events|courses}/{token}/{lang}/{from}/{to}` (under `/r.php/` while Moodle's
  router is not configured), a GET that reads no session and sets no cookie. Each half is the same for every visitor,
  kept in the shared cache `publiccalendar` and sent `Cache-Control: public` with an `s-maxage` of its own (a day for
  the events, five minutes for the courses by default). The token is renewed whenever what the half shows changes, and
  every hour (courses) or day (events) anyway, so a CDN is never purged (see [docs/caching.md](docs/caching.md)). The
  page is `noindex` unless the site is open to search engines, and no link to it is added to a visitor's navigation:
  share its address. Off, a visitor who opens it is sent to the login page.
- An event of a category that local_unlistedcourses keeps unlisted for the reader is withheld. The Moodle App, other
  clients of Moodle's calendar web services and the *Timeline* block keep Moodle's own rules.
- On a course page, for a visitor or the guest account, and for a calendar type other than the Gregorian, Moodle's
  calendar blocks keep Moodle's own content.

</details>


6. Read and move around
-----------------------

### Focus mode

![An assignment in focus mode: a bar with the course and the activity name, a width toggle and Exit focus mode, the course index kept on the left](docs/screenshots/focus.png)

An activity opens in a reduced shell: a bar with the activity's name, the course index kept, no breadcrumb and no tabs,
at the reading width the reader chose.

<details>
<summary>How it works</summary>

A course switches it on with its *Focus mode on activities* checkbox; in a course that did not, a *Focus mode* button in
the navigation bar opens that course's activities focused for the rest of the browser session. The reading width is
remembered per user. Quiz attempt pages are excluded by default, and `?focusoff=1` renders any one request with the
ordinary theme.

</details>

### The Workshop activity

With *Theme's layout for the Workshop activity* on (*Workshop* tab, off by default), a learner or a teacher assesses a
work with the work and its criteria on the same screen: on a screen 992 pixels wide or more the work stays on the left,
in a column that scrolls on its own, while the criteria are filled in on the right. It works with the four grading
strategies, for a colleague's work and for an example. A grid rubric is shown there as one card per criterion.

A learner's page of the activity says what to do now: the phases in one line with their dates, one card with the next step,
its deadline and its button, and under it the works to assess, the learner's own work and the teacher's instructions. When
the activity is closed the page shows the grades, the conclusion and what the assessments marked in each criterion.

A teacher's page says what needs them in each phase: what is still to prepare, how many works wait for an assessor, who is
behind, which grades are not calculated. Under it are who sent a work and who did not, or who still has works to assess, for
the group in view. The button that ends a phase first says what is missing. *Manual allocation* shows one row per person,
with who assesses their work. Moodle's report of grades and its calculation are on the same page. Who has a teacher's right
and also sends a work keeps Moodle's page.

While the grades are calculated, that page shows which works to look at before they are released: the ones with a grade 40 %
of the scale or more away from the others, and the ones with an assessment that was not made. It also names who gave every
work the same grade. Each work opens with its assessments side by side and can be marked as checked. A sign says where to
look, not that a grade is wrong, and a work without a sign may have a wrong grade too: three of them can be drawn to be read.

Where the site has the plugin *Live allocation* (`workshopallocation_live`), its panel, which tells a participant what to
do after submitting, and its summary for the teacher take the same look. The theme does not need the plugin.

Only the drawing changes. Grades, dates, permissions and forms are Moodle's own, and the switch can be turned on or off
at any time.

### The navbar while reading

On an activity page and the course page, once the reader scrolls past the title, the navbar gives way to a context bar:
the activity's or course's name, the course's progress, the activity's completion, the course index and the way into
focus mode.

<details>
<summary>How it works</summary>

The context bar comes in with a colour of its own: the *Context bar colour* setting, or, left empty, a lighter or
darker step of the brand colour; either way its text reaches the contrast WCAG AA asks for. On a phone the two bars
slide past each other; on a wider screen they fade. On a phone the navbar keeps the menu, the brand, the notifications
and the user menu; the messaging drawer, Mail (local_mail), focus mode and the edit mode switch move to the profile
layer. On a phone Moodle hides the activity navigation footer while the reader scrolls down; the theme brings it back
near the end of the page, where the reader looks for "Next".

</details>

### The profile layer and the side menu

![The profile layer open beside the dashboard: the person's picture and name, their area, account and display choices](docs/screenshots/profilelayer.png)

The user button opens a side layer with everything about the person: who they are shown as, their area, the account,
the colour mode, the look and the language. The menu button opens the site's navigation alone, starting with
"Continue where you left off".

<details>
<summary>How it works</summary>

- **The profile layer** (`theme_dimensions/profilelayer`, *Identity* tab, on by default) is built from Moodle's own user
  menu on the server: the picture with the title and further lines (*Identity fields* below), "View profile" and "Edit
  profile", a notice with the way back while an administrator is logged in as somebody, the user menu items under "My
  area" (Boost Union's user menu smart menus among them), Preferences and the role switch under "Account", the colour
  mode, the look and the language under "Display", and Log out at its foot. Another plugin can add one row to "Display"
  by answering the hook `\theme_dimensions\hook\display_row`. At the side of the page, a bottom sheet on a
  phone. It is a dialog: the keyboard stays inside it while it is open, Escape leaves a sub-view first and then closes
  it, and closing gives the focus back to the user button. Boost Union's user menu stays on the page as the fallback.
  Visitors, the guest account and the Moodle app never get it. It stores nothing.
- **The side menu** (`theme_dimensions/navbardrawer`, on by default) is the menu button's drawer on a phone and in the
  compact navbar on tablets: a "Continue where you left off" card with the activity or course opened last and the
  course's progress (asked for when the menu is first opened, never with the page), then the site's navigation and each
  of Boost Union's smart menus in labelled sections, whose sub-menus slide in with a back button. Visitors and the guest
  account keep Boost Union's menu.
- **The tertiary selector** (the select menu above pages such as *Participants* or *Enrolment methods*) names the group
  the page belongs to ("Enrolments" above "Enrolment methods").
- **The course notice** replaces Boost Union's course related hints on every course page, under the same Boost Union
  settings, capabilities and texts: a bar of chips that sums the course's state up, with the details under it.

</details>


7. Make it yours
----------------

### A look per person

A site can offer several Boost Union flavours as *looks*: each logged-in person picks one in the profile layer, and it
follows them on every page.

<details>
<summary>How it works</summary>

`theme_dimensions/selectableflavours` (*General settings*, *Look* section) lists the flavours a logged-in person may
choose (none ticked: nobody chooses). A chosen look is shown to that person on every page, over the flavours Boost
Union's category and cohort rules apply. `theme_dimensions/lookmenufavicons` (off by default) puts each look's mark
before its name in the menus. Each listed look has a cohort (*Look: ...*), so an administrator can restrict a Boost
Union smart menu by look with Boost Union's own cohort rule (see [Data stored](#data-stored) for what that cohort is and
must never be used for). The choice page is `/theme/dimensions/flavour.php`, which the *Look* link of the preferences
page opens.

</details>

### Category branding

A category manager styles the category's hero from *Category appearance*: layout, background image, a colour pair that
is refused below the WCAG AA contrast of 4.5:1, up to three crests, a card cover and a short cover video that plays
muted on hover.

<details>
<summary>How it works</summary>

The editor is in the *Settings* menu of the hero's navigation and asks for `moodle/category:manage` in the category. The
branding is one row of `theme_dimensions_cat` per category, cached per category. The theme assigns no brand colour of
its own: the primary colour is Boost Union's (its brand colour setting, or a flavour's) and Boost's default blue
otherwise. A category nobody branded draws its band in its own dark blue, `#0a4a85`, with white text (9.01:1).

</details>

### Dark mode, adaptive

![The showcase in the dark colour mode with the adaptive palette: the navbar keeps the brand colour, and the hero, the cards and their states keep their hues](docs/screenshots/dark.png)

Every page follows Moodle's light and dark colour modes. The *Dark palette* setting adds an **adaptive** palette that
reproduces Safari's Adaptive Dark Mode in every browser: each dark colour is derived from its light one, so brand and
status colours keep their hue instead of turning pale.

<details>
<summary>How it works</summary>

*Dark palette* (`theme_dimensions/darkpalette`, *Identity* tab) offers *Moodle default*, the default, and *Adaptive*.
*Control colour in dark mode* (`theme_dimensions/darkcontrolcolor`, empty by default) sets the fill of checkboxes,
switches, progress bars and sliders under either palette; empty, it is Boost Union's dark mode brand colour when one is set
and derived from the brand colour otherwise. A colour that would not read is lightened.
The adaptive derivation is Sass (`scss/adaptivedark.scss`): Apple's public lightness inversion, a ground darkened and a
little more saturated, and an ink lifted until it reads 4.5:1 (3:1 for a line) on its ground, within about 0.5 OKLab
units (x100) of what Safari paints. Every Boost Union flavour gets its own dark palette from its own brand colour. A
white block is darker than the page and a shadowed card lighter, light buttons keep a dark label, and the brand navbar
keeps its colour. A person who chose the light mode keeps it under a browser that would darken a light page itself.
The measurements are in [docs/adaptive-dark/STUDY.md](docs/adaptive-dark/STUDY.md).

Boost Union has dark mode settings of its own on its *Look* page (from v5.3-r6), and they work beside the theme's:

- **Logos.** Boost Union's *Logo (Dark mode)* and *Compact logo (Dark mode)* are what dark mode shows. The theme also
  draws the compact one on a dark navbar in light mode, its own navbar included, where Boost Union alone would show the
  light logo. Keep the proportions of the light file: it is drawn in the same box. A dark file is used only beside its light
  one, and a flavour's own logo is never replaced.
- **Colours.** With *Moodle default*, Boost Union's dark mode colours apply as Boost Union documents. With *Adaptive*,
  each one that is set replaces the colour the theme would derive for its role (links, the brand's text and focus ring, the
  primary button, the success, info, warning and danger colours, the activity icons) and is lightened only where it would
  not read; the roles left empty stay derived.

</details>


8. Run the site
---------------

### Export and import, with a preview and an undo

![The export and import page: images to optimise, the export button, and an import's preview of every setting beside what the site holds](docs/screenshots/settingstransfer.png)

The configuration of Dimensions and Boost Union - settings, files, flavours, smart menus, snippets and the branding of
categories - moves from one site to another as one file. An import shows every change before it writes, and keeps the
state it replaced so it can be restored.

<details>
<summary>How it works</summary>

*Site administration > Appearance > Boost Union > Dimensions: export and import*
(`/theme/dimensions/settingstransfer.php`).

- **What it moves.** Every setting of `theme_dimensions` and `theme_boost_union` on a page of Boost Union's settings
  category, with the files of the file settings; Boost Union's flavours (with their four images), smart menus with their
  items, and which snippets are on and their order; and the branding of course categories. Ids travel as keys another
  site can match: a cohort by its ID number, a role by its short name, a category by its ID number or else its path of
  names, a course custom field by its short name. A menu or item restricted to a role or a cohort the site does not have
  is written hidden, because Boost Union would show it to everybody. A smart menu's location and presentation must be
  ones this site's providers offer; the providers' own settings of a menu or item do not move. A file exported before
  Boost Union 2026100515 still imports: its menus are read as Boost Union's upgrade converts them. Boost Union's
  per-course settings and the category share picture do not move.
- **How.** The export is a JSON file, or a zip of it and the files when anything holds a file. An import first shows a
  preview: every setting and record of the file beside what the site holds, each row ticked when it would change
  something. Only the ticked rows are written, each as its own settings page or editor writes it. An import never
  deletes a row the file leaves out.
- **Who.** Holders of `theme/boost_union:configure` in the system context who can open Boost Union's settings. Each
  setting is written only when its own page admits the person; a category's branding only where the person holds
  `moodle/category:manage`.
- **Undo.** Before writing, the import keeps what it replaces under *Earlier states*: the ten newest are kept. Restoring
  one is an import of it, with the same preview; a restore also deletes the rows the import had created.
- One import runs at a time on the site; a second one waits 10 seconds and is then refused.
- **Images to optimise.** Above the export button the page lists the images the export would carry that need work (too
  large, too wide, the wrong format), with the page where each one is changed. It only informs: nothing is resized.

</details>

### Boost Union flavours compiled ahead of time

Boost Union compiles a flavour's stylesheet when a browser first asks for it, so after every cache reset the first
visitor of each flavour waits for a whole theme compile (23 s measured on a development site). The theme compiles them
before anybody asks.

<details>
<summary>How it works</summary>

- **The scheduled task** *Compile the flavour stylesheets no visitor has asked for yet*
  (`\theme_dimensions\task\warm_flavour_css`) runs every minute. While every sheet is built a run is one query and a
  file check per flavour.
- **Which flavours:** a flavour applied to at least one category or cohort, or offered as a look. A flavour that applies
  to nothing is not compiled.
- **One process per flavour.** A compile is too heavy for the cron process itself, so each sheet is compiled by a
  child process, one at a time: about 8 to 11 seconds of CPU and 150 MB of memory each, on the machine that runs cron.
  The child is started with cron's own PHP binary, or with *Path to PHP CLI* (`pathtophp`). With neither, or with
  `proc_open()` disabled, flavours are compiled on first request, as Boost Union does without this theme.
- **A flavour whose SCSS does not compile** is tried once per theme revision.
- **Several web servers:** the task fills the shared cache (`core/postprocessedcss`) and the compiled file of the
  machine that runs cron; every other web server writes its own file from the shared cache instead of compiling it, and
  so does a cron container started anew for each run. So the application cache must be one every machine reads (Redis,
  for instance); the local cache directory may be each machine's own.

The same work can be run by hand, for instance as a step of a deployment:

```
php theme/dimensions/cli/build_flavour_css.php --all
php theme/dimensions/cli/build_flavour_css.php --all --dry-run
```

</details>

### Identity fields

The settings under *Who the person is shown as* (*Identity* tab) decide what identifies the logged-in person in the
navbar and the profile layer: a name, a rank and war name, an ID number, a custom profile field - with display patterns
that partly hide a value on the server.

<details>
<summary>How it works</summary>

The name beside the avatar in the navbar (`theme_dimensions/identitynavbar`), and the title and the further lines of the
profile layer (`theme_dimensions/identitytitle`, `theme_dimensions/identitylines`), with display patterns
(`theme_dimensions/identitypatterns`) that format or partly hide a field there.

- **The fields**: the full name in the site's format (`fullname`), the alternate name (`alternatename`), the first name
  (`firstname`), the username (`username`), the email address (`email`), the ID number (`idnumber`) and each custom
  profile field of type text, drop-down menu or social (`profile_field_<shortname>`).
- **The defaults change nothing**: the full name in the navbar and as the title, no further line, no pattern. An empty
  field falls back to the full name.
- **Visibility**: a custom profile field is shown only while Moodle's own rule shows it to the person (a field "not
  visible" needs `moodle/user:viewalldetails`).
- **Display patterns**: one `field=pattern` per line. In a pattern `#` shows the value's next character, `*` hides it
  (printed as •) and any other character is printed as written. Only the value's letters and digits fill the pattern,
  so separators stored with the value are ignored: `username=***.###.###-**` shows `12345678909` (or
  `123.456.789-09`) as `•••.456.789-••`. The setting refuses a line without `=`, an unknown field, a pattern with no
  `#` or `*`, and a field named twice. The pattern is applied on the server, so the hidden characters are not in the page. A value whose
  count of letters and digits is not the pattern's is shown as stored: a pattern is a format, not a rule that withholds
  a field. It applies to the theme's own surfaces only.
- **Under "log in as"** the fields are those of the account logged in as. The values come from the session: a field
  somebody else changes reaches the person at their next login.

</details>

### Profiles, guests and Boost Union's settings

<details>
<summary>How it works</summary>

- **Who may open a profile.** A person may open another person's profile only when they can see every profile, when
  they share a course whose participant list they may see, or when they come from the page of a course in which the
  other person is a course contact. The rule only ever narrows core's answer, and it applies while core's
  `forceloginforprofiles` is on.
- **Courses on a profile.** Moodle's profile page lists every course of the person it shows. The theme prints that list
  without the courses local_unlistedcourses would not list to the reader. The *Courses* branch of the Navigation block,
  the pages a profile links to (forum posts, notes, the grade overview), global search and the Moodle App keep Moodle's
  own rules; hiding the course list of every profile (`hiddenuserfields`, *My courses*) closes the first of these too.
  The *View more* link and the list's limit (`navcourselimit`) count the courses left, and a list with no course left
  is not printed; a profile that names no withheld course is printed exactly as Moodle built it.
- **The guest account's home page** is set on the *General settings* tab (`theme_dimensions/guesthomepage`,
  `theme_dimensions/guesthomepageurl`).
- **Login.** The theme draws no login page of its own: the login page and every login setting are Boost Union's. With
  [auth_loginsteps](#optional-plugins) installed and its shell the site's door, tool_mfa's second factor and
  tool_musudo's privileged session stand on that plugin's shell.
- **Boost Union settings that change the course cards** (*Boost Union > Look*, tab *Dashboard / My courses*): *Show
  course progress* (`courseoverviewshowcourseprogress`), *Course image source* (`courseoverviewimagesource`: a course
  without an image draws its category's cover) and *Show course images* (`courseoverviewshowcourseimages`) decide the
  showcase's cards and the calendar trail view's popovers as they decide Boost Union's own.
- **Pages strip.** With local_page installed, a category page names that category's pages under its hero.
- **Recommendations.** The theme adds its checks to Boost Union's recommendations overview, each titled
  "Dimensions: ...".

</details>


Reference
---------

### Requirements

- Moodle 5.3. The theme requires `2026100500` and declares `$plugin->supported = [503, 503]`; it is not meant to be
  installed on any other release.
- PHP as Moodle 5.3 requires it.

### Required plugins

| Plugin | Version | Why |
|---|---|---|
| [theme_boost_union](https://github.com/moodle-an-hochschulen/moodle-theme_boost_union) | 2026100517 or later, its Moodle 5.3 version (`MOODLE_503_STABLE`, v5.3-r6: the release that added its dark mode logos and colours, which the settings export carries) | The parent theme. |
| [local_unlistedcourses](https://github.com/uaiblaine/moodle-local_unlistedcourses) | 2026100517 or later | Decides which courses and categories are listed, unlisted or public; the category showcase, the public pages and the listings ask it. It also says which courses the reader waits for in a program (enrol_muprog) and where their program page is (from 2026100673). |
| [local_dimensions](https://github.com/uaiblaine/moodle-local_dimensions) | 2026100543 or later, its Moodle 5.3 version (`main`) | Competency Dimensions: the custom fields of competencies and learning plan templates, and the learner's plan overview, where the theme sends a plan's owner (the overview opening a competency named in its address, and its link back to Moodle's plan page, from 2026100543). Required from 2026100643. |
| [block_dimensions](https://github.com/uaiblaine/moodle-block_dimensions) | 2026100508 or later, its Moodle 5.3 version (`main`) | The learning plan card the theme's learning plans page draws (`block_dimensions\plan_cards`, from 2026100644), its favourite star and plan tag filters (from 2026100645). Required from 2026100643 with local_dimensions, which it depends on. |

### Optional plugins

| Plugin | What it adds |
|---|---|
| [customfield_picture](https://github.com/uaiblaine/moodle-customfield_picture) (recommended) | The field type of the landing pages' four badges and their share picture. Without it, or with the Picture type disabled, those five fields are not created and nothing draws them; the theme's recommendation in Boost Union's overview says so. Install it later and use that recommendation's fix to create them. |
| auth_loginsteps | Its own shell for the second factor and privileged session pages, while that shell is the site's door. The theme asks it by class name and never requires it. |
| [local_page](https://github.com/uaiblaine/moodle-local_page) | The pages strip on a category page. Without it the strip is simply not drawn. |
| [mod_subcourse](https://github.com/uaiblaine/moodle-mod_subcourse) | The *Trail* page model: a course whose Subcourse activities are the courses of a trail, in order. Without it, or with the module disabled, the Trail line of the page model is not offered (it stays in the field, whose lines are positions) and a course saved as a trail reads as a course. |
| mod_noticeboard | The *Selection* page model: a public contest, a prize or an internal selection, whose notices and schedule are the activity's. Such a course has a page of its own (see [The page of a selection](#the-page-of-a-selection)). Its settings hide the landing page fields that page does not use, and their stored values are kept and ignored. On the cards, in the calendar and in the navigation drawer it is still named a course. Without the activity, or with it disabled, the line is not offered and a course saved as a selection shows a course's page, with no kind on its card. See [The Selection line](#the-selection-line-on-a-site-with-a-line-of-its-own). |
| [filter_shortcodes](https://github.com/uaiblaine/moodle-filter_shortcodes) | The `[relatedcourses]` shortcode. Without it the theme's `db/shortcodes.php` is never read; with the filter off, a text holding the shortcode shows it as written. The theme's recommendation in Boost Union's overview says which. |
| [tool_imagepicker](https://github.com/uaiblaine/moodle-tool_imagepicker) | A crop dialog in every image field of the theme: the landing page's share picture and badges, and the category editor's background image, card cover and badges. The share picture is cropped to the 1200 x 630 shape of a link preview and stored at that size; the other images are stored at most at the size they are shown at, and their crop dialog offers a choice of aspect ratios with the ideal one for the place recommended (1:1 for a badge, 16:9 for the background image and the card cover, each with a free crop). Core's course image in the course settings is the picker too (2:1 recommended), while the site allows one course image of web image types, as it does by default. Without it, those fields are core's file manager, and the link preview image is still made by the theme (1200 x 630, a JPEG under the 600 KB WhatsApp accepts). The theme asks it by class name and never requires it. |
| [tool_courserating](https://github.com/marinaglancy/moodle-tool_courserating) | The course ratings on the showcase's cards and in its course dialogue: a star, the average and the number of ratings for every reader who sees the card, and in the dialogue the plugin's rating block with a link to its reviews. The theme only reads the plugin's summary table, one statement per page of cards, and keeps nothing of its own. Without it, or where it rates no course, nothing is drawn or read. The theme asks it by class name and never requires it. |
| tool_muprog (with tool_certificate for certificates) | The learner's own program page (*My programs* > a program) drawn by the theme, and programs in the calendar's Trails view. A manager's view of another person's program, and any program over 60 items, keep tool_muprog's own page. Where tool_certificate issues the program's certificate, the page says so and links the certificate issued to that person for that allocation. The theme asks both by class name and never requires them. |
| [paygw_stripe](https://moodle.org/plugins/paygw_stripe) | The wording of a Stripe price on the showcase's cards, in the course dialogue and on the landing page: a subscription's period after the amount, the first period free, taxes included or not, discount codes accepted, payment by invoice, and the *Subscription* option of the *Price* filter. The theme reads, from core's payment accounts, the gateway's type, period, first-period-free, tax behaviour and discount-code settings and nothing else of its configuration (never its keys or webhook secrets), keeps them per payment account in the cache `paymentterms`, and reads nothing while paygw_stripe is not installed or not enabled. A setting it does not recognise yields the plain amount. Payment itself stays core's and the gateway's. The theme never requires it. |
| [mod_jitsi](https://github.com/SergioComeron/moodle-mod_jitsi) | A Jitsi room's opening drawn in the calendar for as long as the room is open, as BigBlueButton's: when the room closes at most 12 hours after it opens, the opening is a bar to its closing in every view; a longer window, or none, stays a point. The Live view's room popover answers for its rooms too, with the room's opening, closing and the course's contacts, never its tokens. Without it, only BigBlueButton's rooms are read. The theme reads its table only where it exists and never requires it. |

#### The page of a selection

The page reads one board of the course: the one that mod_noticeboard shows on the selection's page. The theme keeps nothing
of it.

- **The banner** says the first of these that holds: the selection is suspended or cancelled, since when and by which
  notice; a result was published today, by the site's calendar, and no stage bound to an enrolment method is open; the stage
  that is open, its deadline and the days left; the next stage; a stage with no date; or that every stage is over.
- **The card** says what this person can do. Somebody enrolled, with an application or with an enrolment that is scheduled,
  suspended or over reads what the theme says on any course. Anybody else reads that registration is open, with the
  enrolment methods; that it opens on a date or ended on one, by the stages bound to an enrolment method; or the theme's own
  reason. A visitor always has a way to log in and come back.
- **While the selection is suspended or cancelled the page registers nobody**, and shows no enrolment method, price or
  offer. The theme learns it from the board that feeds the page: with that board hidden, restricted or no longer shown on
  the page, or with the activity disabled, the page offers what any course's page offers. To close every way in, Moodle's
  own enrolment page included, switch the enrolment method off in the course.
- **Then** the notice that stands out (today's result, the pinned one or the newest), an index, the notices, the schedule
  and the page's text, whose headings make the index.
- **Times are in the site's time zone**, whatever the reader's, with the zone's name written.

The page opens for whom any course's page opens. Drafts, scheduled notices and notices for the enrolled only are on it for
nobody, the staff included.

#### The Selection line on a site with a line of its own

The page model is a custom field, and Moodle stores the position of its line, not its words. The theme writes *Selection*
as the fourth line on a new site, and on an upgrade when the field has exactly three. It remembers that in
`theme_dimensions/landingcontestline`, which the export of the settings leaves out. A site with a fourth line of its own
keeps it: the courses that use it do not change, and the site has no selections. To have them there:

1. Give the courses that use the fourth line another page model.
2. In *Site administration > Courses > Course custom fields*, edit the page model's options so that the fourth line is
   the selection's. A line of your own may follow it.
3. Tell the theme that the fourth line is the selection's:
   `php admin/cli/cfg.php --component=theme_dimensions --name=landingcontestline --set=1`, then purge the caches.

The setting speaks of the fourth line, whatever it says: before you put a line of your own there, set it to 0. Installing
the theme again after an uninstall keeps the field and forgets the setting; step 3 alone brings the selections back.

A field with only one or two lines works the same way: complete it up to the fourth line, in the order Course, Event,
Trail, Selection.

### Installation

Install the plugin like any other plugin, to the folder `theme/dimensions`. See
<https://docs.moodle.org/en/Installing_plugins> for the details.

After installation the theme looks and behaves like Boost Union. Select it in *Site administration > Appearance >
Themes > Theme selector* to activate it; its own settings live in *Site administration > Appearance > Boost Union >
Dimensions*.

Installing the theme creates two course custom field categories, *Course landing page* (the landing page fields, their
short names prefixed `dimensions_`) and *Focus mode* (one checkbox). They are created once and never deleted; fields
whose short names already exist on the site are left alone. The five picture fields of *Course landing page* are
created only where customfield_picture is installed and enabled.

After an upgrade or a cache purge, the scheduled task compiles the Boost Union flavours' stylesheets within a minute or
so. A deployment that wants them ready before the site opens runs, after `admin/cli/upgrade.php` and
`admin/cli/purge_caches.php`:

```
php theme/dimensions/cli/build_flavour_css.php --all
```

### Settings

*Site administration > Appearance > Boost Union > Dimensions*:

| Tab | What it holds |
|---|---|
| General settings | The *Look* section's `theme_dimensions/selectableflavours` (the flavours a logged-in person may choose as their own look; saving the list gives each listed look a cohort, *Look: ...*, and empties the cohort of a look taken off it) and `theme_dimensions/lookmenufavicons` (off by default). The *Guest account* section's guest home page (`theme_dimensions/guesthomepage`, `theme_dimensions/guesthomepageurl`). |
| Identity | The navbar style: dark in the brand colour, or *Leave it to Boost Union*; the navbar's lower edge (`theme_dimensions/navbaredge`: a 1px line, the 3px band, the default, a 5px band, a soft, medium or strong shadow, or none) and its colour (`theme_dimensions/navbaredgecolor`, empty by default: a step of the brand colour that stands out from the navbar), with one of its own for the dark mode (`theme_dimensions/navbaredgecolordarkmode`, empty by default); the visitor's actions, the side menu (`theme_dimensions/navbardrawer`), the context bar while reading and its colour (`theme_dimensions/navbarcontextcolor`, and `theme_dimensions/navbarcontextcolordarkmode` for the dark mode, both empty by default), auto-hide, the compact navbar on tablets, the dark palette (`theme_dimensions/darkpalette`: *Moodle default*, the default, or *Adaptive*) and the control colour in dark mode (`theme_dimensions/darkcontrolcolor`). Under *Who the person is shown as*: `theme_dimensions/identitynavbar`, `theme_dimensions/identitytitle`, `theme_dimensions/identitylines`, `theme_dimensions/identitypatterns` and `theme_dimensions/profilelayer` (on by default). |
| Focus mode | The master switch, the default width, the excluded page types and the default for new courses. |
| Workshop | `theme_dimensions/workshopdesign` (off by default): the pages of the Workshop activity in the theme's layout. |
| Course landing page | The banner's format (`theme_dimensions/landingheroformat`: in the content column, the default, or full width); the page model, modality and study format a new course starts with; existing courses never change. `theme_dimensions/relatedcount`: how many related courses a landing page shows at most (4 by default). |
| Category showcase | The showcase switch, the public pages and their live listing, the page size, the grouping by state, the tree depth, the filter groups, `theme_dimensions/categoryrelevantareas` (off by default: offer only the areas with something for the person), the cover video size limit and the site-wide hero image. |
| Calendar | `theme_dimensions/calendarcoreview` (on by default: Moodle's calendar and its iCal feed lead to the theme's calendar), `theme_dimensions/calendarblocks` (on by default: the calendar blocks drawn with the theme's calendar), `theme_dimensions/calendarpublic` (off by default: the public calendar for visitors), `theme_dimensions/calendarguide` (on by default: the Live view, for accounts only), the public calendar's shared-cache lifetimes, and one colour per event type under *Event type colours* (`theme_dimensions/calendarcoloursite`, `calendarcolourcategory`, `calendarcolourcourse`, `calendarcolourgroup`, `calendarcolouruser`, `calendarcolouractivity`, `calendarcolourother`, `calendarcolouropen` and `calendarcolouroverdue`; each defaults to the theme's own colour and accepts a hexadecimal colour only). |
| Competencies | `theme_dimensions/planscardlayout` (the learning plans page's card layout, horizontal by default) and `theme_dimensions/planownerredirect` (on by default: a learner's own plan opens in the plan overview). |

### Data stored

The theme has one table, `theme_dimensions_cat`: the branding of a course category on the category showcase (layout,
colour pair, overlay, tagline, card text, default organisation, public summary and public page text), one row per
category somebody branded, with `usermodified` (the user who last saved it) and the times it was created and saved. A
row is kept until the category is deleted (an event observer removes it) or the theme is uninstalled. The category's
images, cover film and badges are files of the theme in the category's context, and the site-wide fallback hero image a
file in the system context; core deletes them with the category's context or with the theme.

Caches, none holding a person:

- `categorybranding`: the branding per category, with nothing a viewer's rights decide in it.
- `coursecategory`: the category of each course, to draw the cover of a course card without an image; a course's entry
  is dropped whenever the course is created, restored, updated (a move included) or deleted.
- `publiccalendar` and `publiccalendarrev`: what the public calendar shows visitors (the public categories' events and
  the public event courses, per window and language, the same for everybody) and its revision token per half.
- `coursecompetencyclass` and `coursecompetencyrev`: the course competencies page's class figures (counts per
  competency per course, no user id) and their revisions.
- `livestatus`: what the meeting, room and quiz services last reported to the calendar's Live view (running or not, a
  count, a start), stamped with the instant it was read and read again after a minute; who may see a count is decided
  on every request. To know who entered a Google Meet session the Live view reads the standard log store's `room_entered`
  rows, and nothing when that store is off.
- `paymentterms`: where paygw_stripe is enabled, per payment account, whether the account and its gateways are enabled
  and Stripe's display settings, stamped with the times core last saved them; no key or secret.
- `identityfields`: the definitions of the custom profile fields (short name, type, order, visibility), read only while
  a setting names a custom field and emptied when a profile field or category changes.
- `flavourmenu` and `flavourchoice`: the offered looks' titles, and which look a session last applied (session only).

The theme also stores seven user preferences: the focus mode reading width, the category view (cards or list), how a
person left each of their most recent category pages (organisation, view and filters, at most twenty categories),
whether they folded a category page's header, whether they folded the course notice, the event keys, category and
filters they left the theme's calendar page in (`theme_dimensions_calendar`), and the Boost Union flavour they chose as
their look (`theme_dimensions_flavour`). Uninstalling the theme deletes them.

The competencies a reader chooses as the columns of a course's class report, and the widths they give the columns, are
kept in one user preference per reader and course, `theme_dimensions_classreport_<course id>` (the competency ids in
the course's order, at most 30, and the widths in pixels, as a short JSON value). It is kept until the reader goes back
to the default columns (which removes it), the course is deleted (which removes every reader's choice on it), the
account is deleted or the theme is uninstalled; a data request exports it as stored. Only the theme's web service
writes it, after the class report's own access rule; Moodle's preference services refuse it.

The works of a Workshop activity a teacher marked as checked while its grades are calculated are kept in one user
preference per teacher and activity, `theme_dimensions_workshopreview_<course id>_<activity id>`: short codes, at most 222,
with no grade and no name. It is kept until the teacher takes the marks back, the activity or the course is deleted, the
account is deleted or the theme is uninstalled; a data request exports it as stored, and nobody else sees it.

The filter values a reader sets on the class report are kept by Moodle's report builder in its table
`reportbuilder_user_filter`, one row per reader and course, until the reader clears them, the account is deleted or the
theme is uninstalled. Moodle's own privacy provider covers its custom reports only, so the theme's provider declares
these rows: a data request exports them in the reader's user context, and a deletion request removes them; deleting a
course deletes the class report's report builder record of that course with the values stored on it.

The flavour stylesheets the theme compiles ahead of time are written where Boost Union keeps the ones it compiles
itself: core's `core/postprocessedcss` cache, the theme's localcache directory and its temporary directory. They hold
no personal data and are dropped by every cache reset. A flavour whose stylesheet failed to compile is remembered in
`theme_dimensions/flavourcss_failed` until a later revision compiles it.

Each look the setting offers has a cohort in the system context, named *Look: <flavour>* with the idnumber
`theme_dimensions_look_<flavour id>` and stamped with the component `theme_dimensions`: its members are exactly the
people who chose that look, so an administrator can restrict a Boost Union smart menu or menu item by look with Boost
Union's own cohort rule. Do not use these cohorts in a flavour's cohort rule (a person in one already chose that look).
The membership is self-chosen: anyone offered a look joins its cohort by picking it, so never use a look cohort to grant
anything - no cohort sync enrolment (`enrol_cohort`), no cohort role assignment (`tool_cohortroles`), no dynamic cohort
rule, no availability condition. Core's pickers list these cohorts beside every other one, and the component stamp does
not keep them out. The membership follows the stored preference: it changes with every choice, and the scheduled task
*Keep the look cohorts in step with the chosen looks* (daily) makes a missing cohort again and undoes memberships
changed elsewhere. Core's cohort pages refuse to edit, delete or assign a stamped cohort; core's cohort web services do
not, so if a look cohort is deleted anyway, the theme first hides every smart menu and item restricted by it (which
would otherwise show to everyone once Boost Union drops the cohort from the rule), and the recommendation *Dimensions:
Smart menus restricted by look* in Boost Union's overview lists them until they are re-pointed and shown again. A look
taken off the list keeps its cohort, emptied (by an adhoc task above 500 members). Uninstalling the theme keeps the
cohorts and their members and clears the stamp, so they become ordinary cohorts.

The earlier states of the export and import page are files of the theme in the system context (file area
`settingssnapshot`), one per applied import, the ten newest kept; core deletes them with the theme. They hold the
settings and records the import replaced, and no user: who applied an import is in the log (event *Theme settings
imported*).

Beyond that the theme writes core's own rows and leaves them to core: a course a person stars on the showcase is core's
course favourite (component `core_course`); the short address of a landing page is a row of core's `shortlink` table
with user id 0; and installing the theme creates two course custom field categories (*Course landing page* and *Focus
mode*), whose values are what course editors type about their courses. Focus mode keeps its state in the session only.

All personal data is covered by the Privacy API (the look cohorts' memberships through core's cohort subsystem, which
the theme's metadata links): a data request exports the seven preferences, the class report's column choices and filter
values, the works checked in each Workshop activity, and, in each category whose branding the person last saved, that they saved it and when; a deletion request
clears that stamp (`usermodified` becomes 0) and keeps the branding, which is the category's institutional content.

### Capabilities

The theme declares one capability of its own:

- `theme/dimensions:viewguide` (category level, read, granted to the manager archetype): in the calendar's Live view,
  and there alone, its holder also sees the course and activity events of the courses where they hold it but are not
  enrolled, for the day shown. Each course is judged in its own context, so an override at a course (prevent or
  prohibit) takes it out; a hidden course needs `moodle/course:viewhiddencourses` there too, and a course in a category
  `local_unlistedcourses` withholds from the holder stays out. The Live view shows the first 100 such courses of the day, in
  category and course order, and offers "Load all" up to 1,000. Group events, overrides and personal events of those
  courses are never shown, the month, week and day views, the calendar blocks and the iCal feed are unchanged, and
  nobody gets the capability through the guest account. In a course where they hold it, the Live view also tells them when
  a session began at least 10 minutes ago and its service reports nothing running ("Should be live"). How many people
  are in a live session is shown only to whoever may see the course's participants (`moodle/course:viewparticipants`,
  and `moodle/site:accessallgroups` for an activity in separate groups). A holder can also group the Live view by **Host**
  and by **Room**, and sees a conflict mark on two sessions that overlap by at least a minute on the same host or room.
  A session's host is the person its activity names (a Scheduler slot's teacher, a Google Meet room's organiser) or
  else the course's contacts; a host counts for a conflict only when the activity named them or they are the course's
  only contact, so co-teachers are never double-booked. A room is a Zoom account, a Google Meet link or the event's
  location (compared without case or extra spaces); BigBlueButton and Jitsi rooms are never exclusive. Hosts and rooms
  are told only for the courses where the holder has the capability, names in the form `moodle/site:viewfullnames`
  allows there; a Zoom account is named from mod_zoom's own cache when it already holds the name (the theme never calls
  Zoom), else "Zoom account 1, 2...", and its Zoom id never reaches the browser.

Its settings page is guarded by Boost Union's `theme/boost_union:configure`; the category appearance editor asks for
core's `moodle/category:manage` in the category, and every other page and web service of the theme asks core's own
capabilities and the visibility rules of `local_unlistedcourses`.

### Translations

The English strings and the Brazilian Portuguese translation (`lang/pt_br`) are maintained in this repository and ship
in its downloads and release zips. The package in the Moodle plugins directory carries English only, as the directory
requires; sites that install from there get the translation through [AMOS](https://lang.moodle.org/).

The theme was built for a Brazilian site. The CPF username mask it once carried lives in the authentication plugin
`auth_loginsteps` now (its setting `logincpfmask`, with the same `?nocpf=1` way back to a plain form), which arms it
on core's login form under any theme; nothing of the mask is the theme's.

### Roadmap

- **The competency framework's user experience** across the dimensions family of plugins (local_dimensions,
  block_dimensions, block_compass), with this theme as its home. Done: the family tokens, core's competency pages and
  dialogues in the theme's design, the class report and the evidence timeline. Next: the in-plan user competency
  summaries as templates of their own.

### Credits

Built on [Boost Union](https://github.com/moodle-an-hochschulen/moodle-theme_boost_union) and on the
[Boost Union Child](https://github.com/moodle-an-hochschulen/moodle-theme_boost_union_child) boilerplate by
moodle-an-hochschulen (Moodle an Hochschulen e.V.), Alexander Bias, Daniel Poggenpohl and Lars Bonczek. The structure
of `config.php` and `lib.php` comes from that boilerplate, so its documentation about how a Boost Union child theme
works applies to this theme as well. The boilerplate's two SCSS inheritance settings were removed in 2026100713: Boost
Union's pre and extra SCSS reach this theme through core's own call. The Behat step definition overrides are theirs
as well.

### License

This plugin is licensed under the [GNU GPL v3 or later](http://www.gnu.org/copyleft/gpl.html).

Copyright: 2026 Anderson Blaine
