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
 * Theme Dimensions - The Guide's live status web service
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_external\external_api;
use local_unlistedcourses\category_discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\live;
use theme_dimensions\local\calendar\page;
use theme_dimensions\local\calendar\scope;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../local/calendar/fixture.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * The live service answers what a provider reports of a course module only to a reader whose Guide holds its course
 * and who sees the activity; every other course module is left out alike. The count and the alert are each told to
 * their own reader. Every call goes through core's own call path with a session key, as the client's; each refusal has
 * its control in the same test.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(get_guide_live::class)]
#[CoversClass(live::class)]
#[CoversClass(scope::class)]
final class get_guide_live_test extends \advanced_testcase {
    use \theme_dimensions\local\calendar\fixture;

    /** @var string The service. */
    private const NAME = 'theme_dimensions_get_guide_live';

    /** @var string The calendar's one refusal. */
    private const REFUSAL = 'calendarrangeunavailable';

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
     * @param \stdClass|null $user The reader; null for the one already set.
     * @param int[] $cmids The course modules.
     * @param array $more Further arguments.
     * @return array call_external_function()'s answer.
     */
    private function call(?\stdClass $user, array $cmids, array $more = []): array {
        if ($user !== null) {
            $this->as_viewer($user);
        }
        self::forget_calendar();
        $_POST['sesskey'] = sesskey();
        return external_api::call_external_function(self::NAME, ['cmids' => $cmids] + $more, true);
    }

    /**
     * The answer's items keyed by course module.
     *
     * @param array $result A successful answer.
     * @return array Cmid => item.
     */
    private function items(array $result): array {
        $this->assertFalse($result['error'], json_encode($result['exception'] ?? null));
        return array_column($result['data']['items'], null, 'cmid');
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
    }

    /**
     * The id of a core role.
     *
     * @param string $shortname The role's short name.
     * @return int
     */
    private static function role(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * Put an attempt in progress on a quiz, as a learner starting it would leave it.
     *
     * @param int $quizid The quiz.
     * @param int $userid The learner.
     * @param string $state The attempt's state.
     * @param int $preview 1 for a teacher's preview.
     * @return void
     */
    private static function attempt(int $quizid, int $userid, string $state = 'inprogress', int $preview = 0): void {
        global $DB;
        static $unique = 900000;
        $DB->insert_record('quiz_attempts', (object) [
            'quiz' => $quizid,
            'userid' => $userid,
            'attempt' => ++$unique - 900000,
            'uniqueid' => $unique,
            'layout' => '',
            'state' => $state,
            'preview' => $preview,
            'timestart' => time() - 300,
            'timemodified' => time() - 300,
        ]);
    }

    /**
     * Two categories, a course in each, a quiz with an attempt in progress in the first course, a student and a teacher of
     * it, and a user enrolled nowhere.
     *
     * @return array [course, quiz, student, teacher, outsider, other course, its quiz, category, other category]
     */
    private function world(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $alpha = $generator->create_category(['name' => 'Alpha']);
        $beta = $generator->create_category(['name' => 'Beta']);
        $course = $generator->create_course(['category' => $alpha->id]);
        $other = $generator->create_course(['category' => $beta->id]);
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $otherquiz = $generator->create_module('quiz', ['course' => $other->id]);
        $student = $generator->create_user();
        $teacher = $generator->create_user();
        $outsider = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        self::attempt((int) $quiz->id, (int) $student->id);
        self::attempt((int) $otherquiz->id, (int) $outsider->id);
        return [$course, $quiz, $student, $teacher, $outsider, $other, $otherquiz, $alpha, $beta];
    }

    /**
     * Nobody logged in is refused by require_login(), the guest by the service; the control is the student, answered.
     *
     * @return void
     */
    public function test_nobody_and_the_guest_are_refused(): void {
        [, $quiz, $student] = $this->world();

        $this->setUser(null);
        $nobody = $this->call(null, [(int) $quiz->cmid]);
        $this->assertTrue($nobody['error']);
        $this->assertNotSame(self::REFUSAL, $nobody['exception']->errorcode, 'require_login() refuses first.');
        $this->assert_refused($this->call(guest_user(), [(int) $quiz->cmid]), 'the guest');
        $this->assertArrayHasKey((int) $quiz->cmid, $this->items($this->call($student, [(int) $quiz->cmid])), 'The control.');
    }

    /**
     * A site that switched the Guide off refuses; switched on again, the same call is answered.
     *
     * @return void
     */
    public function test_a_guide_switched_off_is_refused(): void {
        [, $quiz, $student] = $this->world();

        set_config(page::GUIDE_SETTING, '0', 'theme_dimensions');
        $this->assert_refused($this->call($student, [(int) $quiz->cmid]), 'the Guide off');
        set_config(page::GUIDE_SETTING, '1', 'theme_dimensions');
        $this->assertArrayHasKey((int) $quiz->cmid, $this->items($this->call($student, [(int) $quiz->cmid])), 'The control.');
    }

    /**
     * With calendar_adminseesall on, a reader whose calendar holds every course (moodle/calendar:manageentries at the
     * system) and who may enter every course as staff is answered nothing of a course in a category local_unlistedcourses holds
     * unlisted; the course of a listed category, the control, is answered.
     *
     * @return void
     */
    public function test_calendar_adminseesall_answers_no_unlisted_course(): void {
        [$course, $quiz, , , , , $otherquiz, $alpha] = $this->world();
        set_config('calendar_adminseesall', 1);
        $system = \core\context\system::instance();
        $roleid = self::getDataGenerator()->create_role();
        foreach (['moodle/calendar:manageentries', 'moodle/course:view', 'mod/quiz:view'] as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $system->id, true);
        }
        $seer = self::getDataGenerator()->create_user();
        role_assign($roleid, $seer->id, $system->id);
        $this->set_category_state((int) $alpha->id, category_discoverability::STATE_UNLISTED);

        $this->as_viewer($seer);
        $this->assertFalse(scope::guide_holder(), 'The precondition: no holder, core\'s own calendar courses.');
        $this->assertArrayHasKey((int) $course->id, scope::for_viewer()->courses, 'The precondition: core\'s calendar holds it.');
        $items = $this->items($this->call($seer, [(int) $quiz->cmid, (int) $otherquiz->cmid]));
        $this->assertArrayNotHasKey((int) $quiz->cmid, $items, 'A course of an unlisted category.');
        $this->assertArrayHasKey((int) $otherquiz->cmid, $items, 'The control: a listed category.');
    }

