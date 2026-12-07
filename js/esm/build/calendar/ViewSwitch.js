import{viewsOf as s}from"./weeks";import{jsx as t,jsxs as v}from"react/jsx-runtime";/**
 * The toolbar's view switch: Month and Week on both shells, Day on a phone, and Trilhas and the Guide on the logged-in
 * shell where the page offers them (the Guide off a phone: a phone shows the Guide's day as its Day view).
 *
 * A group of toggle buttons, the view shown pressed. Pressing another one is the shell's: it keeps the selected day and
 * shows the week holding it, its month, or the day itself. The choices are weeks.ts viewsOf(): the day only while the
 * frame is a phone's.
 *
 * @module     theme_dimensions/calendar/ViewSwitch
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const c=(e,i)=>i==="day"?e.calendar_viewday:i==="trail"?e.calendar_viewtrail:i==="guide"?e.calendar_viewguide:i==="week"?e.calendar_viewweek:e.calendar_viewmonth,w=({strings:e,one:i,view:a,onView:r})=>t("button",{type:"button",className:"dim-cal__view","aria-pressed":a===i,"data-action":`dim-cal-view-${i}`,onClick:()=>r(i),children:c(e,i)}),u=({strings:e,view:i,phone:a,trails:r=!1,guide:d=!1,onView:o})=>{const n=a&&i==="guide"?"day":i;return v("div",{className:"dim-cal__views",role:"group","aria-label":e.calendar_view,"data-region":"dim-cal-views",children:[s(a).map(l=>t(w,{strings:e,one:l,view:n,onView:o},l)),r?t(w,{strings:e,one:"trail",view:n,onView:o}):null,d&&!a?t(w,{strings:e,one:"guide",view:n,onView:o}):null]})};var p=u;export{p as default};
