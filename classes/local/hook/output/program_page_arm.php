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
 * Theme Dimensions - Arms the learner's program page and "My programs" before their header
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\hook\output;

use theme_dimensions\local\programs\learnerlist;
use theme_dimensions\local\programs\learnerpage;
use theme_dimensions\output\myprograms_hero;
use theme_dimensions\output\myprograms_page;
use theme_dimensions\output\program_hero;
use theme_dimensions\output\program_page;

/**
 * Arms the program page's hero when the page whose header is starting is the learner's own program page, and the
 * header of "My programs" when it is the learner's own list of programs.
 *
 * tool_muprog's my/program.php and my/index.php have made every decision of their own by then (login, the program and
 * the allocation, the report's access, whose page it is) and printed nothing; core dispatches this hook at the start
 * of core_renderer::header(), before the page leaves the state in which a body class can still be added. Both
 * registries are reset first, so a page the decisions refuse draws muprog's own page whatever an earlier page of the
 * same process armed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class program_page_arm {
    /**
     * Arm the hero, and the body classes its styles are scoped by, for a page {@see learnerpage} decided; else the
     * header of "My programs", and its body class, for a page {@see learnerlist} decided.
     *
     * @param \core\hook\output\before_http_headers $hook The hook.
     * @return void
     */
    public static function callback(\core\hook\output\before_http_headers $hook): void {
        program_hero::reset();
        myprograms_hero::reset();
        $page = $hook->renderer->get_page();
        $now = time();
        $answer = learnerpage::decide($page, $now);
        if ($answer !== null) {
            program_hero::arm(new program_hero(new program_page($answer, $now)));
            $page->add_body_class(program_page::LANDING_CLASS);
            $page->add_body_class(program_page::BODY_CLASS);
            return;
        }
        $list = learnerlist::decide($page, $now);
        if ($list !== null) {
            myprograms_hero::arm(new myprograms_hero(new myprograms_page($list, $page->url)));
            $page->add_body_class(myprograms_page::BODY_CLASS);
        }
    }
}
