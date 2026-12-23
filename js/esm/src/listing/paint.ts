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
 * The showcase listing's painters: how both clients put a web service's answer onto the page the server drew.
 *
 * Every word and count is the answer's; a row is rendered through the server's card template into list items
 * never diffed inside; a painter of the line's controls asks drawnByLine() and tells the component instead.
 * The two counters of the document live here, one listing per page. Imported by the visitor's page: nothing
 * here may call a web service, read the session or write a mark on the body.
 *
 * @module     theme_dimensions/listing/paint
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from '@moodle/lms/core/pending';
import {load} from '../amd';
import {markTitles} from '../areas/mark';
import {CHIP_PERIOD, PARAM, SCOPE, groupOf, isPrice, isPriceOrder, orderOf, withPanel} from './address';
import type {ListingState} from './address';
import {LINE, LISTING, SELECTORS} from './events';
import {drawnByLine, filterGroupsShown, tellCalendar, tellLine} from './mounts';
import type {Option} from './mounts';

/** The card partial: one template, one row schema, page one and every later page. */
const CARD_TEMPLATE = 'theme_dimensions/category_card';

/** How many pages one document appends before paging goes back to the server's link: it bounds the DOM. */
const PAGE_WINDOW = 10;

/** The width below which the tree is a disclosure: the stylesheet's md breakpoint (category_scss_test). */
const TREE_PHONE = '(max-width: 767.98px)';

/** A facet of an answer: its options, and the "any" triple beside them, value zero. */
type Facet = {name: string, anyid: string, anylabel: string, anychecked?: boolean, options?: Option[]};

/** A chip of the row under the filter line, as the answer's builder writes it. */
type Chip = {param: string, label: string, url: string, removelabel?: string};

/** The parts of a rows answer the painters read; both web services return this shape. */
export type Answer = {
    statusgroup?: {options?: Option[]} | null,
    facets?: Facet[],
    pricefacets?: Facet[],
    favourites?: {available?: boolean, pressed?: boolean, count?: number | string} | null,
    filtercount?: number | string,
    filtercountlabel?: string,
    countnumber?: string,
    countline?: string,
    seeallurl?: string,
    hasfilters?: boolean,
    chips?: Chip[],
    clearall?: boolean,
    nexturl?: string,
    hasmore?: boolean,
    total?: number | string,
};

/** How many pages have been appended into this document. */
let appended = 0;

/** Where the number goes in the Filters panel's "Show" sentence: category_toolbar::SHOW_PLACEHOLDER. */
const SHOW_NUMBER = '{n}';

/** Where the period goes in the date button's name: category_toolbar::PERIOD_PLACEHOLDER. */
const PERIOD_SENTENCE = '{period}';

/** How many times the count line has been rewritten, so a repeat still announces. */
let announcements = 0;

/**
 * The element a delegated event happened inside, or null.
 *
 * @param {Event} event The event.
 * @param {string} selector The selector to look for.
 * @returns {HTMLElement|null}
 */
export const closestOf = (event: Event, selector: string): HTMLElement | null => {
    const target = event.target;
    if (!(target instanceof Element)) {
        return null;
    }
    return target.closest<HTMLElement>(selector);
};

/** The View button's icon for each view, as category_toolbar draws it. */
const VIEW_ICONS: Record<string, string> = {cards: 'fa-border-all', list: 'fa-list'};

/**
 * Paint the view onto the container, the View menu's two items and its button's icon. No preference, no address.
 *
 * @param {HTMLElement} root The listing section.
 * @param {string} view Either cards or list.
 * @returns {void}
 */
export const paintView = (root: HTMLElement, view: string): void => {
    root.classList.toggle('dim-vitrine--cards', view === 'cards');
    root.classList.toggle('dim-vitrine--list', view === 'list');
    root.querySelectorAll<HTMLButtonElement>(SELECTORS.viewbutton).forEach((button) => {
        if (!drawnByLine(button)) {
            button.setAttribute('aria-checked', button.value === view ? 'true' : 'false');
        }
    });
    const icon = root.querySelector<HTMLElement>(SELECTORS.viewicon);
    if (icon && !drawnByLine(icon)) {
        icon.className = `fa ${VIEW_ICONS[view] || VIEW_ICONS.cards}`;
    }
    tellLine(root, LINE.state, {view: view});
    document.dispatchEvent(new CustomEvent(LISTING.view, {detail: {view: view}}));
};

/**
 * Mark the tree entry the listing is narrowed to, and unmark every other.
 *
 * A loop over every link, never "unmark the old, mark the new", which leaves two marks the first time a
 * repaint and a press disagree about the old one. With no category chosen the page's own entry is marked.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} state The calling client's state.
 * @returns {void}
 */
