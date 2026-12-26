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
 * The Trilhas view: the trails of the months it holds, one row per trail and its steps under it.
 *
 * - On a desktop, a timeline of contiguous months (trails.ts Loaded): the month in view and the next on a first paint,
 *   another month asked for when the scroll nears the end of what is held or moves back to its start, at most
 *   trails.ts capOf() held. Each step a bar from its start to its end (trails.ts barOf()), a diamond on an expected
 *   completion date, one that began earlier marked at the left edge, one that runs on past what is held cut there, an
 *   open one (a start and no end) its first 30 days and a decorative "no end" chip after it; the trail's own row
 *   carries its span (trails.ts trailBarOf()). Above the days a band names each month held, its name a button that
 *   scrolls to its 1st; a month on its way is a quiet skeleton at the end. Weekends
 *   are hatched, a month's first day is a line, and today is a line down the rows. Consecutive steps are joined by
 *   connectors in the trail's order (trails.ts linksOf()), drawn by the same day arithmetic, aria-hidden. The days have
 *   a fixed width and only they scroll, in TrailScroll.tsx, the trail column held still; a trail's chevron (core's
 *   course-section toggle, its icons rendered by the server) folds its steps away, the view's own state, never saved,
 *   and a press on the trail's span (or its end's diamond) does the same, a pointer's shortcut the chevron names;
 *   with more than one trail each arrives folded, one alone opens (trails.ts arrivedOf()), and the reader's own fold
 *   is kept across every load, except that a new answer holding one trail opens it (freshFolds()); beside the
 *   heading one more toggle expands every trail when any is folded and folds every one when all are open, drawn only
 *   for two trails or more. The legend follows the grid.
 * - A course's row in the trail column is a button: it scrolls the timeline to the course's bar (asking for its month
 *   first when it is not held), then opens the bar's popover once the scroll has ended; a course with no date opens it
 *   on the row. Under its name a quieter line gives its dates (trails.ts datesOf()), which its accessible name carries
 *   too. A mouse over a row lights its bar and over a bar its row (a touch never does).
 * - The desktop timeline has a zoom (trails.ts Zoom, the page's: `zoom`), days, weeks or months, which sets a day's width
 *   (the stylesheet's --dim-cal-trail-day under the section's --week or --month modifier, trails.ts dayWidth() for the
 *   arithmetic). By days the header is the weekdays and the days, today a pill, the weekends hatched; by weeks it is the
 *   weeks from the viewer's first weekday (trails.ts weekCells()), each a short month over its days, the week holding
 *   today tinted; by months the band alone names the months and the header draws the weeks' lines. Off the days no
 *   weekend is shaded; at every zoom a small "Today" tag tops today's line. A bar too narrow for its name
 *   (trails.ts namedBar()) draws none, and is still named by its step for a screen reader.
 * - On a phone, an agenda: each trail in a card, a learner's progress as one segment per step (one bar of the share
 *   done past trails.ts SEGMENTS_MAX steps), the steps in order with their dates, a "Today" line between the steps
 *   behind and the steps ahead (trails.ts todayIndex()).
 * - A program (the row's `kind`) is drawn as a trail is, with what it adds: its kind as a chip (both kinds carry one
 *   while any program is held), its state as a status label ("Overdue" among them), its due date as a marker on its
 *   row and the day of a completion as a diamond, each named in words; its sets as heading rows in reading order, the
 *   rule beside the name, their steps inset one level; each step's type as an icon, a step that is no course with no
 *   date and no page; a dependency drawn only from `after` (trails.ts linksOf()), one a line cannot draw said in words on
 *   the step's line; "No longer required" and "Closed" said in words, never by colour alone. Rows of the two kinds are
 *   keyed apart (`t<id>`, `p<id>`): folds, ids, the popover and the paired hover all read the row's key.
 * - For a learner of the trail each step carries its state (done, current, late, locked, upcoming) as a class and
 *   data-state from that fixed vocabulary, and the trail's row counts the steps done; for anyone else the bars are the
 *   trail colour, the schedule alone. The event types' colours never reach this view.
 * - A step opens its popover (TrailPopover.tsx) on a press, Enter or Space: the bars and the agenda's rows are buttons
 *   named by the step. The popover is drawn beside the scroller, never inside it, so its overflow cannot cut it.
 * - The toolbar's arrows and "Today" ask the view (`nav`): a month back or ahead of the first day in view, animated,
 *   asking for it when needed; the toolbar's title is the months in view (`onRange`), and the address's month is the
 *   month of the first day in view once a scroll settles (`onMonth`): the page's history writes it, never this view.
 *
 * Its one ResizeObserver watches the frame it is drawn in and reports the frame's width alone, the grids' rule
 * (MonthGrid.tsx PHONE): the frame's width does not depend on what it holds, so the phone decision cannot feed back
 * into the measure. Nothing is measured here, and no layout is read to place a bar or a connector: the bars, the
 * weekends and today are grid columns or multiples of the day's width the stylesheet declares; the scroller's reads are
 * TrailScroll's.
 *
 * @module     theme_dimensions/calendar/TrailView
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Fragment, useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState} from 'react';
import type {CSSProperties, MutableRefObject, PointerEvent, ReactNode} from 'react';
import Pending from '@moodle/lms/core/pending';
import {say} from '../daterange/calendar';
import {pressThrough} from '../filterline/press';
import {Html} from '../html';
import {isWeekend, monthAfter} from './days';
import type {Look} from './look';
import {safeHref} from './model';
import {fill} from './strings';
import type {Strings} from './strings';
import TrailPopover, {KindIcon, TrailIcon, stateLabel, stateLine, stepOpenEnd, stepWhen, typeLabel} from './TrailPopover';
import TrailScroll from './TrailScroll';
import type {Near, ScrollControl, Shift} from './TrailScroll';
import {
    OPENING_MONTHS,
    SEGMENTS_MAX,
    alsoIn,
    batchOf,
    capOf,
    SKELETON_DAYS,
    ZOOMS,
    arrivedOf,
    barOf,
    chipLeft,
    datesOf,
    dayAt,
    emptyTrails,
    extendLoaded,
    foldedAll,
    freshFolds,
    linksOf,
    loadedOf,
    mergedOf,
    monthDays,
    monthStep,
    namedBar,
    oneOf,
    openOf,
    pickedOf,
    placesOf,
    todayIndex,
    trailBarOf,
    weekCells,
    weekLabel,
    weekLabelled,
    windowDays,
} from './trails';
import type {FoldIcons, Folds, Loaded, StepState, Trail, TrailAnswer, TrailFilter, TrailStep, Zoom} from './trails';

/** What the toolbar asks of the view: a month back or ahead, and today; false when the view draws no timeline. */
export type TrailNav = {step: (direction: number) => boolean, today: () => boolean};

/** What the view is handed. */
type TrailViewProps = {
    look: Look,
    month: string,
    answer: TrailAnswer | null,
    today: string,
    now: number,
    phone: boolean,
    captionid: string,
    chosen?: string,
    zoom?: Zoom,
    firstday?: number,
    icons?: FoldIcons,
    covers?: boolean,
    fetch?: (month: string, months: number) => Promise<TrailAnswer>,
    scope?: string,
    nav?: MutableRefObject<TrailNav | null>,
    onRange?: (range: {first: string, last: string} | null) => void,
    onMonth?: (month: string) => void,
    onDrawn?: (answer: TrailAnswer) => void,
    onWidth: (width: number) => void,
};

/** The open popover: the row's key, the step's key and the element that opened it. */
type Popped = {trail: string, step: string, opener: HTMLElement};

/**
 * The months held, the set they belong to (a new answer is a new set), the filters and scope they were asked with, the
 * last shift of the first day, and a month on its way.
 */
type Win = {loaded: Loaded, generation: number, scope: string, shift: Shift, loading: boolean};

/** What the view is on its way to, once the months it needs are held. */
type Want = {kind: 'month', month: string, tries: number} | {kind: 'today', tries: number}
    | {kind: 'step', trail: string, step: string, tries: number};

/** The most months asked for on the way to one target before it is given up. */
const TRIES = 3;

/** No icons: a page whose props carry none draws an empty toggle box. */
const NO_ICONS: FoldIcons = {expanded: '', collapsed: '', collapsedrtl: ''};

/** A month and its year, in the band. */
const MONTH_YEAR: Intl.DateTimeFormatOptions = {month: 'long', year: 'numeric'};

/** A month alone, in the band of the month zoom, where a month is a few rem wide. */
const MONTH_ONLY: Intl.DateTimeFormatOptions = {month: 'long'};

/** A day's letter in the header. */
const WEEKDAY: Intl.DateTimeFormatOptions = {weekday: 'narrow'};

