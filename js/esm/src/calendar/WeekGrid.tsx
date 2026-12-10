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
 * The week: a time grid on a desktop, a seven-day agenda on a phone.
 *
 * The grid is role="grid" labelled by the caption, in three rows: the day headers (seven columnheaders, each holding
 * the day's button), the all-day strip (a rowheader, then seven gridcells holding the bars that start on each day, laid
 * out by layout.ts weekLayout() so a bar spans its columns) and the hour body (a rowheader, then a gridcell per day
 * with its timed items in the drawer's columns). The hour body is the whole day, 00:00 to 24:00, in the drawer's scroll
 * box (HourScroll.tsx, a rowgroup of the grid), opening on the week's busy band (weeks.ts weekPlan()'s window) or, with
 * nothing timed and "New event" offered, on the working hours (overlap.ts EMPTY_WINDOW). The layout is weeks.ts
 * weekPlan(), pure.
 *
 * - One Tab stop, the selected day's header (roving tabindex). On a header the arrows move a day (past the week's ends
 *   the shell fetches the adjacent week), Home and End go to the week's ends, PageUp and PageDown a week; Enter opens
 *   the day (the shell's drawer); ArrowDown or F2 enters the day's items. On an item ArrowUp and ArrowDown walk the
 *   day's items, ArrowLeft and ArrowRight the neighbouring day's nearest in time, Escape goes back to the header, and
 *   Enter or Space is left to the shell's delegated listener, which opens the popover (weeks.ts moveInWeek()).
 * - Every item is a link to its own page marked data-cal-pop, as the month's are, out of the Tab order.
 * - Saturday and Sunday (days.ts isWeekend()) carry the weekend's hatch, in the header, the strip and the hour body.
 * - While the page offers "New event" (onCreate handed), a double-click on a day's ground in the strip opens core's form
 *   on that day, and on an hour row of the body (an element carrying data-hour, so no layout is read) at that hour.
 * - A mouse over the hour body points at a day and an hour (point.ts, shared with the drawer): the day's column is
 *   outlined, the hour's row is banded across the week, its label in the gutter and the day's header are marked, and
 *   the cell under the mouse is lit with its hours (and a "+" while "New event" is offered). Pointing at an hour of
 *   the drawer lights the same cell here.
 * - The "now" line marks today's column at the server's time plus the minutes since the paint (the browser's clock is
 *   read only as time elapsed), aria-hidden.
 * - One ResizeObserver, never read on the mount path: on the frame the week shares with the drawer, for the phone
 *   decision, and on the week itself, for the height it reports to the drawer. Below MonthGrid.PHONE (`phone`) the
 *   week draws the agenda instead, seven sections whose header opens the day's sheet.
 *
 * @module     theme_dimensions/calendar/WeekGrid
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useLayoutEffect, useMemo, useRef, useState} from 'react';
import type {CSSProperties, KeyboardEvent, MouseEvent, PointerEvent, ReactNode} from 'react';
import {say} from '../daterange/calendar';
import Bar from './Bar';
import {dayLabel, hoverMark, isGround} from './DayCell';
import {isWeekend} from './days';
import {dayCounts} from './layout';
import type {Placed} from './layout';
import {colourStyle, keyClass, whenOf} from './look';
import type {Look} from './look';
import {itemHref} from './model';
import HourScroll from './HourScroll';
import {EMPTY_WINDOW, FULL_DAY, itemKey} from './overlap';
import type {Laid} from './overlap';
import {hourAt, mouse, usePoint} from './point';
import {hourBox, moveInWeek, nowLine, stepWeekFrom, weekPlan, weekStops} from './weeks';
import type {Cursor} from './weeks';

/** How often the "now" line moves, in ms. */
export const TICK = 60000;

/** What the week is handed. */
type WeekGridProps = {
    look: Look,
    days: string[],
    placed: Placed[],
    today: string,
    now: number,
    selected: string,
    focusing: number,
    captionid: string,
    phone: boolean,
    onSelect: (iso: string) => void,
    onWeek: (iso: string) => void,
    onOpen: (iso: string) => void,
    onGround?: (iso: string, hour: number | null, clicks: number) => void,
    onCreate?: (iso: string, hour: number | null) => void,
    onWidth: (width: number) => void,
    onHeight?: (height: number) => void,
};

