var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The picker of the class report: whose ratings the page shows, and the way to one learner or to all of them. Over the
 * report that is every learner; on a learner's page it is that learner, whom the page names already: there the button is
 * a chevron beside the name, which a screen reader hears with it.
 *
 * It navigates and filters nothing: a learner is a page of their own (core's breakdown), so the picker stands apart from
 * the filter bar. The names come from theme_dimensions_class_report_learners when it opens and as the reader types,
 * under the group in force, and are never in the page's props. Each is a link the server wrote, with the activity and
 * the group that page has to be on.
 *
 * It closes as the bar's layers do: on Escape, which gives the focus back to its button, and on a press or a focus
 * elsewhere.
 *
 * @module     theme_dimensions/classreport/LearnerPicker
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useId, useRef, useState } from "react";
import { hold } from "../datareport/pending";
import { fill, num } from "../datareport/str";
import { getLearners } from "./repository";
const SEARCH_DELAY = 300;
const Found = /* @__PURE__ */ __name(({ labels, answer, failed, onshow }) => {
  const more = answer === null ? 0 : answer.total - answer.learners.length;
  return /* @__PURE__ */ jsxDEV(Fragment, { children: [
    /* @__PURE__ */ jsxDEV("ul", { className: "dim-comp-rview-picker-list", children: [
      /* @__PURE__ */ jsxDEV("li", { children: /* @__PURE__ */ jsxDEV(
        "a",
        {
          className: "dim-comp-rview-picker-row",
          href: onshow ? onshow.allurl : window.location.href,
          "aria-current": onshow ? void 0 : "page",
          children: labels.alllearners
        },
        void 0,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
          lineNumber: 69,
          columnNumber: 21
        }
      ) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
        lineNumber: 68,
        columnNumber: 17
      }),
      (answer?.learners ?? []).map((learner) => /* @__PURE__ */ jsxDEV("li", { children: /* @__PURE__ */ jsxDEV(
        "a",
        {
          className: "dim-comp-rview-picker-row",
          href: learner.url,
          "aria-current": learner.id === onshow?.id ? "page" : void 0,
          children: [
            /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-c", children: learner.name }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
              lineNumber: 84,
              columnNumber: 29
            }),
            " ",
            learner.identity === "" ? null : /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-sub", children: learner.identity }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
              lineNumber: 86,
              columnNumber: 33
            })
          ]
        },
        void 0,
        true,
        {
          fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
          lineNumber: 79,
          columnNumber: 25
        }
      ) }, learner.id, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
        lineNumber: 78,
        columnNumber: 21
      }))
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
      lineNumber: 67,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("div", { role: "status", className: "dim-comp-rview-picker-note", children: [
      failed ? /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-error", children: labels.pickererror }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
        lineNumber: 93,
        columnNumber: 27
      }) : null,
      !failed && answer === null ? labels.loading : null,
      !failed && answer?.total === 0 ? labels.pickernone : null,
      !failed && more > 0 ? fill(labels.pickermore, num(more)) : null
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
      lineNumber: 92,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
    lineNumber: 66,
    columnNumber: 9
  });
}, "Found");
const LearnerPicker = /* @__PURE__ */ __name(({ labels, searchmin, target, onshow }) => {
  const id = useId();
  const root = useRef(null);
  const button = useRef(null);
  const field = useRef(null);
  const [open, setOpen] = useState(false);
  const [text, setText] = useState("");
  const [answer, setAnswer] = useState(null);
  const [failed, setFailed] = useState(false);
  const trimmed = text.trim();
  const search = trimmed.length >= searchmin ? trimmed : "";
  const first = useRef(true);
  useEffect(() => {
    if (!open) {
      first.current = true;
      return void 0;
    }
    let current = true;
    const release = hold("theme_dimensions/classreport:picker");
    const timer = window.setTimeout(() => {
      getLearners(target, search).then((found) => {
        if (current) {
          setAnswer(found);
          setFailed(false);
        }
        return;
      }).catch(() => {
        if (current) {
          setAnswer(null);
          setFailed(true);
        }
      }).finally(release);
    }, first.current ? 0 : SEARCH_DELAY);
    first.current = false;
    return () => {
      current = false;
      window.clearTimeout(timer);
      release();
    };
  }, [open, search, target]);
  useEffect(() => {
    if (!open) {
      return void 0;
    }
    field.current?.focus();
    const elsewhere = /* @__PURE__ */ __name((event) => {
      if (!root.current?.contains(event.target)) {
        setOpen(false);
      }
    }, "elsewhere");
    document.addEventListener("pointerdown", elsewhere, true);
    document.addEventListener("focusin", elsewhere);
    return () => {
      document.removeEventListener("pointerdown", elsewhere, true);
      document.removeEventListener("focusin", elsewhere);
    };
  }, [open]);
  const onKeyDown = /* @__PURE__ */ __name((event) => {
    if (!open) {
      return;
    }
    if (event.key === "Escape") {
      event.preventDefault();
      event.stopPropagation();
      setOpen(false);
      button.current?.focus();
      return;
    }
    if (event.key !== "ArrowDown" && event.key !== "ArrowUp") {
      return;
    }
    const stops = [
      ...field.current ? [field.current] : [],
      ...Array.from(root.current?.querySelectorAll(".dim-comp-rview-picker-row") ?? [])
    ];
    const next = stops[stops.indexOf(document.activeElement) + (event.key === "ArrowDown" ? 1 : -1)];
    if (next) {
      event.preventDefault();
      next.focus();
    }
  }, "onKeyDown");
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: "dim-comp-rview-picker" + (open ? " dim-comp-rview-picker--open" : ""),
      ref: root,
      onKeyDown,
      "data-region": "dim-comp-rview-picker",
      children: [
        /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            ref: button,
            className: "dim-comp-rview-picker-btn",
            "aria-haspopup": "dialog",
            "aria-expanded": open,
            "aria-controls": open ? id : void 0,
            "aria-label": onshow ? fill(labels.change, onshow.name) : void 0,
            onClick: () => {
              setText("");
              setAnswer(null);
              setFailed(false);
              setOpen(!open);
            },
            children: [
              onshow ? null : labels.alllearners,
              /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-chevron", "aria-hidden": "true" }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
                lineNumber: 231,
                columnNumber: 17
              })
            ]
          },
          void 0,
          true,
          {
            fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
            lineNumber: 215,
            columnNumber: 13
          }
        ),
        open ? /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-picker-pop", id, role: "dialog", "aria-label": labels.picker, children: [
          /* @__PURE__ */ jsxDEV(
            "input",
            {
              ref: field,
              type: "search",
              className: "form-control form-control-sm",
              "aria-label": labels.search,
              placeholder: labels.search,
              autoComplete: "off",
              value: text,
              onChange: (event) => setText(event.target.value)
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
              lineNumber: 235,
              columnNumber: 21
            }
          ),
          /* @__PURE__ */ jsxDEV(Found, { labels, answer, failed, onshow }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
            lineNumber: 245,
            columnNumber: 21
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
          lineNumber: 234,
          columnNumber: 17
        }) : null
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/classreport/LearnerPicker.tsx",
      lineNumber: 209,
      columnNumber: 9
    }
  );
}, "LearnerPicker");
export {
  LearnerPicker
};
//# sourceMappingURL=LearnerPicker.dev.js.map
