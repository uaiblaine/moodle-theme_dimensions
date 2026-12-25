import{Counter as y}from"./Counter";import{Icon as a}from"./Icon";import{jsx as n,jsxs as E}from"react/jsx-runtime";/**
 * A control with an icon and no visible word: its accessible name, and the tooltip that repeats it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/IconButton
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const H=({assets:o,icon:s,label:t,tip:r,chevron:i=!1,badge:l,pressed:d,popup:p,expanded:m,controls:u,held:e=!1,onClick:c,onKeyDown:b,ref:f})=>E("button",{type:"button",className:"theme-dimensions-kit-iconbtn","aria-label":t,"data-theme-dimensions-kit-tip":r??t,"aria-pressed":d,"aria-haspopup":p,"aria-expanded":m,"aria-controls":u,"aria-disabled":e||void 0,ref:f,onClick:e?void 0:c,onKeyDown:e?void 0:b,children:[n(a,{assets:o,name:s}),i?n(a,{assets:o,name:"chevron",className:"theme-dimensions-kit-chevron"}):null,n(y,{value:l,loud:!0})]});export{H as IconButton};
