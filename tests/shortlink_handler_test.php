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
 * Theme Dimensions - Tests for the shortlink handler
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions;

use theme_dimensions\local\landing\links;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the shortlink handler.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(shortlink_handler::class)]
final class shortlink_handler_test extends \advanced_testcase {
    /**
     * Forget what local_unlistedcourses memoised, as a new request would.
     */
    protected function setUp(): void {
        parent::setUp();
        \local_unlistedcourses\discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
    }

    /**
     * A course in a discoverability state, set by the administrator; the session is left as it was.
     *
     * @param int $state A discoverability::STATE_* constant.
     * @return \stdClass The course.
     */
    private function course_in(int $state): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        if ($state !== \local_unlistedcourses\discoverability::STATE_DEFAULT) {
            $current = $GLOBALS['USER'];
            $this->setAdminUser();
            \local_unlistedcourses\discoverability::set_state((int) $course->id, $state);
            $this->setUser($current);
        }
        \local_unlistedcourses\discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        return $course;
    }

    /**
     * The handler answers the two link types this theme mints, and core finds it by name.
     */
    public function test_it_answers_the_theme_types_only(): void {
        $this->resetAfterTest();
        $course = $this->course_in(\local_unlistedcourses\discoverability::STATE_PUBLIC);
        $handler = \core\di::get(shortlink_handler::class);

        $this->assertInstanceOf(\core\shortlink_handler_interface::class, $handler);
        $this->assertSame([links::LINKTYPE, links::LINKTYPE_GUEST], $handler->get_valid_linktypes());
        $this->assertNull($handler->process_shortlink('view', (string) $course->id));
        $this->assertNotNull($handler->process_shortlink(links::LINKTYPE, (string) $course->id));
        $this->assertNotNull($handler->process_shortlink(links::LINKTYPE_GUEST, (string) $course->id));
    }

    /**
     * The guest entry's code is answered with the page asking for the guest entry, the landing page's without it.
     */
    public function test_the_guest_type_answers_with_the_guest_entry(): void {
        $this->resetAfterTest();
        $course = $this->course_in(\local_unlistedcourses\discoverability::STATE_PUBLIC);
        $handler = new shortlink_handler();

        $guest = $handler->process_shortlink(links::LINKTYPE_GUEST, (string) $course->id);
        $this->assertSame(links::guest_page((int) $course->id)->out(false), $guest->out(false));
        $this->assertSame('1', $guest->param(links::GUEST_PARAM));

        $page = $handler->process_shortlink(links::LINKTYPE, (string) $course->id);
        $this->assertNull($page->param(links::GUEST_PARAM), 'The landing page code is the plain page.');
    }

    /**
     * The guest entry's code is refused for what is not a course, like the landing page's.
     */
    public function test_the_guest_type_refuses_what_is_not_a_course(): void {
        global $DB;
        $this->resetAfterTest();
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 1000;

        $this->assertNull((new shortlink_handler())->process_shortlink(links::LINKTYPE_GUEST, (string) $missing));
        $this->assertNull((new shortlink_handler())->process_shortlink(links::LINKTYPE_GUEST, 'abc'));
    }

    /**
     * A public course is answered with the page's canonical address, to a visitor and to an account.
     */
    public function test_it_answers_with_the_page_of_a_public_course(): void {
        $this->resetAfterTest();
        $course = $this->course_in(\local_unlistedcourses\discoverability::STATE_PUBLIC);

        $this->setUser(null);
        $url = (new shortlink_handler())->process_shortlink(links::LINKTYPE, (string) $course->id);
        $this->assertSame(links::page((int) $course->id)->out(false), $url->out(false));

        $this->setUser($this->getDataGenerator()->create_user());
        $url = (new shortlink_handler())->process_shortlink(links::LINKTYPE, (string) $course->id);
        $this->assertSame(links::page((int) $course->id)->out(false), $url->out(false));
    }

    /**
     * A visitor or the guest following a code of a course that is not public gets the answer an unknown code gets.
     *
     * Otherwise a redirect where an unknown code gets a 404 would tell a stranger which codes name a course. The
     * control is the same visitor and the same guest answered once the course is public, and a logged-in account
     * answered for the listed course.
     */
    public function test_a_visitor_and_the_guest_are_refused_a_course_that_is_not_public(): void {
        $this->resetAfterTest();
        $course = $this->course_in(\local_unlistedcourses\discoverability::STATE_DEFAULT);
        $handler = new shortlink_handler();

        foreach ([links::LINKTYPE, links::LINKTYPE_GUEST] as $type) {
            $this->setUser(null);
            $this->assertNull($handler->process_shortlink($type, (string) $course->id), "{$type}: a visitor.");
            $this->setGuestUser();
            $this->assertNull($handler->process_shortlink($type, (string) $course->id), "{$type}: the guest.");
        }
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertNotNull(
            $handler->process_shortlink(links::LINKTYPE, (string) $course->id),
            'Control: an account follows the listed course\'s code.'
        );

        $this->setAdminUser();
        \local_unlistedcourses\discoverability::set_state(
            (int) $course->id,
            \local_unlistedcourses\discoverability::STATE_PUBLIC
        );
        \local_unlistedcourses\discoverability::reset_caches();
        $this->setUser(null);
        $this->assertNotNull($handler->process_shortlink(links::LINKTYPE, (string) $course->id), 'Control: public, a visitor.');
        $this->setGuestUser();
        $this->assertNotNull($handler->process_shortlink(links::LINKTYPE, (string) $course->id), 'Control: the guest.');
    }

    /**
     * An account following a code of a course it would be ghosted off gets the answer an unknown code gets.
     *
     * The control is an enrolled account, which the same unlisted course does not ghost, following the same code.
     */
    public function test_an_account_is_refused_a_course_it_would_be_ghosted_off(): void {
        $this->resetAfterTest();
        $course = $this->course_in(\local_unlistedcourses\discoverability::STATE_UNLISTED);
        $handler = new shortlink_handler();
        $member = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($member->id, $course->id);

        $this->setUser($this->getDataGenerator()->create_user());
        \local_unlistedcourses\access::reset_caches();
        $this->assertNull($handler->process_shortlink(links::LINKTYPE, (string) $course->id));
        $this->assertNull($handler->process_shortlink(links::LINKTYPE_GUEST, (string) $course->id));

        $this->setUser($member);
        \local_unlistedcourses\access::reset_caches();
        $this->assertNotNull($handler->process_shortlink(links::LINKTYPE, (string) $course->id), 'Control: the member follows it.');
    }

    /**
     * What is not a course is answered null, which the route turns into a not-found page.
     */
    public function test_it_refuses_what_is_not_a_course(): void {
        global $DB;
        $this->resetAfterTest();
        $handler = new shortlink_handler();
        $missing = (int) $DB->get_field_sql('SELECT MAX(id) FROM {course}') + 1000;

        $this->assertNull($handler->process_shortlink(links::LINKTYPE, 'abc'));
        $this->assertNull($handler->process_shortlink(links::LINKTYPE, '0'));
        $this->assertNull($handler->process_shortlink(links::LINKTYPE, '-1'));
        $this->assertNull($handler->process_shortlink(links::LINKTYPE, '1.5'));
        $this->assertNull($handler->process_shortlink(links::LINKTYPE, (string) $missing));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertNull($handler->process_shortlink(links::LINKTYPE, (string) $missing), 'Nor to an account.');
    }
}
