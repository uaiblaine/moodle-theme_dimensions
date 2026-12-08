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
 * Tests for the event types: the classification, the state's types off through the address and the range, the colours
 * and the dots.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {zone} from '../../src/calendar/days';
import {KINDS, MODULES, kindLabel, kindOf} from '../../src/calendar/kinds';
import {kindDots, phoneMarks, place} from '../../src/calendar/layout';
import {colourStyle, markClass} from '../../src/calendar/look';
import type {Look} from '../../src/calendar/look';
import {
    DEFAULT_STATE, address, asksRange, cleared, emptyAnswer, filtered, kindsOn, normalise, query, rangeArgs, readAddress,
} from '../../src/calendar/model';
import type {State} from '../../src/calendar/model';
import {STRINGS, at, item} from './fixture';

const PAGE = 'http://localhost/r.php/theme_dimensions/calendar';
const UTC = zone('UTC', 'en');

/**
 * A look in a colouring.
 *
 * @param {string} colour The colouring.
 * @returns {object} The look.
 */
const lookIn = (colour: Look['colour']): Look => ({
    strings: STRINGS,
    zone: UTC,
    language: 'en',
    colour: colour,
    courses: new Map(),
    categories: new Map([[3, {id: 3, name: 'School', bg: '#0a4a85', ink: '#ffffff'}]]),
    home: 'http://localhost/',
});

describe('the classification', () => {
    it('reads a module of the map as its type and anything else as other', () => {
        expect(kindOf({modulename: 'bigbluebuttonbn'})).toBe('videoconference');
        expect(kindOf({modulename: 'jitsi'})).toBe('videoconference');
        expect(kindOf({modulename: 'assign'})).toBe('assessment');
        expect(kindOf({modulename: 'attendance'})).toBe('presence');
        expect(kindOf({modulename: 'forum'})).toBe('other');
        expect(kindOf({modulename: ''})).toBe('other');
        // A name an object inherits is not a module of the map.
        expect(kindOf({modulename: 'constructor'})).toBe('other');
        expect(kindOf({modulename: 'toString'})).toBe('other');
    });

    it('names each type with its own string', () => {
        expect(KINDS.map((kind) => kindLabel(STRINGS, kind)))
            .toEqual(['Videoconference', 'Assessment', 'Attendance', 'Other with a time']);
        expect(Object.values(MODULES).every((kind) => KINDS.includes(kind))).toBe(true);
    });
});

describe('the types off in the state', () => {
    it('are named in the address by the types on only while one is off, with one empty member for none', () => {
        expect(query(DEFAULT_STATE).some(([name]) => name === 'kinds[]')).toBe(false);
        const some: State = {...DEFAULT_STATE, kindsoff: ['other', 'assessment']};
        expect(query(some).filter(([name]) => name === 'kinds[]')).toEqual([['kinds[]', 'videoconference'],
            ['kinds[]', 'presence']]);
        const none: State = {...DEFAULT_STATE, kindsoff: [...KINDS]};
        expect(query(none).filter(([name]) => name === 'kinds[]')).toEqual([['kinds[]', '']]);
    });

    it('read back from the address as they were written, and an address naming only types names the state', () => {
        const state: State = {...DEFAULT_STATE, kindsoff: ['presence'], colour: 'origin'};
        expect(readAddress(address(PAGE, '2026-11', state)).state).toEqual(normalise(state));
        const none: State = {...DEFAULT_STATE, kindsoff: [...KINDS]};
        expect(readAddress(address(PAGE, '2026-11', none)).state?.kindsoff).toEqual([...KINDS]);
        const bare = readAddress(`${PAGE}?month=2026-11&kinds%5B%5D=assessment&kinds%5B%5D=bogus`);
        expect(bare.state?.kindsoff).toEqual(['videoconference', 'presence', 'other']);
        expect(readAddress(`${PAGE}?month=2026-11&colour=bogus`).state?.colour).toBe('key');
    });

    it('normalise into vocabulary order, dropping what the vocabulary lacks, and a state from before them has none off', () => {
        const odd = {...DEFAULT_STATE, kindsoff: ['other', 'bogus', 'videoconference']} as unknown as State;
        expect(normalise(odd).kindsoff).toEqual(['videoconference', 'other']);
        const old = {...DEFAULT_STATE} as Partial<State>;
        delete old.kindsoff;
        expect(normalise(old as State).kindsoff).toEqual([]);
        expect(kindsOn(old as State)).toEqual([...KINDS]);
    });

    it('count as a filter applied, and "Clear all" puts every type back on, the colouring kept', () => {
        expect(filtered({...DEFAULT_STATE, kindsoff: ['other']})).toBe(true);
        expect(filtered({...DEFAULT_STATE, colour: 'origin'})).toBe(false);
        const back = normalise({...DEFAULT_STATE, kindsoff: ['other'], colour: 'origin', ...cleared()});
        expect(back.kindsoff).toEqual([]);
        expect(back.colour).toBe('origin');
    });

    it('ask the range for the types on, and nothing at all with every type off or every key off', () => {
        expect(rangeArgs('2026-11-01', '2026-11-30', DEFAULT_STATE).kinds).toEqual([...KINDS]);
        expect(rangeArgs('2026-11-01', '2026-11-30', {...DEFAULT_STATE, kindsoff: ['assessment']}).kinds)
            .toEqual(['videoconference', 'presence', 'other']);
        expect(asksRange(DEFAULT_STATE)).toBe(true);
        expect(asksRange({...DEFAULT_STATE, kindsoff: ['videoconference', 'assessment', 'presence']})).toBe(true);
        expect(asksRange({...DEFAULT_STATE, kindsoff: [...KINDS]})).toBe(false);
        expect(asksRange({...DEFAULT_STATE, off: ['site', 'category', 'course', 'group', 'user', 'activity', 'other', 'open']}))
            .toBe(false);
        expect(emptyAnswer(['2026-11-01']).events).toEqual([]);
    });
});

