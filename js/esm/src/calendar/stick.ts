// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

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

/**
 * A section's head in the grid's own coordinates: where it stands, how high it is, and where its section ends.
 */
export interface Span {
    /** The head's top, from the grid's top, in pixels. */
    top: number;
    /** The head's height, in pixels. */
    height: number;
    /** The bottom of the section's last row, from the grid's top, in pixels. */
    end: number;
}

/**
 * How far the axis moves down so that it stands at the line: nothing while the grid's top is below the line, and never
 * further than the grid's last row, so the axis leaves with the grid.
 *
 * @param {number} line The line the heads stick to, from the window's top.
 * @param {number} top The grid's top, from the window's top.
 * @param {number} height The grid's height.
 * @param {number} head The axis row's height.
 * @returns {number} The shift, in whole pixels, rounded down: a head a fraction short of the line would show a sliver of
 *     the rows through the gap, one a fraction past it is under the navbar.
 */
export const stuck = (line: number, top: number, height: number, head: number): number =>
    Math.floor(Math.max(0, Math.min(line - top, height - head)));

/**
 * How far each section's head moves down: the section the line is in keeps its head at the line, under the axis, until
 * its last row comes up to it, and so the next head pushes it up; every other head stands where it is drawn.
 *
 * @param {number} at The line under the axis, in the grid's coordinates (the line, less the grid's top, plus the axis).
 * @param {Span[]} spans The sections' heads, in the grid's order.
 * @returns {number[]} One shift per head, in whole pixels.
 */
export const pushed = (at: number, spans: Span[]): number[] => spans.map((span) => (
    at <= span.top || at >= span.end ? 0 : Math.floor(Math.min(at - span.top, Math.max(0, span.end - span.top - span.height)))
));

/**
 * A head's move on the page's scroll timeline: from the scroll position it starts moving at, by how far.
 */
export interface Range {
    /** The page's scroll position at which the head reaches the line, in pixels. */
    start: number;
    /** How far it then follows the scroll before it leaves with its rows, in pixels. */
    by: number;
}

/**
 * The scroll ranges of the axis and of each section's head: the arithmetic of `stuck()` and `pushed()` turned into
 * positions of the page's scroll. The axis reaches the line when the grid's top does, a section's head when its top
 * reaches the axis's bottom, and each follows the scroll for as far as its rows go. A head with no rows under it, or an
 * axis as tall as its grid, has nothing to follow: null.
 *
 * @param {number} top The grid's top, from the page's top (its box on the window, plus the page's scroll).
 * @param {number} line The line the heads stick to, from the window's top.
 * @param {number} height The grid's height.
 * @param {number} head The axis row's height.
 * @param {Span[]} spans The sections' heads, in the grid's order.
 * @returns {object} `axis`, the axis's range, and `heads`, one per head.
 */
export const ranges = (
    top: number,
    line: number,
    height: number,
    head: number,
    spans: Span[],
): {axis: Range | null; heads: Array<Range | null>} => {
    /**
     * A range, or null for nothing to follow.
     *
     * @param {number} start Where it starts.
     * @param {number} by How far it goes.
     * @returns {Range|null}
     */
    const range = (start: number, by: number): Range | null => (by > 0 ? {start: start, by: by} : null);
    return {
        axis: range(top - line, height - head),
        heads: spans.map((span) => range(top - line + span.top - head, span.end - span.top - span.height)),
    };
};

/**
 * The line the heads stick to: the fixed navbar's bottom while any of it is on screen, else the window's top.
 *
 * @returns {number}
 */
const lineOf = (): number => {
    const navbar = document.querySelector('.navbar.fixed-top');
    return navbar ? Math.max(0, navbar.getBoundingClientRect().bottom) : 0;
};

/**
 * Put an element on the page's scroll timeline over a range, or take it off for no range. The timeline and the range
 * are written on the element itself: they are not inherited, and Moodle's stylesheet validator knows neither property
 * yet. The stylesheet names the animation for `data-stick-range` and reads `--dim-cal-stick-by` in its keyframes.
 *
 * @param {HTMLElement} element The element.
 * @param {Range|null} range The range.
 * @returns {void}
 */
const writeRange = (element: HTMLElement, range: Range | null): void => {
    if (!range) {
        element.removeAttribute('data-stick-range');
        element.style.removeProperty('animation-timeline');
        element.style.removeProperty('animation-range');
        return;
    }
    element.style.setProperty('--dim-cal-stick-by', `${range.by}px`);
    element.style.setProperty('animation-timeline', 'scroll(root block)');
    element.style.setProperty('animation-range', `${range.start}px ${range.start + range.by}px`);
    element.setAttribute('data-stick-range', '');
};

/**
 * Whether the browser can move the heads on the page's scroll timeline.
 *
 * @returns {boolean}
 */
const timeline = (): boolean => typeof CSS !== 'undefined' && typeof CSS.supports === 'function'
    && CSS.supports('animation-timeline: scroll()');

