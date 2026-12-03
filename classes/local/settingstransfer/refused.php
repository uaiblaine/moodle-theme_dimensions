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
 * Theme Dimensions - A settings transfer refused whole
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * A refusal of the whole file or the whole import, thrown before anything is written.
 *
 * The error code is a string id of theme_dimensions (`settingstransfer_err_*`), so the entry script shows it as the
 * page's notification and a test reads which refusal it was.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class refused extends \moodle_exception {
    /**
     * Build the refusal.
     *
     * @param string $errorcode The string id of the reason, in theme_dimensions.
     * @param mixed $a The string's placeholder value.
     */
    public function __construct(string $errorcode, $a = null) {
        parent::__construct($errorcode, 'theme_dimensions', '', $a);
    }
}
