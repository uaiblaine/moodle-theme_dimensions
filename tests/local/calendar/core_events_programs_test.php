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
 * Theme Dimensions - Which of tool_muprog's calendar events can be overdue
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\calendar\source\core_events;
use theme_dimensions\local\programfixture;
use theme_dimensions\local\programs\programshapes;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/../programs/programshapes.php');

/**
 * tool_muprog makes its three events of an allocation actionable, so an action whose date has passed would read as
 * overdue; the start of a program is no deadline and never is, while its due date and its end stay deadlines.
 *
 * Skips where tool_muprog is not installed, as every program test does.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(core_events::class)]
final class core_events_programs_test extends \advanced_testcase {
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
     * A program's start that has passed is not overdue; its due date that has passed is, as the control.
     *
     * @return void
     */
    public function test_a_programs_start_is_never_overdue(): void {
        global $DB;

        $user = self::getDataGenerator()->create_user();
        $program = $this->shaped('Deadlines', [['attendance' => 'Aula']]);
        $allocation = $this->allocate($program, $user, [
            'timestart' => time() - 5 * DAYSECS,
            'timedue' => time() - 2 * DAYSECS,
            'timeend' => time() + 20 * DAYSECS,
        ]);
        \tool_muprog\local\calendar::fix_allocation_events($allocation, $program);
        $ids = $DB->get_records_menu(
            'event',
            ['component' => 'tool_muprog', 'instance' => $allocation->id],
            '',
            'eventtype, id'
        );
        ksort($ids);
        $this->assertSame(['programdue', 'programend', 'programstart'], array_keys($ids));

        $this->as_viewer($user);
        $byid = [];
        foreach ((new core_events())->items($this->window(), scope::for_viewer(), keys::ALL) as $item) {
            $byid[$item['id']] = $item;
        }

        $start = $byid[(int) $ids['programstart']];
        $this->assertTrue($start['action']['actionable'], 'The start is an actionable action all the same.');
        $this->assertFalse($start['overdue']);
        $this->assertTrue($byid[(int) $ids['programdue']]['overdue'], 'A due date that has passed is overdue.');
        $this->assertFalse($byid[(int) $ids['programend']]['overdue'], 'An end still ahead is not.');
    }
}
