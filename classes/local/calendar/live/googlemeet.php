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
 * Theme Dimensions - The Guide's live evidence of a Google Meet session: the people who pressed "Join"
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar\live;

use theme_dimensions\local\calendar\rooms;

/**
 * Google Meet says nothing of a running conference here: its evidence is who entered the room through the activity,
 * the `\mod_googlemeet\event\room_entered` rows of the standard log store (owner, 2026-12-08: live when somebody entered
 * in the last {@see RECENT} seconds, inside a session's span; the popover says "people entered", never "running").
 *
 * - The session is the one {@see \mod_googlemeet\local\room_entry::current_session()} would log against: a
 *   {googlemeet_events} row whose start is at most {@see EARLY} seconds ahead and whose end is not past (mirrored in one
 *   statement for every room; keep it in step with room_entry::EARLY_WINDOW).
 * - Running is true when somebody entered at or after max(the session's start less EARLY, now less RECENT); false when
 *   nobody entered since the session's start less EARLY (nobody pressed "Join" for this session at all); null between
 *   the two, when people entered earlier in the session and nobody lately: they may still be in the call.
 * - The count is the distinct people who entered in that recent window.
 * - No entry older than rooms::SESSION_MAX + EARLY is read, whatever the session's start, so a read is bounded by the
 *   log's recent rows. In a session longer than SESSION_MAX, people who entered only before that floor read as nobody
 *   entered (idle); such a session raises no alert ({@see \theme_dimensions\local\calendar\live::alerts()} skips a
 *   span longer than SESSION_MAX), so the floor costs the state shown, never a false alert.
 *
 * With the standard log store off, or its table missing, nothing is known.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class googlemeet implements provider {
    /** @var int Somebody who entered this many seconds ago or less makes the session live. */
    public const RECENT = 600;

    /** @var int Seconds before a session's start in which it is already the session joined (room_entry::EARLY_WINDOW). */
    public const EARLY = 1800;

    /** @var string The event whose rows are the evidence. */
    public const EVENT = '\\mod_googlemeet\\event\\room_entered';

    /** @var bool[] Table name => whether it exists, for the request. */
    private static array $tables = [];

    /**
     * The kind of evidence.
     *
     * @return string
     */
    public function evidence(): string {
        return 'entries';
    }

    /**
     * Whether mod_googlemeet's tables exist.
     *
     * @return bool
     */
    public function readable(): bool {
        return self::table('googlemeet') && self::table('googlemeet_events');
    }

    /**
     * A session nobody entered is worth an alert.
     *
     * @return bool
     */
    public function alerts(): bool {
        return true;
    }

    /**
     * Each room's current session (room_entry::current_session()), the earliest when two overlap, in one statement.
     *
     * @param \cm_info[] $cms The course modules.
     * @param int $now The instant.
     * @return array Cmid => [start, end].
     */
    public function spans(array $cms, int $now): array {
        global $DB;

        $bycm = [];
        foreach ($cms as $cm) {
            $bycm[(int) $cm->instance][] = (int) $cm->id;
        }
        if (!$bycm) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($bycm), SQL_PARAMS_NAMED, 'meet');
        $params['earliest'] = $now + self::EARLY;
        $params['now'] = $now;
        $rows = $DB->get_recordset_select(
            'googlemeet_events',
            "googlemeetid {$insql} AND eventdate <= :earliest AND eventdate + duration >= :now",
            $params,
            'googlemeetid ASC, eventdate ASC',
            'id, googlemeetid, eventdate, duration'
        );
        $spans = [];
        foreach ($rows as $row) {
            foreach ($bycm[(int) $row->googlemeetid] ?? [] as $cmid) {
                if (!isset($spans[$cmid])) {
                    $spans[$cmid] = [(int) $row->eventdate, (int) $row->eventdate + (int) $row->duration];
                }
            }
        }
        $rows->close();
        return $spans;
    }

    /**
     * One key per room.
     *
     * @param \cm_info $cm The course module.
     * @return array
     */
    public function keys(\cm_info $cm): ?array {
        return ['googlemeet_' . (int) $cm->instance => 0];
    }

    /**
     * Who entered each room since its session's early window (floored, see the class), in one statement over the
     * standard log, by the activities' contexts (the log's indexed column) as well as their ids.
     *
     * @param array $requests Key => request.
     * @param int $now The instant.
     * @return array Key => fact; empty while the standard log store is off.
     */
    public function read(array $requests, int $now): array {
        global $DB;

        if (!$requests || !self::logged()) {
            return [];
        }
        $from = [];
        $contexts = [];
        $floor = $now - rooms::SESSION_MAX - self::EARLY;
        foreach ($requests as $key => $request) {
            $cmid = (int) $request['cm']->id;
            $from[$cmid] = max((int) $request['start'] - self::EARLY, $floor);
            $contexts[] = (int) $request['cm']->context->id;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($from), SQL_PARAMS_NAMED, 'meetcm');
        [$ctxsql, $ctxparams] = $DB->get_in_or_equal(array_values(array_unique($contexts)), SQL_PARAMS_NAMED, 'meetctx');
        $params += $ctxparams + [
            'eventname' => self::EVENT,
            'contextlevel' => CONTEXT_MODULE,
            'from' => min($from),
        ];
        $rows = $DB->get_recordset_sql(
            "SELECT contextinstanceid, userid, MAX(timecreated) AS lastentry
               FROM {logstore_standard_log}
              WHERE contextid {$ctxsql} AND eventname = :eventname AND contextlevel = :contextlevel
                    AND contextinstanceid {$insql} AND timecreated >= :from
           GROUP BY contextinstanceid, userid",
            $params
        );
        $entered = [];
        foreach ($rows as $row) {
            $entered[(int) $row->contextinstanceid][] = (int) $row->lastentry;
        }
        $rows->close();

        $facts = [];
        foreach ($requests as $key => $request) {
            $cmid = (int) $request['cm']->id;
            $session = array_filter($entered[$cmid] ?? [], static fn(int $at): bool => $at >= $from[$cmid]);
            $recent = count(array_filter($session, static fn(int $at): bool => $at >= $now - self::RECENT));
            $running = null;
            if ($recent > 0) {
                $running = true;
            } else if (!$session) {
                $running = false;
            }
            $facts[$key] = ['running' => $running, 'count' => $recent, 'since' => null];
        }
        return $facts;
    }

    /**
     * Whether the standard log store is on and its table exists: the only place room_entered rows are read from.
     *
     * @return bool
     */
    private static function logged(): bool {
        $stores = explode(',', (string) get_config('tool_log', 'enabled_stores'));
        return in_array('logstore_standard', $stores, true) && self::table('logstore_standard_log');
    }

    /**
     * Whether a table exists, asked once per request.
     *
     * @param string $table The table.
     * @return bool
     */
    private static function table(string $table): bool {
        global $DB;

        if (!isset(self::$tables[$table])) {
            self::$tables[$table] = $DB->get_manager()->table_exists($table);
        }
        return self::$tables[$table];
    }
}
