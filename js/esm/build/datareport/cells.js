import{memo as r}from"react";import{plain as o}from"./str";import{Fragment as s,jsx as m}from"react/jsx-runtime";/**
 * A cell drawn from the server's formatted HTML, one fact per line.
 *
 * A data report's cells are formatted on the server, where the masking and the escaping ran, so a cell
 * is inserted as HTML and never built here: the one HTML sink of the view. The first line is the cell's
 * line and the others its sub-lines. Every line ends in an ellipsis, its whole text in its title.
 *
 * @module     theme_dimensions/datareport/cells
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const a=({name:e,html:t})=>m("span",{className:e,title:o(t),dangerouslySetInnerHTML:{__html:t}}),p=r(a),l=({parts:e})=>m(s,{children:e.map((t,n)=>m(p,{name:n===0?"dim-comp-rview-c":"dim-comp-rview-sub",html:t},n))});export{p as Html,l as Lines};
