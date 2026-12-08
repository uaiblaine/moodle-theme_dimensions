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
 * Theme Dimensions - The live status of the calendar's Guide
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
use theme_dimensions\local\calendar\live;
use theme_dimensions\local\calendar\page;
use theme_dimensions\local\calendar\refusal;
use theme_dimensions\local\calendar\scope;

/**
 * What the providers report now of the sessions the Guide shows on now (docs/calendar/channels/STUDY.md, section 14),
 * asked by the Guide every minute while its tab is seen, for the items on screen whose span touches now.
 *
 * The order is a security property:
 *
 * 1. validate_parameters(), then more than live::MAX course modules refused: before anything is read.
 * 2. require_login(null, false), and the guest refused, before any lookup.
 * 3. validate_context() with the system context, as the range service: the answer spans courses.
 * 4. The Guide offered ({@see page::guide_offered()}), refused otherwise.
 * 5. The viewer's Guide scope ({@see scope::for_live()}), whose narrowing refuses as the range's does.
 * 6. Per course module ({@see live::answer()}): its course in that scope ({@see scope::guide_course()}), the module
 *    cm_info::uservisible, its module a provider. A course module failing any of them is left out of the answer, as a
 *    missing one is: the answer for a guessed id is the same whatever the reason.
 *
 * The count is the participants', the browsers', the people's or the attempts' only for a viewer who may see the
 * course's participants ({@see live::may_count()}), and the alert only for a holder of the Guide's capability in the
 * course. Nothing is written but the shared cache of providers' facts; no event is raised; the session is read-only.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_guide_live extends external_api {
    /**
     * The parameters of the function.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'A course module the Guide shows on now.'),
                'The course modules asked about, at most 50.',
                VALUE_DEFAULT,
                []
            ),
            'categoryid' => new external_value(PARAM_INT, 'The range\'s category narrowing, 0 for none.', VALUE_DEFAULT, 0),
            'recursive' => new external_value(
                PARAM_BOOL,
                'With a category: its whole subtree (true) or its direct children only.',
                VALUE_DEFAULT,
                true
            ),
            'courseid' => new external_value(PARAM_INT, 'The range\'s course narrowing, 0 for none.', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * The live status of some course modules, and the occupied rooms with no schedule.
     *
     * @param array $cmids The course modules.
     * @param int $categoryid The category narrowing.
     * @param bool $recursive Whether the category's whole subtree counts.
     * @param int $courseid The course narrowing.
     * @return array The answer, key for key {@see execute_returns()}.
     * @throws refusal For too many course modules, the guest, a Guide not offered and a narrowing the viewer may not use.
     */
    public static function execute(array $cmids = [], int $categoryid = 0, bool $recursive = true, int $courseid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmids' => $cmids,
            'categoryid' => $categoryid,
            'recursive' => $recursive,
            'courseid' => $courseid,
        ]);
        // The shape, before login: it says nothing about the site.
        if (count($params['cmids']) > live::MAX) {
            throw new refusal();
        }

        require_login(null, false);
        if (isguestuser()) {
            throw new refusal();
        }
        self::validate_context(\core\context\system::instance());
        if (!page::guide_offered()) {
            throw new refusal();
        }
        $scope = scope::for_live((int) $params['categoryid'], (bool) $params['recursive'], (int) $params['courseid']);

        return live::answer($scope, $params['cmids'], time());
    }

    /**
     * What the function returns: an allowlist, key for key. Names are PARAM_RAW, plain: PARAM_TEXT would throw for the
     * whole answer on a `<` in a name.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'items' => new external_multiple_structure(new external_single_structure([
                'cmid' => new external_value(PARAM_INT, 'The course module.'),
                'state' => new external_value(PARAM_ALPHA, 'live, idle (the provider says nothing runs) or unknown.'),
                'evidence' => new external_value(PARAM_ALPHA, 'server, presence, entries or attempts.'),
                'since' => new external_value(PARAM_INT, 'When it started running, when the provider says.', VALUE_OPTIONAL),
                'count' => new external_value(
                    PARAM_INT,
                    'Participants, browsers present, people who entered lately or attempts in progress; only for a viewer '
                        . 'who may see the course\'s participants.',
                    VALUE_OPTIONAL
                ),
                'alert' => new external_value(
                    PARAM_BOOL,
                    'Should be live and is not; only for a holder of the Guide\'s capability in the course.',
                    VALUE_OPTIONAL
                ),
            ]), 'The course modules answered, in the order asked; one the viewer may not see is absent.'),
            'unscheduled' => new external_multiple_structure(new external_single_structure([
                'cmid' => new external_value(PARAM_INT, 'The room\'s course module.'),
                'courseid' => new external_value(PARAM_INT, 'Its course.'),
                'coursename' => new external_value(PARAM_RAW, 'Its course\'s full name, plain.'),
                'name' => new external_value(PARAM_RAW, 'The room\'s name, plain.'),
                'url' => new external_value(PARAM_URL, 'The room\'s page.'),
                'since' => new external_value(PARAM_INT, 'When the first browser present arrived.'),
                'count' => new external_value(PARAM_INT, 'Browsers present; as items[].count.', VALUE_OPTIONAL),
            ]), 'Occupied Jitsi rooms with no opening and no closing, at most 50.'),
            'now' => new external_value(PARAM_INT, 'The server\'s instant of the answer.'),
        ]);
    }
}
