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
 * Theme Dimensions - Tests for the course notice's decisions
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\coursenotice;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\landing\links;
use theme_dimensions\local\landingfields;

/**
 * Tests for the course notice's decisions: every Boost Union hint, the promotion section and the page gate.
 *
 * Each hint is tested the way a guard is tested: the case that shows it, then the same case
 * with one condition broken (the setting off, the capability missing, the condition false), so that
 * an absence is never proved by a notice that was not built at all. Minting is asserted by the rows
 * in core's shortlink table, never by the notice alone.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(builder::class)]
#[CoversClass(notice::class)]
final class builder_test extends \advanced_testcase {
    /**
     * Start every test with Boost Union's hints off, a configured router and empty request memos.
     *
     * Boost Union ships every hint off, so a test switches on exactly the one it is about.
     * local_unlistedcourses memoises per course id in statics that PHPUnit does not reset, and the
     * sequences are restored between tests, so its memos are reset here.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/theme/boost_union/lib.php');
        $this->resetAfterTest();
        $this->set_router(true);
        // The site admits the guest account, or the guest entry is withdrawn (guestaccess::available()).
        set_config('autologinguests', 1);
        $settings = [
            'showhintcoursehidden',
            'showhintforumnotifications',
            'showhintcourseselfenrol',
            'showhintcourseguestenrol',
            'showhintcourseguestaccess',
            'showswitchedroleincourse',
        ];
        foreach ($settings as $name) {
            set_config($name, THEME_BOOST_UNION_SETTING_SELECT_NO, builder::BU);
        }
        $this->reset_discoverability();
    }

    /**
     * Leave no router built under this test's setting behind.
     *
     * @return void
     */
    protected function tearDown(): void {
        \core\di::reset_container();
        parent::tearDown();
    }

    /**
     * Declare the site's router configured or not.
     *
     * @param bool $configured Whether it is.
     * @return void
     */
    private function set_router(bool $configured): void {
        global $CFG;
        $CFG->routerconfigured = $configured;
        \core\di::reset_container();
    }

    /**
     * Reset local_unlistedcourses' request memos.
     *
     * @return void
     */
    private function reset_discoverability(): void {
        \local_unlistedcourses\discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
        \local_unlistedcourses\category_discoverability::reset_caches();
    }

    /**
     * Set a course's own discoverability state, as the administrator, and forget the memos.
     *
     * @param \stdClass $course The course.
     * @param int $state One of local_unlistedcourses' discoverability::STATE_* values.
     * @return void
     */
    private function set_course_state(\stdClass $course, int $state): void {
        global $USER;
        $userid = $USER->id;
        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state((int) $course->id, $state);
        $this->setUser($userid);
        $this->reset_discoverability();
    }

    /**
     * Unlist a category, as the administrator, and forget the memos.
     *
     * @param \core_course_category $category The category.
     * @return void
     */
    private function unlist_category(\core_course_category $category): void {
        global $USER;
        $userid = $USER->id;
        $this->setAdminUser();
        \local_unlistedcourses\category_discoverability::set_state(
            (int) $category->id,
            \local_unlistedcourses\category_discoverability::STATE_UNLISTED
        );
        $this->setUser($userid);
        $this->reset_discoverability();
    }

    /**
     * A course, optionally opted into a landing page model with a modality.
     *
     * @param int $model The page model (0 = none).
     * @param array $options Extra options for the course generator.
     * @param int $modality The modality (0 = none).
     * @return \stdClass The course record.
     */
    private function course(int $model = 0, array $options = [], int $modality = 0): \stdClass {
        \core_course\customfield\course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();

        // Saved as the administrator: instance_form_save() drops the fields the current user may not
        // edit. Every test sets the user it needs afterwards.
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course($options);
        if ($model) {
            $data = (object) ['id' => $course->id, 'customfield_' . landingfields::SHORTNAME_MODEL => $model];
            if ($modality) {
                $data->{'customfield_' . landingfields::SHORTNAME_MODALITY} = $modality;
            }
            \core_course\customfield\course_handler::create()->instance_form_save($data);
        }
        return get_course($course->id);
    }

    /**
     * A user enrolled in the course with a role.
     *
     * @param \stdClass $course The course.
     * @param string $role The role's shortname.
     * @return \stdClass The user.
     */
    private function member(\stdClass $course, string $role): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $role);
        return $user;
    }

    /**
     * A page of the course: its course page, or an activity's page with that activity's cm.
     *
     * @param \stdClass $course The course.
     * @param string $script The page's script.
     * @param \cm_info|null $cm The activity, for an activity page.
     * @return \moodle_page The page.
     */
    private function page(\stdClass $course, string $script = '/course/view.php', ?\cm_info $cm = null): \moodle_page {
        $page = new \moodle_page();
        if ($cm) {
            $page->set_context(\core\context\module::instance($cm->id));
            $page->set_course($course);
            $page->set_cm($cm, $course);
            $page->set_url($script, ['id' => $cm->id]);
        } else {
            $page->set_context(\core\context\course::instance($course->id));
            $page->set_course($course);
            $page->set_url($script, ['id' => $course->id]);
        }
        return $page;
    }

    /**
     * Build the notice of a page.
     *
     * @param \moodle_page $page The page.
     * @return notice|null The notice.
     */
    private function build(\moodle_page $page): ?notice {
        global $PAGE;
        return builder::build($page, $PAGE->get_renderer('core'));
    }

    /**
     * The landing page's short codes of a course, both types.
     *
     * @param \stdClass $course The course.
     * @return int How many rows core's shortlink table holds for it.
     */
    private function codes(\stdClass $course): int {
        global $DB;
        return $DB->count_records('shortlink', ['component' => landingfields::COMPONENT, 'identifier' => (string) $course->id]);
    }

    /**
     * Switch the course's guest access instance on, with a password or without one.
     *
     * @param \stdClass $course The course.
     * @param string $password The password; '' for none.
     * @return void
     */
    private function enable_guest(\stdClass $course, string $password = ''): void {
        global $DB;
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'guest']);
        $DB->set_field('enrol', 'password', $password, ['courseid' => $course->id, 'enrol' => 'guest']);
    }

    /**
     * Nothing is said outside a course, even where Boost Union would have spoken.
     *
     * The control is the same switched role inside a course, which does produce the hint.
     *
     * @return void
     */
    public function test_nothing_is_said_outside_a_course(): void {
        global $DB, $SITE;
        set_config('showswitchedroleincourse', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        $course = $this->course();
        $this->setAdminUser();
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);

        role_switch($studentrole, \core\context\course::instance($course->id));
        $notice = $this->build($this->page($course));
        $this->assertNotNull($notice, 'Control: the switched role is said inside a course.');
        $this->assertArrayHasKey(builder::KEY_SWITCHEDROLE, $notice->notes);

        role_switch($studentrole, \core\context\course::instance(SITEID));
        $page = new \moodle_page();
        $page->set_context(\core\context\course::instance(SITEID));
        $page->set_course($SITE);
        $page->set_url('/index.php');
        $this->assertNull($this->build($page));

        $nourl = new \moodle_page();
        $nourl->set_context(\core\context\course::instance($course->id));
        $nourl->set_course($course);
        $this->assertNull($this->build($nourl), 'A page with no url says nothing.');
    }

    /**
     * The course home is the course page, or the single activity's own view page, and nothing else.
     *
     * @return void
     */
    public function test_the_course_home_follows_the_format(): void {
        $topics = $this->course(0, ['format' => 'topics']);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $topics->id]);
        $pagecm = get_fast_modinfo($topics)->get_cm($page->cmid);
        $this->assertTrue(builder::is_course_home($this->page($topics), $topics));
        $this->assertFalse(builder::is_course_home($this->page($topics, '/mod/page/view.php', $pagecm), $topics));

        $single = $this->course(0, ['format' => 'singleactivity', 'activitytype' => 'page']);
        $main = $this->getDataGenerator()->create_module('page', ['course' => $single->id, 'section' => 0]);
        $other = $this->getDataGenerator()->create_module('forum', ['course' => $single->id, 'section' => 0]);
        $second = $this->getDataGenerator()->create_module('page', ['course' => $single->id, 'section' => 0]);
        $modinfo = get_fast_modinfo($single);
        $maincm = $modinfo->get_cm($main->cmid);
        $othercm = $modinfo->get_cm($other->cmid);
        $this->assertSame((int) $main->cmid, (int) course_get_format($single)->get_main_activity()->id, 'Precondition.');

        $this->assertTrue(builder::is_course_home($this->page($single, '/mod/page/view.php', $maincm), $single));
        $this->assertFalse(builder::is_course_home($this->page($single, '/mod/forum/view.php', $othercm), $single));
        $this->assertFalse(
            builder::is_course_home($this->page($single, '/mod/page/view.php', $modinfo->get_cm($second->cmid)), $single),
            'A second activity of the main type, at the same script, is not the main one.'
        );
        $this->assertFalse(
            builder::is_course_home($this->page($single, '/mod/page/other.php', $maincm), $single),
            'The main activity\'s other pages are not the course home.'
        );
        $this->assertFalse(builder::is_course_home($this->page($single), $single), 'A single activity course has no course page.');
    }

    /**
     * The promotion section is drawn on a single activity's page for its editor, and on no other activity's.
     *
     * @return void
     */
    public function test_a_single_activity_course_is_promoted_on_its_activity_page(): void {
        $single = $this->course(landingfields::MODEL_COURSE, ['format' => 'singleactivity', 'activitytype' => 'page']);
        $main = $this->getDataGenerator()->create_module('page', ['course' => $single->id, 'section' => 0]);
        $other = $this->getDataGenerator()->create_module('forum', ['course' => $single->id, 'section' => 0]);
        $modinfo = get_fast_modinfo($single);
        $this->setUser($this->member($single, 'editingteacher'));

        $notice = $this->build($this->page($single, '/mod/page/view.php', $modinfo->get_cm($main->cmid)));
        $this->assertNotNull($notice);
        $this->assertTrue($notice->promote);
        $this->assertArrayHasKey(builder::KEY_LANDING, $notice->links);

        $this->assertNull($this->build($this->page($single, '/mod/forum/view.php', $modinfo->get_cm($other->cmid))));
    }

    /**
     * Only a course editor gets the promotion section, and only on the course home.
     *
     * @return void
     */
    public function test_the_promotion_section_is_for_course_editors_on_the_course_home(): void {
        $course = $this->course(landingfields::MODEL_EVENT, [], landingfields::MODALITY_INPERSON);

        $this->setUser($this->member($course, 'editingteacher'));
        $notice = $this->build($this->page($course));
        $this->assertTrue($notice->promote);
        $this->assertSame(
            ['loginonly', 'landing'],
            array_keys($notice->chips),
            'A course that is not public says so first, then names its landing page.'
        );
        $expected = get_string('coursenotice_chip_landingmodality', landingfields::COMPONENT, (object) [
            'model' => get_string('landingfield_model_event', landingfields::COMPONENT),
            'modality' => \core_text::strtolower(get_string('landingfield_modality_inperson', landingfields::COMPONENT)),
        ]);
        $this->assertSame($expected, $notice->chips[builder::KEY_LANDING]['label']);
        $this->assertSame(links::share((int) $course->id)->out(false), $notice->links[builder::KEY_LANDING]['url']);
        $this->assertArrayHasKey(builder::KEY_LOGINONLY, $notice->notes);
        $this->assertNull($notice->notes[builder::KEY_LOGINONLY]['link'], 'An editing teacher may not publish.');

        $module = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($module->cmid);
        $this->assertNull($this->build($this->page($course, '/mod/page/view.php', $cm)), 'Not away from the course home.');

        foreach (['student', 'teacher'] as $role) {
            $this->setUser($this->member($course, $role));
            $this->assertNull($this->build($this->page($course)), "A $role gets no promotion section.");
        }
    }

    /**
     * The notice mints the codes of a public course for an editor, once, and never for anybody else.
     *
     * The same editor on the same course before it is public is the control that the state decides, not the role.
     *
     * @return void
     */
    public function test_the_notice_mints_for_an_editor_and_never_for_anybody_else(): void {
        $course = $this->course(landingfields::MODEL_COURSE);
        $this->enable_guest($course);
        $this->assertSame(0, $this->codes($course), 'Precondition: nothing minted yet.');

        // Not public: even the editor's visit mints nothing, and the notice spells the pages' own addresses.
        $this->setUser($this->member($course, 'editingteacher'));
        $notice = $this->build($this->page($course));
        $this->assertSame(0, $this->codes($course), 'A course that is not public gets no short address.');
        $this->assertSame(links::page((int) $course->id)->out(false), $notice->links[builder::KEY_LANDING]['url']);
        $this->assertSame(links::guest_page((int) $course->id)->out(false), $notice->links[builder::KEY_GUEST]['url']);
        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_PUBLIC);

        foreach (['student', 'teacher'] as $role) {
            $this->setUser($this->member($course, $role));
            $this->build($this->page($course));
            $this->assertSame(0, $this->codes($course), "A $role's visit mints nothing.");
        }
        $this->setGuestUser();
        $this->build($this->page($course));
        $this->assertSame(0, $this->codes($course), 'The guest account\'s visit mints nothing.');

        $this->setUser($this->member($course, 'editingteacher'));
        $notice = $this->build($this->page($course));
        $this->assertSame(2, $this->codes($course), 'The editor\'s visit minted the landing page\'s code and the guest entry\'s.');
        $this->assertStringContainsString(
            '/p/' . links::existing_code((int) $course->id),
            $notice->links[builder::KEY_LANDING]['url']
        );
        $this->assertStringContainsString(
            '/p/' . links::existing_code((int) $course->id, links::LINKTYPE_GUEST),
            $notice->links[builder::KEY_GUEST]['url']
        );

        $this->build($this->page($course));
        $this->assertSame(2, $this->codes($course), 'A second visit reuses them.');
    }

    /**
     * A course without a landing page model has no promotion section and mints nothing, even for its editor.
     *
     * @return void
     */
    public function test_a_course_without_a_model_is_not_promoted(): void {
        $course = $this->course();
        $this->setUser($this->member($course, 'editingteacher'));
        $this->assertNull($this->build($this->page($course)));
        $this->assertSame(0, $this->codes($course));
    }

    /**
     * The guest entry's row and chip appear only where the course offers passwordless guest access.
     *
     * @return void
     */
    public function test_the_guest_entry_is_offered_only_where_the_course_has_it(): void {
        $course = $this->course(landingfields::MODEL_COURSE);
        $this->setUser($this->member($course, 'editingteacher'));

        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_LANDING, $notice->links, 'Control: the section is drawn.');
        $this->assertArrayNotHasKey(builder::KEY_GUEST, $notice->links, 'Guest access is off by default.');
        $this->assertArrayNotHasKey(builder::KEY_GUEST, $notice->chips);

        $this->enable_guest($course, 'secret');
        $notice = $this->build($this->page($course));
        $this->assertArrayNotHasKey(builder::KEY_GUEST, $notice->links, 'A password closes the entry.');

        $this->enable_guest($course);
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_GUEST, $notice->links);
        $this->assertArrayHasKey(builder::KEY_GUEST, $notice->chips);
        $this->assertArrayHasKey(builder::KEY_GUESTNOTPUBLIC, $notice->notes, 'Not public: logged-in readers only.');
    }

    /**
     * A public course is said to be public, with the link to change it for whoever may publish.
     *
     * @return void
     */
    public function test_a_public_course_is_said_to_be_public(): void {
        $course = $this->course(landingfields::MODEL_COURSE);
        $this->setAdminUser();

        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_LOGINONLY, $notice->chips, 'Control: not public yet.');
        $this->assertArrayNotHasKey(builder::KEY_PUBLIC, $notice->chips);

        \local_unlistedcourses\discoverability::set_state((int) $course->id, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->reset_discoverability();
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_PUBLIC, $notice->chips);
        $this->assertSame(notice::TONE_OK, $notice->chips[builder::KEY_PUBLIC]['tone']);
        $this->assertArrayNotHasKey(builder::KEY_LOGINONLY, $notice->chips);
        $this->assertArrayHasKey(builder::KEY_PUBLIC, $notice->notes);
        $edit = (new \core\url('/course/edit.php', ['id' => $course->id]))->out(false);
        $this->assertSame($edit, $notice->notes[builder::KEY_PUBLIC]['link']['url'], 'The administrator may publish.');
    }

    /**
     * A public course under an unlisted category is said to be withheld, and the category is named.
     *
     * The control is the same course before the category is unlisted, which the notice calls public.
     * The nearest unlisted category is named: a child that is unlisted under an unlisted parent wins.
     *
     * @return void
     */
    public function test_a_public_course_under_an_unlisted_category_says_why_it_is_withheld(): void {
        $parent = $this->getDataGenerator()->create_category(['name' => 'Parent']);
        $child = $this->getDataGenerator()->create_category(['name' => 'Child', 'parent' => $parent->id]);
        $course = $this->course(landingfields::MODEL_COURSE, ['category' => $child->id]);
        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->setAdminUser();

        $notice = $this->build($this->page($course));
        $this->assertSame(['public', 'landing'], array_keys($notice->chips), 'Control: public before the category is unlisted.');
        $this->assertArrayNotHasKey(builder::KEY_UNLISTEDCATEGORY, $notice->notes);

        $this->unlist_category($parent);
        $notice = $this->build($this->page($course));
        $this->assertSame(['publicwithheld', 'unlistedcategory', 'landing'], array_keys($notice->chips));
        $this->assertSame(notice::TONE_WARN, $notice->chips[builder::KEY_PUBLICWITHHELD]['tone']);
        $this->assertArrayNotHasKey(builder::KEY_PUBLIC, $notice->notes);
        $this->assertArrayNotHasKey(builder::KEY_LOGINONLY, $notice->notes, 'The course is not "login only" by its own setting.');
        $this->assertArrayHasKey(builder::KEY_PUBLICWITHHELD, $notice->notes);
        $edit = (new \core\url('/course/edit.php', ['id' => $course->id]))->out(false);
        $this->assertSame($edit, $notice->notes[builder::KEY_PUBLICWITHHELD]['link']['url']);
        $note = $notice->notes[builder::KEY_UNLISTEDCATEGORY];
        $this->assertSame(get_string('coursenotice_unlistedcategorytext', 'theme_dimensions', 'Parent'), $note['text']);
        $url = (new \core\url('/local/unlistedcourses/category.php', ['id' => $parent->id]))->out(false);
        $this->assertSame($url, $note['link']['url'], 'The administrator may change the category state.');

        $this->unlist_category($child);
        $notice = $this->build($this->page($course));
        $this->assertSame(
            get_string('coursenotice_unlistedcategorytext', 'theme_dimensions', 'Child'),
            $notice->notes[builder::KEY_UNLISTEDCATEGORY]['text'],
            'The nearest unlisted category is the one named.'
        );

        $this->setUser($this->member($course, 'editingteacher'));
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_UNLISTEDCATEGORY, $notice->notes);
        $this->assertNull($notice->notes[builder::KEY_UNLISTEDCATEGORY]['link'], 'A teacher may not change the category state.');
    }

    /**
     * A teacher of the course alone is not told the name of an unlisted category above it.
     *
     * Being a teacher of the course is no relationship with the category, so the viewer may not
     * discover it and the note says only that a category above is unlisted. The controls are a
     * user with a role in the category, who reads the name on the same note, and the first
     * assertion, which proves the note exists for the teacher at all.
     *
     * @return void
     */
    public function test_a_teacher_of_the_course_alone_is_not_told_the_unlisted_categorys_name(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category(['name' => 'Secret Parent']);
        $course = $this->course(landingfields::MODEL_COURSE, ['category' => $category->id]);
        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->setAdminUser();
        $this->unlist_category($category);

        $teacher = $this->member($course, 'editingteacher');
        $this->setUser($teacher);
        $this->reset_discoverability();
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_UNLISTEDCATEGORY, $notice->notes, 'Precondition: the note is there.');
        $text = $notice->notes[builder::KEY_UNLISTEDCATEGORY]['text'];
        $this->assertSame(get_string('coursenotice_unlistedcategoryanon', 'theme_dimensions'), $text);
        $this->assertStringNotContainsString('Secret Parent', $text);

        $role = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($role, $teacher->id, \core\context\coursecat::instance((int) $category->id));
        $this->reset_discoverability();
        $notice = $this->build($this->page($course));
        $this->assertSame(
            get_string('coursenotice_unlistedcategorytext', 'theme_dimensions', 'Secret Parent'),
            $notice->notes[builder::KEY_UNLISTEDCATEGORY]['text'],
            'Control: with a role in the category the name is theirs to read.'
        );
    }

    /**
     * An unlisted category that is also hidden is named only to who may see it, whatever discovers it.
     *
     * A role in the category makes it discoverable (local_unlistedcourses' role term), and that term
     * does not ask whether the category is visible: a teacher with a role there and no
     * moodle/category:viewhiddencategories discovers a category core hides from them (the diff read
     * of the fourth review of 2026-12-04, a sibling of B2). The control is the same viewer once the
     * category is visible again, who reads the name.
     *
     * @return void
     */
    public function test_an_unlisted_category_that_is_hidden_is_not_named_to_who_cannot_see_it(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category(['name' => 'Shadow']);
        $course = $this->course(landingfields::MODEL_COURSE, ['category' => $category->id]);
        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->setAdminUser();
        $this->unlist_category($category);
        \core_course_category::get($category->id)->hide();

        $teacher = $this->member($course, 'editingteacher');
        $student = $DB->get_field('role', 'id', ['shortname' => 'student']);
        role_assign($student, $teacher->id, \core\context\coursecat::instance((int) $category->id));
        $this->setUser($teacher);
        $this->reset_discoverability();
        $this->assertTrue(
            \local_unlistedcourses\category_access::is_category_discoverable((int) $category->id),
            'Precondition: the role in the category discovers it.'
        );
        $this->assertFalse(\core_course_category::get($category->id, MUST_EXIST, true)->is_uservisible(), 'Precondition.');
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_UNLISTEDCATEGORY, $notice->notes, 'Precondition: the note is there.');
        $text = $notice->notes[builder::KEY_UNLISTEDCATEGORY]['text'];
        $this->assertSame(get_string('coursenotice_unlistedcategoryanon', 'theme_dimensions'), $text);
        $this->assertStringNotContainsString('Shadow', $text);

        $this->setAdminUser();
        \core_course_category::get($category->id, MUST_EXIST, true)->show();
        $this->setUser($teacher);
        $this->reset_discoverability();
        $notice = $this->build($this->page($course));
        $this->assertSame(
            get_string('coursenotice_unlistedcategorytext', 'theme_dimensions', 'Shadow'),
            $notice->notes[builder::KEY_UNLISTEDCATEGORY]['text'],
            'Control: visible again, the name is theirs to read.'
        );
    }

    /**
     * A public course under a hidden category is said to be withheld, with the category named.
     *
     * @return void
     */
    public function test_a_public_course_under_a_hidden_category_says_why_it_is_withheld(): void {
        $category = $this->getDataGenerator()->create_category(['name' => 'Archive']);
        $course = $this->course(landingfields::MODEL_COURSE, ['category' => $category->id]);
        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->setAdminUser();
        $this->assertArrayHasKey(builder::KEY_PUBLIC, $this->build($this->page($course))->chips, 'Control: public while visible.');

        \core_course_category::get($category->id)->hide();
        $this->reset_discoverability();
        $notice = $this->build($this->page($course));
        $this->assertSame(['publicwithheld', 'hiddencategory', 'landing'], array_keys($notice->chips));
        $note = $notice->notes[builder::KEY_HIDDENCATEGORY];
        $this->assertSame(get_string('coursenotice_hiddencategorytext', 'theme_dimensions', 'Archive'), $note['text']);
        $url = (new \core\url('/course/editcategory.php', ['id' => $category->id]))->out(false);
        $this->assertSame($url, $note['link']['url'], 'The administrator may edit the category.');
        $this->assertArrayNotHasKey(builder::KEY_UNLISTEDCATEGORY, $notice->notes);

        $this->setUser($this->member($course, 'editingteacher'));
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_HIDDENCATEGORY, $notice->notes, 'Said to a teacher who cannot see the category.');
        $this->assertNull($notice->notes[builder::KEY_HIDDENCATEGORY]['link'], 'A teacher may not edit the category.');
        // The fourth review of 2026-12-04, B2: the name is theirs to read only where core shows them the category.
        $this->assertFalse(\core_course_category::get($category->id, MUST_EXIST, true)->is_uservisible(), 'Precondition.');
        $text = $notice->notes[builder::KEY_HIDDENCATEGORY]['text'];
        $this->assertSame(get_string('coursenotice_hiddencategoryanon', 'theme_dimensions'), $text);
        $this->assertStringNotContainsString('Archive', $text);
    }

    /**
     * A public course that is hidden is said to be withheld because it is hidden.
     *
     * @return void
     */
    public function test_a_hidden_public_course_says_it_is_withheld(): void {
        $course = $this->course(landingfields::MODEL_COURSE);
        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->setAdminUser();
        $this->assertArrayNotHasKey(builder::KEY_PUBLICHIDDEN, $this->build($this->page($course))->notes, 'Control: visible.');

        course_change_visibility((int) $course->id, false);
        $course = get_course($course->id);
        $this->reset_discoverability();
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_PUBLICWITHHELD, $notice->chips);
        $this->assertArrayHasKey(builder::KEY_PUBLICHIDDEN, $notice->notes);
        $this->assertArrayNotHasKey(builder::KEY_HIDDENCATEGORY, $notice->chips);
    }

    /**
     * A public course the predicate refuses for a reason the notice cannot name is still not called public.
     *
     * A category no row holds - the course's own, or an ancestor on its path - is the one such reason the predicate
     * has today: it fails closed.
     *
     * @return void
     */
    public function test_a_withheld_public_course_is_never_called_public(): void {
        global $DB;
        $course = $this->course(landingfields::MODEL_COURSE);
        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_PUBLIC);
        $this->setAdminUser();

        $DB->set_field('course', 'category', 999999, ['id' => $course->id]);
        $course = get_course($course->id);
        $this->reset_discoverability();
        $notice = $this->build($this->page($course));
        $this->assertSame(['publicwithheld', 'landing'], array_keys($notice->chips));
        $this->assertArrayHasKey(builder::KEY_PUBLICWITHHELD, $notice->notes);
        $this->assertArrayNotHasKey(builder::KEY_PUBLIC, $notice->notes);
    }

    /**
     * An unlisted course says so, with the link to change it for whoever the course form offers the state to.
     *
     * @return void
     */
    public function test_an_unlisted_course_says_who_learns_that_it_exists(): void {
        global $DB;
        $course = $this->course(landingfields::MODEL_COURSE);
        $teacher = $this->member($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertArrayHasKey(builder::KEY_LOGINONLY, $this->build($this->page($course))->chips, 'Control: listed.');

        $this->set_course_state($course, \local_unlistedcourses\discoverability::STATE_UNLISTED);
        $notice = $this->build($this->page($course));
        $this->assertSame(['unlisted', 'landing'], array_keys($notice->chips));
        $this->assertArrayNotHasKey(builder::KEY_LOGINONLY, $notice->notes);
        $edit = (new \core\url('/course/edit.php', ['id' => $course->id]))->out(false);
        $this->assertSame($edit, $notice->notes[builder::KEY_UNLISTED]['link']['url'], 'A teacher may leave the unlisted state.');

        $editingteacher = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability(builder::CAP_VISIBILITY, CAP_PROHIBIT, $editingteacher, \core\context\course::instance($course->id));
        $notice = $this->build($this->page($course));
        $this->assertNull($notice->notes[builder::KEY_UNLISTED]['link'], 'Not without moodle/course:visibility.');
    }

    /**
     * A listed course under an unlisted category stays "login only" and says what the category withholds.
     *
     * @return void
     */
    public function test_a_listed_course_under_an_unlisted_category_names_it(): void {
        $category = $this->getDataGenerator()->create_category(['name' => 'Restricted']);
        $course = $this->course(landingfields::MODEL_COURSE, ['category' => $category->id]);
        $this->setUser($this->member($course, 'editingteacher'));
        $this->assertSame(['loginonly', 'landing'], array_keys($this->build($this->page($course))->chips), 'Control: listed.');

        $this->unlist_category($category);
        $notice = $this->build($this->page($course));
        $this->assertSame(['loginonly', 'unlistedcategory', 'landing'], array_keys($notice->chips));
        $this->assertArrayHasKey(builder::KEY_LOGINONLY, $notice->notes);
        $this->assertArrayHasKey(builder::KEY_UNLISTEDCATEGORY, $notice->notes);
    }

    /**
     * Without the router the addresses are the long ones, nothing is minted and a note says why.
     *
     * @return void
     */
    public function test_without_the_router_nothing_is_minted_and_a_note_says_why(): void {
        $this->set_router(false);
        $course = $this->course(landingfields::MODEL_COURSE);
        $this->setUser($this->member($course, 'editingteacher'));

        $notice = $this->build($this->page($course));
        $this->assertSame(links::page((int) $course->id)->out(false), $notice->links[builder::KEY_LANDING]['url']);
        $this->assertArrayHasKey(builder::KEY_ROUTEROFF, $notice->notes);
        $this->assertSame(0, $this->codes($course));
    }

    /**
     * Boost Union's hidden course hint: setting, capability, a hidden course; the settings link for an editor.
     *
     * @return void
     */
    public function test_the_hidden_course_hint_follows_boost_union(): void {
        $hidden = $this->course(0, ['visible' => 0]);
        $editor = $this->member($hidden, 'editingteacher');
        $teacher = $this->member($hidden, 'teacher');
        $student = $this->member($hidden, 'student');

        $this->setUser($editor);
        $this->assertNull($this->build($this->page($hidden)), 'The setting is off.');

        set_config('showhintcoursehidden', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        $notice = $this->build($this->page($hidden));
        $this->assertArrayHasKey(builder::KEY_HIDDEN, $notice->chips);
        $this->assertSame(notice::TONE_WARN, $notice->chips[builder::KEY_HIDDEN]['tone']);
        $lines = $notice->notes[builder::KEY_HIDDEN]['lines'];
        $this->assertSame(get_string('showhintcoursehiddengeneral', builder::BU), $lines[0]);
        $this->assertStringContainsString('/course/edit.php?id=' . $hidden->id, $lines[1]);

        $this->setUser($teacher);
        $notice = $this->build($this->page($hidden));
        $this->assertCount(1, $notice->notes[builder::KEY_HIDDEN]['lines'], 'No settings link without course:update.');

        $this->setUser($student);
        $this->assertNull($this->build($this->page($hidden)), 'A student lacks the capability.');

        $visible = $this->course();
        $this->setUser($this->member($visible, 'editingteacher'));
        $this->assertNull($this->build($this->page($visible)), 'A visible course has no hint.');
    }

    /**
     * Boost Union's forum special case: on a forum page of a hidden course, the forum text, only with its setting.
     *
     * @return void
     */
    public function test_the_forum_notifications_hint_replaces_the_hidden_one_on_a_forum_page(): void {
        set_config('showhintcoursehidden', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        $hidden = $this->course(0, ['visible' => 0]);
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $hidden->id]);
        $cm = get_fast_modinfo($hidden)->get_cm($forum->cmid);
        $this->setUser($this->member($hidden, 'editingteacher'));

        $this->assertNull($this->build($this->page($hidden, '/mod/forum/view.php', $cm)), 'The forum setting is off.');

        set_config('showhintforumnotifications', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        $notice = $this->build($this->page($hidden, '/mod/forum/view.php', $cm));
        $this->assertArrayHasKey(builder::KEY_FORUM, $notice->notes);
        $this->assertSame(get_string('showhintforumnotifications', builder::BU), $notice->notes[builder::KEY_FORUM]['lines'][0]);
        $this->assertArrayHasKey(builder::KEY_HIDDEN, $notice->chips);

        $page = $this->getDataGenerator()->create_module('page', ['course' => $hidden->id]);
        $pagecm = get_fast_modinfo($hidden)->get_cm($page->cmid);
        $this->assertNull(
            $this->build($this->page($hidden, '/mod/page/view.php', $pagecm)),
            'Another activity\'s page says nothing.'
        );
    }

    /**
     * Boost Union's guest access hint: a reader in the course as a guest, with the self enrolment link where there is one.
     *
     * @return void
     */
    public function test_the_guest_access_hint_follows_boost_union(): void {
        global $DB;
        $course = $this->course();
        $visitor = $this->getDataGenerator()->create_user();
        $this->setUser($visitor);

        $this->assertNull($this->build($this->page($course)), 'The setting is off.');

        set_config('showhintcourseguestaccess', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_GUESTACCESS, $notice->notes);
        $this->assertCount(1, $notice->notes[builder::KEY_GUESTACCESS]['lines'], 'Self enrolment is off by default.');

        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'self']);
        $DB->set_field('enrol', 'customint6', 1, ['courseid' => $course->id, 'enrol' => 'self']);
        $notice = $this->build($this->page($course));
        $this->assertStringContainsString(
            '/enrol/index.php?id=' . $course->id,
            $notice->notes[builder::KEY_GUESTACCESS]['lines'][1]
        );

        $module = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($module->cmid);
        $this->assertNull($this->build($this->page($course, '/mod/page/view.php', $cm)), 'Only on the course home.');

        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        role_switch($studentrole, \core\context\course::instance($course->id));
        $this->assertTrue(is_guest(\core\context\course::instance($course->id)), 'Precondition: still a guest.');
        $this->assertNull($this->build($this->page($course)), 'Not after a role switch.');
        role_switch(0, \core\context\course::instance($course->id));

        $this->setUser($this->member($course, 'student'));
        $this->assertNull($this->build($this->page($course)), 'An enrolled student is not a guest.');
    }

    /**
     * Boost Union's guest enrolment hint: staff, a visible course, a guest instance without a password or "always".
     *
     * @return void
     */
    public function test_the_guest_enrolment_hint_follows_boost_union(): void {
        $course = $this->course();
        $this->enable_guest($course);
        $editor = $this->member($course, 'editingteacher');
        $student = $this->member($course, 'student');
        $this->setUser($editor);

        $this->assertNull($this->build($this->page($course)), 'The setting is off.');

        set_config('showhintcourseguestenrol', THEME_BOOST_UNION_SETTING_GUESTACCESSHINT_WITHOUTPASSWORD, builder::BU);
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_GUESTENROL, $notice->chips);
        $lines = $notice->notes[builder::KEY_GUESTENROL]['lines'];
        $this->assertStringStartsWith(
            get_string('showhintcourseguestenrolhint', builder::BU, ['courseid' => $course->id]),
            $lines[0]
        );
        $this->assertStringContainsString('/enrol/instances.php?id=' . $course->id, $lines[1]);

        $module = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($module->cmid);
        $this->assertNull($this->build($this->page($course, '/mod/page/view.php', $cm)), 'Only on the course home.');

        $this->setUser($student);
        $this->assertNull($this->build($this->page($course)), 'A student lacks the capability.');

        $this->setUser($editor);
        $this->enable_guest($course, 'secret');
        $this->assertNull($this->build($this->page($course)), 'A password hides it under "without password".');
        set_config('showhintcourseguestenrol', THEME_BOOST_UNION_SETTING_GUESTACCESSHINT_ALWAYS, builder::BU);
        $notice = $this->build($this->page($course));
        $this->assertStringStartsWith(
            get_string('showhintcourseguestenrolhintalways', builder::BU, ['courseid' => $course->id]),
            $notice->notes[builder::KEY_GUESTENROL]['lines'][0]
        );

        $hidden = $this->course(0, ['visible' => 0]);
        $this->enable_guest($hidden);
        $this->setUser($this->member($hidden, 'editingteacher'));
        $this->assertNull($this->build($this->page($hidden)), 'A hidden course has no guest enrolment hint.');
    }

    /**
     * Where the promotion section shows the guest entry, the guest enrolment hint keeps its note and drops its chip.
     *
     * @return void
     */
    public function test_the_guest_enrolment_chip_is_not_repeated_beside_the_guest_entry(): void {
        set_config('showhintcourseguestenrol', THEME_BOOST_UNION_SETTING_GUESTACCESSHINT_WITHOUTPASSWORD, builder::BU);
        $course = $this->course(landingfields::MODEL_COURSE);
        $this->enable_guest($course);
        $this->setUser($this->member($course, 'editingteacher'));

        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_GUEST, $notice->chips);
        $this->assertArrayNotHasKey(builder::KEY_GUESTENROL, $notice->chips);
        $this->assertArrayHasKey(builder::KEY_GUESTENROL, $notice->notes);
    }

    /**
     * Boost Union's self enrolment hint: staff, a visible course, a keyless instance taking new enrolments.
     *
     * @return void
     */
    public function test_the_self_enrolment_hint_follows_boost_union(): void {
        global $DB;
        $course = $this->course();
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'self']);
        $DB->set_field('enrol', 'customint6', 1, ['courseid' => $course->id, 'enrol' => 'self']);
        $instanceid = (int) $DB->get_field('enrol', 'id', ['courseid' => $course->id, 'enrol' => 'self']);
        $editor = $this->member($course, 'editingteacher');
        $teacher = $this->member($course, 'teacher');
        $this->setUser($editor);

        $this->assertNull($this->build($this->page($course)), 'The setting is off.');

        set_config('showhintcourseselfenrol', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        $notice = $this->build($this->page($course));
        $this->assertArrayHasKey(builder::KEY_SELFENROL, $notice->chips);
        $lines = $notice->notes[builder::KEY_SELFENROL]['lines'];
        $this->assertSame(get_string('showhintcourseselfenrolstartcurrently', builder::BU), $lines[0]);
        $this->assertMatchesRegularExpression(
            '~/enrol/editinstance\.php\?courseid=' . $course->id . '&(amp;)?id=' . $instanceid . '\b~',
            $lines[1]
        );
        $this->assertSame(get_string('showhintcourseselfenrolinstancecallforaction', builder::BU), end($lines));

        $this->setUser($teacher);
        $notice = $this->build($this->page($course));
        $this->assertStringNotContainsString('editinstance.php', $notice->notes[builder::KEY_SELFENROL]['lines'][1]);
        $this->assertCount(2, $notice->notes[builder::KEY_SELFENROL]['lines'], 'No call to action without enrol/self:config.');

        $this->setUser($this->member($course, 'student'));
        $this->assertNull($this->build($this->page($course)), 'A student lacks the capability.');

        $this->setUser($editor);
        $module = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($module->cmid);
        $this->assertNull($this->build($this->page($course, '/mod/page/view.php', $cm)), 'Only on the course home.');
        $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
        $this->assertNull($this->build($this->page(get_course($course->id))), 'A hidden course has no self enrolment hint.');
        $DB->set_field('course', 'visible', 1, ['id' => $course->id]);

        $DB->set_field('enrol', 'password', 'key', ['id' => $instanceid]);
        $this->assertNull($this->build($this->page($course)), 'A key closes it.');
        $DB->set_field('enrol', 'password', '', ['id' => $instanceid]);
        $DB->set_field('enrol', 'customint6', 0, ['id' => $instanceid]);
        $this->assertNull($this->build($this->page($course)), 'No new enrolments, no hint.');
        $DB->set_field('enrol', 'customint6', 1, ['id' => $instanceid]);
        $DB->set_field('enrol', 'enrolenddate', time() - DAYSECS, ['id' => $instanceid]);
        $this->assertNull($this->build($this->page($course)), 'An ended window, no hint.');
        $DB->set_field('enrol', 'enrolenddate', 0, ['id' => $instanceid]);
        $DB->set_field('enrol', 'enrolstartdate', time() + DAYSECS, ['id' => $instanceid]);
        $notice = $this->build($this->page($course));
        $this->assertSame(
            get_string('showhintcourseselfenrolstartfuture', builder::BU),
            $notice->notes[builder::KEY_SELFENROL]['lines'][0],
            'A window opening later is announced as planned.'
        );
    }

    /**
     * Boost Union's switched role hint: on any page of the course, with the way back in the bar.
     *
     * @return void
     */
    public function test_the_switched_role_hint_follows_boost_union(): void {
        global $DB;
        $course = $this->course();
        $module = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($module->cmid);
        $this->setUser($this->member($course, 'editingteacher'));
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);

        role_switch($studentrole, \core\context\course::instance($course->id));
        $this->assertNull($this->build($this->page($course)), 'The setting is off.');

        set_config('showswitchedroleincourse', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        $notice = $this->build($this->page($course, '/mod/page/view.php', $cm));
        $this->assertArrayHasKey(builder::KEY_SWITCHEDROLE, $notice->chips);
        $this->assertArrayHasKey(builder::KEY_SWITCHEDROLE, $notice->notes, 'An activity page carries it too.');
        // The role is named as core's user navigation names it (\core\user::get_user_navigation_info()).
        $rolename = role_get_name($DB->get_record('role', ['id' => $studentrole]), \core\context\course::instance($course->id));
        $this->assertSame(
            [get_string('switchedroleto', builder::BU, ['role' => $rolename])],
            $notice->notes[builder::KEY_SWITCHEDROLE]['lines']
        );
        $action = $notice->actions[builder::KEY_SWITCHEDROLE];
        $this->assertSame(get_string('switchrolereturn'), $action['label']);
        $this->assertStringContainsString('/course/switchrole.php?id=' . $course->id, $action['url']);
        $this->assertStringContainsString('switchrole=0', $action['url']);
        $this->assertFalse($notice->promote);

        role_switch(0, \core\context\course::instance($course->id));
        $this->assertNull($this->build($this->page($course)), 'Not switched, no hint.');
    }

    /**
     * The enrolment hints share one read of the course's instances: a second hint costs no statement.
     *
     * Measured for an editor on the course home of a visible course with a guest instance and a self instance,
     * each notice built twice first so the settings and the access data are warm. The guest enrolment hint alone
     * pays the read (the control: it costs more than a notice with no enrolment hint); the self enrolment hint
     * beside it adds nothing, and both still say what they said.
     *
     * @return void
     */
    public function test_the_enrolment_hints_read_the_instances_once(): void {
        global $DB;
        $course = $this->course();
        $this->enable_guest($course);
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'self']);
        $DB->set_field('enrol', 'customint6', 1, ['courseid' => $course->id, 'enrol' => 'self']);
        // Named, or enrol_self names it after its role with statements of its own (get_instance_name()).
        $DB->set_field('enrol', 'name', 'Open door', ['courseid' => $course->id, 'enrol' => 'self']);
        $this->setUser($this->member($course, 'editingteacher'));

        $reads = function () use ($DB, $course): array {
            // Twice: the first notice of the test also pays a cold statement of its own.
            $this->build($this->page($course));
            $this->build($this->page($course));
            $before = (int) $DB->perf_get_reads();
            $notice = $this->build($this->page($course));
            return [(int) $DB->perf_get_reads() - $before, $notice];
        };

        [$none] = $reads();
        set_config('showhintcourseguestenrol', THEME_BOOST_UNION_SETTING_GUESTACCESSHINT_WITHOUTPASSWORD, builder::BU);
        [$guest, $notice] = $reads();
        $this->assertArrayHasKey(builder::KEY_GUESTENROL, $notice->notes);
        $this->assertGreaterThan($none, $guest, 'Control: the guest enrolment hint reads the instances.');

        set_config('showhintcourseselfenrol', THEME_BOOST_UNION_SETTING_SELECT_YES, builder::BU);
        [$both, $notice] = $reads();
        $this->assertArrayHasKey(builder::KEY_GUESTENROL, $notice->notes);
        $this->assertArrayHasKey(builder::KEY_SELFENROL, $notice->notes);
        $this->assertSame($guest, $both, 'The self enrolment hint reads the instances the guest one read.');
    }
}
