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
 * Theme Dimensions - The view address of each course in the calendar's course dictionary
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\external\get_calendar_range;
use theme_dimensions\tests\own_view_url_format;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/fixture.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/format/topics/lib.php');
require_once($CFG->dirroot . '/course/format/weeks/lib.php');
require_once($CFG->dirroot . '/course/format/social/lib.php');
require_once($CFG->dirroot . '/course/format/singleactivity/lib.php');
require_once($CFG->dirroot . '/course/format/tests/fixtures/format_theunittest.php');
require_once(__DIR__ . '/../../fixtures/own_view_url_format.php');

/**
 * Each course's address is the one core gives, and building it costs no statement per course.
 *
 * course_get_url() reads the whole course and its format options to put the id in the address; the dictionary
 * builds the address itself for a format that keeps core's get_view_url() and asks core for any other.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(range::class)]
final class course_view_url_test extends \advanced_testcase {
    use fixture;

    /**
     * A student enrolled in one course per format given, each course with one event next month.
     *
     * @param string[] $formats The courses' formats.
     * @return \stdClass The student.
     */
    private function seed(array $formats): \stdClass {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $student = $generator->create_user();
        foreach ($formats as $i => $format) {
            $course = $generator->create_course(['format' => $format]);
            $generator->enrol_user($student->id, $course->id, 'student');
            $generator->create_event([
                'eventtype' => 'course',
                'courseid' => $course->id,
                'timestart' => self::at(2 + $i % 27, 10),
                'timeduration' => HOURSECS,
            ]);
        }
        return $student;
    }

    /**
     * The service's answer for next month, and the statements of a call made as a new request.
     *
     * A new request starts without core's course format instances, which keep the course each one read.
     *
     * @param \stdClass $student The viewer.
     * @return array [answer, statements]
     */
    private function measure(\stdClass $student): array {
        $this->setUser($student);
        $start = self::month_start();
        $args = [$start->format('Y-m-d'), $start->modify('last day of this month')->format('Y-m-d')];
        get_calendar_range::execute(...$args);
        $answer = null;
        $reads = $this->reads(function () use ($args, &$answer): void {
            \core_calendar\local\event\container::reset_caches();
            \course_modinfo::clear_instance_cache();
            \core_courseformat\base::reset_course_cache(0);
            $answer = get_calendar_range::execute(...$args);
        });
        return [$answer, $reads];
    }

    /**
     * Every format of core gets the address course_get_url() gives it.
     *
     * @return void
     */
    public function test_each_core_format_gets_the_address_core_gives(): void {
        [$answer] = $this->measure($this->seed(['topics', 'weeks', 'social', 'singleactivity']));

        $this->assertCount(4, $answer['courses']);
        foreach ($answer['courses'] as $course) {
            $this->assertSame(\course_get_url($course['id'])->out(false), $course['url']);
        }
    }

    /**
     * Six more courses cost at most one statement each, and none of it is the address.
     *
     * The one left is core's: get_fast_modinfo() of each event course preloads its child contexts. Through
     * course_get_url() each course cost three; the control shows the two it read on a cold format cache.
     *
     * @return void
     */
    public function test_the_addresses_cost_no_statement(): void {
        global $DB;

        [$few, $fewreads] = $this->measure($this->seed(array_fill(0, 2, 'topics')));
        self::forget_calendar();
        \core_courseformat\base::reset_course_cache(0);
        [$many, $manyreads] = $this->measure($this->seed(array_fill(0, 8, 'topics')));

        $this->assertCount(2, $few['courses']);
        $this->assertCount(8, $many['courses']);
        $this->assertLessThanOrEqual(6, $manyreads - $fewreads);

        \core_courseformat\base::reset_course_cache(0);
        $courses = $DB->get_records('course', ['format' => 'topics'], '', 'id, format');
        $before = (int) $DB->perf_get_reads();
        foreach ($courses as $course) {
            \course_get_url($course);
        }
        $this->assertGreaterThanOrEqual(2 * count($courses), (int) $DB->perf_get_reads() - $before);
    }

    /**
     * Only a get_view_url() of core's is built by the theme; a format declaring its own goes through core.
     *
     * @return void
     */
    public function test_only_cores_view_address_is_built_by_the_theme(): void {
        foreach (['format_topics', 'format_weeks', 'format_social', 'format_singleactivity'] as $class) {
            $this->assertTrue(range::keeps_core_view_url($class), $class);
        }
        $this->assertTrue(range::keeps_core_view_url(\format_theunittest::class));
        $this->assertFalse(range::keeps_core_view_url(own_view_url_format::class));
    }
}
