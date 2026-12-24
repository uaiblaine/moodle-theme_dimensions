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
 * The scope's cells: the server's own radios and labels, adopted by the line and written from its model.
 *
 * React does not draw them. The panel's "More statuses" are radios of the same name in the same form, so that one choice
 * holds across both, and React refuses a radio group it does not own whole: on every press of a radio of its own it
 * raises an error once it meets one of the server's (react.dev/errors/90).
 *
 * @module     theme_dimensions/filterline/cells
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {SELECTORS} from './model';
import type {Cell} from './model';

/**
 * Make one cell, as the toolbar's template writes it.
 *
 * @param {string} name The radio group's name.
 * @param {object} cell The cell.
 * @returns {Array} The radio and its label.
 */
const make = (name: string, cell: Cell): [HTMLInputElement, HTMLLabelElement] => {
    const input = document.createElement('input');
    input.type = 'radio';
    input.className = 'dim-pill__input visually-hidden';
    input.name = name;
    input.id = cell.id;
    input.value = cell.value;
    const label = document.createElement('label');
    label.className = 'dim-pill';
    label.htmlFor = cell.id;
    const count = document.createElement('span');
    count.className = 'dim-pill__count';
    count.dataset.region = 'dim-pill-count';
    label.append(document.createTextNode(`${cell.label} `), count);
    return [input, label];
};

/**
 * Bring the cells in line with the model: the choice, the counts, and a cell with nothing to offer hidden.
 *
 * Only what differs is written, and only a cell the line has not got is made, last, where {@see ./model scopeAfter()}
 * puts it: a focused or pressed radio is never taken out of the page.
 *
 * @param {HTMLElement|null} track What holds the cells, or null where the line draws no scope.
 * @param {string} name The radio group's name.
 * @param {Array} cells The cells.
 * @returns {void}
 */
export const paintCells = (track: HTMLElement | null, name: string, cells: Cell[]): void => {
    if (!track) {
        return;
    }
    const inputs = new Map(Array.from(track.querySelectorAll<HTMLInputElement>('input[type="radio"]'))
        .map((input) => [input.value, input]));
    cells.forEach((cell) => {
        let input = inputs.get(cell.value);
        let label = input ? track.querySelector<HTMLLabelElement>(`label[for="${CSS.escape(input.id)}"]`) : null;
        if (!input || !label) {
            [input, label] = make(name, cell);
            track.append(input, label);
        }
        if (input.checked !== cell.checked) {
            input.checked = cell.checked;
        }
        input.hidden = cell.absent;
        label.hidden = cell.absent;
        const count = label.querySelector<HTMLElement>(SELECTORS.pillcount);
        if (count) {
            if (count.textContent !== cell.count) {
                count.textContent = cell.count;
            }
            count.hidden = !cell.hascount;
        }
    });
};
