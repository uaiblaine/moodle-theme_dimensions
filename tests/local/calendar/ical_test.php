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
 * Theme Dimensions - Tests for the theme's copy of core's iCal feed
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use local_unlistedcourses\category_discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\source\core_events;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * The feed withholds what the theme's calendar withholds, and core's read of the same request does not.
 *
 * serve() reads the request, sends headers and ends it, so its parts are driven here: the token check, the feed of an
 * account and the withholding. The control of every withholding is core's own read with the arguments core's script
 * hands it for `preset_what=all` (calendar_get_legacy_events() over the user, the groups, the site and every category),
 * which still holds the event the theme leaves out.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(ical::class)]
#[CoversClass(core_events::class)]
final class ical_test extends \advanced_testcase {
    use fixture;

    /**
     * A student in no course, and an event in a listed and in an unlisted category, a few days ahead.
     *
     * @return array [student, event ids by name]
     */
    private function seed(): array {
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $top = $generator->create_category();
        $ids = [];
        foreach (['listed', 'unlisted'] as $name) {
            $category = $generator->create_category(['parent' => $top->id]);
            $ids[$name] = (int) $generator->create_event([
                'name' => "Fair of the {$name} category",
                'eventtype' => 'category',
                'categoryid' => $category->id,
                'courseid' => 0,
                'timestart' => time() + 3 * DAYSECS,
            ])->id;
            $ids[$name . 'category'] = (int) $category->id;
        }
        $this->set_category_state($ids['unlistedcategory'], category_discoverability::STATE_UNLISTED);
        $student = $generator->create_user();
        $this->as_viewer($student);
        return [$student, $ids];
    }

    /**
     * The ids core's script reads for `preset_what=all` over the next sixty days: the control.
     *
     * @param \stdClass $user The account.
     * @return int[]
     */
    private static function core_ids(\stdClass $user): array {
        global $CFG;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $events = calendar_get_legacy_events(
            time() - 432000,
            time() + 5184000,
            $user->id,
            false,
            [SITEID],
            false,
            true,
            true,
            0
        );
        return array_map('intval', array_column($events, 'id'));
    }

    /**
     * The event ids a serialised feed carries, read from its UID lines.
     *
     * @param string $feed The iCalendar text.
     * @return int[]
     */
    private static function feed_ids(string $feed): array {
        preg_match_all('~^UID:(\d+)@~m', $feed, $found);
        return array_map('intval', $found[1]);
    }

    /**
     * A withheld category's event is in core's read and not in the theme's feed; the admitted one is in both.
     *
     * @return void
     */
    public function test_a_withheld_categorys_event_is_left_out_of_the_feed(): void {
        $this->resetAfterTest();
        [$student, $ids] = $this->seed();

        $core = self::core_ids($student);
        $this->assertContains($ids['unlisted'], $core, 'The control: core\'s feed hands out the withheld category\'s event.');
        $this->assertContains($ids['listed'], $core);

        $feed = (string) ical::feed($student, (int) $student->id, 'all', 'recentupcoming', 0);
        $this->assertStringStartsWith('BEGIN:VCALENDAR', $feed);
        $this->assertContains($ids['listed'], self::feed_ids($feed), 'The admitted category\'s event stays.');
        $this->assertNotContains($ids['unlisted'], self::feed_ids($feed));
        $this->assertStringContainsString('SUMMARY:Fair of the listed category', $feed);
        $this->assertStringNotContainsString('unlisted', $feed);

        $categories = (string) ical::feed($student, (int) $student->id, 'categories', 'recentupcoming', 0);
        $this->assertSame([$ids['listed']], self::feed_ids($categories), 'The categories set withholds the same.');

        $this->set_category_state($ids['unlistedcategory'], category_discoverability::STATE_DEFAULT);
        $this->as_viewer($student);
        $again = self::feed_ids((string) ical::feed($student, (int) $student->id, 'all', 'recentupcoming', 0));
        $this->assertContains($ids['unlisted'], $again, 'Listed again, the event is back.');
    }

