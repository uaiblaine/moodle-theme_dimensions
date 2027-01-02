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
 * The search of the people of a Workshop activity: a situation or an order that is chosen is applied at once.
 *
 * The form works without this. The arrow keys change a closed menu at each press, so what was chosen with the keyboard waits
 * for the button, or for Enter in the box: the page would leave before the wanted choice was reached.
 *
 * @module     theme_dimensions/workshopsearch
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Send the search when a menu of it changes by pointer.
 *
 * @param {string} id The form's id.
 */
export const init = (id) => {
    const form = document.getElementById(id);
    let typed = false;
    form?.addEventListener('keydown', () => {
        typed = true;
    });
    form?.addEventListener('pointerdown', () => {
        typed = false;
    });
    form?.addEventListener('change', ({target}) => {
        if (target.matches('select') && !typed) {
            form.requestSubmit();
        }
    });
};
