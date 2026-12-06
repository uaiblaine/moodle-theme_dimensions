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
 * Theme Dimensions - Tests for courses locked in a program, from the plugin's answer to every surface
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use core_course\customfield\course_handler;
use core_course_category;
use local_unlistedcourses\access;
use local_unlistedcourses\category_discoverability;
use local_unlistedcourses\discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\category\classifier;
use theme_dimensions\local\category\criteria;
use theme_dimensions\local\category\population;
use theme_dimensions\local\landing\links;
use theme_dimensions\local\landing\redirector;
use theme_dimensions\local\landing\resolver;
use theme_dimensions\output\category_listing;
use theme_dimensions\output\category_toolbar;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/category/fixture.php');
require_once(__DIR__ . '/programfixture.php');

/**
 * A learner allocated to programs, through tool_muprog's own generator, read by every surface of the theme.
 *
 * The fixture: a program of two courses in order ("Base" then "Step"), so the learner is enrolled in Base and has
 * Step locked until Base is complete; a second program that starts in five days holding "Later" (landing page model);
 * a course the learner is suspended in by hand ("Paused", no program), the control of every locked assertion; and a
 * course of no program at all. Runs only where tool_muprog and enrol_muprog are installed (`.mdl-ci.yml`).
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(programlock::class)]
#[CoversClass(classifier::class)]
#[CoversClass(\theme_dimensions\output\category_card::class)]
#[CoversClass(redirector::class)]
#[CoversClass(resolver::class)]
final class program_locked_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;
    use programfixture;

    /** @var array The fixture's courses by role, and the root category under 'root'. */
    private array $ids = [];

    /** @var int When the later program starts. */
    private int $startsat = 0;

    /**
     * Seed the two programs, the hand-suspended control and a course of no program, and allocate the learner.
     *
     * @return \stdClass The learner.
     */
    private function seed(): \stdClass {
        $this->resetAfterTest();
        $this->programs_or_skip();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();

        $generator = self::getDataGenerator();
        $root = $generator->create_category(['name' => 'Programas']);
        $make = function (string $name, int $model = 0) use ($generator, $root): \stdClass {
            $course = $generator->create_course(['category' => $root->id, 'fullname' => $name, 'enablecompletion' => 1]);
            if ($model) {
                course_handler::create()->instance_form_save((object) [
                    'id' => $course->id,
                    'customfield_' . landingfields::SHORTNAME_MODEL => $model,
                ]);
            }
            return $course;
        };
        $base = $make('Base');
        $step = $make('Step');
        $later = $make('Later', landingfields::MODEL_COURSE);
        $paused = $make('Paused');
        $free = $make('Free');

        $learner = $generator->create_user();
        $this->allocate($this->program('First <program> & Co', [$base, $step]), $learner);
        $this->startsat = time() + 5 * DAYSECS;
        $this->allocate($this->program('Later program', [$later]), $learner, ['timestart' => $this->startsat]);
        $generator->enrol_user($learner->id, $paused->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);

        $this->ids = [
            'root' => (int) $root->id,
            'base' => (int) $base->id,
            'step' => (int) $step->id,
            'later' => (int) $later->id,
            'paused' => (int) $paused->id,
            'free' => (int) $free->id,
        ];
        return $learner;
    }

    /**
     * The listing's cards for the current user, keyed by course id.
     *
     * @return \stdClass[]
     */
    private function cards(): array {
        global $PAGE;
        $PAGE->set_url('/course/index.php', ['categoryid' => $this->ids['root']]);
        $criteria = new criteria($this->ids['root'], ['sort' => criteria::SORT_NAME]);
        $result = population::resolve($criteria);
        $category = core_course_category::get($this->ids['root'], MUST_EXIST, true);
        $listing = new category_listing($category, $criteria, $result, category_toolbar::VIEW_CARDS);
        $cards = [];
        foreach ($listing->export_for_template($PAGE->get_renderer('core'))->cards as $card) {
            $cards[(int) $card->id] = $card;
        }
        return $cards;
    }

    /**
     * The fixture's five course ids.
     *
     * @return int[]
     */
    private function courses(): array {
        return [$this->ids['base'], $this->ids['step'], $this->ids['later'], $this->ids['paused'], $this->ids['free']];
    }

    /**
     * The program page's address for a course, as the plugin builds it.
     *
     * @param string $role The course's role in the fixture.
     * @return string
     */
    private function programurl(string $role): string {
        return access::program_page_url($this->ids[$role])->out(false);
    }

    /**
     * The theme's reader keeps only the courses the plugin calls locked, with the first locked program's date.
     *
     * Base is a program course the learner is enrolled in (the plugin lists it, not locked): the control that the
     * reader filters on `locked` rather than on being listed. Completing Base releases Step, the plugin's rule.
     */
    public function test_the_reader_keeps_what_the_plugin_calls_locked(): void {
        $learner = $this->seed();
        $this->become($learner);
        $all = [$this->ids['base'], $this->ids['step'], $this->ids['later'], $this->ids['paused'], $this->ids['free']];

        $programs = access::get_program_courses($all);
        $this->assertArrayHasKey($this->ids['base'], $programs, 'Precondition: Base is a program course of the learner.');
        $this->assertFalse($programs[$this->ids['base']]['locked'], 'Precondition: and it is open to them.');

        $this->assertSame([$this->ids['step'] => 0, $this->ids['later'] => $this->startsat], programlock::locked($all));
        $this->assertTrue(programlock::is_locked($this->ids['step']));
        $this->assertFalse(programlock::is_locked($this->ids['base']));
        $this->assertFalse(programlock::is_locked($this->ids['paused']), 'A suspension no program holds is no lock.');
        $this->assertSame([], programlock::locked([]));
        $this->assertSame($this->programurl('step'), programlock::url($this->ids['step'])->out(false));

        $this->become(null);
        $this->assertSame([], programlock::locked($all), 'A visitor holds no program.');
        $this->become(self::getDataGenerator()->create_user());
        $this->assertSame([], programlock::locked($all), 'Nor does another account: the answer is the current user\'s.');

        $this->complete(get_course($this->ids['base']), $learner);
        $this->become($learner);
        $this->assertFalse(programlock::is_locked($this->ids['step']), 'Base complete: the program releases Step.');
    }

    /**
     * A course in two programs carries the date of the first locked one, in the plugin's order.
     *
     * The shared course waits for a previous step in one program (no date) and for the start of another (dated):
     * the plugin lists the step first, so the card says "after the previous step" and leaves the rest to the
     * program page, which lists both.
     */
    public function test_a_course_in_two_programs_carries_the_first_locked_programs_date(): void {
        $learner = $this->seed();
        $this->setAdminUser();
        $shared = self::getDataGenerator()->create_course(['category' => $this->ids['root'], 'enablecompletion' => 1]);
        $this->allocate($this->program('Dated home', [$shared]), $learner, ['timestart' => $this->startsat]);
        $this->allocate($this->program('Step home', [get_course($this->ids['free']), $shared]), $learner);
        $this->become($learner);

        $entry = access::get_program_courses([(int) $shared->id])[(int) $shared->id];
        $this->assertTrue($entry['locked'], 'Precondition: locked in both.');
        $this->assertSame([0, $this->startsat], array_column($entry['programs'], 'opensat'), 'Precondition: the step first.');
        $this->assertSame([(int) $shared->id => 0], programlock::locked([(int) $shared->id]));
    }

    /**
     * The classifier reads a suspension the plugin calls locked as locked, with its release date; nothing else.
     *
     * Paused (suspended by hand) is the control of the same relationship with no program; Base the control of a
     * program course that is open; Free the control of no relationship.
     */
    public function test_the_classifier_reads_a_locked_suspension_as_locked(): void {
        $learner = $this->seed();
        $this->become($learner);
        $scope = population::scope(new criteria($this->ids['root']));
        $verdicts = classifier::classify($this->courses(), $scope);

        $this->assertSame(classifier::STATE_LOCKED, $verdicts[$this->ids['step']]['state']);
        $this->assertSame(0, $verdicts[$this->ids['step']]['unlocksat'], 'After the previous step.');
        $this->assertSame(classifier::STATE_LOCKED, $verdicts[$this->ids['later']]['state']);
        $this->assertSame($this->startsat, $verdicts[$this->ids['later']]['unlocksat'], 'On the program\'s start.');
        $this->assertSame(classifier::STATE_SUSPENDED, $verdicts[$this->ids['paused']]['state'], 'Control: no program.');
        $this->assertSame(0, $verdicts[$this->ids['paused']]['unlocksat']);
        $this->assertSame(classifier::STATE_ENROLLED, $verdicts[$this->ids['base']]['state'], 'Control: open in the program.');
        $this->assertSame(classifier::STATE_SCHEDULED, classifier::chip(classifier::STATE_LOCKED), 'Counted as scheduled.');
    }

    /**
     * Another way in wins over the program: a learner enrolled by hand in Step is enrolled, not locked.
     */
    public function test_another_enrolment_wins_over_the_program(): void {
        $learner = $this->seed();
        self::getDataGenerator()->enrol_user($learner->id, $this->ids['step'], 'student', 'manual');
        $this->become($learner);
        $scope = population::scope(new criteria($this->ids['root']));
        $verdicts = classifier::classify([$this->ids['step'], $this->ids['later']], $scope);
        $this->assertSame(classifier::STATE_ENROLLED, $verdicts[$this->ids['step']]['state']);
        $this->assertSame(classifier::STATE_LOCKED, $verdicts[$this->ids['later']]['state'], 'Control: still locked.');
    }

    /**
     * A scope built for one viewer is never told the current user's programs.
     *
     * The learner's scope holds Paused suspended; the current user is then somebody who has Paused locked in a
     * program. Classified with the learner's scope, Paused stays suspended; the control is the second account's own
     * scope, which reads it locked.
     */
    public function test_a_scope_of_another_viewer_is_not_told_the_current_users_programs(): void {
        $learner = $this->seed();
        $other = self::getDataGenerator()->create_user();
        $courses = [get_course($this->ids['base']), get_course($this->ids['paused'])];
        $this->allocate($this->program('Pause program', $courses), $other);

        $this->become($learner);
        $scope = population::scope(new criteria($this->ids['root']));
        $this->become($other);
        $this->assertTrue(programlock::is_locked($this->ids['paused']), 'Precondition: the current user has it locked.');
        $this->assertSame(
            classifier::STATE_SUSPENDED,
            classifier::classify([$this->ids['paused']], $scope)[$this->ids['paused']]['state']
        );
        $own = population::scope(new criteria($this->ids['root']));
        $this->assertSame(
            classifier::STATE_LOCKED,
            classifier::classify([$this->ids['paused']], $own)[$this->ids['paused']]['state'],
            'Control: the current user\'s own scope.'
        );
    }

    /**
     * A viewer with no suspended row asks the plugin nothing when classifying or resolving, so pays no statement for
     * programs; the learner, whose suspended rows make the classifier ask, is the control that the probe sees it.
     */
    public function test_a_viewer_with_no_suspended_row_pays_nothing_for_programs(): void {
        $learner = $this->seed();
        $viewer = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($viewer->id, $this->ids['free']);
        $ids = $this->courses();

        $this->become($viewer);
        $scope = population::scope(new criteria($this->ids['root']));
        $this->assertFalse($this->asks_programs(fn() => classifier::classify($ids, $scope)), 'Classifying.');
        // Resolving reaches the question only past an enrolment, so an account with no row in the course is the probe.
        $this->become(self::getDataGenerator()->create_user());
        $this->assertFalse($this->asks_programs(fn() => resolver::resolve(get_course($this->ids['free']))), 'Resolving.');

        $this->become($learner);
        $scope = population::scope(new criteria($this->ids['root']));
        $this->assertTrue(
            $this->asks_programs(fn() => classifier::classify($ids, $scope)),
            'Control: a learner with suspended rows asks the plugin.'
        );
    }

    /**
     * The card of a locked course wears the scheduled tone, says when it is released and links to the program page.
     *
     * Later has a landing page model: the program page still wins. Paused, the same relationship without a program,
     * is the control of every key.
     */
    public function test_the_card_of_a_locked_course_links_to_the_program(): void {
        $learner = $this->seed();
        $this->become($learner);
        $cards = $this->cards();
        $format = get_string('strftimedatefullshort', 'langconfig');

        $step = $cards[$this->ids['step']];
        $this->assertSame(classifier::STATE_LOCKED, $step->state);
        $this->assertSame('dim-badge dim-badge--scheduled', $step->badge['classes']);
        $this->assertSame(get_string('category_state_locked', 'theme_dimensions'), $step->badge['label']);
        $this->assertSame('fa-unlock-keyhole', $step->badge['icon']);
        $this->assertSame($this->programurl('step'), $step->url);
        $this->assertSame(get_string('category_cta_program', 'theme_dimensions'), $step->cta['label']);
        $this->assertSame($this->programurl('step'), $step->cta['url']);
        $this->assertFalse($step->cta['primary'], 'An outline button, as the other states the viewer waits on.');
        $this->assertTrue($step->hasopens);
        $this->assertSame(get_string('category_state_lockedstep', 'theme_dimensions'), $step->openslabel);

        $later = $cards[$this->ids['later']];
        $this->assertSame($this->programurl('later'), $later->url, 'The program page wins over the landing page.');
        $this->assertSame(
            get_string('category_state_lockeduntil', 'theme_dimensions', userdate($this->startsat, $format)),
            $later->openslabel
        );

        $paused = $cards[$this->ids['paused']];
        $this->assertSame(classifier::STATE_SUSPENDED, $paused->state, 'Control: a suspension no program holds.');
        $this->assertNotSame($this->programurl('paused'), $paused->url);
        $this->assertStringNotContainsString('/local/unlistedcourses/program.php', (string) $paused->url);
    }

    /**
     * Somebody who may enter without enrolling keeps the course link, though the program locks it for them.
     */
    public function test_staff_keep_the_course_link(): void {
        $this->seed();
        $staff = $this->user_with('moodle/course:view', \core\context\system::instance());
        $this->setAdminUser();
        $this->allocate($this->program('Staff program', [get_course($this->ids['base']), get_course($this->ids['free'])]), $staff);
        $this->become($staff);
        $this->assertTrue(programlock::is_locked($this->ids['free']), 'Precondition: locked for them too.');

        $card = $this->cards()[$this->ids['free']];
        $this->assertSame((new \moodle_url('/course/view.php', ['id' => $this->ids['free']]))->out(false), $card->url);
        $this->assertSame(get_string('category_cta_access', 'theme_dimensions'), $card->cta['label']);
        $this->assertFalse($card->hasopens, 'Nothing to wait for.');
        $this->assertNull(redirector::enrol_page_target($this->ids['free'], '', false), 'Core\'s enrolment page stays theirs.');
    }

    /**
     * The enrolment page of a course locked with no route in forwards to the program page.
     *
     * Controls: Paused (suspended by hand) and Base (enrolled) are left to core; Step once an open self enrolment is
     * offered stays on core's page; Step for the guest and a visitor; Step once Base is complete.
     */
    public function test_the_enrolment_page_of_a_locked_course_forwards_to_the_program(): void {
        $learner = $this->seed();
        $this->become($learner);
        $target = redirector::enrol_page_target($this->ids['step'], '', false);
        $this->assertNotNull($target);
        $this->assertSame($this->programurl('step'), $target->out(false));
        $this->assertSame(
            $this->programurl('later'),
            redirector::enrol_page_target($this->ids['later'], '', false)->out(false),
            'Whatever the landing page model.'
        );
        $this->assertNull(redirector::enrol_page_target($this->ids['paused'], '', false), 'Control: no program, no model.');
        $this->assertNull(redirector::enrol_page_target($this->ids['base'], '', false), 'Control: enrolled.');
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], 'enrol', false), 'The standard flow is core\'s.');

        $this->become(null);
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], '', false), 'A visitor.');
        $this->setGuestUser();
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], '', false), 'The guest.');

        $this->setAdminUser();
        $this->enable_enrol('self');
        $instance = enrol_get_plugin('self')->add_instance(get_course($this->ids['step']), [
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
        ]);
        $this->assertNotEmpty($instance);
        $this->become($learner);
        $this->assertSame(access::NEXT_OPEN, access::get_next_action($this->ids['step'])['type'], 'Precondition: a route in.');
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], '', false), 'A route in keeps core\'s page.');

        // Later has a landing page model: with a route in, the landing page takes core's place.
        $this->setAdminUser();
        $this->assertNotEmpty(enrol_get_plugin('self')->add_instance(get_course($this->ids['later']), [
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
        ]));
        $this->become($learner);
        $this->assertTrue(programlock::is_locked($this->ids['later']), 'Precondition: still locked.');
        $this->assertSame(access::NEXT_OPEN, access::get_next_action($this->ids['later'])['type'], 'Precondition: a route in.');
        $this->assertSame(
            links::page($this->ids['later'])->out(false),
            redirector::enrol_page_target($this->ids['later'], '', false)->out(false),
            'A route in on a course with a model goes to its landing page.'
        );
    }

    /**
     * A staff role whose own enrolment the program keeps suspended makes nobody staff here.
     *
     * The learner is given the editing teacher's role in Step, which a suspended enrolment leaves in place: they still
     * wait in the program, so the card and the enrolment page lead to it. Given a role that holds moodle/course:view
     * there, they may enter without enrolling, as core's require_login() lets them, and keep the course link: the
     * control that the role, not the enrolment, decides.
     */
    public function test_a_staff_role_with_a_suspended_enrolment_still_waits_in_the_program(): void {
        $learner = $this->seed();
        $context = \core\context\course::instance($this->ids['step']);
        $teacher = (int) self::getDataGenerator()->create_role(['archetype' => 'editingteacher']);
        role_assign($teacher, $learner->id, $context->id);
        $this->become($learner);
        $this->assertTrue(has_capability('moodle/course:update', $context), 'Precondition: the role is in force.');
        $this->assertFalse(is_enrolled($context, null, '', true), 'Precondition: no active enrolment.');
        $this->assertTrue(programlock::is_locked($this->ids['step']), 'Precondition: locked.');

        $card = $this->cards()[$this->ids['step']];
        $this->assertSame(classifier::STATE_LOCKED, $card->state);
        $this->assertSame($this->programurl('step'), $card->url);
        $this->assertSame($this->programurl('step'), redirector::enrol_page_target($this->ids['step'], '', false)->out(false));

        $this->setAdminUser();
        $viewer = self::getDataGenerator()->create_role();
        assign_capability('moodle/course:view', CAP_ALLOW, $viewer, $context->id, true);
        role_assign($viewer, $learner->id, $context->id);
        $this->become($learner);
        $this->assertTrue(is_viewing($context), 'Precondition: core lets them in without enrolling.');
        $card = $this->cards()[$this->ids['step']];
        $this->assertSame((new \moodle_url('/course/view.php', ['id' => $this->ids['step']]))->out(false), $card->url);
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], '', false), 'Core\'s enrolment page stays theirs.');
    }

    /**
     * A locked card with a route in leads where the enrolment page forwards: the enrolment surface, not the program.
     *
     * The same decision as {@see redirector::enrol_page_target()}: Step (no model) goes to core's enrolment page, Later
     * (a model) to its landing page, each with the "enrol now" call and the route line, and the badge still says
     * locked. The control is the same cards before the self enrolments exist, which lead to the program, so only the
     * route can move them.
     */
    public function test_a_locked_card_with_a_route_in_leads_to_the_enrolment_surface(): void {
        $learner = $this->seed();
        $this->become($learner);
        $before = $this->cards();
        $this->assertSame($this->programurl('step'), $before[$this->ids['step']]->url, 'Control: no route, the program.');
        $this->assertFalse($before[$this->ids['step']]->hasroute);
        $this->assertSame($this->programurl('later'), $before[$this->ids['later']]->url, 'Control: no route, the program.');

        $this->setAdminUser();
        $this->enable_enrol('self');
        foreach (['step', 'later'] as $role) {
            $this->assertNotEmpty(enrol_get_plugin('self')->add_instance(get_course($this->ids[$role]), [
                'status' => ENROL_INSTANCE_ENABLED,
                'customint6' => 1,
            ]));
        }
        $this->become($learner);
        $this->assertTrue(programlock::is_locked($this->ids['step']), 'Precondition: still locked.');
        foreach (['step', 'later'] as $role) {
            $this->assertSame(access::NEXT_OPEN, access::get_next_action($this->ids[$role])['type'], 'Precondition: a route in.');
        }
        $cards = $this->cards();
        $enrolnow = get_string('category_cta_enrolnow', 'theme_dimensions');

        $step = $cards[$this->ids['step']];
        $standard = (new \moodle_url('/enrol/index.php', ['id' => $this->ids['step']]))->out(false);
        $this->assertSame(classifier::STATE_LOCKED, $step->state, 'The badge still says locked.');
        $this->assertTrue($step->hasroute);
        $this->assertSame($standard, $step->url);
        $this->assertSame($enrolnow, $step->cta['label']);
        $this->assertSame($standard, $step->cta['url']);
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], '', false), 'The page it opens stays core\'s.');

        $later = $cards[$this->ids['later']];
        $landing = links::page($this->ids['later'])->out(false);
        $this->assertTrue($later->hasroute);
        $this->assertSame($landing, $later->url);
        $this->assertSame($enrolnow, $later->cta['label']);
        $this->assertSame($landing, redirector::enrol_page_target($this->ids['later'], '', false)->out(false));
    }

    /**
     * The two page-cutting modes of the population.
     *
     * @return array
     */
    public static function modes_provider(): array {
        return ['state sort on (page cut in PHP)' => [true], 'state sort off (page cut in SQL)' => [false]];
    }

    /**
     * A course locked in a program stays on the showcase inside an unlisted category, in both page-cutting modes.
     *
     * "Programas" is moved under a listed parent and unlisted, so the plugin clamps it for the learner, and Step is
     * unlisted too. The listing of the parent keeps Base (active), Step and Later (locked: what the plugin counts as
     * a relationship), and withholds Paused (a suspension no program holds) and Free (nothing): the controls that
     * the clamp is in force. A stranger sees none of them.
     *
     * @param bool $statesort The mode.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('modes_provider')]
    public function test_a_locked_course_is_kept_in_an_unlisted_category(bool $statesort): void {
        $learner = $this->seed();
        $parent = $this->unlist_programs($statesort);

        $this->become($learner);
        $this->assertSame(
            [$this->ids['base'], $this->ids['later'], $this->ids['step']],
            $this->listed($parent),
            'The active course and the two locked ones; not the suspension without a program, nor the stranger course.'
        );

        $this->become(self::getDataGenerator()->create_user());
        $this->assertSame([], $this->listed($parent), 'Control: the clamp is in force.');
    }

    /**
     * A locked course that core hides stays withheld in an unlisted category: the lock lifts the plugin's clamp only.
     *
     * Step is hidden; the learner, who holds no moodle/course:viewhiddencourses, still has it locked (the
     * precondition that the lock was in force), and the listing keeps Base and Later alone, in both modes.
     *
     * @param bool $statesort The mode.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('modes_provider')]
    public function test_a_hidden_locked_course_stays_withheld(bool $statesort): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $learner = $this->seed();
        $parent = $this->unlist_programs($statesort);
        update_course((object) ['id' => $this->ids['step'], 'visible' => 0]);

        $this->become($learner);
        $this->assertTrue(programlock::is_locked($this->ids['step']), 'Precondition: still locked.');
        $this->assertFalse(
            has_capability('moodle/course:viewhiddencourses', \core\context\course::instance($this->ids['step'])),
            'Precondition: the learner may not see hidden courses.'
        );
        $this->assertSame([$this->ids['base'], $this->ids['later']], $this->listed($parent));
    }

    /**
     * A program the learner has left reads as a plain suspension: no lock, no program page, no rescue.
     *
     * The first program's allocation ends and the later program's is archived, as tool_muprog records it; the plugin
     * then answers neither course locked. Step and Later read suspended, their cards and enrolment pages are core's,
     * and the unlisted category keeps Base alone. Each is shown locked first, so the force was on.
     */
    public function test_a_course_of_an_ended_or_archived_allocation_is_not_locked(): void {
        global $DB;
        $learner = $this->seed();
        $this->become($learner);
        $this->assertTrue(programlock::is_locked($this->ids['step']), 'Precondition: Step locked.');
        $this->assertTrue(programlock::is_locked($this->ids['later']), 'Precondition: Later locked.');

        $this->setAdminUser();
        $first = $DB->get_field('tool_muprog_program', 'id', ['fullname' => 'First <program> & Co'], MUST_EXIST);
        $later = $DB->get_field('tool_muprog_program', 'id', ['fullname' => 'Later program'], MUST_EXIST);
        $DB->set_field('tool_muprog_allocation', 'timeend', time() - HOURSECS, ['programid' => $first, 'userid' => $learner->id]);
        $DB->set_field('tool_muprog_allocation', 'archived', 1, ['programid' => $later, 'userid' => $learner->id]);

        $this->become($learner);
        $this->assertFalse(programlock::is_locked($this->ids['step']), 'An ended allocation.');
        $this->assertFalse(programlock::is_locked($this->ids['later']), 'An archived allocation.');
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], '', false), 'Core\'s enrolment page.');
        $this->assertSame(
            links::page($this->ids['later'])->out(false),
            redirector::enrol_page_target($this->ids['later'], '', false)->out(false),
            'Later\'s landing page, as for any suspension of a course with a model.'
        );
        $cards = $this->cards();
        $this->assertSame(classifier::STATE_SUSPENDED, $cards[$this->ids['step']]->state);
        $this->assertSame(classifier::STATE_SUSPENDED, $cards[$this->ids['later']]->state);
        $this->assertNotSame($this->programurl('step'), $cards[$this->ids['step']]->url);
        $this->assertNotSame($this->programurl('later'), $cards[$this->ids['later']]->url);

        $parent = $this->unlist_programs(true);
        $this->become($learner);
        $this->assertSame([$this->ids['base']], $this->listed($parent), 'Neither is rescued from the clamp.');
    }

    /**
     * Move "Programas" under a listed parent, unlist it and Step, and choose the page-cutting mode.
     *
     * @param bool $statesort Whether the page is cut in PHP (state sort on) or in SQL.
     * @return int The parent's id.
     */
    private function unlist_programs(bool $statesort): int {
        $this->setAdminUser();
        $parent = self::getDataGenerator()->create_category(['name' => 'Escola']);
        core_course_category::get($this->ids['root'])->update(['parent' => $parent->id]);
        $this->set_category_state($this->ids['root'], category_discoverability::STATE_UNLISTED);
        $this->set_course_state($this->ids['step'], discoverability::STATE_UNLISTED);
        set_config(population::SETTING_STATESORT, $statesort ? '1' : '0', 'theme_dimensions');
        return (int) $parent->id;
    }

    /**
     * The ids the parent's listing shows the current user, by name.
     *
     * @param int $parent The parent category.
     * @return int[]
     */
    private function listed(int $parent): array {
        return $this->ids($parent, ['sort' => criteria::SORT_NAME, 'pagesize' => 96]);
    }

    /**
     * A course locked in a program offers its area, as a later enrolment does; a suspension no program holds does not.
     *
     * Later and Paused each get an area of their own, with no method open to the learner, under a listed parent.
     */
    public function test_a_locked_course_offers_its_area(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $learner = $this->seed();
        $generator = self::getDataGenerator();
        $parent = $generator->create_category(['name' => 'Escola']);
        $future = $generator->create_category(['name' => 'Futura', 'parent' => $parent->id]);
        $pausedarea = $generator->create_category(['name' => 'Pausada', 'parent' => $parent->id]);
        move_courses([$this->ids['later']], $future->id);
        move_courses([$this->ids['paused']], $pausedarea->id);
        set_config(category\offers::SETTING, '1', 'theme_dimensions');

        $this->become($learner);
        $this->assertTrue(programlock::is_locked($this->ids['later']), 'Precondition: locked.');
        $scope = population::scope(new criteria((int) $parent->id));
        $this->assertNotNull($scope->relevant, 'Precondition: the learner is judged.');
        $this->assertTrue($scope->is_relevant((int) $future->id), 'The locked course offers its area.');
        $this->assertFalse($scope->is_relevant((int) $pausedarea->id), 'Control: a suspension no program holds.');
    }

    /**
     * Once the program releases the course, its enrolment page is core's again.
     */
    public function test_a_released_course_is_not_forwarded(): void {
        $learner = $this->seed();
        $this->complete(get_course($this->ids['base']), $learner);
        $this->become($learner);
        $this->assertNull(redirector::enrol_page_target($this->ids['step'], '', false));
    }

    /**
     * The landing page's resolution carries the release date of a locked course, and nothing for any other suspension.
     */
    public function test_the_resolution_carries_the_release_date(): void {
        $learner = $this->seed();
        $this->become($learner);
        $step = resolver::resolve(get_course($this->ids['step']));
        $this->assertSame(access::RELATIONSHIP_SUSPENDED, $step->relationship);
        $this->assertSame(0, $step->unlocksat);
        $this->assertSame($this->startsat, resolver::resolve(get_course($this->ids['later']))->unlocksat);
        $paused = resolver::resolve(get_course($this->ids['paused']));
        $this->assertSame(access::RELATIONSHIP_SUSPENDED, $paused->relationship, 'Precondition: the same relationship.');
        $this->assertNull($paused->unlocksat, 'Control: no program.');
        $this->assertNull(resolver::resolve(get_course($this->ids['base']))->unlocksat, 'Control: enrolled.');
    }
}
