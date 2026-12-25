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
 * What the suites of the class report's bar share: the kit's words and icons, each its own name, and ways to reach the bar.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fireEvent, screen} from '@testing-library/react';
import type {BarAssets} from '../../src/kit';

/**
 * Strings that read as their own names, but the ones given.
 *
 * @param {object} known The ones whose text a test reads.
 * @returns {object} The strings.
 */
export const named = (known: Record<string, string> = {}): Record<string, string> =>
    new Proxy(known, {get: (texts, key) => texts[String(key)] ?? String(key)});

/** The kit's words and icons. */
export const assets = {
    strings: named({
        count: '{$a->count} {$a->things}',
        facetchip: '{$a->facet}: {$a->value}',
        filtersinforce: 'filters {$a}',
        removefilter: 'Remove filter {$a}',
        showcount: 'show {$a}',
    }),
    icons: named(),
} as unknown as BarAssets;

/**
 * What the chips in force say, in their order.
 *
 * @returns {string[]} The texts.
 */
export const chips = (): string[] => screen.queryAllByRole('button', {name: /^Remove filter /})
    .map((chip) => (chip.getAttribute('aria-label') ?? '').replace('Remove filter ', ''));

/**
 * Press a control by its role and its accessible name.
 *
 * @param {string} role Its role.
 * @param {string|RegExp} name Its accessible name.
 * @returns {void}
 */
export const press = (role: string, name: string | RegExp): void => {
    fireEvent.click(screen.getByRole(role, {name}));
};
