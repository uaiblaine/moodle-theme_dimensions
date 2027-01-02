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
 * The person header kept in line with what core's scripts draw again under it: each test replaces a region of the page
 * as core does (tool_lp/planactions, tool_lp/user_competency_info, report_competency/grading_popup) and reads the header.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, markup} from '../amdmodule';

const part = (name: string): HTMLElement => document.querySelector(`[data-region="dim-comp-person-${name}"]`) as HTMLElement;
const content = (): HTMLElement => document.getElementById('region-main') as HTMLElement;

/**
 * Put a page in place: the header from its own template, with what the server would state, over some content.
 *
 * @param {string} html The content.
 * @param {number} done The competencies the learner is proficient in.
 * @param {number} total All of them.
 * @param {Array} plans The dates that may come next.
 */
const open = (html: string, done = 0, total = 0, plans: object[] = []): void => {
    document.body.innerHTML = `${markup('competency_person')}<div id="region-main">${html}</div>`;
    Object.assign(part('progress').dataset, {done, total, count: '{$a->part} of {$a->whole}', percent: '{$a}%'});
    part('progress').hidden = total === 0;
    part('due').dataset.plans = JSON.stringify(plans);
    load('personheader', {}).init?.();
};

/**
 * Replace the content as core does, and let the module hear of it.
 *
 * @param {string} html The new content.
 * @returns {Promise}
 */
const redraw = async(html: string): Promise<void> => {
    content().innerHTML = html;
    await new Promise((resolve) => {
        setTimeout(resolve, 0);
    });
};

/**
 * The region of a plan's page, down to what the module reads (templates/tool_lp/plan_page.mustache).
 *
 * @param {string} state The plan's state.
 * @param {string} status Its words.
 * @param {number} done The proficient competencies.
 * @param {number} total All of them.
 * @returns {string}
 */
const plan = (state: string, status: string, done: number, total: number): string =>
    `<div data-region="plan-page" data-dim-state="${state}" data-dim-status="${status}" data-dim-done="${done}"`
    + ` data-dim-total="${total}"><h2 data-region="dim-comp-planname">Kitchen plan</h2><dl><dt>Status</dt>`
    + `<dd data-region="dim-comp-planprogress">${done} of ${total}</dd></dl></div>`;

/**
 * Rows of the breakdown report, or the competencies beside one of a plan (templates/competency_learner.mustache).
 *
 * @param {object} rated Competency id => whether the learner is proficient.
 * @param {boolean} list Whether it is the plan's list.
 * @returns {string}
 */
const rated = (rated: Record<number, boolean>, list = false): string => Object.entries(rated).map(([id, proficient]) => (list
    ? `<a data-region="dim-comp-learner-entry" data-competencyid="${id}"><i${proficient ? ' data-dim-proficient="true"' : ''}></i></a>`
    : `<div data-user-competency="true" data-competencyid="${id}"><span class="dim-comp-pill${proficient
        ? ' dim-comp-pill--proficient' : ''}"></span></div>`)).join('');

describe('the person header', () => {
    it('follows a plan: its status, its counts, and its name and progress left to the header', async() => {
        open(plan('active', 'Active', 1, 2), 1, 2);
        await redraw(plan('complete', 'Complete', 3, 3));
        expect([part('status').textContent, part('status').dataset.state]).toEqual(['Complete', 'complete']);
        expect([part('count').textContent, part('percent').textContent]).toEqual(['3 of 3', '100%']);
        const bar = part('progress').querySelector('[role="progressbar"]') as HTMLElement;
        expect(bar.getAttribute('aria-valuenow')).toBe('100');
        expect((bar.firstElementChild as HTMLElement).style.width).toBe('100%');
        expect(bar.firstElementChild?.classList.contains('dim-comp-person__fill--complete')).toBe(true);
        expect((content().querySelector('h2') as HTMLElement).hidden).toBe(true);
        expect((content().querySelector('dd') as HTMLElement).hidden).toBe(true);
        expect((content().querySelector('dt') as HTMLElement).hidden).toBe(false);

        await redraw(plan('active', 'Active', 2, 3));
        expect(part('percent').textContent).toBe('66%');
        expect(bar.firstElementChild?.classList.contains('dim-comp-person__fill--complete')).toBe(false);
        await redraw(plan('active', 'Active', 0, 0));
        expect(part('progress').hidden).toBe(true);
    });

    it('counts a rating given on a page that draws some of the competencies counted', async() => {
        open(rated({4: false, 5: true}), 3, 7);
        await redraw('');
        await redraw(rated({4: true, 5: true}));
        expect(part('count').textContent).toBe('4 of 7');
        await redraw(rated({4: true, 5: false}));
        expect(part('count').textContent).toBe('3 of 7');
    });

    it('counts on the page of one competency of a plan what its rating did to the others too', async() => {
        open(rated({4: false, 5: false, 6: true}, true), 1, 3);
        await redraw(rated({4: true, 5: true, 6: true}, true));
        expect(part('count').textContent).toBe('3 of 3');
        await redraw(rated({4: false, 5: true, 6: true}, true));
        expect(part('count').textContent).toBe('2 of 3');
    });

    it('names the next due date among the plans still active', async() => {
        const node = (id: number, status: string): string => `<li data-region="plan-node" data-id="${id}" data-dim-status="${status}"></li>`;
        const dates = [{id: 8, name: 'Draft', date: '1 May'}, {id: 9, name: 'Soon', date: '2 May'}, {id: 3, name: 'Later', date: '3 May'}];
        open(`<div data-region="plans">${node(8, 'draft')}${node(3, 'active')}${node(9, 'active')}</div>`, 0, 0, dates);
        await redraw(`<div data-region="plans">${node(8, 'draft')}${node(3, 'active')}${node(9, 'complete')}</div>`);
        expect([part('date').textContent, part('plan').textContent, part('due').hidden]).toEqual(['3 May', 'Later', false]);
        await redraw(`<div data-region="plans">${node(8, 'active')}${node(3, 'active')}${node(9, 'complete')}</div>`);
        expect(part('plan').textContent).toBe('Draft');
        await redraw(`<div data-region="plans">${node(3, 'complete')}</div>`);
        expect(part('due').hidden).toBe(true);
    });

    it('keeps the title of the competency the second heading', async() => {
        open('<h2 class="dim-comp-summary__title">Salads</h2>');
        await redraw('<h4 class="dim-comp-summary__title">Salads</h4>');
        const title = content().querySelector('h4');
        expect([title?.getAttribute('role'), title?.getAttribute('aria-level')]).toEqual(['heading', '2']);
    });

    it('does nothing on a page without the header', () => {
        document.body.innerHTML = '<div id="region-main"></div>';
        expect(() => load('personheader', {}).init?.()).not.toThrow();
    });
});
