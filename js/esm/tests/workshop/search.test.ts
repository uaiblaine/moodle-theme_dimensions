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
 * The search of the people of a Workshop activity (amd/src/workshopsearch.js): a choice made with the pointer is applied at
 * once, and one made with the keyboard waits for the button.
 *
 * @module     theme_dimensions/tests/workshop/search
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fireEvent} from '@testing-library/react';
import {load, markup} from '../amdmodule';

type Search = {init: (id: string) => void};

/**
 * The form of the page, with the module started.
 *
 * @returns {object} How many times it was sent, its first menu and its box.
 */
const start = () => {
    document.body.innerHTML = markup('workshop_search');
    const form = document.querySelector('form') as HTMLFormElement;
    const sent = jest.fn();
    form.requestSubmit = sent;
    (load('workshopsearch', {}) as unknown as Search).init(form.id);
    return {sent, menu: form.querySelector('select') as Element, box: form.querySelector('[type="search"]') as Element};
};

describe('the search of the people of a Workshop activity', () => {
    it('is sent when a menu changes by pointer', () => {
        const {sent, menu} = start();
        fireEvent.pointerDown(menu);
        fireEvent.change(menu);
        expect(sent).toHaveBeenCalledTimes(1);
    });

    it('waits for the button when a menu changes by keyboard', () => {
        const {sent, menu} = start();
        fireEvent.keyDown(menu, {key: 'ArrowDown'});
        fireEvent.change(menu);
        expect(sent).not.toHaveBeenCalled();
        fireEvent.pointerDown(menu);
        fireEvent.change(menu);
        expect(sent).toHaveBeenCalledTimes(1);
    });

    it('is not sent by what is typed in the box', () => {
        const {sent, box} = start();
        fireEvent.change(box);
        expect(sent).not.toHaveBeenCalled();
    });
});
