# G1, the Guide view: security design

The nine answers of the fleet's `secure-by-design` skill for stage G1 of `STUDY.md` (section 12). The effect: **a
logged-in account reads the calendar events it may already read, for one day, drawn as rows against a time axis.**
G1 adds no write, no web service, no SQL, no file and no stored state; every answer is about the page's reading of its
address and about what reaches the browser.

1. **Who may call it, and from where?** The page's existing doors only: the route
   `/theme_dimensions/calendar` and `calendar.php`, both through `page::handle()`. The Guide is a view of that page,
   chosen by `view=guide`, and `page::view_from_request()` reads it only where `page::guide_offered()` answers yes: a
   real account (`isloggedin() && !isguestuser()`) while the setting `calendarguide` is not an explicit `'0'`
   (`page::guide_enabled()`). A visitor of the public calendar (`page::visitor()`) and anyone with the setting off read
   the address as the month; the guest is sent to core's calendar before any view is read, as for every view; a
   visitor of the page without the public calendar goes to the login page before anything is looked up, as before.
   The Moodle app, report builder, `pluginfile`, backup, cron and privacy reach nothing new: G1 has no data of its own.
   Refusal tests: `page_guide_test::test_the_guide_is_an_accounts_only` (the guest, nobody, the setting off, every
   other spelling, a list; the control is an account with the setting unset and `'1'`),
   `test_a_visitor_and_the_guest_never_get_the_guide` (the public calendar draws the month, carries no `guide` prop and
   no link; the guest's redirect), `test_the_first_paint_embeds_one_day` (the setting off: month, no link).
2. **Which object decides the context?** None is posted. The page stands in the system context as before; the events
   come from `range::answer()` over `scope::for_viewer()` and the saved state, exactly as the month's: the scope is the
   viewer's, and a category the range refuses is dropped by `page::scope_for()` before the answer is computed. The
   Guide's `day`, `group` and `zoom` select nothing the viewer could not already read.
3. **Which facts does the decision read, and are they the recorded ones?** The view's decision reads the session
   (logged in, not the guest) and the stored setting, the facts its promise names. The day is a real day of the
   years 1900 to 2999 (`page::view_day_from_request()`, shared with the day view), else today; the window is that one
   day (`window::from_iso($day, $day)`, inside `window::MAX_DAYS`). The range service already answers a one-day window
   for the client's later requests (the day view asks it the same way), so no service changed.
4. **Which other doors reach the same effect?** The effect (reading the viewer's events) is reached today by the month,
   week and day views, the range web service `theme_dimensions_calendar_range` and core's calendar; all of them call
   `range::answer()` with the viewer's scope, and the Guide calls the same function, with no other source. The view
   switch's link (`guideurl`), the toolbar links and the forward to the route (`page::forwarded_params()`) only spell an
   address the page judges again on arrival. The visitor's shell (`PublicCalendar.tsx`) offers no Guide and its props
   carry none (`page_visitor_test` pins the visitor's prop keys).
5. **What may the client post, and which fields are stored?** Nothing is posted and nothing is stored. `view`, `day`,
   `group` and `zoom` are address parameters, read through `page::scalar_param()` (a list reads as absent), each against
   a literal vocabulary: `group` is exactly `category` or the default, `zoom` exactly `3h` or `24h` or the default
   (`page::group_from_request()`, `page::guide_zoom_from_request()`), and a value outside it is dropped, never refused.
   None is in `state::STATE_PARAMS`, so the remembered state is unchanged. Refusal tests:
   `test_unknown_group_and_zoom_read_as_the_defaults` (other spellings, the Trails view's zooms, lists; the defaults are
   never written), `test_the_day_group_and_zoom_are_navigation` (an impossible or out-of-years day reads as today;
   nothing is state).
6. **What does the interface do, in order?** On load the page embeds the one day's answer; the client draws it with no
   request. Previous, next and Today ask the range service for the new day (the existing `rangeArgs()` path, one window
   of one day) and replace or push the address through `history.ts`, the one writer. Group by, the zoom, the 30-minute
   moves, Now and the fold ask nothing and write only the address (replace) or nothing. Back and Forward read the
   address again. Each step is a request the server already accepts for the month or the day view.
7. **What is created, and what removes it?** Nothing: no row, file, cache entry, preference or task. The fold is
   component state, never saved.
8. **Where does a refusal happen, and what does it look like?** There is no refusal to the reader: a view not offered
   reads as the month, an unknown value as its default. That is the page's existing rule, and it makes the answers to a
   visitor, the guest, the setting off and a misspelling the same answer (the month), so the address tells nothing apart.
9. **What leaves the server, to whom, and in which format?** The same range answer the month view embeds, to the same
   reader, plus `guide => {offered, group, zoom}` (a boolean and two values of the vocabulary). The client draws event
   names, course and category names through React text (`textContent`), never as HTML; the popover is the calendar's
   `EventPopover`, unchanged (its one HTML sink, the description, is untouched). The server's layer prints the day
   caption and the agenda through the template's double stashes. An item's accessible name (`calendar_guidebar`, filled
   by `strings.ts fill()`) is an attribute React sets as text. Nothing new is printed into a `style` attribute but
   numbers computed in the client (positions in units of 15 minutes, lanes, the progress and widths in pixels) and, when
   the reader colours by category, the category's pair through `look.ts colourStyle()`, whose `hex()` check every other
   view already applies. A bar's `href` is `model.ts itemHref()`, the month's, through `safeHref()`.
