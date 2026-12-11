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
 * Theme Dimensions - What a visitor's price path reads
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\category;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * A visitor's prices are read from the page's own courses' instances, a person's from the whole subtree's.
 *
 * Statement counts cannot see this (one statement either way), so the instances statement is read off the driver's
 * debug output: the visitor's is keyed by course id and the account's by category.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(classifier::class)]
final class price_reads_test extends \advanced_testcase {
    use fixture;

    /**
     * Both page-cutting modes.
     *
     * @return array
     */
    public static function modes_provider(): array {
        return ['state sort on (page cut in PHP)' => [true], 'state sort off (page cut in SQL)' => [false]];
    }

    /**
     * The page holds two of six courses, five of them paid.
     *
     * @param bool $statesort The mode.
     */
    #[DataProvider('modes_provider')]
    public function test_a_visitors_prices_read_only_the_instances_of_the_page(bool $statesort): void {
        global $DB;

        $this->resetAfterTest();
        $viewer = self::getDataGenerator()->create_user();
        $this->enable_enrol('fee');
        $this->enable_enrol('guest');
        set_config('currency', 'BRL', 'enrol_fee');
        set_config(population::SETTING_STATESORT, $statesort ? '1' : '0', 'theme_dimensions');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $this->set_category_state((int) $root->id, \local_unlistedcourses\category_discoverability::STATE_PUBLIC);
        $free = $generator->create_course(['category' => $root->id, 'fullname' => 'Alpha open']);
        $this->enable_instance((int) $free->id, 'guest', ['password' => '']);
        $this->set_course_state((int) $free->id, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        for ($i = 0; $i < 5; $i++) {
            $course = $generator->create_course(['category' => $root->id, 'fullname' => "Paid {$i}"]);
            enrol_get_plugin('fee')->add_instance($course, ['cost' => 100 + $i, 'currency' => 'BRL', 'roleid' => 5]);
            $this->set_course_state((int) $course->id, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        }
        $rootid = (int) $root->id;
        $instances = '/FROM\s+\S*enrol\s+e\s+JOIN\s+\S*course\s+c\s+ON[^;]*?WHERE\s+(e\.courseid|c\.category)\s+(IN|=)/is';
        $statement = function (bool $anonymous) use ($DB, $rootid, $instances): string {
            ob_start();
            $DB->set_debug(true);
            try {
                $result = population::resolve(new criteria($rootid, ['anonymous' => $anonymous, 'pagesize' => 2]));
            } finally {
                $DB->set_debug(false);
                $log = (string) ob_get_clean();
            }
            $this->assertCount(2, $result->rows, 'A page of two of the six courses.');
            $this->assertSame(1, preg_match($instances, $log, $found), 'The instances statement was read.');
            return strtolower($found[1]);
        };
        $this->become(null);
        $this->assertSame('e.courseid', $statement(true), 'The visitor reads the page\'s courses only.');
        $this->become($viewer);
        $this->assertSame('c.category', $statement(false), 'Control: the account reads the subtree, as before.');
    }
}
