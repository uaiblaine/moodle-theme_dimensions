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

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Boost Union's pre and extra SCSS reach this theme's stylesheet through core's call alone.
 *
 * The theme once carried two settings that called Boost Union's callbacks a second time with Boost Union's own config, in
 * case Boost Union read the config core hands it. These tests hold the fact their removal rests on, so that a Boost Union
 * update which starts reading it reddens here, and the upgrade step that removed the settings' values.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class scss_inheritance_test extends \advanced_testcase {
    /**
     * Boost Union's callbacks answer the same for this theme's config as for Boost Union's, with settings of its own set.
     *
     * The settings are ones Boost Union writes into its SCSS from its config (the brand colour, the background image's
     * position), and the control is that each shows in the answer: a value that reached neither call would prove nothing.
     *
     * @return void
     */
    public function test_boost_unions_scss_does_not_read_the_theme_it_is_handed(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/boost_union/lib.php');
        $this->resetAfterTest();
        set_config('brandcolor', '#654321', 'theme_boost_union');
        set_config('backgroundimageposition', 'center top', 'theme_boost_union');
        $dimensions = \core\output\theme_config::load('dimensions');
        $boostunion = \core\output\theme_config::load('boost_union');

        $pre = theme_boost_union_get_pre_scss($boostunion);
        $this->assertStringContainsString('#654321', $pre, 'Control: the brand colour reaches the pre SCSS.');
        $this->assertSame($pre, theme_boost_union_get_pre_scss($dimensions));

        $extra = theme_boost_union_get_extra_scss($boostunion);
        $this->assertStringContainsString('background-position: center top;', $extra, 'Control: the position reaches it.');
        $this->assertSame($extra, theme_boost_union_get_extra_scss($dimensions));
    }

    /**
     * The upgrade step removes both settings' stored values and leaves the theme's other settings alone.
     *
     * @return void
     */
    public function test_the_upgrade_removes_the_two_settings(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/theme/dimensions/db/upgrade.php');
        $this->resetAfterTest();
        set_config('prescssinheritance', 1, 'theme_dimensions');
        set_config('extrascssinheritance', 1, 'theme_dimensions');
        set_config('darkpalette', darkpalette::ADAPTIVE, 'theme_dimensions');

        set_config('version', 2026100712, 'theme_dimensions');
        xmldb_theme_dimensions_upgrade(2026100712);

        $this->assertFalse(get_config('theme_dimensions', 'prescssinheritance'));
        $this->assertFalse(get_config('theme_dimensions', 'extrascssinheritance'));
        $this->assertSame(darkpalette::ADAPTIVE, get_config('theme_dimensions', 'darkpalette'), 'Control: another setting stays.');
        $this->assertGreaterThanOrEqual(2026100713, (int) get_config('theme_dimensions', 'version'));
    }
}
