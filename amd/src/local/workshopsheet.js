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
 * The assessment form as a sheet over the work, one step at a time, on a screen too narrow for the two side by side.
 *
 * Core's form never moves and none of its fields is rebuilt: the box core prints around it (.assessment-form) becomes the
 * sheet, by the classes this module writes on the body and scss/workshop_sheet.scss. A step is one of core's own
 * fieldsets, or a row of a grid rubric, which has one fieldset for all of its criteria. What core prints after the
 * fieldsets, its buttons among it, comes with the last step.
 *
 * The sheet is not modal: the work above it stays in reach of the finger and the keyboard. From the width of the two
 * columns up nothing of this is drawn, and what was typed is in the same fields.
 *
 * @module     theme_dimensions/local/workshopsheet
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {eventTypes, notifyFieldValidationFailure} from 'core_form/events';
import {getString, getStrings} from 'core/str';

/** The widths of the sheet, Bootstrap's media-breakpoint-down(lg): the stylesheet's own condition. */
const NARROW = '(max-width: 991.98px)';

/** What the body carries: while the sheet is in use, and while it is open. */
const USED = 'dimensions-workshop-steps';
const OPEN = 'dimensions-workshop-open';

/** A step, or the fieldset around it, that is not the one shown. */
const OFF = 'dimensions-workshop-off';

/** The form at its last step, where what is outside every fieldset shows. */
const LAST = 'dimensions-workshop-last';

/** A criterion, or a field of another step, whose error the server found and the person has answered since. */
const SOLVED = 'dimensions-workshop-solved';

/** The fieldsets core adds to every strategy's own, which are steps but not criteria. */
const EXTRAS = ['id_overallfeedbacksection', 'id_assessmentsettings'];

const REGION = {
    head: '[data-region="workshop-sheet-head"]',
    foot: '[data-region="workshop-sheet-foot"]',
    bar: '[data-region="workshop-sheet-bar"]',
    title: '[data-region="workshop-sheet-title"]',
    position: '[data-region="workshop-sheet-position"]',
    count: '[data-region="workshop-sheet-count"]',
};

const ACTION = {
    open: '[data-action="workshop-sheet-open"]',
    close: '[data-action="workshop-sheet-close"]',
    previous: '[data-action="workshop-sheet-previous"]',
    next: '[data-action="workshop-sheet-next"]',
    error: '[data-action="workshop-sheet-error"]',
};

/**
 * The steps of a form, in its order.
 *
 * @param {HTMLFormElement} form The form.
 * @param {string} rows The selector of a grid rubric's criteria.
 * @returns {Array} One {node, fieldset, criterion, title} per step.
 */
const collect = (form, rows) => [...form.querySelectorAll(':scope > fieldset[id]')].flatMap((fieldset) => {
    const criteria = [...fieldset.querySelectorAll(rows)];
    if (criteria.length) {
        return criteria.map((row) => ({
            node: row,
            fieldset,
            criterion: true,
            title: row.querySelector('[data-region="workshop-criterion-number"]')?.textContent || '',
        }));
    }
    return [{
        node: fieldset,
        fieldset,
        criterion: !EXTRAS.includes(fieldset.id),
        title: fieldset.querySelector('legend')?.textContent.trim() || '',
    }];
});

/**
 * Whether a criterion has its answer: an option in every group of options, or a grade, whose first entry (-1) is none.
 * A criterion with neither (the comments strategy, an aspect worth nothing) is answered by its text.
 *
 * @param {object} step The step.
 * @returns {boolean}
 */
const answered = (step) => {
    const options = [...step.node.querySelectorAll('input[type="radio"]')];
    const grades = [...step.node.querySelectorAll('select')];
    if (options.length || grades.length) {
        return options.every((option) => options.some((other) => other.name === option.name && other.checked))
            && grades.every((grade) => grade.value !== '-1');
    }
    return [...step.node.querySelectorAll('textarea')].some((text) => text.value.trim() !== '');
};

/**
 * Whether a step holds an error that still stands.
 *
 * @param {object} step The step.
 * @returns {boolean}
 */
const failed = (step) => [...step.node.querySelectorAll('.has-danger')].some((field) => !field.closest('.' + SOLVED));

/**
 * Say the error of a grid rubric's row. Core marks the row's options and prints the message only under a chosen one, so
 * the row refused for having none chosen says nothing.
 *
 * @param {object} step The step.
 * @param {string} id The message's id.
 * @returns {Promise<void>}
 */
const explain = async(step, id) => {
    if (step.node === step.fieldset || !failed(step)) {
        return;
    }
    if ([...step.node.querySelectorAll('.invalid-feedback')].some((message) => message.textContent.trim() !== '')) {
        return;
    }
    const message = document.createElement('div');
    message.id = id;
    message.className = 'dimensions-workshop-error';
    message.textContent = await getString('mustchooseone', 'workshopform_rubric');
    step.node.lastElementChild.append(message);
    step.node.setAttribute('aria-describedby', id);
    step.described = id;
};

