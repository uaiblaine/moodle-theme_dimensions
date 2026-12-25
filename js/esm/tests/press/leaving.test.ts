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
 * The two AMD bars (the learning plans page, the evidence page) when the reader leaves an empty search: under a press it
 * folds only once the click has come, by the keyboard at once. filterline/FilterLine.test.tsx and
 * classreport/ClassReportView.test.tsx ask the same of the two React bars.
 *
 * jsdom lays nothing out, so what is asserted is when the fold happens; that a fold in the middle of a press loses the
 * click is the browser's rule (filterline/press.ts).
 *
 * @module     theme_dimensions/tests/press/leaving
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fireEvent} from '@testing-library/react';
import {load, markup} from '../amdmodule';

/** What either page's service answers. */
const ANSWER = {records: [], folds: [], total: 0, cards: [], hasmore: false, nexttime: 0, nextid: 0, periodfrom: 0, periodto: 0,
    facets: {competencies: [{id: 5, name: 'Algebra', count: 1}], courses: [], plans: []}};

/** The answers a test holds back; null while each is given at once. */
let held: (() => void)[] | null = null;

/** The core modules, standing in: a string is its own key, with its value where it carries one. */
const CORE: Record<string, unknown> = {
    'core/ajax': {call: () => [new Promise((resolve) => {
        if (held) {
            held.push(() => resolve(ANSWER));
        } else {
            resolve(ANSWER);
        }
    })]},
    'core/pending': class {
        resolve(): void {
            // Behat's counter, not measured here.
        }
    },
    'core/templates': {renderForPromise: async() => ({html: ''})},
    'core/str': {
        getString: async(key: string, component: string, a?: {value?: string} | string) =>
            (typeof a === 'string' ? `${key} ${a}` : [key, a?.value].filter(Boolean).join(' ')),
        getStrings: async(keys: {key: string}[]) => keys.map(({key}) => key),
    },
};

/** Each bar: its module, its page's template and what the server writes on the page's root. */
const BARS: [string, string, string, Record<string, string>][] = [
    ['plancards', 'tool_lp/plans_page', 'plans', {
        'data-dim-layout': 'horizontal',
        'data-dim-tagfilters': '[{"key":"tag1","label":"Year"}]',
    }],
    ['competencyevidence', 'tool_lp/user_evidence_list_page', 'user-evidence-list', {
        'data-dim-firstpaint': '1',
        'data-dim-platform': '1',
        'data-dim-userid': '3',
    }],
];

/**
 * One element of the bar.
 *
 * @param {string} name Its data-region or data-action, without the prefix.
 * @returns {HTMLElement} The element.
 */
const part = (name: string): HTMLElement =>
    document.querySelector(`[data-region="dim-comp-${name}"], [data-action="dim-comp-${name}"]`) as HTMLElement;

const field = (): HTMLElement => document.querySelector('.dim-comp-search-field') as HTMLElement;
const input = (): HTMLInputElement => document.querySelector('.dim-comp-search-input') as HTMLInputElement;
const isopen = (): boolean => !field().hidden && part('search-open').hidden;

/**
 * Let every promise already settled run on.
 *
 * @returns {Promise} Settled after them.
 */
const settled = (): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, 0);
});

/**
 * What a browser does as a mouse button or a finger's tap goes down on a control: the press, and the focus moved.
 *
 * @param {HTMLElement} element The control.
 * @returns {void}
 */
const mousedown = (element: HTMLElement): void => {
    fireEvent.mouseDown(element);
    element.focus();
};

/**
 * Press a control and let go, its click still to come.
 *
 * @param {HTMLElement} element The control.
 * @returns {void}
 */
const press = (element: HTMLElement): void => {
    fireEvent.pointerDown(element);
    mousedown(element);
    fireEvent.pointerUp(element);
};

