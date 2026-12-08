var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The Guide's heads held under the navbar while the page scrolls: the time axis, and by category the section's head,
 * which the next section's head pushes up.
 *
 * CSS cannot do it: the grid lives in the shared scroller (TrailScroll.tsx), a horizontal scroll container, which is
 * also the box a `position: sticky` top would stick in, and it never scrolls vertically. So each head is moved down by a
 * transform, measured against the line it sticks to: the bottom of the fixed navbar while it is on screen (the reading
 * bar slides it away), else the top of the window. `stuck()` and `pushed()` are the arithmetic, pure; `follow()` binds
 * them to a grid, one passive scroll listener on the document (captured, so a scrolling ancestor counts as the window
 * does) and the window's resize, at most one paint a frame.
 *
 * @module     theme_dimensions/calendar/stick
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const stuck = /* @__PURE__ */ __name((line, top, height, head) => Math.floor(Math.max(0, Math.min(line - top, height - head))), "stuck");
const pushed = /* @__PURE__ */ __name((at, spans) => spans.map((span) => at <= span.top || at >= span.end ? 0 : Math.floor(Math.min(at - span.top, Math.max(0, span.end - span.top - span.height)))), "pushed");
const lineOf = /* @__PURE__ */ __name(() => {
  const navbar = document.querySelector(".navbar.fixed-top");
  return navbar ? Math.max(0, navbar.getBoundingClientRect().bottom) : 0;
}, "lineOf");
const follow = /* @__PURE__ */ __name((grid, holder) => {
  let frame = 0;
  let axis = null;
  let heads = [];
  let spans = [];
  const place = /* @__PURE__ */ __name((element, shift) => {
    element.style.setProperty("--dim-cal-guide-stick", `${shift}px`);
    element.toggleAttribute("data-stuck", shift > 0);
  }, "place");
  const paint = /* @__PURE__ */ __name(() => {
    frame = 0;
    if (!axis) {
      return;
    }
    const box = grid.getBoundingClientRect();
    const line = lineOf();
    const head = axis.offsetHeight;
    const shift = stuck(line, box.top, box.height, head);
    place(axis, shift);
    holder?.style.setProperty("--dim-cal-trail-stick", `${shift}px`);
    pushed(line - box.top + head, spans).forEach((one, index) => place(heads[index], one));
  }, "paint");
  const book = /* @__PURE__ */ __name(() => {
    if (!frame) {
      frame = requestAnimationFrame(paint);
    }
  }, "book");
  const measure = /* @__PURE__ */ __name(() => {
    axis = grid.querySelector('[data-stick="axis"]');
    heads = Array.from(grid.querySelectorAll('[data-stick="section"]'));
    spans = heads.map((element) => {
      const group = element.parentElement;
      const rows = group?.nextElementSibling;
      const top = group ? group.offsetTop : element.offsetTop;
      return {
        top,
        height: element.offsetHeight,
        end: rows ? rows.offsetTop + rows.offsetHeight : top + element.offsetHeight
      };
    });
    book();
  }, "measure");
  document.addEventListener("scroll", book, { capture: true, passive: true });
  window.addEventListener("resize", measure);
  measure();
  return {
    measure,
    /**
     *
     */
    stop: /* @__PURE__ */ __name(() => {
      document.removeEventListener("scroll", book, { capture: true });
      window.removeEventListener("resize", measure);
      if (frame) {
        cancelAnimationFrame(frame);
      }
    }, "stop")
  };
}, "follow");
export {
  follow,
  pushed,
  stuck
};
//# sourceMappingURL=stick.dev.js.map
