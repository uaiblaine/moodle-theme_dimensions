var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * A room's access data for the Guide, read on intent and once per page life.
 *
 * The range answers no room's details: the Guide asks theme_dimensions_get_guide_room when a pointer or the focus rests
 * on a room's mark, or when its popover opens, and the answer is kept by course module until the page goes. The
 * service decides everything (the module visible to the viewer, a room module, the window it reads); a refusal and a
 * failure both read as null here, and the popover draws the room's facts it already had.
 *
 * @module     theme_dimensions/calendar/room
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { fetchOne } from "@moodle/lms/core/ajax";
import { ROOM_METHOD } from "./account";
import { cmidOf } from "./guide";
const cache = /* @__PURE__ */ new Map();
const roomOf = /* @__PURE__ */ __name((item) => {
  const cmid = cmidOf(item);
  if (cmid === 0) {
    return Promise.resolve(null);
  }
  let known = cache.get(cmid);
  if (known === void 0) {
    known = fetchOne({ methodname: ROOM_METHOD, args: { cmid } }).then((answer) => answer ? { ...answer, contacts: Array.isArray(answer.contacts) ? answer.contacts : [] } : null).catch(() => null);
    cache.set(cmid, known);
  }
  return known;
}, "roomOf");
const forgetRooms = /* @__PURE__ */ __name(() => cache.clear(), "forgetRooms");
export {
  forgetRooms,
  roomOf
};
//# sourceMappingURL=room.dev.js.map
