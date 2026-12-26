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
 * Theme Dimensions - the areas offered only where something is the viewer's or open to them
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\category;

use PHPUnit\Framework\Attributes\CoversClass;
use local_unlistedcourses\access;
use local_unlistedcourses\discoverability;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\tests\recording_lock_factory;
use theme_dimensions\tests\refusing_lock_factory;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * The rule of {@see offers}: which areas the tree, the posters and the root's directory offer a viewer.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(offers::class)]
#[CoversClass(population::class)]
#[CoversClass(scope::class)]
final class offers_test extends \advanced_testcase {
    use fixture;

    /**
     * Both page-cutting modes: the rule prunes the tree both build.
     *
     * @return array
     */
    public static function statesort_provider(): array {
        return ['cut in PHP' => [true], 'cut in SQL' => [false]];
    }

    /**
     * Switch the rule on, offer the whole depth of the tree, and pick a page-cutting mode.
     *
     * @param bool $statesort Whether the page is cut in PHP.
     * @return void
     */
    private function rule_on(bool $statesort = true): void {
        set_config(offers::SETTING, '1', 'theme_dimensions');
        set_config(population::SETTING_TREEDEPTH, '0', 'theme_dimensions');
        set_config(population::SETTING_STATESORT, $statesort ? '1' : '0', 'theme_dimensions');
        offers::bump();
    }

    /**
     * The ids of the tree a viewer is offered under a root.
     *
     * @param int $rootid The root.
     * @return int[]
     */
    private function tree(int $rootid): array {
        self::forget();
        return array_map('intval', array_column(population::resolve(new criteria($rootid))->subcategories, 'id'));
    }

    /**
     * The ids of the posters' set (the accordion of the grouped page) a viewer is offered under a root.
     *
     * @param int $rootid The root.
     * @return int[]
     */
    private function accordion(int $rootid): array {
        self::forget();
        return array_map('intval', array_column(population::resolve(new criteria($rootid))->accordion, 'id'));
    }

    /**
     * The ids of the root's directory a viewer is offered.
     *
     * @return int[]
     */
    private function directory(): array {
        self::forget();
        return array_map('intval', array_column(population::resolve(new criteria(0))->directory, 'id'));
    }

    /**
     * A child category under a root holding one course, with the course.
     *
     * @param \core_course_category $root The parent.
     * @param string $name The child's name.
     * @return array [category, course]
     */
    private function area(\core_course_category $root, string $name): array {
        $generator = self::getDataGenerator();
        $category = $generator->create_category(['parent' => $root->id, 'name' => $name]);
        $course = $generator->create_course(['category' => $category->id]);
        return [$category, $course];
    }

    /**
     * Off, which is the default, every area the viewer may browse is offered, the empty one included.
     *
     * The control of every test below: the same tree, the rule not switched on.
     *
     * @return void
     */
    public function test_off_every_browsable_area_is_offered(): void {
        $this->resetAfterTest();
        set_config(population::SETTING_TREEDEPTH, '0', 'theme_dimensions');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $empty = $generator->create_category(['parent' => $root->id]);
        [$closed] = $this->area($root, 'Closed');

        $this->become($generator->create_user());
        $this->assertFalse(offers::enabled());
        $this->assertEqualsCanonicalizing([(int) $empty->id, (int) $closed->id], $this->tree((int) $root->id));
    }

