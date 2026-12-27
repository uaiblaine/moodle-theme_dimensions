# The channel guide: study, critique and proposal

Status: **Accepted** (2026-12-07): the owner took every recommendation of section 9 and named the providers (BBB,
Google Meet, Zoom, Jitsi). Mockup G0 made (section 11). Nothing built. Written from the theme's calendar (`docs/calendar/PROPOSAL.md`, C0-R3, the code under
`classes/local/calendar/` and `js/esm/src/calendar/`), core 5.3's `mod_bigbluebuttonbn`, and the fleet's
`mod_googlemeet`, `mod_attendance` and `mod_scheduler` checkouts. Claims about plugins that are not on the stacks
(Teams, Webex) come from their upstream documentation as remembered, are marked **(unread)**, and must be read before
an adapter is written. Zoom (`moodle-mod_zoom` v5.5.2, 2026110600) and Jitsi (`moodle-mod_jitsi` 5.5.2, 2026111901)
were read on 2026-12-07 (section 5.5).

## 1. What the owner asked for

A view of the theme's calendar in the shape of a cable TV programme guide (reference: a kids' streaming guide, rows of
channels against a time axis, a "now" line). Its public is **managers and teachers**, who want to see what is
happening **at the same time**; students see webinars, lives and activities too, but gain less from it. The theme's
course custom fields already define event courses (lives among them); **meeting plugins** of the Moodle ecosystem
(BigBlueButton, Google Meet, Zoom, ...) deserve special attention. Asked for: study, analysis, design brainstorm,
critique, a proposal, and a mockup once the open questions are settled.

## 2. Critique of the reference

What it gets right, and we keep:

- **Time runs sideways, channels run down.** Simultaneity is read along a vertical line: exactly the question a
  coordinator asks ("what is on at 16:20?").
- **One "now" line across every row**, labelled, with each current programme's progress drawn under it.
- **Stepping by half an hour** (`‹ 30m`, `Agora`, `30m ›`) and a day switch (`Hoje`, `Sáb`, `Dom`): navigation in the
  unit of the grid, plus one press back to now.
- **Favourites** and a channel number: a person follows a few rows out of many.
- A programme that started before the window is drawn **cut at the window's edge**, not moved.

What it gets wrong, and we avoid:

1. **A third of the screen before the first programme.** Two rows of thirteen category chips, a filter row and a
   banner. The fleet's compact filter bar (Design System D43, one 40 px line) and the calendar's existing toolbar
   already solve this: categories go in the category tree picker, kinds in the event types dropdown.
2. **The channel column is too narrow for what it holds.** Number, language, tag and name are stacked into a 58 px row
   and the name is cut ("Hora do Desen…"); "CH" breaks onto its own line. A label column needs one primary line (the
   name, never cut below two lines) and one quiet meta line, as the Trilhas view's 340 px column already does.
3. **A cut programme loses its name** ("ns Musicais Completos"). The title must stick to the visible left edge of its
   cell (`position: sticky` inside the bar), so a programme that began off-screen still reads.
4. **One colour for everything.** The current programme, its progress bar, the "now" pill, the active chip and the
   active filter are all the same orange; past, present and future are not told apart. Our grid needs three states
   of time (past, now, later) and, separately, kinds of thing, without spending the brand colour on chrome.
5. **The time range is repeated in every cell** ("15:30 — 18:00") in a monospaced face, when the axis already says it.
   Show it only where the axis cannot (a cut edge, the popover, a narrow cell's accessible name). Tabular numerals,
   never a monospace swap (fleet rule).
6. **All caps** ("AGORA", "CH 001"): the fleet writes sentence case.
7. **It assumes every channel always has something on.** A TV channel broadcasts 24 hours; a course does not. This is
   the reference's deepest mismatch with an LMS and section 4 is built around it.
8. **Dark only, low-contrast grey text.** The theme follows the site's colour mode; the layout is what we borrow.

## 3. What the theme already gives this view

- **A horizontal timeline with a still label column already exists:** the Trilhas view (`TrailView.tsx`,
  `TrailScroll.tsx`, PROPOSAL section 33). One native scroller, sticky first and last columns, a fixed width per time
  unit, a zoom (days, weeks, months), lazy loading as the scroll nears the edge, row folding, hover linking a row to
  its bar, block_compass's strip look. The channel guide is the same machine at a finer unit (minutes instead of
  days): the scroller should be generalised into a shared timeline primitive rather than copied.
- **The range service and its sources** (`theme_dimensions_get_calendar_range`, `classes/local/calendar/source/`):
  each event once, with its span; courses and categories normalised beside it; keys off are never asked. A channel
  guide is a narrow window (hours, a day) of the same answer, plus what section 5 adds.
