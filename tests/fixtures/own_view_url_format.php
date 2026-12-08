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
 * Theme Dimensions - A course format that sends its courses elsewhere, for the calendar's view address tests
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\tests;

/**
 * Topics with a get_view_url() of its own, as a third-party format that opens its courses on another page.
 *
 * Never installed: the test asks range::keeps_core_view_url() about the class alone. The caller requires
 * course/format/topics/lib.php first.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class own_view_url_format extends \format_topics {
    /**
     * The address a course of this format opens on.
     *
     * @param int|\stdClass|\section_info|null $section The section, unused.
     * @param array $options The options, unused.
     * @return \moodle_url
     */
    public function get_view_url($section, $options = []) {
        return new \moodle_url('/mod/page/view.php', ['id' => $this->courseid]);
    }
}
