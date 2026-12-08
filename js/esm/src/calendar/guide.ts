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
 * The Guide view, pure: one day as rows against a time axis (docs/calendar/channels/STUDY.md, section 12).
 *
 * - The axis is the whole day in units of a quarter of an hour ({@see UNIT}, {@see UNITS}); every position is in
 *   minutes of the day in the viewer's timezone (days.ts zone().minutes()), clipped to the day.
 * - A row is a course, or for events without one the site, a category ("Category: name") or the viewer's own ("Mine");
 *   grouped by category, a category's own events are its section's row and its courses' rows follow, the site's and
 *   the viewer's in a last section ({@see sectionsOf()}).
 * - An item with a duration is a bar; one with none is a point (the Trilhas view's diamond); one covering the whole day
 *   is a band at the top of its row; an event course covering the whole day is the quiet ground behind its row. Bars
 *   and points stack into lanes, greedily, the longest first on a tie ({@see lanesOf()}).
 * - The states are the clock's alone ({@see momentOf()}): ended, now (with its progress), later ("in 12 min" within
 *   the hour); nothing says live.
 * - A room (a BigBlueButton or Jitsi opening with no known end, {@see isRoom()}) is a round mark in a lane of its own at
 *   the top of its row; it is open from its opening on ({@see roomMomentOf()}). Its marks never overlap, and a mark
 *   whose opening has scrolled out of view stands after the names, stacked in opening order ({@see roomMarks()}).
 * - A quiz whose opening and closing are both on the day draws its opening as a bar to its closing
 *   ({@see quizWindows()}); the closing stays a point.
 * - The zoom is the hours the scroller's width shows; a unit's width in pixels is the frame's, and the scroller is
 *   handed it as a trails.ts Scale ({@see scaleOf()}). The grouping and the zoom are navigation, in the address and
 *   never in the saved state (local\calendar\page::PARAM_GROUP, PARAM_ZOOM).
 *
 * @module     theme_dimensions/calendar/guide
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {Zone} from './days';
import type {Placed} from './layout';
import {KEYS} from './model';
import type {Added, Category, Course, GuideProps, Item, Key, Lenses, LensHost, LensItem, LensRoom, RoomKind} from './model';
import {itemKey} from './overlap';
import {fill} from './strings';
import type {Strings} from './strings';
import {TRACK} from './trails';

/** The address parameter of the Guide's rows (local\calendar\page::PARAM_GROUP). */
export const GROUP_PARAM = 'group';

/** The address parameter of the Guide's zoom (local\calendar\page::PARAM_ZOOM), shared with the Trilhas view. */
export const GUIDE_ZOOM_PARAM = 'zoom';

/** The Guide's rows: one per course, folded under their category, one per host or one per room (the last two a holder's). */
export type Grouping = 'course' | 'category' | 'host' | 'room';

/** The groupings that read the answer's lenses (local\calendar\page::HOLDER_GROUPS). */
export const LENS_GROUPINGS: Grouping[] = ['host', 'room'];

/** The Guide's zooms: the hours the scroller's width shows. */
export type GuideZoom = '3h' | '5h' | '24h';

/** The zooms, in the control's order; five hours is the default, never written. */
export const GUIDE_ZOOMS: GuideZoom[] = ['3h', '5h', '24h'];

/** The hours each zoom shows. */
export const HOURS: Record<GuideZoom, number> = {'3h': 3, '5h': 5, '24h': 24};

/** The Guide's navigation: its rows and its zoom. */
export type GuideNav = {group: Grouping, zoom: GuideZoom};

/** The added courses "Load all" can show (local\calendar\scope::GUIDE_ALL): past it, only the filters narrow the day. */
export const GUIDE_ALL = 1000;

/** A unit of the axis, in minutes. */
export const UNIT = 15;

/** The minutes of a day. */
export const DAY_MINUTES = 1440;

/** The units of a day. */
export const UNITS = DAY_MINUTES / UNIT;

/** The still column's width, in px (scss/calendar.scss --dim-cal-trail-label on .dim-cal__guide). */
export const LABEL_PX = 300;

/** The card's two borders, in px: the scroller is the frame less them. */
export const BORDERS_PX = 2;

/** The frame's width assumed until the first measure, in px: the scroller opens at it and keeps its place after. */
export const DEFAULT_FRAME = 1200;

/** The narrowest unit, in px. */
export const LEAST_UNIT_PX = 4;

/** A character of an axis time, in px: the .75rem tabular digits and a day period's letters, rounded up. */
export const LABEL_CHAR_PX = 7.5;

/** The room an axis time takes beside its text, in px: the tick's start padding and a gap before the next time. */
export const LABEL_PAD_PX = 16;

/** The steps the axis may name the time at, in units: every half hour, hour, two, three or six hours. */
export const LABEL_STEPS = [2, 4, 8, 12, 24];

/** The box a point is drawn in, in px: its diamond (12px turned, 17px across) centred, with a pixel to spare. */
export const POINT_PX = 22;

/** The box a room's round mark is drawn in, in px. */
export const ROOM_PX = 22;

/** The least room between two room marks, in px. */
export const ROOM_GAP = 4;

/**
 * Where a stuck room mark stands past the names, in px: clear of the scroller's fade over the hours it can scroll back
 * to (scss/calendar.scss .dim-cal__trailfade, 2.5rem), which would wash the first mark out.
 */
export const ROOM_INSET = 40;

/**
 * How long a pointer or the focus rests on a room's mark before its access data is asked for, in ms: the course
 * dialogue's (amd/src/categorycoursemodal.js).
 */
export const INTENT_DELAY = 180;

/**
 * The room modules and the event type of each one's opening (local\calendar\rooms::MODULES): the one event the server
 * gives the room's window as a duration, when it is known and a session's length.
 */
export const ROOMS: Record<string, string> = {bigbluebuttonbn: 'meeting_start', jitsi: 'open'};

/** The narrowest bar that draws its title, in px; a narrower one is named for a screen reader alone. */
export const TITLED_PX = 40;

/** How long before its start a later item says "in N min", in seconds. */
export const SOON = 3600;

