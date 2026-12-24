<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Theme Dimensions - after_config hook callback
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\hook;

use theme_dimensions\local\calendar\coreview;
use theme_dimensions\local\calendar\ical;
use theme_dimensions\local\category\criteria;
use theme_dimensions\local\category\request;
use theme_dimensions\local\competency\ownerredirect;
use theme_dimensions\local\competency\ownreport;
use theme_dimensions\local\guesthome;
use theme_dimensions\local\landing\redirector;

/**
 * Ghosts what this user must not discover, forwards the enrolment page to the landing page, and points the guest home.
 *
 * after_config is the only moment early enough: enrol/index.php redirects on its own a few
 * lines in (visitors to the login page, enrolled users to the course). The callback reads the
 * request shape and delegates every decision to {@see redirector}, where the unit tests live.
 *
 * The request shapes read:
 * - every web request: the guest account's home page ({@see guesthome}), an in-memory override
 *   of defaulthomepage that must be in place before index.php or the navigation reads it.
 *   lib/setup.php dispatches after_config once the session has started, so isguestuser() reads
 *   the real session. It reads no $SCRIPT, because under the router $SCRIPT is /r.php;
 * - /enrol/index.php and /course/info.php: ghosted over the course they name, read as core reads it
 *   ({@see redirector::is_request_ghosted()}: on info.php a `name` wins over `id`), the first then
 *   forwarded to the landing page;
 * - /course/view.php: every request, by `name`, `idnumber` or `id` as core reads them, is answered by
 *   {@see redirector::view_answer()}: a missing course and a withheld one go to the ghost page, and a
 *   visitor core sends to the login page gets that page here, before core reads the course or its `sectionid`
 *   ({@see redirector::visitor_login_first()}, which /course/info.php asks too);
 * - /course/section.php: the same, by the section's `id`, in {@see redirector::section_answer()}: a missing
 *   section and one of a withheld course go to the ghost page;
 * - /course/index.php?categoryid=N: a visitor is forwarded to the public page of a category the
 *   site serves anonymously; anybody else core would show the page to (the guest account, and a
 *   visitor where core does not send them to the login page) is ghosted over an unlisted
 *   category, so a guessed category URL answers as a guessed course one does instead of naming
 *   the category in the heading, breadcrumb and title. The forward is asked first and only for a
 *   public category, which is never unlisted, so the two never collide;
 * - /calendar/view.php: forwarded to the theme's calendar page ({@see coreview});
 * - /calendar/export_execute.php: core's iCal feed, answered by the theme's copy ({@see ical})
 *   so the feed withholds what the page withholds. That script defines NO_MOODLE_COOKIES, but
 *   lib/setup.php still dispatches after_config for it;
 * - /admin/tool/lp/plan.php and /admin/tool/lp/user_competency_in_plan.php: the plan's owner
 *   alone is forwarded to local_dimensions' plan overview ({@see ownerredirect});
 * - /report/competency/index.php: a learner core would refuse, because the report it picks is somebody else's, is
 *   forwarded to their own report on the same page ({@see ownreport}).
 *
 * The category, calendar, plan and report branches read $SCRIPT and end the request with redirect(), so they
 * have no unit test. Their guards are Behat scenarios: "Guessing the URL of an unlisted category
 * reveals nothing about it" (theme_dimensions_unlisted.feature), the visitor forward
 * (theme_dimensions_category.feature), the calendar redirect (theme_dimensions_calendar.feature)
 * and the plan owner's and the learner's report (theme_dimensions_competency.feature); the calendar decision itself
 * is coreview_test's, the plan's ownerredirect_test's, the report's ownreport_test's.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class after_config {
    /**
     * Point the guest home, ghost an unreachable course or category, forward /enrol/index.php to the landing page,
     * core's calendar to the theme's, a plan's owner to the plan overview and a learner to their own competency
     * report, and serve core's iCal feed with the theme's withholding.
     *
     * @param \core\hook\after_config $hook The hook.
     */
    public static function callback(\core\hook\after_config $hook): void {
        global $CFG, $SCRIPT;

        // Never during install/upgrade, and never off a web page request.
        if (during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        if (
            (defined('CLI_SCRIPT') && CLI_SCRIPT)
                || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)
                || (defined('WS_SERVER') && WS_SERVER)
        ) {
            return;
        }
        // Reads two cached settings and the session: nothing here can fail a page that loaded config.
        guesthome::apply();
        // One spelling for every comparison below: a server that keeps double slashes or ignores case runs core's page
        // under another one.
        $script = redirector::script((string) ($SCRIPT ?? ''));
        if ($script === ownerredirect::PLAN_SCRIPT || $script === ownerredirect::COMPETENCY_SCRIPT) {
            // Decide inside the try and redirect outside it, as in the branches below.
            try {
                $target = ownerredirect::for_request($script);
            } catch (\Throwable $exception) {
                // A forwarding convenience must never take core's plan pages down.
                return;
            }
            if ($target !== null) {
                redirect($target);
            }
            return;
        }
        if ($script === ownreport::SCRIPT) {
            // Decide inside the try and redirect outside it, as in the branches below.
            try {
                $target = ownreport::for_request();
            } catch (\Throwable $exception) {
                // A forwarding convenience must never take core's report down.
                return;
            }
            if ($target !== null) {
                redirect($target);
            }
            return;
        }
        if ($script === redirector::SCRIPT_CATEGORY) {
            $categoryid = optional_param('categoryid', 0, PARAM_INT);
            /* The id 0 (the root of the course index) goes through the same two calls: the
               forward asks whether the site serves the root anonymously, and the ghost answers
               false for the pseudo-category, which holds no row.

               Decide inside the try and redirect outside it: redirect() ends the request, and
               inside a catch-all it would put Moodle's whole shutdown path under this handler. */
            try {
                // Only a visitor is forwarded; the request's parameters are read only then.
                $target = isloggedin() ? null : redirector::category_page_target($categoryid);
                if ($target !== null) {
                    $target->params(request::forwarded_params($categoryid));
                }
            } catch (\Throwable $exception) {
                // A forwarding convenience must never take a page down.
                return;
            }
            if ($target !== null) {
                redirect($target);
            }
            try {
                $ghosted = redirector::is_category_ghosted($categoryid);
            } catch (\Throwable $exception) {
                // A visibility convenience must never take a page down.
                return;
            }
            if ($ghosted) {
                redirect(redirector::ghost_url());
            }
            return;
        }
        if ($script === '/calendar/view.php') {
            // Decide inside the try and redirect outside it, as in the branches above.
            try {
                $target = coreview::target(
                    coreview::request_params(),
                    coreview::enabled(),
                    coreview::account(),
                    coreview::gregorian(),
                    \core_date::get_user_timezone_object(),
                    time(),
                    \Closure::fromCallable([coreview::class, 'course_category'])
                );
            } catch (\Throwable $exception) {
                // A forwarding convenience must never take core's calendar down.
                return;
            }
            if ($target !== null) {
                redirect($target);
            }
            return;
        }
        if ($script === '/calendar/export_execute.php') {
            // The feed is served outside any catch: a failure of the withholding must not fall back to core's feed,
            // which would hand out what the theme withholds.
            if (coreview::enabled()) {
                ical::serve();
                die();
            }
            return;
        }
        if ($script === redirector::SCRIPT_VIEW || $script === redirector::SCRIPT_SECTION) {
            $answer = self::page_decision($script);
            if ($answer === redirector::ANSWER_LOGIN) {
                // Whatever the address names: the login page, wantsurl and SSO hook are the ones an existing course
                // gets, and nothing of $PAGE is touched before the visitor branch. It returns only when an auth plugin
                // logged the visitor in, who is then decided again as a logged-in one.
                require_login();
                $answer = self::page_decision($script);
            }
            if ($answer === redirector::ANSWER_GHOST) {
                redirect(redirector::ghost_url());
            }
            return;
        }
        if ($script !== redirector::SCRIPT_ENROL && $script !== redirector::SCRIPT_INFO) {
            return;
        }
        if (redirector::visitor_login_first($script)) {
            // Core's info.php reads the course, and errs on a missing one, before its require_login(): the login page
            // first, so a missing course gets the page an existing one gets. It returns only when an auth plugin
            // logged the visitor in, who is then decided below as a logged-in one.
            require_login();
        }

        // Decide inside the try and redirect outside it, as in the category branch above.
        try {
            // Read as core reads them: course/info.php takes a truthy raw `name` over `id` (redirector::addressed_course()).
            $courseid = (int) optional_param('id', 0, PARAM_INT);
            $name = $script === redirector::SCRIPT_INFO ? (string) optional_param('name', '', PARAM_RAW) : '';
            $ghosted = redirector::is_request_ghosted($script, $courseid, $name);
        } catch (\Throwable $exception) {
            // A visibility convenience must never take a page down.
            return;
        }
        if ($ghosted) {
            redirect(redirector::ghost_url());
        }

        if ($script !== redirector::SCRIPT_ENROL) {
            return;
        }

        // Core's enrol/index.php reads neither: a list in them must leave its page to core, not end it.
        $action = (string) criteria::param('action', '', PARAM_ALPHANUMEXT);
        $bypass = criteria::param(redirector::BYPASS_PARAM, 1, PARAM_INT) === 0;

        try {
            $target = redirector::enrol_page_target($courseid, $action, $bypass);
        } catch (\Throwable $exception) {
            // A forwarding convenience must never take the enrolment page down.
            return;
        }
        if ($target) {
            redirect($target);
        }
    }

    /**
     * Read /course/view.php's or /course/section.php's parameters as core does and ask the redirector's answer for it
     * ({@see redirector::view_answer()}, {@see redirector::section_answer()}).
     *
     * Never throws: a failure leaves the page to core.
     *
     * @param string $script redirector::SCRIPT_VIEW or redirector::SCRIPT_SECTION.
     * @return string|null One of the redirector's ANSWER_ constants, or null.
     */
    private static function page_decision(string $script): ?string {
        try {
            if ($script === redirector::SCRIPT_SECTION) {
                return redirector::section_answer((int) optional_param('id', 0, PARAM_INT));
            }
            return redirector::view_answer(
                (int) optional_param('id', 0, PARAM_INT),
                (string) optional_param('name', '', PARAM_TEXT),
                (string) optional_param('idnumber', '', PARAM_RAW)
            );
        } catch (\Throwable $exception) {
            // A visibility convenience must never take a page down.
            return null;
        }
    }
}
