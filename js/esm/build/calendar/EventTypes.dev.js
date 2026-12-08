var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The filter line's checkbox filters: one toolbar button and its dropdown of checkboxes, one per value it is handed,
 * each with the count of the range on screen and, for a filter that colours the events, its swatch. Origin (the
 * `eventtype` core files an event under: the page state's `off` keys) and the event type (what the reader will do,
 * kinds.ts: the state's `kinds`) are both drawn by it.
 *
 * The button names the filter and says how much of it is on: "All" while every value is, else a badge "N of M". The
 * dropdown is popover.ts's disclosure (a press outside closes it; Escape closes it from anywhere while it is open,
 * through a document listener, because the list re-renders under a press of "Select all" and the focus can fall
 * outside the dropdown, where no handler on it would see the key; the focus goes back to the button) holding a line
 * saying what the filter is about, real checkboxes with their labels and a "Select all" button. A value unchecked is a
 * value the range is not asked for, so it carries no count: the server never counted it. What it writes is the list of
 * values off.
 *
 * @module     theme_dimensions/calendar/EventTypes
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect } from "react";
import { usePopover } from "./popover";
import { fill } from "./strings";
const keyLabel = /* @__PURE__ */ __name((strings, key) => {
  switch (key) {
    case "site":
      return strings.calendar_key_site;
    case "category":
      return strings.calendar_key_category;
    case "course":
      return strings.calendar_key_course;
    case "group":
      return strings.calendar_key_group;
    case "user":
      return strings.calendar_key_user;
    case "activity":
      return strings.calendar_key_activity;
    case "open":
      return strings.calendar_key_open;
    default:
      return strings.calendar_key_other;
  }
}, "keyLabel");
const toggledOff = /* @__PURE__ */ __name((keys, off, key, on) => keys.filter((other) => other === key ? !on : off.includes(other)), "toggledOff");
const ClearFilters = /* @__PURE__ */ __name(({ shown, label, onClear }) => shown ? /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link dim-cal__clear", "data-action": "dim-cal-clear", onClick: onClear, children: label }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
  lineNumber: 104,
  columnNumber: 5
}) : null, "ClearFilters");
const ChoiceFilter = /* @__PURE__ */ __name(({
  strings,
  name,
  all: allname,
  hint,
  icon,
  region,
  values,
  label,
  swatch,
  off,
  counts,
  onChange
}) => {
  const popover = usePopover();
  const panelid = `${region}panel`;
  const on = values.filter((value) => !off.includes(value)).length;
  const all = on === values.length;
  const { open, shut } = popover;
  useEffect(() => {
    if (!open) {
      return void 0;
    }
    const escape = /* @__PURE__ */ __name((event) => {
      if (event.key === "Escape") {
        shut(true);
      }
    }, "escape");
    document.addEventListener("keydown", escape);
    return () => document.removeEventListener("keydown", escape);
  }, [open, shut]);
  const some = fill(strings.calendar_filtersome, { on, total: values.length });
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__picker", "data-region": region, children: [
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        ref: popover.button,
        type: "button",
        className: "btn btn-secondary dim-cal__pickerbtn",
        "aria-expanded": popover.open,
        "aria-controls": panelid,
        "data-action": region,
        onClick: popover.toggle,
        children: [
          /* @__PURE__ */ jsxDEV("i", { className: `fa ${icon}`, "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
            lineNumber: 152,
            columnNumber: 17
          }),
          name,
          all ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__typesall", children: allname }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
            lineNumber: 154,
            columnNumber: 24
          }) : /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__badge", "data-region": `${region}-count`, children: some }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
            lineNumber: 155,
            columnNumber: 21
          })
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
        lineNumber: 143,
        columnNumber: 13
      }
    ),
    /* @__PURE__ */ jsxDEV(
      "div",
      {
        ref: popover.panel,
        className: "dim-cal__popover dim-cal__typespanel",
        id: panelid,
        role: "group",
        "aria-label": name,
        hidden: !popover.open,
        onKeyDown: popover.onKeyDown,
        children: [
          /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__pickerhint", children: hint }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
            lineNumber: 167,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-link dim-cal__selectall",
              "data-action": `${region}-all`,
              disabled: all,
              onClick: () => onChange([]),
              children: strings.calendar_selectall
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
              lineNumber: 168,
              columnNumber: 17
            }
          ),
          values.map((value) => {
            const checked = !off.includes(value);
            const tone = swatch ? swatch(value) : "";
            return /* @__PURE__ */ jsxDEV(
              "label",
              {
                className: `dim-cal__check dim-cal__typecheck${tone ? ` ${tone}` : ""}`,
                "data-value": value,
                children: [
                  /* @__PURE__ */ jsxDEV(
                    "input",
                    {
                      type: "checkbox",
                      name: region,
                      value,
                      checked,
                      "data-key": value,
                      onChange: (event) => onChange(toggledOff(values, off, value, event.target.checked))
                    },
                    void 0,
                    false,
                    {
                      fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
                      lineNumber: 184,
                      columnNumber: 29
                    }
                  ),
                  tone ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__swatch", "aria-hidden": "true" }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
                    lineNumber: 192,
                    columnNumber: 37
                  }) : null,
                  /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__chiplabel", children: label(value) }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
                    lineNumber: 193,
                    columnNumber: 29
                  }),
                  checked ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__chipcount", children: counts[value] || 0 }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
                    lineNumber: 194,
                    columnNumber: 40
                  }) : null
                ]
              },
              value,
              true,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
                lineNumber: 179,
                columnNumber: 25
              }
            );
          })
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
        lineNumber: 158,
        columnNumber: 13
      }
    )
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
    lineNumber: 142,
    columnNumber: 9
  });
}, "ChoiceFilter");
const EventTypes = /* @__PURE__ */ __name(({ strings, keys, off, colour = true, counts, onChange }) => /* @__PURE__ */ jsxDEV(
  ChoiceFilter,
  {
    strings,
    name: strings.calendar_origin,
    all: strings.calendar_origin_all,
    hint: strings.calendar_originhint,
    icon: "fa-sitemap",
    region: "dim-cal-types",
    values: keys,
    label: (key) => keyLabel(strings, key),
    swatch: colour ? (key) => `dim-cal-key--${key}` : void 0,
    off,
    counts,
    onChange
  },
  void 0,
  false,
  {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventTypes.tsx",
    lineNumber: 221,
    columnNumber: 5
  }
), "EventTypes");
var EventTypes_default = EventTypes;
export {
  ChoiceFilter,
  ClearFilters,
  EventTypes_default as default,
  keyLabel,
  toggledOff
};
//# sourceMappingURL=EventTypes.dev.js.map
