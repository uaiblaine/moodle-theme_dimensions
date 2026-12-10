import{createContext as r,useContext as i,useSyncExternalStore as s}from"react";/**
 * The day and the hour a mouse points at, shared by the week (WeekGrid.tsx) and the day's drawer (DayDrawer.tsx).
 *
 * One store per calendar ({@see PointContext}, provided by Calendar.tsx): the week writes the day and hour under the
 * mouse, the drawer the hour row under it on its own day, and each reads the other's, so pointing at 14:00 in either
 * lights 14:00 in both. Only the components that read it re-render, and only when the point moves to another hour or
 * day, never on every pointer move. A mouse alone points ({@see mouse()}): a touch has no hover, and a point it left
 * behind would stay lit. The point is a pointer's look only: it carries nothing a keyboard or a screen reader needs.
 *
 * @module     theme_dimensions/calendar/point
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const u=()=>{let t=null;const e=new Set;return{get:()=>t,set:o=>{t===o||t&&o&&t.iso===o.iso&&t.hour===o.hour||(t=o,e.forEach(n=>n()))},subscribe:o=>(e.add(o),()=>{e.delete(o)})}},l=r(u()),p=()=>{const t=i(l);return[s(t.subscribe,t.get,t.get),t]},P=t=>t.pointerType==="mouse",a=t=>{const e=t instanceof Element?t.closest("[data-hour]"):null;return e?Number(e.dataset.hour):null};export{l as PointContext,u as createPoint,a as hourAt,P as mouse,p as usePoint};
