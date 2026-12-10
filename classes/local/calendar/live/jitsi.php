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
 * Theme Dimensions - The Guide's live evidence of a Jitsi room: its presence heartbeats
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar\live;

use theme_dimensions\local\calendar\live;
use theme_dimensions\local\calendar\rooms;

/**
 * A Jitsi room is running while a browser on its page sends heartbeats: a row of {jitsi_presence} modified in the last
 * {@see FRESH} seconds, the reading of {@see \mod_jitsi\local\presence::count()} (its 90 s is a literal there and in
 * mod/jitsi/view.php: keep this one in step). The count is the browsers present, guests included; "since" the earliest
 * creation of a fresh row. No other column of the table is read: the session hash and a guest's name never leave it, and
 * the room's tokens ({jitsi}.token, tokeninterno, tokeninvitacion) are never selected.
 *
 * The rooms with no schedule at all (no opening, no closing) that somebody is in are read here too
 * ({@see unscheduled()}): the Guide's "Off schedule" lane.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class jitsi implements provider {
    /** @var int A heartbeat newer than this many seconds is a browser present ({@see \mod_jitsi\local\presence::count()}). */
    public const FRESH = 90;

    /**
     * The kind of evidence.
     *
     * @return string
     */
    public function evidence(): string {
        return 'presence';
    }

    /**
     * Whether mod_jitsi's tables exist.
     *
     * @return bool
     */
    public function readable(): bool {
        global $DB;

        return rooms::readable('jitsi') && $DB->get_manager()->table_exists('jitsi_presence');
    }

    /**
     * A session with nobody present is worth an alert.
     *
     * @return bool
     */
    public function alerts(): bool {
        return true;
    }

    /**
     * The room's window when it is open now ({@see rooms::open_now()}).
     *
     * @param \cm_info[] $cms The course modules.
     * @param int $now The instant.
     * @return array Cmid => [start, end].
     */
    public function spans(array $cms, int $now): array {
        return rooms::open_now('jitsi', $cms, $now);
    }

    /**
     * One key per room: presence is the room's, whatever the groups.
     *
     * @param \cm_info $cm The course module.
     * @return array
     */
    public function keys(\cm_info $cm): ?array {
        return ['jitsi_' . (int) $cm->instance => 0];
    }

    /**
     * The fresh heartbeats of the rooms, in one statement.
     *
     * @param array $requests Key => request.
     * @param int $now The instant.
     * @return array Key => fact.
     */
    public function read(array $requests, int $now): array {
        global $DB;

        $byinstance = [];
        foreach ($requests as $key => $request) {
            $byinstance[(int) $request['cm']->instance] = $key;
        }
        if (!$byinstance) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($byinstance), SQL_PARAMS_NAMED, 'jitsi');
        $params['threshold'] = $now - self::FRESH;
        $rows = $DB->get_records_sql(
            "SELECT jitsiid, COUNT(1) AS present, MIN(timecreated) AS since
               FROM {jitsi_presence}
              WHERE jitsiid {$insql} AND timemodified > :threshold
           GROUP BY jitsiid",
            $params
        );
        $facts = [];
        foreach ($byinstance as $instance => $key) {
            $row = $rows[$instance] ?? null;
            $facts[$key] = $row
                ? ['running' => true, 'count' => (int) $row->present, 'since' => (int) $row->since]
                : ['running' => false, 'count' => 0, 'since' => null];
        }
        return $facts;
    }

    /**
     * The rooms of the whole site with no opening and no closing that a browser is present in, in one statement: no
     * more than {@see live::UNSCHEDULED_SCAN}, the rows the live service judges, so none is read that nobody judges.
     *
     * @param int $now The instant.
     * @return array Rows ['instance' => int, 'course' => int, 'count' => int, 'since' => int], earliest first.
     */
    public function unscheduled(int $now): array {
        global $DB;

        if (!$this->readable()) {
            return [];
        }
        $rows = $DB->get_records_sql(
            "SELECT j.id, j.course, COUNT(p.id) AS present, MIN(p.timecreated) AS since
               FROM {jitsi} j
               JOIN {jitsi_presence} p ON p.jitsiid = j.id
              WHERE j.timeopen = 0 AND j.timeclose = 0 AND p.timemodified > :threshold
           GROUP BY j.id, j.course
           ORDER BY MIN(p.timecreated), j.id",
            ['threshold' => $now - self::FRESH],
            0,
            live::UNSCHEDULED_SCAN
        );
        $found = [];
        foreach ($rows as $row) {
            $found[] = [
                'instance' => (int) $row->id,
                'course' => (int) $row->course,
                'count' => (int) $row->present,
                'since' => (int) $row->since,
            ];
        }
        return $found;
    }
}
