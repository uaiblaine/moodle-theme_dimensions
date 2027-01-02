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
 * The person header of a competency page, kept in line with what core draws again under it.
 *
 * Core's scripts answer an action by rendering a template from its own context and replacing a region of the page, and
 * know nothing of the header over it (theme_dimensions/competency_person), which would go on stating the old figures.
 * After every change of the page's content this module reads what the region says now and writes it into the header:
 *
 * - a plan's page: its status and its counts, from the region's own attributes, and its name and progress left to the header again;
 * - a competency of a plan, whose page lists the plan's, and a learner's breakdown, which draws some of the competencies
 *   counted: the difference between what each said before and says now;
 * - the learning plans: the next due date of a plan that is active now;
 * - the competency's title stays the page's second heading, which core's render does not say.
 *
 * @module     theme_dimensions/personheader
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    HEADER: '[data-region="dim-comp-person"]',
    STATUS: '[data-region="dim-comp-person-status"]',
    PROGRESS: '[data-region="dim-comp-person-progress"]',
    COUNT: '[data-region="dim-comp-person-count"]',
    PERCENT: '[data-region="dim-comp-person-percent"]',
    TRACK: '[role="progressbar"]',
    DUE: '[data-region="dim-comp-person-due"]',
    DUEDATE: '[data-region="dim-comp-person-date"]',
    DUEPLAN: '[data-region="dim-comp-person-plan"]',
    PLANPAGE: '[data-region="plan-page"]',
    PLANSAID: '[data-region="dim-comp-planname"], [data-region="dim-comp-planprogress"]',
    ACTIVEPLAN: '[data-region="plan-node"][data-dim-status="active"]',
    PLANS: '[data-region="plans"]',
    TITLE: 'h4.dim-comp-summary__title',
    // A row of the breakdown, and a competency in the list beside one of a plan (theme_dimensions/competency_learner).
    RATED: '[data-user-competency="true"], [data-region="dim-comp-learner-entry"]',
    PROFICIENT: '.dim-comp-pill--proficient, [data-dim-proficient="true"]',
};

/**
 * Write the progress.
 *
 * @param {HTMLElement} header The header.
 * @param {number} done The competencies the learner is proficient in.
 * @param {number} total All of them.
 */
const writeProgress = (header, done, total) => {
    const fact = header.querySelector(SELECTORS.PROGRESS);
    if (!fact || (Number(fact.dataset.done) === done && Number(fact.dataset.total) === total)) {
        return;
    }
    const percent = total > 0 ? Math.floor(done * 100 / total) : 0;
    fact.dataset.done = done;
    fact.dataset.total = total;
    fact.hidden = total === 0;
    fact.querySelector(SELECTORS.COUNT).textContent = fact.dataset.count.replace('{$a->part}', done).replace('{$a->whole}', total);
    fact.querySelector(SELECTORS.PERCENT).textContent = fact.dataset.percent.replace('{$a}', percent);
    const track = fact.querySelector(SELECTORS.TRACK);
    track.setAttribute('aria-valuenow', percent);
    track.firstElementChild.style.width = percent + '%';
    track.firstElementChild.classList.toggle('dim-comp-person__fill--complete', total > 0 && done === total);
};

/**
 * What the page says of each competency it draws: whether the learner is proficient in it.
 *
 * @param {HTMLElement} content The page's content.
 * @returns {Map} Competency id => boolean.
 */
const readRated = (content) => new Map(Array.from(content.querySelectorAll(SELECTORS.RATED), (node) =>
    [node.dataset.competencyid, node.querySelector(SELECTORS.PROFICIENT) !== null]));

/**
 * Bring the header in line with the content.
 *
 * @param {HTMLElement} header The header.
 * @param {HTMLElement} content The page's content.
 * @param {Map} known What each competency said when it was last read; updated.
 */
const settle = (header, content, known) => {
    const plan = content.querySelector(SELECTORS.PLANPAGE);
    if (plan) {
        plan.querySelectorAll(SELECTORS.PLANSAID).forEach((said) => {
            said.hidden = true;
        });
        const status = header.querySelector(SELECTORS.STATUS);
        status.textContent = plan.dataset.dimStatus;
        status.dataset.state = plan.dataset.dimState;
        writeProgress(header, Number(plan.dataset.dimDone), Number(plan.dataset.dimTotal));
    }

    const progress = header.querySelector(SELECTORS.PROGRESS);
    if (progress && !plan) {
        let done = Number(progress.dataset.done);
        readRated(content).forEach((proficient, id) => {
            if (known.has(id) && known.get(id) !== proficient) {
                done += proficient ? 1 : -1;
            }
            known.set(id, proficient);
        });
        writeProgress(header, done, Number(progress.dataset.total));
    }

    const due = header.querySelector(SELECTORS.DUE);
    if (due && content.querySelector(SELECTORS.PLANS)) {
        const active = new Set(Array.from(content.querySelectorAll(SELECTORS.ACTIVEPLAN), (node) => Number(node.dataset.id)));
        const next = JSON.parse(due.dataset.plans).find(({id}) => active.has(id));
        due.hidden = !next;
        due.querySelector(SELECTORS.DUEDATE).textContent = next ? next.date : '';
        due.querySelector(SELECTORS.DUEPLAN).textContent = next ? next.name : '';
    }

    if (header.querySelector('h1')) {
        content.querySelectorAll(SELECTORS.TITLE).forEach((title) => {
            title.setAttribute('role', 'heading');
            title.setAttribute('aria-level', '2');
        });
    }
};

/**
 * Keep the page's person header in line, if it has one.
 */
export const init = () => {
    const header = document.querySelector(SELECTORS.HEADER);
    const content = document.getElementById('region-main');
    if (!header || !content) {
        return;
    }
    const known = new Map();
    settle(header, content, known);
    new MutationObserver(() => settle(header, content, known)).observe(content, {childList: true, subtree: true});
};
