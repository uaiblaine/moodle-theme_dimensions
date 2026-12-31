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
 * Theme Dimensions - The page of a selection
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\contest\board;
use theme_dimensions\local\contest\headline;
use theme_dimensions\local\contest\pagetext;
use theme_dimensions\local\contest\publications;
use theme_dimensions\local\contest\registration;
use theme_dimensions\local\contest\timetable;
use theme_dimensions\local\contest\when;
use theme_dimensions\local\landing\offer;
use theme_dimensions\local\landing\resolution;
use theme_dimensions\local\plaintext;

/**
 * Builds the template context of a selection's page: how it stands, registration, the notices and the schedule.
 *
 * What the course says is {@see landing_page}'s, which also builds the enrolment area; what the selection says is the
 * activity's ({@see board}), in the plain spelling: the template's double stashes escape once.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contest_page implements course_page {
    /** @var string Component name, for strings. */
    private const COMPONENT = 'theme_dimensions';

    /** @var int How many facts the card shows before "See more". */
    private const FACTS_SHOWN = 3;

    /** @var \stdClass|null The exported context, once computed: the full width banner and the page read the same one. */
    private ?\stdClass $exported = null;

    /** @var registration|null What the card says of registering, null without a board. */
    private readonly ?registration $registration;

    /** @var landing_page What the page of any course says. */
    private readonly landing_page $base;

    /**
     * Constructor.
     *
     * @param \stdClass $course The course record.
     * @param \stdClass $values The course's landing page field values.
     * @param resolution $resolution The resolved enrolment state: with no way in when the selection is suspended or cancelled.
     * @param array $widgets What the enrolment plugins the theme has no card for draw, by instance.
     * @param bool $ispublic Whether the course is public.
     * @param bool $fullwidth Whether the banner is drawn full width in the page header ({@see landing_hero}).
     * @param board|null $board What the activity says, null when it says nothing.
     */
    public function __construct(
        /** @var \stdClass The course record. */
        private readonly \stdClass $course,
        \stdClass $values,
        resolution $resolution,
        array $widgets,
        bool $ispublic,
        /** @var bool Whether the banner is drawn full width in the page header. */
        private readonly bool $fullwidth,
        /** @var board|null What the activity says, null when it says nothing. */
        private readonly ?board $board,
    ) {
        $this->registration = $board ? new registration($board, $resolution, $widgets) : null;
        $this->base = new landing_page(
            $course,
            $values,
            $this->registration?->resolution() ?? $resolution,
            $widgets,
            $ispublic,
            $fullwidth,
            when::zone()
        );
    }

    /**
     * The template rendering this renderable.
     *
     * @param \core\output\renderer_base $renderer The renderer.
     * @return string The template name.
     */
    public function get_template_name(\core\output\renderer_base $renderer): string {
        return 'theme_dimensions/contest_page';
    }

    /**
     * Export the page context, once: a full width banner asks for it while the header is drawn, the page after.
     *
     * @param \core\output\renderer_base $output The renderer.
     * @return \stdClass The template context.
     */
    public function export_for_template(\core\output\renderer_base $output): \stdClass {
        return $this->exported ??= $this->export();
    }

    /**
     * Compute the page context.
     *
     * @return \stdClass
     */
    private function export(): \stdClass {
        $context = \core\context\course::instance($this->course->id);
        $isstopped = $this->board !== null && $this->board->is_stopped();
        return (object) ([
            'contest' => true,
            'herofullwidth' => $this->fullwidth,
            'isstopped' => $isstopped,
            'fullname' => plaintext::format($this->course->fullname, $context),
            'categoryname' => $this->base->category_name(),
            // The neutral ground of a selection that does not go on has no picture.
            'heroimageurl' => $isstopped ? null : $this->base->hero_image_url(),
            'headline' => $this->board ? (new headline($this->board))->export() : null,
            'leads' => $this->board?->leading_result() !== null,
            'summaryhtml' => $this->base->summary_html($context),
            'nothing' => $this->nothing($context),
        ] + $this->facts() + $this->sections() + (array) $this->card());
    }

    /**
     * What is below the top: the notices, the schedule, the page's text and the index that leads to them.
     *
     * @return array
     */
    private function sections(): array {
        if ($this->board === null) {
            return array_fill_keys(['highlight', 'publications', 'schedule', 'haslists', 'text', 'hasindex', 'index'], null);
        }
        $publications = new publications($this->board);
        $listed = $publications->export();
        $schedule = (new timetable($this->board))->export();
        $text = new pagetext($this->board->data['text']);
        $index = $text->parts;
        if ($schedule) {
            array_unshift($index, [
                'id' => headline::SCHEDULE_ID, 'name' => get_string('contest_schedule', self::COMPONENT),
            ]);
        }
        if ($listed) {
            array_unshift($index, [
                'id' => publications::SECTION_ID, 'name' => get_string('contest_publications', self::COMPONENT),
            ]);
        }
        return [
            'highlight' => $publications->highlight(),
            'publications' => $listed,
            'schedule' => $schedule,
            'haslists' => $listed || $schedule,
            'text' => $text->is_blank() ? null : $text->html,
            // One link would lead to what is already there.
            'hasindex' => count($index) > 1,
            'index' => $index,
        ];
    }

    /**
     * The card and the phone's bar: the enrolment area of any course, and what a selection says of it.
     *
     * @return \stdClass
     */
    private function card(): \stdClass {
        $card = $this->base->enrolment();
        $card->registration = $this->registration?->export();
        $card->loginlabel = $this->registration?->login_label();
        if ($card->registration === null && $card->showlogin) {
            // The theme's own card already asks a visitor to log in, in words of its own.
            $card->loginlabel = null;
        }
        if ($card->loginlabel !== null) {
            foreach ($card->methods as $i => $entry) {
                // Its link to the login page is the card's own.
                $card->methods[$i]['guestnote'] = false;
            }
        }
        if ($card->registration === null) {
            return $this->with_bar($card);
        }
        $card->registers = $this->registration->is_visitor() && $this->registration->state === registration::OPEN;
        if ($this->registration->only_way()) {
            // The card says the only deadline, once.
            $card->methods = array_map(self::without_deadline(...), $card->methods);
            $card->offers = array_values(array_filter(array_map(
                fn(array $entry): ?array => self::without_deadline(['offer' => $entry])['offer'],
                $card->offers
            )));
            $card->hasoffers = !empty($card->offers);
        }
        return $this->with_bar($card);
    }

    /**
     * A method's entry whose offer says its places alone.
     *
     * @param array $entry The entry, with its offer or null.
     * @return array
     */
    private static function without_deadline(array $entry): array {
        if ($entry['offer'] !== null) {
            $entry['offer'] = $entry['offer']['hasseats'] ? ['hasuntil' => false, 'until' => null] + $entry['offer'] : null;
        }
        return $entry;
    }

    /**
     * The card with the phone's bar as a selection has it.
     *
     * @param \stdClass $card The card, with the bar of any course.
     * @return \stdClass
     */
    private function with_bar(\stdClass $card): \stdClass {
        if ($card->bar === null || $this->board === null) {
            return $card;
        }
        // The result comes first on its day, and nothing is pressed on the page of a selection that does not go on.
        if ($this->board->leading_result() || $this->board->is_stopped()) {
            $card->bar = null;
            return $card;
        }
        if (!empty($card->registers)) {
            $card->bar['label'] = get_string('landing_enrolbutton', self::COMPONENT);
        }
        $way = $this->way_of_bar($card);
        $stage = $way ? $this->board->stage_of_method((int) $way->id) : null;
        if ($stage) {
            $deadline = offer::deadline($way);
            $card->bar['stage'] = $stage['name'];
            $card->bar['note'] = $deadline
                ? get_string('contest_barnote', self::COMPONENT, when::short_deadline($deadline)) : null;
        }
        return $card;
    }

    /**
     * The method the bar's button stands for.
     *
     * @param \stdClass $card The card.
     * @return \stdClass|null Null when it stands for no method, or for a choice not yet made.
     */
    private function way_of_bar(\stdClass $card): ?\stdClass {
        if ($this->registration->state !== registration::OPEN) {
            return null;
        }
        if ($this->registration->is_visitor()) {
            return $this->registration->only_way();
        }
        foreach ($card->methods as $entry) {
            if ($entry['primary'] && !$entry['ischooser']) {
                return array_column($this->registration->ways, null, 'id')[$entry['instanceid']] ?? null;
            }
        }
        return null;
    }

    /**
     * The facts, the first ones apart from the rest.
     *
     * @return array
     */
    private function facts(): array {
        $facts = $this->board->data['facts'] ?? [];
        $more = array_slice($facts, self::FACTS_SHOWN);
        return [
            'facts' => array_slice($facts, 0, self::FACTS_SHOWN),
            'hasfacts' => !empty($facts),
            'morefacts' => $more,
            'hasmorefacts' => !empty($more),
        ];
    }

    /**
     * What the staff are told of a page the activity gives nothing for. Which reason it is, the activity does not say.
     *
     * @param \core\context\course $context The course's context.
     * @return array|null The way to the course; null for anybody else.
     */
    private function nothing(\core\context\course $context): ?array {
        if ($this->board || !has_capability('moodle/course:manageactivities', $context)) {
            return null;
        }
        return ['url' => (new \core\url('/course/view.php', ['id' => $this->course->id]))->out(false)];
    }
}
