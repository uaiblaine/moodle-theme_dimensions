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
 * Theme Dimensions - Tests for what the mobile drawer learns once it is shown
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use core_course\customfield\course_handler;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\landingfields;

/**
 * Tests for the drawer's deferred summary: the card's three steps, its completion count, the course count.
 *
 * The recently accessed items are recorded by block_recentlyaccesseditems' observer of
 * course_module_viewed, so each test that needs one triggers that event as a page view would.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(drawersummary::class)]
final class drawersummary_test extends \advanced_testcase {
    /**
     * A course with completion on, two pages with manual completion, and a student enrolled in it.
     *
     * @return array course, student, pages (two cm records).
     */
    private function course_with_pages(): array {
        $generator = self::getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1, 'fullname' => 'Competencies & maps']);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $pages = [];
        foreach (['Reading 1', 'Reading 2'] as $name) {
            $pages[] = $generator->create_module('page', [
                'course' => $course->id,
                'name' => $name,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
        }

        return [$course, $student, $pages];
    }

    /**
     * Record a view of a course module the way the page does, which is what feeds the recent items.
     *
     * @param \stdClass $course The course.
     * @param \stdClass $page The page module record.
     * @return void
     */
    private function view(\stdClass $course, \stdClass $page): void {
        $event = \mod_page\event\course_module_viewed::create([
            'objectid' => $page->id,
            'context' => \context_module::instance($page->cmid),
        ]);
        $event->add_record_snapshot('course', $course);
        $event->trigger();
    }

    /**
     * The card is the most recent activity, with its course and the completion count under it.
     *
     * @return void
     */
    public function test_the_card_is_the_most_recent_activity_with_its_progress(): void {
        $this->resetAfterTest();
        [$course, $student, $pages] = $this->course_with_pages();
        $this->setUser($student);
        $this->view($course, $pages[0]);
        $this->waitForSecond();
        $this->view($course, $pages[1]);
        $completion = new \completion_info($course);
        $completion->update_state(get_fast_modinfo($course)->get_cm($pages[0]->cmid), COMPLETION_COMPLETE, $student->id);

        $card = drawersummary::resume();

        $this->assertTrue($card['hasitem']);
        $this->assertSame('Reading 2', $card['name'], 'The most recent of the two.');
        $this->assertSame((new \moodle_url('/mod/page/view.php', ['id' => $pages[1]->cmid]))->out(false), $card['url']);
        $this->assertTrue($card['hascompletion']);
        $this->assertSame(1, $card['completed']);
        $this->assertSame(2, $card['total']);
        $this->assertSame(50, $card['percent']);
        $this->assertSame(
            'Competencies & maps · ' . get_string('drawer_progress', 'theme_dimensions', (object) ['completed' => 1, 'total' => 2]),
            $card['detail'],
            'Plain spelling: the client writes it as text.'
        );
    }

    /**
     * An item the reader may no longer see is never linked: the card asks again of the cm it would print.
     *
     * The helper drops a hidden module itself, so the record is handed in directly, as a helper that had
     * let it through would hand it over; the visible module after it is the control the card falls to.
     *
     * @return void
     */
    public function test_a_hidden_activity_is_never_linked_even_if_a_list_names_it(): void {
        $this->resetAfterTest();
        [$course, $student, $pages] = $this->course_with_pages();
        set_coursemodule_visible($pages[0]->cmid, 0);
        $this->setUser($student);
        $cm = get_fast_modinfo($course)->get_cm($pages[0]->cmid);
        $this->assertFalse($cm->uservisible, 'Precondition: hidden from the student.');

        $hidden = (object) ['courseid' => $course->id, 'cmid' => $pages[0]->cmid];
        $visible = (object) ['courseid' => $course->id, 'cmid' => $pages[1]->cmid];

        $this->assertNull(drawersummary::from_recent_items([$hidden]));
        $card = drawersummary::from_recent_items([$hidden, $visible]);
        $this->assertSame('Reading 2', $card['name'], 'Control: the visible one after it is linked.');
    }

    /**
     * Without a recent activity the card is the course entered last; without either, there is no card.
     *
     * @return void
     */
    public function test_the_card_falls_back_to_the_last_course_and_then_to_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $student] = $this->course_with_pages();
        $this->setUser($student);

        $this->assertFalse(drawersummary::resume()['hasitem'], 'Nothing opened, no course entered: no card.');
        $this->assertSame(drawersummary::empty_resume(), drawersummary::resume());

        $DB->insert_record('user_lastaccess', ['userid' => $student->id, 'courseid' => $course->id, 'timeaccess' => time()]);
        $card = drawersummary::resume();
        $this->assertTrue($card['hasitem']);
        $this->assertSame('Competencies & maps', $card['name']);
        $this->assertSame((new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false), $card['url']);
        $this->assertSame(0, $card['completed']);
        $this->assertSame(2, $card['total']);
        $this->assertSame(
            get_string('drawer_progress', 'theme_dimensions', (object) ['completed' => 0, 'total' => 2]),
            $card['detail'],
            'A course card carries the count alone.'
        );
    }

    /**
     * A "log in as" session started inside a course is offered that course alone, though the person entered another
     * one last; started at the site level, it is offered the last one.
     *
     * @return void
     */
    public function test_a_session_confined_to_a_course_is_offered_no_other(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $student] = $this->course_with_pages();
        $generator = self::getDataGenerator();
        $other = $generator->create_course(['fullname' => 'Elsewhere']);
        $unvisited = $generator->create_course(['fullname' => 'Never entered']);
        $generator->enrol_user($student->id, $other->id, 'student');
        $generator->enrol_user($student->id, $unvisited->id, 'student');
        foreach ([[$course, 100], [$other, 50]] as [$entered, $ago]) {
            $DB->insert_record('user_lastaccess', ['userid' => $student->id, 'courseid' => $entered->id,
                'timeaccess' => time() - $ago]);
        }

        $names = [];
        foreach (
            [
                'site' => \context_system::instance(),
                'course' => \context_course::instance($course->id),
                'unvisited' => \context_course::instance($unvisited->id),
            ] as $from => $context
        ) {
            $this->setAdminUser();
            \core\session\manager::loginas((int) $student->id, $context, false);
            $names[$from] = drawersummary::resume()['name'];
        }

        $this->assertSame(['site' => 'Elsewhere', 'course' => 'Competencies & maps', 'unvisited' => ''], $names);
    }

    /**
     * The recent items of another course are passed over by the card itself under "log in as" inside a course, whoever
     * made the list. The same list in a session started at the site level is the control: its first item is linked.
     *
     * @return void
     */
    public function test_a_session_confined_to_a_course_links_no_activity_of_another(): void {
        $this->resetAfterTest();
        [$course, $student, $pages] = $this->course_with_pages();
        [$other, , $otherpages] = $this->course_with_pages();
        self::getDataGenerator()->enrol_user($student->id, $other->id, 'student');
        $elsewhere = (object) ['courseid' => $other->id, 'cmid' => $otherpages[0]->cmid];
        $here = (object) ['courseid' => $course->id, 'cmid' => $pages[1]->cmid];
        $address = static fn(\stdClass $item): string =>
            (new \core\url('/mod/page/view.php', ['id' => $item->cmid]))->out(false);

        $this->setAdminUser();
        \core\session\manager::loginas((int) $student->id, \context_system::instance(), false);
        $this->assertSame($address($elsewhere), drawersummary::from_recent_items([$elsewhere, $here])['url'], 'Control.');

        $this->setAdminUser();
        \core\session\manager::loginas((int) $student->id, \context_course::instance($course->id), false);
        $this->assertTrue(
            get_fast_modinfo($other->id)->get_cm($elsewhere->cmid)->uservisible,
            'Precondition: the activity itself would let the person in.'
        );
        $this->assertSame($address($here), drawersummary::from_recent_items([$elsewhere, $here])['url']);
        $this->assertNull(drawersummary::from_recent_items([$elsewhere]));
    }

    /**
     * The block switched off is a block with nothing to say.
     *
     * @return void
     */
    public function test_the_recent_items_need_the_block_enabled(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $student, $pages] = $this->course_with_pages();
        $this->setUser($student);
        $this->view($course, $pages[0]);

        $this->assertCount(1, drawersummary::recent_items(), 'Control: the block is on and recorded the view.');

        $DB->set_field('block', 'visible', 0, ['name' => drawersummary::RECENT_BLOCK]);
        $this->assertSame([], drawersummary::recent_items());
    }

    /**
     * The count needs completion on for the course and the person tracked in it.
     *
     * @return void
     */
    public function test_the_count_needs_completion_on_and_a_tracked_person(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $student] = $this->course_with_pages();
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'editingteacher');

        // The count is asked for the session's own user, whose view of the course module is what core counts.
        $this->setUser($student);
        $this->assertSame(['completed' => 0, 'total' => 2], drawersummary::completion($course, (int) $student->id), 'Control.');
        $this->setUser($teacher);
        $this->assertNull(drawersummary::completion($course, (int) $teacher->id), 'A teacher is not tracked.');
        $this->setUser($student);

        // The modules keep their completion settings; only the course's switch goes off.
        $DB->set_field('course', 'enablecompletion', 0, ['id' => $course->id]);
        rebuild_course_cache($course->id, true);
        $course = get_course($course->id);
        $this->assertNotEmpty((new \completion_info($course))->get_activities(), 'Precondition: the modules still track.');
        $this->assertNull(drawersummary::completion($course, (int) $student->id));
    }

    /**
     * The delegate loads the completion library itself: a web service request loads none.
     *
     * In this process the library is always loaded by the time a test can make a course (the data
     * generator requires course/lib.php, which requires it), so only the spelling can be pinned, and it
     * is pinned inside the one method that needs it.
     *
     * @return void
     */
    public function test_the_completion_library_is_required_where_it_is_used(): void {
        $method = new \ReflectionMethod(drawersummary::class, 'completion');
        $lines = file($method->getFileName());
        $body = implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));

        $this->assertStringContainsString("require_once(\$CFG->libdir . '/completionlib.php');", $body);
    }

    /**
     * The summary is the card alone: the drawer counts nothing about the person (D77), so the number of courses in
     * progress and its sentence are neither computed nor returned.
     *
     * The force is on: the person has a course in progress, which the summary once counted.
     *
     * @return void
     */
    public function test_the_summary_is_the_card_alone(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $now = time();
        $running = $generator->create_course(['startdate' => $now - DAYSECS, 'enddate' => $now + WEEKSECS]);
        $student = $generator->create_and_enrol($running, 'student');
        $DB->insert_record('user_lastaccess', ['userid' => $student->id, 'courseid' => $running->id, 'timeaccess' => $now]);
        $this->setUser($student);

        $summary = drawersummary::build();

        $this->assertSame(['resume'], array_keys($summary));
        $this->assertTrue($summary['resume']['hasitem'], 'Control: the card was built.');
    }
    /**
     * The card says which kind of course it leads into, for the glyph on its tile: the course's page model, read
     * from its landing fields, and a course for one that chose none. Both cards carry it, the activity's and the
     * course's, and the empty card carries none.
     *
     * @return void
     */
    public function test_the_card_names_the_kind_of_its_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        [$course, $student, $pages] = $this->course_with_pages();
        $courseid = (int) $course->id;
        $model = 'customfield_' . landingfields::SHORTNAME_MODEL;

        $this->assertSame('', drawersummary::empty_resume()['kind']);
        $this->assertSame('course', drawersummary::kind($courseid), 'No model chosen: a course.');
        course_handler::create()->instance_form_save((object) ['id' => $courseid, $model => landingfields::MODEL_EVENT]);
        $this->assertSame('event', drawersummary::kind($courseid));
        course_handler::create()->instance_form_save((object) ['id' => $courseid, $model => landingfields::MODEL_TRAIL]);
        $this->assertSame('trail', drawersummary::kind($courseid));

        $this->setUser($student);
        $DB->insert_record('user_lastaccess', ['userid' => $student->id, 'courseid' => $courseid, 'timeaccess' => time()]);
        $card = drawersummary::resume();
        $this->assertSame((new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false), $card['url'], 'Control.');
        $this->assertSame('trail', $card['kind'], 'The course card.');

        $this->view($course, $pages[0]);
        $card = drawersummary::resume();
        $this->assertStringContainsString('/mod/page/view.php', $card['url'], 'Control: the activity card.');
        $this->assertSame('trail', $card['kind'], 'The activity card names its course\'s kind.');
    }
}
