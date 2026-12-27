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
 * Theme Dimensions - The dates of a selection's page, in the site's time zone
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

/**
 * How the page of a selection prints a moment: in the site's time zone, whoever reads and wherever they are.
 *
 * A deadline is the same instant for everybody, and an official notice names it in one zone. The zone's name is written by the
 * page, once where the first hour is and once above the schedule.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class when {
    /** @var string Component name, for strings. */
    private const COMPONENT = 'theme_dimensions';

    /**
     * The site's time zone.
     *
     * @return string
     */
    public static function zone(): string {
        return \core_date::get_server_timezone();
    }

    /**
     * The day of a moment.
     *
     * @param int $time The moment.
     * @return string
     */
    public static function day(int $time): string {
        return self::text($time, get_string('contest_fmtday', self::COMPONENT));
    }

    /**
     * A moment in a sentence, with its hour.
     *
     * @param int $time The moment.
     * @return string
     */
    public static function moment(int $time): string {
        return get_string('contest_dayattime', self::COMPONENT, ['day' => self::day($time), 'time' => self::hour($time)]);
    }

    /**
     * A moment by itself, beside what happened then.
     *
     * @param int $time The moment.
     * @return string
     */
    public static function stamp(int $time): string {
        return get_string('contest_daytime', self::COMPONENT, ['day' => self::day($time), 'time' => self::hour($time)]);
    }

    /**
     * When something begins: the hour is said unless it is the first of the day.
     *
     * @param int $time The moment.
     * @return string
     */
    public static function opening(int $time): string {
        return self::text($time, '%H:%M') === '00:00' ? self::day($time) : self::moment($time);
    }

    /**
     * When something ends: the hour is said unless it is the last minute of the day.
     *
     * @param int $time The moment.
     * @return string
     */
    public static function closing(int $time): string {
        return self::text($time, '%H:%M') === '23:59' ? self::day($time) : self::moment($time);
    }

    /**
     * A deadline in as few words as a phone's bar has room for.
     *
     * @param int $time The moment.
     * @return string
     */
    public static function short_deadline(int $time): string {
        return get_string('contest_dayattime', self::COMPONENT, [
            'day' => self::text($time, get_string('contest_fmtdayshort', self::COMPONENT)), 'time' => self::hour($time),
        ]);
    }

    /**
     * The dates of a stage.
     *
     * @param int $start When it begins, 0 for no date.
     * @param int $end When it ends, 0 for no date.
     * @return string Blank with neither.
     */
    public static function period(int $start, int $end): string {
        if (!$start || !$end) {
            return match (true) {
                (bool) $start => get_string('contest_from', self::COMPONENT, self::opening($start)),
                (bool) $end => get_string('contest_until', self::COMPONENT, self::closing($end)),
                default => '',
            };
        }
        $first = self::opening($start);
        $last = self::closing($end);
        if (self::is_same_day($start, $end)) {
            if ($first === $last) {
                return $first;
            }
            return get_string('contest_hours', self::COMPONENT, [
                'day' => self::day($start), 'start' => self::hour($start), 'end' => self::hour($end),
            ]);
        }
        if ($first === self::day($start) && self::text($start, '%Y') === self::text($end, '%Y')) {
            $first = self::text($start, get_string('contest_fmtdayshort', self::COMPONENT));
        }
        return get_string('contest_range', self::COMPONENT, ['start' => $first, 'end' => $last]);
    }

    /**
     * Whether what {@see self::period()} prints of these dates has an hour, which is said in some time zone.
     *
     * @param int $start When it begins, 0 for no date.
     * @param int $end When it ends, 0 for no date.
     * @return bool
     */
    public static function has_hour(int $start, int $end): bool {
        return ($start && self::opening($start) !== self::day($start)) || ($end && self::closing($end) !== self::day($end));
    }

    /**
     * Whether two moments are on one day of the site's calendar.
     *
     * @param int $one A moment.
     * @param int $other Another.
     * @return bool
     */
    public static function is_same_day(int $one, int $other): bool {
        return usergetmidnight($one, self::zone()) === usergetmidnight($other, self::zone());
    }

    /**
     * How many midnights of the site's calendar are between now and a moment to come.
     *
     * @param int $time The moment.
     * @param int $now The present moment.
     * @return int 0 when it is today.
     */
    public static function days_to(int $time, int $now): int {
        // Rounded, because a day on which the clocks change is not of 24 hours.
        return (int) round((usergetmidnight($time, self::zone()) - usergetmidnight($now, self::zone())) / DAYSECS);
    }

    /**
     * The hour of a moment.
     *
     * @param int $time The moment.
     * @return string
     */
    private static function hour(int $time): string {
        return self::text($time, get_string('contest_fmthour', self::COMPONENT));
    }

    /**
     * A moment in the site's time zone, its day with two digits.
     *
     * @param int $time The moment.
     * @param string $format How to print it.
     * @return string
     */
    private static function text(int $time, string $format): string {
        return userdate($time, $format, self::zone(), false);
    }
}
