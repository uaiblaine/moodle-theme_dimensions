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
 * Theme Dimensions - Tests for the stylesheet of the Workshop's assessment sheet
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * The sheet is served only while the layout is on, and is drawn only on a narrow screen of a page whose module runs.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class workshop_sheet_scss_test extends \advanced_testcase {
    /**
     * The stylesheet is in the theme's SCSS while the layout is on, and is not while it is off.
     */
    public function test_the_sheet_is_served_only_while_the_layout_is_on(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();
        $sheet = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/workshop_sheet.scss');
        $theme = \core\output\theme_config::load('dimensions');

        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $this->assertStringContainsString($sheet, theme_dimensions_get_main_scss_content($theme));

        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertStringNotContainsString('dimensions-workshop-sheethead', theme_dimensions_get_main_scss_content($theme));
    }

    /**
     * Compiled, every rule but the two of the region (its parts hidden, its margins) needs the module's class, a screen
     * and the width of the module's own condition.
     */
    public function test_the_sheet_is_drawn_on_a_narrow_screen_alone(): void {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/workshop_sheet.scss');
        $compiler = new \core_scss();
        $css = $compiler->compile('$grid-breakpoints: (xs: 0, sm: 576px, md: 768px, lg: 992px);' . $source);
        $module = (string) file_get_contents(dirname(__DIR__, 2) . '/amd/src/local/workshopsheet.js');

        $this->assertSame(1, preg_match('~\(max-width: [\d.]+px\)~', $module, $width));
        preg_match_all('~@media ([^{]*max-width[^{]*)\{~', $css, $conditions);
        $this->assertNotEmpty($conditions[1]);
        foreach ($conditions[1] as $condition) {
            $this->assertStringContainsString('screen', $condition);
            $this->assertStringContainsString($width[0], $condition);
        }

        // What is left once every block of a condition is taken out.
        $css = (string) preg_replace(['~/\*.*?\*/~s', '~@(media|keyframes)[^{]*\{([^{}]*\{[^{}]*\})*[^{}]*\}~'], '', $css);
        preg_match_all('~([^{}]+)\{([^{}]*)\}~', $css, $rules, PREG_SET_ORDER);
        $bodies = array_map(static fn(array $rule): string => trim($rule[2]), $rules);
        // The compiler prints a rule with nothing but nested ones as an empty block.
        $this->assertSame(['display: none;', 'margin-inline: auto;'], array_values(array_filter($bodies)));
    }
}
