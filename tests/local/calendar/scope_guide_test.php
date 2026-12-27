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
 * Theme Dimensions - Tests for the Guide's manager scope
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use core_calendar\local\event\container;
use local_unlistedcourses\category_discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\source\core_events;
use theme_dimensions\local\landingfields;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * The Guide adds, for a holder of theme/dimensions:viewguide, the course and activity events of the courses whose own
 * context grants it, visible to them and in a category they may see; nobody else gets anything new, and no other door
 * of the calendar reads the added courses.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(scope::class)]
#[CoversClass(core_events::class)]
final class scope_guide_test extends \advanced_testcase {
    use fixture;

    /**
     * The day every test looks at: the third of next month.
     *
     * @return window
     */
    private static function day(): window {
        $day = self::month_start()->modify('+2 days')->format('Y-m-d');
        return window::from_iso($day, $day);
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
     * Two categories, a course in each with a course event on the day, an assignment due that day in the first, and a
     * manager of the first category who is enrolled in nothing.
     *
     * @return array [manager, course in alpha, course in beta, event ids by name, alpha, beta]
     */
    private function world(): array {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $alpha = $generator->create_category(['name' => 'Alpha']);
        $beta = $generator->create_category(['name' => 'Beta']);
        $inalpha = $generator->create_course(['category' => $alpha->id, 'fullname' => 'In alpha']);
        $inbeta = $generator->create_course(['category' => $beta->id, 'fullname' => 'In beta']);
        $ids = [
            'alpha' => (int) $generator->create_event([
                'eventtype' => 'course',
                'courseid' => $inalpha->id,
                'name' => 'Alpha class',
                'timestart' => self::at(3, 10),
                'timeduration' => 3600,
            ])->id,
            'beta' => (int) $generator->create_event([
                'eventtype' => 'course',
                'courseid' => $inbeta->id,
                'name' => 'Beta class',
                'timestart' => self::at(3, 10),
                'timeduration' => 3600,
            ])->id,
        ];
        $assign = $generator->create_module('assign', ['course' => $inalpha->id, 'duedate' => self::at(3, 15)]);
        $ids['due'] = (int) $DB->get_field(
            'event',
            'id',
            ['modulename' => 'assign', 'instance' => $assign->id, 'eventtype' => 'due'],
            MUST_EXIST
        );
        $ids['assigncmid'] = (int) $assign->cmid;
        $manager = $generator->create_user();
        role_assign(self::role('manager'), $manager->id, \core\context\coursecat::instance($alpha->id)->id);
        return [$manager, $inalpha, $inbeta, $ids, $alpha, $beta];
    }

    /**
     * The core item ids of the range's answer for a scope over the day, every key on.
     *
     * @param scope $scope The scope.
     * @param window|null $window The window, the day by default.
     * @return int[]
     */
    private static function core_ids(scope $scope, ?window $window = null): array {
        return self::item_ids(range::answer($window ?? self::day(), $scope, keys::ALL, new filters())['events']);
    }

    /**
     * Change a role's capability somewhere, as an administrator would, and come back as the viewer.
     *
     * @param \stdClass $viewer The viewer.
     * @param string $capability The capability.
     * @param int $permission CAP_ALLOW, CAP_PREVENT, CAP_PROHIBIT, or CAP_INHERIT to remove the override.
     * @param int $roleid The role.
     * @param \core\context $context Where.
     * @return void
     */
    private function set_permission(
        \stdClass $viewer,
        string $capability,
        int $permission,
        int $roleid,
        \core\context $context
    ): void {
        $this->setAdminUser();
        if ($permission === CAP_INHERIT) {
            unassign_capability($capability, $roleid, $context->id);
        } else {
            assign_capability($capability, $permission, $roleid, $context->id, true);
        }
        accesslib_clear_all_caches_for_unit_testing();
        $this->as_viewer($viewer);
    }

    /**
     * A manager at a category sees, in the Guide alone, the course and activity events of a course there they are not
     * in, and nothing of another category; their own scope (every other view) shows neither.
     *
     * @return void
     */
    public function test_a_holder_sees_the_courses_of_their_category_and_no_other(): void {
        [$manager, $inalpha, , $ids] = $this->world();
        $this->as_viewer($manager);

        $this->assertTrue(scope::guide_holder());
        $guide = scope::for_guide(self::day());
        $this->assertSame([(int) $inalpha->id], array_keys($guide->added));
        $this->assertSame(1, $guide->addedtotal);
        $this->assertFalse($guide->addedcut);
        $seen = self::core_ids($guide);
        $this->assertContains($ids['alpha'], $seen);
        $this->assertContains($ids['due'], $seen);
        $this->assertNotContains($ids['beta'], $seen, 'Another category\'s course.');

        // The force: the viewer's own scope, which every other view reads, holds none of them.
        $this->as_viewer($manager);
        $own = scope::for_viewer();
        $this->assertSame([], $own->added);
        $this->assertSame(0, $own->addedtotal);
        $this->assertSame([], array_intersect([$ids['alpha'], $ids['due'], $ids['beta']], self::core_ids($own)));
    }

    /**
     * An override at the course that prohibits the capability, and one that prevents it, drop that course; with the
     * override removed it is back.
     *
     * @return void
     */
    public function test_a_course_override_drops_the_course(): void {
        [$manager, $inalpha, , $ids] = $this->world();
        $context = \core\context\course::instance($inalpha->id);
        foreach ([CAP_PROHIBIT, CAP_PREVENT] as $permission) {
            $this->set_permission($manager, scope::GUIDE_CAPABILITY, $permission, self::role('manager'), $context);
            $this->assertTrue(scope::guide_holder(), 'Still a holder at the category.');
            $guide = scope::for_guide(self::day());
            $this->assertSame([], $guide->added, "Permission {$permission}.");
            $this->assertNotContains($ids['alpha'], self::core_ids($guide));
        }
        $this->set_permission($manager, scope::GUIDE_CAPABILITY, CAP_INHERIT, self::role('manager'), $context);
        $guide = scope::for_guide(self::day());
        $this->assertSame([(int) $inalpha->id], array_keys($guide->added), 'The control: no override.');
        $this->assertContains($ids['alpha'], self::core_ids($guide));
    }

    /**
     * A course in a category local_unlistedcourses withholds from the holder is dropped; listed again, it is added.
     *
     * The holder's role is at the system context, which the plugin's role term does not read, and holds neither
     * moodle/category:viewhiddencategories nor any other way into the category: only the withholding can drop it.
     *
     * @return void
     */
    public function test_an_unlisted_category_drops_its_courses(): void {
        [, $inalpha, , $ids, $alpha] = $this->world();
        $generator = self::getDataGenerator();
        $roleid = $generator->create_role();
        assign_capability(scope::GUIDE_CAPABILITY, CAP_ALLOW, $roleid, \core\context\system::instance()->id, true);
        assign_capability('moodle/course:view', CAP_ALLOW, $roleid, \core\context\system::instance()->id, true);
        $holder = $generator->create_user();
        role_assign($roleid, $holder->id, \core\context\system::instance()->id);

        $this->set_category_state((int) $alpha->id, category_discoverability::STATE_UNLISTED);
        $this->as_viewer($holder);
        $this->assertTrue(scope::guide_holder());
        $guide = scope::for_guide(self::day());
        $this->assertArrayNotHasKey((int) $inalpha->id, $guide->added);
        $this->assertNotContains($ids['alpha'], self::core_ids($guide));

        $this->set_category_state((int) $alpha->id, category_discoverability::STATE_DEFAULT);
        $this->as_viewer($holder);
        $guide = scope::for_guide(self::day());
        $this->assertArrayHasKey((int) $inalpha->id, $guide->added, 'The control: listed.');
        $this->assertContains($ids['alpha'], self::core_ids($guide));
    }

    /**
     * A hidden course needs moodle/course:viewhiddencourses: a role holding only the Guide's capability does not get
     * it; the same role with viewhiddencourses does. Its course event is one core's event factory never checks.
     *
     * @return void
     */
    public function test_a_hidden_course_needs_viewhiddencourses(): void {
        [, , , , $alpha] = $this->world();
        $generator = self::getDataGenerator();
        $hidden = $generator->create_course(['category' => $alpha->id, 'visible' => 0]);
        $eventid = (int) $generator->create_event([
            'eventtype' => 'course',
            'courseid' => $hidden->id,
            'timestart' => self::at(3, 11),
        ])->id;
        $roleid = $generator->create_role();
        $categorycontext = \core\context\coursecat::instance($alpha->id);
        assign_capability(scope::GUIDE_CAPABILITY, CAP_ALLOW, $roleid, $categorycontext->id, true);
        assign_capability('moodle/course:view', CAP_ALLOW, $roleid, $categorycontext->id, true);
        $holder = $generator->create_user();
        role_assign($roleid, $holder->id, $categorycontext->id);

        $this->as_viewer($holder);
        $this->assertFalse(has_capability('moodle/course:viewhiddencourses', \core\context\course::instance($hidden->id)));
        $guide = scope::for_guide(self::day());
        $this->assertArrayNotHasKey((int) $hidden->id, $guide->added);
        $this->assertNotContains($eventid, self::core_ids($guide));

        $this->set_permission($holder, 'moodle/course:viewhiddencourses', CAP_ALLOW, $roleid, $categorycontext);
        $guide = scope::for_guide(self::day());
        $this->assertArrayHasKey((int) $hidden->id, $guide->added, 'The control: viewhiddencourses.');
        $this->assertContains($eventid, self::core_ids($guide));
    }

    /**
     * A role holding the Guide's capability and not moodle/course:view (a way in as staff) is a holder who is added
     * nothing, in the page, the narrowing and the range; the same user with moodle/course:view added gets the course.
     *
     * @return void
     */
    public function test_the_capability_alone_without_a_way_in_as_staff_adds_nothing(): void {
        [, $inalpha, , $ids, $alpha] = $this->world();
        $generator = self::getDataGenerator();
        $roleid = $generator->create_role();
        $categorycontext = \core\context\coursecat::instance($alpha->id);
        assign_capability(scope::GUIDE_CAPABILITY, CAP_ALLOW, $roleid, $categorycontext->id, true);
        $holder = $generator->create_user();
        role_assign($roleid, $holder->id, $categorycontext->id);

        $this->as_viewer($holder);
        $coursecontext = \core\context\course::instance($inalpha->id);
        $this->assertTrue(has_capability(scope::GUIDE_CAPABILITY, $coursecontext), 'The convenient fact.');
        $this->assertFalse(is_viewing($coursecontext));
        $this->assertTrue(scope::guide_holder());
        $guide = scope::for_guide(self::day());
        $this->assertSame([], $guide->added);
        $this->assertSame(0, $guide->addedtotal);
        $this->assertNotContains($ids['alpha'], self::core_ids($guide));
        try {
            scope::for_guide(self::day(), 0, true, (int) $inalpha->id);
            $this->fail('The narrowing to the course was not refused.');
        } catch (refusal $refusal) {
            $this->assertSame('calendarrangeunavailable', $refusal->errorcode);
        }

        $this->set_permission($holder, 'moodle/course:view', CAP_ALLOW, $roleid, $categorycontext);
        $this->assertTrue(is_viewing($coursecontext));
        $guide = scope::for_guide(self::day());
        $this->assertSame([(int) $inalpha->id], array_keys($guide->added), 'The control: a way in as staff.');
        $this->assertContains($ids['alpha'], self::core_ids($guide));
        $narrowed = scope::for_guide(self::day(), 0, true, (int) $inalpha->id);
        $this->assertSame([(int) $inalpha->id], array_keys($narrowed->added), 'The control: the narrowing.');
    }

    /**
     * A course local_unlistedcourses holds unlisted is added for a holder with a way in as staff (that plugin counts
     * such a viewer as staff through is_viewing()), and not for a holder without one.
     *
     * @return void
     */
    public function test_an_unlisted_course_is_added_for_staff_alone(): void {
        if (!class_exists(\local_unlistedcourses\discoverability::class)) {
            $this->markTestSkipped('local_unlistedcourses is not installed.');
        }
        [, $inalpha, , $ids, $alpha] = $this->world();
        $generator = self::getDataGenerator();
        $categorycontext = \core\context\coursecat::instance($alpha->id);
        $staffrole = $generator->create_role();
        assign_capability(scope::GUIDE_CAPABILITY, CAP_ALLOW, $staffrole, $categorycontext->id, true);
        assign_capability('moodle/course:view', CAP_ALLOW, $staffrole, $categorycontext->id, true);
        $staff = $generator->create_user();
        role_assign($staffrole, $staff->id, $categorycontext->id);
        $bare = $generator->create_role();
        assign_capability(scope::GUIDE_CAPABILITY, CAP_ALLOW, $bare, $categorycontext->id, true);
        $outsider = $generator->create_user();
        role_assign($bare, $outsider->id, $categorycontext->id);

        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $inalpha->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED,
            (int) get_admin()->id
        );
        \local_unlistedcourses\discoverability::reset_caches();
        accesslib_clear_all_caches_for_unit_testing();

        $this->as_viewer($staff);
        $this->assertTrue(\local_unlistedcourses\discoverability::is_unlisted((int) $inalpha->id));
        $guide = scope::for_guide(self::day());
        $this->assertArrayHasKey((int) $inalpha->id, $guide->added, 'Staff: an unlisted course is still theirs.');
        $this->assertContains($ids['alpha'], self::core_ids($guide));

        $this->as_viewer($outsider);
        $this->assertTrue(scope::guide_holder());
        $guide = scope::for_guide(self::day());
        $this->assertSame([], $guide->added, 'No way in as staff: the unlisted course is not told.');
        $this->assertNotContains($ids['alpha'], self::core_ids($guide));
    }

