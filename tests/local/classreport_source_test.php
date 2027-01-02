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
 * Theme Dimensions - Tests for the class competency report's React view, read from its source
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/order_assertions.php');

/**
 * Pins js/esm/src/classreport by reading its sources, as plancards_source_test does for an AMD module: the sweep's
 * only runner is PHPUnit, so the view's guards that no server test reaches are held here. The behaviour itself is the
 * Jest suite's (js/esm/tests/classreport) and the Behat scenario's.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class classreport_source_test extends \basic_testcase {
    use order_assertions;

    /**
     * A source of the view.
     *
     * @param string $name The file, relative to js/esm/src/classreport.
     * @return string
     */
    private function source(string $name): string {
        $path = dirname(__DIR__, 2) . '/js/esm/src/classreport/' . $name;
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }

    /**
     * A rating given in core's dialogue is heard on the shell's root, and it reads the rows and the band again.
     *
     * @return void
     */
    public function test_a_rating_reads_the_rows_and_the_band_again(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertSame(1, substr_count($source, 'addEventListener(RATED, rated)'), 'The view does not listen.');
        $this->assertStringContainsString('removeEventListener(RATED, rated)', $source);
        $this->assertMatchesRegularExpression(
            '~const rated = \(\): void => \{\s*run\(\{\}, true\);\s*\};~',
            $source,
            'The handler reads both regions: the second argument of run() is the band.'
        );
        $this->assertMatchesRegularExpression(
            '~const run = useCallback\(.*?loadRows\(query\.current, readband\);\s*if \(readband\) \{\s*' .
            'loadBand\(query\.current\);~s',
            $source
        );
    }

    /**
     * Only the newest request paints: each answer's number is compared with the newest before anything is written, in
     * the rows and in the band.
     *
     * @return void
     */
    public function test_only_the_newest_answer_is_painted(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertSame(1, preg_match(
            '~getRows\(target\.current, asked, countsowed\.current\)\.then\(async\(answer\) => \{[^}]*await pressThrough\(\);\s*' .
            'if \(seq !== rowsseq\.current\) \{\s*return;\s*\}' .
            '.*?setRows\(failed\.current~s',
            $source
        ), 'The rows are painted without the request number compared first.');
        $this->assertSame(1, preg_match(
            '~getSummary\(target\.current, asked\.search\)\.then\(async\(answer\) => \{[^}]*await pressThrough\(\);\s*' .
            'if \(seq === bandseq\.current\) \{\s*setSummary\(answer\);~',
            $source
        ), 'The band is painted without the request number compared first.');
        $this->assertStringContainsString('const seq = ++rowsseq.current;', $source);
        $this->assertStringContainsString('const seq = ++bandseq.current;', $source);
    }

    /**
     * The Columns items stop at the page's limit, the props' maxcolumns: the bar hands it on, and the view refuses
     * one more column past it.
     *
     * @return void
     */
    public function test_the_columns_stop_at_the_limit(): void {
        $bar = $this->source('Bar.tsx');
        $this->assertStringContainsString('const limit = {least: 1, most: props.maxcolumns - props.elsewhere, note: ', $bar);
        $this->assertStringContainsString('columns={barColumns(props, limit)}', $bar);
        $view = $this->source('ClassReportView.tsx');
        $this->assertMatchesRegularExpression(
            '~if \(on && chosenkeys\.length \+ 1 > props\.maxcolumns\) \{\s*return;\s*\}~',
            $view
        );
        $this->assertStringContainsString('maxcolumns={props.maxcolumns}', $view);
    }

    /**
     * The newest choice wins: a second filter is built on the wanted set, a write waits its turn, a read in flight when a
     * choice is made is dropped, and nothing is read while a write waits.
     *
     * @return void
     */
    public function test_a_second_choice_keeps_the_first(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertStringContainsString('storeFilters(withChoice(wanted.current ?? filters, filter, value))', $source);
        $this->assertStringContainsString('storeFilters(without(wanted.current ?? filters, filter))', $source);
        $this->assertStringContainsString('queued.current === 0 ? write() : queue.current.then(write)', $source);
        $this->assertMatchesRegularExpression('~rowsseq\.current \+= 1;\s*bandseq\.current \+= 1;\s*inTurn\(write\)~', $source);
        $this->assertMatchesRegularExpression(
            '~if \(writes\.current > 0\) \{\s*owed\.current = true;\s*return;\s*\}\s*' .
                'if \(resend\(\)\) \{\s*return;\s*\}\s*loadRows\(~',
            $source,
            'A read waits for the writes, and for the one that failed.'
        );
    }

    /**
     * A choice sends the choice of the other kind that failed again before itself, as every other action does.
     *
     * Changes that must make it fail: a filter or a column written alone, the failed one left for the retry.
     *
     * @return void
     */
    public function test_a_choice_sends_the_failed_one_again_first(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertMatchesRegularExpression(
            '~delete failed\.current\[key\];\s*resend\(\);\s*writeThenRead\(key, write, change\);~',
            $source
        );
        $this->assertStringContainsString('choose(FILTERS, write, {page: 0});', $source);
        $this->assertSame(2, substr_count($source, 'choose(COLUMNS, '));
        $this->assertSame(2, substr_count($source, 'writeThenRead(key, write, change)'), 'Only the choice and its repeat write.');
    }

    /**
     * The report is drawn from what was asked, never from the last answer: the panel's counts stay owed until an answer
     * brings them, a sort turns round the order asked for, and the stored choices' download is held back, its button in its
     * place, while the filters or the columns on show are others.
     *
     * Changes that must make it fail: the counts of a dropped or failed read forgotten; the order read off the answer; the
     * download offered under chips that name other rows, or its button taken out, which moves the ones beside it.
     *
     * @return void
     */
    public function test_the_report_is_drawn_from_what_was_asked(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertStringContainsString('countsowed.current = countsowed.current || facets;', $source);
        $this->assertStringContainsString('getRows(target.current, asked, countsowed.current)', $source);
        $this->assertSame(1, preg_match_all('~if \(answer\.counted\) \{\s*countsowed\.current = false;~', $source));
        $this->assertSame(1, substr_count($source, 'countsowed.current = false;'));
        $this->assertStringContainsString(
            "query.current.sort === key && query.current.direction === 'asc' ? 'desc' : 'asc'",
            $source
        );
        $this->assertMatchesRegularExpression('~sort=\{current\.sort\}\s*direction=\{current\.direction\}~', $source);
        $this->assertStringContainsString('downloadheld={unstored}', $source);
        // Held for either kind of choice not stored, the filters or the columns: Jest holds the behaviour.
        $this->assertStringContainsString('unstoredkinds.current[key] = true;', $source);
        $this->assertMatchesRegularExpression(
            '~if \(newest\.current\[key\] === again\) \{\s*delete unstoredkinds\.current\[key\];~',
            $source
        );
        // Held in its place, and with no link to press: the kit draws the button either way.
        $bar = $this->source('Bar.tsx');
        $this->assertStringContainsString('downloads={props.downloadheld ? [] : downloads}', $bar);
        $this->assertStringContainsString('downloadsHeld={props.downloadheld && downloads.length > 0}', $bar);
    }

    /**
     * An error goes as the next attempt starts, so a second one in a row is announced; a choice not saved is said as such; and
     * the focus of a retry that goes stays in the report.
     *
     * Changes that must make it fail: the line left standing through the retry; one sentence for both failures; the focus left
     * to fall to the page with a retry.
     *
     * @return void
     */
    public function test_a_second_failure_is_announced_and_the_focus_stays(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertMatchesRegularExpression(
            '~length === 0 && !pagePress\(\)\.over\(\)\) \{\s*//[^\n]*\s*setRowserror\(false\);\s*\}\s*getRows\(~',
            $source
        );
        $this->assertMatchesRegularExpression(
            '~if \(!pagePress\(\)\.over\(\)\) \{\s*setBanderror\(false\);\s*\}\s*getSummary\(~',
            $source
        );
        $this->assertStringContainsString('problem={unsaved ? labels.saveerror : labels.loaderror}', $source);
        $this->assertStringContainsString('loaded={rows !== null && !(unread && rows.total === 0)}', $source);
        $parts = dirname(__DIR__, 2) . '/js/esm/src/';
        foreach (['classreport/Band.tsx', 'datareport/Rows.tsx'] as $file) {
            $this->assertMatchesRegularExpression(
                '~region\.current\?\.focus\(\{preventScroll: true\}\);\s*props\.onRetry\(\);~',
                (string) file_get_contents($parts . $file),
                $file
            );
        }
    }

    /**
     * A row keeps its links while the view draws itself again: a cell goes through the component that writes HTML only when
     * it changes, which esm_source_test holds to be the theme's one.
     *
     * Changes that must make it fail: a cell drawn some other way.
     *
     * @return void
     */
    public function test_a_cell_is_written_only_when_it_changes(): void {
        $cells = (string) file_get_contents(dirname(__DIR__, 2) . '/js/esm/src/datareport/cells.tsx');
        $this->assertStringContainsString("import {Html} from '../html';", $cells);
        $this->assertStringContainsString('<Html name={name} title={plain(html)} html={html} />', $cells);
        // Its title is parsed out of the HTML at each key of the search otherwise.
        $this->assertStringContainsString("\nexport const Line = memo(Drawn);\n", $cells);
        $this->assertStringContainsString("import {Line} from '../datareport/cells';", $this->source('cells.tsx'));
        $this->assertSame(2, substr_count($this->source('cells.tsx'), '<Line '), 'The learner, and the fields under it.');
    }

    /**
     * A failure is said before the empty state, which would answer for criteria nobody read, and its retry repeats what
     * failed.
     *
     * @return void
     */
    public function test_a_failure_comes_before_the_empty_state(): void {
        $rows = $this->source('../datareport/Rows.tsx');
        $failure = strpos($rows, 'if (error && (!loaded || total === 0)) {');
        $this->assertNotFalse($failure);
        $this->assert_position_before($failure, strpos($rows, 'if (total === 0) {'));
        $this->assertStringContainsString('failed.current[key] = again;', $this->source('ClassReportView.tsx'));
    }

    /**
     * "Clear all" clears the search whatever becomes of the filters' write: a text waiting for its quiet is dropped, and the
     * list is owed a read without the one in force.
     *
     * Changes that must make it fail: the typed text left to be sent after the clearing; the read left to the write alone,
     * which a failure never makes.
     *
     * @return void
     */
    public function test_clear_all_clears_the_search_on_its_own(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertMatchesRegularExpression(
            '~const typed = [^\n]*\{\s*setSearchtext\(text\);\s*if \(searchtimer\.current !== null\) \{\s*'
                . 'window\.clearTimeout\(searchtimer\.current\);~',
            $source
        );
        $this->assertSame(1, preg_match('~onClearAll=\{\(\) => \{(.*?)\n {20}\}\}~s', $source, $clear));
        $this->assertStringContainsString("typed('');", $clear[1]);
        $this->assertStringContainsString('releaseAll(searched);', $clear[1]);
        $this->assertMatchesRegularExpression('~if \(searched \|\| moved\) \{.*?owed\.current = true;~s', $source);
    }

    /**
     * A failed write stays pending by kind: its choice is kept, only the newest of a kind is sent again, a retry reads
     * nothing while a write waits, and what is sent again carries the widths of now.
     *
     * @return void
     */
    public function test_a_failed_write_stays_pending_by_kind(): void {
        $source = $this->source('ClassReportView.tsx');
        $this->assertStringContainsString('if (newest.current[key] === again) {', $source);
        $this->assertStringContainsString('if (!failed.current[FILTERS]) {', $source);
        $this->assertStringContainsString('failed.current[COLUMNS] ? withColumns(answer, columnsasked.current) : answer', $source);
        $this->assertStringContainsString('columns: next, widths: widthList(widthsnow.current)', $source);
        $this->assertMatchesRegularExpression(
            '~if \(writes\.current > 0\) \{\s*owed\.current = true;\s*return;\s*\}\s*read\(\);~',
            $source
        );
    }
}
