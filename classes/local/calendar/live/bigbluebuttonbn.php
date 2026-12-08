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
 * Theme Dimensions - The Guide's live evidence of a BigBlueButton room: the BigBlueButton server's meeting info
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar\live;

use mod_bigbluebuttonbn\instance;
use mod_bigbluebuttonbn\local\exceptions\bigbluebutton_exception;
use mod_bigbluebuttonbn\local\proxy\bigbluebutton_proxy;
use theme_dimensions\local\calendar\rooms;

/**
 * A BigBlueButton room is running when its server says so. The theme never builds a BigBlueButton API call: it asks
 * mod_bigbluebuttonbn's proxy ({@see bigbluebutton_proxy::get_meeting_info()}), so the server's secret stays in that
 * plugin, and the shared cache of {@see \theme_dimensions\local\calendar\live} makes many readers cost one call per
 * meeting per minute. Of the answer only the running flag, the participant count and the start are kept
 * ({@see fact_of_info()}): the join addresses and passwords it also carries never leave this class.
 *
 * A room in group mode runs one meeting per group: group 0 and each group of the activity's grouping are asked, at most
 * {@see GROUPS} groups; above that the room has no answer.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class bigbluebuttonbn implements provider {
    /** @var int The groups of one room asked at most; a room with more has no answer and no alert. */
    public const GROUPS = 20;

    /** @var string The error code core maps the server's `notFound` message key to: the meeting does not exist. */
    public const NOT_FOUND = 'general_error_not_found';

    /**
     * The kind of evidence.
     *
     * @return string
     */
    public function evidence(): string {
        return 'server';
    }

    /**
     * Whether the module's table exists (it is core's, so always on a 5.3 site).
     *
     * @return bool
     */
    public function readable(): bool {
        return rooms::readable('bigbluebuttonbn');
    }

    /**
     * A session whose meeting is not running is worth an alert.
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
        return rooms::open_now('bigbluebuttonbn', $cms, $now);
    }

    /**
     * One key per meeting: group 0, and each group of the room's grouping when it runs in group mode.
     *
     * @param \cm_info $cm The course module.
     * @return array|null Key => group id; null above {@see GROUPS} groups.
     */
    public function keys(\cm_info $cm): ?array {
        $prefix = 'bigbluebuttonbn_' . (int) $cm->instance . '_';
        $keys = [$prefix . '0' => 0];
        if ((int) $cm->effectivegroupmode === NOGROUPS) {
            return $keys;
        }
        $groups = groups_get_all_groups((int) $cm->course, 0, (int) $cm->groupingid, 'g.id');
        if (count($groups) > self::GROUPS) {
            return null;
        }
        foreach ($groups as $group) {
            $keys[$prefix . (int) $group->id] = (int) $group->id;
        }
        return $keys;
    }

    /**
     * Each meeting's info as the server answers it. Core's meeting::get_meeting_info_for_instance() is not used: it turns
     * every BigBlueButton failure into an empty answer, a meeting that does not exist and a server that failed alike,
     * so a reply that is no evidence would read as "idle". Here the proxy's own answer is mapped
     * ({@see fact_of_info()}, {@see fact_of_error()}) and the shared cache of {@see live} bounds the calls.
     *
     * @param array $requests Key => request.
     * @param int $now The instant.
     * @return array Key => fact; a meeting that gave no answer is left out.
     */
    public function read(array $requests, int $now): array {
        $facts = [];
        $instances = [];
        foreach ($requests as $key => $request) {
            $cmid = (int) $request['cm']->id;
            try {
                if (!array_key_exists($cmid, $instances)) {
                    $instances[$cmid] = instance::get_from_cmid($cmid);
                }
                if ($instances[$cmid] === null) {
                    continue;
                }
                $instance = clone $instances[$cmid];
                $instance->set_group_id((int) $request['group']);
                $facts[$key] = self::fact_of_info(
                    bigbluebutton_proxy::get_meeting_info($instance->get_meeting_id(), $instance->get_instance_id())
                );
            } catch (\Exception $e) {
                $fact = self::fact_of_error($e);
                if ($fact !== null) {
                    $facts[$key] = $fact;
                }
            }
        }
        return $facts;
    }

    /**
     * The fact of the server's getMeetingInfo answer: its running flag, its participant count and its start
     * (`startTime`, milliseconds), nothing else.
     *
     * @param array $info The answer as bigbluebutton_proxy::get_meeting_info() returns it.
     * @return array The fact.
     */
    public static function fact_of_info(array $info): array {
        $running = (string) ($info['running'] ?? '') === 'true';
        $started = (int) floor((int) ($info['startTime'] ?? 0) / 1000);
        return [
            'running' => $running,
            'count' => $running ? max(0, (int) ($info['participantCount'] ?? 0)) : 0,
            'since' => $running && $started > 0 ? $started : null,
        ];
    }

    /**
     * What a failed read says: the server answered that the meeting does not exist (nothing runs: idle), or it gave no
     * usable answer (unreachable, a checksum refusal, any other failure: no evidence, so no alert).
     *
     * @param \Throwable $e What the read threw.
     * @return array|null The idle fact, or null for no evidence.
     */
    public static function fact_of_error(\Throwable $e): ?array {
        if ($e instanceof bigbluebutton_exception && $e->errorcode === self::NOT_FOUND) {
            return ['running' => false, 'count' => 0, 'since' => null];
        }
        return null;
    }
}
