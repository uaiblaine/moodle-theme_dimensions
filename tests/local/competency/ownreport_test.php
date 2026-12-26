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
 * Theme Dimensions - Tests for the learner's redirect to their own competency breakdown report
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\competency;

use core\context\course as course_context;
use core\context\module as module_context;
use core\context\system as system_context;
use core\context\user as user_context;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for {@see ownreport}: a learner core's breakdown report would refuse is sent to their own report, and nobody else.
 *
 * Every refusal stands beside a control that redirects, in the same method and over the same fixture. The viewer is
 * never the course's first learner, because the first one is whom core's page picks and it needs no redirect. The
 * after_config branch that performs the redirect ends the request and has no unit test; its guard is the Behat
 * scenario "A learner who is not the course's first opens the breakdown report and gets their own".
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(ownreport::class)]
final class ownreport_test extends \advanced_testcase {
    /** @var array The request's GET parameters before the test. */
    private array $get = [];

    /** @var array The request's POST parameters before the test. */
    private array $post = [];

    /** @var string|null The request method before the test. */
    private ?string $method = null;

    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The learner core's page picks when nobody is named. */
    private \stdClass $first;

    /** @var \stdClass The learner who opens the page. */
    private \stdClass $viewer;

    /** @var \stdClass A third learner. */
    private \stdClass $last;

    /**
     * Keep the request superglobals the tests write, and enrol three learners with the viewer in the middle.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->get = $_GET;
        $this->post = $_POST;
        $this->method = $_SERVER['REQUEST_METHOD'] ?? null;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->first = $generator->create_and_enrol($this->course, 'student', ['lastname' => 'Alpha']);
        $this->viewer = $generator->create_and_enrol($this->course, 'student', ['lastname' => 'Mike']);
        $this->last = $generator->create_and_enrol($this->course, 'student', ['lastname' => 'Zulu']);
        $this->setUser($this->viewer);
    }

    /**
     * Put the request superglobals back.
     *
     * @return void
     */
    protected function tearDown(): void {
        $_GET = $this->get;
        $_POST = $this->post;
        if ($this->method === null) {
            unset($_SERVER['REQUEST_METHOD']);
        } else {
            $_SERVER['REQUEST_METHOD'] = $this->method;
        }
        parent::tearDown();
    }

    /**
     * The decision for the session's user on the course's report, nobody named, unless a fact is changed.
     *
     * @param array $overrides Inputs to change: method, courseid, named, moduleid, userid, guest.
     * @return \core\url|null
     */
    private function decide(array $overrides = []): ?\core\url {
        global $USER;

        $in = $overrides + [
            'method' => 'GET',
            'courseid' => (int) $this->course->id,
            'named' => 0,
            'moduleid' => 0,
            'userid' => (int) $USER->id,
            'guest' => false,
        ];
        return ownreport::target(
            $in['method'],
            $in['courseid'],
            $in['named'],
            $in['moduleid'],
            $in['userid'],
            $in['guest']
        );
    }

    /**
     * Whether core refuses the session's user the report of one learner of the course.
     *
     * @param int $userid The learner.
     * @return bool
     */
    private function core_refuses(int $userid): bool {
        try {
            \core_competency\api::list_user_competencies_in_course((int) $this->course->id, $userid);
        } catch (\required_capability_exception $exception) {
            return true;
        }
        return false;
    }

    /**
     * Whether core refuses the session's user the competencies of an activity, which the report reads when one is named.
     *
     * @param int $cmid The activity.
     * @return bool
     */
    private function core_refuses_activity(int $cmid): bool {
        try {
            \core_competency\api::list_course_module_competencies_in_course_module($cmid);
        } catch (\require_login_exception | \required_capability_exception $exception) {
            return true;
        }
        return false;
    }

