import{useCallback as p,useEffect as h,useLayoutEffect as b,useRef as v,useState as y}from"react";import{Counter as S}from"./Counter";import{radioKeys as k}from"./focus";import{jsx as l,jsxs as f}from"react/jsx-runtime";/**
 * A segmented control: one of two to four visible values, each with its count where the surface counts.
 *
 * A radio group with one tab stop. The chosen cell's ground is one thumb that slides to it; until the cells have a
 * size to measure, the chosen cell carries the ground itself.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/Segmented
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const g=o=>{const t=o?.querySelector('[aria-checked="true"]');if(!o||!t||t.offsetWidth===0)return null;const i=window.getComputedStyle(o).direction==="rtl"?t.offsetLeft+t.offsetWidth-o.clientWidth:t.offsetLeft;return{width:t.offsetWidth,height:t.offsetHeight,transform:`translate(${i}px, ${t.offsetTop}px)`}},L=({label:o,value:t,cells:i,onChange:m})=>{const n=v(null),[a,c]=y(null),s=i.filter(e=>e.count!==0||e.value===t),d=s.some(e=>e.value===t)?t:s[0]?.value,u=p(()=>{const e=g(n.current);c(r=>JSON.stringify(r)===JSON.stringify(e)?r:e)},[]);return b(u),h(()=>{if(!n.current||typeof ResizeObserver>"u")return;const e=new ResizeObserver(u);return e.observe(n.current),()=>e.disconnect()},[u]),f("div",{className:"theme-dimensions-kit-root theme-dimensions-kit-seg"+(a?" theme-dimensions-kit-seg--thumb":""),role:"radiogroup","aria-label":o,ref:n,onKeyDown:e=>k(e,r=>m(s[r].value)),children:[a?l("span",{className:"theme-dimensions-kit-seg-thumb","aria-hidden":"true",style:a}):null,s.map(e=>f("button",{type:"button",className:"theme-dimensions-kit-seg-cell",role:"radio","aria-checked":e.value===t,tabIndex:e.value===d?0:-1,onClick:()=>m(e.value),children:[l("span",{children:e.label})," ",l(S,{value:e.count})]},e.value))]})};export{L as Segmented};
