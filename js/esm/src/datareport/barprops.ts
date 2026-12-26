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
 * A data report's facts in the filter bar's shape: the columns, the views, and what a change means.
 *
 * The bar hands back the whole of what is now in force, and a view writes one change at a time (core's stored filters,
 * a column of the preference), so the whole is read here as its changes. Shaped after local_evidencehub's.
 *
 * @module     theme_dimensions/datareport/barprops
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {ColumnLimit, Columns, FacetValues, Link, View} from '../kit';
import type {Column, ViewMode} from './types';

/** The reader's grid, and what the Columns menu asks of the view that keeps it. */
type ColumnChoices = {
    columns: Column[],
    /** Whether the default columns are the ones shown. */
    usedefault: boolean,
    /** Whether the reader changed a width. */
    haswidths: boolean,
    onColumn: (key: string, on: boolean) => void,
    onDefaultColumns: () => void,
    onResetWidths: () => void,
};

/**
 * What is in force where each facet holds one value; a facet with '' is left out.
 *
 * @param {Array} chosen Each facet's key and value.
 * @returns {object} The values, by facet.
 */
export const singleValues = (chosen: [string, string][]): FacetValues =>
    Object.fromEntries(chosen.filter(([, value]) => value !== '').map(([key, value]) => [key, [value]]));

/**
 * The facets a change of the panel or a chip changed, each with its value now.
 *
 * @param {object} before The values the bar was drawn with.
 * @param {object} after The values it hands back.
 * @returns {Array} Each facet's key and value, '' for one released.
 */
export const facetChanges = (before: FacetValues, after: FacetValues): [string, string][] =>
    [...new Set([...Object.keys(before), ...Object.keys(after)])]
        .map((key): [string, string] => [key, after[key]?.[0] ?? ''])
        .filter(([key, value]) => value !== (before[key]?.[0] ?? ''));

/**
 * The Columns menu.
 *
 * @param {object} choices See ColumnChoices.
 * @param {object} limit How few and how many of the optional columns may be shown, and the line that says so.
 * @returns {object} The bar's columns.
 */
export const barColumns = (choices: ColumnChoices, limit: ColumnLimit): Columns => ({
    catalogue: choices.columns.map((column) => ({key: column.key, label: column.title, fixed: column.fixed})),
    shown: choices.columns.filter((column) => column.fixed || column.active).map((column) => column.key),
    limit,
    isDefault: choices.usedefault,
    hasWidths: choices.haswidths,
    /**
     * Turn on or off the columns whose choice changed.
     *
     * @param {string[]} shown The columns shown now.
     * @returns {void}
     */
    onChange: (shown) => choices.columns
        .filter((column) => !column.fixed && column.active !== shown.includes(column.key))
        .forEach((column) => choices.onColumn(column.key, !column.active)),
    onDefault: choices.onDefaultColumns,
    onResetWidths: choices.onResetWidths,
});

/**
 * The View menu: Automatic, Table and Cards, then other pages of the same rows.
 *
 * @param {string} value The view chosen.
 * @param {Array} links The other pages, the server's table last.
 * @param {Function} onChange Takes the view chosen.
 * @returns {object} The bar's views.
 */
export const barView = (value: ViewMode, links: Link[], onChange: (value: ViewMode) => void): View => ({
    value,
    automatic: true,
    choices: [{value: 'table'}, {value: 'cards'}],
    links,
    onChange: onChange as (value: string) => void,
});
