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
 * Tests for the listing's store over a stand-in shell: the actions, the history, the requests and their tickets.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {current, init as start} from '../../src/listing/store';
import {AREAS, LISTING} from '../../src/listing/events';
import type {Rows, Shell} from '../../src/listing/store';
import {pagePress} from '../../src/filterline/press';

/** What the stand-in shell was told, in order. */
let told: string[];

/** The answers the stand-in service hands out, one per request, in order. */
let answers: Array<{resolve: (rows: Rows) => void, reject: (error: unknown) => void, page: number}>;

/**
 * A stand-in shell that records every call.
 *
 * @returns {object}
 */
const shellOf = (): Shell => ({
    mark: 'dim-test-js',
    normalise: jest.fn(() => told.push('normalise')),
    rows: jest.fn((page: number) => new Promise<Rows>((resolve, reject) => {
        told.push('rows ' + page);
        answers.push({resolve: resolve, reject: reject, page: page});
    })),
    failed: jest.fn((page: number, append: boolean) => told.push(`failed ${page} ${append}`)),
    // With the address it saw: a change is told before the address is written.
    changed: jest.fn((kind: string) => told.push(`changed ${kind} ${window.location.search}`)),
    written: jest.fn(() => told.push('written ' + window.location.search)),
    leave: jest.fn((url: URL) => told.push('leave ' + url.search)),
    discard: jest.fn(),
    painted: jest.fn((items: HTMLElement[]) => told.push('painted ' + items.length)),
    answered: jest.fn(() => told.push('answered')),
    unmounted: jest.fn(() => told.push('unmounted')),
    areas: {props: {links: true}, client: {ask: jest.fn()}},
});

/**
 * A listing section as the server draws it: a toolbar, a flat tree, a grid of two cards and the pager.
 *
 * @param {boolean} toolbar Whether the page draws its toolbar.
 * @param {string} payload The listing's data-vitrine.
 * @returns {void}
 */
const page = (toolbar = true, payload = '{"page":0,"total":3,"hasmore":true}'): void => {
    document.body.innerHTML = `<section data-region="dim-vitrine" data-vitrine='${payload}'>`
        + (toolbar ? '<form data-region="dim-vitrine-toolbar" id="t"><input type="search" name="q">'
            + '<div data-region="dim-organise-menu" role="menu">'
            + '<button type="submit" data-action="dim-organise" name="group" value="category" aria-checked="false"></button>'
            + '<button type="submit" data-action="dim-organise" name="group" value="none" aria-checked="true"></button>'
            + '<button type="submit" data-action="dim-organise" name="sort" value="name" aria-checked="true"></button>'
            + '<button type="submit" data-action="dim-organise" name="sort" value="recent" aria-checked="false"></button>'
            + '</div></form>' : '')
        + '<nav data-region="dim-vitrine-tree"><a data-region="dim-tree-link" data-categoryid="9" href="#">Area</a></nav>'
        + '<p data-region="dim-toolbar-notice" hidden></p>'
        + '<div data-region="dim-areas"><ol><li data-region="dim-panel"></li></ol></div>'
        + '<ul data-region="dim-vitrine-grid"><li><article>Old</article></li></ul>'
        + '<button data-action="dim-loadmore" data-label="Load more">Load more</button></section>';
};

/**
 * An answer with the given cards.
 *
 * @param {number} count How many cards.
 * @param {number} at The page answered.
 * @returns {object}
 */
const rowsOf = (count: number, at = 0): Rows => ({
    cards: Array.from({length: count}, (_, i) => ({id: i})), page: at, total: count, hasmore: false,
});

/**
 * Let the request chain settle, the bridge's loading of core/templates included.
 *
 * @returns {Promise}
 */
const settle = async(): Promise<void> => {
    for (let round = 0; round < 3; round++) {
        await new Promise((resolve) => setTimeout(resolve, 0));
    }
};

/**
 * The text of the grid's articles.
 *
 * @returns {string[]}
 */
const grid = (): string[] => Array.from(document.querySelectorAll('[data-region="dim-vitrine-grid"] article'))
    .map((article) => article.textContent || '');

const push = jest.spyOn(window.history, 'pushState');

/**
 * Add the price group to the toolbar: the server's hidden shell, or the group with its radios.
 *
 * @param {string[]} values The radios' values, none for the shell.
 * @returns {HTMLElement} The group.
 */
const priceGroup = (values: string[] = []): HTMLElement => {
    const form = document.querySelector('[data-region="dim-vitrine-toolbar"]') as HTMLElement;
    form.insertAdjacentHTML('beforeend', '<div data-region="dim-filters-panel">'
        + `<fieldset data-region="dim-vitrine-group" data-name="price"${values.length ? '' : ' hidden'}>`
        + '<legend>Price</legend><div data-region="dim-pill-track">'
        + values.map((value) => `<input type="radio" name="price" id="p-${value}" value="${value}">`
            + `<label for="p-${value}">${value} <span data-region="dim-pill-count"></span></label>`).join('')
        + '</div></fieldset></div>');
    return form.querySelector('[data-name="price"]') as HTMLElement;
};

/**
 * An answer's price group, as the rows services send it, with one option picked or none.
 *
 * @param {string} picked The option picked, '' for "All".
 * @returns {Array}
 */
