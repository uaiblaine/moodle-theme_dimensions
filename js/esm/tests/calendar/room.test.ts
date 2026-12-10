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
 * The room reader's answer (calendar/room.ts roomOf()): the contacts are always a list.
 *
 * @module     theme_dimensions/calendar/room.test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fetchOne} from '@moodle/lms/core/ajax';
import {forgetRooms, roomOf} from '../../src/calendar/room';
import {item} from './fixture';

jest.mock('@moodle/lms/core/ajax', () => ({fetchOne: jest.fn()}));

const fetched = fetchOne as jest.Mock;

const ROOMED = item({
    id: 5, key: 'activity', modulename: 'bigbluebuttonbn', url: 'https://example.com/mod/bigbluebuttonbn/view.php?id=42',
});

beforeEach(() => {
    fetched.mockReset();
    forgetRooms();
});

describe('roomOf', () => {
    it('gives no contacts when the answer carries something that is no list', async() => {
        fetched.mockResolvedValue({provider: 'BigBlueButton', openingtime: 1, closingtime: 0, contacts: 'x', url: ''});
        expect((await roomOf(ROOMED))?.contacts).toEqual([]);
    });

    it('keeps the contacts of a list, and none for no answer', async() => {
        const contacts = [{fullname: 'Ana', rolename: 'Teacher'}];
        fetched.mockResolvedValue({provider: 'BigBlueButton', openingtime: 1, closingtime: 0, contacts: contacts, url: ''});
        expect((await roomOf(ROOMED))?.contacts).toEqual(contacts);
        forgetRooms();
        fetched.mockResolvedValue(null);
        expect(await roomOf(ROOMED)).toBeNull();
    });
});
