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
 * Tests for the class report's React view, by what it asks the server and what it draws.
 *
 * The view is rendered inside a shell like competency_classreport_view.mustache's (its root region around the
 * mount); the three services and core's filter services are core/ajax's fetchOne, mocked, each request a promise the
 * test settles when it chooses, so the order of the answers is the test's.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {act, fireEvent, render, waitFor} from '@testing-library/react';
import {fetchOne} from '@moodle/lms/core/ajax';
import ClassReportView, {RATED, ROOT, preferenceOf} from '../../src/classreport/ClassReportView';
import {NONE, percent, tiles} from '../../src/classreport/Band';
import {downloadHref} from '../../src/classreport/Bar';
import type {Column, CompetencyFigures, Filter, RowsAnswer, SummaryAnswer, ViewProps} from '../../src/classreport/types';
import {assets} from './barpage';

jest.mock('@moodle/lms/core/ajax', () => ({fetchOne: jest.fn()}));

const fetched = fetchOne as jest.Mock;

/** The strings, each its own name, so an assertion reads which string was drawn; a few carry placeholders. */
const LABELS: Record<string, string> = new Proxy({
    columnlimit: 'At most {$a} competencies.',
    of: '{$a->part} of {$a->whole}',
    showall: 'Show all {$a}',
    percent: '{$a}%',
    range: '{$a->from}-{$a->to} of {$a->total}',
    resize: 'Resize {$a}',
}, {get: (target: Record<string, string>, name: string) => target[name] ?? name});

/** The props the shell writes. */
const PROPS: ViewProps = {
    courseid: 7,
    moduleid: 0,
    groupid: 0,
    reportid: 33,
    perpage: 30,
    perpages: [30, 50, 100],
    searchmin: 2,
    maxcolumns: 30,
    tableurl: 'https://example.com/report/competency/index.php?id=7&view=table',
    downloadurl: 'https://example.com/reportbuilder/download.php?id=33',
    formats: [{value: 'csv', label: 'CSV'}],
    assets,
    labels: LABELS,
};

/**
 * The catalogue: the learner, then competencies 1 to n, the first `active` of them shown.
 *
 * @param {number} n How many competencies.
 * @param {number} active How many are shown.
 * @returns {Array} The columns.
 */
const catalogue = (n: number, active: number): Column[] => [
    {key: 'learner', title: 'Full name', sortable: true, "default": true, active: true, fixed: true},
    ...Array.from({length: n}, (_, i) => ({
        key: `comp:${i + 1}`,
        title: `Competency ${i + 1}`,
        sortable: true,
        "default": i < 30,
        active: i < active,
        fixed: false,
    })),
];

/** A rating filter on competency 1. */
const FILTER: Filter = {
    name: 'coursecompetency:rating1',
    title: 'Rating in Competency 1',
    type: 'rating',
    facet: 'choice',
    options: [{value: '1', label: 'Good', count: 1}, {value: '0', label: 'Not rated', count: 1}],
    applied: false,
    values: '{}',
};

/**
 * A rows answer.
 *
 * @param {Array} names The learners' names, one row each.
 * @param {object} more Fields to replace.
 * @returns {object} The answer.
 */
const rowsAnswer = (names: string[], more: Partial<RowsAnswer> = {}): RowsAnswer => ({
    courseid: 7,
    moduleid: 0,
    groupid: 0,
    search: '',
    nogroup: false,
    sort: '',
    direction: '',
    page: 0,
    perpage: 30,
    total: names.length,
    competencies: 2,
    columns: catalogue(2, 2),
    chosen: ['comp:1', 'comp:2'],
    modules: [],
    groups: [],
    rows: names.map((name, i) => ({
        userid: i + 1,
        url: `https://example.com/report/competency/index.php?id=7&user=${i + 1}`,
        ratings: [{key: 'comp:1', competencyid: 1, grade: null, proficient: false}],
        cells: [
            {key: 'learner', html: `<a href="#">${name}</a>`},
            {key: 'comp:1', html: '<a class="dim-comp-classreport__cell" href="#">Not rated</a>'},
            {key: 'comp:2', html: 'Good'},
        ],
    })),
    counted: true,
    filters: [FILTER],
    preference: {usedefault: true, columns: [], widths: []},
    ...more,
});

/**
 * A summary answer.
 *
 * @param {object} more Fields to replace.
 * @returns {object} The answer.
 */
const summaryAnswer = (more: Partial<SummaryAnswer> = {}): SummaryAnswer => ({
    courseid: 7,
    moduleid: 0,
    groupid: 0,
    search: '',
    nogroup: false,
    learners: 2,
    cells: 4,
    rated: 1,
    proficient: 1,
    unrated: 1,
    competencies: [
        {key: 'comp:1', competencyid: 1, title: 'Competency 1', areakey: 'f1', area: 'Cookery', proficient: 1, notproficient: 0, notrated: 1},
        {key: 'comp:2', competencyid: 2, title: 'Competency 2', areakey: 'f1', area: 'Cookery', proficient: 0, notproficient: 0, notrated: 2},
    ],
    ...more,
});

type Request = {methodname: string, args: Record<string, unknown>, resolve: (value: unknown) => void,
    reject: (error: unknown) => void};

/** Every request made, in order, each settled by the test. */
let requests: Request[] = [];

beforeEach(() => {
    document.documentElement.lang = 'en';
    requests = [];
    fetched.mockReset();
    fetched.mockImplementation(({methodname, args}: {methodname: string, args: Record<string, unknown>}) =>
        new Promise((resolve, reject) => {
            requests.push({methodname, args, resolve, reject});
        }));
    try {
        window.localStorage.clear();
    } catch {
        // Nothing to clear.
    }
});

afterEach(() => {
    document.body.replaceChildren();
});

/**
 * The requests to one service that are still to be answered or were made, in order.
 *
 * @param {string} methodname The service.
 * @returns {Array} The requests.
 */
const to = (methodname: string): Request[] => requests.filter((request) => request.methodname === methodname);

const ROWS = 'theme_dimensions_class_report_rows';
const SUMMARY = 'theme_dimensions_class_report_summary';
const PREFERENCE = 'theme_dimensions_set_class_report_preference';

/**
 * Answer a request and let the view draw it.
 *
 * @param {object} request The request.
 * @param {*} value The answer.
 * @returns {Promise} Settled once drawn.
 */
const answer = async(request: Request, value: unknown): Promise<void> => {
    await act(async() => {
        request.resolve(value);
    });
};

/**
 * Render the view inside the shell's root, and answer its first two requests.
 *
 * @param {object} rows The first rows answer, or null to leave it pending.
 * @param {object} summary The first summary answer, or null to leave it pending.
 * @param {object} props What the page writes into the props other than PROPS.
 * @returns {Promise} The shell's root.
 */
const mount = async(rows: RowsAnswer | null, summary: SummaryAnswer | null,
        props: Partial<ViewProps> = {}): Promise<HTMLElement> => {
    const shell = document.createElement('div');
    shell.dataset.region = 'dim-comp-classreport';
    const node = document.createElement('div');
    shell.append(node);
    document.body.append(shell);
    const start = requests.length;
    await act(async() => {
        render(<ClassReportView {...PROPS} {...props} />, {container: node});
    });
    const own = requests.slice(start);
    if (rows !== null) {
        await answer(own.find((request) => request.methodname === ROWS) as Request, rows);
    }
    if (summary !== null) {
        await answer(own.find((request) => request.methodname === SUMMARY) as Request, summary);
    }
    return shell;
};

