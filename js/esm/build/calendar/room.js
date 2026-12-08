import{fetchOne as n}from"@moodle/lms/core/ajax";import{ROOM_METHOD as i}from"./account";import{cmidOf as l}from"./guide";/**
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
 */const m=new Map,u=r=>{const o=l(r);if(o===0)return Promise.resolve(null);let e=m.get(o);return e===void 0&&(e=n({methodname:i,args:{cmid:o}}).then(t=>t||null).catch(()=>null),m.set(o,e)),e},d=()=>m.clear();export{d as forgetRooms,u as roomOf};
