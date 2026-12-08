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
 * Tests for the Guide's held heads: the axis at the line, and a section's head held under it until the next one pushes
 * it up.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {pushed, ranges, stuck} from '../../src/calendar/stick';

describe('stuck', () => {
    it('leaves the axis where it is while the grid is below the line', () => {
        expect(stuck(60, 200, 1000, 40)).toBe(0);
        expect(stuck(60, 60, 1000, 40)).toBe(0);
    });

    it('holds the axis at the line once the grid has passed under it', () => {
        expect(stuck(60, -140, 1000, 40)).toBe(200);
        expect(stuck(0, -300.4, 1000, 40)).toBe(300);
    });

    it('lets the axis leave with the grid, never past its last row', () => {
        expect(stuck(60, -2000, 1000, 40)).toBe(960);
    });
});

describe('pushed', () => {
    // Three sections: a head of 50 at 40, its rows to 400; one at 400 to 800; a folded one at 800, its head alone.
    const spans = [
        {top: 40, height: 50, end: 400},
        {top: 400, height: 50, end: 800},
        {top: 800, height: 50, end: 850},
    ];

    it('moves no head while the line is above them all', () => {
        expect(pushed(40, spans)).toEqual([0, 0, 0]);
        expect(pushed(10, spans)).toEqual([0, 0, 0]);
    });

    it('holds the head of the section the line is in, and only that one', () => {
        expect(pushed(140, spans)).toEqual([100, 0, 0]);
        expect(pushed(520, spans)).toEqual([0, 120, 0]);
    });

    it('lets the next head push the held one up', () => {
        // The first head stops at its section's end less its height: its bottom meets the second head.
        expect(pushed(370, spans)).toEqual([310, 0, 0]);
        expect(pushed(399, spans)).toEqual([310, 0, 0]);
        expect(pushed(400, spans)).toEqual([0, 0, 0]);
    });

    it('never moves a folded section head, which has no rows to stand over', () => {
        expect(pushed(830, spans)).toEqual([0, 0, 0]);
    });
});

describe('ranges', () => {
    // A grid 1000 high whose top is 300 down the page, under a navbar 60 high, with an axis of 40; two sections as above.
    const spans = [
        {top: 40, height: 50, end: 400},
        {top: 400, height: 50, end: 450},
    ];

    it('starts the axis when the top of the grid reaches the line and lets it go with the last row', () => {
        expect(ranges(300, 60, 1000, 40, spans).axis).toEqual({start: 240, by: 960});
    });

    it('agrees with stuck() at every scroll', () => {
        const axis = ranges(300.5, 61, 1000, 40, spans).axis;
        [0, 200, 240, 500, 1200, 2000].forEach((scroll) => {
            const shift = Math.max(0, Math.min(scroll - axis!.start, axis!.by));
            expect(Math.floor(shift)).toBe(stuck(61, 300.5 - scroll, 1000, 40));
        });
    });

    it('starts the head of a section when it reaches the axis and stops it where its rows end', () => {
        // The head at 40 reaches the axis's bottom (the line plus 40) when the page has scrolled 300 + 40 - 60 - 40.
        expect(ranges(300, 60, 1000, 40, spans).heads[0]).toEqual({start: 240, by: 310});
    });

    it('agrees with pushed() while a head is held', () => {
        const head = ranges(300, 60, 1000, 40, spans).heads[0]!;
        [250, 400, 549].forEach((scroll) => {
            const at = 60 - (300 - scroll) + 40;
            expect(Math.max(0, Math.min(scroll - head.start, head.by))).toBe(pushed(at, spans)[0]);
        });
    });

    it('gives a head with no rows, and an axis as tall as its grid, nothing to follow', () => {
        expect(ranges(300, 60, 1000, 40, spans).heads[1]).toBeNull();
        expect(ranges(300, 60, 40, 40, []).axis).toBeNull();
    });
});
