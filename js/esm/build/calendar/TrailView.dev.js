var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The Trilhas view: the trails of the months it holds, one row per trail and its steps under it.
 *
 * - On a desktop, a timeline of contiguous months (trails.ts Loaded): the month in view and the next on a first paint,
 *   another month asked for when the scroll nears the end of what is held or moves back to its start, at most
 *   trails.ts capOf() held. Each step a bar from its start to its end (trails.ts barOf()), a diamond on an expected
 *   completion date, one that began earlier marked at the left edge, one that runs on past what is held cut there, an
 *   open one (a start and no end) its first 30 days and a decorative "no end" chip after it; the trail's own row
 *   carries its span (trails.ts trailBarOf()). Above the days a band names each month held, its name a button that
 *   scrolls to its 1st; a month on its way is a quiet skeleton at the end. Weekends
 *   are hatched, a month's first day is a line, and today is a line down the rows. Consecutive steps are joined by
 *   connectors in the trail's order (trails.ts linksOf()), drawn by the same day arithmetic, aria-hidden. The days have
 *   a fixed width and only they scroll, in TrailScroll.tsx, the trail column held still; a trail's chevron (core's
 *   course-section toggle, its icons rendered by the server) folds its steps away, the view's own state, never saved,
 *   and a press on the trail's span (or its end's diamond) does the same, a pointer's shortcut the chevron names;
 *   with more than one trail each arrives folded, one alone opens (trails.ts arrivedOf()), and the reader's own fold
 *   is kept across every load, except that a new answer holding one trail opens it (freshFolds()); beside the
 *   heading one more toggle expands every trail when any is folded and folds every one when all are open, drawn only
 *   for two trails or more. The legend follows the grid.
 * - A course's row in the trail column is a button: it scrolls the timeline to the course's bar (asking for its month
 *   first when it is not held), then opens the bar's popover once the scroll has ended; a course with no date opens it
 *   on the row. Under its name a quieter line gives its dates (trails.ts datesOf()), which its accessible name carries
 *   too. A mouse over a row lights its bar and over a bar its row (a touch never does).
 * - The desktop timeline has a zoom (trails.ts Zoom, the page's: `zoom`), days, weeks or months, which sets a day's width
 *   (the stylesheet's --dim-cal-trail-day under the section's --week or --month modifier, trails.ts dayWidth() for the
 *   arithmetic). By days the header is the weekdays and the days, today a pill, the weekends hatched; by weeks it is the
 *   weeks from the viewer's first weekday (trails.ts weekCells()), each a short month over its days, the week holding
 *   today tinted; by months the band alone names the months and the header draws the weeks' lines. Off the days no
 *   weekend is shaded; at every zoom a small "Today" tag tops today's line. A bar too narrow for its name
 *   (trails.ts namedBar()) draws none, and is still named by its step for a screen reader.
 * - On a phone, an agenda: each trail in a card, a learner's progress as one segment per step (one bar of the share
 *   done past trails.ts SEGMENTS_MAX steps), the steps in order with their dates, a "Today" line between the steps
 *   behind and the steps ahead (trails.ts todayIndex()).
 * - A program (the row's `kind`) is drawn as a trail is, with what it adds: its kind as a chip (both kinds carry one
 *   while any program is held), its state as a status label ("Overdue" among them), its due date as a marker on its
 *   row and the day of a completion as a diamond, each named in words; its sets as heading rows in reading order, the
 *   rule beside the name, their steps inset one level; each step's type as an icon, a step that is no course with no
 *   date and no page; a dependency drawn only from `after` (trails.ts linksOf()), one a line cannot draw said in words on
 *   the step's line; "No longer required" and "Closed" said in words, never by colour alone. Rows of the two kinds are
 *   keyed apart (`t<id>`, `p<id>`): folds, ids, the popover and the paired hover all read the row's key.
 * - For a learner of the trail each step carries its state (done, current, late, locked, upcoming) as a class and
 *   data-state from that fixed vocabulary, and the trail's row counts the steps done; for anyone else the bars are the
 *   trail colour, the schedule alone. The event types' colours never reach this view.
 * - A step opens its popover (TrailPopover.tsx) on a press, Enter or Space: the bars and the agenda's rows are buttons
 *   named by the step. The popover is drawn beside the scroller, never inside it, so its overflow cannot cut it.
 * - The toolbar's arrows and "Today" ask the view (`nav`): a month back or ahead of the first day in view, animated,
 *   asking for it when needed; the toolbar's title is the months in view (`onRange`), and the address's month is the
 *   month of the first day in view once a scroll settles (`onMonth`): the page's history writes it, never this view.
 *
 * Its one ResizeObserver watches the frame it is drawn in and reports the frame's width alone, the grids' rule
 * (MonthGrid.tsx PHONE): the frame's width does not depend on what it holds, so the phone decision cannot feed back
 * into the measure. Nothing is measured here, and no layout is read to place a bar or a connector: the bars, the
 * weekends and today are grid columns or multiples of the day's width the stylesheet declares; the scroller's reads are
 * TrailScroll's.
 *
 * @module     theme_dimensions/calendar/TrailView
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { Fragment as Fragment2, useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from "react";
import Pending from "@moodle/lms/core/pending";
import { say } from "../daterange/calendar";
import { pressThrough } from "../filterline/press";
import { isWeekend, monthAfter } from "./days";
import { safeHref } from "./model";
import { fill } from "./strings";
import TrailPopover, { KindIcon, TrailIcon, stateLabel, stateLine, stepOpenEnd, stepWhen, typeLabel } from "./TrailPopover";
import TrailScroll from "./TrailScroll";
import {
  OPENING_MONTHS,
  SEGMENTS_MAX,
  alsoIn,
  batchOf,
  capOf,
  SKELETON_DAYS,
  ZOOMS,
  arrivedOf,
  barOf,
  chipLeft,
  datesOf,
  dayAt,
  emptyTrails,
  extendLoaded,
  foldedAll,
  freshFolds,
  linksOf,
  loadedOf,
  mergedOf,
  monthDays,
  monthStep,
  namedBar,
  oneOf,
  openOf,
  pickedOf,
  placesOf,
  todayIndex,
  trailBarOf,
  weekCells,
  weekLabel,
  weekLabelled,
  windowDays
} from "./trails";
const TRIES = 3;
const NO_ICONS = { expanded: "", collapsed: "", collapsedrtl: "" };
const MONTH_YEAR = { month: "long", year: "numeric" };
const MONTH_ONLY = { month: "long" };
const WEEKDAY = { weekday: "narrow" };
const SHORT_DAY = { day: "numeric", month: "short" };
const LONG_DAY = { day: "numeric", month: "long", year: "numeric" };
const LEGEND = ["done", "current", "upcoming", "locked", "late"];
const PROGRAM_LEGEND = ["notrequired", "closed"];
const TYPE_ICONS = {
  course: "fa-graduation-cap",
  attendance: "fa-user-check",
  credits: "fa-coins"
};
const TypeIcon = /* @__PURE__ */ __name(({ type }) => /* @__PURE__ */ jsxDEV("i", { className: `fa ${TYPE_ICONS[type]} dim-cal__trailtype`, "aria-hidden": "true" }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
  lineNumber: 205,
  columnNumber: 5
}), "TypeIcon");
const freshWin = /* @__PURE__ */ __name((answer, month, generation, scope) => ({
  loaded: loadedOf(answer ?? emptyTrails(month)),
  generation,
  scope,
  shift: { key: 0, days: 0 },
  loading: false
}), "freshWin");
const dated = /* @__PURE__ */ __name((step) => step.start > 0 || step.end > 0, "dated");
const stepLabel = /* @__PURE__ */ __name((step, look, now) => [step.name, stepWhen(step, look), stepOpenEnd(step, look), stateLine(step, look, now)].filter((part) => part !== "").join(", "), "stepLabel");
const datesLine = /* @__PURE__ */ __name((step, look) => {
  const dates = datesOf(step.start, step.end, look.zone, look.language);
  if (dates.kind === "from") {
    return fill(look.strings.calendar_trailfrom, dates.text);
  }
  if (dates.kind === "until") {
    return fill(look.strings.calendar_until, dates.text);
  }
  return dates.kind === "none" ? look.strings.calendar_trailnodates : dates.text;
}, "datesLine");
const zoomLabel = /* @__PURE__ */ __name((strings, zoom) => {
  if (zoom === "week") {
    return strings.calendar_trailzoomweek;
  }
  return zoom === "month" ? strings.calendar_trailzoommonth : strings.calendar_trailzoomday;
}, "zoomLabel");
const progressOf = /* @__PURE__ */ __name((trail, look) => {
  if (!trail.enrolled) {
    return "";
  }
  return fill(
    trail.kind === "program" ? look.strings.calendar_programprogress : look.strings.calendar_trailprogress,
    { done: trail.done, count: trail.steps.length }
  );
}, "progressOf");
const coursesOf = /* @__PURE__ */ __name((strings, count) => count === 1 ? strings.landing_trail_onecourse : fill(strings.landing_trail_coursecount, count), "coursesOf");
const metaOf = /* @__PURE__ */ __name((trail, look) => {
  if (trail.kind === "program") {
    return progressOf(trail, look);
  }
  return fill(look.strings.landing_trail_whenjoin, trail.enrolled ? { a: look.strings.calendar_trailenrolled, b: progressOf(trail, look) } : { a: look.strings.calendar_trailnotenrolled, b: coursesOf(look.strings, trail.steps.length) });
}, "metaOf");
const trailsOf = /* @__PURE__ */ __name((strings, count) => count === 1 ? strings.calendar_trailcountone : fill(strings.calendar_trailcountmany, count), "trailsOf");
const countOf = /* @__PURE__ */ __name((strings, answer) => {
  const programs = answer.trails.filter((trail) => trail.kind === "program").length;
  const trails = answer.trails.length - programs;
  if (programs === 0) {
    return fill(strings.landing_trail_whenjoin, {
      a: trailsOf(strings, trails),
      b: coursesOf(strings, answer.trails.reduce((sum, trail) => sum + trail.steps.length, 0))
    });
  }
  const counted = programs === 1 ? strings.calendar_programcountone : fill(strings.calendar_programcountmany, programs);
  return trails === 0 ? counted : fill(strings.landing_trail_whenjoin, { a: counted, b: trailsOf(strings, trails) });
}, "countOf");
const statusOf = /* @__PURE__ */ __name((strings, trail) => {
  if (trail.kind !== "program") {
    return "";
  }
  switch (trail.status) {
    case "completed":
      return strings.calendar_programstatus_completed;
    case "future":
      return strings.calendar_programstatus_future;
    case "failed":
      return strings.calendar_programstatus_failed;
    case "overdue":
      return strings.calendar_programstatus_overdue;
    default:
      return "";
  }
}, "statusOf");
const waitsLine = /* @__PURE__ */ __name((step, line, strings) => {
  if (step.waits === "set") {
    return step.waitsname !== "" ? fill(strings.calendar_programwaitsset, { a: line, b: step.waitsname }) : fill(strings.calendar_programwaitssetany, line);
  }
  if (step.waits === "step") {
    return step.waitsname !== "" ? fill(strings.calendar_programwaitsstep, { a: line, b: step.waitsname }) : fill(strings.calendar_programwaitsstepany, line);
  }
  return line;
}, "waitsLine");
const compact = /* @__PURE__ */ __name((parts) => parts.map((part) => part.type === "literal" && /\p{L}/u.test(part.value) ? " " : part.value).join("").replace(/\s+/g, " ").trim(), "compact");
const shortOf = /* @__PURE__ */ __name((iso, language) => {
  try {
    return compact(new Intl.DateTimeFormat(language, { ...SHORT_DAY, timeZone: "UTC" }).formatToParts(/* @__PURE__ */ new Date(`${iso}T00:00:00Z`)));
  } catch (error) {
    return say(iso, SHORT_DAY, language);
  }
}, "shortOf");
const TrailFilters = /* @__PURE__ */ __name(({ strings, filter, answer, onChange, zoom = "day", onZoom, phone = false, children }) => {
  const options = answer ? answer.options : [];
  const trails = options.filter((option) => option.kind === "trail");
  const programs = options.filter((option) => option.kind === "program");
  const kept = oneOf(filter);
  const both = programs.length > 0;
  const value = kept.program > 0 ? `p${kept.program}` : String(kept.trail);
  const trailOptions = trails.map((option) => /* @__PURE__ */ jsxDEV("option", { value: String(option.id), children: option.name }, option.key, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
    lineNumber: 460,
    columnNumber: 9
  }));
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__toolbar dim-cal__trailtools", "data-region": "dim-cal-trailfilters", children: [
    /* @__PURE__ */ jsxDEV("label", { className: `dim-cal__trailpick${value !== "0" ? " dim-cal__trailpick--chosen" : ""}`, children: [
      /* @__PURE__ */ jsxDEV(TrailIcon, {}, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 465,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: both ? strings.calendar_trailorprogram : strings.calendar_trail }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 466,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV(
        "select",
        {
          className: "dim-cal__trailselect",
          "data-action": "dim-cal-trail",
          value,
          onChange: (event) => onChange(pickedOf(event.currentTarget.value)),
          children: [
            /* @__PURE__ */ jsxDEV("option", { value: "0", children: both ? strings.calendar_trailorprogramall : strings.calendar_trailall }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 473,
              columnNumber: 21
            }),
            programs.length > 0 ? /* @__PURE__ */ jsxDEV("optgroup", { label: strings.calendar_programs, children: programs.map((option) => /* @__PURE__ */ jsxDEV("option", { value: `p${option.id}`, children: option.name }, option.key, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 477,
              columnNumber: 33
            })) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 475,
              columnNumber: 25
            }) : null,
            programs.length > 0 && trails.length > 0 ? /* @__PURE__ */ jsxDEV("optgroup", { label: strings.calendar_trails, children: trailOptions }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 482,
              columnNumber: 25
            }) : null,
            programs.length > 0 ? null : trailOptions
          ]
        },
        void 0,
        true,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 467,
          columnNumber: 17
        }
      ),
      /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-down dim-cal__trailcaret", "aria-hidden": "true" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 486,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 464,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-secondary dim-cal__trailmine",
        "data-action": "dim-cal-trailmine",
        "aria-pressed": filter.mine,
        onClick: () => onChange({ mine: !filter.mine }),
        children: [
          /* @__PURE__ */ jsxDEV("i", { className: "fa fa-user", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 495,
            columnNumber: 17
          }),
          strings.calendar_trailmine
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 488,
        columnNumber: 13
      }
    ),
    children,
    /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__spacer" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 499,
      columnNumber: 13
    }),
    onZoom && !phone ? /* @__PURE__ */ jsxDEV(
      "span",
      {
        className: "dim-cal__trailzoom",
        role: "group",
        "aria-label": strings.calendar_trailzoom,
        "data-region": "dim-cal-trailzoom",
        children: ZOOMS.map((one) => /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "dim-cal__trailzoombtn",
            "data-action": "dim-cal-trailzoom",
            "data-zoom": one,
            "aria-pressed": one === zoom,
            onClick: () => onZoom(one),
            children: zoomLabel(strings, one)
          },
          one,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 508,
            columnNumber: 25
          }
        ))
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 501,
        columnNumber: 17
      }
    ) : null,
    answer && answer.trails.length > 0 ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailcount", "data-region": "dim-cal-trailcount", children: countOf(strings, answer) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 523,
      columnNumber: 17
    }) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
    lineNumber: 463,
    columnNumber: 9
  });
}, "TrailFilters");
const useArrivals = /* @__PURE__ */ __name((ids, fresh) => {
  const [arrivals, setArrivals] = useState({});
  const arriving = fresh ? {} : arrivedOf(arrivals, ids);
  if (arriving !== arrivals) {
    setArrivals(arriving);
  }
  return arriving;
}, "useArrivals");
const TrailView = /* @__PURE__ */ __name(({
  look,
  month,
  answer,
  today,
  now,
  phone,
  captionid,
  chosen = "",
  zoom = "day",
  firstday = 0,
  icons = NO_ICONS,
  covers = true,
  fetch,
  scope = "",
  nav,
  onRange,
  onMonth,
  onDrawn,
  onWidth
}) => {
  const root = useRef(null);
  const width = useRef(onWidth);
  width.current = onWidth;
  const [seen, setSeen] = useState(answer);
  const [win, setWin] = useState(() => freshWin(answer, month, 0, scope));
  const [popped, setPopped] = useState(null);
  const [folds, setFolds] = useState({});
  const [inview, setInview] = useState("");
  const control = useRef(null);
  const viewed = useRef({ first: 0, last: 0 });
  const ranged = useRef("");
  const busy = useRef(false);
  const generation = useRef(win.generation);
  const wanted = useRef(null);
  const finding = useRef(null);
  const asked = useRef(0);
  const failed = useRef("");
  const scoped = useRef(scope);
  scoped.current = scope;
  const zooming = useRef(zoom);
  zooming.current = zoom;
  const fresh = seen !== answer;
  if (fresh) {
    setSeen(answer);
    setWin((was) => freshWin(answer, month, was.generation + 1, scope));
    setFolds((was) => freshFolds(was, answer));
  }
  generation.current = win.generation;
  const merged = useMemo(() => mergedOf(win.loaded, look.zone), [win.loaded, look.zone]);
  const ids = useMemo(() => merged.trails.map((one) => one.key), [merged]);
  const arriving = useArrivals(ids, fresh);
  const isOpen = /* @__PURE__ */ __name((key) => openOf(key, folds, arriving), "isOpen");
  const allopen = ids.every(isOpen);
  const days = useMemo(() => windowDays(win.loaded.months), [win.loaded]);
  const columns = days.length + (win.loading ? SKELETON_DAYS : 0);
  const timeline = !phone && merged.trails.length > 0;
  useEffect(() => {
    const frame = root.current?.parentElement || null;
    if (!frame || typeof ResizeObserver === "undefined") {
      return void 0;
    }
    const observer = new ResizeObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.target === frame && entry.contentRect.width > 0) {
          width.current(entry.contentRect.width);
        }
      });
    });
    observer.observe(frame);
    return () => observer.disconnect();
  }, []);
  useEffect(() => setPopped(null), [answer]);
  useEffect(() => {
    if (!timeline) {
      ranged.current = "";
      onRange?.(null);
    }
  }, [timeline]);
  useLayoutEffect(() => {
    root.current?.querySelectorAll("[data-lit]").forEach((element) => element.removeAttribute("data-lit"));
  }, [win.loaded, folds, arriving]);
  useLayoutEffect(() => onDrawn?.(merged), [merged]);
  useEffect(() => () => finding.current?.resolve(), []);
  const close = useCallback((refocus) => {
    setPopped((was) => {
      if (was && refocus) {
        was.opener.focus();
      }
      return null;
    });
  }, []);
  const found = /* @__PURE__ */ __name(() => {
    finding.current?.resolve();
    finding.current = null;
  }, "found");
  const extend = /* @__PURE__ */ __name((target) => {
    if (!fetch || busy.current || scoped.current !== win.scope) {
      return;
    }
    busy.current = true;
    const set = generation.current;
    const askedwith = win.scope;
    const ahead = target > win.loaded.months[win.loaded.months.length - 1];
    const count = batchOf(zooming.current, win.loaded.months.length);
    setWin((was) => ({ ...was, loading: ahead }));
    const pending = new Pending("theme_dimensions/calendar:trailmonth");
    fetch(ahead ? target : monthAfter(target, 1 - count), count).then((got) => {
      setWin((was) => {
        if (was.generation !== set || scoped.current !== askedwith) {
          return was;
        }
        const grown = extendLoaded(was.loaded, got, capOf(zooming.current));
        if (!grown) {
          return { ...was, loading: false };
        }
        const shift = grown.shift === 0 ? was.shift : { key: was.shift.key + 1, days: grown.shift };
        return { ...was, loaded: grown.loaded, shift, loading: false };
      });
      return got;
    }).catch(() => {
      failed.current = target;
    }).finally(() => {
      busy.current = false;
      pending.resolve();
      setWin((was) => ({ ...was, loading: false }));
    });
  }, "extend");
  const jump = /* @__PURE__ */ __name((target) => {
    if (!fetch || busy.current || scoped.current !== win.scope) {
      return;
    }
    busy.current = true;
    const set = generation.current;
    const askedwith = win.scope;
    const pending = new Pending("theme_dimensions/calendar:trailmonth");
    fetch(target, OPENING_MONTHS).then(async (got) => {
      await pressThrough();
      setWin((was) => was.generation === set && scoped.current === askedwith ? freshWin(got, target, was.generation + 1, askedwith) : was);
      return got;
    }).catch(() => {
      failed.current = target;
    }).finally(() => {
      busy.current = false;
      pending.resolve();
      setWin((was) => ({ ...was, loading: false }));
    });
  }, "jump");
  const reach = /* @__PURE__ */ __name((target) => {
    const months = win.loaded.months;
    if (months.includes(target)) {
      return;
    }
    if (target === monthAfter(months[months.length - 1], 1) || target === monthAfter(months[0], -1)) {
      extend(target);
    } else {
      jump(target);
    }
  }, "reach");
  const openOn = /* @__PURE__ */ __name((trailkey, stepkey) => {
    const bar = root.current?.querySelector(
      `[data-trail="${trailkey}"] [data-region="dim-cal-trailstep"][data-step="${stepkey}"]`
    );
    if (bar && !bar.closest("[hidden]")) {
      setPopped({ trail: trailkey, step: stepkey, opener: bar });
    }
    found();
  }, "openOn");
  const arrived = /* @__PURE__ */ __name((trailkey, stepkey, reached) => {
    if (reached) {
      openOn(trailkey, stepkey);
    } else {
      found();
    }
  }, "arrived");
  const pursue = /* @__PURE__ */ __name(() => {
    const want = wanted.current;
    const scroller = control.current;
    if (!want || !scroller) {
      return;
    }
    if (want.tries > TRIES) {
      wanted.current = null;
      found();
      return;
    }
    if (want.kind === "month") {
      const at = days.indexOf(`${want.month}-01`);
      if (at < 0) {
        want.tries++;
        reach(want.month);
        return;
      }
      wanted.current = null;
      scroller.go({ kind: "day", index: at });
      return;
    }
    if (want.kind === "today") {
      const at = days.indexOf(today);
      if (at < 0) {
        want.tries++;
        reach(today.slice(0, 7));
        return;
      }
      wanted.current = null;
      scroller.go({ kind: "today", index: at, month: days.indexOf(`${today.slice(0, 7)}-01`) });
      return;
    }
    const step = merged.trails.find((trail) => trail.key === want.trail)?.steps.find((one) => one.key === want.step);
    if (!step) {
      wanted.current = null;
      found();
      return;
    }
    const bar = barOf(step, days, look.zone);
    if (bar) {
      wanted.current = null;
      const ticket = asked.current;
      scroller.go({ kind: "step", index: bar.from }).then((reached) => {
        if (ticket === asked.current) {
          arrived(want.trail, want.step, reached);
        }
        return reached;
      }).catch(found);
      return;
    }
    want.tries++;
    reach(look.zone.day(step.start > 0 ? step.start : step.end).slice(0, 7));
  }, "pursue");
  useEffect(() => pursue(), [win]);
  const aim = /* @__PURE__ */ __name((next) => {
    asked.current++;
    failed.current = "";
    found();
    wanted.current = next;
    pursue();
  }, "aim");
  const find = /* @__PURE__ */ __name((trail, step, row) => {
    asked.current++;
    failed.current = "";
    found();
    if (!dated(step)) {
      wanted.current = null;
      setPopped({ trail: trail.key, step: step.key, opener: row });
      return;
    }
    finding.current = new Pending("theme_dimensions/calendar:trailfind");
    wanted.current = { kind: "step", trail: trail.key, step: step.key, tries: 0 };
    pursue();
  }, "find");
  if (nav) {
    nav.current = {
      /**
       * A month back or ahead of the first day in view.
       *
       * @param {number} direction -1 back, 1 ahead.
       * @returns {boolean} Whether the timeline took it.
       */
      step: /* @__PURE__ */ __name((direction) => {
        if (!timeline || days.length === 0) {
          return false;
        }
        const first = days[viewed.current.first] ?? days[0];
        aim({ kind: "month", month: monthStep(first, direction), tries: 0 });
        return true;
      }, "step"),
      /**
       * Today, from its month's 1st.
       *
       * @returns {boolean} Whether the timeline took it.
       */
      today: /* @__PURE__ */ __name(() => {
        if (!timeline) {
          return false;
        }
        aim({ kind: "today", tries: 0 });
        return true;
      }, "today")
    };
  }
  const viewing = /* @__PURE__ */ __name((first, last, near) => {
    if (days.length === 0) {
      return;
    }
    const from = days[Math.min(first, days.length - 1)];
    const to = days[Math.min(last, days.length - 1)];
    viewed.current = { first: Math.min(first, days.length - 1), last: Math.min(last, days.length - 1) };
    const range = `${from.slice(0, 7)}:${to.slice(0, 7)}`;
    if (range !== ranged.current) {
      ranged.current = range;
      onRange?.({ first: from, last: to });
    }
    setInview((was) => was === from.slice(0, 7) ? was : from.slice(0, 7));
    const months = win.loaded.months;
    let target = "";
    if (near === "end") {
      target = monthAfter(months[months.length - 1], 1);
    } else if (near === "start") {
      target = monthAfter(months[0], -1);
    }
    const full = near === "end" && months.length >= capOf(zoom) && first === 0;
    if (target !== "" && target !== failed.current && !full) {
      extend(target);
    }
  }, "viewing");
  const settled = /* @__PURE__ */ __name((first) => {
    const day = days[Math.min(first, days.length - 1)];
    if (day) {
      onMonth?.(day.slice(0, 7));
    }
  }, "settled");
  const lit = /* @__PURE__ */ __name((key, on) => (event) => {
    if (event.pointerType !== "mouse") {
      return;
    }
    root.current?.querySelectorAll(`[data-pair="${key}"]`).forEach((element) => {
      element.toggleAttribute("data-lit", on);
    });
  }, "lit");
  const fold = /* @__PURE__ */ __name((key) => {
    const open = isOpen(key);
    setFolds((was) => ({ ...was, [key]: !open }));
  }, "fold");
  const foldAll = /* @__PURE__ */ __name(() => {
    setFolds((was) => foldedAll(was, ids, allopen));
  }, "foldAll");
  const chevrons = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV(
      "span",
      {
        className: "expanded-icon icon-no-margin",
        dangerouslySetInnerHTML: { __html: icons.expanded }
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1033,
        columnNumber: 13
      }
    ),
    /* @__PURE__ */ jsxDEV("span", { className: "collapsed-icon icon-no-margin", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dir-rtl-hide", dangerouslySetInnerHTML: { __html: icons.collapsed } }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1038,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "dir-ltr-hide", dangerouslySetInnerHTML: { __html: icons.collapsedrtl } }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1039,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1037,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
    lineNumber: 1032,
    columnNumber: 9
  }), "chevrons");
  const todayat = days.indexOf(today);
  const openat = today.startsWith(win.loaded.months[0]) ? todayat : -1;
  const grid = { "--dim-cal-trail-days": String(columns) };
  const poppedtrail = popped ? merged.trails.find((trail) => trail.key === popped.trail) : void 0;
  const poppedstep = poppedtrail?.steps.find((step) => step.key === popped?.step);
  const learner = merged.trails.some((trail) => trail.enrolled);
  const mixed = merged.trails.some((trail) => trail.kind === "program");
  const programstates = PROGRAM_LEGEND.filter((state) => merged.trails.some((trail) => trail.steps.some((step) => step.state === state)));
  const starts = win.loaded.months.map((one) => ({ month: one, at: days.indexOf(`${one}-01`), length: monthDays(one).length }));
  const bydays = zoom === "day";
  const cells = bydays ? [] : weekCells(days, firstday);
  const shortDay = /* @__PURE__ */ __name((timestamp) => shortOf(look.zone.day(timestamp), look.language), "shortDay");
  const stepDay = /* @__PURE__ */ __name((step) => {
    const at = step.end > 0 ? step.end : step.start;
    return at > 0 ? shortDay(at) : "";
  }, "stepDay");
  const longDay = /* @__PURE__ */ __name((timestamp) => say(look.zone.day(timestamp), LONG_DAY, look.language), "longDay");
  const elsewhere = /* @__PURE__ */ __name((trail, step) => alsoIn(merged.trails, trail, step), "elsewhere");
  const stepLine = /* @__PURE__ */ __name((trail, step) => {
    let line = datesLine(step, look);
    if (trail.kind === "program" && !dated(step)) {
      if (step.type !== "course") {
        line = fill(look.strings.calendar_programnodatestype, typeLabel(look.strings, step.type));
      } else if (step.state === "done" && step.completed > 0) {
        line = fill(look.strings.calendar_programnodatesdone, shortDay(step.completed));
      } else {
        line = look.strings.calendar_programnodates;
      }
    }
    if (PROGRAM_LEGEND.includes(step.state)) {
      line = fill(look.strings.landing_trail_whenjoin, { a: stateLabel(look.strings, step.state), b: line });
    }
    line = waitsLine(step, line, look.strings);
    const others = elsewhere(trail, step);
    if (others.length > 0) {
      line = fill(
        others[0].kind === "program" ? look.strings.calendar_alsoinprogram : look.strings.calendar_alsointrail,
        line
      );
    }
    return line;
  }, "stepLine");
  const pairOf = /* @__PURE__ */ __name((trail, step) => `${trail.key}-${step.key}`, "pairOf");
  const popping = /* @__PURE__ */ __name((trail, step) => popped?.trail === trail.key && popped.step === step.key, "popping");
  const completion = /* @__PURE__ */ __name((timestamp, key) => {
    const at = dayAt(timestamp, days, look.zone);
    return at < 0 ? null : /* @__PURE__ */ jsxDEV(
      "span",
      {
        className: "dim-cal__traildiamond dim-cal__traildiamond--done dim-cal__traildiamond--completion",
        style: { gridColumn: String(at + 2), gridRow: "1" },
        role: "img",
        "aria-label": fill(look.strings.calendar_programcompletedon, longDay(timestamp)),
        "data-region": "dim-cal-trailcompletion"
      },
      key,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1158,
        columnNumber: 13
      }
    );
  }, "completion");
  const stepCompletion = /* @__PURE__ */ __name((trail, step) => trail.kind === "program" && step.state === "done" ? completion(step.completed, "completion") : null, "stepCompletion");
  const kindChip = /* @__PURE__ */ __name((trail) => mixed ? /* @__PURE__ */ jsxDEV("span", { className: `dim-cal__trailkind dim-cal__trailkind--${trail.kind}`, "data-region": "dim-cal-trailkind", children: [
    /* @__PURE__ */ jsxDEV(KindIcon, { kind: trail.kind }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1187,
      columnNumber: 13
    }),
    trail.kind === "program" ? look.strings.calendar_kindprogram : look.strings.calendar_trail
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
    lineNumber: 1186,
    columnNumber: 9
  }) : null, "kindChip");
  const statusChip = /* @__PURE__ */ __name((trail) => {
    const words = statusOf(look.strings, trail);
    return words === "" ? null : /* @__PURE__ */ jsxDEV(
      "span",
      {
        className: `dim-cal__trailstatus dim-cal__trailstatus--${trail.status}`,
        "data-region": "dim-cal-trailstatus",
        children: words
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1201,
        columnNumber: 13
      }
    );
  }, "statusChip");
  const opener = /* @__PURE__ */ __name((trail, step, className, style, content) => /* @__PURE__ */ jsxDEV(
    "button",
    {
      type: "button",
      className,
      style,
      "aria-label": stepLabel(step, look, now),
      "aria-expanded": popping(trail, step),
      "data-region": "dim-cal-trailstep",
      "data-step": step.key,
      "data-pair": pairOf(trail, step),
      "data-state": step.state || void 0,
      onClick: (event) => setPopped({ trail: trail.key, step: step.key, opener: event.currentTarget }),
      onPointerEnter: lit(pairOf(trail, step), true),
      onPointerLeave: lit(pairOf(trail, step), false),
      children: content
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1219,
      columnNumber: 9
    }
  ), "opener");
  const stepRow = /* @__PURE__ */ __name((trail, step) => {
    const program = trail.kind === "program";
    const bar = barOf(step, days, look.zone);
    const chip = bar ? chipLeft(bar, days.length, zoom) : null;
    const tone = step.state ? `--${step.state}` : "";
    let drawn = null;
    let diamond = null;
    if (bar) {
      const classes = "dim-cal__trailbar" + (tone ? ` dim-cal__trailbar${tone}` : "") + (bar.before ? " dim-cal__trailbar--before" : "") + (bar.after ? " dim-cal__trailbar--after" : "") + (bar.milestone ? " dim-cal__trailbar--milestone" : "") + (step.next ? " dim-cal__trailbar--next" : "");
      drawn = opener(
        trail,
        step,
        classes,
        { gridColumn: `${bar.from + 2} / ${bar.to + 3}`, gridRow: "1" },
        namedBar(bar, zoom) ? step.name : null
      );
      if (bar.milestone) {
        diamond = /* @__PURE__ */ jsxDEV(
          "span",
          {
            className: "dim-cal__traildiamond" + (tone ? ` dim-cal__traildiamond${tone}` : ""),
            style: { gridColumn: String(bar.to + 2), gridRow: "1" },
            "aria-hidden": "true"
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1261,
            columnNumber: 21
          }
        );
      }
    }
    const dates = stepLine(trail, step);
    return /* @__PURE__ */ jsxDEV(
      "div",
      {
        className: "dim-cal__trailrow dim-cal__trailrow--step" + (step.group !== "" ? " dim-cal__trailrow--inset" : ""),
        "data-step": step.key,
        children: [
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillabel dim-cal__trailsteplabel", children: /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "dim-cal__trailfind",
              "data-region": "dim-cal-trailrow",
              "data-step": step.key,
              "data-pair": pairOf(trail, step),
              "aria-label": dated(step) ? fill(look.strings.calendar_trailshow, `${step.name}, ${dates}`) : void 0,
              "aria-haspopup": "dialog",
              "aria-expanded": popping(trail, step),
              onClick: (event) => find(trail, step, event.currentTarget),
              onPointerEnter: lit(pairOf(trail, step), true),
              onPointerLeave: lit(pairOf(trail, step), false),
              children: [
                /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailnum" + (tone ? ` dim-cal__trailnum${tone}` : ""), "aria-hidden": "true", children: step.position }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1290,
                  columnNumber: 25
                }),
                /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailnames", children: [
                  /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailname", children: [
                    program ? /* @__PURE__ */ jsxDEV(TypeIcon, { type: step.type }, void 0, false, {
                      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                      lineNumber: 1295,
                      columnNumber: 44
                    }) : null,
                    step.name
                  ] }, void 0, true, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1294,
                    columnNumber: 29
                  }),
                  /* @__PURE__ */ jsxDEV(
                    "small",
                    {
                      className: `dim-cal__traildates${dated(step) ? "" : " dim-cal__traildates--none"}`,
                      "data-region": "dim-cal-traildates",
                      children: dates
                    },
                    void 0,
                    false,
                    {
                      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                      lineNumber: 1298,
                      columnNumber: 29
                    }
                  )
                ] }, void 0, true, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1293,
                  columnNumber: 25
                }),
                dated(step) ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-crosshairs dim-cal__traillocate", "aria-hidden": "true" }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1304,
                  columnNumber: 29
                }) : null
              ]
            },
            void 0,
            true,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1277,
              columnNumber: 21
            }
          ) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1276,
            columnNumber: 17
          }),
          drawn,
          diamond,
          stepCompletion(trail, step),
          chip !== null ? /* @__PURE__ */ jsxDEV(
            "span",
            {
              className: "dim-cal__trailnoend",
              style: { "--dim-cal-chip-start": `${chip}rem` },
              "aria-hidden": "true",
              children: look.strings.calendar_trailopenchip
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1312,
              columnNumber: 21
            }
          ) : null
        ]
      },
      step.key,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1271,
        columnNumber: 13
      }
    );
  }, "stepRow");
  const trailRows = /* @__PURE__ */ __name((trail) => {
    const open = isOpen(trail.key);
    const span = trailBarOf(trail, days, look.zone);
    const steps = `dim-cal-trailsteps-${trail.key}`;
    const links = linksOf(trail.steps, days, look.zone, open, zoom);
    const program = trail.kind === "program";
    const places = placesOf(trail.steps);
    const due = program ? dayAt(trail.due, days, look.zone) : -1;
    return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trail", role: "group", "aria-label": trail.name, "data-trail": trail.key, children: [
      /* @__PURE__ */ jsxDEV(
        "div",
        {
          className: "dim-cal__trailrow dim-cal__trailrow--trail" + (chosen === trail.key ? " dim-cal__trailrow--chosen" : ""),
          children: [
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillabel dim-cal__trailcaption", children: [
              /* @__PURE__ */ jsxDEV(
                "button",
                {
                  type: "button",
                  className: `btn btn-icon icons-collapse-expand dim-cal__trailfold${open ? "" : " collapsed"}`,
                  "data-action": "dim-cal-trailfold",
                  "aria-expanded": open,
                  "aria-controls": steps,
                  "aria-label": fill(
                    program ? look.strings.calendar_programtoggle : look.strings.calendar_trailtoggle,
                    trail.name
                  ),
                  onClick: () => fold(trail.key),
                  children: chevrons()
                },
                void 0,
                false,
                {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1344,
                  columnNumber: 25
                }
              ),
              /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailnames", children: [
                /* @__PURE__ */ jsxDEV("a", { className: "dim-cal__trailname dim-cal__trailname--trail", href: safeHref(trail.url, look.home), children: trail.name }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1357,
                  columnNumber: 29
                }),
                /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailmetaline", children: [
                  kindChip(trail),
                  /* @__PURE__ */ jsxDEV("small", { className: "dim-cal__trailmeta", "data-region": "dim-cal-trailmeta", children: metaOf(trail, look) }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1362,
                    columnNumber: 33
                  }),
                  statusChip(trail)
                ] }, void 0, true, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1360,
                  columnNumber: 29
                })
              ] }, void 0, true, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1356,
                columnNumber: 25
              })
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1343,
              columnNumber: 21
            }),
            span ? /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__trailspan" + (span.before ? " dim-cal__trailspan--before" : "") + (span.after ? " dim-cal__trailspan--after" : ""),
                style: { gridColumn: `${span.from + 2} / ${span.to + 3}`, gridRow: "1" },
                "data-action": "dim-cal-trailspan",
                "aria-hidden": "true",
                onClick: () => fold(trail.key)
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1368,
                columnNumber: 25
              }
            ) : null,
            span && !span.after && !span.open ? /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__traildiamond dim-cal__traildiamond--trail",
                style: { gridColumn: String(span.to + 2), gridRow: "1" },
                "data-action": "dim-cal-trailspan",
                "aria-hidden": "true",
                onClick: () => fold(trail.key)
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1378,
                columnNumber: 25
              }
            ) : null,
            program && trail.status === "completed" ? completion(trail.completed, "completion") : null,
            due >= 0 ? /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__traildue",
                style: { gridColumn: String(due + 2), gridRow: "1" },
                role: "img",
                "aria-label": fill(look.strings.calendar_programdue, longDay(trail.due)),
                "data-region": "dim-cal-traildue",
                children: /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailduetag", "aria-hidden": "true", children: fill(look.strings.calendar_programduetag, shortDay(trail.due)) }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1395,
                  columnNumber: 29
                })
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1388,
                columnNumber: 25
              }
            ) : null
          ]
        },
        void 0,
        true,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1339,
          columnNumber: 17
        }
      ),
      /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailsteprows", id: steps, hidden: !open, children: [
        trail.steps.map((step, index) => {
          const group = places[index].heading ? trail.groups.find((one) => one.key === step.group) : void 0;
          return /* @__PURE__ */ jsxDEV(Fragment2, { children: [
            places[index].heading ? /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailrow dim-cal__trailrow--set", "data-region": "dim-cal-trailset", children: /* @__PURE__ */ jsxDEV("h4", { className: "dim-cal__traillabel dim-cal__trailsteplabel dim-cal__trailsetlabel", children: [
              /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailsetname", children: group ? group.label : "" }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1409,
                columnNumber: 45
              }),
              group && group.rule !== "" ? /* @__PURE__ */ jsxDEV("small", { className: "dim-cal__trailsetrule", children: group.rule }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1411,
                columnNumber: 49
              }) : null
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1408,
              columnNumber: 41
            }) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1407,
              columnNumber: 37
            }) : null,
            stepRow(trail, step)
          ] }, step.key, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1405,
            columnNumber: 29
          });
        }),
        trail.stepstruncated ? /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailrow dim-cal__trailrow--more", "data-region": "dim-cal-trailmore", children: /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillabel dim-cal__trailsteplabel dim-cal__trailmorelabel", children: /* @__PURE__ */ jsxDEV("a", { href: safeHref(trail.url, look.home), children: look.strings.calendar_programtruncated }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1423,
          columnNumber: 33
        }) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1422,
          columnNumber: 29
        }) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1421,
          columnNumber: 25
        }) : null,
        links.length > 0 ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillinks", "data-region": "dim-cal-traillinks", "aria-hidden": "true", children: links.map((piece, index) => /* @__PURE__ */ jsxDEV(
          "span",
          {
            className: `dim-cal__traillink dim-cal__traillink--${piece.kind}`,
            style: {
              "--dim-cal-link-start": `${piece.left}rem`,
              top: `${piece.top}rem`,
              width: `${piece.width}rem`,
              height: `${piece.height}rem`
            }
          },
          `${index}-${piece.kind}`,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1430,
            columnNumber: 33
          }
        )) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1428,
          columnNumber: 25
        }) : null
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1401,
        columnNumber: 17
      })
    ] }, trail.key, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1338,
      columnNumber: 13
    });
  }, "trailRows");
  const band = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: "dim-cal__trailrow dim-cal__trailrow--band",
      role: "group",
      "aria-label": look.strings.calendar_trailmonths,
      "data-region": "dim-cal-trailmonths",
      children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillabel", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1461,
          columnNumber: 13
        }),
        starts.map((entry) => /* @__PURE__ */ jsxDEV(
          "span",
          {
            className: `dim-cal__trailmonth${entry.month === inview ? " dim-cal__trailmonth--inview" : ""}`,
            style: { gridColumn: `${entry.at + 2} / ${entry.at + entry.length + 2}`, gridRow: "1" },
            children: /* @__PURE__ */ jsxDEV(
              "button",
              {
                type: "button",
                className: "dim-cal__trailmonthname",
                "data-action": "dim-cal-trailmonth",
                "data-month": entry.month,
                "aria-current": entry.month === inview ? "true" : void 0,
                onClick: () => aim({ kind: "month", month: entry.month, tries: 0 }),
                children: say(`${entry.month}-01`, zoom === "month" ? MONTH_ONLY : MONTH_YEAR, look.language)
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1468,
                columnNumber: 21
              }
            )
          },
          entry.month,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1463,
            columnNumber: 17
          }
        )),
        win.loading ? /* @__PURE__ */ jsxDEV(
          "span",
          {
            className: "dim-cal__trailmonth dim-cal__trailmonth--loading",
            style: { gridColumn: `${days.length + 2} / ${columns + 2}`, gridRow: "1" },
            "data-region": "dim-cal-trailloading",
            "aria-hidden": "true",
            children: /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailskeleton" }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1487,
              columnNumber: 21
            })
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1481,
            columnNumber: 17
          }
        ) : null
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1455,
      columnNumber: 9
    }
  ), "band");
  const desk = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV(
      TrailScroll,
      {
        days: columns,
        todayat,
        openat,
        opening: String(win.generation),
        shift: win.shift,
        zoom,
        control,
        onView: viewing,
        onSettle: settled,
        strings: look.strings,
        children: /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailgrid", "data-region": "dim-cal-trailgrid", style: grid, children: [
          band(),
          /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailrow dim-cal__trailrow--head", children: [
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillabel dim-cal__trailheading", children: [
              ids.length > 1 ? /* @__PURE__ */ jsxDEV(
                "button",
                {
                  type: "button",
                  className: "btn btn-icon icons-collapse-expand dim-cal__trailfold dim-cal__trailfoldall" + (allopen ? "" : " collapsed"),
                  "data-action": "dim-cal-trailfoldall",
                  "aria-expanded": allopen,
                  "aria-controls": ids.map((key) => `dim-cal-trailsteps-${key}`).join(" "),
                  "aria-label": allopen ? look.strings.calendar_trailcollapseall : look.strings.calendar_trailexpandall,
                  onClick: foldAll,
                  children: chevrons()
                },
                void 0,
                false,
                {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1517,
                  columnNumber: 33
                }
              ) : null,
              /* @__PURE__ */ jsxDEV("span", { "aria-hidden": "true", children: look.strings.calendar_trailheading }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1531,
                columnNumber: 29
              })
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1515,
              columnNumber: 25
            }),
            bydays ? days.map((iso, index) => /* @__PURE__ */ jsxDEV(
              "span",
              {
                "aria-hidden": "true",
                className: `dim-cal__trailday${isWeekend(iso) ? " dim-cal__trailday--weekend" : ""}${index === todayat ? " dim-cal__trailday--today" : ""}${iso.endsWith("-01") && index > 0 ? " dim-cal__trailday--first" : ""}`,
                "data-day": iso,
                children: [
                  /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailweekday", children: say(iso, WEEKDAY, look.language) }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1542,
                    columnNumber: 33
                  }),
                  /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traildaynum", children: Number(iso.slice(8, 10)) }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1543,
                    columnNumber: 33
                  })
                ]
              },
              iso,
              true,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1534,
                columnNumber: 29
              }
            )) : cells.map((cell) => /* @__PURE__ */ jsxDEV(
              "span",
              {
                "aria-hidden": "true",
                className: "dim-cal__trailweek" + (zoom === "week" && today >= cell.first && today <= cell.last ? " dim-cal__trailweek--today" : "") + (cell.first.endsWith("-01") && cell.at > 0 ? " dim-cal__trailweek--first" : ""),
                style: { gridColumn: `${cell.at + 2} / ${cell.at + cell.length + 2}`, gridRow: "1" },
                "data-region": "dim-cal-trailweek",
                "data-week": cell.first,
                children: weekLabelled(cell, zoom) ? /* @__PURE__ */ jsxDEV(Fragment, { children: [
                  /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailweekmonth", children: weekLabel(cell, look.language).kicker }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1559,
                    columnNumber: 41
                  }),
                  /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailweekdays", children: weekLabel(cell, look.language).days }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1560,
                    columnNumber: 41
                  })
                ] }, void 0, true, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                  lineNumber: 1558,
                  columnNumber: 37
                }) : null
              },
              cell.first,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1546,
                columnNumber: 29
              }
            ))
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1514,
            columnNumber: 21
          }),
          /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailground", "aria-hidden": "true", children: [
            bydays ? days.map((iso, index) => isWeekend(iso) ? /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__trailweekend",
                style: { "--dim-cal-trail-at": String(index) }
              },
              iso,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1568,
                columnNumber: 29
              }
            ) : null) : null,
            cells.filter((cell) => cell.at > 0 && !cell.first.endsWith("-01")).map((cell) => /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__trailweekline",
                style: { "--dim-cal-trail-at": String(cell.at) }
              },
              cell.first,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1575,
                columnNumber: 29
              }
            )),
            starts.filter((entry) => entry.at > 0).map((entry) => /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__trailmonthedge",
                style: { "--dim-cal-trail-at": String(entry.at) }
              },
              entry.month,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1582,
                columnNumber: 29
              }
            )),
            todayat >= 0 ? /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__trailnow",
                style: { "--dim-cal-trail-at": String(todayat) }
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1589,
                columnNumber: 29
              }
            ) : null,
            todayat >= 0 ? /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__trailnowtag",
                "data-region": "dim-cal-trailnowtag",
                style: { "--dim-cal-trail-at": String(todayat) },
                children: look.strings.calendar_today
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1595,
                columnNumber: 29
              }
            ) : null
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1566,
            columnNumber: 21
          }),
          merged.trails.map((trail) => trailRows(trail))
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1512,
          columnNumber: 17
        })
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1500,
        columnNumber: 13
      }
    ),
    /* @__PURE__ */ jsxDEV("ul", { className: "dim-cal__traillegend", "data-region": "dim-cal-traillegend", children: [
      learner ? [...LEGEND, ...programstates].map((state) => /* @__PURE__ */ jsxDEV("li", { children: [
        /* @__PURE__ */ jsxDEV("span", { className: `dim-cal__trailswatch dim-cal__trailswatch--${state}`, "aria-hidden": "true" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1608,
          columnNumber: 25
        }),
        stateLabel(look.strings, state)
      ] }, state, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1607,
        columnNumber: 21
      })) : null,
      /* @__PURE__ */ jsxDEV("li", { children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailswatch", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1613,
          columnNumber: 21
        }),
        look.strings.calendar_trailnotenrolled
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1612,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("li", { children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traildiamond dim-cal__traildiamond--legend", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1617,
          columnNumber: 21
        }),
        mixed ? look.strings.calendar_traillegendmilestone : look.strings.calendar_trailexpected
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1616,
        columnNumber: 17
      }),
      mixed ? /* @__PURE__ */ jsxDEV("li", { children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillegendlink", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1622,
          columnNumber: 25
        }),
        look.strings.calendar_traillegendlink
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1621,
        columnNumber: 21
      }) : null,
      /* @__PURE__ */ jsxDEV("li", { children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__traillegendnow", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1627,
          columnNumber: 21
        }),
        look.strings.calendar_today
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1626,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1605,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
    lineNumber: 1499,
    columnNumber: 9
  }), "desk");
  const todayLine = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__trailtoday", "data-region": "dim-cal-trailtoday", children: [
    /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailtodayword", children: look.strings.calendar_today }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1641,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailtodayline", "aria-hidden": "true" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1642,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailtodaydate", children: shortOf(today, look.language) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1643,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
    lineNumber: 1640,
    columnNumber: 9
  }), "todayLine");
  const agendaStep = /* @__PURE__ */ __name((trail, step) => {
    const program = trail.kind === "program";
    return opener(trail, step, "dim-cal__trailstepname", void 0, /* @__PURE__ */ jsxDEV(Fragment, { children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailstepdate", children: program && !dated(step) ? /* @__PURE__ */ jsxDEV("span", { "aria-hidden": "true", children: "\u2014" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1660,
        columnNumber: 48
      }) : stepDay(step) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1659,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailstepbar", "aria-hidden": "true" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1662,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailsteptext", children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailstepline", children: [
          program ? /* @__PURE__ */ jsxDEV(TypeIcon, { type: step.type }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1665,
            columnNumber: 36
          }) : null,
          `${step.position}. ${step.name}`
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1664,
          columnNumber: 21
        }),
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailwhen", children: program ? stepLine(trail, step) : stepWhen(step, look) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1668,
          columnNumber: 21
        }),
        step.state ? /* @__PURE__ */ jsxDEV("span", { className: `dim-cal__trailstate dim-cal__trailstate--${step.state}`, children: stateLine(step, look, now) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1670,
          columnNumber: 25
        }) : null
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1663,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1658,
      columnNumber: 13
    }));
  }, "agendaStep");
  const agenda = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailagenda", "data-region": "dim-cal-trailagenda", children: merged.trails.map((trail) => {
    const at = todayIndex(trail.steps, now);
    const program = trail.kind === "program";
    const places = placesOf(trail.steps);
    const progress = trail.enrolled ? progressOf(trail, look) : coursesOf(look.strings, trail.steps.length);
    const segmented = trail.steps.length <= SEGMENTS_MAX;
    return /* @__PURE__ */ jsxDEV(
      "section",
      {
        className: "dim-cal__trail dim-cal__trailsheet",
        "aria-label": trail.name,
        "data-trail": trail.key,
        children: [
          /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__trailsheethead", children: [
            mixed || statusOf(look.strings, trail) !== "" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailmetaline", children: [
              kindChip(trail),
              statusChip(trail)
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1702,
              columnNumber: 33
            }) : null,
            /* @__PURE__ */ jsxDEV("h3", { className: "dim-cal__trailtitle", children: /* @__PURE__ */ jsxDEV("a", { href: safeHref(trail.url, look.home), children: trail.name }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1708,
              columnNumber: 33
            }) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1707,
              columnNumber: 29
            }),
            /* @__PURE__ */ jsxDEV("small", { className: "dim-cal__trailprogress", children: program && trail.due > 0 ? fill(look.strings.landing_trail_whenjoin, {
              a: progress,
              b: fill(look.strings.calendar_programduetag, shortDay(trail.due))
            }) : progress }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1710,
              columnNumber: 29
            })
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1700,
            columnNumber: 25
          }),
          trail.enrolled && !segmented ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailmeter", "data-region": "dim-cal-trailmeter", "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV(
            "span",
            {
              className: "dim-cal__trailmeterfill",
              style: { width: `${Math.round(100 * trail.done / Math.max(1, trail.steps.length))}%` }
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1721,
              columnNumber: 33
            }
          ) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1720,
            columnNumber: 29
          }) : null,
          trail.enrolled && segmented ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailsegments", "aria-hidden": "true", children: trail.steps.map((step) => /* @__PURE__ */ jsxDEV(
            "span",
            {
              className: "dim-cal__trailsegment" + (step.state ? ` dim-cal__trailsegment--${step.state}` : "")
            },
            step.key,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
              lineNumber: 1730,
              columnNumber: 37
            }
          )) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1728,
            columnNumber: 29
          }) : null,
          /* @__PURE__ */ jsxDEV("ol", { className: "dim-cal__trailsteps", children: [
            trail.steps.map((step, index) => {
              const group = places[index].heading ? trail.groups.find((one) => one.key === step.group) : void 0;
              return /* @__PURE__ */ jsxDEV(Fragment2, { children: [
                index === at ? todayLine() : null,
                places[index].heading ? /* @__PURE__ */ jsxDEV(
                  "li",
                  {
                    className: "dim-cal__trailsethead",
                    role: "presentation",
                    "data-region": "dim-cal-trailset",
                    children: /* @__PURE__ */ jsxDEV("h4", { className: "dim-cal__trailsetlabel", children: [
                      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__trailsetname", children: group ? group.label : "" }, void 0, false, {
                        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                        lineNumber: 1752,
                        columnNumber: 53
                      }),
                      group && group.rule !== "" ? /* @__PURE__ */ jsxDEV("small", { className: "dim-cal__trailsetrule", children: group.rule }, void 0, false, {
                        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                        lineNumber: 1754,
                        columnNumber: 57
                      }) : null
                    ] }, void 0, true, {
                      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                      lineNumber: 1751,
                      columnNumber: 49
                    })
                  },
                  void 0,
                  false,
                  {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1746,
                    columnNumber: 45
                  }
                ) : null,
                /* @__PURE__ */ jsxDEV(
                  "li",
                  {
                    className: `dim-cal__trailstep${step.state ? ` dim-cal__trailstep--${step.state}` : ""}` + (step.group !== "" ? " dim-cal__trailstep--inset" : ""),
                    children: agendaStep(trail, step)
                  },
                  void 0,
                  false,
                  {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                    lineNumber: 1759,
                    columnNumber: 41
                  }
                )
              ] }, step.key, true, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
                lineNumber: 1743,
                columnNumber: 37
              });
            }),
            at === trail.steps.length ? todayLine() : null
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1738,
            columnNumber: 25
          }),
          trail.stepstruncated ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__trailmore", "data-region": "dim-cal-trailmore", children: /* @__PURE__ */ jsxDEV("a", { href: safeHref(trail.url, look.home), children: look.strings.calendar_programtruncated }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1772,
            columnNumber: 33
          }) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1771,
            columnNumber: 29
          }) : null
        ]
      },
      trail.key,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
        lineNumber: 1694,
        columnNumber: 21
      }
    );
  }) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
    lineNumber: 1685,
    columnNumber: 9
  }), "agenda");
  return /* @__PURE__ */ jsxDEV(
    "section",
    {
      ref: root,
      className: "dim-cal__trails" + (phone ? " dim-cal__trails--phone" : "") + (!phone && zoom !== "day" ? ` dim-cal__trails--${zoom}` : ""),
      role: "region",
      "aria-labelledby": captionid,
      "data-region": "dim-cal-trails",
      children: [
        merged.truncated ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__status", children: look.strings.calendar_trailstruncated }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1790,
          columnNumber: 33
        }) : null,
        merged.trails.length === 0 ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__empty", "data-region": "dim-cal-trailsempty", children: look.strings.calendar_trailsempty }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
          lineNumber: 1792,
          columnNumber: 17
        }) : null,
        timeline ? desk() : null,
        merged.trails.length > 0 && phone ? agenda() : null,
        popped && poppedtrail && poppedstep ? /* @__PURE__ */ jsxDEV(
          TrailPopover,
          {
            look,
            trail: poppedtrail,
            step: poppedstep,
            opener: popped.opener,
            sheet: phone,
            now,
            covers,
            also: alsoIn(merged.trails, poppedtrail, poppedstep),
            onClose: close
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
            lineNumber: 1797,
            columnNumber: 17
          }
        ) : null
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/TrailView.tsx",
      lineNumber: 1782,
      columnNumber: 9
    }
  );
}, "TrailView");
var TrailView_default = TrailView;
export {
  TrailFilters,
  countOf,
  TrailView_default as default
};
//# sourceMappingURL=TrailView.dev.js.map
