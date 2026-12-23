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
 * The learning plans page's cards, written again after core drew the region anew: a star the reader pressed since the
 * cards were asked for stays theirs. The star itself is block_dimensions' module, played here by its event and its mark.
 *
 * @module     theme_dimensions/tests/plancards/star
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, markup} from '../amdmodule';

/** The answers of the cards' service a test holds back, in the order they were asked for. */
let answers: ((answer: object) => void)[] = [];

/** The page's module, whose state outlives the region. */
let page: ReturnType<typeof load>;

/** The core modules, standing in. */
const CORE: Record<string, unknown> = {
    'core/ajax': {call: () => [new Promise((resolve) => {
        answers.push(resolve);
    })]},
    'core/pending': class {
        resolve(): void {
            // Behat's counter, not measured here.
        }
    },
    'core/str': {
        getString: async(key: string) => key,
        getStrings: async(keys: {key: string}[]) => keys.map(({key}) => key),
    },
};

/**
 * A card as block_dimensions' template draws it, down to its star.
 *
 * @param {boolean} on Whether the plan is a favourite.
 * @param {string} text The card's words.
 * @returns {string}
 */
const card = (on: boolean, text: string): string => `<div><p>${text}</p><button type="button" class="dims-fav-btn" `
    + `data-fav-type="plan" data-fav-id="4" aria-pressed="${on}"></button></div>`;

/**
 * The service's answer for the page's one plan.
 *
 * @param {boolean} on Whether it is a favourite.
 * @returns {object}
 */
const answerOf = (on: boolean): object => ({cards: [{id: 4, html: card(on, 'Fresh'), favourite: on ? 1 : 0, tags: []}],
    favourites: true, tagfilters: [], itemclasses: ''});

const star = (): HTMLElement => document.querySelector('.dims-fav-btn') as HTMLElement;
const shown = (): boolean => !(document.querySelector('[data-region="plan-node"]') as HTMLElement).hidden;

/**
 * Let every promise already settled run on.
 *
 * @returns {Promise} Settled after them.
 */
const settled = (): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, 0);
});

/**
 * What the module does as the server answers: the star drawn, and its event sent with its own mark still on.
 *
 * @param {HTMLElement} button The star.
 * @param {boolean} on The state stored.
 * @returns {void}
 */
const stored = (button: HTMLElement, on: boolean): void => {
    button.setAttribute('aria-pressed', String(on));
    button.dispatchEvent(new CustomEvent('block_dimensions/favourite:changed',
        {bubbles: true, detail: {type: 'plan', id: 4, isfavourite: on}}));
    delete button.dataset.favPending;
};

/**
 * Draw the region as core's re-render leaves it, its card written from the server's first one, and start the module.
 *
 * @returns {Promise} Settled once started.
 */
const redraw = async(): Promise<void> => {
    document.body.innerHTML = markup('tool_lp/plans_page');
    document.querySelector('[data-region="plans"]')?.removeAttribute('data-dim-layout');
    const node = document.querySelector('[data-region="plan-node"]') as HTMLElement;
    node.dataset.id = '4';
    node.dataset.userid = '3';
    node.dataset.dimStatus = 'active';
    (node.querySelector('[data-region="dim-comp-extra"]') as HTMLElement).innerHTML = card(false, 'First');
    page.init?.();
    await settled();
};

describe('theme_dimensions/plancards: a star pressed while the cards are asked for', () => {
    beforeEach(async() => {
        answers = [];
        page = load('plancards', CORE);
        window.matchMedia = jest.fn().mockImplementation((query: string) => ({media: query, matches: false}));
        await redraw();
        expect(answers).toHaveLength(1);
        // The page's own answer, so the plan is known; then core draws it again and asks once more.
        answers[0](answerOf(false));
        await settled();
        expect(document.querySelector('[data-region="dim-comp-extra"] p')?.textContent).toBe('Fresh');
    });

    afterEach(() => document.body.replaceChildren());

    /**
     * Draw the region again and ask for its cards once more, as core's next re-render does.
     *
     * @returns {Promise} The answer to give, once asked.
     */
    const again = async(): Promise<(answer: object) => void> => {
        document.body.innerHTML = '';
        await redraw();
        return answers[answers.length - 1];
    };

    it('keeps the state the server stored after they were asked for, and takes the next answer\'s', async() => {
        // Changes that must make it fail: the answer's older star written over the reader's.
        const give = await again();
        const button = star();
        button.dataset.favPending = '1';
        stored(button, true);
        await settled();
        give(answerOf(false));
        await settled();
        expect(document.querySelector('[data-region="dim-comp-extra"] p')?.textContent).toBe('Fresh');
        expect(star().getAttribute('aria-pressed')).toBe('true');
        // The module's mark is not kept with it: a star that carries it takes no press.
        expect(star().dataset.favPending).toBeUndefined();
        // The favourites' own list holds the plan.
        (document.querySelector('[data-action="dim-comp-fav"]') as HTMLElement).click();
        expect(shown()).toBe(true);
    });

    it('leaves the very star whose request is out in the page, so its answer is drawn and heard', async() => {
        // Changes that must make it fail: the star replaced under its own request, whose event then reaches nobody.
        const give = await again();
        const button = star();
        button.dataset.favPending = '1';
        button.focus();
        give(answerOf(false));
        await settled();
        expect(document.querySelector('[data-region="dim-comp-extra"] p')?.textContent).toBe('Fresh');
        expect(star()).toBe(button);
        // Taken out and put back, it would leave the keyboard on the page.
        expect(document.activeElement).toBe(button);
        stored(button, true);
        await settled();
        (document.querySelector('[data-action="dim-comp-fav"]') as HTMLElement).click();
        expect(shown()).toBe(true);
    });
});
