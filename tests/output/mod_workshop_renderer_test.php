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
 * Theme Dimensions - Tests for the mod_workshop renderer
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
 * The work under assessment is a named region the keyboard reaches, on the pages that assess it alone.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(mod_workshop_renderer::class)]
final class mod_workshop_renderer_test extends \advanced_testcase {
    /** @var \workshop The activity. */
    private \workshop $workshop;

    /** @var int A participant's work. */
    private int $submissionid;

    /** @var int An example. */
    private int $exampleid;

    /**
     * An activity with a participant's work and an example.
     */
    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $instance = $this->getDataGenerator()->create_module('workshop', ['course' => $course, 'useexamples' => 1]);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_workshop');
        $this->submissionid = (int) $generator->create_submission($instance->id, $student->id, ['title' => 'The work']);
        $this->exampleid = (int) $generator->create_submission(
            $instance->id,
            get_admin()->id,
            ['title' => 'The example', 'example' => 1]
        );
        $this->workshop = new \workshop(
            $DB->get_record('workshop', ['id' => $instance->id], '*', MUST_EXIST),
            get_coursemodule_from_instance('workshop', $instance->id, $course->id, false, MUST_EXIST),
            $course
        );
        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
    }

    /**
     * Render a work the way a page script of the activity does.
     *
     * @param string $script The script's name.
     * @param string $theme The theme of the page.
     * @param bool $example Render the example instead of the participant's work.
     * @return string The markup.
     */
    private function render_on(string $script, string $theme = 'dimensions', bool $example = false): string {
        global $PAGE;

        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/workshop/' . $script . '.php');
        $PAGE->set_cm($this->workshop->cm, $this->workshop->course);
        $PAGE->force_theme($theme);
        $this->assertSame('mod-workshop-' . $script, $PAGE->pagetype);

        $work = $example
            ? $this->workshop->prepare_example_submission($this->workshop->get_example_by_id($this->exampleid))
            : $this->workshop->prepare_submission($this->workshop->get_submission_by_id($this->submissionid), true);
        return $PAGE->get_renderer('mod_workshop', null, RENDERER_TARGET_GENERAL)->render($work);
    }

    /**
     * The regions of a render, each with the title of the work it holds.
     *
     * @param string $html The markup.
     * @return array One [tabindex, name, title] per region.
     */
    private static function regions(string $html): array {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xpath = new \DOMXPath($document);
        $regions = [];
        foreach ($xpath->query('//*[@role="region"]') as $region) {
            $title = $xpath->query(
                './/*[contains(@class, "submission-full")]//*[contains(concat(" ", @class, " "), " title ")]',
                $region
            );
            $regions[] = [
                $region->getAttribute('tabindex'),
                $region->getAttribute('aria-label'),
                trim((string) $title->item(0)?->textContent),
            ];
        }
        return $regions;
    }

    /**
     * On the page that assesses it, a work is one region with a name and a tab stop.
     */
    public function test_a_work_under_assessment_is_a_region(): void {
        $this->assertInstanceOf(mod_workshop_renderer::class, $this->renderer_of_the_theme());
        $this->assertSame(
            [['0', 'Work being assessed', 'The work']],
            self::regions($this->render_on('assessment'))
        );
    }

    /**
     * An example is assessed on a page of its own, and is the same region there.
     */
    public function test_an_example_under_assessment_is_a_region(): void {
        $this->assertSame(
            [['0', 'Work being assessed', 'The example']],
            self::regions($this->render_on('exassessment', 'dimensions', true))
        );
    }

    /**
     * Elsewhere, and everywhere while the layout is off, the markup is core's to the byte.
     */
    public function test_any_other_page_keeps_cores_markup(): void {
        $this->assertSame($this->render_on('submission', 'boost'), $this->render_on('submission'), 'the work\'s own page');

        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertSame($this->render_on('assessment', 'boost'), $this->render_on('assessment'), 'the layout off');
        $this->assertSame(
            $this->render_on('exassessment', 'boost', true),
            $this->render_on('exassessment', 'dimensions', true),
            'the layout off, an example'
        );
    }

    /**
     * The renderer the factory answers for the activity under this theme.
     *
     * @return \renderer_base
     */
    private function renderer_of_the_theme(): \renderer_base {
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->force_theme('dimensions');
        return $page->get_renderer('mod_workshop', null, RENDERER_TARGET_GENERAL);
    }
}
