var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The day and the hour a mouse points at, shared by the week (WeekGrid.tsx) and the day's drawer (DayDrawer.tsx).
 *
 * One store per calendar ({@see PointContext}, provided by Calendar.tsx): the week writes the day and hour under the
 * mouse, the drawer the hour row under it on its own day, and each reads the other's, so pointing at 14:00 in either
 * lights 14:00 in both. Only the components that read it re-render, and only when the point moves to another hour or
 * day, never on every pointer move. A mouse alone points ({@see mouse()}): a touch has no hover, and a point it left
 * behind would stay lit. The point is a pointer's look only: it carries nothing a keyboard or a screen reader needs.
 *
 * @module     theme_dimensions/calendar/point
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { createContext, useContext, useSyncExternalStore } from "react";
const createPoint = /* @__PURE__ */ __name(() => {
  let point = null;
  const listeners = /* @__PURE__ */ new Set();
  return {
    /**
     * The point now.
     *
     * @returns {object|null}
     */
    get: /* @__PURE__ */ __name(() => point, "get"),
    /**
     * Move the point; the readers hear of it only when it moves to another day or hour.
     *
     * @param {object|null} next The new point.
     * @returns {void}
     */
    set: /* @__PURE__ */ __name((next) => {
      if (point === next || point && next && point.iso === next.iso && point.hour === next.hour) {
        return;
      }
      point = next;
      listeners.forEach((listener) => listener());
    }, "set"),
    /**
     * Hear of every move of the point.
     *
     * @param {Function} listener Called on a move.
     * @returns {Function} The unsubscription.
     */
    subscribe: /* @__PURE__ */ __name((listener) => {
      listeners.add(listener);
      return () => {
        listeners.delete(listener);
      };
    }, "subscribe")
  };
}, "createPoint");
const PointContext = createContext(createPoint());
const usePoint = /* @__PURE__ */ __name(() => {
  const store = useContext(PointContext);
  const point = useSyncExternalStore(store.subscribe, store.get, store.get);
  return [point, store];
}, "usePoint");
const mouse = /* @__PURE__ */ __name((event) => event.pointerType === "mouse", "mouse");
const hourAt = /* @__PURE__ */ __name((target) => {
  const row = target instanceof Element ? target.closest("[data-hour]") : null;
  return row ? Number(row.dataset.hour) : null;
}, "hourAt");
export {
  PointContext,
  createPoint,
  hourAt,
  mouse,
  usePoint
};
//# sourceMappingURL=point.dev.js.map
