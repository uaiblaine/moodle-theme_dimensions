import{Fragment as c,jsx as n,jsxs as e}from"react/jsx-runtime";/**
 * The toolbar's caption, and its brief form for a toolbar too narrow for the long one.
 *
 * The long caption is the region every reader of the page names: the grids are labelled by its id, and it announces a
 * move. Below the xxl width (scss/calendar.scss) it is hidden from sight only, never from a screen reader, and the brief
 * one is shown in its place, hidden from assistive technology, so the line of controls holds on one row. A brief caption
 * no shorter than the long one is not drawn.
 *
 * @module     theme_dimensions/calendar/Caption
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const p="dim-cal-caption",o=({caption:i,brief:a})=>{const t=a!==""&&a.length<i.length;return e(c,{children:[n("p",{className:`dim-cal__caption${t?" dim-cal__caption--briefed":""}`,id:p,"aria-live":"polite","data-region":"dim-cal-caption",children:i}),t?n("p",{className:"dim-cal__caption dim-cal__captionbrief","aria-hidden":"true",children:a}):null]})};var l=o;export{p as CAPTION,l as default};