/** Where the day opens when today is not shown and it holds no timed item: 08:00, in units. */
export const MORNING = 32;

/** How far from the start of the view now opens on today, in units: 30 minutes. */
export const NOW_INSET = 2;

/** What a 30-minute move travels, in units. */
export const STEP_UNITS = 2;

/** An item's state, from the clock. */
export type State = 'ended' | 'now' | 'later';

/** An item's state with its progress (0 to 1, now only) and the minutes to its start (later, within the hour). */
export type Moment = {state: State, progress: number, soon: number | null};

/**
 * An item of the day in its row: its minutes in the day, its kind and its lane; in a host's row, how many other hosts'
 * rows the same item stands in.
 */
export type Slot = {
    entry: Placed,
    from: number,
    to: number,
    kind: 'bar' | 'point' | 'band' | 'room',
    lane: number,
    shared?: number,
};

/**
 * A row's items out of the hours in view: how many end before the first unit in view, how many start after the last,
 * and the unit the scroller goes to for the nearest of each (NOW_INSET units before its start, so it is not on the edge).
 */
export type Outside = {before: number, after: number, back: number | null, ahead: number | null};

/**
 * What a row holds out of the hours in view (the row's hints, "‹ 2 before" and "1 after ›"). A band is the whole day and
 * is always in view; a room opened before the hours in view stands after the names ("Open since"), so only a room that
 * opens after them counts.
 *
 * @param {Array} stops The row's items.
 * @param {number} first The first unit in view.
 * @param {number} last The last unit in view.
 * @returns {object}
 */
export const outside = (stops: Slot[], first: number, last: number): Outside => {
    const start = first * UNIT;
    const end = (last + 1) * UNIT;
    let before = 0;
    let after = 0;
    let back: number | null = null;
    let ahead: number | null = null;
    stops.forEach((slot) => {
        if (slot.kind === 'band') {
            return;
        }
        const ends = slot.kind === 'bar' ? slot.to : slot.from + 1;
        if (slot.kind !== 'room' && ends <= start) {
            before++;
            back = back === null ? slot.from : Math.max(back, slot.from);
        } else if (slot.from >= end) {
            after++;
            ahead = ahead === null ? slot.from : Math.min(ahead, slot.from);
        }
    });
    /**
     * The unit the scroller goes to, to show an item starting at a minute.
     *
     * @param {number|null} minute The minute, or null.
     * @returns {number|null}
     */
    const unitOf = (minute: number | null): number | null =>
        (minute === null ? null : Math.max(0, Math.floor(minute / UNIT) - NOW_INSET));
    return {before: before, after: after, back: unitOf(back), ahead: unitOf(ahead)};
};

/** Where a room's mark is drawn: its left edge in px from the grid's start, and whether it stands after the names. */
export type RoomMark = {x: number, stuck: boolean};

/** What a row is: a course, the site, a category's own events, the viewer's own, a host, a room, or neither. */
export type RowKind = 'course' | 'site' | 'category' | 'mine' | 'host' | 'nohost' | 'room';

/**
 * One row: its id, kind and name, its items, its lanes and bands, the event course behind it, and its meta: the keys,
 * the count, the items of it that clash with another ({@see conflictsOf()}) and a room's kind.
 */
export type Row = {
    id: string,
    kind: RowKind,
    name: string,
    slots: Slot[],
    bands: Slot[],
    ground: Slot | null,
    lanes: number,
    keys: Key[],
    count: number,
    conflicts?: number,
    room?: RoomKind,
};

/**
 * A section of rows: by course, host or room one section with no head; by category one per category with its own row
 * as head. A foldable section draws a head row (its own, or one named by the section) with the fold; a section folded
 * at first (by room: "No room") opens on a press.
 */
export type Section = {id: string, name: string, head: Row | null, rows: Row[], foldable?: boolean, folded?: boolean};

/** The answer's lenses by id: the items by event id, the hosts by user id, the rooms by key. */
export type LensIndex = {items: Map<number, LensItem>, hosts: Map<number, LensHost>, rooms: Map<string, LensRoom>};

/** What the rows are built from. */
export type RowsInput = {
    placed: Placed[],
    iso: string,
    zone: Zone,
    now: number,
    courses: Map<number, Course>,
    categories: Map<number, Category>,
    strings: Strings,
    language: string | undefined,
    unit?: number,
    grouping?: Grouping,
    lenses?: Lenses,
};

/**
 * The Guide's first paint as the page reads it: offered or not, and its navigation, an unknown value read as the default.
 *
 * @param {object|undefined} props The props' guide (model.ts GuideProps); none on a visitor's page.
 * @returns {object} {offered, nav}.
 */
export const guideOf = (props: GuideProps | undefined): {offered: boolean, nav: GuideNav} => ({
    offered: props?.offered === true,
    nav: {
        group: groupingOf(props?.group, defaultGrouping(props?.holder === true), props?.holder === true),
        zoom: guideZoomOf(props?.zoom),
    },
});

/**
 * What the Guide says above its grid about the added courses: nothing unless the answer was cut; then how many of how
 * many, in the reader's numbers ("today" when the day is today), and whether "Load all" is offered (not yet pressed, and
 * the total within GUIDE_ALL).
 *
 * @param {object|undefined} added The answer's added courses.
 * @param {boolean} all Whether "Load all" was pressed.
 * @param {object} strings The page's strings.
 * @param {string|undefined} language The page's language.
 * @param {boolean} today Whether the day shown is today.
 * @returns {object|null} The line and whether the button shows, or null.
 */
export const addedNote = (
    added: Added | undefined,
    all: boolean,
    strings: Strings,
    language: string | undefined,
    today: boolean = false,
): {text: string, more: boolean} | null => {
    if (!added || !added.cut) {
        return null;
    }
    const number = new Intl.NumberFormat(language);
    return {
        text: fill(today ? strings.calendar_guideshowingtoday : strings.calendar_guideshowing,
            {shown: number.format(added.shown), total: number.format(added.total)}),
        more: !all && added.total <= GUIDE_ALL,
    };
};

