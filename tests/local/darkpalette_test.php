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

    /**
     * The colour Boost Union paints a coloured navbar with reaches the pre SCSS: the site's tint, or the tint of the
     * flavour being compiled. None is written for a navbar Boost Union does not colour.
     */
    public function test_the_navbar_tint_is_boost_unions(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $theme = \core\output\theme_config::load('dimensions');
        $line = static fn(string $colour): string => "\n\$dimensions-navbar-tint: {$colour} !default;\n";

        set_config('navbartint', '#123456', 'theme_boost_union');
        $this->assertSame('', darkpalette::navbar_tint_scss($theme), 'The light navbar carries no tint.');
        set_config('navbarcolor', 'coloreddark', 'theme_boost_union');
        $this->assertSame($line('#123456'), darkpalette::navbar_tint_scss($theme));
        $this->assertStringContainsString($line('#123456'), theme_dimensions_get_pre_scss($theme));

        set_config('navbartint', 'rgba(18, 52, 86, .5)', 'theme_boost_union');
        $this->assertSame($line('rgba(18, 52, 86, .5)'), darkpalette::navbar_tint_scss($theme));
        set_config('navbartint', 'rgb(,,)', 'theme_boost_union');
        $this->assertSame('', darkpalette::navbar_tint_scss($theme), 'A blank channel, which Sass does not compile.');

        $flavour = $DB->insert_record('theme_boost_union_flavours', (object) [
            'title' => 'Tinted', 'sort' => 1, 'look_navbartint' => '#654321', 'timecreated' => 1, 'timemodified' => 1,
        ]);
        $GLOBALS['themeboostunionappliedflavour'] = $flavour;
        try {
            $this->assertSame($line('#654321'), darkpalette::navbar_tint_scss($theme), 'The flavour being compiled.');
        } finally {
            unset($GLOBALS['themeboostunionappliedflavour']);
        }
        set_config('navbartint', '', 'theme_boost_union');
        set_config('brandcolor', '', 'theme_boost_union');
        $this->assertSame('', darkpalette::navbar_tint_scss($theme), 'No tint and no brand colour.');
    }
}
