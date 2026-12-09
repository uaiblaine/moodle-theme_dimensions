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
 * Theme Dimensions - Tests for the programs in the calendar page's Trails view
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\programfixture;
use theme_dimensions\local\programs\programs;
use theme_dimensions\local\programs\programshapes;
use theme_dimensions\local\trail\trail;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/../programs/programshapes.php');

/**
 * The page's side of the programs in Trails: when the view is offered, the program address parameter, the first
 * paint and the server's list for a reader without JavaScript.
 *
 * Every test needs tool_muprog and skips without it; the "only programs" case also turns mod_subcourse off.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(page::class)]
#[CoversClass(\theme_dimensions\output\calendar_page::class)]
final class page_programs_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->programs_or_skip();
    }

    #[\Override]
    protected function tearDown(): void {
        $_GET = [];
        \core\di::reset_container();
        self::forget_calendar();
        parent::tearDown();
    }

    /**
     * The view is offered while either source is there and the site's switches allow it: programs alone, trails alone,
     * and neither (the control is each of the first two).
     *
     * @return void
     */
    public function test_the_view_is_offered_while_either_source_is_there(): void {
        $this->setUser(self::getDataGenerator()->create_user());
        $modules = \core_component::get_component_directory('mod_subcourse') !== null;

        $this->assertTrue(page::trails_offered(), 'Control: both sources.');

        if ($modules) {
            set_config(programs::SETTING, '0', 'theme_dimensions');
            $this->assertTrue(page::trails_offered(), 'Trails alone: the programs switch is off.');
            set_config(programs::SETTING, '1', 'theme_dimensions');

            \core\plugininfo\mod::enable_plugin(trail::MODNAME, 0);
            // A fresh site holds no program: muprog's cache of "a live program exists" is what a site with one reads.
            set_config('active', 1, 'tool_muprog');
            $this->assertTrue(page::trails_offered(), 'Programs alone.');
            set_config(programs::SETTING, '0', 'theme_dimensions');
            $this->assertFalse(page::trails_offered(), 'Neither.');
            set_config(programs::SETTING, '1', 'theme_dimensions');
            \core\plugininfo\mod::enable_plugin(trail::MODNAME, 1);
        }

        \core\plugininfo\enrol::enable_plugin('muprog', false);
        $this->assertSame($modules, page::trails_offered(), 'Without enrol_muprog, trails alone or neither.');
        \core\plugininfo\enrol::enable_plugin('muprog', true);

        set_config(page::TRAILS_SETTING, '0', 'theme_dimensions');
        $this->assertFalse(page::trails_offered(), 'The view switch is off: nothing is offered.');
        set_config(page::TRAILS_SETTING, '1', 'theme_dimensions');
        $this->setGuestUser();
        $this->assertFalse(page::trails_offered(), 'The guest.');
    }

    /**
     * The "Programs in Trails" setting is on unless a '0' was stored, and is a checkbox of the settings page.
     *
     * @return void
     */
    public function test_the_programs_setting_is_on_unless_switched_off(): void {
        unset_config(programs::SETTING, 'theme_dimensions');
        $this->assertTrue(programs::enabled(), 'Never stored: on.');
        set_config(programs::SETTING, '1', 'theme_dimensions');
        $this->assertTrue(programs::enabled());
        set_config(programs::SETTING, '0', 'theme_dimensions');
        $this->assertFalse(programs::enabled());
        $this->assertFalse(programs::offered());
        foreach (['', 'off', '2'] as $other) {
            set_config(programs::SETTING, $other, 'theme_dimensions');
            $this->assertTrue(programs::enabled(), "Stored {$other}: only an explicit 0 switches it off.");
        }
    }

    /**
     * The program is read as written, a positive integer only, and never together with a trail: the trail wins. The
     * address spells it after the view and the month, and the forward carries it.
     *
     * @return void
     */
    public function test_the_program_is_navigation_and_the_trail_wins(): void {
        $this->setUser(self::getDataGenerator()->create_user());
        $cases = ['12' => 12, '0' => 0, '-3' => 0, '1.5' => 0, 'abc' => 0, '' => 0, '12345678901' => 0];
        foreach ($cases as $raw => $read) {
            $_GET = [page::PARAM_PROGRAM => (string) $raw];
            $this->assertSame($read, page::program_from_request(), "program={$raw}");
        }
        $_GET = [page::PARAM_PROGRAM => ['12']];
        $this->assertSame(0, page::program_from_request(), 'A list is dropped.');
        $_GET = [page::PARAM_PROGRAM => '12', page::PARAM_TRAIL => '7'];
        $this->assertSame([7, 0], [page::trail_from_request(), page::program_from_request()], 'The trail wins.');

        $this->assertSame(
            [
                page::PARAM_VIEW => page::VIEW_TRAIL,
                state::PARAM_MONTH => '2027-03',
                page::PARAM_PROGRAM => 12,
                page::PARAM_MINE => 1,
            ],
            page::trail_params('2027-03', 0, true, '', 12)
        );
        $this->assertSame(
            [page::PARAM_VIEW => page::VIEW_TRAIL, state::PARAM_MONTH => '2027-03', page::PARAM_TRAIL => 7],
            page::trail_params('2027-03', 7, false, '', 12),
            'A row is one or the other: the trail is written, the program is not.'
        );

        $_GET = [page::PARAM_VIEW => 'trail', state::PARAM_MONTH => '2027-03', page::PARAM_PROGRAM => '12'];
        $forwarded = page::forwarded_params();
        $this->assertSame(12, $forwarded[page::PARAM_PROGRAM]);
        $this->assertSame(
            page::trail_params('2027-03', 0, false, '', 12),
            page::span_params(page::VIEW_TRAIL, '2027-03', '', '')
        );
        $_GET[page::PARAM_TRAIL] = '7';
        $forwarded = page::forwarded_params();
        $this->assertSame(7, $forwarded[page::PARAM_TRAIL]);
        $this->assertArrayNotHasKey(page::PARAM_PROGRAM, $forwarded, 'Both named: only the trail goes on.');
        // Not the month's address: a program means nothing outside the Trails view.
        $_GET = [state::PARAM_MONTH => '2027-03', page::PARAM_PROGRAM => '12'];
        $this->assertArrayNotHasKey(page::PARAM_PROGRAM, page::forwarded_params());
        $this->assertArrayNotHasKey(page::PARAM_PROGRAM, (new state())->query(), 'Not state: never remembered.');
    }

    /**
     * The first paint carries the program the address names and its row, the page's own address keeps it, and the
     * server's list, for a reader without JavaScript, names the program, its kind, its set's heading and its steps.
     *
     * @return void
     */
    public function test_the_first_paint_embeds_the_program_and_the_list_names_it(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $CFG->routerconfigured = false;
        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Formacao', [
            ['attendance' => 'Abertura'],
            [
                'set' => 'Eletivas',
                'type' => 'atleast',
                'min' => 1,
                'children' => [['attendance' => 'Oficina'], ['attendance' => 'Visita']],
            ],
        ]);
        $this->allocate($program, $user, [
            'timestart' => make_timestamp(2027, 3, 2, 12),
            'timeend' => make_timestamp(2027, 3, 28, 12),
        ]);
        $this->allocate($this->shaped('Outro', [['attendance' => 'Aula']]), $user, ['timestart' => make_timestamp(2027, 3, 3, 12)]);
        $this->as_viewer($user);

        $_GET = [page::PARAM_VIEW => 'trail', state::PARAM_MONTH => '2027-03', page::PARAM_PROGRAM => (string) $program->id];
        $PAGE = new \moodle_page();
        $answer = page::handle();
        $this->assertNull($answer->redirect);
        $props = $answer->page->props();
        $this->assertSame([0, (int) $program->id, false], [
            $props['trails']['trail'],
            $props['trails']['program'],
            $props['trails']['mine'],
        ]);
        $rows = $props['trails']['answer']['trails'];
        $this->assertSame(['Formacao'], array_column($rows, 'name'), 'Narrowed to the program asked for.');
        $this->assertSame(['program', 'p' . $program->id], [$rows[0]['kind'], $rows[0]['key']]);
        $options = array_column($props['trails']['answer']['options'], 'name');
        $this->assertContains('Outro', $options, 'The picker keeps every choice.');
        $this->assertSame((string) $program->id, $PAGE->url->param('program'));

        self::forget_calendar();
        $expected = trails::answer(
            trails::month_window('2027-03', trails::OPENING),
            scope::for_viewer(),
            0,
            false,
            time(),
            trails::MAX_PAGES,
            (int) $program->id
        );
        $this->assertSame($expected, $props['trails']['answer'], 'The answer the service would give for both months.');

        $context = $answer->page->export_for_template($PAGE->get_renderer('core'));
        $this->assertTrue($context['trailview']);
        $this->assertSame(['Formacao'], array_column($context['trails'], 'name'));
        $this->assertSame(get_string('calendar_kindprogram', 'theme_dimensions'), $context['trails'][0]['kind']);
        $list = $context['trails'][0]['steps'];
        $this->assertSame(['Abertura', 'Eletivas', 'Oficina', 'Visita'], array_map(
            static fn(array $step): string => $step['name'] !== '' ? $step['name'] : explode(':', $step['heading'])[0],
            $list
        ));
        $this->assertSame(['', 'Eletivas'], [$list[0]['heading'] !== '' ? 'x' : '', explode(':', $list[1]['heading'])[0]]);
        $this->assertStringContainsString('program=' . $program->id, $context['nexturl']);

        $html = $PAGE->get_renderer('core')->render_from_template('theme_dimensions/calendar_page', $context);
        $this->assertStringContainsString(get_string('calendar_kindprogram', 'theme_dimensions'), $html);
        $this->assertStringContainsString('dim-cal__agendagroup', $html);
    }
}
