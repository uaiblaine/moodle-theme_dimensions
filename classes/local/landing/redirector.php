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
 * Theme Dimensions - Standard enrolment page forwarding decision
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use theme_dimensions\local\category\publicaccess as categorypublicaccess;
use local_unlistedcourses\access;
use theme_dimensions\local\landingfields;
use theme_dimensions\local\programlock;

/**
 * Decides whether a request to the standard enrolment page forwards to the landing page.
 *
 * The decisions live here, unit-testable; the after_config hook callback
 * ({@see \theme_dimensions\local\hook\after_config}) only reads the request
 * (script, parameters) and performs the redirect. Old links, the course
 * listings' enrolment icons and require_login()'s bounce of a non-enrolled user
 * all go through enrol/index.php, so forwarding it makes the landing page the
 * entry of a course that opted in.
 *
 * The ghost decisions live here too: {@see is_ghosted()} and its address twins
 * answer over a course, {@see is_category_ghosted()} over a category. On a
 * course address the callback asks the ghost before the enrolment forward.
 *
 * {@see category_page_target()} is the category's counterpart of the enrolment
 * forward: a visitor who reaches the showcase's own address is sent to the
 * public page of a public category rather than to core's forcelogin wall.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class redirector {
    /**
     * @var string Query parameter that keeps a request on the standard page when set to 0.
     *
     * The landing page's own guest-access link carries it: guest access with a
     * password lives in enrol_guest's widget on the standard page, and
     * forwarding that request would bounce the visitor straight back.
     */
    public const BYPASS_PARAM = 'landing';

    /** @var string The standard enrolment page, as {@see script()} spells it. */
    public const SCRIPT_ENROL = '/enrol/index.php';

    /** @var string Core's course information page, as {@see script()} spells it. */
    public const SCRIPT_INFO = '/course/info.php';

    /** @var string Core's course index, a category's page, as {@see script()} spells it. */
    public const SCRIPT_CATEGORY = '/course/index.php';

    /** @var string Core's course page, as {@see script()} spells it. */
    public const SCRIPT_VIEW = '/course/view.php';

    /** @var string Core's page of one course section, as {@see script()} spells it. */
    public const SCRIPT_SECTION = '/course/section.php';

    /** @var string {@see view_answer()}: send the request to the ghost page. */
    public const ANSWER_GHOST = 'ghost';

    /** @var string {@see view_answer()}: send the visitor to the login page, as core's require_login() does. */
    public const ANSWER_LOGIN = 'login';

    /**
     * The script of a request in the one spelling the after_config callback compares: lower case, single slashes.
     *
     * A web server that does not merge slashes, or a file system that ignores case, runs /course//info.php or
     * /Course/Info.php as core's page while $SCRIPT keeps the spelling of the request, which a plain comparison
     * would wave past every ghost.
     *
     * @param string $script $SCRIPT as core set it.
     * @return string The normalised script.
     */
    public static function script(string $script): string {
        return (string) preg_replace('#/{2,}#', '/', strtolower($script));
    }

    /**
     * Which course a request to a course address names, read as the script itself reads its parameters.
     *
     * /course/info.php reads `name` (PARAM_RAW) first and, when it is truthy, looks the course up by shortname and
     * never reads `id`; only without a name does `id` decide. /enrol/index.php reads `id` alone. Asking anything
     * else would ghost one course while core shows another: ?id=1&name=<unlisted> would be judged on the site.
     * PHP's truthiness is core's own test (`if ($name)`): a name of '0' is no name.
     *
     * @param string $script The script, normalised by {@see script()}.
     * @param int $id The `id` parameter, PARAM_INT, 0 when absent.
     * @param string $name The `name` parameter, PARAM_RAW, '' when absent.
     * @return array|null ['shortname' => string] or ['id' => int]; null when the script is no course address or names
     *     no course.
     */
    public static function addressed_course(string $script, int $id, string $name): ?array {
        if ($script === self::SCRIPT_INFO && $name) {
            return ['shortname' => $name];
        }
        if ($script !== self::SCRIPT_INFO && $script !== self::SCRIPT_ENROL) {
            return null;
        }
        return $id ? ['id' => $id] : null;
    }

    /**
     * Whether a request to a course address (/enrol/index.php, /course/info.php) must be sent to the ghost page.
     *
     * The after_config callback's whole decision over a course address, so that it has a unit test: the course
     * {@see addressed_course()} reads, asked of {@see is_shortname_ghosted()} or {@see is_address_ghosted()} for that
     * script.
     *
     * @param string $script The script, normalised by {@see script()}.
     * @param int $id The `id` parameter, PARAM_INT, 0 when absent.
     * @param string $name The `name` parameter, PARAM_RAW, '' when absent.
     * @param string|null $predicate The predicate class; tests pass a nonexistent one to pin the fail-open answer.
     * @return bool True when the request must be ghosted.
     */
    public static function is_request_ghosted(string $script, int $id, string $name, ?string $predicate = null): bool {
        $course = self::addressed_course($script, $id, $name);
        if ($course === null) {
            return false;
        }
        if (isset($course['shortname'])) {
            return self::is_shortname_ghosted($course['shortname'], $predicate, $script);
        }
        return self::is_address_ghosted($course['id'], $predicate, $script);
    }

    /**
     * Whether core answers somebody who is not logged in with the login page on this script, before it shows them
     * anything of the course or category the request names.
     *
     * /enrol/index.php always does. /course/info.php and /course/index.php call require_login() only under
     * forcelogin, and require_login() logs the visitor in as the guest instead when autologinguests is on and a site
     * guest is set (it sends them to the login page when the site guest is missing); without forcelogin they show the
     * page to the visitor, and with autologinguests they show it to the guest. A script this
     * class does not know is left to core. /course/view.php calls require_login($course), which logs a visitor in as
     * the guest whenever autologinguests is on (with a site guest), forcelogin or not, and sends them to the login page
     * otherwise; so does /course/section.php, through the same call.
     *
     * @param string $script The script, normalised by {@see script()}; '' for none.
     * @return bool True when core sends the visitor to the login page.
     */
    public static function login_answers(string $script): bool {
        global $CFG;

        if ($script === self::SCRIPT_VIEW || $script === self::SCRIPT_SECTION) {
            return empty($CFG->autologinguests) || empty($CFG->siteguest);
        }
        if ($script === self::SCRIPT_INFO || $script === self::SCRIPT_CATEGORY) {
            return !empty($CFG->forcelogin) && (empty($CFG->autologinguests) || empty($CFG->siteguest));
        }
        return true;
    }

    /**
     * Whether the theme must send this visitor to the login page itself, before core reads what the address names.
     *
     * Core sends such a visitor to the login page ({@see login_answers()}), but /course/view.php reads the course and
     * its `sectionid`, /course/info.php the course and /course/section.php the section, each with an error or a "not
     * found" page for a missing row, BEFORE its require_login(): left to core, a missing course or section answers
     * otherwise than an existing one, which answers the login page. /enrol/index.php redirects a visitor before its lookup, and
     * /course/index.php logs one in before it reads the category, so neither is one of these.
     *
     * @param string $script The script, normalised by {@see script()}.
     * @return bool True for a visitor core sends to the login page on a script that reads the address first.
     */
    public static function visitor_login_first(string $script): bool {
        if ($script !== self::SCRIPT_VIEW && $script !== self::SCRIPT_INFO && $script !== self::SCRIPT_SECTION) {
            return false;
        }
        return !isloggedin() && self::login_answers($script);
    }

    /**
     * What /course/view.php must answer, decided before core's own lookup tells a missing course from a withheld one.
     *
     * Core reads `name` (shortname), else `idnumber`, else `id`, each by truthiness, and looks the course up with
     * MUST_EXIST before require_login(): a missing course answers with a data error and an existing one, an unlisted
     * course included, with the login page or a redirect to the enrolment page, which tells them apart. Core also reads
     * `sectionid` with MUST_EXIST, against the course, before require_login(): so nothing about an existing course may
     * be left to core for a reader it would still send to the login page. The answer here is the same for both:
     * - null: leave the request to core (no course named, the site course, the predicate absent, or a course this
     *   reader may see);
     * - {@see ANSWER_GHOST}: the course is missing, ambiguous (core's MUST_EXIST fails on two rows) or withheld from
     *   this reader, who is logged in or whom require_login() logs in as the guest;
     * - {@see ANSWER_LOGIN}: a visitor core sends to the login page, whatever the address names: the caller runs
     *   require_login() before core reads anything, so no course and no section changes the page. Decided before the
     *   course is read.
     *
     * Otherwise the course is read once, two rows at most, and handed to the core checks.
     *
     * @param int $id The `id` parameter, PARAM_INT, 0 when absent.
     * @param string $name The `name` parameter, PARAM_TEXT, '' when absent.
     * @param string $idnumber The `idnumber` parameter, PARAM_RAW, '' when absent.
     * @param string|null $predicate The predicate class; tests pass a nonexistent one to pin the fail-open answer.
     * @return string|null One of the ANSWER_ constants, or null.
     */
    public static function view_answer(int $id, string $name, string $idnumber, ?string $predicate = null): ?string {
        global $DB;

        if (!empty($name)) {
            $params = ['shortname' => $name];
        } else if (!empty($idnumber)) {
            $params = ['idnumber' => $idnumber];
        } else if (!empty($id)) {
            $params = ['id' => $id];
        } else {
            // Core throws unspecifycourseid.
            return null;
        }
        if (self::visitor_login_first(self::SCRIPT_VIEW)) {
            // Core's require_login($course) sends this visitor to the login page for any course; it runs after core's
            // course and section lookups, which would answer before it.
            return self::ANSWER_LOGIN;
        }
        $predicate = $predicate ?? \local_unlistedcourses\access::class;
        if (!class_exists($predicate)) {
            // The plugin is a declared dependency, but never fail a page over it.
            return null;
        }
        $rows = $DB->get_records('course', $params, '', 'id, category, visible', 0, 2);
        $found = count($rows) === 1 ? reset($rows) : null;

        if ($found === null) {
            return self::ANSWER_GHOST;
        }
        return self::withholds((int) $found->id, $predicate, $found, self::SCRIPT_VIEW) ? self::ANSWER_GHOST : null;
    }

    /**
     * What /course/section.php must answer, decided before core's own lookup tells a missing section from a withheld one.
     *
     * Core reads the section by `id` before require_login($course): a missing one answers a "not found" page, and one of
     * an existing course the login page, a redirect to the enrolment page (with the course's id) or, in a format without
     * sections, a redirect to the course page (with it too). The answers are {@see view_answer()}'s:
     * - null: leave the request to core (no section named, a section of the site course, the predicate absent, or a
     *   course this reader may see);
     * - {@see ANSWER_GHOST}: the section is missing, or its course is withheld from this reader;
     * - {@see ANSWER_LOGIN}: a visitor core sends to the login page, decided before any row is read.
     *
     * @param int $sectionid The `id` parameter, PARAM_INT, 0 when absent.
     * @param string|null $predicate The predicate class; tests pass a nonexistent one to pin the fail-open answer.
     * @return string|null One of the ANSWER_ constants, or null.
     */
    public static function section_answer(int $sectionid, ?string $predicate = null): ?string {
        global $DB;

        if ($sectionid <= 0) {
            // Core's required_param() refuses it, the same for everybody.
            return null;
        }
        if (self::visitor_login_first(self::SCRIPT_SECTION)) {
            return self::ANSWER_LOGIN;
        }
        $predicate = $predicate ?? \local_unlistedcourses\access::class;
        if (!class_exists($predicate)) {
            // The plugin is a declared dependency, but never fail a page over it.
            return null;
        }
        $courseid = $DB->get_field('course_sections', 'course', ['id' => $sectionid]);
        if ($courseid === false) {
            return self::ANSWER_GHOST;
        }
        $found = $DB->get_record('course', ['id' => (int) $courseid], 'id, category, visible');
        if (!$found) {
            return self::ANSWER_GHOST;
        }
        return self::withholds((int) $found->id, $predicate, $found, self::SCRIPT_SECTION) ? self::ANSWER_GHOST : null;
    }

    /**
     * Whether this session's user must be sent to the generic "not available" page over a course.
     *
     * True when the course is unlisted and the current user is none of enrolled,
     * awaiting a decision on an application, staff of the course, or able to
     * enrol: local_unlistedcourses' access::is_course_discoverable(). Checked
     * before the landing page forward, so an unlisted course with a landing page
     * model does not show it to somebody who must not know the course exists.
     *
     * True as well when core withholds the course from the current user ({@see core_withholds()}):
     * otherwise core's "This course is currently unavailable" error would answer a course core hides
     * where a missing id and an unlisted course get the ghost page, and tell the three apart.
     *
     * The guest account is asked like any account: the predicate refuses it every unlisted course, and
     * core shows it whatever course page it opens, so it is no candidate for a login that would admit it.
     * Somebody who is not logged in is never ghosted here: this answers the landing page and its files,
     * which decide that visitor first by {@see publicaccess::is_public()}, and accesslib answers no
     * capability for them under forcelogin, so {@see core_withholds()} would ghost every public course.
     * A course address decides its visitor in {@see is_address_ghosted()}.
     *
     * Fails open when the predicate class is missing: nobody is ghosted. The
     * opposite of {@see publicaccess::is_public()} on purpose; that class says why.
     *
     * @param int $courseid The course id from the request.
     * @param string|null $predicate The predicate class; tests pass a nonexistent one to pin the fail-open answer.
     * @return bool True when the request must be ghosted.
     */
    public static function is_ghosted(int $courseid, ?string $predicate = null): bool {
        if (!isloggedin()) {
            return false;
        }
        return self::withholds($courseid, $predicate ?? \local_unlistedcourses\access::class);
    }

    /**
     * Whether the plugin or core withholds a course from the reader core would answer: {@see is_ghosted()} without its
     * visitor rule.
     *
     * @param int $courseid The course id.
     * @param string $predicate The predicate class.
     * @param \stdClass|null $row The course's id, category and visible fields when the caller has read them.
     * @param string $script The script the request is for, as {@see core_reader()} takes it.
     * @return bool True when the course is withheld.
     */
    private static function withholds(
        int $courseid,
        string $predicate,
        ?\stdClass $row = null,
        string $script = ''
    ): bool {
        if ($courseid <= 0 || $courseid == SITEID) {
            return false;
        }
        if (!class_exists($predicate)) {
            // The plugin is a declared dependency, but never fail a page over it.
            return false;
        }
        if (!$predicate::is_course_discoverable($courseid)) {
            return true;
        }
        return self::core_withholds($courseid, $row, $script);
    }

    /**
     * Whether core's enrolment page refuses the course to the current user.
     *
     * The two guards of enrol/index.php, which {@see request::handle()} repeats for a site without
     * local_unlistedcourses: a hidden course without the capability to see it hidden, and a course
     * whose category listing the user may not view while holding no active enrolment in it. A course
     * that does not exist is not withheld here: {@see is_address_ghosted()} answers for a missing id.
     *
     * Asked of the reader core will check: the session's user, except a visitor whom require_login() is about
     * to log in as the guest ({@see core_reader()}).
     *
     * @param int $courseid The course.
     * @param \stdClass|null $row The course's id, category and visible fields when the caller has read them.
     * @param string $script The script the request is for, as {@see core_reader()} takes it.
     * @return bool True when core would refuse it.
     */
    private static function core_withholds(int $courseid, ?\stdClass $row = null, string $script = ''): bool {
        global $DB;

        $course = $row ?? $DB->get_record('course', ['id' => $courseid], 'id, category, visible');
        if (!$course) {
            return false;
        }
        $reader = self::core_reader($script);
        $context = \core\context\course::instance($courseid);
        if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context, $reader)) {
            return true;
        }
        return !\core_course_category::can_view_course_info($course, $reader) && !is_enrolled($context, $reader, '', true);
    }

    /**
     * The user core's checks will run as: null for the session's own, the guest account for a visitor under forcelogin
     * and autologinguests.
     *
     * after_config runs before the page's require_login(), which logs such a visitor in as the guest before it asks a
     * capability; asked as the visitor, accesslib would refuse every capability under forcelogin and a listed course
     * would be ghosted. On /course/view.php the guest is read whenever autologinguests is on and a site guest is set,
     * forcelogin or not: require_login($course) logs the visitor in as the guest either way.
     *
     * @param string $script The script, normalised by {@see script()}; '' for none.
     * @return int|null The user id, or null for the session's user.
     */
    private static function core_reader(string $script = ''): ?int {
        global $CFG;

        if (isloggedin() || empty($CFG->autologinguests) || empty($CFG->siteguest)) {
            return null;
        }
        if ($script === self::SCRIPT_VIEW || $script === self::SCRIPT_SECTION || !empty($CFG->forcelogin)) {
            return (int) $CFG->siteguest;
        }
        return null;
    }

    /**
     * Whether a course address (/enrol/index.php, /course/info.php) must be sent to the "not available" page.
     *
     * {@see is_ghosted()}, plus a course that does not exist: whoever would be ghosted off an unlisted course
     * is ghosted off a missing id as well, so the ghost page cannot be told apart from core's "invalid course"
     * error and an id cannot be probed for an unlisted course behind it. A missing id is ghosted only where
     * a course could be ghosted at all ({@see may_ghost()}), so a visitor core sends to the login page and a site
     * without the plugin still get core's answer.
     *
     * @param int $courseid The course id from the request.
     * @param string|null $predicate The predicate class; tests pass a nonexistent one to pin the fail-open answer.
     * @param string $script The script the request is for, normalised by {@see script()}; '' (the landing page, which
     *     refuses its visitor itself) never ghosts a visitor.
     * @return bool True when the request must be ghosted.
     */
    public static function is_address_ghosted(int $courseid, ?string $predicate = null, string $script = ''): bool {
        global $DB;

        if ($courseid <= 0 || $courseid == SITEID) {
            return false;
        }
        $predicate = $predicate ?? \local_unlistedcourses\access::class;
        if (!self::may_ghost($predicate, $script)) {
            return false;
        }
        if (!$DB->record_exists('course', ['id' => $courseid])) {
            return true;
        }
        return self::withholds($courseid, $predicate, null, $script);
    }

    /**
     * Whether /course/info.php?name=<shortname> must be sent to the "not available" page.
     *
     * The shortname twin of {@see is_address_ghosted()}: an unknown shortname answers as a missing id does,
     * or shortnames could be probed where ids cannot.
     *
     * @param string $shortname The shortname from the request.
     * @param string|null $predicate The predicate class; tests pass a nonexistent one to pin the fail-open answer.
     * @param string $script The script, as {@see is_address_ghosted()} takes it.
     * @return bool True when the request must be ghosted.
     */
    public static function is_shortname_ghosted(string $shortname, ?string $predicate = null, string $script = ''): bool {
        global $DB;

        $courseid = (int) $DB->get_field('course', 'id', ['shortname' => $shortname]);
        if ($courseid) {
            return self::is_address_ghosted($courseid, $predicate, $script);
        }
        return self::may_ghost($predicate ?? \local_unlistedcourses\access::class, $script);
    }

    /**
     * Whether anybody in this session can be ghosted on this script: the predicate present, and either logged in
     * (the guest included) or a visitor core shows the page to ({@see login_answers()}).
     *
     * A visitor core sends to the login page is not ghosted: the login would admit somebody entitled, and the
     * decision is made again on the way back. Every other visitor would read the page itself, so is answered as
     * the guest is.
     *
     * @param string $predicate The predicate class.
     * @param string $script The script, normalised by {@see script()}.
     * @return bool
     */
    private static function may_ghost(string $predicate, string $script): bool {
        if (!class_exists($predicate)) {
            return false;
        }
        return isloggedin() || !self::login_answers($script);
    }

    /**
     * Whether this request must be sent to the generic "not available" page over its category.
     *
     * The shape of {@see is_ghosted()}, one level up: true when the category is unlisted and the
     * current user holds none of the relationships local_unlistedcourses' category_access
     * recognises with it (a cohort at the category's own context, a role at it or above it, or
     * the capability to see hidden categories there). The id 0 is the top-level pseudo-category
     * and is never ghosted: it holds no row of its own, and the predicate would fail closed on it.
     *
     * A category core hides from this reader (visible = 0, without moodle/category:viewhiddencategories) is ghosted too,
     * by core's own rule, so it answers exactly as a category that does not exist. The reader is the one core will
     * answer ({@see core_reader()}): a visitor require_login() is about to log in as the guest is asked as the guest,
     * since accesslib refuses user id 0 every capability under forcelogin and every category would be ghosted.
     *
     * Asked for /course/index.php, so a visitor is ghosted exactly where core shows them that page
     * ({@see may_ghost()}); the guest account is ghosted like any account.
     *
     * Fails open when the predicate class is missing: nobody is ghosted, mirroring
     * {@see is_ghosted()} rather than {@see publicaccess::is_public()}.
     *
     * @param int $categoryid The category id from the request.
     * @param string|null $predicate The predicate class; tests pass a nonexistent one to pin the fail-open answer.
     * @return bool True when the request must be ghosted.
     */
    public static function is_category_ghosted(int $categoryid, ?string $predicate = null): bool {
        if ($categoryid <= 0) {
            return false;
        }
        $predicate = $predicate ?? \local_unlistedcourses\category_access::class;
        if (!class_exists($predicate)) {
            // The plugin is a declared dependency, but never fail a page over it.
            return false;
        }
        if (!isloggedin() && self::login_answers(self::SCRIPT_CATEGORY)) {
            return false;
        }
        if (!$predicate::is_category_discoverable($categoryid)) {
            return true;
        }
        // Core's own visibility rule for this reader: a hidden category they may not see is ghosted like a missing one,
        // where core would otherwise answer it with "cannotviewcategory" and tell the two apart.
        return \core_course_category::get(
            $categoryid,
            IGNORE_MISSING,
            false,
            self::core_reader(self::SCRIPT_CATEGORY)
        ) === null;
    }

    /**
     * The URL of the generic "not available" page.
     *
     * @return \moodle_url The ghost page URL.
     */
    public static function ghost_url(): \moodle_url {
        return new \moodle_url('/theme/dimensions/unavailable.php');
    }

    /**
     * Where an anonymous hit on /course/index.php?categoryid=N goes, if anywhere.
     *
     * Null means "leave the request alone", and core's forcelogin wall answers: the id is no
     * category's, somebody is logged in (the guest account included, which gets the showcase like
     * any other session), or the site does not serve the category anonymously. Otherwise the public
     * page carrying the showcase parameters, so a shared address keeps its search and its page.
     *
     * The id 0 is the root of the course index and is a real answer here:
     * {@see categorypublicaccess::is_public()} decides whether the site serves it, so only a
     * negative id is refused below. {@see is_category_ghosted()} keeps `<= 0`, because the
     * pseudo-category is never ghosted.
     *
     * Never throws: the predicate behind {@see categorypublicaccess::is_public()} answers false
     * for an id that is not there, so this can run in after_config over a parameter a visitor typed.
     *
     * @param int $categoryid The category id from the request.
     * @param array $params The showcase parameters of the request to carry over.
     * @return \core\url|null The public page's address, or null to leave the request alone.
     */
    public static function category_page_target(int $categoryid, array $params = []): ?\core\url {
        if ($categoryid < 0) {
            return null;
        }
        if (isloggedin()) {
            return null;
        }
        if (!categorypublicaccess::is_public($categoryid)) {
            return null;
        }
        return links::category_page($categoryid, $params);
    }

    /**
     * The standard enrolment page of a course, kept there rather than forwarded to the landing page.
     *
     * Where guest access behind a key is entered: the key form is enrol_guest's widget on the
     * standard page, which the landing page does not draw, so both the landing page's guest button and a
     * card's "Enter with key" send the reader here with {@see BYPASS_PARAM} set to 0.
     *
     * @param int $courseid The course.
     * @return \moodle_url The address.
     */
    public static function standard_page(int $courseid): \moodle_url {
        return new \moodle_url('/enrol/index.php', ['id' => $courseid, self::BYPASS_PARAM => 0]);
    }

    /**
     * The page a standard-enrolment-page request should forward to, if any: the program page or the landing page.
     *
     * A course the current user has locked in a program ({@see programlock}), with no route that would take them
     * now ({@see access::get_next_action()} open), goes to the program page, whatever its landing page model: the
     * program releases it, and the enrolment page would only say it cannot. A course they may enter without
     * enrolling ({@see is_viewing()}) stays with core, as staff always have. The program page decides where they
     * land (their one program, or the list of them) and never reads the course, so a course they hold no program
     * entry for answers as it did. A route in, by any method, is not the program's to answer: the course's landing
     * page takes the request when it has a model, the standard page and its widgets otherwise.
     *
     * Null means "leave the request alone": the course did not opt into a
     * landing page model, the request carries an action the standard page must
     * process (enrol_self's action=enrol flow), the caller asked to stay
     * (BYPASS_PARAM=0), or the current user is actively enrolled - core sends
     * those to the course, which is the better destination; only the landing page's
     * own address keeps serving enrolled users.
     *
     * A visitor or the guest is forwarded only to a public course, asked before the course is looked
     * up, as {@see category_page_target()} does: the landing page refuses them every other course,
     * so a forward would only tell a model course from one without a model or from no course at all.
     * They keep the standard page's answer instead (the login page for a visitor).
     *
     * @param int $courseid The course id from the request.
     * @param string $action The action parameter of the request ('' when absent).
     * @param bool $bypass Whether the request asked to stay on the standard page.
     * @return \moodle_url|null The program page or landing page URL, or null to leave the request alone.
     */
    public static function enrol_page_target(int $courseid, string $action, bool $bypass): ?\moodle_url {
        global $DB, $USER;

        if ($bypass || $action !== '' || $courseid <= 0 || $courseid == SITEID) {
            return null;
        }
        if ((!isloggedin() || isguestuser()) && !publicaccess::is_public($courseid)) {
            return null;
        }

        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$course) {
            // Let the standard page raise its own invalid-course error.
            return null;
        }

        // The plugin answers a visitor and the guest with no program, without a statement.
        if (self::waits_in_program((int) $course->id)) {
            return programlock::url((int) $course->id);
        }

        // The model alone: this runs from after_config, before any page context exists, and values()
        // would format the textareas through the text filters.
        if (!landingfields::model((int) $course->id)) {
            return null;
        }

        $context = \core\context\course::instance($course->id);
        if (is_enrolled($context, $USER, '', true)) {
            return null;
        }

        return links::page((int) $course->id);
    }

    /**
     * Whether the current user waits for this course in a program, with nothing else to press on the enrolment page.
     *
     * Locked in a program ({@see programlock::is_locked()}, local_unlistedcourses' own answer), not able to enter the
     * course without enrolling ({@see is_viewing()}: staff keep core's page), and no route that would take them now
     * ({@see access::get_next_action()} is not open). The route is asked last, so a viewer with no program pays none.
     *
     * @param int $courseid The course, which exists.
     * @return bool
     */
    private static function waits_in_program(int $courseid): bool {
        if (!programlock::is_locked($courseid)) {
            return false;
        }
        if (is_viewing(\core\context\course::instance($courseid))) {
            return false;
        }
        return access::get_next_action($courseid)['type'] !== access::NEXT_OPEN;
    }
}
