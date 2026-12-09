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
 * Theme Dimensions - The trails of a month, or of up to three months, for the calendar's Trilhas view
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
use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\trails;
use theme_dimensions\local\calendar\window;

/**
 * The calendar's trails over one month, or up to {@see trails::MONTHS} months in a row, in one answer.
 *
 * The order of the checks is {@see get_calendar_range}'s:
 *
 * 1. validate_parameters();
 * 2. the shape of the request, which says nothing about the site: a real month, YYYY-MM, of the years the page reads
 *    (1900 to 2999), a count of months from 1 to {@see trails::MONTHS}, and not a trail and a program together (a row
 *    is one or the other);
 * 3. require_login(), then the guest account refused with the same refusal as every other miss;
 * 4. validate_context() with the SYSTEM context: the answer spans the viewer's trails, so there is no one course to
 *    validate, and a course's would run require_login() against it, which throws for anybody not enrolled;
 * 5. the trails view switched off by the site: the same refusal;
 * 6. the viewer's calendar type (Gregorian only), the months in the viewer's timezone, the category narrowing
 *    ({@see scope::for_viewer()}, which refuses a category the viewer may not narrow to), then {@see trails::answer()},
 *    which decides every trail and step for this account.
 *
 * A trail id the viewer may not discover is no refusal: the answer names nothing of it, as for one that does not exist.
 * A program id that is not an allocation of the viewer's is the same: the programs are the viewer's own, an id of
 * another account's answers exactly as one that does not exist, and no user id is posted.
 * A read raises no event; the session is read-only.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_calendar_trails extends external_api {
    /**
     * The parameters of the function.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'month' => new external_value(PARAM_RAW, 'The month, YYYY-MM, in the viewer\'s timezone.'),
            'trail' => new external_value(PARAM_INT, 'One trail course to keep, 0 for every trail.', VALUE_DEFAULT, 0),
            'mine' => new external_value(PARAM_BOOL, 'Only the trails the viewer is enrolled in.', VALUE_DEFAULT, false),
            'categoryid' => new external_value(PARAM_INT, 'Narrow to a category, 0 for none.', VALUE_DEFAULT, 0),
            'recursive' => new external_value(
                PARAM_BOOL,
                'With a category: its whole subtree (true) or its direct children only, as core.',
                VALUE_DEFAULT,
                true
            ),
            'months' => new external_value(
                PARAM_INT,
                'How many months from the month: 1 to 3.',
                VALUE_DEFAULT,
                1
            ),
            'program' => new external_value(
                PARAM_INT,
                'One program of the viewer\'s own to keep, 0 for every program. Not with a trail.',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * The trails of a month, or of up to three months in a row.
     *
     * @param string $month The month.
     * @param int $trail One trail to keep, 0 for every trail.
     * @param bool $mine Whether only the viewer's own trails are kept.
     * @param int $categoryid The category narrowing.
     * @param bool $recursive Whether the category's whole subtree counts.
     * @param int $months How many months from the month, 1 to trails::MONTHS.
     * @param int $program One program to keep, 0 for every program; not together with a trail.
     * @return array The answer of trails::answer().
     * @throws refusal On every miss, the same for each.
     */
    public static function execute(
        string $month,
        int $trail = 0,
        bool $mine = false,
        int $categoryid = 0,
        bool $recursive = true,
        int $months = 1,
        int $program = 0
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'month' => $month,
            'trail' => $trail,
            'mine' => $mine,
            'categoryid' => $categoryid,
            'recursive' => $recursive,
            'months' => $months,
            'program' => $program,
        ]);

        // The shape, before login: it says nothing about the site.
        if (
            !preg_match('/^(\d{4})-(\d{2})$/D', $params['month'], $parts)
            || (int) $parts[2] < 1 || (int) $parts[2] > 12
            || (int) $parts[1] < 1900 || (int) $parts[1] > 2999
            || $params['months'] < 1 || $params['months'] > trails::MONTHS
            || ($params['trail'] !== 0 && $params['program'] !== 0)
        ) {
            throw new refusal();
        }

        require_login(null, false);
        if (isguestuser()) {
            throw new refusal();
        }
        self::validate_context(\core\context\system::instance());
        // The switch the page honours is honoured here too: a switched-off view answers nobody, as for any other miss.
        if (!page::trails_enabled()) {
            throw new refusal();
        }

        window::require_gregorian();
        $scope = scope::for_viewer($params['categoryid'], $params['recursive']);

        return trails::answer(
            trails::month_window($params['month'], $params['months']),
            $scope,
            $params['trail'],
            $params['mine'],
            time(),
            trails::MAX_PAGES,
            $params['program']
        );
    }

    /**
     * What the function returns: an allowlist, key for key.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'from' => new external_value(PARAM_ALPHANUMEXT, 'The first month\'s first day.'),
            'to' => new external_value(PARAM_ALPHANUMEXT, 'The last month\'s last day.'),
            'truncated' => new external_value(PARAM_BOOL, 'Whether trail courses were left out past the cap.'),
            'options' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'A trail course or a program the viewer may discover.'),
                'kind' => new external_value(PARAM_ALPHA, 'trail or program: the picker\'s two groups.'),
                'key' => new external_value(PARAM_ALPHANUM, 'The row\'s key, as the rows carry it: t<course id> or p<program id>.'),
                'name' => new external_value(PARAM_RAW, 'Its name, plain spelling.'),
            ]), 'Every trail and program the "Trilha ou programa" choice offers, whatever its period.'),
            'trails' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'The trail course, or the program.'),
                'kind' => new external_value(PARAM_ALPHA, 'trail or program. Ids of two kinds may be equal: key them by the key.'),
                'key' => new external_value(PARAM_ALPHANUM, 'Unique in the answer: t<course id> or p<program id>.'),
                'name' => new external_value(PARAM_RAW, 'Its name, plain spelling.'),
                'url' => new external_value(PARAM_URL, 'Its landing page, or the program\'s own page.'),
                'categoryid' => new external_value(
                    PARAM_INT,
                    'Its category, 0 when the viewer may not be told or a system program.'
                ),
                'enrolled' => new external_value(
                    PARAM_BOOL,
                    'Whether the viewer is actively enrolled (always, for a program): the steps carry states.'
                ),
                'done' => new external_value(PARAM_INT, 'How many steps the viewer has done, 0 when not enrolled.'),
                'first' => new external_value(PARAM_INT, 'The period\'s first start, 0 for none.'),
                'last' => new external_value(PARAM_INT, 'The period\'s last end, 0 for an open period.'),
                'status' => new external_value(
                    PARAM_ALPHA,
                    'A program\'s state: completed, future, failed, overdue or open; empty for a trail.'
                ),
                'due' => new external_value(PARAM_INT, 'A program\'s due date, 0 for none and for a trail.'),
                'completed' => new external_value(PARAM_INT, 'When the program was completed, 0 otherwise and for a trail.'),
                'stepstruncated' => new external_value(PARAM_BOOL, 'Whether steps of a program were left out past its cap.'),
                'groups' => new external_multiple_structure(new external_single_structure([
                    'key' => new external_value(PARAM_ALPHANUM, 'The set: g<item id>, unique in the program.'),
                    'label' => new external_value(PARAM_RAW, 'The set\'s name, the path from the top for a nested one; plain.'),
                    'rule' => new external_value(
                        PARAM_RAW,
                        'Its completion rule in words, plain; empty where a child is withheld.'
                    ),
                    'depth' => new external_value(PARAM_INT, 'How many sets deep, from 1.'),
                ]), 'The headings of a program\'s steps, in the order of their first step; none for a trail.'),
                'steps' => new external_multiple_structure(new external_single_structure([
                    'key' => new external_value(PARAM_ALPHANUM, 'Unique in the answer: m<activity id> or i<program item id>.'),
                    'type' => new external_value(PARAM_ALPHA, 'course, attendance or credits.'),
                    'cmid' => new external_value(PARAM_INT, 'A trail step\'s activity, 0 for a program\'s.'),
                    'position' => new external_value(PARAM_INT, 'Its place among the steps drawn, from 1.'),
                    'name' => new external_value(PARAM_RAW, 'The step\'s name, plain spelling.'),
                    'courseid' => new external_value(PARAM_INT, 'The referenced course, 0 for a step with none.'),
                    'coursename' => new external_value(
                        PARAM_RAW,
                        'Its full name, plain spelling; empty for a step with no course.'
                    ),
                    'categoryid' => new external_value(PARAM_INT, 'Its category, 0 when the viewer may not be told.'),
                    'start' => new external_value(PARAM_INT, 'When the step opens, 0 when unset.'),
                    'end' => new external_value(PARAM_INT, 'When it closes, 0 for an open window.'),
                    'expected' => new external_value(PARAM_BOOL, 'Whether the end is the activity\'s expected date.'),
                    'state' => new external_value(
                        PARAM_ALPHA,
                        'done, notrequired, closed, locked, late, current or upcoming; empty when not enrolled.'
                    ),
                    'reason' => new external_value(
                        PARAM_RAW,
                        'Why a locked step is: core\'s text of a trail\'s, the program\'s own sentence; plain, else empty.'
                    ),
                    'completed' => new external_value(PARAM_INT, 'When it was recorded done, 0 otherwise.'),
                    'pending' => new external_value(
                        PARAM_INT,
                        'A program step\'s completion recorded to take effect later, else 0.'
                    ),
                    'url' => new external_value(PARAM_URL, 'The referenced course\'s page; empty for a step with no course.'),
                    'image' => new external_value(
                        PARAM_RAW,
                        'Its card image: a URL, or a data URI for a course with none of its own; empty when the card view '
                            . 'draws no image (Boost Union\'s setting) or the step has no course.'
                    ),
                    'next' => new external_value(PARAM_BOOL, 'Whether it is the learner\'s next step.'),
                    'group' => new external_value(PARAM_ALPHANUM, 'The key of the set heading it sits under, empty for none.'),
                    'after' => new external_value(
                        PARAM_ALPHANUM,
                        'The key of the step drawn directly above that it waits on: the connector.'
                    ),
                    'waits' => new external_value(PARAM_ALPHA, 'A dependency a line cannot draw: step or set; empty for none.'),
                    'waitsname' => new external_value(PARAM_RAW, 'The set it waits on, plain; empty when none or withheld.'),
                ])),
            ])),
            'categories' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'The category id.'),
                'name' => new external_value(PARAM_RAW, 'The name, plain spelling.'),
                'bg' => new external_value(PARAM_RAW, 'The branding background, #rrggbb.'),
                'ink' => new external_value(PARAM_RAW, 'The branding ink, #rrggbb, always beside its background.'),
            ])),
        ]);
    }
}