/**
 * The learners' names the rows region shows, in order.
 *
 * @param {HTMLElement} shell The shell.
 * @returns {Array} The names.
 */
const names = (shell: HTMLElement): string[] => {
    const cells = shell.querySelectorAll('[data-region="dim-comp-rview-rows"] tbody th');
    return Array.from(cells).map((cell) => (cell.textContent || '').trim());
};

const FILTERS = 'core_reportbuilder_set_filters';

/** Two rating filters, neither in force. */
const TWO: Filter[] = [FILTER, {...FILTER, name: 'coursecompetency:rating2', title: 'Rating in Competency 2'}];

/**
 * A filter as the server answers it once set.
 *
 * @param {object} filter The filter.
 * @param {string} value The option.
 * @returns {object} The filter in force.
 */
const chosen = (filter: Filter, value: string): Filter => ({...filter, applied: true,
    values: JSON.stringify({[`${filter.name}_operator`]: 1, [`${filter.name}_value`]: value})});

/**
 * Press an option of one of the panel's facets.
 *
 * @param {HTMLElement} shell The shell.
 * @param {number} facet Which facet, in order.
 * @param {string} option How the option's text starts.
 * @returns {void}
 */
const press = (shell: HTMLElement, facet: number, option: string): void => {
    const radios = Array.from(shell.querySelectorAll('[role="radiogroup"]')[facet].querySelectorAll('[role="radio"]'));
    fireEvent.click(radios.find((radio) => (radio.textContent || '').startsWith(option)) as HTMLElement);
};

/**
 * How many filters in force the bar shows as chips.
 *
 * @param {HTMLElement} shell The shell.
 * @returns {number} The chips.
 */
const chips = (shell: HTMLElement): number =>
    shell.querySelectorAll('[data-region="theme-dimensions-kit-chips"] [aria-label^="Remove filter"]').length;

/**
 * A report whose first filter, "Good", could not be written.
 *
 * @returns {Promise} The shell and its rows' region, which says so.
 */
const failedFilter = async(): Promise<{shell: HTMLElement, region: HTMLElement}> => {
    const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
    press(shell, 0, 'Good');
    await act(async() => {
        to(FILTERS)[0].reject(new Error('down'));
    });
    const region = shell.querySelector('[data-region="dim-comp-rview-rows"]') as HTMLElement;
    await waitFor(() => expect(region.querySelector('[role="alert"]')).not.toBeNull());
    return {shell, region};
};

/**
 * A competency's box in the Columns menu.
 *
 * @param {HTMLElement} shell The shell.
 * @param {number} n Which competency.
 * @returns {HTMLElement} The box.
 */
const columnBox = (shell: HTMLElement, n: number): HTMLElement => Array.from(shell.querySelectorAll<HTMLElement>(
    '[role="menuitemcheckbox"]')).find((item) => item.textContent === `Competency ${n}`) as HTMLElement;

/**
 * Press the learner column's heading.
 *
 * @param {HTMLElement} shell The shell.
 * @returns {void}
 */
const sortByLearner = (shell: HTMLElement): void => {
    fireEvent.click(shell.querySelector('thead th[data-column="learner"] button') as HTMLElement);
};

