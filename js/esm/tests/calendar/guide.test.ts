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
 * Tests for the Guide's pure arithmetic: its address, the unit and the scale, positions and clipping, states, rows by
 * grouping, lanes, the order, the opening position and the keyboard.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {zone} from '../../src/calendar/days';
import {
    DAY_MINUTES,
    LABEL_PX,
    MORNING,
    POINT_PX,
    UNITS,
    boxOf,
    groupingOf,
    guideZoomOf,
    labelStep,
    lanesOf,
    minutesIn,
    momentLabel,
    momentOf,
    moveInGuide,
    openingUnit,
    readGuide,
    rowOf,
    rowsOf,
    scaleOf,
    sectionsOf,
    unitPx,
    withGuide,
} from '../../src/calendar/guide';
import type {RowsInput, Slot} from '../../src/calendar/guide';
import {place} from '../../src/calendar/layout';
import type {Course, Item} from '../../src/calendar/model';
import type {Strings} from '../../src/calendar/strings';
import {TRACK, dayWidth, trackOf} from '../../src/calendar/trails';
import {readSpan} from '../../src/calendar/weeks';
import {STRINGS, at, item} from './fixture';

/** The day the tests draw. */
const DAY = '2026-11-17';

/** UTC, so an instant's minutes are its hour's. */
const UTC = zone('UTC', 'en');

/** The fixture's strings. */
const strings = STRINGS as unknown as Strings;

/**
 * A course of the answer's dictionary.
 *
 * @param {number} id The course.
 * @param {number} categoryid Its category.
 * @param {string} fullname Its name.
 * @returns {object}
 */
const course = (id: number, categoryid: number, fullname: string): Course => ({
    id: id, fullname: fullname, shortname: `C${id}`, categoryid: categoryid, url: `https://example.com/course/${id}`,
    image: '', model: 0, modality: 0, city: '', venue: '', landingurl: '', enrolled: true, participants: null, join: '',
});

/** Two courses in two categories. */
const COURSES = new Map([[11, course(11, 3, 'Fundamentos')], [12, course(12, 5, 'Prática')]]);

/** The categories. */
const CATEGORIES = new Map([[3, {id: 3, name: 'Gestão', bg: '', ink: ''}], [5, {id: 5, name: 'Docência', bg: '', ink: ''}]]);

/**
 * What the rows are built from, over these items at an instant.
 *
 * @param {Array} items The items.
 * @param {number} now The instant.
 * @returns {object}
 */
const input = (items: Item[], now = at(DAY, 10)): RowsInput => ({
    placed: place(items, UTC),
    iso: DAY,
    zone: UTC,
    now: now,
    courses: COURSES,
    categories: CATEGORIES,
    strings: strings,
    language: 'en',
});

/**
 * A bar or a point for the lanes.
 *
 * @param {number} id The item.
 * @param {number} from Its start, minutes.
 * @param {number} to Its end, minutes.
 * @returns {object}
 */
const slot = (id: number, from: number, to: number): Slot => ({
    entry: place([item({id: id})], UTC)[0],
    from: from,
    to: to,
    kind: from === to ? 'point' : 'bar',
    lane: 0,
});

describe('the address', () => {
    test('an unknown grouping or zoom reads as the default', () => {
        expect(groupingOf('category')).toBe('category');
        ['Category', 'categories', '', null, undefined, 1, 'course'].forEach((value) => {
            expect(groupingOf(value)).toBe('course');
        });
        expect(guideZoomOf('3h')).toBe('3h');
        expect(guideZoomOf('24h')).toBe('24h');
        ['5h', '3H', 'week', 'day', '', null, 24].forEach((value) => {
            expect(guideZoomOf(value)).toBe('5h');
        });
        expect(readGuide('https://x.test/c?view=guide&group=evil&zoom=99h')).toEqual({group: 'course', zoom: '5h'});
        expect(readGuide('https://x.test/c?view=guide&group=category&zoom=24h')).toEqual({group: 'category', zoom: '24h'});
    });

    test('only what differs from the defaults is written', () => {
        const base = 'https://x.test/c?view=guide&day=2026-11-17&group=category&zoom=3h';
        const plain = new URL(withGuide(base, {group: 'course', zoom: '5h'}));
        expect(plain.searchParams.has('group')).toBe(false);
        expect(plain.searchParams.has('zoom')).toBe(false);
        expect(plain.searchParams.get('day')).toBe(DAY);
        const written = new URL(withGuide(plain.toString(), {group: 'category', zoom: '24h'}));
        expect(written.searchParams.get('group')).toBe('category');
        expect(written.searchParams.get('zoom')).toBe('24h');
    });

    test('view=guide is the Guide only on a page that offers it', () => {
        const href = 'https://x.test/c?view=guide&day=2026-11-20';
        expect(readSpan(href, 0, '2026-11', DAY, false, true)).toEqual({view: 'guide', day: '2026-11-20'});
        expect(readSpan(href, 0, '2026-11', DAY, true, false)).toEqual({view: 'month', month: '2026-11'});
        // A day that is no day reads as the month's opening day, as the day view's.
        expect(readSpan('https://x.test/c?view=guide&day=nope', 0, '2026-11', DAY, false, true))
            .toEqual({view: 'guide', day: DAY});
    });
});

