/**
 * The report's filters as core stores them, read and rewritten for the panel and the chips.
 *
 * Core keeps every filter value of a report for a user in one store, keyed "<filter>_<field>", and
 * core_reportbuilder_set_filters REPLACES that whole set. So a change to one filter is made on the whole list
 * (withChoice(), without()), which the view draws at once, and written as every value of it (allValues()). Every
 * filter the panel draws is a competency's rating (the rows answer names its facet "choice"): the theme's
 * reportbuilder\local\filters\rating, core's select, which stores "<filter>_operator" and "<filter>_value" and
 * reads EQUAL_TO with one value, "Not rated" being the value 0. The learner's name and the identity fields are
 * set in core's table view and appear here as chips that remove them. Copied from local_evidencehub's
 * hub/filters.ts without the hub's own filter names.
 *
 * @module     theme_dimensions/classreport/filters
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const a=e=>e.facet!==""&&e.options.length>0,o=e=>{try{const n=JSON.parse(e.values||"{}");return n!==null&&typeof n=="object"?n:{}}catch{return{}}},i=e=>e.reduce((n,t)=>({...n,...o(t)}),{}),s=e=>{if(!e.applied||e.facet==="")return"";const n=o(e),t=n[`${e.name}_value`];return t==null||Number(n[`${e.name}_operator`]??0)!==1?"":String(t)},l=(e,n)=>e.map(t=>n===void 0||t.name===n.name?{...t,applied:!1,values:"{}"}:t),c=(e,n,t)=>e.map(r=>r.name===n.name?{...r,applied:t!=="",values:JSON.stringify({[`${r.name}_operator`]:t===""?0:1,[`${r.name}_value`]:t})}:r),u=e=>{const n=s(e);return n===""?"":e.options.find(t=>t.value===n)?.label??""};export{i as allValues,a as choosable,s as chosen,u as chosenLabel,o as ownValues,c as withChoice,l as without};
