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
 * Theme Dimensions - Which steps of a trail the current reader sees, and how.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\trail;

use core\context_helper;
use local_unlistedcourses\category_discoverability;
use local_unlistedcourses\discoverability;
use theme_dimensions\local\category\population;
use theme_dimensions\local\category\scope;
use theme_dimensions\local\landing\publicaccess;

/**
 * What the current reader may be shown of a trail's steps.
 *
 * {@see trail::many()} reads the same structure for everybody; this decides, step by step, what this
 * reader may be shown. In order:
 *
 * 1. The activity's restriction for this reader: one that hides it entirely (no text to show,
 *    {@see \cm_info::$availableinfo} empty while {@see \cm_info::$available} is false) takes the step away, one
 *    whose text is shown keeps it (an enrolled reader's {@see progress} marks it locked). Availability, not
 *    core's course-page visibility: the reader of a landing page is mostly not enrolled in the trail course, and
 *    core hides every activity of a course from a reader who lacks the module's view capability there. Where
 *    core does give this reader the activity ({@see \cm_info::$uservisible}, staff under any restriction), the
 *    step stays.
 * 2. An account sees in full exactly the courses the showcase would list to it, by the showcase's own gate
 *    ({@see population::admitted()} over the root scope: core's course and category visibility, then
 *    local_unlistedcourses' terms), as the calendar's open events do. An unlisted course is therefore drawn
 *    to an account enrolled in it or with a way to enrol, and to nobody else. Anything the gate refuses is
 *    not drawn: an account is never shown a ghost, which would tell of a course it is not meant to know.
 * 3. A visitor (nobody logged in, or the guest account) sees a public course in full
 *    ({@see publicaccess::are_public()}), and as a ghost, a card that names nothing, a course the catalogue
 *    lists without serving it to the public: visible, in a category the visitor can see, and kept unlisted
 *    neither by its own state nor by a category on its path. Anything else is not drawn.
 *
 * The statements are bounded by the trail, never by the site: one for the referenced courses' rows, then the
 * showcase gate (an account) or the public batch and the plugin's memoised unlisted categories (a visitor).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class display {
    /** @var string A step drawn in full: its name, its course's cover, category, hours and dates, and a link. */
    public const FULL = 'full';

    /** @var string A step drawn as a ghost: its place in the trail and nothing read from its course. */
    public const GHOST = 'ghost';

    /**
     * The steps this reader sees, each with how, in the trail's order; the steps they do not see are absent.
     *
     * @param trail $trail The trail.
     * @return array List of ['step' => step, 'kind' => FULL|GHOST, 'row' => \stdClass|null], where row is the
     *   referenced course's row (id, category, sortorder, visible, fullname, startdate, enddate, liststate and the
     *   context preload columns) for a full step, the shape {@see \theme_dimensions\local\category\cards::images()}
     *   reads; null for a ghost.
     */
    public static function steps(trail $trail): array {
        // Each activity's availability and visibility read its context: the course's contexts in one statement.
        context_helper::preload_course($trail->courseid);
        return self::many([$trail->courseid => $trail])[$trail->courseid];
    }

    /**
     * The steps this reader sees of several trails, with the same statements as one: the calendar's Trails view.
     *
     * The decision is {@see steps()}'s, step by step; the referenced courses of every trail are read and judged in one
     * batch. trails_test measures that the steps' availability adds no statement per trail.
     *
     * Core keeps the modinfo of ten courses at a time ({@see \core_course\modinfo::MAX_CACHE_SIZE}): asked by id past it,
     * get_fast_modinfo() reads the course record again, one statement a trail. The caller's course records, which carry
     * the cacherev modinfo needs, keep that from happening.
     *
     * @param trail[] $trails The trails, keyed by trail course id.
     * @param \stdClass[] $courses The trail courses' records (the calendar scope's COURSE_FIELDS), keyed by id, where the
     *     caller has them.
     * @param scope|null $root The current user's {@see population::gate_scope()} where the caller has built it, null to
     *     build it here when a step needs it.
     * @return array[] Map of trail course id => the list {@see steps()} answers, for every trail given.
     */
    public static function many(array $trails, array $courses = [], ?scope $root = null): array {
        $shown = [];
        $refids = [];
        foreach ($trails as $courseid => $trail) {
            $modinfo = get_fast_modinfo($courses[$courseid] ?? $trail->courseid);
            $shown[$courseid] = [];
            foreach ($trail->steps as $step) {
                $cm = $modinfo->get_cm($step->cmid);
                if ($cm->uservisible || $cm->available || !empty($cm->availableinfo)) {
                    $shown[$courseid][] = $step;
                    $refids[] = $step->refcourseid;
                }
            }
        }
        $answer = array_fill_keys(array_keys($trails), []);
        if (!$refids) {
            return $answer;
        }

        $rows = self::rows($refids);
        $ghosts = [];
        if (self::visitor()) {
            $full = array_flip(publicaccess::are_public(array_keys($rows)));
            $ghosts = self::catalogued(array_diff_key($rows, $full));
        } else {
            $admitted = population::admitted($root ?? population::gate_scope(), $rows);
            $full = array_flip(array_map('intval', array_keys($admitted)));
        }

        foreach ($shown as $courseid => $steps) {
            foreach ($steps as $step) {
                $refid = $step->refcourseid;
                if (isset($full[$refid])) {
                    $answer[$courseid][] = ['step' => $step, 'kind' => self::FULL, 'row' => $rows[$refid]];
                } else if (isset($ghosts[$refid])) {
                    $answer[$courseid][] = ['step' => $step, 'kind' => self::GHOST, 'row' => null];
                }
            }
        }
        return $answer;
    }

    /**
     * Whether the current reader is a visitor: nobody logged in, or the guest account.
     *
     * The one answer for the trail's page: it decides the steps here, and the cover route the page asks for
     * ({@see \theme_dimensions\output\landing_page}), which must be the theme's own for a visitor.
     *
     * @return bool
     */
    public static function visitor(): bool {
        return !isloggedin() || isguestuser();
    }

    /**
     * The courses' rows, in the shape the showcase's gate and its images read, one statement.
     *
     * Also the related contents' reader ({@see \theme_dimensions\local\related\finder}), which gates its candidates
     * with the same rows.
     *
     * @param int[] $courseids The course ids.
     * @return \stdClass[] Map of course id => row.
     */
    public static function rows(array $courseids): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal(array_values(array_unique($courseids)), SQL_PARAMS_NAMED, 'ref');
        $state = discoverability::state_sql('c');
        $ctxselect = context_helper::get_preload_record_columns_sql('ctx');
        $rows = $DB->get_records_sql(
            "SELECT c.id, c.category, c.sortorder, c.visible, c.fullname, c.startdate, c.enddate,
                    {$state['column']} AS liststate, {$ctxselect}
               FROM {course} c
               JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :contextcourse
                    {$state['join']}
              WHERE c.id {$insql}",
            $params + ['contextcourse' => CONTEXT_COURSE]
        );
        $keyed = [];
        foreach ($rows as $row) {
            $keyed[(int) $row->id] = $row;
        }
        return $keyed;
    }

    /**
     * The rows a visitor sees as ghosts: courses the catalogue lists, which is to say visible, every category on
     * their path visible, and kept unlisted neither by their own state nor by a category on their path.
     *
     * Read from the records' own flags, not from what the current reader may open: whether the catalogue lists a
     * course is the question, and core_course_category::get() also asks the reader's capability to view the list.
     * get_many() reads the categories whatever their visibility, from core's cache.
     *
     * @param \stdClass[] $rows The rows of the courses that are not public, keyed by course id.
     * @return \stdClass[] The rows kept, same keys.
     */
    private static function catalogued(array $rows): array {
        if (!$rows) {
            return [];
        }
        $unlisted = array_flip(category_discoverability::unlisted_ids());
        $paths = [];
        foreach ($rows as $row) {
            $paths[(int) $row->category] = [];
        }
        foreach (\core_course_category::get_many(array_keys($paths)) as $category) {
            $paths[(int) $category->id] = array_map('intval', explode('/', trim($category->path, '/')));
        }
        $onpaths = $paths ? array_values(array_unique(array_merge(...array_values($paths)))) : [];
        $categories = $onpaths ? \core_course_category::get_many($onpaths) : [];

        $kept = [];
        foreach ($rows as $courseid => $row) {
            $path = $paths[(int) $row->category];
            if (!$path || !$row->visible || (int) $row->liststate === discoverability::STATE_UNLISTED) {
                continue;
            }
            if (array_intersect_key(array_flip($path), $unlisted)) {
                continue;
            }
            foreach ($path as $categoryid) {
                if (empty($categories[$categoryid]) || !$categories[$categoryid]->visible) {
                    continue 2;
                }
            }
            $kept[$courseid] = $row;
        }
        return $kept;
    }
}
