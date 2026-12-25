import{useCallback as d,useEffect as y,useState as m}from"react";/**
 * The one open layer of a bar: which it is, and what closes it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/useLayer
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const v=(i,u)=>{const[o,l]=m(null),e=o===null?null:`${i}-${o}`,t=d(()=>e===null?null:u.current?.querySelector(`[aria-controls="${CSS.escape(e)}"]`)??null,[e,u]),a=d(()=>{t()?.focus(),l(null)},[t]);return y(()=>{if(e===null)return;const r=n=>{const c=n.target;!document.getElementById(e)?.contains(c)&&!t()?.contains(c)&&l(null)},s=n=>{n.key==="Escape"&&!n.defaultPrevented&&(n.preventDefault(),a())};return document.addEventListener("pointerdown",r,!0),document.addEventListener("focusin",r,!0),document.addEventListener("keydown",s),()=>{document.removeEventListener("pointerdown",r,!0),document.removeEventListener("focusin",r,!0),document.removeEventListener("keydown",s)}},[e,t,a]),{layer:o,setLayer:l,closeLayer:a}};export{v as useLayer};
