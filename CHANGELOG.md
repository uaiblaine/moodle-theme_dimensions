# Changelog

All notable changes to `theme_dimensions` are recorded in this file, in the format of
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## Unreleased (v5.3-r1-dev)

- **A smart menu item whose address takes the course's name leads to the right address when that name has an `&`, a `<` or a
  `>`** (2026100762; no table, service or permission change). In the site's drawer and in the profile layer the sign was
  escaped twice, so the link asked for `A &amp; B` where the course is *A & B*. An address is still refused when a name
  turns it into a script.

- **A learner's competency says at once how they stand, by whose judgement and what is new since** (2026100759; tier 3: shows
  ratings and evidence, and draws them again through Moodle's fragment service; no table, service or permission change).
  - In a plan and in a course, the rating comes first, in its own words, with what it means and where it comes from: who
    rated it and when, or that an activity, a course or a rule set it.
  - The whole scale is under it, with the learner's place and the level asked for, whatever its length.
  - Evidence stored since the rating is pointed out, and the list is in two parts: since the rating and behind it.
  - In a plan, its competencies are beside the one on show, each with its rating and what is new; on a phone, in a menu. In a
    course, the title leads to the others. They stand for Moodle's *Jump to competency*.
  - *About this competency* and the comments are folded; the comments open when there are some.
  - A rating, a review or a deletion is answered in place, and the keyboard stays where it was.
  - A review under way is a line under the scale, with who reviews and what can be done.
  - A completed plan says that its ratings are those of the day it was completed, and its evidence is no longer deleted there.
- **Every competency page about one learner says whose page it is** (2026100758; tier 3: reads who may see whose ratings; a
  new optional parameter of a read-only web service; no table or permission change).
  - One header on a learner's plans, plan, competency in a plan, evidence and competency, and on their breakdown and
    competency in a course: the picture, the name, what of theirs is open and one fact, the next due date or how many
    competencies they are proficient in. It follows what is done on the page, a rating given or a plan completed.
  - On the two pages of a course, who may read the class goes to the previous and the next learner by name, and finds any
    other from the arrow beside the name. Each link keeps the competency or the activity, and the group.
  - A mentor or a parent gets the header there without the other learners, over Moodle's own selectors. A learner's own page
    of a course is as it was, without the empty box beside the heading.
  - An email or another identity field is shown in a course only to who the class report lists that learner to.
  - The group and the activity stay one line under the header, without a box. The plan's name and its progress are no longer
    printed twice, and the competency is the page's second heading.
  - The class report's table draws every line between two learners, and says that it scrolls sideways only when it does.
- **Workshop activity: find who sent and who assessed** (2026100757; tier 3: reads grades and names; no table, service or
  permission change). With *Theme's layout for the Workshop activity* on, once the activity is closed, and while the grades
  are calculated, the teacher's page:
  - Lists each work with its grade, the grades it received and who gave them, and finds one by the author or the title.
  - Lists each assessor with the works they were given, the grade they gave to each, what they earned for it and what they left
    undone. A press on a name goes from one list to the other.
  - Shows who sent nothing or left an assessment undone, in the order of the names or of the grades.
  - Names nobody Moodle would not name to the reader, and stays in the group in view.
  - Folds Moodle's report of grades once the activity is closed. The filters by initials are there.
  - *Same grade for all* is pointed out only where the form has two criteria or more: with one, equal grades are a coincidence.
- **The class report fits the learners on the first screen** (2026100756; tier 3: a new read-only web service; no table or
  permission change).
  - Moodle's selects of learner, group and activity no longer take a band of their own. The activity and the group are in
    *Filters*, apply at once and are kept in the page's address; *All learners* finds a learner by name and opens their page.
  - The figures take one line. *By competency* shows the three competencies with the fewest proficient learners, whatever
    their number; *Show all* lists every one by its part of the framework, and each part opens and closes on its own.
  - *Table view* is now *Moodle table*, in the *View* menu, and has a button back to the report. Another group chosen there
    keeps the table; the activity is chosen in the report, and a learner is opened from their name.
  - A learner's link names the group they are read under. Without it Moodle's page could show another learner, the first of
    the group it remembered.
  - A column hidden or shown while an activity is chosen no longer drops the columns chosen for the rest of the course.
  - The *Learners* figure is gone: the bar says how many there are. The lines of the grid are single and the ratings centred.
- **Workshop activity: the grades to look at before they are released** (2026100755; tier 3: reads grades, one new entry script
  and one new user preference per activity; no table, service or permission change). With *Theme's layout for the Workshop
  activity* on, while the grades are calculated, the teacher's page:
  - Says which works to review and why: a grade far from the others, or an assessment that was not made. It also names who
    gave every work the same grade. None of this says that a grade is wrong, and the page says that a work without a sign may be.
  - Lists every work with the grades it received on a line, the calculated grade, and the author's grade for assessing, with a
    search in larger classes.
  - Opens a work with its assessments side by side, criterion by criterion, and leads to Moodle's pages to assess it, to
    change a weight or to set the grade.
  - Keeps which works the teacher has checked. A work whose assessments change is on the list again.
  - Draws three works without a sign, to find mistakes that every colleague let pass.
  - Asks for a new calculation when an assessment or a weight changed after the last one, which Moodle does not say.
  - Folds Moodle's own report, which stays on the page.
- **The class report's filter bar ends inside the window** (2026100754; tier 2; no table change), from the family's kit
  2026100508. An open panel or menu is never taller than the room there is for it, and scrolls inside instead. A press
  outside gives the keyboard back to the button it came from, and `/` pressed in a dialogue opens no search behind it.
- **Workshop activity: a page that tells the teacher what needs them** (2026100753; tier 3: reads grades and asks
  capabilities; no table, service or permission change). With *Theme's layout for the Workshop activity* on, who manages any
  part of the activity and sends no work sees a new page of it:
  - The five phases in one line, and one card with what needs them now: the form or the examples still to prepare, the works
    to allocate, the assessments that are late, the grades to calculate.
  - Changing the phase opens a dialogue that says what is still missing. Any other phase is one menu away.
  - Before the submissions open, a list of what is ready and what is not. An example without the teacher's own assessment is
    marked, which Moodle does not do.
  - Who sent a work and who did not, with filters and a search in larger classes; then who still has works to assess, and how
    many assessments each work has.
  - The numbers are of the group in view. Moodle's board counts the whole activity.
  - While the grades are calculated, Moodle's form stands on the page, where Moodle prints it over the title. Its report of
    grades and its tools are the same.
  - *Manual allocation* has one row per person, with the assessors of their work as chips.
  - Who has a teacher's right and also sends a work keeps Moodle's page.
- **Audit round 17** (2026100752; tier 3: access and file serving; no table, service or permission change). The filter bar
  is the family's kit 2026100507.
  - **A selection that is suspended or cancelled lets nobody in by its guest link.** The link and its form now open the
    page, which says that the selection is stopped, where they led straight to the course. As before, Moodle's own
    enrolment page closes only when the enrolment method is switched off.
  - **Maintenance mode closes the public pages.** Visitors and the guest account get Moodle's maintenance message on a
    course's page, a public category and the public calendar, and their files and services answer as closed. Until now
    they stayed open, and a suspended selection was drawn there as a course that takes enrolments.
  - Where the site forces the login, a category's images ask an account for what it owes the site first, as Moodle's do.
  - A colour setting with an opacity over 1, which Moodle and Boost Union accept, no longer costs the site its whole
    stylesheet under the adaptive dark palette, and one that is no colour or fully transparent counts as unset there.
  - Dark mode: Boost Union's dark colours are lifted to 4.5:1 wherever they are text, the see-through ones included; the
    icons of Boost Union's course header can be read again. The reading bar's edit switch reads on the bar's own colour in
    both modes, and the small line over a course page's title reads on every brand colour.
  - Right-to-left pages: the arrow of the Workshop's phases, the fade of a selection's index and those of the calendar's
    Trilhas point the right way.
  - Workshop: on a phone, the error of the overall feedback stays until that field is answered and goes when it is, and a
    second press of the error button no longer breaks the sheet. The learner's page numbers the colleagues' assessments
    among themselves, says no average where only comments are given, names a mark of "Number of errors" left without a word,
    and tells who may ignore the deadlines that a late work can be changed.
  - Calendar without JavaScript: a session that crosses the edge of the days shown says both its days.
  - A selection's page: saving the course keeps the related courses chosen by hand, a visitor sees one link to log in, and
    the banner and the schedule say the same of a paused stage with no dates.
  - Class report: Filters says so when no filter has anyone to list, a menu held or gone while open is closed for good, and
    the panel opens inside a dialogue and not behind it.
  - A plan's title no longer runs under its menu on a horizontal card with no star, and a shortened text keeps its "<".
- **A flavour's dark mode background image travels with the settings** (2026100751; tier 3: the settings transfer writes a
  Boost Union column; no table of the theme's). Boost Union 2026100518 gave a flavour a background image for dark mode, and
  *Export and import* now carries it beside the light one. On an older Boost Union, which has no such image, one in the
  file is left out.
- **The class report's filter bar in a narrow column, and three smaller repairs** (2026100750; tier 2; no table change), from the family's kit 2026100506. In a narrow column of a wide window (a block drawer,
  a side column) Filters opened a sheet across the whole window: the panel now hangs under the controls, as wide as the
  bar, and is a sheet on a narrow screen only. A bar whose controls do not fit beside a long scope takes its narrow form
  instead of wrapping. Escape puts a button's tooltip away until the reader comes to a button again. A filter with no value
  to offer no longer draws its heading, and the edges are thicker where the system asks for more contrast.
- **Workshop activity: the criteria in a sheet over the work, on a phone** (2026100748; tier 2: two AMD modules, a stylesheet and a
  template; no table, service or permission change). With *Theme's layout for the Workshop activity* on, where a
  colleague's work or an example is assessed:
  - On a screen narrower than 992 pixels the page shows the work, and a bar at its foot says how many criteria are
    answered. *Assess* opens the form over the lower part of the screen, one criterion at a time, while the work above it
    can still be read and scrolled. After the criteria come the overall feedback and Moodle's own buttons.
  - A form that was refused opens at the first criterion to fix. In a grid rubric it now says what is missing, which
    Moodle does not print there.
  - At every width a screen reader hears each criterion by its number and its text, a grid rubric's options as a group,
    and the assessment as a region under headings that skip no level.
- **Workshop activity: a page that tells the learner what to do now** (2026100748; tier 3: reads grades and asks
  capabilities; no table, service or permission change). With *Theme's layout for the Workshop activity* on, who sends or
  assesses works, and manages none, sees a new page of the activity:
  - The five phases in one line with their dates, in place of the board of tables. On a phone they fold into the current
    phase and its place among the five.
  - One card with the only thing to do now, its deadline and its button: assess the examples, send the work, assess the
    next one. When there is nothing to do, it says why and what comes next.
  - The works to assess, with the next one marked and what the learner gave the others; beside them, the learner's own
    work and the teacher's instructions.
  - Once the activity is closed, the two grades, the conclusion, how many assessments chose each level of each criterion,
    and what they wrote. A grade the gradebook hides stays hidden, with the
    grades and marks it is made of, and assessors are named only where Moodle names them.
  - Teachers, and anybody who may manage part of the activity, keep Moodle's page.
  - The page of somebody else's work is headed "Submission", where Moodle says "My submission".
- **Workshop activity: the links that switch the phase can be read in dark mode** (2026100748; tier 1: a stylesheet). Moodle
  paints the board of phases in light colours in both modes, and those links took the light ink of a dark page. They take
  the ink of their cell now, whether or not the theme's layout for the activity is on.
- **A flavour's dark compact logo on a dark navbar** (2026100747; tier 2; no table change). A Boost Union flavour with
  a compact logo of its own and its dark mode version now shows that dark version on a dark navbar in light mode too, as
  the site's own logo already did. A flavour without a dark version keeps its logo as it is, and the site's dark logo is
  never drawn over a flavour's.
  - *Navbar style* now says where the dark compact logo is set: Boost Union's *Look* page, or the flavour.
  - Removed: a style rule for the full logo on the login page that never had an effect, because Boost Union already
    swaps that logo in dark mode. Nothing changes on the login page.

- **The page of a selection** (2026100745; tier 3: the enrolment area of the landing page; no table, service or permission
  change). Part 2 of stage T1: a course whose page model is *Selection* has a page of its own, over what the
  mod_noticeboard activity publishes, for a visitor, an account and somebody enrolled.
  - The banner says how the selection stands: suspended or cancelled, on a neutral ground; the result published today,
    unless registration is open; the stage that is open, with its deadline and the days left; the next one; or that all is
    over. The card says what this person can do: register until a date, wait, or read why not.
  - Below them come the notice that stands out, an index, the notices with the opening one first, the schedule, and the
    page's text. What was withdrawn stays with its dates and reason, and a stage whose dates changed says the last ones it had.
  - While a selection is suspended or cancelled nothing on its page registers anybody: no enrolment method is called, not
    even one that enrols whoever opens the page. It knows so by the board that feeds the page, while there is one.
  - Times are the site's, for everybody, with the time zone written.
  - Where no board feeds the page, or the reader may not see it, the page is the course's banner, card and summary, and
    whoever manages the course's activities reads why.
  - The HTML of the course, event and trail pages is the same as before.
- **The back to top button can be read in dark mode** (2026100743; tier 1: a stylesheet). Its arrow was light on a light
  circle. It is dark now, as on the help button beside it. The cause was wider: two of Bootstrap's fills, the secondary and
  the warning one, stay light in dark mode, and the text on them did not always stay dark. So these change too:
  - The two round icons of Boost Union's course header, and the button of the Moodle app's subscription notices, which could
    not be seen at all.
  - The values chosen in a filter, as on a course's participants page.
  - The interactive video darkens that fill itself, so nothing changes inside it. Light mode does not change either.
- **Unanswered options in dark mode, and an activity's dates on a phone or a tablet** (2026100739; tier 1: stylesheets).
  - In dark mode, the options of a question nobody has answered yet are empty circles. They were all filled, as if every
    one had been chosen. A chosen option, a ticked checkbox and one in its mixed state look as before.
  - The dates at the top of any activity wrap where they do not fit. A long one made the whole page scroll sideways on a
    phone, and two side by side did on a tablet. The Workshop no longer needs its own layout switched on for this.
- **Calendar: a videoconference that crosses midnight stays on the calendar after midnight** (no version change; tier 3: a
  new read; no table, service or permission change). A BigBlueButton or Jitsi room open from 23:00 to 01:00 left the
  calendar at midnight with people still in it: *Live* did not list it, so it could not show it on air, and *Week* and
  *Month* missed it when they began on that day. A manager's *Live* did not even bring the course when that was its only
  event of the day, and the month block counted the session on its first day alone.
  - The session is now drawn on both days, with its times, and is on air while somebody is in it.
  - Not changed: a room with no closing time, or open for more than 12 hours, is still a point on the day it opens.
- **Workshop activity: the look of the live allocation panel** (2026100734; tier 1: a stylesheet and five icons). Where a
  site has the plugin *Live allocation* (`workshopallocation_live`) and *Theme's layout for the Workshop activity* is on:
  - The panel a participant reads after submitting carries one icon per state and a quieter description. On a computer its
    button stays beside a long text; on a phone it goes under it.
  - The teacher's summary over the plugin's settings lists each situation under a mark of attention.
  - On every page of the activity, the header of a work or of an assessment can be read in dark mode, as it already
    could on the two pages that assess.
- **Workshop activity: the work beside its assessment, and a page that fits the phone** (2026100733; tier 2: a renderer,
  a stylesheet and a setting; no table, service or permission change). New setting *Theme's layout for the Workshop
  activity* (`theme_dimensions/workshopdesign`), **off by default**; off, the activity keeps Moodle's own pages and
  the stylesheet is not compiled.
  - On a screen 992 pixels wide or more, the page that assesses a colleague's work or an example keeps the work in a
    column on the left, which scrolls on its own, and the instructions and the criteria on the right, in the four
    grading strategies. The keyboard reaches the work's column, and a screen reader names it "Work being assessed".
    In focus mode this page uses the content's full width.
  - A grid rubric is drawn as one card per criterion on that page, and the levels of a list rubric are evenly spaced.
  - On a phone, the activity page no longer scrolls sideways, and the phase board takes less than half the height: a
    phase with nothing to do shows its name alone.
- **A fourth page model, Selection, and the pieces a selection's page will share** (2026100732; tier 3: an upgrade step;
  no table change). Part 1 of stage T1: there is no new page to look at yet.
  - The *Enrolment page model* field gains the line *Selection*, for a public contest, a prize or an internal selection
    run with the mod_noticeboard activity. A new site has it; the upgrade adds it to a field with exactly three lines. A
    site with a fourth line of its own keeps it, and the README says how to have selections there. The line is offered
    only where the activity is installed and enabled.
  - Until its own page exists, a selection is drawn as a course's page and named as a course on the cards, in the
    calendar, in the drawer and in block_compass.
  - On a selection the course form hides the landing page fields its page will not use, refuses nothing over them, and
    keeps what they hold. The theme reads them as empty. The two workload fields stay on the form, because Moodle cannot
    hide a number there without breaking the save.
  - The enrolment area of the page's card and the phone's bar are partials of their own (`landing_enrol`,
    `landing_methods`, `landing_visitorways`, `landing_bar`). The HTML of the course, event and trail pages is the same
    as before: a test compares it with copies made before the change.
- **Dark mode with Boost Union: one place for the dark logos, its dark colours respected, Light and Dark tabs**
  (2026100731; tier 3; no table change). The theme's *Logo for dark
  surfaces* and *Compact logo for dark surfaces* leave the *Identity* tab. Boost Union's "Logo (Dark mode)" and "Compact
  logo (Dark mode)", on its *Look* page, now do both jobs: they are what dark mode shows, and the compact one is also drawn
  on a dark navbar in light mode.
  - **A dark mode colour for the navbar's edge and for the context bar.** On the *Identity* tab, *Navbar edge colour* and
    *Context bar colour* now have the tabs "Light mode" and "Dark mode", as Boost Union's own colours do. The dark one is
    optional and empty by default, and nothing changes until it is set. A colour that would not read on the dark page is
    moved until it does. *Dark palette* and *Control colour in dark mode* stand under a new *Dark mode* heading, which
    says what is set on Boost Union's *Look* page.
  - **A dark mode colour set in Boost Union now wins under the *Adaptive* dark palette.** A dark mode colour set on
    Boost Union's *Look* page or in a flavour (brand, link, button, success, info, warning, danger or an activity icon's)
    replaces the colour the theme derives for that role. It is lightened, keeping its hue, only where it would not
    read; a role left empty is derived as before, and a site without dark mode colours sees no change. A link or a
    primary button with a light colour of its own does not follow the dark brand colour, as in Boost Union.
  - *Control colour in dark mode*, left empty, now falls back to Boost Union's dark mode brand colour under either dark
    palette, and to the brand colour without one.
  - The upgrade moves the files: a logo uploaded to the theme becomes Boost Union's where Boost Union had none, and the
    navbar looks as before. Where Boost Union already had a dark mode logo, that one stays and the theme's file is
    deleted: on such a site a dark navbar in light mode changes to Boost Union's file. Download the theme's
    file before the upgrade if you want to keep it.
  - As before, a dark logo is used only beside Boost Union's light one, and a flavour's own logo is never replaced.
  - Export and import of settings: a file or an undo snapshot made before this version may still name the two settings. They
    are listed as not being settings of this site and nothing is written for them; the rest of the file applies.
  - `/pluginfile.php/.../theme_dimensions/logodark/...` and `logocompactdark` answer 404. A CDN rule written for them has
    nothing left to match.
- **Audit R16: the learner's redirect, a name in a menu address, and caches that kept old answers** (2026100730; tier 3:
  access to a course, the settings transfer, the calendar's and the showcase's caches, a web service; no table change).
  Security and data:
  - Competency breakdown report: the redirect that takes a learner to their own report ran before Moodle's own check of
    the course, so it answered for a hidden course, a course being deleted, an enrolment suspended, ended or not yet
    started, a switched role, and a session Moodle would first send to a password change, a profile to complete, a
    policy to accept or the maintenance page. The address it answered with told an account that the course exists and
    that it is on its list. It now redirects only a session Moodle's page would let in; everybody else gets Moodle's
    own answer.
  - Mobile drawer and settings import: a course's name that Boost Union puts into the address of a smart menu item can
    no longer break out of the link, or turn it into a script, in the theme's drawer or in the list a visitor and the
    guest keep. The settings import refuses an item whose address carries the name of the course or of the person, or
    the username, before its "?" or "#"; after them it is accepted as before. A menu that already has such an address
    is exported, but is not imported until the address is changed; restoring an earlier state of the settings puts
    such a menu back as the site had it. In the profile layer, an item of the user menu whose address a course's name
    turned into a script is not listed. Boost Union's own menus in the navbar and the user menu print the address as
    before: that is Boost Union's to change.
  - Showcase and calendar: a set of categories or calendars worked out for one person is never used to answer another.
    No page did so; the four functions a page hands such a set to (the showcase's admission, the calendar's range and
    month block, the Guide's live status) now refuse it themselves. The readers beneath them trust their caller.
  - Relevant areas: the list of what is on offer was rebuilt by every request during the last second of an enrolment
    window, and by every request for good where a guest access method carried a past end date (from a course upload or
    a restored backup). It is now built once and served.
  - Public calendar: the shared cache no longer grows with every renewal of its answers (each hour for the courses,
    each day for the events, and at each change). On a site that keeps Moodle's cache in files, the old answers stayed
    on the disk until a cache purge. A new answer now takes the place of the old one, and a changed event no longer
    makes the courses be read again. The list behind "relevant areas" had the same leftover, after a quiet night or a
    change made while the list was being built, and now keeps one copy, written over each time.
  - Flavour sheets built ahead of the visitor: a server that only copied a sheet from the shared cache while the
    theme's caches were being reset could delete the temporary sheet another server had just compiled, so visitors of
    that flavour waited for a new compile. It now removes only its own copy.
  - Category showcase and class report: the account's search services refuse a term longer than 1000 bytes, as the
    public one does. A search never used more than its first 100 characters.
  - Restoring an earlier state of the settings kept before 2026100717: a flavour without a title is listed among the
    rows that cannot be told and are kept, instead of being left out of the preview. Two checks now hold by themselves
    what their callers already did: the landing page's video address refuses a blank or a line break at either end, and
    the drawer's "Continue where you left off" card passes over an activity of another course under "Log in as" started
    inside a course.
- **Audit R16, what people see:**
  - Course index with "relevant areas" on: an account for whom no area had anything lost the search line with the
    areas, though a search would still find courses. The line stays, and a term that finds nothing says so. On a
    category page drawn as a plain list, under a search or a filter, the list of categories beside the courses now
    offers an area that holds a match, as the page organised by area already did.
  - Category page, filter line: after an answer, the search's suggestions showed the previous answer's counts and the
    line was measured with the previous numbers; both now read the answer just drawn, and the line is measured again
    when the Filters button appears or goes. When an area that held the focus goes, the focus no longer lands on an
    area hidden behind the closed "more areas" line.
  - Lists, bars and calendar: a press whose release the browser never reports is given up after two seconds, once;
    every answer after it used to wait two seconds more, and an empty search left by that press stayed open until the
    next press. On the learning plans and evidence of prior learning pages, such a search no longer folds in a list
    Moodle has just replaced.
  - Calendar: a live status that waited for a press to end is dropped when a newer one has arrived or, for a fresh
    answer, when the reader has changed the category meanwhile; the notice that the status is out of date is kept. A
    room whose details cannot be read waits for the press in course before its placeholder goes, and so does the
    Trails view's next month when it cannot be loaded or is no longer wanted, so the bars no longer shift under the
    pointer. With reduced motion asked for, the calendar dims in one step while it waits, after the same short delay.
  - Profile layer: a colour scheme chosen in an accessibility plugin's panel without a page load turns Light, Dark and
    System off as well, at once in an open layer and at the next opening of a closed one. On a phone, the search and
    the notifications no longer leave an empty item in the layer's list while the navbar has room for them, and an open
    notifications panel no longer stays on the screen when its button leaves the navbar.
  - Evidence of prior learning page: in a filter with more than eight options, a press on an option lost the keyboard
    focus and raised a script error. The focus stays on the option, or goes to the filter's search field.
  - Learning plans page, horizontal cards: for whoever manages a plan, the favourite star and the row's menu were drawn
    one over the other. The star sits beside the menu and the plan's name ends before it.
  - Dark mode: inline code in a coloured table row was dark pink on the row's dark ground; with a dark brand colour
    under Moodle's default palette, the edit mode switch that is on could not be told from the page; a table's coloured
    rows had a light pastel border; a disabled slider lost its grey thumb; and a switch that is on showed no change when
    pointed at with a black or very bright brand. All five are repaired, under both palettes where both had the defect.
  - Category page: under a light colour scheme of an accessibility plugin, a link in the category's description was
    dark blue on the dark header. It keeps the header's white.
  - Class report of an activity: while a choice of columns was being saved, or had failed to save, the download gave
    the columns stored before, not the ones on the page. The download waits until the choice is saved, as it already
    did for the filters.
  - CI: `tool_courserating` is installed from its release tag, as `mod_jitsi` is; Boost Union follows its branch on
    purpose, and the workflow says why.
- **Boost Union v5.3-r6: its dark mode logos and colours beside the theme's** (2026100729; tier 3; no table change).
  **Requires Boost Union 2026100517 (v5.3-r6)**: update Boost Union with the theme, in one upgrade.
  - The side menu's header shows Boost Union's new "Compact logo (Dark mode)" in dark mode, as its navbar does.
  - Where a site sets both Boost Union's dark mode compact logo and the theme's "Compact logo for dark surfaces", dark
    mode shows Boost Union's file (the theme's was painted over it), and the theme's file is used on a dark navbar in
    light mode, which Boost Union's does not cover. A site with only one of the two sees no change. The two settings'
    descriptions say so.
  - Export and import of settings: a flavour's dark mode logo, dark mode compact logo and its fourteen dark mode
    colours now travel with it; they were left out of an export and of an undo snapshot. The image report holds Boost
    Union's four dark mode logos (the site's two and a flavour's two) to the logo's limits and links each file.
  - An undo snapshot kept before this update still restores: a flavour it holds unchanged is recognised as such
    although the snapshot knows nothing of the new dark mode fields and logos, which a restore leaves as they are: a
    dark mode logo uploaded to that flavour since no longer makes it read as changed.
  - Not changed: with the *Adaptive* dark palette, the dark colours the theme derives (links, the primary button, the
    focus ring, activity icons) still win over the dark mode colours set in Boost Union; with *Moodle default* Boost
    Union's apply as it documents.

- **An account settles its state before a course's landing page** (2026100728; tier 3; no table change). An account with a forced
  password change, a site policy to accept or a required profile field to fill in read the landing page of a course, and the
  page's pictures, before doing so. It is now sent to do it first, as inside a course, and with `tool_mfa` the page no
  longer opens before the second factor for an account with a forced password change. Whoever changes the password or accepts the
  policy comes back to the page; Moodle's profile form ends in the preferences. Visitors and the guest account see no difference.
- **Category page under a colour scheme** (tier 1; styles only: purge the caches). With a light scheme of
  `local_accessibility`, such as "Cream", the name of an area was dark blue on its poster's own dark blue, and could not be
  read. The same happened to the main button and to the order in force in an area's panel. The three now keep the ink of
  the ground they stand on, as the links of the page's header already did.
- **The class report draws the family's filter bar** (2026100727; tier 2; no table change), a generated copy of the kit the
  Dimensions plugins share, so nothing else has to be installed. What a reader sees change: the search closes when the
  reader leaves it, with its text kept on a chip that reads "Search: ..." (it read "Name: ..."); the filters' panel is wider
  on a desktop; and the icons are the site's Font Awesome ones. The 24 strings only the old bar read
  (`competency_classreport_filters`, `competency_classreport_clearall` and the like) are gone, their words now under `kit_`:
  a site that customised one does it again there. The calendar and the category page keep their own bars for now.
- **A place for one row of another plugin in the profile layer** (2026100726; tier 2; no table change). A plugin can answer the new hook
  `\theme_dimensions\hook\display_row` with one row for the layer's "Display" group: a link to something it opens over the
  page, with a label and what is in force ("3 on"). The row stands under the colour mode, before the look and the language,
  and the same link of Moodle's user menu leaves "My area", so it is listed once. Without such a plugin nothing changes.
- **Competency pages: a learner's own breakdown report, and the plan card's access pill** (2026100724; no table
  change):
  - Competency breakdown report: a learner who opened the report without naming anybody, or with another learner's
    id (a link a teacher shared), got the first learner's name in the heading and Moodle's permission error. They now
    open their own report. Staff keep the page as it was, and so does anybody who may read the learner named when the
    course rates that learner. There is no setting.
  - Learning plans page, vertical cards: for whoever manages a plan, the row's menu covered the end of the card's
    "View plan" pill. The pill now sits beside the menu.
- **Larger text on a phone, and the theme under a colour scheme** (2026100723; tier 2; no table change):
  - On a phone, with the text at 150 % or more (or at any size on a 320 px screen), the user button left the screen, and
    with it the only way to the profile layer. The search, then the notifications, then the site's name now leave the
    navbar until the button fits, and the first two become entries of the profile layer. They come back when there is room.
  - Profile layer: a link into the same page, as an accessibility plugin adds to the user menu, closes the layer, which
    used to stay open and keep the keyboard's focus behind what the link opened.
  - Profile layer: while an accessibility plugin's colour scheme is on, Light, Dark and System are off and a line says why;
    "Light" was shown as chosen on a black page.
  - Category page: under a light colour scheme the links above the title were dark blue on the dark header.
- **Competency pages: the focus after a plan's action, and the activity filter on a phone** (2026100722; no table
  change):
  - Learning plans page: after an action from a plan's menu (complete, reopen, request or stop a review, approve, unlink,
    delete), the keyboard focus was lost to the top of the page. It now returns to that plan's menu, or, when the plan left
    the list shown, to the menu of the plan that took its place.
  - Competency breakdown report: on a phone the activity filter ran past its box and lost its end border. Its placeholder
    is now "Filter by activity"; a screen reader still hears Moodle's full sentence as the field's name.
- **A press while an answer lands, Enter in the search, and an error on every change of scope** (2026100721; tier 2; no table
  change):
  - On the category showcase, the learning plans page and the evidence of prior learning page, an answer that arrived between
    the press and the release of a chip drew the row anew, and the click that would have released its filter was lost. A chip
    keeps its place in the page for as long as its filter is in force.
  - The same answer replaced the cards of the showcase and of an open area, the plans, the records and the class report's rows
    under the pointer. The list now waits until the click is through, two seconds at most; the newest answer still wins, and
    the keyboard waits for nothing.
  - Class report: "Clear all" reads the list without the search even when the filters could not be written, and a text typed
    just before it is no longer sent after it.
  - Choosing a status on the showcase's filter line raised an error in the browser where the category has "More statuses":
    React does not accept radio buttons that share a name with some it did not draw. What the form posts is unchanged.
  - Enter in the showcase's search with no suggestion highlighted raised an error in Moodle's own script, which drives every
    combobox of a page. The field drives its own suggestions, and the key does nothing there.
  - Class report: the message that a read or a choice failed waits for the click too, and the rows' links stay in place while
    the page draws itself again. A failed column choice is sent again with the next filter as well, as it was with a sort.
  - Class report: a second press on a heading reverses the sort even before the first is answered; the filter panel's counts
    are read again when a sort or a page replaces the read that was bringing them; the download waits while a filter on show
    is not saved, and the message says that a choice was not saved; a second failure in a row is announced; and the focus
    stays in the report when a chip, "Clear all" or "Retry" goes.
  - Calendar: a new month, view or filter, the Guide's live status and the text of an open item's card wait for the click.
    A link in that text no longer loses the press or the focus when the page draws itself again.
  - Learning plans and evidence pages: the focus of a chip that goes moves to the next one, and stays in the bar where
    there is no Filters button.
  - A favourite star pressed while a list or an open area is loading keeps its new state, on the showcase and on the
    learning plans page, where the keyboard's focus stays on it too. A star the server refuses goes back, and one it never
    answers for takes a press again after ten seconds.
  - Category page: when an answer takes away the area, the summary or the link that held the keyboard's focus, the focus goes
    to the same area's new link or to something shown, instead of the top of the page.
  - The filter line shows once it is folded, not one frame before: on a narrow page it could flash at full width.
  - With "only relevant areas" on, a search on a category page that offers no area lists the areas where it found a course,
    instead of an empty page, and an area shown for a search alone goes away when the search is cleared or changed.
- **The first click after a search is no longer lost** (2026100720; tier 2; no table change). On the category showcase,
  pressing a control of the filter line with the search open and empty (the star, Filters, the dates, Organise, View), or
  a card with a text typed on a line too narrow to hold the open field, folded the search at once. The controls slid away,
  or the text's chip pushed the cards down, before the button was released, and the click reached nothing. The search now
  folds as the click arrives, for a mouse and for a finger; leaving it with Tab still folds it at once. The class report,
  the learning plans page and the evidence of prior learning page had the same fault with their search open and empty, a
  chip pressed to release its filter included, and follow the same rule.
- **Family audit: fewer reads, two confined answers, and filters that keep the newest choice** (2026100719; tier 3; no
  table change; two cache definitions gain a time to live):
  - Security: the class figures on a course's competencies page went to a teacher whose enrolment had lapsed, where the
    course lets guests in without a password. They are for staff who may still enter the course.
  - Security: a "log in as" session started inside a course was offered, in the mobile drawer, the other course the person
    entered last. It is offered that course or none.
  - The category showcase's first page no longer reads and checks every course of the site for a total nothing shows.
  - Related courses, trails and programs work out the reader's view of the categories once per answer.
  - The list behind "only relevant areas" is built by one request at a time after a change, and at most 50 unlisted
    courses are asked about per request, each area in turn.
  - With "only relevant areas" on, a search said that no course of any area matched when the course it counted was in an
    area not offered. Every area holding a match is now offered; a search typed on the page lists the ones it has no
    poster for as links.
  - Class report: a second filter chosen while the first loads is kept, writes go in order, and a failure after an empty
    result shows its retry. A failed choice stays on the bar until it is saved: a sort, a page or the retry sends it again
    first. A failed column choice holds back no filter.
  - Evidence page: after a failed read the records of the previous filters are gone, "Show older records" waits, and "Try
    again" repeats the read. While the number of records is not known, none is shown or announced.
  - Calendar: the grid is dimmed while a new month, view or filter is on its way.
  - A course edited no longer empties the events half of the public calendar's cache.
  - Where cron runs in a new container each time, the stylesheet task no longer rewrites the fallback sheets nor clears the
    theme's cached configuration on every run.
