import{memo as r}from"react";import{Html as n}from"../html";import{plain as i}from"./str";import{Fragment as c,jsx as e}from"react/jsx-runtime";/**
 * A cell drawn from the server's formatted HTML, one fact per line.
 *
 * A data report's cells are formatted on the server, where the masking and the escaping ran, so a cell
 * is inserted as HTML ({@see ../html}) and never built here: the one HTML of the view. The first line is the cell's
 * line and the others its sub-lines. Every line ends in an ellipsis, its whole text in its title.
 *
 * @module     theme_dimensions/datareport/cells
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const p=({name:m,html:t})=>e(n,{name:m,title:i(t),html:t}),a=r(p),g=({parts:m})=>e(c,{children:m.map((t,o)=>e(a,{name:o===0?"dim-comp-rview-c":"dim-comp-rview-sub",html:t},o))});export{a as Line,g as Lines};
