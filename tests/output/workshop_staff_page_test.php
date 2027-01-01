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
 * Theme Dimensions - Tests of the Workshop activity's page for a learner
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\workshop_fixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/workshop_fixture.php');
require_once(__DIR__ . '/workshop_page_reader.php');

/**
 * The teacher's page through the renderer core's script calls: what it asks for, where it leads and whom it tells what.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_staff_page::class)]
#[CoversClass(mod_workshop_renderer::class)]
#[CoversClass(workshopallocation_manual_renderer::class)]
final class workshop_staff_page_test extends \advanced_testcase {
    use workshop_fixture;
    use workshop_page_reader;

    /** @var string The title of the card. */
    private const TITLE = '//section[.dim-workshop-now]//h2';

    /** @var string The address of the card's main button. */
    private const LEADS = '//section[.dim-workshop-now]//a[.btn-primary]/@href';

    /** @var string The lines of the dialogue that ends a phase. */
    private const CHECKS = '//ul[.dim-workshop-checks]/li/span';

    /** @var \stdClass The teacher whose page is read. */
    private \stdClass $teacher;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($this->teacher);
    }

    /**
     * Give the teachers' role a capability in an activity, or take it away.
     *
     * @param \workshop $workshop The activity.
     * @param array $capabilities The capabilities.
     * @param int $permission CAP_ALLOW or CAP_PREVENT.
     */
    private function teachers_may(\workshop $workshop, array $capabilities, int $permission): void {
        global $DB;
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        foreach ($capabilities as $capability) {
            assign_capability($capability, $permission, $role, $workshop->context->id, true);
        }
    }

    /**
     * Give an activity a form to assess with.
     *
     * @param \workshop $workshop The activity.
     */
    private function form(\workshop $workshop): void {
        global $DB;
        $DB->insert_record('workshopform_accumulative', [
            'workshopid' => $workshop->id, 'sort' => 1, 'description' => 'Aim', 'descriptionformat' => FORMAT_HTML,
            'grade' => 10, 'weight' => 1,
        ]);
    }

    /**
     * The setup asks for the form, then for the teacher's own assessment of each example, then for the texts.
     */
    public function test_what_the_setup_asks_for(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_SETUP, [
            'strategy' => 'accumulative', 'useexamples' => 1, 'intro' => 'About', 'instructauthors' => '',
            'instructreviewers' => '',
        ]);
        $html = $this->page($workshop);
        $this->assertSame(['Prepare the assessment form'], self::texts($html, self::TITLE));
        $this->assertSame([$workshop->editform_url()->out(false)], self::texts($html, self::LEADS));
        $this->teachers_may($workshop, ['mod/workshop:editdimensions'], CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertSame(['Prepare the assessment form'], self::texts($html, self::TITLE), 'said to who may not do it');
        $this->assertSame([], self::texts($html, self::LEADS), 'and not asked of them');
        $this->assertContains('Attention: The assessment form is not ready', self::texts($html, self::CHECKS));

        $this->form($workshop);
        $this->assertSame(['Add the examples'], self::texts($this->page($workshop), self::TITLE));

        $example = $this->work($workshop, $this->teacher, 'Guided writing', true);
        $html = $this->page($workshop);
        $this->assertSame(['Assess the example'], self::texts($html, self::TITLE));
        $this->assertSame(
            [(new \core\url($workshop->exsubmission_url($example), ['assess' => 'on']))->out(false)],
            self::texts($html, '//section[.dim-workshop-now]//form/@action')
        );
        $this->assertContains('Attention: The examples are not ready', self::texts($html, self::CHECKS));
        $DB->set_field('workshop_submissions', 'title', 'Classes where a < b & what they ask of a tutor', ['id' => $example]);
        $this->assertSame(
            ['Assess “Classes where a < b & what they ask of ...”'],
            self::texts($this->page($workshop), '//section[.dim-workshop-now]//form//button'),
            'a long title keeps its signs'
        );

        $this->assessment($example, $this->teacher, 90.0, ['weight' => 1]);
        $DB->set_field('workshop', 'instructauthors', '', ['id' => $workshop->id]);
        $this->assertSame(['Some texts are still to be written'], self::texts($this->page($workshop), self::TITLE));
        $this->teachers_may($workshop, ['moodle/course:manageactivities'], CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertSame(['Some texts are still to be written'], self::texts($html, self::TITLE), 'said to a tutor');
        $this->assertSame([], self::texts($html, self::LEADS));
        $this->teachers_may($workshop, ['mod/workshop:manageexamples'], CAP_PREVENT);
        $this->assertSame(['Setup phase'], self::texts($this->page($workshop), self::TITLE), 'who may not judge the examples');
        $this->teachers_may($workshop, ['mod/workshop:manageexamples'], CAP_ALLOW);

        $DB->update_record('workshop', ['id' => $workshop->id, 'instructauthors' => 'Send', 'instructreviewers' => 'Read']);
        $html = $this->page($workshop);
        $this->assertSame(['Everything is ready to open the submissions'], self::texts($html, self::TITLE));
        $this->assertSame(
            [$workshop->switchphase_url(\workshop::PHASE_SUBMISSION)->out(false)],
            self::texts($html, self::LEADS)
        );
    }

    /**
     * While works may still come the page waits; once they may not, it asks for the allocation and then for the next phase.
     */
    public function test_what_the_submissions_ask_for(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['submissionend' => time() + DAYSECS]);
        $html = $this->page($workshop);
        $this->assertSame(['Nobody has sent a work yet'], self::texts($html, self::TITLE));
        $this->assertSame([], self::texts($html, self::LEADS));

        $work = $this->work($workshop, $this->learner, 'Q&A < 3');
        $html = $this->page($workshop);
        $this->assertSame(['1 of 2 people sent their work'], self::texts($html, self::TITLE));
        $this->assertSame([], self::texts($html, self::LEADS));
        $this->assertSame(['Q&A < 3'], self::texts($html, '//ul[.dim-workshop-people]//a'));
        $this->assertStringNotContainsString('&amp;amp;', $html, 'a title is escaped once');

        $DB->set_field('workshop', 'submissionend', time() - DAYSECS, ['id' => $workshop->id]);
        $html = $this->page($workshop);
        $this->assertSame(['Allocate 1 work before you open the assessment'], self::texts($html, self::TITLE));
        $this->assertSame([$workshop->allocation_url('random')->out(false)], self::texts($html, self::LEADS));
        $checks = self::texts($html, self::CHECKS);
        $this->assertContains('Attention: 1 person did not send a work', $checks);
        $this->assertContains('Attention: 1 work has no assessor', $checks);

        $this->assessment($work, $this->colleague);
        $html = $this->page($workshop);
        $this->assertSame(['Everything is ready to open the assessment'], self::texts($html, self::TITLE));
        $this->assertContains('Every work has an assessor', self::texts($html, self::CHECKS));
    }

    /**
     * Works without an assessor are never called ready: neither before the scheduled allocation, nor for who may not allocate.
     */
    public function test_works_without_an_assessor_are_not_ready(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['submissionend' => time() + DAYSECS]);
        $this->work($workshop, $this->learner);
        $own = $this->work($workshop, $this->colleague);
        $this->assertSame(['Allocate 2 works before you open the assessment'], self::texts($this->page($workshop), self::TITLE));

        $this->teachers_may($workshop, ['mod/workshop:allocate'], CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertSame(['2 works have no assessor'], self::texts($html, self::TITLE), 'who may not allocate');
        $this->assertSame([], self::texts($html, self::LEADS));

        $this->teachers_may($workshop, ['mod/workshop:allocate'], CAP_ALLOW);
        $DB->insert_record('workshopallocation_scheduled', [
            'workshopid' => $workshop->id, 'enabled' => 1, 'submissionend' => $workshop->submissionend,
        ]);
        $html = $this->page($workshop);
        $this->assertSame(['2 works have no assessor'], self::texts($html, self::TITLE), 'the scheduled allocation has not run');
        $this->assertSame([], self::texts($html, self::LEADS));

        $this->assessment($own, $this->learner);
        $this->assertSame(['1 work has no assessor'], self::texts($this->page($workshop), self::TITLE));
    }

    /**
     * The assessment says how much is left and what would come of ending it, and offers the end once it makes sense.
     */
    public function test_what_the_assessment_asks_for(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT, ['assessmentend' => time() + DAYSECS]);
        $own = $this->work($workshop, $this->learner);
        $html = $this->page($workshop);
        $this->assertSame(['1 work has no assessor'], self::texts($html, self::TITLE));
        $this->assertSame([$workshop->allocation_url('random')->out(false)], self::texts($html, self::LEADS));

        $third = $this->another();
        $this->assessment($own, $this->colleague, 80.0);
        $last = $this->assessment($own, $third);
        $html = $this->page($workshop);
        $this->assertSame(['1 assessment is still to be made'], self::texts($html, self::TITLE));
        $this->assertSame([], self::texts($html, self::LEADS), 'the deadline is ahead');
        $this->assertSame([fullname($third)], self::texts($html, '//ul[.dim-workshop-people]//strong'), 'only who is behind');
        $this->assertCount(2, self::find($this->page($workshop, ['wsshow' => 'all']), '//ul[.dim-workshop-people]/li'));

        $DB->set_field('workshop', 'assessmentend', time() - DAYSECS, ['id' => $workshop->id]);
        $this->assertSame(
            [$workshop->switchphase_url(\workshop::PHASE_EVALUATION)->out(false)],
            self::texts($this->page($workshop), self::LEADS),
            'the deadline has passed'
        );
        $DB->set_field('workshop', 'assessmentend', 0, ['id' => $workshop->id]);
        $DB->set_field('workshop_assessments', 'grade', 60, ['id' => $last]);
        $this->assertSame(['All the assessments are ready'], self::texts($this->page($workshop), self::TITLE));
    }

    /**
     * The grading asks for the calculation, whose form stands on the page and not before it; then for the end.
     */
    public function test_what_the_grading_asks_for(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $own = $this->work($workshop, $this->learner);
        $this->assertSame(
            ['No work was assessed, so there is no grade to calculate'],
            self::texts($this->page($workshop), self::TITLE)
        );
        $this->assessment($own, $this->colleague, 80.0);
        $DB->set_field('workshop_submissions', 'gradeover', 70, ['id' => $own]);
        $this->assertSame(['Calculate the grades'], self::texts($this->page($workshop), self::TITLE), 'a grade set by hand');
        $this->expectOutputString('');
        $html = $this->page($workshop);
        $this->assertSame(['Calculate the grades'], self::texts($html, self::TITLE));
        $this->assertCount(1, self::find($html, '//details[@id="dim-workshop-calculation"]//form[.mform]'));

        $DB->set_field('workshop_submissions', 'grade', 80, ['id' => $own]);
        $html = $this->page($workshop);
        $this->assertSame(['The grades are calculated'], self::texts($html, self::TITLE));
        $this->assertSame([$workshop->switchphase_url(\workshop::PHASE_CLOSED)->out(false)], self::texts($html, self::LEADS));

        $this->teachers_may($workshop, ['mod/workshop:overridegrades'], CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertCount(0, self::find($html, '//details[@id="dim-workshop-calculation"]'), 'who may not calculate');
        $this->assertStringNotContainsString('clearassessments', $html, 'nor clear anything');
    }

    /**
     * The dialogue posts the change of phase to core's script, and no address of the page carries the session key.
     */
    public function test_the_change_of_phase_is_posted_to_core(): void {
        $workshop = $this->activity(\workshop::PHASE_SETUP, ['useexamples' => 1]);
        $this->work($workshop, $this->teacher, 'An example', true);
        $html = $this->page($workshop);
        $form = '//div[@id="dim-workshop-switch"]//form';
        $this->assertSame(['post'], self::texts($html, $form . '/@method'));
        $this->assertSame(
            [(new \core\url('/mod/workshop/switchphase.php'))->out(false)],
            self::texts($html, $form . '/@action')
        );
        $fields = array_combine(self::texts($html, $form . '/input/@name'), self::texts($html, $form . '/input/@value'));
        $this->assertEquals(
            ['cmid' => $workshop->cm->id, 'phase' => \workshop::PHASE_SUBMISSION, 'confirm' => 1, 'sesskey' => sesskey()],
            $fields
        );
        foreach (self::texts($html, '//@href | //@action') as $address) {
            $this->assertStringNotContainsString('sesskey', $address);
        }

        $this->teachers_may($workshop, ['mod/workshop:switchphase'], CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertCount(0, self::find($html, $form), 'who may not change the phase');
        $this->assertStringNotContainsString('switchphase.php', $html);
    }

    /**
     * Each part is told only to who holds the capability core asks for it.
     */
    public function test_each_part_asks_for_its_capability(): void {
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['submissionend' => time() - DAYSECS]);
        $this->work($workshop, $this->learner, 'A plan');
        $this->assertStringContainsString('A plan', $this->page($workshop), 'control');
        $this->teachers_may($workshop, ['mod/workshop:viewallsubmissions'], CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertCount(1, self::find($html, '//div[.dim-workshop]'), 'still a teacher');
        foreach (['A plan', 'Lena', 'did not send'] as $told) {
            $this->assertStringNotContainsString($told, $html);
        }
        $this->teachers_may($workshop, ['mod/workshop:viewallsubmissions'], CAP_ALLOW);
        $this->teachers_may($workshop, ['mod/workshop:viewallassessments'], CAP_PREVENT);
        $html = $this->page($workshop);
        foreach (['A plan', 'Lena', 'did not send'] as $told) {
            $this->assertStringNotContainsString($told, $html, 'core fills its list only with the second capability');
        }
        $this->teachers_may($workshop, ['mod/workshop:viewallassessments'], CAP_ALLOW);
        $this->teachers_may($workshop, ['mod/workshop:allocate'], CAP_PREVENT);
        $this->assertStringNotContainsString('allocation.php', $this->page($workshop), 'who may not allocate');

        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $this->assessment($this->work($workshop, $this->learner, 'A plan'), $this->colleague);
        $this->assertStringContainsString('Cora', $this->page($workshop), 'control');
        $this->teachers_may($workshop, ['mod/workshop:viewallassessments'], CAP_PREVENT);
        $html = $this->page($workshop);
        foreach (['A plan', 'Cora', 'still to be made'] as $told) {
            $this->assertStringNotContainsString($told, $html);
        }

        // Core's report answers anybody who takes part, and its form of the grades only who reads every assessment.
        $report = '//table[.grading-report]';
        $calculation = '//details[@id="dim-workshop-calculation"]';
        $this->teachers_may($workshop, ['mod/workshop:peerassess'], CAP_ALLOW);
        $this->assertCount(0, self::find($this->page($workshop), $report), 'who also assesses');
        $workshop = $this->activity(\workshop::PHASE_EVALUATION);
        $this->assessment($this->work($workshop, $this->learner, 'A plan'), $this->colleague, 80.0);
        $html = $this->page($workshop);
        $this->assertCount(1, self::find($html, $report), 'control');
        $this->assertCount(1, self::find($html, $calculation), 'control');
        $this->teachers_may($workshop, ['mod/workshop:viewallassessments'], CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertCount(0, self::find($html, $report));
        $this->assertCount(0, self::find($html, $calculation));
    }

    /**
     * A tutor in no group of separate ones reads that, and nobody's name or number.
     */
    public function test_a_tutor_in_no_group_sees_nobody(): void {
        foreach ([\workshop::PHASE_SUBMISSION, \workshop::PHASE_ASSESSMENT, \workshop::PHASE_EVALUATION] as $phase) {
            $this->setUser($this->teacher);
            $workshop = $this->activity($phase, ['groupmode' => SEPARATEGROUPS]);
            $this->assessment($this->work($workshop, $this->learner, 'A plan'), $this->colleague, 80.0);
            $this->assertStringContainsString('Lena', $this->page($workshop), 'control');
            $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'teacher'));
            $html = $this->page($workshop);
            $this->assertCount(1, self::find($html, '//div[.dim-workshop]'));
            foreach (['Lena', 'Cora', 'A plan'] as $told) {
                $this->assertStringNotContainsString($told, $html, "phase $phase");
            }
            $this->assertCount(
                $phase === \workshop::PHASE_EVALUATION ? 1 : 0,
                self::find($html, '//details[@id="dim-workshop-calculation"]//form[.mform]'),
                'the calculation is of the whole activity'
            );
        }
    }

    /**
     * The search finds a part of a name, an unknown filter is the first one, and what is searched is printed as text.
     */
    public function test_the_list_is_filtered_and_searched(): void {
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION);
        $this->work($workshop, $this->learner);
        $names = '//ul[.dim-workshop-people]//strong';
        $this->assertSame(['Cora League', 'Lena Own'], self::texts($this->page($workshop), $names));
        $this->assertSame(['Lena Own'], self::texts($this->page($workshop, ['wsshow' => 'sent']), $names));
        $this->assertSame(['Cora League'], self::texts($this->page($workshop, ['wsshow' => 'missing']), $names));
        $this->assertCount(2, self::find($this->page($workshop, ['wsshow' => 'nothing']), $names));
        $this->assertSame(['Lena Own'], self::texts($this->page($workshop, ['wssearch' => 'lENa']), $names));
        $html = $this->page($workshop, ['wssearch' => '"><b>x']);
        $this->assertSame([], self::texts($html, $names));
        $this->assertCount(0, self::find($html, '//b[text()="x"]'));
        $html = $this->page($workshop, ['wsshow' => ['sent'], 'wssearch' => ['x'], 'wspage' => ['1']]);
        $this->assertCount(2, self::find($html, $names), 'a list is no value of any of them');
    }

    /**
     * The report is folded under the lists of the assessment until somebody uses it.
     */
    public function test_the_report_opens_when_it_is_used(): void {
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $this->assessment($this->work($workshop, $this->learner), $this->colleague);
        $this->assertCount(1, self::find($this->page($workshop), '//details[.dim-workshop-fold][not(@open)]//table'));
        $this->assertCount(1, self::find($this->page($workshop, ['ifirst' => 'L']), '//details[.dim-workshop-fold][@open]'));
    }

    /**
     * The works a teacher took to assess are listed, with their authors only for who may see them.
     */
    public function test_the_teachers_own_assessments(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $mine = $this->assessment($this->work($workshop, $this->learner, 'A plan'), $this->teacher);
        $row = '//ul[.dim-workshop-works][not(contains(@class, "people"))]/li';
        $html = $this->page($workshop);
        $this->assertContains($workshop->assess_url($mine)->out(false), self::texts($html, $row . '//a/@href'));
        $this->assertStringContainsString('Lena Own', implode(self::texts($html, $row)));
        $this->teachers_may($workshop, ['mod/workshop:viewauthornames'], CAP_PREVENT);
        $this->assertStringNotContainsString('Lena Own', implode(self::texts($this->page($workshop), $row)));

        $DB->update_record('workshop', [
            'id' => $workshop->id, 'useexamples' => 1, 'examplesmode' => \workshop::EXAMPLES_BEFORE_ASSESSMENT,
        ]);
        $address = $workshop->assess_url($mine)->out(false);
        $this->assertContains($address, self::texts($this->page($workshop), $row . '//a/@href'), 'who manages the examples');
        $this->teachers_may($workshop, ['mod/workshop:manageexamples'], CAP_PREVENT);
        $this->assertNotContains($address, self::texts($this->page($workshop), $row . '//a/@href'), 'who has them to assess first');
    }

    /**
     * The allocation offers who does not have the work yet, and adds and removes by forms that carry the key.
     */
    public function test_the_manual_allocation(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/mod/workshop/allocation/lib.php');
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION);
        $third = $this->another();
        $given = $this->assessment($this->work($workshop, $this->learner, 'Q&A < 3'), $this->colleague);
        $draw = function () use ($workshop): string {
            global $PAGE;
            $PAGE = new \moodle_page();
            $PAGE->set_url($workshop->allocation_url('manual'));
            $PAGE->set_cm($workshop->cm, $this->course);
            $PAGE->force_theme('dimensions');
            // As core's script does: the renderer of the allocation extends this one, which no autoloader finds.
            $PAGE->get_renderer('mod_workshop');
            return $workshop->allocator_instance('manual')->ui();
        };
        $html = $draw();
        $row = '//ul[.dim-workshop-allocations]/li[.//strong="Lena Own"]';
        $this->assertSame(['Q&A < 3'], self::texts($html, $row . '//span[.dim-workshop-works__work]/a'));
        $chip = $row . '//form[.dim-workshop-chip]';
        $this->assertSame(['Cora League'], self::texts($html, $chip . '/span'));
        $this->assertSame(['del', (string) $given, sesskey()], self::texts($html, $chip . '/input/@value'));
        $this->assertSame([fullname($third)], array_slice(self::texts($html, $row . '//select/option'), 1));
        $this->assertSame(['post'], array_unique(self::texts($html, $row . '//form/@method')));
        foreach (self::texts($html, '//ul[.dim-workshop-allocations]//@href | //ul[.dim-workshop-allocations]//@action') as $url) {
            $this->assertStringNotContainsString('sesskey', $url);
        }
        $this->assertCount(0, self::find($html, '//li[.//strong="Cora League"]//select'), 'nothing to assess was sent');

        // Somebody who left the course has no row, and the pair must still be seen and undone.
        $gone = $this->another();
        $left = $this->assessment($this->work($workshop, $gone, 'Left behind'), $third);
        $away = '//li[.//strong="' . fullname($third) . '"]//form[.dim-workshop-chip]/input[@name="what"]/@value';
        $this->assertSame([], self::texts($draw(), $away), 'seen in the author\'s own row');
        $this->getDataGenerator()->enrol_user($gone->id, $this->course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->assertSame([(string) $left], self::texts($draw(), $away));

        set_config(\theme_dimensions\local\workshop::SETTING, \theme_dimensions\local\yesno::NO, 'theme_dimensions');
        $this->assertCount(1, self::find($draw(), '//table[.allocations]'), 'off');
    }
}
