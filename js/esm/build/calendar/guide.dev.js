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
const GUIDE_ZOOMS = ["3h", "5h", "24h"];
const HOURS = { "3h": 3, "5h": 5, "24h": 24 };
const UNIT = 15;
const DAY_MINUTES = 1440;
const UNITS = DAY_MINUTES / UNIT;
const LABEL_PX = 300;
const BORDERS_PX = 2;
const DEFAULT_FRAME = 1200;
const LEAST_UNIT_PX = 4;
const LABEL_ROOM_PX = 48;
const POINT_PX = 22;
const TITLED_PX = 40;
const SOON = 3600;
const MORNING = 32;
const NOW_INSET = 2;
const STEP_UNITS = 2;
const guideOf = /* @__PURE__ */ __name((props) => ({
  offered: props?.offered === true,
  nav: { group: groupingOf(props?.group), zoom: guideZoomOf(props?.zoom) }
}), "guideOf");
const groupingOf = /* @__PURE__ */ __name((value) => value === "category" ? "category" : "course", "groupingOf");
const guideZoomOf = /* @__PURE__ */ __name((value) => value === "3h" || value === "24h" ? value : "5h", "guideZoomOf");
const readGuide = /* @__PURE__ */ __name((href) => {
  const params = new URL(href, window.location.href).searchParams;
  return { group: groupingOf(params.get(GROUP_PARAM)), zoom: guideZoomOf(params.get(GUIDE_ZOOM_PARAM)) };
}, "readGuide");
const withGuide = /* @__PURE__ */ __name((href, nav) => {
  const url = new URL(href, window.location.href);
  url.searchParams.delete(GROUP_PARAM);
  url.searchParams.delete(GUIDE_ZOOM_PARAM);
  if (nav.group === "category") {
    url.searchParams.set(GROUP_PARAM, nav.group);
  }
  if (nav.zoom !== "5h") {
    url.searchParams.set(GUIDE_ZOOM_PARAM, nav.zoom);
  }
  return url.toString();
}, "withGuide");
const unitPx = /* @__PURE__ */ __name((width, zoom) => Math.max(LEAST_UNIT_PX, (width - BORDERS_PX - LABEL_PX) / (HOURS[zoom] * 60 / UNIT)), "unitPx");
const scaleOf = /* @__PURE__ */ __name((unit) => TRACK.label * unit / LABEL_PX, "scaleOf");
const boxOf = /* @__PURE__ */ __name((slot, unit) => {
  if (slot.kind === "point") {
    const length2 = Math.min(UNITS, Math.max(1, POINT_PX / unit));
    const at = slot.from / UNIT - POINT_PX / 2 / unit;
    return { at: Math.min(UNITS - length2, Math.max(0, at)), length: length2 };
  }
  const length = Math.min(UNITS, Math.max(1, (slot.to - slot.from) / UNIT));
  return { at: Math.min(UNITS - length, slot.from / UNIT), length };
}, "boxOf");
const labelStep = /* @__PURE__ */ __name((unit) => [2, 4, 8, 12, 24].find((step) => step * unit >= LABEL_ROOM_PX) ?? 24, "labelStep");
const axisLabel = /* @__PURE__ */ __name((index, language) => {
  const minutes = index * UNIT;
  return new Intl.DateTimeFormat(language, { hour: "2-digit", minute: "2-digit", timeZone: "UTC" }).format(new Date(Date.UTC(2e3, 0, 1, Math.floor(minutes / 60), minutes % 60)));
}, "axisLabel");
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
const lanesOf = /* @__PURE__ */ __name((slots) => {
  const ends = [];
  const sorted = [...slots].sort((a, b) => a.from - b.from || b.to - b.from - (a.to - a.from) || itemKey(a.entry.item).localeCompare(itemKey(b.entry.item)));
  const laid = sorted.map((slot) => {
    let lane = ends.findIndex((end) => end <= slot.from);
    if (lane < 0) {
      lane = ends.length;
      ends.push(0);
    }
    ends[lane] = Math.max(slot.to, slot.from + UNIT);
    return { ...slot, lane };
  });
  return { slots: laid, lanes: Math.max(1, ends.length) };
}, "lanesOf");
const rankOf = /* @__PURE__ */ __name((row, now) => {
  const items = row.slots.map((slot) => slot.entry.item);
  if (items.some((item) => momentOf(item, now).state === "now")) {
    return [0, 0];
  }
  const later = items.filter((item) => momentOf(item, now).state === "later").map((item) => item.timestart);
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
  input.placed.forEach((entry) => {
    const span = minutesIn(entry, input.iso, input.zone);
    if (span === null) {
      return;
    }
    const at = rowOf(entry.item, input.courses);
    const row = rows.get(at.id) || { kind: at.kind, ref: at.ref, timed: [], bands: [], ground: null };
    rows.set(at.id, row);
    const whole = entry.item.timeduration > 0 && span.from === 0 && span.to === DAY_MINUTES;
    const slot = {
      entry,
      from: span.from,
      to: span.to,
      kind: entry.item.timeduration <= 0 ? "point" : "bar",
      lane: 0
    };
    if (whole && entry.item.source === "course" && row.ground === null) {
      row.ground = { ...slot, kind: "band" };
    } else if (whole) {
      row.bands.push({ ...slot, kind: "band", lane: row.bands.length });
    } else {
      row.timed.push(slot);
    }
  });
  return [...rows.entries()].map(([id, row]) => {
    const laid = lanesOf(row.timed);
    const items = [...row.timed, ...row.bands, ...row.ground ? [row.ground] : []].map((slot) => slot.entry.item);
    return {
      id,
      kind: row.kind,
      name: nameOf(row.kind, row.ref, input),
      slots: laid.slots,
      bands: row.bands,
      ground: row.ground,
      lanes: laid.lanes,
      keys: KEYS.filter((key) => items.some((item) => item.key === key)),
      count: items.length
    };
  });
}, "rowsOf");
const sectionsOf = /* @__PURE__ */ __name((rows, grouping, input) => {
  if (grouping === "course") {
    return rows.length ? [{ id: "", name: "", head: null, rows: ordered(rows, input.now, input.language) }] : [];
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
    rows: ordered(section.rows, input.now, input.language)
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
      rows: ordered(rest, input.now, input.language)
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
  GUIDE_ZOOMS,
  GUIDE_ZOOM_PARAM,
  HOURS,
  LABEL_PX,
  LABEL_ROOM_PX,
  LEAST_UNIT_PX,
  MORNING,
  NOW_INSET,
  POINT_PX,
  SOON,
  STEP_UNITS,
  TITLED_PX,
  UNIT,
  UNITS,
  axisLabel,
  boxOf,
  groupingOf,
  guideOf,
  guideZoomOf,
  labelStep,
  lanesOf,
  minutesIn,
  momentLabel,
  momentOf,
  moveInGuide,
  nowMinutes,
  openingUnit,
  ordered,
  rankOf,
  readGuide,
  rowOf,
  rowsOf,
  scaleOf,
  sectionsOf,
  unitPx,
  withGuide
};
//# sourceMappingURL=guide.dev.js.map
