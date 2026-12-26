import{useEffect as F,useRef as T}from"react";import{Icon as m}from"./Icon";import{IconButton as w}from"./IconButton";import{SuggestionList as B}from"./SuggestionList";import{useSuggestions as D}from"./useSuggestions";import{Fragment as M,jsx as o,jsxs as p}from"react/jsx-runtime";/**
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
 */const A=({assets:n,id:r,search:e,open:a,narrow:d=!1,onOpen:f,onEscape:b,onClose:g,onLeave:h,onReturn:v,button:y,input:s})=>{const c=T(a),{offer:E,listed:u,active:l,typed:k,show:i,hide:C,choose:S,keys:x}=D(e,a,g);if(F(()=>{a&&!c.current&&s.current?.focus(),c.current=a},[a,s]),!a)return o(w,{assets:n,icon:"search",label:e.placeholder,onClick:f,ref:y});const L=e.suggestions?{role:"combobox ","aria-autocomplete":"list","aria-expanded":u,"aria-controls":r,"aria-activedescendant":l>=0?`${r}-${l}`:void 0}:{},R=p("span",{className:"theme-dimensions-kit-search-field",onFocus:v,onBlur:t=>{t.currentTarget.contains(t.relatedTarget)||(C(),h(t.relatedTarget))},children:[e.busy&&e.value.trim().length>=e.min?o("span",{className:"theme-dimensions-kit-spin","aria-hidden":"true"}):o(m,{assets:n,name:"search"}),o("input",{ref:s,type:"search",className:"theme-dimensions-kit-search-input","aria-label":e.placeholder,placeholder:d&&e.short?e.short:e.placeholder,autoComplete:"off",...L,value:e.value,onClick:i,onChange:t=>{i(),e.onChange(t.target.value)},onKeyDown:t=>{x(t),t.key==="Escape"&&(t.preventDefault(),b())}}),e.value!==""?o("button",{type:"button",className:"theme-dimensions-kit-eraser","aria-label":n.strings.cleartext,"data-theme-dimensions-kit-tip":n.strings.cleartext,onMouseDown:t=>t.preventDefault(),onClick:()=>{e.onChange(""),i(),s.current?.focus()},children:o(m,{assets:n,name:"eraser"})}):null]});return p(M,{children:[R,u?o(B,{assets:n,id:r,label:e.placeholder,offer:E,itemsLabel:e.suggestions?.itemsLabel,typed:k,active:l,onChoose:S}):null]})};export{A as SearchField};
