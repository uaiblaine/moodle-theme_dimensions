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
 * The class report's filter bar: the family kit's bar with the report's facts and nouns.
 *
 * Filters draws the activity and the group first, what core's page offers in selects of its own: each is a parameter of
 * the report and no stored filter, so it goes back to the view apart. Then one facet per shown competency, its rating:
 * the scale's values and "Not rated", each option with the learners it would list under every other criterion in force;
 * they live in core's store (core_reportbuilder_set_filters, filters.ts). The report's other filters (the learner's
 * name, the identity fields) are set in core's table view, which a note under the facets leads to, and appear here as
 * chips that remove them, as does a rating the panel does not offer. Columns lists the learner, always shown, then every
 * competency of the course (or the activity), at least one and at most the props' maxcolumns of them shown at once. View
 * is Automatic, Table or Cards, then core's table view. Download is a menu of the site's enabled formats, each a link to
 * core's reportbuilder/download.php with the report's own parameters (the activity, the group and the search in force),
 * so the file holds what the list shows; the report applies the stored filters and the columns itself. It is offered
 * once rows have arrived and while there are any, and held while the filters or the columns on show are not the stored
 * ones. Shaped after local_evidencehub's hub/Bar.tsx.
 *
 * @module     theme_dimensions/classreport/Bar
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {ReactElement} from 'react';
import {barColumns, barView, facetChanges, singleValues} from '../datareport/barprops';
import {FilterBar, fill} from '../kit';
import type {BarAssets, Chip, Facet, Link} from '../kit';
import {choosable, chosen, chosenLabel} from './filters';
import type {Aim, Choice, Column, Filter, Format, ViewMode} from './types';

/** The facets that are parameters of the report; no filter of it is named without a colon. */
const AIMS: {key: string, name: keyof Aim}[] = [{key: 'activity', name: 'moduleid'}, {key: 'group', name: 'groupid'}];

type BarProps = {
    labels: Record<string, string>,
    assets: BarAssets,
    narrow: boolean,
    total: number | null,
    filters: Filter[],
    columns: Column[],
    maxcolumns: number,
    /** How many of the reader's columns the activity in force leaves out: they count for the limit. */
    elsewhere: number,
    usedefault: boolean,
    haswidths: boolean,
    view: ViewMode,
    search: string,
    searchmin: number,
    searching: boolean,
    tableurl: string,
    /** Core's download.php with the report's id; '' offers no download. */
    downloadurl: string,
    formats: Format[],
    /** What the report is narrowed to; the download is built with it and with the search in force. */
    aim: Aim,
    /** What it can be narrowed to; null before the first answer. */
    choices: Record<keyof Aim, Choice[]> | null,
    appliedsearch: string,
    /** Whether there are rows to download: they have arrived and there are some. */
    downloadable: boolean,
    /** Whether the server would send another file for now: the filters or the columns on show are not the stored ones. */
    downloadheld: boolean,
    onSearch: (text: string) => void,
    onFilter: (filter: Filter, value: string) => void,
    onRemoveFilter: (filter: Filter) => void,
    onAim: (change: Partial<Aim>) => void,
    onClearFilters: () => void,
    onClearAll: () => void,
    onColumn: (key: string, on: boolean) => void,
    onDefaultColumns: () => void,
    onResetWidths: () => void,
    onView: (view: ViewMode) => void,
};

/**
 * A report filter as a facet of the panel.
 *
 * @param {object} labels The strings.
 * @param {object} filter The filter, one the panel draws.
 * @returns {object} The facet.
 */
const facet = (labels: Record<string, string>, filter: Filter): Facet => ({
    key: filter.name,
    label: filter.title,
    kind: 'single',
    // A count of -1 is "not counted".
    options: filter.options.map((option) => (option.count < 0 ? {value: option.value, label: option.label} : option)),
    find: {label: labels.searchoptions, nomatch: labels.nooptionmatch},
});

/**
 * The address of one download: core's download.php with the format and the report's parameters, as core's own
 * download form sends them (a JSON object the report reads in initialise()).
 *
 * @param {string} url Core's download.php with the report's id.
 * @param {string} format The dataformat's name.
 * @param {number} moduleid The activity, or 0.
 * @param {number} groupid The group, or 0.
 * @param {string} search The search in force, or ''.
 * @returns {string} The address.
 */
