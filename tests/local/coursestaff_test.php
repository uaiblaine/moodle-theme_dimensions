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

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Who enters a course as staff: an active enrolment or moodle/course:view, in a course visible to them.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(coursestaff::class)]
final class coursestaff_test extends \advanced_testcase {
    /**
     * A suspended teacher is refused in a course open to guests, where core lets them in; enrolled again, they enter.
     *
     * @return void
     */
    public function test_a_lapsed_teacher_does_not_enter_where_a_guest_would(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $guest = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'guest'], '*', MUST_EXIST);
        $DB->set_field('enrol', 'password', '', ['id' => $guest->id]);
        enrol_get_plugin('guest')->update_status($guest, ENROL_INSTANCE_ENABLED);
        $manual = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        enrol_get_plugin('manual')->update_user_enrol($manual, (int) $teacher->id, ENROL_USER_SUSPENDED);
        $this->setUser($teacher);

        $this->assertTrue(can_access_course($course, null, '', true), 'The precondition: core lets them in as a guest.');
        $this->assertFalse(coursestaff::enters($course));

        enrol_get_plugin('manual')->update_user_enrol($manual, (int) $teacher->id, ENROL_USER_ACTIVE);
        $this->setUser(null);
        $this->setUser($teacher);
        $this->assertTrue(coursestaff::enters($course), 'The control: enrolled again.');
    }

    /**
     * A manager of the category enters without an enrolment; an editing teacher of the category without one does not.
     *
     * @return void
     */
    public function test_viewing_the_course_is_a_way_in_and_a_category_role_alone_is_not(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $categorycontext = \core\context\coursecat::instance((int) $course->category);

        $manager = $this->getDataGenerator()->create_user();
        role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $manager->id, $categorycontext->id);
        $this->setUser($manager);
        $this->assertTrue(coursestaff::enters($course));

        $editor = $this->getDataGenerator()->create_user();
        role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']), $editor->id, $categorycontext->id);
        $this->setUser($editor);
        $this->assertFalse(coursestaff::enters($course));
    }

    /**
     * A hidden course is entered by an editing teacher, who may see it, and not by an actively enrolled learner.
     *
     * @return void
     */
    public function test_a_hidden_course_is_entered_only_by_who_may_see_it(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['visible' => 0]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $this->assertTrue(is_enrolled(\core\context\course::instance($course->id), null, '', true));
        $this->assertFalse(coursestaff::enters($course));

        $editor = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($editor);
        $this->assertTrue(coursestaff::enters($course));
    }
}
