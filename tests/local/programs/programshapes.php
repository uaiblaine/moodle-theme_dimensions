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
 * Theme Dimensions - Shared helpers of the program reader's tests
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\window;

/**
 * Nested programs through tool_muprog's content API, and the reader asked as one account.
 *
 * Not a test case (no _test suffix, so PHPUnit never collects it). Needs the category fixture's become() and the
 * program fixture beside it. A shape is a list of items, each ['course' => record, 'delay' => seconds],
 * ['attendance' => name] or ['set' => name, 'type' => sequence type, 'min' => int, 'minpoints' => int,
 * 'children' => shape].
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait programshapes {
    /**
     * A course with completion enabled, which a program item needs.
     *
     * @param string $name Its full name.
     * @param array $record Extra course fields.
     * @return \stdClass The course.
     */
    protected function course(string $name, array $record = []): \stdClass {
        return $this->getDataGenerator()->create_course($record + ['fullname' => $name, 'enablecompletion' => 1]);
    }

    /**
     * A program of this shape, with a manual source.
     *
     * @param string $name The program's full name.
     * @param array $shape The items of the top set.
     * @param array $record Extra program fields.
     * @param string $type The top set's sequence type.
     * @return \stdClass The program record.
     */
    protected function shaped(string $name, array $shape, array $record = [], string $type = 'allinorder'): \stdClass {
        $current = $GLOBALS['USER'];
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('tool_muprog');
        $program = $generator->create_program($record + ['fullname' => $name, 'sources' => ['manual' => []]]);
        $top = \tool_muprog\local\program::load_content($program->id);
        $top->update_set($top, ['fullname' => '', 'sequencetype' => $type]);
        $this->fill((int) $program->id, 0, $shape);
        $this->setUser($current);
        return $program;
    }

    /**
     * Append a shape's items to one set of a program.
     *
     * @param int $programid The program.
     * @param int $parentid The set to fill, 0 for the top.
     * @param array $shape The items.
     * @return void
     */
    private function fill(int $programid, int $parentid, array $shape): void {
        foreach ($shape as $item) {
            $top = \tool_muprog\local\program::load_content($programid);
            $parent = $parentid ? $top->find_item($parentid) : $top;
            if (isset($item['course'])) {
                $top->append_course($parent, (int) $item['course']->id, ['completiondelay' => $item['delay'] ?? 0]);
            } else if (isset($item['attendance'])) {
                $top->append_attendance($parent, ['fullname' => $item['attendance']]);
            } else {
                $added = $top->append_set($parent, [
                    'fullname' => $item['set'],
                    'sequencetype' => $item['type'],
                    'minprerequisites' => $item['min'] ?? 1,
                    'minpoints' => $item['minpoints'] ?? 1,
                ]);
                $this->fill($programid, (int) $added->get_id(), $item['children']);
            }
        }
    }

    /**
     * Change one column of the item of this name.
     *
     * @param \stdClass $program The program.
     * @param string $name The item's stored name.
     * @param string $field The column.
     * @param mixed $value The value.
     * @return void
     */
    protected function item_field(\stdClass $program, string $name, string $field, mixed $value): void {
        global $DB;

        $item = $DB->get_record('tool_muprog_item', ['programid' => $program->id, 'fullname' => $name], 'id', MUST_EXIST);
        $DB->set_field('tool_muprog_item', $field, $value, ['id' => $item->id]);
    }

    /**
     * Turn an attendance item into a credits one, which needs tool_mutrain's framework.
     *
     * Written in place and LAST: muprog's content API and sync read tool_mutrain's tables once a credits item is
     * there, so nothing of theirs may run after this.
     *
     * @param \stdClass $program The program.
     * @param string $name The item's stored name.
     * @return void
     */
    protected function to_credits(\stdClass $program, string $name): void {
        $this->item_field($program, $name, 'creditframeworkid', 1);
        $this->item_field($program, $name, 'type', 'credits');
    }

    /**
     * Record an item's completion for an allocation, at a chosen time.
     *
     * @param \stdClass $program The program.
     * @param \stdClass $user The allocated user.
     * @param string $name The item's stored name.
     * @param int $when The completion time.
     * @return void
     */
    protected function complete_item(\stdClass $program, \stdClass $user, string $name, int $when): void {
        global $DB;

        $item = $DB->get_record('tool_muprog_item', ['programid' => $program->id, 'fullname' => $name], 'id', MUST_EXIST);
        $key = ['programid' => $program->id, 'userid' => $user->id];
        $allocation = $DB->get_record('tool_muprog_allocation', $key, 'id', MUST_EXIST);
        $key = ['itemid' => $item->id, 'allocationid' => $allocation->id];
        if ($DB->record_exists('tool_muprog_completion', $key)) {
            $DB->set_field('tool_muprog_completion', 'timecompleted', $when, $key);
        } else {
            $DB->insert_record('tool_muprog_completion', (object) ($key + ['timecompleted' => $when]));
        }
    }

    /**
     * Move an allocation's start into the past, with no sync: the dates change and no enrolment does.
     *
     * @param \stdClass $program The program.
     * @param \stdClass $user The allocated user.
     * @return void
     */
    protected function start_now(\stdClass $program, \stdClass $user): void {
        global $DB;

        $key = ['programid' => $program->id, 'userid' => $user->id];
        $DB->set_field('tool_muprog_allocation', 'timestart', time() - HOURSECS, $key);
    }

    /**
     * The three months around today.
     *
     * @return window
     */
    protected function window(): window {
        return window::whole_months(date('Y-m', strtotime('first day of previous month')), 3);
    }

    /**
     * The reader's answer for an account, from a new request's memos.
     *
     * @param \stdClass $user The account.
     * @param window|null $window The months, today's three by default.
     * @return array The answer of {@see programs::answer()}.
     */
    protected function answer(\stdClass $user, ?window $window = null): array {
        $this->become($user);
        return programs::answer($window ?? $this->window(), scope::for_viewer(), time());
    }

    /**
     * The programs' names, in the answer's order.
     *
     * @param array $answer The answer.
     * @return string[]
     */
    protected function names(array $answer): array {
        return array_column($answer['programs'], 'name');
    }

    /**
     * The programs' names, sorted.
     *
     * @param array $answer The answer.
     * @return string[]
     */
    protected function sorted(array $answer): array {
        $names = $this->names($answer);
        sort($names);
        return $names;
    }

    /**
     * The program of this name in the answer.
     *
     * @param array $answer The answer.
     * @param string $name The name.
     * @return array
     */
    protected function program_named(array $answer, string $name): array {
        $programs = array_column($answer['programs'], null, 'name');
        $this->assertArrayHasKey($name, $programs);
        return $programs[$name];
    }
}
