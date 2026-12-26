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
 * What must wait for the pointer to come up, for the AMD scripts whose empty search folds when the reader leaves it.
 *
 * The rule, its reasons and its timings are js/esm/src/filterline/press.ts's: this is its copy for the scripts an ES
 * module cannot serve, and the two change together (press_source_test holds them alike).
 *
 * One change waits at a time, on one set of listeners per page: a script calls follow() as it starts, hands
 * afterPress() what moves its layout and awaits pressOver() before it paints an answer.
 *
 * @module     theme_dimensions/local/press
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';

/** How long a release waits for its click, in ms; press.ts says why. */
const CLICK_WAIT = 400;

/** How long a press lasts with no release heard, in ms; press.ts says why. */
const HOLD_MAX = 2000;

/** The press in course, the change that waits for it and the paints it holds. */
const press = {
    followed: false,
    on: false,
    timer: 0,
    waiting: null,
    pending: null,
    held: [],
};

/**
 * The press is over, by its click or by what says there will be none: what waited runs, before the click's own handlers.
 */
const end = () => {
    const change = press.waiting;
    const pending = press.pending;
    window.clearTimeout(press.timer);
    press.on = false;
    press.waiting = null;
    press.pending = null;
    try {
        if (change) {
            change();
        }
    } finally {
        if (pending) {
            pending.resolve();
        }
        // A task later: the click's handlers, and what the browser does with it, come first.
        const through = press.held.splice(0);
        if (through.length) {
            window.setTimeout(() => through.forEach((resolve) => resolve()), 0);
        }
    }
};

/**
 * The press is lost, its release never heard: it ends with no click to come, so what it held is let go at once.
 */
const lose = () => {
    press.held.splice(0).forEach((resolve) => resolve());
    end();
};

/**
 * Run a change of layout now, or once the press in course has ended; the last one given wins.
 *
 * It may run up to 400 ms after the release, or 2 s after a press whose release is never heard: it checks for itself that
 * it is still wanted.
 *
 * @param {Function} change The change.
 */
export const afterPress = (change) => {
    if (!press.on) {
        change();
        return;
    }
    press.waiting = change;
    press.pending = press.pending || new Pending('theme_dimensions/press:fold');
};

/**
 * Wait for the press in course to be through, if there is one: a list painted under the pointer replaces what was pressed.
 *
 * @returns {Promise<void>|null} Null with no press, so a paint the keyboard asked for is not put off.
 */
export const pressOver = () => {
    if (!press.on) {
        return null;
    }
    return new Promise((resolve) => {
        press.held.push(resolve);
    });
};

/**
 * Follow the page's presses, once per page. Captured, so a handler that stops the event does not hide the press.
 */
export const follow = () => {
    if (press.followed) {
        return;
    }
    press.followed = true;
    document.addEventListener('pointerdown', () => {
        window.clearTimeout(press.timer);
        press.on = true;
        // The one timer is this press's: its release, its end or the next press takes the bound off.
        press.timer = window.setTimeout(lose, HOLD_MAX);
    }, true);
    // The pointer is up: its click is still to come, or never will.
    document.addEventListener('pointerup', () => {
        window.clearTimeout(press.timer);
        press.timer = window.setTimeout(end, CLICK_WAIT);
    }, true);
    document.addEventListener('click', end, true);
    document.addEventListener('contextmenu', end, true);
    document.addEventListener('pointercancel', end, true);
    // A dragged link or image ends in no release and no click; press.ts says why.
    document.addEventListener('dragend', end, true);
    document.addEventListener('keydown', (e) => {
        // The Tab key is about to move the focus: nothing it causes waits for a pointer.
        if (e.key === 'Tab') {
            end();
        }
    }, true);
};
