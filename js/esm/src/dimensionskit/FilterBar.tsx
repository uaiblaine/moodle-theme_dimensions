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
 * The filter bar: the scope, the count, a capsule of icon buttons, the search in place, and the chips in force.
 *
 * One layer is open at a time. A layer closes on Escape, which gives the focus back to its button, and on a press or
 * a focus anywhere but in it and on its button. Several bars may share a page, drawn by this module or by another
 * copy of it, so they agree through the document alone: `/` belongs to the first bar on screen that takes it.
 *
 * At the narrow step (a container under 576 px) the scope goes to a line of its own, the menus hang from the
 * controls' end, the panel is a sheet and the open search takes the line.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/FilterBar
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useCallback, useLayoutEffect, useRef, useState} from 'react';
import type {ReactElement, RefObject} from 'react';
import {createPortal} from 'react-dom';
import {Capsule} from './Capsule';
import {Chips} from './Chips';
import {FilterPanel, withFacet} from './FilterPanel';
import {SearchField} from './SearchField';
import {Segmented} from './Segmented';
import {fill, fillObject, num} from './str';
import type {BarAssets, BarCount, Chip, FilterBarProps, SurfaceWords} from './types';
import {useLayer} from './useLayer';
import {useSearch} from './useSearch';

/** The container's width, in px, under which the bar is at its narrow step. */
const NARROW = 576;

/**
 * Whether the bar's container is under the narrow step, followed as it changes.
 *
 * @param {object} root The bar.
 * @param {boolean|undefined} given The answer of a view that measures for itself.
 * @returns {boolean} True at the narrow step.
 */
const useNarrow = (root: RefObject<HTMLElement | null>, given: boolean | undefined): boolean => {
    const [narrow, setNarrow] = useState(false);
    useLayoutEffect(() => {
        const bar = root.current;
        if (given !== undefined || !bar) {
            return undefined;
        }
        /**
         * Measure; a bar that is not laid out keeps its step.
         *
         * @returns {void}
         */
        const measure = (): void => {
            const width = bar.getBoundingClientRect().width;
            if (width > 0) {
                setNarrow(width < NARROW);
            }
        };
        measure();
        if (typeof ResizeObserver === 'undefined') {
            return undefined;
        }
        const observer = new ResizeObserver(measure);
        observer.observe(bar);

        return () => observer.disconnect();
    }, [root, given]);

    return given ?? narrow;
};

/**
 * The count: "{n} {things}" or the surface's sentence, and at the narrow step the bare number, the sentence staying
 * for assistive technology.
 *
 * @param {object} props The assets, the count, the surface's nouns and the step.
 * @returns {object} The count, empty while there is none.
 */
const Count = ({assets, count, words, narrow}: {assets: BarAssets, count: BarCount, words: SurfaceWords,
        narrow: boolean}): ReactElement => {
    const {total, text, spoken} = count;
    const things = total === 1 && words.thingsOne ? words.thingsOne : words.things;
    const sentence = text ?? (total === null ? '' : fillObject(assets.strings.count, {count: num(total), things}));
    const drawn = narrow && text === undefined && total !== null ? num(total) : sentence;
    const heard = spoken ?? sentence;

    return (
        <span className="theme-dimensions-kit-bar-count" data-region="theme-dimensions-kit-total" aria-live="polite">
            {drawn === heard ? drawn : (
                <>
                    <span aria-hidden="true">{drawn}</span>
                    <span className="visually-hidden">{heard}</span>
                </>
            )}
        </span>
    );
};

/**
 * The filters in force: a chip per value of each facet, then the surface's own.
 *
 * @param {object} props The bar's props.
 * @returns {Array} The chips.
 */
const filterChips = ({assets, facets = [], values, onFacets, extraChips = []}: FilterBarProps): Chip[] => [
    ...facets.flatMap((facet) => (values[facet.key] ?? []).map((value) => ({
        // JSON, so a key and a value never run together into another pair's.
        key: JSON.stringify([facet.key, value]),
        text: fillObject(assets.strings.facetchip, {
            facet: facet.label,
            value: facet.options.find((option) => option.value === value)?.label ?? value,
        }),
        /**
         * Release this value and keep the others.
         *
         * @returns {void}
         */
        onRemove: () => onFacets(withFacet(values, facet.key, values[facet.key].filter((entry) => entry !== value))),
    }))),
    ...extraChips.map((chip) => ({...chip, key: `extra-${chip.key}`})),
];

