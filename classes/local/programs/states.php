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
 * Theme Dimensions - The states of a program, of its steps and the dates of a step's bar
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\trail\progress;

/**
 * The order of every program state, step state and lock reason of the Trails view, over facts already read. Pure: no
 * database, no globals; the caller says what is true.
 *
 * Each answer is the first fact that matches, in the order written here.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class states {
    /** @var string The step is complete. */
    public const DONE = progress::DONE;

    /** @var string A set above the step is complete, so the step is not needed. */
    public const NOTREQUIRED = 'notrequired';

    /** @var string The allocation has ended. */
    public const CLOSED = 'closed';

    /** @var string The step cannot be taken yet. */
    public const LOCKED = progress::LOCKED;

    /** @var string The next step of an overdue program, or a step whose own dates have passed. */
    public const LATE = progress::LATE;

    /** @var string The first step left to take. */
    public const CURRENT = progress::CURRENT;

    /** @var string A step after it. */
    public const UPCOMING = progress::UPCOMING;

    /**
     * A program's state for one allocation: muprog's own, as
     * {@see \tool_muprog\local\allocation::get_completion_status_plain()} orders it for a live program and allocation,
     * with the same strict comparisons. The codes are the suffixes of muprog's programstatus_ strings.
     *
     * @param \stdClass $allocation The allocation row: timestart, timeend, timedue, timecompleted.
     * @param int $now The instant.
     * @return string 'completed', 'future', 'failed', 'overdue' or 'open'.
     */
    public static function program(\stdClass $allocation, int $now): string {
        if ($allocation->timecompleted) {
            return 'completed';
        }
        if ($allocation->timestart > $now) {
            return 'future';
        }
        if ($allocation->timeend && $allocation->timeend < $now) {
            return 'failed';
        }
        if ($allocation->timedue && $allocation->timedue < $now) {
            return 'overdue';
        }
        return 'open';
    }

    /**
     * A step's state.
     *
     * @param bool $done Its completion is in effect.
     * @param bool $notrequired A set above it is complete.
     * @param bool $closed The allocation has ended.
     * @param bool $locked It cannot be taken yet.
     * @param bool $barover Its own bar has ended.
     * @param bool $next It is the first step left to take, once the allocation has started.
     * @param bool $overdue The program is overdue.
     * @return string One of the class's constants.
     */
    public static function step(
        bool $done,
        bool $notrequired,
        bool $closed,
        bool $locked,
        bool $barover,
        bool $next,
        bool $overdue
    ): string {
        if ($done) {
            return self::DONE;
        }
        if ($notrequired) {
            return self::NOTREQUIRED;
        }
        if ($closed) {
            return self::CLOSED;
        }
        if ($locked) {
            return self::LOCKED;
        }
        // Only the next step takes the program's overdue state; a later one stays upcoming until its own bar ends.
        if ($barover || ($next && $overdue)) {
            return self::LATE;
        }
        return $next ? self::CURRENT : self::UPCOMING;
    }

    /**
     * Why a step is locked: the allocation's start, else the step it waits on, else the release has not happened yet.
     *
     * @param int $timestart The allocation's start.
     * @param int $now The instant.
     * @param bool $waits The step it waits on is not complete.
     * @return array [code, date]: ['start', the allocation's start], ['after', 0] or ['waiting', 0].
     */
    public static function reason(int $timestart, int $now, bool $waits): array {
        if ($timestart > $now) {
            return ['start', $timestart];
        }
        return [$waits ? 'after' : 'waiting', 0];
    }

    /**
     * A course step's bar: the course's dates inside the allocation's, only where the course schedules something of its
     * own, which is an end date or a start later than the allocation's.
     *
     * @param int $coursestart The course's start date, 0 for none.
     * @param int $courseend The course's end date, 0 for none.
     * @param int $allocationstart The allocation's start.
     * @param int $allocationend The allocation's end, 0 for none.
     * @return array [start, end], end 0 when open; [0, 0] for no bar.
     */
    public static function bar(int $coursestart, int $courseend, int $allocationstart, int $allocationend): array {
        if (!$courseend && $coursestart <= $allocationstart) {
            return [0, 0];
        }
        $start = max($coursestart, $allocationstart);
        $ends = array_filter([$courseend, $allocationend]);
        $end = $ends ? min($ends) : 0;
        if ($end && $end < $start) {
            return [0, 0];
        }
        return [$start, $end];
    }
}
