import{useEffect as b,useRef as v}from"react";import{num as y}from"./str";import{markParts as N}from"./suggest";import{Fragment as h,jsx as n,jsxs as r}from"react/jsx-runtime";/**
 * The list under the open search: filters to put in force, then items to go to.
 *
 * The focus stays in the field, whose aria-activedescendant names the active option: a press here never takes it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/SuggestionList
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const $=({id:l,suggestion:s,typed:g,active:t,onChoose:p})=>{const{label:o,group:a,count:m}=s,[u,e,d]=N(o,g),i=v(null);return b(()=>{t&&i.current?.scrollIntoView?.({block:"nearest"})},[t]),r("div",{className:"theme-dimensions-kit-suggest-option",id:l,role:"option","aria-selected":t,ref:i,onClick:p,children:[r("span",{className:"theme-dimensions-kit-suggest-label",title:o,children:[u,e===""?null:n("mark",{className:"theme-dimensions-kit-suggest-mark",children:e}),d]}),a?r(h,{children:[" ",n("span",{className:"theme-dimensions-kit-suggest-group",children:a})]}):null,m===void 0?null:r(h,{children:[" ",n("span",{className:"theme-dimensions-kit-suggest-count",children:y(m)})]})]})},P=({assets:l,id:s,label:g,offer:t,itemsLabel:p,typed:o,active:a,onChoose:m})=>{const u=[{name:"filters",head:o===""?l.strings.startfilter:l.strings.filters,from:0,list:t.filters},{name:"items",head:p,from:t.filters.length,list:t.items}].filter(({list:e})=>e.length>0);return n("div",{className:"theme-dimensions-kit-suggest",id:s,role:"listbox","aria-label":g,onMouseDown:e=>e.preventDefault(),children:u.map(({name:e,head:d,from:i,list:k})=>r("div",{role:"group","aria-labelledby":`${s}-${e}`,children:[n("div",{className:"theme-dimensions-kit-menu-head",id:`${s}-${e}`,role:"presentation",children:d}),k.map((f,c)=>n($,{id:`${s}-${i+c}`,suggestion:f,typed:o,active:i+c===a,onChoose:()=>m(i+c)},f.key))]},e))})};export{P as SuggestionList};
