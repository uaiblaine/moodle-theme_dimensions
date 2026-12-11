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
 * Theme Dimensions - The price fact of one course for one viewer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\category;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The parts of the rule the services cannot reach.
 *
 * Every viewer who holds a row on a course has a relationship with it, so the classifier never asks the price of one
 * (category_price_test, through the services); the instance a row is held on is still left out by the rule itself,
 * as the landing page's resolver leaves it out, so a caller outside the classifier gets the same answer.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(price::class)]
final class price_test extends \advanced_testcase {
    /**
     * An {enrol} row as the classifier reads it.
     *
     * @param int $id The instance id.
     * @param float $cost Its cost.
     * @param string $currency Its currency.
     * @return \stdClass
     */
    private static function instance(int $id, float $cost, string $currency = 'BRL'): \stdClass {
        return (object) ['id' => $id, 'enrol' => 'fee', 'cost' => $cost, 'currency' => $currency,
            'enrolenddate' => 0, 'enrolperiod' => 0];
    }

    /**
     * The instance the viewer holds a row on is not a way in for them; the other one is.
     */
    public function test_the_instance_a_row_is_held_on_is_left_out(): void {
        $instances = [self::instance(1, 190), self::instance(2, 290)];

        $fact = price::fact($instances, [], ['fee' => 0.0], 'BRL', time());
        $this->assertSame([190.0, true, 1], [$fact['cost'], $fact['from'], $fact['enrolid']], 'Control: both count.');

        $fact = price::fact($instances, [1 => true], ['fee' => 0.0], 'BRL', time());
        $this->assertSame([290.0, false, 2], [$fact['cost'], $fact['from'], $fact['enrolid']]);
        $this->assertNull(price::fact($instances, [1 => true, 2 => true], ['fee' => 0.0], 'BRL', time()));
    }

    /**
     * A currency that is no ISO 4217 code states no price: core's formatter is never handed one.
     */
    public function test_a_stored_currency_that_is_no_code_states_nothing(): void {
        $this->resetAfterTest();
        set_config('currency', '', 'enrol_fee');
        $this->assertNull(price::fact([self::instance(1, 190, 'R$')], [], ['fee' => 0.0], '', time()));
        $this->assertSame(
            'BRL',
            price::fact([self::instance(1, 190, 'BRL')], [], ['fee' => 0.0], '', time())['currency'],
            'Control: a code is stated.'
        );
    }

    /**
     * An instance with no currency of its own states no price, whatever its plugin's default: core formats the raw one.
     */
    public function test_an_instance_without_a_currency_states_nothing_not_the_plugins_default(): void {
        $this->resetAfterTest();
        set_config('currency', 'BRL', 'enrol_fee');
        $this->assertNull(price::fact([self::instance(1, 190, '')], [], ['fee' => 0.0], 'BRL', time()));
        $this->assertNull(price::fact([self::instance(1, 190, '  ')], [], ['fee' => 0.0], 'BRL', time()));
        $this->assertSame(
            'BRL',
            price::fact([self::instance(1, 190, 'BRL')], [], ['fee' => 0.0], 'BRL', time())['currency'],
            'Control: the same instance with its own currency is stated.'
        );
    }
}