/**
 * The star's chip, while it is pressed. It is no filter of the panel's, so Filters does not count it.
 *
 * @param {object} props The bar's props.
 * @returns {Array} The chip, or none.
 */
const favouriteChips = ({assets, favourites}: FilterBarProps): Chip[] => (
    favourites?.pressed ? [{key: 'favourites', text: assets.strings.favourites, onRemove: favourites.onToggle}] : []
);

/**
 * The search's chip, for a text in force: one long enough to search.
 *
 * @param {object} props The bar's props.
 * @returns {Array} The chip, or none.
 */
const searchChips = ({assets, search}: FilterBarProps): Chip[] => {
    const text = search?.value.trim() ?? '';

    return search && text !== '' && text.length >= search.min
        ? [{
            key: 'search',
            text: fill(assets.strings.searchchip, text),
            /**
             * Empty the search.
             *
             * @returns {void}
             */
            onRemove: () => search.onChange(''),
        }]
        : [];
};

/**
 * The bar.
 *
 * @param {object} props See FilterBarProps.
 * @returns {object} The bar.
 */
export const FilterBar = (props: FilterBarProps): ReactElement => {
    const {id, assets, count, onFacets, scope, favourites, facets = [], search} = props;
    const root = useRef<HTMLDivElement | null>(null);
    const filters = useRef<HTMLButtonElement | null>(null);
    const narrow = useNarrow(root, props.narrow);
    const open = useLayer(id, root);
    const {layer, setLayer, closeLayer} = open;
    const {searching, openSearch, closeSearch, dropSearch, leaveSearch, keepSearch, escape, button, input} = useSearch(
        root,
        search?.value,
        useCallback(() => setLayer(null), [setLayer]),
    );

    const inforce = filterChips(props);
    // The open field says its own text; a chip beside it would say it twice.
    const chips = [...favouriteChips(props), ...inforce, ...(searching ? [] : searchChips(props))];
    const haspanel = facets.length > 0 || Boolean(props.panelNote);
    const sheet = narrow && layer === 'filters';
    const panel = haspanel ? (
        <FilterPanel
            assets={assets}
            id={`${id}-filters`}
            open={layer === 'filters'}
            sheet={sheet}
            facets={facets}
            values={props.values}
            total={count.total}
            note={props.panelNote}
            onChange={onFacets}
            onClear={() => (props.onClearFilters ? props.onClearFilters() : onFacets({}))}
            onShow={closeLayer}
        />
    ) : null;

    return (
        <div
            className={'theme-dimensions-kit-bar' + (narrow ? ' theme-dimensions-kit-bar--narrow' : '')
                + (searching ? ' theme-dimensions-kit-bar--searching' : '')}
            id={id}
            data-region="theme-dimensions-kit-bar"
            role="group"
            aria-label={props.label}
            ref={root}
            onKeyDown={layer === null ? escape : undefined}
        >
            {scope ? <Segmented {...scope} /> : null}
            <span className="theme-dimensions-kit-bar-spacer" />
            <div className="theme-dimensions-kit-bar-controls">
                <div className="theme-dimensions-kit-bar-cluster">
                    <Count assets={assets} count={count} words={props.words} narrow={narrow} />
                    <Capsule
                        id={id}
                        assets={assets}
                        favourites={favourites}
                        organise={props.organise}
                        columns={props.columns}
                        view={props.view}
                        downloads={props.downloads ?? []}
                        downloadsHeld={props.downloadsHeld ?? false}
                        inforce={haspanel ? inforce.length : null}
                        filters={filters}
                        {...open}
                    />
                </div>
                {search ? (
                    <div className="theme-dimensions-kit-capsule theme-dimensions-kit-search">
                        <SearchField
                            assets={assets}
                            id={`${id}-suggestions`}
                            search={search}
                            open={searching}
                            narrow={narrow}
                            onOpen={openSearch}
                            onEscape={closeSearch}
                            onClose={dropSearch}
                            onLeave={leaveSearch}
                            onReturn={keepSearch}
                            button={button}
                            input={input}
                        />
                    </div>
                ) : null}
                {/* The sheet leaves the bar, so no ancestor clips it or draws over it: for the dialogue the bar is
                    in, or for the page. */}
                {sheet ? createPortal(panel, root.current?.closest('.modal, dialog') ?? document.body) : panel}
            </div>
            <Chips
                assets={assets}
                chips={chips}
                onClearAll={props.onClearAll}
                aside={props.aside}
                fallback={() => button.current ?? input.current ?? filters.current}
            />
        </div>
    );
};
