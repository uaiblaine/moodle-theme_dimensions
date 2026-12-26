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
 * Tests for the logged-in showcase's filter line component, mounted on the server's own line.
 *
 * The page is the template's example (./toolbar, held equal to the template by
 * filterline_component_source_test), and the component is mounted the way core's react_autoinit mounts
 * it: a root over the line node itself, whose server markup the first commit replaces. The listing is
 * played by the events it sends and hears on the line. jsdom lays nothing out, so the steps are given
 * through a stubbed measure where a test is about them.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {act, fireEvent, render, waitFor} from '@testing-library/react';
import {flushSync} from 'react-dom';
import {createRoot} from 'react-dom/client';
import FilterLine, {DRAWN, EVENTS} from '../../src/filterline/FilterLine';
import * as Measure from '../../src/filterline/measure';
import {FORM, drawPage, pointer, shape} from './page';
import type {Card, Page} from './page';

// The browser imports the preview on first use; Jest's runtime cannot run a native import(), so the
// suite hands the component the very module it would have imported.
jest.mock('../../src/filterline/lazy', () => ({
    importPreview: () => Promise.resolve(jest.requireActual('../../src/filterline/preview')),
}));

jest.mock('react-dom', () => {
    const actual = jest.requireActual('react-dom');
    return Object.assign({}, actual, {flushSync: jest.fn(actual.flushSync)});
});

jest.mock('../../src/filterline/measure', () => {
    const actual = jest.requireActual('../../src/filterline/measure');
    return Object.assign({}, actual, {
        stepWidths: jest.fn(actual.stepWidths),
        contentWidth: jest.fn(actual.contentWidth),
        placeList: jest.fn(actual.placeList),
    });
});

/** The attributes the component adds to the server's markup: the combobox and its listbox. */
const ADDED = ['input:role', 'input:aria-autocomplete', 'input:aria-expanded', 'input:aria-controls', 'div:role', 'div:aria-label'];

/** The ResizeObserver callbacks the page has registered. */
let observers: Array<(entries: Array<{contentRect: {width: number}}>) => void> = [];

beforeEach(() => {
    observers = [];
    // A value queued for a call a failed test never made must not reach the next test.
    const actual = jest.requireActual('../../src/filterline/measure');
    (Measure.stepWidths as jest.Mock).mockReset().mockImplementation(actual.stepWidths);
    (Measure.contentWidth as jest.Mock).mockReset().mockImplementation(actual.contentWidth);
    (Measure.placeList as jest.Mock).mockReset().mockImplementation(actual.placeList);
    (flushSync as unknown as jest.Mock).mockReset().mockImplementation(jest.requireActual('react-dom').flushSync);
    window.matchMedia = jest.fn().mockImplementation((query: string) => ({
        media: query,
        matches: false,
        addEventListener: jest.fn(),
        removeEventListener: jest.fn(),
    }));
    (window as unknown as {ResizeObserver: unknown}).ResizeObserver = class {
        /**
         * Keep the callback for the test to call.
         *
         * @param {Function} callback The observer's callback.
         */
        constructor(callback: (entries: Array<{contentRect: {width: number}}>) => void) {
            observers.push(callback);
        }

        /**
         * Nothing to observe in jsdom.
         *
         * @returns {void}
         */
        observe(): void {
            return undefined;
        }

        /**
         * Nothing to stop.
         *
         * @returns {void}
         */
        disconnect(): void {
            return undefined;
        }
    };
});

afterEach(async() => {
    // The preview arrives a task later and gives the focus event that loaded it again: inside act, then gone.
    await act(async() => {
        await new Promise((resolve) => window.setTimeout(resolve, 0));
    });
    document.body.replaceChildren();
});

/** The page, the line and what the listing heard. */
type Mounted = Page & {mounted: jest.Mock, dropped: jest.Mock, field: HTMLInputElement};

/**
 * Draw the page and mount the component on its line, as react_autoinit does.
 *
 * @param {Array} cards The cards of the grid.
 * @param {Function} before Called with the page before the mount: what the reader did on the server's line.
 * @returns {Promise} The page with the listing's listeners.
 */
const mount = async(cards: Card[] = [], before: (page: Page) => void = () => undefined): Promise<Mounted> => {
    const page = drawPage(cards);
    before(page);
    const mounted = jest.fn();
    const dropped = jest.fn();
    page.line.addEventListener(EVENTS.mounted, mounted);
    page.line.addEventListener(EVENTS.dropterm, dropped);
    await act(async() => {
        render(<FilterLine form={FORM} />, {container: page.line});
    });
    const field = page.line.querySelector<HTMLInputElement>('input[type="search"]') as HTMLInputElement;
    return Object.assign(page, {mounted, dropped, field});
};

/**
 * Empty the server's field before the mount, so the suggestions start from no term.
 *
 * @param {Page} page The page.
 * @returns {void}
 */
const empty = (page: Page): void => {
    (page.line.querySelector('input[type="search"]') as HTMLInputElement).value = '';
};

/**
 * The listbox's options' words.
 *
 * @param {HTMLElement} line The line.
 * @returns {Array}
 */
const options = (line: HTMLElement): string[] => Array.from(line.querySelectorAll('[role="option"] .dim-line__optionlabel'))
    .map((label) => label.textContent || '');

/**
 * The listbox.
 *
 * @param {HTMLElement} line The line.
 * @returns {HTMLElement}
 */
const listbox = (line: HTMLElement): HTMLElement => line.querySelector('[data-region="dim-line-suggest"]') as HTMLElement;

/**
 * Deliver an entry of the line's width to every observer, as the browser does after its layout.
 *
 * @param {number} width The line's content box width.
 * @returns {Promise}
 */
const resize = async(width: number): Promise<void> => {
    await act(async() => {
        observers.forEach((callback) => callback([{contentRect: {width: width}}]));
    });
};

/**
 * Spy on every layout read the line's measure and its layers' placement make.
 *
 * @returns {Array} The spies, to count and restore.
 */
const layoutReads = (): jest.SpyInstance[] => [
    jest.spyOn(Element.prototype, 'getBoundingClientRect'),
    jest.spyOn(Element.prototype, 'getClientRects'),
    jest.spyOn(Element.prototype, 'clientWidth', 'get'),
    jest.spyOn(Element.prototype, 'scrollWidth', 'get'),
    jest.spyOn(HTMLElement.prototype, 'offsetWidth', 'get'),
    jest.spyOn(HTMLElement.prototype, 'offsetParent', 'get'),
    jest.spyOn(window, 'getComputedStyle'),
];

/**
 * Tell the line something, as the listing does.
 *
 * @param {HTMLElement} line The line.
 * @param {string} type The event.
 * @param {object} detail What it is told.
 * @returns {Promise}
 */
const tell = async(line: HTMLElement, type: string, detail: object): Promise<void> => {
    await act(async() => {
        line.dispatchEvent(new CustomEvent(type, {detail: detail}));
    });
};

