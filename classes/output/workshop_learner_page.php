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
 * Theme Dimensions - The Workshop activity's page for a learner
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\plaintext;
use theme_dimensions\local\workshop_learner;
use theme_dimensions\local\workshop_marks;

/**
 * The activity's page for a learner: the phases in a line, what to do now, and under it the works and the result.
 *
 * It replaces core's phase board and its stack of folding regions. Everything here is already on core's pages for the same
 * reader; names of colleagues follow the capabilities core asks for each list.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_learner_page implements \renderable, \templatable {
    /** @var \workshop The activity. */
    private readonly \workshop $workshop;

    /** @var \core\context\module The activity's context. */
    private readonly \core\context\module $context;

    /**
     * Prepare the page.
     *
     * @param workshop_learner $learner The learner's state.
     */
    public function __construct(
        /** @var workshop_learner The learner's state. */
        private readonly workshop_learner $learner,
    ) {
        $this->workshop = $learner->workshop;
        $this->context = $learner->workshop->context;
    }

    /**
     * Export the page for theme_dimensions/workshop_learner.
     *
     * @param \renderer_base $output The mod_workshop renderer of the page.
     * @return array
     */
    #[\Override]
    public function export_for_template(\renderer_base $output): array {
        $closed = $this->learner->state === workshop_learner::CLOSED;
        $released = $closed ? ($this->workshop->get_gradebook_grades($this->learner->userid) ?: null) : null;
        $context = [
            'trail' => $this->trail($released !== null),
            'now' => $closed ? null : $this->now(),
            'result' => $closed ? $this->result($output, $released) : null,
            'cards' => array_values(array_filter([
                $this->examples(),
                $this->works($output),
            ])),
            'aside' => array_values(array_filter([
                $this->own_work(),
                $this->instructions(),
            ])),
            'published' => $closed ? $this->published($output) : null,
        ];
        // A phase may leave nothing beside the task, and a column with nothing in it is not drawn.
        $context['columns'] = (bool) ($context['cards'] && $context['aside']);
        return $context;
    }

    /**
     * The five phases, each with its state and its dates.
     *
     * @param bool $released Whether the learner has a grade to read.
     * @return array
     */
    private function trail(bool $released): array {
        $names = [
            \workshop::PHASE_SETUP => get_string('workshopphasesetup', 'theme_dimensions'),
            \workshop::PHASE_SUBMISSION => get_string('workshopphasesubmission', 'theme_dimensions'),
            \workshop::PHASE_ASSESSMENT => get_string('workshopphaseassessment', 'theme_dimensions'),
            \workshop::PHASE_EVALUATION => get_string('workshopphaseevaluation', 'theme_dimensions'),
            \workshop::PHASE_CLOSED => get_string('workshopphaseclosed', 'theme_dimensions'),
        ];
        $workshop = $this->workshop;
        $phases = [];
        foreach ($names as $code => $name) {
            $done = $code < $workshop->phase;
            $current = $code == $workshop->phase;
            $detail = match ($code) {
                \workshop::PHASE_SUBMISSION => $this->dates($workshop->submissionstart, $workshop->submissionend, $current),
                \workshop::PHASE_ASSESSMENT => $this->dates($workshop->assessmentstart, $workshop->assessmentend, $current),
                \workshop::PHASE_EVALUATION => $done || $current
                    ? ''
                    : $this->after($workshop->assessmentend),
                default => '',
            };
            if ($detail === '') {
                $detail = match (true) {
                    $done => get_string('workshopphasedone', 'theme_dimensions'),
                    $code === \workshop::PHASE_CLOSED && !$current => get_string('workshopphaseresult', 'theme_dimensions'),
                    $current && $code !== \workshop::PHASE_CLOSED => get_string('workshopphasecurrent', 'theme_dimensions'),
                    $current && $released => get_string('workshopphasereleased', 'theme_dimensions'),
                    default => '',
                };
            }
            $phases[] = [
                'number' => count($phases) + 1,
                'name' => $name,
                'detail' => $detail,
                'done' => $done,
                'current' => $current,
            ];
        }
        $position = array_search(true, array_column($phases, 'current'), true);
        return [
            'phases' => $phases,
            'name' => $phases[$position]['name'],
            'detail' => $phases[$position]['detail'],
            'position' => get_string(
                'workshopphaseof',
                'theme_dimensions',
                ['number' => $phases[$position]['number'], 'total' => count($phases)]
            ),
        ];
    }

    /**
     * The dates of a phase in a few words.
     *
     * @param int|string $start When it starts, 0 for no date.
     * @param int|string $end When it ends, 0 for no date.
     * @param bool $current Whether it is the phase in force, whose end matters to the minute.
     * @return string Empty without a date.
     */
    private function dates(int|string $start, int|string $end, bool $current): string {
        $day = static fn(int|string $time): string => userdate($time, get_string('strftimedateshort', 'langconfig'));
        $moment = static fn(int|string $time): string => $day($time) . ', '
            . userdate($time, get_string('strftimetime', 'langconfig'));
        return match (true) {
            $current && $start > time() => get_string('workshopphasefrom', 'theme_dimensions', $moment($start)),
            $current && $end > 0 => get_string('workshopphaseuntil', 'theme_dimensions', $moment($end)),
            $start > 0 && $end > 0 => get_string(
                'workshopphaserange',
                'theme_dimensions',
                ['start' => $day($start), 'end' => $day($end)]
            ),
            $start > 0 => get_string('workshopphasefrom', 'theme_dimensions', $day($start)),
            $end > 0 => get_string('workshopphaseuntil', 'theme_dimensions', $day($end)),
            default => '',
        };
    }

    /**
     * When a phase without dates begins: after the last day of the one before it.
     *
     * @param int|string $end When the phase before it ends, 0 for no date.
     * @return string Empty without a date.
     */
    private function after(int|string $end): string {
        return $end > 0
            ? get_string('workshopphaseafter', 'theme_dimensions', userdate($end, get_string('strftimedateshort', 'langconfig')))
            : '';
    }

    /**
     * The one thing to do now, or why there is nothing.
     *
     * @return array
     */
    private function now(): array {
        $learner = $this->learner;
        $state = $learner->state;
        $total = count($learner->assessments);
        $assessed = $total - count($learner->pending);
        $counts = get_string('workshopnowassessed', 'theme_dimensions', ['done' => $assessed, 'total' => $total]);
        $sending = $this->deadline($this->workshop->submissionend);
        $assessing = $this->deadline($this->workshop->assessmentend);

        [$title, $texts] = match ($state) {
            workshop_learner::PREPARING => [
                get_string('workshopnowpreparing', 'theme_dimensions'),
                [$this->workshop->submissionstart > time()
                    ? get_string('workshopnowpreparingfrom', 'theme_dimensions', $this->moment($this->workshop->submissionstart))
                    : get_string('workshopnowpreparing_text', 'theme_dimensions')],
            ],
            workshop_learner::EXAMPLES => [
                $this->examples_title(),
                $this->workshop->phase == \workshop::PHASE_SUBMISSION
                    ? [get_string('workshopnowexamples_send', 'theme_dimensions'), $sending]
                    : [get_string('workshopnowexamples_assess', 'theme_dimensions'), $assessing],
            ],
            workshop_learner::SUBMIT => [
                get_string('workshopnowsubmit', 'theme_dimensions'),
                $this->workshop->phase == \workshop::PHASE_ASSESSMENT
                    ? [$sending, get_string('workshopnowsubmit_once', 'theme_dimensions')]
                    : [$sending],
            ],
            workshop_learner::SUBMIT_LATE => [
                get_string('workshopnowsubmitlate', 'theme_dimensions'),
                // Core lets who may ignore the deadlines change a late work, while works are being sent.
                [$this->workshop->modifying_submission_allowed($learner->userid)
                    ? get_string('workshopnowsubmitlate_change', 'theme_dimensions', $this->moment($this->workshop->submissionend))
                    : get_string('workshopnowsubmitlate_text', 'theme_dimensions', $this->moment($this->workshop->submissionend))],
            ],
            workshop_learner::SUBMIT_NOT_OPEN => [
                get_string('workshopnowsubmitnotopen', 'theme_dimensions', $this->moment($this->workshop->submissionstart)),
                [],
            ],
            workshop_learner::SUBMIT_OVER => [
                get_string('workshopnowsubmitover', 'theme_dimensions'),
                [get_string('workshopnowsubmitover_text', 'theme_dimensions', $this->moment($this->workshop->submissionend))],
            ],
            workshop_learner::SENT => [
                get_string('workshopnowsent', 'theme_dimensions'),
                [$this->workshop->submissionend > time()
                    ? get_string('workshopnowsent_until', 'theme_dimensions', $this->moment($this->workshop->submissionend))
                    : get_string('workshopnowsent_phase', 'theme_dimensions')],
            ],
            workshop_learner::SENT_FINAL => [
                get_string('workshopnowsent', 'theme_dimensions'),
                [$this->workshop->assessmentstart > time()
                    ? get_string('workshopnowsent_finalfrom', 'theme_dimensions', $this->moment($this->workshop->assessmentstart))
                    : get_string('workshopnowsent_final', 'theme_dimensions')],
            ],
            workshop_learner::NEEDS_WORK => [
                get_string('workshopnowneedswork', 'theme_dimensions'),
                [get_string('workshopnowneedswork_text', 'theme_dimensions')],
            ],
            workshop_learner::ASSESS => [$this->assess_title($assessed), [$assessed ? $counts : '', $assessing]],
            workshop_learner::ASSESS_NOT_OPEN => [
                get_string('workshopnowassessnotopen', 'theme_dimensions', $this->moment($this->workshop->assessmentstart)),
                [get_string('workshopnowassessnotopen_text', 'theme_dimensions')],
            ],
            workshop_learner::ASSESS_OVER => [
                get_string('workshopnowassessover', 'theme_dimensions'),
                [
                    get_string('workshopnowassessover_text', 'theme_dimensions', $this->moment($this->workshop->assessmentend)),
                    $total ? $counts : '',
                ],
            ],
            workshop_learner::ASSESS_DONE => [
                get_string('workshopnowassessdone', 'theme_dimensions'),
                [match (true) {
                    !$learner->assessing => get_string('workshopnowresult', 'theme_dimensions'),
                    $this->workshop->assessmentend > time() => get_string(
                        'workshopnowassessdone_until',
                        'theme_dimensions',
                        $this->moment($this->workshop->assessmentend)
                    ),
                    default => get_string('workshopnowassessdone_phase', 'theme_dimensions'),
                }],
            ],
            workshop_learner::ASSESS_NONE => [
                get_string('workshopnowassessnone', 'theme_dimensions'),
                [get_string('workshopnowassessnone_text', 'theme_dimensions')],
            ],
            workshop_learner::WAITING => [
                get_string('titlewaiting', 'workshopallocation_live'),
                [get_string('textwaiting', 'workshopallocation_live')],
            ],
            workshop_learner::OUTSIDE => [
                get_string('titleoutside', 'workshopallocation_live'),
                [get_string('textoutside', 'workshopallocation_live')],
            ],
            workshop_learner::EVALUATING => [
                get_string('workshopnowevaluating', 'theme_dimensions'),
                [get_string('workshopnowresult', 'theme_dimensions')],
            ],
            default => [get_string('workshopnownothing', 'theme_dimensions'), []],
        };

        $action = $this->action();
        return [
            'state' => $state,
            'label' => match ($state) {
                workshop_learner::SENT, workshop_learner::SENT_FINAL, workshop_learner::ASSESS_DONE =>
                    get_string('workshoplabeldone', 'theme_dimensions'),
                workshop_learner::PREPARING, workshop_learner::SUBMIT_NOT_OPEN, workshop_learner::ASSESS_NOT_OPEN,
                workshop_learner::ASSESS_NONE, workshop_learner::WAITING, workshop_learner::EVALUATING =>
                    get_string('workshoplabelwait', 'theme_dimensions'),
                default => $action
                    ? get_string('workshoplabelnow', 'theme_dimensions')
                    : get_string('workshoplabelfornow', 'theme_dimensions'),
            },
            'title' => $title,
            'text' => implode(' ', array_filter($texts)),
            'task' => $action && $action['primary'],
            'action' => $action,
        ];
    }

    /**
     * The button of the task.
     *
     * @return array|null Null when the state leaves nothing to press.
     */
    private function action(): ?array {
        $learner = $this->learner;
        switch ($learner->state) {
            case workshop_learner::EXAMPLES:
                $example = $learner->next_example();
                return ['primary' => true, 'label' => $this->assess_label($example->title)] + $this->example_link($example);

            case workshop_learner::SUBMIT:
            case workshop_learner::SUBMIT_LATE:
                return [
                    'primary' => true,
                    'label' => $learner->state === workshop_learner::SUBMIT
                        ? get_string('workshopsend', 'theme_dimensions')
                        : get_string('workshopsendlate', 'theme_dimensions'),
                    'url' => (new \core\url($this->workshop->submission_url(), ['edit' => 'on']))->out(false),
                ];

            case workshop_learner::SENT:
            case workshop_learner::SENT_FINAL:
                return [
                    'primary' => false,
                    'label' => get_string('workshopsee', 'theme_dimensions'),
                    'url' => $this->workshop->submission_url($learner->submission->id)->out(false),
                ];

            case workshop_learner::ASSESS:
                $next = $learner->pending[array_key_first($learner->pending)];
                return [
                    'primary' => true,
                    'label' => $this->assess_label($next->submissiontitle),
                    'url' => $this->workshop->assess_url($next->id)->out(false),
                ];

            default:
                return null;
        }
    }

    /**
     * Where an example is assessed.
     *
     * An example nobody opened yet has no assessment: core creates it on the way, which asks for the session key, so that
     * link is a form.
     *
     * @param \stdClass $example As \workshop::get_examples_for_reviewer() returns it.
     * @return array The `url`, and the `sesskey` of a form.
     */
    private function example_link(\stdClass $example): array {
        if ($example->assessmentid) {
            return ['url' => $this->workshop->exassess_url($example->assessmentid)->out(false)];
        }
        return [
            'url' => (new \core\url($this->workshop->exsubmission_url($example->id), ['assess' => 'on']))->out(false),
            'sesskey' => sesskey(),
        ];
    }

    /**
     * The title of the task while examples are left.
     *
     * @return string
     */
    private function examples_title(): string {
        $left = count(array_filter($this->learner->examples, static fn(\stdClass $example): bool => $example->grade === null));
        return $left === 1
            ? get_string('workshopnowexample', 'theme_dimensions')
            : get_string('workshopnowexamples', 'theme_dimensions', $left);
    }

    /**
     * The title of the task while works are left to assess.
     *
     * @param int $assessed How many are assessed already.
     * @return string
     */
    private function assess_title(int $assessed): string {
        $pending = $this->learner->pending;
        $left = count($pending);
        if ($left === 1 && $pending[array_key_first($pending)]->authorid == $this->learner->userid) {
            return get_string('workshopnowassessself', 'theme_dimensions');
        }
        return match (true) {
            $left === 1 && $assessed > 0 => get_string('workshopnowassessmoreone', 'theme_dimensions'),
            $left === 1 => get_string('workshopnowassessone', 'theme_dimensions'),
            $assessed > 0 => get_string('workshopnowassessmore', 'theme_dimensions', $left),
            default => get_string('workshopnowassess', 'theme_dimensions', $left),
        };
    }

    /**
     * The examples, with what the learner gave each.
     *
     * @return array|null
     */
    private function examples(): ?array {
        if (!$this->learner->examples) {
            return null;
        }
        $rows = [];
        $next = $this->learner->examplesfirst ? $this->learner->next_example()->id : 0;
        foreach ($this->learner->examples as $example) {
            $rows[] = [
                'title' => $this->plain($example->title),
                'url' => $this->workshop->exsubmission_url($example->id)->out(false),
                'meta' => $this->given($example->grade),
                'status' => $this->status($example->grade !== null, $example->id == $next),
                'action' => ['label' => $this->assess_word($example->grade)] + $this->example_link($example),
            ];
        }
        return ['title' => get_string('workshopexamples', 'theme_dimensions'), 'rows' => $rows];
    }

    /**
     * The works the learner assesses, or assessed once the phase is over.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null
     */
    private function works(\renderer_base $output): ?array {
        if (!$this->learner->assessments) {
            return null;
        }
        $shownames = has_capability('mod/workshop:viewauthornames', $this->context);
        $next = $this->learner->assessing ? array_key_first($this->learner->pending) : null;
        $closed = $this->learner->state === workshop_learner::CLOSED;
        $rows = [];
        foreach ($this->learner->assessments as $id => $assessment) {
            $own = $assessment->authorid == $this->learner->userid;
            $author = $shownames && !$own ? $this->person($output, $assessment, 'author') : null;
            $rows[] = [
                'title' => $this->plain($assessment->submissiontitle),
                'url' => $this->workshop->submission_url($assessment->submissionid)->out(false),
                'picture' => $author['picture'] ?? '',
                'meta' => implode(' · ', array_filter([
                    $own ? get_string('workshopownwork', 'theme_dimensions') : ($author['name'] ?? ''),
                    $this->given($assessment->grade),
                ])),
                'status' => $this->status($assessment->grade !== null, $id === $next),
                'action' => $this->learner->assessing ? [
                    'label' => $this->assess_word($assessment->grade),
                    'url' => $this->workshop->assess_url($id)->out(false),
                ] : null,
                'feedback' => $closed && trim((string) $assessment->feedbackreviewer) !== ''
                    ? $output->render(new \workshop_feedback_reviewer($assessment))
                    : '',
            ];
        }
        return [
            'title' => $this->workshop->phase == \workshop::PHASE_ASSESSMENT
                ? get_string('workshopworks', 'theme_dimensions')
                : get_string('workshopworksdone', 'theme_dimensions'),
            'rows' => $rows,
        ];
    }

    /**
     * The learner's own work.
     *
     * @return array|null Null for who sends none, before any can be sent, and once the result shows it.
     */
    private function own_work(): ?array {
        $learner = $this->learner;
        if (!$learner->submits || in_array($learner->state, [workshop_learner::PREPARING, workshop_learner::CLOSED], true)) {
            return null;
        }
        $card = ['title' => get_string('workshopownwork', 'theme_dimensions')];
        if (!$learner->submission) {
            $locked = $learner->state === workshop_learner::EXAMPLES;
            return $card + [
                'text' => match (true) {
                    $locked => get_string('workshoplocked_text', 'theme_dimensions'),
                    in_array($learner->state, [
                        workshop_learner::SUBMIT, workshop_learner::SUBMIT_LATE, workshop_learner::SUBMIT_NOT_OPEN,
                    ], true) => get_string('workshopnotsent', 'theme_dimensions'),
                    default => get_string('workshopnowork', 'theme_dimensions'),
                },
                'locked' => $locked,
            ];
        }
        $changed = $learner->submission->timemodified > $learner->submission->timecreated;
        return $card + [
            'work' => $this->plain($learner->submission->title),
            'url' => $this->workshop->submission_url($learner->submission->id)->out(false),
            'text' => implode(' ', array_filter([
                $changed
                    ? get_string('workshopchangedon', 'theme_dimensions', $this->moment($learner->submission->timemodified))
                    : get_string('workshopsenton', 'theme_dimensions', $this->moment($learner->submission->timecreated)),
                $learner->editable || $learner->examplesfirst ? '' : get_string('workshopfinal', 'theme_dimensions'),
            ])),
        ];
    }

    /**
     * What the teacher wrote for this phase: the activity's description, or how to send a work or to assess one.
     *
     * @return array|null
     */
    private function instructions(): ?array {
        $workshop = $this->workshop;
        [$title, $content] = match ((int) $workshop->phase) {
            \workshop::PHASE_SETUP => [
                get_string('introduction', 'workshop'),
                trim((string) $workshop->intro) === '' ? '' : format_module_intro('workshop', $workshop, $workshop->cm->id),
            ],
            \workshop::PHASE_SUBMISSION => [
                get_string('workshophowtosend', 'theme_dimensions'),
                $this->written('instructauthors', $workshop->instructauthors, $workshop->instructauthorsformat),
            ],
            \workshop::PHASE_ASSESSMENT => [
                get_string('workshophowtoassess', 'theme_dimensions'),
                $this->written('instructreviewers', $workshop->instructreviewers, $workshop->instructreviewersformat),
            ],
            default => ['', ''],
        };
        return $content === '' ? null : ['title' => $title, 'content' => $content];
    }

    /**
     * The result once the activity is closed: the grades core released, the conclusion and what the assessments say.
     *
     * @param \renderer_base $output The renderer.
     * @param \workshop_final_grades|null $released The grades the gradebook lets the learner read, null for none.
     * @return array
     */
    private function result(\renderer_base $output, ?\workshop_final_grades $released): array {
        $submission = $this->learner->submits ? $this->learner->submission : null;
        $grades = [];
        foreach (
            [
                'submissiongrade' => get_string('workshopresultwork', 'theme_dimensions'),
                'assessmentgrade' => get_string('workshopresultassessing', 'theme_dimensions'),
            ] as $which => $label
        ) {
            if ($released && $released->$which) {
                // The long spelling is the grade and what it is out of, where the item shows points.
                [$grade, $long] = [$released->$which->str_grade, $released->$which->str_long_grade];
                $split = str_starts_with($long, $grade);
                $grades[] = [
                    'grade' => $split ? $grade : $long,
                    'max' => $split ? substr($long, strlen($grade)) : '',
                    'label' => $label,
                    'hidden' => (bool) $released->$which->hidden,
                ];
            }
        }
        // The grade of each assessment and its marks give the hidden grade away: they stay on core's page of the work.
        $hidden = $this->grade_is_hidden();
        $assessments = $submission && $this->workshop->assessments_available()
            ? $this->received($output, $submission->id, $hidden)
            : [];
        $count = count($assessments);
        $criteria = $hidden ? [] : workshop_marks::by_criterion($this->workshop, array_keys($assessments));
        foreach ($criteria as &$criterion) {
            foreach ($criterion['marks'] as &$mark) {
                $mark['counted'] = get_string('workshopmarkcount', 'theme_dimensions', $mark['count']);
            }
            unset($mark);
        }
        unset($criterion);
        return [
            'work' => $submission ? $this->plain($submission->title) : '',
            'url' => $submission ? $this->workshop->submission_url($submission->id)->out(false) : '',
            'nowork' => $this->learner->submits && !$submission,
            'grades' => $grades,
            'average' => $released?->submissiongrade && $submission ? $this->average($submission, $released->submissiongrade) : '',
            'conclusion' => $this->written('conclusion', $this->workshop->conclusion, $this->workshop->conclusionformat),
            'feedback' => $submission && $submission->gradeoverby && trim((string) $submission->feedbackauthor) !== ''
                ? $output->render(new \workshop_feedback_author($submission))
                : '',
            'hascriteria' => (bool) $criteria,
            'criteriatitle' => $count === 1
                ? get_string('workshopmarksone', 'theme_dimensions')
                : get_string('workshopmarks', 'theme_dimensions', $count),
            'criteria' => $criteria,
            'hasassessments' => (bool) $assessments,
            'assessments' => array_values($assessments),
        ];
    }

    /**
     * Whether the gradebook hides the grade of the learner's work from them.
     *
     * @return bool
     */
    private function grade_is_hidden(): bool {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $gradebook = grade_get_grades(
            $this->workshop->course->id,
            'mod',
            'workshop',
            $this->workshop->id,
            $this->learner->userid
        );
        $grade = $gradebook->items[0]->grades[$this->learner->userid] ?? null;
        return $grade && $grade->hidden && !has_capability('moodle/grade:viewhidden', $this->context);
    }

    /**
     * How the grade of the work was made, said only while it is true: core averages the assessments by their weights, and a
     * teacher may put another grade in its place, in the activity or in the gradebook.
     *
     * @param \stdClass $submission The learner's work.
     * @param \stdClass $released Its grade as the gradebook gives it.
     * @return string Empty when the grade is something else.
     */
    private function average(\stdClass $submission, \stdClass $released): string {
        $sum = $weights = 0;
        $different = [];
        foreach ($this->workshop->get_assessments_of_submission($submission->id) as $assessment) {
            if ($assessment->grade !== null && $assessment->weight > 0) {
                $sum += $assessment->grade * $assessment->weight;
                $weights += $assessment->weight;
                $different[$assessment->weight][] = $assessment->id;
            }
        }
        $count = array_sum(array_map('count', $different));
        if (
            $count < 2
            || !$this->graded()
            || $released->overridden
            || $submission->gradeover !== null
            || $submission->grade === null
            || abs($sum / $weights - $submission->grade) > 0.001
        ) {
            return '';
        }
        return count($different) === 1
            ? get_string('workshopaverage', 'theme_dimensions', $count)
            : get_string('workshopaverageweighted', 'theme_dimensions', $count);
    }

    /**
     * The assessments of the learner's work, as core shows them to its author: only the ones made, and the names of who
     * made them only to who may see those.
     *
     * @param \renderer_base $output The renderer.
     * @param int|string $submissionid The learner's work.
     * @param bool $hidden Whether the grade of the work is hidden, and with it the ones it is made of.
     * @return array By assessment id.
     */
    private function received(\renderer_base $output, int|string $submissionid, bool $hidden): array {
        $made = array_filter(
            $this->workshop->get_assessments_of_submission($submissionid),
            static fn(\stdClass $assessment): bool => $assessment->grade !== null
        );
        // Core orders them by the assessors' names, which tells something about names it hides.
        ksort($made);
        $shownames = has_capability('mod/workshop:viewreviewernames', $this->context);
        $received = [];
        $number = 0;
        foreach ($made as $id => $record) {
            $assessment = $this->workshop->prepare_assessment($record, null, ['showweight' => true]);
            $own = $record->reviewerid == $this->learner->userid;
            $reviewer = $shownames && !$own ? $this->person($output, $record, 'reviewer') : null;
            $files = [];
            foreach ($assessment->get_overall_feedback_attachments() ?: [] as $file) {
                $files[] = ['name' => ltrim($file->filepath . $file->filename, '/'), 'url' => $file->fileurl->out(false)];
            }
            $received[$id] = [
                'title' => $own
                    ? get_string('assessmentbyyourself', 'workshop')
                    : get_string('workshopassessmentnumber', 'theme_dimensions', ++$number),
                'meta' => implode(' · ', array_filter([
                    $reviewer['name'] ?? '',
                    $this->graded() && !$hidden ? $this->grade($record->grade) : '',
                    $record->weight == 1 ? '' : get_string('weightinfo', 'workshop', $record->weight),
                ])),
                'content' => $assessment->get_overall_feedback_content() ?: '',
                'files' => $files,
            ];
        }
        return $received;
    }

    /**
     * The works the teacher published for everybody.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null
     */
    private function published(\renderer_base $output): ?array {
        if (!has_capability('mod/workshop:viewpublishedsubmissions', $this->context)) {
            return null;
        }
        $shownames = has_capability('mod/workshop:viewauthorpublished', $this->context);
        $rows = [];
        foreach ($this->workshop->get_published_submissions() as $submission) {
            $author = $shownames ? $this->person($output, $submission, 'author') : null;
            $rows[] = [
                'title' => $this->plain($submission->title),
                'url' => $this->workshop->submission_url($submission->id)->out(false),
                'picture' => $author['picture'] ?? '',
                'meta' => $author['name'] ?? '',
            ];
        }
        return $rows ? ['title' => get_string('publishedsubmissions', 'workshop'), 'rows' => $rows] : null;
    }

    /**
     * A person's name and picture from the prefixed fields of a core record.
     *
     * @param \renderer_base $output The renderer.
     * @param \stdClass $record The record.
     * @param string $prefix The prefix of the person's fields.
     * @return array The plain `name` and the HTML `picture`.
     */
    private function person(\renderer_base $output, \stdClass $record, string $prefix): array {
        $fields = \core_user\fields::get_picture_fields();
        $user = username_load_fields_from_object(new \stdClass(), $record, $prefix, $fields);
        $user->id = $record->{$prefix . 'id'};
        return [
            'name' => fullname($user),
            'picture' => $output->user_picture($user, ['courseid' => $this->workshop->course->id, 'size' => 35, 'link' => false]),
        ];
    }

    /**
     * The state of a row: assessed, the next one, or not started.
     *
     * @param bool $assessed Whether the learner assessed it.
     * @param bool $next Whether the button of the task leads to it.
     * @return array
     */
    private function status(bool $assessed, bool $next): array {
        return match (true) {
            $assessed => ['done' => true, 'text' => get_string('workshopassessed', 'theme_dimensions')],
            $next => ['next' => true, 'text' => get_string('workshopnext', 'theme_dimensions')],
            default => ['text' => get_string('workshopnotassessed', 'theme_dimensions')],
        };
    }

    /**
     * The word of a row's button.
     *
     * @param string|null $grade The grade given, null before the assessment.
     * @return string
     */
    private function assess_word(?string $grade): string {
        return $grade === null ? get_string('assess', 'workshop') : get_string('workshopreview', 'theme_dimensions');
    }

    /**
     * The words of the task's button, with the start of the work's title.
     *
     * @param string $title The title as stored.
     * @return string
     */
    private function assess_label(string $title): string {
        return get_string('workshopassesstitle', 'theme_dimensions', plaintext::shorten($this->plain($title), 42));
    }

    /**
     * What the learner gave a work, in a few words.
     *
     * @param string|null $grade The stored percentage, null before the assessment.
     * @return string
     */
    private function given(?string $grade): string {
        return $grade === null || !$this->graded()
            ? ''
            : get_string('workshopgave', 'theme_dimensions', $this->grade($grade));
    }

    /**
     * Whether an assessment gives a grade: with the comments strategy core stores the best grade for everybody.
     *
     * @return bool
     */
    private function graded(): bool {
        return $this->workshop->strategy !== 'comments';
    }

    /**
     * A stored percentage as the activity's own grade.
     *
     * @param string $grade The stored percentage.
     * @return string
     */
    private function grade(string $grade): string {
        return get_string('workshopgrade', 'theme_dimensions', [
            'received' => $this->workshop->real_grade($grade),
            'max' => $this->workshop->real_grade(100),
        ]);
    }

    /**
     * A deadline that has not passed, as a sentence.
     *
     * @param int|string $time The deadline, 0 for none.
     * @return string Empty without a deadline ahead.
     */
    private function deadline(int|string $time): string {
        return $time > time()
            ? get_string('workshopdeadline', 'theme_dimensions', [
                'date' => userdate($time, get_string('strftimedaydatetime', 'langconfig')),
                'distance' => \workshop::timestamp_formats($time)->distanceday,
            ])
            : '';
    }

    /**
     * A moment in full.
     *
     * @param int|string $time The timestamp.
     * @return string
     */
    private function moment(int|string $time): string {
        return userdate($time, get_string('strftimedatetime', 'langconfig'));
    }

    /**
     * A text of the activity's settings, formatted, with its files.
     *
     * @param string $area The file area, which is the field's name.
     * @param string|null $text The stored text.
     * @param int|string $format Its format.
     * @return string HTML, empty for an empty text.
     */
    private function written(string $area, ?string $text, int|string $format): string {
        if (trim((string) $text) === '') {
            return '';
        }
        $text = file_rewrite_pluginfile_urls(
            $text,
            'pluginfile.php',
            $this->context->id,
            'mod_workshop',
            $area,
            null,
            \workshop::instruction_editors_options($this->context)
        );
        return format_text($text, $format, ['overflowdiv' => true, 'context' => $this->context]);
    }

    /**
     * A title somebody wrote, plain: the template escapes it.
     *
     * @param string $title The title as stored.
     * @return string
     */
    private function plain(string $title): string {
        return plaintext::format($title, $this->context);
    }
}
