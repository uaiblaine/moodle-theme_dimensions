import{num as n}from"./str";import{jsx as t}from"react/jsx-runtime";/**
 * A number that counts items: quiet beside what it counts, or loud on Filters.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/Counter
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const m=({value:e,loud:o=!1})=>e===void 0?null:o?t("span",{className:"theme-dimensions-kit-badge","aria-hidden":"true",hidden:e===0,children:n(e)}):t("small",{className:"theme-dimensions-kit-counter",children:n(e)});export{m as Counter};