/**
 * The rows the address leaves unnamed (local\calendar\page::guide_default_group()): by category for a holder of the
 * Guide's capability, whose day can hold many courses, by course for anybody else.
 *
 * @param {boolean} holder Whether the account holds the Guide's capability.
 * @returns {string}
 */
export const defaultGrouping = (holder: boolean): Grouping => (holder ? 'category' : 'course');

/**
 * The grouping a value names: exactly `category` or `course`, `host` or `room` for a holder of the Guide's capability,
 * else the reader's default (local\calendar\page::group_from_request()).
 *
 * @param {*} value The value.
 * @param {string} fallback The reader's default ({@see defaultGrouping()}).
 * @param {boolean} holder Whether the reader holds the Guide's capability.
 * @returns {string}
 */
export const groupingOf = (value: unknown, fallback: Grouping = 'course', holder: boolean = false): Grouping => {
    if (value === 'category' || value === 'course') {
        return value;
    }
    return holder && (value === 'host' || value === 'room') ? value : fallback;
};

/**
 * The grouping the Guide draws: the one asked, except Host or Room over an answer without lenses (not a holder's, or
 * not the Guide's), which draws the reader's default.
 *
 * @param {string} group The grouping asked.
 * @param {object|undefined} lenses The answer's lenses.
 * @param {string} fallback The reader's default ({@see defaultGrouping()}).
 * @returns {string}
 */
export const drawnGrouping = (group: Grouping, lenses: Lenses | undefined, fallback: Grouping): Grouping =>
    (LENS_GROUPINGS.includes(group) && !lenses ? fallback : group);

/**
 * The zoom a value names: exactly `3h` or `24h`, else five hours.
 *
 * @param {*} value The value.
 * @returns {string}
 */
export const guideZoomOf = (value: unknown): GuideZoom => (value === '3h' || value === '24h' ? value : '5h');

/**
 * The Guide's navigation an address names.
 *
 * @param {string} href The address.
 * @param {string} fallback The reader's default rows ({@see defaultGrouping()}).
 * @param {boolean} holder Whether the reader holds the Guide's capability.
 * @returns {object}
 */
export const readGuide = (href: string, fallback: Grouping = 'course', holder: boolean = false): GuideNav => {
    const params = new URL(href, window.location.href).searchParams;
    return {group: groupingOf(params.get(GROUP_PARAM), fallback, holder), zoom: guideZoomOf(params.get(GUIDE_ZOOM_PARAM))};
};

/**
 * An address with the Guide's navigation written: the grouping and the zoom when they are not the reader's defaults,
 * taken out when they are (local\calendar\page::guide_params()).
 *
 * @param {string} href The address.
 * @param {object} nav The navigation.
 * @param {string} fallback The reader's default rows ({@see defaultGrouping()}).
 * @returns {string}
 */
export const withGuide = (href: string, nav: GuideNav, fallback: Grouping = 'course'): string => {
    const url = new URL(href, window.location.href);
    url.searchParams.delete(GROUP_PARAM);
    url.searchParams.delete(GUIDE_ZOOM_PARAM);
    if (nav.group !== fallback) {
        url.searchParams.set(GROUP_PARAM, nav.group);
    }
    if (nav.zoom !== '5h') {
        url.searchParams.set(GUIDE_ZOOM_PARAM, nav.zoom);
    }
    return url.toString();
};

/**
 * A unit's width at a zoom over a frame: the scroller's width less the still column, shared by the zoom's units.
 *
 * @param {number} width The frame's width, in px.
 * @param {string} zoom The zoom.
 * @returns {number} The width, in px, never under {@see LEAST_UNIT_PX}.
 */
export const unitPx = (width: number, zoom: GuideZoom): number =>
    Math.max(LEAST_UNIT_PX, (width - BORDERS_PX - LABEL_PX) / (HOURS[zoom] * 60 / UNIT));

/**
 * The scroller's scale for a unit's width: the unit in the measure where the still column is TRACK.label wide, so the
 * scroller's arithmetic (trails.ts trackOf()) reads the Guide's 300px column and its units.
 *
 * @param {number} unit A unit's width, in px.
 * @returns {number}
 */
export const scaleOf = (unit: number): number => TRACK.label * unit / LABEL_PX;

/**
 * Whether an item is a room with no known end: a BigBlueButton or Jitsi opening ({@see ROOMS}) of core's with no
 * duration. An opening the server gave a session's window is a bar like any other.
 *
 * @param {object} item The item.
 * @returns {boolean}
 */
export const isRoom = (item: Item): boolean => item.source === 'core' && item.timeduration <= 0
    && Object.prototype.hasOwnProperty.call(ROOMS, item.modulename) && ROOMS[item.modulename] === item.eventtype;

/**
 * The course module a room's item names: the id of its own page's address (/mod/<module>/view.php?id=N), 0 when the
 * address is not that page.
 *
 * @param {object} item The item.
 * @returns {number}
 */
export const cmidOf = (item: Item): number => {
    try {
        const url = new URL(item.url, window.location.href);
        if (!url.pathname.endsWith(`/mod/${item.modulename}/view.php`)) {
            return 0;
        }
        const id = Number(url.searchParams.get('id'));
        return Number.isInteger(id) && id > 0 ? id : 0;
    } catch {
        return 0;
    }
};

/**
 * Where a row's room marks are drawn, in the order the rooms are given. In opening order each mark stands at its own
 * time (centred on it, kept inside the day), or `inset` after the names when its opening has scrolled out of view
 * (`stuck`), and never before the previous mark's end and the gap: so marks never overlap, the stuck ones stack after the names in
 * opening order, and scrolling back returns each to its own time. A day too full for its marks is pulled back from its
 * end, the last mark first.
 *
 * @param {Array} times Each room's opening, in px from the day's start.
 * @param {number} scroll The scroller's offset, in px.
 * @param {number} names The names column's width, in px.
 * @param {number} end The day's width, in px.
 * @param {number} size A mark's width, in px.
 * @param {number} gap The least room between two marks, in px.
 * @param {number} inset Where a stuck mark stands past the names, in px.
 * @returns {Array} Each room's mark, {x (px from the grid's start), stuck}.
 */
