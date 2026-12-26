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

use mod_bigbluebuttonbn\instance;
use mod_bigbluebuttonbn\local\exceptions\bigbluebutton_exception;
use mod_bigbluebuttonbn\local\exceptions\server_not_available_exception;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\live\bigbluebuttonbn;
use theme_dimensions\local\calendar\live\googlemeet;
use theme_dimensions\local\calendar\live\jitsi;
use theme_dimensions\local\calendar\live\quiz;
use theme_dimensions\tests\recording_lock_factory;
use theme_dimensions\tests\scripted_bigbluebuttonbn;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * Each provider's evidence read at a fixed instant: Jitsi's heartbeats either side of 90 s, Google Meet's entries
 * either side of 10 minutes, BigBlueButton's meeting info mapped to a fact, and the shared cache answering for FRESH
 * seconds by its own stamp and reading again after it.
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
    public function test_the_cache_answers_for_fresh_seconds_then_reads_again(): void {
        global $DB;

        [$course, $teacher] = $this->course();
        $now = time();
        $quiz = self::getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $learner = self::getDataGenerator()->create_user();

        $this->assertSame('idle', $this->item($teacher, (int) $quiz->cmid, $now)['state']);
        // The stamp is the instant the read ended, which the wall clock may have moved a second past $now.
        $at = \cache::make('theme_dimensions', 'livestatus')->get('quiz_' . $quiz->id)['at'];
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
            $this->item($teacher, (int) $quiz->cmid, $at + live::FRESH - 1)['state'],
            'A hit: the stamp is FRESH - 1 seconds old.'
        );
        $this->assertSame(
            'live',
            $this->item($teacher, (int) $quiz->cmid, $at + live::FRESH)['state'],
            'A miss: the stamp is FRESH seconds old, the provider is read again.'
        );
        $stored = \cache::make('theme_dimensions', 'livestatus')->get('quiz_' . $quiz->id);
        $this->assertSame(['running', 'count', 'since', 'at'], array_keys($stored), 'Facts and their stamp only.');
        $this->assertSame(['running' => true, 'count' => 1, 'since' => null], self::fact_of($stored));
        $this->assert_stamped($at + live::FRESH, $stored);
    }

    /**
     * A fact outlives the Guide's poll: with FRESH at or below POLL_MS every poll finds its keys expired, so the keys a
     * budget left unread compete with the expired ones at every poll.
     *
     * @return void
     */
    public function test_fresh_outlasts_the_clients_poll(): void {
        $source = file_get_contents(__DIR__ . '/../../../js/esm/src/calendar/live.ts');
        $this->assertSame(1, preg_match('/export const POLL_MS = (\d+);/', (string) $source, $match), 'POLL_MS is found.');
        $this->assertGreaterThan((int) $match[1] / 1000, live::FRESH);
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
     * Google Meet's entries are read by the activity's own context, and never from before rooms::SESSION_MAX + EARLY ago:
     * in a session longer than that, an entry older than the floor is not read (nobody entered: idle), one just inside it
     * is (unknown); an entry row under the activity's instance id but another context is not read, the same row under
     * the activity's context is. Where mod_googlemeet is installed.
     *
     * @return void
     */
    public function test_google_meet_reads_its_own_context_from_a_floor(): void {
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
            'eventdate' => $now - 14 * HOURSECS,
            'duration' => 16 * HOURSECS,
            'timemodified' => $now,
        ]);
        $this->assertGreaterThan(rooms::SESSION_MAX, 16 * HOURSECS, 'A session longer than SESSION_MAX.');
        $modulecontext = \core\context\module::instance((int) $meet->cmid);
        $coursecontext = \core\context\course::instance((int) $course->id);
        $floor = $now - rooms::SESSION_MAX - googlemeet::EARLY;
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $user = self::getDataGenerator()->create_user();

        $old = $this->meet_entry($meet, (int) $course->id, (int) $user->id, $floor - MINSECS, (int) $modulecontext->id);
        $this->assertSame('idle', $this->item($teacher, (int) $meet->cmid, $now)['state'], 'Older than the floor.');
        $DB->set_field('logstore_standard_log', 'timecreated', $floor + MINSECS, ['id' => $old]);
        $cache->purge();
        $this->assertSame('unknown', $this->item($teacher, (int) $meet->cmid, $now)['state'], 'The control: inside it.');

        $DB->delete_records('logstore_standard_log', ['id' => $old]);
        $other = $this->meet_entry($meet, (int) $course->id, (int) $user->id, $now - MINSECS, (int) $coursecontext->id);
        $cache->purge();
        $this->assertSame('idle', $this->item($teacher, (int) $meet->cmid, $now)['state'], 'Another context.');
        $DB->set_field('logstore_standard_log', 'contextid', $modulecontext->id, ['id' => $other]);
        $cache->purge();
        $this->assertSame('live', $this->item($teacher, (int) $meet->cmid, $now)['state'], 'The control: its context.');
    }

    /**
     * Write one Google Meet room_entered row of the standard log.
     *
     * @param \stdClass $meet The activity.
     * @param int $courseid Its course.
     * @param int $userid Who entered.
     * @param int $at When.
     * @param int $contextid The row's context.
     * @return int The row's id.
     */
    private function meet_entry(\stdClass $meet, int $courseid, int $userid, int $at, int $contextid): int {
        global $DB;

        return (int) $DB->insert_record('logstore_standard_log', (object) [
            'eventname' => googlemeet::EVENT,
            'component' => 'mod_googlemeet',
            'action' => 'entered',
            'target' => 'room',
            'objecttable' => 'googlemeet',
            'objectid' => $meet->id,
            'crud' => 'r',
            'edulevel' => 2,
            'contextid' => $contextid,
            'contextlevel' => CONTEXT_MODULE,
            'contextinstanceid' => $meet->cmid,
            'userid' => $userid,
            'courseid' => $courseid,
            'anonymous' => 0,
            'timecreated' => $at,
        ]);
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
     * @param live\provider|null $provider The BigBlueButton adapter, the real one by default.
     * @return array Key => fact.
     */
    private function facts(array $requests, int $now, ?live\provider $provider = null): array {
        $method = new \ReflectionMethod(live::class, 'facts');
        return $method->invoke(null, $requests, ['bigbluebuttonbn' => $provider ?? new bigbluebuttonbn()], $now);
    }

    /**
     * The BigBlueButton adapter whose server and clock the test scripts.
     *
     * @return scripted_bigbluebuttonbn
     */
    private static function scripted(): scripted_bigbluebuttonbn {
        global $CFG;

        require_once($CFG->dirroot . '/theme/dimensions/tests/fixtures/scripted_bigbluebuttonbn.php');
        return new scripted_bigbluebuttonbn();
    }

    /**
     * Use the lock factory that writes down what it grants and releases.
     *
     * @return void
     */
    private static function record_locks(): void {
        global $CFG;

        require_once($CFG->dirroot . '/theme/dimensions/tests/fixtures/recording_lock_factory.php');
        recording_lock_factory::reset();
        $CFG->lock_factory = recording_lock_factory::class;
    }

    /**
     * Give mod_bigbluebuttonbn a server and a secret, without which the adapter is not readable.
     *
     * @return void
     */
    private static function serve_bigbluebutton(): void {
        set_config('bigbluebuttonbn_server_url', 'https://bbb.example.invalid/bigbluebutton/');
        set_config('bigbluebuttonbn_shared_secret', 'not-a-real-secret');
    }

    /**
     * A stored fact without its stamp.
     *
     * @param array $stored What the cache holds.
     * @return array The fact.
     */
    private static function fact_of(array $stored): array {
        unset($stored['at']);
        return $stored;
    }

    /**
     * Assert a stored fact was stamped at the end of a read that began at an instant and took under a second, which the
     * wall clock may still see tick over.
     *
     * @param int $begun The instant the read began.
     * @param array $stored What the cache holds.
     * @return void
     */
    private function assert_stamped(int $begun, array $stored): void {
        $this->assertContains($stored['at'], [$begun, $begun + 1], 'Stamped when the read ended.');
    }

    /**
     * The facts stored for some keys, as the cache holds them.
     *
     * @param string[] $keys The keys.
     * @return array Key => what is stored (false for nothing).
     */
    private static function stored(array $keys): array {
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $stored = [];
        foreach ($keys as $key) {
            $stored[$key] = $cache->get($key);
        }
        return $stored;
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
     * Under the budget, the keys never read go before the expired ones: with one key more than the budget, the one left
     * over by the first poll is read by the second, even when that poll finds every other key expired.
     *
     * @return void
     */
    public function test_keys_never_read_go_before_expired_ones_under_the_budget(): void {
        $now = time();
        $budget = live::REMOTE_BUDGET['bigbluebuttonbn'];
        $requests = $this->bigbluebutton_requests($budget + 1);
        $keys = array_keys($requests['bigbluebuttonbn']);
        $last = end($keys);

        $this->facts($requests, $now, self::scripted());
        $this->assertFalse(self::stored([$last])[$last], 'The first poll leaves one key over.');

        // One second more than FRESH: the first poll's stamps may be a second past $now.
        $this->facts($requests, $now + live::FRESH + 1, self::scripted());
        $stored = self::stored($keys);
        $this->assertIsArray($stored[$last], 'The second poll reads it, though every other key is expired.');
        $this->assert_stamped($now + live::FRESH + 1, $stored[$last]);
    }

    /**
     * A BigBlueButton server that is not available stops the read: one call, every key of the batch no evidence and
     * kept nowhere, and the backoff, not a stored answer, keeps the next polls within BACKOFF from calling it again. The
     * control: another failure of one meeting does not stop the read of the others.
     *
     * @return void
     */
    public function test_a_server_not_available_stops_the_read(): void {
        $now = time();
        $requests = $this->bigbluebutton_requests(5);
        $keys = array_keys($requests['bigbluebuttonbn']);

        $provider = self::scripted();
        $provider->throws[1] = new server_not_available_exception('general_error_no_answer', 'mod_bigbluebuttonbn');
        $facts = $this->facts($requests, $now, $provider);
        $this->assertCount(1, $provider->asked, 'One call.');
        $unknown = ['running' => null, 'count' => null, 'since' => null];
        foreach (self::stored($keys) as $key => $stored) {
            $this->assertSame($unknown, $facts[$key]);
            $this->assertFalse($stored, 'No evidence, kept nowhere.');
        }
        $again = self::scripted();
        $this->facts($requests, $now + bigbluebuttonbn::BACKOFF - 1, $again);
        $this->assertSame([], $again->asked, 'Not asked again within BACKOFF.');

        \cache::make('theme_dimensions', 'livestatus')->purge();
        $control = self::scripted();
        $control->throws[1] = new bigbluebutton_exception('general_error_no_answer');
        $this->facts($requests, $now, $control);
        $this->assertCount(count($keys), $control->asked, 'The control: one meeting failing is no stop.');
    }

    /**
     * A read begins no call past its deadline: with calls that take more than half of it, two are made and the keys
     * left are no evidence, kept nowhere, so the next read asks for them. The control: quick calls read every key.
     *
     * @return void
     */
    public function test_a_read_stops_at_its_deadline(): void {
        $now = time();
        $requests = $this->bigbluebutton_requests(5);
        $keys = array_keys($requests['bigbluebuttonbn']);

        $provider = self::scripted();
        $provider->takes = bigbluebuttonbn::DEADLINE / 2 + 0.01;
        $this->facts($requests, $now, $provider);
        $this->assertCount(2, $provider->asked, 'Two calls, then the deadline.');
        $stored = self::stored($keys);
        $this->assertFalse($stored[$keys[1]]['running'], 'A key read.');
        foreach (array_slice($keys, 2) as $key) {
            $this->assertFalse($stored[$key], 'Past the deadline: kept nowhere.');
        }
        $next = self::scripted();
        $this->facts($requests, $now + 1, $next);
        $this->assertCount(count($keys) - 2, $next->asked, 'The next read asks for the keys left, and only them.');

        \cache::make('theme_dimensions', 'livestatus')->purge();
        $control = self::scripted();
        $this->facts($requests, $now, $control);
        $this->assertCount(count($keys), $control->asked, 'The control: no deadline met.');
    }

    /**
     * A fact is stamped with the instant its read ended, not the one the request began: a read that took a second
     * stores facts a second younger.
     *
     * @return void
     */
    public function test_a_fact_is_stamped_when_its_read_ended(): void {
        $now = time();
        $requests = $this->bigbluebutton_requests(1);
        $key = array_key_first($requests['bigbluebuttonbn']);

        $provider = self::scripted();
        $provider->sleeps = 1;
        $this->facts($requests, $now, $provider);
        $this->assertGreaterThanOrEqual($now + 1, self::stored([$key])[$key]['at']);
    }

    /**
     * The locks of a batch are taken in one order, the keys sorted, whatever the order the course modules were asked in.
     *
     * @return void
     */
    public function test_locks_are_taken_in_one_order_whatever_the_order_asked(): void {
        self::record_locks();
        $now = time();
        $requests = $this->bigbluebutton_requests(4);
        $keys = array_keys($requests['bigbluebuttonbn']);
        $taken = static fn(): array => array_values(array_filter(
            recording_lock_factory::$log,
            static fn(string $entry): bool => str_starts_with($entry, 'get:')
        ));

        $this->facts($requests, $now, self::scripted());
        $asked = $taken();
        \cache::make('theme_dimensions', 'livestatus')->purge();
        recording_lock_factory::reset();
        $this->facts(['bigbluebuttonbn' => array_reverse($requests['bigbluebuttonbn'], true)], $now, self::scripted());
        $reversed = $taken();

        sort($keys, SORT_STRING);
        $this->assertSame(array_map(static fn(string $key): string => 'get:' . $key, $keys), $asked);
        $this->assertSame($asked, $reversed, 'The same order, asked the other way round.');
    }

    /**
     * A key another process read while this one waited for its lock is answered from the cache and its lock released at
     * once, before the other keys are locked and read; it is not read again.
     *
     * @return void
     */
    public function test_a_key_found_warm_under_its_lock_releases_it_at_once(): void {
        self::record_locks();
        $now = time();
        $requests = $this->bigbluebutton_requests(2);
        [$warm, $cold] = array_keys($requests['bigbluebuttonbn']);
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $this->assertSame([$warm => false, $cold => false], self::stored([$warm, $cold]), 'Both are misses.');
        recording_lock_factory::$ongranted = static function (string $resource) use ($cache, $warm, $now): void {
            if ($resource === $warm) {
                $cache->set($warm, ['running' => true, 'count' => 3, 'since' => $now - 60, 'at' => $now]);
            }
        };

        $provider = self::scripted();
        $facts = $this->facts($requests, $now, $provider);
        $this->assertSame(['running' => true, 'count' => 3, 'since' => $now - 60], $facts[$warm], 'From the cache.');
        $this->assertCount(1, $provider->asked, 'Only the cold key is read.');
        $log = recording_lock_factory::$log;
        $this->assertSame(['get:' . $warm, 'release:' . $warm, 'get:' . $cold, 'release:' . $cold], $log);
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

    /**
     * Under separate groups a viewer without moodle/site:accessallgroups is asked about their own groups only, never
     * group 0: core's join endpoints admit a meeting by groups_group_visible(), which refuses group 0 to that viewer.
     * A viewer in no group has no meeting to be told about: the room has no answer (unknown), never idle. The GROUPS cap
     * counts the viewer's list; a holder of the capability is asked about group 0 and every group, the control.
     *
     * @return void
     */
    public function test_bigbluebutton_keys_under_separate_groups_follow_the_viewer(): void {
        [$course, $teacher] = $this->course();
        $room = self::getDataGenerator()->create_module(
            'bigbluebuttonbn',
            ['course' => $course->id, 'groupmode' => SEPARATEGROUPS]
        );
        $groups = [];
        for ($i = 0; $i < 3; $i++) {
            $groups[] = (int) self::getDataGenerator()->create_group(['courseid' => $course->id])->id;
        }
        $member = self::getDataGenerator()->create_and_enrol($course, 'student');
        $outsider = self::getDataGenerator()->create_and_enrol($course, 'student');
        self::getDataGenerator()->create_group_member(['groupid' => $groups[1], 'userid' => $member->id]);
        $prefix = 'bigbluebuttonbn_' . $room->id . '_';
        $keys = function (\stdClass $viewer) use ($course, $room): ?array {
            $this->as_viewer($viewer);
            return (new bigbluebuttonbn())->keys(get_fast_modinfo($course)->get_cm((int) $room->cmid));
        };

        $cm = get_fast_modinfo($course)->get_cm((int) $room->cmid);
        $this->assertFalse(groups_group_visible(0, $course, $cm, (int) $member->id), 'Core\'s fact: group 0 is not theirs.');
        $this->assertSame([$prefix . $groups[1] => $groups[1]], $keys($member), 'A member: their group, no group 0.');
        $this->assertNull($keys($outsider), 'In no group: no answer.');
        $context = \core\context\module::instance((int) $room->cmid);
        $this->assertTrue(has_capability('moodle/site:accessallgroups', $context, $teacher), 'The teacher holds it.');
        $this->assertTrue(groups_group_visible(0, $course, $cm, (int) $teacher->id), 'Core\'s fact: group 0 is the teacher\'s.');
        $this->assertSame([0, ...$groups], array_values($keys($teacher)), 'The control: group 0 and every group.');

        $this->setAdminUser();
        for ($i = count($groups); $i <= bigbluebuttonbn::GROUPS; $i++) {
            self::getDataGenerator()->create_group(['courseid' => $course->id]);
        }
        $this->assertCount(1, $keys($member), 'The cap counts the viewer\'s groups.');
        $this->assertNull($keys($teacher), 'The control: every group is one too many.');
    }

    /**
     * A room under separate groups seen by a student in no group reads as unknown through the live answer, not as idle,
     * though its server says nothing runs; the same room under visible groups, the control, keeps group 0 for that
     * student and reads as idle.
     *
     * @return void
     */
    public function test_a_student_in_no_group_of_a_separate_groups_room_is_told_nothing(): void {
        [$course, $teacher] = $this->course();
        self::serve_bigbluebutton();
        $now = time();
        $room = self::getDataGenerator()->create_module('bigbluebuttonbn', [
            'course' => $course->id,
            'groupmode' => SEPARATEGROUPS,
            'openingtime' => $now - HOURSECS,
            'closingtime' => $now + HOURSECS,
        ]);
        $group = (int) self::getDataGenerator()->create_group(['courseid' => $course->id])->id;
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        // Every meeting stored idle and fresh, so no answer below needs a server.
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $idle = ['running' => false, 'count' => 0, 'since' => null, 'at' => $now];
        $cache->set('bigbluebuttonbn_' . $room->id . '_0', $idle);
        $cache->set('bigbluebuttonbn_' . $room->id . '_' . $group, $idle);

        $this->assertSame('unknown', $this->item($student, (int) $room->cmid, $now)['state'], 'Group 0 is not theirs.');

        $this->setAdminUser();
        \core_courseformat\formatactions::cm($course)->set_groupmode((int) $room->cmid, VISIBLEGROUPS);
        $this->assertSame('idle', $this->item($student, (int) $room->cmid, $now)['state'], 'The control: visible groups.');
        $this->assertSame('idle', $this->item($teacher, (int) $room->cmid, $now)['state'], 'And the teacher.');
    }

    /**
     * A group outside participation (core's groups_get_activity_allowed_groups() leaves it out) has no meeting: it is
     * never a key, whoever reads; a participation group of the same room, the control, is.
     *
     * @return void
     */
    public function test_bigbluebutton_keys_leave_out_a_group_outside_participation(): void {
        [$course, $teacher] = $this->course();
        $room = self::getDataGenerator()->create_module(
            'bigbluebuttonbn',
            ['course' => $course->id, 'groupmode' => VISIBLEGROUPS]
        );
        $taking = (int) self::getDataGenerator()->create_group(['courseid' => $course->id])->id;
        $apart = (int) self::getDataGenerator()->create_group(['courseid' => $course->id, 'participation' => 0])->id;
        $cm = get_fast_modinfo($course)->get_cm((int) $room->cmid);
        $this->assertSame([$taking], array_map('intval', array_keys(groups_get_activity_allowed_groups($cm))), 'Core\'s fact.');

        $this->as_viewer($teacher);
        $keys = (new bigbluebuttonbn())->keys(get_fast_modinfo($course)->get_cm((int) $room->cmid));
        $prefix = 'bigbluebuttonbn_' . $room->id . '_';
        $this->assertArrayNotHasKey($prefix . $apart, $keys, 'Outside participation.');
        $this->assertSame([$prefix . '0' => 0, $prefix . $taking => $taking], $keys, 'The control: a participation group.');
    }

    /**
     * A course module with no keys is unknown, never idle: "every key says nothing runs" is no evidence when there is no
     * key. The control: one key saying nothing runs is idle.
     *
     * @return void
     */
    public function test_a_course_module_with_no_keys_is_unknown(): void {
        $combine = new \ReflectionMethod(live::class, 'combine');
        $unknown = ['running' => null, 'count' => null, 'since' => null];
        $this->assertSame($unknown, $combine->invoke(null, [], []));
        $idle = ['running' => false, 'count' => 0, 'since' => null];
        $this->assertSame($idle, $combine->invoke(null, ['k'], ['k' => $idle]), 'The control: one idle key.');
    }

    /**
     * Expired keys past the remote budget are read oldest first: with more expired keys than the budget, the ones read
     * longest ago are read now and as many of the newest wait, so no key stays unread behind keys that expire at every
     * poll.
     *
     * @return void
     */
    public function test_expired_keys_are_read_oldest_first_under_the_budget(): void {
        $now = time();
        $budget = live::REMOTE_BUDGET['bigbluebuttonbn'];
        $requests = $this->bigbluebutton_requests($budget + 5);
        $keys = array_keys($requests['bigbluebuttonbn']);
        $newest = array_slice($keys, 0, $budget);
        $oldest = array_slice($keys, $budget);
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $expired = ['running' => false, 'count' => 0, 'since' => null];
        foreach ($newest as $key) {
            $cache->set($key, $expired + ['at' => $now - live::FRESH - 1]);
        }
        foreach ($oldest as $key) {
            $cache->set($key, $expired + ['at' => $now - live::FRESH - 100]);
        }

        $provider = self::scripted();
        $this->facts($requests, $now, $provider);
        $this->assertCount($budget, $provider->asked, 'The budget.');
        $stored = self::stored($keys);
        foreach ($oldest as $key) {
            $this->assert_stamped($now, $stored[$key]);
        }
        $waiting = array_filter($newest, static fn(string $key): bool => $stored[$key]['at'] === $now - live::FRESH - 1);
        $this->assertCount(count($oldest), $waiting, 'The control: as many of the newest wait for the next poll.');
    }

    /**
     * A BigBlueButton server found not available holds every read of the provider for BACKOFF seconds: a second read,
     * of other keys, does not call it. The control: past the window, the same keys are read.
     *
     * @return void
     */
    public function test_a_server_not_available_holds_every_read_for_the_backoff(): void {
        $now = time();
        $first = $this->bigbluebutton_requests(2);
        $other = $this->bigbluebutton_requests(3);
        $later = $this->bigbluebutton_requests(3);

        $failing = self::scripted();
        $failing->throws[1] = new server_not_available_exception('general_error_no_answer', 'mod_bigbluebuttonbn');
        $this->facts($first, $now, $failing);
        $this->assertCount(1, $failing->asked, 'The failing call.');

        $held = self::scripted();
        $facts = $this->facts($other, $now + bigbluebuttonbn::BACKOFF - 1, $held);
        $this->assertSame([], $held->asked, 'Other keys, within the window: no call.');
        foreach ($facts as $fact) {
            $this->assertSame(['running' => null, 'count' => null, 'since' => null], $fact, 'No evidence.');
        }

        $control = self::scripted();
        $this->facts($later, $now + bigbluebuttonbn::BACKOFF, $control);
        $this->assertCount(3, $control->asked, 'The control: past the window, the server is called again.');
    }

    /**
     * The backoff runs from when the server was found not available, not from when the read began: a failing call that
     * hung for half a minute (core's BigBlueButton curl waits up to 30 seconds to connect and sets no total timeout)
     * still holds every read for BACKOFF seconds after it failed. The control: past that window, the server is called.
     *
     * @return void
     */
    public function test_the_backoff_runs_from_the_failure_not_from_the_read(): void {
        $now = time();
        $hang = 30;

        $failing = self::scripted();
        $failing->takes = $hang;
        $failing->throws[1] = new server_not_available_exception('general_error_no_answer', 'mod_bigbluebuttonbn');
        $this->facts($this->bigbluebutton_requests(1), $now, $failing);
        $this->assertCount(1, $failing->asked, 'The failing call, which hung.');
        $stored = \cache::make('theme_dimensions', 'livestatus')->get(bigbluebuttonbn::UNAVAILABLE_KEY);
        $this->assertSame(['at' => $now + $hang], $stored, 'Stamped when the call failed.');

        $held = self::scripted();
        $this->facts($this->bigbluebutton_requests(2), $now + $hang + bigbluebuttonbn::BACKOFF - 1, $held);
        $this->assertSame([], $held->asked, 'BACKOFF seconds after the failure, less one: no call.');

        $control = self::scripted();
        $this->facts($this->bigbluebutton_requests(2), $now + $hang + bigbluebuttonbn::BACKOFF, $control);
        $this->assertCount(2, $control->asked, 'The control: BACKOFF seconds after the failure, the server is called.');
    }

    /**
     * A meeting the server refused with an error other than "not found" is no evidence, and that answer is kept for the
     * cache's freshness like any other: the server would answer the same, so the next polls do not ask it again. The
     * controls: an unavailable server's keys, and a failure that is not the server's answer, are kept nowhere.
     *
     * @return void
     */
    public function test_a_meeting_the_server_refused_is_kept_as_no_evidence(): void {
        $now = time();
        $requests = $this->bigbluebutton_requests(3);
        $keys = array_keys($requests['bigbluebuttonbn']);
        $unknown = ['running' => null, 'count' => null, 'since' => null];

        $provider = self::scripted();
        $provider->throws[2] = new bigbluebutton_exception('general_error_no_answer');
        $facts = $this->facts($requests, $now, $provider);
        $this->assertCount(3, $provider->asked, 'Every meeting asked.');
        $this->assertSame($unknown, $facts[$keys[1]], 'No evidence.');
        $stored = self::stored([$keys[1]])[$keys[1]];
        $this->assertIsArray($stored, 'Kept.');
        $this->assertSame($unknown, array_diff_key($stored, ['at' => true]));
        $again = self::scripted();
        $this->facts($requests, $now + 1, $again);
        $this->assertSame([], $again->asked, 'Not asked again within the freshness.');

        \cache::make('theme_dimensions', 'livestatus')->purge();
        $control = self::scripted();
        $control->throws[1] = new server_not_available_exception('general_error_no_answer', 'mod_bigbluebuttonbn');
        $this->facts($requests, $now, $control);
        $this->assertFalse(self::stored([$keys[0]])[$keys[0]], 'The control: an unavailable server is kept nowhere.');

        \cache::make('theme_dimensions', 'livestatus')->purge();
        $local = self::scripted();
        $local->throws[2] = new \dml_read_exception('dmlreadexception');
        $facts = $this->facts($requests, $now, $local);
        $this->assertCount(3, $local->asked, 'One meeting failing locally is no stop.');
        $this->assertSame($unknown, $facts[$keys[1]], 'No evidence now.');
        $this->assertFalse(self::stored([$keys[1]])[$keys[1]], 'The control: a local failure is kept nowhere.');
        $this->assertIsArray(self::stored([$keys[0]])[$keys[0]], 'The keys read are kept.');
    }

    /**
     * A room whose instance is gone (its course module left behind) is no evidence, kept for the cache's freshness, and
     * the server is never asked for it. The control: with the instance there, the server is asked.
     *
     * @return void
     */
    public function test_a_room_whose_instance_is_gone_is_kept_as_no_evidence(): void {
        global $DB;
        $now = time();
        $requests = $this->bigbluebutton_requests(2);
        $keys = array_keys($requests['bigbluebuttonbn']);

        $control = self::scripted();
        $this->facts($requests, $now, $control);
        $this->assertCount(2, $control->asked, 'The control: the server is asked.');

        \cache::make('theme_dimensions', 'livestatus')->purge();
        $DB->delete_records('bigbluebuttonbn', ['id' => $requests['bigbluebuttonbn'][$keys[0]]['cm']->instance]);
        $provider = self::scripted();
        $facts = $this->facts($requests, $now, $provider);
        $this->assertSame([], $provider->asked, 'No call for a room with no instance.');
        foreach (self::stored($keys) as $key => $stored) {
            $this->assertNull($facts[$key]['running'], 'No evidence.');
            $this->assertIsArray($stored, 'Kept.');
            $this->assertNull($stored['running']);
        }
    }

    /**
     * A key the backoff left unanswered is not kept as no evidence: kept, it would read as fresh for FRESH seconds and
     * show a server back up as unknown well past the backoff. The first read after the backoff asks the server for the
     * same key; the control is that an answered read is kept.
     *
     * @return void
     */
    public function test_a_key_the_backoff_left_unanswered_is_asked_once_it_ends(): void {
        $now = time();
        $requests = $this->bigbluebutton_requests(1);
        $key = array_key_first($requests['bigbluebuttonbn']);
        \cache::make('theme_dimensions', 'livestatus')->set(bigbluebuttonbn::UNAVAILABLE_KEY, ['at' => $now]);
        $this->assertLessThan(live::FRESH, bigbluebuttonbn::BACKOFF, 'The case: a kept answer would outlive the backoff.');

        $held = self::scripted();
        $facts = $this->facts($requests, $now + bigbluebuttonbn::BACKOFF - 1, $held);
        $this->assertSame([], $held->asked, 'Held: no call.');
        $this->assertNull($facts[$key]['running'], 'Held: no evidence.');
        $this->assertFalse(self::stored([$key])[$key], 'Held: nothing kept.');

        $after = self::scripted();
        $facts = $this->facts($requests, $now + bigbluebuttonbn::BACKOFF, $after);
        $this->assertCount(1, $after->asked, 'The first read after the backoff asks the server.');
        $this->assertFalse($facts[$key]['running'], 'The server\'s answer.');
        $this->assertIsArray(self::stored([$key])[$key], 'The control: an answered key is kept.');
    }

    /**
     * BigBlueButton is a provider only where mod_bigbluebuttonbn has a server and a secret: without either nothing calls
     * a server that is not there.
     *
     * @return void
     */
    public function test_bigbluebutton_is_readable_with_a_server_and_a_secret(): void {
        $this->resetAfterTest();
        $provider = new bigbluebuttonbn();

        set_config('bigbluebuttonbn_server_url', '');
        set_config('bigbluebuttonbn_shared_secret', 'not-a-real-secret');
        $this->assertFalse($provider->readable(), 'No server.');
        set_config('bigbluebuttonbn_server_url', 'https://bbb.example.invalid/bigbluebutton/');
        set_config('bigbluebuttonbn_shared_secret', ' ');
        $this->assertFalse($provider->readable(), 'No secret.');
        self::serve_bigbluebutton();
        $this->assertTrue($provider->readable(), 'The control: both.');
        $this->assertInstanceOf(bigbluebuttonbn::class, live::provider('bigbluebuttonbn'));
    }

    /**
     * A recording-only BigBlueButton activity has no meeting: it is never read, whatever its window. The control is the
     * same window on a room.
     *
     * @return void
     */
    public function test_a_recording_only_bigbluebutton_is_never_read(): void {
        [$course, $teacher] = $this->course();
        self::serve_bigbluebutton();
        $now = time();
        $window = ['course' => $course->id, 'openingtime' => $now - HOURSECS, 'closingtime' => $now + HOURSECS];
        $recordings = self::getDataGenerator()->create_module(
            'bigbluebuttonbn',
            $window + ['type' => instance::TYPE_RECORDING_ONLY]
        );
        $room = self::getDataGenerator()->create_module('bigbluebuttonbn', $window + ['type' => instance::TYPE_ALL]);

        $this->assertSame('unknown', $this->item($teacher, (int) $recordings->cmid, $now)['state']);
        $key = 'bigbluebuttonbn_' . $recordings->id . '_0';
        $this->assertFalse(self::stored([$key])[$key], 'Not read.');
        $this->assertSame('idle', $this->item($teacher, (int) $room->cmid, $now)['state'], 'The control: a room.');
        $key = 'bigbluebuttonbn_' . $room->id . '_0';
        $this->assertIsArray(self::stored([$key])[$key], 'The control is read.');
    }

    /**
     * Jitsi's site-wide read of the occupied rooms with no schedule reads no more rows than the live service judges.
     * Where mod_jitsi is installed.
     *
     * @return void
     */
    public function test_the_unscheduled_read_stops_at_the_scan(): void {
        global $DB;

        $this->require_jitsi();
        [$course] = $this->course();
        $now = time();
        for ($i = 0; $i <= live::UNSCHEDULED_SCAN; $i++) {
            $id = $DB->insert_record('jitsi', (object) [
                'course' => $course->id,
                'name' => 'Room ' . $i,
                'intro' => '',
                'timecreated' => $now,
                'token' => '',
                'tokeninterno' => '',
            ]);
            $DB->insert_record('jitsi_presence', (object) [
                'jitsiid' => $id,
                'userid' => 0,
                'sessionhash' => str_pad((string) $i, 64, 'x'),
                'timecreated' => $now - 60,
                'timemodified' => $now - 5,
            ]);
        }
        $this->assertSame(live::UNSCHEDULED_SCAN + 1, $DB->count_records('jitsi', ['course' => $course->id]));
        $this->assertCount(live::UNSCHEDULED_SCAN, (new jitsi())->unscheduled($now));
    }

    /**
     * The site's occupied rooms with no schedule are read under one lock: while another process holds it nothing is
     * read and nothing listed; a list another process stored while this one waited is used as it is; with neither, the
     * room is read and listed. Where mod_jitsi is installed.
     *
     * @return void
     */
    public function test_the_unscheduled_rooms_are_read_under_a_lock(): void {
        global $DB;

        $this->require_jitsi();
        [$course, $teacher] = $this->course();
        self::record_locks();
        $now = time();
        $room = self::getDataGenerator()->create_module('jitsi', ['course' => $course->id, 'timeopen' => 0, 'timeclose' => 0]);
        $DB->insert_record('jitsi_presence', (object) [
            'jitsiid' => $room->id,
            'userid' => $teacher->id,
            'sessionhash' => str_repeat('u', 64),
            'timecreated' => $now - 60,
            'timemodified' => $now - 5,
        ]);
        $cache = \cache::make('theme_dimensions', 'livestatus');
        $unscheduled = function () use ($teacher, $now): array {
            $this->as_viewer($teacher);
            return live::answer(scope::for_live(), [], $now)['unscheduled'];
        };

        $held = \core\lock\lock_config::get_lock_factory(live::LOCK_TYPE)->get_lock('jitsi_unscheduled', 0);
        $this->assertNotFalse($held, 'The test holds the lock.');
        $this->assertSame([], $unscheduled(), 'Locked: nothing read.');
        $this->assertFalse($cache->get('jitsi_unscheduled'), 'Nothing stored.');
        $held->release();

        recording_lock_factory::reset();
        recording_lock_factory::$ongranted = static function (string $resource) use ($cache, $now): void {
            if ($resource === 'jitsi_unscheduled') {
                $cache->set('jitsi_unscheduled', ['rows' => [], 'at' => $now]);
            }
        };
        $this->assertSame([], $unscheduled(), 'Stored by another process while this one waited: not read again.');
        $this->assertSame(['get:jitsi_unscheduled', 'release:jitsi_unscheduled'], recording_lock_factory::$log);

        $cache->purge();
        recording_lock_factory::$ongranted = null;
        $listed = $unscheduled();
        $this->assertSame([(int) $room->cmid], array_column($listed, 'cmid'), 'The control: read and listed.');
    }

    /**
     * A scope built for another viewer is answered nothing, in the shape of every answer, even about an activity the
     * current user may see.
     *
     * The control is the same scope asked by the viewer it was built for. The other person holds the student's role in the
     * course without an enrolment, so core shows them the quiz while their own scope does not hold its course.
     *
     * Changes that must make it fail: the scope's viewer not compared with the current user.
     *
     * @return void
     */
    public function test_a_scope_of_another_viewer_is_answered_nothing(): void {
        [$course, $teacher] = $this->course();
        $now = time();
        $quiz = self::getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $cmid = (int) $quiz->cmid;
        $other = self::getDataGenerator()->create_user();
        self::getDataGenerator()->role_assign('student', $other->id, \core\context\course::instance((int) $course->id));

        $this->as_viewer($teacher);
        $scope = scope::for_live();
        $own = live::answer($scope, [$cmid], $now);
        $this->assertSame([$cmid], array_column($own['items'], 'cmid'), 'The control: its own viewer.');

        $this->as_viewer($other);
        $this->assertTrue(get_fast_modinfo($course)->get_cm($cmid)->uservisible, 'Precondition: core shows them the quiz.');
        $this->assertSame([], live::answer(scope::for_live(), [$cmid], $now)['items'], 'Precondition: not in their scope.');
        $answer = live::answer($scope, [$cmid], $now);
        $this->assertSame(['items' => [], 'unscheduled' => [], 'now' => $now], $answer);
        $this->assertSame(array_keys($own), array_keys($answer));
    }
}