    /**
     * With calendar_adminseesall on, a holder of moodle/calendar:manageentries enrolled nowhere and with no way in as
     * staff is answered nothing of a visible course of a listed category; given moodle/course:view, the control, they are.
     *
     * @return void
     */
    public function test_calendar_adminseesall_needs_a_way_in(): void {
        [$course, $quiz] = $this->world();
        set_config('calendar_adminseesall', 1);
        $system = \core\context\system::instance();
        $roleid = self::getDataGenerator()->create_role();
        foreach (['moodle/calendar:manageentries', 'mod/quiz:view'] as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $system->id, true);
        }
        $seer = self::getDataGenerator()->create_user();
        role_assign($roleid, $seer->id, $system->id);

        $this->as_viewer($seer);
        $this->assertArrayHasKey((int) $course->id, scope::for_viewer()->courses, 'The precondition: core\'s calendar holds it.');
        $this->assertArrayNotHasKey((int) $quiz->cmid, $this->items($this->call($seer, [(int) $quiz->cmid])), 'No way in.');

        $this->setAdminUser();
        assign_capability('moodle/course:view', CAP_ALLOW, $roleid, $system->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertArrayHasKey((int) $quiz->cmid, $this->items($this->call($seer, [(int) $quiz->cmid])), 'The control: staff.');
    }

    /**
     * A hidden course's activity is answered to its teacher, who sees hidden courses, and not to its student: core's
     * calendar courses already leave it out for them (enrol_get_users_courses() drops a hidden course without
     * moodle/course:viewhiddencourses), which this test pins.
     *
     * @return void
     */
    public function test_a_hidden_course_is_answered_to_its_teacher_alone(): void {
        [$course, $quiz, $student, $teacher] = $this->world();
        course_change_visibility((int) $course->id, false);

        $this->as_viewer($student);
        $this->assertArrayNotHasKey((int) $course->id, scope::for_viewer()->courses, 'Core\'s fact: not for its student.');
        $this->assertArrayNotHasKey((int) $quiz->cmid, $this->items($this->call($student, [(int) $quiz->cmid])), 'A student.');
        $this->as_viewer($teacher);
        $this->assertArrayHasKey((int) $course->id, scope::for_viewer()->courses, 'Core\'s fact: held for its teacher.');
        $this->assertArrayHasKey((int) $quiz->cmid, $this->items($this->call($teacher, [(int) $quiz->cmid])), 'The control.');
    }

