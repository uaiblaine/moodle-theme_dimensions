import{useRef as u}from"react";import{useKeptFocus as h}from"./focus";import{Icon as d}from"./Icon";import{fill as f}from"./str";import{jsx as l,jsxs as a}from"react/jsx-runtime";/**
 * The filters in force, each removed with one press, then "Clear all" from two up.
 *
 * The row stays in the page while it is empty, hidden: a chip that goes leaves the keyboard on the chip that takes
 * its place, or where the row's owner says when none is left.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/Chips
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const v=({assets:n,chips:o,onClearAll:p,aside:s,fallback:c})=>{const i=u(null),m=h(),r=e=>{const t=i.current?.querySelectorAll(".theme-dimensions-kit-chip")??[];return t[Math.min(e,t.length-1)]??c?.()??null};return a("div",{className:"theme-dimensions-kit-chips","data-region":"theme-dimensions-kit-chips",hidden:o.length===0&&!s,ref:i,children:[o.map((e,t)=>a("button",{type:"button",className:"theme-dimensions-kit-chip","aria-label":f(n.strings.removefilter,e.text),onClick:()=>{m(()=>r(t)),e.onRemove()},children:[l("span",{className:"theme-dimensions-kit-chip-text",children:e.text}),l(d,{assets:n,name:"remove"})]},e.key)),o.length>1?l("button",{type:"button",className:"theme-dimensions-kit-clearall",onClick:()=>{m(()=>r(0)),p()},children:n.strings.clearall}):null,s]})};export{v as Chips};
