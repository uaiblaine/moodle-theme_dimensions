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
 * The class report's bar: what the report's filters and formats become on it, and what a press asks for.
 *
 * What it does over the view's own requests is ClassReportView.test.tsx's.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render, screen} from '@testing-library/react';
import {Bar} from '../../src/classreport/Bar';
import type {Filter} from '../../src/classreport/types';
import {assets, chips, named, press} from './barpage';

/**
 * A filter of the report.
 *
 * @param {string} name Its name.
 * @param {object} stored What core stores for it; none when it is not in force.
 * @param {number} length How many options it has; 0 for one set in core's table view.
 * @returns {object} The filter, as the rows answer carries it.
 */
const filter = (name: string, stored: Record<string, unknown> = {}, length = 2): Filter => ({
    name,
    title: `${name} title`,
    type: 'rating',
    facet: length === 0 ? '' : 'choice',
    options: Array.from({length}, (_, place) => ({value: `${place}`, label: `Rating ${place}`, count: place + 4})),
    applied: Object.keys(stored).length > 0,
    values: JSON.stringify(Object.fromEntries(Object.entries(stored).map(([key, value]) => [`${name}_${key}`, value]))),
});

/** "Not rated", whose value is 0. */
const RATED = filter('salads', {operator: 1, value: 0});
const NAME = filter('name', {operator: 2, value: 'Ana'}, 0);

const calls = {
    onSearch: jest.fn(), onFilter: jest.fn(), onRemoveFilter: jest.fn(), onClearFilters: jest.fn(), onClearAll: jest.fn(),
    onColumn: jest.fn(), onDefaultColumns: jest.fn(), onResetWidths: jest.fn(), onView: jest.fn(),
};

const given = {
    labels: named(), assets, narrow: false, total: 2, filters: [RATED], columns: [], maxcolumns: 30, usedefault: true,
    haswidths: false, view: 'auto' as const, search: '', searchmin: 2, searching: false, tableurl: '#table',
    downloadurl: '/download.php?id=3', formats: [{value: 'csv', label: 'CSV'}], moduleid: 0, groupid: 12, appliedsearch: '',
    downloadable: true, downloadheld: false, ...calls,
};

beforeEach(() => jest.clearAllMocks());

it.each([
    ['its chip', (): void => press('button', 'Remove filter salads title: Rating 0')],
    ['"Any" in the panel', (): void => press('radio', 'any')],
])('says a rating by its name, the one whose value is 0 too, and takes it whole away with %s', (_, release) => {
    render(<Bar {...given} />);
    expect(chips()).toEqual(['salads title: Rating 0']);
    press('button', 'filters 1');
    release();
    expect(calls.onRemoveFilter.mock.calls).toEqual([[RATED]]);
    expect(calls.onFilter).not.toHaveBeenCalled();
});

it('asks for the one rating pressed', () => {
    render(<Bar {...given} />);
    press('button', 'filters 1');
    press('radio', 'Rating 1 5');
    expect(calls.onFilter.mock.calls).toEqual([[RATED, '1']]);
});

it.each([
    ['another operator', {operator: 2, value: 1}], ['a rating the scale lost', {operator: 1, value: 77}],
])('never says %s as if it were a rating on offer', (_, stored) => {
    const odd = filter('salads', stored);
    render(<Bar {...given} filters={[odd]} />);
    expect(chips()).toEqual(['salads title']);
    press('button', 'filters 1');
    expect(screen.getByRole('radio', {name: 'Rating 1 5'})).not.toBeChecked();
    press('button', 'Remove filter salads title');
    expect(calls.onRemoveFilter.mock.calls).toEqual([[odd]]);
});

it('says under the facets where the other filters are, and what to do when no competency is shown', () => {
    const {rerender} = render(<Bar {...given} />);
    press('button', 'filters 1');
    expect(screen.queryByRole('link', {name: 'morefilters'})).toBeNull();
    expect(screen.queryByText('nofacets')).toBeNull();
    // Nothing to say: no empty note under the facets.
    expect(Array.from(screen.getByRole('dialog').querySelectorAll('p, div')).filter((one) => one.textContent === '')).toEqual([]);
    rerender(<Bar {...given} filters={[NAME]} />);
    expect(screen.getByRole('link', {name: 'morefilters'})).toHaveAttribute('href', '#table');
    expect(screen.getByText('nofacets')).toBeVisible();
    expect(chips()).toEqual(['name title']);
});

it('leads from View to the table view', () => {
    render(<Bar {...given} />);
    press('button', 'view');
    expect(screen.getByRole('menuitem')).toHaveAttribute('href', '#table');
    press('menuitemradio', 'cards');
    expect(calls.onView.mock.calls).toEqual([['cards']]);
});

it.each([
    ['no row', {downloadable: false}], ['no address', {downloadurl: ''}], ['no format', {formats: []}],
])('has no Download with %s, held or not', (_, without) => {
    const {rerender} = render(<Bar {...given} {...without} />);
    expect(screen.queryByRole('button', {name: 'download'})).toBeNull();
    rerender(<Bar {...given} {...without} downloadheld />);
    expect(screen.queryByRole('button', {name: 'download'})).toBeNull();
});
