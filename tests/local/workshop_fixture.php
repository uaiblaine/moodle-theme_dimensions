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
 * Theme Dimensions - A Workshop activity with learners, for the tests of its pages
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Builds a Workshop activity and what its learners did in it, through core's generators and grading strategies.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait workshop_fixture {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The learner whose page is read, who is the current user. */
    private \stdClass $learner;

    /** @var \stdClass A colleague. */
    private \stdClass $colleague;

    /**
     * A course with two learners, the layout on, and the first learner as the current user.
     */
    private function set_up_course(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->learner = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Lena', 'lastname' => 'Own']);
        $this->colleague = $generator->create_and_enrol(
            $this->course,
            'student',
            ['firstname' => 'Cora', 'lastname' => 'League']
        );
        set_config(workshop::SETTING, yesno::YES, 'theme_dimensions');
        $this->setUser($this->learner);
    }

    /**
     * An activity in a phase.
     *
     * @param int $phase The phase.
     * @param array $settings The activity's other fields.
     * @return \workshop
     */
    private function activity(int $phase, array $settings = []): \workshop {
        global $DB, $USER;
        $reader = $USER;
        $this->setAdminUser();
        $instance = $this->getDataGenerator()->create_module('workshop', ['course' => $this->course] + $settings);
        $this->setUser($reader);
        $DB->set_field('workshop', 'phase', $phase, ['id' => $instance->id]);
        return $this->reload((int) $instance->id);
    }

    /**
     * The activity as its scripts load it.
     *
     * @param int $id The instance.
     * @return \workshop
     */
    private function reload(int $id): \workshop {
        global $DB;
        return new \workshop(
            $DB->get_record('workshop', ['id' => $id], '*', MUST_EXIST),
            get_coursemodule_from_instance('workshop', $id, $this->course->id, false, MUST_EXIST),
            $this->course
        );
    }

    /**
     * A work, or an example.
     *
     * @param \workshop $workshop The activity.
     * @param \stdClass $author The author.
     * @param string $title The title.
     * @param bool $example Whether it is an example.
     * @return int Its id.
     */
    private function work(\workshop $workshop, \stdClass $author, string $title = 'The work', bool $example = false): int {
        return (int) $this->getDataGenerator()->get_plugin_generator('mod_workshop')->create_submission(
            $workshop->id,
            $author->id,
            ['title' => $title, 'example' => (int) $example]
        );
    }

    /**
     * Give a work to somebody to assess.
     *
     * @param int $submissionid The work.
     * @param \stdClass $reviewer Who assesses it.
     * @param float|null $grade The percentage given, null before the assessment.
     * @param array $fields The assessment's other fields.
     * @return int The assessment's id.
     */
    private function assessment(int $submissionid, \stdClass $reviewer, ?float $grade = null, array $fields = []): int {
        return (int) $this->getDataGenerator()->get_plugin_generator('mod_workshop')->create_assessment(
            $submissionid,
            $reviewer->id,
            ['grade' => $grade] + $fields
        );
    }

    /**
     * Another learner of the course.
     *
     * @return \stdClass
     */
    private function another(): \stdClass {
        return $this->getDataGenerator()->create_and_enrol($this->course, 'student');
    }

    /**
     * Give the learners' role a capability in an activity, or take it away.
     *
     * @param \workshop $workshop The activity.
     * @param string $capability The capability.
     * @param int $permission CAP_ALLOW or CAP_PREVENT.
     */
    private function learners_may(\workshop $workshop, string $capability, int $permission = CAP_ALLOW): void {
        global $DB;
        $role = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability($capability, $permission, $role, $workshop->context->id, true);
    }
}