- **The empty `locallib.php` is gone** (no version change). It held no code and was loaded by every page. Boost Union
  5.3 moved its own functions into classes, and its child theme template dropped the file too. A function of this theme
  goes in a class under `classes/`.
- **The settings transfer checks a smart menu item's address more strictly** (2026100718; tier 3: the settings transfer;
  no table change):
  - Security: the import took some addresses outside its allowlist of schemes (`http`, `https`, `mailto`, `tel`). They are
    refused. A relative address with a colon before any `?` or `#` must now start with a slash; other relative addresses
    and placeholders are imported as before.
  - An address Boost Union's navigation cannot build, which would have ended every page drawing the menu, is refused.
  - The landing page's video address is `http`, `https` or an address of this site.
- **Audit R15: a restore knows its rows, and three small hardenings** (2026100717; no table change):
  - Restoring a previous state told its flavours, smart menus and category branding by their names, and offered, ticked,
    to delete what the state seemed to lack. A flavour given a title since, a menu given a location, or a record refused
    while a new row had taken its former name, lost its row that way. A state now carries the id of each row it holds:
    a record is put back over that row, whatever it is called now, and such a row is never offered for deletion.
  - Two flavours of one title, or two menus of one title and location, were kept as one record: renaming the second and
    restoring deleted it. Every row is kept, and each gets its own content back.
  - A row deleted and created again has another id, and a state kept before this version has none: there a name is all
    that tells a row. While such a record can be neither written nor found as it was, no row of its table is deleted.
  - The navbar tint copied for the adaptive palette is read as a colour only: a number with two decimal points, a wrong
    number of channels and Sass's own words are left out. No form offers them; `config.php` could hold them.
  - `plaintext::from_escaped()` no longer lets a tag typed as entities open one.
  - A sentence left blank in a language pack no longer blanks its button's tooltip.
- **Tables and native controls on a dark page** (2026100715; no table change):
  - Adaptive palette: a table's lines read 2:1 instead of 1.3:1, and a report's header stands apart from its rows, as they
    do under Moodle's own dark palette. Text keeps the adaptive palette's higher contrast.
  - Both dark palettes: a ticked box, a chosen option, a switch that is on, a progress bar and a range slider were filled
    with the raw brand colour, which a dark brand sinks into the page (1.4:1 for a dark green). The fill is lifted until it
    reads 3:1, with a mark that reads on it. A focused button's ring no longer turns black.
  - New setting *Control colour in dark mode* (`theme_dimensions/darkcontrolcolor`, *Identity* tab, empty by default): the
    colour of those controls, for a brand whose derived tone is too pale. It is lightened when the page needs it, and a
    Boost Union flavour with its own brand colour keeps deriving from that one.
  - Both dark palettes: a table's coloured rows (`table-success` and the like) had black text on the dark page.
- **Audit R14: a stored script, a restore that deleted, and the adaptive palette's contrast** (2026100714; tier 3: the
  settings transfer; no table change). Security and data:
  - The course form's "Competencies for related courses" printed a competency's name and idnumber as HTML, so a script
    in an idnumber ran for whoever edited a course linked to it. The options are escaped.
  - Restoring a previous state offered, ticked, to delete a menu, flavour or branding whose own record the import rules
    refuse (its location's provider was uninstalled, for example), and applying deleted it with its items. Every record of
    the state now holds its row, a refused one the site already has as it was reads "unchanged", and while a record's
    row cannot be told (its category was renamed, or the record is refused and no row has its name) nothing of that table
    is offered for deletion.
  - A smart menu item imported with no title, address or recipient ended every page that drew the menu in a `TypeError`.
    The import requires what Boost Union's item form requires.
  - A menu of the former Boost Union model with a malformed type or location was silently repaired, past the type, size
    and vocabulary checks. It is refused.
  - A contact's role in the course dialogue showed `&amp;` for `&`. `plaintext::from_escaped()` is the one way to read a
    name core already escaped, and `plaintext_usage_test` holds it.
- **Adaptive dark palette (audit R14):** inks, links, greys and focus rings were measured on the darkest surface and
  fell under WCAG AA on the page and on cards; they are measured on the lightest. The strong border is an ink (3:1). A
  button's fill is lifted until its label reads 4.5:1, and the primary one follows Boost Union's button colour. The navbar keeps
  Boost Union's tint. Core's own `--mds-*` steps are not moved, so its design system's primary border stays core's.
- **Navbar edge (audit R14):** the derived band is measured on Boost Union's dark navbar when an administrator chose it,
  turns on a dark page where it would not read, and never colours the heroes' marks navy on navy
  (`--dimensions-hero-band`). The two colour settings refuse a colour that is not hexadecimal, which they used to store and
  ignore. A quoted edge name in a flavour's SCSS keeps its band.
- **Also (audit R14):** the tooltip of a plan's or an evidence's menu is no longer empty after core re-renders the list, and
  a flavour's page background in its raw SCSS wins over Boost Union's image.

- **Boost Union's page background image is printed once, and the two SCSS inheritance settings are gone** (2026100713;
  tier 3: an upgrade step; no template or table change). With Dimensions as the site theme Boost Union's own extra SCSS
  prints the image (its child-theme check reads `$PAGE`, which `styles.php` sets to the site theme), and the theme
  printed it a second time; with Boost Union as the site theme and Dimensions as a course or category theme under
  "Duplicate", nobody printed it and the image was lost. The theme now prints it only when
  `theme_boost_union_is_active_childtheme()` says Boost Union does not; `pagebackground_test` compiles both cases. The
  message of the 2026100607 commit, which said "Duplicate" left the image to Boost Union, held only for a Boost Union site.
  "Pre SCSS inheritance" and "Extra SCSS inheritance" (General settings, "Inheritance") are removed with their heading
  and eight strings: "Duplicate" called Boost Union's callbacks a second time with Boost Union's config, in case Boost
  Union read the config core hands it, and Boost Union 5.3 reads none (measured byte for byte, with and without a
  flavour), so it only repeated code. The upgrade removes both stored values, and the cache purge rebuilds a sheet that
  carried the copy. `scss_inheritance_test` reddens on a Boost Union update that starts reading the theme it is handed;
  an older settings export still carrying the keys lists them as not settings of this site and never applies them.

- **The settings transfer refuses a smart menu item icon that Boost Union's icon picker does not offer** (tier 2:
  the import's validation). Boost Union reads every stored item icon back into the site's icon map as a class list,
  so an icon from a file such as `theme_boost_union:fa-star position-fixed` put its classes on every icon of the site.
  An item's icon is now empty, Boost Union's `0` for a cleared one, or a key of
  `\theme_boost_union\util\icons::build_fa_icon_map()`; anything else makes the menu invalid, and nothing is written.
  Also renamed the last calls to Boost Union's deprecated `theme_boost_union\snippets` class (in the tests, where it
  was the one PHPUnit notice of the suite) and the old function names in two docblocks and the transfer's design notes.

- **Boost Union 2026100515 is required: the theme follows its move from `locallib.php` into classes** (2026100712;
  tier 3: a dependency and the settings transfer's smart menu records). Boost Union's `MOODLE_503_STABLE` moved every
  function of `locallib.php` and `flavours/flavourslib.php` into `theme_boost_union\util\*` and
  `theme_boost_union\flavours\flavours` (its issue 1231), moved its smart menu classes into
  `theme_boost_union\smartmenu\`, and turned the smart menu locations and presentations into providers with a new
  data model. The theme now calls `util\courserelatedhints`, `util\courseheader`, `flavours\flavours`,
  `snippets\snippets` and `smartmenu\smartmenu` directly; on the old names, every page that drew the dark logo raised
  a deprecation `debugging()` (which failed all 240 Behat scenarios on GitHub) and the course notice, the cover's
  fallback image and the menu transfer died on functions that are gone. The course notice's copy of Boost Union's
  hints is unchanged: upstream only moved the function. The settings transfer reads a menu's `location` and
  `presentation` as the provider keys this site offers and refuses others; a file exported before this change is read
  the way Boost Union's own upgrade converts the stored menus (location ids 1-4, `type` 1 as the card presentation),
  and the providers' own settings of a menu or item do not travel. The flavour sheet builder drops its static guard:
  Boost Union now keys its flavour record cache by flavour id (its issue 1534), so the static can no longer hold the
  wrong flavour. `upstream_test`'s muprog-less check no longer reads muprog's entries where muprog is absent, which
  had failed on GitHub since 2026-12-09.

- **The filter preview's ring reads on the page again** (2026100710; tier 1: one stylesheet line and a test reading
  files). While a reader points at a filter, the cards it would keep wear a 2px ring in the showcase's accent. Since
  2026100709 that accent followed the navbar's band, which is measured against the navbar and turns light over a dark
  brand, so with Moodle's default blue the ring read 1.5:1 on the page. The accent is the design system's highlight
  again, #4456ff, 5.2:1 on a card and 5.0:1 on the page; the dark mode keeps its own ring. A flavour's
  `--dimensions-navbar-band` no longer recolours the ring; the category hero's and the landing page's marks still
  follow the band. `category_scss_test` measures the ring on both grounds.
- **The settings' descriptions and help texts follow one shape** (tier 1: lang strings and one line of `settings.php`;
  no version change, so a site needs its caches purged to see them). Sixty-two descriptions and help texts of the admin
  area, in English and Brazilian Portuguese, now say what the setting is, list its options with the label in bold as
  the form shows it, say when to pick each, give an example, and end with what makes the setting inert. Everything is
  Markdown; a Bootstrap alert, written as `<div class="alert ..." markdown="span">`, marks what needs to stand out,
  and code is `<code>`, because moodle-cs warns on a backtick in a string.
  Stale labels are corrected ("By area", "Go to ...", "Leave it to Boost Union"). The two SCSS inheritance settings
  now say that this theme's own SCSS and the flavours work the same with either option, that "Inherit" is the choice
  in normal use, and that "Duplicate" only repeats Boost Union's code; their alert starts a block of its own. The
  navbar style and auto-hide descriptions name the navbar edge setting.

- **The navbar's lower edge is a setting, and its colour follows the brand** (2026100709; tier 1: settings, lang
  strings, stylesheets; no template, JavaScript or database change). Two settings on the Identity tab: *Navbar edge*
  (`theme_dimensions/navbaredge`: a 1px line, the 3px band, the default, a 5px band, a soft, medium or strong shadow,
  or none) and *Navbar edge colour* (`theme_dimensions/navbaredgecolor`, hexadecimal, empty by default). Empty, the
  band is no longer the design system's highlight blue: it is the step of the brand colour nearest to it that stands
  out from the navbar at 3:1 (WCAG 1.4.11), measured on the brand colour, or on Boost Union's light or dark navbar when
  the navbar is handed back to it; a shadow is the design system's elevation step tinted with the brand colour, black
  in the dark mode. Under a shadow or no edge the band is still drawn on activity pages and the course page, 3px high,
  as the reading progress. The reading bar's track, its context layer and auto-hide follow the band's height. A
  flavour's `--dimensions-navbar-band` (and the new `--dimensions-navbar-shadow`) in `look_rawscss` still win.

- **Names are plain text with "Remove HTML tags from all activity names" off** (2026100708; tier 3: web service answers; no template,
  string or database change). On a site that has switched off `formatstringstriptags`, `format_string()` returns HTML
  even with escaping off, so "R&D" was drawn as "R&amp;D", a tag in a name showed as written, and an activity name
  holding a tag failed the whole answer of the navigation drawer's summary. Every name the theme formats for a double
  stash, a client's text or a web service (category, course, activity, event, program, field, role, flavour, plan
  and competency names, and the site's name in the page title and the share tags) goes through the new
  `local\plaintext` helper, held by a test that scans the theme. The Guide's contact roles and the class report's
  titles, filters and scale items, which arrive in core's escaped spelling, lose their tags before they are decoded.
  Nothing changes with the setting on.

- **Sentences built from a name are escaped once** (2026100707; tier 2: templates, renderers, two modules rebuilt). No
  template hands a value to core's string helper any more (fleet Design System D200, security shape K41): that helper
  escapes the value but prints the sentence around it as it is, so a translated or customised string holding a quote,
  an ampersand or a tag broke an attribute or reached the page as markup. The 34 sentences (the category panel's names
  and states, the directory card's film controls, the landing page's notes and trail numbers, the settings transfer
  pages, the competency evidence records, and the four tool_lp copies: the plans' and the evidence's menu labels and the
  statistics) are built from the plain value by the exporter, the panel's module or the new `theme_dimensions/labels`
  module (which fills them in after core renders a tool_lp copy again on the client), and printed with a double stash.
  Nothing changes on the page. `string_helper_arguments_test` refuses a variable in any helper argument, and
  `string_helper_sinks_test` checks the panel, a plan's label, a template's statistics and a preview row under a
  customised string.

- **The tertiary selector names the page's group** (2026100706; tier 2: a template copy, a stylesheet). Above the page
  in force the field now shows the group the page belongs to in the menu ("Enrolments" above "Enrolment methods",
  "Groups" above "Groupings") instead of the secondary navigation's item ("Participants"), which stays for a menu
  without groups and for a page outside them. The theme copies core's `core/select_menu`, with its snapshot, to write
  every group's name into the toggle, hidden from assistive technology and marked on the selected option's group;
  `scss/tertiarynav.scss` shows that one name, and every other select menu keeps them hidden.

- **The adaptive dark palette** (2026100705; tier 2: stylesheets and one setting). Safari 27.3's Adaptive Dark Mode
  was measured on calibration pages (`docs/adaptive-dark/STUDY.md`), and its derivation is reproduced in Sass
  (`scss/adaptivedark.scss`): Apple's public lightness inversion, a ground darkened and a little more saturated, an ink
  darkened in its mid-tones and lifted until it reads 4.5:1 (3:1 for a line) on its ground, within about 0.5 OKLab units
  (x100) of what Safari painted. The new setting "Dark palette" (Identity tab) chooses core's palette, the default, or
  the adaptive one, which every browser then gets, checked against Safari's own rendering of the dashboard: hues kept
  on links, headings, tinted notices and status pills, a white block darker than the page and a shadowed course card
  lighter, light buttons and progress bars with a dark label, the brand navbar kept. A person who chose the light mode now
  keeps it under a browser that would darken a light page itself (`color-scheme: light only`).
  The family gains a 34th shared token, `--dimensions-favourite`, the pressed favourite star (`#e8590c`, Bootstrap's
  orange in core's dark palette, its own hue in the adaptive one), so a plugin no longer declares a dark-only star colour.

- **Audit R13: the landing page's tick and the showcase panel's arrow on right-to-left pages** (2026100704; tier 1:
  two stylesheets). The MDL Shield read of #278 named the tick; a scan for the same shape found the arrow. Both are
  drawn as two borders and a rotation, which core_rtlcss turned as it had the tertiary chevron: the tick's strokes were
  mirrored and the arrow over the open poster pointed sideways. Their borders are now kept (`rtl:ignore`); the arrow's
  offset still flips, as the columns of the grid do.

- **Audit R12: a next page that drops the price, and two chevrons on right-to-left pages** (2026100703; tier 2: the
  showcase's client and two stylesheets). Confirmed and fixed:
  - A "Load more" answered without the price order or the price facet the pages above it follow (the last paid course
    gone between two pages) was appended under them, and the state kept the order and the facet until the grid was
    next replaced. Such an answer is now dropped and the first page asked again, whose answer corrects the state and
    the address as any replacement does.
  - R9-B3, refuted in round R9 without compiling the right-to-left sheet: core_rtlcss mirrors a border and leaves a
    rotation as written, so the tertiary selector's chevron pointed left and the calendar guide's folded chevron
    right. The chevron's borders are now kept (`rtl:ignore`), and the folded one turns the other way on a
    right-to-left page, as core's collapsed chevrons do.

- **Audit R11 of the showcase's price orders** (2026100702; tier 3: the organisation a rows web service orders by).
  Confirmed and fixed:
  - M1: a dropped price order fell onto the grouped page from a request nothing but the favourites, a status chip or a
    field filter narrowed, and from a flat listing's own rows request, whose page then received the grouped answer
    with the subcategories' courses missing. A request that names the flat organisation, or that any criterion
    narrows, now falls to the name order.
  - M2: an answer that dropped the price orders left the dropped order on the client: "Sort by" showed nothing
    chosen, the order field and the address kept it, and later requests asked for it again. The client now takes the
    server's fall and corrects the address in place.
  - L1: with no counts kept from before a term, a suggestion offered the options of a price group the answer hid.
  - L2: removing the search, tree, period or price chip remembered the showcase state, which choosing them never does.

- **Audit R10 of the paid showcase and the landing page** (2026100701; tier 3: SQL selection, a web service's reads,
  the landing page's payment reads). Confirmed and fixed:
  - S1: the probe for a paid course outside a narrowed population listed that population in a `NOT IN` and scanned
    the subtree's enrolment instances a second time; it now leaves the classified courses out in PHP and classifies
    its sample of at most 50 by course id (a visitor reached it through the public rows service).
  - S2: the landing page asked core for the payment gateways of an enrol_fee instance whose account core cannot read
    (deleted, restored from another site) or whose cost core cannot type, and answered an error page to anybody; the
    price is now stated with no gateway named.
  - S3: a showcase parameter sent as a list (`?price[]=paid`) was an error page; every showcase read drops it
    (`criteria::param()`), and so do the landing page's guest entry and session key, the hero's fold, focus mode's
    switch and the enrolment page's forward, which the security read of the fix found with the same shape; a test
    lists every `optional_param()` left in the tree, each with why a list there costs no visitor a page.
  - B1: a dropped price order on a category whose default is the grouped page emptied a narrowed listing; such a
    request now falls to the name order.
  - B2 (client): a price filter the server dropped stayed checked and in the address; the price group and the two
    price orders now appear and disappear with the answer, without a reload.
  - B3, B5, L1: a negative default cost is no price; a paid way that opens later counts only while none is open now,
    as the landing page sells; "From" and ties read the amounts in the currency's own digits.
  - B4, B6, B7: the landing page's period follows core's live gateway list; a fee or PayPal method with no price is
    no "Log in to enrol"; the phone bar states no price beside a free way in, states the lowest of every paid way
    drawn, and paid ways are named beside a dated enrolment; a paid choice is no longer told it has no limit of places.
  - B8, L5: long amounts with a period wrap between the figure and the period; prices recede on a dimmed card.
  - B9: an overtaken "Load more" no longer frees the button, Back cancels a pending search, a dropped price order is
    taken off the starting address, and a price filter is never remembered.
  - L2, L3, L6: Stripe custom periods are capped at three years in each unit; the flat orders compute their keys once
    per course; stale docblocks and an unused parameter removed.
  Refuted or left as designed: S4 (the public service changes `$SESSION->forcelang`, so it is not read-only), S5
  (disabled gateways' configuration is already dropped; the settle window cannot be fixed by an earlier clock read;
  `.mdl-ci.yml`'s `ref` is no supply-chain pin), B2 part 1 (the offer over the narrowed population is the recorded
  design: an owner decision), B10 (a visitor and the guest account see a self plus fee course as Paid by the stated
  rule), L4 (cosmetic).

- **The price filter for visitors** (2026100700; tier 3: SQL selection, the visitor's rows web service). A visitor on a
  public category's flat page cut in PHP gets the Filters panel's "Price" group and the two price orders, as an account
  does, offered by the same rule: only while a public course in sight states a price. "Paid" and "Free" are what the
  visitor's own card states: a course open to guests without a password is "Free", one open to self enrolment states
  nothing to a visitor, and a course a site lets its visitors' role view still states its price, as the visitor's card
  does. The counts and orders read the public courses alone. The grouped organisation and the page cut in SQL still
  offer neither. The visitor's prices are read in one statement over the public category's subtree, as an account's.
- **Stripe's terms, security read of P4** (2026100699). A course states a subscription only when EVERY instance tied at
  its lowest cost is Stripe's subscription alone (a tie with PayPal or a one-time gateway reads plain); a subscription
  whose interval is missing or unknown reads "per month", as paygw_stripe charges it (an unknown type and an unreadable
  custom interval stay no terms); the first of two rows for one gateway decides, as core reads it; only Stripe's gateway
  configuration is selected.
- **Stripe's terms on the price** (2026100699; tier 3: a new cache, another plugin's configuration read, both rows web
  services). Where paygw_stripe is installed and enabled, a course whose payment account offers, in its currency,
  nothing but a Stripe subscription states its period after the amount on its card, in the list, in the course dialogue
  and on its landing page ("R$ 49,00 por mês"); beside PayPal or a one-time Stripe gateway the amount stays plain. The
  landing page's price block adds Stripe's own facts: the first period free, taxes included or not (only with Stripe's
  automatic tax on), discount codes accepted, payment by invoice, each named as Stripe's when another gateway is offered
  beside it; the payment button of a subscription-only price reads "Subscribe". The Filters panel's "Price" group adds
  "Subscription" while a course in sight states a subscription price, dropped elsewhere; the price orders still order by
  the amount. Visitors read the same wording and still get no payment button. The theme reads, from core's payment
  accounts, only Stripe's type, period, first-period-free, tax behaviour and discount-code settings, never its keys or
  webhook secrets, through one adapter, and keeps them per payment account in the new application cache `paymentterms`,
  stamped with the account's and its gateways' modification times and rebuilt on any node when they move; nothing is
  read while paygw_stripe is absent or disabled. A setting the theme does not recognise yields the plain amount. Payment
  itself stays core's.
- **A price filter and two price orders on the showcase** (2026100698; tier 3: SQL selection, both rows web services). The
  Filters panel gains a "Price" group with "Free" and "Paid": "Paid" keeps the courses whose card states a price to the
  reader, "Free" those whose card says "Free"; a course with neither (a closed one, one the reader is already in or may
  walk into, an event already held) is in neither. Each option is counted over the courses every other filter leaves,
  as the custom field groups are, and a picked option shows its chip in the filter line. "Sort by" gains "Lowest price"
  (free first, then the prices from the lowest, then the courses with no price) and "Highest price" (the prices from the
  highest, then free, then no price); amounts are compared within one currency only, the currencies by code, ties by
  name. Both are offered only on an account's flat listing whose courses, as the reader may see them, include one whose
  price the reader is shown, and only when the page is sorted with the relationship states (the default); elsewhere
  (the grouped listing, the course index root, a visitor's listing, a site that sells no place) nothing changes, and a
  price filter or order in an address is ignored rather than refused. The price order is remembered with the rest of a
  category's state; the price filter, like the search, is not. Works without JavaScript. No new table; the population
  query reads one more course column, and the model field once only when a course with a price has ended. The facet and
  the orders are offered only where some course's card states a price (an event already held, whose card hides it, offers
  nothing, though it still makes the free cards say "Free"); a price order the page does not offer falls to the
  category's default organisation, not to the name order; the course index root's rows service refuses a price filter
  as it refuses every other narrowing parameter, the visitor's too.
- **Prices on the landing page** (2026100697; tier 3: the payment door, what a visitor is shown). An enrol_fee method's
  card states its price in large figures, then notes from core's facts only (never the instance's own description, which core
  keeps to the enrolment methods page): the
  access period it buys (its enrolment duration), the gateways core's payment dialogue would offer (enabled on the
  instance's payment account and taking its currency, named as the dialogue names them) and, when one of them has a
  surcharge, that a fee may apply at checkout (never a total). Its button reads "Enrol and pay" and still opens core's
  own dialogue. Two to four paid ways in (enrol_fee methods, enrol_paypal ones) are one "Choose how to take part"
  choice, each cell with its amount and each choice with its own button, applications joining the same choice; it
  works without JavaScript, as the applications' choice does. A visitor or the guest account of a public course is told
  the prices an account would be offered (the same window, enabled instance and cost, with no row to ask about),
  under "Log in to enrol", and nothing arms a payment for them. The phone bar keeps the amount beside its button when
  that button leads to a payment ("From" the lowest of several paid choices, none beside a free one). An instance whose
  currency is not a three-letter code states no price, as on the showcase's cards. No new table or query on a course without a paid
  method; a paid one reads core's payment account and gateways once per enrol_fee instance.
- **Prices on the showcase's cards** (2026100696; tier 3: SQL, both rows web services). A course sold through
  enrol_fee or enrol_paypal states its price on its card, in a row of its own above the actions (a right-hand column in
  the list view), formatted by core's payment helper; with several paid methods in one currency the lowest after
  "From"; with several currencies, only those in enrol_fee's default currency when a method has it, else the first
  method's, never converted. The price is stated only while enrolment is the reader's next step: never to somebody
  enrolled, pending, waitlisted, suspended, ended or locked, to staff who may enter, on an event already held, for a
  method the reader already holds a row on, or for a window that ended (one that opens later still states it). A
  course with a free way in (self enrolment and the like, or guest access without a password) says "Free" instead,
  and only when the page's courses, as the reader may see them and before their own filters, include a priced one:
  a hidden or non-public paid course never makes "Free" appear, and neither does one whose price this reader would not be
  shown (an administrator, anybody who may enter it already): a list with no price in sight draws no "Free". An
  instance without a currency of its own states no price (the plugin's default currency is no longer assumed, as core
  formats the instance's own). Visitors get the same price, read from the instances of the page's own courses alone. The "More information"
  dialogue opens its facts with an "Investment" tile and, where the paid method grants a period, ends them with
  "Access: N days". No new table; the classifier reads one more column of the instances it already read, and a page
  with a free card and no priced one in sight asks one bounded statement more (50 courses, fail-closed).
- **Audit round R9 on the tertiary selector's section name and the Guide's BigBlueButton read** (2026100695; tier 2:
  a head hook on every page, a cache contract, no SQL). The section name above a tertiary navigation selector is
  printed only on a page this theme (or a child of it) draws: core runs the hook of every installed theme, so a site on
  Boost or Boost Union, or a course forcing another theme, got the theme's style element in its head. The hook reads
  the page its renderer draws, not the global one. A character written as a CSS escape no longer swallows the space
  after it ("Reports / Grades" showed as "Reports /Grades"), and an item whose text is not valid UTF-8 names nothing
  instead of raising a deprecation. A BigBlueButton meeting the server refused with an error other than "not found",
  and a room whose instance is gone, are kept as no evidence for the cache's freshness instead of being asked at every
  request; what the backoff, the deadline or an unavailable server left unread, and a failure that is not the server's
  answer (a database error), are not kept, so the next request asks again.
- **Security and robustness rounds R7 and R8 on the learner's program pages and the Guide's live status** (2026100694, 694
  because main holds 693; tier 3: a course-scoped "log in as", a request parameter read in a header hook, SQL, the group rule of a remote read). A
  course-scoped "log in as" no longer gets the theme's program pages, list, course progress or certificate link (core's
  `is_enrolled()` and tool_certificate's own-issue check do not confine it). "My programs" reads its list choice as a
  string only, so `?dimprograms[]=x` no longer breaks the page and its error page; both program pages are drawn only on
  muprog's own script and report layout, never on an error or redirect page. An archived certificate is not linked,
  and after muprog resets an allocation the page's main action is "Continue" again. The step cards show a set's points,
  a completion waiting for muprog's completion delay ("Completes on ...", and the step after it says the date it opens,
  in the Trails too), a set completed by the set above it, and how
  many items are not shown; muprog's tags, details and credits table are drawn below the page when the program has
  them. A step says it waits for an earlier hidden step only while it is locked; "View in calendar" no longer opens
  the wrong month for a completion before the start. Under separate groups a BigBlueButton room shows a learner only
  the meetings its join endpoints let them join (no group 0, participation groups only, "unknown" for a learner in no
  group); a server found unavailable holds every BigBlueButton read for 60 s on every node, counted from when the call
  failed (core's connect wait of up to 30 s no longer spends the hold), and a key it left unanswered is not kept, so
  the first read after it asks a server back up again (it showed "unknown" up to 90 s longer); the live status re-reads
  its oldest facts first; front-page rooms are never Guide rooms; a Meet room's label is cleaned before it is cut. The
  step popover is no longer clipped on a phone, the card's action is no second tab stop, "All my programs" is claimed
  only in the page body, and tool_certificate is pinned for CI. R8: a program completed as a whole (an override
  included) shows its sets completed, as its steps already were; a card on "My programs" says how many items it does
  not show, as the program page does; muprog's blocks below the page read the program's fields and tags once, and
  the page reads no course row for a step waiting for its completion delay; `scripts/upstream-merge.sh --check`
  creates no directory. The certificate is linked only for a live allocation and an issue its view can open (its
  template present, its code not empty). The tool_muprog snapshots follow its upstream 733347c (the capability check of another user's
  page moved before the program lookup, field names formatted): neither reaches the theme's own page.

- **The tertiary navigation selector reads as a field** (2026100693; tier 2: PHP and SCSS, no SQL; 693 because main
  holds 692). Core draws the page selector of a section (for example "Enrolled users" on the participants page) as a
  bold title followed by a 9 px Font Awesome caret, which read as a heading rather than a choice, and as an empty box
  whenever the icon font had not loaded. It is now a field with the control line at radius md: the section's name
  small above the page in force ("Participants" over "Enrolled users"), and a chevron drawn by the stylesheet, so no
  icon font is needed. Hover takes the family's hover ground, the open field the brand's tint with the chevron turned,
  and the keyboard the 3 px ring. The open list is the Design System's menu, its current page in 600 with the nav pill's
  dot instead of core's solid row and tick. The section's name is the secondary navigation's current item, printed in
  the head as the custom property `--dim-tertiary-label` (`local\tertiarylabel`) only on the layouts that draw that
  navigation; a page without it shows the field with the page alone. Five mutation gates, `tertiarylabel_*`.

- **A category's colours are saved as they are picked** (2026100692; tier 1: JavaScript and SCSS, no server change;
  692 because the round R7 branch holds 691). On the category appearance editor, with "Use colours of its own for
  this category" unticked, the two colour fields are disabled and a disabled field is not submitted, yet the colour swatch
  beside each field and the contrast panel's "Apply" buttons still wrote into them: the colour showed, and the save
  stored the default pair. The swatch now follows its field (disabled, and drawn inert, while the field is) and a
  suggestion is never applied to a disabled field. Two mutation gates, `js_swatch_follows_disabled` and
  `js_suggestion_refuses_disabled`.

- **Help texts rewritten in one shape** (tier 1: language strings only, no version change). All 18 help texts of the
  theme, in English and Portuguese (the category appearance editor, the course's related competencies, the settings
  import and the `[relatedcourses]` shortcode), now say in order what the setting is, what each option does, when to
  pick it, an example and the condition that makes it inert, naming other fields by their labels. The "Public
  description" help showed a literal `{$a}` where its 200 character limit belongs; it states the number now.

- **The week points at an hour, and the day's drawer with it** (2026100690; tier 2: JavaScript, SCSS and one string;
  690 because the round R7 branch holds 689). A mouse over the week's hour body no longer tints the whole column: the
  day's column is outlined, the hour's row is banded across the week, the cell under the mouse is lit with its hours
  (and a "+" while "New event" is offered), and the hour's label in the gutter and the day's header are marked. The
  open day's drawer answers the same hour: its row is banded and its label marked, and a free row shows "New event at
  14:00", the mouse's shortcut to the double-click (the head's "+" stays the keyboard's way). Pointing at an hour in
  either lights it in both; a mouse over an item points at its day and no hour, so the row it covers is not left lit.
  A touch points at nothing. The hour rows of the week are drawn for every reader now, not only while "New event" is
  offered; a double-click on one still opens nothing then. New string `calendar_neweventat`. The day's close button is
  bordered as the "+" beside it.

- **Security and robustness round R6 on the calendar's Guide, live status and Trails** (2026100688; tier 3: a web
  service door, the calendar scope, capabilities, SQL, locks). The room popover's service no longer validates the
  activity's context: core's `require_login()` there could enrol an outsider through an auto-enrolment method or admit
  them as a temporary guest, so it now validates the system context, refuses while the Guide is switched off, and
  reads the room's course through the Guide's own scope. The Guide's course list keeps core's course visibility and
  local_unlistedcourses' categories under `calendar_adminseesall`, and a course-scoped "log in as" session sees that
  course alone (no programs or trails). `theme/dimensions:viewguide` is a course-level capability, so a course's
  Permissions page lists it. BigBlueButton is read only when its server is configured, stops at a server that does
  not answer and after a four-second budget, never reads a recordings-only instance, and under separate groups shows
  a learner their own groups' meetings alone. Live facts stay fresh for 90 s (longer than the 60 s poll), keys never
  read go first, locks are taken in one order and released at once on a warm key, and the unscheduled Jitsi rooms are
  read under a lock. Google Meet's log read names the activities' contexts and starts no earlier than the longest
  session. A day holding only category events is no longer an empty Guide; the live line of today no longer reaches
  another day's popover; the live poller follows a change of category and drops an answer sent before the last
  change. The program reader reads a program completed by hand as done, draws a completion dated before the start
  from that completion, and a trail model with mod_subcourse off reports no hidden trails. The no-JavaScript and phone
  views link a program whose steps were cut, a Google Meet without the organiser column no longer breaks the host
  lens, and mod_jitsi is pinned to its release tag in CI.
