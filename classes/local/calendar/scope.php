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
 * Theme Dimensions - The viewer's calendar sets, built as core builds them.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use core_calendar\local\event\entities\event_interface;
use local_unlistedcourses\category_access;

/**
 * The users, groups, courses and categories one viewer's calendar reads events from, narrowed by a category or a course.
 *
 * The sets are core's own: this class mirrors {@see \calendar_information::create()} and its
 * {@see \calendar_information::set_sources()} line for line, and must be re-read against them on every core
 * upgrade (scope_test compares the two set for set, for the site, a category and a course). Five differences,
 * all deliberate:
 *
 * - The filters are built with calendar_set_filters($courses, true). Core calls it without the flag, which
 *   reads calendar_show_event_type() and WRITES $SESSION->calendarshoweventtype on the first call of a
 *   session (core asks it once even with the flag, so {@see filters()} takes the key out again). That
 *   bitmask is core's session-only key filter; nothing in core writes anything but its default
 *   (calendar_set_event_type_display() has no caller), and for a logged-in account the flag gives exactly
 *   the default's sets. The theme's keys replace it ({@see keys}), and the range service keeps a read-only
 *   session.
 * - A category narrows the courses to its WHOLE subtree when $recursive is on (the default), through
 *   get_all_children_ids(). Core keeps the category and its direct children only (get_children(), the
 *   gap in core's site view), while its category events already use the
 *   whole subtree; $recursive off is core's reading, kept for the parity test.
 * - The site view's category cache (calendar_categories, MODE_SESSION) is neither read nor set: a set would write
 *   $SESSION under the read-only session the range service declares, and a read would return core's narrower
 *   answer (see the next item) for up to 15 minutes.
 * - The site view's categories also include every category where the viewer may create category events, in the
 *   sense of core's form ({@see \calendar_get_allowed_types()}: moodle/category:manage WITH doanything). Core's
 *   site view asks that capability without doanything, so a site administrator with no role in any category
 *   sees no category event, including those they created through core's form. An event the viewer may create
 *   is an event the viewer sees. A viewer who manages a category by role is in both sets,
 *   and one with no right in either.
 * - Under "log in as" inside a course ({@see loginas_course()}) the courses are that course alone. Core's calendar
 *   reads the person's whole course list there, while every capability the session holds stops at that course.
 *
 * The narrowing refuses with the one {@see refusal}: a course that is not one of the viewer's calendar
 * courses (whether it exists or not), a category that does not exist, that core does not let the viewer
 * see or that local_unlistedcourses withholds from them. A course wins over a category, as in core's create().
 *
 * The Guide's scope ({@see for_guide()}) is the viewer's own plus, for a holder of GUIDE_CAPABILITY, the courses
 * with course or activity events in the window that they are not in: {@see added}. Only the Guide reads it; every
 * other door of the calendar (the month, the week, the day, the blocks, the iCal feed, Trails) asks for_viewer().
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scope {
    /**
     * @var string The course columns read with the viewer's calendar courses: what core reads, the columns modinfo
     *   keeps in its cache (so a record primes get_fast_modinfo() without a statement) and the event courses' dates.
     */
    public const COURSE_FIELDS = 'id, category, groupmode, groupmodeforce, shortname, fullname, format, enablecompletion, '
        . 'cacherev, visible, startdate, enddate';

    /** @var string The capability that adds, in the Guide alone, the courses of its contexts the viewer is not in. */
    public const GUIDE_CAPABILITY = 'theme/dimensions:viewguide';

    /** @var int The added courses the Guide shows at first. */
    public const GUIDE_CAP = 100;

    /** @var int The added courses "Load all" shows: past it, only the filters narrow the day. */
    public const GUIDE_ALL = 1000;

    /** @var int The candidate courses read for one window, at most: the count is within them. */
    public const GUIDE_CANDIDATES = 5000;

    /** @var int The own courses left out of the candidates in SQL; above it they are left out in PHP. */
    private const OWN_INLINE = 1000;

    /** @var string[] The event types no added course contributes: they are a person's, a group's or not a course's. */
    private const GUIDE_EXCLUDED_TYPES = ['user', 'group', 'category', 'site'];

    /** @var int The viewer. */
    public readonly int $viewerid;

    /** @var \stdClass[] The viewer's calendar courses after the narrowing, keyed by id: the rows of COURSE_FIELDS. */
    public readonly array $courses;

    /** @var array|null The users argument of api::get_events(), mapped as calendar_get_view() maps it. */
    public readonly ?array $users;

    /** @var array|null The groups argument: null means every group (calendar_adminseesall). */
    public readonly ?array $groups;

    /** @var array|null The courses argument, SITEID last as calendar_set_filters() puts it. */
    public readonly ?array $courseids;

    /** @var array|null The categories argument. */
    public readonly ?array $categories;

    /** @var int[]|null The categories an event course must sit in for the narrowing, null without a category. */
    public readonly ?array $tree;

    /** @var int The course narrowed to, 0 for none. */
    public readonly int $courseid;

    /**
     * @var \stdClass[] The Guide's added courses, keyed by id: rows of COURSE_FIELDS whose contexts are preloaded. Empty
     *   outside the Guide and for anybody who is not a holder.
     */
    public readonly array $added;

    /** @var int How many courses were eligible to be added, of which {@see $added} holds the first. */
    public readonly int $addedtotal;

    /** @var bool Whether {@see $added} was cut short of {@see $addedtotal}. */
    public readonly bool $addedcut;

    /**
     * @var bool Whether {@see guide_course()} may reach past the viewer's own courses: a holder's scope of the Guide's live
     *   status ({@see for_live()}).
     */
    public readonly bool $widens;

    /**
     * Hold the sets; use {@see for_viewer()} or {@see for_guide()}.
     *
     * @param int $viewerid The viewer.
     * @param array $courses The calendar courses.
     * @param array $sets [users, groups, courses, categories] as calendar_get_view() maps them.
     * @param array|null $tree The narrowing's categories, or null.
     * @param int $courseid The course narrowed to, or 0.
     * @param array $added The Guide's added courses, keyed by id.
     * @param int $addedtotal How many were eligible.
     * @param bool $addedcut Whether the added courses were cut.
     * @param bool $widens Whether guide_course() may reach past the own courses.
     */
    private function __construct(
        int $viewerid,
        array $courses,
        array $sets,
        ?array $tree,
        int $courseid,
        array $added = [],
        int $addedtotal = 0,
        bool $addedcut = false,
        bool $widens = false
    ) {
        $this->viewerid = $viewerid;
        $this->courses = $courses;
        [$this->users, $this->groups, $this->courseids, $this->categories] = $sets;
        $this->tree = $tree;
        $this->courseid = $courseid;
        $this->added = $added;
        $this->addedtotal = $addedtotal;
        $this->addedcut = $addedcut;
        $this->widens = $widens;
    }

    /**
     * Whether the current viewer may narrow the calendar to a category: the one rule of {@see for_viewer()}.
     *
     * The category exists, core lets the viewer see it and local_unlistedcourses does not withhold it. Shared with
     * the redirect that sends a course calendar's address with its category ({@see coreview::course_category()}),
     * so an address never names a category the page would refuse.
     *
     * @param \core_course_category|null $category The category, null when it does not exist.
     * @return bool
     */
    public static function accepts_category(?\core_course_category $category): bool {
        return $category !== null
            && $category->is_uservisible()
            && (bool) category_access::filter_categories([(int) $category->id => $category]);
    }

    /**
     * The current user's calendar sets, narrowed by a course, else by a category.
     *
     * @param int $categoryid The category to narrow to, 0 for none.
     * @param bool $recursive Whether the category's whole subtree counts (true) or its direct children only (core).
     * @param int $courseid The course to narrow to, 0 for none; it must be one of the viewer's calendar courses.
     * @return self
     * @throws refusal On a course or category the viewer may not narrow to.
     */
    public static function for_viewer(int $categoryid = 0, bool $recursive = true, int $courseid = 0): self {
        global $CFG, $USER;

        require_once($CFG->dirroot . '/calendar/lib.php');
        $courses = calendar_get_default_courses(null, self::COURSE_FIELDS);
        $confined = self::loginas_course();
        if ($confined !== 0) {
            $courses = isset($courses[$confined]) ? [$confined => $courses[$confined]] : [];
        }
        $tree = null;
        if ($courseid !== 0) {
            // One refusal for a course that does not exist, one that is hidden and one the viewer is not in.
            if (!isset($courses[$courseid])) {
                throw new refusal();
            }
            $courses = [$courseid => $courses[$courseid]];
            // Core throws for a category row that is gone; the viewer's own course still gets the one refusal.
            $category = \core_course_category::get((int) $courses[$courseid]->category, IGNORE_MISSING, true);
            if (!$category) {
                throw new refusal();
            }
            // Core's course branch of set_sources(): the course's category and its parents, never its children.
            $categories = $category->get_parents();
            $categories[] = $category->id;
        } else if ($categoryid !== 0) {
            $category = \core_course_category::get($categoryid, IGNORE_MISSING);
            // A category local_unlistedcourses withholds is refused like a nonexistent one: no existence oracle.
            if (!self::accepts_category($category)) {
                throw new refusal();
            }
            $tree = [(int) $category->id];
            if ($recursive) {
                $tree = array_merge($tree, array_map('intval', $category->get_all_children_ids()));
            } else {
                // Core's create(): the category and its direct children, as get_children() lists them.
                $tree = array_merge($tree, array_map('intval', array_keys($category->get_children())));
            }
            $courses = array_filter($courses, static fn($course): bool => in_array((int) $course->category, $tree, true));
            // Core's category branch of set_sources(): parents, the category, its whole subtree.
            $categories = $category->get_parents();
            $categories[] = $category->id;
            $categories = array_merge($categories, $category->get_all_children_ids());
        } else {
            $categories = self::site_categories($courses);
        }

        [$courseids, $groups, $users] = self::filters($courses);
        $sets = array_map(static function ($param) {
            // The normalisation calendar_get_view() applies before api::get_events(), verbatim.
            if ($param === true) {
                return null;
            }
            if ($param === false) {
                return [];
            }
            if (!is_array($param)) {
                return [$param];
            }
            return $param;
        }, [$users, $groups, $courseids, $categories]);

        return new self((int) $USER->id, $courses, $sets, $tree, $courseid);
    }

    /**
     * The course a "log in as" session is confined to: the course whose context it was started in, 0 for a session that
     * is not one, or that was started at the site level.
     *
     * Every capability of such a session stops at that course, so every course list the calendar builds stops there too.
     *
     * @return int The course id, or 0.
     */
    public static function loginas_course(): int {
        global $USER;

        $context = $USER->loginascontext ?? null;
        if (!\core\session\manager::is_loggedinas() || !($context instanceof \core\context)) {
            return 0;
        }
        return (int) $context->contextlevel === CONTEXT_COURSE ? (int) $context->instanceid : 0;
    }

    /**
     * Whether the current viewer holds the Guide's capability anywhere: a logged-in real account with it in a category
     * or a course context (or the site administrator).
     *
     * The guest and a visitor never hold it, whatever a role grants them, nor a "log in as" session inside a course
     * ({@see loginas_course()}): the role assignments read here know nothing of the session's reach. One statement,
     * limited to one course.
     *
     * @return bool
     */
    public static function guide_holder(): bool {
        if (!isloggedin() || isguestuser() || !get_capability_info(self::GUIDE_CAPABILITY)) {
            return false;
        }
        if (self::loginas_course() !== 0) {
            return false;
        }
        [$categories, $courses] = get_user_capability_contexts(self::GUIDE_CAPABILITY, true, null, true, '', '', '', '', 1);
        return !empty($categories) || !empty($courses);
    }

    /**
     * The Guide's scope over a window: the viewer's own ({@see for_viewer()}, unchanged) plus, for a holder, the courses
     * with course or activity events in the window they may be shown.
     *
     * A course is added when its own context grants GUIDE_CAPABILITY (an override at the course wins), when the viewer
     * may enter it as staff without an enrolment (moodle/course:view), when it is visible or the viewer holds
     * moodle/course:viewhiddencourses there, and when {@see accepts_category()} accepts its category; each is read
     * live, per course, in that order. The candidates are one statement: the courses holding an event in the window
     * that is visible, of no group and no override, not a person's, a group's, a category's or the site's, of a key
     * that is on and of an event type that is on ({@see kinds::sql()}), outside the viewer's own courses and inside the
     * narrowing's category, in category then course order, at most GUIDE_CANDIDATES. The events themselves are read by
     * a second call ({@see source\core_events}) and each one is judged by {@see admits_added()}.
     *
     * A course narrowing that is not one of the viewer's own courses reaches an added course alone (own sets emptied);
     * anything else keeps the one refusal.
     *
     * @param window $window The days the Guide shows.
     * @param int $categoryid The category to narrow to, 0 for none.
     * @param bool $recursive Whether the category's whole subtree counts.
     * @param int $courseid The course to narrow to, 0 for none.
     * @param int $cap How many added courses to keep: GUIDE_CAP, or GUIDE_ALL once "Load all" was pressed.
     * @param string[] $on The keys that are on: only COURSE and ACTIVITY add courses.
     * @param string[] $kinds The event types that are on, validated ({@see kinds::parse()}).
     * @return self
     * @throws refusal On a course or category the viewer may not narrow to.
     */
    public static function for_guide(
        window $window,
        int $categoryid = 0,
        bool $recursive = true,
        int $courseid = 0,
        int $cap = self::GUIDE_CAP,
        array $on = keys::ALL,
        array $kinds = kinds::ALL
    ): self {
        global $USER;

        if (!self::guide_holder()) {
            return self::for_viewer($categoryid, $recursive, $courseid);
        }
        try {
            $own = self::for_viewer($categoryid, $recursive, $courseid);
        } catch (refusal $refusal) {
            if ($courseid === 0 || !($row = self::added_course($courseid))) {
                throw $refusal;
            }
            return new self((int) $USER->id, [], [[], [], [], []], null, $courseid, [$courseid => $row], 1, false);
        }
        if ($courseid !== 0) {
            return $own;
        }

        $memo = [];
        $added = [];
        $total = 0;
        foreach (self::candidates($window, $own, $on, $kinds) as $id => $row) {
            if (!self::eligible($row, $memo)) {
                continue;
            }
            $total++;
            if (count($added) < $cap) {
                $added[$id] = $row;
            }
        }
        return new self(
            $own->viewerid,
            $own->courses,
            [$own->users, $own->groups, $own->courseids, $own->categories],
            $own->tree,
            $own->courseid,
            $added,
            $total,
            $total > count($added)
        );
    }

    /**
     * Whether an event of the second call is one the Guide shows for an added course: of an added course, a course or
     * an activity event, of no group and not a person's.
     *
     * The second call asks for no user, no group and no category ({@see source\core_events::added_raw()}), so a user
     * override (stored with no course) and a group's rows never come back from it; this predicate holds the same
     * rule on what the entity can tell, whatever the call returned.
     *
     * @param event_interface $event The event.
     * @return bool
     */
    public function admits_added(event_interface $event): bool {
        $course = $event->get_course();
        if (!$course || !isset($this->added[(int) $course->get('id')])) {
            return false;
        }
        $key = keys::classify($event);
        if ($key !== keys::COURSE && $key !== keys::ACTIVITY) {
            return false;
        }
        return !$event->get_group() && (string) $event->get_type() !== 'user';
    }

    /**
     * The ids of the Guide's added courses.
     *
     * @return int[]
     */
    public function added_ids(): array {
        return array_map('intval', array_keys($this->added));
    }

    /**
     * The scope the Guide's live status is judged in ({@see \theme_dimensions\external\get_guide_live}): the viewer's own
     * ({@see for_viewer()}, unchanged) for anybody but a holder; for a holder the same, marked so that
     * {@see guide_course()} also admits a course {@see eligible()} admits, the rule {@see for_guide()} adds courses by.
     *
     * No candidate is read: the live service asks about a few course modules, and each one's course is judged alone.
     *
     * @param int $categoryid The category to narrow to, 0 for none.
     * @param bool $recursive Whether the category's whole subtree counts.
     * @param int $courseid The course to narrow to, 0 for none.
     * @return self
     * @throws refusal On a course or category the viewer may not narrow to, as {@see for_guide()}.
     */
    public static function for_live(int $categoryid = 0, bool $recursive = true, int $courseid = 0): self {
        global $USER;

        if (!self::guide_holder()) {
            return self::for_viewer($categoryid, $recursive, $courseid);
        }
        try {
            $own = self::for_viewer($categoryid, $recursive, $courseid);
        } catch (refusal $refusal) {
            if ($courseid === 0 || !($row = self::added_course($courseid))) {
                throw $refusal;
            }
            return new self((int) $USER->id, [], [[], [], [], []], null, $courseid, [$courseid => $row], 1, false, true);
        }
        return new self(
            $own->viewerid,
            $own->courses,
            [$own->users, $own->groups, $own->courseids, $own->categories],
            $own->tree,
            $own->courseid,
            [],
            0,
            false,
            true
        );
    }

    /**
     * A course of this scope as the Guide reads it, the one predicate the live and the room services judge a course
     * module's course by: one of the viewer's calendar courses (after the narrowing) that {@see own_shown()} keeps, one the
     * Guide added, or, in a holder's scope ({@see $widens}), a course inside the narrowing that {@see eligible()} admits,
     * read live. Never the site course, for anybody: it hosts no Guide room, though core's calendar list holds it for a
     * reader under calendar_adminseesall.
     *
     * @param int $courseid The course.
     * @param array $memo The category answers of this request, by id.
     * @return \stdClass|null Its row of COURSE_FIELDS (context preloaded for an eligible one), or null when it is not here.
     */
    public function guide_course(int $courseid, array &$memo): ?\stdClass {
        if ($courseid === (int) SITEID) {
            return null;
        }
        if (isset($this->courses[$courseid])) {
            return $this->own_shown($this->courses[$courseid], $memo) ? $this->courses[$courseid] : null;
        }
        if (isset($this->added[$courseid])) {
            return $this->added[$courseid];
        }
        if (!$this->widens || ($this->courseid !== 0 && $this->courseid !== $courseid)) {
            return null;
        }
        $row = self::course_row($courseid);
        if (!$row || ($this->tree !== null && !in_array((int) $row->category, $this->tree, true))) {
            return null;
        }
        return self::eligible($row, $memo) ? $row : null;
    }

    /**
     * Whether one of the viewer's calendar courses is one the Guide answers about: an active way in, as
     * {@see \theme_dimensions\local\coursestaff::enters()} reads it (the course visible or
     * moodle/course:viewhiddencourses, then an active enrolment or {@see is_viewing()}), and {@see eligible()}'s category,
     * waived for a course the viewer is actively enrolled in (local_unlistedcourses withholds the category, never the
     * participant's own course). {@see eligible()}'s capability is not asked: the course is the viewer's own.
     *
     * Core's calendar courses are not what the viewer may enter: under calendar_adminseesall they are every course core
     * lists to a holder of moodle/calendar:manageentries, and an enrolment in a hidden course stays in the list. The
     * month view keeps core's sets ({@see for_viewer()}); what the Guide tells of a room and of a live session does not.
     *
     * @param \stdClass $row The course row.
     * @param array $memo The category answers of this request, by id.
     * @return bool
     */
    private function own_shown(\stdClass $row, array &$memo): bool {
        // No site course reaches here: it never hosts a Guide room ({@see guide_course()}).
        $context = \core\context\course::instance((int) $row->id);
        if (!$row->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
            return false;
        }
        $enrolled = is_enrolled($context, $this->viewerid, '', true);
        if (!$enrolled && !is_viewing($context, $this->viewerid)) {
            return false;
        }
        if ($enrolled) {
            return true;
        }
        $categoryid = (int) $row->category;
        if (!isset($memo[$categoryid])) {
            $memo[$categoryid] = self::accepts_category(\core_course_category::get($categoryid, IGNORE_MISSING));
        }
        return $memo[$categoryid];
    }

    /**
     * The course a Guide narrowing names when it is not one of the viewer's own, if it may be added.
     *
     * @param int $courseid The course.
     * @return \stdClass|null Its row of COURSE_FIELDS, or null when it does not exist, is the site or is not eligible.
     */
    private static function added_course(int $courseid): ?\stdClass {
        if ($courseid === (int) SITEID) {
            return null;
        }
        $row = self::course_row($courseid);
        if (!$row) {
            return null;
        }
        $memo = [];
        return self::eligible($row, $memo) ? $row : null;
    }

    /**
     * One course's row of COURSE_FIELDS, its context preloaded.
     *
     * @param int $courseid The course.
     * @return \stdClass|null Null when it does not exist.
     */
    private static function course_row(int $courseid): ?\stdClass {
        global $DB;

        [$fields, $ctxselect, $ctxjoin, $params] = self::course_columns();
        $params['courseid'] = $courseid;
        $row = $DB->get_record_sql("SELECT {$fields}, {$ctxselect} FROM {course} c {$ctxjoin} WHERE c.id = :courseid", $params);
        if (!$row) {
            return null;
        }
        \context_helper::preload_from_record($row);
        return $row;
    }

    /**
     * The candidate courses of the window, in category then course order, their contexts preloaded.
     *
     * @param window $window The days.
     * @param self $own The viewer's own scope.
     * @param string[] $on The keys that are on.
     * @param string[] $types The event types that are on.
     * @return \stdClass[] Rows of COURSE_FIELDS keyed by id.
     */
    private static function candidates(window $window, self $own, array $on, array $types): array {
        global $DB;

        $activity = "(e.modulename <> '' AND e.modulename <> '0' AND e.instance <> 0)";
        $clauses = [];
        if (in_array(keys::ACTIVITY, $on, true)) {
            $clauses[] = $activity;
        }
        if (in_array(keys::COURSE, $on, true)) {
            $clauses[] = "(e.eventtype = :coursetype AND NOT {$activity} AND (e.component IS NULL OR e.component = ''))";
        }
        if (!$clauses) {
            return [];
        }
        $kindsql = implode(' OR ', $clauses);
        $typed = kinds::sql($types, 'e.modulename');

        [$typesql, $params] = $DB->get_in_or_equal(self::GUIDE_EXCLUDED_TYPES, SQL_PARAMS_NAMED, 'gtype', false);
        [$fields, $ctxselect, $ctxjoin, $ctxparams] = self::course_columns();
        $params += $ctxparams;
        $params += [
            'tstart' => $window->tstart,
            'tstart2' => $window->tstart,
            'tend' => $window->tend,
            'siteid' => SITEID,
        ];
        if (in_array(keys::COURSE, $on, true)) {
            $params['coursetype'] = 'course';
        }
        $where = [];
        $owned = $own->course_ids();
        $inline = count($owned) <= self::OWN_INLINE;
        if ($owned && $inline) {
            [$ownsql, $ownparams] = $DB->get_in_or_equal($owned, SQL_PARAMS_NAMED, 'gown', false);
            $where[] = "c.id {$ownsql}";
            $params += $ownparams;
        }
        if ($own->tree !== null) {
            [$treesql, $treeparams] = $DB->get_in_or_equal($own->tree, SQL_PARAMS_NAMED, 'gtree');
            $where[] = "c.category {$treesql}";
            $params += $treeparams;
        }
        $wheresql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $typedsql = '';
        if ($typed !== null) {
            $typedsql = "AND {$typed[0]}";
            $params += $typed[1];
        }

        // The window as core's vault reads it with a duration: begun inside, or still running at its start. A room's
        // session says no duration on its row, so those still open at the start are named by id.
        $runningsql = 'e.timestart >= :tstart OR e.timestart + e.timeduration > :tstart2';
        $carried = array_keys(rooms::carried($window->tstart));
        if ($carried) {
            [$carriedsql, $carriedparams] = $DB->get_in_or_equal($carried, SQL_PARAMS_NAMED, 'gcarried');
            $runningsql .= " OR e.id {$carriedsql}";
            $params += $carriedparams;
        }
        $sql = "SELECT {$fields}, {$ctxselect}
                  FROM {course} c
                  JOIN (SELECT e.courseid
                          FROM {event} e
                         WHERE ({$runningsql})
                               AND e.timestart <= :tend
                               AND e.visible = 1
                               AND e.groupid = 0
                               AND e.priority IS NULL
                               AND e.eventtype {$typesql}
                               AND e.courseid <> :siteid
                               AND ({$kindsql})
                               {$typedsql}
                      GROUP BY e.courseid) ev ON ev.courseid = c.id
                  JOIN {course_categories} cc ON cc.id = c.category
                  {$ctxjoin}
                  {$wheresql}
              ORDER BY cc.sortorder, c.sortorder, c.id";
        $rows = $DB->get_records_sql($sql, $params, 0, self::GUIDE_CANDIDATES);
        if (!$inline) {
            $rows = array_diff_key($rows, array_flip($owned));
        }
        foreach ($rows as $row) {
            \context_helper::preload_from_record($row);
        }
        return $rows;
    }

    /**
     * The course columns of COURSE_FIELDS with the context's preload columns and join.
     *
     * @return array [fields, context columns, context join, params]
     */
    private static function course_columns(): array {
        $fields = implode(
            ', ',
            array_map(static fn(string $field): string => 'c.' . trim($field), explode(',', self::COURSE_FIELDS))
        );
        $ctxselect = \context_helper::get_preload_record_columns_sql('ctx');
        $ctxjoin = 'JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :ctxlevel';
        return [$fields, $ctxselect, $ctxjoin, ['ctxlevel' => CONTEXT_COURSE]];
    }

    /**
     * Whether a candidate may be added for the current viewer: the capability in its own context, then a way in as staff
     * ({@see is_viewing()}), then its visibility,
     * then its category, each read live; the category's answer is kept for the call.
     *
     * @param \stdClass $row The course row (its context preloaded).
     * @param array $memo The category answers of this call, by id.
     * @return bool
     */
    private static function eligible(\stdClass $row, array &$memo): bool {
        $context = \core\context\course::instance((int) $row->id);
        if (!has_capability(self::GUIDE_CAPABILITY, $context)) {
            return false;
        }
        // The capability names a role, not a way in: core's "enter as staff without an enrolment" is moodle/course:view,
        // and local_unlistedcourses counts a viewer as staff by the same answer.
        if (!is_viewing($context)) {
            return false;
        }
        if (!$row->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
            return false;
        }
        $categoryid = (int) $row->category;
        if (!isset($memo[$categoryid])) {
            $memo[$categoryid] = self::accepts_category(\core_course_category::get($categoryid, IGNORE_MISSING));
        }
        return $memo[$categoryid];
    }

    /**
     * calendar_set_filters() with its $ignorefilters flag, leaving $SESSION as it found it.
     *
     * Even with the flag, core asks calendar_show_event_type() for the group key before it reads the flag, and
     * that call writes the default bitmask into $SESSION->calendarshoweventtype when the session has none (or
     * holds null). The value read is the default, and the flag wins over it anyway, so the key is put back as
     * it was, or removed when this call added it: the range keeps a read-only session.
     *
     * @param \stdClass[] $courses The viewer's calendar courses.
     * @return array [courses, groups, users] as calendar_set_filters() returns them.
     */
    private static function filters(array $courses): array {
        global $SESSION;

        // A key that was there holding null is put back as null, so this asks property_exists() and not isset().
        $had = property_exists($SESSION, 'calendarshoweventtype');
        $before = $had ? $SESSION->calendarshoweventtype : null;
        $filters = calendar_set_filters($courses, true);
        if ($had) {
            $SESSION->calendarshoweventtype = $before;
        } else {
            unset($SESSION->calendarshoweventtype);
        }
        return $filters;
    }

    /**
     * The categories of the site view: those holding one of the viewer's courses, those they may manage, and their parents.
     *
     * The site branch of {@see \calendar_information::set_sources()} with one difference: "may manage" is core's
     * create check ({@see \calendar_get_allowed_types()}, moodle/category:manage with doanything), so a category
     * event the viewer may create is one they see. Core's session cache (calendar_categories) is not read, because
     * it holds core's narrower answer, nor written, because the cache is MODE_SESSION and a set would write $SESSION
     * under the read-only session the range service declares.
     *
     * @param \stdClass[] $courses The viewer's calendar courses.
     * @return int[]
     */
    private static function site_categories(array $courses): array {
        $coursecategories = array_flip(array_map(static fn($course) => $course->category, $courses));
        $found = [];
        foreach (\core_course_category::get_all() as $category) {
            if (
                isset($coursecategories[$category->id])
                || has_capability('moodle/category:manage', $category->get_context())
            ) {
                $found[$category->id] = true;
                foreach ($category->get_parents() as $parentid) {
                    $found[$parentid] = true;
                }
            }
        }
        return array_keys($found);
    }

    /**
     * The viewer's calendar course ids, the site course left out.
     *
     * @return int[]
     */
    public function course_ids(): array {
        return array_values(array_diff(array_map('intval', array_keys($this->courses)), [(int) SITEID]));
    }
}
