var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The filter line's second row: the filters on, as chips that each take one filter off, and "Clear all".
 *
 * One chip per filter a reader set that its own button does not already show: the course category, each "More filters"
 * group that narrows, the city and "Only what I have to do". The origin and the event type say how much of them is on in
 * their own buttons ("3 of 6") and get no chip, as in the approved mockup. "Clear all" is drawn while anything narrows
 * the calendar, except when a single chip is the only thing on: its own button already takes it off (the Design
 * System's chip rule, components/chip.md).
 *
 * @module     theme_dimensions/calendar/chips
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { filtered, narrows } from "./model";
import { fill } from "./strings";
const named = /* @__PURE__ */ __name((strings, name, value) => fill(strings.calendar_chip, { name, value }), "named");
const keptLabels = /* @__PURE__ */ __name((kept, options) => options.filter((option) => kept.includes(option.value)).map((option) => option.label).join(", "), "keptLabels");
const chipsOf = /* @__PURE__ */ __name((state, offered, strings) => {
  const chips = [];
  if (state.categoryid !== 0) {
    const node = offered.tree.find((one) => one.id === state.categoryid);
    chips.push({
      id: "category",
      label: named(strings, strings.calendar_category, node ? node.name : String(state.categoryid)),
      off: { categoryid: 0, recursive: true }
    });
  }
  if (narrows(state.model, offered.model)) {
    chips.push({
      id: "model",
      label: named(strings, strings.calendar_model, keptLabels(state.model, offered.model)),
      off: { model: [] }
    });
  }
  if (narrows(state.modality, offered.modality)) {
    chips.push({ id: "modality", label: named(
      strings,
      strings.calendar_modality,
      keptLabels(state.modality, offered.modality)
    ), off: { modality: [] } });
  }
  if (state.city !== "") {
    chips.push({ id: "city", label: named(strings, strings.calendar_city, state.city), off: { city: "" } });
  }
  if (state.actiononly) {
    chips.push({ id: "actiononly", label: strings.calendar_actiononly, off: { actiononly: false } });
  }
  return chips;
}, "chipsOf");
const clearsAll = /* @__PURE__ */ __name((state, offered, chips) => {
  if (!filtered(state, offered)) {
    return false;
  }
  const rest = filtered({ ...state, ...chips.reduce((all, chip) => ({ ...all, ...chip.off }), {}) }, offered);
  return chips.length !== 1 || rest;
}, "clearsAll");
export {
  chipsOf,
  clearsAll
};
//# sourceMappingURL=chips.dev.js.map
