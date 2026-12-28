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
 * Theme Dimensions - What the activity says of a selection, for tests
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

/**
 * Answers of {@see \mod_noticeboard\api::page_board()} made by hand, so that a rule of the page is tested without the activity.
 *
 * {@see \theme_dimensions\local\landing\request_contest_test} compares their keys with the activity's own answer.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait board_fixture {
    /** @var string The site's zone in these tests, which is nobody's default. */
    private const ZONE = 'America/Sao_Paulo';

    /**
     * A moment of the site's calendar.
     *
     * @param string $when As strtotime() reads it.
     * @return int
     */
    private static function at(string $when): int {
        return (new \DateTimeImmutable($when, new \DateTimeZone(self::ZONE)))->getTimestamp();
    }

    /**
     * The present moment of these tests, noon of 23 November 2026, on a site in Brasília read by somebody in Tokyo.
     *
     * @return int
     */
    private function now(): int {
        global $USER;
        $this->resetAfterTest();
        $this->setTimezone(self::ZONE, 'Asia/Tokyo');
        $USER->timezone = 'Asia/Tokyo';
        $this->assertSame('Asia/Tokyo', \core_date::get_user_timezone());
        return self::at('2026-11-23 12:00');
    }

    /**
     * A stage.
     *
     * @param string $name Its name.
     * @param string $moment What the activity says of it.
     * @param string|null $start When it begins.
     * @param string|null $end When it ends.
     * @param array $more Other keys.
     * @return array
     */
    private static function stage(string $name, string $moment, ?string $start, ?string $end, array $more = []): array {
        static $id = 0;
        return $more + [
            'id' => ++$id,
            'name' => $name,
            'enrolid' => 0,
            'moment' => $moment,
            'timestart' => $start === null ? 0 : self::at($start),
            'timeend' => $end === null ? 0 : self::at($end),
            'dates' => 'as the activity prints them',
            'previous' => [],
        ];
    }

    /**
     * A notice.
     *
     * @param int $id Its id.
     * @param string $kind Its kind.
     * @param string $published When it was published.
     * @param array $more Other keys.
     * @return array
     */
    private static function notice(int $id, string $kind, string $published, array $more = []): array {
        return $more + [
            'id' => $id,
            'kind' => $kind,
            'label' => ucfirst($kind) . " no. {$id}",
            'title' => "Title {$id}",
            'summary' => "Summary {$id}",
            'reference' => '',
            'published' => self::told($published),
            'withdrawn' => null,
            'url' => "https://example.com/notice/{$id}",
            'documents' => [],
            'amends' => null,
            'amendments' => [],
            'updatedtext' => null,
        ];
    }

    /**
     * A file.
     *
     * @param string $name Its name.
     * @param bool $ismain Whether it is the main one.
     * @return array
     */
    private static function file(string $name, bool $ismain = false): array {
        return [
            'name' => $name, 'bytes' => 1024, 'size' => '1 KB', 'ismain' => $ismain, 'url' => "https://example.com/file/{$name}",
        ];
    }

    /**
     * A moment as the activity tells it.
     *
     * @param string $when The moment.
     * @return array
     */
    private static function told(string $when): array {
        return ['time' => self::at($when), 'text' => 'as the activity prints it'];
    }

    /**
     * A board. The stage now, the ones open beside it and the next one are picked as the activity picks them.
     *
     * @param array $stages The stages.
     * @param array $more Other keys of the answer; "situation" may be a word.
     * @return board
     */
    private function board(array $stages = [], array $more = []): board {
        $situation = $more['situation'] ?? 'running';
        $situation = is_array($situation) ? $situation : ['state' => $situation];
        $isrunning = $situation['state'] === 'running';
        $of = fn(string $moment): array => array_values(array_filter($stages, fn(array $s): bool => $s['moment'] === $moment));
        $open = $isrunning ? $of('open') : [];
        usort($open, fn(array $one, array $other): int => (int) !$one['enrolid'] <=> (int) !$other['enrolid']);
        return new board([
            'situation' => $situation + ['text' => '', 'notice' => null, 'since' => null],
            'schedule' => [
                'now' => $open[0] ?? null,
                'alsoopen' => array_slice($open, 1),
                'next' => $isrunning && !$open ? $of('coming')[0] ?? null : null,
                'isover' => $isrunning && $stages && count($of('over')) === count($stages),
                'stages' => $stages,
                'zone' => 'the zone',
            ],
        ] + $more + [
            'url' => 'https://example.com/list',
            'isforvisitors' => true,
            'pinned' => null,
            'opening' => null,
            'notices' => [],
            'total' => 0,
            'facts' => [],
            'text' => '',
            'lastchange' => null,
        ], $this->now());
    }
}
