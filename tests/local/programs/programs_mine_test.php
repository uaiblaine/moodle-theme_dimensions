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
 * Theme Dimensions - The program reader's cards of "My programs".
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\category\fixture;
use theme_dimensions\local\programfixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../category/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/programshapes.php');

/**
 * What {@see programs::mine()} answers, to whom, in which order, how many and at what cost.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(programs::class)]
final class programs_mine_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget();
        $this->programs_or_skip();
    }

    /**
     * The cards are the session user's own live programs: in progress (overdue first, then open, then not open yet) or
     * completed, a program that ended without completion in neither, and "all" counting every live allocation muprog
     * lists them. Another user's allocations are never read, and theirs are drawn for them.
     *
     * @return void
     */
    public function test_the_cards_are_the_session_users_own_programs_by_state(): void {
        global $DB;

        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $other = $generator->create_user();
        $now = time();
        $open = $this->live('Open', $learner, ['timestart' => $now - DAYSECS, 'timedue' => $now + 30 * DAYSECS]);
        $overdue = $this->live('Overdue', $learner, ['timestart' => $now - 9 * DAYSECS, 'timedue' => $now - DAYSECS]);
        $future = $this->live('Future', $learner, ['timestart' => $now + 9 * DAYSECS]);
        $done = $this->live('Done', $learner, ['timestart' => $now - 9 * DAYSECS, 'timecompleted' => $now - DAYSECS]);
        $failed = $this->live('Failed', $learner, ['timestart' => $now - 9 * DAYSECS, 'timeend' => $now - DAYSECS]);
        $draft = $this->live('Draft', $learner, []);
        $DB->set_field('tool_muprog_program', 'draft', 1, ['id' => $draft->id]);
        $archived = $this->live('Archived', $learner, []);
        $DB->set_field('tool_muprog_allocation', 'archived', 1, ['programid' => $archived->id]);
        $theirs = $this->live('Theirs', $other, ['timestart' => $now - DAYSECS]);
        $this->allocate($open, $other);

        $this->become($learner);
        $inprogress = programs::mine(false, $now);
        $this->assertFalse($inprogress['completed']);
        $this->assertSame(['inprogress' => 3, 'completed' => 1, 'all' => 6], $inprogress['counts']);
        $this->assertSame(
            [(int) $overdue->id, (int) $open->id, (int) $future->id],
            array_column($inprogress['programs'], 'id')
        );
        $this->assertSame(['overdue', 'open', 'future'], array_column($inprogress['programs'], 'state'));
        foreach ($inprogress['programs'] as $card) {
            $this->assertSame((int) $learner->id, (int) $card['allocation']->userid);
        }
        $completed = programs::mine(true, $now);
        $this->assertTrue($completed['completed']);
        $this->assertSame([(int) $done->id], array_column($completed['programs'], 'id'));
        $this->assertNotContains((int) $failed->id, array_column($completed['programs'], 'id'));

        $this->become($other);
        $theirlist = programs::mine(false, $now);
        $this->assertSame([(int) $theirs->id, (int) $open->id], array_column($theirlist['programs'], 'id'));
        $this->assertSame(2, $theirlist['counts']['all']);
    }

    /**
     * A card's "X of Y items complete" is the program page's own count: completions in effect among the items drawn,
     * a delayed completion not yet.
     *
     * @return void
     */
    public function test_a_cards_count_is_the_program_pages_own(): void {
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'One'], ['attendance' => 'Two'], ['attendance' => 'Three']]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);
        $this->complete_item($program, $learner, 'One', time() - HOURSECS);
        $this->complete_item($program, $learner, 'Two', time() + DAYSECS);

        $this->become($learner);
        $now = time();
        $card = programs::mine(false, $now)['programs'][0];
        $page = programs::page((int) $program->id, $now);
        $this->assertSame(1, $card['done']);
        $this->assertSame(3, $card['total']);
        $this->assertSame($page['done'], $card['done']);
        $this->assertSame(count($page['steps']), $card['total']);
    }

    /**
     * A card counts the items it does not draw as the program page does (course steps the showcase withholds), so
     * "2 of 2" is never read as the whole program; the control is the same program with the course visible. Audit
     * R8-B4 (2).
     *
     * @return void
     */
    public function test_a_cards_hidden_items_are_the_program_pages_own(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $course = $this->course('Secret course');
        $program = $this->shaped('Alpha', [['attendance' => 'One'], ['attendance' => 'Two'], ['course' => $course]]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);

        $this->become($learner);
        $now = time();
        $card = programs::mine(false, $now)['programs'][0];
        $this->assertSame([3, 0], [$card['total'], $card['hidden']], 'The control: every item is drawn.');

        $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
        self::forget();
        $card = programs::mine(false, $now)['programs'][0];
        $page = programs::page((int) $program->id, $now);
        $this->assertSame([2, 1], [$card['total'], $card['hidden']]);
        $this->assertSame($page['hidden'], $card['hidden']);
    }

    /**
     * At most {@see programs::CARDS} cards, the counts whole; one fewer program, the control, is not cut.
     *
     * @return void
     */
    public function test_the_cards_are_capped_and_the_counts_are_not(): void {
        $learner = self::getDataGenerator()->create_user();
        $now = time();
        for ($i = 1; $i <= programs::CARDS; $i++) {
            $this->live(sprintf('Program %02d', $i), $learner, ['timestart' => $now - DAYSECS]);
        }

        $this->become($learner);
        $answer = programs::mine(false, $now);
        $this->assertFalse($answer['truncated'], 'The control: as many programs as cards.');
        $this->assertCount(programs::CARDS, $answer['programs']);

        $this->live('Program 99', $learner, ['timestart' => $now - DAYSECS]);
        self::forget();
        $answer = programs::mine(false, $now);
        $this->assertTrue($answer['truncated']);
        $this->assertCount(programs::CARDS, $answer['programs']);
        $this->assertSame(programs::CARDS + 1, $answer['counts']['inprogress']);
        $this->assertSame(programs::CARDS + 1, $answer['counts']['all']);
    }

    /**
     * The statements do not grow with the number of programs, each with a course and an attendance item.
     *
     * @return void
     */
    public function test_the_statements_do_not_grow_with_the_programs(): void {
        $now = time();
        $n = 0;
        $add = function (\stdClass $learner, int $count) use (&$n, $now): void {
            for ($i = 0; $i < $count; $i++) {
                $n++;
                $course = $this->course('Course ' . $n);
                $program = $this->shaped('Program ' . $n, [['course' => $course], ['attendance' => 'Aula ' . $n]]);
                $this->allocate($program, $learner, ['timestart' => $now - DAYSECS]);
            }
        };
        $few = self::getDataGenerator()->create_user();
        $many = self::getDataGenerator()->create_user();
        $add($few, 2);
        $add($many, 6);

        // Each is measured from a new request's memos after one warm-up answer, as the calendar's reader is
        // (programs_test::reads()): a cold first call pays caches every later page finds warm.
        $measure = function (\stdClass $learner) use ($now): int {
            $this->become($learner);
            programs::mine(false, $now);
            $this->become($learner);
            return $this->reads(fn() => programs::mine(false, $now));
        };
        $two = $measure($few);
        $this->assertCount(2, programs::mine(false, $now)['programs'], 'Precondition: both are drawn.');
        $six = $measure($many);
        $this->assertCount(6, programs::mine(false, $now)['programs'], 'Precondition: all six are drawn.');
        $this->assertSame($two, $six);
    }

    /**
     * A visitor and the guest are answered nothing.
     *
     * @return void
     */
    public function test_a_visitor_and_the_guest_are_answered_nothing(): void {
        $learner = self::getDataGenerator()->create_user();
        $this->live('Alpha', $learner, ['timestart' => time() - DAYSECS]);

        $this->become($learner);
        $this->assertNotNull(programs::mine(false, time()), 'The control.');
        $this->become(null);
        $this->assertNull(programs::mine(false, time()));
        $this->become(guest_user());
        $this->assertNull(programs::mine(false, time()));
    }

    /**
     * A learner whose only program ended without completion has no card in either list, so muprog's page stands; the
     * same program still open, the control, is a card.
     *
     * @return void
     */
    public function test_a_learner_with_only_a_failed_program_is_answered_nothing(): void {
        global $DB;

        $now = time();
        $learner = self::getDataGenerator()->create_user();
        $program = $this->live('Ended', $learner, ['timestart' => $now - 9 * DAYSECS]);

        $this->become($learner);
        $this->assertNotNull(programs::mine(false, $now), 'The control: open, it is a card.');
        $DB->set_field('tool_muprog_allocation', 'timeend', $now - DAYSECS, ['programid' => $program->id]);
        self::forget();
        $this->assertNull(programs::mine(false, $now));
        $this->assertNull(programs::mine(true, $now));
    }

    /**
     * A program of one attendance item allocated to a user, its allocation's dates then written in place (no sync).
     *
     * @param string $name The program's name.
     * @param \stdClass $user The user.
     * @param array $dates Allocation column => value.
     * @return \stdClass The program.
     */
    private function live(string $name, \stdClass $user, array $dates): \stdClass {
        global $DB;

        $program = $this->shaped($name, [['attendance' => 'Aula']]);
        $allocation = $this->allocate($program, $user);
        foreach ($dates as $column => $value) {
            $DB->set_field('tool_muprog_allocation', $column, $value, ['id' => $allocation->id]);
        }
        return $program;
    }
}
