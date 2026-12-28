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
 * Theme Dimensions - The schedule of a selection's page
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
 * Every stage with its dates in the site's zone, the word of the open ones and what a changed one said before.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(timetable::class)]
#[CoversClass(when::class)]
final class timetable_test extends \advanced_testcase {
    use board_fixture;

    /**
     * What the schedule says of its stages.
     *
     * @param array $stages The stages.
     * @param array $more Other keys of the board.
     * @return array
     */
    private function said(array $stages, array $more = []): array {
        return (new timetable($this->board($stages, $more)))->export()['stages'];
    }

    /**
     * Which stages are over, open and the one now; none is open while the selection does not go on.
     */
    public function test_where_each_stage_stands(): void {
        $stages = [
            self::stage('Notice', 'over', '2026-11-03', '2026-11-03 23:59'),
            self::stage('Exemption', 'open', '2026-11-16', '2026-11-27 23:59'),
            self::stage('Registration', 'open', '2026-11-16', '2026-12-12 23:59', ['enrolid' => 7]),
            self::stage('Hearing', 'open', '2026-11-23', '2026-11-23 23:59'),
            self::stage('Old round', 'paused', '2026-10-01', '2026-10-30 23:59', ['enrolid' => 8]),
            self::stage('Test', 'coming', '2027-01-24', '2027-01-24 23:59'),
        ];
        $shape = fn(array $said): array => array_map(fn(array $row): string => implode(' ', array_filter([
            $row['isover'] ? 'over' : '', $row['isopen'] ? 'open' : '', $row['isnow'] ? 'now' : '', (string) $row['word'],
        ])), array_column($said, null, 'name'));
        $this->assertSame([
            'Notice' => 'over',
            'Exemption' => 'open Going on',
            'Registration' => 'open now Going on',
            'Hearing' => 'open Today',
            'Old round' => 'over',
            'Test' => '',
        ], $shape($this->said($stages)));
        foreach (['suspended', 'cancelled'] as $situation) {
            $this->assertSame(
                ['Notice' => 'over', 'Exemption' => '', 'Registration' => '', 'Hearing' => '', 'Old round' => 'over', 'Test' => ''],
                $shape($this->said($stages, ['situation' => $situation]))
            );
        }
        $this->assertNull((new timetable($this->board()))->export());
    }

    /**
     * The dates are printed from the moments, in the site's zone, for a reader in Tokyo.
     *
     * @param string $moment What the activity says of the stage.
     * @param string|null $start When it begins.
     * @param string|null $end When it ends.
     * @param string $dates What is printed.
     */
    #[DataProvider('periods')]
    public function test_the_dates(string $moment, ?string $start, ?string $end, string $dates): void {
        $this->assertSame($dates, $this->said([self::stage('Stage', $moment, $start, $end)])[0]['dates']);
    }

    /**
     * Dates of a stage.
     *
     * @return array
     */
    public static function periods(): array {
        return [
            'a day' => ['coming', '2027-01-24', '2027-01-24 23:59', '24 January 2027'],
            'hours of a day' => ['coming', '2027-01-24 13:00', '2027-01-24 18:00', '24 January 2027, from 13:00 to 18:00'],
            'days of a year' => ['open', '2026-11-16', '2026-12-12 23:59', '16 November to 12 December 2026'],
            'across two years' => ['coming', '2026-12-20', '2027-01-10 23:59', '20 December 2026 to 10 January 2027'],
            'with an hour at the end' => ['open', '2026-11-16', '2026-12-12 18:00', '16 November to 12 December 2026, at 18:00'],
            'with an hour at the start' => [
                'open', '2026-11-16 10:00', '2026-12-12 23:59', '16 November 2026, at 10:00 to 12 December 2026',
            ],
            'an end alone' => ['open', null, '2026-12-12 23:59', 'Until 12 December 2026'],
            'a start alone' => ['undated', '2026-11-16', null, 'From 16 November 2026'],
            'no date' => ['undated', null, null, 'Date to be set'],
            'a method with no limits' => ['open', null, null, 'No end date'],
            'the same, switched off' => ['paused', null, null, 'No end date'],
        ];
    }

    /**
     * Below a changed stage, the last dates it had, and only what is still true of who changed them.
     */
    public function test_what_a_stage_said_before(): void {
        $link = ['name' => 'Amendment no. 2, 20 November 2026', 'url' => 'https://example.com/notice/2'];
        $before = fn(array $previous): array => $previous + [
            'timestart' => self::at('2027-01-17'), 'timeend' => self::at('2027-01-17 23:59'),
            'dates' => '', 'until' => [], 'iswithdrawn' => false, 'notice' => $link,
        ];
        $older = $before(['timestart' => self::at('2027-01-10'), 'timeend' => self::at('2027-01-10 23:59')]);
        $said = fn(array $previous, array $more = []): ?array => $this->said([
            self::stage('Test', 'coming', '2027-01-24', '2027-01-24 23:59', ['previous' => $previous]),
        ], $more)[0]['before'];
        $alone = ['text' => 'Before: 17 January 2027.', 'notice' => null];

        $this->assertSame(
            ['text' => 'Before: 17 January 2027, changed by', 'notice' => $link],
            $said([$before([]), $older]),
            'The last ones, not the first.'
        );
        $this->assertSame($alone, $said([$before(['notice' => null])]));
        $this->assertSame($alone, $said([$before(['iswithdrawn' => true])]), 'It was taken back: that notice changed nothing.');
        $withdrawn = self::notice(2, 'amendment', '2026-11-20', ['withdrawn' => self::told('2026-11-21') + ['reason' => '']]);
        $this->assertSame($alone, $said([$before([])], ['notices' => [$withdrawn]]));
        $this->assertNull($said([]));
        $this->assertNull($said([$before(['timestart' => 0, 'timeend' => 0])]), 'It had no date before.');
        $this->assertNull($said([$before(['timestart' => self::at('2027-01-24'), 'timeend' => self::at('2027-01-24 23:59')])]));
    }
}
