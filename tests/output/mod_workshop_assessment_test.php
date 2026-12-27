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
 * Theme Dimensions - Tests for the region of an assessment and the parts of its sheet
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\workshop;
use theme_dimensions\local\yesno;

/**
 * An assessment is a named region with its module on the pages that assess, and only a form that can be filled in brings
 * the parts of the sheet.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(mod_workshop_renderer::class)]
final class mod_workshop_assessment_test extends \advanced_testcase {
    /** @var string The call of the module in the page's scripts. */
    private const MODULE = 'theme_dimensions/workshopdesk';

    /** @var string A part of the sheet only a form that can be filled in brings. */
    private const BAR = 'data-region="workshop-sheet-bar"';

    /** @var \workshop The activity. */
    private \workshop $workshop;

    /** @var \stdClass A colleague's assessment, not started. */
    private \stdClass $assessment;

    /** @var \moodle_page The page of the last render. */
    private \moodle_page $page;

    /**
     * An activity with a criterion and a work allocated to a colleague.
     */
    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $author = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $reviewer = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $instance = $this->getDataGenerator()->create_module('workshop', ['course' => $course, 'strategy' => 'comments']);
        $DB->insert_record('workshopform_comments', (object) [
            'workshopid' => $instance->id,
            'sort' => 1,
            'description' => 'Clear aims',
            'descriptionformat' => FORMAT_HTML,
        ]);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_workshop');
        $submissionid = $generator->create_submission($instance->id, $author->id, ['title' => 'The work']);
        $assessmentid = $generator->create_assessment($submissionid, $reviewer->id);
        $this->workshop = new \workshop(
            $DB->get_record('workshop', ['id' => $instance->id], '*', MUST_EXIST),
            get_coursemodule_from_instance('workshop', $instance->id, $course->id, false, MUST_EXIST),
            $course
        );
        $this->assessment = $this->workshop->get_assessment_by_id($assessmentid);
        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
    }

    /**
     * Render the assessment the way a page script of the activity does.
     *
     * @param string $script The script's name.
     * @param bool|null $editable Whether the form can be filled in, null for an assessment shown without its form.
     * @param string $theme The theme of the page.
     * @return string The markup, with the ids core makes at random levelled.
     */
    private function render_on(string $script, ?bool $editable = true, string $theme = 'dimensions'): string {
        global $PAGE;

        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/workshop/' . $script . '.php');
        $PAGE->set_cm($this->workshop->cm, $this->workshop->course);
        $PAGE->force_theme($theme);
        $this->page = $PAGE;

        $form = null;
        if ($editable !== null) {
            $form = $this->workshop->grading_strategy_instance()
                ->get_assessment_form($PAGE->url, 'assessment', $this->assessment, $editable);
            $this->assertSame($editable, $form->is_editable());
        }
        $assessment = $this->workshop->prepare_assessment($this->assessment, $form, ['showform' => $editable !== null]);
        $assessment->title = 'Your assessment';
        $html = $PAGE->get_renderer('mod_workshop', null, RENDERER_TARGET_GENERAL)->render($assessment);
        $random = ['~(?<![\w-])workshop-assessment[0-9a-f.]+~', '~mform\d+_\w+~'];
        return (string) preg_replace($random, ['collapsible', 'mform'], $html);
    }

    /**
     * The scripts the last page asked for.
     *
     * @return string
     */
    private function scripts(): string {
        $property = new \ReflectionProperty(\page_requirements_manager::class, 'amdjscode');
        return implode("\n", $property->getValue($this->page->requires));
    }

    /**
     * On the two pages that assess, an assessment is a region named by its title, and the module starts on that region.
     */
    public function test_an_assessment_is_a_region_with_its_module(): void {
        foreach (['assessment', 'exassessment'] as $script) {
            $html = $this->render_on($script);
            $region = '~<div class="dimensions-workshop-assessment" id="([\w-]+)" role="region" aria-label="Your assessment">~';
            $this->assertSame(1, preg_match($region, $html, $found), $script);
            $this->assertStringContainsString(self::MODULE, $this->scripts(), $script);
            $this->assertStringContainsString('"' . $found[1] . '"', $this->scripts(), $script);
        }
    }

    /**
     * A form that can be filled in brings the bar and the sheet's parts, hidden until the module shows them.
     */
    public function test_only_a_form_to_fill_in_brings_the_sheet(): void {
        $html = $this->render_on('assessment');
        foreach (['head', 'foot', 'bar'] as $part) {
            $this->assertMatchesRegularExpression('~data-region="workshop-sheet-' . $part . '" hidden>~', $html, $part);
        }

        $read = $this->render_on('assessment', false);
        $this->assertStringContainsString('dimensions-workshop-assessment', $read, 'read only: still a region');
        $this->assertStringContainsString(self::MODULE, $this->scripts(), 'read only: its groups are still named');
        $this->assertStringNotContainsString(self::BAR, $read, 'read only: no sheet');

        $this->assertStringNotContainsString(self::BAR, $this->render_on('assessment', null), 'no form: no sheet');
    }

    /**
     * On another page, and everywhere while the layout is off, the markup is core's and nothing is loaded.
     */
    public function test_any_other_page_keeps_cores_assessment(): void {
        $this->assertSame($this->render_on('submission', false, 'boost'), $this->render_on('submission', false), 'another page');
        $this->assertStringNotContainsString(self::MODULE, $this->scripts(), 'another page');

        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertSame($this->render_on('assessment', true, 'boost'), $this->render_on('assessment'), 'the layout off');
        $this->assertStringNotContainsString(self::MODULE, $this->scripts(), 'the layout off');
    }
}
