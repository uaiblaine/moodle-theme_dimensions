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
 * The filter line's checkbox filters: one toolbar button and its dropdown of checkboxes, one per value it is handed,
 * each with the count of the range on screen and, for a filter that colours the events, its swatch. Origin (the
 * `eventtype` core files an event under: the page state's `off` keys) and the event type (what the reader will do,
 * kinds.ts: the state's `kinds`) are both drawn by it.
 *
 * The button names the filter and says how much of it is on: "All" while every value is, else a badge "N of M". The
 * dropdown is popover.ts's disclosure (a press outside closes it; Escape closes it from anywhere while it is open,
 * through a document listener, because the list re-renders under a press of "Select all" and the focus can fall
 * outside the dropdown, where no handler on it would see the key; the focus goes back to the button) holding a line
 * saying what the filter is about, real checkboxes with their labels and a "Select all" button. A value unchecked is a
 * value the range is not asked for, so it carries no count: the server never counted it. What it writes is the list of
 * values off.
 *
 * @module     theme_dimensions/calendar/EventTypes
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect} from 'react';
import type {Key} from './model';
import {usePopover} from './popover';
import {fill} from './strings';
import type {Strings} from './strings';

/** What the filter is handed: its words, its values and their names, the values off. */
type ChoiceFilterProps<T extends string> = {
    strings: Strings,
    name: string,
    all: string,
    hint: string,
    icon: string,
    region: string,
    values: readonly T[],
    label: (value: T) => string,
    swatch?: (value: T) => string,
    off: T[],
    counts: Record<string, number>,
    onChange: (off: T[]) => void,
};

/**
 * The name of a key: a literal string per key, never a composed id.
 *
 * @param {object} strings The page's strings.
 * @param {string} key The key.
 * @returns {string} The name.
 */
export const keyLabel = (strings: Strings, key: Key): string => {
    switch (key) {
        case 'site':
            return strings.calendar_key_site;
        case 'category':
            return strings.calendar_key_category;
        case 'course':
            return strings.calendar_key_course;
        case 'group':
            return strings.calendar_key_group;
        case 'user':
            return strings.calendar_key_user;
        case 'activity':
            return strings.calendar_key_activity;
        case 'open':
            return strings.calendar_key_open;
        default:
            return strings.calendar_key_other;
    }
};

/**
 * The keys off once one is checked or unchecked, in the order they are handed.
 *
 * @param {Array} keys The keys the filter offers.
 * @param {Array} off The keys off.
 * @param {string} key The key pressed.
 * @param {boolean} on Whether it is now checked.
 * @returns {Array} The keys off.
 */
export const toggledOff = <T extends string>(keys: readonly T[], off: T[], key: T, on: boolean): T[] =>
    keys.filter((other) => (other === key ? !on : off.includes(other)));

/**
 * "Clear all" for the Trilhas view: a toolbar button drawn only while a filter is applied (the page decides which).
 *
 * @param {object} props shown, the button's label, and what it does.
 * @returns {object|null} The button, or nothing.
 */
export const ClearFilters = ({shown, label, onClear}: {shown: boolean, label: string, onClear: () => void}) => (shown ? (
    <button type="button" className="btn btn-link dim-cal__clear" data-action="dim-cal-clear" onClick={onClear}>
        {label}
    </button>
) : null);

/**
 * The filter.
 *
 * @param {object} props See ChoiceFilterProps.
 * @returns {object} The button and its dropdown.
 */
export const ChoiceFilter = <T extends string>({strings, name, all: allname, hint, icon, region, values, label, swatch,
    off, counts, onChange}: ChoiceFilterProps<T>) => {
    const popover = usePopover();
    const panelid = `${region}panel`;
    const on = values.filter((value) => !off.includes(value)).length;
    const all = on === values.length;
    const {open, shut} = popover;
    useEffect(() => {
        if (!open) {
            return undefined;
        }
        /**
         * Escape closes the dropdown wherever the focus is.
         *
         * @param {Event} event The key press.
         * @returns {void}
         */
        const escape = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                shut(true);
            }
        };
        document.addEventListener('keydown', escape);
        return () => document.removeEventListener('keydown', escape);
    }, [open, shut]);
    const some = fill(strings.calendar_filtersome, {on: on, total: values.length});
    return (
        <div className="dim-cal__picker" data-region={region}>
            <button
                ref={popover.button}
                type="button"
                className="btn btn-secondary dim-cal__pickerbtn"
                aria-expanded={popover.open}
                aria-controls={panelid}
                data-action={region}
                onClick={popover.toggle}
            >
                <i className={`fa ${icon}`} aria-hidden="true"></i>
                {name}
                {all ? <span className="dim-cal__typesall">{allname}</span> : (
                    <span className="dim-cal__badge" data-region={`${region}-count`}>{some}</span>
                )}
            </button>
            <div
                ref={popover.panel}
                className="dim-cal__popover dim-cal__typespanel"
                id={panelid}
                role="group"
                aria-label={name}
                hidden={!popover.open}
                onKeyDown={popover.onKeyDown}
            >
                <p className="dim-cal__pickerhint">{hint}</p>
                <button
                    type="button"
                    className="btn btn-link dim-cal__selectall"
                    data-action={`${region}-all`}
                    disabled={all}
                    onClick={() => onChange([])}
                >{strings.calendar_selectall}</button>
                {values.map((value) => {
                    const checked = !off.includes(value);
                    const tone = swatch ? swatch(value) : '';
                    return (
                        <label
                            key={value}
                            className={`dim-cal__check dim-cal__typecheck${tone ? ` ${tone}` : ''}`}
                            data-value={value}
                        >
                            <input
                                type="checkbox"
                                name={region}
                                value={value}
                                checked={checked}
                                data-key={value}
                                onChange={(event) => onChange(toggledOff(values, off, value, event.target.checked))}
                            />
                            {tone ? <span className="dim-cal__swatch" aria-hidden="true"></span> : null}
                            <span className="dim-cal__chiplabel">{label(value)}</span>
                            {checked ? <span className="dim-cal__chipcount">{counts[value] || 0}</span> : null}
                        </label>
                    );
                })}
            </div>
        </div>
    );
};

/** What the origin filter is handed. */
type EventTypesProps = {
    strings: Strings,
    keys: readonly Key[],
    off: Key[],
    colour?: boolean,
    counts: Record<string, number>,
    onChange: (off: Key[]) => void,
};

/**
 * The origin filter: core's event types, by the key the range files an event under. Its values carry their swatch
 * only while the page is coloured by origin (`colour`): under the default colouring the swatches are the event types'.
 *
 * @param {object} props See EventTypesProps.
 * @returns {object} The button and its dropdown.
 */
const EventTypes = ({strings, keys, off, colour = true, counts, onChange}: EventTypesProps) => (
    <ChoiceFilter<Key>
        strings={strings}
        name={strings.calendar_origin}
        all={strings.calendar_origin_all}
        hint={strings.calendar_originhint}
        icon="fa-sitemap"
        region="dim-cal-types"
        values={keys}
        label={(key) => keyLabel(strings, key)}
        swatch={colour ? (key) => `dim-cal-key--${key}` : undefined}
        off={off}
        counts={counts}
        onChange={onChange}
    />
);

export default EventTypes;