describe('the scale', () => {
    test('a unit is the frame less the still column, over the zoom\'s quarters', () => {
        expect(unitPx(1502, '5h')).toBe(60);
        expect(unitPx(1502, '3h')).toBe(100);
        expect(unitPx(1502 - 1200 + 960, '24h')).toBe(10);
        // Never narrower than the floor.
        expect(unitPx(320, '24h')).toBe(4);
    });

    test('the scroller\'s arithmetic reads the 300px column and the unit', () => {
        const unit = 37.5;
        const scale = scaleOf(unit);
        const total = LABEL_PX + 96 * unit;
        const track = trackOf(0, total, 1200, 96, dayWidth(scale));
        expect(track.pitch).toBeCloseTo(unit, 6);
        expect(TRACK.label / scale).toBeCloseTo(LABEL_PX / unit, 6);
    });

    test('the axis names the time with room between the names', () => {
        expect(labelStep(60)).toBe(2);
        expect(labelStep(10)).toBe(8);
        expect(labelStep(4)).toBe(12);
    });
});

describe('positions and states', () => {
    test('an item\'s minutes in the day, clipped to it', () => {
        const [bar, early, late, point, away] = place([
            item({id: 1, timestart: at(DAY, 9), timeduration: 5400}),
            item({id: 2, timestart: at('2026-11-16', 22), timeduration: 4 * 3600}),
            item({id: 3, timestart: at(DAY, 23), timeduration: 3 * 3600}),
            item({id: 4, timestart: at(DAY, 14), timeduration: 0}),
            item({id: 5, timestart: at('2026-11-18', 9), timeduration: 3600}),
        ], UTC);
        expect(minutesIn(bar, DAY, UTC)).toEqual({from: 540, to: 630});
        expect(minutesIn(early, DAY, UTC)).toEqual({from: 0, to: 120});
        expect(minutesIn(late, DAY, UTC)).toEqual({from: 1380, to: DAY_MINUTES});
        expect(minutesIn(point, DAY, UTC)).toEqual({from: 840, to: 840});
        expect(minutesIn(away, DAY, UTC)).toBeNull();
    });

    test('the states are the clock\'s', () => {
        const one = item({id: 1, timestart: at(DAY, 9), timeduration: 7200});
        expect(momentOf(one, at(DAY, 8))).toEqual({state: 'later', progress: 0, soon: 60});
        expect(momentOf(one, at(DAY, 7))).toEqual({state: 'later', progress: 0, soon: null});
        expect(momentOf(one, at(DAY, 10))).toEqual({state: 'now', progress: 0.5, soon: null});
        expect(momentOf(one, at(DAY, 11))).toEqual({state: 'ended', progress: 1, soon: null});
        const due = item({id: 2, timestart: at(DAY, 9), timeduration: 0});
        expect(momentOf(due, at(DAY, 10)).state).toBe('ended');
        expect(momentOf(due, at(DAY, 9) - 30).soon).toBe(1);
        // At its own instant a point has happened: never "in 1 min" for something due now.
        expect(momentOf(due, at(DAY, 9))).toEqual({state: 'ended', progress: 1, soon: null});
        expect(momentOf(due, at(DAY, 9) - 1)).toEqual({state: 'later', progress: 0, soon: 1});
        expect(momentLabel(momentOf(one, at(DAY, 8)), strings)).toBe('In 60 min');
        expect(momentLabel(momentOf(one, at(DAY, 7)), strings)).toBe(STRINGS.calendar_guidescheduled);
        expect(momentLabel(momentOf(one, at(DAY, 10)), strings)).toBe(STRINGS.calendar_guidenowon);
        expect(momentLabel(momentOf(one, at(DAY, 12)), strings)).toBe(STRINGS.calendar_guideended);
    });
});

