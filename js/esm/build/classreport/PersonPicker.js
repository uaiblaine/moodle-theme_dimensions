import{useMemo as l}from"react";import{LearnerPicker as u}from"./LearnerPicker";import{jsx as P}from"react/jsx-runtime";/**
 * The picker of learners on a page about one of them: the mount of the person header
 * (templates/competency_person.mustache), on the breakdown of a learner and on their competency in a course.
 *
 * The props name nobody: the learner's name is read from the heading the server drew beside the mount.
 *
 * @module     theme_dimensions/classreport/PersonPicker
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const g=({courseid:e,moduleid:r,groupid:t,competencyid:n,userid:o,nameid:m,searchmin:s,allurl:i,labels:a})=>{const c=l(()=>({courseid:e,moduleid:r,groupid:t,competencyid:n}),[e,r,t,n]),p=(document.getElementById(m)?.textContent??"").trim();return P(u,{labels:a,searchmin:s,target:c,onshow:{id:o,name:p,allurl:i}})};var f=g;export{f as default};
