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
        unset($_GET[learnerlist::PARAM]);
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
     * @return \moodle_page
     */
    private function page(
        int $pageuserid,
        bool $withuserid = false,
        string $theme = learnerlist::THEME,
        string $pagetype = learnerlist::PAGETYPE
    ): \moodle_page {
        $page = new \moodle_page();
        $page->set_context(\core\context\user::instance($pageuserid));
        $page->set_url('/admin/tool/muprog/my/index.php', $withuserid ? ['userid' => $pageuserid] : []);
        $page->set_pagetype($pagetype);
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
