import{filtered as n,narrows as d}from"./model";import{fill as m}from"./strings";/**
 * The filter line's second row: the filters on, as chips that each take one filter off, and "Clear all".
 *
 * One chip per filter a reader set that its own button does not already show: the course category, each "More filters"
 * group that narrows, the city and "Only what I have to do". The origin and the event type say how much of them is on in
 * their own buttons ("3 of 6") and get no chip, as in the approved mockup. "Clear all" is drawn while anything narrows
 * the calendar, except when a single chip is the only thing on: its own button already takes it off (the Design
 * System's chip rule, components/chip.md).
 *
 * @module     theme_dimensions/calendar/chips
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const r=(o,i,e)=>m(o.calendar_chip,{name:i,value:e}),c=(o,i)=>i.filter(e=>o.includes(e.value)).map(e=>e.label).join(", "),y=(o,i,e)=>{const l=[];if(o.categoryid!==0){const t=i.tree.find(a=>a.id===o.categoryid);l.push({id:"category",label:r(e,e.calendar_category,t?t.name:String(o.categoryid)),off:{categoryid:0,recursive:!0}})}return d(o.model,i.model)&&l.push({id:"model",label:r(e,e.calendar_model,c(o.model,i.model)),off:{model:[]}}),d(o.modality,i.modality)&&l.push({id:"modality",label:r(e,e.calendar_modality,c(o.modality,i.modality)),off:{modality:[]}}),o.city!==""&&l.push({id:"city",label:r(e,e.calendar_city,o.city),off:{city:""}}),o.actiononly&&l.push({id:"actiononly",label:e.calendar_actiononly,off:{actiononly:!1}}),l},u=(o,i,e)=>{if(!n(o,i))return!1;const l=n({...o,...e.reduce((t,a)=>({...t,...a.off}),{})},i);return e.length!==1||l};export{y as chipsOf,u as clearsAll};
