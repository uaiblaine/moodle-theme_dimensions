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
 * Tests for the plain spelling of a name, under both values of formatstringstriptags.
 *
 * core's format_string() cache key does not include the setting, so every test sets it and resets the container
 * before the first string is formatted.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(plaintext::class)]
final class plaintext_test extends \advanced_testcase {
    /**
     * Stored names and the text a reader sees on a site with formatstringstriptags off.
     *
     * @return array
     */
    public static function names_provider(): array {
        return [
            'ampersand' => ['R&D', 'R&D'],
            'ampersand as the activity form stores it' => ['R&amp;D', 'R&D'],
            'greater than' => ['Level > 3', 'Level > 3'],
            'less than' => ['Hours < 10', 'Hours < 10'],
            'less than glued to a digit, as the activity form stores it' => ['Grades &lt;5', 'Grades < 5'],
            'escaped markup stays text' => ['&lt;script&gt;x', '< script>x'],
            'markup' => ['<b>Class</b> A', 'Class A'],
            'quotes' => ['O\'Brien "A"', 'O\'Brien "A"'],
            'japanese' => ['研究 & 開発', '研究 & 開発'],
            'arabic' => ['البحث & التطوير', 'البحث & التطوير'],
            'ideographic space after less than' => ["点数 &lt;\u{3000}5", "点数 < \u{3000}5"],
        ];
    }

    /**
     * With the setting off the value is the text, and PARAM_TEXT accepts it as it is.
     *
     * @param string $stored The stored name.
     * @param string $expected The plain spelling.
     * @return void
     */
    #[DataProvider('names_provider')]
    public function test_setting_off_gives_the_text(string $stored, string $expected): void {
        $this->resetAfterTest();
        set_config('formatstringstriptags', 0);
        \core\di::reset_container();

        $plain = plaintext::format($stored, \core\context\system::instance());

        $this->assertSame($expected, $plain);
        $this->assertSame($plain, clean_param($plain, PARAM_TEXT));
    }

    /**
     * With the setting on, the default, the value is what format_string() returns, byte for byte.
     *
     * @param string $stored The stored name.
     * @return void
     */
    #[DataProvider('names_provider')]
    public function test_setting_on_changes_nothing(string $stored): void {
        $this->resetAfterTest();
        set_config('formatstringstriptags', 1);
        \core\di::reset_container();
        $context = \core\context\system::instance();

        $this->assertSame(
            format_string($stored, true, ['context' => $context, 'escape' => false]),
            plaintext::format($stored, $context)
        );
    }

    /**
     * A name core formatted itself gets the same treatment.
     *
     * @return void
     */
    public function test_from_formatted(): void {
        $this->resetAfterTest();
        set_config('formatstringstriptags', 0);
        \core\di::reset_container();
        $this->assertSame('R&D', plaintext::from_formatted('<i>R&amp;D</i>'));

        set_config('formatstringstriptags', 1);
        \core\di::reset_container();
        $this->assertSame('R&amp;D', plaintext::from_formatted('R&amp;D'));
    }

    /**
     * A name core escaped itself reads the same in both states of the setting, its markup out with it off.
     *
     * @return void
     */
    public function test_from_escaped(): void {
        $this->resetAfterTest();
        $context = \core\context\system::instance();
        foreach ([1, 0] as $striptags) {
            set_config('formatstringstriptags', $striptags);
            \core\di::reset_container();
            foreach (['R&D' => 'R&D', 'O\'Brien "A"' => 'O\'Brien "A"', '<b>Class</b> A' => 'Class A'] as $stored => $expected) {
                $escaped = format_string($stored, true, ['context' => $context]);
                $this->assertSame($expected, plaintext::from_escaped($escaped), $stored . ' with ' . $striptags);
            }
            $this->assertSame('it\'s', plaintext::from_escaped('it&apos;s'), 'An entity HTML 4.01 lacks.');
            $typed = plaintext::from_escaped(format_string('&lt;tag&gt; 1 < 2', true, ['context' => $context]));
            $this->assertSame('< tag> 1 < 2', $typed, 'A tag typed as entities opens none with ' . $striptags);
            $this->assertSame($typed, clean_param($typed, PARAM_TEXT));
        }
    }

    /**
     * A plain text is cut at a word, and its signs are neither tags nor closed.
     *
     * @return void
     */
    public function test_shorten(): void {
        $this->assertSame('If a < b & b > c then ...', plaintext::shorten('If a < b & b > c then all of it holds', 26));
        $this->assertSame('R&D "A"', plaintext::shorten('R&D "A"', 26), 'A short one is whole.');
        $this->assertSame('We <3 all of ...', plaintext::shorten('We <3 all of the people here', 16));
    }

    /**
     * An empty or missing name is an empty string.
     *
     * @return void
     */
    public function test_empty(): void {
        $this->resetAfterTest();
        set_config('formatstringstriptags', 0);
        \core\di::reset_container();
        $context = \core\context\system::instance();
        $this->assertSame('', plaintext::format('', $context));
        $this->assertSame('', plaintext::format(null, $context));
    }
}
