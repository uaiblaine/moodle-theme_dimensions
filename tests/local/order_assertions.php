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
 * Theme Dimensions - Shared assertion of the tests that prove one thing comes before another
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * An order assertion that fails when either position was not found.
 *
 * A bare comparison reads the false of a missing needle as 0, so it passes without proving anything.
 *
 * Not a test case (no _test suffix, so PHPUnit never collects it); the test classes require_once this file and use
 * the trait.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait order_assertions {
    /**
     * Assert that both positions were found and that the first is lower than the second.
     *
     * @param int|false $first The position of the text expected first, false when it was not found.
     * @param int|false $second The position of the text expected second, false when it was not found.
     * @param string $message The message of a failure.
     * @return void
     */
    protected function assert_position_before(int|false $first, int|false $second, string $message = ''): void {
        $this->assertNotFalse($first, trim($message . ' (the text expected first was not found)'));
        $this->assertNotFalse($second, trim($message . ' (the text expected second was not found)'));
        $this->assertLessThan($second, $first, $message);
    }
}
