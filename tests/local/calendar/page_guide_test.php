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
 * Theme Dimensions - Tests for the calendar page's Guide view
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\output\calendar_page;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * The Guide view in the page's vocabulary: an account's only while the site offers it, its day, its grouping and its
 * zoom read as navigation, anything else read as the defaults, and its first paint one day's answer.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(page::class)]
#[CoversClass(calendar_page::class)]
final class page_guide_test extends \advanced_testcase {
    use fixture;

    /**
     * Every test writes the configuration.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Forget the request parameters a test set, and the router a test built.
     *
     * @return void
     */
    protected function tearDown(): void {
        $_GET = [];
        \core\di::reset_container();
        self::forget_calendar();
        parent::tearDown();
    }

    /**
     * The page for a request, as a new request would draw it: its props and its template context.
     *
     * @param array $get The query.
     * @return array [the answer, the props, the context].
     */
    private function draw(array $get): array {
        global $PAGE;

        self::forget_calendar();
        $_GET = $get;
        $PAGE = new \moodle_page();
        $answer = page::handle();
        $this->assertNull($answer->redirect, 'A page, not a redirect.');
        return [$answer, $answer->page->props(), $answer->page->export_for_template($PAGE->get_renderer('core'))];
    }

    /**
     * The view is the Guide for exactly `guide`, for a real account while the site offers it; for the guest, nobody,
     * the setting off, or any other spelling, the address reads as the month. Never set, the setting reads on.
     *
     * @return void
     */
    public function test_the_guide_is_an_accounts_only(): void {
        $this->setUser(self::getDataGenerator()->create_user());
        $_GET = [page::PARAM_VIEW => 'guide'];
        $this->assertTrue(page::guide_offered(), 'Never set reads as on.');
        $this->assertSame(page::VIEW_GUIDE, page::view_from_request(), 'The control: an account gets the view.');
        foreach (['Guide', 'guides', "guide\n", ' guide', 'grade', ''] as $other) {
            $_GET = [page::PARAM_VIEW => $other];
            $this->assertSame(page::VIEW_MONTH, page::view_from_request(), "view={$other}");
        }
        $_GET = [page::PARAM_VIEW => ['guide']];
        $this->assertSame(page::VIEW_MONTH, page::view_from_request(), 'A list is dropped, never refused.');

        $_GET = [page::PARAM_VIEW => 'guide'];
        $this->setGuestUser();
        $this->assertFalse(page::guide_offered());
        $this->assertSame(page::VIEW_MONTH, page::view_from_request(), 'The guest.');
        $this->setUser(null);
        $this->assertFalse(page::guide_offered());
        $this->assertSame(page::VIEW_MONTH, page::view_from_request(), 'Nobody.');

        $this->setUser(self::getDataGenerator()->create_user());
        set_config(page::GUIDE_SETTING, '0', 'theme_dimensions');
        $this->assertFalse(page::guide_enabled());
        $this->assertFalse(page::guide_offered());
        $this->assertSame(page::VIEW_MONTH, page::view_from_request(), 'The setting off.');
        foreach (['1', '', 'no', 'off'] as $on) {
            set_config(page::GUIDE_SETTING, $on, 'theme_dimensions');
            $this->assertTrue(page::guide_enabled(), "Only an explicit '0' is off: '{$on}'.");
        }
        unset_config(page::GUIDE_SETTING, 'theme_dimensions');
        $this->assertTrue(page::guide_enabled(), 'Never set reads as on.');
        $this->assertSame(page::VIEW_GUIDE, page::view_from_request(), 'The control: on again.');
    }

