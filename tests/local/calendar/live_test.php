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
 * Theme Dimensions - The Guide's live status: each provider's reading and the shared cache
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use mod_bigbluebuttonbn\local\exceptions\bigbluebutton_exception;
use mod_bigbluebuttonbn\local\exceptions\server_not_available_exception;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\live\bigbluebuttonbn;
use theme_dimensions\local\calendar\live\googlemeet;
use theme_dimensions\local\calendar\live\jitsi;
use theme_dimensions\local\calendar\live\quiz;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * Each provider's evidence read at a fixed instant: Jitsi's heartbeats either side of 90 s, Google Meet's entries
 * either side of 10 minutes, BigBlueButton's meeting info mapped to a fact, and the shared cache answering for a minute
 * by its own stamp and reading again after it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(live::class)]
#[CoversClass(jitsi::class)]
#[CoversClass(googlemeet::class)]
#[CoversClass(bigbluebuttonbn::class)]
#[CoversClass(quiz::class)]
final class live_test extends \advanced_testcase {
    use fixture;

    /**
     * A course with a teacher, the viewer of every reading.
     *
     * @return array [course, teacher]
     */
    private function course(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        $teacher = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        return [$course, $teacher];
    }

    /**
     * The live answer's item for one course module, as a viewer, at an instant.
     *
     * @param \stdClass $viewer The viewer.
     * @param int $cmid The course module.
     * @param int $now The instant.
     * @return array|null The item.
     */
    private function item(\stdClass $viewer, int $cmid, int $now): ?array {
        $this->as_viewer($viewer);
        $items = live::answer(scope::for_live(), [$cmid], $now)['items'];
        return $items ? $items[0] : null;
    }

    /**
     * Skip where mod_jitsi with its presence table is not installed.
     *
     * @return void
     */
    private function require_jitsi(): void {
        global $DB;
        if (!$DB->get_manager()->table_exists('jitsi_presence')) {
            $this->markTestSkipped('mod_jitsi with presence is not installed.');
        }
    }

    /**
     * A heartbeat 89 s old is a browser present; one 91 s old is not (presence::count()'s 90 s).
     *
     * @return void
     */
    public function test_jitsi_freshness_is_ninety_seconds(): void {
        global $DB;

        $this->require_jitsi();
        [$course, $teacher] = $this->course();
        $now = time();
        $rooms = [];
        foreach ([89, 91] as $age) {
            $room = self::getDataGenerator()->create_module('jitsi', [
                'course' => $course->id,
                'timeopen' => $now - HOURSECS,
                'timeclose' => $now + HOURSECS,
            ]);
            $DB->insert_record('jitsi_presence', (object) [
                'jitsiid' => $room->id,
                'userid' => $teacher->id,
                'sessionhash' => str_pad((string) $age, 64, 'x'),
                'timecreated' => $now - 600,
                'timemodified' => $now - $age,
            ]);
            $rooms[$age] = $room;
        }

        $fresh = $this->item($teacher, (int) $rooms[89]->cmid, $now);
        $this->assertSame(['live', 1, $now - 600], [$fresh['state'], $fresh['count'], $fresh['since']]);
        $stale = $this->item($teacher, (int) $rooms[91]->cmid, $now);
        $this->assertSame(['idle', 0], [$stale['state'], $stale['count']]);
        $this->assertArrayNotHasKey('since', $stale);
    }

