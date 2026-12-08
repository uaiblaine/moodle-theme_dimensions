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
 * The line the heads stick to: the fixed navbar's bottom while any of it is on screen, else the window's top.
 *
 * @returns {number}
 */
const lineOf = (): number => {
    const navbar = document.querySelector('.navbar.fixed-top');
    return navbar ? Math.max(0, navbar.getBoundingClientRect().bottom) : 0;
};

/**
 * Hold a grid's heads at the line while the page scrolls. The axis is the grid's `[data-stick="axis"]` row, the
 * sections' heads its `[data-stick="section"]` rows, each followed in its row group by the group of its rows; each moves
 * by the custom property `--dim-cal-guide-stick`, which the stylesheet turns into a transform, and carries
 * `data-stuck` while it is moved. The axis's shift is also written on `holder` (the scroller's card), whose arrows
 * follow it. Read again on every `measure()`: the view calls it after each paint, since a fold or a grouping moves the
 * heads.
 *
 * @param {HTMLElement} grid The grid.
 * @param {HTMLElement|null} holder The element whose `--dim-cal-trail-stick` follows the axis, or null.
 * @returns {object} `measure()` to read the heads again and paint, `stop()` to let go.
 */
export const follow = (grid: HTMLElement, holder: HTMLElement | null): {measure: () => void; stop: () => void} => {
    let frame = 0;
    let axis: HTMLElement | null = null;
    let heads: HTMLElement[] = [];
    let spans: Span[] = [];

    /**
     * Write one head's shift.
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
     * Paint the heads from the grid's box and the line.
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

    /**
     * Read the heads and where their sections end; offsetTop ignores the transforms, so the shifts do not feed back.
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
        book();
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