describe('theme_dimensions/filterline/FilterLine', () => {
    it('draws the boxes the server drew, every name in the same form, the four frames adopted as they were', async() => {
        const page = drawPage();
        const server = Array.from(page.line.children).map((child) => shape(child, ADDED)).join('');
        const posted = Array.from(new FormData(page.form).entries());
        const panel = page.line.querySelector('[data-region="dim-filters-panel"] [data-name="cf_12"]');
        const dates = page.line.querySelector('[data-region="dim-period-layer"] [data-region="dim-date"]');
        const menu = page.line.querySelector('[data-region="dim-organise-group"][data-name="sort"]');
        const manage = page.line.querySelector('[data-region="dim-line-manage"] .action-menu');

        await act(async() => {
            render(<FilterLine form={FORM} />, {container: page.line});
        });

        expect(Array.from(page.line.children).map((child) => shape(child, ADDED)).join('')).toBe(server);
        expect(Array.from(new FormData(page.form).entries())).toEqual(posted);
        // The very server nodes, moved: what the listing paints there and what the period control is mounted in.
        expect(page.line.querySelector('[data-region="dim-filters-panel"] [data-name="cf_12"]')).toBe(panel);
        expect(page.line.querySelector('[data-region="dim-period-layer"] [data-region="dim-date"]')).toBe(dates);
        expect(page.line.querySelector('[data-region="dim-organise-group"][data-name="sort"]')).toBe(menu);
        expect(page.line.querySelector('[data-region="dim-line-manage"] .action-menu')).toBe(manage);
        const field = page.line.querySelector('input[type="search"]') as HTMLInputElement;
        // The space: a combobox to assistive technology, and none of theme_boost/aria's exact selectors.
        expect(field.getAttribute('role')).toBe('combobox ');
        expect(field.matches('[role="combobox"]')).toBe(false);
        expect(field.getAttribute('aria-controls')).toBe('dim-vitrine-suggest-7');
        expect(listbox(page.line).getAttribute('role')).toBe('listbox');
    });

    it('marks the line drawn and says so once, after the first commit', async() => {
        const page = await mount();
        expect(page.line.hasAttribute(DRAWN)).toBe(true);
        expect(page.mounted).toHaveBeenCalledTimes(1);
    });

    it('keeps what the reader did on the server\'s line before the mount, the focus included', async() => {
        const page = await mount([], (server) => {
            const field = server.line.querySelector('input[type="search"]') as HTMLInputElement;
            field.value = 'fire';
            (server.line.querySelector('#dim-chip-7-enrolled') as HTMLInputElement).checked = true;
            field.focus();
        });
        expect(page.field.value).toBe('fire');
        expect((page.line.querySelector('#dim-chip-7-enrolled') as HTMLInputElement).checked).toBe(true);
        expect(document.activeElement).toBe(page.field);
        // A focus the component gave back is not the reader's: the search did not open.
        expect(listbox(page.line).hidden).toBe(true);
        // A line holding the focus is never hidden until its first fold: a hidden ancestor would take the focus away.
        expect(page.line.style.visibility).toBe('');
    });

    it('draws an answer: the scope\'s counts and absent cells, the star, the badge', async() => {
        const page = await mount();
        await tell(page.line, EVENTS.answer, {
            scope: [
                {id: 'dim-chip-7-all', value: '', label: 'All', count: 8, hascount: true, checked: true},
                {id: 'dim-chip-7-open', value: 'open', label: 'Open', count: 2, hascount: true, checked: false},
            ],
            favourites: {available: true, pressed: true, count: 4},
            filtercount: 0,
            filtercountlabel: '',
        });
        const label = (value: string) => page.line.querySelector(`label[for="dim-chip-7-${value}"]`) as HTMLElement;
        expect(label('all').textContent).toBe('All 8');
        expect((page.line.querySelector('#dim-chip-7-all') as HTMLInputElement).checked).toBe(true);
        expect(label('enrolled').hidden).toBe(true);
        expect(label('open').hidden).toBe(false);
        const star = page.line.querySelector('[data-region="dim-line-star"]') as HTMLButtonElement;
        expect(star.getAttribute('aria-pressed')).toBe('true');
        expect(star.value).toBe('0');
        expect(star.querySelector('.fa-star')?.classList.contains('fa-solid')).toBe(true);
        expect(star.querySelector('[data-region="dim-fav-count"]')?.textContent).toBe('4');
        expect((page.line.querySelector('[data-region="dim-filtercount"]') as HTMLElement).hidden).toBe(true);
    });

    it('offers an answer\'s own counts in the suggestions, and measures its own words', async() => {
        // Changes that must make it fail: the cells written after the counts are remembered, or after the widths are read.
        const page = await mount([], empty);
        await resize(1200);
        const label = page.line.querySelector('label[for="dim-chip-7-enrolled"]') as HTMLElement;
        const before = label.textContent;
        const measured: Array<string | null> = [];
        (Measure.stepWidths as jest.Mock).mockClear().mockImplementation(() => {
            measured.push(label.textContent);
            return [900, 700, 300];
        });
        await tell(page.line, EVENTS.answer, {
            scope: [
                {id: 'dim-chip-7-all', value: '', label: 'All', count: 1234, hascount: true, checked: false},
                {id: 'dim-chip-7-enrolled', value: 'enrolled', label: 'My courses', count: 1111, hascount: true, checked: false},
            ],
            filtercount: 0,
            filtercountlabel: '',
        });
        expect(before).not.toBe('My courses 1111');
        expect(measured).toEqual(['My courses 1111']);

        fireEvent.pointerDown(page.field);
        await act(async() => page.field.focus());
        const offered = Array.from(page.line.querySelectorAll('[role="option"]'))
            .find((option) => option.querySelector('.dim-line__optionlabel')?.textContent === 'My courses');
        expect(offered?.querySelector('.dim-line__optioncount')?.textContent).toBe('1111');
    });

    it('measures the line again when the Filters control goes or returns, and not for an answer that leaves it', async() => {
        const page = await mount();
        await resize(1200);
        const filters = page.line.querySelector<HTMLElement>('[data-region="dim-filters"]') as HTMLElement;
        await tell(page.line, EVENTS.answer, {filtercount: 0, filtercountlabel: ''});
        const measured: boolean[] = [];
        (Measure.stepWidths as jest.Mock).mockImplementation(() => {
            measured.push(filters.hidden);
            return [900, 700, 300];
        });
        await tell(page.line, EVENTS.answer, {filtergroups: false});
        expect(measured).toEqual([true]);
        await tell(page.line, EVENTS.answer, {filtergroups: false});
        expect(measured).toEqual([true]);
        await tell(page.line, EVENTS.answer, {filtergroups: true});
        expect(measured).toEqual([true, false]);
    });

    it('takes a press on a cell of the scope beside the panel\'s own radios of the same name', async() => {
        // Changes that must make it fail: the scope\'s radios drawn by React, which refuses a group it does not own whole.
        const page = await mount();
        const errors: string[] = [];
        const heard = (event: ErrorEvent): void => {
            event.preventDefault();
            errors.push(event.message);
        };
        window.addEventListener('error', heard);
        const cell = page.line.querySelector('#dim-chip-7-enrolled') as HTMLInputElement;
        const more = page.line.querySelector('[data-region="dim-filters-panel"] input[name="chip"]') as HTMLInputElement;
        try {
            expect(more.checked).toBe(true);
            await act(async() => cell.click());
            expect(errors).toEqual([]);
            expect(cell.checked).toBe(true);
            expect(more.checked).toBe(false);
            expect(new FormData(page.form).getAll('chip')).toEqual(['enrolled']);

            // And back: the scope\'s cell lets go of a choice made in the panel, through the draws that follow.
            await act(async() => more.click());
            await tell(page.line, EVENTS.state, {query: ''});
            expect(errors).toEqual([]);
            expect(cell.checked).toBe(false);
            expect(new FormData(page.form).getAll('chip')).toEqual(['pending']);
        } finally {
            window.removeEventListener('error', heard);
        }
    });

    it('draws the listing\'s state: the term, the scope\'s choice, the star, the view', async() => {
        const page = await mount();
        await tell(page.line, EVENTS.state, {query: '', chip: 'enrolled', fav: true, view: 'list'});
        expect(page.field.value).toBe('');
        expect((page.line.querySelector('[data-action="dim-search-clear"]') as HTMLElement).hidden).toBe(true);
        expect((page.line.querySelector('#dim-chip-7-enrolled') as HTMLInputElement).checked).toBe(true);
        expect(page.line.querySelector('[data-region="dim-line-star"]')?.getAttribute('aria-pressed')).toBe('true');
        const views = Array.from(page.line.querySelectorAll('[data-region="dim-view-menu"] button'));
        expect(views.map((button) => button.getAttribute('aria-checked'))).toEqual(['true', 'false']);
        expect(page.line.querySelector('[data-region="dim-view-icon"]')?.classList.contains('fa-list')).toBe(true);
    });

    it('opens the search on the reader\'s own focus only: a press or a Tab, never a client\'s focus', async() => {
        const page = await mount([], empty);
        await act(async() => page.field.focus());
        expect(listbox(page.line).hidden).toBe(true);
        await act(async() => page.field.blur());

        fireEvent.pointerDown(page.field);
        await act(async() => page.field.focus());
        expect(listbox(page.line).hidden).toBe(false);
        expect(page.field.getAttribute('aria-expanded')).toBe('true');
        expect(listbox(page.line).querySelector('.dim-line__suggesthead')?.textContent).toBe('Start with a filter');
        // The most narrowing first, five at most: the example's price options lead.
        expect(options(page.line)).toEqual(['Free', 'Paid', 'In-person', 'My courses', 'Favourites']);

        fireEvent.keyDown(page.field, {key: 'Escape'});
        expect(listbox(page.line).hidden).toBe(true);
        await act(async() => page.field.blur());
        fireEvent.keyDown(document, {key: 'Tab'});
        await act(async() => page.field.focus());
        expect(listbox(page.line).hidden).toBe(false);
    });

    it('matches what is typed, accent- and case-insensitively, and marks it in the option', async() => {
        const page = await mount([], empty);
        fireEvent.change(page.field, {target: {value: 'PERS'}});
        expect(listbox(page.line).hidden).toBe(false);
        expect(listbox(page.line).querySelector('.dim-line__suggesthead')?.textContent).toBe('Filters');
        expect(options(page.line)).toEqual(['In-person']);
        expect(listbox(page.line).querySelector('mark.dim-mark')?.textContent).toBe('pers');
    });

    it('places the listbox when it opens, not on every key typed into it, and again once it reopens', async() => {
        const page = await mount([], empty);
        ['P', 'PE', 'PER', 'PERS'].forEach((value) => fireEvent.change(page.field, {target: {value: value}}));
        expect(listbox(page.line).hidden).toBe(false);
        expect(Measure.placeList).toHaveBeenCalledTimes(1);

        fireEvent.keyDown(page.field, {key: 'Escape'});
        expect(listbox(page.line).hidden).toBe(true);
        fireEvent.change(page.field, {target: {value: 'PERSO'}});
        expect(listbox(page.line).hidden).toBe(false);
        expect(Measure.placeList).toHaveBeenCalledTimes(2);
    });

    it('applies a suggestion: the term dropped first, then its very control pressed, and offers what is left', async() => {
        const page = await mount([], empty);
        const control = page.line.querySelector('#dim-cf-12-2') as HTMLInputElement;
        const order: string[] = [];
        page.dropped.mockImplementation(() => order.push('dropterm'));
        control.addEventListener('click', () => order.push(control.checked ? 'press' : 'press-unchecked'));
        fireEvent.change(page.field, {target: {value: 'in'}});
        fireEvent.keyDown(page.field, {key: 'ArrowDown'});
        expect(page.field.getAttribute('aria-activedescendant')).toBe('dim-vitrine-suggest-7-0');
        expect(listbox(page.line).querySelector('[aria-selected="true"]')?.textContent).toContain('In-person');
        await act(async() => {
            fireEvent.keyDown(page.field, {key: 'Enter'});
        });
        expect(order).toEqual(['dropterm', 'press']);
        expect(control.checked).toBe(true);
        expect(page.field.value).toBe('');
        expect(options(page.line)).not.toContain('In-person');
        expect(listbox(page.line).hidden).toBe(false);
    });

    it('closes a panel or the date layer of the line on Escape and gives its summary the focus', async() => {
        const page = await mount();
        const filters = page.line.querySelector('[data-region="dim-filters"]') as HTMLDetailsElement;
        filters.open = true;
        const radio = page.line.querySelector('#dim-cf-12-2') as HTMLInputElement;
        fireEvent.keyDown(radio, {key: 'Escape'});
        expect(filters.open).toBe(false);
        expect(document.activeElement).toBe(filters.querySelector('summary'));

        // The calendar keeps no key of its own: a day's Escape closes its layer too.
        const period = page.line.querySelector('[data-region="dim-period"]') as HTMLDetailsElement;
        period.open = true;
        const day = document.createElement('button');
        page.line.querySelector('[data-region="dim-daterange"]')?.append(day);
        fireEvent.keyDown(day, {key: 'Escape'});
        expect(period.open).toBe(false);
        expect(document.activeElement).toBe(period.querySelector('summary'));
    });

    it('draws View as one button over a menu, and Organise as a menu of two headed sections', async() => {
        const page = await mount();
        const view = page.line.querySelector('[data-region="dim-view"]') as HTMLDetailsElement;
        const summary = view.querySelector('summary') as HTMLElement;
        expect(summary.querySelector('[data-region="dim-view-icon"]')?.classList.contains('fa-border-all')).toBe(true);
        expect(summary.querySelector('.fa-chevron-down')).not.toBeNull();
        const menu = view.querySelector('[role="menu"]') as HTMLElement;
        expect(menu.getAttribute('aria-label')).toBe('View');
        const head = menu.querySelector('.dim-menu__head') as HTMLElement;
        expect(head.textContent).toBe('Show as');
        expect(menu.querySelector('[role="group"]')?.getAttribute('aria-labelledby')).toBe(head.id);
        const words = Array.from(menu.querySelectorAll('[role="menuitemradio"]')).map((item) => item.textContent);
        expect(words).toEqual(['List', 'Cards']);
        const organise = page.line.querySelector('[data-region="dim-organise-menu"]') as HTMLElement;
        expect(organise.getAttribute('role')).toBe('menu');
        const heads = Array.from(organise.querySelectorAll('.dim-menu__head')).map((one) => one.textContent);
        expect(heads).toEqual(['Group by', 'Sort by']);
        expect(organise.querySelectorAll('[role="separator"]')).toHaveLength(1);
    });

    it('moves through a menu with the arrow keys, one Tab stop, and closes it on a choice, Tab or Escape', async() => {
        const page = await mount();
        // The items are the form's submits; with no listing here, nothing else takes the press.
        page.form.addEventListener('submit', (event) => event.preventDefault());
        const organise = page.line.querySelector('[data-region="dim-organise"]') as HTMLDetailsElement;
        const summary = organise.querySelector('summary') as HTMLElement;
        const items = Array.from(organise.querySelectorAll<HTMLElement>('[role="menuitemradio"]'));
        // An arrow on the button opens the menu on its first chosen item, the only one in the Tab order.
        await act(async() => summary.focus());
        fireEvent.keyDown(summary, {key: 'ArrowDown'});
        expect(organise.open).toBe(true);
        expect(document.activeElement).toBe(items[0]);
        expect(items.map((item) => item.tabIndex)).toEqual([0, -1, -1, -1, -1, -1]);
        // Through both sections (the example's "Sort by" holds the two price orders), wrapping, and to the ends.
        fireEvent.keyDown(items[0], {key: 'ArrowDown'});
        fireEvent.keyDown(items[1], {key: 'ArrowDown'});
        expect(document.activeElement).toBe(items[2]);
        expect(items.map((item) => item.tabIndex)).toEqual([-1, -1, 0, -1, -1, -1]);
        fireEvent.keyDown(items[2], {key: 'End'});
        expect(document.activeElement).toBe(items[5]);
        fireEvent.keyDown(items[5], {key: 'ArrowDown'});
        expect(document.activeElement).toBe(items[0]);
        fireEvent.keyDown(items[0], {key: 'ArrowUp'});
        expect(document.activeElement).toBe(items[5]);
        fireEvent.keyDown(items[5], {key: 'Home'});
        expect(document.activeElement).toBe(items[0]);
        // The control: a key the menu does not move by changes nothing.
        fireEvent.keyDown(items[0], {key: 'a'});
        expect(document.activeElement).toBe(items[0]);
        // Escape closes it and gives the button the focus.
        fireEvent.keyDown(items[0], {key: 'Escape'});
        expect(organise.open).toBe(false);
        expect(document.activeElement).toBe(summary);
        // Tab leaves it closed.
        fireEvent.keyDown(summary, {key: 'ArrowUp'});
        expect(organise.open).toBe(true);
        fireEvent.keyDown(document.activeElement as HTMLElement, {key: 'Tab'});
        expect(organise.open).toBe(false);
        // A choice closes it and gives the button the focus; the listing acts on the press after the line.
        organise.open = true;
        const press = new MouseEvent('click', {bubbles: true, cancelable: true});
        items[1].dispatchEvent(press);
        expect(organise.open).toBe(false);
        expect(document.activeElement).toBe(summary);
        // The View menu, drawn by the component, the same way.
        const view = page.line.querySelector('[data-region="dim-view"]') as HTMLDetailsElement;
        const toggle = view.querySelector('summary') as HTMLElement;
        fireEvent.keyDown(toggle, {key: 'ArrowDown'});
        expect(view.open).toBe(true);
        expect(document.activeElement).toBe(view.querySelector('[value="cards"]'));
        fireEvent.keyDown(document.activeElement as HTMLElement, {key: 'ArrowDown'});
        expect(document.activeElement).toBe(view.querySelector('[value="list"]'));
        (document.activeElement as HTMLElement).click();
        expect(view.open).toBe(false);
        expect(document.activeElement).toBe(toggle);
    });

    it('draws the date button the server drew, and an answer\'s period writes its name and its dot', async() => {
        const page = await mount();
        const button = page.line.querySelector('[data-region="dim-period"] > [data-region="dim-period-button"]') as HTMLElement;
        const dot = button.querySelector('[data-region="dim-period-dot"]') as HTMLElement;
        expect(button.tagName).toBe('SUMMARY');
        expect(button.classList.contains('dim-line__iconbtn')).toBe(true);
        expect(button.querySelector('.fa-calendar-days')).not.toBeNull();
        expect(button.getAttribute('aria-label')).toBe('Start date: 17 September 2026 to 24 September 2026');
        expect(button.getAttribute('data-dim-tip')).toBe('Start date');
        expect(button.hasAttribute('title')).toBe(false);
        expect(dot.getAttribute('aria-hidden')).toBe('true');
        expect(dot.hidden).toBe(false);
        // Right after Filters in the capsule.
        const capsule = Array.from(page.line.querySelectorAll('[data-region="dim-line-capsule"] > *'))
            .map((child) => child.getAttribute('data-region'));
        expect(capsule.indexOf('dim-period')).toBe(capsule.indexOf('dim-filters') + 1);

        await tell(page.line, EVENTS.answer, {filtercount: 0, filtercountlabel: '', period: ''});
        expect(button.getAttribute('aria-label')).toBe('Start date');
        expect(dot.hidden).toBe(true);
        await tell(page.line, EVENTS.answer, {filtercount: 0, filtercountlabel: '', period: 'From 1 October 2026'});
        expect(button.getAttribute('aria-label')).toBe('Start date: From 1 October 2026');
        expect(dot.hidden).toBe(false);
        // An answer that says nothing of the period leaves the button as it is.
        await tell(page.line, EVENTS.answer, {total: '3'});
        expect(button.getAttribute('aria-label')).toBe('Start date: From 1 October 2026');
    });

    it('hides the Filters control when an answer leaves its panel no group, and draws it when one returns', async() => {
        const page = await mount();
        const filters = page.line.querySelector<HTMLDetailsElement>('[data-region="dim-filters"]') as HTMLDetailsElement;
        expect(filters.hidden).toBe(false);
        await act(async() => {
            filters.open = true;
        });
        await tell(page.line, EVENTS.answer, {filtercount: 0, filtercountlabel: '', filtergroups: false});
        expect(filters.hidden).toBe(true);
        expect(filters.open).toBe(false);
        // An answer that says nothing of the groups leaves the control as it is.
        await tell(page.line, EVENTS.answer, {total: '3'});
        expect(filters.hidden).toBe(true);
        await tell(page.line, EVENTS.answer, {filtergroups: true});
        expect(filters.hidden).toBe(false);
    });

    it('draws the Filters control hidden when the server drew it hidden', async() => {
        const page = await mount([], (drawn) => {
            const filters = drawn.line.querySelector<HTMLElement>('[data-region="dim-filters"]') as HTMLElement;
            filters.hidden = true;
        });
        expect(page.line.querySelector<HTMLElement>('[data-region="dim-filters"]')?.hidden).toBe(true);
    });

    it('opens one layer of the capsule at a time', async() => {
        const page = await mount();
        const filters = page.line.querySelector('[data-region="dim-filters"]') as HTMLDetailsElement;
        const period = page.line.querySelector('[data-region="dim-period"]') as HTMLDetailsElement;
        const organise = page.line.querySelector('[data-region="dim-organise"]') as HTMLDetailsElement;
        const view = page.line.querySelector('[data-region="dim-view"]') as HTMLDetailsElement;
        /**
         * Open a layer as a press on its summary does: the attribute, then the toggle event.
         *
         * @param {HTMLDetailsElement} details The layer's disclosure.
         * @returns {void}
         */
        const open = (details: HTMLDetailsElement): void => {
            act(() => {
                details.open = true;
                details.dispatchEvent(new Event('toggle'));
            });
        };
        open(filters);
        expect(filters.open).toBe(true);
        open(period);
        expect(period.open).toBe(true);
        expect(filters.open).toBe(false);
        open(filters);
        expect(period.open).toBe(false);
        open(organise);
        expect(filters.open).toBe(false);
        expect(organise.open).toBe(true);
        open(view);
        expect(organise.open).toBe(false);
        expect(view.open).toBe(true);
    });

    it('closes the date layer from its "Show" and on a press outside it, never on a press inside it', async() => {
        const page = await mount();
        const period = page.line.querySelector('[data-region="dim-period"]') as HTMLDetailsElement;
        period.open = true;
        const show = page.line.querySelector('[data-action="dim-period-show"]') as HTMLButtonElement;
        expect(show.textContent).toBe('Show 16');
        fireEvent.click(show);
        expect(period.open).toBe(false);
        expect(document.activeElement).toBe(period.querySelector('summary'));

        period.open = true;
        fireEvent.pointerDown(page.line.querySelector('[data-action="dim-quick"]') as HTMLElement);
        fireEvent.pointerDown(period.querySelector('summary') as HTMLElement);
        expect(period.open).toBe(true);
        fireEvent.pointerDown(document.body);
        expect(period.open).toBe(false);
    });

    it('closes the Filters panel, the date layer and the two menus on a press outside, at every step', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount();
        const layers = ['dim-filters', 'dim-period', 'dim-organise', 'dim-view'].map(
            (region) => page.line.querySelector(`[data-region="${region}"]`) as HTMLDetailsElement
        );
        const star = page.line.querySelector('[data-region="dim-line-star"]') as HTMLButtonElement;
        const focused = document.activeElement;
        for (const layer of layers) {
            layer.open = true;
            // A press inside the layer, on its summary or on a control in it, leaves it open.
            fireEvent.pointerDown(layer.querySelector('summary') as HTMLElement);
            fireEvent.pointerDown(layer.querySelector('input, a, button') as HTMLElement);
            expect(layer.open).toBe(true);
            // A press on the page closes it, without stopping the press or moving the focus.
            const press = new Event('pointerdown', {bubbles: true, cancelable: true});
            star.dispatchEvent(press);
            expect(layer.open).toBe(false);
            expect(press.defaultPrevented).toBe(false);
            expect(document.activeElement).toBe(focused);
        }
        // The bottom sheet is the same layer: the dimmed page around it is outside it.
        await resize(500);
        expect(page.line.classList.contains('dim-line--s2')).toBe(true);
        layers[0].open = true;
        act(() => {
            layers[0].dispatchEvent(new Event('toggle'));
        });
        expect(page.form.classList.contains('dim-toolbar--sheet')).toBe(true);
        fireEvent.pointerDown(page.form);
        expect(layers[0].open).toBe(false);
    });

    it('shuts an open managers\' menu as the search opens', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount([], empty);
        await resize(1000);
        const manage = page.line.querySelector('[data-region="dim-line-manage"]') as HTMLElement;
        manage.insertAdjacentHTML('beforeend', '<button type="button" id="kebab" aria-expanded="true"></button>');
        const kebab = manage.querySelector('#kebab') as HTMLButtonElement;
        const pressed = jest.fn();
        kebab.addEventListener('click', pressed);
        fireEvent.click(page.line.querySelector('[data-action="dim-search-open"]') as HTMLButtonElement);
        expect(page.line.classList.contains('dim-line--open')).toBe(true);
        expect(pressed).toHaveBeenCalledTimes(1);
    });

    it('draws the date layer as a bottom sheet at the two-line step', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount();
        await resize(500);
        expect(page.line.classList.contains('dim-line--s2')).toBe(true);
        const period = page.line.querySelector('[data-region="dim-period"]') as HTMLDetailsElement;
        act(() => {
            period.open = true;
            period.dispatchEvent(new Event('toggle'));
        });
        expect(page.form.classList.contains('dim-toolbar--sheet')).toBe(true);
        act(() => {
            period.open = false;
            period.dispatchEvent(new Event('toggle'));
        });
        expect(page.form.classList.contains('dim-toolbar--sheet')).toBe(false);
    });

    it('folds at the observer\'s first entry, before its first paint, from the widths measured once', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount();
        await resize(800);
        expect(page.line.classList.contains('dim-line--s1')).toBe(true);
        expect(page.line.classList.contains('dim-line--over')).toBe(true);
        expect(Measure.stepWidths).toHaveBeenCalledTimes(1);
        expect(Measure.stepWidths).toHaveBeenCalledWith(page.line, null, 800);
        // The entry's content box is the width: nothing is read off the line for it.
        expect(Measure.contentWidth).not.toHaveBeenCalled();
    });

    it('reads no layout in the mount\'s commit: the line is drawn and said so, and measured at the first entry', async() => {
        const reads = layoutReads();
        const page = await mount();
        try {
            expect(page.line.hasAttribute(DRAWN)).toBe(true);
            expect(page.mounted).toHaveBeenCalledTimes(1);
            expect(Measure.stepWidths).not.toHaveBeenCalled();
            expect(Measure.contentWidth).not.toHaveBeenCalled();
            reads.forEach((spy) => expect(spy).not.toHaveBeenCalled());
            expect(page.line.className).not.toMatch(/dim-line--s\d/);
        } finally {
            reads.forEach((spy) => spy.mockRestore());
        }

        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900]);
        await resize(1200);
        expect(Measure.stepWidths).toHaveBeenCalledTimes(1);
        expect(Measure.stepWidths).toHaveBeenCalledWith(page.line, null, 1200);
        expect(page.line.classList.contains('dim-line--s1')).toBe(true);
    });

    it('folds a line its first entry finds narrow straight to the two-line step, the scope on its own line', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount();
        expect(page.line.style.visibility).toBe('hidden');
        await resize(500);
        expect(page.line.classList.contains('dim-line--s2')).toBe(true);
        expect(page.line.classList.contains('dim-line--over')).toBe(true);
        expect(page.line.style.visibility).toBe('');
        expect(Measure.stepWidths).toHaveBeenCalledTimes(1);
        const order = Array.from(page.line.children)
            .map((child) => child.getAttribute('data-region') || child.getAttribute('data-action'));
        expect(order.indexOf('dim-vitrine-group')).toBe(order.indexOf('dim-line-searchcap') + 1);
    });

    it('leaves an answer and the fonts drawn before the first entry to that entry\'s measure', async() => {
        Object.defineProperty(document, 'fonts', {value: {ready: Promise.resolve()}, configurable: true});
        try {
            const page = await mount();
            const answer = (count: number) => tell(page.line, EVENTS.answer, {
                scope: [{id: 'dim-chip-7-all', value: '', label: 'All', count: count, hascount: true, checked: true}],
                favourites: {available: true, pressed: false, count: 0},
                filtercount: 0,
                filtercountlabel: '',
            });
            await answer(8);
            expect(page.line.querySelector('label[for="dim-chip-7-all"]')?.textContent).toBe('All 8');
            expect(Measure.stepWidths).not.toHaveBeenCalled();

            (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900]);
            await resize(1200);
            expect(Measure.stepWidths).toHaveBeenCalledTimes(1);
            // Once measured, a count with as many digits keeps every width (the counts are tabular figures)...
            await answer(9);
            expect(page.line.querySelector('label[for="dim-chip-7-all"]')?.textContent).toBe('All 9');
            expect(Measure.stepWidths).toHaveBeenCalledTimes(1);
            // ...and one that gains a digit is measured again at once.
            (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900]);
            (Measure.contentWidth as jest.Mock).mockReturnValueOnce(1200);
            await answer(10);
            expect(Measure.stepWidths).toHaveBeenCalledTimes(2);
        } finally {
            delete (document as unknown as {fonts?: unknown}).fonts;
        }
    });

    it('measures in the mount\'s commit where there is no ResizeObserver', async() => {
        delete (window as unknown as {ResizeObserver?: unknown}).ResizeObserver;
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        (Measure.contentWidth as jest.Mock).mockReturnValueOnce(800);
        const page = await mount();
        expect(Measure.contentWidth).toHaveBeenCalledTimes(1);
        expect(Measure.stepWidths).toHaveBeenCalledWith(page.line, null, 800);
        expect(page.line.classList.contains('dim-line--s1')).toBe(true);
        expect(page.line.classList.contains('dim-line--over')).toBe(true);
        // The fallback measures a line already drawn, whose search the stylesheet shows as its button.
        expect(page.line.hasAttribute(DRAWN)).toBe(true);
        expect(page.mounted).toHaveBeenCalledTimes(1);
        // Measured in the commit, folded before the paint: nothing to hide.
        expect(page.line.style.visibility).toBe('');
    });

    it('stays the line at the full step where its first entry cannot measure it', async() => {
        (Measure.stepWidths as jest.Mock).mockImplementationOnce(() => {
            throw new Error('No layout.');
        });
        const page = await mount();
        expect(page.line.style.visibility).toBe('hidden');
        await resize(700);
        expect(page.line.hasAttribute(DRAWN)).toBe(true);
        expect(page.line.className).not.toMatch(/dim-line--s\d/);
        expect(page.line.querySelector('input[type="search"]')).not.toBeNull();
        expect(page.line.style.visibility).toBe('');
    });

    it('hides the line from its commit to its first fold, then gives it back its own inline visibility', async() => {
        const page = await mount([], (server) => {
            server.line.style.visibility = 'visible';
        });
        expect(page.line.style.visibility).toBe('hidden');
        expect(page.mounted).toHaveBeenCalledTimes(1);

        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900]);
        await resize(1200);
        expect(page.line.classList.contains('dim-line--s1')).toBe(true);
        expect(page.line.style.visibility).toBe('visible');
        // A later entry leaves it as it is.
        await resize(1100);
        expect(page.line.style.visibility).toBe('visible');
    });

    it('stays hidden until its fold is drawn, where the draw comes after the step that measured it', async() => {
        // Changes that must make it fail: the line shown by the step that measures it.
        // As on a site: core serves react-dom apart from the renderer, and that copy's flushSync() draws nothing.
        (flushSync as unknown as jest.Mock).mockImplementation((update: () => void) => update());
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount();
        const state = (): Array<boolean | string> => [page.line.classList.contains('dim-line--s2'), page.line.style.visibility];
        let between: Array<boolean | string> = [];
        await act(async() => {
            observers.forEach((callback) => callback([{contentRect: {width: 500}}]));
            between = state();
        });
        expect(between).toEqual([false, 'hidden']);
        expect(state()).toEqual([true, '']);
    });

    it('gives the line back its visibility when it is unmounted before its first fold', async() => {
        const page = drawPage([]);
        const root = createRoot(page.line);
        await act(async() => {
            root.render(<FilterLine form={FORM} />);
        });
        expect(page.line.style.visibility).toBe('hidden');
        await act(async() => {
            root.unmount();
        });
        expect(page.line.style.visibility).toBe('');
    });

    it('takes a step from a new width alone, the scope on a line of its own at the second, its focus kept', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount();
        await resize(1000);
        expect(page.line.classList.contains('dim-line--s1')).toBe(true);
        expect(page.line.classList.contains('dim-line--over')).toBe(false);
        const cell = page.line.querySelector('#dim-chip-7-enrolled') as HTMLInputElement;
        await act(async() => cell.focus());

        await resize(500);

        expect(page.line.classList.contains('dim-line--s2')).toBe(true);
        expect(page.line.classList.contains('dim-line--over')).toBe(true);
        expect(Measure.stepWidths).toHaveBeenCalledTimes(1);
        const order = Array.from(page.line.children).map((child) => child.getAttribute('data-region') || child.getAttribute('data-action'));
        expect(order.indexOf('dim-vitrine-group')).toBe(order.indexOf('dim-line-searchcap') + 1);
        expect(document.activeElement).toBe(page.line.querySelector('#dim-chip-7-enrolled'));
    });

    it('grows the search over the line where the field does not fit and closes back to the control that opened it', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount([], empty);
        await resize(800);
        const opener = page.line.querySelector('[data-action="dim-search-open"]') as HTMLButtonElement;
        await act(async() => opener.focus());
        fireEvent.click(opener);
        expect(page.line.classList.contains('dim-line--searching')).toBe(true);
        expect(page.line.classList.contains('dim-line--open')).toBe(false);
        expect(opener.getAttribute('aria-expanded')).toBe('true');
        expect(document.activeElement).toBe(page.field);
        expect(listbox(page.line).hidden).toBe(false);

        // Only the opener takes up room, as in a browser where the field is folded away: jsdom lays nothing out.
        const layout = jest.spyOn(Element.prototype, 'getClientRects').mockImplementation(function(this: Element) {
            return (this === opener ? [{}] : []) as unknown as DOMRectList;
        });
        try {
            // Changes that must make it fail: closing without handing the focus back, or not at all.
            fireEvent.keyDown(page.field, {key: 'Escape'});
            expect(page.line.classList.contains('dim-line--searching')).toBe(false);
            expect(listbox(page.line).hidden).toBe(true);
            expect(document.activeElement).toBe(opener);
        } finally {
            layout.mockRestore();
        }
    });

    it('folds the search to its button at rest at every step, and opens it in place from the button', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount([], empty);
        await resize(1000);
        const opener = page.line.querySelector('[data-action="dim-search-open"]') as HTMLButtonElement;
        // Changes that must make it fail: the field left open at rest on a line with room for it.
        expect(page.line.classList.contains('dim-line--open')).toBe(false);
        expect(page.line.classList.contains('dim-line--searching')).toBe(false);
        expect(opener.getAttribute('aria-expanded')).toBe('false');

        await act(async() => opener.focus());
        fireEvent.click(opener);
        expect(page.line.classList.contains('dim-line--open')).toBe(true);
        expect(page.line.classList.contains('dim-line--searching')).toBe(false);
        expect(opener.getAttribute('aria-expanded')).toBe('true');
        expect(document.activeElement).toBe(page.field);

        // The focus leaving an empty field folds it.
        const star = page.line.querySelector('[data-region="dim-line-star"]') as HTMLButtonElement;
        await act(async() => {
            fireEvent.focusOut(page.field, {relatedTarget: star});
        });
        expect(page.line.classList.contains('dim-line--open')).toBe(false);
        expect(opener.getAttribute('aria-expanded')).toBe('false');
    });

    it('draws the close button inside the search capsule after the managers\' frame, and it folds the search in place', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount([], empty);
        await resize(1000);
        const capsule = page.line.querySelector('[data-region="dim-line-searchcap"]') as HTMLElement;
        const closer = capsule.querySelector('[data-action="dim-search-close"]') as HTMLButtonElement;
        expect(closer).not.toBeNull();
        expect(closer.previousElementSibling?.getAttribute('data-region')).toBe('dim-line-manage');
        expect(closer.getAttribute('data-dim-tip')).toBe('Close search');
        fireEvent.click(page.line.querySelector('[data-action="dim-search-open"]') as HTMLButtonElement);
        expect(page.line.classList.contains('dim-line--open')).toBe(true);
        // Only folds: the field keeps what it holds, which the eraser alone clears.
        fireEvent.click(closer);
        expect(page.line.classList.contains('dim-line--open')).toBe(false);
        expect(page.field.value).toBe('');
    });

    it('keeps the search open in place while it holds a text, and the eraser empties it and keeps it open', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        // The example's field holds a term: the first fold opens it in place.
        const page = await mount();
        expect(page.field.value).toBe('rescue');
        await resize(1000);
        expect(page.line.classList.contains('dim-line--open')).toBe(true);

        const star = page.line.querySelector('[data-region="dim-line-star"]') as HTMLButtonElement;
        await act(async() => page.field.focus());
        await act(async() => {
            fireEvent.focusOut(page.field, {relatedTarget: star});
        });
        expect(page.line.classList.contains('dim-line--open')).toBe(true);

        const eraser = page.line.querySelector('[data-action="dim-search-clear"]') as HTMLButtonElement;
        await act(async() => page.field.focus());
        await act(async() => {
            fireEvent.focusOut(page.field, {relatedTarget: eraser});
            fireEvent.click(eraser);
        });
        expect(page.field.value).toBe('');
        expect(document.activeElement).toBe(page.field);
        expect(page.line.classList.contains('dim-line--open')).toBe(true);

        // Escape folds it back to its button, whatever it holds.
        fireEvent.change(page.field, {target: {value: 'fire'}});
        fireEvent.keyDown(page.field, {key: 'Escape'});
        expect(page.line.classList.contains('dim-line--open')).toBe(false);

        // A term the listing takes away while nothing holds the search folds it too.
        fireEvent.click(page.line.querySelector('[data-action="dim-search-open"]') as HTMLButtonElement);
        expect(page.line.classList.contains('dim-line--open')).toBe(true);
        await act(async() => (document.activeElement as HTMLElement).blur());
        await tell(page.line, EVENTS.state, {query: ''});
        expect(page.line.classList.contains('dim-line--open')).toBe(false);
    });

    /**
     * What a browser does as a mouse button goes down on a control, or as a finger's tap is taken for one: the
     * press, and the focus moved.
     *
     * @param {HTMLElement} element The control.
     * @returns {Promise}
     */
    const mousedown = async(element: HTMLElement): Promise<void> => {
        await act(async() => {
            fireEvent.mouseDown(element);
            element.focus();
        });
    };

    /**
     * Open the search of a line of a width, over it or in place, a card's link under it.
     *
     * @param {number} width The line's width: 1000 has room for the open field, 800 has none.
     * @param {string} text What is typed into the field.
     * @returns {Promise} The page, the link, and whether the search is open.
     */
    const searching = async(width: number, text: string) => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount([], empty);
        await resize(width);
        const link = document.createElement('a');
        link.href = '#course';
        document.body.append(link);
        const isopen = (): boolean => page.line.matches('.dim-line--open, .dim-line--searching');
        fireEvent.click(page.line.querySelector('[data-action="dim-search-open"]') as HTMLButtonElement);
        if (text !== '') {
            fireEvent.change(page.field, {target: {value: text}});
        }
        expect(isopen()).toBe(true);
        expect(document.activeElement).toBe(page.field);
        return {page, link, isopen};
    };

    it('keeps an open search under a mouse press until its click, which finds the line folded', async() => {
        // Changes that must make it fail: a fold at the press (the document's listener, the blur) or at the release.
        const {link, isopen} = await searching(800, 'fire');
        const seen: boolean[] = [];
        link.addEventListener('click', () => seen.push(isopen()));

        fireEvent.pointerDown(link);
        await mousedown(link);
        expect(isopen()).toBe(true);
        fireEvent.pointerUp(link);
        fireEvent.mouseUp(link);
        expect(isopen()).toBe(true);
        fireEvent.click(link);
        expect(seen).toEqual([false]);
    });

    it('lets a press on a control of the line land before the empty field folds in place', async() => {
        const {page, isopen} = await searching(1000, '');
        const summary = page.line.querySelector('[data-region="dim-organise"] > summary') as HTMLElement;
        const seen: boolean[] = [];
        summary.addEventListener('click', () => seen.push(isopen()));

        fireEvent.pointerDown(summary);
        await mousedown(summary);
        expect(isopen()).toBe(true);
        fireEvent.pointerUp(summary);
        fireEvent.click(summary);
        expect(seen).toEqual([false]);
    });

    it('chooses nothing on Enter with no suggestion highlighted, and the highlighted one otherwise', async() => {
        const {page} = await searching(800, '');
        expect(options(page.line).length).toBeGreaterThan(0);
        fireEvent.keyDown(page.field, {key: 'Enter'});
        expect(page.dropped).not.toHaveBeenCalled();
        expect(listbox(page.line).hidden).toBe(false);
        fireEvent.keyDown(page.field, {key: 'ArrowDown'});
        fireEvent.keyDown(page.field, {key: 'Enter'});
        expect(page.dropped).toHaveBeenCalledTimes(1);
    });

    it('leaves the chips under the line the same nodes while a fold waits and as it runs', async() => {
        const {isopen} = await searching(800, 'fire');
        const chip = document.querySelector('[data-region="dim-line-chiplist"] .dim-chip') as HTMLElement;
        const seen: boolean[] = [];
        chip.addEventListener('click', (event) => {
            event.preventDefault();
            seen.push(isopen());
        });

        fireEvent.pointerDown(chip);
        await mousedown(chip);
        expect(isopen()).toBe(true);
        fireEvent.pointerUp(chip);
        fireEvent.click(chip);
        await act(async() => undefined);
        expect(seen).toEqual([false]);
        expect(document.querySelector('[data-region="dim-line-chiplist"] .dim-chip')).toBe(chip);
    });

    it('keeps it under a tap, whose focus moves after the finger has left', async() => {
        const {link, isopen} = await searching(800, 'fire');
        jest.useFakeTimers();
        try {
            fireEvent.pointerDown(link);
            fireEvent.pointerUp(link);
            jest.advanceTimersByTime(350);
            await mousedown(link);
            expect(isopen()).toBe(true);
            fireEvent.click(link);
            expect(isopen()).toBe(false);
        } finally {
            jest.useRealTimers();
        }
    });

    it('folds after a press that ends in no click', async() => {
        const {isopen} = await searching(800, 'fire');
        jest.useFakeTimers();
        try {
            fireEvent.pointerDown(document.body);
            fireEvent.pointerUp(document.body);
            act(() => {
                jest.advanceTimersByTime(399);
            });
            expect(isopen()).toBe(true);
            act(() => {
                jest.advanceTimersByTime(1);
            });
            expect(isopen()).toBe(false);
        } finally {
            jest.useRealTimers();
        }
    });

    it.each(['pointerCancel', 'contextMenu', 'dragEnd'] as const)('folds on %s, after which no click comes', async(event) => {
        const {isopen} = await searching(800, 'fire');
        fireEvent.pointerDown(document.body);
        expect(isopen()).toBe(true);
        fireEvent[event](document.body);
        expect(isopen()).toBe(false);
    });

    it('folds at once when Tab leaves the field, a press on the field just before it included', async() => {
        const {page, link, isopen} = await searching(800, 'fire');
        fireEvent.pointerDown(page.field);
        fireEvent.pointerUp(page.field);
        fireEvent.keyDown(page.field, {key: 'Tab'});
        await act(async() => link.focus());
        expect(isopen()).toBe(false);
    });

    it('forgets a fold that waits when the search is asked for again', async() => {
        const {page, link, isopen} = await searching(800, 'fire');
        jest.useFakeTimers();
        // The slash key asks for a line that is on screen.
        const box = jest.spyOn(page.line, 'getBoundingClientRect').mockReturnValue(new DOMRect(0, 0, 800, 40));
        try {
            fireEvent.pointerDown(link);
            await mousedown(link);
            fireEvent.pointerUp(link);
            fireEvent.keyDown(document.body, {key: '/'});
            expect(document.activeElement).toBe(page.field);
            act(() => {
                jest.advanceTimersByTime(400);
            });
            expect(isopen()).toBe(true);
        } finally {
            box.mockRestore();
            jest.useRealTimers();
        }
    });

    it('folds a search that holds a text where it would cover the line, and opens it in place again with room', async() => {
        (Measure.stepWidths as jest.Mock).mockReturnValueOnce([900, 700, 300]);
        const page = await mount();
        await resize(800);
        expect(page.line.classList.contains('dim-line--over')).toBe(true);
        expect(page.line.classList.contains('dim-line--searching')).toBe(false);
        expect(page.line.classList.contains('dim-line--open')).toBe(false);
        await resize(1000);
        expect(page.line.classList.contains('dim-line--open')).toBe(true);
    });

    it('names every icon-only control and repeats its name in the bar\'s tooltip, with no title', async() => {
        const page = await mount();
        expect(page.line.querySelectorAll('[title]')).toHaveLength(0);
        const tips = Array.from(page.line.querySelectorAll<HTMLElement>('[data-dim-tip]'));
        expect(tips.map((control) => control.getAttribute('data-dim-tip'))).toEqual(
            ['Favourites', 'Filters', 'Start date', 'Organise', 'View', 'Search courses', 'Clear text', 'Close search']
        );
        tips.forEach((control) => {
            const word = control.querySelector(':scope > .visually-hidden');
            const name = control.getAttribute('aria-label') || (word ? (word.textContent || '').trim() : '');
            expect(name.startsWith(control.getAttribute('data-dim-tip') || '-')).toBe(true);
        });
    });

    it('puts the tooltips off on Escape and back on another control', async() => {
        const page = await mount();
        const star = page.line.querySelector('[data-region="dim-line-star"]') as HTMLButtonElement;
        const organise = page.line.querySelector('[data-region="dim-organise"] > summary') as HTMLElement;
        await act(async() => star.focus());
        fireEvent.keyDown(star, {key: 'Escape'});
        expect(page.line.classList.contains('dim-line--tipsoff')).toBe(true);
        // The same control again leaves them off; another one brings them back.
        star.dispatchEvent(pointer('pointerover', 'mouse'));
        expect(page.line.classList.contains('dim-line--tipsoff')).toBe(true);
        organise.dispatchEvent(pointer('pointerover', 'mouse'));
        expect(page.line.classList.contains('dim-line--tipsoff')).toBe(false);
    });

    it('draws the answer\'s result count on the bar', async() => {
        const page = await mount();
        const total = page.line.querySelector('[data-region="dim-line-total"]') as HTMLElement;
        expect(total.textContent).toBe('16');
        expect(total.getAttribute('aria-hidden')).toBe('true');
        await tell(page.line, EVENTS.answer, {total: '1.234', filtercount: 0, filtercountlabel: ''});
        expect(total.textContent).toBe('1.234');
    });

    it('closes the Filters panel from its "Show" and gives its summary the focus', async() => {
        const page = await mount();
        const filters = page.line.querySelector('[data-region="dim-filters"]') as HTMLDetailsElement;
        filters.open = true;
        const show = page.line.querySelector('[data-action="dim-filters-show"]') as HTMLButtonElement;
        expect(show.textContent).toBe('Show 16');
        fireEvent.click(show);
        expect(filters.open).toBe(false);
        expect(document.activeElement).toBe(filters.querySelector('summary'));
    });

    it('imports the preview on the first pointer on the toolbar, and previews the active suggestion', async() => {
        const page = await mount([{chip: 'pending', fields: '12:2'}, {chip: 'pending', fields: '12:1'}], empty);
        const label = page.line.querySelector('label[for="dim-cf-12-2"]') as HTMLElement;
        label.dispatchEvent(pointer('pointerover', 'mouse'));
        await waitFor(() => expect(globalThis.pendingStack).toContain('theme_dimensions/filterline:preview'));
        await waitFor(() => expect(globalThis.completeStack).toContain('theme_dimensions/filterline:preview'));
        label.dispatchEvent(pointer('pointerover', 'mouse'));
        expect(page.cards.map((card) => card.classList.contains('dim-card--lit'))).toEqual([true, false]);
    });
});