describe('the class report view', () => {
    it('asks for the rows and the band in two requests, each naming the page\'s group, never -1', async() => {
        const shell = await mount(rowsAnswer(['Ana', 'Bia']), summaryAnswer(), {groupid: 12});
        expect(to(ROWS)).toHaveLength(1);
        expect(to(SUMMARY)).toHaveLength(1);
        expect(to(ROWS)[0].args).toMatchObject({courseid: 7, moduleid: 0, groupid: 12, page: 0, perpage: 30});
        expect(to(SUMMARY)[0].args).toEqual({courseid: 7, moduleid: 0, groupid: 12, search: ''});
        expect(fetched.mock.calls.every(([request]) => request.args.groupid !== -1)).toBe(true);
        expect(names(shell)).toEqual(['Ana', 'Bia']);
        expect(shell.querySelector('[data-region="theme-dimensions-kit-total"]')?.textContent).toBe('2 things');
    });

    /**
     * Whether the bar's search is open.
     *
     * @param {HTMLElement} shell The shell.
     * @returns {boolean}
     */
    const isopen = (shell: HTMLElement): boolean => shell.querySelector('input[type="search"]') !== null;

    /**
     * Open the empty search, then press a control and let go, its click still to come.
     *
     * @param {HTMLElement} shell The shell.
     * @param {HTMLElement} control The control.
     * @returns {void}
     */
    const leaveFor = (shell: HTMLElement, control: HTMLElement): void => {
        fireEvent.click(shell.querySelector('button[aria-label="search"]') as HTMLElement);
        expect(document.activeElement).toBe(shell.querySelector('input[type="search"]'));
        fireEvent.pointerDown(control);
        fireEvent.mouseDown(control);
        act(() => control.focus());
        fireEvent.pointerUp(control);
    };

    it('keeps the bar under a press that leaves an empty search until its click, which opens the layer', async() => {
        // Changes that must make it fail: the blur folding the field at once; the bar following no press.
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        const columns = shell.querySelector('button[aria-label="columns"]') as HTMLElement;
        leaveFor(shell, columns);
        expect(isopen(shell)).toBe(true);
        fireEvent.click(columns);
        expect(isopen(shell)).toBe(false);
        expect(columns.getAttribute('aria-expanded')).toBe('true');
    });

    it('releases the filter of a chip pressed while the fold waits', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: [chosen(FILTER, '1')]}), summaryAnswer());
        const chip = shell.querySelector('[aria-label^="Remove filter"]') as HTMLElement;
        leaveFor(shell, chip);
        expect(isopen(shell)).toBe(true);
        expect(shell.querySelector('[aria-label^="Remove filter"]')).toBe(chip);
        fireEvent.click(chip);
        expect(isopen(shell)).toBe(false);
        expect(chips(shell)).toBe(0);
        expect(to(FILTERS)).toHaveLength(1);
    });

    it('keeps the search open when the reader is back in it before the fold runs, and folds it at once on Tab', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        const columns = shell.querySelector('button[aria-label="columns"]') as HTMLElement;
        const field = (): HTMLElement => shell.querySelector('input[type="search"]') as HTMLElement;
        jest.useFakeTimers();
        try {
            leaveFor(shell, columns);
            act(() => field().focus());
            act(() => {
                jest.advanceTimersByTime(400);
            });
            expect(isopen(shell)).toBe(true);
        } finally {
            jest.useRealTimers();
        }
        fireEvent.keyDown(field(), {key: 'Tab'});
        act(() => columns.focus());
        expect(isopen(shell)).toBe(false);
    });

    /**
     * Type in the bar's search and let its quiet pass, or not.
     *
     * @param {HTMLElement} shell The shell.
     * @param {string} text The text.
     * @param {number} quiet How long the clock moves.
     * @returns {void}
     */
    const type = (shell: HTMLElement, text: string, quiet: number): void => {
        fireEvent.change(shell.querySelector('input[type="search"]') as HTMLElement, {target: {value: text}});
        act(() => {
            jest.advanceTimersByTime(quiet);
        });
    };

    const clearAll = (shell: HTMLElement): void =>
        fireEvent.click(shell.querySelector('.theme-dimensions-kit-clearall') as HTMLElement);

    it('reads the list without the search "Clear all" cleared, even when the write of the filters fails', async() => {
        const inforce = [chosen(FILTER, '1')];
        const shell = await mount(rowsAnswer(['Ana'], {filters: inforce}), summaryAnswer());
        jest.useFakeTimers();
        try {
            fireEvent.click(shell.querySelector('button[aria-label="search"]') as HTMLElement);
            type(shell, 'Ana', 300);
            await answer(to(ROWS)[1], rowsAnswer(['Ana'], {search: 'Ana', filters: inforce}));
            await answer(to(SUMMARY)[1], summaryAnswer({search: 'Ana'}));
            fireEvent.keyDown(shell.querySelector('input[type="search"]') as HTMLElement, {key: 'Escape'});
            clearAll(shell);
            const reset = requests[requests.length - 1];
            expect(reset.methodname).toBe('core_reportbuilder_filters_reset');
            await act(async() => {
                reset.reject(new Error('down'));
            });
            expect(to(ROWS)).toHaveLength(3);
            expect(to(ROWS)[2].args).toMatchObject({search: '', page: 0});
            expect(to(SUMMARY)[2].args).toMatchObject({search: ''});
        } finally {
            jest.useRealTimers();
        }
    });

    it('never sends a text still waiting for its quiet once "Clear all" has cleared it', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: [chosen(FILTER, '1')]}), summaryAnswer());
        jest.useFakeTimers();
        try {
            fireEvent.click(shell.querySelector('button[aria-label="search"]') as HTMLElement);
            type(shell, 'Ana', 100);
            fireEvent.keyDown(shell.querySelector('input[type="search"]') as HTMLElement, {key: 'Escape'});
            clearAll(shell);
            act(() => {
                jest.advanceTimersByTime(1000);
            });
            expect(to(ROWS).map((request) => request.args.search)).toEqual(['']);
            await act(async() => {
                requests[requests.length - 1].resolve(true);
            });
            expect(to(ROWS).map((request) => request.args.search)).toEqual(['', '']);
        } finally {
            jest.useRealTimers();
        }
    });

    it('holds the rows that answer under a press until its click is through', async() => {
        const shell = await mount(rowsAnswer(['Ana', 'Bia']), summaryAnswer());
        fireEvent.click(shell.querySelector('thead th[data-column="learner"] button') as HTMLElement);
        const link = shell.querySelector('[data-region="dim-comp-rview-rows"] tbody th a') as HTMLElement;
        fireEvent.pointerDown(link);
        await answer(to(ROWS)[1], rowsAnswer(['Caio'], {sort: 'learner', direction: 'asc'}));
        // Changes that must make it fail: the rows replaced under the press.
        expect(names(shell)).toEqual(['Ana', 'Bia']);
        fireEvent.pointerUp(link);
        fireEvent.click(link);
        expect(names(shell)).toEqual(['Ana', 'Bia']);
        await waitFor(() => expect(names(shell)).toEqual(['Caio']));
    });

    /**
     * What stands in the way of a press: the lines that say something failed.
     *
     * @param {HTMLElement} shell The shell.
     * @returns {number} How many.
     */
    const alerts = (shell: HTMLElement): number => shell.querySelectorAll('[role="alert"]').length;

    it.each([
        ['the rows', ROWS, 1],
        ['the figures', SUMMARY, 1],
    ])('says that %s failed only once a press on a row is through', async(what, method, at) => {
        // Changes that must make it fail: the line, which moves the rows, put in under the press.
        const shell = await mount(rowsAnswer(['Ana', 'Bia'], {filters: TWO}), summaryAnswer());
        fireEvent(shell, new CustomEvent(RATED));
        await waitFor(() => expect(to(method)).toHaveLength(2));
        const link = shell.querySelector('[data-region="dim-comp-rview-rows"] tbody th a') as HTMLElement;
        fireEvent.pointerDown(link);
        await act(async() => {
            to(method)[at].reject(new Error('down'));
        });
        expect(alerts(shell)).toBe(0);
        fireEvent.pointerUp(link);
        fireEvent.click(link);
        expect(alerts(shell)).toBe(0);
        await waitFor(() => expect(alerts(shell)).toBe(1));
    });

    it('says that a choice could not be stored only once a press on a row, whose link stays, is through', async() => {
        const shell = await mount(rowsAnswer(['Ana', 'Bia'], {filters: TWO}), summaryAnswer());
        press(shell, 0, 'Good');
        const link = shell.querySelector('[data-region="dim-comp-rview-rows"] tbody th a') as HTMLElement;
        fireEvent.pointerDown(link);
        await act(async() => {
            to(FILTERS)[0].reject(new Error('down'));
        });
        expect(alerts(shell)).toBe(0);
        // The link is the very one pressed: the view drew itself again meanwhile, and no cell's content changed.
        expect(link.isConnected).toBe(true);
        fireEvent.click(link);
        await waitFor(() => expect(alerts(shell)).toBe(1));
    });

    it('sends a failed column choice again with the next filter, before it, and one good answer clears the error', async() => {
        // Changes that must make it fail: the filter written alone, the columns left for the retry.
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        fireEvent.click(shell.querySelector('button[aria-label="columns"]') as HTMLElement);
        fireEvent.click(columnBox(shell, 2));
        await act(async() => {
            to(PREFERENCE)[0].reject(new Error('down'));
        });
        await waitFor(() => expect(alerts(shell)).toBe(1));
        press(shell, 0, 'Good');
        expect(to(PREFERENCE)).toHaveLength(2);
        expect(to(PREFERENCE)[1].args).toEqual(to(PREFERENCE)[0].args);
        expect(to(FILTERS)).toHaveLength(0);
        await answer(to(PREFERENCE)[1], {usedefault: false, columns: ['comp:1'], widths: []});
        await waitFor(() => expect(to(FILTERS)).toHaveLength(1));
        await answer(to(FILTERS)[0], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        await answer(to(ROWS)[1], rowsAnswer(['Bia'], {filters: [chosen(TWO[0], '1'), TWO[1]]}));
        expect(names(shell)).toEqual(['Bia']);
        expect(alerts(shell)).toBe(0);
        expect(to(PREFERENCE)).toHaveLength(2);
        expect(to(FILTERS)).toHaveLength(1);
    });

    it('paints only the newest answer of the rows', async() => {
        const shell = await mount(rowsAnswer(['Ana', 'Bia']), summaryAnswer());
        const sort = shell.querySelector('thead th[data-column="learner"] button') as HTMLButtonElement;
        fireEvent.click(sort);
        fireEvent.click(sort);
        const [, older, newer] = to(ROWS);
        expect(newer.args).toMatchObject({sort: 'learner'});
        // The newer answers first, then the older arrives late and is dropped.
        await answer(newer, rowsAnswer(['Bia', 'Ana'], {sort: 'learner', direction: 'desc'}));
        await answer(older, rowsAnswer(['Ana', 'Bia'], {sort: 'learner', direction: 'asc'}));
        expect(names(shell)).toEqual(['Bia', 'Ana']);
        expect(shell.querySelector('thead th[data-column="learner"]')?.getAttribute('aria-sort')).toBe('descending');
    });

    it('writes a column change, then reads the rows and the band again, and not before the write lands', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        fireEvent.click(shell.querySelector('button[aria-label="columns"]') as HTMLElement);
        const box = columnBox(shell, 2);
        expect(box.getAttribute('aria-checked')).toBe('true');
        fireEvent.click(box);
        expect(to(PREFERENCE)).toHaveLength(1);
        expect(to(PREFERENCE)[0].args).toEqual({courseid: 7, usedefault: false, columns: ['comp:1'], widths: []});
        // The menu answers at once; nothing is read while the write is in flight.
        expect(box.getAttribute('aria-checked')).toBe('false');
        expect(to(ROWS)).toHaveLength(1);
        expect(to(SUMMARY)).toHaveLength(1);
        await answer(to(PREFERENCE)[0], {usedefault: false, columns: ['comp:1'], widths: []});
        expect(to(ROWS)).toHaveLength(2);
        expect(to(SUMMARY)).toHaveLength(2);
        expect(to(ROWS)[1].args).toMatchObject({groupid: 0, page: 0});
    });

    it('offers no more than the limit of competency columns and says why', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {columns: catalogue(31, 30), competencies: 31}), summaryAnswer());
        fireEvent.click(shell.querySelector('button[aria-label="columns"]') as HTMLElement);
        const [extra, shown] = [columnBox(shell, 31), columnBox(shell, 5)];
        expect(extra).toHaveAttribute('aria-disabled', 'true');
        expect(shown).not.toHaveAttribute('aria-disabled');
        expect(extra).toHaveAccessibleDescription('At most 30 competencies.');
        fireEvent.click(extra);
        expect(to(PREFERENCE)).toHaveLength(0);
        // The control: one hidden makes room, and the unchecked one may be checked again.
        fireEvent.click(shown);
        expect(to(PREFERENCE)).toHaveLength(1);
        expect(extra).not.toHaveAttribute('aria-disabled');
        expect(extra).not.toHaveAttribute('aria-describedby');
    });

    it('keeps the last competency column', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {columns: catalogue(2, 1)}), summaryAnswer());
        fireEvent.click(shell.querySelector('button[aria-label="columns"]') as HTMLElement);
        const last = columnBox(shell, 1);
        expect(last.getAttribute('aria-disabled')).toBe('true');
        fireEvent.click(last);
        expect(to(PREFERENCE)).toHaveLength(0);
    });

    it('draws a figure with no value as a dash', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer({cells: 0, rated: 0, proficient: 0, unrated: 2,
            competencies: []}));
        const band = shell.querySelector('[data-region="dim-comp-rview-band"]') as HTMLElement;
        const value = (name: string): string =>
            band.querySelector(`[data-tile="${name}"] .dim-comp-rview-tile-value`)?.textContent ?? '';
        expect(value('rated')).toBe(NONE);
        expect(value('proficient')).toBe(NONE);
        expect(value('unrated')).toBe(NONE);
        expect(band.textContent).toContain('nocompetencies');
    });

    it('draws a competency over no learner with a dash and no meter, and the others with theirs', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer({learners: 0, cells: 0}));
        const band = shell.querySelector('[data-region="dim-comp-rview-band"]') as HTMLElement;
        expect(band.querySelectorAll('.dim-comp-rview-meter-track')).toHaveLength(0);
        expect(band.querySelector('[data-competency="1"]')?.textContent).toBe(`Competency 1${NONE}`);

        const other = await mount(rowsAnswer(['Ana']), summaryAnswer());
        expect(other.querySelector('[data-competency="1"]')?.textContent).toBe('Competency 150%');
        const fill = other.querySelector<HTMLElement>('[data-competency="1"] .dim-comp-rview-meter-fill');
        expect(fill?.style.width).toBe('50%');
    });

    it('says why there is no row: none at all, or none under the criteria in force', async() => {
        const shell = await mount(rowsAnswer([]), summaryAnswer());
        expect(shell.querySelector('.dim-comp-rview-empty-title')?.textContent).toBe('empty');

        const filtered = await mount(rowsAnswer([], {filters: [{...FILTER, applied: true,
            values: '{"coursecompetency:rating1_operator":1,"coursecompetency:rating1_value":"1"}'}]}), summaryAnswer());
        expect(filtered.querySelector('.dim-comp-rview-empty-title')?.textContent).toBe('nomatch');
        expect(filtered.querySelector('.dim-comp-rview-empty-text')?.textContent).toBe('nomatchhelp');
    });

    it('says the rows failed with a retry that asks again', async() => {
        const shell = await mount(null, summaryAnswer());
        await act(async() => {
            to(ROWS)[0].reject(new Error('down'));
        });
        const region = shell.querySelector('[data-region="dim-comp-rview-rows"]') as HTMLElement;
        expect(region.textContent).toContain('loaderror');
        const retry = Array.from(region.querySelectorAll('button')).find((button) => button.textContent === 'retry');
        fireEvent.click(retry as HTMLElement);
        expect(to(ROWS)).toHaveLength(2);
        await answer(to(ROWS)[1], rowsAnswer(['Ana']));
        expect(names(shell)).toEqual(['Ana']);
        expect(region.textContent).not.toContain('loaderror');
    });

    it('reads the same page of rows and the band again when core\'s grading dialogue closes', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {total: 40}), summaryAnswer());
        fireEvent.click(Array.from(shell.querySelectorAll('.dim-comp-rview-pager button')).find((button) =>
            button.textContent === '2') as HTMLElement);
        await answer(to(ROWS)[1], rowsAnswer(['Zé'], {total: 40, page: 1}));
        expect(shell.matches(ROOT)).toBe(true);
        await act(async() => {
            shell.dispatchEvent(new CustomEvent(RATED, {bubbles: true, detail: {userid: 1, competencyid: 1, courseid: 7}}));
        });
        expect(to(ROWS)).toHaveLength(3);
        expect(to(ROWS)[2].args).toMatchObject({page: 1, groupid: 0, countfacets: true});
        expect(to(SUMMARY)).toHaveLength(2);
    });

    it('writes a facet as the whole set of stored values, with the report\'s parameters', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        fireEvent.click(shell.querySelector('button[aria-label="filters"]') as HTMLElement);
        fireEvent.click(Array.from(shell.querySelectorAll('[role="radio"]')).find((radio) =>
            (radio.textContent || '').startsWith('Good')) as HTMLElement);
        const write = to('core_reportbuilder_set_filters');
        expect(write).toHaveLength(1);
        expect(write[0].args).toEqual({
            reportid: 33,
            parameters: JSON.stringify({moduleid: 0, groupid: 0}),
            values: JSON.stringify({'coursecompetency:rating1_operator': 1, 'coursecompetency:rating1_value': '1'}),
        });
        expect(to(ROWS)).toHaveLength(1);
        await answer(write[0], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        expect(to(SUMMARY)).toHaveLength(2);
    });

    it('builds a second filter on the first one, whose write is still in flight', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        press(shell, 0, 'Good');
        press(shell, 1, 'Not rated');
        // The control: one write at a time, and both choices drawn before either is back.
        expect(to(FILTERS)).toHaveLength(1);
        expect(chips(shell)).toBe(2);
        await answer(to(FILTERS)[0], true);
        await waitFor(() => expect(to(FILTERS)).toHaveLength(2));
        expect(to(ROWS)).toHaveLength(1);
        expect(JSON.parse(to(FILTERS)[1].args.values as string)).toEqual({
            'coursecompetency:rating1_operator': 1, 'coursecompetency:rating1_value': '1',
            'coursecompetency:rating2_operator': 1, 'coursecompetency:rating2_value': '0',
        });
        await answer(to(FILTERS)[1], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        expect(to(SUMMARY)).toHaveLength(2);
    });

    it('drops a read asked before a choice, which would draw the filters without it', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        press(shell, 0, 'Good');
        await answer(to(FILTERS)[0], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        press(shell, 1, 'Not rated');
        await answer(to(ROWS)[1], rowsAnswer(['Stale'], {filters: [chosen(TWO[0], '1'), TWO[1]]}));
        expect(names(shell)).toEqual(['Ana']);
        expect(chips(shell)).toBe(2);
        await answer(to(FILTERS)[1], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(3));
        await answer(to(ROWS)[2], rowsAnswer(['Bia'], {filters: [chosen(TWO[0], '1'), chosen(TWO[1], '0')]}));
        expect(names(shell)).toEqual(['Bia']);
        expect(chips(shell)).toBe(2);
    });

    it('keeps the choice when its write fails, and the retry writes it again', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        press(shell, 0, 'Good');
        await act(async() => {
            to(FILTERS)[0].reject(new Error('down'));
        });
        const region = shell.querySelector('[data-region="dim-comp-rview-rows"]') as HTMLElement;
        await waitFor(() => expect(region.querySelector('[role="alert"]')?.textContent).toContain('saveerror'));
        expect(chips(shell)).toBe(1);
        expect(to(ROWS)).toHaveLength(1);
        fireEvent.click(region.querySelector('[role="alert"] button') as HTMLElement);
        expect(to(FILTERS)).toHaveLength(2);
        expect(to(FILTERS)[1].args).toEqual(to(FILTERS)[0].args);
        await answer(to(FILTERS)[1], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        await answer(to(ROWS)[1], rowsAnswer(['Bia'], {filters: [chosen(TWO[0], '1'), TWO[1]]}));
        expect(names(shell)).toEqual(['Bia']);
        expect(region.querySelector('[role="alert"]')).toBeNull();
    });

    it('sends a failed choice again before a sort is read, and one good answer clears the error everywhere', async() => {
        const {shell, region} = await failedFilter();
        sortByLearner(shell);
        expect(to(FILTERS)).toHaveLength(2);
        expect(to(FILTERS)[1].args).toEqual(to(FILTERS)[0].args);
        expect(to(ROWS)).toHaveLength(1);
        await answer(to(FILTERS)[1], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        expect(to(ROWS)[1].args).toMatchObject({sort: 'learner', page: 0});
        expect(to(SUMMARY)).toHaveLength(2);
        await answer(to(ROWS)[1], rowsAnswer(['Bia'], {filters: [chosen(TWO[0], '1'), TWO[1]]}));
        await answer(to(SUMMARY)[1], summaryAnswer());
        expect(chips(shell)).toBe(1);
        expect(region.querySelector('[role="alert"]')).toBeNull();
        expect(shell.querySelectorAll('[role="alert"]')).toHaveLength(0);
    });

    it('reads the sort all the same when the choice fails again, and keeps the choice and its retry', async() => {
        const {shell, region} = await failedFilter();
        sortByLearner(shell);
        await act(async() => {
            to(FILTERS)[1].reject(new Error('down'));
        });
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        await answer(to(ROWS)[1], rowsAnswer(['Bia', 'Ana'], {filters: TWO, sort: 'learner', direction: 'asc'}));
        await answer(to(SUMMARY)[1], summaryAnswer());
        expect(names(shell)).toEqual(['Bia', 'Ana']);
        expect(chips(shell)).toBe(1);
        expect(region.querySelector('[role="alert"] button')).not.toBeNull();
        expect(shell.querySelectorAll('[role="alert"]')).toHaveLength(1);
    });

    it('never reads from a retry while a write waits, nor sends an older write after a newer one', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        fireEvent(shell, new CustomEvent(RATED));
        await answer(to(ROWS)[1], rowsAnswer(['Ana'], {filters: TWO}));
        await act(async() => {
            to(SUMMARY)[1].reject(new Error('down'));
        });
        press(shell, 0, 'Good');
        await act(async() => {
            to(FILTERS)[0].reject(new Error('down'));
        });
        press(shell, 1, 'Not rated');
        expect(to(FILTERS)).toHaveLength(2);
        // The figures' own retry is still there while the newer write waits.
        fireEvent.click(shell.querySelector('[data-region="dim-comp-rview-band"] [role="alert"] button') as HTMLElement);
        expect(to(ROWS)).toHaveLength(2);
        expect(to(SUMMARY)).toHaveLength(2);
        await answer(to(FILTERS)[1], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(3));
        expect(to(FILTERS)).toHaveLength(2);
        expect(Object.keys(JSON.parse(to(FILTERS)[1].args.values as string))).toHaveLength(4);
    });

    it('reads a good filter though a column write failed, and repeats the columns with the widths of now', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        const region = shell.querySelector('[data-region="dim-comp-rview-rows"]') as HTMLElement;
        fireEvent.click(shell.querySelector('button[aria-label="columns"]') as HTMLElement);
        const box = (): HTMLElement => columnBox(shell, 2);
        fireEvent.click(box());
        press(shell, 0, 'Good');
        await act(async() => {
            to(PREFERENCE)[0].reject(new Error('down'));
        });
        await waitFor(() => expect(to(FILTERS)).toHaveLength(1));
        await answer(to(FILTERS)[0], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        await answer(to(ROWS)[1], rowsAnswer(['Bia'], {filters: [chosen(TWO[0], '1'), TWO[1]]}));
        expect(names(shell)).toEqual(['Bia']);
        // The column's own failure is still said, and its choice still shows.
        expect(region.querySelector('[role="alert"] button')).not.toBeNull();
        expect(box().getAttribute('aria-checked')).toBe('false');

        const handle = shell.querySelector('thead [role="separator"]') as HTMLElement;
        fireEvent.keyDown(handle, {key: 'ArrowRight'});
        fireEvent.blur(handle);
        await waitFor(() => expect(to(PREFERENCE)).toHaveLength(2));
        const saved = to(PREFERENCE)[1].args.widths;
        expect(saved).toHaveLength(1);
        await answer(to(PREFERENCE)[1], {usedefault: false, columns: ['comp:1'], widths: saved});
        fireEvent.click(region.querySelector('[role="alert"] button') as HTMLElement);
        await waitFor(() => expect(to(PREFERENCE)).toHaveLength(3));
        expect(to(PREFERENCE)[2].args).toMatchObject({columns: ['comp:1'], widths: saved});
        expect(to(FILTERS)).toHaveLength(1);
    });

    it('says a read failed after an empty answer, instead of the empty state', async() => {
        const shell = await mount(rowsAnswer([], {filters: TWO}), summaryAnswer());
        const region = shell.querySelector('[data-region="dim-comp-rview-rows"]') as HTMLElement;
        expect(region.querySelector('.dim-comp-rview-empty')).not.toBeNull();
        press(shell, 0, 'Good');
        await answer(to(FILTERS)[0], true);
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        await act(async() => {
            to(ROWS)[1].reject(new Error('down'));
        });
        expect(region.querySelector('[role="alert"] button')).not.toBeNull();
        expect(region.querySelector('.dim-comp-rview-empty')).toBeNull();
    });
});

