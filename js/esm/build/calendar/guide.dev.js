var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The Guide view, pure: one day as rows against a time axis (docs/calendar/channels/STUDY.md, section 12).
 *
 * - The axis is the whole day in units of a quarter of an hour ({@see UNIT}, {@see UNITS}); every position is in
 *   minutes of the day in the viewer's timezone (days.ts zone().minutes()), clipped to the day.
 * - A row is a course, or for events without one the site, a category ("Category: name") or the viewer's own ("Mine");
 *   grouped by category, a category's own events are its section's row and its courses' rows follow, the site's and
 *   the viewer's in a last section ({@see sectionsOf()}).
 * - An item with a duration is a bar; one with none is a point (the Trilhas view's diamond); one covering the whole day
 *   is a band at the top of its row; an event course covering the whole day is the quiet ground behind its row. Bars
 *   and points stack into lanes, greedily, the longest first on a tie ({@see lanesOf()}).
 * - The states are the clock's alone ({@see momentOf()}): ended, now (with its progress), later ("in 12 min" within
 *   the hour); nothing says live.
 * - A room (a BigBlueButton or Jitsi opening with no known end, {@see isRoom()}) is a round mark in a lane of its own at
 *   the top of its row; it is open from its opening on ({@see roomMomentOf()}). Its marks never overlap, and a mark
 *   whose opening has scrolled out of view stands after the names, stacked in opening order ({@see roomMarks()}).
 * - A quiz whose opening and closing are both on the day draws its opening as a bar to its closing
 *   ({@see quizWindows()}); the closing stays a point.
 * - The zoom is the hours the scroller's width shows; a unit's width in pixels is the frame's, and the scroller is
 *   handed it as a trails.ts Scale ({@see scaleOf()}). The grouping and the zoom are navigation, in the address and
 *   never in the saved state (local\calendar\page::PARAM_GROUP, PARAM_ZOOM).
 *
 * @module     theme_dimensions/calendar/guide
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { KEYS } from "./model";
import { itemKey } from "./overlap";
import { fill } from "./strings";
import { TRACK } from "./trails";
const GROUP_PARAM = "group";
const GUIDE_ZOOM_PARAM = "zoom";
const LENS_GROUPINGS = ["host", "room"];
const GUIDE_ZOOMS = ["3h", "5h", "24h"];
const HOURS = { "3h": 3, "5h": 5, "24h": 24 };
const GUIDE_ALL = 1e3;
const UNIT = 15;
const DAY_MINUTES = 1440;
const UNITS = DAY_MINUTES / UNIT;
const LABEL_PX = 300;
const BORDERS_PX = 2;
const DEFAULT_FRAME = 1200;
const LEAST_UNIT_PX = 4;
const LABEL_CHAR_PX = 7.5;
const LABEL_PAD_PX = 16;
const LABEL_STEPS = [2, 4, 8, 12, 24];
const POINT_PX = 22;
const ROOM_PX = 22;
const ROOM_GAP = 4;
const ROOM_INSET = 40;
const INTENT_DELAY = 180;
const ROOMS = { bigbluebuttonbn: "meeting_start", jitsi: "open" };
const TITLED_PX = 40;
const SOON = 3600;
const MORNING = 32;
const NOW_INSET = 2;
const STEP_UNITS = 2;
const outside = /* @__PURE__ */ __name((stops, first, last) => {
  const start = first * UNIT;
  const end = (last + 1) * UNIT;
  let before = 0;
  let after = 0;
  let back = null;
  let ahead = null;
  stops.forEach((slot) => {
    if (slot.kind === "band") {
      return;
    }
    const ends = slot.kind === "bar" ? slot.to : slot.from + 1;
    if (slot.kind !== "room" && ends <= start) {
      before++;
      back = back === null ? slot.from : Math.max(back, slot.from);
    } else if (slot.from >= end) {
      after++;
      ahead = ahead === null ? slot.from : Math.min(ahead, slot.from);
    }
  });
  const unitOf = /* @__PURE__ */ __name((minute) => minute === null ? null : Math.max(0, Math.floor(minute / UNIT) - NOW_INSET), "unitOf");
  return { before, after, back: unitOf(back), ahead: unitOf(ahead) };
}, "outside");
const guideOf = /* @__PURE__ */ __name((props) => ({
  offered: props?.offered === true,
  nav: {
    group: groupingOf(props?.group, defaultGrouping(props?.holder === true), props?.holder === true),
    zoom: guideZoomOf(props?.zoom)
  }
}), "guideOf");
const addedNote = /* @__PURE__ */ __name((added, all, strings, language, today = false) => {
  if (!added || !added.cut) {
    return null;
  }
  const number = new Intl.NumberFormat(language);
  return {
    text: fill(
      today ? strings.calendar_guideshowingtoday : strings.calendar_guideshowing,
      { shown: number.format(added.shown), total: number.format(added.total) }
    ),
    more: !all && added.total <= GUIDE_ALL
  };
}, "addedNote");
const defaultGrouping = /* @__PURE__ */ __name((holder) => holder ? "category" : "course", "defaultGrouping");
const groupingOf = /* @__PURE__ */ __name((value, fallback = "course", holder = false) => {
  if (value === "category" || value === "course") {
    return value;
  }
  return holder && (value === "host" || value === "room") ? value : fallback;
}, "groupingOf");
const drawnGrouping = /* @__PURE__ */ __name((group, lenses, fallback) => LENS_GROUPINGS.includes(group) && !lenses ? fallback : group, "drawnGrouping");
const guideZoomOf = /* @__PURE__ */ __name((value) => value === "3h" || value === "24h" ? value : "5h", "guideZoomOf");
const readGuide = /* @__PURE__ */ __name((href, fallback = "course", holder = false) => {
  const params = new URL(href, window.location.href).searchParams;
  return { group: groupingOf(params.get(GROUP_PARAM), fallback, holder), zoom: guideZoomOf(params.get(GUIDE_ZOOM_PARAM)) };
}, "readGuide");
const withGuide = /* @__PURE__ */ __name((href, nav, fallback = "course") => {
  const url = new URL(href, window.location.href);
  url.searchParams.delete(GROUP_PARAM);
  url.searchParams.delete(GUIDE_ZOOM_PARAM);
  if (nav.group !== fallback) {
    url.searchParams.set(GROUP_PARAM, nav.group);
  }
  if (nav.zoom !== "5h") {
    url.searchParams.set(GUIDE_ZOOM_PARAM, nav.zoom);
  }
  return url.toString();
}, "withGuide");
const unitPx = /* @__PURE__ */ __name((width, zoom) => Math.max(LEAST_UNIT_PX, (width - BORDERS_PX - LABEL_PX) / (HOURS[zoom] * 60 / UNIT)), "unitPx");
const scaleOf = /* @__PURE__ */ __name((unit) => TRACK.label * unit / LABEL_PX, "scaleOf");
const isRoom = /* @__PURE__ */ __name((item) => item.source === "core" && item.timeduration <= 0 && Object.prototype.hasOwnProperty.call(ROOMS, item.modulename) && ROOMS[item.modulename] === item.eventtype, "isRoom");
const cmidOf = /* @__PURE__ */ __name((item) => {
  try {
    const url = new URL(item.url, window.location.href);
    if (!url.pathname.endsWith(`/mod/${item.modulename}/view.php`)) {
      return 0;
    }
    const id = Number(url.searchParams.get("id"));
    return Number.isInteger(id) && id > 0 ? id : 0;
  } catch {
    return 0;
  }
}, "cmidOf");
const roomMarks = /* @__PURE__ */ __name((times, scroll, names, end, size = ROOM_PX, gap = ROOM_GAP, inset = 0) => {
  const edge = Math.max(0, scroll) + names;
  const order = times.map((time, index) => ({ time, index })).sort((a, b) => a.time - b.time || a.index - b.index);
  const marks = times.map(() => ({ x: 0, stuck: false }));
  let after = -Infinity;
  order.forEach(({ time, index }) => {
    const natural = names + Math.min(Math.max(0, end - size), Math.max(0, time - size / 2));
    const stuck = natural < edge;
    const x = Math.max(stuck ? edge + inset : natural, after + gap);
    marks[index] = { x, stuck };
    after = x + size;
  });
  let limit = names + Math.max(0, end - size);
  [...order].reverse().forEach(({ index }) => {
    marks[index] = { ...marks[index], x: Math.min(marks[index].x, limit) };
    limit = marks[index].x - gap - size;
  });
  return marks;
}, "roomMarks");
const quizWindows = /* @__PURE__ */ __name((placed, iso, zone) => {
  const ofDay = /* @__PURE__ */ __name((type) => placed.map((entry) => entry.item).filter((item) => item.source === "core" && item.modulename === "quiz" && item.eventtype === type && item.timeduration <= 0 && zone.day(item.timestart) === iso), "ofDay");
  const closes = ofDay("close");
  const windows = /* @__PURE__ */ new Map();
  ofDay("open").forEach((open) => {
    const close = closes.find((one) => one.instance === open.instance && one.courseid === open.courseid && one.groupid === open.groupid && one.timestart > open.timestart);
    if (close) {
      windows.set(itemKey(open), close.timestart - open.timestart);
    }
  });
  return windows;
}, "quizWindows");
const boxOf = /* @__PURE__ */ __name((slot, unit) => {
  if (slot.kind === "point" || slot.kind === "room") {
    const length2 = Math.min(UNITS, Math.max(1, POINT_PX / unit));
    const at = slot.from / UNIT - POINT_PX / 2 / unit;
    return { at: Math.min(UNITS - length2, Math.max(0, at)), length: length2 };
  }
  const length = Math.min(UNITS, Math.max(1, (slot.to - slot.from) / UNIT));
  return { at: Math.min(UNITS - length, slot.from / UNIT), length };
}, "boxOf");
const clocks = /* @__PURE__ */ new Map();
const clockFormat = /* @__PURE__ */ __name((language, hour) => {
  const key = `${language ?? ""}|${hour ? "h" : "hm"}`;
  let format = clocks.get(key);
  if (!format) {
    format = new Intl.DateTimeFormat(language, hour ? { hour: "numeric", timeZone: "UTC" } : { hour: "2-digit", minute: "2-digit", timeZone: "UTC" });
    clocks.set(key, format);
  }
  return format;
}, "clockFormat");
const hasDayPeriod = /* @__PURE__ */ __name((language) => clockFormat(language, false).formatToParts(/* @__PURE__ */ new Date(0)).some((part) => part.type === "dayPeriod"), "hasDayPeriod");
const clockLabel = /* @__PURE__ */ __name((minutes, language, short = false) => {
  const wall = Math.max(0, Math.floor(minutes));
  return clockFormat(language, short && wall % 60 === 0 && hasDayPeriod(language)).format(new Date(Date.UTC(2e3, 0, 1, Math.floor(wall / 60), wall % 60)));
}, "clockLabel");
const widths = /* @__PURE__ */ new Map();
const labelWidth = /* @__PURE__ */ __name((language, short) => {
  const key = `${language ?? ""}|${short ? "s" : "f"}`;
  let width = widths.get(key);
  if (width === void 0) {
    const every = short ? 60 : 30;
    const longest = Array.from({ length: DAY_MINUTES / every }, (unused, index) => clockLabel(index * every, language, short)).reduce((most, one) => Math.max(most, one.length), 0);
    width = longest * LABEL_CHAR_PX + LABEL_PAD_PX;
    widths.set(key, width);
  }
  return width;
}, "labelWidth");
const labelStep = /* @__PURE__ */ __name((unit, language) => LABEL_STEPS.find((step) => step * unit >= labelWidth(language, step % 4 === 0)) ?? 24, "labelStep");
const axisLabel = /* @__PURE__ */ __name((index, language, short = false) => clockLabel(index * UNIT, language, short), "axisLabel");
const minutesIn = /* @__PURE__ */ __name((entry, iso, zone) => {
  if (entry.last < iso || entry.first > iso) {
    return null;
  }
  const item = entry.item;
  const from = entry.first < iso ? 0 : zone.minutes(item.timestart);
  if (item.timeduration <= 0) {
    return { from, to: from };
  }
  const end = item.timestart + item.timeduration;
  const to = entry.last > iso || zone.day(end) !== iso ? DAY_MINUTES : zone.minutes(end);
  return { from, to: Math.max(from, to) };
}, "minutesIn");
const momentOf = /* @__PURE__ */ __name((item, now) => {
  const end = item.timestart + Math.max(0, item.timeduration);
  if (item.timeduration > 0 && item.timestart <= now && now < end) {
    return { state: "now", progress: (now - item.timestart) / item.timeduration, soon: null };
  }
  if (end <= now) {
    return { state: "ended", progress: 1, soon: null };
  }
  const ahead = item.timestart - now;
  return { state: "later", progress: 0, soon: ahead <= SOON ? Math.max(1, Math.ceil(ahead / 60)) : null };
}, "momentOf");
const roomMomentOf = /* @__PURE__ */ __name((item, now) => {
  if (item.timestart <= now) {
    return { state: "now", progress: 0, soon: null };
  }
  return momentOf(item, now);
}, "roomMomentOf");
const slotMomentOf = /* @__PURE__ */ __name((slot, now) => slot.kind === "room" ? roomMomentOf(slot.entry.item, now) : momentOf(slot.entry.item, now), "slotMomentOf");
const momentLabel = /* @__PURE__ */ __name((moment, strings) => {
  if (moment.state === "ended") {
    return strings.calendar_guideended;
  }
  if (moment.state === "now") {
    return strings.calendar_guidenowon;
  }
  return moment.soon !== null ? fill(strings.calendar_guidein, moment.soon) : strings.calendar_guidescheduled;
}, "momentLabel");
const rowOf = /* @__PURE__ */ __name((item, courses) => {
  if (item.key === "site") {
    return { id: "site", kind: "site", ref: 0 };
  }
  if (item.key === "category") {
    return { id: `category:${item.categoryid}`, kind: "category", ref: item.categoryid };
  }
  if (item.courseid > 0 && courses.has(item.courseid)) {
    return { id: `course:${item.courseid}`, kind: "course", ref: item.courseid };
  }
  return { id: "mine", kind: "mine", ref: 0 };
}, "rowOf");
const lanesOf = /* @__PURE__ */ __name((slots, unit = 0) => {
  const reach = unit > 0 ? Math.max(UNIT, POINT_PX / unit * UNIT) / 2 : 0;
  const start = /* @__PURE__ */ __name((slot) => slot.kind === "point" ? slot.from - reach : slot.from, "start");
  const end = /* @__PURE__ */ __name((slot) => slot.kind === "point" ? slot.from + Math.max(UNIT, reach) : Math.max(slot.to, slot.from + UNIT), "end");
  const ends = [];
  const sorted = [...slots].sort((a, b) => start(a) - start(b) || b.to - b.from - (a.to - a.from) || itemKey(a.entry.item).localeCompare(itemKey(b.entry.item)));
  const laid = sorted.map((slot) => {
    let lane = ends.findIndex((one) => one <= start(slot));
    if (lane < 0) {
      lane = ends.length;
      ends.push(-Infinity);
    }
    ends[lane] = end(slot);
    return { ...slot, lane };
  });
  return { slots: laid, lanes: Math.max(1, ends.length) };
}, "lanesOf");
const rankOf = /* @__PURE__ */ __name((row, now) => {
  if (row.slots.some((slot) => slotMomentOf(slot, now).state === "now")) {
    return [0, 0];
  }
  const later = row.slots.filter((slot) => slotMomentOf(slot, now).state === "later").map((slot) => slot.entry.item.timestart);
  if (later.length) {
    return [1, Math.min(...later)];
  }
  const starts = [...row.slots, ...row.bands].map((slot) => slot.entry.item.timestart);
  return [2, starts.length ? Math.min(...starts) : Number.MAX_SAFE_INTEGER];
}, "rankOf");
const ordered = /* @__PURE__ */ __name((rows, now, language) => [...rows].sort((a, b) => {
  const ra = rankOf(a, now);
  const rb = rankOf(b, now);
  return ra[0] - rb[0] || ra[1] - rb[1] || a.name.localeCompare(b.name, language);
}), "ordered");
const lensIndex = /* @__PURE__ */ __name((lenses) => lenses ? {
  items: new Map(lenses.items.map((one) => [one.id, one])),
  hosts: new Map(lenses.hosts.map((one) => [one.id, one])),
  rooms: new Map(lenses.rooms.map((one) => [one.key, one]))
} : null, "lensIndex");
const conflictsOf = /* @__PURE__ */ __name((item, index) => index && item.source === "core" ? index.items.get(item.id)?.conflicts ?? [] : [], "conflictsOf");
const countedHosts = /* @__PURE__ */ __name((lens) => lens.named || lens.hosts.length === 1 ? lens.hosts : [], "countedHosts");
const clashesOf = /* @__PURE__ */ __name((item, lenses, events, strings) => {
  const index = lensIndex(lenses);
  const lens = index && item.source === "core" ? index.items.get(item.id) : void 0;
  if (!index || !lens || !lens.conflicts.length) {
    return [];
  }
  const others = new Set(lens.conflicts);
  return events.filter((one) => one.source === "core" && others.has(one.id)).map((one) => {
    const other = index.items.get(one.id);
    const room = other ? lens.rooms.find((key) => other.rooms.includes(key)) : void 0;
    if (room !== void 0) {
      return fill(strings.calendar_guideclashroom, { name: one.name, room: index.rooms.get(room)?.label ?? "" });
    }
    const theirs = other ? countedHosts(other) : [];
    const host = countedHosts(lens).find((id) => theirs.includes(id));
    return fill(strings.calendar_guideclashhost, {
      name: one.name,
      host: host === void 0 ? "" : index.hosts.get(host)?.name ?? ""
    });
  });
}, "clashesOf");
const placesOf = /* @__PURE__ */ __name((item, input, index) => {
  const lens = index && item.source === "core" ? index.items.get(item.id) : void 0;
  if (index && input.grouping === "host") {
    const hosts = (lens?.hosts ?? []).filter((id) => index.hosts.has(id));
    if (!hosts.length) {
      return [{ id: "nohost", kind: "nohost", ref: 0, name: input.strings.calendar_guidenohost }];
    }
    return hosts.map((id) => ({
      id: `host:${id}`,
      kind: "host",
      ref: id,
      name: index.hosts.get(id)?.name ?? "",
      shared: hosts.length - 1
    }));
  }
  if (index && input.grouping === "room") {
    const rooms = (lens?.rooms ?? []).filter((key) => index.rooms.has(key));
    if (rooms.length) {
      return rooms.map((key) => {
        const room = index.rooms.get(key);
        return { id: `room:${key}`, kind: "room", ref: 0, name: room.label, room: room.kind };
      });
    }
  }
  return [rowOf(item, input.courses)];
}, "placesOf");
const nameOf = /* @__PURE__ */ __name((kind, ref, input) => {
  switch (kind) {
    case "course":
      return input.courses.get(ref)?.fullname ?? "";
    case "category":
      return fill(input.strings.calendar_guidecategory, input.categories.get(ref)?.name ?? "");
    case "site":
      return input.strings.calendar_guidesite;
    default:
      return input.strings.calendar_guidemine;
  }
}, "nameOf");
const rowsOf = /* @__PURE__ */ __name((input) => {
  const rows = /* @__PURE__ */ new Map();
  const windows = quizWindows(input.placed, input.iso, input.zone);
  const index = lensIndex(input.lenses);
  input.placed.forEach((given) => {
    const toclose = windows.get(itemKey(given.item));
    const entry = toclose === void 0 ? given : { ...given, item: { ...given.item, timeduration: toclose } };
    const span = minutesIn(entry, input.iso, input.zone);
    if (span === null) {
      return;
    }
    const whole = entry.item.timeduration > 0 && span.from === 0 && span.to === DAY_MINUTES;
    placesOf(entry.item, input, index).forEach((at) => {
      const row = rows.get(at.id) || { kind: at.kind, ref: at.ref, name: at.name, room: at.room, timed: [], rooms: [], bands: [], ground: null };
      rows.set(at.id, row);
      const slot = {
        entry,
        from: span.from,
        to: span.to,
        kind: entry.item.timeduration <= 0 ? "point" : "bar",
        lane: 0,
        ...at.shared ? { shared: at.shared } : {}
      };
      if (isRoom(entry.item)) {
        row.rooms.push({ ...slot, kind: "room" });
      } else if (whole && entry.item.source === "course" && row.ground === null) {
        row.ground = { ...slot, kind: "band" };
      } else if (whole) {
        row.bands.push({ ...slot, kind: "band", lane: row.bands.length });
      } else {
        row.timed.push(slot);
      }
    });
  });
  return [...rows.entries()].map(([id, row]) => {
    const laid = lanesOf(row.timed, input.unit ?? 0);
    const shift = row.rooms.length ? 1 : 0;
    const timed = row.timed.length ? laid.slots.map((slot) => ({ ...slot, lane: slot.lane + shift })) : [];
    const items = [...row.rooms, ...row.timed, ...row.bands, ...row.ground ? [row.ground] : []].map((slot) => slot.entry.item);
    const clashing = index ? items.filter((item) => conflictsOf(item, index).length > 0).length : 0;
    return {
      id,
      kind: row.kind,
      name: row.name ?? nameOf(row.kind, row.ref, input),
      slots: [...row.rooms, ...timed],
      bands: row.bands,
      ground: row.ground,
      lanes: row.timed.length ? laid.lanes + shift : Math.max(1, shift),
      keys: KEYS.filter((key) => items.some((item) => item.key === key)),
      count: items.length,
      ...clashing > 0 ? { conflicts: clashing } : {},
      ...row.room ? { room: row.room } : {}
    };
  });
}, "rowsOf");
const sectionsOf = /* @__PURE__ */ __name((rows, grouping, input) => {
  if (grouping === "course") {
    return rows.length ? [{ id: "", name: "", head: null, rows: ordered(rows, input.now, input.language) }] : [];
  }
  if (grouping === "host") {
    const hosts = ordered(rows.filter((row) => row.kind === "host"), input.now, input.language);
    const nohost = rows.filter((row) => row.kind !== "host");
    return rows.length ? [{ id: "", name: "", head: null, rows: [...hosts, ...nohost] }] : [];
  }
  if (grouping === "room") {
    const sections2 = [];
    const taken = rows.filter((row) => row.kind === "room");
    const free = rows.filter((row) => row.kind !== "room");
    if (taken.length) {
      sections2.push({ id: "", name: "", head: null, rows: ordered(taken, input.now, input.language) });
    }
    if (free.length) {
      sections2.push({
        id: "noroom",
        name: input.strings.calendar_guidenoroom,
        head: null,
        rows: ordered(free, input.now, input.language),
        foldable: true,
        folded: true
      });
    }
    return sections2;
  }
  const byCategory = /* @__PURE__ */ new Map();
  const rest = [];
  const sectionOf = /* @__PURE__ */ __name((id) => {
    const section = byCategory.get(id) || { head: null, rows: [] };
    byCategory.set(id, section);
    return section;
  }, "sectionOf");
  rows.forEach((row) => {
    if (row.kind === "category") {
      sectionOf(Number(row.id.slice("category:".length))).head = row;
    } else if (row.kind === "course") {
      const course = input.courses.get(Number(row.id.slice("course:".length)));
      sectionOf(course?.categoryid ?? 0).rows.push(row);
    } else {
      rest.push(row);
    }
  });
  const sections = [...byCategory.entries()].map(([id, section]) => ({
    id: `category:${id}`,
    name: input.categories.get(id)?.name ?? "",
    head: section.head,
    rows: ordered(section.rows, input.now, input.language),
    foldable: true
  }));
  const first = /* @__PURE__ */ __name((section) => ordered(
    [...section.head ? [section.head] : [], ...section.rows],
    input.now,
    input.language
  )[0], "first");
  sections.sort((a, b) => {
    const ra = rankOf(first(a), input.now);
    const rb = rankOf(first(b), input.now);
    return ra[0] - rb[0] || ra[1] - rb[1] || a.name.localeCompare(b.name, input.language);
  });
  if (rest.length) {
    sections.push({
      id: "rest",
      name: input.strings.calendar_guidesiteandmine,
      head: null,
      rows: ordered(rest, input.now, input.language),
      foldable: true
    });
  }
  return sections;
}, "sectionsOf");
const openingUnit = /* @__PURE__ */ __name((iso, today, now, zone, rows) => {
  if (iso === today && zone.day(now) === iso) {
    return Math.max(0, Math.floor(zone.minutes(now) / UNIT) - NOW_INSET);
  }
  const starts = rows.flatMap((row) => row.slots.map((slot) => slot.from));
  if (!starts.length) {
    return MORNING;
  }
  return Math.max(0, Math.floor(Math.min(...starts) / UNIT) - NOW_INSET);
}, "openingUnit");
const nowMinutes = /* @__PURE__ */ __name((iso, now, zone) => zone.day(now) === iso ? zone.minutes(now) : null, "nowMinutes");
const moveInGuide = /* @__PURE__ */ __name((key, at, stops) => {
  const items = stops[at.row] || [];
  switch (key) {
    case "ArrowLeft":
      return at.index > 0 ? { row: at.row, index: at.index - 1 } : null;
    case "ArrowRight":
      return at.index + 1 < items.length ? { row: at.row, index: at.index + 1 } : null;
    case "Home":
      return items.length ? { row: at.row, index: 0 } : null;
    case "End":
      return items.length ? { row: at.row, index: items.length - 1 } : null;
    case "ArrowUp":
    case "ArrowDown": {
      const step = key === "ArrowUp" ? -1 : 1;
      let row = at.row + step;
      while (row >= 0 && row < stops.length && stops[row].length === 0) {
        row += step;
      }
      if (row < 0 || row >= stops.length) {
        return null;
      }
      const minutes = items[at.index] ?? 0;
      let best = 0;
      stops[row].forEach((stop, index) => {
        if (Math.abs(stop - minutes) < Math.abs(stops[row][best] - minutes)) {
          best = index;
        }
      });
      return { row, index: best };
    }
    default:
      return null;
  }
}, "moveInGuide");
export {
  BORDERS_PX,
  DAY_MINUTES,
  DEFAULT_FRAME,
  GROUP_PARAM,
  GUIDE_ALL,
  GUIDE_ZOOMS,
  GUIDE_ZOOM_PARAM,
  HOURS,
  INTENT_DELAY,
  LABEL_CHAR_PX,
  LABEL_PAD_PX,
  LABEL_PX,
  LABEL_STEPS,
  LEAST_UNIT_PX,
  LENS_GROUPINGS,
  MORNING,
  NOW_INSET,
  POINT_PX,
  ROOMS,
  ROOM_GAP,
  ROOM_INSET,
  ROOM_PX,
  SOON,
  STEP_UNITS,
  TITLED_PX,
  UNIT,
  UNITS,
  addedNote,
  axisLabel,
  boxOf,
  clashesOf,
  clockLabel,
  cmidOf,
  conflictsOf,
  defaultGrouping,
  drawnGrouping,
  groupingOf,
  guideOf,
  guideZoomOf,
  hasDayPeriod,
  isRoom,
  labelStep,
  labelWidth,
  lanesOf,
  lensIndex,
  minutesIn,
  momentLabel,
  momentOf,
  moveInGuide,
  nowMinutes,
  openingUnit,
  ordered,
  outside,
  quizWindows,
  rankOf,
  readGuide,
  roomMarks,
  roomMomentOf,
  rowOf,
  rowsOf,
  scaleOf,
  sectionsOf,
  slotMomentOf,
  unitPx,
  withGuide
};
//# sourceMappingURL=guide.dev.js.map
