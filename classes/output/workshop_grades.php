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
 * Theme Dimensions - The grades of a Workshop activity before they are released
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\workshop_marks;
use theme_dimensions\local\workshop_review;
use theme_dimensions\local\workshop_signs;

/**
 * The grades a teacher looks at before the activity is closed: what to review, the list of works, and one work in detail.
 *
 * It is drawn for who reads every assessment ({@see workshop_staff_page}), and names nobody core would not name to them.
 * It writes nothing: a grade, a weight and an assessment are set on core's pages, and what was reviewed in workshopreview.php.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_grades {
    use workshop_page_parts;

    /** @var int How many works a page of the list shows. */
    private const PERPAGE = 20;

    /** @var int How many people a sign names before it counts the others. */
    private const NAMED = 3;

    /** @var \workshop The activity. */
    private readonly \workshop $workshop;

    /** @var \core\context\module The activity's context. */
    private readonly \core\context\module $context;

    /** @var bool Whether the reader may know who wrote a work. */
    private readonly bool $authors;

    /** @var bool Whether the reader may know who assessed a work. */
    private readonly bool $assessors;

    /** @var array The facts of what the reader reviewed, as keys. */
    private readonly array $reviewed;

    /** @var array The people already read, by id. */
    private array $people = [];

    /**
     * Prepare the grades.
     *
     * @param workshop_signs $signs The works with their signs.
     * @param string $show Which works to show, '' for the ones to review.
     * @param string $search A part of a title or of a name to look for.
     * @param int $listpage The page of the list, from 0.
     * @param int $workid The work to show in detail, 0 for the list.
     * @param int $seed The number a sample was drawn with, 0 for none.
     * @param int $assessorid Whose assessments to list the works of, 0 for everybody's.
     */
    public function __construct(
        /** @var workshop_signs The works with their signs. */
        public readonly workshop_signs $signs,
        /** @var string Which works to show. */
        private readonly string $show = '',
        /** @var string A part of a title or of a name to look for. */
        private readonly string $search = '',
        /** @var int The page of the list. */
        private readonly int $listpage = 0,
        /** @var int The work to show in detail. */
        private readonly int $workid = 0,
        /** @var int The number a sample was drawn with. */
        private readonly int $seed = 0,
        /** @var int Whose assessments to list the works of. */
        private readonly int $assessorid = 0,
    ) {
        $this->workshop = $signs->staff->workshop;
        $this->context = $this->workshop->context;
        $this->authors = has_capability('mod/workshop:viewauthornames', $this->context);
        $this->assessors = has_capability('mod/workshop:viewreviewernames', $this->context);
        $this->reviewed = array_flip(workshop_review::read($this->workshop));
    }

    /**
     * The works with a sign the reader has not reviewed.
     *
     * @return array As {@see workshop_signs::works()} returns them.
     */
    public function pending(): array {
        return array_filter($this->signs->signed(), fn(\stdClass $work): bool => !isset($this->reviewed[$work->facts]));
    }

    /**
     * Where the review begins.
     *
     * @return string
     */
    public function first_url(): string {
        return $this->link(['wswork' => array_key_first($this->pending())]);
    }

    /**
     * What the signs found, and the list of the works.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null For theme_dimensions/workshop_grades, null without a work.
     */
    public function export(\renderer_base $output): ?array {
        if (!$this->signs->works()) {
            return null;
        }
        $lists = $this->lists();
        $current = $this->current($lists);
        $rows = $current === 'all' ? $this->everybody() : array_values($lists[$current]);
        $search = trim($this->search);
        if ($search !== '') {
            $rows = array_filter($rows, fn(\stdClass $row): bool => $this->matches($row, $search));
        }
        $pages = max(1, (int) ceil(count($rows) / self::PERPAGE));
        $page = min(max(0, $this->listpage), $pages - 1);
        $state = $this->state($current);
        $max = $this->workshop->real_grade(100);
        $maxassessing = $this->workshop->real_grading_grade(100);
        $given = $this->given_grades();
        $url = new \core\url($this->workshop->view_url(), $state + array_filter(['wssearch' => $search]));
        $tabs = ['todo' => get_string('workshopreviewtodo', 'theme_dimensions')];
        $tabs += $lists['done'] ? ['done' => get_string('workshopreviewdone', 'theme_dimensions')] : [];
        $tabs += $lists['sample'] ? ['sample' => get_string('workshopreviewsample', 'theme_dimensions')] : [];
        $tabs += ['all' => get_string('all')];
        return [
            'signs' => $this->found(),
            'tabs' => array_map(fn(string $key): array => [
                'label' => $tabs[$key],
                'count' => $key === 'all' ? count($this->everybody()) : count($lists[$key]),
                'url' => $this->link(['wsshow' => $key] + ($key === 'sample' ? ['wsseed' => $this->seed] : [])),
                'current' => $key === $current,
            ], array_keys($tabs)),
            'by' => $current === 'by' ? [
                'text' => get_string('workshopreviewby', 'theme_dimensions', $this->name($this->assessorid)),
                'url' => $this->link(['wsshow' => 'all']),
            ] : null,
            'searchable' => count($this->signs->works()) > self::PERPAGE || $search !== '',
            'search' => $search,
            'state' => $this->fields($state),
            'cmid' => $this->workshop->cm->id,
            'script' => (new \core\url('/mod/workshop/view.php'))->out(false),
            'note' => $this->signs->comparable() ? '' : get_string('workshopreviewcomments', 'theme_dimensions'),
            'empty' => match (true) {
                (bool) $rows => '',
                $current === 'todo' && $search === '' => get_string('workshopreviewnothing', 'theme_dimensions'),
                default => get_string('workshopreviewnotfound', 'theme_dimensions'),
            },
            'drawn' => $this->signs->comparable(),
            'hasrows' => (bool) $rows,
            'scale' => get_string('workshopreviewscale', 'theme_dimensions', $max),
            'workhead' => get_string('workshopreviewforworkof', 'theme_dimensions', $max),
            'assessinghead' => get_string('workshopreviewassessingof', 'theme_dimensions', $maxassessing),
            'max' => get_string('workshopreviewof', 'theme_dimensions', $max),
            'assessingmax' => get_string('workshopreviewof', 'theme_dimensions', $maxassessing),
            'rows' => array_map(
                fn(\stdClass $row): array => $this->row($row, $state, $given),
                array_slice(array_values($rows), $page * self::PERPAGE, self::PERPAGE)
            ),
            'paging' => $pages > 1
                ? $output->render(new \core\output\paging_bar(count($rows), $page, self::PERPAGE, $url, 'wspage'))
                : '',
            'sample' => $this->signs->sample(1) ? [
                'label' => $current === 'sample'
                    ? get_string('workshopreviewdrawagain', 'theme_dimensions')
                    : get_string('workshopreviewdraw', 'theme_dimensions'),
                'url' => $this->link(['wsshow' => 'sample', 'wsseed' => random_int(1, 999999)]),
            ] : null,
        ];
    }

    /**
     * One work in detail, with the list it was opened from.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null For theme_dimensions/workshop_review, null when no work of the reader's was asked for.
     */
    public function export_work(\renderer_base $output): ?array {
        $work = $this->signs->works()[$this->workid] ?? null;
        if (!$work) {
            return null;
        }
        $lists = $this->lists();
        $current = $this->current($lists);
        if (!isset($lists[$current][$work->id])) {
            $current = 'all';
        }
        $state = $this->state($current);
        $ids = array_keys($lists[$current]);
        $place = (int) array_search($work->id, $ids, true);
        $start = intdiv($place, self::PERPAGE) * self::PERPAGE;
        $detail = fn(?int $id): string => $id ? $this->link(['wswork' => $id] + $state) : '';
        $author = $this->authors ? $this->name($work->authorid) : '';
        $missing = workshop_signs::missing($work->assessments);
        $byhand = $work->gradeover !== null;
        return [
            'back' => $this->link($state),
            'position' => get_string(
                'workshopreviewplace',
                'theme_dimensions',
                ['number' => $place + 1, 'total' => count($ids)]
            ),
            'previous' => $detail($ids[$place - 1] ?? null),
            'next' => $detail($ids[$place + 1] ?? null),
            'listtitle' => $this->list_title($current),
            'list' => array_map(fn(int $id): array => [
                'title' => $this->plain($lists[$current][$id]->title),
                'author' => $this->authors ? $this->name($lists[$current][$id]->authorid) : '',
                'url' => $detail($id),
                'current' => $id === $work->id,
                'strip' => $this->strip($lists[$current][$id]),
            ], array_slice($ids, $start, self::PERPAGE)),
            'title' => $this->plain($work->title),
            'author' => $author,
            'read' => has_capability('mod/workshop:viewallsubmissions', $this->context)
                ? $this->workshop->submission_url($work->id)->out(false)
                : '',
            'signs' => $this->labels($work),
            'reviewed' => isset($this->reviewed[$work->facts]),
            'why' => $this->range($work),
            'missing' => match (true) {
                !$missing => '',
                $this->assessors => get_string('workshopreviewmissingby', 'theme_dimensions', implode(', ', array_map(
                    fn(\stdClass $assessment): string => $this->name($assessment->reviewerid),
                    $missing
                ))),
                count($missing) === 1 => get_string('workshopreviewmissingone', 'theme_dimensions'),
                default => get_string('workshopreviewmissing', 'theme_dimensions', count($missing)),
            },
            'outdated' => isset($this->signs->outdated()[$work->id]),
            'strip' => $this->strip($work),
            'grade' => $this->workshop->real_grade($work->gradeover ?? $work->grade),
            'gradelabel' => $byhand
                ? get_string('workshopreviewbyhand', 'theme_dimensions')
                : get_string('workshopreviewcalculated', 'theme_dimensions'),
            'max' => get_string('workshopreviewof', 'theme_dimensions', $this->workshop->real_grade(100)),
            'nograde' => ($work->gradeover ?? $work->grade) === null,
            'table' => $this->table($work),
            'actions' => $this->actions($work),
            'review' => $this->review_form($work, $state, $current, $ids, $place),
        ];
    }

    /**
     * The works of each list, by its name in the address.
     *
     * @return array
     */
    private function lists(): array {
        $works = $this->signs->works();
        $by = $this->assessors && $this->assessorid ? array_filter($works, fn(\stdClass $work): bool => in_array(
            $this->assessorid,
            array_column($work->assessments, 'reviewerid'),
            true
        )) : [];
        return [
            'todo' => $this->pending(),
            'done' => array_filter($works, fn(\stdClass $work): bool => isset($this->reviewed[$work->facts])),
            'sample' => $this->seed ? $this->signs->sample($this->seed) : [],
            'by' => $by,
            'all' => array_column(array_filter($this->everybody(), static fn(\stdClass $row): bool => isset($row->id)), null, 'id'),
        ];
    }

    /**
     * The list in force.
     *
     * @param array $lists As self::lists() returns them.
     * @return string
     */
    private function current(array $lists): string {
        return match (true) {
            (bool) $lists['by'] => 'by',
            $this->show === 'all', $this->show === 'todo' => $this->show,
            in_array($this->show, ['done', 'sample'], true) && $lists[$this->show] => $this->show,
            (bool) $lists['todo'] => 'todo',
            default => 'all',
        };
    }

    /**
     * What an address carries to stay in a list.
     *
     * @param string $current The list.
     * @return array
     */
    private function state(string $current): array {
        return match ($current) {
            'by' => ['wsby' => $this->assessorid],
            'sample' => ['wsshow' => $current, 'wsseed' => $this->seed],
            default => ['wsshow' => $current],
        };
    }

    /**
     * The name of a list over the works beside one in detail.
     *
     * @param string $current The list.
     * @return string
     */
    private function list_title(string $current): string {
        return match ($current) {
            'todo' => get_string('workshopreviewtodo', 'theme_dimensions'),
            'done' => get_string('workshopreviewdone', 'theme_dimensions'),
            'sample' => get_string('workshopreviewsample', 'theme_dimensions'),
            'by' => get_string('workshopreviewby', 'theme_dimensions', $this->name($this->assessorid)),
            default => get_string('workshopreviewgrades', 'theme_dimensions'),
        };
    }

    /**
     * Every work, and who sent none, in the order of their names; for who may not know the names, the works by their titles.
     *
     * @return array Works as {@see workshop_signs::works()} returns them, and `authorid` alone for who sent none.
     */
    private function everybody(): array {
        $works = $this->signs->works();
        if (!$this->authors) {
            \core_collator::asort_objects_by_property($works, 'title', \core_collator::SORT_NATURAL);
            return array_values($works);
        }
        $byauthor = array_column($works, null, 'authorid');
        return array_map(
            static fn(int $id): \stdClass => $byauthor[$id] ?? (object) ['authorid' => $id],
            array_keys($this->signs->staff->authors())
        );
    }

    /**
     * Whether a row is what somebody looks for.
     *
     * @param \stdClass $row A row of self::everybody().
     * @param string $search What was typed.
     * @return bool
     */
    private function matches(\stdClass $row, string $search): bool {
        $text = (isset($row->title) ? $this->plain($row->title) : '') . "\n"
            . ($this->authors ? $this->name($row->authorid) : '');
        return \core_text::strpos(\core_text::strtolower($text), \core_text::strtolower($search)) !== false;
    }

    /**
     * What each sign found, with who is behind it where the reader may know.
     *
     * @return array
     */
    private function found(): array {
        $signs = $this->signs;
        $with = static fn(string $sign): int => count(array_filter(
            $signs->works(),
            static fn(\stdClass $work): bool => in_array($sign, $work->signs, true)
        ));
        $found = [];
        $different = $with(workshop_signs::DIFFERENT);
        if ($different) {
            $found[] = [
                'count' => $different,
                'name' => get_string('workshopsigndifferent', 'theme_dimensions'),
                'text' => get_string(
                    'workshopsigndifferent_text',
                    'theme_dimensions',
                    $this->workshop->real_grade(workshop_signs::DISTANCE)
                ),
                'people' => [],
                'more' => '',
            ];
        }
        $left = $signs->left();
        if ($left) {
            $found[] = [
                'count' => array_sum($left),
                'name' => get_string('workshopsignmissing', 'theme_dimensions'),
                'text' => $this->assessors ? '' : get_string('workshopsignmissing_text', 'theme_dimensions'),
            ] + $this->who($left, fn(int $id, int $count): string => $count === 1
                ? get_string('workshopsignmissing_whoone', 'theme_dimensions', $this->name($id))
                : get_string(
                    'workshopsignmissing_who',
                    'theme_dimensions',
                    ['name' => $this->name($id), 'count' => $count]
                ));
        }
        $same = $signs->same();
        if ($same) {
            $found[] = [
                'count' => count($same),
                'name' => get_string('workshopsignsame', 'theme_dimensions'),
                'text' => $this->assessors ? '' : get_string('workshopsignsame_text', 'theme_dimensions'),
            ] + $this->who($same, fn(int $id, array $given): string => get_string('workshopsignsame_who', 'theme_dimensions', [
                'name' => $this->name($id),
                'grade' => $this->workshop->real_grade($given['grade']),
                'count' => $given['count'],
            ]));
        }
        return $found;
    }

    /**
     * The first people behind a sign, each leading to the works they assess, and how many more there are.
     *
     * @param array $people What is said of each, by user id.
     * @param callable $text Says it, from the id and the value.
     * @return array The `people` and the `more`.
     */
    private function who(array $people, callable $text): array {
        if (!$this->assessors) {
            return ['people' => [], 'more' => ''];
        }
        $shown = array_slice($people, 0, self::NAMED, true);
        $this->load(array_keys($shown));
        $rest = count($people) - count($shown);
        return [
            'people' => array_map(fn(int $id, mixed $value): array => [
                'text' => $text($id, $value),
                'url' => $this->link(['wsby' => $id]),
            ], array_keys($shown), $shown),
            'more' => $rest ? get_string('workshopsignmore', 'theme_dimensions', $rest) : '',
        ];
    }

    /**
     * A row of the list.
     *
     * @param \stdClass $row A row of self::everybody().
     * @param array $state What its address carries to stay in the list.
     * @param array $given The grade for assessing of each person, in percent.
     * @return array
     */
    private function row(\stdClass $row, array $state, array $given): array {
        $assessing = $this->authors ? $this->workshop->real_grading_grade($given[$row->authorid] ?? null) : null;
        $person = [
            'author' => $this->authors ? $this->name($row->authorid) : '',
            'assessing' => $assessing ?? '',
            'hasassessing' => $assessing !== null,
        ];
        if (!isset($row->id)) {
            // Every name is given: one that a row lacks is looked for in the page around it.
            return $person + [
                'title' => '', 'signs' => [], 'reviewed' => false, 'byhand' => false, 'strip' => null, 'hasgrade' => false,
                'nowork' => true,
            ];
        }
        $grade = $this->workshop->real_grade($row->gradeover ?? $row->grade);
        return $person + [
            'title' => $this->plain($row->title),
            'url' => $this->link(['wswork' => $row->id] + $state),
            'signs' => $this->labels($row),
            'reviewed' => isset($this->reviewed[$row->facts]),
            'byhand' => $row->gradeover !== null,
            'strip' => $this->strip($row),
            'grade' => $grade ?? '',
            'hasgrade' => $grade !== null,
            'nowork' => false,
        ];
    }

    /**
     * The signs of a work in words.
     *
     * @param \stdClass $work The work.
     * @return array
     */
    private function labels(\stdClass $work): array {
        $labels = [];
        if (in_array(workshop_signs::DIFFERENT, $work->signs, true)) {
            $labels[] = ['text' => get_string('workshopsigndifferent', 'theme_dimensions'), 'attention' => true];
        }
        if (in_array(workshop_signs::MISSING, $work->signs, true)) {
            $total = count($work->assessments);
            $labels[] = ['text' => get_string('workshopsignmissing_label', 'theme_dimensions', [
                'done' => $total - count(workshop_signs::missing($work->assessments)),
                'total' => $total,
            ])];
        }
        return $labels;
    }

    /**
     * How far apart the grades of a work are, for one that carries the sign.
     *
     * @param \stdClass $work The work.
     * @return string Empty without the sign.
     */
    private function range(\stdClass $work): string {
        if (!in_array(workshop_signs::DIFFERENT, $work->signs, true)) {
            return '';
        }
        $grades = array_column(workshop_signs::counted($work->assessments), 'grade');
        return get_string('workshopreviewrange', 'theme_dimensions', [
            'from' => $this->workshop->real_grade(min($grades)),
            'to' => $this->workshop->real_grade(max($grades)),
        ]);
    }

    /**
     * The grades a work received on a line from 0 to the maximum, with the one calculated from them.
     *
     * @param \stdClass $work The work.
     * @return array|null Null while it has no grade, or where no grade is given.
     */
    private function strip(\stdClass $work): ?array {
        $grades = workshop_signs::counted($work->assessments);
        if (!$grades || !$this->signs->comparable()) {
            return null;
        }
        $place = static fn(float $grade): int => max(0, min(100, (int) round($grade)));
        $dots = [];
        foreach ($grades as $assessment) {
            $at = $place($assessment->grade);
            $dots[$at] ??= ['at' => $at, 'count' => 0, 'grade' => $this->workshop->real_grade($assessment->grade)];
            $dots[$at]['count']++;
        }
        ksort($dots);
        $spoken = [];
        foreach ($dots as $at => $dot) {
            array_push($spoken, ...array_fill(0, $dot['count'], $dot['grade']));
            $dots[$at]['times'] = $dot['count'] > 1 ? $dot['count'] : '';
        }
        $from = array_key_first($dots);
        $list = ['grades' => implode('; ', $spoken), 'max' => $this->workshop->real_grade(100)];
        return [
            'label' => $work->grade === null
                ? get_string('workshopreviewreceived', 'theme_dimensions', $list)
                : get_string('workshopreviewreceivedall', 'theme_dimensions', $list + [
                    'calculated' => $this->workshop->real_grade($work->grade),
                ]),
            'from' => $from,
            'width' => array_key_last($dots) - $from,
            'apart' => in_array(workshop_signs::DIFFERENT, $work->signs, true),
            'dots' => array_values($dots),
            'calculated' => $work->grade === null ? null : ['at' => $place($work->grade)],
        ];
    }

    /**
     * What each assessment of a work marked, side by side.
     *
     * Core's page of an assessment asks for both "view all" capabilities; its report gives the grades for the first alone.
     *
     * @param \stdClass $work The work.
     * @return array|null Null while no assessment is made.
     */
    private function table(\stdClass $work): ?array {
        global $USER;
        $records = array_filter(
            $this->workshop->get_assessments_of_submission($work->id),
            static fn(\stdClass $record): bool => $record->grade !== null
        );
        if (!$records) {
            return null;
        }
        if (!$this->assessors) {
            // Core orders them by the assessors' names, which tells something about the names it hides.
            ksort($records);
        }
        $opens = has_capability('mod/workshop:viewallsubmissions', $this->context);
        $heads = [];
        $grades = [];
        $weights = [];
        $assessing = [];
        $comments = [];
        $number = 0;
        foreach ($records as $id => $record) {
            $number++;
            $heads[] = [
                'name' => match (true) {
                    (int) $record->reviewerid === (int) $USER->id => get_string('assessmentbyyourself', 'workshop'),
                    $this->assessors => $this->name((int) $record->reviewerid),
                    default => get_string('workshopassessmentnumber', 'theme_dimensions', $number),
                },
                'url' => $opens ? $this->workshop->assess_url($id)->out(false) : '',
            ];
            $grades[] = ['text' => $this->workshop->real_grade($record->grade)];
            $weights[] = ['text' => $record->weight];
            $given = $record->gradinggradeover ?? $record->gradinggrade;
            $assessing[] = ['text' => $this->workshop->real_grading_grade($given) ?? '-'];
            if (!$opens) {
                continue;
            }
            $assessment = $this->workshop->prepare_assessment($record, null);
            $files = [];
            foreach ($assessment->get_overall_feedback_attachments() ?: [] as $file) {
                $files[] = ['name' => ltrim($file->filepath . $file->filename, '/'), 'url' => $file->fileurl->out(false)];
            }
            $comments[] = ['content' => $assessment->get_overall_feedback_content() ?: '', 'files' => $files];
        }
        return [
            'heads' => $heads,
            'criteria' => $opens ? workshop_marks::side_by_side($this->workshop, array_keys($records)) : [],
            'comments' => array_filter($comments, static fn(array $cell): bool => $cell['content'] !== '' || $cell['files'])
                ? ['cells' => $comments]
                : null,
            'total' => $this->signs->comparable() ? [
                'name' => get_string('workshopreviewgradeof', 'theme_dimensions', $this->workshop->real_grade(100)),
                'cells' => $grades,
            ] : null,
            'figures' => [
                ['name' => get_string('workshopreviewweight', 'theme_dimensions'), 'cells' => $weights],
                [
                    'name' => get_string('workshopreviewassessingof', 'theme_dimensions', $this->workshop->real_grading_grade(100)),
                    'cells' => $assessing,
                ],
            ],
            'opens' => $opens,
        ];
    }

    /**
     * What the teacher may do about a work, each on core's page, which asks again.
     *
     * @param \stdClass $work The work.
     * @return array
     */
    private function actions(\stdClass $work): array {
        global $USER;
        // Core opens the page of a work for who reads them all.
        if (!has_capability('mod/workshop:viewallsubmissions', $this->context)) {
            return [];
        }
        $page = $this->workshop->submission_url($work->id);
        $actions = [];
        $own = array_search((int) $USER->id, array_map(
            static fn(\stdClass $assessment): int => $assessment->reviewerid,
            $work->assessments
        ), true);
        if ($this->workshop->assessing_allowed($USER->id)) {
            if ($own !== false) {
                $actions[] = [
                    'label' => get_string('workshopreviewown', 'theme_dimensions'),
                    'url' => $this->workshop->assess_url($own)->out(false),
                ];
            } else if (has_capability('mod/workshop:allocate', $this->context)) {
                $actions[] = [
                    'label' => get_string('workshopreviewassess', 'theme_dimensions'),
                    'url' => (new \core\url($page, ['assess' => 1]))->out(false),
                    'sesskey' => sesskey(),
                ];
            }
        }
        if (has_capability('mod/workshop:overridegrades', $this->context)) {
            $actions[] = [
                'label' => get_string('workshopreviewset', 'theme_dimensions'),
                'url' => $page->out(false) . '#id_feedbackauthorform',
            ];
        }
        return $actions;
    }

    /**
     * The form that keeps a work as reviewed, or puts it back on the list, and goes on to the next one.
     *
     * @param \stdClass $work The work.
     * @param array $state What the address carries to stay in the list.
     * @param string $current The list.
     * @param array $ids The works of the list.
     * @param int $place The place of the work in it.
     * @return array|null Null for who may not keep what they reviewed.
     */
    private function review_form(\stdClass $work, array $state, string $current, array $ids, int $place): ?array {
        if (!workshop_review::allowed($this->signs->staff)) {
            return null;
        }
        $reviewed = isset($this->reviewed[$work->facts]);
        // The list of what is left to review goes round; the others end.
        $next = $ids[$place + 1] ?? ($current === 'todo' && $place > 0 ? $ids[0] : 0);
        return [
            'script' => (new \core\url('/theme/dimensions/workshopreview.php'))->out(false),
            'fields' => $this->fields([
                'cmid' => $this->workshop->cm->id,
                'work' => $work->id,
                'facts' => $work->facts,
                'reviewed' => (int) !$reviewed,
                'next' => $reviewed ? $work->id : $next,
                'sesskey' => sesskey(),
            ] + $state),
            'label' => match (true) {
                $reviewed => get_string('workshopreviewundo', 'theme_dimensions'),
                (bool) $next => get_string('workshopreviewnext', 'theme_dimensions'),
                default => get_string('workshopreviewmark', 'theme_dimensions'),
            },
        ];
    }

    /**
     * The grade for assessing of each person.
     *
     * @return array In percent, by user id.
     */
    private function given_grades(): array {
        global $DB;
        return $DB->get_records_menu('workshop_aggregations', ['workshopid' => $this->workshop->id], '', 'userid, gradinggrade');
    }

    /**
     * Read the people a list names, all at once.
     *
     * @param array $ids Their ids.
     */
    private function load(array $ids): void {
        global $DB;
        $ids = array_diff($ids, array_keys($this->people));
        if ($ids) {
            $fields = 'id,' . implode(',', \core_user\fields::get_name_fields());
            $this->people += $DB->get_records_list('user', 'id', $ids, '', $fields);
        }
    }

    /**
     * The name of a person, plain.
     *
     * @param int $id The person.
     * @return string
     */
    private function name(int $id): string {
        $authors = $this->signs->staff->authors();
        if (isset($authors[$id])) {
            return fullname($authors[$id]);
        }
        $this->load([$id]);
        return isset($this->people[$id]) ? fullname($this->people[$id]) : '';
    }

    /**
     * An address of the activity's page.
     *
     * @param array $params What it carries.
     * @return string
     */
    private function link(array $params): string {
        return (new \core\url($this->workshop->view_url(), array_filter($params)))->out(false);
    }

    /**
     * Values as the hidden fields of a form.
     *
     * @param array $values The values by name.
     * @return array
     */
    private function fields(array $values): array {
        return array_map(
            static fn(string $name, mixed $value): array => ['name' => $name, 'value' => $value],
            array_keys($values),
            array_values($values)
        );
    }
}
