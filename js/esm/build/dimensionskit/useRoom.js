import{useLayoutEffect as s}from"react";/**
 * The room an open layer has: from its own top edge down to the window's end.
 *
 * A bar low on the page leaves less than the layer's largest height under it, and the layer's foot fell under the
 * window's edge. Its height follows the room as the page scrolls and the window changes, down to a floor under which
 * the page scrolls instead.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/useRoom
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const r="--theme-dimensions-kit-room",d=.7,c=8,m=256,w=(n,o)=>{s(()=>{const t=n.current;if(!o||!t)return;const e=()=>{const i=window.innerHeight-t.getBoundingClientRect().top-c;t.style.setProperty(r,`${Math.min(window.innerHeight*d,Math.max(i,m))}px`)};return e(),window.addEventListener("resize",e),window.addEventListener("scroll",e,!0),()=>{window.removeEventListener("resize",e),window.removeEventListener("scroll",e,!0),t.style.removeProperty(r)}},[n,o])};export{w as useRoom};
