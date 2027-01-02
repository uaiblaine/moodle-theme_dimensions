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

use theme_dimensions\local\category\criteria;
use theme_dimensions\local\workshop;
use theme_dimensions\local\workshop_learner;
use theme_dimensions\local\workshop_signs;
use theme_dimensions\local\workshop_staff;

/**
 * Draws the activity's page for a learner and for a teacher, wraps the work and its assessment on the pages that assess it,
 * and passes every other call through.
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
     * The activity's page: the theme's for a learner and for a teacher, core's for everybody else.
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
        if (workshop::is_staff_page($this->page)) {
            return $this->staff_page($workshop, $page, $sortby, $sorthow);
        }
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
     * The activity's page for a teacher.
     *
     * @param \workshop $workshop The activity.
     * @param int $page The page of the report.
     * @param string $sortby The report's column.
     * @param string $sorthow ASC or DESC.
     * @return string HTML
     */
    private function staff_page(\workshop $workshop, int $page, string $sortby, string $sorthow): string {
        $staff = new workshop_staff($workshop);
        $phase = (int) $workshop->phase;
        $grades = has_capability('mod/workshop:overridegrades', $workshop->context);
        $readsall = has_capability('mod/workshop:viewallassessments', $workshop->context);
        $reads = $readsall && !$staff->outside;
        $show = criteria::param('wsshow', '', PARAM_ALPHA);
        $search = criteria::param('wssearch', '', PARAM_NOTAGS);
        $listpage = criteria::param('wspage', 0, PARAM_INT);
        $list = $reads && $phase >= \workshop::PHASE_EVALUATION ? new workshop_grades(new workshop_signs($staff), [
            'show' => $show,
            'search' => $search,
            'page' => $listpage,
            'work' => criteria::param('wswork', 0, PARAM_INT),
            'seed' => criteria::param('wsseed', 0, PARAM_INT),
            'person' => criteria::param('wsby', 0, PARAM_INT),
            'state' => criteria::param('wsstate', '', PARAM_ALPHA),
            'order' => criteria::param('wsorder', '', PARAM_ALPHA),
            'full' => criteria::param('wsfull', false, PARAM_BOOL),
        ]) : null;
        $work = $list?->export_work($this);
        if ($work) {
            return $this->render_from_template('theme_dimensions/workshop_review', $work);
        }
        $core = [
            'report' => $reads && $phase >= \workshop::PHASE_ASSESSMENT
                ? $this->staff_report($workshop, $staff->groupid, $page, $sortby, $sorthow)
                : '',
            // Who turned a page, a column or an initial of the report is reading it.
            'reportopen' => $page > 0 || $sortby !== 'lastname' || $sorthow !== 'ASC'
                || $workshop->get_initial_first() !== null || $workshop->get_initial_last() !== null,
            // The calculation is of the whole activity and names nobody, so a tutor in no group keeps it, as in core.
            'calculation' => $readsall && $grades && $phase === \workshop::PHASE_EVALUATION
                ? $this->staff_calculation($workshop, $page, $sortby, $sorthow)
                : '',
            'toolbox' => $grades && $phase === \workshop::PHASE_EVALUATION ? $this->staff_toolbox($workshop) : '',
        ];
        return $this->render_from_template('theme_dimensions/workshop_staff', (new workshop_staff_page(
            $staff,
            $core,
            $show,
            $search,
            $listpage,
            $list
        ))->export_for_template($this));
    }

    /**
     * Core's report of grades, with its initials, its pages and its size.
     *
     * @param \workshop $workshop The activity, with the initials chosen.
     * @param int $groupid The group in view, 0 for everybody.
     * @param int $page The page of the report.
     * @param string $sortby The report's column.
     * @param string $sorthow ASC or DESC.
     * @return string HTML, empty when core has nobody to list.
     */
    private function staff_report(\workshop $workshop, int $groupid, int $page, string $sortby, string $sorthow): string {
        global $USER;
        $perpage = get_user_preferences('workshop_perpage', 10);
        $data = $workshop->prepare_grading_report_data($USER->id, $groupid, $page, $perpage, $sortby, $sorthow);
        if (!$data) {
            return '';
        }
        $graded = $workshop->phase >= \workshop::PHASE_EVALUATION;
        $options = (object) [
            'showauthornames' => has_capability('mod/workshop:viewauthornames', $workshop->context),
            'showreviewernames' => has_capability('mod/workshop:viewreviewernames', $workshop->context),
            'sortby' => $sortby,
            'sorthow' => $sorthow,
            'showsubmissiongrade' => $graded,
            'showgradinggrade' => $graded,
            'workshopphase' => $workshop->phase,
        ];
        $url = new \core\url($this->page->url, ['sortby' => $sortby, 'sorthow' => $sorthow]);
        $pages = $this->render(new \core\output\paging_bar($data->totalcount, $page, $perpage, $url, 'page'));
        return $this->initials_bars($workshop, $url)
            . $pages
            . $this->render(new \workshop_grading_report($data, $options))
            . $pages
            . $this->perpage_selector($perpage);
    }

    /**
     * The choice of the method and the form that calculates the grades, together: core prints the form over the page's title.
     *
     * @param \workshop $workshop The activity.
     * @param int $page The page of the report.
     * @param string $sortby The report's column.
     * @param string $sorthow ASC or DESC.
     * @return string HTML
     */
    private function staff_calculation(\workshop $workshop, int $page, string $sortby, string $sorthow): string {
        $selector = new \core\output\single_select(
            $this->page->url,
            'eval',
            \workshop::available_evaluators_list(),
            $workshop->evaluation,
            false,
            'evaluationmethodchooser'
        );
        $selector->set_label(get_string('evaluationmethod', 'mod_workshop'));
        $selector->set_help_icon('evaluationmethod', 'mod_workshop');
        $selector->method = 'post';
        $form = $workshop->grading_evaluation_instance()->get_settings_form(
            new \core\url($workshop->aggregate_url(), ['sortby' => $sortby, 'sorthow' => $sorthow, 'page' => $page])
        );
        return $this->render($selector) . $form->render();
    }

    /**
     * Core's two tools that throw grades or assessments away, each behind its own question.
     *
     * @param \workshop $workshop The activity.
     * @return string HTML
     */
    private function staff_toolbox(\workshop $workshop): string {
        $tools = [];
        foreach (
            [
                'clearaggregatedgrades' => [
                    get_string('clearaggregatedgrades', 'workshop'), get_string('clearaggregatedgradesconfirm', 'workshop'),
                ],
                'clearassessments' => [
                    get_string('clearassessments', 'workshop'), get_string('clearassessmentsconfirm', 'workshop'),
                ],
            ] as $tool => [$label, $question]
        ) {
            $button = new \core\output\single_button(new \core\url($workshop->toolbox_url($tool)), $label, 'post');
            $button->add_confirm_action($question);
            $risk = $tool === 'clearassessments'
                ? $this->output->pix_icon('i/risk_dataloss', get_string('riskdatalossshort', 'admin'))
                : '';
            $tools[] = $this->container($this->render($button) . $this->help_icon($tool, 'workshop') . $risk, 'toolboxaction');
        }
        return implode('', $tools);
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
