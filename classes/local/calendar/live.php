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
 * Theme Dimensions - The Guide's live status: what the providers report of the sessions on now
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use theme_dimensions\local\plaintext;

/**
 * The Guide's live status (docs/calendar/channels/STUDY.md, section 14): for some course modules a viewer may see, what
 * their provider reports now, and the occupied Jitsi rooms with no schedule. "Live" comes from a provider's evidence
 * alone, never from the clock.
 *
 * Who may see what is decided here, per request, and never stored:
 *
 * - a course module is answered only when its course is in the viewer's Guide scope ({@see scope::guide_course()}),
 *   it is cm_info::uservisible and its module is a provider ({@see PROVIDERS}); every other is left out, alike;
 * - the count goes only to a holder of moodle/course:viewparticipants in the course and, under separate groups, of
 *   moodle/site:accessallgroups in the activity ({@see may_count()});
 * - the alert ("should be live and is not") goes only to a holder of the Guide's capability in the course, for a session
 *   of a known end at most rooms::SESSION_MAX long, begun at least {@see ALERT_AFTER} seconds ago, whose provider gives
 *   evidence that nothing runs ({@see alerts()}).
 *
 * What is shared is the providers' facts alone, in the `livestatus` application cache (shared by every node: Redis on a
 * cluster), keyed by provider, instance and group, each stamped with the instant it was read; an entry is fresh for
 * {@see FRESH} seconds by that stamp, so any number of viewers on any node cost one read per meeting per FRESH seconds. The
 * schedule a fact is judged against is read from the server's own data ({@see live\provider::spans()}): the client
 * posts course module ids, never a span.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class live {
    /** @var int The course modules one request asks about, at most: one more is refused before anything is read. */
    public const MAX = 50;

    /**
     * @var int Seconds a provider's fact stays fresh in the shared cache, by its own stamp: longer than the Guide's poll
     * (POLL_MS in js/esm/src/calendar/live.ts), so a key read at one poll is still fresh at the next and the keys a
     * {@see REMOTE_BUDGET} left over are read then.
     */
    public const FRESH = 90;

    /** @var int Seconds after a session's start before nothing running is an alert. */
    public const ALERT_AFTER = 600;

    /** @var int The rooms with no schedule one answer carries, at most. */
    public const UNSCHEDULED_MAX = 50;

    /** @var string The core lock type of a cache key's provider read. */
    public const LOCK_TYPE = 'theme_dimensions_live';

    /**
     * @var int Seconds a miss waits for the lock of its key: the holder is reading the same fact, so what it stores is
     * worth a short wait, and a request must not stall behind a slow provider.
     */
    public const LOCK_WAIT = 2;

    /**
     * @var int[] Module name => the keys one request reads from a provider that costs a network call per key. One
     * BigBlueButton room in group mode has up to 21 keys and a request asks about up to {@see MAX} rooms, so unbounded
     * a cold request could make 1,050 calls; 20 keeps one request to one room's worth (a server answers in tens of
     * milliseconds) and a page of rooms warms across a few of the Guide's polls.
     */
    public const REMOTE_BUDGET = ['bigbluebuttonbn' => 20];

    /** @var int The cached rows of the unscheduled rooms one request judges at most (a course decided once each). */
    public const UNSCHEDULED_SCAN = 200;

    /** @var string[] Module name => its adapter. */
    public const PROVIDERS = [
        'bigbluebuttonbn' => live\bigbluebuttonbn::class,
        'jitsi' => live\jitsi::class,
        'googlemeet' => live\googlemeet::class,
        'quiz' => live\quiz::class,
    ];

    /** @var string The cache key of the site's occupied rooms with no schedule (facts only, judged per request). */
    private const UNSCHEDULED_KEY = 'jitsi_unscheduled';

    /**
     * The adapter of a module, when it is a provider readable on this site.
     *
     * @param string $modname The module.
     * @return live\provider|null
     */
    public static function provider(string $modname): ?live\provider {
        if (!isset(self::PROVIDERS[$modname])) {
            return null;
        }
        $class = self::PROVIDERS[$modname];
        $provider = new $class();
        return $provider->readable() ? $provider : null;
    }

    /**
     * The answer of the live service for the current user's scope.
     *
     * A scope of another viewer is answered nothing: it admits the courses of that viewer, while the visibility of each
     * activity, the count and the alert are asked of the current user.
     *
     * @param scope $scope The current user's Guide scope ({@see scope::for_live()}).
     * @param int[] $cmids The course modules asked about, at most {@see MAX}.
     * @param int $now The instant.
     * @return array ['items' => ..., 'unscheduled' => ..., 'now' => int], {@see \theme_dimensions\external\get_guide_live}.
     */
    public static function answer(scope $scope, array $cmids, int $now): array {
        global $USER;

        if ($scope->viewerid !== (int) $USER->id) {
            return ['items' => [], 'unscheduled' => [], 'now' => $now];
        }
        $memo = [];
        return [
            'items' => self::items($scope, $cmids, $now, $memo),
            'unscheduled' => self::unscheduled($scope, $now, $memo),
            'now' => $now,
        ];
    }

    /**
     * The course modules the viewer may be answered about, in the order asked: in the scope, visible to them, of a provider.
     *
     * @param scope $scope The scope.
     * @param int[] $cmids The course modules.
     * @param array $memo The scope's category answers of this request.
     * @return \cm_info[] Keyed by id.
     */
    private static function visible(scope $scope, array $cmids, array &$memo): array {
        global $DB;

        $cmids = array_values(array_unique(array_filter(array_map('intval', $cmids), static fn(int $id): bool => $id > 0)));
        if (!$cmids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED, 'livecm');
        $courseof = $DB->get_records_select_menu('course_modules', "id {$insql}", $params, '', 'id, course');
        $cms = [];
        foreach ($cmids as $cmid) {
            if (!isset($courseof[$cmid])) {
                continue;
            }
            $courseid = (int) $courseof[$cmid];
            if (!array_key_exists($courseid, $memo['course'] ?? [])) {
                $memo['course'][$courseid] = $scope->guide_course($courseid, $memo);
            }
            $course = $memo['course'][$courseid];
            if (!$course) {
                continue;
            }
            $cm = get_fast_modinfo($course)->cms[$cmid] ?? null;
            if (!$cm || !$cm->uservisible || !empty($cm->deletioninprogress) || !self::provider((string) $cm->modname)) {
                continue;
            }
            $cms[$cmid] = $cm;
        }
        return $cms;
    }

    /**
     * Each course module's state as its provider reports it, with what this viewer may be told of it.
     *
     * @param scope $scope The scope.
     * @param int[] $cmids The course modules.
     * @param int $now The instant.
     * @param array $memo The scope's category answers of this request.
     * @return array Items, key for key the service's.
     */
    private static function items(scope $scope, array $cmids, int $now, array &$memo): array {
        $cms = self::visible($scope, $cmids, $memo);
        $bymodule = [];
        foreach ($cms as $cmid => $cm) {
            $bymodule[(string) $cm->modname][$cmid] = $cm;
        }
        $spans = [];
        $requests = [];
        $keysof = [];
        $providers = [];
        foreach ($bymodule as $modname => $modcms) {
            $provider = self::provider($modname);
            $providers[$modname] = $provider;
            $spans += $provider->spans($modcms, $now);
            foreach ($modcms as $cmid => $cm) {
                $keys = isset($spans[$cmid]) ? $provider->keys($cm) : null;
                if ($keys === null) {
                    continue;
                }
                $keysof[$cmid] = array_keys($keys);
                foreach ($keys as $key => $group) {
                    $requests[$modname][$key] = ['cm' => $cm, 'group' => (int) $group, 'start' => $spans[$cmid][0]];
                }
            }
        }
        $facts = self::facts($requests, $providers, $now);

        $items = [];
        foreach ($cms as $cmid => $cm) {
            $provider = $providers[(string) $cm->modname];
            $fact = isset($keysof[$cmid]) ? self::combine($keysof[$cmid], $facts) : null;
            $item = ['cmid' => $cmid, 'state' => self::state($fact), 'evidence' => $provider->evidence()];
            if ($fact !== null && $fact['running'] === true && $fact['since'] !== null) {
                $item['since'] = $fact['since'];
            }
            if ($fact !== null && $fact['count'] !== null && self::may_count($cm)) {
                $item['count'] = $fact['count'];
            }
            if ($fact !== null && self::alerts($cm, $provider, $spans[$cmid], $fact, $now)) {
                $item['alert'] = true;
            }
            $items[] = $item;
        }
        return $items;
    }

    /**
     * The facts of some keys, from the shared cache when fresh, else read from their provider in one batch per provider
     * and stored with the instant the read ended. A key the provider answered with no fact is stored as no evidence,
     * so a provider that cannot answer is not asked again within FRESH seconds either; a key it left out of its answer
     * (a backoff, a deadline) is no evidence for this request only and is not stored, so the next request reads it.
     *
     * A miss is read under a core lock of its own key ({@see LOCK_TYPE}), the cache read again once it is held, so many
     * viewers on any node with the same cold key cost one provider read, not one each; a key whose lock is not obtained
     * in time is no evidence for this request and is not read, and one found fresh once locked is answered and its lock
     * released at once. The locks are taken in one order, the keys sorted, whatever order the course modules were asked
     * in. A provider that costs a network call per key ({@see REMOTE_BUDGET}) is read for at most that many keys per
     * request, the keys never read before the expired ones and the expired ones oldest first, by their stamps: the rest
     * are no evidence now and, being stored nowhere or kept with their older stamp, are read by a next request, so one
     * cold request never fans out to hundreds of calls and no key waits forever behind keys that expire at every poll.
     *
     * @param array $requests Module => [key => request].
     * @param live\provider[] $providers Module => its adapter.
     * @param int $now The instant.
     * @return array Key => fact.
     */
    private static function facts(array $requests, array $providers, int $now): array {
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $factory = \core\lock\lock_config::get_lock_factory(self::LOCK_TYPE);
        $facts = [];
        foreach ($requests as $modname => $keyed) {
            $unread = [];
            $expiredat = [];
            foreach ($cache->get_many(array_keys($keyed)) as $key => $stored) {
                $fact = self::fresh($stored, $now);
                if ($fact !== null) {
                    $facts[$key] = $fact;
                } else if ($stored === false) {
                    $unread[$key] = $keyed[$key];
                } else {
                    // An entry without a usable stamp is read as the oldest.
                    $expiredat[$key] = is_array($stored) && is_int($stored['at'] ?? null) ? $stored['at'] : PHP_INT_MIN;
                }
            }
            // Stable: keys of one stamp keep the order asked.
            asort($expiredat, SORT_NUMERIC);
            $missing = $unread;
            foreach (array_keys($expiredat) as $key) {
                $missing[$key] = $keyed[$key];
            }
            if (!$missing) {
                continue;
            }
            $budget = self::REMOTE_BUDGET[$modname] ?? null;
            if ($budget !== null) {
                foreach (array_slice($missing, $budget, null, true) as $key => $request) {
                    $facts[$key] = self::clean(null);
                }
                $missing = array_slice($missing, 0, $budget, true);
            }
            ksort($missing, SORT_STRING);
            $locks = [];
            try {
                $toread = [];
                $timeout = self::LOCK_WAIT;
                foreach ($missing as $key => $request) {
                    $lock = $factory->get_lock((string) $key, $timeout);
                    if (!$lock) {
                        // Somebody else is reading it, or the lock store is down: no evidence, and no waiting again.
                        $timeout = 0;
                        $facts[$key] = self::clean(null);
                        continue;
                    }
                    // Held from the grant, so the finally releases it whatever throws next.
                    $locks[$key] = $lock;
                    $fact = self::fresh($cache->get($key), $now);
                    if ($fact !== null) {
                        unset($locks[$key]);
                        $lock->release();
                        $facts[$key] = $fact;
                        continue;
                    }
                    $toread[$key] = $request;
                }
                if ($toread) {
                    $before = time();
                    $read = $providers[$modname]->read($toread, $now);
                    $at = $now + max(0, time() - $before);
                    $store = [];
                    foreach (array_keys($toread) as $key) {
                        $fact = self::clean($read[$key] ?? null);
                        $facts[$key] = $fact;
                        // A key the provider left out (a backoff, a deadline) is no evidence for this read only: kept, it
                        // would read as fresh for FRESH seconds and outlive the backoff that caused it.
                        if (array_key_exists($key, $read)) {
                            $store[$key] = $fact + ['at' => $at];
                        }
                    }
                    if ($store) {
                        $cache->set_many($store);
                    }
                }
            } finally {
                foreach ($locks as $lock) {
                    $lock->release();
                }
            }
        }
        return $facts;
    }

    /**
     * A stored fact while it is fresh by its own stamp, else null.
     *
     * @param mixed $stored What the cache held.
     * @param int $now The instant.
     * @return array|null The fact.
     */
    private static function fresh($stored, int $now): ?array {
        if (!is_array($stored) || !isset($stored['at']) || !is_int($stored['at'])) {
            return null;
        }
        $age = $now - $stored['at'];
        if ($age >= self::FRESH || $age <= -self::FRESH) {
            return null;
        }
        return self::clean($stored);
    }

    /**
     * A fact with its three keys and their types, whatever was given: anything else reads as no evidence.
     *
     * @param mixed $fact The fact.
     * @return array
     */
    private static function clean($fact): array {
        $fact = is_array($fact) ? $fact : [];
        return [
            'running' => isset($fact['running']) && is_bool($fact['running']) ? $fact['running'] : null,
            'count' => isset($fact['count']) && is_int($fact['count']) ? $fact['count'] : null,
            'since' => isset($fact['since']) && is_int($fact['since']) ? $fact['since'] : null,
        ];
    }

    /**
     * One course module's fact from its keys' (a room in group mode has one per group): running when one runs, not
     * running when every one says so, else unknown; the counts summed, the earliest start. No key is unknown: nothing
     * says that nothing runs.
     *
     * @param string[] $keys The keys.
     * @param array $facts Key => fact.
     * @return array The fact.
     */
    private static function combine(array $keys, array $facts): array {
        if (!$keys) {
            return self::clean(null);
        }
        $running = [];
        $counts = [];
        $since = [];
        foreach ($keys as $key) {
            $fact = $facts[$key] ?? self::clean(null);
            $running[] = $fact['running'];
            if ($fact['count'] !== null) {
                $counts[] = $fact['count'];
            }
            if ($fact['since'] !== null) {
                $since[] = $fact['since'];
            }
        }
        $state = null;
        if (in_array(true, $running, true)) {
            $state = true;
        } else if (!in_array(null, $running, true)) {
            $state = false;
        }
        return [
            'running' => $state,
            'count' => $counts ? array_sum($counts) : null,
            'since' => $since ? min($since) : null,
        ];
    }

    /**
     * The state a fact says: live, idle (evidence that nothing runs) or unknown.
     *
     * @param array|null $fact The fact, null when none was asked.
     * @return string
     */
    private static function state(?array $fact): string {
        if ($fact === null || $fact['running'] === null) {
            return 'unknown';
        }
        return $fact['running'] ? 'live' : 'idle';
    }

    /**
     * Whether the viewer may be told how many: moodle/course:viewparticipants in the course and, when the activity runs
     * in separate groups, moodle/site:accessallgroups in it (the count spans every group).
     *
     * @param \cm_info $cm The course module.
     * @return bool
     */
    public static function may_count(\cm_info $cm): bool {
        if (!has_capability('moodle/course:viewparticipants', \core\context\course::instance((int) $cm->course))) {
            return false;
        }
        return (int) $cm->effectivegroupmode !== SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $cm->context);
    }

    /**
     * Whether a course module is "should be live and is not" for this viewer: a holder of the Guide's capability in the
     * course; a provider whose silence is a failure; a session with a known end, at most rooms::SESSION_MAX long, begun
     * at least ALERT_AFTER ago and not over; and evidence that nothing runs.
     *
     * @param \cm_info $cm The course module.
     * @param live\provider $provider Its provider.
     * @param array $span [start, end] of its span touching now.
     * @param array $fact Its fact.
     * @param int $now The instant.
     * @return bool
     */
    private static function alerts(\cm_info $cm, live\provider $provider, array $span, array $fact, int $now): bool {
        [$start, $end] = $span;
        if ($fact['running'] !== false || !$provider->alerts()) {
            return false;
        }
        if ($end <= $start || $end - $start > rooms::SESSION_MAX || $now - $start < self::ALERT_AFTER || $now >= $end) {
            return false;
        }
        return has_capability(scope::GUIDE_CAPABILITY, \core\context\course::instance((int) $cm->course));
    }

    /**
     * The occupied Jitsi rooms with no schedule the viewer may see: the site's list of facts (shared, fresh for FRESH
     * seconds by its stamp, read under one lock with the cache read again once it is held), each row judged for this
     * viewer by the scope and cm_info::uservisible.
     *
     * @param scope $scope The scope.
     * @param int $now The instant.
     * @param array $memo The scope's category answers of this request.
     * @return array Rooms, key for key the service's.
     */
    private static function unscheduled(scope $scope, int $now, array &$memo): array {
        $provider = self::provider('jitsi');
        if (!$provider instanceof live\jitsi) {
            return [];
        }
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $rows = self::unscheduled_rows($cache->get(self::UNSCHEDULED_KEY), $now);
        if ($rows === null) {
            // One site-wide read under one lock, as facts() reads a key: a lock not obtained in time is no evidence.
            $lock = \core\lock\lock_config::get_lock_factory(self::LOCK_TYPE)->get_lock(self::UNSCHEDULED_KEY, self::LOCK_WAIT);
            if (!$lock) {
                return [];
            }
            try {
                $rows = self::unscheduled_rows($cache->get(self::UNSCHEDULED_KEY), $now);
                if ($rows === null) {
                    $before = time();
                    $rows = $provider->unscheduled($now);
                    $cache->set(self::UNSCHEDULED_KEY, ['rows' => $rows, 'at' => $now + max(0, time() - $before)]);
                }
            } finally {
                $lock->release();
            }
        }

        // Rows are grouped by course so that each course is decided once and its modinfo built once; the scan is cut at
        // UNSCHEDULED_SCAN rows, so a site with hundreds of occupied rooms costs a bounded request (below it, nothing
        // is dropped).
        $bycourse = [];
        foreach (array_slice(array_values($rows), 0, self::UNSCHEDULED_SCAN) as $row) {
            $bycourse[(int) ($row['course'] ?? 0)][] = $row;
        }
        $found = [];
        foreach ($bycourse as $courseid => $courserows) {
            if (count($found) >= self::UNSCHEDULED_MAX) {
                break;
            }
            if (!array_key_exists($courseid, $memo['course'] ?? [])) {
                $memo['course'][$courseid] = $scope->guide_course($courseid, $memo);
            }
            $course = $memo['course'][$courseid];
            if (!$course) {
                continue;
            }
            $instances = get_fast_modinfo($course)->get_instances_of('jitsi');
            foreach ($courserows as $row) {
                if (count($found) >= self::UNSCHEDULED_MAX) {
                    break;
                }
                $cm = $instances[(int) ($row['instance'] ?? 0)] ?? null;
                if (!$cm || !$cm->uservisible || !empty($cm->deletioninprogress)) {
                    continue;
                }
                $found[] = self::room($course, $cm, $row);
            }
        }
        return $found;
    }

    /**
     * The stored rows of the unscheduled rooms while they are fresh by their own stamp, else null.
     *
     * @param mixed $stored What the cache held.
     * @param int $now The instant.
     * @return array|null The rows.
     */
    private static function unscheduled_rows($stored, int $now): ?array {
        if (!is_array($stored) || !isset($stored['at']) || !is_int($stored['at']) || !is_array($stored['rows'] ?? null)) {
            return null;
        }
        $age = $now - $stored['at'];
        return $age < self::FRESH && $age > -self::FRESH ? $stored['rows'] : null;
    }

    /**
     * One unscheduled room as the service returns it.
     *
     * @param \stdClass $course The course (its context preloaded).
     * @param \cm_info $cm The Jitsi course module.
     * @param array $row The cached row (count, since).
     * @return array The room.
     */
    private static function room(\stdClass $course, \cm_info $cm, array $row): array {
        $context = \core\context\course::instance((int) $course->id);
        $room = [
            'cmid' => (int) $cm->id,
            'courseid' => (int) $course->id,
            'coursename' => plaintext::format((string) $course->fullname, $context),
            'name' => plaintext::format((string) $cm->name, $cm->context),
            'url' => (new \core\url('/mod/jitsi/view.php', ['id' => $cm->id]))->out(false),
            'since' => (int) ($row['since'] ?? 0),
        ];
        if (self::may_count($cm)) {
            $room['count'] = (int) ($row['count'] ?? 0);
        }
        return $room;
    }
}
