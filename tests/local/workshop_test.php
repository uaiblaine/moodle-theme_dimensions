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
 * Theme Dimensions - Tests for where the theme's Workshop layout applies
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The switch, and the body classes each page of the activity carries.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop::class)]
final class workshop_test extends \advanced_testcase {
    /**
     * A page of the given type.
     *
     * @param string $pagetype The page type.
     * @return \moodle_page
     */
    private static function page_of(string $pagetype): \moodle_page {
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_pagetype($pagetype);
        return $page;
    }

    /**
     * Only an explicit Yes switches the layout on; a site that never saved the setting is off.
     */
    public function test_only_an_explicit_yes_is_on(): void {
        $this->resetAfterTest();

        unset_config(workshop::SETTING, 'theme_dimensions');
        $this->assertFalse(workshop::enabled(), 'never saved');
        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertFalse(workshop::enabled(), 'saved as No');
        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $this->assertTrue(workshop::enabled(), 'saved as Yes');
    }

    /**
     * Page types with the classes each one carries while the layout is on.
     *
     * @return array
     */
    public static function page_types(): array {
        return [
            'the activity page' => ['mod-workshop-view', ['dimensions-workshop']],
            'a submission' => ['mod-workshop-submission', ['dimensions-workshop']],
            'a colleague\'s work under assessment' => [
                'mod-workshop-assessment',
                ['dimensions-workshop', 'dimensions-workshop-desk'],
            ],
            'the allocation' => ['mod-workshop-allocation', ['dimensions-workshop', 'dimensions-workshop-page']],
            'an example under assessment' => [
                'mod-workshop-exassessment',
                ['dimensions-workshop', 'dimensions-workshop-desk'],
            ],
            'another activity' => ['mod-assign-view', []],
            'a course' => ['course-view-topics', []],
        ];
    }

    /**
     * Each page carries its own classes while the layout is on, and none while it is off.
     *
     * @param string $pagetype The page type.
     * @param array $expected The classes while the layout is on.
     */
    #[DataProvider('page_types')]
    public function test_the_classes_of_a_page(string $pagetype, array $expected): void {
        $this->resetAfterTest();
        $page = self::page_of($pagetype);

        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $this->assertSame($expected, workshop::body_classes($page));
        $this->assertSame(in_array(workshop::DESK_CLASS, $expected, true), workshop::is_desk($page));

        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertSame([], workshop::body_classes($page), 'off');
        $this->assertFalse(workshop::is_desk($page), 'off');
    }

