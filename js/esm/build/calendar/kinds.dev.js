var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The event types: what the reader will do at an event (join a videoconference, sit an assessment, mark attendance, or
 * something else with a time), read from the module the event belongs to. The server's twin is local\calendar\kinds:
 * the two maps are one map, pinned equal by tests/local/calendar/kinds_test.php, so the type a dot is coloured by is the
 * type the server filtered by.
 *
 * @module     theme_dimensions/calendar/kinds
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const KINDS = ["videoconference", "assessment", "presence", "other"];
const MODULES = {
  bigbluebuttonbn: "videoconference",
  googlemeet: "videoconference",
  zoom: "videoconference",
  jitsi: "videoconference",
  quiz: "assessment",
  assign: "assessment",
  attendance: "presence"
};
const kindOf = /* @__PURE__ */ __name((item) => Object.prototype.hasOwnProperty.call(MODULES, item.modulename) ? MODULES[item.modulename] : "other", "kindOf");
const kindLabel = /* @__PURE__ */ __name((strings, kind) => {
  switch (kind) {
    case "videoconference":
      return strings.calendar_kind_videoconference;
    case "assessment":
      return strings.calendar_kind_assessment;
    case "presence":
      return strings.calendar_kind_presence;
    default:
      return strings.calendar_kind_other;
  }
}, "kindLabel");
export {
  KINDS,
  MODULES,
  kindLabel,
  kindOf
};
//# sourceMappingURL=kinds.dev.js.map