/** A short day: "Dec 10". */
const SHORT_DAY: Intl.DateTimeFormatOptions = {day: 'numeric', month: 'short'};

/** A day in full, in a marker's name: "9 October 2026". */
const LONG_DAY: Intl.DateTimeFormatOptions = {day: 'numeric', month: 'long', year: 'numeric'};

/** The states a learner's legend names, in the order the legend lists them. */
const LEGEND: StepState[] = ['done', 'current', 'upcoming', 'locked', 'late'];

/** The states only a program's step takes, named by the legend while a step held carries one. */
const PROGRAM_LEGEND: StepState[] = ['notrequired', 'closed'];

/** A step's type icon, Font Awesome's, by type: a course, an attendance record, a credits record. */
const TYPE_ICONS: Record<TrailStep['type'], string> = {
    course: 'fa-graduation-cap',
    attendance: 'fa-user-check',
    credits: 'fa-coins',
};

/**
 * A program step's type as its icon, decorative: the step's line says a type that is no course in words.
 *
 * @param {object} props The step's type.
 * @returns {object} The icon.
 */
const TypeIcon = ({type}: {type: TrailStep['type']}) => (
    <i className={`fa ${TYPE_ICONS[type]} dim-cal__trailtype`} aria-hidden="true"></i>
);

/**
 * A new set of months from one answer, or an empty month.
 *
 * @param {object|null} answer The answer.
 * @param {string} month The month an absent answer stands for.
 * @param {number} generation The set's number.
 * @param {string} scope The filters and scope it was asked with.
 * @returns {object} See Win.
 */
const freshWin = (answer: TrailAnswer | null, month: string, generation: number, scope: string): Win => ({
    loaded: loadedOf(answer ?? emptyTrails(month)),
    generation: generation,
    scope: scope,
    shift: {key: 0, days: 0},
    loading: false,
});

/**
 * Whether a step has a date at all: one with none has no bar anywhere, and breaks its trail's chain of connectors.
 *
 * @param {object} step The step.
 * @returns {boolean}
 */
const dated = (step: TrailStep): boolean => step.start > 0 || step.end > 0;

/**
 * A step's accessible name: its name, its dates and its state.
 *
 * @param {object} step The step.
 * @param {object} look The page's look.
 * @param {number} now Now, in seconds.
 * @returns {string}
 */
const stepLabel = (step: TrailStep, look: Look, now: number): string =>
    [step.name, stepWhen(step, look), stepOpenEnd(step, look), stateLine(step, look, now)]
        .filter((part) => part !== '').join(', ');

/**
 * A course's dates for its row in the trail column: the range, "From" a start alone, "Until" an end alone, "No dates".
 *
 * @param {object} step The step.
 * @param {object} look The page's look.
 * @returns {string}
 */
const datesLine = (step: TrailStep, look: Look): string => {
    const dates = datesOf(step.start, step.end, look.zone, look.language);
    if (dates.kind === 'from') {
        return fill(look.strings.calendar_trailfrom, dates.text);
    }
    if (dates.kind === 'until') {
        return fill(look.strings.calendar_until, dates.text);
    }
    return dates.kind === 'none' ? look.strings.calendar_trailnodates : dates.text;
};

/**
 * The zoom's name on its button.
 *
 * @param {object} strings The page's strings.
 * @param {string} zoom The zoom.
 * @returns {string}
 */
const zoomLabel = (strings: Strings, zoom: Zoom): string => {
    if (zoom === 'week') {
        return strings.calendar_trailzoomweek;
    }
    return zoom === 'month' ? strings.calendar_trailzoommonth : strings.calendar_trailzoomday;
};

/**
 * The trail's progress for a learner ("2 of 5 done"), else ''.
 *
 * @param {object} trail The trail.
 * @param {object} look The page's look.
 * @returns {string}
 */
const progressOf = (trail: Trail, look: Look): string => {
    if (!trail.enrolled) {
        return '';
    }
    return fill(trail.kind === 'program' ? look.strings.calendar_programprogress : look.strings.calendar_trailprogress,
        {done: trail.done, count: trail.steps.length});
};

/**
 * A count of courses: "1 course", "5 courses".
 *
 * @param {object} strings The page's strings.
 * @param {number} count The count.
 * @returns {string}
 */
const coursesOf = (strings: Strings, count: number): string => (count === 1
    ? strings.landing_trail_onecourse
    : fill(strings.landing_trail_coursecount, count));

/**
 * The trail's line under its name: "Enrolled · 2 of 5 done" for a learner, "Not enrolled · 2 courses" otherwise.
 *
 * @param {object} trail The trail.
 * @param {object} look The page's look.
 * @returns {string}
 */
const metaOf = (trail: Trail, look: Look): string => {
    // A program's learner is its only reader (it is the viewer's own allocation): the progress alone.
    if (trail.kind === 'program') {
        return progressOf(trail, look);
    }
    return fill(look.strings.landing_trail_whenjoin, trail.enrolled
        ? {a: look.strings.calendar_trailenrolled, b: progressOf(trail, look)}
        : {a: look.strings.calendar_trailnotenrolled, b: coursesOf(look.strings, trail.steps.length)});
};

/**
 * A count of trails: "1 trail", "3 trails".
 *
 * @param {object} strings The page's strings.
 * @param {number} count The count.
 * @returns {string}
 */
const trailsOf = (strings: Strings, count: number): string =>
    (count === 1 ? strings.calendar_trailcountone : fill(strings.calendar_trailcountmany, count));

/**
 * The toolbar's count: "1 trail · 5 courses"; with programs held, "2 programs · 1 trail" (or the programs alone).
 *
 * @param {object} strings The page's strings.
 * @param {object} answer The trails answer.
 * @returns {string}
 */
export const countOf = (strings: Strings, answer: TrailAnswer): string => {
    const programs = answer.trails.filter((trail) => trail.kind === 'program').length;
    const trails = answer.trails.length - programs;
    if (programs === 0) {
        return fill(strings.landing_trail_whenjoin, {
            a: trailsOf(strings, trails),
            b: coursesOf(strings, answer.trails.reduce((sum, trail) => sum + trail.steps.length, 0)),
        });
    }
    const counted = programs === 1 ? strings.calendar_programcountone : fill(strings.calendar_programcountmany, programs);
    return trails === 0 ? counted : fill(strings.landing_trail_whenjoin, {a: counted, b: trailsOf(strings, trails)});
};

/**
 * A program's state as its status label's words ("Overdue", "Not open yet"); '' for an open program or a trail, which
 * carry none.
 *
 * @param {object} strings The page's strings.
 * @param {object} trail The row.
 * @returns {string}
 */
const statusOf = (strings: Strings, trail: Trail): string => {
    if (trail.kind !== 'program') {
        return '';
    }
    switch (trail.status) {
        case 'completed':
            return strings.calendar_programstatus_completed;
        case 'future':
            return strings.calendar_programstatus_future;
        case 'failed':
            return strings.calendar_programstatus_failed;
        case 'overdue':
            return strings.calendar_programstatus_overdue;
        default:
            return '';
    }
};

/**
 * The words a dependency the timeline draws no line for adds to a step's line: "after the set X", "after an earlier
 * step" when its name is withheld. The line as it was for a step with none.
 *
 * @param {object} step The step.
 * @param {string} line The step's line so far.
 * @param {object} strings The page's strings.
 * @returns {string}
 */
const waitsLine = (step: TrailStep, line: string, strings: Strings): string => {
    if (step.waits === 'set') {
        return step.waitsname !== '' ? fill(strings.calendar_programwaitsset, {a: line, b: step.waitsname})
            : fill(strings.calendar_programwaitssetany, line);
    }
    if (step.waits === 'step') {
        return step.waitsname !== '' ? fill(strings.calendar_programwaitsstep, {a: line, b: step.waitsname})
            : fill(strings.calendar_programwaitsstepany, line);
    }
    return line;
};

/**
 * A date's parts as one compact line: a literal holding a word ("4 de dez." in Portuguese) gives way to a space, so the
 * agenda's date column holds it ("4 dez."); the order and the month's spelling stay the language's.
 *
 * @param {Array} parts The formatter's parts.
 * @returns {string}
 */
const compact = (parts: Intl.DateTimeFormatPart[]): string => parts
    .map((part) => (part.type === 'literal' && /\p{L}/u.test(part.value) ? ' ' : part.value))
    .join('').replace(/\s+/g, ' ').trim();

/**
 * A day as a short compact date ("Dec 10", "10 dez.").
 *
 * @param {string} iso The day, YYYY-MM-DD.
 * @param {string|undefined} language The language tag.
 * @returns {string}
 */
