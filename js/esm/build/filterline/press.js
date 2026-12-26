import f from"@moodle/lms/core/pending";/**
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
 * An answer painted while the pointer is down does the same: it replaces what was pressed. It waits too, but for
 * the click to be through ({@see Press.over}), since what it replaces is what the click's handlers read.
 *
 * The filter line and the class report's bar follow it here; amd/src/local/press.js is its copy for the theme's AMD
 * scripts, and the two change together. block_compass's press.ts keeps the same rule on its own; nothing is shared.
 *
 * @module     theme_dimensions/filterline/press
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const w=400,m=2e3,g=l=>{let o=!1,t=0,d=null,n=null;const s=[],c=()=>{d=null,n?.resolve(),n=null},u=()=>{window.clearTimeout(t),o=!1,c(),s.splice(0).forEach(e=>e())},r=()=>{const e=d;window.clearTimeout(t),o=!1;try{e?.()}finally{c();const a=s.splice(0);a.length&&window.setTimeout(()=>a.forEach(v=>v()),0)}},p=()=>{s.splice(0).forEach(e=>e()),r()};return{listeners:[["pointerdown",()=>{window.clearTimeout(t),o=!0,t=window.setTimeout(p,m)}],["pointerup",()=>{window.clearTimeout(t),t=window.setTimeout(r,w)}],["click",r],["contextmenu",r],["pointercancel",r],["dragend",r],["keydown",e=>{e.key==="Tab"&&r()}]],afterPress:e=>{if(!o){e();return}d=e,n=n??new f(l)},forget:c,stop:u,over:()=>o?new Promise(e=>{s.push(e)}):null}};let i=null;const P=()=>(i===null&&(i=g("theme_dimensions/press:page"),i.listeners.forEach(([l,o])=>document.addEventListener(l,o,!0))),i),E=async()=>{await P().over()};export{g as followPress,P as pagePress,E as pressThrough};
