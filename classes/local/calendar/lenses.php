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
 * Theme Dimensions - The Guide's Host and Room lenses and the schedule conflicts they show
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use theme_dimensions\local\calendar\source\core_events;

/**
 * Who hosts each session of a Guide answer, which room it takes, and the sessions that clash on either
 * (docs/calendar/channels/STUDY.md, section 15).
 *
 * The block is a holder's alone ({@see answer()}), and inside it only the items of a course whose own context grants the
 * viewer the Guide's capability carry lens data: an item of any other course has no entry, so its people are never
 * named. Everything is read per request from shared state (the database, core's `coursecontacts` and mod_zoom's
 * `zoomuser` application caches): nothing is kept on the node.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lenses {
    /** @var string A Zoom account, the meeting's `host_id`. */
    public const KIND_ZOOM = 'zoom';

    /** @var string A Google Meet room, its link. */
    public const KIND_MEET = 'meet';

    /** @var string A place, the event's location. */
    public const KIND_PLACE = 'place';

    /** @var int The least overlap, in seconds, that makes two sessions a conflict. */
    public const MINUTE = 60;

    /** @var int The most conflicts one item lists: beyond it the session is double-booked anyway. */
    public const CONFLICT_MAX = 50;

    /** @var int The longest room label, in characters. */
    public const LABEL_MAX = 100;

    /** @var string The fixed prefix of a room key's message, so the site identifier keys no other hash alike. */
    private const KEY_DOMAIN = 'theme_dimensions|guide-room|';

    /** @var string The scheduler's event types: a teacher's and a student's event of a slot, `SSsup:<slotid>`. */
    private const SCHEDULER_EVENT = '/^SS(?:sup|stu):(\d+)$/';

    /**
     * Add the lenses to a Guide answer, when the Guide is offered and the viewer holds it; otherwise the answer as it
     * was, with no block at all (an empty one would tell a non-holder the Guide has lenses).
     *
     * The one rule for both doors: the range service's Guide branch and the calendar page's Guide view.
     *
     * @param array $answer What range::answer() answered.
     * @return array
     */
    public static function answer(array $answer): array {
        if (!page::guide_offered() || !scope::guide_holder()) {
            return $answer;
        }
        $answer['lenses'] = self::of($answer['events']);
        return $answer;
    }

    /**
     * The lenses of some range items, for the current viewer.
     *
     * @param array $items Range items ({@see range::ITEM_KEYS}).
     * @return array ['hosts' => [{id, name}], 'rooms' => [{key, label, kind}], 'items' => [{id, hosts, named, rooms,
     *     conflicts}]], each list in a stable order.
     */
    public static function of(array $items): array {
        global $DB;

        $lensed = self::lensed($items);
        if (!$lensed) {
            return ['hosts' => [], 'rooms' => [], 'items' => []];
        }
        usort($lensed, static fn(array $a, array $b): int => [$a['timestart'], $a['id']] <=> [$b['timestart'], $b['id']]);

        $contacts = self::contacts(array_values(array_unique(array_column($lensed, 'courseid'))));
        // The organiser's column belongs to this fleet's fork of mod_googlemeet: the upstream plugin has none. A missing
        // table is asked first, because field_exists() throws for it, and rows() answers nothing for it anyway.
        $dbman = $DB->get_manager();
        $meets = self::rows(
            'googlemeet',
            $lensed,
            $dbman->table_exists('googlemeet') && $dbman->field_exists('googlemeet', 'creatoruserid')
                ? 'id, course, url, creatoruserid'
                : 'id, course, url'
        );
        $zooms = self::rows('zoom', $lensed, 'id, course, host_id');
        $slots = self::slots($lensed);
        $viewable = [
            'googlemeet' => self::viewable('googlemeet', $lensed),
            'zoom' => self::viewable('zoom', $lensed),
        ];

        // Who each item names, before any name is read.
        $named = [];
        foreach ($lensed as $item) {
            $named[$item['id']] = self::named_host($item, $meets, $slots);
        }
        $people = self::people(array_values(array_unique(array_filter($named))));

        $hosts = [];
        $rooms = [];
        $entries = [];
        $zoomnumber = 0;
        foreach ($lensed as $item) {
            $courseid = (int) $item['courseid'];
            $host = $named[$item['id']];
            if ($host && isset($people[$host])) {
                $itemhosts = [$host];
                $isnamed = true;
                $hosts[$host] ??= ['person' => $people[$host], 'courses' => []];
                $hosts[$host]['courses'][$courseid] = true;
            } else {
                $itemhosts = [];
                $isnamed = false;
                foreach ($contacts[$courseid] ?? [] as $userid => $person) {
                    $itemhosts[] = $userid;
                    $hosts[$userid] ??= ['person' => $person, 'courses' => []];
                    $hosts[$userid]['courses'][$courseid] = true;
                }
            }

            $itemrooms = [];
            foreach (self::item_rooms($item, $meets, $zooms, $viewable) as [$kind, $value, $label]) {
                $key = self::key($kind, $value);
                if (!isset($rooms[$key])) {
                    if ($kind === self::KIND_ZOOM) {
                        $label = self::zoom_label($value, ++$zoomnumber);
                    }
                    $rooms[$key] = ['key' => $key, 'label' => $label, 'kind' => $kind];
                }
                $itemrooms[] = $key;
            }

            $entries[$item['id']] = [
                'id' => (int) $item['id'],
                'hosts' => $itemhosts,
                'named' => $isnamed,
                'rooms' => array_values(array_unique($itemrooms)),
                'conflicts' => [],
            ];
        }

        foreach (self::conflicts($lensed, $entries) as $id => $clashes) {
            $entries[$id]['conflicts'] = $clashes;
        }

        return [
            'hosts' => self::host_names($hosts),
            'rooms' => array_values($rooms),
            'items' => array_values($entries),
        ];
    }

    /**
     * The items that carry lens data: a core event of a course other than the site, whose course grants the viewer the
     * Guide's capability in its own context (an override at the course wins, as in {@see scope::for_guide()}).
     *
     * @param array $items Range items.
     * @return array The same items, filtered.
     */
    private static function lensed(array $items): array {
        $granted = [];
        $lensed = [];
        foreach ($items as $item) {
            if ($item['source'] !== core_events::SOURCE || !range::course_bound($item)) {
                continue;
            }
            $courseid = (int) $item['courseid'];
            if (!array_key_exists($courseid, $granted)) {
                $context = \core\context\course::instance($courseid, IGNORE_MISSING);
                $granted[$courseid] = $context && has_capability(scope::GUIDE_CAPABILITY, $context);
            }
            if ($granted[$courseid]) {
                $lensed[] = $item;
            }
        }
        return $lensed;
    }

    /**
     * The course contacts of some courses, through core's bulk preload (its `coursecontacts` application cache).
     *
     * @param int[] $courseids The courses.
     * @return array Course id => [user id => a record with the name fields], in core's order, each person once.
     */
    private static function contacts(array $courseids): array {
        $courses = [];
        foreach ($courseids as $courseid) {
            $courses[(int) $courseid] = (object) ['id' => (int) $courseid, 'managers' => []];
        }
        \core_course_category::preload_course_contacts($courses);
        $contacts = [];
        foreach ($courses as $courseid => $course) {
            foreach ($course->managers ?? [] as $manager) {
                $contacts[$courseid][(int) $manager->id] ??= $manager;
            }
        }
        return $contacts;
    }

    /**
     * The instance rows of one optional module the items name, in one statement; none where the module is not
     * installed. A row is kept only when it belongs to the item's course.
     *
     * @param string $modname The module, its instance table's name.
     * @param array $items The lensed items.
     * @param string $fields The columns.
     * @return array Instance id => row.
     */
    private static function rows(string $modname, array $items, string $fields): array {
        global $DB;

        $ids = [];
        foreach ($items as $item) {
            if ($item['modulename'] === $modname && $item['instance'] > 0) {
                $ids[] = (int) $item['instance'];
            }
        }
        if (!$ids || !$DB->get_manager()->table_exists($modname)) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values(array_unique($ids)), SQL_PARAMS_NAMED, 'lens');
        $rows = [];
        foreach ($DB->get_records_select($modname, "id {$insql}", $params, '', $fields) as $row) {
            $rows[(int) $row->id] = $row;
        }
        return $rows;
    }

    /**
     * The instances of one optional module whose activity the viewer may open: they hold the module's `view`
     * capability in the activity's own context, so an override at the activity counts.
     *
     * Meet's view.php shows the room's link, and mod_zoom's view the meeting, only with
     * `mod/<module>:view` in the module context; a room's code or an account's name leaves the server on the same
     * terms. A module being deleted (recycle bin) is no activity.
     *
     * @param string $modname The module, its instance table's name.
     * @param array $items The lensed items.
     * @return array Instance id => the course id of its activity, for the instances the viewer may view.
     */
    private static function viewable(string $modname, array $items): array {
        global $DB;

        $ids = [];
        foreach ($items as $item) {
            if ($item['modulename'] === $modname && $item['instance'] > 0) {
                $ids[] = (int) $item['instance'];
            }
        }
        if (!$ids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values(array_unique($ids)), SQL_PARAMS_NAMED, 'view');
        $params['modname'] = $modname;
        $sql = "SELECT cm.id, cm.instance, cm.course
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = :modname AND cm.deletioninprogress = 0 AND cm.instance {$insql}";
        $viewable = [];
        foreach ($DB->get_records_sql($sql, $params) as $cm) {
            $context = \core\context\module::instance((int) $cm->id, IGNORE_MISSING);
            if ($context && has_capability('mod/' . $modname . ':view', $context)) {
                $viewable[(int) $cm->instance] = (int) $cm->course;
            }
        }
        return $viewable;
    }

    /**
     * The scheduler slots the items' events name, in one statement; none where mod_scheduler is not installed.
     *
     * @param array $items The lensed items.
     * @return array Slot id => row (id, schedulerid, teacherid).
     */
    private static function slots(array $items): array {
        global $DB;

        $ids = [];
        foreach ($items as $item) {
            if ($item['modulename'] === 'scheduler' && preg_match(self::SCHEDULER_EVENT, $item['eventtype'], $match)) {
                $ids[] = (int) $match[1];
            }
        }
        if (!$ids || !$DB->get_manager()->table_exists('scheduler_slots')) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values(array_unique($ids)), SQL_PARAMS_NAMED, 'slot');
        $slots = [];
        $rows = $DB->get_records_select('scheduler_slots', "id {$insql}", $params, '', 'id, schedulerid, teacherid');
        foreach ($rows as $row) {
            $slots[(int) $row->id] = $row;
        }
        return $slots;
    }

    /**
     * The person an item's provider names as its host: a scheduler slot's teacher (the slot of the item's own scheduler)
     * or a Meet room's organiser (a room of the item's own course).
     *
     * @param array $item The item.
     * @param array $meets Meet rows by instance.
     * @param array $slots Slot rows by id.
     * @return int The user id, 0 for none.
     */
    private static function named_host(array $item, array $meets, array $slots): int {
        if ($item['modulename'] === 'scheduler' && preg_match(self::SCHEDULER_EVENT, $item['eventtype'], $match)) {
            $slot = $slots[(int) $match[1]] ?? null;
            if ($slot && (int) $slot->schedulerid === (int) $item['instance']) {
                return max(0, (int) $slot->teacherid);
            }
            return 0;
        }
        if ($item['modulename'] === 'googlemeet') {
            $meet = $meets[(int) $item['instance']] ?? null;
            if ($meet && (int) $meet->course === (int) $item['courseid']) {
                return max(0, (int) ($meet->creatoruserid ?? 0));
            }
        }
        return 0;
    }

    /**
     * The name fields of the named hosts that still exist, in one statement.
     *
     * @param int[] $userids The people.
     * @return array User id => record.
     */
    private static function people(array $userids): array {
        global $DB;

        if (!$userids) {
            return [];
        }
        $names = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'host');
        $people = [];
        foreach ($DB->get_records_select('user', "id {$insql} AND deleted = 0", $params, '', "id, {$names}") as $user) {
            $people[(int) $user->id] = $user;
        }
        return $people;
    }

    /**
     * The rooms an item takes, before they are keyed: its Zoom account, its Meet link and its place.
     *
     * BigBlueButton and Jitsi rooms are never exclusive, so they are no room here; a place is one whatever the module.
     *
     * @param array $item The item.
     * @param array $meets Meet rows by instance.
     * @param array $zooms Zoom rows by instance.
     * @param array $viewable Module name => {@see self::viewable()}: a Meet or Zoom room is the item's only where the
     *     viewer may open its activity.
     * @return array Rows of [kind, the value keyed, the label].
     */
    private static function item_rooms(array $item, array $meets, array $zooms, array $viewable): array {
        $rooms = [];
        $instance = (int) $item['instance'];
        $courseid = (int) $item['courseid'];
        $zoom = $item['modulename'] === 'zoom' ? ($zooms[$instance] ?? null) : null;
        if ($zoom && (int) $zoom->course === $courseid && ($viewable['zoom'][$instance] ?? 0) === $courseid) {
            $hostid = trim((string) $zoom->host_id);
            if ($hostid !== '') {
                $rooms[] = [self::KIND_ZOOM, $hostid, ''];
            }
        }
        $row = $item['modulename'] === 'googlemeet' ? ($meets[$instance] ?? null) : null;
        if ($row && (int) $row->course === $courseid && ($viewable['googlemeet'][$instance] ?? 0) === $courseid) {
            $meet = self::meet((string) $row->url);
            if ($meet) {
                $rooms[] = [self::KIND_MEET, $meet[0], $meet[1]];
            }
        }
        $place = self::place((string) $item['location']);
        if ($place !== '') {
            $rooms[] = [self::KIND_PLACE, \core_text::strtolower($place), \core_text::substr($place, 0, self::LABEL_MAX)];
        }
        return $rooms;
    }

    /**
     * A place as it is compared: spaces trimmed and collapsed (the comparison lowers its case too).
     *
     * @param string $location The event's location, plain.
     * @return string Empty for no place.
     */
    public static function place(string $location): string {
        return trim(preg_replace('/\s+/u', ' ', $location) ?? '');
    }

    /**
     * A Meet link as it is compared, and its room code.
     *
     * @param string $url The room's link.
     * @return array|null [host and path lowered, without the scheme, the query or a trailing slash; the label: the code,
     *     else the host], or null for a link with no host or with nothing of it left as plain text.
     */
    public static function meet(string $url): ?array {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || empty($parts['host'])) {
            return null;
        }
        $host = \core_text::strtolower($parts['host']);
        $path = trim(\core_text::strtolower($parts['path'] ?? ''), '/');
        $segments = $path === '' ? [] : explode('/', $path);
        $code = $segments ? end($segments) : $host;
        // A code of markup alone is labelled by the host; a host of markup alone is no link to show.
        $label = self::meet_label($code) ?? self::meet_label($host);
        return $label === null ? null : [$host . '/' . $path, $label];
    }

    /**
     * A Meet room's label from a part of its link, as {@see zoom_label()} makes one: cleaned to plain text before it is
     * cut, so markup across the cut takes none of the text after it.
     *
     * @param string $part The code, or the host.
     * @return string|null Null when nothing is left of it.
     */
    private static function meet_label(string $part): ?string {
        $label = self::place(clean_param($part, PARAM_TEXT));
        return $label === '' ? null : \core_text::substr($label, 0, self::LABEL_MAX);
    }

    /**
     * A room's key: a keyed hash of its kind and value, so the value itself (a Zoom account's id) never leaves the
     * server and the same room has the same key in every answer of this site.
     *
     * @param string $kind The kind.
     * @param string $value The value compared.
     * @return string
     */
    private static function key(string $kind, string $value): string {
        $message = self::KEY_DOMAIN . $kind . '|' . $value;
        return $kind . '-' . substr(hash_hmac('sha256', $message, get_site_identifier()), 0, 20);
    }

    /**
     * A Zoom account's label: the name mod_zoom's own cache already holds for it (a cache read, never the Zoom API),
     * else "Zoom account N" in the order the answer meets the accounts. Nothing else of the cached account travels.
     *
     * @param string $hostid The account's id.
     * @param int $number Its place in the answer.
     * @return string Plain.
     */
    private static function zoom_label(string $hostid, int $number): string {
        if (\core_component::get_component_directory('mod_zoom') !== null) {
            try {
                // The key mod_zoom's zoom_get_user() writes the account under.
                $cached = \cache::make('mod_zoom', 'zoomuser')->get(sha1(strtolower($hostid)));
            } catch (\coding_exception $e) {
                $cached = false;
            }
            if (is_object($cached)) {
                $name = trim((string) ($cached->display_name ?? ''));
                if ($name === '') {
                    $name = trim(((string) ($cached->first_name ?? '')) . ' ' . ((string) ($cached->last_name ?? '')));
                }
                $name = self::place(clean_param($name, PARAM_TEXT));
                if ($name !== '') {
                    return \core_text::substr($name, 0, self::LABEL_MAX);
                }
            }
        }
        return get_string('calendar_guidezoomaccount', 'theme_dimensions', $number);
    }

    /**
     * The hosts' names, in the full form only where the viewer holds moodle/site:viewfullnames in every course the
     * host is shown for (the least of what those courses' lists would show).
     *
     * @param array $hosts User id => ['person' => record, 'courses' => course id => true].
     * @return array Rows of {id, name}, by name.
     */
    private static function host_names(array $hosts): array {
        $full = [];
        $rows = [];
        foreach ($hosts as $userid => $host) {
            $whole = true;
            foreach (array_keys($host['courses']) as $courseid) {
                if (!array_key_exists($courseid, $full)) {
                    $full[$courseid] = has_capability('moodle/site:viewfullnames', \core\context\course::instance($courseid));
                }
                $whole = $whole && $full[$courseid];
            }
            $rows[] = ['id' => (int) $userid, 'name' => fullname($host['person'], $whole)];
        }
        usort($rows, static function (array $a, array $b): int {
            return [\core_text::strtolower($a['name']), $a['id']] <=> [\core_text::strtolower($b['name']), $b['id']];
        });
        return $rows;
    }

    /**
     * The conflicts: per counted host and per room, a sweep over the items with a span in start order, two of them
     * clashing when they share at least {@see MINUTE}. A host counts for an item when the provider named it or when it
     * is the course's only contact; a point (no duration) never clashes.
     *
     * @param array $items The lensed items, by start.
     * @param array $entries Item id => its entry (hosts, named, rooms).
     * @return array Item id => the ids it clashes with, ascending, at most {@see CONFLICT_MAX}.
     */
    private static function conflicts(array $items, array $entries): array {
        $lists = [];
        foreach ($items as $item) {
            // A point shares no minute with anything, so the minute rule below already refuses it; it is left out here
            // only to keep the lists short (no test can tell the two apart, hence no mutation gate).
            if ($item['timeduration'] <= 0) {
                continue;
            }
            $entry = $entries[$item['id']];
            $span = [(int) $item['id'], (int) $item['timestart'], (int) $item['timestart'] + (int) $item['timeduration']];
            if ($entry['named'] || count($entry['hosts']) === 1) {
                foreach ($entry['hosts'] as $host) {
                    $lists['h' . $host][] = $span;
                }
            }
            foreach ($entry['rooms'] as $room) {
                $lists['r' . $room][] = $span;
            }
        }

        $clashes = [];
        foreach ($lists as $list) {
            // The items arrive in start order, so each list is sorted already.
            $active = [];
            foreach ($list as [$id, $start, $end]) {
                // Drop what ends less than a minute after this start: it can share no minute with this or a later item.
                $active = array_values(array_filter(
                    $active,
                    static fn(array $span): bool => $span[2] - $start >= self::MINUTE
                ));
                foreach ($active as [$other, , $otherend]) {
                    if ($other !== $id && min($end, $otherend) - $start >= self::MINUTE) {
                        $clashes[$id][$other] = true;
                        $clashes[$other][$id] = true;
                    }
                }
                $active[] = [$id, $start, $end];
            }
        }

        $answer = [];
        foreach ($clashes as $id => $others) {
            $ids = array_keys($others);
            sort($ids);
            $answer[$id] = array_slice($ids, 0, self::CONFLICT_MAX);
        }
        return $answer;
    }
}
