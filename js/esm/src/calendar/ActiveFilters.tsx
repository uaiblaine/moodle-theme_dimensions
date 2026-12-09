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
 * The filters on, as Design System chips (components/chip.md): the filter's text and a button that takes it off, named
 * "Remove filter <text>", then "Clear all" as a link button. Drawn in the filter line's second row by every view.
 *
 * @module     theme_dimensions/calendar/ActiveFilters
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {Chip} from './chips';
import {fill} from './strings';
import type {Strings} from './strings';

/** What the chips are handed. */
type ActiveFiltersProps = {
    strings: Strings,
    chips: Chip[],
    all: boolean,
    onRemove: (chip: Chip) => void,
    onClear: () => void,
};

/**
 * The chips and "Clear all", or nothing when no filter is on.
 *
 * @param {object} props See ActiveFiltersProps.
 * @returns {object|null}
 */
const ActiveFilters = ({strings, chips, all, onRemove, onClear}: ActiveFiltersProps) => (chips.length || all ? (
    <div className="dim-cal__active" data-region="dim-cal-active">
        {chips.map((chip) => (
            <span key={chip.id} className="dim-cal__activechip" data-chip={chip.id}>
                <span className="dim-cal__activelabel">{chip.label}</span>
                <button
                    type="button"
                    className="dim-cal__activeremove"
                    aria-label={fill(strings.calendar_removefilter, chip.label)}
                    data-action="dim-cal-removefilter"
                    onClick={() => onRemove(chip)}
                >
                    <i className="fa fa-xmark" aria-hidden="true"></i>
                </button>
            </span>
        ))}
        {all ? (
            <button type="button" className="btn btn-link dim-cal__clear" data-action="dim-cal-clear" onClick={onClear}>
                {strings.calendar_clearall}
            </button>
        ) : null}
    </div>
) : null);

export default ActiveFilters;