- **The learner's own program page** (2026100687; tier 3: a new `before_http_headers` callback, SQL through the program
  reader and the certificate read). tool_muprog's `my/program.php`, opened by the learner for their own live allocation,
  is drawn by the theme: muprog keeps every decision of its page (access, the enrolment repair, the notifications, the
  view event) and the theme draws a hero in the page header (the program's category or "Program", the name, the
  number of sets and items, the short custom fields, "3 of 10 items complete" with one segment per item grouped by
  set, and the due or end date with the days left or "Overdue"), a side card rising over it (the status in words:
  "In progress", "Not open yet", "Overdue", "Not completed" or "Completed"; the start, due and end dates; how the
  person was allocated, in muprog's words; the next step; "Continue: <next step>" for a course the person enters now,
  or "Download certificate" once the certificate is issued; "See in calendar", the Trails view of this program), "About
  the program" and "Program content": a set taken in order is the landing page's numbered trail, any other set a grid
  of smaller cards with its rule ("1 of 2 required"), and a completed set is folded. A course card shows the course's
  own progress only where the person can enter the course and has not completed it; a locked item says why ("Released
  after you complete X", "Opens on <date>", "Waiting for release"), with an explaining popover drawn without
  JavaScript; an attendance item says its record. There is no percentage of the program anywhere. The certificate
  block says whether the certificate comes with completion, is being issued, or was issued, linking tool_certificate's
  view of an issue recorded for this allocation and this person only. Another user's page (a manager's view), an
  archived allocation, a draft or archived program, a program over 60 items and any other theme keep muprog's own page.
  New: `local\programs\learnerpage` (the decision), `local\programs\certificate`, `programs::page()` (the reader's
  answer for one allocation; the sets of its `groups` also carry their type, minimum, points and size), the hero's
  registry `output\program_hero`, `output\program_page`, the renderer override `output\tool_muprog\my_renderer`,
  the templates `program_header`, `program_page`, `program_steps` and `program_step`, the sheet `scss/programpage.scss`
  and the strings `programpage_*`.
  **"My programs"** (stage B, same version): tool_muprog's `my/index.php`, opened for the learner's own list, gets the
  theme's header (muprog's breadcrumb and catalogue button kept) and program cards above muprog's report, whose heading
  becomes "All my programs". A filter line of links (no JavaScript) chooses "In progress" (open, overdue and not open
  yet; the default) or "Completed" through the theme's own parameter `dimprograms`, read through an allowlist, and
  "All" leads to the report; the counts are the server's. A card shows the program's image, "Program", its category,
  its name linked to the program page, the status label with its date ("Due", "Was due", "Starts on", "Ends on",
  "Completed on"), "X of Y items complete" and "Continue" (in progress) or "View program"; no percentage and no
  progress bar. At most 12 cards are drawn, with "Showing 12 of N" and a link to the report. A program that ended
  without completion is in the report only. Another user's list (a manager's view), a learner with no card to draw
  and any other theme keep muprog's own page. New: `local\programs\learnerlist` (the decision),
  `programs::mine()` and `programs::CARDS` (every live allocation of the session user in a fixed number of
  statements), `output\myprograms_hero` (the registry, which also takes over muprog's heading once),
  `output\myprograms_page`, the core renderer's `heading()`, the templates `myprograms_header` and
  `myprograms_card`, and the strings `myprograms_*`; the status label's rules in `scss/programpage.scss` are shared by
  both pages.
  **Drift tests against tool_muprog** (tests and snapshots only): `upstream::MUPROG` snapshots the muprog code the
  theme mirrors and names the theme files to re-read, and `muprog_contract_test` asks muprog's own API for what it reads.
- **Two Trails and Month readings brought in line with tool_muprog** (2026100686; tier 3: the program reader and the
  calendar's core events). A step that is no course (an attendance or a credits record) now waits for the item muprog
  makes it wait for, as muprog releases a course step: it reads "Locked" (after the set, or after the previous step)
  while that item's completion is not in effect, instead of "Up next". A program's start is no deadline: muprog makes
  its start, due and end events actionable alike, and a start that has passed no longer reads as overdue in Month, the
  agenda or the upcoming block; a due date or an end that has passed still does.
- **Programs drawn in the Trails view** (2026100685; tier 2: the React client, its strings and the stylesheet; no
  service, SQL or stored state changes). While a program is held, each row says its kind ("Program" or "Trail") as a
  status label, and a program its state in words ("Overdue", "Not open yet", "Completed", "Not completed"). A program's
  sets are heading rows above their first step, in reading order, their rule beside the name, their steps inset one
  level; a step that is no course (an attendance or a credits record) draws its type's icon, no bar and no link, and its
  line says so. A connector joins a step only to the one above it that it waits on (`after`); any other dependency is
  said in words ("after the set Foundations"). A completed program and a completed step draw a diamond named by its day,
  and a program's due date a mark named by its day. A step no longer required, or closed, reads in the locked colours
  and says which in words, in the row, the popover and the legend, never by colour alone. The popover of a program's
  step says its place ("Step 2 of 5 · program"), its set and rule, when a completion counts and the program's due date,
  leads to the program's page ("View program") and to the course only for a course, and names the other rows held that
  draw the same course ("Also in: ..."). The picker is "Trail or program", programs first, two groups, once a program is
  offered; a program is written `program=<id>` and asked for by the service's `program` parameter, never beside a
  trail. On a phone a program's agenda heads its sets and, past 20 steps, shows its progress as one bar instead of a
  segment per step. Strings `calendar_alsoin*`, `calendar_program*`, `calendar_trailcoursestep`,
  `calendar_traillegendlink`, `calendar_traillegendmilestone`, `calendar_trailorprogram*` and `calendar_trails`. A Behat
  smoke test (`theme_dimensions_calendar_programs.feature`) skips where tool_muprog is absent.
- **Programs in the Trails view's answer and no-JavaScript list** (2026100684; tier 3: web service, SQL through the reader,
  settings). `theme_dimensions_get_calendar_trails` answers the viewer's tool_muprog programs beside the trails: every
  row carries `kind` (`trail` or `program`) and a string `key` (`t<course id>`, `p<program id>`), since a trail's and a
  program's numeric ids can be equal; a step has its own `key` (`m<cmid>`, `i<item id>`), `type`, `pending`, `group`,
  `after` (the key of the step drawn above that it waits on, the connector) and `waits`/`waitsname` (a dependency a line
  cannot draw, said in words); a program row has `status`, `due`, `completed`, `stepstruncated` and `groups` (its sets,
  with the rule in words). Two step states are new, `notrequired` (a set above it is complete) and `closed` (the
  allocation has ended). The picker's `options` name every trail and program the rules offer, each with `kind` and
  `key`, trails first. A new `program` parameter keeps one program (a program that is not the viewer's own answers like
  one that does not exist), narrowed before the reader's cap of 20; it is refused together with `trail` before login.
  `page::trails_offered()` is true while trails or programs are there, and the address spells `program=` after the
  month. The site setting **Programs in Trails** (`calendarprograms`, on unless switched off) is the programs' own
  switch, beside the view's. The server's list names a program's kind, its sets' headings and its steps' states, and the
  client keys rows and steps by `key` (the picker still lists trails only; the programs' group comes with the client
  stage). Nothing is stored and no cache is added: one statement per table over every program, as the reader's.
- **The reader of the Trails view's programs** (2026100683; tier 3: SQL over tool_muprog's tables, nothing calls it yet). `local\programs`
  reads the current user's tool_muprog allocations as trail rows: the steps the showcase would list to them, the
  program's and each step's state, why a step is locked, its dates and the dependency a line cannot draw; at most 20
  programs of 60 steps, in statements that do not grow with either. tool_muprog stays optional. No page, web service
  or client shows it yet.
- **An Event type filter, and the events coloured by type** (2026100682; tier 3: the range service, the remembered state
  and the Guide's course statement change). Every event has a type derived from its activity, with nothing new stored:
  **Videoconference** (BigBlueButton, Google Meet, Zoom, Jitsi), **Assessment** (quiz, assignment), **Attendance** and
  **Other with a time**; `local\calendar\kinds` and `js/esm/src/calendar/kinds.ts` hold the one map, and a test pins
  the two equal. The filter line reads Course category, **Event type**, Origin, More filters in Month, Week and Live; the
  filter narrows on the server where Origin does (`theme_dimensions_get_calendar_range` takes `kinds`, refused outside
  the vocabulary), Live's added courses included, cap and "Load all" alike, and lives in the address (`kinds[]`, the
  types on) and in the remembered state (`kindsoff`, a new member of the preference's JSON). The colouring defaults to
  the event type (its stored value `key` keeps its spelling) with **Origin** as a new choice beside Course category; the
  bars, lines, cards, the day's dots and Live's legend follow the type, from fixed tokens taken from the key colours'
  measured defaults (`--dim-cal-kind-*`), so an administrator's key colour recolours origins only. The public calendar
  and the blocks keep the origin colours. The no-JavaScript form has the type checkboxes and the third colouring. Strings
  `calendar_kinds`, `calendar_kinds_all`, `calendar_kindshint`, `calendar_kind_{videoconference,assessment,presence,
  other}` and `calendar_colourbyorigin` are new; `calendar_colourbykey` now reads "Event type".
- **Live scrolls inside its own card, and says what lies outside the hours in view** (2026100682; tier 2). The card
  takes the window's height less the header (never under 20rem) and its rows scroll inside it both ways, so the page
  scrolls only to reach its footer; the hour axis, each section's head and the names column hold still by CSS
  (`position: sticky` in the card's scroller), and the script that moved the held heads on the page's scroll
  (`stick.ts`) is gone. The legend is the card's footer, under what scrolls, always in view. A row with items before or
  after the hours in view says so at its edges ("‹ 2 before", "1 after ›"), each a button named for its row that
  scrolls to the nearest of them; the hints go once the items are in view. A day with nothing to draw is the Design
  System's empty state: "Nothing live on <day>", one line on what Live shows, and with a filter on a "Clear the filters"
  button. The next day with events is not offered: the range service answers the day asked for alone. String
  `calendar_guideempty` is gone; `calendar_guidebefore`, `calendar_guideafter`, `calendar_guidehintback`,
  `calendar_guidehintahead` and `calendar_guideempty{title,text,filtered,clear}` are new.
- **The calendar speaks one language in every view, and its filters stand on one line** (2026100682; tier 2). The view
  switch is the Design System's segmented control, each view with its icon (Month and Week a calendar, Trails a route,
  and the Guide renamed **Live**, a video camera), in the server's no-JavaScript switch too. What core calls an event's
  type is **Origin** ("From the site", "From a course category", "From the course", "From a group", "Personal", "From
  activities"); "Category" is **Course category** in the filter, the grouping and the colouring; a count reads "1 event",
  "N events"; a session in progress is **On air** (the view's name is never the state's), "Should be on air: on schedule
  and nobody in yet", and an occupied room with no schedule **On air without a schedule**; the cap line names the
  filters as their buttons do and says "today" on today; an open room that opened before the hours in view says "Open
  since 10:00" on its mark, and the legend loses its second room entry. Month, Week, Trails and Live share the filter
  line: the day's navigation, then Course category, Origin and More filters; below, from the start, Live's Group by and
  Hours in view, then the filters on as removable chips (the Design System's chip, "Remove filter ...") and **Clear
  all**, drawn beside another filter only. The public calendar takes the same rows. Strings `calendar_eventtypes*`,
  `calendar_keys`, `calendar_clearfilters` and `calendar_guidelegendstuck` are gone; `calendar_origin*`,
  `calendar_filtersome`, `calendar_clearall`, `calendar_removefilter`, `calendar_chip`, `calendar_guideroomsince` and
  `calendar_guideshowingtoday` are new.
- **The Guide groups by Host and by Room, and marks schedule conflicts** (2026100681; tier 3: statements over other
  plugins' tables and new disclosure of people's names across courses). A holder of `theme/dimensions:viewguide` gets
  two more choices in "Group by": **Host**, a row per person hosting a session and a **No host** row, a session of
  several course contacts in each of their rows marked as shared; and **Room**, a row per Zoom account, Google Meet link
  or place, with the sessions that take no room under **No room**, folded at first. In every grouping two sessions that
  overlap by at least a minute on the same room, or on a host their activity named (a Scheduler slot's teacher, a
  Google Meet organiser) or who is their course's only contact, carry a conflict mark; the row says how many, and the
  popover lists the clashing sessions with what they share. The range service answers a new optional `lenses` block for
  a holder's Guide request only (none for anybody else, not even an empty one), filled only for the courses where the
  holder has the capability: the hosts named in the form `moodle/site:viewfullnames` allows there, the rooms keyed by a
  hash so a Zoom account's id never leaves the server, and its label read from mod_zoom's own cache, never from Zoom.
  `group=host` and `group=room` in the address are a holder's; anybody else reads their default. The range service's
  `eventtype` is returned as text, since mod_scheduler writes `SSsup:<slot>`.
- **Folding every section of the Guide no longer empties the day** (2026100680; tier 2: client code only). With the Guide
  grouped by category, folding the last open section replaced the grid with "Nothing scheduled on this day" and took
  the section's fold with it, so the rows came back only with a reload. The empty day is now decided from every
  section's rows, folded or not.
- **The Guide says what is live, from the services' own reports** (2026100679; tier 3: a new web service, a new
  application cache and statements over other plugins' tables). On today the Guide asks the new read-only service
  `theme_dimensions_get_guide_live` every minute while its tab is seen, for at most 50 of the items on screen whose time
  touches now, and draws an item **Live** only when its service reports it: a BigBlueButton meeting running (through
  mod_bigbluebuttonbn's own cache, never a call of the theme's), a Jitsi room with a browser present in the last 90 s,
  a Google Meet session somebody entered in the last 10 minutes (from the standard log store), a quiz with an attempt in
  progress. The clock alone never says live; a Zoom meeting stays "scheduled" with "Zoom does not report whether it
  started". The count (participants, browsers, people who entered, attempts) goes only to a viewer who may see the
  course's participants, and, in separate groups, all groups; a holder of `theme/dimensions:viewguide` in the course is
  also told **Should be live** when a session began at least 10 minutes ago and its service says nothing runs. Occupied
  Jitsi rooms with no opening and no closing appear in an **Off schedule** lane. What the services report is kept in the
  new application cache `livestatus` (facts only, stamped, fresh for a minute, shared by every node); who may see it is
  decided on every request. A course module of a course outside the viewer's Guide, one they cannot see and one that
  does not exist are left out alike.
- **The Guide's held heads no longer jump while the page scrolls** (2026100678; tier 2: JavaScript and CSS that reach no
  SQL). A transform written from a scroll listener lands a frame after the browser has scrolled the page, so the axis
  rode up with the rows and snapped back on every frame of a scroll (measured on the 1,000-course bench: 698 px out of
  place in the first frame after a wheel turn). Where the browser has scroll-driven animations the stylesheet now moves
  the axis, its arrows and the category heads on the page's own scroll timeline (`animation-timeline: scroll(root)`),
  over the ranges `stick.ts` `ranges()` writes when the grid is measured; the listener only draws the held heads'
  shadow and measures again when the grid has moved on the page. Other browsers keep the painted fallback.
- **The Guide's time axis and its category heads stay in view while the page scrolls** (2026100677; tier 2: JavaScript
  and CSS that reach no SQL). The axis holds under the navbar (or the window's top while the reading bar has slid the
  navbar away), with the scroller's arrows on it; grouped by category, the head of the category in view holds under the
  axis until the next category's head pushes it up. CSS cannot do it, because the grid's horizontal scroller is also
  the box a `position: sticky` top would stick in: `js/esm/src/calendar/stick.ts` moves the rows marked `data-stick` by
  a transform from one passive scroll listener, at most one paint a frame, its arithmetic (`stuck()`, `pushed()`)
  tested in `stick.test.ts`.
- **The calendar's course list reads two statements fewer per course** (no version change; tier 2: PHP that reaches no
  SQL of its own). Each course's address in the range service's `courses` was `course_get_url()`, which reads the whole
  course and its format options to put the id in the address: 2,000 statements for the Guide's 1,000 added courses.
  The address is now built by the theme for a format whose `get_view_url()` is core's (the base class, topics, weeks,
  social, single activity, or a format extending one without its own), the same `/course/view.php?id=` core gives; a
  format declaring its own `get_view_url()` still goes through core.

- **The calendar's Guide shows a manager every course of their category** (2026100676; tier 3: a new capability, a
  new read and two new parameters of a web service). The new capability `theme/dimensions:viewguide`, given to the
  manager archetype at the category level, adds to the Guide view, and to no other view, the course and activity events
  of the day of every course in the holder's categories they are not enrolled in: each course judged in its own
  context (an override at the course takes it out), only where the holder may also enter the course as staff without an
  enrolment (`moodle/course:view`, as core and `local_unlistedcourses` count staff), a hidden course only with `moodle/course:viewhiddencourses`, and a
  category `local_unlistedcourses` withholds left out. No group event, override or personal event of those courses is
  shown, and none is counted as a participant or read as an enrolment. The Guide shows the first 100 such courses in
  category and course order; above it a line says "Showing 100 of N courses with events this day" and, up to 1,000,
  offers **Load all**. A holder's rows are grouped by category by default, everybody else's by course; the address
  carries the grouping only when it is not the reader's default. The range service `theme_dimensions_get_calendar_range`
  takes `guide` and `all` and answers `added` (total, shown, cut); a Guide request asks for one day, and is answered as
  a non-holder's while the site setting does not offer the Guide.

