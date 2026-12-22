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
 * The sentences a theme copy of a core template prints from a value, filled in when core rendered the copy itself.
 *
 * The theme's renderer builds each such sentence from the plain value and the copy prints it escaped once. Core's own
 * modules (tool_lp/planactions, tool_lp/user_evidence_actions, tool_lp/competencies) render the same copy again on the
 * client from core's web service, which carries none of the theme's sentences, so the copy marks each with what it is
 * built from and leaves it empty there; this module, run by the copy's js block, builds the empty ones through
 * core/str and writes them as text. Core's string helper is not used for them: it prints the lang string unescaped
 * beside a value it escaped.
 *
 * An element names its string with data-dim-label and data-dim-label-component, and its value with one of:
 * data-dim-label-a (plain text), data-dim-label-html (core's format_string() output, read for its text) or
 * data-dim-label-x with data-dim-label-y (the {x, y} object of tool_lp's "x out of y" strings).
 *
 * @module     theme_dimensions/labels
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getStrings} from 'core/str';

/** The elements that name a sentence. */
const SELECTOR = '[data-dim-label]';

/** The control whose tooltip repeats the sentence inside it. */
const TIP = '.dim-comp-tip';

/**
 * The value an element's sentence is built from, plain.
 *
 * Markup in data-dim-label-html is parsed into an inert document, which runs no script and loads nothing, and only
 * its text is kept.
 *
 * @param {HTMLElement} element The element.
 * @returns {string|object} The plain text, or {x, y}.
 */
const valueOf = (element) => {
    const data = element.dataset;
    if (data.dimLabelX !== undefined) {
        return {x: data.dimLabelX, y: data.dimLabelY || ''};
    }
    if (data.dimLabelHtml !== undefined) {
        return new DOMParser().parseFromString(data.dimLabelHtml, 'text/html').body.textContent || '';
    }
    return data.dimLabelA || '';
};

/**
 * Fill every empty sentence of the page; one the server built is left as it is.
 *
 * @returns {Promise<void>}
 */
const fill = async() => {
    const empty = Array.from(document.querySelectorAll(SELECTOR)).filter((element) => element.textContent.trim() === '');
    if (!empty.length) {
        return;
    }
    const words = await getStrings(empty.map((element) => ({
        key: element.dataset.dimLabel,
        component: element.dataset.dimLabelComponent || 'core',
        param: valueOf(element),
    })));
    empty.forEach((element, index) => {
        element.textContent = words[index];
        // The module that names the tooltip may have run before the words came.
        const tip = words[index].trim();
        if (tip) {
            element.closest(TIP)?.setAttribute('data-dim-comp-tip', tip);
        }
    });
};

/**
 * Entry point, called by the copy's js block on every render, the server's and core's.
 */
export const init = () => {
    const pending = new Pending('theme_dimensions/labels');
    fill().catch(window.console.error).finally(() => pending.resolve());
};