describe('the class report drawn from what was asked', () => {
    /**
     * The learner column's heading.
     *
     * @param {HTMLElement} shell The shell.
     * @returns {string|null} The order it says.
     */
    const order = (shell: HTMLElement): string | null =>
        (shell.querySelector('thead th[data-column="learner"]') as HTMLElement).getAttribute('aria-sort');

    /**
     * Fail a request.
     *
     * @param {object} request The request.
     * @returns {Promise} Settled once said.
     */
    const fail = (request: Request): Promise<void> => act(async() => {
        request.reject(new Error('down'));
    });

    const region = (shell: HTMLElement, name: string): HTMLElement =>
        shell.querySelector(`[data-region="dim-comp-rview-${name}"]`) as HTMLElement;

    it('asks for the panel\'s counts again until an answer brings them', async() => {
        // Changes that must make it fail: a sort, a page or a page size dropping the read that counts, or read after it
        // failed, without asking for the counts itself.
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        fireEvent(shell, new CustomEvent(RATED));
        sortByLearner(shell);
        expect(to(ROWS)[2].args).toMatchObject({sort: 'learner', countfacets: true});
        await fail(to(ROWS)[2]);
        sortByLearner(shell);
        expect(to(ROWS)[3].args).toMatchObject({countfacets: true});
        await answer(to(ROWS)[3], rowsAnswer(['Ana'], {counted: true}));
        // The control: counted once, a sort alone asks for none.
        sortByLearner(shell);
        expect(to(ROWS)[4].args).toMatchObject({countfacets: false});
    });

    it('turns the sort round on a second press made before the first is answered, or after it failed', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        expect(order(shell)).toBe('none');
        sortByLearner(shell);
        expect(to(ROWS)[1].args).toMatchObject({sort: 'learner', dir: 'asc'});
        expect(order(shell)).toBe('ascending');
        sortByLearner(shell);
        expect(to(ROWS)[2].args).toMatchObject({sort: 'learner', dir: 'desc'});
        expect(order(shell)).toBe('descending');
        await fail(to(ROWS)[2]);
        sortByLearner(shell);
        expect(to(ROWS)[3].args).toMatchObject({sort: 'learner', dir: 'asc'});
    });

    it('holds the download back while the filters on show are not stored, its button in its place, and says why', async() => {
        // Changes that must make it fail: the stored filters\' download offered under chips that name others; the button taken
        // out, which moves the ones beside it.
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        const links = (): number => shell.querySelectorAll('a[href*="download=csv"]').length;
        const button = shell.querySelector('button[aria-label="download"]') as HTMLElement;
        expect(links()).toBe(1);
        press(shell, 0, 'Good');
        expect(links()).toBe(0);
        expect(button.isConnected).toBe(true);
        expect(button.getAttribute('aria-disabled')).toBe('true');
        fireEvent.click(button);
        expect(button.getAttribute('aria-expanded')).toBe('false');
        await fail(to(FILTERS)[0]);
        expect(links()).toBe(0);
        expect(region(shell, 'rows').querySelector('[role="alert"]')?.textContent).toContain('saveerror');
        fireEvent.click(region(shell, 'rows').querySelector('[role="alert"] button') as HTMLElement);
        await answer(to(FILTERS)[1], true);
        // The server holds the filter by now, so the download is right.
        expect(links()).toBe(1);
        expect(button.hasAttribute('aria-disabled')).toBe(false);
        // The control: a read that fails holds nothing back, and says so in its own words.
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        await fail(to(ROWS)[1]);
        expect(region(shell, 'rows').querySelector('[role="alert"]')?.textContent).toContain('loaderror');
        expect(links()).toBe(1);
    });

    it('holds the download back while the columns on show are not stored, through a failure, until they are', async() => {
        // Changes that must make it fail: the hold kept for the filters alone, so the file has columns the list does not show.
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        const links = (): number => shell.querySelectorAll('a[href*="download=csv"]').length;
        expect(links()).toBe(1);
        fireEvent.click(shell.querySelector('button[aria-label="columns"]') as HTMLElement);
        fireEvent.click(columnBox(shell, 2));
        expect(to(PREFERENCE)).toHaveLength(1);
        expect(links()).toBe(0);
        await fail(to(PREFERENCE)[0]);
        expect(links()).toBe(0);
        fireEvent.click(region(shell, 'rows').querySelector('[role="alert"] button') as HTMLElement);
        await answer(to(PREFERENCE)[1], {usedefault: false, columns: ['comp:1'], widths: []});
        // The server holds the choice by now, so the file has the columns on show.
        expect(links()).toBe(1);
    });

    it('keeps the download held for the columns when the filters land first, and gives it back with the last', async() => {
        // Changes that must make it fail: one kind's answer taken for both, the file offered with the other still unstored.
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        const links = (): number => shell.querySelectorAll('a[href*="download=csv"]').length;
        press(shell, 0, 'Good');
        fireEvent.click(shell.querySelector('button[aria-label="columns"]') as HTMLElement);
        fireEvent.click(columnBox(shell, 2));
        expect(links()).toBe(0);
        await answer(to(FILTERS)[0], true);
        expect(to(PREFERENCE)).toHaveLength(1);
        expect(links()).toBe(0);
        await answer(to(PREFERENCE)[0], {usedefault: false, columns: ['comp:1'], widths: []});
        expect(links()).toBe(1);
    });

    it('takes an error away as the next attempt starts, so a second one is announced, and never says "no match"', async() => {
        const shell = await mount(rowsAnswer([], {filters: TWO}), summaryAnswer());
        fireEvent(shell, new CustomEvent(RATED));
        await fail(to(ROWS)[1]);
        await fail(to(SUMMARY)[1]);
        const retries = Array.from(shell.querySelectorAll<HTMLElement>('[role="alert"] button'));
        expect(retries).toHaveLength(2);
        retries.forEach((button) => fireEvent.click(button));
        expect(shell.querySelectorAll('[role="alert"]')).toHaveLength(0);
        expect(shell.querySelector('.dim-comp-rview-empty')).toBeNull();
        await fail(to(ROWS)[2]);
        await fail(to(SUMMARY)[2]);
        expect(shell.querySelectorAll('[role="alert"]')).toHaveLength(2);
        // A choice that could not be stored, tried again.
        press(shell, 0, 'Good');
        expect(region(shell, 'rows').querySelector('[role="alert"]')).toBeNull();
        await fail(to(FILTERS)[0]);
        expect(region(shell, 'rows').querySelector('[role="alert"]')).not.toBeNull();
    });

    it('leaves the focus on the region whose retry goes', async() => {
        const shell = await mount(null, null);
        await fail(to(ROWS)[0]);
        await fail(to(SUMMARY)[0]);
        for (const name of ['rows', 'band']) {
            const button = region(shell, name).querySelector('[role="alert"] button') as HTMLElement;
            act(() => button.focus());
            fireEvent.click(button);
            expect(button.isConnected).toBe(false);
            expect(document.activeElement).toBe(region(shell, name));
        }
    });

    it('hands the focus of a chip that goes to the next one, then to the search, never to the page', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {filters: TWO}), summaryAnswer());
        const row = shell.querySelector('[data-region="theme-dimensions-kit-chips"]') as HTMLElement;
        const search = shell.querySelector('button[aria-label="search"]') as HTMLElement;
        const leave = (control: HTMLElement): void => {
            // A reader's press starts with the pointer: it ends what an earlier choice in the panel had left waiting.
            fireEvent.pointerDown(control);
            act(() => control.focus());
            fireEvent.click(control);
            expect(control.isConnected).toBe(false);
        };
        press(shell, 0, 'Good');
        press(shell, 1, 'Not rated');
        const [first, second] = Array.from(row.querySelectorAll<HTMLElement>('.theme-dimensions-kit-chip'));
        leave(first);
        expect(document.activeElement).toBe(second);
        leave(second);
        expect(document.activeElement).toBe(search);
        press(shell, 0, 'Good');
        press(shell, 1, 'Not rated');
        leave(row.querySelector('.theme-dimensions-kit-clearall') as HTMLElement);
        expect(document.activeElement).toBe(search);
    });
});