    /**
     * The id of a role.
     *
     * @param string $shortname The role's short name.
     * @return int
     */
    private function role(string $shortname): int {
        global $DB;

        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * Prohibit a capability for a role in a context.
     *
     * @param string $capability The capability.
     * @param int $roleid The role.
     * @param \core\context $context The context.
     * @return void
     */
    private function prohibit(string $capability, int $roleid, \core\context $context): void {
        assign_capability($capability, CAP_PROHIBIT, $roleid, $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();
    }

    /**
     * Let the viewer read one learner through a grant in that learner's own context, as a mentor or a parent has it.
     *
     * @param int $userid The learner.
     * @return void
     */
    private function grant_viewer_over(int $userid): void {
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability(classreport::USERVIEW, CAP_ALLOW, $roleid, system_context::instance()->id, true);
        role_assign($roleid, $this->viewer->id, user_context::instance($userid)->id);
        accesslib_clear_all_caches_for_unit_testing();
    }

    /**
     * A learner core's page would refuse, because it picks the course's first learner, is sent to their own report.
     *
     * @return void
     */
    public function test_a_learner_who_is_not_the_first_is_sent_to_their_own_report(): void {
        $context = course_context::instance($this->course->id);
        $picked = get_enrolled_users($context, classreport::GRADABLE, 0, 'u.id', null, 0, 1);
        $this->assertSame((int) $this->first->id, (int) array_key_first($picked), 'Core picks the first learner.');
        $this->assertTrue($this->core_refuses((int) $this->first->id), 'Core refuses the viewer that learner.');
        $this->assertFalse($this->core_refuses((int) $this->viewer->id), 'Core shows the viewer their own report.');

        $target = $this->decide();
        $this->assertNotNull($target);
        $this->assertSame(
            (new \core\url('/report/competency/index.php'))->out_omit_querystring(),
            $target->out_omit_querystring()
        );
        $this->assertSame(
            ['id' => (string) $this->course->id, 'user' => (string) $this->viewer->id],
            $target->params()
        );
    }

    /**
     * Naming another learner goes to the viewer's own report too, and a missing account gets the same answer.
     *
     * @return void
     */
    public function test_an_unreadable_learner_and_a_missing_account_get_the_same_answer(): void {
        global $DB;

        $own = $this->decide();
        $this->assertNotNull($own);
        $this->assertTrue($this->core_refuses((int) $this->last->id));

        $unreadable = $this->decide(['named' => (int) $this->last->id]);
        $this->assertNotNull($unreadable);
        $this->assertSame($own->out(false), $unreadable->out(false));

        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {user}') + 1000;
        $answer = $this->decide(['named' => $missing]);
        $this->assertNotNull($answer);
        $this->assertSame($unreadable->out(false), $answer->out(false));
    }

    /**
     * The redirect's own target is never redirected again, and the page it lands on is let through before any read.
     *
     * The reads are the only thing that tells the early answer from the later checks, which leave the viewer's own
     * report to core as well. Each side starts with core's context and access caches empty, so deciding has to read.
     *
     * @return void
     */
    public function test_the_viewers_own_report_is_left_alone(): void {
        global $DB;

        $target = $this->decide();
        $this->assertNotNull($target);
        $this->assertSame((string) $this->viewer->id, $target->param('user'));

        accesslib_clear_all_caches_for_unit_testing();
        $reads = $DB->perf_get_reads();
        $this->assertNull($this->decide(['named' => (int) $target->param('user')]));
        $this->assertSame($reads, $DB->perf_get_reads(), 'The viewer\'s own report is let through without a read.');

        accesslib_clear_all_caches_for_unit_testing();
        $reads = $DB->perf_get_reads();
        $this->assertNotNull($this->decide());
        $this->assertGreaterThan($reads, $DB->perf_get_reads(), 'Control: any other decision reads.');
    }

    /**
     * The activity filter is kept when the request names an activity of the course, and dropped when it names none.
     *
     * @return void
     */
    public function test_the_activity_is_kept_when_positive(): void {
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);

        $target = $this->decide(['moduleid' => (int) $page->cmid]);
        $this->assertNotNull($target);
        $this->assertSame(
            [
                'id' => (string) $this->course->id,
                'user' => (string) $this->viewer->id,
                'mod' => (string) $page->cmid,
            ],
            $target->params()
        );
        foreach ([0, -1] as $none) {
            $target = $this->decide(['moduleid' => $none]);
            $this->assertNotNull($target);
            $this->assertArrayNotHasKey('mod', $target->params());
        }
    }

    /**
     * An activity of another course keeps core's page, even for a learner of both courses.
     *
     * @return void
     */
    public function test_an_activity_of_another_course_keeps_cores_page(): void {
        $generator = $this->getDataGenerator();
        $here = $generator->create_module('page', ['course' => $this->course->id]);
        $other = $generator->create_course();
        $generator->enrol_user($this->viewer->id, $other->id, 'student');
        $there = $generator->create_module('page', ['course' => $other->id]);
        $this->assertTrue(
            is_enrolled(module_context::instance($there->cmid), (int) $this->viewer->id, classreport::GRADABLE),
            'The viewer is a learner there as well, so only the course of the activity tells the two apart.'
        );

        $this->assertNotNull($this->decide(['moduleid' => (int) $here->cmid]));
        $this->assertNull($this->decide(['moduleid' => (int) $there->cmid]));
    }

    /**
     * An activity id no row holds keeps core's page, without an exception.
     *
     * @return void
     */
    public function test_a_missing_activity_keeps_cores_page(): void {
        global $DB;

        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course_modules}') + 1000;

        $this->assertNotNull($this->decide(['moduleid' => (int) $page->cmid]));
        $this->assertNull($this->decide(['moduleid' => $missing]));
    }

