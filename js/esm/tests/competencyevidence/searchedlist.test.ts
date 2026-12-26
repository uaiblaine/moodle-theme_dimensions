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
 * A filter of the evidence page with more options than its panel lists at once (amd/src/competencyevidence.js): where
 * the focus stands after a press on a row, which draws every row again. The module's own source, compiled by
 * ../amdmodule, against the page's own template with the strings left out.
 *
 * @module     theme_dimensions/tests/competencyevidence/searchedlist
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fireEvent} from '@testing-library/react';
import {load, markup} from '../amdmodule';

/** Nine competencies: one more than the panel shows without a search. */
const ANSWER = {records: [], folds: [], total: 0, hasmore: false, nexttime: 0, nextid: 0, periodfrom: 0, periodto: 0,
    facets: {competencies: Array.from({length: 9}, (_, index) => ({id: index + 1, name: `Skill ${index + 1}`, count: 1})),
        courses: [], plans: []}};

const CORE: Record<string, unknown> = {
    'core/ajax': {call: () => [Promise.resolve(ANSWER)]},
    'core/pending': class {
        resolve(): void {
            // Behat's counter, not measured here.
        }
    },
    'core/templates': {renderForPromise: async() => ({html: ''})},
    'core/str': {
        getString: async(key: string) => key,
        getStrings: async(keys: {key: string}[]) => keys.map(({key}) => key),
    },
};

const find = (): HTMLInputElement => document.querySelector('.dim-comp-fpanel-find') as HTMLInputElement;
const row = (id: number): HTMLElement | null =>
    document.querySelector<HTMLElement>(`.dim-comp-fpanel-list button[data-value="${id}"]`);

/**
 * Let every promise already settled run on.
 *
 * @returns {Promise} Settled after them.
 */
const settled = (): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, 0);
});

/**
 * Press an option's row, by the keyboard: the focus is on it.
 *
 * @param {number} id The option.
 * @returns {Promise} The row pressed, once the rows were drawn again.
 */
const press = async(id: number): Promise<HTMLElement> => {
    const pressed = row(id) as HTMLElement;
    pressed.focus();
    expect(document.activeElement).toBe(pressed);
    pressed.click();
    await settled();
    expect(pressed.isConnected).toBe(false);
    return pressed;
};

describe('a searched filter of the evidence page', () => {
    beforeEach(async() => {
        window.matchMedia = jest.fn().mockImplementation((query: string) => ({media: query, matches: false}));
        document.body.innerHTML = markup('tool_lp/user_evidence_list_page');
        const root = document.querySelector('[data-region="user-evidence-list"]') as HTMLElement;
        root.setAttribute('data-dim-firstpaint', '1');
        root.setAttribute('data-dim-platform', '1');
        root.setAttribute('data-dim-userid', '3');
        load('competencyevidence', CORE).init?.();
        await settled();
        (document.querySelector('[data-action="dim-comp-filters"]') as HTMLElement).click();
        await settled();
        expect(document.querySelectorAll('.dim-comp-fpanel-list button')).toHaveLength(9);
    });

    afterEach(() => document.body.replaceChildren());

    it('gives the focus to the new row of the option pressed', async() => {
        await press(7);
        expect(row(7)?.getAttribute('aria-pressed')).toBe('true');
        expect(document.activeElement).toBe(row(7));
    });

    it('gives the focus to the search field when the option released has no row left', async() => {
        await press(7);
        find().value = 'Skill 2';
        fireEvent.input(find());
        await settled();
        // The option in force is listed though the search does not match it; released, it is not.
        expect(row(7)).not.toBeNull();
        await press(7);
        expect(row(7)).toBeNull();
        expect(row(2)).not.toBeNull();
        expect(document.activeElement).toBe(find());
    });
});
