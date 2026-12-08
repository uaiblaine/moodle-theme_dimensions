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
 * Theme Dimensions - The Guide's room web service
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\rooms;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../local/calendar/fixture.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * The room service answers a room's access data to a reader core lets see the activity, and refuses every other cmid
 * with one refusal: a missing module, a course the reader is not in, a hidden activity and a module that is no room.
 *
 * Every call goes through core's own call path with a session key, as the client's. Each refusal has its control in the
 * same test: the same cmid answered for a reader core admits.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(get_guide_room::class)]
#[CoversClass(rooms::class)]
final class get_guide_room_test extends \advanced_testcase {
    use \theme_dimensions\local\calendar\fixture;

    /** @var string The service. */
    private const NAME = 'theme_dimensions_get_guide_room';

    /** @var string The calendar's one refusal. */
    private const REFUSAL = 'calendarrangeunavailable';

    /** @var string[] The answer's keys, the allowlist. */
    private const KEYS = ['provider', 'openingtime', 'closingtime', 'contacts', 'url'];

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
     * Call the service as the client does, as a user.
     *
     * @param \stdClass|null $user The reader; null for the one already set.
     * @param int $cmid The course module.
     * @return array call_external_function()'s answer.
     */
    private function call(?\stdClass $user, int $cmid): array {
        if ($user !== null) {
            $this->as_viewer($user);
        }
        self::forget_calendar();
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function(self::NAME, ['cmid' => $cmid], true);
    }

    /**
     * Assert a call was the refusal.
     *
     * @param array $result The answer.
     * @param string $case What was asked.
     * @return void
     */
    private function assert_refused(array $result, string $case): void {
        $this->assertTrue($result['error'], $case);
        $this->assertSame(self::REFUSAL, $result['exception']->errorcode, $case);
        $this->assertSame(
            get_string(self::REFUSAL, 'theme_dimensions'),
            $result['exception']->message,
            $case . ': the same message for every miss.'
        );
    }

    /**
     * A course with a room of ninety minutes, a student, a teacher who is the course's contact and a user outside it.
     *
     * @return array [the course, the room, student, teacher, outsider].
     */
    private function seed(): array {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $editingteacher = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        set_config('coursecontact', (string) $editingteacher);
        $course = $generator->create_course();
        $student = $generator->create_user();
        $teacher = $generator->create_user(['firstname' => 'Ana & <b>Bo</b>', 'lastname' => 'Lima']);
        $outsider = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $DB->insert_record('role_names', (object) [
            'roleid' => $editingteacher,
            'contextid' => \core\context\course::instance($course->id)->id,
            'name' => 'Host & <i>guide</i>',
        ]);
        $opening = self::at(3, 9);
        $room = $generator->create_module('bigbluebuttonbn', [
            'course' => $course->id,
            'openingtime' => $opening,
            'closingtime' => $opening + 5400,
            'moderatorpass' => 'moderator-secret',
            'viewerpass' => 'viewer-secret',
        ]);
        return [$course, $room, $student, $teacher, $outsider];
    }

    /**
     * The student is answered: the provider, the room's window, the course's contact in the plain spelling, the
     * activity's page; the answer's keys are the allowlist and carry none of the room's passwords.
     *
     * @return void
     */
    public function test_the_answer_is_the_allowlist(): void {
        [, $room, $student, $teacher] = $this->seed();

        $result = $this->call($student, (int) $room->cmid);

        $this->assertFalse($result['error'], json_encode($result['exception'] ?? null));
        $data = $result['data'];
        $this->assertSame(self::KEYS, array_keys($data));
        $this->assertSame(get_string('modulename', 'bigbluebuttonbn'), $data['provider']);
        $this->assertSame(self::at(3, 9), $data['openingtime']);
        $this->assertSame(self::at(3, 9) + 5400, $data['closingtime']);
        $this->assertSame([[
            'fullname' => fullname($teacher),
            'rolename' => 'Host & guide',
        ]], $data['contacts']);
        $this->assertStringContainsString('&', $data['contacts'][0]['fullname'], 'The name travels plain, never escaped.');
        $this->assertSame((new \core\url('/mod/bigbluebuttonbn/view.php', ['id' => $room->cmid]))->out(false), $data['url']);
        $json = json_encode($data);
        $this->assertStringNotContainsString('moderator-secret', $json);
        $this->assertStringNotContainsString('viewer-secret', $json);
    }

