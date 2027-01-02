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
 * One competency of one learner after core's actions on it: core's modules are stood in for, each giving what core's gives, and
 * the content is the template's own (templates/competency_learner.mustache).
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, markup} from '../amdmodule';

type Handler = () => void;
type Answer = {html: string, resolve: () => void, reject: (error: Error) => void, args: unknown[]};

/** What the page's scripts were told: core's events by name, and the requests made. */
const heard: Record<string, Handler> = {};
let asked: Answer[] = [];
let failed: Error[] = [];
let loaded: unknown[] = [];

/** A core object with events: what it is told to call is kept. */
class Events {
    on(name: string, handler: Handler): this {
        heard[name] = handler;
        return this;
    }

    registerEvents(selector: string): void {
        expect(document.querySelectorAll(selector).length).toBeGreaterThan(0);
    }
}

const core = {
    'core/fragment': {loadFragment: (...args: unknown[]) => new Promise((resolve, reject) => {
        const answer = {html: '', args, reject, resolve: () => resolve(answer.html)} as Answer;
        asked.push(answer);
    })},
    'core/notification': {exception: (error: Error) => failed.push(error)},
    'core/pending': class {
        resolve(): void {
            pending--;
        }

        constructor() {
            pending++;
        }
    },
    'core/str': {getStrings: () => Promise.resolve([])},
    'core/templates': {replaceNode: (node: HTMLElement, html: string) => {
        node.outerHTML = html;
    }},
    'tool_lp/evidence_delete': {register: jest.fn()},
    'tool_lp/grade_user_competency_inline': class extends Events {
        constructor(...args: unknown[]) {
            super();
            graded = args;
        }
    },
    'tool_lp/user_competency_workflow': Events,
};
let pending = 0;
let graded: unknown[] = [];

/**
 * The content as the server sends it.
 *
 * @param {string} rating The rating's name.
 * @param {string} id The root's id.
 * @returns {string}
 */
const content = (rating: string, id = 'root-1'): string => {
    const page = document.createElement('div');
    page.innerHTML = markup('competency_learner');
    page.querySelector('[data-region="dim-comp-learner-group"]')?.insertAdjacentHTML('beforeend',
        '<li data-region="evidence" data-id="9"></li>');
    const root = page.firstElementChild as HTMLElement;
    root.id = id;
    Object.assign(root.dataset, {
        contextid: '30', userid: '6', competencyid: '8', planid: '2', courseid: '', groupid: '-1', scaleid: '3', choose: 'Choose',
    });
    (root.querySelector('[data-region="dim-comp-learner-verdict"]') as HTMLElement).textContent = ` ${rating}\n  says who `;
    (root.querySelector('[data-region="dim-comp-learner-status"]') as HTMLElement).textContent = ' Waiting ';
    (root.querySelector('[data-region="dim-comp-learner-rate"]') as HTMLElement).id = 'rate_1';
    root.insertAdjacentHTML('beforeend', '<details data-region="dim-comp-learner-fold" data-key="about"></details>'
        + '<details data-region="dim-comp-learner-fold" data-key="comments">'
        + '<div data-region="dim-comp-learner-comments" data-cid="c1" data-area="user_competency"></div>'
        + '<button hidden id="comment-link-c1"></button></details>');
    return root.outerHTML;
};

const part = (region: string): HTMLElement => document.querySelector(`[data-region="dim-comp-learner-${region}"]`) as HTMLElement;
const root = (): HTMLElement => document.querySelector('[data-region="dim-comp-learner"]') as HTMLElement;
const fold = (key: string): HTMLDetailsElement => root().querySelector(`details[data-key="${key}"]`) as HTMLDetailsElement;
const settle = (): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, 0);
});

/**
 * Put the page in place and arm it.
 */
const open = (): void => {
    document.body.innerHTML = `<div id="region-main">${content('Developing')}</div>`;
    (load('learnercompetency', core).init as (id: string) => void)('root-1');
};

/**
 * Let a request be answered.
 *
 * @param {number} index Which request.
 * @param {string} html The content.
 */
const answer = async(index: number, html: string): Promise<void> => {
    asked[index].html = html;
    asked[index].resolve();
    await settle();
};

