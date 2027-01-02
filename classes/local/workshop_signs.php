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

namespace theme_dimensions\local;

/**
 * What a teacher should look at before the grades of a Workshop activity are released.
 *
 * A work carries a sign when a grade it received stands far from the others, or when an assessment of it is missing. An
 * assessor carries one when every grade they gave is the same. A sign says where to look and never that a grade is wrong,
 * and a work without one may be wrong as well: docs/workshop/README.md has what each rule found on a class of known grades.
 *
 * It reads the works and the people of {@see workshop_staff}, so it stays in the group in view.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_signs {
    /** @var string A grade is far from the median of the others. */
    public const DIFFERENT = 'different';

    /** @var string An assessment was given and not made. */
    public const MISSING = 'missing';

    /** @var float How far a grade must be from the median of the others, in percent of the scale. */
    public const DISTANCE = 40.0;

    /** @var int How many equal grades an assessor must have given, with no other, to carry a sign. */
    public const SAME = 3;

    /** @var int How many criteria a form must have for equal grades to say something. */
    public const CRITERIA = 2;

    /** @var int How many works without a sign a sample has. */
    public const SAMPLE = 3;

    /** @var array|null The works, by id. */
    private ?array $works = null;

    /**
     * Read the works of a teacher.
     *
     * @param workshop_staff $staff What the teacher has in front of them.
     */
    public function __construct(
        /** @var workshop_staff What the teacher has in front of them. */
        public readonly workshop_staff $staff,
    ) {
    }

    /**
     * Whether the grades of the activity can be compared: where only comments are given, core stores the full grade for all.
     *
     * @return bool
     */
    public function comparable(): bool {
        return $this->staff->workshop->strategy !== 'comments';
    }

    /**
     * The works with their assessments, their grades in percent and their signs, in the order they were sent.
     *
     * @return array Records by id: id, title, authorid, grade (calculated) and gradeover (set by hand), float or null;
     *               assessments (by id: id, reviewerid, grade, gradinggrade, weight), signs, distance, expected (what the
     *               calculation would give now) and facts (what a review of the work looked at, in six characters).
     */
    public function works(): array {
        global $DB;
        if ($this->works !== null) {
            return $this->works;
        }
        $given = [];
        $grades = [];
        $params = ['workshopid' => $this->staff->workshop->id];
        if ($this->staff->works()) {
            $grades = $DB->get_records('workshop_submissions', $params + ['example' => 0], '', 'id, grade, gradeover');
            $assessments = $DB->get_records_sql(
                "SELECT a.id, a.submissionid, a.reviewerid, a.weight, a.grade,
                        COALESCE(a.gradinggradeover, a.gradinggrade) AS gradinggrade
                   FROM {workshop_assessments} a
                   JOIN {workshop_submissions} s ON s.id = a.submissionid
                  WHERE s.workshopid = :workshopid AND s.example = 0
               ORDER BY a.id",
                $params
            );
            foreach ($assessments as $id => $assessment) {
                $given[$assessment->submissionid][$id] = (object) [
                    'id' => (int) $id,
                    'reviewerid' => (int) $assessment->reviewerid,
                    'weight' => (int) $assessment->weight,
                    'grade' => self::percent($assessment->grade),
                    'gradinggrade' => self::percent($assessment->gradinggrade),
                ];
            }
        }
        $this->works = [];
        foreach ($this->staff->works() as $id => $record) {
            $work = (object) [
                'id' => (int) $id,
                'title' => $record->title,
                'authorid' => (int) $record->authorid,
                'grade' => self::percent($grades[$id]->grade ?? null),
                'gradeover' => self::percent($grades[$id]->gradeover ?? null),
                'assessments' => $given[$id] ?? [],
            ];
            $work->expected = self::expected($work->assessments);
            $work->distance = $this->comparable() ? self::distance($work->assessments) : 0.0;
            $work->signs = array_keys(array_filter([
                self::DIFFERENT => $work->distance >= self::DISTANCE,
                self::MISSING => (bool) self::missing($work->assessments),
            ]));
            $work->facts = self::facts($work);
            $this->works[$id] = $work;
        }
        return $this->works;
    }

    /**
     * The works with a sign that a teacher has not settled by setting the grade, the grades farthest apart first.
     *
     * @return array As self::works() returns them.
     */
    public function signed(): array {
        $works = array_filter(
            $this->works(),
            static fn(\stdClass $work): bool => $work->signs && $work->gradeover === null
        );
        uasort($works, static fn(\stdClass $a, \stdClass $b): int => [$b->distance, $a->id] <=> [$a->distance, $b->id]);
        return $works;
    }

    /**
     * A few assessed works without a sign, for the mistakes every colleague let pass.
     *
     * @param int $seed What the draw depends on: the same number draws the same works while they stay as they are.
     * @return array As self::works() returns them.
     */
    public function sample(int $seed): array {
        $works = array_filter(
            $this->works(),
            static fn(\stdClass $work): bool => !$work->signs && $work->gradeover === null && $work->expected !== null
        );
        $place = static fn(\stdClass $work): string => hash('sha256', $seed . '-' . $work->id);
        uasort($works, static fn(\stdClass $a, \stdClass $b): int => $place($a) <=> $place($b));
        return array_slice($works, 0, self::SAMPLE, true);
    }

    /**
     * The works that wait for their first calculation.
     *
     * @return array As self::works() returns them.
     */
    public function waiting(): array {
        return array_filter(
            $this->works(),
            static fn(\stdClass $work): bool => $work->grade === null && $work->expected !== null
        );
    }

    /**
     * The works whose assessments changed after the calculation. A change of weight leaves no date, so the grades are compared.
     *
     * @return array As self::works() returns them.
     */
    public function outdated(): array {
        return array_filter(
            $this->works(),
            static fn(\stdClass $work): bool => $work->grade !== null && grade_floats_different($work->expected, $work->grade)
        );
    }

    /**
     * Who left works of the page without the assessment they were given, the most first.
     *
     * @return array How many, by user id.
     */
    public function left(): array {
        $left = [];
        foreach ($this->works() as $work) {
            foreach (self::missing($work->assessments) as $assessment) {
                $left[$assessment->reviewerid] = ($left[$assessment->reviewerid] ?? 0) + 1;
            }
        }
        arsort($left);
        return $left;
    }

    /**
     * Who gave the same grade to every work they assessed, in a form of several criteria.
     *
     * With one criterion there are few grades to choose from, and three equal ones are what anybody gives.
     *
     * @return array By user id: the `grade` in percent and the `count` of works.
     */
    public function same(): array {
        $grades = [];
        foreach ($this->comparable() ? $this->works() : [] as $work) {
            foreach (self::counted($work->assessments) as $assessment) {
                $grades[$assessment->reviewerid][] = $assessment->grade;
            }
        }
        $same = [];
        foreach ($grades as $reviewerid => $given) {
            if (count($given) >= self::SAME && grade_floats_equal(min($given), max($given))) {
                $same[$reviewerid] = ['grade' => $given[0], 'count' => count($given)];
            }
        }
        return $same && $this->has_criteria() ? $same : [];
    }

    /**
     * Whether an assessment is made of several answers.
     *
     * @return bool
     */
    private function has_criteria(): bool {
        return count($this->staff->workshop->grading_strategy_instance()->get_dimensions_info()) >= self::CRITERIA;
    }

    /**
     * The assessments that were given and not made. One a teacher gave no weight is settled.
     *
     * @param array $assessments The assessments of a work.
     * @return array
     */
    public static function missing(array $assessments): array {
        return array_filter(
            $assessments,
            static fn(\stdClass $assessment): bool => $assessment->grade === null && $assessment->weight > 0
        );
    }

    /**
     * The assessments the grade of a work is made of.
     *
     * @param array $assessments The assessments of a work.
     * @return array
     */
    public static function counted(array $assessments): array {
        return array_filter(
            $assessments,
            static fn(\stdClass $assessment): bool => $assessment->grade !== null && $assessment->weight > 0
        );
    }

    /**
     * The grade core's calculation would give a work: {@see \workshop::aggregate_submission_grades_process()}.
     *
     * @param array $assessments The assessments of the work.
     * @return float|null Null while nothing counts.
     */
    private static function expected(array $assessments): ?float {
        $sum = 0;
        $weights = 0;
        foreach (self::counted($assessments) as $assessment) {
            $sum += $assessment->grade * $assessment->weight;
            $weights += $assessment->weight;
        }
        return $weights ? (float) grade_floatval($sum / $weights) : null;
    }

    /**
     * How far the grade that stands out the most is from the median of the others.
     *
     * @param array $assessments The assessments of a work.
     * @return float In percent of the scale, 0 with fewer than two grades.
     */
    private static function distance(array $assessments): float {
        $grades = array_values(array_column(self::counted($assessments), 'grade'));
        $distance = 0.0;
        foreach (count($grades) > 1 ? $grades : [] as $position => $grade) {
            $others = $grades;
            unset($others[$position]);
            sort($others);
            $middle = intdiv(count($others), 2);
            $median = count($others) % 2 ? $others[$middle] : ($others[$middle - 1] + $others[$middle]) / 2;
            $distance = max($distance, abs($grade - $median));
        }
        return $distance;
    }

    /**
     * What a review of a work looked at, short enough to be kept: another assessment, grade or weight changes it.
     *
     * @param \stdClass $work The work with its assessments.
     * @return string Six characters of a URL's alphabet.
     */
    private static function facts(\stdClass $work): string {
        $facts = [$work->id];
        foreach ($work->assessments as $assessment) {
            $grade = $assessment->grade === null ? '-' : number_format($assessment->grade, 5, '.', '');
            $facts[] = $assessment->id . ':' . $grade . ':' . $assessment->weight;
        }
        return substr(strtr(base64_encode(hash('sha256', implode(';', $facts), true)), '+/', '-_'), 0, 6);
    }

    /**
     * A stored grade as a number.
     *
     * @param string|float|null $grade The grade as the database gives it.
     * @return float|null
     */
    private static function percent(string|float|null $grade): ?float {
        return $grade === null ? null : (float) $grade;
    }
}
