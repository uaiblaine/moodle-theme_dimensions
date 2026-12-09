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
 * How an item looks and reads: its colour class or its category's pair, its place, its time, its labels.
 *
 * Shared by the bars and the day cells, so a bar and a line of the same item never disagree.
 *
 * @module     theme_dimensions/calendar/look
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {CSSProperties} from 'react';
import {say} from '../daterange/calendar';
import {hex} from './model';
import type {Category, Colour, Course, Item} from './model';
import type {Zone} from './days';
import {kindOf} from './kinds';
import {fill} from './strings';
import type {Strings} from './strings';

/**
 * What every item view needs from the page.
 *
 * `movable` is handed by a page that lets core move events (the logged-in one): it answers whether core lets the viewer
 * drag an item, and while it is there the views draw `draggable` on such an item and mark the days a drop may land on
 * (`data-cal-drop`). A page without it draws neither.
 */
export type Look = {
    strings: Strings,
    zone: Zone,
    language: string | undefined,
    colour: Colour,
    courses: Map<number, Course>,
    categories: Map<number, Category>,
    home: string,
    movable?: (item: Item) => boolean,
};

/** The day and month of a span's ends. */
const SPAN_DAY: Intl.DateTimeFormatOptions = {day: 'numeric', month: 'long'};

/**
 * The key class of an item: its key, or overdue for an overdue one.
 *
 * @param {object} item The item.
 * @returns {string} The class.
 */
export const keyClass = (item: Item): string => `dim-cal-key--${item.overdue ? 'overdue' : item.key}`;

/**
 * The colour class of an item drawn as a dot: its event type's under the default colouring, its key's otherwise (a
 * category's pair is too faint for a dot, so the category colouring dots by key as it always did).
 *
 * @param {object} item The item.
 * @param {object} look The page's look.
 * @returns {string} The class.
 */
export const markClass = (item: Item, look: Look): string =>
    (look.colour === 'key' ? `dim-cal-kind--${kindOf(item)}` : `dim-cal-key--${item.key}`);

/**
 * The colours an item is painted in, by the colouring the reader chose: by event type (the default) its type's tokens
 * (kinds.ts, scss/calendar.scss `--dim-cal-kind-*`); by category its category's branding pair, whole; by origin
 * nothing, so its key class paints it.
 *
 * An overdue item keeps its warning colours, and an item with no nameable category keeps its key's.
 *
 * @param {object} item The item.
 * @param {object} look The page's look.
 * @returns {object} The local colour properties, or nothing.
 */
export const colourStyle = (item: Item, look: Look): CSSProperties => {
    if (item.overdue || look.colour === 'origin') {
        return {};
    }
    if (look.colour !== 'category') {
        const kind = kindOf(item);
        return {
            '--dim-cal-tint': `var(--dim-cal-kind-${kind}-tint)`,
            '--dim-cal-edge': `var(--dim-cal-kind-${kind}-edge)`,
            '--dim-cal-ink': `var(--dim-cal-kind-${kind}-ink)`,
        } as CSSProperties;
    }
    const categoryid = item.categoryid || look.courses.get(item.courseid)?.categoryid || 0;
    const category = look.categories.get(categoryid);
    const bg = category ? hex(category.bg) : null;
    const ink = category ? hex(category.ink) : null;
    if (!bg || !ink) {
        return {};
    }
    return {'--dim-cal-tint': bg, '--dim-cal-edge': ink, '--dim-cal-ink': ink} as CSSProperties;
};

/**
 * A category's branding pair as a cover's two local properties ({@see coverStyle()}), for the Trilhas view's step
 * popover too (its step's category); none for a category the answer does not name or that has no pair.
 *
 * @param {number} categoryid The category.
 * @param {object} look The page's look.
 * @returns {object} The local properties.
 */
export const categoryCover = (categoryid: number, look: Look): CSSProperties => {
    const category = look.categories.get(categoryid);
    const bg = category ? hex(category.bg) : null;
    const ink = category ? hex(category.ink) : null;
    return bg && ink ? {'--dim-cal-cover-bg': bg, '--dim-cal-cover-ink': ink} as CSSProperties : {};
};

/**
 * The ground of an event course's cover without an image: its category's branding pair, each colour checked again
 * (hex()), as two local properties; none when the course's category is not in the answer or has no pair, so the band
 * keeps its key's colours (scss/calendar.scss .dim-cal__popcover).
 *
 * @param {object} course The course.
 * @param {object} look The page's look.
 * @returns {object} The local properties.
 */
export const coverStyle = (course: Course, look: Look): CSSProperties => categoryCover(course.categoryid, look);

/**
 * Where an item happens: its location, else its course's city and venue, else its course's name.
 *
 * The popover asks without the last fallback: it draws the course on a row of its own, and a place that is the
 * course's name says it twice.
 *
 * @param {object} item The item.
 * @param {object} look The page's look.
 * @param {boolean} fallback Whether a course with no city or venue answers its name.
 * @returns {string} The place, or the empty string.
 */
export const placeOf = (item: Item, look: Look, fallback: boolean = true): string => {
    if (item.location !== '') {
        return item.location;
    }
    const course = look.courses.get(item.courseid);
    if (!course) {
        return '';
    }
    const place = [course.city, course.venue].filter((part) => part !== '').join(' · ');
    return place !== '' || !fallback ? place : course.fullname;
};

/**
 * When a day's item happens: its time range, or the deadline of an item of no duration.
 *
 * @param {object} item The item.
 * @param {object} look The page's look.
 * @returns {string}
 */
export const whenOf = (item: Item, look: Look): string => {
    const start = look.zone.time(item.timestart);
    if (item.timeduration > 0) {
        return `${start}–${look.zone.time(item.timestart + item.timeduration)}`;
    }
    return item.overdue ? `${look.strings.calendar_overdue} · ${start}` : fill(look.strings.calendar_until, start);
};

/**
 * A bar's label: its name and its whole span ("10 to 12 November"), not the week's piece of it.
 *
 * @param {object} item The item.
 * @param {string} first Its first day.
 * @param {string} last Its last day.
 * @param {object} look The page's look.
 * @returns {string}
 */
export const barLabel = (item: Item, first: string, last: string, look: Look): string => {
    const from = say(first, SPAN_DAY, look.language);
    const span = first === last ? from : fill(look.strings.calendar_span, {from: from, to: say(last, SPAN_DAY, look.language)});
    return fill(look.strings.calendar_barlabel, {name: item.name, span: span});
};
