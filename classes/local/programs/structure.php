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
 * Theme Dimensions - The tree of one program's items
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

/**
 * One program's items walked into steps and sets, from the rows of tool_muprog_item already read. Pure: no database.
 *
 * The walk mirrors {@see \tool_muprog\local\content\set::init_from_record()} (the order is each set's `sequencejson`, a child is
 * taken once), but never throws and never repairs: muprog's loader raises a coding exception on data it does not
 * expect, and a calendar view must not fail for one broken program. What the walk does not understand is left out: an
 * item no set lists, a child id with no row, a type that is neither a set nor a step, a course item without a course.
 * structure_test holds it to muprog's loader on a nested program.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure {
    /** @var string[] The item types that are steps. */
    public const TYPES = ['course', 'attendance', 'credits'];

    /** @var string[] The sequence types a set's rule has; anything else reads as all in order, as muprog reads it. */
    private const SEQUENCES = ['allinanyorder', 'allinorder', 'atleast', 'minpoints'];

    /**
     * Hold a walked tree; use {@see of()}.
     *
     * @param array[] $leaves The steps in tree order, each: id, type, courseid (0 outside a course step), name (stored,
     *      not formatted), previtemid (0 for none), points (what it counts towards a set of minimum points; 0 where the
     *      row carries none) and ancestors (set ids, outermost first, the top included).
     * @param array[] $sets The sets by id, the top included, each: name (stored, '' for the top), type, min, minpoints,
     *      children (the ids the set lists that are steps or sets of this tree) and listed (how many it lists in all).
     */
    private function __construct(
        /** @var array[] The steps in tree order. */
        public readonly array $leaves,
        /** @var array[] The sets by id. */
        public readonly array $sets,
    ) {
    }

    /**
     * Walk one program's items.
     *
     * @param \stdClass[] $records Every tool_muprog_item row of the program, in any order.
     * @return self Empty when the program has no top item.
     */
    public static function of(array $records): self {
        $items = [];
        $top = null;
        foreach ($records as $record) {
            $items[(int) $record->id] = $record;
            if ($record->topitem && $record->type === 'top') {
                $top = $record;
            }
        }
        $leaves = [];
        $sets = [];
        if ($top !== null) {
            unset($items[(int) $top->id]);
            self::walk($top, '', [], $items, $leaves, $sets);
        }
        return new self($leaves, $sets);
    }

    /**
     * Walk one set: its listed children, each taken from the items not placed yet, so a loop or a repeat places nothing.
     *
     * @param \stdClass $set The set's row.
     * @param string $name Its name, '' for the top.
     * @param int[] $ancestors The ids of the sets above it, outermost first.
     * @param \stdClass[] $unused The rows not placed yet, by id.
     * @param array[] $leaves The steps so far.
     * @param array[] $sets The sets so far.
     * @return void
     */
    private static function walk(
        \stdClass $set,
        string $name,
        array $ancestors,
        array &$unused,
        array &$leaves,
        array &$sets
    ): void {
        // Anything but a JSON object reads as an empty set: every property below is asked with a default.
        $sequence = json_decode((string) $set->sequencejson);
        $type = in_array($sequence->type ?? '', self::SEQUENCES, true) ? $sequence->type : 'allinorder';
        $listed = array_values((array) ($sequence->children ?? []));
        $setid = (int) $set->id;
        $sets[$setid] = [
            'name' => $name,
            'type' => $type,
            // A set that needs at least some of its children needs one when the row says none.
            'min' => (int) $set->minprerequisites ?: 1,
            'minpoints' => (int) $set->minpoints,
            'children' => [],
            'listed' => count($listed),
        ];
        $below = array_merge($ancestors, [$setid]);

        foreach ($listed as $childid) {
            $childid = is_scalar($childid) ? (int) $childid : 0;
            $child = $unused[$childid] ?? null;
            if ($child === null) {
                continue;
            }
            unset($unused[$childid]);
            if ($child->type === 'set') {
                $sets[$setid]['children'][] = $childid;
                self::walk($child, (string) $child->fullname, $below, $unused, $leaves, $sets);
                continue;
            }
            if (!in_array($child->type, self::TYPES, true) || ($child->type === 'course' && !$child->courseid)) {
                continue;
            }
            $sets[$setid]['children'][] = $childid;
            $leaves[] = [
                'id' => $childid,
                'type' => $child->type,
                'courseid' => $child->type === 'course' ? (int) $child->courseid : 0,
                'name' => (string) $child->fullname,
                'previtemid' => (int) $child->previtemid,
                'points' => (int) ($child->points ?? 0),
                'ancestors' => $below,
            ];
        }
    }
}