export const roomMarks = (
    times: number[],
    scroll: number,
    names: number,
    end: number,
    size: number = ROOM_PX,
    gap: number = ROOM_GAP,
    inset: number = 0
): RoomMark[] => {
    const edge = Math.max(0, scroll) + names;
    const order = times.map((time, index) => ({time: time, index: index})).sort((a, b) => a.time - b.time || a.index - b.index);
    const marks: RoomMark[] = times.map(() => ({x: 0, stuck: false}));
    let after = -Infinity;
    order.forEach(({time, index}) => {
        const natural = names + Math.min(Math.max(0, end - size), Math.max(0, time - size / 2));
        const stuck = natural < edge;
        const x = Math.max(stuck ? edge + inset : natural, after + gap);
        marks[index] = {x: x, stuck: stuck};
        after = x + size;
    });
    let limit = names + Math.max(0, end - size);
    [...order].reverse().forEach(({index}) => {
        marks[index] = {...marks[index], x: Math.min(marks[index].x, limit)};
        limit = marks[index].x - gap - size;
    });
    return marks;
};

/**
 * A quiz's windows on a day: each quiz opening of core's with no duration whose closing (the same quiz, and the same
 * group: a group override has its own pair, which a teacher sees beside the quiz's) is on the day after it, by the
 * opening's key (overlap.ts itemKey()), with the seconds to that closing. The opening is drawn as a bar
 * to its closing; the closing stays a point. A closing on another day, or no closing, leaves the opening a point.
 *
 * @param {Array} placed The placed items.
 * @param {string} iso The day.
 * @param {object} zone The viewer's timezone reader.
 * @returns {Map} Opening key => seconds to its closing.
 */
export const quizWindows = (placed: Placed[], iso: string, zone: Zone): Map<string, number> => {
    /**
     * The day's quiz events of a type, with no duration.
     *
     * @param {string} type The event type.
     * @returns {Array} The items.
     */
    const ofDay = (type: string): Item[] => placed.map((entry) => entry.item).filter((item) => item.source === 'core'
        && item.modulename === 'quiz' && item.eventtype === type && item.timeduration <= 0 && zone.day(item.timestart) === iso);
    const closes = ofDay('close');
    const windows = new Map<string, number>();
    ofDay('open').forEach((open) => {
        const close = closes.find((one) => one.instance === open.instance && one.courseid === open.courseid
            && one.groupid === open.groupid && one.timestart > open.timestart);
        if (close) {
            windows.set(itemKey(open), close.timestart - open.timestart);
        }
    });
    return windows;
};

/**
 * Where an item's box stands and how long it is, in units, at a unit's width: a bar from its start for its length (a
 * unit at least), a point or a room a box of {@see POINT_PX} (or a unit, when wider) centred on its instant. Every box
 * is kept inside the day, so nothing at the day's edges widens the scroller past its 24 hours.
 *
 * @param {object} slot The item.
 * @param {number} unit A unit's width, in px.
 * @returns {object} {at, length}, in units.
 */
export const boxOf = (slot: Slot, unit: number): {at: number, length: number} => {
    if (slot.kind === 'point' || slot.kind === 'room') {
        const length = Math.min(UNITS, Math.max(1, POINT_PX / unit));
        const at = slot.from / UNIT - (POINT_PX / 2) / unit;
        return {at: Math.min(UNITS - length, Math.max(0, at)), length: length};
    }
    const length = Math.min(UNITS, Math.max(1, (slot.to - slot.from) / UNIT));
    return {at: Math.min(UNITS - length, slot.from / UNIT), length: length};
};

/** The clock formats, per language and kind: Intl.DateTimeFormat is costly to build and the axis asks per tick. */
const clocks = new Map<string, Intl.DateTimeFormat>();

/**
 * The clock format of a language: hours and minutes, or the hour alone.
 *
 * @param {string|undefined} language The language tag.
 * @param {boolean} hour Whether the hour alone.
 * @returns {Intl.DateTimeFormat}
 */
const clockFormat = (language: string | undefined, hour: boolean): Intl.DateTimeFormat => {
    const key = `${language ?? ''}|${hour ? 'h' : 'hm'}`;
    let format = clocks.get(key);
    if (!format) {
        format = new Intl.DateTimeFormat(language, hour
            ? {hour: 'numeric', timeZone: 'UTC'}
            : {hour: '2-digit', minute: '2-digit', timeZone: 'UTC'});
        clocks.set(key, format);
    }
    return format;
};

/**
 * Whether the language's clock names a day period (AM, PM): only then does a whole hour read shorter without its
 * minutes ("10 PM"); a 24-hour clock keeps them ("22:00"), since a bare "22" reads as a count.
 *
 * @param {string|undefined} language The language tag.
 * @returns {boolean}
 */
export const hasDayPeriod = (language: string | undefined): boolean =>
    clockFormat(language, false).formatToParts(new Date(0)).some((part) => part.type === 'dayPeriod');

/**
 * A wall-clock time of the day as the reader's language spells it.
 *
 * @param {number} minutes The minutes since the day's midnight.
 * @param {string|undefined} language The language tag.
 * @param {boolean} short Whether a whole hour may drop its minutes.
 * @returns {string}
 */
export const clockLabel = (minutes: number, language: string | undefined, short: boolean = false): string => {
    const wall = Math.max(0, Math.floor(minutes));
    return clockFormat(language, short && wall % 60 === 0 && hasDayPeriod(language))
        .format(new Date(Date.UTC(2000, 0, 1, Math.floor(wall / 60), wall % 60)));
};

/** The widest axis time per language and kind, in px. */
const widths = new Map<string, number>();

/**
 * The room the widest axis time of a language takes, in px: its characters at LABEL_CHAR_PX and LABEL_PAD_PX. An
 * estimate from the text, so nothing is measured on the page.
 *
 * @param {string|undefined} language The language tag.
 * @param {boolean} short Whether the times are whole hours, spelt short.
 * @returns {number}
 */
