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
 * Theme Dimensions - Tests of which piece of evidence set a rating
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\competency;

use core_competency\evidence;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The rule of {@see judgement}, case by case. What core stores in each case is in learner_competency_test, which goes
 * through core's own API.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(judgement::class)]
final class judgement_test extends \advanced_testcase {
    /**
     * A rating in force, the pieces from the newest to the oldest, and the place of the one that set it.
     *
     * A piece is its action's letter (O an override, C a completion, L a record), its rating (- for none) and c for one of a
     * course seen from a plan.
     *
     * @return array
     */
    public static function cases(): array {
        return [
            'nothing listed' => [3, '', null],
            'not rated, with evidence' => [null, 'L- O- O3', null],
            'by hand' => [3, 'O3', 0],
            'by hand, with more since' => [3, 'L- L- O3 L-', 2],
            'by hand twice, the same' => [3, 'O3 L- O3', 0],
            'by hand, then an activity' => [3, 'C3 L- O3', 2],
            'an activity' => [3, 'L- C3 L-', 1],
            'two activities, the first of which set it' => [3, 'C3 C3', 1],
            'an activity after the rating was removed' => [3, 'L- C3 O- O3', 1],
            'an activity that overrode a rating' => [3, 'C3 O2', 0],
            'an activity that gave another rating once' => [3, 'C2 C3', 1],
            'the piece that set it was deleted' => [3, 'L- O2 O3', null],
            'a course that kept its rating to itself' => [3, 'L- O2c O3', 2],
            'a course alone, which kept it to itself' => [3, 'O2c', null],
            'an activity after the rating of a course' => [3, 'C3 O2c C3', 0],
            'a rating of a course that is the one in force' => [3, 'O3c L-', 0],
        ];
    }

    /**
     * The place of the piece that set the rating.
     *
     * @param int|null $grade The rating in force.
     * @param string $pieces The pieces, as in {@see cases()}.
     * @param int|null $place The place expected.
     * @return void
     */
    #[DataProvider('cases')]
    public function test_which_piece_set_the_rating(?int $grade, string $pieces, ?int $place): void {
        $actions = ['O' => evidence::ACTION_OVERRIDE, 'C' => evidence::ACTION_COMPLETE, 'L' => evidence::ACTION_LOG];
        $list = array_map(static fn(string $piece): \stdClass => (object) [
            'action' => (string) $actions[$piece[0]],
            'grade' => $piece[1] === '-' ? null : $piece[1],
            'incourse' => str_ends_with($piece, 'c'),
        ], array_filter(explode(' ', $pieces)));
        $this->assertSame($place, judgement::setter($grade, $list));
    }

    /**
     * Newest first, and of two in the same second the one stored last.
     *
     * @return void
     */
    public function test_pieces_of_one_second_are_ordered_by_id(): void {
        $piece = static fn(string $id, string $time): \stdClass => (object) ['id' => $id, 'timecreated' => $time];
        $pieces = judgement::newest_first([$piece('9', '100'), $piece('10', '100'), $piece('3', '200'), $piece('11', '99')]);
        $this->assertSame(['3', '10', '9', '11'], array_column($pieces, 'id'));
    }

    /**
     * New is what a later second holds, wherever the rating is among the pieces of its own.
     *
     * @return void
     */
    public function test_what_is_new_since_a_rating(): void {
        $times = ['300', '200', '100', '100', '50'];
        $pieces = array_map(static fn(string $time): \stdClass => (object) ['timecreated' => $time], $times);
        $this->assertSame([0, 1, 2, 2, 4], array_map(static fn(int $place): int => judgement::since($pieces, $place), range(0, 4)));
    }

    /**
     * What a piece is comes from core's words for it; a course restored is not a rating by hand, whoever restored it.
     *
     * @return void
     */
    public function test_what_a_piece_is(): void {
        $kind = static fn(string $identifier, string $component = 'core_competency', int $author = 5): string =>
            judgement::kind((object) [
                'action' => evidence::ACTION_OVERRIDE,
                'actionuserid' => $author ?: null,
                'desccomponent' => $component,
                'descidentifier' => $identifier,
            ]);
        $known = [
            'evidence_manualoverride' => judgement::HAND,
            'evidence_manualoverrideincourse' => judgement::HAND,
            'evidence_manualoverrideinplan' => judgement::HAND,
            'evidence_coursemodulecompleted' => judgement::ACTIVITY,
            'evidence_coursecompleted' => judgement::COURSE,
            'evidence_competencyrule' => judgement::RULE,
            'evidence_courserestored' => judgement::RESTORED,
        ];
        foreach ($known as $identifier => $expected) {
            $this->assertTrue(get_string_manager()->string_exists($identifier, 'core_competency'), "Core has no {$identifier}.");
            $this->assertSame($expected, $kind($identifier));
        }
        $this->assertSame(judgement::HAND, $kind('evidence_courserestored', 'local_other'));
        $this->assertSame(judgement::OTHER, $kind('anything', 'local_other', 0));
    }
}
