# The Workshop activity in the theme

The study behind this feature was made in December 2026 over real pages of the activity in Moodle 5.3. This file keeps
what the code cannot say: the decisions, what was measured and what comes next.

## Decisions

| Decision | Reason |
|---|---|
| Assessing stays on its own page and is not moved to a dialogue | The form carries editors, file areas and a rubric as long as the work; a dialogue closed by mistake loses them. |
| One switch for the site, off by default | The activity is core's and its pages are known to teachers; a site chooses when to change them. |
| Core's markup is wrapped, never rewritten | The four grading strategies and any added one keep working, and core may change its forms. |

## Stage 1: the desk, and the phone

The work beside its assessment on `assessment.php` and `exassessment.php`, and the activity page on a phone.

Measured on copies of real pages in Chrome and in WebKit, with a grid and a list rubric, accumulative grading, comments
and number of errors, an example, an assessment that is only read, and the teacher's page with its own form:

| What | Core | Stage 1 |
|---|---|---|
| Page or column wider than its place at 1440 and 1024 pixels | - | none |
| Top of the first criterion, 1440 pixels | about 2,550 px | 563 to 576 px |
| Phase board of a learner on a 390 pixel screen | 1,165 px | 438 px |
| Width of the activity page on that screen | 487 px | 390 px |

On a phone, without JavaScript, the work and the form follow each other: stage 1 does not shorten the way to the first
criterion there, and must not lengthen it, which is why the wider padding is for the two columns alone.

## Stage 1b: the panel of live allocation

`workshopallocation_live` shows a participant what to do next over the work just saved, and a teacher who was left without
work. The owner drew the panel; the plugin keeps core's look under any theme, and this theme brings the drawing.

| Decision | Reason |
|---|---|
| Styles alone, no template of the plugin overridden | The plugin renders the content again in the browser and changes the state on the root; a copy here would go stale without a sign. |
| Behind the same switch | With it off the activity is Moodle's, and so is what a plugin adds to it. |
| The label at 0.75rem and 600, the corners at 12 pixels | The drawing has 13 pixels and 8; the fleet's Design System decided both (`eyebrow-label.md`, `panel-popover-sheet.md`). |
| *Examples first* takes the mark of *assess*; *closed* the clock, muted | Neither is in the drawing. |
| *Outside* (in no group of the activity) takes the mark of attention of *slow* | The clock says to wait, and nothing arrives until a teacher acts. The owner's choice. |

Seen in Chrome and in WebKit at 1440 and 390 pixels, light and dark, in the eight cases the plugin can show.

## Stage 2: the learner's page

`view.php` for a learner: the five phases in a line, one card with the only thing to do now, the works to assess with the
next one marked, and beside them the learner's own work and the teacher's instructions. Once the activity is closed, the
grades, the conclusion and what the assessments marked in each criterion take the card's place.

| Decision | Reason |
|---|---|
| Who may do anything a teacher does keeps core's page | Core's page prints a report, examples to manage and the switch of phase for eight capabilities (`workshop::STAFF_CAPABILITIES`); the teacher's page answers them (stage 3). |
| Every right and deadline is asked of core's `\workshop` | The page offers nothing the page behind the button refuses. Core's own page offers a submission after its deadline and refuses it after the press. |
| The works stay hidden until the examples, or the learner's own work, are done | Core hides them for the same time. One case differs: core's page never shows them to who assesses without sending, when examples come first, though the page that assesses opens; here they are listed. |
| The criteria are not shown before a work is sent | Core does not show them; whether to is the teacher's choice, not the theme's. |
| No word about assessments that disagree | The marks of a criterion stand together with their count, and the reader sees it without being told the grade is wrong. |
| While the gradebook hides the grade, neither the grade of each assessment nor its marks are shown | The hidden grade can be worked out from them. What the assessors wrote stays, and core's page of the work is core's. |
| Assessors are numbered in the order they were given the work | Core lists them by the names it hides. |
| Marks come from the tables of core's four strategies | Another strategy shows no marks and leads to core's forms. |
| The dates of core's header are not drawn | The line of phases has them; on a phone it opens. |

Where *Live allocation* is on, who waits for a work or is in no group of the activity reads that plugin's own words.

Core defects put right on the way: the page of a colleague's work is headed "Submission" and not "My submission", and a
learner with examples to assess reads what blocks the submission.

## Stage 2: the sheet of criteria

Below the width of the two columns, on the two pages that assess, for a form that can be filled in. What the form's groups
are is said to a screen reader at every width, and for an assessment that is only read as well.

