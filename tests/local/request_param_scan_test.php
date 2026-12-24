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
 * Theme Dimensions - Every optional_param() of the shipped tree, read from the source
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * optional_param() throws for a list, so a reader of a page a visitor reaches turns ?x[]=1 into an error page for
 * anybody. Such readers go through {@see \theme_dimensions\local\category\criteria::param()}; this test lists every
 * optional_param() call left in the shipped tree, file by file, and each file it admits says why a list there
 * answers no visitor with an error page core's own page would not give.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class request_param_scan_test extends \basic_testcase {
    /**
     * The files that may still call optional_param(), with their number of calls and why.
     *
     * @var array
     */
    private const ADMITTED = [
        'classes/local/category/criteria.php' => [1, 'The list-safe reader itself.'],
        'classes/local/calendar/state.php' => [1, 'The calendar\'s own list-safe reader.'],
        'classes/local/calendar/coreview.php' => [8, 'The parameters core\'s calendar/view.php reads itself.'],
        'classes/local/calendar/ical.php' => [6, 'The parameters core\'s calendar/export_execute.php reads itself.'],
        'classes/local/hook/after_config.php' => [7, 'The parameters core\'s course scripts read themselves.'],
        'classes/local/profilecourses.php' => [1, 'Core\'s own profile parameter, on a logged-in page.'],
        'classes/local/competency/ownerredirect.php' => [3, 'Learning plan pages, which core opens to accounts only.'],
        'classes/local/competency/ownreport.php' => [3, 'Core\'s own report parameters; a throw leaves the page to core.'],
        'classes/local/competency/classreport.php' => [1, 'A teacher\'s report page.'],
        'classes/output/class_report_view.php' => [1, 'A teacher\'s report page.'],
        'classes/external/get_public_category_rows.php' => [1, 'A web service: a list fails that call alone.'],
        'flavour.php' => [2, 'A logged-in page.'],
        'settingstransfer.php' => [4, 'An administrator\'s page.'],
    ];

    /**
     * Count the optional_param() calls of every shipped PHP file, comments left out.
     *
     * @return array The relative path => the number of calls, for the files that make any.
     */
    private function calls(): array {
        $root = dirname(__DIR__, 2);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        $calls = [];
        foreach ($files as $file) {
            $path = substr($file->getPathname(), strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('~^(tests|docs|node_modules|\.git)/~', $path) === 1) {
                continue;
            }
            $count = 0;
            foreach (file($file->getPathname()) as $line) {
                if (preg_match('~^\s*(\*|/\*|//)~', $line) !== 1) {
                    $count += preg_match_all('~\boptional_param\(~', $line);
                }
            }
            if ($count > 0) {
                $calls[$path] = $count;
            }
        }
        ksort($calls);
        return $calls;
    }

    /**
     * No file outside the admitted ones calls optional_param(), and none of those calls it more often.
     */
    public function test_every_other_reader_goes_through_the_list_safe_one(): void {
        $calls = $this->calls();
        $this->assertArrayHasKey('classes/local/category/criteria.php', $calls, 'Control: the scan reads the tree.');

        $expected = array_map(static fn(array $entry): int => $entry[0], self::ADMITTED);
        ksort($expected);
        $this->assertSame($expected, $calls, 'A new optional_param() reader: route it through criteria::param().');
    }

    /**
     * The scan counts a call and leaves a comment alone (the control of the test above).
     */
    public function test_the_count_reads_calls_and_skips_comments(): void {
        $this->assertSame(1, preg_match_all('~\boptional_param\(~', "        \$x = optional_param('a', 0, PARAM_INT);"));
        $this->assertSame(1, preg_match('~^\s*(\*|/\*|//)~', '     * optional_param() throws for a list.'));
    }
}
