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
 * Theme Dimensions - The grades of a Workshop activity: what to review before they are released, and the search of its people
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
 * The grades of an activity for a teacher: what to review while they are calculated, and who sent and assessed what.
 *
 * It is drawn for who reads every assessment ({@see workshop_staff_page}), and names nobody core would not name to them.
 * It writes nothing: a grade, a weight and an assessment are set on core's pages, and what was reviewed in workshopreview.php.
 * Once the activity is closed core lets nobody change a grade, so only the search of {@see workshop_finder} is left.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_grades {
    use workshop_grade_parts;

    /** @var int How many works a page of the list shows. */
    private const PERPAGE = 20;

    /** @var int How many people a sign names before it counts the others. */
    private const NAMED = 3;

    /** @var array The facts of what the reader reviewed, as keys. */
    private readonly array $reviewed;

    /** @var bool Whether the grades may still change, and so are reviewed. */
    private readonly bool $reviewing;

    /** @var array What the address asks for, as the constructor says. */
    private readonly array $asked;

    /**
     * Prepare the grades.
     *
     * @param workshop_signs $signs The works with their signs.
     * @param array $asked What the address asks for, each part optional: `show`, a list; `work`, the one to show in detail;
     *                     `seed`, the number a sample was drawn with; `page`, from 0; `person`, whom a list is about; and
     *                     `search`, `state`, `order` and `full`, for {@see workshop_finder}.
     */
    public function __construct(
        /** @var workshop_signs The works with their signs. */
        public readonly workshop_signs $signs,
        array $asked = [],
    ) {
        $this->read_rights();
        $this->asked = $asked + [
            'show' => '', 'work' => 0, 'seed' => 0, 'page' => 0, 'person' => 0,
            'search' => '', 'state' => '', 'order' => '', 'full' => false,
        ];
        $this->reviewing = (int) $this->workshop->phase === \workshop::PHASE_EVALUATION;
        $this->reviewed = $this->reviewing ? array_flip(workshop_review::read($this->workshop)) : [];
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
     * What the signs found, and the list in force: of works to review, or the search of the people.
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
        $finds = in_array($current, [workshop_finder::SENT, workshop_finder::ASSESSED], true);
        $finder = new workshop_finder($this->signs, $finds ? $current : workshop_finder::SENT, $this->asked, $this->reviewed);
        $names = $this->reviewing ? [
            'todo' => get_string('workshopreviewtodo', 'theme_dimensions'),
            'done' => get_string('workshopreviewdone', 'theme_dimensions'),
            'sample' => get_string('workshopreviewsample', 'theme_dimensions'),
        ] : [];
        $tabs = [];
        foreach ($names as $key => $name) {
            // What is left to review is offered even when nothing is, since that is what the page is for.
            if ($lists[$key] || $key === 'todo') {
                $tabs[] = [
                    'label' => $name,
                    'count' => count($lists[$key]),
                    'url' => $this->list_link($this->state($key)),
                    'current' => $key === $current,
                ];
            }
        }
        return [
            'signs' => $this->reviewing ? $this->found() : [],
            'tabs' => array_merge($tabs, $finder->tabs($finds)),
            'search' => $finder->search($finds),
            'note' => $this->signs->comparable() || !$this->reviewing
                ? ''
                : get_string('workshopreviewcomments', 'theme_dimensions'),
            'found' => $finds ? $finder->export($output) : null,
            'list' => $finds ? null : $this->export_list($output, array_values($lists[$current]), $current),
            'sample' => $this->reviewing && $this->signs->sample(1) ? [
                'label' => $current === 'sample'
                    ? get_string('workshopreviewdrawagain', 'theme_dimensions')
                    : get_string('workshopreviewdraw', 'theme_dimensions'),
                'url' => $this->list_link(['wsshow' => 'sample', 'wsseed' => random_int(1, 999999)]),
            ] : null,
        ];
    }

    /**
     * The works of a list of the review, with why to look at each.
     *
     * @param \renderer_base $output The renderer.
     * @param array $works The works.
     * @param string $current The list.
     * @return array
     */
    private function export_list(\renderer_base $output, array $works, string $current): array {
        $pages = max(1, (int) ceil(count($works) / self::PERPAGE));
        $page = min(max(0, $this->asked['page']), $pages - 1);
        $state = $this->state($current);
        $max = $this->workshop->real_grade(100);
        $maxassessing = $this->workshop->real_grading_grade(100);
        $given = $this->given_grades();
        return [
            'empty' => $works ? '' : get_string('workshopreviewnothing', 'theme_dimensions'),
            'drawn' => $this->signs->comparable(),
            'hasrows' => (bool) $works,
            'scale' => get_string('workshopreviewscale', 'theme_dimensions', $max),
            'workhead' => get_string('workshopreviewforworkof', 'theme_dimensions', $max),
            'assessinghead' => get_string('workshopreviewassessingof', 'theme_dimensions', $maxassessing),
            'max' => get_string('workshopreviewof', 'theme_dimensions', $max),
            'assessingmax' => get_string('workshopreviewof', 'theme_dimensions', $maxassessing),
            'rows' => array_map(
                fn(\stdClass $work): array => $this->row($work, $state, $given),
                array_slice($works, $page * self::PERPAGE, self::PERPAGE)
            ),
            'paging' => $pages > 1 ? $output->render(new \core\output\paging_bar(
                count($works),
                $page,
                self::PERPAGE,
                new \core\url($this->list_link($state)),
                'wspage'
            )) : '',
        ];
    }

    /**
     * One work in detail, with the list it was opened from.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null For theme_dimensions/workshop_review, null when no work of the reader's was asked for, and once
     *                    the activity is closed.
     */
    public function export_work(\renderer_base $output): ?array {
        $work = $this->reviewing ? $this->signs->works()[$this->asked['work']] ?? null : null;
        if (!$work) {
            return null;
        }
        $lists = $this->lists();
        $current = $this->current($lists);
        if (!isset($lists[$current][$work->id])) {
            $current = workshop_finder::SENT;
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
            'back' => $this->list_link($state),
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
        $by = $this->assessors && $this->asked['person'] ? array_filter($works, fn(\stdClass $work): bool => in_array(
            $this->asked['person'],
            array_column($work->assessments, 'reviewerid'),
            true
        )) : [];
        return [
            'todo' => $this->pending(),
            'done' => array_filter($works, fn(\stdClass $work): bool => isset($this->reviewed[$work->facts])),
            'sample' => $this->asked['seed'] ? $this->signs->sample($this->asked['seed']) : [],
            workshop_finder::ASSESSED => $by,
            workshop_finder::SENT => array_column(
                array_filter($this->everybody(), static fn(\stdClass $row): bool => isset($row->id)),
                null,
                'id'
            ),
        ];
    }

    /**
     * The list in force.
     *
     * @param array $lists As self::lists() returns them.
     * @return string
     */
    private function current(array $lists): string {
        $show = $this->asked['show'];
        return match (true) {
            // A review kept in the list of a person comes back with the person alone.
            $show === workshop_finder::ASSESSED, $show === '' && $this->asked['person']
                => workshop_finder::ASSESSED,
            $show === workshop_finder::SENT, !$this->reviewing => workshop_finder::SENT,
            $show === 'todo' => 'todo',
            in_array($show, ['done', 'sample'], true) && $lists[$show] => $show,
            (bool) $lists['todo'] => 'todo',
            default => workshop_finder::SENT,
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
            workshop_finder::ASSESSED => ['wsshow' => $current, 'wsby' => $this->asked['person']],
            'sample' => ['wsshow' => $current, 'wsseed' => $this->asked['seed']],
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
            workshop_finder::ASSESSED => get_string(
                'workshopreviewby',
                'theme_dimensions',
                $this->name($this->asked['person'])
            ),
            default => get_string('workshopreviewgrades', 'theme_dimensions'),
        };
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
                // Somebody of another group is in no list of this one.
                'url' => isset($this->assessing()[$id])
                    ? $this->list_link(['wsshow' => workshop_finder::ASSESSED, 'wsby' => $id])
                    : '',
            ], array_keys($shown), $shown),
            'more' => $rest ? get_string('workshopsignmore', 'theme_dimensions', $rest) : '',
        ];
    }

    /**
     * A row of a list of the review.
     *
     * @param \stdClass $work The work.
     * @param array $state What its address carries to stay in the list.
     * @param array $given The grade for assessing of each person, in percent.
     * @return array
     */
    private function row(\stdClass $work, array $state, array $given): array {
        $assessing = $this->authors ? $this->workshop->real_grading_grade($given[$work->authorid] ?? null) : null;
        $grade = $this->workshop->real_grade($work->gradeover ?? $work->grade);
        return [
            'author' => $this->authors ? $this->name($work->authorid) : '',
            'assessing' => $assessing ?? '',
            'hasassessing' => $assessing !== null,
            'title' => $this->plain($work->title),
            'url' => $this->link(['wswork' => $work->id] + $state),
            'signs' => $this->labels($work),
            'reviewed' => isset($this->reviewed[$work->facts]),
            'byhand' => $work->gradeover !== null,
            'strip' => $this->strip($work),
            'grade' => $grade ?? '',
            'hasgrade' => $grade !== null,
        ];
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
}
