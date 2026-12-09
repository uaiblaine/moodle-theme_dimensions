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
 * Theme Dimensions - Tests for the programs of the Trilhas view's service
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\page;
use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\trails;
use theme_dimensions\local\programfixture;
use theme_dimensions\local\programs\programshapes;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');
require_once(__DIR__ . '/../local/programfixture.php');
require_once(__DIR__ . '/../local/programs/programshapes.php');

/**
 * The service answers a viewer's own programs, refuses the request that names a trail and a program together before
 * any login, and answers a program that is not the viewer's exactly as one that does not exist.
 *
 * Every refusal stands beside a control that is answered in the same test. The fixtures are tool_muprog's own, so the
 * tests skip where it is not installed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(get_calendar_trails::class)]
final class get_calendar_trails_programs_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;
    use programfixture;
    use programshapes;

    /** @var string The service. */
    private const NAME = 'theme_dimensions_get_calendar_trails';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget();
        $this->programs_or_skip();
    }

    #[\Override]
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
     * The error code execute() throws, as the current user; '' when it answers.
     *
     * @param int $trail The trail argument.
     * @param int $program The program argument.
     * @return string
     */
    private static function refusal_of(int $trail, int $program): string {
        self::forget();
        try {
            get_calendar_trails::execute('2027-03', $trail, false, 0, true, 1, $program);
            return '';
        } catch (\moodle_exception $exception) {
            return $exception->errorcode;
        }
    }

    /**
     * A program of one attendance step the user is allocated to, running through the months asked.
     *
     * @param string $name The program's name.
     * @param \stdClass $user The learner.
     * @return \stdClass The program.
     */
    private function enrolled_program(string $name, \stdClass $user): \stdClass {
        $program = $this->shaped($name, [['attendance' => 'Aula']]);
        $this->allocate($program, $user, ['timestart' => make_timestamp(2027, 3, 1, 12)]);
        return $program;
    }

    /**
     * Core calls execute() with the validated values in the order the parameters are declared, by position: a parameter
     * added in the middle hands every later argument the wrong value.
     *
     * @return void
     */
    public function test_the_parameters_are_declared_in_the_order_execute_takes_them(): void {
        $declared = array_keys(get_calendar_trails::execute_parameters()->keys);
        $taken = array_map(
            static fn(\ReflectionParameter $parameter): string => $parameter->getName(),
            (new \ReflectionMethod(get_calendar_trails::class, 'execute'))->getParameters()
        );
        $this->assertSame($taken, $declared);
    }

    /**
     * A trail and a program together are the request's shape: refused before login, as a bad month is, and by the call
     * path for an account; each alone passes the shape.
     *
     * @return void
     */
    public function test_a_trail_and_a_program_together_are_refused_before_login(): void {
        $user = self::getDataGenerator()->create_user();
        $program = $this->enrolled_program('Alpha', $user);

        $this->setUser(null);
        $this->assertSame('calendarrangeunavailable', self::refusal_of(5, (int) $program->id), 'nobody, both');
        $this->assertSame('calendarrangeunavailable', self::refusal_of(-5, -7), 'nobody, both, negative');
        // The controls: either alone reaches require_login(), which is the next step for nobody.
        $this->assertSame('redirecterrordetected', self::refusal_of(5, 0), 'nobody, a trail alone');
        $this->assertSame('redirecterrordetected', self::refusal_of(0, (int) $program->id), 'nobody, a program alone');

        $this->setUser($user);
        $both = self::call(['month' => '2027-03', 'trail' => 5, 'program' => (int) $program->id]);
        $this->assertTrue($both['error']);
        $this->assertSame('calendarrangeunavailable', $both['exception']->errorcode);
        $this->assertArrayNotHasKey('data', $both);
        $alone = self::call(['month' => '2027-03', 'program' => (int) $program->id]);
        $this->assertFalse($alone['error'], json_encode($alone['exception'] ?? null));
        $this->assertSame([(int) $program->id], array_column($alone['data']['trails'], 'id'));
    }

    /**
     * Another account's program id is no refusal and names nothing: the answer is the one a program that does not exist
     * gets, rows and picker alike, and the owner is answered the row with the same request.
     *
     * @return void
     */
    public function test_another_users_program_answers_like_a_missing_one(): void {
        $generator = self::getDataGenerator();
        $ana = $generator->create_user();
        $bia = $generator->create_user();
        $mine = $this->enrolled_program('Of Ana', $ana);
        $this->enrolled_program('Of Bia', $bia);

        $this->setUser($bia);
        $theirs = self::call(['month' => '2027-03', 'program' => (int) $mine->id]);
        $missing = self::call(['month' => '2027-03', 'program' => 987654]);
        $this->assertFalse($theirs['error']);
        $this->assertFalse($missing['error']);
        $this->assertSame([], $theirs['data']['trails']);
        $this->assertSame(json_encode($missing['data']), json_encode($theirs['data']));
        $this->assertStringNotContainsString('Of Ana', json_encode($theirs['data']));
        $this->assertSame(['Of Bia'], array_column($theirs['data']['options'], 'name'), 'The picker holds Bia\'s own.');

        // The control: the owner asks for it and is answered the row.
        $this->setUser($ana);
        $owner = self::call(['month' => '2027-03', 'program' => (int) $mine->id]);
        $this->assertSame(['Of Ana'], array_column($owner['data']['trails'], 'name'));
    }

    /**
     * The guest and a visitor are refused with the one refusal, beside an account answered; the guest holding an
     * allocation row no door of muprog's gives it is refused too.
     *
     * @return void
     */
    public function test_the_guest_and_a_visitor_are_refused(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $program = $this->enrolled_program('Alpha', $user);
        $row = $DB->get_record('tool_muprog_allocation', ['userid' => $user->id]);
        unset($row->id);
        $row->userid = guest_user()->id;
        $DB->insert_record('tool_muprog_allocation', $row);

        $this->setUser($user);
        $this->assertFalse(self::call(['month' => '2027-03', 'program' => (int) $program->id])['error'], 'Control.');

        $this->setGuestUser();
        $guest = self::call(['month' => '2027-03', 'program' => (int) $program->id]);
        $this->assertTrue($guest['error']);
        $this->assertSame('calendarrangeunavailable', $guest['exception']->errorcode);
        $this->assertArrayNotHasKey('data', $guest);

        $this->setUser(null);
        $visitor = self::call(['month' => '2027-03', 'program' => (int) $program->id]);
        $this->assertTrue($visitor['error']);
        $this->assertArrayNotHasKey('data', $visitor);
    }

    /**
     * The switch "Programs in Trails" takes the programs out of the answer and leaves the view; the view's own switch
     * still refuses everything.
     *
     * @return void
     */
    public function test_the_programs_switch_and_the_views_switch(): void {
        $user = self::getDataGenerator()->create_user();
        $program = $this->enrolled_program('Alpha', $user);
        $this->setUser($user);
        $this->assertSame([(int) $program->id], array_column(self::call(['month' => '2027-03'])['data']['trails'], 'id'));

        set_config(\theme_dimensions\local\programs\programs::SETTING, '0', 'theme_dimensions');
        $off = self::call(['month' => '2027-03']);
        $this->assertFalse($off['error'], 'The view is on, only its programs are off.');
        $this->assertSame([], $off['data']['trails']);
        $this->assertSame([], $off['data']['options']);

        set_config(\theme_dimensions\local\programs\programs::SETTING, '1', 'theme_dimensions');
        set_config(page::TRAILS_SETTING, '0', 'theme_dimensions');
        $this->assertTrue(self::call(['month' => '2027-03'])['error']);
    }

    /**
     * The service's return structure is an allowlist, key for key: what the builder gives is what the structure holds,
     * so a key added to the builder and not declared here is dropped by core's cleaning and fails this test, and every
     * key declared is written by the builder.
     *
     * @return void
     */
    public function test_the_return_structure_declares_every_key_the_builder_writes(): void {
        $user = self::getDataGenerator()->create_user();
        $course = $this->course('Course step', ['startdate' => make_timestamp(2027, 3, 3, 12)]);
        $program = $this->shaped('Alpha', [
            [
                'set' => 'Electives',
                'type' => 'atleast',
                'min' => 1,
                'children' => [['course' => $course], ['attendance' => 'Aula']],
            ],
        ]);
        $this->allocate($program, $user, ['timestart' => make_timestamp(2027, 3, 1, 12)]);
        $this->setUser($user);

        self::forget();
        $built = trails::answer(trails::month_window('2027-03', 1), scope::for_viewer(), 0, false, time());
        $this->assertNotSame([], $built['trails'], 'Control: the program is a row.');
        $this->assertNotSame([], $built['trails'][0]['groups'], 'Control: its set is a heading.');
        $this->assertNotSame([], $built['trails'][0]['steps']);
        $this->assertNotSame([], $built['options']);

        $cleaned = external_api::clean_returnvalue(get_calendar_trails::execute_returns(), $built);
        $this->assertSame(json_encode(self::sorted($built)), json_encode(self::sorted($cleaned)));
    }

    /**
     * Every key of an answer, recursively, in one order, so the comparison does not read the builder's key order.
     *
     * @param mixed $value The value.
     * @return mixed The same, with every associative array's keys sorted.
     */
    private static function sorted(mixed $value): mixed {
        if (!is_array($value)) {
            return $value;
        }
        $value = array_map([self::class, 'sorted'], $value);
        if (array_is_list($value)) {
            return $value;
        }
        ksort($value);
        return $value;
    }
}
