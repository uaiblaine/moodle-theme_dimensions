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
 * Theme Dimensions - The report_competency renderer: the class report in place of the first learner's breakdown
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use context_course;
use report_competency\output\report;
use report_competency\output\user_course_navigation;
use theme_dimensions\local\competency\classreport;
use theme_dimensions\local\competency\personpage;
use theme_dimensions\reportbuilder\local\systemreports\class_ratings;

/**
 * Draws report/competency/index.php as the class report when no learner is named, and core's breakdown otherwise.
 *
 * The class name is derived by the renderer factory for `$PAGE->get_renderer('report_competency')`
 * (theme_overridden_renderer_factory: `theme_<name>\output\<component>_renderer`); neither Boost nor Boost Union
 * has one. index.php leaves no seam before it renders: without a `user` parameter it picks the first gradable
 * learner, builds core's renderable for them and prints their name as a heading. So the class mode, decided once per
 * course by {@see draws_class()} (no learner named in the request, and {@see classreport::may_view()}), takes the
 * three things index.php renders through this renderer:
 *
 * - {@see render_report()}: the class report ({@see class_ratings}) instead of core's export, which would insert a
 *   `competency_usercompcourse` row per missing competency of that first learner; drawn as the data report's React
 *   view ({@see class_report_view}), or as core's table with `?view=table`;
 * - {@see context_header()}: nothing instead of the first learner's heading; the page's heading stays the course's;
 * - {@see render_user_course_navigation()}: nothing over the React view, whose bar and picker hold the activity, the
 *   group and the learners; over core's table, the group selector alone, on the table's address.
 *
 * With `?user=` the report is core's, through the theme's copy of `report_competency/report`, under the learner's person
 * header ({@see person_header}) in the place of core's heading. For a viewer who may read the class the header has the
 * learners of core's navigation too, whose group and activity follow it; for one who may not (who reads learners only
 * through per-user grants) core's navigation follows it whole. Where there is no person header ({@see personpage}), every
 * call is core's.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_competency_renderer extends \report_competency\output\renderer {
    /** @var array Course id => whether this request draws the class report there. */
    private array $classmode = [];

    /** @var string The group and the activity of a learner's page, rendered before its header and printed after it. */
    private string $underheader = '';

    /**
     * Whether this request draws the class report of a course.
     *
     * @param int $courseid The course.
     * @return bool
     */
    public function draws_class(int $courseid): bool {
        if (!array_key_exists($courseid, $this->classmode)) {
            $this->classmode[$courseid] = $courseid > 0
                && classreport::requested()
                && classreport::may_view(context_course::instance($courseid));
        }

        return $this->classmode[$courseid];
    }

    /**
     * The report: the class report in class mode, core's breakdown of one learner otherwise.
     *
     * @param report $page Core's renderable.
     * @return string
     */
    public function render_report(report $page) {
        [$courseid, $moduleid] = classreport::renderable_ids($page);
        if (!$this->draws_class($courseid)) {
            return parent::render_report($page);
        }

        return $this->render_class_report($courseid, $moduleid);
    }

    /**
     * The class report of a course, with what the page must say above it: the data report's React view
     * ({@see class_report_view}), or core's table of the report with `?view=table` (part one's page, whole).
     *
     * @param int $courseid The course.
     * @param int $moduleid A course module whose competencies are the columns, or 0.
     * @return string
     */
    protected function render_class_report(int $courseid, int $moduleid): string {
        $context = context_course::instance($courseid);
        $report = class_ratings::for_course($context, $moduleid);
        if (!class_report_view::table_requested()) {
            return parent::render_from_template(
                'theme_dimensions/competency_classreport_view',
                (new class_report_view($context, $moduleid, $report))->export_for_template($this)
            );
        }
        $shown = $report->shown_competencies();
        $total = $report->total_competencies();
        $activity = $moduleid > 0 ? (classreport::offered_modules($courseid, $moduleid)[$moduleid] ?? '') : '';
        $data = [
            'courseid' => $courseid,
            'nogroup' => $report->no_group(),
            'capped' => $total > $shown,
            'capnotice' => get_string('competency_classreport_cap', 'theme_dimensions', ['shown' => $shown, 'total' => $total]),
            'nocompetency' => $total === 0,
            'nocompetencynotice' => $moduleid > 0
                ? get_string('competency_classreport_nocompetencymodule', 'theme_dimensions')
                : get_string('competency_classreport_nocompetency', 'theme_dimensions'),
            'backurl' => class_report_view::page_url($courseid, $moduleid)->out(false),
            'activitynotice' => $activity === '' ? '' : get_string(
                'competency_classreport_activityonly',
                'theme_dimensions',
                $activity
            ),
            'report' => $report->output(),
        ];

        return parent::render_from_template('theme_dimensions/competency_classreport', $data);
    }

    /**
     * Core's navigation of the report: over the class report, what its own controls do not do; on a breakdown, what the
     * person header does not do, or core's whole where there is none.
     *
     * index.php prints the navigation before the learner's heading: with a person header what is left of it is kept for
     * {@see context_header()}, which prints them under it. Core's own navigation offers "All learners" first where the
     * viewer may read the class; choosing it sends core's module `user=0`, which is the class mode. In class mode no
     * learner is named here: the report's rows and its picker lead to each under the report's own group rule, which core's
     * list of its active group does not follow. Over the React view nothing is left, since its bar holds the activity and
     * the group. Over core's table the group is, on the table's own address. Core's page draws no report at all where
     * nobody can be graded (the group chosen may be empty): there the group and the activity stay, as the one way out.
     *
     * @param user_course_navigation $nav Core's renderable.
     * @return string
     */
    public function render_user_course_navigation(user_course_navigation $nav) {
        [$courseid, $userid] = classreport::navigation_ids($nav);
        if ($this->draws_class($courseid)) {
            $table = class_report_view::table_requested();

            return $userid > 0 && !$table ? '' : $this->render_class_navigation($nav, $table);
        }
        $person = personpage::current($this->page);
        if ($person !== null && !$person->class) {
            $this->underheader = $this->navigation_with_controls($nav->export_for_template($this));

            return '';
        }
        if ($person !== null) {
            $data = clone $person->navigation($this);
            $data->users = [];
            $data->hasusers = false;
            $data->dimperson = true;
            $this->underheader = parent::render_from_template('report_competency/user_course_navigation', $data);

            return '';
        }
        $data = $nav->export_for_template($this);
        if (!empty($data->hasusers) && $courseid > 0 && classreport::may_view(context_course::instance($courseid))) {
            array_unshift($data->users, (object) [
                'id' => 0,
                'fullname' => get_string('competency_classreport_alllearners', 'theme_dimensions'),
                'selected' => false,
            ]);
        }

        return $this->navigation_with_controls($data);
    }

    /**
     * Core's navigation, or nothing where it holds no control: core exports none for who reads one learner alone, a mentor
     * or the learner, and would print an empty panel.
     *
     * @param \stdClass $data Core's export.
     * @return string
     */
    private function navigation_with_controls(\stdClass $data): string {
        return $data->groupselector === '' && empty($data->hasusers) && empty($data->hasmodules)
            ? ''
            : parent::render_from_template('report_competency/user_course_navigation', $data);
    }

    /**
     * The group selector of the class report and, where there is no report, the activity's.
     *
     * @param user_course_navigation $nav Core's renderable.
     * @param bool $table Whether the page is core's table of the report: another group is the same table.
     * @return string Empty for a table in a course without groups.
     */
    private function render_class_navigation(user_course_navigation $nav, bool $table): string {
        $data = $nav->export_for_template($this);
        $data->userid = 0;
        $data->users = [];
        $data->hasusers = false;
        // Core's script would leave the table for the view with the activity chosen; the view is where it is chosen.
        $data->hasmodules = !empty($data->hasmodules) && !$table;
        if ($data->groupselector !== '') {
            $url = class_report_view::page_url((int) $data->courseid, (int) $data->moduleid);
            if ($table) {
                $url->param(class_report_view::PARAM_VIEW, class_report_view::VIEW_TABLE);
            }
            $course = get_course((int) $data->courseid);
            $data->groupselector = groups_allgroups_course_menu($course, $url, true, groups_get_course_group($course, true));
        }

        return $this->navigation_with_controls($data);
    }

    /**
     * The heading index.php prints for its learner: nothing in class mode, where that learner is only the first of
     * the list index.php picked; otherwise the core renderer's, with what {@see render_user_course_navigation()} kept.
     *
     * @param mixed $headerinfo The heading's data.
     * @param int $headinglevel The heading's level.
     * @return string
     */
    public function context_header($headerinfo = null, $headinglevel = 1) {
        if ($this->draws_class((int) $this->page->course->id)) {
            return '';
        }

        $under = $this->underheader;
        $this->underheader = '';

        return $this->output->context_header($headerinfo, $headinglevel) . $under;
    }
}