| Decision | Reason |
|---|---|
| The box core prints around the form becomes the sheet; the module puts its head and foot around the form | Nothing of core's moves, so its editors, its files, its rules and its names go on working. |
| Not modal, at most 66 % of the height, z 1050 | The work is read while it is assessed. Core's dialogues count what is open and stand above; an editor's menus are at 1300. |
| *Step 3 of 5* in the sheet, *2 of 4 criteria* in the bar | The drawing has *3 of 4* in both, but the overall feedback and the weight are steps and not criteria. |
| The head says *Criterion 3* and the criterion's text comes under it | The drawing has the criterion's title alone; core keeps one rich text, with no title to take. |
| The focus goes to the step's title at each step | It is announced, and the next Tab is the first option. |
| Enter on an option goes to the next step | In a form it sends, and before the last step that is a refusal. |
| An error of a rule of the browser is taken back as its step is left | Core asks again when the form is sent. An error of the server stays, and the head has a button to its step. |
| A press on the navbar closes the sheet | Its menus and the drawers open under z 1050. |
| Core's buttons stay in the form, at the foot of the last step | Up to four of them, two rows on a phone; the editor above is held to 12 rem so both are seen. |

What counts as answered: every group of options with one chosen; a grade other than *Choose...* (-1); where a criterion has
neither, some text. Comments beside a grade are not counted, since core does not ask for them.

A refused grid rubric says nothing in core: the message is printed only under an option that is chosen, and the row was
refused for having none. The module writes core's own message in the sheet; on a wide screen the page is still core's.

## Stage 3: the teacher's page

`view.php` for who manages any part of the activity: the phases in a line, one card with what needs them, and the lists of
the phase. The manual allocation is drawn as one row per person.

| Decision | Reason |
|---|---|
| The page waits while works may still come, and asks for the allocation once they may not | The drawing asked for it at once, but works sent afterwards would be left without an assessor. With everybody's work in, it asks at once. |
| The change of phase is a dialogue on the page that posts to core's script | It says what is missing where the decision is made. Core's page of confirmation stays behind the button for who has no script, and behind the menu of the other phases. |
| The safe button is the main one while something is missing | Changing the phase cuts people off from what they were doing. |
| The numbers are of the group in view | Core's board counts the whole activity whatever the group, and a tutor of one group reads the wrong total. |
| A tutor in no group of separate ones sees nobody | Core says so in the submission phase alone. |
| An example without the teacher's own assessment is marked | Core counts it as ready, and the learner has nothing to compare with. |
| Who has a teacher's right and also sends a work keeps core's page | It has both parts. An administrator, who may do everything without a role for it, gets the teacher's. |
| Core's report stays, folded until the activity is closed | It is the only place with every assessment in one table. |
| What is missing is said to everybody and asked only of who may do it | A tutor who may not edit the form was told that all was ready. |
| Who sent a work is told to who holds both "view all" capabilities | Core opens its list with one and fills it only with the other. |
| Works without an assessor are never called ready, the scheduled allocation included | It runs only in the submission phase, so ending the phase first means that it never runs. |
| The calculation is offered to a tutor in no group | It is of the whole activity and names nobody; core offers it too. |
| A role with `allocate` alone gets no button on the card | The tab *Submissions allocation* is on the same page. |
| A pair whose author has no row stands in the assessor's row | An author who left the course is in no list, and the pair could not be undone. |
| A pair of the manual allocation is made from the work alone | Core offers it from both sides, and the same menu twice in a row of 40 names is what makes the page heavy. |

Left out of the drawing: writing to the people who are behind, and choosing the works to publish from this page. Both need a
script of their own and are stage 5.

## Stage 4: the grades before they are released

While the grades are calculated, the teacher's page says which works to look at, lists every work with its grades on a line,
and opens each one with its assessments side by side.

What makes a sign was chosen on a class of known grades: 96 synthetic activities with 5,063 works and 18,165 assessments, then
200 others (10,682 works) no choice had seen, with the noise of a published study of peer grading.

| Sign | Rule | On those works |
|---|---|---|
| Grades far apart | A grade 40 % of the scale or more from the median of the others | 89 % of the works marked had an assessment out of place; in 44 % the final grade was wrong |
| Same grade for all | Three assessments or more, all equal, in a form of two criteria or more | 89 % of the people marked were careless; it finds 45 % of them |
| Assessments missing | Fewer made than given | A count |

