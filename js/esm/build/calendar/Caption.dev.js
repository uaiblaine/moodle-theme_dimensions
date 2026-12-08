var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The toolbar's caption, and its brief form for a toolbar too narrow for the long one.
 *
 * The long caption is the region every reader of the page names: the grids are labelled by its id, and it announces a
 * move. Below the xxl width (scss/calendar.scss) it is hidden from sight only, never from a screen reader, and the brief
 * one is shown in its place, hidden from assistive technology, so the line of controls holds on one row. A brief caption
 * no shorter than the long one is not drawn.
 *
 * @module     theme_dimensions/calendar/Caption
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const CAPTION = "dim-cal-caption";
const Caption = /* @__PURE__ */ __name(({ caption, brief }) => {
  const briefed = brief !== "" && brief.length < caption.length;
  return /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV(
      "p",
      {
        className: `dim-cal__caption${briefed ? " dim-cal__caption--briefed" : ""}`,
        id: CAPTION,
        "aria-live": "polite",
        "data-region": "dim-cal-caption",
        children: caption
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/Caption.tsx",
        lineNumber: 45,
        columnNumber: 13
      }
    ),
    briefed ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__caption dim-cal__captionbrief", "aria-hidden": "true", children: brief }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/Caption.tsx",
      lineNumber: 52,
      columnNumber: 17
    }) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/Caption.tsx",
    lineNumber: 44,
    columnNumber: 9
  });
}, "Caption");
var Caption_default = Caption;
export {
  CAPTION,
  Caption_default as default
};
//# sourceMappingURL=Caption.dev.js.map
