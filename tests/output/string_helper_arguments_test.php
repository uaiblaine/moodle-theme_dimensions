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
 * Theme Dimensions - No template hands a variable to a string helper
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * No `{{#str}}` or `{{#cleanstr}}` argument of a theme template carries a variable.
 *
 * Core's string helper escapes the variable it is handed but prints the lang string around it unescaped, and it
 * JSON-parses an argument written as an object, so a sentence built from a value is built by the exporter or the
 * module from the plain value and printed with a double stash, escaped once ({@see category_panel::labels()}; the
 * shape is K41 of the fleet's security defect catalogue, moodle-dev/docs/security-defect-shapes.md). The byte-for-byte
 * snapshots of core's templates (`*.mustache.upstream`) are not templates of the theme and are not read.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class string_helper_arguments_test extends \advanced_testcase {
    /**
     * Every template of the theme, found by walking templates/, so a new one is checked the day it is added.
     *
     * @return array Template path relative to the theme's root => [that path].
     */
    public static function template_provider(): array {
        $root = dirname(__DIR__, 2);
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/templates', \FilesystemIterator::SKIP_DOTS)
        );
        $cases = [];
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'mustache') {
                $relative = substr($file->getPathname(), strlen($root) + 1);
                $cases[$relative] = [$relative];
            }
        }
        ksort($cases);
        return $cases;
    }

    /**
     * The walk finds the templates at every depth: a provider that found nothing would pass every case.
     *
     * @return void
     */
    public function test_the_walk_finds_the_templates(): void {
        $cases = self::template_provider();

        $this->assertArrayHasKey('templates/category_panel.mustache', $cases);
        $this->assertArrayHasKey('templates/tool_lp/plans_page.mustache', $cases, 'The walk reaches the copies of core.');
        $this->assertArrayNotHasKey('templates/tool_lp/plans_page.mustache.upstream', $cases);
    }

    /**
     * No string helper argument holds a variable.
     *
     * @param string $relative Template path relative to the theme's root.
     * @return void
     */
    #[DataProvider('template_provider')]
    public function test_no_string_helper_takes_a_variable(string $relative): void {
        $source = file_get_contents(dirname(__DIR__, 2) . '/' . $relative);
        preg_match_all('~\{\{#(str|cleanstr)\}\}(.*?)\{\{/\1\}\}~s', $source, $matches);
        foreach ($matches[2] as $argument) {
            $this->assertStringNotContainsString('{{', $argument, "{$relative}: a string helper argument holds a variable.");
        }
    }

    /**
     * The pattern sees a variable where the old calls had one, and no variable in a literal call.
     *
     * The control for the case test above: the same expression over a call with a variable and over one without.
     *
     * @return void
     */
    public function test_the_pattern_sees_a_variable(): void {
        $pattern = '~\{\{#(str|cleanstr)\}\}(.*?)\{\{/\1\}\}~s';
        preg_match_all($pattern, '{{#str}} category_panel_sort, theme_dimensions, {{name}} {{/str}}', $with);
        preg_match_all($pattern, '{{#str}} category_panel_retry, theme_dimensions {{/str}}', $without);

        $this->assertStringContainsString('{{', $with[2][0]);
        $this->assertStringNotContainsString('{{', $without[2][0]);
    }
}