| Decision | Reason |
|---|---|
| The page never says that the other works are right | 20 % of the works without a sign had a wrong grade. |
| A sign says that grades are far apart, never that an assessor is bad | A work that is hard to judge spreads the grades as well. |
| A grade corrected by each assessor's habit is not shown | It helped in one study of real classes and not in another. It waits for a class whose teacher also assesses. |
| No grade is compared where only comments are given | Core stores the full grade for everybody there. |
| An assessment without weight makes no sign, and a grade set by hand settles the work | The teacher has already decided. |
| A calculation is out of date when the mean no longer gives the stored grade | A change of weight leaves no date in core. |
| A draw of three works without a sign | When every colleague lets the same mistake pass, nobody disagrees. |
| The number of the draw is in the address | The same works are there after a reload and after reading one. |
| What was reviewed is the teacher's own preference, one per activity | Without it the list never ends. It is a mark on a screen, not a grade: nobody else sees it, and a backup does not carry it. |
| It keeps six characters of what was looked at, not the work's id | Another assessment, grade or weight brings the work back. |
| At most 222 reviews for one activity, the newest | A preference holds 1,333 characters. |
| Who may not know an author reads the works by their titles | Core's report names every participant to whoever reads the assessments; this page does not. |
| Nothing is graded here | The weight, the grade and the teacher's own assessment are set on core's pages, each one press away. |

On 1 January 2027 the rules were tried on real grades, published by Vozniuk, Holzer and Gillet in 2015: 60 reports, 1,106
grades of 57 students and four teachers who graded every report, on one scale of 1 to 5. Three, four or five colleagues were
drawn for each report, 150 times each.

| Sign | On the real grades | What followed |
|---|---|---|
| Grades far apart, as "an assessment is out of place" | Right in 88 to 92 %; a draw would be in 52 to 66 % | The rule stays |
| Grades far apart, as "the final grade is wrong" | Right in 53 to 58 %; a draw would be in 51 to 56 % | It says where to look and nothing about the grade, as the page does |
| Same grade for all | 17 % of the students with about three works, 9 % with four, 5 % with five; none of them gave one grade to all their works | Shown only where a form has two criteria or more |
| A grade corrected by each assessor's habit | As far from the teachers' as the mean is | It stays out |

A form of several criteria gives finer grades and was not tried on real ones.

## Stage 4b: the search of the people

Once the activity is closed the question is about somebody: what a work received and from whom, or which works a person was
given and what they gave. Core's report filters by the first letters of a name and does not say which work a grade was for.
One card of `view.php` answers both, and stands beside what is left to review while the grades are calculated.

| Decision | Reason |
|---|---|
| One search with two questions, *Who sent* and *Who assessed* | Both are in sight before anything is typed. Two boxes side by side leave one empty; one box with suggestions needs a script. |
| The box is always open, unlike the family's filter bar | It is the main action of the card. The owner's exception to the bar of the kit. |
| The search is in the address and has a button | It works without a script. A menu changed by pointer sends it at once; by keyboard it waits, since each arrow changes a closed menu. |
| Five rows first, the rest one press away in pages of twenty | The report and the tools under the card stay near. |
| A press on a name carries the person's id, not the name | Two people may have the same name. An id is believed only for somebody in the reader's lists. |
| Who may not know the authors finds works by title alone, and no id or name in the address tells whose one is | The list would answer what core hides. |
| Who may not know the assessors has no *Who assessed* | It is a list of them. |
| With a group in view, an assessor's works outside it are a number | A tutor reads their own group. Core's report names them. |
| With no group in view, who assessed without being a learner is listed too | A teacher's assessment counts in the grade as the others do. |
| An assessment without weight is not missing | The teacher settled it, as for the signs. |
| The line of grades and the names, not the signs, once the activity is closed | Nobody can change a grade any more, and core's page of a work opens in place of the detail. |
| Core's report starts folded | It has the same facts and the letters. It opens for who turned one of its pages. |

## Known and left alone

- Core's phase board is left for who only looks at the activity and for who both teaches and sends a work. It keeps core's
  fixed light colours in dark mode, and its links take the ink of their cell (`scss/darkrepairs.scss`).
- While a teacher writes at the very end of the page, the work's column is pushed up and its title slides under the
  navbar. A shorter column would prevent it at the cost of 40 pixels of reading everywhere.
- On a wide screen a refused grid rubric shows no message, as in core (stage 2, above).

## Next stages

5, writing to who is behind, sending, assessing the next colleague and switching phase without a reload. Each one waits for the owner's decision.
