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
 * Theme Dimensions - The access data of one room of the calendar's Guide
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use theme_dimensions\local\calendar\page;
use theme_dimensions\local\calendar\refusal;
use theme_dimensions\local\calendar\rooms;
use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\plaintext;

/**
 * What the Guide's popover says of a room (docs/calendar/channels/STUDY.md, section 13.2): its provider, when it opens
 * and closes, the course's contacts and the way in, the activity's own page. One course module per call, asked when a
 * reader rests on a room's mark; the answer is kept by the client for the page's life.
 *
 * The order is a security property, the live service's ({@see get_guide_live}):
 *
 * 1. validate_parameters().
 * 2. require_login(null, false), and the guest refused, before any lookup.
 * 3. validate_context() with the system context, never the module's: that one runs core's require_login() for the
 *    course, which lets an outsider in as a guest where the course takes guests without a password (and lets an enrol
 *    plugin's automatic enrolment write rows), so the answer would reach a reader the Guide never shows the room to.
 * 4. The Guide offered ({@see page::guide_offered()}): the popover is the Guide's alone.
 * 5. The course module, not being deleted, and its module in the room allowlist ({@see rooms::readable()}).
 * 6. Its course in the viewer's Guide scope ({@see scope::for_live()}, {@see scope::guide_course()}), the predicate the
 *    live service judges a course by.
 * 7. cm_info::uservisible in that course, refused otherwise (core's own reading of "this reader sees this activity").
 * 8. Then, and only then, the answer.
 *
 * Every miss is the calendar's one {@see refusal}, the same class and message, so a guessed cmid cannot tell a missing
 * module from a hidden one or from a module of another kind. The answer is an allowlist: the instance's two time columns
 * are the only ones read from its table ({@see rooms::windows()}), so a room's secrets (BigBlueButton's passwords,
 * Jitsi's tokens) are never selected. Nothing is written and no event is raised; the session is read-only.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_guide_room extends external_api {
    /**
     * The parameters of the function.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The room\'s course module.'),
        ]);
    }

    /**
     * The access data of one room the reader sees.
     *
     * @param int $cmid The course module.
     * @return array The answer, key for key {@see execute_returns()}.
     * @throws refusal On every miss, the same for each.
     */
    public static function execute(int $cmid): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid]);

        require_login(null, false);
        if (isguestuser()) {
            throw new refusal();
        }
        self::validate_context(\core\context\system::instance());
        if (!page::guide_offered()) {
            throw new refusal();
        }
        $cmid = (int) $params['cmid'];
        $module = $DB->get_record_sql(
            "SELECT cm.course, m.name
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.id = :cmid AND cm.deletioninprogress = 0",
            ['cmid' => $cmid]
        );
        if (!$module || !rooms::readable((string) $module->name)) {
            throw new refusal();
        }
        $memo = [];
        $course = scope::for_live()->guide_course((int) $module->course, $memo);
        if (!$course) {
            throw new refusal();
        }
        $cm = get_fast_modinfo($course)->cms[$cmid] ?? null;
        if (!$cm || !$cm->uservisible) {
            throw new refusal();
        }
        $modname = (string) $cm->modname;
        $windows = rooms::windows($modname, [(int) $cm->instance]);
        if (!isset($windows[(int) $cm->instance])) {
            throw new refusal();
        }
        [$opening, $closing] = $windows[(int) $cm->instance];

        return [
            'provider' => get_string('modulename', $modname),
            'openingtime' => $opening,
            'closingtime' => $closing,
            'contacts' => self::contacts($course),
            'url' => (new \core\url('/mod/' . $modname . '/view.php', ['id' => $cm->id]))->out(false),
        ];
    }

    /**
     * The course's contacts as core's course listing names them ({@see \core_course_list_element::get_course_contacts()}:
     * the roles of $CFG->coursecontact, the full name under moodle/site:viewfullnames, duplicates as the site says), in the
     * plain spelling the client draws as text.
     *
     * @param \stdClass $course The course.
     * @return array[] Each ['fullname' => plain, 'rolename' => plain].
     */
    private static function contacts(\stdClass $course): array {
        $contacts = [];
        $striptags = \core\di::get(\core\formatting::class)->get_striptags();
        foreach ((new \core_course_list_element($course))->get_course_contacts() as $contact) {
            $rolename = (string) $contact['rolename'];
            $contacts[] = [
                'fullname' => (string) $contact['username'],
                /* Core's role name is format_string()'s escaped spelling: React escapes it again, so it travels decoded.
                   With formatstringstriptags off that spelling is HTML, and plaintext takes its tags out too. */
                'rolename' => $striptags
                    ? html_entity_decode($rolename, ENT_QUOTES | ENT_HTML5, 'UTF-8')
                    : plaintext::from_formatted($rolename),
            ];
        }
        return $contacts;
    }

    /**
     * What the function returns: an allowlist, key for key. Names are PARAM_RAW: PARAM_TEXT would throw for the whole
     * answer on a `<` in a name.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'provider' => new external_value(PARAM_TEXT, 'The module\'s name, as core names it.'),
            'openingtime' => new external_value(PARAM_INT, 'When the room opens, 0 when unset.'),
            'closingtime' => new external_value(PARAM_INT, 'When the room closes, 0 when unset.'),
            'contacts' => new external_multiple_structure(
                new external_single_structure([
                    'fullname' => new external_value(PARAM_RAW, 'The contact\'s full name, plain.'),
                    'rolename' => new external_value(PARAM_RAW, 'The contact\'s role in the course, plain.'),
                ]),
                'The course\'s contacts.'
            ),
            'url' => new external_value(PARAM_URL, 'The way in: the activity\'s own page.'),
        ]);
    }
}
