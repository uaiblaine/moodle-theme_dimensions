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
 * The Guide's live status: the state an item shows, what is asked, the popover's line and the poller's rules.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fetchOne} from '@moodle/lms/core/ajax';
import {zone} from '../../src/calendar/days';
import {
    LIVE_MAX,
    NO_LIVE,
    POLL_MS,
    Poller,
    STALE_MS,
    askLive,
    asked,
    factsOf,
    liveLine,
    merge,
    tidy,
} from '../../src/calendar/live';
import type {LiveAnswer, LiveFact, LiveState} from '../../src/calendar/live';
import type {Item} from '../../src/calendar/model';
import type {Strings} from '../../src/calendar/strings';
import {STRINGS, at, item} from './fixture';

jest.mock('@moodle/lms/core/ajax', () => ({fetchOne: jest.fn()}));

const fetched = fetchOne as jest.Mock;
const UTC = zone('UTC', 'en');
const strings = STRINGS as unknown as Strings;

/** Nine o'clock on the test day, in seconds: the session below runs 9:00 to 10:00. */
const NINE = at('2026-11-10', 9);

/**
 * A quiz's session on the test day, its own page's course module 7.
 *
 * @param {object} more The fields that differ.
 * @returns {object}
 */
const session = (more: Partial<Item> = {}): Item => item({
    id: 1,
    modulename: 'quiz',
    eventtype: 'open',
    courseid: 2,
    url: 'https://example.com/mod/quiz/view.php?id=7',
    ...more,
});

/**
 * A fact of the service.
 *
 * @param {object} more The fields that differ.
 * @returns {object}
 */
const fact = (more: Partial<LiveFact> = {}): LiveFact => ({cmid: 7, state: 'live', evidence: 'attempts', ...more});

/**
 * A fresh state holding one answer.
 *
 * @param {Array} items The facts.
 * @param {boolean} stale Whether it is stale.
 * @returns {object}
 */
const holding = (items: LiveFact[], stale = false): LiveState => ({
    answer: {items: items, unscheduled: [], now: NINE + 900},
    at: 0,
    stale: stale,
});

describe('merge', () => {
    it('shows live from the fact alone, whatever the clock says', () => {
        expect(merge(session(), fact(), NINE - 600)).toBe('live');
        expect(merge(session(), fact(), NINE + 600)).toBe('live');
        expect(merge(session(), fact(), NINE + 7200)).toBe('live');
    });

    it('shows should be live only from the alert while the clock has the item on now', () => {
        expect(merge(session(), fact({state: 'idle', alert: true}), NINE + 900)).toBe('shouldbelive');
        expect(merge(session(), fact({state: 'idle'}), NINE + 900)).toBe('scheduled');
        expect(merge(session(), fact({state: 'idle', alert: true}), NINE + 7200)).toBe('ended');
        expect(merge(session(), fact({state: 'idle', alert: true}), NINE - 600)).toBe('later');
    });

    it('keeps the clock for an unknown fact and for no fact', () => {
        expect(merge(session(), fact({state: 'unknown'}), NINE + 900)).toBe('scheduled');
        expect(merge(session(), undefined, NINE + 900)).toBe('scheduled');
        expect(merge(session(), undefined, NINE - 600)).toBe('later');
        expect(merge(session(), undefined, NINE + 7200)).toBe('ended');
    });

    it('reads a room as open from its opening on', () => {
        const room = session({timeduration: 0});
        expect(merge(room, undefined, NINE + 7200, true)).toBe('scheduled');
        expect(merge(room, undefined, NINE + 7200, false)).toBe('ended');
    });
});

describe('asked', () => {
    it('asks only the watched items the clock has on now, once each, in order', () => {
        const items = [
            {item: session({id: 1, url: 'https://example.com/mod/quiz/view.php?id=9'}), room: false},
            {item: session({id: 2}), room: false},
            {item: session({id: 3}), room: false},
            {item: session({id: 4, timestart: NINE + 7200, url: 'https://example.com/mod/quiz/view.php?id=8'}), room: false},
            {item: session({id: 5, modulename: 'assign', url: 'https://example.com/mod/assign/view.php?id=6'}), room: false},
            {item: session({id: 6, source: 'mine', url: 'https://example.com/mod/quiz/view.php?id=5'}), room: false},
            {item: session({id: 7, url: 'https://example.com/course/view.php?id=4'}), room: false},
        ];
        expect(asked(items as Array<{item: Item, room: boolean}>, NINE + 900)).toEqual([7, 9]);
    });

    it('asks at most the service cap', () => {
        const items = Array.from({length: LIVE_MAX + 5}, (_, index) => ({
            item: session({id: index + 1, url: `https://example.com/mod/quiz/view.php?id=${index + 1}`}),
            room: false,
        }));
        const ids = asked(items, NINE + 900);
        expect(ids).toHaveLength(LIVE_MAX);
        expect(ids[0]).toBe(1);
    });
});