    /**
     * Fifty-one course modules are refused before anything is read (even before the login: nobody logged in gets the
     * service's refusal, not require_login()'s); fifty are answered.
     *
     * @return void
     */
    public function test_more_than_the_cap_is_refused_before_any_read(): void {
        [, $quiz, $student] = $this->world();
        $many = array_merge([(int) $quiz->cmid], range(1000001, 1000000 + live::MAX));

        $this->assertCount(live::MAX + 1, $many);
        // The external route answers servicerequireslogin to nobody before execute() runs, so the cap is read by
        // calling execute() itself: it refuses the shape before require_login(), and says nothing about the site.
        $this->setUser(null);
        try {
            get_guide_live::execute($many);
            $this->fail('Fifty-one, nobody logged in: not refused.');
        } catch (\theme_dimensions\local\calendar\refusal $refusal) {
            $this->assertSame(self::REFUSAL, $refusal->errorcode, 'fifty-one, nobody logged in');
        }
        try {
            get_guide_live::execute(array_slice($many, 0, live::MAX));
            $this->fail('The control: fifty, nobody logged in, is refused by the login instead.');
        } catch (\theme_dimensions\local\calendar\refusal $refusal) {
            $this->fail('The control: fifty is not refused by the cap.');
        } catch (\moodle_exception $e) {
            $this->assertNotSame(self::REFUSAL, $e->errorcode, 'The control: require_login() refuses fifty.');
        }
        $this->assert_refused($this->call($student, $many), 'fifty-one, the student');
        $fifty = array_slice($many, 0, live::MAX);
        $this->assertArrayHasKey((int) $quiz->cmid, $this->items($this->call($student, $fifty)), 'The control: fifty.');
    }

    /**
     * A course module of a course outside the reader's Guide, a hidden one, a missing one and one of a module that is no
     * provider are all left out, alike; the quiz the reader sees, asked in the same call, is answered.
     *
     * @return void
     */
    public function test_out_of_scope_hidden_missing_and_unknown_are_left_out_alike(): void {
        global $DB;

        [$course, $quiz, $student, , , , $otherquiz] = $this->world();
        $hidden = self::getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        set_coursemodule_visible((int) $hidden->cmid, 0);
        $assign = self::getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course_modules}') + 100;
        \course_modinfo::clear_instance_cache();

        $asked = [(int) $otherquiz->cmid, (int) $hidden->cmid, $missing, (int) $assign->cmid, (int) $quiz->cmid];
        $items = $this->items($this->call($student, $asked));

