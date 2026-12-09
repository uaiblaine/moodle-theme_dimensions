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
     * the theme's body and the two other blocks are empty. Another user's page, the control, keeps all of muprog's.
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
     * The page's renderer, for an export.
     *
     * @return \core\output\renderer_base
     */
    private function renderer(): \core\output\renderer_base {
        global $PAGE;

        return $PAGE->get_renderer('core');
    }
}
