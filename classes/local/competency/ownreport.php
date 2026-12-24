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
 * Theme Dimensions - The learner's redirect to their own competency breakdown report
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\competency;

use core\context\course as course_context;
use core\context\module as module_context;
use core\context\user as user_context;
use core_competency\api;
use core_competency\user_competency;

/**
 * Whether a request to core's competency breakdown report goes to the viewer's own report.
 *
 * Opened without `user`, or with one the course does not rate, core's page picks the first learner of the course; a
 * learner who is not that one reads somebody else's name above a permission error, as they do on naming another
 * learner. Such a learner is sent to the same page with `user` naming themselves. Everybody else keeps core's page:
 * whoever may read the course's learners ({@see classreport::USERVIEW}), a viewer with a grant over the learner named
 * (a mentor, a parent, a plan reviewer) when core's page would show that learner, a user the course does not rate,
 * the guest and a visitor. A grant over an account the course does not rate exempts nobody: core's page swaps that
 * account for its first learner. Nor does a grant over that first learner when nobody is named: a rated learner who
 * names nobody gets their own report, and reaches the other one by naming it.
 *
 * The decision is taken before core's require_login(), and that is acceptable because the only branch it opens is
 * "it is the viewer's own report", for somebody enrolled in the course: every other answer leaves the request to core.
 * An account that does not exist and a learner the viewer may not read get the same redirect, so it tells nothing
 * about an id. The redirect authorises nothing: core's page asks its own checks of the address it lands on, its
 * require_login() included, which answers both addresses alike and is not asked here.
 *
 * What it does not solve, each ending on the page core showed before: the active group is not read, so in a course
 * with visible groups whose active group leaves out the viewer, or the readable learner named, core still falls to
 * that group's first learner; and
 * core lists its learners from the role assignments, so staff who switched their role to a learner's are sent to a
 * report core does not accept for them.
 *
 * Called from {@see \theme_dimensions\local\hook\after_config}, which redirects outside its catch. Nothing is stored.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ownreport {
    /** @var string Core's competency breakdown report, the script decided for and the redirect's destination. */
    public const SCRIPT = '/report/competency/index.php';

    /**
     * The decision for this request, read from the request and the session.
     *
     * The parameters are the script's own, with its types. A list in any of them throws, and the hook leaves the
     * request to core.
     *
     * @return \core\url|null The address of the viewer's own report, or null to leave the request to core.
     */
    public static function for_request(): ?\core\url {
        global $USER;

        return self::target(
            (string) ($_SERVER['REQUEST_METHOD'] ?? ''),
            (int) optional_param('id', 0, PARAM_INT),
            (int) optional_param(classreport::PARAM_USER, null, PARAM_INT),
            (int) optional_param('mod', null, PARAM_INT),
            isloggedin() ? (int) $USER->id : 0,
            isguestuser()
        );
    }

    /**
     * Where a request to core's breakdown report goes, if anywhere.
     *
     * The guards that need no table come first, in an order where the guest and a visitor stop before any read. The
     * capabilities are asked of the session's user, as core's page asks them. Null means "leave the request to core".
     *
     * @param string $method The request's method; only a GET is redirected.
     * @param int $courseid The course id the script reads.
     * @param int $namedid The learner the request names, 0 for none.
     * @param int $moduleid The activity the report is filtered by, 0 for none.
     * @param int $userid The session user's id, 0 when nobody is logged in.
     * @param bool $guest Whether the session is the guest account's.
     * @return \core\url|null The address of the viewer's own report, or null.
     */
    public static function target(
        string $method,
        int $courseid,
        int $namedid,
        int $moduleid,
        int $userid,
        bool $guest
    ): ?\core\url {
        if (strtoupper($method) !== 'GET') {
            return null;
        }
        if ($userid <= 0 || $guest) {
            return null;
        }
        // Everybody counts as enrolled in the site course, which has no learners of its own.
        if ($courseid <= 0 || $courseid === (int) SITEID) {
            return null;
        }
        // The redirect's own target names the viewer, so the page every redirect lands on stops here, before any read.
        // The checks below would leave it to core as well.
        if ($namedid === $userid) {
            return null;
        }
        if (!api::is_enabled()) {
            return null;
        }
        $coursecontext = course_context::instance($courseid, IGNORE_MISSING);
        if (!$coursecontext) {
            return null;
        }
        // Core lists the learners of the activity's context when one is named.
        $cm = null;
        $learnercontext = $coursecontext;
        if ($moduleid > 0) {
            $cm = get_coursemodule_from_id('', $moduleid, $courseid, false, IGNORE_MISSING);
            if (!$cm) {
                return null;
            }
            $learnercontext = module_context::instance($cm->id);
        }
        // Whoever reads every learner of the course has core's page, or the theme's class report on it.
        if (has_capability(classreport::USERVIEW, $coursecontext)) {
            return null;
        }
        // A learner core's page would show. One it does not list is swapped for the first learner, so the grant over
        // the account named does not count; a grant over that first learner is not looked for, and the viewer gets
        // their own report.
        if (
            $namedid > 0
            && self::may_read_named($namedid, $courseid)
            && is_enrolled($learnercontext, $namedid, classreport::GRADABLE)
        ) {
            return null;
        }
        // Core's two checks on the report itself, api::list_user_competencies_in_course(), and its list of learners in
        // index.php, asked for the viewer: never send somebody where they would be refused.
        if (!has_any_capability(classreport::COURSEVIEW, $coursecontext)) {
            return null;
        }
        if (!user_competency::can_read_user_in_course($userid, $courseid)) {
            return null;
        }
        // Suspended enrolments count, because core's list of learners counts them.
        if (!is_enrolled($learnercontext, $userid, classreport::GRADABLE)) {
            return null;
        }
        // With an activity named, core's two checks in api::list_course_module_competencies_in_course_module(). Last,
        // because the first one builds the course's module information.
        if ($cm && !get_fast_modinfo($cm->course)->get_cm($cm->id)->uservisible) {
            return null;
        }
        if ($cm && !has_any_capability(classreport::COURSEVIEW, $learnercontext)) {
            return null;
        }

        $params = ['id' => $courseid, classreport::PARAM_USER => $userid];
        if ($moduleid > 0) {
            $params['mod'] = $moduleid;
        }
        return new \core\url(self::SCRIPT, $params);
    }

    /**
     * Whether core would let the viewer read the learner the request names.
     *
     * An account that does not exist answers false, as one the viewer may not read does.
     *
     * @param int $namedid The learner the request names.
     * @param int $courseid The course.
     * @return bool
     */
    private static function may_read_named(int $namedid, int $courseid): bool {
        // Core's check throws on an account without a context.
        if (!user_context::instance($namedid, IGNORE_MISSING)) {
            return false;
        }
        return user_competency::can_read_user_in_course($namedid, $courseid);
    }
}
