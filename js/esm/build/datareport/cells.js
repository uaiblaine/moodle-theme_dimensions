import{Html as i}from"../html";import{plain as n}from"./str";import{Fragment as p,jsx as m}from"react/jsx-runtime";/**
 * A cell drawn from the server's formatted HTML, one fact per line.
 *
 * A data report's cells are formatted on the server, where the masking and the escaping ran, so a cell
 * is inserted as HTML ({@see ../html}) and never built here: the one HTML of the view. The first line is the cell's
 * line and the others its sub-lines. Every line ends in an ellipsis, its whole text in its title.
 *
 * @module     theme_dimensions/datareport/cells
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const o=({name:e,html:t})=>m(i,{name:e,title:n(t),html:t}),l=({parts:e})=>m(p,{children:e.map((t,r)=>m(o,{name:r===0?"dim-comp-rview-c":"dim-comp-rview-sub",html:t},r))});export{o as Line,l as Lines};