const shortOf = (iso: string, language: string | undefined): string => {
    try {
        return compact(new Intl.DateTimeFormat(language, {...SHORT_DAY, timeZone: 'UTC'})
            .formatToParts(new Date(`${iso}T00:00:00Z`)));
    } catch (error) {
        return say(iso, SHORT_DAY, language);
    }
};

/**
 * What the view's filters are handed: the trail choice and "Only mine", then the page's own controls; the zoom and its
 * change on a desktop (none on a phone, whose agenda has no timeline).
 */
type TrailFiltersProps = {
    strings: Strings,
    filter: TrailFilter,
    answer: TrailAnswer | null,
    onChange: (fields: Partial<TrailFilter>) => void,
    zoom?: Zoom,
    onZoom?: (zoom: Zoom) => void,
    phone?: boolean,
    children?: ReactNode,
};

/**
 * The Trilhas view's toolbar row: "Trail" (every trail the answer offers, "All trails" first) drawn as a button with the
 * trail's icon over a real select, "Trail or program" with two groups, programs first, once the answer offers a program
 * (D10; a program's value is `p` and its id, trails.ts pickedOf()), "Only mine" as a toggle button, the page's category
 * picker and "Clear filters", then
 * on a desktop the timeline's zoom ("Days", "Weeks", "Months": a group of real buttons, the zoom shown pressed), and the
 * count of what is drawn at the end. The event types are not part of it.
 *
 * @param {object} props See TrailFiltersProps.
 * @returns {object} The row.
 */
export const TrailFilters = ({strings, filter, answer, onChange, zoom = 'day', onZoom, phone = false, children}:
    TrailFiltersProps) => {
    const options = answer ? answer.options : [];
    const trails = options.filter((option) => option.kind === 'trail');
    const programs = options.filter((option) => option.kind === 'program');
    const kept = oneOf(filter);
    const both = programs.length > 0;
    // A program kept by the address stays chosen while the answer offers it; the select would otherwise show "every one".
    const value = kept.program > 0 ? `p${kept.program}` : String(kept.trail);
    const trailOptions = trails.map((option) => (
        <option key={option.key} value={String(option.id)}>{option.name}</option>
    ));
    return (
        <div className="dim-cal__toolbar dim-cal__trailtools" data-region="dim-cal-trailfilters">
            <label className={`dim-cal__trailpick${value !== '0' ? ' dim-cal__trailpick--chosen' : ''}`}>
                <TrailIcon />
                <span className="visually-hidden">{both ? strings.calendar_trailorprogram : strings.calendar_trail}</span>
                <select
                    className="dim-cal__trailselect"
                    data-action="dim-cal-trail"
                    value={value}
                    onChange={(event) => onChange(pickedOf(event.currentTarget.value))}
                >
                    <option value="0">{both ? strings.calendar_trailorprogramall : strings.calendar_trailall}</option>
                    {programs.length > 0 ? (
                        <optgroup label={strings.calendar_programs}>
                            {programs.map((option) => (
                                <option key={option.key} value={`p${option.id}`}>{option.name}</option>
                            ))}
                        </optgroup>
                    ) : null}
                    {programs.length > 0 && trails.length > 0 ? (
                        <optgroup label={strings.calendar_trails}>{trailOptions}</optgroup>
                    ) : null}
                    {programs.length > 0 ? null : trailOptions}
                </select>
                <i className="fa fa-chevron-down dim-cal__trailcaret" aria-hidden="true"></i>
            </label>
            <button
                type="button"
                className="btn btn-secondary dim-cal__trailmine"
                data-action="dim-cal-trailmine"
                aria-pressed={filter.mine}
                onClick={() => onChange({mine: !filter.mine})}
            >
                <i className="fa fa-user" aria-hidden="true"></i>
                {strings.calendar_trailmine}
            </button>
            {children}
            <span className="dim-cal__spacer"></span>
            {onZoom && !phone ? (
                <span
                    className="dim-cal__trailzoom"
                    role="group"
                    aria-label={strings.calendar_trailzoom}
                    data-region="dim-cal-trailzoom"
                >
                    {ZOOMS.map((one) => (
                        <button
                            key={one}
                            type="button"
                            className="dim-cal__trailzoombtn"
                            data-action="dim-cal-trailzoom"
                            data-zoom={one}
                            aria-pressed={one === zoom}
                            onClick={() => onZoom(one)}
                        >
                            {zoomLabel(strings, one)}
                        </button>
                    ))}
                </span>
            ) : null}
            {answer && answer.trails.length > 0 ? (
                <span className="dim-cal__trailcount" data-region="dim-cal-trailcount">{countOf(strings, answer)}</span>
            ) : null}
        </div>
    );
};

/**
 * The fold each trail drawn arrived with (trails.ts arrivedOf()), taken in the render it is first drawn in, so it is
 * never painted with another; a new answer of the page starts again from none.
 *
 * @param {Array} ids The trails drawn, by id.
 * @param {boolean} fresh Whether this render meets a new answer of the page.
 * @returns {object} Trail id => open.
 */
const useArrivals = (ids: string[], fresh: boolean): Folds => {
    const [arrivals, setArrivals] = useState<Folds>({});
    const arriving = fresh ? {} : arrivedOf(arrivals, ids);
    if (arriving !== arrivals) {
        setArrivals(arriving);
    }
    return arriving;
};

/**
 * The view.
 *
 * @param {object} props See TrailViewProps.
 * @returns {object} The region.
 */