describe('rows', () => {
    test('an item\'s row: the site, its category, its course in the answer, else mine', () => {
        expect(rowOf(item({id: 1, key: 'site'}), COURSES).id).toBe('site');
        expect(rowOf(item({id: 2, key: 'category', categoryid: 5}), COURSES).id).toBe('category:5');
        expect(rowOf(item({id: 3, key: 'course', courseid: 11}), COURSES).id).toBe('course:11');
        expect(rowOf(item({id: 4, key: 'group', courseid: 12}), COURSES).id).toBe('course:12');
        // A course the answer does not name is no row of its own: the viewer's.
        expect(rowOf(item({id: 5, key: 'course', courseid: 99}), COURSES).id).toBe('mine');
        expect(rowOf(item({id: 6, key: 'user', courseid: 0}), COURSES).id).toBe('mine');
    });

    test('bars stack into lanes, the longest first on a tie; a point holds a unit', () => {
        const laid = lanesOf([slot(1, 540, 600), slot(2, 540, 720), slot(3, 600, 660), slot(4, 730, 730), slot(5, 735, 800)]);
        const lane = (id: number) => laid.slots.find((one) => one.entry.item.id === id)?.lane;
        expect(laid.lanes).toBe(2);
        expect(lane(2)).toBe(0);
        expect(lane(1)).toBe(1);
        expect(lane(3)).toBe(1);
        expect(lane(4)).toBe(0);
        // The point at 12:10 holds its lane until 12:25: the bar at 12:15 goes to the next.
        expect(lane(5)).toBe(1);
        expect(lanesOf([]).lanes).toBe(1);
    });

    test('a whole day is a band; an event course over it is its row\'s ground', () => {
        const rows = rowsOf(input([
            item({id: 1, key: 'course', courseid: 11, timestart: at(DAY, 9), timeduration: 3600}),
            item({id: 2, key: 'open', source: 'course', courseid: 11, timestart: at('2026-11-10'), timeduration: 20 * 86400}),
            item({id: 3, key: 'course', courseid: 11, timestart: at(DAY), timeduration: 86400}),
            item({id: 4, key: 'activity', courseid: 11, timestart: at(DAY, 14), timeduration: 0}),
        ]));
        expect(rows).toHaveLength(1);
        const [row] = rows;
        expect(row.name).toBe('Fundamentos');
        expect(row.ground?.entry.item.id).toBe(2);
        expect(row.bands.map((one) => one.entry.item.id)).toEqual([3]);
        expect(row.slots.map((one) => [one.entry.item.id, one.kind])).toEqual([[1, 'bar'], [4, 'point']]);
        expect(row.keys).toEqual(['course', 'activity', 'open']);
        expect(row.count).toBe(4);
    });

    test('by course: on now first, then the soonest, then the rest', () => {
        const items = [
            item({id: 1, key: 'course', courseid: 12, timestart: at(DAY, 8), timeduration: 3600}),
            item({id: 2, key: 'site', timestart: at(DAY, 13), timeduration: 3600}),
            item({id: 3, key: 'course', courseid: 11, timestart: at(DAY, 9), timeduration: 7200}),
            item({id: 4, key: 'user', timestart: at(DAY, 11), timeduration: 3600}),
        ];
        const given = input(items);
        const sections = sectionsOf(rowsOf(given), 'course', given);
        expect(sections).toHaveLength(1);
        expect(sections[0].head).toBeNull();
        expect(sections[0].rows.map((row) => row.id)).toEqual(['course:11', 'mine', 'site', 'course:12']);
        expect(sectionsOf([], 'course', given)).toEqual([]);
    });

    test('by category: a section per category, its own events its head, the site and mine last', () => {
        const items = [
            item({id: 1, key: 'course', courseid: 12, timestart: at(DAY, 10), timeduration: 3600}),
            item({id: 2, key: 'site', timestart: at(DAY, 9), timeduration: 7200}),
            item({id: 3, key: 'course', courseid: 11, timestart: at(DAY, 15), timeduration: 3600}),
            item({id: 4, key: 'category', categoryid: 3, timestart: at(DAY, 16), timeduration: 3600}),
        ];
        const given = input(items);
        const sections = sectionsOf(rowsOf(given), 'category', given);
        expect(sections.map((one) => [one.id, one.name])).toEqual([
            ['category:5', 'Docência'],
            ['category:3', 'Gestão'],
            ['rest', STRINGS.calendar_guidesiteandmine],
        ]);
        expect(sections[1].head?.name).toBe('Category: Gestão');
        expect(sections[1].rows.map((row) => row.id)).toEqual(['course:11']);
        expect(sections[2].rows.map((row) => row.id)).toEqual(['site']);
    });

    test('the day opens on now on today, else on its first timed item, else the morning', () => {
        const morning = rowsOf(input([item({id: 1, key: 'site', timestart: at('2026-11-18', 6), timeduration: 3600})]));
        expect(openingUnit(DAY, DAY, at(DAY, 14) + 20 * 60, UTC, [])).toBe(56 + 1 - 2);
        expect(openingUnit('2026-11-18', DAY, at(DAY, 14), UTC, [])).toBe(MORNING);
        const other = {...input([item({id: 1, key: 'site', timestart: at('2026-11-18', 6), timeduration: 3600})])};
        expect(morning).toHaveLength(0);
        expect(openingUnit('2026-11-18', DAY, at(DAY, 14), UTC, rowsOf({...other, iso: '2026-11-18'}))).toBe(24 - 2);
        // A first item after the morning opens the view on it, never on an empty 08:00.
        const late = {...input([item({id: 1, key: 'site', timestart: at('2026-11-18', 14), timeduration: 3600})])};
        expect(openingUnit('2026-11-18', DAY, at(DAY, 9), UTC, rowsOf({...late, iso: '2026-11-18'}))).toBe(56 - 2);
        // One at midnight cannot open before the day's start.
        const early = {...input([item({id: 1, key: 'site', timestart: at('2026-11-18', 0), timeduration: 3600})])};
        expect(openingUnit('2026-11-18', DAY, at(DAY, 9), UTC, rowsOf({...early, iso: '2026-11-18'}))).toBe(0);
        expect(openingUnit(DAY, DAY, at(DAY, 0) + 10 * 60, UTC, [])).toBe(0);
    });
});

