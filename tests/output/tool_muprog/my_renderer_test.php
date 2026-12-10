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
 * Theme Dimensions - The learner's program page drawn through a real header and tool_muprog's renderer.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output\tool_muprog;

use theme_dimensions\local\category\fixture;
use theme_dimensions\local\hook\output\program_page_arm;
use theme_dimensions\local\programfixture;
use theme_dimensions\local\programs\learnerpage;
use theme_dimensions\local\programs\programshapes;
use theme_dimensions\output\program_hero;
use theme_dimensions\output\program_page;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../local/category/fixture.php');
require_once(__DIR__ . '/../../local/programfixture.php');
require_once(__DIR__ . '/../../local/programs/programshapes.php');

/**
 * The arming before the header, the hero in it and the body in place of muprog's three blocks, each beside muprog's
 * own page where the decision refuses.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(my_renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(program_page_arm::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(program_hero::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(program_page::class)]
final class my_renderer_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget();
        program_hero::reset();
        $this->programs_or_skip();
    }

    #[\Override]
    protected function tearDown(): void {
        program_hero::reset();
        parent::tearDown();
    }

    /**
     * muprog's program page as its script leaves it before the header, and the header's start: the arming hook.
     *
     * @param \stdClass $program The program in the address.
     * @param \stdClass $pageuser The user muprog set the page's context to.
     * @return \core\output\core_renderer The page's core renderer.
     */
    private function start_page(\stdClass $program, \stdClass $pageuser): \core\output\core_renderer {
        global $PAGE;

        $PAGE = new \moodle_page();
        $PAGE->set_context(\core\context\user::instance($pageuser->id));
        $PAGE->set_url('/admin/tool/muprog/my/program.php', ['id' => $program->id]);
        $PAGE->set_pagetype(learnerpage::PAGETYPE);
        $PAGE->set_pagelayout('report');
        $PAGE->force_theme('dimensions');
        $core = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        program_page_arm::callback(new \core\hook\output\before_http_headers($core));
        return $core;
    }

    /**
     * The three blocks muprog's script prints after the header, through the renderer the factory hands it.
     *
     * @param \stdClass $program The program.
     * @param \stdClass $user The allocated user.
     * @return string[] The program, the allocation and the progress blocks.
     */
    private function blocks(\stdClass $program, \stdClass $user): array {
        global $DB, $PAGE;

        $program = $DB->get_record('tool_muprog_program', ['id' => $program->id], '*', MUST_EXIST);
        $allocation = $DB->get_record('tool_muprog_allocation', ['programid' => $program->id, 'userid' => $user->id]);
        $source = $DB->get_record('tool_muprog_source', ['id' => $allocation->sourceid], '*', MUST_EXIST);
        $renderer = $PAGE->get_renderer('tool_muprog', 'my');
        $this->assertInstanceOf(my_renderer::class, $renderer, 'The factory hands muprog the theme\'s renderer.');
        return [
            $renderer->render_program($program),
            $renderer->render_user_allocation($program, $source, $allocation),
            $renderer->render_user_progress($program, $allocation),
        ];
    }

    /**
     * The learner's own page: the hero is armed with the body classes, the header is the hero, the program block is
     * the theme's body and the two other blocks are empty (nothing of theirs is missing from it). Another user's page,
     * the control, keeps all of muprog's.
     *
     * @return void
     */
    public function test_the_learners_own_page_is_the_themes_and_another_users_is_muprogs(): void {
        global $PAGE;

        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $other = $generator->create_user();
        $program = $this->shaped('Alpha & Omega', [['attendance' => 'Opening'], ['attendance' => 'Closing']]);
        $this->allocate($program, $learner);
        $this->allocate($program, $other);

        $this->become($learner);
        $core = $this->start_page($program, $learner);
        $this->assertNotNull(program_hero::current());
        $this->assertStringContainsString(program_page::BODY_CLASS, $PAGE->bodyclasses);
        $this->assertStringContainsString(program_page::LANDING_CLASS, $PAGE->bodyclasses);
        $header = $core->full_header();
        $this->assertStringContainsString('id="page-header"', $header);
        $this->assertStringContainsString('dim-program__hero', $header);
        $this->assertStringContainsString('Alpha &amp; Omega', $header);
        $this->assertStringNotContainsString('Alpha &amp;amp; Omega', $header);
        $this->assertStringContainsString(get_string('programpage_itemsdone', 'theme_dimensions', (object) [
            'done' => 0,
            'total' => 2,
        ]), $header);
        $this->assertStringNotContainsString('%', $header, 'No percentage of the program (D3).');
        [$body, $allocation, $progress] = $this->blocks($program, $learner);
        $this->assertStringContainsString('data-region="dim-program"', $body);
        $this->assertSame('', $allocation);
        $this->assertSame('', $progress);

        // The control: another user's page, drawn for the same viewer, is muprog's whole page.
        $core = $this->start_page($program, $other);
        $this->assertNull(program_hero::current(), 'An earlier arming is reset.');
        $this->assertStringNotContainsString(program_page::BODY_CLASS, $PAGE->bodyclasses);
        $this->assertStringNotContainsString('dim-program__hero', $core->full_header());
        [$body, $allocation, $progress] = $this->blocks($program, $other);
        $this->assertStringNotContainsString('data-region="dim-program"', $body);
        $this->assertNotSame('', $allocation);
        $this->assertNotSame('', $progress);
    }

    /**
     * A hero armed for one program never draws another program's blocks: muprog draws those.
     *
     * @return void
     */
    public function test_a_hero_of_another_program_leaves_muprogs_blocks(): void {
        $learner = self::getDataGenerator()->create_user();
        $alpha = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $beta = $this->shaped('Beta', [['attendance' => 'Aula']]);
        $this->allocate($alpha, $learner);
        $this->allocate($beta, $learner);

        $this->become($learner);
        $this->start_page($alpha, $learner);
        $this->assertNotNull(program_hero::current());
        [$body, , $progress] = $this->blocks($alpha, $learner);
        $this->assertStringContainsString('data-region="dim-program"', $body, 'The control.');
        $this->assertSame('', $progress);
        [$body, $allocation, $progress] = $this->blocks($beta, $learner);
        $this->assertStringNotContainsString('data-region="dim-program"', $body);
        $this->assertNotSame('', $allocation);
        $this->assertNotSame('', $progress);
    }

    /**
     * A course step links the course and shows its own progress only where the person enters it now; a step muprog
     * keeps locked is named without a link or a bar, and says why.
     *
     * @return void
     */
    public function test_a_course_is_linked_and_measured_only_where_the_person_enters_it(): void {
        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $first = $this->course('First');
        $generator->create_module('page', ['course' => $first->id], ['completion' => COMPLETION_TRACKING_MANUAL]);
        $second = $this->course('Second');
        $program = $this->shaped('Alpha', [['course' => $first], ['course' => $second]]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);

        $this->become($learner);
        $this->start_page($program, $learner);
        $context = program_hero::current()->page()->export_for_template($this->renderer());
        $steps = array_merge(...array_column($context->sections, 'steps'));
        $this->assertCount(2, $steps);
        [$open, $locked] = $steps;

        $this->assertSame((new \core\url('/course/view.php', ['id' => $first->id]))->out(false), $open['url']);
        $this->assertTrue($open['hasprogress']);
        $this->assertSame(0, $open['progress']);
        $this->assertSame(
            get_string('programpage_continue', 'theme_dimensions', 'First'),
            $context->primary['label']
        );

        $this->assertNull($locked['url']);
        $this->assertFalse($locked['hasprogress']);
        $this->assertTrue($locked['islocked']);
        $this->assertSame(get_string('programpage_reason_after', 'theme_dimensions', 'First'), $locked['lock']['reason']);
    }

    /**
     * A text custom field of tool_muprog's, in one of its areas, visible to everybody (muprog shows a field with no
     * visibility configured to its editors alone).
     *
     * @param string $area 'program' or 'allocation'.
     * @param string $shortname The field's short name.
     * @return \core_customfield\field_controller
     */
    private function muprog_field(string $area, string $shortname): \core_customfield\field_controller {
        $generator = self::getDataGenerator()->get_plugin_generator('core_customfield');
        $category = $generator->create_category(['component' => 'tool_muprog', 'area' => $area, 'itemid' => 0]);
        return $generator->create_field([
            'categoryid' => $category->get('id'),
            'type' => 'text',
            'shortname' => $shortname,
            'name' => ucfirst($shortname),
            'configdata' => ['visibilityeveryone' => 1],
        ]);
    }

    /**
     * What muprog shows and the page does not is printed below the page by muprog's own blocks: the program's tags, and
     * muprog's details list where a program field is too long for a chip or the allocation has a field. The control is
     * the same page before any of them exists, whose two blocks are empty. Audit BUG7-M4 (4).
     *
     * @return void
     */
    public function test_what_the_page_does_not_show_is_left_to_muprog_below_it(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $allocation = $this->allocate($program, $learner);
        $programfield = $this->muprog_field('program', 'area');
        $allocationfield = $this->muprog_field('allocation', 'cohortcode');
        $generator = self::getDataGenerator()->get_plugin_generator('core_customfield');

        $this->become($learner);
        $this->start_page($program, $learner);
        [, $details, $progress] = $this->blocks($program, $learner);
        $this->assertSame(['', ''], [$details, $progress], 'The control: the page shows everything.');

        $generator->add_instance_data($programfield, (int) $program->id, 'Short');
        $this->start_page($program, $learner);
        $this->assertSame('', $this->blocks($program, $learner)[1], 'A field the hero shows as a chip.');

        $long = str_repeat('Leadership and management ', 3);
        $DB->set_field('customfield_data', 'value', $long, ['fieldid' => $programfield->get('id')]);
        $DB->set_field('customfield_data', 'charvalue', $long, ['fieldid' => $programfield->get('id')]);
        $this->start_page($program, $learner);
        $this->assertStringContainsString(trim($long), $this->blocks($program, $learner)[1], 'Too long for a chip.');

        $DB->delete_records('customfield_data', ['fieldid' => $programfield->get('id')]);
        $generator->add_instance_data($allocationfield, (int) $allocation->id, 'Cohort 7');
        $this->start_page($program, $learner);
        $this->assertStringContainsString('Cohort 7', $this->blocks($program, $learner)[1], 'An allocation field.');

        $DB->delete_records('customfield_data', ['fieldid' => $allocationfield->get('id')]);
        $this->setAdminUser();
        \core_tag_tag::set_item_tags(
            'tool_muprog',
            'tool_muprog_program',
            $program->id,
            \core\context\system::instance(),
            ['Leadership']
        );
        $this->become($learner);
        $this->start_page($program, $learner);
        $tags = $this->blocks($program, $learner)[1];
        $this->assertStringContainsString('Leadership', $tags);
        $this->assertStringNotContainsString(get_string('programstatus', 'tool_muprog'), $tags, 'The tags alone.');
    }

    /**
     * muprog's two blocks ask the page what it leaves them once: the fields, the allocation's fields and the tags are
     * read by the first question and never again on the same page. The control is that first question, which reads.
     * Audit R8-B2.
     *
     * @return void
     */
    public function test_muprogs_blocks_ask_the_page_once(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);

        $this->become($learner);
        $this->start_page($program, $learner);
        $page = program_hero::current()->page();
        $reads = $DB->perf_get_reads();
        $left = $page->left_to_muprog();
        $tags = $page->tags();
        $this->assertGreaterThan($reads, $DB->perf_get_reads(), 'The control: the first question reads.');

        $reads = $DB->perf_get_reads();
        $this->assertSame($left, $page->left_to_muprog());
        $this->assertSame($tags, $page->tags());
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    /**
     * With an issued certificate the main action is its download only while the program is completed: after muprog's
     * reset (the completion cleared, the issue kept) it is the next step again, and the certificate stays linked in its
     * block. Audit R7-M2.
     *
     * @return void
     */
    public function test_after_a_reset_the_main_action_is_the_next_step(): void {
        global $DB;

        if (!\theme_dimensions\local\programs\certificate::available()) {
            $this->markTestSkipped('tool_certificate is not installed.');
        }
        $learner = self::getDataGenerator()->create_user();
        $first = $this->course('First');
        $program = $this->shaped('Alpha', [['course' => $first]]);
        $allocation = $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);
        $this->setAdminUser();
        $template = self::getDataGenerator()->get_plugin_generator('tool_certificate')->create_template((object) [
            'name' => 'Alpha certificate',
        ]);
        $DB->insert_record('tool_muprog_cert', (object) ['programid' => $program->id, 'templateid' => $template->get_id(),
            'expirydatetype' => 0, 'expirydateoffset' => null, 'timecreated' => time()]);
        $issue = self::getDataGenerator()->get_plugin_generator('tool_certificate')
            ->issue($template, $learner, null, [], 'tool_muprog');
        $DB->insert_record('tool_muprog_cert_issue', (object) ['programid' => $program->id,
            'allocationid' => $allocation->id, 'timecompleted' => time(), 'issueid' => $issue->id, 'timecreated' => time()]);
        $DB->set_field('tool_muprog_allocation', 'timecompleted', time() - HOURSECS, ['id' => $allocation->id]);
        $url = \tool_certificate\template::view_url($issue->code)->out(false);

        $this->become($learner);
        $this->start_page($program, $learner);
        $context = program_hero::current()->page()->export_for_template($this->renderer());
        $this->assertSame($url, $context->primary['url'], 'The control: completed, the certificate is the action.');

        $DB->set_field('tool_muprog_allocation', 'timecompleted', null, ['id' => $allocation->id]);
        $this->start_page($program, $learner);
        $context = program_hero::current()->page()->export_for_template($this->renderer());
        $this->assertSame(get_string('programpage_continue', 'theme_dimensions', 'First'), $context->primary['label']);
        $this->assertSame($url, $context->certificate['url'], 'The issue stays linked in its block.');
    }

    /**
     * A course completed whose completion waits for its delay says when it completes, shows no progress and is not the
     * main action, and the course after it says when it opens; the control is the same course before its completion.
     * Audit BUG7-M4 (2).
     *
     * @return void
     */
    public function test_a_completion_waiting_for_its_delay_is_not_in_progress(): void {
        $learner = self::getDataGenerator()->create_user();
        $slow = $this->course('Slow');
        self::getDataGenerator()->create_module('page', ['course' => $slow->id], ['completion' => COMPLETION_TRACKING_MANUAL]);
        $then = $this->course('Then');
        $program = $this->shaped('Delay', [['course' => $slow, 'delay' => DAYSECS], ['course' => $then]]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);
        $steps = function (): array {
            $context = program_hero::current()->page()->export_for_template($this->renderer());
            return [$context, array_merge(...array_column($context->sections, 'steps'))];
        };

        $this->become($learner);
        $this->start_page($program, $learner);
        [$context, [$first]] = $steps();
        $this->assertSame(get_string('landing_trail_state_current', 'theme_dimensions'), $first['statelabel'], 'The control.');
        $this->assertTrue($first['hasprogress']);
        $this->assertSame(get_string('programpage_continue', 'theme_dimensions', 'Slow'), $context->primary['label']);

        $this->complete($slow, $learner);
        $this->become($learner);
        $this->start_page($program, $learner);
        [$context, [$first, $second]] = $steps();
        $pending = (int) $this->answer_of($program)['steps'][0]['pending'];
        $this->assertGreaterThan(time(), $pending);
        $date = userdate($pending, get_string('strftimedate', 'langconfig'));
        $this->assertSame(get_string('programpage_step_pending', 'theme_dimensions', $date), $first['statelabel']);
        $this->assertFalse($first['hasprogress']);
        $this->assertNull($context->primary);
        $this->assertSame(get_string('programpage_reason_start', 'theme_dimensions', $date), $second['lock']['reason']);
        $this->assertSame(get_string('programpage_why_pending', 'theme_dimensions', $date), $second['lock']['explain']);
    }

    /**
     * A step in a set of minimum points says what it counts, a step elsewhere does not; the hero counts the items the
     * page withholds beside the items complete, and says nothing while every item is drawn. Audit BUG7-M4 (1), (4).
     *
     * @return void
     */
    public function test_points_and_withheld_items_are_said(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $course = $this->course('Withheld');
        $program = $this->shaped('Alpha', [
            ['set' => 'Scored', 'type' => 'minpoints', 'minpoints' => 4, 'children' => [['attendance' => 'Opening']]],
            ['attendance' => 'Closing'],
            ['course' => $course],
        ], [], 'allinanyorder');
        $this->item_field($program, 'Opening', 'points', 3);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);

        $this->become($learner);
        $this->start_page($program, $learner);
        $context = program_hero::current()->page()->export_for_template($this->renderer());
        $labels = array_column(array_merge(...array_column($context->sections, 'steps')), 'pointslabel', 'name');
        $this->assertSame(['Opening' => '3 points', 'Closing' => null, 'Withheld' => null], $labels);
        $this->assertNull($context->hiddenlabel, 'The control: every item is drawn.');

        $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
        self::forget();
        $this->start_page($program, $learner);
        $context = program_hero::current()->page()->export_for_template($this->renderer());
        $this->assertSame(get_string('programpage_hidden_one', 'theme_dimensions'), $context->hiddenlabel);
        $this->assertStringNotContainsString('Withheld', json_encode($context));
    }

    /**
     * The reader's answer for the session user's program.
     *
     * @param \stdClass $program The program.
     * @return array
     */
    private function answer_of(\stdClass $program): array {
        return \theme_dimensions\local\programs\programs::page((int) $program->id, time());
    }

    /**
     * The page's renderer, for an export.
     *
     * @return \core\output\renderer_base
     */
    private function renderer(): \core\output\renderer_base {
        global $PAGE;

        return $PAGE->get_renderer('core');
    }
}
