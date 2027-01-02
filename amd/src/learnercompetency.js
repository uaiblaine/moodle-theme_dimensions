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
 * One competency of one learner: core's actions on it, and the page drawn again by the server after each.
 *
 * The content (theme_dimensions/competency_learner) is put into words and order by the server alone. Core's own reloader
 * (tool_lp/user_competency_info) would draw core's template here from core's data, so core's grader and its review workflow are
 * handed this module's reload() instead: the fragment of theme_dimensions\output\learner_competency, which checks the reader as
 * the page does, in the place of the root, whose own script arms it again.
 *
 * Core says nothing when it deletes a piece of evidence: it takes the element away. What the page says of the rating may
 * have come from that piece, so its going is read from the page and answered as any other action.
 *
 * What the reader had stays: the folds as they were, and the focus on the control they pressed, or its nearest heir. The
 * new verdict, or where the review stands, is said to a screen reader.
 *
 * @module     theme_dimensions/learnercompetency
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global Y, M */

import Fragment from 'core/fragment';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getStrings} from 'core/str';
import Templates from 'core/templates';
import EvidenceDelete from 'tool_lp/evidence_delete';
import Grader from 'tool_lp/grade_user_competency_inline';
import Workflow from 'tool_lp/user_competency_workflow';

const SELECTORS = {
    COMMENTS: '[data-region="dim-comp-learner-comments"]',
    EVIDENCE: '[data-region="evidence"]',
    EVIDENCETITLE: '[data-region="dim-comp-learner-evidence-title"]',
    FOLD: '[data-region="dim-comp-learner-fold"]',
    RATE: '[data-region="dim-comp-learner-rate"]',
    REVIEW: '[data-region="user-competency-status"]',
    STATUS: '[data-region="dim-comp-learner-status"]',
    VERDICT: '[data-region="dim-comp-learner-verdict"]',
};

/** What the press that is being answered was on: where the focus goes when its control is gone. */
const RATED = 'rated';
const REVIEWED = 'reviewed';
const DELETED = 'deleted';

/** The requests made, so that only the newest answer is drawn. */
let asked = 0;

/**
 * Say something to a screen reader, from a region that outlives the content.
 *
 * @param {HTMLElement} root The content, in the page.
 * @param {string} words What to say.
 */
const say = (root, words) => {
    let live = root.parentElement.querySelector(':scope > [data-region="dim-comp-learner-live"]');
    if (!live) {
        live = document.createElement('div');
        live.className = 'visually-hidden';
        live.dataset.region = 'dim-comp-learner-live';
        live.setAttribute('role', 'status');
        root.before(live);
    }
    live.textContent = words;
};

/**
 * Give the focus back, if the answer took it: to the control that was pressed, or to what stands in its place.
 *
 * @param {HTMLElement} root The new content.
 * @param {string} action What was done.
 */
const refocus = (root, action) => {
    if (document.activeElement && document.activeElement !== document.body) {
        return;
    }
    const order = {
        [RATED]: [SELECTORS.RATE],
        [REVIEWED]: [`${SELECTORS.REVIEW} button`, SELECTORS.RATE],
        [DELETED]: [],
    }[action];
    const heir = order.map((selector) => root.querySelector(selector)).find((element) => element)
        ?? root.querySelector(SELECTORS.EVIDENCETITLE);
    heir?.focus();
};

/**
 * Ask the server for the content again and put it in the place of this one.
 *
 * @param {HTMLElement} root The content, its attributes naming what to ask for.
 * @param {string} action What was done.
 * @returns {Promise}
 */
const reload = async(root, action) => {
    const ticket = ++asked;
    const pending = new Pending('theme_dimensions/learnercompetency:reload');
    const {contextid, planid, courseid, competencyid, groupid} = root.dataset;
    root.setAttribute('aria-busy', 'true');
    try {
        const [html, js] = await new Promise((resolve, reject) => {
            Fragment.loadFragment('theme_dimensions', 'learner_competency', contextid, {planid, courseid, competencyid, groupid})
                .then((...answer) => resolve(answer))
                .catch(reject);
        });
        if (ticket !== asked) {
            return;
        }
        const open = new Map(Array.from(root.querySelectorAll(SELECTORS.FOLD), (fold) => [fold.dataset.key, fold.open]));
        const parent = root.parentElement;
        Templates.replaceNode(root, html, js);
        const fresh = parent.querySelector('[data-region="dim-comp-learner"]');
        fresh.querySelectorAll(SELECTORS.FOLD).forEach((fold) => {
            fold.open = open.get(fold.dataset.key) ?? fold.open;
        });
        refocus(fresh, action);
        const news = (action === REVIEWED && fresh.querySelector(SELECTORS.STATUS)) || fresh.querySelector(SELECTORS.VERDICT);
        say(fresh, news.textContent.replace(/\s+/g, ' ').trim());
    } catch (error) {
        root.removeAttribute('aria-busy');
        Notification.exception(error);
    } finally {
        pending.resolve();
    }
};

/**
 * Load core's comments when their fold is first open.
 *
 * Core loads the list on the press of its own toggle, which the fold stands for.
 *
 * @param {HTMLElement} root The content.
 */
const armComments = (root) => {
    const area = root.querySelector(SELECTORS.COMMENTS);
    const fold = area?.closest('details');
    if (!fold) {
        return;
    }
    let loaded = false;
    const load = async() => {
        if (loaded || !fold.open) {
            return;
        }
        loaded = true;
        const {cid, area: commentarea, itemid, courseid, contextid, component} = area.dataset;
        // Core's script reads them without asking for them.
        await getStrings(['addcomment', 'comments', 'commentscount', 'commentsrequirelogin', 'deletecommentbyon']
            .map((key) => ({key, component: 'moodle'})));
        Y.use('core_comment', () => {
            M.core_comment.init(Y, {
                'client_id': cid, commentarea, itemid, page: 0, courseid, contextid, component, notoggle: true, autostart: false,
            });
            document.getElementById(`comment-link-${cid}`)?.click();
        });
    };
    fold.addEventListener('toggle', load);
    load();
};

/**
 * Arm the content: core's rating dialogue, its review workflow, its deletion of evidence and its comments.
 *
 * @param {string} id The root's id.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root) {
        return;
    }
    const {planid, courseid, userid, competencyid, scaleid, choose} = root.dataset;

    const workflow = new Workflow();
    workflow.registerEvents(`#${id} ${SELECTORS.REVIEW}`);
    ['status-changed', 'error-occured'].forEach((event) => workflow.on(event, () => reload(root, REVIEWED)));

    const rate = root.querySelector(SELECTORS.RATE);
    if (rate) {
        new Grader(`#${rate.id}`, scaleid, competencyid, userid, planid, courseid, choose)
            .on('competencyupdated', () => reload(root, RATED));
    }

    EvidenceDelete.register('[data-action="delete-evidence"]', SELECTORS.EVIDENCE);
    new MutationObserver((changes, observer) => {
        const gone = changes.some(({removedNodes}) => Array.from(removedNodes).some((node) => node.matches?.(SELECTORS.EVIDENCE)));
        if (gone) {
            observer.disconnect();
            reload(root, DELETED);
        }
    }).observe(root, {childList: true, subtree: true});

    armComments(root);
};
