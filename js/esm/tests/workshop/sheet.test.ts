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
 * The steps of an assessment on a narrow screen (amd/src/local/workshopsheet.js) and the errors that stand in them: which
 * step still has one, and what takes it back. Core's own theme_boost/form-display-errors marks the fields, with core's
 * jQuery; TinyMCE is only the frame it leaves beside its textarea, which is what that module looks for.
 *
 * jsdom lays nothing out: what is asserted is what the buttons say and which class each field carries.
 *
 * @module     theme_dimensions/tests/workshop/sheet
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readFileSync} from 'fs';
import {join} from 'path';
import {fireEvent} from '@testing-library/react';
import {load, markup} from '../amdmodule';

/** Moodle's public directory: Jest runs from its root. */
const PUBLIC = join(process.cwd(), 'public');

/** The class of what was answered since the server refused it. */
const SOLVED = '.dimensions-workshop-solved';

const EVENTS = {
    eventTypes: {formFieldValidationFailed: 'core_form/fieldValidationFailed'},
    notifyFieldValidationFailure: (field: Element, message: string) => field.dispatchEvent(
        new CustomEvent('core_form/fieldValidationFailed', {bubbles: true, cancelable: true, detail: {message}})),
};

const CORE: Record<string, unknown> = {
    'core_form/events': EVENTS,
    'core/str': {
        getString: async(key: string, component: string, a?: unknown) => (typeof a === 'number' ? `${key} ${a}` : key),
        getStrings: async(keys: {key: string}[]) => keys.map(({key}) => key),
    },
};

/**
 * One field as core_form/element-template prints it.
 *
 * @param {string} name The field's name.
 * @param {string} control Its control.
 * @param {string} error What the server says of it.
 * @returns {string} The HTML.
 */
const fitem = (name: string, control: string, error = ''): string => `
    <div id="fitem_${name}" class="mb-3 row ${error ? 'has-danger' : ''} fitem">${control}
        <div class="form-control-feedback invalid-feedback" id="error_${name}">${error}</div>
    </div>`;

/**
 * A page with two criteria and a compulsory feedback, its editor started.
 *
 * @param {object} errors What the server says of a field, by its name.
 * @returns {void}
 */
const page = (errors: Record<string, string> = {}): void => {
    const grade = '<option value="-1">Choose...</option><option value="7">7</option>';
    const criterion = (i: number): string => `<fieldset id="id_dimensionhdr__idx_${i}"><legend>Aspect ${i + 1}</legend>
        ${fitem(`grade${i}`, `<select id="id_grade${i}" name="grade${i}">${grade}</select>`, errors[`grade${i}`])}</fieldset>`;
    document.body.innerHTML = `<div role="main">${markup('workshop_assessment')}</div>`;
    const region = document.querySelector('.dimensions-workshop-assessment') as HTMLElement;
    region.id = 'assessment';
    region.insertAdjacentHTML('afterbegin', `<div class="assessment-form"><form class="mform">${criterion(0)}${criterion(1)}
        <fieldset id="id_overallfeedbacksection"><legend>Overall feedback</legend>
        ${fitem('feedback', '<textarea id="id_feedback" name="feedback"></textarea><iframe id="id_feedback_ifr"></iframe>',
            errors.feedback)}
        ${fitem('files', '<input type="text" id="id_files" name="files">')}</fieldset></form></div>`);
};

const by = <T extends HTMLElement = HTMLElement>(id: string): T => document.getElementById(id) as T;
const action = (name: string): HTMLElement => document.querySelector(`[data-action="workshop-sheet-${name}"]`) as HTMLElement;
const title = (): string => document.querySelector('[data-region="workshop-sheet-title"]')?.textContent ?? '';
const errorSaid = (): string => (action('error').hidden ? '' : action('error').textContent ?? '');

/**
 * Let every promise already settled, and core's own timeout, run on.
 *
 * @returns {Promise} Settled after them.
 */
const settled = (): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, 0);
});

const press = async(name: string): Promise<void> => {
    fireEvent.click(action(name));
    await settled();
};

const choose = async(id: string, value: string): Promise<void> => {
    fireEvent.change(by(id), {target: {value}});
    await settled();
};

/** Core's rule of the compulsory editor, as formslib writes it: it speaks of the textarea. */
const validate = (): boolean => {
    const field = by<HTMLTextAreaElement>('id_feedback');
    EVENTS.notifyFieldValidationFailure(field, field.value === '' ? 'Required' : '');
    return field.value !== '';
};

