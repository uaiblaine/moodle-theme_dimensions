import{useCallback as h,useEffect as v,useLayoutEffect as b,useRef as y,useState as S}from"react";import{Counter as k}from"./Counter";import{radioKeys as w}from"./focus";import{previews as g}from"./preview";import{jsx as l,jsxs as f}from"react/jsx-runtime";/**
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
 */const E=o=>{const t=o?.querySelector('[aria-checked="true"]');if(!o||!t||t.offsetWidth===0)return null;const i=window.getComputedStyle(o).direction==="rtl"?t.offsetLeft+t.offsetWidth-o.clientWidth:t.offsetLeft;return{width:t.offsetWidth,height:t.offsetHeight,transform:`translate(${i}px, ${t.offsetTop}px)`}},x=({label:o,value:t,cells:i,onChange:m,onPreview:d})=>{const n=y(null),[a,c]=S(null),r=i.filter(e=>e.count!==0||e.value===t),p=r.some(e=>e.value===t)?t:r[0]?.value,u=h(()=>{const e=E(n.current);c(s=>JSON.stringify(s)===JSON.stringify(e)?s:e)},[]);return b(u),v(()=>{if(!n.current||typeof ResizeObserver>"u")return;const e=new ResizeObserver(u);return e.observe(n.current),()=>e.disconnect()},[u]),f("div",{className:"theme-dimensions-kit-root theme-dimensions-kit-seg"+(a?" theme-dimensions-kit-seg--thumb":""),role:"radiogroup","aria-label":o,ref:n,onKeyDown:e=>w(e,s=>m(r[s].value)),children:[a?l("span",{className:"theme-dimensions-kit-seg-thumb","aria-hidden":"true",style:a}):null,r.map(e=>f("button",{type:"button",className:"theme-dimensions-kit-seg-cell",role:"radio","aria-checked":e.value===t,tabIndex:e.value===p?0:-1,onClick:()=>m(e.value),...g(d,{kind:"scope",value:e.value}),children:[l("span",{children:e.label})," ",l(k,{value:e.count})]},e.value))]})};export{x as Segmented};
