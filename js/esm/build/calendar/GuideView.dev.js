var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The Guide view: one day as a programme guide, its rows against a time axis (docs/calendar/channels/STUDY.md, 12).
 *
 * - Its controls: "Group by" (the fleet Design System's menu, menu.md: by course or by category), the zoom (its
 *   segmented control, segmented-control.md: the hours the width shows) and a half-hour back, now (today only) and a
 *   half-hour ahead. The grouping and the zoom are the page's navigation (`onGroup`, `onZoom`), never saved.
 * - The rows are guide.ts's: each item a bar (with a duration), a point (none: a diamond) or a band (the whole day, at
 *   the top of its row), coloured by its key (look.ts keyClass(), colourStyle()), drawn in its state by the clock: ended
 *   grey, now white with its progress along its foot, later white. A navy line is now, named on the axis. By category
 *   each category is a section a button folds.
 * - The axis scrolls in the shared scroller (TrailScroll.tsx), the rows' names held still: a unit is a quarter of an
 *   hour, its width the frame's over the zoom's hours (guide.ts unitPx()), handed to the scroller as its scale. The
 *   scroller opens on now on today, else on the day's first timed item, or the morning without one (guide.ts openingUnit()).
 * - An item is a link to its own page; a press, Enter or Space opens the page's popover (the delegated listener on
 *   data-cal-pop, Calendar.tsx). One item of the grid is a Tab stop; the arrows move between the items, Left and Right
 *   along a row, Up and Down to the nearest row's item nearest in time (guide.ts moveInGuide()). A fold is a Tab stop.
 * - The clock is the server's now, kept by the skew to the browser's, ticking every minute while the page is visible.
 *
 * Its one ResizeObserver watches the frame it is drawn in and reports the frame's width alone, the grids' rule
 * (MonthGrid.tsx PHONE): the phone decision, and the unit's width. Nothing else is measured here; the scroller's reads
 * are TrailScroll's.
 *
 * @module     theme_dimensions/calendar/GuideView
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { Fragment, useEffect, useMemo, useRef, useState } from "react";
import { keyLabel } from "./EventTypes";
import {
  DEFAULT_FRAME,
  GUIDE_ZOOMS,
  NOW_INSET,
  STEP_UNITS,
  UNIT,
  UNITS,
  TITLED_PX,
  axisLabel,
  labelStep,
  momentLabel,
  momentOf,
  moveInGuide,
  nowMinutes,
  boxOf,
  openingUnit,
  rowsOf,
  scaleOf,
  sectionsOf,
  unitPx
} from "./guide";
import { colourStyle, keyClass, whenOf } from "./look";
import { itemHref } from "./model";
import { fill } from "./strings";
import TrailScroll from "./TrailScroll";
const STILL = { key: 0, days: 0 };
const groupName = /* @__PURE__ */ __name((strings, group) => group === "category" ? strings.calendar_guidegroupcategory : strings.calendar_guidegroupcourse, "groupName");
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
const GROUPINGS = ["course", "category"];
const GroupMenu = /* @__PURE__ */ __name(({ strings, group, onGroup }) => {
  const [open, setOpen] = useState(false);
  const wrap = useRef(null);
  const trigger = useRef(null);
  useEffect(() => {
    if (!open) {
      return void 0;
    }
    const outside = /* @__PURE__ */ __name((event) => {
      if (wrap.current && event.target instanceof Node && !wrap.current.contains(event.target)) {
        setOpen(false);
      }
    }, "outside");
    document.addEventListener("pointerdown", outside);
    wrap.current?.querySelector('[role="menuitemradio"][aria-checked="true"]')?.focus();
    return () => document.removeEventListener("pointerdown", outside);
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
            lineNumber: 244,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidetriggervalue", children: groupName(strings, group) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 245,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-down", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 246,
            columnNumber: 17
          })
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 228,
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
        children: GROUPINGS.map((one) => /* @__PURE__ */ jsxDEV("li", { role: "none", children: /* @__PURE__ */ jsxDEV(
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
                lineNumber: 272,
                columnNumber: 33
              }),
              one === group ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-check", "aria-hidden": "true" }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 273,
                columnNumber: 50
              }) : null
            ]
          },
          void 0,
          true,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 258,
            columnNumber: 29
          }
        ) }, one, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 257,
          columnNumber: 25
        }))
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 249,
        columnNumber: 17
      }
    ) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
    lineNumber: 227,
    columnNumber: 9
  });
}, "GroupMenu");
const GuideView = /* @__PURE__ */ __name(({ look, iso, placed, today, now, captionid, nav, control, onGroup, onZoom, onWidth }) => {
  const root = useRef(null);
  const width = useRef(onWidth);
  width.current = onWidth;
  const scroller = useRef(null);
  const first = useRef(0);
  const skew = useRef(now - Math.floor(Date.now() / 1e3));
  const [clock, setClock] = useState(now);
  const [frame, setFrame] = useState(DEFAULT_FRAME);
  const [cursor, setCursor] = useState(null);
  const [folded, setFolded] = useState([]);
  const strings = look.strings;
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
  const input = {
    placed,
    iso,
    zone: look.zone,
    now: clock,
    courses: look.courses,
    categories: look.categories,
    strings,
    language: look.language
  };
  const rows = useMemo(() => rowsOf(input), [placed, iso, look.zone, clock, look.courses, look.categories, strings]);
  const sections = useMemo(() => sectionsOf(rows, nav.group, input), [rows, nav.group]);
  const unit = unitPx(frame, nav.zoom);
  const step = labelStep(unit);
  const minutes = nowMinutes(iso, clock, look.zone);
  const nowunit = minutes === null ? -1 : Math.min(UNITS - 1, Math.floor(minutes / UNIT));
  const opening = openingUnit(iso, today, clock, look.zone, rows);
  const drawn = [];
  const placedrows = /* @__PURE__ */ new Map();
  sections.forEach((section) => {
    const heads = nav.group === "category" ? [section.head] : [];
    const listed = folded.includes(section.id) ? [] : section.rows;
    [...heads, ...listed].forEach((row2, index) => {
      const empty = {
        id: `head:${section.id}`,
        kind: "category",
        name: section.name,
        slots: [],
        bands: [],
        ground: null,
        lanes: 1,
        keys: [],
        count: 0
      };
      const one = row2 || (index === 0 && nav.group === "category" ? empty : null);
      if (one) {
        const entry = { row: one, at: drawn.length, stops: stopsOf(one) };
        drawn.push(entry);
        placedrows.set(`${section.id}|${one.id}`, entry);
      }
    });
  });
  const stops = drawn.map((entry) => entry.stops.map((slot) => slot.from));
  const firststop = drawn.find((entry) => entry.stops.length > 0);
  let active = firststop ? { row: firststop.at, index: 0 } : null;
  if (cursor && stops[cursor.row] && cursor.index < stops[cursor.row].length) {
    active = cursor;
  }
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
  const item = /* @__PURE__ */ __name((entry, slot, index) => {
    const it = slot.entry.item;
    const moment = momentOf(it, clock);
    const box = boxOf(slot, unit);
    const ground = slot === entry.row.ground;
    const titled = slot.kind === "band" || box.length * unit >= TITLED_PX;
    const label = fill(strings.calendar_guidebar, {
      name: it.name,
      row: entry.row.name,
      span: whenOf(it, look),
      state: momentLabel(moment, strings)
    });
    const stop = active !== null && active.row === entry.at && active.index === index;
    const style = {
      ...colourStyle(it, look),
      "--dim-cal-guide-at": String(box.at),
      "--dim-cal-guide-len": String(box.length),
      "--dim-cal-guide-lane-at": String(slot.kind === "band" ? 0 : slot.lane),
      "--dim-cal-guide-band": String(ground ? 0 : entry.row.bands.indexOf(slot) + (entry.row.ground ? 1 : 0)),
      "--dim-cal-guide-progress": moment.progress.toFixed(3)
    };
    return /* @__PURE__ */ jsxDEV(
      "a",
      {
        className: `dim-cal__guideitem dim-cal__guideitem--${slot.kind} dim-cal__guideitem--${moment.state} ` + keyClass(it) + (ground ? " dim-cal__guideitem--ground" : "") + (titled ? "" : " dim-cal__guideitem--bare"),
        href: itemHref(it, look.courses, look.home),
        style,
        tabIndex: stop ? 0 : -1,
        "aria-label": label,
        "data-cal-item": "",
        "data-cal-pop": "",
        "data-source": it.source,
        "data-id": it.id,
        "data-state": moment.state,
        "data-guide-row": entry.at,
        "data-guide-index": index,
        onFocus: () => setCursor({ row: entry.at, index }),
        children: [
          slot.kind === "point" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidediamond", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 492,
            columnNumber: 42
          }) : null,
          titled ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidetitle", "aria-hidden": "true", children: [
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidename", children: it.name }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 495,
              columnNumber: 25
            }),
            slot.kind === "bar" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidetime", children: whenOf(it, look) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 496,
              columnNumber: 48
            }) : null
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 494,
            columnNumber: 21
          }) : null
        ]
      },
      `${it.source}-${it.id}`,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 474,
        columnNumber: 13
      }
    );
  }, "item");
  const row = /* @__PURE__ */ __name((entry, section) => {
    const bands = entry.row.bands.length + (entry.row.ground ? 1 : 0);
    const meta = [
      ...entry.row.keys.map((key) => keyLabel(strings, key)),
      ...entry.row.count > 0 ? [entry.row.count === 1 ? strings.calendar_guidecount_one : fill(strings.calendar_guidecount_many, entry.row.count)] : []
    ].join(" \xB7 ");
    const open = section ? !folded.includes(section.id) : true;
    return /* @__PURE__ */ jsxDEV(
      "div",
      {
        role: "row",
        className: "dim-cal__guiderow" + (section ? " dim-cal__guiderow--section" : ""),
        "data-region": "dim-cal-guiderow",
        "data-row": entry.row.id,
        style: { "--dim-cal-guide-lanes": String(entry.row.lanes), "--dim-cal-guide-bands": String(bands) },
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
                  lineNumber: 540,
                  columnNumber: 29
                })
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 530,
                columnNumber: 25
              }
            ) : null,
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guidelabeltext", children: [
              /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guiderowname", children: section ? section.name : entry.row.name }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 544,
                columnNumber: 25
              }),
              meta !== "" ? /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__guiderowmeta", children: meta }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 545,
                columnNumber: 40
              }) : null
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 543,
              columnNumber: 21
            })
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 528,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("div", { role: "gridcell", className: "dim-cal__guidetrack", children: entry.stops.map((slot, index) => item(entry, slot, index)) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 548,
            columnNumber: 17
          })
        ]
      },
      entry.row.id,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
        lineNumber: 520,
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
      onView: (one) => {
        first.current = one;
      },
      onSettle: (one) => {
        first.current = one;
      },
      strings: {
        ...strings,
        "calendar_trailearlier": strings.calendar_guideearlier,
        "calendar_traillater": strings.calendar_guidelater
      },
      children: /* @__PURE__ */ jsxDEV(
        "div",
        {
          className: "dim-cal__guidegrid",
          role: "grid",
          "aria-labelledby": captionid,
          "data-region": "dim-cal-guidegrid",
          onKeyDown: onGridKey,
          children: [
            /* @__PURE__ */ jsxDEV("div", { role: "rowgroup", children: /* @__PURE__ */ jsxDEV("div", { role: "row", className: "dim-cal__guiderow dim-cal__guiderow--head", children: [
              /* @__PURE__ */ jsxDEV("div", { role: "columnheader", className: "dim-cal__guidelabel dim-cal__guideheading", children: groupName(strings, nav.group) }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 588,
                columnNumber: 25
              }),
              /* @__PURE__ */ jsxDEV("div", { role: "columnheader", className: "dim-cal__guideaxis", children: [
                /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: strings.calendar_guidetime }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 592,
                  columnNumber: 29
                }),
                Array.from({ length: UNITS / 2 }, (unused, half) => half * 2).map((index) => /* @__PURE__ */ jsxDEV(
                  "span",
                  {
                    className: "dim-cal__guidetick",
                    "aria-hidden": "true",
                    style: { "--dim-cal-guide-at": String(index) },
                    children: index % step === 0 ? axisLabel(index, look.language) : ""
                  },
                  index,
                  false,
                  {
                    fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                    lineNumber: 594,
                    columnNumber: 33
                  }
                )),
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
                    lineNumber: 602,
                    columnNumber: 33
                  }
                ) : null
              ] }, void 0, true, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 591,
                columnNumber: 25
              })
            ] }, void 0, true, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 587,
              columnNumber: 21
            }) }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 586,
              columnNumber: 17
            }),
            sections.map((section) => {
              const head = nav.group === "category" ? placedrows.get(`${section.id}|${section.head ? section.head.id : `head:${section.id}`}`) : void 0;
              const listed = folded.includes(section.id) ? [] : section.rows;
              return /* @__PURE__ */ jsxDEV(Fragment, { children: [
                head ? /* @__PURE__ */ jsxDEV("div", { role: "rowgroup", children: row(head, section) }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 617,
                  columnNumber: 37
                }) : null,
                /* @__PURE__ */ jsxDEV("div", { role: "rowgroup", id: `dim-cal-guidesection-${section.id.replace(/[^a-z0-9]/gi, "-")}`, children: listed.map((one) => {
                  const entry = placedrows.get(`${section.id}|${one.id}`);
                  return entry ? row(entry, null) : null;
                }) }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 618,
                  columnNumber: 29
                })
              ] }, section.id || "rows", true, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                lineNumber: 616,
                columnNumber: 25
              });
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
                lineNumber: 628,
                columnNumber: 21
              }
            ) : null
          ]
        },
        void 0,
        true,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 579,
          columnNumber: 13
        }
      )
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 561,
      columnNumber: 9
    }
  ), "grid");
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
          /* @__PURE__ */ jsxDEV(GroupMenu, { strings, group: nav.group, onGroup }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 648,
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
              lineNumber: 651,
              columnNumber: 25
            }
          )) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 649,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__spacer" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
            lineNumber: 661,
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
                  lineNumber: 669,
                  columnNumber: 21
                }),
                /* @__PURE__ */ jsxDEV("span", { "aria-hidden": "true", children: strings.calendar_guidestep }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 670,
                  columnNumber: 21
                })
              ]
            },
            void 0,
            true,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 662,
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
              lineNumber: 673,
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
                  lineNumber: 687,
                  columnNumber: 21
                }),
                /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-right", "aria-hidden": "true" }, void 0, false, {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
                  lineNumber: 688,
                  columnNumber: 21
                })
              ]
            },
            void 0,
            true,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
              lineNumber: 680,
              columnNumber: 17
            }
          )
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 647,
          columnNumber: 13
        }),
        drawn.some((entry) => entry.stops.length > 0) ? grid() : /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__empty", "data-region": "dim-cal-guideempty", children: strings.calendar_guideempty }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
          lineNumber: 692,
          columnNumber: 17
        })
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/GuideView.tsx",
      lineNumber: 639,
      columnNumber: 9
    }
  );
}, "GuideView");
var GuideView_default = GuideView;
export {
  GuideView_default as default
};
//# sourceMappingURL=GuideView.dev.js.map
