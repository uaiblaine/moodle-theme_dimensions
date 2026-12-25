var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * What must wait for the pointer to come up: a change of layout a press causes.
 *
 * A browser sends the click to what the press and the release have in common. A layout that moves between the
 * two (the search folding as the press takes its focus) puts something else under the pointer, and the click is
 * lost. So such a change runs as the click arrives, its target settled and its handlers still to run; without a
 * press it runs at once, which is the keyboard's path.
 *
 * On a touch screen the focus moves, and the click is aimed, after the finger has left: the release alone does
 * not end a press, its click does.
 *
 * An answer painted while the pointer is down does the same: it replaces what was pressed. It waits too, but for
 * the click to be through ({@see Press.over}), since what it replaces is what the click's handlers read.
 *
 * The filter line and the class report's bar follow it here; amd/src/local/press.js is its copy for the theme's AMD
 * scripts, and the two change together. block_compass's press.ts keeps the same rule on its own; nothing is shared.
 *
 * @module     theme_dimensions/filterline/press
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Pending from "@moodle/lms/core/pending";
const CLICK_WAIT = 400;
const HOLD_MAX = 2e3;
const followPress = /* @__PURE__ */ __name((key) => {
  let pressed = false;
  let timer = 0;
  let waiting = null;
  let pending = null;
  const held = [];
  const forget = /* @__PURE__ */ __name(() => {
    waiting = null;
    pending?.resolve();
    pending = null;
  }, "forget");
  const stop = /* @__PURE__ */ __name(() => {
    window.clearTimeout(timer);
    pressed = false;
    forget();
    held.splice(0).forEach((resolve) => resolve());
  }, "stop");
  const end = /* @__PURE__ */ __name(() => {
    const change = waiting;
    window.clearTimeout(timer);
    pressed = false;
    try {
      change?.();
    } finally {
      forget();
      const through = held.splice(0);
      if (through.length) {
        window.setTimeout(() => through.forEach((resolve) => resolve()), 0);
      }
    }
  }, "end");
  const lose = /* @__PURE__ */ __name(() => {
    held.splice(0).forEach((resolve) => resolve());
    end();
  }, "lose");
  const afterPress = /* @__PURE__ */ __name((change) => {
    if (!pressed) {
      change();
      return;
    }
    waiting = change;
    pending = pending ?? new Pending(key);
  }, "afterPress");
  const over = /* @__PURE__ */ __name(() => {
    if (!pressed) {
      return null;
    }
    return new Promise((resolve) => {
      held.push(resolve);
    });
  }, "over");
  return {
    listeners: [
      ["pointerdown", () => {
        window.clearTimeout(timer);
        pressed = true;
        timer = window.setTimeout(lose, HOLD_MAX);
      }],
      // The pointer is up: its click is still to come, or never will.
      ["pointerup", () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(end, CLICK_WAIT);
      }],
      ["click", end],
      ["contextmenu", end],
      ["pointercancel", end],
      // A link or an image dragged and dropped: no release and no click come, and not every browser cancels the pointer.
      ["dragend", end],
      // The Tab key is about to move the focus: nothing it causes waits for a pointer.
      ["keydown", (event) => {
        if (event.key === "Tab") {
          end();
        }
      }]
    ],
    afterPress,
    forget,
    stop,
    over
  };
}, "followPress");
let page = null;
const pagePress = /* @__PURE__ */ __name(() => {
  if (page === null) {
    page = followPress("theme_dimensions/press:page");
    page.listeners.forEach(([type, listener]) => document.addEventListener(type, listener, true));
  }
  return page;
}, "pagePress");
const pressThrough = /* @__PURE__ */ __name(async () => {
  await pagePress().over();
}, "pressThrough");
export {
  followPress,
  pagePress,
  pressThrough
};
//# sourceMappingURL=press.dev.js.map
