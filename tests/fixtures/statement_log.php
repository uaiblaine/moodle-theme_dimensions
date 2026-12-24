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
 * Theme Dimensions - The statements a piece of code sends to the database.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\tests;

/**
 * Reads the statements a callable issues, for a test that asks which ones and not only how many.
 *
 * Core's own database debugging prints them, with their tables' real names, on every family.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class statement_log {
    /** @var string What marks the statement that loads the categories of a showcase scope. */
    public const SCOPE = 'SELECT cc.id, cc.name, cc.parent, cc.sortorder, cc.visible, cc.path, cc.depth';

    /**
     * The statements issued by a callable, as printed.
     *
     * @param callable $fn The code.
     * @return string
     */
    public static function of(callable $fn): string {
        global $DB;
        ob_start();
        $DB->set_debug(true);
        try {
            $fn();
        } finally {
            $DB->set_debug(false);
            $log = (string) ob_get_clean();
        }
        return $log;
    }
}
