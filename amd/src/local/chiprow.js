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
 * The first of some places that shows.
 *
 * @param {HTMLElement[]} places The places.
 * @returns {HTMLElement|undefined}
 */
const shown = (places) => places.find((place) => place && !place.closest('[hidden]'));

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

/**
 * Take the focus off a control of the row about to go with what it stands for: to the chip after it, which keeps its
 * button, else to the first of some places that shows, never to the page.
 *
 * @param {HTMLElement} control The chip or "Clear all", still in the row.
 * @param {HTMLElement[]} places Where it goes when no chip follows, in order.
 */
export const leaveRow = (control, places) => {
    const next = control.nextElementSibling;
    const chip = next && next.matches('.dim-comp-chip') ? next : null;
    (chip || shown(places))?.focus();
};

/**
 * Hide a control, or show it; a focus it had goes to the first of some places that shows.
 *
 * @param {HTMLElement} control The control.
 * @param {boolean} hidden Whether it is hidden.
 * @param {HTMLElement[]} places Where its focus goes, in order.
 */
export const hideControl = (control, hidden, places) => {
    const focused = document.activeElement === control;
    control.hidden = hidden;
    if (focused && hidden) {
        shown(places)?.focus();
    }
};
