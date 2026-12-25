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
 * The popover's room, asked of a reader that fails: what goes away moves what stands under it, so it waits for the press.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {act, fireEvent, render} from '@testing-library/react';
import EventPopover from '../../src/calendar/EventPopover';
import {zone} from '../../src/calendar/days';
import {pagePress} from '../../src/filterline/press';
import type {Strings} from '../../src/calendar/strings';
import {STRINGS, at, item} from './fixture';

const DAY = '2026-11-17';

/** A room of a course. */
const ROOM = item({
    id: 5, key: 'activity', name: 'Plantão', modulename: 'bigbluebuttonbn', instance: 9, eventtype: 'meeting_start',
    timestart: at(DAY, 9), timeduration: 0, url: 'https://example.com/mod/bigbluebuttonbn/view.php?id=42',
});

/**
 * Let what the press held go on.
 *
 * @returns {Promise}
 */
const settle = (): Promise<void> => act(async() => {
    await new Promise((resolve) => setTimeout(resolve, 0));
});

describe('the popover of a room whose reader fails', () => {
    afterEach(() => {
        fireEvent.pointerCancel(document.body);
        document.body.replaceChildren();
    });

    it('keeps the skeleton under a press until its click is through, and takes it away with none', async() => {
        // Changes that must make it fail: the failure drawn under the press.
        const fail: Array<() => void> = [];
        // As the page does when it starts, before a press it would have to know of.
        pagePress();
        const opener = document.createElement('button');
        document.body.append(opener);
        const draw = async(): Promise<void> => {
            const reader = (): Promise<null> => new Promise((resolve, reject) => {
                fail.push(() => reject(new Error('gone')));
            });
            const look = {
                strings: STRINGS as unknown as Strings, zone: zone('UTC', 'en'), language: 'en', colour: 'key' as const,
                courses: new Map(), categories: new Map(), home: 'https://example.com/',
            };
            await act(async() => {
                render(
                    <EventPopover
                        look={look}
                        entry={{item: ROOM, first: DAY, last: DAY, bar: false}}
                        overlaps={[]}
                        opener={opener}
                        sheet={false}
                        modalities={[]}
                        models={[]}
                        describe={null}
                        room={reader}
                        plain=""
                        onClose={() => undefined}
                    />
                );
            });
        };
        const skeleton = (): Element | null => document.querySelector('[data-region="dim-cal-poproom"][aria-busy="true"]');
        await draw();
        expect(skeleton()).not.toBeNull();
        fireEvent.pointerDown(document.body);
        fail[0]();
        await settle();
        expect(skeleton()).not.toBeNull();
        fireEvent.click(document.body);
        expect(skeleton()).not.toBeNull();
        await settle();
        expect(document.querySelector('[data-region="dim-cal-poproom"]')).toBeNull();
    });
});
