import{Bar as f}from"../datareport/Bar";import{fill as w,fillObject as b}from"../datareport/str";import{choosable as c,chosen as g,chosenLabel as v}from"./filters";import{Fragment as D,jsx as d,jsxs as u}from"react/jsx-runtime";/**
 * The class report's filter bar: the shared bar (datareport/Bar) with the report's vocabulary.
 *
 * Filters draws one facet per shown competency, its rating: the scale's values and "Not rated", each option
 * with the learners it would list under every other criterion in force; they live in core's store
 * (core_reportbuilder_set_filters, filters.ts). The report's other filters (the learner's name, the identity
 * fields) are set in core's table view, which a note under the facets leads to, and appear here as chips that
 * remove them. Columns lists the learner, always shown, then every competency of the course (or the activity),
 * at most the props' maxcolumns of them shown at once. View is Automatic, Table or Cards, then core's table
 * view. Download is a menu of the site's enabled formats, each a link to core's reportbuilder/download.php with
 * the report's own parameters (the activity, the page's group and the search in force), so the file holds what
 * the list shows; the report applies the stored filters and the columns itself. It is offered once rows have
 * arrived and while there are any. Shaped after local_evidencehub's hub/Bar.tsx.
 *
 * @module     theme_dimensions/classreport/Bar
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const F=["auto","table","cards"],C=(e,t)=>({name:t.name,title:t.title,options:t.options,find:{label:e.searchoptions,nomatch:e.nooptionmatch}}),R=(e,t)=>{const o=v(t);return{key:t.name,text:o===""?t.title:b(e.filterchip,{title:t.title,value:o})}},y=(e,t,o,a,r)=>{const i={moduleid:o,groupid:a};r!==""&&(i.search=r);const s=new URLSearchParams({download:t,parameters:JSON.stringify(i)});return`${e}${e.includes("?")?"&":"?"}${s.toString()}`},k=e=>{const{labels:t,filters:o}=e,a=o.filter(c),r=o.filter(n=>!c(n)),i=n=>o.find(l=>l.name===n),s=e.downloadable&&e.downloadurl!=="",h=s&&!e.downloadheld?e.formats.map(n=>({key:n.value,label:n.label,href:y(e.downloadurl,n.value,e.moduleid,e.groupid,e.appliedsearch)})):[];return d(f,{labels:t,narrow:e.narrow,total:e.total,facets:a.map(n=>C(t,n)),values:Object.fromEntries(a.map(n=>[n.name,g(n)])),panelnote:u(D,{children:[a.length===0?d("p",{className:"dim-comp-rview-note",children:t.nofacets}):null,r.length>0?u("p",{className:"dim-comp-rview-note",children:[t.morefiltershelp," ",d("a",{href:e.tableurl,children:t.morefilters})]}):null]}),chips:o.filter(n=>n.applied).map(n=>R(t,n)),columns:e.columns,limit:{most:e.maxcolumns,note:w(t.columnlimit,String(e.maxcolumns))},usedefault:e.usedefault,haswidths:e.haswidths,view:e.view,views:F,tableurl:e.tableurl,downloads:h,downloadheld:s&&e.downloadheld,search:e.search,searchmin:e.searchmin,searching:e.searching,onSearch:e.onSearch,onFacet:(n,l)=>{const m=i(n);m&&e.onFilter(m,l)},onRemoveChip:n=>{const l=i(n);l&&e.onRemoveFilter(l)},onClearFilters:e.onClearFilters,onClearAll:e.onClearAll,onColumn:e.onColumn,onDefaultColumns:e.onDefaultColumns,onResetWidths:e.onResetWidths,onView:e.onView})};export{k as Bar,y as downloadHref};