    /**
     * The guest account is refused, and nobody logged in is refused by require_login(); the control is a student.
     *
     * The course takes guests without a password and the guest role may view the room, so core would let the guest in
     * (the precondition): the refusal is the service's own.
     *
     * @return void
     */
    public function test_the_guest_and_nobody_are_refused(): void {
        global $DB;

        [$course, $room, $student] = $this->seed();
        $guestenrol = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'guest'], '*', MUST_EXIST);
        enrol_get_plugin('guest')->update_status($guestenrol, ENROL_INSTANCE_ENABLED);
        $guestrole = (int) $DB->get_field('role', 'id', ['shortname' => 'guest'], MUST_EXIST);
        assign_capability('mod/bigbluebuttonbn:view', CAP_ALLOW, $guestrole, \core\context\module::instance((int) $room->cmid));
        \course_modinfo::clear_instance_cache();
        $guest = guest_user();
        $this->assertTrue(get_fast_modinfo($course, (int) $guest->id)->get_cm((int) $room->cmid)->uservisible);
        $this->as_viewer($guest);
        $this->assertNotFalse(enrol_get_plugin('guest')->try_guestaccess($guestenrol), 'The precondition: core takes the guest.');

        $this->assert_refused($this->call($guest, (int) $room->cmid), 'the guest');
        $this->setUser(null);
        $nobody = $this->call(null, (int) $room->cmid);
        $this->assertTrue($nobody['error']);
        $this->assertNotSame(self::REFUSAL, $nobody['exception']->errorcode);
        $this->assertFalse($this->call($student, (int) $room->cmid)['error'], 'The control: a student is answered.');
    }

    /**
     * A user who is not in the course is refused; the course's student, the control, is answered.
     *
     * The second outsider holds a role in the course that lets them view the room, without an enrolment: the activity is
     * visible to them (the precondition), so the refusal is core's course gate, validate_context()'s require_login().
     *
     * @return void
     */
    public function test_a_reader_outside_the_course_is_refused(): void {
        [$course, $room, $student, , $outsider] = $this->seed();

        $this->assertFalse(get_fast_modinfo($room->course, (int) $outsider->id)->get_cm((int) $room->cmid)->uservisible);
        $this->assert_refused($this->call($outsider, (int) $room->cmid), 'a user outside the course');

        $this->setAdminUser();
        $viewer = self::getDataGenerator()->create_user();
        $roleid = create_role('Room viewer', 'roomviewer', '');
        $coursecontext = \core\context\course::instance($course->id);
        assign_capability('mod/bigbluebuttonbn:view', CAP_ALLOW, $roleid, $coursecontext);
        role_assign($roleid, (int) $viewer->id, $coursecontext);
        \course_modinfo::clear_instance_cache();
        $this->assertFalse(is_enrolled($coursecontext, (int) $viewer->id));
        $this->assertTrue(get_fast_modinfo($course, (int) $viewer->id)->get_cm((int) $room->cmid)->uservisible);
        $this->assert_refused($this->call($viewer, (int) $room->cmid), 'a role in the course without an enrolment');

        $this->assertFalse($this->call($student, (int) $room->cmid)['error'], 'The control: the student is answered.');
    }

    /**
     * A hidden room is refused to the student and answered to the teacher, who sees hidden activities.
     *
     * @return void
     */
    public function test_a_hidden_room_is_refused_to_a_student(): void {
        [, $room, $student, $teacher] = $this->seed();
        set_coursemodule_visible((int) $room->cmid, 0);
        \course_modinfo::clear_instance_cache();

        $this->assert_refused($this->call($student, (int) $room->cmid), 'a hidden room, a student');
        $this->assertFalse($this->call($teacher, (int) $room->cmid)['error'], 'The control: the teacher is answered.');
    }

    /**
     * A module that is no room (a quiz the student sees) is refused with the same message as a cmid nothing holds; the
     * room of the same course, the control, is answered.
     *
     * @return void
     */
    public function test_a_module_that_is_no_room_reads_as_a_missing_one(): void {
        global $DB;

        [$course, $room, $student] = $this->seed();
        $quiz = self::getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course_modules}') + 100;

        $this->assertTrue(get_fast_modinfo($course, (int) $student->id)->get_cm((int) $quiz->cmid)->uservisible);
        $quizresult = $this->call($student, (int) $quiz->cmid);
        $missingresult = $this->call($student, $missing);
        $this->assert_refused($quizresult, 'a quiz');
        $this->assert_refused($missingresult, 'a missing cmid');
        $this->assertSame($missingresult['exception']->message, $quizresult['exception']->message);
        $this->assertFalse($this->call($student, (int) $room->cmid)['error'], 'The control: the room is answered.');
    }

    /**
     * A Jitsi room is answered with its window and none of its tokens, where mod_jitsi is installed.
     *
     * @return void
     */
    public function test_a_jitsi_room_carries_no_token(): void {
        global $DB;

        if (!$DB->get_manager()->table_exists('jitsi')) {
            $this->markTestSkipped('mod_jitsi is not installed.');
        }
        [$course, , $student] = $this->seed();
        $opening = self::at(6, 14);
        $room = self::getDataGenerator()->create_module('jitsi', [
            'course' => $course->id,
            'timeopen' => $opening,
            'timeclose' => $opening + HOURSECS,
            'token' => 'token-secret',
            'tokeninterno' => 'internal-secret',
            'tokeninvitacion' => 'invitation-secret',
        ]);

        $result = $this->call($student, (int) $room->cmid);

        $this->assertFalse($result['error'], json_encode($result['exception'] ?? null));
        $this->assertSame(self::KEYS, array_keys($result['data']));
        $this->assertSame([$opening, $opening + HOURSECS], [$result['data']['openingtime'], $result['data']['closingtime']]);
        $json = json_encode($result['data']);
        foreach (['token-secret', 'internal-secret', 'invitation-secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
    }
}
