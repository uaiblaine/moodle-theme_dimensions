var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * The one open layer of a bar: which it is, and what closes it.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @module     theme_dimensions/dimensionskit/useLayer
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useCallback, useEffect, useState } from "react";
const useLayer = /* @__PURE__ */ __name((id, root) => {
  const [layer, setLayer] = useState(null);
  const layerid = layer === null ? null : `${id}-${layer}`;
  const trigger = useCallback(() => layerid === null ? null : root.current?.querySelector(`[aria-controls="${CSS.escape(layerid)}"]`) ?? null, [layerid, root]);
  const closeLayer = useCallback(() => {
    trigger()?.focus();
    setLayer(null);
  }, [trigger]);
  useEffect(() => {
    if (layerid === null) {
      return void 0;
    }
    const elsewhere = /* @__PURE__ */ __name((event) => {
      const target = event.target;
      if (!document.getElementById(layerid)?.contains(target) && !trigger()?.contains(target)) {
        setLayer(null);
      }
    }, "elsewhere");
    const escape = /* @__PURE__ */ __name((event) => {
      if (event.key === "Escape" && !event.defaultPrevented) {
        event.preventDefault();
        closeLayer();
      }
    }, "escape");
    document.addEventListener("pointerdown", elsewhere, true);
    document.addEventListener("focusin", elsewhere, true);
    document.addEventListener("keydown", escape);
    return () => {
      document.removeEventListener("pointerdown", elsewhere, true);
      document.removeEventListener("focusin", elsewhere, true);
      document.removeEventListener("keydown", escape);
    };
  }, [layerid, trigger, closeLayer]);
  return { layer, setLayer, closeLayer };
}, "useLayer");
export {
  useLayer
};
//# sourceMappingURL=useLayer.dev.js.map