/**
 * Take back the errors core's rules found in the browser as a step is left: they are asked again when the form is sent,
 * and a hidden one would tell nobody anything. An error of the server stays, and core ignores the call for it.
 *
 * Core marks an editor on what stands for its textarea (theme_boost/form-display-errors: TinyMCE's frame, or an editable
 * box) and goes on listening on the textarea alone.
 *
 * @param {object} step The step.
 */
const forget = (step) => {
    step.node.querySelectorAll('.is-invalid').forEach((marked) => {
        const field = marked.matches('input, select, textarea') ? marked : marked.closest('.fitem')?.querySelector('textarea');
        notifyFieldValidationFailure(field || marked, '');
    });
};

/**
 * Start the sheet of an assessment, where the server printed one.
 *
 * @param {HTMLElement} region The assessment (templates/workshop_assessment.mustache).
 * @param {string} rows The selector of a grid rubric's criteria.
 * @returns {Promise<void>}
 */
export const start = async(region, rows) => {
    const bar = region.querySelector(REGION.bar);
    const box = region.querySelector('.assessment-form');
    const form = box?.querySelector('form.mform');
    const steps = bar && form ? collect(form, rows) : [];
    const criteria = steps.filter((step) => step.criterion);
    if (!criteria.length) {
        return;
    }

    const part = {};
    Object.entries({...REGION, ...ACTION}).forEach(([name, selector]) => {
        part[name] = region.querySelector(selector);
    });
    // The two "next" words: the server printed the one for a step that is not a criterion.
    const next = part.next.textContent;
    // Fetched together, so the later calls answer at once.
    const [nextcriterion] = await getStrings([
        {key: 'workshopnextcriterion', component: 'theme_dimensions'},
        {key: 'workshopcriteriacount', component: 'theme_dimensions', param: {done: 0, total: 0}},
        {key: 'workshopstep', component: 'theme_dimensions', param: {number: 0, total: 0}},
        {key: 'workshoperrorelsewhere', component: 'theme_dimensions', param: 0},
    ]);
    await Promise.all(steps.map((step, i) => explain(step, region.id + '-error-' + i)));

    const narrow = window.matchMedia(NARROW);
    const body = document.body.classList;
    // The fields a rule of the browser refuses now, by the element core marks for each.
    const refused = new Set();
    let current = -1;

    /**
     * The first step with a standing error, the one shown aside when asked.
     *
     * @param {number} aside A step not to look at.
     * @returns {number} Its index, -1 when there is none.
     */
    const firstError = (aside = -1) => steps.findIndex((step, i) => i !== aside && failed(step));

    /**
     * Write what depends on the answers: the count of the bar, and the way to an error in another step.
     *
     * @returns {Promise<void>}
     */
    const refresh = async() => {
        criteria.forEach((step) => {
            // An answer taken away again brings the error back.
            const solved = step.node.querySelector('.has-danger') !== null && answered(step)
                && ![...refused].some((field) => step.node.contains(field));
            step.node.classList.toggle(SOLVED, solved);
            if (step.described && solved) {
                step.node.removeAttribute('aria-describedby');
            } else if (step.described) {
                step.node.setAttribute('aria-describedby', step.described);
            }
        });
        const elsewhere = firstError(current);
        const done = criteria.filter(answered).length;
        const [count, error] = await Promise.all([
            getString('workshopcriteriacount', 'theme_dimensions', {done, total: criteria.length}),
            elsewhere < 0 ? '' : getString('workshoperrorelsewhere', 'theme_dimensions', elsewhere + 1),
        ]);
        part.count.textContent = count;
        part.error.textContent = error;
        part.error.hidden = error === '';
    };

    /**
     * Show one step.
     *
     * @param {number} index The step.
     * @param {boolean} focus Give the focus to its title.
     * @returns {Promise<void>}
     */
    const show = async(index, focus) => {
        if (current !== index && current >= 0) {
            forget(steps[current]);
        }
        current = index;
        const step = steps[index];
        const last = index === steps.length - 1;
        steps.forEach((other) => {
            other.fieldset.classList.toggle(OFF, other.fieldset !== step.fieldset);
        });
        steps.filter((other) => other.node !== other.fieldset).forEach((other) => other.node.classList.toggle(OFF, other !== step));
        form.classList.toggle(LAST, last);
        part.title.textContent = step.title;
        part.previous.hidden = index === 0;
        part.next.hidden = last;
        part.next.textContent = steps[index + 1]?.criterion ? nextcriterion : next;
        form.scrollTop = 0;
        if (focus) {
            part.title.focus({preventScroll: true});
        }
        refresh();
        part.position.textContent = await getString('workshopstep', 'theme_dimensions', {
            number: current + 1, total: steps.length,
        });
    };

    /**
     * Open the sheet at a step.
     *
     * @param {number} index The step.
     * @param {boolean} focus Give the focus to its title.
     */
    const open = (index, focus) => {
        body.add(OPEN);
        show(index, focus);
    };

    /**
     * Close the sheet. What was written stays in the form.
     *
     * @param {boolean} focus Give the focus back to the bar's button.
     */
    const close = (focus) => {
        body.remove(OPEN);
        if (focus) {
            part.open.focus({preventScroll: true});
        }
    };

    /**
     * Open at the first error, with its message in sight.
     *
     * @param {boolean} focus Give the focus to the step's title; core gives it to the field when its own rule failed.
     */
    const openAtError = (focus) => {
        const index = firstError();
        if (index < 0) {
            return;
        }
        open(index, focus);
        const message = [...steps[index].node.querySelectorAll('.invalid-feedback, .dimensions-workshop-error')]
            .find((element) => element.textContent.trim() !== '');
        message?.scrollIntoView({block: 'nearest'});
    };

    /**
     * Follow the width: the sheet below the two columns, core's page from there up.
     */
    const follow = () => {
        // Read before a class changes: what a style hides loses the focus.
        const focused = document.activeElement;
        if (narrow.matches) {
            const writing = steps.findIndex((step) => step.node.contains(focused));
            box.setAttribute('role', 'dialog');
            box.setAttribute('aria-labelledby', part.title.id);
            body.add(USED);
            if (writing >= 0) {
                open(writing, false);
            } else if (!body.contains(OPEN) && firstError() >= 0) {
                openAtError(true);
            }
        } else {
            box.removeAttribute('role');
            box.removeAttribute('aria-labelledby');
            body.remove(USED);
            if (current >= 0 && (part.head.contains(focused) || part.foot.contains(focused))) {
                steps[current].node.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
            }
        }
    };

    box.prepend(part.head);
    box.append(part.foot);
    [part.head, part.foot, bar].forEach((element) => {
        element.hidden = false;
    });

    part.open.addEventListener('click', () => {
        const unanswered = steps.findIndex((step) => step.criterion && !answered(step));
        open(current < 0 ? Math.max(unanswered, 0) : current, true);
    });
    part.close.addEventListener('click', () => close(true));
    part.previous.addEventListener('click', () => show(current - 1, true));
    part.next.addEventListener('click', () => show(current + 1, true));
    part.error.addEventListener('click', () => {
        // None is left for a second click that comes before the button is hidden.
        const index = firstError(current);
        if (index >= 0) {
            show(index, true);
        }
    });

    form.addEventListener('input', refresh);
    form.addEventListener('change', (e) => {
        const step = steps.find((candidate) => candidate.node.contains(e.target));
        const field = e.target.closest('.has-danger');
        // The field that changed and no other of its step: an attachment answers nothing the editor is asked.
        if (step && !step.criterion && field && !refused.has(field)) {
            field.classList.add(SOLVED);
        }
        refresh();
    });
    form.addEventListener(eventTypes.formFieldValidationFailed, (e) => {
        // A rule of the browser speaks of what is written now, whatever was solved before, and core takes it back itself.
        const field = e.target.closest('.fitem');
        if (field && e.detail.message !== '') {
            refused.add(field);
            field.closest('.' + SOLVED)?.classList.remove(SOLVED);
        } else {
            refused.delete(field);
        }
    });
    // Enter on an option sends the form: before the last step that is a refusal, since what is missing is ahead.
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('input[type="radio"]') && narrow.matches && current < steps.length - 1) {
            e.preventDefault();
            show(current + 1, true);
        }
    });
    // On the window: core's rules answer the same event on the form.
    window.addEventListener('submit', (e) => {
        if (e.target === form && e.defaultPrevented && narrow.matches) {
            openAtError(false);
        }
    });
    document.addEventListener('keydown', (e) => {
        // A dialogue or an editor's menu over the sheet has its own Escape.
        if (e.key === 'Escape' && !e.defaultPrevented && narrow.matches && body.contains(OPEN)
                && (e.target === document.body || region.closest('[role="main"]').contains(e.target))
                && !e.target.closest('.tox')) {
            close(true);
        }
    });
    // The navbar's menus and the drawers open under the sheet.
    document.addEventListener('click', (e) => {
        if (body.contains(OPEN) && narrow.matches && e.target.closest('.navbar, .drawer-toggler')) {
            close(false);
        }
    });
    // A page taken back from the history has its fields filled after this module ran.
    window.addEventListener('pageshow', refresh);
    narrow.addEventListener('change', follow);

    follow();
    await refresh();
};
