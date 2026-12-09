import{viewsOf as c}from"./weeks";import{jsx as r,jsxs as d}from"react/jsx-runtime";/**
 * The toolbar's view switch: Month and Week on both shells, Day on a phone, and Trilhas and the Guide on the logged-in
 * shell where the page offers them (the Guide off a phone: a phone shows the Guide's day as its Day view).
 *
 * The Design System's segmented control (components/segmented-control.md): a group of toggle buttons, the view shown
 * pressed, each with its icon before its name (the icon hidden from assistive technology, the name always shown, so it
 * is the button's accessible name): Month and Week a calendar, Day a calendar's day, Trilhas a route, Ao vivo ("Live",
 * the Guide's view) a video camera. Pressing another one is the shell's: it keeps the selected day and shows the week
 * holding it, its month, or the day itself. The choices are weeks.ts viewsOf(): the day only while the frame is a
 * phone's.
 *
 * @module     theme_dimensions/calendar/ViewSwitch
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const u=(e,i)=>i==="day"?e.calendar_viewday:i==="trail"?e.calendar_viewtrail:i==="guide"?e.calendar_viewguide:i==="week"?e.calendar_viewweek:e.calendar_viewmonth,f=e=>e==="day"?"fa-calendar-day":e==="trail"?"fa-route":e==="guide"?"fa-video":"fa-calendar",w=({strings:e,one:i,view:a,onView:t})=>d("button",{type:"button",className:"dim-cal__view","aria-pressed":a===i,"data-action":`dim-cal-view-${i}`,onClick:()=>t(i),children:[r("i",{className:`fa ${f(i)} dim-cal__viewicon`,"aria-hidden":"true"}),r("span",{className:"dim-cal__viewname",children:u(e,i)})]}),m=({strings:e,view:i,phone:a,trails:t=!1,guide:s=!1,onView:n})=>{const o=a&&i==="guide"?"day":i;return d("div",{className:"dim-cal__views",role:"group","aria-label":e.calendar_view,"data-region":"dim-cal-views",children:[c(a).map(l=>r(w,{strings:e,one:l,view:o,onView:n},l)),t?r(w,{strings:e,one:"trail",view:o,onView:n}):null,s&&!a?r(w,{strings:e,one:"guide",view:o,onView:n}):null]})};var p=m;export{p as default,f as iconOf};
