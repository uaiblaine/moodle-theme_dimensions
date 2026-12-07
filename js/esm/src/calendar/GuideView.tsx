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
 * The Guide view: one day as a programme guide, its rows against a time axis (docs/calendar/channels/STUDY.md, 12).
 *
 * - Its controls: "Group by" (the fleet Design System's menu, menu.md: by course or by category), the zoom (its
 *   segmented control, segmented-control.md: the hours the width shows) and a half-hour back, now (today only) and a
 *   half-hour ahead. The grouping and the zoom are the page's navigation (`onGroup`, `onZoom`), never saved.
 * - The rows are guide.ts's: each item a bar (with a duration), a point (none: a diamond) or a band (the whole day, at
 *   the top of its row), coloured by its key (look.ts keyClass(), colourStyle()), drawn in its state by the clock: ended
 *   grey, now white with its progress along its foot, later white. A navy line is now, named on the axis. By category
 *   each category is a section a button folds.
 * - The axis scrolls in the shared scroller (TrailScroll.tsx), the rows' names held still: a unit is a quarter of an
 *   hour, its width the frame's over the zoom's hours (guide.ts unitPx()), handed to the scroller as its scale. The
 *   scroller opens on now on today, else on the day's first timed item, or the morning without one (guide.ts openingUnit()).
 * - An item is a link to its own page; a press, Enter or Space opens the page's popover (the delegated listener on
 *   data-cal-pop, Calendar.tsx). One item of the grid is a Tab stop; the arrows move between the items, Left and Right
 *   along a row, Up and Down to the nearest row's item nearest in time (guide.ts moveInGuide()). A fold is a Tab stop.
 * - The clock is the server's now, kept by the skew to the browser's, ticking every minute while the page is visible.
 *
 * Its one ResizeObserver watches the frame it is drawn in and reports the frame's width alone, the grids' rule
 * (MonthGrid.tsx PHONE): the phone decision, and the unit's width. Nothing else is measured here; the scroller's reads
 * are TrailScroll's.
 *
 * @module     theme_dimensions/calendar/GuideView
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Fragment, useEffect, useMemo, useRef, useState} from 'react';
import type {CSSProperties, KeyboardEvent, MutableRefObject} from 'react';
import {keyLabel} from './EventTypes';
import {
    DEFAULT_FRAME,
    GUIDE_ZOOMS,
    NOW_INSET,
    STEP_UNITS,
    UNIT,
    UNITS,
    TITLED_PX,
    axisLabel,
    labelStep,
    momentLabel,
    momentOf,
    moveInGuide,
    nowMinutes,
    boxOf,
    openingUnit,
    rowsOf,
    scaleOf,
    sectionsOf,
    unitPx,
} from './guide';
import type {GuideCursor, GuideNav, GuideZoom, Grouping, Row, Section, Slot} from './guide';
import type {Placed} from './layout';
import {colourStyle, keyClass, whenOf} from './look';
import type {Look} from './look';
import {itemHref} from './model';
import {fill} from './strings';
import type {Strings} from './strings';
import TrailScroll from './TrailScroll';
import type {ScrollControl, Shift} from './TrailScroll';

/** What the toolbar asks of the view: now, false when the day shown is not today. */
export type GuideControl = {now: () => boolean};

/** What the view is handed. */
type GuideViewProps = {
    look: Look,
    iso: string,
    placed: Placed[],
    today: string,
    now: number,
    captionid: string,
    nav: GuideNav,
    control?: MutableRefObject<GuideControl | null>,
    onGroup: (group: Grouping) => void,
    onZoom: (zoom: GuideZoom) => void,
    onWidth: (width: number) => void,
};

/** The scroller's days never move: the Guide holds one day. */
const STILL: Shift = {key: 0, days: 0};

/** A row as drawn: its place among the rows drawn and its items in the arrows' order. */
type Drawn = {row: Row, at: number, stops: Slot[]};

/**
 * A grouping's name in the menu.
 *
 * @param {object} strings The page's strings.
 * @param {string} group The grouping.
 * @returns {string}
 */
const groupName = (strings: Strings, group: Grouping): string =>
    (group === 'category' ? strings.calendar_guidegroupcategory : strings.calendar_guidegroupcourse);

