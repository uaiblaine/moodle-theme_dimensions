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
 * The day and the hour a mouse points at, shared by the week (WeekGrid.tsx) and the day's drawer (DayDrawer.tsx).
 *
 * One store per calendar ({@see PointContext}, provided by Calendar.tsx): the week writes the day and hour under the
 * mouse, the drawer the hour row under it on its own day, and each reads the other's, so pointing at 14:00 in either
 * lights 14:00 in both. Only the components that read it re-render, and only when the point moves to another hour or
 * day, never on every pointer move. A mouse alone points ({@see mouse()}): a touch has no hover, and a point it left
 * behind would stay lit. The point is a pointer's look only: it carries nothing a keyboard or a screen reader needs.
 *
 * @module     theme_dimensions/calendar/point
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {createContext, useContext, useSyncExternalStore} from 'react';
import type {PointerEvent} from 'react';

/** A pointed day, and its hour row (null over the day but off its hour rows: an item, a header). */
export type Point = {iso: string, hour: number | null} | null;

/** The store a calendar shares between its week and its drawer. */
export type PointStore = {
    get: () => Point,
    set: (point: Point) => void,
    subscribe: (listener: () => void) => () => void,
};

/**
 * A new store, pointing at nothing.
 *
 * @returns {object} The store.
 */
export const createPoint = (): PointStore => {
    let point: Point = null;
    const listeners = new Set<() => void>();
    return {
        /**
         * The point now.
         *
         * @returns {object|null}
         */
        get: () => point,
        /**
         * Move the point; the readers hear of it only when it moves to another day or hour.
         *
         * @param {object|null} next The new point.
         * @returns {void}
         */
        set: (next: Point): void => {
            if (point === next || (point && next && point.iso === next.iso && point.hour === next.hour)) {
                return;
            }
            point = next;
            listeners.forEach((listener) => listener());
        },
        /**
         * Hear of every move of the point.
         *
         * @param {Function} listener Called on a move.
         * @returns {Function} The unsubscription.
         */
        subscribe: (listener: () => void) => {
            listeners.add(listener);
            return () => {
                listeners.delete(listener);
            };
        },
    };
};

/** The calendar's store; a week or a drawer drawn alone gets one of its own. */
export const PointContext = createContext<PointStore>(createPoint());

/**
 * The point, and the store that moves it.
 *
 * @returns {Array} The point, then the store.
 */
export const usePoint = (): [Point, PointStore] => {
    const store = useContext(PointContext);
    const point = useSyncExternalStore(store.subscribe, store.get, store.get);
    return [point, store];
};

/**
 * Whether a pointer event is a mouse's, the one pointer that points.
 *
 * @param {object} event The pointer event.
 * @returns {boolean}
 */
export const mouse = (event: PointerEvent): boolean => event.pointerType === 'mouse';

/**
 * The hour row a target is in, or null off every row. An item is drawn beside the rows, never inside one, so a mouse
 * over an item points at no hour: the row it covers is not left lit under it.
 *
 * @param {EventTarget} target The target.
 * @returns {number|null}
 */
export const hourAt = (target: EventTarget | null): number | null => {
    const row = target instanceof Element ? target.closest<HTMLElement>('[data-hour]') : null;
    return row ? Number(row.dataset.hour) : null;
};
