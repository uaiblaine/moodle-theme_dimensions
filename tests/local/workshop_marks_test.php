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
 * Theme Dimensions - Tests of the marks of several assessments, criterion by criterion
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/workshop_fixture.php');

/**
 * Each of core's four strategies puts its marks together; the answers are saved by the strategies themselves.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_marks::class)]
final class workshop_marks_test extends \advanced_testcase {
    use workshop_fixture;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
    }

    /**
     * A closed activity of a strategy with its criteria.
     *
     * @param string $strategy The strategy.
     * @param array $criteria The criteria's fields, without the ones every strategy has.
     * @return array The activity, and the criteria's ids.
     */
    private function activity_with(string $strategy, array $criteria): array {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_CLOSED, ['strategy' => $strategy]);
        $ids = [];
        foreach ($criteria as $position => $fields) {
            $ids[] = (int) $DB->insert_record('workshopform_' . $strategy, $fields + [
                'workshopid' => $workshop->id,
                'sort' => count($criteria) - $position,
                'description' => "Criterion $position",
                'descriptionformat' => FORMAT_HTML,
            ]);
        }
        return [$workshop, $ids];
    }

    /**
     * Save an assessment of a new work through the activity's strategy.
     *
     * @param \workshop $workshop The activity.
     * @param array $ids The criteria.
     * @param array $answers One array of the form's fields per criterion.
     * @return int The assessment.
     */
    private function save(\workshop $workshop, array $ids, array $answers): int {
        global $DB;
        $id = $this->assessment($this->work($workshop, $this->learner), $this->another());
        $data = ['nodims' => count($ids)];
        foreach ($ids as $i => $criterion) {
            $data += ["dimensionid__idx_$i" => $criterion, "gradeid__idx_$i" => 0];
            foreach ($answers[$i] as $field => $value) {
                $data["{$field}__idx_$i"] = $value;
            }
        }
        $this->reload($workshop->id)->grading_strategy_instance()->save_assessment(
            $DB->get_record('workshop_assessments', ['id' => $id], '*', MUST_EXIST),
            (object) $data
        );
        return $id;
    }

    /**
     * A rubric counts each level chosen, the best first, in the form's order of criteria.
     */
    public function test_a_rubric_counts_its_levels(): void {
        global $DB;
        [$workshop, $ids] = $this->activity_with('rubric', [[], []]);
        $levels = [];
        foreach ($ids as $id) {
            foreach (['None' => 0, 'Some' => 5, 'All & more' => 15] as $text => $grade) {
                $levels[$id][$grade] = $DB->insert_record('workshopform_rubric_levels', [
                    'dimensionid' => $id, 'grade' => $grade, 'definition' => s($text), 'definitionformat' => FORMAT_HTML,
                ]);
            }
        }
        $made = [];
        foreach ([[0, 5], [15, 5], [15, 0]] as [$first, $second]) {
            $made[] = $this->save($workshop, $ids, [
                ['chosenlevelid' => $levels[$ids[0]][$first]],
                ['chosenlevelid' => $levels[$ids[1]][$second]],
            ]);
        }
        $expected = [
            ['name' => 'Criterion 1', 'marks' => [['count' => 2, 'text' => 'Some'], ['count' => 1, 'text' => 'None']]],
            ['name' => 'Criterion 0', 'marks' => [['count' => 2, 'text' => 'All &amp; more'], ['count' => 1, 'text' => 'None']]],
        ];
        $this->assertSame($expected, self::without_comments(workshop_marks::by_criterion($workshop, $made)));

        // Only the assessments asked for are read.
        $this->assertSame(
            [['count' => 1, 'text' => 'None']],
            workshop_marks::by_criterion($workshop, [$made[0]])[1]['marks']
        );
        $this->assertSame([], workshop_marks::by_criterion($workshop, []));
    }

    /**
     * Points say out of how many, a scale says its word, an aspect without a grade says nothing, and comments follow.
     */
    public function test_accumulative_grading(): void {
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Poor, Fair, Good <b>work</b>', 'name' => 'S']);
        [$workshop, $ids] = $this->activity_with('accumulative', [
            ['grade' => 10, 'weight' => 1], ['grade' => -$scale->id, 'weight' => 1], ['grade' => 0, 'weight' => 1],
        ]);
        $made = [
            $this->save($workshop, $ids, [
                ['grade' => 7, 'peercomment' => "Two\nlines <script>"],
                ['grade' => 3, 'peercomment' => ''],
                ['grade' => 0, 'peercomment' => 'Only words'],
            ]),
            $this->save($workshop, $ids, [
                ['grade' => 10, 'peercomment' => ' '],
                ['grade' => 1, 'peercomment' => ''],
                ['grade' => 0, 'peercomment' => ''],
            ]),
        ];
        $criteria = array_column(workshop_marks::by_criterion($workshop, $made), null, 'name');
        $this->assertSame(
            [['count' => 1, 'text' => '10 of 10'], ['count' => 1, 'text' => '7 of 10']],
            $criteria['Criterion 0']['marks']
        );
        $this->assertSame(["Two\nlines <script>"], $criteria['Criterion 0']['comments'], 'plain: the template escapes it');
        $this->assertSame(
            [['count' => 1, 'text' => 'Good work'], ['count' => 1, 'text' => 'Poor']],
            $criteria['Criterion 1']['marks']
        );
        $this->assertSame([], $criteria['Criterion 2']['marks']);
        $this->assertSame(['Only words'], $criteria['Criterion 2']['comments']);
    }

    /**
     * Number of errors says the word of each answer.
     */
    public function test_number_of_errors(): void {
        [$workshop, $ids] = $this->activity_with('numerrors', [['grade0' => 'Absent', 'grade1' => 'Present', 'weight' => 1]]);
        $made = array_map(
            fn(int $grade): int => $this->save($workshop, $ids, [['grade' => $grade, 'peercomment' => '']]),
            [1, -1, 1]
        );
        $this->assertSame(
            [['count' => 2, 'text' => 'Present'], ['count' => 1, 'text' => 'Absent']],
            workshop_marks::by_criterion($workshop, $made)[0]['marks']
        );
    }

    /**
     * A criterion saved without a word, blank or never set, says core's own.
     */
    public function test_number_of_errors_without_words(): void {
        [$workshop, $ids] = $this->activity_with('numerrors', [
            ['grade0' => '', 'grade1' => ' ', 'weight' => 1], ['grade0' => null, 'grade1' => 'Present', 'weight' => 1],
        ]);
        $made = array_map(
            fn(int $grade): int => $this->save($workshop, $ids, array_fill(0, 2, ['grade' => $grade, 'peercomment' => ''])),
            [1, -1]
        );
        $marks = array_column(workshop_marks::by_criterion($workshop, $made), 'marks', 'name');
        $this->assertSame(['Yes', 'No'], array_column($marks['Criterion 0'], 'text'));
        $this->assertSame(['Present', 'No'], array_column($marks['Criterion 1'], 'text'));
    }

    /**
     * Comments have no mark: core stores the best grade for everybody, which is not shown as one.
     */
    public function test_comments_have_no_mark(): void {
        [$workshop, $ids] = $this->activity_with('comments', [[]]);
        $made = $this->save($workshop, $ids, [['peercomment' => 'Clear']]);
        $this->assertSame(
            [['name' => 'Criterion 0', 'marks' => [], 'comments' => ['Clear']]],
            workshop_marks::by_criterion($workshop, [$made])
        );
    }

    /**
     * A strategy that is not core's has no table this class knows.
     */
    public function test_another_strategy_is_left_to_core(): void {
        [$workshop, $ids] = $this->activity_with('comments', [[]]);
        $made = $this->save($workshop, $ids, [['peercomment' => 'Clear']]);
        $workshop->strategy = 'elsewhere';
        $this->assertSame([], workshop_marks::by_criterion($workshop, [$made]));
    }

    /**
     * The criteria without their comments.
     *
     * @param array $criteria The criteria.
     * @return array
     */
    private static function without_comments(array $criteria): array {
        return array_map(static function (array $criterion): array {
            self::assertSame([], $criterion['comments']);
            unset($criterion['comments']);
            return $criterion;
        }, $criteria);
    }
}