export const markTree = (root: HTMLElement, state: ListingState): void => {
    root.querySelectorAll<HTMLElement>(SELECTORS.treelink).forEach((link) => {
        const id = Number(link.dataset.categoryid);
        const on = state.cat === 0 ? id === state.categoryid : id === state.cat;
        link.classList.toggle('dim-tree__link--on', on);
        if (on) {
            link.setAttribute('aria-current', 'true');
        } else {
            link.removeAttribute('aria-current');
        }
    });
};

/**
 * Put the period back onto both spellings of the control: the calendar and the two fields.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} state The calling client's state.
 * @returns {void}
 */
export const paintDates = (root: HTMLElement, state: ListingState): void => {
    tellCalendar(root.querySelector(SELECTORS.daterange), state);
    const fields = root.querySelector(SELECTORS.dateinputs);
    if (!fields) {
        return;
    }
    const inputs = fields.querySelectorAll<HTMLInputElement>('input[type="date"]');
    inputs.forEach((input) => {
        if (input.name === PARAM.from) {
            input.value = state.datefrom;
        } else if (input.name === PARAM.to) {
            input.value = state.dateto;
        }
    });
};

/**
 * Put the favourites toggle in a pressed or released state: its attribute, its glyph and its field.
 *
 * @param {HTMLElement} root The listing section.
 * @param {boolean} on Whether the toggle is on.
 * @returns {void}
 */
export const paintFavToggle = (root: HTMLElement, on: boolean): void => {
    const field = root.querySelector<HTMLInputElement>(SELECTORS.favfield);
    if (field) {
        field.disabled = !on;
    }
    const star = root.querySelector<HTMLButtonElement>(SELECTORS.star);
    if (!star || drawnByLine(star)) {
        tellLine(root, LINE.state, {fav: Boolean(on)});
        return;
    }
    star.setAttribute('aria-pressed', on ? 'true' : 'false');
    star.value = on ? '0' : '1';
    const glyph = star.querySelector('.fa-star');
    if (glyph) {
        glyph.classList.toggle('fa-solid', on);
        glyph.classList.toggle('fa-regular', !on);
    }
};

/**
 * Show the search's eraser exactly while the field holds text.
 *
 * @param {HTMLElement} root The listing section.
 * @returns {void}
 */
export const paintEraser = (root: HTMLElement): void => {
    const search = root.querySelector<HTMLInputElement>(SELECTORS.search);
    const eraser = root.querySelector<HTMLElement>(SELECTORS.eraser);
    // The component's eraser follows its own field.
    if (search && eraser && !drawnByLine(eraser)) {
        eraser.hidden = search.value === '';
    }
};

/**
 * Paint the organisation onto the Organise menu - the chosen item of "Group by" and of "Sort by" - and onto the
 * form's two hidden fields that carry it (category_toolbar's organise_fields()).
 *
 * The menu is a frame the line's component adopts, so it stays the listing's to paint, drawn or not.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} state The calling client's state.
 * @returns {void}
 */
export const paintOrganise = (root: HTMLElement, state: ListingState): void => {
    const chosen: Record<string, string> = {[PARAM.group]: groupOf(state), [PARAM.sort]: orderOf(state)};
    root.querySelectorAll<HTMLButtonElement>(SELECTORS.organiseitem).forEach((item) => {
        item.setAttribute('aria-checked', chosen[item.name] === item.value ? 'true' : 'false');
    });
    root.querySelectorAll<HTMLInputElement>(SELECTORS.organisefield).forEach((field) => {
        field.value = chosen[field.name] || '';
    });
};

/**
 * Offer the two price orders in "Sort by" exactly while the answer offers the price facet, the one decision the server
 * takes for both (page_result::$prices): an answer carrying the price group offers them.
 *
 * Items the page does not offer are kept in the toolbar's inert shelf (`<template>`, priceorders), never hidden in the
 * menu: a hidden item would still be one of the menu's arrow stops. They are MOVED between the shelf and the end of
 * "Sort by", never cloned, so a page drawn with them and a page drawn without them work alike.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} state The calling client's state, whose order the items are checked against.
 * @param {object} response The rows response.
 * @returns {void}
 */
