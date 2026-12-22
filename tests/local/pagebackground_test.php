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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Boost Union's page background image reaches this theme's stylesheet exactly once, whoever prints it.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(pagebackground::class)]
final class pagebackground_test extends \advanced_testcase {
    /**
     * Store a page background image in Boost Union's setting.
     *
     * @return void
     */
    private function set_image(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');

        $context = \context_system::instance();
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'theme_boost_union',
            'filearea' => 'backgroundimage',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'pageground.png',
        ], 'not really a png');
        set_config('backgroundimage', '/pageground.png', 'theme_boost_union');
    }

    /**
     * With an image the rule names Boost Union's file from md up; without one nothing is printed (the control).
     *
     * @return void
     */
    public function test_the_rule_names_boost_unions_image(): void {
        $this->resetAfterTest();
        $this->assertSame('', pagebackground::scss(), 'No image, no rule.');

        $this->set_image();
        $scss = pagebackground::scss();
        $this->assertMatchesRegularExpression(
            "~@media \\(min-width: 768px\\) \\{\\s*:where\\(body\\) \\{\\s*"
                . "background-image: url\\('[^']*/theme_boost_union/backgroundimage/"
            . "[^']*/pageground\\.png'\\);\\s*background-size: cover;~",
            $scss
        );
    }

    /**
     * The two compiles: the theme $PAGE holds in styles.php, which is the site theme.
     *
     * @return array Case name => [the site theme, whether Boost Union's callback prints the image].
     */
    public static function compile_provider(): array {
        return [
            'site theme Dimensions' => ['dimensions', true],
            'site theme Boost Union' => ['boost_union', false],
        ];
    }

    /**
     * This theme's whole extra SCSS, as core gathers it from Boost, Boost Union and this theme, carries the image once.
     *
     * The site theme stands for $PAGE in styles.php, which is what Boost Union's child-theme check reads: Dimensions as
     * the site theme, or Boost Union with this sheet serving a course or category theme. The precondition is that check's
     * answer, so each case is known to be the one it is named after.
     *
     * @param string $sitetheme The theme $PAGE holds.
     * @param bool $byboostunion Whether Boost Union's own callback prints the image in that case.
     * @return void
     */
    #[DataProvider('compile_provider')]
    public function test_the_compiled_extra_scss_carries_the_image_once(string $sitetheme, bool $byboostunion): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->set_image();
        $PAGE = new \moodle_page();
        $PAGE->force_theme($sitetheme);
        $this->assertSame($byboostunion, pagebackground::printed_by_boost_union(), 'Precondition: who else prints it.');

        $scss = \core\output\theme_config::load('dimensions')->get_extra_scss_code();

        $this->assertSame(
            1,
            preg_match_all("~background-image: url\\('[^']*/theme_boost_union/backgroundimage/[^']*pageground\\.png'\\)~", $scss)
        );
    }
}