export const labelWidth = (language: string | undefined, short: boolean): number => {
    const key = `${language ?? ''}|${short ? 's' : 'f'}`;
    let width = widths.get(key);
    if (width === undefined) {
        const every = short ? 60 : 30;
        const longest = Array.from({length: DAY_MINUTES / every}, (unused, index) => clockLabel(index * every, language, short))
            .reduce((most, one) => Math.max(most, one.length), 0);
        width = longest * LABEL_CHAR_PX + LABEL_PAD_PX;
        widths.set(key, width);
    }
    return width;
};

/**
 * Every how many units the axis names the time: the first of LABEL_STEPS whose span holds the widest time it would
 * print. From the hour up a time is a whole hour, spelt short where the language allows (labelWidth()).
 *
 * @param {number} unit A unit's width, in px.
 * @param {string|undefined} language The language tag.
 * @returns {number} The units between two labels.
 */
export const labelStep = (unit: number, language?: string): number =>
    LABEL_STEPS.find((step) => step * unit >= labelWidth(language, step % 4 === 0)) ?? 24;

/**
 * A time of the axis as the reader's language spells it.
 *
 * @param {number} index The unit.
 * @param {string|undefined} language The language tag.
 * @param {boolean} short Whether a whole hour may drop its minutes.
 * @returns {string}
 */
export const axisLabel = (index: number, language: string | undefined, short: boolean = false): string =>
    clockLabel(index * UNIT, language, short);

/**
 * An item's minutes in a day, clipped to it: from its start (0 when it began before) to its end (the day's end when it
 * runs past). Null when it does not touch the day.
 *
 * @param {object} entry The placed item.
 * @param {string} iso The day.
 * @param {object} zone The viewer's timezone reader.
 * @returns {object|null} {from, to}, minutes of the day.
 */
export const minutesIn = (entry: Placed, iso: string, zone: Zone): {from: number, to: number} | null => {
    if (entry.last < iso || entry.first > iso) {
        return null;
    }
    const item = entry.item;
    const from = entry.first < iso ? 0 : zone.minutes(item.timestart);
    if (item.timeduration <= 0) {
        return {from: from, to: from};
    }
    const end = item.timestart + item.timeduration;
    const to = entry.last > iso || zone.day(end) !== iso ? DAY_MINUTES : zone.minutes(end);
    return {from: from, to: Math.max(from, to)};
};

/**
 * An item's state at an instant: ended once it is over (a point from its own instant on), now while it runs, later
 * before; a later item starting within the hour says in how many minutes, at least one.
 *
 * @param {object} item The item.
 * @param {number} now The instant, in seconds.
 * @returns {object} The moment.
 */
export const momentOf = (item: Item, now: number): Moment => {
    const end = item.timestart + Math.max(0, item.timeduration);
    if (item.timeduration > 0 && item.timestart <= now && now < end) {
        return {state: 'now', progress: (now - item.timestart) / item.timeduration, soon: null};
    }
    // A point ends where it starts: at its instant it has happened, so `later` always has a start ahead of now.
    if (end <= now) {
        return {state: 'ended', progress: 1, soon: null};
    }
    const ahead = item.timestart - now;
    return {state: 'later', progress: 0, soon: ahead <= SOON ? Math.max(1, Math.ceil(ahead / 60)) : null};
};

/**
 * A room's state at an instant: open (now) from its opening on, for it has no known end; later before, as any item.
 *
 * @param {object} item The room's item.
 * @param {number} now The instant, in seconds.
 * @returns {object} The moment.
 */
export const roomMomentOf = (item: Item, now: number): Moment => {
    if (item.timestart <= now) {
        return {state: 'now', progress: 0, soon: null};
    }
    return momentOf(item, now);
};

/**
 * A slot's state at an instant: a room's ({@see roomMomentOf()}), else its item's ({@see momentOf()}).
 *
 * @param {object} slot The slot.
 * @param {number} now The instant, in seconds.
 * @returns {object} The moment.
 */
export const slotMomentOf = (slot: Slot, now: number): Moment =>
    (slot.kind === 'room' ? roomMomentOf(slot.entry.item, now) : momentOf(slot.entry.item, now));

/**
 * What an item's state says: ended, happening now, in N minutes, or scheduled.
 *
 * @param {object} moment The moment.
 * @param {object} strings The page's strings.
 * @returns {string}
 */
export const momentLabel = (moment: Moment, strings: Strings): string => {
    if (moment.state === 'ended') {
        return strings.calendar_guideended;
    }
    if (moment.state === 'now') {
        return strings.calendar_guidenowon;
    }
    return moment.soon !== null ? fill(strings.calendar_guidein, moment.soon) : strings.calendar_guidescheduled;
};

/**
 * The row an item belongs to: the site's for a site event, its category's for a category event, its course's when the
 * answer names its course (a group event and a user event of a course included), else the viewer's own.
 *
 * @param {object} item The item.
 * @param {Map} courses The answer's courses.
 * @returns {object} {id, kind, ref}: the row's id, its kind and the course or category it names (0 for none).
 */
export const rowOf = (item: Item, courses: Map<number, Course>): {id: string, kind: RowKind, ref: number} => {
    if (item.key === 'site') {
        return {id: 'site', kind: 'site', ref: 0};
    }
    if (item.key === 'category') {
        return {id: `category:${item.categoryid}`, kind: 'category', ref: item.categoryid};
    }
    if (item.courseid > 0 && courses.has(item.courseid)) {
        return {id: `course:${item.courseid}`, kind: 'course', ref: item.courseid};
    }
    return {id: 'mine', kind: 'mine', ref: 0};
};

/**
 * The lanes of a row's bars and points: by start, the longest first on a tie, each in the first lane free at its start.
 * A point, and a bar shorter than a unit, holds a unit of its lane after it, so a diamond never sits on a bar. Given a
 * unit's width, a point also holds the minutes its box covers on either side ({@see boxOf()}: {@see POINT_PX} centred,
 * a unit at least): a quiz's closing at the end of its window's bar takes the next lane instead of covering the bar's end.
 *
 * @param {Array} slots The row's bars and points.
 * @param {number} unit A unit's width in px; 0 for none (a point then reaches no earlier than its instant).
 * @returns {object} {slots (with their lanes, in that order), lanes (at least 1)}.
 */
