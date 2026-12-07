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
 * Tests for the calendar's Guide, through the page's client: the switch, the rows, the states, a press that opens the
 * popover, the keyboard, the grouping and the zoom.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {act, fireEvent, render, waitFor} from '@testing-library/react';
import {fetchOne} from '@moodle/lms/core/ajax';
import Calendar from '../../src/calendar/Calendar';
import {forget} from '../../src/calendar/description';
import type {Course, Item, Props} from '../../src/calendar/model';
import {STRINGS, answer, at, item, props} from './fixture';

jest.mock('@moodle/lms/core/ajax', () => ({fetchOne: jest.fn()}));

const fetched = fetchOne as jest.Mock;

/** The day shown: today, at 10:00 UTC. */
const DAY = '2026-11-17';

/**
 * An hour of the day as the page's language writes it, in UTC.
 *
 * @param {number} hour The hour.
 * @returns {string}
 */
const time = (hour: number): string =>
    new Intl.DateTimeFormat('en', {hour: '2-digit', minute: '2-digit', timeZone: 'UTC'}).format(new Date(at(DAY, hour) * 1000));

/**
 * A course of the answer's dictionary.
 *
 * @param {number} id The course.
 * @param {number} categoryid Its category.
 * @param {string} fullname Its name.
 * @returns {object}
 */
const course = (id: number, categoryid: number, fullname: string): Course => ({
    id: id, fullname: fullname, shortname: `C${id}`, categoryid: categoryid, url: `https://example.com/course/view.php?id=${id}`,
    image: '', model: 0, modality: 0, city: '', venue: '', landingurl: '', enrolled: true, participants: null, join: '',
});

/** The day's items: one ended, one on now and one later in a course, one of the site later. */
const ITEMS: Item[] = [
    item({id: 1, key: 'course', courseid: 11, name: 'Abertura', timestart: at(DAY, 8), timeduration: 3600}),
    item({id: 2, key: 'course', courseid: 11, name: 'Aula ao vivo', timestart: at(DAY, 9), timeduration: 7200}),
    item({id: 3, key: 'activity', courseid: 11, name: 'Entrega', timestart: at(DAY, 15), timeduration: 0}),
    item({id: 4, key: 'site', name: 'Manutenção', timestart: at(DAY, 13), timeduration: 3600}),
];

/**
 * The props of a page offering the Guide, showing it on a day.
 *
 * @param {Array} events The day's items.
 * @param {object} more What differs.
 * @returns {object}
 */
const guided = (events: Item[] = ITEMS, more: Partial<Props> = {}): Props => {
    const given = props(events, {view: 'guide', day: DAY, guide: {offered: true, group: '', zoom: ''}, ...more});
    return {
        ...given,
        answer: {
            ...answer(events, DAY, DAY),
            courses: [course(11, 3, 'Fundamentos')],
            categories: [{id: 3, name: 'Gestão', bg: '', ink: ''}],
        },
    };
};

beforeEach(() => {
    document.documentElement.lang = 'en';
    Object.entries(STRINGS).forEach(([key, value]) => mockString(key, 'theme_dimensions', value));
    fetched.mockReset();
    fetched.mockImplementation(({methodname, args}: {methodname: string, args: {from: string, to: string}}) =>
        Promise.resolve(methodname === 'theme_dimensions_get_calendar_range' ? answer([], args.from, args.to) : {}));
    window.history.replaceState({}, '', `/r.php/theme_dimensions/calendar?view=guide&day=${DAY}`);
    forget();
});

afterEach(() => {
    document.body.replaceChildren();
});

/**
 * Render the page and wait for its client to draw.
 *
 * @param {object} given The props.
 * @returns {Promise} The page.
 */
const mount = async(given: Props): Promise<HTMLElement> => {
    const page = document.createElement('div');
    page.dataset.region = 'dim-cal';
    const node = document.createElement('div');
    page.append(node);
    document.body.append(page);
    await act(async() => {
        render(<Calendar {...given} />, {container: node});
    });
    await waitFor(() => expect(page.classList.contains('dim-cal--mounted')).toBe(true));
    return page;
};

/**
 * The item drawn for an id.
 *
 * @param {object} page The page.
 * @param {number} id The item.
 * @returns {object}
 */
const bar = (page: HTMLElement, id: number): HTMLElement =>
    page.querySelector(`.dim-cal__guideitem[data-id="${id}"]`) as HTMLElement;

