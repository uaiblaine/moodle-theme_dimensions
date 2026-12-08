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

import {pushed, stuck} from '../../src/calendar/stick';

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
