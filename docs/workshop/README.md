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

On a phone the work and the form still follow each other: stage 1 does not shorten the way to the first criterion there,
and must not lengthen it, which is why the wider padding is for the two columns alone.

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

## Known and left alone

- A date of any activity can be wider than a phone's screen, since core keeps it on one line
  (`.activity-dates .date-item`). Stage 1 mends it on the Workshop's pages alone.
- The phase board keeps core's fixed light colours in dark mode, where some of its texts fall under the contrast minimum.
  Its replacement is a later stage.
- While a teacher writes at the very end of the page, the work's column is pushed up and its title slides under the
  navbar. A shorter column would prevent it at the cost of 40 pixels of reading everywhere.
- The headings of the assessment form skip levels, and a grid rubric's groups of options have no name. They are core's
  markup and need the next stages.

## Next stages

The activity's page as a list of what to do now, the teacher's table with filters and signs of disagreement, and saving
without a reload. Each one waits for the owner's decision.
