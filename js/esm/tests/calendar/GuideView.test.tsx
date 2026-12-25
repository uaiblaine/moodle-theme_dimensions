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
 * popover, the keyboard, the grouping and the zoom, the legend, and a room's mark, its intent and its popover.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {act, fireEvent, render, waitFor} from '@testing-library/react';
import {fetchOne} from '@moodle/lms/core/ajax';
import Calendar from '../../src/calendar/Calendar';
import {STALE_MS} from '../../src/calendar/live';
import {forget} from '../../src/calendar/description';
import {forgetRooms} from '../../src/calendar/room';
import type {Course, Item, Lenses, Props} from '../../src/calendar/model';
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

/** A BigBlueButton room of the course, opened at 09:30 with no known end. */
const ROOM_ITEM: Item = item({
    id: 5, key: 'activity', courseid: 11, name: 'Plantão', modulename: 'bigbluebuttonbn', instance: 9,
    eventtype: 'meeting_start', timestart: at(DAY, 9) + 1800, timeduration: 0,
    url: 'https://example.com/mod/bigbluebuttonbn/view.php?id=42',
});

/** The room service's answer for it. */
const ROOM = {
    provider: 'BigBlueButton', openingtime: at(DAY, 9) + 1800, closingtime: 0,
    contacts: [{fullname: 'Ana <b>Bo</b>', rolename: 'Teacher'}], url: 'https://example.com/mod/bigbluebuttonbn/view.php?id=42',
};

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
    fetched.mockImplementation(({methodname, args}: {methodname: string, args: {from: string, to: string}}) => {
        if (methodname === 'theme_dimensions_get_guide_room') {
            return Promise.resolve(ROOM);
        }
        return Promise.resolve(methodname === 'theme_dimensions_get_calendar_range' ? answer([], args.from, args.to) : {});
    });
    window.history.replaceState({}, '', `/r.php/theme_dimensions/calendar?view=guide&day=${DAY}`);
    forget();
    forgetRooms();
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
    it('names the Guide\'s view "Live", after a video camera hidden from assistive technology', async() => {
        const page = await mount(props([], {guide: {offered: true, group: '', zoom: ''}}));
        const buttons = Array.from(page.querySelectorAll<HTMLElement>('[data-region="dim-cal-views"] button'));
        expect(buttons.map((button) => button.textContent)).toEqual(['Month', 'Week', STRINGS.calendar_viewguide]);
        expect(STRINGS.calendar_viewguide).toBe('Live');
        const live = page.querySelector('[data-action="dim-cal-view-guide"]') as HTMLElement;
        expect(live.getAttribute('aria-label')).toBeNull();
        const icon = live.querySelector('i');
        expect(icon?.classList.contains('fa-video')).toBe(true);
        expect(icon?.getAttribute('aria-hidden')).toBe('true');
        expect(page.querySelector('[data-action="dim-cal-view-month"] i')?.classList.contains('fa-calendar')).toBe(true);
        // The view's name is never the state's: an item on air reads "On air".
        expect(STRINGS.calendar_guidelive).toBe('On air');
        expect(STRINGS.calendar_guidelegendlive).toBe('On air, confirmed by the service');
    });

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

    it('says when the day holds nothing, and what the view shows, with no action while no filter is on', async() => {
        const page = await mount(guided([]));
        const empty = page.querySelector('[data-region="dim-cal-guideempty"]') as HTMLElement;
        expect(empty.querySelector('.dim-cal__guideemptytitle')?.textContent).toBe('Nothing live on Tuesday, November 17');
        expect(empty.querySelector('.dim-cal__guideemptytext')?.textContent).toBe(STRINGS.calendar_guideemptytext);
        expect(empty.querySelector('.dim-cal__guideemptyicon')?.getAttribute('aria-hidden')).toBe('true');
        expect(empty.querySelector('button')).toBeNull();
        expect(page.querySelector('[data-region="dim-cal-guidegrid"]')).toBeNull();
    });

    it('offers to clear the filters on an empty day while one is on, and clearing takes them off', async() => {
        const page = await mount(guided([], {state: {
            off: [], categoryid: 0, recursive: true, model: [], modality: [], city: 'Recife', actiononly: false,
            colour: 'key',
        }}));
        const empty = page.querySelector('[data-region="dim-cal-guideempty"]') as HTMLElement;
        expect(empty.querySelector('.dim-cal__guideemptytext')?.textContent)
            .toBe(`${STRINGS.calendar_guideemptytext} ${STRINGS.calendar_guideemptyfiltered}`);
        const clear = empty.querySelector('[data-action="dim-cal-guideclear"]') as HTMLElement;
        expect(clear.textContent).toBe(STRINGS.calendar_guideemptyclear);
        expect(page.querySelector('[data-chip="city"]')).not.toBeNull();
        await act(async() => {
            fireEvent.click(clear);
        });
        expect(page.querySelector('[data-chip="city"]')).toBeNull();
        expect(page.querySelector('[data-action="dim-cal-guideclear"]')).toBeNull();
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
        // Every section folded keeps the grid and its folds, never the empty day's sentence.
        const folds = [...page.querySelectorAll<HTMLElement>('[data-action="dim-cal-guidefold"]')];
        for (const one of folds.filter((each) => each.getAttribute('aria-expanded') === 'true')) {
            await act(async() => {
                fireEvent.click(one);
            });
        }
        expect(folds.map((one) => one.getAttribute('aria-expanded'))).toEqual(['false', 'false']);
        expect(page.querySelector('[data-region="dim-cal-guideempty"]')).toBeNull();
        const again = page.querySelector('[data-action="dim-cal-guidefold"]') as HTMLElement;
        await act(async() => {
            fireEvent.click(again);
        });
        expect(again.getAttribute('aria-expanded')).toBe('true');
        expect(bar(page, 2)).not.toBeNull();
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

describe('the hints at a row\'s edges', () => {
    /** The scroll positions jsdom does not keep, per element. */
    const lefts = new WeakMap<Element, number>();

    /**
     * A unit's width as the Guide drew it.
     *
     * @param {object} element An element inside the Guide.
     * @returns {number}
     */
    const unitOf = (element: HTMLElement): number => {
        const guide = element.closest('[data-region="dim-cal-guide"]') as HTMLElement | null;
        return guide ? parseFloat(guide.style.getPropertyValue('--dim-cal-trail-day')) : 0;
    };

    beforeEach(() => {
        // The scroller shows sixteen quarter-hours (four hours) beside its 300px column, and holds the day's 96.
        Object.defineProperty(HTMLElement.prototype, 'scrollLeft', {
            configurable: true,
            get() {
                return lefts.get(this) || 0;
            },
            set(value: number) {
                lefts.set(this, value);
            },
        });
        Object.defineProperty(HTMLElement.prototype, 'scrollWidth', {
            configurable: true,
            get() {
                return this.dataset.region === 'dim-cal-trailscroll' ? 300 + 96 * unitOf(this) : 0;
            },
        });
        Object.defineProperty(HTMLElement.prototype, 'clientWidth', {
            configurable: true,
            get() {
                return this.dataset.region === 'dim-cal-trailscroll' ? 300 + 16 * unitOf(this) : 0;
            },
        });
        HTMLElement.prototype.scrollTo = jest.fn(function(this: HTMLElement, options?: ScrollToOptions | number) {
            const left = typeof options === 'object' ? Number(options.left) : 0;
            this.scrollLeft = Math.max(0, Math.min(left, this.scrollWidth - this.clientWidth));
        }) as unknown as typeof HTMLElement.prototype.scrollTo;
    });

    afterEach(() => {
        ['scrollLeft', 'scrollWidth', 'clientWidth', 'scrollTo'].forEach((name) => {
            delete (HTMLElement.prototype as unknown as Record<string, unknown>)[name];
        });
    });

    /**
     * The hints of a row.
     *
     * @param {object} page The page.
     * @param {string} id The row.
     * @returns {Array} Each hint's text and accessible name.
     */
    const hintsOf = (page: HTMLElement, id: string): string[][] =>
        Array.from(page.querySelectorAll(`[data-row="${id}"] [data-action="dim-cal-guidehint"]`))
            .map((one) => [one.textContent || '', one.getAttribute('aria-label') || '']);

    it('counts a row\'s items before and after the hours in view, and a press goes to the nearest', async() => {
        const page = await mount(guided());
        const scroller = page.querySelector('[data-region="dim-cal-trailscroll"]') as HTMLElement;
        const unit = unitOf(scroller);
        expect(unit).toBeGreaterThan(0);
        // Opened at 09:30 (now, 10:00, less half an hour): 08:00 is before, 15:00 after, 13:00 in view.
        expect(Math.abs(scroller.scrollLeft - 38 * unit)).toBeLessThan(1);
        expect(hintsOf(page, 'course:11')).toEqual([
            ['1 before', '1 earlier in Fundamentos: show the nearest'],
            ['1 after', '1 later in Fundamentos: show the nearest'],
        ]);
        // The control: a row whose items are all in view has no hint.
        expect(page.querySelector('[data-row="site"] [data-region="dim-cal-guidehints"]')).toBeNull();
        const after = page.querySelector('[data-row="course:11"] [data-hint="after"]') as HTMLElement;
        await act(async() => {
            fireEvent.click(after);
        });
        // 15:00 less the half hour of inset: unit 58, put at the start of the view as far as the day's end allows.
        expect(Math.abs(scroller.scrollLeft - Math.min(58, 80) * unit)).toBeLessThan(1);
        await act(async() => {
            fireEvent.scroll(scroller);
        });
        expect(hintsOf(page, 'course:11')).toEqual([['2 before', '2 earlier in Fundamentos: show the nearest']]);
        const before = page.querySelector('[data-row="course:11"] [data-hint="before"]') as HTMLElement;
        await act(async() => {
            fireEvent.click(before);
        });
        // The nearest before is 09:00 (the live lesson ends at 11:00, before 14:30): unit 34.
        expect(Math.abs(scroller.scrollLeft - 34 * unit)).toBeLessThan(1);
    });

    it('draws no hint while the whole day is in view', async() => {
        ['scrollWidth', 'clientWidth'].forEach((name) => {
            delete (HTMLElement.prototype as unknown as Record<string, unknown>)[name];
        });
        const page = await mount(guided());
        expect(page.querySelector('[data-region="dim-cal-guidehints"]')).toBeNull();
    });
});

describe('the legend and the rooms', () => {
    it('draws the legend under the grid, and none on an empty day', async() => {
        const page = await mount(guided());
        const legend = page.querySelector('[data-region="dim-cal-guidelegend"]') as HTMLElement;
        // The card's footer: under what scrolls, so it is always in view, and joined to the card.
        expect(legend.parentElement?.classList.contains('dim-cal__trailfoot')).toBe(true);
        expect(legend.closest('[data-region="dim-cal-trailscroll"]')).toBeNull();
        expect(page.querySelector('.dim-cal__trailcard')?.classList.contains('dim-cal__trailcard--footed')).toBe(true);
        expect(legend.getAttribute('aria-label')).toBe(STRINGS.calendar_guidelegend);
        // Under the default colouring the legend opens with the four event types, each with its type's swatch.
        expect([...legend.querySelectorAll('li')].map((one) => one.textContent)).toEqual([
            STRINGS.calendar_kind_videoconference,
            STRINGS.calendar_kind_assessment,
            STRINGS.calendar_kind_presence,
            STRINGS.calendar_kind_other,
            STRINGS.calendar_guidelegendbar,
            STRINGS.calendar_guidelegendroom,
            STRINGS.calendar_guidelegenddeadline,
            STRINGS.calendar_guidelegendnow,
            STRINGS.calendar_guidelegendlive,
        ]);
        // The open room that opened before the hours in view says so on its own mark ("Open since"), not in the legend.
        expect(legend.querySelector('.dim-cal__guidelegendmark--stuck')).toBeNull();
        expect(legend.querySelector('.dim-cal__guidelegendmark--alert')).toBeNull();
        document.body.replaceChildren();
        // A holder of the Guide's capability is also told what the alert's mark means.
        const held = await mount(guided(ITEMS, {guide: {offered: true, group: '', zoom: '', holder: true}}));
        const heldlegend = held.querySelector('[data-region="dim-cal-guidelegend"]') as HTMLElement;
        expect(heldlegend.querySelector('.dim-cal__guidelegendmark--kind.dim-cal-kind--presence')).not.toBeNull();
        expect(heldlegend.querySelector('.dim-cal__guidelegendmark--alert')).not.toBeNull();
        expect(heldlegend.textContent).toContain(STRINGS.calendar_guidelegendalert);
        document.body.replaceChildren();
        // Coloured by origin, the items wear their keys' colours and the legend names no type.
        const given = guided();
        const byorigin = await mount({...given, state: {...given.state, colour: 'origin'}});
        const originlegend = byorigin.querySelector('[data-region="dim-cal-guidelegend"]') as HTMLElement;
        expect(originlegend.querySelector('.dim-cal__guidelegendmark--kind')).toBeNull();
        expect(originlegend.querySelectorAll('li')).toHaveLength(5);
        document.body.replaceChildren();
        const empty = await mount(guided([]));
        expect(empty.querySelector('[data-region="dim-cal-guidelegend"]')).toBeNull();
    });

    it('draws a room as a round mark in its row\'s first lane, named by its opening', async() => {
        const page = await mount(guided([...ITEMS, ROOM_ITEM]));
        const mark = bar(page, 5);
        expect(mark.classList.contains('dim-cal__guideitem--room')).toBe(true);
        expect(mark.dataset.state).toBe('now');
        expect(mark.dataset.stuck).toBe('false');
        expect(mark.querySelector('.dim-cal__guideroomsince')).toBeNull();
        expect(mark.style.getPropertyValue('--dim-cal-guide-lane-at')).toBe('0');
        expect(mark.style.getPropertyValue('--dim-cal-guide-x')).toMatch(/^-?\d+(\.\d)?px$/);
        const opened = new Intl.DateTimeFormat('en', {hour: '2-digit', minute: '2-digit', timeZone: 'UTC'})
            .format(new Date((at(DAY, 9) + 1800) * 1000));
        // A room's mark names its opening, never the "Until" of a deadline (whenOf()).
        expect(mark.getAttribute('aria-label')).toContain(`Opens at ${opened}`);
        expect(mark.getAttribute('aria-label')).not.toContain('Until');
        // The control: the course's other items moved down a lane, and a row without rooms keeps its first.
        expect(bar(page, 2).style.getPropertyValue('--dim-cal-guide-lane-at')).not.toBe('0');
        expect(bar(page, 4).style.getPropertyValue('--dim-cal-guide-lane-at')).toBe('0');
        expect(page.querySelector('[data-row="course:11"]')?.contains(mark)).toBe(true);
        expect(page.querySelectorAll('.dim-cal__guideitem--room')).toHaveLength(1);
    });

    it('asks for a room\'s data once the focus rests on its mark, and only for a room', async() => {
        const page = await mount(guided([...ITEMS, ROOM_ITEM]));
        /**
         * The room service's calls so far.
         *
         * @returns {Array}
         */
        const asked = () => fetched.mock.calls.map(([call]) => call)
            .filter((call) => call.methodname === 'theme_dimensions_get_guide_room');
        // The control: resting on a bar asks for nothing.
        await act(async() => {
            fireEvent.focus(bar(page, 2));
            await new Promise((resolve) => setTimeout(resolve, 250));
        });
        expect(asked()).toHaveLength(0);
        await act(async() => {
            fireEvent.focus(bar(page, 5));
        });
        expect(asked()).toHaveLength(0);
        await waitFor(() => expect(asked()).toHaveLength(1));
        expect(asked()[0].args).toEqual({cmid: 42});
        // A focus that leaves before the delay asks nothing more; the answer is kept for the page's life.
        await act(async() => {
            fireEvent.blur(bar(page, 5));
            fireEvent.focus(bar(page, 5));
            await new Promise((resolve) => setTimeout(resolve, 250));
        });
        expect(asked()).toHaveLength(1);
    });

    it('opens a room\'s popover at once with a skeleton, then its data as text and a join', async() => {
        let release: (value: unknown) => void = () => undefined;
        fetched.mockImplementation(({methodname, args}: {methodname: string, args: {from: string, to: string}}) => {
            if (methodname === 'theme_dimensions_get_guide_room') {
                return new Promise((resolve) => {
                    release = resolve;
                });
            }
            return Promise.resolve(methodname === 'theme_dimensions_get_calendar_range' ? answer([], args.from, args.to) : {});
        });
        const page = await mount(guided([...ITEMS, ROOM_ITEM]));
        await act(async() => {
            fireEvent.click(bar(page, 5));
        });
        const popover = await waitFor(() => page.querySelector('[data-region="dim-cal-popover"]') as HTMLElement);
        const region = popover.querySelector('[data-region="dim-cal-poproom"]') as HTMLElement;
        expect(region.getAttribute('aria-busy')).toBe('true');
        expect(region.querySelector('[role="status"]')?.textContent).toBe(STRINGS.calendar_guideroomloading);
        expect(popover.querySelector('[data-action="dim-cal-joinroom"]')).toBeNull();
        await act(async() => {
            release(ROOM);
        });
        await waitFor(() => expect(
            popover.querySelector('[data-region="dim-cal-poproom"]')?.hasAttribute('aria-busy')
        ).toBe(false));
        const filled = popover.querySelector('[data-region="dim-cal-poproom"]') as HTMLElement;
        expect(filled.textContent).toContain('BigBlueButton');
        // A contact's name is text: its markup is never parsed.
        expect(filled.textContent).toContain('Ana <b>Bo</b> · Teacher');
        expect(filled.querySelector('b')).toBeNull();
        const join = popover.querySelector('[data-action="dim-cal-joinroom"]') as HTMLAnchorElement;
        expect(join.textContent).toBe(STRINGS.calendar_guideroomjoin);
        expect(join.getAttribute('href')).toBe(ROOM.url);
    });

    it('names the axis at its step and leaves the ticks between unnamed', async() => {
        const page = await mount(guided());
        const ticks = Array.from(page.querySelectorAll('.dim-cal__guidetick')) as HTMLElement[];
        const named = ticks.filter((tick) => tick.textContent !== '');
        expect(named.length).toBeGreaterThan(0);
        expect(named.every((tick) => !tick.classList.contains('dim-cal__guidetick--minor'))).toBe(true);
        expect(ticks.filter((tick) => tick.textContent === '')
            .every((tick) => tick.classList.contains('dim-cal__guidetick--minor'))).toBe(true);
    });

    it('draws a ruler under a pointer over the hours, to the minute, and none over the names or for a finger', async() => {
        const page = await mount(guided());
        const grid = page.querySelector('.dim-cal__guidegrid') as HTMLElement;
        const pill = page.querySelector('.dim-cal__guiderulerpill') as HTMLElement;
        const track = grid.querySelector('.dim-cal__guidetrack') as HTMLElement;
        const names = grid.querySelector('.dim-cal__guidelabel') as HTMLElement;
        const on = (): boolean => grid.classList.contains('dim-cal__guidegrid--ruler');
        /**
         * A pointer's move: jsdom has no PointerEvent, so a mouse event of its name, with its pointer type.
         *
         * @param {Element} target Where.
         * @param {string} type The pointer's type.
         * @returns {Promise}
         */
        const move = async(target: Element, type: string): Promise<void> => {
            const event = new MouseEvent('pointermove', {bubbles: true, clientX: 300 + 500});
            Object.defineProperty(event, 'pointerType', {value: type});
            await act(async() => {
                target.dispatchEvent(event);
                await new Promise((resolve) => requestAnimationFrame(resolve));
            });
        };
        // A finger draws none; the mouse at the same place then does. The grid's box is at 0 in jsdom: the hours start
        // after the 300px names.
        await move(track, 'touch');
        expect(on()).toBe(false);
        await move(track, 'mouse');
        await waitFor(() => expect(on()).toBe(true));
        const minutes = Math.round(Number(grid.style.getPropertyValue('--dim-cal-guide-ruler-at')) * 15);
        expect(minutes).toBeGreaterThan(0);
        expect(pill.textContent).toContain(`:${String(minutes % 60).padStart(2, '0')}`);
        // Over the names the ruler goes.
        await move(names, 'mouse');
        await waitFor(() => expect(on()).toBe(false));
    });

    it('asks nothing for a bar\'s popover', async() => {
        const page = await mount(guided([...ITEMS, ROOM_ITEM]));
        await act(async() => {
            fireEvent.click(bar(page, 2));
        });
        const popover = await waitFor(() => page.querySelector('[data-region="dim-cal-popover"]') as HTMLElement);
        expect(popover.querySelector('[data-region="dim-cal-poproom"]')).toBeNull();
        expect(fetched.mock.calls.some(([call]) => call.methodname === 'theme_dimensions_get_guide_room')).toBe(false);
    });
});

describe('the live status under a press', () => {
    /** The live service's requests not answered yet, in order. */
    let asks: Array<(name: string) => void> = [];

    /** The same requests, to be failed instead. */
    let fails: Array<() => void> = [];

    /**
     * Mount the Guide narrowed to a category, a room of it on now, the live service's answers held.
     *
     * @returns {Promise} The page.
     */
    const live = async(): Promise<HTMLElement> => {
        asks = [];
        fails = [];
        fetched.mockImplementation(({methodname, args}: {methodname: string, args: {from: string, to: string}}) => {
            if (methodname === 'theme_dimensions_get_guide_live') {
                return new Promise((resolve, reject) => {
                    fails.push(() => reject(new Error('No service')));
                    asks.push((name) => resolve({items: [], now: at(DAY, 10), unscheduled: [
                        {cmid: 50, courseid: 11, coursename: 'Fundamentos', name: name, url: 'https://example.com/r', since: at(DAY, 9)},
                    ]}));
                });
            }
            return Promise.resolve(methodname === 'theme_dimensions_get_calendar_range'
                ? {...answer([...ITEMS, ROOM_ITEM], args.from, args.to), courses: [course(11, 3, 'Fundamentos')]} : {});
        });
        const page = await mount(guided([...ITEMS, ROOM_ITEM], {state: {
            off: [], categoryid: 3, recursive: true, model: [], modality: [], city: '', actiononly: false, colour: 'key',
        }}));
        expect(asks).toHaveLength(1);
        return page;
    };

    /**
     * Let what is on its way land.
     *
     * @returns {Promise}
     */
    const land = (): Promise<void> => act(async() => {
        await new Promise((resolve) => setTimeout(resolve, 0));
    });

    /**
     * The rooms with no schedule the page draws.
     *
     * @param {object} page The page.
     * @returns {string}
     */
    const rooms = (page: HTMLElement): string =>
        [...page.querySelectorAll('[data-region="dim-cal-guideoff"]')].map((one) => one.textContent).join(' ');

    afterEach(() => {
        fireEvent.pointerCancel(document.body);
    });

    it('draws the state it held once the press is through, and never one of a category the reader has left', async() => {
        // Changes that must make it fail: a held state drawn whatever became of the filter it answers.
        const page = await live();
        const off = page.querySelector('[data-chip="category"] button') as HTMLElement;
        fireEvent.pointerDown(off);
        await act(async() => asks[0]('Old room'));
        await land();
        expect(rooms(page)).toBe('');
        await act(async() => {
            fireEvent.click(off);
        });
        await land();
        expect(page.querySelector('[data-chip="category"]')).toBeNull();
        expect(asks).toHaveLength(2);
        expect(rooms(page)).toBe('');
        // The control: the new category's answer, held by a press that changes nothing.
        fireEvent.pointerDown(document.body);
        await act(async() => asks[1]('New room'));
        await land();
        expect(rooms(page)).toBe('');
        fireEvent.click(document.body);
        await land();
        expect(rooms(page)).toContain('New room');
    });

    it('keeps the stale line of a held state though the category is left under the press', async() => {
        // Changes that must make it fail: a held stale state dropped with the set it was asked about, never told again.
        const page = await live();
        await act(async() => asks[0]('Old room'));
        await land();
        expect(rooms(page)).toContain('Old room');
        const stale = (): Element | null => page.querySelector('[data-region="dim-cal-guidestale"]');
        const later = jest.spyOn(Date, 'now').mockReturnValue(Date.now() + STALE_MS);
        const off = page.querySelector('[data-chip="category"] button') as HTMLElement;
        fireEvent.pointerDown(off);
        await act(async() => {
            document.dispatchEvent(new Event('visibilitychange'));
        });
        await land();
        expect(stale()).toBeNull();
        await act(async() => {
            fireEvent.click(off);
        });
        await land();
        expect(page.querySelector('[data-chip="category"]')).toBeNull();
        // The request out at the press fails, and so does the new category's.
        await act(async() => fails[1]());
        await land();
        expect(asks).toHaveLength(3);
        await act(async() => fails[2]());
        await land();
        later.mockRestore();
        expect(stale()).not.toBeNull();
        expect(rooms(page)).toBe('');
    });

    it('never draws a held state over one that came after it', async() => {
        // Changes that must make it fail: the state let go by the press's end told after a newer one that met no press.
        const page = await live();
        fireEvent.pointerDown(document.body);
        await act(async() => asks[0]('Old room'));
        await act(async() => {
            // The press ends, and before what it held is let go the page is seen again and answered.
            fireEvent.click(document.body);
            document.dispatchEvent(new Event('visibilitychange'));
            asks[1]('New room');
            for (let round = 0; round < 12; round++) {
                await Promise.resolve();
            }
        });
        await land();
        expect(rooms(page)).toContain('New room');
        expect(rooms(page)).not.toContain('Old room');
    });
});

describe('the added courses', () => {
    /**
     * The Guide's props with the answer's added courses.
     *
     * @param {object} added The added courses.
     * @param {object} more What differs.
     * @returns {object}
     */
    const holding = (
        added: {total: number, shown: number, cut: boolean},
        more: Partial<Props> = {},
        events: Item[] = ITEMS
    ): Props => {
        const given = guided(events, {guide: {offered: true, group: '', zoom: '', holder: true}, ...more});
        return {...given, answer: {...given.answer, added: added}};
    };

    /**
     * The range service's calls so far.
     *
     * @returns {Array}
     */
    const ranges = () => fetched.mock.calls.map(([call]) => call).filter((call) => call.methodname.endsWith('_range'));

    it('says nothing when the day was not cut', async() => {
        const page = await mount(holding({total: 3, shown: 3, cut: false}));
        expect(page.querySelector('[data-region="dim-cal-guidenote"]')).toBeNull();
        expect(page.querySelector('[data-action="dim-cal-guideloadall"]')).toBeNull();
    });

    it('says how many of how many and asks for everything on "Load all", once, the address unchanged', async() => {
        const page = await mount(holding({total: 240, shown: 100, cut: true}));
        const note = page.querySelector('[data-region="dim-cal-guidenote"]') as HTMLElement;
        expect(note.textContent).toContain('Showing 100 of 240 courses with events today.');
        const button = page.querySelector('[data-action="dim-cal-guideloadall"]') as HTMLButtonElement;
        expect(button.textContent).toBe(STRINGS.calendar_guideloadall);
        expect(button.className).toBe('btn btn-link dim-cal__guideloadall');
        const before = window.location.href;
        fetched.mockImplementation(({args}: {args: {from: string, to: string}}) => Promise.resolve(
            {...answer(ITEMS, args.from, args.to), added: {total: 240, shown: 240, cut: false}}
        ));
        await act(async() => {
            fireEvent.click(button);
        });
        await waitFor(() => expect(ranges()).toHaveLength(1));
        expect(ranges()[0].args).toMatchObject({from: DAY, to: DAY, guide: true, all: true});
        await waitFor(() => expect(page.querySelector('[data-region="dim-cal-guidenote"]')).toBeNull());
        expect(window.location.href).toBe(before);
    });

    it('offers no "Load all" past the cap, and after it the line stands alone', async() => {
        const page = await mount(holding({total: 1500, shown: 100, cut: true}));
        expect(page.querySelector('[data-region="dim-cal-guidenote"]')?.textContent).toContain('Showing 100 of 1,500');
        expect(page.querySelector('[data-action="dim-cal-guideloadall"]')).toBeNull();

        document.body.replaceChildren();
        fetched.mockImplementation(({args}: {args: {from: string, to: string}}) => Promise.resolve(
            {...answer(ITEMS, args.from, args.to), added: {total: 1000, shown: 1000, cut: true}}
        ));
        const again = await mount(holding({total: 1000, shown: 100, cut: true}));
        await act(async() => {
            fireEvent.click(again.querySelector('[data-action="dim-cal-guideloadall"]') as HTMLElement);
        });
        await waitFor(() => expect(again.querySelector('[data-region="dim-cal-guidenote"]')?.textContent)
            .toContain('Showing 1,000 of 1,000'));
        expect(again.querySelector('[data-action="dim-cal-guideloadall"]')).toBeNull();
    });

    it('asks the Guide\'s day as the Guide, and any other view as the viewer\'s own', async() => {
        const page = await mount(props([], {guide: {offered: true, group: '', zoom: '', holder: true}}));
        await act(async() => {
            fireEvent.click(page.querySelector('[data-action="dim-cal-view-guide"]') as HTMLElement);
        });
        await waitFor(() => expect(page.querySelector('[data-region="dim-cal-guide"]')).not.toBeNull());
        expect(ranges().at(-1)?.args).toMatchObject({from: DAY, to: DAY, guide: true, all: false});
        // A holder's default rows are by category, and the address leaves them out.
        expect(new URL(window.location.href).searchParams.has('group')).toBe(false);
        await act(async() => {
            fireEvent.click(page.querySelector('[data-action="dim-cal-view-month"]') as HTMLElement);
        });
        await waitFor(() => expect(page.querySelector('[data-region="dim-cal-guide"]')).toBeNull());
        expect(ranges().at(-1)?.args).not.toHaveProperty('guide');
        expect(ranges().at(-1)?.args).not.toHaveProperty('all');
    });

    it('holds a day that has only a category\'s own event, and draws it with no empty state', async() => {
        const only = item({
            id: 6, key: 'category', categoryid: 3, name: 'Reunião da categoria', timestart: at(DAY, 9), timeduration: 3600,
        });
        const page = await mount(holding({total: 0, shown: 0, cut: false}, {}, [only]));
        expect(page.querySelector('[data-region="dim-cal-guideempty"]')).toBeNull();
        expect(bar(page, 6)).not.toBeNull();
        // The control: a day with nothing says it is empty.
        document.body.replaceChildren();
        const none = await mount(holding({total: 0, shown: 0, cut: false}, {}, []));
        expect(none.querySelector('[data-region="dim-cal-guideempty"]')).not.toBeNull();
    });

    it('groups a holder\'s rows by category until the course rows are chosen, which the address then names', async() => {
        const page = await mount(holding({total: 1, shown: 1, cut: false}));
        const trigger = page.querySelector('[data-action="dim-cal-guidegroup"]') as HTMLElement;
        await act(async() => {
            fireEvent.click(trigger);
        });
        const items = [...page.querySelectorAll<HTMLElement>('[role="menuitemradio"]')];
        expect(items.map((one) => one.getAttribute('aria-checked'))).toEqual(['false', 'true']);
        await act(async() => {
            fireEvent.click(items[0]);
        });
        expect(new URL(window.location.href).searchParams.get('group')).toBe('course');
    });
});

describe('the lenses', () => {
    /** A holder's lenses: Ana hosts 1 and 2, named, which clash; 3 has two contacts; the site's 4 has no lens. */
    const LENSES: Lenses = {
        hosts: [{id: 7, name: 'Ana One'}, {id: 8, name: 'Bea Two'}],
        rooms: [],
        items: [
            {id: 1, hosts: [7], named: true, rooms: [], conflicts: [2]},
            {id: 2, hosts: [7], named: true, rooms: [], conflicts: [1]},
            {id: 3, hosts: [7, 8], named: false, rooms: [], conflicts: []},
        ],
    };

    /**
     * The Guide's props with a grouping, for a holder or not, with or without the lenses.
     *
     * @param {string} group The grouping in the props.
     * @param {boolean} holder Whether the reader holds the Guide's capability.
     * @param {boolean} lensed Whether the answer carries the lenses.
     * @returns {object}
     */
    const grouped = (group: string, holder: boolean, lensed: boolean): Props => {
        const given = guided(ITEMS, {guide: {offered: true, group: group, zoom: '', holder: holder}});
        return lensed ? {...given, answer: {...given.answer, lenses: LENSES}} : given;
    };

    /**
     * The groupings the menu offers.
     *
     * @param {object} page The page.
     * @returns {Promise} The groupings' data-group values.
     */
    const offered = async(page: HTMLElement): Promise<Array<string | undefined>> => {
        await act(async() => {
            fireEvent.click(page.querySelector('[data-action="dim-cal-guidegroup"]') as HTMLElement);
        });
        return [...page.querySelectorAll<HTMLElement>('[role="menuitemradio"]')].map((one) => one.dataset.group);
    };

    it('groups a holder\'s day by host: a row per host, the shared item marked, conflicts on both bars', async() => {
        const page = await mount(grouped('host', true, true));
        const rows = [...page.querySelectorAll<HTMLElement>('[data-region="dim-cal-guiderow"]')].map((one) => one.dataset.row);
        expect(rows).toEqual(['host:7', 'host:8', 'nohost']);
        expect(page.querySelector('.dim-cal__guidetriggervalue')?.textContent).toBe(STRINGS.calendar_guidegrouphost);
        [1, 2].forEach((id) => {
            expect(bar(page, id).classList.contains('dim-cal__guideitem--conflict')).toBe(true);
            expect(bar(page, id).querySelector('.dim-cal__guideconflictmark')).not.toBeNull();
            expect(bar(page, id).getAttribute('aria-label')).toContain(STRINGS.calendar_guideconflicts_one);
        });
        expect(bar(page, 4).classList.contains('dim-cal__guideitem--conflict')).toBe(false);
        const shared = page.querySelector('[data-row="host:8"] .dim-cal__guideitem[data-id="3"]') as HTMLElement;
        expect(shared.querySelector('.dim-cal__guidesharedmark')).not.toBeNull();
        expect(shared.getAttribute('aria-label')).toContain(STRINGS.calendar_guideshared_one);
        expect(page.querySelector('[data-row="host:7"] .dim-cal__guiderowmeta')?.textContent)
            .toContain('2 conflicts');
        expect(page.querySelector('[data-region="dim-cal-guidelegend"]')?.textContent)
            .toContain(STRINGS.calendar_guidelegendconflict);
        expect(await offered(page)).toEqual(['course', 'category', 'host', 'room']);
    });

    it('lists the clashing sessions in the popover, with what they share', async() => {
        const page = await mount(grouped('', true, true));
        await act(async() => {
            fireEvent.click(bar(page, 1));
        });
        const clashes = await waitFor(() => page.querySelector('[data-region="dim-cal-clashes"]') as HTMLElement);
        expect(clashes.textContent).toContain(STRINGS.calendar_guideclashes);
        expect(clashes.textContent).toContain('Aula ao vivo: same host, Ana One');
    });

    it('reads a non-holder\'s group=host as the course rows, with no lens drawn', async() => {
        const page = await mount(grouped('host', false, false));
        expect(page.querySelector('.dim-cal__guidetriggervalue')?.textContent).toBe(STRINGS.calendar_guidegroupcourse);
        expect(page.querySelector('[data-row="nohost"]')).toBeNull();
        expect(page.querySelector('.dim-cal__guideitem--conflict')).toBeNull();
        expect(await offered(page)).toEqual(['course', 'category']);
    });

    it('draws a holder\'s default over an answer without lenses', async() => {
        const page = await mount(grouped('host', true, false));
        expect(page.querySelector('.dim-cal__guidetriggervalue')?.textContent).toBe(STRINGS.calendar_guidegroupcategory);
        expect(page.querySelector('[data-row="host:7"]')).toBeNull();
        expect(await offered(page)).toEqual(['course', 'category']);
    });

    it('folds "No room" at first by room, and opens it on a press', async() => {
        const lenses: Lenses = {...LENSES, rooms: [{key: 'place-abc', label: 'Lab 4', kind: 'place'}], items: [
            {id: 2, hosts: [], named: false, rooms: ['place-abc'], conflicts: []},
        ]};
        const given = grouped('room', true, false);
        const page = await mount({...given, answer: {...given.answer, lenses: lenses}});
        expect(page.querySelector('[data-row="room:place-abc"] .dim-cal__guiderowname')?.textContent).toBe('Lab 4');
        expect(page.querySelector('[data-row="room:place-abc"] .dim-cal__guiderowmeta')?.textContent)
            .toContain(STRINGS.calendar_guideroomkindplace);
        expect(bar(page, 1)).toBeNull();
        const fold = page.querySelector('[data-action="dim-cal-guidefold"]') as HTMLElement;
        expect(fold.getAttribute('aria-expanded')).toBe('false');
        await act(async() => {
            fireEvent.click(fold);
        });
        expect(fold.getAttribute('aria-expanded')).toBe('true');
        expect(bar(page, 1)).not.toBeNull();
    });
});
