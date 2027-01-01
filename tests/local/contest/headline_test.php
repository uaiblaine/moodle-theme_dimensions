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
 * Theme Dimensions - What the banner of a selection says, state by state
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/board_fixture.php');

/**
 * The first line of the list that holds is what the banner says, in the site's time zone.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(headline::class)]
#[CoversClass(board::class)]
#[CoversClass(when::class)]
final class headline_test extends \advanced_testcase {
    use board_fixture;

    /** @var array The link to the schedule. */
    private const SEE = ['label' => 'See the schedule', 'url' => '#dimensions-contest-schedule'];

    /**
     * What the banner says, without the keys that are empty.
     *
     * @param board $board The board.
     * @return array|null
     */
    private function said(board $board): ?array {
        $said = (new headline($board))->export();
        return $said === null ? null : array_filter($said);
    }

    /**
     * A selection with nothing to say has no block.
     */
    public function test_nothing_to_say(): void {
        $this->assertNull($this->said($this->board()));
        $this->assertNotNull($this->said($this->board([self::stage('Test', 'undated', null, null)])));
    }

    /**
     * Suspended or cancelled comes before everything else.
     */
    public function test_a_selection_that_does_not_go_on(): void {
        $stages = [self::stage('Registration', 'open', '2026-11-16', '2026-12-12 23:59', ['enrolid' => 7])];
        $notice = ['name' => 'Announcement no. 4: Suspension', 'url' => 'https://example.com/notice/4'];
        $more = ['notices' => [self::notice(5, 'result', '2026-11-23 09:00')]];
        $by = ['notice' => $notice, 'since' => self::told('2026-11-20 09:00')];
        $this->assertSame([
            'title' => 'Selection suspended',
            'kicker' => 'Since 20 November 2026',
            'lines' => ['The dates of the schedule do not hold until a new notice.'],
            'notice' => $notice,
        ], $this->said($this->board($stages, ['situation' => ['state' => 'suspended'] + $by] + $more)));
        $this->assertSame(
            ['title' => 'Selection cancelled', 'kicker' => 'Since 20 November 2026', 'notice' => $notice],
            $this->said($this->board($stages, ['situation' => ['state' => 'cancelled'] + $by] + $more))
        );
        // Its notice withdrawn, and with no stage whose dates would not hold.
        $this->assertSame(['title' => 'Selection suspended'], $this->said($this->board([], ['situation' => 'suspended'])));
        // The control: the same board going on.
        $this->assertSame('Registration', $this->said($this->board($stages, $more))['title']);
    }

    /**
     * Today's result, and where its button leads.
     *
     * @param array $documents Its files.
     * @param string $url Where the button leads.
     */
    #[DataProvider('results')]
    public function test_a_result_published_today(array $documents, string $url): void {
        $result = self::notice(9, 'result', '2026-11-23 09:00', ['documents' => $documents]);
        $this->assertSame([
            'kicker' => 'Published today',
            'title' => 'Title 9',
            'lines' => ['23 November 2026, at 09:00 (the zone)'],
            'action' => ['label' => 'Open the result', 'url' => $url],
            'more' => self::SEE,
        ], $this->said($this->board([self::stage('Test', 'over', '2026-11-01', '2026-11-02')], ['notices' => [$result]])));
        // With no schedule there is nowhere to see it.
        $this->assertArrayNotHasKey('more', $this->said($this->board([], ['notices' => [$result]])));
    }

    /**
     * Results by their files.
     *
     * @return array
     */
    public static function results(): array {
        return [
            'one file' => [[self::file('one.pdf', true)], 'https://example.com/file/one.pdf'],
            'several' => [[self::file('one.pdf', true), self::file('two.pdf')], '#dimensions-contest-highlight'],
            'none' => [[], 'https://example.com/notice/9'],
        ];
    }

    /**
     * Which result leads: live, the newest, of today by the site's calendar, and only when nobody may be registering.
     */
    public function test_which_result_leads(): void {
        $kicker = fn(array $stages, array $notices): ?string
            => $this->said($this->board($stages, ['notices' => $notices]))['kicker'] ?? null;
        $title = fn(array $notices): string => $this->said($this->board([], ['notices' => $notices]))['title'];
        $result = self::notice(9, 'result', '2026-11-23 09:00');
        $bound = self::stage('Registration', 'open', '2026-11-16', '2026-12-12 23:59', ['enrolid' => 7]);
        $free = self::stage('Appeals', 'open', '2026-11-16', '2026-12-12 23:59');

        $this->assertSame('Published today', $kicker([$free], [$result]));
        $this->assertSame('Now', $kicker([$bound], [$result]), 'Registration is open: its deadline comes first.');
        $this->assertSame('Now', $kicker([$free, $bound], [$result]), 'Any of the stages that are open.');
        $closed = ['moment' => 'over'] + $bound;
        $this->assertSame('Published today', $kicker([$closed], [$result]));

        $withdrawn = ['withdrawn' => self::told('2026-11-23 10:00') + ['reason' => 'By mistake']] + $result;
        $this->assertSame('Now', $kicker([$free], [$withdrawn]));
        $this->assertSame('Now', $kicker([$free], [self::notice(8, 'announcement', '2026-11-23 09:00')]));
        $older = self::notice(7, 'result', '2026-11-23 08:00');
        $this->assertSame('Title 9', $title([self::notice(10, 'summons', '2026-11-23 11:00'), $result, $older]));
        $this->assertSame('Title 7', $title([$withdrawn, $older]));

        // The first and the last minute of the site's day are other days for the reader, who is in Tokyo.
        $this->assertSame('Published today', $kicker([$free], [self::notice(9, 'result', '2026-11-23 00:00')]));
        $this->assertSame('Now', $kicker([$free], [self::notice(9, 'result', '2026-11-22 23:59')]));
    }

    /**
     * The stage that is open: its deadline, what it was before, the others and what comes after.
     */
    public function test_a_stage_that_is_open(): void {
        $previous = ['timestart' => 0, 'timeend' => self::at('2026-12-05 23:59'), 'dates' => '', 'until' => [],
            'iswithdrawn' => false, 'notice' => null];
        $stages = [
            self::stage('Fee exemption', 'open', '2026-11-16', '2026-11-27 23:59'),
            self::stage('Registration', 'open', '2026-11-16', '2026-12-12 23:59', ['enrolid' => 7, 'previous' => [$previous]]),
            self::stage('Interviews', 'open', '2026-11-16', null, ['enrolid' => 0]),
            self::stage('Confirmation', 'coming', '2026-12-18', '2026-12-18 23:59'),
            self::stage('Test', 'coming', '2027-01-24', '2027-01-24 23:59'),
        ];
        $this->assertSame([
            'kicker' => 'Now',
            'title' => 'Registration',
            'chip' => '19 days left',
            'lines' => [
                'Until 12 December 2026, at 23:59 (the zone)',
                'The previous deadline was 05 December 2026',
                'Also open: Fee exemption, until 27 November 2026; Interviews',
            ],
            'more' => ['label' => 'Then: Confirmation, on 18 December 2026'] + self::SEE,
        ], $this->said($this->board($stages)));

        // A change of the start alone is no change of the deadline.
        $stages = [['previous' => [['timeend' => $stages[1]['timeend']] + $previous]] + $stages[1]];
        $this->assertSame(['Until 12 December 2026, at 23:59 (the zone)'], $this->said($this->board($stages))['lines']);
        $stages[] = self::stage('Analysis', 'coming', '2026-12-19', '2026-12-23 23:59');
        $this->assertSame('Then: Analysis, from 19 December 2026', $this->said($this->board($stages))['more']['label']);
        $noend = $this->said($this->board([self::stage('Registration', 'open', '2026-11-16', null, ['enrolid' => 7])]));
        $this->assertSame(['kicker' => 'Now', 'title' => 'Registration', 'lines' => ['No end date']], $noend);
    }

    /**
     * How long it still has, by the site's calendar.
     *
     * @param string $start When the stage began.
     * @param string $end When it ends.
     * @param string $chip What is said.
     */
    #[DataProvider('ends')]
    public function test_the_days_left(string $start, string $end, string $chip): void {
        $this->assertSame($chip, $this->said($this->board([self::stage('Registration', 'open', $start, $end)]))['chip']);
    }

    /**
     * Ends of a stage, seen at noon of 23 November.
     *
     * @return array
     */
    public static function ends(): array {
        return [
            'in two days' => ['2026-11-01', '2026-11-25 00:01', '2 days left'],
            'tomorrow, at its first minute' => ['2026-11-01', '2026-11-24 00:00', '1 day left'],
            'today' => ['2026-11-01', '2026-11-23 23:59', 'Last day'],
            'a stage of one day' => ['2026-11-23', '2026-11-23 23:59', 'Today'],
        ];
    }

    /**
     * With no stage open: the next one, one that is not settled, or that all is over.
     *
     * @param array $stages The stages.
     * @param array $said What the banner says.
     */
    #[DataProvider('others')]
    public function test_no_stage_open(array $stages, array $said): void {
        $this->assertSame($said, $this->said($this->board($stages)));
    }

    /**
     * Schedules with no stage open.
     *
     * @return array
     */
    public static function others(): array {
        $over = self::stage('Registration', 'over', '2026-10-01', '2026-10-30 23:59', ['enrolid' => 7]);
        $off = fn(?string $start, ?string $end): array => self::stage('Registration', 'paused', $start, $end, ['enrolid' => 7]);
        $undated = self::stage('Final result', 'undated', null, null);
        $done = ['title' => 'Selection finished', 'lines' => ['This page stays here as the public record of the selection.']];
        $stage = fn(string $title, string $dates, string $kicker = 'Stage'): array
            => ['kicker' => $kicker, 'title' => $title, 'lines' => [$dates]];
        return [
            'one to come' => [
                [$over, $undated, self::stage('Test', 'coming', '2027-01-24', '2027-01-24 23:59')],
                $stage('Test', '24 January 2027', 'Next stage'),
            ],
            'one to come, with its hours' => [
                [self::stage('Test', 'coming', '2027-01-24 13:00', '2027-01-24 18:00')],
                $stage('Test', '24 January 2027, from 13:00 to 18:00 (the zone)', 'Next stage'),
            ],
            'one with no date' => [[$over, $undated], $stage('Final result', 'Date to be set')],
            'one with a start alone' => [
                [self::stage('Hearing', 'undated', '2026-11-01', null)], $stage('Hearing', 'From 01 November 2026'),
            ],
            'one with no date before one whose method is off' => [
                [$off('2026-11-01', '2026-12-31 23:59'), $undated], $stage('Final result', 'Date to be set'),
            ],
            'a method switched off before its end' => [
                [$over, $off('2026-11-01', '2026-12-31 23:59')], $stage('Registration', '01 November to 31 December 2026'),
            ],
            'a method with no limits, switched off, as the schedule says it' => [
                [$over, $off(null, null)], $stage('Registration', 'No end date'),
            ],
            'all over' => [[$over], $done],
            'a method switched off after its end' => [[$off('2026-10-01', '2026-10-30 23:59')], $done],
        ];
    }

    /**
     * The record of an internal selection is no public one.
     */
    public function test_the_record_of_an_internal_selection(): void {
        $over = [self::stage('Registration', 'over', '2026-10-01', '2026-10-30 23:59')];
        $lines = $this->said($this->board($over, ['isforvisitors' => false]))['lines'];
        $this->assertSame(['This page stays here as the record of the selection.'], $lines);
    }
}
