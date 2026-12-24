var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The favourite star of the category showcase's course cards, wherever a card is drawn.
 *
 * A card's star lives on the listing's grid, inside a panel between the posters and on the root's panels; the
 * account's shell arms it on every page of the logged-in showcase, the root's directory included ({@see ./account
 * start}). One delegated listener on the document, never one per card, so a card painted into a panel or appended
 * by "load more" behaves like a card the server drew; arm() is idempotent.
 *
 * An answer asked for before a press on a star paints that course as it was. So the state a reader asked for is kept
 * per course and painted over the cards an answer drew ({@see repaint}), until an answer is asked for after the server
 * said what it stored; a state the server refused is kept no longer. A call that never settles (core's settles nothing
 * that fails once the page has begun to unload, and a page the browser brings back is still marked so) is given up after
 * {@see ANSWER_WAIT}: the star takes presses again, and the next answer is the server's word.
 *
 * The body class it writes is its own mark and shows the star; one module's mark never stands for another's
 * presence. The visitor's page never loads it (categorypublic_source_test).
 *
 * @module     theme_dimensions/listing/star
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { fetchOne } from "@moodle/lms/core/ajax";
import { load } from "../amd";
const SELECTORS = {
  star: '[data-action="dim-star"]',
  starlabel: '[data-region="dim-star-label"]'
};
const BODY_CLASS = "dim-star-js";
const TOGGLE_METHOD = "theme_dimensions_toggle_wishlist";
const ANSWER_WAIT = 1e4;
let armed = false;
const presses = /* @__PURE__ */ new Map();
let clock = 0;
const asking = /* @__PURE__ */ __name(() => ++clock, "asking");
const paintStar = /* @__PURE__ */ __name((button, on) => {
  button.setAttribute("aria-pressed", on ? "true" : "false");
  const icon = button.querySelector("i");
  if (icon) {
    icon.classList.toggle("fa-solid", on);
    icon.classList.toggle("fa-regular", !on);
  }
  const label = button.querySelector(SELECTORS.starlabel);
  const text = on ? button.dataset.starRemove : button.dataset.starAdd;
  if (label && text) {
    label.textContent = text;
  }
}, "paintStar");
const paintCourse = /* @__PURE__ */ __name((courseid, on) => {
  document.querySelectorAll(SELECTORS.star).forEach((button) => {
    if (Number(button.dataset.courseid) === courseid) {
      paintStar(button, on);
    }
  });
}, "paintCourse");
const repaint = /* @__PURE__ */ __name((drawn, asked) => {
  drawn.forEach((holder) => holder.querySelectorAll(SELECTORS.star).forEach((button) => {
    const press = presses.get(Number(button.dataset.courseid));
    if (press && (press.out || press.at > asked)) {
      paintStar(button, press.on);
    }
  }));
}, "repaint");
const giveUp = /* @__PURE__ */ __name((press) => {
  if (press.out) {
    press.out = false;
    press.at = ++clock;
  }
}, "giveUp");
const toggleStar = /* @__PURE__ */ __name(async (button) => {
  const courseid = Number(button.dataset.courseid);
  if (presses.get(courseid)?.out) {
    return;
  }
  const wanted = button.getAttribute("aria-pressed") !== "true";
  const before = presses.get(courseid);
  const press = { on: wanted, out: true, at: 0 };
  presses.set(courseid, press);
  paintCourse(courseid, wanted);
  const bound = window.setTimeout(() => giveUp(press), ANSWER_WAIT);
  try {
    const response = await fetchOne({
      methodname: TOGGLE_METHOD,
      args: { courseid, state: wanted }
    });
    if (presses.get(courseid) === press) {
      const stored = Boolean(response.favourite);
      presses.set(courseid, { on: stored, out: false, at: ++clock });
      paintCourse(courseid, stored);
    }
  } catch (error) {
    if (presses.get(courseid) === press) {
      if (before) {
        presses.set(courseid, before);
      } else {
        presses.delete(courseid);
      }
      paintCourse(courseid, !wanted);
    }
    const Notification = await load("core/notification");
    Notification.exception(error);
  } finally {
    window.clearTimeout(bound);
  }
}, "toggleStar");
const arm = /* @__PURE__ */ __name(() => {
  document.body.classList.add(BODY_CLASS);
  if (armed) {
    return;
  }
  armed = true;
  document.addEventListener("click", (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }
    const star = target.closest(SELECTORS.star);
    if (!star) {
      return;
    }
    event.preventDefault();
    toggleStar(star);
  });
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
      presses.forEach(giveUp);
    }
  });
}, "arm");
export {
  arm,
  asking,
  repaint
};
//# sourceMappingURL=star.dev.js.map
