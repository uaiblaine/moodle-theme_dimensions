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
 * The filter line's second row: the filters on, as chips that each take one filter off, and "Clear all".
 *
 * One chip per filter a reader set that its own button does not already show: the course category, each "More filters"
 * group that narrows, the city and "Only what I have to do". The origin and the event type say how much of them is on in
 * their own buttons ("3 of 6") and get no chip, as in the approved mockup. "Clear all" is drawn while anything narrows
 * the calendar, except when a single chip is the only thing on: its own button already takes it off (the Design
 * System's chip rule, components/chip.md).
 *
 * @module     theme_dimensions/calendar/chips
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {filtered, narrows} from './model';
import type {Option, State, TreeNode} from './model';
import {fill} from './strings';
import type {Strings} from './strings';

/** One chip: its id, its text, and the change that takes it off. */
export type Chip = {id: string, label: string, off: Partial<State>};

/** What "More filters" and the category picker offer. */
export type Offered = {model: Option[], modality: Option[], tree: TreeNode[]};

/**
 * A chip's text: the filter's name and its value.
 *
 * @param {object} strings The page's strings.
 * @param {string} name The filter's name.
 * @param {string} value Its value.
 * @returns {string}
 */
const named = (strings: Strings, name: string, value: string): string => fill(strings.calendar_chip, {name: name, value: value});

/**
 * The labels of the options kept, in the options' order.
 *
 * @param {Array} kept The values kept.
 * @param {Array} options The options offered.
 * @returns {string}
 */
const keptLabels = (kept: number[], options: Option[]): string =>
    options.filter((option) => kept.includes(option.value)).map((option) => option.label).join(', ');

/**
 * The chips of a state, in the filter line's order.
 *
 * @param {object} state The page's state.
 * @param {object} offered What the filters offer.
 * @param {object} strings The page's strings.
 * @returns {Array}
 */
export const chipsOf = (state: State, offered: Offered, strings: Strings): Chip[] => {
    const chips: Chip[] = [];
    if (state.categoryid !== 0) {
        const node = offered.tree.find((one) => one.id === state.categoryid);
        chips.push({
            id: 'category',
            label: named(strings, strings.calendar_category, node ? node.name : String(state.categoryid)),
            off: {categoryid: 0, recursive: true},
        });
    }
    if (narrows(state.model, offered.model)) {
        chips.push({id: 'model', label: named(strings, strings.calendar_model, keptLabels(state.model, offered.model)),
            off: {model: []}});
    }
    if (narrows(state.modality, offered.modality)) {
        chips.push({id: 'modality', label: named(strings, strings.calendar_modality,
            keptLabels(state.modality, offered.modality)), off: {modality: []}});
    }
    if (state.city !== '') {
        chips.push({id: 'city', label: named(strings, strings.calendar_city, state.city), off: {city: ''}});
    }
    if (state.actiononly) {
        chips.push({id: 'actiononly', label: strings.calendar_actiononly, off: {actiononly: false}});
    }
    return chips;
};

/**
 * Whether "Clear all" is drawn: something narrows the calendar, and it is not one chip alone.
 *
 * @param {object} state The page's state.
 * @param {object} offered What the filters offer.
 * @param {Array} chips The state's chips.
 * @returns {boolean}
 */
export const clearsAll = (state: State, offered: Offered, chips: Chip[]): boolean => {
    if (!filtered(state, offered)) {
        return false;
    }
    const rest = filtered({...state, ...chips.reduce((all, chip) => ({...all, ...chip.off}), {})}, offered);
    return chips.length !== 1 || rest;
};