export const paintPriceOrders = (root: HTMLElement, state: ListingState, response: Answer): void => {
    const group = root.querySelector<HTMLElement>(`${SELECTORS.organisegroup}[data-name="${PARAM.sort}"]`);
    if (!group || !Array.isArray(response.pricefacets)) {
        return;
    }
    const offered = response.pricefacets.length > 0;
    const shown = Array.from(group.querySelectorAll<HTMLButtonElement>(SELECTORS.organiseitem))
        .filter((item) => isPriceOrder(item.value));
    let shelf = root.querySelector<HTMLTemplateElement>(SELECTORS.priceorders);
    if (offered && !shown.length && shelf) {
        group.append(...Array.from(shelf.content.childNodes));
    } else if (!offered && shown.length) {
        if (!shelf) {
            shelf = document.createElement('template');
            shelf.dataset.region = 'dim-price-orders';
            group.after(shelf);
        }
        shelf.content.append(...shown);
    }
    paintOrganise(root, state);
};

/**
 * The price facet an answer kept: its picked option, '' where it carries the group with "All" picked or no group at all
 * (the server dropped the facet, or never offered it), and null for an answer that does not speak of the price.
 *
 * @param {object} response The rows response.
 * @returns {string|null}
 */
export const priceAnswered = (response: Answer): string | null => {
    if (!Array.isArray(response.pricefacets)) {
        return null;
    }
    const facet = response.pricefacets[0];
    const picked = facet ? (facet.options || []).find((option) => option.checked) : undefined;
    const value = picked ? String(picked.value) : '';
    return isPrice(value) ? value : '';
};

/**
 * Put a state back onto the controls, after the reader moved through their history.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} state The calling client's state.
 * @returns {void}
 */
export const paintControls = (root: HTMLElement, state: ListingState): void => {
    tellLine(root, LINE.state, {query: state.query, chip: state.chip, fav: Boolean(state.fav), view: state.view});
    const search = root.querySelector<HTMLInputElement>(SELECTORS.search);
    if (search && !drawnByLine(search)) {
        search.value = state.query;
    }
    paintEraser(root);
    root.querySelectorAll<HTMLElement>(SELECTORS.group).forEach((fieldset) => {
        if (drawnByLine(fieldset)) {
            return;
        }
        const name = fieldset.dataset.name || '';
        let current = String(state.filters[name.slice(PARAM.fieldprefix.length)] || 0);
        if (name === PARAM.chip) {
            current = state.chip;
        } else if (name === PARAM.price) {
            current = state.price || '0';
        }
        fieldset.querySelectorAll<HTMLInputElement>('input[type="radio"]').forEach((input) => {
            input.checked = input.value === current;
        });
    });
    paintOrganise(root, state);
    paintFavToggle(root, state.fav);
    paintDates(root, state);
    markTree(root, state);
    paintView(root, state.view);
};

/**
 * Bring the favourites toggle in line with an answer: whether it is pressed, and the number in its name.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} response The rows response.
 * @returns {void}
 */
export const paintFavourites = (root: HTMLElement, response: Answer): void => {
    const toggle = response.favourites;
    if (!toggle || !toggle.available) {
        return;
    }
    paintFavToggle(root, Boolean(toggle.pressed));
    const count = root.querySelector(SELECTORS.favcount);
    if (count && !drawnByLine(count)) {
        count.textContent = String(Number(toggle.count) || 0);
    }
};

/**
 * Rewrite the badge on the Filter summary, the one number a collapsed panel still shows.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} response The rows response.
 * @returns {void}
 */
export const paintFilterBadge = (root: HTMLElement, response: Answer): void => {
    const badge = root.querySelector<HTMLElement>(SELECTORS.filterbadge);
    if (!badge || drawnByLine(badge)) {
        return;
    }
    const count = Number(response.filtercount || 0);
    const number = badge.querySelector(SELECTORS.filterbadgenumber);
    if (number) {
        number.textContent = String(count);
    }
    const label = badge.querySelector(SELECTORS.filterbadgelabel);
    if (label) {
        label.textContent = response.filtercountlabel || '';
    }
    badge.hidden = count === 0;
};

/**
 * Rewrite the live count, in a way a screen reader announces even when the sentence repeats.
 *
 * A live region speaks only when its text changes, and the same sentence after a filter that left the same
 * numbers is the case a reader most needs told: a counter of zero-width spaces after it makes every pass differ.
 * Every word is the answer's: the number, the sentence, "See all as a list", and the automatic opening's note,
 * which every answer takes away. The sentence is visually hidden wherever the bar's count says what it says,
 * and shown where it says where the results lie across the areas, which is exactly when the answer offers
 * "See all as a list" (the template's own condition). The same number goes to the bar's count on a line the
 * server drew (the line's component is told it otherwise, tellAnswer()) and into the "Show" of the Filters panel
 * and of the date layer, through the sentence the server wrote with {n} in the number's place.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} response The rows response: countnumber, countline and seeallurl.
 * @returns {void}
 */
