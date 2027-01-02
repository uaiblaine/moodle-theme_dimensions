var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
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
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { rememberView, storedView, useNarrow } from "../datareport/layout";
import { Pager } from "../datareport/Pager";
import { hold } from "../datareport/pending";
import { RowsRegion } from "../datareport/Rows";
import { pagePress, pressThrough } from "../filterline/press";
import { replaceKeeping } from "../listing/history";
import { Band } from "./Band";
import { Bar } from "./Bar";
import { Cards } from "./Cards";
import { LEAD, SIZING } from "./cells";
import { allValues, withChoice, without } from "./filters";
import { Grid } from "./Grid";
import { LearnerPicker } from "./LearnerPicker";
import { aimedUrl, getRows, getSummary, resetFilters, setFilters, setPreference } from "./repository";
const RATED = "theme_dimensions/classratings:rated";
const ROOT = '[data-region="dim-comp-classreport"]';
const FILTERS = "theme_dimensions/classreport:filters";
const COLUMNS = "theme_dimensions/classreport:columns";
const SEARCH_DELAY = 300;
const WIDTH_DELAY = 500;
const VIEW_KEY = "theme_dimensions_classreport_view";
const SKELETON_COLUMNS = [LEAD, "a", "b", "c", "d"];
const widthList = /* @__PURE__ */ __name((map) => Object.entries(map).map(([key, width]) => ({ key, width })), "widthList");
const preferenceOf = /* @__PURE__ */ __name((usedefault, chosen, widths) => ({ usedefault: false, columns: usedefault ? [] : chosen, widths: widthList(widths) }), "preferenceOf");
const withColumns = /* @__PURE__ */ __name((answer, asked) => asked === null ? { ...answer, preference: { usedefault: true, columns: [], widths: [] } } : {
  ...answer,
  columns: answer.columns.map((column) => column.fixed ? column : { ...column, active: asked.includes(column.key) }),
  chosen: asked,
  preference: { ...answer.preference, usedefault: false, columns: asked }
}, "withColumns");
const competencyKeys = /* @__PURE__ */ __name((rows) => {
  const active = (rows?.columns ?? []).filter((column) => !column.fixed && column.active).map((column) => column.key);
  return {
    active,
    chosen: [.../* @__PURE__ */ new Set([...rows?.chosen ?? [], ...active])],
    usedefault: rows?.preference.usedefault ?? true
  };
}, "competencyKeys");
const choicesOf = /* @__PURE__ */ __name((rows) => rows && { moduleid: rows.modules, groupid: rows.groups }, "choicesOf");
const narrows = /* @__PURE__ */ __name((filters, search, groupid) => search !== "" || groupid > 0 || filters.some((filter) => filter.applied), "narrows");
const ClassReportView = /* @__PURE__ */ __name((props) => {
  const { labels, reportid } = props;
  const target = useRef({ courseid: props.courseid, moduleid: props.moduleid, groupid: props.groupid });
  const [aimed, setAimed] = useState(target.current);
  const root = useRef(null);
  const narrow = useNarrow(root);
  const [view, setViewState] = useState(() => storedView(VIEW_KEY));
  const initial = { search: "", page: 0, perpage: props.perpage, sort: "", direction: "asc" };
  const query = useRef(initial);
  const [current, setCurrent] = useState(initial);
  const [searchtext, setSearchtext] = useState("");
  const [rows, setRows] = useState(null);
  const [rowsloading, setRowsloading] = useState(true);
  const [rowserror, setRowserror] = useState(false);
  const [unread, setUnread] = useState(false);
  const [unsaved, setUnsaved] = useState(false);
  const [unstored, setUnstored] = useState(false);
  const unstoredkinds = useRef({});
  const [summary, setSummary] = useState(null);
  const [bandloading, setBandloading] = useState(true);
  const [banderror, setBanderror] = useState(false);
  const [writing, setWriting] = useState(false);
  const writes = useRef(0);
  const owed = useRef(false);
  const queue = useRef(Promise.resolve());
  const queued = useRef(0);
  const newest = useRef({});
  const failed = useRef({});
  const wanted = useRef(null);
  const [asked, setAsked] = useState(null);
  const columnsasked = useRef(null);
  const [widths, setWidthsState] = useState({});
  const widthsnow = useRef({});
  const [counted, setCounted] = useState({});
  const countsowed = useRef(false);
  const rowsseq = useRef(0);
  const bandseq = useRef(0);
  const rowshold = useRef(null);
  const bandhold = useRef(null);
  const searchtimer = useRef(null);
  const searchhold = useRef(null);
  const widthsread = useRef(false);
  const widthtimer = useRef(null);
  const widthhold = useRef(null);
  const pendingwidths = useRef(null);
  const flushref = useRef(() => void 0);
  useEffect(() => {
    pagePress();
  }, []);
  const setWidths = useCallback((next) => {
    widthsnow.current = next;
    setWidthsState(next);
  }, []);
  const loadRows = useCallback((asked2, facets) => {
    const seq = ++rowsseq.current;
    countsowed.current = countsowed.current || facets;
    if (!rowshold.current) {
      rowshold.current = hold("theme_dimensions/classreport:rows");
    }
    setRowsloading(true);
    if (Object.keys(failed.current).length === 0 && !pagePress().over()) {
      setRowserror(false);
    }
    getRows(target.current, asked2, countsowed.current).then(async (answer) => {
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
        query.current = { ...query.current, page: answer.page };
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
    }).catch(async () => {
      await pressThrough();
      if (seq === rowsseq.current) {
        setRowserror(true);
        setUnread(true);
        setRowsloading(false);
      }
    });
  }, [setWidths]);
  const loadBand = useCallback((asked2) => {
    const seq = ++bandseq.current;
    if (!bandhold.current) {
      bandhold.current = hold("theme_dimensions/classreport:band");
    }
    setBandloading(true);
    if (!pagePress().over()) {
      setBanderror(false);
    }
    getSummary(target.current, asked2.search).then(async (answer) => {
      await pressThrough();
      if (seq === bandseq.current) {
        setSummary(answer);
        setBanderror(false);
        setBandloading(false);
      }
      return;
    }).catch(async () => {
      await pressThrough();
      if (seq === bandseq.current) {
        setBanderror(true);
        setBandloading(false);
      }
    });
  }, []);
  const resend = useCallback(() => {
    const again = Object.values(failed.current);
    if (again.length === 0) {
      return false;
    }
    owed.current = true;
    again.forEach((write) => write());
    return true;
  }, []);
  const run = useCallback((change, readband) => {
    query.current = { ...query.current, ...change };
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
  useEffect(() => {
    loadRows(query.current, true);
    loadBand(query.current);
  }, [loadRows, loadBand]);
  useEffect(() => {
    const element = root.current;
    const host = element?.closest(ROOT) ?? document;
    const rated = /* @__PURE__ */ __name(() => {
      run({}, true);
    }, "rated");
    host.addEventListener(RATED, rated);
    return () => host.removeEventListener(RATED, rated);
  }, [run]);
  useEffect(() => () => {
    if (searchtimer.current !== null) {
      window.clearTimeout(searchtimer.current);
    }
    searchhold.current?.();
    flushref.current();
  }, []);
  const setView = /* @__PURE__ */ __name((chosen) => {
    setViewState(chosen);
    rememberView(VIEW_KEY, chosen);
  }, "setView");
  const typed = /* @__PURE__ */ __name((text) => {
    setSearchtext(text);
    if (searchtimer.current !== null) {
      window.clearTimeout(searchtimer.current);
      searchtimer.current = null;
    }
  }, "typed");
  const onSearch = /* @__PURE__ */ __name((text) => {
    typed(text);
    const trimmed = text.trim();
    const applied = trimmed.length >= props.searchmin ? trimmed : "";
    if (applied === query.current.search) {
      searchhold.current?.();
      searchhold.current = null;
      return;
    }
    if (text === "") {
      searchhold.current?.();
      searchhold.current = null;
      run({ search: "", page: 0 }, true);
      return;
    }
    if (!searchhold.current) {
      searchhold.current = hold("theme_dimensions/classreport:search");
    }
    searchtimer.current = window.setTimeout(() => {
      searchtimer.current = null;
      run({ search: applied, page: 0 }, true);
      searchhold.current?.();
      searchhold.current = null;
    }, SEARCH_DELAY);
  }, "onSearch");
  const inTurn = /* @__PURE__ */ __name((write) => {
    const turn = queued.current === 0 ? write() : queue.current.then(write);
    queued.current += 1;
    queue.current = turn.catch(() => void 0).then(() => {
      queued.current -= 1;
      return;
    });
    return turn;
  }, "inTurn");
  const writeThenRead = /* @__PURE__ */ __name((key, write, change) => {
    const again = /* @__PURE__ */ __name(() => writeThenRead(key, write, change), "again");
    const release = hold(key);
    writes.current += 1;
    setWriting(true);
    newest.current[key] = again;
    delete failed.current[key];
    if (Object.keys(failed.current).length === 0) {
      setRowserror(false);
      setUnsaved(false);
    }
    unstoredkinds.current[key] = true;
    setUnstored(true);
    owed.current = owed.current || rowshold.current !== null || bandhold.current !== null;
    rowsseq.current += 1;
    bandseq.current += 1;
    inTurn(write).then(() => {
      query.current = { ...query.current, ...change };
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
    }).finally(async () => {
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
          if (Object.keys(failed.current).length > 0) {
            setRowserror(true);
            setUnread(true);
            setUnsaved(true);
          }
        }
      }
      release();
    });
  }, "writeThenRead");
  const choose = /* @__PURE__ */ __name((key, write, change) => {
    delete failed.current[key];
    resend();
    writeThenRead(key, write, change);
  }, "choose");
  const retry = /* @__PURE__ */ __name((read) => {
    if (resend()) {
      return;
    }
    if (writes.current > 0) {
      owed.current = true;
      return;
    }
    read();
  }, "retry");
  const writeFilters = /* @__PURE__ */ __name((next, write) => {
    wanted.current = next;
    setAsked(next);
    choose(FILTERS, write, { page: 0 });
  }, "writeFilters");
  const storeFilters = /* @__PURE__ */ __name((next) => writeFilters(next, () => setFilters(reportid, target.current, allValues(next))), "storeFilters");
  const aim = /* @__PURE__ */ __name((change) => {
    const next = { ...target.current, ...change };
    if (next.moduleid === target.current.moduleid && next.groupid === target.current.groupid) {
      return false;
    }
    target.current = next;
    setAimed(next);
    replaceKeeping(aimedUrl(
      window.location.href,
      next,
      next.groupid !== props.groupid || new URL(window.location.href).searchParams.has("group")
    ));
    return true;
  }, "aim");
  const releaseAll = /* @__PURE__ */ __name((searched) => {
    const moved = aim({ moduleid: 0, groupid: 0 });
    if (wanted.current === null && !filters.some((filter) => filter.applied)) {
      run({ page: 0 }, true);
      return;
    }
    writeFilters(without(filters), () => resetFilters(reportid, target.current));
    if (searched || moved) {
      query.current = { ...query.current, page: 0 };
      owed.current = true;
    }
  }, "releaseAll");
  const filters = (asked ?? rows?.filters ?? []).map((filter) => counted[filter.name] ? { ...filter, options: counted[filter.name].options } : filter);
  const allcolumns = rows?.columns ?? [];
  const { active: activekeys, chosen: chosenkeys, usedefault } = competencyKeys(rows);
  const onColumn = /* @__PURE__ */ __name((key, on) => {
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
    choose(COLUMNS, () => setPreference(
      props.courseid,
      { usedefault: false, columns: next, widths: widthList(widthsnow.current) }
    ), {});
  }, "onColumn");
  const flushWidths = /* @__PURE__ */ __name(() => {
    if (widthtimer.current !== null) {
      window.clearTimeout(widthtimer.current);
      widthtimer.current = null;
    }
    const next = pendingwidths.current;
    pendingwidths.current = null;
    if (next !== null) {
      const release = hold("theme_dimensions/classreport:width");
      inTurn(() => setPreference(props.courseid, preferenceOf(usedefault, chosenkeys, next))).catch(() => void 0).finally(release);
    }
    widthhold.current?.();
    widthhold.current = null;
  }, "flushWidths");
  flushref.current = flushWidths;
  const onWidth = /* @__PURE__ */ __name((key, width, defer = false) => {
    const next = { ...widths };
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
      widthhold.current = hold("theme_dimensions/classreport:widthkeys");
    }
    widthtimer.current = window.setTimeout(() => flushref.current(), WIDTH_DELAY);
  }, "onWidth");
  const onSort = /* @__PURE__ */ __name((key) => {
    const direction = query.current.sort === key && query.current.direction === "asc" ? "desc" : "asc";
    run({ sort: key, direction, page: 0 }, false);
  }, "onSort");
  const list = useMemo(() => (rows?.rows ?? []).map((row) => ({ ...row, id: row.userid })), [rows]);
  const choices = choicesOf(rows);
  const tableurl = aimedUrl(props.tableurl, aimed, choices !== null && choices.groupid.length > 0);
  const identity = allcolumns.filter((column) => column.key.startsWith("identity:"));
  const competencies = allcolumns.filter((column) => !column.fixed && column.active);
  const shown = allcolumns.filter((column) => column.key === LEAD || !column.fixed && column.active);
  const cards = view === "cards" || view === "auto" && narrow;
  let body = null;
  if (rows !== null) {
    body = cards ? /* @__PURE__ */ jsxDEV(Cards, { labels, columns: competencies, identity, rows: list, single: narrow }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
      lineNumber: 795,
      columnNumber: 13
    }) : /* @__PURE__ */ jsxDEV(
      Grid,
      {
        labels,
        columns: shown,
        identity,
        rows: list,
        widths,
        sort: current.sort,
        direction: current.direction,
        onSort,
        onWidth,
        onWidthCommit: () => flushref.current()
      },
      void 0,
      false,
      {
        fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
        lineNumber: 797,
        columnNumber: 13
      }
    );
  }
  const skeleton = SKELETON_COLUMNS.map((key) => ({
    key,
    title: key === LEAD ? labels.learner : "",
    sortable: false,
    "default": true,
    active: true,
    fixed: key === LEAD
  }));
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: "dim-comp-rview-root" + (narrow ? " dim-comp-rview-root--narrow" : ""),
      ref: root,
      "data-region": "dim-comp-rview-view",
      children: [
        /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-head", children: [
          /* @__PURE__ */ jsxDEV(LearnerPicker, { labels, searchmin: props.searchmin, target: aimed }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
            lineNumber: 827,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV(
            Bar,
            {
              labels,
              assets: props.assets,
              narrow,
              total: rows === null ? null : rows.total,
              filters,
              columns: allcolumns.filter((column) => !column.key.startsWith("identity:")),
              maxcolumns: props.maxcolumns,
              elsewhere: chosenkeys.length - activekeys.length,
              usedefault,
              haswidths: Object.keys(widths).length > 0,
              view,
              search: searchtext,
              searchmin: props.searchmin,
              searching: rowsloading,
              tableurl,
              downloadurl: props.downloadurl,
              formats: props.formats,
              aim: aimed,
              choices,
              appliedsearch: current.search,
              downloadable: rows !== null && rows.total > 0,
              downloadheld: unstored,
              onSearch,
              onFilter: (filter, value) => storeFilters(withChoice(wanted.current ?? filters, filter, value)),
              onRemoveFilter: (filter) => storeFilters(without(wanted.current ?? filters, filter)),
              onAim: (change) => {
                if (aim(change)) {
                  run({ page: 0 }, true);
                }
              },
              onClearFilters: () => releaseAll(false),
              onClearAll: () => {
                typed("");
                searchhold.current?.();
                searchhold.current = null;
                const searched = query.current.search !== "";
                query.current = { ...query.current, search: "" };
                releaseAll(searched);
              },
              onColumn,
              onDefaultColumns: () => {
                setWidths({});
                columnsasked.current = null;
                if (rows) {
                  setRows(withColumns(rows, null));
                }
                choose(COLUMNS, () => setPreference(
                  props.courseid,
                  Object.keys(widthsnow.current).length > 0 ? preferenceOf(true, [], widthsnow.current) : { usedefault: true, columns: [], widths: [] }
                ), {});
              },
              onResetWidths: () => {
                setWidths({});
                const release = hold("theme_dimensions/classreport:width");
                inTurn(() => setPreference(props.courseid, preferenceOf(usedefault, chosenkeys, {}))).catch(() => void 0).finally(release);
              },
              onView: setView
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
              lineNumber: 828,
              columnNumber: 17
            }
          )
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
          lineNumber: 826,
          columnNumber: 13
        }),
        /* @__PURE__ */ jsxDEV(
          Band,
          {
            labels,
            summary,
            activity: aimed.moduleid > 0,
            loading: bandloading || writing,
            error: banderror,
            onRetry: () => retry(() => loadBand(query.current))
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
            lineNumber: 891,
            columnNumber: 13
          }
        ),
        /* @__PURE__ */ jsxDEV(
          RowsRegion,
          {
            labels,
            loading: rowsloading || writing,
            loaded: rows !== null && !(unread && rows.total === 0),
            error: rowserror,
            problem: unsaved ? labels.saveerror : labels.loaderror,
            total: rows?.total ?? 0,
            filtered: narrows(filters, current.search, aimed.groupid),
            cards,
            narrow,
            skeleton: { columns: skeleton, lead: LEAD, widths, sizing: SIZING },
            onRetry: () => retry(() => loadRows(query.current, true)),
            children: body
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
            lineNumber: 899,
            columnNumber: 13
          }
        ),
        rows !== null && rows.total > 0 ? /* @__PURE__ */ jsxDEV(
          Pager,
          {
            labels,
            page: current.page,
            perpage: current.perpage,
            perpages: props.perpages,
            total: rows.total,
            shown: rows.rows.length,
            narrow,
            onPage: (page) => run({ page }, false),
            onPerpage: (perpage) => run({ perpage, page: 0 }, false)
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
            lineNumber: 916,
            columnNumber: 17
          }
        ) : null
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/classreport/ClassReportView.tsx",
      lineNumber: 821,
      columnNumber: 9
    }
  );
}, "ClassReportView");
var ClassReportView_default = ClassReportView;
export {
  RATED,
  ROOT,
  ClassReportView_default as default,
  preferenceOf
};
//# sourceMappingURL=ClassReportView.dev.js.map