describe('the switch', () => {
    it('offers the Guide only where the page does, and a view=guide without it is the month', async() => {
        const page = await mount(props([], {view: 'guide', day: DAY}));
        expect(page.querySelector('[data-action="dim-cal-view-guide"]')).toBeNull();
        expect(page.querySelector('[data-region="dim-cal-guide"]')).toBeNull();
        expect(page.querySelector('[data-action="dim-cal-view-month"]')?.getAttribute('aria-pressed')).toBe('true');
    });

    it('switches from the month to the selected day\'s Guide, asking for the day and writing the view', async() => {
        const page = await mount(props([], {guide: {offered: true, group: '', zoom: ''}}));
        await act(async() => {
            fireEvent.click(page.querySelector('[data-action="dim-cal-view-guide"]') as HTMLElement);
        });
        await waitFor(() => expect(page.querySelector('[data-region="dim-cal-guide"]')).not.toBeNull());
        const asked = fetched.mock.calls.map(([call]) => call).filter((call) => call.methodname.endsWith('_range'));
        expect(asked.at(-1)?.args).toMatchObject({from: DAY, to: DAY});
        const address = new URL(window.location.href);
        expect(address.searchParams.get('view')).toBe('guide');
        expect(address.searchParams.get('day')).toBe(DAY);
        expect(address.searchParams.has('group')).toBe(false);
        expect(page.querySelector('[data-action="dim-cal-view-guide"]')?.getAttribute('aria-pressed')).toBe('true');
    });
});

describe('the rows', () => {
    it('draws each item in its row, in its state', async() => {
        const page = await mount(guided());
        const rows = [...page.querySelectorAll<HTMLElement>('[data-region="dim-cal-guiderow"]')];
        // The course with an item on now first, then the site's later one.
        expect(rows.map((row) => row.dataset.row)).toEqual(['course:11', 'site']);
        expect(rows[0].querySelector('.dim-cal__guiderowname')?.textContent).toBe('Fundamentos');
        expect(rows[0].querySelector('[role="rowheader"]')).not.toBeNull();
        expect(bar(page, 1).dataset.state).toBe('ended');
        expect(bar(page, 2).dataset.state).toBe('now');
        expect(bar(page, 2).classList.contains('dim-cal__guideitem--bar')).toBe(true);
        expect(bar(page, 2).style.getPropertyValue('--dim-cal-guide-progress')).toBe('0.500');
        expect(bar(page, 2).getAttribute('aria-label')).toBe(`Aula ao vivo, Fundamentos, ${time(9)}–${time(11)}, Happening now`);
        expect(bar(page, 3).classList.contains('dim-cal__guideitem--point')).toBe(true);
        expect(bar(page, 4).dataset.state).toBe('later');
        expect(bar(page, 4).style.getPropertyValue('--dim-cal-guide-at')).toBe('52');
        expect(rows[0].contains(bar(page, 3))).toBe(true);
        expect(rows[1].contains(bar(page, 4))).toBe(true);
        // Now, on today, on the axis.
        expect(page.querySelector('[data-region="dim-cal-guidenow"]')?.textContent).toBe(`Now ${time(10)}`);
        expect(page.querySelector('[data-region="dim-cal-guidegrid"]')?.getAttribute('role')).toBe('grid');
    });

    it('says when the day holds nothing', async() => {
        const page = await mount(guided([]));
        expect(page.querySelector('[data-region="dim-cal-guideempty"]')?.textContent).toBe(STRINGS.calendar_guideempty);
        expect(page.querySelector('[data-region="dim-cal-guidegrid"]')).toBeNull();
    });

    it('opens the popover on a press, and a modified press is left to the link', async() => {
        const page = await mount(guided());
        expect(bar(page, 2).getAttribute('href')).toBe('https://example.com/event/2');
        // The control: a modified press reaches the document unprevented (and is stopped there, jsdom cannot navigate).
        let prevented = true;
        document.addEventListener('click', (event) => {
            prevented = event.defaultPrevented;
            event.preventDefault();
        }, {once: true});
        fireEvent.click(bar(page, 2), {ctrlKey: true});
        expect(prevented).toBe(false);
        expect(page.querySelector('[data-region="dim-cal-popover"]')).toBeNull();
        await act(async() => {
            fireEvent.click(bar(page, 2));
        });
        await waitFor(() => expect(page.querySelector('[data-region="dim-cal-popover"]')).not.toBeNull());
        expect(page.querySelector('[data-region="dim-cal-popover"]')?.textContent).toContain('Aula ao vivo');
    });
});