export const paintCount = (root: HTMLElement, response: Answer): void => {
    const number = response.countnumber || '';
    const total = root.querySelector(SELECTORS.total);
    if (total && !drawnByLine(total)) {
        total.textContent = number;
    }
    root.querySelectorAll<HTMLElement>(`${SELECTORS.filtersshow}, ${SELECTORS.periodshow}`).forEach((show) => {
        const template = show.dataset.dimTemplate || '';
        if (template.indexOf(SHOW_NUMBER) >= 0) {
            show.textContent = template.split(SHOW_NUMBER).join(number);
        }
    });
    const url = response.seeallurl || '';
    const line = root.querySelector(SELECTORS.count);
    if (!line) {
        return;
    }
    line.classList.toggle('visually-hidden', url === '');
    const bold = line.querySelector(SELECTORS.countnumber);
    if (bold) {
        bold.textContent = number;
    }
    const text = line.querySelector(SELECTORS.counttext);
    if (text) {
        announcements += 1;
        const marker = document.createElement('span');
        marker.className = 'visually-hidden';
        marker.textContent = '​'.repeat((announcements % 3) + 1);
        text.replaceChildren(document.createTextNode(response.countline || ''), marker);
    }
    // "See all as a list" and the automatic opening's note follow the chips in the row, outside the sentence.
    const seeall = root.querySelector<HTMLElement>(SELECTORS.seeall);
    if (seeall) {
        const link = seeall.querySelector('a');
        if (link && url !== '') {
            link.href = url;
        }
        seeall.hidden = url === '';
    }
    const note = root.querySelector<HTMLElement>(SELECTORS.countnote);
    if (note) {
        note.hidden = true;
    }
};

/**
 * Build one pill - the input and its label - with the markup the toolbar template writes.
 *
 * @param {HTMLElement} track The pill track of the group.
 * @param {string} name The radio group's name.
 * @param {object} option The option the server returned.
 * @returns {object} The input and the label, keyed input and label.
 */
const createPill = (track: HTMLElement, name: string, option: Option): {input: HTMLInputElement, label: HTMLLabelElement} => {
    const input = document.createElement('input');
    input.type = 'radio';
    input.className = 'dim-pill__input visually-hidden';
    input.name = name;
    input.id = option.id;
    input.value = String(option.value);
    const label = document.createElement('label');
    label.className = 'dim-pill';
    label.htmlFor = option.id;
    label.append(document.createTextNode(option.label + ' '));
    const count = document.createElement('span');
    count.className = 'dim-pill__count';
    count.dataset.region = 'dim-pill-count';
    label.append(count);
    track.append(input, label);
    return {input: input, label: label};
};

/**
 * Bring one radio group in line with what the server would have rendered for this request.
 *
 * Updated in place rather than replaced, so focus and the native radio behaviour survive a filter change.
 *
 * @param {HTMLElement|null} fieldset The group's fieldset, or null when this page has no such group.
 * @param {string} name The radio group's name.
 * @param {Array} options The options of this request.
 * @returns {void}
 */
const paintGroup = (fieldset: HTMLElement | null, name: string, options: Option[]): void => {
    if (!fieldset || !options.length) {
        // No options: the state sort was switched off under the page, which still draws its group.
        return;
    }
    const track = fieldset.querySelector<HTMLElement>(SELECTORS.pilltrack) || fieldset;
    const inputs = new Map<string, HTMLInputElement>();
    const labels = new Map<string, HTMLLabelElement>();
    track.querySelectorAll<HTMLInputElement>('input[type="radio"]').forEach((input) => inputs.set(input.value, input));
    track.querySelectorAll<HTMLLabelElement>('label').forEach((label) => labels.set(label.htmlFor, label));
    const seen = new Set<string>();
    const ordered: HTMLElement[] = [];
    options.forEach((option) => {
        const value = String(option.value);
        seen.add(value);
        let input = inputs.get(value);
        let label = input ? labels.get(input.id) : undefined;
        if (!input || !label) {
            const made = createPill(track, name, option);
            input = made.input;
            label = made.label;
        }
        input.hidden = false;
        input.checked = Boolean(option.checked);
        label.hidden = false;
        ordered.push(input, label);
        const count = label.querySelector<HTMLElement>(SELECTORS.pillcount);
        if (count) {
            count.textContent = option.hascount ? String(option.count) : '';
            count.hidden = !option.hascount;
        }
    });
    /* A pill that was absent and comes back is created last, and the group is drawn in the answer's order:
       move only what is out of place, so the focused radio is never detached. */
    let previous: ChildNode | null = null;
    const head = Array.from(track.children).find((child) => child.matches('input[type="radio"], label'));
    let expected: ChildNode | null = head || null;
    ordered.forEach((node) => {
        expected = previous ? previous.nextSibling : expected;
        if (node !== expected) {
            track.insertBefore(node, expected);
        }
        previous = node;
    });
    inputs.forEach((input, value) => {
        if (seen.has(value)) {
            return;
        }
        input.hidden = true;
        input.checked = false;
        const label = labels.get(input.id);
        if (label) {
            label.hidden = true;
        }
    });
};

