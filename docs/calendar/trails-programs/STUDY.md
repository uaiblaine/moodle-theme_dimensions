# Programs (tool_muprog) in the calendar's Trails view: study and proposal

Status: **design accepted, nothing implemented** (2026-12-08). The owner accepted the recommendation of every
decision D1 to D14 (section 9); the plan in section 10 builds on them.

Read from: `theme_dimensions` `origin/main` at `0c2c92a6`; `moodle-tool_muprog` `MOODLE_503_DEV` at `6c094cb`;
`moodle-local_unlistedcourses` `origin/MOODLE_503_STABLE`. Everything below comes from reading the source: no test,
stack or browser was run.

Paths without a prefix are the theme's. `muprog:` is `moodle-tool_muprog`, `ulc:` is
`moodle-local_unlistedcourses` on its 5.3 branch.

Mockup: see section 11.

## 0. Summary

- A **program is a trail row of its own kind**, built from the viewer's own **allocation**, beside the subcourse
  trails. It is never a course, so nothing about trail courses changes.
- A program's **dates are the allocation's** (start, due, end), recorded per person. **Program items carry no
  date.** A step gets a bar only where its course schedules something inside the allocation's window.
- A program has **structure a trail does not** (sets with completion rules, non-course items, dependencies). It is
  drawn as set headings, step icons, and connectors that follow the recorded dependency only. A dependency may
  name a whole set, which is said in words.
- **Only the current user's allocations** are read. No program is shown to anybody for being able to manage it.
- **4 flat statements** of muprog data for a page with programs, plus the course, gate and cover reads (shared with
  the trails after a refactor) and up to 2 of local_unlistedcourses'. **No new cache**: nothing to invalidate.
- The client needs a **kind** and a **unique key** on trails and steps: today the trail id is a course id and the
  step id a course module id, and program ids would collide with both.

## 1. The two models

### 1.1 A trail today

A course whose page model is Trail; its steps are its `mod_subcourse` activities, in course order
(`classes/local/trail/trail.php:125-186`). A step has `cmid`, name, referenced course, `start` (course start),
`end` (expected completion date, else course end) (`classes/local/trail/step.php:56-73`). States are `done`,
`current`, `late`, `locked`, `upcoming` (`classes/local/trail/progress.php:50-64,125-169`), given only to a learner
enrolled in the trail course (`classes/local/calendar/trails.php:182-193`).

### 1.2 A program

| Thing | Where | Facts |
|---|---|---|
| Program | `muprog:db/install.xml` `tool_muprog_program` | `contextid` (system or category), `fullname`, `archived`, `draft`; date **rules** in `startdatejson`, `duedatejson`, `enddatejson`; `itemscount`. No revision or `timemodified` column |
| Item | `tool_muprog_item` | `type` `top`, `set`, `course`, `attendance`, `credits`; `courseid`; `previtemid` (the item to complete first); order and rule in the parent's `sequencejson`; `points`, `completiondelay`. **No date** |
| Set rule | `muprog:classes/local/content/set.php:35-41,129-215` | all in order, all in any order, at least N, minimum points |
| Allocation | `tool_muprog_allocation` | one per program and user; `timestart`, `timedue`, `timeend`, `timecompleted`, `archived`, `itemscompleted` |
| Item completion | `tool_muprog_completion` | per allocation and item; `timecompleted` **may be in the future** (completion delay: `muprog:classes/local/allocation.php:617,685`) |

- The allocation's dates are computed once, from the program's rules, when it is made
  (`muprog:classes/local/source/base.php:305-310`, over the helpers at `classes/local/allocation.php:104-163`), and
  may be edited per allocation. **The calendar reads the
  allocation, never the rules.**
- Allocation gives a **suspended** enrolment on the program's `enrol_muprog` instance of every course
  (`muprog:classes/local/allocation.php:469`). The sync activates it once the allocation has started and the previous
  item is complete (`:752-764`), and suspends it again for an archived, future or ended allocation (`:497`).
- A course completion is copied to the program whatever the order (`muprog:classes/local/allocation.php:617-621`):
  `previtemid` gates **access**, not credit.