/** The weekday's name in a header. */
const WEEKDAY: Intl.DateTimeFormatOptions = {weekday: 'short'};

/** The long date of an agenda day. */
const LONG_DAY: Intl.DateTimeFormatOptions = {weekday: 'long', day: 'numeric', month: 'long'};

/** The day and month of a multi-day item's ends. */
const SPAN_DAY: Intl.DateTimeFormatOptions = {day: 'numeric', month: 'short'};

/**
 * The hour labels, as the language writes an hour.
 *
 * @param {string|undefined} language The language tag.
 * @returns {Array} 24 labels.
 */
const hourLabels = (language: string | undefined): string[] => {
    const format = new Intl.DateTimeFormat(language, {hour: '2-digit', minute: '2-digit', timeZone: 'UTC'});
    return Array.from({length: 24}, (unused, hour) => format.format(new Date(Date.UTC(1970, 0, 1, hour))));
};

/**
 * The hours of a window, from its first to the one before its end.
 *
 * @param {number} from The first hour.
 * @param {number} to The hour after the last.
 * @returns {Array} The hours.
 */
export const hours = (from: number, to: number): number[] =>
    Array.from({length: Math.max(to - from, 0)}, (unused, at) => from + at);

/**
 * What the agenda and the strip say of a whole-day item's time: "All day", or its span.
 *
 * @param {object} entry The placed item.
 * @param {object} look The page's look.
 * @returns {string}
 */
const alldayWhen = (entry: Placed, look: Look): string => (entry.first === entry.last
    ? look.strings.calendar_allday
    : `${say(entry.first, SPAN_DAY, look.language)}–${say(entry.last, SPAN_DAY, look.language)}`);

/**
 * The week.
 *
 * @param {object} props See WeekGridProps.
 * @returns {object} The grid, or the agenda.
 */
