var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The toolbar's view switch: Month and Week on both shells, Day on a phone, and Trilhas and the Guide on the logged-in
 * shell where the page offers them (the Guide off a phone: a phone shows the Guide's day as its Day view).
 *
 * The Design System's segmented control (components/segmented-control.md): a group of toggle buttons, the view shown
 * pressed, each with its icon before its name (the icon hidden from assistive technology, the name always shown, so it
 * is the button's accessible name): Month and Week a calendar, Day a calendar's day, Trilhas a route, Ao vivo ("Live",
 * the Guide's view) a video camera. Pressing another one is the shell's: it keeps the selected day and shows the week
 * holding it, its month, or the day itself. The choices are weeks.ts viewsOf(): the day only while the frame is a
 * phone's.
 *
 * @module     theme_dimensions/calendar/ViewSwitch
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { viewsOf } from "./weeks";
const nameOf = /* @__PURE__ */ __name((strings, view) => {
  if (view === "day") {
    return strings.calendar_viewday;
  }
  if (view === "trail") {
    return strings.calendar_viewtrail;
  }
  if (view === "guide") {
    return strings.calendar_viewguide;
  }
  return view === "week" ? strings.calendar_viewweek : strings.calendar_viewmonth;
}, "nameOf");
const iconOf = /* @__PURE__ */ __name((view) => {
  if (view === "day") {
    return "fa-calendar-day";
  }
  if (view === "trail") {
    return "fa-route";
  }
  return view === "guide" ? "fa-video" : "fa-calendar";
}, "iconOf");
const ViewButton = /* @__PURE__ */ __name(({ strings, one, view, onView }) => /* @__PURE__ */ jsxDEV(
  "button",
  {
    type: "button",
    className: "dim-cal__view",
    "aria-pressed": view === one,
    "data-action": `dim-cal-view-${one}`,
    onClick: () => onView(one),
    children: [
      /* @__PURE__ */ jsxDEV("i", { className: `fa ${iconOf(one)} dim-cal__viewicon`, "aria-hidden": "true" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/ViewSwitch.tsx",
        lineNumber: 99,
        columnNumber: 9
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__viewname", children: nameOf(strings, one) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/ViewSwitch.tsx",
        lineNumber: 100,
        columnNumber: 9
      })
    ]
  },
  void 0,
  true,
  {
    fileName: "public/theme/dimensions/js/esm/src/calendar/ViewSwitch.tsx",
    lineNumber: 92,
    columnNumber: 5
  }
), "ViewButton");
const ViewSwitch = /* @__PURE__ */ __name(({ strings, view, phone, trails = false, guide = false, onView }) => {
  const shown = phone && view === "guide" ? "day" : view;
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__views", role: "group", "aria-label": strings.calendar_view, "data-region": "dim-cal-views", children: [
    viewsOf(phone).map((one) => /* @__PURE__ */ jsxDEV(ViewButton, { strings, one, view: shown, onView }, one, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/ViewSwitch.tsx",
      lineNumber: 116,
      columnNumber: 17
    })),
    trails ? /* @__PURE__ */ jsxDEV(ViewButton, { strings, one: "trail", view: shown, onView }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/ViewSwitch.tsx",
      lineNumber: 118,
      columnNumber: 23
    }) : null,
    guide && !phone ? /* @__PURE__ */ jsxDEV(ViewButton, { strings, one: "guide", view: shown, onView }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/ViewSwitch.tsx",
      lineNumber: 119,
      columnNumber: 32
    }) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/ViewSwitch.tsx",
    lineNumber: 114,
    columnNumber: 9
  });
}, "ViewSwitch");
var ViewSwitch_default = ViewSwitch;
export {
  ViewSwitch_default as default,
  iconOf
};
//# sourceMappingURL=ViewSwitch.dev.js.map
