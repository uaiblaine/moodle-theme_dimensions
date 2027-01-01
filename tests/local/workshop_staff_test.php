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
 * Theme Dimensions - Tests of what a learner has to do in a Workshop activity now
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/workshop_fixture.php');

/**
 * Whom a teacher sees counted, and what gives out the works.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_staff::class)]
final class workshop_staff_test extends \advanced_testcase {
    use workshop_fixture;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
    }

    /**
     * The works with how many assessments each was given and has, and the people by how many they have left.
     */
    public function test_works_and_assessors(): void {
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $third = $this->another();
        $own = $this->work($workshop, $this->learner);
        $other = $this->work($workshop, $this->colleague);
        $example = $this->work($workshop, $this->learner, 'An example', true);
        $this->assessment($example, $this->colleague, null, ['weight' => 0]);
        $this->assessment($own, $this->colleague, 80.0);
        $this->assessment($own, $third, 60.0);
        $this->assessment($other, $third);

        $staff = new workshop_staff($workshop);
        $this->assertSame([$own, $other], array_map('intval', array_keys($staff->works())), 'no example');
        $this->assertEquals([2, 1], array_column($staff->works(), 'allocated'));
        $this->assertEquals([2, 0], array_column($staff->works(), 'assessed'));
        $this->assertSame([], $staff->unallocated());
        $this->assertSame([$other], array_map('intval', array_keys($staff->thin())));
        $this->assertSame(
            [(int) $third->id => 1, (int) $this->colleague->id => 0],
            array_map(static fn(\stdClass $person): int => $person->left, $staff->assessors()),
            'the most left first, and nobody without works to assess'
        );
        $this->assertSame([(int) $third->id], array_keys($staff->behind()));

        $loose = $this->work($workshop, $third);
        $this->assertSame([$loose], array_map('intval', array_keys((new workshop_staff($workshop))->unallocated())));
    }

    /**
     * The initials chosen in core's report cut its list, and nothing here.
     */
    public function test_the_initials_of_the_report_cut_nothing(): void {
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION);
        $this->work($workshop, $this->learner);
        $this->work($workshop, $this->colleague);
        $_GET['ifirst'] = 'C';
        $workshop->init_initial_bar();
        $this->assertSame([(int) $this->colleague->id], array_keys($workshop->get_potential_authors(false)), 'control');

        $staff = new workshop_staff($workshop);
        $this->assertCount(2, $staff->authors());
        $this->assertCount(2, $staff->works());
    }

    /**
     * With separate groups, a teacher of one counts that one, who may see all counts all, and who is in none counts nobody.
     */
    public function test_the_count_stays_in_the_group(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT, ['groupmode' => SEPARATEGROUPS]);
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $this->learner->id]);
        $this->assessment($this->work($workshop, $this->learner), $this->colleague);
        $this->assessment($this->work($workshop, $this->colleague), $this->learner);

        $staff = new workshop_staff($workshop);
        $this->assertCount(2, $staff->works(), 'who may see every group');
        $this->assertFalse($staff->outside);
        $this->assertTrue($staff->has_groups());

        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $this->setUser($tutor);
        $this->assertFalse(has_capability('moodle/site:accessallgroups', $workshop->context), 'the premise');
        $staff = new workshop_staff($workshop);
        $this->assertTrue($staff->outside);
        $this->assertSame([], $staff->works());
        $this->assertSame([], $staff->authors());
        $this->assertSame([], $staff->assessors());

        $generator->create_group_member(['groupid' => $group->id, 'userid' => $tutor->id]);
        $staff = new workshop_staff($workshop);
        $this->assertFalse($staff->outside);
        $this->assertSame([(int) $this->learner->id], array_map('intval', array_column($staff->works(), 'authorid')));
        $this->assertSame([(int) $this->learner->id], array_keys($staff->assessors()));

        // The groups a visible mode does not separate hide nobody.
        $DB->set_field('course_modules', 'groupmode', VISIBLEGROUPS, ['id' => $workshop->cm->id]);
        rebuild_course_cache($this->course->id, true);
        $this->setUser($generator->create_and_enrol($this->course, 'teacher'));
        $this->assertFalse((new workshop_staff($this->reload((int) $workshop->id)))->outside);
    }

    /**
     * The scheduled allocation counts while it has still to run.
     */
    public function test_the_scheduled_allocation(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['submissionend' => time() + DAYSECS]);
        $this->assertSame(workshop_staff::BY_HAND, (new workshop_staff($workshop))->allocator());
        $id = $DB->insert_record('workshopallocation_scheduled', [
            'workshopid' => $workshop->id, 'enabled' => 1, 'submissionend' => $workshop->submissionend,
        ]);
        $this->assertSame(workshop_staff::SCHEDULED, (new workshop_staff($workshop))->allocator());
        $DB->set_field('workshopallocation_scheduled', 'resultstatus', 1, ['id' => $id]);
        $this->assertSame(workshop_staff::BY_HAND, (new workshop_staff($workshop))->allocator(), 'it has run');
    }
}
