import{useRef as g}from"react";import{CardsSkeleton as R}from"./Cards";import{GridSkeleton as v}from"./Grid";import{Fragment as y,jsx as o,jsxs as t}from"react/jsx-runtime";/**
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
 */const w=({labels:e,loaded:n,error:r,problem:s,total:i,filtered:l,cards:m,narrow:c,skeleton:d,children:p,onRetry:u})=>{const a=t("p",{className:"dim-comp-rview-error",role:"alert",children:[s??e.loaderror," ",o("button",{type:"button",className:"btn btn-sm btn-outline-secondary",onClick:u,children:e.retry})]});return r&&(!n||i===0)?a:n?i===0?t("div",{className:"dim-comp-rview-empty",children:[o("p",{className:"dim-comp-rview-empty-title",children:l?e.nomatch:e.empty}),l?o("p",{className:"dim-comp-rview-empty-text",children:e.nomatchhelp}):null]}):t("div",{className:"dim-comp-rview-dim",children:[r?a:null,p,m?null:o("p",{className:"dim-comp-rview-hint",children:e.scrollhint})]}):t(y,{children:[m?o(R,{single:c}):o(v,{...d}),o("span",{className:"visually-hidden",role:"status",children:e.loading})]})},h=e=>{const n=g(null);return t("section",{ref:n,className:"dim-comp-rview-region","aria-label":e.labels.caption,"aria-busy":e.loading,"data-region":"dim-comp-rview-rows",tabIndex:-1,children:[e.loading&&e.loaded?o("div",{className:"dim-comp-rview-progress"}):null,o(w,{...e,onRetry:()=>{n.current?.focus({preventScroll:!0}),e.onRetry()}})]})};export{h as RowsRegion};
