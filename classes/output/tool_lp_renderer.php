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
 * Theme Dimensions - The tool_lp renderer: the learning plans page's cards, the course competencies page's extras, a
 * learner's competency in a plan and in a course, and the evidence page's dated list
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core_competency\plan;
use core_competency\user_evidence;
use theme_dimensions\local\competency\coursecompetencies;
use theme_dimensions\local\competency\evidencelist;
use theme_dimensions\local\competency\personpage;
use theme_dimensions\local\competency\plancards;
use theme_dimensions\local\plaintext;
use tool_lp\output\competency_plan_navigation;
use tool_lp\output\course_competencies_page;
use tool_lp\output\plan_page;
use tool_lp\output\plans_page;
use tool_lp\output\template_competencies_page;
use tool_lp\output\user_competency_course_navigation;
use tool_lp\output\user_competency_summary;
use tool_lp\output\user_competency_summary_in_course;
use tool_lp\output\user_competency_summary_in_plan;
use tool_lp\output\user_evidence_list_page;

/**
 * Adds the theme's plan cards to the first paint of the learning plans page, the extras to the first paint of the course
 * competencies page and the dates to the first paint of the evidence page, draws a learner's competency in a plan and in a
 * course, and passes every other call through.
 *
 * The class name is derived by the renderer factory for `$PAGE->get_renderer('tool_lp')`
 * (theme_overridden_renderer_factory: `theme_<name>\output\<component>_renderer`); neither Boost nor Boost Union has one.
 * render_plans_page() renders core's own export, decorated by {@see plancards::decorate()}, through the theme's copy of
 * tool_lp/plans_page. The template renders from core's context alone as well, which is what core's tool_lp/planactions
 * gives it after each row action; amd/src/plancards.js then puts the cards back. render_course_competencies_page() does the
 * same for the course competencies page with {@see coursecompetencies::decorate()}, the copy of
 * tool_lp/course_competencies_page and amd/src/coursecompetencies.js. render_user_competency_summary_in_plan() and
 * render_user_competency_summary_in_course() draw a template of the theme's own ({@see learner_competency}), which is asked
 * of the server again after each action.
 * render_user_evidence_list_page() dates core's evidence with {@see evidencelist::decorate()} through
 * tool_lp/user_evidence_list_page, which also renders from core's context alone (core's tool_lp/user_evidence_actions gives
 * it after each action); amd/src/competencyevidence.js then adds the platform's records.
 * render_template_competencies_page() adds the statistics' sentences alone.
 *
 * Where the page has the person header ({@see personpage}), what it says is not said again: heading() and
 * render_plan_page() leave the plan's name out, and render_user_competency_course_navigation() the learners; the title of
 * the competency a page is about is its second heading (render_user_competency_summary()). Core's
 * re-renders on the client know nothing of the header; amd/src/personheader.js brings them in line.
 *
 * Every sentence the copies print from a value (a plan's or a piece of evidence's name in its menu's label, the
 * statistics' counts) is built here from the plain value and printed escaped once ({@see label_plans()},
 * {@see label_evidence()}, {@see label_template_statistics()}, {@see label_course_statistics()}): core's string helper
 * would print the lang string unescaped beside a value it escaped. Core's re-render on the client carries none of
 * them; the copies mark each sentence with what it is built from, and amd/src/labels.js builds the empty ones there.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tool_lp_renderer extends \tool_lp\output\renderer {
    /**
     * A heading of the page; the plan's name over a competency of it is left out where the person header says it.
     *
     * user_competency_in_plan.php prints the page's title, which is the plan's name, right under the header.
     *
     * @param string $text The heading's text.
     * @param int $level The heading's level, 1 to 6.
     * @param string|null $classes The heading's classes.
     * @param string|null $id The heading's id.
     * @return string HTML.
     */
    public function heading($text, $level = 2, $classes = null, $id = null) {
        if ((int) $level === 2 && personpage::current($this->page)?->says_heading((string) $text)) {
            return '';
        }

        return $this->output->heading($text, $level, $classes, $id);
    }

    /**
     * One learning plan: core's data, with its name left to the person header where there is one and the progress'
     * sentence built from its numbers.
     *
     * @param plan_page $page The page.
     * @return string The page's HTML.
     */
    public function render_plan_page(plan_page $page) {
        $data = $page->export_for_template($this);
        $data->dimperson = personpage::current($this->page) !== null;
        $data->dimproficientlabel = get_string('xcompetenciesproficientoutofy', 'tool_lp', (object) [
            'x' => (int) $data->proficientcompetencycount,
            'y' => (int) $data->competencycount,
        ]);

        return parent::render_from_template('tool_lp/plan_page', $data);
    }

    /**
     * One competency of a learner: core's data, its title the page's second heading under the person header.
     *
     * @param user_competency_summary $page The page.
     * @return string The page's HTML.
     */
    public function render_user_competency_summary(user_competency_summary $page) {
        $data = $page->export_for_template($this);
        $data->dimperson = personpage::current($this->page) !== null;

        return parent::render_from_template('tool_lp/user_competency_summary', $data);
    }

    /**
     * One competency of a learning plan: {@see learner_competency}, whose list of the plan's competencies stands for core's
     * selector ({@see render_competency_plan_navigation()}).
     *
     * @param user_competency_summary_in_plan $page The page.
     * @return string The page's HTML.
     */
    public function render_user_competency_summary_in_plan(user_competency_summary_in_plan $page) {
        // Core keeps the ids to the renderable and offers no reader of them.
        [$planid, $competencyid] = (fn(): array => [(int) $this->planid, (int) $this->competencyid])->call($page);

        return $this->render(learner_competency::in_plan($planid, $competencyid));
    }

    /**
     * Nothing: the list of the plan's competencies is beside the competency, where an action redraws both.
     *
     * @param competency_plan_navigation $nav Core's renderable.
     * @return string ''.
     */
    public function render_competency_plan_navigation(competency_plan_navigation $nav) {
        return '';
    }

    /**
     * Core's navigation of a learner's competency in a course, without what the page has elsewhere: the learners, where the
     * person header has them, and the competencies, which the title leads to ({@see learner_competency}).
     *
     * With no learner to show, core's page has no title, and its navigation is whole.
     *
     * @param user_competency_course_navigation $nav Core's renderable.
     * @return string HTML.
     */
    public function render_user_competency_course_navigation(user_competency_course_navigation $nav) {
        $person = personpage::current($this->page);
        $header = $person !== null && $person->class;
        $data = clone ($header ? $person->navigation($this) : $nav->export_for_template($this));
        if ((int) $data->userid > 0) {
            $data->competencies = [];
            $data->hascompetencies = false;
        }
        if ($header) {
            $data->users = [];
            $data->hasusers = false;
            $data->dimperson = true;
        }
        if (!$data->hasusers && !$data->hascompetencies && (string) $data->groupselector === '') {
            return '';
        }

        return parent::render_from_template('tool_lp/user_competency_course_navigation', $data);
    }

    /**
     * One competency of a learner: its page's content.
     *
     * @param learner_competency $competency The competency.
     * @return string HTML.
     */
    public function render_learner_competency(learner_competency $competency) {
        return parent::render_from_template('theme_dimensions/competency_learner', $competency->export_for_template($this));
    }

    /**
     * The learning plans page: core's data, the theme's cards on top.
     *
     * @param plans_page $page The page.
     * @return string The page's HTML.
     */
    public function render_plans_page(plans_page $page) {
        $data = $page->export_for_template($this);
        plancards::decorate($data, plancards::for_user((int) $data->userid, $this));
        self::label_plans($data);

        return parent::render_from_template('tool_lp/plans_page', $data);
    }

    /**
     * The course competencies page: core's data, the theme's extras on top.
     *
     * Core's export first (it runs core's access rule and, for a learner, inserts core's own rows), then the extras for
     * the competencies it exported, written by {@see coursecompetencies::decorate()}. The site course gets none.
     *
     * @param course_competencies_page $page The page.
     * @return string The page's HTML.
     */
    public function render_course_competencies_page(course_competencies_page $page) {
        $data = $page->export_for_template($this);
        $courseid = (int) $data->courseid;
        if ($courseid !== (int) SITEID) {
            $ids = [];
            foreach ($data->competencies as $row) {
                $ids[] = (int) $row['competency']->id;
            }
            coursecompetencies::decorate($data, coursecompetencies::for_viewer(get_course($courseid), $ids));
        }
        self::label_course_statistics($data->statistics);

        return parent::render_from_template('tool_lp/course_competencies_page', $data);
    }

    /**
     * A learning plan template's competencies: core's data, with the statistics' sentences built from its numbers.
     *
     * @param template_competencies_page $page The page.
     * @return string The page's HTML.
     */
    public function render_template_competencies_page(template_competencies_page $page) {
        $data = $page->export_for_template($this);
        self::label_template_statistics($data->statistics);

        return parent::render_from_template('tool_lp/template_competencies_page', $data);
    }

    /**
     * A learner's competency in a course: {@see learner_competency}.
     *
     * Core's template of it, tool_lp/user_competency_summary_in_course, is drawn by core's scripts alone, in the grading
     * dialogue of the breakdown report.
     *
     * @param user_competency_summary_in_course $page The page.
     * @return string The page's HTML.
     */
    public function render_user_competency_summary_in_course(user_competency_summary_in_course $page) {
        [$courseid, $userid, $competencyid] = (fn(): array =>
            [(int) $this->courseid, (int) $this->userid, (int) $this->competencyid])->call($page);
        $person = personpage::current($this->page);

        return $this->render(learner_competency::in_course(
            $courseid,
            $userid,
            $competencyid,
            $person !== null && $person->class ? $person->group($this) : null
        ));
    }

    /**
     * The evidence page: core's prior-learning evidence, newest first and headed by month, with what the theme's
     * module needs to add the platform's records; those are fetched by the module, so the first paint reads nothing
     * more than core's page does.
     *
     * @param user_evidence_list_page $page The page.
     * @return string The page's HTML.
     */
    public function render_user_evidence_list_page(user_evidence_list_page $page) {
        $data = evidencelist::decorate($page->export_for_template($this));
        self::label_evidence($data);

        return parent::render_from_template('tool_lp/user_evidence_list_page', $data);
    }

    /**
     * Each plan's menu label ("Actions for <plan>"), built from the plan's stored name.
     *
     * Core exports the name formatted for HTML (the plan exporter's PARAM_TEXT); the label is built from the stored
     * name in its plain spelling ({@see plaintext::format()}), in the plan's own context as core formats it, so the
     * copy's double stash escapes it once. One statement for the page's plans.
     *
     * @param \stdClass $data core's plans page export, decorated: each plan's `dimactionslabel` is written.
     * @return void
     */
    private static function label_plans(\stdClass $data): void {
        global $DB;
        $ids = array_map(static fn(\stdClass $plan): int => (int) $plan->id, $data->plans);
        if ($ids === []) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $names = [];
        foreach (plan::get_records_select("id {$insql}", $params) as $plan) {
            $names[(int) $plan->get('id')] = plaintext::format($plan->get('name'), $plan->get_context());
        }
        foreach ($data->plans as $plan) {
            $plan->dimactionslabel = get_string('competency_planactions', 'theme_dimensions', $names[(int) $plan->id] ?? '');
        }
    }

    /**
     * Each piece of evidence's menu label ("Actions for <evidence>"), built from its stored name.
     *
     * As {@see label_plans()}: the stored name in its plain spelling, in the user's context, the
     * one core's evidence exporter formats it in. One statement for the page's evidence.
     *
     * @param \stdClass $data core's evidence page export, decorated: each piece's `dimactionslabel` is written.
     * @return void
     */
    private static function label_evidence(\stdClass $data): void {
        global $DB;
        $ids = array_map(static fn(\stdClass $item): int => (int) $item->id, $data->evidence);
        if ($ids === []) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $names = [];
        foreach (user_evidence::get_records_select("id {$insql}", $params) as $evidence) {
            $names[(int) $evidence->get('id')] = plaintext::format($evidence->get('name'), $evidence->get_context());
        }
        foreach ($data->evidence as $item) {
            $item->dimactionslabel = get_string('competency_evidenceactions', 'theme_dimensions', $names[(int) $item->id] ?? '');
        }
    }

    /**
     * A template's statistics sentences, from the exporter's numbers: the copy of tool_lp/template_statistics prints
     * them as tool_lp/progress_bar's progresstext block.
     *
     * @param \stdClass $statistics core's template_statistics_exporter export: `dimlinkedlabel`, `dimcompletedlabel`
     *   and `dimproficiencylabel` are written.
     * @return void
     */
    private static function label_template_statistics(\stdClass $statistics): void {
        $statistics->dimlinkedlabel = get_string('xcompetencieslinkedoutofy', 'tool_lp', (object) [
            'x' => (int) $statistics->linkedcompetencycount,
            'y' => (int) $statistics->competencycount,
        ]);
        $statistics->dimcompletedlabel = get_string('xplanscompletedoutofy', 'tool_lp', (object) [
            'x' => (int) $statistics->completedplancount,
            'y' => (int) $statistics->plancount,
        ]);
        $statistics->dimproficiencylabel = get_string(
            'averageproficiencyrate',
            'tool_lp',
            (string) $statistics->proficientusercompetencyplanpercentageformatted
        );
    }

    /**
     * A course's statistics sentence, from the exporter's numbers: the copy of tool_lp/course_competency_statistics
     * prints it as tool_lp/progress_bar's progresstext block.
     *
     * @param \stdClass $statistics core's course_competency_statistics_exporter export: `dimproficientlabel` is written.
     * @return void
     */
    private static function label_course_statistics(\stdClass $statistics): void {
        $statistics->dimproficientlabel = get_string('xcompetenciesproficientoutofyincourse', 'tool_lp', (object) [
            'x' => (int) $statistics->proficientcompetencycount,
            'y' => (int) $statistics->competencycount,
        ]);
    }
}
