import{useMemo as r}from"react";import{jsx as m}from"react/jsx-runtime";/**
 * An icon of the assets, always decorative: the control it is in has the name.
 *
 * The only place that writes HTML. It takes a key of the assets' icons and no markup, so nothing but what PHP's
 * renderer wrote there can reach it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/Icon
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const a=({assets:e,name:n,className:s=""})=>{const t=Object.hasOwn(e.icons,n)?e.icons[n]:null,o=r(()=>({__html:t??""}),[t]);return t===null?null:m("span",{className:`theme-dimensions-kit-icon ${s}`.trim(),"aria-hidden":"true",dangerouslySetInnerHTML:o})};export{a as Icon};
