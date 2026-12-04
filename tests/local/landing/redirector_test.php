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
 * Theme Dimensions - Tests for the enrolment page forwarding decision
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use theme_dimensions\local\landingfields;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the enrolment page forwarding decision.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(redirector::class)]
final class redirector_test extends \advanced_testcase {
    /**
     * Create a course, optionally opted into a landing page model.
     *
     * @param int $model The page model select value (0 = none).
     * @return \stdClass The course record.
     */
    private function create_course_with_model(int $model): \stdClass {
        \core_course\customfield\course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();

        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course();
        if ($model) {
            $handler = \core_course\customfield\course_handler::create();
            $handler->instance_form_save((object) [
                'id' => $course->id,
                'customfield_' . landingfields::SHORTNAME_MODEL => $model,
            ]);
        }
        return $course;
    }

    /**
     * Forget what local_unlistedcourses memoised, as a new request would.
     *
     * @return void
     */
    private function forget(): void {
        \local_unlistedcourses\discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
    }

    /**
     * Forget what local_unlistedcourses memoised, so the predicate reads the fixture of this test.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        \local_unlistedcourses\discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
    }

    /**
     * A hidden course is ghosted for a plain logged-in user, and only for those without the capability to see it.
     *
     * An enrolled student is ghosted too, as enrol/index.php refuses them; for them only this half decides.
     * The controls are the same course for an editing teacher and the admin, who hold viewhiddencourses, and the
     * same course once visible, for the same plain user.
     *
     * Guards core_withholds()'s hidden-course half.
     *
     * @return void
     */
    public function test_a_hidden_course_is_ghosted_for_a_user_who_cannot_see_it_hidden(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['visible' => 0]);
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        $plain = $generator->create_user();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');

        $this->setUser($plain);
        $this->assertTrue(redirector::is_ghosted((int) $course->id), 'A plain user is ghosted off a hidden course.');
        $this->assertTrue(redirector::is_address_ghosted((int) $course->id));

        /* The enrolment rescues the category half (can_view_course_info() refuses a hidden course on its own), so only
           the hidden-course half ghosts a student: enrol/index.php refuses them the hidden course all the same. */
        $this->setUser($student);
        $this->assertTrue(redirector::is_ghosted((int) $course->id), 'An enrolled student is ghosted off a hidden course.');

        $this->setUser($teacher);
        $this->assertFalse(redirector::is_ghosted((int) $course->id), 'Control: an editing teacher sees it hidden.');
        $this->assertFalse(redirector::is_address_ghosted((int) $course->id));

        $this->setAdminUser();
        $this->assertFalse(redirector::is_ghosted((int) $course->id), 'Control: so does the admin.');