export const lanesOf = (slots: Slot[], unit: number = 0): {slots: Slot[], lanes: number} => {
    const reach = unit > 0 ? Math.max(UNIT, POINT_PX / unit * UNIT) / 2 : 0;
    /**
     * Where a slot starts holding its lane: a point, its box's reach before its instant.
     *
     * @param {object} slot The slot.
     * @returns {number} Minutes from the day's start.
     */
    const start = (slot: Slot): number => (slot.kind === 'point' ? slot.from - reach : slot.from);
    /**
     * Where a slot frees its lane: a point, a unit or its box's reach after its instant; a bar, its end or a unit.
     *
     * @param {object} slot The slot.
     * @returns {number} Minutes from the day's start.
     */
    const end = (slot: Slot): number => (slot.kind === 'point'
        ? slot.from + Math.max(UNIT, reach)
        : Math.max(slot.to, slot.from + UNIT));
    const ends: number[] = [];
    const sorted = [...slots].sort((a, b) => start(a) - start(b) || (b.to - b.from) - (a.to - a.from)
        || itemKey(a.entry.item).localeCompare(itemKey(b.entry.item)));
    const laid = sorted.map((slot) => {
        let lane = ends.findIndex((one) => one <= start(slot));
        if (lane < 0) {
            lane = ends.length;
            ends.push(-Infinity);
        }
        ends[lane] = end(slot);
        return {...slot, lane: lane};
    });
    return {slots: laid, lanes: Math.max(1, ends.length)};
};

/**
 * A row's place in the order: what is on now first, then what starts soonest, then the rest by their first start.
 *
 * @param {object} row The row.
 * @param {number} now The instant, in seconds.
 * @returns {Array} [tier, instant]: compared in that order.
 */
export const rankOf = (row: Row, now: number): [number, number] => {
    if (row.slots.some((slot) => slotMomentOf(slot, now).state === 'now')) {
        return [0, 0];
    }
    const later = row.slots.filter((slot) => slotMomentOf(slot, now).state === 'later').map((slot) => slot.entry.item.timestart);
    if (later.length) {
        return [1, Math.min(...later)];
    }
    const starts = [...row.slots, ...row.bands].map((slot) => slot.entry.item.timestart);
    return [2, starts.length ? Math.min(...starts) : Number.MAX_SAFE_INTEGER];
};

/**
 * Rows in the order: by rank, then by name.
 *
 * @param {Array} rows The rows.
 * @param {number} now The instant, in seconds.
 * @param {string|undefined} language The language tag.
 * @returns {Array} The rows, sorted.
 */
export const ordered = (rows: Row[], now: number, language: string | undefined): Row[] => [...rows].sort((a, b) => {
    const ra = rankOf(a, now);
    const rb = rankOf(b, now);
    return ra[0] - rb[0] || ra[1] - rb[1] || a.name.localeCompare(b.name, language);
});

/**
 * The answer's lenses by id, or null without lenses.
 *
 * @param {object|undefined} lenses The answer's lenses.
 * @returns {object|null}
 */
export const lensIndex = (lenses: Lenses | undefined): LensIndex | null => (lenses ? {
    items: new Map(lenses.items.map((one) => [one.id, one])),
    hosts: new Map(lenses.hosts.map((one) => [one.id, one])),
    rooms: new Map(lenses.rooms.map((one) => [one.key, one])),
} : null);

/**
 * The events an item clashes with: a core event's lens conflicts, none for anything else.
 *
 * @param {object} item The item.
 * @param {object|null} index The lenses by id ({@see lensIndex()}).
 * @returns {Array} Event ids.
 */
export const conflictsOf = (item: Item, index: LensIndex | null): number[] =>
    (index && item.source === 'core' ? index.items.get(item.id)?.conflicts ?? [] : []);

/**
 * The hosts a lens counts for its conflicts (local\calendar\lenses): the one its provider named, or the course's only
 * contact; co-teachers count for none.
 *
 * @param {object} lens The lens.
 * @returns {Array} User ids.
 */
const countedHosts = (lens: LensItem): number[] => (lens.named || lens.hosts.length === 1 ? lens.hosts : []);

/**
 * The popover's lines about the sessions an item clashes with: each by name with the room it shares, or else the host,
 * in the answer's order. None outside a holder's Guide answer.
 *
 * @param {object} item The item.
 * @param {object|undefined} lenses The answer's lenses.
 * @param {Array} events The answer's items.
 * @param {object} strings The page's strings.
 * @returns {Array} Plain lines.
 */
export const clashesOf = (item: Item, lenses: Lenses | undefined, events: Item[], strings: Strings): string[] => {
    const index = lensIndex(lenses);
    const lens = index && item.source === 'core' ? index.items.get(item.id) : undefined;
    if (!index || !lens || !lens.conflicts.length) {
        return [];
    }
    const others = new Set(lens.conflicts);
    return events.filter((one) => one.source === 'core' && others.has(one.id)).map((one) => {
        const other = index.items.get(one.id);
        const room = other ? lens.rooms.find((key) => other.rooms.includes(key)) : undefined;
        if (room !== undefined) {
            return fill(strings.calendar_guideclashroom, {name: one.name, room: index.rooms.get(room)?.label ?? ''});
        }
        const theirs = other ? countedHosts(other) : [];
        const host = countedHosts(lens).find((id) => theirs.includes(id));
        return fill(strings.calendar_guideclashhost, {
            name: one.name,
            host: host === undefined ? '' : index.hosts.get(host)?.name ?? '',
        });
    });
};

/** A row an item stands in: its id, kind, the course or category it names, and a host's or a room's own name. */
type Place = {id: string, kind: RowKind, ref: number, name?: string, shared?: number, room?: RoomKind};

