var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * A data report's facts in the filter bar's shape: the columns, the views, and what a change means.
 *
 * The bar hands back the whole of what is now in force, and a view writes one change at a time (core's stored filters,
 * a column of the preference), so the whole is read here as its changes. Shaped after local_evidencehub's.
 *
 * @module     theme_dimensions/datareport/barprops
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const singleValues = /* @__PURE__ */ __name((chosen) => Object.fromEntries(chosen.filter(([, value]) => value !== "").map(([key, value]) => [key, [value]])), "singleValues");
const facetChanges = /* @__PURE__ */ __name((before, after) => [.../* @__PURE__ */ new Set([...Object.keys(before), ...Object.keys(after)])].map((key) => [key, after[key]?.[0] ?? ""]).filter(([key, value]) => value !== (before[key]?.[0] ?? "")), "facetChanges");
const barColumns = /* @__PURE__ */ __name((choices, limit) => ({
  catalogue: choices.columns.map((column) => ({ key: column.key, label: column.title, fixed: column.fixed })),
  shown: choices.columns.filter((column) => column.fixed || column.active).map((column) => column.key),
  limit,
  isDefault: choices.usedefault,
  hasWidths: choices.haswidths,
  /**
   * Turn on or off the columns whose choice changed.
   *
   * @param {string[]} shown The columns shown now.
   * @returns {void}
   */
  onChange: /* @__PURE__ */ __name((shown) => choices.columns.filter((column) => !column.fixed && column.active !== shown.includes(column.key)).forEach((column) => choices.onColumn(column.key, !column.active)), "onChange"),
  onDefault: choices.onDefaultColumns,
  onResetWidths: choices.onResetWidths
}), "barColumns");
const barView = /* @__PURE__ */ __name((value, links, onChange) => ({
  value,
  automatic: true,
  choices: [{ value: "table" }, { value: "cards" }],
  links,
  onChange
}), "barView");
export {
  barColumns,
  barView,
  facetChanges,
  singleValues
};
//# sourceMappingURL=barprops.dev.js.map