    /**
     * A fact read is answered from the shared cache for FRESH seconds by its own stamp, whatever changed meanwhile, and
     * read again from the provider once it is FRESH seconds old.
     *
     * @return void
     */
    public function test_the_cache_answers_for_a_minute_then_reads_again(): void {
        global $DB;

        [$course, $teacher] = $this->course();
        $now = time();
        $quiz = self::getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $learner = self::getDataGenerator()->create_user();

        $this->assertSame('idle', $this->item($teacher, (int) $quiz->cmid, $now)['state']);
        $this->setAdminUser();
        $DB->insert_record('quiz_attempts', (object) [
            'quiz' => $quiz->id,
            'userid' => $learner->id,
            'attempt' => 1,
            'uniqueid' => 990001,
            'layout' => '',
            'state' => 'inprogress',
            'preview' => 0,
            'timestart' => $now,
            'timemodified' => $now,
        ]);
        $this->assertSame(
            'idle',
            $this->item($teacher, (int) $quiz->cmid, $now + live::FRESH - 1)['state'],
            'A hit: the stamp is FRESH - 1 seconds old.'
        );
        $this->assertSame(
            'live',
            $this->item($teacher, (int) $quiz->cmid, $now + live::FRESH)['state'],
            'A miss: the stamp is FRESH seconds old, the provider is read again.'
        );
        $stored = \cache::make('theme_dimensions', 'livestatus')->get('quiz_' . $quiz->id);
        $this->assertSame(
            ['running' => true, 'count' => 1, 'since' => null, 'at' => $now + live::FRESH],
            $stored,
            'Facts and their stamp only.'
        );
    }

    /**
     * A course module whose span does not touch now is asked nothing: unknown, with no fact stored.
     *
     * @return void
     */
    public function test_a_quiz_outside_its_window_is_not_read(): void {
        [$course, $teacher] = $this->course();
        $now = time();
        $quiz = self::getDataGenerator()->create_module('quiz', [
            'course' => $course->id,
            'timeopen' => $now + HOURSECS,
            'timeclose' => $now + 2 * HOURSECS,
        ]);

        $this->assertSame('unknown', $this->item($teacher, (int) $quiz->cmid, $now)['state']);
        $this->assertFalse(\cache::make('theme_dimensions', 'livestatus')->get('quiz_' . $quiz->id));
        $this->assertSame('idle', $this->item($teacher, (int) $quiz->cmid, $now + HOURSECS + 1)['state'], 'The control.');
    }

    /**
     * Google Meet: somebody who entered 5 minutes ago makes the session live; somebody who entered 15 minutes ago, in
     * the same session, leaves it unknown; nobody since the session's early window is idle; with the standard log store
     * off nothing is known. Where mod_googlemeet is installed.
     *
     * @return void
     */
    public function test_google_meet_entries(): void {
        global $DB;

        if (!$DB->get_manager()->table_exists('googlemeet_events')) {
            $this->markTestSkipped('mod_googlemeet is not installed.');
        }
        [$course, $teacher] = $this->course();
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        $now = time();
        $meet = self::getDataGenerator()->create_module('googlemeet', ['course' => $course->id]);
        $DB->delete_records('googlemeet_events', ['googlemeetid' => $meet->id]);
        $DB->insert_record('googlemeet_events', (object) [
            'googlemeetid' => $meet->id,
            'eventdate' => $now - 30 * MINSECS,
            'duration' => HOURSECS,
            'timemodified' => $now,
        ]);
        $context = \core\context\module::instance((int) $meet->cmid);
        $enter = static function (int $userid, int $at) use ($DB, $meet, $context, $course): void {
            $DB->insert_record('logstore_standard_log', (object) [
                'eventname' => googlemeet::EVENT,
                'component' => 'mod_googlemeet',
                'action' => 'entered',
                'target' => 'room',
                'objecttable' => 'googlemeet',
                'objectid' => $meet->id,
                'crud' => 'r',
                'edulevel' => 2,
                'contextid' => $context->id,
                'contextlevel' => CONTEXT_MODULE,
                'contextinstanceid' => $meet->cmid,
                'userid' => $userid,
                'courseid' => $course->id,
                'anonymous' => 0,
                'timecreated' => $at,
            ]);
        };

        $this->assertSame('idle', $this->item($teacher, (int) $meet->cmid, $now)['state'], 'Nobody entered.');
        $one = self::getDataGenerator()->create_user();
        $enter((int) $one->id, $now - 15 * MINSECS);
        \cache::make('theme_dimensions', 'livestatus')->purge();
        $this->assertSame('unknown', $this->item($teacher, (int) $meet->cmid, $now)['state'], 'Entered 15 min ago.');
        $two = self::getDataGenerator()->create_user();
        $enter((int) $two->id, $now - 5 * MINSECS);
        $enter((int) $two->id, $now - 4 * MINSECS);
        \cache::make('theme_dimensions', 'livestatus')->purge();
        $item = $this->item($teacher, (int) $meet->cmid, $now);
        $this->assertSame(['live', 1, 'entries'], [$item['state'], $item['count'], $item['evidence']], 'Distinct people.');

        set_config('enabled_stores', '', 'tool_log');
        \cache::make('theme_dimensions', 'livestatus')->purge();
        $this->assertSame('unknown', $this->item($teacher, (int) $meet->cmid, $now)['state'], 'The log store off.');
    }