    /**
     * A holder whose own enrolment in a course is suspended still gets that course through the capability, once: it
     * is in the added set and not double counted with their own set.
     *
     * @return void
     */
    public function test_a_suspended_own_enrolment_leaves_the_course_to_the_capability_once(): void {
        [$manager, $inalpha, , $ids] = $this->world();
        self::getDataGenerator()->enrol_user($manager->id, $inalpha->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->as_viewer($manager);
        $this->assertNotContains((int) $inalpha->id, scope::for_viewer()->course_ids(), 'The own set holds no suspended course.');

        $guide = scope::for_guide(self::day());
        $this->assertSame([(int) $inalpha->id], array_keys($guide->added));
        $this->assertSame(1, $guide->addedtotal, 'Counted once.');
        $this->assertNotContains((int) $inalpha->id, $guide->course_ids());
        $this->assertContains($ids['alpha'], self::core_ids($guide));
        $this->assertSame(1, count(array_keys(self::core_ids($guide), $ids['alpha'], true)), 'Listed once.');
    }

    /**
     * An activity the holder cannot see is dropped by core's own closure in the second call: its view capability
     * prohibited at the module, so cm_info::$uservisible is false for them.
     *
     * @return void
     */
    public function test_an_activity_the_holder_cannot_see_is_dropped(): void {
        [$manager, $inalpha, , $ids] = $this->world();
        $modulecontext = \core\context\module::instance($ids['assigncmid']);

        $this->set_permission($manager, 'mod/assign:view', CAP_PROHIBIT, self::role('manager'), $modulecontext);
        $guide = scope::for_guide(self::day());
        $this->assertArrayHasKey((int) $inalpha->id, $guide->added, 'The course is still added.');
        $seen = self::core_ids($guide);
        $this->assertContains($ids['alpha'], $seen);
        $this->assertNotContains($ids['due'], $seen);

        $this->set_permission($manager, 'mod/assign:view', CAP_INHERIT, self::role('manager'), $modulecontext);
        $this->assertContains($ids['due'], self::core_ids(scope::for_guide(self::day())), 'The control.');
    }

    /**
     * With calendar_adminseesall on and a holder whose own groups argument is every group (null), the second call
     * still asks for no group, no user and no override: none of their rows come back from it, while the viewer's own
     * call does bring the group override (the force is on).
     *
     * @return void
     */
    public function test_the_second_call_asks_for_no_group_user_or_override(): void {
        global $DB;
        [, $inalpha, $inbeta, $ids] = $this->world();
        set_config('calendar_adminseesall', 1);
        $generator = self::getDataGenerator();
        $system = \core\context\system::instance();
        $roleid = $generator->create_role();
        foreach ([scope::GUIDE_CAPABILITY, 'moodle/course:view', 'moodle/site:accessallgroups'] as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $system->id, true);
        }
        $holder = $generator->create_user();
        role_assign($roleid, $holder->id, $system->id);
        $owncourse = $generator->create_course(['category' => $inbeta->category]);
        $generator->enrol_user($holder->id, $owncourse->id, 'student');

        $student = $generator->create_user();
        $generator->enrol_user($student->id, $inalpha->id, 'student');
        $group = $generator->create_group(['courseid' => $inalpha->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $student->id]);
        $groupevent = (int) $generator->create_event([
            'eventtype' => 'group',
            'courseid' => $inalpha->id,
            'groupid' => $group->id,
            'timestart' => self::at(3, 11),
        ])->id;
        $userevent = (int) $generator->create_event([
            'eventtype' => 'user',
            'userid' => $holder->id,
            'timestart' => self::at(3, 12),
        ])->id;
        $assigns = $generator->get_plugin_generator('mod_assign');
        $instance = (int) $DB->get_field('event', 'instance', ['id' => $ids['due']]);
        $assigns->create_override(['assignid' => $instance, 'userid' => $student->id, 'duedate' => self::at(3, 17)]);
        $assigns->create_override([
            'assignid' => $instance,
            'groupid' => $group->id,
            'duedate' => self::at(3, 18),
            'sortorder' => 1,
        ]);
        $useroverride = (int) $DB->get_field('event', 'id', ['modulename' => 'assign', 'instance' => $instance,
            'userid' => $student->id, 'eventtype' => 'due']);
        $groupoverride = (int) $DB->get_field('event', 'id', ['modulename' => 'assign', 'instance' => $instance,
            'groupid' => $group->id, 'eventtype' => 'due']);

        $this->as_viewer($holder);
        $guide = scope::for_guide(self::day());
        $this->assertNull($guide->groups, 'calendar_adminseesall: the own groups argument is every group.');
        $this->assertArrayHasKey((int) $inalpha->id, $guide->added);

        $raw = array_map(static fn($event): int => (int) $event->get_id(), core_events::added_raw(self::day(), $guide, keys::ALL));
        $this->assertContains($ids['alpha'], $raw, 'The second call answers the added course.');
        $refused = [
            'group' => $groupevent,
            'user' => $userevent,
            'user override' => $useroverride,
            'group override' => $groupoverride,
        ];
        foreach ($refused as $name => $id) {
            $this->assertNotSame(0, $id, $name);
            $this->assertNotContains($id, $raw, "The second call never asks for a {$name}.");
        }
        $this->assertNotContains($useroverride, self::core_ids($guide), 'Another person\'s override, whatever call.');

        // The force: the viewer's own call, with every group, brings the group's rows of a course they are not in.
        $this->as_viewer($holder);
        $own = array_map(static fn($event): int => (int) $event->get_id(), core_events::events(self::day(), $guide, keys::ALL));
        $this->assertContains($groupevent, $own);
    }

