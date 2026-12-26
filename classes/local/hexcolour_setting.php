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
 * An optional colour setting which takes a hexadecimal colour alone.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Core's colour picker refusing what the stylesheet would not read: a colour name, an rgb() or an hsl().
 *
 * Core's picker stores those as typed, and the readers of these settings ({@see navbaredge::colour()},
 * {@see readingbar::context_colour()}, their dark counterparts and {@see darkpalette::control_colour()}) take a
 * hexadecimal colour only, so the choice would be saved and change nothing.
 * Empty is a value of its own: the colour derived from the brand colour, or a dark mode's from its light one.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hexcolour_setting extends \admin_setting_configcolourpicker {
    /**
     * The colour as it is stored, or false to refuse it.
     *
     * @param string $data What was typed.
     * @return string|false The colour with its hash, empty for none, or false.
     */
    protected function validate($data) {
        $data = trim((string) $data);
        if ($data === '') {
            return '';
        }
        return preg_match('/\A#?((?:[0-9a-f]{3}){1,2})\z/i', $data, $matches) ? '#' . $matches[1] : false;
    }
}