/**
 * The rows an item stands in. By host: one per host of its lens, each telling how many other hosts share it, or "No
 * host"; by room: one per room of its lens, or the course's row as by course under "No room" ({@see sectionsOf()});
 * otherwise its one row ({@see rowOf()}). An item without a lens (not a core event of a course the viewer holds the
 * Guide in) is in "No host" and in no room.
 *
 * @param {object} item The item.
 * @param {object} input What the rows are built from.
 * @param {object|null} index The lenses by id.
 * @returns {Array}
 */
const placesOf = (item: Item, input: RowsInput, index: LensIndex | null): Place[] => {
    const lens = index && item.source === 'core' ? index.items.get(item.id) : undefined;
    if (index && input.grouping === 'host') {
        const hosts = (lens?.hosts ?? []).filter((id) => index.hosts.has(id));
        if (!hosts.length) {
            return [{id: 'nohost', kind: 'nohost', ref: 0, name: input.strings.calendar_guidenohost}];
        }
        return hosts.map((id) => ({
            id: `host:${id}`,
            kind: 'host',
            ref: id,
            name: index.hosts.get(id)?.name ?? '',
            shared: hosts.length - 1,
        }));
    }
    if (index && input.grouping === 'room') {
        const rooms = (lens?.rooms ?? []).filter((key) => index.rooms.has(key));
        if (rooms.length) {
            return rooms.map((key) => {
                const room = index.rooms.get(key) as LensRoom;
                return {id: `room:${key}`, kind: 'room', ref: 0, name: room.label, room: room.kind};
            });
        }
    }
    return [rowOf(item, input.courses)];
};

/**
 * A row's name.
 *
 * @param {string} kind The row's kind.
 * @param {number} ref The course or category it names.
 * @param {object} input What the rows are built from.
 * @returns {string}
 */
const nameOf = (kind: RowKind, ref: number, input: RowsInput): string => {
    switch (kind) {
        case 'course':
            return input.courses.get(ref)?.fullname ?? '';
        case 'category':
            return fill(input.strings.calendar_guidecategory, input.categories.get(ref)?.name ?? '');
        case 'site':
            return input.strings.calendar_guidesite;
        default:
            return input.strings.calendar_guidemine;
    }
};

/**
 * The day's rows, unordered: each item of the day in its row, as a bar, a point, a room, a band or its row's ground. A
 * quiz's opening with its closing on the day is a bar to it ({@see quizWindows()}). A row with rooms holds them in a
 * lane of their own, its first, and its bars and points in the lanes after it.
 *
 * @param {object} input What the rows are built from.
 * @returns {Array} The rows.
 */
export const rowsOf = (input: RowsInput): Row[] => {
    const rows = new Map<string, {
        kind: RowKind, ref: number, name?: string, room?: RoomKind, timed: Slot[], rooms: Slot[], bands: Slot[],
        ground: Slot | null,
    }>();
    const windows = quizWindows(input.placed, input.iso, input.zone);
    const index = lensIndex(input.lenses);
    input.placed.forEach((given) => {
        const toclose = windows.get(itemKey(given.item));
        const entry = toclose === undefined ? given : {...given, item: {...given.item, timeduration: toclose}};
        const span = minutesIn(entry, input.iso, input.zone);
        if (span === null) {
            return;
        }
        const whole = entry.item.timeduration > 0 && span.from === 0 && span.to === DAY_MINUTES;
        placesOf(entry.item, input, index).forEach((at) => {
            const row = rows.get(at.id)
                || {kind: at.kind, ref: at.ref, name: at.name, room: at.room, timed: [], rooms: [], bands: [], ground: null};
            rows.set(at.id, row);
            const slot: Slot = {
                entry: entry,
                from: span.from,
                to: span.to,
                kind: entry.item.timeduration <= 0 ? 'point' : 'bar',
                lane: 0,
                ...(at.shared ? {shared: at.shared} : {}),
            };
            if (isRoom(entry.item)) {
                row.rooms.push({...slot, kind: 'room'});
            } else if (whole && entry.item.source === 'course' && row.ground === null) {
                row.ground = {...slot, kind: 'band'};
            } else if (whole) {
                row.bands.push({...slot, kind: 'band', lane: row.bands.length});
            } else {
                row.timed.push(slot);
            }
        });
    });
    return [...rows.entries()].map(([id, row]) => {
        const laid = lanesOf(row.timed, input.unit ?? 0);
        const shift = row.rooms.length ? 1 : 0;
        const timed = row.timed.length ? laid.slots.map((slot) => ({...slot, lane: slot.lane + shift})) : [];
        const items = [...row.rooms, ...row.timed, ...row.bands, ...(row.ground ? [row.ground] : [])]
            .map((slot) => slot.entry.item);
        const clashing = index ? items.filter((item) => conflictsOf(item, index).length > 0).length : 0;
        return {
            id: id,
            kind: row.kind,
            name: row.name ?? nameOf(row.kind, row.ref, input),
            slots: [...row.rooms, ...timed],
            bands: row.bands,
            ground: row.ground,
            lanes: row.timed.length ? laid.lanes + shift : Math.max(1, shift),
            keys: KEYS.filter((key) => items.some((item) => item.key === key)),
            count: items.length,
            ...(clashing > 0 ? {conflicts: clashing} : {}),
            ...(row.room ? {room: row.room} : {}),
        };
    });
};

/**
 * The day's sections. By course, one section with no head holding every row in order. By host, one section: the hosts'
 * rows in order, then "No host" (and any row of another kind) last. By room, the rooms' rows in order, then a section
 * "No room", folded at first, holding the rest by course. By category, one foldable section per category of the rows'
 * courses (and of the category events), its own events as its head row and its courses' rows under it, in order; the
 * sections ordered by their first row; the site's and the viewer's rows in a last section "Site and mine". A category
 * the answer does not name keeps its id and an empty name.
 *
 * @param {Array} rows The rows (rowsOf()).
 * @param {string} grouping The grouping.
 * @param {object} input What the rows were built from.
 * @returns {Array} The sections.
 */
