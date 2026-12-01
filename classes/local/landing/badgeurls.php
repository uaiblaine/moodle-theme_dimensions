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
 * Theme Dimensions - One address per badge picture within a request
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

/**
 * One address per badge picture within a request: the first course that names a content lends its URL to the rest.
 *
 * The badge route names a picture by course ({@see publicfiles::badge_url()}), so the same file uploaded to ten
 * courses is ten addresses, and a browser - whose HTTP cache and in-document image list are keyed by address -
 * downloads it ten times on one showcase page. Here the first address minted for a content hash is handed out for
 * every later badge with that hash, so the page names each picture once.
 *
 * The caller's contract: share only badges of courses the route serves the current reader, or a course the route
 * refuses would lend a dead address to one it serves ({@see \theme_dimensions\output\category_card::shares_crests()}).
 * The key carries the reader's id beside the hash, so a process that draws for two users (a test, a task) never
 * hands one of them an address minted from the other's courses.
 *
 * Kept in a request cache: node-local, gone with the request, nothing to invalidate; a cold node mints its own.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class badgeurls {
    /** @var string The request cache's name in db/caches.php. */
    private const CACHE = 'badgeurls';

    /**
     * The address this request names a badge's picture by: the first one minted for its bytes.
     *
     * @param \stdClass $course The course whose badge it is; only its id is read.
     * @param \stored_file $file The badge file.
     * @return string The URL, plain (out(false)).
     */
    public static function url(\stdClass $course, \stored_file $file): string {
        global $USER;

        $cache = \cache::make('theme_dimensions', self::CACHE);
        $key = (int) ($USER->id ?? 0) . '_' . $file->get_contenthash();
        $url = $cache->get($key);
        if (!is_string($url)) {
            $url = publicfiles::badge_url($course, $file)->out(false);
            $cache->set($key, $url);
        }
        return $url;
    }
}
