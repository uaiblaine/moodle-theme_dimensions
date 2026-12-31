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

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/order_assertions.php');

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
    use order_assertions;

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
        $this->assert_position_before(strpos($scss, $choice), strpos($scss, $file));
        $this->assert_position_before(
            strpos($scss, (string) file_get_contents($CFG->dirroot . '/theme/dimensions/scss/pre.scss')),
            strpos($scss, $file)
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
        // Neither form offers these; config.php and the database can hold them.
        $unread = ['rgb(1.2.3, 0, 0)', 'rgb(1, 2, 3, 4)', 'rgba(1, 2, 3)', 'hsla(1, 2%, 3%, 50%)'];
        foreach ([...$unread, 'not', 'and', 'or', 'true', 'false', 'null'] as $value) {
            set_config('navbartint', $value, 'theme_boost_union');
            $this->assertSame('', darkpalette::navbar_tint_scss($theme), $value);
        }
        $kept = [
            'red', 'orange', 'navy', 'transparent', 'currentColor', 'hsl(120, 50%, 25.5%)', 'hsla(1, 2%, 3%, 0.5)',
            'rgba(1, 2, 3, 50%)', 'hsla(1, 2%, 3%, 2)',
        ];
        foreach ($kept as $value) {
            set_config('navbartint', $value, 'theme_boost_union');
            $this->assertSame($line($value), darkpalette::navbar_tint_scss($theme), 'Control: ' . $value);
        }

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

    /**
     * The controls' own colour reaches the stylesheet only as a hexadecimal colour; anything else reads as unset.
     */
    public function test_only_a_hexadecimal_control_colour_is_read(): void {
        $this->resetAfterTest();

        $this->assertNull(darkpalette::control_colour(), 'Unset.');
        $this->assertSame('', darkpalette::control_scss(), 'Unset.');
        foreach (['#03A51A' => '#03a51a', '03a51a' => '#03a51a', '#abc' => '#abc', ' #abc ' => '#abc'] as $stored => $read) {
            set_config(darkpalette::SETTING_CONTROL, $stored, 'theme_dimensions');
            $this->assertSame("\n\$dimensions-dark-control: {$read} !default;\n", darkpalette::control_scss(), $stored);
        }
        foreach (['', 'red', 'rgb(1, 2, 3)', '#abcd', '#12345g', '#fff;} body {display:none', '#abc #def'] as $stored) {
            set_config(darkpalette::SETTING_CONTROL, $stored, 'theme_dimensions');
            $this->assertNull(darkpalette::control_colour(), $stored);
            $this->assertSame('', darkpalette::control_scss(), $stored);
        }
    }

    /**
     * The settings page refuses a colour the stylesheet would not read, and keeps the one it had.
     */
    public function test_the_control_colour_is_refused_at_the_save(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $settings = admin_get_root(true, true)->locate('theme_dimensions')->settings;
        $setting = $settings->{darkpalette::SETTING_CONTROL};
        $this->assertInstanceOf(hexcolour_setting::class, $setting);
        $this->assertSame('', $setting->write_setting('#03a51a'));
        $this->assertNotSame('', $setting->write_setting('red'));
        $this->assertSame('#03a51a', get_config('theme_dimensions', darkpalette::SETTING_CONTROL));
        $this->assertSame('', $setting->write_setting(''));
        $this->assertNull(darkpalette::control_colour());
    }

    /**
     * The choice is written before the file that defaults it, and a flavour with a brand colour of its own derives its
     * controls from that one; a flavour without one keeps the site's choice.
     */
    public function test_a_flavours_own_brand_outranks_the_control_colour(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $theme = \core\output\theme_config::load('dimensions');
        $line = "\n\$dimensions-dark-control: #03a51a !default;\n";
        $file = (string) file_get_contents($CFG->dirroot . '/theme/dimensions/scss/adaptivedark.scss');

        set_config(darkpalette::SETTING_CONTROL, '#03a51a', 'theme_dimensions');
        $scss = theme_dimensions_get_pre_scss($theme);
        $this->assertNotFalse(strpos($scss, $line));
        $this->assert_position_before(strpos($scss, $line), strpos($scss, $file));

        $flavour = static fn(string $title, ?string $brand): int => $DB->insert_record('theme_boost_union_flavours', (object) [
            'title' => $title, 'sort' => 1, 'look_brandcolor' => $brand, 'timecreated' => 1, 'timemodified' => 1,
        ]);
        try {
            $GLOBALS['themeboostunionappliedflavour'] = $flavour('Plain', null);
            $this->assertSame($line, darkpalette::control_scss(), 'No brand colour of its own.');
            $GLOBALS['themeboostunionappliedflavour'] = $flavour('Branded', '#654321');
            $this->assertSame('', darkpalette::control_scss(), 'A brand colour of its own.');
        } finally {
            unset($GLOBALS['themeboostunionappliedflavour']);
        }
    }

    /**
     * With the site's control colour set aside, the dark brand colour the stylesheet falls back to is the flavour's own, and
     * none for a flavour with a brand colour and no dark one, whatever the site's is.
     */
    public function test_a_branded_flavour_falls_back_to_its_own_dark_brand(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/theme/boost_union/lib.php');
        $theme = \core\output\theme_config::load('boost_union');
        $handed = static function () use ($theme): array {
            $scss = \theme_boost_union\util\scss::get_pre_scss($theme) . darkpalette::control_scss();
            preg_match_all('/^\$(bu-brandcolor-darkmode|dimensions-dark-control): (#[0-9a-f]+)/m', $scss, $lines);
            return array_combine($lines[1], $lines[2]);
        };
        // Boost Union caches a flavour by its id for the whole process, and a reset hands the ids out again: these are nobody's.
        $flavour = static function (int $id, array $colours) use ($DB): int {
            $DB->insert_record_raw('theme_boost_union_flavours', $colours + [
                'id' => $id, 'title' => 'Look', 'sort' => 1,
            ], false, false, true);
            return $id;
        };

        set_config('brandcolor', '#024600', 'theme_boost_union');
        set_config('brandcolordarkmode', '#8ab4f8', 'theme_boost_union');
        set_config(darkpalette::SETTING_CONTROL, '#03a51a', 'theme_dimensions');
        $site = ['bu-brandcolor-darkmode' => '#8ab4f8', 'dimensions-dark-control' => '#03a51a'];
        $this->assertSame($site, $handed(), 'The site.');
        try {
            $GLOBALS['themeboostunionappliedflavour'] = $flavour(990000001, []);
            $this->assertSame($site, $handed(), 'A flavour with no brand colour.');
            $GLOBALS['themeboostunionappliedflavour'] = $flavour(990000002, [
                'look_brandcolor' => '#654321', 'look_brandcolordarkmode' => '#f5ccff',
            ]);
            $this->assertSame(['bu-brandcolor-darkmode' => '#f5ccff'], $handed(), 'A flavour with both.');
            $GLOBALS['themeboostunionappliedflavour'] = $flavour(990000003, ['look_brandcolor' => '#654321']);
            $this->assertSame([], $handed(), 'A flavour with a brand colour alone.');
        } finally {
            unset($GLOBALS['themeboostunionappliedflavour']);
        }
    }
}
