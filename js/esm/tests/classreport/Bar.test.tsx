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
    onSearch: jest.fn(), onAim: jest.fn(), onFilter: jest.fn(), onRemoveFilter: jest.fn(), onClearFilters: jest.fn(), onClearAll: jest.fn(),
    onColumn: jest.fn(), onDefaultColumns: jest.fn(), onResetWidths: jest.fn(), onView: jest.fn(),
};

const given = {
    labels: named(), assets, narrow: false, total: 2, filters: [RATED], columns: [], maxcolumns: 30, elsewhere: 0, usedefault: true,
    haswidths: false, view: 'auto' as const, search: '', searchmin: 2, searching: false, tableurl: '#table',
    downloadurl: '/download.php?id=3', formats: [{value: 'csv', label: 'CSV'}], aim: {moduleid: 0, groupid: 0}, choices: {moduleid: [], groupid: []},
    appliedsearch: '',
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

const NAMES = {moduleid: [{id: 5, name: 'Case study'}, {id: 6, name: 'Quiz'}], groupid: [{id: 12, name: 'Blue'}]};

it('offers the activity and the group before the ratings, each on its own, and says the one in force by its name', () => {
    const {rerender} = render(<Bar {...given} filters={[]} choices={NAMES} />);
    press('button', 'filters');
    expect(screen.getAllByRole('radiogroup').map((group) => group.getAttribute('aria-labelledby'))
        .map((id) => document.getElementById(String(id))?.textContent)).toEqual(['activity', 'group']);
    press('radio', 'Quiz');
    press('radio', 'Blue');
    expect(calls.onAim.mock.calls).toEqual([[{moduleid: 6}], [{groupid: 12}]]);
    expect(calls.onFilter).not.toHaveBeenCalled();

    rerender(<Bar {...given} filters={[]} choices={NAMES} aim={{moduleid: 6, groupid: 12}} />);
    expect(chips()).toEqual(['activity: Quiz', 'group: Blue']);
    press('button', 'Remove filter activity: Quiz');
    expect(calls.onAim.mock.calls[2]).toEqual([{moduleid: 0}]);
});

it('lets the reader out of an activity it has no name for, and says nothing of it before the first answer', () => {
    const {rerender} = render(<Bar {...given} filters={[]} choices={null} aim={{moduleid: 77, groupid: 0}} />);
    expect(chips()).toEqual([]);
    rerender(<Bar {...given} filters={[]} choices={NAMES} aim={{moduleid: 77, groupid: 0}} />);
    expect(chips()).toEqual(['activity']);
    press('button', 'Remove filter activity');
    expect(calls.onAim.mock.calls).toEqual([[{moduleid: 0}]]);
});

it('counts for the limit the chosen columns an activity leaves out', () => {
    const column = (key: string, active: boolean) => (
        {key, title: key, sortable: true, "default": true, active, fixed: false}
    );
    const columns = [column('comp:1', true), column('comp:2', false)];
    const {rerender} = render(<Bar {...given} columns={columns} maxcolumns={3} elsewhere={1} />);
    press('button', 'columns');
    expect(screen.getByRole('menuitemcheckbox', {name: 'comp:2'})).not.toHaveAttribute('aria-disabled', 'true');
    rerender(<Bar {...given} columns={columns} maxcolumns={3} elsewhere={2} />);
    expect(screen.getByRole('menuitemcheckbox', {name: 'comp:2'})).toHaveAttribute('aria-disabled', 'true');
});