beforeEach(() => {
    asked = [];
    failed = [];
    loaded = [];
    pending = 0;
    const page = globalThis as unknown as {M: object};
    Object.assign(page, {'Y': {use: (name: string, ready: Handler) => ready()}});
    Object.assign(page.M, {'core_comment': {init: (y: unknown, options: unknown) => loaded.push(options)}});
});

describe('a competency of a learner', () => {
    it('is asked of the server again after a rating, and its verdict is said', async() => {
        open();
        expect(graded).toEqual(['#rate_1', '3', '8', '6', '2', '', 'Choose']);
        heard.competencyupdated();
        expect(asked[0].args).toEqual(['theme_dimensions', 'learner_competency', '30',
            {planid: '2', courseid: '', competencyid: '8', groupid: '-1'}]);
        expect([root().getAttribute('aria-busy'), pending]).toEqual(['true', 1]);
        await answer(0, content('Proficient', 'root-2'));
        expect(root().id).toBe('root-2');
        expect([part('live').getAttribute('role'), part('live').textContent]).toEqual(['status', 'Proficient says who']);
        expect(pending).toBe(0);
    });

    it('draws only the newest answer', async() => {
        open();
        heard.competencyupdated();
        heard['status-changed']();
        await answer(0, content('Oldest', 'root-2'));
        expect(root().id).toBe('root-1');
        await answer(1, content('Newest', 'root-3'));
        expect(root().id).toBe('root-3');

        open();
        heard.competencyupdated();
        heard['status-changed']();
        await answer(3, content('Newest', 'root-3'));
        await answer(2, content('Oldest', 'root-2'));
        expect(root().id).toBe('root-3');
        expect(pending).toBe(0);
    });

    it('is asked again when core took a piece of evidence away, and for nothing else that goes', async() => {
        open();
        fold('about').remove();
        await settle();
        expect(asked).toHaveLength(0);
        (root().querySelector('[data-region="evidence"]') as HTMLElement).remove();
        await settle();
        expect(asked).toHaveLength(1);
        await answer(0, content('Developing', 'root-2'));
        expect(document.activeElement).toBe(part('evidence-title'));
    });

    it('keeps the folds as the reader left them and gives the focus back', async() => {
        open();
        fold('about').open = true;
        part('rate').focus();
        heard.competencyupdated();
        await answer(0, content('Proficient', 'root-2'));
        expect([fold('about').open, fold('comments').open]).toEqual([true, false]);
        expect(document.activeElement).toBe(part('rate'));

        open();
        const review = (): HTMLElement => root().querySelector('[data-region="user-competency-status"] button') as HTMLElement;
        review().focus();
        heard['status-changed']();
        await answer(1, content('Developing', 'root-2'));
        expect(document.activeElement).toBe(review());
        expect(part('live').textContent).toBe('Waiting');
    });

    it('leaves the focus where the reader took it meanwhile', async() => {
        open();
        document.body.insertAdjacentHTML('beforeend', '<input id="elsewhere">');
        heard.competencyupdated();
        document.getElementById('elsewhere')?.focus();
        await answer(0, content('Proficient', 'root-2'));
        expect(document.activeElement?.id).toBe('elsewhere');
    });

    it('says a failure and stays as it was', async() => {
        open();
        heard['error-occured']();
        asked[0].reject(new Error('No way'));
        await settle();
        expect(failed.map(({message}) => message)).toEqual(['No way']);
        expect([root().id, root().hasAttribute('aria-busy'), pending]).toEqual(['root-1', false, 0]);
    });

    it('loads the comments once, when their fold is first open', async() => {
        open();
        await settle();
        expect(loaded).toHaveLength(0);
        const pressed = jest.fn();
        (document.getElementById('comment-link-c1') as HTMLElement).addEventListener('click', pressed);
        const comments = fold('comments');
        for (const state of [true, false, true]) {
            comments.open = state;
            comments.dispatchEvent(new Event('toggle'));
        }
        await settle();
        expect(loaded).toEqual([expect.objectContaining({'client_id': 'c1', 'commentarea': 'user_competency', 'notoggle': true})]);
        expect(pressed).toHaveBeenCalledTimes(1);
    });
});
