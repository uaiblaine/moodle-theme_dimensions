var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The Guide view: one day as a programme guide, its rows against a time axis (docs/calendar/channels/STUDY.md, 12).
 *
 * - Its controls: "Group by" (the fleet Design System's menu, menu.md: by course or by category, and by host or by room
 *   over an answer with lenses, a holder's), the zoom (its
 *   segmented control, segmented-control.md: the hours the width shows) and a half-hour back, now (today only) and a
 *   half-hour ahead. The grouping and the zoom are the page's navigation (`onGroup`, `onZoom`), never saved.
 * - The rows are guide.ts's: each item a bar (with a duration), a point (none: a diamond) or a band (the whole day, at
 *   the top of its row), coloured by its key (look.ts keyClass(), colourStyle()), drawn in its state by the clock: ended
 *   grey, now white with its progress along its foot, later white. A navy line is now, named on the axis. By category
 *   each category is a section a button folds; by room "No room" is one too, folded at first.
 * - The lenses (`lenses`, a holder's Guide answer's: local\calendar\lenses): by host a row per host and "No host", an
 *   item of several contacts in each of their rows marked shared; by room a row per room with its kind. In every
 *   grouping a session that clashes with another on a counted host or a room carries the conflict mark, its count in
 *   its name and in its row's meta. Host and Room over an answer without lenses draw the reader's default (guide.ts
 *   drawnGrouping()).
 * - The axis scrolls in the shared scroller (TrailScroll.tsx), the rows' names held still: a unit is a quarter of an
 *   hour, its width the frame's over the zoom's hours (guide.ts unitPx()), handed to the scroller as its scale. The
 *   scroller opens on now on today, else on the day's first timed item, or the morning without one (guide.ts openingUnit()).
 * - For a holder of the Guide's capability the day also holds the courses the service added (`added`); when the answer
 *   was cut, a line above the grid says how many of how many and, while the total is within guide.ts GUIDE_ALL and
 *   "Load all" was not pressed (`all`), offers it (`onLoadAll`, a link button: design system action-button.md).
 * - An item is a link to its own page; a press, Enter or Space opens the page's popover (the delegated listener on
 *   data-cal-pop, Calendar.tsx). One item of the grid is a Tab stop; the arrows move between the items, Left and Right
 *   along a row, Up and Down to the nearest row's item nearest in time (guide.ts moveInGuide()). A fold is a Tab stop.
 * - The clock is the server's now, kept by the skew to the browser's, ticking every minute while the page is visible.
 * - A room with no known end (guide.ts isRoom()) is a round mark in its row's first lane, open from its opening on. Its
 *   marks are placed by guide.ts roomMarks() against the scroller's position, which TrailScroll hands over on each of
 *   its paints (`onLeft`, from the measure it took) and this view takes once per animation frame, only on a day with
 *   rooms: a mark whose opening scrolled out stands dashed after the names. A pointer (not a finger) or the focus
 *   resting on a mark for INTENT_DELAY tells the page (`onRoomIntent`), which asks for the room's access data.
 * - A legend under the grid names its marks: under the default colouring the four event types' colours (kinds.ts), then
 *   a bar, an open room, a deadline, now, on air and, for a holder of the Guide's capability, should be on air.
 * - On today the live status (live.ts) is asked every minute while the page is seen, for the items drawn that the clock
 *   has on now (`liveAsk`, the page's; none, no request): an item is drawn live only from its provider's fact, should be
 *   live only from the server's alert (live.ts merge()), with a count of those in its row's meta. The occupied rooms
 *   with no schedule stand in an "Off schedule" lane at the top of their course's row, or of a row of their own when the
 *   course has none that day. A polite live region says "Now 16:19, 3 live" when the number of live items changes; an
 *   answer three minutes old after a failure is no longer applied, and a line says since when. The page is told every
 *   state (`onLive`), for the popover's line.
 *
 * - The axis names the time every labelStep() units, from the hour up as short whole hours; the half hours between
 *   are unnamed ticks. A pointer (not a finger) over the hours draws a ruler: a hairline down the rows and a pill on the
 *   axis with the time under it, to the minute.
 *
 * - The card has a height of its own, the window's less the header (scss/calendar.scss --dim-cal-guide-height), and the
 *   rows scroll inside it: the axis and the names column stay put by CSS sticky alone, and by category the head of the
 *   section in view until the next one pushes it up. The page scrolls only to reach its footer. The legend is the
 *   card's footer, under what scrolls, so it is always in view.
 * - A row with items out of the hours in view says so at its edges, "‹ 2 before" and "1 after ›" (guide.ts outside()),
 *   each a button that scrolls to the nearest of them; they go as the items come into view.
 * - A day with nothing to draw is an empty state (empty-state.md): "Nothing live on <day>", what the view shows, and
 *   with filters on a button that clears them. The next day with events is not offered: the answer holds this day only.
 *
 * Its one ResizeObserver watches the frame it is drawn in and reports the frame's width alone, the grids' rule
 * (MonthGrid.tsx PHONE): the phone decision, and the unit's width. The ruler reads the grid's box once per frame of a
 * moving pointer, and writes its place and time straight to the page. Nothing else is measured here; the scroller's
 * reads are TrailScroll's.
 *
 * @module     theme_dimensions/calendar/GuideView
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useMemo, useRef, useState } from "react";
import { keyLabel } from "./EventTypes";
import { NO_LIVE, Poller, announcement, asked, factsOf, merge, watched } from "./live";
import {
  DEFAULT_FRAME,
  GUIDE_ZOOMS,
  INTENT_DELAY,
  LABEL_PX,
  NOW_INSET,
  ROOM_GAP,
  ROOM_INSET,
  ROOM_PX,
  STEP_UNITS,
  DAY_MINUTES,
  UNIT,
  UNITS,
  TITLED_PX,
  addedNote,
  axisLabel,
  clockLabel,
  conflictsOf,
  defaultGrouping,
  drawnGrouping,
  lensIndex,
  labelStep,
  momentLabel,
  moveInGuide,
  nowMinutes,
  boxOf,
  cmidOf,
  openingUnit,
  outside,
  roomMarks,
  rowsOf,
  scaleOf,
  sectionsOf,
  slotMomentOf,
  unitPx
} from "./guide";
import { say } from "../daterange/calendar";
import { pagePress } from "../filterline/press";
import { colourStyle, keyClass, whenOf } from "./look";
import { KINDS, kindLabel } from "./kinds";
import { itemHref, safeHref } from "./model";
import { fill } from "./strings";
import TrailScroll from "./TrailScroll";
const roomSince = /* @__PURE__ */ __name((mark, it, look) => mark !== null && mark.stuck ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guideroomsince", "aria-hidden": "true", children: fill(look.strings.calendar_guideroomsince, look.zone.time(it.timestart)) }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
  lineNumber: 180,
  columnNumber: 5
}) : null, "roomSince");
const rulerMinutes = /* @__PURE__ */ __name((grid, x, unit) => {
  const box = grid.getBoundingClientRect();
  const from = grid.closest('[dir="rtl"]') ? box.right - x : x - box.left;
  return Math.floor((from - LABEL_PX) / unit * UNIT);
}, "rulerMinutes");
const RoomLane = /* @__PURE__ */ __name(({ rooms, position, unit, draw }) => {
  const [left, setLeft] = useState(position.current.left);
  useEffect(() => {
    const listeners = position.current.listeners;
    listeners.add(setLeft);
    setLeft(position.current.left);
    return () => {
      listeners.delete(setLeft);
    };
  }, [position]);
  const marks = roomMarks(
    rooms.map((room) => room.slot.from / UNIT * unit),
    left,
    LABEL_PX,
    UNITS * unit,
    ROOM_PX,
    ROOM_GAP,
    ROOM_INSET
  );
  return /* @__PURE__ */ jsxDEV(Fragment, { children: rooms.map((room, index) => draw(room, marks[index])) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 230,
    columnNumber: 12
  });
}, "RoomLane");
const STILL = { key: 0, days: 0 };
const groupName = /* @__PURE__ */ __name((strings, group) => {
  switch (group) {
    case "category":
      return strings.calendar_guidegroupcategory;
    case "host":
      return strings.calendar_guidegrouphost;
    case "room":
      return strings.calendar_guidegrouproom;
    default:
      return strings.calendar_guidegroupcourse;
  }
}, "groupName");
const roomKindName = /* @__PURE__ */ __name((strings, kind) => {
  if (kind === "zoom") {
    return strings.calendar_guideroomkindzoom;
  }
  return kind === "meet" ? strings.calendar_guideroomkindmeet : strings.calendar_guideroomkindplace;
}, "roomKindName");
const conflictsLabel = /* @__PURE__ */ __name((strings, count) => count === 1 ? strings.calendar_guideconflicts_one : fill(strings.calendar_guideconflicts_many, count), "conflictsLabel");
const lensParts = /* @__PURE__ */ __name((strings, slot, clashes) => {
  const parts = [];
  if (slot.shared) {
    parts.push(slot.shared === 1 ? strings.calendar_guideshared_one : fill(strings.calendar_guideshared_many, slot.shared));
  }
  if (clashes > 0) {
    parts.push(conflictsLabel(strings, clashes));
  }
  return parts;
}, "lensParts");
const lensMeta = /* @__PURE__ */ __name((strings, row) => ({
  kind: row.room ? [roomKindName(strings, row.room)] : [],
  conflicts: row.conflicts ? [conflictsLabel(strings, row.conflicts)] : []
}), "lensMeta");
const LensMarks = /* @__PURE__ */ __name(({ slot, clashes }) => /* @__PURE__ */ jsxDEV(Fragment, { children: [
  clashes ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-clone dim-cal__guideconflictmark", "aria-hidden": "true" }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 323,
    columnNumber: 20
  }) : null,
  slot.shared ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-user-group dim-cal__guidesharedmark", "aria-hidden": "true" }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 324,
    columnNumber: 24
  }) : null
] }, void 0, true, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
  lineNumber: 322,
  columnNumber: 5
}), "LensMarks");
const zoomName = /* @__PURE__ */ __name((strings, zoom) => {
  if (zoom === "3h") {
    return strings.calendar_guidezoom3h;
  }
  return zoom === "24h" ? strings.calendar_guidezoom24h : strings.calendar_guidezoom5h;
}, "zoomName");
const stopsOf = /* @__PURE__ */ __name((row) => [
  ...row.ground ? [row.ground] : [],
  ...row.bands,
  ...[...row.slots].sort((a, b) => a.from - b.from || a.lane - b.lane)
], "stopsOf");
const spanLabel = /* @__PURE__ */ __name((slot, look) => slot.kind === "room" ? fill(look.strings.calendar_guideroomopen, look.zone.time(slot.entry.item.timestart)) : whenOf(slot.entry.item, look), "spanLabel");
const itemClass = /* @__PURE__ */ __name((slot, moment, ground, titled, mark, shown = null, clashes = false) => [
  "dim-cal__guideitem",
  `dim-cal__guideitem--${slot.kind}`,
  `dim-cal__guideitem--${moment.state}`,
  ...shown === "live" || shown === "shouldbelive" ? [`dim-cal__guideitem--${shown}`] : [],
  keyClass(slot.entry.item),
  ...ground ? ["dim-cal__guideitem--ground"] : [],
  ...titled || slot.kind === "room" ? [] : ["dim-cal__guideitem--bare"],
  ...mark !== null && mark.stuck ? ["dim-cal__guideitem--stuck"] : [],
  ...clashes ? ["dim-cal__guideitem--conflict"] : []
].join(" "), "itemClass");
const markStyle = /* @__PURE__ */ __name((mark) => mark ? { "--dim-cal-guide-x": `${(mark.x - LABEL_PX).toFixed(1)}px` } : {}, "markStyle");
const shownOf = /* @__PURE__ */ __name((slot, facts, now) => {
  const it = slot.entry.item;
  return watched(it) ? merge(it, facts.get(cmidOf(it)), now, slot.kind === "room") : null;
}, "shownOf");
const presentOf = /* @__PURE__ */ __name((room, strings) => {
  if (typeof room.count !== "number") {
    return strings.calendar_guidepresentsome;
  }
  return room.count === 1 ? strings.calendar_guidepresent_one : fill(strings.calendar_guidepresent_many, room.count);
}, "presentOf");
const GROUPINGS = ["course", "category"];
const LENS_MENU = ["course", "category", "host", "room"];
const GroupMenu = /* @__PURE__ */ __name(({ strings, group, groupings, onGroup }) => {
  const [open, setOpen] = useState(false);
  const wrap = useRef(null);
  const trigger = useRef(null);
  useEffect(() => {
    if (!open) {
      return void 0;
    }
    const outside2 = /* @__PURE__ */ __name((event) => {
      if (wrap.current && event.target instanceof Node && !wrap.current.contains(event.target)) {
        setOpen(false);
      }
    }, "outside");
    document.addEventListener("pointerdown", outside2);
    wrap.current?.querySelector('[role="menuitemradio"][aria-checked="true"]')?.focus();
    return () => document.removeEventListener("pointerdown", outside2);
  }, [open]);
  const close = /* @__PURE__ */ __name(() => {
    setOpen(false);
    trigger.current?.focus();
  }, "close");
  const onKey = /* @__PURE__ */ __name((event) => {
    const items = [...event.currentTarget.querySelectorAll('[role="menuitemradio"]')];
    const at = items.indexOf(document.activeElement);
    let next = -1;
    switch (event.key) {
      case "ArrowDown":
        next = (at + 1) % items.length;
        break;
      case "ArrowUp":
        next = (at - 1 + items.length) % items.length;
        break;
      case "Home":
        next = 0;
        break;
      case "End":
        next = items.length - 1;
        break;
      case "Escape":
        event.preventDefault();
        event.stopPropagation();
        close();
        return;
      case "Tab":
        setOpen(false);
        return;
      default:
        return;
    }
    event.preventDefault();
    items[next]?.focus();
  }, "onKey");
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__guidemenu", ref: wrap, "data-region": "dim-cal-guidegroup", children: [
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        ref: trigger,
        type: "button",
        className: "dim-cal__guidetrigger",
        "aria-haspopup": "menu",
        "aria-expanded": open,
        "aria-controls": "dim-cal-guidegroupmenu",
        "data-action": "dim-cal-guidegroup",
        onClick: () => setOpen((was) => !was),
        onKeyDown: (event) => {
          if (event.key === "ArrowDown" && !open) {
            event.preventDefault();
            setOpen(true);
          }
        },
        children: [
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidetriggerlabel", children: strings.calendar_guidegroup }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 545,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidetriggervalue", children: groupName(strings, group) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 546,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-down", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 547,
            columnNumber: 17
          })
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 529,
        columnNumber: 13
      }
    ),
    open ? /* @__PURE__ */ jsxDEV(
      "ul",
      {
        className: "dim-cal__guidemenulist",
        id: "dim-cal-guidegroupmenu",
        role: "menu",
        "aria-label": strings.calendar_guidegroup,
        onKeyDown: onKey,
        children: groupings.map((one) => /* @__PURE__ */ jsxDEV("li", { role: "none", children: /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            role: "menuitemradio",
            className: "dim-cal__guidemenuitem",
            "aria-checked": one === group,
            tabIndex: -1,
            "data-group": one,
            onClick: () => {
              close();
              if (one !== group) {
                onGroup(one);
              }
            },
            children: [
              /* @__PURE__ */ jsxDEV("span", { children: groupName(strings, one) }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 573,
                columnNumber: 33
              }),
              one === group ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-check", "aria-hidden": "true" }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 574,
                columnNumber: 50
              }) : null
            ]
          },
          void 0,
          true,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 559,
            columnNumber: 29
          }
        ) }, one, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 558,
          columnNumber: 25
        }))
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 550,
        columnNumber: 17
      }
    ) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 528,
    columnNumber: 9
  });
}, "GroupMenu");
const GuideView = /* @__PURE__ */ __name(({
  look,
  iso,
  placed,
  today,
  now,
  captionid,
  nav,
  control,
  onGroup,
  onZoom,
  added,
  all,
  onLoadAll,
  onWidth,
  onRoomIntent,
  holder,
  lenses,
  liveAsk,
  onLive,
  scope = "",
  filters,
  onClear
}) => {
  const root = useRef(null);
  const width = useRef(onWidth);
  width.current = onWidth;
  const scroller = useRef(null);
  const first = useRef(0);
  const [inview, setInview] = useState(null);
  const skew = useRef(now - Math.floor(Date.now() / 1e3));
  const [clock, setClock] = useState(now);
  const [frame, setFrame] = useState(DEFAULT_FRAME);
  const [cursor, setCursor] = useState(null);
  const [folded, setFolded] = useState([]);
  const strings = look.strings;
  const group = drawnGrouping(nav.group, lenses, defaultGrouping(holder === true));
  const lensed = useMemo(() => lensIndex(lenses), [lenses]);
  const isFolded = /* @__PURE__ */ __name((section) => folded.includes(section.id) !== (section.folded === true), "isFolded");
  const note = addedNote(added, all === true, strings, look.language, iso === today);
  const position = useRef({ left: 0, frame: 0, listeners: /* @__PURE__ */ new Set() });
  const intent = useRef(null);
  const roomintent = useRef(onRoomIntent);
  roomintent.current = onRoomIntent;
  const gridbox = useRef(null);
  const rulerpill = useRef(null);
  const hover = useRef({ x: null, frame: 0, unit: 0, language: void 0 });
  const poller = useRef(null);
  const [live, setLive] = useState(NO_LIVE);
  const asker = useRef(liveAsk);
  asker.current = liveAsk;
  const listener = useRef(onLive);
  listener.current = onLive;
  const told = useRef(null);
  const [voice, setVoice] = useState("");
  const asks = Boolean(liveAsk);
  useEffect(() => () => {
    if (position.current.frame) {
      cancelAnimationFrame(position.current.frame);
    }
    if (hover.current.frame) {
      cancelAnimationFrame(hover.current.frame);
    }
    if (intent.current) {
      clearTimeout(intent.current);
    }
  }, []);
  useEffect(() => {
    const element = root.current?.parentElement || null;
    if (!element || typeof ResizeObserver === "undefined") {
      return void 0;
    }
    const observer = new ResizeObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.target === element && entry.contentRect.width > 0) {
          width.current(entry.contentRect.width);
          setFrame(entry.contentRect.width);
        }
      });
    });
    observer.observe(element);
    return () => observer.disconnect();
  }, []);
  useEffect(() => {
    const tick = /* @__PURE__ */ __name(() => {
      if (document.visibilityState === "visible") {
        setClock(Math.floor(Date.now() / 1e3) + skew.current);
      }
    }, "tick");
    const timer = setInterval(tick, 6e4);
    document.addEventListener("visibilitychange", tick);
    return () => {
      clearInterval(timer);
      document.removeEventListener("visibilitychange", tick);
    };
  }, []);
  useEffect(() => setCursor(null), [iso]);
  useEffect(() => {
    if (!asks) {
      return void 0;
    }
    const ask = /* @__PURE__ */ __name((cmids2) => asker.current ? asker.current(cmids2) : Promise.reject(new Error("No asker")), "ask");
    let told2 = 0;
    const hold = /* @__PURE__ */ __name(async (state) => {
      const turn = ++told2;
      const asking = one.asking();
      const press = pagePress().over();
      if (press) {
        await press;
        if (poller.current !== one || turn !== told2 || !state.stale && asking !== one.asking()) {
          return;
        }
      }
      setLive(state);
      listener.current?.(state);
    }, "hold");
    const one = new Poller({ ask, onChange: hold });
    poller.current = one;
    const seen = /* @__PURE__ */ __name(() => one.tick(), "seen");
    document.addEventListener("visibilitychange", seen);
    return () => {
      document.removeEventListener("visibilitychange", seen);
      one.stop();
      poller.current = null;
      listener.current?.(NO_LIVE);
    };
  }, [asks]);
  const unit = unitPx(frame, nav.zoom);
  const input = {
    unit,
    placed,
    iso,
    zone: look.zone,
    now: clock,
    courses: look.courses,
    categories: look.categories,
    strings,
    language: look.language,
    grouping: group,
    lenses
  };
  const rows = useMemo(
    () => rowsOf(input),
    [placed, iso, look.zone, clock, look.courses, look.categories, strings, unit, group, lenses]
  );
  const sections = useMemo(() => sectionsOf(rows, group, input), [rows, group]);
  const step = labelStep(unit, look.language);
  hover.current.unit = unit;
  hover.current.language = look.language;
  const minutes = nowMinutes(iso, clock, look.zone);
  const nowunit = minutes === null ? -1 : Math.min(UNITS - 1, Math.floor(minutes / UNIT));
  const opening = openingUnit(iso, today, clock, look.zone, rows);
  const rooms = rows.some((one) => one.slots.some((slot) => slot.kind === "room"));
  const ruler = /* @__PURE__ */ __name(() => {
    const at = hover.current;
    if (at.frame) {
      return;
    }
    at.frame = requestAnimationFrame(() => {
      at.frame = 0;
      const element = gridbox.current;
      if (!element) {
        return;
      }
      const minutes2 = at.x === null || at.unit <= 0 ? -1 : rulerMinutes(element, at.x, at.unit);
      const on = minutes2 >= 0 && minutes2 < DAY_MINUTES;
      element.classList.toggle("dim-cal__guidegrid--ruler", on);
      if (on) {
        element.style.setProperty("--dim-cal-guide-ruler-at", String(minutes2 / UNIT));
        if (rulerpill.current) {
          rulerpill.current.textContent = clockLabel(minutes2, at.language);
        }
      }
    });
  }, "ruler");
  const onRulerMove = /* @__PURE__ */ __name((event) => {
    const over = event.target instanceof Element && !event.target.closest(".dim-cal__guidelabel");
    hover.current.x = event.pointerType === "touch" || !over || !Number.isFinite(event.clientX) ? null : event.clientX;
    ruler();
  }, "onRulerMove");
  const onRulerLeave = /* @__PURE__ */ __name(() => {
    hover.current.x = null;
    ruler();
  }, "onRulerLeave");
  const onLeft = /* @__PURE__ */ __name((left) => {
    if (hover.current.x !== null) {
      ruler();
    }
    const at = position.current;
    at.left = left;
    if (at.frame) {
      return;
    }
    at.frame = requestAnimationFrame(() => {
      at.frame = 0;
      at.listeners.forEach((listener2) => listener2(at.left));
    });
  }, "onLeft");
  const rest = /* @__PURE__ */ __name((it) => {
    if (intent.current) {
      clearTimeout(intent.current);
    }
    intent.current = setTimeout(() => {
      intent.current = null;
      roomintent.current?.(it);
    }, INTENT_DELAY);
  }, "rest");
  const leave = /* @__PURE__ */ __name(() => {
    if (intent.current) {
      clearTimeout(intent.current);
      intent.current = null;
    }
  }, "leave");
  const drawn = [];
  const placedrows = /* @__PURE__ */ new Map();
  sections.forEach((section) => {
    const heads = section.foldable ? [section.head] : [];
    const listed = isFolded(section) ? [] : section.rows;
    [...heads, ...listed].forEach((row2, at) => {
      const empty2 = {
        id: `head:${section.id}`,
        kind: "category",
        name: section.name,
        slots: [],
        bands: [],
        ground: null,
        lanes: 1,
        keys: [],
        count: section.folded ? section.rows.reduce((sum, one2) => sum + one2.count, 0) : 0
      };
      const one = row2 || (at === 0 && section.foldable ? empty2 : null);
      if (one) {
        const entry = { row: one, at: drawn.length, stops: stopsOf(one) };
        drawn.push(entry);
        placedrows.set(`${section.id}|${one.id}`, entry);
      }
    });
  });
  const facts = factsOf(live);
  const cmids = asked(
    drawn.flatMap((entry) => entry.stops.map((slot) => ({ item: slot.entry.item, room: slot.kind === "room" }))),
    clock
  );
  const askkey = cmids.join(",");
  const offs = /* @__PURE__ */ new Map();
  (live.answer && !live.stale ? live.answer.unscheduled : []).forEach((room) => {
    offs.set(room.courseid, [...offs.get(room.courseid) || [], room]);
  });
  const rowed = new Set(drawn.map((entry) => entry.row.id));
  const homeless = [...offs.entries()].filter(([courseid]) => !rowed.has(`course:${courseid}`)).flatMap(([, rooms2]) => rooms2);
  const livecount = [...facts.values()].filter((fact) => fact.state === "live").length + (live.answer && !live.stale ? live.answer.unscheduled.length : 0);
  const holds = sections.some((section) => section.head !== null && stopsOf(section.head).length > 0 || section.rows.some((row2) => stopsOf(row2).length > 0)) || homeless.length > 0;
  const stops = drawn.map((entry) => entry.stops.map((slot) => slot.from));
  const firststop = drawn.find((entry) => entry.stops.length > 0);
  let active = firststop ? { row: firststop.at, index: 0 } : null;
  if (cursor && stops[cursor.row] && cursor.index < stops[cursor.row].length) {
    active = cursor;
  }
  useEffect(() => {
    poller.current?.set(cmids, iso === today, scope);
  }, [askkey, iso, today, asks, scope]);
  useEffect(() => {
    if (!live.answer || live.stale || told.current === livecount) {
      return;
    }
    if (told.current !== null || livecount > 0) {
      setVoice(announcement(livecount, clock, strings, look.zone));
    }
    told.current = livecount;
  }, [livecount, live]);
  const toNow = /* @__PURE__ */ __name(() => {
    if (minutes === null) {
      return false;
    }
    scroller.current?.go({ kind: "day", index: Math.max(0, nowunit - NOW_INSET) });
    return true;
  }, "toNow");
  if (control) {
    control.current = { now: toNow };
  }
  const move = /* @__PURE__ */ __name((direction) => {
    scroller.current?.go({ kind: "day", index: Math.max(0, Math.min(UNITS - 1, first.current + direction * STEP_UNITS)) });
  }, "move");
  const go = /* @__PURE__ */ __name((index) => {
    if (index !== null) {
      scroller.current?.go({ kind: "day", index: Math.min(UNITS - 1, index) });
    }
  }, "go");
  const onGridKey = /* @__PURE__ */ __name((event) => {
    const target = event.target instanceof Element ? event.target.closest("[data-guide-row]") : null;
    if (!target) {
      return;
    }
    const at = { row: Number(target.dataset.guideRow), index: Number(target.dataset.guideIndex) };
    const next = moveInGuide(event.key, at, stops);
    if (!next) {
      return;
    }
    event.preventDefault();
    setCursor(next);
    root.current?.querySelector(`[data-guide-row="${next.row}"][data-guide-index="${next.index}"]`)?.focus();
  }, "onGridKey");
  const stateLabel = /* @__PURE__ */ __name((moment, shown) => {
    if (shown === "live") {
      return strings.calendar_guidelive;
    }
    return shown === "shouldbelive" ? strings.calendar_guideshouldbelive : momentLabel(moment, strings);
  }, "stateLabel");
  const offLane = /* @__PURE__ */ __name((rooms2, band, named) => /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: "dim-cal__guideoff",
      "data-region": "dim-cal-guideoff",
      style: { "--dim-cal-guide-band": String(band) },
      children: /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guideoffinner", children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guideofflabel", "aria-hidden": "true", children: strings.calendar_guideoffschedule }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 1032,
          columnNumber: 17
        }),
        rooms2.map((room) => /* @__PURE__ */ jsxDEV(
          "a",
          {
            className: "dim-cal__guideoffroom",
            href: safeHref(room.url, look.home),
            "data-cmid": room.cmid,
            "aria-label": fill(strings.calendar_guideoffroom, {
              name: room.name,
              course: room.coursename,
              state: presentOf(room, strings)
            }),
            children: [
              /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelivemark", "aria-hidden": "true" }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1045,
                columnNumber: 25
              }),
              /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guideoffname", "aria-hidden": "true", children: named ? `${room.coursename} \xB7 ${room.name}` : room.name }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1046,
                columnNumber: 25
              }),
              typeof room.count === "number" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guideoffcount", "aria-hidden": "true", children: room.count }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1050,
                columnNumber: 29
              }) : null
            ]
          },
          room.cmid,
          true,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1034,
            columnNumber: 21
          }
        ))
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1031,
        columnNumber: 13
      })
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1026,
      columnNumber: 9
    }
  ), "offLane");
  const item = /* @__PURE__ */ __name((entry, slot, index, mark = null) => {
    const it = slot.entry.item;
    const moment = slotMomentOf(slot, clock);
    const shown = shownOf(slot, facts, clock);
    const box = boxOf(slot, unit);
    const ground = slot === entry.row.ground;
    const room = slot.kind === "room";
    const titled = !room && (slot.kind === "band" || box.length * unit >= TITLED_PX);
    const clashes = conflictsOf(it, lensed).length;
    const label = [
      fill(strings.calendar_guidebar, {
        name: it.name,
        row: entry.row.name,
        span: spanLabel(slot, look),
        state: stateLabel(moment, shown)
      }),
      ...lensParts(strings, slot, clashes)
    ].join(", ");
    const stop = active !== null && active.row === entry.at && active.index === index;
    const style = {
      ...colourStyle(it, look),
      "--dim-cal-guide-at": String(box.at),
      "--dim-cal-guide-len": String(box.length),
      "--dim-cal-guide-lane-at": String(slot.kind === "band" ? 0 : slot.lane),
      "--dim-cal-guide-band": String(ground ? 0 : entry.row.bands.indexOf(slot) + (entry.row.ground ? 1 : 0)),
      "--dim-cal-guide-progress": moment.progress.toFixed(3),
      ...markStyle(mark)
    };
    const enter = /* @__PURE__ */ __name((event) => {
      if (event.pointerType !== "touch") {
        rest(it);
      }
    }, "enter");
    const intents = room ? {
      onBlur: leave,
      onPointerEnter: enter,
      onPointerLeave: leave,
      "data-stuck": String(mark !== null && mark.stuck)
    } : {};
    return /* @__PURE__ */ jsxDEV(
      "a",
      {
        className: itemClass(slot, moment, ground, titled, mark, shown, clashes > 0),
        href: itemHref(it, look.courses, look.home),
        style,
        tabIndex: stop ? 0 : -1,
        "aria-label": label,
        "data-cal-item": "",
        "data-cal-pop": "",
        "data-source": it.source,
        "data-id": it.id,
        "data-state": moment.state,
        "data-live": shown === "live" || shown === "shouldbelive" ? shown : void 0,
        "data-guide-row": entry.at,
        "data-guide-index": index,
        onFocus: () => {
          setCursor({ row: entry.at, index });
          if (room) {
            rest(it);
          }
        },
        ...intents,
        children: [
          room ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-video dim-cal__guideroomicon", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1138,
            columnNumber: 25
          }) : null,
          roomSince(room ? mark : null, it, look),
          shown === "live" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelivemark", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1140,
            columnNumber: 37
          }) : null,
          shown === "shouldbelive" ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-triangle-exclamation dim-cal__guidealertmark", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1142,
            columnNumber: 21
          }) : null,
          /* @__PURE__ */ jsxDEV(LensMarks, { slot, clashes: clashes > 0 }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1144,
            columnNumber: 17
          }),
          slot.kind === "point" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidediamond", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1145,
            columnNumber: 42
          }) : null,
          titled ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidetitle", "aria-hidden": "true", children: [
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidename", children: it.name }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1148,
              columnNumber: 25
            }),
            slot.kind === "bar" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidetime", children: whenOf(it, look) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1149,
              columnNumber: 48
            }) : null
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1147,
            columnNumber: 21
          }) : null
        ]
      },
      `${it.source}-${it.id}`,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1115,
        columnNumber: 13
      }
    );
  }, "item");
  const hints = /* @__PURE__ */ __name((stops2, name) => {
    const away = inview ? outside(stops2, inview.first, inview.last) : null;
    return away && (away.before > 0 || away.after > 0) ? hintsOf(away, name) : null;
  }, "hints");
  const hintsOf = /* @__PURE__ */ __name((away, name) => /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidehints", "data-region": "dim-cal-guidehints", children: [
    away.before > 0 && away.back !== null ? /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "dim-cal__guidehint dim-cal__guidehint--before",
        "data-action": "dim-cal-guidehint",
        "data-hint": "before",
        "aria-label": fill(strings.calendar_guidehintback, { count: away.before, row: name }),
        onClick: () => {
          go(away.back);
        },
        children: [
          /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-left", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1190,
            columnNumber: 21
          }),
          fill(strings.calendar_guidebefore, away.before)
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1180,
        columnNumber: 17
      }
    ) : null,
    away.after > 0 && away.ahead !== null ? /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "dim-cal__guidehint dim-cal__guidehint--after",
        "data-action": "dim-cal-guidehint",
        "data-hint": "after",
        "aria-label": fill(strings.calendar_guidehintahead, { count: away.after, row: name }),
        onClick: () => {
          go(away.ahead);
        },
        children: [
          fill(strings.calendar_guideafter, away.after),
          /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-right", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1206,
            columnNumber: 21
          })
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1195,
        columnNumber: 17
      }
    ) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 1178,
    columnNumber: 9
  }), "hintsOf");
  const row = /* @__PURE__ */ __name((entry, section) => {
    const rooms2 = offs.get(Number(entry.row.id.slice("course:".length))) || [];
    const own = entry.row.id.startsWith("course:") && rooms2.length > 0;
    const bands = entry.row.bands.length + (entry.row.ground ? 1 : 0);
    const alerts = entry.stops.filter((slot) => shownOf(slot, facts, clock) === "shouldbelive").length;
    const lensmeta = lensMeta(strings, entry.row);
    const meta = [
      ...lensmeta.kind,
      ...entry.row.keys.map((key) => keyLabel(strings, key)),
      ...entry.row.count > 0 ? [entry.row.count === 1 ? strings.calendar_guidecount_one : fill(strings.calendar_guidecount_many, entry.row.count)] : [],
      ...alerts > 0 ? [alerts === 1 ? strings.calendar_guidealerts_one : fill(strings.calendar_guidealerts_many, alerts)] : [],
      ...lensmeta.conflicts
    ].join(" \xB7 ");
    const open = section ? !isFolded(section) : true;
    const roomstops = entry.stops.map((slot, index) => ({ slot, index })).filter((one) => one.slot.kind === "room");
    const rowname = section ? section.name : entry.row.name;
    return /* @__PURE__ */ jsxDEV(
      "div",
      {
        role: "row",
        className: "dim-cal__guiderow" + (section ? " dim-cal__guiderow--section" : ""),
        "data-region": "dim-cal-guiderow",
        "data-row": entry.row.id,
        style: {
          "--dim-cal-guide-lanes": String(entry.row.lanes),
          "--dim-cal-guide-bands": String(bands + (own ? 1 : 0))
        },
        children: [
          /* @__PURE__ */ jsxDEV("div", { role: "rowheader", className: "dim-cal__guidelabel", children: [
            section && section.rows.length > 0 ? /* @__PURE__ */ jsxDEV(
              "button",
              {
                type: "button",
                className: "dim-cal__guidefold" + (open ? "" : " collapsed"),
                "aria-expanded": open,
                "aria-controls": `dim-cal-guidesection-${section.id.replace(/[^a-z0-9]/gi, "-")}`,
                "aria-label": section.name,
                "data-action": "dim-cal-guidefold",
                onClick: () => setFolded((was) => was.includes(section.id) ? was.filter((id) => id !== section.id) : [...was, section.id]),
                children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-down", "aria-hidden": "true" }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1263,
                  columnNumber: 29
                })
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1253,
                columnNumber: 25
              }
            ) : null,
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelabeltext", children: [
              /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guiderowname", children: rowname }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1267,
                columnNumber: 25
              }),
              meta !== "" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guiderowmeta", children: meta }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1268,
                columnNumber: 40
              }) : null
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1266,
              columnNumber: 21
            })
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1251,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("div", { role: "gridcell", className: "dim-cal__guidetrack", children: [
            own ? offLane(rooms2, bands, false) : null,
            entry.stops.map((slot, index) => slot.kind === "room" ? null : item(entry, slot, index)),
            roomstops.length ? /* @__PURE__ */ jsxDEV(
              RoomLane,
              {
                rooms: roomstops,
                position,
                unit,
                draw: (one, mark) => item(entry, one.slot, one.index, mark)
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1275,
                columnNumber: 25
              }
            ) : null,
            hints(entry.stops, rowname)
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1271,
            columnNumber: 17
          })
        ]
      },
      entry.row.id,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1240,
        columnNumber: 13
      }
    );
  }, "row");
  const grid = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV(
    TrailScroll,
    {
      days: UNITS,
      todayat: nowunit,
      openat: 0,
      opening: iso,
      shift: STILL,
      zoom: scaleOf(unit),
      start: opening,
      control: scroller,
      onView: (one, last) => {
        first.current = one;
        setInview((was) => was && was.first === one && was.last === last ? was : { first: one, last });
        if (hover.current.x !== null) {
          ruler();
        }
      },
      onSettle: (one) => {
        first.current = one;
      },
      onLeft: rooms ? onLeft : void 0,
      footer: legend(),
      strings: {
        ...strings,
        "calendar_trailearlier": strings.calendar_guideearlier,
        "calendar_traillater": strings.calendar_guidelater
      },
      children: /* @__PURE__ */ jsxDEV(
        "div",
        {
          ref: gridbox,
          className: "dim-cal__guidegrid",
          role: "grid",
          "aria-labelledby": captionid,
          "data-region": "dim-cal-guidegrid",
          onKeyDown: onGridKey,
          onPointerMove: onRulerMove,
          onPointerLeave: onRulerLeave,
          children: [
            /* @__PURE__ */ jsxDEV("div", { role: "rowgroup", className: "dim-cal__guidehead", children: /* @__PURE__ */ jsxDEV("div", { role: "row", className: "dim-cal__guiderow dim-cal__guiderow--head", children: [
              /* @__PURE__ */ jsxDEV("div", { role: "columnheader", className: "dim-cal__guidelabel dim-cal__guideheading", children: groupName(strings, group) }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1330,
                columnNumber: 25
              }),
              /* @__PURE__ */ jsxDEV("div", { role: "columnheader", className: "dim-cal__guideaxis", children: [
                /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: strings.calendar_guidetime }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1334,
                  columnNumber: 29
                }),
                Array.from({ length: UNITS / 2 }, (unused, half) => half * 2).map((index) => /* @__PURE__ */ jsxDEV(
                  "span",
                  {
                    className: `dim-cal__guidetick${index % step === 0 ? "" : " dim-cal__guidetick--minor"}`,
                    "aria-hidden": "true",
                    style: { "--dim-cal-guide-at": String(index) },
                    children: index % step === 0 ? axisLabel(index, look.language, step % 4 === 0) : ""
                  },
                  index,
                  false,
                  {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                    lineNumber: 1336,
                    columnNumber: 33
                  }
                )),
                /* @__PURE__ */ jsxDEV("span", { ref: rulerpill, className: "dim-cal__guiderulerpill", "aria-hidden": "true" }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1343,
                  columnNumber: 29
                }),
                minutes !== null ? /* @__PURE__ */ jsxDEV(
                  "span",
                  {
                    className: "dim-cal__guidenowpill",
                    "data-region": "dim-cal-guidenow",
                    style: { "--dim-cal-guide-at": String(minutes / UNIT) },
                    children: fill(strings.calendar_guidenowat, look.zone.time(clock))
                  },
                  void 0,
                  false,
                  {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                    lineNumber: 1345,
                    columnNumber: 33
                  }
                ) : null
              ] }, void 0, true, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1333,
                columnNumber: 25
              })
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1329,
              columnNumber: 21
            }) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1328,
              columnNumber: 17
            }),
            homeless.length ? /* @__PURE__ */ jsxDEV("div", { role: "rowgroup", children: /* @__PURE__ */ jsxDEV(
              "div",
              {
                role: "row",
                className: "dim-cal__guiderow",
                "data-region": "dim-cal-guiderow",
                "data-row": "offschedule",
                style: { "--dim-cal-guide-lanes": "0", "--dim-cal-guide-bands": "1" },
                children: [
                  /* @__PURE__ */ jsxDEV("div", { role: "rowheader", className: "dim-cal__guidelabel", children: /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelabeltext", children: /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guiderowname", children: strings.calendar_guideoffschedule }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                    lineNumber: 1365,
                    columnNumber: 37
                  }) }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                    lineNumber: 1364,
                    columnNumber: 33
                  }) }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                    lineNumber: 1363,
                    columnNumber: 29
                  }),
                  /* @__PURE__ */ jsxDEV("div", { role: "gridcell", className: "dim-cal__guidetrack", children: offLane(homeless, 0, true) }, void 0, false, {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                    lineNumber: 1368,
                    columnNumber: 29
                  })
                ]
              },
              void 0,
              true,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1356,
                columnNumber: 25
              }
            ) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1355,
              columnNumber: 21
            }) : null,
            sections.map((section) => {
              const head = section.foldable ? placedrows.get(`${section.id}|${section.head ? section.head.id : `head:${section.id}`}`) : void 0;
              const listed = isFolded(section) ? [] : section.rows;
              return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__guidesection", role: "presentation", children: [
                head ? /* @__PURE__ */ jsxDEV("div", { role: "rowgroup", className: "dim-cal__guidesectionhead", children: row(head, section) }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1378,
                  columnNumber: 37
                }) : null,
                /* @__PURE__ */ jsxDEV("div", { role: "rowgroup", id: `dim-cal-guidesection-${section.id.replace(/[^a-z0-9]/gi, "-")}`, children: listed.map((one) => {
                  const entry = placedrows.get(`${section.id}|${one.id}`);
                  return entry ? row(entry, null) : null;
                }) }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1379,
                  columnNumber: 29
                })
              ] }, section.id || "rows", true, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1377,
                columnNumber: 25
              });
            }),
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guideruler", "aria-hidden": "true" }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1388,
              columnNumber: 17
            }),
            minutes !== null ? /* @__PURE__ */ jsxDEV(
              "span",
              {
                className: "dim-cal__guidenowline",
                "aria-hidden": "true",
                style: { "--dim-cal-guide-at": String(minutes / UNIT) }
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1390,
                columnNumber: 21
              }
            ) : null
          ]
        },
        void 0,
        true,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 1318,
          columnNumber: 13
        }
      )
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1294,
      columnNumber: 9
    }
  ), "grid");
  const empty = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__guideempty", "data-region": "dim-cal-guideempty", children: [
    /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guideemptyicon", "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-video" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1408,
      columnNumber: 74
    }) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1408,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__guideemptytitle", children: fill(strings.calendar_guideemptytitle, say(
      iso,
      { weekday: "long", day: "numeric", month: "long" },
      look.language
    )) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1409,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__guideemptytext", children: [
      strings.calendar_guideemptytext,
      onClear ? ` ${strings.calendar_guideemptyfiltered}` : ""
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1413,
      columnNumber: 13
    }),
    onClear ? /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "btn btn-outline-secondary dim-cal__guideemptyclear",
        "data-action": "dim-cal-guideclear",
        onClick: onClear,
        children: strings.calendar_guideemptyclear
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1418,
        columnNumber: 17
      }
    ) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 1407,
    columnNumber: 9
  }), "empty");
  const legend = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("ul", { className: "dim-cal__guidelegend", "aria-label": strings.calendar_guidelegend, "data-region": "dim-cal-guidelegend", children: [
    look.colour === "key" ? KINDS.map((kind) => /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", "data-kind": kind, children: [
      /* @__PURE__ */ jsxDEV(
        "span",
        {
          className: `dim-cal__guidelegendmark dim-cal__guidelegendmark--kind dim-cal-kind--${kind}`,
          "aria-hidden": "true"
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 1439,
          columnNumber: 21
        }
      ),
      kindLabel(strings, kind)
    ] }, kind, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1438,
      columnNumber: 17
    })) : null,
    /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelegendmark dim-cal__guidelegendmark--bar", "aria-hidden": "true" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1447,
        columnNumber: 17
      }),
      strings.calendar_guidelegendbar
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1446,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelegendmark dim-cal__guidelegendmark--room", "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-video", "aria-hidden": "true" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1452,
        columnNumber: 21
      }) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1451,
        columnNumber: 17
      }),
      strings.calendar_guidelegendroom
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1450,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelegendmark dim-cal__guidelegendmark--point", "aria-hidden": "true" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1457,
        columnNumber: 17
      }),
      strings.calendar_guidelegenddeadline
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1456,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelegendmark dim-cal__guidelegendmark--now", "aria-hidden": "true" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1461,
        columnNumber: 17
      }),
      strings.calendar_guidelegendnow
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1460,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelegendmark dim-cal__guidelegendmark--live", "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelivemark" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1466,
        columnNumber: 21
      }) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1465,
        columnNumber: 17
      }),
      strings.calendar_guidelegendlive
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1464,
      columnNumber: 13
    }),
    holder ? /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelegendmark dim-cal__guidelegendmark--alert", "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-triangle-exclamation" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1473,
        columnNumber: 25
      }) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1472,
        columnNumber: 21
      }),
      strings.calendar_guidelegendalert
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1471,
      columnNumber: 17
    }) : null,
    lenses ? /* @__PURE__ */ jsxDEV("li", { className: "dim-cal__guidelegenditem", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelegendmark dim-cal__guidelegendmark--conflict", "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-clone" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1481,
        columnNumber: 25
      }) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 1480,
        columnNumber: 21
      }),
      strings.calendar_guidelegendconflict
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1479,
      columnNumber: 17
    }) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 1436,
    columnNumber: 9
  }), "legend");
  return /* @__PURE__ */ jsxDEV(
    "section",
    {
      ref: root,
      className: "dim-cal__guide",
      role: "region",
      "aria-labelledby": captionid,
      "data-region": "dim-cal-guide",
      style: { "--dim-cal-trail-day": `${unit.toFixed(3)}px`, "--dim-cal-trail-days": String(UNITS) },
      children: [
        /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__guidebar", "data-region": "dim-cal-guidebar", children: [
          /* @__PURE__ */ jsxDEV(GroupMenu, { strings, group, groupings: lenses ? LENS_MENU : GROUPINGS, onGroup }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1499,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__guidezoom", role: "group", "aria-label": strings.calendar_guidezoom, children: GUIDE_ZOOMS.map((one) => /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "dim-cal__guidezoomcell",
              "aria-pressed": one === nav.zoom,
              "data-action": `dim-cal-guidezoom-${one}`,
              onClick: () => one === nav.zoom ? void 0 : onZoom(one),
              children: zoomName(strings, one)
            },
            one,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1502,
              columnNumber: 25
            }
          )) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1500,
            columnNumber: 17
          }),
          filters,
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__spacer" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1513,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", "aria-live": "polite", "data-region": "dim-cal-guidelive", children: voice }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1514,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-secondary dim-cal__guidestep",
              "data-action": "dim-cal-guideback",
              "aria-label": strings.calendar_guideback,
              onClick: () => move(-1),
              children: [
                /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-left", "aria-hidden": "true" }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1522,
                  columnNumber: 21
                }),
                /* @__PURE__ */ jsxDEV("span", { "aria-hidden": "true", children: strings.calendar_guidestep }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1523,
                  columnNumber: 21
                })
              ]
            },
            void 0,
            true,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1515,
              columnNumber: 17
            }
          ),
          minutes !== null ? /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-secondary dim-cal__guidestep",
              "data-action": "dim-cal-guidenow",
              onClick: toNow,
              children: strings.calendar_guidenow
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1526,
              columnNumber: 21
            }
          ) : null,
          /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-secondary dim-cal__guidestep",
              "data-action": "dim-cal-guideahead",
              "aria-label": strings.calendar_guideahead,
              onClick: () => move(1),
              children: [
                /* @__PURE__ */ jsxDEV("span", { "aria-hidden": "true", children: strings.calendar_guidestep }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1540,
                  columnNumber: 21
                }),
                /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-right", "aria-hidden": "true" }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 1541,
                  columnNumber: 21
                })
              ]
            },
            void 0,
            true,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 1533,
              columnNumber: 17
            }
          )
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 1498,
          columnNumber: 13
        }),
        note ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__guidenote", "data-region": "dim-cal-guidenote", children: [
          /* @__PURE__ */ jsxDEV("span", { children: note.text }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1546,
            columnNumber: 21
          }),
          note.more && onLoadAll ? /* @__PURE__ */ jsxDEV(Fragment, { children: [
            " ",
            /* @__PURE__ */ jsxDEV(
              "button",
              {
                type: "button",
                className: "btn btn-link dim-cal__guideloadall",
                "data-action": "dim-cal-guideloadall",
                onClick: onLoadAll,
                children: strings.calendar_guideloadall
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 1550,
                columnNumber: 29
              }
            )
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 1548,
            columnNumber: 25
          }) : null
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 1545,
          columnNumber: 17
        }) : null,
        live.stale && live.answer ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__guidenote", "data-region": "dim-cal-guidestale", children: fill(strings.calendar_guidelivestale, look.zone.time(live.answer.now)) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 1561,
          columnNumber: 17
        }) : null,
        holds ? grid() : empty()
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 1490,
      columnNumber: 9
    }
  );
}, "GuideView");
var GuideView_default = GuideView;
export {
  GuideView_default as default
};
//# sourceMappingURL=GuideView.dev.js.map
