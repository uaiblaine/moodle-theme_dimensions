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
 * Theme Dimensions - Shared helpers of the tests that put a learner in a program
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Programs, items, allocations and completions through tool_muprog's own generator and sync, never written by hand.
 *
 * Not a test case (no _test suffix, so PHPUnit never collects it); the test classes require_once this file and use
 * the trait. Every test that calls {@see programs_or_skip()} skips on a site without tool_muprog and enrol_muprog,
 * which is GitHub's CI: `.mdl-ci.yml` installs tool_muprog for the local gate and the mutation sweep.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait programfixture {
    /**
     * Skip without tool_muprog and enrol_muprog; enable enrol_muprog and warm the schema checks the plugin reads.
     *
     * @return void
     */
    protected function programs_or_skip(): void {
        global $CFG, $DB;

        if (!\core_component::get_component_directory('tool_muprog') || !enrol_get_plugin('muprog')) {
            $this->markTestSkipped('tool_muprog and enrol_muprog are not installed.');
        }
        require_once($CFG->libdir . '/completionlib.php');
        \core\plugininfo\enrol::enable_plugin('muprog', true);
        // The schema checks read the table list and the columns once, then cache them; read both before any count.
        $DB->get_manager()->table_exists('tool_muprog_allocation');
        $DB->get_manager()->field_exists('tool_muprog_program', 'draft');
    }

    /**
     * A program holding these courses in order, each waiting for the previous one, through tool_muprog's generator.
     *
     * @param string $name The program's full name.
     * @param \stdClass[] $courses The courses, in the program's order; each needs completion enabled.
     * @return \stdClass The program record.
     */
    protected function program(string $name, array $courses): \stdClass {
        $current = $GLOBALS['USER'];
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('tool_muprog');
        $program = $generator->create_program(['fullname' => $name, 'sources' => ['manual' => []]]);
        $top = \tool_muprog\local\program::load_content($program->id);
        $top->update_set($top, ['fullname' => '', 'sequencetype' => \tool_muprog\local\content\set::SEQUENCE_TYPE_ALLINORDER]);
        foreach ($courses as $course) {
            $generator->create_program_item(['programid' => $program->id, 'courseid' => $course->id]);
        }
        $this->setUser($current);
        return $program;
    }

    /**
     * Allocate a user to a program by its manual source, which syncs their enrolments at once.
     *
     * @param \stdClass $program The program.
     * @param \stdClass $user The user.
     * @param array $dates Allocation date overrides (timestart, timeend).
     * @return \stdClass The allocation record.
     */
    protected function allocate(\stdClass $program, \stdClass $user, array $dates = []): \stdClass {
        $current = $GLOBALS['USER'];
        $this->setAdminUser();
        $allocation = $this->getDataGenerator()->get_plugin_generator('tool_muprog')
            ->create_program_allocation(['programid' => $program->id, 'userid' => $user->id] + $dates);
        $this->setUser($current);
        return $allocation;
    }

    /**
     * Whether a call asked local_unlistedcourses for the current user's programs, from a new request's state.
     *
     * Read from the plugin's own per-viewer memo of the answer (access::$programs, private: a test-only look), which
     * {@see \local_unlistedcourses\access::get_program_courses()} fills on the first question of a request and
     * nothing else fills. Needs the category fixture's forget(), and a call that does not reset the memo itself.
     *
     * @param callable $fn The call.
     * @return bool
     */
    protected function asks_programs(callable $fn): bool {
        global $USER;
        self::forget();
        $fn();
        $memo = new \ReflectionProperty(\local_unlistedcourses\access::class, 'programs');
        return array_key_exists((int) $USER->id, (array) $memo->getValue());
    }

    /**
     * Mark a course complete for a user: tool_muprog's observer then releases the next step.
     *
     * @param \stdClass $course The course.
     * @param \stdClass $user The user.
     * @return void
     */
    protected function complete(\stdClass $course, \stdClass $user): void {
        (new \completion_completion(['course' => $course->id, 'userid' => $user->id]))->mark_complete();
    }
}
