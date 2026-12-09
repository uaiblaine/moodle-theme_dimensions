# tool_muprog's learner pages in the theme

The owner's visual study (2026-12-09, a canvas of five artboards: the program page on a desktop and a phone, the
states of each item with the lock's explanation, the states of a program, "My programs") answered here as code. The
look follows the course landing page of a trail (`landing_hero.mustache`, `landing_page.mustache`, `scss/landing.scss`)
and the fleet Design System.

## Decisions (owner, 2026-12-09)

| | Question | Answer |
|---|---|---|
| D1 | Where the code lives | The theme overrides muprog's `my` renderer and arms a hero before the header, as the landing page does. muprog keeps deciding access, syncing enrolments and logging the view. |
| D2 | The state of each item | The calendar's program reader (`local\programs\programs`, P1-P3 and #261): one rule for the Trails view and the page. |
| D3 | Numbers | No percentage. The hero says how many items are complete ("3 of 10 items complete"); a course card shows the course's own progress. No program progress bar anywhere. |
| D4 | muprog's `open` state | Labelled "In progress"; the others follow muprog ("Not open yet", "Overdue", "Not completed", "Completed"). |
| D5 | The shape of a set | "All, in order": numbered cards on a connector, as a trail. "Any order", "at least N", "minimum points": a grid of smaller cards with the rule ("1 of 2 required"). A completed set is folded. |
| D6 | The certificate | Shown: a block at the end of the page and "Download certificate" in the side card once issued (`tool_muprog_cert_issue` through tool_certificate). |
| D7 | "My programs" | Cards on top, muprog's report kept below under "All my programs". |
| D8 | The catalogue page before an allocation | Out of scope; a later study. |

## What muprog gives today

- `my/program.php` (pagetype `admin-tool-muprog-my-program`, layout `report`): checks login, the program (not draft, not
  archived), the allocation (not archived), `viewuserprograms` for another user's `userid`; repairs the enrolments,
  triggers notifications and `allocation_viewed`; then `$OUTPUT->header()` and three calls on
  `$PAGE->get_renderer('tool_muprog', 'my')`: `render_program()`, `render_user_allocation()`, `render_user_progress()`.
- `my/index.php` (pagetype `admin-tool-muprog-my-index`): tool_mureport's `user_programs` system report, with the
  catalogue button in the header actions.
- Neither page says per item whether it is locked, current or late, nor why; neither shows the certificate.

## The design

### The program page (stage A)

1. **The reader** gains one public entry, `programs::page(int $programid, int $now): ?array`: the current user's live
   allocation to that program, read with the same private steps as `answer()` (`heads()` with no category narrowing,
   `structures()`, `admitted()`, `completions()`, `program()`), answering one entry of `answer()`'s `programs` plus the
   course rows, the allocation and the program row; null for no allocation, an archived one, a draft or archived
   program, or muprog unavailable (`available()`, not `offered()`: the page does not depend on the calendar's setting).
   `groups()` gains the set's `type`, `min` and whether the set's completion is in effect (`completed`), which D5 needs;
   check that the calendar's web service returns an allowlist that ignores extra keys before adding them.
2. **The decision** is one class, `local\programs\learnerpage`: whether this page gets the theme's view. The pagetype,
   a logged-in real account (not the guest), the page's `userid` absent or the session user's own (a manager looking
   at somebody's programs keeps muprog's page), then `programs::page()`. Anything else answers null and muprog's own
   renderer draws the page untouched.
3. **Armed before the header** by a `before_http_headers` callback of its own (a new line in `db/hooks.php`, a version
   bump), into a static registry `output\program_hero` shaped like `landing_hero` (arm, current, reset). It is armed
   after muprog's page made every check, because core dispatches the hook inside `$OUTPUT->header()`.
4. **Drawn** by `core_renderer::full_header()` (the program hero after the landing hero) and by the renderer override
   `output\tool_muprog\my_renderer` (the class name core derives: test that the factory returns it): with a hero armed
   for this program, `render_program()` answers the whole body and the other two methods answer ''; otherwise each
   calls its parent.
5. **The hero**: the landing hero's classes and gradient (brand colour, notch, kicker, chips, glass blocks). Kicker:
   the program's category name, or "Program". Chips: "Program", "N sets · M items", the custom fields muprog's
   allocation view lists, when short. The glass block of items: "X of Y items complete", "Set k of n in progress", the
   segments grouped by set, each painted by its step's state. The date block: the due date (or the end, or none), the
   period, a countdown chip ("203 days left", "Overdue"). The program image, when set, as the hero's picture through
   `local\styleurl::safe()` (the theme's rule for a url in a style attribute).
6. **The side card** rises over the hero's lower edge with its notched corner: status label (D4), start, due, end,
   how the person was allocated (muprog's source, `render_allocation_source()`), "Next step", the primary button
   "Continue: <next step>" (or "Download certificate" once issued, or nothing when there is no next step), and
   "See in calendar" to the calendar's Trails view of this program.
7. **The body**: "About the program" (muprog's description, its pluginfile urls rewritten as muprog does), then
   "Program content" with the top set's rule, then one section per set (D5). A step card: number or state glyph,
   cover, name linked to the course when it can be entered, state label, the course's progress (core's
   `\core_completion\progress`, only for a course step the person can enter and has not completed), dates when the
   course has its own, and for a locked step the reason ("Released after you complete X", "Opens on <date>",
   "Waiting for release") with the explaining popover of the Design System (`panel-popover-sheet.md`). Attendance and
   credits steps have their own labels (awaiting record, present, absent, failed).
8. **The certificate** (`local\programs\certificate`): nothing unless tool_certificate is installed and the program
   has a `tool_muprog_cert` row; issued (a `tool_muprog_cert_issue` row of THIS allocation joined to its
   `tool_certificate_issues` code) is a link to `\tool_certificate\template::view_url($code)`; completed and not yet
   issued says it is being issued; otherwise says a certificate comes with completion.
9. **Phone**: one column, the side card's facts as a three-column date row, a fixed bar with the primary button.

### "My programs" (stage B)

- Armed the same way on `admin-tool-muprog-my-index` with no `userid` (or the session user's), drawn in
  `full_header()` above the page's report: a compact header, the catalogue button, the Design System's compact filter
  bar with the segmented control "In progress (n) / Completed (n) / All (n)" (links; "All" goes to the report), and
  one card per program (cover, the "Program" kind pill, status label, "X of Y items complete", the due date, the
  primary action). The report stays below under "All my programs".
- The cards read every allocation of the session user in a fixed number of statements (the reader's shape), capped.

## Cold node and fresh cron

Nothing is stored or cached: the page reads muprog's tables in a fixed number of statements per request, on any node.
No task, no file.

## Security

- The view is the session user's own allocation only; another `userid` keeps muprog's page (test both ways).
- The certificate link names an issue of this allocation only (test with another user's issue in the same program).
- Every name is plain text escaped once by the template; the description is `format_text()` as muprog does.
- The hero picture goes through `styleurl::safe()`.

## Gates

Tier 3 (new SQL over muprog's and tool_certificate's tables): `mdl ci moodle-theme_dimensions --matrix --behat`, legs
spread over the CI hosts, plus a mutation sweep with `--changed` over the new gates.
