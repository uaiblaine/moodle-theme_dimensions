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
 * The event types: what the reader will do at an event (join a videoconference, sit an assessment, mark attendance, or
 * something else with a time), read from the module the event belongs to. The server's twin is local\calendar\kinds:
 * the two maps are one map, pinned equal by tests/local/calendar/kinds_test.php, so the type a dot is coloured by is the
 * type the server filtered by.
 *
 * @module     theme_dimensions/calendar/kinds
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {Strings} from './strings';

/** The four types, in the order the filter and the legend draw them (kinds::ALL). */
export const KINDS = ['videoconference', 'assessment', 'presence', 'other'] as const;

/** One type. */
export type Kind = typeof KINDS[number];

/** The modules with a type of their own (kinds::MODULES); every other module is 'other'. */
export const MODULES: Record<string, Kind> = {
    bigbluebuttonbn: 'videoconference',
    googlemeet: 'videoconference',
    zoom: 'videoconference',
    jitsi: 'videoconference',
    quiz: 'assessment',
    assign: 'assessment',
    attendance: 'presence',
};

/**
 * The type of an item, as kinds::of() reads it.
 *
 * @param {object} item The item: its module is read.
 * @returns {string} One of KINDS.
 */
export const kindOf = (item: {modulename: string}): Kind =>
    (Object.prototype.hasOwnProperty.call(MODULES, item.modulename) ? MODULES[item.modulename] : 'other');

/**
 * The name of a type: a literal string per type, never a composed id.
 *
 * @param {object} strings The page's strings.
 * @param {string} kind The type.
 * @returns {string} The name.
 */
export const kindLabel = (strings: Strings, kind: Kind): string => {
    switch (kind) {
        case 'videoconference':
            return strings.calendar_kind_videoconference;
        case 'assessment':
            return strings.calendar_kind_assessment;
        case 'presence':
            return strings.calendar_kind_presence;
        default:
            return strings.calendar_kind_other;
    }
};
