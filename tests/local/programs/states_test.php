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
 * Theme Dimensions - The order of the program and step states. No database, so it runs on every site.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\trail\progress;

/**
 * The first matching fact wins, for a program's state, a step's state and a lock's reason.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(states::class)]
final class states_test extends \basic_testcase {
    /**
     * A step's state, each fact beating every one below it.
     *
     * @return void
     */
    public function test_a_steps_state_is_the_first_that_matches(): void {
        // The flags: done, not required, closed, locked, own bar over, next in line, program overdue.
        $all = [true, true, true, true, true, true, true];
        $order = [
            states::DONE,
            states::NOTREQUIRED,
            states::CLOSED,
            states::LOCKED,
            states::LATE,
        ];
        foreach ($order as $index => $state) {
            $flags = $all;
            for ($i = 0; $i < $index; $i++) {
                $flags[$i] = false;
            }
            $this->assertSame($state, states::step(...$flags), $state);
        }
        // The next step in line: late while the program is overdue, current otherwise.
        $this->assertSame(states::LATE, states::step(false, false, false, false, false, true, true));
        $this->assertSame(states::CURRENT, states::step(false, false, false, false, false, true, false));
        // A later open step stays upcoming even when the program is overdue, unless its own bar is over.
        $this->assertSame(states::UPCOMING, states::step(false, false, false, false, false, false, true));
        $this->assertSame(states::LATE, states::step(false, false, false, false, true, false, false));
        // The names the trail steps use are the same.
        $this->assertSame(
            [progress::DONE, progress::LOCKED, progress::LATE, progress::CURRENT, progress::UPCOMING],
            [states::DONE, states::LOCKED, states::LATE, states::CURRENT, states::UPCOMING]
        );
    }

    /**
     * A program's state reads completion, start, end and due, in that order, with muprog's strict comparisons.
     *
     * @return void
     */
    public function test_a_programs_state_is_the_first_that_matches(): void {
        $now = 1000;
        $this->assertSame('completed', states::program($this->allocation(2000, 1, 1, 5), $now));
        $this->assertSame('future', states::program($this->allocation(2000, 1, 1, 0), $now));
        $this->assertSame('failed', states::program($this->allocation(1, 2, 999, 0), $now));
        $this->assertSame('overdue', states::program($this->allocation(1, 999, 1000, 0), $now));
        $this->assertSame('open', states::program($this->allocation(1000, 1000, 1000, 0), $now));
        $this->assertSame('open', states::program($this->allocation(1, null, null, null), $now));
    }

    /**
     * Why a course step is locked: the start, then the predecessor, then the wait for the release.
     *
     * @return void
     */
    public function test_a_locks_reason_is_the_first_that_matches(): void {
        $this->assertSame(['start', 2000], states::reason(2000, 1000, true));
        $this->assertSame(['after', 0], states::reason(1000, 1000, true));
        $this->assertSame(['waiting', 0], states::reason(1000, 1000, false));
    }

    /**
     * A bar exists only where the course schedules something, and only where the two windows meet.
     *
     * @return void
     */
    public function test_a_bar_is_the_courses_window_clipped_to_the_allocations(): void {
        // Course start, course end, allocation start, allocation end; then the bar.
        $cases = [
            'nothing scheduled' => [[0, 0, 100, 200], [0, 0]],
            'starts with the allocation' => [[100, 0, 100, 200], [0, 0]],
            'ends inside' => [[0, 150, 100, 200], [100, 150]],
            'starts inside, no end' => [[120, 0, 100, 0], [120, 0]],
            'starts inside' => [[120, 0, 100, 200], [120, 200]],
            'wider' => [[50, 300, 100, 200], [100, 200]],
            'over before the allocation' => [[0, 99, 100, 200], [0, 0]],
            'opens after the allocation' => [[201, 0, 100, 200], [0, 0]],
            'touches' => [[0, 100, 100, 200], [100, 100]],
        ];
        foreach ($cases as $name => [$in, $out]) {
            $this->assertSame($out, states::bar(...$in), $name);
        }
    }

    /**
     * An allocation record with these four dates.
     *
     * @param int $start Its start.
     * @param int|null $due Its due date.
     * @param int|null $end Its end.
     * @param int|null $completed Its completion.
     * @return \stdClass
     */
    private function allocation(int $start, ?int $due, ?int $end, ?int $completed): \stdClass {
        return (object) ['timestart' => $start, 'timedue' => $due, 'timeend' => $end, 'timecompleted' => $completed];
    }
}