    /**
     * The BigBlueButton server's getMeetingInfo answer maps to a fact of three keys: running with its participants and
     * start (milliseconds in the answer), or not running with none; nothing else of the answer is kept.
     *
     * @return void
     */
    public function test_bigbluebutton_meeting_info_maps_to_a_fact(): void {
        $running = [
            'running' => 'true',
            'participantCount' => '12',
            'startTime' => '1700000000000',
            'moderatorPW' => 'moderator-secret',
            'attendeePW' => 'attendee-secret',
        ];
        $this->assertSame(['running' => true, 'count' => 12, 'since' => 1700000000], bigbluebuttonbn::fact_of_info($running));
        $this->assertSame(
            ['running' => false, 'count' => 0, 'since' => null],
            bigbluebuttonbn::fact_of_info(['running' => 'false', 'participantCount' => '3'])
        );
    }

    /**
     * A failed BigBlueButton read: only the server's own "that meeting does not exist" is evidence that nothing runs;
     * a server that is unreachable, a checksum refusal and every other failure are no evidence, so they raise no alert.
     *
     * @return void
     */
    public function test_bigbluebutton_failures_are_evidence_only_when_the_server_says_not_found(): void {
        $this->assertSame(
            ['running' => false, 'count' => 0, 'since' => null],
            bigbluebuttonbn::fact_of_error(new bigbluebutton_exception(bigbluebuttonbn::NOT_FOUND))
        );
        $this->assertNull(bigbluebuttonbn::fact_of_error(new bigbluebutton_exception('general_error_no_answer')));
        $this->assertNull(
            bigbluebuttonbn::fact_of_error(new server_not_available_exception('general_error_no_answer', 'mod_bigbluebuttonbn'))
        );
        $this->assertNull(bigbluebuttonbn::fact_of_error(new \RuntimeException('curl failed')));
    }

    /**
     * Course modules' requests for the facts function: one BigBlueButton room asked under many keys.
     *
     * @param int $keys How many keys.
     * @return array Module => [key => request].
     */
    private function bigbluebutton_requests(int $keys): array {
        [$course] = $this->course();
        $room = self::getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm((int) $room->cmid);
        $requests = [];
        for ($i = 0; $i < $keys; $i++) {
            $requests['bigbluebuttonbn_' . $room->id . '_' . $i] = ['cm' => $cm, 'group' => 0, 'start' => 0];
        }
        return ['bigbluebuttonbn' => $requests];
    }

    /**
     * The live service's facts function, which is private: called as the answer calls it.
     *
     * @param array $requests Module => [key => request].
     * @param int $now The instant.
     * @return array Key => fact.
     */
    private function facts(array $requests, int $now): array {
        $method = new \ReflectionMethod(live::class, 'facts');
        return $method->invoke(null, $requests, $now);
    }

