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
 * Theme Dimensions - The learner's "My programs": cards above tool_muprog's report
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\programs\learnerlist;
use theme_dimensions\local\programs\programs;

/**
 * The context of "My programs" above muprog's report (D7): the filter line and one card per program, drawn in the page
 * header by {@see myprograms_hero}.
 *
 * Built from {@see programs::mine()}'s answer, which {@see learnerlist} decided for the session user's own list; it
 * reads only what the cards draw beside it (a category's name, muprog's image address), never decides who may see the
 * page, and writes nothing.
 *
 * The filter line is the Design System's segmented control as links, so it works without JavaScript: "In progress"
 * (the page's own address, the default), "Completed" (the address with {@see learnerlist::PARAM}), each with the
 * server's count and drawn only when it counts something or is the chosen one, then "All", every allocation muprog
 * lists, which leads to the report's heading ({@see ALL_ANCHOR}). A card is the program's cover (muprog's image, in an
 * img, else the fallback ground with the trail glyph), the kind, the category where the person may be told it, the
 * name linked to the program page, the status label in the program page's words and tones, one dated line, "X of Y
 * items complete" and one action to the program page. There is no percentage and no progress bar of a program (D3).
 * Every name is plain text, escaped once by the templates.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class myprograms_page implements \core\output\renderable, \core\output\templatable {
    /** @var string The component of the strings. */
    private const COMPONENT = 'theme_dimensions';

    /** @var string The body class the page's own rules are scoped by. */
    public const BODY_CLASS = 'dim-myprograms-page';

    /** @var string The id of the heading above muprog's report, where "All" leads. */
    public const ALL_ANCHOR = 'dim-myprograms-all';

    /** @var \stdClass|null The export, once computed. */
    private ?\stdClass $exported = null;

    /**
     * Constructor.
     *
     * @param array $answer {@see programs::mine()}'s answer.
     * @param \core\url $url The page's address, as muprog set it.
     */
    public function __construct(
        /** @var array The reader's answer. */
        private readonly array $answer,
        /** @var \core\url The page's address. */
        private readonly \core\url $url,
    ) {
    }

    /**
     * The page's context: the title, the filter line, the cards and the line that leads to the rest.
     *
     * @param \core\output\renderer_base $output The renderer.
     * @return \stdClass
     */
    public function export_for_template(\core\output\renderer_base $output): \stdClass {
        if ($this->exported !== null) {
            return $this->exported;
        }
        $completed = $this->answer['completed'];
        $counts = $this->answer['counts'];
        $cards = array_map(fn(array $program): array => $this->card($program), $this->answer['programs']);
        $shown = count($cards);
        $total = $counts[$completed ? 'completed' : 'inprogress'];

        $context = [
            'title' => get_string('myprograms', 'tool_muprog'),
            'cells' => $this->cells($completed, $counts),
            'cards' => $cards,
            'hascards' => $shown > 0,
            'listlabel' => $completed ? get_string('myprograms_scope_completed', self::COMPONENT)
                : get_string('myprograms_scope_inprogress', self::COMPONENT),
            'empty' => $shown ? null : ($completed ? get_string('myprograms_empty_completed', self::COMPONENT)
                : get_string('myprograms_empty_inprogress', self::COMPONENT)),
            'more' => $this->answer['truncated'] ? get_string('myprograms_more', self::COMPONENT, (object) [
                'shown' => $shown,
                'total' => $total,
            ]) : null,
            'allurl' => '#' . self::ALL_ANCHOR,
        ];
        $this->exported = (object) $context;
        return $this->exported;
    }

    /**
     * The filter line's three cells: the two lists as links to this page, then "All" to the report.
     *
     * @param bool $completed Whether the completed programs are the list shown.
     * @param array $counts inprogress, completed and all.
     * @return array[] label, count, url, current, and shown (a cell counting nothing is drawn only when chosen).
     */
    private function cells(bool $completed, array $counts): array {
        // The default list is the address without the theme's parameter, whatever address the page was handed.
        $inprogress = new \core\url($this->url);
        $inprogress->remove_params(learnerlist::PARAM);
        $done = new \core\url($inprogress, [learnerlist::PARAM => learnerlist::COMPLETED]);
        return [
            [
                'label' => get_string('myprograms_scope_inprogress', self::COMPONENT),
                'count' => $counts['inprogress'],
                'url' => $inprogress->out(false),
                'current' => !$completed,
                'shown' => !$completed || $counts['inprogress'] > 0,
            ],
            [
                'label' => get_string('myprograms_scope_completed', self::COMPONENT),
                'count' => $counts['completed'],
                'url' => $done->out(false),
                'current' => $completed,
                'shown' => $completed || $counts['completed'] > 0,
            ],
            [
                'label' => get_string('myprograms_scope_all', self::COMPONENT),
                'count' => $counts['all'],
                'url' => '#' . self::ALL_ANCHOR,
                'current' => false,
                'shown' => true,
            ],
        ];
    }

    /**
     * One program's card: the cover is muprog's image ({@see \tool_muprog\local\program::get_image_url()}), the address
     * muprog's own program page, as its calendar events give it (tool_muprog_core_calendar_provide_event_action()).
     *
     * @param array $program One of the reader's programs.
     * @return array The card's context.
     */
    private function card(array $program): array {
        $state = $program['state'];
        $going = in_array($state, ['open', 'overdue'], true);
        $image = \tool_muprog\local\program::get_image_url($program['program'], false);
        return [
            'id' => $program['id'],
            'name' => $program['name'],
            'category' => program_page::category_name((int) $program['categoryid']),
            'coverurl' => $image === null ? null : $image->out(false),
            'kind' => get_string('programpage_kind', self::COMPONENT),
            'statuslabel' => program_page::state_label($state),
            'statustone' => program_page::state_tone($state),
            'line' => $this->line($program),
            'items' => get_string('programpage_itemsdone', self::COMPONENT, (object) [
                'done' => $program['done'],
                'total' => $program['total'],
            ]),
            'hiddenlabel' => program_page::hidden_count_label((int) $program['hidden']),
            'url' => (new \core\url('/admin/tool/muprog/my/program.php', ['id' => $program['id']]))->out(false),
            'action' => $going ? get_string('myprograms_continue', self::COMPONENT)
                : get_string('myprograms_view', self::COMPONENT),
            'primary' => $going,
            'iscompleted' => $state === 'completed',
        ];
    }

    /**
     * The card's dated line: when it was completed, when it was or is due, when it starts or ends; null for an open
     * program with neither a due date nor an end.
     *
     * @param array $program One of the reader's programs.
     * @return string|null Plain.
     */
    private function line(array $program): ?string {
        $end = (int) $program['allocation']->timeend;
        $date = static fn(int $time): string => userdate($time, get_string('strftimedate', 'langconfig'));
        return match (true) {
            $program['state'] === 'completed' => get_string(
                'myprograms_line_completed',
                self::COMPONENT,
                $date($program['completed'])
            ),
            $program['state'] === 'overdue' => get_string('myprograms_line_wasdue', self::COMPONENT, $date($program['due'])),
            $program['state'] === 'future' => get_string('myprograms_line_starts', self::COMPONENT, $date($program['first'])),
            $program['due'] > 0 => get_string('myprograms_line_due', self::COMPONENT, $date($program['due'])),
            $end > 0 => get_string('myprograms_line_ends', self::COMPONENT, $date($end)),
            default => null,
        };
    }
}
