import{Cards as m}from"../datareport/Cards";import{Lines as p}from"../datareport/cells";import{fillObject as d,num as s}from"../datareport/str";import{Learner as c,cellHtml as C}from"./cells";import{Fragment as g,jsx as n,jsxs as l}from"react/jsx-runtime";/**
 * The class report's cards: the shared card view (datareport/Cards) with the report's cells.
 *
 * A card is the learner (their name and identity fields) with, at its end, how many of the shown competencies they
 * are proficient in (from the row's typed ratings, the rows answer's own figures), then a line per shown competency,
 * its title and its rating label, behind "More" on a narrow container.
 *
 * @module     theme_dimensions/classreport/Cards
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const f=(t,o,i,e)=>{const a=e.ratings.filter(r=>r.proficient).length;return{head:l(g,{children:[n(c,{row:e,identity:i}),e.ratings.length>0?l("div",{className:"dim-comp-rview-card-score",children:[d(t.of,{part:s(a),whole:s(e.ratings.length)})," ",n("span",{className:"dim-comp-rview-sub",children:t.proficient})]}):null]}),lines:null,fields:o.map(r=>({key:r.key,title:r.title,content:n(p,{parts:[C(e,r.key)]})}))}},L=({labels:t,columns:o,identity:i,rows:e,single:a})=>n(m,{labels:t,rows:e,single:a,renderCard:r=>f(t,o,i,r)});export{L as Cards};
