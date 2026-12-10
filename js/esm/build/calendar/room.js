import{fetchOne as n}from"@moodle/lms/core/ajax";import{ROOM_METHOD as c}from"./account";import{cmidOf as i}from"./guide";/**
 * A room's access data for the Guide, read on intent and once per page life.
 *
 * The range answers no room's details: the Guide asks theme_dimensions_get_guide_room when a pointer or the focus rests
 * on a room's mark, or when its popover opens, and the answer is kept by course module until the page goes. The
 * service decides everything (the module visible to the viewer, a room module, the window it reads); a refusal and a
 * failure both read as null here, and the popover draws the room's facts it already had.
 *
 * @module     theme_dimensions/calendar/room
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const e=new Map,u=r=>{const o=i(r);if(o===0)return Promise.resolve(null);let t=e.get(o);return t===void 0&&(t=n({methodname:c,args:{cmid:o}}).then(m=>m?{...m,contacts:Array.isArray(m.contacts)?m.contacts:[]}:null).catch(()=>null),e.set(o,t)),t},a=()=>e.clear();export{a as forgetRooms,u as roomOf};
