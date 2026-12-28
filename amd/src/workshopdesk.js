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
 * The page that assesses a work: what each part and each group of the assessment is, said to a screen reader.
 *
 * Core prints the title of the assessment in a plain box, skips a heading level, and names a criterion only by its
 * number; a grid rubric's groups of options have no name at all. The names are written on core's own elements, at every
 * width and for an assessment that is only read as well. A form that can be filled in then gets its sheet
 * ({@link module:theme_dimensions/local/workshopsheet}).
 *
 * @module     theme_dimensions/workshopdesk
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getStrings} from 'core/str';
import {start} from 'theme_dimensions/local/workshopsheet';

/** The rows of a grid rubric that are a criterion: the table's first row holds only its two headings. */
const ROWS = 'table.rubric-grid tr.r0, table.rubric-grid tr.r1';

/**
 * Levels that follow the page's title: the heading of the page, then the work under it and the assessment beside it.
 *
 * @param {HTMLElement} region The assessment.
 */
const nameHeadings = (region) => {
    const main = region.closest('[role="main"]');
    // Where the page has no secondary navigation core prints the activity's name as an h2 first, and no level is skipped.
    const lifted = main && !main.querySelector(':scope > h2');
    if (lifted) {
        main.querySelector(':scope > h3')?.setAttribute('aria-level', '2');
    }
    // A colleague's work has its title in an h3; an example's is a plain box, as an assessment's is.
    const example = main?.querySelector('.submission-full > .header div.title');
    const title = region.querySelector('.assessment-full > .header .title');
    [[example, '3'], [title, lifted ? '2' : '3']].forEach(([box, level]) => {
        box?.setAttribute('role', 'heading');
        box?.setAttribute('aria-level', level);
    });
};

/**
 * Each criterion of a form with one fieldset per criterion: its number, which is core's legend, and its text.
 *
 * @param {HTMLElement} form The form, or the box core prints in its place for an assessment that is only read.
 */
const nameFieldsets = (form) => {
    form.querySelectorAll('fieldset[id^="id_dimensionhdr__idx_"]').forEach((fieldset) => {
        const legend = fieldset.querySelector('legend');
        const text = fieldset.querySelector('.description[id]');
        if (legend && text) {
            legend.id = legend.id || fieldset.id + '-legend';
            fieldset.setAttribute('aria-labelledby', legend.id + ' ' + text.id);
        }
    });
};

/**
 * Each row of a grid rubric: a group of options named by the number and the text of its criterion.
 *
 * The table is layout (its headings are not even drawn beside the work), and a row can only be a group outside a table.
 *
 * @param {HTMLElement} form The form, or the box core prints in its place for an assessment that is only read.
 * @param {string} id The region's id.
 * @returns {Promise<void>}
 */
const nameRows = async(form, id) => {
    const rows = [...form.querySelectorAll(ROWS)];
    if (!rows.length) {
        return;
    }
    const numbers = await getStrings(rows.map((row, i) => ({
        key: 'dimensionnumber', component: 'workshopform_rubric', param: i + 1,
    })));
    rows[0].closest('table').setAttribute('role', 'presentation');
    // The fieldset around them would be one more group, whose name core hides.
    rows[0].closest('fieldset')?.setAttribute('role', 'presentation');
    rows.forEach((row, i) => {
        const criterion = row.querySelector('.criterion');
        if (!criterion) {
            return;
        }
        const number = document.createElement('span');
        number.className = 'visually-hidden';
        number.dataset.region = 'workshop-criterion-number';
        number.textContent = numbers[i];
        criterion.prepend(number, ' ');
        criterion.id = criterion.id || id + '-criterion-' + i;
        row.setAttribute('role', 'radiogroup');
        row.setAttribute('aria-labelledby', criterion.id);
        [...row.cells].forEach((cell) => cell.setAttribute('role', 'presentation'));
    });
};

/**
 * Start on one assessment.
 *
 * @param {string} id The region's id (templates/workshop_assessment.mustache).
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const region = document.getElementById(id);
    if (!region) {
        return;
    }
    const pending = new Pending('theme_dimensions/workshopdesk:init');
    try {
        nameHeadings(region);
        const form = region.querySelector('.assessment-form .mform');
        if (form) {
            nameFieldsets(form);
            await nameRows(form, id);
            await start(region, ROWS);
        }
    } finally {
        pending.resolve();
    }
};
