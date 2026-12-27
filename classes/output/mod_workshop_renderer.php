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
 * Theme Dimensions - The mod_workshop renderer: the learner's page, and the work and its assessment as regions
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\workshop;
use theme_dimensions\local\workshop_learner;

/**
 * Draws the activity's page for a learner, wraps the work and its assessment on the pages that assess it, and passes every
 * other call through.
 *
 * The class name is derived by the renderer factory for `$PAGE->get_renderer('mod_workshop')`
 * (theme_overridden_renderer_factory: `theme_<name>\output\<component>_renderer`); neither Boost nor Boost Union has one.
 *
 * On a wide screen scss/workshop.scss makes the work a column that scrolls on its own beside the form. A scrolling
 * element is reached from the keyboard only when it takes the focus itself, and CSS cannot give it that: the wrapper
 * carries the tab stop and the name a screen reader announces.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_workshop_renderer extends \mod_workshop_renderer {
    /**
     * The activity's page: the theme's for a learner, core's for everybody else.
     *
     * @param \workshop $workshop The activity.
     * @param \workshop_user_plan $userplan The reader's plan.
     * @param string $currentphasetitle The current phase's title.
     * @param int $page The page of the report.
     * @param string $sortby The report's column.
     * @param string $sorthow ASC or DESC.
     * @return string HTML
     */
    #[\Override]
    public function view_page(
        \workshop $workshop,
        \workshop_user_plan $userplan,
        string $currentphasetitle,
        int $page,
        string $sortby,
        string $sorthow
    ): string {
        if (!workshop::is_learner_page($this->page)) {
            return parent::view_page($workshop, $userplan, $currentphasetitle, $page, $sortby, $sorthow);
        }
        $learner = new workshop_learner($workshop, $userplan->userid);
        return $this->render_from_template(
            'theme_dimensions/workshop_learner',
            (new workshop_learner_page($learner))->export_for_template($this)
        );
    }

    /**
     * A heading, with the submission page's fixed "My submission" put right over somebody else's work.
     *
     * Core's script prints that title whoever wrote the work, so a colleague's or a learner's work opens as the reader's.
     *
     * @param string $text The text.
     * @param int $level The level.
     * @param string|null $classes The classes.
     * @param string|null $id The id.
     * @return string HTML
     */
    public function heading($text, $level = 2, $classes = null, $id = null) {
        if (
            $this->page->pagetype === 'mod-workshop-submission'
            && workshop::enabled()
            && $text === get_string('mysubmission', 'workshop')
            && $this->is_somebody_elses((int) $this->page->url->param('id'))
        ) {
            $text = get_string('submission', 'workshop');
        }
        return $this->output->heading($text, $level, $classes, $id);
    }

    /**
     * Whether a work was written by somebody who is not the reader.
     *
     * @param int $submissionid The work, 0 when the page names none and shows the reader's own.
     * @return bool
     */
    private function is_somebody_elses(int $submissionid): bool {
        global $DB, $USER;
        return $submissionid && $DB->record_exists_select(
            'workshop_submissions',
            'id = :id AND authorid <> :userid',
            ['id' => $submissionid, 'userid' => $USER->id]
        );
    }

    /**
     * A participant's work: core's markup, in the region of the pages that assess it.
     *
     * @param \workshop_submission $submission The work.
     * @return string HTML
     */
    protected function render_workshop_submission(\workshop_submission $submission) {
        return $this->work_region(parent::render_workshop_submission($submission));
    }

    /**
     * An example: core's markup, in the region of the pages that assess it.
     *
     * @param \workshop_example_submission $example The example.
     * @return string HTML
     */
    protected function render_workshop_example_submission(\workshop_example_submission $example) {
        return $this->work_region(parent::render_workshop_example_submission($example));
    }

    /**
     * An assessment, an example's and a reference one included: core's markup, in a region of the pages that assess.
     *
     * The module names the groups of the form at every width; only a form that can be filled in gets the parts of the
     * sheet (templates/workshop_assessment.mustache).
     *
     * @param \workshop_assessment $assessment The assessment.
     * @return string HTML
     */
    protected function render_workshop_assessment(\workshop_assessment $assessment) {
        $html = parent::render_workshop_assessment($assessment);
        if (!workshop::is_desk($this->page)) {
            return $html;
        }
        $id = \html_writer::random_id('dimensions-workshop-assessment');
        $this->page->requires->js_call_amd('theme_dimensions/workshopdesk', 'init', [$id]);
        return $this->render_from_template('theme_dimensions/workshop_assessment', [
            'id' => $id,
            'name' => trim((string) $assessment->title) ?: get_string('assessment', 'workshop'),
            'assessment' => $html,
            'sheet' => $assessment->form !== null && $assessment->form->is_editable(),
        ]);
    }

    /**
     * Put a rendered work in its region where the page lays it beside the assessment.
     *
     * @param string $work Core's markup of the work.
     * @return string The markup, unchanged on any other page or while the layout is off.
     */
    private function work_region(string $work): string {
        if (!workshop::is_desk($this->page)) {
            return $work;
        }
        return $this->render_from_template('theme_dimensions/workshop_work', ['work' => $work]);
    }
}
