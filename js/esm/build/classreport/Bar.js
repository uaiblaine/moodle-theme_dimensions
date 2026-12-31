import{barColumns as f,barView as v,facetChanges as F,singleValues as C}from"../datareport/barprops";import{FilterBar as y,fill as R}from"../kit";import{choosable as k,chosen as x,chosenLabel as V}from"./filters";import{Fragment as h,jsx as m,jsxs as u}from"react/jsx-runtime";/**
 * The class report's filter bar: the family kit's bar with the report's facts and nouns.
 *
 * Filters draws one facet per shown competency, its rating: the scale's values and "Not rated", each option
 * with the learners it would list under every other criterion in force; they live in core's store
 * (core_reportbuilder_set_filters, filters.ts). The report's other filters (the learner's name, the identity
 * fields) are set in core's table view, which a note under the facets leads to, and appear here as chips that
 * remove them, as does a rating the panel does not offer. Columns lists the learner, always shown, then every
 * competency of the course (or the activity), at least one and at most the props' maxcolumns of them shown at
 * once. View is Automatic, Table or Cards, then core's table
 * view. Download is a menu of the site's enabled formats, each a link to core's reportbuilder/download.php with
 * the report's own parameters (the activity, the page's group and the search in force), so the file holds what
 * the list shows; the report applies the stored filters and the columns itself. It is offered once rows have
 * arrived and while there are any, and held while the filters or the columns on show are not the stored ones. Shaped after
 * local_evidencehub's hub/Bar.tsx.
 *
 * @module     theme_dimensions/classreport/Bar
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const B=(e,l)=>({key:l.name,label:l.title,kind:"single",options:l.options.map(t=>t.count<0?{value:t.value,label:t.label}:t),find:{label:e.searchoptions,nomatch:e.nooptionmatch}}),S=(e,l,t,o,a)=>{const i={moduleid:t,groupid:o};a!==""&&(i.search=a);const s=new URLSearchParams({download:l,parameters:JSON.stringify(i)});return`${e}${e.includes("?")?"&":"?"}${s.toString()}`},M=e=>{const{labels:l,assets:t,filters:o}=e,a=o.filter(k),i=C(a.map(n=>[n.name,V(n)===""?"":x(n)])),s=o.filter(n=>n.applied&&!i[n.name]).map(n=>({key:n.name,text:n.title,onRemove:()=>e.onRemoveFilter(n)})),d=e.downloadable&&e.downloadurl!==""?e.formats.map(n=>({label:n.label,href:S(e.downloadurl,n.value,e.moduleid,e.groupid,e.appliedsearch)})):[],g={least:1,most:e.maxcolumns,note:R(l.columnlimit,String(e.maxcolumns))};return m(y,{id:"dim-comp-classreport-bar",label:l.bar,assets:t,words:{things:l.things,thingsOne:l.thing},narrow:e.narrow,count:{total:e.total},facets:a.map(n=>B(l,n)),values:i,onFacets:n=>F(i,n).forEach(([b,c])=>{const r=o.find(w=>w.name===b);r&&c===""?e.onRemoveFilter(r):r&&e.onFilter(r,c)}),panelNote:a.length===0||a.length<o.length?u(h,{children:[a.length===0?m("p",{children:l.nofacets}):null,a.length<o.length?u(h,{children:[l.morefiltershelp," ",m("a",{href:e.tableurl,children:l.morefilters})]}):null]}):null,extraChips:s,columns:f(e,g),view:v(e.view,[{label:l.coretable,href:e.tableurl}],e.onView),downloads:e.downloadheld?[]:d,downloadsHeld:e.downloadheld&&d.length>0,search:{value:e.search,min:e.searchmin,placeholder:l.search,busy:e.searching,onChange:e.onSearch},onClearFilters:e.onClearFilters,onClearAll:e.onClearAll})};export{M as Bar,S as downloadHref};
