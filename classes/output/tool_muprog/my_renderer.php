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
 * Theme Dimensions - tool_muprog's learner renderer, drawn by the theme on the learner's own program page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output\tool_muprog;

use stdClass;
use theme_dimensions\output\program_hero;
use theme_dimensions\output\program_page;

/**
 * The override of tool_muprog's `my` renderer.
 *
 * The class name is derived by core's renderer factory for `$PAGE->get_renderer('tool_muprog', 'my')`; a test
 * asks the factory for it. my/program.php prints three blocks after the header: the program, the allocation and the
 * progress. When the header armed a hero for THIS program ({@see program_hero}, decided by
 * {@see \theme_dimensions\local\programs\learnerpage}), the first answers the theme's whole body and the other two
 * answer only what muprog shows and the theme's page does not ({@see program_page::left_to_muprog()}): muprog's tags
 * and details list below the page where the program has tags, a custom field the hero leaves out or allocation custom
 * fields, and muprog's content table where a credits step's credits are to be read; otherwise nothing. For a page
 * without a hero, and for every other method (the dashboard block's content and footer), muprog draws.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class my_renderer extends \tool_muprog\output\my\renderer {
    /**
     * The hero armed for this program, or null.
     *
     * @param stdClass $program The program muprog is drawing.
     * @return program_hero|null
     */
    private function armed(stdClass $program): ?program_hero {
        $hero = program_hero::current();
        if ($hero === null || $hero->page()->programid() !== (int) $program->id) {
            return null;
        }
        return $hero;
    }

    /**
     * The program block ({@see \tool_muprog\output\my\renderer::render_program()}): the theme's whole body when a hero
     * is armed for this program.
     *
     * @param stdClass $program The program.
     * @return string HTML.
     */
    public function render_program(stdClass $program): string {
        $hero = $this->armed($program);
        if ($hero === null) {
            return parent::render_program($program);
        }
        $page = $hero->page();
        return $this->render_from_template('theme_dimensions/program_page', $page->export_for_template($this));
    }

    /**
     * The allocation block ({@see \tool_muprog\output\my\renderer::render_user_allocation()}): when a hero is armed for
     * this program, whose side card says the rest, only the program's tags (as muprog's program block lists them) and
     * muprog's details list where a custom field is not on the page; nothing where neither is.
     *
     * @param stdClass $program The program.
     * @param stdClass $source The allocation source.
     * @param stdClass $allocation The allocation.
     * @return string HTML.
     */
    public function render_user_allocation(stdClass $program, stdClass $source, stdClass $allocation): string {
        $hero = $this->armed($program);
        if ($hero === null) {
            return parent::render_user_allocation($program, $source, $allocation);
        }
        $left = $hero->page()->left_to_muprog();
        $html = $left['tags'] ? $this->output->tag_list($hero->page()->tags(), '', 'program-tags') : '';
        if ($left['details']) {
            $html .= parent::render_user_allocation($program, $source, $allocation);
        }
        return $html;
    }

    /**
     * The progress block ({@see \tool_muprog\output\my\renderer::render_user_progress()}): when a hero is armed for
     * this program, whose content section says it, only muprog's table where it holds a credits step's credits and
     * names no item the page withholds; nothing otherwise.
     *
     * @param stdClass $program The program.
     * @param stdClass $allocation The allocation.
     * @return string HTML.
     */
    public function render_user_progress(stdClass $program, stdClass $allocation): string {
        $hero = $this->armed($program);
        if ($hero === null) {
            return parent::render_user_progress($program, $allocation);
        }
        return $hero->page()->left_to_muprog()['progress'] ? parent::render_user_progress($program, $allocation) : '';
    }
}