    /**
     * Only a course or activity event of an added course, with no group, is admitted: a component's event of the same
     * course, a group event, a group override of the added course's own activity, an event of a course that is not
     * added and a user event are not.
     *
     * @return void
     */
    public function test_only_course_and_activity_events_of_an_added_course_are_admitted(): void {
        global $DB;
        [$manager, $inalpha, , $ids] = $this->world();
        $generator = self::getDataGenerator();
        $componentevent = (int) $generator->create_event([
            'eventtype' => 'course',
            'courseid' => $inalpha->id,
            'component' => 'enrol_self',
            'timestart' => self::at(3, 12),
        ])->id;
        $group = $generator->create_group(['courseid' => $inalpha->id]);
        $groupevent = (int) $generator->create_event([
            'eventtype' => 'group',
            'courseid' => $inalpha->id,
            'groupid' => $group->id,
            'timestart' => self::at(3, 13),
        ])->id;
        $userevent = (int) $generator->create_event(['eventtype' => 'user', 'timestart' => self::at(3, 14)])->id;
        $instance = (int) $DB->get_field('event', 'instance', ['id' => $ids['due']]);
        $generator->get_plugin_generator('mod_assign')->create_override([
            'assignid' => $instance,
            'groupid' => $group->id,
            'duedate' => self::at(3, 16),
            'sortorder' => 1,
        ]);
        $groupoverride = (int) $DB->get_field('event', 'id', ['modulename' => 'assign', 'instance' => $instance,
            'groupid' => $group->id, 'eventtype' => 'due'], MUST_EXIST);

        $this->as_viewer($manager);
        $guide = scope::for_guide(self::day());
        $seen = self::core_ids($guide);
        $this->assertContains($ids['alpha'], $seen);
        $this->assertNotContains($componentevent, $seen, 'A component\'s event of an added course.');
        $this->assertNotContains($groupoverride, $seen, 'A group override of an added course\'s activity.');

        // The predicate, event by event, read as the administrator reads them.
        $this->setAdminUser();
        container::reset_caches();
        $vault = container::get_event_vault();
        $admits = static fn(int $id): bool => $guide->admits_added($vault->get_event_by_id($id));
        $this->assertTrue($admits($ids['alpha']));
        $this->assertTrue($admits($ids['due']));
        $this->assertFalse($admits($componentevent));
        $this->assertFalse($admits($groupevent));
        $this->assertFalse($admits($ids['beta']), 'A course that is not added.');
        $this->assertFalse($admits($userevent));

        // The group clause alone refuses a group override: an activity event of the added course, as the due date is.
        $override = $vault->get_event_by_id($groupoverride);
        $this->assertSame(keys::ACTIVITY, keys::classify($override));
        $this->assertSame((int) $inalpha->id, (int) $override->get_course()->get('id'));
        $this->assertFalse($guide->admits_added($override), 'A group override of an added course\'s activity.');
    }

