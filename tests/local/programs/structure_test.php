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
 * Theme Dimensions - The program tree walk against tool_muprog's own loader.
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
 * The theme walks a program's items itself, because muprog's loader throws on broken data. This holds the walk to the
 * loader on a nested program, so a change of muprog's tree reddens here.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(structure::class)]
final class structure_test extends \advanced_testcase {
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
     * Order, groups, set rules and predecessors of a nested program are the loader's.
     *
     * @return void
     */
    public function test_the_walk_is_muprogs_own_tree(): void {
        global $DB;

        $courses = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $name) {
            $courses[$name] = $this->course($name);
        }
        $program = $this->shaped('Nested', [
            ['course' => $courses['A']],
            ['set' => 'Ordered', 'type' => 'allinorder', 'children' => [
                ['course' => $courses['B']],
                ['set' => 'Choose', 'type' => 'atleast', 'min' => 1, 'children' => [
                    ['course' => $courses['C']],
                    ['attendance' => 'Aula'],
                ]],
                ['attendance' => 'Horas'],
            ]],
            ['set' => 'Any', 'type' => 'allinanyorder', 'children' => [['course' => $courses['D']]]],
            ['set' => 'Points', 'type' => 'minpoints', 'minpoints' => 3, 'children' => [['attendance' => 'Pontos']]],
            ['course' => $courses['E']],
        ]);
        // Moved to the front, so the tree's order is not the order the rows were written in.
        $this->setAdminUser();
        $key = ['programid' => $program->id, 'courseid' => $courses['E']->id];
        $moved = (int) $DB->get_field('tool_muprog_item', 'id', $key, MUST_EXIST);
        $top = \tool_muprog\local\program::load_content((int) $program->id);
        $this->assertTrue($top->move_item($moved, (int) $top->get_id(), 0));
        $this->to_credits($program, 'Horas');

        // The loader asserts nothing about the order of the rows: hand the walk the rows in reverse.
        $records = $DB->get_records('tool_muprog_item', ['programid' => $program->id], 'id DESC');
        $structure = structure::of($records);

        $expected = ['leaves' => [], 'sets' => []];
        $this->loaded(\tool_muprog\local\program::load_content((int) $program->id), [], $expected);

        $leaves = [];
        foreach ($structure->leaves as $leaf) {
            $leaves[] = [$leaf['id'], $leaf['type'], $leaf['courseid'], $leaf['ancestors'], $leaf['previtemid']];
        }
        $this->assertSame($expected['leaves'], $leaves);
        $this->assertCount(8, $leaves);
        $this->assertSame($moved, $leaves[0][0]);

        $sets = [];
        foreach ($structure->sets as $id => $set) {
            $sets[$id] = [$set['name'], $set['type'], $set['children']];
        }
        ksort($sets);
        ksort($expected['sets']);
        $this->assertSame($expected['sets'], $sets);
    }

    /**
     * Walk muprog's loaded tree into the same shape the theme's walk gives.
     *
     * @param \tool_muprog\local\content\item $item The item.
     * @param int[] $ancestors The set ids above it, outermost first.
     * @param array $into The result.
     * @return void
     */
    private function loaded(\tool_muprog\local\content\item $item, array $ancestors, array &$into): void {
        $id = (int) $item->get_id();
        if ($item instanceof \tool_muprog\local\content\set) {
            $children = array_map(static fn($child): int => (int) $child->get_id(), $item->get_children());
            $into['sets'][$id] = [$item instanceof \tool_muprog\local\content\top ? '' : $this->stored_name($id),
                $item->get_sequencetype(), $children];
            foreach ($item->get_children() as $child) {
                $this->loaded($child, array_merge($ancestors, [$id]), $into);
            }
            return;
        }
        $previous = $item->get_previous();
        $into['leaves'][] = [
            $id,
            $item instanceof \tool_muprog\local\content\course ? 'course'
                : ($item instanceof \tool_muprog\local\content\credits ? 'credits' : 'attendance'),
            $item instanceof \tool_muprog\local\content\course ? $item->get_courseid() : 0,
            $ancestors,
            $previous ? (int) $previous->get_id() : 0,
        ];
    }

    /**
     * An item's stored name.
     *
     * @param int $itemid The item.
     * @return string
     */
    private function stored_name(int $itemid): string {
        global $DB;

        return (string) $DB->get_field('tool_muprog_item', 'fullname', ['id' => $itemid], MUST_EXIST);
    }
}
