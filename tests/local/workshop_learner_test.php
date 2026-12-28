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
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/workshop_fixture.php');

/**
 * The state follows core's own rules, and what core withholds is withheld.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_learner::class)]
final class workshop_learner_test extends \advanced_testcase {
    use workshop_fixture;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->set_up_course();
    }

    /**
     * Situations of a learner, each with the state it leaves them in.
     *
     * Every pair of neighbours differs in the one fact that decides between them. Phases are written as numbers since core's
     * library is not loaded when a provider runs; dates are seconds from now, and the test asserts both.
     *
     * @return array [phase, dates and settings, own work, examples left, assessments' grades, state]
     */
    public static function situations(): array {
        $late = ['latesubmissions' => 1];
        $before = ['useexamples' => 1, 'examplesmode' => 1];
        $between = ['useexamples' => 1, 'examplesmode' => 2];
        return [
            'being set up' => [10, [], false, 0, [], workshop_learner::PREPARING],
            'nothing sent' => [20, [], false, 0, [], workshop_learner::SUBMIT],
            'nothing sent, in time' => [20, ['submissionend' => 3600], false, 0, [], workshop_learner::SUBMIT],
            'not open yet' => [20, ['submissionstart' => 3600], false, 0, [], workshop_learner::SUBMIT_NOT_OPEN],
            'deadline passed' => [20, ['submissionend' => -3600], false, 0, [], workshop_learner::SUBMIT_OVER],
            'deadline passed, late work accepted' => [
                20, ['submissionend' => -3600] + $late, false, 0, [], workshop_learner::SUBMIT_LATE,
            ],
            'examples before sending' => [20, $before, false, 1, [], workshop_learner::EXAMPLES],
            'examples before sending, all assessed' => [20, $before, false, 0, [], workshop_learner::SUBMIT],
            'examples before assessing, while sending' => [20, $between, false, 1, [], workshop_learner::SUBMIT],
            'examples nobody has to assess' => [
                20, ['useexamples' => 1, 'examplesmode' => 0], false, 1, [], workshop_learner::SUBMIT,
            ],
            'examples before sending, deadline passed' => [
                20, ['submissionend' => -3600] + $before, false, 1, [], workshop_learner::SUBMIT_OVER,
            ],
            'sent' => [20, [], true, 0, [], workshop_learner::SENT],
            'sent, an example added since' => [20, $before, true, 1, [], workshop_learner::EXAMPLES],
            'sent, deadline passed' => [20, ['submissionend' => -3600], true, 0, [], workshop_learner::SENT_FINAL],
            'assessing, late work accepted' => [30, $late, false, 0, [null], workshop_learner::SUBMIT],
            'assessing, late work accepted after a deadline' => [
                30, ['submissionend' => -3600] + $late, false, 0, [null], workshop_learner::SUBMIT_LATE,
            ],
            'assessing, late work accepted, an example never assessed' => [
                30, $late + $before, false, 1, [null], workshop_learner::ASSESS,
            ],
            'assessing, late work accepted, every example assessed' => [
                30, $late + $before, false, 0, [null], workshop_learner::SUBMIT,
            ],
            'assessing without a work, which nothing asks for' => [30, [], false, 0, [null], workshop_learner::ASSESS],
            'assessing without the work the examples ask for' => [30, $between, false, 1, [null], workshop_learner::NEEDS_WORK],
            'examples before assessing' => [30, $between, true, 1, [null], workshop_learner::EXAMPLES],
            'examples before assessing, all assessed' => [30, $between, true, 0, [null], workshop_learner::ASSESS],
            'one left' => [30, [], true, 0, [50.0, null], workshop_learner::ASSESS],
            'one left, not open yet' => [
                30, ['assessmentstart' => 3600], true, 0, [null], workshop_learner::ASSESS_NOT_OPEN,
            ],
            'one left, deadline passed' => [30, ['assessmentend' => -3600], true, 0, [null], workshop_learner::ASSESS_OVER],
            'none left' => [30, [], true, 0, [50.0, 60.0], workshop_learner::ASSESS_DONE],
            'none left, deadline passed' => [
                30, ['assessmentend' => -3600], true, 0, [50.0], workshop_learner::ASSESS_DONE,
            ],
            'none received' => [30, [], true, 0, [], workshop_learner::ASSESS_NONE],
            'none received, deadline passed' => [
                30, ['assessmentend' => -3600], true, 0, [], workshop_learner::ASSESS_OVER,
            ],
            'grades being calculated' => [40, [], true, 0, [null], workshop_learner::EVALUATING],
            'closed' => [50, [], true, 0, [null], workshop_learner::CLOSED],
        ];
    }

    /**
     * Each situation leaves the learner in its state.
     *
     * @param int $phase The phase.
     * @param array $settings Dates, in seconds from now, and other settings.
     * @param bool $sent Whether the learner sent a work.
     * @param int $examplesleft How many examples are not assessed; one more is.
     * @param array $grades The grade of each work the learner received, null for one not assessed.
     * @param string $expected The state.
     */
    #[DataProvider('situations')]
    public function test_the_state(
        int $phase,
        array $settings,
        bool $sent,
        int $examplesleft,
        array $grades,
        string $expected
    ): void {
        $this->assertSame(
            [10, 20, 30, 40, 50, 0, 1, 2],
            [
                \workshop::PHASE_SETUP, \workshop::PHASE_SUBMISSION, \workshop::PHASE_ASSESSMENT, \workshop::PHASE_EVALUATION,
                \workshop::PHASE_CLOSED, (int) \workshop::EXAMPLES_VOLUNTARY, (int) \workshop::EXAMPLES_BEFORE_SUBMISSION,
                (int) \workshop::EXAMPLES_BEFORE_ASSESSMENT,
            ]
        );
        foreach (['submissionstart', 'submissionend', 'assessmentstart', 'assessmentend'] as $date) {
            if (isset($settings[$date])) {
                $settings[$date] += time();
            }
        }
        $workshop = $this->activity($phase, $settings);
        if ($sent) {
            $this->work($workshop, $this->learner);
        }
        if (!empty($settings['useexamples'])) {
            for ($i = 0; $i <= $examplesleft; $i++) {
                $this->assessment(
                    $this->work($workshop, get_admin(), "Example $i", true),
                    $this->learner,
                    $i === $examplesleft ? 50.0 : null,
                    ['weight' => 0]
                );
            }
        }
        foreach ($grades as $grade) {
            $this->assessment($this->work($workshop, $this->another()), $this->learner, $grade);
        }
        $this->assertSame($expected, (new workshop_learner($workshop, $this->learner->id))->state);
    }

    /**
     * Who sends no work in the activity is asked for none, and who assesses none waits for none.
     */
    public function test_a_phase_asks_only_what_the_learner_may_do(): void {
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION);
        $this->assertSame(workshop_learner::SUBMIT, (new workshop_learner($workshop, $this->learner->id))->state);
        $this->learners_may($workshop, 'mod/workshop:submit', CAP_PREVENT);
        $this->assertSame(workshop_learner::NOTHING, (new workshop_learner($workshop, $this->learner->id))->state);

        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $this->work($workshop, $this->learner);
        $this->assertSame(workshop_learner::ASSESS_NONE, (new workshop_learner($workshop, $this->learner->id))->state);
        $this->learners_may($workshop, 'mod/workshop:peerassess', CAP_PREVENT);
        $this->assertSame(workshop_learner::NOTHING, (new workshop_learner($workshop, $this->learner->id))->state);
    }

    /**
     * Who may not assess is not sent to an example, whose page would refuse them, nor to a work core would not take.
     */
    public function test_examples_are_for_who_may_assess(): void {
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['useexamples' => 1, 'examplesmode' => 1]);
        $this->work($workshop, get_admin(), 'Example', true);
        $learner = new workshop_learner($workshop, $this->learner->id);
        $this->assertSame([1, workshop_learner::EXAMPLES], [count($learner->examples), $learner->state]);

        $this->learners_may($workshop, 'mod/workshop:peerassess', CAP_PREVENT);
        $learner = new workshop_learner($workshop, $this->learner->id);
        $this->assertSame([0, workshop_learner::NOTHING], [count($learner->examples), $learner->state]);
    }

    /**
     * The works to assess stay unnamed until the assessment phase, and there until what comes first is done.
     */
    public function test_works_are_withheld_until_the_learner_may_assess(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['useexamples' => 1, 'examplesmode' => 2]);
        $received = $this->assessment($this->work($workshop, $this->colleague), $this->learner);
        $example = $this->assessment($this->work($workshop, get_admin(), 'Example', true), $this->learner, null, ['weight' => 0]);
        $shown = fn(): array => array_keys((new workshop_learner($this->reload($workshop->id), $this->learner->id))->assessments);
        $this->assertSame([], $shown(), 'given out while works are still being sent');

        $DB->set_field('workshop', 'phase', \workshop::PHASE_ASSESSMENT, ['id' => $workshop->id]);
        $this->assertSame([], $shown(), 'no work of one\'s own');
        $this->work($workshop, $this->learner);
        $this->assertSame([], $shown(), 'an example left');
        $DB->set_field('workshop_assessments', 'grade', 50, ['id' => $example]);
        $this->assertSame([$received], $shown(), 'everything done');
    }

    /**
     * The works still to assess come first, in the order they were given; the button of the task leads to the first.
     */
    public function test_what_is_left_comes_first(): void {
        $workshop = $this->activity(\workshop::PHASE_ASSESSMENT);
        $ids = [];
        foreach ([40.0, null, 60.0, null] as $grade) {
            $ids[] = $this->assessment($this->work($workshop, $this->another()), $this->learner, $grade);
        }
        $learner = new workshop_learner($workshop, $this->learner->id);
        $this->assertSame([$ids[1], $ids[3], $ids[0], $ids[2]], array_keys($learner->assessments));
        $this->assertSame([$ids[1], $ids[3]], array_keys($learner->pending));
    }

    /**
     * The examples are listed in the phases core lists them in, for who has to assess them.
     */
    public function test_when_the_examples_are_listed(): void {
        global $DB;
        $workshop = $this->activity(\workshop::PHASE_SUBMISSION, ['useexamples' => 1, 'examplesmode' => 1]);
        $example = $this->work($workshop, get_admin(), 'Example', true);
        $listed = fn(): array => array_keys((new workshop_learner($this->reload($workshop->id), $this->learner->id))->examples);
        $this->assertSame([$example], $listed());
        $DB->set_field('workshop', 'phase', \workshop::PHASE_ASSESSMENT, ['id' => $workshop->id]);
        $this->assertSame([], $listed(), 'their phase is over');
        $DB->set_field('workshop', 'examplesmode', \workshop::EXAMPLES_VOLUNTARY, ['id' => $workshop->id]);
        $this->assertSame([$example], $listed(), 'voluntary');
        $DB->set_field('workshop', 'phase', \workshop::PHASE_CLOSED, ['id' => $workshop->id]);
        $this->assertSame([], $listed(), 'closed');
    }
}
