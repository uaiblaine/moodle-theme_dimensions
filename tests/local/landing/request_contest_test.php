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
 * Theme Dimensions - The page of a selection, asked for as a browser asks
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use core_course\customfield\course_handler;
use local_unlistedcourses\access;
use local_unlistedcourses\category_access;
use local_unlistedcourses\discoverability;
use mod_noticeboard\api;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\contest;
use theme_dimensions\local\contest\board;
use theme_dimensions\local\contest\board_fixture;
use theme_dimensions\local\contest\registration;
use theme_dimensions\local\landingfields;
use theme_dimensions\output\contest_page;
use theme_dimensions\output\landing_guestentry;
use theme_dimensions\output\landing_hero;
use theme_dimensions\output\landing_page;
use theme_dimensions\output\opengraph;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../contest/board_fixture.php');

/**
 * Who the page of a selection opens for, what they read and what opening it does, through {@see request::handle()} and the
 * activity's own answer.
 *
 * It needs mod_noticeboard, which GitHub cannot install: `.mdl-ci.yml` does.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(request::class)]
#[CoversClass(contest_page::class)]
#[CoversClass(board::class)]
#[CoversClass(registration::class)]
#[CoversClass(resolver::class)]
final class request_contest_test extends \advanced_testcase {
    use board_fixture;

    /** @var \stdClass The course of the selection. */
    private \stdClass $course;

    /** @var \stdClass The board that feeds its page. */
    private \stdClass $noticeboard;

    /**
     * A public selection with a notice on the air.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        if (\core_component::get_component_directory('mod_noticeboard') === null) {
            $this->markTestSkipped('mod_noticeboard is not installed.');
        }
        \core\plugininfo\mod::enable_plugin('noticeboard', 1);
        $CFG->routerconfigured = false;
        \core\di::reset_container();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        contest::remember_line();
        $this->assertTrue(contest::is(landingfields::MODEL_CONTEST), 'Precondition: this site has selections.');
        $this->course = $this->selection(landingfields::MODEL_CONTEST);
        $this->noticeboard = self::getDataGenerator()->create_module('noticeboard', [
            'course' => $this->course->id, 'showonpage' => 1,
        ]);
        $this->publish(['title' => 'The opening notice']);
        $this->reach(discoverability::STATE_PUBLIC);
    }

    /**
     * Leave no head tags, banner or router behind.
     */
    protected function tearDown(): void {
        opengraph::set(null);
        landing_hero::reset();
        \core\di::reset_container();
        parent::tearDown();
    }

    /**
     * A course with a page model.
     *
     * @param int $model The model.
     * @param array $record The course's own fields.
     * @return \stdClass
     */
    private function selection(int $model, array $record = []): \stdClass {
        $course = self::getDataGenerator()->create_course($record + ['fullname' => 'Selection 1/2026']);
        course_handler::create()->instance_form_save((object) [
            'id' => $course->id,
            'customfield_' . landingfields::SHORTNAME_MODEL => $model,
        ]);
        return $course;
    }

    /**
     * Say who may find the course.
     *
     * @param int $state A state of local_unlistedcourses.
     * @param int|null $courseid The course, the selection by default.
     */
    private function reach(int $state, ?int $courseid = null): void {
        discoverability::set_state($courseid ?? (int) $this->course->id, $state, (int) get_admin()->id);
        $this->next_request();
    }

    /**
     * Forget what a request remembers.
     */
    private function next_request(): void {
        global $PAGE;
        discoverability::reset_caches();
        access::reset_caches();
        category_access::reset_caches();
        accesslib_clear_all_caches_for_unit_testing();
        $PAGE = new \moodle_page();
    }

    /**
     * A notice of the board, live by default.
     *
     * @param array $record Its columns.
     * @return \stdClass
     */
    private function publish(array $record = []): \stdClass {
        return self::getDataGenerator()->get_plugin_generator('mod_noticeboard')
            ->create_notice($record + ['noticeboardid' => $this->noticeboard->id, 'state' => 'committed']);
    }

    /**
     * A stage of the board with its dates.
     *
     * @param string $name Its name.
     * @param int $start When it begins.
     * @param int $end When it ends.
     * @param int $enrolid The enrolment method it is bound to.
     */
    private function add_stage(string $name, int $start, int $end, int $enrolid = 0): void {
        $generator = self::getDataGenerator()->get_plugin_generator('mod_noticeboard');
        $stage = $generator->create_stage(['noticeboardid' => $this->noticeboard->id, 'name' => $name, 'enrolid' => $enrolid]);
        $generator->create_stagedate(['stageid' => $stage->id, 'timestart' => $start, 'timeend' => $end]);
    }

    /**
     * Write columns of the board.
     *
     * @param array $columns The columns.
     */
    private function set_board(array $columns): void {
        global $DB;
        $DB->update_record('noticeboard', (object) ($columns + ['id' => $this->noticeboard->id]));
        self::getDataGenerator()->get_plugin_generator('mod_noticeboard')->raise((int) $this->noticeboard->id);
    }

    /**
     * The page as somebody gets it.
     *
     * @param \stdClass|null $user The person, null for a visitor.
     * @param int|null $courseid The course, the selection by default.
     * @param bool $guest Whether the address asks for the guest entry.
     * @return string The page's HTML, its white space in one; else what refused it.
     */
    private function open(?\stdClass $user, ?int $courseid = null, bool $guest = false): string {
        global $PAGE;
        $this->setUser($user);
        $this->next_request();
        $isposted = !empty($_POST[guestaccess::ENTER_PARAM]);
        if ($isposted) {
            // The form carries the key of the session it was drawn in, which is this person's.
            $_POST['sesskey'] = sesskey();
        }
        $ask = fn(): request => request::handle($courseid ?? (int) $this->course->id, $guest);
        try {
            // The form's login finds no session to renew here, as in core's own tests of a login.
            $answer = $isposted ? @$ask() : $ask();
        } catch (\moodle_exception $e) {
            return "refused: {$e->errorcode}";
        }
        if ($answer->redirect !== null) {
            return 'sent to ' . $answer->redirect->get_path();
        }
        return preg_replace('~\s+~', ' ', $PAGE->get_renderer('core')->render($answer->page));
    }

    /**
     * An enrolment method of the selection, on.
     *
     * @param string $enrol The plugin.
     * @param array $fields Its columns.
     * @return int Its id.
     */
    private function add_method(string $enrol, array $fields = []): int {
        global $CFG, $DB;
        $plugin = enrol_get_plugin($enrol);
        if (!$plugin) {
            $this->markTestSkipped("enrol_{$enrol} is not installed.");
        }
        $CFG->enrol_plugins_enabled = implode(',', array_unique([...explode(',', $CFG->enrol_plugins_enabled), $enrol]));
        return (int) $plugin->add_instance($this->course, $fields + [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
        ]);
    }

    /**
     * Opening the page of a suspended or cancelled selection enrols nobody; opening one that goes on does as any course's page.
     */
    public function test_a_selection_that_does_not_go_on_enrols_nobody(): void {
        global $DB;
        $enrolid = $this->add_method('autoenrol', ['customint1' => 1, 'customint4' => 1]);
        $rows = fn(): int => $DB->count_records('user_enrolments', ['enrolid' => $enrolid]);
        $user = self::getDataGenerator()->create_user();
        foreach (['suspended', 'cancelled'] as $situation) {
            $this->set_board(['situation' => $situation]);
            $page = $this->open($user);
            $this->assertStringContainsString("Selection {$situation}", $page);
            $this->assertSame(0, $rows(), $situation);
        }
        $this->set_board(['situation' => 'running']);
        $this->open($user);
        $this->assertSame(1, $rows(), 'The control: the same page of the same person.');
    }

    /**
     * The guest entry leads nobody into a suspended or cancelled selection: its address and its form get the page that says so.
     */
    public function test_a_selection_that_does_not_go_on_has_no_guest_entry(): void {
        global $DB;
        set_config('autologinguests', 1);
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $this->course->id, 'enrol' => 'guest']);
        $user = self::getDataGenerator()->create_user();
        $post = function (): string {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = [guestaccess::ENTER_PARAM => '1'];
            $page = $this->open(null);
            $_POST = [];
            unset($_SERVER['REQUEST_METHOD']);
            return $page . (isloggedin() ? ' logged in' : '');
        };
        foreach (['suspended', 'cancelled'] as $situation) {
            $this->set_board(['situation' => $situation]);
            foreach ([$this->open(null, null, true), $this->open($user, null, true), $post()] as $page) {
                $this->assertStringContainsString("Selection {$situation}", $page);
                $this->assertStringNotContainsString('/course/view.php', $page);
                $this->assertStringNotContainsString(' logged in', $page);
            }
        }
        $this->set_board(['situation' => 'running']);
        $this->assertStringContainsString(landing_guestentry::FORM_ID, $this->open(null, null, true), 'The controls: going on.');
        $this->assertStringEndsWith('/course/view.php', $this->open($user, null, true));
        $this->assertStringEndsWith('/course/view.php logged in', $post());
    }

    /**
     * Nothing on the page of a selection that does not go on registers anybody, whatever is on.
     */
    public function test_a_selection_that_does_not_go_on_offers_nothing(): void {
        $this->add_method('self', ['customint3' => 40, 'customint6' => 1, 'enrolenddate' => time() + WEEKSECS]);
        $this->add_method('fee', ['cost' => 90, 'currency' => 'BRL']);
        $ways = ['action=enrol', 'triggerPayment', 'Enrol', '90.00', '40 seats', 'data-region="dimensions-landing-bar"'];
        $user = self::getDataGenerator()->create_user();
        $found = fn(?\stdClass $who): array
            => array_values(array_filter($ways, fn(string $way): bool => str_contains(
                str_replace('Enrolment', '', $this->open($who)),
                $way
            )));
        $this->assertSame($ways, $found($user), 'The control: going on.');
        $this->assertSame(['Enrol', '90.00', '40 seats', 'data-region="dimensions-landing-bar"'], $found(null));
        $this->set_board(['situation' => 'suspended']);
        $this->assertSame([], $found($user));
        $this->assertSame([], $found(null));
        $this->assertStringContainsString('I am a candidate: log in', $this->open(null));
    }

    /**
     * A visitor is given one link to log in beside the guest access, whatever the card says of registering.
     */
    public function test_a_visitor_logs_in_by_one_link(): void {
        global $DB;
        set_config('autologinguests', 1);
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $this->course->id, 'enrol' => 'guest']);
        $logins = function (): array {
            $page = $this->open(null);
            $this->assertStringContainsString('dimensions-landing__method--guest', $page, 'Precondition: the guest access.');
            return [substr_count($page, '/login/index.php'), substr_count($page, 'I am a candidate: log in')];
        };
        $this->assertSame([1, 1], $logins(), 'The selection says nothing of registering.');
        $this->add_stage('Registration', time() - 2 * DAYSECS, time() - DAYSECS, $this->add_method('self', [
            'customint6' => 1, 'enrolenddate' => time() - DAYSECS,
        ]));
        $this->assertSame([1, 1], $logins(), 'Registration is over.');
        $this->set_board(['showonpage' => 0]);
        $this->assertSame([1, 0], $logins(), 'The control: with nothing from the activity the link is the guest access\'s own.');
    }

    /**
     * Somebody enrolled keeps the way into the course while the selection is suspended.
     */
    public function test_somebody_enrolled_keeps_the_way_in(): void {
        $enrolled = self::getDataGenerator()->create_and_enrol($this->course);
        $this->assertStringContainsString('data-region="dimensions-landing-bar"', $this->open($enrolled));
        $this->set_board(['situation' => 'suspended']);
        $page = $this->open($enrolled);
        $this->assertStringNotContainsString('data-region="dimensions-landing-bar"', $page);
        $this->assertStringContainsString('You are enrolled in this course', $page);
        $this->assertStringContainsString("/course/view.php?id={$this->course->id}\"", $page);
        $this->assertStringNotContainsString('dimensions-contest__cardhead', $page);
    }

    /**
     * People, courses and who opens what.
     *
     * @return array
     */
    public static function doors(): array {
        $cases = [];
        foreach (['public', 'listed', 'unlisted', 'hidden'] as $reach) {
            foreach (['visitor', 'guest', 'account', 'enrolled', 'lapsed', 'staff'] as $who) {
                $cases["{$who}, {$reach}"] = [$who, $reach];
            }
        }
        return $cases;
    }

    /**
     * The page opens for whom the page of any course opens, and says of the board what the activity says to the same person.
     *
     * @param string $who The person.
     * @param string $reach The course.
     */
    #[DataProvider('doors')]
    public function test_the_page_opens_for_whom_any_course_page_does(string $who, string $reach): void {
        global $DB;
        $generator = self::getDataGenerator();
        $other = $this->selection(landingfields::MODEL_COURSE, ['fullname' => 'Another course']);
        $user = in_array($who, ['visitor', 'guest'], true) ? null : $generator->create_user();
        foreach ([$this->course, $other] as $course) {
            match ($who) {
                'enrolled' => $generator->enrol_user($user->id, $course->id, 'student'),
                'lapsed' => $generator->enrol_user($user->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED),
                'staff' => $generator->enrol_user($user->id, $course->id, 'editingteacher'),
                default => null,
            };
            $this->reach([
                'public' => discoverability::STATE_PUBLIC, 'unlisted' => discoverability::STATE_UNLISTED,
            ][$reach] ?? discoverability::STATE_DEFAULT, (int) $course->id);
            if ($reach === 'hidden') {
                $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
            }
        }
        $user = $who === 'guest' ? guest_user() : $user;
        $page = $this->open($user);
        $isopen = str_starts_with(trim($page), '<');
        $this->assertSame($isopen ? 'page' : $this->open($user, (int) $other->id), $isopen ? 'page' : $page);
        $this->assertSame($isopen, str_starts_with(trim($this->open($user, (int) $other->id)), '<'));

        $this->add_stage('What only the board says', time() - DAYSECS, time() + DAYSECS);
        $this->setUser($user);
        $this->next_request();
        $board = api::page_board((int) $this->course->id);
        $this->assertSame($isopen && $board !== null, str_contains($this->open($user), 'What only the board says'));
        if (!$isopen) {
            $this->assertNull($board);
        }
        if ($reach === 'public') {
            $this->assertTrue($isopen, 'The control: a public selection is open to everybody.');
            $this->assertNotNull($board);
        }
    }

    /**
     * An account that owes the site something settles it before the board is asked.
     */
    public function test_an_account_that_owes_a_password(): void {
        $user = self::getDataGenerator()->create_user();
        $this->assertStringContainsString('dimensions-contest', $this->open($user));
        set_user_preference('auth_forcepasswordchange', 1, $user);
        $this->expectException(\moodle_exception::class);
        $this->setUser($user);
        $this->next_request();
        request::handle((int) $this->course->id);
    }

    /**
     * With nothing from the activity the page is the course's, and only the staff are told.
     */
    public function test_nothing_from_the_activity(): void {
        $this->add_method('self', ['customint6' => 1]);
        $this->add_stage('What only the board says', time() - DAYSECS, time() + DAYSECS);
        $user = self::getDataGenerator()->create_user();
        $staff = self::getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->assertStringContainsString('dimensions-contest-headline', $this->open($user));
        $this->assertStringNotContainsString('dimensions-contest-nothing', $this->open($staff));
        $this->set_board(['showonpage' => 0]);
        $page = $this->open($user);
        foreach (['dimensions-contest-headline', 'dimensions-contest__status', 'dimensions-contest-nothing'] as $none) {
            $this->assertStringNotContainsString($none, $page);
        }
        $this->assertStringContainsString('action=enrol', $page);
        $this->assertStringContainsString('Selection 1/2026', $page);
        $this->assertStringContainsString('dimensions-contest-nothing', $this->open($staff));
        $visitor = $this->open(null);
        $this->assertStringContainsString('Log in to enrol', $visitor);
        $this->assertStringNotContainsString('dimensions-contest-nothing', $visitor);
    }

    /**
     * What somebody wrote is printed as text, wherever it stands.
     */
    public function test_what_people_write_is_text(): void {
        global $DB;
        $evil = '<img src=x onerror=alert(1)>"&<script>alert(2)</script>';
        $DB->set_field('course', 'fullname', "Course {$evil}", ['id' => $this->course->id]);
        $this->add_stage("Stage {$evil}", time() - DAYSECS, time() + DAYSECS);
        $this->add_stage("Other {$evil}", time() - DAYSECS, time() + 2 * DAYSECS);
        $this->add_stage("Later {$evil}", time() + 5 * DAYSECS, time() + 6 * DAYSECS);
        $facts = array_fill(0, 4, ['label' => "Fact {$evil}", 'value' => "Value {$evil}"]);
        $link = '<a href="javascript:alert(3)">Press</a>';
        $this->set_board([
            'facts' => json_encode($facts),
            'pagetext' => "<h3>Heading {$evil}</h3><p onclick=\"alert(4)\">Text {$link}</p><script>alert(5)</script>",
            'pagetextformat' => FORMAT_HTML,
        ]);
        $this->publish([
            'title' => "Title {$evil}", 'summary' => "Summary {$evil}", 'kind' => 'summons', 'number' => '<b onclick=x()>"&',
        ]);
        $this->publish([
            'title' => 'Gone', 'state' => 'withdrawn', 'withdrawreason' => "Because {$evil}", 'timewithdrawn' => time() - 60,
        ]);
        $open = $this->open(null);
        $said = $this->publish(['title' => "Reason {$evil}", 'kind' => 'announcement']);
        $this->set_board(['situation' => 'suspended', 'situationnoticeid' => $said->id]);
        $stopped = $this->open(null);
        $words = ['Course', 'Stage', 'Other', 'Later', 'Fact', 'Value', 'Heading', 'Text', 'Press', 'Title', 'Summary', 'Because'];
        foreach ($words as $word) {
            $this->assertStringContainsString($word, $open);
        }
        $this->assertStringContainsString('Reason', $stopped);
        foreach ([$open, $stopped] as $page) {
            $this->assertStringNotContainsString('<script>alert', $page);
            $this->assertDoesNotMatchRegularExpression('~<[a-z][^>]*\son(?:error|click)=~', $page);
            $this->assertStringNotContainsString('javascript:', $page);
            $this->assertStringNotContainsString('alert(5)', $page);
        }
    }

    /**
     * What is not published for whoever opens the page is nowhere on it, for anybody.
     */
    public function test_what_is_not_on_the_page_yet(): void {
        $enrolled = self::getDataGenerator()->create_and_enrol($this->course);
        $staff = self::getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $soon = $this->publish(['kind' => 'result', 'title' => 'The scheduled one', 'timepublish' => time() + HOURSECS]);
        $this->publish(['title' => 'The draft', 'state' => 'draft']);
        $this->publish(['title' => 'For the enrolled', 'audience' => 'enrolled']);
        foreach ([null, $enrolled, $staff, get_admin()] as $who) {
            $page = $this->open($who);
            $this->assertStringContainsString('The opening notice', $page);
            foreach (['The scheduled one', 'The draft', 'For the enrolled'] as $title) {
                $this->assertStringNotContainsString($title, $page);
            }
        }
        // One second before its time, and at its time.
        $clock = $this->mock_clock_with_frozen((int) $soon->timepublish - 1);
        $this->assertStringNotContainsString('The scheduled one', $this->open(null));
        $clock->bump(1);
        $this->assertStringContainsString('The scheduled one', $this->open(null));
    }

    /**
     * The index leads to what is on the page, by ids that are there once, and is left out with one link alone.
     */
    public function test_the_index(): void {
        $links = function (string $page): array {
            preg_match('~<nav class="dimensions-contest__index".*?</nav>~', $page, $nav);
            preg_match_all('~href="#([^"]+)">([^<]+)<~', $nav[0] ?? '', $found);
            foreach ($found[1] as $id) {
                $this->assertSame(1, substr_count($page, "id=\"{$id}\""), $id);
            }
            return $found[2];
        };
        $this->assertSame([], $links($this->open(null)), 'The notices alone.');
        $this->set_board(['pagetext' => '<h3>Fee</h3><p>x</p><h3>Fee</h3>', 'pagetextformat' => FORMAT_HTML]);
        $this->assertSame(['Notices', 'Fee', 'Fee'], $links($this->open(null)));
        $this->add_stage('Test', time() + DAYSECS, time() + 2 * DAYSECS);
        $this->assertSame(['Notices', 'Schedule', 'Fee', 'Fee'], $links($this->open(null)));
    }

    /**
     * The statements of the page do not grow with the board.
     */
    public function test_the_cost_does_not_grow_with_the_board(): void {
        global $DB;
        $user = self::getDataGenerator()->create_user();
        $cost = function () use ($DB, $user): int {
            $this->open($user);
            $reads = $DB->perf_get_reads();
            $this->open($user);
            return $DB->perf_get_reads() - $reads;
        };
        $before = $cost();
        for ($i = 0; $i < 30; $i++) {
            $this->publish(['kind' => 'announcement', 'title' => "Notice {$i}", 'timepublish' => time() - $i - 1]);
            $this->add_stage("Stage {$i}", time() + $i * DAYSECS, time() + ($i + 1) * DAYSECS);
        }
        $this->assertStringContainsString('Stage 29', $this->open($user));
        $this->assertLessThanOrEqual($before, $cost());
    }

    /**
     * The only deadline is said once on the card, and each its own when there are several.
     */
    public function test_the_deadline_is_said_once(): void {
        $this->setTimezone(self::ZONE, 'Asia/Tokyo');
        $user = self::getDataGenerator()->create_user(['timezone' => 'Asia/Tokyo']);
        $card = fn(?\stdClass $who): string => explode('dimensions-contest__intro', $this->open($who))[0];
        $this->add_method('self', ['customint3' => 40, 'customint6' => 1, 'enrolenddate' => self::at('2040-12-12 23:59')]);
        foreach ([$user, null] as $who) {
            $said = $card($who);
            $this->assertStringContainsString('Until 12 December 2040, at 23:59.', $said);
            $this->assertStringContainsString('40 seats', $said);
            $this->assertStringNotContainsString('Enrolment until', $said);
        }
        $this->add_method('self', ['customint6' => 1, 'enrolenddate' => self::at('2040-12-20 23:59')]);
        foreach ([$user, null] as $who) {
            $said = $card($who);
            $this->assertStringNotContainsString('Until 12 December 2040', $said);
            // In the site's zone, where it is still the 12th and the 20th.
            $this->assertStringContainsString('Enrolment until 12/12/40', $said);
            $this->assertStringContainsString('Enrolment until 20/12/40', $said);
        }
    }

    /**
     * The phone's bar names the stage of the only method and its deadline, and gives way to a result.
     */
    public function test_the_bar(): void {
        $this->setTimezone(self::ZONE, 'Asia/Tokyo');
        $end = self::at('2040-12-12 23:59');
        $enrolid = $this->add_method('self', ['customint6' => 1, 'enrolenddate' => $end]);
        $bar = fn(string $page): string => preg_match('~<div class="[^"]*landing__bar[ "].*?</div>~', $page, $m) ? $m[0] : '';
        $user = self::getDataGenerator()->create_user(['timezone' => 'Asia/Tokyo']);
        $this->assertStringContainsString('Enrolment until 12/12', $bar($this->open($user)), 'No stage: what the theme says.');
        $this->add_stage('Registration', time() - DAYSECS, $end, $enrolid);
        foreach ([$user, null] as $who) {
            $page = $bar($this->open($who));
            $this->assertStringContainsString('<strong>Registration</strong> until 12 December, at 23:59', $page);
            $this->assertStringContainsString('>Enrol</a>', $page);
        }
        $enrolled = $bar($this->open(self::getDataGenerator()->create_and_enrol($this->course)));
        $this->assertStringNotContainsString('Registration', $enrolled);
        $this->assertStringContainsString('Access course', $enrolled);

        // A second method: the button stands for none of the two.
        $this->add_method('self', ['customint6' => 1]);
        $this->assertStringNotContainsString('<strong>', $bar($this->open(null)));
    }

    /**
     * A result published today takes the bar away and comes before the card, unless somebody may be registering.
     */
    public function test_a_result_of_today(): void {
        $this->publish(['kind' => 'result', 'title' => 'The final result', 'timepublish' => time()]);
        $enrolled = self::getDataGenerator()->create_and_enrol($this->course);
        $page = $this->open($enrolled);
        $this->assertStringContainsString('dimensions-contest--leads', $page);
        $this->assertStringNotContainsString('data-region="dimensions-landing-bar"', $page);
        $enrolid = $this->add_method('self', ['customint6' => 1]);
        $this->add_stage('Registration', time() - DAYSECS, time() + DAYSECS, $enrolid);
        $page = $this->open($enrolled);
        $this->assertStringNotContainsString('dimensions-contest--leads', $page);
        $this->assertStringContainsString('data-region="dimensions-landing-bar"', $page);
    }

    /**
     * The full width banner is the selection's too, neutral while it is suspended.
     */
    public function test_the_full_width_banner(): void {
        global $PAGE;
        set_config(heroformat::SETTING, heroformat::FULLWIDTH, 'theme_dimensions');
        $this->set_board(['situation' => 'suspended']);
        $page = $this->open(null);
        $this->assertStringNotContainsString('<h1', $page);
        $banner = $PAGE->get_renderer('core')->render(landing_hero::current());
        $this->assertStringContainsString('Selection suspended', $banner);
        $this->assertStringContainsString('dimensions-contest__hero--stopped', $banner);
    }

    /**
     * The answers the other tests make by hand have the keys of the activity's.
     */
    public function test_the_fixture_is_the_activitys_answer(): void {
        $this->add_stage('Registration', time() - DAYSECS, time() + DAYSECS);
        $real = api::page_board((int) $this->course->id);
        $made = $this->board([self::stage('Registration', 'open', null, null)])->data;
        $keys = function (array $answer) use (&$keys): array {
            $names = array_keys($answer);
            sort($names);
            return $names;
        };
        $this->assertSame($keys($real), $keys($made));
        $this->assertSame($keys($real['situation']), $keys($made['situation']));
        $this->assertSame($keys($real['schedule']), $keys($made['schedule']));
        $this->assertSame($keys($real['schedule']['now']), $keys($made['schedule']['now']));
        $this->assertSame($keys($real['notices'][0]), $keys(self::notice(1, 'notice', '2026-11-23')));
        $this->assertSame(['open', 'running'], [$real['schedule']['now']['moment'], $real['situation']['state']]);
    }
}