describe('the class report\'s pure parts', () => {
    it('builds a download with the format and the report\'s parameters, the search only when in force', () => {
        const url = new URL(downloadHref('https://example.com/reportbuilder/download.php?id=33', 'csv', 4, 12, 'Ana & Bia'));
        expect(url.searchParams.get('id')).toBe('33');
        expect(url.searchParams.get('download')).toBe('csv');
        expect(JSON.parse(url.searchParams.get('parameters') as string)).toEqual({moduleid: 4, groupid: 12, search: 'Ana & Bia'});
        const bare = new URL(downloadHref('https://example.com/reportbuilder/download.php?id=33', 'csv', 0, 0, ''));
        expect(JSON.parse(bare.searchParams.get('parameters') as string)).toEqual({moduleid: 0, groupid: 0});
    });

    it('keeps the default columns when only a width is written', () => {
        expect(preferenceOf(true, ['comp:1'], {learner: 300})).toEqual(
            {usedefault: false, columns: [], widths: [{key: 'learner', width: 300}]});
        expect(preferenceOf(false, ['comp:2'], {})).toEqual({usedefault: false, columns: ['comp:2'], widths: []});
    });

    it('takes no share of nothing', () => {
        expect(percent(1, 0)).toBeNull();
        expect(percent(1, 3)).toBe(33);
        expect(percent(5, 3)).toBe(100);
        const values = tiles(LABELS, summaryAnswer({cells: 0})).map((tile) => tile.value);
        expect(values).toEqual([NONE, NONE, '1']);
    });
});

