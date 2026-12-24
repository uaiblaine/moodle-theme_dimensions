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
 * Theme Dimensions - The order assertion the tests share
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/order_assertions.php');

/**
 * The order assertion passes only when both positions were found and are in order.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class order_assertions_test extends \advanced_testcase {
    use order_assertions;

    /**
     * Two positions in order pass, position 0 included.
     *
     * @return void
     */
    public function test_positions_in_order_pass(): void {
        $this->assert_position_before(0, 5);
    }

    /**
     * A first text that was not found fails, although false compares below the second position.
     *
     * @return void
     */
    public function test_a_missing_first_position_fails(): void {
        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        $this->assert_position_before(false, 5);
    }

    /**
     * A second text that was not found fails.
     *
     * @return void
     */
    public function test_a_missing_second_position_fails(): void {
        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        $this->assert_position_before(5, false);
    }

    /**
     * Positions in the reverse order fail.
     *
     * @return void
     */
    public function test_reversed_positions_fail(): void {
        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        $this->assert_position_before(5, 1);
    }
}