    /**
     * A hidden category's event is left out for a viewer who may not see the category, in the feed and in the filter.
     *
     * Core's own feed already drops it (its event factory asks the requesting user), so the filter is asserted on its
     * own too: the page applies core's visibility beside the unlisted rule ({@see core_events::shown_categories()}), and
     * the feed must not depend on core's factory for it. The controls: an admin and a holder of
     * moodle/category:viewhiddencategories keep the event.
     *
     * @return void
     */
    public function test_a_hidden_categorys_event_is_left_out_of_the_feed(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $hidden = $generator->create_category(['visible' => 0]);
        $event = (int) $generator->create_event([
            'name' => 'Fair of the hidden category',
            'eventtype' => 'category',
            'categoryid' => $hidden->id,
            'courseid' => 0,
            'timestart' => time() + 3 * DAYSECS,
        ])->id;
        $student = $generator->create_user();
        $manager = $generator->create_user();
        $role = (int) $generator->create_role();
        $systemid = \core\context\system::instance()->id;
        assign_capability('moodle/category:viewhiddencategories', CAP_ALLOW, $role, $systemid, true);
        role_assign($role, $manager->id, $systemid);
        $events = [$event => (object) ['id' => $event, 'categoryid' => (int) $hidden->id]];

        $this->as_viewer($student);
        $this->assertSame([], ical::admitted($events), 'The filter, as the student.');
        foreach (['all', 'categories'] as $what) {
            $feed = (string) ical::feed($student, (int) $student->id, $what, 'recentupcoming', 0);
            $this->assertNotContains($event, self::feed_ids($feed), "preset_what={$what}");
        }

        foreach ([get_admin(), $manager] as $viewer) {
            $this->as_viewer($viewer);
            $this->assertSame([$event], array_keys(ical::admitted($events)), 'The filter keeps it for ' . $viewer->id);
            $feed = (string) ical::feed($viewer, (int) $viewer->id, 'all', 'recentupcoming', 0);
            $this->assertContains($event, self::feed_ids($feed), 'The feed keeps it for ' . $viewer->id);
        }
    }

    /**
     * The feed's filter runs as the token's account, not as whoever the session held before.
     *
     * feed_as() sets the user first. The category is unlisted: core's feed does not withhold it (the control), the
     * theme's filter reads $USER, so a feed run while the admin holds the session must still withhold it from the
     * student the token named, and the reverse run exports it to the admin the token named.
     *
     * @return void
     */
    public function test_the_feed_runs_as_the_tokens_user(): void {
        global $USER;
        $this->resetAfterTest();
        [$student, $ids] = $this->seed();
        $admin = get_admin();
        $event = $ids['unlisted'];
        $this->assertContains($event, self::core_ids($student), 'The control: core hands the unlisted event out.');

        $this->as_viewer($admin);
        $feed = (string) ical::feed_as($student, (int) $student->id, 'all', 'recentupcoming', 0);
        $this->assertSame((int) $student->id, (int) $USER->id, 'The session is the token\'s account.');
        $this->assertNotContains($event, self::feed_ids($feed), 'Read as the student, though the admin held the session.');
        $this->assertContains($ids['listed'], self::feed_ids($feed));

        $this->as_viewer($student);
        $feed = (string) ical::feed_as($admin, (int) $admin->id, 'all', 'recentupcoming', 0);
        $this->assertSame((int) $admin->id, (int) $USER->id);
        $this->assertContains($event, self::feed_ids($feed), 'The control: read as the admin, who sees it, the event is there.');
    }

    /**
     * The withholding keeps the events of no category and drops those of a category that is gone; the keys are kept.
     *
     * @return void
     */
    public function test_the_withholding_keeps_what_names_no_category_and_drops_a_category_that_is_gone(): void {
        global $DB;
        $this->resetAfterTest();
        [$student, $ids] = $this->seed();
        $events = [
            11 => (object) ['id' => 11, 'categoryid' => 0],
            12 => (object) ['id' => 12, 'categoryid' => $ids['listedcategory']],
            13 => (object) ['id' => 13, 'categoryid' => $ids['unlistedcategory']],
            14 => (object) ['id' => 14, 'categoryid' => $ids['unlistedcategory'] + 1000],
        ];
        $this->assertSame([11, 12], array_keys(ical::admitted($events)));
        $none = [21 => (object) ['id' => 21, 'categoryid' => 0]];
        $before = (int) $DB->perf_get_reads();
        $kept = ical::admitted($none);
        $reads = (int) $DB->perf_get_reads() - $before;
        $this->assertSame($none, $kept, 'Nothing of a category: the events are kept.');
        $this->assertSame(0, $reads, 'Nothing of a category: no statement is run to ask about one.');
    }

