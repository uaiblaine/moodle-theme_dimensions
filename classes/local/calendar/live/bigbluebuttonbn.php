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
use mod_bigbluebuttonbn\local\config;
use mod_bigbluebuttonbn\local\exceptions\bigbluebutton_exception;
use mod_bigbluebuttonbn\local\exceptions\server_not_available_exception;
use mod_bigbluebuttonbn\local\proxy\bigbluebutton_proxy;
use theme_dimensions\local\calendar\rooms;

/**
 * A BigBlueButton room is running when its server says so. The theme never builds a BigBlueButton API call: it asks
 * mod_bigbluebuttonbn's proxy ({@see bigbluebutton_proxy::get_meeting_info()}), so the server's secret stays in that
 * plugin, and the shared cache of {@see \theme_dimensions\local\calendar\live} makes many readers cost one call per
 * meeting per FRESH seconds. Of the answer only the running flag, the participant count and the start are kept
 * ({@see fact_of_info()}): the join addresses and passwords it also carries never leave this class.
 *
 * A room in group mode runs one meeting per group: each meeting of the activity's grouping the viewer may join is asked
 * ({@see keys()}), at most {@see GROUPS} groups; above that the room has no answer. A recording-only activity has no
 * meeting and is never asked.
 *
 * A server found not available holds every read of this provider for {@see BACKOFF} seconds, on every node: the shared
 * `livestatus` cache keeps the instant it was found ({@see UNAVAILABLE_KEY}), so a down server costs one hanging call
 * per window, not one per cold key.
 *
 * Not final: the tests replace the two seams of a read, the server's answer ({@see meeting_info()}) and the clock
 * ({@see clock()}).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bigbluebuttonbn implements provider {
    /** @var int The groups of one room asked at most; a room with more has no answer and no alert. */
    public const GROUPS = 20;

    /** @var string The error code core maps the server's `notFound` message key to: the meeting does not exist. */
    public const NOT_FOUND = 'general_error_not_found';

    /**
     * @var int Seconds one read may spend calling the server: no call begins past it, and the keys left are no evidence.
     * A call is not cut short (core's proxy builds it, with no total timeout): the deadline bounds how many follow a slow
     * one, not how long that one takes.
     */
    public const DEADLINE = 4;

    /**
     * @var int Seconds every read of this provider gives no evidence after a server_not_available_exception, read from the
     * shared cache by the instant stored with it. The keys it leaves unanswered are not kept ({@see live::facts()}), so the
     * first read after it asks a server back up again.
     */
    public const BACKOFF = 60;

    /**
     * @var string The shared cache key of the instant the server was last found not available: no fact key is spelt so
     * (theirs end in an instance and a group).
     */
    public const UNAVAILABLE_KEY = 'bigbluebuttonbn_unavailable';

    /** @var array The fact of a key the read reached that says nothing: a room whose instance is gone, another failure. */
    private const NO_EVIDENCE = ['running' => null, 'count' => null, 'since' => null];

    /**
     * The kind of evidence.
     *
     * @return string
     */
    public function evidence(): string {
        return 'server';
    }

    /**
     * Whether the module's table exists (it is core's, so always on a 5.3 site) and mod_bigbluebuttonbn has a server and
     * a shared secret: without either every call would fail, so there is nothing to ask.
     *
     * @return bool
     */
    public function readable(): bool {
        return rooms::readable('bigbluebuttonbn')
            && trim(config::get('server_url')) !== ''
            && trim(config::get('shared_secret')) !== '';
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
     * The room's window when it is open now ({@see rooms::open_now()}), for an activity that has a meeting: a
     * recording-only one ({@see instance::TYPE_RECORDING_ONLY}) cannot be joined, so it has no span.
     *
     * @param \cm_info[] $cms The course modules.
     * @param int $now The instant.
     * @return array Cmid => [start, end].
     */
    public function spans(array $cms, int $now): array {
        global $DB;

        if (!$cms) {
            return [];
        }
        $instanceids = array_values(array_unique(array_map(static fn(\cm_info $cm): int => (int) $cm->instance, $cms)));
        [$insql, $params] = $DB->get_in_or_equal($instanceids, SQL_PARAMS_NAMED, 'bbbtype');
        $types = $DB->get_records_select_menu('bigbluebuttonbn', "id {$insql}", $params, '', 'id, type');
        $rooms = array_filter(
            $cms,
            static fn(\cm_info $cm): bool => (int) ($types[(int) $cm->instance] ?? 0) !== instance::TYPE_RECORDING_ONLY
        );
        return rooms::open_now('bigbluebuttonbn', $rooms, $now);
    }

    /**
     * One key per meeting the viewer may join, as core's join endpoints admit a meeting (mod_bigbluebuttonbn's external
     * meeting_info, can_join and get_join_url ask groups_group_visible()): without groups, group 0; under visible groups
     * or with moodle/site:accessallgroups in the activity, group 0 and each participation group of the room's grouping;
     * under separate groups without that capability the viewer's own participation groups alone, since
     * groups_group_visible() refuses them group 0. The groups are the ones groups_get_activity_allowed_groups() lists
     * (participation only). The keys are the viewer's: the facts behind them are shared.
     *
     * @param \cm_info $cm The course module.
     * @return array|null Key => group id; null when the room has no answer for the viewer: above {@see GROUPS} groups, or
     *     no meeting they may join (a viewer in no group under separate groups), which reads as unknown, never idle.
     */
    public function keys(\cm_info $cm): ?array {
        global $USER;

        $prefix = 'bigbluebuttonbn_' . (int) $cm->instance . '_';
        $mode = (int) $cm->effectivegroupmode;
        if ($mode === NOGROUPS) {
            return [$prefix . '0' => 0];
        }
        $member = $mode === SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $cm->context);
        $groups = groups_get_all_groups(
            (int) $cm->course,
            $member ? (int) $USER->id : 0,
            (int) $cm->groupingid,
            'g.id',
            false,
            true
        );
        if (count($groups) > self::GROUPS) {
            return null;
        }
        $keys = $member ? [] : [$prefix . '0' => 0];
        foreach ($groups as $group) {
            $keys[$prefix . (int) $group->id] = (int) $group->id;
        }
        return $keys ?: null;
    }

    /**
     * Each meeting's info as the server answers it. Core's meeting::get_meeting_info_for_instance() is not used: it turns
     * every BigBlueButton failure into an empty answer, a meeting that does not exist and a server that failed alike,
     * so a reply that is no evidence would read as "idle". Here the proxy's own answer is mapped
     * ({@see fact_of_info()}, {@see fact_of_error()}) and the shared cache of {@see live} bounds the calls.
     *
     * The read stops at the first server_not_available_exception (no answer, or a checksum refusal: the next meeting
     * would wait as long for the same) and begins no call past {@see DEADLINE}; the keys left are left out of the answer,
     * which {@see \theme_dimensions\local\calendar\live} reads as no evidence for this read only, so the first read
     * after the backoff asks for them. That exception also holds every read of every key, on any node, for
     * {@see BACKOFF} seconds ({@see held()}): no call is made then, and every key is left out. Every other key gets a
     * fact, no evidence included: a room whose instance is gone and a meeting the server refused with another error
     * answer the same at the next poll, and kept for the cache's freshness they are not asked again at every request. A
     * failure that is not the server's answer (the database, a bug) leaves its key out.
     *
     * @param array $requests Key => request.
     * @param int $now The instant.
     * @return array Key => fact; a key the backoff, the deadline, an unavailable server or a local failure left unread is
     *     left out.
     */
    public function read(array $requests, int $now): array {
        $cache = \cache::make('theme_dimensions', 'livestatus');
        if (self::held($cache->get(self::UNAVAILABLE_KEY), $now)) {
            return [];
        }
        $facts = [];
        $instances = [];
        $started = $this->clock();
        $deadline = $started + self::DEADLINE;
        foreach ($requests as $key => $request) {
            if ($this->clock() >= $deadline) {
                break;
            }
            $cmid = (int) $request['cm']->id;
            try {
                if (!array_key_exists($cmid, $instances)) {
                    $instances[$cmid] = instance::get_from_cmid($cmid);
                }
                if ($instances[$cmid] === null) {
                    $facts[$key] = self::NO_EVIDENCE;
                    continue;
                }
                $instance = clone $instances[$cmid];
                $instance->set_group_id((int) $request['group']);
                $facts[$key] = self::fact_of_info($this->meeting_info($instance));
            } catch (server_not_available_exception $e) {
                // Stamped when the call failed, not when the read began: core's curl waits up to 30 seconds to connect
                // and sets no total timeout, so a stamp of $now would spend the backoff on the wait itself.
                $elapsed = max(0, (int) floor($this->clock() - $started));
                $cache->set(self::UNAVAILABLE_KEY, ['at' => $now + $elapsed]);
                break;
            } catch (\Exception $e) {
                // The server's own refusal is an answer it would give again; any other failure (the database, a bug)
                // is none, and is left out so the next request tries again.
                if ($e instanceof bigbluebutton_exception) {
                    $facts[$key] = self::fact_of_error($e) ?? self::NO_EVIDENCE;
                }
            }
        }
        return $facts;
    }

    /**
     * Whether a stored mark of the server found not available still holds, by its own stamp ({@see BACKOFF} seconds
     * either side of now, as {@see \theme_dimensions\local\calendar\live} judges a fact's freshness).
     *
     * @param mixed $stored What the cache held under {@see UNAVAILABLE_KEY}.
     * @param int $now The instant.
     * @return bool
     */
    private static function held($stored, int $now): bool {
        if (!is_array($stored) || !isset($stored['at']) || !is_int($stored['at'])) {
            return false;
        }
        $age = $now - $stored['at'];
        return $age < self::BACKOFF && $age > -self::BACKOFF;
    }

    /**
     * The server's getMeetingInfo answer for one meeting, through mod_bigbluebuttonbn's proxy.
     *
     * @param instance $instance The instance, its group set.
     * @return array The answer.
     * @throws \Exception What the proxy throws: server_not_available_exception, bigbluebutton_exception, ...
     */
    protected function meeting_info(instance $instance): array {
        return bigbluebutton_proxy::get_meeting_info($instance->get_meeting_id(), $instance->get_instance_id());
    }

    /**
     * The clock a read's deadline is measured on.
     *
     * @return float Seconds.
     */
    protected function clock(): float {
        return microtime(true);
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
