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
 * Theme Dimensions - Tests for what a teacher should look at before the grades of a Workshop activity are released
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/workshop_fixture.php');

/**
 * Which works and which assessors carry a sign, and when a calculation is out of date.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_signs::class)]
final class workshop_signs_test extends \advanced_testcase {
    use workshop_fixture;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
    }

    /**
     * The signs of an activity as they are now.
     *
     * @param \workshop $workshop The activity.
     * @return workshop_signs
     */
    private function signs(\workshop $workshop): workshop_signs {
        return new workshop_signs(new workshop_staff($workshop));
    }

    /**
     * Grades received, each with its weight, and the signs they make.
     *
     * @return array
     */
    public static function grades(): array {
        return [
            'two far apart' => [[[80.0, 1], [40.0, 1]], [workshop_signs::DIFFERENT]],
            'two that are almost far apart' => [[[80.0, 1], [40.1, 1]], []],
            'one against the median, not against the farthest' => [[[100.0, 1], [70.0, 1], [55.0, 1]], []],
            'one against two that agree' => [[[90.0, 1], [20.0, 1], [85.0, 1]], [workshop_signs::DIFFERENT]],
            'the median of an even number of others' => [[[31.0, 1], [50.0, 1], [65.0, 1], [75.0, 1], [80.0, 1]], []],
            'the one far away has no weight' => [[[80.0, 1], [10.0, 0], [75.0, 1]], []],
            'one alone' => [[[10.0, 1]], []],
            'one not made' => [[[80.0, 1], [null, 1]], [workshop_signs::MISSING]],
            'one not made that has no weight' => [[[80.0, 1], [null, 0]], []],
            'both' => [[[80.0, 1], [null, 1], [10.0, 1]], [workshop_signs::DIFFERENT, workshop_signs::MISSING]],
        ];
    }

    /**
     * What makes a grade stand out, and what makes an assessment missing.
     *
     * @param array $grades The grades with their weights.
     * @param array $expected The signs.
     */
    #[DataProvider('grades')]
    public function test_the_signs_of_a_work(array $grades, array $expected): void {
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $work = $this->work($workshop, $this->learner);
        foreach ($grades as [$grade, $weight]) {
            $this->assessment($work, $this->another(), $grade, ['weight' => $weight]);
        }
        $signs = $this->signs($workshop);
        $this->assertSame($expected, $signs->works()[$work]->signs);
        $this->assertCount($expected ? 1 : 0, $signs->signed());
    }

    /**
     * Where only comments are given core stores the full grade, or anything a module writes: no grade is compared.
     */
    public function test_comments_are_not_compared(): void {
        $signs = [];
        foreach (['accumulative', 'comments'] as $strategy) {
            $workshop = $this->activity(\workshop::PHASE_EVALUATION, ['strategy' => $strategy]);
            $this->criteria($workshop, 2);
            $assessor = $this->another();
            foreach ([100.0, 100.0, 100.0] as $grade) {
                $this->assessment($work = $this->work($workshop, $this->another()), $assessor, $grade);
            }
            $this->assessment($work, $this->another(), 10.0);
            $this->assessment($work, $this->another());
            $read = $this->signs($workshop);
            $signs[$strategy] = [$read->works()[$work]->signs, count($read->same())];
        }
        $this->assertSame([[workshop_signs::DIFFERENT, workshop_signs::MISSING], 1], $signs['accumulative'], 'control');
        $this->assertSame([[workshop_signs::MISSING], 0], $signs['comments'], 'what is missing is a count');
    }

    /**
     * Who gave three works the same grade carries a sign; who gave two, or one that differs, does not.
     */
    public function test_the_same_grade_for_every_work(): void {
        $workshop = $this->activity(\workshop::PHASE_EVALUATION, ['strategy' => 'accumulative']);
        $this->criteria($workshop, 2);
        [$same, $twice, $varied] = [$this->another(), $this->another(), $this->another()];
        foreach ([1, 2, 3] as $number) {
            $work = $this->work($workshop, $this->another());
            $this->assessment($work, $same, 70.0);
            $this->assessment($work, $varied, 60.0 + $number);
            $this->assessment($work, $twice, $number === 3 ? 10.0 : 75.0, ['weight' => $number === 3 ? 0 : 1]);
        }
        $this->assertSame([(int) $same->id => ['grade' => 70.0, 'count' => 3]], $this->signs($workshop)->same());
    }

    /**
     * Equal grades say something only where a form asks for several answers, in each of core's strategies with grades.
     *
     * @param string $strategy The strategy.
     */
    #[DataProvider('strategies')]
    public function test_the_same_grade_in_a_form_of_one_criterion(string $strategy): void {
        $found = [];
        foreach ([1, 2] as $criteria) {
            $workshop = $this->activity(\workshop::PHASE_EVALUATION, ['strategy' => $strategy]);
            $this->criteria($workshop, $criteria);
            $assessor = $this->another();
            foreach ([1, 2, 3] as $number) {
                $this->assessment($this->work($workshop, $this->another(), 'Work ' . $number), $assessor, 70.0);
            }
            $found[$criteria] = array_keys($this->signs($workshop)->same());
        }
        $this->assertSame([1 => [], 2 => [(int) $assessor->id]], $found);
    }

    /**
     * Core's strategies that give a grade.
     *
     * @return array
     */
    public static function strategies(): array {
        return ['a grade per criterion' => ['accumulative'], 'a rubric' => ['rubric'], 'mistakes' => ['numerrors']];
    }

    /**
     * Write the form of an activity.
     *
     * @param \workshop $workshop The activity.
     * @param int $number How many criteria it has.
     */
    private function criteria(\workshop $workshop, int $number): void {
        global $DB;
        for ($sort = 1; $sort <= $number; $sort++) {
            $id = $DB->insert_record('workshopform_' . $workshop->strategy, [
                'workshopid' => $workshop->id, 'sort' => $sort, 'description' => 'Criterion ' . $sort,
                'descriptionformat' => FORMAT_HTML, 'grade' => 10, 'weight' => 1,
            ]);
            if ($workshop->strategy === 'rubric') {
                foreach ([0, 10] as $grade) {
                    $DB->insert_record('workshopform_rubric_levels', [
                        'dimensionid' => $id, 'grade' => $grade, 'definition' => 'Level', 'definitionformat' => FORMAT_HTML,
                    ]);
                }
            }
        }
    }

    /**
     * Who left the most works without an assessment comes first.
     */
    public function test_who_left_assessments(): void {
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        [$one, $two] = [$this->another(), $this->another()];
        $first = $this->work($workshop, $this->learner);
        $second = $this->work($workshop, $this->colleague);
        $this->assessment($first, $one);
        $this->assessment($first, $two);
        $this->assessment($second, $two);
        $this->assertSame([(int) $two->id => 2, (int) $one->id => 1], $this->signs($workshop)->left());
    }

    /**
     * The works to review are the ones whose grade no teacher set, the farthest apart first.
     */
    public function test_the_order_of_the_review(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $works = [];
        foreach (['missing' => null, 'far' => 50.0, 'farther' => 10.0, 'settled' => 0.0, 'near' => 88.0] as $name => $grade) {
            $works[$name] = $this->work($workshop, $this->another());
            $this->assessment($works[$name], $this->learner, 90.0);
            $this->assessment($works[$name], $this->colleague, $grade);
        }
        $this->assertContains($works['settled'], array_keys($this->signs($workshop)->signed()), 'control');
        $DB->set_field('workshop_submissions', 'gradeover', 40, ['id' => $works['settled']]);
        $this->assertSame(
            [$works['farther'], $works['far'], $works['missing']],
            array_keys($this->signs($workshop)->signed())
        );
    }

    /**
     * A calculation is out of date once an assessment, a grade or a weight no longer gives the grade that was stored.
     */
    public function test_when_the_calculation_is_out_of_date(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $work = $this->work($workshop, $this->learner);
        $this->assertSame([], $this->signs($workshop)->waiting(), 'nothing to calculate');
        $low = $this->assessment($work, $this->colleague, 33.33333);
        $this->assessment($work, $this->another(), 66.66667);
        $this->assertSame([$work], array_keys($this->signs($workshop)->waiting()));
        $this->assertSame([], $this->signs($workshop)->outdated());

        $workshop->aggregate_submission_grades();
        $this->assertSame([], $this->signs($workshop)->waiting());
        $this->assertSame([], $this->signs($workshop)->outdated(), 'as core calculates it');

        $DB->set_field('workshop_assessments', 'weight', 3, ['id' => $low]);
        $this->assertSame([$work], array_keys($this->signs($workshop)->outdated()));
        $workshop->aggregate_submission_grades();
        $this->assertSame([], $this->signs($workshop)->outdated(), 'weighted as core does');

        $DB->set_field('workshop_assessments', 'weight', 0, ['submissionid' => $work]);
        $this->assertSame([$work], array_keys($this->signs($workshop)->outdated()), 'nothing counts any more');
    }

    /**
     * The same number draws the same works, and only ones without a sign that somebody assessed.
     */
    public function test_the_sample(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $plain = [];
        for ($i = 0; $i < 8; $i++) {
            $plain[] = $work = $this->work($workshop, $this->another());
            $this->assessment($work, $this->colleague, 50.0 + $i);
        }
        $signed = $this->work($workshop, $this->another());
        $this->assessment($signed, $this->colleague);
        $settled = $this->work($workshop, $this->another());
        $this->assessment($settled, $this->colleague, 60.0);
        $DB->set_field('workshop_submissions', 'gradeover', 40, ['id' => $settled]);
        $this->work($workshop, $this->learner);

        $drawn = [];
        foreach (range(1, 40) as $seed) {
            $sample = array_keys($this->signs($workshop)->sample($seed));
            $this->assertCount(workshop_signs::SAMPLE, $sample);
            $this->assertSame($sample, array_keys($this->signs($workshop)->sample($seed)));
            array_push($drawn, ...$sample);
        }
        $this->assertEqualsCanonicalizing($plain, array_values(array_unique($drawn)), 'each may be drawn, and no other');
    }

    /**
     * An assessment made, another grade and another weight change what a review looked at; the calculation does not.
     */
    public function test_what_a_review_looked_at(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $work = $this->work($workshop, $this->learner);
        $id = $this->assessment($work, $this->colleague, 50.0);
        $facts = fn(): string => $this->signs($workshop)->works()[$work]->facts;
        $seen = [$facts()];
        $this->assertMatchesRegularExpression('/\A[\w-]{6}\z/', $seen[0]);
        $workshop->aggregate_submission_grades();
        $this->assertSame($seen[0], $facts());
        foreach ([['grade', 51], ['weight', 2]] as [$field, $value]) {
            $DB->set_field('workshop_assessments', $field, $value, ['id' => $id]);
            $seen[] = $facts();
        }
        $this->assessment($work, $this->another());
        $seen[] = $facts();
        $this->assertCount(4, array_unique($seen));
    }

    /**
     * A tutor of one group compares the works of that group alone.
     */
    public function test_the_signs_stay_in_the_group(): void {
        $generator = $this->getDataGenerator();
        $workshop = $this->activity(\workshop::PHASE_EVALUATION, ['groupmode' => SEPARATEGROUPS]);
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        foreach ([$this->learner, $tutor] as $member) {
            $generator->create_group_member(['groupid' => $group->id, 'userid' => $member->id]);
        }
        $own = $this->work($workshop, $this->learner);
        $other = $this->work($workshop, $this->colleague);
        $this->assessment($own, $this->another());
        $this->assessment($other, $this->another());
        $this->assertCount(2, $this->signs($workshop)->signed(), 'control: who may see every group');
        $this->assertCount(2, $this->signs($workshop)->left());
        $this->setUser($tutor);
        $this->assertSame([$own], array_keys($this->signs($workshop)->works()));
        $this->assertCount(1, $this->signs($workshop)->left());
    }
}