/**
 * A zoom's name on its button.
 *
 * @param {object} strings The page's strings.
 * @param {string} zoom The zoom.
 * @returns {string}
 */
const zoomName = (strings: Strings, zoom: GuideZoom): string => {
    if (zoom === '3h') {
        return strings.calendar_guidezoom3h;
    }
    return zoom === '24h' ? strings.calendar_guidezoom24h : strings.calendar_guidezoom5h;
};

/**
 * A row's items in the arrows' order: its bands first (the event course's ground, then the whole-day items), then its
 * bars and points by start, then by lane.
 *
 * @param {object} row The row.
 * @returns {Array}
 */
const stopsOf = (row: Row): Slot[] => [
    ...(row.ground ? [row.ground] : []),
    ...row.bands,
    ...[...row.slots].sort((a, b) => a.from - b.from || a.lane - b.lane),
];

/** What the grouping menu is handed. */
type GroupMenuProps = {strings: Strings, group: Grouping, onGroup: (group: Grouping) => void};

/** The groupings, in the menu's order. */
const GROUPINGS: Grouping[] = ['course', 'category'];

/**
 * "Group by": a button that opens a menu of the two groupings, the chosen one ticked (menu.md). Escape or a press
 * outside closes it and the focus goes back to the button; the arrows wrap, Home and End go to the ends.
 *
 * @param {object} props See GroupMenuProps.
 * @returns {object}
 */
