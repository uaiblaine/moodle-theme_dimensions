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
 * Theme Dimensions - The results of a settings import
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use theme_dimensions\local\settingstransfer\result;

/**
 * What an import applied, what it did not and why, every key and reason printed as text.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settingstransfer_results implements renderable, templatable {
    /** @var result The outcome. */
    private result $result;

    /**
     * Build the results.
     *
     * @param result $result The outcome of applier::apply().
     */
    public function __construct(result $result) {
        $this->result = $result;
    }

    /**
     * The template's context.
     *
     * @param renderer_base $output The renderer.
     * @return array The context.
     */
    public function export_for_template(renderer_base $output): array {
        $rows = [];
        foreach ($this->result->rows as $row) {
            $applied = $row['outcome'] === result::APPLIED;
            if ($applied) {
                $label = get_string('settingstransfer_outcome_applied', 'theme_dimensions');
            } else {
                $label = get_string('settingstransfer_outcome_notapplied', 'theme_dimensions');
            }
            $rows[] = [
                'key' => $row['key'],
                'title' => $row['title'],
                'hastitle' => $row['title'] !== '',
                'group' => $row['group'],
                'applied' => $applied,
                'label' => $label,
                'tone' => $applied ? 'success' : 'danger',
                'reason' => $row['reason'],
                'hasreason' => $row['reason'] !== '',
            ];
        }
        $notapplied = count($rows) - $this->result->applied;
        return [
            'summary' => get_string('settingstransfer_results_summary', 'theme_dimensions', [
                'applied' => $this->result->applied,
                'notapplied' => $notapplied,
            ]),
            'rows' => $rows,
            'hasrows' => $rows !== [],
            'hassnapshot' => $this->result->snapshot !== null,
            'backurl' => (new \core\url('/theme/dimensions/settingstransfer.php'))->out(false),
        ];
    }
}
