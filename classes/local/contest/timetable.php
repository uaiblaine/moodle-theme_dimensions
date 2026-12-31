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

/**
 * Every stage with its dates, which of them are open, and what a changed one said before.
 *
 * Every value is plain: the template escapes once.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class timetable {
    /** @var string Component name, for strings. */
    private const COMPONENT = 'theme_dimensions';

    /**
     * Takes the board.
     *
     * @param board $board What the activity says.
     */
    public function __construct(
        /** @var board What the activity says. */
        private readonly board $board,
    ) {
    }

    /**
     * The section, or null for a selection with no stage.
     *
     * @return array|null
     */
    public function export(): ?array {
        $schedule = $this->board->data['schedule'];
        if (!$schedule['stages']) {
            return null;
        }
        // The dates of a selection that is suspended or cancelled do not hold: none of its stages is open.
        $isrunning = !$this->board->is_stopped();
        $nowid = $schedule['now']['id'] ?? null;
        return [
            'zone' => $schedule['zone'],
            'stages' => array_map(fn(array $stage): array => [
                'name' => $stage['name'],
                'dates' => self::dates($stage),
                'isover' => $this->board->has_ended($stage),
                'isopen' => $isrunning && $stage['moment'] === 'open',
                'isnow' => $isrunning && $stage['id'] === $nowid,
                'word' => $isrunning && $stage['moment'] === 'open' ? $this->word($stage) : null,
                'before' => $this->before($stage),
            ], $schedule['stages']),
        ];
    }

    /**
     * The dates of a stage, or what is said of one that has none.
     *
     * @param array $stage The stage.
     * @return string
     */
    public static function dates(array $stage): string {
        $dates = when::period($stage['timestart'], $stage['timeend']);
        return match (true) {
            $dates !== '' => $dates,
            // A method with no limits is open, or would be if it were on.
            $stage['moment'] === 'open' || $stage['moment'] === 'paused' => get_string('contest_noend', self::COMPONENT),
            default => get_string('contest_undated', self::COMPONENT),
        };
    }

    /**
     * The word of a stage that is open.
     *
     * @param array $stage The stage.
     * @return string
     */
    private function word(array $stage): string {
        return $stage['timestart'] && $stage['timeend'] && when::is_same_day($stage['timestart'], $stage['timeend'])
            ? get_string('contest_today', self::COMPONENT) : get_string('contest_ongoing', self::COMPONENT);
    }

    /**
     * The last dates a stage had before these, with the notice that changed them while it is live.
     *
     * @param array $stage The stage.
     * @return array|null
     */
    private function before(array $stage): ?array {
        $previous = $stage['previous'][0] ?? null;
        $dates = $previous ? when::period($previous['timestart'], $previous['timeend']) : '';
        if ($dates === '' || $dates === self::dates($stage)) {
            return null;
        }
        $notice = $previous['iswithdrawn'] || $this->is_withdrawn($previous['notice']) ? null : $previous['notice'];
        return [
            'text' => $notice ? get_string('contest_beforeby', self::COMPONENT, $dates)
                : get_string('contest_before', self::COMPONENT, $dates),
            'notice' => $notice,
        ];
    }

    /**
     * Whether the notice of a link is one the board says was withdrawn.
     *
     * @param array|null $link The link.
     * @return bool
     */
    private function is_withdrawn(?array $link): bool {
        foreach ($this->board->data['notices'] as $notice) {
            if ($link !== null && $notice['url'] === $link['url']) {
                return $notice['withdrawn'] !== null;
            }
        }
        return false;
    }
}
