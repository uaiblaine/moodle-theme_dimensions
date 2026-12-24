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
 * HTML the server rendered, put on the page as it is: the theme's one component that does, for every view.
 *
 * React writes the HTML again at every render of an element that takes it (a new object is a new value to it), whether it
 * changed or not: a link in it, replaced between a press and its release, loses its click, the focus with it, and a
 * selection goes. This one is drawn again only when what it is given changes.
 *
 * It cleans nothing. What reaches it was cleaned by core on the server for this viewer (a report's cell, an event's
 * description, a pix icon), never built from text in the browser.
 *
 * @module     theme_dimensions/html
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {memo} from 'react';
import type {ReactElement} from 'react';

type HtmlProps = {
    /** The HTML, trusted. */
    html: string,
    /** The element's classes. */
    name: string,
    /** A block instead of a span. */
    block?: boolean,
    title?: string,
    /** The element's data-region. */
    region?: string,
};

/**
 * The element.
 *
 * @param {object} props See HtmlProps.
 * @returns {object} The element, its content the HTML.
 */
const Raw = ({html, name, block = false, title, region}: HtmlProps): ReactElement => {
    const Tag = block ? 'div' : 'span';

    return <Tag className={name} title={title} data-region={region} dangerouslySetInnerHTML={{__html: html}} />;
};

/** The element, drawn again only when its props change. */
export const Html = memo(Raw);
