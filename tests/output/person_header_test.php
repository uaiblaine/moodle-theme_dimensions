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
 * Theme Dimensions - Tests for the person header of the competency pages about one learner
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core_competency\plan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\competency\classreport;
use theme_dimensions\local\competency\personpage;

/**
 * Who sees the header of which page, what it says of the learner, and what it leaves out of the page under it.
 *
 * Every page is put together as core's script does it (the same page type, context and address, the same calls of the
 * same renderers), so what is asserted is the HTML a reader receives.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(personpage::class)]
#[CoversClass(person_header::class)]
#[CoversClass(tool_lp_renderer::class)]
#[CoversClass(report_competency_renderer::class)]
final class person_header_test extends \advanced_testcase {
    /** @var string The header's root in the HTML. */
    private const HEADER = 'data-region="dim-comp-person"';

    /** @var array The pages of a course => the fact of Bia's header there. */
    private const COURSE_FACTS = [
        personpage::REPORT => '1 of 3 proficient in the course',
        personpage::COURSECOMPETENCY => null,
    ];

    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var array The learners, Ana, Bia and Caio, in core's order. */
    private array $learners = [];

    /** @var array The course's competencies. */
    private array $competencies = [];

    /** @var \stdClass A non-editing teacher, who may read the class. */
    private \stdClass $teacher;

    /** @var plan Bia's active plan, with two of the course's three competencies. */
    private plan $plan;

    /**
     * Forget who was let see whom: ids repeat from one test to the next.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        \theme_dimensions\local\profileaccess::reset_caches();
    }

    /**
     * Forget the group a page's address asked for.
     *
     * @return void
     */
    protected function tearDown(): void {
        unset($_GET['group'], $_GET['user']);
        parent::tearDown();
    }

    /**
     * A class of three learners whose middle one, Bia, is proficient in one competency of a plan's two and in one of the
     * course's three.
     *
     * @param int $groupmode The course's group mode.
     * @return void
     */
    private function class_of_three(int $groupmode = NOGROUPS): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('showuseridentity', 'email');
        $generator = self::getDataGenerator();
        $lpg = $generator->get_plugin_generator('core_competency');
        $this->course = $generator->create_course(['groupmode' => $groupmode, 'groupmodeforce' => 1]);
        $framework = $lpg->create_framework();
        foreach (['Salads', 'Desserts', 'Soups'] as $name) {
            $competency = $lpg->create_competency(['competencyframeworkid' => $framework->get('id'), 'shortname' => $name]);
            $lpg->create_course_competency(['courseid' => $this->course->id, 'competencyid' => $competency->get('id')]);
            $this->competencies[] = $competency;
        }
        // Created out of the order they are listed in.
        foreach (['Caio' => 'Costa', 'Ana' => 'Alves', 'Bia' => 'Braga'] as $first => $last) {
            $this->learners[$first] = $generator->create_and_enrol($this->course, 'student', [
                'firstname' => $first,
                'lastname' => $last,
                'email' => \core_text::strtolower($first) . '@example.com',
            ]);
        }
        $this->teacher = $generator->create_and_enrol($this->course, 'teacher');
        $bia = (int) $this->learners['Bia']->id;
        $this->plan = $lpg->create_plan(['userid' => $bia, 'name' => 'Kitchen plan', 'status' => plan::STATUS_ACTIVE]);
        foreach ([0, 1] as $i) {
            $lpg->create_plan_competency([
                'planid' => $this->plan->get('id'),
                'competencyid' => $this->competencies[$i]->get('id'),
            ]);
        }
        $rated = ['userid' => $bia, 'competencyid' => $this->competencies[0]->get('id'), 'grade' => 2, 'proficiency' => 1];
        $lpg->create_user_competency($rated);
        $lpg->create_user_competency_course($rated + ['courseid' => $this->course->id]);
    }

    /**
     * Put one of the pages in place as core's script does, and forget what an earlier one knew.
     *
     * @param string $kind One of {@see personpage::PAGES}.
     * @param array $params What the address has besides the learner: a plan, a competency, an activity.
     * @param string $learner The learner on show.
     * @return void
     */
    private function open(string $kind, array $params = [], string $learner = 'Bia'): void {
        global $OUTPUT, $PAGE;

        $type = array_search($kind, personpage::PAGES, true);
        $userid = (int) $this->learners[$learner]->id;
        $PAGE = new \moodle_page();
        $PAGE->set_pagetype($type);
        if ($kind === personpage::REPORT) {
            $PAGE->set_course($this->course);
            $PAGE->set_url('/report/competency/index.php', $params + ['id' => $this->course->id, 'user' => $userid]);
            $_GET['user'] = $userid;
        } else if ($kind === personpage::COURSECOMPETENCY) {
            $PAGE->set_course($this->course);
            $PAGE->set_url('/admin/tool/lp/user_competency_in_course.php', $params + [
                'courseid' => $this->course->id,
                'competencyid' => $this->competencies[1]->get('id'),
                'userid' => $userid,
            ]);
        } else {
            $PAGE->set_context(\context_user::instance($userid));
            $PAGE->set_url('/' . str_replace('-', '/', $type) . '.php', $params);
        }
        $PAGE->force_theme('dimensions');
        $OUTPUT = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * The address of a plan's page or of a competency in it, or nothing for another kind.
     *
     * @param string $kind One of {@see personpage::PAGES}.
     * @return array
     */
    private function plan_params(string $kind): array {
        return [personpage::PLAN => ['id' => $this->plan->get('id')], personpage::PLANCOMPETENCY => [
            'userid' => $this->plan->get('userid'),
            'planid' => $this->plan->get('id'),
            'competencyid' => $this->competencies[0]->get('id'),
        ]][$kind] ?? [];
    }

    /**
     * What a course's page prints over its content for the learner on show, in core's order of calls.
     *
     * @param string $kind The report or the competency in the course.
     * @param array $params What the address has besides.
     * @param string $learner The learner on show.
     * @return string
     */
    private function course_top(string $kind, array $params = [], string $learner = 'Bia'): string {
        global $OUTPUT, $PAGE;

        $this->open($kind, $params, $learner);
        $user = $this->learners[$learner];
        $heading = ['heading' => fullname($user), 'user' => $user, 'usercontext' => \context_user::instance($user->id)];
        if ($kind === personpage::REPORT) {
            $output = $PAGE->get_renderer('report_competency', null, RENDERER_TARGET_GENERAL);
            $nav = $output->render(new \report_competency\output\user_course_navigation(
                $user->id,
                $this->course->id,
                new \moodle_url('/report/competency/index.php'),
                $params['mod'] ?? null
            ));

            return $nav . $output->context_header($heading, 3);
        }
        $output = self::tool_lp();

        return $OUTPUT->context_header($heading, 3) . $output->render(new \tool_lp\output\user_competency_course_navigation(
            $user->id,
            $this->competencies[1]->get('id'),
            $this->course->id,
            new \moodle_url('/admin/tool/lp/user_competency_in_course.php')
        ));
    }

    /**
     * The renderer of tool_lp for the page in place, as a browser's request gets it.
     *
     * @return tool_lp_renderer
     */
    private static function tool_lp(): tool_lp_renderer {
        global $PAGE;

        return $PAGE->get_renderer('tool_lp', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * Become a user with no group chosen yet.
     *
     * @param \stdClass $user The user.
     * @return void
     */
    private function as_user(\stdClass $user): void {
        global $SESSION;

        $this->setUser($user);
        $SESSION->activegroup = [];
    }

    /**
     * A reader who holds capabilities over Bia alone, enrolled in the course without any over its class.
     *
     * @param array $capabilities The capabilities, allowed in Bia's user context.
     * @return \stdClass
     */
    private function mentor(array $capabilities): \stdClass {
        $mentor = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $context = \context_user::instance($this->learners['Bia']->id);
        $roleid = create_role('Mentor', 'dimmentor', '');
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context);
        }
        role_assign($roleid, $mentor->id, $context);
        accesslib_clear_all_caches_for_unit_testing();

        return $mentor;
    }

    /**
     * Parse what a page prints.
     *
     * @param string $html The markup.
     * @return \DOMXPath
     */
    private static function parse(string $html): \DOMXPath {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        return new \DOMXPath($document);
    }

    /**
     * The words of the one element an expression finds, spaces collapsed, or null when there is none.
     *
     * @param \DOMXPath $xpath The page.
     * @param string $query The expression.
     * @return string|null
     */
    private static function words(\DOMXPath $xpath, string $query): ?string {
        $nodes = $xpath->query($query);

        return $nodes->length === 1 ? trim(preg_replace('~\s+~u', ' ', $nodes->item(0)->textContent)) : null;
    }

    /**
     * The neighbours' links: side => [the learner's id, the whole query of the address, the accessible name].
     *
     * @param string $html The page.
     * @return array
     */
    private static function neighbours(string $html): array {
        $found = [];
        foreach (self::parse($html)->query('//nav//a[contains(@class, "dim-comp-person__neighbour")]') as $link) {
            parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $side = str_contains($link->getAttribute('class'), '--next') ? 'next' : 'previous';
            $found[$side] = [(int) ($query['user'] ?? $query['userid']), $query, $link->getAttribute('aria-label')];
        }

        return $found;
    }

    /**
     * The pages that have the header are core's scripts, under the page types core derives for them, and no other.
     *
     * @return void
     */
    public function test_the_pages_are_cores_scripts(): void {
        global $CFG;

        $scripts = [
            'admin/tool/lp/plans.php',
            'admin/tool/lp/plan.php',
            'admin/tool/lp/user_competency_in_plan.php',
            'admin/tool/lp/user_evidence_list.php',
            'admin/tool/lp/user_competency.php',
            'report/competency/index.php',
            'admin/tool/lp/user_competency_in_course.php',
        ];
        $types = [];
        foreach ($scripts as $script) {
            $this->assertFileExists($CFG->dirroot . '/' . $script);
            $page = new \moodle_page();
            (new \ReflectionMethod(\moodle_page::class, 'initialise_default_pagetype'))->invoke($page, $script);
            $types[] = $page->pagetype;
        }
        $this->assertSame($types, array_keys(personpage::PAGES));
    }

    /**
     * The pages of a person: kind => what the header says under the name, and whether it has a progress and a date.
     *
     * @return array
     */
    public static function person_pages(): array {
        return [
            'plans' => [personpage::PLANS, 'bia@example.com', false, true],
            'plan' => [personpage::PLAN, 'Kitchen plan Active', true, false],
            'competency in a plan' => [personpage::PLANCOMPETENCY, 'Kitchen plan Active', true, false],
            'evidence' => [personpage::EVIDENCE, 'bia@example.com', false, false],
            'competency' => [personpage::COMPETENCY, 'bia@example.com', false, false],
        ];
    }

    /**
     * On each page of a person the learner is the page's one first heading, over the line and the fact of that page, for a
     * manager; for the learner the same, without the identity fields they may not see. No neighbours, no picker.
     *
     * @param string $kind The page.
     * @param string $context The line under the name.
     * @param bool $progress Whether the fact is a progress.
     * @param bool $due Whether the fact is a date.
     * @return void
     */
    #[DataProvider('person_pages')]
    public function test_a_persons_pages_have_their_header(string $kind, string $context, bool $progress, bool $due): void {
        global $OUTPUT, $PAGE;
        $this->class_of_three();
        self::getDataGenerator()->get_plugin_generator('core_competency')->create_plan([
            'userid' => $this->learners['Bia']->id,
            'status' => plan::STATUS_ACTIVE,
            'duedate' => time() + WEEKSECS,
        ]);

        foreach (['manager' => get_admin(), 'learner' => $this->learners['Bia']] as $reader => $user) {
            $this->as_user($user);
            $this->open($kind, $this->plan_params($kind));
            // The competency's page titles itself with the competency, which the header leaves to the content.
            $PAGE->set_heading($kind === personpage::COMPETENCY ? 'Salads' : '');
            $html = $OUTPUT->context_header();
            $xpath = self::parse($html);

            $this->assertSame('Bia Braga', self::words($xpath, '//h1'), $reader);
            $this->assertStringNotContainsString('page-context-header', $html, $reader);
            $this->assertStringNotContainsString('Salads', $html, $reader);
            $shown = $reader === 'learner' && $context === 'bia@example.com' ? null : $context;
            $this->assertSame($shown, self::words($xpath, '//*[contains(@class, "person__context")]'), $reader);
            $this->assertSame($progress ? 1 : 0, substr_count($html, 'data-region="dim-comp-person-progress"'), $reader);
            $this->assertSame($due ? 1 : 0, substr_count($html, 'data-region="dim-comp-person-due"'), $reader);
            $this->assertStringNotContainsString('dim-comp-person__neighbours', $html, $reader);
            $this->assertStringNotContainsString('PersonPicker', $html, $reader);
        }
    }

    /**
     * A page that is not listed keeps core's header of a person, as does a page of the type without its context or its
     * address, which core's error page may be.
     *
     * @return void
     */
    public function test_any_other_page_keeps_cores_header(): void {
        global $OUTPUT, $PAGE;
        $this->class_of_three();
        $this->open(personpage::PLANS);
        $this->assertStringContainsString(self::HEADER, $OUTPUT->context_header(), 'The control: the page listed.');

        foreach (['user-profile', 'message-index', 'grade-report-user-index', 'admin-tool-lp-editplan'] as $type) {
            $this->open(personpage::PLANS);
            $PAGE->set_pagetype($type);
            $html = $OUTPUT->context_header();
            $this->assertStringContainsString('page-context-header', $html, $type);
            $this->assertStringContainsString('Bia Braga', $html, $type);
            $this->assertStringNotContainsString(self::HEADER, $html, $type);
        }

        foreach (array_keys(personpage::PAGES) as $type) {
            $page = new \moodle_page();
            $page->set_pagetype($type);
            $page->set_context(null);
            $this->assertNull(personpage::current($page), "{$type}: no address.");
            $page->set_url('/');
            $this->assertNull(personpage::current($page), "{$type}: no context of its own.");
        }
        // A course's page in the context of a person: the id it holds is no course's.
        $page = new \moodle_page();
        $page->set_pagetype('report-competency-index');
        $page->set_context(\context_user::instance($this->learners['Bia']->id));
        $page->set_url('/report/competency/index.php', ['user' => $this->learners['Bia']->id]);
        $this->assertNull(personpage::current($page));

        $this->open(personpage::PLAN, $this->plan_params(personpage::PLAN));
        $PAGE->set_url('/');
        $this->assertNull(personpage::current($PAGE), 'No plan in the address.');
        $this->open(personpage::REPORT);
        $PAGE->set_url('/');
        $this->assertNull(personpage::current($PAGE), 'No learner in the address.');
    }

    /**
     * A reader core lets name the learner and not read their plans is told no date: plans.php prints its header before it
     * asks.
     *
     * @return void
     */
    public function test_a_reader_of_no_plan_is_told_no_date(): void {
        global $OUTPUT;
        $this->class_of_three();
        $this->plan->set('duedate', time() + WEEKSECS);
        $this->plan->update();
        $this->as_user($this->mentor(['moodle/user:viewdetails']));
        $this->assertFalse(plan::can_read_user($this->learners['Bia']->id), 'Precondition.');
        $this->open(personpage::PLANS);
        $html = $OUTPUT->context_header();
        $this->assertStringContainsString(self::HEADER, $html);
        $this->assertStringNotContainsString('Kitchen plan', $html);
        $this->assertStringNotContainsString('dim-comp-person-due', $html);

        $this->setAdminUser();
        $this->open(personpage::PLANS);
        $this->assertStringContainsString('Kitchen plan', $OUTPUT->context_header(), 'The control.');
    }

    /**
     * Core prints no identity field on these pages, so the header does where the class report would: a role that outlived its
     * enrolment keeps the ratings core still shows, and not the learner's email. The two share another course, without
     * which the theme lets the lapsed teacher see no profile here ({@see \theme_dimensions\local\profileaccess}).
     *
     * @return void
     */
    public function test_a_lapsed_teacher_is_told_no_identity(): void {
        global $DB;
        $this->class_of_three();
        $context = \context_course::instance($this->course->id);
        $manual = $DB->get_record('enrol', ['courseid' => $this->course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        $other = self::getDataGenerator()->create_course();
        foreach ([$this->teacher, $this->learners['Bia']] as $user) {
            self::getDataGenerator()->enrol_user($user->id, $other->id, 'student');
        }
        enrol_get_plugin('manual')->update_user_enrol($manual, $this->teacher->id, ENROL_USER_SUSPENDED);
        foreach ([personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
            $this->as_user($this->teacher);
            $this->assertTrue(has_capability('moodle/site:viewuseridentity', $context), 'Precondition: the role remains.');
            $this->assertFalse(classreport::may_view($context), 'Precondition.');
            $html = $this->course_top($kind);
            $this->assertStringContainsString(self::HEADER, $html, $kind);
            $this->assertStringNotContainsString('bia@example.com', $html, $kind);
        }

        enrol_get_plugin('manual')->update_user_enrol($manual, $this->teacher->id, ENROL_USER_ACTIVE);
        foreach ([personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
            $this->as_user($this->teacher);
            $this->assertStringContainsString('bia@example.com', $this->course_top($kind), "{$kind}: the control.");
        }
    }

    /**
     * In separate groups, a tutor of no group is told nobody's identity, as the class report lists them nobody; once in
     * the learner's group, they are, and not of the learner of another one.
     *
     * @return void
     */
    public function test_a_tutor_is_told_the_identity_of_their_groups(): void {
        $this->class_of_three(SEPARATEGROUPS);
        set_config('forceloginforprofiles', 0);
        $group = self::getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group->id, $this->learners['Bia']->id);
        foreach ([personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
            $this->as_user($this->teacher);
            $this->assertTrue(classreport::may_view(\context_course::instance($this->course->id)), 'Precondition.');
            $html = $this->course_top($kind);
            $this->assertStringContainsString(self::HEADER, $html, $kind);
            $this->assertStringNotContainsString('bia@example.com', $html, $kind);
        }

        groups_add_member($group->id, $this->teacher->id);
        foreach ([personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
            $this->as_user($this->teacher);
            $this->assertStringContainsString('bia@example.com', $this->course_top($kind), "{$kind}: the control.");
            $html = $this->course_top($kind, [], 'Ana');
            $this->assertStringContainsString(self::HEADER, $html, $kind);
            $this->assertStringNotContainsString('ana@example.com', $html, $kind);
        }
    }

    /**
     * Two pages of a person print their heading before core asks who reads them: the header tells no identity field there
     * to a reader core is about to refuse.
     *
     * @return void
     */
    public function test_a_reader_core_is_about_to_refuse_is_told_no_identity(): void {
        global $OUTPUT;
        $this->class_of_three();
        $reader = $this->mentor(['moodle/user:viewdetails', 'moodle/site:viewuseridentity']);
        $context = \context_user::instance($this->learners['Bia']->id);
        $roleid = current(get_user_roles($context, $reader->id, false))->roleid;
        $reads = [
            personpage::PLANS => 'moodle/competency:planview',
            personpage::EVIDENCE => 'moodle/competency:userevidenceview',
        ];
        foreach ($reads as $kind => $capability) {
            $this->as_user($reader);
            $this->open($kind);
            $html = $OUTPUT->context_header();
            $this->assertStringContainsString(self::HEADER, $html, $kind);
            $this->assertStringNotContainsString('bia@example.com', $html, $kind);

            assign_capability($capability, CAP_ALLOW, $roleid, $context);
            accesslib_clear_all_caches_for_unit_testing();
            $this->as_user($reader);
            $this->open($kind);
            $this->assertStringContainsString('bia@example.com', $OUTPUT->context_header(), "{$kind}: the control.");
        }
    }

    /**
     * Where core does not name the learner to the reader the page is core's: no header, no name, and nothing left out of
     * what follows.
     *
     * @return void
     */
    public function test_a_learner_core_does_not_name_keeps_cores_page(): void {
        global $OUTPUT, $PAGE;
        $this->class_of_three();
        $bia = $this->learners['Bia'];
        $reader = $this->mentor(['moodle/competency:planview']);
        $plugin = enrol_get_plugin('manual');
        $instance = current(array_filter(enrol_get_instances($this->course->id, true), static fn($i) => $i->enrol === 'manual'));
        $plugin->unenrol_user($instance, $reader->id);

        $this->as_user($reader);
        $this->assertFalse(\core\user::can_view_profile($bia), 'Precondition.');
        $this->assertTrue(plan::can_read_user($bia->id), 'Precondition: the page itself is theirs to read.');
        $this->open(personpage::PLAN, $this->plan_params(personpage::PLAN));
        $html = $OUTPUT->context_header() . self::tool_lp()->render(new \tool_lp\output\plan_page($this->plan));
        $this->assertStringNotContainsString(self::HEADER, $html);
        $this->assertStringNotContainsString('Bia Braga', $html);
        $this->assertMatchesRegularExpression('~<h2 data-region="dim-comp-planname">Kitchen plan</h2>~', $html);
        $this->assertMatchesRegularExpression('~<dd data-region="dim-comp-planprogress">~', $html);

        // On a course's page, a teacher who may read the class and no profile of it.
        $context = \context_course::instance($this->course->id);
        $teacher = current(get_archetype_roles('teacher'));
        foreach (['moodle/user:viewdetails', 'moodle/user:viewalldetails'] as $capability) {
            assign_capability($capability, CAP_PROHIBIT, $teacher->id, $context, true);
        }
        accesslib_clear_all_caches_for_unit_testing();
        $this->as_user($this->teacher);
        $this->assertTrue(classreport::may_view($context), 'Precondition.');
        $this->assertFalse(\core\user::can_view_profile($bia, $this->course), 'Precondition.');
        foreach ([personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
            $html = $this->course_top($kind);
            $this->assertStringNotContainsString(self::HEADER, $html, $kind);
            $this->assertSame(1, self::parse($html)->query(
                "//select[starts-with(@id, 'user-nav-')]/option[@value='{$bia->id}']"
            )->length, "{$kind}: core's list of learners stays.");
        }
    }

    /**
     * A course's page, for a reader of the class: the learner a second heading, the fact of the report alone, the picker,
     * and core's navigation without its learners.
     *
     * @return void
     */
    public function test_a_reader_of_the_class_has_the_learners_in_the_header(): void {
        $this->class_of_three();
        $this->as_user($this->teacher);

        foreach (self::COURSE_FACTS as $kind => $fact) {
            $html = $this->course_top($kind);
            $xpath = self::parse($html);
            $this->assertSame('Bia Braga', self::words($xpath, '//h2'), $kind);
            $this->assertSame(0, $xpath->query('//h1|//h3')->length, $kind);
            $this->assertSame($fact, self::words($xpath, '//*[@id="dim-comp-person-name-progress"]'), $kind);
            $this->assertSame(1, substr_count($html, 'PersonPicker'), $kind);
            $this->assertSame(['previous', 'next'], array_keys(self::neighbours($html)), $kind);
            $this->assertSame(0, $xpath->query("//select[starts-with(@id, 'user-nav-')]")->length, $kind);
            $left = $kind === personpage::REPORT ? 'module-nav-' : 'competency-nav-';
            $this->assertSame(1, $xpath->query("//select[starts-with(@id, '{$left}')]")->length, $kind);
            $this->assertLessThan(strpos($html, "id=\"{$left}"), strpos($html, self::HEADER), "{$kind}: the header is first.");
        }
    }

    /**
     * Over a learner's page in a course the page's own title, which core prints through the same header, is the course's.
     *
     * @return void
     */
    public function test_the_title_of_the_course_stays(): void {
        global $OUTPUT, $PAGE;
        $this->class_of_three();
        $this->as_user($this->teacher);
        $this->open(personpage::REPORT);
        $PAGE->set_heading('Cookery course');
        $html = $OUTPUT->context_header();
        $this->assertSame('Cookery course', self::words(self::parse($html), '//h1'));
        $this->assertStringNotContainsString(self::HEADER, $html);
        $this->assertNotNull(personpage::current($PAGE), 'The control: the page has a person header.');
    }

    /**
     * A mentor of the learner, who may not read the class, has the header without the other learners, over core's whole
     * navigation; the learner keeps core's heading and navigation on their own page.
     *
     * @return void
     */
    public function test_a_mentor_has_the_header_and_the_learner_keeps_cores(): void {
        $this->class_of_three(VISIBLEGROUPS);
        $group = self::getDataGenerator()->create_group(['courseid' => $this->course->id]);
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $this->learners['Bia']->id]);
        $mentor = $this->mentor([classreport::USERVIEW, 'moodle/user:viewdetails']);
        $context = \context_course::instance($this->course->id);

        foreach (self::COURSE_FACTS as $kind => $fact) {
            $this->as_user($mentor);
            $this->assertFalse(classreport::may_view($context), 'Precondition.');
            $html = $this->course_top($kind);
            $xpath = self::parse($html);
            $this->assertSame('Bia Braga', self::words($xpath, '//h2'), $kind);
            $this->assertSame($fact, self::words($xpath, '//*[@id="dim-comp-person-name-progress"]'), $kind);
            $this->assertStringNotContainsString('example.com</', $html, "{$kind}: no identity fields for who may not see them.");
            $this->assertSame([], self::neighbours($html), $kind);
            $this->assertStringNotContainsString('PersonPicker', $html, $kind);
            // Of the report core offers them nothing to choose, so there is no empty panel.
            $this->assertSame(
                $kind === personpage::REPORT ? 0 : 1,
                substr_count($html, '<div class="dim-comp-nav float-sm-end">'),
                $kind
            );
            $this->assertStringNotContainsString('dim-comp-under', $html, $kind);

            $this->as_user($this->learners['Bia']);
            $html = $this->course_top($kind);
            $this->assertStringNotContainsString(self::HEADER, $html, $kind);
            $this->assertStringContainsString('page-context-header', $html, $kind);
            $this->assertSame(
                $kind === personpage::REPORT ? 0 : 1,
                substr_count($html, '<div class="dim-comp-nav float-sm-end">'),
                "{$kind}: no empty panel for the learner either."
            );
        }

        // Who manages the course's competencies without reading the class is offered core's selectors, and keeps them whole.
        $roleid = create_role('Curator', 'dimcurator', '');
        assign_capability('moodle/competency:coursecompetencymanage', CAP_ALLOW, $roleid, $context);
        role_assign($roleid, $mentor->id, $context);
        accesslib_clear_all_caches_for_unit_testing();
        foreach (array_keys(self::COURSE_FACTS) as $kind) {
            $this->as_user($mentor);
            $this->assertFalse(classreport::may_view($context), 'Precondition.');
            $html = $this->course_top($kind);
            $nav = strpos($html, '<div class="dim-comp-nav float-sm-end">');
            $this->assertGreaterThan(strpos($html, self::HEADER), $nav, "{$kind}: under the header.");
            $this->assertSame(1, self::parse($html)->query(
                "//div[contains(@class, 'dim-comp-nav')]//select[starts-with(@id, 'user-nav-')]/option[@selected]"
            )->length, $kind);
            $this->assertSame([], self::neighbours($html), $kind);
        }
    }

    /**
     * A colleague of the learner, whom core's report refuses only after it printed the heading, is told no figure of theirs.
     *
     * @return void
     */
    public function test_a_colleague_is_told_no_figure(): void {
        $this->class_of_three();
        $this->as_user($this->learners['Ana']);
        $this->assertTrue(
            has_any_capability(classreport::COURSEVIEW, \context_course::instance($this->course->id)),
            'Precondition: core would count for them.'
        );
        $this->assertTrue(\core\user::can_view_profile($this->learners['Bia'], $this->course), 'Precondition: and name her.');
        $html = $this->course_top(personpage::REPORT);
        $this->assertStringNotContainsString(self::HEADER, $html);
        $this->assertStringNotContainsString('proficient', $html);
        $this->assertStringContainsString('page-context-header', $html);

        // The control: the same colleague once core lets them read her ratings.
        $context = \context_user::instance($this->learners['Bia']->id);
        $roleid = create_role('Tutor', 'dimtutor', '');
        assign_capability(classreport::USERVIEW, CAP_ALLOW, $roleid, $context);
        role_assign($roleid, $this->learners['Ana']->id, $context);
        accesslib_clear_all_caches_for_unit_testing();
        $this->as_user($this->learners['Ana']);
        $this->assertStringContainsString('1 of 3', $this->course_top(personpage::REPORT));
    }

    /**
     * The competency's page in a plan takes the learner and the plan from two parameters: a plan of somebody else says
     * nothing under this learner's name, and core's page stays.
     *
     * @return void
     */
    public function test_a_plan_of_somebody_else_is_not_the_learners(): void {
        global $OUTPUT, $PAGE;
        $this->class_of_three();
        $params = $this->plan_params(personpage::PLANCOMPETENCY);
        $this->open(personpage::PLANCOMPETENCY, $params);
        $this->assertStringContainsString('Kitchen plan', $OUTPUT->context_header(), 'The control.');

        $this->open(personpage::PLANCOMPETENCY, ['userid' => $this->learners['Ana']->id] + $params, 'Ana');
        $html = $OUTPUT->context_header();
        $this->assertStringNotContainsString(self::HEADER, $html);
        $this->assertStringNotContainsString('Kitchen plan', $html);
        $this->assertStringContainsString('Kitchen plan', self::tool_lp()->heading('Kitchen plan'));
    }

    /**
     * The plan's numbers: those of today while it is active, those it was completed with afterwards; hidden without a
     * competency; rounded down.
     *
     * @return void
     */
    public function test_the_plans_numbers(): void {
        global $OUTPUT;
        $this->class_of_three();
        $lpg = self::getDataGenerator()->get_plugin_generator('core_competency');
        $bia = (int) $this->learners['Bia']->id;
        $fact = function (plan $plan) use (&$OUTPUT): array {
            $this->open(personpage::PLAN, ['id' => $plan->get('id')]);
            $xpath = self::parse($OUTPUT->context_header());
            $node = $xpath->query('//*[@data-region="dim-comp-person-progress"]')->item(0);

            return [
                self::words($xpath, '//*[@id="dim-comp-person-name-progress"]'),
                self::words($xpath, '//*[@data-region="dim-comp-person-percent"]'),
                $xpath->query('//*[@role="progressbar"]')->item(0)->getAttribute('aria-valuenow'),
                $node->hasAttribute('hidden'),
            ];
        };
        $this->assertSame(['1 of 2 proficient in the plan', '50%', '50', false], $fact($this->plan));

        $third = ['planid' => $this->plan->get('id'), 'competencyid' => $this->competencies[2]->get('id')];
        $lpg->create_plan_competency($third);
        $lpg->create_user_competency([
            'userid' => $bia,
            'competencyid' => $third['competencyid'],
            'grade' => 2,
            'proficiency' => 1,
        ]);
        $this->assertSame(['2 of 3 proficient in the plan', '66%', '66', false], $fact($this->plan));

        $done = $lpg->create_plan(['userid' => $bia, 'status' => plan::STATUS_COMPLETE]);
        foreach ([0, 1] as $i) {
            $row = ['planid' => $done->get('id'), 'competencyid' => $this->competencies[$i]->get('id')];
            $lpg->create_plan_competency($row);
            // The day it was completed it was the other way round.
            $lpg->create_user_competency_plan($row + ['userid' => $bia, 'grade' => 1, 'proficiency' => 0]);
        }
        $this->assertSame(['0 of 2 proficient in the plan', '0%', '0', false], $fact($done));

        $empty = $lpg->create_plan(['userid' => $bia, 'status' => plan::STATUS_ACTIVE]);
        $this->assertSame(['0 of 0 proficient in the plan', '0%', '0', true], $fact($empty));
    }

    /**
     * The next due date is the soonest still to come among the active plans; the others that may take its place wait in
     * the page, in order; without one there is no fact.
     *
     * @return void
     */
    public function test_the_next_due_date(): void {
        global $OUTPUT;
        $this->class_of_three();
        // Ahead of the machine's clock, which core asks a due date to be after: the overdue one is past for the page alone.
        $now = time() + 4 * WEEKSECS;
        $this->mock_clock_with_frozen($now);
        $lpg = self::getDataGenerator()->get_plugin_generator('core_competency');
        $plans = [];
        foreach (
            [
                'Later' => [plan::STATUS_ACTIVE, 9 * WEEKSECS],
                'Next & soon' => [plan::STATUS_ACTIVE, 2 * WEEKSECS],
                'Draft' => [plan::STATUS_DRAFT, WEEKSECS],
                'Overdue' => [plan::STATUS_ACTIVE, -WEEKSECS],
            ] as $name => [$status, $offset]
        ) {
            $plans[$name] = (int) $lpg->create_plan([
                'userid' => $this->learners['Bia']->id,
                'name' => $name,
                'status' => $status,
                'duedate' => $now + $offset,
            ])->get('id');
        }
        $this->open(personpage::PLANS);
        $xpath = self::parse($OUTPUT->context_header());
        $date = userdate($now + 2 * WEEKSECS, get_string('strftimedate', 'langconfig'));
        $this->assertSame($date, self::words($xpath, '//*[@data-region="dim-comp-person-date"]'));
        $this->assertSame('Next & soon', self::words($xpath, '//*[@data-region="dim-comp-person-plan"]'));
        $fact = $xpath->query('//*[@data-region="dim-comp-person-due"]')->item(0);
        $this->assertFalse($fact->hasAttribute('hidden'));
        $this->assertSame(
            [$plans['Draft'], $plans['Next & soon'], $plans['Later']],
            array_column(json_decode($fact->getAttribute('data-plans'), true), 'id')
        );

        $this->open(personpage::PLANS, [], 'Ana');
        $this->assertStringNotContainsString('dim-comp-person-due', $OUTPUT->context_header());
    }

    /**
     * The neighbours are those of core's list in the order of the class report and its picker, which is not core's own by
     * surname, none past an end, each address keeping the activity or the competency of the page and naming no group in a
     * course without them.
     *
     * @return void
     */
    public function test_the_neighbours_are_cores_list(): void {
        $this->class_of_three();
        $ids = array_map(static fn(\stdClass $user): int => (int) $user->id, $this->learners);
        $module = self::getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $this->as_user($this->teacher);

        $found = self::neighbours($this->course_top(personpage::REPORT, ['mod' => $module->cmid]));
        $query = ['id' => (string) $this->course->id, 'user' => (string) $ids['Ana'], 'mod' => (string) $module->cmid];
        $this->assertSame([$ids['Ana'], $query, 'Previous learner: Ana Alves'], $found['previous']);
        $this->assertSame([$ids['Caio'], 'Next learner: Caio Costa'], [$found['next'][0], $found['next'][2]]);

        $found = self::neighbours($this->course_top(personpage::COURSECOMPETENCY));
        $this->assertSame([
            'courseid' => (string) $this->course->id,
            'competencyid' => (string) $this->competencies[1]->get('id'),
            'userid' => (string) $ids['Caio'],
        ], $found['next'][1]);

        $this->assertSame(['next'], array_keys(self::neighbours($this->course_top(personpage::REPORT, [], 'Ana'))));
        $this->assertSame(['previous'], array_keys(self::neighbours($this->course_top(personpage::REPORT, [], 'Caio'))));

        $last = self::getDataGenerator()->create_and_enrol($this->course, 'student', [
            'firstname' => 'Davi',
            'lastname' => 'Abreu',
        ]);
        $this->learners['Davi'] = $last;
        $this->as_user($this->teacher);
        $picker = classreport::find_learners(\context_course::instance($this->course->id), 0, 0, '')['learners'];
        $this->assertSame(
            [$ids['Ana'], $ids['Bia'], $ids['Caio'], (int) $last->id],
            array_column($picker, 'id'),
            'Precondition: the picker.'
        );
        foreach ([personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
            $found = self::neighbours($this->course_top($kind, [], 'Davi'));
            $this->assertSame(['previous' => $ids['Caio']], array_map(static fn(array $side): int => $side[0], $found), $kind);
        }
    }

    /**
     * With groups the neighbours are the group's and every link names it, the picker's too, whatever group core's menu
     * writes into the session meanwhile; a group that keeps its members to itself names nobody.
     *
     * @return void
     */
    public function test_the_links_name_the_group_the_list_was_read_under(): void {
        $this->class_of_three(SEPARATEGROUPS);
        $generator = self::getDataGenerator();
        $ids = array_map(static fn(\stdClass $user): int => (int) $user->id, $this->learners);
        $groups = [];
        foreach (['A' => ['Ana', 'Bia', 'Caio'], 'B' => ['Bia', 'Caio']] as $name => $members) {
            $groups[$name] = (int) $generator->create_group(['courseid' => $this->course->id, 'name' => $name])->id;
            foreach (array_merge(array_map(static fn(string $m): int => $ids[$m], $members), [$this->teacher->id]) as $userid) {
                $generator->create_group_member(['groupid' => $groups[$name], 'userid' => $userid]);
            }
        }
        $this->as_user($this->teacher);
        foreach ([personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
            $_GET['group'] = $groups['A'];
            groups_get_course_group($this->course, true);
            $html = $this->course_top($kind);
            $found = self::neighbours($html);
            $this->assertSame([$ids['Ana'], $ids['Caio']], [$found['previous'][0], $found['next'][0]], $kind);
            $this->assertSame((string) $groups['A'], $found['next'][1]['group'], $kind);

            $_GET['group'] = $groups['B'];
            groups_get_course_group($this->course, true);
            $html = $this->course_top($kind);
            $found = self::neighbours($html);
            $this->assertSame(['next'], array_keys($found), "{$kind}: Ana is not in the group.");
            $this->assertSame((string) $groups['B'], $found['next'][1]['group'], $kind);
            $props = self::props($html);
            $this->assertSame($groups['B'], $props['groupid'], $kind);
            $this->assertStringContainsString('group=' . $groups['B'], $props['allurl'], $kind);
            $this->assertSame(1, self::parse($html)->query(
                "//div[contains(@class, 'dim-comp-under')]//select[@name='group']"
            )->length, "{$kind}: the group can be changed.");
        }

        // A group whose members the reader may not see is listed by nobody, so core's page would not find them either.
        $hidden = (int) $generator->create_group([
            'courseid' => $this->course->id,
            'visibility' => GROUPS_VISIBILITY_OWN,
        ])->id;
        foreach ([$ids['Ana'], $ids['Bia'], $this->teacher->id] as $userid) {
            $generator->create_group_member(['groupid' => $hidden, 'userid' => $userid]);
        }
        $context = \context_course::instance($this->course->id);
        $teacher = current(get_archetype_roles('teacher'));
        $_GET['group'] = $hidden;
        groups_get_course_group($this->course, true);
        $this->assertSame([$ids['Ana']], array_column(self::neighbours($this->course_top(personpage::REPORT)), 0), 'The control.');
        assign_capability('moodle/course:viewhiddengroups', CAP_PROHIBIT, $teacher->id, $context, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->as_user($this->teacher);
        groups_get_course_group($this->course, true);
        $this->assertSame([], self::neighbours($this->course_top(personpage::REPORT)));
    }

    /**
     * The picker's props, as the page carries them.
     *
     * @param string $html The page.
     * @return array
     */
    private static function props(string $html): array {
        $node = self::parse($html)->query('//*[contains(@data-react-component, "PersonPicker")]')->item(0);

        return json_decode($node->getAttribute('data-react-props'), true);
    }

    /**
     * The picker's props name nobody, the learner on show included; the button finds the name in the heading.
     *
     * @return void
     */
    public function test_the_pickers_props_name_nobody(): void {
        $this->class_of_three();
        $this->as_user($this->teacher);
        foreach ([personpage::REPORT => 0, personpage::COURSECOMPETENCY => 1] as $kind => $competency) {
            $html = $this->course_top($kind);
            $props = self::props($html);
            $written = json_encode($props);
            foreach ($this->learners as $learner) {
                foreach ([$learner->firstname, $learner->lastname, $learner->email] as $word) {
                    $this->assertStringNotContainsString($word, $written, $kind);
                }
            }
            $this->assertSame((int) $this->learners['Bia']->id, $props['userid'], $kind);
            $this->assertSame($competency ? (int) $this->competencies[1]->get('id') : 0, $props['competencyid'], $kind);
            $this->assertSame('Bia Braga', self::words(self::parse($html), "//*[@id='{$props['nameid']}']"), $kind);
            $this->assertStringNotContainsString('user=', $props['allurl'], "{$kind}: every learner is the class report.");
        }
    }

    /**
     * Names are escaped once: the learner's, a neighbour's in the link and in its accessible name, the plan's.
     *
     * @return void
     */
    public function test_names_are_escaped_once(): void {
        global $DB, $OUTPUT;
        $this->class_of_three();
        foreach (['Ana', 'Bia'] as $name) {
            $this->learners[$name]->lastname .= ' & <Sons>';
            $DB->set_field('user', 'lastname', $this->learners[$name]->lastname, ['id' => $this->learners[$name]->id]);
        }
        $this->plan->set('name', 'Salt & pepper');
        $this->plan->update();

        $this->open(personpage::PLAN, $this->plan_params(personpage::PLAN));
        $html = $OUTPUT->context_header();
        $this->assertSame(1, substr_count($html, '>Bia Braga &amp; &lt;Sons&gt;</h1>'));
        $this->assertSame('Salt & pepper', self::words(self::parse($html), '//*[contains(@class, "__context")]/span[1]'));
        $this->assertStringNotContainsString('&amp;amp;', $html);

        $this->as_user($this->teacher);
        $html = $this->course_top(personpage::REPORT);
        $this->assertStringContainsString('aria-label="Previous learner: Ana Alves &amp; &lt;Sons&gt;"', $html);
        $this->assertStringContainsString('<span>Ana Alves &amp; &lt;Sons&gt;</span>', $html);
        $this->assertStringNotContainsString('<Sons>', $html);
    }

    /**
     * What the header says is not said again: the plan's name and progress on its page, and its name over a competency.
     * Core's words stay in any other heading, and the title of the competency is the second heading.
     *
     * @return void
     */
    public function test_the_plans_name_is_said_once(): void {
        global $OUTPUT, $PAGE;
        $this->class_of_three();
        $this->open(personpage::PLAN, $this->plan_params(personpage::PLAN));
        $xpath = self::parse($OUTPUT->context_header()
            . self::tool_lp()->render(new \tool_lp\output\plan_page($this->plan)));
        $this->assertTrue($xpath->query('//h2[@data-region="dim-comp-planname"]')->item(0)->hasAttribute('hidden'));
        $progress = '//dl/*[self::dt or self::dd][@data-region="dim-comp-planprogress"]';
        $this->assertSame([2, 2], [$xpath->query($progress)->length, $xpath->query($progress . '[@hidden]')->length]);
        $this->assertSame(0, $xpath->query('//dl/dt[1][@hidden]')->length, 'The status keeps its row, for its links.');
        $this->assertSame(1, $xpath->query('//*[@data-region="plan-page"]//a[contains(@href, "editplan.php")]')->length);
        $this->assertSame(
            '1 out of 2 competencies are proficient',
            self::words($xpath, '//*[@data-region="plan-summary"]//*[@data-dim-label="xcompetenciesproficientoutofy"]')
        );

        $this->open(personpage::PLANCOMPETENCY, $this->plan_params(personpage::PLANCOMPETENCY));
        $output = self::tool_lp();
        $this->assertSame('', $output->heading('Kitchen plan'));
        $this->assertStringContainsString('Another heading', $output->heading('Another heading'));
        $this->assertStringContainsString('Kitchen plan', $output->heading('Kitchen plan', 3));
        $summary = new \tool_lp\output\user_competency_summary_in_plan(
            $this->competencies[0]->get('id'),
            $this->plan->get('id')
        );
        $this->assertSame(1, self::parse($output->render($summary))->query('//h2[contains(., "Salads")]')->length);

        $this->open(personpage::EVIDENCE);
        $this->assertStringContainsString('Kitchen plan', self::tool_lp()->heading('Kitchen plan'));

        $this->open(personpage::COMPETENCY);
        $row = \core_competency\user_competency::get_record(['userid' => $this->learners['Bia']->id]);
        $html = self::tool_lp()->render(new \tool_lp\output\user_competency_summary($row));
        $this->assertSame(1, self::parse($html)->query('//h2[contains(., "Salads")]')->length);
    }

    /**
     * Core's message and contact buttons keep their links, their attributes and their words.
     *
     * @return void
     */
    public function test_cores_buttons_are_kept(): void {
        global $CFG, $OUTPUT;
        $this->class_of_three();
        $CFG->messaging = 1;
        $CFG->messagingallusers = 1;
        $this->open(personpage::EVIDENCE);
        $xpath = self::parse($OUTPUT->context_header());
        $bia = $this->learners['Bia']->id;
        foreach (['message-user-button' => 'Message', 'toggle-contact-button' => 'Add to contacts'] as $id => $words) {
            $link = $xpath->query("//div[contains(@class, '__buttons')]/a[@id='{$id}'][@role='button'][@data-userid='{$bia}']");
            $this->assertSame(1, $link->length, $id);
            $this->assertSame($words, trim($link->item(0)->textContent), $id);
        }

        $CFG->messaging = 0;
        $this->open(personpage::EVIDENCE);
        $this->assertStringNotContainsString('__buttons', $OUTPUT->context_header());
    }

    /**
     * The header costs the same whatever the number of competencies and of learners.
     *
     * Each page is read once before it is counted, so the two counts differ only by what there is more of; a margin of
     * two leaves room for what a cache holds or not, below what the six or eight more of them would cost.
     *
     * @return void
     */
    public function test_the_cost_does_not_grow(): void {
        global $DB, $OUTPUT, $PAGE;
        $this->class_of_three();
        $generator = self::getDataGenerator();
        $lpg = $generator->get_plugin_generator('core_competency');
        $count = function () use ($DB, &$OUTPUT): array {
            $reads = [];
            foreach ([personpage::PLAN, personpage::REPORT, personpage::COURSECOMPETENCY] as $kind) {
                foreach ([1, 2] as $time) {
                    $before = $DB->perf_get_reads();
                    if ($kind === personpage::PLAN) {
                        $this->open($kind, $this->plan_params($kind));
                        $html = $OUTPUT->context_header();
                    } else {
                        $html = $this->course_top($kind);
                    }
                    $reads[$kind] = $DB->perf_get_reads() - $before;
                    $this->assertStringContainsString(self::HEADER, $html);
                }
            }
            return $reads;
        };
        $few = $count();

        // Core's list of every learner is read once, whoever asks for it, and the report's order in a statement of its own.
        $this->as_user($this->teacher);
        $this->open(personpage::COURSECOMPETENCY);
        $person = personpage::current($PAGE);
        $this->assertCount(3, $person->navigation($OUTPUT)->users);
        $before = $DB->perf_get_reads();
        $this->assertNull($person->group($OUTPUT));
        $this->assertSame($before, $DB->perf_get_reads());
        $this->assertCount(2, $person->neighbours($OUTPUT));
        $this->assertLessThanOrEqual($before + 2, $DB->perf_get_reads());
        $this->setAdminUser();

        for ($i = 0; $i < 8; $i++) {
            $generator->create_and_enrol($this->course, 'student');
            $competency = $lpg->create_competency([
                'competencyframeworkid' => $this->competencies[0]->get('competencyframeworkid'),
            ]);
            $lpg->create_plan_competency(['planid' => $this->plan->get('id'), 'competencyid' => $competency->get('id')]);
        }
        foreach ($count() as $kind => $reads) {
            $this->assertEqualsWithDelta($few[$kind], $reads, 2, $kind);
        }
    }
}
