var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The Guide's live status (docs/calendar/channels/STUDY.md, section 14.4): what the providers report of the items on
 * now, asked of theme_dimensions_get_guide_live and merged with the clock.
 *
 * - {@see merge()} is the one rule: "live" comes from a provider's fact alone, never from the clock; "should be live"
 *   only from the server's alert, on an item the clock has on now; everything else is the clock's later, scheduled
 *   (now, with no evidence) or ended.
 * - {@see asked()} picks what is asked: the items drawn whose state is now, of a module the service knows, at most
 *   {@see LIVE_MAX}, in a stable order.
 * - {@see Poller} asks every {@see POLL_MS} while the page is seen and the day is today, at most one request in flight;
 *   a failure keeps the last answer, which reads as stale (and is no longer applied) {@see STALE_MS} after it came.
 * - The lines a popover and the live region say are built here ({@see liveLine()}, {@see announcement()}).
 *
 * @module     theme_dimensions/calendar/live
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { fetchOne } from "@moodle/lms/core/ajax";
import { LIVE_METHOD } from "./account";
import { cmidOf, momentOf, roomMomentOf } from "./guide";
import { fill } from "./strings";
const LIVE_MODULES = ["bigbluebuttonbn", "jitsi", "googlemeet", "quiz"];
const LIVE_MAX = 50;
const POLL_MS = 6e4;
const STALE_MS = 18e4;
const NO_LIVE = { answer: null, at: 0, stale: false };
const merge = /* @__PURE__ */ __name((item, fact, now, room = false) => {
  const clock = (room ? roomMomentOf(item, now) : momentOf(item, now)).state;
  if (fact && fact.state === "live") {
    return "live";
  }
  if (clock === "now") {
    return fact && fact.alert === true ? "shouldbelive" : "scheduled";
  }
  return clock;
}, "merge");
const watched = /* @__PURE__ */ __name((item) => item.source === "core" && LIVE_MODULES.includes(item.modulename) && cmidOf(item) > 0, "watched");
const asked = /* @__PURE__ */ __name((items, now) => {
  const ids = /* @__PURE__ */ new Set();
  items.forEach(({ item, room }) => {
    const clock = (room ? roomMomentOf(item, now) : momentOf(item, now)).state;
    if (clock === "now" && watched(item)) {
      ids.add(cmidOf(item));
    }
  });
  return [...ids].sort((a, b) => a - b).slice(0, LIVE_MAX);
}, "asked");
const askLive = /* @__PURE__ */ __name((cmids, scope) => fetchOne({
  methodname: LIVE_METHOD,
  args: { cmids, categoryid: scope.categoryid, recursive: scope.recursive }
}).then((answer) => tidy(answer)), "askLive");
const tidy = /* @__PURE__ */ __name((answer) => {
  const given = answer && typeof answer === "object" ? answer : {};
  return {
    items: Array.isArray(given.items) ? given.items : [],
    unscheduled: Array.isArray(given.unscheduled) ? given.unscheduled : [],
    now: Number(given.now) || 0
  };
}, "tidy");
const factsOf = /* @__PURE__ */ __name((live) => new Map(live.answer && !live.stale ? live.answer.items.map((fact) => [fact.cmid, fact]) : []), "factsOf");
const counted = /* @__PURE__ */ __name((count, one, many) => count === 1 ? one : fill(many, count), "counted");
const liveLine = /* @__PURE__ */ __name((item, live, strings, zone) => {
  if (item.modulename === "zoom") {
    return strings.calendar_guidezoomunknown;
  }
  if (!watched(item) || !live.answer) {
    return "";
  }
  if (live.stale) {
    return fill(strings.calendar_guidelivestale, zone.time(live.answer.now));
  }
  const fact = live.answer.items.find((one) => one.cmid === cmidOf(item));
  if (!fact || fact.state === "unknown") {
    return "";
  }
  const count = fact.count;
  const has = typeof count === "number";
  if (fact.state === "idle") {
    if (fact.evidence === "entries") {
      return strings.calendar_guideenterednone;
    }
    return fact.evidence === "attempts" ? strings.calendar_guideattemptsnone : strings.calendar_guidenotrunning;
  }
  if (fact.evidence === "presence") {
    return has ? counted(count, strings.calendar_guidepresent_one, strings.calendar_guidepresent_many) : strings.calendar_guidepresentsome;
  }
  if (fact.evidence === "entries") {
    return has ? counted(count, strings.calendar_guideentered_one, strings.calendar_guideentered_many) : strings.calendar_guideenteredsome;
  }
  if (fact.evidence === "attempts") {
    return has ? counted(count, strings.calendar_guideattempts_one, strings.calendar_guideattempts_many) : strings.calendar_guideattemptssome;
  }
  const since = typeof fact.since === "number" && fact.since > 0 ? fill(strings.calendar_guidelivesince, zone.time(fact.since)) : strings.calendar_guidelive;
  return has ? `${since} \xB7 ${counted(count, strings.calendar_participants_one, strings.calendar_participants_many)}` : since;
}, "liveLine");
const announcement = /* @__PURE__ */ __name((count, now, strings, zone) => fill(strings.calendar_guideliveannounce, { time: zone.time(now), count }), "announcement");
class Poller {
  static {
    __name(this, "Poller");
  }
  /** @type {Function} */
  ask;
  /** @type {Function} */
  onChange;
  /** @type {Function} */
  visible;
  /** @type {Function} */
  clock;
  /** @type {Array} The course modules asked about. */
  cmids = [];
  /** @type {boolean} Whether it asks at all: the day shown is today. */
  on = false;
  /** @type {string} The narrowing the set was asked under, as the page keys it. */
  scope = "";
  /** @type {number} Counts every change of what is asked: an answer sent before the last one is dropped. */
  generation = 0;
  /** @type {boolean} Whether what is asked changed while a request was on its way. */
  again = false;
  /** @type {boolean} Whether a request is on its way. */
  flying = false;
  /** @type {boolean} Whether it was stopped. */
  stopped = false;
  /** @type {*} The interval. */
  timer = null;
  /** @type {object} What it holds. */
  state = NO_LIVE;
  /**
   * Hold what it is handed; nothing is asked until {@see set()} turns it on.
   *
   * @param {object} options See PollerOptions.
   */
  constructor(options) {
    this.ask = options.ask;
    this.onChange = options.onChange;
    this.visible = options.visible || (() => document.visibilityState === "visible");
    this.clock = options.clock || (() => Date.now());
    this.timer = setInterval(() => this.tick(), POLL_MS);
  }
  /**
   * The set to ask about and whether to ask: a new set, or being turned on, asks at once.
   *
   * @param {Array} cmids The course modules.
   * @param {boolean} on Whether the day shown is today.
   * @param {string} scope The range's narrowing as a key; the service judges what is unscheduled by it.
   * @returns {void}
   */
  set(cmids, on, scope = "") {
    const changed = on !== this.on || scope !== this.scope || cmids.join(",") !== this.cmids.join(",");
    this.cmids = cmids;
    this.on = on;
    this.scope = scope;
    if (changed) {
      this.generation++;
      this.again = true;
    }
    if (!on && this.state.answer) {
      this.emit(NO_LIVE);
    }
    if (changed && on) {
      this.tick();
    }
  }
  /**
   * Which set is asked about: it moves with every change of what {@see set()} is told, and what was told to onChange
   * under an earlier one is of a set the page has left.
   *
   * @returns {number}
   */
  asking() {
    return this.generation;
  }
  /**
   * Ask now when on, seen and nothing is on its way; mark the last answer stale when it is old.
   *
   * @returns {void}
   */
  tick() {
    if (this.stopped || !this.on || !this.visible()) {
      return;
    }
    this.age();
    if (this.flying) {
      return;
    }
    this.flying = true;
    this.again = false;
    const sent = this.generation;
    this.ask(this.cmids).then((answer) => {
      this.flying = false;
      if (!this.stopped && this.on && sent === this.generation) {
        this.emit({ answer, at: this.clock(), stale: false });
      }
      this.resume();
      return answer;
    }).catch(() => {
      this.flying = false;
      this.age();
      this.resume();
    });
  }
  /**
   * Ask again when what is asked changed while the last request was on its way.
   *
   * @returns {void}
   */
  resume() {
    if (this.again) {
      this.tick();
    }
  }
  /**
   * Mark the last answer stale once it is STALE_MS old.
   *
   * @returns {void}
   */
  age() {
    if (this.state.answer && !this.state.stale && this.clock() - this.state.at >= STALE_MS) {
      this.emit({ ...this.state, stale: true });
    }
  }
  /**
   * Stop asking: the view went.
   *
   * @returns {void}
   */
  stop() {
    this.stopped = true;
    if (this.timer) {
      clearInterval(this.timer);
      this.timer = null;
    }
  }
  /**
   * Hold a state and tell it.
   *
   * @param {object} state The state.
   * @returns {void}
   */
  emit(state) {
    this.state = state;
    if (!this.stopped) {
      this.onChange(state);
    }
  }
}
export {
  LIVE_MAX,
  LIVE_MODULES,
  NO_LIVE,
  POLL_MS,
  Poller,
  STALE_MS,
  announcement,
  askLive,
  asked,
  factsOf,
  liveLine,
  merge,
  tidy,
  watched
};
//# sourceMappingURL=live.dev.js.map