/**
 * Split the answer's status group between the line's scope and the panel's "More statuses", and paint both.
 *
 * @param {HTMLElement|null} scope The scope's fieldset, or null when the line draws none.
 * @param {HTMLElement|null} more The "More statuses" fieldset, or null.
 * @param {Array} options The status group's options of this request.
 * @returns {void}
 */
const paintStatus = (scope: HTMLElement | null, more: HTMLElement | null, options: Option[]): void => {
    if (!options.length) {
        return;
    }
    /**
     * Whether an option belongs to the line's scope.
     *
     * @param {object} option The option.
     * @returns {boolean}
     */
    const isScope = (option: Option): boolean => SCOPE.indexOf(String(option.value)) >= 0;
    /**
     * Where an option stands in SCOPE's order: the scope is drawn in that order whatever order the answer lists it in.
     *
     * @param {object} option The option.
     * @returns {number}
     */
    const rank = (option: Option): number => SCOPE.indexOf(String(option.value));
    paintGroup(scope, PARAM.chip, options.filter(isScope).sort((a, b) => rank(a) - rank(b)));
    if (!more) {
        return;
    }
    const others = options.filter((option) => !isScope(option));
    if (others.length) {
        paintGroup(more, PARAM.chip, others);
    } else {
        more.querySelectorAll<HTMLInputElement>('input[type="radio"]').forEach((input) => {
            input.hidden = true;
            input.checked = false;
            const label = more.querySelector<HTMLElement>('label[for="' + input.id + '"]');
            if (label) {
                label.hidden = true;
            }
        });
    }
    more.hidden = others.length === 0;
};

/**
 * Bring every group of the toolbar in line with the response.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} response The rows response.
 * @returns {void}
 */
export const paintGroups = (root: HTMLElement, response: Answer): void => {
    const groups = new Map<string, HTMLElement>();
    root.querySelectorAll<HTMLElement>(SELECTORS.group).forEach((fieldset) => {
        // The component's scope is told by tellAnswer(), and left out here: paintStatus() then paints "More statuses" alone.
        if (drawnByLine(fieldset)) {
            return;
        }
        // The state chip is two fieldsets of one radio group: the line's scope and the panel's "More statuses".
        const name = fieldset.dataset.name || '';
        groups.set(name === PARAM.chip ? name + ':' + (fieldset.dataset.role || '') : name, fieldset);
    });
    if (response.statusgroup) {
        paintStatus(groups.get(PARAM.chip + ':scope') || null, groups.get(PARAM.chip + ':more') || null,
            response.statusgroup.options || []);
    }
    /* The price group is drawn on every flat page that could offer it, hidden while the page offers no price (the
       toolbar's priceshell): it is shown exactly when the answer carries it, and hidden with "All" picked when the
       server dropped it, so no stale count or picked option stays in sight, in the suggestions or in the Filters count. */
    const price = groups.get(PARAM.price);
    if (price && Array.isArray(response.pricefacets)) {
        price.hidden = response.pricefacets.length === 0;
        if (price.hidden) {
            price.querySelectorAll<HTMLInputElement>('input[type="radio"]').forEach((input) => {
                input.checked = input.value === '0';
            });
        }
    }
    // The price facet is one more group of the same shape, after the fields (category_toolbar::price_groups()).
    (response.facets || []).concat(response.pricefacets || []).forEach((facet) => {
        // A facet's "all" is the any* triple beside its options, put back at their head or the pass hides it.
        const any: Option = {
            id: facet.anyid,
            value: 0,
            label: facet.anylabel,
            count: null,
            hascount: false,
            checked: Boolean(facet.anychecked),
        };
        paintGroup(groups.get(facet.name) || null, facet.name, [any].concat(facet.options || []));
    });
};

/**
 * Hide the Filters control while its panel holds no group, and shut the panel it takes away.
 *
 * Called after paintGroups(), on the groups it wrote. The control the component draws is told the same fact by
 * tellAnswer() instead. Its badge, its foot and the suggestions need nothing here: the badge counts what the
 * groups hold, the foot is inside the panel, and a suggestion presses an option, not the control.
 *
 * @param {HTMLElement} root The listing section.
 * @returns {void}
 */