- **Event courses are already calendar citizens** (`dimensions_model = 2`, `startdate` to `enddate`, modality, city,
  venue, the landing page's enrol action, the "Open events" layer). The custom field the owner mentioned is
  `dimensions_modality` (online, in person, hybrid).
- **The day drawer and week view** already lay overlapping timed events out in columns (`overlap.ts`): the grid's
  sub-lanes are the same arithmetic turned sideways.
- **Key colours are settings**, the popover, the phone sheet, the category tree, the saved state preference and the
  event types dropdown exist; the view switch has room for one more view.

## 4. The central question: what is a channel?

On TV the channel is a given and always on air. In Moodle we must choose what a row is, and the choice decides
whether the grid is full or a field of empty rows.

| Row ("channel") | Fills the grid? | Answers | Cost |
|---|---|---|---|
| **Course** | Sparse: most courses have nothing on in a given hour | "What is each of my courses doing now?" | Rows = viewer's courses in scope; empty rows must fold away |
| **Category / programme** (courses as sub-rows) | Dense at the top level | "What is happening in Engineering right now?" | Natural for managers; one level of folding |
| **Person (host or teacher)** | Dense for teaching staff | "Is anyone double-booked? Who is teaching now?" | Host per item: BBB moderators, Meet creator, Zoom host, scheduler `teacherid`, else the course's teachers |
| **Room / account / licence** | Dense where resources are scarce | "Is a Zoom licence or a physical room taken twice?" | Zoom host account, BBB server, Meet account, `dimensions_venue` for in-person |
| **Kind** (lives, exams, classes, deadlines) | Dense | "How many exams are open now?" | Few rows; loses the "who" |

**Proposal: rows are a "Group by" choice**, the Design System's open-list Group by (D65), with **Course** and
**Category** first, **Host** and **Room** as the manager's lenses, and a sensible default per audience (section 7).
Whatever the grouping:

- **Overlaps inside a row stack into sub-lanes**, never on top of each other (the reference cannot show two programmes
  at once on one channel; a course can have two group sessions at once).
- **Rows with nothing in the window fold into one line** ("14 courses with nothing on in this window", a toggle to
  show them), so the grid is about activity, not inventory. Favourites stay visible even when empty.
- **The order puts what is on now first**, then what starts soonest, then favourites; alphabetical as a tie-break.

## 5. What a programme is: the item sources

Each source answers items of one shape: `start`, `end` (or none: a point), `kind`, `channel keys` (course, category,
host, room), `provider`, `join url`, `state` (section 6). Facts read in code:

### 5.1 Synchronous sessions (the heart of the view)

| Plugin | Where the schedule lives | Calendar event | Finding |
|---|---|---|---|
| **BigBlueButton** (core, `mod_bigbluebuttonbn`) | `openingtime`, `closingtime` on the instance | `meeting_start`, **`timeduration` 0** (`classes/local/helpers/mod_helper.php:181`) | The calendar knows only the start: the end must be read from `closingtime`, else a default length. Many sites keep one permanent room per course with no `openingtime` at all, so **no event exists**: such a room appears only when it is running (6.2). |
| **Google Meet** (fleet's `mod_googlemeet`) | `googlemeet_events` (`eventdate`, `duration`), recurring with holidays and cancellations | `googlemeet_event`, one per session, with `timeduration` | The best-shaped source: one row per real session with its length. `room_entered` is logged on every entry. The fork's Meet API source (recording lookup, M2) knows a conference's real start and end. |
| **Attendance** (`mod_attendance`) | `attendance_sessions` (`sessdate`, `duration`, `groupid`) | when `calendarevent` = 1 (`caleventid`) | Often an in-person class: a session per group, so sub-lanes per group matter. |
| **Scheduler** (`mod_scheduler`) | `scheduler_slots` (`starttime`, `duration`, `teacherid`) | yes | The only source that names its host directly: the Host grouping's best citizen. |
| **Zoom** (`mod_zoom`) | `zoom.start_time`, `duration` (seconds), recurrence fields on the row; `host_id` = a Zoom account | `eventtype` `zoom`, one per occurrence Zoom listed at the last sync, with `timeduration` | Sessions from `{event}` alone; **no live signal at all** (5.5). |
| **Jitsi** (`mod_jitsi`) | `jitsi.timeopen`, `timeclose`, `minpretime`; 0/0 = a permanent room | `eventtype` `open`, **`timeduration` 0**, only when `timeopen` is set | End from `timeclose`; live presence in the database (5.5). |
| **Teams** (`mod_teams`, local_o365) (unread) | online meetings with open and close dates | varies | Some variants are only a link and carry no time. |
| **Webex** (`mod_webexactivity`) (unread) | `starttime`, `duration`, a status field | yes | Reports "in progress" itself. |

### 5.2 Event courses (the theme's own lives and webinars)

A course with `dimensions_model = 2`. Its span is the course's `startdate` to `enddate`, often days long, while the
lives inside it are its BBB / Meet / Zoom sessions. So: **the course is the frame, its sessions are the programmes.**
On a day-scale grid a multi-day event course draws as a thin band behind its row (the "season"), and its sessions as
the bars. An event course with no session module draws its own span, clipped to the window.

### 5.3 Activity windows (what managers also watch)

- **Quiz windows**: core writes two calendar events, `open` and `close`. When both fall within a day, the guide pairs
  them into one bar, "Exam open", the item a coordinator most wants to see live ("three exams running right now").
  Per-group and per-user overrides (`quiz_overrides`) change the window; the guide shows the default window and marks
  "overrides exist" rather than expanding every user.
- **Deadlines** (assignment due, feedback close, ...) are points, not bars: a diamond on the line, as the Trilhas view
  draws an expected date. Off by default in this view (they flood it), one toggle away.

### 5.4 Site, category and course events with a duration

Drawn as they are; a duration of 0 is a point.

### 5.5 Zoom and Jitsi, as read (2026-12-07)

**Zoom** (`moodle-mod_zoom`):
- Sessions: `{event}` rows with `modulename = 'zoom'` hold the recurrence already expanded (one per occurrence, keyed by
  `uuid`; `lib.php:534-690`). A "no fixed time" recurring meeting (`recurrence_type` 0) writes its events invisible:
  filter `visible = 1`.
- **No live evidence.** The plugin never asks Zoom whether a meeting runs and has no webhook; its "in progress" is the
  clock (`zoom_get_state`, `locallib.php`). Participants (`zoom_meeting_details`, `zoom_meeting_participants`) arrive
  only after the meeting, from a report task every 6 hours. So a Zoom session is "scheduled now" in the guide, with
  "Zoom does not report whether it started"; afterwards it shows the reported count and the recordings
  (`zoom_meeting_recordings`, task every 3 hours). Live status would need a Zoom webhook or the metrics API, which
  neither the plugin nor the theme has: a later stage, on the owner's word.
- Room/licence: `zoom.host_id` is the Zoom account, so two meetings on one account are found from the database
  alone (a licence conflict). The person behind it needs the API (`zoom_get_user`, cached 300 s): the Host lens uses
  the course's teachers for Zoom, and the Room lens the account id with its cached display name.

**Jitsi** (`moodle-mod_jitsi`):
- Sessions: one window per instance (`timeopen` to `timeclose`); the calendar event has no duration and no close
  event, so the end is read from the table. A room with neither is permanent and appears only while someone is in it
  ("Off schedule").
- **Live evidence from the database**: `jitsi_presence`, written by the browser's heartbeat; `presence::count($id)`
  counts rows fresh within 90 s (`classes/local/presence.php:33-50`). No HTTP. "Since" is the earliest fresh row.
  It is the browsers' report, not the Jitsi server's: nobody's browser, no presence.
- No server per instance (one site-wide server), so Jitsi rooms are never exclusive in the Room lens.
- Host: no per-session host; moderation is the capability `mod/jitsi:moderation`. The Host lens uses the course's
  teachers.
- **Never in a payload:** `jitsi.token`, `tokeninterno`, `tokeninvitacion` (the guest link `universal.php?t=` needs no
  login), `jitsi_presence.guestname` and `sessionhash`. The join link is the course-module page.
- Tutoring slots (`jitsi_tutoring_schedule`) are availability, not sessions: left out.

## 6. Time state: scheduled is not live

The reference has one notion, "now". An LMS needs to tell what the timetable says from what the provider reports, and
the fleet's rule applies literally: **decide on the recorded fact, not the convenient one.** A cell is never shown
"Live" because the clock says it should be.

| State | Evidence | Look |
|---|---|---|
| Later | start in the future | outlined, start time, "in 12 min" within the hour |
| Scheduled now | clock inside the span, no provider evidence | outlined with a progress line |
| **Live** | the provider says the meeting is running | filled, a live mark (motion only without reduced motion), participants when the viewer may see them |
| Live, unscheduled | provider says running, no schedule (BBB permanent room) | in an "Off schedule" lane at the top of its row |
| **Should be live, is not** | scheduled now, provider says not running, past a grace period | an alert mark (manager lens) |
| Ended | span over, or provider ended it | faded; "Recording" when the provider has one, attendance taken when attendance knows |

### 6.1 Where live evidence comes from

- **BBB**: `meeting::is_running()` and `get_participant_count()` (`classes/meeting.php`), fetched from the server
  through `retrieve_cached_meeting_info()`, behind the plugin's own cache whose TTL is `waitformoderator_cache_ttl`
  (60 s). One HTTP call per meeting per minute. BBB's API also has `getMeetings`, one call listing every running
  meeting of a server; core's proxy does not wrap it today (grep found nothing): it is the cheap way to find running
  rooms with no schedule.
- **Google Meet**: `room_entered` events (who pressed "join", from the plugin's own log) give "people entered in the
  last N minutes"; the Meet API's conference records can confirm a running conference (the fork already holds the
  OAuth and the M2 source).
- **Jitsi**: `jitsi_presence` heartbeats (5.5), a database count.
- **Zoom**: none (5.5). **Webex** (unread): reports a status.
- **Quiz**: `quiz_attempts` in progress per quiz, a database count, no HTTP.
- **Attendance, scheduler, deadlines**: no live evidence; they stay "scheduled now".

### 6.2 Cluster-first (fleet rule)

- The page render makes **no** provider call. The client asks a `live status` service only for items whose span
  touches now and are on screen (capped), every 60 s while the tab is visible.
- The service reads each provider through the provider's own shared cache (BBB's application cache is shared across
  nodes), and keeps its own answer in a MUC application cache keyed by item with a fetched-at stamp, so many managers
  watching one category pay one fetch per meeting per `live::FRESH` (90 s, longer than the client's 60 s poll), on any node.
- "Should be live" is computed from that stamped answer, never from a node-local memory.

## 7. Audience and what each sees

| Who | Scope | Default grouping | What they gain |
|---|---|---|---|
| Manager (category or site) | every course of the categories they manage, **enrolled or not** | Category, courses folded under it | Simultaneity, conflicts, "should be live" alerts, exam windows |
| Teacher | the courses they teach | Course | Their own day; a colleague's session in the same course |
| Student | their courses (today's scope) | Course | "On now / next" with the join button |

**The manager's scope is new disclosure.** Core's calendar never shows someone a course's events without enrolment,
and the range service deliberately resolves a category filter to the viewer's enrolled courses only (PROPOSAL 6).
Showing a manager every course of a category needs its own capability at category context, its own refusal tests
(secure-by-design before writing), the unlisted-category rule (`category_access`) applied as everywhere, and
participant counts only where the viewer could see participants.

## 8. The design, as a proposal

### 8.1 Where it lives

A fifth view of the calendar page, beside Month, Week, Day and Trails: **"Guide"** (pt_BR "Grade"). Same toolbar,
same filters, same saved state, same popover. A manager's default view can be the guide. Later, two satellites:
a **"On now" block** (the next items and the live ones, for the Dashboard) and a **wall mode** (below).

### 8.2 Layout (desktop)

```
┌ toolbar: Today  ‹ 30 min  Now  30 min ›   Mon 7 Dec ▾   Group by: Category ▾   Kinds ▾   Filters   ☆ ┐
├──────────────── still column ──────────┬──── time axis, 15 min ticks, scrolls sideways ───────────────┤
│ ▾ Engineering             3 live · 5   │ 16:00     │ Now 16:19     16:30        17:00       17:30      │
│   Calculus I              ☆  BBB       │ ██ Live: Lecture 4 (42) ███████│  ┊ Exam open ┄┄┄┄┄┄┄┄┄┄┄┄┄ │
│   Physics II                   Meet    │   ░░ Should be live: Lab ░░░░  │                             │
│   Circuits      2 sessions ▾           │ ██ Group A ████│ ██ Group B ██████████████                    │
│ ▸ Law                     1 live · 2   │ (folded: one summary bar per row)                              │
│ 14 courses with nothing on  [show]     │                                                               │
└────────────────────────────────────────┴───────────────────────────────────────────────────────────────┘
```

- **Still column**: name on one or two lines, a meta line (provider icon of what is on, counts), favourite star,
  fold chevron (core's section toggle, as Trails).
- **Axis**: 15 min ticks, 30 min labels, the now line with a "Now 16:19" label in sentence case, the window following
  now while the reader has not scrolled away (the same "re-placed until the reader scrolls" rule as HourScroll).
- **Bars**: kind colour from the key colour settings; provider as core's activity icon (purpose-coloured, native
  under any theme), never a brand logo; the title sticky inside the bar; time state from section 6; a point as a
  diamond.
- **Zoom**: 3 h, 8 h (a working day), 24 h; the 24 h zoom drops titles below a width and keeps the bars.
- **Popover** (the calendar's EventPopover): name, course, host, span, state with its evidence and its time
  ("live, 42 participants, checked 30 s ago"), primary action (Join / Open / Recording), overlaps in the same row and
  conflicts of the same host or room.

### 8.3 What managers gain beyond seeing

Schedule-only checks (cheap, the database alone): a host double-booked; a room or Zoom account booked twice; a
cohort with two required sessions at once (courses that share enrolled students; costly, later). Live checks
(section 6): should be live and is not; live with no one in; running past its end. Each check is a mark on the bar
and a count in the row's meta line, never a modal.

### 8.4 Wall mode

The guide full screen, toolbar hidden, following now, refreshing every minute, larger type: for the coordination
office's screen. Cheap once the guide exists.

### 8.5 Phone

A TV grid does not fit 375 px. The phone gets the TV apps' "On now / Next" list: one card per row with what is on
and what follows, grouped as the desktop groups, the same popover as a sheet.

### 8.6 Accessibility

`role=grid`, row headers on the still column, each bar's accessible name carrying title, span and state (the axis is
visual), arrows between bars of a row and between rows, the now line announced on the toolbar ("Now 16:19, 3 live"),
the live mark's motion only under `prefers-reduced-motion: no-preference`, 3 px focus ring as everywhere.

### 8.7 Server

- One more source family behind the existing `source` interface, **session adapters**, one per provider:
  `sessions($instances, $window)` (expanding recurrence, reading `closingtime` where the event has no duration) and,
  separately, `live($items)`. BBB, Google Meet, attendance, scheduler and quiz windows first; Zoom, Jitsi, Teams and
  Webex each behind a class-exists check, as the theme asks its optional plugins.
- A **hook of the theme** (`collect_sessions`) so any other plugin can contribute its sessions without the theme
  knowing it, the Moodle 4.4+ hooks API.
- The window is small (hours to a day), so the `{event}` read is bounded by time; the course set is the new cost for
  managers (a whole category tree) and gets measured on the compass bench data before shipping, as C1 was.

## 9. Open questions for the owner

Each with the recommendation first.

1. **What is a row by default?** Recommended: Group by with Course and Category first and Host and Room as the
   manager's lenses; Category (courses folded under it) by default for managers, Course for teachers and students.
2. **Who may see courses they are not enrolled in?** Recommended: a new capability at category context
   (`theme/dimensions:viewguide`), the manager archetype only, with the unlisted-category rule kept.
3. **What counts as a programme?** Recommended: sessions (5.1), event courses (5.2) and quiz windows on by default;
   deadlines and plain course events one toggle away, off.
4. **Live evidence in the first version?** Recommended: BBB (its cached meeting info) and quiz attempts in v1;
   Google Meet's `room_entered` signal in v1 as "entered recently", the Meet API later; Zoom and the rest scheduled
   only until an adapter is read and written.
5. **Which providers do the owner's sites actually run?** Needed to order the adapters: BBB and Google Meet are
   certain; Zoom, Jitsi, Teams, Webex?
6. **Where does it live?** Recommended: the calendar's fifth view, "Guide" ("Grade"); the "On now" block and wall
   mode after it.
7. **Alerts in v1?** Recommended: schedule conflicts (host, room) in v1; "should be live and is not" with the live
   evidence of question 4.
8. **Look?** Recommended: the theme's own light and dark modes and tokens, borrowing the reference's layout only.
9. **Students?** Recommended: they get the view over their own courses, never as their default; the phone list is
   their natural form.

**Decided (owner, 2026-12-07): every recommendation above taken.** Question 5 answered: BBB, Google Meet (the fleet's
fork), Zoom and Jitsi. With section 5.5 this sets question 4: live evidence from BBB, Jitsi presence, Meet's
`room_entered` and quiz attempts; Zoom scheduled only.

## 10. Stages

| Stage | Content |
|---|---|
| G0 | Answers to section 9, then the mockup (desktop guide, popover, manager conflicts, phone list, wall mode) |
| G1 | Timeline primitive shared with Trails; guide view over today's sources (events, event courses), grouping by course and category |
| G2 | Session adapters (BBB end time, Meet, Zoom, Jitsi end time, attendance, scheduler, quiz windows); the manager scope and capability |
| G3 | Live status service and cache; states of section 6; alerts |
| G4 | Host and Room groupings, conflicts; the hook for third-party plugins; phone list |
| G5 | "On now" block, wall mode; a Zoom live source (webhook) only on the owner's word |

## 11. Mockup G0 (2026-12-07)

Canvas (private): https://claude.ai/artifact/Jofjwrb6g2sp5qAWuBjZ94, four artboards in pt-BR on m503b's look
(Outfit, the theme's navy, the calendar toolbar): the manager's guide grouped by category (interactive: Group by,
fold, the popover, "only what is on"), the Host lens with its conflict open, the phone's "on now" list, and wall mode
in the dark mode. The data is invented and shows every state of section 6 once.

## 12. G1 plan (2026-12-07)

The owner said "start G1". G1 is the guide view over what the range service already answers, in the viewer's own scope;
no new web service, no manager scope (G2), no live evidence (G3), no Host or Room lens (G4).

### 12.1 The view

- **`view=guide`**, `page::VIEW_GUIDE`, beside month, week, day and trail; its day is `day=YYYY-MM-DD` (today when
  absent or invalid, as the day view reads it). The range asked is that one day (the server's day boundaries in the
  viewer's timezone, as every view).
- **Offered to every real account** while the setting `calendarguide` ("Offer the Guide view") is not an explicit
  `'0'` (read as the Trails setting is: on unless a stored `'0'`, so no upgrade step writes it). A visitor, the
  guest, or the setting off: the address reads as the month. The public calendar never has it.
- **The view switch** gains "Guide" ("Grade") after Trails. It is never anyone's default view in G1.
- **On a phone** (the width the day view already decides by) the guide reads as the phone's Day view; the "On now /
  Next" list is G4.

### 12.2 The timeline

- **One scroller for Trails and the guide.** The sideways scroller of `TrailScroll.tsx` (sticky still column, native
  scroll, thumb, edges, fades, `go()`) becomes a shared primitive measured in units of any width; Trails keeps its
  behaviour and its tests untouched (TrailView.test.tsx green before and after). No second copy of the scroller.
- **The axis**: the whole day, 00:00 to 24:00, in 15-minute ticks, a label every 30 minutes. **Zoom**, the page's
  `zoom` parameter reused with the guide's own values: `3h`, `5h` (default) and `24h`, the visible span of the
  scroller's width; navigation, never saved.
- **Opening position**: today, the current time 30 minutes from the left edge; another day, its first timed item
  30 minutes from the left edge, so the first view is never empty (08:00 on a day without one). `‹ 30 min`, `Now`
  and `30 min ›` move the scroller (`Now` only on today); the toolbar's previous/next move by a day.
- **The now line**: on today only, a 2 px line with "Now HH:MM", moved every minute while the tab is visible.

### 12.3 Rows

- **Group by** (the Design System's menu, `components/menu.md`): **Course** (default) and **Category**; the address
  parameter `group=category` (navigation, never saved, absent for course).
- **Course**: one row per course with something in the day, ordered by what is on now, then what starts soonest.
  Events without a course get their own rows: "Site", one per category ("Category: name") and "Mine" (user and
  group events go to their course's row when they have one).
- **Category**: one folding group per category (the course's own category, with the category's own events in the
  group's row), its courses under it as in Course; site and user events in a last group "Site and mine". The fold is
  the view's own state, never saved; every group arrives open.
- **Event courses** (`dimensions_model = 2`) whose span covers the day draw it as a quiet band behind their row, the
  sessions of the course on top.
- **Overlaps in a row stack into lanes** (greedy, longest first on a tie); a row is as tall as its lanes.
- A row header: the name on one line (two at most), a meta line (the event kinds and the count of the day).

### 12.4 Items

- An event with a duration is a bar clipped to the day; one with none is a point (the Trails diamond) at its time;
  an event spanning the whole day or more is a band at the top of its row, never a bar.
- **States from the clock alone**: ended, now (with a progress line) and later ("in 12 min" within the hour). Nothing
  says "live" in G1: that is G3's, from provider evidence.
- Colours: the key colours (settings) as today, the state by fill and edge as the mockup draws it; a bar's title
  sticks to its visible left edge.
- **A press opens the calendar's EventPopover**, as the month does; Escape and focus return as there.

### 12.5 Accessibility and design

`role=grid` with a row header per row and one button per bar, whose name carries title, course, time span and state;
arrows move between bars of a row and between rows; Home/End to the row's first/last. Sentence case; colours through
the `--dim-cal-*` chain over the family tokens; the radius scale; reduced motion drops the scroller's smooth motion.

### 12.6 What G1 does not change

No web service and no SQL: the range service and its sources are used as they are. No stored state: view, day, zoom
and group are address parameters (the remembered view stays the four of today). Nothing cluster-relevant is added.

### 12.7 Tests and gate

- Jest: the guide's pure arithmetic (`guide.ts`: rows by grouping, lanes, positions, clipping, points, states,
  ordering, opening position) and the view (`GuideView.test.tsx`: rows, a press opens the popover, keyboard).
- PHPUnit: the page reads `view=guide` only for an account with the setting on, `group` and the guide's `zoom` values,
  the month otherwise; the setting's default.
- Behat: one scenario, a teacher opens the Guide on today and sees a timed event of their course in its row; the
  setting off hides the view.
- Gate (fleet tier 2: PHP and JS, no SQL, no service): one full leg `mdl ci <worktree> --branch MOODLE_503_STABLE
  --behat`, then a look on m503b. Version above main with a CHANGELOG entry; lang en and pt_br in lockstep.

## 13. G2 plan (2026-12-07)

The owner said "start G2". Stage 10 names two pieces of different weight, so G2 is two pull requests: **G2a**, the
sessions' real shape, which shows nobody anything new; **G2b**, the manager scope, which is new disclosure.

### 13.1 What the code says (read 2026-12-07)

| Provider | Its calendar event | What G2 must do |
|---|---|---|
| Google Meet (fleet fork) | one per session, `timeduration` = the session's length | nothing: already a bar |
| Zoom | one per occurrence, `timeduration` = its length | nothing: already a bar |
| Attendance | one per session (when `calendarevent` is on), `timeduration` = its length | nothing: already a bar |
| Scheduler | one per slot, `timeduration` = the slot's length | nothing: already a bar |
| BigBlueButton (core) | `meeting_start` at `openingtime`, **`timeduration` 0**; no event for `closingtime` | the end from `{bigbluebuttonbn}.closingtime` |
| Jitsi | `open` at `timeopen`, **`timeduration` 0** | the end from `{jitsi}.timeclose` |
| Quiz (core) | `open` and `close` as two points (each `timeduration` 0), linked only by the instance | the window drawn as one bar |

On m503 the BBB, quiz, Meet, attendance and scheduler code is installed; Zoom and Jitsi are on no stack.

The range's scope (`scope::for_viewer()`) starts from `calendar_get_default_courses()`, the viewer's enrolled courses;
`moodle/category:manage` reaches only the category events (`scope::site_categories()`). No course a manager is not
enrolled in reaches any view today.

### 13.2 G2a: the sessions' real shape

**Implemented (2026-12-07, 2026100675).** As planned below, with these decisions taken in the code:

- The one table of room modules is `local\calendar\rooms::MODULES` (table, opening column, closing column and the
  **event type of the opening**: BigBlueButton's `expectcompletionon` event has no duration either and must stay a
  point). `rooms::span()` is the 12-hour rule (`SESSION_MAX`, 43200 s, inclusive); `rooms::windows()` selects `id` and
  the two time columns only, one statement per module per call, and `rooms::readable()` memoises `table_exists()` per
  request.
- On the client a room is `guide.ts isRoom()` (the same module and event type, no duration): kind `room`, a 22px round
  mark (`ROOM_PX`) in the row's first lane, the row's other lanes one lower. `roomMarks()` is the pure placement (px from
  the grid's start, the names' width and the day's width in, `{x, stuck}` out; a day too full is pulled back from its
  end). The scroller's position reaches it from `TrailScroll`'s paint (`onLeft`, the measure it already took), taken once
  per animation frame and only on a day with rooms; a lane re-renders alone.
- The room's state is `roomMomentOf()`: open (now) from its opening on, so it ranks its row with what is on now.
- The popover asks through `room.ts roomOf()` (cached per course module for the page's life; a refusal reads as null);
  the intent is 180 ms (`guide.ts INTENT_DELAY`, the course dialogue's), a finger gated out. "Open" becomes **Join the
  room** on the activity's page the service answers; an action event's own primary (core's "Join session") is kept.
- The legend draws all five marks on every day with a grid, rooms or not.
- The quiz's window is `guide.ts quizWindows()`: same instance and course, both on the day, the closing after the
  opening; the opening's item is drawn with the window as its duration in the Guide alone.
- **A session that crosses midnight is on both its days** (added 2026-12-27). Core reads a window by the event's row,
  and an opening's row has no duration, so a room open from 23:00 to 01:00 was missing from the second day in every view
  that began there, while people were in it. `rooms::carried()` names the sessions still open at a window's start, one
  statement per module; `core_events` reads them through core under the viewer's own sets, `scope::for_guide()` counts
  them when it looks for the courses a manager's Guide adds, and the month block, which reads core's own month, gives
  an opening its length. A room with no closing, or open for more than 12 hours, stays a point on the day it opens.
- The security design is `G2a-security.md`. `mod_jitsi` is in `ci.yml`'s plugin dependencies (and `.mdl-ci.yml` for
  `mdl ci` until it resolves the dependency itself), so its test runs in CI.


- **An end for a room's opening.** In `core_events`, an activity event with no duration whose module has an end column
  (`bigbluebuttonbn.closingtime`, `jitsi.timeclose`: one table of module => table, start and end column) reads the end of
  its instances in one statement per module for the window. When the end is after the start and **at most 12 hours**
  later, the item's `timeduration` is that span: the session is a bar. A longer window (a room open for a term) or none
  stays a point, "the room opens". Every view shows the same item, so the Week and Day views draw the session's length
  too. Jitsi is read only where its table exists (`table_exists()`), and its line is data the BBB tests exercise.
- **Decided (owner, 2026-12-07): option A**, the 12-hour rule in every view, with three additions to the Guide (mockup
  "guide_sticky_room_points_async_popover"):
  - **A legend** under the grid: a session with a start and an end (bar), an open room (a round mark with the video
    icon), an open room whose opening is out of view (the same mark, dashed), a deadline (diamond), now (the line).
  - **An open room stays in view.** A room point whose opening scrolls out at the left sticks to the row's left edge,
    after the names, and the stuck rooms of a row stack side by side in the order they opened; scrolling back puts each
    at its own time again. Rooms only: a deadline keeps its place (once past, it asks nothing of the reader).
  - **Its popover is loaded on hover.** Pointer or focus on a room for 180 ms (`INTENT_DELAY`, the course dialogue's)
    asks the server for its access data (provider, opened at, closes at, the course's teachers, the join link: the
    course-module page) and keeps the answer per item for the page's life; a press opens the popover at once with a
    skeleton until the answer arrives. A new read-only web service, so G2a is tier 3 and gets the secure-by-design
    answers in its pull request.
- **A quiz's window.** The Guide joins a quiz's `open` and `close` items of one instance when both fall on its day: the
  opening becomes a bar to the closing (its title, "Quiz 1 opens", at the start) and the closing stays its diamond at
  the bar's end. Client only (`guide.ts`), so the other views keep two items. Overrides need nothing: core's vault
  already answers one `open` and one `close` per instance and viewer, the override's when it has one.
- No new table or capability (the plan said no new service either; the popover's room facts brought one,
  `theme_dimensions_get_guide_room`, read-only: see "Implemented" above and `G2a-security.md`). Tests: PHPUnit on
  `core_events` (a BBB room of 90 minutes is a bar, one of three days a point, one with no closing a point, a closing
  before the opening a point, and the statement count per window); Jest on the pairing (joined on one day, apart across
  days, a close alone stays a diamond). Gate: tier 3 (a new SQL read), `mdl ci --matrix`.

### 13.3 G2b: the manager scope

**Implemented (2026-12-07, 2026100676).** As planned below, with these decisions taken in the code:

- `scope::for_guide()` is `for_viewer()` for anybody but a holder (`scope::guide_holder()`: a logged-in real account
  holding the capability somewhere). For a holder it adds, under the scope's new `added` set, the courses of one
  statement (`scope::candidates()`: courses with a course or activity event of a kind that is on in the window, outside
  the viewer's own courses and inside a category narrowing, at most `GUIDE_CANDIDATES`, 5,000, in category and course
  order), each judged by `scope::eligible()` (the capability in the course's context, then visible or
  `viewhiddencourses`, then `accepts_category()`), the first `GUIDE_CAP` (100) kept, `GUIDE_ALL` (1,000) after "Load
  all". The count is taken before the "More" filters, and over the first 5,000 candidates.
- The events of the added courses come from a second `api::get_events()` call (`core_events::added_raw()`: users,
  groups and categories empty, the courses the added ones, the same `visible()` closure), judged again event by event by
  `scope::admits_added()` (course or activity, no group, not a user event) and merged with the own events, the own
  call's row kept for a duplicate.
- The range service takes `guide` and `all` (booleans); a Guide request is one day or the one refusal. The answer
  carries `added` (`total`, `shown`, `cut`). An added course is never counted for participants and reads `enrolled`
  false: the plan's "participant counts where the viewer holds `viewparticipants`" was left out, since the count is
  the `event_courses` source's and an added course is none of its courses.
- The Guide draws `calendar_guideshowing` between its bar and its grid while the day was cut, with **Load all** (a
  link button) while the total is at most `GUIDE_ALL`. The profile behind the button (1,000 added courses: +18 MB of
  heap, +14,000 DOM nodes, first paint 0.95 s, the range 1.0 s and 920 KB of JSON, 40 KB on the wire) is in
  `G2b-security.md`.
- A holder's default grouping is Category, on the server (`page::guide_default_group()`) and the client
  (`guide.ts defaultGrouping()`, from the props' `guide.holder`); an address names the grouping only when it differs
  from the reader's default.
- The security design is `G2b-security.md`; the gates are the block "The Guide's manager scope (G2b, ...)" of
  `mutations/gates.conf`.

- **A capability**, `theme/dimensions:viewguide` (read, category context, the manager archetype), meaning "see in the
  Guide every course of this category, enrolled or not". A theme with a `db/access.php` for the first time: the string
  in `en` and `pt_br`, a version bump, the marketplace test's capability list.
- **Only the Guide.** The page's first paint of `view=guide` and the range service when it asks for the Guide (a new
  parameter) build `scope::for_guide()`: the viewer's own scope plus every course whose **own context** grants the
  capability (an override at the course wins), visible or with `moodle/course:viewhiddencourses` there, its category
  kept by local_unlistedcourses' `category_access`. Month, Week, Day, Trails, iCal and the blocks keep `for_viewer()`:
  core's calendar shows no course without enrolment, and they stay so.
- **A cap of 100 added courses** (owner, 2026-12-07). The answer says how many courses the scope held in all and that
  it was cut; the Guide shows that count above the grid and suggests narrowing with the filters (a category, the
  event types). A "Load all" button comes only if a profile of the Guide with about 1,000 courses on an 8 GB laptop
  shows a small memory cost (heap and DOM nodes, Chrome's performance panel); without that measurement there is no
  button.
- The events of an added course come through the same `api::get_events()` call and `core_events::visible()` closure
  (an activity the manager could not see is still dropped by `cm->uservisible`). Only course-level and activity
  events: group and user events of a course the viewer is not in are never asked for. Participant counts only where
  the viewer holds `moodle/course:viewparticipants` in that course.
- A holder's default grouping is **Category** (question 1 of section 9); everybody else keeps Course.
- **Security design, the nine answers** (to be completed in the pull request): (1) a logged-in real account with the
  capability, through the page and the range service only; the guest and visitors never; a suspended enrolment changes
  nothing since enrolment is not the gate, the capability is. (2) the course's own context decides, never a posted
  category. (3) the capability read per course from its context, the category predicate and the course's visibility
  read live. (4) doors: the page's first paint, the range service; iCal, the blocks, Trails and the other views are
  shown NOT to widen (tests). (5) the client posts one boolean; the category and course filters narrow the set, never
  widen it. (6) first paint, then range requests per day, each judged again. (7) nothing created. (8) no refusal: a
  viewer without the capability gets their own scope, the same answer as a course with nothing on. (9) the same item
  shape; names through React text as in G1.
- Tests first: a manager at a category sees a course there they are not in, and not one of another category; a course
  override prohibiting it drops that course; an unlisted category's course is dropped; a hidden course needs
  `viewhiddencourses`; a teacher without the capability gets their own scope; the Month view and iCal of the same
  manager do not change; the cap. Gate: tier 3 matrix with Behat, `security-diff-read`, and an MDL Shield review on the
  owner's word.

## 14. G3 plan (2026-12-08)

The owner said "advance to the next stages". Code read on 2026-12-08 (branch `calendar-g3` from main 29a61b4e,
2026100678). G3 is tier 3: a new web service, a new MUC definition, SQL over other plugins' tables.

### 14.1 Owner decisions (2026-12-08)

1. **Google Meet** counts as live when somebody entered (`\mod_googlemeet\event\room_entered`) in the last 10 minutes,
   inside a session's span. The popover says "people entered", never "the meeting is running". Zoom stays
   "scheduled now", with "Zoom does not report whether it started".
2. **The participant count** goes only to a viewer holding `moodle/course:viewparticipants` in the course. Everybody
   else who sees the item gets the state without a number.
3. **Off schedule**: occupied permanent Jitsi rooms (no `timeopen`, no `timeclose`) in G3, from the database. Permanent
   BBB rooms wait for a stage of their own: they would need `getMeetings` on the BBB server, which core does not wrap.
4. **Alerts**: only "should be live and is not", only for holders of `theme/dimensions:viewguide` in the course's
   context. It fires when the span started at least 10 minutes ago, the provider gives evidence and says nothing runs.
   "Running past its end" and "live and empty" are not in G3. Conflicts are G4.

### 14.2 Evidence per provider (what the code offers)

| Provider | Evidence | Read | Count |
|---|---|---|---|
| BBB | `\mod_bigbluebuttonbn\meeting::get_meeting_info_for_instance()`; `statusrunning`, `totalusercount` | through BBB's own application cache (`meetings_cache`, fresh for `waitformoderator_cache_ttl`, 60 s), so the theme never builds a BBB API call and BBB's secret stays in BBB | participants |
| Jitsi | `{jitsi_presence}` rows with `timemodified > now - 90`, mirroring `mod_jitsi\local\presence::count()` (the 90 s is a literal there and in `view.php`) | one query; "since" is the earliest `timecreated` of the fresh rows | browsers present |
| Google Meet | `room_entered` rows in `{logstore_standard_log}` for the cm, at or after max(session start - 30 min, now - 10 min) | one query, only when the standard log store is enabled, otherwise "unknown" | distinct people who entered |
| Quiz | `{quiz_attempts}` with `state IN ('inprogress', 'overdue')` and `preview = 0` (core's own predicate, `mod/quiz/locallib.php`) | one count | attempts in progress |
| Zoom, attendance, scheduler, other | none | nothing is asked | none |

A provider whose tables are missing answers "unknown", never an error. `rooms::readable()` is the existing check;
googlemeet gets the same check.

### 14.3 Server

- **`classes/local/calendar/live.php`** holds one adapter per provider behind one interface: `facts(array $cms): array`
  maps a cm to `{running: ?bool, count: ?int, since: ?int}`. `null` means "no evidence".
- **Cache `livestatus`**: application mode, simple keys and data, no store TTL. The key is `<provider>_<instance>[_<group>]`
  and the value `{running, count, since, at}`. An entry is fresh while `now - at < live::FRESH` (90), so many managers
  watching one category pay one read per meeting per that span, on any node. The cache holds provider facts only. Who may see them is
  decided on every request, never cached. There is a `cachedef_livestatus` string in en and pt_br.
- **The schedule comes from the server.** BBB and Jitsi use `rooms::windows()`, Meet uses the current
  `{googlemeet_events}` session (`room_entry::current_session()` logic, early window 30 min), quiz uses `timeopen` and
  `timeclose`. The client never posts a span.
- **BBB groups.** A group-mode BBB runs one meeting per group. The service asks the meetings the viewer could join,
  by the rule of BigBlueButton's join endpoints (`groups_group_visible()`): group 0 only without separate groups or
  with `moodle/site:accessallgroups`, and participation groups only, up to 20. A separate-groups viewer in no group,
  and any set above 20, reads "unknown", with no alert. The count of a separate-groups BBB goes only to holders of
  `moodle/site:accessallgroups`. A server found unavailable holds every BBB read for 60 s, on every node (the
  `livestatus` cache).
- **WS `theme_dimensions_get_guide_live`**: read, ajax, `readonlysession`, login required.
  - Parameters: `cmids` (int list, at most 50: 51 is refused before any read) and the range's scope filters
    (`categoryid`, `recursive`, `courseid`, `all`).
  - Order of checks: `validate_parameters`, `require_login(null, false)`, guest refused, `page::guide_offered()`, the
    cap, then per cmid:
    1. the course is in the viewer's Guide scope (one predicate shared with the range service: the default courses, or
       `scope::eligible()` for a holder);
    2. `get_course_and_cm_from_cmid` with `$cm->uservisible`;
    3. a provider the service knows.
    A cmid that fails any of these is left out of the answer, exactly as a missing one is.
  - Returns, as an allowlist:
    - `items[]`: `{cmid, state: live|idle|unknown, evidence: server|presence|entries|attempts, since?, count?, alert?}`;
    - `unscheduled[]`: `{cmid, courseid, name, since, count?}`;
    - `now`.
  - `count` is present only with `moodle/course:viewparticipants` in that course; `alert` (`shouldbelive`) only for
    holders of the Guide capability there.
- **Unscheduled Jitsi.** One query over the scope's courses: `{jitsi}` with `timeopen = 0 AND timeclose = 0` joined to
  fresh `{jitsi_presence}` and grouped by instance. Each row is then shown only after `uservisible`. Its tokens,
  `guestname` and `sessionhash` never leave the server.

### 14.4 Client

- `live.ts` has a pure `merge(item, fact, now)` that turns the clock's `ended | now | later` into
  `later | scheduled | live | shouldbelive | ended`. "Live" comes from the fact alone, never from the clock.
- GuideView polls `theme_dimensions_get_guide_live` every 60 s while the tab is visible. It asks only for items on
  screen whose span touches now (start <= now < end, or an open room). There is at most one request in flight, with
  nothing to ask there is no request, and a failure keeps the last answer and marks it stale after 3 minutes.
- **Look**: live is filled with a live mark (motion only under `prefers-reduced-motion: no-preference`). Should be
  live gets an alert mark plus a count in the row's meta line. An "Off schedule" lane sits at the top of its course's
  row. The legend gains Live and, for holders, Should be live.
- **The popover** says:
  - BBB: "Live since 14:02 · 12 participants";
  - Jitsi: "12 people present";
  - Meet: "8 people entered in the last 10 min";
  - quiz: "5 attempts in progress";
  - Zoom: "Zoom does not report whether it started".
- **Accessibility**: each bar's accessible name carries its state. A polite live region on the toolbar announces
  "Now 16:19, 3 live" only when the count changes.
- UI through the fleet Design System (status label, badge, legend).

### 14.5 Tests and gate

- **Refusal tests first.** The service must refuse or omit for:
  - no login, guest, a disabled Guide, and 51 cmids;
  - a cmid of a course outside the scope, a hidden cm and a missing cm, which all give the same answer;
  - a viewer without `viewparticipants` (no count), a non-holder (no alert), and separate groups without
    `accessallgroups` (no count).
  - A test also checks that the Jitsi tokens and `sessionhash` never appear in the JSON.
- **Per adapter**: generator data for Jitsi presence, quiz attempts and Meet log rows, freshness at 89 and 91 s, and
  a cache hit within 60 s with a miss after it. BBB runs through core's BBB mock server where `mdl ci` has it, and
  skips otherwise. The BBB adapter's mapping is unit-tested on the info object.
- **Jest**: `merge()` over every state pair; the poller's in-flight, visibility and stale rules.
- **Gate**: tier 3, `mdl ci --matrix --behat` split one leg per host. A Behat smoke test covers a live Jitsi room
  (presence row) showing Live on the Guide.

### 14.6 Not in G3

Permanent BBB rooms; "running past its end"; "live and empty"; conflicts (G4); the Meet API (M2); a Zoom webhook (G5,
on the owner's word).

### 14.7 Security read 2026-12-08

A read of the G3 diff found three costs and a conflation, fixed in the same stage:

- **Unscheduled rooms**: the cached rows (at most 500) are grouped by course and the scan is cut at
  `live::UNSCHEDULED_SCAN` (200) rows; each course is decided once per request (`$memo['course']`, shared with the
  cm pass) and its modinfo built once. Below the cap the answer is the same as before.
- **Stampede and fan-out**: a cache miss is read under a core lock per key (`theme_dimensions_live`, 2 s wait, 0 for the
  rest of the batch after one miss), the cache read again once held; a key whose lock is not obtained is no evidence for
  that request. A provider that costs a network call per key is read for at most `live::REMOTE_BUDGET` keys per request
  (BigBlueButton: 20, one room's worth against a possible 21 x 50); keys beyond are no evidence now and stored nowhere,
  so the next poll reads them.
- **BigBlueButton unreachable read as idle**: core's `meeting::get_meeting_info_for_instance()` returns an empty info
  for any `bigbluebutton_exception` (a FAILED reply) and caches it, which reads as "not running". The adapter now asks
  `bigbluebutton_proxy::get_meeting_info()` itself: `running` is read from the answer, only the `notFound` reply is
  idle, and every other failure (unreachable and checksum refusals throw `server_not_available_exception`, other
  FAILED replies throw `bigbluebutton_exception`) is no evidence, so no alert.
- **Decision (owner rule)**: under separate groups the course module's state and `since` are the union of its groups'
  meetings (live when any runs), while the count stays gated by `moodle/site:accessallgroups`.

## 15. G4 plan (2026-12-08)

The owner said "Sim, G4". Code read on 2026-12-08 (branch `calendar-g4` from main 0c2c92a6, 2026100679).

### 15.1 Owner decisions (2026-12-08)

1. **Two pull requests.** G4a is the Host and Room groupings and the schedule conflicts. G4b is the `collect_sessions`
   hook and the phone's "On now / Next" list.
2. **A session's host** is the person its provider names (scheduler `teacherid`, Meet `creatoruserid` > 0). Failing
   that, the hosts are the course's contacts (`$CFG->coursecontact`, the people core shows in course listings). A host
   conflict counts only when the host is named by the provider or is the course's only contact, so that co-teachers
   never read as double-booked.
3. **Host and Room are offered only to holders** of `theme/dimensions:viewguide`. Teachers and students keep Course
   and Category.
4. **Rooms** for the "booked twice" conflict are three:
   - a Zoom account (`zoom.host_id`);
   - a Meet room link (`googlemeet.url`);
   - an event's location, compared after trimming, collapsing spaces and lowering case.

   BigBlueButton and Jitsi are never exclusive.

### 15.2 G4a: server

- **The range answer gains an optional `lenses` block.** It is answered only when `guide = true`, the Guide is offered
  and the viewer is a holder; otherwise it is absent. `range::ITEM_KEYS` does not change, since the public range
  shares it. The block holds:
  - `hosts[]` `{id, name}` and `rooms[]` `{key, label, kind: zoom|meet|place}`;
  - per item, `{id, hosts[], named: bool, rooms[], conflicts[]}`, where `conflicts[]` holds the ids of the items it
    overlaps on a shared host or room.
- **Per course.** The block is filled only for items whose course gives the viewer `theme/dimensions:viewguide` in
  its own context. An item of any other course carries no lens data: it goes to the "No host" / "No room" row, never
  revealing who teaches it.
- **Hosts.**
  - Contacts come in bulk through `core_course_category::preload_course_contacts()`, which the theme already uses in
    `classes/local/category/dialogue.php`.
  - Names come from `fullname($user, has_capability('moodle/site:viewfullnames', ...))`, as core lists them.
  - Provider-named hosts come from one query per provider over the instances in the answer.
- **Rooms.**
  - A Zoom account's label is the name in mod_zoom's `zoomuser` cache when it is already there (a cache get, never an
    API call); otherwise "Zoom account 1, 2..." numbered within the answer. The raw `host_id` never leaves the server:
    the key is a hash.
  - A Meet link's label is the room code. Its key is the normalised URL, hashed.
  - A place's label is the first spelling met.
- **Conflict.**
  - Two items with spans (duration > 0, so open rooms and points never count) overlap by at least one minute and
    share a host or a room key.
  - For a host, only a named host or a sole contact counts.
  - Computed by a sweep over the day's items sorted by start, per key.
- **Cost.** One contacts preload, one query per provider, and an O(n log n) sweep. Measure on the G2BBENCH bench
  (m503b) with 1000 added courses, as G2b did.

### 15.3 G4a: client

- **Grouping** becomes `course | category | host | room`. The menu offers Host and Room only when the answer carries
  `lenses`.
- **Rows.**
  - Host: one row per host, plus a "No host" row. An item with several contacts appears in each of their rows,
    marked "shared with N".
  - Room: one row per room, plus a "No room" row, folded by default.
  - Sub-lanes, order (now, soonest, first start, name) and folding as today.
- **Conflict marks.** A conflict mark sits on both bars in every grouping (holders only). The row's meta line gets
  "N conflicts" beside "should be live". The popover lists the clashing sessions with their shared host or room.
- **Address.** The grouping stays address-only (`group=host|room`). A non-holder's address with `group=host` falls
  back to the default.
- UI through the fleet Design System (Group by menu, warning mark, meta line).

### 15.4 G4a: tests and gate

- **Refusal tests first:**
  - a non-holder gets no `lenses`, not even an empty block;
  - a holder in category A gets no hosts for a course in category B where they lack the capability;
  - `viewfullnames` changes the name form;
  - the Zoom `host_id` never appears in the JSON;
  - a co-teacher pair is not a conflict, while a sole contact in two overlapping sessions is;
  - a point and an open room never conflict;
  - the same place spelled "Sala  101" and "sala 101" is one room.
- **Jest**: rows per grouping, shared items, conflict marks, the fallback of `group=host` for a non-holder.
- **Gate**: tier 3 (new SQL, disclosure), four legs split per host, with Behat. One smoke test: a holder groups by
  Host and sees a conflict mark.

### 15.5 G4b (sketch, planned after G4a merges)

- **A hook** `\theme_dimensions\hook\collect_sessions`, shaped as `block_compass`'s `course_badges`:
  - it is asked for one window and the viewer's course ids;
  - a listener adds sessions only for courses asked;
  - items are validated to the item shape plus optional host and room;
  - it writes nothing to `$SESSION`.

  It feeds a source behind `source`.
- **Phone.** The Guide on a phone becomes the "On now / Next" list, one card per row (grouped as on the desktop), with
  the popover as a sheet. Today the phone falls back to the Day view.
