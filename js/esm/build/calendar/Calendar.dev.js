var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The calendar page's client: the toolbar, the event types' dropdown, the category picker, "More filters" and "Clear
 * filters", the month grid, the week (WeekGrid.tsx), a phone's Day view (DayView.tsx), the Trilhas view
 * (TrailView.tsx) or the Guide (GuideView.tsx), the day drawer (the agenda sheet on a phone) and the event popover.
 *
 * Mounted by core's react_autoinit on the node calendar_page.mustache draws, never moved (a node that leaves the
 * document is unmounted). The props carry the range's first answer, so the first paint asks for nothing; once the
 * strings are read (from core's cache, where the page put them) the component draws and hides the server's layer
 * in the same frame.
 *
 * - The latest request wins: a ticket is taken per request and checked after the await; a superseded answer is
 *   dropped. A Pending token (theme_dimensions/calendar:range) spans the request to the painted grid.
 * - What is shown is a span, a month, a week, a day or the Trilhas view's month (calendar/weeks.ts), with its answer:
 *   one call per span, the range service's or, for the Trilhas view, the trails service's. The view switch keeps the
 *   selected day (the week holding it, or its month), and the open day when the new span holds it. The view and the
 *   week are navigation, in the address and never in the remembered state.
 * - The address has one writer (calendar/history.ts): a month or a week moved and a view switched push an entry, a
 *   change of state replaces it; Back and Forward read the address again (popstate) and ask for what it names, writing
 *   nothing.
 * - A change of keys or filters is remembered after a quiet ({@see QUIET}), never on every press, and an unchanged
 *   state is not sent again; a Pending token (theme_dimensions/calendar:remember) spans the quiet and the request.
 * - Every key off asks the range nothing: the answer is the window's days at zero.
 * - A day opens the drawer, or on a phone the sheet (DayDrawer.tsx); the open day is `day=` in the address, written
 *   with replaceState (Back leaves the month rather than walking the days) and taken out when it closes. Moving the
 *   selected day while it is open moves it; a month or week change closes it and the popover.
 * - An item opens the popover (EventPopover.tsx) on a press, Enter or Space, through one delegated listener on the
 *   elements marked data-cal-pop; a modified press and a middle click follow the item's href.
 * - The phone layout is the frame's width, measured by the shown grid's one ResizeObserver (MonthGrid.tsx PHONE), or
 *   the Day view's or the Trilhas view's, which watch the same frame.
 * - The Day view is a phone's (DayView.tsx): the switch offers it only on a phone, a request
 *   asks for its one day, and a day span on a desktop is asked for and drawn as its month with the day's drawer open
 *   (weeks.ts deskOf(), gridOf()), in the one request path, so a first measure, Back and Forward and a phone turned
 *   wide all land there.
 * - The Guide (GuideView.tsx) is one day of the range's answer as rows against a time axis, offered to an account where
 *   the page says so (props.guide); its day steps as the Day view's, and its grouping and zoom are navigation written
 *   beside the view (guide.ts withGuide()), never remembered. A phone draws its day as the Day view. A room's access
 *   data (room.ts roomOf()) is asked for on the intent the Guide reports and by the popover it opens, on the Guide alone.
 *   Its live status (live.ts) is asked by the Guide with the range's narrowing; the page keeps the last state it was
 *   told, for the line the popover says of an item's live status (live.ts liveLine()), on the Guide alone.
 * - "Clear filters" is drawn while any filter is applied (model.ts filtered()) and puts the keys, "More filters" and
 *   the category scope back in one change (cleared()); the focus goes to the event types' button, which stays.
 * - Editing is core's: "New event" in the toolbar and in the drawer only when the
 *   server says core would show it (props.edits), and so only then a double-click on a day's ground or an hour row
 *   ({@see creator()}), the popover's Edit and Delete (EditActions.tsx) and the drag only for what
 *   core's answer lists (answer.editing). Core's form, confirmation and move service do the work (editing.ts);
 *   when core says something changed, or a move is done, the span shown is asked again with the state shown, through
 *   the same ticket and Pending token as navigation, writing nothing.
 * - A drag is delegated on the root: the items let the pointer through while it is on (a class on the root), so the
 *   day under the pointer is the cell it finds (data-cal-drop), and no layout is read. A day outside core's limits is
 *   refused with core's message before anything is asked (moves.ts dropRefusal()).
 *
 * @module     theme_dimensions/calendar/Calendar
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from "react";
import { fetchOne } from "@moodle/lms/core/ajax";
import Pending from "@moodle/lms/core/pending";
import { load } from "../amd";
import { parse, say } from "../daterange/calendar";
import { pagePress, pressThrough } from "../filterline/press";
import { RANGE_METHOD, REMEMBER_METHOD, TRAILS_METHOD } from "./account";
import Caption, { CAPTION } from "./Caption";
import CategoryPicker from "./CategoryPicker";
import DayDrawer from "./DayDrawer";
import DayView from "./DayView";
import { frameStyle, gridWeeks, zone as zoneOf } from "./days";
import { description } from "./description";
import EditActions from "./EditActions";
import ActiveFilters from "./ActiveFilters";
import { chipsOf, clearsAll } from "./chips";
import EventTypes, { ChoiceFilter, ClearFilters } from "./EventTypes";
import { KINDS, kindLabel, kindOf } from "./kinds";
import { moveStart, onChange, openForm, refuse } from "./editing";
import EventPopover from "./EventPopover";
import { clashesOf, defaultGrouping, guideOf, readGuide, withGuide } from "./guide";
import GuideView from "./GuideView";
import { writeAddress } from "./history";
import { roomOf } from "./room";
import { NO_LIVE, askLive, liveLine } from "./live";
import { phoneMarks, place } from "./layout";
import {
  KEYS,
  DAY_PARAM,
  address,
  cleared,
  asksRange,
  emptyAnswer,
  normalise,
  rangeArgs,
  readAddress,
  sameState,
  withDay
} from "./model";
import MonthGrid, { PHONE, guessPhone } from "./MonthGrid";
import { itemKey, overlapsOf } from "./overlap";
import MoreFilters from "./MoreFilters";
import { MOVE_MINUTE, createStart, dayStart, dropRefusal, editOf, editsOf, instantOf, toolbarStart } from "./moves";
import { fill, load as loadStrings } from "./strings";
import TrailView, { TrailFilters } from "./TrailView";
import {
  OPENING_MONTHS,
  chosenKey,
  filterOf,
  oneOf,
  rangeLabel,
  readTrail,
  readZoom,
  trailArgs,
  trailFiltered,
  withTrail,
  zoomOf
} from "./trails";
import ViewSwitch from "./ViewSwitch";
import WeekGrid from "./WeekGrid";
import { PointContext, createPoint } from "./point";
import {
  deskOf,
  drawerOf,
  gridOf,
  inSpan,
  monthOfSpan,
  openOf,
  openingOf,
  readSpan,
  selectedIn,
  spanDays,
  spanKey,
  spanLabels,
  spanOf,
  stepSpan
} from "./weeks";
const QUIET = 800;
const LONG_DAY = { weekday: "long", day: "numeric", month: "long", year: "numeric" };
const creator = /* @__PURE__ */ __name((edits, create) => edits?.create ? create : void 0, "creator");
const atHourOf = /* @__PURE__ */ __name((create, iso) => create ? (hour) => create(iso, hour) : void 0, "atHourOf");
const report = /* @__PURE__ */ __name((failure) => load("core/notification").then((notification) => notification.exception(failure)), "report");
const openingDay = /* @__PURE__ */ __name((month, today) => today.startsWith(month) ? today : `${month}-01`, "openingDay");
const propsSpan = /* @__PURE__ */ __name((props) => {
  if (props.view === "trail" && props.trails?.answer) {
    return { view: "trail", month: props.month };
  }
  if (props.view === "guide" && props.guide?.offered && parse(props.day)) {
    return { view: "guide", day: String(props.day) };
  }
  if (props.view === "day" && parse(props.day)) {
    return { view: "day", day: String(props.day) };
  }
  if (props.view === "week" && parse(props.week)) {
    return { view: "week", week: String(props.week) };
  }
  return { view: "month", month: props.month };
}, "propsSpan");
const shownOf = /* @__PURE__ */ __name((props) => ({ span: propsSpan(props), answer: props.answer, trails: props.trails?.answer ?? null }), "shownOf");
const categoriesOf = /* @__PURE__ */ __name((shown) => shown.trails ? shown.trails.categories : shown.answer.categories, "categoriesOf");
const dropCell = /* @__PURE__ */ __name((target) => target instanceof Element ? target.closest("[data-cal-drop]") : null, "dropCell");
const newEventButton = /* @__PURE__ */ __name((edits, label, name, onOpen, icon = false) => edits?.create ? /* @__PURE__ */ jsxDEV(
  "button",
  {
    type: "button",
    className: icon ? "btn btn-primary dim-cal__newevent dim-cal__newevent--icon" : "btn btn-primary dim-cal__newevent",
    "aria-label": name,
    title: icon ? name : void 0,
    "data-action": "dim-cal-new",
    onClick: onOpen,
    children: icon ? /* @__PURE__ */ jsxDEV("i", { className: "fa fa-plus", "aria-hidden": "true" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
      lineNumber: 307,
      columnNumber: 17
    }) : label
  },
  void 0,
  false,
  {
    fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
    lineNumber: 299,
    columnNumber: 5
  }
) : null, "newEventButton");
const editedOf = /* @__PURE__ */ __name((edits, entry) => {
  const edit = entry ? editOf(edits, entry.item) : null;
  return entry && edit ? { item: entry.item, edit } : null;
}, "editedOf");
const captionOf = /* @__PURE__ */ __name((labels, view, phone, range, language) => {
  if (view === "trail" && !phone && range) {
    const months = rangeLabel(range.first, range.last, language);
    return { caption: months, brief: months };
  }
  return { caption: labels.caption, brief: labels.brief };
}, "captionOf");
const iconsOf = /* @__PURE__ */ __name((props) => props.trails?.icons, "iconsOf");
const roomReader = /* @__PURE__ */ __name((grid) => grid === "guide" ? roomOf : null, "roomReader");
const holderOf = /* @__PURE__ */ __name((props) => props.guide?.holder === true, "holderOf");
const guideClashes = /* @__PURE__ */ __name((grid, item, answer, strings) => grid === "guide" ? clashesOf(item, answer.lenses, answer.events, strings) : [], "guideClashes");
const liveLineOf = /* @__PURE__ */ __name((grid, today, item, live, strings, zone) => grid === "guide" && today ? liveLine(item, live, strings, zone) : "", "liveLineOf");
const Calendar = /* @__PURE__ */ __name((props) => {
  const language = document.documentElement.lang || void 0;
  const firstday = Number(props.firstday) || 0;
  const [strings, setStrings] = useState(null);
  const [shown, setShown] = useState(() => shownOf(props));
  const offered = Boolean(props.trails?.offered);
  const [filter, setFilter] = useState(() => filterOf(props.trails));
  const [zoom, setZoom] = useState(() => zoomOf(props.trails?.zoom));
  const guideoffered = guideOf(props.guide).offered;
  const grouping = defaultGrouping(props.guide?.holder === true);
  const [guide, setGuide] = useState(() => guideOf(props.guide).nav);
  const [state, setState] = useState(() => normalise(props.state));
  const [openday, setOpenday] = useState(
    () => openOf(propsSpan(props), props.day, spanDays(propsSpan(props), firstday))
  );
  const [selected, setSelected] = useState(() => openday || openingOf(propsSpan(props), props.today));
  const [focusing, setFocusing] = useState(0);
  const [dayfocus, setDayfocus] = useState(0);
  const [popped, setPopped] = useState(null);
  const [phone, setPhone] = useState(guessPhone);
  const [gridheight, setGridHeight] = useState(0);
  const [dragging, setDragging] = useState(false);
  const [busy, setBusy] = useState(false);
  const root = useRef(null);
  const pointstore = useMemo(createPoint, []);
  const ticket = useRef(0);
  const answered = useRef(0);
  const painting = useRef(null);
  const mounting = useRef(null);
  const remembered = useRef(normalise(props.state));
  const quiet = useRef(null);
  const holding = useRef(null);
  const latest = useRef(normalise(props.state));
  const opened = useRef(openday);
  opened.current = openday;
  const showing = useRef(shown.span);
  showing.current = shown.span;
  const moving = useRef(null);
  const pressed = useRef(null);
  const over = useRef(null);
  const changes = useRef(() => void 0);
  const phoned = useRef(phone);
  const filtering = useRef(filter);
  const zooming = useRef(zoom);
  const trailnav = useRef(null);
  const guiding = useRef(guide);
  const guidenav = useRef(null);
  const loadall = useRef(false);
  const [allloaded, setAllLoaded] = useState(false);
  const [live, setLive] = useState(NO_LIVE);
  const [trailrange, setTrailRange] = useState(null);
  const [trailsdrawn, setTrailsDrawn] = useState(() => props.trails?.answer ?? null);
  const zone = useMemo(() => zoneOf(props.timezone, language), [props.timezone, language]);
  const month = monthOfSpan(shown.span, selected);
  const weeks = useMemo(() => gridWeeks(month, firstday), [month, firstday]);
  const days = useMemo(() => spanDays(shown.span, firstday), [shown.span, firstday]);
  const placed = useMemo(() => place(shown.answer.events, zone), [shown.answer, zone]);
  const edits = useMemo(() => editsOf(shown.answer), [shown.answer]);
  useEffect(() => {
    pagePress();
    mounting.current = new Pending("theme_dimensions/calendar:mount");
    loadStrings().then((values) => {
      setStrings(values);
      return values;
    }).catch((failure) => {
      mounting.current?.resolve();
      mounting.current = null;
      report(failure);
    });
    const onPop = /* @__PURE__ */ __name(() => {
      const read = readAddress(window.location.href);
      const span = readSpan(
        window.location.href,
        firstday,
        read.month || props.month,
        props.today,
        offered,
        guideoffered
      );
      filtering.current = readTrail(window.location.href);
      setFilter(filtering.current);
      guiding.current = readGuide(window.location.href, grouping, holderOf(props));
      setGuide(guiding.current);
      zooming.current = readZoom(window.location.href);
      setZoom(zooming.current);
      const day = openOf(span, new URL(window.location.href).searchParams.get(DAY_PARAM), spanDays(span, firstday));
      const next = read.state || normalise(props.state);
      latest.current = next;
      setState(next);
      request(span, next, "none", day || openingOf(span, props.today), false);
      setOpenday(day);
    }, "onPop");
    window.addEventListener("popstate", onPop);
    onChange((change2) => changes.current(change2));
    return () => {
      window.removeEventListener("popstate", onPop);
      onChange(() => void 0);
      mounting.current?.resolve();
      painting.current?.resolve();
      holding.current?.resolve();
      if (quiet.current !== null) {
        clearTimeout(quiet.current);
      }
    };
  }, []);
  useLayoutEffect(() => {
    if (!strings) {
      return;
    }
    const page = root.current?.closest('[data-region="dim-cal"]');
    page?.classList.add("dim-cal--mounted");
    const server = page?.querySelector('[data-region="dim-cal-server"]');
    if (server) {
      server.hidden = true;
    }
    mounting.current?.resolve();
    mounting.current = null;
  }, [strings]);
  useEffect(() => {
    painting.current?.resolve();
    painting.current = null;
  }, [shown]);
  const request = /* @__PURE__ */ __name(async (want, next, write, select, focus) => {
    const seq = ++ticket.current;
    setBusy(true);
    const desk = deskOf(want, phoned.current, firstday);
    const span = desk.span;
    if (desk.open !== null) {
      opened.current = desk.open;
      setOpenday(desk.open);
    }
    const days2 = spanDays(span, firstday);
    const moved = spanKey(span) !== spanKey(showing.current);
    const switched = span.view !== showing.current.view;
    const kept = opened.current !== null && (!moved || switched && days2.includes(opened.current)) ? opened.current : "";
    if (moved) {
      setPopped(null);
      if (kept === "") {
        setOpenday(null);
      }
    }
    if (write !== "none" && span.view === "trail") {
      writeAddress(
        withTrail(inSpan(address(props.urls.page, span.month, next), span), filtering.current, zooming.current),
        write === "push"
      );
    } else if (write !== "none" && span.view === "guide") {
      writeAddress(
        withGuide(inSpan(address(props.urls.page, span.day.slice(0, 7), next), span), guiding.current, grouping),
        write === "push"
      );
    } else if (write !== "none") {
      writeAddress(inSpan(address(props.urls.page, monthOfSpan(span, select), next, kept), span), write === "push");
    }
    const pending = new Pending("theme_dimensions/calendar:range");
    try {
      let answer;
      let trails = null;
      if (span.view === "trail") {
        trails = await fetchOne({
          methodname: TRAILS_METHOD,
          args: trailArgs(span.month, filtering.current, next.categoryid, next.recursive, OPENING_MONTHS)
        });
        answer = emptyAnswer(days2);
      } else {
        const asked = span.view === "guide" ? { all: loadall.current } : null;
        answer = asksRange(next) ? await fetchOne({
          methodname: RANGE_METHOD,
          args: rangeArgs(days2[0], days2[days2.length - 1], next, asked)
        }) : emptyAnswer(days2);
      }
      await pressThrough();
      if (seq !== ticket.current) {
        pending.resolve();
        return;
      }
      answered.current = seq;
      painting.current?.resolve();
      painting.current = pending;
      setBusy(false);
      setShown({ span, answer, trails });
      setSelected(select);
      if (focus) {
        setFocusing((tick) => tick + 1);
      }
    } catch (failure) {
      pending.resolve();
      if (seq === ticket.current) {
        answered.current = seq;
        setBusy(false);
        report(failure);
      }
    }
  }, "request");
  const remember = /* @__PURE__ */ __name((next) => {
    latest.current = next;
    if (quiet.current !== null) {
      clearTimeout(quiet.current);
    }
    if (!holding.current) {
      holding.current = new Pending("theme_dimensions/calendar:remember");
    }
    quiet.current = setTimeout(() => {
      quiet.current = null;
      const hold = holding.current;
      holding.current = null;
      const sent = latest.current;
      if (sameState(sent, remembered.current)) {
        hold?.resolve();
        return;
      }
      fetchOne({ methodname: REMEMBER_METHOD, args: { ...sent } }).then((stored) => {
        remembered.current = sent;
        return stored;
      }).catch(report).finally(() => hold?.resolve());
    }, QUIET);
  }, "remember");
  const change = /* @__PURE__ */ __name((fields) => {
    const next = normalise({ ...state, ...fields });
    if (sameState(next, state)) {
      return;
    }
    setState(next);
    request(shown.span, next, "replace", selected, false);
    remember(next);
  }, "change");
  const changeTrail = /* @__PURE__ */ __name((fields) => {
    const next = { ...filtering.current, ...fields };
    const was = oneOf(filtering.current);
    const now = oneOf(next);
    if (now.trail === was.trail && now.program === was.program && now.mine === was.mine) {
      return;
    }
    const stored = oneOf(next);
    filtering.current = stored;
    setFilter(stored);
    request(shown.span, state, "replace", selected, false);
  }, "changeTrail");
  const clearTrails = /* @__PURE__ */ __name(() => {
    root.current?.querySelector('[data-action="dim-cal-trail"]')?.focus();
    filtering.current = { trail: 0, program: 0, mine: false };
    setFilter(filtering.current);
    const next = normalise({ ...state, categoryid: 0, recursive: true });
    if (sameState(next, state)) {
      request(shown.span, state, "replace", selected, false);
      return;
    }
    change({ categoryid: 0, recursive: true });
  }, "clearTrails");
  const changeZoom = /* @__PURE__ */ __name((next) => {
    if (next === zooming.current) {
      return;
    }
    zooming.current = next;
    setZoom(next);
    writeAddress(withTrail(window.location.href, filtering.current, next), false);
  }, "changeZoom");
  const loadAll = /* @__PURE__ */ __name(() => {
    loadall.current = true;
    setAllLoaded(true);
    request(showing.current, latest.current, "none", selected, false);
  }, "loadAll");
  const changeGuide = /* @__PURE__ */ __name((fields) => {
    const next = { ...guiding.current, ...fields };
    if (next.group === guiding.current.group && next.zoom === guiding.current.zoom) {
      return;
    }
    guiding.current = next;
    setGuide(next);
    writeAddress(withGuide(window.location.href, next, grouping), false);
  }, "changeGuide");
  const fetchTrails = /* @__PURE__ */ __name((month2, months) => fetchOne({
    methodname: TRAILS_METHOD,
    args: trailArgs(month2, filtering.current, state.categoryid, state.recursive, months)
  }).catch((failure) => {
    report(failure);
    throw failure;
  }), "fetchTrails");
  const settleTrail = /* @__PURE__ */ __name((month2) => {
    const span = showing.current;
    if (span.view !== "trail" || span.month === month2 || answered.current !== ticket.current) {
      return;
    }
    const next = { view: "trail", month: month2 };
    showing.current = next;
    writeAddress(withTrail(inSpan(address(props.urls.page, month2, state), next), filtering.current, zooming.current), false);
    setShown((was) => ({ ...was, span: next }));
    setSelected(openingDay(month2, props.today));
  }, "settleTrail");
  const toDay = /* @__PURE__ */ __name((iso, focus) => {
    request(spanOf(shown.span.view, iso, firstday), state, "push", iso, focus);
  }, "toDay");
  const toView = /* @__PURE__ */ __name((view) => {
    if (view !== shown.span.view) {
      request(spanOf(view, selected, firstday), state, "push", selected, false);
    }
  }, "toView");
  const onWidth = /* @__PURE__ */ __name((width) => {
    const narrow = width < PHONE;
    phoned.current = narrow;
    setPhone(narrow);
    const span = showing.current;
    if (!narrow && span.view === "day") {
      request(span, state, "replace", span.day, false);
    }
  }, "onWidth");
  const openDay = /* @__PURE__ */ __name((iso) => {
    setSelected(iso);
    setOpenday(iso);
    setDayfocus((tick) => tick + 1);
    writeAddress(withDay(window.location.href, iso), false);
  }, "openDay");
  const closeDay = /* @__PURE__ */ __name(() => {
    setOpenday(null);
    setFocusing((tick) => tick + 1);
    writeAddress(withDay(window.location.href, ""), false);
  }, "closeDay");
  const selectDay = /* @__PURE__ */ __name((iso) => {
    setSelected(iso);
    setFocusing((tick) => tick + 1);
    if (opened.current !== null) {
      setOpenday(iso);
      writeAddress(withDay(window.location.href, iso), false);
    }
  }, "selectDay");
  const closePopover = useCallback((refocus) => {
    setPopped((was) => {
      if (was && refocus) {
        was.opener.focus();
      }
      return null;
    });
  }, []);
  const popTarget = /* @__PURE__ */ __name((target) => {
    const element = target instanceof Element ? target.closest("[data-cal-pop]") : null;
    return element && root.current?.contains(element) ? element : null;
  }, "popTarget");
  const popFrom = /* @__PURE__ */ __name((element) => {
    setPopped({ key: `${element.dataset.source || ""}-${element.dataset.id || ""}`, opener: element });
  }, "popFrom");
  const onPress = /* @__PURE__ */ __name((event) => {
    const element = popTarget(event.target);
    if (!element || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
      return;
    }
    event.preventDefault();
    popFrom(element);
  }, "onPress");
  const onItemKey = /* @__PURE__ */ __name((event) => {
    const element = popTarget(event.target);
    if (!element || event.defaultPrevented || event.key !== "Enter" && event.key !== " ") {
      return;
    }
    event.preventDefault();
    popFrom(element);
  }, "onItemKey");
  const refresh = /* @__PURE__ */ __name((change2) => {
    if (change2 === "deleted") {
      setPopped(null);
      setFocusing((tick) => tick + 1);
    }
    return request(showing.current, state, "none", selected, false);
  }, "refresh");
  changes.current = refresh;
  const form = /* @__PURE__ */ __name((event, start, course = null) => {
    const pending = new Pending("theme_dimensions/calendar:form");
    openForm({
      context: props.edits?.context || 0,
      course: course ?? (props.edits?.course || 0),
      event,
      start
    }).catch(report).finally(() => pending.resolve());
  }, "form");
  const endDrag = /* @__PURE__ */ __name(() => {
    over.current?.removeAttribute("data-cal-over");
    over.current = null;
    moving.current = null;
    setDragging(false);
  }, "endDrag");
  const onDragStart = /* @__PURE__ */ __name((event) => {
    const element = popTarget(event.target);
    const key = element ? `${element.dataset.source}-${element.dataset.id}` : "";
    const entry = placed.find((one) => itemKey(one.item) === key) || null;
    const edit = entry ? editOf(edits, entry.item) : null;
    if (!entry || !edit || !edit.drag) {
      return;
    }
    moving.current = { item: entry.item, edit, from: zone.day(entry.item.timestart) };
    event.dataTransfer.effectAllowed = "move";
    event.dataTransfer.setData("text/plain", String(entry.item.id));
    setDragging(true);
  }, "onDragStart");
  const onDragOver = /* @__PURE__ */ __name((event) => {
    const cell = moving.current ? dropCell(event.target) : null;
    if (!moving.current || !cell) {
      return;
    }
    event.preventDefault();
    event.dataTransfer.dropEffect = "move";
    if (over.current !== cell) {
      over.current?.removeAttribute("data-cal-over");
      over.current = cell;
    }
    cell.setAttribute("data-cal-over", dropRefusal(moving.current.edit, cell.dataset.calDrop || "") ? "invalid" : "valid");
  }, "onDragOver");
  const onDrop = /* @__PURE__ */ __name((event) => {
    const move = moving.current;
    const cell = dropCell(event.target);
    endDrag();
    if (!move || !cell) {
      return;
    }
    event.preventDefault();
    const day = cell.dataset.calDrop || "";
    const refusal = dropRefusal(move.edit, day);
    if (refusal) {
      refuse(refusal === "min" ? move.edit.minerror : move.edit.maxerror).catch(report);
      return;
    }
    if (day === move.from) {
      return;
    }
    const pending = new Pending("theme_dimensions/calendar:move");
    moveStart(move.item.id, instantOf(day, MOVE_MINUTE, props.timezone)).then(() => refresh("updated")).catch(report).finally(() => pending.resolve());
  }, "onDrop");
  const movable = /* @__PURE__ */ __name((one) => editOf(edits, one)?.drag === true, "movable");
  if (!strings) {
    return null;
  }
  const look = {
    strings,
    zone,
    language,
    colour: state.colour,
    courses: new Map(shown.answer.courses.map((course) => [course.id, course])),
    categories: new Map(categoriesOf(shown).map((category) => [category.id, category])),
    home: props.urls.home,
    movable
  };
  const counts = Object.fromEntries(KEYS.map((key) => [key, 0]));
  const kindcounts = Object.fromEntries(KINDS.map((kind) => [kind, 0]));
  shown.answer.events.forEach((item) => {
    counts[item.key] = (counts[item.key] || 0) + 1;
    kindcounts[kindOf(item)] += 1;
  });
  const cities = [.../* @__PURE__ */ new Set([...props.options.city, ...shown.answer.courses.map((course) => course.city)])].filter((city) => city !== "").sort((a, b) => a.localeCompare(b, language));
  const week = shown.span.view === "week";
  const labels = spanLabels(shown.span, days, strings, language);
  const dots = phone ? phoneMarks(shown.answer, placed, days, state.colour) : null;
  const poppedentry = popped ? placed.find((entry) => itemKey(entry.item) === popped.key) || null : null;
  const poppededit = editedOf(edits, poppedentry);
  const grid = gridOf(shown.span, phone);
  const drawn = drawerOf(shown.span, openday, days, phone);
  const trailview = shown.span.view === "trail";
  const own = week ? days : days.filter((iso) => iso.startsWith(month));
  const step = /* @__PURE__ */ __name((offset) => {
    if (trailview && trailnav.current?.step(offset)) {
      return;
    }
    toDay(stepSpan(shown.span, parse(selected) ? selected : days[0], offset), false);
  }, "step");
  const toToday = /* @__PURE__ */ __name(() => {
    if (trailview && trailnav.current?.today()) {
      return;
    }
    if (grid === "guide" && shown.span.view === "guide" && shown.span.day === props.today && guidenav.current?.now()) {
      return;
    }
    toDay(props.today, false);
  }, "toToday");
  const { caption, brief } = captionOf(labels, shown.span.view, phone, trailrange, language);
  const createAt = creator(props.edits, (iso, hour) => form(null, createStart(iso, hour, props.now, zone, props.timezone)));
  const pressGround = /* @__PURE__ */ __name((iso, hour, clicks) => {
    if (clicks > 1) {
      return;
    }
    pressed.current = { iso, hour };
    openDay(iso);
  }, "pressGround");
  const createOnGround = creator(props.edits, (iso, hour) => {
    const at = pressed.current || { iso, hour };
    pressed.current = null;
    form(null, createStart(at.iso, at.hour, props.now, zone, props.timezone));
  });
  const clear = /* @__PURE__ */ __name(() => {
    root.current?.querySelector('[data-action="dim-cal-types"]')?.focus();
    change(cleared());
  }, "clear");
  const offeredfilters = { model: props.options.model, modality: props.options.modality, tree: props.tree };
  const chips = chipsOf(state, offeredfilters, strings);
  const allclear = clearsAll(state, offeredfilters, chips);
  const unchip = /* @__PURE__ */ __name((chip) => {
    const at = chips.findIndex((one) => one.id === chip.id);
    const next = chips[at + 1] ?? null;
    const box = root.current;
    window.requestAnimationFrame(() => {
      const target = next ? box?.querySelector(`[data-chip="${next.id}"] button`) : null;
      (target ?? box?.querySelector('[data-action="dim-cal-clear"]') ?? box?.querySelector('[data-action="dim-cal-category"]'))?.focus();
    });
    change(chip.off);
  }, "unchip");
  const active = /* @__PURE__ */ jsxDEV(
    ActiveFilters,
    {
      strings,
      chips,
      all: allclear,
      onRemove: unchip,
      onClear: clear
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
      lineNumber: 1197,
      columnNumber: 9
    }
  );
  const anyactive = Boolean(chips.length) || allclear;
  const drawGrid = /* @__PURE__ */ __name(() => {
    if (grid === "guide") {
      return /* @__PURE__ */ jsxDEV(
        GuideView,
        {
          look,
          iso: days[0],
          placed,
          today: props.today,
          now: props.now,
          captionid: CAPTION,
          nav: guide,
          control: guidenav,
          onGroup: (group) => changeGuide({ group }),
          onZoom: (next) => changeGuide({ zoom: next }),
          added: shown.answer.added,
          all: allloaded,
          onLoadAll: loadAll,
          onWidth,
          onRoomIntent: (one) => {
            roomOf(one);
          },
          holder: holderOf(props),
          lenses: shown.answer.lenses,
          liveAsk: (cmids) => askLive(cmids, {
            categoryid: latest.current.categoryid,
            recursive: latest.current.recursive
          }),
          onLive: setLive,
          scope: `${state.categoryid}|${state.recursive}`,
          filters: anyactive ? active : null,
          onClear: anyactive ? clear : void 0
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1215,
          columnNumber: 17
        }
      );
    }
    if (grid === "trail") {
      return /* @__PURE__ */ jsxDEV(
        TrailView,
        {
          look,
          month,
          answer: shown.trails,
          today: props.today,
          now: props.now,
          phone,
          captionid: CAPTION,
          chosen: chosenKey(filter),
          zoom,
          firstday,
          icons: iconsOf(props),
          covers: props.trails?.covers !== false,
          fetch: fetchTrails,
          nav: trailnav,
          scope: `${chosenKey(filter)}:${filter.mine}:${state.categoryid}:${state.recursive}`,
          onRange: setTrailRange,
          onMonth: settleTrail,
          onDrawn: setTrailsDrawn,
          onWidth
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1248,
          columnNumber: 17
        }
      );
    }
    if (grid === "day") {
      return /* @__PURE__ */ jsxDEV(
        DayView,
        {
          look,
          iso: days[0],
          placed,
          captionid: CAPTION,
          action: newEventButton(
            props.edits,
            strings.calendar_newevent,
            fill(strings.calendar_neweventon, say(days[0], LONG_DAY, language)),
            () => form(null, dayStart(days[0], props.now, zone, props.timezone)),
            true
          ),
          onCreate: atHourOf(createAt, days[0]),
          onWidth
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1273,
          columnNumber: 17
        }
      );
    }
    if (grid === "week") {
      return /* @__PURE__ */ jsxDEV(
        WeekGrid,
        {
          look,
          days,
          placed,
          today: props.today,
          now: props.now,
          selected: selectedIn(selected, shown.span, days, props.today),
          focusing,
          captionid: CAPTION,
          phone,
          onSelect: selectDay,
          onWeek: (iso) => toDay(iso, true),
          onOpen: openDay,
          onGround: pressGround,
          onCreate: createOnGround,
          onWidth,
          onHeight: setGridHeight
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1288,
          columnNumber: 17
        }
      );
    }
    return /* @__PURE__ */ jsxDEV(
      MonthGrid,
      {
        look,
        month,
        weeks,
        placed,
        today: props.today,
        selected: weeks.flat().includes(selected) ? selected : openingDay(month, props.today),
        focusing,
        captionid: CAPTION,
        dots,
        onSelect: selectDay,
        onMonth: (iso) => toDay(iso, true),
        onOpen: openDay,
        onGround: pressGround,
        onCreate: createOnGround,
        onWidth,
        onHeight: setGridHeight
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
        lineNumber: 1309,
        columnNumber: 13
      }
    );
  }, "drawGrid");
  const filterLine = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__filterline", "data-region": "dim-cal-filterline", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__toolbar dim-cal__filterrow", children: [
      /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary dim-cal__today", onClick: toToday, children: strings.calendar_today }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
        lineNumber: 1340,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          className: "btn btn-secondary dim-cal__step",
          "data-action": "dim-cal-prev",
          "aria-label": labels.previous,
          onClick: () => step(-1),
          children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-left", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1350,
            columnNumber: 21
          })
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1343,
          columnNumber: 17
        }
      ),
      /* @__PURE__ */ jsxDEV(
        "button",
        {
          type: "button",
          className: "btn btn-secondary dim-cal__step",
          "data-action": "dim-cal-next",
          "aria-label": labels.next,
          onClick: () => step(1),
          children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-chevron-right", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1359,
            columnNumber: 21
          })
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1352,
          columnNumber: 17
        }
      ),
      /* @__PURE__ */ jsxDEV(Caption, { caption, brief }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
        lineNumber: 1361,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__spacer" }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
        lineNumber: 1362,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV(
        CategoryPicker,
        {
          strings,
          tree: props.tree,
          categoryid: state.categoryid,
          recursive: state.recursive,
          onChange: change
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1363,
          columnNumber: 17
        }
      ),
      trailview ? null : /* @__PURE__ */ jsxDEV(Fragment, { children: [
        /* @__PURE__ */ jsxDEV(
          ChoiceFilter,
          {
            strings,
            name: strings.calendar_kinds,
            all: strings.calendar_kinds_all,
            hint: strings.calendar_kindshint,
            icon: "fa-shapes",
            region: "dim-cal-kinds",
            values: KINDS,
            label: (kind) => kindLabel(strings, kind),
            swatch: state.colour === "key" ? (kind) => `dim-cal-kind--${kind}` : void 0,
            off: state.kindsoff,
            counts: kindcounts,
            onChange: (kindsoff) => change({ kindsoff })
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1372,
            columnNumber: 25
          }
        ),
        /* @__PURE__ */ jsxDEV(
          EventTypes,
          {
            strings,
            keys: KEYS,
            off: state.off,
            colour: state.colour === "origin",
            counts,
            onChange: (off) => change({ off })
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1386,
            columnNumber: 25
          }
        ),
        /* @__PURE__ */ jsxDEV(
          MoreFilters,
          {
            strings,
            state,
            options: { model: props.options.model, modality: props.options.modality, city: cities },
            onChange: change
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1394,
            columnNumber: 25
          }
        )
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
        lineNumber: 1371,
        columnNumber: 21
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
      lineNumber: 1339,
      columnNumber: 13
    }),
    trailview ? /* @__PURE__ */ jsxDEV(
      TrailFilters,
      {
        strings,
        filter,
        answer: trailsdrawn,
        onChange: changeTrail,
        zoom,
        onZoom: changeZoom,
        phone,
        children: /* @__PURE__ */ jsxDEV(
          ClearFilters,
          {
            shown: trailFiltered(filter, state.categoryid),
            label: strings.calendar_clearall,
            onClear: clearTrails
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1413,
            columnNumber: 21
          }
        )
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
        lineNumber: 1404,
        columnNumber: 17
      }
    ) : null,
    !trailview && grid !== "guide" && anyactive ? /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__toolbar dim-cal__filterrow", "data-region": "dim-cal-filterrow2", children: active }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
      lineNumber: 1421,
      columnNumber: 17
    }) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
    lineNumber: 1338,
    columnNumber: 9
  }), "filterLine");
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      ref: root,
      className: `dim-cal__app${phone ? " dim-cal__app--phone" : ""}${dragging ? " dim-cal__app--moving" : ""}`,
      "data-region": "dim-cal-app",
      onClick: onPress,
      onKeyDown: onItemKey,
      onDragStart,
      onDragOver,
      onDrop,
      onDragEnd: endDrag,
      children: [
        /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__toolbar dim-cal__toolbar--head", children: [
          /* @__PURE__ */ jsxDEV("h1", { className: "dim-cal__title", children: strings.calendar_title }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1439,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__spacer" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1440,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV(
            ViewSwitch,
            {
              strings,
              view: shown.span.view,
              phone,
              onView: toView,
              trails: offered,
              guide: guideoffered
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
              lineNumber: 1441,
              columnNumber: 17
            }
          ),
          trailview ? null : newEventButton(
            props.edits,
            strings.calendar_newevent,
            strings.calendar_newevent,
            () => form(null, toolbarStart(own, props.today, props.now, zone, props.timezone))
          )
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1438,
          columnNumber: 13
        }),
        filterLine(),
        /* @__PURE__ */ jsxDEV(PointContext.Provider, { value: pointstore, children: /* @__PURE__ */ jsxDEV(
          "div",
          {
            className: `dim-cal__body${drawn !== null && !phone ? " dim-cal__body--drawer" : ""}`,
            "data-region": "dim-cal-body",
            "aria-busy": busy,
            style: frameStyle(gridheight),
            children: [
              drawGrid(),
              drawn !== null ? /* @__PURE__ */ jsxDEV(
                DayDrawer,
                {
                  look,
                  iso: drawn,
                  gridheight,
                  placed,
                  variant: phone ? "sheet" : "drawer",
                  focusing: dayfocus,
                  action: newEventButton(
                    props.edits,
                    strings.calendar_newevent,
                    fill(strings.calendar_neweventon, say(drawn, LONG_DAY, language)),
                    () => form(null, dayStart(drawn, props.now, zone, props.timezone)),
                    true
                  ),
                  onCreate: atHourOf(createAt, drawn),
                  onClose: closeDay
                },
                void 0,
                false,
                {
                  fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
                  lineNumber: 1462,
                  columnNumber: 25
                }
              ) : null
            ]
          },
          void 0,
          true,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1454,
            columnNumber: 17
          }
        ) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1453,
          columnNumber: 13
        }),
        shown.answer.truncated ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__status", children: strings.calendar_truncated }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
          lineNumber: 1478,
          columnNumber: 39
        }) : null,
        popped && poppedentry ? /* @__PURE__ */ jsxDEV(
          EventPopover,
          {
            look,
            entry: poppedentry,
            overlaps: overlapsOf(poppedentry, placed, zone),
            clashes: guideClashes(grid, poppedentry.item, shown.answer, strings),
            opener: popped.opener,
            sheet: phone,
            modalities: props.options.modality,
            models: props.options.model,
            describe: description,
            room: roomReader(grid),
            live: liveLineOf(grid, days[0] === props.today, poppedentry.item, live, strings, zone),
            plain: "",
            actions: poppededit ? /* @__PURE__ */ jsxDEV(
              EditActions,
              {
                item: poppededit.item,
                edit: poppededit.edit,
                strings,
                onEdit: () => form(poppededit.item.id, null, poppededit.item.courseid),
                onFailure: report
              },
              itemKey(poppededit.item),
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
                lineNumber: 1494,
                columnNumber: 25
              }
            ) : null,
            onClose: closePopover
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
            lineNumber: 1480,
            columnNumber: 17
          }
        ) : null
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/Calendar.tsx",
      lineNumber: 1427,
      columnNumber: 9
    }
  );
}, "Calendar");
var Calendar_default = Calendar;
export {
  QUIET,
  creator,
  Calendar_default as default,
  openingDay,
  propsSpan
};
//# sourceMappingURL=Calendar.dev.js.map
