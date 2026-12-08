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
 * grouping, lanes, the order, the opening position and the keyboard; the rooms, their marks and a quiz's window.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {zone} from '../../src/calendar/days';
import {
    DAY_MINUTES,
    GUIDE_ALL,
    LABEL_PX,
    MORNING,
    POINT_PX,
    ROOM_GAP,
    ROOM_INSET,
    ROOM_PX,
    UNITS,
    addedNote,
    boxOf,
    clashesOf,
    cmidOf,
    conflictsOf,
    defaultGrouping,
    drawnGrouping,
    groupingOf,
    guideOf,
    guideZoomOf,
    isRoom,
    LABEL_CHAR_PX,
    LABEL_PAD_PX,
    axisLabel,
    clockLabel,
    hasDayPeriod,
    labelStep,
    labelWidth,
    lanesOf,
    lensIndex,
    minutesIn,
    momentLabel,
    momentOf,
    moveInGuide,
    openingUnit,
    ordered,
    outside,
    quizWindows,
    readGuide,
    roomMarks,
    roomMomentOf,
    rowOf,
    rowsOf,
    scaleOf,
    sectionsOf,
    unitPx,
    withGuide,
} from '../../src/calendar/guide';
import type {RoomMark, RowsInput, Slot} from '../../src/calendar/guide';
import {place} from '../../src/calendar/layout';
import type {Course, Item, Lenses} from '../../src/calendar/model';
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
        expect(groupingOf('course', 'category')).toBe('course');
        ['Category', 'categories', '', null, undefined, 1].forEach((value) => {
            expect(groupingOf(value)).toBe('course');
            expect(groupingOf(value, 'category')).toBe('category');
        });
        expect(guideZoomOf('3h')).toBe('3h');
        expect(guideZoomOf('24h')).toBe('24h');
        ['5h', '3H', 'week', 'day', '', null, 24].forEach((value) => {
            expect(guideZoomOf(value)).toBe('5h');
        });
        expect(readGuide('https://x.test/c?view=guide&group=evil&zoom=99h')).toEqual({group: 'course', zoom: '5h'});
        expect(readGuide('https://x.test/c?view=guide&group=category&zoom=24h')).toEqual({group: 'category', zoom: '24h'});
    });

    test('a holder\'s rows are by category unless the address names the course rows', () => {
        expect(defaultGrouping(true)).toBe('category');
        expect(defaultGrouping(false)).toBe('course');
        expect(guideOf({offered: true, group: '', zoom: '', holder: true}).nav.group).toBe('category');
        expect(guideOf({offered: true, group: 'course', zoom: '', holder: true}).nav.group).toBe('course');
        expect(guideOf({offered: true, group: '', zoom: ''}).nav.group).toBe('course');
        expect(readGuide('https://x.test/c?view=guide', 'category')).toEqual({group: 'category', zoom: '5h'});
        const base = 'https://x.test/c?view=guide&day=2026-11-17';
        expect(new URL(withGuide(base, {group: 'category', zoom: '5h'}, 'category')).searchParams.has('group')).toBe(false);
        expect(new URL(withGuide(base, {group: 'course', zoom: '5h'}, 'category')).searchParams.get('group')).toBe('course');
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

    test('the axis names the time as often as its widest name fits', () => {
        // English: "10:30 PM" asks 76px, a short whole hour ("10 PM") 53.5px.
        expect(labelWidth('en', false)).toBe(8 * LABEL_CHAR_PX + LABEL_PAD_PX);
        expect(labelWidth('en', true)).toBe(5 * LABEL_CHAR_PX + LABEL_PAD_PX);
        expect(labelStep(60, 'en')).toBe(2);
        expect(labelStep(28.5, 'en')).toBe(4);
        expect(labelStep(10, 'en')).toBe(8);
        expect(labelStep(6, 'en')).toBe(12);
        expect(labelStep(4, 'en')).toBe(24);
        // A 24-hour clock is shorter: "22:30" fits in a half hour of 57px.
        expect(labelStep(28.5, 'pt-BR')).toBe(2);
    });

    test('a whole hour drops its minutes only where the clock names a day period', () => {
        const plain = (text: string): string => text.replace(/\s/g, ' ');
        expect(hasDayPeriod('en')).toBe(true);
        expect(hasDayPeriod('pt-BR')).toBe(false);
        expect(plain(clockLabel(22 * 60 + 30, 'en'))).toBe('10:30 PM');
        expect(plain(clockLabel(22 * 60, 'en', true))).toBe('10 PM');
        expect(plain(clockLabel(22 * 60 + 37, 'en', true))).toBe('10:37 PM');
        expect(clockLabel(22 * 60, 'pt-BR', true)).toBe('22:00');
        expect(clockLabel(9 * 60 + 5.9, 'pt-BR')).toBe('09:05');
        expect(plain(axisLabel(88, 'en', true))).toBe('10 PM');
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

    test('given a unit\'s width, a point holds the minutes its box covers on both sides', () => {
        const point = (id: number, at: number): Slot => ({...slot(id, at, at), kind: 'point'});
        // A bar 15:00-17:00 and a point at 17:00 touch in minutes: alone, they share a lane.
        const pair = [slot(1, 900, 1020), point(2, 1020)];
        expect(lanesOf(pair).lanes).toBe(1);
        // At any width the point's box reaches back over the bar's end, so it takes the next lane.
        [unitPx(1200, '3h'), unitPx(1200, '5h'), unitPx(1200, '24h')].forEach((unit) => {
            const laid = lanesOf(pair, unit);
            expect(laid.lanes).toBe(2);
            const boxes = laid.slots.map((one) => ({lane: one.lane, ...boxOf(one, unit)}));
            expect(boxes[0].lane).not.toBe(boxes[1].lane);
        });
        // Well clear of the bar, the point keeps the bar's lane.
        expect(lanesOf([slot(1, 900, 1020), point(2, 1080)], unitPx(1200, '5h')).lanes).toBe(1);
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
        expect(sections[1].head?.name).toBe('Course category: Gestão');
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

/**
 * A room of course 11: a BigBlueButton opening with no duration.
 *
 * @param {number} id The item.
 * @param {number} timestart Its opening.
 * @param {object} more What differs.
 * @returns {object}
 */
const room = (id: number, timestart: number, more: Partial<Item> = {}): Item => item({
    id: id, key: 'activity', courseid: 11, modulename: 'bigbluebuttonbn', instance: id, eventtype: 'meeting_start',
    timestart: timestart, timeduration: 0, url: `https://example.com/mod/bigbluebuttonbn/view.php?id=${id + 100}`, ...more,
});

/**
 * A quiz event of course 11 with no duration.
 *
 * @param {number} id The item.
 * @param {number} instance The quiz.
 * @param {string} type Its event type, open or close.
 * @param {number} timestart Its instant.
 * @returns {object}
 */
const quiz = (id: number, instance: number, type: string, timestart: number): Item => item({
    id: id, key: 'activity', courseid: 11, modulename: 'quiz', instance: instance, eventtype: type, timestart: timestart,
    timeduration: 0, url: `https://example.com/mod/quiz/view.php?id=${id + 100}`,
});

/**
 * Whether no two marks overlap: each starts at least the gap after the previous one's end, in x order.
 *
 * @param {Array} marks The marks.
 * @returns {boolean}
 */
const apart = (marks: RoomMark[]): boolean => {
    const xs = marks.map((mark) => mark.x).sort((a, b) => a - b);
    return xs.every((x, index) => index === 0 || x >= xs[index - 1] + ROOM_PX + ROOM_GAP - 1e-9);
};

describe('a row\'s items out of view', () => {
    it('counts the items wholly before and after the units in view, each way\'s nearest as the unit to go to', () => {
        // In view: 10:00 to 13:59 (units 40 to 55).
        const stops: Slot[] = [
            slot(1, 480, 540),
            slot(2, 540, 600),
            slot(3, 570, 660),
            slot(4, 840, 840),
            slot(5, 900, 960),
            slot(6, 1200, 1200),
        ];
        expect(outside(stops, 40, 55)).toEqual({before: 2, after: 3, back: 34, ahead: 54});
        // The control: with the whole day in view nothing is out of it.
        expect(outside(stops, 0, UNITS - 1)).toEqual({before: 0, after: 0, back: null, ahead: null});
    });

    it('takes a point at its minute, never a band, and a room only after the view', () => {
        const point = slot(1, 599, 599);
        expect(outside([point], 40, 55)).toEqual({before: 1, after: 0, back: 37, ahead: null});
        expect(outside([{...point, from: 600, to: 600}], 40, 55)).toEqual({before: 0, after: 0, back: null, ahead: null});
        expect(outside([{...slot(2, 0, 1440), kind: 'band'}], 50, 55))
            .toEqual({before: 0, after: 0, back: null, ahead: null});
        const room = {...slot(3, 480, 480), kind: 'room' as const};
        expect(outside([room], 40, 55)).toEqual({before: 0, after: 0, back: null, ahead: null});
        expect(outside([{...room, from: 900, to: 900}], 40, 55)).toEqual({before: 0, after: 1, back: null, ahead: 58});
        // Near the day's start the unit to go to is never under the first.
        expect(outside([slot(4, 0, 15)], 40, 55)).toEqual({before: 1, after: 0, back: 0, ahead: null});
    });
});

describe('rooms', () => {
    test('a room is a room module\'s opening of core\'s with no duration', () => {
        expect(isRoom(room(1, at(DAY, 9)))).toBe(true);
        expect(isRoom(room(1, at(DAY, 9), {modulename: 'jitsi', eventtype: 'open'}))).toBe(true);
        // The controls: a window the server gave, another event of the module, another module, another source.
        expect(isRoom(room(1, at(DAY, 9), {timeduration: 5400}))).toBe(false);
        expect(isRoom(room(1, at(DAY, 9), {eventtype: 'expectcompletionon'}))).toBe(false);
        expect(isRoom(room(1, at(DAY, 9), {modulename: 'quiz', eventtype: 'open'}))).toBe(false);
        expect(isRoom(room(1, at(DAY, 9), {modulename: 'jitsi', eventtype: 'meeting_start'}))).toBe(false);
        expect(isRoom(room(1, at(DAY, 9), {source: 'course'}))).toBe(false);
        expect(isRoom(room(1, at(DAY, 9), {modulename: 'hasOwnProperty', eventtype: 'meeting_start'}))).toBe(false);
    });

    test('a room\'s course module is its own page\'s id, and nothing else', () => {
        expect(cmidOf(room(1, at(DAY, 9)))).toBe(101);
        expect(cmidOf(room(1, at(DAY, 9), {url: 'https://example.com/mod/quiz/view.php?id=5'}))).toBe(0);
        expect(cmidOf(room(1, at(DAY, 9), {url: 'https://example.com/mod/bigbluebuttonbn/view.php'}))).toBe(0);
        expect(cmidOf(room(1, at(DAY, 9), {url: 'https://example.com/mod/bigbluebuttonbn/view.php?id=4x'}))).toBe(0);
        expect(cmidOf(room(1, at(DAY, 9), {url: 'https://example.com/mod/bigbluebuttonbn/view.php?id=-3'}))).toBe(0);
        expect(cmidOf(room(1, at(DAY, 9), {url: ''}))).toBe(0);
    });

    test('a room is open from its opening on, and later before it', () => {
        expect(roomMomentOf(room(1, at(DAY, 9)), at(DAY, 10)).state).toBe('now');
        expect(roomMomentOf(room(1, at(DAY, 9)), at(DAY, 9)).state).toBe('now');
        // The control: the same instant as a plain point has ended.
        expect(momentOf(room(1, at(DAY, 9)), at(DAY, 10)).state).toBe('ended');
        expect(roomMomentOf(room(1, at(DAY, 11)), at(DAY, 10) + 1800)).toEqual({state: 'later', progress: 0, soon: 30});
    });

    test('a row with rooms holds them in its first lane, and its other items in the lanes after', () => {
        const rows = rowsOf(input([
            room(1, at(DAY, 9)),
            room(2, at(DAY, 9) + 600),
            item({id: 3, key: 'course', courseid: 11, timestart: at(DAY, 9), timeduration: 3600}),
            item({id: 4, key: 'course', courseid: 11, timestart: at(DAY, 9), timeduration: 1800}),
            item({id: 5, key: 'site', timestart: at(DAY, 9), timeduration: 3600}),
        ]));
        const course = rows.find((row) => row.id === 'course:11');
        const site = rows.find((row) => row.id === 'site');
        const lanes = (ids: number[]) => ids.map((id) => course?.slots.find((slot) => slot.entry.item.id === id)?.lane);
        expect(course?.slots.filter((slot) => slot.kind === 'room').map((slot) => slot.entry.item.id)).toEqual([1, 2]);
        expect(lanes([1, 2, 3, 4])).toEqual([0, 0, 1, 2]);
        expect(course?.lanes).toBe(3);
        // The control: a row without rooms keeps its first lane.
        expect(site?.slots[0].lane).toBe(0);
        expect(site?.lanes).toBe(1);
        // A room counts as on now in the rows' order.
        const alone = rowsOf(input([room(1, at(DAY, 9)), item({id: 5, key: 'site', timestart: at(DAY, 11)})]));
        expect(ordered(alone, at(DAY, 10), 'en').map((row) => row.id)).toEqual(['course:11', 'site']);
    });

    test('marks never overlap at rest, each at its own time while there is room', () => {
        const marks = roomMarks([100, 105, 300], 0, LABEL_PX, 2000);
        expect(apart(marks)).toBe(true);
        expect(marks[0]).toEqual({x: LABEL_PX + 100 - ROOM_PX / 2, stuck: false});
        expect(marks[1]).toEqual({x: marks[0].x + ROOM_PX + ROOM_GAP, stuck: false});
        expect(marks[2]).toEqual({x: LABEL_PX + 300 - ROOM_PX / 2, stuck: false});
    });

    test('marks whose opening scrolled out stack after the names in opening order, and return on scrolling back', () => {
        const times = [100, 50, 700, 1200];
        const stuck = roomMarks(times, 500, LABEL_PX, 2000);
        const edge = 500 + LABEL_PX;
        expect(stuck[1]).toEqual({x: edge, stuck: true});
        expect(stuck[0]).toEqual({x: edge + ROOM_PX + ROOM_GAP, stuck: true});
        expect(stuck[2]).toEqual({x: LABEL_PX + 700 - ROOM_PX / 2, stuck: false});
        expect(stuck[3].stuck).toBe(false);
        expect(apart(stuck)).toBe(true);
        // Scrolling back puts each at its own time again.
        const back = roomMarks(times, 0, LABEL_PX, 2000);
        expect(back.map((mark) => mark.stuck)).toEqual([false, false, false, false]);
        expect(back.map((mark) => mark.x)).toEqual(times.map((time) => LABEL_PX + time - ROOM_PX / 2));
        // Half way: only the earliest is stuck, and the next keeps its own time once clear of it.
        const half = roomMarks(times, 60, LABEL_PX, 2000);
        expect(half.map((mark) => mark.stuck)).toEqual([false, true, false, false]);
        expect(half[0].x).toBe(LABEL_PX + 100 - ROOM_PX / 2);
    });

    test('a stuck mark stands past the scroller\'s fade, and an opening in view keeps its time', () => {
        const times = [100, 50, 700];
        const edge = 500 + LABEL_PX;
        const marks = roomMarks(times, 500, LABEL_PX, 2000, ROOM_PX, ROOM_GAP, ROOM_INSET);
        expect(marks[1]).toEqual({x: edge + ROOM_INSET, stuck: true});
        expect(marks[0]).toEqual({x: edge + ROOM_INSET + ROOM_PX + ROOM_GAP, stuck: true});
        expect(marks[2]).toEqual({x: LABEL_PX + 700 - ROOM_PX / 2, stuck: false});
        expect(apart(marks)).toBe(true);
    });

    test('at the 24 hours\' scale every mark stays inside the day, apart', () => {
        const unit = unitPx(1200, '24h');
        const end = UNITS * unit;
        const minute = (minutes: number) => minutes / 15 * unit;
        const marks = roomMarks([minute(0), minute(1439), minute(1439), minute(1438)], 0, LABEL_PX, end);
        expect(apart(marks)).toBe(true);
        expect(marks[0].x).toBe(LABEL_PX);
        marks.forEach((mark) => {
            expect(mark.x).toBeGreaterThanOrEqual(LABEL_PX);
            expect(mark.x).toBeLessThanOrEqual(LABEL_PX + end - ROOM_PX + 1e-9);
        });
        // Scrolled to the day's end, the early mark stands after the names and the late ones keep their order.
        const scrolled = roomMarks([minute(0), minute(1439), minute(1439)], end, LABEL_PX, end);
        expect(scrolled[0].stuck).toBe(true);
        expect(apart(scrolled)).toBe(true);
    });
});

describe('a quiz\'s window', () => {
    test('an opening and its closing on the day are joined: a bar to the closing, the closing a point', () => {
        const items = [quiz(1, 7, 'open', at(DAY, 9)), quiz(2, 7, 'close', at(DAY, 11))];
        expect([...quizWindows(place(items, UTC), DAY, UTC).entries()]).toEqual([['core-1', 7200]]);
        const row = rowsOf(input(items))[0];
        const opening = row.slots.find((slot) => slot.entry.item.id === 1);
        const closing = row.slots.find((slot) => slot.entry.item.id === 2);
        expect(opening).toMatchObject({kind: 'bar', from: 540, to: 660});
        expect(closing).toMatchObject({kind: 'point', from: 660, to: 660});
    });

    test('apart across days, another quiz\'s closing, and a closing alone stay points', () => {
        const across = [quiz(1, 7, 'open', at(DAY, 9)), quiz(2, 7, 'close', at('2026-11-18', 11))];
        expect(quizWindows(place(across, UTC), DAY, UTC).size).toBe(0);
        expect(rowsOf(input(across))[0].slots.map((slot) => slot.kind)).toEqual(['point']);
        const other = [quiz(1, 7, 'open', at(DAY, 9)), quiz(2, 8, 'close', at(DAY, 11))];
        expect(quizWindows(place(other, UTC), DAY, UTC).size).toBe(0);
        const backwards = [quiz(1, 7, 'open', at(DAY, 11)), quiz(2, 7, 'close', at(DAY, 9))];
        expect(quizWindows(place(backwards, UTC), DAY, UTC).size).toBe(0);
        const alone = rowsOf(input([quiz(2, 7, 'close', at(DAY, 11))]))[0];
        expect(alone.slots.map((slot) => slot.kind)).toEqual(['point']);
    });

    test('a group override\'s pair is joined apart from the quiz\'s own', () => {
        const grouped = (one: Item, groupid: number): Item => ({...one, groupid: groupid});
        const items = [
            quiz(1, 7, 'open', at(DAY, 9)),
            grouped(quiz(3, 7, 'open', at(DAY, 10)), 5),
            grouped(quiz(4, 7, 'close', at(DAY, 10) + 1800), 5),
            quiz(2, 7, 'close', at(DAY, 12)),
        ];
        expect(new Map(quizWindows(place(items, UTC), DAY, UTC))).toEqual(new Map([['core-1', 10800], ['core-3', 1800]]));
    });
});

describe('the added courses\' line', () => {
    const strings = STRINGS as unknown as Strings;

    test('says nothing unless the answer was cut', () => {
        expect(addedNote(undefined, false, strings, 'en')).toBeNull();
        expect(addedNote({total: 0, shown: 0, cut: false}, false, strings, 'en')).toBeNull();
        expect(addedNote({total: 100, shown: 100, cut: false}, false, strings, 'en')).toBeNull();
    });

    test('says how many of how many in the reader\'s numbers, and offers "Load all" within the cap', () => {
        const note = addedNote({total: 1234, shown: 100, cut: true}, false, strings, 'en');
        expect(note?.text).toBe('Showing 100 of 1,234 courses with events on this day. To see fewer, choose a course '
            + 'category or an event type.');
        // On today the line says "today".
        expect(addedNote({total: 1234, shown: 100, cut: true}, false, strings, 'en', true)?.text)
            .toBe('Showing 100 of 1,234 courses with events today. To see fewer, choose a course category or an event type.');
        expect(note?.more).toBe(false);
        expect(addedNote({total: 12345, shown: 100, cut: true}, false, strings, 'pt-BR')?.text).toContain('100 of 12.345 ');
        expect(addedNote({total: GUIDE_ALL, shown: 100, cut: true}, false, strings, 'en')?.more).toBe(true);
        expect(addedNote({total: 101, shown: 100, cut: true}, false, strings, 'en')?.more).toBe(true);
    });

    test('once everything was loaded and it is still cut, the line stands alone', () => {
        const note = addedNote({total: 1500, shown: GUIDE_ALL, cut: true}, true, strings, 'en');
        expect(note?.text).toContain('Showing 1,000 of 1,500');
        expect(note?.more).toBe(false);
    });
});

/**
 * A holder's lenses over the items 1 to 5 of course 11: 1 and 2 by Ana, named; 3 by the two contacts Ana and Bea; 4 in
 * room "Lab 4", clashing with 5 in the same room; 5 has no host; an event course's band and a site event have no lens.
 */
const LENSES: Lenses = {
    hosts: [{id: 7, name: 'Ana One'}, {id: 8, name: 'Bea Two'}],
    rooms: [{key: 'place-abc', label: 'Lab 4', kind: 'place'}, {key: 'zoom-def', label: 'Zoom account 1', kind: 'zoom'}],
    items: [
        {id: 1, hosts: [7], named: true, rooms: ['zoom-def'], conflicts: [2]},
        {id: 2, hosts: [7], named: true, rooms: [], conflicts: [1]},
        {id: 3, hosts: [7, 8], named: false, rooms: [], conflicts: []},
        {id: 4, hosts: [], named: false, rooms: ['place-abc'], conflicts: [5]},
        {id: 5, hosts: [], named: false, rooms: ['place-abc'], conflicts: [4]},
    ],
};

/** The items the lenses speak of, and two they do not. */
const LENSED: Item[] = [
    item({id: 1, key: 'activity', courseid: 11, timestart: at(DAY, 9), timeduration: 3600, name: 'One'}),
    item({id: 2, key: 'activity', courseid: 11, timestart: at(DAY, 9), timeduration: 1800, name: 'Two'}),
    item({id: 3, key: 'course', courseid: 11, timestart: at(DAY, 13), timeduration: 3600, name: 'Three'}),
    item({id: 4, key: 'course', courseid: 11, timestart: at(DAY, 15), timeduration: 3600, name: 'Four'}),
    item({id: 5, key: 'course', courseid: 12, timestart: at(DAY, 15), timeduration: 3600, name: 'Five'}),
    item({id: 6, key: 'site', timestart: at(DAY, 16), timeduration: 3600, name: 'Six'}),
    item({id: 1, key: 'open', source: 'course', courseid: 12, timestart: at(DAY, 11), timeduration: 3600, name: 'Course'}),
];

describe('the lenses', () => {
    test('Host and Room are read only for a holder, and draw only over an answer with lenses', () => {
        expect(groupingOf('host')).toBe('course');
        expect(groupingOf('room', 'category')).toBe('category');
        expect(groupingOf('host', 'category', true)).toBe('host');
        expect(groupingOf('room', 'category', true)).toBe('room');
        expect(readGuide('https://x.test/c?view=guide&group=host')).toEqual({group: 'course', zoom: '5h'});
        expect(readGuide('https://x.test/c?view=guide&group=host', 'category', true)).toEqual({group: 'host', zoom: '5h'});
        expect(guideOf({offered: true, group: 'room', zoom: ''}).nav.group).toBe('course');
        expect(guideOf({offered: true, group: 'room', zoom: '', holder: true}).nav.group).toBe('room');
        expect(drawnGrouping('host', undefined, 'category')).toBe('category');
        expect(drawnGrouping('host', LENSES, 'category')).toBe('host');
        expect(drawnGrouping('course', undefined, 'category')).toBe('course');
    });

    test('by host: a row per host, an item of several contacts in each marked shared, "No host" last', () => {
        const given = {...input(LENSED), grouping: 'host' as const, lenses: LENSES};
        const rows = rowsOf(given);
        const byid = new Map(rows.map((row) => [row.id, row]));
        expect([...byid.keys()].sort()).toEqual(['host:7', 'host:8', 'nohost']);
        expect(byid.get('host:7')?.name).toBe('Ana One');
        expect(byid.get('host:7')?.slots.map((one) => one.entry.item.id).sort()).toEqual([1, 2, 3]);
        expect(byid.get('host:8')?.slots.map((one) => [one.entry.item.id, one.shared])).toEqual([[3, 1]]);
        expect(byid.get('host:7')?.slots.find((one) => one.entry.item.id === 1)?.shared).toBeUndefined();
        expect(byid.get('nohost')?.name).toBe('No host');
        // An item without a lens is in "No host": the site's, the event course's, and a core item of no lens' host.
        expect(byid.get('nohost')?.count).toBe(4);
        expect(byid.get('host:7')?.conflicts).toBe(2);
        const sections = sectionsOf(rows, 'host', given);
        expect(sections).toHaveLength(1);
        expect(sections[0].rows[sections[0].rows.length - 1].id).toBe('nohost');
    });

    test('by room: a row per room with its kind, the rest by course under "No room", folded at first', () => {
        const given = {...input(LENSED), grouping: 'room' as const, lenses: LENSES};
        const rows = rowsOf(given);
        const room = rows.find((row) => row.id === 'room:place-abc');
        expect(room?.name).toBe('Lab 4');
        expect(room?.room).toBe('place');
        expect(room?.slots.map((one) => one.entry.item.id).sort()).toEqual([4, 5]);
        expect(room?.conflicts).toBe(2);
        expect(rows.find((row) => row.id === 'room:zoom-def')?.room).toBe('zoom');
        const sections = sectionsOf(rows, 'room', given);
        expect(sections.map((one) => [one.id, one.foldable === true, one.folded === true])).toEqual([
            ['', false, false],
            ['noroom', true, true],
        ]);
        expect(sections[1].name).toBe('No room');
        expect(sections[1].rows.map((row) => row.id).sort()).toEqual(['course:11', 'course:12', 'site']);
    });

    test('without lenses, Host and Room rows are the course rows: nothing about people is drawn', () => {
        const rows = rowsOf({...input(LENSED), grouping: 'host'});
        expect(rows.some((row) => row.kind === 'host' || row.kind === 'nohost')).toBe(false);
        expect(rows.every((row) => row.conflicts === undefined)).toBe(true);
    });

    test('a conflict is a core event\'s alone, and the popover says what is shared', () => {
        const index = lensIndex(LENSES);
        expect(conflictsOf(LENSED[0], index)).toEqual([2]);
        expect(conflictsOf(LENSED[6], index)).toEqual([]);
        expect(conflictsOf(LENSED[0], null)).toEqual([]);
        expect(clashesOf(LENSED[0], LENSES, LENSED, strings)).toEqual(['Two: same host, Ana One']);
        expect(clashesOf(LENSED[3], LENSES, LENSED, strings)).toEqual(['Five: same room, Lab 4']);
        expect(clashesOf(LENSED[2], LENSES, LENSED, strings)).toEqual([]);
        expect(clashesOf(LENSED[0], undefined, LENSED, strings)).toEqual([]);
    });
});
