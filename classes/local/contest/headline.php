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
 * Theme Dimensions - What the banner of a selection says
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

/**
 * The block below the name of the selection: how it stands, today's result, or the stage that matters now.
 *
 * It reads the board, the same for everybody. What this person can do is on the card.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class headline {
    /** @var string Component name, for strings. */
    private const COMPONENT = 'theme_dimensions';

    /** @var string The id of the schedule on the page. */
    public const SCHEDULE_ID = 'dimensions-contest-schedule';

    /** @var string The id of the notice in the highlight on the page. */
    public const HIGHLIGHT_ID = 'dimensions-contest-highlight';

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
     * The block, in the plain spelling: the template escapes once.
     *
     * @return array|null What is above the title, the title, the chip beside it, the lines below it, the notice that says it,
     *     the button and the link; each null when there is none. Null when there is nothing to say.
     */
    public function export(): ?array {
        $said = $this->situation() ?? $this->result() ?? $this->open() ?? $this->next() ?? $this->unsettled() ?? $this->over();
        return $said === null ? null : $said + [
            'kicker' => null, 'chip' => null, 'lines' => [], 'notice' => null, 'action' => null, 'more' => null,
        ];
    }

    /**
     * That the selection is suspended or cancelled, since when and by which notice.
     *
     * @return array|null
     */
    private function situation(): ?array {
        if (!$this->board->is_stopped()) {
            return null;
        }
        $situation = $this->board->data['situation'];
        $issuspended = $this->board->is_suspended();
        return [
            'title' => $issuspended
                ? get_string('contest_suspended', self::COMPONENT) : get_string('contest_cancelled', self::COMPONENT),
            'kicker' => $situation['since']
                ? get_string('contest_since', self::COMPONENT, when::day($situation['since']['time'])) : null,
            'lines' => $issuspended && $this->board->stages() ? [get_string('contest_datesdonothold', self::COMPONENT)] : [],
            'notice' => $situation['notice'],
        ];
    }

    /**
     * The result published today, where no registration is open.
     *
     * @return array|null
     */
    private function result(): ?array {
        $result = $this->board->leading_result();
        if (!$result) {
            return null;
        }
        $files = $result['documents'];
        return [
            'kicker' => get_string('contest_publishedtoday', self::COMPONENT),
            'title' => $result['title'],
            'lines' => [$this->with_zone(when::moment($result['published']['time']))],
            'action' => [
                'label' => get_string('contest_openresult', self::COMPONENT),
                'url' => match (count($files)) {
                    0 => $result['url'],
                    1 => $files[0]['url'],
                    default => '#' . self::HIGHLIGHT_ID,
                },
            ],
            'more' => $this->board->stages() ? $this->to_schedule(get_string('contest_seeschedule', self::COMPONENT)) : null,
        ];
    }

    /**
     * The stage that is open, its deadline, the others that are open and what comes after.
     *
     * @return array|null
     */
    private function open(): ?array {
        $schedule = $this->board->data['schedule'];
        $stage = $schedule['now'];
        if (!$stage) {
            return null;
        }
        $end = $stage['timeend'];
        $lines = [$end
            ? get_string('contest_until', self::COMPONENT, $this->with_zone(when::moment($end)))
            : get_string('contest_noend', self::COMPONENT)];
        $before = $stage['previous'][0]['timeend'] ?? 0;
        if ($before && $before !== $end) {
            $lines[] = get_string('contest_previousdeadline', self::COMPONENT, when::closing($before));
        }
        $also = array_map(fn(array $other): string => $other['timeend']
            ? get_string('contest_stageuntil', self::COMPONENT, [
                'stage' => $other['name'], 'date' => when::closing($other['timeend']),
            ])
            : $other['name'], $schedule['alsoopen']);
        if ($also) {
            $lines[] = get_string('contest_alsoopen', self::COMPONENT, implode('; ', $also));
        }
        $after = $this->first('coming');
        return [
            'kicker' => get_string('contest_now', self::COMPONENT),
            'title' => $stage['name'],
            'chip' => $end ? $this->days_left($stage) : null,
            'lines' => $lines,
            'more' => $after ? $this->to_schedule($this->after($after)) : null,
        ];
    }

    /**
     * The stage to come.
     *
     * @return array|null
     */
    private function next(): ?array {
        $stage = $this->board->data['schedule']['next'];
        return $stage ? $this->told($stage, get_string('contest_next', self::COMPONENT)) : null;
    }

    /**
     * A stage nobody can say is open or over: one with no date, or else one whose method is switched off before its end.
     *
     * @return array|null
     */
    private function unsettled(): ?array {
        $undated = $this->first('undated');
        if ($undated) {
            return $this->told($undated, get_string('contest_stage', self::COMPONENT));
        }
        foreach ($this->board->stages() as $stage) {
            if ($stage['moment'] === 'paused' && !$this->board->has_ended($stage)) {
                return $this->told($stage, get_string('contest_stage', self::COMPONENT));
            }
        }
        return null;
    }

    /**
     * That every stage has ended.
     *
     * @return array|null
     */
    private function over(): ?array {
        if (!$this->board->stages()) {
            return null;
        }
        return [
            'title' => get_string('contest_over', self::COMPONENT),
            'lines' => [$this->board->data['isforvisitors']
                ? get_string('contest_publicrecord', self::COMPONENT) : get_string('contest_record', self::COMPONENT)],
        ];
    }

    /**
     * A stage with its dates, or that they are to be set.
     *
     * @param array $stage The stage.
     * @param string $kicker What it is.
     * @return array
     */
    private function told(array $stage, string $kicker): array {
        $dates = when::period($stage['timestart'], $stage['timeend']);
        if ($dates !== '' && when::has_hour($stage['timestart'], $stage['timeend'])) {
            $dates = $this->with_zone($dates);
        }
        return [
            'kicker' => $kicker,
            'title' => $stage['name'],
            'lines' => [$dates !== '' ? $dates : get_string('contest_undated', self::COMPONENT)],
        ];
    }

    /**
     * How long a stage that is open still has.
     *
     * @param array $stage The stage, which has an end.
     * @return string
     */
    private function days_left(array $stage): string {
        $days = when::days_to($stage['timeend'], $this->board->now);
        return match (true) {
            $days > 1 => get_string('contest_daysleft', self::COMPONENT, $days),
            $days === 1 => get_string('contest_dayleft', self::COMPONENT),
            $stage['timestart'] && when::is_same_day($stage['timestart'], $stage['timeend'])
                => get_string('contest_today', self::COMPONENT),
            default => get_string('contest_lastday', self::COMPONENT),
        };
    }

    /**
     * What comes after the stage that is open.
     *
     * @param array $stage The first stage to come.
     * @return string
     */
    private function after(array $stage): string {
        $a = ['stage' => $stage['name'], 'date' => when::day($stage['timestart'])];
        return $stage['timeend'] && when::is_same_day($stage['timestart'], $stage['timeend'])
            ? get_string('contest_afteron', self::COMPONENT, $a) : get_string('contest_afterfrom', self::COMPONENT, $a);
    }

    /**
     * The first stage of a kind, in the order of the schedule.
     *
     * @param string $moment What the activity says of it.
     * @return array|null
     */
    private function first(string $moment): ?array {
        foreach ($this->board->stages() as $stage) {
            if ($stage['moment'] === $moment) {
                return $stage;
            }
        }
        return null;
    }

    /**
     * A link to the schedule.
     *
     * @param string $label Its words.
     * @return array
     */
    private function to_schedule(string $label): array {
        return ['label' => $label, 'url' => '#' . self::SCHEDULE_ID];
    }

    /**
     * A moment with the name of the zone it is said in.
     *
     * @param string $moment The moment.
     * @return string
     */
    private function with_zone(string $moment): string {
        return get_string('contest_withzone', self::COMPONENT, [
            'time' => $moment, 'zone' => $this->board->data['schedule']['zone'],
        ]);
    }
}
