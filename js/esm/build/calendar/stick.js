/**
 * The Guide's heads held under the navbar while the page scrolls: the time axis, and by category the section's head,
 * which the next section's head pushes up.
 *
 * CSS sticky cannot do it: the grid lives in the shared scroller (TrailScroll.tsx), a horizontal scroll container, which
 * is also the box a `position: sticky` top would stick in, and it never scrolls vertically. So each head is moved down
 * by a transform, measured against the line it sticks to: the bottom of the fixed navbar while it is on screen, else the
 * top of the window.
 *
 * Where the browser has scroll-driven animations, the stylesheet moves the heads itself, on the page's scroll timeline,
 * in the frame the page scrolls in; `ranges()` is the arithmetic, pure: for each head, the scroll position it starts
 * moving at and how far it goes, written as custom properties. A transform written from a scroll listener lands a frame
 * after the page has moved, so the head first rides up with the rows and then jumps back: that is the fallback alone,
 * `stuck()` and `pushed()` painted once a frame.
 *
 * `follow()` binds either to a grid: one passive scroll listener on the document (captured, so a scrolling ancestor
 * counts as the window does) and the window's resize. On the timed path the listener only marks the held heads, and
 * measures again when the grid or the line has moved since the last measure.
 *
 * @module     theme_dimensions/calendar/stick
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const H=(t,n,r,l)=>Math.floor(Math.max(0,Math.min(t-n,r-l))),S=(t,n)=>n.map(r=>t<=r.top||t>=r.end?0:Math.floor(Math.min(t-r.top,Math.max(0,r.end-r.top-r.height)))),L=(t,n,r,l,u)=>{const p=(s,c)=>c>0?{start:s,by:c}:null;return{axis:p(t-n,r-l),heads:u.map(s=>p(t-n+s.top-l,s.end-s.top-s.height))}},M=()=>{const t=document.querySelector(".navbar.fixed-top");return t?Math.max(0,t.getBoundingClientRect().bottom):0},g=(t,n)=>{if(!n){t.removeAttribute("data-stick-range"),t.style.removeProperty("animation-timeline"),t.style.removeProperty("animation-range");return}t.style.setProperty("--dim-cal-stick-by",`${n.by}px`),t.style.setProperty("animation-timeline","scroll(root block)"),t.style.setProperty("animation-range",`${n.start}px ${n.start+n.by}px`),t.setAttribute("data-stick-range","")},T=()=>typeof CSS<"u"&&typeof CSS.supports=="function"&&CSS.supports("animation-timeline: scroll()"),w=(t,n,r=T())=>{let l=0,u=null,p=[],s=[],c={top:NaN,line:NaN,axis:null,heads:[]};const x=(e,o)=>{e.style.setProperty("--dim-cal-guide-stick",`${o}px`),e.toggleAttribute("data-stuck",o>0)},y=e=>{u?.toggleAttribute("data-stuck",!!c.axis&&e>c.axis.start),p.forEach((o,m)=>{const i=c.heads[m],a=s[m].end-s[m].top;o.toggleAttribute("data-stuck",!!i&&e>i.start&&e<i.start+a)})},v=e=>{n?.querySelectorAll(e?".dim-cal__trailedge":".dim-cal__trailedge:not([data-stick-range])").forEach(o=>g(o,c.axis))},b=()=>{if(u=t.querySelector('[data-stick="axis"]'),p=Array.from(t.querySelectorAll('[data-stick="section"]')),s=p.map(a=>{const d=a.parentElement,h=d?.nextElementSibling,E=d?d.offsetTop:a.offsetTop;return{top:E,height:a.offsetHeight,end:h?h.offsetTop+h.offsetHeight:E+a.offsetHeight}}),!r){f();return}if(!u)return;const e=window.scrollY,o=t.getBoundingClientRect(),m=M(),i=L(o.top+e,m,o.height,u.offsetHeight,s);c={top:o.top+e,line:m,axis:i.axis,heads:i.heads},g(u,i.axis),p.forEach((a,d)=>g(a,i.heads[d])),v(!0),y(e)},k=()=>{if(l=0,!u)return;const e=t.getBoundingClientRect(),o=M();if(r){const a=window.scrollY;Math.abs(e.top+a-c.top)>.5||Math.abs(o-c.line)>.5?b():(v(!1),y(a));return}const m=u.offsetHeight,i=H(o,e.top,e.height,m);x(u,i),n?.style.setProperty("--dim-cal-trail-stick",`${i}px`),S(o-e.top+m,s).forEach((a,d)=>x(p[d],a))},f=()=>{l||(l=requestAnimationFrame(k))};return document.addEventListener("scroll",f,{capture:!0,passive:!0}),window.addEventListener("resize",b),b(),{measure:b,stop:()=>{document.removeEventListener("scroll",f,{capture:!0}),window.removeEventListener("resize",b),l&&cancelAnimationFrame(l)}}};export{w as follow,S as pushed,L as ranges,H as stuck};