export const sectionsOf = (rows: Row[], grouping: Grouping, input: RowsInput): Section[] => {
    if (grouping === 'course') {
        return rows.length ? [{id: '', name: '', head: null, rows: ordered(rows, input.now, input.language)}] : [];
    }
    if (grouping === 'host') {
        const hosts = ordered(rows.filter((row) => row.kind === 'host'), input.now, input.language);
        const nohost = rows.filter((row) => row.kind !== 'host');
        return rows.length ? [{id: '', name: '', head: null, rows: [...hosts, ...nohost]}] : [];
    }
    if (grouping === 'room') {
        const sections: Section[] = [];
        const taken = rows.filter((row) => row.kind === 'room');
        const free = rows.filter((row) => row.kind !== 'room');
        if (taken.length) {
            sections.push({id: '', name: '', head: null, rows: ordered(taken, input.now, input.language)});
        }
        if (free.length) {
            sections.push({
                id: 'noroom',
                name: input.strings.calendar_guidenoroom,
                head: null,
                rows: ordered(free, input.now, input.language),
                foldable: true,
                folded: true,
            });
        }
        return sections;
    }
    const byCategory = new Map<number, {head: Row | null, rows: Row[]}>();
    const rest: Row[] = [];
    /**
     * The section of a category, made on first use.
     *
     * @param {number} id The category.
     * @returns {object}
     */
    const sectionOf = (id: number): {head: Row | null, rows: Row[]} => {
        const section = byCategory.get(id) || {head: null, rows: []};
        byCategory.set(id, section);
        return section;
    };
    rows.forEach((row) => {
        if (row.kind === 'category') {
            sectionOf(Number(row.id.slice('category:'.length))).head = row;
        } else if (row.kind === 'course') {
            const course = input.courses.get(Number(row.id.slice('course:'.length)));
            sectionOf(course?.categoryid ?? 0).rows.push(row);
        } else {
            rest.push(row);
        }
    });
    const sections: Section[] = [...byCategory.entries()].map(([id, section]) => ({
        id: `category:${id}`,
        name: input.categories.get(id)?.name ?? '',
        head: section.head,
        rows: ordered(section.rows, input.now, input.language),
        foldable: true,
    }));
    /**
     * A section's first row, its head counted, for the sections' order.
     *
     * @param {object} section The section.
     * @returns {object}
     */
    const first = (section: Section): Row => ordered([...(section.head ? [section.head] : []), ...section.rows],
        input.now, input.language)[0];
    sections.sort((a, b) => {
        const ra = rankOf(first(a), input.now);
        const rb = rankOf(first(b), input.now);
        return ra[0] - rb[0] || ra[1] - rb[1] || a.name.localeCompare(b.name, input.language);
    });
    if (rest.length) {
        sections.push({
            id: 'rest',
            name: input.strings.calendar_guidesiteandmine,
            head: null,
            rows: ordered(rest, input.now, input.language),
            foldable: true,
        });
    }
    return sections;
};

/**
 * Where the scroller opens, as the unit at the start of the view: on today, now {@see NOW_INSET} units from the start;
 * on another day the first timed item {@see NOW_INSET} units from the start, so the first view is never an empty
 * morning; 08:00 on a day with no timed item.
 *
 * @param {string} iso The day shown.
 * @param {string} today Today.
 * @param {number} now The instant, in seconds.
 * @param {object} zone The viewer's timezone reader.
 * @param {Array} rows The day's rows.
 * @returns {number} The unit.
 */
export const openingUnit = (iso: string, today: string, now: number, zone: Zone, rows: Row[]): number => {
    if (iso === today && zone.day(now) === iso) {
        return Math.max(0, Math.floor(zone.minutes(now) / UNIT) - NOW_INSET);
    }
    const starts = rows.flatMap((row) => row.slots.map((slot) => slot.from));
    if (!starts.length) {
        return MORNING;
    }
    return Math.max(0, Math.floor(Math.min(...starts) / UNIT) - NOW_INSET);
};

/**
 * Where now falls on the day's axis, in minutes; null when the instant is not on the day.
 *
 * @param {string} iso The day shown.
 * @param {number} now The instant, in seconds.
 * @param {object} zone The viewer's timezone reader.
 * @returns {number|null}
 */
export const nowMinutes = (iso: string, now: number, zone: Zone): number | null =>
    (zone.day(now) === iso ? zone.minutes(now) : null);

/** Where the keyboard stands: a row among the rows drawn, and an item of it. */
export type GuideCursor = {row: number, index: number};

/**
 * Where a key moves the keyboard over the rows' items, or null when it moves nothing. Left and Right walk the row's
 * items; Home and End go to its first and last; Up and Down go to the nearest row that has items, to its item nearest
 * in time.
 *
 * @param {string} key The key.
 * @param {object} at Where the keyboard stands.
 * @param {Array} stops Each row's items' start minutes, in the order the arrows walk them.
 * @returns {object|null}
 */
export const moveInGuide = (key: string, at: GuideCursor, stops: number[][]): GuideCursor | null => {
    const items = stops[at.row] || [];
    switch (key) {
        case 'ArrowLeft':
            return at.index > 0 ? {row: at.row, index: at.index - 1} : null;
        case 'ArrowRight':
            return at.index + 1 < items.length ? {row: at.row, index: at.index + 1} : null;
        case 'Home':
            return items.length ? {row: at.row, index: 0} : null;
        case 'End':
            return items.length ? {row: at.row, index: items.length - 1} : null;
        case 'ArrowUp':
        case 'ArrowDown': {
            const step = key === 'ArrowUp' ? -1 : 1;
            let row = at.row + step;
            while (row >= 0 && row < stops.length && stops[row].length === 0) {
                row += step;
            }
            if (row < 0 || row >= stops.length) {
                return null;
            }
            const minutes = items[at.index] ?? 0;
            let best = 0;
            stops[row].forEach((stop, index) => {
                if (Math.abs(stop - minutes) < Math.abs(stops[row][best] - minutes)) {
                    best = index;
                }
            });
            return {row: row, index: best};
        }
        default:
            return null;
    }
};
