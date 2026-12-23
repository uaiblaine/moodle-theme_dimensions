var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * HTML the server rendered, put on the page as it is: the theme's one component that does, for every view.
 *
 * React writes the HTML again at every render of an element that takes it (a new object is a new value to it), whether it
 * changed or not: a link in it, replaced between a press and its release, loses its click, the focus with it, and a
 * selection goes. This one is drawn again only when what it is given changes.
 *
 * It cleans nothing. What reaches it was cleaned by core on the server for this viewer (a report's cell, an event's
 * description, a pix icon), never built from text in the browser.
 *
 * @module     theme_dimensions/html
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { memo } from "react";
const Raw = /* @__PURE__ */ __name(({ html, name, block = false, title, region }) => {
  const Tag = block ? "div" : "span";
  return /* @__PURE__ */ jsxDEV(Tag, { className: name, title, "data-region": region, dangerouslySetInnerHTML: { __html: html } }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/html.tsx",
    lineNumber: 55,
    columnNumber: 12
  });
}, "Raw");
const Html = memo(Raw);
export {
  Html
};
//# sourceMappingURL=html.dev.js.map
