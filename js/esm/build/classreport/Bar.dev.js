var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The class report's filter bar: the family kit's bar with the report's facts and nouns.
 *
 * Filters draws the activity and the group first, what core's page offers in selects of its own: each is a parameter of
 * the report and no stored filter, so it goes back to the view apart. Then one facet per shown competency, its rating:
 * the scale's values and "Not rated", each option with the learners it would list under every other criterion in force;
 * they live in core's store (core_reportbuilder_set_filters, filters.ts). The report's other filters (the learner's
 * name, the identity fields) are set in core's table view, which a note under the facets leads to, and appear here as
 * chips that remove them, as does a rating the panel does not offer. Columns lists the learner, always shown, then every
 * competency of the course (or the activity), at least one and at most the props' maxcolumns of them shown at once. View
 * is Automatic, Table or Cards, then core's table view. Download is a menu of the site's enabled formats, each a link to
 * core's reportbuilder/download.php with the report's own parameters (the activity, the group and the search in force),
 * so the file holds what the list shows; the report applies the stored filters and the columns itself. It is offered
 * once rows have arrived and while there are any, and held while the filters or the columns on show are not the stored
 * ones. Shaped after local_evidencehub's hub/Bar.tsx.
 *
 * @module     theme_dimensions/classreport/Bar
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { barColumns, barView, facetChanges, singleValues } from "../datareport/barprops";
import { FilterBar, fill } from "../kit";
import { choosable, chosen, chosenLabel } from "./filters";
const AIMS = [{ key: "activity", name: "moduleid" }, { key: "group", name: "groupid" }];
const facet = /* @__PURE__ */ __name((labels, filter) => ({
  key: filter.name,
  label: filter.title,
  kind: "single",
  // A count of -1 is "not counted".
  options: filter.options.map((option) => option.count < 0 ? { value: option.value, label: option.label } : option),
  find: { label: labels.searchoptions, nomatch: labels.nooptionmatch }
}), "facet");
const downloadHref = /* @__PURE__ */ __name((url, format, moduleid, groupid, search) => {
  const parameters = { moduleid, groupid };
  if (search !== "") {
    parameters.search = search;
  }
  const query = new URLSearchParams({ download: format, parameters: JSON.stringify(parameters) });
  return `${url}${url.includes("?") ? "&" : "?"}${query.toString()}`;
}, "downloadHref");
const Bar = /* @__PURE__ */ __name((props) => {
  const { labels, assets, filters } = props;
  const panelfilters = filters.filter(choosable);
  const offered = /* @__PURE__ */ __name((name) => props.choices?.[name] ?? [], "offered");
  const named = /* @__PURE__ */ __name((name) => offered(name).some((choice) => choice.id === props.aim[name]), "named");
  const values = singleValues([
    ...AIMS.map(({ key, name }) => [key, named(name) ? String(props.aim[name]) : ""]),
    ...panelfilters.map((filter) => [
      filter.name,
      chosenLabel(filter) === "" ? "" : chosen(filter)
    ])
  ]);
  const chips = filters.filter((filter) => filter.applied && !values[filter.name]).map((filter) => ({
    key: filter.name,
    text: filter.title,
    /**
     * Release the filter.
     *
     * @returns {void}
     */
    onRemove: /* @__PURE__ */ __name(() => props.onRemoveFilter(filter), "onRemove")
  }));
  AIMS.filter(({ name }) => props.choices !== null && props.aim[name] > 0 && !named(name)).forEach(({ key, name }) => chips.push({
    key,
    text: labels[key],
    /**
     * Release it.
     *
     * @returns {void}
     */
    onRemove: /* @__PURE__ */ __name(() => props.onAim({ [name]: 0 }), "onRemove")
  }));
  const downloads = props.downloadable && props.downloadurl !== "" ? props.formats.map((format) => ({
    label: format.label,
    href: downloadHref(props.downloadurl, format.value, props.aim.moduleid, props.aim.groupid, props.appliedsearch)
  })) : [];
  const limit = { least: 1, most: props.maxcolumns - props.elsewhere, note: fill(labels.columnlimit, String(props.maxcolumns)) };
  return /* @__PURE__ */ jsxDEV(
    FilterBar,
    {
      id: "dim-comp-classreport-bar",
      label: labels.bar,
      assets,
      words: { things: labels.things, thingsOne: labels.thing },
      narrow: props.narrow,
      count: { total: props.total },
      facets: [
        ...AIMS.filter(({ name }) => offered(name).length > 0).map(({ key, name }) => ({
          key,
          label: labels[key],
          kind: "single",
          options: offered(name).map((choice) => ({ value: String(choice.id), label: choice.name }))
        })),
        ...panelfilters.map((filter) => facet(labels, filter))
      ],
      values,
      onFacets: (next) => facetChanges(values, next).forEach(([name, value]) => {
        const aim = AIMS.find((entry) => entry.key === name);
        if (aim) {
          props.onAim({ [aim.name]: Number(value) });
          return;
        }
        const filter = filters.find((entry) => entry.name === name);
        if (filter && value === "") {
          props.onRemoveFilter(filter);
        } else if (filter) {
          props.onFilter(filter, value);
        }
      }),
      panelNote: panelfilters.length === 0 || panelfilters.length < filters.length ? /* @__PURE__ */ jsxDEV(Fragment, { children: [
        panelfilters.length === 0 ? /* @__PURE__ */ jsxDEV("p", { children: labels.nofacets }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/classreport/Bar.tsx",
          lineNumber: 216,
          columnNumber: 50
        }) : null,
        panelfilters.length < filters.length ? /* @__PURE__ */ jsxDEV(Fragment, { children: [
          labels.morefiltershelp,
          " ",
          /* @__PURE__ */ jsxDEV("a", { href: props.tableurl, children: labels.morefilters }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Bar.tsx",
            lineNumber: 218,
            columnNumber: 56
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/classreport/Bar.tsx",
          lineNumber: 218,
          columnNumber: 25
        }) : null
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Bar.tsx",
        lineNumber: 215,
        columnNumber: 17
      }) : null,
      extraChips: chips,
      columns: barColumns(props, limit),
      view: barView(props.view, [{ label: labels.coretable, href: props.tableurl }], props.onView),
      downloads: props.downloadheld ? [] : downloads,
      downloadsHeld: props.downloadheld && downloads.length > 0,
      search: {
        value: props.search,
        min: props.searchmin,
        placeholder: labels.search,
        busy: props.searching,
        onChange: props.onSearch
      },
      onClearFilters: props.onClearFilters,
      onClearAll: props.onClearAll
    },
    void 0,
    false,
    {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Bar.tsx",
      lineNumber: 184,
      columnNumber: 9
    }
  );
}, "Bar");
export {
  Bar,
  downloadHref
};
//# sourceMappingURL=Bar.dev.js.map
