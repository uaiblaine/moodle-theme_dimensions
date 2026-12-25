var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The filter bar: the scope, the count, a capsule of icon buttons, the search in place, and the chips in force.
 *
 * One layer is open at a time. A layer closes on Escape, which gives the focus back to its button, and on a press or
 * a focus anywhere but in it and on its button. Several bars may share a page, drawn by this module or by another
 * copy of it, so they agree through the document alone: `/` belongs to the first bar on screen that takes it.
 *
 * At the narrow step (a container under 576 px) the scope goes to a line of its own, the menus hang from the
 * controls' end, the panel is a sheet and the open search takes the line.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/FilterBar
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useCallback, useLayoutEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { Capsule } from "./Capsule";
import { Chips } from "./Chips";
import { FilterPanel, withFacet } from "./FilterPanel";
import { SearchField } from "./SearchField";
import { Segmented } from "./Segmented";
import { fill, fillObject, num } from "./str";
import { useLayer } from "./useLayer";
import { useSearch } from "./useSearch";
const NARROW = 576;
const useNarrow = /* @__PURE__ */ __name((root, given) => {
  const [narrow, setNarrow] = useState(false);
  useLayoutEffect(() => {
    const bar = root.current;
    if (given !== void 0 || !bar) {
      return void 0;
    }
    const measure = /* @__PURE__ */ __name(() => {
      const width = bar.getBoundingClientRect().width;
      if (width > 0) {
        setNarrow(width < NARROW);
      }
    }, "measure");
    measure();
    if (typeof ResizeObserver === "undefined") {
      return void 0;
    }
    const observer = new ResizeObserver(measure);
    observer.observe(bar);
    return () => observer.disconnect();
  }, [root, given]);
  return given ?? narrow;
}, "useNarrow");
const Count = /* @__PURE__ */ __name(({ assets, count, words, narrow }) => {
  const { total, text, spoken } = count;
  const things = total === 1 && words.thingsOne ? words.thingsOne : words.things;
  const sentence = text ?? (total === null ? "" : fillObject(assets.strings.count, { count: num(total), things }));
  const drawn = narrow && text === void 0 && total !== null ? num(total) : sentence;
  const heard = spoken ?? sentence;
  return /* @__PURE__ */ jsxDEV("span", { className: "theme-dimensions-kit-bar-count", "data-region": "theme-dimensions-kit-total", "aria-live": "polite", children: drawn === heard ? drawn : /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV("span", { "aria-hidden": "true", children: drawn }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
      lineNumber: 106,
      columnNumber: 21
    }),
    /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", children: heard }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
      lineNumber: 107,
      columnNumber: 21
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
    lineNumber: 105,
    columnNumber: 17
  }) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
    lineNumber: 103,
    columnNumber: 9
  });
}, "Count");
const filterChips = /* @__PURE__ */ __name(({ assets, facets = [], values, onFacets, extraChips = [] }) => [
  ...facets.flatMap((facet) => (values[facet.key] ?? []).map((value) => ({
    // JSON, so a key and a value never run together into another pair's.
    key: JSON.stringify([facet.key, value]),
    text: fillObject(assets.strings.facetchip, {
      facet: facet.label,
      value: facet.options.find((option) => option.value === value)?.label ?? value
    }),
    /**
     * Release this value and keep the others.
     *
     * @returns {void}
     */
    onRemove: /* @__PURE__ */ __name(() => onFacets(withFacet(values, facet.key, values[facet.key].filter((entry) => entry !== value))), "onRemove")
  }))),
  ...extraChips.map((chip) => ({ ...chip, key: `extra-${chip.key}` }))
], "filterChips");
const favouriteChips = /* @__PURE__ */ __name(({ assets, favourites }) => favourites?.pressed ? [{ key: "favourites", text: assets.strings.favourites, onRemove: favourites.onToggle }] : [], "favouriteChips");
const searchChips = /* @__PURE__ */ __name(({ assets, search }) => {
  const text = search?.value.trim() ?? "";
  return search && text !== "" && text.length >= search.min ? [{
    key: "search",
    text: fill(assets.strings.searchchip, text),
    /**
     * Empty the search.
     *
     * @returns {void}
     */
    onRemove: /* @__PURE__ */ __name(() => search.onChange(""), "onRemove")
  }] : [];
}, "searchChips");
const FilterBar = /* @__PURE__ */ __name((props) => {
  const { id, assets, count, onFacets, scope, favourites, facets = [], search } = props;
  const root = useRef(null);
  const filters = useRef(null);
  const narrow = useNarrow(root, props.narrow);
  const open = useLayer(id, root);
  const { layer, setLayer, closeLayer } = open;
  const { searching, openSearch, closeSearch, dropSearch, leaveSearch, keepSearch, escape, button, input } = useSearch(
    root,
    search?.value,
    useCallback(() => setLayer(null), [setLayer])
  );
  const inforce = filterChips(props);
  const chips = [...favouriteChips(props), ...inforce, ...searching ? [] : searchChips(props)];
  const haspanel = facets.length > 0 || Boolean(props.panelNote);
  const sheet = narrow && layer === "filters";
  const panel = haspanel ? /* @__PURE__ */ jsxDEV(
    FilterPanel,
    {
      assets,
      id: `${id}-filters`,
      open: layer === "filters",
      sheet,
      facets,
      values: props.values,
      total: count.total,
      note: props.panelNote,
      onChange: onFacets,
      onClear: () => props.onClearFilters ? props.onClearFilters() : onFacets({}),
      onShow: closeLayer
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
      lineNumber: 196,
      columnNumber: 9
    }
  ) : null;
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: "theme-dimensions-kit-bar" + (narrow ? " theme-dimensions-kit-bar--narrow" : "") + (searching ? " theme-dimensions-kit-bar--searching" : ""),
      id,
      "data-region": "theme-dimensions-kit-bar",
      role: "group",
      "aria-label": props.label,
      ref: root,
      onKeyDown: layer === null ? escape : void 0,
      children: [
        scope ? /* @__PURE__ */ jsxDEV(Segmented, { ...scope }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
          lineNumber: 222,
          columnNumber: 22
        }) : null,
        /* @__PURE__ */ jsxDEV("span", { className: "theme-dimensions-kit-bar-spacer" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
          lineNumber: 223,
          columnNumber: 13
        }),
        /* @__PURE__ */ jsxDEV("div", { className: "theme-dimensions-kit-bar-controls", children: [
          /* @__PURE__ */ jsxDEV("div", { className: "theme-dimensions-kit-bar-cluster", children: [
            /* @__PURE__ */ jsxDEV(Count, { assets, count, words: props.words, narrow }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
              lineNumber: 226,
              columnNumber: 21
            }),
            /* @__PURE__ */ jsxDEV(
              Capsule,
              {
                id,
                assets,
                favourites,
                organise: props.organise,
                columns: props.columns,
                view: props.view,
                downloads: props.downloads ?? [],
                downloadsHeld: props.downloadsHeld ?? false,
                inforce: haspanel ? inforce.length : null,
                filters,
                ...open
              },
              void 0,
              false,
              {
                fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
                lineNumber: 227,
                columnNumber: 21
              }
            )
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
            lineNumber: 225,
            columnNumber: 17
          }),
          search ? /* @__PURE__ */ jsxDEV("div", { className: "theme-dimensions-kit-capsule theme-dimensions-kit-search", children: /* @__PURE__ */ jsxDEV(
            SearchField,
            {
              assets,
              id: `${id}-suggestions`,
              search,
              open: searching,
              narrow,
              onOpen: openSearch,
              onEscape: closeSearch,
              onClose: dropSearch,
              onLeave: leaveSearch,
              onReturn: keepSearch,
              button,
              input
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
              lineNumber: 243,
              columnNumber: 25
            }
          ) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
            lineNumber: 242,
            columnNumber: 21
          }) : null,
          sheet ? createPortal(panel, root.current?.closest(".modal, dialog") ?? document.body) : panel
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
          lineNumber: 224,
          columnNumber: 13
        }),
        /* @__PURE__ */ jsxDEV(
          Chips,
          {
            assets,
            chips,
            onClearAll: props.onClearAll,
            aside: props.aside,
            fallback: () => button.current ?? input.current ?? filters.current
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
            lineNumber: 263,
            columnNumber: 13
          }
        )
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/dimensionskit/FilterBar.tsx",
      lineNumber: 212,
      columnNumber: 9
    }
  );
}, "FilterBar");
export {
  FilterBar
};
//# sourceMappingURL=FilterBar.dev.js.map