describe.each(BARS)('theme_dimensions/%s: leaving an empty search', (module, template, region, attributes) => {
    beforeEach(async() => {
        held = null;
        // Clear of the narrow step; jsdom has no matchMedia.
        window.matchMedia = jest.fn().mockImplementation((query: string) => ({media: query, matches: false}));
        document.body.innerHTML = markup(template);
        const root = document.querySelector(`[data-region="${region}"]`) as HTMLElement;
        Object.entries(attributes).forEach(([name, value]) => root.setAttribute(name, value));
        const node = root.querySelector('[data-region="plan-node"]');
        node?.setAttribute('data-id', '4');
        node?.setAttribute('data-dim-status', 'active');
        node?.setAttribute('data-dim-tag1', '2026');
        load(module, CORE).init?.();
        await settled();
    });

    afterEach(() => {
        jest.useRealTimers();
        // Each run's own listeners end their press, so none folds into the next page.
        fireEvent.pointerCancel(document.body);
        document.body.replaceChildren();
    });

    const open = (): void => {
        fireEvent.click(part('search-open'));
        expect(isopen()).toBe(true);
        expect(document.activeElement).toBe(input());
    };

    it('keeps the bar under a press until its click, which finds the field folded', () => {
        // Changes that must make it fail: the blur folding at once; the release ending the press.
        open();
        const seen: boolean[] = [];
        const filters = part('filters');
        filters.addEventListener('click', () => seen.push(isopen()));

        press(filters);
        expect(isopen()).toBe(true);
        fireEvent.click(filters);
        expect(seen).toEqual([false]);
    });

    /**
     * Put the page's one filter in force.
     *
     * @returns {Promise} Its chip, once drawn.
     */
    const filtered = async(): Promise<HTMLElement> => {
        fireEvent.click(part('filters'));
        await settled();
        const option = Array.from(part('fpanel').querySelectorAll('button'))
            .find((button) => /2026|Algebra/.test(button.textContent || '')) as HTMLElement;
        fireEvent.click(option);
        await settled();
        const chip = part('chips').querySelector('button') as HTMLElement;
        expect(chip.textContent).toMatch(/2026|Algebra/);
        return chip;
    };

    it('keeps a chip in the page under a press the list is painted again under', async() => {
        // Changes that must make it fail: the row drawn anew at each paint, or its buttons taken out and put back.
        const answers: (() => void)[] = [];
        held = answers;
        const chip = await filtered();
        const gone: Node[] = [];
        const watch = new MutationObserver((records) => records.forEach((record) => gone.push(...Array.from(record.removedNodes))));
        watch.observe(part('chips'), {childList: true});

        fireEvent.pointerDown(chip);
        mousedown(chip);
        // The scope's own cell paints (either page), then the answer lands (the evidence page's feed), under no hold.
        (document.querySelector('[role="radio"]') as HTMLElement).click();
        answers.forEach((give) => give());
        await settled();
        expect(part('chips').querySelector('button')).toBe(chip);
        expect(gone).toEqual([]);

        fireEvent.pointerUp(chip);
        fireEvent.click(chip);
        await settled();
        expect(part('chips').querySelector('button')).toBeNull();
        expect(gone).toEqual([chip]);
        watch.disconnect();
    });

    /**
     * Put a second criterion in force beside the filter: a search text, its field closed.
     *
     * @returns {Promise} The two chips and "Clear all".
     */
    const searched = async(): Promise<HTMLElement[]> => {
        await filtered();
        open();
        input().value = 'a';
        fireEvent.input(input());
        fireEvent.keyDown(input(), {key: 'Escape'});
        await settled();
        const row = Array.from(part('chips').querySelectorAll<HTMLElement>('button'));
        expect(row).toHaveLength(3);
        return row;
    };

    it('hands the focus of a chip to the next one, then to Filters, and that of "Clear all" to Filters', async() => {
        // Changes that must make it fail: the focus sent past the chip that takes the place, or left to fall to the page.
        const [first, second] = await searched();
        first.focus();
        fireEvent.click(first);
        await settled();
        expect(first.isConnected).toBe(false);
        expect(second.isConnected).toBe(true);
        expect(document.activeElement).toBe(second);
        fireEvent.click(second);
        await settled();
        expect(document.activeElement).toBe(part('filters'));
    });

    it('hands the focus of "Clear all" to Filters', async() => {
        const all = (await searched())[2];
        all.focus();
        fireEvent.click(all);
        await settled();
        expect(all.isConnected).toBe(false);
        expect(document.activeElement).toBe(part('filters'));
    });

    it('never lets the focus fall to the page where Filters is not offered', async() => {
        // Changes that must make it fail: no place left once Filters and the search button are both hidden.
        const chip = await filtered();
        open();
        // With a text in it the field stays open, and its button hidden.
        input().value = 'a';
        fireEvent.input(input());
        await settled();
        part('filters').hidden = true;
        chip.focus();
        fireEvent.click(chip);
        expect(document.activeElement).toBe(input());
        await settled();
        expect(document.activeElement).not.toBe(document.body);
    });

    it('leaves the list alone under a press until its click is through', async() => {
        // Changes that must make it fail: the answer (the evidence page) or the star's change (the plans) painted under it.
        const list = document.querySelector('[data-region="dim-comp-ev-list"], .dim-comp-plans-grid') as HTMLElement;
        const node = list.querySelector('[data-region="plan-node"]') as HTMLElement | null;
        const answers: (() => void)[] = [];
        held = answers;
        await filtered();
        const changes: MutationRecord[] = [];
        const watch = new MutationObserver((records) => changes.push(...records));
        const change = (): void => {
            answers.splice(0).forEach((give) => give());
            document.dispatchEvent(new CustomEvent('block_dimensions/favourite:changed',
                {detail: {type: 'plan', id: 4, isfavourite: false}}));
        };
        if (node) {
            // The star's own list: taking the plan out of the favourites takes its card away.
            document.dispatchEvent(new CustomEvent('block_dimensions/favourite:changed',
                {detail: {type: 'plan', id: 4, isfavourite: true}}));
            part('fav').click();
            await settled();
        }
        watch.observe(list, {childList: true, subtree: true, attributes: true});

        fireEvent.pointerDown(list);
        change();
        await settled();
        expect(changes).toEqual([]);
        fireEvent.pointerUp(list);
        fireEvent.click(list);
        expect(changes).toEqual([]);
        await settled();
        await settled();
        expect(changes.length).toBeGreaterThan(0);
        watch.disconnect();
    });

    it('releases the filter of a chip pressed while the fold waits', async() => {
        await filtered();
        open();
        await settled();

        const pressed = part('chips').querySelector('button') as HTMLElement;
        press(pressed);
        await settled();
        // The very button that was pressed, still in the page for its click.
        expect(part('chips').querySelector('button')).toBe(pressed);
        fireEvent.click(pressed);
        await settled();
        expect(isopen()).toBe(false);
        expect(part('chips').querySelector('button')).toBeNull();
        expect(part('badge').hidden).toBe(true);
    });

    it('keeps it under a tap, whose focus moves after the finger has left', () => {
        open();
        jest.useFakeTimers();
        fireEvent.pointerDown(part('filters'));
        fireEvent.pointerUp(part('filters'));
        jest.advanceTimersByTime(350);
        mousedown(part('filters'));
        expect(isopen()).toBe(true);
        fireEvent.click(part('filters'));
        expect(isopen()).toBe(false);
    });

    it('folds after a press that ends in no click', () => {
        open();
        jest.useFakeTimers();
        press(part('filters'));
        jest.advanceTimersByTime(399);
        expect(isopen()).toBe(true);
        jest.advanceTimersByTime(1);
        expect(isopen()).toBe(false);
    });

    it('folds, and paints, after a press whose release is never heard', async() => {
        // Changes that must make it fail: the press left on once its bound has passed.
        const list = document.querySelector('[data-region="dim-comp-ev-list"], .dim-comp-plans-grid') as HTMLElement;
        const answers: (() => void)[] = [];
        if (list.querySelector('[data-region="plan-node"]')) {
            document.dispatchEvent(new CustomEvent('block_dimensions/favourite:changed',
                {detail: {type: 'plan', id: 4, isfavourite: true}}));
            part('fav').click();
            await settled();
        } else {
            held = answers;
            await filtered();
        }
        const changes: MutationRecord[] = [];
        const watch = new MutationObserver((records) => changes.push(...records));
        open();
        jest.useFakeTimers();
        fireEvent.pointerDown(part('filters'));
        mousedown(part('filters'));
        await jest.advanceTimersByTimeAsync(1999);
        expect(isopen()).toBe(true);
        await jest.advanceTimersByTimeAsync(1);
        expect(isopen()).toBe(false);

        // What lands from here on waits for nothing: no time passes.
        watch.observe(list, {childList: true, subtree: true, attributes: true});
        answers.splice(0).forEach((give) => give());
        document.dispatchEvent(new CustomEvent('block_dimensions/favourite:changed',
            {detail: {type: 'plan', id: 4, isfavourite: false}}));
        await jest.advanceTimersByTimeAsync(0);
        expect(changes.length).toBeGreaterThan(0);
        watch.disconnect();
    });

    it.each(['pointerCancel', 'contextMenu', 'dragEnd'] as const)('folds on %s, after which no click comes', (event) => {
        open();
        fireEvent.pointerDown(part('filters'));
        mousedown(part('filters'));
        expect(isopen()).toBe(true);
        fireEvent[event](part('filters'));
        expect(isopen()).toBe(false);
    });

    it('folds at once when Tab leaves the field, a press on the field just before it included', () => {
        open();
        fireEvent.pointerDown(input());
        fireEvent.pointerUp(input());
        fireEvent.keyDown(input(), {key: 'Tab'});
        part('filters').focus();
        expect(isopen()).toBe(false);
    });

    it('stays open when the reader is back in the field before the fold runs', () => {
        open();
        jest.useFakeTimers();
        press(part('filters'));
        input().focus();
        jest.advanceTimersByTime(400);
        expect(isopen()).toBe(true);
    });
});
