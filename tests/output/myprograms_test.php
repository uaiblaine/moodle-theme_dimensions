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
 * Theme Dimensions - "My programs" drawn through a real header: the cards above muprog's report.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\category\fixture;
use theme_dimensions\local\hook\output\program_page_arm;
use theme_dimensions\local\programfixture;
use theme_dimensions\local\programs\learnerlist;
use theme_dimensions\local\programs\programs;
use theme_dimensions\local\programs\programshapes;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');
require_once(__DIR__ . '/../local/programfixture.php');
require_once(__DIR__ . '/../local/programs/programshapes.php');

/**
 * The arming before the header, the header with its filter line and cards, and muprog's heading taken over as "All my
 * programs" above its report, each beside muprog's own list where the decision refuses.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(myprograms_hero::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(myprograms_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(program_page_arm::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(core_renderer::class)]
final class myprograms_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    /** @var string The catalogue button muprog puts in the page heading button. */
    private const CATALOGUE = '<a class="btn btn-secondary" href="https://example.com/catalogue">Catalogue</a>';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget();
        myprograms_hero::reset();
        program_hero::reset();
        $this->programs_or_skip();
    }

    #[\Override]
    protected function tearDown(): void {
        myprograms_hero::reset();
        program_hero::reset();
        unset($_GET[learnerlist::PARAM]);
        parent::tearDown();
    }

    /**
     * muprog's "My programs" as its script leaves it before the header, and the header's start: the arming hook.
     *
     * @param \stdClass $pageuser The user muprog set the page's context to.
     * @param bool $withuserid Whether the address names the user.
     * @return \core\output\core_renderer The page's core renderer.
     */
    private function start_page(\stdClass $pageuser, bool $withuserid = false): \core\output\core_renderer {
        global $PAGE;

        $PAGE = new \moodle_page();
        $PAGE->set_context(\core\context\user::instance($pageuser->id));
        $PAGE->set_url('/admin/tool/muprog/my/index.php', $withuserid ? ['userid' => $pageuser->id] : []);
        $PAGE->set_pagetype(learnerlist::PAGETYPE);
        $PAGE->set_pagelayout('report');
        $PAGE->set_title(get_string('myprograms', 'tool_muprog'));
        $PAGE->set_button(self::CATALOGUE);
        $PAGE->force_theme('dimensions');
        $core = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        program_page_arm::callback(new \core\hook\output\before_http_headers($core));
        return $core;
    }

    /**
     * The learner's own list: armed with its body class; the header keeps muprog's catalogue button and draws the cards
     * (each name escaped once, linked to the program page, no percentage); muprog's heading becomes "All my programs",
     * the anchor of "All", once, and only in the body: the same words printed before or while the header is (a block's
     * heading; audit BUG7-B4) stay core's. Another user's list, the control, is muprog's whole page.
     *
     * @return void
     */
    public function test_the_learners_own_list_is_the_themes_and_another_users_is_muprogs(): void {
        global $PAGE;

        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $other = $generator->create_user();
        $program = $this->shaped('Alpha & Omega', [['attendance' => 'Opening'], ['attendance' => 'Closing']]);
        $this->allocate($program, $learner);
        $this->allocate($program, $other);
        $title = get_string('myprograms', 'tool_muprog');

        $this->become($learner);
        $core = $this->start_page($learner);
        $this->assertNotNull(myprograms_hero::current());
        $this->assertStringContainsString(myprograms_page::BODY_CLASS, $PAGE->bodyclasses);
        $header = $core->full_header();
        $this->assertStringContainsString('data-region="dim-myprograms"', $header);
        $this->assertStringContainsString(self::CATALOGUE, $header, 'muprog\'s catalogue button stays.');
        $this->assertStringContainsString('Alpha &amp; Omega', $header);
        $this->assertStringNotContainsString('Alpha &amp;amp; Omega', $header);
        $programurl = (new \core\url('/admin/tool/muprog/my/program.php', ['id' => $program->id]))->out();
        $this->assertStringContainsString('href="' . $programurl . '"', $header);
        // One tab stop per card, named by the program: the title's link; the action repeats it for the pointer alone.
        $this->assertMatchesRegularExpression('~<a class="dim-myprograms__link" href="[^"]+">~', $header);
        $this->assertMatchesRegularExpression('~dim-myprograms__action" href="[^"]+" tabindex="-1" aria-hidden="true">~', $header);
        $this->assertStringNotContainsString('%', $header, 'No percentage of a program (D3).');
        // A heading printed while the header is (a block's, with muprog's words) is core's and claims nothing.
        $this->assertStringNotContainsString(myprograms_page::ALL_ANCHOR, $core->heading($title), 'Before the header.');
        $this->page_state(\moodle_page::STATE_PRINTING_HEADER);
        $this->assertStringNotContainsString(myprograms_page::ALL_ANCHOR, $core->heading($title), 'While the header is.');
        $this->page_state(\moodle_page::STATE_IN_BODY);
        $this->assertStringNotContainsString(myprograms_page::ALL_ANCHOR, $core->heading('Something else'));
        $this->assertStringNotContainsString(myprograms_page::ALL_ANCHOR, $core->heading($title, 3));
        $all = $core->heading($title);
        $this->assertStringContainsString(get_string('myprograms_all', 'theme_dimensions'), $all);
        $this->assertStringContainsString('id="' . myprograms_page::ALL_ANCHOR . '"', $all);
        $this->assertStringContainsString('href="#' . myprograms_page::ALL_ANCHOR . '"', $header);
        $this->assertStringNotContainsString(myprograms_page::ALL_ANCHOR, $core->heading($title), 'Taken once.');

        // The control: another user's list, opened by the same viewer, is muprog's whole page.
        $core = $this->start_page($other, true);
        $this->assertNull(myprograms_hero::current(), 'An earlier arming is reset.');
        $this->assertStringNotContainsString(myprograms_page::BODY_CLASS, $PAGE->bodyclasses);
        $this->assertStringNotContainsString('data-region="dim-myprograms"', $core->full_header());
        $heading = $core->heading($title);
        $this->assertStringContainsString('>' . $title . '</h2>', $heading);
        $this->assertStringNotContainsString(myprograms_page::ALL_ANCHOR, $heading);
    }

    /**
     * The segmented control is the theme's own links: "In progress" without the parameter, "Completed" naming it, "All"
     * the report's heading; the chosen one current, each with its count. An unknown value reads as the default.
     *
     * @return void
     */
    public function test_the_filter_line_is_links_with_the_servers_counts(): void {
        global $DB, $PAGE;

        $learner = self::getDataGenerator()->create_user();
        $open = $this->shaped('Open', [['attendance' => 'Aula']]);
        $this->allocate($open, $learner);
        $done = $this->shaped('Done', [['attendance' => 'Aula']]);
        $allocation = $this->allocate($done, $learner);
        $DB->set_field('tool_muprog_allocation', 'timecompleted', time() - DAYSECS, ['id' => $allocation->id]);

        $this->become($learner);
        $_GET[learnerlist::PARAM] = 'nonsense';
        $this->start_page($learner);
        $context = $this->context();
        $this->assertSame(['Open'], array_column($context->cards, 'name'));
        [$inprogress, $completed, $all] = $context->cells;
        $base = new \core\url('/admin/tool/muprog/my/index.php');
        $this->assertTrue($inprogress['current']);
        $this->assertSame(1, $inprogress['count']);
        $this->assertSame($base->out(false), $inprogress['url']);
        $this->assertFalse($completed['current']);
        $this->assertSame(1, $completed['count']);
        $this->assertSame(
            (new \core\url($base, [learnerlist::PARAM => learnerlist::COMPLETED]))->out(false),
            $completed['url']
        );
        $this->assertSame('#' . myprograms_page::ALL_ANCHOR, $all['url']);
        $this->assertSame(2, $all['count']);

        // The control: named, the parameter chooses the completed programs.
        $_GET[learnerlist::PARAM] = learnerlist::COMPLETED;
        $this->start_page($learner);
        $context = $this->context();
        $this->assertSame(['Done'], array_column($context->cards, 'name'));
        $this->assertTrue($context->cells[1]['current']);
        $this->assertFalse($context->cells[0]['current']);

        // An address that already names the parameter still links the default list without it (audit BUG7-B6 (c)).
        $named = new \core\url($base, [learnerlist::PARAM => learnerlist::COMPLETED]);
        $page = new myprograms_page(programs::mine(true, time()), $named);
        [$inprogress, $completed] = $page->export_for_template($PAGE->get_renderer('core'))->cells;
        $this->assertSame($base->out(false), $inprogress['url']);
        $this->assertSame($named->out(false), $completed['url']);
    }

    /**
     * The primary action is the program page: "Continue" while the program is in progress (overdue included), "View
     * program" before it opens and once it is completed; the status label in the program page's words and tones.
     *
     * @return void
     */
    public function test_the_primary_action_follows_the_programs_state(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $now = time();
        $dates = [
            'Open' => ['timestart' => $now - DAYSECS],
            'Overdue' => ['timestart' => $now - 9 * DAYSECS, 'timedue' => $now - DAYSECS],
            'Future' => ['timestart' => $now + 9 * DAYSECS],
            'Done' => ['timestart' => $now - 9 * DAYSECS, 'timecompleted' => $now - DAYSECS],
        ];
        foreach ($dates as $name => $columns) {
            $allocation = $this->allocate($this->shaped($name, [['attendance' => 'Aula']]), $learner);
            foreach ($columns as $column => $value) {
                $DB->set_field('tool_muprog_allocation', $column, $value, ['id' => $allocation->id]);
            }
        }
        $continue = get_string('myprograms_continue', 'theme_dimensions');
        $view = get_string('myprograms_view', 'theme_dimensions');

        $this->become($learner);
        $this->start_page($learner);
        $cards = array_column($this->context()->cards, null, 'name');
        $this->assertSame($continue, $cards['Open']['action']);
        $this->assertTrue($cards['Open']['primary']);
        $this->assertSame(get_string('programpage_status_open', 'theme_dimensions'), $cards['Open']['statuslabel']);
        $this->assertSame('brand', $cards['Open']['statustone']);
        $this->assertSame($continue, $cards['Overdue']['action']);
        $this->assertSame('warning', $cards['Overdue']['statustone']);
        $this->assertSame($view, $cards['Future']['action']);
        $this->assertFalse($cards['Future']['primary']);

        $_GET[learnerlist::PARAM] = learnerlist::COMPLETED;
        $this->start_page($learner);
        $card = $this->context()->cards[0];
        $this->assertSame('Done', $card['name']);
        $this->assertSame($view, $card['action']);
        $this->assertTrue($card['iscompleted']);
        $this->assertSame('success', $card['statustone']);
    }

    /**
     * A card that withholds items says how many, in the program page's words, after its count; the control is the
     * same card with every item drawn, which says nothing more. Audit R8-B4 (2).
     *
     * @return void
     */
    public function test_a_card_says_how_many_items_it_does_not_show(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $course = $this->course('Secret course');
        $program = $this->shaped('Alpha', [['attendance' => 'One'], ['course' => $course]]);
        $this->allocate($program, $learner, ['timestart' => time() - DAYSECS]);

        $this->become($learner);
        $this->start_page($learner);
        $this->assertNull($this->context()->cards[0]['hiddenlabel'], 'The control: every item is drawn.');

        $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
        self::forget();
        $renderer = $this->start_page($learner);
        $card = $this->context()->cards[0];
        $this->assertSame(get_string('programpage_hidden_one', 'theme_dimensions'), $card['hiddenlabel']);
        $html = $renderer->render_from_template('theme_dimensions/myprograms_card', $card);
        $this->assertStringContainsString($card['items'] . ' · ' . $card['hiddenlabel'], $html);
    }

    /**
     * A program's image is the card's cover as muprog serves it, in an img; a program without one has none.
     *
     * @return void
     */
    public function test_a_programs_image_is_its_cover(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $pictured = $this->shaped('Pictured', [['attendance' => 'Aula']]);
        $DB->set_field('tool_muprog_program', 'presentationjson', json_encode(['image' => 'cover.png']), ['id' => $pictured->id]);
        $this->allocate($pictured, $learner);
        $plain = $this->shaped('Plain', [['attendance' => 'Aula']]);
        $this->allocate($plain, $learner);

        $this->become($learner);
        $core = $this->start_page($learner);
        $cards = array_column($this->context()->cards, null, 'name');
        $this->assertStringContainsString('/tool_muprog/image/' . $pictured->id . '/cover.png', $cards['Pictured']['coverurl']);
        $this->assertNull($cards['Plain']['coverurl']);
        $this->assertStringContainsString('<img', $core->full_header());
    }

    /**
     * Puts the test's page in a state of core's output, as the header and the body do.
     *
     * @param int $state One of \moodle_page's STATE_ constants.
     * @return void
     */
    private function page_state(int $state): void {
        global $PAGE;

        // Core's set_state() starts the page's output, which a test page whose theme is set up cannot do again.
        (new \ReflectionProperty(\moodle_page::class, '_state'))->setValue($PAGE, $state);
    }

    /**
     * The armed page's export.
     *
     * @return \stdClass
     */
    private function context(): \stdClass {
        global $PAGE;

        return myprograms_hero::current()->page()->export_for_template($PAGE->get_renderer('core'));
    }
}
