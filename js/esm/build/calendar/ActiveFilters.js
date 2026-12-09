import{fill as r}from"./strings";import{jsx as e,jsxs as c}from"react/jsx-runtime";/**
 * The filters on, as Design System chips (components/chip.md): the filter's text and a button that takes it off, named
 * "Remove filter <text>", then "Clear all" as a link button. Drawn in the filter line's second row by every view.
 *
 * @module     theme_dimensions/calendar/ActiveFilters
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const s=({strings:i,chips:l,all:t,onRemove:o,onClear:n})=>l.length||t?c("div",{className:"dim-cal__active","data-region":"dim-cal-active",children:[l.map(a=>c("span",{className:"dim-cal__activechip","data-chip":a.id,children:[e("span",{className:"dim-cal__activelabel",children:a.label}),e("button",{type:"button",className:"dim-cal__activeremove","aria-label":r(i.calendar_removefilter,a.label),"data-action":"dim-cal-removefilter",onClick:()=>o(a),children:e("i",{className:"fa fa-xmark","aria-hidden":"true"})})]},a.id)),t?e("button",{type:"button",className:"btn btn-link dim-cal__clear","data-action":"dim-cal-clear",onClick:n,children:i.calendar_clearall}):null]}):null;var d=s;export{d as default};
