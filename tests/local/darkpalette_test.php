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
 * Theme Dimensions - Tests for the dark palette setting
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The setting's reader and its way into the pre SCSS, before the file whose default it overrides.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(darkpalette::class)]
final class darkpalette_test extends \advanced_testcase {
    /**
     * Only the stored adaptive choice is read as adaptive; anything else is core's.
     */
    public function test_only_the_adaptive_choice_is_read_as_adaptive(): void {
        $this->resetAfterTest();

        $this->assertSame(darkpalette::CORE, darkpalette::current(), 'Unset.');
        foreach (['core', 'Adaptive', '1', ''] as $value) {
            set_config(darkpalette::SETTING, $value, 'theme_dimensions');
            $this->assertSame(darkpalette::CORE, darkpalette::current(), $value);
            $this->assertSame('', darkpalette::scss(), $value);
        }

        set_config(darkpalette::SETTING, darkpalette::ADAPTIVE, 'theme_dimensions');
        $this->assertSame(darkpalette::ADAPTIVE, darkpalette::current());
        $this->assertSame("\n\$dimensions-dark-palette: adaptive !default;\n", darkpalette::scss());
    }

    /**
     * The pre SCSS carries the choice before the file that defaults it (a !default after it would change nothing), and
     * the file after pre.scss.
     */
    public function test_the_pre_scss_carries_the_choice_before_the_file(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');

        $theme = \core\output\theme_config::load('dimensions');
        $file = (string) file_get_contents($CFG->dirroot . '/theme/dimensions/scss/adaptivedark.scss');
        $choice = '$dimensions-dark-palette: adaptive !default;';

        $scss = theme_dimensions_get_pre_scss($theme);
        $this->assertStringNotContainsString($choice, $scss, "Core's palette writes nothing.");
        $this->assertStringContainsString($file, $scss);

        set_config(darkpalette::SETTING, darkpalette::ADAPTIVE, 'theme_dimensions');
        $scss = theme_dimensions_get_pre_scss($theme);
        $this->assertNotFalse(strpos($scss, $choice));
        $this->assertLessThan(strpos($scss, $file), strpos($scss, $choice));
        $this->assertLessThan(
            strpos($scss, $file),
            strpos($scss, (string) file_get_contents($CFG->dirroot . '/theme/dimensions/scss/pre.scss'))
        );
    }
}
