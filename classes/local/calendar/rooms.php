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
 * Theme Dimensions - The calendar's rooms: activities whose event marks a room opening.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

/**
 * The modules whose calendar event is a room's opening with no duration, and where each keeps its window.
 *
 * BigBlueButton writes one event at `openingtime` with no duration and none for `closingtime`; Jitsi one at `timeopen`
 * and none for `timeclose` (docs/calendar/channels/STUDY.md, section 13.1). The table below is the one place that knows
 * it: {@see source\core_events} reads a room's end through it, and {@see \theme_dimensions\external\get_guide_room}
 * answers only for its modules. A module's table is read only where it exists (mod_jitsi is a third-party plugin), and
 * only its id and its two time columns are ever selected: a room's secrets (BigBlueButton's moderator and viewer
 * passwords, Jitsi's tokens) never leave the database through this class.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rooms {
    /**
     * @var array[] Module name => [its instance table, the column of its opening, the column of its closing, the event type
     *     of its opening]. The event type tells the opening from the module's other events (BigBlueButton's completion
     *     expected date has no duration either).
     */
    public const MODULES = [
        'bigbluebuttonbn' => ['bigbluebuttonbn', 'openingtime', 'closingtime', 'meeting_start'],
        'jitsi' => ['jitsi', 'timeopen', 'timeclose', 'open'],
    ];

    /** @var int The longest window drawn as a session, in seconds: a longer one is a room left open, a point. */
    public const SESSION_MAX = 43200;

    /** @var bool[] Module name => whether its table exists, for the request. */
    private static array $tables = [];

    /**
     * Whether a module is a room module.
     *
     * @param string $modname The module's name.
     * @return bool
     */
    public static function is_room(string $modname): bool {
        return isset(self::MODULES[$modname]);
    }

    /**
     * Whether an event of a module is that room module's opening.
     *
     * @param string $modname The module's name.
     * @param string $eventtype The event's type.
     * @return bool
     */
    public static function is_opening(string $modname, string $eventtype): bool {
        return self::is_room($modname) && self::MODULES[$modname][3] === $eventtype;
    }

    /**
     * Whether a room module's table can be read on this site, asked once per request and module.
     *
     * @param string $modname The module's name.
     * @return bool False for a module outside {@see MODULES} and for one whose table does not exist.
     */
    public static function readable(string $modname): bool {
        global $DB;

        if (!self::is_room($modname)) {
            return false;
        }
        if (!isset(self::$tables[$modname])) {
            self::$tables[$modname] = $DB->get_manager()->table_exists(self::MODULES[$modname][0]);
        }
        return self::$tables[$modname];
    }

    /**
     * The opening and the closing of some instances of one room module, in one statement.
     *
     * @param string $modname The module's name.
     * @param int[] $instanceids The instances.
     * @return array Instance id => [opening, closing], each 0 when unset; empty for a module that is not readable.
     */
    public static function windows(string $modname, array $instanceids): array {
        global $DB;

        $instanceids = array_values(array_unique(array_map('intval', $instanceids)));
        if (!$instanceids || !self::readable($modname)) {
            return [];
        }
        [$table, $open, $close] = self::MODULES[$modname];
        [$insql, $params] = $DB->get_in_or_equal($instanceids, SQL_PARAMS_NAMED, 'room');
        $windows = [];
        foreach ($DB->get_records_select($table, "id {$insql}", $params, '', "id, {$open}, {$close}") as $row) {
            $windows[(int) $row->id] = [(int) $row->{$open}, (int) $row->{$close}];
        }
        return $windows;
    }

    /**
     * How long a room opened at a start and closing at an end is drawn: the span when the end is after the start and
     * at most {@see SESSION_MAX} later, else 0 (a point: the room opens).
     *
     * @param int $start The opening, as the event says it.
     * @param int $end The closing, 0 when unset.
     * @return int Seconds.
     */
    public static function span(int $start, int $end): int {
        $span = $end - $start;
        return $end > 0 && $span > 0 && $span <= self::SESSION_MAX ? $span : 0;
    }

    /**
     * The duration of each room opening that has a session's window, one statement per module.
     *
     * @param array $openings Module name => [event id => [instance, opening]], for openings only ({@see is_opening()}).
     * @return int[] Event id => the duration in seconds ({@see span()}), for each opening drawn as a session.
     */
    public static function spans(array $openings): array {
        $spans = [];
        foreach ($openings as $modname => $instances) {
            $windows = self::windows((string) $modname, array_column($instances, 0));
            foreach ($instances as $id => [$instance, $start]) {
                $span = isset($windows[$instance]) ? self::span($start, $windows[$instance][1]) : 0;
                if ($span > 0) {
                    $spans[$id] = $span;
                }
            }
        }
        return $spans;
    }

    /**
     * The sessions still open at an instant they were opened before: what a window starting at that instant holds and
     * core's read of it leaves out, for core reads an event's row and an opening's says no duration.
     *
     * One statement per readable module, over the openings of the {@see SESSION_MAX} before the instant ({event}'s
     * timestart index); {@see span()} decides what is a session. The answer is the whole site's and says nothing of who
     * may see it: the caller reads these events through core, under the viewer's own sets.
     *
     * @param int $instant The instant.
     * @return array Event id => ['courseid' => int, 'timestart' => int].
     */
    public static function carried(int $instant): array {
        global $DB;

        $carried = [];
        foreach (self::MODULES as $modname => [$table, , $close, $eventtype]) {
            if (!self::readable($modname)) {
                continue;
            }
            $rows = $DB->get_records_sql(
                "SELECT e.id, e.courseid, e.timestart, room.{$close} AS closing
                   FROM {event} e
                   JOIN {{$table}} room ON room.id = e.instance
                  WHERE e.modulename = :modname AND e.eventtype = :eventtype AND e.timeduration = 0
                        AND e.timestart > :earliest AND e.timestart < :opened AND room.{$close} > :closed",
                [
                    'modname' => $modname,
                    'eventtype' => $eventtype,
                    'earliest' => $instant - self::SESSION_MAX,
                    'opened' => $instant,
                    'closed' => $instant,
                ]
            );
            foreach ($rows as $row) {
                if (self::span((int) $row->timestart, (int) $row->closing) > 0) {
                    $carried[(int) $row->id] = ['courseid' => (int) $row->courseid, 'timestart' => (int) $row->timestart];
                }
            }
        }
        return $carried;
    }

    /**
     * A room module's windows that are open now: opened, and not closed (no closing reads as no known end).
     *
     * @param string $modname The room module ({@see MODULES}).
     * @param \cm_info[] $cms The course modules.
     * @param int $now The instant.
     * @return array Cmid => [start, end].
     */
    public static function open_now(string $modname, array $cms, int $now): array {
        $windows = self::windows($modname, array_map(static fn(\cm_info $cm): int => (int) $cm->instance, $cms));
        $spans = [];
        foreach ($cms as $cm) {
            [$open, $close] = $windows[(int) $cm->instance] ?? [0, 0];
            if ($open > 0 && $open <= $now && ($close === 0 || $now < $close)) {
                $spans[(int) $cm->id] = [$open, $close];
            }
        }
        return $spans;
    }
}