const TrailView = ({look, month, answer, today, now, phone, captionid, chosen = '', zoom = 'day', firstday = 0, icons = NO_ICONS,
    covers = true, fetch, scope = '', nav, onRange, onMonth, onDrawn, onWidth}: TrailViewProps) => {
    const root = useRef<HTMLElement | null>(null);
    const width = useRef<(width: number) => void>(onWidth);
    width.current = onWidth;
    const [seen, setSeen] = useState<TrailAnswer | null>(answer);
    const [win, setWin] = useState<Win>(() => freshWin(answer, month, 0, scope));
    const [popped, setPopped] = useState<Popped | null>(null);
    // The reader's own folds, kept across every load and answer.
    const [folds, setFolds] = useState<Folds>({});
    const [inview, setInview] = useState<string>('');
    const control = useRef<ScrollControl | null>(null);
    const viewed = useRef<{first: number, last: number}>({first: 0, last: 0});
    const ranged = useRef<string>('');
    const busy = useRef<boolean>(false);
    const generation = useRef<number>(win.generation);
    const wanted = useRef<Want | null>(null);
    const finding = useRef<Pending | null>(null);
    // The reader's last action's number: a course's popover opens only for the action that asked for it.
    const asked = useRef<number>(0);
    // A month whose request failed is not asked for again by the scroll, only by the reader's next action.
    const failed = useRef<string>('');
    // The filters and the scope the months held were asked with: a load asked with others is dropped when it comes.
    const scoped = useRef<string>(scope);
    scoped.current = scope;
    // The zoom a month's answer is added at: a load on its way when the zoom switches meets the new cap.
    const zooming = useRef<Zoom>(zoom);
    zooming.current = zoom;

    // A new answer from the page (a first paint, a filter, Back or Forward) is a new set of months, whose trails arrive
    // afresh: one chosen alone opens, whatever the reader's fold of it was.
    const fresh = seen !== answer;
    if (fresh) {
        setSeen(answer);
        setWin((was) => freshWin(answer, month, was.generation + 1, scope));
        setFolds((was) => freshFolds(was, answer));
    }
    generation.current = win.generation;

    const merged = useMemo(() => mergedOf(win.loaded, look.zone), [win.loaded, look.zone]);
    const ids = useMemo(() => merged.trails.map((one) => one.key), [merged]);
    const arriving = useArrivals(ids, fresh);

    /**
     * Whether a trail's steps are shown: the reader's own fold, else the one it arrived with.
     *
     * @param {string} key The row's key.
     * @returns {boolean}
     */
    const isOpen = (key: string): boolean => openOf(key, folds, arriving);
    const allopen = ids.every(isOpen);
    const days = useMemo(() => windowDays(win.loaded.months), [win.loaded]);
    const columns = days.length + (win.loading ? SKELETON_DAYS : 0);
    const timeline = !phone && merged.trails.length > 0;

    useEffect(() => {
        const frame = root.current?.parentElement || null;
        if (!frame || typeof ResizeObserver === 'undefined') {
            return undefined;
        }
        const observer = new ResizeObserver((entries) => {
            entries.forEach((entry) => {
                // The phone decision reads the frame's width only, as the grids' do.
                if (entry.target === frame && entry.contentRect.width > 0) {
                    width.current(entry.contentRect.width);
                }
            });
        });
        observer.observe(frame);
        return () => observer.disconnect();
    }, []);

    // A new answer closes the popover: its step may be gone.
    useEffect(() => setPopped(null), [answer]);

    // With no timeline drawn the toolbar's title is the page's own again.
    useEffect(() => {
        if (!timeline) {
            ranged.current = '';
            onRange?.(null);
        }
    }, [timeline]);

    // A row and its bar lit together: a month dropped or a trail folded may take one of them away under the pointer, so
    // the pair is put out rather than left half lit.
    useLayoutEffect(() => {
        root.current?.querySelectorAll<HTMLElement>('[data-lit]').forEach((element) => element.removeAttribute('data-lit'));
    }, [win.loaded, folds, arriving]);

    // The page's count and choice follow what is drawn, in the frame it is drawn in.
    useLayoutEffect(() => onDrawn?.(merged), [merged]);

    // A search for a course that is given up, or done, lets its Pending token go.
    useEffect(() => () => finding.current?.resolve(), []);

    const close = useCallback((refocus: boolean): void => {
        setPopped((was) => {
            if (was && refocus) {
                was.opener.focus();
            }
            return null;
        });
    }, []);

    /**
     * Let a search for a course go: its target is reached or given up.
     *
     * @returns {void}
     */
    const found = (): void => {
        finding.current?.resolve();
        finding.current = null;
    };

    /**
     * Ask for the months beside what is held (the batch of {@see batchOf()}: one, or by months up to three, the target
     * the one beside what is held and the rest beyond it) and add them when they come, unless a new set of months came
     * first; one request at a time.
     *
     * They wait for no press on the page, as every other answer of the calendar does ({@see jump()}): each bar held keeps its
     * node and its place, the scroll moved by what comes before it, and a drag on the overview, one long press, is what asks
     * for them. A trail that only the new months hold may still put its row between two. A request that brings no month
     * does wait: its skeleton leaves with nothing in its place, and a scroll at that end moves back by its days.
     *
     * @param {string} target The month beside what is held, YYYY-MM.
     * @returns {void}
     */
    const extend = (target: string): void => {
        // A filter changed and the page's answer for it is on its way: no month is added to the months asked before.
        if (!fetch || busy.current || scoped.current !== win.scope) {
            return;
        }
        busy.current = true;
        const set = generation.current;
        const askedwith = win.scope;
        const ahead = target > win.loaded.months[win.loaded.months.length - 1];
        const count = batchOf(zooming.current, win.loaded.months.length);
        setWin((was) => ({...was, loading: ahead}));
        const pending = new Pending('theme_dimensions/calendar:trailmonth');
        fetch(ahead ? target : monthAfter(target, 1 - count), count)
            .then(async(got) => {
                if (scoped.current !== askedwith) {
                    // Dropped below: it brings no month.
                    await pressThrough();
                }
                setWin((was) => {
                    if (was.generation !== set || scoped.current !== askedwith) {
                        return was;
                    }
                    const grown = extendLoaded(was.loaded, got, capOf(zooming.current));
                    if (!grown) {
                        return {...was, loading: false};
                    }
                    const shift = grown.shift === 0 ? was.shift : {key: was.shift.key + 1, days: grown.shift};
                    return {...was, loaded: grown.loaded, shift: shift, loading: false};
                });
                return got;
            })
            .catch(async() => {
                // The scroll asks for this month no more; a target that needs it tries again, a few times at most.
                failed.current = target;
                await pressThrough();
            })
            .finally(() => {
                busy.current = false;
                pending.resolve();
                // Always a new state, so what is wanted is pursued again: a load dropped, refused or turned away while
                // this one was on its way leaves no target stranded.
                setWin((was) => ({...was, loading: false}));
            });
    };

    /**
     * Ask for a month that is not beside what is held, with the next: a new set of months in place of the held ones.
     *
     * @param {string} target The month, YYYY-MM.
     * @returns {void}
     */
    const jump = (target: string): void => {
        if (!fetch || busy.current || scoped.current !== win.scope) {
            return;
        }
        busy.current = true;
        const set = generation.current;
        const askedwith = win.scope;
        const pending = new Pending('theme_dimensions/calendar:trailmonth');
        fetch(target, OPENING_MONTHS)
            .then(async(got) => {
                // Other months in place of the held ones: a course pressed meanwhile keeps its click.
                await pressThrough();
                setWin((was) => (was.generation === set && scoped.current === askedwith
                    ? freshWin(got, target, was.generation + 1, askedwith)
                    : was));
                return got;
            })
            .catch(() => {
                // The scroll asks for this month no more; a target that needs it tries again, a few times at most.
                failed.current = target;
            })
            .finally(() => {
                busy.current = false;
                pending.resolve();
                setWin((was) => ({...was, loading: false}));
            });
    };

    /**
     * Bring a month into what is held: nothing when it is, the month beside what is held, or a new set of months.
     *
     * @param {string} target The month, YYYY-MM.
     * @returns {void}
     */
    const reach = (target: string): void => {
        const months = win.loaded.months;
        if (months.includes(target)) {
            return;
        }
        if (target === monthAfter(months[months.length - 1], 1) || target === monthAfter(months[0], -1)) {
            extend(target);
        } else {
            jump(target);
        }
    };

    /**
     * Open a step's popover on its bar, the scroll ended; nothing when the reader folded the trail meanwhile, which
     * would leave the popover on a hidden opener.
     *
     * @param {string} trailkey The row's key.
     * @param {string} stepkey The step's key.
     * @returns {void}
     */
    const openOn = (trailkey: string, stepkey: string): void => {
        const bar = root.current?.querySelector<HTMLElement>(
            `[data-trail="${trailkey}"] [data-region="dim-cal-trailstep"][data-step="${stepkey}"]`
        );
        if (bar && !bar.closest('[hidden]')) {
            setPopped({trail: trailkey, step: stepkey, opener: bar});
        }
        found();
    };

    /**
     * The scroll to a course's bar ended for the action that asked for it: open the popover when the bar was reached,
     * else let the search go.
     *
     * @param {string} trailkey The row's key.
     * @param {string} stepkey The step's key.
     * @param {boolean} reached Whether the bar was reached.
     * @returns {void}
     */
    const arrived = (trailkey: string, stepkey: string, reached: boolean): void => {
        if (reached) {
            openOn(trailkey, stepkey);
        } else {
            found();
        }
    };

    /**
     * Go on to what is wanted: scroll to it when its month is held, else ask for the month (the next render goes on);
     * given up after {@see TRIES} months asked for.
     *
     * @returns {void}
     */
    const pursue = (): void => {
        const want = wanted.current;
        const scroller = control.current;
        if (!want || !scroller) {
            return;
        }
        if (want.tries > TRIES) {
            wanted.current = null;
            found();
            return;
        }
        if (want.kind === 'month') {
            const at = days.indexOf(`${want.month}-01`);
            if (at < 0) {
                want.tries++;
                reach(want.month);
                return;
            }
            wanted.current = null;
            scroller.go({kind: 'day', index: at});
            return;
        }
        if (want.kind === 'today') {
            const at = days.indexOf(today);
            if (at < 0) {
                want.tries++;
                reach(today.slice(0, 7));
                return;
            }
            wanted.current = null;
            scroller.go({kind: 'today', index: at, month: days.indexOf(`${today.slice(0, 7)}-01`)});
            return;
        }
        const step = merged.trails.find((trail) => trail.key === want.trail)?.steps.find((one) => one.key === want.step);
        if (!step) {
            wanted.current = null;
            found();
            return;
        }
        const bar = barOf(step, days, look.zone);
        if (bar) {
            wanted.current = null;
            const ticket = asked.current;
            scroller.go({kind: 'step', index: bar.from})
                .then((reached) => {
                    // A newer action owns the search; a target not reached for this one gives it up.
                    if (ticket === asked.current) {
                        arrived(want.trail, want.step, reached);
                    }
                    return reached;
                })
                .catch(found);
            return;
        }
        want.tries++;
        reach(look.zone.day(step.start > 0 ? step.start : step.end).slice(0, 7));
    };

    // Once a month asked for is held, go on to what was wanted.
    useEffect(() => pursue(), [win]);

    /**
     * Go on to a new target: a search for a course on its way is given up first, so its Pending token is let go.
     *
     * @param {object} next The target.
     * @returns {void}
     */
    const aim = (next: Want): void => {
        asked.current++;
        failed.current = '';
        found();
        wanted.current = next;
        pursue();
    };

    /**
     * A course's row: scroll the timeline to its bar, then open the bar's popover; a course with no date opens it on
     * the row.
     *
     * @param {object} trail The trail.
     * @param {object} step The step.
     * @param {object} row The row's button.
     * @returns {void}
     */
    const find = (trail: Trail, step: TrailStep, row: HTMLElement): void => {
        asked.current++;
        failed.current = '';
        found();
        if (!dated(step)) {
            wanted.current = null;
            setPopped({trail: trail.key, step: step.key, opener: row});
            return;
        }
        finding.current = new Pending('theme_dimensions/calendar:trailfind');
        wanted.current = {kind: 'step', trail: trail.key, step: step.key, tries: 0};
        pursue();
    };

    if (nav) {
        nav.current = {
            /**
             * A month back or ahead of the first day in view.
             *
             * @param {number} direction -1 back, 1 ahead.
             * @returns {boolean} Whether the timeline took it.
             */
            step: (direction: number): boolean => {
                if (!timeline || days.length === 0) {
                    return false;
                }
                const first = days[viewed.current.first] ?? days[0];
                aim({kind: 'month', month: monthStep(first, direction), tries: 0});
                return true;
            },
            /**
             * Today, from its month's 1st.
             *
             * @returns {boolean} Whether the timeline took it.
             */
            today: (): boolean => {
                if (!timeline) {
                    return false;
                }
                aim({kind: 'today', tries: 0});
                return true;
            },
        };
    }

    /**
     * The scroller's report of the days in view: the toolbar's title, the band's month in view, and a month asked for
     * at an end of what is held.
     *
     * @param {number} first The first day in view.
     * @param {number} last The last day in view.
     * @param {string} near The end reached, if any.
     * @returns {void}
     */
    const viewing = (first: number, last: number, near: Near): void => {
        if (days.length === 0) {
            return;
        }
        const from = days[Math.min(first, days.length - 1)];
        const to = days[Math.min(last, days.length - 1)];
        viewed.current = {first: Math.min(first, days.length - 1), last: Math.min(last, days.length - 1)};
        const range = `${from.slice(0, 7)}:${to.slice(0, 7)}`;
        if (range !== ranged.current) {
            ranged.current = range;
            onRange?.({first: from, last: to});
        }
        setInview((was) => (was === from.slice(0, 7) ? was : from.slice(0, 7)));
        const months = win.loaded.months;
        let target = '';
        if (near === 'end') {
            target = monthAfter(months[months.length - 1], 1);
        } else if (near === 'start') {
            target = monthAfter(months[0], -1);
        }
        // At the cap with the first day held in view (every day held fits the scroller), the next month would only drop
        // days in view: the months held stay.
        const full = near === 'end' && months.length >= capOf(zoom) && first === 0;
        if (target !== '' && target !== failed.current && !full) {
            extend(target);
        }
    };

    /**
     * The scroll settled: the address's month is the first day in view's.
     *
     * @param {number} first The first day in view.
     * @returns {void}
     */
    const settled = (first: number): void => {
        const day = days[Math.min(first, days.length - 1)];
        if (day) {
            onMonth?.(day.slice(0, 7));
        }
    };

    /**
     * Light a step's bar and row together, for a mouse only: a touch has no hover, and a tap must not leave one lit.
     *
     * @param {string} key The step's key.
     * @param {boolean} on Whether the pointer came in or went out.
     * @returns {Function} The handler.
     */
    const lit = (key: string, on: boolean) => (event: PointerEvent<HTMLElement>): void => {
        if (event.pointerType !== 'mouse') {
            return;
        }
        root.current?.querySelectorAll<HTMLElement>(`[data-pair="${key}"]`).forEach((element) => {
            element.toggleAttribute('data-lit', on);
        });
    };

    /**
     * Fold a trail's steps away, or unfold them: the view's own state, never saved.
     *
     * @param {string} key The row's key.
     * @returns {void}
     */
    const fold = (key: string): void => {
        const open = isOpen(key);
        setFolds((was) => ({...was, [key]: !open}));
    };

    /**
     * Expand every trail drawn when any is folded, or fold every one when all are open: the reader's own folds.
     *
     * @returns {void}
     */
    const foldAll = (): void => {
        setFolds((was) => foldedAll(was, ids, allopen));
    };

    /**
     * Core's chevrons inside a fold, as the server renders them: open, and folded in either direction.
     *
     * Trusted HTML: the server's own pix icons ({@see calendar_page::fold_icons()}), never user content.
     *
     * @returns {object}
     */
    const chevrons = () => (
        <>
            <Html name="expanded-icon icon-no-margin" html={icons.expanded} />
            <span className="collapsed-icon icon-no-margin">
                <Html name="dir-rtl-hide" html={icons.collapsed} />
                <Html name="dir-ltr-hide" html={icons.collapsedrtl} />
            </span>
        </>
    );

    const todayat = days.indexOf(today);
    // The opening aims at today only when the month opened on (the one the page or the reader asked for) holds it.
    const openat = today.startsWith(win.loaded.months[0]) ? todayat : -1;
    const grid = {'--dim-cal-trail-days': String(columns)} as CSSProperties;
    const poppedtrail = popped ? merged.trails.find((trail) => trail.key === popped.trail) : undefined;
    const poppedstep = poppedtrail?.steps.find((step) => step.key === popped?.step);
    const learner = merged.trails.some((trail) => trail.enrolled);
    // Kind chips, the programs' legend and their states' swatches only while a program is held: a site without programs
    // keeps the trails' view as it was.
    const mixed = merged.trails.some((trail) => trail.kind === 'program');
    const programstates = PROGRAM_LEGEND.filter((state) => merged.trails.some((trail) =>
        trail.steps.some((step) => step.state === state)));
    const starts = win.loaded.months.map((one) => ({month: one, at: days.indexOf(`${one}-01`), length: monthDays(one).length}));
    // By days the header draws the days; off them the weeks (their lines only by months), and no weekend is shaded.
    const bydays = zoom === 'day';
    const cells = bydays ? [] : weekCells(days, firstday);

    /**
     * A short day of an instant, in the viewer's timezone.
     *
     * @param {number} timestamp The instant, in seconds.
     * @returns {string}
     */
    const shortDay = (timestamp: number): string => shortOf(look.zone.day(timestamp), look.language);

    /**
     * The agenda's date of a step: its end, else its start, else nothing.
     *
     * @param {object} step The step.
     * @returns {string}
     */
    const stepDay = (step: TrailStep): string => {
        const at = step.end > 0 ? step.end : step.start;
        return at > 0 ? shortDay(at) : '';
    };

    /**
     * A day of an instant in full, for a marker's name ("Completed on 9 October 2026").
     *
     * @param {number} timestamp The instant, in seconds.
     * @returns {string}
     */
    const longDay = (timestamp: number): string => say(look.zone.day(timestamp), LONG_DAY, look.language);

    /**
     * The other rows held that hold a step's course (D9).
     *
     * @param {object} trail The step's row.
     * @param {object} step The step.
     * @returns {Array}
     */
    const elsewhere = (trail: Trail, step: TrailStep) => alsoIn(merged.trails, trail, step);

    /**
     * A step's line under its name in the trail column: its dates (a program's step with none says so, and its
     * completion), its state in words where colour alone would say it, a dependency the timeline draws no line for, and
     * another row holding its course.
     *
     * @param {object} trail The step's row.
     * @param {object} step The step.
     * @returns {string}
     */
    const stepLine = (trail: Trail, step: TrailStep): string => {
        let line = datesLine(step, look);
        if (trail.kind === 'program' && !dated(step)) {
            if (step.type !== 'course') {
                line = fill(look.strings.calendar_programnodatestype, typeLabel(look.strings, step.type));
            } else if (step.state === 'done' && step.completed > 0) {
                line = fill(look.strings.calendar_programnodatesdone, shortDay(step.completed));
            } else {
                line = look.strings.calendar_programnodates;
            }
        }
        if (PROGRAM_LEGEND.includes(step.state)) {
            line = fill(look.strings.landing_trail_whenjoin, {a: stateLabel(look.strings, step.state), b: line});
        }
        line = waitsLine(step, line, look.strings);
        const others = elsewhere(trail, step);
        if (others.length > 0) {
            line = fill(others[0].kind === 'program' ? look.strings.calendar_alsoinprogram : look.strings.calendar_alsointrail,
                line);
        }
        return line;
    };

    /**
     * The pair a mouse lights together, a step's bar and its row: the row's key with the step's, so two rows of the
     * two kinds never light each other's.
     *
     * @param {object} trail The step's row.
     * @param {object} step The step.
     * @returns {string}
     */
    const pairOf = (trail: Trail, step: TrailStep): string => `${trail.key}-${step.key}`;

    /**
     * Whether a step's popover is the open one.
     *
     * @param {object} trail The step's row.
     * @param {object} step The step.
     * @returns {boolean}
     */
    const popping = (trail: Trail, step: TrailStep): boolean => popped?.trail === trail.key && popped.step === step.key;

    /**
     * A diamond named by its day, on a day held: a step's or a program's completion.
     *
     * @param {number} timestamp The completion.
     * @param {string} key Its key.
     * @returns {object|null}
     */
    const completion = (timestamp: number, key: string) => {
        const at = dayAt(timestamp, days, look.zone);
        return at < 0 ? null : (
            <span
                key={key}
                className="dim-cal__traildiamond dim-cal__traildiamond--done dim-cal__traildiamond--completion"
                style={{gridColumn: String(at + 2), gridRow: '1'}}
                role="img"
                aria-label={fill(look.strings.calendar_programcompletedon, longDay(timestamp))}
                data-region="dim-cal-trailcompletion"
            ></span>
        );
    };

    /**
     * A program step's completion diamond, on its day; none for a trail's step or a step not completed.
     *
     * @param {object} trail The step's row.
     * @param {object} step The step.
     * @returns {object|null}
     */
    const stepCompletion = (trail: Trail, step: TrailStep) =>
        (trail.kind === 'program' && step.state === 'done' ? completion(step.completed, 'completion') : null);

    /**
     * A row's kind as a status label with its icon ("Program", "Trail"), drawn while a program is held.
     *
     * @param {object} trail The row.
     * @returns {object|null}
     */
    const kindChip = (trail: Trail) => (mixed ? (
        <span className={`dim-cal__trailkind dim-cal__trailkind--${trail.kind}`} data-region="dim-cal-trailkind">
            <KindIcon kind={trail.kind} />
            {trail.kind === 'program' ? look.strings.calendar_kindprogram : look.strings.calendar_trail}
        </span>
    ) : null);

    /**
     * A program's state as a status label ("Overdue", "Not open yet"), none for an open program or a trail.
     *
     * @param {object} trail The row.
     * @returns {object|null}
     */
    const statusChip = (trail: Trail) => {
        const words = statusOf(look.strings, trail);
        return words === '' ? null : (
            <span
                className={`dim-cal__trailstatus dim-cal__trailstatus--${trail.status}`}
                data-region="dim-cal-trailstatus"
            >{words}</span>
        );
    };

    /**
     * The button that opens a step's popover: a bar of the timeline or a row of the phone's agenda, named by the step.
     *
     * @param {object} trail The trail.
     * @param {object} step The step.
     * @param {string} className Its classes.
     * @param {object} style Its grid placement.
     * @param {object} content What it draws.
     * @returns {object}
     */
    const opener = (trail: Trail, step: TrailStep, className: string, style: CSSProperties | undefined, content: ReactNode) => (
        <button
            type="button"
            className={className}
            style={style}
            aria-label={stepLabel(step, look, now)}
            aria-expanded={popping(trail, step)}
            data-region="dim-cal-trailstep"
            data-step={step.key}
            data-pair={pairOf(trail, step)}
            data-state={step.state || undefined}
            onClick={(event) => setPopped({trail: trail.key, step: step.key, opener: event.currentTarget})}
            onPointerEnter={lit(pairOf(trail, step), true)}
            onPointerLeave={lit(pairOf(trail, step), false)}
        >{content}</button>
    );

    /**
     * One step's row of the desktop grid: its button (number and name) in the trail column, its bar and its diamond; a
     * program's step its type's icon and the diamond of its completion, inset one level inside a set.
     *
     * @param {object} trail The trail.
     * @param {object} step The step.
     * @returns {object}
     */
    const stepRow = (trail: Trail, step: TrailStep) => {
        const program = trail.kind === 'program';
        const bar = barOf(step, days, look.zone);
        const chip = bar ? chipLeft(bar, days.length, zoom) : null;
        const tone = step.state ? `--${step.state}` : '';
        let drawn = null;
        let diamond = null;
        if (bar) {
            const classes = 'dim-cal__trailbar' + (tone ? ` dim-cal__trailbar${tone}` : '')
                + (bar.before ? ' dim-cal__trailbar--before' : '')
                + (bar.after ? ' dim-cal__trailbar--after' : '')
                + (bar.milestone ? ' dim-cal__trailbar--milestone' : '')
                + (step.next ? ' dim-cal__trailbar--next' : '');
            // A bar too narrow for its name draws none; its accessible name is the step's all the same.
            drawn = opener(trail, step, classes, {gridColumn: `${bar.from + 2} / ${bar.to + 3}`, gridRow: '1'},
                namedBar(bar, zoom) ? step.name : null);
            if (bar.milestone) {
                diamond = (
                    <span
                        className={'dim-cal__traildiamond' + (tone ? ` dim-cal__traildiamond${tone}` : '')}
                        style={{gridColumn: String(bar.to + 2), gridRow: '1'}}
                        aria-hidden="true"
                    ></span>
                );
            }
        }
        const dates = stepLine(trail, step);
        return (
            <div
                className={'dim-cal__trailrow dim-cal__trailrow--step' + (step.group !== '' ? ' dim-cal__trailrow--inset' : '')}
                key={step.key}
                data-step={step.key}
            >
                <span className="dim-cal__traillabel dim-cal__trailsteplabel">
                    <button
                        type="button"
                        className="dim-cal__trailfind"
                        data-region="dim-cal-trailrow"
                        data-step={step.key}
                        data-pair={pairOf(trail, step)}
                        aria-label={dated(step) ? fill(look.strings.calendar_trailshow, `${step.name}, ${dates}`) : undefined}
                        aria-haspopup="dialog"
                        aria-expanded={popping(trail, step)}
                        onClick={(event) => find(trail, step, event.currentTarget)}
                        onPointerEnter={lit(pairOf(trail, step), true)}
                        onPointerLeave={lit(pairOf(trail, step), false)}
                    >
                        <span className={'dim-cal__trailnum' + (tone ? ` dim-cal__trailnum${tone}` : '')} aria-hidden="true">
                            {step.position}
                        </span>
                        <span className="dim-cal__trailnames">
                            <span className="dim-cal__trailname">
                                {program ? <TypeIcon type={step.type} /> : null}
                                {step.name}
                            </span>
                            <small
                                className={`dim-cal__traildates${dated(step) ? '' : ' dim-cal__traildates--none'}`}
                                data-region="dim-cal-traildates"
                            >{dates}</small>
                        </span>
                        {dated(step) ? (
                            <i className="fa fa-crosshairs dim-cal__traillocate" aria-hidden="true"></i>
                        ) : null}
                    </button>
                </span>
                {drawn}
                {diamond}
                {stepCompletion(trail, step)}
                {chip !== null ? (
                    <span
                        className="dim-cal__trailnoend"
                        style={{'--dim-cal-chip-start': `${chip}rem`} as CSSProperties}
                        aria-hidden="true"
                    >{look.strings.calendar_trailopenchip}</span>
                ) : null}
            </div>
        );
    };

    /**
     * One trail of the desktop grid: its row (the fold, the name, the line under it, its span), its steps and the
     * connectors between them.
     *
     * @param {object} trail The trail.
     * @returns {object}
     */
    const trailRows = (trail: Trail) => {
        const open = isOpen(trail.key);
        const span = trailBarOf(trail, days, look.zone);
        const steps = `dim-cal-trailsteps-${trail.key}`;
        const links = linksOf(trail.steps, days, look.zone, open, zoom);
        const program = trail.kind === 'program';
        const places = placesOf(trail.steps);
        const due = program ? dayAt(trail.due, days, look.zone) : -1;
        return (
            <div className="dim-cal__trail" key={trail.key} role="group" aria-label={trail.name} data-trail={trail.key}>
                <div
                    className={'dim-cal__trailrow dim-cal__trailrow--trail'
                        + (chosen === trail.key ? ' dim-cal__trailrow--chosen' : '')}
                >
                    <span className="dim-cal__traillabel dim-cal__trailcaption">
                        <button
                            type="button"
                            className={`btn btn-icon icons-collapse-expand dim-cal__trailfold${open ? '' : ' collapsed'}`}
                            data-action="dim-cal-trailfold"
                            aria-expanded={open}
                            aria-controls={steps}
                            aria-label={fill(program ? look.strings.calendar_programtoggle : look.strings.calendar_trailtoggle,
                                trail.name)}
                            onClick={() => fold(trail.key)}
                        >
                            {chevrons()}
                        </button>
                        <span className="dim-cal__trailnames">
                            <a className="dim-cal__trailname dim-cal__trailname--trail" href={safeHref(trail.url, look.home)}>
                                {trail.name}
                            </a>
                            <span className="dim-cal__trailmetaline">
                                {kindChip(trail)}
                                <small className="dim-cal__trailmeta" data-region="dim-cal-trailmeta">{metaOf(trail, look)}</small>
                                {statusChip(trail)}
                            </span>
                        </span>
                    </span>
                    {span ? (
                        <span
                            className={'dim-cal__trailspan' + (span.before ? ' dim-cal__trailspan--before' : '')
                                + (span.after ? ' dim-cal__trailspan--after' : '')}
                            style={{gridColumn: `${span.from + 2} / ${span.to + 3}`, gridRow: '1'}}
                            data-action="dim-cal-trailspan"
                            aria-hidden="true"
                            onClick={() => fold(trail.key)}
                        ></span>
                    ) : null}
                    {span && !span.after && !span.open ? (
                        <span
                            className="dim-cal__traildiamond dim-cal__traildiamond--trail"
                            style={{gridColumn: String(span.to + 2), gridRow: '1'}}
                            data-action="dim-cal-trailspan"
                            aria-hidden="true"
                            onClick={() => fold(trail.key)}
                        ></span>
                    ) : null}
                    {program && trail.status === 'completed' ? completion(trail.completed, 'completion') : null}
                    {due >= 0 ? (
                        <span
                            className="dim-cal__traildue"
                            style={{gridColumn: String(due + 2), gridRow: '1'}}
                            role="img"
                            aria-label={fill(look.strings.calendar_programdue, longDay(trail.due))}
                            data-region="dim-cal-traildue"
                        >
                            <span className="dim-cal__trailduetag" aria-hidden="true">
                                {fill(look.strings.calendar_programduetag, shortDay(trail.due))}
                            </span>
                        </span>
                    ) : null}
                </div>
                <div className="dim-cal__trailsteprows" id={steps} hidden={!open}>
                    {trail.steps.map((step, index) => {
                        const group = places[index].heading ? trail.groups.find((one) => one.key === step.group) : undefined;
                        return (
                            <Fragment key={step.key}>
                                {places[index].heading ? (
                                    <div className="dim-cal__trailrow dim-cal__trailrow--set" data-region="dim-cal-trailset">
                                        <h4 className="dim-cal__traillabel dim-cal__trailsteplabel dim-cal__trailsetlabel">
                                            <span className="dim-cal__trailsetname">{group ? group.label : ''}</span>
                                            {group && group.rule !== '' ? (
                                                <small className="dim-cal__trailsetrule">{group.rule}</small>
                                            ) : null}
                                        </h4>
                                    </div>
                                ) : null}
                                {stepRow(trail, step)}
                            </Fragment>
                        );
                    })}
                    {trail.stepstruncated ? (
                        <div className="dim-cal__trailrow dim-cal__trailrow--more" data-region="dim-cal-trailmore">
                            <span className="dim-cal__traillabel dim-cal__trailsteplabel dim-cal__trailmorelabel">
                                <a href={safeHref(trail.url, look.home)}>{look.strings.calendar_programtruncated}</a>
                            </span>
                        </div>
                    ) : null}
                    {links.length > 0 ? (
                        <span className="dim-cal__traillinks" data-region="dim-cal-traillinks" aria-hidden="true">
                            {links.map((piece, index) => (
                                <span
                                    key={`${index}-${piece.kind}`}
                                    className={`dim-cal__traillink dim-cal__traillink--${piece.kind}`}
                                    style={{
                                        '--dim-cal-link-start': `${piece.left}rem`,
                                        top: `${piece.top}rem`,
                                        width: `${piece.width}rem`,
                                        height: `${piece.height}rem`,
                                    } as CSSProperties}
                                ></span>
                            ))}
                        </span>
                    ) : null}
                </div>
            </div>
        );
    };

    /**
     * The band above the days: one segment per month held, its name a button that scrolls to its 1st and stays at the
     * start of the days while the segment is in view; a month on its way is a skeleton at the end.
     *
     * @returns {object}
     */
    const band = () => (
        <div
            className="dim-cal__trailrow dim-cal__trailrow--band"
            role="group"
            aria-label={look.strings.calendar_trailmonths}
            data-region="dim-cal-trailmonths"
        >
            <span className="dim-cal__traillabel" aria-hidden="true"></span>
            {starts.map((entry) => (
                <span
                    key={entry.month}
                    className={`dim-cal__trailmonth${entry.month === inview ? ' dim-cal__trailmonth--inview' : ''}`}
                    style={{gridColumn: `${entry.at + 2} / ${entry.at + entry.length + 2}`, gridRow: '1'}}
                >
                    <button
                        type="button"
                        className="dim-cal__trailmonthname"
                        data-action="dim-cal-trailmonth"
                        data-month={entry.month}
                        aria-current={entry.month === inview ? 'true' : undefined}
                        onClick={() => aim({kind: 'month', month: entry.month, tries: 0})}
                    >
                        {say(`${entry.month}-01`, zoom === 'month' ? MONTH_ONLY : MONTH_YEAR, look.language)}
                    </button>
                </span>
            ))}
            {win.loading ? (
                <span
                    className="dim-cal__trailmonth dim-cal__trailmonth--loading"
                    style={{gridColumn: `${days.length + 2} / ${columns + 2}`, gridRow: '1'}}
                    data-region="dim-cal-trailloading"
                    aria-hidden="true"
                >
                    <span className="dim-cal__trailskeleton"></span>
                </span>
            ) : null}
        </div>
    );

    /**
     * The desktop grid, in its scroller, and its legend.
     *
     * @returns {object}
     */
    const desk = () => (
        <>
            <TrailScroll
                days={columns}
                todayat={todayat}
                openat={openat}
                opening={String(win.generation)}
                shift={win.shift}
                zoom={zoom}
                control={control}
                onView={viewing}
                onSettle={settled}
                strings={look.strings}
            >
                <div className="dim-cal__trailgrid" data-region="dim-cal-trailgrid" style={grid}>
                    {band()}
                    <div className="dim-cal__trailrow dim-cal__trailrow--head">
                        <span className="dim-cal__traillabel dim-cal__trailheading">
                            {ids.length > 1 ? (
                                <button
                                    type="button"
                                    className={'btn btn-icon icons-collapse-expand dim-cal__trailfold dim-cal__trailfoldall'
                                        + (allopen ? '' : ' collapsed')}
                                    data-action="dim-cal-trailfoldall"
                                    aria-expanded={allopen}
                                    aria-controls={ids.map((key) => `dim-cal-trailsteps-${key}`).join(' ')}
                                    aria-label={allopen ? look.strings.calendar_trailcollapseall
                                        : look.strings.calendar_trailexpandall}
                                    onClick={foldAll}
                                >
                                    {chevrons()}
                                </button>
                            ) : null}
                            <span aria-hidden="true">{look.strings.calendar_trailheading}</span>
                        </span>
                        {bydays ? days.map((iso, index) => (
                            <span
                                aria-hidden="true"
                                key={iso}
                                className={`dim-cal__trailday${isWeekend(iso) ? ' dim-cal__trailday--weekend' : ''}`
                                    + `${index === todayat ? ' dim-cal__trailday--today' : ''}`
                                    + `${iso.endsWith('-01') && index > 0 ? ' dim-cal__trailday--first' : ''}`}
                                data-day={iso}
                            >
                                <span className="dim-cal__trailweekday">{say(iso, WEEKDAY, look.language)}</span>
                                <span className="dim-cal__traildaynum">{Number(iso.slice(8, 10))}</span>
                            </span>
                        )) : cells.map((cell) => (
                            <span
                                aria-hidden="true"
                                key={cell.first}
                                className={'dim-cal__trailweek'
                                    + (zoom === 'week' && today >= cell.first && today <= cell.last
                                        ? ' dim-cal__trailweek--today' : '')
                                    + (cell.first.endsWith('-01') && cell.at > 0 ? ' dim-cal__trailweek--first' : '')}
                                style={{gridColumn: `${cell.at + 2} / ${cell.at + cell.length + 2}`, gridRow: '1'}}
                                data-region="dim-cal-trailweek"
                                data-week={cell.first}
                            >
                                {weekLabelled(cell, zoom) ? (
                                    <>
                                        <span className="dim-cal__trailweekmonth">{weekLabel(cell, look.language).kicker}</span>
                                        <span className="dim-cal__trailweekdays">{weekLabel(cell, look.language).days}</span>
                                    </>
                                ) : null}
                            </span>
                        ))}
                    </div>
                    <div className="dim-cal__trailground" aria-hidden="true">
                        {bydays ? days.map((iso, index) => (isWeekend(iso) ? (
                            <span
                                key={iso}
                                className="dim-cal__trailweekend"
                                style={{'--dim-cal-trail-at': String(index)} as CSSProperties}
                            ></span>
                        ) : null)) : null}
                        {cells.filter((cell) => cell.at > 0 && !cell.first.endsWith('-01')).map((cell) => (
                            <span
                                key={cell.first}
                                className="dim-cal__trailweekline"
                                style={{'--dim-cal-trail-at': String(cell.at)} as CSSProperties}
                            ></span>
                        ))}
                        {starts.filter((entry) => entry.at > 0).map((entry) => (
                            <span
                                key={entry.month}
                                className="dim-cal__trailmonthedge"
                                style={{'--dim-cal-trail-at': String(entry.at)} as CSSProperties}
                            ></span>
                        ))}
                        {todayat >= 0 ? (
                            <span
                                className="dim-cal__trailnow"
                                style={{'--dim-cal-trail-at': String(todayat)} as CSSProperties}
                            ></span>
                        ) : null}
                        {todayat >= 0 ? (
                            <span
                                className="dim-cal__trailnowtag"
                                data-region="dim-cal-trailnowtag"
                                style={{'--dim-cal-trail-at': String(todayat)} as CSSProperties}
                            >{look.strings.calendar_today}</span>
                        ) : null}
                    </div>
                    {merged.trails.map((trail) => trailRows(trail))}
                </div>
            </TrailScroll>
            <ul className="dim-cal__traillegend" data-region="dim-cal-traillegend">
                {learner ? [...LEGEND, ...programstates].map((state) => (
                    <li key={state}>
                        <span className={`dim-cal__trailswatch dim-cal__trailswatch--${state}`} aria-hidden="true"></span>
                        {stateLabel(look.strings, state)}
                    </li>
                )) : null}
                <li>
                    <span className="dim-cal__trailswatch" aria-hidden="true"></span>
                    {look.strings.calendar_trailnotenrolled}
                </li>
                <li>
                    <span className="dim-cal__traildiamond dim-cal__traildiamond--legend" aria-hidden="true"></span>
                    {mixed ? look.strings.calendar_traillegendmilestone : look.strings.calendar_trailexpected}
                </li>
                {mixed ? (
                    <li>
                        <span className="dim-cal__traillegendlink" aria-hidden="true"></span>
                        {look.strings.calendar_traillegendlink}
                    </li>
                ) : null}
                <li>
                    <span className="dim-cal__traillegendnow" aria-hidden="true"></span>
                    {look.strings.calendar_today}
                </li>
            </ul>
        </>
    );

    /**
     * The phone's "Today" line.
     *
     * @returns {object}
     */
    const todayLine = () => (
        <li className="dim-cal__trailtoday" data-region="dim-cal-trailtoday">
            <span className="dim-cal__trailtodayword">{look.strings.calendar_today}</span>
            <span className="dim-cal__trailtodayline" aria-hidden="true"></span>
            <span className="dim-cal__trailtodaydate">{shortOf(today, look.language)}</span>
        </li>
    );

    /**
     * A step of the phone's agenda: its date (a dash for a program's step with none), its number and name (a program's
     * step after its type's icon), its dates or a program step's line, and its state.
     *
     * @param {object} trail The step's row.
     * @param {object} step The step.
     * @returns {object}
     */
    const agendaStep = (trail: Trail, step: TrailStep) => {
        const program = trail.kind === 'program';
        return opener(trail, step, 'dim-cal__trailstepname', undefined, (
            <>
                <span className="dim-cal__trailstepdate">
                    {program && !dated(step) ? <span aria-hidden="true">—</span> : stepDay(step)}
                </span>
                <span className="dim-cal__trailstepbar" aria-hidden="true"></span>
                <span className="dim-cal__trailsteptext">
                    <span className="dim-cal__trailstepline">
                        {program ? <TypeIcon type={step.type} /> : null}
                        {`${step.position}. ${step.name}`}
                    </span>
                    <span className="dim-cal__trailwhen">{program ? stepLine(trail, step) : stepWhen(step, look)}</span>
                    {step.state ? (
                        <span className={`dim-cal__trailstate dim-cal__trailstate--${step.state}`}>
                            {stateLine(step, look, now)}
                        </span>
                    ) : null}
                </span>
            </>
        ));
    };

    /**
     * The phone's agenda.
     *
     * @returns {object}
     */
    const agenda = () => (
        <div className="dim-cal__trailagenda" data-region="dim-cal-trailagenda">
            {merged.trails.map((trail) => {
                const at = todayIndex(trail.steps, now);
                const program = trail.kind === 'program';
                const places = placesOf(trail.steps);
                const progress = trail.enrolled ? progressOf(trail, look) : coursesOf(look.strings, trail.steps.length);
                // Past SEGMENTS_MAX a segment per step is too thin to read: one bar of the share done instead.
                const segmented = trail.steps.length <= SEGMENTS_MAX;
                return (
                    <section
                        className="dim-cal__trail dim-cal__trailsheet"
                        key={trail.key}
                        aria-label={trail.name}
                        data-trail={trail.key}
                    >
                        <div className="dim-cal__trailsheethead">
                            {mixed || statusOf(look.strings, trail) !== '' ? (
                                <span className="dim-cal__trailmetaline">
                                    {kindChip(trail)}
                                    {statusChip(trail)}
                                </span>
                            ) : null}
                            <h3 className="dim-cal__trailtitle">
                                <a href={safeHref(trail.url, look.home)}>{trail.name}</a>
                            </h3>
                            <small className="dim-cal__trailprogress">
                                {program && trail.due > 0
                                    ? fill(look.strings.landing_trail_whenjoin, {
                                        a: progress,
                                        b: fill(look.strings.calendar_programduetag, shortDay(trail.due)),
                                    })
                                    : progress}
                            </small>
                        </div>
                        {trail.enrolled && !segmented ? (
                            <span className="dim-cal__trailmeter" data-region="dim-cal-trailmeter" aria-hidden="true">
                                <span
                                    className="dim-cal__trailmeterfill"
                                    style={{width: `${Math.round(100 * trail.done / Math.max(1, trail.steps.length))}%`}}
                                ></span>
                            </span>
                        ) : null}
                        {trail.enrolled && segmented ? (
                            <span className="dim-cal__trailsegments" aria-hidden="true">
                                {trail.steps.map((step) => (
                                    <span
                                        key={step.key}
                                        className={'dim-cal__trailsegment'
                                            + (step.state ? ` dim-cal__trailsegment--${step.state}` : '')}
                                    ></span>
                                ))}
                            </span>
                        ) : null}
                        <ol className="dim-cal__trailsteps">
                            {trail.steps.map((step, index) => {
                                const group = places[index].heading
                                    ? trail.groups.find((one) => one.key === step.group) : undefined;
                                return (
                                    <Fragment key={step.key}>
                                        {index === at ? todayLine() : null}
                                        {places[index].heading ? (
                                            <li
                                                className="dim-cal__trailsethead"
                                                role="presentation"
                                                data-region="dim-cal-trailset"
                                            >
                                                <h4 className="dim-cal__trailsetlabel">
                                                    <span className="dim-cal__trailsetname">{group ? group.label : ''}</span>
                                                    {group && group.rule !== '' ? (
                                                        <small className="dim-cal__trailsetrule">{group.rule}</small>
                                                    ) : null}
                                                </h4>
                                            </li>
                                        ) : null}
                                        <li
                                            className={`dim-cal__trailstep${step.state ? ` dim-cal__trailstep--${step.state}` : ''}`
                                                + (step.group !== '' ? ' dim-cal__trailstep--inset' : '')}
                                        >
                                            {agendaStep(trail, step)}
                                        </li>
                                    </Fragment>
                                );
                            })}
                            {at === trail.steps.length ? todayLine() : null}
                        </ol>
                        {trail.stepstruncated ? (
                            <p className="dim-cal__trailmore" data-region="dim-cal-trailmore">
                                <a href={safeHref(trail.url, look.home)}>{look.strings.calendar_programtruncated}</a>
                            </p>
                        ) : null}
                    </section>
                );
            })}
        </div>
    );

    return (
        <section
            ref={root}
            className={'dim-cal__trails' + (phone ? ' dim-cal__trails--phone' : '')
                + (!phone && zoom !== 'day' ? ` dim-cal__trails--${zoom}` : '')}
            role="region"
            aria-labelledby={captionid}
            data-region="dim-cal-trails"
        >
            {merged.truncated ? <p className="dim-cal__status">{look.strings.calendar_trailstruncated}</p> : null}
            {merged.trails.length === 0 ? (
                <p className="dim-cal__empty" data-region="dim-cal-trailsempty">{look.strings.calendar_trailsempty}</p>
            ) : null}
            {timeline ? desk() : null}
            {merged.trails.length > 0 && phone ? agenda() : null}
            {popped && poppedtrail && poppedstep ? (
                <TrailPopover
                    look={look}
                    trail={poppedtrail}
                    step={poppedstep}
                    opener={popped.opener}
                    sheet={phone}
                    now={now}
                    covers={covers}
                    also={alsoIn(merged.trails, poppedtrail, poppedstep)}
                    onClose={close}
                />
            ) : null}
        </section>
    );
};

export default TrailView;
