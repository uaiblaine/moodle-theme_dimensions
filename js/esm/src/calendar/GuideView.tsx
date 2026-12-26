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
 * - Its controls: "Group by" (the fleet Design System's menu, menu.md: by course or by category, and by host or by room
 *   over an answer with lenses, a holder's), the zoom (its
 *   segmented control, segmented-control.md: the hours the width shows) and a half-hour back, now (today only) and a
 *   half-hour ahead. The grouping and the zoom are the page's navigation (`onGroup`, `onZoom`), never saved.
 * - The rows are guide.ts's: each item a bar (with a duration), a point (none: a diamond) or a band (the whole day, at
 *   the top of its row), coloured by its key (look.ts keyClass(), colourStyle()), drawn in its state by the clock: ended
 *   grey, now white with its progress along its foot, later white. A navy line is now, named on the axis. By category
 *   each category is a section a button folds; by room "No room" is one too, folded at first.
 * - The lenses (`lenses`, a holder's Guide answer's: local\calendar\lenses): by host a row per host and "No host", an
 *   item of several contacts in each of their rows marked shared; by room a row per room with its kind. In every
 *   grouping a session that clashes with another on a counted host or a room carries the conflict mark, its count in
 *   its name and in its row's meta. Host and Room over an answer without lenses draw the reader's default (guide.ts
 *   drawnGrouping()).
 * - The axis scrolls in the shared scroller (TrailScroll.tsx), the rows' names held still: a unit is a quarter of an
 *   hour, its width the frame's over the zoom's hours (guide.ts unitPx()), handed to the scroller as its scale. The
 *   scroller opens on now on today, else on the day's first timed item, or the morning without one (guide.ts openingUnit()).
 * - For a holder of the Guide's capability the day also holds the courses the service added (`added`); when the answer
 *   was cut, a line above the grid says how many of how many and, while the total is within guide.ts GUIDE_ALL and
 *   "Load all" was not pressed (`all`), offers it (`onLoadAll`, a link button: design system action-button.md).
 * - An item is a link to its own page; a press, Enter or Space opens the page's popover (the delegated listener on
 *   data-cal-pop, Calendar.tsx). One item of the grid is a Tab stop; the arrows move between the items, Left and Right
 *   along a row, Up and Down to the nearest row's item nearest in time (guide.ts moveInGuide()). A fold is a Tab stop.
 * - The clock is the server's now, kept by the skew to the browser's, ticking every minute while the page is visible.
 * - A room with no known end (guide.ts isRoom()) is a round mark in its row's first lane, open from its opening on. Its
 *   marks are placed by guide.ts roomMarks() against the scroller's position, which TrailScroll hands over on each of
 *   its paints (`onLeft`, from the measure it took) and this view takes once per animation frame, only on a day with
 *   rooms: a mark whose opening scrolled out stands dashed after the names. A pointer (not a finger) or the focus
 *   resting on a mark for INTENT_DELAY tells the page (`onRoomIntent`), which asks for the room's access data.
 * - A legend under the grid names its marks: under the default colouring the four event types' colours (kinds.ts), then
 *   a bar, an open room, a deadline, now, on air and, for a holder of the Guide's capability, should be on air.
 * - On today the live status (live.ts) is asked every minute while the page is seen, for the items drawn that the clock
 *   has on now (`liveAsk`, the page's; none, no request): an item is drawn live only from its provider's fact, should be
 *   live only from the server's alert (live.ts merge()), with a count of those in its row's meta. The occupied rooms
 *   with no schedule stand in an "Off schedule" lane at the top of their course's row, or of a row of their own when the
 *   course has none that day. A polite live region says "Now 16:19, 3 live" when the number of live items changes; an
 *   answer three minutes old after a failure is no longer applied, and a line says since when. The page is told every
 *   state (`onLive`), for the popover's line.
 *
 * - The axis names the time every labelStep() units, from the hour up as short whole hours; the half hours between
 *   are unnamed ticks. A pointer (not a finger) over the hours draws a ruler: a hairline down the rows and a pill on the
 *   axis with the time under it, to the minute.
 *
 * - The card has a height of its own, the window's less the header (scss/calendar.scss --dim-cal-guide-height), and the
 *   rows scroll inside it: the axis and the names column stay put by CSS sticky alone, and by category the head of the
 *   section in view until the next one pushes it up. The page scrolls only to reach its footer. The legend is the
 *   card's footer, under what scrolls, so it is always in view.
 * - A row with items out of the hours in view says so at its edges, "‹ 2 before" and "1 after ›" (guide.ts outside()),
 *   each a button that scrolls to the nearest of them; they go as the items come into view.
 * - A day with nothing to draw is an empty state (empty-state.md): "Nothing live on <day>", what the view shows, and
 *   with filters on a button that clears them. The next day with events is not offered: the answer holds this day only.
 *
 * Its one ResizeObserver watches the frame it is drawn in and reports the frame's width alone, the grids' rule
 * (MonthGrid.tsx PHONE): the phone decision, and the unit's width. The ruler reads the grid's box once per frame of a
 * moving pointer, and writes its place and time straight to the page. Nothing else is measured here; the scroller's
 * reads are TrailScroll's.
 *
 * @module     theme_dimensions/calendar/GuideView
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useMemo, useRef, useState} from 'react';
import type {CSSProperties, KeyboardEvent, MutableRefObject, PointerEvent, ReactNode} from 'react';
import {keyLabel} from './EventTypes';
import {NO_LIVE, Poller, announcement, asked, factsOf, merge, watched} from './live';
import type {LiveAnswer, LiveFact, LiveState, OffRoom, Shown} from './live';
import {
    DEFAULT_FRAME,
    GUIDE_ZOOMS,
    INTENT_DELAY,
    LABEL_PX,
    NOW_INSET,
    ROOM_GAP,
    ROOM_INSET,
    ROOM_PX,
    STEP_UNITS,
    DAY_MINUTES,
    UNIT,
    UNITS,
    TITLED_PX,
    addedNote,
    axisLabel,
    clockLabel,
    conflictsOf,
    defaultGrouping,
    drawnGrouping,
    lensIndex,
    labelStep,
    momentLabel,
    moveInGuide,
    nowMinutes,
    boxOf,
    cmidOf,
    openingUnit,
    outside,
    roomMarks,
    rowsOf,
    scaleOf,
    sectionsOf,
    slotMomentOf,
    unitPx,
} from './guide';
import type {GuideCursor, GuideNav, GuideZoom, Grouping, Moment, Outside, RoomMark, Row, Section, Slot} from './guide';
import type {Placed} from './layout';
import {say} from '../daterange/calendar';
import {pagePress} from '../filterline/press';
import {colourStyle, keyClass, whenOf} from './look';
import type {Look} from './look';
import {KINDS, kindLabel} from './kinds';
import {itemHref, safeHref} from './model';
import type {Added, Item, Lenses, RoomKind} from './model';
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
    added?: Added,
    all?: boolean,
    onLoadAll?: () => void,
    onWidth: (width: number) => void,
    onRoomIntent?: (item: Item) => void,
    holder?: boolean,
    lenses?: Lenses,
    liveAsk?: (cmids: number[]) => Promise<LiveAnswer>,
    onLive?: (state: LiveState) => void,
    scope?: string,
    filters?: ReactNode,
    onClear?: () => void,
};

