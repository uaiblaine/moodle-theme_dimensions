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
 * Theme Dimensions - The learners of the class report, for the picker beside it
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use theme_dimensions\local\competency\classreport;
use theme_dimensions\local\competency\classreportengine;

/**
 * The learners of the class report by name (theme_dimensions_class_report_learners).
 *
 * Behind the report's own door ({@see classreportengine::locate()}) and under its own rule of who is a row
 * ({@see classreport::learners()}), so it names nobody the report withholds: a posted group goes through the group rule.
 * The stored filters do not narrow it: it leads to a learner, it does not list ratings. Read-only.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class class_report_learners extends external_api {
    /**
     * The parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'The course'),
            'moduleid' => new external_value(PARAM_INT, 'The activity in force, which the links keep', VALUE_DEFAULT, 0),
            'groupid' => new external_value(
                PARAM_INT,
                'The group, 0 for every group the reader may read; never negative',
                VALUE_DEFAULT,
                0
            ),
            'search' => new external_value(PARAM_TEXT, 'Part of the learner\'s name, two characters or more', VALUE_DEFAULT, ''),
            'competencyid' => new external_value(
                PARAM_INT,
                'A competency the links stay on, 0 for the learner\'s breakdown',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Find the learners.
     *
     * @param int $courseid The course.
     * @param int $moduleid An activity, or 0.
     * @param int $groupid A group, 0 for every group the reader may read; negative is refused.
     * @param string $search Part of a name.
     * @param int $competencyid A competency the links stay on, or 0. It is written in the links and nothing else: core's
     *     page asks whether it is the course's.
     * @return array See execute_returns().
     * @throws \invalid_parameter_exception For a search longer than the cap and for a negative group, before anything is read.
     * @throws \core_reportbuilder\exception\report_access_exception When the reader may not read the class report.
     * @throws \moodle_exception For a guest, and with competencies disabled.
     */
    public static function execute(
        int $courseid,
        int $moduleid = 0,
        int $groupid = 0,
        string $search = '',
        int $competencyid = 0
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'moduleid' => $moduleid,
            'groupid' => $groupid,
            'search' => $search,
            'competencyid' => $competencyid,
        ]);
        // The showcase's cap, in bytes, before the search is cleaned and cut to its first hundred characters.
        if (strlen($params['search']) > get_public_category_rows::MAX_QUERY_BYTES) {
            throw new \invalid_parameter_exception(
                'The term is longer than ' . get_public_category_rows::MAX_QUERY_BYTES . ' bytes.'
            );
        }
        if ($params['groupid'] < 0) {
            throw new \invalid_parameter_exception('The group is 0 for every group, or the id of one.');
        }
        $context = classreportengine::locate($params['courseid']);

        return classreport::find_learners(
            $context,
            max(0, $params['moduleid']),
            $params['groupid'],
            $params['search'],
            max(0, $params['competencyid'])
        );
    }

    /**
     * What comes back: an allowlist. Names are plain.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'How many learners the search matches'),
            'learners' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'The learner'),
                'name' => new external_value(PARAM_RAW, 'The full name, plain'),
                'identity' => new external_value(PARAM_RAW, 'The identity fields the reader may see, plain, or empty'),
                'url' => new external_value(PARAM_URL, 'The learner\'s breakdown, or their page of the competency asked for'),
            ]), 'The first of them by name'),
        ]);
    }
}