- **`previtemid` may name a set** (`muprog:classes/local/content/top.php:1082`, `content/set.php:246-253,325`). A set
  row never carries one: the predecessor is passed down to its children (every child of an unordered set, the first of
  an ordered one), and whatever follows a set names the set's id. The unsuspend rule reads the course item's own
  `previtemid` only, with no ancestor check, so the second child of a waiting ordered set waits on the first alone.
- The sync runs from the write APIs, from events (`muprog:classes/local/event_observer.php:103-129`), on viewing
  the program page (`muprog:my/program.php:91`) and from an hourly task (`muprog:db/tasks.php:34-35`,
  `muprog:classes/task/cron.php:60`). A release **by date** with nobody acting therefore lands up to an hour late, or
  whenever cron next runs.
- Events: `program_created/updated/released/archived/restored/deleted/viewed` and
  `allocation_created/updated/completed/archived/restored/deleted/viewed` (`muprog:classes/event/`).
- muprog already writes **user calendar events** for start, due and end, and deletes them on completion
  (`muprog:classes/local/calendar.php:51-142`, `allocation.php:880`).
- Learner visibility, as the plugin applies it: `get_my_allocations()` = allocations not archived of programs not
  archived, narrowed by tenant (`muprog:classes/local/allocation.php:1344-1367`). The calendar calls it rather than
  copying its conditions (the plugin's own caller is `muprog:classes/output/my/renderer.php:271`). A program page
  needs login, not guest, a program not archived or draft and a live allocation (`muprog:my/program.php:35-105`). No
  capability is needed for one's own. `tool/muprog:view` is the management interface; `tool/muprog:viewuserprograms`
  (user context) is for other people's (`muprog:db/access.php`, `my/program.php:110`).

## 2. What a program maps to (question 1)

| Trails concept | Program |
|---|---|
| Trail row | The viewer's allocation to a program. Name: `format_string(program.fullname)` in the program's context. Link "Ver programa": `/admin/tool/muprog/my/program.php?id=<programid>` |
| Category chip | The program's category context; none for a system program |
| Steps | The leaf items (course, attendance, credits) in the tree order of `sequencejson` |
| Sets | A heading row inside the program carrying the set's rule, in muprog's own strings (`sequencetype_*`); its steps indented. Deeper than one level: the heading reads the path ("Eletivas › Idiomas") |
| Period | `first` = allocation `timestart`; `last` = `timecompleted` when completed, else `timeend`; open when neither |
| Due date | A milestone on the **program row** (`timedue`), never on every step |
| Progress | Done steps over steps drawn. The row says completed from `allocation.timecompleted` alone, which a set rule may reach with steps left |
| Connectors | Only where a step's `previtemid` names the step drawn directly above it. Any other dependency (a set, a step further up, several children of one predecessor) is said in words |
| Step link and cover | Course steps only: the course's landing or enrolment page (`links::page()`), the showcase's cover |

### 2.1 Step dates

Items have no date, and a course's own dates are often meaningless for one person's allocation (a start date in the
past, no end). The rule (decision D2):

1. A course step **has a bar** only when its course schedules something inside the allocation's window: an end date,
   or a start date later than the allocation's start.
2. The bar is the course's window **clipped** to the allocation's: `start = max(course.startdate, timestart)`,
   `end = min(course.enddate, timeend)` over the values that are set. Where the two do not meet, no bar.
3. A done step has a diamond on its `tool_muprog_completion.timecompleted`, with or without a bar.
4. Otherwise the row reads "Sem datas próprias": the program row's bar is the schedule.

Attendance and credits steps never have a bar. `step::$expected` (activity expected date) has no program equivalent.

### 2.2 Program states

Mirrors the order of `muprog:classes/local/allocation.php:1240-1265` (archived ones are not read at all). A test
compares each fixture with `allocation::get_completion_status_plain()`, so the mirror cannot drift.

| Order | Condition | Label (muprog's string) |
|---|---|---|
| 1 | `timecompleted` set | Concluído |
| 2 | `timestart` in the future | Ainda não aberto |
| 3 | `timeend` passed | Não concluído |
| 4 | `timedue` passed | Em atraso |
| 5 | otherwise | Aberto (no chip) |

### 2.3 Step states

First match wins.

| State | Recorded fact | Drawn as |
|---|---|---|
| done | a completion row with `timecompleted <= now` | done |
| not required (new) | not done, and an ancestor set has a completion row that is effective | quiet, "Não é mais exigida" |
| closed (new) | `timeend` passed | quiet, "Encerrada" |
| locked | course step: the course is locked and **this program's** entry is locked. Attendance or credits step: the allocation has not started | "A liberar" plus the reason below |
| late | the next step while the program is overdue, or a step whose own bar has ended | late |
| current | the first step left that is open, once the allocation has started | current ("Próximo passo") |
| upcoming | any later open step | upcoming |

**Which lock.** `programlock::locked()` answers per course, not per program: its date is that of the first locked entry
of any of the viewer's programs (`classes/local/programlock.php:62-98`, `ulc:classes/access.php:1362-1364`). A course
in two programs would show the other one's date. So the reader takes the entry for **this `programid`** from
local_unlistedcourses' `access::get_program_courses()` (`ulc:classes/access.php:1219`, the same memoised read), and
`programlock` gains that accessor rather than a second reader of the plugin.

Reasons, in order:

- the allocation has not started: "Liberado em {timestart}" (this allocation's own date);
- else `previtemid` set and not effectively complete: "Liberado após a etapa anterior"; when it names a **set**,
  "Liberado após o conjunto {nome}" (new). With the predecessor not drawn, the first wording and no name;
- else: **"Aguardando liberação"** (new). This is the gap between a fact and the sync: a start date that has passed, or
  a predecessor's completion delay that has elapsed, while the enrolment is still suspended
  (`ulc:classes/access.php:1317-1349`). Today's two strings would be wrong here.

The lock is never derived in the theme: it is local_unlistedcourses' answer, whose precedence (any other active,
scheduled or pending enrolment wins) is the plugin's. A course the viewer can already enter by another method is
therefore not locked, even where this program would still hold it back, which matches the credit rule above.

`completiondelay`: a future completion row is not done. muprog's own percentage counts it (`allocation.itemscompleted`
counts any row), so the calendar's count may differ from the program page's by those pending rows. The popover of such
a step says "Conclusão registrada, vale a partir de {data}".

## 3. Who sees which program (question 2)

### 3.1 The rule

A program is in the answer when **all** hold, each read on every request:

1. The site has programs: `tool_muprog` installed and active (`mulib::is_muprog_active()`), `enrol_muprog` enabled,
   and the theme's setting on.
2. The viewer is a real account, and the scope's viewer is `$USER` (`classes/local/calendar/trails.php:150`).
3. `tool_muprog\local\allocation::get_my_allocations()` returns the allocation (own, not archived, program not
   archived, tenant rule). Called, not copied, so the tenant rule stays the plugin's.
4. The program is not a draft (not in that helper; a draft has no allocations, but the program page refuses it and so
   does the calendar).
5. The category narrowing admits the program's context (decision D8).
6. At least one step is drawn and the period meets the window asked, as for a trail
   (`classes/local/calendar/trails.php:207-210`).

Nobody else: not `tool/muprog:view`, not `tool/muprog:allocate`, not a site administrator without an allocation, not a
catalogue-visible program, not a pending allocation request. No user id is ever posted.

The trail view's own rule `shown_to()` (`:387-425`) does not apply: it decides which **courses** an account has a tie
to, and the allocation is the program's tie.

### 3.2 Which steps

A course step is drawn when the showcase's gate admits its course (`population::admitted()` over the root scope,
`classes/local/category/population.php:1209`), the same rule as a trail step (`docs/trail/PLAN.md` section 6). Consequences:

- locked or active program course, even unlisted: admitted (local_unlistedcourses keeps a locked course
  discoverable, `ulc:classes/access.php:880-890`);
- hidden course or hidden category: not drawn, unless core lets this account see it;
- unlisted course after the allocation ended, with no other tie: not drawn;
- a deleted course (muprog keeps the item: `event_observer.php:64`): not drawn.

A withheld step leaves no gap, no count and no name: positions and "x de y" are over the steps drawn, and a set whose
children are not all drawn **omits its rule text** ("Pelo menos 3" beside two steps would tell of the third).
muprog's own program page names every item whatever the course's visibility
(`muprog:classes/output/my/renderer.php`, `render_user_progress()`), so "Ver programa" is where the learner finds
the full list. Decision D4.

Attendance and credits steps have no course: they are drawn with the item's stored name, formatted in the program's
context.

### 3.3 The nine answers of secure-by-design

1. **Who may call, from where?** A logged-in real account, through `theme_dimensions_get_calendar_trails`
   (`classes/external/get_calendar_trails.php:124-140`: shape refusal, `require_login`, guest refused, system
   context, view enabled) and the page's first paint and no-JavaScript list. The public calendar has no Trails. No
   capability: the effect is reading one's own allocation.
2. **Which object decides the context?** The allocation row of `$USER`. A posted `program` id only narrows the rows
   already built for this account; an id that is not theirs answers exactly like one that does not exist (no rows,
   not in `options`).