    /**
     * A set or a period core does not accept is no feed: the script sends it to the export page.
     *
     * @return void
     */
    public function test_an_unknown_preset_is_no_feed(): void {
        $this->resetAfterTest();
        [$student] = $this->seed();
        $this->assertNull(ical::feed($student, (int) $student->id, 'everything', 'recentupcoming', 0));
        $this->assertNull(ical::feed($student, (int) $student->id, 'all', 'forever', 0));
        $this->assertNull(ical::feed($student, (int) $student->id, '', 'recentupcoming', 0));
        $this->assertNotNull(ical::feed($student, (int) $student->id, 'all', 'custom', 0), 'The control.');
    }

    /**
     * The token is core's: the user id with core's export token, or the old address's username with its hash.
     *
     * @return void
     */
    public function test_the_token_is_checked_as_core_checks_it(): void {
        global $CFG;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $this->resetAfterTest();
        $user = self::getDataGenerator()->create_user();
        $other = self::getDataGenerator()->create_user();
        $token = calendar_get_export_token($user);

        $this->assertSame((int) $user->id, (int) ical::authenticated((int) $user->id, '', $token)?->id);
        $this->assertNull(ical::authenticated((int) $user->id, '', calendar_get_export_token($other)), 'Another\'s token.');
        $this->assertNull(ical::authenticated((int) $user->id, '', 'abc'));
        $this->assertNull(ical::authenticated(0, '', $token), 'No account named.');
        $this->assertNull(ical::authenticated((int) $other->id + 1000, '', $token), 'No such account.');

        $record = \core_user::get_user((int) $user->id);
        $old = sha1($record->username . $record->password . $CFG->calendar_exportsalt);
        $this->assertSame((int) $user->id, (int) ical::authenticated(0, $record->username, $old)?->id, 'The old address.');
        $this->assertNull(ical::authenticated(0, $record->username, $token), 'The username takes its own hash.');
    }

    /**
     * A request carrying one account's id and another's username is never served as the id's account.
     *
     * The attacker's username and token beside the target's id used to resolve to the attacker for the token and to
     * the target's id for everything after it. With an id given, only the id names the account, so the attacker's
     * token (a mismatch for the target) is refused; each address alone is the control.
     *
     * @return void
     */
    public function test_an_id_and_a_username_of_two_accounts_are_refused(): void {
        global $CFG;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $attacker = $generator->create_user();
        $target = $generator->create_user();
        $old = sha1($attacker->username . \core_user::get_user($attacker->id)->password . $CFG->calendar_exportsalt);
        $own = calendar_get_export_token($attacker);

        $this->assertSame(
            (int) $attacker->id,
            (int) ical::authenticated(0, $attacker->username, $old)?->id,
            'Control: old address.'
        );
        $this->assertSame((int) $attacker->id, (int) ical::authenticated((int) $attacker->id, '', $own)?->id, 'Control: own id.');
        $this->assertSame(
            (int) $attacker->id,
            (int) ical::authenticated((int) $attacker->id, $attacker->username, $own)?->id,
            'Control: id and username of the same account.'
        );
        $this->assertNull(ical::authenticated((int) $target->id, $attacker->username, $old), 'The old hash with the target\'s id.');
        $this->assertNull(ical::authenticated((int) $target->id, $attacker->username, $own), 'The attacker\'s export token.');
    }

    /**
     * The feed reads the activities as the token's account, whatever id the request named.
     *
     * An activity the attacker sees and the target does not (an availability condition on the first name): the feed
     * served for the attacker through the request's door carries it. The control reads modinfo for the target's id, as
     * the request's `userid` used to be handed on, and loses it.
     *
     * @return void
     */
    public function test_the_feed_is_read_with_the_tokens_own_id(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $attacker = $generator->create_user(['firstname' => 'Attacker']);
        $target = $generator->create_user(['firstname' => 'Target']);
        $this->assertSame((int) $attacker->id + 1, (int) $target->id, 'The ids are adjacent: the gate reads the next one.');
        $course = $generator->create_course();
        $generator->enrol_user($attacker->id, $course->id, 'student');
        $generator->enrol_user($target->id, $course->id, 'student');
        $page = $generator->create_module('page', ['course' => $course->id]);
        $event = (int) $generator->create_event([
            'name' => 'Reading',
            'eventtype' => 'course',
            'courseid' => $course->id,
            'modulename' => 'page',
            'instance' => $page->id,
            'timestart' => time() + DAYSECS,
        ])->id;
        $DB->set_field('course_modules', 'availability', json_encode([
            'op' => '&',
            'c' => [['type' => 'profile', 'op' => 'isequalto', 'sf' => 'firstname', 'v' => 'Attacker']],
            'showc' => [false],
        ]), ['id' => $page->cmid]);
        rebuild_course_cache($course->id, true);

        $this->as_viewer($attacker);
        $served = (string) ical::feed_for_request($attacker, 'all', 'recentupcoming', 0);
        $this->assertContains($event, self::feed_ids($served), 'Served as the attacker, who sees the page.');

        $this->as_viewer($attacker);
        $misread = (string) ical::feed_as($attacker, (int) $target->id, 'all', 'recentupcoming', 0);
        $this->assertNotContains($event, self::feed_ids($misread), 'Control: modinfo of the target hides it.');
    }