    /**
     * The grouping and the zoom are read as written, exactly, and anything else (another spelling, the Trilhas view's
     * zooms, a list) reads as the default: the viewer's rows, five hours. The defaults are never written: by course for
     * everybody, by category for a holder of the Guide's capability.
     *
     * @return void
     */
    public function test_unknown_group_and_zoom_read_as_the_defaults(): void {
        $this->setUser(self::getDataGenerator()->create_user());
        $groups = ['category' => 'category', 'course' => 'course', 'Category' => '', ' category' => '', 'host' => '', '' => ''];
        foreach ($groups as $raw => $read) {
            $_GET = [page::PARAM_GROUP => (string) $raw];
            $this->assertSame($read, page::group_from_request(), "group={$raw}");
        }
        $_GET = [page::PARAM_GROUP => ['category']];
        $this->assertSame('', page::group_from_request(), 'A list is dropped.');

        $zooms = ['3h' => '3h', '24h' => '24h', '5h' => '', '3H' => '', 'week' => '', 'month' => '', '8h' => '', '' => ''];
        foreach ($zooms as $raw => $read) {
            $_GET = [page::PARAM_ZOOM => (string) $raw];
            $this->assertSame($read, page::guide_zoom_from_request(), "zoom={$raw}");
        }
        $_GET = [page::PARAM_ZOOM => ['3h']];
        $this->assertSame('', page::guide_zoom_from_request(), 'A list is dropped.');
        $_GET = [page::PARAM_ZOOM => '3h'];
        $this->assertSame('', page::zoom_from_request(), 'The Trilhas view never reads a guide zoom.');
        $_GET = [page::PARAM_ZOOM => 'week'];
        $this->assertSame('', page::guide_zoom_from_request(), 'Nor the guide a Trilhas zoom.');

        $this->assertSame(
            [page::PARAM_VIEW => page::VIEW_GUIDE, page::PARAM_DAY => '2027-03-02'],
            page::guide_params('2027-03-02')
        );
        $this->assertSame(
            [
                page::PARAM_VIEW => page::VIEW_GUIDE,
                page::PARAM_DAY => '2027-03-02',
                page::PARAM_GROUP => 'category',
                page::PARAM_ZOOM => '24h',
            ],
            page::guide_params('2027-03-02', 'category', '24h')
        );
        foreach (['course', 'Category', ''] as $unknown) {
            $this->assertSame(
                [page::PARAM_VIEW => page::VIEW_GUIDE, page::PARAM_DAY => '2027-03-02'],
                page::guide_params('2027-03-02', $unknown, $unknown === '' ? '5h' : 'week'),
                "A default, or a value the page does not know, is never written: {$unknown}."
            );
        }
        // A holder's default is by category: their address writes the course rows and leaves the category rows out.
        $this->assertSame(
            [page::PARAM_VIEW => page::VIEW_GUIDE, page::PARAM_DAY => '2027-03-02', page::PARAM_GROUP => 'course'],
            page::guide_params('2027-03-02', 'course', '', page::GROUP_CATEGORY)
        );
        $this->assertSame(
            [page::PARAM_VIEW => page::VIEW_GUIDE, page::PARAM_DAY => '2027-03-02'],
            page::guide_params('2027-03-02', 'category', '', page::GROUP_CATEGORY)
        );
        $this->assertSame(page::GROUP_CATEGORY, page::guide_default_group(true));
        $this->assertSame(page::GROUP_COURSE, page::guide_default_group(false));
    }

