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
 * Theme Dimensions - Whose "My programs" the theme draws, and which lists it leaves to tool_muprog.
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
 * Every refusal of {@see learnerlist::decide()} beside the learner's own list, which the same test draws, and the
 * allowlist of the theme's own filter parameter.
 *
 * The fixtures are tool_muprog's own (its generator), so the tests skip where it is not installed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(learnerlist::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(programs::class)]
final class learnerlist_test extends \advanced_testcase {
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

    #[\Override]
    protected function tearDown(): void {
        unset($_GET[learnerlist::PARAM], $_POST[learnerlist::PARAM]);
        parent::tearDown();
    }

    /**
     * muprog's "My programs" as its script leaves it before the header: the context of the user whose list it is, and
     * the address muprog sets (`userid` only when it was asked for).
     *
     * @param int $pageuserid The user muprog set the page's context to.
     * @param bool $withuserid Whether the address names the user.
     * @param string $theme The page's theme.
     * @param string $pagetype The page type.
     * @param string $layout The page layout muprog sets.
     * @return \moodle_page
     */
    private function page(
        int $pageuserid,
        bool $withuserid = false,
        string $theme = learnerlist::THEME,
        string $pagetype = learnerlist::PAGETYPE,
        string $layout = 'report'
    ): \moodle_page {
        $page = new \moodle_page();
        $page->set_context(\core\context\user::instance($pageuserid));
        $page->set_url('/admin/tool/muprog/my/index.php', $withuserid ? ['userid' => $pageuserid] : []);
        $page->set_pagetype($pagetype);
        $page->set_pagelayout($layout);
        $page->force_theme($theme);
        return $page;
    }

    /**
     * Another user's list (a manager looking at a learner's programs, the address's `userid`) keeps muprog's page, even
     * for somebody allocated to the same program and for the administrator; the learner's own list is drawn, with or
     * without their own `userid` in the address.
     *
     * @return void
     */
    public function test_another_users_list_is_never_drawn(): void {
        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $other = $generator->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);
        $this->allocate($program, $other);

        $this->become($learner);
        $own = learnerlist::decide($this->page((int) $learner->id), time());
        $this->assertNotNull($own, 'The control: the learner\'s own list is drawn.');
        $this->assertSame([(int) $program->id], array_column($own['programs'], 'id'));
        $this->assertNotNull(learnerlist::decide($this->page((int) $learner->id, true), time()), 'Their own userid too.');

        $this->assertNull(learnerlist::decide($this->page((int) $other->id, true), time()));