/**
 * Hold a grid's heads at the line while the page scrolls. The axis is the grid's `[data-stick="axis"]` row, the
 * sections' heads its `[data-stick="section"]` rows, each followed in its row group by the group of its rows; each
 * carries `data-stuck` while it is moved. On the timed path the ranges are written on the heads, the axis's also on the
 * arrows of `holder` (the scroller's card), which follow it; on the fallback each head moves by `--dim-cal-guide-stick`,
 * painted once a frame, and the axis's shift is written on `holder` as `--dim-cal-trail-stick`. Read again on every
 * `measure()`: the view calls it after each paint, since a fold or a grouping moves the heads.
 *
 * @param {HTMLElement} grid The grid.
 * @param {HTMLElement|null} holder The element whose arrows follow the axis, or null.
 * @param {boolean} timed Whether the stylesheet moves the heads on the page's scroll timeline.
 * @returns {object} `measure()` to read the heads again, `stop()` to let go.
 */
export const follow = (
    grid: HTMLElement,
    holder: HTMLElement | null,
    timed: boolean = timeline(),
): {measure: () => void; stop: () => void} => {
    let frame = 0;
    let axis: HTMLElement | null = null;
    let heads: HTMLElement[] = [];
    let spans: Span[] = [];
    // The timed path's last measure: the grid's top on the page and the line it was taken at, and the ranges written.
    let placed: {top: number; line: number; axis: Range | null; heads: Array<Range | null>} = {
        top: NaN,
        line: NaN,
        axis: null,
        heads: [],
    };

    /**
     * Write one head's shift, on the fallback.
     *
     * @param {HTMLElement} element The head.
     * @param {number} shift The shift.
     * @returns {void}
     */
    const place = (element: HTMLElement, shift: number): void => {
        element.style.setProperty('--dim-cal-guide-stick', `${shift}px`);
        element.toggleAttribute('data-stuck', shift > 0);
    };

    /**
     * Mark the heads the page's scroll holds, on the timed path: the stylesheet moves them, the mark draws the shadow.
     *
     * @param {number} scroll The page's scroll.
     * @returns {void}
     */
    const mark = (scroll: number): void => {
        axis?.toggleAttribute('data-stuck', !!placed.axis && scroll > placed.axis.start);
        heads.forEach((element, index) => {
            const range = placed.heads[index];
            const reach = spans[index].end - spans[index].top;
            element.toggleAttribute('data-stuck', !!range && scroll > range.start && scroll < range.start + reach);
        });
    };

    /**
     * Put the scroller's arrows on the axis's range. The scroller draws them as it finds itself scrolling, after a
     * render of its own the view does not see, so a frame of the page's scroll also puts any new one on it.
     *
     * @param {boolean} all Whether to write every arrow, or only one not yet on the range.
     * @returns {void}
     */
    const arrows = (all: boolean): void => {
        holder?.querySelectorAll<HTMLElement>(all ? '.dim-cal__trailedge' : '.dim-cal__trailedge:not([data-stick-range])')
            .forEach((element) => writeRange(element, placed.axis));
    };

    /**
     * Read the heads and where their sections end; offsetTop ignores the transforms, so the shifts do not feed back. On
     * the timed path the ranges are written from them at once, against the grid's top on the page and the line.
     *
     * @returns {void}
     */
    const measure = (): void => {
        axis = grid.querySelector<HTMLElement>('[data-stick="axis"]');
        heads = Array.from(grid.querySelectorAll<HTMLElement>('[data-stick="section"]'));
        spans = heads.map((element) => {
            const group = element.parentElement;
            const rows = group?.nextElementSibling as HTMLElement | null;
            const top = group ? group.offsetTop : element.offsetTop;
            return {
                top: top,
                height: element.offsetHeight,
                end: rows ? rows.offsetTop + rows.offsetHeight : top + element.offsetHeight,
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
        placed = {top: box.top + scroll, line: line, axis: found.axis, heads: found.heads};
        writeRange(axis, found.axis);
        heads.forEach((element, index) => writeRange(element, found.heads[index]));
        arrows(true);
        mark(scroll);
    };

    /**
     * Paint the heads from the grid's box and the line. On the timed path only the marks, after a new measure when the
     * grid or the line has moved since the last one (a filter line wrapped above the grid, say).
     *
     * @returns {void}
     */
    const paint = (): void => {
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
        holder?.style.setProperty('--dim-cal-trail-stick', `${shift}px`);
        pushed(line - box.top + head, spans).forEach((one, index) => place(heads[index], one));
    };

    /**
     * Book a paint for the next frame, once.
     *
     * @returns {void}
     */
    const book = (): void => {
        if (!frame) {
            frame = requestAnimationFrame(paint);
        }
    };

    document.addEventListener('scroll', book, {capture: true, passive: true});
    window.addEventListener('resize', measure);
    measure();
    return {
        measure: measure,
        /**
         *
         */
        stop: (): void => {
            document.removeEventListener('scroll', book, {capture: true});
            window.removeEventListener('resize', measure);
            if (frame) {
                cancelAnimationFrame(frame);
            }
        },
    };
};