    /**
     * The Guide's day is the day view's rule: a real day of the month's years as written, else today; the window is
     * that one day. The address spells the view, the day, the grouping and the zoom; the forward carries them; none
     * of them is state.
     *
     * @return void
     */
    public function test_the_day_group_and_zoom_are_navigation(): void {
        $this->setUser(self::getDataGenerator()->create_user());
        $today = page::today()->format('Y-m-d');

        $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_DAY => '2027-03-02'];
        $this->assertSame([page::VIEW_GUIDE, '2027-03', '', '2027-03-02', '2027-03-02', '2027-03-02'], page::span(1));
        foreach (['2027-02-30', '2027-3-2', '1899-12-31', 'today', ''] as $bad) {
            $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_DAY => $bad];
            $this->assertSame(
                [page::VIEW_GUIDE, substr($today, 0, 7), '', $today, $today, $today],
                page::span(1),
                "day={$bad} reads as today"
            );
        }
        $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_DAY => ['2027-03-02']];
        $this->assertSame($today, page::span(1)[3], 'A list is today.');

        $_GET = [
            page::PARAM_VIEW => 'guide',
            page::PARAM_DAY => '2027-03-02',
            page::PARAM_GROUP => 'category',
            page::PARAM_ZOOM => '3h',
        ];
        $this->assertSame(
            page::guide_params('2027-03-02', 'category', '3h'),
            page::span_params(page::VIEW_GUIDE, '2027-03', '', '2027-03-02')
        );
        $forwarded = page::forwarded_params();
        $this->assertSame(
            [page::VIEW_GUIDE, '2027-03-02', 'category', '3h'],
            [
                $forwarded[page::PARAM_VIEW] ?? null,
                $forwarded[page::PARAM_DAY] ?? null,
                $forwarded[page::PARAM_GROUP] ?? null,
                $forwarded[page::PARAM_ZOOM] ?? null,
            ],
            'The forward to the route carries them.'
        );
        // A holder's grouping is forwarded by its name alone: the page behind the route asks who may read it, after login.
        foreach ([page::GROUP_HOST, page::GROUP_ROOM] as $holdergroup) {
            $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_GROUP => $holdergroup];
            $this->assertSame('', page::group_from_request(), "The precondition: not a holder, {$holdergroup}.");
            $this->assertSame($holdergroup, page::forwarded_params()[page::PARAM_GROUP] ?? null, "Forwarded: {$holdergroup}.");
        }
        $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_GROUP => 'hosts', page::PARAM_ZOOM => '8h'];
        $forwarded = page::forwarded_params();
        $this->assertArrayNotHasKey(page::PARAM_GROUP, $forwarded, 'A grouping it does not know is not forwarded.');
        $this->assertArrayNotHasKey(page::PARAM_ZOOM, $forwarded, 'Nor a zoom.');
        $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_GROUP => [page::GROUP_HOST]];
        $this->assertArrayNotHasKey(page::PARAM_GROUP, page::forwarded_params(), 'Nor a list.');

        // Never state: the state reads none of it and writes none of it.
        $_GET = [page::PARAM_GROUP => 'category', page::PARAM_ZOOM => '24h'];
        $this->assertNotContains(page::PARAM_GROUP, state::STATE_PARAMS);
        $this->assertNotContains(page::PARAM_ZOOM, state::STATE_PARAMS);
        $this->assertNull(state::from_request(), 'A grouping and a zoom alone name no state.');
        $this->assertArrayNotHasKey(page::PARAM_GROUP, (new state())->query());
    }

    /**
     * The Guide's first paint embeds the one day's answer, its grouping and its zoom; the toolbar moves by the day and
     * keeps them. The month view offers the view's link; with the setting off the address reads as the month and no
     * link is drawn.
     *
     * @return void
     */
    public function test_the_first_paint_embeds_one_day(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $CFG->routerconfigured = false;
        $this->as_viewer(self::getDataGenerator()->create_user());

        [, $props, $context] = $this->draw([
            page::PARAM_VIEW => 'guide',
            page::PARAM_DAY => '2027-03-02',
            page::PARAM_GROUP => 'category',
            page::PARAM_ZOOM => '24h',
        ]);
        $this->assertSame([page::VIEW_GUIDE, '2027-03-02', '2027-03'], [$props['view'], $props['day'], $props['month']]);
        $this->assertSame(['2027-03-02', '2027-03-02'], [$props['answer']['from'], $props['answer']['to']], 'One day.');
        $this->assertSame(['offered' => true, 'group' => 'category', 'zoom' => '24h', 'holder' => false], $props['guide']);
        $this->assertSame('', $props['trails']['zoom'], 'The guide\'s zoom is not the Trilhas view\'s.');
        $url = $PAGE->url;
        $this->assertSame(
            ['guide', '2027-03-02', 'category', '24h', null],
            [$url->param('view'), $url->param('day'), $url->param('group'), $url->param('zoom'), $url->param('month')]
        );
        $this->assertTrue($context['guideview']);
        $this->assertFalse($context['monthview']);
        $this->assertFalse($context['weekview']);
        $this->assertTrue($context['guideoffered']);
        $links = ['prevurl' => '2027-03-01', 'nexturl' => '2027-03-03', 'todayurl' => page::today()->format('Y-m-d')];
        foreach ($links as $link => $day) {
            $this->assertStringContainsString('view=guide', $context[$link], $link);
            $this->assertStringContainsString('day=' . $day, $context[$link], $link);
            $this->assertStringContainsString('group=category', $context[$link], $link);
            $this->assertStringContainsString('zoom=24h', $context[$link], $link);
        }

        // The control: the month view embeds the month, and its switch links the Guide.
        [, $props, $context] = $this->draw([state::PARAM_MONTH => '2027-03']);
        $this->assertSame(page::VIEW_MONTH, $props['view']);
        $this->assertSame(['offered' => true, 'group' => '', 'zoom' => '', 'holder' => false], $props['guide']);
        $this->assertFalse($context['guideview']);
        $this->assertTrue($context['guideoffered']);
        $this->assertStringContainsString('view=guide', $context['guideurl']);

        // The site's switch takes it away: the address reads as the month, the switch draws no link.
        set_config(page::GUIDE_SETTING, '0', 'theme_dimensions');
        [, $props, $context] = $this->draw([page::PARAM_VIEW => 'guide', page::PARAM_DAY => '2027-03-02']);
        $this->assertSame(page::VIEW_MONTH, $props['view'], 'The address reads as the month.');
        $this->assertFalse($props['guide']['offered']);
        $this->assertFalse($context['guideview']);
        $this->assertFalse($context['guideoffered']);
        $this->assertNotSame(['2027-03-02', '2027-03-02'], [$props['answer']['from'], $props['answer']['to']]);
    }

    /**
     * A visitor of the public calendar never gets the Guide, whatever the address names: the visitor's page draws the
     * month, carries no guide in its props and no link in its switch. The guest goes to core's calendar, as for every
     * view.
     *
     * @return void
     */
    public function test_a_visitor_and_the_guest_never_get_the_guide(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $CFG->routerconfigured = false;
        set_config(visitor::SETTING, '1', 'theme_dimensions');
        $this->setUser(null);

        $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_DAY => '2027-03-02'];
        $PAGE = new \moodle_page();
        $answer = page::handle();
        $this->assertNull($answer->redirect, 'The control: the visitor is served the public calendar.');
        $props = $answer->page->props();
        $this->assertSame(page::VIEW_MONTH, $props['view']);
        $this->assertArrayNotHasKey('guide', $props);
        $context = $answer->page->export_for_template($PAGE->get_renderer('core'));
        $this->assertTrue($context['visitor']);
        $this->assertFalse($context['guideoffered']);
        $this->assertFalse($context['guideview']);
        $this->assertNull($PAGE->url->param('view'));

        $this->setGuestUser();
        $_GET = [page::PARAM_VIEW => 'guide', page::PARAM_DAY => '2027-03-02'];
        $PAGE = new \moodle_page();
        $this->assertSame(page::core_calendar()->out(false), page::handle()->redirect->out(false), 'The guest: core\'s.');
    }

    /**
     * A view switched to the Guide on a calendar_page built for another view is not kept: only an account's page with
     * a day draws it.
     *
     * @return void
     */
    public function test_the_renderable_keeps_the_guide_for_an_account_with_a_day(): void {
        global $CFG;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $this->setUser(self::getDataGenerator()->create_user());
        $window = window::from_iso('2027-03-02', '2027-03-02');
        $answer = [
            'from' => '2027-03-02',
            'to' => '2027-03-02',
            'truncated' => false,
            'events' => [],
            'courses' => [],
            'categories' => [],
            'days' => [],
        ];
        $build = static fn(bool $visitor, string $day): calendar_page => new calendar_page(
            '2027-03',
            '2027-03-02',
            1,
            'UTC',
            $window,
            $answer,
            new state(),
            [],
            $day,
            $visitor,
            page::VIEW_GUIDE,
            '',
            null,
            0,
            false,
            '3h',
            'category'
        );
        $props = $build(false, '2027-03-02')->props();
        $this->assertSame(page::VIEW_GUIDE, $props['view'], 'The control.');
        $this->assertSame(['offered' => true, 'group' => 'category', 'zoom' => '3h', 'holder' => false], $props['guide']);
        $this->assertSame(page::VIEW_MONTH, $build(true, '2027-03-02')->props()['view'], 'A visitor.');
        $this->assertSame(page::VIEW_MONTH, $build(false, '')->props()['view'], 'No day.');
    }

    /**
     * A holder's Guide first paint is the Guide's scope over its day: the course event of a course of their category
     * they are not in is embedded, the props say they hold the capability, and their default rows (by category) are
     * not written. The same holder's month, drawn by the same page, embeds no such event: only the Guide adds.
     *
     * @return void
     */
    public function test_a_holders_first_paint_adds_their_courses_in_the_guide_alone(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $CFG->routerconfigured = false;
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $category = $generator->create_category();
        $course = $generator->create_course(['category' => $category->id]);
        $day = self::month_start()->modify('+2 days')->format('Y-m-d');
        $eventid = (int) $generator->create_event([
            'eventtype' => 'course',
            'courseid' => $course->id,
            'timestart' => self::at(3, 10),
        ])->id;
        $manager = $generator->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $manager->id, \core\context\coursecat::instance($category->id)->id);
        $this->as_viewer($manager);

        [, $props] = $this->draw([page::PARAM_VIEW => 'guide', page::PARAM_DAY => $day]);
        $this->assertSame(page::VIEW_GUIDE, $props['view']);
        $this->assertTrue($props['guide']['holder']);
        $this->assertContains($eventid, self::item_ids($props['answer']['events']));
        $this->assertSame(['total' => 1, 'shown' => 1, 'cut' => false], $props['answer']['added']);
        $this->assertNull($PAGE->url->param('group'), 'A holder\'s default rows are not written.');

        [, $props] = $this->draw([page::PARAM_VIEW => 'guide', page::PARAM_DAY => $day, page::PARAM_GROUP => 'course']);
        $this->assertSame('course', $PAGE->url->param('group'), 'The course rows are, for a holder.');

        // The control: the month of the same holder adds nothing.
        [, $props] = $this->draw([state::PARAM_MONTH => substr($day, 0, 7)]);
        $this->assertNotContains($eventid, self::item_ids($props['answer']['events']));
        $this->assertSame(['total' => 0, 'shown' => 0, 'cut' => false], $props['answer']['added']);
    }

    /**
     * Host and Room are a holder's: their address reads as written and is kept on the page, and their first paint
     * carries the lenses; anybody else's `group=host` reads as their default, with no lenses. The holder's month carries
     * none either.
     *
     * @return void
     */
    public function test_host_and_room_are_a_holders_and_bring_the_lenses(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $CFG->routerconfigured = false;
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $category = $generator->create_category();
        $course = $generator->create_course(['category' => $category->id]);
        $day = self::month_start()->modify('+2 days')->format('Y-m-d');
        $generator->create_event(['eventtype' => 'course', 'courseid' => $course->id, 'timestart' => self::at(3, 10)]);
        $manager = $generator->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $manager->id, \core\context\coursecat::instance($category->id)->id);
        $stranger = $generator->create_user();

        $this->as_viewer($stranger);
        foreach ([page::GROUP_HOST, page::GROUP_ROOM] as $group) {
            $_GET = [page::PARAM_GROUP => $group];
            $this->assertSame('', page::group_from_request(), "A non-holder's group={$group}.");
        }
        [, $props] = $this->draw([page::PARAM_VIEW => 'guide', page::PARAM_DAY => $day, page::PARAM_GROUP => 'host']);
        $this->assertSame('', $props['guide']['group']);
        $this->assertNull($PAGE->url->param('group'));
        $this->assertArrayNotHasKey('lenses', $props['answer'], 'No block for a non-holder, not even an empty one.');

        $this->as_viewer($manager);
        foreach ([page::GROUP_HOST, page::GROUP_ROOM] as $group) {
            $_GET = [page::PARAM_GROUP => $group];
            $this->assertSame($group, page::group_from_request(), "The control: a holder's group={$group}.");
        }
        [, $props] = $this->draw([page::PARAM_VIEW => 'guide', page::PARAM_DAY => $day, page::PARAM_GROUP => 'room']);
        $this->assertSame('room', $props['guide']['group']);
        $this->assertSame('room', $PAGE->url->param('group'));
        $this->assertArrayHasKey('lenses', $props['answer']);

        // The month of the same holder carries no lenses.
        [, $props] = $this->draw([state::PARAM_MONTH => substr($day, 0, 7)]);
        $this->assertArrayNotHasKey('lenses', $props['answer']);
    }
}
