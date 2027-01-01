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
 * Theme Dimensions - Tests for the grades of a Workshop activity before they are released
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\workshop_fixture;
use theme_dimensions\local\workshop_marks;
use theme_dimensions\local\workshop_review;
use theme_dimensions\local\workshop_signs;
use theme_dimensions\local\workshop_staff;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/workshop_fixture.php');
require_once(__DIR__ . '/workshop_page_reader.php');

/**
 * What the page asks for while the grades are calculated, which works it lists, and what it says of each and to whom.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_grades::class)]
#[CoversClass(workshop_staff_page::class)]
#[CoversClass(mod_workshop_renderer::class)]
#[CoversClass(workshop_marks::class)]
final class workshop_grades_test extends \advanced_testcase {
    use workshop_fixture;
    use workshop_page_reader;

    /** @var string The title of the card. */
    private const TITLE = '//section[.dim-workshop-now]//h2';

    /** @var string The address of the card's main button. */
    private const LEADS = '//section[.dim-workshop-now]//a[.btn-primary]/@href';

    /** @var string The titles of the works listed. */
    private const LISTED = '//ul[.dim-workshop-gradelist]//a';

    /** @var string The lists offered, with their counts. */
    private const TABS = '//section[@id="dim-workshop-grades"]//nav/a';

    /** @var \stdClass The teacher whose page is read. */
    private \stdClass $teacher;

    /** @var \workshop The activity, while its grades are calculated. */
    private \workshop $workshop;

    /** @var array The works by a short name: `apart`, `missing` and `plain`. */
    private array $works;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($this->teacher);
        $this->workshop = $this->activity(\workshop::PHASE_EVALUATION, ['strategy' => 'accumulative', 'grade' => 80]);
        $third = $this->getDataGenerator()->create_and_enrol(
            $this->course,
            'student',
            ['firstname' => 'Zoe', 'lastname' => 'Third']
        );
        $this->works = [
            'apart' => $this->work($this->workshop, $this->learner, 'Apart < & far'),
            'missing' => $this->work($this->workshop, $this->colleague, 'Missing'),
            'plain' => $this->work($this->workshop, $third, 'Plain'),
        ];
        $this->assessment($this->works['apart'], $this->colleague, 100.0);
        $this->assessment($this->works['apart'], $third, 20.0);
        $this->assessment($this->works['missing'], $this->learner, 70.0);
        $this->assessment($this->works['missing'], $third);
        $this->assessment($this->works['plain'], $this->learner, 65.0);
        $this->assessment($this->works['plain'], $this->colleague, 60.0);
        $this->workshop->aggregate_submission_grades();
    }

    #[\Override]
    protected function tearDown(): void {
        $_GET = [];
        parent::tearDown();
    }

    /**
     * Give the teachers' role a capability in the activity, or take it away.
     *
     * @param string $capability The capability.
     * @param int $permission CAP_ALLOW or CAP_PREVENT.
     */
    private function teachers_may(string $capability, int $permission): void {
        global $DB;
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability($capability, $permission, $role, $this->workshop->context->id, true);
    }

    /**
     * Keep that the teacher reviewed a work as it is now.
     *
     * @param string $name The work's short name.
     */
    private function review(string $name): void {
        $signs = new workshop_signs(new workshop_staff($this->workshop));
        $facts = $signs->works()[$this->works[$name]]->facts;
        $this->assertTrue(workshop_review::record($signs, $this->works[$name], $facts, true));
    }

    /**
     * The page asks for the review of the works with a sign, one by one, and for the end once each was reviewed.
     */
    public function test_the_page_asks_for_the_review(): void {
        $html = $this->page($this->workshop);
        $this->assertSame(['Review 2 works'], self::texts($html, self::TITLE));
        $this->assertStringContainsString('wswork=' . $this->works['apart'], self::texts($html, self::LEADS)[0]);
        $this->assertSame(['Apart < & far', 'Missing'], self::texts($html, self::LISTED));
        $this->assertStringNotContainsString('&amp;amp;', $html, 'a title is escaped once');
        $this->assertSame(['To review 2', 'All 3'], self::texts($html, self::TABS));
        $this->assertContains(
            'Attention: 2 works are still to review',
            self::texts($html, '//ul[.dim-workshop-checks]/li/span')
        );
        $this->assertSame([], self::find($html, '//details[@id="dim-workshop-calculation"][@open]'), 'it has nothing to do');

        $this->review('apart');
        $html = $this->page($this->workshop);
        $this->assertSame(['Review 1 work'], self::texts($html, self::TITLE));
        $this->assertSame(['To review 1', 'Checked 1', 'All 3'], self::texts($html, self::TABS));
        $this->assertSame(['Apart < & far'], self::texts($this->page($this->workshop, ['wsshow' => 'done']), self::LISTED));

        $this->review('missing');
        $html = $this->page($this->workshop);
        $this->assertSame(['The grades are calculated'], self::texts($html, self::TITLE));
        $this->assertStringContainsString('phase=' . \workshop::PHASE_CLOSED, self::texts($html, self::LEADS)[0]);
        $this->assertCount(3, self::find($html, self::LISTED), 'every work, once nothing is left to review');
    }

    /**
     * A work another assessment came to is on the list again, and its grade is out of date.
     */
    public function test_a_change_brings_a_work_back(): void {
        $this->review('apart');
        $this->review('missing');
        $this->assertSame(['The grades are calculated'], self::texts($this->page($this->workshop), self::TITLE), 'control');
        $this->assessment($this->works['apart'], $this->teacher, 30.0);
        $html = $this->page($this->workshop);
        $this->assertSame(['Calculate the grades again'], self::texts($html, self::TITLE));
        $this->assertSame(['#dim-workshop-calculation'], self::texts($html, self::LEADS));
        $this->assertCount(1, self::find($html, '//details[@id="dim-workshop-calculation"][@open]'));
        $this->workshop->aggregate_submission_grades();
        $html = $this->page($this->workshop);
        $this->assertSame(['Review 1 work'], self::texts($html, self::TITLE));
        $this->assertSame(['Apart < & far'], self::texts($html, self::LISTED));
    }

    /**
     * Each work with its grades on a line, and who sent none with their name alone.
     */
    public function test_the_list_of_every_work(): void {
        global $DB;
        $DB->insert_record('workshop_aggregations', [
            'workshopid' => $this->workshop->id, 'userid' => $this->learner->id, 'gradinggrade' => 50,
        ]);
        $away = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Abe', 'lastname' => 'Away']);
        $html = $this->page($this->workshop, ['wsshow' => 'all']);
        $rows = '//ul[.dim-workshop-gradelist]/li';
        $this->assertSame(
            ['Abe Away', 'Cora League', 'Lena Own', 'Zoe Third'],
            (static function (array $names): array {
                sort($names);
                return $names;
            })(self::texts($html, $rows . '//span[.dim-workshop-works__meta]'))
        );
        $row = $rows . '[.//a[contains(., "Apart")]]';
        $this->assertSame(['Grade of the work: 48 of 80'], self::texts($html, $row . '/span[.dim-workshop-gradelist__grade]'));
        $this->assertSame(['Grade as assessor: 10 of 20'], self::texts($html, $row . '/span[.dim-workshop-gradelist__assessing]'));
        $this->assertSame(
            ['Grades received: 16; 80, of 80. Calculated grade: 48.'],
            self::texts($html, $row . '//span[.dim-workshop-strip]/@aria-label')
        );
        $this->assertSame(
            ['--dim-strip-at: 20%', '--dim-strip-at: 100%'],
            self::texts($html, $row . '//i[.dim-workshop-strip__dot]/@style')
        );
        $row = $rows . '[.//span[contains(., "' . fullname($away) . '")]]';
        $this->assertSame(['Not sent'], self::texts($html, $row . '//span[.dim-workshop-status]'));
        $this->assertSame([], self::find($html, $row . '//a'));

        foreach (['CORA' => ['Missing'], 'plai' => ['Plain']] as $search => $found) {
            $html = $this->page($this->workshop, ['wsshow' => 'all', 'wssearch' => $search]);
            $this->assertSame($found, self::texts($html, self::LISTED));
        }
    }

    /**
     * Who is behind a sign leads to the works they assess.
     */
    public function test_the_works_of_an_assessor(): void {
        global $DB;
        $third = $DB->get_field('workshop_submissions', 'authorid', ['id' => $this->works['plain']]);
        $html = $this->page($this->workshop);
        $link = '//ul[.dim-workshop-signs]//a';
        $this->assertSame(['Zoe Third did not make 1 assessment'], self::texts($html, $link));
        $this->assertStringContainsString('wsby=' . $third, self::texts($html, $link . '/@href')[0]);
        $html = $this->page($this->workshop, ['wsby' => $third]);
        $this->assertEqualsCanonicalizing(['Apart < & far', 'Missing'], self::texts($html, self::LISTED));
        $this->assertStringContainsString('Works assessed by Zoe Third', $html);

        $this->teachers_may('mod/workshop:viewreviewernames', CAP_PREVENT);
        $html = $this->page($this->workshop, ['wsby' => $third, 'wsshow' => 'all']);
        $this->assertStringNotContainsString('Works assessed by', $html);
        $this->assertSame([], self::find($html, $link));
        $this->assertCount(3, self::find($html, self::LISTED));
    }

    /**
     * The draw lists works without a sign, and its address draws them again.
     */
    public function test_the_draw(): void {
        $html = $this->page($this->workshop);
        $url = self::texts($html, '//p[.dim-workshop-draw]/a/@href')[0];
        $this->assertSame(1, preg_match('~wsshow=sample&wsseed=\d+~', $url));
        $html = $this->page($this->workshop, ['wsshow' => 'sample', 'wsseed' => 7]);
        $this->assertSame(['Plain'], self::texts($html, self::LISTED));
        $this->assertStringContainsString('wsseed=7', self::texts($html, self::LISTED . '/@href')[0], 'the work keeps the draw');
        $this->assertSame(['To review 2', 'Draw 1', 'All 3'], self::texts($html, self::TABS));
    }

    /**
     * One work in detail: its assessments side by side, what was not made, and what the teacher may do.
     */
    public function test_a_work_in_detail(): void {
        global $DB;
        $criterion = $DB->insert_record('workshopform_accumulative', [
            'workshopid' => $this->workshop->id, 'sort' => 1, 'description' => '<p>Aim</p>',
            'descriptionformat' => FORMAT_HTML, 'grade' => 10, 'weight' => 1,
        ]);
        $given = ['submissionid' => $this->works['apart']];
        $assessments = $DB->get_records_menu('workshop_assessments', $given, 'id', 'reviewerid, id');
        foreach ([(int) $this->colleague->id => [10, 'Well "done" <b>'], 0 => [2, '']] as $reviewer => [$grade, $comment]) {
            $DB->insert_record('workshop_grades', [
                'assessmentid' => $assessments[$reviewer] ?? end($assessments), 'strategy' => 'accumulative',
                'dimensionid' => $criterion, 'grade' => $grade, 'peercomment' => $comment, 'peercommentformat' => 0,
            ]);
        }
        $html = $this->page($this->workshop, ['wswork' => $this->works['apart']]);
        $this->assertSame([], self::find($html, self::TITLE), 'the work takes the place of the page');
        $this->assertSame(['Apart < & far'], self::texts($html, '//h2[@id="dim-workshop-review-title"]'));
        $this->assertStringContainsString('The grades go from 16 to 80.', $html);
        $this->assertSame(['1 of 2'], self::texts($html, '//span[.dim-workshop-reviewnav__place]'));
        $this->assertSame(['Criterion', 'Cora League', 'Zoe Third'], self::texts($html, '//thead//th'));
        $this->assertSame(
            ['Aim', '10 of 10Well "done" <b>', '2 of 10'],
            self::texts($html, '//tbody/tr[2]/*')
        );
        $this->assertSame(['Grade, of 80', '80', '16'], self::texts($html, '//tbody/tr[.is-strong]/*'));
        $buttons = self::texts($html, '//div[.dim-workshop-reviewactions]//*[.btn]');
        $this->assertSame(['Checked, go to the next one', 'Assess it myself', 'Set the grade'], $buttons);

        $html = $this->page($this->workshop, ['wswork' => $this->works['missing']]);
        $this->assertStringContainsString('Assessment not made: Zoe Third.', $html);
        $next = '//div[.dim-workshop-reviewactions]//input[@name="next"]/@value';
        $this->assertSame([(string) $this->works['apart']], self::texts($html, $next), 'what is left to review goes round');

        $own = $this->assessment($this->works['missing'], $this->teacher);
        $html = $this->page($this->workshop, ['wswork' => $this->works['missing']]);
        $this->assertSame(
            [$this->workshop->assess_url($own)->out(false)],
            self::texts($html, '//div[.dim-workshop-reviewactions]/a[contains(., "Open my assessment")]/@href')
        );
    }

    /**
     * Who may open no assessment reads its grade, as in core's report, and nothing of what it marked or says.
     */
    public function test_what_an_assessment_says_is_told_to_who_may_open_it(): void {
        global $DB;
        $criterion = $DB->insert_record('workshopform_accumulative', [
            'workshopid' => $this->workshop->id, 'sort' => 1, 'description' => 'Aim', 'descriptionformat' => FORMAT_HTML,
            'grade' => 10, 'weight' => 1,
        ]);
        $assessments = $DB->get_fieldset('workshop_assessments', 'id', ['submissionid' => $this->works['apart']]);
        $DB->insert_record('workshop_grades', [
            'assessmentid' => $assessments[0], 'strategy' => 'accumulative', 'dimensionid' => $criterion, 'grade' => 7,
            'peercomment' => 'A word', 'peercommentformat' => 0,
        ]);
        $DB->set_field('workshop_assessments', 'feedbackauthor', 'In general', ['id' => $assessments[0]]);
        $told = function (): array {
            $html = $this->page($this->workshop, ['wswork' => $this->works['apart']]);
            $this->assertSame(['Grade, of 80', '80', '16'], self::texts($html, '//tbody/tr[.is-strong]/*'));
            return [
                str_contains($html, '7 of 10'), str_contains($html, 'A word'), str_contains($html, 'In general'),
                str_contains($html, 'assessment.php'),
            ];
        };
        $this->assertSame([true, true, true, true], $told(), 'control');
        $this->teachers_may('mod/workshop:viewallsubmissions', CAP_PREVENT);
        $this->assertSame([false, false, false, false], $told());
    }

    /**
     * What the teacher may not do is not offered, and a work that is not theirs to see shows the page.
     */
    public function test_what_a_work_offers(): void {
        $work = ['wswork' => $this->works['plain']];
        $buttons = fn(): array => self::texts($this->page($this->workshop, $work), '//div[.dim-workshop-reviewactions]//*[.btn]');
        $this->assertSame(['Mark as checked', 'Assess it myself', 'Set the grade'], $buttons(), 'control');
        $this->teachers_may('mod/workshop:allocate', CAP_PREVENT);
        $this->assertSame(['Mark as checked', 'Set the grade'], $buttons());
        $this->teachers_may('mod/workshop:overridegrades', CAP_PREVENT);
        $this->assertSame(['Mark as checked'], $buttons());
        $this->teachers_may('mod/workshop:overridegrades', CAP_ALLOW);
        $read = '//a[contains(@href, "submission.php")]';
        $this->assertCount(2, self::find($this->page($this->workshop, $work), $read), 'control: to read it and to grade it');
        $this->teachers_may('mod/workshop:viewallsubmissions', CAP_PREVENT);
        $this->assertSame(['Mark as checked'], $buttons());
        $this->assertCount(0, self::find($this->page($this->workshop, $work), $read));
        $this->teachers_may('mod/workshop:viewallassessments', CAP_PREVENT);
        $html = $this->page($this->workshop, $work);
        $this->assertSame([], self::find($html, '//h2[@id="dim-workshop-review-title"]'));
        $this->assertSame([], self::find($html, '//section[@id="dim-workshop-grades"]'));
        $this->assertStringNotContainsString('Plain', $html);

        $elsewhere = $this->activity(\workshop::PHASE_EVALUATION);
        $other = $this->work($elsewhere, $this->learner, 'Elsewhere');
        $this->teachers_may('mod/workshop:viewallassessments', CAP_ALLOW);
        $this->assertCount(1, self::find($this->page($this->workshop, $work), '//h2[@id="dim-workshop-review-title"]'), 'control');
        $html = $this->page($this->workshop, ['wswork' => $other]);
        $this->assertSame([], self::find($html, '//h2[@id="dim-workshop-review-title"]'));
        $this->assertStringNotContainsString('Elsewhere', $html);
    }

    /**
     * Who may not know the names reads none, nor an order that tells them.
     */
    public function test_names_are_told_to_who_may_know_them(): void {
        $pages = fn(): string => $this->page($this->workshop, ['wsshow' => 'all'])
            . $this->page($this->workshop, ['wswork' => $this->works['apart']]);
        $names = function () use ($pages): array {
            $text = implode(' ', self::texts($pages(), '//ul[.dim-workshop-signs]'))
                . implode(' ', self::texts($pages(), '//ul[.dim-workshop-gradelist]'))
                . implode(' ', self::texts($pages(), '//div[.dim-workshop-columns]'));
            return array_values(array_filter(
                ['Lena Own', 'Cora League', 'Zoe Third'],
                static fn(string $name): bool => str_contains($text, $name)
            ));
        };
        $this->assertSame(['Lena Own', 'Cora League', 'Zoe Third'], $names(), 'control');
        $this->teachers_may('mod/workshop:viewauthornames', CAP_PREVENT);
        $this->assertSame(['Cora League', 'Zoe Third'], $names(), 'the assessors alone');
        $this->teachers_may('mod/workshop:viewreviewernames', CAP_PREVENT);
        $this->assertSame([], $names());
        $html = $this->page($this->workshop, ['wswork' => $this->works['apart']]);
        $this->assertSame(['Criterion', 'Assessment 1', 'Assessment 2'], self::texts($html, '//thead//th'));
        $this->assertSame(
            ['Apart < & far', 'Missing', 'Plain'],
            self::texts($this->page($this->workshop, ['wsshow' => 'all']), self::LISTED),
            'by title'
        );
        $this->assertSame([], self::texts($this->page($this->workshop, ['wsshow' => 'all', 'wssearch' => 'cora']), self::LISTED));
    }

    /**
     * Where only comments are given no grade is drawn, and the page says why.
     */
    public function test_an_activity_with_comments_alone(): void {
        $workshop = $this->activity(\workshop::PHASE_EVALUATION, ['strategy' => 'comments']);
        $work = $this->work($workshop, $this->learner);
        $this->assessment($work, $this->colleague, 100.0);
        $workshop->aggregate_submission_grades();
        $html = $this->page($workshop);
        $this->assertStringContainsString('There are no grades to compare', $html);
        $this->assertSame([], self::find($html, '//span[.dim-workshop-strip]'));
        $this->assertSame([], self::find($this->page($workshop, ['wswork' => $work]), '//tbody/tr[.is-strong]'));
    }
}
