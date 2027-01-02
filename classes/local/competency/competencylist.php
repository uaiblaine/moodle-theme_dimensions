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
 * Theme Dimensions - The competencies beside the one a page is about: a plan's with the learner's state, a course's
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\competency;

use core_competency\api;
use core_competency\competency;
use core_competency\evidence;
use core_competency\plan;
use core_competency\user_competency;
use theme_dimensions\local\plaintext;

/**
 * The lists a learner's competency page leads to its siblings with, in core's order.
 *
 * Each is asked through the API core's own selector of the page asks, so it names what that selector names. A plan's list
 * also says each rating and how many pieces of evidence came after it, which are what core's page of that competency in
 * the same plan shows this reader: the two checks of that page are asked here. Lists are bounded by nothing in core, so
 * the number of statements does not depend on their length.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class competencylist {
    /** @var string The learner has the level asked for. */
    public const PROFICIENT = 'proficient';

    /** @var string The learner is rated under it. */
    public const BELOW = 'below';

    /** @var string The learner is not rated. */
    public const NOTRATED = 'notrated';

    /**
     * The competencies of a plan.
     *
     * @param plan $plan The plan.
     * @return array Each: id, name (plain), state, rating (plain, '' for none) and new (0 in a completed plan, whose
     *     ratings nobody gives again).
     */
    public static function of_plan(plan $plan): array {
        $userid = (int) $plan->get('userid');
        if (!user_competency::can_read_user($userid)) {
            throw new \required_capability_exception(
                $plan->get_context(),
                'moodle/competency:usercompetencyview',
                'nopermissions',
                ''
            );
        }
        $rows = api::list_plan_competencies($plan);
        $facts = self::facts(array_map(static fn(\stdClass $row): competency => $row->competency, $rows));
        $grades = [];
        $items = [];
        foreach ($rows as $row) {
            $id = (int) $row->competency->get('id');
            $rated = $row->usercompetencyplan ?? $row->usercompetency;
            $grade = $rated->get('grade') === null ? null : (int) $rated->get('grade');
            $grades[$id] = $grade;
            $items[$id] = [
                'id' => $id,
                'name' => $facts[$id]['name'],
                'state' => self::state($grade, (bool) $rated->get('proficiency')),
                'rating' => $grade === null ? '' : $facts[$id]['scale'][$grade] ?? '',
                'new' => 0,
            ];
        }
        if ((int) $plan->get('status') !== plan::STATUS_COMPLETE) {
            foreach (self::count_new($userid, $grades) as $id => $count) {
                $items[$id]['new'] = $count;
            }
        }

        return array_values($items);
    }

    /**
     * The competencies of a course.
     *
     * @param int $courseid The course.
     * @return array Each: id and name (plain).
     */
    public static function of_course(int $courseid): array {
        $competencies = array_column(api::list_course_competencies($courseid), 'competency');
        $facts = self::facts($competencies);

        return array_map(static fn(competency $competency): array => [
            'id' => (int) $competency->get('id'),
            'name' => $facts[(int) $competency->get('id')]['name'],
        ], array_values($competencies));
    }

    /**
     * What a rating is to the level asked for, as core recorded it.
     *
     * @param int|null $grade The rating, or null for none.
     * @param bool $proficient Core's recorded proficiency.
     * @return string One of the constants.
     */
    public static function state(?int $grade, bool $proficient): string {
        return match (true) {
            $proficient => self::PROFICIENT,
            $grade === null => self::NOTRATED,
            default => self::BELOW,
        };
    }

    /**
     * Names and scales: the frameworks and the scales, one statement each.
     *
     * @param array $competencies The competencies.
     * @return array Competency id => name (plain) and scale (rating => name, plain).
     */
    private static function facts(array $competencies): array {
        global $DB;

        $ids = array_unique(array_map(static fn(competency $c): int => (int) $c->get('competencyframeworkid'), $competencies));
        $frameworks = $ids === [] ? [] : $DB->get_records_list('competency_framework', 'id', $ids, '', 'id, contextid, scaleid');
        $scaleid = static fn(competency $c): int =>
            (int) ($c->get('scaleid') ?? $frameworks[$c->get('competencyframeworkid')]->scaleid);
        $scales = classreport::scales(
            array_map(static fn(competency $c): \stdClass => (object) ['scaleid' => $scaleid($c)], $competencies),
            \context_system::instance()
        );
        $facts = [];
        foreach ($competencies as $competency) {
            $contextid = (int) $frameworks[$competency->get('competencyframeworkid')]->contextid;
            $facts[(int) $competency->get('id')] = [
                'name' => plaintext::format($competency->get('shortname'), \context::instance_by_id($contextid)),
                'scale' => $scales[$scaleid($competency)]['plain'] ?? [],
            ];
        }

        return $facts;
    }

    /**
     * How many pieces of evidence came after each rating, by the rule of {@see judgement}.
     *
     * Two statements: the pieces that carry a rating, which say when each was given, and the count of what came after.
     *
     * @param int $userid The learner.
     * @param array $grades Competency id => the rating in force, or null.
     * @return array Competency id => how many, for those that have some.
     */
    private static function count_new(int $userid, array $grades): array {
        global $DB;

        $grades = array_filter($grades, static fn(?int $grade): bool => $grade !== null);
        if ($grades === []) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($grades), SQL_PARAMS_NAMED, 'dimc');
        $rated = $DB->get_records_sql(
            "SELECT e.id, e.action, e.grade, e.timecreated, uc.competencyid,
                    CASE WHEN c.contextlevel IN (:dimcourse, :dimmodule) THEN 1 ELSE 0 END AS incourse
               FROM {competency_evidence} e
               JOIN {competency_usercomp} uc ON uc.id = e.usercompetencyid
          LEFT JOIN {context} c ON c.id = e.contextid
              WHERE uc.userid = :dimuser AND uc.competencyid {$insql} AND e.action <> :dimlog
           ORDER BY e.timecreated DESC, e.id DESC",
            $params + [
                'dimcourse' => CONTEXT_COURSE,
                'dimmodule' => CONTEXT_MODULE,
                'dimuser' => $userid,
                'dimlog' => evidence::ACTION_LOG,
            ]
        );
        $pieces = [];
        foreach ($rated as $piece) {
            $pieces[(int) $piece->competencyid][] = $piece;
        }
        $setters = [];
        foreach ($pieces as $competencyid => $list) {
            $place = judgement::setter($grades[$competencyid], $list);
            if ($place !== null) {
                $setters[(int) $list[$place]->id] = $competencyid;
            }
        }
        if ($setters === []) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($setters), SQL_PARAMS_NAMED, 'dims');
        $counts = $DB->get_records_sql_menu(
            "SELECT s.id, COUNT(e.id)
               FROM {competency_evidence} s
               JOIN {competency_evidence} e ON e.usercompetencyid = s.usercompetencyid AND e.timecreated > s.timecreated
              WHERE s.id {$insql}
           GROUP BY s.id",
            $params
        );
        $new = [];
        foreach ($counts as $setter => $count) {
            $new[$setters[(int) $setter]] = (int) $count;
        }

        return $new;
    }
}
