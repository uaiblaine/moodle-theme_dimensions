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
 * Theme Dimensions - Tests for the programs in the Trilhas view's answer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use core_course\customfield\course_handler;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\landing\links;
use theme_dimensions\local\landingfields;
use theme_dimensions\local\programfixture;
use theme_dimensions\local\programs\programs;
use theme_dimensions\local\programs\programshapes;
use theme_dimensions\tests\statement_log;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/../programs/programshapes.php');

/**
 * What the answer says of programs: the row's kind and key, the groups, the connectors and words of a step, the new
 * states and the lock's sentence, the order beside trails, the picker, the program filter and the window and category
 * rules of the reader, entered through {@see trails::answer()}.
 *
 * Every refusal stands beside a control that is answered in the same test. The fixtures are tool_muprog's own (and
 * mod_subcourse's where a trail stands beside a program), so the tests skip where they are not installed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(trails::class)]
final class trails_programs_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget_calendar();
        $this->programs_or_skip();
    }

    /**
     * The answer of the view for an account over the three months around today.
     *
     * @param \stdClass $user The account.
     * @param int $trail One trail to keep.
     * @param int $program One program to keep.
     * @param bool $mine Whether only the account's own trails are kept.
     * @param int|null $category A category to narrow to.
     * @param window|null $window The months, today's three by default.
     * @return array The answer.
     */
    private function view(
        \stdClass $user,
        int $trail = 0,
        int $program = 0,
        bool $mine = false,
        ?int $category = null,
        ?window $window = null
    ): array {
        $this->as_viewer($user);
        return trails::answer(
            $window ?? $this->window(),
            scope::for_viewer($category ?? 0),
            $trail,
            $mine,
            time(),
            trails::MAX_PAGES,
            $program
        );
    }

    /**
     * A trail of one step open now, and the viewer enrolled in it, beside the programs; skips without mod_subcourse.
     *
     * @param string $name The trail's name.
     * @param \stdClass|null $viewer Who is enrolled, if anyone.
     * @return \stdClass The trail course.
     */
    private function trail(string $name, ?\stdClass $viewer = null): \stdClass {
        global $DB;

        if (\core_component::get_component_directory('mod_subcourse') === null) {
            $this->markTestSkipped('mod_subcourse is not installed.');
        }
        $current = $GLOBALS['USER'];
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        $generator = self::getDataGenerator();
        $ref = $generator->create_course([
            'fullname' => $name . ' step',
            'startdate' => time() - 5 * DAYSECS,
            'enddate' => time() + 20 * DAYSECS,
        ]);
        $trail = $generator->create_course(['fullname' => $name]);
        course_handler::create()->instance_form_save((object) [
            'id' => $trail->id,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_TRAIL,
        ]);
        $generator->create_module('subcourse', ['course' => $trail->id, 'refcourse' => $ref->id, 'name' => $name . ' activity']);
        // Open to self enrolment: the view shows a trail to an account with no tie to it only where it may enrol.
        $instance = $DB->get_record('enrol', ['courseid' => $trail->id, 'enrol' => 'self'], '*', MUST_EXIST);
        $DB->set_field('enrol', 'customint6', 1, ['id' => $instance->id]);
        enrol_get_plugin('self')->update_status($instance, ENROL_INSTANCE_ENABLED);
        if ($viewer) {
            $generator->enrol_user($viewer->id, $trail->id);
        }
        $this->setUser($current);
        return $trail;
    }

    /**
     * The program's row of an answer, by its name.
     *
     * @param array $answer The answer.
     * @param string $name The name.
     * @return array The row.
     */
    private function row(array $answer, string $name): array {
        foreach ($answer['trails'] as $row) {
            if ($row['name'] === $name) {
                return $row;
            }
        }
        $this->fail("No row named {$name}.");
    }

    /**
     * A program row says its kind, its own key and the program's page; its steps carry keys, their group's key, the
     * line to the step above and the words of any other dependency; a trail row beside it keeps the trail's shape.
     *
     * @return void
     */
    public function test_a_program_row_carries_kind_key_groups_and_step_keys(): void {
        $user = self::getDataGenerator()->create_user();
        $course = $this->course('Course step');
        $program = $this->shaped('Alpha', [
            ['attendance' => 'Intro'],
            ['set' => 'Electives', 'type' => 'atleast', 'min' => 1, 'children' => [['course' => $course], ['attendance' => 'Lab']]],
            ['attendance' => 'Final'],
        ]);
        $this->allocate($program, $user, ['timestart' => time() - 3 * DAYSECS]);

        $answer = $this->view($user);
        $row = $this->row($answer, 'Alpha');
        $this->assertSame([trails::PROGRAM, 'p' . $program->id], [$row['kind'], $row['key']]);
        $this->assertSame((int) $program->id, $row['id']);
        $this->assertSame(
            (new \core\url('/admin/tool/muprog/my/program.php', ['id' => $program->id]))->out(false),
            $row['url']
        );
        $this->assertTrue($row['enrolled']);
        $this->assertSame('open', $row['status']);
        $this->assertSame([0, 0, false, 0], [$row['due'], $row['completed'], $row['stepstruncated'], $row['done']]);

        $this->assertCount(1, $row['groups']);
        $group = $row['groups'][0];
        $this->assertSame(['Electives', 1], [$group['label'], $group['depth']]);
        $this->assertMatchesRegularExpression('/^g\d+$/', $group['key']);
        $this->assertNotSame('', $group['rule']);

        $steps = array_column($row['steps'], null, 'name');
        $this->assertSame(['Intro', 'Course step', 'Lab', 'Final'], array_keys($steps));
        foreach ($row['steps'] as $step) {
            $this->assertMatchesRegularExpression('/^i\d+$/', $step['key']);
            $this->assertSame(0, $step['cmid']);
        }
        $this->assertSame(['attendance', 'course', 'attendance'], [
            $steps['Intro']['type'],
            $steps['Course step']['type'],
            $steps['Lab']['type'],
        ]);
        $this->assertSame(['', $group['key'], $group['key'], ''], [
            $steps['Intro']['group'],
            $steps['Course step']['group'],
            $steps['Lab']['group'],
            $steps['Final']['group'],
        ]);
        // Intro has nothing above it; a step that is not an attendance or credits one names its course.
        $this->assertSame('', $steps['Intro']['after']);
        $this->assertSame(0, $steps['Intro']['courseid']);
        $this->assertSame('', $steps['Intro']['url']);
        $this->assertSame('', $steps['Intro']['image']);
        $this->assertSame(
            [(int) $course->id, 'Course step'],
            [$steps['Course step']['courseid'], $steps['Course step']['coursename']]
        );
        $this->assertSame(links::page((int) $course->id)->out(false), $steps['Course step']['url']);
        // Lab, in a set of any order after Intro, waits for Intro as muprog makes it wait: locked, after the step.
        $this->assertSame(['current', 'locked'], [$steps['Intro']['state'], $steps['Lab']['state']]);
        $this->assertSame(get_string('calendar_programreason_step', 'theme_dimensions'), $steps['Lab']['reason']);
        $this->assertTrue($steps['Intro']['next']);
        $this->assertFalse($steps['Lab']['next']);
        // What waits on the set is told in words, never drawn as a line to a step.
        $final = $steps['Final'];
        $this->assertSame(['set', 'Electives', ''], [$final['waits'], $final['waitsname'], $final['after']]);
    }

    /**
     * A step that waits on the step drawn directly above it is joined to it by that step's key, and says no words.
     *
     * @return void
     */
    public function test_a_step_waiting_on_the_step_above_names_it(): void {
        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Chain', [['attendance' => 'One'], ['attendance' => 'Two'], ['attendance' => 'Three']]);
        $this->allocate($program, $user, ['timestart' => time() - DAYSECS]);

        $steps = $this->row($this->view($user), 'Chain')['steps'];
        $this->assertSame(['One', 'Two', 'Three'], array_column($steps, 'name'));
        $this->assertSame('', $steps[0]['after']);
        $this->assertSame($steps[0]['key'], $steps[1]['after'], 'Two is drawn after One.');
        $this->assertSame($steps[1]['key'], $steps[2]['after'], 'Three is drawn after Two.');
        $this->assertSame(['', ''], [$steps[1]['waits'], $steps[1]['waitsname']], 'A line says it; no words.');
    }

    /**
     * Every key of every row of an answer is unique, equal numeric ids of a trail and a program included, and the
     * picker carries the same keys.
     *
     * @return void
     */
    public function test_a_trail_and_a_program_with_equal_ids_have_distinct_keys(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $trail = $this->trail('Trilha', $user);
        $program = $this->shaped('Programa', [['attendance' => 'Aula']]);
        $this->allocate($program, $user, ['timestart' => time() - DAYSECS]);
        // Make the two ids equal: the program table is its own sequence.
        if ((int) $program->id !== (int) $trail->id) {
            $DB->set_field('tool_muprog_program', 'id', (int) $trail->id, ['id' => $program->id]);
            $DB->set_field('tool_muprog_item', 'programid', (int) $trail->id, ['programid' => $program->id]);
            $DB->set_field('tool_muprog_allocation', 'programid', (int) $trail->id, ['programid' => $program->id]);
            $DB->set_field('tool_muprog_source', 'programid', (int) $trail->id, ['programid' => $program->id]);
        }

        $answer = $this->view($user);
        $this->assertSame(['Programa', 'Trilha'], $this->sorted_names($answer), 'Both are rows.');
        $ids = array_column($answer['trails'], 'id');
        $this->assertSame($ids[0], $ids[1], 'Control: the numeric ids are equal.');
        $keys = array_column($answer['trails'], 'key');
        sort($keys);
        $this->assertSame(['p' . $trail->id, 't' . $trail->id], $keys);
        $this->assertCount(2, array_unique(array_column($answer['options'], 'key')));
        $stepkeys = [];
        foreach ($answer['trails'] as $row) {
            $stepkeys = array_merge($stepkeys, array_column($row['steps'], 'key'));
        }
        $this->assertSame($stepkeys, array_values(array_unique($stepkeys)));
    }

    /**
     * Programs and trails sort together by first date, then name, then kind (the trail first) and id.
     *
     * @return void
     */
    public function test_trails_and_programs_sort_together(): void {
        $user = self::getDataGenerator()->create_user();
        $this->trail('Same', $user);
        $first = (int) $this->row($this->view($user), 'Same')['first'];
        $this->assertGreaterThan(0, $first, 'Precondition: the trail has a start.');
        $this->allocate($this->shaped('Same', [['attendance' => 'Aula']]), $user, ['timestart' => $first]);
        $this->allocate($this->shaped('Earlier', [['attendance' => 'Aula']]), $user, ['timestart' => $first - 4 * DAYSECS]);
        $this->allocate($this->shaped('Zeta', [['attendance' => 'Aula']]), $user, ['timestart' => $first]);
        $this->allocate($this->shaped('Alpha', [['attendance' => 'Aula']]), $user, ['timestart' => $first]);

        $answer = $this->view($user);
        $this->assertSame(
            ['program:Earlier', 'program:Alpha', 'trail:Same', 'program:Same', 'program:Zeta'],
            array_map(static fn(array $row): string => $row['kind'] . ':' . $row['name'], $answer['trails']),
            'By first date, then name, then the trail before the program.'
        );
        // The picker is trails first, then programs, each by name.
        $this->assertSame(
            [['trail', 'Same'], ['program', 'Alpha'], ['program', 'Earlier'], ['program', 'Same'], ['program', 'Zeta']],
            array_map(static fn(array $option): array => [$option['kind'], $option['name']], $answer['options'])
        );
    }

    /**
     * The program asked for is the only row, narrowed BEFORE the cap of the reader: a program past the 20th can be
     * asked for; the picker still names every trail and program, and the trail alone narrows programs the same way.
     *
     * @return void
     */
    public function test_a_program_asked_for_is_narrowed_before_the_cap(): void {
        $user = self::getDataGenerator()->create_user();
        $start = time() - 5 * DAYSECS;
        $last = null;
        for ($i = 1; $i <= programs::CAP + 1; $i++) {
            $last = $this->shaped(sprintf('P%02d', $i), [['attendance' => 'Aula']]);
            $this->allocate($last, $user, ['timestart' => $start]);
        }
        $trail = $this->trail('Trilha', $user);

        $all = $this->view($user);
        $this->assertTrue($all['truncated']);
        $this->assertNotContains('P21', array_column($all['trails'], 'name'), 'Control: the 21st is past the cap.');
        $this->assertCount(programs::CAP + 1 + 1, $all['options']);

        $one = $this->view($user, 0, (int) $last->id);
        $this->assertSame(['P21'], array_column($one['trails'], 'name'));
        $this->assertFalse($one['truncated']);
        $this->assertCount(programs::CAP + 1 + 1, $one['options'], 'The picker keeps every choice.');
        $this->assertContains('t' . $trail->id, array_column($one['options'], 'key'));

        // A trail asked for keeps no program row, and the picker keeps the programs.
        $trailonly = $this->view($user, (int) $trail->id);
        $this->assertSame(['Trilha'], array_column($trailonly['trails'], 'name'));
        $this->assertCount(programs::CAP + 1 + 1, $trailonly['options']);
    }

    /**
     * "Only mine" keeps every program, since each is the viewer's own, and the trails they are not enrolled in go.
     *
     * @return void
     */
    public function test_only_mine_keeps_every_program(): void {
        $user = self::getDataGenerator()->create_user();
        $this->trail('Not mine');
        $this->allocate($this->shaped('Mine', [['attendance' => 'Aula']]), $user, ['timestart' => time() - DAYSECS]);
        $all = $this->view($user);
        $this->assertContains('Not mine', array_column($all['trails'], 'name'), 'Control: the open trail is listed.');
        $mine = $this->view($user, 0, 0, true);
        $this->assertSame(['Mine'], array_column($mine['trails'], 'name'));
    }

    /**
     * The picker names no program the rows' rule refuses: another account's, an archived or draft one and a program
     * with no step the account may be shown never appear, beside the control that does.
     *
     * @return void
     */
    public function test_the_picker_names_no_program_the_rows_rule_refuses(): void {
        global $DB;

        $generator = self::getDataGenerator();
        $user = $generator->create_user();
        $other = $generator->create_user();
        $hidden = $this->course('Hidden', ['visible' => 0]);
        $this->allocate($this->shaped('Own', [['attendance' => 'Aula']]), $user, ['timestart' => time() - DAYSECS]);
        $this->allocate($this->shaped('Theirs', [['attendance' => 'Aula']]), $other, ['timestart' => time() - DAYSECS]);
        $archived = $this->shaped('Archived', [['attendance' => 'Aula']]);
        $this->allocate($archived, $user);
        $draft = $this->shaped('Draft', [['attendance' => 'Aula']]);
        $this->allocate($draft, $user);
        $this->allocate($this->shaped('Only hidden', [['course' => $hidden]]), $user);
        $DB->set_field('tool_muprog_program', 'archived', 1, ['id' => $archived->id]);
        $DB->set_field('tool_muprog_program', 'draft', 1, ['id' => $draft->id]);

        $answer = $this->view($user);
        $this->assertSame(['Own'], array_column($answer['options'], 'name'));
        $this->assertSame(['Own'], array_column($answer['trails'], 'name'));
        // Every option of kind program is a row the same rule gives somewhere in time.
        $wide = window::whole_months(date('Y-m', time() - 30 * DAYSECS), 3);
        $this->assertSame(
            array_column($this->view($user, 0, 0, false, null, $wide)['trails'], 'key'),
            array_column($answer['options'], 'key')
        );
    }

    /**
     * The window rule (D7): a completed program ends at its completion and leaves the later months, an ended
     * allocation ends at its end, an open one runs on; the picker names all three whatever the months.
     *
     * @return void
     */
    public function test_the_window_rule_of_completed_ended_and_open_programs(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $start = time() - 120 * DAYSECS;
        $this->allocate($this->shaped('Open', [['attendance' => 'Aula']]), $user, ['timestart' => $start]);
        $this->allocate($this->shaped('Ended', [['attendance' => 'Aula']]), $user, [
            'timestart' => $start,
            'timeend' => $start + 20 * DAYSECS,
        ]);
        $done = $this->allocate($this->shaped('Completed', [['attendance' => 'Aula']]), $user, ['timestart' => $start]);
        $DB->set_field('tool_muprog_allocation', 'timecompleted', $start + 20 * DAYSECS, ['id' => $done->id]);

        $now = $this->view($user);
        $this->assertSame(['Open'], array_column($now['trails'], 'name'));
        $this->assertSame(['Completed', 'Ended', 'Open'], array_column($now['options'], 'name'));

        $then = window::whole_months(date('Y-m', $start + 10 * DAYSECS), 1);
        $past = $this->view($user, 0, 0, false, null, $then);
        $this->assertSame(['Completed', 'Ended', 'Open'], $this->sorted_names($past));
        $row = $this->row($past, 'Completed');
        $this->assertSame([$start + 20 * DAYSECS, 'completed'], [$row['last'], $row['status']]);
        $this->assertSame($start + 20 * DAYSECS, $row['completed']);
        $this->assertSame(0, $this->row($past, 'Open')['last']);
    }

    /**
     * The names of the rows of an answer, sorted.
     *
     * @param array $answer The answer.
     * @return string[]
     */
    private function sorted_names(array $answer): array {
        $names = array_column($answer['trails'], 'name');
        sort($names);
        return $names;
    }

    /**
     * The category narrowing (D8) keeps the program whose context is inside the category's subtree, drops a system
     * program, and the picker follows; a category the program's step courses sit in is no match.
     *
     * @return void
     */
    public function test_the_category_narrowing_admits_the_programs_context(): void {
        $generator = self::getDataGenerator();
        $parent = $generator->create_category(['name' => 'Parent']);
        $child = $generator->create_category(['name' => 'Child', 'parent' => $parent->id]);
        $other = $generator->create_category(['name' => 'Other']);
        $user = $generator->create_user();
        $course = $this->course('In other', ['category' => $other->id]);
        $this->allocate($this->shaped('System', [['attendance' => 'Aula']]), $user, ['timestart' => time() - DAYSECS]);
        $inchild = ['contextid' => \core\context\coursecat::instance($child->id)->id];
        $this->allocate($this->shaped('In child', [['course' => $course]], $inchild), $user, ['timestart' => time() - DAYSECS]);

        $all = $this->view($user);
        $this->assertSame(['In child', 'System'], $this->sorted_names($all));
        $this->assertSame((int) $child->id, $this->row($all, 'In child')['categoryid']);
        $this->assertSame(0, $this->row($all, 'System')['categoryid']);

        $narrowed = $this->view($user, 0, 0, false, (int) $parent->id);
        $this->assertSame(['In child'], array_column($narrowed['trails'], 'name'));
        $this->assertSame(['In child'], array_column($narrowed['options'], 'name'));
        $this->assertContains((int) $child->id, array_column($narrowed['categories'], 'id'));
        // The program's step course sits in another category: no match through it.
        $this->assertSame([], $this->view($user, 0, 0, false, (int) $other->id)['trails']);
    }

    /**
     * The new states reach the wire as words: a step of an allocation not started says when it opens, and a step the
     * sync has not released says it is waiting; the lock's sentence is the viewer's language, plain.
     *
     * @return void
     */
    public function test_a_locked_step_carries_the_sentence_of_its_reason(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $opens = time() + 7 * DAYSECS;
        $this->allocate($this->shaped('Later', [['attendance' => 'Aula']]), $user, ['timestart' => $opens]);
        $course = $this->course('Late sync');
        $sync = $this->shaped('Sync', [['course' => $course]]);
        $this->allocate($sync, $user, ['timestart' => $opens]);
        $DB->set_field('tool_muprog_allocation', 'timestart', time() - HOURSECS, ['programid' => $sync->id]);

        $wide = window::whole_months(date('Y-m'), 3);
        $answer = $this->view($user, 0, 0, false, null, $wide);
        $later = $this->row($answer, 'Later')['steps'][0];
        $this->assertSame('locked', $later['state']);
        $this->assertSame(
            get_string(
                'calendar_programreason_start',
                'theme_dimensions',
                userdate($opens, get_string('strftimedatefullshort', 'langconfig'))
            ),
            $later['reason']
        );
        $waiting = $this->row($answer, 'Sync')['steps'][0];
        $this->assertSame(['locked', get_string('calendar_programreason_waiting', 'theme_dimensions')], [
            $waiting['state'],
            $waiting['reason'],
        ]);
        // A step that is not locked has no sentence.
        $this->start_now($sync, $user);
        $this->allocate($this->shaped('Open', [['attendance' => 'Aula']]), $user, ['timestart' => time() - DAYSECS]);
        $this->assertSame('', $this->row($this->view($user), 'Open')['steps'][0]['reason']);
    }

    /**
     * A step after one whose completion waits for its delay says the date it opens, as the program page does, and
     * names the previous step while that one is not complete. Audit R7 (BUG7-M4, the trails' twin).
     *
     * @return void
     */
    public function test_a_step_after_a_pending_completion_says_when_it_opens(): void {
        $user = self::getDataGenerator()->create_user();
        $slow = $this->course('Slow');
        $then = $this->course('Then');
        $program = $this->shaped('Delay', [['course' => $slow, 'delay' => DAYSECS], ['course' => $then]]);
        $this->allocate($program, $user, ['timestart' => time() - DAYSECS]);

        $second = fn(): array => array_column($this->row($this->view($user), 'Delay')['steps'], null, 'name')['Then'];
        $this->assertSame(
            ['locked', get_string('calendar_programreason_step', 'theme_dimensions')],
            [$second()['state'], $second()['reason']],
            'The control: the previous step is not complete.'
        );

        $this->complete($slow, $user);
        $this->as_viewer($user);
        $pending = (int) programs::page((int) $program->id, time())['steps'][0]['pending'];
        $this->assertGreaterThan(time(), $pending);
        $this->assertSame(
            ['locked', get_string(
                'calendar_programreason_start',
                'theme_dimensions',
                userdate($pending, get_string('strftimedatefullshort', 'langconfig'))
            )],
            [$second()['state'], $second()['reason']]
        );
    }

    /**
     * The step states the study adds, notrequired and closed, are on the wire as the reader decides them.
     *
     * @return void
     */
    public function test_the_two_new_states_reach_the_wire(): void {
        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Choice', [
            ['set' => 'Pick one', 'type' => 'atleast', 'min' => 1, 'children' => [['attendance' => 'A'], ['attendance' => 'B']]],
        ]);
        $this->allocate($program, $user, ['timestart' => time() - 10 * DAYSECS]);
        $this->complete_item($program, $user, 'A', time() - DAYSECS);
        $steps = array_column($this->row($this->view($user), 'Choice')['steps'], 'state', 'name');
        $this->assertSame(['done', 'done'], [$steps['A'], 'done'], 'Control: the first is done.');
        // The set's own completion makes the one left unneeded only once it is recorded for the set.
        $setitem = $GLOBALS['DB']->get_record('tool_muprog_item', ['programid' => $program->id, 'fullname' => 'Pick one'], 'id');
        $this->complete_item($program, $user, 'Pick one', time() - DAYSECS);
        $this->assertSame((int) $setitem->id > 0, true);
        $steps = array_column($this->row($this->view($user), 'Choice')['steps'], 'state', 'name');
        $this->assertSame('notrequired', $steps['B']);

        $ended = $this->shaped('Ended', [['attendance' => 'Aula']]);
        $this->allocate($ended, $user, ['timestart' => time() - 10 * DAYSECS, 'timeend' => time() - DAYSECS]);
        $window = window::whole_months(date('Y-m', time() - 5 * DAYSECS), 1);
        $this->assertSame('closed', $this->row($this->view($user, 0, 0, false, null, $window), 'Ended')['steps'][0]['state']);
    }

    /**
     * A site without programs, with the switch off or enrol_muprog off, answers the trails alone and the program
     * filter answers nothing; the control is the same request with programs on.
     *
     * @return void
     */
    public function test_a_site_that_offers_no_programs_answers_trails_alone(): void {
        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $user, ['timestart' => time() - DAYSECS]);
        $this->assertSame(['Alpha'], array_column($this->view($user, 0, (int) $program->id)['trails'], 'name'));

        set_config(programs::SETTING, '0', 'theme_dimensions');
        $off = $this->view($user, 0, (int) $program->id);
        $this->assertSame([], $off['trails']);
        $this->assertSame([], $off['options']);
        set_config(programs::SETTING, '1', 'theme_dimensions');

        \core\plugininfo\enrol::enable_plugin('muprog', false);
        $this->assertSame([], $this->view($user)['trails']);
    }

    /**
     * A course-scoped "log in as" session is the learner's only inside that course: the Trails answer holds no row
     * and no option, the learner's own session holds the program and the trail.
     *
     * The trail is the case the confined scope cannot drop: its candidates are read by category, not from the scope's
     * calendar courses, so the answer's own refusal is the only thing that empties it.
     *
     * @return void
     */
    public function test_a_course_scoped_login_as_session_gets_no_rows(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $user, ['timestart' => time() - DAYSECS]);
        $beta = $this->trail('Beta', $user);

        $own = $this->view($user);
        $this->assertEqualsCanonicalizing(['Alpha', 'Beta'], array_column($own['trails'], 'name'), 'The own session: the control.');
        $this->assertContains('Beta', array_column($own['options'], 'name'), 'The own session offers the trail too.');

        $this->setAdminUser();
        \core\session\manager::loginas((int) $user->id, \context_course::instance($beta->id));
        $this->assertSame((int) $beta->id, scope::loginas_course(), 'The precondition: the session is confined to a course.');
        // Core already refuses every context outside the session's course, the showcase's category admission included,
        // so the rows would be empty anyway: the guard's own promise is that the session is answered before any read.
        $scope = scope::for_viewer();
        $window = $this->window();
        $reads = $DB->perf_get_reads();
        $answer = trails::answer($window, $scope, 0, false, time());
        $this->assertSame($reads, $DB->perf_get_reads(), 'The confined session is answered without a statement.');
        $this->assertSame([], $answer['trails']);
        $this->assertSame([], $answer['options']);
        $this->assertFalse($answer['truncated']);
    }

    /**
     * An answer holding a trail and a program works out the account's categories once, and so does the page's question.
     *
     * @return void
     */
    public function test_a_trail_and_a_program_share_one_scope(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/tests/fixtures/statement_log.php');
        $user = self::getDataGenerator()->create_user();
        $trail = $this->trail('Beta', $user);
        $program = $this->shaped('Alpha', [['course' => $this->course('Course step')]]);
        $this->allocate($program, $user, ['timestart' => time() - DAYSECS]);

        $answer = [];
        $log = statement_log::of(function () use ($user, &$answer): void {
            $answer = $this->view($user);
        });
        $this->assertEqualsCanonicalizing(
            [trails::TRAIL, trails::PROGRAM],
            array_column($answer['trails'], 'kind'),
            'Precondition: both sides judged a course.'
        );
        $this->assertSame(1, substr_count($log, statement_log::SCOPE));

        $this->as_viewer($user);
        $offered = false;
        $log = statement_log::of(static function () use ($trail, &$offered): void {
            $offered = trails::offers((int) $trail->id);
        });
        $this->assertTrue($offered);
        $this->assertSame(1, substr_count($log, statement_log::SCOPE));
    }
}
