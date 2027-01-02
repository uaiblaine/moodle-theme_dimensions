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
 * Theme Dimensions - Tests for the report_competency renderer: the class report and core's breakdown
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use context_course;
use PHPUnit\Framework\Attributes\CoversClass;
use report_competency\output\report;
use report_competency\output\user_course_navigation;
use theme_dimensions\local\competency\classreport;

/**
 * Report/competency/index.php under the theme: the class report without `user`, core's breakdown with it, and core's
 * breakdown for a viewer who reads learners only through per-user grants.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(report_competency_renderer::class)]
#[CoversClass(classreport::class)]
final class report_competency_renderer_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private $course;

    /** @var \stdClass A learner. */
    private $learner;

    /** @var \stdClass A non-editing teacher. */
    private $teacher;

    /**
     * A course with one competency, a learner and a teacher.
     *
     * @return void
     */
    private function course_with_learner(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $lpg = $generator->get_plugin_generator('core_competency');
        $this->course = $generator->create_course();
        $framework = $lpg->create_framework();
        $competency = $lpg->create_competency(['competencyframeworkid' => $framework->get('id'), 'shortname' => 'Salads']);
        $lpg->create_course_competency(['courseid' => $this->course->id, 'competencyid' => $competency->get('id')]);
        $this->learner = $generator->create_and_enrol($this->course, 'student');
        $this->teacher = $generator->create_and_enrol($this->course, 'teacher');
    }

    /**
     * Put report/competency/index.php of the course under this theme, before any renderer exists.
     *
     * @param int|null $user The `user` parameter of the request, null for none.
     * @param bool $table Whether the request asks for core's table of the class report.
     * @return report_competency_renderer
     */
    private function page(?int $user, bool $table = false): report_competency_renderer {
        global $PAGE;
        if ($table) {
            $_GET[class_report_view::PARAM_VIEW] = class_report_view::VIEW_TABLE;
        }
        if ($user !== null) {
            $_GET[classreport::PARAM_USER] = $user;
        }
        $PAGE->set_course($this->course);
        $PAGE->set_url('/report/competency/index.php', ['id' => $this->course->id]);
        $PAGE->force_theme('dimensions');

        return $PAGE->get_renderer('report_competency');
    }

    /**
     * The factory really does hand over this theme's renderer.
     *
     * The class name a theme override must carry is derived, not declared, so a file in the wrong directory or a
     * namespace off by one level fails by silently doing nothing at all: core's renderer answers, and the page is
     * core's one learner again.
     *
     * @return void
     */
    public function test_the_theme_renderer_is_the_one_the_factory_returns(): void {
        $this->course_with_learner();
        $this->assertInstanceOf(report_competency_renderer::class, $this->page(null));
    }

    /**
     * Without `user`, the report is the class report, core's export is not called (no row inserted for the learner
     * index.php picked), and the learner's heading is not drawn.
     *
     * @return void
     */
    public function test_without_a_learner_the_page_is_the_class_report(): void {
        global $DB;
        $this->course_with_learner();
        $this->setUser($this->teacher);
        $renderer = $this->page(null);
        $before = $DB->count_records('competency_usercompcourse');

        $html = $renderer->render(new report($this->course->id, $this->learner->id, 0));
        $this->assertStringContainsString('data-region="dim-comp-classreport"', $html);
        $this->assertStringNotContainsString('competency-breakdown-report', $html);
        $this->assertSame($before, $DB->count_records('competency_usercompcourse'), 'Core\'s export was not called.');
        $this->assertSame('', $renderer->context_header(['heading' => 'First learner'], 3));
    }

    /**
     * With `user`, the report is core's breakdown through the theme's copy, and a heading that is no person's is core's.
     *
     * @return void
     */
    public function test_with_a_learner_the_page_is_cores_breakdown(): void {
        $this->course_with_learner();
        $this->setUser($this->teacher);
        $renderer = $this->page((int) $this->learner->id);

        $html = $renderer->render(new report($this->course->id, $this->learner->id, 0));
        $this->assertStringContainsString('data-region="competency-breakdown-report"', $html);
        $this->assertStringContainsString('dim-comp-report', $html);
        $this->assertStringNotContainsString('dim-comp-classreport', $html);
        $this->assertStringContainsString('First learner', $renderer->context_header(['heading' => 'First learner'], 3));
    }

    /**
     * A viewer who reads the learner only through a grant in the learner's user context keeps core's one-learner page
     * without `user`: the class needs the course-level capability.
     *
     * @return void
     */
    public function test_a_per_user_grant_keeps_cores_page(): void {
        $this->course_with_learner();
        $mentor = $this->getDataGenerator()->create_user();
        $roleid = create_role('Mentor', 'compmentor', '');
        $usercontext = \context_user::instance($this->learner->id);
        assign_capability(classreport::USERVIEW, CAP_ALLOW, $roleid, $usercontext);
        role_assign($roleid, $mentor->id, $usercontext);
        $this->setUser($mentor);
        $this->assertFalse(classreport::may_view(context_course::instance($this->course->id)), 'Precondition.');

        $html = $this->page(null)->render(new report($this->course->id, $this->learner->id, 0));
        $this->assertStringContainsString('data-region="competency-breakdown-report"', $html);
        $this->assertStringNotContainsString('dim-comp-classreport', $html);
    }

    /**
     * Over the class report's view there is no navigation of core's: its bar and its picker are the page's. Where core
     * finds nobody to grade it draws no report, so there the navigation is the way out and stays.
     *
     * @return void
     */
    public function test_the_view_has_no_navigation_of_cores_over_it(): void {
        $this->course_with_learner();
        $this->setUser($this->teacher);
        $baseurl = new \moodle_url('/report/competency/index.php');
        $renderer = $this->page(null);

        $this->assertSame('', $renderer->render(
            new user_course_navigation($this->learner->id, $this->course->id, $baseurl, 0)
        ));
        $html = $renderer->render(new user_course_navigation(0, $this->course->id, $baseurl, 0));
        $this->assertStringContainsString('user-competency-course-navigation', $html);
    }

    /**
     * Over core's table of the class report the navigation is the group selector, which keeps the table, and nothing in a
     * course without groups; the table itself leads back to the view, the activity in force kept.
     *
     * @return void
     */
    public function test_the_table_keeps_its_group_selector_and_leads_back(): void {
        $this->course_with_learner();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $baseurl = new \moodle_url('/report/competency/index.php');
        $renderer = $this->page(null, true);

        $nav = new user_course_navigation($this->learner->id, $this->course->id, $baseurl, $page->cmid);
        $this->assertSame('', $renderer->render($nav), 'No group to choose.');
        $html = $renderer->render(new report($this->course->id, $this->learner->id, $page->cmid));
        $this->assertSame(1, preg_match('~<a class="btn[^"]*__back" href="([^"]*)"~', $html, $back));
        $this->assertSame(
            (new \moodle_url($baseurl, ['id' => $this->course->id, 'mod' => $page->cmid]))->out(false),
            html_entity_decode($back[1])
        );

        global $DB;
        $DB->set_field('course', 'groupmode', VISIBLEGROUPS, ['id' => $this->course->id]);
        rebuild_course_cache((int) $this->course->id, true);
        $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $html = $renderer->render($nav);
        $this->assertMatchesRegularExpression('~<input[^>]*name="view"[^>]*value="table"~', $html);
        $this->assertStringContainsString('name="group"', $html);
        $this->assertStringNotContainsString('<select id="module-nav-', $html);
        $this->assertStringNotContainsString(fullname($this->learner), $html);
    }

    /**
     * On a breakdown without the person header, which these pages have no page type for, core's navigation offers "All
     * learners" without choosing it. With the header: {@see person_header_test}.
     *
     * @return void
     */
    public function test_a_breakdowns_navigation_keeps_its_learner(): void {
        $this->course_with_learner();
        $this->setUser($this->teacher);
        $baseurl = new \moodle_url('/report/competency/index.php');

        $renderer = $this->page((int) $this->learner->id);
        $html = $renderer->render(new user_course_navigation($this->learner->id, $this->course->id, $baseurl, 0));
        $this->assertMatchesRegularExpression('~<option value="0"\s*>All learners</option>~', $html);
        $this->assertMatchesRegularExpression('~<option value="' . $this->learner->id . '"\s+selected="selected">~', $html);
        $this->assertStringContainsString('<input type="hidden" name="user" value="' . $this->learner->id . '">', $html);
        $this->assertStringContainsString('<select id="module-nav-', $html);
        $this->assertStringNotContainsString(get_string('competency_classreport_back', 'theme_dimensions'), $html);
    }

    /**
     * In class mode core's navigation names no learner: a separate-groups grader in no group, whose report is empty, would
     * read everybody in core's list of its active group.
     *
     * @return void
     */
    public function test_the_navigation_of_the_class_names_no_learner(): void {
        global $SESSION;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $one = $generator->create_and_enrol($this->course, 'student');
        $nogroup = $generator->create_and_enrol($this->course, 'teacher');
        $generator->create_group(['courseid' => $this->course->id]);
        $this->setUser($nogroup);
        $SESSION->activegroup = [];
        $baseurl = new \moodle_url('/report/competency/index.php');
        $nav = fn(int $userid): user_course_navigation =>
            new user_course_navigation($userid, $this->course->id, $baseurl, 0);
        $renderer = $this->page(null);

        $core = $nav((int) $one->id)->export_for_template($renderer);
        $this->assertSame([(int) $one->id], array_map('intval', array_column($core->users, 'id')), 'The control: core names them.');
        $html = $renderer->render($nav(0));
        $this->assertStringContainsString('<select id="module-nav-', $html, 'The control: the navigation is drawn.');
        $this->assertStringNotContainsString(fullname($one), $html);
    }

    /**
     * On a named learner's page without the person header the navigation is core's, with core's rule: the same viewer in no
     * group keeps core's list (the control that the limit belongs to class mode).
     *
     * @return void
     */
    public function test_a_breakdowns_selector_stays_cores_list(): void {
        global $SESSION;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $one = $generator->create_and_enrol($this->course, 'student');
        $nogroup = $generator->create_and_enrol($this->course, 'teacher');
        $this->setUser($nogroup);
        $SESSION->activegroup = [];
        $baseurl = new \moodle_url('/report/competency/index.php');

        $html = $this->page((int) $one->id)->render(new user_course_navigation($one->id, $this->course->id, $baseurl, 0));
        $this->assertStringContainsString('<option value="' . $one->id . '"', $html);
    }
}
