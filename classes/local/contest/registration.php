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
 * Theme Dimensions - What the card of a selection says of registering
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

use local_unlistedcourses\access;
use theme_dimensions\local\landing\method;
use theme_dimensions\local\landing\offer;
use theme_dimensions\local\landing\resolution;

/**
 * Where the board, the same for everybody, meets what this person can do.
 *
 * The banner may say that registration is open while this account may not register, and a method bound to no stage may be open
 * on a board that never heard of it. So the card is decided here, in one place, and by no template. Without an answer of its
 * own it says what the theme says on any course.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registration {
    /** @var string Component name, for strings. */
    private const COMPONENT = 'theme_dimensions';

    /** @var string The person's own row speaks, or the theme's own reason. */
    public const THEME = 'theme';

    /** @var string The selection is suspended or cancelled. */
    public const STOPPED = 'stopped';

    /** @var string This person may register now, or may once they log in. */
    public const OPEN = 'open';

    /** @var string Registration is still to open. */
    public const SOON = 'soon';

    /** @var string Registration is over. */
    public const OVER = 'over';

    /** @var string One of the constants of this class. */
    public readonly string $state;

    /** @var \stdClass[] The enrolment methods this person may register by now. */
    public readonly array $ways;

    /**
     * Decides.
     *
     * @param board $board What the activity says.
     * @param resolution $resolution What the person's rows and the enrolment methods say.
     * @param array $widgets What the methods the theme has no card for draw, by instance; one that is missing draws nothing.
     */
    public function __construct(
        /** @var board What the activity says. */
        private readonly board $board,
        /** @var resolution What the person's rows and the enrolment methods say. */
        private readonly resolution $resolution,
        array $widgets,
    ) {
        $this->ways = $this->is_visitor() ? $resolution->openways : array_values(array_map(
            fn(method $method): \stdClass => $method->instance,
            array_filter($resolution->methods, fn(method $method): bool => match ($method->type) {
                method::TYPE_GUEST => false,
                method::TYPE_FALLBACK => !empty($widgets[$method->instance->id]),
                default => true,
            })
        ));
        $this->state = $this->decide();
    }

    /**
     * The first line of the table that holds.
     *
     * @return string One of the constants of this class.
     */
    private function decide(): string {
        if ($this->is_known()) {
            return self::THEME;
        }
        if ($this->board->is_stopped()) {
            return self::STOPPED;
        }
        if ($this->ways) {
            return self::OPEN;
        }
        $stages = $this->board->bound_stages();
        $moments = array_column($stages, 'moment');
        if (in_array('coming', $moments, true) && !in_array('open', $moments, true)) {
            return self::SOON;
        }
        $ended = array_filter($stages, $this->board->has_ended(...));
        return $stages && count($ended) === count($stages) ? self::OVER : self::THEME;
    }

    /**
     * Whether the person has a row of their own in the course, of which the theme already speaks.
     *
     * @return bool
     */
    private function is_known(): bool {
        return in_array($this->resolution->state, [
            resolution::STATE_ENROLLED, resolution::STATE_PENDING, resolution::STATE_SCHEDULED,
        ], true) || $this->resolution->relationship !== access::RELATIONSHIP_NONE;
    }

    /**
     * Whether nobody, or the guest account, is reading.
     *
     * @return bool
     */
    public function is_visitor(): bool {
        return $this->resolution->state === resolution::STATE_VISITOR;
    }

    /**
     * What the enrolment area is drawn from: a visitor is not asked to log in to register where nobody registers.
     *
     * @return resolution
     */
    public function resolution(): resolution {
        return $this->is_visitor() && in_array($this->state, [self::SOON, self::OVER], true)
            ? $this->resolution->without_login() : $this->resolution;
    }

    /**
     * The only method this person may register by, whose deadline the card says in its own words.
     *
     * @return \stdClass|null Null when there are several, each with its own deadline, or none.
     */
    public function only_way(): ?\stdClass {
        return count($this->ways) === 1 ? $this->ways[0] : null;
    }

    /**
     * What the card says, in the plain spelling: the template escapes once.
     *
     * @return array|null The label with its tone, the text and the button; null where the theme speaks.
     */
    public function export(): ?array {
        $notice = $this->board->data['situation']['notice'];
        $said = match ($this->state) {
            self::THEME => null,
            self::STOPPED => [
                'label' => $this->board->is_suspended()
                    ? get_string('contest_registration_suspended', self::COMPONENT)
                    : get_string('contest_registration_cancelled', self::COMPONENT),
                'tone' => 'pending',
                'text' => $notice['name'] ?? ($this->board->is_suspended()
                    ? get_string('contest_registration_suspendedtext', self::COMPONENT)
                    : get_string('contest_registration_cancelledtext', self::COMPONENT)),
                'button' => $notice
                    ? ['label' => get_string('contest_readnotice', self::COMPONENT), 'url' => $notice['url']] : null,
            ],
            self::OPEN => [
                'label' => get_string('contest_registration_open', self::COMPONENT),
                'tone' => 'open',
                'text' => $this->open_text(),
            ],
            self::SOON => [
                'label' => get_string('contest_registration_soon', self::COMPONENT),
                'tone' => 'scheduled',
                'text' => get_string('contest_registration_opens', self::COMPONENT, when::opening($this->opens())),
            ],
            self::OVER => [
                'label' => get_string('contest_registration_over', self::COMPONENT),
                'tone' => 'neutral',
                'text' => get_string('contest_registration_ended', self::COMPONENT, when::closing(max(array_column(
                    $this->board->bound_stages(),
                    'timeend'
                )))),
            ],
        };
        return $said === null ? null : $said + ['button' => null];
    }

    /**
     * When the first of the stages to come opens.
     *
     * @return int
     */
    private function opens(): int {
        $coming = array_filter($this->board->bound_stages(), fn(array $stage): bool => $stage['moment'] === 'coming');
        return min(array_column($coming, 'timestart'));
    }

    /**
     * Until when, where one method says it for all, and what a visitor does first.
     *
     * @return string|null
     */
    private function open_text(): ?string {
        $way = $this->only_way();
        $deadline = $way ? offer::deadline($way) : null;
        $text = array_filter([
            $deadline ? get_string('contest_untilsentence', self::COMPONENT, when::moment($deadline)) : null,
            $this->is_visitor() ? get_string('contest_registration_visitor', self::COMPONENT) : null,
        ]);
        return $text ? implode(' ', $text) : null;
    }

    /**
     * The words by which a visitor logs in and comes back here. A visitor always has them.
     *
     * @return string|null Null for an account.
     */
    public function login_label(): ?string {
        return !$this->is_visitor() ? null : match ($this->state) {
            self::SOON => get_string('contest_login', self::COMPONENT),
            self::OPEN => get_string('contest_login_registered', self::COMPONENT),
            default => get_string('contest_login_candidate', self::COMPONENT),
        };
    }
}
