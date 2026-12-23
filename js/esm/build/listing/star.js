import{fetchOne as u}from"@moodle/lms/core/ajax";import{load as f}from"../amd";/**
 * The favourite star of the category showcase's course cards, wherever a card is drawn.
 *
 * A card's star lives on the listing's grid, inside a panel between the posters and on the root's panels; the
 * account's shell arms it on every page of the logged-in showcase, the root's directory included ({@see ./account
 * start}). One delegated listener on the document, never one per card, so a card painted into a panel or appended
 * by "load more" behaves like a card the server drew; arm() is idempotent.
 *
 * An answer asked for before a press on a star paints that course as it was. So the state a reader asked for is kept
 * per course and painted over the cards an answer drew ({@see repaint}), until an answer is asked for after the server
 * said what it stored; a state the server refused is kept no longer.
 *
 * The body class it writes is its own mark and shows the star; one module's mark never stands for another's
 * presence. The visitor's page never loads it (categorypublic_source_test).
 *
 * @module     theme_dimensions/listing/star
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const n={star:'[data-action="dim-star"]',starlabel:'[data-region="dim-star-label"]'},g="dim-star-js",p="theme_dimensions_toggle_wishlist";let l=!1;const a=new Map;let d=0;const S=()=>++d,m=(s,e)=>{s.setAttribute("aria-pressed",e?"true":"false");const t=s.querySelector("i");t&&(t.classList.toggle("fa-solid",e),t.classList.toggle("fa-regular",!e));const r=s.querySelector(n.starlabel),o=e?s.dataset.starRemove:s.dataset.starAdd;r&&o&&(r.textContent=o)},c=(s,e)=>{document.querySelectorAll(n.star).forEach(t=>{Number(t.dataset.courseid)===s&&m(t,e)})},v=(s,e)=>{s.forEach(t=>t.querySelectorAll(n.star).forEach(r=>{const o=a.get(Number(r.dataset.courseid));o&&(o.out||o.at>e)&&m(r,o.on)}))},E=async s=>{const e=Number(s.dataset.courseid);if(a.get(e)?.out)return;const t=s.getAttribute("aria-pressed")!=="true",r=a.get(e);a.set(e,{on:t,out:!0,at:0}),c(e,t);try{const i=!!(await u({methodname:p,args:{courseid:e,state:t}})).favourite;a.set(e,{on:i,out:!1,at:++d}),c(e,i)}catch(o){r?a.set(e,r):a.delete(e),c(e,!t),(await f("core/notification")).exception(o)}},h=()=>{document.body.classList.add(g),!l&&(l=!0,document.addEventListener("click",s=>{const e=s.target;if(!(e instanceof Element))return;const t=e.closest(n.star);t&&(s.preventDefault(),E(t))}))};export{h as arm,S as asking,v as repaint};
