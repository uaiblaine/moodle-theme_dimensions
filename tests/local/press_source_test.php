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
        $this->assertStringContainsString("import {afterPress, follow, pressOver} from 'theme_dimensions/local/press';", $source);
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
            ['pointerdown', 'pointerup', 'click ends', 'contextmenu ends', 'pointercancel ends', 'dragend ends', 'keydown'],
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
     * A list that answers while the pointer is down waits for the press to be through: what it replaces is what was pressed.
     *
     * The wait comes after the last thing the paint waits for and before the check that its request is still the newest, so
     * an answer overtaken while it was held is dropped.
     *
     * Changes that must make it fail: a list painted under the press; the check made before the wait; a wait with no end; the
     * paint let go before the click's own handlers have run; the press followed only once an answer has landed.
     *
     * @return void
     */
    public function test_a_list_waits_for_the_press_to_be_through(): void {
        $wait = 'const press = pagePress\(\)\.over\(\);\s*if \(press\) \{\s*await press;\s*\}\s*';
        $store = $this->source('js/esm/src/listing/store.ts');
        $this->assertMatchesRegularExpression(
            '~await Listing\.renderCards\([^\n]*\n\s*' . $wait . 'if \(ticket !== seq\)~',
            $store
        );
        $this->assertMatchesRegularExpression('~\n    pagePress\(\);\n    Listing\.mountAreas\(~', $store, 'From the start.');
        $this->assertMatchesRegularExpression(
            '~await engine\.renderForPromise\(TEMPLATE, await labelled\(context\)\);\s*(?://[^\n]*\s*)*' . $wait
                . 'if \(ticket !== st\.ticket \|\| paint !== st\.paint\)~',
            $this->source('js/esm/src/areas/panel.ts')
        );
        $report = $this->source('js/esm/src/classreport/ClassReportView.tsx');
        $through = 'async\([a-z]*\) => \{\s*(?://[^\n]*\s*)*await pressThrough\(\);\s*';
        $this->assertMatchesRegularExpression(
            '~getRows\(target, asked, countsowed\.current\)\.then\(' . $through . 'if \(seq !== rowsseq\.current\)~',
            $report
        );
        $this->assertMatchesRegularExpression('~useEffect\(\(\) => \{\s*pagePress\(\);\s*\}, \[\]\);~', $report);
        // The band stands over the rows, and a line that says something failed goes in over them.
        $this->assertMatchesRegularExpression(
            '~getSummary\(target, asked\.search\)\.then\(' . $through . 'if \(seq === bandseq\.current\)~',
            $report
        );
        foreach (['rows', 'band'] as $region) {
            $this->assertMatchesRegularExpression(
                '~\.catch\(' . $through . "if \\(seq === {$region}seq\\.current\\) \\{\s*"
                    . 'set' . ucfirst($region) . 'error\(true\);~',
                $report,
                $region
            );
        }
        $this->assertMatchesRegularExpression(
            '~await pressThrough\(\);\s*(?://[^\n]*\s*)*if \(Object\.keys\(failed\.current\)\.length > 0\) \{\s*'
                . 'setRowserror\(true\);~',
            $report,
            'A write that failed.'
        );
        $this->assertSame(2, substr_count($report, 'setRowserror(true);'), 'And nothing else says so.');

        $evidence = $this->source('amd/src/competencyevidence.js');
        $newest = '~await pressOver\(\);\s*if \(ticket !== state\.ticket\) \{\s*return;~';
        $this->assertMatchesRegularExpression($newest, $evidence);
        $this->assertMatchesRegularExpression(
            '~\} catch \(error\) \{\s*await pressOver\(\);\s*if \(ticket === state\.ticket\)~',
            $evidence
        );
        $plans = $this->source('amd/src/plancards.js');
        $this->assertMatchesRegularExpression($newest, $plans);
        $this->assertMatchesRegularExpression('~await pressOver\(\);\s*const now = region\(\);~', $plans, 'The star\'s change.');

        foreach (['js/esm/src/filterline/press.ts', 'amd/src/local/press.js'] as $path) {
            $source = $this->source($path);
            $this->assertStringContainsString("\nconst HOLD_MAX = 2000;", $source, $path);
            $this->assertStringContainsString('window.setTimeout(lose, HOLD_MAX);', $source, $path);
            $this->assertStringContainsString('setTimeout(() => through.forEach((resolve) => resolve()), 0);', $source, $path);
            $this->assertMatchesRegularExpression('~if \(!press(?:ed|\.on)\) \{\s*return null;~', $source, $path);
        }
    }

    /**
     * The calendar's answers wait for the press too: they draw items anew, or move what stands under them.
     *
     * Changes that must make it fail: either page's range drawn under the press, or checked before the wait; the trails of
     * other months, the Guide's live status, or the popover's description and room, its failure included, put in under it.
     *
     * @return void
     */
    public function test_the_calendars_answers_wait_for_the_press_to_be_through(): void {
        $calendar = fn(string $name): string => $this->source("js/esm/src/calendar/{$name}.tsx");
        foreach (['Calendar', 'PublicCalendar'] as $page) {
            $this->assertMatchesRegularExpression(
                '~empty(?:Public)?Answer\(days\);\s*\}?\s*//[^\n]*\s*await pressThrough\(\);\s*if \(seq !== ticket\.current\)~',
                $calendar($page),
                $page
            );
            $this->assertMatchesRegularExpression(
                '~useEffect\(\(\) => \{\s*//[^\n]*\s*pagePress\(\);~',
                $calendar($page),
                $page
            );
        }
        $this->assertMatchesRegularExpression(
            '~fetch\(target, OPENING_MONTHS\)\s*\.then\(async\(got\) => \{\s*(?://[^\n]*\s*)*await pressThrough\(\);~',
            $calendar('TrailView')
        );
        $this->assertMatchesRegularExpression(
            '~const press = pagePress\(\)\.over\(\);\s*if \(press\) \{\s*await press;\s*(?://[^\n]*\s*)*'
                . 'if \(poller\.current !== one[^\n]*\bone\.asking\(\)\)+ \{\s*return;\s*\}\s*\}\s*setLive\(state\);~',
            $calendar('GuideView')
        );
        // Anchored on the answer's own callback: the room's failure waits too, and must not answer for its success.
        foreach (['html' => 'turn === ticket.current', 'answer' => 'turn === roomticket.current'] as $got => $newest) {
            $this->assertMatchesRegularExpression(
                '~\.then\(async\(' . $got . '\) => \{\s*(?://[^\n]*\s*)*await pressThrough\(\);\s*if \('
                    . preg_quote($newest, '~') . '\)~',
                $calendar('EventPopover'),
                $newest
            );
        }
        $this->assertMatchesRegularExpression(
            '~\.catch\(async\(\) => \{\s*(?://[^\n]*\s*)*await pressThrough\(\);\s*if \(turn === roomticket\.current\)~',
            $calendar('EventPopover'),
            'The room that failed.'
        );
        $this->assertMatchesRegularExpression(
            '~export const pressThrough = async\(\): Promise<void> => \{\s*await pagePress\(\)\.over\(\);\s*\};~',
            $this->source('js/esm/src/filterline/press.ts')
        );
    }

    /**
     * A chip keeps its button, in its place, from one paint to the next: a paint may land between a press and its release.
     *
     * Changes that must make it fail: a row drawn anew, or its buttons taken out and put back; the row's strings asked for
     * once the paint is known to be the latest, which lets an older paint write after a newer one.
     *
     * @param string $module The module.
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('amd_bars')]
    public function test_a_chip_keeps_its_button_between_paints(string $module): void {
        $source = $this->source("amd/src/{$module}.js");
        $this->assertStringContainsString(
            "import {hideControl, leaveRow, paintRow} from 'theme_dimensions/local/chiprow';",
            $source
        );
        $this->assertSame(1, preg_match('~\nconst writeChips = \(root, chips, clearall\) => \{\n(.*?)\n\};~s', $source, $write));
        $this->assertStringContainsString('paintRow(root.querySelector(SELECTORS.CHIPS), wanted);', $write[1]);
        $this->assertMatchesRegularExpression(
            '~key: .\$\{chip\.key\} \$\{chip\.label\}., draw:~',
            $write[1],
            'The words are part of the key.'
        );
        $this->assertStringNotContainsString('getString', $write[1]);
        $this->assertStringNotContainsString('replaceChildren', $write[1]);

        $row = $this->source('amd/src/local/chiprow.js');
        $this->assertStringNotContainsString('replaceChildren', $row);
        $this->assertStringContainsString('const button = drawn.get(key) || draw();', $row);
        $this->assertStringContainsString('if (row.children[index] !== button) {', $row);
        $this->assertStringContainsString('row.hidden = buttons.length === 0;', $row);
    }

    /**
     * The focus of a chip that goes stays in the bar: the next chip, else Filters, the search button or the open field; and
     * so does the focus of Filters when an answer offers nothing to filter by.
     *
     * Changes that must make it fail: a chip or "Clear all" that hands its focus to nobody; a place counted though what holds
     * it is hidden; Filters hidden with the focus on it.
     *
     * @param string $module The module.
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('amd_bars')]
    public function test_the_focus_of_a_chip_stays_in_the_bar(string $module): void {
        $source = $this->source("amd/src/{$module}.js");
        $this->assertSame(1, substr_count($source, 'leaveRow(button, placesOf(root));'));
        $this->assertSame(1, substr_count($source, 'leaveRow(all, placesOf(root));'));
        $this->assertMatchesRegularExpression('~\n    hideControl\(filters, [^\n]+, placesOf\(root\)\);~', $source);
        $this->assertMatchesRegularExpression(
            '~const placesOf = \(root\) => \[SELECTORS\.FILTERS, SELECTORS\.(?:SEARCHOPEN|OPEN), SELECTORS\.INPUT\]~',
            $source
        );
        $row = $this->source('amd/src/local/chiprow.js');
        $this->assertStringContainsString("next.matches('.dim-comp-chip') ? next : null;", $row);
        $this->assertStringContainsString("places.find((place) => place && !place.closest('[hidden]'))", $row);
    }

    /**
     * The committed builds were made from the committed sources: Moodle serves amd/build, never amd/src.
     *
     * @return void
     */
    public function test_the_committed_builds_were_made_from_the_committed_sources(): void {
        foreach (['press', 'chiprow'] as $module) {
            $map = json_decode($this->source("amd/build/local/{$module}.min.js.map"), true);
            $this->assertIsArray($map, 'The source map is not readable JSON.');
            $this->assertSame($this->source("amd/src/local/{$module}.js"), (string) ($map['sourcesContent'][0] ?? ''), $module);
        }
    }
}
