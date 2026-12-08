# G2b, the manager scope: security design

The nine answers of the fleet's `secure-by-design` skill for stage G2b of `STUDY.md` (section 13.3). One effect:

- **a holder of `theme/dimensions:viewguide` reads, in the calendar's Guide view and there alone, the course and
  activity events of the day of the courses where they hold the capability but are not enrolled** (the "added"
  courses), with a count of them, cut at 100 (`scope::GUIDE_CAP`) or, after "Load all", at 1,000 (`scope::GUIDE_ALL`).

G2b writes nothing: no row, preference, file, cache entry, event or task. Its one declaration is the capability itself
(`db/access.php`, the theme's first: read, category level, the manager archetype, no risk bit: it reads what a manager
of the category already reaches through core's course pages).

1. **Who may call it, and from where?** A logged-in real account that holds the capability somewhere
   (`scope::guide_holder()`: `get_user_capability_contexts()` limited to one course; the guest and a visitor are refused
   by `isloggedin()`/`isguestuser()` before any read, whatever a role grants them). Two doors build the added scope:
   the page's first paint of `view=guide` (`page::handle()` passes the span's one-day window to `page::scope_for()`)
   and the range service when it is asked with `guide` (`external\get_calendar_range`, after `require_login()`, the
   guest's refusal and `validate_context()`, as every range request). Every other reader asks `scope::for_viewer()`
   unchanged: the month, week and day views, Trails, the two calendar blocks (`blocks::scope()`), the theme's iCal feed
   and the visitor's public calendar. The range service also
   refuses the Guide's scope while the site setting `calendarguide` is off (`page::guide_offered()`, as the page does):
   a posted `guide` is then answered exactly as a non-holder's, with no new refusal shape. A holder whose own
   enrolment in a course is suspended or ended gets that course through the capability and a way in as staff, counted
   once (it is not in their own set): enrolment is not the gate, and an added course's events are read with
   users and groups emptied, so nothing of a person is reached through it. The Moodle app, report builder,
   `pluginfile`, backup, cron and privacy reach nothing new: there is no data of the theme's. Tests:
   `scope_guide_test::test_without_the_capability_the_guide_is_the_viewers_own_scope` (an editing teacher: the same sets
   and events as `for_viewer()`; control: the manager is a holder), `test_the_guest_never_gets_an_added_course` (the
   guest role given the capability at the category; and nobody), `test_the_other_doors_never_read_an_added_course`
   (the month answer, both blocks, iCal; control: the Guide shows it), and in `get_calendar_range_test`
   `test_a_guide_request_is_one_day_and_never_the_guests` (the guest and nobody with `guide`) and
   `page_guide_test::test_a_holders_first_paint_adds_their_courses_in_the_guide_alone` (the page's first paint),
   `get_calendar_range_test::test_the_guide_is_answered_as_a_non_holder_while_the_site_does_not_offer_it` (setting off:
   the manager gets the non-holder's answer; control: on) and
   `scope_guide_test::test_a_suspended_own_enrolment_leaves_the_course_to_the_capability_once`.
2. **Which object decides the context?** Each candidate course's own context: `has_capability()` in
   `\core\context\course::instance($row->id)`, so an override at the course (prevent or prohibit) takes it out whatever
   the category grants. The client posts no context: the category and course narrowings are the existing parameters,
   judged by `for_viewer()` as before (a refused category drops back to the site on the page, the one refusal in the
   service), and a course narrowing that is not one of the viewer's own reaches an added course only after the same
   eligibility read of that course row (`scope::added_course()`; the site course never). Tests
   (`scope_guide_test`): `test_a_holder_sees_the_courses_of_their_category_and_no_other`,
   `test_a_course_override_drops_the_course` (prohibit and prevent; control: the override removed),
   `test_a_course_narrowing_reaches_an_added_course_and_nothing_else` (another category's course, a missing id and the
   site are the one refusal; control: the added course alone, and the viewer's own course with nothing added).
3. **Which facts does the decision read, and are they the recorded ones?** All read live, per request, per course, in
   this order (`scope::eligible()`): the capability in the course's context; a way in as staff, `is_viewing()`
   (`moodle/course:view`: the capability names a role, not a reader who may enter, and a role holding it without
   `course:view` would otherwise read the events and the dictionary, names, addresses and venue, of courses core would
   not show it; `local_unlistedcourses` counts a viewer as staff through the same answer, so an unlisted course is
   added for a holder with `course:view` and for none without); the course's `visible`, or
   `moodle/course:viewhiddencourses` there (core's event factory never checks a course event's course, so this is the
   only guard for a hidden course's course events); the course's category through `scope::accepts_category()`, the page's
   one category rule (core's `is_uservisible()` and local_unlistedcourses' `category_access`), memoised per category for
   the call. The candidates are the window's events as core's vault reads them (begun inside, or still running at its
   start), visible, of no group, of no override (`priority IS NULL`), not a person's, a group's, a category's or the
   site's, of a kind that is on, outside the viewer's own courses and inside a category narrowing's subtree. An
   activity's own visibility is core's: the second `api::get_events()` call keeps `core_events::visible()`, so
   `cm_info::$uservisible` (visibility, availability, the module's view capability) drops what the holder cannot see.
   Tests: `test_a_hidden_course_needs_viewhiddencourses` (a role with the capability alone; control: with
   viewhiddencourses), `test_an_unlisted_category_drops_its_courses` (a holder at the system context, whom the plugin's
   role term does not read; control: listed again), `test_an_activity_the_holder_cannot_see_is_dropped`
   (`mod/assign:view` prohibited at the module; control: inherited), `test_the_event_types_narrow_the_added_courses`.
4. **Which other doors reach the same effect?** The added events come from one function, `core_events::added_raw()`,
   called only from `core_events::items()` when the scope carries added courses, and the scope carries them only when
   built by `scope::for_guide()`, whose two callers are named in answer 1. The candidates' SQL, the eligibility and the
   predicate each exist once. Core's calendar shows no course without an enrolment (or `calendar_adminseesall` for the
   site's administrators, which `for_viewer()` already follows), so no core route reaches the same set; core's course
   pages show the same course and activity names to the same manager. A filter handed to core's vault narrows what it
   is asked, not what it returns, so the second call's answer is judged again event by event
   (`scope::admits_added()`): an event of an added course, classified course or activity, of no group, not a user
   event. Tests: `test_the_second_call_asks_for_no_group_user_or_override` (with `calendar_adminseesall` on and a holder
   whose own groups argument is every group: no group event, user event, user override or group override comes back
   from the second call; force: the own call does bring the group event), `test_only_course_and_activity_events_of_an_
   added_course_are_admitted` (a component's course event of an added course stays out end to end; the predicate on a
   course event, an activity event, a component's event, a group event, another course's event and a user event).
5. **What may the client post, and which fields are stored?** Two booleans, `guide` and `all` (`PARAM_BOOL`, default
   false), beside the existing narrowings. Nothing is stored. `guide` switches the scope builder and nothing else, and
   needs a one-day window (`from === to`, refused at the shape check before login otherwise), so `all` bounds one day's
   answer at `GUIDE_ALL` courses; the candidates statement reads at most `GUIDE_CANDIDATES` (5,000) rows. The answer's
   `added` is an allowlist of three server-computed values (`total`, `shown`, `cut`), declared optional in the
   returns because the visitor's public answer shares the range's shape and has no Guide
   (`calendar_public_test::test_each_half_is_the_visitors_and_nothing_else_travels` cleans each half against it); the
   logged-in range always sends it. The items and the course dictionary keep their allowlists. Tests: `get_calendar_range_test::test_the_guide_adds_a_holders_courses_and_nothing_
   else_does` (without `guide` the same request is the own calendar), `test_the_cap_and_load_all` (101 courses: 100
   shown, total 101, cut; with `all`, 101, not cut).
6. **What does the interface do, in order?** The page embeds the Guide day's answer built with the added scope. A move
   of day, a filter change or a view switch to the Guide asks the range with `guide: true` and `all` as the page's
   `loadall` ref holds it (false until "Load all" is pressed, for the page's life); any other view asks without either.
   "Load all" asks the same day again with `all: true` and writes no address. Each request is judged alone by the
   server: `all` raises a bound, never a right. Jest: `GuideView.test.tsx` "the added courses" (the request's arguments
   in the Guide and in the month, the button's request, the line alone past the cap), `guide.test.ts` "the added
   courses' line", `model.test.ts` (`rangeArgs()` names neither key outside the Guide).
7. **What is created, and what removes it?** Nothing on the server. On the client, one ref and one state for the
   page's life. The category memo of `scope::eligible()` lives for one call.
8. **Where does a refusal happen, and what does it look like?** There is no new refusal for a reader: an account
   without the capability gets its own scope, the same answer as a holder whose day adds nothing (`added` all zero).
   The two refusals that exist are the calendar's one `refusal`: a Guide request of more than one day (at the shape
   check, before login, so it says nothing about the site), and a course narrowing that is neither the viewer's nor an
   eligible added course (the same answer as a course that does not exist). A course dropped by any check is simply not
   counted, so the count says nothing about courses the holder may not be shown.
9. **What leaves the server, to whom, and in which format?** To the holder alone, the same item shape the range answers
   for the viewer's own events (names in the plain spelling, formatted in the event's context), and the added courses'
   entries in the course dictionary, `enrolled` false and `participants` null (an added course is never counted for
   participants: `range::courses()` counts only event courses of the `event_courses` source, which reads the viewer's
   own courses; test `test_an_added_course_has_no_participants_and_no_enrolment`, control: the participant's own answer
   counts 1). The client draws every value as React text; the count line is `calendar_guideshowing` filled through
   `strings.ts fill()` with numbers from `Intl.NumberFormat` in the page's language, and "Load all" is a `btn btn-link`
   (the Design System's link button, under the page's `.dim-cal .btn-link` rule). Nothing of the added scope reaches the
   visitor's page, the blocks or the iCal feed.

## Known limitations

- The candidates statement is cut at `GUIDE_CANDIDATES` (5,000 courses, category then course order) before the per
  course capability is read, so a non-admin holder whose category sorts late on a site with more candidates can be shown
  an understated total.
- The count is of courses with a visible event row in the day, even when every such event is later dropped by a
  per-event rule (an activity not `uservisible`, availability): it reveals existence only, and only of courses the
  holder already holds the capability and a way in as staff for.

## Cost (the profile behind "Load all")

Measured before the button was built (owner's condition in `STUDY.md` 13.3), a Guide day with 1,000 added courses:
+18 MB of heap and +14,000 DOM nodes (21.4 MB to 39 MB; 1,718 to 23,815 nodes); the server's first paint 0.95 s with
2,060 reads, the extra reads being the existing `course_get_url()`, two per course; the range service 1.0 s, 920 KB
of JSON, 40 KB on the wire. Verdict: "Load all" is offered, up to `GUIDE_ALL`.

The two reads per course were taken out afterwards (`range::view_url()`): the course dictionary builds
`/course/view.php?id=` itself for a format that keeps core's `get_view_url()` and asks core for any other. What a course
still costs is core's `get_fast_modinfo()` of an event course, one statement (its child contexts);
`course_view_url_test` holds both.

## Mutation gates

`mutations/gates.conf`, block "The Guide's manager scope (G2b, ...)": `guide_ws_switch`, `guide_ws_one_day`,
`guide_ws_all_cap`, `guide_page_switch`, `guide_holder_gate`, `guide_capability_check`, `guide_visibility_check`,
`guide_category_check`, `guide_course_view_check`, `guide_ws_offered`, `guide_narrow_eligible`, `guide_cap_slice`, `guide_cap_cut`, `guide_kinds_course`,
`guide_second_call_users`, `guide_admits_kind`, `guide_admits_course`,
`guide_admits_group`, `guide_admits_wired`. Their `#   ->` lines are claims until a sweep
(`mdl mutate moodle-theme_dimensions mutations/gates.conf --fast --changed <base>`) confirms them. The second
call's groups argument has no gate: core reads it only beside a users argument, and the second call passes users
`[]`, so any groups value returns the same events (an equivalent mutant, found by the sweep).
