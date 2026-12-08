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
 * Theme Dimensions - The Guide's live evidence of a quiz: its attempts in progress
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar\live;

/**
 * A quiz is live while an attempt is in progress: core's own predicate for an unfinished attempt, `state IN
 * ('inprogress', 'overdue')` and `preview = 0` (\mod_quiz\quiz_attempt::IN_PROGRESS, OVERDUE; mod/quiz/locallib.php).
 * The count is those attempts. A quiz open with nobody in it is no failure, so it never alerts.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quiz implements provider {
    /** @var string[] The states of an attempt in progress, core's. */
    public const STATES = ['inprogress', 'overdue'];

    /**
     * The kind of evidence.
     *
     * @return string
     */
    public function evidence(): string {
        return 'attempts';
    }

    /**
     * The quiz is core's: always readable.
     *
     * @return bool
     */
    public function readable(): bool {
        return true;
    }

    /**
     * A window is not a session: an empty quiz is no failure.
     *
     * @return bool
     */
    public function alerts(): bool {
        return false;
    }

    /**
     * The quiz's own window when it is open now (0 is unbounded on either side, as core reads it), in one statement.
     *
     * @param \cm_info[] $cms The course modules.
     * @param int $now The instant.
     * @return array Cmid => [start, end].
     */
    public function spans(array $cms, int $now): array {
        global $DB;

        if (!$cms) {
            return [];
        }
        $instances = array_values(array_unique(array_map(static fn(\cm_info $cm): int => (int) $cm->instance, $cms)));
        [$insql, $params] = $DB->get_in_or_equal($instances, SQL_PARAMS_NAMED, 'quiz');
        $windows = $DB->get_records_select('quiz', "id {$insql}", $params, '', 'id, timeopen, timeclose');
        $spans = [];
        foreach ($cms as $cm) {
            $window = $windows[(int) $cm->instance] ?? null;
            if (!$window) {
                continue;
            }
            $open = (int) $window->timeopen;
            $close = (int) $window->timeclose;
            if (($open === 0 || $open <= $now) && ($close === 0 || $now < $close)) {
                $spans[(int) $cm->id] = [$open, $close];
            }
        }
        return $spans;
    }

    /**
     * One key per quiz.
     *
     * @param \cm_info $cm The course module.
     * @return array
     */
    public function keys(\cm_info $cm): ?array {
        return ['quiz_' . (int) $cm->instance => 0];
    }

    /**
     * The attempts in progress of each quiz, in one statement.
     *
     * @param array $requests Key => request.
     * @param int $now The instant.
     * @return array Key => fact.
     */
    public function read(array $requests, int $now): array {
        global $DB;

        $byinstance = [];
        foreach ($requests as $key => $request) {
            $byinstance[(int) $request['cm']->instance] = $key;
        }
        if (!$byinstance) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($byinstance), SQL_PARAMS_NAMED, 'quiz');
        [$statesql, $stateparams] = $DB->get_in_or_equal(self::STATES, SQL_PARAMS_NAMED, 'state');
        $counts = $DB->get_records_sql_menu(
            "SELECT quiz, COUNT(1)
               FROM {quiz_attempts}
              WHERE quiz {$insql} AND state {$statesql} AND preview = 0
           GROUP BY quiz",
            $params + $stateparams
        );
        $facts = [];
        foreach ($byinstance as $instance => $key) {
            $count = (int) ($counts[$instance] ?? 0);
            $facts[$key] = ['running' => $count > 0, 'count' => $count, 'since' => null];
        }
        return $facts;
    }
}
