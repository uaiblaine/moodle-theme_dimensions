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
 * Theme Dimensions - The person header of a competency page about one learner
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core\output\context_header;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_competency\plan;
use theme_dimensions\local\competency\classreport;
use theme_dimensions\local\competency\personpage;
use theme_dimensions\local\plaintext;

/**
 * The Design System's person header (moodle-dev/docs/design-system/components/person-header.md, the full form), in the
 * place of core's user header: the picture, the name and one line of context, one fact at the end and, on a course's
 * pages, the learners before and after and the way to any other.
 *
 * {@see personpage} decides where it is drawn and reads the facts; this class puts them into words. Every name is handed
 * over plain and escaped once by the template. The picker is a React mount, whose props name nobody: its button takes the
 * learner's name from the heading beside it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class person_header implements renderable, templatable {
    /** @var string The id of the heading that names the learner, which the picker's button reads. */
    public const NAMEID = 'dim-comp-person-name';

    /** @var int The picture asked for: twice the 80 pixels it is drawn in, for a dense screen. */
    private const PICTURE = 160;

    /** @var array A plan's status => the state its label is toned by (scss/personheader.scss). */
    private const STATES = [
        plan::STATUS_DRAFT => 'draft',
        plan::STATUS_ACTIVE => 'active',
        plan::STATUS_COMPLETE => 'complete',
        plan::STATUS_WAITING_FOR_REVIEW => 'review',
        plan::STATUS_IN_REVIEW => 'review',
    ];

    /**
     * Constructor.
     *
     * @param personpage $person The learner and the page.
     * @param context_header $core Core's header of the same page, whose message and contact buttons are kept.
     */
    public function __construct(
        /** @var personpage The learner and the page. */
        private readonly personpage $person,
        /** @var context_header Core's header. */
        private readonly context_header $core,
    ) {
    }

    /**
     * Export the header.
     *
     * @param renderer_base $output The core renderer.
     * @return array The context of theme_dimensions/competency_person.
     */
    public function export_for_template(renderer_base $output): array {
        $person = $this->person;
        $buttons = $this->core->export_for_template($output)['additionalbuttons'];
        $plan = $person->plan;
        $neighbours = $person->neighbours($output);

        return [
            'nameid' => self::NAMEID,
            'incourse' => $person->in_course(),
            'name' => $person->name(),
            'picture' => $output->user_picture($person->user, [
                'size' => self::PICTURE,
                'link' => false,
                'alttext' => false,
            ]),
            'plan' => $plan === null ? false : [
                'name' => plaintext::format($plan->get('name'), $plan->get_context()),
                'state' => self::STATES[(int) $plan->get('status')] ?? 'draft',
                'status' => $plan->get_statusname(),
            ],
            'identity' => $plan === null ? $person->identity() : '',
            'progress' => $this->progress(),
            'due' => $this->due(),
            'hasbuttons' => $buttons !== [],
            'buttons' => $buttons,
            'hasneighbours' => $neighbours !== [],
            'previous' => self::neighbour($neighbours['previous'] ?? null, 'previous'),
            'next' => self::neighbour($neighbours['next'] ?? null, 'next'),
            'picker' => $person->class ? json_encode(
                $this->picker($output),
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            ) : '',
        ];
    }

    /**
     * The progress: the count, the percentage and the words the page's script writes them again with.
     *
     * A percentage is rounded down, so the bar is full only when no competency is missing. Without a competency there is
     * nothing to measure: the fact is in the page, hidden, for the plan that gets one there.
     *
     * @return array|false
     */
    private function progress(): array|false {
        $progress = $this->person->progress();
        if ($progress === null) {
            return false;
        }
        [$done, $total] = $progress;
        $percent = $total > 0 ? intdiv($done * 100, $total) : 0;

        return [
            'hidden' => $total === 0,
            'done' => $done,
            'total' => $total,
            'percent' => $percent,
            'complete' => $total > 0 && $done === $total,
            'count' => get_string('competency_classreport_of', 'theme_dimensions', ['part' => $done, 'whole' => $total]),
            'words' => $this->person->in_course()
                ? get_string('competency_person_proficientcourse', 'theme_dimensions')
                : get_string('competency_person_proficient', 'theme_dimensions'),
            'percentlabel' => get_string('competency_classreport_percent', 'theme_dimensions', $percent),
            'countpattern' => get_string('competency_classreport_of', 'theme_dimensions'),
            'percentpattern' => get_string('competency_classreport_percent', 'theme_dimensions'),
        ];
    }

    /**
     * The next due date of an active plan, and the dates that may become it while the reader acts on the page.
     *
     * @return array|false
     */
    private function due(): array|false {
        $plans = $this->person->due();
        if ($plans === null || $plans === []) {
            return false;
        }
        $active = array_values(array_filter($plans, static fn(array $plan): bool => $plan['active']));

        return [
            'hidden' => $active === [],
            'date' => $active[0]['date'] ?? '',
            'name' => $active[0]['name'] ?? '',
            'plans' => json_encode(
                array_map(static fn(array $plan): array => array_diff_key($plan, ['active' => true]), $plans),
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            ),
        ];
    }

    /**
     * A neighbour with its accessible name.
     *
     * @param array|null $neighbour The learner's name and address, or null at an end of the list.
     * @param string $side 'previous' or 'next'.
     * @return array|false
     */
    private static function neighbour(?array $neighbour, string $side): array|false {
        return $neighbour === null ? false : $neighbour + [
            'label' => $side === 'previous'
                ? get_string('competency_person_previous', 'theme_dimensions', $neighbour['name'])
                : get_string('competency_person_next', 'theme_dimensions', $neighbour['name']),
        ];
    }

    /**
     * The picker's props: ids, addresses and strings, never a name (js/esm/src/classreport/PersonPicker.tsx).
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    private function picker(renderer_base $output): array {
        $person = $this->person;
        $group = $person->group($output);
        $all = class_report_view::page_url($person->courseid(), $person->moduleid());
        if ($group !== null) {
            $all->param('group', $group);
        }

        return [
            'courseid' => $person->courseid(),
            'moduleid' => $person->moduleid(),
            'groupid' => (int) $group,
            'competencyid' => $person->competencyid(),
            'userid' => (int) $person->user->id,
            'nameid' => self::NAMEID,
            'searchmin' => classreport::SEARCH_MIN,
            'allurl' => $all->out(false),
            'labels' => [
                'alllearners' => get_string('competency_classreport_alllearners', 'theme_dimensions'),
                'change' => get_string('competency_person_change', 'theme_dimensions'),
                'loading' => get_string('competency_classreport_loading', 'theme_dimensions'),
                'picker' => get_string('competency_classreport_picker', 'theme_dimensions'),
                'pickererror' => get_string('competency_classreport_pickererror', 'theme_dimensions'),
                'pickermore' => get_string('competency_classreport_pickermore', 'theme_dimensions'),
                'pickernone' => get_string('competency_classreport_pickernone', 'theme_dimensions'),
                'search' => get_string('competency_classreport_search', 'theme_dimensions'),
            ],
        ];
    }
}
