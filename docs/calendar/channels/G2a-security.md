# G2a, the sessions' real shape: security design

The nine answers of the fleet's `secure-by-design` skill for stage G2a of `STUDY.md` (section 13.2). Two effects:

- **every calendar view draws a BigBlueButton or Jitsi room's opening as a bar to its closing**, when its instance's
  window is a session's (after the opening, at most 12 hours later): a read of two time columns of the instance the
  viewer's event already names;
- **a logged-in account reads one room's access data for the Guide's popover** (the module's name, its opening and
  closing, the course's contacts and the activity's own page) through the new read-only web service
  `theme_dimensions_get_guide_room`.

G2a writes nothing: no row, preference, file, cache entry, event or task. The quiz's window is the client's drawing of
two items the range already answers.

1. **Who may call it, and from where?** The range's door is unchanged (`range::answer()` over `scope::for_viewer()`):
   the end is read only for an event the vault already answered for the viewer (`core_events::items()`), so it reaches
   the readers of those items (the page's views, the range service, the blocks' edge days) and nobody new. iCal and the
   visitor's public calendar read their events through their own paths and keep the event's own duration.
   The room service is `loginrequired`, `ajax` and `readonlysession`, called by the logged-in Guide only
   (`room.ts`, kept out of the visitor's import graph: `categorypublic_source_test` forbids `calendar/room` and the
   service's name there). Inside, `require_login(null, false)` and the guest refused before any lookup (with
   `autologinguests` the guest is refused, not looked up), then `validate_context()` on the module's own context, which
   is core's `require_login($course, false, $cm)`: a reader whose enrolment is suspended or ended, a role holder with
   no enrolment, and a course without password-less guest access all stop there. The Moodle app, report builder,
   `pluginfile`, backup, cron and privacy reach nothing: there is no data of the theme's. Refusal tests:
   `get_guide_room_test::test_the_guest_and_nobody_are_refused` (a course open to guests and a guest role that views
   the room, so only the service's own refusal holds; control: a student), `test_a_reader_outside_the_course_is_refused`
   (a user with no role, and one with a role that sees the activity but no enrolment; control: the student).
2. **Which object decides the context?** The course module the posted `cmid` loads: `get_course_and_cm_from_cmid()`
   gives the course and the module, and the module's own context is validated. No other id is posted. The range's end
   is keyed by the event's own course module (`cm->instance`), never by a posted value.
3. **Which facts does the decision read, and are they the recorded ones?** Core's own reading of "this reader sees this
   activity": `require_login()` for the course and the module, then `cm_info::uservisible` (visibility, availability
   and the module's view capability) for the reader. The window is the instance's stored `openingtime`/`closingtime`
   (`timeopen`/`timeclose` for Jitsi), read live; `rooms::span()` makes a bar only for a closing after the opening and
   at most `rooms::SESSION_MAX` (43200 s) later, else the event stays a point. Only the room module's opening event takes
   the window (`rooms::is_opening()`: `meeting_start`, `open`), never its other events. Tests:
   `rooms_test::test_a_bigbluebutton_room_is_a_bar_only_for_a_sessions_window` (90 minutes, 3 days, no closing, a
   closing before the opening, exactly 12 hours, 12 hours and a second), `test_only_the_opening_takes_the_rooms_window`.
4. **Which other doors reach the same effect?** The window: every reader of `core_events::items()` gets the same
   item, so one adapter (`core_events::room_spans()`) serves the month, week, day and Guide views and the blocks; there
   is no second reader of the instance tables (iCal and the public calendar do not read them: they keep the stored
   duration, a narrower answer, never a wider one). The access data: core's activity page shows the same opening and closing to
   the same reader, and core's course listing the same contacts (`core_course_list_element::get_course_contacts()`,
   called as core calls it); the join link is that activity page, where core decides again. No other door of the
   theme answers a room.
5. **What may the client post, and which fields are stored?** One `cmid`, `PARAM_INT`, used only as a key to load the
   module. Nothing is stored. The answer is an allowlist (`provider`, `openingtime`, `closingtime`, `contacts` of
   `fullname` and `rolename`, `url`); the instance read selects `id` and the two time columns alone
   (`rooms::windows()`), so BigBlueButton's `moderatorpass`/`viewerpass` and Jitsi's tokens are never selected. Tests:
   `test_the_answer_is_the_allowlist` (the keys exactly; the secrets absent from the JSON),
   `test_a_jitsi_room_carries_no_token` (where mod_jitsi is installed).
6. **What does the interface do, in order?** The range answer is embedded or fetched as before. A pointer (never a
   finger) or the focus resting 180 ms on a room's mark asks the service once (`roomOf()`, cached per course module for
   the page's life); a press opens the popover at once with a skeleton and reads the same cached promise; the popover
   then draws the answer, or nothing for a refusal. Each request is judged alone by the server; the client's intent
   timer changes when it asks, never what it may ask. `readonly_session_test` exercises the service in a real
   read-only session.
7. **What is created, and what removes it?** Nothing on the server. The client's cache is a `Map` for the page's life.
   `rooms::$tables` memoises `table_exists()` per request (node-local, rebuilt by any node from the schema).
8. **Where does a refusal happen, and what does it look like?** Before any answer is built and before any instance is
   read: every miss (a missing module, a course or activity core keeps the reader out of, an invisible activity, a
   module that is no room, an instance with no row) throws the calendar's one `refusal`, class and message alike; core's
   exceptions from the lookup are caught and replaced by it, so a guessed `cmid` cannot tell a missing module from a
   hidden one or from a quiz. Nobody logged in meets core's `require_login()` first, as every loginrequired service.
   Tests: `test_a_hidden_room_is_refused_to_a_student` (control: the teacher),
   `test_a_module_that_is_no_room_reads_as_a_missing_one` (a visible quiz and a missing cmid give the same message;
   control: the room).
9. **What leaves the server, to whom, and in which format?** To the reader the server admitted: the module's name
   (`get_string('modulename')`, `PARAM_TEXT`), two integers, the contacts' names and role names in the plain spelling
   (`PARAM_RAW`: a `<` in a name must not fail the answer; core's escaped role name is decoded once, so React's text
   escaping is the only one), and the activity's address (`PARAM_URL`, then `safeHref()` in the client). The client
   draws every value as React text, never as HTML (`GuideView.test.tsx`: a contact named `Ana <b>Bo</b>` stays text).
   A room's mark takes only computed numbers into its `style` (`--dim-cal-guide-x`, px from `roomMarks()`); its
   accessible name is `calendar_guidebar` filled through `strings.ts fill()`, set as an attribute by React. Nothing of
   the answer reaches the visitor's page.
