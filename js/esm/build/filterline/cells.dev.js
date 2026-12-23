var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The scope's cells: the server's own radios and labels, adopted by the line and written from its model.
 *
 * React does not draw them. The panel's "More statuses" are radios of the same name in the same form, so that one choice
 * holds across both, and React refuses a radio group it does not own whole: on every press of a radio of its own it
 * raises an error once it meets one of the server's (react.dev/errors/90).
 *
 * @module     theme_dimensions/filterline/cells
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { SELECTORS } from "./model";
const make = /* @__PURE__ */ __name((name, cell) => {
  const input = document.createElement("input");
  input.type = "radio";
  input.className = "dim-pill__input visually-hidden";
  input.name = name;
  input.id = cell.id;
  input.value = cell.value;
  const label = document.createElement("label");
  label.className = "dim-pill";
  label.htmlFor = cell.id;
  const count = document.createElement("span");
  count.className = "dim-pill__count";
  count.dataset.region = "dim-pill-count";
  label.append(document.createTextNode(`${cell.label} `), count);
  return [input, label];
}, "make");
const paintCells = /* @__PURE__ */ __name((track, name, cells) => {
  if (!track) {
    return;
  }
  const inputs = new Map(Array.from(track.querySelectorAll('input[type="radio"]')).map((input) => [input.value, input]));
  cells.forEach((cell) => {
    let input = inputs.get(cell.value);
    let label = input ? track.querySelector(`label[for="${CSS.escape(input.id)}"]`) : null;
    if (!input || !label) {
      [input, label] = make(name, cell);
      track.append(input, label);
    }
    if (input.checked !== cell.checked) {
      input.checked = cell.checked;
    }
    input.hidden = cell.absent;
    label.hidden = cell.absent;
    const count = label.querySelector(SELECTORS.pillcount);
    if (count) {
      if (count.textContent !== cell.count) {
        count.textContent = cell.count;
      }
      count.hidden = !cell.hascount;
    }
  });
}, "paintCells");
export {
  paintCells
};
//# sourceMappingURL=cells.dev.js.map