/**
 * Start core's module on the page's fields, then the sheet.
 *
 * @returns {Promise} Settled once it stands.
 */
const start = async(): Promise<void> => {
    let module: {enhance: (id: string) => void} | null = null;
    // eslint-disable-next-line no-new-func
    new Function('define', readFileSync(join(PUBLIC, 'theme/boost/amd/src/form-display-errors.js'), 'utf8'))(
        (names: string[], factory: (...parts: unknown[]) => typeof module) => {
            module = factory(jest.requireActual(join(PUBLIC, 'lib/jquery/jquery-3.7.1.js')), EVENTS);
        });
    ['id_grade0', 'id_grade1', 'id_feedback', 'id_files'].forEach((id) => module?.enhance(id));
    by('id_feedback').addEventListener('change', validate);
    const sheet = load('local/workshopsheet', CORE) as unknown as {start: (region: Element, rows: string) => Promise<void>};
    const form = document.querySelector('form') as HTMLFormElement;
    form.addEventListener('submit', (event) => {
        if (!validate()) {
            event.preventDefault();
        }
    });
    await sheet.start(by('assessment'), 'tr.criterion');
    await settled();
};

describe('the errors of an assessment\'s steps', () => {
    beforeEach(() => {
        window.matchMedia = jest.fn().mockImplementation((query: string) => (
            {media: query, matches: true, addEventListener: () => undefined}));
        Element.prototype.scrollIntoView = () => undefined;
    });

    afterEach(() => {
        document.body.className = '';
        document.body.replaceChildren();
    });

    it('takes back what core marked on the editor\'s frame as its step is left', async() => {
        page();
        await start();
        fireEvent.submit(document.querySelector('form') as HTMLFormElement);
        await settled();
        expect(title()).toBe('Overall feedback');
        expect(by('id_feedback_ifr')).toHaveClass('is-invalid');
        expect(by('fitem_feedback')).toHaveClass('has-danger');

        // TinyMCE writes the textarea and says nothing of it.
        by<HTMLTextAreaElement>('id_feedback').value = 'Well argued';
        await press('previous');
        expect(title()).toBe('Aspect 2');
        expect(by('fitem_feedback')).not.toHaveClass('has-danger');
        expect(by('id_feedback_ifr')).not.toHaveClass('is-invalid');
        expect(errorSaid()).toBe('');
    });

    it('keeps the editor\'s error in sight while another field of its step changes', async() => {
        page();
        await start();
        fireEvent.submit(document.querySelector('form') as HTMLFormElement);
        await settled();
        await choose('id_files', 'a.pdf');
        expect(by('error_feedback')).toHaveTextContent('Required');
        expect(by('error_feedback').closest(SOLVED)).toBeNull();
        // A change of its own that leaves it empty answers nothing either.
        fireEvent(by('id_feedback'), new Event('change', {bubbles: true}));
        expect(by('error_feedback').closest(SOLVED)).toBeNull();
    });

    it('holds what the server said of a field until that field changes', async() => {
        page({feedback: 'Too long'});
        await start();
        expect(title()).toBe('Overall feedback');
        await choose('id_files', 'a.pdf');
        await press('previous');
        expect(errorSaid()).toBe('workshoperrorelsewhere 3');
        await choose('id_feedback', 'Shorter');
        expect(errorSaid()).toBe('');
        expect(by('error_feedback').closest(SOLVED)).not.toBeNull();
    });

    it('stays where a second press of the error button finds none left', async() => {
        page({grade1: 'You must choose a grade'});
        await start();
        await press('previous');
        expect(title()).toBe('Aspect 1');
        expect(errorSaid()).toBe('workshoperrorelsewhere 2');
        fireEvent.click(action('error'));
        fireEvent.click(action('error'));
        await settled();
        expect(title()).toBe('Aspect 2');
        await press('next');
        expect(title()).toBe('Overall feedback');
    });

    it('brings a criterion\'s error back once its answer is taken away', async() => {
        page({grade0: 'You must choose a grade'});
        await start();
        await choose('id_grade0', '7');
        await press('next');
        expect(errorSaid()).toBe('');
        await choose('id_grade0', '-1');
        expect(errorSaid()).toBe('workshoperrorelsewhere 1');
    });
});
