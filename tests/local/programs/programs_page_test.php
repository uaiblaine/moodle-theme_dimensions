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
 * Theme Dimensions - The program reader's answer for one allocation, the learner's program page's.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\category\fixture;
use theme_dimensions\local\programfixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../category/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/programshapes.php');

/**
 * What {@see programs::page()} answers beside {@see programs::answer()}'s entry for the same program, and to whom.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(programs::class)]
final class programs_page_test extends \advanced_testcase {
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
     * The page's answer is the calendar's entry for the program, plus the top set, the courses, the allocation, the
     * program row and the attendance records; the sets carry their shape and their own completion.
     *
     * @return void
     */
    public function test_the_page_answers_the_calendars_entry_and_more(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $course = $this->course('Ethics');
        $program = $this->shaped('Alpha', [
            ['set' => 'Foundations', 'type' => 'atleast', 'min' => 1, 'children' => [
                ['attendance' => 'Opening'],
                ['attendance' => 'Workshop'],
            ]],
            ['course' => $course],
        ]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);
        $foundations = $DB->get_field('tool_muprog_item', 'id', ['programid' => $program->id, 'fullname' => 'Foundations']);
        $opening = $DB->get_field('tool_muprog_item', 'id', ['programid' => $program->id, 'fullname' => 'Opening']);
        $DB->insert_record('tool_muprog_attendance', (object) [
            'itemid' => $opening,
            'userid' => $learner->id,
            'status' => 1,
            'timeeffective' => time() - HOURSECS,
            'takenby' => get_admin()->id,
        ]);
        $this->complete_item($program, $learner, 'Foundations', time() - HOURSECS);

        $this->become($learner);
        $now = time();
        $page = programs::page((int) $program->id, $now);
        $this->assertNotNull($page);
        $calendar = $this->program_named(programs::answer($this->window(), scope::for_viewer(), $now), 'Alpha');

        $this->assertSame(
            array_merge(array_keys($calendar), ['top', 'courses', 'allocation', 'program', 'attendance', 'hidden']),
            array_keys($page)
        );
        $this->assertSame($calendar['steps'], $page['steps']);
        $this->assertSame($calendar['done'], $page['done']);
        $this->assertSame($calendar['state'], $page['state']);

        $this->assertCount(1, $page['groups']);
        $group = $page['groups'][0];
        $this->assertSame((int) $foundations, (int) $group['id']);
        $this->assertSame(['atleast', 1, 2, true], [$group['type'], $group['min'], $group['total'], $group['completed']]);
        $this->assertSame(['id', 'label', 'depth', 'rule'], array_keys($calendar['groups'][0]), 'The calendar\'s four keys.');

        $this->assertSame(['type' => 'allinorder', 'min' => $page['top']['min'], 'minpoints' => $page['top']['minpoints'],
            'total' => 2, 'printable' => true], $page['top']);
        $this->assertSame([(int) $course->id], array_keys($page['courses']));
        $this->assertSame((int) $learner->id, (int) $page['allocation']->userid);
        $this->assertSame('Alpha', $page['program']->fullname);
        $opening = (int) $opening;
        $workshop = (int) $DB->get_field('tool_muprog_item', 'id', ['programid' => $program->id, 'fullname' => 'Workshop']);
        $this->assertSame([$opening => 1, $workshop => 0], $page['attendance']);
    }

    /**
     * A set whose completion muprog wrote ahead (a delayed completion) is not completed, so not folded, until its time
     * has come; the control is the same set once that time is past.
     *
     * @return void
     */
    public function test_a_sets_delayed_completion_is_not_completed_yet(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [
            ['set' => 'Foundations', 'type' => 'allinanyorder', 'children' => [['attendance' => 'Opening']]],
            ['attendance' => 'Closing'],
        ]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);
        $this->complete_item($program, $learner, 'Foundations', time() + DAYSECS);

        $this->become($learner);
        $page = programs::page((int) $program->id, time());
        $this->assertSame([false], array_column($page['groups'], 'completed'));

        $set = $DB->get_field('tool_muprog_item', 'id', ['programid' => $program->id, 'fullname' => 'Foundations']);
        $DB->set_field('tool_muprog_completion', 'timecompleted', time() - HOURSECS, ['itemid' => $set]);
        $page = programs::page((int) $program->id, time());
        $this->assertSame([true], array_column($page['groups'], 'completed'), 'The control: its time has come.');
    }

    /**
     * The page answers only the session user's own live allocation: a visitor, another user and a program never
     * allocated get null, beside the learner's own answer.
     *
     * @return void
     */
    public function test_the_page_answers_only_the_users_own_allocation(): void {
        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $other = $generator->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);

        $this->become($learner);
        $this->assertNotNull(programs::page((int) $program->id, time()), 'The control.');
        $this->become($other);
        $this->assertNull(programs::page((int) $program->id, time()));
        $this->become(null);
        $this->assertNull(programs::page((int) $program->id, time()));
        $this->become($learner);
        $this->assertNull(programs::page(-1, time()));
    }

    /**
     * A completion set before the start is a period that starts there, as in the calendar's answer, so "See in
     * calendar" goes to the month it ended in; the control is a completion after the start. Audit BUG7-B1.
     *
     * @return void
     */
    public function test_a_completion_before_the_start_starts_the_period(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $allocation = $this->allocate($program, $learner);
        $start = time() + 60 * DAYSECS;
        $DB->set_field('tool_muprog_allocation', 'timestart', $start, ['id' => $allocation->id]);
        $DB->set_field('tool_muprog_allocation', 'timecompleted', $start + DAYSECS, ['id' => $allocation->id]);

        $this->become($learner);
        $page = programs::page((int) $program->id, time());
        $this->assertSame([$start, $start + DAYSECS], [$page['first'], $page['last']], 'The control.');

        $done = time() - 30 * DAYSECS;
        $DB->set_field('tool_muprog_allocation', 'timecompleted', $done, ['id' => $allocation->id]);
        $page = programs::page((int) $program->id, time());
        $this->assertSame([$done, $done], [$page['first'], $page['last']]);
        $calendar = $this->program_named(programs::answer($this->window(), scope::for_viewer(), time()), 'Alpha');
        $this->assertSame([$calendar['first'], $calendar['last']], [$page['first'], $page['last']], 'As the calendar.');
    }

    /**
     * A set inside a set that is complete counts as complete, as its steps are no longer required; the control is the
     * same nested set while the outer one is not complete. Audit BUG7-M4 (3).
     *
     * @return void
     */
    public function test_a_set_inside_a_completed_set_is_completed(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [
            ['set' => 'Outer', 'type' => 'atleast', 'min' => 1, 'children' => [
                ['attendance' => 'Opening'],
                ['set' => 'Inner', 'type' => 'allinanyorder', 'children' => [['attendance' => 'Workshop']]],
            ]],
            ['attendance' => 'Closing'],
        ]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);
        $inner = (int) $DB->get_field('tool_muprog_item', 'id', ['programid' => $program->id, 'fullname' => 'Inner']);

        $this->become($learner);
        $completed = fn(): array => array_column(programs::page((int) $program->id, time())['groups'], 'completed', 'id');
        $this->assertFalse($completed()[$inner], 'The control: the outer set is not complete.');

        $this->complete_item($program, $learner, 'Outer', time() - HOURSECS);
        $this->assertTrue($completed()[$inner]);
    }

    /**
     * A program completed as a whole (an administrator's completion override, with no item completed) completes every
     * set, as it makes every step not required; the control is the same allocation before the override. Audit R8-B4 (1).
     *
     * @return void
     */
    public function test_a_completed_program_completes_every_set(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [
            ['set' => 'Outer', 'type' => 'atleast', 'min' => 1, 'children' => [
                ['attendance' => 'Opening'],
                ['set' => 'Inner', 'type' => 'allinanyorder', 'children' => [['attendance' => 'Workshop']]],
            ]],
            ['attendance' => 'Closing'],
        ]);
        $allocation = $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);
        $sets = $DB->get_records_menu('tool_muprog_item', ['programid' => $program->id], '', 'fullname, id');

        $this->become($learner);
        $completed = fn(): array => array_column(programs::page((int) $program->id, time())['groups'], 'completed', 'id');
        $this->assertSame(
            [(int) $sets['Outer'] => false, (int) $sets['Inner'] => false],
            $completed(),
            'The control: nothing is complete.'
        );

        $DB->set_field('tool_muprog_allocation', 'timecompleted', time() - HOURSECS, ['id' => $allocation->id]);
        self::forget();
        $this->assertSame([(int) $sets['Outer'] => true, (int) $sets['Inner'] => true], $completed());
    }

    /**
     * An item's points are read with the tree, and the items the showcase withholds are counted, never named; the
     * control is the same program with the course visible. Audit BUG7-M4 (1) and (4).
     *
     * @return void
     */
    public function test_points_are_read_and_withheld_items_counted(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $course = $this->course('Secret course');
        $program = $this->shaped('Alpha', [
            ['set' => 'Scored', 'type' => 'minpoints', 'minpoints' => 4, 'children' => [
                ['attendance' => 'Opening'],
                ['course' => $course],
            ]],
        ]);
        $this->item_field($program, 'Opening', 'points', 3);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);

        $this->become($learner);
        $page = programs::page((int) $program->id, time());
        $this->assertSame(0, $page['hidden'], 'The control: every item is drawn.');
        $this->assertSame(3, array_column($page['steps'], 'points', 'name')['Opening']);

        $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
        self::forget();
        $page = programs::page((int) $program->id, time());
        $this->assertSame(1, $page['hidden']);
        $this->assertSame(['Opening'], array_column($page['steps'], 'name'));
        $this->assertStringNotContainsString('Secret course', json_encode(array_diff_key($page, ['program' => 1])));
    }

    /**
     * The page does not depend on the Trails view: the calendar's setting off still answers it.
     *
     * @return void
     */
    public function test_the_page_does_not_ask_the_calendars_setting(): void {
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);
        set_config(programs::SETTING, '0', 'theme_dimensions');

        $this->become($learner);
        $this->assertFalse(programs::offered(), 'Precondition: the Trails view offers no programs.');
        $this->assertNotNull(programs::page((int) $program->id, time()));
    }
}
