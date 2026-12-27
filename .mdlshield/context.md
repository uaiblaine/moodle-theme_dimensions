# Review context for theme_dimensions

`theme_dimensions` is a Moodle 5.3 theme, a child of Boost Union (and so of Boost), carrying one
organisation's branding and a few behaviours that need no plugin of their own. It overrides: the login page
(its own `loginform` template and a side panel in place of core's `core/login_panel`, on every page of the login
layout; `auth_loginsteps` draws its own screens on its own shell and gets nothing from this theme); where the navbar
shows the user's name (the name itself is core's `fullname()`); the user profile page; the course category pages (a
`course_renderer` override, a hero and a showcase listing); and an optional reduced "focus mode" shell for
activities. It depends on `theme_boost_union`, `local_unlistedcourses`, `local_dimensions` and `block_dimensions`
(2026100507: its `plan_cards` draws the learning plans page, `admin/tool/lp/plans.php`, through the derived renderer
`theme_dimensions\output\tool_lp_renderer` and the read service `theme_dimensions_get_plan_cards`, which repeats
`core_competency\api::list_user_plans()`'s access rule before building; from 2026100645 (block_dimensions 2026100508)
the service also passes through each card's favourite flag, which the block offers only on the session user's own
list, and the plan templates' tag values, and the page loads the block's `favourite_star` module, the theme writing no
favourite itself; from 2026100647 the same renderer draws core's course competencies page,
`admin/tool/lp/coursecompetencies.php`, with extras the read service `theme_dimensions_get_course_competency_extras`
gives back after core's client re-render: it logs into the course as core's `tool_lp_data_for_course_competencies_page`
does and calls `core_competency\api::list_course_competencies()` for core's capability check, refuses the site course,
returns the class distribution only to a viewer who may see the whole class (`moodle/competency:coursecompetencymanage`
in the course, or `moodle/competency:competencygrade` there when the course is not in separate groups mode or the
viewer holds `moodle/site:accessallgroups`; a grader limited to their groups gets none), and a learner's figures only for the session user (no user id
is a parameter); the distribution is counts per competency over the enrolled users with
`moodle/competency:coursecompetencygradable`, kept in the application cache `coursecompetencyclass` under revisions
minted by event observers; from 2026100649 the same renderer also dates the evidence page,
`admin/tool/lp/user_evidence_list.php`, and the read service `theme_dimensions_get_user_evidence_feed` reads
`competency_evidence` across all of a user's competencies through `theme_dimensions\local\competency\evidencelist`,
under core's rule for a user competency's evidence, `user_competency::can_read_user()` (the rule of
`core_competency\api::list_evidence()`), asked once per request before anything is read and again by the read class
itself; it returns what core's `evidence_exporter` shows the same viewer on the user competency page (core's description,
the rating's name, the acting user's full name, the note, an http(s) address) and folds other components' rows into
counts per month; `local_dimensions` (2026100543) is the destination of the plan owner's redirect below); `customfield_picture` (the badges' and
the share picture's field type) is optional, asked for at run time. It owns one
table, `theme_dimensions_cat` (the branding of a category; its one personal datum is the
`usermodified` authorship stamp, which the privacy provider exports and clears to 0 on deletion).

## Who is trusted

- Site administrators, and holders of `theme/boost_union:configure` for the settings page, are fully trusted.
- The theme **declares no capabilities** (no `db/access.php`). It borrows core's: the category appearance editor
  (`categoryhero.php`) needs `moodle/category:manage`; the profile and listing rules use staff escapes
  (`moodle/user:viewdetails`, `moodle/user:viewalldetails`, `moodle/course:viewhiddencourses`,
  `moodle/course:viewparticipants`).
- What counts as unlisted or public for a course or a category is decided by `local_unlistedcourses`, never by
  this theme. A course editor cannot publish a course by editing a field here.
- Untrusted: visitors who are not logged in, every authenticated user, course and category names, summaries,
  custom field values, identity provider names, and any url that reaches a `style` attribute.

## Surfaces

