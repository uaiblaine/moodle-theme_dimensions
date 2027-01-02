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
 * Tests that the theme's reads declared read-only leave the session as they found it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use context_course;
use core_external\external_api;
use core_reportbuilder\manager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\competency\classreportengine;
use theme_dimensions\reportbuilder\local\systemreports\class_ratings;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');

/**
 * A service declared 'readonlysession' runs without the session lock, so nothing it writes to
 * $SESSION survives the request.
 *
 * Core's contract for a read-only session is the one write_close() checks
 * (lib/classes/session/manager.php, the array_session_diff() of $SESSION taken at session start
 * and at close): no $SESSION key added, removed or changed. That is what is asserted here around
 * the showcase's three logged-in reads, the mobile drawer's summary, the calendar range, the
 * calendar trails, the Guide's room, the reader's own plan cards, a course competencies page's extras and the evidence
 * page's records,
 * the way the clients make them (the range builds core's calendar sets without the session-only key bitmask core
 * writes into $SESSION, see \theme_dimensions\local\calendar\scope).
 * $USER is not compared, as core does not compare it. The page's preference writes are the
 * remember_category_state write service, core's preference route and the hero fold's posted form
 * (category_hero::keep_fold()); no read reaches them.
 *
 * get_public_category_rows is the read left undeclared: it is served by service-nologin.php under
 * NO_MOODLE_COOKIES, so there is no session to lock, and it changes $SESSION->forcelang around its
 * own work, which a read-only declaration would misdescribe.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(get_category_rows::class)]
#[CoversClass(get_card_details::class)]
#[CoversClass(get_course_dialogue::class)]
#[CoversClass(get_drawer_summary::class)]
#[CoversClass(get_calendar_range::class)]
#[CoversClass(get_calendar_trails::class)]
#[CoversClass(get_guide_room::class)]
#[CoversClass(get_guide_live::class)]
#[CoversClass(get_plan_cards::class)]
#[CoversClass(get_course_competency_extras::class)]
#[CoversClass(get_user_evidence_feed::class)]
#[CoversClass(class_report_rows::class)]
#[CoversClass(class_report_summary::class)]
#[CoversClass(class_report_learners::class)]
#[CoversClass(classreportengine::class)]
#[CoversClass(class_ratings::class)]
final class readonly_session_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;

    /** @var string[] The reads that stay undeclared, and why is in the class docblock. */
    private const SESSIONLESS_READS = [
        'theme_dimensions_get_public_category_rows',
    ];

    /**
     * resetAfterTest() does not restore superglobals: drop the sesskey the calls plant in $_POST, and
     * forget the memos as the fixture trait's own tearDown(), which this one replaces, does.
     *
     * @return void
     */
    protected function tearDown(): void {
        unset($_POST['sesskey']);
        self::forget();
        parent::tearDown();
    }

    /**
     * The services that must hold no session lock, each with the arguments the client sends
     * against the fixture below.
     *
     * @param int $categoryid The fixture's category.
     * @param int $courseid The fixture's course.
     * @param int $userid The reader, whose own learning plans the plan cards are asked for.
     * @param int $competencycourseid A course with competencies, of which another user is a learner and a third the
     *     teacher who reads its class report.
     * @param int $roomcmid A BigBlueButton room of a course another user is a student of.
     * @return array Service name => arguments.
     */
    private static function read_only_calls(
        int $categoryid,
        int $courseid,
        int $userid,
        int $competencycourseid,
        int $roomcmid
    ): array {
        return [
            'theme_dimensions_get_category_rows' => ['categoryid' => $categoryid],
            'theme_dimensions_get_card_details' => ['courseids' => [$courseid]],
            'theme_dimensions_get_course_dialogue' => ['courseid' => $courseid],
            'theme_dimensions_get_drawer_summary' => [],
            'theme_dimensions_get_plan_cards' => ['userid' => $userid],
            'theme_dimensions_get_course_competency_extras' => ['courseid' => $competencycourseid],
            'theme_dimensions_get_user_evidence_feed' => ['userid' => $userid],
            'theme_dimensions_class_report_rows' => ['courseid' => $competencycourseid],
            'theme_dimensions_class_report_summary' => ['courseid' => $competencycourseid],
            'theme_dimensions_class_report_learners' => ['courseid' => $competencycourseid],
            'theme_dimensions_get_calendar_range' => ['from' => '2026-11-01', 'to' => '2026-11-30'],
            // Three months, the most one answer covers: the read-only session holds for the longest window too.
            'theme_dimensions_get_calendar_trails' => ['month' => '2026-11', 'months' => 3],
            'theme_dimensions_get_guide_room' => ['cmid' => $roomcmid],
            'theme_dimensions_get_guide_live' => ['cmids' => [$roomcmid]],
        ];
    }

    /**
     * Read the theme's db/services.php as core does.
     *
     * @return array The $functions array it declares.
     */
    private static function declared_functions(): array {
        $functions = null;
        include(\core_component::get_component_directory('theme_dimensions') . '/db/services.php');

        return $functions;
    }

    /**
     * $SESSION as core compares it: one entry per key, the value serialised so a change inside a
     * nested object is seen too.
     *
     * @return array Key => serialised value.
     */
    private static function session_snapshot(): array {
        global $SESSION;

        return array_map('serialize', (array) $SESSION);
    }

    /**
     * The $SESSION keys added, removed or changed between two snapshots.
     *
     * @param array $before Snapshot taken before.
     * @param array $after Snapshot taken after.
     * @return array The keys, sorted.
     */
    private static function changed_keys(array $before, array $after): array {
        $keys = array_keys(array_diff_assoc($before, $after) + array_diff_assoc($after, $before));
        sort($keys);

        return $keys;
    }

    /**
     * Every logged-in read and no write is declared read-only, the exercised set is the declared
     * one, and core's own reader of db/services.php sees the flag.
     *
     * Reading through external_function_info() is the point: it is the value
     * external_api::call_external_function() decides the session lock from.
     *
     * @return void
     */
    public function test_every_logged_in_read_and_no_write_is_declared_read_only(): void {
        $functions = self::declared_functions();
        $declared = [];
        foreach ($functions as $name => $function) {
            $readonly = !empty($function['readonlysession']);
            $sessionless = in_array($name, self::SESSIONLESS_READS, true);
            $this->assertSame($function['type'] === 'read' && !$sessionless, $readonly, $name);
            $this->assertSame($readonly, (bool) external_api::external_function_info($name)->readonlysession, $name);
            if ($readonly) {
                $declared[] = $name;
            }
        }
        sort($declared);
        $exercised = array_keys(self::read_only_calls(1, 1, 1, 1, 1));
        sort($exercised);

        foreach (self::SESSIONLESS_READS as $name) {
            $this->assertFalse($functions[$name]['loginrequired'], $name);
            $this->assertSame('read', $functions[$name]['type'], $name);
        }
        $this->assertSame($exercised, $declared);
    }

    /**
     * The comparison sees a write, so an empty result below is not an empty comparison.
     *
     * @return void
     */
    public function test_the_snapshot_sees_a_write(): void {
        global $SESSION;

        $this->resetAfterTest();
        $before = self::session_snapshot();
        $SESSION->theme_dimensions_probe = (object) ['seen' => 1];
        $added = self::session_snapshot();
        $SESSION->theme_dimensions_probe->seen = 2;

        $this->assertSame(['theme_dimensions_probe'], self::changed_keys($before, $added));
        $this->assertSame(['theme_dimensions_probe'], self::changed_keys($added, self::session_snapshot()));
    }

    /**
     * Every read-only service leaves $SESSION as it found it, on a fixture that gives it work.
     *
     * A logged-in reader, not enrolled anywhere, and one category holding one course: the listing
     * counts it and the details answer for it. Each call starts from an empty session and a fresh
     * page, as a new request would, with the unlisted-courses memos forgotten, so nothing the
     * fixture ran can already hold a key a call would write. The read-only branch of
     * external_api::call_external_function() is taken, as on a site with
     * $CFG->enable_read_only_sessions on.
     *
     * One require_login() runs before each snapshot. Core's after_require_login callbacks run
     * inside every service of every component, and under PHPUnit tool_mfa's writes a marker
     * ($SESSION->mfa_login_hook_test, admin/tool/mfa/lib.php); paying it first keeps that core
     * write out of the comparison without exempting any key from it.
     *
     * @return void
     */
    public function test_read_only_services_leave_the_session_untouched(): void {
        global $CFG, $PAGE;

        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $category = $generator->create_category();
        $course = $generator->create_course(['category' => $category->id]);
        $viewer = $generator->create_user();
        // A course of its own, elsewhere, with a competency of which ANOTHER user is a learner: the viewer stays enrolled
        // nowhere, because an enrolment makes core's event retrieval (the calendar range's) write
        // $SESSION->calendarshoweventtype itself, in calendar_set_filters() for the viewer's courses.
        $learner = $generator->create_user();
        $competencycourse = $generator->create_course(['category' => $generator->create_category()->id]);
        $lpg = $generator->get_plugin_generator('core_competency');
        $framework = $lpg->create_framework();
        $competency = $lpg->create_competency(['competencyframeworkid' => $framework->get('id')]);
        $lpg->create_course_competency(['courseid' => $competencycourse->id, 'competencyid' => $competency->get('id')]);
        $generator->enrol_user($learner->id, $competencycourse->id, 'student');
        // The class report's reader: a teacher of that course only, so the viewer above stays enrolled nowhere.
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $competencycourse->id, 'teacher');
        // The Guide's room: a BigBlueButton room of a course of its own, read by a student of that course alone.
        $roomlearner = $generator->create_user();
        $roomcourse = $generator->create_course(['category' => $generator->create_category()->id]);
        $generator->enrol_user($roomlearner->id, $roomcourse->id, 'student');
        // BigBlueButton writes its calendar event through calendar_event::create(), which asks the current user's
        // capability: the room is made as the administrator, and nobody is logged in after it, as before.
        $this->setAdminUser();
        $room = $generator->create_module('bigbluebuttonbn', ['course' => $roomcourse->id, 'openingtime' => time() + DAYSECS]);
        $this->setUser(null);
        // The Guide reads a BigBlueButton room only where BigBlueButton has a server and a secret.
        set_config('bigbluebuttonbn_server_url', 'https://bbb.example.invalid/bigbluebutton/');
        set_config('bigbluebuttonbn_shared_secret', 'not-a-real-secret');
        $CFG->enable_read_only_sessions = true;

        $calls = self::read_only_calls(
            (int) $category->id,
            (int) $course->id,
            (int) $viewer->id,
            (int) $competencycourse->id,
            (int) $room->cmid
        );
        foreach ($calls as $name => $args) {
            \core\session\manager::init_empty_session();
            $this->become(match ($name) {
                'theme_dimensions_get_course_competency_extras' => $learner,
                'theme_dimensions_class_report_rows', 'theme_dimensions_class_report_summary',
                'theme_dimensions_class_report_learners' => $teacher,
                'theme_dimensions_get_guide_room', 'theme_dimensions_get_guide_live' => $roomlearner,
                default => $viewer,
            });
            $PAGE = new \moodle_page();
            require_login();
            $_POST['sesskey'] = sesskey();

            $before = self::session_snapshot();
            $result = external_api::call_external_function($name, $args, false);
            $after = self::session_snapshot();

            $this->assertFalse($result['error'], "$name: " . json_encode($result['exception'] ?? null));
            // The control: the call found the fixture's course, so its whole path ran.
            if ($name === 'theme_dimensions_get_category_rows') {
                $this->assertSame(1, (int) $result['data']['total'], $name);
            } else if ($name === 'theme_dimensions_get_drawer_summary') {
                // The reader is enrolled nowhere and opened nothing: the whole path ran to "no card".
                $this->assertFalse($result['data']['resume']['hasitem'], $name);
            } else if ($name === 'theme_dimensions_get_calendar_range') {
                // The window was built and walked: core's sets were computed on the way to the thirty days.
                $this->assertCount(30, $result['data']['days'], $name);
            } else if ($name === 'theme_dimensions_get_calendar_trails') {
                // Past the refusals to the answer: the three months were read and their days named.
                $this->assertSame(['2026-11-01', '2027-01-31'], [$result['data']['from'], $result['data']['to']], $name);
            } else if ($name === 'theme_dimensions_get_plan_cards') {
                // Past the refusals to the builder: the layout is written only on the way to the (empty) cards.
                $this->assertSame('horizontal', $result['data']['layout'], $name);
            } else if ($name === 'theme_dimensions_get_course_competency_extras') {
                // Past core's login to the course and its capability check: the learner is answered as one.
                $this->assertTrue($result['data']['learner'], $name);
            } else if ($name === 'theme_dimensions_get_user_evidence_feed') {
                // Past the refusals to the counted first page: the reader's own, empty list.
                $this->assertSame(0, $result['data']['total'], $name);
            } else if ($name === 'theme_dimensions_class_report_rows') {
                // Past the class report's door to its rows: the course's one learner, through core's table.
                $this->assertSame([(int) $learner->id], array_column($result['data']['rows'], 'userid'), $name);
            } else if ($name === 'theme_dimensions_class_report_summary') {
                // Past the door to the figures: the one learner, unrated in the one competency.
                $this->assertSame([1, 1], [$result['data']['learners'], $result['data']['unrated']], $name);
            } else if ($name === 'theme_dimensions_class_report_learners') {
                // Past the door to the names: the one learner.
                $this->assertSame([(int) $learner->id], array_column($result['data']['learners'], 'id'), $name);
            } else if ($name === 'theme_dimensions_get_guide_room') {
                // Past the refusals to the answer: the room's own page.
                $this->assertStringContainsString('/mod/bigbluebuttonbn/view.php', $result['data']['url'], $name);
            } else if ($name === 'theme_dimensions_get_guide_live') {
                // Past the refusals and the scope to the room: answered, with no session of today to read.
                $this->assertSame([[(int) $room->cmid, 'unknown']], array_map(
                    static fn(array $item): array => [$item['cmid'], $item['state']],
                    $result['data']['items']
                ), $name);
            } else if ($name === 'theme_dimensions_get_course_dialogue') {
                // Admitted and built: the labels come only past the refusals.
                $this->assertNotSame('', $result['data']['learnlabel'], $name);
            } else {
                $this->assertSame([(int) $course->id], array_map('intval', array_column($result['data']['details'], 'id')), $name);
            }
            $this->assertSame([], self::changed_keys($before, $after), "$name changed \$SESSION");
        }
    }

    /**
     * The group modes the class report's reads are run in.
     *
     * @return array Name => [the mode's name].
     */
    public static function group_modes(): array {
        return ['separate groups' => ['separate'], 'visible groups' => ['visible']];
    }

    /**
     * The class report's three reads leave $SESSION alone where the group rule has work: a course in separate groups
     * and one in visible groups, a grader in a group, the group posted or not. A service reaches no session path
     * (`groups_get_course_group()` writes $SESSION->activegroup on first use); the control is the page's own path,
     * which builds the report with no posted group and does write it.
     *
     * @param string $mode 'separate' or 'visible'.
     * @return void
     */
    #[DataProvider('group_modes')]
    public function test_the_class_report_reads_leave_the_session_alone_in_a_grouped_course(string $mode): void {
        global $CFG, $PAGE;

        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $lpg = $generator->get_plugin_generator('core_competency');
        $course = $generator->create_course([
            'groupmode' => $mode === 'separate' ? SEPARATEGROUPS : VISIBLEGROUPS,
            'groupmodeforce' => 1,
        ]);
        $framework = $lpg->create_framework();
        $competency = $lpg->create_competency(['competencyframeworkid' => $framework->get('id')]);
        $lpg->create_course_competency(['courseid' => $course->id, 'competencyid' => $competency->get('id')]);
        $learner = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $group = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $learner->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $teacher->id]);
        $CFG->enable_read_only_sessions = true;
        $context = context_course::instance($course->id);

        $calls = [
            'no group posted' => ['courseid' => (int) $course->id],
            'a group posted' => ['courseid' => (int) $course->id, 'groupid' => (int) $group->id],
        ];
        $services = [
            'theme_dimensions_class_report_rows',
            'theme_dimensions_class_report_summary',
            'theme_dimensions_class_report_learners',
        ];
        foreach ($services as $name) {
            foreach ($calls as $label => $args) {
                \core\session\manager::init_empty_session();
                $this->become($teacher);
                manager::reset_caches();
                $PAGE = new \moodle_page();
                require_login();
                $_POST['sesskey'] = sesskey();

                $before = self::session_snapshot();
                $result = external_api::call_external_function($name, $args, false);
                $after = self::session_snapshot();

                $this->assertFalse($result['error'], "$name, $label: " . json_encode($result['exception'] ?? null));
                // The control: the whole path ran, to the group's one learner.
                if ($name === 'theme_dimensions_class_report_rows') {
                    $this->assertSame([(int) $learner->id], array_column($result['data']['rows'], 'userid'), "$name, $label");
                } else if ($name === 'theme_dimensions_class_report_learners') {
                    $this->assertSame([(int) $learner->id], array_column($result['data']['learners'], 'id'), "$name, $label");
                } else {
                    $this->assertSame(1, $result['data']['learners'], "$name, $label");
                }
                $this->assertSame([], self::changed_keys($before, $after), "$name, $label changed \$SESSION");
            }
        }

        // The control: the page's path, with no posted group, reads the session's choice and sets it.
        \core\session\manager::init_empty_session();
        $this->become($teacher);
        manager::reset_caches();
        $before = self::session_snapshot();
        class_ratings::for_course($context);
        $this->assertContains('activegroup', self::changed_keys($before, self::session_snapshot()));
    }
}
