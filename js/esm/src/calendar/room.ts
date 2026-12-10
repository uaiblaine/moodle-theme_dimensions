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
 * A room's access data for the Guide, read on intent and once per page life.
 *
 * The range answers no room's details: the Guide asks theme_dimensions_get_guide_room when a pointer or the focus rests
 * on a room's mark, or when its popover opens, and the answer is kept by course module until the page goes. The
 * service decides everything (the module visible to the viewer, a room module, the window it reads); a refusal and a
 * failure both read as null here, and the popover draws the room's facts it already had.
 *
 * @module     theme_dimensions/calendar/room
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fetchOne} from '@moodle/lms/core/ajax';
import {ROOM_METHOD} from './account';
import {cmidOf} from './guide';
import type {Item, Room} from './model';

/** The rooms asked for in this page's life, by course module. */
const cache = new Map<number, Promise<Room | null>>();

/**
 * A room's access data, or null when the service refuses or fails, or the item names no course module.
 *
 * @param {object} item The room's item (guide.ts isRoom()).
 * @returns {Promise} Resolves with the room or null; never rejects.
 */
export const roomOf = (item: Item): Promise<Room | null> => {
    const cmid = cmidOf(item);
    if (cmid === 0) {
        return Promise.resolve(null);
    }
    let known = cache.get(cmid);
    if (known === undefined) {
        known = fetchOne<Room>({methodname: ROOM_METHOD, args: {cmid: cmid}})
            .then((answer) => (answer ? {...answer, contacts: Array.isArray(answer.contacts) ? answer.contacts : []} : null))
            .catch(() => null);
        cache.set(cmid, known);
    }
    return known;
};

/**
 * Forget every room asked for: a test's fresh page.
 *
 * @returns {void}
 */
export const forgetRooms = (): void => cache.clear();
