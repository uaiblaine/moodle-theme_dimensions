import{useCallback as m,useEffect as w,useLayoutEffect as N,useState as y}from"react";/**
 * The one open layer of a bar: which it is, and what closes it. A layer the bar no longer offers is closed, not hidden:
 * it takes no key while it is away and does not open by itself when it is offered again.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/useLayer
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const S=(u,o,v,L=null)=>{const[t,g]=y(L),[s,f]=y(L!==null),[c,E]=y(null),n=t===null?null:`${u}-${t}`,l=m(e=>{f(!1),g(e)},[]);t!==null&&!v[t]&&(l(null),E(t)),N(()=>{if(c!==null){const e=`${u}-${c}`;document.getElementById(e)?.contains(document.activeElement)&&o.current?.querySelector(`[aria-controls="${CSS.escape(e)}"]`)?.focus(),E(null)}},[u,o,c]);const a=m(()=>n===null?null:o.current?.querySelector(`[aria-controls="${CSS.escape(n)}"]`)??null,[n,o]),d=m(()=>{a()?.focus(),l(null)},[a,l]);return w(()=>{if(n===null)return;const e=r=>{const i=r.target;if(s&&r.type==="focusin"){f(!document.getElementById(n)?.contains(i));return}!document.getElementById(n)?.contains(i)&&!a()?.contains(i)&&l(null)},p=r=>{r.key==="Escape"&&!r.defaultPrevented&&(r.preventDefault(),d())};return document.addEventListener("pointerdown",e,!0),document.addEventListener("focusin",e,!0),document.addEventListener("keydown",p),()=>{document.removeEventListener("pointerdown",e,!0),document.removeEventListener("focusin",e,!0),document.removeEventListener("keydown",p)}},[n,s,a,l,d]),{layer:t,setLayer:l,closeLayer:d,restored:s}};export{S as useLayer};
