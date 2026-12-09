var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The filters on, as Design System chips (components/chip.md): the filter's text and a button that takes it off, named
 * "Remove filter <text>", then "Clear all" as a link button. Drawn in the filter line's second row by every view.
 *
 * @module     theme_dimensions/calendar/ActiveFilters
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { fill } from "./strings";
const ActiveFilters = /* @__PURE__ */ __name(({ strings, chips, all, onRemove, onClear }) => chips.length || all ? /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__active", "data-region": "dim-cal-active", children: [
  chips.map((chip) => /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__activechip", "data-chip": chip.id, children: [
    /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__activelabel", children: chip.label }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/ActiveFilters.tsx",
      lineNumber: 48,
      columnNumber: 17
    }),
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "dim-cal__activeremove",
        "aria-label": fill(strings.calendar_removefilter, chip.label),
        "data-action": "dim-cal-removefilter",
        onClick: () => onRemove(chip),
        children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-xmark", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/ActiveFilters.tsx",
          lineNumber: 56,
          columnNumber: 21
        })
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/ActiveFilters.tsx",
        lineNumber: 49,
        columnNumber: 17
      }
    )
  ] }, chip.id, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/ActiveFilters.tsx",
    lineNumber: 47,
    columnNumber: 13
  })),
  all ? /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link dim-cal__clear", "data-action": "dim-cal-clear", onClick: onClear, children: strings.calendar_clearall }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/ActiveFilters.tsx",
    lineNumber: 61,
    columnNumber: 13
  }) : null
] }, void 0, true, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/ActiveFilters.tsx",
  lineNumber: 45,
  columnNumber: 5
}) : null, "ActiveFilters");
var ActiveFilters_default = ActiveFilters;
export {
  ActiveFilters_default as default
};
//# sourceMappingURL=ActiveFilters.dev.js.map