    /**
     * Before an upgrade has installed the capability nobody is a holder, and the Guide asks core for no capability it
     * does not know (core answers such a question with a debugging message): the scope is the viewer's own.
     *
     * @return void
     */
    public function test_before_the_capability_is_installed_the_guide_is_the_viewers_own_scope(): void {
        global $DB;
        [$manager, $inalpha] = $this->world();

        // The force: with the capability installed, the manager's category course is added.
        $this->as_viewer($manager);
        $this->assertArrayHasKey((int) $inalpha->id, scope::for_guide(self::day())->added);

        $this->setAdminUser();
        $DB->delete_records('capabilities', ['name' => scope::GUIDE_CAPABILITY]);
        \cache::make('core', 'capabilities')->purge();
        accesslib_clear_all_caches_for_unit_testing();
        $this->as_viewer($manager);
        $this->assertFalse(scope::guide_holder());
        $guide = scope::for_guide(self::day());
        $this->assertSame([], $guide->added);
        $this->assertSame(0, $guide->addedtotal);
        $this->assertDebuggingNotCalled();
    }

    /**
     * A teacher without the capability is no holder: the Guide's scope is their own, the same sets and the same events.
     *
     * @return void
     */
    public function test_without_the_capability_the_guide_is_the_viewers_own_scope(): void {
        [$manager, $inalpha, , $ids] = $this->world();
        $teacher = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($teacher->id, $inalpha->id, 'editingteacher');

        $this->as_viewer($teacher);
        $this->assertFalse(scope::guide_holder());
        $guide = scope::for_guide(self::day());
        $this->as_viewer($teacher);
        $own = scope::for_viewer();
        $this->assertSame([], $guide->added);
        $this->assertSame(
            [$own->course_ids(), $own->users, $own->groups, $own->courseids, $own->categories],
            [$guide->course_ids(), $guide->users, $guide->groups, $guide->courseids, $guide->categories]
        );
        $this->assertSame(self::core_ids($own), self::core_ids($guide));
        $this->assertContains($ids['alpha'], self::core_ids($guide), 'Their own course\'s event, as everywhere.');

        // The control: the manager is a holder.
        $this->as_viewer($manager);
        $this->assertTrue(scope::guide_holder());
    }

