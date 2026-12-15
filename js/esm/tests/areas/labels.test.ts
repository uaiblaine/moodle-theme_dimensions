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
 * Tests for the panel's labels: the client builds them from the plain name, as the server does.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as stringUtils from '@moodle/lms/core/stringUtils';
import {LABELS} from '../../src/areas/model';
import {labelled} from '../../src/areas/panel';

describe('theme_dimensions/areas/panel labelled', () => {
    it('asks core for every label with the plain name and keeps the rest of the context', async() => {
        const name = 'O\'Brien "A&B" <i>';
        const strings = jest.spyOn(stringUtils, 'getRequestedStrings');
        strings.mockClear();

        const context = await labelled({name: name, subtitle: '3 courses'});

        expect(strings).toHaveBeenCalledTimes(1);
        expect(strings.mock.calls[0][0]).toEqual(
            Object.values(LABELS).map((key) => ({key: key, component: 'theme_dimensions', param: name}))
        );
        expect(context.subtitle).toBe('3 courses');
        expect(context.labels).toEqual(Object.fromEntries(
            Object.entries(LABELS).map(([label, key]) => [label, `[${key}, theme_dimensions]`])
        ));
    });

    it('asks with an empty name when the context has none, never with a placeholder', async() => {
        const strings = jest.spyOn(stringUtils, 'getRequestedStrings');
        strings.mockClear();

        await labelled({});

        expect(strings.mock.calls[0][0].every((request: {param?: unknown}) => request.param === '')).toBe(true);
    });
});