    /**
     * On, an area is offered for an enrolment, an open method, a later window or guest access, and for nothing else.
     *
     * @param bool $statesort Whether the page is cut in PHP.
     * @return void
     */
    #[DataProvider('statesort_provider')]
    public function test_an_area_is_offered_for_what_is_the_viewers_or_open_to_them(bool $statesort): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $empty = $generator->create_category(['parent' => $root->id, 'name' => 'Empty']);
        [$mine, $minecourse] = $this->area($root, 'Mine');
        [$open, $opencourse] = $this->area($root, 'Open');
        [$later, $latercourse] = $this->area($root, 'Later');
        [$guest, $guestcourse] = $this->area($root, 'Guest');
        [$keyed, $keyedcourse] = $this->area($root, 'Keyed guest');
        [$closed] = $this->area($root, 'Nothing on offer');
        [$nonew, $nonewcourse] = $this->area($root, 'No new enrolments');
        [$ended, $endedcourse] = $this->area($root, 'Window closed');
        $this->enable_instance((int) $opencourse->id, 'self');
        $this->enable_instance((int) $latercourse->id, 'self', ['enrolstartdate' => time() + WEEKSECS]);
        $this->enable_instance((int) $guestcourse->id, 'guest');
        $this->enable_instance((int) $keyedcourse->id, 'guest', ['password' => 'secret']);
        $this->enable_instance((int) $nonewcourse->id, 'self', ['customint6' => 0]);
        $this->enable_instance((int) $endedcourse->id, 'self', ['enrolenddate' => time() - DAYSECS]);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $minecourse->id);
        $this->rule_on($statesort);

        $this->become($student);
        $expected = [(int) $mine->id, (int) $open->id, (int) $later->id, (int) $guest->id, (int) $keyed->id];
        $this->assertEqualsCanonicalizing($expected, $this->tree((int) $root->id));
        $this->assertEqualsCanonicalizing($expected, $this->accordion((int) $root->id), 'The posters follow the tree.');
        foreach ([$empty, $closed, $nonew, $ended] as $left) {
            $this->assertNotContains((int) $left->id, $this->tree((int) $root->id));
        }
    }

    /**
     * An application awaiting a decision and an enrolment that starts later are the viewer's; a suspended one is not.
     *
     * @return void
     */
    public function test_a_pending_or_later_enrolment_counts_and_a_suspended_one_does_not(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$later, $latercourse] = $this->area($root, 'Starts later');
        [$suspended, $suspendedcourse] = $this->area($root, 'Suspended');
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $latercourse->id, 'student', 'manual', time() + WEEKSECS);
        $generator->enrol_user($student->id, $suspendedcourse->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->rule_on();

        $this->become($student);
        $this->assertSame([(int) $later->id], $this->tree((int) $root->id));
    }

    /**
     * A favourite course is the viewer's own choice: its area is offered whatever its methods.
     *
     * @return void
     */
    public function test_a_favourite_course_offers_its_area(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$starred, $starredcourse] = $this->area($root, 'Starred');
        [$plain] = $this->area($root, 'Plain');
        $student = $generator->create_user();
        $this->rule_on();

        $this->become($student);
        $this->assertSame([], $this->tree((int) $root->id), 'Neither area holds anything for the student yet.');
        $service = \core_favourites\service_factory::get_service_for_user_context(\core\context\user::instance($student->id));
        $service->create_favourite(
            'core_course',
            'courses',
            (int) $starredcourse->id,
            \core\context\course::instance($starredcourse->id)
        );
        $this->assertSame([(int) $starred->id], $this->tree((int) $root->id));
        $this->assertNotContains((int) $plain->id, $this->tree((int) $root->id));
    }

    /**
     * A method restricted to a cohort offers its area to the cohort's members alone, read in the same request.
     *
     * @return void
     */
    public function test_a_cohort_restricted_method_offers_its_area_to_members_alone(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$restricted, $course] = $this->area($root, 'Members only');
        $cohort = $generator->create_cohort();
        $this->enable_instance((int) $course->id, 'self', ['customint5' => (int) $cohort->id]);
        $member = $generator->create_user();
        $other = $generator->create_user();
        cohort_add_member((int) $cohort->id, (int) $member->id);
        $this->rule_on();

        $this->become($other);
        $this->assertSame([], $this->tree((int) $root->id));
        $this->become($member);
        $this->assertSame([(int) $restricted->id], $this->tree((int) $root->id));

        // A member added without any event the index could hear is a member at once: membership is never cached.
        cohort_add_member((int) $cohort->id, (int) $other->id);
        $this->become($other);
        $this->assertSame([(int) $restricted->id], $this->tree((int) $root->id));
    }

    /**
     * An offer deep in the tree offers every area on its path, and only those.
     *
     * @return void
     */
    public function test_an_offer_deep_in_the_tree_offers_its_whole_path(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $parent = $generator->create_category(['parent' => $root->id, 'name' => 'Parent']);
        $sibling = $generator->create_category(['parent' => $root->id, 'name' => 'Sibling']);
        [$leaf, $course] = $this->area($parent, 'Leaf');
        $this->enable_instance((int) $course->id, 'self');
        $generator->create_course(['category' => $sibling->id]);
        $this->rule_on();

        $this->become($generator->create_user());
        $this->assertSame([(int) $parent->id, (int) $leaf->id], $this->tree((int) $root->id));
        $this->assertSame([(int) $parent->id], $this->accordion((int) $root->id), 'A poster per direct child holding an offer.');
    }

    /**
     * An offer under a category core hides from the viewer offers nothing: they would see none of its courses.
     *
     * @return void
     */
    public function test_an_offer_under_a_clamped_category_offers_nothing(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $parent = $generator->create_category(['parent' => $root->id, 'name' => 'Parent']);
        $hidden = $generator->create_category(['parent' => $parent->id, 'visible' => 0]);
        // Visible itself, so the clamp is all that keeps it from the student: create_course() would copy the category's flag.
        $course = $generator->create_course(['category' => $hidden->id, 'visible' => 1]);
        $this->assertSame(1, (int) get_course($course->id)->visible);
        $this->enable_instance((int) $course->id, 'self');
        $this->rule_on();

        $this->become($generator->create_user());
        $this->assertSame([], $this->tree((int) $root->id));

        // The control: the same offer in a visible category offers the parent.
        $this->setAdminUser();
        \core_course_category::get((int) $hidden->id)->show();
        offers::bump();
        $this->become($generator->create_user());
        $this->assertSame([(int) $parent->id, (int) $hidden->id], $this->tree((int) $root->id));
    }

    /**
     * An enrolment in a hidden course offers its area only to somebody who may see the course.
     *
     * @return void
     */
    public function test_a_hidden_course_offers_its_area_only_to_who_may_see_it(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $area = $generator->create_category(['parent' => $root->id]);
        $course = $generator->create_course(['category' => $area->id, 'visible' => 0]);
        $student = $generator->create_user();
        $teacher = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->rule_on();

        $this->become($student);
        $this->assertSame([], $this->tree((int) $root->id));
        $this->become($teacher);
        $this->assertSame([(int) $area->id], $this->tree((int) $root->id));
    }

    /**
     * A manager of one category is offered it, its subtree and its path; one who manages at the site, everything.
     *
     * @return void
     */
    public function test_a_category_manager_is_offered_the_categories_they_manage(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $parent = $generator->create_category(['parent' => $root->id, 'name' => 'Parent']);
        $managed = $generator->create_category(['parent' => $parent->id, 'name' => 'Managed']);
        $under = $generator->create_category(['parent' => $managed->id, 'name' => 'Under']);
        $other = $generator->create_category(['parent' => $root->id, 'name' => 'Other']);
        $local = $this->user_with(offers::MANAGE, \core\context\coursecat::instance($managed->id));
        $sitewide = $this->user_with(offers::MANAGE, \core\context\system::instance());
        $this->rule_on();

        $this->become($local);
        $this->assertSame([(int) $parent->id, (int) $managed->id, (int) $under->id], $this->tree((int) $root->id));
        $this->assertNotNull(population::scope(new criteria((int) $root->id))->relevant, 'A category manager is judged.');

        $this->become($sitewide);
        $this->assertEqualsCanonicalizing(
            [(int) $parent->id, (int) $managed->id, (int) $under->id, (int) $other->id],
            $this->tree((int) $root->id)
        );
        self::forget();
        $this->assertNull(
            population::scope(new criteria((int) $root->id))->relevant,
            'A site-wide manager is not judged at all: no index, no statement.'
        );
    }

    /**
     * The root's directory offers the top-level areas with something for the viewer, and the empty ones go.
     *
     * @return void
     */
    public function test_the_root_directory_offers_only_the_areas_with_something(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $top = $generator->create_category(['name' => 'Top with an offer']);
        $course = $generator->create_course(['category' => $top->id]);
        $this->enable_instance((int) $course->id, 'self');
        $empty = $generator->create_category(['name' => 'Top and empty']);
        $student = $generator->create_user();

        $this->become($student);
        $this->assertContains((int) $empty->id, $this->directory(), 'Off, the empty area is a card.');

        $this->rule_on();
        $this->become($student);
        $directory = $this->directory();
        $this->assertContains((int) $top->id, $directory);
        $this->assertNotContains((int) $empty->id, $directory);
    }

    /**
     * The guest account can only use guest access: an area with a self enrolment alone is not offered to it.
     *
     * @return void
     */
    public function test_the_guest_is_offered_guest_access_alone(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$selfarea, $selfcourse] = $this->area($root, 'Self');
        [$guestarea, $guestcourse] = $this->area($root, 'Guest');
        $this->enable_instance((int) $selfcourse->id, 'self');
        $this->enable_instance((int) $guestcourse->id, 'guest');
        $this->rule_on();

        $this->become(guest_user());
        $this->assertSame([(int) $guestarea->id], $this->tree((int) $root->id));
        $this->become($generator->create_user());
        $this->assertEqualsCanonicalizing([(int) $selfarea->id, (int) $guestarea->id], $this->tree((int) $root->id));
    }

    /**
     * The rule prunes what is offered and withholds nothing: a pruned area's course is still listed above it.
     *
     * @return void
     */
    public function test_a_pruned_areas_courses_are_still_listed(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$area, $course] = $this->area($root, 'Nothing on offer');
        $this->rule_on();

        $this->become($generator->create_user());
        $this->assertSame([], $this->tree((int) $root->id));
        self::forget();
        $this->assertContains((int) $course->id, $this->ids((int) $root->id, ['sort' => criteria::SORT_NAME]));
        $this->assertNotNull(population::scope(new criteria((int) $area->id)), 'Its own page still opens.');
    }

    /**
     * A visitor's scope is never judged: the anonymous shell has its own rule.
     *
     * @return void
     */
    public function test_a_visitor_is_not_judged(): void {
        $this->resetAfterTest();
        $this->rule_on();
        $scope = new scope();
        $scope->anonymous = true;
        $scope->viewerid = 0;
        $this->assertFalse(offers::applies($scope));
        // The control: the same scope for a logged-in viewer is judged.
        $scope->anonymous = false;
        $scope->viewerid = (int) self::getDataGenerator()->create_user()->id;
        $this->assertTrue(offers::applies($scope));
    }

    /**
     * Every course the classifier calls open, free or keyed for a viewer has its area offered to them.
     *
     * The direction that matters: the index may offer an area with nothing a viewer can use (it errs towards
     * showing), and must never prune one the classifier would draw a way in for.
     *
     * @return void
     */
    public function test_every_course_the_classifier_opens_has_its_area_offered(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $cohort = $generator->create_cohort();
        $student = $generator->create_user();
        cohort_add_member((int) $cohort->id, (int) $student->id);
        $variants = [
            ['self', []],
            ['self', ['customint3' => 1]],
            ['self', ['customint5' => (int) $cohort->id]],
            ['self', ['enrolenddate' => time() + DAYSECS]],
            ['guest', []],
            ['guest', ['password' => 'secret']],
        ];
        $courseids = [];
        foreach ($variants as $index => [$enrol, $fields]) {
            [, $course] = $this->area($root, 'Variant ' . $index);
            $this->enable_instance((int) $course->id, $enrol, $fields);
            $courseids[] = (int) $course->id;
        }
        $this->rule_on();

        $this->become($student);
        $scope = population::scope(new criteria((int) $root->id));
        $verdicts = classifier::classify($courseids, $scope);
        foreach ($courseids as $courseid) {
            $state = $verdicts[$courseid]['state'];
            $category = (int) get_course($courseid)->category;
            if (classifier::rank($state) <= 1) {
                $this->assertTrue($scope->is_relevant($category), "Course {$courseid} is {$state} and its area is offered.");
            }
        }
        $this->assertCount(count($variants), array_filter(
            $verdicts,
            static fn(array $verdict): bool => classifier::rank($verdict['state']) === 1
        ), 'Every variant is a way in, so the check above ran on each.');
    }

    /**
     * The index is kept and served until a method changes: a write no event announces is not seen, an event's is.
     *
     * @return void
     */
    public function test_the_index_is_kept_until_a_method_changes(): void {
        global $DB;
        $this->resetAfterTest();
        // The observers run after a commit; the rollback transaction PostgreSQL wraps a test in would hold them.
        $this->preventResetByRollback();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$area, $course] = $this->area($root, 'Opens');
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'self'], '*', MUST_EXIST);
        $this->rule_on();
        $student = $generator->create_user();

        $this->become($student);
        $this->assertSame([], $this->tree((int) $root->id));

        // A raw write fires no event: the index still serves what it read.
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['id' => $instance->id]);
        $this->assertSame([], $this->tree((int) $root->id), 'Kept: nothing announced the write.');

        // The plugin's own API fires enrol_instance_updated, which mints a new token.
        enrol_get_plugin('self')->update_status($instance, ENROL_INSTANCE_DISABLED);
        enrol_get_plugin('self')->update_status($instance, ENROL_INSTANCE_ENABLED);
        $this->assertSame([(int) $area->id], $this->tree((int) $root->id));
    }

    /**
     * A course moved into another category moves its offer with it.
     *
     * @return void
     */
    public function test_a_moved_course_moves_its_offer(): void {
        $this->resetAfterTest();
        // The observers run after a commit; the rollback transaction PostgreSQL wraps a test in would hold them.
        $this->preventResetByRollback();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$from, $course] = $this->area($root, 'From');
        $to = $generator->create_category(['parent' => $root->id, 'name' => 'To']);
        $this->enable_instance((int) $course->id, 'self');
        $this->rule_on();

        $this->become($generator->create_user());
        $this->assertSame([(int) $from->id], $this->tree((int) $root->id));
        $this->setAdminUser();
        move_courses([(int) $course->id], (int) $to->id);
        $this->become($generator->create_user());
        $this->assertSame([(int) $to->id], $this->tree((int) $root->id));
    }

    /**
     * An index stops serving when a method it counted closes, with no event at all, and serves the window's last second.
     *
     * Core's methods still take enrolments in the second they end, so the area is offered then, from the index in hand:
     * the lock is what a rebuild takes.
     *
     * @return void
     */
    public function test_the_index_stops_serving_when_a_counted_window_closes(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$area, $course] = $this->area($root, 'Closing');
        $this->enable_instance((int) $course->id, 'self', ['enrolenddate' => $clock->time() + 100]);
        $this->rule_on();
        $student = $generator->create_user();

        $this->become($student);
        $this->assertSame([(int) $area->id], $this->tree((int) $root->id));
        $index = offers::index();
        $this->assertSame($clock->time() + 100, $index['validuntil'], 'Valid until the window closes.');

        self::record_locks();
        $clock->bump(100);
        $this->assertSame($index, offers::index(), 'The second it ends.');
        $this->assertSame([], recording_lock_factory::$log, 'Served, not rebuilt.');
        $this->assertSame([(int) $area->id], $this->tree((int) $root->id));

        $clock->bump(1);
        $this->assertArrayNotHasKey((int) $area->id, offers::index()['categories'], 'Rebuilt past the close.');
        $this->assertSame(['get:index', 'release:index'], recording_lock_factory::$log);
    }

    /**
     * A guest instance with a past end date, which core reads nowhere, leaves the index one that can be served.
     *
     * The guest form has no such field; an upload of courses or a restored backup can write one. The area is offered
     * whatever the date says, and the index stands until its token turns.
     *
     * @return void
     */
    public function test_a_guest_instances_past_end_date_does_not_expire_the_index(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen();
        $this->enable_enrol('guest');
        [$area, $course] = $this->area(self::getDataGenerator()->create_category(), 'Guest');
        $this->enable_instance((int) $course->id, 'guest', ['enrolenddate' => $clock->time() - 10]);
        self::record_locks();
        offers::bump();

        $index = offers::index();
        $this->assertArrayHasKey((int) $area->id, $index['categories'], 'Precondition: the instance is counted.');
        $this->assertSame(['get:index', 'release:index'], recording_lock_factory::$log, 'Precondition: built under the lock.');
        $this->assertSame($clock->time() + offers::ROTATION, $index['validuntil']);
        $this->assertSame($index, offers::index());
        $this->assertCount(2, recording_lock_factory::$log, 'Served warm, it takes no lock.');
    }

    /**
     * Enabling a method site-wide fires no event, and the index sees it through its signature.
     *
     * @return void
     */
    public function test_the_enabled_methods_are_part_of_the_signature(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$area, $course] = $this->area($root, 'Self');
        $this->enable_enrol('self');
        $this->enable_instance((int) $course->id, 'self');
        $this->rule_on();
        $student = $generator->create_user();

        $this->become($student);
        $this->assertSame([(int) $area->id], $this->tree((int) $root->id));
        set_config('enrol_plugins_enabled', 'manual');
        $this->assertSame([], $this->tree((int) $root->id), 'The method switched off site-wide offers nothing.');
    }

    /**
     * An unlisted course offers its area only when local_unlistedcourses would name it to the viewer.
     *
     * A window that opens later is an offer of a listed course, and the plugin names an unlisted one only to somebody
     * it would let in now (a method open to them, guest access): an area shown for it would tell the viewer the course
     * exists. The controls: the unlisted courses open now and with guest access are named and offered, and the other
     * one, listed again (the event renews the index), is offered too.
     *
     * @return void
     */
    public function test_an_unlisted_course_offers_its_area_only_when_the_plugin_names_it(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$open, $opencourse] = $this->area($root, 'Open now');
        [$guest, $guestcourse] = $this->area($root, 'Guest access');
        [$later, $latercourse] = $this->area($root, 'Opens later');
        $this->enable_instance((int) $opencourse->id, 'self');
        $this->enable_instance((int) $guestcourse->id, 'guest');
        $this->enable_instance((int) $latercourse->id, 'self', ['enrolstartdate' => time() + WEEKSECS]);
        foreach ([$opencourse, $guestcourse, $latercourse] as $course) {
            $this->set_course_state((int) $course->id, discoverability::STATE_UNLISTED);
        }
        $this->rule_on();

        $this->become($generator->create_user());
        $this->assertEqualsCanonicalizing([(int) $open->id, (int) $guest->id], $this->tree((int) $root->id));

        $this->set_course_state((int) $latercourse->id, discoverability::STATE_DEFAULT);
        $this->assertEqualsCanonicalizing(
            [(int) $open->id, (int) $guest->id, (int) $later->id],
            $this->tree((int) $root->id),
            'Listed again, it offers its area.'
        );
    }

    /**
     * local_unlistedcourses answers for the session's user alone, so a scope of somebody else names no unlisted course.
     *
     * The student is not named a course whose window opens later; the administrator in session would be (staff), and
     * must not lend that answer to the student's scope. That the plugin's answer seeds an area at all is held by
     * {@see self::test_an_unlisted_course_offers_its_area_only_when_the_plugin_names_it()}.
     *
     * @return void
     */
    public function test_an_unlisted_course_is_asked_about_the_session_user_alone(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        [$hidden, $hiddencourse] = $this->area($root, 'Unlisted, closed');
        $this->set_course_state((int) $hiddencourse->id, discoverability::STATE_UNLISTED);
        $this->enable_instance((int) $hiddencourse->id, 'self', ['enrolstartdate' => time() + WEEKSECS]);
        $this->rule_on();

        $this->become($generator->create_user());
        self::forget();
        $scope = population::scope(new criteria((int) $root->id));
        $this->assertArrayNotHasKey((int) $hidden->id, offers::relevant($scope), 'Not named to the student.');
        $this->setAdminUser();
        self::forget();
        $this->assertArrayNotHasKey((int) $hidden->id, offers::relevant($scope), 'Nor on the administrator\'s word.');
    }

    /**
     * enrol_coursecompleted offers its area to a viewer actively enrolled in the course it names, and to nobody else.
     *
     * The control is a viewer whose enrolment in that course is suspended.
     *
     * @return void
     */
    public function test_a_course_completed_method_offers_its_area_to_who_works_towards_it(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $elsewhere = $generator->create_category();
        $prerequisite = $generator->create_course(['category' => $elsewhere->id]);
        [$next, $nextcourse] = $this->area($root, 'Next step');
        $this->completed_instance($nextcourse, (int) $prerequisite->id);
        $working = $generator->create_user();
        $generator->enrol_user($working->id, $prerequisite->id);
        $suspended = $generator->create_user();
        $generator->enrol_user($suspended->id, $prerequisite->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->rule_on();

        $this->become($working);
        $this->assertSame([(int) $next->id], $this->tree((int) $root->id));
        $this->become($suspended);
        $this->assertSame([], $this->tree((int) $root->id), 'A suspended enrolment works towards nothing.');
    }

    /**
     * However the token is renewed, the shared store holds one index, and it is the new token's.
     *
     * A token that is gone stands for one past the definition's ttl, which the file store refuses to read and never
     * removes: nothing then tells which index was the old token's. The control is an entry of another key, which counts.
     *
     * @return void
     */
    public function test_a_new_token_leaves_one_index_in_the_store(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen();
        $cache = \cache::make('theme_dimensions', 'categoryoffers');
        $causes = [
            'age' => static fn() => $clock->bump(offers::ROTATION),
            'a change' => static fn() => offers::bump(),
            'its loss' => static fn() => $cache->delete('token'),
        ];
        offers::index();
        $keys = self::kept_keys();
        $this->assertCount(2, $keys, 'Precondition: the token and the index.');
        foreach ($causes as $cause => $renew) {
            $old = $cache->get('token')['token'];
            $renew();
            offers::index();
            $new = $cache->get('token')['token'];
            $this->assertNotSame($old, $new, "The token was renewed by {$cause}.");
            $this->assertSame($keys, self::kept_keys(), "Renewed by {$cause}, the store holds the same two entries.");
            $this->assertSame($new, $cache->get('index')['token'], 'And the index is the new token\'s.');
        }
        $cache->set('another', 1);
        $this->assertCount(3, self::kept_keys(), 'Control: another key is another entry.');
    }

    /**
     * Every key the shared cache's store holds for the index and its token, whatever its shape.
     *
     * The loader publishes no list of its keys, so the store is asked.
     *
     * @return string[]
     */
    private static function kept_keys(): array {
        $cache = \cache::make('theme_dimensions', 'categoryoffers');
        $keys = (new \ReflectionMethod($cache, 'get_store'))->invoke($cache)->find_all();
        sort($keys);
        return $keys;
    }

    /**
     * An index stored with a token that is not the current one is never served, and is written over.
     *
     * The control is the same index stored with the current token, which is served.
     *
     * @return void
     */
    public function test_an_index_under_an_old_token_is_never_served(): void {
        $this->resetAfterTest();
        $cache = \cache::make('theme_dimensions', 'categoryoffers');
        $built = offers::index();
        $old = $cache->get('token')['token'];
        $stale = ['categories' => [77 => ['enrol' => true]]] + $built;
        offers::bump();
        $current = $cache->get('token')['token'];

        $cache->set('index', ['token' => $old, 'index' => $stale]);
        $this->assertArrayNotHasKey(77, offers::index()['categories'], 'The old token\'s is refused.');
        $this->assertSame($current, $cache->get('index')['token'], 'And written over.');

        $cache->set('index', ['token' => $current, 'index' => $stale]);
        $this->assertSame($stale, offers::index(), 'Control: with the current token.');
    }

    /**
     * An index built while a change is announced is stored with the token read before it, so the next reader builds again.
     *
     * The database stands for the other request: it answers the build's statement and mints a token meanwhile. The
     * control is the read after the next one, which is served.
     *
     * @return void
     */
    public function test_an_index_built_across_a_change_is_not_served_after_it(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        self::record_locks();
        $cache = \cache::make('theme_dimensions', 'categoryoffers');
        // A first index leaves the configuration read, so the build's statement is all that is asked of the database.
        offers::index();
        offers::bump();
        $old = $cache->get('token')['token'];
        $real = $DB;
        $statements = 0;
        $double = $this->createStub(\moodle_database::class);
        $double->method('get_in_or_equal')->willReturnCallback(static fn(...$args) => $real->get_in_or_equal(...$args));
        $double->method('get_recordset_sql')->willReturnCallback(static function (...$args) use ($real, &$statements) {
            $statements++;
            $rows = $real->get_recordset_sql(...$args);
            offers::bump();
            return $rows;
        });
        try {
            $DB = $double;
            offers::index();
        } finally {
            $DB = $real;
        }
        $this->assertSame(1, $statements, 'Precondition: it was built, once.');
        $this->assertNotSame($old, $cache->get('token')['token'], 'Precondition: a change was announced meanwhile.');
        $this->assertSame($old, $cache->get('index')['token']);

        recording_lock_factory::$log = [];
        offers::index();
        $this->assertSame(['get:index', 'release:index'], recording_lock_factory::$log, 'The next reader builds.');
        offers::index();
        $this->assertCount(2, recording_lock_factory::$log, 'Control: that index is served.');
    }

    /**
     * What one instance offers anybody, method by method.
     *
     * @return void
     */
    public function test_terms_per_method(): void {
        $now = 1000000;
        $costs = ['fee' => 0.0, 'paypal' => 5.0];
        $row = static fn(string $enrol, array $fields = []): \stdClass => (object) ($fields + [
            'enrol' => $enrol, 'password' => '', 'enrolenddate' => 0, 'customint1' => 0, 'customint4' => 0,
            'customint5' => 0, 'customint6' => 1, 'cost' => 0,
        ]);
        $this->assertSame(
            ['kind' => offers::KIND_ENROL, 'cohortid' => 0, 'after' => 0],
            offers::terms($row('self'), $costs, $now)
        );
        $this->assertSame(['kind' => offers::KIND_ENROL, 'cohortid' => 7, 'after' => 0], offers::terms(
            $row('apply', ['customint5' => 7]),
            $costs,
            $now
        ));
        $this->assertNull(offers::terms($row('apply', ['customint5' => -1]), $costs, $now), 'The restore sentinel.');
        $this->assertNull(offers::terms($row('self', ['customint6' => 0]), $costs, $now));
        $this->assertNull(offers::terms($row('self', ['enrolenddate' => $now - 1]), $costs, $now));
        $this->assertNotNull(offers::terms($row('self', ['enrolenddate' => $now + 1]), $costs, $now));
        $this->assertSame(offers::KIND_GUEST, offers::terms($row('guest', ['password' => 'x']), $costs, $now)['kind']);
        $this->assertNull(offers::terms($row('fee'), $costs, $now), 'No price anywhere.');
        $this->assertNotNull(offers::terms($row('fee', ['cost' => 10]), $costs, $now));
        $this->assertNotNull(offers::terms($row('paypal'), $costs, $now), 'The default price.');
        $this->assertNull(offers::terms($row('autoenrol'), $costs, $now));
        $this->assertNotNull(offers::terms($row('autoenrol', ['customint4' => 1]), $costs, $now));
        $this->assertNull(offers::terms($row('conditional', ['customint6' => 0]), $costs, $now));
        $this->assertNotNull(offers::terms($row('conditional'), $costs, $now));
        $this->assertNull(offers::terms($row('coursecompleted'), $costs, $now), 'It names no course.');
        $this->assertSame(
            ['kind' => offers::KIND_AFTER, 'cohortid' => 0, 'after' => 9],
            offers::terms($row('coursecompleted', ['customint1' => 9]), $costs, $now)
        );
        $this->assertNull(offers::terms($row('manual'), $costs, $now));
    }

    /**
     * With a warm index the rule costs the viewer's two statements, and a cold one the build's statement and its lock's.
     *
     * @return void
     */
    public function test_the_rule_costs_two_statements_on_a_warm_index(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        for ($i = 0; $i < 5; $i++) {
            [, $course] = $this->area($root, 'Area ' . $i);
            $this->enable_instance((int) $course->id, 'self');
        }
        $student = $generator->create_user();
        $this->become($student);
        $criteria = static fn(): criteria => new criteria((int) $root->id);

        set_config(population::SETTING_TREEDEPTH, '0', 'theme_dimensions');
        // Each measure follows a warm-up: a setting just written leaves core's config and capability caches cold.
        population::scope($criteria());
        $off = $this->reads(static fn() => population::scope($criteria()));
        $this->rule_on();
        population::scope($criteria());
        $warm = $this->reads(static fn() => population::scope($criteria()));
        $this->assertSame($off + 2, $warm, 'The viewer\'s cohorts and favourites.');

        offers::bump();
        $cold = $this->reads(static fn() => population::scope($criteria()));
        // One statement read through a recordset, which perf_get_reads() counts as up to three on PostgreSQL, and the
        // lock taken and given back, which are statements where locks live in the database.
        $this->assertGreaterThan($warm, $cold, 'A new token rebuilds the index.');
        $this->assertLessThanOrEqual($warm + 5, $cold, 'With one statement and the lock.');
    }

    /**
     * Past the probe cap only some unlisted courses are asked about, and every area keeps its turn.
     *
     * The first area holds more courses than the cap, all of them closed to the student for now, and the
     * other two one course each, open now. Asked in the order they were created, the first area would
     * spend every question. The control is the rule on a smaller set, held by
     * {@see self::test_an_unlisted_course_offers_its_area_only_when_the_plugin_names_it()}.
     *
     * @return void
     */
    public function test_the_unlisted_probe_is_capped_and_every_area_has_its_turn(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $root = $generator->create_category();
        $crowded = $generator->create_category(['parent' => $root->id, 'name' => 'Crowded']);
        [$first, $firstcourse] = $this->area($root, 'First');
        [$second, $secondcourse] = $this->area($root, 'Second');
        $courses = [(int) $firstcourse->id, (int) $secondcourse->id];
        for ($i = 0; $i < population::PROBE_CAP + 5; $i++) {
            $courseid = (int) $generator->create_course(['category' => $crowded->id])->id;
            $this->enable_instance($courseid, 'self', ['enrolstartdate' => time() + WEEKSECS]);
            $courses[] = $courseid;
        }
        $this->enable_instance((int) $firstcourse->id, 'self');
        $this->enable_instance((int) $secondcourse->id, 'self');
        foreach ($courses as $courseid) {
            $this->set_course_state($courseid, discoverability::STATE_UNLISTED);
        }
        $this->rule_on();

        $this->become($generator->create_user());
        $scope = population::scope(new criteria((int) $root->id));
        $this->assertArrayHasKey((int) $first->id, $scope->relevant, 'An area of one course is asked about.');
        $this->assertArrayHasKey((int) $second->id, $scope->relevant);
        $this->assertArrayNotHasKey((int) $crowded->id, $scope->relevant, 'No course of it opens yet.');

        // The oldest course of the crowded area opens now: the plugin would name it, and it is past the cap.
        $DB->set_field('enrol', 'enrolstartdate', 0, ['courseid' => $courses[2], 'enrol' => 'self']);
        self::forget();
        $this->assertCount(1, access::filter_courses([(object) ['id' => $courses[2], 'category' => (int) $crowded->id]]));
        self::forget();
        $scope = population::scope(new criteria((int) $root->id));
        $this->assertArrayNotHasKey((int) $crowded->id, $scope->relevant, 'Not asked about: the cap is the listing\'s.');

        // The newest one is the first of its area to be asked.
        $DB->set_field('enrol', 'enrolstartdate', 0, ['courseid' => end($courses), 'enrol' => 'self']);
        self::forget();
        $scope = population::scope(new criteria((int) $root->id));
        $this->assertArrayHasKey((int) $crowded->id, $scope->relevant);
    }

    /**
     * A scope for judging rows does not tell the areas apart: it reads nothing of the rule, and the page's scope does.
     *
     * @return void
     */
    public function test_a_scope_for_judging_rows_asks_nothing_of_the_rule(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        [$area, $course] = $this->area($generator->create_category(), 'Open');
        $this->enable_instance((int) $course->id, 'self');
        $this->rule_on();
        $this->become($generator->create_user());

        $page = null;
        $gate = null;
        population::scope(new criteria(0));
        $drawing = $this->reads(static function () use (&$page): void {
            $page = population::scope(new criteria(0));
        });
        $judging = $this->reads(static function () use (&$gate): void {
            $gate = population::gate_scope();
        });
        $this->assertArrayHasKey((int) $area->id, $page->relevant, 'The control: a page is told its areas.');
        $this->assertNull($gate->relevant);
        $this->assertSame([$page->open, $page->clamps], [$gate->open, $gate->clamps], 'The same categories, the same clamps.');
        $this->assertSame($drawing - 2, $judging, 'Without the rule\'s two statements.');
    }

    /**
     * Use the lock factory that writes down what it grants and can stand for another process.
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
     * The index is built under a lock, once: a request that waited serves what the one before stored.
     *
     * The callback stands for that other request: it stores an index naming a category of its own while this one waits.
     *
     * @return void
     */
    public function test_the_index_is_built_by_one_request_at_a_time(): void {
        $this->resetAfterTest();
        self::record_locks();
        $cache = \cache::make('theme_dimensions', 'categoryoffers');
        offers::bump();

        $built = offers::index();
        $this->assertSame(['get:index', 'release:index'], recording_lock_factory::$log, 'Built under the lock, released.');
        $this->assertSame($built, offers::index());
        $this->assertCount(2, recording_lock_factory::$log, 'Served warm, it takes no lock.');

        offers::bump();
        $theirs = ['categories' => [77 => ['enrol' => true]]] + $built;
        recording_lock_factory::$ongranted = static function () use ($cache, $theirs): void {
            $cache->set('index', ['token' => $cache->get('token')['token'], 'index' => $theirs]);
        };
        $this->assertSame($theirs, offers::index(), 'What the request before stored, not a second build.');
    }

    /**
     * A request that cannot have the lock answers from its own build and stores nothing.
     *
     * The control is the same request with the lock granted, which stores it.
     *
     * @return void
     */
    public function test_an_index_built_without_the_lock_is_not_stored(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        [$area, $course] = $this->area($generator->create_category(), 'Open');
        $this->enable_instance((int) $course->id, 'self');
        require_once($CFG->dirroot . '/theme/dimensions/tests/fixtures/refusing_lock_factory.php');
        $CFG->lock_factory = refusing_lock_factory::class;
        $cache = \cache::make('theme_dimensions', 'categoryoffers');
        offers::bump();

        $this->assertArrayHasKey((int) $area->id, offers::index()['categories'], 'It still answers.');
        $this->assertFalse($cache->get('index'), 'And stores nothing.');

        self::record_locks();
        offers::index();
        $this->assertSame($cache->get('token')['token'], $cache->get('index')['token']);
    }

    /**
     * A search offers every area holding a match, though the rule offers it nothing at rest; an area with no match stays out.
     *
     * The page would otherwise say that no area holds the course its own total counts. The controls: the same pages at rest.
     *
     * @param bool $statesort Whether the page is cut in PHP.
     * @return void
     */
    #[DataProvider('statesort_provider')]
    public function test_a_search_offers_the_areas_holding_a_match(bool $statesort): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $top = $generator->create_category(['name' => 'Top']);
        $area = $generator->create_category(['parent' => $top->id, 'name' => 'Nothing on offer']);
        $generator->create_course(['category' => $area->id, 'fullname' => 'Zymurgy basics']);
        [$without] = $this->area($top, 'No match');
        $other = $generator->create_category(['name' => 'Other top']);
        $generator->create_course(['category' => $other->id]);
        $this->rule_on($statesort);
        $this->become($generator->create_user());

        $this->assertSame([], $this->directory(), 'Control: at rest, no area has anything for this person.');
        $this->assertSame([], $this->accordion((int) $top->id), 'Control: at rest.');

        foreach ([[0, (int) $top->id], [(int) $top->id, (int) $area->id]] as [$pageid, $areaid]) {
            self::forget();
            $criteria = new criteria($pageid, ['search' => 'Zymurgy']);
            $result = population::resolve($criteria);
            $counts = array_column($result->accordion, 'count', 'id');
            $this->assertSame([$areaid => 1], array_map('intval', $counts), "The page {$pageid} offers the match's area alone.");
            $results = \theme_dimensions\output\category_listing::results($result, $criteria, 0);
            $this->assertTrue($results['filtered']);
            $this->assertFalse($results['allempty'], 'So it never says that nothing matched.');
        }
        $this->assertNotContains((int) $without->id, array_column($result->subcategories, 'id'));
    }

    /**
     * An area on the page for a search's matches alone says so, for the client to take it away with the search.
     *
     * The control is the area offered at rest, which the same search matches in too and which says nothing.
     *
     * Changes that must make it fail: the areas the search adds not told from the others; the mark kept off the poster.
     *
     * @param bool $statesort Whether the page is cut in PHP.
     * @return void
     */
    #[DataProvider('statesort_provider')]
    public function test_a_search_marks_the_areas_it_alone_offers(bool $statesort): void {
        global $PAGE;
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $top = $generator->create_category(['name' => 'Top']);
        $mine = $generator->create_category(['parent' => $top->id, 'name' => 'Mine']);
        $course = $generator->create_course(['category' => $mine->id, 'fullname' => 'Zymurgy of mine']);
        $found = $generator->create_category(['name' => 'Found top']);
        $areas = [];
        foreach ([$top->id, $found->id] as $parentid) {
            $area = $generator->create_category(['parent' => $parentid, 'name' => 'Found']);
            $generator->create_course(['category' => $area->id, 'fullname' => 'Zymurgy basics']);
            $areas[] = (int) $area->id;
        }
        $user = $generator->create_and_enrol($course, 'student');
        $this->rule_on($statesort);
        $this->become($user);

        $options = ['search' => 'Zymurgy', 'withposters' => true];
        $criteria = new criteria((int) $top->id, $options);
        $page = population::resolve($criteria);
        $this->assertEquals(
            [(int) $mine->id => false, $areas[0] => true],
            array_column($page->posters, 'matchonly', 'id')
        );
        self::forget();
        $root = population::resolve(new criteria(0, $options));
        $marks = array_column($root->directory, 'matchonly', 'id');
        $this->assertSame([false, true], [$marks[(int) $top->id], $marks[(int) $found->id]]);

        $listing = new \theme_dimensions\output\category_listing(
            \core_course_category::get((int) $top->id),
            $criteria,
            $page,
            \theme_dimensions\output\category_toolbar::VIEW_CARDS
        );
        $PAGE->set_url('/course/index.php', ['categoryid' => $top->id]);
        $renderer = $PAGE->get_renderer('core');
        $html = $renderer->render_from_template('theme_dimensions/category_listing', $listing->export_for_template($renderer));
        $this->assertSame(1, substr_count($html, 'data-matchonly="1"'));
        $this->assertMatchesRegularExpression('~data-categoryid="' . $areas[0] . '"[^>]* data-matchonly="1"~', $html);
    }

    /**
     * A page whose every area holds nothing for the viewer draws, hidden, where a search made in place lists its areas.
     *
     * The controls: the rule off draws the posters, and a category with no subcategory draws no section at all.
     *
     * Changes that must make it fail: the section left out with the posters; the section, or anything in it, showing at rest.
     *
     * @return void
     */
    public function test_a_page_left_with_no_area_draws_where_a_search_lists_them(): void {
        global $PAGE;
        $this->resetAfterTest();
        $top = self::getDataGenerator()->create_category(['name' => 'Top']);
        [$area] = $this->area($top, 'Nothing on offer');
        $PAGE->set_url('/course/index.php', ['categoryid' => $top->id]);
        $renderer = $PAGE->get_renderer('core');
        $page = function (\core_course_category $category) use ($renderer): \DOMXPath {
            self::forget();
            $criteria = new criteria((int) $category->id, ['withposters' => true]);
            $listing = new \theme_dimensions\output\category_listing(
                $category,
                $criteria,
                population::resolve($criteria),
                \theme_dimensions\output\category_toolbar::VIEW_CARDS
            );
            $dom = new \DOMDocument();
            @$dom->loadHTML('<meta charset="utf-8">' . $renderer->render_from_template(
                'theme_dimensions/category_listing',
                $listing->export_for_template($renderer)
            ));
            return new \DOMXPath($dom);
        };
        $section = '//section[@data-region="dim-areas"]';
        $this->become(self::getDataGenerator()->create_user());

        $drawn = $page($top);
        $this->assertSame(1, $drawn->query($section . '[not(@hidden)]//article[@data-region="dim-area"]')->length, 'Control.');

        $this->rule_on();
        $pruned = $page($top);
        $this->assertSame(1, $pruned->query($section . '[@hidden]')->length, 'It shows nothing at rest.');
        $this->assertSame(1, $pruned->query($section . '/div[@data-region="dim-areas-others"][@hidden]/ul')->length);
        $this->assertSame(0, $pruned->query($section . '//article')->length);
        $this->assertSame(0, $pruned->query($section . '//*[@data-region="dim-vitrine-empty"]')->length);
        $this->assertSame(1, $pruned->query('//section[@data-region="dim-direct"][not(@hidden)]')->length, 'The page is these.');

        $this->assertSame(0, $page($area)->query($section)->length, 'Control: no area was left out of this page.');
    }

    /**
     * A flat page under a criterion offers, in its tree, the areas holding a match, though the rule offers them nothing at rest.
     *
     * The controls: the same page at rest, and the area with no match, which stays out.
     *
     * Changes that must make it fail: the matches of a flat page not tallied for its tree, in either page-cutting mode.
     *
     * @param bool $statesort Whether the page is cut in PHP.
     * @return void
     */
    #[DataProvider('statesort_provider')]
    public function test_a_flat_pages_tree_offers_the_areas_holding_a_match(bool $statesort): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $top = $generator->create_category(['name' => 'Top']);
        $area = $generator->create_category(['parent' => $top->id, 'name' => 'Nothing on offer']);
        $course = $generator->create_course(['category' => $area->id, 'fullname' => 'Zymurgy basics']);
        $this->area($top, 'No match');
        $this->rule_on($statesort);
        $this->become($generator->create_user());
        $flat = function (array $options) use ($top): page_result {
            self::forget();
            return population::resolve(new criteria((int) $top->id, $options + ['sort' => criteria::SORT_NAME]));
        };

        $this->assertSame([], $flat([])->subcategories, 'Control: at rest.');
        $found = $flat(['search' => 'Zymurgy']);
        $this->assertSame([(int) $course->id], $found->ids());
        $this->assertSame([(int) $area->id], array_column($found->subcategories, 'id'));

        // Chosen, the area is still named: the filter's chip and the count line read its name off the tree.
        $chosen = $flat(['search' => 'Zymurgy', 'cat' => (int) $area->id]);
        $this->assertSame([(int) $area->id], array_column($chosen->subcategories, 'id'));
        $this->assertSame([], $flat(['search' => 'zzzz'])->subcategories, 'No match, no area.');
    }

    /**
     * The tally of a flat page's matches is one statement of the SQL cut, asked only where the rule prunes and a term narrows.
     *
     * The controls: with the rule off, or at rest, the page costs what it cost without the tally; the PHP cut holds its
     * population, so it counts for nothing in either case.
     *
     * Changes that must make it fail: the tally taken with the rule off, or at rest.
     *
     * @return void
     */
    public function test_only_a_narrowed_flat_page_under_the_rule_pays_for_the_tally(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $top = $generator->create_category(['name' => 'Top']);
        $area = $generator->create_category(['parent' => $top->id, 'name' => 'Nothing on offer']);
        $generator->create_course(['category' => $area->id, 'fullname' => 'Zymurgy basics']);
        $this->become($generator->create_user());
        $cost = function (bool $rule, bool $statesort, string $term) use ($top): int {
            $this->rule_on($statesort);
            set_config(offers::SETTING, $rule ? '1' : '0', 'theme_dimensions');
            $page = static fn() => population::resolve(new criteria((int) $top->id, [
                'sort' => criteria::SORT_NAME,
                'search' => $term,
            ]));
            // A warm-up first: the settings just written leave core's caches cold, and the index is built once.
            $page();
            return $this->reads($page);
        };

        $this->assertSame($cost(true, false, '') + 1, $cost(true, false, 'Zymurgy'), 'One grouped statement.');
        $this->assertSame($cost(false, false, ''), $cost(false, false, 'Zymurgy'), 'None with the rule off.');
        $this->assertSame($cost(false, false, '') + 2, $cost(true, false, ''), 'None at rest: the rule\'s two, and no more.');
        $this->assertSame($cost(true, true, ''), $cost(true, true, 'Zymurgy'), 'None in the PHP cut.');
    }

    /**
     * The root whose every area the rule leaves out keeps its search line, and answers there a term that matches nothing.
     *
     * The page at rest says that there is no area to show; a term it finds nothing for is told so instead, in the box the
     * client shows for a term typed in place, beside the panel's place, without which the posters' component does not
     * mount. The controls: a term that matches, which draws its area, and a root with no category this person may open,
     * which has nothing to search and draws no line until an address brings a term.
     *
     * Changes that must make it fail: the areas left out not recorded at the root; the search line drawn for posters
     * alone; the search's boxes or the panel's place left out with the posters; "no area" said beside "nothing matches".
     *
     * @param bool $statesort Whether the page is cut in PHP.
     * @return void
     */
    #[DataProvider('statesort_provider')]
    public function test_a_root_left_with_no_area_still_searches(bool $statesort): void {
        global $PAGE;
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $top = $generator->create_category(['name' => 'Top']);
        $generator->create_course(['category' => $top->id, 'fullname' => 'Zymurgy basics']);
        $this->rule_on($statesort);
        $student = $generator->create_user();
        $PAGE->set_url('/course/index.php');
        $renderer = $PAGE->get_renderer('core');
        $root = function (string $term) use ($renderer): array {
            self::forget();
            $criteria = new criteria(0, ['search' => $term, 'withposters' => true]);
            $result = population::resolve($criteria);
            $listing = new \theme_dimensions\output\category_listing(
                \core_course_category::top(),
                $criteria,
                $result,
                \theme_dimensions\output\category_toolbar::VIEW_CARDS
            );
            $dom = new \DOMDocument();
            @$dom->loadHTML('<meta charset="utf-8">' . $renderer->render_from_template(
                'theme_dimensions/category_directory',
                $listing->export_for_template($renderer)
            ));
            return [$result, new \DOMXPath($dom)];
        };
        $drawn = static fn(\DOMXPath $page): array => [
            'line' => $page->query('//form//input[@name="q"]')->length,
            'posters' => $page->query('//article[@data-region="dim-area"]')->length,
            'panel' => $page->query('//ul[@data-region="dim-areas-grid"]/li[@data-region="dim-panel"][@hidden]')->length,
            'nothing' => $page->query('//div[@data-region="dim-areas-empty"][not(@hidden)]')->length,
            'noarea' => $page->query('//div[@data-region="dim-vitrine-empty"][not(@hidden)]')->length,
        ];

        $this->become($student);
        [$result, $page] = $root('');
        $this->assertSame([[], true], [$result->directory, $result->pruned], 'Precondition: every area is left out.');
        $this->assertSame(['line' => 1, 'posters' => 0, 'panel' => 1, 'nothing' => 0, 'noarea' => 1], $drawn($page));

        [, $page] = $root('zzzz');
        $told = ['line' => 1, 'posters' => 0, 'panel' => 1, 'nothing' => 1, 'noarea' => 0];
        $this->assertSame($told, $drawn($page), 'It says that nothing matched.');

        [$result, $page] = $root('Zymurgy');
        $this->assertSame([(int) $top->id], array_column($result->directory, 'id'), 'Control: a match draws its area.');
        $this->assertSame(['line' => 1, 'posters' => 1, 'panel' => 1, 'nothing' => 0, 'noarea' => 0], $drawn($page));

        $this->setAdminUser();
        foreach (\core_course_category::top()->get_children() as $category) {
            $category->hide();
        }
        $this->become($student);
        [$result, $page] = $root('');
        $this->assertFalse($result->pruned, 'Control: nothing was left out of a root with nothing to open.');
        $this->assertSame(['line' => 0, 'posters' => 0, 'panel' => 0, 'nothing' => 0, 'noarea' => 1], $drawn($page));
        $this->assertSame(1, $drawn($root('zz')[1])['line'], 'An address with a term keeps its box.');
    }
}