export const downloadHref = (url: string, format: string, moduleid: number, groupid: number, search: string): string => {
    const parameters: Record<string, string | number> = {moduleid, groupid};
    if (search !== '') {
        parameters.search = search;
    }
    const query = new URLSearchParams({download: format, parameters: JSON.stringify(parameters)});

    return `${url}${url.includes('?') ? '&' : '?'}${query.toString()}`;
};

/**
 * The bar.
 *
 * @param {object} props See BarProps.
 * @returns {object} The bar.
 */
export const Bar = (props: BarProps): ReactElement => {
    const {labels, assets, filters} = props;
    const panelfilters = filters.filter(choosable);
    /**
     * What the report can be narrowed to.
     *
     * @param {string} name The parameter.
     * @returns {Array} The activities or the groups.
     */
    const offered = (name: keyof Aim): Choice[] => props.choices?.[name] ?? [];
    /**
     * Whether what is in force is one of those offered.
     *
     * @param {string} name The parameter.
     * @returns {boolean} True when it has a name to say.
     */
    const named = (name: keyof Aim): boolean => offered(name).some((choice) => choice.id === props.aim[name]);
    const values = singleValues([
        ...AIMS.map(({key, name}): [string, string] => [key, named(name) ? String(props.aim[name]) : '']),
        ...panelfilters.map((filter): [string, string] => [
            filter.name,
            chosenLabel(filter) === '' ? '' : chosen(filter),
        ]),
    ]);
    // What the panel cannot say: a filter set in the table view, or a value the panel does not offer.
    const chips: Chip[] = filters.filter((filter) => filter.applied && !values[filter.name]).map((filter) => ({
        key: filter.name,
        text: filter.title,
        /**
         * Release the filter.
         *
         * @returns {void}
         */
        onRemove: () => props.onRemoveFilter(filter),
    }));
    // An activity or a group in force that the reader is offered no name for can still be released.
    AIMS.filter(({name}) => props.choices !== null && props.aim[name] > 0 && !named(name)).forEach(({key, name}) => chips.push({
        key,
        text: labels[key],
        /**
         * Release it.
         *
         * @returns {void}
         */
        onRemove: () => props.onAim({[name]: 0}),
    }));
    const downloads: Link[] = props.downloadable && props.downloadurl !== '' ? props.formats.map((format) => ({
        label: format.label,
        href: downloadHref(props.downloadurl, format.value, props.aim.moduleid, props.aim.groupid, props.appliedsearch),
    })) : [];
    const limit = {least: 1, most: props.maxcolumns - props.elsewhere, note: fill(labels.columnlimit, String(props.maxcolumns))};

    return (
        <FilterBar
            id="dim-comp-classreport-bar"
            label={labels.bar}
            assets={assets}
            words={{things: labels.things, thingsOne: labels.thing}}
            narrow={props.narrow}
            count={{total: props.total}}
            facets={[
                ...AIMS.filter(({name}) => offered(name).length > 0).map(({key, name}): Facet => ({
                    key,
                    label: labels[key],
                    kind: 'single',
                    options: offered(name).map((choice) => ({value: String(choice.id), label: choice.name})),
                })),
                ...panelfilters.map((filter) => facet(labels, filter)),
            ]}
            values={values}
            onFacets={(next) => facetChanges(values, next).forEach(([name, value]) => {
                const aim = AIMS.find((entry) => entry.key === name);
                if (aim) {
                    props.onAim({[aim.name]: Number(value)});
                    return;
                }
                const filter = filters.find((entry) => entry.name === name);
                if (filter && value === '') {
                    props.onRemoveFilter(filter);
                } else if (filter) {
                    props.onFilter(filter, value);
                }
            })}
            panelNote={panelfilters.length === 0 || panelfilters.length < filters.length ? (
                <>
                    {panelfilters.length === 0 ? <p>{labels.nofacets}</p> : null}
                    {panelfilters.length < filters.length ? (
                        <>{labels.morefiltershelp}{' '}<a href={props.tableurl}>{labels.morefilters}</a></>
                    ) : null}
                </>
            ) : null}
            extraChips={chips}
            columns={barColumns(props, limit)}
            view={barView(props.view, [{label: labels.coretable, href: props.tableurl}], props.onView)}
            downloads={props.downloadheld ? [] : downloads}
            downloadsHeld={props.downloadheld && downloads.length > 0}
            search={{
                value: props.search,
                min: props.searchmin,
                placeholder: labels.search,
                busy: props.searching,
                onChange: props.onSearch,
            }}
            onClearFilters={props.onClearFilters}
            onClearAll={props.onClearAll}
        />
    );
};
