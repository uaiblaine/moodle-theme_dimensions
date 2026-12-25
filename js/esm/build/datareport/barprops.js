/**
 * A data report's facts in the filter bar's shape: the columns, the views, and what a change means.
 *
 * The bar hands back the whole of what is now in force, and a view writes one change at a time (core's stored filters,
 * a column of the preference), so the whole is read here as its changes. Shaped after local_evidencehub's.
 *
 * @module     theme_dimensions/datareport/barprops
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const n=t=>Object.fromEntries(t.filter(([,o])=>o!=="").map(([o,e])=>[o,[e]])),s=(t,o)=>[...new Set([...Object.keys(t),...Object.keys(o)])].map(e=>[e,o[e]?.[0]??""]).filter(([e,i])=>i!==(t[e]?.[0]??"")),a=(t,o)=>({catalogue:t.columns.map(e=>({key:e.key,label:e.title,fixed:e.fixed})),shown:t.columns.filter(e=>e.fixed||e.active).map(e=>e.key),limit:o,isDefault:t.usedefault,hasWidths:t.haswidths,onChange:e=>t.columns.filter(i=>!i.fixed&&i.active!==e.includes(i.key)).forEach(i=>t.onColumn(i.key,!i.active)),onDefault:t.onDefaultColumns,onResetWidths:t.onResetWidths}),l=(t,o,e)=>({value:t,automatic:!0,choices:[{value:"table"},{value:"cards"}],links:o,onChange:e});export{a as barColumns,l as barView,s as facetChanges,n as singleValues};
