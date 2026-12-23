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
 * A row of chips painted again without taking away the ones that stay.
 *
 * The lists are painted on every answer, not only on what the reader does, so a paint can land between a press and its
 * release: a chip drawn anew, or taken out of the page and put back, is no longer what was pressed and the browser gives
 * its click to neither. So a chip keeps its button, untouched, for as long as it stands for the same thing.
 *
 * js/esm/src/listing/paint.ts settles the showcase's chips the same way.
 *
 * @module     theme_dimensions/local/chiprow
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Bring a row in line with what it should show, and hide it when that is nothing.
 *
 * @param {HTMLElement} row The row.
 * @param {Array} wanted What it should show, in order: [{key, draw}]. The key names what the button stands for, its
 *     words included, once in a row; draw() makes the button, called only where the row has none under that key.
 */
export const paintRow = (row, wanted) => {
    const drawn = new Map([...row.children].map((button) => [button.dataset.dimChip, button]));
    const buttons = wanted.map(({key, draw}) => {
        const button = drawn.get(key) || draw();
        button.dataset.dimChip = key;
        return button;
    });
    [...row.children].filter((button) => !buttons.includes(button)).forEach((button) => button.remove());
    buttons.forEach((button, index) => {
        if (row.children[index] !== button) {
            row.insertBefore(button, row.children[index] || null);
        }
    });
    row.hidden = buttons.length === 0;
};