    /**
     * The guest never reaches the added scope, even with a role that would make an account a holder.
     *
     * @return void
     */
    public function test_the_guest_never_gets_an_added_course(): void {
        [, $inalpha] = $this->world();
        assign_capability(
            scope::GUIDE_CAPABILITY,
            CAP_ALLOW,
            self::role('guest'),
            \core\context\coursecat::instance($inalpha->category)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->setGuestUser();
        self::forget_calendar();
        $this->assertFalse(scope::guide_holder());
        $this->assertSame([], scope::for_guide(self::day())->added);

        $this->setUser(null);
        $this->assertFalse(scope::guide_holder(), 'Nobody.');
    }

    /**
     * The Guide narrowed to an added course answers that course alone; to a course that is neither the viewer's nor
     * eligible, the one refusal; to the viewer's own course, their own narrowing with nothing added.
     *
     * @return void
     */
    public function test_a_course_narrowing_reaches_an_added_course_and_nothing_else(): void {
        [$manager, $inalpha, $inbeta, $ids] = $this->world();
        $own = self::getDataGenerator()->create_course(['category' => $inbeta->category]);
        self::getDataGenerator()->enrol_user($manager->id, $own->id, 'student');
        $this->as_viewer($manager);

        $guide = scope::for_guide(self::day(), 0, true, (int) $inalpha->id);
        $this->assertSame([], $guide->courses);
        $this->assertSame([(int) $inalpha->id], array_keys($guide->added));
        $this->assertSame((int) $inalpha->id, $guide->courseid);
        $seen = self::core_ids($guide);
        $this->assertContains($ids['alpha'], $seen);
        $this->assertNotContains($ids['beta'], $seen);

        foreach ([(int) $inbeta->id, 999999, (int) SITEID] as $courseid) {
            try {
                scope::for_guide(self::day(), 0, true, $courseid);
                $this->fail("No refusal for course {$courseid}.");
            } catch (refusal $refusal) {
                $this->assertSame('calendarrangeunavailable', $refusal->errorcode);
            }
        }

        $narrowed = scope::for_guide(self::day(), 0, true, (int) $own->id);
        $this->assertSame([(int) $own->id], $narrowed->course_ids());
        $this->assertSame([], $narrowed->added);
    }

    /**
     * A course whose only event of the day is a session still open from the evening before is one of the holder's added
     * courses, and the Guide shows the session; the day after, when it is over, the course is not added. A course of
     * another category with the same session stays out.
     *
     * @return void
     */
    public function test_a_session_from_the_evening_before_adds_its_course(): void {
        global $DB;
        [$manager, $inalpha, , , $alpha, $beta] = $this->world();
        $generator = self::getDataGenerator();
        $openings = [];
        $courses = [];
        foreach (['alpha' => $alpha, 'beta' => $beta] as $name => $category) {
            $course = $generator->create_course(['category' => $category->id]);
            $room = $generator->create_module('bigbluebuttonbn', [
                'course' => $course->id,
                'openingtime' => self::at(2, 23),
                'closingtime' => self::at(3, 1),
            ]);
            $openings[$name] = (int) $DB->get_field(
                'event',
                'id',
                ['modulename' => 'bigbluebuttonbn', 'instance' => $room->id, 'eventtype' => 'meeting_start'],
                MUST_EXIST
            );
            $courses[$name] = (int) $course->id;
        }

        $this->as_viewer($manager);
        $guide = scope::for_guide(self::day());
        $this->assertEqualsCanonicalizing([(int) $inalpha->id, $courses['alpha']], array_keys($guide->added));
        $seen = self::core_ids($guide);
        $this->assertContains($openings['alpha'], $seen);
        $this->assertNotContains($openings['beta'], $seen);

        // The manager may enter the course, so only their own sets keep it out of every other view.
        $this->as_viewer($manager);
        $this->assertNotContains($openings['alpha'], self::core_ids(scope::for_viewer()), 'Their own calendar.');

        $after = self::month_start()->modify('+3 days')->format('Y-m-d');
        $this->as_viewer($manager);
        $this->assertSame([], scope::for_guide(window::from_iso($after, $after))->added, 'The day after.');
    }

    /**
     * The candidates follow the event types: with only activities on, a course whose only event of the day is a
     * course event is not counted; with course events on it is; with neither, nothing is added.
     *
     * @return void
     */
    public function test_the_event_types_narrow_the_added_courses(): void {
        [$manager, $inalpha, , , $alpha] = $this->world();
        $generator = self::getDataGenerator();
        $courseonly = $generator->create_course(['category' => $alpha->id]);
        $generator->create_event(['eventtype' => 'course', 'courseid' => $courseonly->id, 'timestart' => self::at(3, 9)]);

        $this->as_viewer($manager);
        $added = static fn(array $on): array => array_keys(scope::for_guide(self::day(), 0, true, 0, scope::GUIDE_CAP, $on)->added);
        $this->assertEqualsCanonicalizing([(int) $inalpha->id], $added([keys::ACTIVITY]));
        $this->assertEqualsCanonicalizing([(int) $inalpha->id, (int) $courseonly->id], $added([keys::COURSE]));
        $this->assertSame([], $added([keys::SITE, keys::USER]));
    }

    /**
     * The same manager's month answer, both blocks and the theme's iCal feed are unchanged by the capability: no added
     * course reaches them, while the Guide over the same day shows it.
     *
     * @return void
     */
    public function test_the_other_doors_never_read_an_added_course(): void {
        [$manager, , , $ids] = $this->world();
        $this->as_viewer($manager);
        $this->assertContains($ids['alpha'], self::core_ids(scope::for_guide(self::day())), 'The control: the Guide.');

        $this->as_viewer($manager);
        $this->assertNotContains($ids['alpha'], self::core_ids(scope::for_viewer(), self::month_window()), 'The month.');

        $this->as_viewer($manager);
        $upcoming = blocks::upcoming(self::at(3, 0) - 3600);
        $this->assertNotContains($ids['alpha'], self::item_ids($upcoming['items']), 'The upcoming block.');
        $this->as_viewer($manager);
        $month = blocks::month(self::at(3, 0));
        $this->assertNotContains($ids['alpha'], self::item_ids($month['answer']['events']), 'The month block.');

        $this->as_viewer($manager);
        $feed = (string) ical::feed($manager, (int) $manager->id, 'all', 'recentupcoming', 0);
        preg_match_all('~^UID:(\d+)@~m', $feed, $found);
        $this->assertNotContains($ids['alpha'], array_map('intval', $found[1]), 'The iCal feed.');
    }

    /**
     * An added course is never counted for participants and never reads as enrolled, even an event course with a
     * participant; the participant's own answer counts them (the control).
     *
     * @return void
     */
    public function test_an_added_course_has_no_participants_and_no_enrolment(): void {
        global $DB;
        [$manager, $inalpha] = $this->world();
        $DB->update_record('course', (object) ['id' => $inalpha->id, 'startdate' => self::at(3, 0), 'enddate' => self::at(3, 23)]);
        self::set_model((int) $inalpha->id, landingfields::MODEL_EVENT);
        $student = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($student->id, $inalpha->id, 'student');

        $this->as_viewer($manager);
        $answer = range::answer(self::day(), scope::for_guide(self::day()), keys::ALL, new filters());
        $courses = array_column($answer['courses'], null, 'id');
        $this->assertArrayHasKey((int) $inalpha->id, $courses);
        $this->assertNull($courses[(int) $inalpha->id]['participants']);
        $this->assertFalse($courses[(int) $inalpha->id]['enrolled']);
        $this->assertSame(['total' => 1, 'shown' => 1, 'cut' => false], $answer['added']);

        $this->as_viewer($student);
        $answer = range::answer(self::day(), scope::for_viewer(), keys::ALL, new filters());
        $courses = array_column($answer['courses'], null, 'id');
        $this->assertSame(1, $courses[(int) $inalpha->id]['participants'], 'The control: the participant\'s answer.');
        $this->assertSame(['total' => 0, 'shown' => 0, 'cut' => false], $answer['added']);
    }

    /**
     * A user holding moodle/calendar:manageentries at the system, and moodle/course:view there too when $staff.
     *
     * @param bool $staff Whether they may enter every course as staff.
     * @return array [the user, their role]
     */
    private function calendar_manager(bool $staff): array {
        $generator = self::getDataGenerator();
        $system = \core\context\system::instance();
        $roleid = $generator->create_role();
        assign_capability('moodle/calendar:manageentries', CAP_ALLOW, $roleid, $system->id, true);
        if ($staff) {
            assign_capability('moodle/course:view', CAP_ALLOW, $roleid, $system->id, true);
        }
        $user = $generator->create_user();
        role_assign($roleid, $user->id, $system->id);
        return [$user, $roleid];
    }

    /**
     * With calendar_adminseesall on, core's calendar courses of a reader holding moodle/calendar:manageentries (and a way
     * in as staff) are every course core lists to them; the Guide's predicate still leaves out a course of a category
     * local_unlistedcourses holds unlisted, the listed course being the control. A hidden course is left out of core's
     * own list for its student (a fact pinned here) and kept, and answered, for its teacher.
     *
     * @return void
     */
    public function test_the_guide_course_keeps_core_visibility_and_the_unlisted_category(): void {
        [, $inalpha, $inbeta, , $alpha] = $this->world();
        set_config('calendar_adminseesall', 1);
        [$seer] = $this->calendar_manager(true);
        $this->set_category_state((int) $alpha->id, category_discoverability::STATE_UNLISTED);

        $this->as_viewer($seer);
        $this->assertFalse(scope::guide_holder());
        $this->assertTrue(is_viewing(\core\context\course::instance($inalpha->id)), 'The precondition: a way in as staff.');
        $scope = scope::for_live();
        $this->assertArrayHasKey((int) $inalpha->id, $scope->courses, 'The precondition: core\'s calendar holds it.');
        $memo = [];
        $this->assertNull($scope->guide_course((int) $inalpha->id, $memo), 'A course of an unlisted category.');
        $this->assertNotNull($scope->guide_course((int) $inbeta->id, $memo), 'The control: a listed category.');

        $this->setAdminUser();
        $hidden = self::getDataGenerator()->create_course(['category' => $inbeta->category, 'visible' => 0]);
        $student = self::getDataGenerator()->create_user();
        $teacher = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($student->id, $hidden->id, 'student');
        self::getDataGenerator()->enrol_user($teacher->id, $hidden->id, 'editingteacher');
        $this->as_viewer($student);
        $scope = scope::for_live();
        $this->assertArrayNotHasKey((int) $hidden->id, $scope->courses, 'Core\'s fact: not for its student.');
        $memo = [];
        $this->assertNull($scope->guide_course((int) $hidden->id, $memo), 'A hidden course, its student.');
        $this->as_viewer($teacher);
        $scope = scope::for_live();
        $this->assertArrayHasKey((int) $hidden->id, $scope->courses, 'Core\'s fact: held for its teacher.');
        $memo = [];
        $this->assertNotNull($scope->guide_course((int) $hidden->id, $memo), 'Its teacher is answered.');
    }

    /**
     * The site course is never a Guide course: under calendar_adminseesall core's calendar list of a holder of
     * moodle/calendar:manageentries with a way in as staff holds it, and the Guide still refuses it, as it does for every
     * other reader; a course of the same list is answered, the control.
     *
     * @return void
     */
    public function test_the_site_course_is_never_a_guide_course(): void {
        [, , $inbeta] = $this->world();
        set_config('calendar_adminseesall', 1);
        [$seer] = $this->calendar_manager(true);

        $this->as_viewer($seer);
        $scope = scope::for_live();
        $this->assertArrayHasKey((int) SITEID, $scope->courses, 'The precondition: core\'s calendar holds it.');
        $memo = [];
        $this->assertNull($scope->guide_course((int) SITEID, $memo), 'The site course.');
        $this->assertNotNull($scope->guide_course((int) $inbeta->id, $memo), 'The control: a course.');
    }

    /**
     * With calendar_adminseesall on, a holder of moodle/calendar:manageentries enrolled nowhere and with no way in as
     * staff has every course in core's calendar list, and the Guide answers about none of them, a visible course of a
     * listed category included; the same reader given moodle/course:view, the control, is answered.
     *
     * @return void
     */
    public function test_a_calendar_course_needs_a_way_in(): void {
        [, , $inbeta] = $this->world();
        set_config('calendar_adminseesall', 1);
        [$seer, $roleid] = $this->calendar_manager(false);
        $context = \core\context\course::instance($inbeta->id);

        $this->as_viewer($seer);
        $scope = scope::for_live();
        $this->assertArrayHasKey((int) $inbeta->id, $scope->courses, 'The precondition: core\'s calendar holds it.');
        $this->assertFalse(is_enrolled($context, (int) $seer->id, '', true));
        $this->assertFalse(is_viewing($context));
        $memo = [];
        $this->assertNull($scope->guide_course((int) $inbeta->id, $memo), 'No way in.');

        $this->set_permission($seer, 'moodle/course:view', CAP_ALLOW, $roleid, \core\context\system::instance());
        $this->assertTrue(is_viewing($context), 'The precondition: a way in as staff.');
        $memo = [];
        $this->assertNotNull(scope::for_live()->guide_course((int) $inbeta->id, $memo), 'The control: staff.');
    }

    /**
     * A suspended enrolment is no participant's course: in a category local_unlistedcourses holds unlisted, a reader who
     * enters as staff (core's calendar list under calendar_adminseesall) gets no waiver from it and is refused; the same
     * enrolment active again, the control, waives the category.
     *
     * @return void
     */
    public function test_a_suspended_enrolment_waives_no_unlisted_category(): void {
        global $DB;

        [, $inalpha, , , $alpha] = $this->world();
        set_config('calendar_adminseesall', 1);
        [$seer] = $this->calendar_manager(true);
        self::getDataGenerator()->enrol_user($seer->id, $inalpha->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->set_category_state((int) $alpha->id, category_discoverability::STATE_UNLISTED);
        $context = \core\context\course::instance($inalpha->id);

        $this->as_viewer($DB->get_record('user', ['id' => $seer->id], '*', MUST_EXIST));
        $scope = scope::for_live();
        $this->assertArrayHasKey((int) $inalpha->id, $scope->courses, 'The precondition: core\'s calendar holds it.');
        $this->assertTrue(is_enrolled($context, (int) $seer->id), 'The precondition: an enrolment row.');
        $this->assertFalse(is_enrolled($context, (int) $seer->id, '', true), 'The precondition: not an active one.');
        $this->assertTrue(is_viewing($context), 'The precondition: a way in as staff.');
        $memo = [];
        $this->assertNull($scope->guide_course((int) $inalpha->id, $memo), 'A suspended enrolment.');

        $DB->set_field('user_enrolments', 'status', ENROL_USER_ACTIVE, ['userid' => $seer->id]);
        $this->as_viewer($DB->get_record('user', ['id' => $seer->id], '*', MUST_EXIST));
        $memo = [];
        $this->assertNotNull(scope::for_live()->guide_course((int) $inalpha->id, $memo), 'The control: an active enrolment.');
    }

    /**
     * The enrolled student of a course in an unlisted category, with no relationship with the category, keeps the
     * course: it is theirs, whatever the category says.
     *
     * @return void
     */
    public function test_an_own_course_in_an_unlisted_category_stays(): void {
        [, $inalpha, , , $alpha] = $this->world();
        $student = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($student->id, $inalpha->id, 'student');
        $this->set_category_state((int) $alpha->id, category_discoverability::STATE_UNLISTED);

        $this->as_viewer($student);
        $this->assertFalse(
            \local_unlistedcourses\category_access::is_category_discoverable((int) $alpha->id),
            'The precondition: the category is withheld from them.'
        );
        $memo = [];
        $this->assertNotNull(scope::for_live()->guide_course((int) $inalpha->id, $memo));
    }

    /**
     * Logged in as somebody inside one course, the calendar's courses are that course alone, in every scope, and the
     * Guide adds nothing: the person's other courses and the category they hold the Guide's capability in are outside
     * the session's reach. The same person's own session, the control, reaches both courses and holds the capability.
     *
     * @return void
     */
    public function test_a_course_log_in_as_is_confined_to_its_course(): void {
        [$manager, $inalpha, $inbeta, $ids] = $this->world();
        $other = self::getDataGenerator()->create_course(['category' => $inbeta->category]);
        self::getDataGenerator()->enrol_user($manager->id, $inbeta->id, 'student');
        self::getDataGenerator()->enrol_user($manager->id, $other->id, 'student');

        $this->as_viewer($manager);
        $this->assertSame(0, scope::loginas_course());
        $this->assertTrue(scope::guide_holder(), 'The control: the own session holds the capability.');
        $this->assertEqualsCanonicalizing([(int) $inbeta->id, (int) $other->id], scope::for_viewer()->course_ids());
        $this->assertArrayHasKey((int) $inalpha->id, scope::for_guide(self::day())->added, 'The control: the Guide adds.');

        $this->setAdminUser();
        \core\session\manager::loginas((int) $manager->id, \core\context\course::instance($inbeta->id));
        self::forget_calendar();
        $this->assertSame((int) $inbeta->id, scope::loginas_course());
        $this->assertFalse(scope::guide_holder(), 'Logged in as, in a course.');
        $this->assertSame([(int) $inbeta->id], scope::for_viewer()->course_ids());
        $guide = scope::for_guide(self::day());
        $this->assertSame([(int) $inbeta->id], $guide->course_ids());
        $this->assertSame([], $guide->added);
        $this->assertNotContains($ids['alpha'], self::core_ids($guide));
        $live = scope::for_live();
        $memo = [];
        $this->assertNull($live->guide_course((int) $other->id, $memo), 'Another own course.');
        $this->assertNull($live->guide_course((int) $inalpha->id, $memo), 'A course of the holder\'s category.');
        $this->assertNotNull($live->guide_course((int) $inbeta->id, $memo), 'The course logged in to.');
        try {
            scope::for_viewer(0, true, (int) $other->id);
            $this->fail('A narrowing to another own course is not refused.');
        } catch (refusal $refusal) {
            $this->assertSame('calendarrangeunavailable', $refusal->errorcode);
        }
    }

    /**
     * Logged in as somebody at the site level is no course's session: nothing is confined.
     *
     * @return void
     */
    public function test_a_site_log_in_as_names_no_course(): void {
        [$manager, , $inbeta] = $this->world();
        self::getDataGenerator()->enrol_user($manager->id, $inbeta->id, 'student');

        \core\session\manager::loginas((int) $manager->id, \core\context\system::instance());
        self::forget_calendar();
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertSame(0, scope::loginas_course());
        $this->assertSame([(int) $inbeta->id], scope::for_viewer()->course_ids());
    }

    /**
     * The Guide's capability is offered where it is read: in a course's permissions, as well as a category's.
     *
     * @return void
     */
    public function test_the_capability_is_listed_at_a_course_and_a_category(): void {
        [, $inalpha, , , $alpha] = $this->world();
        update_capabilities('theme_dimensions');

        $names = static fn(\core\context $context): array => array_column($context->get_capabilities(), 'name');
        $this->assertContains(scope::GUIDE_CAPABILITY, $names(\core\context\course::instance($inalpha->id)));
        $this->assertContains(scope::GUIDE_CAPABILITY, $names(\core\context\coursecat::instance($alpha->id)));
        $this->assertNotContains(scope::GUIDE_CAPABILITY, $names(\core\context\user::instance(get_admin()->id)), 'Not at a user.');
    }
}