export const paintFiltersControl = (root: HTMLElement): void => {
    const control = root.querySelector<HTMLDetailsElement>(SELECTORS.filters);
    if (!control || drawnByLine(control)) {
        return;
    }
    const shown = filterGroupsShown(root);
    control.hidden = !shown;
    if (!shown) {
        control.open = false;
    }
};

/**
 * Build one chip of the row under the filter line, with the markup the server's category_chip writes.
 *
 * @param {object} chip The answer's chip: param, label, url and removelabel.
 * @returns {HTMLElement} The link.
 */
const createChip = (chip: Chip): HTMLAnchorElement => {
    const link = document.createElement('a');
    link.className = 'dim-chip';
    link.href = withPanel(chip.url);
    link.dataset.action = 'dim-chip-remove';
    link.dataset.param = chip.param;
    link.append(document.createTextNode(chip.label + ' '));
    const cross = document.createElement('i');
    cross.className = 'fa fa-xmark';
    cross.setAttribute('aria-hidden', 'true');
    const name = document.createElement('span');
    name.className = 'visually-hidden';
    name.textContent = chip.removelabel || '';
    link.append(cross, name);
    return link;
};

/**
 * Bring a holder's chips in line with an answer's. A chip still in force keeps its node, untouched but for its address:
 * an answer may land between a press and its release, and a chip drawn anew, or taken out of the page and put back,
 * is no longer what was pressed, so the browser gives its click to neither.
 *
 * amd/src/local/chiprow.js does the same for the competency pages' AMD scripts.
 *
 * @param {Element} holder What holds the chips.
 * @param {Array} chips The chips it should hold, in order.
 * @returns {void}
 */
const settleChips = (holder: Element, chips: Chip[]): void => {
    const drawn = Array.from(holder.querySelectorAll<HTMLAnchorElement>(':scope > a'));
    const links = chips.map((chip) => {
        const at = drawn.findIndex((link) => link.dataset.param === chip.param
            && link.firstChild?.textContent?.trim() === chip.label.trim());
        if (at < 0) {
            return createChip(chip);
        }
        const [kept] = drawn.splice(at, 1);
        kept.href = withPanel(chip.url);
        return kept;
    });
    drawn.forEach((link) => link.remove());
    links.forEach((link, index) => {
        if (holder.children[index] !== link) {
            holder.insertBefore(link, holder.children[index] || null);
        }
    });
};

/**
 * Bring the date button in line with an answer's period chip: its name and its dot on a line the server drew (the
 * line's component is told the chip's sentence otherwise, tellAnswer()), and the address of the layer's "Clear
 * period", which is the chip's own: the listing with both bounds dropped and everything else kept.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object|null} chip The answer's period chip, or null where no period is set.
 * @returns {void}
 */
export const paintDateButton = (root: HTMLElement, chip: Chip | null): void => {
    const button = root.querySelector<HTMLElement>(SELECTORS.periodbutton);
    if (button && !drawnByLine(button)) {
        const template = button.dataset.dimTemplate || '';
        const name = chip && template.indexOf(PERIOD_SENTENCE) >= 0
            ? template.split(PERIOD_SENTENCE).join(chip.label)
            : button.getAttribute('data-dim-tip') || '';
        button.setAttribute('aria-label', name);
        const dot = button.querySelector<HTMLElement>(SELECTORS.perioddot);
        if (dot) {
            dot.hidden = chip === null;
        }
    }
    const clear = root.querySelector<HTMLAnchorElement>(SELECTORS.periodclear);
    if (clear && chip) {
        clear.href = withPanel(chip.url);
    }
};

/**
 * Bring the row under the filter line in line with an answer: whether it shows, its chips, "Clear all".
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} response The rows response.
 * @returns {void}
 */
export const paintChips = (root: HTMLElement, response: Answer): void => {
    const row = root.querySelector(SELECTORS.chiprow);
    if (!row) {
        return;
    }
    const narrowed = Boolean(response.hasfilters);
    row.classList.toggle('dim-line__chips--rest', !narrowed);
    // The Filters panel's "Clear filters" is the clear link by another name, offered while anything narrows.
    const panelclear = root.querySelector<HTMLElement>(SELECTORS.filtersclear);
    if (panelclear) {
        panelclear.hidden = !narrowed;
    }
    const chips = response.chips || [];
    const list = row.querySelector(SELECTORS.chiplist);
    if (list) {
        settleChips(list, chips.filter((chip) => chip.param !== CHIP_PERIOD));
    }
    const periods = chips.filter((chip) => chip.param === CHIP_PERIOD);
    const period = row.querySelector(SELECTORS.rangepill);
    if (period) {
        settleChips(period, periods);
    }
    const clear = row.querySelector<HTMLElement>(SELECTORS.clear);
    if (clear) {
        clear.hidden = !response.clearall;
    }
    paintDateButton(root, periods.length ? periods[0] : null);
};

