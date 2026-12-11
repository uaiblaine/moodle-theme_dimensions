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
 * Theme Dimensions - The programs of the calendar's Trails view: what the reader answers, and to whom.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\window;
use theme_dimensions\local\category\fixture;
use theme_dimensions\local\programfixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../category/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/programshapes.php');

/**
 * Who is answered, which programs and steps, and in which state.
 *
 * Every refusal stands beside a control that is answered in the same test. The fixtures are tool_muprog's own
 * (its generator and sync), so the tests skip where it is not installed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(programs::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\theme_dimensions\local\programlock::class)]
final class programs_test extends \advanced_testcase {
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
     * Without tool_muprog, with no live program or with enrol_muprog off, nothing is answered and nothing is read.
     *
     * @return void
     */
    public function test_a_site_without_programs_is_read_nothing(): void {
        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $user);

        $this->assertSame(['Alpha'], $this->names($this->answer($user)));
        $this->assertTrue(programs::available());
        $this->assertFalse(programs::available('tool_muprog\local\no_such_class'));
        $this->assertFalse(programs::available(column: 'no_such_column'));

        // Muprog's own "there are live programs" flag, which its program API keeps.
        set_config('active', 0, 'tool_muprog');
        $this->assert_nothing_and_unread($user);
        set_config('active', 1, 'tool_muprog');
        $this->assertSame(['Alpha'], $this->names($this->answer($user)));

        \core\plugininfo\enrol::enable_plugin('muprog', false);
        $this->assert_nothing_and_unread($user);
    }

    /**
     * Only the current user's allocations: another's never appears, and a scope built for somebody else, a visitor and
     * the guest are answered nothing.
     *
     * @return void
     */
    public function test_only_the_viewers_own_allocations_are_answered(): void {
        global $DB;

        $generator = self::getDataGenerator();
        $ana = $generator->create_user();
        $bia = $generator->create_user();
        $this->allocate($this->shaped('Of Ana', [['attendance' => 'Aula']]), $ana);
        $this->allocate($this->shaped('Of Bia', [['attendance' => 'Aula']]), $bia);

        $this->assertSame(['Of Ana'], $this->names($this->answer($ana)));
        $this->assertSame(['Of Bia'], $this->names($this->answer($bia)));

        // A scope built for Ana, asked while Bia is the current user: neither one's programs.
        $this->become($ana);
        $anascope = scope::for_viewer();
        $this->become($bia);
        $mismatch = programs::answer($this->window(), $anascope, time());
        $this->assertSame([], $mismatch['programs']);
        $this->assertSame([], $mismatch['options']);

        // An administrator without an allocation is shown no program for being able to manage it.
        $this->setAdminUser();
        self::forget();
        $this->assertSame([], programs::answer($this->window(), scope::for_viewer(), time())['programs']);

        // The guest account is refused even holding an allocation row, which no door of muprog's gives it.
        $row = $DB->get_record('tool_muprog_allocation', ['userid' => $ana->id]);
        unset($row->id);
        $row->userid = guest_user()->id;
        $DB->insert_record('tool_muprog_allocation', $row);
        $this->setGuestUser();
        self::forget();
        $this->assertSame([], programs::answer($this->window(), scope::for_viewer(), time())['programs']);
    }

    /**
     * An archived allocation, an archived program and a draft one are not answered, beside a live control.
     *
     * @return void
     */
    public function test_archived_and_draft_are_left_out(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $this->allocate($this->shaped('Live', [['attendance' => 'Aula']]), $user);
        $oldallocation = $this->allocate($this->shaped('Old allocation', [['attendance' => 'Aula']]), $user);
        $oldprogram = $this->shaped('Old program', [['attendance' => 'Aula']]);
        $this->allocate($oldprogram, $user);
        $draft = $this->shaped('Draft', [['attendance' => 'Aula']]);
        $this->allocate($draft, $user);

        $this->assertSame(['Draft', 'Live', 'Old allocation', 'Old program'], $this->sorted($this->answer($user)));

        $DB->set_field('tool_muprog_allocation', 'archived', 1, ['id' => $oldallocation->id]);
        $this->assertSame(['Draft', 'Live', 'Old program'], $this->sorted($this->answer($user)));
        $DB->set_field('tool_muprog_program', 'archived', 1, ['id' => $oldprogram->id]);
        $this->assertSame(['Draft', 'Live'], $this->sorted($this->answer($user)));
        $DB->set_field('tool_muprog_program', 'draft', 1, ['id' => $draft->id]);
        $answer = $this->answer($user);
        $this->assertSame(['Live'], $this->names($answer));
        $this->assertSame(['Live'], array_column($answer['options'], 'name'));
    }

    /**
     * A category narrowing keeps the programs of the category's subtree; a system program shows only unfiltered.
     *
     * @return void
     */
    public function test_a_category_narrowing_admits_the_programs_context(): void {
        $generator = self::getDataGenerator();
        $parent = $generator->create_category(['name' => 'Parent']);
        $child = $generator->create_category(['name' => 'Child', 'parent' => $parent->id]);
        $other = $generator->create_category(['name' => 'Other']);
        $user = $generator->create_user();
        $this->allocate($this->shaped('Site', [['attendance' => 'Aula']]), $user);
        $inchild = ['contextid' => \core\context\coursecat::instance($child->id)->id];
        $this->allocate($this->shaped('In child', [['attendance' => 'Aula']], $inchild), $user);

        $all = $this->answer($user);
        $this->assertSame(['In child', 'Site'], $this->sorted($all));
        $this->assertSame((int) $child->id, $this->program_named($all, 'In child')['categoryid']);
        $this->assertSame(0, $this->program_named($all, 'Site')['categoryid']);

        $this->become($user);
        $narrowed = programs::answer($this->window(), scope::for_viewer((int) $parent->id), time());
        $this->assertSame(['In child'], $this->names($narrowed));
        $this->assertSame(['In child'], array_column($narrowed['options'], 'name'));
        $this->assertSame([], programs::answer($this->window(), scope::for_viewer((int) $other->id), time())['programs']);
    }

    /**
     * The period runs from the allocation's start to its completion, else its end; the picker names a program outside
     * the months asked, the rows do not hold it.
     *
     * @return void
     */
    public function test_a_program_is_a_row_only_where_its_period_meets_the_months(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $start = time() - 400 * DAYSECS;
        $this->allocate($this->shaped('Open ended', [['attendance' => 'Aula']]), $user, ['timestart' => $start]);
        $this->allocate($this->shaped('Ended', [['attendance' => 'Aula']]), $user, [
            'timestart' => $start,
            'timeend' => $start + 30 * DAYSECS,
        ]);
        $done = $this->allocate($this->shaped('Done long ago', [['attendance' => 'Aula']]), $user, ['timestart' => $start]);
        $DB->set_field('tool_muprog_allocation', 'timecompleted', $start + 30 * DAYSECS, ['id' => $done->id]);
        $this->allocate($this->shaped('Far ahead', [['attendance' => 'Aula']]), $user, [
            'timestart' => time() + 400 * DAYSECS,
        ]);

        $answer = $this->answer($user);
        $this->assertSame(['Open ended'], $this->names($answer));
        $this->assertSame(
            ['Done long ago', 'Ended', 'Far ahead', 'Open ended'],
            array_column($answer['options'], 'name')
        );
        $open = $this->program_named($answer, 'Open ended');
        $this->assertSame($start, $open['first']);
        $this->assertSame(0, $open['last']);

        $then = window::whole_months(date('Y-m', $start + 10 * DAYSECS), 1);
        $this->become($user);
        $past = programs::answer($then, scope::for_viewer(), time());
        $this->assertSame(['Done long ago', 'Ended', 'Open ended'], $this->sorted($past));
        $this->assertSame($start + 30 * DAYSECS, $this->program_named($past, 'Done long ago')['last']);
        $this->assertSame($start + 30 * DAYSECS, $this->program_named($past, 'Done long ago')['completed']);
    }

    /**
     * A completion set before the allocation's start (muprog checks neither) makes a period starting at the completion:
     * the program is a row where the completion is, not where the start would be.
     *
     * @return void
     */
    public function test_a_completion_before_the_start_is_where_the_period_begins(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Backwards', [['attendance' => 'Aula']]);
        $this->allocate($program, $user, ['timestart' => time() + 400 * DAYSECS]);
        $control = $this->shaped('Far ahead', [['attendance' => 'Aula']]);
        $this->allocate($control, $user, ['timestart' => time() + 400 * DAYSECS]);
        $completed = time() - 5 * DAYSECS;
        $DB->set_field('tool_muprog_allocation', 'timecompleted', $completed, ['programid' => $program->id]);

        $answer = $this->answer($user);
        $this->assertSame(['Backwards'], $this->names($answer), 'Far ahead is no row: the control.');
        $row = $this->program_named($answer, 'Backwards');
        $this->assertSame($completed, $row['first']);
        $this->assertSame($completed, $row['last']);
    }

    /**
     * A program completed by hand (the allocation's flag, no completion row) leaves no step required and none next.
     *
     * @return void
     */
    public function test_a_program_completed_by_hand_leaves_no_step_required(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $past = time() - 20 * DAYSECS;
        $running = $this->shaped('Running', [['attendance' => 'One'], ['attendance' => 'Two']]);
        $this->allocate($running, $user, ['timestart' => $past]);
        $hand = $this->shaped('By hand', [['attendance' => 'One'], ['attendance' => 'Two']]);
        $this->allocate($hand, $user, ['timestart' => $past]);
        $DB->set_field('tool_muprog_allocation', 'timecompleted', time() - DAYSECS, ['programid' => $hand->id]);

        $answer = $this->answer($user);
        $control = $this->program_named($answer, 'Running')['steps'];
        $this->assertSame([true, false], array_column($control, 'next'), 'Precondition: a running program has a next step.');
        $steps = $this->program_named($answer, 'By hand')['steps'];
        $this->assertSame([states::NOTREQUIRED, states::NOTREQUIRED], array_column($steps, 'state'));
        $this->assertSame([false, false], array_column($steps, 'next'));
    }

    /**
     * A course-scoped "log in as" session is the learner's only inside that course: no programs, the learner's own
     * session has them.
     *
     * @return void
     */
    public function test_a_course_scoped_login_as_session_gets_no_programs(): void {
        $user = self::getDataGenerator()->create_user();
        $this->allocate($this->shaped('Alpha', [['attendance' => 'Aula']]), $user);
        $course = self::getDataGenerator()->create_course();

        $this->assertSame(['Alpha'], $this->names($this->answer($user)), 'The own session: the control.');

        $this->setAdminUser();
        \core\session\manager::loginas((int) $user->id, \context_course::instance($course->id));
        $answer = programs::answer($this->window(), scope::for_viewer(), time());
        $this->assertSame(['truncated' => false, 'options' => [], 'programs' => [], 'courses' => []], $answer);
    }

    /**
     * The showcase's gate decides each course step: hidden and unlisted without a tie are not drawn, an unlisted course
     * locked in the program is, and the counts and positions are over the steps drawn.
     *
     * @return void
     */
    public function test_only_the_courses_the_showcase_admits_are_steps(): void {
        $generator = self::getDataGenerator();
        $user = $generator->create_user();
        $listed = $this->course('Listed');
        $hidden = $this->course('Hidden', ['visible' => 0]);
        $unlisted = $this->course('Unlisted');
        $this->set_course_state((int) $unlisted->id, \local_unlistedcourses\discoverability::STATE_UNLISTED);

        $waiting = $this->shaped('Waiting', [['course' => $listed], ['course' => $hidden], ['course' => $unlisted]]);
        $this->allocate($waiting, $user, ['timestart' => time() + 7 * DAYSECS]);

        $program = $this->program_named($this->answer($user), 'Waiting');
        $this->assertSame(['Listed', 'Unlisted'], array_column($program['steps'], 'name'));
        $this->assertSame([1, 2], array_column($program['steps'], 'position'));
        $this->assertSame([states::LOCKED, states::LOCKED], array_column($program['steps'], 'state'));
        $this->assertArrayHasKey((int) $unlisted->id, $this->answer($user)['courses']);
        $this->assertArrayNotHasKey((int) $hidden->id, $this->answer($user)['courses']);

        // After the allocation ended the unlisted course is no tie of theirs any more.
        $ended = $this->shaped('Ended', [['course' => $listed], ['course' => $unlisted]]);
        $other = $generator->create_user();
        $this->allocate($ended, $other, ['timestart' => time() - 20 * DAYSECS, 'timeend' => time() - DAYSECS]);
        $program = $this->program_named($this->answer($other), 'Ended');
        $this->assertSame(['Listed'], array_column($program['steps'], 'name'));

        // A program with no step left to draw is no row and no picker line.
        $empty = $generator->create_user();
        $this->allocate($this->shaped('Only hidden', [['course' => $hidden]]), $empty);
        $answer = $this->answer($empty);
        $this->assertSame([], $answer['programs']);
        $this->assertSame([], $answer['options']);
    }

    /**
     * A set's rule is printed only while every one of its children is drawn.
     *
     * @return void
     */
    public function test_a_set_with_a_withheld_child_prints_no_rule(): void {
        $user = self::getDataGenerator()->create_user();
        $one = $this->course('One');
        $two = $this->course('Two');
        $hidden = $this->course('Hidden', ['visible' => 0]);
        $program = $this->shaped('Sets', [
            ['set' => 'Whole', 'type' => 'atleast', 'min' => 1, 'children' => [['course' => $one]]],
            ['set' => 'Holed', 'type' => 'atleast', 'min' => 2, 'children' => [['course' => $two], ['course' => $hidden]]],
            ['set' => 'Points', 'type' => 'minpoints', 'minpoints' => 7, 'children' => [['attendance' => 'Aula']]],
        ]);
        $this->allocate($program, $user);

        $groups = $this->program_named($this->answer($user), 'Sets')['groups'];
        $this->assertSame(['Whole', 'Holed', 'Points'], array_column($groups, 'label'));
        $this->assertSame(
            [
                get_string('sequencetype_atleast', 'tool_muprog', (object) ['min' => 1]),
                '',
                get_string('sequencetype_minpoints', 'tool_muprog', (object) ['minpoints' => 7]),
            ],
            array_column($groups, 'rule')
        );
    }

    /**
     * A connector joins a step only to the step it waits on drawn directly above; a set, a step further up and a
     * withheld predecessor are words, the withheld one with no name.
     *
     * @return void
     */
    public function test_only_a_dependency_on_the_step_above_is_a_connector(): void {
        $user = self::getDataGenerator()->create_user();
        $courses = [];
        foreach (['A', 'B', 'C', 'D', 'E', 'G'] as $name) {
            $courses[$name] = $this->course($name);
        }
        $courses['H'] = $this->course('H', ['visible' => 0]);
        $program = $this->shaped('Chain', [
            ['course' => $courses['A']],
            ['set' => 'Pair', 'type' => 'allinanyorder', 'children' => [['course' => $courses['B']], ['course' => $courses['C']]]],
            ['course' => $courses['D']],
            ['course' => $courses['E']],
            ['course' => $courses['H']],
            ['course' => $courses['G']],
        ]);
        $this->allocate($program, $user, ['timestart' => time() + 7 * DAYSECS]);

        $drawn = $this->program_named($this->answer($user), 'Chain');
        $steps = array_column($drawn['steps'], null, 'name');
        $this->assertSame(['A', 'B', 'C', 'D', 'E', 'G'], array_keys($steps));
        $got = [];
        foreach ($steps as $name => $step) {
            $got[$name] = [$step['after'], $step['waits'], $step['waitsname']];
        }
        $this->assertSame([
            'A' => [0, '', ''],
            // The step directly above: a connector, no words.
            'B' => [$steps['A']['id'], '', ''],
            // The same predecessor, further up.
            'C' => [0, 'step', 'A'],
            // A whole set.
            'D' => [0, 'set', 'Pair'],
            'E' => [$steps['D']['id'], '', ''],
            // Its predecessor is withheld: neither its name nor a line to the step above it.
            'G' => [0, 'step', ''],
        ], $got);

        // The same facts as the lock's reason once the allocation has started.
        $this->start_now($program, $user);
        $steps = array_column($this->program_named($this->answer($user), 'Chain')['steps'], null, 'name');
        $this->assertSame(['set', 'Pair'], [$steps['D']['reason'], $steps['D']['reasonname']]);
        $this->assertSame(['step', ''], [$steps['G']['reason'], $steps['G']['reasonname']]);
        $this->assertSame(['step', ''], [$steps['B']['reason'], $steps['B']['reasonname']]);
    }

    /**
     * A set predecessor with no step drawn is not named.
     *
     * @return void
     */
    public function test_a_set_with_no_step_drawn_is_not_named(): void {
        $user = self::getDataGenerator()->create_user();
        $hidden = $this->course('Hidden', ['visible' => 0]);
        $after = $this->course('After');
        $program = $this->shaped('Gone', [
            ['set' => 'Secret set', 'type' => 'allinanyorder', 'children' => [['course' => $hidden]]],
            ['course' => $after],
        ]);
        $this->allocate($program, $user);

        $step = $this->program_named($this->answer($user), 'Gone')['steps'][0];
        $this->assertSame(['step', ''], [$step['waits'], $step['waitsname']]);
        $this->assertSame(['step', ''], [$step['reason'], $step['reasonname']]);
        $this->assertStringNotContainsString('Secret set', json_encode($this->answer($user)['programs']));
    }

    /**
     * A course in two programs is locked in each by that program's own entry and dated by that allocation's start.
     *
     * @return void
     */
    public function test_each_program_reads_its_own_lock_and_date(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $shared = $this->course('Shared');
        $soon = time() + 3 * DAYSECS;
        $later = time() + 9 * DAYSECS;
        $first = $this->shaped('First', [['course' => $shared]]);
        $second = $this->shaped('Second', [['course' => $shared]]);
        $this->allocate($first, $user, ['timestart' => $later]);
        $this->allocate($second, $user, ['timestart' => $soon]);

        $answer = $this->answer($user);
        foreach (['First' => $later, 'Second' => $soon] as $name => $opens) {
            $step = $this->program_named($answer, $name)['steps'][0];
            $this->assertSame([states::LOCKED, 'start', $opens], [$step['state'], $step['reason'], $step['opens']], $name);
        }

        // The first program holds no row for the course any more: the course stays locked, by the second one alone.
        $instance = $DB->get_record('enrol', ['enrol' => 'muprog', 'courseid' => $shared->id, 'customint1' => $first->id]);
        enrol_get_plugin('muprog')->unenrol_user($instance, $user->id);
        $answer = $this->answer($user);
        $this->assertSame(states::UPCOMING, $this->program_named($answer, 'First')['steps'][0]['state']);
        $this->assertSame(states::LOCKED, $this->program_named($answer, 'Second')['steps'][0]['state']);
    }

    /**
     * Another method that lets the viewer in wins over the program's hold: the step is not locked.
     *
     * @return void
     */
    public function test_a_course_open_by_another_method_is_not_locked(): void {
        $generator = self::getDataGenerator();
        $user = $generator->create_user();
        $entered = $this->course('Entered');
        $held = $this->course('Held');
        $program = $this->shaped('Mixed', [['course' => $entered], ['course' => $held]]);
        $this->allocate($program, $user, ['timestart' => time() + 7 * DAYSECS]);
        $generator->enrol_user($user->id, $entered->id, 'student', 'manual');

        $steps = $this->program_named($this->answer($user), 'Mixed')['steps'];
        // Open, but the allocation has not started: nothing is the next step yet.
        $this->assertSame([states::UPCOMING, states::LOCKED], array_column($steps, 'state'));
        $this->assertSame([false, false], array_column($steps, 'next'));
    }

    /**
     * Attendance and credits steps of an allocation not started are locked, and none is the next step.
     *
     * @return void
     */
    public function test_steps_without_a_course_wait_for_the_allocation_to_start(): void {
        $user = self::getDataGenerator()->create_user();
        $opens = time() + 7 * DAYSECS;
        $program = $this->shaped('No courses', [['attendance' => 'Aula'], ['attendance' => 'Horas']], [], 'allinanyorder');
        $this->allocate($program, $user, ['timestart' => $opens]);
        $this->to_credits($program, 'Horas');

        $drawn = $this->program_named($this->answer($user), 'No courses');
        $this->assertSame('future', $drawn['state']);
        $this->assertSame(['attendance', 'credits'], array_column($drawn['steps'], 'type'));
        $this->assertSame(['Aula', 'Horas'], array_column($drawn['steps'], 'name'));
        $this->assertSame([states::LOCKED, states::LOCKED], array_column($drawn['steps'], 'state'));
        $this->assertSame(['start', 'start'], array_column($drawn['steps'], 'reason'));
        $this->assertSame([$opens, $opens], array_column($drawn['steps'], 'opens'));
        $this->assertSame([false, false], array_column($drawn['steps'], 'next'));

        $this->start_now($program, $user);
        $steps = $this->program_named($this->answer($user), 'No courses')['steps'];
        $this->assertSame([states::CURRENT, states::UPCOMING], array_column($steps, 'state'));
        $this->assertSame([true, false], array_column($steps, 'next'));
    }

    /**
     * A step that is not a course waits for the item tool_muprog makes it wait for, read as muprog releases a course
     * step ({@see \tool_muprog\local\allocation::fix_user_enrolments()}: no previous item, or that item's completion in
     * effect): a set not yet complete keeps the step after it locked, every step of it done or not.
     *
     * @return void
     */
    public function test_a_step_without_a_course_waits_for_the_item_before_it(): void {
        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Exam', [
            ['set' => 'Practice set', 'type' => 'allinorder', 'children' => [
                ['attendance' => 'Session one'],
                ['attendance' => 'Session two'],
            ]],
            ['attendance' => 'Exam day'],
        ]);
        $this->allocate($program, $user, ['timestart' => time() - 5 * DAYSECS]);

        $steps = $this->program_named($this->answer($user), 'Exam')['steps'];
        $this->assertSame(['Session one', 'Session two', 'Exam day'], array_column($steps, 'name'));
        $this->assertSame([states::CURRENT, states::LOCKED, states::LOCKED], array_column($steps, 'state'));
        $this->assertSame(['', 'step', 'set'], array_column($steps, 'reason'));
        $this->assertSame('Practice set', $steps[2]['reasonname']);
        $this->assertSame([true, false, false], array_column($steps, 'next'));

        // Both sessions done and the set's own completion not written yet: the exam still waits for the set.
        $this->complete_item($program, $user, 'Session one', time() - 2 * DAYSECS);
        $this->complete_item($program, $user, 'Session two', time() - DAYSECS);
        $steps = $this->program_named($this->answer($user), 'Exam')['steps'];
        $this->assertSame([states::DONE, states::DONE, states::LOCKED], array_column($steps, 'state'));
        $this->assertSame('set', $steps[2]['reason']);

        // A completion recorded for later is not in effect.
        $this->complete_item($program, $user, 'Practice set', time() + DAYSECS);
        $steps = $this->program_named($this->answer($user), 'Exam')['steps'];
        $this->assertSame(states::LOCKED, $steps[2]['state']);

        // The control: the set complete, the exam is the step the learner is on.
        $this->complete_item($program, $user, 'Practice set', time() - HOURSECS);
        $steps = $this->program_named($this->answer($user), 'Exam')['steps'];
        $this->assertSame([states::DONE, states::DONE, states::CURRENT], array_column($steps, 'state'));
        $this->assertSame([false, false, true], array_column($steps, 'next'));
    }

    /**
     * Broken structure does not throw: what the tree does not reach, an unknown type and a missing course are skipped.
     *
     * @return void
     */
    public function test_broken_structure_is_read_as_far_as_the_tree_goes(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $good = $this->course('Good');
        $gone = $this->course('Gone');
        $program = $this->shaped('Broken', [
            ['course' => $good],
            ['course' => $gone],
            ['attendance' => 'Odd type'],
            ['attendance' => 'No course id'],
            ['set' => 'Bad json', 'type' => 'allinorder', 'children' => [['attendance' => 'Under bad json']]],
            ['set' => 'Scalar json', 'type' => 'allinorder', 'children' => [['attendance' => 'Under scalar json']]],
        ]);
        $this->allocate($program, $user);
        $this->assertCount(6, $this->program_named($this->answer($user), 'Broken')['steps']);

        $this->item_field($program, 'Odd type', 'type', 'banana');
        $this->item_field($program, 'No course id', 'type', 'course');
        $this->item_field($program, 'Bad json', 'sequencejson', '{"children": ');
        $this->item_field($program, 'Scalar json', 'sequencejson', '5');
        // An item no set lists, and a list naming an item that does not exist.
        $DB->insert_record('tool_muprog_item', (object) [
            'programid' => $program->id,
            'type' => 'attendance',
            'fullname' => 'Orphan',
            'sequencejson' => '{}',
            'points' => 1,
            'completiondelay' => 0,
        ]);
        $top = $DB->get_record('tool_muprog_item', ['programid' => $program->id, 'topitem' => 1]);
        $sequence = json_decode($top->sequencejson);
        $sequence->children[] = 987654321;
        $DB->set_field('tool_muprog_item', 'sequencejson', json_encode($sequence), ['id' => $top->id]);
        delete_course($gone, false);

        $drawn = $this->program_named($this->answer($user), 'Broken');
        $this->assertSame(['Good'], array_column($drawn['steps'], 'name'));

        // A program with no top item has no tree at all.
        $DB->set_field('tool_muprog_item', 'topitem', null, ['id' => $top->id]);
        $this->assertSame([], $this->answer($user)['programs']);
    }

    /**
     * Done needs a completion row whose time has come; a delayed one is not done yet and says when it will be, is not
     * the step the learner is on, and dates the step after it (audit BUG7-M4).
     *
     * @return void
     */
    public function test_done_needs_a_completion_that_is_in_effect(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $slow = $this->course('Slow');
        $then = $this->course('Then');
        $program = $this->shaped('Delay', [['course' => $slow, 'delay' => DAYSECS], ['course' => $then]]);
        $this->allocate($program, $user);
        $this->complete($slow, $user);

        $drawn = $this->program_named($this->answer($user), 'Delay');
        $steps = $drawn['steps'];
        // Completed and waiting for its delay: nothing left to take, so not the step the learner is on.
        $this->assertSame([states::UPCOMING, states::LOCKED], array_column($steps, 'state'));
        $this->assertSame([false, false], array_column($steps, 'next'));
        $this->assertSame(0, $steps[0]['completed']);
        $this->assertGreaterThan(time(), $steps[0]['pending']);
        $this->assertSame(0, $drawn['done']);
        // The next course opens once that completion takes effect.
        $this->assertSame(['step', $steps[0]['pending']], [$steps[1]['reason'], $steps[1]['opens']]);

        // The delay elapses and the sync has not run yet: done, and the next course still waits for it.
        $item = $steps[0]['id'];
        $when = time() - HOURSECS;
        $DB->set_field('tool_muprog_completion', 'timecompleted', $when, ['itemid' => $item]);
        $drawn = $this->program_named($this->answer($user), 'Delay');
        $steps = $drawn['steps'];
        $this->assertSame([states::DONE, states::LOCKED], array_column($steps, 'state'));
        $this->assertSame([$when, 0], [$steps[0]['completed'], $steps[0]['pending']]);
        $this->assertSame(1, $drawn['done']);
        $this->assertSame('waiting', $steps[1]['reason']);
    }

    /**
     * Words of a dependency are said only of a locked step: a step after a withheld one says it waits while it is
     * locked, and nothing once it is done. Audit R7-B1.
     *
     * @return void
     */
    public function test_only_a_locked_step_says_what_it_waits_on(): void {
        $user = self::getDataGenerator()->create_user();
        $first = $this->course('First');
        $hidden = $this->course('Hidden', ['visible' => 0]);
        $last = $this->course('Last');
        $program = $this->shaped('Chain', [['course' => $first], ['course' => $hidden], ['course' => $last]]);
        $this->allocate($program, $user, ['timestart' => time() - DAYSECS]);

        $steps = array_column($this->program_named($this->answer($user), 'Chain')['steps'], null, 'name');
        $this->assertSame(['First', 'Last'], array_keys($steps));
        $this->assertSame(states::LOCKED, $steps['Last']['state'], 'Precondition: it waits on the withheld course.');
        $this->assertSame(['step', ''], [$steps['Last']['waits'], $steps['Last']['waitsname']], 'The control.');

        $this->complete_item($program, $user, 'Last', time() - HOURSECS);
        $steps = array_column($this->program_named($this->answer($user), 'Chain')['steps'], null, 'name');
        $this->assertSame(states::DONE, $steps['Last']['state']);
        $this->assertSame(['', ''], [$steps['Last']['waits'], $steps['Last']['waitsname']]);
    }

    /**
     * A start that has passed with no sync since: "waiting to be released", not "after the previous step".
     *
     * @return void
     */
    public function test_a_start_the_sync_has_not_seen_is_waiting_for_release(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $course = $this->course('Late sync');
        $program = $this->shaped('Sync', [['course' => $course]]);
        $this->allocate($program, $user, ['timestart' => time() + 7 * DAYSECS]);
        $DB->set_field('tool_muprog_allocation', 'timestart', time() - HOURSECS, ['programid' => $program->id]);
        $enrolments = $DB->get_records('user_enrolments', ['userid' => $user->id], 'id');

        $sink = $this->redirectEvents();
        $step = $this->program_named($this->answer($user), 'Sync')['steps'][0];
        $this->assertSame([states::LOCKED, 'waiting', 0], [$step['state'], $step['reason'], $step['opens']]);
        // Reading releases nothing and records no view.
        $this->assertSame([], $sink->get_events());
        $this->assertEquals($enrolments, $DB->get_records('user_enrolments', ['userid' => $user->id], 'id'));
        $sink->close();
    }

    /**
     * Each program state is the one muprog's own program page says.
     *
     * @return void
     */
    public function test_a_programs_state_is_muprogs_own(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $past = time() - 20 * DAYSECS;
        $cases = [
            'completed' => ['timestart' => $past, 'timeend' => time() - DAYSECS],
            'future' => ['timestart' => time() + 7 * DAYSECS],
            'failed' => ['timestart' => $past, 'timedue' => time() - 2 * DAYSECS, 'timeend' => time() - DAYSECS],
            'overdue' => ['timestart' => $past, 'timedue' => time() - DAYSECS, 'timeend' => time() + 7 * DAYSECS],
            'open' => ['timestart' => $past, 'timedue' => time() + DAYSECS],
        ];
        foreach ($cases as $state => $dates) {
            $allocation = $this->allocate($this->shaped($state, [['attendance' => 'Aula']]), $user, $dates);
            if ($state === 'completed') {
                $DB->set_field('tool_muprog_allocation', 'timecompleted', time() - 2 * DAYSECS, ['id' => $allocation->id]);
            }
        }

        $answer = $this->answer($user, window::whole_months(date('Y-m', $past), 3));
        $this->assertCount(count($cases), $answer['programs']);
        foreach ($answer['programs'] as $drawn) {
            $program = $DB->get_record('tool_muprog_program', ['id' => $drawn['id']]);
            $allocation = $DB->get_record('tool_muprog_allocation', ['programid' => $drawn['id'], 'userid' => $user->id]);
            $this->assertSame($drawn['name'], $drawn['state']);
            $this->assertSame(
                \tool_muprog\local\allocation::get_completion_status_plain($program, $allocation),
                get_string('programstatus_' . $drawn['state'], 'tool_muprog')
            );
        }
        $this->assertSame((int) $cases['open']['timedue'], $this->program_named($answer, 'open')['due']);
    }

    /**
     * The step states on a running program: not required, closed, and late for the next step of an overdue one only.
     *
     * @return void
     */
    public function test_the_states_of_the_steps_left(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $past = time() - 20 * DAYSECS;
        $optional = $this->shaped('Optional', [
            ['set' => 'One of', 'type' => 'atleast', 'min' => 1, 'children' => [
                ['attendance' => 'Chosen'],
                ['attendance' => 'Other'],
            ]],
            ['attendance' => 'Final'],
        ]);
        $this->allocate($optional, $user, ['timestart' => $past]);
        $this->complete_item($optional, $user, 'Chosen', time() - DAYSECS);
        $this->complete_item($optional, $user, 'One of', time() - DAYSECS);
        $steps = $this->program_named($this->answer($user), 'Optional')['steps'];
        $this->assertSame([states::DONE, states::NOTREQUIRED, states::CURRENT], array_column($steps, 'state'));

        $overdue = $this->shaped('Overdue', [['attendance' => 'Next'], ['attendance' => 'Later']], [], 'allinanyorder');
        $this->allocate($overdue, $user, ['timestart' => $past, 'timedue' => time() - DAYSECS]);
        $steps = $this->program_named($this->answer($user), 'Overdue')['steps'];
        $this->assertSame([states::LATE, states::UPCOMING], array_column($steps, 'state'));
        $this->assertSame([true, false], array_column($steps, 'next'));

        $closed = $this->shaped('Closed', [['attendance' => 'Missed'], ['attendance' => 'Kept']], [], 'allinanyorder');
        $this->allocate($closed, $user, ['timestart' => $past, 'timeend' => time() - DAYSECS]);
        $this->complete_item($closed, $user, 'Kept', time() - 2 * DAYSECS);
        $answer = $this->answer($user, window::whole_months(date('Y-m', $past), 3));
        $steps = $this->program_named($answer, 'Closed')['steps'];
        $this->assertSame([states::CLOSED, states::DONE], array_column($steps, 'state'));
        $this->assertSame([false, false], array_column($steps, 'next'));

        // A completion of the program itself makes what is left not required.
        $DB->set_field('tool_muprog_allocation', 'timecompleted', time() - DAYSECS, ['programid' => $optional->id]);
        $top = $DB->get_record('tool_muprog_item', ['programid' => $optional->id, 'topitem' => 1]);
        $allocation = $DB->get_record('tool_muprog_allocation', ['programid' => $optional->id, 'userid' => $user->id]);
        $DB->insert_record('tool_muprog_completion', (object) [
            'itemid' => $top->id,
            'allocationid' => $allocation->id,
            'timecompleted' => time() - DAYSECS,
        ]);
        $steps = $this->program_named($this->answer($user), 'Optional')['steps'];
        $this->assertSame([states::DONE, states::NOTREQUIRED, states::NOTREQUIRED], array_column($steps, 'state'));
    }

    /**
     * A course step has a bar only where its course schedules something inside the allocation, clipped to it.
     *
     * @return void
     */
    public function test_a_steps_bar_is_its_courses_dates_inside_the_allocation(): void {
        $user = self::getDataGenerator()->create_user();
        $start = time() - 10 * DAYSECS;
        $end = time() + 30 * DAYSECS;
        $over = time() - DAYSECS;
        $courses = [
            'Undated' => [$start - 100 * DAYSECS, 0],
            'Ends inside' => [$start - 100 * DAYSECS, $end - 5 * DAYSECS],
            'Starts inside' => [$start + 5 * DAYSECS, 0],
            'Wider' => [$start - DAYSECS, $end + DAYSECS],
            'Before' => [$start - 100 * DAYSECS, $start - DAYSECS],
            'After' => [$end + DAYSECS, 0],
            'Over' => [$start - 100 * DAYSECS, $over],
        ];
        $items = [];
        foreach ($courses as $name => [$coursestart, $courseend]) {
            $items[] = ['course' => $this->course($name, ['startdate' => $coursestart, 'enddate' => $courseend])];
        }
        $items[] = ['attendance' => 'Aula'];
        $program = $this->shaped('Dates', $items, [], 'allinanyorder');
        $this->allocate($program, $user, ['timestart' => $start, 'timeend' => $end]);

        $steps = array_column($this->program_named($this->answer($user), 'Dates')['steps'], null, 'name');
        $bars = array_map(static fn(array $step): array => [$step['start'], $step['end']], $steps);
        $this->assertSame([
            'Undated' => [0, 0],
            'Ends inside' => [$start, $end - 5 * DAYSECS],
            'Starts inside' => [$start + 5 * DAYSECS, $end],
            'Wider' => [$start, $end],
            'Before' => [0, 0],
            'After' => [0, 0],
            'Over' => [$start, $over],
            'Aula' => [0, 0],
        ], $bars);
        // A step whose own bar has ended is late; the first open step before it is still the next one.
        $this->assertSame(states::LATE, $steps['Over']['state']);
        $this->assertSame(states::CURRENT, $steps['Undated']['state']);
        $this->assertSame(states::UPCOMING, $steps['Wider']['state']);
    }

    /**
     * The names leave plain, and nothing is answered beyond these keys: no description, source or points.
     *
     * @return void
     */
    public function test_the_answer_is_plain_names_and_these_keys_alone(): void {
        $user = self::getDataGenerator()->create_user();
        $course = $this->course('Curso <i>um</i> & dois');
        $program = $this->shaped('Programa <b>A</b> & B', [
            ['set' => 'Eletivas & <em>outras</em>', 'type' => 'allinorder', 'children' => [
                ['set' => 'Idiomas', 'type' => 'allinorder', 'children' => [
                    ['course' => $course],
                    ['attendance' => 'Aula <span>3</span> & 4'],
                ]],
            ]],
        ], ['description' => 'Secret description', 'idnumber' => 'SECRET-ID']);
        $this->allocate($program, $user);

        $answer = $this->answer($user);
        $this->assertSame(['truncated', 'options', 'programs', 'courses'], array_keys($answer));
        $drawn = $answer['programs'][0];
        $this->assertSame('Programa A & B', $drawn['name']);
        $this->assertSame(['Programa A & B'], array_column($answer['options'], 'name'));
        $this->assertSame(['id', 'name'], array_keys($answer['options'][0]));
        $this->assertSame(['Curso um & dois', 'Aula 3 & 4'], array_column($drawn['steps'], 'name'));
        $this->assertSame('Eletivas & outras › Idiomas', $drawn['groups'][0]['label']);
        $this->assertSame(2, $drawn['groups'][0]['depth']);
        $this->assertSame(
            ['id', 'name', 'categoryid', 'state', 'first', 'last', 'due', 'completed', 'done', 'truncated', 'groups', 'steps'],
            array_keys($drawn)
        );
        $this->assertSame(['id', 'label', 'depth', 'rule'], array_keys($drawn['groups'][0]));
        $this->assertSame(
            ['id', 'type', 'courseid', 'name', 'position', 'group', 'points', 'start', 'end', 'completed', 'pending',
                'state', 'reason', 'reasonname', 'opens', 'next', 'after', 'waits', 'waitsname'],
            array_keys($drawn['steps'][0])
        );
        $this->assertStringNotContainsString('Secret', json_encode($answer['programs']));
        $this->assertStringNotContainsString('SECRET', json_encode($answer['programs']));
    }

    /**
     * The statements do not grow with the number of programs, sets or steps.
     *
     * @return void
     */
    public function test_programs_and_steps_add_no_statement(): void {
        $generator = self::getDataGenerator();
        $courses = [];
        for ($i = 0; $i < 30; $i++) {
            $courses[] = $this->course('Course ' . $i);
        }
        $few = $generator->create_user();
        $many = $generator->create_user();
        $ahead = ['timestart' => time() + 7 * DAYSECS];
        for ($i = 0; $i < 8; $i++) {
            $half = array_map(static fn(\stdClass $course): array => ['course' => $course], array_slice($courses, 3, 27));
            $items = [
                ['set' => 'Set', 'type' => 'allinorder', 'children' => [['course' => $courses[0]], ['course' => $courses[1]]]],
                ['course' => $courses[2]],
            ];
            $big = $this->shaped('Big ' . $i, array_merge($items, $half));
            $this->allocate($big, $many, $ahead);
            if ($i < 2) {
                $this->allocate($this->shaped('Small ' . $i, $items), $few, $ahead);
            }
        }

        [$smallreads, $small] = $this->reads($few);
        [$bigreads, $big] = $this->reads($many);
        $this->assertSame([2, 3], [count($small['programs']), count($small['programs'][0]['steps'])]);
        $this->assertSame([8, 30], [count($big['programs']), count($big['programs'][0]['steps'])]);
        $this->assertSame($smallreads, $bigreads);

        // An account with no allocation costs the one statement that says so.
        $this->assertSame(1, $this->reads($generator->create_user())[0]);
    }

    /**
     * Twenty programs an answer and sixty steps a program, each saying so when cut.
     *
     * @return void
     */
    public function test_the_answer_is_capped_and_says_so(): void {
        $user = self::getDataGenerator()->create_user();
        $start = time() - 5 * DAYSECS;
        for ($i = 1; $i <= programs::CAP; $i++) {
            $this->allocate($this->shaped(sprintf('P%02d', $i), [['attendance' => 'Aula']]), $user, ['timestart' => $start]);
        }
        $answer = $this->answer($user);
        $this->assertCount(programs::CAP, $answer['programs']);
        $this->assertFalse($answer['truncated']);

        $items = [];
        for ($i = 1; $i <= programs::STEPS; $i++) {
            $items[] = ['attendance' => 'Step ' . $i];
        }
        $long = $this->shaped('A long one', $items, [], 'allinanyorder');
        $this->allocate($long, $user, ['timestart' => $start]);
        $answer = $this->answer($user);
        $this->assertCount(programs::CAP, $answer['programs']);
        $this->assertTrue($answer['truncated']);
        $this->assertCount(programs::CAP + 1, $answer['options']);
        $drawn = $this->program_named($answer, 'A long one');
        $this->assertCount(programs::STEPS, $drawn['steps']);
        $this->assertFalse($drawn['truncated']);

        $top = \tool_muprog\local\program::load_content($long->id);
        $this->setAdminUser();
        $top->append_attendance($top, ['fullname' => 'One more']);
        $drawn = $this->program_named($this->answer($user), 'A long one');
        $this->assertCount(programs::STEPS, $drawn['steps']);
        $this->assertTrue($drawn['truncated']);
        $this->assertNotContains('One more', array_column($drawn['steps'], 'name'));
    }

    /**
     * Nothing is answered and nothing is read for this account.
     *
     * @param \stdClass $user The account.
     * @return void
     */
    private function assert_nothing_and_unread(\stdClass $user): void {
        global $DB;

        $this->become($user);
        $scope = scope::for_viewer();
        $window = $this->window();
        // The settings the availability reads, loaded before the count.
        get_config('tool_muprog', 'active');
        enrol_is_enabled('muprog');
        $before = $DB->perf_get_reads();
        $answer = programs::answer($window, $scope, time());
        $this->assertSame(0, $DB->perf_get_reads() - $before);
        $this->assertSame(['truncated' => false, 'options' => [], 'programs' => [], 'courses' => []], $answer);
    }

    /**
     * The statements one answer costs an account, from a new request's memos, after one warm-up answer.
     *
     * @param \stdClass $user The account.
     * @return array [statements, the answer].
     */
    private function reads(\stdClass $user): array {
        global $DB;

        $this->answer($user);
        $this->become($user);
        $scope = scope::for_viewer();
        $window = $this->window();
        $before = $DB->perf_get_reads();
        $answer = programs::answer($window, $scope, time());
        return [$DB->perf_get_reads() - $before, $answer];
    }
}
