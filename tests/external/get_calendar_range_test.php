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
 * Theme Dimensions - The calendar range web service
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\landingfields;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/calendar/fixture.php');

/**
 * The service answers a logged-in account through core's own call path, and every miss with one refusal.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(get_calendar_range::class)]
final class get_calendar_range_test extends \advanced_testcase {
    use \theme_dimensions\local\calendar\fixture;

    /** @var string The service. */
    private const NAME = 'theme_dimensions_get_calendar_range';

    /**
     * resetAfterTest() does not restore superglobals: drop the sesskey the calls plant.
     *
     * @return void
     */
    protected function tearDown(): void {
        unset($_POST['sesskey']);
        self::forget_calendar();
        parent::tearDown();
    }

    /**
     * Call the service as the client does.
     *
     * @param array $args The arguments.
     * @return array call_external_function()'s answer.
     */
    private static function call(array $args): array {
        self::forget_calendar();
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function(self::NAME, $args, true);
    }

    /**
     * Next month's arguments.
     *
     * @param array $more Further arguments.
     * @return array
     */
    private static function month(array $more = []): array {
        $start = self::month_start();
        return $more + ['from' => $start->format('Y-m-d'), 'to' => $start->modify('last day of this month')->format('Y-m-d')];
    }

    /**
     * A student with a course whose name and event name carry markup, and an event course they are enrolled in.
     *
     * @return array [student, course, event id, event course id]
     */
    private function seed(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $student = $generator->create_user();
        $course = $generator->create_course(['fullname' => 'Fire & <b>rescue</b>']);
        $generator->enrol_user($student->id, $course->id, 'student');
        $eventcourse = self::event_course((int) $course->category, 4, 6);
        $generator->enrol_user($student->id, $eventcourse->id, 'student');
        $event = $generator->create_event([
            'eventtype' => 'course',
            'courseid' => $course->id,
            'name' => 'Drill <i>night</i>',
            'timestart' => self::at(3),
        ]);
        return [$student, $course, (int) $event->id, (int) $eventcourse->id];
    }

    /**
     * The answer comes through core's call path: the events, the courses, the days, and nothing of markup or image data.
     *
     * @return void
     */
    public function test_the_answer(): void {
        [$student, $course, $eventid, $eventcourseid] = $this->seed();
        $this->setUser($student);

        $result = self::call(self::month());

        $this->assertFalse($result['error'], json_encode($result['exception'] ?? null));
        $data = $result['data'];
        $this->assertSame(self::month()['from'], $data['from']);
        $this->assertContains($eventid, array_column($data['events'], 'id'));
        $this->assertContains($eventcourseid, array_column($data['events'], 'id'));
        $courses = array_column($data['courses'], null, 'id');
        $this->assertSame('Fire & rescue', $courses[(int) $course->id]['fullname']);
        $this->assertSame(landingfields::MODEL_EVENT, $courses[$eventcourseid]['model']);
        $this->assertSame(1, $courses[$eventcourseid]['participants']);
        $this->assertCount(count(self::month_window()->days), $data['days']);
        $json = json_encode($data);
        $this->assertStringNotContainsString('data:', $json);
        $this->assertStringNotContainsString('<', $json);
        $this->assertStringNotContainsString('>', $json);
    }

    /**
     * Every miss, of the request's shape or of the site, is the same refusal.
     *
     * @return void
     */
    public function test_every_miss_is_the_same_refusal(): void {
        [$student, $course] = $this->seed();
        $generator = self::getDataGenerator();
        $foreign = $generator->create_course();
        $hidden = $generator->create_category(['visible' => 0]);
        $this->setUser($student);
        $start = self::month_start();

        $cases = [
            'forty-three days' => ['from' => $start->format('Y-m-d'), 'to' => $start->modify('+42 days')->format('Y-m-d')],
            'reversed' => ['from' => $start->modify('+2 days')->format('Y-m-d'), 'to' => $start->format('Y-m-d')],
            'malformed' => ['from' => 'yesterday', 'to' => $start->format('Y-m-d')],
            'unknown key' => self::month(['keys' => ['site', 'holidays']]),
            'not my course' => self::month(['courseid' => (int) $foreign->id]),
            'no such course' => self::month(['courseid' => 987654]),
            'hidden category' => self::month(['categoryid' => (int) $hidden->id]),
            'no such category' => self::month(['categoryid' => 987654]),
        ];
        foreach ($cases as $name => $args) {
            $result = self::call($args);
            $this->assertTrue($result['error'], $name);
            $this->assertSame('calendarrangeunavailable', $result['exception']->errorcode, $name);
        }
        // The controls: the viewer's own course and the forty-two days answer.
        $this->assertFalse(self::call(self::month(['courseid' => (int) $course->id]))['error']);
        $this->assertFalse(self::call([
            'from' => $start->format('Y-m-d'),
            'to' => $start->modify('+41 days')->format('Y-m-d'),
        ])['error']);
    }

    /**
     * The guest account gets the same refusal; nobody logged in is refused by require_login().
     *
     * @return void
     */
    public function test_the_guest_and_nobody_are_refused(): void {
        $this->resetAfterTest();
        $this->setGuestUser();
        $guest = self::call(self::month());
        $this->assertTrue($guest['error']);
        $this->assertSame('calendarrangeunavailable', $guest['exception']->errorcode);

        $this->setUser(null);
        $nobody = self::call(self::month());
        $this->assertTrue($nobody['error']);
        $this->assertNotSame('calendarrangeunavailable', $nobody['exception']->errorcode);

        // The control: a real account is answered.
        $this->setUser(self::getDataGenerator()->create_user());
        $this->assertFalse(self::call(self::month())['error']);
    }

    /**
     * The Guide's one day, as the client asks for it.
     *
     * @param array $more Further arguments.
     * @return array
     */
    private static function guide_day(array $more = []): array {
        $day = self::month_start()->modify('+2 days')->format('Y-m-d');
        return $more + ['from' => $day, 'to' => $day];
    }

    /**
     * A manager of one category, enrolled in nothing, and a course with an event on the Guide's day in that category
     * and in another.
     *
     * @return array [manager, event in their category, event in the other, the category]
     */
    private function guide_world(): array {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $alpha = $generator->create_category();
        $beta = $generator->create_category();
        $ids = [];
        foreach ([$alpha, $beta] as $category) {
            $course = $generator->create_course(['category' => $category->id]);
            $ids[] = (int) $generator->create_event([
                'eventtype' => 'course',
                'courseid' => $course->id,
                'timestart' => self::at(3, 10),
            ])->id;
        }
        $manager = $generator->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $manager->id, \core\context\coursecat::instance($alpha->id)->id);
        return [$manager, $ids[0], $ids[1], $alpha];
    }

    /**
     * With `guide`, a holder gets the events of their category's courses they are not in, and nothing of another
     * category; without it, the same request answers their own calendar alone.
     *
     * @return void
     */
    public function test_the_guide_adds_a_holders_courses_and_nothing_else_does(): void {
        [$manager, $inalpha, $inbeta] = $this->guide_world();
        $this->setUser($manager);

        $guide = self::call(self::guide_day(['guide' => true]));
        $this->assertFalse($guide['error'], json_encode($guide['exception'] ?? null));
        $ids = array_column($guide['data']['events'], 'id');
        $this->assertContains($inalpha, $ids);
        $this->assertNotContains($inbeta, $ids);
        $this->assertSame(['total' => 1, 'shown' => 1, 'cut' => false], $guide['data']['added']);

        $own = self::call(self::guide_day());
        $this->assertFalse($own['error']);
        $this->assertNotContains($inalpha, array_column($own['data']['events'], 'id'), 'Without guide: the own calendar.');
        $this->assertSame(['total' => 0, 'shown' => 0, 'cut' => false], $own['data']['added']);
    }

    /**
     * The Guide asks for one day; two days with `guide` are the one refusal, before anything about the site is read,
     * while the same two days without it are answered (the control). The guest gets the refusal with `guide` too.
     *
     * @return void
     */
    public function test_a_guide_request_is_one_day_and_never_the_guests(): void {
        [$manager] = $this->guide_world();
        $this->setUser($manager);
        $start = self::month_start();
        $twodays = ['from' => $start->format('Y-m-d'), 'to' => $start->modify('+1 day')->format('Y-m-d')];

        $refused = self::call($twodays + ['guide' => true]);
        $this->assertTrue($refused['error']);
        $this->assertSame('calendarrangeunavailable', $refused['exception']->errorcode);
        $this->assertFalse(self::call($twodays)['error'], 'The control: without guide.');

        $this->setGuestUser();
        $guest = self::call(self::guide_day(['guide' => true]));
        $this->assertTrue($guest['error']);
        $this->assertSame('calendarrangeunavailable', $guest['exception']->errorcode);

        $this->setUser(null);
        $nobody = self::call(self::guide_day(['guide' => true]));
        $this->assertTrue($nobody['error']);
        $this->assertNotSame('calendarrangeunavailable', $nobody['exception']->errorcode);
    }

    /**
     * The Guide's cap: with one course more than scope::GUIDE_CAP eligible, the first GUIDE_CAP are shown and the answer
     * says it was cut; with `all`, every one is shown up to GUIDE_ALL and nothing is cut.
     *
     * @return void
     */
    public function test_the_cap_and_load_all(): void {
        [$manager, , , $alpha] = $this->guide_world();
        $generator = self::getDataGenerator();
        for ($i = 1; $i <= scope::GUIDE_CAP; $i++) {
            $course = $generator->create_course(['category' => $alpha->id]);
            $generator->create_event(['eventtype' => 'course', 'courseid' => $course->id, 'timestart' => self::at(3, 11)]);
        }
        $this->setUser($manager);

        $capped = self::call(self::guide_day(['guide' => true]));
        $this->assertFalse($capped['error'], json_encode($capped['exception'] ?? null));
        $this->assertSame(['total' => scope::GUIDE_CAP + 1, 'shown' => scope::GUIDE_CAP, 'cut' => true], $capped['data']['added']);
        $this->assertCount(scope::GUIDE_CAP, array_unique(array_column($capped['data']['events'], 'courseid')));

        $all = self::call(self::guide_day(['guide' => true, 'all' => true]));
        $this->assertFalse($all['error']);
        $whole = ['total' => scope::GUIDE_CAP + 1, 'shown' => scope::GUIDE_CAP + 1, 'cut' => false];
        $this->assertSame($whole, $all['data']['added']);
        $this->assertCount(scope::GUIDE_CAP + 1, array_unique(array_column($all['data']['events'], 'courseid')));
    }

    /**
     * With the site setting off the Guide is not offered: a holder posting `guide` is answered exactly as a non-holder
     * is (their own calendar, nothing added); the control with the setting on adds the course.
     *
     * @return void
     */
    public function test_the_guide_is_answered_as_a_non_holder_while_the_site_does_not_offer_it(): void {
        [$manager, $inalpha] = $this->guide_world();
        $this->setUser($manager);

        set_config(\theme_dimensions\local\calendar\page::GUIDE_SETTING, '0', 'theme_dimensions');
        $off = self::call(self::guide_day(['guide' => true]));
        $this->assertFalse($off['error'], json_encode($off['exception'] ?? null));
        $this->assertNotContains($inalpha, array_column($off['data']['events'], 'id'));
        $this->assertSame(['total' => 0, 'shown' => 0, 'cut' => false], $off['data']['added']);

        $stranger = self::getDataGenerator()->create_user();
        $this->setUser($stranger);
        $nonholder = self::call(self::guide_day(['guide' => true]));
        $this->assertSame($nonholder['data']['added'], $off['data']['added'], 'The same answer as a non-holder.');
        $this->assertSame(array_column($nonholder['data']['events'], 'id'), array_column($off['data']['events'], 'id'));

        set_config(\theme_dimensions\local\calendar\page::GUIDE_SETTING, '1', 'theme_dimensions');
        $this->setUser($manager);
        $on = self::call(self::guide_day(['guide' => true]));
        $this->assertContains($inalpha, array_column($on['data']['events'], 'id'), 'The control: the setting on.');
        $this->assertSame(['total' => 1, 'shown' => 1, 'cut' => false], $on['data']['added']);
    }
}
