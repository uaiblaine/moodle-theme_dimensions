import{SELECTORS as u}from"./model";/**
 * The scope's cells: the server's own radios and labels, adopted by the line and written from its model.
 *
 * React does not draw them. The panel's "More statuses" are radios of the same name in the same form, so that one choice
 * holds across both, and React refuses a radio group it does not own whole: on every press of a radio of its own it
 * raises an error once it meets one of the server's (react.dev/errors/90).
 *
 * @module     theme_dimensions/filterline/cells
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const m=(l,o)=>{const t=document.createElement("input");t.type="radio",t.className="dim-pill__input visually-hidden",t.name=l,t.id=o.id,t.value=o.value;const a=document.createElement("label");a.className="dim-pill",a.htmlFor=o.id;const e=document.createElement("span");return e.className="dim-pill__count",e.dataset.region="dim-pill-count",a.append(document.createTextNode(`${o.label} `),e),[t,a]},r=(l,o,t)=>{if(!l)return;const a=new Map(Array.from(l.querySelectorAll('input[type="radio"]')).map(e=>[e.value,e]));t.forEach(e=>{let n=a.get(e.value),i=n?l.querySelector(`label[for="${CSS.escape(n.id)}"]`):null;(!n||!i)&&([n,i]=m(o,e),l.append(n,i)),n.checked!==e.checked&&(n.checked=e.checked),n.hidden=e.absent,i.hidden=e.absent;const d=i.querySelector(u.pillcount);d&&(d.textContent!==e.count&&(d.textContent=e.count),d.hidden=!e.hascount)})};export{r as paintCells};
