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
use theme_dimensions\local\workshop;
use theme_dimensions\local\workshop_fixture;
use theme_dimensions\local\workshop_learner;
use theme_dimensions\local\yesno;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/workshop_fixture.php');

/**
 * The page through the renderer core's script calls: who gets it, what it leads to, and what it must not tell.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_learner_page::class)]
#[CoversClass(mod_workshop_renderer::class)]
final class workshop_learner_page_test extends \advanced_testcase {
    use workshop_fixture;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
    }

    /**
     * The activity's page as view.php prints it for the current user.
     *
     * @param \workshop $workshop The activity.
     * @return string The markup.
     */
    private function page(\workshop $workshop): string {
        global $PAGE, $USER;
        $PAGE = new \moodle_page();
        $PAGE->set_url($workshop->view_url());
        $PAGE->set_cm($workshop->cm, $this->course);
        $PAGE->force_theme('dimensions');
        $this->assertSame('mod-workshop-view', $PAGE->pagetype);
        $workshop = $this->reload($workshop->id);
        $workshop->init_initial_bar();
        return $PAGE->get_renderer('mod_workshop', null, RENDERER_TARGET_GENERAL)
            ->view_page($workshop, new \workshop_user_plan($workshop, $USER->id), 'Phase', 0, 'lastname', 'ASC');
    }

    /**
     * The elements a class names in some markup.
     *
     * @param string $html The markup.
     * @param string $path An XPath, in which `.name` in brackets is a class: `//section[.dim-workshop-now]`.
     * @return array The elements.
     */
    private static function find(string $html, string $path): array {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $path = preg_replace('~\[\.([\w-]+)\]~', '[contains(concat(" ", normalize-space(@class), " "), " $1 ")]', $path);
        return iterator_to_array((new \DOMXPath($document))->query($path));
    }

    /**
     * The text of the elements a path finds.
     *
     * @param string $html The markup.
     * @param string $path The path, as {@see self::find()} reads it.
     * @return array
     */
    private static function texts(string $html, string $path): array {
        return array_map(
            static fn(\DOMNode $node): string => trim((string) preg_replace('~\s+~u', ' ', $node->textContent)),
            self::find($html, $path)
        );
    }

    /**
     * A learner gets the theme's page; a teacher, and a learner while the layout is off, core's.
     */
    public function test_who_gets_the_page(): void {
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION);
        $this->assertCount(1, self::find($this->page($workshop), '//div[.dim-workshop]'));

        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $html = $this->page($workshop);
        $this->assertCount(0, self::find($html, '//div[.dim-workshop]'), 'a teacher');
        $this->assertCount(1, self::find($html, '//div[.userplan]'), 'a teacher');

        $this->setUser($this->learner);
        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $html = $this->page($workshop);
        $this->assertCount(0, self::find($html, '//div[.dim-workshop]'), 'the layout off');
        $this->assertCount(1, self::find($html, '//div[.userplan]'), 'the layout off');
    }

    /**
     * The task's button leads where core's own page leads, in each state that has one.
     */
    public function test_where_the_task_leads(): void {
        $link = '//section[.dim-workshop-now]//a[.btn-primary]/@href';

        $workshop = $this->activity(\workshop::PHASE_SUBMISSION);
        $this->assertSame(
            [(new \core\url($workshop->submission_url(), ['edit' => 'on']))->out(false)],
            self::texts($this->page($workshop), $link)
        );

        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $this->assessment($this->work($workshop, $this->colleague), $this->learner, 50.0);
        $next = $this->assessment($this->work($workshop, $this->another(), 'Q&A < 3'), $this->learner);
        $html = $this->page($workshop);
        $this->assertSame([$workshop->assess_url($next)->out(false)], self::texts($html, $link));
        $this->assertSame(['Assess “Q&A < 3”'], self::texts($html, '//section[.dim-workshop-now]//a[.btn-primary]'));
        $this->assertSame(['Assess 1 more submission'], self::texts($html, '//section[.dim-workshop-now]//h2'));
        $this->assertStringNotContainsString('&amp;amp;', $html, 'a title is escaped once');
    }

    /**
     * An example nobody opened is assessed through a form that carries the session key; no address on the page has it.
     */
    public function test_the_session_key_is_in_no_address(): void {
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['useexamples' => 1, 'examplesmode' => 1]);
        $new = $this->work($workshop, get_admin(), 'A new example', true);
        $html = $this->page($workshop);
        $this->assertSame(
            [(new \core\url($workshop->exsubmission_url($new), ['assess' => 'on']))->out(false)],
            self::texts($html, '//section[.dim-workshop-now]//form[@method="post"]/@action')
        );
        $this->assertSame([sesskey()], self::texts($html, '//section[.dim-workshop-now]//form/input[@name="sesskey"]/@value'));
        foreach (self::texts($html, '//@href | //@action') as $address) {
            $this->assertStringNotContainsString('sesskey', $address);
        }

        $opened = $this->assessment($new, $this->learner, null, ['weight' => 0]);
        $this->assertSame(
            [$workshop->exassess_url($opened)->out(false)],
            self::texts($this->page($workshop), '//section[.dim-workshop-now]//a[.btn-primary]/@href'),
            'one already opened'
        );
    }

    /**
     * The author of a work is named only to who may see authors' names.
     */
    public function test_authors_are_named_only_to_who_may_see_them(): void {
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $this->assessment($this->work($workshop, $this->colleague), $this->learner);
        $this->assertTrue(has_capability('mod/workshop:viewauthornames', $workshop->context), 'core\'s default');
        $this->assertStringContainsString('Cora League', $this->page($workshop));

        $this->learners_may($workshop, 'mod/workshop:viewauthornames', CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertStringContainsString('The work', $html);
        $this->assertStringNotContainsString('Cora', $html);
        $this->assertStringNotContainsString('League', $html);
        $this->assertCount(0, self::find($html, '//span[.dim-workshop-works__picture]'));
    }

    /**
     * What others gave the learner's work is told once the activity is closed, and who gave it only to who may see that.
     */
    public function test_the_assessments_received(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_EVALUATION, ['strategy' => 'accumulative']);
        $own = $this->work($workshop, $this->learner, 'My plan');
        $feedback = ['feedbackauthor' => 'Well argued', 'feedbackauthorformat' => FORMAT_HTML];
        $this->assessment($own, $this->colleague, 75.0, $feedback);
        $this->assessment($own, $this->another(), null, ['feedbackauthor' => 'Not finished'] + $feedback);
        $html = $this->page($workshop);
        $this->assertStringNotContainsString('Well argued', $html, 'before the activity is closed');
        $this->assertStringNotContainsString('60 of 80', $html);

        $DB->set_field('workshop', 'phase', \workshop::PHASE_CLOSED, ['id' => $workshop->id]);
        $html = $this->page($workshop);
        $this->assertSame(['Assessment 1 60 of 80'], self::texts($html, '//p[.dim-workshop-written__title]'));
        $this->assertStringContainsString('Well argued', $html);
        $this->assertStringNotContainsString('Not finished', $html, 'an assessment nobody made');
        $this->assertStringNotContainsString('Cora', $html, 'the assessor\'s name');

        $this->learners_may($workshop, 'mod/workshop:viewreviewernames');
        $this->assertSame(
            ['Assessment 1 Cora League · 60 of 80'],
            self::texts($this->page($workshop), '//p[.dim-workshop-written__title]')
        );
    }

    /**
     * The colleagues' assessments are numbered among themselves, whatever place the learner's own has.
     */
    public function test_an_assessment_of_ones_own_takes_no_number(): void {
        $workshop = $this->activity(\workshop::PHASE_CLOSED, ['strategy' => 'comments']);
        $own = $this->work($workshop, $this->learner);
        foreach ([$this->colleague, $this->learner, $this->another()] as $reviewer) {
            $this->assessment($own, $reviewer, 100.0);
        }
        $this->assertSame(
            ['Assessment 1', 'Your assessment', 'Assessment 2'],
            self::texts($this->page($workshop), '//p[.dim-workshop-written__title]')
        );
    }

    /**
     * Late work cannot be changed once sent, except by who may ignore the deadlines, while works are being sent.
     */
    public function test_whether_a_late_work_can_be_changed(): void {
        $settings = ['latesubmissions' => 1, 'submissionend' => time() - DAYSECS];
        $said = fn(\workshop $workshop): array => array_map(
            fn(string $words): bool => str_contains(self::texts($this->page($workshop), '//section[.dim-workshop-now]')[0], $words),
            ['but cannot be changed once sent', 'change it while this phase is open']
        );
        foreach ([\workshop::PHASE_SUBMISSION, \workshop::PHASE_ASSESSMENT] as $phase) {
            $workshop = $this->activity($phase, $settings);
            $this->assertSame([true, false], $said($workshop));
            $this->learners_may($workshop, 'mod/workshop:ignoredeadlines');
            $changes = $phase === \workshop::PHASE_SUBMISSION;
            $this->assertSame([!$changes, $changes], $said($workshop));
        }
    }

    /**
     * A long title is shortened as text: its signs stay, and nothing is read as a tag to close.
     */
    public function test_a_long_title_keeps_its_signs(): void {
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $this->assessment(
            $this->work($workshop, $this->colleague, 'If a < b & b > c then every result of the study holds'),
            $this->learner
        );
        $this->assertSame(
            ['Assess “If a < b & b > c then every result of ...”'],
            self::texts($this->page($workshop), '//section[.dim-workshop-now]//a')
        );
    }

    /**
     * A grade the gradebook hides is not told, and one it shows is.
     */
    public function test_a_hidden_grade_is_not_told(): void {
        $workshop = $this->activity(\workshop::PHASE_CLOSED);
        $this->work($workshop, $this->learner);
        $grade = ['userid' => $this->learner->id, 'rawgrade' => 61];
        grade_update('mod/workshop', $this->course->id, 'mod', 'workshop', $workshop->id, 0, (object) $grade);
        $figures = '//dl[.dim-workshop-grades]//dd';
        $this->assertSame(['61.00 / 80.00'], self::texts($this->page($workshop), $figures));

        $item = \grade_item::fetch(['iteminstance' => $workshop->id, 'itemmodule' => 'workshop', 'itemnumber' => 0]);
        $item->set_hidden(1);
        $html = $this->page($workshop);
        $this->assertSame([], self::texts($html, $figures));
        $this->assertStringNotContainsString('61', implode(self::texts($html, '//section[.dim-workshop-result]')));
        $this->assertStringContainsString('No grade has been released yet.', $html);
    }

    /**
     * What a hidden grade is made of is not told either: the grade of each assessment, and what it marked. The words are.
     */
    public function test_a_hidden_grade_cannot_be_worked_out(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_CLOSED, ['strategy' => 'numerrors']);
        $criterion = $DB->insert_record('workshopform_numerrors', [
            'workshopid' => $workshop->id, 'sort' => 1, 'description' => 'Aim', 'descriptionformat' => FORMAT_HTML,
            'grade0' => 'Absent', 'grade1' => 'Present', 'weight' => 1,
        ]);
        $made = $this->assessment(
            $this->work($workshop, $this->learner),
            $this->colleague,
            75.0,
            ['feedbackauthor' => 'Well argued', 'feedbackauthorformat' => FORMAT_HTML]
        );
        $DB->insert_record('workshop_grades', [
            'assessmentid' => $made, 'strategy' => 'numerrors', 'dimensionid' => $criterion, 'grade' => 1,
        ]);
        grade_update('mod/workshop', $this->course->id, 'mod', 'workshop', $workshop->id, 0, (object) [
            'userid' => $this->learner->id, 'rawgrade' => 60,
        ]);
        $told = fn(string $html): array => [
            str_contains($html, '60 of 80'), str_contains($html, 'Present'), str_contains($html, 'Well argued'),
        ];
        $this->assertSame([true, true, true], $told($this->page($workshop)));

        \grade_item::fetch(['iteminstance' => $workshop->id, 'itemmodule' => 'workshop', 'itemnumber' => 0])->set_hidden(1);
        $this->assertSame([false, false, true], $told($this->page($workshop)));
    }

    /**
     * The page says the grade is the assessments' average only while it is: not once a teacher put another in its place, and
     * not to who cannot read the grade.
     */
    public function test_how_the_grade_was_made_is_said_only_while_true(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_CLOSED);
        $own = $this->work($workshop, $this->learner);
        $this->assessment($own, $this->colleague, 100.0);
        $second = $this->assessment($own, $this->another(), 50.0);
        $release = function (float $percentage) use ($workshop, $own, $DB): void {
            $DB->set_field('workshop_submissions', 'grade', $percentage, ['id' => $own]);
            grade_update('mod/workshop', $this->course->id, 'mod', 'workshop', $workshop->id, 0, (object) [
                'userid' => $this->learner->id, 'rawgrade' => $percentage * 0.8,
            ]);
        };
        $said = fn(): array => preg_grep('~average~', self::texts($this->page($workshop), '//p[.dim-workshop-now__text]')) ?: [];

        $release(75);
        $this->assertSame(["Your work's grade is the average of the 2 assessments."], array_values($said()));
        $DB->set_field('workshop_assessments', 'weight', 3, ['id' => $second]);
        $this->assertSame([], $said(), 'a weight changed since the grade was calculated');
        $release(62.5);
        $this->assertSame(
            ["Your work's grade is the average of the 2 assessments, each with its weight."],
            array_values($said())
        );

        $DB->set_field('workshop_submissions', 'gradeover', 90, ['id' => $own]);
        $this->assertSame([], $said(), 'another grade given in the activity');
        $DB->set_field('workshop_submissions', 'gradeover', null, ['id' => $own]);
        $this->assertCount(1, $said());

        $item = \grade_item::fetch(['iteminstance' => $workshop->id, 'itemmodule' => 'workshop', 'itemnumber' => 0]);
        $item->update_final_grade($this->learner->id, 10);
        $this->assertSame([], $said(), 'another grade given in the gradebook');
        $item->set_hidden(1);
        $this->assertSame([], $said(), 'a hidden grade');
    }

    /**
     * An average is not told of assessments that give no grade.
     */
    public function test_comments_have_no_average(): void {
        global $DB;
        foreach (['accumulative' => 1, 'comments' => 0] as $strategy => $expected) {
            $workshop = $this->activity(\workshop::PHASE_CLOSED, ['strategy' => $strategy]);
            $own = $this->work($workshop, $this->learner);
            $this->assessment($own, $this->colleague, 100.0);
            $this->assessment($own, $this->another(), 100.0);
            $DB->set_field('workshop_submissions', 'grade', 100, ['id' => $own]);
            grade_update('mod/workshop', $this->course->id, 'mod', 'workshop', $workshop->id, 0, (object) [
                'userid' => $this->learner->id, 'rawgrade' => 80,
            ]);
            $texts = self::texts($this->page($workshop), '//p[.dim-workshop-now__text]');
            $this->assertCount($expected, preg_grep('~average~', $texts), $strategy);
        }
    }

    /**
     * With the comments strategy core stores the best grade for every assessment, which is nobody's opinion.
     */
    public function test_comments_give_no_grade(): void {
        $given = '//span[.dim-workshop-works__meta]';
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT, ['strategy' => 'accumulative']);
        $this->assessment($this->work($workshop, $this->colleague), $this->learner, 100.0);
        $this->assertSame(['Cora League · you gave 80 of 80'], self::texts($this->page($workshop), $given));

        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT, ['strategy' => 'comments']);
        $this->assessment($this->work($workshop, $this->colleague), $this->learner, 100.0);
        $this->assertSame(['Cora League'], self::texts($this->page($workshop), $given));
    }

    /**
     * A text of a colleague reaches the page escaped, as a title, a comment of a criterion or a name.
     */
    public function test_what_people_write_is_escaped(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_CLOSED, ['strategy' => 'comments']);
        $criterion = $DB->insert_record('workshopform_comments', [
            'workshopid' => $workshop->id, 'sort' => 1,
            'description' => 'Aim<script>x()</script>', 'descriptionformat' => FORMAT_HTML,
        ]);
        $made = $this->assessment($this->work($workshop, $this->learner, 'Mine <i>x</i> & yours'), $this->colleague, 100.0);
        $DB->insert_record('workshop_grades', [
            'assessmentid' => $made, 'strategy' => 'comments', 'dimensionid' => $criterion, 'grade' => 100,
            'peercomment' => '<img src=x onerror=y()>', 'peercommentformat' => FORMAT_MOODLE,
        ]);
        $html = $this->page($workshop);
        $this->assertCount(0, self::find($html, '//script | //i[text()="x"] | //img[@src="x"]'));
        $this->assertSame(['<img src=x onerror=y()>'], self::texts($html, '//li[.dim-workshop-marks__comment]'));
        $this->assertSame(['Mine x & yours'], self::texts($html, '//h2[@id="dim-workshop-result-title"]'));
    }

    /**
     * How often each mark was given is said in words to a screen reader, beside the figure that is drawn.
     */
    public function test_the_marks_are_counted_in_words(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_CLOSED, ['strategy' => 'accumulative']);
        $criterion = $DB->insert_record('workshopform_accumulative', [
            'workshopid' => $workshop->id, 'sort' => 1, 'description' => 'Aim', 'descriptionformat' => FORMAT_HTML,
            'grade' => 10, 'weight' => 1,
        ]);
        $own = $this->work($workshop, $this->learner);
        foreach ([$this->colleague, $this->another()] as $assessor) {
            $DB->insert_record('workshop_grades', [
                'assessmentid' => $this->assessment($own, $assessor, 80.0), 'strategy' => 'accumulative',
                'dimensionid' => $criterion, 'grade' => 8, 'peercomment' => '', 'peercommentformat' => FORMAT_MOODLE,
            ]);
        }
        $said = '//ul[.dim-workshop-marks]//span[.visually-hidden]';
        $this->assertSame(['Times marked: 2.'], self::texts($this->page($workshop), $said));
    }

    /**
     * Published works are listed to who may read them, with their authors to who may see those.
     */
    public function test_published_works(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_CLOSED);
        $DB->set_field('workshop_submissions', 'published', 1, ['id' => $this->work($workshop, $this->colleague, 'Open work')]);
        $this->assertStringContainsString('Open work', $this->page($workshop));
        $this->assertStringContainsString('Cora League', $this->page($workshop));

        $this->learners_may($workshop, 'mod/workshop:viewauthorpublished', CAP_PREVENT);
        $html = $this->page($workshop);
        $this->assertStringContainsString('Open work', $html);
        $this->assertStringNotContainsString('Cora', $html);

        $this->learners_may($workshop, 'mod/workshop:viewpublishedsubmissions', CAP_PREVENT);
        $this->assertStringNotContainsString('Open work', $this->page($workshop));
    }

    /**
     * One phase is the current step, the ones before it are done, and a phase with dates says them.
     */
    public function test_the_phases(): void {
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT, ['assessmentend' => time() + DAYSECS]);
        $html = $this->page($workshop);
        $trail = '//div[.dim-workshop-trail]/ol/li';
        $this->assertCount(5, self::find($html, $trail));
        $this->assertCount(2, self::find($html, $trail . '[.is-done]'));
        $current = self::texts($html, $trail . '[@aria-current="step"]');
        $this->assertCount(1, $current);
        $this->assertMatchesRegularExpression('~^3 Assessment until \d+ \w+, ~', $current[0]);
        $this->assertSame(['step 3 of 5'], self::texts($html, '//span[.dim-workshop-trailphone__head]/span'));
    }

    /**
     * Every state the learner can be in has its words: none falls through to another's.
     */
    public function test_every_state_has_its_words(): void {
        $source = (string) file_get_contents((new \ReflectionClass(workshop_learner_page::class))->getFileName());
        $now = substr($source, (int) strpos($source, 'private function now()'));
        $now = substr($now, 0, (int) strpos($now, '$action = $this->action();'));
        foreach (array_keys((new \ReflectionClass(workshop_learner::class))->getConstants()) as $state) {
            if (!in_array($state, ['CLOSED', 'NOTHING'], true)) {
                $this->assertMatchesRegularExpression('~workshop_learner::' . $state . ' =>~', $now);
            }
        }
    }

    /**
     * Core heads the page of a work with "My submission" whoever wrote it; somebody else's is a submission.
     */
    public function test_somebody_elses_work_is_not_headed_as_mine(): void {
        global $PAGE;
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $heading = function (string $theme, int $id, string $script = 'submission') use ($workshop): string {
            global $PAGE;
            $PAGE = new \moodle_page();
            $PAGE->set_url("/mod/workshop/$script.php", ['cmid' => $workshop->cm->id, 'id' => $id]);
            $PAGE->set_cm($workshop->cm, $this->course);
            $PAGE->force_theme($theme);
            return $PAGE->get_renderer('mod_workshop', null, RENDERER_TARGET_GENERAL)
                ->heading(get_string('mysubmission', 'workshop'), 3);
        };
        $own = $this->work($workshop, $this->learner);
        $other = $this->work($workshop, $this->colleague);

        $this->assertSame('Submission', strip_tags($heading('dimensions', $other)));
        $this->assertSame('My submission', strip_tags($heading('dimensions', $own)));
        $this->assertSame('My submission', strip_tags($heading('dimensions', 0)), 'the page that names no work shows one\'s own');
        $this->assertSame('My submission', strip_tags($heading('dimensions', $other, 'view')), 'another page');
        set_config(workshop::SETTING, yesno::NO, 'theme_dimensions');
        $this->assertSame($heading('boost', $other), $heading('dimensions', $other), 'the layout off');
    }
}
