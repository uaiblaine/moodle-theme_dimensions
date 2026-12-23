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
 * Theme Dimensions - Tests for what waits for a press to end, read from the sources
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * An empty search folds as the click that leaves it arrives, on the three bars beside the showcase's filter line: the
 * class report's, the learning plans page's and the evidence page's. The buttons beside the field move with the fold, so
 * at the press it put another element under the pointer and the click was lost.
 *
 * The behaviour is Jest's (js/esm/tests/press, js/esm/tests/classreport); this holds the sources on every leg, and the
 * two copies of the rule alike. The filter line's own is filterline_component_source_test's.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class press_source_test extends \basic_testcase {
    /**
     * A file of the theme.
     *
     * @param string $path Its path in the theme.
     * @return string
     */
    private function source(string $path): string {
        $file = dirname(__DIR__, 2) . '/' . $path;
        $this->assertFileExists($file);

        return (string) file_get_contents($file);
    }

    /**
     * The class report's bar follows the page's presses and hands them its fold.
     *
     * Changes that must make it fail: the blur closing the search at once; the listeners not put on the document, or
     * left there; a fold that waits closing a search the reader is back in.
     *
     * @return void
     */
    public function test_the_class_reports_bar_folds_with_the_click(): void {
        $bar = $this->source('js/esm/src/datareport/Bar.tsx');
        $this->assertStringContainsString("import {followPress} from '../filterline/press';", $bar);
        $this->assertMatchesRegularExpression(
            "~onBlur=\{\(\) => \{\s*if \(props\.search === ''\) \{\s*press\.afterPress\(\(\) => closeSearch\(false\)\);~",
            $bar
        );
        $this->assertSame(1, substr_count($bar, 'closeSearch(false)'), 'Nothing else folds it without the focus.');
        $this->assertStringContainsString('onFocus={press.forget}', $bar);
        $this->assertStringContainsString(
            'press.listeners.forEach(([type, listener]) => document.addEventListener(type, listener, true));',
            $bar
        );
        $this->assertMatchesRegularExpression(
            '~document\.removeEventListener\(type, listener, true\)\);\s*press\.stop\(\);~',
            $bar
        );
    }

    /**
     * The two AMD bars hand their fold to the shared module, which they start.
     *
     * Changes that must make it fail: the blur folding at once; the module never started; the fold no longer asking,
     * when it runs, whether the field is still empty and left.
     *
     * @param string $module The module.
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('amd_bars')]
    public function test_an_amd_bar_folds_with_the_click(string $module): void {
        $source = $this->source("amd/src/{$module}.js");
        $this->assertStringContainsString("import {afterPress, follow} from 'theme_dimensions/local/press';", $source);
        $this->assertMatchesRegularExpression(
            "~\n    follow\(\);\n    //[^\n]*\n    input\.addEventListener\('blur', \(\) => "
                . "afterPress\(\(\) => \{\s*if \(input\.value === '' && "
                . '!root\.querySelector\(SELECTORS\.FIELD\)\.contains\(document\.activeElement\)\) \{\s*'
                . 'setSearchOpen\(root, false, false\);\s*\}\s*\}\)\);~',
            $source
        );
    }

    /**
     * The AMD bars.
     *
     * @return array
     */
    public static function amd_bars(): array {
        return [
            'the learning plans page' => ['plancards'],
            'the evidence page' => ['competencyevidence'],
        ];
    }

    /**
     * The AMD copy keeps press.ts's rule: the same wait, the same events, each captured, the change run by the press's end.
     *
     * Changes that must make it fail: a timing or an event changed in one of the two alone; a press that ends with the
     * release (a tap is aimed after it) or never ends; the Tab key waiting for a pointer.
     *
     * @return void
     */
    public function test_the_two_copies_of_the_rule_are_alike(): void {
        $esm = $this->source('js/esm/src/filterline/press.ts');
        $amd = $this->source('amd/src/local/press.js');
        $this->assertStringContainsString('js/esm/src/filterline/press.ts', $amd, 'The copy names its original.');
        $this->assertStringContainsString('amd/src/local/press.js', $esm, 'The original names its copy.');

        $waits = [];
        $events = [];
        foreach (['esm' => $esm, 'amd' => $amd] as $side => $source) {
            $this->assertSame(1, preg_match('~\nconst CLICK_WAIT = (\d+);~', $source, $wait), $side);
            $waits[$side] = $wait[1];
            preg_match_all("~(?:\['|document\.addEventListener\(')([a-z]+)', (end\b|\()~", $source, $found, PREG_SET_ORDER);
            $events[$side] = array_map(fn(array $one): string => $one[1] . ($one[2] === 'end' ? ' ends' : ''), $found);
            $this->assertMatchesRegularExpression(
                '~window\.clearTimeout\((?:press\.)?timer\);\s*(?:press\.)?timer = window\.setTimeout\(end, CLICK_WAIT\);~',
                $source,
                $side
            );
            $this->assertMatchesRegularExpression("~\.key === 'Tab'\) \{\s*end\(\);~", $source, $side);
        }
        $this->assertSame($waits['esm'], $waits['amd']);
        $this->assertSame(
            ['pointerdown', 'pointerup', 'click ends', 'contextmenu ends', 'pointercancel ends', 'keydown'],
            $events['esm']
        );
        $this->assertSame($events['esm'], $events['amd']);
        $this->assertSame(
            substr_count($amd, 'document.addEventListener('),
            substr_count($amd, ', end, true);') + substr_count($amd, "\n    }, true);"),
            'Every listener is captured.'
        );
        $this->assertMatchesRegularExpression('~if \(!press\.on\) \{\s*change\(\);\s*return;\s*\}~', $amd);
    }

    /**
     * The committed build was made from the committed source: Moodle serves amd/build, never amd/src.
     *
     * @return void
     */
    public function test_the_committed_build_was_made_from_the_committed_source(): void {
        $map = json_decode($this->source('amd/build/local/press.min.js.map'), true);
        $this->assertIsArray($map, 'The source map is not readable JSON.');
        $this->assertSame($this->source('amd/src/local/press.js'), (string) ($map['sourcesContent'][0] ?? ''));
    }
}
