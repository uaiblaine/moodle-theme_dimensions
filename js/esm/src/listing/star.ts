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
 * The favourite star of the category showcase's course cards, wherever a card is drawn.
 *
 * A card's star lives on the listing's grid, inside a panel between the posters and on the root's panels; the
 * account's shell arms it on every page of the logged-in showcase, the root's directory included ({@see ./account
 * start}). One delegated listener on the document, never one per card, so a card painted into a panel or appended
 * by "load more" behaves like a card the server drew; arm() is idempotent.
 *
 * An answer asked for before a press on a star paints that course as it was. So the state a reader asked for is kept
 * per course and painted over the cards an answer drew ({@see repaint}), until an answer is asked for after the server
 * said what it stored; a state the server refused is kept no longer. A call that never settles (core's settles nothing
 * that fails once the page has begun to unload, and a page the browser brings back is still marked so) is given up after
 * {@see ANSWER_WAIT}: the star takes presses again, and the next answer is the server's word.
 *
 * The body class it writes is its own mark and shows the star; one module's mark never stands for another's
 * presence. The visitor's page never loads it (categorypublic_source_test).
 *
 * @module     theme_dimensions/listing/star
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fetchOne} from '@moodle/lms/core/ajax';
import {load} from '../amd';

/** Every hook this module reads, written by the card template. */
const SELECTORS = {
    star: '[data-action="dim-star"]',
    starlabel: '[data-region="dim-star-label"]',
};

/** The body class that shows the star: this module's own mark. */
const BODY_CLASS = 'dim-star-js';

/**
 * The theme's guarded wishlist service. Never core's favourites service: it only instantiates the course context,
 * so it would star a course the showcase withholds from this reader.
 */
const TOGGLE_METHOD = 'theme_dimensions_toggle_wishlist';

/** How long a press waits for the server's word before a new one is taken, in ms. */
const ANSWER_WAIT = 10000;

/** Whether the one listener is already installed. */
let armed = false;

/** A course's last press: the state asked for, or stored; whether the server is still to answer, and when it did. */
type Press = {on: boolean, out: boolean, at: number};

/** The presses of the page, by course id. */
const presses = new Map<number, Press>();

/** The order of what matters here: each question asked for cards, and each press the server answered. */
let clock = 0;

/**
 * Note that cards are being asked for.
 *
 * @returns {number} When, for {@see repaint}.
 */
export const asking = (): number => ++clock;

/**
 * Paint one star's three faces: the pressed state, the glyph and the label of what it would do next.
 *
 * @param {HTMLElement} button The star button.
 * @param {boolean} on Whether the course is now a favourite.
 * @returns {void}
 */
const paintStar = (button: HTMLElement, on: boolean): void => {
    button.setAttribute('aria-pressed', on ? 'true' : 'false');
    const icon = button.querySelector('i');
    if (icon) {
        icon.classList.toggle('fa-solid', on);
        icon.classList.toggle('fa-regular', !on);
    }
    const label = button.querySelector(SELECTORS.starlabel);
    const text = on ? button.dataset.starRemove : button.dataset.starAdd;
    if (label && text) {
        label.textContent = text;
    }
};

/**
 * Paint a course's star on every card of it in the page: the one pressed may have been replaced since.
 *
 * @param {number} courseid The course.
 * @param {boolean} on Whether it is a favourite.
 * @returns {void}
 */
const paintCourse = (courseid: number, on: boolean): void => {
    document.querySelectorAll<HTMLElement>(SELECTORS.star).forEach((button) => {
        if (Number(button.dataset.courseid) === courseid) {
            paintStar(button, on);
        }
    });
};

/**
 * Put the reader's own presses over cards just drawn, where the answer that drew them was asked for before the server
 * had stored the press.
 *
 * @param {Element[]} drawn What holds the cards.
 * @param {number} asked When the answer was asked for ({@see asking}); 0 for what the page itself drew.
 * @returns {void}
 */
export const repaint = (drawn: Element[], asked: number): void => {
    drawn.forEach((holder) => holder.querySelectorAll<HTMLElement>(SELECTORS.star).forEach((button) => {
        const press = presses.get(Number(button.dataset.courseid));
        if (press && (press.out || press.at > asked)) {
            paintStar(button, press.on);
        }
    }));
};

/**
 * Wait no longer for a press's answer: the course can be pressed again, and an answer asked for from now on is newer. Its
 * own answer, if it comes after all, is still taken where no newer press has been made.
 *
 * @param {object} press The press.
 * @returns {void}
 */
const giveUp = (press: Press): void => {
    if (press.out) {
        press.out = false;
        press.at = ++clock;
    }
};

/**
 * Flip a star optimistically, then tell the server - and put it back if the server refused.
 *
 * The favourites toggle's count is not refreshed here: it is one number the reader has just changed themselves,
 * and it comes right with the next listing request.
 *
 * @param {HTMLElement} button The star button.
 * @returns {Promise} Resolving when the round trip has finished.
 */
const toggleStar = async(button: HTMLElement): Promise<void> => {
    const courseid = Number(button.dataset.courseid);
    if (presses.get(courseid)?.out) {
        // Two clicks in flight race in the server, and the last to arrive decides the stored state, which need not
        // be the last the reader asked for. By course: an answer may have drawn the card again meanwhile.
        return;
    }
    const wanted = button.getAttribute('aria-pressed') !== 'true';
    const before = presses.get(courseid);
    const press: Press = {on: wanted, out: true, at: 0};
    presses.set(courseid, press);
    paintCourse(courseid, wanted);
    const bound = window.setTimeout(() => giveUp(press), ANSWER_WAIT);
    try {
        const response = await fetchOne<{favourite: boolean}>({
            methodname: TOGGLE_METHOD,
            args: {courseid: courseid, state: wanted},
        });
        if (presses.get(courseid) === press) {
            const stored = Boolean(response.favourite);
            presses.set(courseid, {on: stored, out: false, at: ++clock});
            paintCourse(courseid, stored);
        }
    } catch (error) {
        if (presses.get(courseid) === press) {
            // What the server holds is what it held: the press before this one, if there was one, still stands.
            if (before) {
                presses.set(courseid, before);
            } else {
                presses.delete(courseid);
            }
            paintCourse(courseid, !wanted);
        }
        const Notification = await load('core/notification');
        Notification.exception(error);
    } finally {
        window.clearTimeout(bound);
    }
};

/**
 * Arm the star: its mark on the body and one delegated listener. Safe to call more than once.
 *
 * @returns {void}
 */
export const arm = (): void => {
    document.body.classList.add(BODY_CLASS);
    if (armed) {
        return;
    }
    armed = true;
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const star = target.closest<HTMLElement>(SELECTORS.star);
        if (!star) {
            return;
        }
        event.preventDefault();
        toggleStar(star);
    });
    // Brought back by the browser: what was out when the page was left has lost its answer.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            presses.forEach(giveUp);
        }
    });
};
