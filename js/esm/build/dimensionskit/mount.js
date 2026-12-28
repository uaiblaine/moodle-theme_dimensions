import{createRoot as g}from"react-dom/client";import{FilterBar as l}from"./FilterBar";import{jsx as m}from"react/jsx-runtime";/**
 * The bar on a page that is not React: an island over an element the page's template drew.
 *
 * The element carries the bar's data, everything in the props but the functions, as JSON in
 * data-theme-dimensions-kit-props. The page keeps what is in force: a callback changes it there, and the page hands the
 * bar the data that changed with update(). The bar never reads the page, and the page never reaches into the bar.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/mount
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const p="data-theme-dimensions-kit-props",v=({scope:i,favourites:u,organise:n,columns:r,view:s,search:t,extraChips:a,...d},e)=>({...d,onFacets:e.onFacets,onClearAll:e.onClearAll,onClearFilters:e.onClearFilters,onPreview:e.onPreview,onPanel:e.onPanel,scope:i?{...i,onChange:o=>e.onScope?.(o)}:void 0,favourites:u?{...u,onToggle:()=>e.onFavourites?.()}:void 0,organise:n?{group:n.group&&{...n.group,onChange:o=>e.onGroup?.(o)},sort:n.sort&&{...n.sort,onChange:o=>e.onSort?.(o)}}:void 0,columns:r?{...r,onChange:o=>e.onColumns?.(o),onSet:e.onColumnSet,onDefault:()=>e.onDefaultColumns?.(),onResetWidths:e.onResetWidths}:void 0,view:s?{...s,onChange:o=>e.onView?.(o)}:void 0,search:t?{...t,onChange:o=>e.onSearch?.(o),suggestions:t.suggestions?{...t.suggestions,onFilter:o=>e.onSuggestedFilter?.(o),onItem:o=>e.onSuggestedItem?.(o)}:void 0}:void 0,extraChips:a?.map(o=>({...o,onRemove:()=>e.onRemoveChip?.(o.key)}))}),F=(i,u)=>{let n=JSON.parse(i.getAttribute(p)??"");const r=g(i),s=()=>r.render(m(l,{...v(n,u)}));return s(),{update:t=>{n={...n,...t},s()},unmount:()=>r.unmount()}};export{F as mount};
