var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The list under the open search: filters to put in force, then items to go to.
 *
 * The focus stays in the field, whose aria-activedescendant names the active option: a press here never takes it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/SuggestionList
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useRef } from "react";
import { num } from "./str";
import { markParts } from "./suggest";
const Option = /* @__PURE__ */ __name(({ id, suggestion, typed, active, onChoose }) => {
  const { label, group, count } = suggestion;
  const [before, match, after] = markParts(label, typed);
  const option = useRef(null);
  useEffect(() => {
    if (active) {
      option.current?.scrollIntoView?.({ block: "nearest" });
    }
  }, [active]);
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: "theme-dimensions-kit-suggest-option",
      id,
      role: "option",
      "aria-selected": active,
      ref: option,
      onClick: onChoose,
      children: [
        /* @__PURE__ */ jsxDEV("span", { className: "theme-dimensions-kit-suggest-label", title: label, children: [
          before,
          match === "" ? null : /* @__PURE__ */ jsxDEV("mark", { className: "theme-dimensions-kit-suggest-mark", children: match }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
            lineNumber: 80,
            columnNumber: 40
          }),
          after
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
          lineNumber: 78,
          columnNumber: 13
        }),
        group ? /* @__PURE__ */ jsxDEV(Fragment, { children: [
          " ",
          /* @__PURE__ */ jsxDEV("span", { className: "theme-dimensions-kit-suggest-group", children: group }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
            lineNumber: 83,
            columnNumber: 29
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
          lineNumber: 83,
          columnNumber: 22
        }) : null,
        count === void 0 ? null : /* @__PURE__ */ jsxDEV(Fragment, { children: [
          " ",
          /* @__PURE__ */ jsxDEV("span", { className: "theme-dimensions-kit-suggest-count", children: num(count) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
            lineNumber: 84,
            columnNumber: 50
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
          lineNumber: 84,
          columnNumber: 43
        })
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
      lineNumber: 70,
      columnNumber: 9
    }
  );
}, "Option");
const SuggestionList = /* @__PURE__ */ __name(({
  assets,
  id,
  label,
  offer,
  itemsLabel,
  typed,
  active,
  onChoose
}) => {
  const groups = [
    { name: "filters", head: typed === "" ? assets.strings.startfilter : assets.strings.filters, from: 0, list: offer.filters },
    { name: "items", head: itemsLabel, from: offer.filters.length, list: offer.items }
  ].filter(({ list }) => list.length > 0);
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: "theme-dimensions-kit-suggest",
      id,
      role: "listbox",
      "aria-label": label,
      onMouseDown: (event) => event.preventDefault(),
      children: groups.map(({ name, head, from, list }) => /* @__PURE__ */ jsxDEV("div", { role: "group", "aria-labelledby": `${id}-${name}`, children: [
        /* @__PURE__ */ jsxDEV("div", { className: "theme-dimensions-kit-menu-head", id: `${id}-${name}`, role: "presentation", children: head }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
          lineNumber: 112,
          columnNumber: 21
        }),
        list.map((suggestion, place) => /* @__PURE__ */ jsxDEV(
          Option,
          {
            id: `${id}-${from + place}`,
            suggestion,
            typed,
            active: from + place === active,
            onChoose: () => onChoose(from + place)
          },
          suggestion.key,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
            lineNumber: 114,
            columnNumber: 25
          }
        ))
      ] }, name, true, {
        fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
        lineNumber: 111,
        columnNumber: 17
      }))
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/dimensionskit/SuggestionList.tsx",
      lineNumber: 103,
      columnNumber: 9
    }
  );
}, "SuggestionList");
export {
  SuggestionList
};
//# sourceMappingURL=SuggestionList.dev.js.map
