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
 * The class competency report, drawn in React (phase 6 part two of docs/competency/PLAN.md).
 *
 * report/competency/index.php without a learner renders the shell (theme_dimensions\output\class_report_view)
 * with configuration and strings; the learners and the figures come from the theme's web services, which read
 * the system report class_ratings headlessly, so access, the group rule, the stored filters and the chosen
 * columns are the report's, as on core's table. Three regions load on their own:
 *
 * - the rows (theme_dimensions_class_report_rows): a sort or a page reloads them alone;
 * - the band (theme_dimensions_class_report_summary): a filter or the search reload it with the rows;
 * - the columns (theme_dimensions_set_class_report_preference, the preference's one writer): a column change
 *   is written, and the rows and the band are read again only once the write has landed, because the report
 *   reads the columns in initialise() and the band's figures are over the shown columns. A width is written
 *   and read again by nobody: it is presentation.
 *
 * The newest choice wins. What the reader asked for is drawn at the press and kept in a ref (wanted), so a second
 * choice made before the first is back is built on it. The writes go one after another, whatever they write; nothing
 * is read while one waits, a read already in flight is dropped, and one read after the last write is everybody's. A
 * read that fails says so with a retry. A write that fails stays pending, kind by kind (the filters, the columns): the
 * rows say so, the control keeps the choice, and the next thing the reader does, the retry included, sends it again
 * first. What else was asked meanwhile is read whether it lands or not. While the filters chosen are not stored, the rows
 * are not those the chips name, and their download is held back; it is held too while the columns on show are not the
 * stored ones, which are the file's. An error goes as the next attempt starts, so a second one in a row is announced again.
 *
 * Every request posts the activity and the group in force: those the page was opened on (the props'), then the reader's
 * own choice in the panel. They are parameters of the report and no stored filter, so a choice is read at once; the
 * page's address follows it (aim()), and a reload or a shared link opens on the same. The group is never -1, so a read
 * never depends on the session's choice changing in another tab. One request is in flight per region in effect: core's ajax
 * cannot abort, so each region numbers its requests and drops any answer but the newest. The search is sent
 * 300 ms after the last key, from two characters. The first load draws skeletons with aria-busy; later ones
 * keep the old rows, dimmed, under a 2 px line. The view (Automatic, Table, Cards) is remembered in this browser
 * only, and Automatic is the cards under a 576 px container.
 *
 * A grader's rating cell carries the grading dialogue's hooks; theme_dimensions/classratings (armed by the
 * shell) opens core's dialogue from it and, when it closes, dispatches RATED on the shell's root: the view reads
 * the rows (the page kept) and the band again. Composed after local_evidencehub's hub/HubView.tsx, without its
 * scope, presets, selection, dock and drawer.
 *
 * @module     theme_dimensions/classreport/ClassReportView
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useCallback, useEffect, useMemo, useRef, useState} from 'react';
import type {ReactElement} from 'react';
import {rememberView, storedView, useNarrow} from '../datareport/layout';
import {Pager} from '../datareport/Pager';
import {hold} from '../datareport/pending';
import {RowsRegion} from '../datareport/Rows';
import {pagePress, pressThrough} from '../filterline/press';
import {replaceKeeping} from '../listing/history';
import {Band} from './Band';
import {Bar} from './Bar';
import {Cards} from './Cards';
import {LEAD, SIZING} from './cells';
import {allValues, withChoice, without} from './filters';
import {Grid} from './Grid';
import {LearnerPicker} from './LearnerPicker';
import {aimedUrl, getRows, getSummary, resetFilters, setFilters, setPreference} from './repository';
import type {Target} from './repository';
import type {Aim, Choice, Column, Filter, LearnerRow, Preference, RowsAnswer, RowsQuery, SummaryAnswer, ViewMode,
    ViewProps} from './types';

/**
 * The event theme_dimensions/classratings dispatches on the shell's root when core's grading dialogue closes;
 * amd/src/classratings.js names the same literal (tests/local/classratings_source_test.php).
 */
export const RATED = 'theme_dimensions/classratings:rated';

/** The shell's root, the region classratings.js listens in (templates/competency_classreport_view.mustache). */
export const ROOT = '[data-region="dim-comp-classreport"]';

/** A write that failed, sent once more. */
type Repeat = () => void;

/** The kinds of write a read follows, each the name of its hold. */
const FILTERS = 'theme_dimensions/classreport:filters';
const COLUMNS = 'theme_dimensions/classreport:columns';

/** The wait before the search is sent, after the last key (data-report.md). */
const SEARCH_DELAY = 300;

/** The wait before a width set from the keyboard is saved, after the last key. */
const WIDTH_DELAY = 500;

/** The browser key the reader's view choice is remembered under: a convenience of this browser alone. */
const VIEW_KEY = 'theme_dimensions_classreport_view';

/** The columns the first skeleton draws, before the report has said which it shows. */
const SKELETON_COLUMNS = [LEAD, 'a', 'b', 'c', 'd'];

/**
 * The widths as the preference stores them.
 *
 * @param {object} map The widths by key.
 * @returns {Array} Each: key, width.
 */
const widthList = (map: Record<string, number>): {key: string, width: number}[] =>
    Object.entries(map).map(([key, width]) => ({key, width}));

/**
 * The preference to write for the columns in force and some widths.
 *
 * A reader on the default columns keeps them: no column is posted, which the server stores as "no choice" with
 * the widths beside it (classreportpreference::write()), so "Default columns" stays where it was.
 *
 * @param {boolean} usedefault Whether the default columns show.
 * @param {Array} chosen The chosen competency columns' keys, as the report shows them.
 * @param {object} widths The widths by key.
 * @returns {object} The preference.
 */
export const preferenceOf = (usedefault: boolean, chosen: string[], widths: Record<string, number>): Preference =>
    ({usedefault: false, columns: usedefault ? [] : chosen, widths: widthList(widths)});

/**
 * An answer with the columns the reader asked for, as the next one will show them once their write has landed.
 *
 * @param {object} answer The rows answer.
 * @param {Array|null} asked The competency columns' keys, or null for the default ones.
 * @returns {object} The answer, its columns and preference those asked for.
 */
const withColumns = (answer: RowsAnswer, asked: string[] | null): RowsAnswer => (asked === null
    ? {...answer, preference: {usedefault: true, columns: [], widths: []}}
    : {
        ...answer,
        columns: answer.columns.map((column) => (column.fixed ? column : {...column, active: asked.includes(column.key)})),
        chosen: asked,
        preference: {...answer.preference, usedefault: false, columns: asked},
    });

/**
 * The competency columns on show and those chosen, and whether they are the default ones.
 *
 * The choice is the course's: an activity shows some of its competencies, and all of its own where none is chosen.
 *
 * @param {object|null} rows The rows answer.
 * @returns {object} The keys on show, the whole choice with them in it, and whether the reader chose none.
 */
const competencyKeys = (rows: RowsAnswer | null): {active: string[], chosen: string[], usedefault: boolean} => {
    const active = (rows?.columns ?? []).filter((column) => !column.fixed && column.active).map((column) => column.key);

    return {
        active,
        chosen: [...new Set([...(rows?.chosen ?? []), ...active])],
        usedefault: rows?.preference.usedefault ?? true,
    };
};

/**
 * What the report can be narrowed to, by the parameter that does it.
 *
 * @param {object|null} rows The rows answer.
 * @returns {object|null} The activities and the groups, null before the first answer.
 */
const choicesOf = (rows: RowsAnswer | null): Record<keyof Aim, Choice[]> | null =>
    rows && {moduleid: rows.modules, groupid: rows.groups};

/**
 * Whether anything narrows the learners: a stored filter, the search or a group. An activity narrows the columns alone.
 *
 * @param {Array} filters The report's filters.
 * @param {string} search The search in force.
 * @param {number} groupid The group in force, 0 for none or in a course without groups.
 * @returns {boolean} True when clearing something may list more.
 */
const narrows = (filters: Filter[], search: string, groupid: number): boolean =>
    search !== '' || groupid > 0 || filters.some((filter) => filter.applied);

/**
 * The view.
 *
 * @param {object} props The props class_report_view::props() wrote; see ViewProps.
 * @returns {object} The view.
 */
const ClassReportView = (props: ViewProps): ReactElement => {
    const {labels, reportid} = props;
    // What the reads name; the state draws it.
    const target = useRef<Target>({courseid: props.courseid, moduleid: props.moduleid, groupid: props.groupid});
    const [aimed, setAimed] = useState<Target>(target.current);
    const root = useRef<HTMLDivElement | null>(null);
    // Automatic is cards under a 576 px container: the report's own width, not the window's.
    const narrow = useNarrow(root);
    const [view, setViewState] = useState<ViewMode>(() => storedView(VIEW_KEY));

    const initial: RowsQuery = {search: '', page: 0, perpage: props.perpage, sort: '', direction: 'asc'};
    const query = useRef<RowsQuery>(initial);
    const [current, setCurrent] = useState<RowsQuery>(initial);
    const [searchtext, setSearchtext] = useState('');

    const [rows, setRows] = useState<RowsAnswer | null>(null);
    const [rowsloading, setRowsloading] = useState(true);
    const [rowserror, setRowserror] = useState(false);
    // Whether the rows on screen, none included, answer for something other than what was asked last.
    const [unread, setUnread] = useState(false);
    // Whether what the error says is that a choice was not saved, and whether a choice on show (the filters, the
    // columns) is not stored (yet); the kinds of choice that are not, one answer of one kind leaving the other's.
    const [unsaved, setUnsaved] = useState(false);
    const [unstored, setUnstored] = useState(false);
    const unstoredkinds = useRef<Record<string, boolean>>({});
    const [summary, setSummary] = useState<SummaryAnswer | null>(null);
    const [bandloading, setBandloading] = useState(true);
    const [banderror, setBanderror] = useState(false);
    // A write in flight (filters, columns): both regions dim at the press, not when the write has answered.
    const [writing, setWriting] = useState(false);
    // The writes not landed yet that a read follows, and whether a read is owed once they are all back.
    const writes = useRef(0);
    const owed = useRef(false);
    // The turn of the next write; the newest write of each kind, and the ones among them that failed.
    const queue = useRef<Promise<unknown>>(Promise.resolve());
    const queued = useRef(0);
    const newest = useRef<Record<string, Repeat>>({});
    const failed = useRef<Record<string, Repeat>>({});
    // The filters the reader asked for, until an answer read with them is drawn; null while the answer's own stand.
    const wanted = useRef<Filter[] | null>(null);
    const [asked, setAsked] = useState<Filter[] | null>(null);
    // The columns the reader asked for, null for the default ones, put on an answer while their write has not landed.
    const columnsasked = useRef<string[] | null>(null);
    const [widths, setWidthsState] = useState<Record<string, number>>({});
    // The widths as they are now, for a write that waits or is repeated: every write of the preference carries them.
    const widthsnow = useRef<Record<string, number>>({});
    const [counted, setCounted] = useState<Record<string, Filter>>({});

    // The panel's counts asked for and not drawn yet: any read of the rows asks for them until one brings them.
    const countsowed = useRef(false);
    const rowsseq = useRef(0);
    const bandseq = useRef(0);
    const rowshold = useRef<(() => void) | null>(null);
    const bandhold = useRef<(() => void) | null>(null);
    const searchtimer = useRef<number | null>(null);
    const searchhold = useRef<(() => void) | null>(null);
    const widthsread = useRef(false);
    const widthtimer = useRef<number | null>(null);
    const widthhold = useRef<(() => void) | null>(null);
    const pendingwidths = useRef<Record<string, number> | null>(null);
    const flushref = useRef<() => void>(() => undefined);

    // Followed from the start: a press begun before an answer lands is known by then.
    useEffect(() => {
        pagePress();
    }, []);

    /**
     * Draw the widths, and keep them for the writes that carry them.
     *
     * @param {object} next The widths by key.
     * @returns {void}
     */
    const setWidths = useCallback((next: Record<string, number>): void => {
        widthsnow.current = next;
        setWidthsState(next);
    }, []);

    /**
     * Read a page of rows; an answer to an older request than the newest is dropped.
     *
     * @param {object} asked What to read.
     * @param {boolean} facets Whether the panel's counts can have moved, and so are asked for.
     * @returns {void}
     */
    const loadRows = useCallback((asked: RowsQuery, facets: boolean): void => {
        const seq = ++rowsseq.current;
        countsowed.current = countsowed.current || facets;
        if (!rowshold.current) {
            rowshold.current = hold('theme_dimensions/classreport:rows');
        }
        setRowsloading(true);
        if (Object.keys(failed.current).length === 0 && !pagePress().over()) {
            // Taken away as the read starts, so a second failure is a new alert; not under a press, which it would move.
            setRowserror(false);
        }
        getRows(target.current, asked, countsowed.current).then(async(answer) => {
            // A row replaced under the pointer loses its click.
            await pressThrough();
            if (seq !== rowsseq.current) {
                return;
            }
            if (answer.counted) {
                countsowed.current = false;
                setCounted(Object.fromEntries(answer.filters.map((filter) => [filter.name, filter])));
            }
            if (!widthsread.current) {
                widthsread.current = true;
                setWidths(Object.fromEntries(answer.preference.widths.map((entry) => [entry.key, entry.width])));
            }
            if (answer.page !== query.current.page) {
                // Past the last page (a filter shrank the rows): the server answered the last one.
                query.current = {...query.current, page: answer.page};
                setCurrent(query.current);
            }
            if (!failed.current[FILTERS]) {
                wanted.current = null;
                setAsked(null);
            }
            setRows(failed.current[COLUMNS] ? withColumns(answer, columnsasked.current) : answer);
            setRowserror(Object.keys(failed.current).length > 0);
            setUnread(Object.keys(failed.current).length > 0);
            setRowsloading(false);
            return;
        }).catch(async() => {
            // The line that says so goes in over the rows, and moves them under the pointer.
            await pressThrough();
            if (seq === rowsseq.current) {
                setRowserror(true);
                setUnread(true);
                setRowsloading(false);
            }
        });
    }, [setWidths]);

    /**
     * Read the band's figures; an answer to an older request than the newest is dropped.
     *
     * @param {object} asked The search to summarise.
     * @returns {void}
     */
    const loadBand = useCallback((asked: RowsQuery): void => {
        const seq = ++bandseq.current;
        if (!bandhold.current) {
            bandhold.current = hold('theme_dimensions/classreport:band');
        }
        setBandloading(true);
        if (!pagePress().over()) {
            setBanderror(false);
        }
        getSummary(target.current, asked.search).then(async(answer) => {
            // The band stands over the rows: what changes its height moves them.
            await pressThrough();
            if (seq === bandseq.current) {
                setSummary(answer);
                setBanderror(false);
                setBandloading(false);
            }
            return;
        }).catch(async() => {
            await pressThrough();
            if (seq === bandseq.current) {
                setBanderror(true);
                setBandloading(false);
            }
        });
    }, []);

    /**
     * Send again the writes that failed, if any: a read follows whether they land or not.
     *
     * @returns {boolean} Whether there was one.
     */
    const resend = useCallback((): boolean => {
        const again = Object.values(failed.current);
        if (again.length === 0) {
            return false;
        }
        owed.current = true;
        again.forEach((write) => write());

        return true;
    }, []);

    /**
     * Change what is asked for and read the regions it moves; while a write waits, or a failed one is sent again, the
     * read after it does.
     *
     * @param {object} change The parts of the query that change.
     * @param {boolean} readband Whether the band moves (and so the panel's counts).
     * @returns {void}
     */
    const run = useCallback((change: Partial<RowsQuery>, readband: boolean): void => {
        query.current = {...query.current, ...change};
        setCurrent(query.current);
        if (writes.current > 0) {
            owed.current = true;
            return;
        }
        if (resend()) {
            return;
        }
        loadRows(query.current, readband);
        if (readband) {
            loadBand(query.current);
        }
    }, [loadRows, loadBand, resend]);

    // Behat waits on these holds: each is released once the answer it waited for has been drawn.
    useEffect(() => {
        if (!rowsloading && rowshold.current) {
            rowshold.current();
            rowshold.current = null;
        }
    }, [rowsloading, rows, rowserror]);
    useEffect(() => {
        if (!bandloading && bandhold.current) {
            bandhold.current();
            bandhold.current = null;
        }
    }, [bandloading, summary, banderror]);

    // The first load: both regions, in parallel, each in a request of its own.
    useEffect(() => {
        loadRows(query.current, true);
        loadBand(query.current);
    }, [loadRows, loadBand]);

    // A rating given in core's dialogue: the rows of the same page and the band are read again. The hold is
    // taken in the event's own call, so Behat never sees a settled page between the close and the read.
    useEffect(() => {
        const element = root.current;
        const host: EventTarget = element?.closest(ROOT) ?? document;
        /**
         * Read both regions again after a rating.
         *
         * @returns {void}
         */
        const rated = (): void => {
            run({}, true);
        };
        host.addEventListener(RATED, rated);

        return () => host.removeEventListener(RATED, rated);
    }, [run]);

    // A pending search is dropped with the component, and its hold released; a pending width is saved.
    useEffect(() => () => {
        if (searchtimer.current !== null) {
            window.clearTimeout(searchtimer.current);
        }
        searchhold.current?.();
        flushref.current();
    }, []);

    /**
     * Remember the view and draw it.
     *
     * @param {string} chosen auto, table or cards.
     * @returns {void}
     */
    const setView = (chosen: ViewMode): void => {
        setViewState(chosen);
        rememberView(VIEW_KEY, chosen);
    };

    /**
     * Draw the search's text, and drop the one still to be sent.
     *
     * @param {string} text What the field holds.
     * @returns {void}
     */
    const typed = (text: string): void => {
        setSearchtext(text);
        if (searchtimer.current !== null) {
            window.clearTimeout(searchtimer.current);
            searchtimer.current = null;
        }
    };

    /**
     * The search as typed: sent 300 ms after the last key, from the minimum length; cleared at once.
     *
     * @param {string} text What the field holds.
     * @returns {void}
     */
    const onSearch = (text: string): void => {
        typed(text);
        const trimmed = text.trim();
        const applied = trimmed.length >= props.searchmin ? trimmed : '';
        if (applied === query.current.search) {
            searchhold.current?.();
            searchhold.current = null;
            return;
        }
        if (text === '') {
            searchhold.current?.();
            searchhold.current = null;
            run({search: '', page: 0}, true);
            return;
        }
        if (!searchhold.current) {
            searchhold.current = hold('theme_dimensions/classreport:search');
        }
        searchtimer.current = window.setTimeout(() => {
            searchtimer.current = null;
            run({search: applied, page: 0}, true);
            searchhold.current?.();
            searchhold.current = null;
        }, SEARCH_DELAY);
    };

    /**
     * Send a write once those before it have answered, so the server keeps the newest.
     *
     * @param {Function} write The write.
     * @returns {Promise} The write's own answer.
     */
    const inTurn = (write: () => Promise<unknown>): Promise<unknown> => {
        const turn = queued.current === 0 ? write() : queue.current.then(write);
        queued.current += 1;
        queue.current = turn.catch(() => undefined).then(() => {
            queued.current -= 1;
            return;
        });

        return turn;
    };

    /**
     * Write something the rows depend on, then read both regions again once no other write waits. The regions dim
     * at the press: the write is a round trip of its own, and the reader would otherwise wait for it with nothing
     * moving. Each write of a kind carries that kind whole, so a newer one stands for those before it: only the newest
     * is ever sent again. A kind that failed holds back no read of the other.
     *
     * @param {string} key The kind, FILTERS or COLUMNS.
     * @param {Function} write The write: core's filters, or the theme's preference.
     * @param {object} change What the read after the write asks for differently.
     * @returns {void}
     */
    const writeThenRead = (key: string, write: () => Promise<unknown>, change: Partial<RowsQuery>): void => {
        /**
         * Write it once more, from the retry.
         *
         * @returns {void}
         */
        const again = (): void => writeThenRead(key, write, change);
        const release = hold(key);
        writes.current += 1;
        setWriting(true);
        newest.current[key] = again;
        delete failed.current[key];
        if (Object.keys(failed.current).length === 0) {
            setRowserror(false);
            setUnsaved(false);
        }
        // The download is the server's: it gives the stored filters and the stored columns, not the ones on show.
        unstoredkinds.current[key] = true;
        setUnstored(true);
        // A read in flight was asked before this choice: its answer is not drawn, and another is owed for it.
        owed.current = owed.current || rowshold.current !== null || bandhold.current !== null;
        rowsseq.current += 1;
        bandseq.current += 1;
        inTurn(write).then(() => {
            query.current = {...query.current, ...change};
            owed.current = true;
            if (newest.current[key] === again) {
                delete unstoredkinds.current[key];
                setUnstored(Object.keys(unstoredkinds.current).length > 0);
            }
            return;
        }).catch(() => {
            if (newest.current[key] === again) {
                failed.current[key] = again;
            }
        }).finally(async() => {
            writes.current -= 1;
            if (writes.current === 0) {
                setWriting(false);
                if (owed.current) {
                    owed.current = false;
                    setCurrent(query.current);
                    loadRows(query.current, true);
                    loadBand(query.current);
                }
                if (Object.keys(failed.current).length > 0) {
                    await pressThrough();
                    // Unless the reader sent it again meanwhile.
                    if (Object.keys(failed.current).length > 0) {
                        setRowserror(true);
                        setUnread(true);
                        setUnsaved(true);
                    }
                }
            }
            release();
        });
    };

    /**
     * Write what the reader has just chosen, a write of another kind that failed first: every action sends it again.
     *
     * @param {string} key The kind, FILTERS or COLUMNS.
     * @param {Function} write The write.
     * @param {object} change What the read after the write asks for differently.
     * @returns {void}
     */
    const choose = (key: string, write: () => Promise<unknown>, change: Partial<RowsQuery>): void => {
        // This choice stands for the one of its own kind that failed.
        delete failed.current[key];
        resend();
        writeThenRead(key, write, change);
    };

    /**
     * Repeat what failed: the writes that did not land, whose read follows them, or the read alone; while a write
     * waits, the read after it.
     *
     * @param {Function} read The region's read.
     * @returns {void}
     */
    const retry = (read: () => void): void => {
        if (resend()) {
            return;
        }
        if (writes.current > 0) {
            owed.current = true;
            return;
        }
        read();
    };

    /**
     * Draw the filters asked for and store them in core's store, then read both regions again from the first page.
     *
     * @param {Array} next Every filter of the report, as asked for.
     * @param {Function} write The write: core's set or reset.
     * @returns {void}
     */
    const writeFilters = (next: Filter[], write: () => Promise<boolean>): void => {
        wanted.current = next;
        setAsked(next);
        choose(FILTERS, write, {page: 0});
    };

    /**
     * Store a new set of filters: the whole of it, since core replaces the whole.
     *
     * @param {Array} next Every filter of the report, as asked for.
     * @returns {void}
     */
    const storeFilters = (next: Filter[]): void =>
        writeFilters(next, () => setFilters(reportid, target.current, allValues(next)));

    /**
     * Narrow the report to an activity or a group, or release it; the page's address says so.
     *
     * @param {object} change The activity, the group or both, 0 for none.
     * @returns {boolean} Whether anything changed: a read is then owed.
     */
    const aim = (change: Partial<Aim>): boolean => {
        const next = {...target.current, ...change};
        if (next.moduleid === target.current.moduleid && next.groupid === target.current.groupid) {
            return false;
        }
        target.current = next;
        setAimed(next);
        replaceKeeping(aimedUrl(
            window.location.href,
            next,
            next.groupid !== props.groupid || new URL(window.location.href).searchParams.has('group'),
        ));

        return true;
    };

    /**
     * Release everything of the panel: the stored filters, the activity and the group.
     *
     * @param {boolean} searched Whether a search was just cleared, which is read even when the filters' write fails.
     * @returns {void}
     */
    const releaseAll = (searched: boolean): void => {
        const moved = aim({moduleid: 0, groupid: 0});
        if (wanted.current === null && !filters.some((filter) => filter.applied)) {
            run({page: 0}, true);
            return;
        }
        writeFilters(without(filters), () => resetFilters(reportid, target.current));
        if (searched || moved) {
            // Neither is part of the write: each is read even when the write fails.
            query.current = {...query.current, page: 0};
            owed.current = true;
        }
    };

    // The panel draws each filter as the rows last counted it, its applied values as the reader asked for them.
    const filters: Filter[] = (asked ?? rows?.filters ?? []).map((filter) => (counted[filter.name]
        ? {...filter, options: counted[filter.name].options}
        : filter));

    const allcolumns = rows?.columns ?? [];
    const {active: activekeys, chosen: chosenkeys, usedefault} = competencyKeys(rows);

    /**
     * Show or hide one competency: the choice is written, then the rows and the band are read with it. The menu
     * answers at once; the grid follows when the rows come back with the column.
     *
     * @param {string} key The column key.
     * @param {boolean} on Whether to show it.
     * @returns {void}
     */
    const onColumn = (key: string, on: boolean): void => {
        if (!on && activekeys.length < 2) {
            return;
        }
        if (on && chosenkeys.length + 1 > props.maxcolumns) {
            return;
        }
        const next = on ? [...chosenkeys, key] : chosenkeys.filter((chosen) => chosen !== key);
        columnsasked.current = next;
        if (rows) {
            setRows(withColumns(rows, next));
        }
        choose(COLUMNS, () => setPreference(props.courseid,
            {usedefault: false, columns: next, widths: widthList(widthsnow.current)}), {});
    };

    /**
     * Save the widths waiting to be saved, if any: once, whatever number of steps led to them.
     *
     * @returns {void}
     */
    const flushWidths = (): void => {
        if (widthtimer.current !== null) {
            window.clearTimeout(widthtimer.current);
            widthtimer.current = null;
        }
        const next = pendingwidths.current;
        pendingwidths.current = null;
        if (next !== null) {
            const release = hold('theme_dimensions/classreport:width');
            inTurn(() => setPreference(props.courseid, preferenceOf(usedefault, chosenkeys, next)))
                .catch(() => undefined).finally(release);
        }
        widthhold.current?.();
        widthhold.current = null;
    };
    // The timer and the unmount call the newest flush, which writes the columns as they are then.
    flushref.current = flushWidths;

    /**
     * One column's width, drawn at once; null restores its default. A drag's release and a double click write it
     * now; a key step (defer) waits for the last key, or for the handle to lose the focus.
     *
     * @param {string} key The column key.
     * @param {number|null} width Pixels, or null.
     * @param {boolean} defer Whether to wait for more steps before writing.
     * @returns {void}
     */
    const onWidth = (key: string, width: number | null, defer = false): void => {
        const next = {...widths};
        if (width === null) {
            delete next[key];
        } else {
            next[key] = width;
        }
        setWidths(next);
        pendingwidths.current = next;
        if (!defer) {
            flushWidths();
            return;
        }
        if (widthtimer.current !== null) {
            window.clearTimeout(widthtimer.current);
        }
        if (!widthhold.current) {
            widthhold.current = hold('theme_dimensions/classreport:widthkeys');
        }
        widthtimer.current = window.setTimeout(() => flushref.current(), WIDTH_DELAY);
    };

    /**
     * Sort by a column: a second press on the sorted one turns the order round, whether the first is answered or not.
     * The arrow is the order asked for, drawn at the press.
     *
     * @param {string} key The column key.
     * @returns {void}
     */
    const onSort = (key: string): void => {
        const direction = query.current.sort === key && query.current.direction === 'asc' ? 'desc' : 'asc';
        run({sort: key, direction, page: 0}, false);
    };

    const list: LearnerRow[] = useMemo(() => (rows?.rows ?? []).map((row) => ({...row, id: row.userid})), [rows]);
    const choices = choicesOf(rows);
    const tableurl = aimedUrl(props.tableurl, aimed, choices !== null && choices.groupid.length > 0);
    const identity = allcolumns.filter((column) => column.key.startsWith('identity:'));
    const competencies = allcolumns.filter((column) => !column.fixed && column.active);
    const shown = allcolumns.filter((column) => column.key === LEAD || (!column.fixed && column.active));
    const cards = view === 'cards' || (view === 'auto' && narrow);
    // The rows as the reader views them; the region draws them only once an answer has some.
    let body: ReactElement | null = null;
    if (rows !== null) {
        body = cards ? (
            <Cards labels={labels} columns={competencies} identity={identity} rows={list} single={narrow} />
        ) : (
            <Grid
                labels={labels}
                columns={shown}
                identity={identity}
                rows={list}
                widths={widths}
                sort={current.sort}
                direction={current.direction}
                onSort={onSort}
                onWidth={onWidth}
                onWidthCommit={() => flushref.current()}
            />
        );
    }
    const skeleton: Column[] = SKELETON_COLUMNS.map((key) => ({
        key,
        title: key === LEAD ? labels.learner : '',
        sortable: false,
        "default": true,
        active: true,
        fixed: key === LEAD,
    }));

    return (
        <div
            className={'dim-comp-rview-root' + (narrow ? ' dim-comp-rview-root--narrow' : '')}
            ref={root}
            data-region="dim-comp-rview-view"
        >
            <div className="dim-comp-rview-head">
                <LearnerPicker labels={labels} searchmin={props.searchmin} target={aimed} />
                <Bar
                    labels={labels}
                    assets={props.assets}
                    narrow={narrow}
                    total={rows === null ? null : rows.total}
                    filters={filters}
                    columns={allcolumns.filter((column) => !column.key.startsWith('identity:'))}
                    maxcolumns={props.maxcolumns}
                    elsewhere={chosenkeys.length - activekeys.length}
                    usedefault={usedefault}
                    haswidths={Object.keys(widths).length > 0}
                    view={view}
                    search={searchtext}
                    searchmin={props.searchmin}
                    searching={rowsloading}
                    tableurl={tableurl}
                    downloadurl={props.downloadurl}
                    formats={props.formats}
                    aim={aimed}
                    choices={choices}
                    appliedsearch={current.search}
                    downloadable={rows !== null && rows.total > 0}
                    downloadheld={unstored}
                    onSearch={onSearch}
                    onFilter={(filter, value) => storeFilters(withChoice(wanted.current ?? filters, filter, value))}
                    onRemoveFilter={(filter) => storeFilters(without(wanted.current ?? filters, filter))}
                    onAim={(change) => {
                        if (aim(change)) {
                            run({page: 0}, true);
                        }
                    }}
                    onClearFilters={() => releaseAll(false)}
                    onClearAll={() => {
                        typed('');
                        searchhold.current?.();
                        searchhold.current = null;
                        const searched = query.current.search !== '';
                        query.current = {...query.current, search: ''};
                        releaseAll(searched);
                    }}
                    onColumn={onColumn}
                    onDefaultColumns={() => {
                        // The server forgets the widths with the column choice.
                        setWidths({});
                        columnsasked.current = null;
                        if (rows) {
                            setRows(withColumns(rows, null));
                        }
                        // Sent again after a failure, it keeps a width set since.
                        choose(COLUMNS, () => setPreference(props.courseid,
                            Object.keys(widthsnow.current).length > 0
                                ? preferenceOf(true, [], widthsnow.current)
                                : {usedefault: true, columns: [], widths: []}), {});
                    }}
                    onResetWidths={() => {
                        setWidths({});
                        const release = hold('theme_dimensions/classreport:width');
                        inTurn(() => setPreference(props.courseid, preferenceOf(usedefault, chosenkeys, {})))
                            .catch(() => undefined).finally(release);
                    }}
                    onView={setView}
                />
            </div>
            <Band
                labels={labels}
                summary={summary}
                activity={aimed.moduleid > 0}
                loading={bandloading || writing}
                error={banderror}
                onRetry={() => retry(() => loadBand(query.current))}
            />
            <RowsRegion
                labels={labels}
                loading={rowsloading || writing}
                // No rows is an answer only for what was asked last: until that is read, there are none to show.
                loaded={rows !== null && !(unread && rows.total === 0)}
                error={rowserror}
                problem={unsaved ? labels.saveerror : labels.loaderror}
                total={rows?.total ?? 0}
                filtered={narrows(filters, current.search, aimed.groupid)}
                cards={cards}
                narrow={narrow}
                skeleton={{columns: skeleton, lead: LEAD, widths, sizing: SIZING}}
                onRetry={() => retry(() => loadRows(query.current, true))}
            >
                {body}
            </RowsRegion>
            {rows !== null && rows.total > 0 ? (
                <Pager
                    labels={labels}
                    page={current.page}
                    perpage={current.perpage}
                    perpages={props.perpages}
                    total={rows.total}
                    shown={rows.rows.length}
                    narrow={narrow}
                    onPage={(page) => run({page}, false)}
                    onPerpage={(perpage) => run({perpage, page: 0}, false)}
                />
            ) : null}
        </div>
    );
};

export default ClassReportView;
