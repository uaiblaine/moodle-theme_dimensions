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
 * The bounded grid: what it says of its own width.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {act, render} from '@testing-library/react';
import {Grid} from '../../src/datareport/Grid';
import {makeSizing} from '../../src/datareport/sizing';

const LABELS = {grid: 'Ratings', caption: 'Ratings', resize: 'Width of {$a}'};
const COLUMNS = [{key: 'learner', title: 'Learner', sortable: true}, {key: 'c1', title: 'Salads', sortable: false}];

describe('the grid', () => {
    it('is marked as wide only while its table is wider than its frame', () => {
        let measured: () => void = () => undefined;
        const watched: Element[] = [];
        const stop = jest.fn();
        window.ResizeObserver = class {
            constructor(callback: () => void) {
                measured = callback;
            }
            observe(element: Element): void {
                watched.push(element);
            }
            disconnect = stop;
        } as unknown as typeof ResizeObserver;
        const {container, unmount} = render(
            <Grid labels={LABELS} columns={COLUMNS} lead="learner" rows={[{id: 4}]} widths={{}}
                sizing={makeSizing({}, 168, {}, 96, 640)} sort="learner" direction="asc" renderLead={() => 'Ana'}
                renderCell={() => 'Good'} onSort={jest.fn()} onWidth={jest.fn()} onWidthCommit={jest.fn()} />
        );
        const frame = container.firstElementChild as HTMLElement;
        expect(watched).toEqual([frame, frame.querySelector('table')]);
        let inner = 336;
        Object.defineProperty(frame, 'clientWidth', {get: () => 400});
        // The last column's handle reaches past the table, which is no width to scroll to.
        Object.defineProperty(frame, 'scrollWidth', {get: () => Math.max(400, inner) + 4});
        Object.defineProperty(frame.querySelector('table'), 'offsetWidth', {get: () => inner});
        act(measured);
        expect(frame.classList.contains('is-wide')).toBe(false);
        inner = 900;
        act(measured);
        expect(frame.classList.contains('is-wide')).toBe(true);
        inner = 336;
        act(measured);
        expect(frame.classList.contains('is-wide')).toBe(false);
        unmount();
        expect(stop).toHaveBeenCalledTimes(1);
    });
});