describe('the keyboard', () => {
    it('keeps one Tab stop and moves along a row and across rows', async() => {
        const page = await mount(guided());
        const stops = [...page.querySelectorAll<HTMLElement>('.dim-cal__guideitem')].filter((one) => one.tabIndex === 0);
        expect(stops).toEqual([bar(page, 1)]);
        act(() => bar(page, 1).focus());
        await act(async() => {
            fireEvent.keyDown(bar(page, 1), {key: 'ArrowRight'});
        });
        expect(document.activeElement).toBe(bar(page, 2));
        expect(bar(page, 2).tabIndex).toBe(0);
        expect(bar(page, 1).tabIndex).toBe(-1);
        await act(async() => {
            fireEvent.keyDown(bar(page, 2), {key: 'ArrowDown'});
        });
        expect(document.activeElement).toBe(bar(page, 4));
        await act(async() => {
            fireEvent.keyDown(bar(page, 4), {key: 'Enter'});
        });
        await waitFor(() => expect(page.querySelector('[data-region="dim-cal-popover"]')).not.toBeNull());
    });
});

describe('the controls', () => {
    it('groups by category from the menu, the address replaced, nothing asked', async() => {
        const page = await mount(guided());
        const calls = fetched.mock.calls.length;
        const trigger = page.querySelector('[data-action="dim-cal-guidegroup"]') as HTMLElement;
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
        await act(async() => {
            fireEvent.click(trigger);
        });
        expect(trigger.getAttribute('aria-expanded')).toBe('true');
        const items = [...page.querySelectorAll<HTMLElement>('[role="menuitemradio"]')];
        expect(items.map((one) => one.getAttribute('aria-checked'))).toEqual(['true', 'false']);
        expect(document.activeElement).toBe(items[0]);
        await act(async() => {
            fireEvent.keyDown(items[0], {key: 'ArrowDown'});
        });
        expect(document.activeElement).toBe(items[1]);
        await act(async() => {
            fireEvent.click(items[1]);
        });
        expect(page.querySelector('[role="menu"]')).toBeNull();
        expect(document.activeElement).toBe(trigger);
        expect(new URL(window.location.href).searchParams.get('group')).toBe('category');
        expect(fetched.mock.calls.length).toBe(calls);
        const sections = [...page.querySelectorAll<HTMLElement>('.dim-cal__guiderow--section .dim-cal__guiderowname')];
        expect(sections.map((one) => one.textContent)).toEqual(['Gestão', STRINGS.calendar_guidesiteandmine]);
        // A section folds its rows away.
        const fold = page.querySelector('[data-action="dim-cal-guidefold"]') as HTMLElement;
        expect(fold.getAttribute('aria-expanded')).toBe('true');
        await act(async() => {
            fireEvent.click(fold);
        });
        expect(fold.getAttribute('aria-expanded')).toBe('false');
        expect(bar(page, 2)).toBeNull();
    });

    it('closes the menu on Escape, the focus back on its button, the grouping kept', async() => {
        const page = await mount(guided());
        const trigger = page.querySelector('[data-action="dim-cal-guidegroup"]') as HTMLElement;
        await act(async() => {
            fireEvent.click(trigger);
        });
        await act(async() => {
            fireEvent.keyDown(page.querySelector('[role="menuitemradio"]') as HTMLElement, {key: 'Escape'});
        });
        expect(page.querySelector('[role="menu"]')).toBeNull();
        expect(document.activeElement).toBe(trigger);
        expect(new URL(window.location.href).searchParams.has('group')).toBe(false);
    });

    it('zooms, writing only what is not the default', async() => {
        const page = await mount(guided());
        const five = page.querySelector('[data-action="dim-cal-guidezoom-5h"]') as HTMLElement;
        expect(five.getAttribute('aria-pressed')).toBe('true');
        await act(async() => {
            fireEvent.click(page.querySelector('[data-action="dim-cal-guidezoom-24h"]') as HTMLElement);
        });
        expect(new URL(window.location.href).searchParams.get('zoom')).toBe('24h');
        expect(page.querySelector('[data-action="dim-cal-guidezoom-24h"]')?.getAttribute('aria-pressed')).toBe('true');
        await act(async() => {
            fireEvent.click(five);
        });
        expect(new URL(window.location.href).searchParams.has('zoom')).toBe(false);
    });

    it('reads an unknown grouping and zoom from the props as the defaults', async() => {
        const page = await mount(guided(ITEMS, {guide: {offered: true, group: 'evil', zoom: '99h'}}));
        expect(page.querySelector('[data-action="dim-cal-guidezoom-5h"]')?.getAttribute('aria-pressed')).toBe('true');
        expect(page.querySelector('.dim-cal__guidetriggervalue')?.textContent).toBe(STRINGS.calendar_guidegroupcourse);
    });

    it('offers now on today only', async() => {
        const today = await mount(guided());
        expect(today.querySelector('[data-action="dim-cal-guidenow"]')).not.toBeNull();
        document.body.replaceChildren();
        const other = await mount(guided(ITEMS, {day: '2026-11-18'}));
        expect(other.querySelector('[data-action="dim-cal-guidenow"]')).toBeNull();
        expect(other.querySelector('[data-region="dim-cal-guidenow"]')).toBeNull();
    });
});
