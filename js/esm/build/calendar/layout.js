import{KINDS as y,kindOf as k}from"./kinds";import{KEYS as P}from"./model";/**
 * The month grid's layout, pure: the spanning bars' slots, the density of each day, the day counts.
 *
 * The rules:
 *
 * - An item that touches more than one day, and every event course, is a BAR; any other item sits in its day's
 *   content. A bar is clipped to each week row it crosses; the segments of a row are sorted by start, then longer
 *   first, then name, and each takes the lowest slot free on all its columns, so a bar keeps one slot across its
 *   row and never zigzags. Slots past the row's capacity ({@see barSlots()}) are hidden and counted per day.
 * - The density of a day comes from its row's height (measured by the grid, one ResizeObserver per grid) and from
 *   what the bars left: one item on a day with room is a CARD, a few that fit are LINES, more than fit is a SUMMARY
 *   (the lines that fit, then "+N" for the rest and the hidden bars, with a dot in its key for each of the first
 *   {@see DOTS} lines left out).
 * - The count of a day is every item touching it, bars included: the day button's label says it.
 * - On a phone the month draws a dot row per day instead ({@see dayDots()}): a dot per key with items, from the
 *   answer's per-day counts, at most {@see DOTS}, then a "+".
 *
 * @module     theme_dimensions/calendar/layout
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const x=30,b=24,g=22,M=8,D=78,S=3,O=148,d=4,L=(t,e)=>t.map(s=>{const a=e.day(s.timestart),r=e.day(s.timestart+Math.max(0,s.timeduration-1));return{item:s,first:a,last:r,bar:a!==r||s.source==="course"}}),w=t=>Math.max(1,Math.min(S,Math.floor((t-x-M-g)/b))),E=(t,e)=>t.start-e.start||e.end-e.start-(t.end-t.start)||t.placed.item.name.localeCompare(e.placed.item.name)||t.placed.item.id-e.placed.item.id,R=(t,e,s)=>{const a=t[0],r=t[t.length-1],n=[],l=t.map(()=>[]);e.forEach(o=>{if(o.last<a||o.first>r)return;if(!o.bar){const p=t.indexOf(o.first);p>=0&&l[p].push(o);return}const m=o.first<a?0:t.indexOf(o.first),i=o.last>r?t.length-1:t.indexOf(o.last);n.push({placed:o,start:m,end:i,clipstart:o.first<a,clipend:o.last>r,slot:0})}),n.sort(E);const c=[],u=t.map(()=>0),h=[];let f=0;return n.forEach(o=>{let m=0;for(;;){c[m]=c[m]||t.map(()=>!1);let i=!0;for(let p=o.start;p<=o.end;p++)i=i&&!c[m][p];if(i)break;m++}for(let i=o.start;i<=o.end;i++)c[m][i]=!0;if(m>=s){for(let i=o.start;i<=o.end;i++)u[i]++;return}f=Math.max(f,m+1),h.push({...o,slot:m})}),l.forEach(o=>o.sort((m,i)=>m.item.timestart-i.item.timestart||m.item.name.localeCompare(i.item.name)||m.item.id-i.item.id)),{bars:h,hidden:u,used:f,timed:l}},N=(t,e,s,a)=>{if(!t.length&&!e)return{density:"none",shown:[],more:0,dots:[]};const r=a-x-s*b-M,n=Math.max(1,Math.floor(r/g));if(t.length===1&&!e&&r>=D)return{density:"card",shown:t,more:0,dots:[]};if(t.length<=n&&!e)return{density:"lines",shown:t,more:0,dots:[]};const l=t.slice(0,Math.max(0,n-1)),c=t.slice(l.length);return{density:"summary",shown:l,more:c.length+e,dots:c.slice(0,d).map(u=>u.item)}},T=(t,e)=>{const s=new Map(t.map(a=>[a,0]));return e.forEach(a=>{t.forEach(r=>{r>=a.first&&r<=a.last&&s.set(r,(s.get(r)||0)+1)})}),s},A=t=>{const e=P.filter(s=>(t?.[s]||0)>0);return{keys:e.slice(0,d),more:e.length>d}},C=(t,e)=>new Map(t.map(s=>{const a=new Set(e.filter(n=>s>=n.first&&s<=n.last).map(n=>k(n.item))),r=y.filter(n=>a.has(n));return[s,{kinds:r.slice(0,d),more:r.length>d}]})),W=(t,e,s,a)=>a==="key"?new Map([...C(s,e)].map(([r,n])=>[r,{marks:n.kinds.map(l=>`dim-cal-kind--${l}`),more:n.more}])):new Map(t.days.map(r=>{const n=A(r.counts);return[r.date,{marks:n.keys.map(l=>`dim-cal-key--${l}`),more:n.more}]}));export{D as CARD_MIN,d as DOTS,x as HEADER,g as LINE,S as MAX_BARS,M as PAD,O as ROW_DEFAULT,b as SLOT,w as barSlots,N as cellPlan,T as dayCounts,A as dayDots,C as kindDots,W as phoneMarks,L as place,R as weekLayout};