const priceFacets = (picked: string): object[] => [{name: 'price', anyid: 'p-0', anylabel: 'All', anychecked: picked === '',
    options: ['free', 'paid'].map((value) => ({id: 'p-' + value, value: value, label: value, count: 2, hascount: true,
        checked: value === picked}))}];

/**
 * Choose a radio of the toolbar, as a reader does.
 *
 * @param {string} name The radio's name.
 * @param {string} value Its value.
 * @returns {void}
 */
const pick = (name: string, value: string): void => {
    const input = document.querySelector(`input[name="${name}"][value="${value}"]`) as HTMLInputElement;
    input.checked = true;
    input.dispatchEvent(new Event('change', {bubbles: true}));
};

/**
 * Press an item of the Organise menu, as a reader does.
 *
 * @param {string} name The item's section: group or sort.
 * @param {string} value Its value.
 * @returns {MouseEvent} The press, to read whether the store took it.
 */
const choose = (name: string, value: string): MouseEvent => {
    const item = document.querySelector(`[data-action="dim-organise"][name="${name}"][value="${value}"]`) as HTMLElement;
    const press = new MouseEvent('click', {bubbles: true, cancelable: true});
    item.dispatchEvent(press);
    return press;
};

beforeEach(() => {
    told = [];
    answers = [];
    push.mockClear();
    window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name');
    mockAmdModule('core/templates', {
        renderForPromise: jest.fn(async(name: string, context: {id: number}) =>
            ({html: `<article>${context.id}</article>`, js: ''})),
        appendNodeContents: jest.fn((element: Element, html: string) => element.insertAdjacentHTML('beforeend', html)),
    });
});

