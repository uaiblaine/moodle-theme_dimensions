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
 * The spare entries of the phone's navbar (amd/src/phonemenu.js) as rows of the profile layer: a list item is shown only
 * with its entry. The module's own source, compiled by ../amdmodule, against the two templates it reads.
 *
 * jsdom lays nothing out: the user button's box is what each test says it is.
 *
 * @module     theme_dimensions/tests/phonemenu/spares
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, markup} from '../amdmodule';

const CORE: Record<string, unknown> = {'core/str': {getString: async(key: string) => key}};

/** The user button's right edge, in a navbar 320 wide. */
let edge = 0;

const layer = (): HTMLElement => document.querySelector('[data-region="dimensions-profile"]') as HTMLElement;
const entry = (): HTMLElement => document.querySelector('[data-dimensions-phone="search"]') as HTMLElement;
const main = (): HTMLElement => document.querySelector('#carousel-item-main') as HTMLElement;

/**
 * The layer's rows for the phone, as hidden or not.
 *
 * @returns {boolean[]} One per list item: whether it is hidden.
 */
const rows = (): boolean[] =>
    Array.from(document.querySelectorAll<HTMLElement>('[data-region="dimensions-layer-phone-list"] > li')).map((row) => row.hidden);

/** Say the layer is armed, as amd/src/profilelayer.js does. */
const arm = (): void => {
    layer().classList.add('dimensions-layer-js');
    layer().dispatchEvent(new CustomEvent('theme_dimensions/profilelayer:armed', {bubbles: true}));
};

/**
 * Give the user button a place and let the module measure it.
 *
 * @param {number} right Its right edge.
 */
const resize = (right: number): void => {
    edge = right;
    window.dispatchEvent(new Event('resize'));
};

const start = (): void => {
    load('phonemenu', CORE).init?.();
};

describe('a spare entry of the phone\'s navbar', () => {
    beforeEach(() => {
        edge = 300;
        window.matchMedia = jest.fn().mockImplementation((query: string) => ({media: query, matches: true}));
        window.ResizeObserver = class {
            observe(): void {
                // The tests resize the window.
            }
            unobserve(): void {
                // Never asked for.
            }
            disconnect(): void {
                // Never asked for.
            }
        };
        document.body.innerHTML = `<nav class="navbar fixed-top"><div id="usernavigation">
            <div class="dropdown"><a href="#" id="user-menu-toggle">A</a><div id="user-action-menu">
            <div id="carousel-item-main"><a class="dropdown-item">Log out</a></div></div></div>
            ${markup('navbar_phonemenu')}</div></nav>${markup('profile_layer')}`;
        const holder = document.querySelector('template[data-region="dimensions-phonemenu"]') as HTMLTemplateElement;
        const printed = holder.content.querySelector('[data-dimensions-phone]') as HTMLElement;
        printed.dataset.dimensionsPhone = 'search';
        delete printed.dataset.action;
        // As the server prints a spare entry.
        expect(printed.hidden && 'dimensionsSpare' in printed.dataset).toBe(true);
        const nav = document.querySelector('nav') as HTMLElement;
        nav.getBoundingClientRect = () => new DOMRect(0, 0, 320, 60);
        const toggle = document.querySelector('#user-menu-toggle') as HTMLElement;
        toggle.getBoundingClientRect = () => new DOMRect(edge - 40, 0, 40, 40);
    });

    afterEach(() => document.body.replaceChildren());

    it('takes its list item with it in and out of the layer', () => {
        arm();
        start();
        expect([entry().hidden, rows()]).toEqual([true, [true]]);
        resize(400);
        expect([entry().hidden, rows()]).toEqual([false, [false]]);
        resize(300);
        expect([entry().hidden, rows()]).toEqual([true, [true]]);
    });

    it.each([[300, true], [400, false]])('keeps its state in a layer armed after it was measured (%i)', (right, hidden) => {
        edge = right;
        start();
        expect(rows()).toEqual([]);
        expect(entry().hidden).toBe(hidden);
        arm();
        expect([entry().hidden, rows()]).toEqual([hidden, [hidden]]);
    });

    it('leaves the user menu\'s panel shown when it is hidden there', () => {
        start();
        resize(400);
        expect(main().contains(entry())).toBe(true);
        expect([entry().hidden, main().hidden]).toEqual([false, false]);
        resize(300);
        expect([entry().hidden, main().hidden]).toEqual([true, false]);
    });
});
