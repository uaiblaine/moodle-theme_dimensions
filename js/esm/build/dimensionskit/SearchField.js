import{useEffect as F,useRef as O}from"react";import{Icon as m}from"./Icon";import{IconButton as P}from"./IconButton";import{SuggestionList as T}from"./SuggestionList";import{useSuggestions as B}from"./useSuggestions";import{Fragment as D,jsx as o,jsxs as p}from"react/jsx-runtime";/**
 * The search in place: a button that opens into a field, and the eraser that empties the field and keeps it open.
 *
 * Its owner decides when it folds, since that moves what is around it; Escape alone folds it at once from here, the
 * text staying in force, and gives the keyboard back to the button. Where the surface offers suggestions the field is
 * the combobox of the list under it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/SearchField
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const A=({assets:n,id:s,search:e,open:a,narrow:d=!1,onOpen:f,onEscape:b,onClose:g,onLeave:v,onReturn:h,onPreview:y,button:E,input:r})=>{const c=O(a),{offer:k,listed:u,active:i,typed:w,show:l,hide:C,choose:S,keys:x}=B(e,a,g);if(F(()=>{a&&!c.current&&r.current?.focus(),c.current=a},[a,r]),!a)return o(P,{assets:n,icon:"search",label:e.placeholder,onClick:f,ref:E});const L=e.suggestions?{role:"combobox ","aria-autocomplete":"list","aria-expanded":u,"aria-controls":s,"aria-activedescendant":i>=0?`${s}-${i}`:void 0}:{},R=p("span",{className:"theme-dimensions-kit-search-field",onFocus:h,onBlur:t=>{t.currentTarget.contains(t.relatedTarget)||(C(),v(t.relatedTarget))},children:[e.busy&&e.value.trim().length>=e.min?o("span",{className:"theme-dimensions-kit-spin","aria-hidden":"true"}):o(m,{assets:n,name:"search"}),o("input",{ref:r,type:"search",className:"theme-dimensions-kit-search-input","aria-label":e.placeholder,placeholder:d&&e.short?e.short:e.placeholder,autoComplete:"off",...L,value:e.value,onClick:l,onChange:t=>{l(),e.onChange(t.target.value)},onKeyDown:t=>{x(t),t.key==="Escape"&&(t.preventDefault(),b())}}),e.value!==""?o("button",{type:"button",className:"theme-dimensions-kit-eraser","aria-label":n.strings.cleartext,"data-theme-dimensions-kit-tip":n.strings.cleartext,onMouseDown:t=>t.preventDefault(),onClick:()=>{e.onChange(""),l(),r.current?.focus()},children:o(m,{assets:n,name:"eraser"})}):null]});return p(D,{children:[R,u?o(T,{assets:n,id:s,label:e.placeholder,offer:k,itemsLabel:e.suggestions?.itemsLabel,typed:w,active:i,onChoose:S,onPreview:y}):null]})};export{A as SearchField};