        $admin = get_admin();
        $this->allocate($program, $admin);
        $this->become($admin);
        $this->assertNotNull(learnerlist::decide($this->page((int) $admin->id), time()), 'The administrator\'s own list.');
        $this->assertNull(learnerlist::decide($this->page((int) $learner->id, true), time()));
    }

    /**
     * A visitor, the guest, another page and another theme keep muprog's list; the learner's own list under this theme
     * is drawn.
     *
     * @return void
     */
    public function test_only_a_real_account_on_muprogs_list_under_this_theme_is_drawn(): void {
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Alpha', [['attendance' => 'Aula']]);
        $this->allocate($program, $learner);
        $userid = (int) $learner->id;

        $this->become($learner);
        $this->assertNotNull(learnerlist::decide($this->page($userid), time()), 'The control.');
        $this->assertNull(learnerlist::decide($this->page($userid, false, 'boost'), time()));
        $this->assertNull(learnerlist::decide($this->page($userid, false, learnerlist::THEME, learnerpage::PAGETYPE), time()));

        $this->become(null);
        $this->assertNull(learnerlist::decide($this->page($userid), time()));
        $this->become(guest_user());
        $this->assertNull(learnerlist::decide($this->page((int) guest_user()->id), time()));
    }

    /**
     * A learner with no program the reader can draw (a draft program, an archived allocation) keeps muprog's list,
     * beside the same learner once a program is live.
     *
     * @return void
     */
    public function test_a_list_with_no_card_to_draw_is_left_to_muprog(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        $draft = $this->shaped('Draft', [['attendance' => 'Aula']]);
        $this->allocate($draft, $learner);
        $old = $this->shaped('Old', [['attendance' => 'Aula']]);
        $archived = $this->allocate($old, $learner);

        $this->become($learner);
        $this->assertNotNull(learnerlist::decide($this->page((int) $learner->id), time()), 'Precondition: both are live.');

        $DB->set_field('tool_muprog_program', 'draft', 1, ['id' => $draft->id]);
        $DB->set_field('tool_muprog_allocation', 'archived', 1, ['id' => $archived->id]);
        self::forget();
        $this->assertNull(learnerlist::decide($this->page((int) $learner->id), time()));

        $DB->set_field('tool_muprog_program', 'draft', 0, ['id' => $draft->id]);
        self::forget();
        $this->assertNotNull(learnerlist::decide($this->page((int) $learner->id), time()), 'The control.');
    }

    /**
     * The theme's own parameter chooses the completed programs only when it names them exactly; anything else, its
     * absence included, reads as the default, the programs in progress.
     *
     * @return void
     */
    public function test_the_filter_reads_completed_only_when_named(): void {
        $this->assertTrue(learnerlist::completed(learnerlist::COMPLETED));
        foreach (['', 'inprogress', 'Completed', 'all', 'completed2', 'complete', 'completedx'] as $raw) {
            $this->assertFalse(learnerlist::completed($raw), "'{$raw}' reads as the default.");
        }

        $learner = self::getDataGenerator()->create_user();
        $open = $this->shaped('Open', [['attendance' => 'Aula']]);
        $this->allocate($open, $learner);
        $done = $this->shaped('Done', [['attendance' => 'Aula']]);
        $allocation = $this->allocate($done, $learner);
        $this->dated($allocation, ['timecompleted' => time() - DAYSECS]);

        $this->become($learner);
        $page = $this->page((int) $learner->id);
        $_GET[learnerlist::PARAM] = learnerlist::COMPLETED;
        $answer = learnerlist::decide($page, time());
        $this->assertTrue($answer['completed']);
        $this->assertSame([(int) $done->id], array_column($answer['programs'], 'id'), 'The control: named, it chooses.');

        foreach (['all', 'COMPLETED', 'archived'] as $raw) {
            $_GET[learnerlist::PARAM] = $raw;
            $answer = learnerlist::decide($page, time());
            $this->assertFalse($answer['completed'], "'{$raw}' reads as the default.");
            $this->assertSame([(int) $open->id], array_column($answer['programs'], 'id'));
        }
    }

    /**
     * The theme's parameter is read as one scalar, where core reads it first: an array (`?dimprograms[]=completed`),
     * which core's optional_param() refuses with an exception, reads as the default list and throws nothing, and a
     * posted value wins over the address's. The control is the string `completed`, which chooses the completed list.
     *
     * Audit R7-A2.
     *
     * @return void
     */
    public function test_the_filter_parameter_is_read_as_a_scalar_only(): void {
        $learner = self::getDataGenerator()->create_user();
        $open = $this->shaped('Open', [['attendance' => 'Aula']]);
        $this->allocate($open, $learner);
        $done = $this->shaped('Done', [['attendance' => 'Aula']]);
        $this->dated($this->allocate($done, $learner), ['timecompleted' => time() - DAYSECS]);

        $this->become($learner);
        $page = $this->page((int) $learner->id);
        $_GET[learnerlist::PARAM] = learnerlist::COMPLETED;
        $this->assertTrue(learnerlist::decide($page, time())['completed'], 'The control: the string chooses.');

        $_GET[learnerlist::PARAM] = [learnerlist::COMPLETED];
        $answer = learnerlist::decide($page, time());
        $this->assertFalse($answer['completed'], 'An array reads as the default list.');
        $this->assertSame([(int) $open->id], array_column($answer['programs'], 'id'));

        $_GET[learnerlist::PARAM] = learnerlist::COMPLETED;
        $_POST[learnerlist::PARAM] = ['x' => learnerlist::COMPLETED];
        $this->assertFalse(learnerlist::decide($page, time())['completed'], 'A posted array is read first, as core does.');
        $_POST[learnerlist::PARAM] = 'inprogress';
        $this->assertFalse(learnerlist::decide($page, time())['completed'], 'A posted string wins over the address.');
        $_GET[learnerlist::PARAM] = 'inprogress';
        $_POST[learnerlist::PARAM] = learnerlist::COMPLETED;
        $this->assertTrue(learnerlist::decide($page, time())['completed'], 'The control: posted, it chooses.');
    }

    /**
     * A page that is no longer muprog's list keeps its own drawing: the error page core prints after an exception
     * (its address replaced by the site's root, the page type kept) and a redirect page (layout `redirect`). The
     * control is the same page object as muprog's script leaves it, which is drawn.
     *
     * Audit R7-A2.
     *
     * @return void
     */
    public function test_an_error_or_redirect_page_is_never_drawn(): void {
        $learner = self::getDataGenerator()->create_user();
        $this->allocate($this->shaped('Alpha', [['attendance' => 'Aula']]), $learner);
        $userid = (int) $learner->id;

        $this->become($learner);
        $this->assertNotNull(learnerlist::decide($this->page($userid), time()), 'The control: muprog\'s list is drawn.');

        $error = $this->page($userid);
        $error->set_url('/');
        $this->assertSame(learnerlist::PAGETYPE, $error->pagetype, 'Precondition: the page type survives the new address.');
        $this->assertNull(learnerlist::decide($error, time()));

        $other = $this->page($userid);
        $other->set_url('/admin/tool/muprog/my/program.php', ['id' => 1]);
        $this->assertNull(learnerlist::decide($other, time()), 'Another script\'s address.');

        $page = $this->page($userid, false, learnerlist::THEME, learnerlist::PAGETYPE, 'redirect');
        $this->assertNull(learnerlist::decide($page, time()), 'Layout redirect.');
        $page = $this->page($userid, false, learnerlist::THEME, learnerlist::PAGETYPE, 'embedded');
        $this->assertNull(learnerlist::decide($page, time()), 'Layout embedded.');

        $nourl = new \moodle_page();
        $nourl->set_context(\core\context\user::instance($userid));
        $nourl->set_pagetype(learnerlist::PAGETYPE);
        $nourl->set_pagelayout('report');
        $nourl->force_theme(learnerlist::THEME);
        $this->assertNull(learnerlist::decide($nourl, time()), 'A page with no address of its own.');
    }

    /**
     * A course-scoped "log in as" session keeps muprog's list: the learner's programs reach beyond the course the
     * session is confined to. The control is the same learner in their own session; a site-wide "log in as" is not
     * confined and keeps the theme's list.
     *
     * Audit R7-A1.
     *
     * @return void
     */
    public function test_a_course_scoped_login_as_session_keeps_muprogs_list(): void {
        $learner = self::getDataGenerator()->create_user();
        $this->allocate($this->shaped('Alpha', [['attendance' => 'Aula']]), $learner);
        $course = self::getDataGenerator()->create_course();
        $userid = (int) $learner->id;

        $this->become($learner);
        $answer = null;
        $reads = $this->muprog_reads(function () use (&$answer, $userid): void {
            $answer = learnerlist::decide($this->page($userid), time());
        });
        $this->assertNotNull($answer, 'The control: the learner\'s own session.');
        $this->assertNotEmpty($reads, 'The control reads tool_muprog\'s tables.');
        $this->assertNotNull(programs::mine(false, time()));

        $this->setAdminUser();
        \core\session\manager::loginas($userid, \core\context\course::instance($course->id));
        self::forget();
        $this->assertSame((int) $course->id, \theme_dimensions\local\calendar\scope::loginas_course(), 'Precondition.');
        $answer = false;
        $reads = $this->muprog_reads(function () use (&$answer, $userid): void {
            $answer = learnerlist::decide($this->page($userid), time());
        });
        $this->assertNull($answer);
        $this->assertSame([], $reads, 'The decision refuses before it reads a program.');
        $this->assertNull(programs::mine(false, time()), 'The reader refuses on its own too.');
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
     * A site-wide "log in as" session is not confined to a course: the theme's list is drawn, as for the learner.
     *
     * Audit R7-A1 (its scope).
     *
     * @return void
     */
    public function test_a_site_wide_login_as_session_keeps_the_themes_list(): void {
        $learner = self::getDataGenerator()->create_user();
        $this->allocate($this->shaped('Alpha', [['attendance' => 'Aula']]), $learner);
        $userid = (int) $learner->id;

        $this->setAdminUser();
        \core\session\manager::loginas($userid, \core\context\system::instance());
        self::forget();
        $this->assertSame(0, \theme_dimensions\local\calendar\scope::loginas_course(), 'Precondition.');
        $this->assertNotNull(learnerlist::decide($this->page($userid), time()));
    }

    /**
     * Change an allocation's dates in place, with no sync: the reader reads the row as it is.
     *
     * @param \stdClass $allocation The allocation.
     * @param array $dates Column => value.
     * @return void
     */
    private function dated(\stdClass $allocation, array $dates): void {
        global $DB;

        foreach ($dates as $column => $value) {
            $DB->set_field('tool_muprog_allocation', $column, $value, ['id' => $allocation->id]);
        }
    }
}
