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
 * Theme Dimensions - What a provider of the Guide's live status answers
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar\live;

/**
 * One provider of live evidence (docs/calendar/channels/STUDY.md, section 14.2): where its schedule is, how its facts
 * are keyed in the shared cache, and how a batch of them is read.
 *
 * A fact is ['running' => ?bool, 'count' => ?int, 'since' => ?int]: running true is evidence that something runs, false
 * evidence that nothing does, null no evidence either way; count and since are null when the provider does not say.
 * An adapter never decides who may see a fact: {@see \theme_dimensions\local\calendar\live} does, per request.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface provider {
    /**
     * The kind of evidence: server, presence, entries or attempts.
     *
     * @return string
     */
    public function evidence(): string;

    /**
     * Whether the provider can be read on this site (its tables exist).
     *
     * @return bool
     */
    public function readable(): bool;

    /**
     * Whether "running: false" inside a session's span is a failure to report ("should be live and is not"). A window
     * left open for learners (a quiz) is not a session: nobody in it is no failure.
     *
     * @return bool
     */
    public function alerts(): bool;

    /**
     * The scheduled span touching now of each course module, read from the server's own data: the client never posts one.
     *
     * @param \cm_info[] $cms The course modules of this provider, keyed by id.
     * @param int $now The instant.
     * @return array Cmid => [start, end] (end 0 for no known end); a course module with no span touching now is absent.
     */
    public function spans(array $cms, int $now): array;

    /**
     * The cache keys of one course module's facts, each with the group it is about.
     *
     * @param \cm_info $cm The course module.
     * @return array|null Key => group id; null when the provider cannot answer for it (too many groups, or no meeting the
     *     viewer may join), which the live answer reads as unknown. Never empty.
     */
    public function keys(\cm_info $cm): ?array;

    /**
     * Read some facts from the provider, in as few statements or calls as it allows.
     *
     * @param array $requests Key => ['cm' => cm_info, 'group' => int, 'start' => int (the span's start)].
     * @param int $now The instant.
     * @return array Key => fact; a key left out reads as no evidence and is not kept, so the next read asks for it again.
     */
    public function read(array $requests, int $now): array;
}
