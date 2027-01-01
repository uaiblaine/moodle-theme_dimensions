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
 * Theme Dimensions - The manual allocation of a Workshop activity
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\plaintext;
use theme_dimensions\local\workshop;

/**
 * Draws the manual allocation as one row per person: their work, who assesses it and how many works they assess.
 *
 * Core's table offers each pair from both of its sides; here a pair is made from the work. Adding and removing go through
 * core's own script, by a form in place of a link, so the session key stays out of the address.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshopallocation_manual_renderer extends \workshopallocation_manual_renderer {
    /**
     * The allocations: core's table while the theme's layout is off.
     *
     * @param \workshopallocation_manual_allocations $data What core prepared for the page in view.
     * @return string HTML
     */
    protected function render_workshopallocation_manual_allocations(\workshopallocation_manual_allocations $data) {
        if (!workshop::enabled()) {
            return parent::render_workshopallocation_manual_allocations($data);
        }
        if (!$data->allocations) {
            return '';
        }
        $reviewers = array_map('fullname', $data->reviewers);
        // Everybody who has a row on some page of this list, asked for only when a pair may have none.
        $listed = array_diff_key(
            array_replace(...array_values(array_column($data->allocations, 'reviewerof'))),
            $data->allocations
        ) ? $data->workshop->get_participants(false, groups_get_activity_group($data->workshop->cm)) : $data->allocations;
        $rows = [];
        foreach ($data->allocations as $allocation) {
            $rows[] = $this->allocation_row($data, $allocation, $reviewers, $listed);
        }
        return $this->render_from_template('theme_dimensions/workshop_allocations', ['rows' => $rows]);
    }

    /**
     * One person's row.
     *
     * @param \workshopallocation_manual_allocations $data What core prepared.
     * @param \stdClass $allocation The person's entry.
     * @param array $reviewers The names of who may assess, by id.
     * @param array $listed Who has a row in the list, by id.
     * @return array
     */
    private function allocation_row(
        \workshopallocation_manual_allocations $data,
        \stdClass $allocation,
        array $reviewers,
        array $listed
    ): array {
        $context = $data->workshop->context;
        $id = $allocation->userid;
        $sent = $allocation->submissionid !== null;
        $given = [];
        foreach ($sent ? $allocation->reviewedby : [] as $reviewerid => $assessmentid) {
            $given[] = $this->pair($data, (int) $reviewerid, (int) $assessmentid, [(int) $id, (int) $reviewerid]);
        }
        // An author who left the course, or is in another group, has no row where the pair could be seen and undone.
        $away = [];
        foreach (array_diff_key($allocation->reviewerof, $listed) as $authorid => $assessmentid) {
            $away[] = $this->pair($data, (int) $authorid, (int) $assessmentid, [(int) $authorid, (int) $id]);
        }
        // Core answers a pair made twice with a message; who already has the work is not offered again.
        $options = array_diff_key($reviewers, $sent ? $allocation->reviewedby : [], $data->selfassessment ? [] : [$id => true]);
        $assesses = count($allocation->reviewerof);
        return [
            'name' => fullname($data->userinfo[$id]),
            'picture' => $this->output->user_picture(
                $data->userinfo[$id],
                ['courseid' => $this->page->course->id, 'size' => 35, 'link' => false]
            ),
            'work' => $sent ? [
                'title' => plaintext::format($allocation->submissiontitle, $context),
                'url' => $data->workshop->submission_url($allocation->submissionid)->out(false),
            ] : null,
            'given' => $given,
            'nobody' => $sent && !$given,
            'away' => $away,
            'hasaway' => (bool) $away,
            'adder' => $sent && $options ? $this->add_selector($id, $options) : '',
            'assesses' => match ($assesses) {
                0 => get_string('workshopstaffassessesnone', 'theme_dimensions'),
                1 => get_string('workshopstaffassessesone', 'theme_dimensions'),
                default => get_string('workshopstaffassesses', 'theme_dimensions', $assesses),
            },
        ];
    }

    /**
     * A pair of author and assessor, with what removes it.
     *
     * @param \workshopallocation_manual_allocations $data What core prepared.
     * @param int $userid Whose name stands for the pair.
     * @param int $assessmentid The assessment.
     * @param array $pair The author's id and the assessor's.
     * @return array
     */
    private function pair(\workshopallocation_manual_allocations $data, int $userid, int $assessmentid, array $pair): array {
        return [
            'name' => fullname($data->userinfo[$userid]),
            'assessmentid' => $assessmentid,
            'url' => $this->page->url->out(false),
            'sesskey' => sesskey(),
            'highlighted' => $pair == [$data->hlauthorid, $data->hlreviewerid],
        ];
    }

    /**
     * The menu that gives a person's work to one more assessor.
     *
     * @param int|string $authorid Who wrote the work.
     * @param array $options The names of who may still assess it, by id.
     * @return string HTML
     */
    private function add_selector(int|string $authorid, array $options): string {
        $select = new \core\output\single_select(
            new \core\url($this->page->url, ['mode' => 'new', 'of' => $authorid]),
            'by',
            $options,
            '',
            ['' => get_string('addreviewer', 'workshopallocation_manual')],
            'addreviewof' . $authorid
        );
        $select->method = 'post';
        $select->set_label(get_string('addreviewer', 'workshopallocation_manual'), ['class' => 'visually-hidden']);
        return $this->output->render($select);
    }
}