        $course->visible = 1;
        update_course($course);
        $this->setUser($plain);
        $this->assertFalse(redirector::is_ghosted((int) $course->id), 'Control: the same course visible is not ghosted.');
        $this->assertFalse(redirector::is_address_ghosted((int) $course->id));
    }

    /**
     * A course in a category whose listing the user may not view ghosts those with no active enrolment in it.
     *
     * The control is the same user once enrolled.
     *
     * Guards core_withholds()'s category half.
     *
     * @return void
     */
    public function test_a_course_of_an_unviewable_category_is_ghosted_unless_enrolled(): void {
        global $CFG;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $closed = $generator->create_category();
        $course = $generator->create_course(['category' => $closed->id]);
        $outsider = $generator->create_user();
        $member = $generator->create_user();
        $generator->enrol_user($member->id, $course->id);

        $this->setUser($outsider);
        $this->assertFalse(redirector::is_ghosted((int) $course->id), 'Precondition: before the prohibition it is open.');

        assign_capability(
            'moodle/category:viewcourselist',
            CAP_PROHIBIT,
            (int) $CFG->defaultuserroleid,
            \core\context\coursecat::instance((int) $closed->id)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();

        $this->setUser($outsider);
        $this->assertTrue(redirector::is_ghosted((int) $course->id), 'Not enrolled, the category closed: ghosted.');
        $this->assertTrue(redirector::is_address_ghosted((int) $course->id));

        $this->setUser($member);
        $this->assertFalse(redirector::is_ghosted((int) $course->id), 'Control: the enrolled user is not ghosted.');
    }

    /**
     * Without the predicate class a hidden course ghosts nobody, core's own refusal being left to answer.
     *
     * The control is the same viewer on the same course through the real predicate, who is ghosted.
     *
     * @return void
     */
    public function test_a_hidden_course_ghosts_nobody_without_the_plugin(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['visible' => 0]);
        $this->setUser($generator->create_user());

        $this->assertTrue(redirector::is_ghosted((int) $course->id), 'Control: the real predicate ghosts it.');
        $this->assertFalse(redirector::is_ghosted((int) $course->id, '\\nonexistent\\cls'));
    }

    /**
     * A model course forwards a non-enrolled account to the landing page; a visitor and the guest only when it is public.
     *
     * The landing page refuses a visitor and the guest every course that is not public, so forwarding them would
     * only tell a model course from one without a model or from no course. The refusals are the visitor and the
     * guest on the course before it is public and on a missing id; the controls are the account forwarded in the same
     * run and the same visitor and guest forwarded once the course is public.
     */
    public function test_model_course_forwards(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->create_course_with_model(landingfields::MODEL_COURSE);
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 100;

        $this->setUser(self::getDataGenerator()->create_user());
        $target = redirector::enrol_page_target((int) $course->id, '', false);
        $this->assertNotNull($target);
        $this->assertSame(links::page((int) $course->id)->out(false), $target->out(false));

        $this->setUser(null);
        $this->assertNull(redirector::enrol_page_target((int) $course->id, '', false), 'A visitor: not public, not forwarded.');
        $this->assertNull(redirector::enrol_page_target($missing, '', false), 'Nor for a missing id.');
        $this->setGuestUser();
        $this->assertNull(redirector::enrol_page_target((int) $course->id, '', false), 'The guest: not forwarded either.');

        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $course->id,
            \local_unlistedcourses\discoverability::STATE_PUBLIC
        );
        $this->forget();

        $this->setUser(null);
        $target = redirector::enrol_page_target((int) $course->id, '', false);
        $this->assertNotNull($target, 'Control: a visitor of the public course is forwarded.');
        $this->assertSame(links::page((int) $course->id)->out(false), $target->out(false));
        $this->setGuestUser();
        $this->assertNotNull(redirector::enrol_page_target((int) $course->id, '', false), 'Control: so is the guest.');
    }

    /**
     * The requests the standard page must keep processing are left alone.
     */
    public function test_requests_the_standard_page_owns_are_left_alone(): void {
        $this->resetAfterTest();
        $course = $this->create_course_with_model(landingfields::MODEL_COURSE);
        $this->setUser(self::getDataGenerator()->create_user());

        // The action=enrol request is enrol_self's own enrolment flow.
        $this->assertNull(redirector::enrol_page_target((int) $course->id, 'enrol', false));
        // The explicit bypass (the landing page's guest-with-password link).
        $this->assertNull(redirector::enrol_page_target((int) $course->id, '', true));
        // The frontpage never forwards.
        $this->assertNull(redirector::enrol_page_target(SITEID, '', false));
        // Nor does a course id that does not exist - the standard page raises its own error.
        $this->assertNull(redirector::enrol_page_target(999999, '', false));
    }

    /**
     * A course without a page model is untouched.
     */
    public function test_course_without_model_is_untouched(): void {
        $this->resetAfterTest();
        $course = $this->create_course_with_model(0);
        $this->setUser(self::getDataGenerator()->create_user());
        $this->assertNull(redirector::enrol_page_target((int) $course->id, '', false));
    }

    /**
     * Enrolled users are not forwarded: core sends them into the course.
     */
    public function test_enrolled_users_are_not_forwarded(): void {
        $this->resetAfterTest();
        $course = $this->create_course_with_model(landingfields::MODEL_COURSE);
        $user = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($user->id, $course->id);

        $this->setUser($user);
        $this->assertNull(redirector::enrol_page_target((int) $course->id, '', false));

        // A suspended enrolment is not active: back to the landing page.
        $suspended = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($suspended->id, $course->id, null, 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->setUser($suspended);
        $this->assertNotNull(redirector::enrol_page_target((int) $course->id, '', false));
    }

    /**
     * A course marked unlisted ghosts a viewer who cannot reach it, and only them.
     *
     * The two halves are one test on purpose: the eligible viewer is the control
     * that proves the mark was applied and the predicate consulted, rather than
     * the ghost being an artefact of the fixture.
     *
     * @return void
     */
    public function test_an_unlisted_course_ghosts_only_the_ineligible(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();

        $course = $generator->create_course();
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $course->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED
        );

        $outsider = $generator->create_user();
        $this->setUser($outsider);
        \local_unlistedcourses\access::reset_caches();
        $this->assertTrue(
            redirector::is_ghosted((int) $course->id),
            'Somebody who cannot reach the course must be ghosted.'
        );

        $insider = $generator->create_user();
        $generator->enrol_user($insider->id, $course->id);
        $this->setUser($insider);
        \local_unlistedcourses\access::reset_caches();
        $this->assertFalse(
            redirector::is_ghosted((int) $course->id),
            'Control: an enrolled user must not be ghosted.'
        );
    }

    /**
     * Without the predicate class nobody is ghosted: the redirector fails open.
     *
     * The opposite of publicaccess::is_public(), on purpose. The control is
     * the same viewer through the real predicate, who is ghosted.
     *
     * @return void
     */
    public function test_a_missing_predicate_fails_open(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $course->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED
        );
        $this->setUser($generator->create_user());
        \local_unlistedcourses\access::reset_caches();
        $this->assertTrue(redirector::is_ghosted((int) $course->id), 'Control: the real predicate ghosts an outsider.');

        $this->assertFalse(
            redirector::is_ghosted((int) $course->id, 'theme_dimensions\\local\\landing\\no_such_predicate'),
            'A missing predicate must ghost nobody.'
        );
    }

    /**
     * is_ghosted() asks the guest account like any account, and never somebody who is not logged in.
     *
     * The guest is refused every unlisted course by the predicate and is shown whatever course page it opens, so no
     * login would admit it: it is ghosted. The visitor keeps "not ghosted": the landing page and its files, which ask
     * this, refuse that visitor by publicaccess::is_public() first, and under forcelogin accesslib answers them no
     * capability, so the core half would ghost every public course. Course addresses decide their visitor apart
     * ({@see test_a_visitor_is_ghosted_off_a_course_address_where_core_shows_them_the_page()}).
     *
     * The controls: an outsider ghosted off the same unlisted course (the mark took), and the guest not ghosted off a
     * listed and a public course.
     *
     * @return void
     */
    public function test_the_guest_is_ghosted_and_a_visitor_is_not(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();

        $unlisted = $generator->create_course();
        $listed = $generator->create_course();
        $public = $generator->create_course();
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $unlisted->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED
        );
        \local_unlistedcourses\discoverability::set_state(
            (int) $public->id,
            \local_unlistedcourses\discoverability::STATE_PUBLIC
        );

        // Control: the mark took, so the ghosting asked below really is switched on.
        $this->setUser($generator->create_user());
        $this->forget();
        $this->assertTrue(redirector::is_ghosted((int) $unlisted->id));

        $this->setGuestUser();
        $this->forget();
        $this->assertTrue(redirector::is_ghosted((int) $unlisted->id), 'The guest is ghosted off an unlisted course.');
        $this->assertFalse(redirector::is_ghosted((int) $listed->id), 'Control: not off a listed one.');
        $this->assertFalse(redirector::is_ghosted((int) $public->id), 'Control: nor off a public one.');

        $this->setUser(null);
        $this->forget();
        $this->assertFalse(redirector::is_ghosted((int) $unlisted->id), 'Somebody not logged in is never ghosted here.');
    }

    /**
     * A missing course id answers as an unlisted course does, to whoever an unlisted course would ghost.
     *
     * The ghost page and core's "invalid course" error must not tell an existing unlisted course from a missing
     * id. The controls: a listed course is not ghosted, the unlisted one is, and a site without the predicate and a
     * visitor of the landing page (no script) still get core's answer for the missing id; the guest is ghosted.
     *
     * @return void
     */
    public function test_a_missing_course_address_is_ghosted_like_an_unlisted_one(): void {
        global $DB;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $listed = $generator->create_course();
        $unlisted = $generator->create_course();
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $unlisted->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED
        );
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 100;

        $this->setUser($generator->create_user());
        \local_unlistedcourses\access::reset_caches();
        $this->assertTrue(redirector::is_address_ghosted((int) $unlisted->id), 'Control: the unlisted course is ghosted.');
        $this->assertFalse(redirector::is_address_ghosted((int) $listed->id), 'Control: a listed course is not.');
        $this->assertTrue(redirector::is_address_ghosted($missing), 'A missing id must answer as the unlisted course.');
        $this->assertFalse(
            redirector::is_address_ghosted($missing, 'theme_dimensions\\local\\landing\\no_such_predicate'),
            'Without the predicate nobody is ghosted, a missing id included.'
        );

        $this->setGuestUser();
        $this->forget();
        $this->assertTrue(redirector::is_address_ghosted($missing), 'The guest is ghosted off a missing id too.');
        $this->setUser(null);
        $this->assertFalse(redirector::is_address_ghosted($missing), 'A visitor of the landing page gets its own answer.');
    }

    /**
     * An unknown shortname answers as a missing id does; a known one answers as its course.
     *
     * @return void
     */
    public function test_an_unknown_shortname_is_ghosted_like_an_unlisted_course(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $listed = $generator->create_course(['shortname' => 'LISTED1']);
        $unlisted = $generator->create_course(['shortname' => 'UNLISTED1']);
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $unlisted->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED
        );

        $this->setUser($generator->create_user());
        \local_unlistedcourses\access::reset_caches();
        $this->assertTrue(redirector::is_shortname_ghosted('UNLISTED1'), 'Control: the unlisted course is ghosted.');
        $this->assertFalse(redirector::is_shortname_ghosted('LISTED1'), 'Control: a listed course is not.');
        $this->assertTrue(redirector::is_shortname_ghosted('NOSUCHCOURSE'), 'An unknown shortname is ghosted.');

        $this->setUser(null);
        $this->assertFalse(redirector::is_shortname_ghosted('NOSUCHCOURSE'), 'A visitor gets core\'s answer.');
    }

    /**
     * Add a user to a cohort defined at a category's own context.
     *
     * @param int $categoryid The category the cohort is defined at.
     * @param int $userid The user to add.
     * @return void
     */
    private function add_category_cohort_member(int $categoryid, int $userid): void {
        global $CFG;

        require_once($CFG->dirroot . '/cohort/lib.php');
        $cohort = $this->getDataGenerator()->create_cohort([
            'contextid' => \core\context\coursecat::instance($categoryid)->id,
        ]);
        cohort_add_member($cohort->id, $userid);
    }

    /**
     * A category marked unlisted ghosts a viewer who cannot reach it, and only them.
     *
     * The cohort member and the admin are the controls that the mark was really
     * applied and the predicate really consulted, rather than the ghost being
     * an artefact of the fixture; the top-level pseudo-category (id 0) has no
     * discoverability state at all and must never be ghosted either.
     *
     * @return void
     */
    public function test_an_unlisted_category_ghosts_only_the_ineligible(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();

        $category = $generator->create_category();
        $this->setAdminUser();
        \local_unlistedcourses\category_discoverability::set_state(
            (int) $category->id,
            \local_unlistedcourses\category_discoverability::STATE_UNLISTED
        );

        $outsider = $generator->create_user();
        $this->setUser($outsider);
        \local_unlistedcourses\category_access::reset_caches();
        $this->assertTrue(
            redirector::is_category_ghosted((int) $category->id),
            'Somebody who cannot reach the category must be ghosted.'
        );

        $member = $generator->create_user();
        $this->add_category_cohort_member((int) $category->id, (int) $member->id);
        $this->setUser($member);
        \local_unlistedcourses\category_access::reset_caches();
        $this->assertFalse(
            redirector::is_category_ghosted((int) $category->id),
            'Control: a cohort member must not be ghosted.'
        );

        $this->setAdminUser();
        \local_unlistedcourses\category_access::reset_caches();
        $this->assertFalse(
            redirector::is_category_ghosted((int) $category->id),
            'Control: an admin must not be ghosted.'
        );

        $this->assertFalse(
            redirector::is_category_ghosted(0),
            'The top-level pseudo-category has no state to hold and must never be ghosted.'
        );
    }

    /**
     * A hidden category is ghosted for a reader core hides it from, as a missing one is, and only for them.
     *
     * The predicate of local_unlistedcourses knows nothing of core's visibility, so the category is not unlisted: only
     * core's rule can ghost it. The controls: a visible category is not ghosted for the same student, and a reader who
     * holds moodle/category:viewhiddencategories is not ghosted off the hidden one.
     *
     * @return void
     */
    public function test_a_hidden_category_is_ghosted_for_a_reader_core_hides_it_from(): void {
        global $DB;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $hidden = $generator->create_category(['visible' => 0]);
        $visible = $generator->create_category();
        $student = $generator->create_user();
        $manager = $generator->create_user();
        $generator->role_assign(
            (int) $DB->get_field('role', 'id', ['shortname' => 'manager']),
            $manager->id,
            \core\context\system::instance()->id
        );

        $this->setUser($student);
        \local_unlistedcourses\category_access::reset_caches();
        $this->assertTrue(redirector::is_category_ghosted((int) $hidden->id), 'Core hides it from a student.');
        $this->assertFalse(redirector::is_category_ghosted((int) $visible->id), 'Control: a visible category is shown.');

        $this->setUser($manager);
        \local_unlistedcourses\category_access::reset_caches();
        $this->assertFalse(redirector::is_category_ghosted((int) $hidden->id), 'Control: core shows it to this reader.');
    }

    /**
     * Without the predicate class nobody is ghosted for a category either: the redirector fails open.
     *
     * The control is the same viewer through the real predicate, who is ghosted -
     * exactly as {@see test_a_missing_predicate_fails_open()} does for courses.
     *
     * @return void
     */
    public function test_a_missing_predicate_fails_open_for_a_category(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $this->setAdminUser();
        \local_unlistedcourses\category_discoverability::set_state(
            (int) $category->id,
            \local_unlistedcourses\category_discoverability::STATE_UNLISTED
        );
        $this->setUser($generator->create_user());
        \local_unlistedcourses\category_access::reset_caches();
        $this->assertTrue(
            redirector::is_category_ghosted((int) $category->id),
            'Control: the real predicate ghosts an outsider.'
        );

        $this->assertFalse(
            redirector::is_category_ghosted(
                (int) $category->id,
                'theme_dimensions\\local\\landing\\no_such_predicate'
            ),
            'A missing predicate must ghost nobody.'
        );
    }

    /**
     * The guest is ghosted off an unlisted category, and so is a visitor wherever core shows them the category page.
     *
     * core's course/index.php sends a visitor to the login page only under forcelogin without autologinguests; with
     * forcelogin off it shows them the category, and with autologinguests it logs them in as the guest first. The
     * refusals: the guest, the visitor with forcelogin off, the visitor under forcelogin and autologinguests. The
     * controls: an outsider ghosted in the same run (the mark took), the guest not ghosted off a listed category, and
     * the visitor under forcelogin alone not ghosted (the login page answers them).
     *
     * @return void
     */
    public function test_the_guest_and_a_shown_visitor_are_ghosted_off_a_category(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();

        $category = (int) $generator->create_category()->id;
        $listed = (int) $generator->create_category()->id;
        $this->set_category_state($category, \local_unlistedcourses\category_discoverability::STATE_UNLISTED);

        $this->setUser($generator->create_user());
        $this->forget();
        $this->assertTrue(redirector::is_category_ghosted($category), 'Control: the mark took.');

        $this->setGuestUser();
        $this->forget();
        $this->assertTrue(redirector::is_category_ghosted($category), 'The guest is ghosted.');
        $this->assertFalse(redirector::is_category_ghosted($listed), 'Control: not off a listed category.');

        $this->setUser(null);
        set_config('forcelogin', 0);
        set_config('autologinguests', 0);
        $this->forget();
        $this->assertTrue(redirector::is_category_ghosted($category), 'Without forcelogin core shows the visitor the page.');
        $this->assertFalse(redirector::is_category_ghosted($listed), 'Control: a listed category is not ghosted.');

        set_config('forcelogin', 1);
        $this->forget();
        $this->assertFalse(redirector::is_category_ghosted($category), 'Control: under forcelogin the login page answers.');

        set_config('autologinguests', 1);
        $this->forget();
        $this->assertTrue(redirector::is_category_ghosted($category), 'With autologinguests core shows it to the guest.');
    }

    /**
     * A visitor core logs in as the guest on /course/index.php is asked as the guest, and only while a site guest is set.
     *
     * Under forcelogin and autologinguests, require_login() makes the visitor the guest before core reads the category,
     * so after_config must ask core's visibility as the guest: asked as user id 0, accesslib refuses every capability
     * under forcelogin and every listed category would be ghosted (the third review of 2026-12-04, R1). The refusals:
     * a hidden category and one whose course list the guest role may not view are ghosted. The controls: a listed
     * category is not ghosted (only a guest reader answers it); with the site guest missing, require_login() sends the
     * visitor to the login page, so not even an unlisted category is ghosted, against the same category ghosted while
     * the site guest is set.
     *
     * Guards is_category_ghosted()'s reader and login_answers()'s site guest term for index.php and info.php.
     *
     * @return void
     */
    public function test_a_visitor_core_logs_in_as_the_guest_is_asked_as_the_guest_on_a_category(): void {
        global $CFG;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $listed = (int) $generator->create_category()->id;
        $hidden = (int) $generator->create_category(['visible' => 0])->id;
        $closed = (int) $generator->create_category()->id;
        $unlisted = (int) $generator->create_category()->id;
        $this->set_category_state($unlisted, \local_unlistedcourses\category_discoverability::STATE_UNLISTED);
        assign_capability(
            'moodle/category:viewcourselist',
            CAP_PROHIBIT,
            (int) $CFG->guestroleid,
            \core\context\coursecat::instance($closed)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();

        set_config('forcelogin', 1);
        set_config('autologinguests', 1);
        $this->setUser(null);
        $this->forget();
        $this->assertFalse(redirector::is_category_ghosted($listed), 'A listed category is shown to the guest it becomes.');
        $this->assertTrue(redirector::is_category_ghosted($hidden), 'Core hides a hidden category from the guest.');
        $this->assertTrue(redirector::is_category_ghosted($closed), 'The guest role may not list this one.');
        $this->assertTrue(redirector::is_category_ghosted($unlisted), 'Control: the unlisted category, with a site guest.');
        $this->assertFalse(
            redirector::visitor_login_first(redirector::SCRIPT_INFO),
            'Control: info.php logs them in as the guest.'
        );

        set_config('siteguest', '');
        $this->forget();
        $this->assertFalse(redirector::is_category_ghosted($unlisted), 'No site guest: the login page answers the visitor.');
        $this->assertTrue(
            redirector::visitor_login_first(redirector::SCRIPT_INFO),
            'No site guest: info.php sends them to log in.'
        );
    }

    /**
     * Put a category into a discoverability state, as the administrator, whoever is logged in.
     *
     * @param int $categoryid The category.
     * @param int $state A category_discoverability::STATE_* constant.
     * @return void
     */
    private function set_category_state(int $categoryid, int $state): void {
        $current = $GLOBALS['USER'];
        $this->setAdminUser();
        \local_unlistedcourses\category_discoverability::set_state($categoryid, $state, (int) get_admin()->id);
        $this->setUser($current);
        \local_unlistedcourses\category_discoverability::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
    }

    /**
     * A visitor who asks for the showcase of a public category is forwarded to its public page.
     *
     * The listed and the unlisted category beside it are the controls that the forward is a
     * decision about the state and not about anonymity: all three are asked in one run, by one
     * visitor, and only the public one is forwarded. A missing id and the top-level
     * pseudo-category answer null too, without raising - the parameter came from a visitor.
     *
     * @return void
     */
    public function test_a_visitor_is_forwarded_only_for_a_public_category(): void {
        global $DB;

        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $public = (int) $generator->create_category()->id;
        $listed = (int) $generator->create_category()->id;
        $unlisted = (int) $generator->create_category()->id;
        $this->set_category_state($public, \local_unlistedcourses\category_discoverability::STATE_PUBLIC);
        $this->set_category_state($unlisted, \local_unlistedcourses\category_discoverability::STATE_UNLISTED);
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course_categories}') + 1000;

        $this->setUser(null);
        \local_unlistedcourses\category_discoverability::reset_caches();

        $target = redirector::category_page_target($public);
        $this->assertNotNull($target, 'Control: the public category is forwarded.');
        $this->assertSame(links::category_page($public)->out(false), $target->out(false));

        $this->assertNull(redirector::category_page_target($listed), 'A listed category keeps core\'s wall.');
        $this->assertNull(redirector::category_page_target($unlisted), 'So does an unlisted one.');
        $this->assertNull(redirector::category_page_target($missing), 'And an id that is no category\'s.');
        $this->assertNull(redirector::category_page_target(0), 'The top level has no public page.');
    }

    /**
     * The forward carries the showcase parameters of the request, so a shared address keeps them.
     *
     * @return void
     */
    public function test_the_forward_carries_the_showcase_parameters(): void {
        $this->resetAfterTest();
        $public = (int) self::getDataGenerator()->create_category()->id;
        $this->set_category_state($public, \local_unlistedcourses\category_discoverability::STATE_PUBLIC);

        $this->setUser(null);
        \local_unlistedcourses\category_discoverability::reset_caches();

        $bare = redirector::category_page_target($public);
        $this->assertNotNull($bare, 'Control: the category is forwarded at all.');
        $this->assertStringNotContainsString('q=x', $bare->out(false));

        $carried = redirector::category_page_target($public, ['q' => 'x']);
        $this->assertNotNull($carried);
        $this->assertStringContainsString('q=x', $carried->out(false));
        $this->assertSame(links::category_page($public, ['q' => 'x'])->out(false), $carried->out(false));
    }

    /**
     * Nobody who is logged in is forwarded - the guest account included: it lands on the showcase.
     *
     * The same visitor, the same category, in the same run is the control: without it these
     * assertions would pass against a category that was never public in the first place.
     *
     * @return void
     */
    public function test_nobody_logged_in_is_forwarded(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $public = (int) $generator->create_category()->id;
        $this->set_category_state($public, \local_unlistedcourses\category_discoverability::STATE_PUBLIC);

        $this->setUser(null);
        \local_unlistedcourses\category_discoverability::reset_caches();
        $this->assertNotNull(redirector::category_page_target($public), 'Control: a visitor IS forwarded.');

        $this->setUser($generator->create_user());
        $this->assertNull(redirector::category_page_target($public), 'A logged-in person keeps the showcase.');

        $this->setGuestUser();
        $this->assertNull(redirector::category_page_target($public), 'And the guest account is logged in to core.');
    }

    /**
     * With the public surface switched off nobody is forwarded, whatever a category's state says.
     *
     * @return void
     */
    public function test_nobody_is_forwarded_while_the_public_surface_is_switched_off(): void {
        $this->resetAfterTest();
        $public = (int) self::getDataGenerator()->create_category()->id;
        $this->set_category_state($public, \local_unlistedcourses\category_discoverability::STATE_PUBLIC);

        $this->setUser(null);
        \local_unlistedcourses\category_discoverability::reset_caches();
        $this->assertNotNull(redirector::category_page_target($public), 'Control: the surface is open.');

        set_config(
            \theme_dimensions\local\category\publicaccess::SETTING_ENABLED,
            '0',
            'theme_dimensions'
        );
        $this->assertNull(redirector::category_page_target($public));
    }

    /**
     * Three courses: listed (LISTED1), unlisted (UNLISTED1) and public (PUBLIC1), the last two marked as the admin.
     *
     * @return array [listed, unlisted, public] course records.
     */
    private function three_courses(): array {
        $generator = $this->getDataGenerator();
        $listed = $generator->create_course(['shortname' => 'LISTED1']);
        $unlisted = $generator->create_course(['shortname' => 'UNLISTED1']);
        $public = $generator->create_course(['shortname' => 'PUBLIC1']);
        $current = $GLOBALS['USER'];
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $unlisted->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED
        );
        \local_unlistedcourses\discoverability::set_state(
            (int) $public->id,
            \local_unlistedcourses\discoverability::STATE_PUBLIC
        );
        $this->setUser($current);
        $this->forget();
        return [$listed, $unlisted, $public];
    }

    /**
     * The guest is ghosted off an unlisted course address, by id and by shortname, and off a missing one.
     *
     * The controls are the listed and the public course, by id and by shortname, which the guest still reaches.
     *
     * @return void
     */
    public function test_a_course_address_ghosts_the_guest(): void {
        global $DB;
        $this->resetAfterTest();
        [$listed, $unlisted, $public] = $this->three_courses();
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 100;

        $this->setGuestUser();
        $this->forget();
        foreach ([redirector::SCRIPT_INFO, redirector::SCRIPT_ENROL] as $script) {
            $this->assertTrue(redirector::is_address_ghosted((int) $unlisted->id, null, $script), "{$script}: by id.");
            $this->assertTrue(redirector::is_address_ghosted($missing, null, $script), "{$script}: a missing id.");
            $this->assertFalse(redirector::is_address_ghosted((int) $listed->id, null, $script), "{$script}: control, listed.");
            $this->assertFalse(redirector::is_address_ghosted((int) $public->id, null, $script), "{$script}: control, public.");
        }
        $this->assertTrue(redirector::is_shortname_ghosted('UNLISTED1', null, redirector::SCRIPT_INFO), 'By shortname.');
        $this->assertTrue(redirector::is_shortname_ghosted('NOSUCHCOURSE', null, redirector::SCRIPT_INFO), 'An unknown one.');
        $this->assertFalse(redirector::is_shortname_ghosted('LISTED1', null, redirector::SCRIPT_INFO), 'Control: listed.');
        $this->assertFalse(redirector::is_shortname_ghosted('PUBLIC1', null, redirector::SCRIPT_INFO), 'Control: public.');
    }

    /**
     * A visitor is ghosted off a course address exactly where core shows them the page instead of the login page.
     *
     * /enrol/index.php always sends a visitor to the login page; /course/info.php only under forcelogin without
     * autologinguests. The refusals: info.php with forcelogin off (unlisted, missing id, unknown shortname) and info.php
     * under forcelogin with autologinguests. The controls: the listed and the public course not ghosted in each
     * setting (under forcelogin and autologinguests the core half is asked as the guest core will log in, so a listed
     * course stays reachable), enrol/index.php never ghosting the visitor, and info.php under forcelogin alone not
     * ghosting them.
     *
     * @return void
     */
    public function test_a_visitor_is_ghosted_off_a_course_address_where_core_shows_them_the_page(): void {
        global $DB;
        $this->resetAfterTest();
        [$listed, $unlisted, $public] = $this->three_courses();
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 100;
        $info = redirector::SCRIPT_INFO;
        $enrol = redirector::SCRIPT_ENROL;

        $this->setUser(null);
        set_config('forcelogin', 0);
        set_config('autologinguests', 0);
        $this->forget();
        $this->assertTrue(redirector::is_address_ghosted((int) $unlisted->id, null, $info), 'forcelogin off: unlisted.');
        $this->assertTrue(redirector::is_address_ghosted($missing, null, $info), 'forcelogin off: a missing id.');
        $this->assertTrue(redirector::is_shortname_ghosted('NOSUCHCOURSE', null, $info), 'forcelogin off: unknown name.');
        $this->assertFalse(redirector::is_address_ghosted((int) $listed->id, null, $info), 'Control: listed.');
        $this->assertFalse(redirector::is_address_ghosted((int) $public->id, null, $info), 'Control: public.');
        $this->assertFalse(redirector::is_address_ghosted((int) $unlisted->id, null, $enrol), 'Control: enrol/index.php logs in.');
        $this->assertFalse(redirector::is_address_ghosted($missing, null, $enrol), 'Control: enrol/index.php, missing.');

        set_config('forcelogin', 1);
        $this->forget();
        $this->assertFalse(redirector::is_address_ghosted((int) $unlisted->id, null, $info), 'Control: forcelogin logs in.');
        $this->assertFalse(redirector::is_address_ghosted($missing, null, $info), 'Control: forcelogin, missing.');

        set_config('autologinguests', 1);
        $this->forget();
        $this->assertTrue(redirector::is_address_ghosted((int) $unlisted->id, null, $info), 'autologinguests: unlisted.');
        $this->assertTrue(redirector::is_address_ghosted($missing, null, $info), 'autologinguests: a missing id.');
        $this->assertFalse(redirector::is_address_ghosted((int) $listed->id, null, $info), 'Control: listed, asked as the guest.');
        $this->assertFalse(redirector::is_address_ghosted((int) $public->id, null, $info), 'Control: public.');
        $this->assertFalse(redirector::is_address_ghosted((int) $unlisted->id, null, $enrol), 'Control: enrol/index.php.');
    }

    /**
     * The course an address names is read as core reads it: on info.php a truthy raw name wins and id is ignored.
     *
     * @return void
     */
    public function test_the_addressed_course_is_read_as_core_reads_it(): void {
        $info = redirector::SCRIPT_INFO;
        $enrol = redirector::SCRIPT_ENROL;
        $this->assertSame(['shortname' => 'X1'], redirector::addressed_course($info, 1, 'X1'), 'The name wins over id 1.');
        $this->assertSame(['shortname' => 'X1'], redirector::addressed_course($info, 5, 'X1'), 'And over any id.');
        $this->assertSame(['shortname' => 'X1'], redirector::addressed_course($info, 0, 'X1'));
        $this->assertSame(['id' => 5], redirector::addressed_course($info, 5, ''), 'Without a name, the id.');
        $this->assertSame(['id' => 5], redirector::addressed_course($info, 5, '0'), 'A name of 0 is no name to core.');
        $this->assertSame(['id' => 5], redirector::addressed_course($enrol, 5, 'X1'), 'enrol/index.php reads no name.');
        $this->assertNull(redirector::addressed_course($enrol, 0, 'X1'));
        $this->assertNull(redirector::addressed_course($info, 0, ''));
        $this->assertNull(redirector::addressed_course('/course/view.php', 5, 'X1'), 'No other script.');
    }

    /**
     * A logged-in outsider asking info.php with a listed or the site's id and an unlisted name is ghosted.
     *
     * The refusals are the three shapes a name smuggled past an id took: id=1 (the site, never ghosted) with an unlisted
     * name, a listed id with an unlisted name, id=1 with a name no course has. The controls: the listed id alone and the
     * listed name alone are not ghosted, and enrol/index.php ignores a name.
     *
     * @return void
     */
    public function test_a_course_address_request_judges_the_name_over_the_id(): void {
        $this->resetAfterTest();
        [$listed] = $this->three_courses();
        $info = redirector::SCRIPT_INFO;
        $site = (int) SITEID;

        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();
        $this->assertTrue(redirector::is_request_ghosted($info, $site, 'UNLISTED1'), 'id=1&name=unlisted.');
        $this->assertTrue(redirector::is_request_ghosted($info, (int) $listed->id, 'UNLISTED1'), 'id=listed&name=unlisted.');
        $this->assertTrue(redirector::is_request_ghosted($info, $site, 'NOSUCHCOURSE'), 'id=1&name=missing.');
        $this->assertFalse(redirector::is_request_ghosted($info, (int) $listed->id, ''), 'Control: ?id=listed.');
        $this->assertFalse(redirector::is_request_ghosted($info, 0, 'LISTED1'), 'Control: ?name=listed.');
        $this->assertFalse(
            redirector::is_request_ghosted(redirector::SCRIPT_ENROL, (int) $listed->id, 'UNLISTED1'),
            'Control: enrol/index.php reads the id alone.'
        );
    }

    /**
     * The script is compared in one spelling: lower case, repeated slashes collapsed.
     *
     * @return void
     */
    public function test_the_script_is_normalised(): void {
        $this->assertSame(redirector::SCRIPT_INFO, redirector::script('/Course//INFO.php'));
        $this->assertSame(redirector::SCRIPT_ENROL, redirector::script('//enrol///index.php'));
        $this->assertSame(redirector::SCRIPT_CATEGORY, redirector::script('/course/index.php'), 'Control: already normal.');
        $this->assertSame('', redirector::script(''));
    }

    /**
     * Two courses for the view.php tests: LISTED (shortname VLIST, idnumber ILIST) and UNLISTED (VUNL, IUNL).
     *
     * @return array [listed, unlisted] course records.
     */
    private function view_courses(): array {
        $generator = $this->getDataGenerator();
        $listed = $generator->create_course(['shortname' => 'VLIST', 'idnumber' => 'ILIST']);
        $unlisted = $generator->create_course(['shortname' => 'VUNL', 'idnumber' => 'IUNL']);
        $current = $GLOBALS['USER'];
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $unlisted->id,
            \local_unlistedcourses\discoverability::STATE_UNLISTED
        );
        $this->setUser($current);
        $this->forget();
        return [$listed, $unlisted];
    }

    /**
     * A missing id, shortname or idnumber answers a logged-in user as an unlisted course does, and a visitor core
     * sends to the login page with the login page, as an existing course does.
     *
     * The control: the listed course answers null for the student, so the visitor's answer comes from the visitor branch.
     *
     * Guards view_answer()'s missing-means-ghost and visitor-means-login branches.
     *
     * @return void
     */
    public function test_a_missing_course_answers_view_php_as_an_unlisted_one_does(): void {
        $this->resetAfterTest();
        [$listed, $unlisted] = $this->view_courses();
        $ghost = redirector::ANSWER_GHOST;
        $login = redirector::ANSWER_LOGIN;

        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();
        $this->assertSame($ghost, redirector::view_answer(987654, '', ''), 'Missing id.');
        $this->assertSame($ghost, redirector::view_answer(0, 'NOSUCHCOURSE', ''), 'Missing shortname.');
        $this->assertSame($ghost, redirector::view_answer(0, '', 'NOSUCH'), 'Missing idnumber.');
        $this->assertSame($ghost, redirector::view_answer((int) $unlisted->id, '', ''), 'The unlisted one answers the same.');
        $this->assertNull(redirector::view_answer((int) $listed->id, '', ''), 'Control: the listed course.');
        $this->assertNull(redirector::view_answer(0, '', ''), 'Nothing named: core throws unspecifycourseid.');

        set_config('autologinguests', 0);
        set_config('forcelogin', 0);
        $this->setUser(null);
        $this->forget();
        $this->assertSame($login, redirector::view_answer(987654, '', ''), 'Visitor, missing id.');
        $this->assertSame($login, redirector::view_answer(0, 'NOSUCHCOURSE', ''), 'Visitor, missing shortname.');
        $this->assertSame($login, redirector::view_answer(0, '', 'NOSUCH'), 'Visitor, missing idnumber.');
        $this->assertSame($login, redirector::view_answer((int) $unlisted->id, '', ''), 'Visitor, the unlisted one.');
        $this->assertSame($login, redirector::view_answer(0, 'VUNL', ''), 'Visitor, the unlisted one by shortname.');
        $this->assertSame($login, redirector::view_answer((int) $listed->id, '', ''), 'Visitor, the listed one.');
    }

    /**
     * A visitor core sends to the login page gets it before the course is read: core's view.php reads `sectionid` with
     * MUST_EXIST before require_login(), so handing an existing course to core answered a data error for a section
     * that is not the course's, and the login page for a missing course.
     *
     * The answer reads no row, so nothing about the course or a section can change it; the control is the logged-in
     * reader, whose answer needs the row.
     *
     * Guards view_answer()'s visitor branch, before the lookup.
     *
     * @return void
     */
    public function test_a_visitor_sent_to_the_login_page_gets_it_before_any_lookup(): void {
        global $DB;
        $this->resetAfterTest();
        [$listed, $unlisted] = $this->view_courses();
        $login = redirector::ANSWER_LOGIN;

        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();
        $reads = $DB->perf_get_reads();
        $this->assertNull(redirector::view_answer((int) $listed->id, '', ''), 'Control: the student reads the row.');
        $this->assertGreaterThan($reads, $DB->perf_get_reads(), 'Control: a logged-in reader is answered from the row.');

        $addresses = [
            [(int) $listed->id, '', ''],
            [(int) $unlisted->id, '', ''],
            [987654, '', ''],
            [0, 'VUNL', ''],
            [0, 'NOSUCHCOURSE', ''],
            [0, '', 'IUNL'],
        ];
        set_config('autologinguests', 0);
        foreach ([0, 1] as $forcelogin) {
            set_config('forcelogin', $forcelogin);
            $this->setUser(null);
            $this->forget();
            $reads = $DB->perf_get_reads();
            foreach ($addresses as [$id, $name, $idnumber]) {
                $this->assertSame(
                    $login,
                    redirector::view_answer($id, $name, $idnumber),
                    "forcelogin {$forcelogin}: id {$id}, name '{$name}', idnumber '{$idnumber}'."
                );
            }
            $this->assertSame($reads, $DB->perf_get_reads(), "forcelogin {$forcelogin}: no statement before the login page.");
        }
    }

    /**
     * The theme answers a visitor with the login page itself on the two scripts that read the address before core's
     * login page, view.php and info.php, wherever core would send that visitor there; never on the scripts that send
     * the visitor first, nor for anybody logged in.
     *
     * Guards visitor_login_first()'s list of scripts and its visitor rule.
     *
     * @return void
     */
    public function test_the_visitor_meets_the_login_page_before_view_php_and_info_php_read_the_address(): void {
        global $CFG;
        $this->resetAfterTest();
        $view = redirector::SCRIPT_VIEW;
        $info = redirector::SCRIPT_INFO;

        set_config('autologinguests', 0);
        set_config('forcelogin', 1);
        $this->setUser(null);
        $this->assertTrue(redirector::visitor_login_first($view), 'forcelogin: view.php.');
        $this->assertTrue(redirector::visitor_login_first($info), 'forcelogin: info.php.');
        $this->assertTrue(redirector::visitor_login_first(redirector::SCRIPT_SECTION), 'forcelogin: section.php.');
        $this->assertFalse(redirector::visitor_login_first(redirector::SCRIPT_ENROL), 'enrol/index.php sends them first.');
        $this->assertFalse(redirector::visitor_login_first(redirector::SCRIPT_CATEGORY), 'course/index.php logs in first.');
        $this->assertFalse(redirector::visitor_login_first(''), 'No script of the theme\'s.');

        set_config('forcelogin', 0);
        $this->assertTrue(redirector::visitor_login_first($view), 'No forcelogin: view.php still sends them.');
        $this->assertFalse(redirector::visitor_login_first($info), 'No forcelogin: info.php shows them the page.');
        $this->assertTrue(redirector::visitor_login_first(redirector::SCRIPT_SECTION), 'No forcelogin: section.php sends them.');

        set_config('forcelogin', 1);
        set_config('autologinguests', 1);
        $this->assertNotEmpty($CFG->siteguest, 'Precondition: the site has a guest account.');
        $this->assertFalse(redirector::visitor_login_first($view), 'autologinguests: read as the guest.');
        $this->assertFalse(redirector::visitor_login_first($info), 'autologinguests: info.php too.');

        set_config('autologinguests', 0);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(redirector::visitor_login_first($view), 'Logged in: view.php is decided from the row.');
        $this->assertFalse(redirector::visitor_login_first($info), 'Logged in: info.php too.');
        $this->setGuestUser();
        $this->assertFalse(redirector::visitor_login_first($info), 'The guest account is logged in.');
    }

    /**
     * course/section.php answers as course/view.php does: a missing section and a section of a course withheld from the
     * reader get the ghost page, for an account, the guest account and a visitor read as the guest; a visitor core
     * sends to the login page gets it before any row is read.
     *
     * The controls: a section of the listed course, and a section of the site course, are core's.
     *
     * Guards section_answer()'s branches and its share of the visitor rule.
     *
     * @return void
     */
    public function test_a_section_address_answers_as_a_course_address_does(): void {
        global $DB, $CFG;
        $this->resetAfterTest();
        [$listed, $unlisted] = $this->view_courses();
        $ghost = redirector::ANSWER_GHOST;
        $section = fn(\stdClass $course): int => (int) $DB->get_field(
            'course_sections',
            'id',
            ['course' => $course->id, 'section' => 0],
            MUST_EXIST
        );
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course_sections}') + 1000;
        $site = (int) $DB->get_field('course_sections', 'id', ['course' => SITEID, 'section' => 1]);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();
        $this->assertSame($ghost, redirector::section_answer($missing), 'Student, missing section.');
        $this->assertSame($ghost, redirector::section_answer($section($unlisted)), 'Student, a section of the unlisted course.');
        $this->assertNull(redirector::section_answer($section($listed)), 'Control: a section of the listed course.');
        if ($site) {
            $this->assertNull(redirector::section_answer($site), 'Control: the site course is core\'s.');
        }
        $this->assertNull(redirector::section_answer(0), 'Nothing named: core refuses it.');
        $this->assertNull(redirector::section_answer($missing, 'no_such_predicate_class'), 'Fails open.');

        $this->setGuestUser();
        $this->forget();
        $this->assertSame($ghost, redirector::section_answer($missing), 'Guest, missing section.');
        $this->assertSame($ghost, redirector::section_answer($section($unlisted)), 'Guest, unlisted.');

        set_config('autologinguests', 1);
        // Without forcelogin, where only section.php's own rule reads the visitor as the guest.
        set_config('forcelogin', 0);
        $this->assertNotEmpty($CFG->siteguest, 'Precondition: the site has a guest account.');
        $this->setUser(null);
        $this->forget();
        $this->assertSame($ghost, redirector::section_answer($section($unlisted)), 'A visitor read as the guest, unlisted.');
        // A visitor read as themselves holds the not-logged-in role, here one that may list no course; the guest holds the
        // guest role, which may: so only a reader taken for the guest leaves the listed course to core.
        set_config('notloggedinroleid', create_role('No course list', 'dimnolistsection', ''));
        accesslib_clear_all_caches_for_unit_testing();
        $this->forget();
        $this->assertNull(redirector::section_answer($section($listed)), 'Control: read as the guest, the listed course.');
        // The guest is enrolled in a course of a category nobody may list: only the enrolled reader is let through.
        $generator = $this->getDataGenerator();
        $closed = $generator->create_category();
        $incategory = $generator->create_course(['category' => $closed->id]);
        $generator->enrol_user((int) $CFG->siteguest, $incategory->id, 'student');
        assign_capability(
            'moodle/category:viewcourselist',
            CAP_PROHIBIT,
            (int) $CFG->defaultuserroleid,
            \core\context\coursecat::instance((int) $closed->id)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->forget();
        $this->assertNull(redirector::section_answer($section($incategory)), 'Control: read as the guest, who is enrolled.');

        $ids = [$missing, $section($listed), $section($unlisted)];
        set_config('autologinguests', 0);
        foreach ([0, 1] as $forcelogin) {
            set_config('forcelogin', $forcelogin);
            $this->forget();
            $reads = $DB->perf_get_reads();
            foreach ($ids as $id) {
                $this->assertSame(redirector::ANSWER_LOGIN, redirector::section_answer($id), "forcelogin {$forcelogin}: {$id}.");
            }
            $this->assertSame($reads, $DB->perf_get_reads(), "forcelogin {$forcelogin}: no statement before the login page.");
        }
    }

    /**
     * The parameters are read in core's order: name, then idnumber, then id, each by truthiness.
     *
     * Each pair is a listed and an unlisted course for a student outside both, so the answer says which parameter
     * decided; a name of '0' is no name.
     *
     * Guards view_answer()'s order.
     *
     * @return void
     */
    public function test_view_php_reads_name_then_idnumber_then_id(): void {
        $this->resetAfterTest();
        [$listed, $unlisted] = $this->view_courses();
        $ghost = redirector::ANSWER_GHOST;
        $l = (int) $listed->id;
        $u = (int) $unlisted->id;

        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();
        $this->assertNull(redirector::view_answer($u, 'VLIST', 'IUNL'), 'The name wins over idnumber and id.');
        $this->assertSame($ghost, redirector::view_answer($l, 'VUNL', 'ILIST'), 'The name wins, unlisted.');
        $this->assertSame($ghost, redirector::view_answer($l, '', 'IUNL'), 'The idnumber wins over the id.');
        $this->assertNull(redirector::view_answer($u, '', 'ILIST'), 'The idnumber wins over the id, listed.');
        $this->assertSame($ghost, redirector::view_answer($l, 'NOSUCHCOURSE', ''), 'A name matching nothing is still the name.');
        $this->assertSame($ghost, redirector::view_answer($l, '0', 'IUNL'), 'A name of 0 is no name: the idnumber decides.');
        $this->assertNull(redirector::view_answer($l, '0', ''), 'Control: and then the id.');
        $this->assertSame($ghost, redirector::view_answer($u, '0', '0'), 'Idnumber 0 is none either: the id.');
    }

    /**
     * An unlisted course answers ghost to a student outside it; the enrolled student and the admin get core's page.
     *
     * Guards view_answer()'s withheld check.
     *
     * @return void
     */
    public function test_an_unlisted_course_is_ghosted_off_view_php_for_those_outside_it(): void {
        $this->resetAfterTest();
        [$listed, $unlisted] = $this->view_courses();
        $generator = $this->getDataGenerator();
        $outsider = $generator->create_user();
        $member = $generator->create_user();
        $generator->enrol_user($member->id, $unlisted->id, 'student');
        $id = (int) $unlisted->id;

        $this->setUser($outsider);
        $this->forget();
        $this->assertSame(redirector::ANSWER_GHOST, redirector::view_answer($id, '', ''));
        $this->assertSame(redirector::ANSWER_GHOST, redirector::view_answer(0, '', 'IUNL'));
        $this->assertSame(redirector::ANSWER_GHOST, redirector::view_answer(0, 'VUNL', ''));
        $this->assertNull(redirector::view_answer((int) $listed->id, '', ''), 'Control: a listed course.');

        $this->setUser($member);
        $this->forget();
        $this->assertNull(redirector::view_answer($id, '', ''), 'Control: the enrolled student.');

        $this->setAdminUser();
        $this->forget();
        $this->assertNull(redirector::view_answer($id, '', ''), 'Control: the admin.');
        $this->assertNull(redirector::view_answer(0, 'VUNL', ''), 'Control: the admin, by shortname.');
    }

    /**
     * The guest account, and a visitor core logs in as the guest, are ghosted off a missing and an unlisted course.
     *
     * The visitor is read as the guest with forcelogin off as well as on: the not-logged-in role is one that may list no
     * course, so a reader taken for the visitor would ghost the listed course the guest may read. The controls: the
     * listed course for each of them, and the same visitor with autologinguests off,
     * who gets the login page.
     *
     * Guards core_reader()'s view.php rule and login_answers()'s view.php line.
     *
     * @return void
     */
    public function test_the_guest_and_an_auto_guest_visitor_are_ghosted_off_view_php(): void {
        global $CFG;
        $this->resetAfterTest();
        [$listed, $unlisted] = $this->view_courses();
        $generator = $this->getDataGenerator();
        $closed = $generator->create_category();
        $incategory = $generator->create_course(['category' => $closed->id]);
        $generator->enrol_user((int) $CFG->siteguest, $incategory->id, 'student');
        assign_capability(
            'moodle/category:viewcourselist',
            CAP_PROHIBIT,
            (int) $CFG->defaultuserroleid,
            \core\context\coursecat::instance((int) $closed->id)->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $ghost = redirector::ANSWER_GHOST;

        $this->setGuestUser();
        $this->forget();
        $this->assertSame($ghost, redirector::view_answer(987654, '', ''), 'Guest, missing.');
        $this->assertSame($ghost, redirector::view_answer((int) $unlisted->id, '', ''), 'Guest, unlisted.');
        $this->assertNull(redirector::view_answer((int) $listed->id, '', ''), 'Control: guest, listed.');

        set_config('autologinguests', 1);
        // A visitor read as themselves holds the not-logged-in role, here one that may list no course; the guest holds the
        // guest role, which may. So only a reader taken for the guest answers the listed courses below.
        set_config('notloggedinroleid', create_role('No course list', 'dimnolist', ''));
        accesslib_clear_all_caches_for_unit_testing();
        foreach ([0, 1] as $forcelogin) {
            set_config('forcelogin', $forcelogin);
            $this->setUser(null);
            $this->forget();
            $this->assertSame($ghost, redirector::view_answer(987654, '', ''), "forcelogin {$forcelogin}: missing.");
            $this->assertSame($ghost, redirector::view_answer(0, 'VUNL', ''), "forcelogin {$forcelogin}: unlisted.");
            $this->assertNull(redirector::view_answer((int) $listed->id, '', ''), "Control: listed, forcelogin {$forcelogin}.");
            $this->assertNull(
                redirector::view_answer((int) $incategory->id, '', ''),
                "Control: read as the guest, who is enrolled, forcelogin {$forcelogin}."
            );
        }

        set_config('autologinguests', 0);
        $this->forget();
        $this->assertSame(redirector::ANSWER_LOGIN, redirector::view_answer(987654, '', ''), 'Control: no auto guest, login.');
        $this->assertSame(
            redirector::ANSWER_LOGIN,
            redirector::view_answer((int) $unlisted->id, '', ''),
            'No auto guest: the login page for the unlisted one too.'
        );
    }

    /**
     * Two courses sharing an idnumber count as missing, as core's MUST_EXIST fails on them.
     *
     * The control is the same idnumber on one course, which answers null for a student.
     *
     * Guards view_answer()'s "more than one row" rule.
     *
     * @return void
     */
    public function test_duplicate_idnumbers_count_as_missing_on_view_php(): void {
        global $DB;
        $this->resetAfterTest();
        [$listed] = $this->view_courses();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();
        $this->assertNull(redirector::view_answer(0, '', 'ILIST'), 'Control: one course holds the idnumber.');

        $second = $this->getDataGenerator()->create_course(['shortname' => 'VDUP']);
        $DB->set_field('course', 'idnumber', 'ILIST', ['id' => $second->id]);
        $this->forget();
        $this->assertSame(redirector::ANSWER_GHOST, redirector::view_answer(0, '', 'ILIST'), 'Two rows: missing.');

        set_config('autologinguests', 0);
        $this->setUser(null);
        $this->forget();
        $this->assertSame(redirector::ANSWER_LOGIN, redirector::view_answer(0, '', 'ILIST'), 'The visitor: missing too.');
        $this->assertSame(
            redirector::ANSWER_LOGIN,
            redirector::view_answer((int) $listed->id, '', ''),
            'The visitor: one course too.'
        );
    }

    /**
     * Without the predicate class nothing is ghosted, and the site course is never ghosted; a visitor core sends to the
     * login page gets it whatever the predicate, as core would send them.
     *
     * The controls: the real predicate ghosts the same missing id, and a missing id next to the site course is ghosted.
     *
     * Guards view_answer()'s fail-open answer; withholds() is what leaves the site course alone.
     *
     * @return void
     */
    public function test_view_php_fails_open_and_leaves_the_site_course_alone(): void {
        $this->resetAfterTest();
        [$listed, $unlisted] = $this->view_courses();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();

        $this->assertSame(redirector::ANSWER_GHOST, redirector::view_answer(987654, '', ''), 'Control: with the predicate.');
        $this->assertNull(redirector::view_answer(987654, '', '', 'no_such_predicate_class'), 'Fails open: missing.');
        $this->assertNull(redirector::view_answer((int) $unlisted->id, '', '', 'no_such_predicate_class'), 'Fails open: unlisted.');
        $this->setUser(null);
        set_config('autologinguests', 0);
        $this->assertSame(
            redirector::ANSWER_LOGIN,
            redirector::view_answer(987654, '', '', 'no_such_predicate_class'),
            'The visitor gets core\'s login page before the predicate is asked.'
        );

        $this->setUser($this->getDataGenerator()->create_user());
        $this->forget();
        $this->assertNull(redirector::view_answer((int) SITEID, '', ''), 'The site course is core\'s.');
        $this->assertNull(redirector::view_answer(0, '', '', null), 'Control: nothing named.');
    }

    /**
     * What the check costs a logged-in enrolled student on a listed course: the statements it adds.
     *
     * The bound is the measured count with some room; the predicate is memoised per course and the lookup is one row set.
     *
     * @return void
     */
    public function test_view_php_adds_a_few_statements_to_an_enrolled_students_request(): void {
        global $DB;
        $this->resetAfterTest();
        [$listed] = $this->view_courses();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $listed->id, 'student');
        $this->setUser($student);
        $this->forget();
        // Warm what any request has read before the hook runs: the user's access data.
        has_capability('moodle/course:view', \core\context\course::instance((int) $listed->id));

        $before = $DB->perf_get_reads();
        $this->assertNull(redirector::view_answer((int) $listed->id, '', ''));
        $added = $DB->perf_get_reads() - $before;
        fwrite(STDERR, "\nview_answer statements for an enrolled student: {$added}\n");
        $this->assertLessThanOrEqual(8, $added);
    }
}