describe('askLive and tidy', () => {
    beforeEach(() => fetched.mockReset());

    it('asks the service with the range scope and tidies the answer', async() => {
        fetched.mockResolvedValue({items: [fact()]});
        const answer = await askLive([7], {categoryid: 3, recursive: false});
        expect(fetched).toHaveBeenCalledWith({
            methodname: 'theme_dimensions_get_guide_live',
            args: {cmids: [7], categoryid: 3, recursive: false},
        });
        expect(answer).toEqual({items: [fact()], unscheduled: [], now: 0});
    });

    it('reads anything else as an empty answer', () => {
        expect(tidy(null)).toEqual({items: [], unscheduled: [], now: 0});
        expect(tidy({items: 'x', unscheduled: {}, now: 'y'})).toEqual({items: [], unscheduled: [], now: 0});
    });

    it('gives no facts while stale', () => {
        expect(factsOf(holding([fact()])).get(7)).toEqual(fact());
        expect(factsOf(holding([fact()], true)).size).toBe(0);
        expect(factsOf(NO_LIVE).size).toBe(0);
    });
});

describe('liveLine', () => {
    it('says each evidence with its count, and without one when the viewer was not told it', () => {
        expect(liveLine(session(), holding([fact({count: 2})]), strings, UTC)).toBe('2 attempts in progress');
        expect(liveLine(session(), holding([fact({count: 1})]), strings, UTC)).toBe('1 attempt in progress');
        expect(liveLine(session(), holding([fact()]), strings, UTC)).toBe('Attempts in progress');
        expect(liveLine(session(), holding([fact({state: 'idle'})]), strings, UTC)).toBe('No attempt in progress');
        expect(liveLine(session(), holding([fact({evidence: 'presence', count: 3})]), strings, UTC))
            .toBe('3 people present');
        expect(liveLine(session(), holding([fact({evidence: 'entries'})]), strings, UTC))
            .toBe('People entered in the last 10 min');
        expect(liveLine(session(), holding([fact({evidence: 'server', state: 'idle'})]), strings, UTC))
            .toBe('The service reports nothing running');
        expect(liveLine(session(), holding([fact({evidence: 'server', since: NINE, count: 4})]), strings, UTC))
            .toBe(`On air since ${UTC.time(NINE)} · 4 participants`);
    });

    it('says nothing for an unknown fact, an unwatched item or no answer', () => {
        expect(liveLine(session(), holding([fact({state: 'unknown'})]), strings, UTC)).toBe('');
        expect(liveLine(session({modulename: 'assign'}), holding([fact()]), strings, UTC)).toBe('');
        expect(liveLine(session(), NO_LIVE, strings, UTC)).toBe('');
    });

    it('says since when a stale answer is old, and that Zoom reports nothing', () => {
        expect(liveLine(session(), holding([fact()], true), strings, UTC))
            .toBe(`On-air status not updated since ${UTC.time(NINE + 900)}`);
        expect(liveLine(session({modulename: 'zoom'}), NO_LIVE, strings, UTC))
            .toBe('Zoom does not report whether it started');
    });
});

