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
 * Theme Dimensions - The courses the current user waits for in a program
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use local_unlistedcourses\access;

/**
 * The one reader of local_unlistedcourses' program answer in the theme: which courses the current user has locked in a
 * program, when each one is released, and where the program page is.
 *
 * A course is locked when local_unlistedcourses says so ({@see access::get_program_courses()}, its `locked`): the
 * viewer's strongest relationship in the course is a suspended row AND one of their live programs still holds the
 * course back. The precedence is the plugin's, so the theme reads `locked` and never derives it from the programs or
 * from the rows; a course another method enrols, schedules or holds an application for is never locked.
 *
 * The answer is per viewer and per request: an allocation that ends changes no enrolment row, so nothing here is kept
 * in a cache, a static of the theme's or any store that outlives the request. The plugin memoises the whole set per
 * viewer (two statements at most, and none for a visitor, the guest, or a site without programs), so asking it again
 * in the same request is free. Only the current user can be asked: {@see access::get_program_courses()} reads `$USER`.
 *
 * Program names never leave this class: the theme prints no program, the program page does
 * ({@see access::program_page_url()}), so the raw `name` the plugin hands out has no sink here.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class programlock {
    /**
     * The courses among these that the current user has locked in a program, each with when it is released.
     *
     * The release date is the first locked program's `opensat`, in the plugin's own order (entries waiting for the
     * previous step first, then by date): 0 when the course waits for the previous step of a program, else the day
     * the allocation starts. The theme prints that one line and leaves the rest to the program page, which lists every
     * program when there are several.
     *
     * @param int[] $courseids The course ids to ask about.
     * @return array courseid => opensat (int, 0 for "after the previous step"), for the locked courses only.
     */
    public static function locked(array $courseids): array {
        if (!$courseids) {
            return [];
        }
        $locked = [];
        foreach (access::get_program_courses(array_map('intval', $courseids)) as $courseid => $entry) {
            if (empty($entry['locked'])) {
                continue;
            }
            $locked[(int) $courseid] = self::opens_at($entry['programs'] ?? []);
        }
        return $locked;
    }

    /**
     * Whether the current user has this course locked in a program.
     *
     * @param int $courseid The course id.
     * @return bool
     */
    public static function is_locked(int $courseid): bool {
        return array_key_exists($courseid, self::locked([$courseid]));
    }

    /**
     * The release date of a locked course: the first locked entry's `opensat`, in the order the plugin gives them.
     *
     * @param array $programs The `programs` list of one course of {@see access::get_program_courses()}.
     * @return int The timestamp, or 0 for "after the previous step".
     */
    private static function opens_at(array $programs): int {
        foreach ($programs as $program) {
            if (!empty($program['locked'])) {
                return (int) ($program['opensat'] ?? 0);
            }
        }
        return 0;
    }

    /**
     * The page that sends the current user to their program for a course: the one program's page, or the list of
     * their programs when the course is in several ({@see access::program_page_url()}, which decides for whoever opens it).
     *
     * @param int $courseid The course id.
     * @return \core\url
     */
    public static function url(int $courseid): \core\url {
        return access::program_page_url($courseid);
    }
}