    /**
     * One request reads at most REMOTE_BUDGET keys from a provider that costs a network call per key: the rest are no
     * evidence now and are stored nowhere, so the next request reads them.
     *
     * @return void
     */
    public function test_a_remote_provider_is_read_for_a_bounded_number_of_keys(): void {
        $now = time();
        $requests = $this->bigbluebutton_requests(live::REMOTE_BUDGET['bigbluebuttonbn'] + 5);
        $keys = array_keys($requests['bigbluebuttonbn']);
        $cache = \cache::make('theme_dimensions', 'livestatus');

        $facts = $this->facts($requests, $now);
        $this->assertCount(count($keys), $facts, 'Every key has an answer.');
        $stored = array_filter($keys, static fn(string $key): bool => $cache->get($key) !== false);
        $this->assertCount(live::REMOTE_BUDGET['bigbluebuttonbn'], $stored, 'Only the budget was read.');
        $beyond = array_slice($keys, live::REMOTE_BUDGET['bigbluebuttonbn']);
        foreach ($beyond as $key) {
            $this->assertSame(['running' => null, 'count' => null, 'since' => null], $facts[$key]);
            $this->assertFalse($cache->get($key), 'Not stored: the next request reads it.');
        }

        $this->facts($requests, $now);
        $after = array_filter($keys, static fn(string $key): bool => $cache->get($key) !== false);
        $this->assertCount(count($keys), $after, 'The control: the keys left over are read by the next request.');
    }

    /**
     * A miss is read under the lock of its key: when another process holds it nothing is read and the key is no
     * evidence; once it is released the key is read and stored.
     *
     * @return void
     */
    public function test_a_miss_is_read_under_the_lock_of_its_key(): void {
        global $CFG;

        // The file factory conflicts inside one process, as two processes would on a shared store.
        $CFG->lock_factory = '\core\lock\file_lock_factory';
        $now = time();
        $requests = $this->bigbluebutton_requests(1);
        $key = array_key_first($requests['bigbluebuttonbn']);
        $cache = \cache::make('theme_dimensions', 'livestatus');

        $held = \core\lock\lock_config::get_lock_factory(live::LOCK_TYPE)->get_lock($key, 0);
        $this->assertNotFalse($held, 'The test holds the key.');
        $facts = $this->facts($requests, $now);
        $this->assertSame(['running' => null, 'count' => null, 'since' => null], $facts[$key]);
        $this->assertFalse($cache->get($key), 'The provider was not read.');
        $held->release();

        $this->facts($requests, $now);
        $this->assertNotFalse($cache->get($key), 'The control: unlocked, it is read and stored.');
        $again = \core\lock\lock_config::get_lock_factory(live::LOCK_TYPE)->get_lock($key, 0);
        $this->assertNotFalse($again, 'The read released its lock.');
        $again->release();
    }

    /**
     * A BigBlueButton room in group mode is one meeting per group: group 0 and each group, up to GROUPS; past it the room
     * has no answer. Without groups, one key.
     *
     * @return void
     */
    public function test_bigbluebutton_keys_follow_the_groups(): void {
        [$course] = $this->course();
        $plain = self::getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $course->id]);
        $grouped = self::getDataGenerator()->create_module(
            'bigbluebuttonbn',
            ['course' => $course->id, 'groupmode' => VISIBLEGROUPS]
        );
        $groups = [];
        for ($i = 0; $i < bigbluebuttonbn::GROUPS; $i++) {
            $groups[] = (int) self::getDataGenerator()->create_group(['courseid' => $course->id])->id;
        }
        $provider = new bigbluebuttonbn();
        $modinfo = get_fast_modinfo($course);

        $this->assertSame(['bigbluebuttonbn_' . $plain->id . '_0' => 0], $provider->keys($modinfo->get_cm((int) $plain->cmid)));
        $keys = $provider->keys($modinfo->get_cm((int) $grouped->cmid));
        $this->assertCount(bigbluebuttonbn::GROUPS + 1, $keys);
        $this->assertSame([0, ...$groups], array_values($keys));

        self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $this->assertNull($provider->keys(get_fast_modinfo($course)->get_cm((int) $grouped->cmid)), 'One group too many.');
    }
}