/** What the report can be narrowed to. */
const NAMES = {modules: [{id: 5, name: 'Case study'}], groups: [{id: 12, name: 'Blue'}, {id: 13, name: 'Red'}]};

/**
 * Press a button or a link by its text or its label.
 *
 * @param {HTMLElement} shell The shell.
 * @param {string} name The text or the label.
 * @returns {void}
 */
const pressNamed = (shell: HTMLElement, name: string): void => {
    fireEvent.click(Array.from(shell.querySelectorAll('button')).find((button) =>
        button.textContent === name || button.getAttribute('aria-label') === name) as HTMLElement);
};

describe('what the class report is narrowed to', () => {
    beforeEach(() => window.history.replaceState(null, '', '/report/competency/index.php?id=7'));

    it('reads an activity and a group at once, from the first page, and writes no filter for them', async() => {
        const shell = await mount(rowsAnswer(['Ana'], {...NAMES, total: 40}), summaryAnswer());
        pressNamed(shell, '2');
        press(shell, 0, 'Case study');
        expect(to(ROWS)[2].args).toMatchObject({moduleid: 5, groupid: 0, page: 0, countfacets: true});
        expect(to(SUMMARY)[1].args).toEqual({courseid: 7, moduleid: 5, groupid: 0, search: ''});
        expect(window.location.search).toBe('?id=7&mod=5');
        press(shell, 1, 'Red');
        expect(to(ROWS)[3].args).toMatchObject({moduleid: 5, groupid: 13});
        expect(window.location.search).toBe('?id=7&mod=5&group=13');
        expect(to(FILTERS)).toHaveLength(0);

        // Everything that leaves the page from here goes with them.
        await answer(to(ROWS)[3], rowsAnswer(['Bia'], {...NAMES, moduleid: 5, groupid: 13}));
        const leads = (to: string): URLSearchParams =>
            new URL((shell.querySelector(`a[role="menuitem"][href*="${to}"]`) as HTMLAnchorElement).href).searchParams;
        pressNamed(shell, 'view');
        const table = leads('view=table');
        expect([table.get('view'), table.get('mod'), table.get('group')]).toEqual(['table', '5', '13']);
        pressNamed(shell, 'download');
        const file = leads('download.php');
        expect(JSON.parse(String(file.get('parameters')))).toEqual({moduleid: 5, groupid: 13});

        // Released, the address says every participant, or core would bring back the group of the session.
        press(shell, 1, 'any');
        expect(window.location.search).toBe('?id=7&group=0&mod=5');
    });

    it('drops the answer asked before a narrowing', async() => {
        const shell = await mount(rowsAnswer(['Ana'], NAMES), summaryAnswer());
        press(shell, 1, 'Blue');
        press(shell, 1, 'Red');
        await answer(to(ROWS)[1], rowsAnswer(['Stale'], NAMES));
        expect(names(shell)).toEqual(['Ana']);
        await answer(to(ROWS)[2], rowsAnswer(['Bia'], NAMES));
        expect(names(shell)).toEqual(['Bia']);
    });

    it.each(['clearfilters', 'clearall'])('releases them with the filters on "%s", even when that write fails', async(all) => {
        const shell = await mount(rowsAnswer(['Ana'], {...NAMES, filters: [chosen(FILTER, '1')]}), summaryAnswer(),
            {moduleid: 5, groupid: 12});
        expect(chips(shell)).toBe(3);
        pressNamed(shell, all);
        expect(chips(shell)).toBe(0);
        const reset = to('core_reportbuilder_filters_reset');
        expect(reset).toHaveLength(1);
        await act(async() => {
            reset[0].reject(new Error('down'));
        });
        await waitFor(() => expect(to(ROWS)).toHaveLength(2));
        expect(to(ROWS)[1].args).toMatchObject({moduleid: 0, groupid: 0, page: 0});
    });

    it('releases them alone with no write, when no filter is stored', async() => {
        const shell = await mount(rowsAnswer(['Ana'], NAMES), summaryAnswer(), {moduleid: 5, groupid: 0});
        pressNamed(shell, 'clearfilters');
        expect(to('core_reportbuilder_filters_reset')).toHaveLength(0);
        expect(to(ROWS)[1].args).toMatchObject({moduleid: 0});
    });

    it('keeps the columns chosen outside the activity when one of its own changes', async() => {
        // The activity shows competencies 1 and 2, the second hidden; 8 and 9 are the course's.
        const shell = await mount(rowsAnswer(['Ana'], {columns: catalogue(2, 1), chosen: ['comp:1', 'comp:8', 'comp:9']}),
            summaryAnswer(), {moduleid: 5});
        pressNamed(shell, 'columns');
        fireEvent.click(columnBox(shell, 2));
        expect(to(PREFERENCE)[0].args.columns).toEqual(['comp:1', 'comp:8', 'comp:9', 'comp:2']);
        fireEvent.click(columnBox(shell, 1));
        await answer(to(PREFERENCE)[0], {});
        await waitFor(() => expect(to(PREFERENCE)).toHaveLength(2));
        expect(to(PREFERENCE)[1].args.columns).toEqual(['comp:8', 'comp:9', 'comp:2']);
    });
});

