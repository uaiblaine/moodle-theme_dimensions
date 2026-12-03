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
 * Theme Dimensions - Tests for the Trilhas view's service
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_course\customfield\course_handler;
use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\trails;
use theme_dimensions\local\card\cover;
use theme_dimensions\local\landingfields;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');

/**
 * The service answers a logged-in account through core's own call path, and every miss with one refusal.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(get_calendar_trails::class)]
final class get_calendar_trails_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;

    /** @var string The service. */
    private const NAME = 'theme_dimensions_get_calendar_trails';

    /**
     * Skip without the module.
     */
    protected function setUp(): void {
        parent::setUp();
        if (\core_component::get_component_directory('mod_subcourse') === null) {
            $this->markTestSkipped('mod_subcourse is not installed.');
        }
        $this->resetAfterTest();
    }

    /**
     * resetAfterTest() does not restore superglobals: drop the sesskey the calls plant.
     *
     * @return void
     */
    protected function tearDown(): void {
        unset($_POST['sesskey']);
        parent::tearDown();
    }

    /**
     * Call the service as the client does.
     *
     * @param array $args The arguments.
     * @return array call_external_function()'s answer.
     */
    private static function call(array $args): array {
        self::forget();
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function(self::NAME, $args, true);
    }

    /**
     * A trail of one step in March 2027 whose names carry markup.
     *
     * @return \stdClass The trail course.
     */
    private function seed(): \stdClass {
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        $generator = self::getDataGenerator();
        $ref = $generator->create_course([
            'fullname' => 'Fire & <b>rescue</b>',
            'startdate' => make_timestamp(2027, 3, 2, 12),
            'enddate' => make_timestamp(2027, 3, 20, 12),
        ]);
        $trail = $generator->create_course(['fullname' => 'Trilha <i>um</i>']);
        course_handler::create()->instance_form_save((object) [
            'id' => $trail->id,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_TRAIL,
        ]);
        $generator->create_module('subcourse', ['course' => $trail->id, 'refcourse' => $ref->id, 'name' => 'Passo <b>1</b>']);
        // Open to self enrolment: the view shows a trail to an account with no tie to it only where it may enrol.
        $this->enable_instance((int) $trail->id, 'self', ['customint6' => 1]);
        return $trail;
    }

    /**
     * The switch that turns the trails view off turns the service off too, with the one refusal.
     *
     * @return void
     */
    public function test_a_site_with_the_trails_view_off_answers_nothing(): void {
        $this->seed();
        $this->setUser(self::getDataGenerator()->create_user());
        $this->assertFalse(self::call(['month' => '2027-03'])['error'], 'Control: on, it answers.');

        set_config(\theme_dimensions\local\calendar\page::TRAILS_SETTING, '0', 'theme_dimensions');
        $result = self::call(['month' => '2027-03']);
        $this->assertTrue($result['error']);
        $this->assertArrayNotHasKey('data', $result);
    }

    /**
     * The answer comes through core's call path, in the plain spelling and with no markup.
     *
     * @return void
     */
    public function test_the_answer(): void {
        $trail = $this->seed();
        $this->setUser(self::getDataGenerator()->create_user());

        $result = self::call(['month' => '2027-03']);

        $this->assertFalse($result['error'], json_encode($result['exception'] ?? null));
        $data = $result['data'];
        $this->assertSame('2027-03-01', $data['from']);
        $this->assertSame([(int) $trail->id], array_column($data['trails'], 'id'));
        $this->assertSame('Trilha um', $data['trails'][0]['name']);
        $this->assertSame('Passo 1', $data['trails'][0]['steps'][0]['name']);
        $this->assertSame('Fire & rescue', $data['trails'][0]['steps'][0]['coursename']);
        // The step's cover, here the renderer's for a course with no image: a data URI, which PARAM_URL would refuse.
        $this->assertStringStartsWith(cover::PREFIX, $data['trails'][0]['steps'][0]['image']);
        $json = json_encode($data);
        $this->assertStringNotContainsString('<', $json);

        // A trail id kept, and one that is no trail: the second names nothing.
        $this->assertCount(1, self::call(['month' => '2027-03', 'trail' => (int) $trail->id])['data']['trails']);
        $none = self::call(['month' => '2027-03', 'trail' => 987654]);
        $this->assertFalse($none['error']);
        $this->assertSame([], $none['data']['trails']);
    }

    /**
     * Every miss, of the request's shape or of the site, is the same refusal; the guest is refused, nobody is sent to
     * require_login().
     *
     * @return void
     */
    public function test_every_miss_is_the_same_refusal(): void {
        $this->seed();
        $hidden = self::getDataGenerator()->create_category(['visible' => 0]);
        $this->setUser(self::getDataGenerator()->create_user());

        $cases = [
            'malformed' => ['month' => 'march'],
            'month 13' => ['month' => '2027-13'],
            'year 1899' => ['month' => '1899-12'],
            'hidden category' => ['month' => '2027-03', 'categoryid' => (int) $hidden->id],
            'no such category' => ['month' => '2027-03', 'categoryid' => 987654],
        ];
        foreach ($cases as $name => $args) {
            $result = self::call($args);
            $this->assertTrue($result['error'], $name);
            $this->assertSame('calendarrangeunavailable', $result['exception']->errorcode, $name);
        }

        $this->setGuestUser();
        $guest = self::call(['month' => '2027-03']);
        $this->assertTrue($guest['error']);
        $this->assertSame('calendarrangeunavailable', $guest['exception']->errorcode);

        $this->setUser(null);
        $nobody = self::call(['month' => '2027-03']);
        $this->assertTrue($nobody['error']);
        $this->assertNotSame('calendarrangeunavailable', $nobody['exception']->errorcode);
        // The shape is refused before require_login(): core's call path turns nobody away first, so execute() itself.
        foreach (['malformed' => 'march', 'month 13' => '2027-13', 'year 1899' => '1899-12'] as $name => $month) {
            $this->assertSame('calendarrangeunavailable', self::refusal_of($month, 1), "nobody, {$name}");
        }
        $this->assertSame('redirecterrordetected', self::refusal_of('2027-03', 1), 'Control: nobody, a real month.');

        // The control: a real account is answered.
        $this->setUser(self::getDataGenerator()->create_user());
        $this->assertFalse(self::call(['month' => '2027-03'])['error']);
    }

    /**
     * The month and the next come through the same service as the month alone: the answer trails::answer() gives over
     * the two months' window.
     *
     * @return void
     */
    public function test_two_months_are_the_window_of_both(): void {
        $trail = $this->seed();
        $this->setUser(self::getDataGenerator()->create_user());

        $one = self::call(['month' => '2027-02']);
        $this->assertFalse($one['error']);
        $this->assertSame(['2027-02-01', '2027-02-28', []], [$one['data']['from'], $one['data']['to'], $one['data']['trails']]);

        $two = self::call(['month' => '2027-02', 'months' => trails::OPENING]);
        $this->assertFalse($two['error'], json_encode($two['exception'] ?? null));
        $this->assertSame(['2027-02-01', '2027-03-31'], [$two['data']['from'], $two['data']['to']]);
        $this->assertSame([(int) $trail->id], array_column($two['data']['trails'], 'id'), 'March\'s trail, from February.');
        self::forget();
        $expected = trails::answer(trails::month_window('2027-02', 2), scope::for_viewer(), 0, false, time());
        $this->assertSame(array_column($expected['trails'], 'id'), array_column($two['data']['trails'], 'id'));
        $this->assertSame([$expected['from'], $expected['to']], [$two['data']['from'], $two['data']['to']]);
    }

    /**
     * Three months, the most one answer covers (trails::MONTHS), are the window of all three, across a year end too:
     * the count reaches the window whole, and a trail of the third month is in the answer.
     *
     * @return void
     */
    public function test_three_months_are_the_window_of_all_three(): void {
        $trail = $this->seed();
        $this->setUser(self::getDataGenerator()->create_user());

        $this->assertSame(3, trails::MONTHS);
        $three = self::call(['month' => '2027-01', 'months' => 3]);
        $this->assertFalse($three['error'], json_encode($three['exception'] ?? null));
        $this->assertSame(['2027-01-01', '2027-03-31'], [$three['data']['from'], $three['data']['to']]);
        $this->assertSame([(int) $trail->id], array_column($three['data']['trails'], 'id'), 'March\'s trail, from January.');
        // The 92 days of November to January, across the year end.
        $yearend = self::call(['month' => '2026-11', 'months' => 3]);
        $this->assertFalse($yearend['error'], json_encode($yearend['exception'] ?? null));
        $this->assertSame(['2026-11-01', '2027-01-31'], [$yearend['data']['from'], $yearend['data']['to']]);
        self::forget();
        $expected = trails::answer(trails::month_window('2027-01', 3), scope::for_viewer(), 0, false, time());
        $this->assertSame(array_column($expected['trails'], 'id'), array_column($three['data']['trails'], 'id'));
        $this->assertSame([$expected['from'], $expected['to']], [$three['data']['from'], $three['data']['to']]);
    }

    /**
     * A count of months outside 1 to trails::MONTHS is the request's shape: refused before login, as a month that is
     * none is. Core's call path turns a logged-out caller away before execute() runs, so the logged-out half calls
     * execute() itself: the refusal comes before require_login() would send anybody to the login page.
     *
     * @return void
     */
    public function test_a_count_of_months_outside_one_to_three_is_refused_before_login(): void {
        $this->seed();
        $this->setUser(null);
        foreach ([0, -1, trails::MONTHS + 1, 12] as $months) {
            $this->assertSame('calendarrangeunavailable', self::refusal_of('2027-03', $months), "nobody, {$months}");
        }
        // The control: with a count in range, nobody reaches require_login().
        $this->assertSame('redirecterrordetected', self::refusal_of('2027-03', trails::MONTHS), 'nobody, in range');

        $this->setUser(self::getDataGenerator()->create_user());
        foreach ([0, -1, trails::MONTHS + 1, 12] as $months) {
            $result = self::call(['month' => '2027-03', 'months' => $months]);
            $this->assertTrue($result['error'], "an account, {$months}");
            $this->assertSame('calendarrangeunavailable', $result['exception']->errorcode, "an account, {$months}");
        }
        $this->assertFalse(self::call(['month' => '2027-03', 'months' => 1])['error'], 'Control: an account is answered.');
    }

    /**
     * The error code execute() throws for a month and a count, as the current user; '' when it answers.
     *
     * @param string $month The month.
     * @param int $months The count of months.
     * @return string
     */
    private static function refusal_of(string $month, int $months): string {
        self::forget();
        try {
            get_calendar_trails::execute($month, 0, false, 0, true, $months);
            return '';
        } catch (\moodle_exception $exception) {
            return $exception->errorcode;
        }
    }
}
