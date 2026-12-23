import{makeSizing as c}from"../datareport/sizing";import{Html as m}from"../datareport/cells";import{Fragment as I,jsx as n,jsxs as M}from"react/jsx-runtime";/**
 * The class report's cells: the width policy, a cell's HTML by key and the learner's lead.
 *
 * Every cell is the report's formatted HTML (class_ratings' formatters, format_row()): the learner's name
 * linked to their breakdown, the identity fields, and per competency the rating in its status label, linked to
 * core's page of the learner's competency, with the grading dialogue's hooks for a reader who may rate
 * (theme_dimensions/classratings opens the dialogue from them). Nothing is built here from a value: the HTML is
 * inserted as it came, the one sink of the view, and every label the view writes is text.
 *
 * @module     theme_dimensions/classreport/cells
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const l="learner",s={learner:260},a=168,p={learner:160},d=80,y=800,u=c(s,a,p,d,y),i=(e,r)=>e.cells.find(t=>t.key===r)?.html??"",w=({row:e,identity:r})=>n(I,{children:r.map(t=>{const o=i(e,t.key);return o===""?null:n(m,{name:"dim-comp-rview-sub",html:o},t.key)})}),h=({row:e,identity:r})=>{const t=i(e,l);return M("div",{className:"dim-comp-rview-who",children:[n(m,{name:"dim-comp-rview-c",html:t}),n(w,{row:e,identity:r})]})};export{w as IdentityLines,l as LEAD,h as Learner,u as SIZING,i as cellHtml};