const WeekGrid = (props: WeekGridProps) => {
    const {look, days, placed, today, now, selected, focusing, captionid, phone, onSelect, onWeek, onOpen} = props;
    const {onGround, onCreate} = props;
    const [elapsed, setElapsed] = useState<number>(0);
    const root = useRef<HTMLDivElement | null>(null);
    const cursor = useRef<Cursor | null>(null);
    const width = useRef<(width: number) => void>(props.onWidth);
    width.current = props.onWidth;
    const gridheight = useRef<((height: number) => void) | undefined>(props.onHeight);
    gridheight.current = props.onHeight;
    const lastheight = useRef<number>(0);
    const [point, pointer] = usePoint();
    const pointed = point && days.includes(point.iso) ? point : null;

    const plan = useMemo(() => weekPlan(days, placed, look.zone), [days, placed, look.zone]);
    const stops = useMemo(() => weekStops(plan, look.zone), [plan, look.zone]);
    const counts = useMemo(() => dayCounts(days, placed), [days, placed]);
    const labels = useMemo(() => hourLabels(look.language), [look.language]);
    // The hour body is drawn while the week has a timed item or creation is offered, always over the whole day.
    const body = plan.window || onCreate ? FULL_DAY : null;
    const opening = plan.window ? `${days[0]}:${plan.window.from}-${plan.window.to}` : `${days[0]}:empty`;
    const line = nowLine(days, (Number(now) || 0) + elapsed, look.zone, body);

    useEffect(() => {
        const frame = root.current?.parentElement || null;
        if (!frame || typeof ResizeObserver === 'undefined') {
            return undefined;
        }
        const observer = new ResizeObserver((entries) => {
            entries.forEach((entry) => {
                // The phone decision reads the frame's width only: the week's own box is narrowed by the open drawer,
                // which the phone decision itself removes, so reading it would flip the layout on every pass.
                if (entry.target === frame && entry.contentRect.width > 0) {
                    width.current(entry.contentRect.width);
                }
                // The grid's one height, reported only when it changes: the cap it drives never feeds back into it.
                const reported = Math.round(entry.contentRect.height);
                if (entry.target === root.current && reported > 0 && reported !== lastheight.current) {
                    lastheight.current = reported;
                    gridheight.current?.(reported);
                }
            });
        });
        observer.observe(frame);
        if (root.current) {
            observer.observe(root.current);
        }
        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        const started = Date.now();
        const timer = window.setInterval(() => setElapsed(Math.floor((Date.now() - started) / 1000)), TICK);
        return () => window.clearInterval(timer);
    }, []);

    useLayoutEffect(() => {
        if (focusing) {
            root.current?.querySelector<HTMLElement>(`[data-role="day"][data-day="${selected}"]`)?.focus();
        }
    }, [focusing]);

    /**
     * The element of an item of the grid, by its key.
     *
     * @param {string} key The item's key.
     * @returns {HTMLElement|null}
     */
    const itemElement = (key: string): HTMLElement | null => {
        const [source, id] = [key.slice(0, key.lastIndexOf('-')), key.slice(key.lastIndexOf('-') + 1)];
        return root.current?.querySelector<HTMLElement>(
            `[data-region="dim-cal-weekgrid"] [data-cal-pop][data-source="${source}"][data-id="${id}"]`
        ) || null;
    };

    /**
     * Move the keyboard: to a day header (which selects the day) or to an item.
     *
     * @param {object} next Where to.
     * @returns {void}
     */
    const go = (next: Cursor): void => {
        if (next.index < 0) {
            cursor.current = null;
            onSelect(days[next.column]);
            return;
        }
        cursor.current = next;
        itemElement(stops[next.column][next.index].key)?.focus();
    };

    /**
     * The grid's keyboard.
     *
     * @param {object} event The key press.
     * @returns {void}
     */
    const onKeyDown = (event: KeyboardEvent): void => {
        const target = event.target as HTMLElement;
        if (event.defaultPrevented) {
            return;
        }
        if (target.dataset.role === 'day') {
            const iso = target.dataset.day || selected;
            const into = moveInWeek(event.key, {column: days.indexOf(iso), index: -1}, stops);
            if (into) {
                event.preventDefault();
                go(into);
                return;
            }
            const day = stepWeekFrom(event.key, iso, days);
            if (!day) {
                return;
            }
            event.preventDefault();
            if (days.includes(day)) {
                onSelect(day);
            } else {
                onWeek(day);
            }
            return;
        }
        // Enter and Space move nothing here: they reach the shell's delegated listener, which opens the popover.
        const element = target.closest<HTMLElement>('[data-cal-pop]');
        if (!element) {
            return;
        }
        const key = `${element.dataset.source || ''}-${element.dataset.id || ''}`;
        let at = cursor.current;
        if (!at || stops[at.column]?.[at.index]?.key !== key) {
            const column = Math.max(0, days.indexOf(element.dataset.day || element.dataset.first || ''));
            at = {column: column, index: stops[column].findIndex((stop) => stop.key === key)};
        }
        const next = at.index < 0 ? null : moveInWeek(event.key, at, stops);
        if (!next) {
            return;
        }
        event.preventDefault();
        go(next);
    };

    /**
     * The hour row a press landed on, or null outside the hour body's rows.
     *
     * @param {object} event The press.
     * @returns {number|null}
     */
    const hourOf = (event: MouseEvent): number | null => {
        const slot = (event.target as Element).closest<HTMLElement>('[data-hour]');
        return slot ? Number(slot.dataset.hour) : null;
    };

    /**
     * A click in the strip or the hour body, off every item: the day opens, as its header does.
     *
     * @param {object} event The click.
     * @param {string} iso The day.
     * @returns {void}
     */
    const onClick = (event: MouseEvent, iso: string): void => {
        if (onGround && isGround(event.target)) {
            onGround(iso, hourOf(event), event.detail);
        }
    };

    /**
     * A double-click in the strip or the hour body: core's form on the day, at the hour row's hour when it is one.
     *
     * @param {object} event The double-click.
     * @param {string} iso The day.
     * @returns {void}
     */
    const onDoubleClick = (event: MouseEvent, iso: string): void => {
        if (!onCreate || !isGround(event.target)) {
            return;
        }
        event.preventDefault();
        onCreate(iso, hourOf(event));
    };

    /**
     * The pointer handlers a day's part of the strip or the body carries while a press opens the day.
     *
     * @param {string} iso The day.
     * @returns {object} The handlers.
     */
    const pressing = (iso: string) => (onGround ? {
        /**
         * A click on the day's part opens the day.
         *
         * @param {object} event The click.
         * @returns {void}
         */
        onClick: (event: MouseEvent): void => onClick(event, iso),
        onPointerEnter: hoverMark(true),
        onPointerLeave: hoverMark(false),
    } : {});

    /**
     * The pointer handlers of the hour body: a mouse points at the day and the hour row under it, nothing once it
     * leaves the body.
     *
     * @returns {object} The handlers.
     */
    const pointing = () => ({
        /**
         * A mouse over a day's column points at the day, and at the hour row under it.
         *
         * @param {object} event The pointer's arrival on an element.
         * @returns {void}
         */
        onPointerOver: (event: PointerEvent): void => {
            if (!mouse(event)) {
                return;
            }
            const column = (event.target as Element).closest<HTMLElement>('[data-region="dim-cal-weekcol"]');
            pointer.set(column?.dataset.day ? {iso: column.dataset.day, hour: hourAt(event.target)} : null);
        },
        /**
         * A mouse leaving the body points at nothing.
         *
         * @param {object} event The pointer's leave.
         * @returns {void}
         */
        onPointerLeave: (event: PointerEvent): void => {
            if (mouse(event)) {
                pointer.set(null);
            }
        },
    });

    /**
     * One hour row of a day's column: the target of a click (the day opens at it) and of a double-click (core's form,
     * while "New event" is offered), and the cell a mouse points at, lit with its hours. The row band and the lit cell
     * are the point's (point.ts); the row is aria-hidden, the pointer's look alone.
     *
     * @param {string} iso The day.
     * @param {number} hour The row's hour.
     * @returns {object} The row.
     */
    const slot = (iso: string, hour: number) => {
        const banded = pointed?.hour === hour;
        const lit = banded && pointed?.iso === iso;
        const mark = lit ? ' dim-cal__slot--pointed' : ' dim-cal__slot--band';
        return (
            <span
                key={hour}
                className={`dim-cal__slot${banded ? mark : ''}`}
                data-hour={hour}
                aria-hidden="true"
            >
                {lit ? (
                    <span className="dim-cal__slottip">
                        {rowHours(hour)}
                        {onCreate ? <i className="fa fa-plus" aria-hidden="true"></i> : null}
                    </span>
                ) : null}
            </span>
        );
    };

    /**
     * The hours an hour row covers, as the language writes them.
     *
     * @param {number} hour The row's hour.
     * @returns {string}
     */
    const rowHours = (hour: number): string => `${labels[hour]}–${labels[(hour + 1) % 24]}`;

    /**
     * A day's header button, in the grid or the agenda.
     *
     * @param {string} iso The day.
     * @param {boolean} roving Whether the Tab stop roves (the grid) or every day is a stop (the agenda).
     * @param {object} content What it shows.
     * @returns {object} The button.
     */
    const header = (iso: string, roving: boolean, content: ReactNode) => (
        <button
            type="button"
            className={`dim-cal__weekhead${iso === today ? ' dim-cal__weekhead--today' : ''}`
                + `${pointed?.iso === iso ? ' dim-cal__weekhead--pointed' : ''}`}
            tabIndex={roving && iso !== selected ? -1 : 0}
            aria-label={dayLabel(look, iso, counts.get(iso) || 0, iso === today)}
            aria-current={iso === today ? 'date' : undefined}
            data-role="day"
            data-day={iso}
            onClick={() => onOpen(iso)}
            onPointerEnter={(event: PointerEvent) => (mouse(event) ? pointer.set({iso: iso, hour: null}) : undefined)}
            onPointerLeave={(event: PointerEvent) => (mouse(event) ? pointer.set(null) : undefined)}
        >{content}</button>
    );

    /**
     * One timed item of the hour body, in its column and its share of the window.
     *
     * @param {object} laid The laid item.
     * @param {string} iso Its day.
     * @returns {object} The link.
     */
    const timed = (laid: Laid, iso: string) => {
        const item = laid.entry.item;
        const box = hourBox(laid, look.zone, FULL_DAY);
        const style = {
            ...colourStyle(item, look),
            '--dim-cal-top': `${box.top * 100}%`,
            '--dim-cal-height': `${box.height * 100}%`,
            '--dim-cal-share-left': String(box.left),
            '--dim-cal-share-width': String(box.width),
        } as CSSProperties;
        const overlapping = laid.overlaps.length > 0;
        return (
            <a
                key={itemKey(item)}
                className={`dim-cal__weekitem ${keyClass(item)}${item.timeduration > 0 ? '' : ' dim-cal__weekitem--point'}`
                    + `${overlapping ? ' dim-cal__dayitem--overlap' : ''}`}
                href={itemHref(item, look.courses, look.home)}
                style={style}
                tabIndex={-1}
                data-cal-pop=""
                data-source={item.source}
                data-id={item.id}
                data-day={iso}
                data-column={laid.column}
                data-columns={laid.columns}
            >
                {overlapping ? <span className="dim-cal__overlapmark">{look.strings.calendar_overlapmark}</span> : null}
                <span className="dim-cal__weekname">{item.name}</span>
                <span className="dim-cal__weekwhen">{whenOf(item, look)}</span>
            </a>
        );
    };

    /**
     * One item of the phone's agenda: its time, its name, and the overlap label when it overlaps.
     *
     * @param {object} entry The placed item.
     * @param {string} when Its time as the agenda says it.
     * @param {boolean} overlapping Whether it overlaps another item of the day.
     * @returns {object} The list item.
     */
    const agendaItem = (entry: Placed, when: string, overlapping: boolean) => (
        <li key={itemKey(entry.item)}>
            <a
                className={`dim-cal__dayitem dim-cal__dayitem--line ${keyClass(entry.item)}`
                    + `${overlapping ? ' dim-cal__dayitem--overlap' : ''}`}
                href={itemHref(entry.item, look.courses, look.home)}
                style={colourStyle(entry.item, look)}
                data-cal-pop=""
                data-source={entry.item.source}
                data-id={entry.item.id}
            >
                <span className="dim-cal__daywhen">{when}</span>
                <span className="dim-cal__dayname">{entry.item.name}</span>
                {overlapping ? <span className="dim-cal__overlapmark">{look.strings.calendar_overlapmark}</span> : null}
            </a>
        </li>
    );

    /**
     * One day of the phone's agenda: its header, then the strip's items covering it and its timed items by start.
     *
     * @param {string} iso The day.
     * @param {number} column Its column in the week.
     * @returns {object} The section.
     */
    const agendaDay = (iso: string, column: number) => {
        const strip = plan.strip.bars.filter((segment) => segment.start <= column && column <= segment.end)
            .sort((a, b) => a.slot - b.slot);
        const empty = !strip.length && !plan.columns[column].length;
        return (
            <section key={iso} className="dim-cal__weekagendaday" data-day={iso}>
                <h3 className="dim-cal__weekagendatitle">
                    {header(iso, false, <span>{say(iso, LONG_DAY, look.language)}</span>)}
                </h3>
                {empty ? <p className="dim-cal__dayempty">{look.strings.calendar_dayempty}</p> : (
                    <ul className="dim-cal__weekagendalist">
                        {strip.map((segment) => agendaItem(segment.placed, alldayWhen(segment.placed, look), false))}
                        {plan.columns[column].map((laid) => agendaItem(laid.entry, whenOf(laid.entry.item, look),
                            laid.overlaps.length > 0))}
                    </ul>
                )}
            </section>
        );
    };

    if (phone) {
        return (
            <div ref={root} className="dim-cal__weekview" data-region="dim-cal-week">
                <div className="dim-cal__weekagenda" data-region="dim-cal-weekagenda" aria-labelledby={captionid} role="group">
                    {days.map(agendaDay)}
                </div>
            </div>
        );
    }

    const used = plan.strip.used;
    return (
        <div ref={root} className="dim-cal__weekview" data-region="dim-cal-week">
            <div
                className="dim-cal__weekgrid"
                role="grid"
                aria-labelledby={captionid}
                data-region="dim-cal-weekgrid"
                onKeyDown={onKeyDown}
                onBlur={(event) => {
                    if (!root.current?.contains(event.relatedTarget as Node | null)) {
                        cursor.current = null;
                    }
                }}
            >
                <div className="dim-cal__weekrow dim-cal__weekheads" role="row">
                    <div className="dim-cal__weekgutter" role="presentation"></div>
                    {days.map((iso) => (
                        <div
                            key={iso}
                            className={`dim-cal__weekheadcell${isWeekend(iso) ? ' dim-cal__weekheadcell--weekend' : ''}`}
                            role="columnheader"
                        >
                            {header(iso, true, (
                                <>
                                    <span className="dim-cal__weekdayname" aria-hidden="true">
                                        {say(iso, WEEKDAY, look.language)}
                                    </span>
                                    <span className="dim-cal__weekdaynum" aria-hidden="true">{Number(iso.slice(8, 10))}</span>
                                </>
                            ))}
                        </div>
                    ))}
                </div>
                <div className="dim-cal__weekrow dim-cal__weekstrip" role="row" data-region="dim-cal-weekstrip">
                    <div className="dim-cal__weekgutter dim-cal__weekgutter--strip" role="rowheader">
                        {look.strings.calendar_allday}
                    </div>
                    <div
                        className="dim-cal__weekstripgrid"
                        role="presentation"
                        style={{gridTemplateRows: `0 repeat(${used}, 1.5rem)`}}
                    >
                        {days.map((iso, column) => (
                            <div
                                key={iso}
                                className="dim-cal__day"
                                role="gridcell"
                                data-day={iso}
                                data-cal-drop={look.movable ? iso : undefined}
                                {...pressing(iso)}
                                onDoubleClick={onCreate ? (event) => onDoubleClick(event, iso) : undefined}
                            >
                                <div
                                    className={`dim-cal__ground${isWeekend(iso) ? ' dim-cal__ground--weekend' : ''}`
                                        + `${iso === selected ? ' dim-cal__ground--selected' : ''}`}
                                    style={{gridColumn: column + 1, gridRow: '1 / -1'}}
                                    aria-hidden="true"
                                ></div>
                                {plan.strip.bars.filter((segment) => segment.start === column).map((segment) => (
                                    <Bar key={itemKey(segment.placed.item)} segment={segment} week={days} look={look} />
                                ))}
                            </div>
                        ))}
                    </div>
                </div>
                {body ? (
                    <HourScroll
                        band={plan.window || EMPTY_WINDOW}
                        busy={plan.window !== null}
                        opening={opening}
                        label={look.strings.calendar_hoursbox}
                        focusable={true}
                        role="rowgroup"
                        variant="week"
                    >
                        <div
                            className="dim-cal__weekrow dim-cal__weekhours"
                            role="row"
                            data-region="dim-cal-weekhours"
                            style={{'--dim-cal-hourcount': String(body.to - body.from)} as CSSProperties}
                            {...pointing()}
                        >
                            <div className="dim-cal__weekgutter dim-cal__weekgutter--hours" role="rowheader">
                                <span className="visually-hidden">{look.strings.calendar_timed}</span>
                                {labels.slice(body.from, body.to).map((label, hour) => (
                                    <span
                                        key={hour}
                                        className={`dim-cal__hour`
                                            + `${pointed?.hour === body.from + hour ? ' dim-cal__hour--pointed' : ''}`}
                                        aria-hidden="true"
                                    >{label}</span>
                                ))}
                            </div>
                            {days.map((iso, column) => (
                                <div
                                    key={iso}
                                    className={`dim-cal__weekcol${isWeekend(iso) ? ' dim-cal__weekcol--weekend' : ''}`
                                        + `${iso === selected ? ' dim-cal__weekcol--selected' : ''}`
                                        + `${pointed?.iso === iso ? ' dim-cal__weekcol--pointed' : ''}`}
                                    role="gridcell"
                                    data-region="dim-cal-weekcol"
                                    data-day={iso}
                                    onClick={onGround ? (event) => onClick(event, iso) : undefined}
                                    onDoubleClick={onCreate ? (event) => onDoubleClick(event, iso) : undefined}
                                >
                                    {hours(body.from, body.to).map((hour) => slot(iso, hour))}
                                    {line !== null && line.column === column ? (
                                        <span
                                            className="dim-cal__now"
                                            style={{'--dim-cal-top': `${line.share * 100}%`} as CSSProperties}
                                            aria-hidden="true"
                                            data-region="dim-cal-now"
                                        ></span>
                                    ) : null}
                                    {plan.columns[column].map((laid) => timed(laid, iso))}
                                </div>
                            ))}
                        </div>
                    </HourScroll>
                ) : null}
            </div>
            {!plan.window && !plan.strip.bars.length ? (
                <p className="dim-cal__dayempty" data-region="dim-cal-weekempty">{look.strings.calendar_weekempty}</p>
            ) : null}
        </div>
    );
};

export default WeekGrid;