3. **Which recorded facts?** The allocation's dates and flags (not the program's date rules); the completion rows (not
   course completion, not `itemscompleted`); the enrolment through local_unlistedcourses' `locked` (not the dates);
   the program's `archived` and `draft`. Nothing per viewer is cached across requests: an allocation that ends changes
   no enrolment row.
4. **Other doors to the same effect?** The service, the server's first paint, the no-JavaScript list, a shared
   address (`program=<id>`): one function builds the program rows and all four call it. The landing page's
   "Ver no calendário" is for trail courses only and does not change.
5. **What may the client post?** Adds one parameter, `program` (`PARAM_INT`, default 0), mutually exclusive with
   `trail` (both set: refused before login, as a bad `months` is). Nothing is stored.
6. **The interface's sequence?** Open the view, ask the next months, choose one item in the picker (`program=`), Back
   and Forward. Each is the same read; none writes.
7. **What is created and removed?** Nothing: no table, file, cache entry, task or preference.
8. **Where is a refusal?** The existing ones, before any read. A site without programs, or a viewer without
   allocations, gets a normal answer with no program row, never an error. A program with broken structure (an item
   outside the tree, an unknown type) is read as far as the tree goes and the rest skipped; it must not throw, since
   one bad program would take down the whole view (`muprog:classes/local/content/top.php:92-150` throws
   `coding_exception`, which is why the calendar does not use that loader).
9. **What leaves, to whom?** To the viewer only: program, set and item names (plain, through `format_string` with
   `escape => false`, printed by React as text; escaped once in the no-JavaScript template), their own dates and
   states, course names and covers the gate admitted, and addresses built by the server. No other person's data, no
   description, no allocation source, no per-item points and no point totals. A points set's rule does print its
   required minimum, as muprog's own page does.

Two things the calendar must **not** do, both of which the program page does: call `fix_user_enrolments()` (a write on
read, `muprog:my/program.php:91`) and trigger `allocation_viewed` (`:137`).

## 4. Cost at scale (question 3)

### 4.1 Statements

Today: candidates, gate, enrolments, the view's rule batches, the steps' rows and gate, completions, covers
(`classes/local/calendar/trails.php:72-76`), plus the `{subcourse}` read (`classes/local/trail/trail.php:113-121`).
Programs add, **flat in the number of programs, sets and steps**:

| Read | Statements | Note |
|---|---|---|
| the viewer's allocations | 1 | `get_my_allocations()` returns `pa.*` only; 0 when muprog is inactive (a config read) |
| their programs and contexts | 1 | one `IN`, context preload columns in the same row; `draft = 0` |
| all their items | 1 | one `IN` on `programid`; the tree is walked in PHP |
| their completion rows | 1 | one `IN` on `allocationid`, served by the foreign key's index |
| step courses' rows, gate, covers, categories | see note | **needs a refactor**: `display::many()` takes `trail` objects (`classes/local/trail/display.php:100-117`) and `answer()` returns early with no trail (`calendar/trails.php:155-180`). Stage P2 lets both sources hand their course ids to one batch; a page with programs and no trail pays these reads once |
| program locks | 0 to 2 | memoised per viewer and request by local_unlistedcourses |