/**
 * Let a batch of freshly inserted rows fade in.
 *
 * A row is inserted under the enter class (`opacity: 0`): unrevealed, it is in the document and invisible. Two
 * frames, because an element transitions from the style it was laid out with. Held as pending JavaScript:
 * WebDriver reads an element at opacity 0 as not displayed.
 *
 * @param {Array} items The list items just inserted.
 * @returns {void}
 */
const reveal = (items: HTMLElement[]): void => {
    const pending = new Pending('theme_dimensions/listing:reveal');
    window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
        items.forEach((item) => item.classList.remove('dim-vitrine__item--enter'));
        // The stylesheet's duration, read rather than restated: none under reduced motion.
        const fade = items.length ? parseFloat(window.getComputedStyle(items[0]).transitionDuration) * 1000 : 0;
        window.setTimeout(() => pending.resolve(), fade || 0);
    }));
};

/**
 * A badge's content hash in the theme's badge route: publicfiles::hashed_url(), `.../badge/<course>/<contenthash>/`.
 *
 * With slash arguments off core spells that path encoded in the query string, which this does not read: those crests
 * keep the address their card was given.
 */
const CREST_HASH = /\/theme_dimensions\/badge\/\d+\/([0-9a-f]{40})\//;

/** A crest of a card context, as category_card::crests() writes it. */
type Crest = {url: string, alt: string};

/**
 * Point the crests of the cards about to be drawn at an address of the same picture the document has already loaded.
 *
 * The server names each picture once per answer (local\landing\badgeurls), but a later page is another answer, whose
 * first course with that picture mints another address, and the browser keys its cache by address. Only an image that
 * has loaded (it has a natural width) lends its address: that is the proof the route served it to this reader. Read
 * before the grid changes, so a replace reuses the pictures it is about to remove.
 *
 * @param {Array} cards The card contexts.
 * @param {ParentNode} scope Where the loaded crests are looked for.
 * @returns {Array} The card contexts, each crest whose picture the document holds named by the document's address.
 */
export const shareCrests = (cards: object[], scope: ParentNode = document): object[] => {
    const loaded = new Map<string, string>();
    scope.querySelectorAll<HTMLImageElement>(SELECTORS.crest).forEach((image) => {
        const hash = CREST_HASH.exec(image.src)?.[1];
        if (hash !== undefined && image.naturalWidth > 0 && !loaded.has(hash)) {
            loaded.set(hash, image.src);
        }
    });
    if (!loaded.size) {
        return cards;
    }
    return cards.map((card) => {
        const badges = (card as {badges?: Crest[]}).badges;
        if (!Array.isArray(badges) || !badges.length) {
            return card;
        }
        const shared = badges.map((badge) => {
            const hash = CREST_HASH.exec(badge.url)?.[1];
            const known = hash === undefined ? undefined : loaded.get(hash);
            return known === undefined ? badge : {...badge, url: known};
        });
        return {...card, badges: shared};
    });
};

/**
 * Render the returned rows into list items, through the server's own card template.
 *
 * The items are inserted in ONE call, into a holder the caller then empties into the grid: each insertion
 * announces its node to core's filter event, and Boost's `enableTooltips()` answers every announced node with a
 * `document` keydown listener it never removes, so one insertion per card left a listener per card for the
 * rest of the page (the panel's transplant announces its holder once the same way). A crest whose picture the document
 * already loaded is drawn by that address ({@see shareCrests}).
 *
 * @param {Array} cards The card contexts.
 * @returns {Promise} Resolving to the list items, in order.
 */
export const renderCards = async(cards: object[]): Promise<HTMLElement[]> => {
    const Templates = await load('core/templates');
    const rendered = await Promise.all(shareCrests(cards).map((card) => Templates.renderForPromise(CARD_TEMPLATE, card)));
    if (!rendered.length) {
        return [];
    }
    const holder = document.createElement('ul');
    const html = rendered.map((result) => `<li class="dim-vitrine__item dim-vitrine__item--enter">${result.html}</li>`);
    const js = rendered.map((result) => result.js).filter((one) => one.trim() !== '');
    Templates.appendNodeContents(holder, html.join(''), js.join(';\n'));
    return Array.from(holder.children) as HTMLElement[];
};

/**
 * Give the load more button its label and its enabled state back.
 *
 * @param {HTMLElement|null} more The load more button.
 * @returns {void}
 */
export const restoreMore = (more: HTMLButtonElement | null): void => {
    if (!more) {
        return;
    }
    more.disabled = false;
    more.textContent = more.dataset.label || more.textContent;
};