describe('an item\'s box', () => {
    test('a bar stands on its time, a unit at least', () => {
        expect(boxOf(slot(1, 540, 600), 10)).toEqual({at: 36, length: 4});
        expect(boxOf(slot(1, 540, 545), 10)).toEqual({at: 36, length: 1});
    });

    test('a point is a box of POINT_PX centred on its instant', () => {
        const box = boxOf(slot(1, 600, 600), 5);
        expect(box.length * 5).toBeCloseTo(POINT_PX);
        expect((box.at + box.length / 2) * 5).toBeCloseTo(600 / 15 * 5);
        // At a wide unit the box is a unit, still centred on the instant's first 11px.
        expect(boxOf(slot(1, 600, 600), 75)).toEqual({at: 40 - 11 / 75, length: 1});
    });

    test('no box runs past the day, at either edge', () => {
        const late = boxOf(slot(1, 1439, 1439), 5.906);
        expect(late.at + late.length).toBeCloseTo(UNITS);
        expect(boxOf(slot(1, 0, 0), 5.906).at).toBe(0);
        const last = boxOf(slot(1, 1435, 1440), 5.906);
        expect(last.at + last.length).toBeLessThanOrEqual(UNITS);
    });
});

describe('the keyboard', () => {
    const stops = [[540, 600, 900], [], [620, 1000]];

    test('along a row and to the ends', () => {
        expect(moveInGuide('ArrowRight', {row: 0, index: 0}, stops)).toEqual({row: 0, index: 1});
        expect(moveInGuide('ArrowRight', {row: 0, index: 2}, stops)).toBeNull();
        expect(moveInGuide('ArrowLeft', {row: 0, index: 0}, stops)).toBeNull();
        expect(moveInGuide('End', {row: 0, index: 0}, stops)).toEqual({row: 0, index: 2});
        expect(moveInGuide('Home', {row: 2, index: 1}, stops)).toEqual({row: 2, index: 0});
        expect(moveInGuide('a', {row: 0, index: 0}, stops)).toBeNull();
    });

    test('across rows, past an empty one, to the item nearest in time', () => {
        expect(moveInGuide('ArrowDown', {row: 0, index: 1}, stops)).toEqual({row: 2, index: 0});
        expect(moveInGuide('ArrowDown', {row: 0, index: 2}, stops)).toEqual({row: 2, index: 1});
        expect(moveInGuide('ArrowUp', {row: 2, index: 1}, stops)).toEqual({row: 0, index: 2});
        expect(moveInGuide('ArrowUp', {row: 0, index: 0}, stops)).toBeNull();
        expect(moveInGuide('ArrowDown', {row: 2, index: 0}, stops)).toBeNull();
    });
});
