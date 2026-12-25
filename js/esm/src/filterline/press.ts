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
 * What must wait for the pointer to come up: a change of layout a press causes.
 *
 * A browser sends the click to what the press and the release have in common. A layout that moves between the
 * two (the search folding as the press takes its focus) puts something else under the pointer, and the click is
 * lost. So such a change runs as the click arrives, its target settled and its handlers still to run; without a
 * press it runs at once, which is the keyboard's path.
 *
 * On a touch screen the focus moves, and the click is aimed, after the finger has left: the release alone does
 * not end a press, its click does.
 *
 * An answer painted while the pointer is down does the same: it replaces what was pressed. It waits too, but for
 * the click to be through ({@see Press.over}), since what it replaces is what the click's handlers read.
 *
 * The filter line and the class report's bar follow it here; amd/src/local/press.js is its copy for the theme's AMD
 * scripts, and the two change together. block_compass's press.ts keeps the same rule on its own; nothing is shared.
 *
 * @module     theme_dimensions/filterline/press
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from '@moodle/lms/core/pending';

/**
 * How long a release waits for its click, in ms: past the 300 to 350 ms a touch browser takes to rule out a
 * double tap. A press that ends in no click (a drag, a tap on what takes none) ends after it.
 */
const CLICK_WAIT = 400;

/**
 * How long a press lasts with no release heard, in ms: longer than any press that means a click. A pointer held down,
 * or one whose release the page never hears of, freezes no list and keeps no fold waiting.
 */
const HOLD_MAX = 2000;

/** The page's presses, and what waits for them. */
export type Press = {
    /** What the document listens to, each in the capture phase, so a handler that stops the event hides no press. */
    listeners: Array<[string, EventListener]>,
    /** Run a change now, or once the press in course has ended; the last one given wins. */
    afterPress: (change: () => void) => void,
    /** Drop the change that waits. */
    forget: () => void,
    /** Drop it, and the press in course with it. */
    stop: () => void,
    /** Null with no press in course; else resolves once it has ended and its click has been dealt with. */
    over: () => Promise<void> | null,
};

/**
 * Follow the page's presses, through the listeners it answers for the caller to put on the document.
 *
 * @param {string} key The name the wait is counted under for what waits for the page (Behat).
 * @returns {object} See Press.
 */
export const followPress = (key: string): Press => {
    let pressed = false;
    let timer = 0;
    let waiting: (() => void) | null = null;
    let pending: Pending | null = null;
    const held: Array<() => void> = [];

    /**
     * Drop the change that waits, and the hold on what waits for the page.
     *
     * @returns {void}
     */
    const forget = (): void => {
        waiting = null;
        pending?.resolve();
        pending = null;
    };

    /**
     * Drop the change that waits and the press in course.
     *
     * @returns {void}
     */
    const stop = (): void => {
        window.clearTimeout(timer);
        pressed = false;
        forget();
        held.splice(0).forEach((resolve) => resolve());
    };

    /**
     * The press is over, by its click or by what says there will be none: what waited runs, before the click's
     * own handlers, which find the page as the change left it.
     *
     * @returns {void}
     */
    const end = (): void => {
        const change = waiting;
        window.clearTimeout(timer);
        pressed = false;
        try {
            change?.();
        } finally {
            forget();
            // A task later: the click's handlers, and what the browser does with it, come first. A paint the next press
            // holds is not of these.
            const through = held.splice(0);
            if (through.length) {
                window.setTimeout(() => through.forEach((resolve) => resolve()), 0);
            }
        }
    };

    /**
     * The press is lost, its release never heard: it ends with no click to come, so what it held is let go at once.
     *
     * @returns {void}
     */
    const lose = (): void => {
        held.splice(0).forEach((resolve) => resolve());
        end();
    };

    /**
     * Run a change now, or keep it until the press in course has ended.
     *
     * @param {Function} change What changes the layout.
     * @returns {void}
     */
    const afterPress = (change: () => void): void => {
        if (!pressed) {
            change();
            return;
        }
        waiting = change;
        pending = pending ?? new Pending(key);
    };

    /**
     * Wait for the press in course to be through, if there is one.
     *
     * @returns {Promise|null} Null with none, so a paint the keyboard asked for is not put off.
     */
    const over = (): Promise<void> | null => {
        if (!pressed) {
            return null;
        }
        return new Promise((resolve) => {
            held.push(resolve);
        });
    };

    return {
        listeners: [
            ['pointerdown', () => {
                window.clearTimeout(timer);
                pressed = true;
                // The one timer is this press's: its release, its end or the next press takes the bound off.
                timer = window.setTimeout(lose, HOLD_MAX);
            }],
            // The pointer is up: its click is still to come, or never will.
            ['pointerup', () => {
                window.clearTimeout(timer);
                timer = window.setTimeout(end, CLICK_WAIT);
            }],
            ['click', end],
            ['contextmenu', end],
            ['pointercancel', end],
            // A link or an image dragged and dropped: no release and no click come, and not every browser cancels the pointer.
            ['dragend', end],
            // The Tab key is about to move the focus: nothing it causes waits for a pointer.
            ['keydown', (event) => {
                if ((event as KeyboardEvent).key === 'Tab') {
                    end();
                }
            }],
        ],
        afterPress: afterPress,
        forget: forget,
        stop: stop,
        over: over,
    };
};

/** The page's own follower, once something asked for it. */
let page: Press | null = null;

/**
 * The presses of the page for what lives as long as it does: one follower, its listeners put on the document at the first
 * call, which a list makes as it starts, before a press it would have to know of.
 *
 * @returns {object} See Press.
 */
export const pagePress = (): Press => {
    if (page === null) {
        page = followPress('theme_dimensions/press:page');
        page.listeners.forEach(([type, listener]) => document.addEventListener(type, listener, true));
    }
    return page;
};

/**
 * Wait for the page's press to be through, if there is one: what an answer is awaited with before it is drawn.
 *
 * What was the newest may no longer be once it resolves: the caller checks after it.
 *
 * @returns {Promise} Resolving at once with no press.
 */
export const pressThrough = async(): Promise<void> => {
    await pagePress().over();
};
