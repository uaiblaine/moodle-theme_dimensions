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
 * The evidence page's feed (amd/src/competencyevidence.js) under a failed read and a second choice made while the first
 * loads: the module's own source, compiled here, against the page's own template with the strings left out.
 *
 * An AMD module is outside core's Jest transform, so the source is compiled by hand and its four core modules are
 * stand-ins; every request is settled by the test.
 *
 * @module     theme_dimensions/tests/competencyevidence/feed
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readFileSync} from 'fs';
import {join} from 'path';
import {ModuleKind, ScriptTarget, transpileModule} from 'typescript';

const THEME = join(__dirname, '../../../..');

type Request = {args: Record<string, unknown>, resolve: (value: unknown) => void, reject: (error: unknown) => void};

/** Every request to the feed, in order. */
let requests: Request[] = [];

/**
 * The page's markup, from its own template: the first render of a viewer with no prior evidence who may read the
 * platform's records.
 *
 * @returns {string} The HTML.
 */
const page = (): string => readFileSync(join(THEME, 'templates/tool_lp/user_evidence_list_page.mustache'), 'utf8')
    .replace(/\{\{!.*?\}\}/s, '')
    .replace(/\{\{#evidence\}\}.*?\{\{\/evidence\}\}/s, '')
    .replace(/\{\{#js\}\}.*?\{\{\/js\}\}/s, '')
    .replace(/\{\{[^}]*\}\}\}?/g, '');

/**
 * Compile and start the module on a fresh page.
 *
 * @returns {void}
 */
const start = (): void => {
    document.body.innerHTML = page();
    const root = document.querySelector('[data-region="user-evidence-list"]') as HTMLElement;
    root.setAttribute('data-dim-firstpaint', '1');
    root.setAttribute('data-dim-platform', '1');
    root.setAttribute('data-dim-userid', '3');
    const core: Record<string, unknown> = {
        'core/ajax': {call: ([{args}]: {args: Record<string, unknown>}[]) => [new Promise((resolve, reject) => {
            requests.push({args, resolve, reject});
        })]},
        'core/pending': class {
            resolve(): void {
                // Behat's counter, not measured here.
            }
        },
        'core/templates': {renderForPromise: async(name: string, {records}: {records: {id: number, time: number}[]}) => ({
            html: records.map(({id, time}) => `<li data-region="dim-comp-ev-record" data-dim-key="e${id}"
                data-dim-time="${time}" data-dim-month="m" data-dim-monthlabel="M"><a class="dim-comp-ev-title">Record ${id}
                </a></li>`).join(''),
        })},
        'core/str': {
            getString: async(key: string) => key,
            getStrings: async(keys: {key: string}[]) => keys.map(({key}) => key),
        },
    };
    const {outputText} = transpileModule(readFileSync(join(THEME, 'amd/src/competencyevidence.js'), 'utf8'),
        {compilerOptions: {module: ModuleKind.CommonJS, target: ScriptTarget.ES2022, esModuleInterop: true}});
    const exported: {init?: () => void} = {};
    // eslint-disable-next-line no-new-func
    new Function('require', 'exports', outputText)((name: string) => core[name], exported);
    exported.init?.();
};

/**
 * An answer of the feed.
 *
 * @param {Array} ids The records' ids, newest first.
 * @param {object} more Fields to replace.
 * @returns {object} The answer.
 */
const answer = (ids: number[], more: Record<string, unknown> = {}): Record<string, unknown> => ({
    records: ids.map((id) => ({id, time: 1000 + id, kind: 'record', competency: ''})),
    folds: [],
    total: ids.length,
    facets: {competencies: [{id: 5, name: 'Algebra', count: 1}], courses: [], plans: []},
    periodfrom: 0,
    periodto: 0,
    hasmore: false,
    nexttime: 0,
    nextid: 0,
    ...more,
});

/**
 * Let every promise already settled run on.
 *
 * @returns {Promise} Settled after them.
 */
const settled = (): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, 0);
});

/**
 * One element of the page.
 *
 * @param {string} name Its data-region or data-action, without the prefix.
 * @returns {HTMLElement} The element.
 */
const part = (name: string): HTMLElement =>
    document.querySelector(`[data-region="dim-comp-${name}"], [data-action="dim-comp-${name}"]`) as HTMLElement;

/**
 * The platform's records shown, by key.
 *
 * @returns {Array} The keys.
 */
const records = (): string[] => Array.from(document.querySelectorAll<HTMLElement>('[data-region="dim-comp-ev-record"]'))
    .filter((node) => !node.hidden).map((node) => node.dataset.dimKey ?? '');

/**
 * What the "From the platform" cell counts.
 *
 * @returns {string} The count, or the dash.
 */
const cell = (): string =>
    document.querySelector('[data-value="platform"] [data-region="dim-comp-scope-count"]')?.textContent ?? '';

/**
 * Ask for the last month, or clear the period.
 *
 * @param {string} name The period's button: periodclear, or a quick option's value.
 * @returns {void}
 */
const period = (name: string): void => {
    const layer = part('ev-periodlayer');
    (name === 'periodclear' ? part('ev-periodclear') : layer.querySelectorAll<HTMLElement>('[data-dim-quick]')[0]).click();
};

beforeEach(() => {
    requests = [];
    window.matchMedia = jest.fn().mockReturnValue({matches: false, addEventListener: jest.fn()});
    jest.spyOn(window.console, 'error').mockImplementation(() => undefined);
});

describe('the evidence page\'s records', () => {
    it('drops the records of the criteria before when the new ones fail, and the retry asks for the new ones', async() => {
        start();
        requests[0].resolve(answer([2, 1], {hasmore: true, nexttime: 1001, nextid: 1, total: 9}));
        await settled();
        // The control: the first page is drawn, and older records may be asked for.
        expect(records()).toEqual(['e2', 'e1']);
        expect(part('ev-more').hidden).toBe(false);
        expect(part('ev-failed').hidden).toBe(true);

        period('quick');
        expect(requests).toHaveLength(2);
        requests[1].reject(new Error('down'));
        await settled();
        expect(records()).toEqual([]);
        expect(part('ev-failed').hidden).toBe(false);
        expect(part('ev-more').hidden).toBe(true);
        expect(part('ev-nomatch').hidden).toBe(true);
        expect(part('ev-noprior').hidden).toBe(true);
        expect(cell()).toBe('–');
        expect(part('total').textContent).toBe('');

        part('ev-retry').focus();
        part('ev-retry').click();
        expect(document.activeElement).toBe(part('ev-list'));
        expect(part('ev-failed').hidden).toBe(true);
        expect(requests).toHaveLength(3);
        expect(requests[2].args).toEqual(requests[1].args);
        expect(requests[2].args).toMatchObject({beforetime: 0, beforeid: 0});
        requests[2].resolve(answer([3]));
        await settled();
        expect(records()).toEqual(['e3']);
    });

    it('says no count and no empty state while another choice loads after a failure', async() => {
        start();
        expect([cell(), part('total').textContent, part('ev-noprior').hidden]).toEqual(['–', '', true]);
        requests[0].reject(new Error('down'));
        await settled();
        period('quick');
        await settled();
        expect(part('ev-loading').hidden).toBe(false);
        expect([cell(), part('total').textContent, part('ev-noprior').hidden]).toEqual(['–', '', true]);
        // The control: an answer with nothing in it is a count, and says so.
        requests[1].resolve(answer([]));
        await settled();
        expect([cell(), part('total').textContent, part('ev-noprior').hidden]).toEqual(['0', 'competency_evidencecount', false]);
    });

    it('keeps the page and asks for the same next one when it is the next one that fails', async() => {
        start();
        requests[0].resolve(answer([2], {hasmore: true, nexttime: 1002, nextid: 2, total: 2}));
        await settled();
        part('ev-more').click();
        requests[1].reject(new Error('down'));
        await settled();
        expect(records()).toEqual(['e2']);
        expect(part('ev-failed').hidden).toBe(false);
        expect(part('ev-more').hidden).toBe(true);
        part('ev-retry').click();
        expect(requests[2].args).toMatchObject({beforetime: 1002, beforeid: 2});
        requests[2].resolve(answer([1], {total: 2}));
        await settled();
        expect(records()).toEqual(['e2', 'e1']);
    });

    it('draws only the newest choice, whichever answer comes first, a failure included', async() => {
        start();
        requests[0].resolve(answer([1]));
        await settled();
        period('quick');
        period('periodclear');
        expect(requests).toHaveLength(3);
        requests[2].resolve(answer([3]));
        await settled();
        requests[1].reject(new Error('down'));
        await settled();
        expect(records()).toEqual(['e3']);
        expect(part('ev-failed').hidden).toBe(true);
    });
});