describe('Poller', () => {
    let now = 0;
    let seen = true;
    let states: LiveState[] = [];
    let pending: Array<{resolve: (answer: LiveAnswer) => void, reject: (error: Error) => void}> = [];
    let ask: jest.Mock;
    let poller: Poller;

    const EMPTY: LiveAnswer = {items: [], unscheduled: [], now: 0};

    /**
     * Let the promises the poller chained settle.
     *
     * @returns {Promise}
     */
    const settle = async(): Promise<void> => {
        await Promise.resolve();
        await Promise.resolve();
        await Promise.resolve();
    };

    beforeEach(() => {
        jest.useFakeTimers();
        now = 1000000;
        seen = true;
        states = [];
        pending = [];
        ask = jest.fn(() => new Promise<LiveAnswer>((resolve, reject) => {
            pending.push({resolve: resolve, reject: reject});
        }));
        poller = new Poller({
            ask: ask,
            onChange: (state) => states.push(state),
            visible: () => seen,
            clock: () => now,
        });
    });

    afterEach(() => {
        poller.stop();
        jest.useRealTimers();
    });

    it('asks nothing until it is turned on, then at once and on every interval', async() => {
        jest.advanceTimersByTime(POLL_MS);
        expect(ask).not.toHaveBeenCalled();
        poller.set([7], true);
        expect(ask).toHaveBeenCalledTimes(1);
        pending[0].resolve(EMPTY);
        await settle();
        jest.advanceTimersByTime(POLL_MS);
        expect(ask).toHaveBeenCalledTimes(2);
        expect(ask).toHaveBeenLastCalledWith([7]);
    });

    it('never has two requests on their way', async() => {
        poller.set([7], true);
        jest.advanceTimersByTime(POLL_MS);
        poller.set([7, 8], true);
        expect(ask).toHaveBeenCalledTimes(1);
        pending[0].resolve(EMPTY);
        await settle();
        poller.tick();
        expect(ask).toHaveBeenCalledTimes(2);
        expect(ask).toHaveBeenLastCalledWith([7, 8]);
    });

    it('asks nothing while the page is hidden, and nothing again for the same set', async() => {
        seen = false;
        poller.set([7], true);
        jest.advanceTimersByTime(POLL_MS * 3);
        expect(ask).not.toHaveBeenCalled();
        seen = true;
        poller.tick();
        expect(ask).toHaveBeenCalledTimes(1);
        pending[0].resolve(EMPTY);
        await settle();
        poller.set([7], true);
        expect(ask).toHaveBeenCalledTimes(1);
    });

    it('keeps the last answer after a failure, stale once it is old', async() => {
        poller.set([7], true);
        pending[0].resolve(EMPTY);
        await settle();
        expect(states).toEqual([{answer: EMPTY, at: now, stale: false}]);
        now += STALE_MS - 1;
        poller.tick();
        pending[1].reject(new Error('down'));
        await settle();
        expect(states).toHaveLength(1);
        now += 1;
        poller.tick();
        expect(states[1]).toEqual({answer: EMPTY, at: 1000000, stale: true});
    });

    it('drops the answer when it is turned off, and asks nothing after it stops', async() => {
        poller.set([7], true);
        pending[0].resolve(EMPTY);
        await settle();
        poller.set([7], false);
        expect(states[states.length - 1]).toBe(NO_LIVE);
        poller.set([7], true);
        expect(ask).toHaveBeenCalledTimes(2);
        poller.stop();
        pending[1].resolve(EMPTY);
        await settle();
        jest.advanceTimersByTime(POLL_MS * 2);
        expect(ask).toHaveBeenCalledTimes(2);
        expect(states[states.length - 1]).toBe(NO_LIVE);
    });

    it('drops what came for a set that changed while it was on its way, and asks the new one when that ends', async() => {
        poller.set([7], true, '0|true');
        poller.set([7], true, '3|true');
        expect(ask).toHaveBeenCalledTimes(1);
        pending[0].resolve({...EMPTY, now: 1});
        await settle();
        expect(states).toEqual([]);
        expect(ask).toHaveBeenCalledTimes(2);
        pending[1].resolve({...EMPTY, now: 2});
        await settle();
        expect(states).toEqual([{answer: {...EMPTY, now: 2}, at: now, stale: false}]);
    });

    it('asks again for the same course modules under another scope, and not under the same one', async() => {
        poller.set([7], true, '0|true');
        pending[0].resolve(EMPTY);
        await settle();
        poller.set([7], true, '0|true');
        expect(ask).toHaveBeenCalledTimes(1);
        poller.set([7], true, '0|false');
        expect(ask).toHaveBeenCalledTimes(2);
    });

    it('says that what it asks about changed, and only then', () => {
        const first = poller.asking();
        poller.set([42], true, 'a');
        const asked = poller.asking();
        expect(asked).not.toBe(first);
        poller.set([42], true, 'a');
        expect(poller.asking()).toBe(asked);
        poller.set([42], true, 'b');
        expect(poller.asking()).not.toBe(asked);
    });

    it('asks the changed set when the request on its way fails', async() => {
        poller.set([7], true);
        poller.set([8], true);
        expect(ask).toHaveBeenCalledTimes(1);
        pending[0].reject(new Error('down'));
        await settle();
        expect(ask).toHaveBeenCalledTimes(2);
        expect(ask).toHaveBeenLastCalledWith([8]);
    });
});
