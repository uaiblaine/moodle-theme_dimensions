var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The rows' region: what it holds while the rows load, fail, are none, or are there.
 *
 * The first load draws a skeleton of the grid or of the cards, with aria-busy and a status for
 * assistive technology; later loads keep the old rows, dimmed, under a 2 px progress line. A failed
 * read says so with a retry, above the old rows when there are some and in place of the empty state, which
 * would answer for criteria nobody read. No rows is the empty state, worded for a filtered view or an
 * empty one. The rows themselves (the view's grid or cards) are the children.
 * Copied from local_evidencehub's datareport/Rows.tsx without the dock.
 *
 * The retry's press leaves the focus on the region: the error goes as the retry starts, its button with it.
 *
 * Strings read from the view's labels: caption, loading, loaderror (where the view names no problem), retry, empty,
 * nomatch, nomatchhelp, scrollhint.
 *
 * @module     theme_dimensions/datareport/Rows
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useRef } from "react";
import { CardsSkeleton } from "./Cards";
import { GridSkeleton } from "./Grid";
const RowsContent = /* @__PURE__ */ __name(({
  labels,
  loaded,
  error,
  problem,
  total,
  filtered,
  cards,
  narrow,
  skeleton,
  children,
  onRetry
}) => {
  const retry = /* @__PURE__ */ jsxDEV("p", { className: "dim-comp-rview-error", role: "alert", children: [
    problem ?? labels.loaderror,
    " ",
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-sm btn-outline-secondary", onClick: onRetry, children: labels.retry }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
      lineNumber: 73,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
    lineNumber: 71,
    columnNumber: 9
  });
  if (error && (!loaded || total === 0)) {
    return retry;
  }
  if (!loaded) {
    return /* @__PURE__ */ jsxDEV(Fragment, { children: [
      cards ? /* @__PURE__ */ jsxDEV(CardsSkeleton, { single: narrow }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
        lineNumber: 82,
        columnNumber: 26
      }) : /* @__PURE__ */ jsxDEV(GridSkeleton, { ...skeleton }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
        lineNumber: 82,
        columnNumber: 62
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", role: "status", children: labels.loading }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
        lineNumber: 83,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
      lineNumber: 81,
      columnNumber: 13
    });
  }
  if (total === 0) {
    return /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-empty", children: [
      /* @__PURE__ */ jsxDEV("p", { className: "dim-comp-rview-empty-title", children: filtered ? labels.nomatch : labels.empty }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
        lineNumber: 90,
        columnNumber: 17
      }),
      filtered ? /* @__PURE__ */ jsxDEV("p", { className: "dim-comp-rview-empty-text", children: labels.nomatchhelp }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
        lineNumber: 91,
        columnNumber: 29
      }) : null
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
      lineNumber: 89,
      columnNumber: 13
    });
  }
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-dim", children: [
    error ? retry : null,
    children,
    cards ? null : /* @__PURE__ */ jsxDEV("p", { className: "dim-comp-rview-hint", children: labels.scrollhint }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
      lineNumber: 100,
      columnNumber: 29
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
    lineNumber: 97,
    columnNumber: 9
  });
}, "RowsContent");
const RowsRegion = /* @__PURE__ */ __name((props) => {
  const region = useRef(null);
  return /* @__PURE__ */ jsxDEV(
    "section",
    {
      ref: region,
      className: "dim-comp-rview-region",
      "aria-label": props.labels.caption,
      "aria-busy": props.loading,
      "data-region": "dim-comp-rview-rows",
      tabIndex: -1,
      children: [
        props.loading && props.loaded ? /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-progress" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
          lineNumber: 123,
          columnNumber: 46
        }) : null,
        /* @__PURE__ */ jsxDEV(
          RowsContent,
          {
            ...props,
            onRetry: () => {
              region.current?.focus({ preventScroll: true });
              props.onRetry();
            }
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
            lineNumber: 124,
            columnNumber: 13
          }
        )
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/datareport/Rows.tsx",
      lineNumber: 115,
      columnNumber: 9
    }
  );
}, "RowsRegion");
export {
  RowsRegion
};
//# sourceMappingURL=Rows.dev.js.map