        $this->assertSame([(int) $quiz->cmid], array_keys($items), 'Only the quiz the student sees is answered.');
        $this->assertSame('live', $items[(int) $quiz->cmid]['state']);
        foreach ([(int) $otherquiz->cmid, (int) $hidden->cmid, $missing, (int) $assign->cmid] as $cmid) {
            $this->assertSame([], $this->items($this->call($student, [$cmid])), "cmid {$cmid} is left out alone too.");
        }
        // The other course's quiz is answered to its own reader: it was left out for the scope, not for being dead.
        $this->setAdminUser();
        self::getDataGenerator()->enrol_user($student->id, $otherquiz->course, 'student');
        $this->assertArrayHasKey((int) $otherquiz->cmid, $this->items($this->call($student, [(int) $otherquiz->cmid])));
    }

    /**
     * The count goes to a reader holding moodle/course:viewparticipants in the course and to nobody else: the student
     * is told it, then, with the capability prohibited for students there, is told the state without a number. The fact
     * itself is the same (the shared cache holds it): who is told the count is decided on each request.
     *
     * @return void
     */
    public function test_the_count_needs_viewparticipants(): void {
        [$course, $quiz, $student] = $this->world();
        $context = \core\context\course::instance((int) $course->id);

        $told = $this->items($this->call($student, [(int) $quiz->cmid]))[(int) $quiz->cmid];
        $this->assertSame(['live', 1], [$told['state'], $told['count'] ?? null], 'The control: the student is told one.');

        $this->setAdminUser();
        assign_capability('moodle/course:viewparticipants', CAP_PROHIBIT, self::role('student'), $context);
        $untold = $this->items($this->call($student, [(int) $quiz->cmid]))[(int) $quiz->cmid];
        $this->assertSame('live', $untold['state']);
        $this->assertArrayNotHasKey('count', $untold);
    }

    /**
     * In separate groups the count spans every group, so it goes only with moodle/site:accessallgroups: the
     * non-editing teacher (who may see the participants, the precondition) is told no number; the editing teacher is.
     *
     * @return void
     */
    public function test_separate_groups_count_needs_accessallgroups(): void {
        [$course, , , $teacher] = $this->world();
        $this->setAdminUser();
        $grouped = self::getDataGenerator()->create_module('quiz', ['course' => $course->id, 'groupmode' => SEPARATEGROUPS]);
        $learner = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($learner->id, $course->id, 'student');
        self::attempt((int) $grouped->id, (int) $learner->id);
        $tutor = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($tutor->id, $course->id, 'teacher');
        $context = \core\context\course::instance((int) $course->id);
        $this->assertTrue(has_capability('moodle/course:viewparticipants', $context, $tutor));
        $this->assertFalse(has_capability('moodle/site:accessallgroups', $context, $tutor));

        $untold = $this->items($this->call($tutor, [(int) $grouped->cmid]))[(int) $grouped->cmid];
        $this->assertSame('live', $untold['state']);
        $this->assertArrayNotHasKey('count', $untold);
        $told = $this->items($this->call($teacher, [(int) $grouped->cmid]))[(int) $grouped->cmid];
        $this->assertSame(1, $told['count'] ?? null, 'The control: the editing teacher is told one.');
    }

    /**
     * A finished attempt and a teacher's preview are not in progress: a quiz holding only those is idle.
     *
     * @return void
     */
    public function test_a_quiz_counts_only_attempts_in_progress(): void {
        [$course, , , $teacher, $outsider] = $this->world();
        $this->setAdminUser();
        $quiet = self::getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        self::attempt((int) $quiet->id, (int) $outsider->id, 'finished');
        self::attempt((int) $quiet->id, (int) $teacher->id, 'inprogress', 1);

        $item = $this->items($this->call($teacher, [(int) $quiet->cmid]))[(int) $quiet->cmid];
        $this->assertSame(['idle', 0, 'attempts'], [$item['state'], $item['count'] ?? null, $item['evidence']]);
        $this->assertArrayNotHasKey('alert', $item, 'A quiz never alerts.');

        $this->setAdminUser();
        self::attempt((int) $quiet->id, (int) $outsider->id, 'overdue');
        \cache::make('theme_dimensions', 'livestatus')->purge();
        $item = $this->items($this->call($teacher, [(int) $quiet->cmid]))[(int) $quiet->cmid];
        $this->assertSame(['live', 1], [$item['state'], $item['count'] ?? null], 'The control: an overdue attempt counts.');
    }

    /**
     * A holder of the Guide's capability at a category is answered about a course there they are not in, and not about
     * a course of another category; a manager of that other category, the control, is.
     *
     * @return void
     */
    public function test_a_holder_reaches_the_courses_of_their_category_only(): void {
        [, $quiz, , , , $other, $otherquiz, $alpha, $beta] = $this->world();
        $manager = self::getDataGenerator()->create_user();
        role_assign(self::role('manager'), $manager->id, \core\context\coursecat::instance((int) $alpha->id)->id);

        $items = $this->items($this->call($manager, [(int) $quiz->cmid, (int) $otherquiz->cmid]));
        $this->assertSame([(int) $quiz->cmid], array_keys($items));
        $this->assertSame(1, $items[(int) $quiz->cmid]['count'] ?? null);

        $this->setAdminUser();
        $betamanager = self::getDataGenerator()->create_user();
        role_assign(self::role('manager'), $betamanager->id, \core\context\coursecat::instance((int) $beta->id)->id);
        $this->assertSame(
            [(int) $otherquiz->cmid],
            array_keys($this->items($this->call($betamanager, [(int) $quiz->cmid, (int) $otherquiz->cmid])))
        );
        // A course override taking the capability away takes the course out.
        $this->setAdminUser();
        assign_capability(
            scope::GUIDE_CAPABILITY,
            CAP_PROHIBIT,
            self::role('manager'),
            \core\context\course::instance((int) $other->id)
        );
        $this->assertSame([], $this->items($this->call($betamanager, [(int) $otherquiz->cmid])));
    }

    /**
     * A category the reader may not narrow to is refused, as the range refuses it; no narrowing is answered.
     *
     * @return void
     */
    public function test_a_narrowing_the_reader_may_not_use_is_refused(): void {
        global $DB;

        [, $quiz, $student] = $this->world();
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course_categories}') + 100;

        $this->assert_refused($this->call($student, [(int) $quiz->cmid], ['categoryid' => $missing]), 'a missing category');
        $this->assertArrayHasKey((int) $quiz->cmid, $this->items($this->call($student, [(int) $quiz->cmid])), 'The control.');
    }

    /**
     * A Jitsi session begun more than ten minutes ago with nobody present is "should be live" for a holder of the
     * Guide's capability in the course, and for nobody else: the course's teacher sees it idle. Somebody present makes
     * it live for both, with no alert. Where mod_jitsi is installed.
     *
     * @return void
     */
    public function test_the_alert_goes_to_a_holder_only(): void {
        global $DB;

        if (!$DB->get_manager()->table_exists('jitsi_presence')) {
            $this->markTestSkipped('mod_jitsi with presence is not installed.');
        }
        [$course, , , $teacher, , , , $alpha] = $this->world();
        $room = self::getDataGenerator()->create_module('jitsi', [
            'course' => $course->id,
            'timeopen' => time() - 20 * MINSECS,
            'timeclose' => time() + 40 * MINSECS,
        ]);
        $manager = self::getDataGenerator()->create_user();
        role_assign(self::role('manager'), $manager->id, \core\context\coursecat::instance((int) $alpha->id)->id);

        $held = $this->items($this->call($manager, [(int) $room->cmid]))[(int) $room->cmid];
        $this->assertSame(['idle', 'presence', true], [$held['state'], $held['evidence'], $held['alert'] ?? null]);
        $plain = $this->items($this->call($teacher, [(int) $room->cmid]))[(int) $room->cmid];
        $this->assertSame('idle', $plain['state']);
        $this->assertArrayNotHasKey('alert', $plain, 'The teacher holds no Guide capability.');

        $this->setAdminUser();
        $DB->insert_record('jitsi_presence', (object) [
            'jitsiid' => $room->id,
            'userid' => $teacher->id,
            'sessionhash' => str_repeat('a', 64),
            'timecreated' => time() - 30,
            'timemodified' => time() - 10,
        ]);
        \cache::make('theme_dimensions', 'livestatus')->purge();
        $live = $this->items($this->call($manager, [(int) $room->cmid]))[(int) $room->cmid];
        $this->assertSame(['live', 1], [$live['state'], $live['count'] ?? null]);
        $this->assertArrayNotHasKey('alert', $live, 'Live is no alert.');
    }

    /**
     * An occupied Jitsi room with no schedule is listed to a student of its course, and to nobody outside it or while it
     * is hidden; no token, session hash or guest name of the room is in any answer. Where mod_jitsi is installed.
     *
     * @return void
     */
    public function test_an_unscheduled_room_is_listed_to_its_readers_without_secrets(): void {
        global $DB;

        if (!$DB->get_manager()->table_exists('jitsi_presence')) {
            $this->markTestSkipped('mod_jitsi with presence is not installed.');
        }
        [$course, , $student, , $outsider] = $this->world();
        $room = self::getDataGenerator()->create_module('jitsi', [
            'course' => $course->id,
            'name' => 'Open room & <b>more</b>',
            'timeopen' => 0,
            'timeclose' => 0,
            'token' => 'token-secret',
            'tokeninterno' => 'internal-secret',
            'tokeninvitacion' => 'invitation-secret',
        ]);
        $DB->insert_record('jitsi_presence', (object) [
            'jitsiid' => $room->id,
            'userid' => 0,
            'sessionhash' => 'hash-secret' . str_repeat('b', 53),
            'guestname' => 'Guest-secret',
            'timecreated' => time() - 120,
            'timemodified' => time() - 5,
        ]);

        $answer = $this->call($student, []);
        $this->assertFalse($answer['error'], json_encode($answer['exception'] ?? null));
        $this->assertCount(1, $answer['data']['unscheduled']);
        $listed = $answer['data']['unscheduled'][0];
        $this->assertSame([(int) $room->cmid, (int) $course->id, 1], [$listed['cmid'], $listed['courseid'], $listed['count']]);
        $this->assertSame('Open room & more', $listed['name'], 'The name travels plain.');
        $json = json_encode($answer['data']);
        foreach (['token-secret', 'internal-secret', 'invitation-secret', 'hash-secret', 'Guest-secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }

        $this->assertSame([], $this->call($outsider, [])['data']['unscheduled'], 'Outside the course.');
        $this->setAdminUser();
        set_coursemodule_visible((int) $room->cmid, 0);
        \course_modinfo::clear_instance_cache();
        $this->assertSame([], $this->call($student, [])['data']['unscheduled'], 'Hidden.');
    }

    /**
     * The unscheduled rooms are judged from the cached rows with a bounded scan: of rows that are all refused, the
     * first UNSCHEDULED_SCAN are judged and no more, so a row past the scan is not listed (the control is the same row
     * within it).
     *
     * @return void
     */
    public function test_the_unscheduled_scan_is_bounded(): void {
        global $DB;

        if (!$DB->get_manager()->table_exists('jitsi_presence')) {
            $this->markTestSkipped('mod_jitsi with presence is not installed.');
        }
        [$course, , $student] = $this->world();
        $room = self::getDataGenerator()->create_module('jitsi', ['course' => $course->id, 'timeopen' => 0, 'timeclose' => 0]);
        $good = ['instance' => (int) $room->id, 'course' => (int) $course->id, 'count' => 1, 'since' => time() - 60];
        $nobody = ['instance' => 999999, 'course' => 999999, 'count' => 1, 'since' => time() - 60];
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $put = static function (array $rows) use ($cache): void {
            $cache->set('jitsi_unscheduled', ['rows' => $rows, 'at' => time()]);
        };
        $scan = \theme_dimensions\local\calendar\live::UNSCHEDULED_SCAN;

        $put(array_merge(array_fill(0, $scan - 1, $nobody), [$good]));
        $this->assertCount(1, $this->call($student, [])['data']['unscheduled'], 'The control: the last row of the scan.');

        $put(array_merge(array_fill(0, $scan, $nobody), [$good]));
        $this->assertSame([], $this->call($student, [])['data']['unscheduled'], 'The row past the scan is not judged.');
    }

    /**
     * A Guide holder who is not enrolled reaches a course only through scope::guide_course() reading its row, and a
     * request decides each course once, whatever the number of its rooms and passes: with three rooms in each of two
     * courses, asked about and listed unscheduled, the course table is read twice.
     *
     * @return void
     */
    public function test_a_course_is_decided_once_per_request_for_a_guide_holder(): void {
        global $DB;

        if (!$DB->get_manager()->table_exists('jitsi_presence')) {
            $this->markTestSkipped('mod_jitsi with presence is not installed.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $category = $generator->create_category();
        $categorycontext = \core\context\coursecat::instance($category->id);
        $roleid = $generator->create_role();
        assign_capability(\theme_dimensions\local\calendar\scope::GUIDE_CAPABILITY, CAP_ALLOW, $roleid, $categorycontext->id, true);
        assign_capability('moodle/course:view', CAP_ALLOW, $roleid, $categorycontext->id, true);
        $holder = $generator->create_user();
        role_assign($roleid, $holder->id, $categorycontext->id);

        $rows = [];
        $cmids = [];
        $courses = [];
        for ($c = 0; $c < 2; $c++) {
            $course = $generator->create_course(['category' => $category->id]);
            $courses[] = (int) $course->id;
            for ($r = 0; $r < 3; $r++) {
                $room = $generator->create_module('jitsi', ['course' => $course->id, 'timeopen' => 0, 'timeclose' => 0]);
                $cmids[] = (int) $room->cmid;
                $rows[] = ['instance' => (int) $room->id, 'course' => (int) $course->id, 'count' => 1, 'since' => time() - 60];
            }
        }
        \cache::make('theme_dimensions', 'livestatus')->set('jitsi_unscheduled', ['rows' => $rows, 'at' => time()]);

        $this->as_viewer($holder);
        $this->assertFalse(is_enrolled(\core\context\course::instance($courses[0]), $holder), 'Not enrolled.');
        $reads = static function (callable $run) use ($DB): array {
            $DB->set_debug(true);
            ob_start();
            try {
                $run();
            } finally {
                $output = (string) ob_get_clean();
                $DB->set_debug(false);
            }
            // The statement of scope::course_row() alone: the course table by its alias c, read for one id.
            $pattern = '/FROM\s+' . preg_quote($DB->get_prefix(), '/') . 'course\s+c\b(?:(?!<hr).)*?WHERE\s+c\.id\s*=/s';
            preg_match_all($pattern, $output, $found);
            return $found[0];
        };
        $answer = null;
        $count = $reads(function () use (&$answer, $holder, $cmids): void {
            $answer = $this->call($holder, $cmids);
        });
        $this->assertFalse($answer['error'], json_encode($answer['exception'] ?? null));
        $this->assertCount(6, $answer['data']['unscheduled'], 'Control: the holder reaches every room.');
        $this->assertCount(6, $answer['data']['items']);
        $this->assertCount(2, $count, 'One read of the course table per course: ' . implode(' | ', $count));
    }
}
