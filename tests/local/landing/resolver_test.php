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
 * Theme Dimensions - Tests for the enrolment eligibility resolver
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the enrolment eligibility resolver.
 *
 * The apply cases are skipped on sites without enrol_apply installed (the
 * theme has no dependency on it; the adapter is duck-typed), so this suite
 * stays green on the theme's own CI, which does not install enrol_apply.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(resolver::class)]
#[CoversClass(resolution::class)]
#[CoversClass(method::class)]
final class resolver_test extends \advanced_testcase {
    /**
     * Forget what the plugin remembered about a viewer: its memos are keyed by user and course id, which a reset database reuses.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        \local_unlistedcourses\access::reset_caches();
    }

    /**
     * Enable an enrol plugin site-wide.
     *
     * @param string $plugin The enrol plugin name.
     * @return void
     */
    private function enable_enrol(string $plugin): void {
        \core\plugininfo\enrol::enable_plugin($plugin, true);
    }

    /**
     * Enable a course's existing instance of one enrol method and return it fresh.
     *
     * @param int $courseid The course id.
     * @param string $enrol The enrol plugin name.
     * @return \stdClass The updated {enrol} record.
     */
    private function enabled_instance(int $courseid, string $enrol): \stdClass {
        global $DB;
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => $enrol], '*', MUST_EXIST);
        enrol_get_plugin($enrol)->update_status($instance, ENROL_INSTANCE_ENABLED);
        return $DB->get_record('enrol', ['id' => $instance->id], '*', MUST_EXIST);
    }

    /**
     * Skip the test when enrol_apply is not installed on this site.
     *
     * @return void
     */
    private function require_enrol_apply(): void {
        if (!\core_component::get_component_directory('enrol_apply')) {
            $this->markTestSkipped('enrol_apply is not installed on this site.');
        }
    }

    /**
     * Add an enabled enrol_apply instance to a course.
     *
     * @param \stdClass $course The course record.
     * @param array $fields Extra instance fields.
     * @return \stdClass The {enrol} record.
     */
    private function add_apply_instance(\stdClass $course, array $fields = []): \stdClass {
        global $DB;
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $plugin = enrol_get_plugin('apply');
        $id = $plugin->add_instance($course, $fields + [
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
            'roleid' => $studentrole->id,
        ]);
        return $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * A visitor gets the visitor state and is offered guest access only.
     */
    public function test_visitor_state_offers_only_guest_access(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $course = self::getDataGenerator()->create_course();
        $this->enabled_instance($course->id, 'self');
        $this->enabled_instance($course->id, 'guest');

        $this->setUser(null);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
        $this->assertCount(1, $resolution->methods);
        $this->assertSame(method::TYPE_GUEST, $resolution->methods[0]->type);
        $this->assertFalse($resolution->methods[0]->requirespassword);

        // The Moodle guest account is a visitor too.
        $this->setGuestUser();
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
        $this->assertCount(1, $resolution->methods);
    }

    /**
     * A visitor has a login way in only where a login could lead to an enrolment.
     *
     * Guest access needs no login and manual enrolment offers nothing to press, so a course with only
     * those has none, for a visitor and for the guest account alike. An open self instance is the
     * control, and it counts with nothing to say about seats or a deadline - the offers list leaves such
     * an instance out, the login does not. A closed window and new enrolments switched off take it away
     * again, through the same predicate the offers read.
     */
    public function test_a_visitor_has_a_login_way_in_only_where_a_login_leads_somewhere(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $course = self::getDataGenerator()->create_course();
        $this->enabled_instance($course->id, 'guest');
        $this->assertTrue($DB->record_exists('enrol', [
            'courseid' => $course->id,
            'enrol' => 'manual',
            'status' => ENROL_INSTANCE_ENABLED,
        ]), 'Precondition: the manual instance is enabled.');

        $this->setUser(null);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
        $this->assertFalse($resolution->loginwayin, 'Guest access and manual enrolment are no way in through a login.');
        $this->assertSame(method::TYPE_GUEST, $resolution->methods[0]->type);
        $this->setGuestUser();
        $this->assertFalse(resolver::resolve($course)->loginwayin, 'The guest account is a visitor too.');

        $self = $this->enabled_instance($course->id, 'self');
        $this->setUser(null);
        $resolution = resolver::resolve($course);
        $this->assertTrue($resolution->loginwayin, 'Control: an open self instance is a way in.');
        $this->assertSame([], $resolution->offers, 'Precondition: it declares neither seats nor a deadline.');

        $DB->set_field('enrol', 'enrolenddate', time() - DAYSECS, ['id' => $self->id]);
        $this->assertFalse(resolver::resolve($course)->loginwayin, 'Its window has closed.');

        $DB->set_field('enrol', 'enrolenddate', 0, ['id' => $self->id]);
        $DB->set_field('enrol', 'customint6', 0, ['id' => $self->id]);
        $this->assertFalse(resolver::resolve($course)->loginwayin, 'It takes no new enrolments.');
    }

    /**
     * An enrol_fee or enrol_paypal instance that states no price is no login way in, and declares no deadline either.
     *
     * Its window is open, so the shared predicate would admit it, but no account would be offered a payment there: no
     * cost of its own and no default, or a currency that is not a three-letter code ({@see resolver::instance_cost()}, the
     * account's own rule). A visitor would log in for nothing. The control, in the same method, is the instance with a
     * cost and a valid currency: a way in, an offer with its deadline, and a price.
     */
    public function test_a_fee_or_paypal_instance_without_a_price_is_no_login_way_in(): void {
        global $DB;
        $this->resetAfterTest();
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        foreach (['fee', 'paypal'] as $type) {
            $this->enable_enrol($type);
            enrol_get_plugin($type)->set_config('cost', 0);
            $course = self::getDataGenerator()->create_course();
            $id = enrol_get_plugin($type)->add_instance($course, [
                'status' => ENROL_INSTANCE_ENABLED, 'roleid' => $studentrole, 'cost' => 0, 'currency' => 'BRL',
                'enrolenddate' => time() + 10 * DAYSECS,
            ]);
            $this->setUser(null);
            $cases = [
                'no cost and no default' => ['cost', 0, '290.00'],
                'a currency that is no code' => ['currency', 'brl', 'BRL'],
            ];
            foreach ($cases as $case => [$field, $broken, $sound]) {
                if ($field === 'currency') {
                    $DB->set_field('enrol', 'cost', '290.00', ['id' => $id]);
                }
                $DB->set_field('enrol', $field, $broken, ['id' => $id]);
                $resolution = resolver::resolve($course);
                $this->assertFalse($resolution->loginwayin, "{$type}, {$case}: no way in through a login.");
                $this->assertSame([], $resolution->offers, "{$type}, {$case}: no deadline declared.");
                $this->assertSame([], $resolution->prices, "{$type}, {$case}: no price.");

                $DB->set_field('enrol', $field, $sound, ['id' => $id]);
                $resolution = resolver::resolve($course);
                $this->assertTrue($resolution->loginwayin, "The control of {$type}, {$case}: a way in.");
                $this->assertSame([$id], array_map(fn(\stdClass $i): int => (int) $i->id, $resolution->offers), 'Its offer.');
                $this->assertCount(1, $resolution->prices, 'Its price.');
            }
            \core\plugininfo\enrol::enable_plugin($type, false);
        }
    }

    /**
     * Whether a visitor has a free way in: guest access with no password, or a free method open to anybody who logs in.
     *
     * Read by the phone bar, which states no price beside a free way ({@see resolution::$freewayin}). A paid instance is
     * none, a guest access behind a password is none, a self instance whose window has closed is none; each is the
     * control of the case beside it. An account is never asked.
     */
    public function test_a_visitor_has_a_free_way_in_only_where_nothing_is_paid_for(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $course = self::getDataGenerator()->create_course();
        enrol_get_plugin('fee')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED, 'cost' => '290.00', 'currency' => 'BRL',
            'roleid' => (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
        ]);
        $this->setUser(null);
        $this->assertFalse(resolver::resolve($course)->freewayin, 'A paid instance alone: no free way.');

        $guest = $this->enabled_instance($course->id, 'guest');
        $this->assertTrue(resolver::resolve($course)->freewayin, 'Guest access with no password.');
        $DB->set_field('enrol', 'password', 'secret', ['id' => $guest->id]);
        $this->assertFalse(resolver::resolve($course)->freewayin, 'Guest access behind a password.');

        $self = $this->enabled_instance($course->id, 'self');
        $this->assertTrue(resolver::resolve($course)->freewayin, 'An open self instance.');
        $DB->set_field('enrol', 'enrolenddate', time() - DAYSECS, ['id' => $self->id]);
        $this->assertFalse(resolver::resolve($course)->freewayin, 'Its window has closed.');

        $DB->set_field('enrol', 'enrolenddate', 0, ['id' => $self->id]);
        $this->setUser(self::getDataGenerator()->create_user());
        $this->assertFalse(resolver::resolve($course)->freewayin, 'An account is never asked.');
    }

    /**
     * An enabled enrol_coursecompleted instance is a login way in: after the login it names its prerequisite.
     *
     * It is carried by the fallback rule (the plugin overrides enrol_page_hook()), so this runs only where the
     * plugin is installed.
     */
    public function test_a_course_completed_instance_is_a_login_way_in(): void {
        global $DB;
        $this->resetAfterTest();
        if (!\core_component::get_component_directory('enrol_coursecompleted')) {
            $this->markTestSkipped('enrol_coursecompleted is not installed on this site.');
        }
        $this->enable_enrol('coursecompleted');
        $generator = self::getDataGenerator();
        $prerequisite = $generator->create_course();
        $course = $generator->create_course();
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);

        $this->setUser(null);
        $this->assertFalse(resolver::resolve($course)->loginwayin, 'Control: manual enrolment alone.');

        $DB->insert_record('enrol', (object) [
            'enrol' => 'coursecompleted',
            'courseid' => (int) $course->id,
            'status' => ENROL_INSTANCE_ENABLED,
            'sortorder' => 9,
            'roleid' => (int) $studentrole->id,
            'customint1' => (int) $prerequisite->id,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $this->assertTrue(resolver::resolve($course)->loginwayin);
    }

    /**
     * An actively enrolled user is sent to the course, whatever methods exist.
     */
    public function test_enrolled_user_gets_the_enrolled_state(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $course = self::getDataGenerator()->create_course();
        $this->enabled_instance($course->id, 'self');
        $user = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($user->id, $course->id);

        $this->setUser($user);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_ENROLLED, $resolution->state);
        $this->assertSame([], $resolution->methods);
    }

    /**
     * A suspended enrolment is not "enrolled": the user is back to the method list.
     */
    public function test_suspended_enrolment_is_not_enrolled(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $user = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($user->id, $course->id, null, 'manual', 0, 0, ENROL_USER_SUSPENDED);

        $this->setUser($user);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
    }

    /**
     * An eligible self enrolment is offered, and carries the enrolment-key flag.
     */
    public function test_eligible_self_enrolment_is_open(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->enabled_instance($course->id, 'self');
        $this->setUser(self::getDataGenerator()->create_user());

        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
        $this->assertCount(1, $resolution->methods);
        $this->assertSame(method::TYPE_SELF, $resolution->methods[0]->type);
        $this->assertFalse($resolution->methods[0]->requirespassword);

        $DB->set_field('enrol', 'password', 'chave', ['id' => $instance->id]);
        $resolution = resolver::resolve($course);
        $this->assertTrue($resolution->methods[0]->requirespassword);
    }

    /**
     * An ineligible self enrolment is hidden entirely, never shown as a teaser.
     */
    public function test_ineligible_self_enrolment_is_hidden(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->enabled_instance($course->id, 'self');
        $this->setUser(self::getDataGenerator()->create_user());

        // Restricted to a cohort the user is not a member of.
        $cohort = self::getDataGenerator()->create_cohort();
        $DB->set_field('enrol', 'customint5', $cohort->id, ['id' => $instance->id]);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
        $this->assertSame([], $resolution->methods);

        // Enrolment window already over.
        $DB->set_field('enrol', 'customint5', 0, ['id' => $instance->id]);
        $DB->set_field('enrol', 'enrolenddate', time() - DAYSECS, ['id' => $instance->id]);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);

        // Control: with the window restored, the method is back.
        $DB->set_field('enrol', 'enrolenddate', 0, ['id' => $instance->id]);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
    }

    /**
     * A usable fee method carries the resolved cost and currency.
     */
    public function test_fee_method_carries_cost_and_currency(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $course = self::getDataGenerator()->create_course();
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        enrol_get_plugin('fee')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $studentrole->id,
            'cost' => '180.50',
            'currency' => 'BRL',
        ]);
        $this->setUser(self::getDataGenerator()->create_user());

        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
        $this->assertCount(1, $resolution->methods);
        $this->assertSame(method::TYPE_FEE, $resolution->methods[0]->type);
        $this->assertSame(180.50, $resolution->methods[0]->cost);
        $this->assertSame('BRL', $resolution->methods[0]->currency);
    }

    /**
     * The fee method falls back to the plugin's default cost, and hides on the fee hook's own checks.
     */
    public function test_fee_hidden_cases_mirror_the_hook(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $course = self::getDataGenerator()->create_course();
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $plugin = enrol_get_plugin('fee');
        $id = $plugin->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $studentrole->id,
            'cost' => 0,
            'currency' => 'BRL',
        ]);
        $user = self::getDataGenerator()->create_user();
        $this->setUser($user);

        // No instance cost and no plugin default: misconfigured, hidden.
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);

        // The plugin-level default cost fills in.
        $plugin->set_config('cost', '99.00');
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
        $this->assertSame(99.00, $resolution->methods[0]->cost);

        // Enrolment window not open yet.
        $DB->set_field('enrol', 'enrolstartdate', time() + DAYSECS, ['id' => $id]);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
        $DB->set_field('enrol', 'enrolstartdate', 0, ['id' => $id]);

        // An existing enrolment row on this instance (whatever its status) hides it.
        $instance = $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
        $plugin->enrol_user($instance, $user->id, null, 0, 0, ENROL_USER_SUSPENDED);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
    }

    /**
     * Methods with no user-facing enrolment UI never surface, and the hook detector tells them apart.
     */
    public function test_plugins_without_a_hook_are_skipped(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $this->setUser(self::getDataGenerator()->create_user());

        // A fresh course has manual enabled and self/guest disabled: nothing usable.
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
        $this->assertSame([], $resolution->methods);

        $this->assertFalse(resolver::overrides_enrol_page_hook(enrol_get_plugin('manual')));
        $this->assertFalse(resolver::overrides_enrol_page_hook(enrol_get_plugin('cohort')));
        $this->assertTrue(resolver::overrides_enrol_page_hook(enrol_get_plugin('self')));
        $this->assertTrue(resolver::overrides_enrol_page_hook(enrol_get_plugin('guest')));
        $this->assertTrue(resolver::overrides_enrol_page_hook(enrol_get_plugin('fee')));
    }

    /**
     * Usable methods arrive in instance sortorder, guest access included whenever its instance is enabled.
     */
    public function test_methods_follow_instance_sortorder(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $this->enable_enrol('fee');
        $this->enable_enrol('guest');
        $course = self::getDataGenerator()->create_course();
        $this->enabled_instance($course->id, 'self');
        $this->enabled_instance($course->id, 'guest');
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        enrol_get_plugin('fee')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $studentrole->id,
            'cost' => '50.00',
            'currency' => 'BRL',
        ]);
        $this->setUser(self::getDataGenerator()->create_user());

        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);

        $types = array_map(static fn($method) => $method->type, $resolution->methods);
        $this->assertSame([method::TYPE_GUEST, method::TYPE_SELF, method::TYPE_FEE], $types);

        $sortorders = array_map(static fn($method) => (int) $method->instance->sortorder, $resolution->methods);
        $sorted = $sortorders;
        sort($sorted);
        $this->assertSame($sorted, $sortorders);
    }

    /**
     * An eligible enrol_apply instance is offered; its own gates hide it entirely.
     */
    public function test_apply_eligibility(): void {
        global $DB;
        $this->resetAfterTest();
        $this->require_enrol_apply();
        $this->enable_enrol('apply');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->add_apply_instance($course);
        $this->setUser(self::getDataGenerator()->create_user());

        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
        $this->assertCount(1, $resolution->methods);
        $this->assertSame(method::TYPE_APPLY, $resolution->methods[0]->type);

        // Cohort restriction: not a member, hidden.
        $cohort = self::getDataGenerator()->create_cohort();
        $DB->set_field('enrol', 'customint5', $cohort->id, ['id' => $instance->id]);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);

        // The fail-closed sentinel a cross-site restore writes.
        $DB->set_field('enrol', 'customint5', -1, ['id' => $instance->id]);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
        $DB->set_field('enrol', 'customint5', 0, ['id' => $instance->id]);

        // Applicant cap already reached by someone else's application.
        $DB->set_field('enrol', 'customint3', 1, ['id' => $instance->id]);
        $other = self::getDataGenerator()->create_user();
        $instance = $DB->get_record('enrol', ['id' => $instance->id], '*', MUST_EXIST);
        enrol_get_plugin('apply')->enrol_user($instance, $other->id, null, 0, 0, ENROL_USER_SUSPENDED);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
    }

    /**
     * Enrolled from a later date: the state is scheduled, and an open self instance beside it is listed as a method.
     *
     * The viewer is told when the course opens to them,
     * and offered every method that would really take them now - the route the card's line points at. A course with
     * no other method is the control: scheduled, and nothing listed.
     */
    public function test_a_scheduled_enrolment_is_scheduled_and_lists_the_methods_beside_it(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $course = self::getDataGenerator()->create_course();
        $this->enabled_instance($course->id, 'self');
        $bare = self::getDataGenerator()->create_course();
        $start = time() + 4 * DAYSECS;
        $user = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($user->id, $course->id, 'student', 'manual', $start, 0);
        self::getDataGenerator()->enrol_user($user->id, $bare->id, 'student', 'manual', $start, 0);

        $this->setUser($user);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_SCHEDULED, $resolution->state);
        $this->assertSame($start, $resolution->startsat);
        $this->assertSame(0, $resolution->endsat);
        $this->assertSame(\local_unlistedcourses\access::RELATIONSHIP_SCHEDULED, $resolution->relationship);
        $types = array_map(static fn($method) => $method->type, $resolution->methods);
        $this->assertSame([method::TYPE_SELF], $types, 'The route the card prints is on the page it opens.');

        $plain = resolver::resolve($bare);
        $this->assertSame(resolution::STATE_SCHEDULED, $plain->state, 'Control: scheduled with nothing beside it.');
        $this->assertSame([], $plain->methods);

        // Control: somebody with no row is offered the open self instance on the same course.
        $this->setUser(self::getDataGenerator()->create_user());
        $control = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $control->state);
        $this->assertNotEmpty($control->methods);
    }

    /**
     * A suspended or ended relationship rides beside the methods, never instead of them.
     *
     * The suspended viewer is offered the open self instance on the same course (core's default), and
     * told about the suspension; the ended one, on a course with no other method, is closed and told when the
     * enrolment ended. A viewer with no row is the control: the same open state, no relationship.
     */
    public function test_a_suspended_or_ended_relationship_rides_beside_the_methods(): void {
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $this->enabled_instance($course->id, 'self');
        $closed = $generator->create_course();
        $suspended = $generator->create_user();
        $generator->enrol_user($suspended->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $ended = $generator->create_user();
        $end = time() - 3 * DAYSECS;
        $generator->enrol_user($ended->id, $closed->id, 'student', 'manual', $end - 10 * DAYSECS, $end);

        $this->setUser($suspended);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
        $this->assertSame(\local_unlistedcourses\access::RELATIONSHIP_SUSPENDED, $resolution->relationship);
        $this->assertSame([method::TYPE_SELF], array_map(static fn($method) => $method->type, $resolution->methods));

        $this->setUser($ended);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($closed);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
        $this->assertSame(\local_unlistedcourses\access::RELATIONSHIP_EXPIRED, $resolution->relationship);
        $this->assertSame($end, $resolution->endsat);

        $this->setUser($generator->create_user());
        \local_unlistedcourses\access::reset_caches();
        $control = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $control->state, 'Control: the same course, open.');
        $this->assertSame(\local_unlistedcourses\access::RELATIONSHIP_NONE, $control->relationship);
        $this->assertNull($control->endsat);
    }

    /**
     * A waiting-list application is pending, and its relationship says it is on the waiting list.
     */
    public function test_a_waiting_list_application_is_pending_on_the_waiting_list(): void {
        $this->resetAfterTest();
        $this->require_enrol_apply();
        $this->enable_enrol('apply');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->add_apply_instance($course);
        $waiting = self::getDataGenerator()->create_user();
        $applicant = self::getDataGenerator()->create_user();
        enrol_get_plugin('apply')->enrol_user($instance, $waiting->id, null, 0, 0, 2);
        enrol_get_plugin('apply')->enrol_user($instance, $applicant->id, null, 0, 0, ENROL_USER_SUSPENDED);

        $this->setUser($waiting);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_PENDING, $resolution->state);
        $this->assertSame(\local_unlistedcourses\access::RELATIONSHIP_WAITLISTED, $resolution->relationship);
        $this->assertGreaterThan(0, $resolution->appliedtime);

        $this->setUser($applicant);
        \local_unlistedcourses\access::reset_caches();
        $control = resolver::resolve($course);
        $this->assertSame(resolution::STATE_PENDING, $control->state);
        $this->assertSame(\local_unlistedcourses\access::RELATIONSHIP_PENDING, $control->relationship, 'Control.');
    }

    /**
     * enrol_coursecompleted is never a method: its prerequisite is named only to a viewer working towards it.
     *
     * Runs only where the plugin is installed, because the resolver asks local_unlistedcourses' per-course rule,
     * which asks the plugin. The stranger is the control: closed, and told no prerequisite.
     */
    public function test_a_course_completed_instance_names_its_prerequisite_to_its_learner_only(): void {
        global $DB;

        $this->resetAfterTest();
        if (!\core_component::get_component_directory('enrol_coursecompleted')) {
            $this->markTestSkipped('enrol_coursecompleted is not installed on this site.');
        }
        $this->enable_enrol('coursecompleted');
        $generator = self::getDataGenerator();
        $prerequisite = $generator->create_course();
        $course = $generator->create_course();
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $DB->insert_record('enrol', (object) [
            'enrol' => 'coursecompleted',
            'courseid' => (int) $course->id,
            'status' => ENROL_INSTANCE_ENABLED,
            'sortorder' => 9,
            'roleid' => (int) $studentrole->id,
            'customint1' => (int) $prerequisite->id,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $learner = $generator->create_user();
        $generator->enrol_user($learner->id, $prerequisite->id);

        $this->setUser($learner);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state, 'Nothing to press: no fallback widget.');
        $this->assertSame([], $resolution->methods);
        $this->assertSame((int) $prerequisite->id, $resolution->prerequisiteid);

        $this->setUser($generator->create_user());
        \local_unlistedcourses\access::reset_caches();
        $control = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $control->state);
        $this->assertNull($control->prerequisiteid, 'Control: nobody else hears of the prerequisite.');
    }

    /**
     * An existing application turns the state pending, while other methods stay listed.
     */
    public function test_apply_pending_state(): void {
        global $DB;
        $this->resetAfterTest();
        $this->require_enrol_apply();
        $this->enable_enrol('apply');
        $this->enable_enrol('fee');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->add_apply_instance($course);
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        enrol_get_plugin('fee')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $studentrole->id,
            'cost' => '50.00',
            'currency' => 'BRL',
        ]);
        $user = self::getDataGenerator()->create_user();
        enrol_get_plugin('apply')->enrol_user($instance, $user->id, null, 0, 0, ENROL_USER_SUSPENDED);

        $this->setUser($user);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_PENDING, $resolution->state);
        $this->assertGreaterThan(0, $resolution->appliedtime);

        // The apply instance itself is out; the fee alternative is still offered.
        $types = array_map(static fn($method) => $method->type, $resolution->methods);
        $this->assertNotContains(method::TYPE_APPLY, $types);
        $this->assertContains(method::TYPE_FEE, $types);
    }

    /**
     * An approved application whose period has run out is no pending application.
     *
     * With enrol_apply's keep-on-expiry action the approved row stays ENROL_USER_ACTIVE and only its
     * end date is past, so it must neither read as an application awaiting approval nor offer the
     * form again. The suspended row beside it is the control: the same resolver, the same course,
     * and that one IS pending - without it "no pending state" would hold for a resolver that never
     * reported one.
     */
    public function test_an_approved_expired_application_is_not_pending(): void {
        $this->resetAfterTest();
        $this->require_enrol_apply();
        $this->enable_enrol('apply');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->add_apply_instance($course);
        $plugin = enrol_get_plugin('apply');
        $approved = self::getDataGenerator()->create_user();
        $waiting = self::getDataGenerator()->create_user();
        $plugin->enrol_user($instance, $approved->id, null, time() - 10 * DAYSECS, time() - DAYSECS, ENROL_USER_ACTIVE);
        $plugin->enrol_user($instance, $waiting->id, null, 0, 0, ENROL_USER_SUSPENDED);

        $this->setUser($approved);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertNotSame(resolution::STATE_PENDING, $resolution->state);
        $this->assertNull($resolution->appliedtime);
        $types = array_map(static fn($method) => $method->type, $resolution->methods);
        $this->assertNotContains(method::TYPE_APPLY, $types, 'The approved applicant is not offered the form again.');

        $this->setUser($waiting);
        \local_unlistedcourses\access::reset_caches();
        $control = resolver::resolve($course);
        $this->assertSame(resolution::STATE_PENDING, $control->state, 'A suspended row is an application awaiting approval.');
        $this->assertGreaterThan(0, $control->appliedtime);
    }

    /**
     * A row that is not active but whose period ran out is no application awaiting a decision.
     *
     * This is what core's expiry sweep leaves of an approved application under enrol_apply's suspend action: the row
     * is re-suspended with its past end date, and enrol_apply's own queue does not list it. The controls are two
     * rows of the same instance that are not active either: one with no end date and one whose end date is ahead,
     * both pending, so the lapsed one is told apart by its end date alone.
     */
    public function test_a_lapsed_application_is_not_pending(): void {
        $this->resetAfterTest();
        $this->require_enrol_apply();
        $this->enable_enrol('apply');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->add_apply_instance($course);
        $plugin = enrol_get_plugin('apply');
        $lapsed = self::getDataGenerator()->create_user();
        $waiting = self::getDataGenerator()->create_user();
        $dated = self::getDataGenerator()->create_user();
        $plugin->enrol_user($instance, $lapsed->id, null, time() - 10 * DAYSECS, time() - 5 * DAYSECS, ENROL_USER_SUSPENDED);
        $plugin->enrol_user($instance, $waiting->id, null, 0, 0, ENROL_USER_SUSPENDED);
        $plugin->enrol_user($instance, $dated->id, null, 0, time() + 5 * DAYSECS, ENROL_USER_SUSPENDED);

        $this->setUser($lapsed);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertNotSame(resolution::STATE_PENDING, $resolution->state);
        $this->assertNull($resolution->appliedtime);
        $types = array_map(static fn($method) => $method->type, $resolution->methods);
        $this->assertNotContains(method::TYPE_APPLY, $types, 'The row is still there: the form is not offered again.');

        foreach (['no end date' => $waiting, 'an end date ahead' => $dated] as $label => $user) {
            $this->setUser($user);
            \local_unlistedcourses\access::reset_caches();
            $control = resolver::resolve($course);
            $this->assertSame(resolution::STATE_PENDING, $control->state, "Control: a row with {$label} is awaiting a decision.");
            $this->assertGreaterThan(0, $control->appliedtime);
        }
    }

    /**
     * An application stays pending when enrol_apply or its instance is switched off, and nothing is offered for it.
     *
     * enrol_apply's queue reads neither the instance's status nor the plugin's enablement, so the applicant is told the
     * application waits. The approved row on the same disabled instance is active, and so no application at all:
     * the one shape that tells the status clause apart, because an active row on an enabled instance is enrolled
     * before the question is asked.
     */
    public function test_an_application_stays_pending_while_apply_is_switched_off(): void {
        $this->resetAfterTest();
        $this->require_enrol_apply();
        $this->enable_enrol('apply');
        $course = self::getDataGenerator()->create_course();
        $instance = $this->add_apply_instance($course);
        $plugin = enrol_get_plugin('apply');
        $applicant = self::getDataGenerator()->create_user();
        $approved = self::getDataGenerator()->create_user();
        $plugin->enrol_user($instance, $applicant->id, null, 0, 0, ENROL_USER_SUSPENDED);
        $plugin->enrol_user($instance, $approved->id, null, 0, 0, ENROL_USER_ACTIVE);

        \core\plugininfo\enrol::enable_plugin('apply', false);
        $this->assertArrayNotHasKey('apply', enrol_get_plugins(true), 'Precondition: enrol_apply is off site-wide.');
        $this->setUser($applicant);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_PENDING, $resolution->state, 'The plugin is off; the application still waits.');
        $this->assertGreaterThan(0, $resolution->appliedtime);
        $this->assertSame([], $resolution->methods, 'Nobody can decide it, so nothing is offered.');

        $this->enable_enrol('apply');
        $plugin->update_status($instance, ENROL_INSTANCE_DISABLED);
        $this->assertArrayHasKey('apply', enrol_get_plugins(true), 'Precondition: enrol_apply is back on.');
        $this->assertArrayNotHasKey($instance->id, enrol_get_instances($course->id, true), 'Precondition: the instance is off.');
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_PENDING, $resolution->state, 'The instance is off; the application still waits.');
        $this->assertSame([], $resolution->methods);

        $this->setUser($approved);
        \local_unlistedcourses\access::reset_caches();
        $this->assertFalse(is_enrolled(\core\context\course::instance($course->id), $approved, '', true), 'Precondition.');
        $control = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $control->state, 'An active row is no application, whatever its instance.');
        $this->assertNull($control->appliedtime);
    }

    /**
     * enrol_paypal is listed, through its own hook, only where that hook would take a payment.
     *
     * The hook's three checks are enrol_fee's: no row of the user on the instance, the window, and a cost on the
     * instance or by default. A paypal instance with no cost would draw only core's error, and is hidden as a fee
     * instance is. The listed method is a fallback, so the page still renders the plugin's own button.
     */
    public function test_paypal_is_listed_only_where_its_hook_would_take_a_payment(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('paypal');
        $course = self::getDataGenerator()->create_course();
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $plugin = enrol_get_plugin('paypal');
        $id = $plugin->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $studentrole->id,
            'cost' => '25.00',
            'currency' => 'BRL',
        ]);
        $user = self::getDataGenerator()->create_user();
        $this->setUser($user);

        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
        $this->assertCount(1, $resolution->methods);
        $this->assertSame(method::TYPE_FALLBACK, $resolution->methods[0]->type);
        $this->assertSame('paypal', $resolution->methods[0]->instance->enrol);

        // No cost on the instance and none by default: the hook would draw an error, not a button.
        $DB->set_field('enrol', 'cost', 0, ['id' => $id]);
        $plugin->set_config('cost', 0);
        $this->assertSame(resolution::STATE_CLOSED, resolver::resolve($course)->state);

        // The plugin's own default cost fills in.
        $plugin->set_config('cost', '30.00');
        $this->assertSame(resolution::STATE_OPEN, resolver::resolve($course)->state);

        // The enrolment window is not open yet.
        $DB->set_field('enrol', 'enrolstartdate', time() + DAYSECS, ['id' => $id]);
        $this->assertSame(resolution::STATE_CLOSED, resolver::resolve($course)->state);
        $DB->set_field('enrol', 'enrolstartdate', 0, ['id' => $id]);

        // A row of the user on the instance, whatever its status.
        $plugin->enrol_user($DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST), $user->id, null, 0, 0, ENROL_USER_SUSPENDED);
        \local_unlistedcourses\access::reset_caches();
        $this->assertSame(resolution::STATE_CLOSED, resolver::resolve($course)->state);
    }

    /**
     * A visitor and the guest account are told the price an account without a row would be offered, and offered no payment.
     *
     * The instance rule is the account's (an enabled instance of an enabled plugin, its window open, a cost on the
     * instance or by default), with no row condition: another user's row on the instance changes nothing for a visitor,
     * while the same row held by an account hides the method from that account (the control of the row rule). Each
     * closed case is put back in the same method and states the price again. An enrol_paypal instance is priced too, and
     * an account's paypal fallback carries its cost.
     */
    public function test_a_visitor_is_told_the_price_an_account_would_be_offered(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $this->enable_enrol('paypal');
        $course = self::getDataGenerator()->create_course();
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $fee = enrol_get_plugin('fee')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED, 'roleid' => $studentrole, 'cost' => '290.00', 'currency' => 'BRL',
        ]);
        $paypal = enrol_get_plugin('paypal')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED, 'roleid' => $studentrole, 'cost' => 0, 'currency' => 'BRL',
        ]);
        enrol_get_plugin('paypal')->set_config('cost', 0);
        $holder = self::getDataGenerator()->create_user();
        $feerecord = $DB->get_record('enrol', ['id' => $fee], '*', MUST_EXIST);
        enrol_get_plugin('fee')->enrol_user($feerecord, $holder->id, null, 0, 0, ENROL_USER_SUSPENDED);

        $priced = function () use ($course): array {
            \local_unlistedcourses\access::reset_caches();
            $resolution = resolver::resolve($course);
            $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
            $this->assertNotContains(method::TYPE_FEE, array_map(fn($m) => $m->type, $resolution->methods), 'Never a method.');
            return array_map(fn(method $m): array => [(int) $m->instance->id, $m->type, $m->cost], $resolution->prices);
        };
        foreach (['a visitor' => null, 'the guest account' => guest_user()] as $who => $user) {
            $this->setUser($user);
            $this->assertSame([[$fee, method::TYPE_FEE, 290.0]], $priced(), "{$who}: another user's row changes nothing.");
        }

        $this->setUser(null);
        $cases = [
            'an ended window' => ['enrolenddate', time() - DAYSECS, 0],
            'a window still to open' => ['enrolstartdate', time() + DAYSECS, 0],
            'a disabled instance' => ['status', ENROL_INSTANCE_DISABLED, ENROL_INSTANCE_ENABLED],
        ];
        foreach ($cases as $case => [$field, $closed, $open]) {
            $DB->set_field('enrol', $field, $closed, ['id' => $fee]);
            $this->assertSame([], $priced(), "{$case}: no price.");
            $DB->set_field('enrol', $field, $open, ['id' => $fee]);
            $this->assertCount(1, $priced(), "The control of {$case}.");
        }
        \core\plugininfo\enrol::enable_plugin('fee', false);
        $this->assertSame([], $priced(), 'A disabled plugin: no price.');
        $this->enable_enrol('fee');

        // The paypal instance has no cost and no default: no price; its plugin's default makes one.
        enrol_get_plugin('paypal')->set_config('cost', '30.00');
        $this->assertSame([[$fee, method::TYPE_FEE, 290.0], [$paypal, method::TYPE_FALLBACK, 30.0]], $priced());

        // The control of the row rule: the holder, logged in, is offered neither the fee method nor its price.
        $this->setUser($holder);
        \local_unlistedcourses\access::reset_caches();
        $resolution = resolver::resolve($course);
        $this->assertSame([], $resolution->prices, 'Prices are a visitor\'s.');
        $this->assertSame([[$paypal, 30.0, 'BRL']], array_map(
            fn(method $m): array => [(int) $m->instance->id, $m->cost, $m->currency],
            $resolution->methods
        ), 'The holder\'s fee instance is gone; the paypal fallback carries its cost.');
    }

    /**
     * A visitor is told which methods anybody who logs in may try now: by their windows, unlike whether to log in at all.
     */
    public function test_a_visitor_is_told_which_ways_are_open(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        $self = enrol_get_plugin('self');
        $ids = [];
        foreach (['open' => 0, 'later' => time() + DAYSECS] as $name => $start) {
            $ids[$name] = (int) $self->add_instance($course, [
                'status' => ENROL_INSTANCE_ENABLED, 'customint6' => 1, 'enrolstartdate' => $start,
            ]);
        }
        $self->add_instance($course, ['status' => ENROL_INSTANCE_DISABLED, 'customint6' => 1]);
        $this->setUser(null);
        $ways = array_map(fn(\stdClass $way): int => (int) $way->id, resolver::resolve($course)->openways);
        $this->assertSame([$ids['open']], $ways);
    }

    /**
     * enrol_autoenrol is listed, through its own hook, only while the plugin's own check lets the user in.
     *
     * The check is enrol_allowed(), which the hook asks first; when it says no the hook draws nothing. Resolving
     * enrols nobody: the hook is the one that enrols, and the resolver never calls it.
     */
    public function test_autoenrol_is_listed_only_while_its_own_check_passes(): void {
        global $DB;
        $this->resetAfterTest();
        if (!\core_component::get_component_directory('enrol_autoenrol')) {
            $this->markTestSkipped('enrol_autoenrol is not installed on this site.');
        }
        $this->enable_enrol('autoenrol');
        $course = self::getDataGenerator()->create_course();
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $id = enrol_get_plugin('autoenrol')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $studentrole->id,
            'customint4' => 1,
        ]);
        $user = self::getDataGenerator()->create_user();
        $this->setUser($user);

        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_OPEN, $resolution->state);
        $this->assertCount(1, $resolution->methods);
        $this->assertSame(method::TYPE_FALLBACK, $resolution->methods[0]->type);
        $this->assertSame('autoenrol', $resolution->methods[0]->instance->enrol);
        $this->assertFalse(is_enrolled(\core\context\course::instance($course->id), $user), 'Resolving enrols nobody.');

        // New enrolments off: the plugin refuses, and its hook would draw nothing.
        $DB->set_field('enrol', 'customint4', 0, ['id' => $id]);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state);
        $this->assertSame([], $resolution->methods);
    }

    /**
     * Enable enrol_conditional and give a course an instance whose tree lists one username, or skip without the plugin.
     *
     * The method checks a tree against what the acting user may name, so the instance is added as an administrator;
     * the caller logs in as whoever it resolves for afterwards.
     *
     * @param \stdClass $course The course.
     * @param string|null $username The one username the tree admits, or null for an instance with no conditions.
     * @return \stdClass The {enrol} record.
     */
    private function add_conditional_instance(\stdClass $course, ?string $username): \stdClass {
        global $DB;
        $plugin = enrol_get_plugin('conditional');
        if (!$plugin) {
            $this->markTestSkipped('enrol_conditional is not installed on this site.');
        }
        $this->enable_enrol('conditional');
        $this->setAdminUser();
        $fields = [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
            'customint6' => 1,
        ];
        if ($username !== null) {
            $fields['customtext2'] = json_encode(['op' => 'and', 'children' => [
                ['type' => 'userlist', 'config' => ['usernames' => [$username]]],
            ]]);
        }
        return $DB->get_record('enrol', ['id' => $plugin->add_instance($course, $fields)], '*', MUST_EXIST);
    }

    /**
     * enrol_conditional is listed where its cheap facts and its capability admit the viewer, whatever the conditions.
     *
     * The conditions are left to the method's own widget, which names those a viewer does not meet, so the viewer who
     * meets them and the one who does not are both offered the widget. New enrolments switched off hide it; so does
     * the capability prohibited in the course, for the viewer it was listed to a moment before.
     */
    public function test_conditional_is_listed_where_its_cheap_facts_and_capability_admit_the_viewer(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $instance = $this->add_conditional_instance($course, 'meets');
        $meets = $generator->create_user(['username' => 'meets']);
        $misses = $generator->create_user(['username' => 'misses']);
        $plugin = enrol_get_plugin('conditional');
        $this->assertTrue($plugin->evaluate_conditions($instance, (int) $meets->id)->is_met(), 'Precondition.');
        $this->assertFalse($plugin->evaluate_conditions($instance, (int) $misses->id)->is_met(), 'Precondition.');

        foreach ([$meets, $misses] as $user) {
            $this->setUser($user);
            \local_unlistedcourses\access::reset_caches();
            $resolution = resolver::resolve($course);
            $this->assertSame(resolution::STATE_OPEN, $resolution->state, $user->username);
            $this->assertCount(1, $resolution->methods, $user->username);
            $this->assertSame(method::TYPE_FALLBACK, $resolution->methods[0]->type, $user->username);
            $this->assertSame('conditional', $resolution->methods[0]->instance->enrol, $user->username);
            $this->assertFalse(is_enrolled(\core\context\course::instance($course->id), $user), 'Resolving enrols nobody.');
        }

        $this->setUser($meets);
        $DB->set_field('enrol', 'customint6', 0, ['id' => $instance->id]);
        $this->assertSame([], resolver::resolve($course)->methods, 'New enrolments off.');
        $DB->set_field('enrol', 'customint6', 1, ['id' => $instance->id]);

        assign_capability(
            'enrol/conditional:enrolself',
            CAP_PROHIBIT,
            (int) $CFG->defaultuserroleid,
            \core\context\course::instance($course->id)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($meets);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_CLOSED, $resolution->state, 'Without the capability.');
        $this->assertSame([], $resolution->methods);
    }

    /**
     * A conditional instance is a visitor's way in through a login only while an enrol_self instance would be.
     *
     * Its conditions, like a self method's cohort, depend on who logs in, so a tree is no reason to drop the button;
     * a shut window, new enrolments off and a full instance are, each beside the open control. It declares nothing to
     * the visitor's offers, which list the plugins whose seats and deadline offer::export() reads.
     */
    public function test_a_conditional_instance_is_a_login_way_in_only_while_open_to_anybody(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $instance = $this->add_conditional_instance($course, 'meets');
        $holder = $generator->create_user();

        $this->setUser(null);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
        $this->assertTrue($resolution->loginwayin, 'Open, conditions or not.');
        $this->assertSame([], $resolution->offers);

        $DB->set_field('enrol', 'enrolenddate', time() - DAYSECS, ['id' => $instance->id]);
        $this->assertFalse(resolver::resolve($course)->loginwayin, 'The window has closed.');
        $DB->set_field('enrol', 'enrolenddate', 0, ['id' => $instance->id]);

        $DB->set_field('enrol', 'customint6', 0, ['id' => $instance->id]);
        $this->assertFalse(resolver::resolve($course)->loginwayin, 'It takes no new enrolments.');
        $DB->set_field('enrol', 'customint6', 1, ['id' => $instance->id]);

        enrol_get_plugin('conditional')->enrol_user($instance, (int) $holder->id);
        $DB->set_field('enrol', 'customint3', 1, ['id' => $instance->id]);
        $this->assertFalse(resolver::resolve($course)->loginwayin, 'Its one place is taken.');
        $DB->set_field('enrol', 'customint3', 2, ['id' => $instance->id]);
        $this->assertTrue(resolver::resolve($course)->loginwayin, 'Control: one place of two left.');

        $DB->set_field('enrol', 'customtext2', null, ['id' => $instance->id]);
        $this->assertTrue(resolver::resolve($course)->loginwayin, 'With no conditions it is a self method.');
    }
    /**
     * A visitor is told the seats and deadline of every method open to anybody, cohort-restricted ones included.
     *
     * The controls are one method of each kind the visitor must not be told about: one whose cap is
     * reached, one whose window has closed, one that takes no new enrolments, and one with nothing
     * to say.
     */
    public function test_visitor_offers_are_the_methods_open_to_anybody(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $course = self::getDataGenerator()->create_course();
        $plugin = enrol_get_plugin('self');
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $cohort = self::getDataGenerator()->create_cohort();
        $add = function (string $name, array $fields) use ($plugin, $course, $studentrole): int {
            return (int) $plugin->add_instance($course, $fields + [
                'name' => $name,
                'status' => ENROL_INSTANCE_ENABLED,
                'customint6' => 1,
                'roleid' => $studentrole->id,
            ]);
        };
        $open = $add('Open', ['customint3' => 40, 'enrolenddate' => time() + WEEKSECS]);
        $cohortonly = $add('Cohort only', ['customint3' => 40, 'customint5' => $cohort->id]);
        $full = $add('Full', ['customint3' => 1]);
        $add('Closed', ['customint3' => 40, 'enrolenddate' => time() - DAYSECS]);
        $add('No new enrolments', ['customint3' => 40, 'customint6' => 0]);
        $add('Silent', []);
        $student = self::getDataGenerator()->create_user();
        $plugin->enrol_user($DB->get_record('enrol', ['id' => $full]), $student->id, $studentrole->id);

        $this->setUser(null);
        $resolution = resolver::resolve($course);
        $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
        $this->assertSame([$open, $cohortonly], array_map(fn($instance) => (int) $instance->id, $resolution->offers));

        // A logged-in user is told through the methods, never through the visitor's list.
        $this->setUser($student);
        $this->assertSame([], resolver::resolve($course)->offers);
    }

    /**
     * A visitor is not offered an apply method whose card is hidden from people outside its cohort.
     *
     * The login way-in agrees, as both read one predicate. The controls: the same method with the option off is offered,
     * and a self method restricted to a cohort is unaffected.
     */
    public function test_a_visitor_is_not_offered_an_apply_method_with_a_hidden_card(): void {
        global $DB;
        $this->resetAfterTest();
        $this->require_enrol_apply();
        if (!method_exists(enrol_get_plugin('apply'), 'hides_card_from')) {
            $this->markTestSkipped('The installed enrol_apply has no hides_card_from() yet.');
        }
        $this->enable_enrol('apply');
        $this->enable_enrol('self');
        $cohort = self::getDataGenerator()->create_cohort();
        $this->setUser(null);

        // The method with the option on: nothing to offer and no login way in.
        $hidden = self::getDataGenerator()->create_course();
        $hiddeninstance = $this->add_apply_instance($hidden, ['customint5' => $cohort->id, 'enrolenddate' => time() + WEEKSECS]);
        \enrol_apply\local\instanceoptions::set((int) $hiddeninstance->id, ['hidecard' => 1]);
        $resolution = resolver::resolve($hidden);
        $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
        $this->assertSame([], $resolution->offers);
        $this->assertFalse($resolution->loginwayin);

        // Control: the same method with the option off is offered, and the login button leads somewhere.
        $shown = self::getDataGenerator()->create_course();
        $shownparams = ['customint5' => $cohort->id, 'enrolenddate' => time() + WEEKSECS];
        $showninstance = $this->add_apply_instance($shown, $shownparams);
        \enrol_apply\local\instanceoptions::set((int) $showninstance->id, ['hidecard' => 0]);
        $resolution = resolver::resolve($shown);
        $this->assertSame([(int) $showninstance->id], array_map(fn($i) => (int) $i->id, $resolution->offers));
        $this->assertTrue($resolution->loginwayin);

        // Control: another enrol type restricted to a cohort is unaffected.
        $other = self::getDataGenerator()->create_course();
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $selfid = (int) enrol_get_plugin('self')->add_instance($other, [
            'status' => ENROL_INSTANCE_ENABLED,
            'customint3' => 40,
            'customint5' => $cohort->id,
            'customint6' => 1,
            'enrolenddate' => time() + WEEKSECS,
            'roleid' => $studentrole->id,
        ]);
        $resolution = resolver::resolve($other);
        $this->assertSame([$selfid], array_map(fn($i) => (int) $i->id, $resolution->offers));
        $this->assertTrue($resolution->loginwayin);
    }

    /**
     * A visitor's resolution reads the course's enrolment instances once, for its three questions.
     *
     * The guest method, the seats and deadline and the login way in each walked the instances; on the anonymous
     * landing page they now share one read. The cost is measured against one enrol_get_instances() call, which
     * the control shows is a real statement (nothing caches it), and the resolution is the one the three
     * separate reads gave: guest access offered, an open self method as the way in, and its seats told.
     */
    public function test_a_visitor_reads_the_instances_once(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_enrol('self');
        $this->enable_enrol('guest');
        $course = self::getDataGenerator()->create_course();
        $this->enabled_instance($course->id, 'guest');
        $self = $this->enabled_instance($course->id, 'self');
        $DB->set_field('enrol', 'customint3', 0, ['id' => $self->id]);
        $DB->set_field('enrol', 'enrolenddate', time() + WEEKSECS, ['id' => $self->id]);

        $this->setUser(null);
        resolver::resolve($course);

        $before = (int) $DB->perf_get_reads();
        enrol_get_instances($course->id, true);
        $one = (int) $DB->perf_get_reads() - $before;
        $this->assertGreaterThan(0, $one, 'Control: reading the instances is a statement.');

        $before = (int) $DB->perf_get_reads();
        $resolution = resolver::resolve($course);
        $reads = (int) $DB->perf_get_reads() - $before;

        $this->assertSame(resolution::STATE_VISITOR, $resolution->state);
        $this->assertSame([method::TYPE_GUEST], array_map(fn($m) => $m->type, $resolution->methods));
        $this->assertSame([(int) $self->id], array_map(fn($i) => (int) $i->id, $resolution->offers));
        $this->assertTrue($resolution->loginwayin);
        $this->assertSame($one, $reads, 'The visitor\'s three questions share one read of the instances.');
    }
}