/**
 * Move focus after an append, so a keyboard reader is never dropped onto the document body.
 *
 * The restore comes first: a disabled button is not focusable, so focusing it before re-enabling it is a
 * silent no-op that leaves the reader at the top of the document.
 *
 * @param {HTMLElement|null} more The load more button.
 * @param {HTMLElement|null} next The continue link.
 * @param {HTMLElement|null} first The first newly appended row.
 * @returns {void}
 */
const focusAfterAppend = (more: HTMLButtonElement | null, next: HTMLElement | null, first: HTMLElement | null): void => {
    if (more && !more.hidden) {
        restoreMore(more);
        more.focus();
        return;
    }
    if (next && !next.hidden) {
        next.focus();
        return;
    }
    if (first) {
        const title = first.querySelector<HTMLElement>(SELECTORS.cardtitle);
        if (title) {
            title.focus();
            return;
        }
        first.tabIndex = -1;
        first.focus();
    }
};

/**
 * Bring the pager region in line: the numbered bar off, then the button or the link, never both.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} response The rows response.
 * @param {boolean} append Whether this response was appended rather than replacing the grid.
 * @param {HTMLElement|null} first The first newly appended row, for focus.
 * @returns {void}
 */
export const paintPager = (root: HTMLElement, response: Answer, append: boolean, first: HTMLElement | null): void => {
    const bar = root.querySelector<HTMLElement>(SELECTORS.pagerbar);
    if (bar) {
        bar.hidden = true;
    }
    const more = root.querySelector<HTMLButtonElement>(SELECTORS.loadmore);
    const next = root.querySelector<HTMLAnchorElement>(SELECTORS.nextpage);
    const closed = appended >= PAGE_WINDOW;
    if (next) {
        if (response.nexturl) {
            next.href = response.nexturl;
        }
        next.hidden = !(response.hasmore && closed);
    }
    if (more) {
        more.hidden = !response.hasmore || closed;
    }
    if (append) {
        focusAfterAppend(more, next, first);
    }
};

/**
 * Put the rows of a response into the course grid: appended, or replacing what was there.
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} state The calling client's state; its query marks the rows.
 * @param {HTMLElement} grid The course grid.
 * @param {Array} items The list items just rendered.
 * @param {boolean} append Whether to append them rather than replace the grid.
 * @param {Function|null} discard Called with each card a replace discards, before it goes; null for none.
 * @returns {void}
 */
export const paintGrid = (
    root: HTMLElement,
    state: ListingState,
    grid: HTMLElement,
    items: HTMLElement[],
    append: boolean,
    discard: ((card: HTMLElement) => void) | null,
): void => {
    if (append) {
        appended += 1;
        grid.append(...items);
    } else {
        appended = 0;
        if (discard) {
            grid.querySelectorAll<HTMLElement>(SELECTORS.card).forEach((card) => discard(card));
        }
        grid.replaceChildren(...items);
    }
    reveal(items);
    // The searched term, marked in the titles of the rows just drawn; an append marks its own.
    items.forEach((item) => markTitles(item, state.query));
    const empty = root.querySelector<HTMLElement>(SELECTORS.empty);
    grid.hidden = grid.childElementCount === 0;
    if (empty) {
        empty.hidden = !grid.hidden;
    }
};

/**
 * Show the courses sitting directly in the category, and the link to them, exactly when one matches. A page whose areas
 * then have nothing to show gets the section back, for its own "nothing here" ({@see ../areas/posters fitAreas}).
 *
 * @param {HTMLElement} root The listing section.
 * @param {object} response The rows response.
 * @returns {void}
 */
export const paintDirect = (root: HTMLElement, response: Answer): void => {
    const direct = root.querySelector<HTMLElement>(SELECTORS.direct);
    if (!direct || !root.querySelector(SELECTORS.areas)) {
        return;
    }
    const none = Number(response.total) === 0;
    direct.hidden = none;
    const skip = root.querySelector<HTMLElement>(SELECTORS.directskip);
    if (skip) {
        skip.hidden = none;
    }
};

/**
 * Close the tree's disclosure on a phone, and keep it usable when the width changes under it.
 *
 * @param {HTMLElement} root The listing section.
 * @returns {void}
 */
export const armTreebox = (root: HTMLElement): void => {
    const box = root.querySelector<HTMLDetailsElement>(SELECTORS.treebox);
    if (!box) {
        return;
    }
    const phone = window.matchMedia(TREE_PHONE);
    box.open = !phone.matches;
    phone.addEventListener('change', (event) => {
        box.open = !event.matches;
    });
};
