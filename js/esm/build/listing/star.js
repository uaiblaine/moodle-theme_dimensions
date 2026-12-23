import{fetchOne as p}from"@moodle/lms/core/ajax";import{load as E}from"../amd";/**
 * The favourite star of the category showcase's course cards, wherever a card is drawn.
 *
 * A card's star lives on the listing's grid, inside a panel between the posters and on the root's panels; the
 * account's shell arms it on every page of the logged-in showcase, the root's directory included ({@see ./account
 * start}). One delegated listener on the document, never one per card, so a card painted into a panel or appended
 * by "load more" behaves like a card the server drew; arm() is idempotent.
 *
 * An answer asked for before a press on a star paints that course as it was. So the state a reader asked for is kept
 * per course and painted over the cards an answer drew ({@see repaint}), until an answer is asked for after the server
 * said what it stored; a state the server refused is kept no longer. A call that never settles (core's settles nothing
 * that fails once the page has begun to unload, and a page the browser brings back is still marked so) is given up after
 * {@see ANSWER_WAIT}: the star takes presses again, and the next answer is the server's word.
 *
 * The body class it writes is its own mark and shows the star; one module's mark never stands for another's
 * presence. The visitor's page never loads it (categorypublic_source_test).
 *
 * @module     theme_dimensions/listing/star
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const n={star:'[data-action="dim-star"]',starlabel:'[data-region="dim-star-label"]'},b="dim-star-js",L="theme_dimensions_toggle_wishlist",v=1e4;let u=!1;const a=new Map;let d=0;const h=()=>++d,f=(t,e)=>{t.setAttribute("aria-pressed",e?"true":"false");const o=t.querySelector("i");o&&(o.classList.toggle("fa-solid",e),o.classList.toggle("fa-regular",!e));const r=t.querySelector(n.starlabel),s=e?t.dataset.starRemove:t.dataset.starAdd;r&&s&&(r.textContent=s)},l=(t,e)=>{document.querySelectorAll(n.star).forEach(o=>{Number(o.dataset.courseid)===t&&f(o,e)})},y=(t,e)=>{t.forEach(o=>o.querySelectorAll(n.star).forEach(r=>{const s=a.get(Number(r.dataset.courseid));s&&(s.out||s.at>e)&&f(r,s.on)}))},m=t=>{t.out&&(t.out=!1,t.at=++d)},w=async t=>{const e=Number(t.dataset.courseid);if(a.get(e)?.out)return;const o=t.getAttribute("aria-pressed")!=="true",r=a.get(e),s={on:o,out:!0,at:0};a.set(e,s),l(e,o);const g=window.setTimeout(()=>m(s),v);try{const i=await p({methodname:L,args:{courseid:e,state:o}});if(a.get(e)===s){const c=!!i.favourite;a.set(e,{on:c,out:!1,at:++d}),l(e,c)}}catch(i){a.get(e)===s&&(r?a.set(e,r):a.delete(e),l(e,!o)),(await E("core/notification")).exception(i)}finally{window.clearTimeout(g)}},A=()=>{document.body.classList.add(b),!u&&(u=!0,document.addEventListener("click",t=>{const e=t.target;if(!(e instanceof Element))return;const o=e.closest(n.star);o&&(t.preventDefault(),w(o))}),window.addEventListener("pageshow",t=>{t.persisted&&a.forEach(m)}))};export{A as arm,h as asking,y as repaint};
