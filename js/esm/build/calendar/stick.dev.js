var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The Guide's heads held under the navbar while the page scrolls: the time axis, and by category the section's head,
 * which the next section's head pushes up.
 *
 * CSS sticky cannot do it: the grid lives in the shared scroller (TrailScroll.tsx), a horizontal scroll container, which
 * is also the box a `position: sticky` top would stick in, and it never scrolls vertically. So each head is moved down
 * by a transform, measured against the line it sticks to: the bottom of the fixed navbar while it is on screen, else the
 * top of the window.
 *
 * Where the browser has scroll-driven animations, the stylesheet moves the heads itself, on the page's scroll timeline,
 * in the frame the page scrolls in; `ranges()` is the arithmetic, pure: for each head, the scroll position it starts
 * moving at and how far it goes, written as custom properties. A transform written from a scroll listener lands a frame
 * after the page has moved, so the head first rides up with the rows and then jumps back: that is the fallback alone,
 * `stuck()` and `pushed()` painted once a frame.
 *
 * `follow()` binds either to a grid: one passive scroll listener on the document (captured, so a scrolling ancestor
 * counts as the window does) and the window's resize. On the timed path the listener only marks the held heads, and
 * measures again when the grid or the line has moved since the last measure.
 *
 * @module     theme_dimensions/calendar/stick
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const stuck = /* @__PURE__ */ __name((line, top, height, head) => Math.floor(Math.max(0, Math.min(line - top, height - head))), "stuck");
const pushed = /* @__PURE__ */ __name((at, spans) => spans.map((span) => at <= span.top || at >= span.end ? 0 : Math.floor(Math.min(at - span.top, Math.max(0, span.end - span.top - span.height)))), "pushed");
const ranges = /* @__PURE__ */ __name((top, line, height, head, spans) => {
  const range = /* @__PURE__ */ __name((start, by) => by > 0 ? { start, by } : null, "range");
  return {
    axis: range(top - line, height - head),
    heads: spans.map((span) => range(top - line + span.top - head, span.end - span.top - span.height))
  };
}, "ranges");
const lineOf = /* @__PURE__ */ __name(() => {
  const navbar = document.querySelector(".navbar.fixed-top");
  return navbar ? Math.max(0, navbar.getBoundingClientRect().bottom) : 0;
}, "lineOf");
const writeRange = /* @__PURE__ */ __name((element, range) => {
  if (!range) {
    element.removeAttribute("data-stick-range");
    element.style.removeProperty("animation-timeline");
    element.style.removeProperty("animation-range");
    return;
  }
  element.style.setProperty("--dim-cal-stick-by", `${range.by}px`);
  element.style.setProperty("animation-timeline", "scroll(root block)");
  element.style.setProperty("animation-range", `${range.start}px ${range.start + range.by}px`);
  element.setAttribute("data-stick-range", "");
}, "writeRange");
const timeline = /* @__PURE__ */ __name(() => typeof CSS !== "undefined" && typeof CSS.supports === "function" && CSS.supports("animation-timeline: scroll()"), "timeline");
const follow = /* @__PURE__ */ __name((grid, holder, timed = timeline()) => {
  let frame = 0;
  let axis = null;
  let heads = [];
  let spans = [];
  let placed = {
    top: NaN,
    line: NaN,
    axis: null,
    heads: []
  };
  const place = /* @__PURE__ */ __name((element, shift) => {
    element.style.setProperty("--dim-cal-guide-stick", `${shift}px`);
    element.toggleAttribute("data-stuck", shift > 0);
  }, "place");
  const mark = /* @__PURE__ */ __name((scroll) => {
    axis?.toggleAttribute("data-stuck", !!placed.axis && scroll > placed.axis.start);
    heads.forEach((element, index) => {
      const range = placed.heads[index];
      const reach = spans[index].end - spans[index].top;
      element.toggleAttribute("data-stuck", !!range && scroll > range.start && scroll < range.start + reach);
    });
  }, "mark");
  const arrows = /* @__PURE__ */ __name((all) => {
    holder?.querySelectorAll(all ? ".dim-cal__trailedge" : ".dim-cal__trailedge:not([data-stick-range])").forEach((element) => writeRange(element, placed.axis));
  }, "arrows");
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
    if (!timed) {
      book();
      return;
    }
    if (!axis) {
      return;
    }
    const scroll = window.scrollY;
    const box = grid.getBoundingClientRect();
    const line = lineOf();
    const found = ranges(box.top + scroll, line, box.height, axis.offsetHeight, spans);
    placed = { top: box.top + scroll, line, axis: found.axis, heads: found.heads };
    writeRange(axis, found.axis);
    heads.forEach((element, index) => writeRange(element, found.heads[index]));
    arrows(true);
    mark(scroll);
  }, "measure");
  const paint = /* @__PURE__ */ __name(() => {
    frame = 0;
    if (!axis) {
      return;
    }
    const box = grid.getBoundingClientRect();
    const line = lineOf();
    if (timed) {
      const scroll = window.scrollY;
      if (Math.abs(box.top + scroll - placed.top) > 0.5 || Math.abs(line - placed.line) > 0.5) {
        measure();
      } else {
        arrows(false);
        mark(scroll);
      }
      return;
    }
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
  ranges,
  stuck
};
//# sourceMappingURL=stick.dev.js.map