/** The scroller's position as this view last took it, and who draws by it: the rows' room lanes. */
type Position = {left: number, frame: number, listeners: Set<(left: number) => void>};

/** The ruler's state: the pointer's last x (null away from the hours), the frame booked, the unit and language. */
type Hover = {x: number | null, frame: number, unit: number, language: string | undefined};

/**
 * What a room's mark says beside it when it opened before the hours in view: "Open since 10:00" (its time is off the
 * screen). Nothing for any other mark.
 *
 * @param {object|null} mark The room's place, or null for an item that is no room.
 * @param {object} it The item.
 * @param {object} look The page's look.
 * @returns {object|null}
 */
const roomSince = (mark: RoomMark | null, it: Item, look: Look): ReactNode => (mark !== null && mark.stuck ? (
    <span className="dim-cal__guideroomsince" aria-hidden="true">
        {fill(look.strings.calendar_guideroomsince, look.zone.time(it.timestart))}
    </span>
) : null);

/**
 * The minute of the day under a pointer's x, from the grid's box: past the names column, along the hours, from the
 * right in a right-to-left page. Negative over the names.
 *
 * @param {HTMLElement} grid The grid.
 * @param {number} x The pointer's clientX.
 * @param {number} unit A unit's width, in px.
 * @returns {number}
 */
const rulerMinutes = (grid: HTMLElement, x: number, unit: number): number => {
    const box = grid.getBoundingClientRect();
    const from = grid.closest('[dir="rtl"]') ? box.right - x : x - box.left;
    return Math.floor((from - LABEL_PX) / unit * UNIT);
};

/** A room of a row: its slot and its place in the row's stops. */
type RoomStop = {slot: Slot, index: number};

/** What a row's room lane is handed. */
type RoomLaneProps = {
    rooms: RoomStop[],
    position: MutableRefObject<Position>,
    unit: number,
    draw: (room: RoomStop, mark: RoomMark) => ReactNode,
};

/**
 * A row's room marks, placed by the scroller's position (guide.ts roomMarks()): the lane follows the position this
 * view takes once per frame, and re-renders alone.
 *
 * @param {object} props See RoomLaneProps.
 * @returns {object}
 */