const GroupMenu = ({strings, group, onGroup}: GroupMenuProps) => {
    const [open, setOpen] = useState<boolean>(false);
    const wrap = useRef<HTMLDivElement | null>(null);
    const trigger = useRef<HTMLButtonElement | null>(null);

    // While it is open a press outside closes it; the focus stays where the press put it.
    useEffect(() => {
        if (!open) {
            return undefined;
        }
        /**
         * Close on a press outside the menu and its button.
         *
         * @param {object} event The press.
         * @returns {void}
         */
        const outside = (event: Event): void => {
            if (wrap.current && event.target instanceof Node && !wrap.current.contains(event.target)) {
                setOpen(false);
            }
        };
        document.addEventListener('pointerdown', outside);
        // The chosen item takes the focus as the menu opens.
        wrap.current?.querySelector<HTMLElement>('[role="menuitemradio"][aria-checked="true"]')?.focus();
        return () => document.removeEventListener('pointerdown', outside);
    }, [open]);

    /**
     * Close, the focus back on the button.
     *
     * @returns {void}
     */
    const close = (): void => {
        setOpen(false);
        trigger.current?.focus();
    };

    /**
     * The menu's keys: the arrows wrap, Home and End, Escape closes, Tab closes and moves on.
     *
     * @param {object} event The key press.
     * @returns {void}
     */
    const onKey = (event: KeyboardEvent<HTMLUListElement>): void => {
        const items = [...event.currentTarget.querySelectorAll<HTMLElement>('[role="menuitemradio"]')];
        const at = items.indexOf(document.activeElement as HTMLElement);
        let next = -1;
        switch (event.key) {
            case 'ArrowDown':
                next = (at + 1) % items.length;
                break;
            case 'ArrowUp':
                next = (at - 1 + items.length) % items.length;
                break;
            case 'Home':
                next = 0;
                break;
            case 'End':
                next = items.length - 1;
                break;
            case 'Escape':
                event.preventDefault();
                event.stopPropagation();
                close();
                return;
            case 'Tab':
                setOpen(false);
                return;
            default:
                return;
        }
        event.preventDefault();
        items[next]?.focus();
    };

    return (
        <div className="dim-cal__guidemenu" ref={wrap} data-region="dim-cal-guidegroup">
            <button
                ref={trigger}
                type="button"
                className="dim-cal__guidetrigger"
                aria-haspopup="menu"
                aria-expanded={open}
                aria-controls="dim-cal-guidegroupmenu"
                data-action="dim-cal-guidegroup"
                onClick={() => setOpen((was) => !was)}
                onKeyDown={(event) => {
                    if (event.key === 'ArrowDown' && !open) {
                        event.preventDefault();
                        setOpen(true);
                    }
                }}
            >
                <span className="dim-cal__guidetriggerlabel">{strings.calendar_guidegroup}</span>
                <span className="dim-cal__guidetriggervalue">{groupName(strings, group)}</span>
                <i className="fa fa-chevron-down" aria-hidden="true"></i>
            </button>
            {open ? (
                <ul
                    className="dim-cal__guidemenulist"
                    id="dim-cal-guidegroupmenu"
                    role="menu"
                    aria-label={strings.calendar_guidegroup}
                    onKeyDown={onKey}
                >
                    {GROUPINGS.map((one) => (
                        <li key={one} role="none">
                            <button
                                type="button"
                                role="menuitemradio"
                                className="dim-cal__guidemenuitem"
                                aria-checked={one === group}
                                tabIndex={-1}
                                data-group={one}
                                onClick={() => {
                                    close();
                                    if (one !== group) {
                                        onGroup(one);
                                    }
                                }}
                            >
                                <span>{groupName(strings, one)}</span>
                                {one === group ? <i className="fa fa-check" aria-hidden="true"></i> : null}
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}
        </div>
    );
};

/**
 * The view.
 *
 * @param {object} props See GuideViewProps.
 * @returns {object} The region.
 */
const GuideView = ({look, iso, placed, today, now, captionid, nav, control, onGroup, onZoom, onWidth}: GuideViewProps) => {
    const root = useRef<HTMLElement | null>(null);
    const width = useRef<(width: number) => void>(onWidth);
    width.current = onWidth;
    const scroller = useRef<ScrollControl | null>(null);
    // The first unit in view, as the scroller last told it: the half-hour moves start from it.
    const first = useRef<number>(0);
    // The server's now less the browser's: the clock is the server's, moved on by the browser's.
    const skew = useRef<number>(now - Math.floor(Date.now() / 1000));
    const [clock, setClock] = useState<number>(now);
    const [frame, setFrame] = useState<number>(DEFAULT_FRAME);
    const [cursor, setCursor] = useState<GuideCursor | null>(null);
    const [folded, setFolded] = useState<string[]>([]);
    const strings = look.strings;

    useEffect(() => {
        const element = root.current?.parentElement || null;
        if (!element || typeof ResizeObserver === 'undefined') {
            return undefined;
        }
        const observer = new ResizeObserver((entries) => {
            entries.forEach((entry) => {
                // The frame's width alone: it does not depend on what the view holds.
                if (entry.target === element && entry.contentRect.width > 0) {
                    width.current(entry.contentRect.width);
                    setFrame(entry.contentRect.width);
                }
            });
        });
        observer.observe(element);
        return () => observer.disconnect();
    }, []);

    // The clock moves on every minute while the page is seen, and at once when it is seen again.
    useEffect(() => {
        /**
         * Read the clock, when the page is seen.
         *
         * @returns {void}
         */
        const tick = (): void => {
            if (document.visibilityState === 'visible') {
                setClock(Math.floor(Date.now() / 1000) + skew.current);
            }
        };
        const timer = setInterval(tick, 60000);
        document.addEventListener('visibilitychange', tick);
        return () => {
            clearInterval(timer);
            document.removeEventListener('visibilitychange', tick);
        };
    }, []);

    // Another day: the keyboard starts again from its first item.
    useEffect(() => setCursor(null), [iso]);

    const input = {
        placed: placed,
        iso: iso,
        zone: look.zone,
        now: clock,
        courses: look.courses,
        categories: look.categories,
        strings: strings,
        language: look.language,
    };
    const rows = useMemo(() => rowsOf(input), [placed, iso, look.zone, clock, look.courses, look.categories, strings]);
    const sections = useMemo(() => sectionsOf(rows, nav.group, input), [rows, nav.group]);
    const unit = unitPx(frame, nav.zoom);
    const step = labelStep(unit);
    const minutes = nowMinutes(iso, clock, look.zone);
    const nowunit = minutes === null ? -1 : Math.min(UNITS - 1, Math.floor(minutes / UNIT));
    const opening = openingUnit(iso, today, clock, look.zone, rows);

    // The rows drawn, in order, each with its items in the arrows' order: a section's head row, then its rows unfolded.
    const drawn: Drawn[] = [];
    const placedrows = new Map<string, Drawn>();
    sections.forEach((section) => {
        const heads = nav.group === 'category' ? [section.head] : [];
        const listed = folded.includes(section.id) ? [] : section.rows;
        [...heads, ...listed].forEach((row, index) => {
            const empty: Row = {
                id: `head:${section.id}`,
                kind: 'category',
                name: section.name,
                slots: [],
                bands: [],
                ground: null,
                lanes: 1,
                keys: [],
                count: 0,
            };
            const one = row || (index === 0 && nav.group === 'category' ? empty : null);
            if (one) {
                const entry = {row: one, at: drawn.length, stops: stopsOf(one)};
                drawn.push(entry);
                placedrows.set(`${section.id}|${one.id}`, entry);
            }
        });
    });
    const stops = drawn.map((entry) => entry.stops.map((slot) => slot.from));
    const firststop = drawn.find((entry) => entry.stops.length > 0);
    // The Tab stop: the keyboard's place while it is still drawn, else the first item.
    let active: GuideCursor | null = firststop ? {row: firststop.at, index: 0} : null;
    if (cursor && stops[cursor.row] && cursor.index < stops[cursor.row].length) {
        active = cursor;
    }

    /**
     * Scroll to now, half an hour of it before the start of the view, on today.
     *
     * @returns {boolean} Whether the day shown is today.
     */
    const toNow = (): boolean => {
        if (minutes === null) {
            return false;
        }
        scroller.current?.go({kind: 'day', index: Math.max(0, nowunit - NOW_INSET)});
        return true;
    };
    if (control) {
        control.current = {now: toNow};
    }

    /**
     * Move the view by half-hours, from the first unit in view.
     *
     * @param {number} direction -1 back, 1 ahead.
     * @returns {void}
     */
    const move = (direction: number): void => {
        scroller.current?.go({kind: 'day', index: Math.max(0, Math.min(UNITS - 1, first.current + direction * STEP_UNITS))});
    };

    /**
     * The arrows over the grid's items: the next item is focused and becomes the Tab stop.
     *
     * @param {object} event The key press.
     * @returns {void}
     */
    const onGridKey = (event: KeyboardEvent<HTMLDivElement>): void => {
        const target = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-guide-row]') : null;
        if (!target) {
            return;
        }
        const at = {row: Number(target.dataset.guideRow), index: Number(target.dataset.guideIndex)};
        const next = moveInGuide(event.key, at, stops);
        if (!next) {
            return;
        }
        event.preventDefault();
        setCursor(next);
        root.current?.querySelector<HTMLElement>(`[data-guide-row="${next.row}"][data-guide-index="${next.index}"]`)?.focus();
    };

    /**
     * One item of a row: a bar, a point or a band, a link that opens the popover.
     *
     * @param {object} entry The row drawn.
     * @param {object} slot The item.
     * @param {number} index Its place in the row's stops.
     * @returns {object}
     */
    const item = (entry: Drawn, slot: Slot, index: number) => {
        const it = slot.entry.item;
        const moment = momentOf(it, clock);
        const box = boxOf(slot, unit);
        const ground = slot === entry.row.ground;
        const titled = slot.kind === 'band' || box.length * unit >= TITLED_PX;
        const label = fill(strings.calendar_guidebar, {
            name: it.name,
            row: entry.row.name,
            span: whenOf(it, look),
            state: momentLabel(moment, strings),
        });
        const stop = active !== null && active.row === entry.at && active.index === index;
        const style = {
            ...colourStyle(it, look),
            '--dim-cal-guide-at': String(box.at),
            '--dim-cal-guide-len': String(box.length),
            '--dim-cal-guide-lane-at': String(slot.kind === 'band' ? 0 : slot.lane),
            '--dim-cal-guide-band': String(ground ? 0 : entry.row.bands.indexOf(slot) + (entry.row.ground ? 1 : 0)),
            '--dim-cal-guide-progress': moment.progress.toFixed(3),
        } as CSSProperties;
        return (
            <a
                key={`${it.source}-${it.id}`}
                className={`dim-cal__guideitem dim-cal__guideitem--${slot.kind} dim-cal__guideitem--${moment.state} `
                    + keyClass(it) + (ground ? ' dim-cal__guideitem--ground' : '')
                    + (titled ? '' : ' dim-cal__guideitem--bare')}
                href={itemHref(it, look.courses, look.home)}
                style={style}
                tabIndex={stop ? 0 : -1}
                aria-label={label}
                data-cal-item=""
                data-cal-pop=""
                data-source={it.source}
                data-id={it.id}
                data-state={moment.state}
                data-guide-row={entry.at}
                data-guide-index={index}
                onFocus={() => setCursor({row: entry.at, index: index})}
            >
                {slot.kind === 'point' ? <span className="dim-cal__guidediamond" aria-hidden="true"></span> : null}
                {titled ? (
                    <span className="dim-cal__guidetitle" aria-hidden="true">
                        <span className="dim-cal__guidename">{it.name}</span>
                        {slot.kind === 'bar' ? <span className="dim-cal__guidetime">{whenOf(it, look)}</span> : null}
                    </span>
                ) : null}
            </a>
        );
    };

    /**
     * A row: its name held still, then its items over the day. A section's head row is named by its section (its
     * category, or "Site and mine") and carries the fold.
     *
     * @param {object} entry The row drawn.
     * @param {object|null} section The section whose head it is, with its fold, or null.
     * @returns {object}
     */
    const row = (entry: Drawn, section: Section | null) => {
        const bands = entry.row.bands.length + (entry.row.ground ? 1 : 0);
        const meta = [
            ...entry.row.keys.map((key) => keyLabel(strings, key)),
            ...(entry.row.count > 0 ? [entry.row.count === 1 ? strings.calendar_guidecount_one
                : fill(strings.calendar_guidecount_many, entry.row.count)] : []),
        ].join(' · ');
        const open = section ? !folded.includes(section.id) : true;
        return (
            <div
                key={entry.row.id}
                role="row"
                className={'dim-cal__guiderow' + (section ? ' dim-cal__guiderow--section' : '')}
                data-region="dim-cal-guiderow"
                data-row={entry.row.id}
                style={{'--dim-cal-guide-lanes': String(entry.row.lanes), '--dim-cal-guide-bands': String(bands)} as CSSProperties}
            >
                <div role="rowheader" className="dim-cal__guidelabel">
                    {section && section.rows.length > 0 ? (
                        <button
                            type="button"
                            className={'dim-cal__guidefold' + (open ? '' : ' collapsed')}
                            aria-expanded={open}
                            aria-controls={`dim-cal-guidesection-${section.id.replace(/[^a-z0-9]/gi, '-')}`}
                            aria-label={section.name}
                            data-action="dim-cal-guidefold"
                            onClick={() => setFolded((was) => (was.includes(section.id)
                                ? was.filter((id) => id !== section.id) : [...was, section.id]))}
                        >
                            <i className="fa fa-chevron-down" aria-hidden="true"></i>
                        </button>
                    ) : null}
                    <span className="dim-cal__guidelabeltext">
                        <span className="dim-cal__guiderowname">{section ? section.name : entry.row.name}</span>
                        {meta !== '' ? <span className="dim-cal__guiderowmeta">{meta}</span> : null}
                    </span>
                </div>
                <div role="gridcell" className="dim-cal__guidetrack">
                    {entry.stops.map((slot, index) => item(entry, slot, index))}
                </div>
            </div>
        );
    };

    /**
     * The scroller's grid: the axis, then the sections.
     *
     * @returns {object}
     */
    const grid = () => (
        <TrailScroll
            days={UNITS}
            todayat={nowunit}
            openat={0}
            opening={iso}
            shift={STILL}
            zoom={scaleOf(unit)}
            start={opening}
            control={scroller}
            onView={(one) => {
                first.current = one;
            }}
            onSettle={(one) => {
                first.current = one;
            }}
            strings={{...strings, 'calendar_trailearlier': strings.calendar_guideearlier,
                'calendar_traillater': strings.calendar_guidelater}}
        >
            <div
                className="dim-cal__guidegrid"
                role="grid"
                aria-labelledby={captionid}
                data-region="dim-cal-guidegrid"
                onKeyDown={onGridKey}
            >
                <div role="rowgroup">
                    <div role="row" className="dim-cal__guiderow dim-cal__guiderow--head">
                        <div role="columnheader" className="dim-cal__guidelabel dim-cal__guideheading">
                            {groupName(strings, nav.group)}
                        </div>
                        <div role="columnheader" className="dim-cal__guideaxis">
                            <span className="visually-hidden">{strings.calendar_guidetime}</span>
                            {Array.from({length: UNITS / 2}, (unused, half) => half * 2).map((index) => (
                                <span
                                    key={index}
                                    className="dim-cal__guidetick"
                                    aria-hidden="true"
                                    style={{'--dim-cal-guide-at': String(index)} as CSSProperties}
                                >{index % step === 0 ? axisLabel(index, look.language) : ''}</span>
                            ))}
                            {minutes !== null ? (
                                <span
                                    className="dim-cal__guidenowpill"
                                    data-region="dim-cal-guidenow"
                                    style={{'--dim-cal-guide-at': String(minutes / UNIT)} as CSSProperties}
                                >{fill(strings.calendar_guidenowat, look.zone.time(clock))}</span>
                            ) : null}
                        </div>
                    </div>
                </div>
                {sections.map((section) => {
                    const head = nav.group === 'category'
                        ? placedrows.get(`${section.id}|${section.head ? section.head.id : `head:${section.id}`}`) : undefined;
                    const listed = folded.includes(section.id) ? [] : section.rows;
                    return (
                        <Fragment key={section.id || 'rows'}>
                            {head ? <div role="rowgroup">{row(head, section)}</div> : null}
                            <div role="rowgroup" id={`dim-cal-guidesection-${section.id.replace(/[^a-z0-9]/gi, '-')}`}>
                                {listed.map((one) => {
                                    const entry = placedrows.get(`${section.id}|${one.id}`);
                                    return entry ? row(entry, null) : null;
                                })}
                            </div>
                        </Fragment>
                    );
                })}
                {minutes !== null ? (
                    <span
                        className="dim-cal__guidenowline"
                        aria-hidden="true"
                        style={{'--dim-cal-guide-at': String(minutes / UNIT)} as CSSProperties}
                    ></span>
                ) : null}
            </div>
        </TrailScroll>
    );

    return (
        <section
            ref={root}
            className="dim-cal__guide"
            role="region"
            aria-labelledby={captionid}
            data-region="dim-cal-guide"
            style={{'--dim-cal-trail-day': `${unit.toFixed(3)}px`, '--dim-cal-trail-days': String(UNITS)} as CSSProperties}
        >
            <div className="dim-cal__guidebar" data-region="dim-cal-guidebar">
                <GroupMenu strings={strings} group={nav.group} onGroup={onGroup} />
                <div className="dim-cal__guidezoom" role="group" aria-label={strings.calendar_guidezoom}>
                    {GUIDE_ZOOMS.map((one) => (
                        <button
                            key={one}
                            type="button"
                            className="dim-cal__guidezoomcell"
                            aria-pressed={one === nav.zoom}
                            data-action={`dim-cal-guidezoom-${one}`}
                            onClick={() => (one === nav.zoom ? undefined : onZoom(one))}
                        >{zoomName(strings, one)}</button>
                    ))}
                </div>
                <span className="dim-cal__spacer"></span>
                <button
                    type="button"
                    className="btn btn-secondary dim-cal__guidestep"
                    data-action="dim-cal-guideback"
                    aria-label={strings.calendar_guideback}
                    onClick={() => move(-1)}
                >
                    <i className="fa fa-chevron-left" aria-hidden="true"></i>
                    <span aria-hidden="true">{strings.calendar_guidestep}</span>
                </button>
                {minutes !== null ? (
                    <button
                        type="button"
                        className="btn btn-secondary dim-cal__guidestep"
                        data-action="dim-cal-guidenow"
                        onClick={toNow}
                    >{strings.calendar_guidenow}</button>
                ) : null}
                <button
                    type="button"
                    className="btn btn-secondary dim-cal__guidestep"
                    data-action="dim-cal-guideahead"
                    aria-label={strings.calendar_guideahead}
                    onClick={() => move(1)}
                >
                    <span aria-hidden="true">{strings.calendar_guidestep}</span>
                    <i className="fa fa-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
            {drawn.some((entry) => entry.stops.length > 0) ? grid() : (
                <p className="dim-cal__empty" data-region="dim-cal-guideempty">{strings.calendar_guideempty}</p>
            )}
        </section>
    );
};

export default GuideView;