- **Anonymous surfaces, the part that matters most.** The site keeps `forcelogin` on, yet three things answer a
  visitor: the public landing page of a course (`landing.php`, a 303 to the route
  `/theme_dimensions/landing/{course}` once the router is configured), the public page of a category
  (`category.php` and `/theme_dimensions/category/{category}`), and the images of both through
  `theme_dimensions_pluginfile()`. Neither route sets `requirelogin`; both decide in `request::handle()`.
  Category pages are on unless the setting is stored as `0`; serving the root of the course index is off unless
  stored as `1`.
- **The page of a selection** (the page model *Selection*, a course whose notices are mod_noticeboard's) answers at the same
  address and through the same guards of `request::handle()`. After them it calls `\mod_noticeboard\api::page_board()`
  once, which asks again whether this viewer may open the page and gives everybody it lets in the same: no draft, no
  scheduled notice, none for the enrolled only. Its values are plain and escaped once by the templates; the page's text
  alone is HTML, cleaned by the activity, and the theme rewrites only its heading tags. The call comes before any
  enrolment method's code, and while the selection is suspended or cancelled no method's hook is called. Without an answer (no board
  feeds the page, or the viewer may not open it) the theme cannot know the situation and the enrolment area is any
  course's: documented in the README, where the way to close every door is to switch the method off.
- Web services, five in all (`db/services.php`), each `ajax` with an empty `capabilities` entry. Four are
  `loginrequired`: `theme_dimensions_get_category_rows` (read), `theme_dimensions_get_card_details`
  (read), `theme_dimensions_toggle_wishlist` (write: core's own favourite) and
  `theme_dimensions_remember_category_state` (write: the reader's own remembered state of one category, a
  user preference, validated against fixed vocabularies and the site's filter fields). Access is decided in the
  function: `require_login()`, refusal of the guest account, then `guard::category()` or `guard::course()` (context
  derived server side, core visibility, then the unlisted predicate). A raw context id is never accepted. The fifth,
  `theme_dimensions_get_public_category_rows`, is not `loginrequired`: it serves a public category's
  listing to a visitor, refuses every logged-in session, and is closed until the site opens it.
- Page scripts: `categoryhero.php` (`moodle/category:manage`), `focus.php` (`require_login`, `require_sesskey`),
  `unavailable.php`, `landing.php`, `category.php`. An `after_config` hook redirects a user who may not discover a
  course or category (on `/enrol/index.php`, `/course/info.php`, `/course/index.php`); it skips CLI, AJAX and web
  service requests. On `/admin/tool/lp/plan.php` and `/admin/tool/lp/user_competency_in_plan.php` the same hook reads
  `competency_plan.userid` by id BEFORE core's checks, only to send the plan's owner (a logged-in non-guest account
  equal to that row's `userid`, holding `local/dimensions:view`, on a GET without `noredirect`) to
  `/local/dimensions/view-plan.php`; anything else, a missing plan included, is left to core's page unchanged
  (`local\competency\ownerredirect`). Other hooks: head tags for share previews, the course form (three callbacks), and an observer
  that drops a deleted category's branding row. One adhoc task, `materialise_focusmode_default`, which never throws.
- **The class report of competency ratings** (`report/competency/index.php` without `user`, 2026100650): the derived
  renderer `theme_dimensions\output\report_competency_renderer` draws the Report Builder system report
  `theme_dimensions\reportbuilder\local\systemreports\class_ratings` instead of core's one-learner breakdown, so the
  theme lists a course's learners with their rating in every course competency. Its `can_view()` repeats core's
  check, which lived in core's export the class mode no longer calls (`local\competency\classreport::may_view()`:
  competencies enabled, `can_access_course()` with active enrolments, `moodle/competency:coursecompetencyview` or
  `coursecompetencymanage`, and `moodle/competency:usercompetencyview` at course level); a viewer with per-user grants
  only keeps core's page. Its base condition (`classreport::learners()`) is core's enrolled-with-capability join on
  `moodle/competency:coursecompetencygradable` in the viewer's groups: separate groups without
  `moodle/site:accessallgroups` read their own groups, and a viewer in NO group reads no row, deliberately stricter
  than core's page (core's active group 0 means everybody). The page, Report Builder's table requests and its
  download all build the report, so all apply both. The only parameter, `moduleid`, narrows the columns to an
  activity of the same course. Cells carry core's grading-popup hooks only for `moodle/competency:competencygrade`;
  the dialogue and its web services are core's. Reading writes nothing. Stored filter values (core's
  `reportbuilder_user_filter` under this report) are declared, exported and deleted by the theme's provider, and removed with the course (a `course_deleted` observer, by the
  event's context id). Every Report Builder door (retrieve, dynamic table, filter set and reset, download) rebuilds the
  report from its persistent and re-asks `can_view()` and the group condition; the learner selector beside the report
  lists the same learners as the report, not core's active-group list.
- File serving, which differs by area. Category areas (`categoryhero`, `categorycover`, `categoryogimage`, three
  badges, `categorycovervideo`) go through `branding::resolve()`: category context, id in the path, content hash
  and filename, and `is_valid_image()`; the cover video is checked by its first bytes. Course areas go through
  `publicfiles::resolve()`, which requires the course to be public now and to carry a landing page model: `hero` is the
  course image GD accepts, matched by hash and filename; `ogimage` is the derivative the plugin made, or 404;
  `summary` serves images only and checks no hash; `badge` is matched by hash
  and filename, is not image-checked by this resolver, and is also served to a logged-in viewer who may see the course.
- Compiled or evaluated input: Boost Union's custom SCSS settings are inherited through its callbacks and compiled
  by core; this theme adds no admin-written SCSS. The focus-mode excluded page types are a `PARAM_RAW`
  textarea that is matched, never rendered. The login notice (`loginpanelfoot`) is stored
  raw and passes through `format_text()` into a triple stash.
- Stored data: the branding table and its cache, and five user preferences (focus width, view, the state left on
  each recent category page, folded header, folded course notice) under a `user_preference_provider`. The rank and war name profile fields belong to `local_rank`; this theme creates
  none.

## Facts that look like findings but are by design

- **Visitor refusals are uniform.** A non-public course, an unlisted one and a nonexistent id all answer a visitor
  with the login page before the course is looked up; web service misses share one exception. A different
  answer per case would be an existence oracle.
- **`publicaccess::is_public()` fails closed; `redirector::is_ghosted()` fails open.** Opposite on purpose: one
  withholds a page from the internet, the other must not strand a user who is entitled.
- **The course competencies page shows every viewer each listed activity's outcome** (`competency_modulecomp`), which
  core's web service `core_competency_list_course_module_competencies` already returns to any viewer of the activity
  holding `coursecompetencyview`: showing it beside the activity is parity with what core serves that viewer, for the
  activities core's page already lists to that viewer. The class distribution counts a suspended enrolment, as core rates one;
  it differs from core's own statistics, which count every row of the course, enrolled or not.
- **The profile callback can only prevent** (`theme_dimensions_control_view_profile()` never returns
  force-allow); its memo key carries the viewer.
- **The theme carries no username mask.** A CPF mask on the login form, if any, is `auth_loginsteps`' (with its own
  `?nocpf=1` bypass); the theme's form keeps core's hooks (`form#login`, `#username`) for it. Failed
  logins are counted in `$SESSION`, never on the account, so no hint tells a visitor which usernames exist.
- **No identity provider image is fetched from the provider**; only a url under the site's own wwwroot is kept.
- **Style attributes are a CSS context.** Two sinks print a url into `style` through `styleurl::safe()`, which
  refuses an ampersand; a third prints colour channels parsed into integers. A new value in a `style` attribute
  must use one of these.
- **Public pages clean what editors wrote.** On a public course the summary and textarea sections are cleaned
  whoever is looking; a triple stash on a public page is a finding unless its value is cleaned.
- **The navbar shows `fullname()` as core composes it**, which is the service name (the alternate name `local_rank`
  keeps) wherever the site's `fullnamedisplay` names it; during "log in as" core shows the real user's name.

## De-emphasise

- `amd/build/**` is minified output of `amd/src/**`; review the source.
- `docs/**`, `mutations/**`, `lang/**` and `tests/**` carry no production behaviour.
- `scss/**` and the visual detail of templates, unless they expose data the viewer should not see.
- `classes/output/core/course_renderer.php` copies parts of core's renderer on purpose; compare with core.
