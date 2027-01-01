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

namespace theme_dimensions\local;

/**
 * The works of a Workshop activity a teacher has already looked at, so that the list of the ones to review comes to an end.
 *
 * It is one user preference per activity, `theme_dimensions_workshopreview_<courseid>_<cmid>`, and holds no grade: the six
 * characters {@see workshop_signs::works()} makes of what each review looked at, one after the other. A work whose
 * assessments change no longer matches what was kept and is on the list again. It is kept until the activity or the course
 * is deleted ({@see self::activity_deleted()}, {@see self::course_emptied()}), with the account, and with the theme.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class workshop_review {
    /** @var string The preference's name before the ids. */
    public const PREFIX = 'theme_dimensions_workshopreview_';

    /** @var string The names of every activity's preference, as core's declaration of a preference by pattern reads it. */
    public const PATTERN = '/^theme_dimensions_workshopreview_\d+_\d+$/';

    /** @var int How many characters stand for one review. */
    private const LENGTH = 6;

    /** @var int The most reviews kept, the newest ones: core keeps a preference in 1333 characters. */
    public const MAX = 222;

    /**
     * Whether the reader may keep what they reviewed: while the grades are calculated, who reads every assessment.
     *
     * A role outlives the enrolment that gave it, so the way into the course is asked too; and a session borrowed with
     * "Log in as" leaves the other person's list alone.
     *
     * @param workshop_staff $staff What the reader has in front of them.
     * @return bool
     */
    public static function allowed(workshop_staff $staff): bool {
        $workshop = $staff->workshop;
        return workshop::enabled()
            && (int) $workshop->phase === \workshop::PHASE_EVALUATION
            && !$staff->outside
            && has_capability('mod/workshop:viewallassessments', $workshop->context)
            && coursestaff::enters($workshop->course)
            && !\core\session\manager::is_loggedinas();
    }

    /**
     * What the reader has reviewed in an activity.
     *
     * @param \workshop $workshop The activity.
     * @return array The `facts` of each review, the oldest first.
     */
    public static function read(\workshop $workshop): array {
        $stored = (string) get_user_preferences(self::name($workshop), '');
        return preg_match('/\A(?:[\w-]{' . self::LENGTH . '})+\z/', $stored) ? str_split($stored, self::LENGTH) : [];
    }

    /**
     * Keep or forget that the reader reviewed a work.
     *
     * @param workshop_signs $signs The works in front of the reader.
     * @param int $workid The work.
     * @param string $facts What the reader had in front of them: a work that changed meanwhile was not reviewed.
     * @param bool $reviewed Whether it was reviewed.
     * @return bool False, with nothing written, when the work is not the reader's to review or is no longer what they saw.
     */
    public static function record(workshop_signs $signs, int $workid, string $facts, bool $reviewed): bool {
        $work = self::allowed($signs->staff) ? ($signs->works()[$workid] ?? null) : null;
        if (!$work || $work->facts !== $facts) {
            return false;
        }
        $kept = array_diff(self::read($signs->staff->workshop), [$facts]);
        if ($reviewed) {
            $kept[] = $facts;
        }
        $name = self::name($signs->staff->workshop);
        if ($kept) {
            set_user_preference($name, implode('', array_slice($kept, -self::MAX)));
        } else {
            unset_user_preference($name);
        }
        return true;
    }

    /**
     * Whether core's preference services may write this preference: never, {@see self::record()} does.
     *
     * @param \stdClass $user The user whose preference would be written.
     * @param string $name The preference's name.
     * @return bool False.
     */
    public static function preference_editable(\stdClass $user, string $name): bool {
        return false;
    }

    /**
     * Forget every teacher's reviews of a deleted activity.
     *
     * @param \core\event\course_module_deleted $event The event.
     */
    public static function activity_deleted(\core\event\course_module_deleted $event): void {
        global $DB;
        if (($event->other['modulename'] ?? '') === 'workshop') {
            $DB->delete_records('user_preferences', ['name' => self::PREFIX . $event->courseid . '_' . $event->objectid]);
        }
    }

    /**
     * Forget every teacher's reviews of the activities of a course that was emptied, by its deletion or by a restore over it:
     * core deletes those activities without an event of their own.
     *
     * @param \core\event\course_content_deleted $event The event.
     */
    public static function course_emptied(\core\event\course_content_deleted $event): void {
        self::delete(self::PREFIX . $event->objectid . '_');
    }

    /**
     * Forget every review: the theme's uninstall.
     */
    public static function delete_all(): void {
        self::delete(self::PREFIX);
    }

    /**
     * One person's reviews as stored, for the privacy export.
     *
     * @param int $userid The person.
     * @return array The stored values by the preference's name.
     */
    public static function stored_for_user(int $userid): array {
        global $DB;
        return $DB->get_records_select_menu(
            'user_preferences',
            'userid = :userid AND ' . $DB->sql_like('name', ':name', true, false),
            ['userid' => $userid, 'name' => $DB->sql_like_escape(self::PREFIX) . '%'],
            'name',
            'name, value'
        );
    }

    /**
     * The preference's name for an activity.
     *
     * @param \workshop $workshop The activity.
     * @return string
     */
    private static function name(\workshop $workshop): string {
        return self::PREFIX . $workshop->course->id . '_' . $workshop->cm->id;
    }

    /**
     * Delete the preferences whose name starts with some characters.
     *
     * @param string $start The characters.
     */
    private static function delete(string $start): void {
        global $DB;
        $DB->delete_records_select(
            'user_preferences',
            $DB->sql_like('name', ':name', true, false),
            ['name' => $DB->sql_like_escape($start) . '%']
        );
    }
}
