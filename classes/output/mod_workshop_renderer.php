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
 * Theme Dimensions - The mod_workshop renderer: the work under assessment as a region of its own
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\workshop;

/**
 * Wraps the work on the pages that assess it, and passes every other call through.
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
