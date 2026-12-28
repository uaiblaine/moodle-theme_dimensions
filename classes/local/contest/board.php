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
 * Theme Dimensions - What the activity says of a selection
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

/**
 * The answer of {@see \mod_noticeboard\api::page_board()} for one request, and the questions the page asks of it.
 *
 * The answer is the same for whoever may open the page, so nothing here knows who reads. What this person may do is
 * {@see registration}'s.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class board {
    /** @var int How many of the newest notices are read: the most the activity gives. The page draws fewer. */
    private const NOTICES = 20;

    /**
     * Takes the answer.
     *
     * @param array $data The answer.
     * @param int $now The present moment.
     */
    public function __construct(
        /** @var array The answer. */
        public readonly array $data,
        /** @var int The present moment. */
        public readonly int $now,
    ) {
    }

    /**
     * Asks the activity, for the current user. The caller has settled the account and passed the course's own door.
     *
     * @param int $courseid The course.
     * @return self|null Null when the activity has nothing to say to this person: the reason is not told.
     */
    public static function of(int $courseid): ?self {
        $data = \mod_noticeboard\api::page_board($courseid, self::NOTICES);
        return $data === null ? null : new self($data, \core\di::get(\core\clock::class)->time());
    }

    /**
     * Whether the selection is suspended or cancelled. Anything the theme does not know is not running either.
     *
     * @return bool
     */
    public function is_stopped(): bool {
        return $this->data['situation']['state'] !== 'running';
    }

    /**
     * Whether the selection is suspended, and may go on.
     *
     * @return bool
     */
    public function is_suspended(): bool {
        return $this->data['situation']['state'] === 'suspended';
    }

    /**
     * The stages, in the order of the schedule.
     *
     * @return array
     */
    public function stages(): array {
        return $this->data['schedule']['stages'];
    }

    /**
     * The stages people register in: those bound to an enrolment method.
     *
     * @return array
     */
    public function bound_stages(): array {
        return array_values(array_filter($this->stages(), fn(array $stage): bool => $stage['enrolid'] > 0));
    }

    /**
     * The stage bound to an enrolment method.
     *
     * @param int $enrolid The method.
     * @return array|null
     */
    public function stage_of_method(int $enrolid): ?array {
        foreach ($this->bound_stages() as $stage) {
            if ($stage['enrolid'] === $enrolid) {
                return $stage;
            }
        }
        return null;
    }

    /**
     * Whether a stage has ended. The activity does not say it of one whose method is switched off, whose dates still tell.
     *
     * @param array $stage The stage.
     * @return bool
     */
    public function has_ended(array $stage): bool {
        return $stage['moment'] === 'over'
            || ($stage['moment'] === 'paused' && $stage['timeend'] > 0 && $stage['timeend'] < $this->now);
    }

    /**
     * The newest live result published today, by the site's calendar.
     *
     * @return array|null
     */
    public function result_of_today(): ?array {
        // The newest is the first.
        foreach ($this->data['notices'] as $notice) {
            if (
                $notice['kind'] === 'result' && $notice['withdrawn'] === null
                    && when::is_same_day($notice['published']['time'], $this->now)
            ) {
                return $notice;
            }
        }
        return null;
    }

    /**
     * The result that leads the page: today's, unless somebody may still be registering, whose deadline comes first.
     *
     * @return array|null
     */
    public function leading_result(): ?array {
        $isregistering = array_filter($this->bound_stages(), fn(array $stage): bool => $stage['moment'] === 'open');
        return $this->is_stopped() || $isregistering ? null : $this->result_of_today();
    }
}
