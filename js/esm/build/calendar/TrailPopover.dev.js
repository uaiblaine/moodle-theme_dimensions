var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * A step's popover in the Trilhas view, drawn as the course card's dialog: its course's cover, its category over its
 * name, its dates as the meta line, "Course 3 of 5 · trail" in the plugin's slot, its state and core's availability
 * text for a learner, "View trail" and the main action.
 *
 * The event popover's behaviour (EventPopover.tsx), for a step: role="dialog" labelled by the name, not modal; anchored
 * to the bar that opened it by the same rule ({@see anchor}), a bottom sheet on a phone; the focus on its heading once
 * shown; Escape, the close button, a press outside, or Tab past its last control close it and give the focus back to
 * the bar. Its layout reads (the opener's box, its own and the navbar's) are made on an opening only.
 *
 * - The cover is the step's course image (the answer's `image`, {@see safeImage()}: an address or the theme's SVG
 *   cover), an <img> with an empty alt; the category's band (look.ts categoryCover(), else the state's) is only the
 *   ground under it, which shows when the image is missing or fails to load. The close button sits on the cover where a
 *   card's star would: the course dialogue's dark disc at 32 px.
 * - Boost Union's card view off (`covers` false, calendar_page::props()): no cover; the category and the close button
 *   share a row at the top of the body, the close the calendar's standard icon button, since the disc is made to sit on
 *   an image; the popover keeps a top edge in the category's colour.
 * - A completed step: the state pill is the green seal, the cover gets a green base, and the main action reads "Review"
 *   instead of "Open course". There is no progress bar: the service carries no percentage per step.
 * - The buttons are the calendar's own: "View trail" (a program's "View program") btn-secondary, the main action
 *   btn-primary, drawn only for a step with a page: a program's attendance or credits step has none.
 * - A program's step says its place as "Step 3 of 7 · program" with the program's icon, its set and the set's rule, why
 *   it is locked (the server's sentence), a completion recorded that counts later, and the program's due date. A step
 *   that is no course says so in place of the dates and of the course's name. A course held by another row of the view
 *   says where else it is ("Also in", D9), read from the rows held ({@see alsoIn()}).
 *
 * @module     theme_dimensions/calendar/TrailPopover
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useLayoutEffect, useRef, useState } from "react";
import { say } from "../daterange/calendar";
import { anchor } from "./EventPopover";
import { categoryCover } from "./look";
import { safeHref, safeImage } from "./model";
import { fill } from "./strings";
const TITLE = "dim-cal-trailpop-title";
const DAY = { day: "numeric", month: "long", year: "numeric" };
const TrailIcon = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("i", { className: "fa fa-route dim-cal__trailicon", "aria-hidden": "true" }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
  lineNumber: 84,
  columnNumber: 5
}), "TrailIcon");
const ProgramIcon = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("i", { className: "fa fa-cubes dim-cal__trailicon", "aria-hidden": "true" }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
  lineNumber: 93,
  columnNumber: 5
}), "ProgramIcon");
const KindIcon = /* @__PURE__ */ __name(({ kind }) => kind === "program" ? /* @__PURE__ */ jsxDEV(ProgramIcon, {}, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
  lineNumber: 102,
  columnNumber: 82
}) : /* @__PURE__ */ jsxDEV(TrailIcon, {}, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
  lineNumber: 102,
  columnNumber: 100
}), "KindIcon");
const typeLabel = /* @__PURE__ */ __name((strings, type, long = false) => {
  if (type === "attendance") {
    return long ? strings.calendar_programattendancerecord : strings.calendar_programattendance;
  }
  if (type === "credits") {
    return long ? strings.calendar_programcreditsrecord : strings.calendar_programcredits;
  }
  return "";
}, "typeLabel");
const positionOf = /* @__PURE__ */ __name((strings, trail, step) => fill(trail.kind === "program" ? strings.calendar_programposition : strings.calendar_trailposition, {
  position: step.position,
  count: trail.steps.length,
  trail: trail.name
}), "positionOf");
const stateLabel = /* @__PURE__ */ __name((strings, state) => {
  switch (state) {
    case "done":
      return strings.landing_trail_state_done;
    case "current":
      return strings.landing_trail_state_current;
    case "late":
      return strings.landing_trail_state_late;
    case "locked":
      return strings.landing_trail_state_locked;
    case "upcoming":
      return strings.landing_trail_state_upcoming;
    case "notrequired":
      return strings.landing_trail_state_notrequired;
    case "closed":
      return strings.landing_trail_state_closed;
    default:
      return "";
  }
}, "stateLabel");
const stepWhen = /* @__PURE__ */ __name((step, look) => {
  const start = step.start > 0 ? say(look.zone.day(step.start), DAY, look.language) : "";
  const end = step.end > 0 ? say(look.zone.day(step.end), DAY, look.language) : "";
  if (start !== "" && end !== "") {
    return fill(look.strings.calendar_span, { from: start, to: end });
  }
  if (start !== "") {
    return fill(look.strings.calendar_trailfrom, start);
  }
  return end !== "" ? fill(look.strings.calendar_until, end) : "";
}, "stepWhen");
const stepOpenEnd = /* @__PURE__ */ __name((step, look) => step.start > 0 && step.end <= 0 ? look.strings.calendar_trailopenfull : "", "stepOpenEnd");
const stateLine = /* @__PURE__ */ __name((step, look, now) => {
  if (step.state === "current" && step.start > now) {
    return fill(look.strings.landing_trail_startson, say(look.zone.day(step.start), DAY, look.language));
  }
  return stateLabel(look.strings, step.state);
}, "stateLine");
const mainLabel = /* @__PURE__ */ __name((step, strings) => step.state === "done" ? strings.category_cta_review : strings.calendar_trailcourse, "mainLabel");
const sourceOf = /* @__PURE__ */ __name((step, undated, strings) => {
  if (undated) {
    return strings.calendar_programnodates;
  }
  return step.expected ? strings.calendar_trailexpected : strings.calendar_trailcoursedates;
}, "sourceOf");
const placed = /* @__PURE__ */ __name((at, covers, step, look) => {
  const style = covers ? {} : { ...categoryCover(step.categoryid, look) };
  if (at) {
    style.top = `${at.top}px`;
    style.left = `${at.left}px`;
    if (at.maxHeight !== void 0) {
      style.maxHeight = `${at.maxHeight}px`;
      style.overflowY = "auto";
    }
  }
  return style;
}, "placed");
const popClasses = /* @__PURE__ */ __name((sheet, measuring, covers, done) => "dim-cal__pop dim-cal__trailpop" + (sheet ? " dim-cal__pop--sheet" : "") + (measuring ? " dim-cal__pop--measuring" : "") + (covers ? "" : " dim-cal__trailpop--nocover") + (done ? " dim-cal__trailpop--done" : ""), "popClasses");
const StatePill = /* @__PURE__ */ __name(({ step, state }) => {
  const done = step.state === "done";
  const tone = step.state ? ` dim-cal__trailstate--${step.state}` : "";
  return /* @__PURE__ */ jsxDEV("p", { className: `dim-cal__trailstate${tone}` + (done ? " dim-cal__trailseal" : ""), "data-region": "dim-cal-trailstate", children: [
    done ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-check", "aria-hidden": "true" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
      lineNumber: 289,
      columnNumber: 21
    }) : null,
    state
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
    lineNumber: 288,
    columnNumber: 9
  });
}, "StatePill");
const SetLine = /* @__PURE__ */ __name(({ trail, step, strings }) => {
  const group = trail.groups.find((one) => one.key === step.group);
  if (!group) {
    return null;
  }
  return /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__popquiet", "data-region": "dim-cal-trailgroup", children: group.rule !== "" ? fill(strings.landing_trail_whenjoin, { a: group.label, b: group.rule }) : group.label }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
    lineNumber: 307,
    columnNumber: 9
  });
}, "SetLine");
const ProgramDays = /* @__PURE__ */ __name(({ trail, step, look }) => {
  const day = /* @__PURE__ */ __name((timestamp) => say(look.zone.day(timestamp), DAY, look.language), "day");
  return /* @__PURE__ */ jsxDEV(Fragment, { children: [
    step.pending > 0 && step.state !== "done" ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__popquiet", "data-region": "dim-cal-trailpending", children: fill(look.strings.calendar_programpending, day(step.pending)) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
      lineNumber: 330,
      columnNumber: 17
    }) : null,
    trail.due > 0 ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__popquiet", "data-region": "dim-cal-traildue", children: fill(look.strings.calendar_programdue, day(trail.due)) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
      lineNumber: 335,
      columnNumber: 17
    }) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
    lineNumber: 328,
    columnNumber: 9
  });
}, "ProgramDays");
const AlsoLines = /* @__PURE__ */ __name(({ also, strings }) => /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailalso", "data-region": "dim-cal-trailalso", children: also.map((other) => /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__poprow dim-cal__trailextra", "data-trail": other.key, children: [
  /* @__PURE__ */ jsxDEV(KindIcon, { kind: other.kind }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
    lineNumber: 353,
    columnNumber: 17
  }),
  /* @__PURE__ */ jsxDEV("span", { children: [
    fill(strings.calendar_alsoin, other.name),
    /* @__PURE__ */ jsxDEV("small", { className: "dim-cal__trailalsoplace", children: fill(
      other.kind === "program" ? strings.calendar_programstep : strings.calendar_trailcoursestep,
      { position: other.position, count: other.count }
    ) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
      lineNumber: 356,
      columnNumber: 21
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
    lineNumber: 354,
    columnNumber: 17
  })
] }, other.key, true, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
  lineNumber: 352,
  columnNumber: 13
})) }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
  lineNumber: 350,
  columnNumber: 5
}), "AlsoLines");
const Cover = /* @__PURE__ */ __name(({ step, look, image, failed, setFailed, onClose }) => {
  const done = step.state === "done";
  const tone = step.state ? ` dim-cal__trailstate--${step.state}` : "";
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: `dim-cal__popcover dim-cal__trailcover${tone}` + (done ? " dim-cal__trailcover--done" : ""),
      style: categoryCover(step.categoryid, look),
      "data-region": "dim-cal-trailcover",
      children: [
        image !== "" && image !== failed ? /* @__PURE__ */ jsxDEV("img", { className: "dim-cal__popcoverimg", src: image, alt: "", onError: () => setFailed(image) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 393,
          columnNumber: 17
        }) : null,
        /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "dim-cal__coverclose",
            "aria-label": look.strings.calendar_close,
            "data-action": "dim-cal-pop-close",
            onClick: () => onClose(true),
            children: /* @__PURE__ */ jsxDEV("span", { className: "btn-close", "aria-hidden": "true" }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
              lineNumber: 402,
              columnNumber: 17
            })
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 395,
            columnNumber: 13
          }
        )
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
      lineNumber: 387,
      columnNumber: 9
    }
  );
}, "Cover");
const TrailPopover = /* @__PURE__ */ __name(({ look, trail, step, opener, sheet, now, covers = true, also = [], onClose }) => {
  const dialog = useRef(null);
  const heading = useRef(null);
  const focused = useRef("");
  const [at, setAt] = useState(null);
  const [failed, setFailed] = useState("");
  useLayoutEffect(() => {
    if (sheet || !dialog.current) {
      setAt(null);
      return;
    }
    const box = opener.getBoundingClientRect();
    const own = dialog.current.getBoundingClientRect();
    const bar = document.querySelector(".navbar.fixed-top");
    setAt(anchor(
      box,
      { width: own.width, height: own.height },
      { width: window.innerWidth, height: window.innerHeight },
      bar ? Math.max(0, bar.getBoundingClientRect().bottom) : 0
    ));
  }, [step.key, opener, sheet]);
  useLayoutEffect(() => {
    if ((sheet || at !== null) && focused.current !== step.key) {
      focused.current = step.key;
      heading.current?.focus();
    }
  }, [sheet, at, step.key]);
  useEffect(() => {
    const outside = /* @__PURE__ */ __name((event) => {
      const target = event.target;
      if (target && !dialog.current?.contains(target) && !opener.contains(target)) {
        onClose(true);
      }
    }, "outside");
    document.addEventListener("mousedown", outside);
    return () => document.removeEventListener("mousedown", outside);
  }, [opener, onClose]);
  const onKeyDown = /* @__PURE__ */ __name((event) => {
    if (event.key === "Escape") {
      event.preventDefault();
      event.stopPropagation();
      onClose(true);
      return;
    }
    if (event.key === "Tab" && !event.shiftKey) {
      const controls = Array.from(dialog.current?.querySelectorAll("a[href], button") || []);
      if (controls.length && event.target === controls[controls.length - 1]) {
        event.preventDefault();
        onClose(true);
      }
    }
  }, "onKeyDown");
  const category = look.categories.get(step.categoryid);
  const state = stateLine(step, look, now);
  const image = covers ? safeImage(step.image) : "";
  const names = category ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailcategory", children: category.name }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
    lineNumber: 491,
    columnNumber: 30
  }) : null;
  const when = [stepWhen(step, look), stepOpenEnd(step, look)].filter((part) => part !== "").join(" \xB7 ");
  const program = trail.kind === "program";
  const course = step.type === "course";
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      ref: dialog,
      className: popClasses(sheet, !sheet && !at, covers, step.state === "done"),
      role: "dialog",
      "aria-labelledby": TITLE,
      "data-region": "dim-cal-trailpopover",
      "data-step": step.key,
      style: placed(at, covers, step, look),
      onKeyDown,
      children: [
        covers ? /* @__PURE__ */ jsxDEV(Cover, { step, look, image, failed, setFailed, onClose }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 508,
          columnNumber: 17
        }) : /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__traildialogtop", children: [
          names,
          /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-icon dim-cal__close",
              "aria-label": look.strings.calendar_close,
              "data-action": "dim-cal-pop-close",
              onClick: () => onClose(true),
              children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-xmark", "aria-hidden": "true" }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
                lineNumber: 519,
                columnNumber: 25
              })
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
              lineNumber: 512,
              columnNumber: 21
            }
          )
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 510,
          columnNumber: 17
        }),
        /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailpopnames", children: [
          covers ? names : null,
          /* @__PURE__ */ jsxDEV("h2", { ref: heading, className: "dim-cal__poptitle", id: TITLE, tabIndex: -1, children: step.name }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 525,
            columnNumber: 17
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 523,
          columnNumber: 13
        }),
        course ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__trailmeta", "data-region": "dim-cal-trailwhen", children: [
          /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: `${look.strings.calendar_when}: ` }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 529,
            columnNumber: 21
          }),
          when !== "" ? `${when} \xB7 ` : "",
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailsource", children: sourceOf(step, program && when === "", look.strings) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 531,
            columnNumber: 21
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 528,
          columnNumber: 17
        }) : /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__trailmeta", "data-region": "dim-cal-trailwhen", children: [
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailsource", children: typeLabel(look.strings, step.type, true) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 535,
            columnNumber: 21
          }),
          " \xB7 ",
          look.strings.calendar_programnotcourse
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 534,
          columnNumber: 17
        }),
        course && step.coursename !== step.name ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__trailmeta", "data-region": "dim-cal-trailcoursename", children: [
          /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: `${look.strings.calendar_course}: ` }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 542,
            columnNumber: 21
          }),
          step.coursename
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 541,
          columnNumber: 17
        }) : null,
        /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__poprow dim-cal__trailextra", "data-region": "dim-cal-trailposition", children: [
          /* @__PURE__ */ jsxDEV(KindIcon, { kind: trail.kind }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 547,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { children: positionOf(look.strings, trail, step) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 548,
            columnNumber: 17
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 546,
          columnNumber: 13
        }),
        program ? /* @__PURE__ */ jsxDEV(SetLine, { trail, step, strings: look.strings }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 550,
          columnNumber: 24
        }) : null,
        state !== "" ? /* @__PURE__ */ jsxDEV(StatePill, { step, state }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 551,
          columnNumber: 29
        }) : null,
        step.state === "locked" && step.reason !== "" ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__popquiet", "data-region": "dim-cal-trailreason", children: step.reason }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 553,
          columnNumber: 17
        }) : null,
        program ? /* @__PURE__ */ jsxDEV(ProgramDays, { trail, step, look }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 555,
          columnNumber: 24
        }) : null,
        also.length > 0 ? /* @__PURE__ */ jsxDEV(AlsoLines, { also, strings: look.strings }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 556,
          columnNumber: 32
        }) : null,
        /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__popactions dim-cal__trailpopactions", children: [
          /* @__PURE__ */ jsxDEV("a", { className: "btn btn-secondary", href: safeHref(trail.url, look.home), children: program ? look.strings.calendar_programpage : look.strings.calendar_trailpage }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 558,
            columnNumber: 17
          }),
          step.url !== "" ? /* @__PURE__ */ jsxDEV("a", { className: "btn btn-primary", href: safeHref(step.url, look.home), children: mainLabel(step, look.strings) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
            lineNumber: 562,
            columnNumber: 21
          }) : null
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
          lineNumber: 557,
          columnNumber: 13
        })
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailPopover.tsx",
      lineNumber: 497,
      columnNumber: 9
    }
  );
}, "TrailPopover");
var TrailPopover_default = TrailPopover;
export {
  KindIcon,
  ProgramIcon,
  TrailIcon,
  TrailPopover_default as default,
  mainLabel,
  positionOf,
  stateLabel,
  stateLine,
  stepOpenEnd,
  stepWhen,
  typeLabel
};
//# sourceMappingURL=TrailPopover.dev.js.map