describe('the colours', () => {
    it('point an item at its type\'s tokens by default, at nothing by origin, at its category\'s pair by category', () => {
        const quiz = item({id: 1, key: 'course', modulename: 'quiz', categoryid: 3});
        expect(colourStyle(quiz, lookIn('key'))).toEqual({
            '--dim-cal-tint': 'var(--dim-cal-kind-assessment-tint)',
            '--dim-cal-edge': 'var(--dim-cal-kind-assessment-edge)',
            '--dim-cal-ink': 'var(--dim-cal-kind-assessment-ink)',
        });
        expect(colourStyle(quiz, lookIn('origin'))).toEqual({});
        expect(colourStyle(quiz, lookIn('category'))).toEqual({
            '--dim-cal-tint': '#0a4a85', '--dim-cal-edge': '#ffffff', '--dim-cal-ink': '#ffffff',
        });
    });

    it('keep an overdue item\'s warning colours in every colouring', () => {
        const late = item({id: 1, modulename: 'assign', overdue: true, categoryid: 3});
        expect(colourStyle(late, lookIn('key'))).toEqual({});
        expect(colourStyle(late, lookIn('category'))).toEqual({});
    });

    it('dot an item by its type by default and by its key otherwise', () => {
        const zoom = item({id: 1, key: 'group', modulename: 'zoom'});
        expect(markClass(zoom, lookIn('key'))).toBe('dim-cal-kind--videoconference');
        expect(markClass(zoom, lookIn('origin'))).toBe('dim-cal-key--group');
        expect(markClass(zoom, lookIn('category'))).toBe('dim-cal-key--group');
    });
});

describe('the phone\'s dots by type', () => {
    const DAYS = ['2026-11-17', '2026-11-18', '2026-11-19'];
    const PLACED = place([
        item({id: 1, modulename: 'forum', timestart: at('2026-11-17', 9)}),
        item({id: 2, modulename: 'quiz', timestart: at('2026-11-17', 11)}),
        item({id: 3, modulename: 'zoom', timestart: at('2026-11-17', 13)}),
        item({id: 4, modulename: 'attendance', timestart: at('2026-11-18', 9), timeduration: 86400}),
    ], UTC);

    it('draws a dot per type touching the day, in the filter\'s order, a span on every day it touches', () => {
        const dots = kindDots(DAYS, PLACED);
        expect(dots.get('2026-11-17')).toEqual({kinds: ['videoconference', 'assessment', 'other'], more: false});
        expect(dots.get('2026-11-18')).toEqual({kinds: ['presence'], more: false});
        expect(dots.get('2026-11-19')).toEqual({kinds: ['presence'], more: false});
    });

    it('draws the colouring\'s classes: the types\' by default, the keys\' from the answer\'s counts otherwise', () => {
        const answer = emptyAnswer(DAYS);
        answer.days[0].counts.site = 2;
        expect(phoneMarks(answer, PLACED, DAYS, 'key').get('2026-11-17')?.marks)
            .toEqual(['dim-cal-kind--videoconference', 'dim-cal-kind--assessment', 'dim-cal-kind--other']);
        expect(phoneMarks(answer, PLACED, DAYS, 'origin').get('2026-11-17')?.marks).toEqual(['dim-cal-key--site']);
        expect(phoneMarks(answer, PLACED, DAYS, 'category').get('2026-11-18')?.marks).toEqual([]);
    });
});
