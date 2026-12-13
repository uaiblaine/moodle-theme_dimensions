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
        $statement = function (bool $anonymous, string $sort = '', array $more = []) use ($DB, $rootid, $instances): string {
            ob_start();
            $DB->set_debug(true);
            try {
                $args = ['anonymous' => $anonymous, 'pagesize' => 2] + ($sort === '' ? [] : ['sort' => $sort]) + $more;
                $result = population::resolve(new criteria($rootid, $args));
            } finally {
                $DB->set_debug(false);
                $log = (string) ob_get_clean();
            }
            $this->assertCount(2, $result->rows, 'A page of two of the six courses.');
            $this->assertSame(1, preg_match_all($instances, $log, $found), 'The instances statement, read once.');
            $found = [$found[0][0], $found[1][0]];
            return strtolower($found[1]);
        };
        $this->become(null);
        $this->assertSame('e.courseid', $statement(true), 'The visitor reads the page\'s courses only.');
        /* A flat page cut in PHP prices the visitor's whole population for the price facet: by the admitted categories,
           never by a population-sized list of course ids. The page cut in SQL offers no facet and keeps the page's. */
        $this->assertSame($statesort ? 'c.category' : 'e.courseid', $statement(true, criteria::SORT_NAME));
        // A panel draws no toolbar, so it is offered no facet and reads its page's instances alone, by either switch.
        $this->assertSame('e.courseid', $statement(true, criteria::SORT_NAME, ['panel' => true]), 'A panel built by the page.');
        $this->assertSame('e.courseid', $statement(true, criteria::SORT_NAME, ['withcategories' => true]), 'A fetched panel.');
        $this->become($viewer);
        $this->assertSame('c.category', $statement(false), 'Control: the account reads the subtree, as before.');
    }

    /**
     * The probe for a paid course outside a narrowed population names no course of it in a list and reads its sample's
     * instances by course id; it still finds the paid course, so "Free" is drawn.
     *
     * @param bool $anonymous Whether the viewer is a visitor.
     */
    #[DataProvider('viewers_provider')]
    public function test_the_paid_elsewhere_probe_lists_no_population(bool $anonymous): void {
        global $DB;

        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $this->enable_enrol('guest');
        set_config('currency', 'BRL', 'enrol_fee');
        set_config(population::SETTING_STATESORT, '1', 'theme_dimensions');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $this->set_category_state((int) $root->id, \local_unlistedcourses\category_discoverability::STATE_PUBLIC);
        $free = [];
        for ($i = 0; $i < 3; $i++) {
            $course = $generator->create_course(['category' => $root->id, 'fullname' => "Alpha {$i}"]);
            $this->enable_instance((int) $course->id, 'guest', ['password' => '']);
            $this->set_course_state((int) $course->id, \local_unlistedcourses\discoverability::STATE_PUBLIC);
            $free[] = (int) $course->id;
        }
        $paid = $generator->create_course(['category' => $root->id, 'fullname' => 'Zulu paid']);
        enrol_get_plugin('fee')->add_instance($paid, ['cost' => 190, 'currency' => 'BRL', 'roleid' => 5]);
        $this->set_course_state((int) $paid->id, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->become($anonymous ? null : self::getDataGenerator()->create_user());

        ob_start();
        $DB->set_debug(true);
        try {
            $result = population::resolve(new criteria((int) $root->id, ['anonymous' => $anonymous,
                'sort' => criteria::SORT_NAME, 'search' => 'Alpha']));
        } finally {
            $DB->set_debug(false);
            $log = (string) ob_get_clean();
        }
        $this->assertSame($free, array_keys($result->rows), 'The precondition: the search narrows to the free courses.');
        foreach ($free as $courseid) {
            $this->assertTrue(!empty($result->rows[$courseid]->price['free']), 'The paid course outside is found: "Free".');
        }
        $this->assertDoesNotMatchRegularExpression('/c\.id\s+NOT\s+IN/i', $log, 'No course of the population is listed.');
        $instances = '/FROM\s+\S*enrol\s+e\s+JOIN\s+\S*course\s+c\s+ON[^;]*?WHERE\s+(e\.courseid|c\.category)\s+(IN|=)/is';
        preg_match_all($instances, $log, $found);
        $this->assertSame('e.courseid', strtolower((string) end($found[1])), 'The probe classifies its sample by course id.');
    }

    /**
     * Both viewers.
     *
     * @return array
     */
    public static function viewers_provider(): array {
        return ['a visitor' => [true], 'an account' => [false]];
    }

    /**
     * A visitor's panel, as the population builds it for a poster or a slice, reads its own page's instances alone.
     */
    public function test_a_visitors_panel_reads_only_its_own_instances(): void {
        global $DB;

        $this->resetAfterTest();
        $this->enable_enrol('fee');
        set_config('currency', 'BRL', 'enrol_fee');
        set_config(population::SETTING_STATESORT, '1', 'theme_dimensions');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $child = $generator->create_category(['parent' => $root->id]);
        foreach ([$root, $child] as $category) {
            $this->set_category_state((int) $category->id, \local_unlistedcourses\category_discoverability::STATE_PUBLIC);
        }
        for ($i = 0; $i < 3; $i++) {
            $course = $generator->create_course(['category' => $child->id, 'fullname' => "Paid {$i}"]);
            enrol_get_plugin('fee')->add_instance($course, ['cost' => 100 + $i, 'currency' => 'BRL', 'roleid' => 5]);
            $this->set_course_state((int) $course->id, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        }
        $this->become(null);
        $page = new criteria((int) $root->id, ['anonymous' => true, 'sort' => criteria::SORT_NAME]);
        foreach ([false, true] as $d20) {
            $panel = population::panel_criteria($page, (int) $child->id, $d20);
            $this->assertTrue($panel->panel, 'The population marks its panel.');
            $this->assertFalse($panel->is_grouped(), 'The precondition: a panel is a flat listing.');
        }

        $panel = population::panel_criteria($page, (int) $child->id, false);
        ob_start();
        $DB->set_debug(true);
        try {
            $result = population::resolve($panel);
        } finally {
            $DB->set_debug(false);
            $log = (string) ob_get_clean();
        }
        $this->assertCount(3, $result->rows);
        $this->assertNull($result->prices, 'No facet on a panel.');
        $instances = '/FROM\s+\S*enrol\s+e\s+JOIN\s+\S*course\s+c\s+ON[^;]*?WHERE\s+(e\.courseid|c\.category)\s+(IN|=)/is';
        $this->assertSame(1, preg_match_all($instances, $log, $found));
        $this->assertSame('e.courseid', strtolower($found[1][0]), 'The panel\'s own rows, not its subtree.');
    }
}