    /**
     * The generated address carries the account's own id and a token that authenticates it, also from an old address.
     *
     * @return void
     */
    public function test_the_generated_address_names_the_token_account(): void {
        $this->resetAfterTest();
        $user = self::getDataGenerator()->create_user();

        $params = ical::export_params($user, 'all', 'weeknow', 0);
        $this->assertSame((int) $user->id, $params['userid']);
        $this->assertSame((int) $user->id, (int) ical::authenticated($params['userid'], '', $params['authtoken'])?->id);
        $this->assertArrayNotHasKey('course', $params);
        $this->assertSame(7, ical::export_params($user, 'all', 'weeknow', 7)['course']);
    }

    /**
     * An account in a state that ends its sessions has no feed with a token that still matches.
     *
     * The token is a hash of the id, the password and the site's salt, which none of these states changes, so the
     * state is checked after the token. Each case first proves the token still matches (the convenient fact), then that
     * the answer is the same null as a wrong token; the active account is the control.
     *
     * @return void
     */
    public function test_an_account_that_cannot_log_in_has_no_feed(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $states = [
            'suspended' => ['suspended' => 1],
            'nologin' => ['auth' => 'nologin'],
            'unconfirmed' => ['confirmed' => 0],
            'deleted' => ['deleted' => 1],
        ];
        $active = $generator->create_user();
        $token = calendar_get_export_token($active);
        $this->assertSame((int) $active->id, (int) ical::authenticated((int) $active->id, '', $token)?->id, 'Control.');
        $oldaddress = sha1($active->username . \core_user::get_user($active->id)->password . $CFG->calendar_exportsalt);
        $this->assertSame((int) $active->id, (int) ical::authenticated(0, $active->username, $oldaddress)?->id, 'Control.');

        foreach ($states as $name => $change) {
            $user = $generator->create_user();
            $DB->update_record('user', (object) (['id' => $user->id] + $change));
            \core_user::reset_caches();
            $record = \core_user::get_user($user->id);
            $token = calendar_get_export_token($record);
            $this->assertTrue(ical::token_matches(calendar_get_export_token($record), $token), $name);
            $this->assertNull(ical::authenticated((int) $user->id, '', $token), $name);
            $old = sha1($record->username . $record->password . $CFG->calendar_exportsalt);
            $this->assertNull(ical::authenticated(0, $record->username, $old), $name . ', old address');
        }

        // The real deletion, as core does it.
        $user = $generator->create_user();
        $before = calendar_get_export_token($user);
        delete_user($user);
        $record = \core_user::get_user($user->id);
        $this->assertSame($before, calendar_get_export_token($record), 'Deleting changes nothing the token is made of.');
        $this->assertNull(ical::authenticated((int) $user->id, '', $before), 'delete_user()');

        $guest = guest_user();
        $this->assertNull(ical::authenticated((int) $guest->id, '', calendar_get_export_token($guest)), 'The guest.');
    }

