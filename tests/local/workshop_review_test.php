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
 * Theme Dimensions - Tests for the works of a Workshop activity a teacher reviewed
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/workshop_fixture.php');

/**
 * What is kept of a review, who may keep it, and when it goes: through the script the page posts to.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_review::class)]
final class workshop_review_test extends \advanced_testcase {
    use workshop_fixture;

    /** @var \stdClass The teacher who reviews. */
    private \stdClass $teacher;

    /** @var \workshop The activity, while its grades are calculated. */
    private \workshop $workshop;

    /** @var int A work with a grade far from the other. */
    private int $submission;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($this->teacher);
        $this->workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $this->submission = $this->work($this->workshop, $this->learner);
        $this->assessment($this->submission, $this->colleague, 90.0);
        $this->assessment($this->submission, $this->another(), 10.0);
    }

    #[\Override]
    protected function tearDown(): void {
        $_POST = [];
        parent::tearDown();
    }

    /**
     * What the page shows of the work to who reviews it.
     *
     * @return string
     */
    private function facts(): string {
        return (new workshop_signs(new workshop_staff($this->workshop)))->works()[$this->submission]->facts;
    }

    /**
     * Post to the script as the page's form does, for the current user.
     *
     * @param array $fields The fields that differ from the form's.
     * @return string The error code it ended with: 'redirecterrordetected' is a redirect.
     */
    private function post(array $fields = []): string {
        global $CFG, $PAGE, $DB, $USER, $SESSION, $OUTPUT;
        $PAGE = new \moodle_page();
        $_POST = $fields + [
            'cmid' => $this->workshop->cm->id, 'work' => $this->submission, 'facts' => $this->facts(), 'reviewed' => 1,
            'next' => 0, 'sesskey' => sesskey(),
        ];
        try {
            require($CFG->dirroot . '/theme/dimensions/workshopreview.php');
        } catch (\moodle_exception $e) {
            return $e->errorcode;
        }
        return '';
    }

    /**
     * What is kept for the current user.
     *
     * @return array
     */
    private function kept(): array {
        return workshop_review::read($this->workshop);
    }

    /**
     * A review is kept once and can be taken back, and then nothing is left.
     */
    public function test_a_review_is_kept_and_taken_back(): void {
        global $DB;
        $this->assertSame([], $this->kept());
        $this->assertSame('redirecterrordetected', $this->post());
        $this->assertSame([$this->facts()], $this->kept());
        $this->post();
        $this->assertSame([$this->facts()], $this->kept(), 'once');
        $this->assertSame('redirecterrordetected', $this->post(['reviewed' => 0]));
        $this->assertSame([], $this->kept());
        $this->assertFalse($DB->record_exists_select('user_preferences', $DB->sql_like('name', '?'), [
            $DB->sql_like_escape(workshop_review::PREFIX) . '%',
        ]), 'no row is left');
    }

    /**
     * A request without the session key, or with another one, keeps nothing.
     */
    public function test_the_session_key_is_asked_for(): void {
        $this->assertSame('invalidsesskey', $this->post(['sesskey' => 'notthekey']));
        $this->assertSame([], $this->kept());
        $this->assertSame('redirecterrordetected', $this->post());
        $this->assertCount(1, $this->kept(), 'control');
    }

    /**
     * What changed while it was looked at was not reviewed.
     */
    public function test_a_work_that_changed_is_not_kept(): void {
        global $DB;
        $seen = $this->facts();
        $DB->set_field('workshop_assessments', 'weight', 2, ['submissionid' => $this->submission]);
        $this->assertSame('redirecterrordetected', $this->post(['facts' => $seen]));
        $this->assertSame([], $this->kept());
        $this->post();
        $this->assertCount(1, $this->kept(), 'control: as it is now');
    }

    /**
     * A work of another activity, or of a group the teacher does not see, is nobody's to review here.
     */
    public function test_a_work_out_of_sight_is_not_kept(): void {
        $elsewhere = $this->activity(\workshop::PHASE_EVALUATION);
        $other = $this->work($elsewhere, $this->learner);
        $this->assessment($other, $this->colleague, 50.0);
        $facts = (new workshop_signs(new workshop_staff($elsewhere)))->works()[$other]->facts;
        $this->post(['work' => $other, 'facts' => $facts]);
        $this->assertSame([], $this->kept());
        $this->post(['cmid' => $elsewhere->cm->id, 'work' => $other, 'facts' => $facts]);
        $this->assertSame([$facts], workshop_review::read($elsewhere), 'control');
    }

    /**
     * Who may keep a review: who reads every assessment while the grades are calculated, with a way into the course.
     */
    public function test_who_may_keep_a_review(): void {
        global $DB;
        $allowed = fn(): bool => workshop_review::allowed(new workshop_staff($this->reload((int) $this->workshop->id)));
        $this->assertTrue($allowed());

        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertSame('nopermissions', $this->post(), 'the layout is off');
        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');

        $DB->set_field('workshop', 'phase', \workshop::PHASE_ASSESSMENT, ['id' => $this->workshop->id]);
        $this->assertSame('nopermissions', $this->post(), 'another phase');
        $DB->set_field('workshop', 'phase', \workshop::PHASE_EVALUATION, ['id' => $this->workshop->id]);

        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $context = $this->workshop->context->id;
        assign_capability('mod/workshop:viewallassessments', CAP_PREVENT, $role, $context, true);
        $this->assertSame('nopermissions', $this->post(), 'who does not read the assessments');
        assign_capability('mod/workshop:viewallassessments', CAP_ALLOW, $role, $context, true);
        $this->assertSame([], $this->kept(), 'nothing was kept on the way');
        $this->assertTrue($allowed(), 'control');
    }

    /**
     * A role outlives its enrolment, and a guest method without a password lets its holder in as a guest.
     */
    public function test_a_lapsed_teacher_keeps_nothing(): void {
        global $DB;
        $guest = $DB->get_record('enrol', ['courseid' => $this->course->id, 'enrol' => 'guest'], '*', MUST_EXIST);
        enrol_get_plugin('guest')->update_status($guest, ENROL_INSTANCE_ENABLED);
        $suspend = fn(int $status) => $DB->set_field('user_enrolments', 'status', $status, ['userid' => $this->teacher->id]);
        $suspend(ENROL_USER_SUSPENDED);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(has_capability('mod/workshop:viewallassessments', $this->workshop->context), 'the premise');
        $this->assertTrue(can_access_course($this->course, null, '', true), 'the premise');
        $this->assertSame('nopermissions', $this->post());
        $this->assertSame([], $this->kept());
        $suspend(ENROL_USER_ACTIVE);
        $this->assertSame('redirecterrordetected', $this->post(), 'control');
        $this->assertCount(1, $this->kept());
    }

    /**
     * A tutor in no group of separate ones has nothing in front of them.
     */
    public function test_a_tutor_in_no_group_keeps_nothing(): void {
        global $DB;
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $this->workshop->cm->id]);
        rebuild_course_cache($this->course->id, true);
        $workshop = $this->reload((int) $this->workshop->id);
        $this->assertTrue(workshop_review::allowed(new workshop_staff($workshop)), 'control: who may see every group');
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'teacher'));
        $this->assertTrue(has_capability('mod/workshop:viewallassessments', $workshop->context), 'the premise');
        $this->assertFalse(workshop_review::allowed(new workshop_staff($workshop)));
    }

    /**
     * Who is logged in as the teacher leaves the teacher's list alone.
     */
    public function test_a_borrowed_session_keeps_nothing(): void {
        $this->setAdminUser();
        \core\session\manager::loginas($this->teacher->id, \core\context\system::instance());
        $this->assertFalse(workshop_review::allowed(new workshop_staff($this->workshop)));
        $this->setUser($this->teacher);
        $this->assertTrue(workshop_review::allowed(new workshop_staff($this->workshop)), 'control');
    }

    /**
     * The newest reviews are kept, in what core keeps of a preference, and a value of another shape reads as none.
     */
    public function test_what_is_kept_has_a_bound(): void {
        $name = workshop_review::PREFIX . $this->course->id . '_' . $this->workshop->cm->id;
        $old = array_map(static fn(int $number): string => sprintf('a%05d', $number), range(1, workshop_review::MAX));
        set_user_preference($name, implode('', $old));
        $this->assertSame($old, $this->kept());
        $this->post();
        $kept = $this->kept();
        $this->assertSame([...array_slice($old, 1), $this->facts()], $kept, 'the oldest goes');
        $this->assertLessThanOrEqual(1333, strlen(implode('', $kept)));
        foreach (['abcde', 'abcdef;', "abcdef\n"] as $broken) {
            set_user_preference($name, $broken);
            $this->assertSame([], $this->kept());
        }
    }

    /**
     * The reviews go with the activity and with the contents of the course, as a restore over it empties them: everybody's,
     * and with nothing else.
     */
    public function test_the_reviews_go_with_what_they_are_of(): void {
        global $DB;
        $second = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $name = static fn(int $course, int $cm): string => workshop_review::PREFIX . $course . '_' . $cm;
        $cmid = (int) $this->workshop->cm->id;
        $course = (int) $this->course->id;
        $kept = static fn(): array => array_values($DB->get_fieldset_select(
            'user_preferences',
            'name',
            $DB->sql_like('name', '?') . ' ORDER BY name, userid',
            [$DB->sql_like_escape(workshop_review::PREFIX) . '%']
        ));
        foreach ([$this->teacher, $second] as $person) {
            set_user_preference($name($course, $cmid), 'abcdef', $person);
        }
        set_user_preference($name($course, $cmid + 1000), 'abcdef', $second);
        set_user_preference($name($course * 10 + 1, $cmid), 'abcdef', $second);

        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course]);
        \core_courseformat\formatactions::cm($this->course)->delete($page->cmid);
        $this->assertCount(4, $kept(), 'another activity');
        \core_courseformat\formatactions::cm($this->course)->delete($cmid);
        $left = [$name($course, $cmid + 1000), $name($course * 10 + 1, $cmid)];
        $this->assertEqualsCanonicalizing($left, $kept());
        remove_course_contents($this->course->id, false);
        $this->assertSame([$name($course * 10 + 1, $cmid)], $kept());
        workshop_review::delete_all();
        $this->assertSame([], $kept());
    }

    /**
     * Core's preference services refuse the name, which the theme declares.
     */
    public function test_cores_services_may_not_write_it(): void {
        $name = workshop_review::PREFIX . $this->course->id . '_' . $this->workshop->cm->id;
        $this->assertArrayHasKey($name, \core_user::get_preference_definition($name) ? [$name => true] : [], 'declared');
        $this->assertFalse(\core_user::can_edit_preference($name, $this->teacher));
    }

    /**
     * A person's export has what they reviewed, and nobody else's.
     */
    public function test_the_export_has_the_persons_reviews(): void {
        $this->post();
        $facts = $this->facts();
        $name = workshop_review::PREFIX . $this->course->id . '_' . $this->workshop->cm->id;
        $exported = function (int $userid) use ($name): ?string {
            \core_privacy\local\request\writer::reset();
            \theme_dimensions\privacy\provider::export_user_preferences($userid);
            $writer = \core_privacy\local\request\writer::with_context(\core\context\system::instance());
            return $writer->get_user_preferences('theme_dimensions')->$name->value ?? null;
        };
        $this->assertSame($facts, $exported((int) $this->teacher->id));
        $this->assertNull($exported((int) $this->learner->id));
    }
}