const RoomLane = ({rooms, position, unit, draw}: RoomLaneProps) => {
    const [left, setLeft] = useState<number>(position.current.left);
    useEffect(() => {
        const listeners = position.current.listeners;
        listeners.add(setLeft);
        setLeft(position.current.left);
        return () => {
            listeners.delete(setLeft);
        };
    }, [position]);
    const marks = roomMarks(rooms.map((room) => room.slot.from / UNIT * unit), left, LABEL_PX, UNITS * unit, ROOM_PX, ROOM_GAP,
        ROOM_INSET);
    return <>{rooms.map((room, index) => draw(room, marks[index]))}</>;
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
const groupName = (strings: Strings, group: Grouping): string => {
    switch (group) {
        case 'category':
            return strings.calendar_guidegroupcategory;
        case 'host':
            return strings.calendar_guidegrouphost;
        case 'room':
            return strings.calendar_guidegrouproom;
        default:
            return strings.calendar_guidegroupcourse;
    }
};

/**
 * A room's kind, in its row's meta.
 *
 * @param {object} strings The page's strings.
 * @param {string} kind The kind.
 * @returns {string}
 */
const roomKindName = (strings: Strings, kind: RoomKind): string => {
    if (kind === 'zoom') {
        return strings.calendar_guideroomkindzoom;
    }
    return kind === 'meet' ? strings.calendar_guideroomkindmeet : strings.calendar_guideroomkindplace;
};

/**
 * How many conflicts, in a row's meta and an item's name.
 *
 * @param {object} strings The page's strings.
 * @param {number} count The count, at least 1.
 * @returns {string}
 */
const conflictsLabel = (strings: Strings, count: number): string =>
    (count === 1 ? strings.calendar_guideconflicts_one : fill(strings.calendar_guideconflicts_many, count));

/**
 * What the lenses add to an item's name: how many other hosts' rows it also stands in, and how many sessions it clashes
 * with.
 *
 * @param {object} strings The page's strings.
 * @param {object} slot The item.
 * @param {number} clashes How many sessions it clashes with.
 * @returns {Array} Plain parts, none without either.
 */
const lensParts = (strings: Strings, slot: Slot, clashes: number): string[] => {
    const parts: string[] = [];
    if (slot.shared) {
        parts.push(slot.shared === 1 ? strings.calendar_guideshared_one : fill(strings.calendar_guideshared_many, slot.shared));
    }
    if (clashes > 0) {
        parts.push(conflictsLabel(strings, clashes));
    }
    return parts;
};

/**
 * What the lenses add to a row's meta: a room's kind first, then how many of its items clash.
 *
 * @param {object} strings The page's strings.
 * @param {object} row The row.
 * @returns {Array} The kind (or nothing) and the conflicts (or nothing).
 */
const lensMeta = (strings: Strings, row: Row): {kind: string[], conflicts: string[]} => ({
    kind: row.room ? [roomKindName(strings, row.room)] : [],
    conflicts: row.conflicts ? [conflictsLabel(strings, row.conflicts)] : [],
});

/**
 * An item's lens marks: the conflict mark, and the shared mark in a host's row.
 *
 * @param {object} props The item's slot and whether it clashes.
 * @returns {object}
 */
const LensMarks = ({slot, clashes}: {slot: Slot, clashes: boolean}) => (
    <>
        {clashes ? <i className="fa fa-clone dim-cal__guideconflictmark" aria-hidden="true"></i> : null}
        {slot.shared ? <i className="fa fa-user-group dim-cal__guidesharedmark" aria-hidden="true"></i> : null}
    </>
);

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

/**
 * When an item happens, in its name: a room's mark is its opening ("Opens at 08:05"), never the "Until" of a deadline
 * that whenOf() gives an item of no duration; anything else as whenOf() says it.
 *
 * @param {object} slot The item.
 * @param {object} look The page's look.
 * @returns {string}
 */
const spanLabel = (slot: Slot, look: Look): string => (slot.kind === 'room'
    ? fill(look.strings.calendar_guideroomopen, look.zone.time(slot.entry.item.timestart))
    : whenOf(slot.entry.item, look));

/**
 * An item's classes: its kind, its state, live or should be live, its key, and whether it is its row's ground, too
 * narrow for its title (a room's mark has none) or a room's mark standing after the names.
 *
 * @param {object} slot The item.
 * @param {object} moment Its state.
 * @param {boolean} ground Whether it is its row's ground.
 * @param {boolean} titled Whether it draws its title.
 * @param {object|null} mark A room's place, or null.
 * @param {string|null} shown Its live state (live.ts merge()), null for an item the live service does not read.
 * @param {boolean} clashes Whether it clashes with another session on its host or its room (guide.ts conflictsOf()).
 * @returns {string}
 */
const itemClass = (
    slot: Slot,
    moment: Moment,
    ground: boolean,
    titled: boolean,
    mark: RoomMark | null,
    shown: Shown | null = null,
    clashes: boolean = false,
): string => [
    'dim-cal__guideitem',
    `dim-cal__guideitem--${slot.kind}`,
    `dim-cal__guideitem--${moment.state}`,
    ...(shown === 'live' || shown === 'shouldbelive' ? [`dim-cal__guideitem--${shown}`] : []),
    keyClass(slot.entry.item),
    ...(ground ? ['dim-cal__guideitem--ground'] : []),
    ...(titled || slot.kind === 'room' ? [] : ['dim-cal__guideitem--bare']),
    ...(mark !== null && mark.stuck ? ['dim-cal__guideitem--stuck'] : []),
    ...(clashes ? ['dim-cal__guideitem--conflict'] : []),
].join(' ');

/**
 * A room's place as a style: its left edge from the track's start, which is the grid's less the names column.
 *
 * @param {object|null} mark A room's place, or null.
 * @returns {object}
 */
const markStyle = (mark: RoomMark | null): Record<string, string> =>
    (mark ? {'--dim-cal-guide-x': `${(mark.x - LABEL_PX).toFixed(1)}px`} : {});

/**
 * An item's live state on the Guide: live.ts merge() for an item the live service reads, null for any other.
 *
 * @param {object} slot The item.
 * @param {Map} facts The facts by course module.
 * @param {number} now The instant.
 * @returns {string|null}
 */
const shownOf = (slot: Slot, facts: Map<number, LiveFact>, now: number): Shown | null => {
    const it = slot.entry.item;
    return watched(it) ? merge(it, facts.get(cmidOf(it)), now, slot.kind === 'room') : null;
};

/**
 * What an occupied room with no schedule says of who is in it: the browsers present where the viewer was told the count.
 *
 * @param {object} room The room.
 * @param {object} strings The page's strings.
 * @returns {string}
 */
const presentOf = (room: OffRoom, strings: Strings): string => {
    if (typeof room.count !== 'number') {
        return strings.calendar_guidepresentsome;
    }
    return room.count === 1 ? strings.calendar_guidepresent_one : fill(strings.calendar_guidepresent_many, room.count);
};

/** What the grouping menu is handed: the groupings it offers, in its order. */
type GroupMenuProps = {strings: Strings, group: Grouping, groupings: Grouping[], onGroup: (group: Grouping) => void};

/** The groupings everybody is offered, in the menu's order. */
const GROUPINGS: Grouping[] = ['course', 'category'];

/** The groupings over an answer with lenses (a holder's), in the menu's order. */
const LENS_MENU: Grouping[] = ['course', 'category', 'host', 'room'];

/**
 * "Group by": a button that opens a menu of the groupings offered, the chosen one ticked (menu.md). Escape or a press
 * outside closes it and the focus goes back to the button; the arrows wrap, Home and End go to the ends.
 *
 * @param {object} props See GroupMenuProps.
 * @returns {object}
 */
const GroupMenu = ({strings, group, groupings, onGroup}: GroupMenuProps) => {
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
                    {groupings.map((one) => (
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
const GuideView = ({
    look, iso, placed, today, now, captionid, nav, control, onGroup, onZoom, added, all, onLoadAll, onWidth, onRoomIntent,
    holder, lenses, liveAsk, onLive, scope = '', filters, onClear,
}: GuideViewProps) => {
    const root = useRef<HTMLElement | null>(null);
    const width = useRef<(width: number) => void>(onWidth);
    width.current = onWidth;
    const scroller = useRef<ScrollControl | null>(null);
    // The first unit in view, as the scroller last told it: the half-hour moves start from it.
    const first = useRef<number>(0);
    // The units in view, for the rows' hints: a new state only when a unit enters or leaves.
    const [inview, setInview] = useState<{first: number, last: number} | null>(null);
    // The server's now less the browser's: the clock is the server's, moved on by the browser's.
    const skew = useRef<number>(now - Math.floor(Date.now() / 1000));
    const [clock, setClock] = useState<number>(now);
    const [frame, setFrame] = useState<number>(DEFAULT_FRAME);
    const [cursor, setCursor] = useState<GuideCursor | null>(null);
    // The sections whose fold was pressed: each turns its section from its first fold (open, or folded at first) to the
    // other ({@see isFolded()}).
    const [folded, setFolded] = useState<string[]>([]);
    const strings = look.strings;
    // The grouping drawn: Host and Room only over an answer with lenses, the reader's default otherwise.
    const group = drawnGrouping(nav.group, lenses, defaultGrouping(holder === true));
    const lensed = useMemo(() => lensIndex(lenses), [lenses]);
    /**
     * Whether a section is folded now: its first fold, turned by each press on it.
     *
     * @param {object} section The section.
     * @returns {boolean}
     */
    const isFolded = (section: Section): boolean => folded.includes(section.id) !== (section.folded === true);
    // The added courses' line: only when the answer was cut ({@see addedNote()}).
    const note = addedNote(added, all === true, strings, look.language, iso === today);
    // The scroller's position for the room lanes, and the intent waiting on a room's mark.
    const position = useRef<Position>({left: 0, frame: 0, listeners: new Set()});
    const intent = useRef<ReturnType<typeof setTimeout> | null>(null);
    const roomintent = useRef<((item: Item) => void) | undefined>(onRoomIntent);
    roomintent.current = onRoomIntent;
    // The ruler: the grid and its pill, the pointer's last place (null away from the hours), and the unit and language
    // the next frame paints with.
    const gridbox = useRef<HTMLDivElement | null>(null);
    const rulerpill = useRef<HTMLSpanElement | null>(null);
    const hover = useRef<Hover>({x: null, frame: 0, unit: 0, language: undefined});
    // The live status: the poller, what it holds, the page's asker and listener as last handed, and what the live region
    // last said (null before the first answer).
    const poller = useRef<Poller | null>(null);
    const [live, setLive] = useState<LiveState>(NO_LIVE);
    const asker = useRef<typeof liveAsk>(liveAsk);
    asker.current = liveAsk;
    const listener = useRef<typeof onLive>(onLive);
    listener.current = onLive;
    const told = useRef<number | null>(null);
    const [voice, setVoice] = useState<string>('');
    const asks = Boolean(liveAsk);

    // A frame booked and an intent waiting die with the view.
    useEffect(() => () => {
        if (position.current.frame) {
            cancelAnimationFrame(position.current.frame);
        }
        if (hover.current.frame) {
            cancelAnimationFrame(hover.current.frame);
        }
        if (intent.current) {
            clearTimeout(intent.current);
        }
    }, []);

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

    // The live status's poller lives with the view while the page asks, and asks again when the page is seen again.
    useEffect(() => {
        if (!asks) {
            return undefined;
        }
        /**
         * Ask the page's service, the latest asker given.
         *
         * @param {Array} cmids The course modules.
         * @returns {Promise}
         */
        const ask = (cmids: number[]): Promise<LiveAnswer> =>
            (asker.current ? asker.current(cmids) : Promise.reject(new Error('No asker')));
        let told = 0;
        /**
         * Hold the state told, and tell the page. It may add rows (the rooms with no schedule), so not under a press.
         *
         * @param {object} state The live status.
         * @returns {Promise} Settled once told, or dropped because meanwhile the view went, a later state came or, for a
         *     fresh state, what is asked about changed.
         */
        const hold = async(state: LiveState): Promise<void> => {
            const turn = ++told;
            const asking = one.asking();
            const press = pagePress().over();
            if (press) {
                await press;
                // A stale state of a set since left is kept: the poller tells it once per outage, and it draws no fact.
                if (poller.current !== one || turn !== told || (!state.stale && asking !== one.asking())) {
                    return;
                }
            }
            setLive(state);
            listener.current?.(state);
        };
        const one: Poller = new Poller({ask: ask, onChange: hold});
        poller.current = one;
        /**
         * The page is seen again: ask at once.
         *
         * @returns {void}
         */
        const seen = (): void => one.tick();
        document.addEventListener('visibilitychange', seen);
        return () => {
            document.removeEventListener('visibilitychange', seen);
            one.stop();
            poller.current = null;
            listener.current?.(NO_LIVE);
        };
    }, [asks]);

    const unit = unitPx(frame, nav.zoom);
    const input = {
        unit: unit,
        placed: placed,
        iso: iso,
        zone: look.zone,
        now: clock,
        courses: look.courses,
        categories: look.categories,
        strings: strings,
        language: look.language,
        grouping: group,
        lenses: lenses,
    };
    const rows = useMemo(() => rowsOf(input),
        [placed, iso, look.zone, clock, look.courses, look.categories, strings, unit, group, lenses]);
    const sections = useMemo(() => sectionsOf(rows, group, input), [rows, group]);
    const step = labelStep(unit, look.language);
    hover.current.unit = unit;
    hover.current.language = look.language;
    const minutes = nowMinutes(iso, clock, look.zone);
    const nowunit = minutes === null ? -1 : Math.min(UNITS - 1, Math.floor(minutes / UNIT));
    const opening = openingUnit(iso, today, clock, look.zone, rows);
    const rooms = rows.some((one) => one.slots.some((slot) => slot.kind === 'room'));

    /**
     * Draw the ruler where the pointer is, once per frame: hidden away from the hours (over the names, past the day).
     *
     * @returns {void}
     */
    const ruler = (): void => {
        const at = hover.current;
        if (at.frame) {
            return;
        }
        at.frame = requestAnimationFrame(() => {
            at.frame = 0;
            const element = gridbox.current;
            if (!element) {
                return;
            }
            const minutes = at.x === null || at.unit <= 0 ? -1 : rulerMinutes(element, at.x, at.unit);
            const on = minutes >= 0 && minutes < DAY_MINUTES;
            element.classList.toggle('dim-cal__guidegrid--ruler', on);
            if (on) {
                element.style.setProperty('--dim-cal-guide-ruler-at', String(minutes / UNIT));
                if (rulerpill.current) {
                    rulerpill.current.textContent = clockLabel(minutes, at.language);
                }
            }
        });
    };

    /**
     * A pointer moved over the grid: a mouse or a pen moves the ruler, a finger draws none.
     *
     * @param {object} event The pointer event.
     * @returns {void}
     */
    const onRulerMove = (event: PointerEvent<HTMLDivElement>): void => {
        const over = event.target instanceof Element && !event.target.closest('.dim-cal__guidelabel');
        hover.current.x = event.pointerType === 'touch' || !over || !Number.isFinite(event.clientX) ? null : event.clientX;
        ruler();
    };

    /**
     * The pointer left the grid: the ruler goes.
     *
     * @returns {void}
     */
    const onRulerLeave = (): void => {
        hover.current.x = null;
        ruler();
    };

    /**
     * Take the scroller's position, and tell the room lanes once per frame.
     *
     * @param {number} left The position, in px.
     * @returns {void}
     */
    const onLeft = (left: number): void => {
        if (hover.current.x !== null) {
            ruler();
        }
        const at = position.current;
        at.left = left;
        if (at.frame) {
            return;
        }
        at.frame = requestAnimationFrame(() => {
            at.frame = 0;
            at.listeners.forEach((listener) => listener(at.left));
        });
    };

    /**
     * A pointer or the focus came to rest on a room's mark: tell the page after INTENT_DELAY, unless it moved on.
     *
     * @param {object} it The room's item.
     * @returns {void}
     */
    const rest = (it: Item): void => {
        if (intent.current) {
            clearTimeout(intent.current);
        }
        intent.current = setTimeout(() => {
            intent.current = null;
            roomintent.current?.(it);
        }, INTENT_DELAY);
    };

    /**
     * The pointer or the focus left a room's mark before its intent was told.
     *
     * @returns {void}
     */
    const leave = (): void => {
        if (intent.current) {
            clearTimeout(intent.current);
            intent.current = null;
        }
    };

    // The rows drawn, in order, each with its items in the arrows' order: a section's head row, then its rows unfolded.
    const drawn: Drawn[] = [];
    const placedrows = new Map<string, Drawn>();
    sections.forEach((section) => {
        const heads = section.foldable ? [section.head] : [];
        const listed = isFolded(section) ? [] : section.rows;
        [...heads, ...listed].forEach((row, at) => {
            // A section folded at first tells on its head how many items it holds.
            const empty: Row = {
                id: `head:${section.id}`,
                kind: 'category',
                name: section.name,
                slots: [],
                bands: [],
                ground: null,
                lanes: 1,
                keys: [],
                count: section.folded ? section.rows.reduce((sum, one) => sum + one.count, 0) : 0,
            };
            const one = row || (at === 0 && section.foldable ? empty : null);
            if (one) {
                const entry = {row: one, at: drawn.length, stops: stopsOf(one)};
                drawn.push(entry);
                placedrows.set(`${section.id}|${one.id}`, entry);
            }
        });
    });
    // The live status of the items drawn: what to ask, the facts (none while stale), the rooms with no schedule by
    // course, the courses of those that have a row, and how many are live.
    const facts = factsOf(live);
    const cmids = asked(drawn.flatMap((entry) => entry.stops.map((slot) => ({item: slot.entry.item, room: slot.kind === 'room'}))),
        clock);
    const askkey = cmids.join(',');
    const offs = new Map<number, OffRoom[]>();
    (live.answer && !live.stale ? live.answer.unscheduled : []).forEach((room) => {
        offs.set(room.courseid, [...(offs.get(room.courseid) || []), room]);
    });
    const rowed = new Set(drawn.map((entry) => entry.row.id));
    const homeless = [...offs.entries()].filter(([courseid]) => !rowed.has(`course:${courseid}`)).flatMap(([, rooms]) => rooms);
    const livecount = [...facts.values()].filter((fact) => fact.state === 'live').length
        + (live.answer && !live.stale ? live.answer.unscheduled.length : 0);
    // Whether the day holds anything, read from every section's rows whether folded or not: a folded section draws its
    // head alone, and the head's fold is the only way back to its rows.
    const holds = sections.some((section) => (section.head !== null && stopsOf(section.head).length > 0)
        || section.rows.some((row) => stopsOf(row).length > 0)) || homeless.length > 0;
    const stops = drawn.map((entry) => entry.stops.map((slot) => slot.from));
    const firststop = drawn.find((entry) => entry.stops.length > 0);
    // The Tab stop: the keyboard's place while it is still drawn, else the first item.
    let active: GuideCursor | null = firststop ? {row: firststop.at, index: 0} : null;
    if (cursor && stops[cursor.row] && cursor.index < stops[cursor.row].length) {
        active = cursor;
    }

    // The set asked follows the items on now; only today asks.
    useEffect(() => {
        poller.current?.set(cmids, iso === today, scope);
    }, [askkey, iso, today, asks, scope]);

    // The live region speaks when the number of live items changes, never for the first answer's nothing.
    useEffect(() => {
        if (!live.answer || live.stale || told.current === livecount) {
            return;
        }
        if (told.current !== null || livecount > 0) {
            setVoice(announcement(livecount, clock, strings, look.zone));
        }
        told.current = livecount;
    }, [livecount, live]);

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
     * Scroll to a unit a row's hint names (the nearest of its items out of view), if it names one.
     *
     * @param {number|null} index The unit, or null.
     * @returns {void}
     */
    const go = (index: number | null): void => {
        if (index !== null) {
            scroller.current?.go({kind: 'day', index: Math.min(UNITS - 1, index)});
        }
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
     * What an item's name says of its state: live and should be live from the live status, else the clock's.
     *
     * @param {object} moment The clock's state.
     * @param {string|null} shown The live state, or null.
     * @returns {string}
     */
    const stateLabel = (moment: Moment, shown: Shown | null): string => {
        if (shown === 'live') {
            return strings.calendar_guidelive;
        }
        return shown === 'shouldbelive' ? strings.calendar_guideshouldbelive : momentLabel(moment, strings);
    };

    /**
     * The "Off schedule" lane: the rooms in a band of the row, each a link to its page with who is in it.
     *
     * @param {Array} rooms The rooms.
     * @param {number} band The band it stands in.
     * @param {boolean} named Whether each room also names its course (the lane of the row of its own).
     * @returns {object}
     */
    const offLane = (rooms: OffRoom[], band: number, named: boolean) => (
        <div
            className="dim-cal__guideoff"
            data-region="dim-cal-guideoff"
            style={{'--dim-cal-guide-band': String(band)} as CSSProperties}
        >
            <span className="dim-cal__guideoffinner">
                <span className="dim-cal__guideofflabel" aria-hidden="true">{strings.calendar_guideoffschedule}</span>
                {rooms.map((room) => (
                    <a
                        key={room.cmid}
                        className="dim-cal__guideoffroom"
                        href={safeHref(room.url, look.home)}
                        data-cmid={room.cmid}
                        aria-label={fill(strings.calendar_guideoffroom, {
                            name: room.name,
                            course: room.coursename,
                            state: presentOf(room, strings),
                        })}
                    >
                        <span className="dim-cal__guidelivemark" aria-hidden="true"></span>
                        <span className="dim-cal__guideoffname" aria-hidden="true">
                            {named ? `${room.coursename} · ${room.name}` : room.name}
                        </span>
                        {typeof room.count === 'number' ? (
                            <span className="dim-cal__guideoffcount" aria-hidden="true">{room.count}</span>
                        ) : null}
                    </a>
                ))}
            </span>
        </div>
    );

    /**
     * One item of a row: a bar, a point, a band or a room's mark, a link that opens the popover. A room's mark stands
     * where its lane placed it, dashed when its opening is out of view, and tells its intent.
     *
     * @param {object} entry The row drawn.
     * @param {object} slot The item.
     * @param {number} index Its place in the row's stops.
     * @param {object|null} mark A room's place, or null.
     * @returns {object}
     */
    const item = (entry: Drawn, slot: Slot, index: number, mark: RoomMark | null = null) => {
        const it = slot.entry.item;
        const moment = slotMomentOf(slot, clock);
        const shown = shownOf(slot, facts, clock);
        const box = boxOf(slot, unit);
        const ground = slot === entry.row.ground;
        const room = slot.kind === 'room';
        const titled = !room && (slot.kind === 'band' || box.length * unit >= TITLED_PX);
        const clashes = conflictsOf(it, lensed).length;
        const label = [
            fill(strings.calendar_guidebar, {
                name: it.name,
                row: entry.row.name,
                span: spanLabel(slot, look),
                state: stateLabel(moment, shown),
            }),
            ...lensParts(strings, slot, clashes),
        ].join(', ');
        const stop = active !== null && active.row === entry.at && active.index === index;
        const style = {
            ...colourStyle(it, look),
            '--dim-cal-guide-at': String(box.at),
            '--dim-cal-guide-len': String(box.length),
            '--dim-cal-guide-lane-at': String(slot.kind === 'band' ? 0 : slot.lane),
            '--dim-cal-guide-band': String(ground ? 0 : entry.row.bands.indexOf(slot) + (entry.row.ground ? 1 : 0)),
            '--dim-cal-guide-progress': moment.progress.toFixed(3),
            ...markStyle(mark),
        } as CSSProperties;
        /**
         * A pointer came to rest on a room's mark; a finger is no intent (it presses at once).
         *
         * @param {object} event The pointer's arrival.
         * @returns {void}
         */
        const enter = (event: PointerEvent<HTMLAnchorElement>): void => {
            if (event.pointerType !== 'touch') {
                rest(it);
            }
        };
        // A room's mark tells its intent, and says whether it stands after the names.
        const intents = room ? {
            onBlur: leave,
            onPointerEnter: enter,
            onPointerLeave: leave,
            'data-stuck': String(mark !== null && mark.stuck),
        } : {};
        return (
            <a
                key={`${it.source}-${it.id}`}
                className={itemClass(slot, moment, ground, titled, mark, shown, clashes > 0)}
                href={itemHref(it, look.courses, look.home)}
                style={style}
                tabIndex={stop ? 0 : -1}
                aria-label={label}
                data-cal-item=""
                data-cal-pop=""
                data-source={it.source}
                data-id={it.id}
                data-state={moment.state}
                data-live={shown === 'live' || shown === 'shouldbelive' ? shown : undefined}
                data-guide-row={entry.at}
                data-guide-index={index}
                onFocus={() => {
                    setCursor({row: entry.at, index: index});
                    if (room) {
                        rest(it);
                    }
                }}
                {...intents}
            >
                {room ? <i className="fa fa-video dim-cal__guideroomicon" aria-hidden="true"></i> : null}
                {roomSince(room ? mark : null, it, look)}
                {shown === 'live' ? <span className="dim-cal__guidelivemark" aria-hidden="true"></span> : null}
                {shown === 'shouldbelive' ? (
                    <i className="fa fa-triangle-exclamation dim-cal__guidealertmark" aria-hidden="true"></i>
                ) : null}
                <LensMarks slot={slot} clashes={clashes > 0} />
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
     * A row's hints at its edges: how many of its items are before and after the hours in view, each a button that
     * scrolls to the nearest of them. They stand still at the edges of the hours in view (scss), and go once the items
     * are in view, because the scroller's report is what drew them.
     *
     * @param {Array} stops The row's items.
     * @param {string} name The row's name, for the buttons' accessible names.
     * @returns {object|null} The hints, or null while the scroller has not told the units in view or none is out of them.
     */
    const hints = (stops: Slot[], name: string) => {
        const away = inview ? outside(stops, inview.first, inview.last) : null;
        return away && (away.before > 0 || away.after > 0) ? hintsOf(away, name) : null;
    };

    /**
     * The hints' markup.
     *
     * @param {object} away The row's items out of view (guide.ts outside()).
     * @param {string} name The row's name.
     * @returns {object}
     */
    const hintsOf = (away: Outside, name: string) => (
        <span className="dim-cal__guidehints" data-region="dim-cal-guidehints">
            {away.before > 0 && away.back !== null ? (
                <button
                    type="button"
                    className="dim-cal__guidehint dim-cal__guidehint--before"
                    data-action="dim-cal-guidehint"
                    data-hint="before"
                    aria-label={fill(strings.calendar_guidehintback, {count: away.before, row: name})}
                    onClick={() => {
                        go(away.back);
                    }}
                >
                    <i className="fa fa-chevron-left" aria-hidden="true"></i>
                    {fill(strings.calendar_guidebefore, away.before)}
                </button>
            ) : null}
            {away.after > 0 && away.ahead !== null ? (
                <button
                    type="button"
                    className="dim-cal__guidehint dim-cal__guidehint--after"
                    data-action="dim-cal-guidehint"
                    data-hint="after"
                    aria-label={fill(strings.calendar_guidehintahead, {count: away.after, row: name})}
                    onClick={() => {
                        go(away.ahead);
                    }}
                >
                    {fill(strings.calendar_guideafter, away.after)}
                    <i className="fa fa-chevron-right" aria-hidden="true"></i>
                </button>
            ) : null}
        </span>
    );

    /**
     * A row: its name held still, then its items over the day. A section's head row is named by its section (its
     * category, or "Site and mine") and carries the fold.
     *
     * @param {object} entry The row drawn.
     * @param {object|null} section The section whose head it is, with its fold, or null.
     * @returns {object}
     */
    const row = (entry: Drawn, section: Section | null) => {
        const rooms = offs.get(Number(entry.row.id.slice('course:'.length))) || [];
        const own = entry.row.id.startsWith('course:') && rooms.length > 0;
        const bands = entry.row.bands.length + (entry.row.ground ? 1 : 0);
        const alerts = entry.stops.filter((slot) => shownOf(slot, facts, clock) === 'shouldbelive').length;
        const lensmeta = lensMeta(strings, entry.row);
        const meta = [
            ...lensmeta.kind,
            ...entry.row.keys.map((key) => keyLabel(strings, key)),
            ...(entry.row.count > 0 ? [entry.row.count === 1 ? strings.calendar_guidecount_one
                : fill(strings.calendar_guidecount_many, entry.row.count)] : []),
            ...(alerts > 0 ? [alerts === 1 ? strings.calendar_guidealerts_one : fill(strings.calendar_guidealerts_many, alerts)]
                : []),
            ...lensmeta.conflicts,
        ].join(' · ');
        const open = section ? !isFolded(section) : true;
        const roomstops: RoomStop[] = entry.stops.map((slot, index) => ({slot: slot, index: index}))
            .filter((one) => one.slot.kind === 'room');
        const rowname = section ? section.name : entry.row.name;
        return (
            <div
                key={entry.row.id}
                role="row"
                className={'dim-cal__guiderow' + (section ? ' dim-cal__guiderow--section' : '')}
                data-region="dim-cal-guiderow"
                data-row={entry.row.id}
                style={{
                    '--dim-cal-guide-lanes': String(entry.row.lanes),
                    '--dim-cal-guide-bands': String(bands + (own ? 1 : 0)),
                } as CSSProperties}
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
                        <span className="dim-cal__guiderowname">{rowname}</span>
                        {meta !== '' ? <span className="dim-cal__guiderowmeta">{meta}</span> : null}
                    </span>
                </div>
                <div role="gridcell" className="dim-cal__guidetrack">
                    {own ? offLane(rooms, bands, false) : null}
                    {entry.stops.map((slot, index) => (slot.kind === 'room' ? null : item(entry, slot, index)))}
                    {roomstops.length ? (
                        <RoomLane
                            rooms={roomstops}
                            position={position}
                            unit={unit}
                            draw={(one, mark) => item(entry, one.slot, one.index, mark)}
                        />
                    ) : null}
                    {hints(entry.stops, rowname)}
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
            onView={(one, last) => {
                first.current = one;
                setInview((was) => (was && was.first === one && was.last === last ? was : {first: one, last: last}));
                if (hover.current.x !== null) {
                    ruler();
                }
            }}
            onSettle={(one) => {
                first.current = one;
            }}
            onLeft={rooms ? onLeft : undefined}
            footer={legend()}
            strings={{...strings, 'calendar_trailearlier': strings.calendar_guideearlier,
                'calendar_traillater': strings.calendar_guidelater}}
        >
            <div
                ref={gridbox}
                className="dim-cal__guidegrid"
                role="grid"
                aria-labelledby={captionid}
                data-region="dim-cal-guidegrid"
                onKeyDown={onGridKey}
                onPointerMove={onRulerMove}
                onPointerLeave={onRulerLeave}
            >
                <div role="rowgroup" className="dim-cal__guidehead">
                    <div role="row" className="dim-cal__guiderow dim-cal__guiderow--head">
                        <div role="columnheader" className="dim-cal__guidelabel dim-cal__guideheading">
                            {groupName(strings, group)}
                        </div>
                        <div role="columnheader" className="dim-cal__guideaxis">
                            <span className="visually-hidden">{strings.calendar_guidetime}</span>
                            {Array.from({length: UNITS / 2}, (unused, half) => half * 2).map((index) => (
                                <span
                                    key={index}
                                    className={`dim-cal__guidetick${index % step === 0 ? '' : ' dim-cal__guidetick--minor'}`}
                                    aria-hidden="true"
                                    style={{'--dim-cal-guide-at': String(index)} as CSSProperties}
                                >{index % step === 0 ? axisLabel(index, look.language, step % 4 === 0) : ''}</span>
                            ))}
                            <span ref={rulerpill} className="dim-cal__guiderulerpill" aria-hidden="true"></span>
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
                {homeless.length ? (
                    <div role="rowgroup">
                        <div
                            role="row"
                            className="dim-cal__guiderow"
                            data-region="dim-cal-guiderow"
                            data-row="offschedule"
                            style={{'--dim-cal-guide-lanes': '0', '--dim-cal-guide-bands': '1'} as CSSProperties}
                        >
                            <div role="rowheader" className="dim-cal__guidelabel">
                                <span className="dim-cal__guidelabeltext">
                                    <span className="dim-cal__guiderowname">{strings.calendar_guideoffschedule}</span>
                                </span>
                            </div>
                            <div role="gridcell" className="dim-cal__guidetrack">{offLane(homeless, 0, true)}</div>
                        </div>
                    </div>
                ) : null}
                {sections.map((section) => {
                    const head = section.foldable
                        ? placedrows.get(`${section.id}|${section.head ? section.head.id : `head:${section.id}`}`) : undefined;
                    const listed = isFolded(section) ? [] : section.rows;
                    return (
                        <div key={section.id || 'rows'} className="dim-cal__guidesection" role="presentation">
                            {head ? <div role="rowgroup" className="dim-cal__guidesectionhead">{row(head, section)}</div> : null}
                            <div role="rowgroup" id={`dim-cal-guidesection-${section.id.replace(/[^a-z0-9]/gi, '-')}`}>
                                {listed.map((one) => {
                                    const entry = placedrows.get(`${section.id}|${one.id}`);
                                    return entry ? row(entry, null) : null;
                                })}
                            </div>
                        </div>
                    );
                })}
                <span className="dim-cal__guideruler" aria-hidden="true"></span>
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

    /**
     * The day with nothing to draw (empty-state.md): what is empty, what the view shows, and with filters on the one way
     * to more. The next day with events is not offered: the answer holds this day alone.
     *
     * @returns {object}
     */
    const empty = () => (
        <div className="dim-cal__guideempty" data-region="dim-cal-guideempty">
            <span className="dim-cal__guideemptyicon" aria-hidden="true"><i className="fa fa-video"></i></span>
            <p className="dim-cal__guideemptytitle">
                {fill(strings.calendar_guideemptytitle, say(iso, {weekday: 'long', day: 'numeric', month: 'long'},
                    look.language))}
            </p>
            <p className="dim-cal__guideemptytext">
                {strings.calendar_guideemptytext}
                {onClear ? ` ${strings.calendar_guideemptyfiltered}` : ''}
            </p>
            {onClear ? (
                <button
                    type="button"
                    className="btn btn-outline-secondary dim-cal__guideemptyclear"
                    data-action="dim-cal-guideclear"
                    onClick={onClear}
                >
                    {strings.calendar_guideemptyclear}
                </button>
            ) : null}
        </div>
    );

    /**
     * The legend under the grid: what each mark of the Guide stands for.
     *
     * @returns {object}
     */
    const legend = () => (
        <ul className="dim-cal__guidelegend" aria-label={strings.calendar_guidelegend} data-region="dim-cal-guidelegend">
            {look.colour === 'key' ? KINDS.map((kind) => (
                <li key={kind} className="dim-cal__guidelegenditem" data-kind={kind}>
                    <span
                        className={`dim-cal__guidelegendmark dim-cal__guidelegendmark--kind dim-cal-kind--${kind}`}
                        aria-hidden="true"
                    ></span>
                    {kindLabel(strings, kind)}
                </li>
            )) : null}
            <li className="dim-cal__guidelegenditem">
                <span className="dim-cal__guidelegendmark dim-cal__guidelegendmark--bar" aria-hidden="true"></span>
                {strings.calendar_guidelegendbar}
            </li>
            <li className="dim-cal__guidelegenditem">
                <span className="dim-cal__guidelegendmark dim-cal__guidelegendmark--room" aria-hidden="true">
                    <i className="fa fa-video" aria-hidden="true"></i>
                </span>
                {strings.calendar_guidelegendroom}
            </li>
            <li className="dim-cal__guidelegenditem">
                <span className="dim-cal__guidelegendmark dim-cal__guidelegendmark--point" aria-hidden="true"></span>
                {strings.calendar_guidelegenddeadline}
            </li>
            <li className="dim-cal__guidelegenditem">
                <span className="dim-cal__guidelegendmark dim-cal__guidelegendmark--now" aria-hidden="true"></span>
                {strings.calendar_guidelegendnow}
            </li>
            <li className="dim-cal__guidelegenditem">
                <span className="dim-cal__guidelegendmark dim-cal__guidelegendmark--live" aria-hidden="true">
                    <span className="dim-cal__guidelivemark"></span>
                </span>
                {strings.calendar_guidelegendlive}
            </li>
            {holder ? (
                <li className="dim-cal__guidelegenditem">
                    <span className="dim-cal__guidelegendmark dim-cal__guidelegendmark--alert" aria-hidden="true">
                        <i className="fa fa-triangle-exclamation"></i>
                    </span>
                    {strings.calendar_guidelegendalert}
                </li>
            ) : null}
            {lenses ? (
                <li className="dim-cal__guidelegenditem">
                    <span className="dim-cal__guidelegendmark dim-cal__guidelegendmark--conflict" aria-hidden="true">
                        <i className="fa fa-clone"></i>
                    </span>
                    {strings.calendar_guidelegendconflict}
                </li>
            ) : null}
        </ul>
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
                <GroupMenu strings={strings} group={group} groupings={lenses ? LENS_MENU : GROUPINGS} onGroup={onGroup} />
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
                {filters}
                <span className="dim-cal__spacer"></span>
                <span className="visually-hidden" aria-live="polite" data-region="dim-cal-guidelive">{voice}</span>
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
            {note ? (
                <p className="dim-cal__guidenote" data-region="dim-cal-guidenote">
                    <span>{note.text}</span>
                    {note.more && onLoadAll ? (
                        <>
                            {' '}
                            <button
                                type="button"
                                className="btn btn-link dim-cal__guideloadall"
                                data-action="dim-cal-guideloadall"
                                onClick={onLoadAll}
                            >{strings.calendar_guideloadall}</button>
                        </>
                    ) : null}
                </p>
            ) : null}
            {live.stale && live.answer ? (
                <p className="dim-cal__guidenote" data-region="dim-cal-guidestale">
                    {fill(strings.calendar_guidelivestale, look.zone.time(live.answer.now))}
                </p>
            ) : null}
            {holds ? grid() : empty()}
        </section>
    );
};

export default GuideView;