A viewer with no allocation costs **1** statement; a site without muprog, **0**.

Bounds (decision D12): at most 20 programs an answer and 60 steps a program, each saying so when cut. A user's
allocations are normally few; cohort and certification sources can make them many.

### 4.2 Caches

**Nothing new in MUC.** The fleet rule is to cache what is expensive to derive and the same for everybody. The only
such thing here is a program's tree, and it is one indexed statement for all of the viewer's programs together. A
cache would need invalidation that muprog does not make easy: there is no revision column, content writes raise
`program_updated` (`muprog:classes/local/content/top.php`, `append_*`, `update_*`, `move_item`, `delete_item`) but a
course rename rewrites item names with no event (`event_observer.php:54`). Revisit only with a measurement; the key
would be the program id, dropped on `program_updated` and `program_deleted`.

Per viewer, nothing is kept across requests (answer 3 above).

### 4.3 Cluster-first

- Stores written: **none**. Nothing node-local, nothing under `localcachedir`, no lock, no task.
- Several web nodes: every answer comes from the database; local_unlistedcourses' memo is per request.
- A cold node: the same statements, plus core's usual cold caches.
- An ephemeral cron: the theme has no task. muprog's own sync is what releases a course by date; until it runs, the
  step reads "Aguardando liberação" (section 2.3), which is true.
- Check on the mini cluster in stage P1: allocate with a start two minutes ahead, read the view on both nodes before
  and after a cron container runs.

## 5. Programs and subcourse trails together (question 4)

- **One list.** Programs and trails sort together by first date, then name, then kind and id
  (`trails.php:259-260` today). Each row carries a kind chip ("Programa" with `fa-cubes`, muprog's own icon;
  "Trilha" with `fa-route`).
- **No de-duplication.** A course that is a program item and a trail step shows in both: they are two obligations,
  with different windows and states. Its popover adds "Também em: {nome}", computed only from rows already in this
  answer, so it can name nothing the viewer was not shown.
