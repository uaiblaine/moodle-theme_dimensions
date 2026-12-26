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
 * The profile layer (amd/src/profilelayer.js) under a colour scheme local_accessibility applies after the page loaded:
 * the modes are given up at the next opening, and at once in a layer that is open. The module's own source, compiled by
 * ../amdmodule, against the layer's own template with its strings left out.
 *
 * @module     theme_dimensions/tests/profilelayer/scheme
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, markup} from '../amdmodule';

/** The modules of core and Boost, standing in. */
const CORE: Record<string, unknown> = {
    'bootstrap': {Dropdown: {getInstance: () => null}},
    'theme_boost/colourmode': {init: jest.fn()},
    'core/local/aria/focuslock': {trapFocus: jest.fn(), untrapFocus: jest.fn()},
    'theme_boost/drawers': {eventTypes: {drawerShow: 'theme_boost/drawers:show'}},
    'core/log': {error: jest.fn()},
    'core/pending': class {
        resolve(): void {
            // Behat's counter, not measured here.
        }
    },
};

const toggle = (): HTMLElement => document.querySelector('#user-menu-toggle') as HTMLElement;
const layer = (): HTMLElement => document.querySelector('[data-region="dimensions-profile"]') as HTMLElement;
const mode = (): HTMLButtonElement => document.querySelector('[data-action="set-colourmode"]') as HTMLButtonElement;
const note = (): HTMLElement => document.querySelector('[data-region="dimensions-layer-scheme"]') as HTMLElement;

/**
 * What the person finds in the colour mode control.
 *
 * @returns {object} Whether a mode can be pressed, whether it is marked as chosen, and whether the line says why not.
 */
const modes = (): Record<string, boolean> => ({
    pressed: !mode().disabled,
    chosen: mode().getAttribute('aria-checked') === 'true',
    said: !note().hidden,
});

const FREE = {pressed: true, chosen: true, said: false};
const GIVENUP = {pressed: false, chosen: false, said: true};

/** What local_accessibility does last when it applies a feature. */
const announce = (): void => {
    document.dispatchEvent(new CustomEvent('local_accessibility:changed', {detail: {feature: 'any', value: 'any'}}));
};

describe('the profile layer\'s colour modes', () => {
    beforeEach(() => {
        document.documentElement.removeAttribute('data-a11y-colour');
        document.body.innerHTML = '<a href="#" id="user-menu-toggle" role="button" data-bs-toggle="dropdown">A</a>'
            + markup('profile_layer');
        mode().setAttribute('aria-checked', 'true');
        load('profilelayer', CORE).init?.();
        expect(toggle().hasAttribute('data-bs-toggle')).toBe(false);
    });

    afterEach(() => {
        document.documentElement.removeAttribute('data-a11y-colour');
        document.body.replaceChildren();
    });

    it('are given up when the layer opens after a scheme was applied', () => {
        // The control: with no scheme, an opening leaves them as they are.
        toggle().click();
        expect(layer().hidden).toBe(false);
        expect(modes()).toEqual(FREE);
        toggle().click();

        document.documentElement.setAttribute('data-a11y-colour', 'custom');
        expect(modes()).toEqual(FREE);
        toggle().click();
        expect(modes()).toEqual(GIVENUP);
    });

    it('are given up at once in an open layer, and only for a scheme', () => {
        toggle().click();
        // The control: another feature of the plugin says the same event and leaves no scheme.
        announce();
        expect(modes()).toEqual(FREE);

        document.documentElement.setAttribute('data-a11y-colour', 'custom');
        announce();
        expect(modes()).toEqual(GIVENUP);
    });
});
