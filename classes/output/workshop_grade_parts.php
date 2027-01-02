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
 * Theme Dimensions - What the lists of the grades of a Workshop activity have in common
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\workshop_signs;

/**
 * Whose names the reader may know, who is in the lists, and how a name, a grade and an address are written.
 *
 * The class that uses it holds the works with their signs in `$signs`, and calls {@see self::read_rights()} first.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait workshop_grade_parts {
    use workshop_page_parts;

    /** @var \workshop The activity. */
    private readonly \workshop $workshop;

    /** @var \core\context\module The activity's context. */
    private readonly \core\context\module $context;

    /** @var bool Whether the reader may know who wrote a work. */
    private readonly bool $authors;

    /** @var bool Whether the reader may know who assessed a work. */
    private readonly bool $assessors;

    /** @var array The people already read, by id. */
    private array $people = [];

    /** @var array|null The people who were given works to assess, by id. */
    private ?array $assessing = null;

    /**
     * Read the activity and whose names core would tell the reader.
     */
    private function read_rights(): void {
        $this->workshop = $this->signs->staff->workshop;
        $this->context = $this->workshop->context;
        $this->authors = has_capability('mod/workshop:viewauthornames', $this->context);
        $this->assessors = has_capability('mod/workshop:viewreviewernames', $this->context);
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
     * The people who were given works to assess, in the order of their names.
     *
     * While no group is in view it also has who assessed without being one of core's reviewers, as a teacher or somebody whose
     * enrolment ended: of them only the works of the lists are counted.
     *
     * @return array By user id: a user record with `total`, `left` (the ones not made that still count) and `given`, pairs of
     *               an assessment and its work.
     */
    private function assessing(): array {
        if ($this->assessing !== null) {
            return $this->assessing;
        }
        $staff = $this->signs->staff;
        $given = [];
        foreach ($this->signs->works() as $work) {
            foreach ($work->assessments as $assessment) {
                $given[$assessment->reviewerid][] = [$assessment, $work];
            }
        }
        $people = $staff->assessors();
        if (!$staff->groupid) {
            $others = array_keys(array_diff_key($given, $people));
            $this->load($others);
            foreach (array_intersect_key($this->people, array_flip($others)) as $id => $person) {
                $people[$id] = (object) ((array) $person + [
                    'total' => count($given[$id]),
                    'left' => count(array_filter($given[$id], static fn(array $pair): bool => $pair[0]->grade === null)),
                ]);
            }
        }
        $this->assessing = [];
        foreach ($people as $id => $person) {
            $person = clone $person;
            $person->given = $given[$id] ?? [];
            // A teacher settles an assessment nobody will make by taking its weight away.
            $person->left -= count(array_filter(
                $person->given,
                static fn(array $pair): bool => $pair[0]->grade === null && !$pair[0]->weight
            ));
            $this->assessing[$id] = $person;
        }
        $names = array_map(static fn(\stdClass $person): string => $person->lastname . ' ' . $person->firstname, $this->assessing);
        \core_collator::asort($names);
        $this->assessing = array_replace($names, $this->assessing);
        $this->people += $this->assessing;
        return $this->assessing;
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
        // A search for a zero is a search.
        $given = array_filter($params, static fn(mixed $value): bool => $value || $value === '0');
        return (new \core\url($this->workshop->view_url(), $given))->out(false);
    }

    /**
     * An address of the activity's page that opens at the lists.
     *
     * @param array $params What it carries.
     * @return string
     */
    private function list_link(array $params): string {
        return $this->link($params) . '#dim-workshop-grades';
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
