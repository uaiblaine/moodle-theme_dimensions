import{useCallback as c,useEffect as v,useState as L}from"react";/**
 * The one open layer of a bar: which it is, and what closes it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/useLayer
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const g=(f,d,i=null)=>{const[l,p]=L(i),[a,y]=L(i!==null),e=l===null?null:`${f}-${l}`,r=c(n=>{y(!1),p(n)},[]),o=c(()=>e===null?null:d.current?.querySelector(`[aria-controls="${CSS.escape(e)}"]`)??null,[e,d]),s=c(()=>{o()?.focus(),r(null)},[o,r]);return v(()=>{if(e===null)return;const n=t=>{const u=t.target;if(a&&t.type==="focusin"){y(!document.getElementById(e)?.contains(u));return}!document.getElementById(e)?.contains(u)&&!o()?.contains(u)&&r(null)},m=t=>{t.key==="Escape"&&!t.defaultPrevented&&(t.preventDefault(),s())};return document.addEventListener("pointerdown",n,!0),document.addEventListener("focusin",n,!0),document.addEventListener("keydown",m),()=>{document.removeEventListener("pointerdown",n,!0),document.removeEventListener("focusin",n,!0),document.removeEventListener("keydown",m)}},[e,a,o,r,s]),{layer:l,setLayer:r,closeLayer:s,restored:a}};export{g as useLayer};