- **The calendar draws a live room for as long as it is open, and the Guide says who is in it** (2026100675; tier 3: a
  new read and a new web service). A BigBlueButton room, and a Jitsi room where mod_jitsi is installed, whose closing
  time is at most 12 hours after its opening is now a bar from its opening to its closing in every view of the
  calendar, as a lesson; a room left open longer, or with no closing, stays a point. In the Guide, a room with no known
  end is a round mark with a video icon in a lane of its own at the top of its row, named by its opening ("Opens at
  09:30"); its marks never overlap, and a room that opened before the hours in view stays visible, dashed, just past
  the names and clear of the scroller's fade, the rooms stacked in the order they opened, until the reader scrolls back
  to its time. Resting on a room
  (the pointer or the keyboard focus) loads its details, and a press opens them at once: the service, when it opens and
  closes, the course's contacts and **Join the room**, through the new read-only web service
  `theme_dimensions_get_guide_room`, which answers only an activity the reader may open and the same refusal for every
  other one, and never a room's passwords or tokens. A quiz that opens and closes on the day shown is drawn as one bar
  from its opening to its closing, the closing kept as its diamond. A legend under the Guide names its marks: an event
  with a duration, an open room, an open room that opened before the hours in view, a deadline or a moment, and now.
  The Guide's time axis no longer prints times over each other: it names the time as often as the reader's language
  leaves room for (every half hour, or every one, two, three or six hours), a whole hour short where the clock has AM
  and PM ("10 PM"), the half hours between as short unnamed ticks. A mouse or a pen over the hours draws a ruler, a
  hairline down the rows and the time under it on the axis, to the minute, fading in and out; a finger draws none.
  Below 1400px the calendar's title line shows its date in figures or short names in the reader's language
  ("07/12/2026", "29/11 – 05/12", "Dec 2026"), so "New event" stays on the same line; screen readers still hear the
  full date.

- **The calendar's Guide view** (2026100674). An account now finds **Guide** beside the other views on a computer: one
  day as a programme guide, a row per course (or for the site, a category and the account's own events) against the
  day's hours, the names held still while the hours scroll. Each event is a bar from its start to its end, a deadline a
  diamond and an all-day event a band at the top of its row; what has ended is grey, what is on now shows how far it
  has gone along its foot, and a navy line with "Now 14:20" on the axis marks the time. **Group by** puts the courses
  under their categories, the zoom shows 3, 5 or 24 hours across the width, and the buttons move half an hour back or
  ahead or to now; the grouping and the zoom are in the address, never saved. A press on an event opens its details as
  in the other views; the arrow keys move between the events. A phone shows the day as its Day view. The new setting
  *Guide view* (on by default) offers it; a visitor and the guest never get it, and an unknown view, grouping or zoom
  in the address reads as the month and the defaults. The view reads the same range service as the Day view, for one
  day: no new service and no new data.

- **The related courses' competencies are written only through their own control.** In the course settings form the
  stored competency pairs of *Related courses* are now saved back as they were whatever a hand-made request posts in
  their hidden field, so only the *Competencies for related courses* choice under **Manual**, by somebody who may edit
  the field, changes them.

- **Program lock and focus mode: the fifth review of 2026-12-06.** A course card locked in a program whose enrolment is
  open to the learner now leads to the enrolment (the landing page when the course has one) with **Enrol now**, where
  the enrolment page itself already sent them, instead of the program. A held event no longer offers **See program**.
  The no-JavaScript focus mode switch, and the category appearance editor, send a visitor to the login page before
  anything is looked up also on a site that logs visitors in as the guest automatically.

- **A course locked in a program stays on the showcase in an unlisted category.** A learner who waits for a course in
  a program now finds it, with its **Not yet released** card, in an unlisted category, as local_unlistedcourses already
  lets them reach it, and its area counts as relevant to them. A category hidden by core still shows only the courses
  a learner is actively enrolled in.

- **A course locked in a program says so and leads to the program** (2026100673; local_unlistedcourses 2026100517 or
  later). A learner allocated to a program (enrol_muprog) waits for each course until the program releases it, after
  the previous step or on the day the program starts. Such a course now reads **Not yet released** on the course
  cards, counted under *Scheduled*, with "Released after the previous step" or "Released on <date>" under the label, and
  the card and its **See program** button open the program page: the one program holding the course, or the list of
  the learner's programs when several do. The enrolment page of such a course goes to the same page while nothing else
  would enrol the learner, and a course with a landing page tells when it is released and offers **See program**. A
  trail course locked in a program stays in the learner's calendar trail view. Staff who may enter the course without
  enrolling keep the course link; a suspension no program holds reads as before. The theme reads the plugin's answer
  for the current user and request only, and stores nothing.

- **Settings import and course pages: the residual items of the fourth review of 2026-12-04** (2026100672). The import's
  preview marks as code a file setting that takes style sheets, scripts, markup, archives or any type (Boost Union's
  uploaded snippets and additional resources) and the snippets table, as it already marked text areas and smart menus.
  The course notice names a hidden category above the course only to who may see hidden categories, and says "a
  category above this course is hidden" to everybody else; an unlisted category that is also hidden is named only to
  them as well, however else the reader discovers it. The no-JavaScript focus mode switch asks for a login before
  it reads the activity it names, so a visitor meets the same login page for any address. Saving a course writes a
  locked "Competencies for related courses" field only for who may change locked fields, whatever the saved data
  claims. A cover video is an MP4 only when its first bytes are a whole `ftyp` box header (a size that box can have, then
  a brand of four letters, digits or spaces), no longer whenever `ftyp` sits at byte 4.

- **Settings import: a half-ticked swap of snippets is reported applied, and a smart menu carries no markup in its
  addresses or classes** (2026100671). Ticking one snippet of a swap now leaves it where the preview showed it, and the
  one left out takes the position it freed, instead of both being renumbered and the ticked one reported as not
  applied. A smart menu item's address in an imported file is refused when it holds a quote, an angle bracket, a
  backtick, a control character, a character reference such as `&colon;` or a blank at either end, or names a scheme
  other than http, https, mailto or tel; a mail item's addresses must be valid and hold none of those characters; a
  menu's or an item's CSS classes are refused unless they are letters, digits, `-`, `_` and spaces; and the preview
  marks smart menus as code that reaches every page. The card columns Boost Union 5.3 keeps but no longer reads (card
  size, form and overflow, an item's image text, text position and colours) are no longer imported.
- **A visitor the site logs in as the guest sees the category pages again** (2026100670). On a site with "Force users
  to log in" and "Auto-login guests" both on, 2026100669 sent every visitor who opened a category of the course index
  to the "not available" page: the theme asked core whether the category could be seen before core had logged the
  visitor in as the guest, and core refuses every question about a visitor under forced login. The theme now asks as
  the guest, as it already did for course addresses. Without a site guest account, such a visitor is sent to the login
  page by the category page and by the course information page, as core does, instead of being answered as a guest
  core cannot log them in as.
- **Hidden things no longer answer differently from missing ones, and a few edges are tightened** (2026100669). The
  "related courses" shortcode treats a hidden competency framework exactly as one that does not exist, and the course
  form no longer offers its competencies. A category that Moodle hides from a reader now gets the "not available"
  page, as a missing one does, instead of Moodle's own refusal. A share picture that is a vector file is never decoded
  for the preview image: the course image stands in. The preview image and the category's files are sent with
  `nosniff`. The calendar's trail view reads at most twenty pages of trail courses and says there are more when it
  stops there; its links refuse an address that leaves the site without naming its own scheme (`//`, a backslash); and
  a name that is not valid text no longer empties the calendar's, the showcase's or the class report's data, nor loses
  the calendar's remembered view.
- **Settings import and undo: a delegated administrator can no longer reach what they could not export** (2026100668).
  Previewing or applying an undo snapshot now asks the same question as downloading it: a user who may not see a
  category's branding, or a cohort or category a menu or flavour is restricted by, is refused the snapshot whatever
  button they use. An uploaded file that names a cohort or category the user could not pick in Boost Union's own
  forms is read as naming nothing, with the same note as a name that does not exist, so a file can no longer be used to
  find out which ID numbers exist; the preview of a category's branding says "not allowed" for a category that does not
  exist and for one the user may not manage alike. A smart menu item whose address is a script link, contains a control
  character or cannot be read as an address is refused on import instead of breaking the navigation on every page.
  A file that names a component `records`, or a file setting under `records/`, is refused as malformed. The
  temporary uploads made while a file setting is written are removed even when the write fails. Applying only some of
  the snippets of a file's order leaves every snippet on its own position, numbered from one.
- **A visitor sent to the login page is sent there before anything the address names is looked up** (2026100667). Core's
  course page reads the section an address names, the section page the section itself, and the course information page
  the course, before any of them asks for a login, so a section of another course, a missing section or a missing course
  answered with an error where an existing course, an unlisted one included, answered with the login page. Wherever core
  sends a visitor to the login page on those three pages, the theme now sends them first, whatever the address names.
  The section page is also decided as the course page is: a section of a missing, unlisted or withheld course gets the
  "not available" page, as a missing section does.

- **A guessed course page address no longer tells an unlisted course from no course** (2026100666). Core's course page
  looked the course up before it asked for a login, so a missing course answered with an error and an existing one,
  an unlisted one included, with the login page or a redirect to its enrolment page, and that page also revealed the
  id behind a short name or an ID number. Whoever core would send to the course page and the course is missing,
  unlisted for them, hidden from them or in a category they may not list now gets the "not available" page, by id,
  short name or ID number; a visitor who core sends to the login page gets the login page for a missing course too.

- **Links keep their look in dark mode on Moodle 5.3.1+ of 2026-12-03** (2026100665). That build of core underlines
  links in dark mode more firmly, which put an underline back on the showcase's card titles and panel headings, the
  category navigation's pills and menu items, the calendar's cards, bars and times, and the rating cells of the class
  competency report. They are drawn as before again, on that core and on the earlier ones. The class competency report
  follows core's new markup: its hidden table caption is core's own, and the copy keeps nothing of the old summary.
  The theme's own link buttons (the calendar's "Clear" and "Select all", a competency report card's "Show more", a
  profile card's actions, the reviews count in a course's dialogue, an evidence's delete icon, the showcase's "Clear
  all" and the date layer's "Clear period") carry no underline at rest or hovered, in either mode: they stand on their
  own rather than inside a sentence, so the pointer changes their colour instead, and the focus ring marks the
  keyboard.

- **An unlisted course or category stays unnamed to everybody it is withheld from** (2026100664). The course
  information page is judged on the course core shows, so an address naming a listed course by id and an unlisted
  one by short name no longer reveals the second. The guest account is now kept off unlisted courses and categories
  like any account, and a visitor wherever core would show them the page instead of the login page. The enrolment
  page forwards a visitor or the guest to the landing page only for a public course; a short address answers a
  visitor or the guest only for a public course, and an account only for a course it may discover, and a short
  address is minted only for a public course. The `[relatedcourses]` shortcode names a course to the editor only when
  the reader may discover it, the landing page names a hidden category only to whoever may see it, and the guest
  entry waits for its button unless the site logs visitors in as the guest by itself.
- **Five fixes from the security review of 2026-12-02** (2026100663).
  - **Course image:** a course image that core's form shows frozen stays frozen, and the image picker no longer replaces
    it with a working control.
  - **Backup:** a backup carries a theme picture only where the person taking it may see or edit the field, and only
    that row's file.
  - **Restore:** a restore attaches a picture only where the person restoring may edit the field, so a locked badge
    needs the right to change locked fields. A restore merged into a course keeps a badge the course already held.
  - **Evidence page:** the Filters panel and the course filter name only courses the reader may discover. A course
    hidden from the reader, or withheld by local_unlistedcourses, reads as no course.
  - **Profiles:** a course the viewer shares with a person opens that person's profile only while the viewer still
    has an active way into it (an active enrolment, or `moodle/course:view`), in the single check and the batch alike.
  - **Showcase:** a page address no longer writes the remembered view or the hero's fold. The fold is kept from a
    POST form carrying the session key, then the page redirects. Without JavaScript, the view toggle changes the page
    it submits but is no longer remembered.
- **The public pages stop doing work an anonymous request should not cause** (2026100662). A share image whose EXIF
  data claims a width or height of zero, or an orientation core cannot turn, no longer ends the public landing page
  in an error: the image's real size is read from the decoded picture. The share image's address now names the
  current picture or nothing, before any picture is decoded. The public calendar keeps no answer for a month far
  from today, and a cache lifetime of zero now keeps its answers out of shared HTTP caches. On the public calendar a
  visitor reads a course's city and venue through the multi-language filter alone, never through the other text
  filters. The trails service answers nobody while the trails view is switched off, and an activity in a hidden
  section is no step of a trail.
- **The calendar feed answers only for the account its token belongs to, and only while that account may log in**
  (2026100661). A feed address naming an account by id is read as that account alone, never as another account
  that shares its username, and the feed is built for the account the token was checked against, whatever the
  address says. A deleted, suspended, unconfirmed or no-login account, and the guest account, get the same answer
  as a wrong token. The course calendar's course choice, in the feed and on the calendar page, now asks for an
  active way into the course (an active enrolment, or `moodle/course:view`), so a person whose enrolment has lapsed
  no longer reads a course's events through a password-less guest method.
- **Release zips and GitHub downloads now carry `lang/pt_br`**, with every other language in the repository:
  many sites install straight from GitHub. The package for the Moodle plugins directory stays English-only and is
  built apart.
- **Export and import the theme's settings** (2026100660). A new page under Site administration > Appearance >
  Boost Union, "Dimensions: export and import" (capability `theme/boost_union:configure`, as every Boost Union
  settings page), downloads the settings of Dimensions and Boost Union as a JSON file (a zip with their stored files)
  and imports such a file on this site or another. An import shows a preview first, one row per setting with its current value, the file's value and a
  status (changes, unchanged, not a setting of this site, not allowed for you, invalid; HTML, text area and SCSS
  settings are marked as code that reaches every page), and writes only the ticked rows that change, each through the
  same path as saving its settings page, reading the value back afterwards. A setting on a page the user cannot save,
  a key of another component, a core setting or an internal key is never written. Before an import writes, the values
  it replaces are kept as an undo snapshot (the newest ten stay, in the system file area `settingssnapshot`), listed
  on the page with who applied the import (from the new `settings_imported` event) and restorable through the same
  preview. One import runs at a time (core lock `theme_dimensions_settingstransfer`); a file over 5 MB, of another
  format or of a newer format version is refused. Stored file settings (logos, images, fonts, Boost Union's uploaded
  snippets) move too: when any holds a file the export is a zip of a `manifest.json` and the files, read on import
  with ZipArchive and never extracted. Only the entries the manifest lists are read, a manifest naming an entry outside
  `files/` (a parent folder, a leading slash, a backslash, a NUL) refuses the whole file, each entry must match its
  size and sha1, and each file must be of a type and number its setting accepts; the files are written through a new
  draft and the setting's own write, as its settings page does. The preview lists the files by name and size, never
  their content, and an undo snapshot that replaced files is a zip holding them. A zip over 100 MB, holding more than
  500 entries or more than 200 MB uncompressed, or with an entry over 20 MB, is refused. Boost Union's flavours (with
  their four images), smart menus with their items, and snippets (on or off, and their order) move as records matched
  by natural keys (a flavour by title, a menu by title and location, a snippet by source and name), and so does the
  branding of the categories the user may edit (`moodle/category:manage` in the category; by the category's idnumber,
  else its name path), each written through the code its own page uses: Boost Union's smart menu API, mirrors of its
  flavour and snippet pages, the category appearance editor's save. Cohorts, roles, categories and course custom
  fields travel by idnumber, shortname or name path; a menu or item restricted to a role or cohort this site lacks, or
  an item whose course filter loses every key, is written hidden (an empty rule shows it to everybody), and the
  preview says why. An import creates and updates rows and never deletes one; its undo snapshot keeps every row of
  each table it touches, and restoring it also deletes the rows the import created. A snapshot holding the branding
  of a category the user may not edit is not downloaded for them. A file over 10 tables, 500 records per table, 200
  items per menu or 2000 items in all is refused whole. Boost Union's per-course settings and the category share
  picture do not move; the setting flags (advanced, locked, Boost Union's course override) are not carried and stay as
  the importing site has them. An export over any cap an import reads (files, settings, tables, records, menu items,
  the JSON's or the zip's size) is refused when it is built, with the import's own reason. Above the export button the
  page reports the images the export would carry that need work (too heavy, more pixels than they are drawn at, a
  favicon that is not square, BMP or TIFF, or a file over 20 MB that the export refuses), each with what to do, the
  page where it is changed and a link to the image; it informs and never blocks. Each imported record (a flavour, a
  smart menu with its items, a snippet, a category's branding) is written in one transaction of its own: if any part
  fails, that record is rolled back whole and reported as not applied with the reason, and the import goes on with the
  next one. A flavour's colours and background position, and the integer options of menus, items and flavours (type,
  mode, who sees it, ...), are checked against the same lists and rules as Boost Union's own forms, and a record with a
  value they refuse is invalid and writes nothing. The preview names a category's branding only to someone who may
  manage that category (or, for a category this site lacks, who manages categories site-wide), whatever the row's status.
  A manifest that names the same file entry twice is refused whole.
  A cohort or category a smart menu, item or flavour is restricted by is exported as an opaque token when the exporting
  user could not see it in Boost Union's own forms (the import then writes the menu or item hidden, and says the
  restriction could not be seen), and a snapshot holding such a key is not downloaded for that user.
- **The showcase can offer only the areas with something for the person** (2026100659). A new setting, "Offer only
  the areas with something for the person" (off by default), makes the category showcase offer a logged-in person who
  does not manage course categories an area - a card at the root of the course index, a poster, an entry of the
  navigation tree, a pill in a panel - only when somewhere below it they are enrolled (active, starting later, or an
  application awaiting a decision), keep a favourite course, or could join a course (an enrolment method open to them,
  one whose period opens later, or guest access, or a course whose completion enrols them in another). A course
  `local_unlistedcourses` holds unlisted counts only when that plugin would name it to the person, so an area is never
  shown for a course they must not learn exists. Empty areas go too. Nothing is withheld: the courses of an area left
  out are still found by a search and in a flat listing, and its address still opens. A manager of a category keeps it
  and its subtree; a manager of the whole site's categories, and every visitor, see the showcase as before. What the
  methods offer is read once for the site into a shared application cache (`categoryoffers`), renewed by the
  enrolment method, course and course discoverability events and every hour; a cohort's members, and what
  `local_unlistedcourses` names to the person, are read per request.
- **A teacher whose own enrolment has lapsed no longer reads the class report, and an editor in that state gets no
  "Access the course" button on the landing page** (2026100658). The role a suspended or ended enrolment leaves
  behind keeps every capability, and in a course whose guest access needs no password core let that teacher into
  the class report (its page, its download and its three services) as a temporary guest, with every learner's
  ratings. Both now ask for an active way into the course as staff (an active enrolment, or `moodle/course:view`),
  with the course's visibility, before the capabilities. On the landing page, the button also stops leading a
  suspended editor to the enrolment page when the course has no guest access.

- **Several applications on a landing page are one choice** (2026100657). A course whose landing page offers two to
  four enrol_apply methods (a learner method and a moderator recruitment method, or two intakes) shows them as one
  choice, "Choose how to take part", above one "Request enrolment" button, instead of identical buttons with the same
  note twice. Each choice is named by the method's custom name, or by the role it grants as the course names it; the
  automatic name of an unnamed method is never used. Methods whose names would repeat are drawn apart as before, and
  whoever configures the course's enrolment is told to name them. A hybrid event keeps its tracks. No script: the
  page works without JavaScript, and enrol_apply's modal still opens from each method's own button. Names that fit a
  cell (up to three, of at most 14 characters) sit side by side over one sliding surface, the chosen method's deadline
  and places above its button; longer names, or four choices, stack, each row with a tick at its end, and the chosen
  row opens on its own deadline and places. Every motion stops for a reader who asked for reduced motion.
- **A badge carried by many courses is downloaded once per page** (2026100656). The badge route names a picture by
  course, so the same file uploaded to several courses was one download per card on the category showcase and on
  block_compass's cards. Within a request each picture is now named by the address of the first course that carries
  it (`local\landing\badgeurls`, a request cache keyed by reader and content hash), and a later page of the listing
  reuses the address of a crest the page already loaded. Shared only where the route serves the reader every course
  drawn: the anonymous shell and a real account's; a visitor or the guest on the logged-in shell keep one address per
  course.
- **A lapsed teacher is not staff of a trail** (2026100654). Behaviour change: in the calendar's Trilhas view, a
  teacher whose own enrolment in a trail's course is suspended, has ended, or sits on a disabled method no longer sees the trail through the
  editing role that enrolment left behind; the trail is shown to them as to any account (public, or with a way in). An
  editor with no enrolment, an active teacher, the capability held at the category and a manager stay staff.
- **Evidence scope counts and phone navigation box** (2026100653). On the competency evidence page the scope's "Prior
  learning" and "All" figures follow the filters and the period, so they add up to the count line; and under 576 px the
  wrappers of the report's two navigation fields take the box's width (the activity filter's field keeps the width
  core's script gives it from its placeholder, and is cut at the box's edge).
- **Class report and evidence page polish** (2026100652). The class report's first column is titled "Learner", as in
  the page's own labels, not core's "Full name with link"; a competency card gives the competency's name the free width
  with the rating at the end of the line; the rating pill is no longer underlined in dark mode; the navigation box
  above a learner's page fits a phone instead of running off its left edge; and a competency's name on the evidence
  page wraps at its words instead of in the middle of one.
  The evidence page's Filters panel draws a group of more than eight options (a learner with many competencies) as a
  searched list instead of a wall of buttons: a search field, then at most 50 rows in a scrolling list with the chosen
  option pinned on top; pressing the chosen row releases the filter.
- **The class report's columns are a reader's choice, and its client has its web services** (2026100651). On a
  course's class report of competency ratings a reader may choose which competencies are the columns (at most 30, shown
  in the course's order) and their widths; the choice is kept per reader and course in the user preference
  `theme_dimensions_classreport_<course id>`, and the page, its sorts, pages, filters (one per shown competency) and
  download follow it. A competency the course no longer has, or an id of another course, is ignored. New web services
  for the report's client: `theme_dimensions_class_report_rows` (a page of learners in two statements, with the column
  catalogue, the report's own cells, the filters and their counts), `theme_dimensions_class_report_summary` (the
  figures over the same rows) and `theme_dimensions_set_class_report_preference`. Each asks the class report's own rule
  first (the course, no guest, competencies enabled, the report's capabilities) and then builds the report, so it
  lists what the page lists to that reader, group rule included; a group or a search it is given can only narrow, and
  the download holds the search too. The two reads keep the session read-only. The class report refuses the site
  course. The preference is removed with the course and on uninstall, exported on a data request, and Moodle's
  preference services cannot write it. A teacher now sees the class report as a data report: a band of figures
  (learners, ratings given, proficient cells, learners not rated yet, and a line per shown competency with how many
  learners are proficient), a bar with the count, *Filters* (one per shown competency, each rating with the learners it
  would list), *Columns*, *View* (table or cards, cards on a narrow screen) and *Download*, a search by name, a table
  whose heading and learner column stay in place, sortable and resizable columns, and pages of 30, 50 or 100. Rating
  from a cell still opens Moodle's dialogue, and the row and the figures follow when it closes. *Table view*
  (`?view=table`) keeps Moodle's own table, which a browser without JavaScript also gets.
- **Evidence page polish**: an idle competency no longer prints a lone "-" for a status, the detail sits beside the list
  on a desktop, and the row's menu no longer covers the end of a long title.
- **The competency breakdown report shows the class** (2026100650). Moodle's competency breakdown of a course
  (`report/competency/index.php`), opened without a learner, is now one row per learner and one column per course
  competency (the first 30, in the course's order), each cell the learner's rating by name on that competency's scale
  with *Proficient*, *Not proficient* or *Not rated*. It is a Report Builder report: sort, filters (the learner's name
  and one per competency), pages and download. A learner's name opens their breakdown, which is Moodle's page as
  before; a teacher who may rate opens Moodle's rating dialogue from a cell, and the row shows the new rating when it
  closes. Who sees it is Moodle's own rule for the page, at course level (`moodle/competency:coursecompetencyview` or
  `coursecompetencymanage`, and `moodle/competency:usercompetencyview` in the course); someone who reads learners only
  through a grant on each learner keeps Moodle's one-learner page. In a course with separate groups a teacher without
  `moodle/site:accessallgroups` sees the learners of their own groups, and none when they are in no group (Moodle's
  page showed everybody then). Reading the report writes nothing. The filter values a reader keeps on it are personal
  data of the theme's privacy provider, deleted with the account and on uninstall.
- **The evidence page is one dated list** (2026100649). Core's *Evidence of prior learning* page
  (`admin/tool/lp/user_evidence_list.php`) lists the user's evidence of prior learning and what the platform recorded
  of their competencies (an activity or a course completed, a rating, a rule met) together, newest first and headed by
  month. The rows Moodle writes when an evidence is linked are left out, and other plugins' records (the evidence
  hub's validity log) are one quiet line per plugin and month. A bar chooses all, prior learning or the platform's
  records, counts them, filters by competency, learning plan, course and period, and searches the titles; older
  records come with *Show older records*. A title opens the record beside the list (a sheet on a phone), with core's
  actions for an evidence of prior learning (edit, link competencies, send for review, delete), which stay core's.
  New read web service `theme_dimensions_get_user_evidence_feed`, answered to whoever Moodle lets read the user's
  competencies. Without JavaScript the page is core's list, dated. The theme stores nothing new.
- **A learner's competency in a course in the data report's look** (2026100648). Moodle's page of one learner's
  competency in a course (`admin/tool/lp/user_competency_in_course.php`) leads with the learner and the competency,
  *Rate* as its one primary button where Moodle lets the viewer rate (Moodle's own rating dialogue), then a band of
  four figures (the rating in this course, proficiency, the evidence of this course with the most recent date, the
  learning plans holding the competency), the course's evidence as a bounded table (what happened, when, the rating,
  by whom, the note, Moodle's delete action) and the linked activities and plans as two panels. A theme copy of
  `tool_lp/user_competency_summary_in_course` with every hook kept; it renders from Moodle's own export, again after
  each rating, and reads nothing Moodle's page does not.
- **The course competencies page, for the teacher and the learner** (2026100647). Core's page of a course's
  competencies (`admin/tool/lp/coursecompetencies.php`) is drawn in the theme's design, with everything Moodle offers
  kept: adding, removing and reordering competencies, the course outcome of each, the "push ratings to plans" setting,
  the statistics, the learner's own rating and the links to each competency in the course. Each linked activity shows
  what completing it does for the competency (its outcome, as Moodle names it; it is still changed in the activity's
  settings). Whoever may see the whole class (a manager of the course's competencies, or a grader in a course that is not in
  separate groups mode or who may access all groups; a grader limited to their groups sees none) sees, per competency, how many of the enrolled
  learners are proficient, rated but not proficient, and not rated; a learner sees whether they completed each linked
  activity and how much of their evidence comes from this course. The figures are kept in a new shared cache,
  `coursecompetencyclass` (counts only), renewed by the ratings, evidence, enrolment and role events that change them
  (cache `coursecompetencyrev`). New read web service `theme_dimensions_get_course_competency_extras`, which puts the
  figures back after Moodle redraws the page. The site course's page stays Moodle's.
- **A learner's own plan opens in the plan overview** (2026100646). Moodle's page of a learning plan
  (`admin/tool/lp/plan.php`) and of a competency in a plan (`admin/tool/lp/user_competency_in_plan.php`) send the
  plan's owner to local_dimensions' plan overview, with the competency open when one was named. Only the owner is
  sent, decided from the plan row and not from the address's `userid`, a logged-in account other than the guest
  holding `local/dimensions:view`; staff opening somebody else's plan, a plan that is not the viewer's, a missing
  one, competencies disabled, a POST and an address with `noredirect=1` all keep Moodle's page as it was. New setting
  *Open a learner's own plan in the Dimensions plan overview* on the *Competencies* tab, on by default.
  local_dimensions 2026100543 is required (the overview's competency parameter and its link back).
- **The learning plans page filters, keeps favourites and sorts** (2026100645). The bar above the plan cards gains,
  after its count: a star that keeps only one's favourite plans (on one's own list, where the Dimensions block's
  favourites are on; the star on each card is the block's own), *Filters* over the plan templates' tags that the
  block offers (several values of a group widen the list, two groups narrow it), and *Organise* to sort by name
  (Moodle's own order), due date or last change. The criteria in force show as chips under the bar, each removable,
  with "Clear all". Nothing is remembered between visits; the choices survive Moodle's redraws of the list.
  `theme_dimensions_get_plan_cards` also returns each card's favourite (only on the viewer's own list) and tags,
  and the tag filters. block_dimensions 2026100508 is required.
- **The learning plans page shows plan cards** (2026100644). Core's list of a user's learning plans
  (`admin/tool/lp/plans.php`) draws each plan as block_dimensions' plan card, which opens the plan in local_dimensions'
  overview, in a grid. A bar above it narrows the list by status (active, in review, completed, drafts where Moodle
  lets the viewer read them), counts the plans shown and searches their names in place. Core's actions stay: "Add new
  learning plan" and "Evidence of prior learning" above the cards, each card's actions in a menu at its corner, and
  the cards are put back after each of them. A new setting, *Plan card layout* (horizontal or vertical), on a new
  *Competencies* tab. New read web service `theme_dimensions_get_plan_cards`; block_dimensions 2026100507 is required.
  Without JavaScript the page is the grid of cards, with core's menus inert as on core's own page.
- **Conditional self enrolment (enrol_conditional) on the cards and the landing page.** A course whose way in is a
  conditional self enrolment method now reads "open" on the category showcase for a logged-in reader the method could
  take: inside its enrolment window, taking new enrolments, with a place left, and not already holding an enrolment
  through it. Before, such a course was drawn muted as having nothing on offer. Its conditions are not judged on the
  card: the landing page lists the method under those same rules, and the method's own panel there shows the enrol
  button to a reader who meets them and the conditions still missing to one who does not. A reader without the
  method's "enrol themselves" capability is not offered it, and a method whose window is shut, that takes no new
  enrolments, that is full or that already enrolled the reader is hidden like any other, where its panel used to
  show the method's own refusal. A visitor's "Log in to enrol" no longer counts a method
  whose window has closed, that takes no new enrolments or that is full.
- **local_dimensions and block_dimensions are required** (2026100643). The theme now declares both as dependencies
  (local_dimensions 2026100532, block_dimensions 2026100506, their Moodle 5.3 versions), so a site installs or
  upgrades them before the theme. Nothing the theme draws changes yet: its competency pages are being rebuilt over
  the two plugins, and the plan and mockups of that work are in `docs/competency/`.
- **A long help text opens in a dialogue** (2026100642). Pressing a help icon, or Enter on it, whose text does not fit
  the popover opens a dialogue instead, titled with the icon's name ("Help with ..."), with the same text, a close
  button, Escape and a press outside to close it, and the focus given back to the icon. A text that fits stays the
  popover, and so does any help inside a dialogue; moving the focus onto an icon with the keyboard still shows the
  popover, and Enter then opens the dialogue. The dialogue's text has the popover's reading rhythm.
- **Help popovers fit the screen and scroll** (2026100641). The popover behind core's help icon is up to 26rem wide and
  never wider than the window less a margin, its text scrolls inside it (at most 70% of the window's height, 45% on a
  phone, so it can open on the side of the icon that has room), and the bottom edge fades while there is more to read below. It wears the Design
  System's popover skin (12px radius, the line, the medium elevation) and a reading rhythm for paragraphs and lists.
  CSS only; core's template is untouched.
- **The profile layer leaves as it came** (2026100640). Closing the layer of the user button now plays the opening
  backwards, on a desktop (it slides out by its side) and on a phone (the sheet goes down), with the backdrop fading
  out; with "reduce motion" on it still closes at once. **Fixed:** in a window lower than the layer's content, "View
  profile" and "Edit profile" were cut at the bottom, because the header shrank instead of the list scrolling.
- **The public calendar can be served from a CDN** (2026100639). A visitor's calendar now reads each half of what it
  shows (the public categories' events, the public event courses) from its own address,
  `/theme_dimensions/calendar/public/{events|courses}/{token}/{lang}/{from}/{to}`: a GET that reads no session, sets no
  cookie and answers `Cache-Control: public` with an `s-maxage` per half, a day for the events and five minutes for the
  courses by default (two new settings on the Calendar tab). Each half is kept in the new shared cache
  `publiccalendar`, so a miss at the CDN costs one cache read instead of about thirteen statements. The token in the
  address is renewed whenever an event, a course, a category or a discoverability state the half shows changes (and
  every hour for courses, every day for events, for writes no event announces), so a page loaded after a change never
  asks for an old answer and no CDN needs purging. **Removed:** the web service
  `theme_dimensions_get_public_calendar_range`, which this address replaces. See `docs/caching.md` for CDN rules.
- **The navbar follows Moodle 5.3.1+ and Boost Union v5.3-r3** (2026100638). Core now collapses the primary navigation
  into the drawer below 992px instead of below 768px (MDL-90101), and Boost Union's navbar follows. The theme's logo
  beside the menu button, the width of the navigation drawer and the compact navbar ("Compact navbar on tablets", now
  from 992px to 1199px) follow the same breakpoint; without this the logo was missing from 768px to 991px and the
  compact navbar hid the navigation without showing the menu button. Needs Boost Union v5.3-r3
  (2026100503), which is made for Moodle 5.3.1+ (2026100501.01, or 5.3.2 once released); on plain 5.3.1 the navigation
  and the menu button show together from 768px to 991px, as Boost Union's own notes say.
- **The category showcase and the full-width landing banner reach the window's edges again on Moodle 5.3.1+.** Core now
  reserves a wider gutter beside the page from 992px up (MDL-90206), which left 9px of page on each side of the navy
  band. The theme reads that gutter from Boost instead of repeating a number.
- **The Filters button draws the funnel** (2026100637). The filter bar's Filters button (category pages and the visitor
  page) shows core's filter icon, `fa-filter`, in place of the sliders, as decision D107 of the fleet Design System
  asks. Nothing else about the button changes.
- **The dashboard's month block no longer fetches the month's events twice.** core's block_calendar_month builds the
  month before the theme draws it; the theme now counts the month's core events from that work, applying its own rules
  to it (withheld categories, keys switched off), and fetches only the days of the neighbouring months the grid shows.
  A saved calendar state narrowed to a category or a course filter keeps the theme's own fetch. The calendar feed
  (iCal) reads the subscriber's groups and its courses once each instead of once per course. Nothing shown changes.
- **Fewer statements on four busy pages** (the performance audit of 2026-11-20). A visitor's landing page reads the
  course's enrolment methods once instead of three times; the course notice's enrolment hints share one read; the
  calendar feed builds each course's activity information once instead of once per event, which matters to a
  subscriber with more than ten courses; and the course index in "count" mode asks which courses a viewer may
  discover once for all the categories it lists, instead of once per category. Nothing a page shows changes.
- **Course cards without an image no longer read their course's category on every request** (2026100636). The cover
  of such a card (My courses, the Dashboard) is painted from the course's category, which is now kept in a new shared
  cache, `coursecategory`; creating, restoring, updating (moving included) or deleting a course drops its entry.
- **The profile rule has a batch form for pages of people.** `\theme_dimensions\local\profileaccess::control_view_profile_many()`
  answers what the profile callback answers for a list of users and one course, in three statements instead of about
  three per person, so a plugin listing many people (enrol_apply's approval queue) can ask it once per page. Nothing
  changes for anybody: the callback and its answers are as before.
- **A visitor is no longer told about an enrol_apply method whose card is hidden.** A method that restricts to a cohort
  and has "Hide this card from people outside the cohort" on no longer shows its seats and deadline above the login
  button to a visitor, and no longer makes that button appear on its own. The theme asks `hides_card_from()` of
  enrol_apply (when the installed build has it); logged-in users and the category showcase already agreed.

- **The calendar feed compares its token as a string.** The theme's copy of core's iCal export checked the
  `authtoken` with `==`, as core does, so a request token `0` matched any account whose token happens to be `0e`
  followed by 38 digits (about one token in 1.5e10). It now compares with `hash_equals()`; every real address keeps
  working.
- **The Compass block draws this theme's kind icons and an event's dates** (2026100634). The theme's answer to
  block_compass's course kinds now gives each kind the glyph the theme's own cards draw (a graduation cap for a course,
  a calendar for an event, a route for a trail) and says an event is dated, so the block's cards show the icon in the
  kind's pill, as the cover's watermark where the course has no image, and the event's dates under its name, as the
  Vitrine's cards do. It needs block_compass 2026100550 or later; with an older block the kinds still show, without
  icons or dates.
- **A new card token, `--dimensions-card-watermark`** (2026100634), the colour of the kind's icon drawn on a cover with
  no image (the course card contract's slot 1), white at 16 % in both colour modes. The theme declares it for every
  plugin's cards; its own Vitrine cards do not draw the watermark yet.
- **The user menu's layer, the phone's side menu and the category's menus answer the pointer in one way**
  (2026100633). A row, a menu item, a small icon button and the profile layer's two buttons take a pale ground of the
  brand's colour and its ink when hovered, a deeper one when pressed, and a row's or an item's leading icon (and a
  row's arrow) moves a step towards the end of the line, the left in a right-to-left language; the change arrives
  quickly and leaves slowly, and with reduced motion asked for the colours change at once and nothing moves. It covers
  every row, icon button and choice of the profile layer, the phone side menu's rows, back button and "Go to" link,
  the filter bar's menus and the menus of the category's row of pills (a pill on the row keeps its own hover). Log out
  stays red, and the page you are on stays as it is. The profile layer's header and the side menu's "Continue where
  you left off" card are drawn on a quiet gradient from a warm white through the page to the brand's tint, with three
  small decorative sparkles; the picture is ringed, the two profile buttons sit on the page's colour, and the card
  shows a tile in the brand's colour with the icon of the kind of course it leads into (course, event or trail), its
  title at 1rem, an arrow at its end and a thinner progress rail in the
  brand's colour. Under "log in as" the notice is now the sentence on its own lines, then the way back as a button the
  notice's width. The phone's side menu is a navigation landmark named "Site navigation" (new string `drawer_nav`).
  Web service: `theme_dimensions_get_drawer_summary` returns one more value in `resume`, `kind` (course, event or
  trail, from the course's page model; empty without a card), which the card shows as its tile's icon.
  Two family colours are added for the sibling plugins, `--dimensions-hover` and `--dimensions-pressed`, and the
  theme's own `--dimensions-ground-warm`, `--dimensions-ground-sand` and `--dimensions-ground-spark`.
- **The category's destination pages draw the same row of pills** (2026100632). The pages the row leads to (the
  category's settings, permissions, cohorts, competency frameworks and the rest) and the category page with the
  showcase off show the row after their page header, where Moodle's tabs were, start-aligned on the page's ground,
  with the page itself marked current inside its group; Moodle's tabs are no longer drawn there. A page whose plugin
  draws a navigation of its own keeps it. The index pages of programs, certifications, catalogue sections, home pages
  and cohort management (the tool_mu plugins), which switch Moodle's tabs off, now draw the row too. Only the current
  page's own link is marked as the current page for a screen reader: the pill of the group or of "More" that holds it
  keeps its selected look and its dot, without the attribute. With JavaScript, "More" makes room for its dot when it
  takes the current page. Programs, certifications, catalogue sections and home pages have an icon of their own in
  the menus (a diagram, an award, a list and a house, from the icon font), where they had the generic link. The map
  of the pages to their groups and icons is one table in the theme, and the hero and the destination pages build the
  row through one function. The root of the course index no longer draws a row: it is not a category's page. Moodle's
  Behat steps "I navigate to ... in current page administration" and "I select ... from secondary navigation" follow
  the destination on the row. A new template (`category_navpills_page`) draws the row's track after the header, and
  the theme maps four icons (`theme_dimensions_get_fontawesome_icon_map()`).
- **The category hero shows no count at all** (2026100631). The panel of numbers under the description is gone, on a
  category page and at the root of the course index, for a signed-in reader and for a visitor: it no longer shows the
  courses you are enrolled in, the hidden courses or the site's total. The list's own count stays in the filter bar
  under the hero. An administrator or teacher loses the count of hidden courses: it is no longer shown anywhere on the
  category page (the hidden courses themselves are still listed, with their state), and the root of the course
  index no longer shows a total. The three strings of the panel are removed.
- **The category hero no longer shows the course count** (2026100630). The filter bar under it
  already shows the list's count, so a category page's panel keeps only the viewer's enrolments and, for staff, the
  hidden courses, and is not drawn when neither applies. The root of the course index keeps its total: its toolbar
  is the search line alone and carries no count.
- **The category showcase's navigation is a row of pills on the hero's lower edge** (2026100629). Moodle's
  tabs under the hero give way to a capsule of pills that straddles the band's edge, at every width and with the hero
  folded: "Category", the current page, is a plain pill with its dot; "Settings", "User and access", "Courses and
  content" and "Competencies" each open a menu of their destinations, every one with its icon, in alphabetical order;
  a group holding one destination for the viewer is that destination's own pill. A destination the theme does not
  know is listed under "More", the row's last pill, which is drawn only when it has something to hold. A viewer whose
  only destination is the category page itself gets no row, and the hero ends plainly; note that on a site with
  competencies enabled every account can read the category's competency frameworks, so a learner's row there is
  "Category" and "Competency frameworks". The row works without JavaScript: every group is a disclosure that opens by
  itself and the capsule wraps when it does not fit. With JavaScript, for a row that has a menu to open, the menus
  behave as menus: the arrow keys, Enter or Space open one on its first item, the arrows, Home and End move inside it,
  Escape closes it and puts the focus back on its pill, Tab or a press outside closes it, and only one is open at a
  time. The capsule then keeps one line, and what does not fit moves into "More" from the row's end, "Category" last:
  a group as a section headed by its name, a pill as an item with its icon, a separator between sections; "More"
  takes the selected look when it holds the current page. The row is measured again when the fonts arrive and when
  its width changes, never while a menu is open. A row of plain pills loads no script. Moodle's more menu is no longer
  loaded on the showcase. A new template (`category_navpills`) draws the row and a new module
  (`theme_dimensions/navpills`, over the ES modules `navpills/row` and `navpills/fit`) arms it; the anonymous shell
  draws none, as before.
- **The theme requires `local_unlistedcourses` 2026100506 (v5.3-r3) or later** (2026100628); it required 2026100505.
  Since 2026100627 the theme leaves the contexts of the unlisted courses it asks about to the plugin's own bulk read,
  which arrived in that version; with the older one every such course cost a statement on the category showcase.
- **On a phone the Organise menu no longer leaves the screen, and a menu item's focus ring no longer covers its
  neighbours** (2026100627). On the filter bar's two-line step the Organise and View menus hang from the line's end, as
  the date layer does; under its own button Organise started 21 px before the screen's edge at 375 px. The ring of a
  menu item is drawn inwards, since the items touch. The theme no longer preloads the contexts of the unlisted courses
  it asks `local_unlistedcourses` about: the plugin reads them in one statement itself (since its v5.3-r3), so the
  theme's loops and their two mutation gates held nothing. `identity_test` starts from a site with no custom profile
  field, so it passes on a site where another plugin creates fields on install.
- **The side menu is the site's navigation alone, and Escape closes it** (2026100626). The side menu of a logged-in
  account no longer shows the person's name, picture and role line, nor the colour mode switch, the look and the
  language: those are in the profile layer the user button opens. It keeps the "Continue where you left off" card,
  the site's navigation and the smart menus in their sections, and their sliding sub-panels. Its rows follow the
  Design System's side layer: 40px (44px on a touch screen) at a smaller text size, a muted icon, the current page in
  the brand's tint and ink without the mark on its edge, and a sub-panel's head is a back button beside its title.
  The menu is 320px wide (at most 85% of a phone's screen) instead of Moodle's 285px, the same in the tablet navbar.
  Escape at the menu's root closes it and gives the focus back to the menu button; inside a sub-panel it still goes
  back one level. The navbar's own colour mode menu is no longer hidden where the side menu used to carry the switch;
  it is hidden wherever the profile layer carries it, as before. Web service: `theme_dimensions_get_drawer_summary`
  returns the card alone (`resume`); `inprogress` and `inprogresstext` are gone, and with them the statement that
  counted the courses in progress. The language strings `drawer_siteadmin`, `drawer_inprogress_one` and
  `drawer_inprogress_many` are removed.
- **The category showcase's navigation is sorted into groups, ready for the row of pills that will draw it**
  (2026100625). Nothing changes on the page yet: the hero still shows Moodle's tabs. A new class reads the category's navigation as Moodle
  builds it for the viewer and sorts every destination into "Category", then "Settings", "User and access", "Courses
  and content" and "Competencies", in that order, each listing its destinations alphabetically in the viewer's
  language; a destination the theme does not know (Insights, or a plugin's new page) goes under "More". A group with
  one destination for the viewer will be that destination's own pill, a group with none is left out, and a viewer
  whose only destination is the category page itself (a learner) will get no row. Five new strings name the
  navigation and its four groups; "More" is Moodle's own word.
- **The category showcase's Organise and View are menus: "Group by" and "Sort by" are two choices, and View is one
  button** (2026100624). Organise opens a menu with two sections, "Group by" (Area, No grouping) and "Sort by" (Name,
  Most recent), each item with its icon and a tick on the chosen one, and choosing in one section keeps the other:
  grouped by area, "Sort by" is the order of the area panel that is open and of the next one opened, also before any
  panel is open, and it stays when the panel closes; the panel's own Recent and A-Z buttons and the menu follow each
  other. View is one button showing the view in force with a chevron, opening "Show as" with Cards and List. Both menus
  are keyboard menus: an arrow key on the button opens it on its chosen item, the arrows, Home and End move through
  the items, Escape and a choice return to the button, and a press outside closes them like the bar's other layers.
  Without JavaScript every item is a button that applies at once, and "Apply" is gone. Every address and remembered
  state written before keeps meaning what it meant (`sort=category`, `sort=name`, `sort=recent`, `psort=name`); the
  addresses the theme writes keep that spelling and do not grow for the default state, and the toolbar's form and the
  listing services also take the grouping by name (`group=category` or `group=none`, with the order in `sort`).
  The A-Z order of a grouped page is now remembered per category and kept in the address with no panel open.
- **The user button opens the profile layer** (2026100623). A new setting on the *Identity* tab, `profilelayer`
  (on by default), prints on every page of a logged-in account a side layer built from Moodle's own user menu: the
  person's picture with the title and further lines chosen in the identity settings (masked on the server), "View
  profile" and "Edit profile" by Moodle's own rule, a notice with the way back under "log in as", the site's user menu
  items under "My area", Preferences and the role switch under "Account", the colour mode, the look and the language
  under "Display", and Log out at its foot; on a phone it is a bottom sheet. A new script (`amd/src/profilelayer.js`)
  takes the user button over and opens it as a dialog: the focus stays inside, Look and Language open as sub-views,
  Escape leaves a sub-view and then closes the layer, the focus returns to the user button, and the opening slides in
  unless the person asked for reduced motion. On a phone the navbar's controls that make room there are the layer's
  first group, and wherever the layer carries the colour mode the navbar's own colour mode menu is hidden. Boost
  Union's user menu stays on the page and opens as before whenever the script does not run. The layer is printed
  once, after the page's content, and asks for nothing more per page: the look menu is asked once for the user menu
  and the layer together. Visitors, the guest account and the Moodle app never get it. Behat: core's "I follow ... in
  the user menu" goes through the layer on this theme.
- **The category showcase's filter bar hides Filters when it has nothing to open, and its layers and tooltips behave**
  (2026100622). A category with no custom field in the filter list and no "More statuses" option shows no Filters
  button, for a visitor and for a signed-in reader alike; the button comes back as soon as one of the two exists, also
  after a search or a filter changes what is offered, and an open panel goes with it. A press anywhere outside an open
  layer of the bar (Filters, the date button, Organise) now closes it, also on a phone where the layer is a sheet,
  without stealing the press from a card or link and without moving the keyboard focus; Escape still returns to the
  button. The tooltips of the bar open below their button, where the category's tab row no longer covers them, and the
  ones at the far end open towards the middle of the bar. While the search is open, in place or over the bar, its capsule
  holds the field and a "Close search" button where the "More actions" menu sits at rest; the menu waits out of the way
  (an open one is closed) and returns when the search folds.
- **The administrator chooses what identifies a person in the navbar** (2026100621). Four new settings on the
  *Identity* tab: the field shown beside the avatar (`identitynavbar`), the field that will be the title of the
  profile layer (`identitytitle`), the further lines under it (`identitylines`) and the display patterns
  (`identitypatterns`). A field is the full name in the site's format, the alternate name, the first name, the
  username, the email address, the ID number or a custom profile field of type text, menu or social; a custom field
  is shown only while Moodle's own visibility rule shows it to the person. An empty field falls back to the full
  name. A display pattern formats or partly hides a field wherever these settings show it, one `field=pattern` per
  line: `#` shows a character, `*` hides it (as •), anything else is printed as written, and only the value's letters
  and digits fill the pattern, so `username=***.###.###-**` shows `12345678909` as `•••.456.789-••`. The pattern is
  applied on the server, and a value of another length is shown as stored. The defaults change nothing: the full
  name, no further line, no pattern. One difference without touching a setting: while an administrator is logged in
  as somebody, the navbar names the account logged in as (Moodle's "You are logged in as" line and the open menu
  still name the administrator). The title and the further lines have no surface yet; the profile layer that draws
  them comes next. The custom fields' definitions are kept in a new shared cache (`identityfields`), emptied when a
  profile field or category changes, and read only while a setting names a custom field.
- **The category showcase's start date has a button of its own on the filter bar** (2026100620). A calendar button
  follows Filters in the capsule; its name says the period ("Start date: 17 November 2026 to 4 December 2026") and a
  small dot sits on its corner while one is set. It opens its own layer, under the bar's end or as a sheet from the
  bottom of a phone, which closes on Escape, on a press outside it or on its "Show 16", and never stands open beside
  the Filters panel: the heading, the quick options ("Today", "This week", ...), the "From" and "To" boxes, the two
  months (one on a narrow screen) turned with chevrons, and a foot with "Clear period" and "Show 16". A press on a day
  sets the box in use and moves to the other one, and the list is refreshed at once while the layer stays open:
  there is no "Done" any more. Each box clears its own day. Days are 32 x 28px; today has a thin ring, the period's two
  ends are filled squares in the brand colour and the days between a pale band, and while a first day is set the band
  follows the pointer. The Filters panel holds the option groups only, and its badge no longer counts the period,
  which stays a chip under the bar. Without JavaScript the button opens the same layer with the two date fields, the
  quick options, "Clear period" and "Filter".
- **The category showcase's filter bar is the fleet Design System's compact bar** (2026100619). After the scope, the
  bar's end holds a grey cluster: the number of courses found, then a white capsule with the favourites star, Filters,
  Organise and the two view buttons; the search sits in a capsule of its own with the managers' menu. Every control
  in the capsules is a 32px icon button with no border, grey at rest, light grey under the pointer and in the brand
  colour's pale tint while pressed or open; the bar is 40px tall, 44px wherever the screen is touched, whatever its
  width. Filters carries no word at any width, its badge always on its corner. The search is a magnifier button at
  every width: a press opens the field in its place (or over the bar where the bar has no room for it), Escape or
  leaving it empty folds it back, and its eraser clears the text and keeps it open; without JavaScript the field is
  open as before. Each icon button names itself in a small dark tooltip after a tenth of a second on the pointer or
  the keyboard's focus, never on a touch screen and never over its own open menu; Escape puts the tooltips away. The
  sentence under the bar ("16 courses for ...") leaves the screen, its number now on the bar, and is still read to
  screen readers; it stays visible where it says how the results are spread across the areas, beside "See all as a
  list". The Filters panel ends with "Clear filters" and "Show 16" (the bar's count), which closes the panel. On a
  phone the view buttons stay on the bar instead of moving into the Organise menu.
- **The category showcase's filter bar wears the fleet Design System's measures** (2026100618). Its controls sit 8px
  apart. The scope ("All", "My courses" and the others) is a segmented control: 32px cells at 0.875rem on a grey
  platter with 12px corners, the chosen cell raised in white at weight 600 with no border, its count quiet. The star,
  Filters, Organise, the view switch and the managers' menu keep their own 1px line and white ground but take 8px
  corners, a light grey on hover and, pressed or open, the brand colour's pale tint with its edge and ink. The Filters
  badge is a 16px counter at 0.75rem / 700, 4px off the button's corner where the button is an icon. The Filters
  panel has 12px corners and 12px of padding on white, with a popover's shadow, and the phone's bottom sheet 16px
  corners. Its options and the quick date options are 28px rectangles at 0.8125rem / 500, no longer pills; the chosen
  one takes the brand colour's tint, edge and ink instead of a solid fill, and a group's options wrap onto further
  lines instead of scrolling sideways. The date boxes are as tall as those options. The chips under the line are
  28px rectangles in the same brand tint, their cross 12px, and the row wraps instead of scrolling; "Clear all" is
  0.8125rem / 600, underlined, in the body ink. On a phone every control keeps its 44px.
- **A trail draws Font Awesome's route, on the course card and in the calendar** (2026100617). A trail's card in the
  showcase tags its kind ("Trail") with the route, no longer with the course's graduation cap; a course keeps the cap
  and an event the calendar day. The card's icon now comes from the server with its label, so the cards a page loads
  as the reader scrolls or filters draw the same icon as the first page (the rows services return it as `kindicon`).
  The Trilhas view's trail picker and the trail popover's position line draw the same route glyph, 14px in the 16px
  box the hand-drawn icon had.
- **A course card's state label is a rectangle with an edge, its icon the size of its words** (2026100616). The
  label under a card's title ("Enrolled", "Open for enrolment", "Hidden from students" and the other states) and its
  copy on the course dialogue's cover are 6px rectangles, 2px 8px at 0.75rem / 600, with a 1px edge in the state's
  colour in both colour modes, no longer pills; the icon inside is the words' size, in their ink, 4px from them.
  "Completed" keeps the rectangle and its check, with a green edge. The dialogue's copy of the label is the card's own
  size, no longer larger. A card's kind on its cover ("Course", "Event") stays a pill, its icon 4px from the word,
  2px 8px. A receding card in the filter line's preview greys its label's edge with its fill. The course dialogue's
  "Continue course" button draws an arrow like its other actions, no longer a triangle: a direction is an arrow or a
  chevron, never a caret.
- **Small labels read in sentence case, and status labels are rectangles with an edge** (2026100615). No stylesheet
  of the theme sets text in capitals any more: the filter groups' names, the category hero's trail, the course
  dialogue's kicker and facts, the competency pages' headings, the drawer's labels, the landing page's kicker and
  facts, the profile's field labels, the calendar's weekday names, the focus bar's course line and the contrast
  panel's caption read as their strings are written, without letter-spacing; the small labels among them are
  0.75rem at weight 600. The labels that state something - a competency's rating, core's proficiency badges, the
  course notice's chips, an event's kind, a learning step's state and hours, an enrolment deadline, the contrast
  panel's verdict and standard, and the reading bar's activity status - are 6px rectangles at 0.75rem with a 1px
  edge in their tone, no longer pills; the course notice's chips drop their dot. Where a tone had no edge the theme mixes its ink into its ground at 30%, in both colour modes; the
  current Trilhas step's label and the landing page's current step take a rim that differs from their fill, the
  contrast panel's neutral tone takes Bootstrap's secondary border (the page's line did not show on it), and the
  landing page's deadline label takes the pending state's colours, which now follow the dark mode. A course card's
  kind on its cover stays a pill.
- **A ratchet holds the theme's SCSS to the fleet Design System's scales** (tests only; no version change).
  `tests/local/scale_ratchet_test.php` reads every sheet of `scss/` and records today's off-scale uses per sheet and
  value: 128 font sizes, 10 weights, 235 spaces, 20 radii and 28 durations off the scales, 17 `text-transform:
  uppercase` (rule 3, sentence case) and 55 pill radii (rule 2, no pill on a control). The counts are exact, so a new
  use fails and so does one brought onto the scale until its count is lowered in the same change; a new sheet fails
  until it is named. The scales are block_compass's constants, unchanged. Eight new mutation gates (`ds_scale_*`).
- **The theme declares the fleet Design System's scales, and buttons take Moodle's own 8px corners.** Ten new
  family tokens, on the same three roots and in both colour modes as the others: `--dimensions-control-line` (the
  border of an outlined control, Bootstrap's gray-500), `--dimensions-focus-width` (the ring's 3px),
  `--dimensions-radius-xs` to `-xl` (4, 6, 8, 12 and 16px) and `--dimensions-elevation-sm`, `-md` and `-lg` (the
  theme's navy-tinted shadows; black on the dark page, with the same offsets and blurs). No component of the theme
  reads them yet. The six `--dimensions-state-*-edge` tokens are no longer their pill's own ground: each is a line
  that shows around it, darker on the light page and lighter on the dark one, mixed from the pill's ink and ground
  at 30 % (the solid "enrolled" fill takes the palette's next stop), so a status label drawing its 1px edge has one;
  under the theme only local_dimensions' locked-card disc draws it today. Bootstrap's `$border-radius` moves from 6px
  to 8px, Boost's value, so buttons, form fields and every other control drawn at the default radius are two pixels
  rounder (2026100614).
- **block_compass's crests cost the same for one course or a batch of 24.** The theme's answer to the block's course
  crests hook read each course's category context on its own, through Moodle's `can_view_course_info()`: one
  database statement per category of every batch, on every first paint (`get_attention`) and every card batch
  (`get_card_details`), 6 to 24 extra reads a call. The answer's one course statement now brings those contexts
  too, so the hook costs the same few statements whatever the number of courses and categories (four, two more
  when local_unlistedcourses has an unlisted course among them to decide), and answers exactly as before
  (2026100613).
- **A trail gets its kind in block_compass, as an event does.** The theme's answer to the block's course kinds hook
  named the course and the event models only, so a trail drew no kind in the All courses view and was counted as a
  course in the open-for-enrolment line. It now names the trail model too (`trail` / `trilha`), after course and
  event: the line reads "6 courses, 4 events and 2 trails start by ...", and a trail's row carries the Trail pill
  (2026100612).
- **A profile no longer names a course local_unlistedcourses withholds from the reader.** Moodle's "Course
  profiles" list on `user/profile.php` and `user/view.php` named every course of the profile's owner, with a link, to
  anybody who may open the profile. The theme now builds that list again from Moodle's own query with the plugin's
  listing rule applied before the "View more" cut, and prints it in place of Moodle's whenever Moodle's names a
  withheld course; a list with no course left is not printed, and a profile naming nothing withheld is printed as
  Moodle built it. Costs one statement and the plugin's batch read per profile page. Not covered, because no
  renderer draws them: the navigation tree's *Courses* branch under a person, the forum posts, notes and grade
  overview pages of a person, global search, and the web services.
- The category showcase's stylesheet drops three rules keyed on `body.drawer-open-left`, a class no script of Boost
  5.3 or Boost Union sets: a drawers layout marks an open drawer on `#page` instead. Nothing on the page moves. Its
  comments now say how Moodle 5.3.1 lays out the page beside an open side drawer.
- **The first page after a cohort change keeps the chosen look, with Boost Union's purge flag fix too.** Boost Union
  2026100501 clears its flavour purge flag itself, after the one purge it still does on the first page that flag is
  seen; that purge runs after the theme wrote the choice, so the theme keeps clearing the flag first. A new test
  draws that first page through a real header, and the test that waited for Boost Union to clear the flag, red now
  that it does, is gone.
- **A course core hides gets the ghost page, as a missing or unlisted course does.** For a logged-in reader, the
  landing page, `/enrol/index.php` and `/course/info.php` answered a hidden course the reader may not see, or one in a
  category whose listing the reader may not view, with core's "This course is currently unavailable", where a missing id
  and an unlisted course get the "not available" page: the two answers told which ids hold a course. Both now get the
  ghost page. A site without local_unlistedcourses keeps core's answers.
- **A listing request keeps only the site's filter fields, however it is built.** The two listing services refused a
  field outside the filter setting, but the request itself took any field id, and the listing narrows by whatever it is
  given. The request now drops a field that is not one of the showcase's filters, or a value none of its options has,
  so no future caller can narrow by a custom field the reader is not shown.
- **Emptying a look's cohort spares whoever chose the look again.** A long emptying, run after a look left the list,
  removed everyone it found at the start; a look offered again in the meantime lost the people who had chosen it until
  the daily reconcile. Each person is now settled under their own lock, from their recorded choice.
- **The showcase remembers twenty categories however many filters each holds.** The remembered state's cap rose from
  1,333 to 4,096 bytes: twenty entries with every filter set came to about 2,300 bytes, so only eleven were kept.
- The public calendar judges whether an event course is over against one instant per answer, as the logged-in calendar
  does.

- **The flavour stylesheets are no longer recompiled by a cron machine that lacks the files.** The compiled file of
  a flavour lives in each machine's local cache directory, and only `core/postprocessedcss` is shared, so a cron
  container started anew for each run found every file missing and compiled every flavour, in each direction, every
  minute, holding the theme's lock all web servers share. Each sheet the theme compiles now starts with a comment
  naming the theme revisions it was compiled at; a machine without the file writes it from the shared cache when that
  comment names the current revisions, in the task's own process, with no child process and no compile. A sheet Boost
  Union compiled itself, or one from before a theme build, is compiled again, as before. The command-line builder's
  new exit status 6 says a sheet was written from the shared cache.

- **The image fields' crop dialog offers a choice of aspect ratios, the ideal one recommended.** With tool_imagepicker
  2026111101 or later, a badge offers 1:1 (recommended) or a free crop; the background image 16:9 (recommended), 21:9,
  4:3 or free; the card cover 16:9 (recommended), 2:1, 4:3 or free. The recommendations follow the boxes measured on
  the page: the poster that shows a card cover runs from 1.30 to 2.13 times as wide as it is high across window widths,
  and the background image is also the category's 1200 x 630 link preview. The share picture keeps its one fixed shape.
  An older picker gets no ratio at all, so a field meant to be free is never locked. **Core's course image** (the course
  settings' *Course image*) is the picker too, with 2:1 recommended (16:9, 4:3 or free offered) and at most
  1600 x 900: it covers course cards 2.4 to 3.1 times as wide as they are high, a trail step's 1.6 and the 1.91 of the
  course's link preview. A site that allows more than one course image, or a type that is not a web image, keeps core's
  field (2026100609).

- **Image fields crop with tool_imagepicker where it is installed.** The landing page's share picture and four badges
  (customfield_picture's fields in the course settings) and the category editor's background image, card cover and
  three badges are the image picker's element: one web image with a crop dialog, under the same name and draft area,
  with the field's own limit and types. The share picture is cropped to the 1200 x 630 shape of a link preview and
  stored at that size; a badge at most 400 x 400, the background image 1920 x 1080 and the card cover 1280 x 600. The
  plugin stays optional and is asked for by class name: without it the fields are core's file manager, as before. The
  background image's help says it is also the category's shared-link picture, cut from its centre to 1200 x 630 and
  sent under 600 KB, the most WhatsApp accepts (2026100608).

- **Boost Union's page background image works under Dimensions.** With the theme's SCSS inheritance left at its default
  (*Inherit*), the image set in Boost Union's *Look > Page > Background image* never reached this theme's stylesheet:
  Boost prints it from the active theme's own setting, and Boost Union's copy for its child themes asks the page,
  which the stylesheet's compile does not have. The theme now prints it from Boost Union's setting. The category
  showcase and the full-width landing page keep Boost's page ground, as every other page does, so they cover the image
  instead of laying their text over it (2026100607).

- **The calendar no longer jumps on its first paint.** The placeholder drawn while the calendar loads was shorter
  than the calendar: its toolbar left out the rows' margins (24 px in both views), and the week view's was a fixed
  28rem where the drawn week follows the window's height. It now takes the drawn calendar's height in the month and
  the week, at every window height (2026100606).

- **The comment audit's improvements, and code left behind removed** (2026100605).
  - *Guest home page.* On a site whose home page is a URL and whose Dashboard is not the home page (the 5.3
    default), a guest left on the "site home page" option no longer loops between the site root and `/my/`: core's own
    URL home page applies.
  - *Category showcase.* A filter address naming a custom-field value no option has (a mistyped link, or one shared
    before the option was deleted) no longer empties the listing with no chip to undo it: the value is ignored. A
    course card whose category the reader must not discover drops the screen reader's "Course category" label with
    the name. The hero's active tab text follows the brand colour, like the call to action.
  - *Calendar.* A visitor's answer no longer carries an event course whose course row was deleted mid-request; the
    agenda links only to http(s) addresses, as the upcoming block does; a trail step's completion time is 0 for a step
    that is not done.
  - *Smaller fixes.* An Alt-modified press on a Look item is no longer intercepted; the category page builds its
    selectors with `CSS.escape()` and runs its progress batch timer only while cards wait for progress; the hex colour
    fields of the category editor use tabular figures.
  - *Removed.* `band::wanted()`, three landing field helpers only tests called (`add_hybrid_option()`,
    `place_format_fields()`, `retire_public_field()`) and the retired field's constant, the calendar's unused
    `openableDay` export, and five CSS rules and custom properties nothing emitted or read.
  - Four more copies of core's course renderer are tracked by `upstream_test`; the trails web service's description
    names the view "Trails".

- **Six defects the comment audit found, fixed** (2026100604).
  - *Focus mode default for new courses.* The queued task now reconciles the field with the setting as it stands when
    it runs, so flipping the setting back before cron no longer writes the stale value, and a refused provisioning
    lock queues a retrying task instead of dropping the change.
  - *Landing page.* A logged-in user asking for a course id that does not exist gets the same unavailable-course
    redirect as for a course withheld from them, so signed-in users can no longer tell which course ids exist.
  - *Category showcase, state sort off.* The page lists to a viewer with staff standing at a course the courses of a
    category local_unlistedcourses withholds, as the state-sorted page does, and a search reaches the viewer's own
    courses past the first fifty in a withheld category.
  - *Look cohorts.* A look cohort queued for emptying (more than 500 members) is not emptied by the adhoc task when the
    administrator offered the look again before cron ran it.
  - *Calendar.* Back and Forward adopt the filter state the address names, so the toolbar and the next change start
    from what the grid shows instead of snapping back.
  - *Category showcase colours.* The text on the call-to-action fill (checked chips, quick options, count badges,
    calendar ends, poster buttons) is derived from the site's primary colour, so a light brand colour gets dark text
    instead of white below 4.5:1.

- **Comments say what the code does.** A review of every comment in the shipped code (PHP, JavaScript, templates,
  stylesheets) against the code it describes: 211 comments that no longer matched were corrected, and history,
  measurements and notes about the development environment were taken out. No code changed; the JavaScript builds
  were rebuilt because they carry the source text (2026100603).

- **The login page is Boost Union's.** The theme's own login page (the institutional panel, the two ways in, the
  local identity provider marks and the reset hint), retired once auth_loginsteps took over the sign-in, is removed
  with its *Login page* tab: the login page, its arrangement and every login setting are Boost Union's again, on
  every site. The upgrade deletes the six settings (`loginpage`, `loginpanelkicker`, `loginpaneltitle`,
  `loginpaneltext`, `loginpanelshowmonitoring`, `loginpanelfoot`); the guest home page moves to *General settings*.
  auth_loginsteps' shell still carries the second factor and the privileged session while it is the site's door
  (2026100602).

- **On a landing page, `[relatedcourses]` takes the band's place after both columns.** A shortcode written in the
  course's own summary or sections was drawn inside the description column. The page now draws the first one in the
  related courses band's place, below the description and the enrolment card, instead of the automatic band (with
  the notice for an editor of what it does not find), and leaves a section or a summary that held only the shortcode
  out. A shortcode in any other text (a label, another course's page) is drawn where it is written.

- **Calendar: the Trails view is a site setting, and a trail's line opens it.** *Trails view* (`calendartrails`, under
  the calendar's settings, on by default) offers the view beside Month and Week; off, the view switch shows Month and
  Week only, an address naming the view opens the month, and course landing pages offer no "Ver no calendário" link.
  On the desktop timeline, a press on a trail's span (the line of its whole period) or on its end's diamond folds and
  unfolds its courses as the chevron does, with a hit area taller than the line (2026100601).

- **The cover video size setting keeps its default on a site with a small upload limit.** Core's upload sizes leave
  out every size at or above the site's limit, so under 20 MB the 20 MB default was no choice at all: the install
  never stored it, and *Cover video size limit* stayed among the new settings on every upgrade. The limit in force is
  now always one of the choices; the site's own limit still applies on top of it.

- **The related courses band keeps its cards inside a landing page section.** The panel of the audience, programme
  and certification sections draws the editor's bullet lists as a checklist, and its rules reached the band's own list
  too, so `[relatedcourses]` in a section drew a check beside each card. The checklist now leaves that list alone.

- **A public landing page cleans its text sections before the text filters.** The audience, programme and
  certification sections of a public course were cleaned after the filters had run, which stripped what a filter adds:
  the `[relatedcourses]` shortcode drew its band without covers, sections or data attributes there. They are now read
  with the cleaning forced inside `format_text()`, where Moodle cleans every text, before its filters; an editor's
  trusted HTML is still cleaned for every visitor.

- **Related contents, stage R3: the `[relatedcourses]` shortcode** (docs/related/PLAN.md). With filter_shortcodes, the
  shortcode draws the landing page's related courses band in any text the theme draws (a page, a label, a category
  description): by default for the course the text belongs to, or for `course="short name"`, or in manual mode over
  `framework` and `competencies` ID numbers (in a course, only those linked to it), with `match="all"` and `limit`.
  Each reader sees only what the band would show them. It draws nothing on a page another theme draws, while
  competencies are off, inside another shortcode's band, past four shortcodes a request, or for a reference the site
  does not have, of which an editor of the text's course or category is told. A recommendation in Boost Union's
  overview says when filter_shortcodes is missing or off. The landing page's band and the shortcode draw one partial,
  `related_band` (2026100600).

- **Related contents, stage R2: manual mode on the landing page** (docs/related/PLAN.md). The *Related courses* field
  gains a third line, Manual: the band then relates by the competencies an editor chose among the course's own (for a
  trail, the trail's and its courses'), the courses covering more of them first, and draws nothing while none is
  chosen. The choice is kept in a new course field, *Competencies for related courses* (`dimensions_relatedpairs`),
  as framework and competency ID number pairs so it survives a backup; the course settings form shows an autocomplete
  of the course's competencies in its place, only while Manual is chosen. A competency unlinked from the course later
  drops out of the band by itself. The upgrade appends the line and creates the field (2026100599).

- **Course cards, stage C4: the trail popover.** The Trilhas view's step popover is the course card's dialog: a 96px
  cover with the step's course image (its own, else the theme's cover in its category's colour or Boost Union's
  fallback image), the category over the title, the dates as the meta line, "Course n of N · trail" on a quiet ground
  with the trail's icon, the state pill, core's reason for a locked step, and the actions on the right. The close
  button is the course dialogue's dark disc at 32px on the cover, darker on hover and ringed on keyboard focus; Escape,
  Tab past the last control and a press outside still close it and return the focus to the bar. A completed step wears
  the green "Completed" seal and a green base on its cover, and its main action reads "Review"; the calendar's own
  buttons stay. No progress bar: the trails service computes no percentage per step. With Boost Union's card images
  off the popover draws no cover, keeps a top edge in the category's colour (green when completed), and puts the
  category and the standard close button in a row. `theme_dimensions_get_calendar_trails` answers each step's `image`
  (a URL or a data URI), read in one batch for the whole answer. The calendar page sets its context before its
  answers, since the trails' answer reads Boost Union's settings through the page's theme. The popover's date line
  wraps instead of cutting its source short. Seventeen mutation gates (2026100598).

- **Course cards, stage C3: the showcase's behaviour.** A visitor's card draws one button, "Learn more", to the
  course's landing page, in the flat list and the panel; "More information" is a signed-in reader's, since its
  dialogue is never armed for a visitor, and a course without a landing page has no button. The panel's heading loses
  its "Courses in the area" line (the `category_panel_eyebrow` string goes), and its category link is underlined on
  hover and keyboard focus only, in dark mode too. An enrolled card shows its progress on a line of its own under the
  state pill: a bar and the percentage in tabular figures, announced as a progress bar; a course without completion
  tracking shows none, and Boost Union's "Show course progress" set to No removes the row. A course the reader has
  completed trades the bar for a green "Completed" seal, a green base on its cover and "Review" as its main action,
  and keeps them with the progress row off. `theme_dimensions_get_card_details` answers `completed` (the reader's
  course completion, one statement per batch) and `progresspct`; the rows services' card carries `hasdetails`,
  `hasprogress` and `done`. Seventeen mutation gates (2026100597).

- **Course cards, stage C2: the card's look.** The theme declares the course card's 30 family tokens
  (`--dimensions-card-*`, light and dark, listed in `docs/tokens.md`), and the showcase's card paints through its own
  readers of them. The whole card is one link and one hover: the title's link covers a card the reader can open, its
  buttons and star stay pressable over it, the hover is a larger shadow and the title underlined, nothing moves, and
  the keyboard ring is drawn around the whole card. "More information" is Bootstrap's outlined secondary button. The
  kind, the date tile and the category are in sentence case, the crests are 56 x 62 at every width, and a card
  Boost Union draws without its cover (or a row without its thumbnail) keeps an edge in its category's colour, with
  the kind, the crests and the star in a row at the top of the card. The grouped panel draws the flat list's card
  instead of a smaller restyle of it. In dark mode the title keeps no underline at rest, against core's dark-mode
  underline of the main region's links, and the hover underlines it as in light mode. The rows services' card carries
  three new keys (`band`, `hasband`, `hastop`) (2026100596).

- **Related contents, stage R1: the landing page's band** (docs/related/PLAN.md). A landing page ends with the
  courses related to its course through their competencies, in the order and for the readers R0's reader decides,
  and draws nothing, heading included, when there is none. A trail's page reads the trail's and its courses'
  competencies and never lists its own courses. A new course field, *Related courses* (`dimensions_related`:
  Automatic, Off; empty reads as Automatic), turns the band off per course; the setting
  `theme_dimensions/relatedcount` (4 by default, 1 to 12) caps it. The upgrade creates the field (2026100595).
  `docs/related/demo/seed.php` seeds a demonstration category on a development stack.

- **The landing page banner can run full width** (setting `landingheroformat` on the *Course landing page* tab). In the
  content column, the default, the banner stays the card it was. Full width, it is drawn as the page header, from edge
  to edge under the navbar, with the category showcase hero's geometry: its text keeps the column's edges, the course
  image is shown whole under the brand colour at the category hero's default overlay (78%), the chamfer sits at the
  window's lower left and the kicker takes the category eyebrow's bar. One choice for the whole site, the public page
  included; the page and the header read one export of the page (2026100594). Nine mutation gates.

- **Course cards, stage C1: Boost Union's course overview settings and the cover of a course without an image.** A
  course with no image of its own now shows its category's cover on the showcase's cards instead of the fixed navy:
  an SVG in the category's colour (inherited from the nearest category with one, else the site's brand colour) under
  the cover gradient, which the theme's renderer also answers to every page that asks core for a course's generated
  image. Boost Union's "Course image source" with an uploaded fallback image shows that image instead; "Show course
  progress" set to No leaves the card details service without a percentage; "Show course images" marks each card
  for the view whose images are unchecked, and draws no media band when both the card and the list view are. The
  rows services' card image may now be a data URI and the card carries four new flags (`showcover`, `showthumb`,
  `showmedia`, `showprogress`). The README explains the three settings (2026100593).

- **Related contents, stage R0: the reader behind them** (docs/related/PLAN.md). `local\related\finder` answers
  which courses relate to a parent through the competencies linked to both: in automatic mode the parent's whole set
  (a trail's with its steps'), ranked by an identical set, then a course whose completion grants a shared competency,
  then overlap; in manual mode competencies named by their framework's and their own idnumbers, ranked by how many a
  course covers. The reader is shown the trail's gate without ghosts: a visitor the public courses, an account what
  the showcase lists to it, less the courses it is enrolled in or has completed. A hidden course is never suggested,
  nor, while context freezing is on, a frozen one (itself or under a frozen category). Every refusal the database
  can tell is a term of the candidates' statement, so courses the reader may not see never fill the head of the
  ranking and empty the block; the gate is still asked of every card. Nothing draws it yet; the landing page band
  (R1) and the `[relatedcourses]` shortcode (R3) will. Constant statements in the number of candidates; 22 mutation
  gates.

- **A site with no Boost Union flavour no longer stalls on "New settings - Dimensions"** (2026100592). Core's
  multi-checkbox setting draws and saves nothing while it has no choice, so "Looks a person may choose"
  (`selectableflavours`) was never stored on such a site, and every visit to the notifications page sent the
  administrator to an upgrade settings page with no field whose Save brought it back. The install now stores the
  setting's empty list, and an upgrade step stores it where it is missing. Found installing the theme on a clean
  5.3 site, its dependencies fetched from the plugins directory.

- **Trail model, T3d follow-up: no calendar link to a trail with nothing to draw.** The landing page's "View in the
  calendar" now also asks which of the trail's courses the Trilhas view would draw for the reader: a learner of a trail
  whose every course is withheld from them (unlisted, with no tie and no way in) was offered a link to an empty view,
  since the view lists such a trail nowhere. One mutation gate.

- **Trail model, stage T3d: who is shown a trail, and folded trails** (2026100591). The calendar's Trilhas view shows a
  trail only to an account enrolled in it or on the way (an enrolment that starts later, an application awaiting a
  decision, a waiting-list place), one that may join it (an open method, guest access, a conditional enrolment, by
  local_unlistedcourses' own answer), any account when the trail is public, and whoever may edit the trail course; a
  suspended or ended enrolment with no way in left hides it. The trail picker follows the same rule, the cap counts the
  trails shown, and the landing page's "View in the calendar" is offered exactly when the view would list the trail,
  by the same gate and rule (no link on a page the listing withholds, such as a trail in an unlisted category).
  The steps keep their rule: a public trail's unlisted course stays hidden from an account with no tie to it. The rule
  reads at most two batches more a page of candidates, whatever the number of trails. With more than one trail the
  timeline opens with every trail folded, and one alone opens; beside the "Trails and courses" heading a toggle expands
  or folds them all; a trail chosen alone opens even if the reader had folded it, and a course pressed in a trail folded
  before its scroll ends opens no popover. Two new strings. Twenty-seven new mutation gates, three retargeted.

- **Trail model, T3c follow-up: a partial first week and the month zoom's cap** (2026100590). By weeks, a first week of
  one or two days (a month that starts just before the viewer's first weekday) is narrower than its label, which spilled
  into the next week: a cell under 2.5rem now draws no text and keeps its line. By months the timeline holds twelve
  months instead of six, so a wide screen is filled; by days and weeks the cap stays six, and a switch down keeps the
  months held until the next load drops the far side. Five mutation gates.

  By months the view now asks the trails service for up to three months in one request (never more than the cap
  leaves room for), appended or prepended, so a wide screen reaches twelve months in four requests instead of eight
  one after another; by days and weeks a load is still one month, and the first paint stays the month and the next.
  The service accepts `months` 1 to 3 (`trails::MONTHS`; `trails::OPENING` is the first paint's two) at the same read
  cost. Eleven mutation gates.

  A course with a start and no end is no longer drawn to the edge of the months held: it is its first 30 days
  (the start day and 29 more), then a quiet "→ no end date" chip after a small gap, at every zoom, so its end reads as
  open; the chip waits for the next month when the 30 days reach the edge. The bar's accessible name and the step's
  popover say "No end date set" in full. An expected completion date still counts as the end; the connectors leave
  the end of the 30 days; the trail's thin line ends there. The phone's agenda is unchanged. Two new strings.

  Ten trails of ten courses cost the statements two do, at one, two and three months: the steps' modinfo is now
  read from the trail courses' records, because past the ten modinfos core keeps in memory get_fast_modinfo() by id
  read each further trail's course again (13 statements against 11 for ten trails). The view keeps one request in
  flight; only a filter change during a load leaves the earlier one to finish, its answer dropped.
- **Trail model, stage T3c: a zoom and the courses' dates in the calendar's Trilhas view** (2026100589),
  `docs/trail/PLAN.md` section 7. The desktop timeline has a zoom, "Days", "Weeks" and "Months", in the filters' row:
  by weeks the header shows the weeks from the viewer's first weekday, a short month over each week's days, today's
  week tinted; by months the band alone names the months. Switching keeps the day at the start of the view; the zoom
  is written to the address (`zoom=week|month`) like the trail, never remembered, and kept by the arrows and the month
  band, which still move a month. A "Today" tag tops today's line at every zoom; a bar too narrow for its name draws
  none (a one-day bar keeps it by days); the connectors, the detour included, narrow with the days and never run
  backwards. Where the months held fit a wide screen (by months), the next ones are loaded up to six. Each course in the trail column says its dates
  under its name ("2–20 Nov 2026", "From 1 Dec 2026", "Until 20 Nov 2026", "No dates"), and its row's accessible name
  carries them. Rows are 56px. New strings: `calendar_trailzoom`, `calendar_trailzoomday`, `calendar_trailzoommonth`,
  `calendar_trailzoomweek`.
- **The landing page's summary opens cut after its third paragraph** (2026100588). A long course summary pushed the
  trail and the programme far down the page; it now ends at its third paragraph in a fade, with a "See more" toggle
  that opens it whole and "See less" that closes it. The page always opens cut and remembers nothing. A paragraph ends
  at a leaf block or a line break, because the editor writes a summary as often one block broken by `<br>` as a run
  of `<p>`; a summary of three paragraphs or fewer shows no toggle, and without JavaScript it is whole. The trail's
  "View in the calendar" no longer touches the card's button above it, and the line joining the trail's courses ends
  in the last course's circle instead of running past it: it is drawn as one segment per course, circle to circle.
  New module `theme_dimensions/landingsummary`, strings `landing_summary_more`, `landing_summary_less`; eight
  mutation gates.
- **Trail model, stage T3b: continuous months in the calendar's Trilhas view** (2026100586), `docs/trail/PLAN.md`
  section 7. The timeline holds the month in view and the next from its first paint (`theme_dimensions_get_calendar_trails`
  takes an optional `months`, 1 or 2), asks for the next month as the scroll nears its end and for the previous one on
  the way back to its start or from the "previous" arrow, keeping the view still, up to six months held. A band above
  the days names each month, its name a button that scrolls to its 1st; the "Dec →" column is gone. The toolbar names
  the months in view ("November – December 2026"), its arrows move a month and "Today" scrolls to today; the address
  follows the month in view. A course in the trail column is a button that scrolls its bar into view and then opens its
  popover; a row and its bar light each other under the mouse. The fold is core's course-section toggle. Consecutive
  courses are joined by grey connectors in the trail's order (an elbow, a drop on an overlap, a detour for one that
  starts earlier), broken by a course with no dates, which says "No dates". Rows are 52px. New strings:
  `calendar_trailmonths`, `calendar_trailnodates`, `calendar_trailshow`; `calendar_trailnext` is gone and
  `calendar_trailsempty` reads "No trail runs in these months."
- **The compact navbar keeps its mode after a resize** (2026100585). Between md and xl the navbar could flip between
  compact and full on every frame once the window was resized (the calendar page at 1089px after 700 and 1300): the
  compact layout gives the primary navigation more room than the full bar where the colour mode menu moves into the
  drawer, so the navigation fitted while compact, the module showed the full bar, which overflowed again. The module
  no longer leaves the compact mode on a split made while compact: the bar stays compact up to the widest width an
  overflow was seen at, and leaves it on a wider window or outside the range. A Behat scenario resizes through narrow,
  wide and medium and asserts the mode holds and the menu button agrees with it; two mutation gates hold the guard.
- **The course dialogue's close button is white on its dark disc again** (2026100585). Core 5.3's Bootstrap (5.3.4)
  reads the close button's filter from `--bs-btn-close-filter`, set by its `btn-close-white()` mixin, and no longer
  declares the `--bs-btn-close-white-filter` the showcase's dialogue read, so its cross was drawn dark on the dark disc
  over the cover. A test reads core's Bootstrap for both names.
- **Audit of 2026-11-04** (2026100583). A logged-in user whom the theme would keep off an unlisted course now gets
  the same "not available" page for a course id or shortname that does not exist (`/enrol/index.php`,
  `/course/info.php`), so the answer no longer tells an unlisted course from no course. The crests answered to
  block_compass's category hook now pass local_unlistedcourses' category discoverability as well as core's
  visibility. Comments no longer point at development notes that do not ship, nor carry decision ids, dates or
  measurements; eleven stylesheets gain the GPL header; Mustache example contexts match their templates. The
  plugins-directory readiness test is back in step with the fleet template, and a new test holds the language
  strings the settings build from a key.
- **Calendar R3b: two fixes from R3's first live look** (2026100582), `docs/calendar/PROPOSAL.md` section 33. A scroller
  arrow at its end is hidden, so it no longer covers the first or the last day's header, and the last column's chip
  ("→ 12 dez.") fits its 76px column instead of ending in an ellipsis.
- **Calendar R3: the mockup's look, and the Trilhas view's days scroller** (2026100581), `docs/calendar/PROPOSAL.md` section 33.
  The Trilhas view on a desktop is the Design canvas's CalTrilhas: a 12px card, a 340px trail column with a fold per
  trail and its "Enrolled · 2 of 5 done" line, numbered steps in their state's colours, days of a fixed 48px with the
  weekday's letter, today as the filled pill and a line down the rows, weekends hatched, the trail's own span, a diamond
  on an expected date, a chip in the "Dec →" column for a step that runs on, and a legend. Only the days scroll, in one
  scroller drawn as block_compass's calendar strip: no scrollbar, round arrows that page by the days in view, a fade on
  a side with more days, and under the grid a map whose thumb is the days in view (a press jumps, the thumb drags);
  it opens with today in view. The trail choice is a button with the trail's icon, "Only mine" a toggle button, and the
  row ends with "1 trail · 5 courses". The step popover has a band in its category's colours, the state as a pill, the
  trail's icon on "Course 3 of 5 · trail", and "View trail" before "Open course". On a phone each trail is a card with
  one progress segment per step, steps with their date, a colour bar and the state's pill, and "Today" with its date.
  Everywhere in the calendar the buttons are the mockup's (36px, 8px round, white on the default border, the primary
  navy), the event types menu has 40px rows and 18px boxes, the side drawer is sectioned under a 20px title, the
  popover is 360px with an 18px title and the description in a quiet box, the panels' fields are 36px, and on a phone
  the arrows are 44px, the view switch spans the row and the filters are pills. New strings: `calendar_trailcountmany`,
  `calendar_trailcountone`, `calendar_trailearlier`, `calendar_trailenrolled`, `calendar_trailheading`,
  `calendar_traillater`, `calendar_trailnotenrolled`, `calendar_trailtoggle`.
- **Calendar R2: the owner's answers to section 26** (2026100580), `docs/calendar/PROPOSAL.md` section 32. The
  visitor's names and locations run core's multilang filter alone while it is on for the site, so a name in two
  languages reads in one, as on the logged-in page. A visitor's window answers at most 200 category events, earliest
  first, and says "There are more events than the calendar shows." past them. Core's "Go to calendar..." no longer
  sits under the theme's upcoming block, which already ends with its "Full calendar". A visitor's public category page
  offers "Calendar" in its hero while the public calendar is on. In dark mode the calendar's cards, bars and times are
  no longer underlined by core's link rule (the description's prose links still are), and the popover names a course
  once: an item with no location says no "Where". The public event courses already followed the course rule (a public
  course in an unlisted category asks for a login): pinned, unchanged.
- **Trilhas view: two layout fixes** (2026100579). The state pill in a step's popover keeps its own width instead of
  stretching across the popover, and on a phone the trail's heading stacks its name over its progress instead of
  running the two together ("Trail0 of 3 completed").
- **Boost Union 5.3 is released** (no version bump). Boost Union published v5.3-r1 on its new `MOODLE_503_STABLE` branch
  and deleted `upgrade-503`, which CI checked out as the parent theme: the 5.3 job now pins `MOODLE_503_STABLE`, and the
  README and CLAUDE.md name that branch. The release differs from the last `upgrade-503` head (143e7497) only in when
  the smart menus kept outside the "More" menu collapse into it (last, instead of never); no file of this theme changes.
- **The calendar's Trilhas view, stage T3** (2026100578), `docs/trail/PLAN.md` section 7. A fourth view, "Trails"
  ("Trilhas"), beside Month, Week and Day, for an account while mod_subcourse is enabled: each trail the showcase would
  list to the account whose period meets the month, its steps under it (section 6's account rule) as bars from start to
  end, a milestone on an expected completion date, a bar that runs on continued in a "next month" column, today marked
  down the rows; a learner's bars carry their states and the trail counts what is done. "Trail" keeps one trail, "Only
  mine" the account's own, the category picker narrows the trail course; the event types and their colours stay out of
  the view. A step opens a popover (its category, "Course 3 of 5 · trail", its dates and where they come from, its state,
  core's availability text when locked, "Open course" and "View trail"); on a phone the view is an agenda with a "Today"
  line. One new service, `theme_dimensions_get_calendar_trails`, whose statements do not grow with the trails. The
  landing page's card gains "View in the calendar" for an account, on the month the trail is in.
- **A trail's next course that has not begun says when it starts** (2026100577), `docs/trail/PLAN.md` section 3. A
  learner's current step whose course starts later reads "Starts on <date>" in place of "In progress", and its line
  counts no days left until it begins; "Continue" still leads to it. The owner's call of 2026-11-03.
- **A trail's progress, stage T2** (2026100576), `docs/trail/PLAN.md` section 3. A learner enrolled in the trail course
  reads each course's state on its card: done (by the activity's completion wherever it tracks one, else by the
  learner's own completion of the referenced course), locked (core's availability, its reason leading the card's line),
  late (its end passed), current (the first open step) or up next. The hero counts the courses done ("2 of 5 courses
  completed") and says when the trail is due, its segments filled by state; the card says "You are enrolled in this
  trail" and continues at the next step's activity ("Continue: <course>", "Continue" on the phone's bar). At most two
  statements, constant in the number of steps. The trail's period no longer ends before a step that opens and never
  closes: such a step leaves it open ("From <first start>"), the owner's rule of 2026-11-03.
- **A trail's landing page, stage T1** (2026100575), `docs/trail/PLAN.md` sections 5 and 6. A course of the Trail model
  says its courses in the hero's glass (how many, their period, one segment each) and draws them in order after the
  summary: numbered cards with the referenced course's cover, category, hours and dates (the activity's expected
  completion date, else the course's own). Who sees which step is `local\trail\display`, as the owner ruled on
  2026-11-02: an account sees what the showcase would list to it (an unlisted course only where it is enrolled or
  may enrol), never a ghost; a visitor of a public trail sees the public courses in full and a listed course as a
  ghost card that names nothing; a step its restriction hides is nobody's. The card adds the number of courses and
  the period. Constant in the number of steps. Progress and "Continuar" are T2; "Ver no calendário" comes with the
  calendar's Trilhas view (T3).
- **Calendar R1d: no desktop flash on a phone's first paint** (2026100574), `docs/calendar/PROPOSAL.md` section 31.6.
  The first render guesses the phone layout from a media query (`max-width: 591px`, the phone width plus the page's
  gutters) instead of waiting for the first measure, so a phone no longer first draws the desktop month and drawer, and
  a `view=day` address opens the Day view at once; the measure of the calendar's frame still decides and replaces the
  guess. The public calendar too. Needs a purge for the ESM build.
- **Calendar R1d: the Day view on a phone** (2026100574), `docs/calendar/PROPOSAL.md` section 31. On a phone (the
  calendar's frame narrower than 576px) the view switch offers Month / Week / Day: the Day view is one day at the full
  width, its name and date in the toolbar's caption, whose arrows and "Today" move it a day at a time; under it the
  drawer's own body (the all-day items, then the whole day's hour column in its scroll box, opened on the earliest item
  or centred on the working hours), an item opening its popover as a bottom sheet, and, while "New event" is offered, the
  "+" button, a double-tap or a touch held on an hour opening core's form at that hour. The address is
  `view=day&day=YYYY-MM-DD` (navigation, never saved); a malformed or out-of-years day shows the month's opening day.
  A desktop never shows a day view: such an address opens the month with that day's drawer, and a phone turned wide
  does the same. The server answers `view=day` with the day's month grid (so the phone's first paint asks for nothing);
  the Day view's arrows ask for one day. The public calendar gets the same. New strings `calendar_nextday`,
  `calendar_prevday`, `calendar_viewday`. No swipe between days. PHPUnit, Jest, two Behat scenarios and new mutation
  gates (R1d block). Needs a purge for the stylesheet and the ESM build.
- **Calendar R1c: the owner's second look** (2026100574), `docs/calendar/PROPOSAL.md` section 30. Fixed a freeze of the week view
  (an endless grid/agenda flip): the week read the width of its own drawer-narrowed box for the phone decision; it now reads
  the frame's alone, and the grids report their height only when it changes (section 30.7). The day drawer's and
  the week's hour column is the whole day (00:00-24:00) in a scroll box of its own, opening on the day's items (or on
  the working hours of an empty day), with no native scrollbar and a fade at an end while it can still scroll there
  (block_compass's calendar strip); this reverses C3's windowed column. "More filters" starts with every model and
  modality checked, as the event types do: unchecking narrows, checking everything again saves "all", and the badge
  counts only what narrows. An event course's popover offers a button named after the course's model ("Event page",
  "Course page", or any other model's own option). The event types' colours are settings on the Calendar tab (one
  hexadecimal picker per type, defaulting to today's colours), from which the stylesheet derives a fill and a text
  colour readable in both colour modes; the calendar page, its blocks and the public calendar follow. New strings
  `calendar_eventpage`, `calendar_hoursbox`, `calendar_modelpage`, `calendarcolours(_desc)` and
  `calendarcolour<type>(_desc)` for the nine types (and `calendarcolourpicker`). The colour setting is drawn as a hex
  field behind a clickable swatch that opens the browser's own colour input (a Mustache template, `amd/src/keycolour.js`),
  not core's gradient picker; the validation is unchanged. PHPUnit, Jest, Behat and new mutation gates (R1c block). Needs an
  upgrade for the settings' defaults and a purge for the stylesheet.
  The day drawer beside the grid is never taller than the grid (nor than the viewport): the grids' observer writes the
  grid's height to the calendar, which renders it on the frame as a style prop it owns (`--dim-cal-gridheight`, so a re-render never drops it) and the drawer's cap takes the smaller of the two (section 30.7). The hour box re-places its opening's position when that
  height arrives after the first placing (an empty day opened by the address ends centred), until the reader's first
  wheel, touch or key on the box.
- **The landing page in the brand's colour, its sections in a panel, and a way in for managers** (2026100572).
  The hero, the section titles and the checks are drawn in the theme's primary colour (Boost Union's brandcolor, or the
  flavour's): a colour on whose lightest stop white text reads under 4.5:1 is shaded in 4% steps until it does,
  instead of falling back to the design system's navy (Boost's default blue moves one step). The summary and a new
  panel take the hero's inline padding, so every text starts where the course title does (2.5rem from md up, 1.75rem
  on a phone); the sections after the summary (target audience, programme, certification) share that panel, in a soft
  border of the brand colour, with bullet lists drawn as a checklist (a check in the brand's ink; lifted to read on
  the dark card in the dark mode). A reader who manages the course without an enrolment (core's
  `moodle/course:view` or `moodle/course:update`, and let in by `can_access_course()`) gets "Access the course" (or
  "Access the event") under the enrolment, with a note that only managers see it. Links and buttons keep Boost
  Union's `linkcolor` and `buttonbrandcolor`. New strings `landing_manage_course`, `landing_manage_event`,
  `landing_managenote_course`, `landing_managenote_event`. PHPUnit, a Behat smoke and mutation gates
  (`landing_ink_dark`, `landing_panel_ink`, `landing_panel_wrap`, `landing_manage_*`; `landing_ground_floor` and
  `landing_ground_brand` rewritten).
- **The course landing page carries no block region and no course index** (2026100571). Both entries of the page,
  the public page a visitor is served and the page a logged-in reader gets, draw no block, no block drawer or toggle,
  no "Add a block" button in edit mode and no course index drawer, decided on the server in `request::handle()`: the
  calendar's mechanism (no block loaded, block editing locked), now one helper both pages call
  (`local\blockless::apply()`), and core's own switch for the index (`$PAGE->set_show_course_index(false)`, the first
  thing `core_course_drawer()` reads). The guest entry's interstitial needed nothing: the embedded layout draws fake
  blocks alone and no drawer. PHPUnit (`request_drawers_test`, each case against a control page left to core), a
  Behat smoke (the course page as the control) and mutation gates (`landing_blocks_wired`,
  `landing_courseindex_shown`, `cal_r1b_blocks_wired`; `cal_r1b_blocks_shown` and `cal_r1b_blocks_unlocked` moved to
  the shared helper).
- **The Trail page model, stage T0** (2026100569), `docs/trail/PLAN.md`. The page model select gains a third line,
  *Trail* (`landingfields::MODEL_TRAIL`), appended by the branch's first upgrade step on a site provisioned with two
  lines (`landingfields::add_trail_option()`). A trail's steps are its Subcourse activities, read by one reader for
  the landing page and the calendar (`local\trail\trail`, `local\trail\step`): course order, the window from the
  referenced course's start date to the activity's expected completion date or the course's end date, one statement
  for the references of any number of trails. mod_subcourse is optional: without it the Trail line is left out of the
  course form, the default for new courses and the calendar's model filter. The showcase's cards tag a trail as one.
  Nothing draws a trail yet (T1).
- **Calendar R1b: the category events you create, and the first paint** (2026100568),
  `docs/calendar/PROPOSAL.md` section 29. The site view's categories include every category where the viewer may
  create category events (core's form asks `moodle/category:manage` with doanything; core's view asks it without, so
  an administrator with no role in a category never saw the events they created). Core's `calendar_categories` session
  cache is no longer read by the theme (it holds core's narrower answer). The calendar page no longer flashes the
  no-JavaScript list before the grid: under core's `body.jsenabled` the server's layer is replaced by a placeholder
  with the grid's footprint until the client marks the root `dim-cal--mounted`, and the list comes back by itself
  after four seconds if the client never mounts. The gap between the navbar and the calendar's title is halved (83px to
  41px at 1440x900, measured, section 29.3), and the page carries no block region, block drawer or "Add a block" button
  (section 29.4: no block loaded, block editing locked, on both the account and the visitor page).
  PHPUnit, Jest and new mutation gates (R1b block).
- **The calendar after the owner's review of 2026-11-02** (2026100567), round R1 of `docs/calendar/PROPOSAL.md` (sections 27-28).
  The "Classic calendar" links are gone, with the `classic=1` marker and its session flag: every view of core's
  `calendar/view.php` now leads a real account to the theme's page (the day view to that day's drawer, a course
  calendar to the course's category when the reader may open the course). Core's iCal feed
  (`calendar/export_execute.php`) is answered by the theme's copy of it (`local\calendar\ical`, tracked by a whole-file
  snapshot) under the same setting, which leaves out the events of the categories the page withholds. The page takes
  the whole width; weekends carry a hatch; the day drawer holds still beside the grid under the navbar (it sat above
  the viewport when a day of the lower weeks was opened); the event types are one dropdown of checkboxes; "Clear
  filters" moved to the toolbar and resets the types, the filters and the category scope; a click anywhere on a day
  opens it (the day under the mouse is marked), and a double-click on a day or an hour opens core's form where "New
  event" is offered; a personal event's popover offers no "Open" to the
  Dashboard; an event course's popover opens with its cover and a date tile. The three calendar settings moved to
  their own "Calendar" tab. New strings `calendar_eventtypes*`, `calendar_selectall`, `calendartab`; strings
  `calendar_classic` and `calendar_classicday` removed. PHPUnit, Jest, Behat and new mutation gates (R1 block).
- **Behat beside tool_mulib**: `tests/behat/blacklist.json` keeps tool_mulib's file upload context out of the
  theme's suite, whose upload steps it would define a second time (every scenario failed before its first step on a
  site with tool_mulib 5.3 installed). Tests only; no version change.
- **tool_courserating's ratings on the showcase** (2026100566), stage R1 of `docs/vitrine-ratings/PROPOSAL.md`
  (card variant A, the dialogue's rating block, decision 4). The plugin stays optional, asked by class name: absent,
  or rating no course anywhere, nothing of it is read. Present, the page reads its summary table once, over the page's
  ids (`cards::ratings()`: `ratingmode <> RATEBY_NOONE AND cntall > 0`, the plugin's own rule for showing a rating),
  and a rated card opens its meta line with an amber star, the average to one decimal in the reader's language and the
  count, with one sentence for a screen reader; on both shells, as the plugin shows a rating to whoever may see the
  course listed. The rows answers gain `rating` and `hasrating`. For an account, `theme_dimensions_get_course_dialogue`
  also returns the course's rating block (the average, five stars, the count, the distribution as `<progress>` rows,
  and, where the plugin lets the viewer read reviews, its own trigger of its reviews popup, on whose press the
  theme's dialogue closes). New token `--dim-ds-accent-rating`, derived from the palette (3.9:1 on the white card,
  3:1 on a dark surface). New strings `category_rating_*`. tool_courserating joins `ci.yml`'s
  `plugin-dependencies` (`MOODLE_405_STABLE`, which supports 5.3). PHPUnit, Behat (a rated course on the card and in
  the dialogue) and new mutation gates.
- **The showcase card's "More information" is a link, and its dialogue is fetched when it opens** (2026100565), stage
  L2 of `docs/vitrine-ratings/PROPOSAL.md` (decisions V1, open at once, buttons on the card). The card no longer
  draws its details panel nor an inert copy of its dialogue: "More information" links to the card's own page (the
  course, the landing page or the enrolment page; no link where the card has none), which is the whole of it without
  JavaScript, for the guest and for a visitor. For a real account `categorycoursemodal` opens the dialogue at once
  with the cover, the pill, the title and the two buttons the card holds (the page's decision, written onto the
  link), shows a skeleton, and fills it from the new account-only web service `theme_dimensions_get_course_dialogue`
  (one course per call; the excerpt, the facts, the programme; the guest refused before any lookup, discoverability
  as `enrichment::details()` asks it, one refusal for every miss). The request starts on intent (180 ms of pointer or
  focus on the link) and each answer is kept for the page's life; a failure keeps the header and the buttons and
  says so in one sentence. The page no longer reads the course contacts, the summary, the venue or the programme,
  and the rows answers lose `detailsid`, `excerpt`, `facts`, `learn` and `learnlabel`. The visitor's page no longer
  loads the dialogue's module. New string `category_modal_failed`. PHPUnit (a new service test), Jest, Behat (the
  dialogue scenario and a no-JavaScript link scenario), 12 new mutation gates, 3 retired.
- **The category showcase card has no hover peek** (2026100564), stage L1 of `docs/vitrine-ratings/PROPOSAL.md`. The
  copy of the card's details panel that opened beside a card after 180 ms of hover is gone, with its timer, its
  styles and the `dim-card--peeking` class. The "More information" disclosure and the course dialogue are
  unchanged, and the cover film keeps its own 180 ms intent delay. Jest and the source tests no longer pin the
  peek; the `js_mini_no_peek` gate keeps its name and now guards the observer.
- **Create, edit, delete and move events from the theme's calendar** (2026100563), stage C5 of
  `docs/calendar/PROPOSAL.md`. Everything stays core's: "New event" opens core's event form (in the toolbar, and in
  the drawer for its day), shown where core's month view shows it (`calendar_user_can_add_event()`); the popover's
  Edit and Delete appear for the events core's exporter marks editable and deletable, Delete through core's own
  confirmation; an event core marks draggable moves to another day by drag on the month grid and the week's all-day
  strip, through `core_calendar_update_event_start_day`, inside core's own limits. The page refreshes its window
  after each change. An iCal link to core's export appears where core's calendar footer offers it. The public
  calendar has none of it. The week's history step now falls back to the week the server would show.
  PHPUnit (every flag checked against core's own month export), Jest, Behat, 40 mutation gates.
- **The calendar's week view** (2026100562), stage C4 of `docs/calendar/PROPOSAL.md` (decision D4). The view switch
  offers Month and Week; `view=week` and `week=YYYY-MM-DD` travel in the address as navigation, never as saved state,
  and any real day names the week holding it on the viewer's first weekday. The week is seven day columns with an
  all-day strip (multi-day bars, event courses), an hour body laid out like the drawer's (overlapping events side by
  side, windowed to the week's items, no inner scroll) and a line at now; on a phone it is a seven-day agenda. The
  public calendar has it too. A list in the address (`?month[]=`, `?view[]=`, `?model[][]=` and the rest) is now
  dropped like any value outside its vocabulary instead of answering an error page, on the page and in the saved
  state. Four mutation gates that no longer matched their code are re-pointed. PHPUnit, Jest, two Behat scenarios,
  42 mutation gates.
- **A public calendar of public categories** (2026100561), stage CV of `docs/calendar/PROPOSAL.md`. With the new
  setting `theme_dimensions/calendarpublic` (off by default) a visitor who is not logged in opens the theme's calendar
  page in a visitor mode: the category events of categories local_unlistedcourses serves anonymously (every ancestor
  visible, none unlisted) and the public event courses, whose "Inscrever-se" leads to the public landing page.
  Descriptions travel as plain text; no creator, participant or image is answered. A new service,
  `theme_dimensions_get_public_calendar_range`, answers the month through `service-nologin.php` in the order of the
  showcase's visitor service: it refuses a session (the guest included), a cache key and a second call, and speaks
  the language it is sent. The page is `noindex` unless the site is open to search engines. PHPUnit, Jest, Behat as
  a visitor, 57 mutation gates.
- **Core's calendar blocks drawn with the theme's calendar** (2026100560), stage C3b of `docs/calendar/PROPOSAL.md`.
  `theme_dimensions\output\core_calendar_renderer` replaces the content of `block_calendar_month` (a mini month with
  dots per key; a day opens the page's drawer, the arrows move the month in place through the range service) and
  `block_calendar_upcoming` (the next events by core's own lookahead and count preferences, event courses included,
  ending in "Full calendar"), drawn by the server from the range classes, so the blocks show only what the page would
  show the reader and work without JavaScript. Core's output stays on a course page, for a visitor or the guest, on a
  non-Gregorian calendar and with the new setting `theme_dimensions/calendarblocks` (on by default) switched off.
  The README says what a renderer cannot reach (the app, the iCal export, block_timeline). PHPUnit, Jest, two Behat
  scenarios, 28 mutation gates.
- **Core's calendar month and day views lead to the theme's calendar page** (2026100559), stage C3r of
  `docs/calendar/PROPOSAL.md` (decision D1). `calendar/view.php?view=month|day` answers a 303 to the page with the same
  month, day (the drawer opens on it) and category, decided in the `after_config` callback before core's view does
  its work. Core keeps its upcoming view, course calendars, visitors and the guest, non-Gregorian calendar types and
  any site whose theme is another one. The page's "Classic calendar" links carry `classic=1`, which keeps that
  account on core's calendar for the session until it opens the page again. A new setting,
  `theme_dimensions/calendarcoreview` (on by default), is the site's way back. PHPUnit, Jest, four Behat scenarios,
  21 mutation gates.
- **The current page's row in the navbar's "More" menu reads on the dark menu** (2026100558). Core's
  `moremenu.scss` paints that row (`.active` or `aria-current`, in the React mount and the legacy markup alike) in
  `--mds-text-default` or `$dropdown-link-color`, dark inks for a light menu, so on the theme's dark surface the
  row and its tick were dark on dark, and under the pointer its pill took Bootstrap's compiled pair instead of the
  flavour's. The row keeps core's clear ground and tick in the menu's own ink, and takes the pill every other row
  takes under the pointer or the keyboard. Pinned in `post_scss_test`, against core's rule as the control.
- **The calendar's day drawer and event popover** (2026100557), stage C3 of `docs/calendar/PROPOSAL.md`. A day
  opens a drawer beside the month (an agenda sheet under it on a phone, where the month shows one dot per key) with
  an all-day strip and an hour column that lays overlapping events side by side. An event opens a popover (a sheet
  on a phone) with its kind, time in the viewer's timezone, place, modality, a warning naming the events it
  overlaps, its course, its description and its actions: core's action when it has one, joining for an event
  course, else Open. The description comes from core's `core_calendar_get_calendar_event_by_id` when the popover
  opens, once per event. The open day is kept in the address (`day=`, only inside the month's grid), so a reload
  reopens the drawer. Answer addresses reach a link only when they are http(s) or relative. The links C2 drew stay
  as the fallback. PHPUnit, Jest, four Behat scenarios, 18 mutation gates.
- **Navbar menus: rows apart, a rounded open toggle, a readable submenu in "More"** (CSS only, no version bump).
  The rows of the navbar's dropdowns stand 2px apart, so the chosen row and the hovered one no longer read as one
  block. The user, language and colour mode toggles lose the white square an open Bootstrap button drew round them
  (Moodle's `.btn` never sets `--bs-btn-active-border-color`, so the border fell back to the ink) and show a rounded
  pill in the navbar pills' hover tint, with the keyboard's ring round it. A smart menu collapsed into "More" takes
  the menu's ground instead of core's gray-100 (white ink on a light row) and its toggle's width, and core's square
  focus box-shadow on a clicked `a.dropdown-toggle` gives way to the row's pill, with the theme's ring restored for
  the keyboard. The user menu's "Log out" is a red pill with core's logout glyph at its end: the design system's
  reds, darkened at rest and brighter under the pointer or the keyboard, each moved by the menu's own functions until
  the label reads 4.6:1 (measured 9.8:1 and 5.3:1). Pinned in `post_scss_test` and `navbar_menu_colour_test`.
- **The user menu's Messages entry opens the messaging drawer on a phone again** (2026100556). The entry clicked the
  hidden navbar toggle while its own click was still bubbling, and core_message's drawer, which closes on any
  activation outside itself and its toggle, closed again on that same click. The entry now opens the drawer once its
  click has finished.
- **The calendar page** (2026100555), stage C2 of `docs/calendar/PROPOSAL.md`. A page of the theme's own
  (`/theme/dimensions/calendar.php`, answered by a route where the router is on) draws the month on the range
  service: events spanning several days as bars that continue into the next week, a day cell that adapts how much it
  shows to the space it has, key chips, the category tree (the whole subtree), and "More filters" (model, modality,
  city, only things to do). The first paint carries the month's data; without JavaScript the page shows the month as
  an agenda. The viewer's last keys, category and filters are kept in a seventh user preference,
  `theme_dimensions_calendar`, written through `theme_dimensions_remember_calendar_state`, exported and deleted by
  the privacy provider and removed on uninstall. Full keyboard contract on the grid; a calendar row in the theme's
  drawer. Core's calendar is untouched (decision D1). PHPUnit, Jest, six Behat scenarios, 27 mutation gates.
- **block_compass's open-for-enrolment line names each category's crest and tells courses from events**
  (2026100554; block_compass ADR-019, stage S4). Two listeners on hooks the block added in its 2026100524.
  - **`category_badges`** answers each category the line names with the category's first crest, in area order
    with gaps closed, and its file name as the text. It answers only categories the reader may see, by core's
    `core_course_category::can_view_category()`. It keeps a small entry per category (visible flag, context record,
    first crest) in the `categorybranding` cache under `compasscrest_<id>`, so `branding::forget_all()` drops it
    with the branding. A warm answer reads nothing; the misses are read in one statement.
  - **`course_kinds`** names the enrolment page model field (`dimensions_model`), with course for 1 and event
    for 2. The nouns come from four new strings (`compass_kind_course(s)`, `compass_kind_event(s)`). It reads
    nothing, and the block uses the field only while it is visible to everyone, as the theme creates it.
  - Both are registered in `db/hooks.php` as optional, as the two earlier block_compass listeners are.
    PHPUnit under `tests/local/hook/block_compass/`. Behat: `theme_dimensions_compass.feature` (`@block_compass`)
    draws the line in a browser with a crested and a plain category, a course, an event and the pill's tooltip,
    under axe, through a new step that gives a category a crest.
- **The calendar's range service** (2026100552), stage C1 of `docs/calendar/PROPOSAL.md`.
  `theme_dimensions_get_calendar_range` answers one month grid (at most 42 days, in the viewer's timezone) in one call:
  core's events, with the exact visibility of core's month view (a parity test per role), each event once with its
  span; the event courses the viewer is enrolled in; and the event courses they could join now, admitted by the
  showcase's own decision layer and local_unlistedcourses' next action. Courses and categories come once each, with no
  image data URI, no formatted HTML and no description; day counts per key. Narrowing by a category's whole subtree or
  by one course, keys that spare the vault where they can, and model, modality, city and "only things to do" filters.
  One deliberate difference from core: a category event of a category local_unlistedcourses withholds is dropped. For
  a student with 25 courses: 531 statements, about 140 ms and 109 KB, against core's month service at 675, 1.2 s and
  11.5 MB. Nothing on a page uses it yet (C2). PHPUnit under `tests/local/calendar/`, 35 mutation gates.
- **The filter line reads less layout** (2026100551). An answer that changes a count without changing its number of
  digits no longer remeasures the line (every count is drawn in tabular figures, so the widths cannot move; the star's
  count, visually hidden, no longer counts at all), and the open suggestion list is placed when it opens or when the
  fold, the search or the width moves, not on every key. The date picker makes one `Intl.DateTimeFormat` per language
  and options instead of one per day drawn, and the linear navigation footer reads no layout on a scroll while the
  footer is already shown. Three Jest tests and one source test assertion.
- **A page of cards is announced to core once** (2026100550). The listing inserted each card it rendered on its own,
  and every insertion fires core's filter event, which Boost answers (`enableTooltips()`) with a `document` keydown
  listener it never removes: about 14 permanent listeners a filter press or a load more, each run by every Escape.
  `renderCards()` now inserts the page's cards in one call into a holder the grid takes them from, as the panel's
  transplant already did. Two Jest tests.
- **The look choice page lists the looks evenly** (2026100549). The form group separated its radios with `<br>`, which core's
  flex row reads as an empty item: after a label wide enough to fill the row it wrapped onto a line of its own, a blank
  line between two looks. The group has no separator now, and `scss/look.scss` stacks the radios on that page alone.
  One PHPUnit test per half, two mutation gates.
- **No line under the navbar's band.** Core draws a 1px gray-300 `border-bottom` on `.navbar.fixed-top`, which Boost
  Union only recolours (to the bar's colour, in the light mode alone), so it showed as one more pixel under the 3px
  band. The theme sets it to 0 and keeps core's 61px. One test in `post_scss_test`.
- **The navbar's dropdowns are a dark slate with the brand colour on the row under the pointer.** Every
  `.navbar .dropdown-menu` (the user menu and its submenus, the language and look menus, smart menus in the bar,
  focus mode's "More") is one dark surface in both colour modes, inset by 8px, with 12px corners; the hovered,
  focused or current row is an 8px-rounded pill in `$primary`, so each Boost Union flavour paints its own. The pill
  is lifted until it stands out from the surface (3:1) and moved away from its ink until the label reads 4.6:1; the
  ink is white or the darkest grey. A submenu's title row (the Look and Language panels) was dark on the menu: core's
  back button reads the body's ink through `.text-body` and Boost Union's smart-menu header is a link, and both now
  read the menu's; the back arrow, an image of core's icon, is inverted to white and centred on the title, and the
  row takes one pill, never a second one on the button. Tests `navbar_menu_colour_test` (five brand colours, measured) and two in `post_scss_test`.
- **A drawer sub-panel opens where it should on a phone** (2026100548). Opening the Look or the language panel moved
  the focus to the panel's back control while the panel was still sliding in from the right, and the browser scrolled
  the drawer's viewport (overflow hidden is still a scroll container) to reveal it: the panel was drawn about 213px to
  the left, a sliver of it in view, for as long as a third panel kept the viewport wider than itself. `amd/src/drawer.js`
  now focuses with `preventScroll`; the way back keeps its scrolling focus (the parent comes in from the left, where the
  viewport cannot scroll, and a row far down the parent is still brought into view). A Behat step reads the panel's box
  after the slide, the drawer scenario gains a third panel, and one mutation gate holds the call.
- **The look menus can show each look's favicon** (2026100547). The new setting `theme_dimensions/lookmenufavicons`
  (General settings, *Look*, off by default) puts a mark before each name in the user menu's Look submenu, the drawer's
  Look panel and the choice page: the Boost Union flavour's favicon, else a dot in its brand colour, else an empty box of
  the same size; the site default shows the site's favicon. The image address is the one Boost Union puts in the browser
  tab of the flavour's pages, so the browser serves it from its cache, and it is fetched lazily. The marks ride in the
  `flavourmenu` cache beside the titles, so the menu still reads no table per page. Template `theme_dimensions/look_mark`,
  stylesheet `scss/look.scss`.
- **The course notice no longer names an unlisted category to a viewer who may not discover it** (SEC-03).
  `coursenotice_unlistedcategorytext` printed the category's name to a teacher of the course alone, against the
  theme's own policy for category names. Without the right to discover the category the note now reads the new
  `coursenotice_unlistedcategoryanon`. The hidden-category note is unchanged: hiding cascades. One test, one mutation gate.
- **The editor no longer names an unlisted colour source** (SEC-02). The sentence under "own colours" printed the name of
  the category the colours come from whenever core's visibility allowed, even when `local_unlistedcourses` withholds that
  category from the viewer. It now falls back to the generic sentence there too. One test, one mutation gate.
- **The category appearance page answers a missing id and a forbidden one alike** (SEC-01). `categoryhero.php` threw
  `unknowncategory` for an unused id and `nopermissions` for an existing one, an existence oracle. Both now raise the
  theme's `unavailable_exception` before the category is loaded, from `categoryhero::editable_category()`; every manager
  passes as before. Three tests, three mutation gates.
- **The category tree counts only the courses the viewer may discover** (SEC-04). `coursecat_category()` decided the
  expand arrow from `get_courses_count()`, and in COUNT mode core printed that raw number as "(N)" beside the name
  (the front page's category list; Boost Union a bare badge under its `categorylistingpresentation` setting), so
  both told an outsider that unlisted courses exist. The node now reads the filtered direct courses once, only when
  one of the two branches needs it, rewrites the number in either spelling and drops the span at zero as core does.
  Two tests, four mutation gates.
- **Category branding images are always sent cacheability private** (2026100546; SEC-06). The serve path chose public for a
  visitor, but the URL carries only the content hash, which does not change when a category stops being public, so a
  shared proxy kept serving the image for the whole hashed lifetime. `branding_test::test_the_image_is_always_sent_private`
  reads the route's source. One mutation gate.

- **The card's star joins the listing store** (2026100545; R5 of `docs/vitrine-react/PLAN.md`, the code part).
  `amd/src/categorystar.js` is now `js/esm/src/listing/star.ts`, rule for rule: one delegated listener armed once and
  its own `dim-star-js` mark, an optimistic flip, one round trip at a time, `theme_dimensions_toggle_wishlist` through
  `@moodle/lms/core/ajax`, the answer's `favourite` painted, a refusal put back with core's exception dialogue, and no
  refresh of the favourites count. The account's shell arms it first in `start()`, whatever the page draws, and
  `amd/src/listingaccount.js` only starts that shell; the visitor's page still never loads it. Dead hooks cleaned up:
  the barrel `listing.ts` no longer re-exports four names no shell calls (`SCOPE`, `chipOf`, `favOf`, `LINE`), and the
  templates no longer write four data-region hooks nothing reads (`dim-card-crests`, `dim-card-opens`, `dim-hero`,
  `dim-panel-tile`). No behaviour changes. A source test and three Jest tests of the star; 5 mutation gates
  retargeted.

- **The old AMD listing is removed** (2026100544; R4c of `docs/vitrine-react/PLAN.md`). The ten modules the
  listing store and the React components replaced, imported by nothing since R4b3, are deleted with their builds:
  `categorylisting`, `categorypublic`, `categoryvitrine`, `categorypanel`, `categoryline`, `categorypreview`,
  `categoryareapanel`, `categoryposters`, `daterange` and `categorymark`. No behaviour changes: every class and lang
  string they wrote is still read by the ES port. Their source tests went with them or now read the TypeScript
  (`amd_source_test` reads the store; `categorypanel_source_test` is `categorystar_source_test`, the star's alone);
  comments that named them name their successors. 47 mutation gates retired (the 46 on those files and
  `js_areas_no_amd_panel`), 5 retargeted to modules that exist.

- **An account's live listing runs on the listing store** (2026100543; R4b3 of `docs/vitrine-react/R4b.md`).
  `js/esm/src/listing/account.ts` is the logged-in shell the store is handed: the state remembered per category and the
  remembered organisation, the view preference for a real account, the progress of the enrolled courses on screen, the
  hover peek with one panel open at a time, the automatic opening's note, a panel's request and its progress, and core's
  exception dialogue. `course_renderer.php` arms `amd/src/listingaccount.js`, which arms the star and starts the shell
  through `core/esm!`, in place of `categoryvitrine` and `categorypanel`, which are imported by nothing until the
  removal pull request. The store tells its shell what changed before it writes the address, hands it the cards it
  draws and the ones a replaced grid drops, and asks it what to say of a calendar that could not mount (the account's
  shows core's dialogue, as before; the visitor's says nothing), and now handles the favourites toggle; the visitor's
  shell takes the new hooks as no-ops. No behaviour changes on either page. Two Behat scenarios (a remembered bare
  address written out in full in place, Back with a panel open), 11 Jest tests, a source test of the account's shell,
  24 mutation gates retargeted, 10 retired and 7 new.
- **block_compass's open-courses line links to the filtered showcase** (2026100542; stage 14f of block_compass's
  ADR-017). `local\hook\block_compass\category_link` answers the optional `\block_compass\hook\category_link`
  hook with `?categoryid=N&chip=open&from=Y-m-d&to=Y-m-d` for each asked category and the bare course index for the
  root. It answers nothing when the showcase or the state chip is off, or for a visitor or the guest account, whose
  page draws no chips, so the block keeps core's category page. It adds no visibility rule: the page runs its own.
- **The chosen look's remaining points from the security read, each with a test.** Somebody logged in as another
  user is offered no look and `flavourchoice::choose()` refuses them: the choice, and the cohort it moves, are
  the person's. A page another theme draws drops the look this session was primed with
  (`flavourchoice::unprime()`), so a Boost Union page of the same category no longer shows it. The choice page's
  return address is cleaned in one place (`flavourchoice::back_url()`, local only) and loses its session key, in
  the menu's links too, so the redirect after the POST cannot replay an action. The page's one write is
  `flavourchoice::submitted()`, which `tests/local/flavourchoice_guards_test.php` drives with the page's own form:
  a GET writes nothing, a POST without the session key or of a look the form did not offer is refused. Six
  PHPUnit tests, eight mutation gates.
- **The offered-looks setting lists the flavours again.** `settings.php` handed
  `admin_setting_configmulticheckbox` the array callable `[flavourchoice::class, 'choices']`, and core keeps any
  array as the choices themselves, so the page offered two checkboxes labelled with the class name and `choices`
  (ids 0 and 1) instead of the flavours. The choices are a closure now. Tests and Behat wrote the setting directly,
  so none saw it; `flavourchoice_test::test_the_settings_page_offers_the_flavours` reads it from the admin tree.
  One mutation gate.
- **The visitor's live listing runs on the listing store** (2026100541; R4b2 of `docs/vitrine-react/R4b.md`).
  `js/esm/src/listing/store.ts` holds the page's state, every action, the requests with their tickets and the one path
  from an action to the address; `visitor.ts` is the visitor's shell it is handed (its service without a session, its
  fallback, its posters' links and panel questions). `request.php` arms `amd/src/listingvisitor.js`, which reaches the
  shell through `core/esm!`; `categorypublic.js` is imported by nothing until the removal pull request. The store
  reaches no shell, and Back is heard before the posters' component is mounted. No behaviour changes on the visitor's
  page. A repaint in place now holds one pending from its request until its rows are painted, on both shells
  (`theme_dimensions/listing:rows`, `theme_dimensions/categoryvitrine:rows`): core/ajax's token ended with the answer and
  the render's began after the template load, which RequireJS answers after a timer even for a loaded module (every
  repaint since R4b1's `load('core/templates')`), so Behat could count the rows being replaced under it, the flake of
  the visitor's tree scenario. Two Behat scenarios (Back, Load more on the visitor's page), 14 Jest tests, a source test of the store, 29
  mutation gates retargeted and 7 new.
- **The chosen look, three points from the whole-feature security read.** Core's preference services
  (`core_user_set_user_preferences`, `core_user_update_user_preferences`) may no longer write
  `theme_dimensions_flavour`: its permission callback is `flavourchoice::preference_editable()`, which says no,
  so `flavourchoice::choose()` is the one write path and the look cohorts always follow it. The `cohort_deleted`
  observer records each smart menu or item before it hides it, so a failure part way leaves none hidden unrecorded.
  The choice page says so when a look is refused at submission instead of returning without a word. One PHPUnit
  test, one mutation gate.
- **The README describes the flavour stylesheets compiled ahead of time** (S4 of `docs/flavourcss/PLAN.md`):
  the scheduled task, which flavours it compiles, the child process and its PHP, a flavour that does not compile,
  several web servers, the CLI as a deployment step, and what is stored. `docs/flavourchoice/PLAN.md` points at the
  merged warm-up its release waited on.
- **The flavour sheet builder closes the last window of its stale-write guard** (S4's security read of S1-S3). It
  read the revisions before writing; a cache reset landing between that read and the writes would have left the old
  sheet under Boost Union's revision-less MUC key and in the fallback file. `theme_reset_all_caches()` moves the
  revision before it purges, so the builder now reads the revisions after the writes instead and, if they moved,
  removes what it wrote and answers stale; that one check covers a reset during the compile too. 2 new mutation
  gates replace `flavourcss_stale_guard`, whose check they made redundant.
- **The category showcase's shared listing is TypeScript** (2026100539; R4b1 of `docs/vitrine-react/R4b.md`, the first
  of the listing store's three slices). `amd/src/categorylisting.js` moved to `js/esm/src/listing/`: `events.ts` (every
  event between the listing and its components, and the hooks it reads, spelled once), `address.ts` (the state as the
  address spells it), `history.ts` (the one writer of the history), `mounts.ts` (the calendar, the filter line and the
  posters handed to their components) and `paint.ts` (the painters), under the barrel `listing.ts` with
  `categorylisting`'s export names. The three AMD clients (`categoryvitrine`, `categorypublic`, `categorypanel`) load it
  through `core/esm!@moodle/lms/theme_dimensions/listing/listing`, one import line each; `categorylisting.js` stays
  unimported until the removal pull request. The components import their event names from `events.ts`, and the posters'
  component writes its open area through `history.ts`, still replacing. No behaviour changes; the first paint's module
  list is the same. 29 Jest tests, a new `listing_source_test`, 52 mutation gates retargeted to the TypeScript and 8 new.

- **Smart menus by look** (2026100538; S5 of `docs/flavourchoice/PLAN.md`). `local\lookcohorts` keeps one cohort per
  offered look (system context, idnumber `theme_dimensions_look_<flavour id>`, component `theme_dimensions`, which
  makes core's cohort pages refuse to edit, delete or assign it) holding exactly the people who chose it, so Boost
  Union's own cohort rule restricts a smart menu by look. `flavourchoice::choose()` moves the person, read back
  from the stored preference under a per-person lock; the offered-flavours setting's updated callback provisions under a core lock, renames on a title
  change, never claims an idnumber another owner holds, and empties (never deletes) the cohort of a look taken off
  the list, through the adhoc task `empty_look_cohort` above 500 members. The daily scheduled task
  `reconcile_look_cohorts` makes a missing cohort again and puts membership back in step with the preferences. A
  `cohort_deleted` observer at priority 1000, ahead of Boost Union's, hides every smart menu and item a deleted look
  cohort restricted before Boost Union strips it from the rule (which would show the menu to everyone), and the new
  recommendation `dimensions_lookcohorts` warns until each is shown again. Uninstall releases the cohorts (stamp
  cleared, members kept). The privacy metadata links `core_cohort`. Fourteen PHPUnit tests, twenty-three mutation gates.
- **The flavour stylesheets are compiled before their first visitor, by a scheduled task** (2026100537; S3 of
  `docs/flavourcss/PLAN.md`). `\theme_dimensions\task\warm_flavour_css` runs every minute and hands S2's planner its
  work. That is every sheet of a flavour a page can be served that has no file at the current revisions, built one
  flavour per child process. While every sheet is built, a run is one query and a file check per flavour. Every
  minute, because a theme cache reset has no event to listen to: Boost Union's flavour editor, the theme settings,
  the cache purge and every upgrade reset the caches, and the next run is the soonest the missing sheets are seen.
  2 new mutation gates.
- **Every missing flavour sheet can be built from the command line, each flavour in a process of its own** (S2 of
  `docs/flavourcss/PLAN.md`; the scheduled task that runs it every minute is S3).
  `php theme/dimensions/cli/build_flavour_css.php --all` (with `--dry-run` to list) runs `local\flavourcss\planner`.
  It finds the flavours a page can be served: applied to categories or cohorts with at least one id, or offered by
  `theme_dimensions/selectableflavours`. For each sheet with no localcache file at the current revisions, in each
  direction a language needs (right to left only while one is installed), it starts the same CLI with `--flavourid`
  as a child, one at a time, and the child runs S1's builder. A sheet whose child failed (the builder's exception,
  or a fatal error) is remembered in `theme_dimensions/flavourcss_failed` with the revisions it failed at, and is
  not tried again until a revision moves. The child is started with this process's own PHP, or core's
  `$CFG->pathtophp`; with neither, or with `proc_open()` disabled, nothing is built. 9 new mutation gates.
- **The preferences page links to the choice page** (2026100536; S3 of `docs/flavourchoice/PLAN.md`).
  `theme_dimensions_extend_navigation_user_settings()` adds a Look link to the account section of
  `/user/preferences.php`, for the person's own preferences only, on a page this theme draws and while a look is
  offered; the choice page's form comes back to the preferences page. The theme check is now
  `flavourchoice::drawn_by_this_theme()`, which the prime asks too.
- **The filter line's first measure forces no layout in React's commit** (2026100535; PLAN 5.2.6). The first layout
  effect measured the steps (`contentWidth()`, `stepWidths()`) and placed the layers inside the commit, forcing the
  page's first full layout there (one long frame of 130-150 ms at 4x CPU on the visitor's page, most of it forced
  layout, though the line fitted at the first try). The first measure is now taken at the line's `ResizeObserver`'s
  first entry, which the browser delivers after its own layout and before the paint, with the entry's content box as
  the width: the line is still folded before it is first painted. The layers' placement and the rows' fades, a
  content change and the fonts' remeasure wait for that measure too; a mount again from the kept state gets its own
  first entry. Without a `ResizeObserver` the commit measures as before. `data-line-drawn`, the focus restore and
  `dim-line:mounted` stay in the commit. The line is hidden (`visibility: hidden`, its own inline value given back)
  from the commit to that first fold: a fold in the observer's callback moves nodes the browser has already laid out
  once, which counted as a layout shift (0.027 on the logged-in flat page at 900 px), and hidden nodes count for none,
  while visibility keeps the line's box. A line holding the focus is not hidden, since a hidden ancestor takes the
  focus away. Eight Jest tests, one PHPUnit source assertion, four mutation gates.
- **A flavour's stylesheet can be compiled before its first visitor** (S1 of `docs/flavourcss/PLAN.md`; nothing calls
  it yet). `local\flavourcss\builder` compiles ONE Boost Union flavour in a CLI process and stores it where Boost
  Union's `flavours/styles.php` reads it: the `core/postprocessedcss` entry, the localcache file and the tempdir
  fallback, under the theme's own CSS lock, then removes the older revisions as `styles.php` does. It refuses to
  compile when Boost Union's static flavour record already holds another flavour (measured on m503b: a second flavour
  compiled in the same process came out with the first one's brand colour), discards a sheet whose revision moved
  during the compile (the MUC key carries none), and stores nothing that lacks the theme's own tokens (core falls
  back to the precompiled sheet when the SCSS does not compile). The three `styles.php` helpers it copies have
  snapshots, read from the file's tokens by the new `upstream::FUNCTIONS`. 9 new mutation gates.
- **The Look submenu in the user menu and the mobile drawer, and the choice page** (2026100534; S2 of
  `docs/flavourchoice/PLAN.md`). While `theme_dimensions/selectableflavours` offers a flavour, the user menu of a
  logged-in account gains a Look link before Language (after Preferences where there is no language menu) and a
  submenu built like core's language one: the site default first, then each offered flavour, the one in force
  marked current. The drawer gets the same as a row and a panel. Each item links to `flavour.php` with its flavour
  preselected, which only shows a form (one radio per look, POST with the session key) and writes nothing until it
  is submitted; with JavaScript, `theme_dimensions/flavourchoice` records the choice in place through the new web
  service `theme_dimensions_choose_flavour` and reloads the page. Both go through `flavourchoice::choose()`, which
  accepts the site default or a flavour the setting offers now. The offered titles are cached site-wide (cache
  `flavourmenu`, keyed by the language and the offered ids, emptied by Boost Union's flavour events), so the menu
  costs no statement per page. This replaces the plan's first default (a GET link with the session key): the theme
  never changes state on a GET.
- **The showcase's cost bound no longer flakes on a loaded host** (tests only). `budget_test`'s 0.5 s ceiling
  on one render of two hundred courses failed at 0.508 s and 0.514 s with two `mdl ci --matrix` legs or three
  `mdl mutate --fast` workers sharing the host, and passed alone; one render measured 120 to 200 ms right after
  seeding where the docblock said 50. The time half is now the ratio of the median of nine interleaved renders
  of two hundred courses to that of a root of one full page (48), in the same process, under 2.5 (measured
  0.96 to 1.3): the per-course cost a statement count cannot see, with the host's speed divided out. The read
  ceilings and the memory bound are unchanged.
- **A visitor's flat tree links every child it names, a merely listed one included** (2026100533). On a public
  category page in a flat organisation (A-Z or the recent sort) each child holding a public course but not itself
  public was drawn as `<span class="dim-tree__text">`, though the server already honoured its `cat=`: the tree's entry
  was gated on the population's `linkable`, which says whether the child's OWN page is public (D20). That gate belongs
  to the posters and the accordion, whose links open that page; a tree entry is a filter of the parent's page and
  only regroups rows the page already lists. `category_listing::tree()` now links every entry, its `linkable` key, the
  template's text branch and `.dim-tree__text` are gone, and the visitor's client handles the new links in place as it
  did the others. And the tree a server draws for a visitor under a filter is the tree at rest: it was built from the
  narrowed population, so a chosen child, or its reloaded address, left that child alone in the tree and its sibling no
  choice at all. `population::accordion_tree()` is now `tree_at_rest()` and also feeds a visitor's flat tree, on the
  page's own request only (`criteria::$withposters`): one grouped statement, which the web service's filter fetch, whose
  answer carries no tree, never pays. `category_listing_test::test_a_visitors_flat_tree_links_a_listed_child_as_a_filter_of_this_page`
  pins both with the public child and a child holding no public course as controls, and `budget_test` the +1 on the
  page and the 0 on the service; mutation gates `tree_visitor_listed_link`, `tree_at_rest_flat`,
  `tree_at_rest_service_free`.
- **A person can have a Boost Union flavour as their own look: the choice and how it reaches the page** (2026100532;
  S1 of `docs/flavourchoice/PLAN.md`, no interface yet). The setting `theme_dimensions/selectableflavours` (General
  settings, *Look*) lists the flavours a logged-in person may choose; the preference `theme_dimensions_flavour` holds
  the choice (a flavour id, or 0 for the site default). A `before_http_headers` callback, at priority 1000, writes the
  chosen flavour's record into Boost Union's `flavours` session cache under the page's category key before the layout
  asks which flavour applies, so the stylesheet, the logos, the favicon, the body class, the navbar colour, the
  footer and the dark logo all follow it, over the category and cohort rules (decision F1). The site default writes
  nothing, and nothing of Boost Union's resolver is copied. A session cache, `flavourchoice`, remembers what the
  session was primed with; a different choice, or a flavour leaving the list, purges Boost Union's cache once, and
  Boost Union's invalidation events refresh it. Boost Union's flavour purge flag, which it never clears, is honoured
  once and cleared, or it would erase the choice on every page. The preference is exported by the Privacy API and
  dropped on uninstall.
- **The course dialogue's "Enrolment from" date keeps its day's leading zero** (2026100531). `userdate()` strips it by
  default, so from the 1st to the 9th of a month the button read `1/11/2026` against the string's own `%d/%m/%Y`, and
  `category_card_modal_test` failed on those days only. `category_card::modal_primary()` passes `fixday` false.
- **The visitor's showcase draws the logged-in shell's React components** (2026100531; R4a of
  `docs/vitrine-react/PLAN.md`, the first half of R4). The anonymous live client (`categorypublic`, armed by
  `categorypublicclient`) mounts the calendar (R1), the filter line (R2) and the posters with their panel (R3) through
  the shared listing's mounts, each component named once in `categorylisting`'s `COMPONENTS`; the posters' mount moved
  from `categorypanel` into `categorylisting`'s `mountAreas()`, which hears the component for either client. The
  posters' component takes the visitor's differences as props (`{links: true, quiet: 120, autoopen: false}` on the
  visitor's page, none on the logged-in one): the posters stay the server's links announced as buttons (a modified
  press follows the link, Space opens as Enter does), a panel's question is asked after a quiet and once per opening
  (`dim-areas:question`, named by the visitor's module), a failure is offered to the page before the inline error
  (`dim-areas:unanswered`, which the visitor's module takes by loading the poster's link) and no area opens by itself.
  The visitor answers the components as the logged-in client does, with its own service: `dim-areas:ask` with the
  public call's promise (a public area by its id, a merely listed one as a slice), `dim-vitrine:pending` and
  `:criteria` on the document, the line told every answer (`tellAnswer()`), the field read delegated on the form.
  The visitor's import graph now reaches the three components by design, and nothing it reaches names
  `categoryvitrine`, `categorypanel`, `categorystar` or a logged-in service, comments included
  (`categorypublic_source_test`). `categoryline`, `categorypreview`, `categoryareapanel` and `categoryposters` are
  imported by nothing and stay in the tree until R5; no shell mounts `daterange`'s AMD calendar, whose `period()`
  both clients still read. Jest covers both modes (13 new tests); 22 new mutation gates, 17 retargeted, 4 retired.
  The filter line survives a remount: core's `react_autoinit` unmounts a mounted node that leaves the document and
  mounts it again when it returns, and React's unmount had emptied the line for good (no field, no `dim-line:mounted`,
  the listing's pending held for ever). The unmount now gives the
  adopted frames back to the server's and keeps them with the last state for that node, so the next mount draws the
  line again; a line the component cannot draw sends `dim-line:failed`, which releases the pending too; the calendar is
  told its period on every mount, not the first. Jest runs the three components on the visitor's own markup
  (`js/esm/tests/visitor`, captured from an anonymous page), with two more gates. `mountLine()` reads the toolbar
  form's id as an attribute: on the visitor's script page (`category.php`, what a site without the router serves) the
  form carries a hidden field named `id`, which is what `form.id` returns, so the component was handed `{}`, drew no
  line and held the pending for every visitor client scenario in CI (gate `js_line_form_id_attribute`).
- **The logged-in showcase's posters and the panel between their rows are a React component** (2026100530; R3 of
  `docs/vitrine-react/PLAN.md`). `js/esm/src/areas/Areas.tsx` (`@moodle/lms/theme_dimensions/areas/Areas`) is mounted
  on an empty, hidden child `categorypanel` appends to the areas section, so the mount draws no box and the first paint
  stays the server's. It owns, and is the only writer of, the panel's frame (`areas/panel.ts`: the list item's hidden
  state, its three transition classes through one `settle()`, the five integers of its row, the open poster's colour,
  its DOM order), the posters' result layer (`areas/posters.ts`: pills, counts and shells, the control as a button or
  the link to its page, the open state, zeroed posters by `hidden`, the reveal, "nothing anywhere" and "search all",
  the hint, the live status) and the "nothing in N areas" summary, which React draws through portals into the
  server's `<summary>` and list. The panel's content stays `category_panel`, rendered by `core/templates` through the
  bridge (which now types `replaceNodeContents`/`appendNodeContents`) and inserted whole, never diffed. The component
  calls no service: it asks `categorypanel` for an area's rows on `dim-areas:ask` (the module puts the logged-in
  service's promise in the event), tells it the rows are drawn on `dim-areas:painted` (the progress) and that it is
  drawn on `dim-areas:mounted`; it hears the listing's `dim-vitrine:*` events and sends `dim-panel:autoopened`, and
  `categoryvitrine` no longer writes the posters' shells. The row is counted from the posters shown and the grid's
  tracks through `matchMedia`, never read off a box; nothing is measured at mount, a server-drawn panel keeps its
  no-JavaScript presentation until the component first changes it (the body's `dim-panel-js` redraws its rail), and the
  rail reads its scroll from a ResizeObserver entry. The visitor's shell keeps `categoryareapanel` and
  `categoryposters`, and its import graph is unchanged. Jest pins the component (`js/esm/tests/areas`, 32 tests);
  `areas_component_source_test` pins the AMD half, with ten new `js_areas_*` mutation gates.
- **The logged-in filter line measures its steps as categoryline does: up to the first that fits** (2026100529; R2
  follow-up). `filterline/measure.ts` `stepWidths()` measured all five tries on every measure, five forced layouts in
  the first commit; a CPU profile on m503b (4x throttling) put 407 ms of forced style and layout in one 453 ms frame,
  and the browser probe read the flat page's warm TBT at 303 ms against 98 ms under R1. It now stops at the first try
  that fits the line's width, and a ResizeObserver width the measured tries do not decide (`steps.ts` `settled()`)
  measures the rest; any other width is still a fold alone. Jest pins both.
- **The logged-in showcase's filter line is a React component** (2026100528; R2 of `docs/vitrine-react/PLAN.md`).
  `js/esm/src/filterline/FilterLine.tsx` (`@moodle/lms/theme_dimensions/filterline/FilterLine`) is mounted on the
  server's line itself, which the shared `mountLine()` names for core's `react_autoinit` and puts back where it stands;
  its first render reads the markup it replaces (`filterline/model.ts`) and draws it back hook for hook, with every
  name in the same GET form, so the no-JavaScript submits, the listing's form reading and the Behat steps are
  unchanged. It draws the line's own controls (the scope, the search with its eraser and icon, the star, the Filters
  and Organise summaries, the view toggle, the close button and the listbox) and adopts three frames of server
  markup whole, never diffed: the Filters panel (with R1's calendar inside), the Organise menu and the managers' menu
  (the template's new `dim-line-manage` hook). No painter of the shared listing writes into what the component draws
  (`drawnByLine()`): it tells the component through `dim-line:state` and `dim-line:answer` on the line, and hears
  `dim-line:mounted` and `dim-line:dropterm`, spelled alike in both languages. The steps, the search that grows over
  the line, the suggestions (`filterline/suggest.ts`), the layers, the rows that scroll and the preview
  (`filterline/preview.ts`, imported on first use through `filterline/lazy.ts`) keep `categoryline`'s and
  `categorypreview`'s rules; the width each step needs is measured once per content, and a width change takes its step
  without reading layout. The search's flex basis is now the first step's floor (13rem), so an unmeasured line wraps
  exactly where the first step stops fitting and the line no longer shifts when its client folds it there. The
  visitor's shell keeps `categoryline`, `categorypreview` and `categorymark`, and its import graph is unchanged. Jest
  covers the component and its modules (`js/esm/tests/filterline`, over the template rendered from its example
  context); new `filterline_component_source_test` pins the AMD half and holds the Jest fixture equal to the template,
  twenty new `js_line_*` gates break it, and three gates of the logged-in wiring are retargeted. No database change.
- **The logged-in showcase's calendar is a React component** (2026100527; R1 of `docs/vitrine-react/PLAN.md`).
  `js/esm/src/daterange/DateRange.tsx` (`@moodle/lms/theme_dimensions/daterange/DateRange`) draws the template
  `category_daterange`'s markup hook for hook, over `daterange/model.ts` (the draft, its three ways out, the press
  rules and the clears, function for function as `amd/src/daterange.js`) and `daterange/calendar.ts` (the `{y, m, d}`
  arithmetic through `Date.UTC`; the site's today and first weekday from the server, never the browser's clock). The
  shared `mountCalendar()` appends it to the toolbar's region only when the caller names it, which only
  `categoryvitrine` does; the two talk through `dim-daterange:mounted`, `:pick` and `:set` on the region, and the
  native date fields hide only once the component says it is drawn. The visitor's shell keeps the AMD calendar until
  R4, and its import graph is unchanged. Jest covers the component (`js/esm/tests/daterange`, in a zone west of UTC
  with daylight saving); new `daterange_component_source_test` pins the AMD half and the absence of timezone
  arithmetic, five new `js_calendar_*` gates break it. No database change; the first paint's module and string lists
  are unchanged.
- **The showcase's first paint costs less per card** (2026100526; R0 of the performance plan, after
  a measured review of the server render). A card's landing page values are read for the ten fields a card shows
  (`cards::CARD_SHORTNAMES`, passed to `landingfields::values_many()`'s new `$only`), with one default controller
  per field shared by the courses without a row and the field names formatted once per call while the string
  filters are off; every badge file of the page is one `{files}` statement instead of one per stored crest, so
  the bulk reads are flat in the page size with crests too. `landingfields::get_field()` checks the new
  `FIELD_TYPES` list instead of building the definitions, `option_lines()` and `facets::fields()` are memoised per
  request (reset by `landingfields::reset_field_cache()`), core's `course_image` cache is written only where its
  entry is missing or wrong, and the labels every card spells alike are read once per language. The first eager
  card cover of the page's own first paint asks for `fetchpriority="high"` where the hero paints no picture (the
  card's new `priority` key, declared in the rows service's returns, always false in an answer). The unlisted
  courses the population hands local_unlistedcourses arrive with their contexts preloaded, so the plugin's
  relationship check no longer reads one `{context}` row per probed course (the root of a large subtree was not
  statement-flat for a logged-in reader). No database or JavaScript change.
- **The performance probe of the category showcase** (R0 of `docs/vitrine-react/PLAN.md`, section 5.4; no version
  change: tests and a development script only). `tests/output/core/first_paint_budget_test.php` gates what a first
  paint costs without a browser: the HTML bytes of a card and of the rest of a listing, the hero's bytes, and exactly
  the theme's AMD modules and strings_for_js a page asks for at load, logged in and as a visitor. The browser probe,
  `tests/behat/theme_dimensions_perf.feature` (`@theme_dimensions_perf`), loads a flat page with covers, the course
  index, a grouped page and a visitor's public page five times under 4x CPU and a slow network (Chrome DevTools
  through chromedriver), reads FCP, LCP, TBT, CLS, the INP of one press and the request counts from the browser's own
  entries, and writes the runs and their medians as JSON under the faildumps; it skips unless the site opts in
  (`$CFG->behat_theme_dimensions_perfprobe` or `THEME_DIMENSIONS_PERFPROBE`; the `behat_` prefix is what survives
  core's `behat_clean_init_config()`). `docs/vitrine-react/probe/loadprobe.php`
  (export-ignored) seeds the 5,000-course data set and meters the real server entries, warm and cold.
- **The theme has an ES module tree, `js/esm`, and nothing uses it yet** (2026100525; R0 of `docs/vitrine-react/PLAN.md`,
  the tooling half). `js/esm/src/amd.ts` (`@moodle/lms/theme_dimensions/amd`) is the one door from the theme's ES modules
  to AMD: `load()` and `loadMany()` over core's `@moodle/lms/core/amd`, typed to the two modules R1 needs
  (`core/templates`, `core/notification`); strings and the pending counter are core 5.3's own ES modules and are not
  bridged. `js/esm/src/.eslintrc` is block_compass's, which restores core's AMD jsdoc rules on TypeScript.
  `js/esm/build` is core 5.3's `grunt esm` output (`amd.js`, `amd.dev.js`, `amd.dev.js.map`). Jest tests in
  `js/esm/tests` run under core's own `jest.config.js`. New `tests/local/esm_source_test.php` pins the build against
  the source (the development map byte for byte, the outputs per source, the production build's imports) and that
  only the bridge reaches RequireJS; the visitor's import walk (`categorypublic_source_test`) now follows imports into
  `js/esm` and back, and starts from the bridge as well.
- **The showcase asks for its first paint's images first, and loads three modules on first use** (2026100524; P0 of
  `docs/vitrine-react/PLAN.md`, the performance plan). The covers of the first row of a listing's first page (three,
  `category_listing::FIRST_ROW`) and of the posters that open a grouped page or the root load at once instead of
  lazily (the card's new `eager` key, declared in the rows service's returns and set only on the page's own first
  paint: `category_listing`'s `$firstpaint`, passed by the two page entries, never by a web service answer); the hero's picture is fetched with
  `fetchpriority="high"`; the hero's crests are no longer lazy, and every crest states its box in the markup. The
  cover film is now `theme_dimensions/local/coverfilm`, imported by a small entry (`covervideo`) on the first pointer,
  focus or finger on a cover, which holds a press that arrives before the film and gives it back; the course dialogue
  imports `core/modal` on the first press; the filter line imports its preview on the first pointer or focus on the
  toolbar. The visitor's import walk now follows dynamic imports too.
- **Every copy of core or Boost Union code keeps a snapshot of its upstream** (Boost Union's `Nav.tsx.upstream`
  pattern). The 24 template overrides and the two copied methods carry a verbatim `.upstream` file beside them;
  `classes/local/upstream.php` reads today's upstream as the page does, `tests/local/upstream_test.php` reddens when
  core or Boost Union changes a copied file, and `scripts/upstream-merge.sh` (development only, export-ignored)
  applies the upstream change to the copy with a three-way merge and refreshes the snapshot. No version change.
- **Fixed: a navbar logo capped by Boost Union's *Maximal width of logo in navbar* was squeezed sideways**
  (2026100523). That setting writes `max-width` and `height: auto` on `.navbar-brand .logo`; the 44px height of
  2026100518 outranks the `auto`, so a 300x31 wordmark capped at 200px was drawn 200x44. The logo is
  `object-fit: contain` now and keeps its ratio inside the capped box. Gate `navbar_logo_contain`.
- **The context bar slides in on a phone and comes in with a colour of its own** (2026100522; Fandom's mobile
  navbar is the model). Below md the context layer comes down from above the bar while the global bar's items go down out of it, by
  the bar's height, clipped by the nav while the layer is in and, through a keyframe holding `overflow: hidden` for
  the length of the slide back (Fandom's `overflowHiddenForAnimation`), on the way out; after it the nav overflows
  again for its menus. From md up the swap is still a fade. The layer paints a ground at every width: the new
  *Context bar colour* setting (`theme_dimensions/navbarcontextcolor`, hexadecimal, compiled into the stylesheet by
  the pre SCSS callback) or, left empty, a step of `$primary` towards its ink (30, 20 or 10 %, the most visible that
  still reads) or a quarter step away from it; the ink is white or the darkest grey, and the ground is moved, never
  the ink, until the pair reads 4.6:1. The sub line lost its 82 % opacity, which would have fallen under that
  contrast. New `tests/local/readingbar_colour_test.php` compiles the Sass over Bootstrap's own functions and measures
  it with a WCAG implementation of its own.
- **The phone's navbar keeps four controls.** At 375px an editor's navbar carried seven (menu, brand, edit switch,
  focus mode, notifications, messages, Mail, user menu) and left the brand 14px. Below md the messaging drawer, Mail,
  focus mode and the edit mode switch are entries at the top of the user menu, after the name block
  (`classes/local/phonenav.php`, `templates/navbar_phonemenu.mustache`, `amd/src/phonemenu.js`, `scss/phonenav.scss`);
  an entry presses the hidden control itself and repeats its unread count, and a control is hidden only once its
  entry is in the menu, so without the module the navbar stays as it was. The context layer carries the way into
  focus mode as well, and focus mode's module moves the focus to the first counterpart on the screen.
- **Fixed: the context bar stayed as it was after the course index was closed from it.** Boost's drawers module gives
  the focus back to the toggle that opened the drawer, which is the layer's own control, and the bar held still for any
  focus inside it until a press elsewhere. Only a keyboard reader's focus (`:focus-visible`) holds it now.
- **Core's linear navigation footer comes back near the end of the page on a phone.** Below 768px Boost hides every
  sticky footer on the way down the page, so a reader reached the end of an activity with "Next" and the completion
  button hidden. `amd/src/linearfooter.js` leaves Boost's behaviour along the page and shows that footer again within a
  quarter of the screen's height of the end, after Boost's own scroll listener and in Boost's own way; armed by core's
  predicate (`linearnavigationsettings::show_navigation_footer()`), never on other sticky footers.

- **The course notice says why a course is not public** (2026100521). A course set to public under an unlisted
  category read "Login only", with a note telling the editor to make it public. The promotion section now names the
  course's own state - public, "Public, not in effect", unlisted, or login only - and, below it, what withholds it:
  the course hidden, the nearest unlisted category on its path (with the link to that category's discoverability
  page for whoever may change it) and the nearest hidden category (with the link to edit it). The category notes are
  said whatever the course's state, because both also withhold the course from listings. An unlisted course says who
  still learns that it exists, with the link to change it for whoever holds `moodle/course:visibility`. The verdict
  is still local_unlistedcourses' predicate; a refusal the notice cannot name still reads "not in effect". Six
  PHPUnit cases and ten mutation gates.
- **The design system's semantic aliases turn with the colour mode.** Core 5.3's dark mode turns Bootstrap's surfaces
  and ink and none of the `--dim-ds-*` aliases, so the login page drew its heading and "Forgotten your password?" in
  navy on a dark card (1.28:1), and the profile cards, the landing page card and the "not available" card stayed white
  under the page's light ink (1.30 to 2.35:1). The aliases now have a dark half on the html element's mode: surfaces
  from core's dark greys, inks lifted from their light primitive by core's `dark-readable()` (4.6:1 on a raised surface,
  7:1 for a link's hover, 3:1 for a line), the tint mixed into the dark page, the focus ring the family ring's dark
  stop. The inverse tokens, the accents and the primary fill stay the same in both modes. The primitives are written
  once, as Sass variables, which the `:root` block declares. Two aliases replace inks that read a primitive directly:
  `--dim-ds-text-on-tint` (the login's lead route) and `--dim-ds-text-success` (the landing page's held place and the
  card's learning list); the landing page's offer icon reads the heading ink. The notifications popover follows the
  page's mode instead of forcing a light scheme. New `tests/local/dark_tokens_test.php` (every alias has a dark half,
  every dark pair measured on core's compiled values, no ink reads a primitive but the fixed plates) and four mutation
  gates. No version bump: stylesheet only.
- **Plugins directory readiness** (2026100520; the directory's submission guidelines, after a reviewer's four
  findings on local_groupdist).
  - Fixed: the branding table's `usermodified` stamp is personal data and was only declared. The privacy
    provider is now a request and userlist provider as well: a data request exports, per category whose
    branding the person last saved, that they saved it and when (read from the request's subject, never the
    session user); a deletion request clears the stamp to 0 and keeps the branding. Every method asks that the
    context is a category's first. `timemodified` is declared beside it.
  - Fixed: the README said the table held no personal data and never named it; it now has "Data stored",
    "Capabilities" and "Translations" sections matching the provider and the code.
  - Added: `LICENSE` (a byte copy of `COPYING.txt`) and `tests/marketplace_readiness_test.php` (the fleet
    template; the settings test reads the `$name` assignments of `settings.php`, and the CSS scope test is
    skipped because a theme styles the whole site). Six provider tests and twelve mutation gates.
  - Changed: `lang/pt_br` leaves the release package (`export-ignore`); the Brazilian Portuguese translation
    stays in git and reaches sites through AMOS.
- **The category rows web service loads `filelib.php` for the card excerpt.** `category_card::excerpt()` calls
  `file_rewrite_pluginfile_urls()`, and with `courseoverviewfileslimit` at 0 and no textarea landing fields nothing
  else on the `theme_dimensions_get_category_rows` path had loaded `lib/filelib.php`, so the call died with "Call to
  undefined function". The method now requires it. A PHPUnit case exports a card in a child process that has not
  loaded it.
- **The context layer's progress follows a completion toggle** (2026100519). The sub line's "X of Y completed" was
  printed once by the server, so marking the activity done in core 5.3's linear navigation footer moved the status to
  "Completed" and left "0 of 1 completed". `readingbar::context()` now hands the course's name and the progress apart,
  the progress with its two numbers, and `amd/src/readingbar.js` moves the completed one by one on core's
  `manualCompletionToggled` (an activity's footer, or any activity's button on the course page) and says it again in
  the server's own string. A Behat scenario marks the activity done and back in the footer; one mutation gate.
- **The phone navbar** (owner's request, 2026-10-22; nothing in it needs a version bump of its own). The
  brand shows beside the hamburger below md: Boost Union's navbar partial hides it with `d-none` (`!important`), so
  the core renderer edits the rendered layout's one brand class list (`brand_on_phones()`, a test reads Boost Union's
  partial for the exact string), 8px from the hamburger; a site name without a logo is cut with an ellipsis. The logo
  keeps 8px of the bar above and below it (44px where core gave 52px), in the navbar and in the drawer's header. The navbar's dividers on a dark
  bar take its white at 15%. The navbar's colour mode menu (and the divider after it) leaves the navbar below md and
  in the compact navbar wherever the drawer carries the appearance switch. Three mutation gates.
- **Three defects found in a browser** (2026100518; measured on m503, 2026-10-22). The compact navbar's drawer dimmed the
  page twice from 768px to 990px: core 5.3 shows its drawers' backdrop below `core/pagehelpers`' `Sizes.medium`
  (991px), not below md, so the drawer's own shadow now stands down while that backdrop is on the page. The reading
  bar counted its travel from the top of the page, so the frame the page header left already held more than 96px and
  the context swap and the hide landed together; the travel now starts when the header has gone (swap at 24px, hide
  at 96px, back at 16px up). And a docked course index or block drawer held the bar for good between 992px and
  1399px: `busy()` read core's `isLarge()` (1400px) where the drawers dock from `isSmall()`'s 991px, which it reads
  now. Three mutation gates; `amd/build/readingbar` rebuilt.
- **The primary drawer opens over the navbar** (the navbar canvas; no version bump). Below md and in the compact
  navbar the drawer covers the whole screen, navbar included: the navbar steps down to `$zindex-sticky` while the
  drawer is open, so core's backdrop dims it and closes the drawer on a press (raising the drawer instead would
  raise core's shared backdrop over the course index drawer). The drawer's header is the navbar's band: an element
  carrying the navbar's own colour classes paints it (Boost Union's colour and tint, a flavour's, the dark mode's
  repaint), the logo sits where the navbar holds it (the navbar's logo height, 12px from the edge) and takes the
  navbar's dark variant, and the close button takes the navbar's ink. Auto-hide's Boost Union condition moved
  inside `:where()`, so its block region ids no longer add specificity to the scope's rules.
- **Boost Union's new navbar contract** (Boost Union `upgrade-503` at 3b534e30, 2026-10-20; no version bump:
  no schema, service or JavaScript change). Boost Union dropped the navbar's `databstheme` key and colours a
  dark bar through `.navbar-dark` instead, so the theme's renderer now writes `navbar-dark bg-primary` (its
  "coloured, light font" choice) and nothing else; the focus bar copies only `navbarcolorclasses`. The pill
  tokens and the dark logo key on `.navbar.navbar-dark`; the navy dropdowns answer Boost Union's hover
  properties (`--bu-navbar-bg`, `--bu-navbar-dropdown-hover-color`) on the menu, or a hover would be navy on
  navy. Focus mode hides Boost Union's new `theme-block-region-header-wrapper` (with its spacers) instead of
  the header region alone. Auto-hide stands down on the limited-width pages where Boost Union pins the drawers
  flush with the window edges (an outside or header block region shown), whose `!important` rules it cannot
  move. In the dark colour mode Boost Union now paints the navbar with the body background, brand colour
  included: Boost Union's decision, kept.
- **Focus mode switches in place, without a reload** (2026100517; `docs/focusmode/README.md`, decisions D1-D5).
  Every activity page that can be focused carries both skins: Boost Union's layout renders untouched and the
  theme adds the bar (after core's top of body) and the foot of the content (the completion line and the
  previous/next row), shown only under the `dimensions-focusmode` body class. The entry button and the exit
  switch the class, move the header actions (the manual completion button or its status) between the page
  header and the bar, move the focus, announce the mode and record the choice for the course through a new
  web service, `theme_dimensions_set_focus_mode`; without JavaScript they post to `focus.php` and reload the
  activity. Leaving a course that switched focus mode on lasts the rest of the session in that course (D1);
  a single activity course that switched it on leaves for the site home page instead (D2). The copied
  shell `templates/focusmode.mustache` and `focusmode_description.mustache` are deleted; core's activity
  information box is kept and reduced to the description in focus mode.
  - **The master switch ships off (D5) and, off, loads nothing (D4)**: no bar, no button, no module, no
    stylesheet (`scss/focusmode.scss` is compiled only while it is on; the setting rebuilds the theme's
    CSS), no course form box, and the service refuses. A site that stored a value keeps it. The tab's other
    settings hide while it is off.
  - Strings `focusmode_close_title_site`, `focusmode_status_on`, `focusmode_status_off`,
    `focusmode_unavailable`; `focusmode_close_title` and `focusmode_desc` reworded.
  - readingbar and compactnav skip the focus bar when they look for the navbar, and auto-hide stands down
    under focus mode.
  - Mutation gates: six retired with the shell (`focusmode_template_swap`, `focusmode_footer_partial`,
    `focusmode_blockdrawer`, `focusmode_description`, `focusmode_drawercontrols_block`,
    `r6s21_focus_guest_login`), two rewritten, twenty-three added; every line of the spec dry-matched.

- **The landing page's hero takes the brand colour.** The hero and the guest entry's card paint a gradient of
  `$primary` (a head 18% darker, the colour, a tail 12% lighter: the stops of `branding::stops()`) instead of the
  fixed navy, and the guest entry's button writes its label in that colour. Boost Union compiles the sheet once per
  flavour, so each flavour's brand colour gets its own hero, an anonymous visitor's included. A brand colour on whose
  lightest stop white text reads under 4.5:1 keeps the navy; Boost's default blue is one, so a site with no brand
  colour looks as before. Stylesheet only: no version bump; a site picks it up after a cache purge.
  - `tests/local/landing_scss_test.php` compiles `scss/landing.scss` against Bootstrap with four brand colours.

- **The Brazilian Portuguese pack calls the landing page "Página de apresentação do curso".** Every "hotsite"
  in `lang/pt_br` (37 strings: the course notice chips, the field descriptions, the recommendations, the settings
  tab) now uses the name the custom field category already had, with articles and agreements rewritten to the
  feminine noun. The settings tab is named after that category in English too ("Course landing page", formerly
  "Landing pages"). Values only: no key changed, so no version bump; a site picks it up after a cache purge.

- **Landing page defaults for new courses** (2026100516). A new *Course landing page* tab sets what a course created from now on
  starts with in three of its *Course landing page* fields: the page model, the modality and the study format, each
  offering that field's own options (as the field is configured now) and *None*, the default. The course form of a
  new course shows them preselected and its creator may change them or leave a field empty; every path through
  `create_course()` (the form, an approved course request, `core_course_create_courses`, tool_uploadcourse) gets
  them. Existing courses never change, and changing a setting writes nothing: the three fields keep their own default
  value at `''`, so a course with no data row reads empty whatever the setting says, and the default reaches a course
  once, as a data row written when it is created and only where it holds none (an explicit empty answer is a row and
  wins). Restore and duplication keep what the backup carried.
  - Settings `landingdefaultmodel`, `landingdefaultmodality`, `landingdefaultformat` (tab `theme_dimensions_landing`,
    between Focus mode and Category showcase).
  - `classes/local/landingdefaults.php` (the choices, the clamped value, the one write) and two hook callbacks:
    `local\hook\course\after_form_submission` (core's `after_form_submission`, new courses only) and
    `local\hook\course\after_form_definition_after_data` (the preselection, new courses only). `db/hooks.php`
    registers both. `landingfields::option_lines()` is now the one split of a select's options, which
    `option_label()` reads too.
  - Eight mutation gates (`landingdefault_*`), dry-matched.

- **Tablet and sheets** (phase 4 of the navbar; 2026100515). Between tablet and desktop
  widths, when the site's navigation would send more than two items into its "More" menu, the navbar takes the phone's
  layout: core's menu button, the logo and the icons on the right, with the navigation in the side menu (B5). The
  decision is the browser's, read from what core's own navigation measured, and the navigation is held back until it
  is made, so the first paint never shows items about to go; at tablet width the side menu then gets a scrim, closes
  on a press outside it and stacks above the docked drawers. On phones the notifications popover (D2) and the user menu
  (D3) open as bottom sheets: full width, rounded top, a grab handle, scrolling inside, a scrim, 44px rows, rising only
  without `prefers-reduced-motion`. In the context bar a reader who may edit the page finds core's edit mode switch
  again (D5). Never in the Moodle app; focus mode keeps its own bar. Notifications and messages are not merged into one
  control yet.
  - Setting `navbarcompact` (Identity tab), a checkbox that ships on and reads as on until an explicit `0` is stored.
  - Every decision of B5 is `classes/local/compactnav.php`; the renderer splices `dimensions-navcompact-armed` into the
    layout's body attributes and arms the new `amd/src/compactnav.js`, which writes `dimensions-navcompact-measured`,
    `dimensions-nav-compact` and takes `d-md-none` off core's toggler while compact. New `scss/compactnav.scss` and
    `scss/sheets.scss`. D5 is `readingbar::edit_applies()`, core's `user_allowed_editing()`, with core's
    `edit_switch()` rendered into `theme_dimensions/navbar_readingbar`.
  - Two visual defects of the first build, found in real-Chrome screenshots at 390 and 1024: the scrim of the tablet
    drawer and of both sheets was the design system's navy shadow tint at .45 (the page turned purple), and is now
    the neutral `--dimensions-backdrop` (core's modal black, .5 on a light page and .7 on a dark one, through
    `--bs-black-rgb`; a theme-own token, not part of the family contract). The notifications popover was unreadable
    inside the dark navbar (dark ink on the dark colour mode's `#343a40`, an invisible cog, a white footer): it is now
    one light surface, through the colour mode tokens re-pointed on `.navbar .popover-region-container`, on phones and
    on the desktop dropdown alike, which had the same defect.
  - The tablet drawer opened 58px wide, cut at the left edge, on the standard layouts and on `body.limitedwidth`: from lg
    up core anchors every `.drawer.drawer-left` (zero width, an anchored `right`, `overflow: clip`, a top under the page
    title, rounded corners) for the course index, and the primary drawer is a `drawer-left` too. In compact mode it is
    again the plain overlay drawer core gives it below md (left edge, offscreen when closed, under the navbar, the
    rest of the viewport high), under a selector with the drawer's id that the anchored ones cannot outrank. Gate
    `scss_compactnav_primary_overlay`.
  - Twenty-one mutation gates (`compactnav_*`, `js_compactnav_*`, `scss_compactnav_*`, `scss_sheets_*`,
    `readingbar_edit_*`), dry-matched; `readingbar_layer_appended` follows the renderer's new line. Behat feature
    `theme_dimensions_navcompact.feature` and the step `the site navigation has "N" custom menu items`.

- **The bar that follows the reading** (phase 3 of the navbar; 2026100514). On activity pages and the course page the 3px band is the reading progress: it fills from the left as an
  activity page is scrolled, and shows the reader's completion of the course on the course page (computed on the
  server); a faint track shows behind it, and every other page keeps the full band. Past the page header the navbar's
  content swaps, at the same height, for a context layer: the activity's (or the course's) name, the course and
  "X of Y completed", a read-only "Pending" / "Completed" chip read from core's completion data (core's linear footer
  keeps the button) and a control that opens the course index (B1) where the course format has one. Scrolling up
  brings the global bar back. Optionally the navbar hides on the way down and returns on the first way up, its band
  left at the top, with the drawers, their togglers, anchors, the quiz timer and the grading table moving up with it.
  The swap and the slide animate only without `prefers-reduced-motion`; nothing changes while the focus is in the bar,
  one of its menus is open or a drawer lies over the page. Never in focus mode, on the front page, in the Moodle app,
  or for a visitor while the visitor's actions are shown; auto-hide never on a Behat site or beside Boost Union's menu
  bar. Sticky course tabs (C5) are not part of it.
  - Setting `navbarcontextbar` (Identity tab), a checkbox that ships on and reads as on until an explicit `0` is stored.
  - Setting `navbarautohide` (Identity tab), the page kinds whose navbar hides (activity pages, the course page); none
    by default.
  - Every decision is `classes/local/readingbar.php`; the renderer appends `theme_dimensions/navbar_readingbar` to
    `navbar_plugin_output()` (no copy of Boost Union's navbar), arms `amd/src/readingbar.js` and adds the body classes
    `dimensions-readingbar` and `dimensions-autohide`. New `scss/readingbar.scss`; the band in `scss/post.scss` reads
    `--dimensions-band-progress`. New theme-owned properties `--dimensions-band-progress` and
    `--dimensions-navbar-offset`.
  - Twenty-one mutation gates (`readingbar_*`, `js_readingbar_*`, `scss_readingbar_reduced_motion`, `scss_band_scale`),
    dry-matched; the sweep is still owed. Behat feature `theme_dimensions_readingbar.feature` and the step
    `I show the context bar of the navbar`.

- **The mobile drawer of a logged-in account** (phase 2 of the navbar; 2026100513). On a phone, the side menu of a
  logged-in account (not a visitor, not the guest account, not the Moodle app) opens on who is logged in - core's
  avatar, name and metadata, and a role line ("Site administrator", and the number of courses in progress) - then a
  "Continue where you left off" card (the last activity opened, else the last course entered, with "X of Y
  completed"), the site's navigation under "Browse" and each Boost Union smart menu as a section of its own, with
  icons and the current page marked. A row with children opens a sub-panel that slides in, with a back control; the
  focus follows both ways, Escape goes back one level, hidden panels are inert, and reduced motion swaps without a
  slide. The footer carries Light, Dark and System while core's colour modes let the person choose (core's own
  `theme_boost/colourmode` writes the mode), and the language while core's language menu offers more than one.
  Visitors and the guest account keep Boost Union's menu with the "New here?" card. The course index trigger (B1)
  moves to phase 3's context bar.
  - Setting `navbardrawer` (Identity tab), a checkbox that ships on and reads as on until an explicit `0` is stored.
  - Every decision is `classes/local/drawernav.php`; the renderer writes `dimensionsdrawer` by the context's shape
    (`mobileprimarynav` beside `usermenu.avatardata`) and the override of `theme_boost/primary-drawer-mobile` draws
    `theme_dimensions/drawer_nav` (re-diff note updated). `amd/src/drawer.js` runs the panels; `scss/drawer.scss`.
  - New web service `theme_dimensions_get_drawer_summary` (read-only, `readonlysession`, asked once per page when
    the primary drawer is first shown), delegate `classes/local/drawersummary.php`.
  - Thirteen mutation gates (`drawer_*`, `js_drawer_*`), each reddening its named test on PostgreSQL and MariaDB.

- **The visitor's navbar: "Log in" and "Create account"** (phase 1; 2026100512). A visitor
  who is not logged in, and the guest account, no longer see core's "Log in" link and "You are currently using
  guest access" in the navbar: two actions stand at its right end instead, "Log in" (an outline pill) and
  "Create account" (a filled one), the second only while the site takes sign-ups (core's `signup_is_enabled()`,
  so a plugin that answers core's sign-up page, auth_loginsteps among them, is followed through it). The guest
  account also gets a small "Guest" chip that opens core's sentence and what a guest can and cannot do. Below
  the md breakpoint only "Log in" stays in the bar, and the mobile drawer opens with a "New here?" card offering
  both (the theme now overrides `theme_boost/primary-drawer-mobile`: Boost Union's copy plus that card; re-diff
  it on every Boost Union update). Never in the Moodle app or on the login, maintenance, embedded, popup and
  secure layouts.
  - Setting `navbarguestactions` (Identity tab), a checkbox that ships on and reads as on until an explicit `0`
    is stored, so no upgrade step writes it. Switched off, the navbar is Boost Union's.
  - Every decision is `classes/local/guestnav.php`; the renderer appends the actions to `navbar_plugin_output()`
    and empties the user menu by the context's shape (`usermenu.unauthenticateduser`). Nine mutation gates
    (`guestnav_*`), each reddening a test on PostgreSQL and MariaDB.

- **The brand on dark surfaces** (2026100512). Two file settings on the Identity tab,
  `logodark` and `logocompactdark`, give Boost Union's logo and compact logo a variant for dark surfaces: the
  compact one stands in the navy navbar, in a dark Boost Union navbar colour, in the mobile drawer's heading in dark
  mode and on the theme's login page (its panel and its band are navy in either mode); the full one on Boost
  Union's login page in dark mode. The nearest `data-bs-theme` decides which surface is dark, so a navbar Boost
  Union paints light keeps the light logo in a dark page. A dark file is a variant: without its light partner in
  Boost Union it is not used, and a flavour (or the multi-tenancy extension) with a logo of its own keeps it,
  variant by variant. No template is copied: the light `<img>` keeps its box and its alternative text, its image is
  moved out of the box and the dark file is drawn as that image's own background, so the dark file should keep the
  light file's proportions.
  - Every decision is `classes/local/darklogo.php`: the address (config and file settings only, so the extra SCSS
    callback can ask it on the command line; through `styleurl::safe()`), the logo in force (Boost Union's flavour
    lookup, asked by the renderer only), the body classes `dimensions-darklogo-compact` and
    `dimensions-darklogo-full` the renderer adds in `body_attributes()` (the login layout included), and the two
    file areas `theme_dimensions_pluginfile()` serves from the system context to anybody, as Boost Union serves its
    logos. Seven mutation gates (`darklogo_*`), each reddening a test on PostgreSQL and MariaDB.

- **The filter line previews what a filter would keep** (`2026100511`): the filter-line redesign's stage T4 (contract
  section 6), for both the logged-in and the visitor's live client, through a module of its own (`categorypreview`)
  that the shared line module arms.
  - Pointing a mouse or a pen at a scope cell, the favourites star, an option of the Filters panel (a state, a field's
    value, a quick date) or a suggestion of the search - or reaching one with the keyboard, the arrows included in the
    suggestions - lights the cards on screen it would keep with a 2px ring in the accent and lets the others recede;
    leaving or blurring takes every mark away. A finger never previews (a tap is a press), a filter already in force
    or one that narrows nothing previews nothing, and no request is made: a list the server pages lights only what it
    has drawn.
  - What a filter would keep is decided from facts the server now writes on every card, on the page and in the rows
    answer (so a card the client renders carries them too): the state chip the course counts under, each filter
    field's value and the start day in the site's timezone; the favourite is the card's own star. A card states only
    what its reader may already see on it: a visitor's card carries no chip and no star, only the fields core shows a
    visitor (plus the model and the modality, which the card prints) and a start day only on an event, whose date tile
    prints it. A card that does not state the fact a filter is decided on makes the preview stand down. With the page
    cut in SQL (`categorystatesort` off) the cards state no field. The facts cost no statement (`budget_test`, flat at
    11 reads for four cards and for twenty-four with a field of each visibility).
  - A receding card remaps its own tokens - surface, inks, line, state pills, star, call to action and a film over its
    image - never its opacity, with every fill named with its ink and dark values of its own; the surface eases only
    where motion is welcome.

- **The filter line folds, searches over itself and suggests filters** (`2026100510`): the filter-line redesign's
  stage T3, for both the logged-in and the visitor's live client, through one shared module (`categoryline`).
  - The line measures its own width (never the viewport's) and takes the first step at which it fits: full; Filters
    keeps its icon and badge and loses its word (still its accessible name); the search becomes an icon button
    ("Search courses"); two lines, the scope on the second at full control height, scrolling sideways with a fade on a
    hidden side, and the view toggle moved into the Organise menu as "Show as". It measures with every cell of the scope
    drawn (the server now writes a cell with nothing to offer, hidden) and with no transition, so the step follows the
    width and the language and never the counts. Without JavaScript nothing of this applies and the line wraps as before.
  - From the third step the search grows over the line: the other controls slide out (none under reduced motion), a
    "Close search" button takes the last place, Escape closes it and the focus returns to the control that opened it.
    A term left in force while the field is folded away shows as a chip under the line, built by the server's one chip
    builder (labelled with the term, its address dropping `q` alone) and shown by the stylesheet only then.
  - Suggestions: one listbox under the line (the field is its combobox): every scope cell, the favourites star, every
    option of the Filters panel and its quick dates whose label or group matches the typed text, accent- and
    case-insensitively, word starts first and then by count, each with its group and count; up to five filters with
    the highest counts while the field is empty ("Start with a filter"). Choosing one applies it as pressing that
    control does, the term dropped in the same request, and keeps the search open. The counts are the last answer
    given while the field held no term (the server's, never the browser's).
  - Every floating layer (suggestions, the Filters panel, the Organise menu) is placed under the line's measured
    bottom; on the two-line step the Filters panel is a bottom sheet (full width, at most 80% of the screen, scrolling
    inside itself, the date calendar opening whole in its flow). A half-hidden item of a row that scrolls sideways (the
    scope's line, the chips under the line) scrolls itself into view when pressed or focused. `/` focuses the search
    while the line is on screen and the focus is in no field.

- **The toolbar is one filter line** (`2026100509`): the filter-line redesign's stage T2.
  - The three rows (narrow, organise, count) become ONE server-drawn line in the contract's slot order: the scope
    (the state chip's All, My courses, Open for enrolment and Scheduled as counted cells of a platter, for a logged-in
    reader with the state sort on), the pill search with an eraser ("Clear text", shown with JavaScript while the field
    holds text), the favourites star, Filters (sliders icon, the word "Filters", the badge), Organise (a menu holding the
    sort chips and the no-JavaScript Apply), the view toggle (icons only, List first) and the managers' menu. The line
    wraps where it does not fit; every control still submits without JavaScript, and the name-less default submit is
    still the form's first.
  - Under review and Free access are the panel's "More statuses", the same radio group as the scope, so one
    choice holds across both; `criteria::SCOPE` is the split, mirrored as `SCOPE` in the shared client.
  - The Filters panel is closed on load and is a popover under the line from 576px (inline below). Its badge counts
    what the panel holds: each custom field, the period as one and a "More statuses" state - no longer the search, a
    scope value, the star or the tree.
  - A second row (`dim-line-chips`) shows while anything narrows: the count sentence (kept visually hidden at rest as
    the live region), one chip per criterion the line does not show - each field, the period, a "More statuses" state,
    the tree's category - each a link dropping that one criterion, "Clear all" from two criteria up, "See all as a list"
    and the automatic opening's note. The chips are built by one server builder for the page and both web services
    (`chips`, `clearall` in the rows answer), and the calendar no longer writes a pill of its own.
  - The phone's copy of the view toggle is gone.
  - Fix: the Filters panel no longer scrolls inside itself (no `max-height`, no `overflow-y`), so the date calendar that
    opens inside it is never clipped at any width.
  - Fix: on a phone the hero's "More" menu opened hidden: the tab rail was a scroll container (`overflow-x: auto` below
    768px, which clips the dropdown to the rail's 50px) and the filter line (`z-index: 30`) painted over it; the rail
    is no longer a scroll container and stacks at 31.
  - Fix: a scope cell that was absent and came back was appended at the end of the line; the shared painter now keeps
    the cells in `SCOPE`'s order (and "More statuses" in the answer's), moving only what is out of place.

- **Favourites are a toggle of their own, combined with the state** (`2026100508`): the filter-line redesign's stage T1.
  - The favourites stop being a value of the state chip and become a boolean criterion, `fav=1`, ANDed with the state:
    "my favourites among the courses I am enrolled in" is one request now. It is read only for a real account (never a
    visitor nor the guest), honoured where the state chip is (a logged-in page cut in PHP) and dropped on the request
    elsewhere, counted as one filter on the badge, carried by the pager, the quick dates and a panel's call to action, and
    dropped by "Clear filters".
  - Each criterion is counted with the other applied: every state pill under the favourites in force, the favourites
    under the state chip in force.
  - The toolbar draws a star toggle on the search line, right before the Filter control (`data-region="dim-line-star"`,
    `aria-pressed`, the course card's own star, its accessible name "Favourites" with the number), only for a real
    account where the state group is offered. Without JavaScript it is a submit button posting `fav` with the value a
    press turns it to, and a hidden field carries `fav=1` through every other submission while it is on. The
    favourites pill of the state group, its star and the web service's `isfavourites` key are gone.
  - `get_category_rows` and `remember_category_state` take `fav` (a boolean); `chip` no longer accepts `favourites`.
    The rows answer carries the toggle (`favourites`: `available`, `pressed`, `count`); the visitor's service declares
    no `fav`. The remembered state stores the toggle under its own key (`fav`, true or absent).
  - Older addresses and remembered states keep working: `chip=favourites` on an address, and a remembered entry holding
    the favourites as its state, are read as the toggle with no state.

- **Default category hero colour `#0a4a85`** (`2026100507`) (9.01:1 opaque; 5.08:1 over a white photograph at the default 78% overlay).
  - Replaces `#0f6cbf` (5.36:1 opaque, 3.57:1 over white at 78%): `branding::DEFAULT_BG`, the `bgcolour` column default,
    the templates' examples and the tests' numbers. The folder watermark on the default band is .20 again (was .09). A 60%
    overlay cannot reach 4.5:1 with any colour (3.27:1 here), so it stays a manager's explicit choice that D31 measures.

- **The competency path clears core's floated "Path:" label** (`2026100507`): on the course competencies page the
  "Upon course completion" selector no longer wraps beside the label.

- **The competency framework's pages and dialogues in the theme's design** (`2026100506`).
  - `scss/competency.scss`, concatenated by `lib.php`: every top-level selector scoped to the body classes
    core derives for tool_lp, report_competency and block_lp's scripts (`path-admin-tool-lp`,
    `path-report-competency`, `path-blocks-lp`), to `.block_lp` or to the theme's own `dim-comp-` classes;
    colours from the family tokens `--dimensions-*` and Bootstrap only, radius and spacing from the design
    system; every ground states its ink, and the progress bar's fill is restated for the dark mode (the
    brand ink). Core's proficiency badges, where the template stays core's, get the pill's shape and an
    icon per state.
  - Restyled copies of twenty core templates, each naming the 5.3 file it mirrors: tool_lp's
    `progress_bar`, `competency_summary`, `competency_path`, `evidence_summary`, `user_summary`,
    `linked_courses_summary`, the three navigation templates, `related_competencies`,
    `course_competency_statistics`, `template_statistics`, `competency_grader` (the rating dialogue) and
    `user_competency_summary`; report_competency's `report`, `user_competency_summary` and
    `user_course_navigation`; block_lp's `summary` and its two review pages. Every data-region,
    data-action, data-* attribute, id and form name core's AMD and Behat read is kept. Proficiency is said
    in words with an icon (the breakdown report's green cell is gone); a progress bar is named by its own
    sentence and prints its percentage. No renderer is overridden.
  - One language string, `competency_notproficient`. Tests `competency_scss_test`,
    `competency_templates_test`, `competency_render_test`, the Behat feature
    `theme_dimensions_competency.feature`, and mutation gates `comp_grader_rate_action`,
    `comp_evidence_delete_action` and `comp_report_cell_hook`.
- **Family design tokens `--dimensions-*`; crests answered through block_compass's hook** (`2026100505`).
  - `scss/post.scss` declares the 54 family tokens local_dimensions and block_dimensions will read as
    `var(--dimensions-x, <their own chain>)`: 33 shared (surfaces, line, ink, accent, the brand, the focus
    ring, the five tone families, shadow, scrim) and 21 read by local_dimensions alone (motion and the six
    enrolment states, which are the category showcase's state badges in both modes). Light values on
    `:root`, `body` and `.modal`; dark values on the same roots under `:root[data-bs-theme="dark"]`. One
    new design system token, `--dim-ds-shadow-rgb` (the navy's channels). `docs/tokens.md` is the public
    contract, and `tests/local/family_tokens_test.php` holds the names, the roots, the values and the
    document against each other.
  - block_compass asks for the crests of its cards through its own hook, `\block_compass\hook\course_badges`
    (5.3): `classes/local/hook/block_compass/course_badges.php` answers it from
    `theme_dimensions_course_badges()`, whose viewer filter is unchanged, and reports a fault instead of
    throwing. The block stays optional: the registration in `db/hooks.php` is inert without it, and CI
    installs `block_compass` (`MOODLE_503_STABLE`) only to exercise the callback. Mutation gates
    `compass_hook_viewer_path` and `compass_hook_catch`.
- **Landing pages, English identifiers** (`2026100504`). The theme has no install base yet, so
  `install.xml`, `install.php` and the field definitions change in place, with no upgrade step:
  - "hotsite" is "landing" in code and "landing page" in prose: `classes/local/landing/`,
    `landingfields`, `output\landing_page`, `output\landing_guestentry`, the route
    `/theme_dimensions/landing/{course}` (`route\controller\landing`), the script `landing.php`, the
    shortlink types `landing` and `landingguest`, the AMD module `landingguest`, `scss/landing.scss`
    and its `dimensions-landing__*` classes, the lang keys `landing_*` and `landingfield_*`, the
    recommendation `dimensions_landingaddresses`, the config key `landingcfcategoryid`. The custom
    field category reads "Course landing page".
  - The provisioned course custom fields have English short names prefixed `dimensions_`
    (`dimensions_model`, `dimensions_modality`, `dimensions_workload`, `dimensions_audience`,
    `dimensions_format`, `dimensions_liveclasses`, `dimensions_crest_1` to `_4`,
    `dimensions_shareimage`, `dimensions_publicdescription`, ...), and every Portuguese identifier
    of the code is English ("brasao" is "crest").
  - The category branding column `chamada` is `tagline`.
  - The course notice's custom properties are `--dim-notice-*`; its own page gate is the "course
    home" (`builder::is_course_home()`).
  - The backup elements of the picture rows are named `picture`.
- **Structural de-brand** (`2026100503`):
  - The login page's CPF mask moved to auth_loginsteps (its setting `logincpfmask`, with the same
    `?nocpf=1` bypass). The theme drops `amd/src/logincpf.js`, the setting `logincpfvalidation` and
    its strings, the bypass parameter and its session key, and the module arming in
    `render_login()`; the login page, its panel, the ways in, the failed-login hint and the local
    identity provider marks stay. The local route reads "Sign in with your username".
  - Neutral default palette: the theme assigns no `$primary` (Boost Union's brand colour, a
    flavour's, or Boost's default decide), and an unbranded category's band is Boost's default
    primary `#0f6cbf` with white ink (5.36:1) instead of the institutional navy, in
    `branding::DEFAULT_BG`, the `bgcolour` column default and the templates' examples. The navbar
    style's "navy" option reads "Dark navbar in the brand colour".
  - customfield_picture is optional: no longer in `$plugin->dependencies`. Without it (or with the
    Picture type disabled) the four badges and the share picture are not provisioned and not drawn;
    the recommendation reports the type as recommended (a notice), and the tests that need it skip
    themselves. CI keeps installing it.
  - Design-system tokens namespaced: the 49 unprefixed aliases declared on `:root`
    (`--surface-page`, `--text-body`, `--text-muted`, `--radius-*`, `--space-*`, ...) and focus
    mode's local scale are `--dim-ds-*` now.
  - Neutral copy: "organisation" for "corporation" in both packs, and generic defaults for the
    login panel's title and the identity provider route's audience.
- **Ported to Moodle 5.3** (`2026100502`): requires `2026100500`, supports `[503, 503]`, on Boost
  Union's `upgrade-503` branch until Boost Union tags its 5.3 release; CI runs `MOODLE_503_STABLE`
  with customfield_picture `master` and local_page `main`.
  - Focus mode follows core's linear navigation (topics and weeks, on by default): previous, next
    and the manual completion button are in core's sticky footer, the bar carries the completion
    status core updates from it, and the theme's own previous/next row is drawn only where linear
    navigation is off, so the page never shows two.
  - The focus page's course index keeps its controls, passed in 5.3's `drawercontrols` block.
  - The navbar shows the user's name once: core 5.3's first name beside the avatar is dropped where
    the theme already shows the full name.
  - The course notice reads the switched role through `\core\user::get_user_navigation_info()`;
    `user_get_user_navigation_info()` is deprecated in 5.3. The profile rule's test asks
    `\core\user::can_view_profile()` for the same reason.
  - Tests: Font Awesome's icon names are read from `lib/bundles/fontawesome`, the category page's
    tab rows are asserted per component (`core/primarymoremenu`, `core/secondarymoremenu`), and
    Boost Union's retired `activitynavigation` setting is no longer set; `loginshell_test` declares
    its coverage with `#[CoversClass]`, as PHPUnit 11 deprecates doc-comment metadata.
- **First public import.** `theme_dimensions` is derived from a private Boost Union child theme,
  renamed throughout for its life as a community theme. Its feature set equals that theme's on
  Moodle 5.2: the custom login page, the category showcase, the course landing pages, focus mode,
  the course notice, the profile access rule, guest access, Open Graph tags and the pages strip.
  The private theme's history is not carried over.
- **The version line restarts at `2026100500`**, release `v5.3-r1-dev`, with Moodle 5.3 as the
  next base once Boost Union releases its 5.3 version.
