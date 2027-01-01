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
 * Theme Dimensions - Tests for the Workshop layout's stylesheet
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * The sheet is served only while the layout is on, and no rule of it reaches a page of another activity.
 *
 * It is concatenated into the theme's main SCSS, so an unscoped rule would restyle the grid of every page.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class workshop_scss_test extends \advanced_testcase {
    /** @var array The sheets of the layout: the activity's pages, the learner's page and the teacher's. */
    private const SHEETS = ['workshop.scss', 'workshop_learner.scss', 'workshop_staff.scss', 'workshop_grades.scss'];

    /**
     * The sheets without their comments.
     *
     * @return string
     */
    private static function sheet(): string {
        $source = implode("\n", array_map(
            static fn(string $sheet): string => (string) file_get_contents(dirname(__DIR__, 2) . '/scss/' . $sheet),
            self::SHEETS
        ));
        $source = (string) preg_replace('~/\*.*?\*/~s', '', $source);
        return (string) preg_replace('~(^|\s)//[^\n]*~m', '$1', $source);
    }

    /**
     * Every selector part written outside any other rule.
     *
     * @param string $scss The source, without comments.
     * @return array
     */
    private static function outer_selectors(string $scss): array {
        $selectors = [];
        $depth = 0;
        $buffer = '';
        foreach (str_split($scss) as $char) {
            if ($char === '{') {
                if ($depth === 0) {
                    $selectors = array_merge($selectors, array_map('trim', explode(',', $buffer)));
                }
                $depth++;
                $buffer = '';
            } else if ($char === '}') {
                $depth--;
                $buffer = '';
            } else {
                $buffer .= $char;
            }
        }
        return $selectors;
    }

    /**
     * Every rule stands under a body class only a page of the activity carries.
     */
    public function test_every_rule_is_scoped_to_the_activity(): void {
        $scoped = '~^body(\.[\w-]+)*\.dimensions-workshop(-desk|-page)?(?![\w-])~';
        $this->assertSame(0, preg_match($scoped, '[role="main"]'), 'the check sees an unscoped selector');

        $selectors = self::outer_selectors(self::sheet());
        $this->assertNotEmpty($selectors);
        foreach ($selectors as $selector) {
            $this->assertMatchesRegularExpression($scoped, $selector);
        }
    }

    /**
     * The sheets are in the theme's SCSS while the layout is on, and are not while it is off.
     */
    public function test_the_sheet_is_served_only_while_the_layout_is_on(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();
        $theme = \core\output\theme_config::load('dimensions');

        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $served = theme_dimensions_get_main_scss_content($theme);
        foreach (self::SHEETS as $sheet) {
            $source = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/' . $sheet);
            $this->assertStringContainsString($source, $served, $sheet);
        }

        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $served = theme_dimensions_get_main_scss_content($theme);
        $this->assertStringNotContainsString(workshop::DESK_CLASS, $served);
        $this->assertStringNotContainsString(workshop::PAGE_CLASS, $served);
    }

    /**
     * Every mark the sheet draws is a file of the theme, and every file of the marks is drawn.
     *
     * A mask whose file is missing shows nothing, or a plain square in some browsers, and no build reports it.
     */
    public function test_every_mark_is_a_file_of_the_theme(): void {
        preg_match_all('~url\(\[\[pix:theme\|([\w/-]+)\]\]\)~', self::sheet(), $found);
        $drawn = array_values(array_unique($found[1]));
        sort($drawn);
        $files = array_map(
            static fn(string $file): string => 'workshop/' . basename($file, '.svg'),
            (array) glob(dirname(__DIR__, 2) . '/pix/workshop/*.svg')
        );
        sort($files);
        $this->assertNotEmpty($files);
        $this->assertSame($files, $drawn);
    }
}
