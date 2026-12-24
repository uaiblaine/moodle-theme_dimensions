import{memo as a}from"react";import{jsx as m}from"react/jsx-runtime";/**
 * HTML the server rendered, put on the page as it is: the theme's one component that does, for every view.
 *
 * React writes the HTML again at every render of an element that takes it (a new object is a new value to it), whether it
 * changed or not: a link in it, replaced between a press and its release, loses its click, the focus with it, and a
 * selection goes. This one is drawn again only when what it is given changes.
 *
 * It cleans nothing. What reaches it was cleaned by core on the server for this viewer (a report's cell, an event's
 * description, a pix icon), never built from text in the browser.
 *
 * @module     theme_dimensions/html
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const l=({html:t,name:e,block:n=!1,title:o,region:r})=>m(n?"div":"span",{className:e,title:o,"data-region":r,dangerouslySetInnerHTML:{__html:t}}),g=a(l);export{g as Html};