describe('by competency', () => {
    /**
     * A competency's figures among 10 learners.
     *
     * @param {number} n Which competency.
     * @param {number} proficient How many are proficient.
     * @param {string} areakey Its area.
     * @returns {object} The figures.
     */
    const figures = (n: number, proficient: number, areakey: string): CompetencyFigures => ({
        key: `comp:${n}`, competencyid: n, title: `Competency ${n}`, areakey, area: `Area ${areakey}`, proficient,
        notproficient: 0, notrated: 10 - proficient,
    });

    /**
     * The competencies drawn, in order, those of a closed area left out.
     *
     * @param {HTMLElement} shell The shell.
     * @returns {Array} Their ids.
     */
    const drawn = (shell: HTMLElement): string[] =>
        Array.from(shell.querySelectorAll<HTMLElement>('[data-competency]'))
            .filter((line) => line.closest('[hidden]') === null).map((line) => String(line.dataset.competency));

    it('shows the three lowest, and every one by area in the course\'s order when asked', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer({learners: 10, cells: 50, competencies: [
            figures(1, 9, 'c1'), figures(2, 5, 'c2'), figures(3, 1, 'c1'), figures(4, 5, 'c2'), figures(5, 2, 'c2'),
        ]}));
        expect(drawn(shell)).toEqual(['3', '5', '2']);
        pressNamed(shell, 'Show all 5');
        expect(drawn(shell)).toEqual(['1', '3', '2', '4', '5']);
        const heads = Array.from(shell.querySelectorAll<HTMLElement>('[data-area] > button'));
        // 10 of 20 cells, then 12 of 30.
        expect(heads.map((head) => head.textContent)).toEqual(['Area c1 2 50%', 'Area c2 3 40%']);
        fireEvent.click(heads[0]);
        expect(heads[0].getAttribute('aria-expanded')).toBe('false');
        expect(drawn(shell)).toEqual(['2', '4', '5']);
        pressNamed(shell, 'expandall');
        expect(drawn(shell)).toHaveLength(5);
        pressNamed(shell, 'collapseall');
        expect(drawn(shell)).toEqual([]);
        pressNamed(shell, 'showless');
        expect(drawn(shell)).toEqual(['3', '5', '2']);
    });

    it('starts the areas closed when there are many competencies, and offers nothing more with three', async() => {
        const many = await mount(rowsAnswer(['Ana']), summaryAnswer({learners: 10, competencies:
            Array.from({length: 13}, (_, i) => figures(i + 1, 5, `c${i % 2}`))}));
        pressNamed(many, 'Show all 13');
        expect(drawn(many)).toEqual([]);
        const few = await mount(rowsAnswer(['Ana']), summaryAnswer({learners: 10, competencies:
            [figures(1, 9, 'c1'), figures(2, 5, 'c1'), figures(3, 1, 'c1')]}));
        expect(drawn(few)).toEqual(['1', '2', '3']);
        expect(few.textContent).not.toContain('Show all');
        expect(few.textContent).not.toContain('lowestfirst');
    });

    it('says an activity without a competency as such', async() => {
        const none = summaryAnswer({cells: 0, competencies: []});
        const shell = await mount(rowsAnswer(['Ana']), none, {moduleid: 5});
        expect(shell.textContent).toContain('nocompetencymodule');
        const course = await mount(rowsAnswer(['Ana']), none);
        expect(course.textContent).toContain('nocompetencies');
    });
});

