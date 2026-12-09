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
 * Theme Dimensions - What the program tree walk leaves out. Hand-made rows, so it runs on every site.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

/**
 * Broken item rows are left out, one by one, beside a step that stays.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(structure::class)]
final class structure_skips_test extends \basic_testcase {
    /**
     * A listed id with no row, an unknown type, a course item without a course, a repeat, a loop and an unlisted item.
     *
     * @return void
     */
    public function test_what_the_walk_does_not_understand_is_left_out(): void {
        $structure = structure::of([
            $this->item(1, 'top', ['type' => 'allinorder', 'children' => [2, 99, 3, 4, 2, 5]], ['topitem' => 1]),
            $this->item(2, 'course', [], ['courseid' => 7]),
            $this->item(3, 'banana'),
            $this->item(4, 'course'),
            // A set listing itself, the top and a step already placed.
            $this->item(5, 'set', ['type' => 'banana', 'children' => [5, 1, 2, 6]]),
            $this->item(6, 'attendance', [], ['previtemid' => 2]),
            $this->item(8, 'attendance'),
        ]);

        $this->assertSame([2, 6], array_column($structure->leaves, 'id'));
        $this->assertSame([[1], [1, 5]], array_column($structure->leaves, 'ancestors'));
        $this->assertSame([7, 0], array_column($structure->leaves, 'courseid'));
        $this->assertSame([0, 2], array_column($structure->leaves, 'previtemid'));
        // The set keeps every id it lists in its count, so a child left out counts as not drawn.
        $this->assertSame([2, 5], $structure->sets[1]['children']);
        $this->assertSame(6, $structure->sets[1]['listed']);
        $this->assertSame([6], $structure->sets[5]['children']);
        $this->assertSame(4, $structure->sets[5]['listed']);
        // An unknown rule reads as muprog reads it, and a set that needs some children needs one at least.
        $this->assertSame(['allinorder', 1], [$structure->sets[5]['type'], $structure->sets[5]['min']]);
    }

    /**
     * Without a top item there is no tree; a set whose list does not read holds nothing.
     *
     * @return void
     */
    public function test_a_tree_that_cannot_be_read_is_empty(): void {
        $this->assertSame([], structure::of([$this->item(2, 'attendance')])->leaves);
        foreach (['', '{"children": ', '5', '"text"', '{}'] as $json) {
            $top = $this->item(1, 'top', [], ['topitem' => 1]);
            $top->sequencejson = $json;
            $structure = structure::of([$top, $this->item(2, 'attendance')]);
            $this->assertSame([], $structure->leaves, $json);
            $this->assertSame(0, $structure->sets[1]['listed'], $json);
        }
    }

    /**
     * One row of tool_muprog_item, with the columns the walk reads.
     *
     * @param int $id The item id.
     * @param string $type The item type.
     * @param array $sequence What its sequencejson holds.
     * @param array $columns Column overrides.
     * @return \stdClass
     */
    private function item(int $id, string $type, array $sequence = [], array $columns = []): \stdClass {
        return (object) ($columns + [
            'id' => $id,
            'type' => $type,
            'topitem' => null,
            'courseid' => null,
            'previtemid' => null,
            'fullname' => 'Item ' . $id,
            'sequencejson' => json_encode((object) $sequence),
            'minprerequisites' => null,
            'minpoints' => null,
        ]);
    }
}
