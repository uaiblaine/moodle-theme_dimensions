/**
 * The Guide's heads held under the navbar while the page scrolls: the time axis, and by category the section's head,
 * which the next section's head pushes up.
 *
 * CSS cannot do it: the grid lives in the shared scroller (TrailScroll.tsx), a horizontal scroll container, which is
 * also the box a `position: sticky` top would stick in, and it never scrolls vertically. So each head is moved down by a
 * transform, measured against the line it sticks to: the bottom of the fixed navbar while it is on screen (the reading
 * bar slides it away), else the top of the window. `stuck()` and `pushed()` are the arithmetic, pure; `follow()` binds
 * them to a grid, one passive scroll listener on the document (captured, so a scrolling ancestor counts as the window
 * does) and the window's resize, at most one paint a frame.
 *
 * @module     theme_dimensions/calendar/stick
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const b=(t,s,e,r)=>Math.floor(Math.max(0,Math.min(t-s,e-r))),v=(t,s)=>s.map(e=>t<=e.top||t>=e.end?0:Math.floor(Math.min(t-e.top,Math.max(0,e.end-e.top-e.height)))),g=()=>{const t=document.querySelector(".navbar.fixed-top");return t?Math.max(0,t.getBoundingClientRect().bottom):0},E=(t,s)=>{let e=0,r=null,u=[],m=[];const p=(o,n)=>{o.style.setProperty("--dim-cal-guide-stick",`${n}px`),o.toggleAttribute("data-stuck",n>0)},d=()=>{if(e=0,!r)return;const o=t.getBoundingClientRect(),n=g(),i=r.offsetHeight,a=b(n,o.top,o.height,i);p(r,a),s?.style.setProperty("--dim-cal-trail-stick",`${a}px`),v(n-o.top+i,m).forEach((f,h)=>p(u[h],f))},c=()=>{e||(e=requestAnimationFrame(d))},l=()=>{r=t.querySelector('[data-stick="axis"]'),u=Array.from(t.querySelectorAll('[data-stick="section"]')),m=u.map(o=>{const n=o.parentElement,i=n?.nextElementSibling,a=n?n.offsetTop:o.offsetTop;return{top:a,height:o.offsetHeight,end:i?i.offsetTop+i.offsetHeight:a+o.offsetHeight}}),c()};return document.addEventListener("scroll",c,{capture:!0,passive:!0}),window.addEventListener("resize",l),l(),{measure:l,stop:()=>{document.removeEventListener("scroll",c,{capture:!0}),window.removeEventListener("resize",l),e&&cancelAnimationFrame(e)}}};export{E as follow,v as pushed,b as stuck};
