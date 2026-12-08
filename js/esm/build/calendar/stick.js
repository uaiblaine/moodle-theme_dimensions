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
 */const k=(t,e,o,l)=>Math.floor(Math.max(0,Math.min(t-e,o-l))),H=(t,e)=>e.map(o=>t<=o.top||t>=o.end?0:Math.floor(Math.min(t-o.top,Math.max(0,o.end-o.top-o.height)))),L=(t,e,o,l,u)=>{const p=(s,c)=>c>0?{from:s,by:c}:null;return{axis:p(t-e,o-l),heads:u.map(s=>p(t-e+s.top-l,s.end-s.top-s.height))}},E=()=>{const t=document.querySelector(".navbar.fixed-top");return t?Math.max(0,t.getBoundingClientRect().bottom):0},g=(t,e)=>{if(!e){t.removeAttribute("data-stick-range");return}t.style.setProperty("--dim-cal-stick-from",`${e.from}px`),t.style.setProperty("--dim-cal-stick-to",`${e.from+e.by}px`),t.style.setProperty("--dim-cal-stick-by",`${e.by}px`),t.setAttribute("data-stick-range","")},S=()=>typeof CSS<"u"&&CSS.supports("animation-timeline: scroll()"),T=(t,e,o=S())=>{let l=0,u=null,p=[],s=[],c={top:NaN,line:NaN,axis:null,heads:[]};const x=(n,a)=>{n.style.setProperty("--dim-cal-guide-stick",`${a}px`),n.toggleAttribute("data-stuck",a>0)},y=n=>{u?.toggleAttribute("data-stuck",!!c.axis&&n>c.axis.from),p.forEach((a,m)=>{const i=c.heads[m],r=s[m].end-s[m].top;a.toggleAttribute("data-stuck",!!i&&n>i.from&&n<i.from+r)})},f=()=>{if(u=t.querySelector('[data-stick="axis"]'),p=Array.from(t.querySelectorAll('[data-stick="section"]')),s=p.map(r=>{const d=r.parentElement,h=d?.nextElementSibling,v=d?d.offsetTop:r.offsetTop;return{top:v,height:r.offsetHeight,end:h?h.offsetTop+h.offsetHeight:v+r.offsetHeight}}),!o){b();return}if(!u)return;const n=window.scrollY,a=t.getBoundingClientRect(),m=E(),i=L(a.top+n,m,a.height,u.offsetHeight,s);c={top:a.top+n,line:m,axis:i.axis,heads:i.heads},g(u,i.axis),e&&g(e,i.axis),p.forEach((r,d)=>g(r,i.heads[d])),y(n)},M=()=>{if(l=0,!u)return;const n=t.getBoundingClientRect(),a=E();if(o){const r=window.scrollY;Math.abs(n.top+r-c.top)>.5||Math.abs(a-c.line)>.5?f():y(r);return}const m=u.offsetHeight,i=k(a,n.top,n.height,m);x(u,i),e?.style.setProperty("--dim-cal-trail-stick",`${i}px`),H(a-n.top+m,s).forEach((r,d)=>x(p[d],r))},b=()=>{l||(l=requestAnimationFrame(M))};return document.addEventListener("scroll",b,{capture:!0,passive:!0}),window.addEventListener("resize",f),f(),{measure:f,stop:()=>{document.removeEventListener("scroll",b,{capture:!0}),window.removeEventListener("resize",f),l&&cancelAnimationFrame(l)}}};export{T as follow,H as pushed,L as ranges,k as stuck};
