var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The picker of learners on a page about one of them: the mount of the person header
 * (templates/competency_person.mustache), on the breakdown of a learner and on their competency in a course.
 *
 * The props name nobody: the learner's name is read from the heading the server drew beside the mount.
 *
 * @module     theme_dimensions/classreport/PersonPicker
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useMemo } from "react";
import { LearnerPicker } from "./LearnerPicker";
const PersonPicker = /* @__PURE__ */ __name(({
  courseid,
  moduleid,
  groupid,
  competencyid,
  userid,
  nameid,
  searchmin,
  allurl,
  labels
}) => {
  const target = useMemo(
    () => ({ courseid, moduleid, groupid, competencyid }),
    [courseid, moduleid, groupid, competencyid]
  );
  const name = (document.getElementById(nameid)?.textContent ?? "").trim();
  return /* @__PURE__ */ jsxDEV(LearnerPicker, { labels, searchmin, target, onshow: { id: userid, name, allurl } }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/PersonPicker.tsx",
    lineNumber: 60,
    columnNumber: 12
  });
}, "PersonPicker");
var PersonPicker_default = PersonPicker;
export {
  PersonPicker_default as default
};
//# sourceMappingURL=PersonPicker.dev.js.map
