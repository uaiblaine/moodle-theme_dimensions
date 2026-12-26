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
 * The two AMD bars (the learning plans page, the evidence page) when tool_lp replaces the page's region under a press
 * that left an empty search: the fold the press put off belongs to a region that is gone. leaving.test.ts holds the
 * fold itself.
 *
 * @module     theme_dimensions/tests/press/replaced
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fireEvent} from '@testing-library/react';
import {load, markup} from '../amdmodule';

/** What either page's service answers: one record, one plan. */
const ANSWER = {records: [{id: 1, time: 1001, kind: 'record', competency: ''}], folds: [], total: 1, hasmore: false,
    nexttime: 0, nextid: 0, periodfrom: 0, periodto: 0, facets: {competencies: [], courses: [], plans: []},
    cards: [], favourites: false, tagfilters: '[]', itemclasses: ''};

/** Whether the service still answers. */
let answering = true;

/** What the strings asked for wait on, while a test holds them. */
let words: Promise<void> = Promise.resolve();

/** The core modules, standing in: a string is its own key. */
const CORE: Record<string, unknown> = {
    'core/ajax': {call: () => [answering ? Promise.resolve(ANSWER) : new Promise(() => undefined)]},
    'core/pending': class {
        resolve(): void {
            // Behat's counter, not measured here.
        }
    },
    'core/templates': {renderForPromise: async() => ({
        html: '<li data-region="dim-comp-ev-record" data-dim-key="e1" data-dim-time="1001" data-dim-month="m" '
            + 'data-dim-monthlabel="M"><a class="dim-comp-ev-title">Record</a></li>',
    })},
    'core/str': {
        getString: async(key: string) => {
            await words;
            return key;
        },
        getStrings: async(keys: {key: string}[]) => keys.map(({key}) => key),
    },
};

/** Each bar: its module, its page's template, its region and what only the first render of the page carries. */
const BARS: [string, string, string, Record<string, string>][] = [
    ['plancards', 'tool_lp/plans_page', 'plans', {'data-dim-layout': 'horizontal'}],
    ['competencyevidence', 'tool_lp/user_evidence_list_page', 'user-evidence-list',
        {'data-dim-firstpaint': '1', 'data-dim-platform': '1'}],
];

/**
 * Let every promise already settled run on.
 *
 * @returns {Promise} Settled after them.
 */
const settled = (): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, 0);
});

/**
 * One element of a region.
 *
 * @param {HTMLElement} root The region.
 * @param {string} selector What names it.
 * @returns {HTMLElement} The element.
 */
const inside = (root: HTMLElement, selector: string): HTMLElement => root.querySelector(selector) as HTMLElement;

/**
 * Draw the page's region in place of what the page holds.
 *
 * @param {string} template The page's template.
 * @param {string} region The region's name.
 * @param {object} attributes What this render carries.
 * @returns {HTMLElement} The region.
 */
const draw = (template: string, region: string, attributes: Record<string, string>): HTMLElement => {
    document.body.innerHTML = markup(template);
    const root = document.querySelector(`[data-region="${region}"]`) as HTMLElement;
    // The template keeps the marks of the first render: this one carries what it is given.
    root.removeAttribute('data-dim-layout');
    root.removeAttribute('data-dim-firstpaint');
    Object.entries({'data-dim-userid': '3', ...attributes}).forEach(([name, value]) => root.setAttribute(name, value));
    const node = root.querySelector('[data-region="plan-node"]');
    node?.setAttribute('data-id', '4');
    node?.setAttribute('data-dim-status', 'active');
    return root;
};

/**
 * Open the empty search and press outside it, the click still to come.
 *
 * @param {HTMLElement} root The region.
 * @returns {void}
 */
const leaveUnderPress = (root: HTMLElement): void => {
    inside(root, '[data-action="dim-comp-search-open"]').click();
    expect(document.activeElement).toBe(inside(root, '.dim-comp-search-input'));
    fireEvent.pointerDown(document.body);
    inside(root, '.dim-comp-search-input').blur();
    expect(inside(root, '.dim-comp-search-field').hidden).toBe(false);
};

describe.each(BARS)('theme_dimensions/%s: a region replaced under a press', (module, template, region, first) => {
    it('keeps what the live region paints from the fold of the one that left', async() => {
        window.matchMedia = jest.fn().mockImplementation((query: string) => ({media: query, matches: false}));
        answering = true;
        words = Promise.resolve();
        const init = load(module, CORE).init as () => void;
        const old = draw(template, region, first);
        init();
        await settled();
        // The control: in a region still on the page the same press folds the search.
        leaveUnderPress(old);
        fireEvent.click(document.body);
        expect(inside(old, '.dim-comp-search-field').hidden).toBe(true);

        leaveUnderPress(old);
        const kept = document.querySelectorAll('[data-region="dim-comp-ev-record"]').length;
        expect(kept).toBe(module === 'competencyevidence' ? 1 : 0);
        answering = false;
        let say = (): void => undefined;
        words = new Promise((resolve) => {
            say = resolve;
        });
        const live = draw(template, region, {});
        init();
        await settled();
        expect(old.isConnected).toBe(false);
        expect(live.querySelectorAll('[data-region="dim-comp-ev-record"]')).toHaveLength(kept);
        fireEvent.click(document.body);
        say();
        await settled();
        expect(live.querySelectorAll('[data-region="dim-comp-ev-record"]')).toHaveLength(kept);
        expect(inside(live, '[data-region="dim-comp-total"]').textContent).toMatch(/^competency_(plan|evidence)count/);
    });
});