describe('the learner picker', () => {
    const LEARNERS = 'theme_dimensions_class_report_learners';
    const found = {total: 3, learners: [
        {id: 4, name: 'Ana', identity: 'ana@example.com', url: 'https://example.com/?user=4&group=0'},
        {id: 5, name: 'Bia', identity: '', url: 'https://example.com/?user=5&group=0'},
    ]};

    it('asks for the names only once opened, under what is in force, and leads to each', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer(), {moduleid: 5, groupid: 12});
        expect(to(LEARNERS)).toHaveLength(0);
        pressNamed(shell, 'alllearners');
        await waitFor(() => expect(to(LEARNERS)).toHaveLength(1));
        expect(to(LEARNERS)[0].args).toEqual({courseid: 7, moduleid: 5, groupid: 12, search: ''});
        const pop = shell.querySelector('[role="dialog"][aria-label="picker"]') as HTMLElement;
        const field = pop.querySelector('input') as HTMLInputElement;
        expect(document.activeElement).toBe(field);
        await answer(to(LEARNERS)[0], found);
        const links = Array.from(pop.querySelectorAll('a'));
        expect(links.map((link) => link.textContent)).toEqual(['alllearners', 'Ana ana@example.com', 'Bia ']);
        expect(links[0].getAttribute('aria-current')).toBe('page');
        expect(links[1].href).toBe(found.learners[0].url);
        expect(pop.querySelector('[role="status"]')?.textContent).toBe('pickermore');

        fireEvent.keyDown(field, {key: 'ArrowDown'});
        fireEvent.keyDown(links[0], {key: 'ArrowDown'});
        expect(document.activeElement).toBe(links[1]);
        fireEvent.keyDown(links[1], {key: 'Escape'});
        expect(shell.querySelector('[role="dialog"][aria-label="picker"]')).toBeNull();
        expect(document.activeElement?.textContent).toBe('alllearners');
    });

    it('draws the newest search alone, sends none of one letter, and closes on a press elsewhere', async() => {
        const shell = await mount(rowsAnswer(['Ana']), summaryAnswer());
        pressNamed(shell, 'alllearners');
        await waitFor(() => expect(to(LEARNERS)).toHaveLength(1));
        const field = shell.querySelector('[aria-label="picker"] input') as HTMLInputElement;
        fireEvent.change(field, {target: {value: 'B'}});
        fireEvent.change(field, {target: {value: 'Bi'}});
        await waitFor(() => expect(to(LEARNERS)).toHaveLength(2));
        expect(to(LEARNERS)[1].args.search).toBe('Bi');
        await answer(to(LEARNERS)[0], found);
        expect(shell.textContent).not.toContain('ana@example.com');
        await answer(to(LEARNERS)[1], {total: 0, learners: []});
        expect(shell.querySelector('[aria-label="picker"] [role="status"]')?.textContent).toBe('pickernone');
        fireEvent.pointerDown(shell.querySelector('[data-region="dim-comp-rview-rows"]') as HTMLElement);
        expect(shell.querySelector('[aria-label="picker"]')).toBeNull();
    });
});
