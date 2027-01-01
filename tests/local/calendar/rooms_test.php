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
 * Theme Dimensions - A room's opening drawn with its session's length
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\source\core_events;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * BigBlueButton and Jitsi write a room's opening as an event with no duration; the range reads the instance's closing
 * and draws a window of at most twelve hours as a bar, in every view (docs/calendar/channels/STUDY.md, section 13.2).
 *
 * Every case reads the item core_events answers a student of the course, as the page and the range service do.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(core_events::class)]
#[CoversClass(rooms::class)]
final class rooms_test extends \advanced_testcase {
    use fixture;

    /**
     * A course with a student, the admin acting.
     *
     * @param array $record Further course fields.
     * @return array [the course, the student].
     */
    private function course(array $record = []): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $course = $generator->create_course($record);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        return [$course, $student];
    }

    /**
     * A BigBlueButton room of a course.
     *
     * @param int $courseid The course.
     * @param int $opening Its opening.
     * @param int $closing Its closing, 0 for none.
     * @param array $more Further fields.
     * @return \stdClass The instance.
     */
    private static function bbb(int $courseid, int $opening, int $closing, array $more = []): \stdClass {
        return self::getDataGenerator()->create_module('bigbluebuttonbn', $more + [
            'course' => $courseid,
            'openingtime' => $opening,
            'closingtime' => $closing,
        ]);
    }

    /**
     * The student's items of a window, by the instance of a module.
     *
     * @param \stdClass $student The student.
     * @param string $modname The module.
     * @param window|null $window The window, next month's by default.
     * @return array Instance id => [eventtype => the item].
     */
    private function items_of(\stdClass $student, string $modname, ?window $window = null): array {
        $this->as_viewer($student);
        $items = (new core_events())->items($window ?? self::month_window(), scope::for_viewer(), keys::ALL);
        $byinstance = [];
        foreach ($items as $item) {
            if ($item['modulename'] === $modname) {
                $byinstance[$item['instance']][$item['eventtype']] = $item;
            }
        }
        return $byinstance;
    }

    /**
     * A room of ninety minutes is a bar of 5400 s; open for three days, with no closing or closing before it opens, it is
     * a point. Twelve hours exactly is a bar, a second more a point.
     *
     * @return void
     */
    public function test_a_bigbluebutton_room_is_a_bar_only_for_a_sessions_window(): void {
        [$course, $student] = $this->course();
        $opening = self::at(3, 9);
        $rooms = [
            'session' => self::bbb((int) $course->id, $opening, $opening + 5400),
            'threedays' => self::bbb((int) $course->id, $opening, $opening + 3 * DAYSECS),
            'noclosing' => self::bbb((int) $course->id, $opening, 0),
            'backwards' => self::bbb((int) $course->id, $opening, $opening - 600),
            'twelvehours' => self::bbb((int) $course->id, $opening, $opening + 12 * HOURSECS),
            'onemore' => self::bbb((int) $course->id, $opening, $opening + 12 * HOURSECS + 1),
        ];

        $items = $this->items_of($student, 'bigbluebuttonbn');

        $durations = [];
        foreach ($rooms as $case => $room) {
            $this->assertArrayHasKey('meeting_start', $items[(int) $room->id] ?? [], $case);
            $item = $items[(int) $room->id]['meeting_start'];
            $this->assertSame($opening, $item['timestart'], $case);
            $durations[$case] = $item['timeduration'];
        }
        $this->assertSame([
            'session' => 5400,
            'threedays' => 0,
            'noclosing' => 0,
            'backwards' => 0,
            'twelvehours' => 43200,
            'onemore' => 0,
        ], $durations);
        $this->assertSame(43200, rooms::SESSION_MAX);
        // The rule's own answer: its callers keep a length above 0 alone, so an item could not tell a negative one.
        $this->assertSame(0, rooms::span($opening, $opening - 600), 'A closing before the opening is no length.');
    }

    /**
     * A session that crosses midnight is an item of both days, whole on each: core keeps a room's opening on the day it
     * is stored on, its row having no duration, so the second day would otherwise lose a room that is still open.
     *
     * The controls are on the same evening: a session over exactly at midnight, one over before it, a room open for days
     * and one with no closing are the first day's alone, and a room hidden from the student is on neither.
     *
     * @return void
     */
    public function test_a_session_that_crosses_midnight_is_on_both_days(): void {
        [$course, $student] = $this->course();
        $opening = self::at(10, 23);
        $midnight = self::at(11, 0);
        $rooms = [
            'crossing' => self::bbb((int) $course->id, $opening, $opening + 2 * HOURSECS),
            'longest' => self::bbb((int) $course->id, $midnight - rooms::SESSION_MAX + 1, $midnight + 1),
            'atmidnight' => self::bbb((int) $course->id, $opening, $midnight),
            'before' => self::bbb((int) $course->id, $opening, $opening + 1800),
            'threedays' => self::bbb((int) $course->id, $opening, $opening + 3 * DAYSECS),
            'noclosing' => self::bbb((int) $course->id, $opening, 0),
            'hidden' => self::bbb((int) $course->id, $opening, $opening + 2 * HOURSECS, ['visible' => 0]),
        ];

        $lengths = [];
        foreach ([10, 11, 12] as $day) {
            $date = self::month_start()->modify('+' . ($day - 1) . ' days')->format('Y-m-d');
            $items = $this->items_of($student, 'bigbluebuttonbn', window::from_iso($date, $date));
            foreach ($rooms as $case => $room) {
                $item = $items[(int) $room->id]['meeting_start'] ?? null;
                if ($item) {
                    $lengths[$day][$case] = $item['timeduration'];
                }
            }
        }

        $this->assertSame([
            10 => [
                'crossing' => 2 * HOURSECS,
                'longest' => rooms::SESSION_MAX,
                'atmidnight' => HOURSECS,
                'before' => 1800,
                'threedays' => 0,
                'noclosing' => 0,
            ],
            11 => ['crossing' => 2 * HOURSECS, 'longest' => rooms::SESSION_MAX],
        ], $lengths);
    }

    /**
     * A session still open from the evening before is read under the viewer's own sets: somebody outside the course is
     * told of none, and with the activities off nobody is.
     *
     * @return void
     */
    public function test_a_session_from_the_evening_before_keeps_the_viewers_sets(): void {
        [$course, $student] = $this->course();
        $outsider = self::getDataGenerator()->create_user();
        $room = self::bbb((int) $course->id, self::at(10, 23), self::at(11, 1));
        $date = self::month_start()->modify('+10 days')->format('Y-m-d');
        $window = window::from_iso($date, $date);

        $this->assertSame([(int) $room->id], array_keys($this->items_of($student, 'bigbluebuttonbn', $window)), 'The control.');
        $this->assertSame([], $this->items_of($outsider, 'bigbluebuttonbn', $window));

        $this->as_viewer($student);
        $on = array_values(array_diff(keys::ALL, [keys::ACTIVITY]));
        $this->assertSame([], (new core_events())->items($window, scope::for_viewer(), $on));
    }

    /**
     * With the activities off nothing is read for the sessions of the evening before.
     */
    public function test_the_evening_before_is_not_read_with_the_activities_off(): void {
        global $DB;
        [$course, $student] = $this->course();
        self::bbb((int) $course->id, self::at(10, 23), self::at(11, 1));
        $date = self::month_start()->modify('+10 days')->format('Y-m-d');
        $window = window::from_iso($date, $date);
        $this->as_viewer($student);
        $scope = scope::for_viewer();
        $reads = function (array $on) use ($DB, $window, $scope): array {
            $before = (int) $DB->perf_get_reads();
            $found = count((new core_events())->carried_items($window, $scope, $on));
            return [$found, (int) $DB->perf_get_reads() - $before];
        };
        $this->assertSame([0, 0], $reads(array_values(array_diff(keys::ALL, [keys::ACTIVITY]))));
        [$found, $cost] = $reads([keys::ACTIVITY]);
        $this->assertSame(1, $found, 'The control: with them on the session is found.');
        $this->assertGreaterThan(0, $cost);
    }

    /**
     * Only the room's opening takes its window: the module's completion expected date, another event of the same instance
     * with no duration, stays a point.
     *
     * @return void
     */
    public function test_only_the_opening_takes_the_rooms_window(): void {
        [$course, $student] = $this->course(['enablecompletion' => 1]);
        $opening = self::at(4, 9);
        $room = self::bbb((int) $course->id, $opening, $opening + 2 * HOURSECS, [
            'completion' => COMPLETION_TRACKING_MANUAL,
            'completionexpected' => $opening + HOURSECS,
        ]);

        $items = $this->items_of($student, 'bigbluebuttonbn')[(int) $room->id] ?? [];

        $this->assertSame(['expectcompletionon', 'meeting_start'], self::sorted_keys($items));
        $this->assertSame(2 * HOURSECS, $items['meeting_start']['timeduration'], 'The control: the opening is a session.');
        $this->assertSame(0, $items['expectcompletionon']['timeduration']);
    }

    /**
     * The closings are read in one statement per module, whatever the number of rooms: the range's cost beyond core's
     * event read is the same for one room and for four.
     *
     * @return void
     */
    public function test_the_closings_are_one_statement_per_module(): void {
        global $DB;

        [$course, $student] = $this->course();
        self::bbb((int) $course->id, self::at(3, 9), self::at(3, 10));
        for ($hour = 9; $hour < 13; $hour++) {
            self::bbb((int) $course->id, self::at(5, $hour), self::at(5, $hour + 1));
        }
        $third = self::month_start()->modify('+2 days')->format('Y-m-d');
        $fifth = self::month_start()->modify('+4 days')->format('Y-m-d');
        $one = window::from_iso($third, $third);
        $four = window::from_iso($fifth, $fifth);
        $this->as_viewer($student);
        $source = new core_events();

        $beyond = [];
        foreach (['one' => $one, 'four' => $four] as $name => $window) {
            // Warm: the module's table is asked about once per request, and modinfo is built.
            $items = $source->items($window, scope::for_viewer(), keys::ALL);
            $this->assertCount($name === 'one' ? 1 : 4, $items, $name);
            $this->assertSame([HOURSECS], array_values(array_unique(array_column($items, 'timeduration'))), $name);

            $reads = $DB->perf_get_reads();
            core_events::events($window, scope::for_viewer(), keys::ALL);
            $core = $DB->perf_get_reads() - $reads;
            $reads = $DB->perf_get_reads();
            $source->items($window, scope::for_viewer(), keys::ALL);
            $beyond[$name] = $DB->perf_get_reads() - $reads - $core;
        }

        $this->assertSame($beyond['one'], $beyond['four']);

        $ids = $DB->get_fieldset_select('bigbluebuttonbn', 'id', 'course = :course', ['course' => $course->id]);
        $this->assertTrue(rooms::readable('bigbluebuttonbn'));
        $reads = $DB->perf_get_reads();
        $windows = rooms::windows('bigbluebuttonbn', $ids);
        $this->assertSame(1, $DB->perf_get_reads() - $reads, 'One statement for every instance.');
        $this->assertCount(5, $windows);
    }

    /**
     * Jitsi's room reads its closing from {jitsi}.timeclose the same way, where mod_jitsi is installed.
     *
     * @return void
     */
    public function test_a_jitsi_room_is_a_bar_only_for_a_sessions_window(): void {
        global $DB;

        if (!$DB->get_manager()->table_exists('jitsi')) {
            $this->markTestSkipped('mod_jitsi is not installed.');
        }
        [$course, $student] = $this->course();
        $opening = self::at(6, 14);
        $generator = self::getDataGenerator();
        $session = $generator->create_module('jitsi', [
            'course' => $course->id,
            'timeopen' => $opening,
            'timeclose' => $opening + 5400,
        ]);
        $term = $generator->create_module('jitsi', [
            'course' => $course->id,
            'timeopen' => $opening,
            'timeclose' => $opening + 3 * DAYSECS,
        ]);

        $items = $this->items_of($student, 'jitsi');

        $this->assertSame(5400, $items[(int) $session->id]['open']['timeduration'] ?? null);
        $this->assertSame(0, $items[(int) $term->id]['open']['timeduration'] ?? null);
    }

    /**
     * The keys of an array, sorted.
     *
     * @param array $values The array.
     * @return array
     */
    private static function sorted_keys(array $values): array {
        $keys = array_keys($values);
        sort($keys);
        return $keys;
    }
}
