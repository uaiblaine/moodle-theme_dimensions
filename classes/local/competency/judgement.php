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
 * Theme Dimensions - Which piece of evidence set a learner's rating, and what came after it
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\competency;

use core_competency\evidence;

/**
 * Reads a learner's rating of a competency in the evidence core lists for it.
 *
 * Core stores the rating without who gave it or when; only its evidence says. The pieces given here are the ones core
 * lists to the reader, so a piece that is not listed (deleted, or of another course) leaves the rating without an author:
 * {@see setter()} answers null and nothing is claimed.
 *
 * The order is that of `core_competency\api::add_evidence()`: by time, then by id, since an activity's completion and the
 * rule it meets are stored in one second. Core's own list of a course breaks that tie the other way round.
 *
 * The rule, from the newest piece to the oldest, for the rating in force:
 *
 * - an override to it set it: what was completed later changed nothing;
 * - a completion that gives it may have set it, and of several the oldest did, since core completes only what has no rating;
 * - an override to another rating, or to none, ends the search: such a completion after it set the rating, and without one
 *   what did is not listed;
 * - but in a plan, an override of a course ends nothing when no completion followed: a course need not push its ratings to
 *   the plans.
 *
 * What is new since a rating was stored in a later second ({@see since()}): what the same second holds came with it, as what
 * a plugin stores when it hears of the rating, and nobody has to look at it again.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class judgement {
    /** @var string Somebody rated it. */
    public const HAND = 'hand';

    /** @var string An activity was completed. */
    public const ACTIVITY = 'activity';

    /** @var string A course was completed. */
    public const COURSE = 'course';

    /** @var string The competency's rule was met. */
    public const RULE = 'rule';

    /** @var string The rating came with a restored course. */
    public const RESTORED = 'restored';

    /** @var string Something else, a plugin for one. */
    public const OTHER = 'other';

    /** @var array Core's own descriptions of a piece that carries a rating => what it is. */
    private const KINDS = [
        'evidence_manualoverride' => self::HAND,
        'evidence_manualoverrideincourse' => self::HAND,
        'evidence_manualoverrideinplan' => self::HAND,
        'evidence_coursemodulecompleted' => self::ACTIVITY,
        'evidence_coursecompleted' => self::COURSE,
        'evidence_competencyrule' => self::RULE,
        'evidence_courserestored' => self::RESTORED,
    ];

    /**
     * The pieces, the newest first.
     *
     * @param array $pieces Objects with id and timecreated.
     * @return array The same, as a list.
     */
    public static function newest_first(array $pieces): array {
        usort($pieces, static fn(\stdClass $a, \stdClass $b): int =>
            [(int) $b->timecreated, (int) $b->id] <=> [(int) $a->timecreated, (int) $a->id]);

        return $pieces;
    }

    /**
     * Which piece set the rating in force.
     *
     * @param int|null $grade The rating, or null for none.
     * @param array $pieces The pieces, the newest first: action, grade and incourse (whether the piece belongs to a
     *     course while the rating is the plan's).
     * @return int|null Its place in the list, or null where none of them is known to have.
     */
    public static function setter(?int $grade, array $pieces): ?int {
        if ($grade === null) {
            return null;
        }
        $completion = null;
        foreach (array_values($pieces) as $place => $piece) {
            $given = $piece->grade === null ? null : (int) $piece->grade;
            if ((int) $piece->action === evidence::ACTION_COMPLETE && $given === $grade) {
                $completion = $place;
            }
            if ((int) $piece->action !== evidence::ACTION_OVERRIDE) {
                continue;
            }
            if ($given === $grade) {
                return $place;
            }
            if ($completion !== null || !$piece->incourse) {
                return $completion;
            }
        }

        return $completion;
    }

    /**
     * How many of the pieces are newer than the one that set the rating.
     *
     * @param array $pieces The pieces, the newest first: timecreated.
     * @param int $setter The place of the one that set the rating.
     * @return int
     */
    public static function since(array $pieces, int $setter): int {
        $time = (int) $pieces[$setter]->timecreated;

        return count(array_filter($pieces, static fn(\stdClass $piece): bool => (int) $piece->timecreated > $time));
    }

    /**
     * What a piece is, by core's own description of it.
     *
     * A course restored is an override with an author, who rated nobody; a rating a plugin stores under words of its own
     * is by hand when it has an author.
     *
     * @param \stdClass $piece The piece: action, actionuserid, desccomponent, descidentifier.
     * @return string One of the constants.
     */
    public static function kind(\stdClass $piece): string {
        $known = $piece->desccomponent === 'core_competency' ? self::KINDS[$piece->descidentifier] ?? null : null;
        if ($known !== null) {
            return $known;
        }

        return (int) $piece->action === evidence::ACTION_OVERRIDE && !empty($piece->actionuserid) ? self::HAND : self::OTHER;
    }
}