describe('theme_dimensions/listing/store', () => {
    it('arms the page with the history\'s listener before the posters are handed over, and fetches nothing', () => {
        page();
        const order: string[] = [];
        const listen = jest.spyOn(window, 'addEventListener').mockImplementation(((type: string) => {
            order.push('listen ' + type);
        }) as never);
        const append = jest.spyOn(Element.prototype, 'append').mockImplementation(function(this: Element, ...nodes) {
            order.push('append to ' + this.getAttribute('data-region'));
            nodes.forEach((node) => this.appendChild(node as Node));
        });
        const shell = shellOf();
        expect(start(shell, 7)).toBe(true);
        listen.mockRestore();
        append.mockRestore();
        expect(order.slice(0, 2)).toEqual(['listen popstate', 'append to dim-areas']);
        expect(document.body.classList.contains('dim-test-js')).toBe(true);
        expect(told).toEqual(['normalise', 'written ?categoryid=7&sort=name']);
        expect(shell.rows).not.toHaveBeenCalled();
    });

    it('arms a root without a search line for its posters alone, with no listener of the history', () => {
        document.body.classList.remove('dim-test-js');
        page(false);
        const listen = jest.spyOn(window, 'addEventListener');
        start(shellOf(), 0);
        expect(listen).not.toHaveBeenCalledWith('popstate', expect.anything());
        listen.mockRestore();
        expect(document.querySelector('[data-region="dim-areas"] [data-react-component]')).not.toBeNull();
        expect(document.body.classList.contains('dim-test-js')).toBe(false);
    });

    it('pushes one entry for a tree press, asks page zero, is busy until then, and tells the shell first', async() => {
        page();
        start(shellOf(), 7);
        // As the posters' component hears the answer: after the shell, which may have to word an opening inside it.
        const heard = (): number => told.push('criteria');
        document.addEventListener('dim-vitrine:criteria', heard);
        (document.querySelector('[data-region="dim-tree-link"]') as HTMLElement).click();
        expect(push).toHaveBeenCalledTimes(1);
        expect(current().cat).toBe(9);
        expect(told.slice(2)).toEqual(['changed tree ?categoryid=7&sort=name', 'written ?categoryid=7&sort=name&cat=9', 'rows 0']);
        const root = document.querySelector('[data-region="dim-vitrine"]') as HTMLElement;
        expect(root.getAttribute('aria-busy')).toBe('true');
        answers[0].resolve(rowsOf(2));
        await settle();
        expect(grid()).toEqual(['0', '1']);
        expect(root.hasAttribute('aria-busy')).toBe(false);
        document.removeEventListener('dim-vitrine:criteria', heard);
        expect(told.slice(5)).toEqual(['painted 2', 'answered', 'criteria']);
    });

    it('clears the period from the date layer in place, and fetches nothing where no period is set', async() => {
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name&from=2026-05-01&to=2026-05-09');
        page();
        const form = document.querySelector('[data-region="dim-vitrine-toolbar"]') as HTMLElement;
        form.insertAdjacentHTML('beforeend', '<a data-action="dim-period-clear" href="/course/index.php?categoryid=7">Clear period</a>');
        start(shellOf(), 7);
        const clear = form.querySelector('[data-action="dim-period-clear"]') as HTMLElement;
        const click = new MouseEvent('click', {bubbles: true, cancelable: true});
        clear.dispatchEvent(click);
        // In place: no navigation, both bounds gone, one request for page zero.
        expect(click.defaultPrevented).toBe(true);
        expect(current().datefrom).toBe('');
        expect(current().dateto).toBe('');
        expect(told.filter((entry) => entry.startsWith('rows'))).toEqual(['rows 0']);
        answers[0].resolve(rowsOf(1));
        await settle();

        // Pressed again with no period, it asks for nothing and still does not leave the page.
        const again = new MouseEvent('click', {bubbles: true, cancelable: true});
        clear.dispatchEvent(again);
        expect(again.defaultPrevented).toBe(true);
        expect(told.filter((entry) => entry.startsWith('rows'))).toEqual(['rows 0']);
    });

    it('paints nothing of an answer a newer request overtook, and lets only the latest failure fall back', async() => {
        page();
        start(shellOf(), 7);
        const radio = (value: string): void => choose('sort', value);
        radio('recent');
        (document.querySelector('[data-region="dim-tree-link"]') as HTMLElement).click();
        answers[1].resolve(rowsOf(1));
        await settle();
        answers[0].resolve(rowsOf(3));
        await settle();
        expect(grid()).toEqual(['0']);
        (document.querySelector('[data-region="dim-tree-link"]') as HTMLElement).dataset.categoryid = '8';
        (document.querySelector('[data-region="dim-tree-link"]') as HTMLElement).click();
        radio('name');
        answers[2].reject(new Error('gone'));
        answers[3].reject(new Error('gone'));
        await settle();
        expect(told.filter((line) => line.startsWith('failed'))).toEqual(['failed 0 false']);
    });

    /**
     * Dispatch a pointer's event on a card of the grid, or its click.
     *
     * @param {string} type The event.
     * @returns {void}
     */
    const onCard = (type: string): void => {
        (document.querySelector('[data-region="dim-vitrine-grid"] article') as HTMLElement)
            .dispatchEvent(new MouseEvent(type, {bubbles: true}));
    };

    it('holds an answer that lands under a press until its click is through, and paints the newest alone', async() => {
        // Changes that must make it fail: the cards replaced under the press; the repaint before the click's own handlers;
        // an answer a newer request overtook while it was held painted after all.
        page();
        start(shellOf(), 7);
        const seen: string[][] = [];
        document.querySelector('[data-region="dim-vitrine"]')?.addEventListener('click', () => seen.push(grid()));
        choose('sort', 'recent');
        seen.length = 0;
        onCard('pointerdown');
        answers[0].resolve(rowsOf(3));
        await settle();
        expect(grid()).toEqual(['Old']);
        choose('sort', 'name');
        // The press is still down: a click made by code would end it, so it is begun again.
        onCard('pointerdown');
        answers[1].resolve(rowsOf(2));
        await settle();
        expect(grid()).toEqual(['Old']);
        seen.length = 0;
        onCard('pointerup');
        onCard('click');
        expect(seen).toEqual([['Old']]);
        await settle();
        expect(grid()).toEqual(['0', '1']);
        expect(told.filter((entry) => entry.startsWith('painted'))).toEqual(['painted 2']);
    });

    it('lists where a search matched on a page whose areas hold nothing for this reader, and nothing at rest', async() => {
        // Changes that must make it fail: the list left out where there is no poster; the section left showing at rest; the
        // empty "Courses here" shown over it.
        window.history.replaceState(null, '', '/course/index.php?categoryid=7');
        page(true, '{"page":0,"total":0,"hasmore":false,"defaultsort":"category","sort":"category"}');
        const areas = document.querySelector('[data-region="dim-areas"]') as HTMLElement;
        areas.innerHTML = '<div data-region="dim-areas-others" hidden><ul data-region="dim-areas-otherslist"></ul></div>';
        areas.hidden = true;
        const grid = document.querySelector('[data-region="dim-vitrine-grid"]') as HTMLElement;
        const direct = document.createElement('section');
        direct.dataset.region = 'dim-direct';
        grid.replaceWith(direct);
        direct.append(grid);
        direct.insertAdjacentHTML('beforeend', '<div data-region="dim-vitrine-empty">None</div>');
        start(shellOf(), 7);
        expect(areas.hidden).toBe(true);

        const answer = async(rows: Partial<Rows>, categoryid = '9'): Promise<void> => {
            const link = document.querySelector('[data-region="dim-tree-link"]') as HTMLElement;
            link.dataset.categoryid = categoryid;
            link.click();
            answers[answers.length - 1].resolve({...rowsOf(0), ...rows});
            await settle();
        };
        await answer({accordion: [{id: 9, name: 'Pruned', count: 1, ctaurl: 'https://example.com/9', resultlabel: '1 result'}],
            areas: {filtered: true}});
        expect([areas.hidden, direct.hidden]).toEqual([false, true]);
        expect(Array.from(areas.querySelectorAll('a')).map((link) => link.textContent)).toEqual(['Pruned \u00b7 1 result']);

        await answer({accordion: [], areas: {filtered: false}}, '7');
        expect([areas.hidden, direct.hidden]).toEqual([true, false]);
        expect((direct.querySelector('[data-region="dim-vitrine-empty"]') as HTMLElement).hidden).toBe(false);
    });

    it('gives the focus back when an answer takes away the area or the link that held it, and leaves it where a reader went', async() => {
        // Changes that must make it fail: the focus left on what the answer hid or drew anew; moved although the reader is
        // elsewhere; a link of the same area passed over; an entry the summary is about to drop kept as its place.
        window.history.replaceState(null, '', '/course/index.php?categoryid=7');
        page(true, '{"page":0,"total":0,"hasmore":false,"defaultsort":"category","sort":"category"}');
        const areas = document.querySelector('[data-region="dim-areas"]') as HTMLElement;
        const poster = (id: number): string => `<li><article data-region="dim-area" data-categoryid="${id}">`
            + `<button data-region="dim-poster-control" id="area${id}">Area</button></article></li>`;
        areas.innerHTML = `<div data-region="dim-areas-nomatch" hidden><button data-region="dim-nomatch-summary" id="summary"></button>
            <ul data-region="dim-nomatch-list"><li data-categoryid="8"><a href="#" id="missed8">Area</a></li></ul></div>
            <ol>${poster(8)}${poster(9)}</ol>
            <div data-region="dim-areas-others" hidden><ul data-region="dim-areas-otherslist"></ul></div>`;
        const box = areas.querySelector('[data-region="dim-areas-nomatch"]') as HTMLElement;
        // The component's part of an answer: the areas with no result go, and the summary shows where the test says.
        let summary = false;
        document.addEventListener(LISTING.criteria, (event) => {
            (event as CustomEvent).detail.accordion.forEach((entry: {id: number, count: number}) => {
                const item = document.getElementById(`area${entry.id}`)?.closest('li');
                if (item) {
                    item.hidden = entry.count === 0;
                }
            });
            box.hidden = !summary;
        });
        start(shellOf(), 7);
        const answer = async(...accordion: object[]): Promise<string> => {
            // A category of its own each time: one already chosen asks nothing.
            const link = document.querySelector('[data-region="dim-tree-link"]') as HTMLElement;
            const held = document.activeElement as HTMLElement;
            const asked = answers.length;
            link.dataset.categoryid = String(20 + asked);
            link.click();
            held.focus();
            expect(answers).toHaveLength(asked + 1);
            answers[answers.length - 1].resolve({...rowsOf(0), accordion: accordion, areas: {filtered: true}} as unknown as Rows);
            await settle();
            return document.activeElement?.id || (document.activeElement as HTMLElement).dataset.areaid || '';
        };
        const found = {id: 5, name: 'Pruned', count: 1, ctaurl: 'https://example.com/5?q=a'};

        // The area that held it is hidden: the next one shown takes it.
        document.getElementById('area8')?.focus();
        expect(await answer({id: 8, count: 0}, {id: 9, count: 2}, found)).toBe('area9');
        // The area holding it stays, and so does the focus.
        expect(await answer({id: 8, count: 1}, {id: 9, count: 2}, found)).toBe('area9');
        // A link of the areas without a poster is drawn anew: the same area's takes it, and with it gone an area shown.
        (areas.querySelector('a[data-areaid="5"]') as HTMLElement).focus();
        expect(await answer({id: 8, count: 1}, {id: 9, count: 2}, {...found, ctaurl: 'https://example.com/5?q=b'})).toBe('5');
        expect(document.activeElement?.getAttribute('href')).toBe('https://example.com/5?q=b');
        expect(await answer({id: 8, count: 1}, {id: 9, count: 2})).toBe('area8');
        // An entry of the summary the answer found something in is about to go: the summary's own control takes it.
        summary = true;
        box.hidden = false;
        document.getElementById('missed8')?.focus();
        expect(await answer({id: 8, count: 0}, {id: 9, count: 0})).toBe('missed8');
        expect(await answer({id: 8, count: 3}, {id: 9, count: 0})).toBe('summary');
        // A reader elsewhere is left there.
        const elsewhere = document.createElement('button');
        elsewhere.id = 'elsewhere';
        document.body.append(elsewhere);
        elsewhere.focus();
        expect(await answer({id: 8, count: 0}, {id: 9, count: 0})).toBe('elsewhere');
        elsewhere.remove();
    });

    it('paints under a press that never ends, once it has lasted longer than any click', async() => {
        page();
        start(shellOf(), 7);
        choose('sort', 'recent');
        // The bridge's loading of core/templates, before the clock is the test's.
        answers[0].resolve(rowsOf(1));
        await settle();
        choose('sort', 'name');
        jest.useFakeTimers();
        const turn = async(): Promise<void> => {
            for (let round = 0; round < 12; round++) {
                await Promise.resolve();
            }
        };
        try {
            onCard('pointerdown');
            answers[1].resolve(rowsOf(2));
            await turn();
            jest.advanceTimersByTime(1999);
            await turn();
            expect(grid()).toEqual(['0']);
            jest.advanceTimersByTime(1);
            await turn();
            expect(grid()).toEqual(['0', '1']);
        } finally {
            onCard('pointercancel');
            jest.useRealTimers();
        }
    });

    it('holds nothing for a press whose release was never heard, once it has been given up', async() => {
        // Changes that must make it fail: the bound letting the held answer go and leaving the press on, which makes the
        // next answer wait as long again and a fold wait for an event that may never come.
        const PRESS = 'theme_dimensions/press:page';
        const closed = jest.spyOn(M.util, 'js_complete');
        const waits = (): number => closed.mock.calls.filter(([key]) => key === PRESS).length;
        page();
        start(shellOf(), 7);
        choose('sort', 'recent');
        // The bridge's loading of core/templates, before the clock is the test's.
        answers[0].resolve(rowsOf(1));
        await settle();
        choose('sort', 'name');
        jest.useFakeTimers();
        const turn = async(): Promise<void> => {
            for (let round = 0; round < 12; round++) {
                await Promise.resolve();
            }
        };
        const fold = jest.fn();
        try {
            onCard('pointerdown');
            pagePress().afterPress(fold);
            answers[1].resolve(rowsOf(2));
            jest.advanceTimersByTime(1999);
            await turn();
            expect([fold.mock.calls.length, waits(), grid().length]).toEqual([0, 0, 1]);
            jest.advanceTimersByTime(1);
            await turn();
            expect([fold.mock.calls.length, waits(), grid().length]).toEqual([1, 1, 2]);

            // Asked for by Back: a press on a control would end the lost one by its click.
            window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name&q=fire');
            window.dispatchEvent(new PopStateEvent('popstate'));
            answers[2].resolve(rowsOf(3));
            await turn();
            expect(grid()).toHaveLength(3);
        } finally {
            onCard('pointercancel');
            jest.useRealTimers();
            closed.mockRestore();
        }
    });

    it('leaves the page for the grouped organisation, which a flat shell cannot hold, keeping the order', () => {
        page();
        const shell = shellOf();
        start(shell, 7);
        const press = choose('group', 'category');
        expect(press.defaultPrevented).toBe(true);
        expect(shell.leave).toHaveBeenCalledTimes(1);
        // "Sort by" keeps its choice: the flat A-Z order becomes the grouped one.
        expect(told).toContain('leave ?categoryid=7&sort=category&psort=name');
        expect(shell.rows).not.toHaveBeenCalled();
        expect(push).not.toHaveBeenCalled();
        // The control: the chosen item asks for nothing.
        page();
        start(shellOf(), 7);
        told.splice(0);
        choose('sort', 'name');
        expect(told).toEqual([]);
    });

    it('reorders the grouped page in place: no request, the address corrected, the posters told', () => {
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&open=9');
        page();
        const shell = shellOf();
        start(shell, 7);
        const orders: string[] = [];
        const areas = document.querySelector('[data-region="dim-areas"]') as HTMLElement;
        areas.addEventListener(AREAS.order, (event) => orders.push((event as CustomEvent).detail.psort));
        choose('sort', 'name');
        expect(current().psort).toBe('name');
        expect(window.location.search).toBe('?categoryid=7&open=9&psort=name');
        expect(orders).toEqual(['name']);
        expect(shell.rows).not.toHaveBeenCalled();
        expect(push).not.toHaveBeenCalled();
        expect(told).toContain('changed order ?categoryid=7&open=9');
        expect(document.querySelector('[name="sort"][value="name"]')?.getAttribute('aria-checked')).toBe('true');
        expect(document.querySelector('[name="group"][value="category"]')?.getAttribute('aria-checked')).toBe('true');
        // The panel's own order control: the state and "Sort by" follow it, and the change is remembered.
        told.splice(0);
        areas.dispatchEvent(new CustomEvent(AREAS.ordered, {detail: {psort: ''}}));
        expect(current().psort).toBe('');
        expect(document.querySelector('[name="sort"][value="recent"]')?.getAttribute('aria-checked')).toBe('true');
        expect(told.filter((line) => line.startsWith('changed'))).toHaveLength(1);
        // The control: the order already in force tells nothing.
        areas.dispatchEvent(new CustomEvent(AREAS.ordered, {detail: {psort: ''}}));
        expect(told.filter((line) => line.startsWith('changed'))).toHaveLength(1);
    });

    it('appends the next page with no address of its own', async() => {
        page();
        start(shellOf(), 7);
        (document.querySelector('[data-action="dim-loadmore"]') as HTMLElement).click();
        expect(told.slice(2)).toEqual(['rows 1']);
        answers[0].resolve(rowsOf(1, 1));
        await settle();
        expect(grid()).toEqual(['Old', '0']);
        expect(push).not.toHaveBeenCalled();
        expect(window.location.search).toBe('?categoryid=7&sort=name');
    });

    it('reads Back into the state, asks page zero and writes no entry', () => {
        page();
        start(shellOf(), 7);
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name&q=fire');
        window.dispatchEvent(new PopStateEvent('popstate'));
        expect(current().query).toBe('fire');
        expect(told.slice(2)).toEqual([
            'normalise', 'written ?categoryid=7&sort=name&q=fire', 'changed history ?categoryid=7&sort=name&q=fire', 'rows 0',
        ]);
        expect(push).not.toHaveBeenCalled();
    });

    it('holds one pending from the request until the rows are painted, through a late template load', async() => {
        const ROWS = 'theme_dimensions/listing:rows';
        const opened = jest.spyOn(M.util, 'js_pending');
        const closed = jest.spyOn(M.util, 'js_complete');
        const open = (): number => opened.mock.calls.filter(([key]) => key === ROWS).length
            - closed.mock.calls.filter(([key]) => key === ROWS).length;
        let render: () => void = () => null;
        mockAmdModule('core/templates', {
            renderForPromise: jest.fn(() => new Promise((resolve) => {
                render = () => resolve({html: '<article>New</article>', js: ''});
            })),
            appendNodeContents: jest.fn((element: Element, html: string) => element.insertAdjacentHTML('beforeend', html)),
        });
        page();
        start(shellOf(), 7);
        const tree = document.querySelector('[data-region="dim-tree-link"]') as HTMLElement;
        tree.click();
        expect(open()).toBe(1);
        answers[0].resolve(rowsOf(1));
        await settle();
        // The answer is in, the cards are not: the page is not settled yet.
        expect(grid()).toEqual(['Old']);
        expect(open()).toBe(1);
        render();
        await settle();
        expect(grid()).toEqual(['New']);
        expect(open()).toBe(0);

        // A failure releases its token, and so does a request a newer one overtook, each once.
        tree.dataset.categoryid = '8';
        tree.click();
        answers[1].reject(new Error('gone'));
        await settle();
        expect(open()).toBe(0);
        tree.dataset.categoryid = '6';
        tree.click();
        tree.dataset.categoryid = '5';
        tree.click();
        expect(open()).toBe(2);
        answers[2].resolve(rowsOf(1));
        await settle();
        expect(open()).toBe(1);
        answers[3].reject(new Error('gone'));
        await settle();
        expect(open()).toBe(0);
        expect(closed.mock.calls.filter(([key]) => key === ROWS)).toHaveLength(4);
        opened.mockRestore();
        closed.mockRestore();
    });

    it('sends a term after the quiet, holding a pending, and never one under the floor', () => {
        jest.useFakeTimers();
        page();
        start(shellOf(), 7);
        const search = document.querySelector<HTMLInputElement>('input[type="search"]') as HTMLInputElement;
        search.value = 'f';
        search.dispatchEvent(new Event('input', {bubbles: true}));
        jest.advanceTimersByTime(300);
        expect(document.querySelector<HTMLElement>('[data-region="dim-toolbar-notice"]')?.hidden).toBe(false);
        search.value = 'fire';
        search.dispatchEvent(new Event('input', {bubbles: true}));
        jest.advanceTimersByTime(299);
        expect(told.filter((line) => line.startsWith('rows'))).toEqual([]);
        jest.advanceTimersByTime(1);
        expect(told.filter((line) => line.startsWith('rows'))).toEqual(['rows 0']);
        expect(current().query).toBe('fire');
        jest.useRealTimers();
    });
    it('takes a price facet the server dropped off the state and the address, and hides its group', async() => {
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name&price=paid');
        page(true, '{"page":0,"total":3,"hasmore":true,"price":"paid"}');
        const group = priceGroup(['0', 'free', 'paid']);
        start(shellOf(), 7);
        expect(current().price).toBe('paid');
        const tree = document.querySelector('[data-region="dim-tree-link"]') as HTMLElement;
        // The control: an answer that kept the facet leaves the state, the address and the group alone.
        tree.click();
        answers[0].resolve({...rowsOf(1), pricefacets: priceFacets('paid')});
        await settle();
        expect(current().price).toBe('paid');
        expect(window.location.search).toBe('?categoryid=7&sort=name&cat=9&price=paid');
        expect(group.hidden).toBe(false);
        // A branch with no price on offer: the server dropped the facet and answers with no price group.
        tree.dataset.categoryid = '8';
        tree.click();
        answers[1].resolve({...rowsOf(1), pricefacets: []});
        await settle();
        expect(current().price).toBe('');
        expect(window.location.search).toBe('?categoryid=7&sort=name&cat=8');
        // Corrected in place: the press made one entry each, the drop none.
        expect(push).toHaveBeenCalledTimes(2);
        expect(group.hidden).toBe(true);
        expect(group.querySelector<HTMLInputElement>('input[value="paid"]')?.checked).toBe(false);
        expect(group.querySelector<HTMLInputElement>('input[value="0"]')?.checked).toBe(true);
    });

    it('offers the two price orders in "Sort by" exactly while the answer offers the price', async() => {
        page();
        const menu = document.querySelector('[data-region="dim-organise-menu"]') as HTMLElement;
        menu.insertAdjacentHTML('beforeend', '<div data-region="dim-organise-group" data-name="sort"></div>'
            + '<template data-region="dim-price-orders">'
            + '<button type="submit" data-action="dim-organise" name="sort" value="lowprice" aria-checked="false"></button>'
            + '<button type="submit" data-action="dim-organise" name="sort" value="highprice" aria-checked="false"></button>'
            + '</template>');
        const sortgroup = menu.querySelector('[data-region="dim-organise-group"]') as HTMLElement;
        menu.querySelectorAll('[name="sort"][value="name"], [name="sort"][value="recent"]').forEach((item) => sortgroup.append(item));
        const shown = (): string[] => Array.from(menu.querySelectorAll<HTMLButtonElement>('[data-action="dim-organise"]'))
            .filter((item) => item.name === 'sort').map((item) => item.value);
        priceGroup();
        start(shellOf(), 7);
        expect(shown()).toEqual(['name', 'recent']);
        const tree = document.querySelector('[data-region="dim-tree-link"]') as HTMLElement;
        tree.click();
        answers[0].resolve({...rowsOf(1), pricefacets: priceFacets('')});
        await settle();
        expect(shown()).toEqual(['name', 'recent', 'lowprice', 'highprice']);
        expect(document.querySelector<HTMLElement>('[data-name="price"]')?.hidden).toBe(false);
        expect(menu.querySelector('[value="lowprice"]')?.getAttribute('aria-checked')).toBe('false');
        // Pressed, it is an order of the flat list like the others.
        choose('sort', 'lowprice');
        expect(current().sort).toBe('lowprice');
        answers[1].resolve({...rowsOf(1), pricefacets: []});
        await settle();
        expect(shown()).toEqual(['name', 'recent']);
        // Back on the shelf, never hidden in the menu, where it would still be an arrow stop.
        expect(menu.querySelectorAll('[data-action="dim-organise"][value="lowprice"]')).toHaveLength(0);
        // The dropped order is the state's no longer: the fall the server took is chosen in its place.
        expect(current().sort).toBe('name');
        expect(menu.querySelector('[value="name"]')?.getAttribute('aria-checked')).toBe('true');
        tree.dataset.categoryid = '8';
        tree.click();
        answers[2].resolve({...rowsOf(1), pricefacets: priceFacets('')});
        await settle();
        expect(shown()).toEqual(['name', 'recent', 'lowprice', 'highprice']);
        expect(menu.querySelector('[value="lowprice"]')?.getAttribute('aria-checked')).toBe('false');
        expect(menu.querySelector('[value="name"]')?.getAttribute('aria-checked')).toBe('true');
    });

    it.each([
        ['the grouped page', '', 'name'],
        ['a flat order', 'recent', 'recent'],
    ])('takes a price order the server dropped off the state, "Sort by", the field and the address (default %s)',
        async(_, defaultsort, fall) => {
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=lowprice');
        page(true, `{"page":0,"total":3,"hasmore":true,"sort":"lowprice","defaultsort":"${defaultsort}"}`);
        const menu = document.querySelector('[data-region="dim-organise-menu"]') as HTMLElement;
        menu.insertAdjacentHTML('beforeend', '<button type="submit" data-action="dim-organise" name="sort" value="lowprice" '
            + 'aria-checked="true"></button><input type="hidden" data-region="dim-order-field" name="sort" value="lowprice">');
        const field = menu.querySelector('[data-region="dim-order-field"]') as HTMLInputElement;
        priceGroup(['0', 'free', 'paid']);
        start(shellOf(), 7);
        expect(current().sort).toBe('lowprice');
        const tree = document.querySelector('[data-region="dim-tree-link"]') as HTMLElement;
        // The control: an answer that still offers the price keeps the order the reader chose.
        tree.click();
        answers[0].resolve({...rowsOf(1), pricefacets: priceFacets('')});
        await settle();
        expect(current().sort).toBe('lowprice');
        expect(field.value).toBe('lowprice');
        expect(window.location.search).toBe('?categoryid=7&sort=lowprice&cat=9');
        // A branch with no price in sight: the server ordered it by its fall and answers with no price group.
        tree.dataset.categoryid = '8';
        tree.click();
        answers[1].resolve({...rowsOf(1), pricefacets: []});
        await settle();
        expect(current().sort).toBe(fall);
        expect(menu.querySelector(`[name="sort"][value="${fall}"]`)?.getAttribute('aria-checked')).toBe('true');
        expect(field.value).toBe(fall);
        expect(window.location.search).not.toContain('lowprice');
        expect(new URLSearchParams(window.location.search).get('cat')).toBe('8');
        // Corrected in place: each press made one entry, the correction none.
        expect(push).toHaveBeenCalledTimes(2);
        // The next request asks for the order in force.
        (document.querySelector('[data-action="dim-loadmore"]') as HTMLButtonElement).click();
        expect(current().sort).toBe(fall);
    });

    it.each([
        ['q', 'term'],
        ['cat', 'tree'],
        ['period', 'period'],
        ['price', 'price'],
        ['chip', 'filter'],
        ['cf_12', 'filter'],
    ])('tells the shell a removed %s chip as the change its own control makes (%s)', (param, kind) => {
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name&q=fire&cat=9&price=paid'
            + '&chip=enrolled&cf_12=1&datefrom=2026-12-01');
        page();
        priceGroup(['0', 'free', 'paid']);
        document.querySelector('section')?.insertAdjacentHTML('afterbegin',
            `<a href="#" data-action="dim-chip-remove" data-param="${param}">x</a>`);
        start(shellOf(), 7);
        told = [];
        (document.querySelector('[data-action="dim-chip-remove"]') as HTMLElement).click();
        expect(told.filter((line) => line.startsWith('changed')).map((line) => line.split(' ')[1])).toEqual([kind]);
    });

    it('takes no price outside the facet\'s vocabulary from a radio', () => {
        page();
        priceGroup(['0', 'gold', 'paid']);
        start(shellOf(), 7);
        pick('price', 'gold');
        expect(current().price).toBe('');
        expect(told.filter((line) => line.startsWith('rows'))).toEqual([]);
        // The control: an option of the facet is applied, and told as the price, which no shell remembers.
        pick('price', 'paid');
        expect(current().price).toBe('paid');
        expect(told.slice(2)).toEqual([
            'changed price ?categoryid=7&sort=name', 'written ?categoryid=7&sort=name&price=paid', 'rows 0',
        ]);
    });

    it('gives "Load more" back only for the latest request, never for one a newer request overtook', async() => {
        page();
        start(shellOf(), 7);
        const more = document.querySelector('[data-action="dim-loadmore"]') as HTMLButtonElement;
        more.click();
        expect(more.disabled).toBe(true);
        (document.querySelector('[data-region="dim-tree-link"]') as HTMLElement).click();
        answers[1].resolve({...rowsOf(1), hasmore: true});
        await settle();
        expect(more.disabled).toBe(false);
        more.click();
        expect(more.disabled).toBe(true);
        // The first "Load more" settles while the second is out: the button stays taken.
        answers[0].resolve(rowsOf(1, 1));
        await settle();
        expect(more.disabled).toBe(true);
        // The control: the latest one gives it back.
        answers[2].resolve({...rowsOf(1, 1), hasmore: true});
        await settle();
        expect(more.disabled).toBe(false);
    });

    it('drops a term still waiting for its quiet when the reader goes Back', () => {
        jest.useFakeTimers();
        page();
        start(shellOf(), 7);
        const search = document.querySelector<HTMLInputElement>('input[type="search"]') as HTMLInputElement;
        search.value = 'fire';
        search.dispatchEvent(new Event('input', {bubbles: true}));
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name&q=water');
        window.dispatchEvent(new PopStateEvent('popstate'));
        jest.advanceTimersByTime(300);
        expect(push).not.toHaveBeenCalled();
        expect(told.filter((line) => line.startsWith('rows'))).toEqual(['rows 0']);
        expect(current().query).toBe('water');
        // The control: a term typed after Back is sent after its quiet, as a new entry.
        search.value = 'earth';
        search.dispatchEvent(new Event('input', {bubbles: true}));
        jest.advanceTimersByTime(300);
        expect(push).toHaveBeenCalledTimes(1);
        jest.useRealTimers();
    });

    it.each([
        ['a price order', '?categoryid=7&sort=lowprice', ''],
        ['a price facet', '?categoryid=7&sort=name&price=paid', 'paid'],
    ])('asks the first page again when "Load more" is answered without %s the pages above it hold', async(_, address, price) => {
        const state = new URLSearchParams(address);
        window.history.replaceState(null, '', '/course/index.php' + address);
        page(true, `{"page":0,"total":3,"hasmore":true,"sort":"${state.get('sort')}","defaultsort":"","price":"${price}"}`);
        priceGroup(['0', 'free', 'paid']);
        start(shellOf(), 7);
        const more = document.querySelector('[data-action="dim-loadmore"]') as HTMLButtonElement;
        // The control: a next page that still offers the price is appended under the same order and facet.
        more.click();
        answers[0].resolve({...rowsOf(1, 1), hasmore: true, pricefacets: priceFacets(price)});
        await settle();
        expect(grid()).toEqual(['Old', '0']);
        expect(window.location.search).toBe(address);
        // The last paid course gone between two pages: the next page was ordered and narrowed as the server falls, so
        // it is not appended under the pages above it, and the first page is asked again in its place.
        told = [];
        more.click();
        answers[1].resolve({...rowsOf(1, 2), pricefacets: []});
        await settle();
        expect(grid()).toEqual(['Old', '0']);
        expect(told.filter((line) => line.startsWith('rows'))).toEqual(['rows 2', 'rows 0']);
        answers[2].resolve({...rowsOf(1), pricefacets: []});
        await settle();
        expect(grid()).toEqual(['0']);
        expect([current().sort, current().price]).toEqual(['name', '']);
        expect(window.location.search).toBe('?categoryid=7&sort=name');
        expect(more.disabled).toBe(false);
        expect(push).not.toHaveBeenCalled();
    });

    it('corrects an address naming a price order or a price facet the server dropped, and keeps one it drew', () => {
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=lowprice');
        page(true, '{"page":0,"total":3,"hasmore":true,"sort":"","defaultsort":"","price":""}');
        start(shellOf(), 7);
        expect(current().sort).toBe('');
        expect(window.location.search).toBe('?categoryid=7');
        expect(push).not.toHaveBeenCalled();
        // Back to it now reads the grouped page drawn, not the dropped order.
        window.dispatchEvent(new PopStateEvent('popstate'));
        expect(current().sort).toBe('');

        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=name&price=paid');
        page(true, '{"page":0,"total":3,"hasmore":true,"sort":"name","defaultsort":"","price":""}');
        start(shellOf(), 7);
        expect(window.location.search).toBe('?categoryid=7&sort=name');

        // The control: an order and a facet the server drew stay in the address as written.
        window.history.replaceState(null, '', '/course/index.php?categoryid=7&sort=lowprice&price=paid');
        page(true, '{"page":0,"total":3,"hasmore":true,"sort":"lowprice","defaultsort":"","price":"paid"}');
        start(shellOf(), 7);
        expect([current().sort, current().price]).toEqual(['lowprice', 'paid']);
        expect(window.location.search).toBe('?categoryid=7&sort=lowprice&price=paid');
    });
});