- A course that is **itself a trail** and also a program item: a program step (linking to the trail's landing page)
  and a trail row. Same rule.
- A course **twice in one program** (the management picker prevents it,
  `muprog:classes/muform/autocomplete/item_create_course_courseids.php`, `pi.id IS NULL`; the API's `append_course()`
  does not): two steps, so **steps are keyed by item id**, never by course.
- The same completion may mark both: course completion feeds the program item
  (`allocation.php:617-621`) and a subcourse activity's own rule. Where the two disagree each row follows its own
  recorded fact; the theme reconciles nothing.
- **Month and week** keep muprog's own start, due and end events, which are the viewer's own calendar events (not
  checked in a running site: stage P4). Trails is its own mode, so nothing is drawn twice
  (the rule of `docs/trail/PLAN.md` section 7 for `expectcompletionon`).
- The **picker** "Trilha" becomes "Trilha ou programa" with two groups (decision D10). "Só as minhas" keeps every
  program, since each is the viewer's.
- **Offering the view**: today `trails_offered()` requires mod_subcourse (`classes/local/calendar/page.php:335-337`).
  It becomes: view enabled, and trail courses available **or** programs available. The two readers are independent:
  either may be absent.

## 6. What must change in the wire and the client

| Today | Problem | Change |
|---|---|---|
| `trails[].id` is a course id, used for the merge by id and the folds (`js/esm/src/calendar/trails.ts:547-558,1259-1326`) and for React keys, `data-trail`, the DOM id `dim-cal-trailsteps-<id>` and the picker (`TrailView.tsx:349,1050-1053,1195,1325-1327`) | program 12 and course 12 collide | Add `kind` (`trail`, `program`) and `key` (`t12`, `p12`); every client map and DOM id uses `key` |
| `steps[].cmid`, assumed unique across the **whole** answer (`TrailView.tsx:856-862,952,1007`) | a program step has no cmid | Add `steps[].key` (`m345`, `i88`); keep `cmid` out of client logic |
| URL `trail=<id>`, digits only (`trails.ts:346-389`, `page.php:436-438`) | cannot name a program | Add `program=<id>`, same shape rule |
| flat `steps[]`, `position` only | no sets | Add `groups[]` per program (`key`, `label`, `rule`, `depth`) and `steps[].group` |
| connectors join consecutive steps (`trails.ts:1229-1250`) | false order in a program | Add `steps[].after` (the key of the step directly above, or ''); programs send it only for that dependency, trails always. Any other dependency travels as words (`steps[].waits`) |
| five states | two more | `notrequired`, `closed`, each with a token pair and a legend entry |
| wording says courses or trails (`calendar_trailposition`, `calendar_trailtoggle`, `calendar_trailheading`, `calendar_trailcountone`/`many`) | steps are not all courses, rows not all trails | `calendar_trailheading` "Trilhas e programas"; program wording says "etapa" |
| phone: one segment per step | slivers past about 30 steps | a single bar past 20 steps |

The service's return structure is an allowlist, so every key above is declared there, with a `version.php` bump and a
rebuild of `js/esm`.

## 7. Reading muprog without depending on it

Optional, as mod_subcourse is: no `$plugin->dependencies`. One class, `local\programs\programs`, is the only reader:
availability, allocations, structure, completions. It calls `allocation::get_my_allocations()` and reads the tables;
the tree walk mirrors `set::init_from_record()` (`muprog:classes/local/content/set.php:129-215`) and a test compares
it with `program::load_content()` on a nested fixture, so upstream changes redden here.

Tests drive muprog's generator through the trait the theme already has (`tests/local/programfixture.php`). They run
where `.mdl-ci.yml` installs tool_muprog (local gate and mutation sweep) and **skip on GitHub**, so program gates read
green there. The `ref` pinned in `.mdl-ci.yml` (`b624e05`) is behind the checkout (`6c094cb`): move it in stage P1.

## 8. Related, outside this change

- The switch labels asked for in the mockup, "Mês / Semana / Trilhas / **Ao vivo**": today pt_br says **"Grade"**
  (`calendar_viewguide`, en "Guide"), the `calendar-g4` worktree still says "Grade", and no button of the switch has
  an icon (`ViewSwitch.tsx:72-79`, `templates/calendar_page.mustache:199-208`). `calendar_guidelive` already reads
  "Ao vivo" as a session's state, so the view and the state would share the words. This rename and the icons
  (`fa-route`, `fa-video`) are a small stage of their own (P0), to be agreed with the session working on the Guide.
- `local_unlistedcourses`' program page and block_compass are unaffected.

## 9. Decisions

Taken by the owner on 2026-12-08: the "Accepted" column of every row. The new lock reason "Liberado após o conjunto
{nome}", raised with the same report, is recorded as accepted with them.

| # | Question | Accepted | Rejected alternative |
|---|---|---|---|
| D1 | Which programs appear? | Only the viewer's own allocations (not archived, not draft) | Also catalogue programs the viewer could join: no allocation, so no dates to draw |
| D2 | Step dates | A bar only when the course schedules something inside the allocation window, clipped to it; completion as a diamond | No step bars at all (only the program row); or always the course's dates |
| D3 | What is "late"? | Program chip "Em atraso" and the next step late; later steps stay "A seguir" | Every step left turns late after the due date |
| D4 | A step whose course the showcase gate refuses | Not drawn, as a trail step; set rule text omitted | Draw its name without a link, as muprog's program page does |
| D5 | Sets | Heading rows with the rule, one indent level | Flat list with the set's name as a prefix |
| D6 | Attendance and credits items | Drawn as steps with their icon, no link, no numbers | Course items only (the count would then disagree with the program) |
| D7 | A completed program | Its period ends at completion, so it leaves later months | Runs to `timeend`, or forever when open |
| D8 | Category filter | The program's category context; system programs appear only unfiltered | Match when any step course is in the filtered categories |
| D9 | A course in a trail and a program | Show both, with "Também em" in the popover | Show it once, in the program |
| D10 | Picker and filters | One picker with two groups; no new control | A "Mostrar: tudo / trilhas / programas" segmented control |
| D11 | Site setting | "Programs in Trails", on unless switched off | Off by default |
| D12 | Bounds | 20 programs, 60 steps a program, said when cut | No cap |
| D13 | The new states' names | "Não é mais exigida", "Encerrada", "Aguardando liberação" | Reuse "Concluído" / "Bloqueado" |
| D14 | The "Ao vivo" rename and icons | Its own small stage, before P1 | Fold into the Guide's G4 |

## 10. Staged plan

Every stage: tests of refusals first; `security-diff-read` before the push where marked; mutation gates with
`mdl mutate moodle-theme_dimensions mutations/gates.conf --fast --changed <base>` on PostgreSQL and MariaDB; commits
with `[skip ci]`, only on the owner's word. m503 and m503b hold demo data: no upgrade there without asking.

### P0. Switch labels and icons (tier 2; gate: one full leg with `--behat`)

"Grade" to "Ao vivo", `fa-route` and `fa-video` on the client's and the server's switch. Carried by the Guide's
U1 change instead of a branch of its own (commit `f8e081ab`, branch `calendar-aovivo`, not merged on 2026-12-08);
the live state of a session is renamed "No ar" there.
Tests: the switch's accessible names in `TrailView.test.tsx` and `GuideView.test.tsx`; the calendar feature.

### P1. The reader (tier 3: SQL; gate: matrix; security-diff-read)

`classes/local/programs/`: availability, allocations, structure, completions, states. No UI, no wire change.

| Test | Gate (delete it, a test reddens) |
|---|---|
| no muprog, inactive muprog, `enrol_muprog` off: nothing, 0 statements | each availability term |
| another user's allocation never appears; scope viewer other than `$USER` answers nothing | the viewer guard |
| archived allocation, archived program, draft program, beside a live control | each term |
| a nested program: same order, groups and `previtemid` as `program::load_content()` | the tree walk |
| a predecessor that is a set, one withheld, one further up: words, and no connector | each branch |
| a course in two programs with different start dates: each row shows its own lock and date | the `programid` match |
| attendance and credits steps of an allocation not started are locked, none is current | the start term |
| broken structure (orphan item, unknown type, missing course) does not throw | each skip |
| done needs `timecompleted <= now`; delayed row is not done | the comparison |
| each program state equals muprog's own status; each step state, first match wins | the order of the table |
| "Aguardando liberação": start passed, sync not run, no previous item | the third reason |
| hidden course and ended unlisted course not drawn, locked unlisted course drawn, control listed | the gate call |
| set rule text omitted when a child is withheld | the condition |
| 2 and 8 programs, 3 and 30 steps cost the same statements (`perf_get_reads()`) | the batching |
| caps: 21 programs, 61 steps | each cap |

### P2. The wire, server side (tier 3: web service; gate: matrix; security-diff-read)

`kind`, `key`, `groups`, `after`, the two states, `program` parameter, `trails_offered()`, the setting, the
no-JavaScript list. Client updated only to key by `key`.
Tests: the return structure allowlist (a key added to the builder and not declared fails); `program` and `trail`
together refused before login; another user's program id answers like a missing one; guest and visitor refused;
offered with only programs, with only trails, with neither; sort order; the picker's groups name no program the
rows rule refuses; window rule with completed, ended and open programs (D7); category narrowing (D8).

### P3. The client (tier 2; gate: full leg with `--behat`)

Kind chip, program bar and due milestone, set headings, step icons, dependency connectors, new states, popover
("Ver programa", "Também em"), picker groups, phone agenda.
Jest: two kinds with equal numeric ids stay apart (folds, DOM ids, popover, hover pairing); connectors only from
`after`; step with no bar; completion diamond; phone past 20 steps. Behat smoke: a learner with one trail and one
program opens the view, opens a step, follows "Ver programa".
Accessibility: every state is said in words, never by colour alone; the set heading is in the reading order.

### P4. Proof in a running site (no code; on a stack the owner allows)

Both themes' colour modes, phone width, a program built with muprog's interface, a release by date across a cron run
on the mini cluster.

## 11. Mockup

A private design canvas, kept outside this repository, with fictitious data. Artboards: desktop with a program beside a
subcourse trail; the step popover and the state catalogue; the phone.