    /**
     * A course calendar's export reads the course only for an account that enters it, not one a role outlives.
     *
     * The convenient fact first: can_access_course() answers yes for a suspended or ended enrolment's holder and for a
     * non-enrolled account when a guest method has no password. Then the feed carries the course's event for an active
     * enrolment and for a non-enrolled administrator, and not for the other three, nor for an account whose feed is
     * read under another account's session.
     *
     * @return void
     */
    public function test_a_course_calendar_export_asks_who_enters_the_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $generator->enrol_user($generator->create_user()->id, $course->id, 'student');
        $guestinstance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'guest']);
        $DB->update_record('enrol', (object) ['id' => $guestinstance->id, 'status' => ENROL_INSTANCE_ENABLED, 'password' => '']);
        $event = (int) $generator->create_event([
            'name' => 'Course day',
            'eventtype' => 'course',
            'courseid' => $course->id,
            'timestart' => time() + DAYSECS,
        ])->id;
        $active = $generator->create_user();
        $suspended = $generator->create_user();
        $ended = $generator->create_user();
        $stranger = $generator->create_user();
        $generator->enrol_user($active->id, $course->id, 'student');
        $generator->enrol_user($suspended->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $generator->enrol_user($ended->id, $course->id, 'student', 'manual', time() - 2 * DAYSECS, time() - DAYSECS);
        $record = $DB->get_record('course', ['id' => $course->id]);

        foreach (['suspended' => $suspended, 'ended' => $ended, 'stranger' => $stranger] as $name => $user) {
            $this->as_viewer($user);
            $this->assertTrue(can_access_course($record, $user, '', true), $name . ': the convenient fact.');
            $feed = (string) ical::feed_as($user, (int) $user->id, 'all', 'recentupcoming', (int) $course->id);
            $this->assertNotContains($event, self::feed_ids($feed), $name);
        }
        foreach (['active' => $active, 'admin' => get_admin()] as $name => $user) {
            $this->as_viewer($user);
            $feed = (string) ical::feed_as($user, (int) $user->id, 'all', 'recentupcoming', (int) $course->id);
            $this->assertContains($event, self::feed_ids($feed), $name . ': control.');
        }

        // The feed read for the stranger while the session is the administrator's, who enters the course (the control
        // above): the course is decided for the session, so a session that is not the account reads no course.
        $this->as_viewer(get_admin());
        $feed = (string) ical::feed($stranger, (int) $stranger->id, 'all', 'recentupcoming', (int) $course->id);
        $this->assertNotContains($event, self::feed_ids($feed), 'Another account\'s session.');
    }

    /**
     * A token that reads as zero in scientific notation is not every token that reads as zero.
     *
     * No account can be made to hold such a token (its SHA-1 would have to be found by search), so the comparison is
     * driven directly: core's `==` holds for every pair below and the theme's comparison for none of them.
     *
     * @return void
     */
    public function test_a_token_is_compared_as_a_string_never_as_a_number(): void {
        $issued = '0e' . str_repeat('1', 38);

        foreach (['0', '00', '0e0', '0e' . str_repeat('2', 38)] as $given) {
            $this->assertTrue($given == $issued, 'The control: PHP reads the pair as two zeros.');
            $this->assertFalse(ical::token_matches($issued, $given), $given);
        }
        $this->assertTrue(ical::token_matches($issued, $issued), 'The issued token itself.');
    }

    /**
     * Both of authenticated()'s checks go through token_matches(), and neither compares the token itself.
     *
     * The comparison's behaviour is the test above; this one reads the source, because no account can be given a token
     * that tells the two comparisons apart, so a call site put back to core's `==` would pass every request test.
     *
     * @return void
     */
    public function test_both_token_checks_go_through_the_strict_comparison(): void {
        $method = new \ReflectionMethod(ical::class, 'authenticated');
        $lines = file((string) $method->getFileName());
        $body = implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));

        $this->assertSame(2, substr_count($body, 'self::token_matches('), 'The user id check and the username check.');
        $this->assertStringContainsString(
            'self::token_matches(calendar_get_export_token($user), $authtoken)',
            $body
        );
        $this->assertStringContainsString('sha1($username . $user->password . $CFG->calendar_exportsalt)', $body);
        $this->assertStringContainsString('self::token_matches($issued, $authtoken)', $body);
        $this->assertDoesNotMatchRegularExpression('/\$authtoken\s*!?==?|!?==?\s*\$authtoken/', $body);
    }

    /**
     * The feed builds each course's modinfo once, however the events of more courses than modinfo caches interleave.
     *
     * Twelve courses (modinfo's static cache holds {@see \course_modinfo::MAX_CACHE_SIZE}), each with a page and two
     * events of it. The same feed is read with its events ordered by course and then interleaved across the courses
     * (course 1, 2, ... 12, 1, 2, ...), which in core's per-event shape evicts each course before its second event and
     * builds its modinfo again. Core's retrieval asks modinfo per event too, in date order, before the feed's loop and
     * outside the theme's reach (core_events::prime() says why), so the loop's cost is the feed's minus that
     * retrieval's, each from a cleared modinfo cache: the same in both orders. The control: the feed carries every event
     * but the hidden page's two, in both orders.
     *
     * @return void
     */
    public function test_the_feed_builds_each_courses_modinfo_once(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $student = $generator->create_user();
        $count = \course_modinfo::MAX_CACHE_SIZE + 2;
        $events = [];
        for ($i = 0; $i < $count; $i++) {
            $course = $generator->create_course();
            $generator->enrol_user($student->id, $course->id, 'student');
            $page = $generator->create_module('page', ['course' => $course->id]);
            foreach ([0, 1] as $round) {
                $events[$round][$i] = (int) $generator->create_event([
                    'name' => "Reading {$i}.{$round}",
                    'eventtype' => 'course',
                    'courseid' => $course->id,
                    'modulename' => 'page',
                    'instance' => $page->id,
                    'timestart' => time() + DAYSECS,
                ])->id;
            }
            if ($i === 0) {
                // Hidden in modinfo alone: set_coursemodule_visible() would hide the events too, and core's read drops those.
                $DB->set_field('course_modules', 'visible', 0, ['id' => $page->cmid]);
                rebuild_course_cache($course->id, true);
            }
        }
        $hidden = [$events[0][0], $events[1][0]];
        $expected = array_values(array_diff(array_merge($events[0], $events[1]), $hidden));
        sort($expected);
        $this->as_viewer($student);
        $courseids = array_merge(array_keys(enrol_get_users_courses($student->id, true, 'id')), [SITEID]);

        $read = function (callable $when) use ($DB, $student, $events, $courseids): array {
            foreach ($events as $round => $ids) {
                foreach ($ids as $i => $id) {
                    // Core's retrieval orders by timesort, then id: move both, or the order is the creation's.
                    $at = time() + DAYSECS + $when($round, $i) * MINSECS;
                    $DB->update_record('event', (object) ['id' => $id, 'timestart' => $at, 'timesort' => $at]);
                }
            }
            \course_modinfo::clear_instance_cache();
            $before = (int) $DB->perf_get_reads();
            calendar_get_legacy_events(
                time() - DAYSECS,
                time() + 5 * DAYSECS,
                $student->id,
                false,
                $courseids,
                false,
                true,
                true,
                0
            );
            $retrieval = (int) $DB->perf_get_reads() - $before;
            \course_modinfo::clear_instance_cache();
            $before = (int) $DB->perf_get_reads();
            $feed = (string) ical::feed($student, (int) $student->id, 'all', 'recentupcoming', 0);
            $reads = (int) $DB->perf_get_reads() - $before;
            $ids = self::feed_ids($feed);
            sort($ids);
            return [$reads - $retrieval, $ids];
        };
        $read(fn(int $round, int $i): int => $round * $count + $i);

        [$grouped, $groupedids] = $read(fn(int $round, int $i): int => $i * 2 + $round);
        [$interleaved, $interleavedids] = $read(fn(int $round, int $i): int => $round * $count + $i);

        $this->assertSame($expected, $groupedids, 'Control: the hidden page\'s events are left out, the rest are in.');
        $this->assertSame($expected, $interleavedids);
        $this->assertSame($grouped, $interleaved, 'Interleaving the courses builds no modinfo twice in the feed\'s loop.');
    }

    /**
     * The feed's groups are the ones core's per-course loop keeps, for a learner and for a teacher who sees hidden groups.
     *
     * Three courses, each with a group of every visibility the user belongs to. Core's script merges
     * groups_get_all_groups($courseid, $userid) over the enrolled courses: a learner loses the group whose visibility
     * is none, a teacher (moodle/course:viewhiddengroups) keeps it. A group of a course the user is not enrolled in
     * is left out by both. The batch must answer exactly that set.
     *
     * @return void
     */
    public function test_the_users_groups_are_the_ones_core_keeps(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $teacher = $generator->create_user();
        $courses = [];
        foreach ([1, 2, 3] as $i) {
            $course = $generator->create_course();
            $courses[(int) $course->id] = $course;
            $generator->enrol_user($learner->id, $course->id, 'student');
            $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
            foreach ([GROUPS_VISIBILITY_ALL, GROUPS_VISIBILITY_MEMBERS, GROUPS_VISIBILITY_OWN, GROUPS_VISIBILITY_NONE] as $v) {
                $group = $generator->create_group(['courseid' => $course->id, 'visibility' => $v]);
                $generator->create_group_member(['groupid' => $group->id, 'userid' => $learner->id]);
                $generator->create_group_member(['groupid' => $group->id, 'userid' => $teacher->id]);
            }
        }
        $elsewhere = $generator->create_course();
        $foreign = $generator->create_group(['courseid' => $elsewhere->id]);
        $generator->create_group_member(['groupid' => $foreign->id, 'userid' => $learner->id]);

        foreach (['learner' => [$learner, 9], 'teacher' => [$teacher, 12]] as $who => [$user, $count]) {
            $this->as_viewer($user);
            $core = [];
            foreach ($courses as $course) {
                $core = array_merge($core, array_keys(groups_get_all_groups($course->id, $user->id)));
            }
            $core = array_map('intval', $core);
            sort($core);
            $this->assertCount($count, $core, "Precondition ($who): core's count.");
            $this->assertSame($core, ical::user_group_ids((int) $user->id, array_keys($courses)), $who);
        }
    }

    /**
     * The feed reads the user's groups once, however many courses the user is enrolled in.
     *
     * A learner in three courses and in nine, a group in each, no event: the feed costs the same statements. Core's
     * loop asked one statement a course. The control: the learner's group event is in the feed.
     *
     * @return void
     */
    public function test_the_feed_reads_the_users_groups_once(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $reads = [];
        foreach ([3, 9] as $n) {
            $this->setAdminUser();
            $user = $generator->create_user();
            for ($i = 0; $i < $n; $i++) {
                $course = $generator->create_course();
                $generator->enrol_user($user->id, $course->id, 'student');
                $group = $generator->create_group(['courseid' => $course->id]);
                $generator->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
            }
            $event = (int) $generator->create_event([
                'name' => 'Group meeting',
                'eventtype' => 'group',
                'courseid' => $course->id,
                'groupid' => $group->id,
                'timestart' => time() + DAYSECS,
            ])->id;
            $this->as_viewer($user);
            $feed = (string) ical::feed($user, (int) $user->id, 'all', 'recentupcoming', 0);
            $this->assertContains($event, self::feed_ids($feed), "Control ($n courses): the group's event is in the feed.");
            $before = (int) $DB->perf_get_reads();
            ical::feed($user, (int) $user->id, 'all', 'recentupcoming', 0);
            $reads[$n] = (int) $DB->perf_get_reads() - $before;
        }
        $this->assertSame($reads[3], $reads[9], 'Nine courses read the groups as three do.');
    }

    /**
     * The activity check reads the course rows in one statement, however many courses hold an activity event.
     *
     * Three courses and nine, each with a page and an event of it, modinfo's static cache cleared (its shared cache
     * warm): the same statements. With a bare id, get_fast_modinfo() read each course row. The control: no event of
     * a visible page is left out.
     *
     * @return void
     */
    public function test_the_activity_check_reads_the_course_rows_once(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $user = $generator->create_user();
        $events = [];
        for ($i = 0; $i < 9; $i++) {
            $course = $generator->create_course();
            $generator->enrol_user($user->id, $course->id, 'student');
            $page = $generator->create_module('page', ['course' => $course->id]);
            $events[100 + $i] = (object) [
                'id' => 100 + $i,
                'courseid' => (int) $course->id,
                'modulename' => 'page',
                'instance' => (int) $page->id,
            ];
        }
        $this->as_viewer($user);
        // Twice: the first pass also loads contexts the access checks read once per request.
        ical::hidden_activity_events($events, (int) $user->id);
        \course_modinfo::clear_instance_cache();
        ical::hidden_activity_events($events, (int) $user->id);

        $reads = [];
        foreach ([3, 9] as $n) {
            \course_modinfo::clear_instance_cache();
            $before = (int) $DB->perf_get_reads();
            $hidden = ical::hidden_activity_events(array_slice($events, 0, $n, true), (int) $user->id);
            $reads[$n] = (int) $DB->perf_get_reads() - $before;
            $this->assertSame([], $hidden, "Control ($n courses): every page is visible.");
        }
        $this->assertSame($reads[3], $reads[9], 'Nine courses read their rows as three do.');
    }
}
