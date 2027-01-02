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
 * Theme Dimensions - The Workshop activity's page for a teacher
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\plaintext;
use theme_dimensions\local\workshop_staff;

/**
 * The activity's page for a teacher: the phases in a line, what needs them, and the lists of the phase.
 *
 * It replaces core's phase board. Each part asks for the capability core asks for the same facts, and every button leads to
 * a page or a form of core's, which asks again. The report, the calculation and the tools that clear grades are core's own.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_staff_page implements \renderable, \templatable {
    use workshop_page_parts;

    /** @var int How many people a page of a list shows. */
    private const PERPAGE = 20;

    /** @var int How many works with few assessments are named under the bars. */
    private const NAMED = 5;

    /** @var array The phase that follows each one. */
    private const NEXT = [
        \workshop::PHASE_SETUP => \workshop::PHASE_SUBMISSION,
        \workshop::PHASE_SUBMISSION => \workshop::PHASE_ASSESSMENT,
        \workshop::PHASE_ASSESSMENT => \workshop::PHASE_EVALUATION,
        \workshop::PHASE_EVALUATION => \workshop::PHASE_CLOSED,
    ];

    /** @var \workshop The activity. */
    private readonly \workshop $workshop;

    /** @var \core\context\module The activity's context. */
    private readonly \core\context\module $context;

    /** @var int The phase in force. */
    private readonly int $phase;

    /**
     * Prepare the page.
     *
     * @param workshop_staff $staff What the teacher has in front of them.
     * @param array $core What core's renderer draws: `report`, `reportopen`, `calculation` and `toolbox`.
     * @param string $show Which people of the list to show, '' for the list's own first choice.
     * @param string $search A part of a name to look for.
     * @param int $listpage The page of the list, from 0.
     * @param workshop_grades|null $grades The grades, while they are calculated and after, for who may read them.
     */
    public function __construct(
        /** @var workshop_staff What the teacher has in front of them. */
        private readonly workshop_staff $staff,
        /** @var array What core's renderer draws. */
        private readonly array $core = [],
        /** @var string Which people of the list to show. */
        private readonly string $show = '',
        /** @var string A part of a name to look for. */
        private readonly string $search = '',
        /** @var int The page of the list. */
        private readonly int $listpage = 0,
        /** @var workshop_grades|null The grades, while they are calculated and after. */
        private readonly ?workshop_grades $grades = null,
    ) {
        $this->workshop = $staff->workshop;
        $this->context = $staff->workshop->context;
        $this->phase = (int) $staff->workshop->phase;
    }

    /**
     * Export the page for theme_dimensions/workshop_staff.
     *
     * @param \renderer_base $output The mod_workshop renderer of the page.
     * @return array
     */
    #[\Override]
    public function export_for_template(\renderer_base $output): array {
        [$main, $aside] = match ($this->phase) {
            \workshop::PHASE_SETUP => [[$this->preparation(), $this->examples()], [$this->calendar()]],
            \workshop::PHASE_SUBMISSION => [[$this->submissions($output)], []],
            \workshop::PHASE_ASSESSMENT => [[$this->progress($output)], [$this->coverage()]],
            \workshop::PHASE_CLOSED => [[$this->conclusion()], [$this->published_card($output)]],
            default => [[], []],
        };
        $main[] = $this->own_assessments($output);
        $grades = $this->grades?->export($output);
        $main = array_values(array_filter($main));
        $aside = array_values(array_filter($aside));
        return [
            'trail' => $this->trail(
                get_string('workshopstaffreleasedhere', 'theme_dimensions'),
                get_string('workshopphasereleased', 'theme_dimensions')
            ),
            'groups' => $this->staff->has_groups() && $this->phase !== \workshop::PHASE_SETUP ? [
                'menu' => groups_print_activity_menu($this->workshop->cm, $this->workshop->view_url(), true),
                'text' => match (true) {
                    $this->staff->outside => get_string('groupnotamember', 'core_group'),
                    $this->staff->groupid > 0 => get_string('workshopstaffgroup', 'theme_dimensions'),
                    default => '',
                },
            ] : null,
            'now' => $this->now(),
            'main' => $main,
            'aside' => $aside,
            'columns' => $main && $aside,
            'hascards' => $main || $aside,
            'grades' => $grades,
            'calculation' => ($this->core['calculation'] ?? '') === '' ? null : [
                'content' => $this->core['calculation'],
                // Folded once it has nothing to do, except for who does not see whether it has.
                'open' => !$this->grades || !$this->calculated(),
            ],
            'report' => ($this->core['report'] ?? '') === '' ? null : [
                'content' => $this->core['report'],
                // Folded while the page has lists of its own.
                'open' => ($this->phase === \workshop::PHASE_CLOSED && !$grades) || !empty($this->core['reportopen']),
            ],
            'toolbox' => $this->core['toolbox'] ?? '',
        ];
    }

    /**
     * What needs the teacher in this phase, or what they are waiting for.
     *
     * @return array
     */
    private function now(): array {
        [$title, $texts, $action, $ready] = match ($this->phase) {
            \workshop::PHASE_SETUP => $this->now_setup(),
            \workshop::PHASE_SUBMISSION => $this->now_submission(),
            \workshop::PHASE_ASSESSMENT => $this->now_assessment(),
            \workshop::PHASE_EVALUATION => $this->now_evaluation(),
            default => $this->now_closed(),
        };
        $switch = $this->phase_switch($ready && !$action);
        return [
            'label' => match (true) {
                $this->phase === \workshop::PHASE_CLOSED => get_string('workshopstaffclosed', 'theme_dimensions'),
                (bool) $action, $switch && $ready => get_string('workshopstaffneeds', 'theme_dimensions'),
                default => get_string('workshoplabelfornow', 'theme_dimensions'),
            },
            'title' => $title,
            'text' => implode(' ', array_filter($texts)),
            'task' => $action || ($switch && $ready),
            'action' => $action,
            'next' => $switch,
            'others' => $this->other_phases(),
        ];
    }

    /**
     * The card while the activity is being prepared.
     *
     * @return array The title, the sentences, the button or null, and whether the phase may end.
     */
    private function now_setup(): array {
        $workshop = $this->workshop;
        // What is missing is said to everybody, and asked only of who may do it.
        if (!$workshop->grading_strategy_instance()->form_ready()) {
            return [
                get_string('workshopstaffform', 'theme_dimensions'),
                [get_string('workshopstaffform_text', 'theme_dimensions')],
                has_capability('mod/workshop:editdimensions', $this->context) ? [
                    'label' => get_string('workshopstaffform_do', 'theme_dimensions'),
                    'url' => $workshop->editform_url()->out(false),
                ] : null,
                false,
            ];
        }
        if ($workshop->useexamples && !has_capability('mod/workshop:manageexamples', $this->context)) {
            return $this->now_phase();
        }
        if ($workshop->useexamples) {
            $examples = $workshop->get_examples_for_manager();
            $missing = array_filter($examples, static fn(\stdClass $example): bool => $example->grade === null);
            if (!$examples) {
                return [
                    get_string('workshopstaffexamples', 'theme_dimensions'),
                    [get_string('workshopstaffexamples_text', 'theme_dimensions')],
                    ['label' => get_string('exampleadd', 'workshop'), 'url' => $this->new_example_url()],
                    false,
                ];
            }
            if ($missing) {
                $first = reset($missing);
                return [
                    count($missing) === 1
                        ? get_string('workshopstaffreferenceone', 'theme_dimensions')
                        : get_string('workshopstaffreference', 'theme_dimensions', count($missing)),
                    [get_string('workshopstaffreference_text', 'theme_dimensions')],
                    [
                        'label' => get_string(
                            'workshopassesstitle',
                            'theme_dimensions',
                            plaintext::shorten($this->plain($first->title), 42)
                        ),
                    ] + $this->reference_link($first),
                    false,
                ];
            }
        }
        if (array_filter($this->texts(), static fn(array $text): bool => !$text['written'])) {
            return [
                get_string('workshopstafftexts', 'theme_dimensions'),
                [get_string('workshopstafftexts_text', 'theme_dimensions')],
                has_capability('moodle/course:manageactivities', $this->context) ? [
                    'label' => get_string('workshopstafftexts_do', 'theme_dimensions'),
                    'url' => $workshop->updatemod_url()->out(false),
                ] : null,
                false,
            ];
        }
        return [
            get_string('workshopstaffready20', 'theme_dimensions'),
            [get_string('workshopstaffready20_text', 'theme_dimensions')],
            null,
            true,
        ];
    }

    /**
     * The card while the works are sent.
     *
     * @return array As self::now_setup() returns it.
     */
    private function now_submission(): array {
        if (!$this->sees_works()) {
            return $this->now_phase();
        }
        $expected = count($this->staff->authors());
        $sent = count($this->staff->works());
        $left = $expected - $sent;
        $over = $this->workshop->submissionend > 0 && $this->workshop->submissionend < time();
        $deadline = $over
            ? get_string('workshopstaffdeadlineover', 'theme_dimensions', $this->moment($this->workshop->submissionend))
            : $this->deadline($this->workshop->submissionend);
        $unallocated = count($this->staff->unallocated());
        $allocator = $this->staff->allocator();
        $given = match ($allocator) {
            workshop_staff::LIVE => get_string('workshopstaffallocate_live', 'theme_dimensions'),
            workshop_staff::SCHEDULED => get_string('workshopstaffallocate_scheduled', 'theme_dimensions'),
            default => '',
        };

        if ($expected === 0) {
            return [get_string('workshopstaffnobody', 'theme_dimensions'), [], null, false];
        }
        // While more works may come, giving out the ones there are would have to be done again.
        if ($left > 0 && !$over) {
            return [
                $sent === 0
                    ? get_string('workshopstaffsentnone', 'theme_dimensions')
                    : get_string('workshopstaffsent', 'theme_dimensions', ['sent' => $sent, 'expected' => $expected]),
                [
                    $deadline,
                    $given ?: ($unallocated && has_capability('mod/workshop:allocate', $this->context)
                        ? get_string('workshopstaffallocate_later', 'theme_dimensions') : ''),
                ],
                null,
                false,
            ];
        }
        $missing = match (true) {
            $left === 0 => get_string('workshopstaffsentall', 'theme_dimensions'),
            $left === 1 => get_string('workshopstaffmissingone', 'theme_dimensions'),
            default => get_string('workshopstaffmissing', 'theme_dimensions', $left),
        };
        if ($sent === 0) {
            return [get_string('workshopstaffsentnone', 'theme_dimensions'), [$deadline], null, false];
        }
        if ($unallocated && $allocator === workshop_staff::BY_HAND && has_capability('mod/workshop:allocate', $this->context)) {
            return [
                $unallocated === 1
                    ? get_string('workshopstaffallocateone', 'theme_dimensions')
                    : get_string('workshopstaffallocate', 'theme_dimensions', $unallocated),
                [$missing, get_string('workshopstaffallocate_text', 'theme_dimensions')],
                $this->allocation_action(),
                false,
            ];
        }
        // The scheduled allocation runs only while this phase lasts, so ending it now would leave the works without an assessor.
        if ($unallocated && $allocator !== workshop_staff::LIVE) {
            return [
                $unallocated === 1
                    ? get_string('workshopstaffunallocatedone', 'theme_dimensions')
                    : get_string('workshopstaffunallocated', 'theme_dimensions', $unallocated),
                [$missing, $given],
                null,
                false,
            ];
        }
        return [get_string('workshopstaffready30', 'theme_dimensions'), [$missing, $unallocated ? $given : ''], null, true];
    }

    /**
     * The card while the works are assessed.
     *
     * @return array As self::now_setup() returns it.
     */
    private function now_assessment(): array {
        if (!$this->sees_assessments()) {
            return $this->now_phase();
        }
        $works = count($this->staff->works());
        if ($works === 0) {
            return [get_string('workshopstaffnoworks', 'theme_dimensions'), [], null, false];
        }
        $unallocated = count($this->staff->unallocated());
        $live = $this->staff->allocator() === workshop_staff::LIVE;
        if ($unallocated && !$live && has_capability('mod/workshop:allocate', $this->context)) {
            return [
                $unallocated === 1
                    ? get_string('workshopstaffunallocatedone', 'theme_dimensions')
                    : get_string('workshopstaffunallocated', 'theme_dimensions', $unallocated),
                [get_string('workshopstaffallocate_text', 'theme_dimensions')],
                $this->allocation_action(),
                false,
            ];
        }
        $assessors = $this->staff->assessors();
        $total = array_sum(array_column($assessors, 'total'));
        $left = array_sum(array_column($assessors, 'left'));
        if ($left === 0) {
            return [
                $total
                    ? get_string('workshopstaffalldone', 'theme_dimensions')
                    : get_string('workshopstaffnotgiven', 'theme_dimensions'),
                [$live && $unallocated ? get_string('workshopstaffallocate_livenow', 'theme_dimensions') : ''],
                null,
                $total > 0 && !$unallocated,
            ];
        }
        $behind = count($this->staff->behind());
        $thin = count($this->staff->thin());
        $over = $this->workshop->assessmentend > 0 && $this->workshop->assessmentend < time();
        return [
            match (true) {
                $left === 1 => get_string('workshopstaffpendinglast', 'theme_dimensions'),
                $behind === 1 => get_string('workshopstaffpendingone', 'theme_dimensions', $left),
                default => get_string('workshopstaffpending', 'theme_dimensions', ['people' => $behind, 'left' => $left]),
            },
            [
                get_string('workshopstaffdone', 'theme_dimensions', ['done' => $total - $left, 'total' => $total]),
                match ($thin) {
                    0 => '',
                    1 => get_string('workshopstaffthinone', 'theme_dimensions'),
                    default => get_string('workshopstaffthin', 'theme_dimensions', $thin),
                },
                $over
                    ? get_string('workshopstaffdeadlineover', 'theme_dimensions', $this->moment($this->workshop->assessmentend))
                    : $this->deadline($this->workshop->assessmentend),
            ],
            null,
            $over,
        ];
    }

    /**
     * The card while the grades are calculated.
     *
     * @return array As self::now_setup() returns it.
     */
    private function now_evaluation(): array {
        if (!$this->sees_assessments() || !has_capability('mod/workshop:overridegrades', $this->context)) {
            return $this->now_phase();
        }
        $signs = $this->grades->signs;
        $calculate = ['label' => get_string('workshopstaffcalculate_do', 'theme_dimensions'), 'url' => '#dim-workshop-calculation'];
        $waiting = count($signs->waiting());
        if ($waiting) {
            return [
                get_string('workshopstaffcalculate', 'theme_dimensions'),
                [$waiting === 1
                    ? get_string('workshopstaffcalculate_one', 'theme_dimensions')
                    : get_string('workshopstaffcalculate_text', 'theme_dimensions', $waiting)],
                $calculate,
                false,
            ];
        }
        $outdated = count($signs->outdated());
        if ($outdated) {
            return [
                get_string('workshopstaffrecalculate', 'theme_dimensions'),
                [$outdated === 1
                    ? get_string('workshopstaffrecalculate_one', 'theme_dimensions')
                    : get_string('workshopstaffrecalculate_text', 'theme_dimensions', $outdated)],
                $calculate,
                false,
            ];
        }
        $works = $signs->works();
        $graded = array_filter($works, static fn(\stdClass $work): bool => $work->grade !== null);
        if (!$graded) {
            return [get_string('workshopstaffnogrades', 'theme_dimensions'), [], null, false];
        }
        $pending = count($this->grades->pending());
        if ($pending) {
            $rest = count($graded) - count(array_intersect_key($graded, $signs->signed()));
            return [
                $pending === 1
                    ? get_string('workshopstaffreviewone', 'theme_dimensions')
                    : get_string('workshopstaffreview', 'theme_dimensions', $pending),
                [
                    get_string('workshopstaffuptodate', 'theme_dimensions'),
                    match ($rest) {
                        0 => '',
                        1 => get_string('workshopstaffunsignedone', 'theme_dimensions'),
                        default => get_string('workshopstaffunsigned', 'theme_dimensions', $rest),
                    },
                    $this->nothing_sent(),
                ],
                ['label' => get_string('workshopstaffreview_do', 'theme_dimensions'), 'url' => $this->grades->first_url()],
                false,
            ];
        }
        return [
            get_string('workshopstaffcalculated', 'theme_dimensions'),
            [get_string('workshopstaffcalculated_text', 'theme_dimensions'), $this->nothing_sent()],
            null,
            true,
        ];
    }

    /**
     * How many people sent no work, and so have no grade for one.
     *
     * @return string Empty when everybody did.
     */
    private function nothing_sent(): string {
        $left = count($this->staff->authors()) - count($this->staff->works());
        return match (true) {
            $left <= 0 => '',
            $left === 1 => get_string('workshopstaffmissingone', 'theme_dimensions'),
            default => get_string('workshopstaffmissing', 'theme_dimensions', $left),
        };
    }

    /**
     * Whether every grade that can be calculated is, and from the assessments as they are now.
     *
     * @return bool
     */
    private function calculated(): bool {
        return !$this->grades->signs->waiting() && !$this->grades->signs->outdated();
    }

    /**
     * The card once the activity is closed.
     *
     * @return array As self::now_setup() returns it.
     */
    private function now_closed(): array {
        $texts = [];
        $title = get_string('workshopstaffover', 'theme_dimensions');
        if ($this->sees_assessments()) {
            $works = $this->staff->works();
            $graded = count(array_filter($works, static fn(\stdClass $work): bool => (bool) $work->graded));
            $title = $graded === 1
                ? get_string('workshopstaffgradedone', 'theme_dimensions')
                : get_string('workshopstaffgraded', 'theme_dimensions', $graded);
            $texts[] = $this->nothing_sent();
        }
        $course = \core\context\course::instance($this->workshop->course->id);
        $gradebook = has_all_capabilities(['gradereport/grader:view', 'moodle/grade:viewall'], $course) ? [
            'label' => get_string('workshopstaffgradebook', 'theme_dimensions'),
            'url' => (new \core\url('/grade/report/grader/index.php', ['id' => $this->workshop->course->id]))->out(false),
            'quiet' => true,
        ] : null;
        return [$title, $texts, $gradebook, false];
    }

    /**
     * The card for who holds a part of the activity whose numbers they may not read.
     *
     * @return array As self::now_setup() returns it.
     */
    private function now_phase(): array {
        $names = [
            \workshop::PHASE_SETUP => get_string('phasesetup', 'workshop'),
            \workshop::PHASE_SUBMISSION => get_string('phasesubmission', 'workshop'),
            \workshop::PHASE_ASSESSMENT => get_string('phaseassessment', 'workshop'),
            \workshop::PHASE_EVALUATION => get_string('phaseevaluation', 'workshop'),
        ];
        return [$names[$this->phase], [$this->phase === \workshop::PHASE_SUBMISSION
            ? $this->deadline($this->workshop->submissionend)
            : ($this->phase === \workshop::PHASE_ASSESSMENT ? $this->deadline($this->workshop->assessmentend) : '')], null, false];
    }

    /**
     * The button that ends the phase, with the dialogue that says what is still missing.
     *
     * The dialogue posts to core's own script, which asks for the capability and the session key; without it the button is
     * a link to core's page of confirmation.
     *
     * @param bool $primary Whether it is what the page asks for.
     * @return array|null Null for who may not change the phase, and in the last one.
     */
    private function phase_switch(bool $primary): ?array {
        $next = self::NEXT[$this->phase] ?? null;
        if (!$next || !has_capability('mod/workshop:switchphase', $this->context)) {
            return null;
        }
        [$label, $question] = match ($next) {
            \workshop::PHASE_SUBMISSION => [
                get_string('workshopstaffswitch20', 'theme_dimensions'),
                get_string('workshopstaffask20', 'theme_dimensions'),
            ],
            \workshop::PHASE_ASSESSMENT => [
                get_string('workshopstaffswitch30', 'theme_dimensions'),
                get_string('workshopstaffask30', 'theme_dimensions'),
            ],
            \workshop::PHASE_EVALUATION => [
                get_string('workshopstaffswitch40', 'theme_dimensions'),
                get_string('workshopstaffask40', 'theme_dimensions'),
            ],
            default => [
                get_string('workshopstaffswitch50', 'theme_dimensions'),
                get_string('workshopstaffask50', 'theme_dimensions'),
            ],
        };
        $checks = $this->checks($next);
        return [
            'label' => $label,
            'url' => $this->workshop->switchphase_url($next)->out(false),
            'primary' => $primary,
            'question' => $question,
            'info' => match ($next) {
                \workshop::PHASE_SUBMISSION => get_string('switchphase20info', 'workshop'),
                \workshop::PHASE_ASSESSMENT => get_string('switchphase30info', 'workshop'),
                \workshop::PHASE_EVALUATION => get_string('switchphase40info', 'workshop'),
                default => get_string('switchphase50info', 'workshop'),
            },
            'checks' => $checks,
            'haschecks' => (bool) $checks,
            'scope' => $this->staff->has_groups() ? get_string('workshopstaffscope', 'theme_dimensions') : '',
            'warned' => (bool) array_filter($checks, static fn(array $check): bool => !$check['ok']),
            'script' => (new \core\url('/mod/workshop/switchphase.php'))->out(false),
            'cmid' => $this->workshop->cm->id,
            'phase' => $next,
            'sesskey' => sesskey(),
        ];
    }

    /**
     * What is ready and what is not before a phase opens, as far as the reader may know.
     *
     * @param int $next The phase that would open.
     * @return array Rows of `ok` and `text`.
     */
    private function checks(int $next): array {
        // Some of these sentences are titles elsewhere, and a list of short lines takes no full stop.
        $check = static fn(bool $ok, string $text): array => ['ok' => $ok, 'text' => rtrim($text, '.')];
        $checks = [];
        if ($next === \workshop::PHASE_SUBMISSION || $next === \workshop::PHASE_ASSESSMENT) {
            $ready = $this->workshop->grading_strategy_instance()->form_ready();
            $checks[] = $check($ready, $ready
                ? get_string('workshopstaffcheckform', 'theme_dimensions')
                : get_string('workshopstaffchecknoform', 'theme_dimensions'));
        }
        if (
            $next === \workshop::PHASE_SUBMISSION
            && $this->workshop->useexamples
            && has_capability('mod/workshop:manageexamples', $this->context)
        ) {
            $examples = $this->workshop->get_examples_for_manager();
            $missing = array_filter($examples, static fn(\stdClass $example): bool => $example->grade === null);
            $ready = $examples && !$missing;
            $checks[] = $check($ready, $ready
                ? get_string('workshopstaffcheckexamples', 'theme_dimensions')
                : get_string('workshopstaffchecknoexamples', 'theme_dimensions'));
        }
        if ($next === \workshop::PHASE_ASSESSMENT && $this->sees_works()) {
            $left = count($this->staff->authors()) - count($this->staff->works());
            $checks[] = $check($left <= 0, match (true) {
                $left <= 0 => get_string('workshopstaffsentall', 'theme_dimensions'),
                $left === 1 => get_string('workshopstaffmissingone', 'theme_dimensions'),
                default => get_string('workshopstaffmissing', 'theme_dimensions', $left),
            });
            $unallocated = count($this->staff->unallocated());
            $allocator = $this->staff->allocator();
            if ($this->staff->works()) {
                $checks[] = $check(!$unallocated || $allocator === workshop_staff::LIVE, match (true) {
                    !$unallocated => get_string('workshopstaffcheckgiven', 'theme_dimensions'),
                    $allocator === workshop_staff::LIVE => get_string('workshopstaffallocate_live', 'theme_dimensions'),
                    $unallocated === 1 => get_string('workshopstaffunallocatedone', 'theme_dimensions'),
                    default => get_string('workshopstaffunallocated', 'theme_dimensions', $unallocated),
                });
            }
        }
        if ($next === \workshop::PHASE_EVALUATION && $this->sees_assessments()) {
            $left = array_sum(array_column($this->staff->assessors(), 'left'));
            $checks[] = $check($left === 0, match ($left) {
                0 => get_string('workshopstaffalldone', 'theme_dimensions'),
                1 => get_string('workshopstaffpendinglast', 'theme_dimensions'),
                default => get_string('workshopstaffleft', 'theme_dimensions', $left),
            });
            $thin = count($this->staff->thin());
            if ($thin) {
                $checks[] = $check(false, $thin === 1
                    ? get_string('workshopstafffewone', 'theme_dimensions')
                    : get_string('workshopstafffew', 'theme_dimensions', $thin));
            }
        }
        if ($next === \workshop::PHASE_CLOSED && $this->sees_assessments()) {
            $ungraded = count(array_filter($this->staff->works(), static fn(\stdClass $work): bool => !$work->graded));
            $checks[] = $check($ungraded === 0, match ($ungraded) {
                0 => get_string('workshopstaffcheckgraded', 'theme_dimensions'),
                1 => get_string('workshopstaffungradedone', 'theme_dimensions'),
                default => get_string('workshopstaffungraded', 'theme_dimensions', $ungraded),
            });
            if ($this->grades?->signs->outdated()) {
                $checks[] = $check(false, get_string('workshopstaffoutdated', 'theme_dimensions'));
            }
            $pending = count($this->grades?->pending() ?? []);
            if ($pending) {
                $checks[] = $check(false, $pending === 1
                    ? get_string('workshopstaffpendingreviewone', 'theme_dimensions')
                    : get_string('workshopstaffpendingreview', 'theme_dimensions', $pending));
            }
        }
        return $checks;
    }

    /**
     * The phases the activity may go to besides the next one, through core's page of confirmation.
     *
     * @return array|null
     */
    private function other_phases(): ?array {
        if (!has_capability('mod/workshop:switchphase', $this->context)) {
            return null;
        }
        $phases = [
            \workshop::PHASE_SETUP => get_string('switchphase10', 'workshop'),
            \workshop::PHASE_SUBMISSION => get_string('switchphase20', 'workshop'),
            \workshop::PHASE_ASSESSMENT => get_string('switchphase30', 'workshop'),
            \workshop::PHASE_EVALUATION => get_string('switchphase40', 'workshop'),
            \workshop::PHASE_CLOSED => get_string('switchphase50', 'workshop'),
        ];
        unset($phases[$this->phase], $phases[self::NEXT[$this->phase] ?? 0]);
        $links = [];
        foreach ($phases as $code => $label) {
            $links[] = ['label' => $label, 'url' => $this->workshop->switchphase_url($code)->out(false)];
        }
        return ['links' => $links];
    }

    /**
     * The button that leads to the allocation.
     *
     * @return array
     */
    private function allocation_action(): array {
        return [
            'label' => get_string('workshopstaffallocate_do', 'theme_dimensions'),
            'url' => $this->workshop->allocation_url('random')->out(false),
        ];
    }

    /**
     * What must be ready before the submissions open, each with its state and where it is written.
     *
     * @return array|null
     */
    private function preparation(): ?array {
        $rows = [];
        $manages = has_capability('moodle/course:manageactivities', $this->context);
        $settings = $this->workshop->updatemod_url()->out(false);
        if (has_capability('mod/workshop:editdimensions', $this->context)) {
            $strategy = $this->workshop->grading_strategy_instance();
            $ready = $strategy->form_ready();
            $name = \workshop::available_strategies_list()[$this->workshop->strategy] ?? $this->workshop->strategy;
            $rows[] = [
                'name' => get_string('assessmentform', 'workshop'),
                'meta' => $ready
                    ? get_string('workshopstaffformready', 'theme_dimensions', [
                        'strategy' => $name,
                        'criteria' => count($strategy->get_dimensions_info()),
                    ])
                    : get_string('workshopstaffnotready', 'theme_dimensions'),
                'ok' => $ready,
                'url' => $this->workshop->editform_url()->out(false),
            ];
        }
        foreach ($manages ? $this->texts() : [] as $text) {
            $rows[] = [
                'name' => $text['name'],
                'meta' => $text['written']
                    ? get_string('workshopstaffwritten', 'theme_dimensions')
                    : get_string('workshopstaffnotwritten', 'theme_dimensions'),
                'ok' => $text['written'],
                'url' => $settings,
            ];
        }
        return $rows
            ? ['kind_checklist' => true, 'title' => get_string('workshopstaffpreparation', 'theme_dimensions'), 'rows' => $rows]
            : null;
    }

    /**
     * The three texts the participants read in the phases to come.
     *
     * @return array Rows of `name` and `written`.
     */
    private function texts(): array {
        $written = static fn(?string $text): bool => trim((string) $text) !== '';
        return [
            ['name' => get_string('introduction', 'workshop'), 'written' => $written($this->workshop->intro)],
            ['name' => get_string('instructauthors', 'workshop'), 'written' => $written($this->workshop->instructauthors)],
            ['name' => get_string('instructreviewers', 'workshop'), 'written' => $written($this->workshop->instructreviewers)],
        ];
    }

    /**
     * The examples, with the ones that still need the teacher's own assessment.
     *
     * @return array|null
     */
    private function examples(): ?array {
        if (!$this->workshop->useexamples || !has_capability('mod/workshop:manageexamples', $this->context)) {
            return null;
        }
        $card = ['kind_examples' => true, 'title' => get_string('examplesubmissions', 'workshop')];
        // Core offers no example before the form that assesses it.
        if (!$this->workshop->grading_strategy_instance()->form_ready()) {
            return $card + ['text' => get_string('noexamplesformready', 'workshop')];
        }
        $rows = [];
        foreach ($this->workshop->get_examples_for_manager() as $example) {
            $done = $example->grade !== null;
            $rows[] = [
                'title' => $this->plain($example->title),
                'url' => $this->workshop->exsubmission_url($example->id)->out(false),
                'ok' => $done,
                'status' => $done
                    ? get_string('workshopstaffreferencedone', 'theme_dimensions')
                    : get_string('workshopstaffreferencenone', 'theme_dimensions'),
                'action' => ['label' => $done
                    ? get_string('workshopreview', 'theme_dimensions')
                    : get_string('assess', 'workshop')] + $this->reference_link($example),
            ];
        }
        return $card + [
            'rows' => $rows,
            'text' => $rows ? '' : get_string('noexamples', 'workshop'),
            'addlink' => ['label' => get_string('exampleadd', 'workshop'), 'url' => $this->new_example_url()],
        ];
    }

    /**
     * Where a teacher assesses an example: core creates the assessment on the way, which asks for the session key.
     *
     * @param \stdClass $example As \workshop::get_examples_for_manager() returns it.
     * @return array The `url`, and the `sesskey` of a form.
     */
    private function reference_link(\stdClass $example): array {
        if ($example->assessmentid) {
            return ['url' => $this->workshop->exassess_url($example->assessmentid)->out(false)];
        }
        return [
            'url' => (new \core\url($this->workshop->exsubmission_url($example->id), ['assess' => 'on']))->out(false),
            'sesskey' => sesskey(),
        ];
    }

    /**
     * Where an example is written.
     *
     * @return string
     */
    private function new_example_url(): string {
        return (new \core\url($this->workshop->exsubmission_url(0), ['edit' => 'on']))->out(false);
    }

    /**
     * The dates of the two phases that have them, and whether one opens by itself.
     *
     * @return array
     */
    private function calendar(): array {
        $workshop = $this->workshop;
        $range = fn(int|string $start, int|string $end): string => match (true) {
            $start > 0 && $end > 0 => get_string(
                'workshopphaserange',
                'theme_dimensions',
                ['start' => $this->moment($start), 'end' => $this->moment($end)]
            ),
            $start > 0 => get_string('workshopphasefrom', 'theme_dimensions', $this->moment($start)),
            $end > 0 => get_string('workshopphaseuntil', 'theme_dimensions', $this->moment($end)),
            default => get_string('workshopstaffnodates', 'theme_dimensions'),
        };
        return [
            'kind_facts' => true,
            'title' => get_string('workshopstaffcalendar', 'theme_dimensions'),
            'rows' => [
                [
                    'name' => get_string('workshopphasesubmission', 'theme_dimensions'),
                    'text' => $range($workshop->submissionstart, $workshop->submissionend),
                ],
                [
                    'name' => get_string('workshopphaseassessment', 'theme_dimensions'),
                    'text' => $range($workshop->assessmentstart, $workshop->assessmentend),
                ],
                [
                    'name' => get_string('workshopstaffauto', 'theme_dimensions'),
                    'text' => $workshop->phaseswitchassessment
                        ? get_string('workshopstaffauto_on', 'theme_dimensions')
                        : get_string('workshopstaffauto_off', 'theme_dimensions'),
                ],
            ],
            'action' => has_capability('moodle/course:manageactivities', $this->context) ? [
                'label' => get_string('workshopstaffdates_do', 'theme_dimensions'),
                'url' => $workshop->updatemod_url()->out(false),
            ] : null,
        ];
    }

    /**
     * Who sent a work and who did not.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null
     */
    private function submissions(\renderer_base $output): ?array {
        if (!$this->sees_works() || !$this->staff->authors()) {
            return null;
        }
        $works = [];
        foreach ($this->staff->works() as $work) {
            $works[$work->authorid] = $work;
        }
        $people = $this->staff->authors();
        $sent = array_intersect_key($people, $works);
        $missing = array_diff_key($people, $works);
        $end = (int) $this->workshop->submissionend;
        return $this->people(
            $output,
            get_string('workshopstaffsubmissions', 'theme_dimensions'),
            [
                'all' => [get_string('all'), $people],
                'sent' => [get_string('workshopstafffiltersent', 'theme_dimensions'), $sent],
                'missing' => [get_string('workshopstafffiltermissing', 'theme_dimensions'), $missing],
            ],
            function (\stdClass $person) use ($works, $end): array {
                $work = $works[$person->id] ?? null;
                if (!$work) {
                    return [
                        'text' => get_string('workshopstaffnotsent', 'theme_dimensions'),
                        'attention' => $end > 0 && $end < time(),
                    ];
                }
                $late = $end > 0 && $work->timecreated > $end;
                return [
                    'work' => [
                        'title' => $this->plain($work->title),
                        'url' => $this->workshop->submission_url($work->id)->out(false),
                    ],
                    'meta' => match ((int) $work->allocated) {
                        0 => get_string('workshopstaffassessorsnone', 'theme_dimensions'),
                        1 => get_string('workshopstaffassessorsone', 'theme_dimensions'),
                        default => get_string('workshopstaffassessors', 'theme_dimensions', $work->allocated),
                    },
                    'text' => $late
                        ? get_string('workshopstafflate', 'theme_dimensions')
                        : get_string('workshopstaffin', 'theme_dimensions'),
                    'ok' => !$late,
                    'attention' => $late,
                ];
            }
        );
    }

    /**
     * Who still has works to assess.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null
     */
    private function progress(\renderer_base $output): ?array {
        if (!$this->sees_assessments() || !$this->staff->assessors()) {
            return null;
        }
        return $this->people(
            $output,
            get_string('workshopstaffprogress', 'theme_dimensions'),
            [
                'behind' => [get_string('workshopstafffilterbehind', 'theme_dimensions'), $this->staff->behind()],
                'all' => [get_string('all'), $this->staff->assessors()],
            ],
            static fn(\stdClass $person): array => [
                'bar' => (int) round(100 * ($person->total - $person->left) / $person->total),
                'count' => get_string('workshopstaffcount', 'theme_dimensions', [
                    'done' => $person->total - $person->left,
                    'total' => $person->total,
                ]),
            ]
        );
    }

    /**
     * A list of people with its filters, its search and its pages.
     *
     * @param \renderer_base $output The renderer.
     * @param string $title The card's title.
     * @param array $filters By key: the label and the people it shows. The first is the one in force until another is chosen.
     * @param callable $row What a row says besides the name, from the person.
     * @return array
     */
    private function people(\renderer_base $output, string $title, array $filters, callable $row): array {
        $first = array_key_first($filters);
        $current = array_key_exists($this->show, $filters) ? $this->show : $first;
        $link = fn(array $params): string => (new \core\url($this->workshop->view_url(), array_filter($params)))->out(false);
        $search = trim($this->search);
        $people = $filters[$current][1];
        if ($search !== '') {
            $people = array_filter(
                $people,
                static fn(\stdClass $person): bool => \core_text::strpos(
                    \core_text::strtolower(fullname($person)),
                    \core_text::strtolower($search)
                ) !== false
            );
        }
        $pages = max(1, (int) ceil(count($people) / self::PERPAGE));
        $page = min(max(0, $this->listpage), $pages - 1);
        $rows = [];
        foreach (array_slice($people, $page * self::PERPAGE, self::PERPAGE) as $person) {
            $rows[] = [
                'name' => fullname($person),
                'picture' => $output->user_picture($person, [
                    'courseid' => $this->workshop->course->id,
                    'size' => 35,
                    'link' => false,
                ]),
            ] + $row($person);
        }
        $url = new \core\url($this->workshop->view_url(), array_filter(['wsshow' => $current, 'wssearch' => $search]));
        // A choice that would show nobody is not offered, unless it is the one in force.
        $offered = array_filter(
            array_keys($filters),
            static fn(string $key): bool => $filters[$key][1] || $key === $current
        );
        return [
            'kind_people' => true,
            'title' => $title,
            'filters' => array_map(static fn(string $key): array => [
                'label' => $filters[$key][0],
                'count' => count($filters[$key][1]),
                'url' => $link(['wsshow' => $key, 'wssearch' => $search]),
                'current' => $key === $current,
            ], array_values($offered)),
            'searchable' => count($filters[array_key_last($filters)][1]) > self::PERPAGE
                || count($filters[$first][1]) > self::PERPAGE || $search !== '',
            'search' => $search,
            'show' => $current,
            'cmid' => $this->workshop->cm->id,
            'script' => (new \core\url('/mod/workshop/view.php'))->out(false),
            'rows' => $rows,
            'empty' => $rows ? '' : ($search === '' && $current === 'behind'
                ? get_string('workshopstaffalldone', 'theme_dimensions')
                : get_string('workshopstaffnobodyfound', 'theme_dimensions')),
            'paging' => $pages > 1
                ? $output->render(new \core\output\paging_bar(count($people), $page, self::PERPAGE, $url, 'wspage'))
                : '',
        ];
    }

    /**
     * How many works have each number of assessments made, and the ones that have too few to compare.
     *
     * @return array|null
     */
    private function coverage(): ?array {
        $works = $this->sees_assessments() ? $this->staff->works() : [];
        if (!$works) {
            return null;
        }
        $counts = array_count_values(array_map(static fn(\stdClass $work): int => (int) $work->assessed, $works));
        krsort($counts);
        $rows = [];
        foreach ($counts as $assessed => $number) {
            $rows[] = [
                'name' => match ($assessed) {
                    0 => get_string('workshopstaffmadenone', 'theme_dimensions'),
                    1 => get_string('workshopstaffmadeone', 'theme_dimensions'),
                    default => get_string('workshopstaffmade', 'theme_dimensions', $assessed),
                },
                'count' => $number,
                'bar' => (int) round(100 * $number / count($works)),
            ];
        }
        $thin = array_slice($this->staff->thin(), 0, self::NAMED);
        return [
            'kind_bars' => true,
            'title' => get_string('workshopstaffcoverage', 'theme_dimensions'),
            'rows' => $rows,
            'works' => array_map(fn(\stdClass $work): array => [
                'title' => $this->plain($work->title),
                'url' => $this->workshop->submission_url($work->id)->out(false),
            ], array_values($thin)),
            'hasworks' => (bool) $thin,
        ];
    }

    /**
     * What the teacher wrote for the end of the activity.
     *
     * @return array|null
     */
    private function conclusion(): ?array {
        $content = $this->written('conclusion', $this->workshop->conclusion, $this->workshop->conclusionformat);
        return $content === '' ? null : [
            'kind_text' => true,
            'title' => get_string('conclusion', 'workshop'),
            'content' => $content,
        ];
    }

    /**
     * The works published for everybody.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null
     */
    private function published_card(\renderer_base $output): ?array {
        $published = $this->published($output);
        return $published ? ['kind_works' => true] + $published : null;
    }

    /**
     * The works the teacher assesses, which core gives to whoever presses "Assess" on the page of a work.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null
     */
    private function own_assessments(\renderer_base $output): ?array {
        global $USER;
        // Core withholds them from who has examples to assess first.
        $free = $this->workshop->check_examples_assessed_before_assessment($USER->id)[0];
        $assessments = $free && $this->phase >= \workshop::PHASE_ASSESSMENT
            ? $this->workshop->get_assessments_by_reviewer($USER->id)
            : [];
        if (!$assessments) {
            return null;
        }
        $shownames = has_capability('mod/workshop:viewauthornames', $this->context);
        $rows = [];
        foreach ($assessments as $id => $assessment) {
            $author = $shownames ? $this->person($output, $assessment, 'author') : null;
            $done = $assessment->grade !== null;
            $rows[] = [
                'title' => $this->plain($assessment->submissiontitle),
                'url' => $this->workshop->submission_url($assessment->submissionid)->out(false),
                'picture' => $author['picture'] ?? '',
                'meta' => $author['name'] ?? '',
                'status' => $done
                    ? ['done' => true, 'text' => get_string('workshopassessed', 'theme_dimensions')]
                    : ['text' => get_string('workshopnotassessed', 'theme_dimensions')],
                'action' => $this->phase === \workshop::PHASE_ASSESSMENT ? [
                    'label' => $done ? get_string('workshopreview', 'theme_dimensions') : get_string('assess', 'workshop'),
                    'url' => $this->workshop->assess_url($id)->out(false),
                ] : null,
            ];
        }
        return ['kind_works' => true, 'title' => get_string('workshopstaffown', 'theme_dimensions'), 'rows' => $rows];
    }

    /**
     * Whether the reader may see who sent a work, as core asks before its list of submissions.
     *
     * Core opens the list with the first capability and fills it only with the second.
     *
     * @return bool
     */
    private function sees_works(): bool {
        return $this->sees_assessments() && has_capability('mod/workshop:viewallsubmissions', $this->context);
    }

    /**
     * Whether the reader may see who assessed what, as core asks before its report of grades.
     *
     * @return bool
     */
    private function sees_assessments(): bool {
        return !$this->staff->outside && has_capability('mod/workshop:viewallassessments', $this->context);
    }
}
