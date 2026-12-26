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
 * The end of a press whose release the page never hears, in the two copies of the rule: filterline/press.ts and
 * amd/src/local/press.js, compiled here.
 *
 * @module     theme_dimensions/tests/press/press
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {followPress} from '../../src/filterline/press';
import {load} from '../amdmodule';

/** What the tests ask of either copy. */
type Rule = {afterPress: (change: () => void) => void, over: () => Promise<void> | null, leave: () => void};

/** The name the ES module's waits are counted under. */
const KEY = 'theme_dimensions/tests:press';

/** The waits for the page the AMD copy has open. */
let open = 0;

/**
 * The ES module's follower, its listeners on the document.
 *
 * @returns {object} The rule.
 */
const esm = (): Rule => {
    const {listeners, afterPress, over, stop} = followPress(KEY);
    listeners.forEach(([type, listener]) => document.addEventListener(type, listener, true));
    return {afterPress, over, leave: () => {
        stop();
        listeners.forEach(([type, listener]) => document.removeEventListener(type, listener, true));
    }};
};

/**
 * The AMD copy, started.
 *
 * @returns {object} The rule.
 */
const amd = (): Rule => {
    open = 0;
    const module = load('local/press', {'core/pending': class {
        constructor() {
            open++;
        }

        resolve(): void {
            open--;
        }
    }}) as unknown as {afterPress: Rule['afterPress'], pressOver: Rule['over'], follow: () => void};
    module.follow();
    return {afterPress: module.afterPress, over: module.pressOver, leave: () => send('pointercancel')};
};

/**
 * Send the page a pointer's event.
 *
 * @param {string} type The event.
 * @returns {void}
 */
const send = (type: string): void => {
    document.body.dispatchEvent(new MouseEvent(type, {bubbles: true}));
};

/**
 * The waits of the ES module still open.
 *
 * @returns {number}
 */
const counted = (): number => globalThis.pendingStack.filter((key: string) => key === KEY).length
    - globalThis.completeStack.filter((key: string) => key === KEY).length;

describe.each([
    ['press.ts', esm, counted],
    ['press.js', amd, () => open],
] as Array<[string, () => Rule, () => number]>)('%s: a press whose release is never heard', (name, start, waits) => {
    let rule: Rule;

    beforeEach(() => {
        jest.useFakeTimers();
        rule = start();
    });

    afterEach(() => {
        rule.leave();
        jest.useRealTimers();
    });

    /**
     * Wait for the press, and say whether it is through.
     *
     * @returns {object} Its state, written as it changes.
     */
    const hold = (): {through: boolean} => {
        const state = {through: false};
        rule.over()?.then(() => {
            state.through = true;
            return null;
        });
        return state;
    };

    it('is given up at the bound: the fold runs, the paint goes on and nothing waits any more', async() => {
        send('pointerdown');
        const fold = jest.fn();
        rule.afterPress(fold);
        const paint = hold();
        await jest.advanceTimersByTimeAsync(1999);
        expect([fold.mock.calls.length, waits(), paint.through]).toEqual([0, 1, false]);
        await jest.advanceTimersByTimeAsync(1);
        expect([fold.mock.calls.length, waits(), paint.through]).toEqual([1, 0, true]);
        expect(rule.over()).toBeNull();
        const next = jest.fn();
        rule.afterPress(next);
        expect(next).toHaveBeenCalledTimes(1);
    });

    it('gives up that press alone: the next one has its own bound, and a release takes it off', async() => {
        send('pointerdown');
        await jest.advanceTimersByTimeAsync(1500);
        send('pointerdown');
        const paint = hold();
        await jest.advanceTimersByTimeAsync(1999);
        expect(paint.through).toBe(false);
        // The release is heard after all: its click is waited for, past the bound.
        send('pointerup');
        await jest.advanceTimersByTimeAsync(399);
        expect(paint.through).toBe(false);
        send('click');
        expect(rule.over()).toBeNull();
        await jest.advanceTimersByTimeAsync(0);
        expect(paint.through).toBe(true);
    });

    it('lets the paints go when the change that waited fails', async() => {
        const heard = (event: ErrorEvent): void => event.preventDefault();
        window.addEventListener('error', heard);
        try {
            send('pointerdown');
            rule.afterPress(() => {
                throw new Error('gone');
            });
            const paint = hold();
            send('click');
            await jest.advanceTimersByTimeAsync(0);
            expect(waits()).toBe(0);
            expect(paint.through).toBe(true);
        } finally {
            window.removeEventListener('error', heard);
        }
    });
});
