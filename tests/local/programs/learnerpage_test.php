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
 * Theme Dimensions - Whose program page the theme draws, and which pages it leaves to tool_muprog.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\category\fixture;
use theme_dimensions\local\programfixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../category/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/programshapes.php');

/**
 * Every refusal of {@see learnerpage::decide()} beside the learner's own page, which the same test draws.
 *
 * The fixtures are tool_muprog's own (its generator), so the tests skip where it is not installed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(learnerpage::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(programs::class)]
final class learnerpage_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget();
        $this->programs_or_skip();
    }

    /**
     * muprog's program page as its script leaves it before the header: the context of the user whose page it is.
     *
     * @param int $programid The program id in the address.
     * @param int $pageuserid The user muprog set the page's context to.
     * @param string $theme The page's theme.
     * @param string $pagetype The page type.
     * @param string $layout The page layout muprog sets.
     * @return \moodle_page
     */
    private function page(
        int $programid,
        int $pageuserid,
        string $theme = learnerpage::THEME,
        string $pagetype = learnerpage::PAGETYPE,
        string $layout = 'report'
    ): \moodle_page {
        $page = new \moodle_page();
        $page->set_context(\core\context\user::instance($pageuserid));
        $page->set_url('/admin/tool/muprog/my/program.php', ['id' => $programid]);
        $page->set_pagetype($pagetype);
        $page->set_pagelayout($layout);
        $page->force_theme($theme);
        return $page;
    }

    /**
     * Another user's page (a manager looking at a learner's program, the address's `userid`) keeps muprog's page, even
     * for somebody allocated to the same program; the learner's own page is drawn.
     *
     * @return void
     */
    public function test_another_users_page_is_never_drawn(): void {
        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $other = $generator->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);
        $this->allocate($program, $other);

        $this->become($learner);
        $own = learnerpage::decide($this->page((int) $program->id, (int) $learner->id), time());
        $this->assertNotNull($own, 'The control: the learner\'s own page is drawn.');
        $this->assertSame((int) $program->id, $own['id']);
        $this->assertSame((int) $learner->id, (int) $own['allocation']->userid);

        $this->assertNull(learnerpage::decide($this->page((int) $program->id, (int) $other->id), time()));

        $this->become(get_admin());
        $this->assertNull(learnerpage::decide($this->page((int) $program->id, (int) $learner->id), time()));
    }

    /**
     * An archived allocation, an archived program, a draft program and no allocation keep muprog's page, each beside
     * the live control drawn in the same test.
     *
     * @return void
     */
    public function test_a_page_the_reader_does_not_answer_is_left_to_muprog(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $live = $this->shaped('Live', [['attendance' => 'Aula']]);
        $this->allocate($live, $learner);
        $oldallocation = $this->shaped('Old allocation', [['attendance' => 'Aula']]);
        $archived = $this->allocate($oldallocation, $learner);
        $oldprogram = $this->shaped('Old program', [['attendance' => 'Aula']]);
        $this->allocate($oldprogram, $learner);
        $draft = $this->shaped('Draft', [['attendance' => 'Aula']]);
        $this->allocate($draft, $learner);
        $notmine = $this->shaped('Not mine', [['attendance' => 'Aula']]);

        $this->become($learner);
        $decide = fn(\stdClass $program): ?array => learnerpage::decide(
            $this->page((int) $program->id, (int) $learner->id),
            time()
        );
        foreach ([$live, $oldallocation, $oldprogram, $draft] as $program) {
            $this->assertNotNull($decide($program), "Precondition: {$program->fullname} is drawn while it is live.");
        }

        $DB->set_field('tool_muprog_allocation', 'archived', 1, ['id' => $archived->id]);
        $DB->set_field('tool_muprog_program', 'archived', 1, ['id' => $oldprogram->id]);
        $DB->set_field('tool_muprog_program', 'draft', 1, ['id' => $draft->id]);
        self::forget();

        $this->assertNotNull($decide($live), 'The control stays drawn.');
        $this->assertNull($decide($oldallocation));
        $this->assertNull($decide($oldprogram));
        $this->assertNull($decide($draft));
        $this->assertNull($decide($notmine));
        $this->assertNull(learnerpage::decide($this->page(0, (int) $learner->id), time()));
    }

    /**
     * A visitor, the guest, another page and another theme keep muprog's page; the learner's own page under this
     * theme is drawn.
     *
     * @return void
     */
    public function test_only_a_real_account_on_muprogs_page_under_this_theme_is_drawn(): void {
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);
        $id = (int) $program->id;
        $userid = (int) $learner->id;

        $this->become($learner);
        $this->assertNotNull(learnerpage::decide($this->page($id, $userid), time()), 'The control.');
        $this->assertNull(learnerpage::decide($this->page($id, $userid, 'boost'), time()));
        $this->assertNull(learnerpage::decide($this->page($id, $userid, learnerpage::THEME, 'admin-tool-muprog-my-index'), time()));

        $this->become(null);
        $this->assertNull(learnerpage::decide($this->page($id, $userid), time()));
        $this->become(guest_user());
        $this->assertNull(learnerpage::decide($this->page($id, $userid), time()));
    }

    /**
     * A page that is no longer muprog's program page keeps its own drawing: the error page core prints after an
     * exception (its address replaced, the page type kept; here another script's address that still names the
     * program, so only the address can refuse it) and a redirect page (layout `redirect`). The control is muprog's own
     * page, which is drawn.
     *
     * Audit R7-A2.
     *
     * @return void
     */
    public function test_an_error_or_redirect_page_is_never_drawn(): void {
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);
        $id = (int) $program->id;
        $userid = (int) $learner->id;

        $this->become($learner);
        $this->assertNotNull(learnerpage::decide($this->page($id, $userid), time()), 'The control: muprog\'s page is drawn.');

        $error = $this->page($id, $userid);
        $error->set_url('/');
        $this->assertSame(learnerpage::PAGETYPE, $error->pagetype, 'Precondition: the page type survives the new address.');
        $this->assertNull(learnerpage::decide($error, time()));

        $other = $this->page($id, $userid);
        $other->set_url('/admin/tool/muprog/my/index.php', ['id' => $id]);
        $this->assertNull(learnerpage::decide($other, time()), 'Another script\'s address naming the program.');

        $page = $this->page($id, $userid, learnerpage::THEME, learnerpage::PAGETYPE, 'redirect');
        $this->assertNull(learnerpage::decide($page, time()), 'Layout redirect.');
        $page = $this->page($id, $userid, learnerpage::THEME, learnerpage::PAGETYPE, 'popup');
        $this->assertNull(learnerpage::decide($page, time()), 'Layout popup.');
    }

    /**
     * A course-scoped "log in as" session keeps muprog's page: the theme's page would show progress of courses
     * outside the course the session is confined to, and the certificate's address. The reader and the certificate
     * refuse on their own too. The control is the same learner in their own session, in the same test.
     *
     * Audit R7-A1.
     *
     * @return void
     */
    public function test_a_course_scoped_login_as_session_keeps_muprogs_page(): void {
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);
        $course = self::getDataGenerator()->create_course();
        $id = (int) $program->id;
        $userid = (int) $learner->id;

        $this->become($learner);
        $answer = null;
        $reads = $this->muprog_reads(function () use (&$answer, $id, $userid): void {
            $answer = learnerpage::decide($this->page($id, $userid), time());
        });
        $this->assertNotNull($answer, 'The control: the learner\'s own session.');
        $this->assertNotEmpty($reads, 'The control reads tool_muprog\'s tables.');
        $this->assertNotNull(programs::page($id, time()));

        $this->setAdminUser();
        \core\session\manager::loginas($userid, \core\context\course::instance($course->id));
        self::forget();
        $this->assertSame((int) $course->id, \theme_dimensions\local\calendar\scope::loginas_course(), 'Precondition.');
        $answer = false;
        $reads = $this->muprog_reads(function () use (&$answer, $id, $userid): void {
            $answer = learnerpage::decide($this->page($id, $userid), time());
        });
        $this->assertNull($answer);
        $this->assertSame([], $reads, 'The decision refuses before it reads a program.');
        $this->assertNull(programs::page($id, time()), 'The reader refuses on its own too.');
    }

    /**
     * The statements a call makes against tool_muprog's tables, captured from the database's debug output.
     *
     * @param callable $run The call.
     * @return array The statements' table names, one per read.
     */
    private function muprog_reads(callable $run): array {
        global $DB;
        $DB->set_debug(true);
        ob_start();
        try {
            $run();
        } finally {
            $output = (string) ob_get_clean();
            $DB->set_debug(false);
        }
        preg_match_all('/\b' . preg_quote($DB->get_prefix(), '/') . 'tool_muprog_\w+/', $output, $found);
        return $found[0];
    }

    /**
     * A program with more items than the reader draws keeps muprog's page, whose table shows them all.
     *
     * @return void
     */
    public function test_a_program_the_reader_cuts_is_left_to_muprog(): void {
        $learner = self::getDataGenerator()->create_user();
        $items = [];
        for ($i = 1; $i <= programs::STEPS; $i++) {
            $items[] = ['attendance' => 'Step ' . $i];
        }
        $long = $this->shaped('Long', $items, [], 'allinanyorder');
        $this->allocate($long, $learner);

        $this->become($learner);
        $this->assertNotNull(learnerpage::decide($this->page((int) $long->id, (int) $learner->id), time()), 'The control.');

        $this->setAdminUser();
        $top = \tool_muprog\local\program::load_content($long->id);
        $top->append_attendance($top, ['fullname' => 'One more']);
        $this->become($learner);
        $this->assertNull(learnerpage::decide($this->page((int) $long->id, (int) $learner->id), time()));
    }
}
