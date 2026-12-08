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
use mod_bigbluebuttonbn\meeting;
use theme_dimensions\local\calendar\rooms;

/**
 * A BigBlueButton room is running when its server says so. The theme never builds a BigBlueButton API call: it asks
 * {@see meeting::get_meeting_info_for_instance()}, which reads through BigBlueButton's own application cache
 * (`meetings_cache`, fresh for its `waitformoderator_cache_ttl`), so the server's secret stays in mod_bigbluebuttonbn and
 * many readers cost one call per meeting per minute. Of its answer only the running flag, the user count and the start
 * are kept ({@see fact_of()}): the join addresses and passwords it also carries never leave this class.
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
     * Each meeting's info, through mod_bigbluebuttonbn's own cache; a meeting whose info cannot be read has no evidence.
     *
     * @param array $requests Key => request.
     * @param int $now The instant.
     * @return array Key => fact.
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
                $facts[$key] = self::fact_of(meeting::get_meeting_info_for_instance($instance));
            } catch (\Exception $e) {
                // A server that cannot be reached is no evidence either way.
                continue;
            }
        }
        return $facts;
    }

    /**
     * The fact of a meeting info as {@see meeting::get_meeting_info_for_instance()} builds it: its running flag, its
     * user count (moderators and viewers, `totalusercount`) and its start (`startedat`, seconds), nothing else.
     *
     * @param \stdClass $info The meeting info.
     * @return array The fact.
     */
    public static function fact_of(\stdClass $info): array {
        $running = !empty($info->statusrunning);
        return [
            'running' => $running,
            'count' => $running ? max(0, (int) ($info->totalusercount ?? 0)) : 0,
            'since' => $running && !empty($info->startedat) ? (int) $info->startedat : null,
        ];
    }
}
