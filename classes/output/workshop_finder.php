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
 * Theme Dimensions - The people of a Workshop activity, found by who sent a work or by who assessed it
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\workshop_signs;

/**
 * One search with two questions: who sent, each work with its grades and who gave them; and who assessed, each person with
 * the works they were given, the grade they gave to each and what they earned for it.
 *
 * A search goes in the address, so the page works without a script. An id in the address is believed only when it is of
 * somebody the reader has in one of the lists, and never where it would tell whose a work is ({@see self::person()}).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_finder {
    use workshop_grade_parts;

    /** @var string The works by who sent them, and who sent none. */
    public const SENT = 'all';

    /** @var string The people by what they were given to assess. */
    public const ASSESSED = 'assessed';

    /** @var string The situation of who sent no work. */
    private const NONE = 'none';

    /** @var string The situation of an assessment that was given and not made. */
    private const LEFT = 'left';

    /** @var int How many rows a list begins with. */
    private const FIRST = 5;

    /** @var int How many rows a page of the whole list has. */
    private const PERPAGE = 20;

    /** @var string The list in force. */
    private readonly string $view;

    /** @var string What was typed. */
    private readonly string $text;

    /** @var int Whom the list is about, 0 for everybody. */
    private readonly int $person;

    /** @var string The situation asked for, '' for any. */
    private readonly string $state;

    /** @var string `high` or `low` for the order of the grades, '' for the one of the names. */
    private readonly string $order;

    /** @var array|null The grade for assessing of each person, in percent. */
    private ?array $given = null;

    /**
     * Prepare the search.
     *
     * @param workshop_signs $signs The works with their signs.
     * @param string $view The list asked for.
     * @param array $asked What the address asks for, as {@see workshop_grades::__construct()} completes it.
     * @param array $reviewed The facts of the works the reader reviewed, as keys.
     */
    public function __construct(
        /** @var workshop_signs The works with their signs. */
        private readonly workshop_signs $signs,
        string $view,
        /** @var array What the address asks for. */
        private readonly array $asked,
        /** @var array The facts of the works the reader reviewed, as keys. */
        private readonly array $reviewed = [],
    ) {
        $this->read_rights();
        $this->view = $view === self::ASSESSED && $this->assessors ? self::ASSESSED : self::SENT;
        $this->text = trim($asked['search']);
        $this->person = $this->text === '' ? $this->person($asked['person']) : 0;
        $this->state = array_key_exists($asked['state'], $this->states()) ? $asked['state'] : '';
        $this->order = in_array($asked['order'], ['high', 'low'], true) ? $asked['order'] : '';
    }

    /**
     * The two questions, each leading to its list with the same search.
     *
     * @param bool $inforce Whether one of them is the list on the page.
     * @return array
     */
    public function tabs(bool $inforce): array {
        $search = $inforce ? $this->searched() : [];
        $tabs = [[
            'label' => get_string('workshopfindsent', 'theme_dimensions'),
            'count' => count($this->everybody()),
            'url' => $this->list_link(['wsshow' => self::SENT] + $search),
            'current' => $inforce && $this->view === self::SENT,
        ]];
        if ($this->assessors) {
            $tabs[] = [
                'label' => get_string('workshopfindassessed', 'theme_dimensions'),
                'count' => count($this->assessing()),
                'url' => $this->list_link(['wsshow' => self::ASSESSED] + $search),
                'current' => $inforce && $this->view === self::ASSESSED,
            ];
        }
        return $tabs;
    }

    /**
     * The form of the search.
     *
     * @param bool $inforce Whether a list of this class is on the page: only then it has situations and orders to choose.
     * @return array For theme_dimensions/workshop_search.
     */
    public function search(bool $inforce): array {
        $options = static fn(array $labels, string $chosen): array => array_map(static fn(string $value): array => [
            'value' => $value,
            'label' => $labels[$value],
            'selected' => $value === $chosen,
        ], array_keys($labels));
        $states = ['' => get_string('workshopfindanystate', 'theme_dimensions')] + $this->states();
        $orders = [
            '' => $this->view === self::SENT && !$this->authors
                ? get_string('workshopfindbytitle', 'theme_dimensions')
                : get_string('workshopfindbyname', 'theme_dimensions'),
            'high' => get_string('workshopfindhigh', 'theme_dimensions'),
            'low' => get_string('workshopfindlow', 'theme_dimensions'),
        ];
        return [
            'script' => (new \core\url('/mod/workshop/view.php'))->out(false) . '#dim-workshop-grades',
            'fields' => $this->fields(['id' => $this->workshop->cm->id, 'wsshow' => $this->view]),
            'text' => $this->person ? $this->name($this->person) : ($inforce ? $this->text : ''),
            'hint' => match (true) {
                $this->view === self::ASSESSED => get_string('workshopfindhintassessed', 'theme_dimensions'),
                $this->authors => get_string('workshopfindhintsent', 'theme_dimensions'),
                default => get_string('workshopfindhinttitle', 'theme_dimensions'),
            },
            'choices' => $inforce ? [
                [
                    'name' => 'wsstate',
                    'label' => get_string('workshopfindstate', 'theme_dimensions'),
                    'options' => $options($states, $this->state),
                ],
                [
                    'name' => 'wsorder',
                    'label' => get_string('workshopfindorder', 'theme_dimensions'),
                    'options' => $options($orders, $this->order),
                ],
            ] : [],
        ];
    }

    /**
     * The list in force, as the search leaves it.
     *
     * @param \renderer_base $output The renderer.
     * @return array For theme_dimensions/workshop_finder.
     */
    public function export(\renderer_base $output): array {
        $everybody = $this->rows($this->view);
        $rows = $this->sorted($this->matching($everybody, $this->view));
        $found = count($rows);
        $narrowed = $this->text !== '' || $this->person || $this->state !== '';
        $address = ['wsshow' => $this->view] + $this->searched() + ['wsstate' => $this->state, 'wsorder' => $this->order];
        // One row more than the first ones is shown at once: a press for a single row is not worth it.
        $short = !$this->asked['full'] && $this->asked['page'] <= 0 && $found > self::FIRST + 1;
        $pages = max(1, (int) ceil($found / self::PERPAGE));
        $page = $short ? 0 : min(max(0, $this->asked['page']), $pages - 1);
        $shown = $short ? array_slice($rows, 0, self::FIRST) : array_slice($rows, $page * self::PERPAGE, self::PERPAGE);
        $this->load($this->named($shown));
        $export = array_map($this->view === self::SENT ? $this->sent_row(...) : $this->assessed_row(...), $shown);
        return [
            'count' => match (true) {
                !$found => '',
                $narrowed => get_string('workshopfindcount', 'theme_dimensions', ['found' => $found, 'total' => count($everybody)]),
                $short => get_string('workshopfindshown', 'theme_dimensions', ['shown' => count($shown), 'total' => $found]),
                default => '',
            },
            'clear' => $narrowed ? $this->list_link(['wsshow' => $this->view, 'wsorder' => $this->order]) : '',
            'empty' => $found ? '' : $this->nobody(),
            'other' => $found ? null : $this->elsewhere(),
            'hassent' => $found && $this->view === self::SENT,
            'sent' => $this->view === self::SENT ? $export : [],
            'hasassessed' => $found && $this->view === self::ASSESSED,
            'assessed' => $this->view === self::ASSESSED ? $export : [],
            'drawn' => $found && $this->view === self::SENT && $this->signs->comparable(),
            'more' => $short ? [
                'label' => get_string('workshopfindmore', 'theme_dimensions', $found - count($shown)),
                'url' => $this->list_link($address + ['wsfull' => 1]),
            ] : null,
            'paging' => !$short && $pages > 1 ? $output->render(new \core\output\paging_bar(
                $found,
                $page,
                self::PERPAGE,
                new \core\url($this->list_link($address + ['wsfull' => 1])),
                'wspage'
            )) : '',
        ];
    }

    /**
     * Whom an id in the address names, for who may be told.
     *
     * @param int $id The id.
     * @return int 0 for somebody who is in none of the reader's lists, and for an author the reader may not know.
     */
    private function person(int $id): int {
        if ($this->view === self::SENT && !$this->authors) {
            return 0;
        }
        $known = ($this->authors && isset($this->signs->staff->authors()[$id]))
            || ($this->assessors && isset($this->assessing()[$id]));
        return $known ? $id : 0;
    }

    /**
     * The situations the list in force can be narrowed to.
     *
     * @return array The label of each, by its name in the address.
     */
    private function states(): array {
        if ($this->view === self::ASSESSED) {
            return [self::LEFT => get_string('workshopfindleftundone', 'theme_dimensions')];
        }
        // Who may not know the authors has no row for who sent nothing.
        return ($this->authors ? [self::NONE => get_string('workshopstaffnotsent', 'theme_dimensions')] : [])
            + [self::LEFT => get_string('workshopfindmissing', 'theme_dimensions')];
    }

    /**
     * What an address carries to keep the search.
     *
     * @return array
     */
    private function searched(): array {
        return $this->person ? ['wsby' => $this->person] : ['wssearch' => $this->text];
    }

    /**
     * Every row of a list, in the order of the names.
     *
     * @param string $view The list.
     * @return array Rows of {@see self::everybody()} or of {@see self::assessing()}.
     */
    private function rows(string $view): array {
        return $view === self::SENT ? $this->everybody() : array_values($this->assessing());
    }

    /**
     * The rows of a list the search and the situation leave.
     *
     * @param array $rows The rows.
     * @param string $view Their list.
     * @return array
     */
    private function matching(array $rows, string $view): array {
        $sent = $view === self::SENT;
        $lower = \core_text::strtolower($this->text);
        // Without the accents; a text made of other signs leaves nothing, and is looked for as it was typed alone.
        $plain = \core_text::specialtoascii($lower);
        return array_values(array_filter($rows, function (\stdClass $row) use ($sent, $lower, $plain): bool {
            $id = (int) ($sent ? $row->authorid : $row->id);
            $words = ($sent && isset($row->title) ? $this->plain($row->title) : '') . "\n"
                . (!$sent || $this->authors ? $this->name($id) : '');
            $words = \core_text::strtolower($words);
            return (!$this->person || $id === $this->person)
                && ($lower === '' || str_contains($words, $lower)
                    || ($plain !== '' && str_contains(\core_text::specialtoascii($words), $plain)))
                && match ($this->state) {
                    self::NONE => !isset($row->id),
                    self::LEFT => $sent
                        ? isset($row->id) && workshop_signs::missing($row->assessments)
                        : $row->left > 0,
                    default => true,
                };
        }));
    }

    /**
     * The rows in the order asked for; one without a grade comes last either way.
     *
     * @param array $rows Rows of the list in force, in the order of the names.
     * @return array
     */
    private function sorted(array $rows): array {
        if ($this->order === '') {
            return $rows;
        }
        $grade = fn(\stdClass $row): ?float => $this->view === self::SENT
            ? $row->gradeover ?? $row->grade ?? null
            : $this->earned((int) $row->id);
        $turn = $this->order === 'high' ? -1 : 1;
        usort($rows, static function (\stdClass $a, \stdClass $b) use ($grade, $turn): int {
            [$first, $second] = [$grade($a), $grade($b)];
            return $first === null || $second === null
                ? ($first === null) <=> ($second === null)
                : $turn * ($first <=> $second);
        });
        return $rows;
    }

    /**
     * Why the list is empty.
     *
     * @return string
     */
    private function nobody(): string {
        return match (true) {
            $this->state !== '' => get_string('workshopfindnostate', 'theme_dimensions'),
            $this->view === self::ASSESSED && $this->text === '' && !$this->person
                => get_string('workshopstaffnotgiven', 'theme_dimensions'),
            $this->view === self::ASSESSED => get_string('workshopfindnoassessor', 'theme_dimensions'),
            $this->authors => get_string('workshopfindnoauthor', 'theme_dimensions'),
            default => get_string('workshopfindnotitle', 'theme_dimensions'),
        };
    }

    /**
     * The other list, when what was looked for is there.
     *
     * @return array|null The `label` and the `url`.
     */
    private function elsewhere(): ?array {
        $other = $this->view === self::SENT ? self::ASSESSED : self::SENT;
        if (
            $this->state !== '' || ($other === self::ASSESSED && !$this->assessors)
            || !$this->matching($this->rows($other), $other)
        ) {
            return null;
        }
        $name = $other === self::SENT ? 'workshopfindsent' : 'workshopfindassessed';
        return [
            'label' => get_string('workshopfindlook', 'theme_dimensions', get_string($name, 'theme_dimensions')),
            'url' => $this->list_link(['wsshow' => $other] + $this->searched()),
        ];
    }

    /**
     * The people some rows name besides the ones already read.
     *
     * @param array $rows Rows of the list in force.
     * @return array Their ids.
     */
    private function named(array $rows): array {
        $ids = [];
        foreach ($rows as $row) {
            array_push($ids, ...array_column($row->assessments ?? [], 'reviewerid'));
        }
        return array_diff($ids, array_keys($this->signs->staff->authors()));
    }

    /**
     * A work with its grades and who gave them, or the name of who sent none.
     *
     * @param \stdClass $row A row of self::everybody().
     * @return array
     */
    private function sent_row(\stdClass $row): array {
        $export = ['author' => $this->authors ? $this->name($row->authorid) : ''];
        if (!isset($row->id)) {
            // Every name is given: one that a row lacks is looked for in the page around it.
            return $export + [
                'title' => '', 'url' => '', 'signs' => [], 'byhand' => false, 'reviewed' => false, 'nowork' => true,
                'strip' => null, 'hasby' => false, 'by' => [], 'grade' => '', 'max' => '', 'hasgrade' => false,
            ];
        }
        $grade = $this->workshop->real_grade($row->gradeover ?? $row->grade);
        $reviewing = (int) $this->workshop->phase === \workshop::PHASE_EVALUATION;
        $by = $this->assessors ? array_values(array_map($this->assessor(...), $row->assessments)) : [];
        return $export + [
            'title' => $this->plain($row->title),
            'url' => $this->work_url($row->id, ['wsshow' => self::SENT]),
            // Once the grades are released, what is missing is said beside each assessor, and here to who may not know them.
            'signs' => array_values(array_filter(
                $this->labels($row),
                fn(array $label): bool => $reviewing || (empty($label['attention']) && !$this->assessors)
            )),
            'byhand' => $row->gradeover !== null,
            'reviewed' => isset($this->reviewed[$row->facts]),
            'nowork' => false,
            'strip' => $this->strip($row),
            'hasby' => (bool) $by,
            'by' => $by,
            'grade' => $grade ?? '',
            'max' => get_string('workshopreviewof', 'theme_dimensions', $this->workshop->real_grade(100)),
            'hasgrade' => $grade !== null,
        ];
    }

    /**
     * Who made an assessment of a work, with the grade given.
     *
     * @param \stdClass $assessment The assessment.
     * @return array
     */
    private function assessor(\stdClass $assessment): array {
        $known = isset($this->assessing()[$assessment->reviewerid]);
        $grade = $assessment->grade !== null && $this->signs->comparable()
            ? $this->workshop->real_grade($assessment->grade)
            : '';
        return [
            'name' => $this->name($assessment->reviewerid),
            'url' => $known ? $this->list_link(['wsshow' => self::ASSESSED, 'wsby' => $assessment->reviewerid]) : '',
            'grade' => $grade !== '' && !$assessment->weight
                ? get_string('workshopfindnoweight', 'theme_dimensions', $grade)
                : $grade,
            'undone' => $assessment->grade === null,
        ];
    }

    /**
     * A person with the works they were given to assess.
     *
     * @param \stdClass $row A row of self::assessing().
     * @return array
     */
    private function assessed_row(\stdClass $row): array {
        $id = (int) $row->id;
        $earned = $this->workshop->real_grading_grade($this->earned($id));
        $outside = $row->total - count($row->given);
        $meta = [$row->total === 1
            ? get_string('workshopfindreceivedone', 'theme_dimensions')
            : get_string('workshopfindreceived', 'theme_dimensions', $row->total)];
        if ($row->left) {
            $meta[] = get_string('workshopfindleft', 'theme_dimensions', $row->left);
        }
        return [
            'name' => $this->name($id),
            'meta' => implode(', ', $meta),
            'grade' => $earned ?? '',
            'max' => get_string('workshopfindasassessor', 'theme_dimensions', $this->workshop->real_grading_grade(100)),
            'hasgrade' => $earned !== null,
            'works' => array_map(fn(array $pair): array => $this->assessment($id, ...$pair), $row->given),
            'hasworks' => (bool) $row->given,
            'outside' => match (true) {
                $outside <= 0 => '',
                $outside === 1 => get_string('workshopfindoutsideone', 'theme_dimensions'),
                default => get_string('workshopfindoutside', 'theme_dimensions', $outside),
            },
        ];
    }

    /**
     * A work somebody was given, with the grade they gave and what it earned them.
     *
     * @param int $reviewerid Who was given the work.
     * @param \stdClass $assessment The assessment.
     * @param \stdClass $work The work.
     * @return array
     */
    private function assessment(int $reviewerid, \stdClass $assessment, \stdClass $work): array {
        $points = $this->workshop->real_grading_grade($assessment->gradinggrade);
        $done = $assessment->grade !== null;
        return [
            'title' => $this->plain($work->title),
            'url' => $this->work_url($work->id, ['wsshow' => self::ASSESSED, 'wsby' => $reviewerid]),
            'author' => $this->authors ? $this->name($work->authorid) : '',
            'authorurl' => $this->authors ? $this->list_link(['wsshow' => self::SENT, 'wsby' => $work->authorid]) : '',
            'undone' => !$done,
            'gave' => $done && $this->signs->comparable() ? get_string('workshopfindgave', 'theme_dimensions', [
                'grade' => $this->workshop->real_grade($assessment->grade),
                'max' => $this->workshop->real_grade(100),
            ]) : '',
            'points' => $done && $points !== null ? get_string('workshopfindearned', 'theme_dimensions', [
                'grade' => $points,
                'max' => $this->workshop->real_grading_grade(100),
            ]) : '',
        ];
    }

    /**
     * Where a title leads: to the work in detail while its grade may change, and then to core's page of the work.
     *
     * @param int $id The work.
     * @param array $state What the address carries to stay in the list.
     * @return string Empty for who may not open the works.
     */
    private function work_url(int $id, array $state): string {
        return match (true) {
            (int) $this->workshop->phase === \workshop::PHASE_EVALUATION => $this->link(['wswork' => $id] + $state),
            has_capability('mod/workshop:viewallsubmissions', $this->context)
                => $this->workshop->submission_url($id)->out(false),
            default => '',
        };
    }

    /**
     * The grade for assessing of a person.
     *
     * @param int $id The person.
     * @return float|null In percent.
     */
    private function earned(int $id): ?float {
        $this->given ??= $this->given_grades();
        return isset($this->given[$id]) ? (float) $this->given[$id] : null;
    }
}