    /**
     * The theme's renderer writes the classes on the body of the page.
     */
    public function test_the_body_carries_the_classes(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('workshop', ['course' => $course]);
        // Boost Union picks a flavour from the page of the request, not from the renderer's.
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/workshop/assessment.php');
        $PAGE->set_cm(get_fast_modinfo($course)->get_cm($instance->cmid), $course);
        $PAGE->force_theme('dimensions');
        $this->assertSame('mod-workshop-assessment', $PAGE->pagetype);
        $output = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);

        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $this->assertMatchesRegularExpression('~class="[^"]*\bdimensions-workshop-desk\b~', $output->body_attributes());

        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertStringNotContainsString(workshop::BODY_CLASS, $output->body_attributes(), 'off');
    }

    /**
     * A learner's page is the activity's own page, for who sends or assesses works and manages none of it.
     */
    public function test_whose_page_is_the_learners(): void {
        global $DB;
        $this->resetAfterTest();
        // The generator prepares draft files, which only somebody logged in may have.
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('workshop', ['course' => $course]);
        $context = \core\context\module::instance($instance->cmid);
        $page = static function (string $script) use ($course, $instance): \moodle_page {
            $page = new \moodle_page();
            $page->set_url("/mod/workshop/$script.php");
            $page->set_cm(get_fast_modinfo($course)->get_cm($instance->cmid), $course);
            return $page;
        };
        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->assertTrue(workshop::is_learner_page($page('view')));
        $this->assertSame(['dimensions-workshop', 'dimensions-workshop-page'], workshop::body_classes($page('view')));
        $this->assertFalse(workshop::is_learner_page($page('submission')), 'another page of the activity');

        $role = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        foreach (workshop::STAFF_CAPABILITIES as $capability) {
            assign_capability($capability, CAP_ALLOW, $role, $context->id, true);
            $this->assertFalse(workshop::is_learner_page($page('view')), $capability);
            unassign_capability($capability, $role, $context->id);
            $this->assertTrue(workshop::is_learner_page($page('view')), 'without ' . $capability);
        }

        assign_capability('mod/workshop:submit', CAP_PREVENT, $role, $context->id, true);
        $this->assertTrue(workshop::is_learner_page($page('view')), 'who only assesses');
        assign_capability('mod/workshop:peerassess', CAP_PREVENT, $role, $context->id, true);
        $this->assertFalse(workshop::is_learner_page($page('view')), 'who only looks');
        unassign_capability('mod/workshop:submit', $role, $context->id);
        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertFalse(workshop::is_learner_page($page('view')), 'off');
    }

    /**
     * A teacher's page is the activity's own page, for who holds one capability of a teacher and sends no work.
     */
    public function test_whose_page_is_the_teachers(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('workshop', ['course' => $course]);
        $context = \core\context\module::instance($instance->cmid);
        $page = static function (string $script) use ($course, $instance): \moodle_page {
            $page = new \moodle_page();
            $page->set_url("/mod/workshop/$script.php");
            $page->set_cm(get_fast_modinfo($course)->get_cm($instance->cmid), $course);
            return $page;
        };
        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $this->assertTrue(workshop::is_staff_page($page('view')), 'an administrator, who may also send a work');
        $this->assertSame(['dimensions-workshop', 'dimensions-workshop-page'], workshop::body_classes($page('view')));
        $this->assertFalse(workshop::is_staff_page($page('submission')), 'another page of the activity');

        $role = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->assertFalse(workshop::is_staff_page($page('view')), 'a learner');
        assign_capability('mod/workshop:submit', CAP_PREVENT, $role, $context->id, true);
        $this->assertFalse(workshop::is_staff_page($page('view')), 'who sends nothing and has no part of a teacher\'s work');
        assign_capability('mod/workshop:submit', CAP_ALLOW, $role, $context->id, true);
        assign_capability('mod/workshop:allocate', CAP_ALLOW, $role, $context->id, true);
        $this->assertFalse(workshop::is_staff_page($page('view')), 'who allocates and also sends a work');
        assign_capability('mod/workshop:submit', CAP_PREVENT, $role, $context->id, true);
        $this->assertTrue(workshop::is_staff_page($page('view')), 'who allocates');
        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertFalse(workshop::is_staff_page($page('view')), 'off');
    }

    /**
     * Every capability core's page asks for is one the learner's page answers, or one whose holder keeps core's page.
     */
    public function test_no_capability_of_cores_page_is_left_out(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        require_once($CFG->dirroot . '/mod/workshop/renderer.php');
        $answered = [
            'mod/workshop:ignoredeadlines', 'mod/workshop:peerassess', 'mod/workshop:submit', 'mod/workshop:viewauthornames',
            'mod/workshop:viewauthorpublished', 'mod/workshop:viewpublishedsubmissions', 'mod/workshop:viewreviewernames',
            // Asked only beside the teacher's report, whose capabilities are in the list.
            'moodle/site:accessallgroups',
        ];
        $asked = [];
        foreach (
            [
                [\mod_workshop_renderer::class, 'render_action_buttons'],
                [\mod_workshop_renderer::class, 'view_page'],
                [\mod_workshop_renderer::class, 'view_submissions_report'],
                [\workshop_user_plan::class, '__construct'],
            ] as [$class, $method]
        ) {
            $method = new \ReflectionMethod($class, $method);
            $source = array_slice(
                file($method->getFileName()),
                $method->getStartLine() - 1,
                $method->getEndLine() - $method->getStartLine() + 1
            );
            preg_match_all("~has_capability\\('([^']+)'~", implode('', $source), $found);
            $asked = array_merge($asked, $found[1]);
        }
        $this->assertContains('mod/workshop:viewallassessments', $asked);
        $this->assertSame([], array_values(array_diff(array_unique($asked), $answered, workshop::STAFF_CAPABILITIES)));
    }
}