    /**
     * With an activity named, who is a learner is asked in the activity's context, as core's page asks it.
     *
     * @return void
     */
    public function test_a_learner_is_judged_in_the_activity_named(): void {
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);

        $this->assertNotNull($this->decide(['moduleid' => (int) $page->cmid]));
        $this->prohibit(classreport::GRADABLE, $this->role('student'), module_context::instance($page->cmid));
        $this->assertNull($this->decide(['moduleid' => (int) $page->cmid]));
        $this->assertNotNull($this->decide(), 'The course itself still counts the viewer as a learner.');
    }

    /**
     * An activity hidden from the viewer keeps core's page, which refuses its competencies whoever is named.
     *
     * @return void
     */
    public function test_an_activity_hidden_from_the_viewer_keeps_cores_page(): void {
        $generator = $this->getDataGenerator();
        $shown = $generator->create_module('page', ['course' => $this->course->id]);
        $hidden = $generator->create_module('page', ['course' => $this->course->id, 'visible' => 0]);
        $this->assertTrue(
            is_enrolled(module_context::instance($hidden->cmid), (int) $this->viewer->id, classreport::GRADABLE),
            'The viewer is a learner of the hidden activity too, so only its visibility tells the two apart.'
        );
        $this->assertFalse($this->core_refuses_activity((int) $shown->cmid));
        $this->assertTrue($this->core_refuses_activity((int) $hidden->cmid));

        $this->assertNotNull($this->decide(['moduleid' => (int) $shown->cmid]));
        $this->assertNull($this->decide(['moduleid' => (int) $hidden->cmid]));
    }

    /**
     * An activity whose competencies core refuses the viewer keeps core's page.
     *
     * @return void
     */
    public function test_an_activity_without_its_competencies_keeps_cores_page(): void {
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);

        $this->assertNotNull($this->decide(['moduleid' => (int) $page->cmid]));
        $this->prohibit(
            classreport::COURSEVIEW[0],
            $this->role('student'),
            module_context::instance($page->cmid)
        );
        $this->assertTrue($this->core_refuses_activity((int) $page->cmid));
        $this->assertNull($this->decide(['moduleid' => (int) $page->cmid]));
        $this->assertNotNull($this->decide(), 'The course itself still shows the viewer its competencies.');
    }

    /**
     * Whoever may read the course's learners keeps core's page, a teacher who is also a learner of the course included.
     *
     * @return void
     */
    public function test_a_teacher_keeps_cores_page(): void {
        $generator = $this->getDataGenerator();
        $teacher = $generator->create_and_enrol($this->course, 'editingteacher');

        $this->assertNotNull($this->decide());
        $this->setUser($teacher);
        $this->assertNull($this->decide());
        $this->assertNull($this->decide(['named' => (int) $this->last->id]));

        // The viewer, whom every other rule sends to their own report, becomes a teacher as well.
        role_assign($this->role('editingteacher'), $this->viewer->id, course_context::instance($this->course->id)->id);
        $this->setUser($this->viewer);
        $this->assertTrue(
            is_enrolled(course_context::instance($this->course->id), (int) $this->viewer->id, classreport::GRADABLE)
        );
        $this->assertNull($this->decide());
        $this->assertNull($this->decide(['named' => (int) $this->last->id]));
    }

    /**
     * A learner the viewer reads through a grant of their own (a mentor, a parent) opens on core's page.
     *
     * @return void
     */
    public function test_a_learner_the_viewer_may_read_keeps_cores_page(): void {
        $this->assertNotNull($this->decide(['named' => (int) $this->last->id]));

        $this->grant_viewer_over((int) $this->last->id);
        $this->assertFalse($this->core_refuses((int) $this->last->id), 'Core shows the viewer that learner.');
        $this->assertNull($this->decide(['named' => (int) $this->last->id]));
        $this->assertNotNull($this->decide(['named' => (int) $this->first->id]), 'The grant covers one learner.');
        $this->assertNotNull($this->decide(), 'With nobody named core still picks a learner the viewer may not read.');
    }

    /**
     * A grant over an account the course does not rate exempts nobody: core's page swaps that account for its first
     * learner, whom the viewer may not read.
     *
     * @return void
     */
    public function test_a_readable_account_the_course_does_not_rate_goes_to_the_viewers_own_report(): void {
        $generator = $this->getDataGenerator();
        $context = course_context::instance($this->course->id);
        $own = $this->decide();
        $this->assertNotNull($own);

        $unrated = [
            'enrolled, not rated' => (int) $generator->create_and_enrol($this->course, 'teacher')->id,
            'not enrolled' => (int) $generator->create_user()->id,
        ];
        foreach ($unrated as $case => $userid) {
            $this->grant_viewer_over($userid);
            $this->assertFalse($this->core_refuses($userid), "The viewer may read the account ({$case}).");
            $this->assertArrayNotHasKey($userid, get_enrolled_users($context, classreport::GRADABLE, 0, 'u.id'));

            $target = $this->decide(['named' => $userid]);
            $this->assertNotNull($target, "Core would swap the account for its first learner ({$case}).");
            $this->assertSame($own->out(false), $target->out(false));
        }

        $this->grant_viewer_over((int) $this->last->id);
        $this->assertNull($this->decide(['named' => (int) $this->last->id]), 'Control: the same grant over a learner.');
    }

    /**
     * With an activity named, whether core would show the learner named is asked in the activity's context.
     *
     * @return void
     */
    public function test_a_readable_learner_is_judged_in_the_activity_named(): void {
        $generator = $this->getDataGenerator();
        $page = $generator->create_module('page', ['course' => $this->course->id]);
        $roleid = $generator->create_role();
        assign_capability(classreport::GRADABLE, CAP_ALLOW, $roleid, system_context::instance()->id, true);
        $named = $generator->create_user();
        $generator->enrol_user($named->id, $this->course->id, $roleid);
        $this->grant_viewer_over((int) $named->id);
        $request = ['named' => (int) $named->id, 'moduleid' => (int) $page->cmid];
        $this->assertNull($this->decide($request));

        // The learner's own role loses the rating in the activity alone, and the viewer's keeps it.
        $this->prohibit(classreport::GRADABLE, $roleid, module_context::instance($page->cmid));
        $this->assertNotNull($this->decide($request));
        $this->assertNull($this->decide(['named' => (int) $named->id]), 'The course itself still rates the learner.');
    }

    /**
     * A viewer core refuses the course's competencies is not sent to a page that would refuse them again.
     *
     * @return void
     */
    public function test_a_learner_without_the_courses_competencies_keeps_cores_page(): void {
        $this->assertNotNull($this->decide());
        $this->prohibit(
            classreport::COURSEVIEW[0],
            $this->role('student'),
            course_context::instance($this->course->id)
        );
        $this->assertTrue($this->core_refuses((int) $this->viewer->id), 'Core refuses the viewer their own report.');
        $this->assertNull($this->decide());
    }

    /**
     * A viewer core refuses their own competencies is not sent to a page that would refuse them again.
     *
     * @return void
     */
    public function test_a_learner_who_may_not_read_themselves_keeps_cores_page(): void {
        global $CFG;

        $this->assertNotNull($this->decide());
        $this->prohibit('moodle/competency:planviewown', (int) $CFG->defaultuserroleid, system_context::instance());
        $this->assertTrue($this->core_refuses((int) $this->viewer->id), 'Core refuses the viewer their own report.');
        $this->assertNull($this->decide());
    }

    /**
     * An enrolled user the course does not rate is not a learner core's page accepts, and keeps it.
     *
     * @return void
     */
    public function test_a_participant_who_is_not_rated_keeps_cores_page(): void {
        $this->assertNotNull($this->decide());
        $this->prohibit(classreport::GRADABLE, $this->role('student'), course_context::instance($this->course->id));
        $this->assertFalse($this->core_refuses((int) $this->viewer->id), 'Only the list of learners leaves the viewer out.');
        $this->assertNull($this->decide());
    }

    /**
     * A user without an enrolment keeps core's page, even holding the learner's role in the course.
     *
     * The role is given the right to view the course without taking part, so the user enters as core lets them and
     * only core's list of learners, which reads enrolments, leaves them out.
     *
     * @return void
     */
    public function test_a_user_who_is_not_enrolled_keeps_cores_page(): void {
        $context = course_context::instance($this->course->id);
        $outsider = $this->getDataGenerator()->create_user();
        role_assign($this->role('student'), $outsider->id, $context->id);
        assign_capability('moodle/course:view', CAP_ALLOW, $this->role('student'), $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();

        $this->setUser($outsider);
        $this->assertTrue(is_viewing($context), 'Core lets them into the course.');
        $this->assertTrue(has_capability(classreport::GRADABLE, $context), 'The capability alone would admit them.');
        $this->assertNull($this->decide());

        $this->getDataGenerator()->enrol_user($outsider->id, $this->course->id, 'student');
        $this->assertNotNull($this->decide(), 'Control: the same user, enrolled.');
    }

    /**
     * Only a GET is redirected.
     *
     * @return void
     */
    public function test_a_post_is_not_redirected(): void {
        $this->assertNotNull($this->decide(['method' => 'get']));
        $this->assertNull($this->decide(['method' => 'POST']));
        $this->assertNull($this->decide(['method' => '']));
    }

    /**
     * The guest and a session with nobody logged in redirect nobody, and read no table to say so.
     *
     * @return void
     */
    public function test_the_guest_and_a_visitor_are_not_redirected_and_cost_no_read(): void {
        global $DB;

        // The control, which also warms the caches: the same id as a real account is redirected, and reads.
        $this->assertNotNull($this->decide());
        $reads = $DB->perf_get_reads();
        $this->assertNotNull($this->decide());
        $this->assertGreaterThan($reads, $DB->perf_get_reads(), 'The learner\'s decision reads the enrolment.');

        $reads = $DB->perf_get_reads();
        $this->assertNull($this->decide(['guest' => true]));
        $this->assertNull($this->decide(['userid' => 0]));
        $this->assertSame($reads, $DB->perf_get_reads(), 'The guest and a visitor read no table.');
    }

    /**
     * With competencies disabled the learner keeps core's page, which says so in core's words.
     *
     * @return void
     */
    public function test_disabled_competencies_keep_cores_page(): void {
        $this->assertNotNull($this->decide());
        set_config('enabled', 0, 'core_competency');
        $this->assertNull($this->decide());
    }

    /**
     * A course id no row holds, and no course id at all, keep core's page, without an exception.
     *
     * @return void
     */
    public function test_a_missing_course_keeps_cores_page(): void {
        global $DB;

        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 1000;

        $this->assertNotNull($this->decide());
        $this->assertNull($this->decide(['courseid' => $missing]));
        $this->assertNull($this->decide(['courseid' => 0]));
        $this->assertNull($this->decide(['courseid' => -1]));
    }

    /**
     * The site course, where everybody counts as enrolled, keeps core's page even for a user it would rate.
     *
     * @return void
     */
    public function test_the_site_course_keeps_cores_page(): void {
        $site = course_context::instance(SITEID);
        role_assign($this->role('student'), $this->viewer->id, $site->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(
            is_enrolled($site, (int) $this->viewer->id, classreport::GRADABLE),
            'Core counts the viewer as a learner of the site course.'
        );

        $this->assertNotNull($this->decide());
        $this->assertNull($this->decide(['courseid' => (int) SITEID]));
    }

    /**
     * Through the request: the script's own parameters, the method and the session decide.
     *
     * @return void
     */
    public function test_the_request_is_read_as_the_script_spells_it(): void {
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $own = ['id' => (string) $this->course->id, 'user' => (string) $this->viewer->id];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_POST = [];

        $_GET = ['id' => (string) $this->course->id];
        $target = ownreport::for_request();
        $this->assertNotNull($target);
        $this->assertSame($own, $target->params());

        $_GET = [
            'id' => (string) $this->course->id,
            'user' => (string) $this->last->id,
            'mod' => (string) $page->cmid,
        ];
        $target = ownreport::for_request();
        $this->assertNotNull($target);
        $this->assertSame($own + ['mod' => (string) $page->cmid], $target->params());

        $_GET = $own;
        $this->assertNull(ownreport::for_request());

        $_GET = ['id' => (string) $this->course->id];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertNull(ownreport::for_request());
    }

    /**
     * Through the request: the guest account and a visitor are not redirected, and read no table to say so.
     *
     * @return void
     */
    public function test_the_session_decides_who_is_logged_in(): void {
        global $DB;

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_POST = [];
        $_GET = ['id' => (string) $this->course->id];

        $this->assertNotNull(ownreport::for_request());

        $this->setGuestUser();
        $reads = $DB->perf_get_reads();
        $this->assertNull(ownreport::for_request());
        $this->assertSame($reads, $DB->perf_get_reads(), 'The guest reads no table.');

        $this->setUser(null);
        $reads = $DB->perf_get_reads();
        $this->assertNull(ownreport::for_request());
        $this->assertSame($reads, $DB->perf_get_reads(), 'A visitor reads no table.');
    }

    /**
     * Suspend, or give back, the viewer's enrolment in the course.
     *
     * @param int $status ENROL_USER_SUSPENDED or ENROL_USER_ACTIVE.
     * @param int $timeend When the enrolment ends, 0 for never.
     * @return void
     */
    private function set_viewer_enrolment(int $status, int $timeend = 0): void {
        global $DB;

        $instance = $DB->get_record('enrol', ['courseid' => $this->course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        enrol_get_plugin('manual')->update_user_enrol($instance, $this->viewer->id, $status, 0, $timeend);
    }

    /**
     * A course hidden from the viewer keeps core's page, which answers every hidden course alike.
     *
     * @return void
     */
    public function test_a_course_hidden_from_the_viewer_keeps_cores_page(): void {
        global $DB;

        $context = course_context::instance($this->course->id);
        $this->assertNotNull($this->decide());

        $DB->set_field('course', 'visible', 0, ['id' => $this->course->id]);
        $this->assertFalse(has_capability('moodle/course:viewhiddencourses', $context));
        $this->assertTrue(is_enrolled($context, $this->viewer->id, classreport::GRADABLE, true), 'Still an active learner.');
        $this->assertNull($this->decide());

        assign_capability('moodle/course:viewhiddencourses', CAP_ALLOW, $this->role('student'), $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertNotNull($this->decide(), 'Control: the same hidden course, shown to the viewer by core.');
    }

    /**
     * A learner whose enrolment is suspended or has ended keeps core's page, whatever the address names.
     *
     * Core's list of learners counts such an enrolment and the role outlives it, so the capabilities still answer
     * yes: the redirect would tell them that the activity exists and is theirs to see, and that a learner they read is
     * enrolled.
     *
     * @return void
     */
    public function test_a_learner_without_an_active_enrolment_keeps_cores_page(): void {
        $context = course_context::instance($this->course->id);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $this->grant_viewer_over((int) $this->last->id);
        $asked = [
            'nobody named' => [],
            'an activity' => ['moduleid' => (int) $page->cmid],
            'a learner the viewer may not read' => ['named' => (int) $this->first->id],
        ];
        foreach ($asked as $case => $overrides) {
            $this->assertNotNull($this->decide($overrides), "Control, active: {$case}.");
        }

        $this->set_viewer_enrolment(ENROL_USER_SUSPENDED);
        $this->assertTrue(is_enrolled($context, $this->viewer->id, classreport::GRADABLE), 'Core still lists them.');
        $this->assertTrue(has_any_capability(classreport::COURSEVIEW, $context), 'The role outlives the enrolment.');
        $this->assertFalse(is_enrolled($context, $this->viewer->id, '', true));
        foreach ($asked as $case => $overrides) {
            $this->assertNull($this->decide($overrides), "Suspended: {$case}.");
        }

        $this->set_viewer_enrolment(ENROL_USER_ACTIVE, \core\di::get(\core\clock::class)->time() - DAYSECS);
        foreach ($asked as $case => $overrides) {
            $this->assertNull($this->decide($overrides), "Ended: {$case}.");
        }

        $this->set_viewer_enrolment(ENROL_USER_ACTIVE);
        $this->assertNotNull($this->decide(), 'Control: the enrolment given back.');
    }

    /**
     * A course being deleted keeps core's page, which answers with an error.
     *
     * @return void
     */
    public function test_a_course_being_deleted_keeps_cores_page(): void {
        global $DB;

        $this->assertNotNull($this->decide());
        $DB->set_field('course', 'deletioninprogress', 1, ['id' => $this->course->id]);
        $this->assertNull($this->decide());
    }

    /**
     * Staff who switched to a learner's role keep core's page: core lists its learners from the role they left.
     *
     * @return void
     */
    public function test_a_switched_role_keeps_cores_page(): void {
        $context = course_context::instance($this->course->id);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        // A learner's role of the teacher's own, so that only the switch stands between them and the redirect.
        $this->getDataGenerator()->enrol_user($teacher->id, $this->course->id, 'student');
        $this->setUser($teacher);
        $this->assertTrue(has_capability(classreport::USERVIEW, $context));

        role_switch($this->role('student'), $context);
        $this->assertTrue(is_role_switched($this->course->id));
        $this->assertFalse(has_capability(classreport::USERVIEW, $context), 'The switched role reads no learner.');
        $this->assertTrue(is_enrolled($context, null, classreport::GRADABLE, true), 'And is rated, by the capability.');
        $this->assertTrue(has_any_capability(classreport::COURSEVIEW, $context));
        $this->assertNull($this->decide());
    }

    /**
     * A session logged in as a learner inside one course is redirected nowhere: core's fact, which needs no guard.
     *
     * Core answers such a session no capability outside the course and none in a user's context, so its own report
     * refuses the learner in the session's course and the course's competencies in any other. The test holds that fact:
     * the day core lets such a session read, the redirect needs the confinement of require_login() mirrored.
     *
     * @return void
     */
    public function test_a_session_borrowed_inside_a_course_is_redirected_nowhere(): void {
        $generator = $this->getDataGenerator();
        $other = $generator->create_course();
        $generator->create_and_enrol($other, 'student', ['lastname' => 'Alpha']);
        $generator->enrol_user($this->viewer->id, $other->id, 'student');
        $teacher = $generator->create_and_enrol($other, 'editingteacher');
        $generator->enrol_user($teacher->id, $this->course->id, 'editingteacher');

        $this->setUser($this->viewer);
        $this->assertNotNull($this->decide(['courseid' => (int) $other->id]), 'Control: the learner in their own session.');

        $this->setUser($teacher);
        \core\session\manager::loginas($this->viewer->id, course_context::instance($other->id));
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertFalse(\core_competency\user_competency::can_read_user_in_course((int) $this->viewer->id, (int) $other->id));
        $this->assertNull($this->decide(['courseid' => (int) $other->id]), 'The course of the session.');
        $this->assertFalse(has_any_capability(classreport::COURSEVIEW, course_context::instance($this->course->id)));
        $this->assertNull($this->decide(), 'Another course, which the real user teaches too.');
    }

    /**
     * A session logged in as a learner is redirected only where the real user has a way into the course.
     *
     * @return void
     */
    public function test_a_borrowed_session_needs_the_real_users_way_in(): void {
        $real = $this->getDataGenerator()->create_user();
        $this->setUser($real);
        \core\session\manager::loginas($this->viewer->id, system_context::instance());
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertNull($this->decide());

        $this->getDataGenerator()->enrol_user($real->id, $this->course->id, 'editingteacher');
        $this->assertNotNull($this->decide(), 'Control: the real user enrolled in the course.');
    }

    /**
     * A session core's require_login() stops before the course is not redirected: each step answers with its own page.
     *
     * @return void
     */
    public function test_a_session_core_stops_before_the_course_keeps_cores_page(): void {
        global $CFG, $SESSION, $USER;

        $this->assertNotNull($this->decide());

        set_user_preference('auth_forcepasswordchange', 1);
        $this->assertNull($this->decide(), 'A password that must be changed.');
        unset_user_preference('auth_forcepasswordchange');
        $this->assertNotNull($this->decide());

        // Core keeps "fully set up" in the session for an hour.
        $lastname = $USER->lastname;
        $USER->lastname = '';
        unset($SESSION->fullysetupstrict);
        $this->assertNull($this->decide(), 'A profile that is not fully set up.');
        $USER->lastname = $lastname;
        $this->assertNotNull($this->decide());

        $CFG->sitepolicy = 'https://example.com/policy';
        $this->assertEmpty($USER->policyagreed);
        $this->assertNull($this->decide(), 'A site policy not agreed to.');
        $USER->policyagreed = 1;
        $this->assertNotNull($this->decide());

        set_config('maintenance_enabled', 1);
        $this->assertNull($this->decide(), 'Maintenance mode.');
        assign_capability(
            'moodle/site:maintenanceaccess',
            CAP_ALLOW,
            (int) $CFG->defaultuserroleid,
            system_context::instance()->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertNotNull($this->decide(), 'Control: maintenance mode, for somebody core lets through.');
    }
}
