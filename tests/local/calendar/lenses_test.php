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
 * Theme Dimensions - Tests for the Guide's Host and Room lenses and their conflicts
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * The lenses (docs/calendar/channels/STUDY.md, section 15): who hosts each session and which room it takes, per course
 * where the viewer holds the Guide's capability, and the sessions that clash on a counted host or an exclusive room.
 *
 * The optional modules' tables (mod_zoom, mod_googlemeet, mod_scheduler) are reached by configuration where the module is
 * not installed: a temporary table of the same name and the columns the lenses read, dropped after the test, so the
 * tests run on GitHub's CI, which installs none of them.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(lenses::class)]
final class lenses_test extends \advanced_testcase {
    use fixture;

    /** @var \xmldb_table[] The temporary tables a test made, dropped after it. */
    private array $temps = [];

    /**
     * Drop the temporary tables, then forget every memo.
     *
     * @return void
     */
    protected function tearDown(): void {
        global $DB;
        foreach ($this->temps as $table) {
            $DB->get_manager()->drop_table($table);
        }
        $this->temps = [];
        self::forget_calendar();
        parent::tearDown();
    }

    /**
     * The id of a core role.
     *
     * @param string $shortname The role's short name.
     * @return int
     */
    private static function role(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * A range item of a course's event, with exactly range::ITEM_KEYS.
     *
     * @param int $id The event id.
     * @param int $courseid The course.
     * @param int $start The start.
     * @param int $duration The duration in seconds.
     * @param array $more Fields that differ.
     * @return array
     */
    private static function item(int $id, int $courseid, int $start, int $duration, array $more = []): array {
        $item = [
            'id' => $id,
            'source' => 'core',
            'key' => keys::COURSE,
            'name' => "Event {$id}",
            'timestart' => $start,
            'timeduration' => $duration,
            'courseid' => $courseid,
            'categoryid' => 0,
            'groupid' => 0,
            'modulename' => '',
            'instance' => 0,
            'component' => '',
            'eventtype' => 'course',
            'location' => '',
            'url' => '',
            'actionevent' => false,
            'action' => null,
            'overdue' => false,
            'held' => false,
        ];
        foreach ($more as $key => $value) {
            $item[$key] = $value;
        }
        return range::item($item);
    }

    /**
     * A course with the given editing teachers, who are its contacts (coursecontact is the editing teacher's role).
     *
     * @param \stdClass[] $teachers The teachers.
     * @param int $categoryid The category, 0 for the default.
     * @return \stdClass The course.
     */
    private static function course_with(array $teachers, int $categoryid = 0): \stdClass {
        $generator = self::getDataGenerator();
        $course = $generator->create_course($categoryid ? ['category' => $categoryid] : []);
        foreach ($teachers as $teacher) {
            $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        }
        return $course;
    }

    /**
     * The site: the editing teacher's role is the course contact; the administrator looks.
     *
     * @return void
     */
    private function site(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('coursecontact', (string) self::role('editingteacher'));
        set_config('coursecontactduplicates', 0);
    }

    /**
     * An optional module's table: the real one where the module is installed, else a temporary one with these columns.
     *
     * @param string $name The table.
     * @param array $columns Column => 'int' or 'char'.
     * @return void
     */
    private function table(string $name, array $columns): void {
        global $DB;
        $dbman = $DB->get_manager();
        if ($dbman->table_exists($name)) {
            return;
        }
        $table = new \xmldb_table($name);
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        foreach ($columns as $column => $type) {
            if ($type === 'int') {
                $table->add_field($column, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            } else {
                $table->add_field($column, XMLDB_TYPE_CHAR, '255', null, null);
            }
        }
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $dbman->create_temp_table($table);
        $this->temps[] = $table;
    }

    /**
     * A Zoom meeting row, every column mod_zoom requires set.
     *
     * @param int $courseid The course.
     * @param string $hostid The Zoom account.
     * @return int Its id.
     */
    private function zoom(int $courseid, string $hostid): int {
        global $DB;
        $this->table('zoom', ['course' => 'int', 'meeting_id' => 'int', 'host_id' => 'char', 'name' => 'char']);
        $instance = (int) $DB->insert_record('zoom', (object) [
            'course' => $courseid,
            'meeting_id' => 123456789,
            'host_id' => $hostid,
            'name' => 'Meeting',
        ]);
        $this->activity('zoom', $courseid, $instance);
        return $instance;
    }

    /**
     * The course module of an optional module's instance, so the instance has a module context. Where the module is not
     * installed, its modules row and its `view` capability (allowed to the manager role, as the module's archetypes would)
     * are stood in for, as its tables are.
     *
     * @param string $modname The module.
     * @param int $courseid The course.
     * @param int $instance The instance.
     * @return int The course module id.
     */
    private function activity(string $modname, int $courseid, int $instance): int {
        global $DB;
        $module = $DB->get_field('modules', 'id', ['name' => $modname]);
        if (!$module) {
            $module = $DB->insert_record('modules', (object) ['name' => $modname, 'visible' => 1]);
        }
        if (!$DB->record_exists('capabilities', ['name' => "mod/{$modname}:view"])) {
            $DB->insert_record('capabilities', (object) [
                'name' => "mod/{$modname}:view",
                'captype' => 'read',
                'contextlevel' => CONTEXT_MODULE,
                'component' => "mod_{$modname}",
                'riskbitmask' => 0,
            ]);
            // The module's own db/access.php would grant it to the manager archetype; nothing does for a stand-in.
            assign_capability(
                "mod/{$modname}:view",
                CAP_ALLOW,
                (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST),
                \core\context\system::instance()->id,
                true
            );
            accesslib_clear_all_caches_for_unit_testing();
        }
        return (int) $DB->insert_record('course_modules', (object) [
            'course' => $courseid,
            'module' => $module,
            'instance' => $instance,
            'section' => 0,
            'added' => time(),
        ]);
    }

    /**
     * The course module id of an instance the helpers made.
     *
     * @param string $modname The module.
     * @param int $instance The instance.
     * @return int
     */
    private function cmid(string $modname, int $instance): int {
        global $DB;
        return (int) $DB->get_field_sql(
            'SELECT cm.id FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module
              WHERE m.name = :name AND cm.instance = :instance',
            ['name' => $modname, 'instance' => $instance],
            MUST_EXIST
        );
    }

    /**
     * A viewer who is no administrator and holds the Guide: a manager at the site, whose `view` capability of a module
     * an override can prohibit.
     *
     * @return \stdClass
     */
    private function guide_viewer(): \stdClass {
        global $DB;
        $user = self::getDataGenerator()->create_user();
        role_assign(
            (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST),
            $user->id,
            \core\context\system::instance()->id
        );
        accesslib_clear_all_caches_for_unit_testing();
        return $user;
    }

    /**
     * Prohibit a module's `view` capability to the manager role in one activity.
     *
     * @param string $modname The module.
     * @param int $cmid The activity.
     * @return void
     */
    private function prohibit_view(string $modname, int $cmid): void {
        global $DB;
        assign_capability(
            "mod/{$modname}:view",
            CAP_PROHIBIT,
            (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST),
            \core\context\module::instance($cmid)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
    }

    /**
     * A Google Meet row, every column mod_googlemeet requires set.
     *
     * @param int $courseid The course.
     * @param string $url The room's link.
     * @param int $creator The Moodle user who owns the organiser account, 0 for none.
     * @return int Its id.
     */
    private function meet(int $courseid, string $url, int $creator = 0): int {
        global $DB;
        $this->table('googlemeet', [
            'course' => 'int',
            'name' => 'char',
            'originalname' => 'char',
            'url' => 'char',
            'creatoruserid' => 'int',
        ]);
        $instance = (int) $DB->insert_record('googlemeet', (object) [
            'course' => $courseid,
            'name' => 'Room',
            'originalname' => 'Room',
            'url' => $url,
            'creatoruserid' => $creator,
        ]);
        $this->activity('googlemeet', $courseid, $instance);
        return $instance;
    }

    /**
     * A scheduler slot row, every column mod_scheduler requires set.
     *
     * @param int $schedulerid The scheduler.
     * @param int $teacherid The slot's teacher.
     * @return int Its id.
     */
    private function slot(int $schedulerid, int $teacherid): int {
        global $DB;
        $this->table('scheduler_slots', [
            'schedulerid' => 'int',
            'starttime' => 'int',
            'duration' => 'int',
            'teacherid' => 'int',
            'appointmentlocation' => 'char',
        ]);
        return (int) $DB->insert_record('scheduler_slots', (object) [
            'schedulerid' => $schedulerid,
            'starttime' => self::at(3, 10),
            'duration' => 3600,
            'teacherid' => $teacherid,
            'appointmentlocation' => '',
        ]);
    }

    /**
     * One item's lens entry, by id.
     *
     * @param array $lenses The block.
     * @param int $id The item.
     * @return array|null
     */
    private static function entry(array $lenses, int $id): ?array {
        foreach ($lenses['items'] as $entry) {
            if ($entry['id'] === $id) {
                return $entry;
            }
        }
        return null;
    }

    /**
     * The names of the hosts an item's entry names.
     *
     * @param array $lenses The block.
     * @param int $id The item.
     * @return string[]
     */
    private static function host_names(array $lenses, int $id): array {
        $names = array_column($lenses['hosts'], 'name', 'id');
        return array_map(static fn(int $host): string => $names[$host], self::entry($lenses, $id)['hosts'] ?? []);
    }

    /**
     * Two co-teachers of one course share every session: neither is counted, so two overlapping sessions are no
     * conflict. The same two sessions with one teacher, its sole contact, are a conflict on both bars.
     *
     * @return void
     */
    public function test_a_co_teacher_pair_is_no_conflict_and_a_sole_contact_is(): void {
        $this->site();
        $generator = self::getDataGenerator();
        $ana = $generator->create_user(['firstname' => 'Ana', 'lastname' => 'One']);
        $bea = $generator->create_user(['firstname' => 'Bea', 'lastname' => 'Two']);
        $pair = self::course_with([$ana, $bea]);
        $items = [
            self::item(1, (int) $pair->id, self::at(3, 10), 3600),
            self::item(2, (int) $pair->id, self::at(3, 10) + 1800, 3600),
        ];

        $shared = lenses::of($items);
        // The force: both sessions do name both teachers.
        $this->assertEqualsCanonicalizing(['Ana One', 'Bea Two'], self::host_names($shared, 1));
        $this->assertEqualsCanonicalizing(['Ana One', 'Bea Two'], self::host_names($shared, 2));
        $this->assertFalse(self::entry($shared, 1)['named']);
        $this->assertSame([], self::entry($shared, 1)['conflicts'], 'Co-teachers are never double-booked.');
        $this->assertSame([], self::entry($shared, 2)['conflicts']);

        // The control: Bea leaves, Ana is the sole contact, and the same two sessions clash.
        $enrol = enrol_get_plugin('manual');
        $instance = array_values(enrol_get_instances((int) $pair->id, true))[0];
        $enrol->unenrol_user($instance, (int) $bea->id);
        \cache::make('core', 'coursecontacts')->purge();
        $sole = lenses::of($items);
        $this->assertSame(['Ana One'], self::host_names($sole, 1));
        $this->assertSame([2], self::entry($sole, 1)['conflicts']);
        $this->assertSame([1], self::entry($sole, 2)['conflicts']);
    }

    /**
     * A point (no duration) and an open room never clash, even at the very minute of a session sharing their room; two
     * spans clash from one shared minute on and not below it.
     *
     * @return void
     */
    public function test_a_point_and_an_open_room_never_conflict_and_a_minute_is_the_threshold(): void {
        $this->site();
        $course = self::course_with([]);
        $id = (int) $course->id;
        $ten = self::at(3, 10);
        $items = [
            self::item(1, $id, $ten, 3600, ['location' => 'Lab 4']),
            self::item(2, $id, $ten + 600, 0, ['location' => 'Lab 4']),
            self::item(3, $id, $ten + 900, 0, ['location' => 'Lab 4', 'modulename' => 'jitsi', 'eventtype' => 'open']),
            self::item(4, $id, $ten + 3570, 3600, ['location' => 'Lab 4']),
        ];
        // A span of thirty seconds inside item 1: the active list keeps item 1, so only the minute rule refuses it.
        $short = self::item(5, $id, $ten + 1200, 30, ['location' => 'Lab 4']);
        $lenses = lenses::of([$items[0], $items[1], $items[2], $short, $items[3]]);
        foreach ([2, 3] as $point) {
            $this->assertSame([], self::entry($lenses, $point)['conflicts'], "Item {$point} has no span.");
            $this->assertCount(1, self::entry($lenses, $point)['rooms'], "Item {$point} is in the room all the same.");
        }
        $this->assertSame([], self::entry($lenses, 1)['conflicts'], 'Thirty seconds shared is no conflict.');
        $this->assertSame([], self::entry($lenses, 4)['conflicts']);
        $this->assertSame([], self::entry($lenses, 5)['conflicts'], 'Thirty seconds inside a session is no conflict.');

        // The control: a whole minute shared, at the end of item 1 and by a span of one minute inside it.
        $items[3] = self::item(4, $id, $ten + 3540, 3600, ['location' => 'Lab 4']);
        $short = self::item(5, $id, $ten + 1200, 60, ['location' => 'Lab 4']);
        $minute = lenses::of([$items[0], $items[1], $items[2], $short, $items[3]]);
        $this->assertSame([4, 5], self::entry($minute, 1)['conflicts']);
        $this->assertSame([1], self::entry($minute, 4)['conflicts']);
        $this->assertSame([1], self::entry($minute, 5)['conflicts']);
    }

    /**
     * A place is one room however it is spaced or cased, labelled with the first spelling met; another place is another
     * room, and two sessions in different places do not clash.
     *
     * @return void
     */
    public function test_the_same_place_spelled_twice_is_one_room(): void {
        $this->site();
        $id = (int) self::course_with([])->id;
        $ten = self::at(3, 10);
        $items = [
            self::item(1, $id, $ten, 3600, ['location' => 'Sala  101']),
            self::item(2, $id, $ten + 600, 3600, ['location' => " sala 101\t"]),
            self::item(3, $id, $ten + 600, 3600, ['location' => 'Sala 102']),
        ];
        $lenses = lenses::of($items);
        $one = self::entry($lenses, 1)['rooms'];
        $this->assertSame($one, self::entry($lenses, 2)['rooms'], 'One room.');
        $this->assertNotSame($one, self::entry($lenses, 3)['rooms'], 'The control: another place.');
        $rooms = array_column($lenses['rooms'], null, 'key');
        $this->assertSame('Sala 101', $rooms[$one[0]]['label']);
        $this->assertSame('place', $rooms[$one[0]]['kind']);
        $this->assertSame([2], self::entry($lenses, 1)['conflicts']);
        $this->assertSame([], self::entry($lenses, 3)['conflicts'], 'Another place, no clash.');
    }

    /**
     * A Zoom account is a room: its key is a hash and its label the cache's name or "Zoom account N", so the account's
     * own id never reaches the answer; two meetings of one account clash, of two accounts do not.
     *
     * @return void
     */
    public function test_the_zoom_host_id_never_leaves_the_server(): void {
        $this->site();
        $id = (int) self::course_with([])->id;
        $secret = 'KDcuGIm1QgePTO8WbOqwIQ';
        $first = $this->zoom($id, $secret);
        $second = $this->zoom($id, $secret);
        $other = $this->zoom($id, 'Zx9OtherAccount77');
        $ten = self::at(3, 10);
        $zoom = ['modulename' => 'zoom', 'eventtype' => 'zoom'];
        $items = [
            self::item(1, $id, $ten, 3600, $zoom + ['instance' => $first]),
            self::item(2, $id, $ten + 600, 3600, $zoom + ['instance' => $second]),
            self::item(3, $id, $ten + 600, 3600, $zoom + ['instance' => $other]),
        ];
        $lenses = lenses::of($items);
        $json = json_encode($lenses);
        $this->assertStringNotContainsStringIgnoringCase($secret, $json);
        $this->assertStringNotContainsStringIgnoringCase('Zx9OtherAccount77', $json);
        $this->assertStringNotContainsString(sha1(strtolower($secret)), $json, 'Nor mod_zoom\'s own cache key.');
        $rooms = array_column($lenses['rooms'], null, 'key');
        $key = self::entry($lenses, 1)['rooms'][0];
        $this->assertSame('zoom', $rooms[$key]['kind']);
        $this->assertSame(get_string('calendar_guidezoomaccount', 'theme_dimensions', 1), $rooms[$key]['label']);
        $this->assertSame([$key], self::entry($lenses, 2)['rooms'], 'One account, one room.');
        $this->assertNotSame([$key], self::entry($lenses, 3)['rooms'], 'The control: another account.');
        $this->assertSame([2], self::entry($lenses, 1)['conflicts']);
        $this->assertSame([1], self::entry($lenses, 2)['conflicts']);
        $this->assertSame([], self::entry($lenses, 3)['conflicts']);
    }

    /**
     * Where mod_zoom is installed, an account its own cache already names is labelled with that name, and nothing else
     * of the cached account (its email) travels; the cache is read, never the Zoom API.
     *
     * @return void
     */
    public function test_a_zoom_account_the_cache_names_is_labelled_with_its_name(): void {
        if (\core_component::get_component_directory('mod_zoom') === null) {
            $this->markTestSkipped('mod_zoom is not installed: its cache does not exist.');
        }
        $this->site();
        $id = (int) self::course_with([])->id;
        $hostid = 'KDcuGIm1QgePTO8WbOqwIQ';
        \cache::make('mod_zoom', 'zoomuser')->set(sha1(strtolower($hostid)), (object) [
            'id' => $hostid,
            'first_name' => 'Studio',
            'last_name' => 'Two',
            'email' => 'studio2@example.com',
        ]);
        $lenses = lenses::of([self::item(1, $id, self::at(3, 10), 3600, [
            'modulename' => 'zoom',
            'eventtype' => 'zoom',
            'instance' => $this->zoom($id, $hostid),
        ])]);
        $this->assertSame('Studio Two', $lenses['rooms'][0]['label']);
        $this->assertStringNotContainsString('studio2@example.com', json_encode($lenses));
        $this->assertStringNotContainsString($hostid, json_encode($lenses));
    }

    /**
     * A Meet room is its link, compared without case or a trailing slash and labelled with its code; the organiser's
     * Moodle account, when known, is the session's named host, and a deleted one falls back to the course's contacts; a
     * room of another course is neither host nor room of the item.
     *
     * @return void
     */
    public function test_a_meet_room_and_its_named_host(): void {
        $this->site();
        $generator = self::getDataGenerator();
        $tia = $generator->create_user(['firstname' => 'Tia', 'lastname' => 'Teacher']);
        $owner = $generator->create_user(['firstname' => 'Olga', 'lastname' => 'Owner']);
        $gone = $generator->create_user(['firstname' => 'Gil', 'lastname' => 'Gone']);
        $course = self::course_with([$tia]);
        $id = (int) $course->id;
        $ten = self::at(3, 10);
        $meet = ['modulename' => 'googlemeet', 'eventtype' => 'googlemeet_start'];
        $first = $this->meet($id, 'https://meet.google.com/abc-defg-hij', (int) $owner->id);
        $second = $this->meet($id, 'https://MEET.google.com/ABC-defg-hij/', (int) $gone->id);
        $foreign = $this->meet((int) self::course_with([])->id, 'https://meet.google.com/xyz-abcd-efg', (int) $owner->id);
        $items = [
            self::item(1, $id, $ten, 3600, $meet + ['instance' => $first]),
            self::item(2, $id, $ten + 600, 3600, $meet + ['instance' => $second]),
            self::item(3, $id, $ten + 7200, 3600, $meet + ['instance' => $foreign]),
        ];
        delete_user($gone);

        $lenses = lenses::of($items);
        $this->assertSame(['Olga Owner'], self::host_names($lenses, 1));
        $this->assertTrue(self::entry($lenses, 1)['named']);
        $this->assertSame(['Tia Teacher'], self::host_names($lenses, 2), 'A deleted organiser: the course\'s contacts.');
        $this->assertFalse(self::entry($lenses, 2)['named']);
        $room = self::entry($lenses, 1)['rooms'];
        $this->assertSame($room, self::entry($lenses, 2)['rooms'], 'One link, one room.');
        $rooms = array_column($lenses['rooms'], null, 'key');
        $this->assertSame(['abc-defg-hij', 'meet'], [$rooms[$room[0]]['label'], $rooms[$room[0]]['kind']]);
        $this->assertSame([2], self::entry($lenses, 1)['conflicts'], 'One room taken twice.');
        $this->assertSame(['Tia Teacher'], self::host_names($lenses, 3), 'Another course\'s room names nobody here.');
        $this->assertSame([], self::entry($lenses, 3)['rooms']);
    }

    /**
     * A googlemeet table without the organiser's column (the upstream plugin's) is read without it: nothing throws,
     * the room is still a room and no host is named from it; the same room with the column names its organiser.
     *
     * @return void
     */
    public function test_a_meet_table_without_the_organiser_column_names_no_host(): void {
        global $DB;

        $this->site();
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('googlemeet');
        // The column and its index as mod_googlemeet's db/install.xml declares them.
        $column = new \xmldb_field('creatoruserid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'creatoremail');
        $index = new \xmldb_index('creatoruserid', XMLDB_INDEX_NOTUNIQUE, ['creatoruserid']);
        $dropped = false;
        if ($dbman->table_exists($table) && $dbman->field_exists($table, $column)) {
            // The installed table has the fork's column: give it the upstream's shape for this test, restored below.
            if ($dbman->index_exists($table, $index)) {
                $dbman->drop_index($table, $index);
            }
            $dbman->drop_field($table, $column);
            $dropped = true;
            $this->assertFalse($dbman->field_exists($table, $column), 'The precondition: the table has no organiser column.');
        }
        try {
            $generator = self::getDataGenerator();
            $tia = $generator->create_user(['firstname' => 'Tia', 'lastname' => 'Teacher']);
            $course = self::course_with([$tia]);
            $id = (int) $course->id;
            $meet = ['modulename' => 'googlemeet', 'eventtype' => 'googlemeet_start'];
            $this->table('googlemeet', ['course' => 'int', 'name' => 'char', 'originalname' => 'char', 'url' => 'char']);
            $instance = (int) $DB->insert_record('googlemeet', (object) [
                'course' => $id,
                'name' => 'Room',
                'originalname' => 'Room',
                'url' => 'https://meet.google.com/abc-defg-hij',
            ]);
            $this->activity('googlemeet', $id, $instance);

            // A column read without a default is an undefined property, a warning the runner does not count: collect it.
            $raised = [];
            set_error_handler(static function (int $level, string $message) use (&$raised): bool {
                $raised[] = $message;
                return true;
            }, E_WARNING);
            try {
                $lenses = lenses::of([self::item(1, $id, self::at(3, 10), 3600, $meet + ['instance' => $instance])]);
            } finally {
                restore_error_handler();
            }
            $this->assertSame([], $raised, 'The read raised no warning.');
            $this->assertSame(['Tia Teacher'], self::host_names($lenses, 1), 'The course\'s contacts.');
            $this->assertFalse(self::entry($lenses, 1)['named']);
            $this->assertCount(1, self::entry($lenses, 1)['rooms'], 'The room is still read.');
        } finally {
            if ($dropped) {
                $dbman->add_field($table, $column);
                $dbman->add_index($table, $index);
                $this->assertTrue($dbman->field_exists($table, $column), 'The column is restored.');
            }
        }
    }

    /**
     * The room's label is plain text: markup in a link's last segment is stripped.
     *
     * @return void
     */
    public function test_a_rooms_label_is_plain_text(): void {
        $this->assertSame('abc', lenses::meet('https://meet.google.com/<i>abc')[1]);
        $this->assertSame('abc-defg-hij', lenses::meet('https://meet.google.com/abc-defg-hij')[1], 'The control.');
    }

    /**
     * A room's label is cleaned before it is cut, as a Zoom account's is: markup across the cut costs the label none of
     * the text after it. A link whose last segment is markup alone is labelled with its host, never with nothing; the
     * same host with a code, the control, is labelled with the code.
     *
     * @return void
     */
    public function test_a_rooms_label_is_cleaned_before_the_cut_and_never_empty(): void {
        $text = str_repeat('x', lenses::LABEL_MAX - 2);
        $this->assertSame($text . 'yz', lenses::meet('https://meet.google.com/' . $text . '<b>yz')[1], 'Cleaned, then cut.');
        $this->assertSame('meet.google.com', lenses::meet('https://meet.google.com/<b>')[1], 'Markup alone: the host.');
        $this->assertSame('abc', lenses::meet('https://meet.google.com/abc')[1], 'The control: the code.');
    }

    /**
     * A Meet room's code leaves only for a viewer who may open the activity: with `mod/googlemeet:view` prohibited on one
     * activity that item has no room (no key, no label); the same viewer's other activity, the control, has it.
     *
     * @return void
     */
    public function test_a_meet_room_needs_the_view_capability_of_its_activity(): void {
        $this->site();
        $id = (int) self::course_with([])->id;
        $closed = $this->meet($id, 'https://meet.google.com/aaa-bbbb-ccc');
        $open = $this->meet($id, 'https://meet.google.com/ddd-eeee-fff');
        $meet = ['modulename' => 'googlemeet', 'eventtype' => 'googlemeet_start'];
        $items = [
            self::item(1, $id, self::at(3, 10), 3600, $meet + ['instance' => $closed]),
            self::item(2, $id, self::at(3, 12), 3600, $meet + ['instance' => $open]),
        ];
        $viewer = $this->guide_viewer();
        $this->setUser($viewer);
        $this->assertTrue(has_capability(scope::GUIDE_CAPABILITY, \core\context\course::instance($id)));
        $closedcm = $this->cmid('googlemeet', $closed);
        $this->prohibit_view('googlemeet', $closedcm);
        $this->assertFalse(has_capability('mod/googlemeet:view', \core\context\module::instance($closedcm)));
        $this->assertTrue(has_capability('mod/googlemeet:view', \core\context\module::instance($this->cmid('googlemeet', $open))));

        $lenses = lenses::of($items);
        $this->assertSame([], self::entry($lenses, 1)['rooms'], 'No key for the activity the viewer may not open.');
        $this->assertCount(1, self::entry($lenses, 2)['rooms'], 'The control: the activity they may open.');
        $this->assertSame(['ddd-eeee-fff'], array_column($lenses['rooms'], 'label'));
        $this->assertStringNotContainsString('aaa-bbbb-ccc', json_encode($lenses));
    }

    /**
     * A Zoom room's name label is the same: without `mod/zoom:view` in the activity the item contributes no room, and the
     * cached account's name does not travel; the same viewer's other activity of the same account has the room.
     *
     * @return void
     */
    public function test_a_zoom_room_needs_the_view_capability_of_its_activity(): void {
        $this->site();
        $id = (int) self::course_with([])->id;
        $hostid = 'KDcuGIm1QgePTO8WbOqwIQ';
        $closed = $this->zoom($id, $hostid);
        $open = $this->zoom($id, 'Zx9OtherAccount77');
        $zoom = ['modulename' => 'zoom', 'eventtype' => 'zoom'];
        $items = [
            self::item(1, $id, self::at(3, 10), 3600, $zoom + ['instance' => $closed]),
            self::item(2, $id, self::at(3, 12), 3600, $zoom + ['instance' => $open]),
        ];
        $viewer = $this->guide_viewer();
        $this->setUser($viewer);
        $closedcm = $this->cmid('zoom', $closed);
        $this->prohibit_view('zoom', $closedcm);
        $this->assertFalse(has_capability('mod/zoom:view', \core\context\module::instance($closedcm)));
        $this->assertTrue(has_capability('mod/zoom:view', \core\context\module::instance($this->cmid('zoom', $open))));

        $lenses = lenses::of($items);
        $this->assertSame([], self::entry($lenses, 1)['rooms'], 'No room for the activity the viewer may not open.');
        $this->assertCount(1, self::entry($lenses, 2)['rooms'], 'The control: the activity they may open.');
        $this->assertCount(1, $lenses['rooms']);
        $this->assertSame([], self::entry($lenses, 1)['conflicts']);
    }

    /**
     * A room key is a keyed hash under a fixed domain prefix, so the site identifier signs nothing else alike.
     *
     * @return void
     */
    public function test_a_room_key_carries_its_domain_separator(): void {
        $this->site();
        $id = (int) self::course_with([])->id;
        $lenses = lenses::of([self::item(1, $id, self::at(3, 10), 3600, ['location' => 'Sala 101'])]);
        $key = $lenses['rooms'][0]['key'];
        $hash = hash_hmac('sha256', 'theme_dimensions|guide-room|place|sala 101', get_site_identifier());
        $this->assertSame('place-' . substr($hash, 0, 20), $key);
        $plain = hash_hmac('sha256', 'place|sala 101', get_site_identifier());
        $this->assertNotSame('place-' . substr($plain, 0, 20), $key, 'The control: the unseparated message.');
    }

    /**
     * A scheduler slot's teacher is the session's named host, read from the slot its event names, and only when the slot
     * belongs to the event's scheduler; any other slot leaves the course's contacts.
     *
     * @return void
     */
    public function test_a_scheduler_slot_names_its_teacher(): void {
        $this->site();
        $generator = self::getDataGenerator();
        $tia = $generator->create_user(['firstname' => 'Tia', 'lastname' => 'Teacher']);
        $sam = $generator->create_user(['firstname' => 'Sam', 'lastname' => 'Slot']);
        $id = (int) self::course_with([$tia])->id;
        $ten = self::at(3, 10);
        $own = $this->slot(7, (int) $sam->id);
        $foreign = $this->slot(8, (int) $sam->id);
        $items = [
            self::item(1, $id, $ten, 1800, ['modulename' => 'scheduler', 'instance' => 7, 'eventtype' => "SSsup:{$own}"]),
            self::item(2, $id, $ten, 1800, ['modulename' => 'scheduler', 'instance' => 7, 'eventtype' => "SSstu:{$foreign}"]),
        ];
        $lenses = lenses::of($items);
        $this->assertSame(['Sam Slot'], self::host_names($lenses, 1));
        $this->assertTrue(self::entry($lenses, 1)['named']);
        $this->assertSame(['Tia Teacher'], self::host_names($lenses, 2), 'Another scheduler\'s slot names nobody.');
        $this->assertFalse(self::entry($lenses, 2)['named']);
    }

    /**
     * Only core items of a course carry lens data: the site's events, a user's own and an event course's band carry
     * none, and nothing is read for them.
     *
     * @return void
     */
    public function test_only_a_courses_core_items_carry_lens_data(): void {
        $this->site();
        $tia = self::getDataGenerator()->create_user();
        $id = (int) self::course_with([$tia])->id;
        $ten = self::at(3, 10);
        $items = [
            self::item(1, $id, $ten, 3600),
            self::item(2, (int) SITEID, $ten, 3600, ['key' => keys::SITE, 'eventtype' => 'site', 'location' => 'Hall']),
            self::item(3, 0, $ten, 3600, ['key' => keys::USER, 'eventtype' => 'user', 'location' => 'Hall']),
            self::item($id, $id, $ten, 86400, ['source' => 'course', 'key' => keys::OPEN, 'eventtype' => '']),
        ];
        $lenses = lenses::of($items);
        $this->assertSame([1], array_column($lenses['items'], 'id'));
        $this->assertSame([], $lenses['rooms'], 'The site\'s and the user\'s places are no rooms.');
    }
}
