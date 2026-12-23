import a from"@moodle/lms/core/pending";/**
 * What must wait for the pointer to come up: a change of layout a press causes.
 *
 * A browser sends the click to what the press and the release have in common. A layout that moves between the
 * two (the search folding as the press takes its focus) puts something else under the pointer, and the click is
 * lost. So such a change runs as the click arrives, its target settled and its handlers still to run; without a
 * press it runs at once, which is the keyboard's path.
 *
 * On a touch screen the focus moves, and the click is aimed, after the finger has left: the release alone does
 * not end a press, its click does.
 *
 * The filter line and the class report's bar follow it here; amd/src/local/press.js is its copy for the theme's AMD
 * scripts, and the two change together. block_compass's press.ts keeps the same rule on its own; nothing is shared.
 *
 * @module     theme_dimensions/filterline/press
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const c=400,w=l=>{let n=!1,t=0,i=null,r=null;const s=()=>{i=null,r?.resolve(),r=null},d=()=>{window.clearTimeout(t),n=!1,s()},o=()=>{const e=i;window.clearTimeout(t),n=!1;try{e?.()}finally{s()}};return{listeners:[["pointerdown",()=>{window.clearTimeout(t),n=!0}],["pointerup",()=>{window.clearTimeout(t),t=window.setTimeout(o,c)}],["click",o],["contextmenu",o],["pointercancel",o],["keydown",e=>{e.key==="Tab"&&o()}]],afterPress:e=>{if(!n){e();return}i=e,r=r??new a(l)},forget:s,stop:d}};export{w as followPress};
