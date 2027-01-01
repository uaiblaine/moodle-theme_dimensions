var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * The class report's band: the figures of the listed learners over the shown competency columns.
 *
 * Three tiles in one line - the share of the cells (learners times shown columns) that is rated, the share that is
 * proficient, each with its count beside it, and the learners with no rating in any shown column. The learners are the
 * bar's count, and not said again. Under them one panel, "By competency", the same height whatever their number: the
 * three with the lowest share of proficient learners, and every one behind "Show all", by the area it belongs to (its
 * parent competency, or its framework), each area opening and closing on its own (progress-bar.md for the meters). No
 * tile is a link and no line a filter. A figure with no value reads "–": a share of no cell, the figures over no
 * competency column, a competency's line over no learner (which draws no meter, never "0 %").
 *
 * Every number is the server's (classreportengine::summary()), over the rows the rows call lists: the group,
 * the search and the stored filters included. Shaped after local_evidencehub's hub/Band.tsx.
 *
 * @module     theme_dimensions/classreport/Band
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId, useRef, useState } from "react";
import { fill, fillObject, num } from "../datareport/str";
const NONE = "\u2013";
const FEW = 3;
const OPEN_AREAS = 12;
const percent = /* @__PURE__ */ __name((part, whole) => whole > 0 ? Math.round(Math.min(1, Math.max(0, part / whole)) * 100) : null, "percent");
const lowest = /* @__PURE__ */ __name((competencies) => [...competencies].sort((one, other) => one.proficient - other.proficient).slice(0, FEW), "lowest");
const areas = /* @__PURE__ */ __name((summary) => {
  const found = /* @__PURE__ */ new Map();
  summary.competencies.forEach((figures) => {
    const area = found.get(figures.areakey) ?? { key: figures.areakey, title: figures.area, share: null, items: [] };
    area.items.push(figures);
    found.set(figures.areakey, area);
  });
  return [...found.values()].map((area) => ({
    ...area,
    share: percent(area.items.reduce((sum, one) => sum + one.proficient, 0), area.items.length * summary.learners)
  }));
}, "areas");
const Tile = /* @__PURE__ */ __name(({ label, value, sub, name }) => /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-tile", "data-tile": name, children: [
  /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-tile-value", children: value }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 109,
    columnNumber: 9
  }),
  /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-tile-words", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-tile-label", children: label }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 111,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-tile-sub", children: sub }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 112,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 110,
    columnNumber: 9
  })
] }, void 0, true, {
  fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
  lineNumber: 108,
  columnNumber: 5
}), "Tile");
const Meter = /* @__PURE__ */ __name(({ share }) => /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-meter-track", "aria-hidden": "true", children: /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-meter-fill", style: { width: `${share}%` } }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
  lineNumber: 125,
  columnNumber: 9
}) }, void 0, false, {
  fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
  lineNumber: 124,
  columnNumber: 5
}), "Meter");
const shareText = /* @__PURE__ */ __name((labels, share) => share === null ? NONE : fill(labels.percent, num(share)), "shareText");
const LowLine = /* @__PURE__ */ __name(({ labels, figures, learners }) => {
  const share = percent(figures.proficient, learners);
  return /* @__PURE__ */ jsxDEV("li", { className: "dim-comp-rview-low", "data-competency": figures.competencyid, children: [
    /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-hrow", children: [
      /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-hrow-label", title: figures.title, children: figures.title }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 153,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-hrow-pct", children: shareText(labels, share) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 154,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 152,
      columnNumber: 13
    }),
    share === null ? null : /* @__PURE__ */ jsxDEV(Meter, { share }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 156,
      columnNumber: 38
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 151,
    columnNumber: 9
  });
}, "LowLine");
const AreaLine = /* @__PURE__ */ __name(({ labels, figures, learners }) => /* @__PURE__ */ jsxDEV("li", { className: "dim-comp-rview-hrow", "data-competency": figures.competencyid, children: [
  /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-hrow-label", title: figures.title, children: figures.title }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 169,
    columnNumber: 9
  }),
  /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-hrow-n", children: learners === 0 ? NONE : fillObject(labels.of, { part: num(figures.proficient), whole: num(learners) }) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 170,
    columnNumber: 9
  }),
  /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-hrow-pct", children: shareText(labels, percent(figures.proficient, learners)) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 173,
    columnNumber: 9
  })
] }, void 0, true, {
  fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
  lineNumber: 168,
  columnNumber: 5
}), "AreaLine");
const AreaGroup = /* @__PURE__ */ __name(({ labels, area, learners, open, onToggle }) => {
  const id = useId();
  return /* @__PURE__ */ jsxDEV("li", { className: "dim-comp-rview-area", "data-area": area.key, children: [
    /* @__PURE__ */ jsxDEV(
      "button",
      {
        type: "button",
        className: "dim-comp-rview-area-head",
        "aria-expanded": open,
        "aria-controls": id,
        onClick: onToggle,
        children: [
          /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-chevron", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
            lineNumber: 196,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-area-title", title: area.title, children: area.title }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
            lineNumber: 197,
            columnNumber: 17
          }),
          " ",
          /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-area-n", children: num(area.items.length) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
            lineNumber: 198,
            columnNumber: 17
          }),
          " ",
          area.share === null ? null : /* @__PURE__ */ jsxDEV(Meter, { share: area.share }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
            lineNumber: 199,
            columnNumber: 47
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-hrow-pct", children: shareText(labels, area.share) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
            lineNumber: 200,
            columnNumber: 17
          })
        ]
      },
      void 0,
      true,
      {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 189,
        columnNumber: 13
      }
    ),
    /* @__PURE__ */ jsxDEV("ul", { className: "dim-comp-rview-hlist", id, hidden: !open, children: area.items.map((figures) => /* @__PURE__ */ jsxDEV(AreaLine, { labels, figures, learners }, figures.key, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 204,
      columnNumber: 21
    })) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 202,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 188,
    columnNumber: 9
  });
}, "AreaGroup");
const ByCompetency = /* @__PURE__ */ __name(({ labels, summary, activity }) => {
  const id = useId();
  const [every, setEvery] = useState(false);
  const [turned, setTurned] = useState({});
  const { competencies, learners } = summary;
  const many = competencies.length > FEW;
  const all = every && many;
  const groups = all ? areas(summary) : [];
  const isOpen = /* @__PURE__ */ __name((key) => turned[key] ?? competencies.length <= OPEN_AREAS, "isOpen");
  const allopen = groups.every((area) => isOpen(area.key));
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-panel", "data-region": "dim-comp-rview-bycompetency", children: [
    /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-panel-title", children: [
      /* @__PURE__ */ jsxDEV("h3", { className: "dim-comp-rview-panel-name", children: labels.bycompetency }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 239,
        columnNumber: 17
      }),
      many && !all ? /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-panel-note", children: labels.lowestfirst }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 240,
        columnNumber: 33
      }) : null,
      /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-panel-actions", children: [
        all && groups.length > 1 ? /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "btn btn-link btn-sm dim-comp-rview-linkbtn",
            onClick: () => setTurned(Object.fromEntries(groups.map((area) => [area.key, !allopen]))),
            children: allopen ? labels.collapseall : labels.expandall
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
            lineNumber: 243,
            columnNumber: 25
          }
        ) : null,
        many ? /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "btn btn-link btn-sm dim-comp-rview-linkbtn",
            "aria-expanded": all,
            "aria-controls": id,
            onClick: () => setEvery(!all),
            children: all ? labels.showless : fill(labels.showall, num(competencies.length))
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
            lineNumber: 252,
            columnNumber: 25
          }
        ) : null
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 241,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 238,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("div", { id, children: [
      competencies.length === 0 ? /* @__PURE__ */ jsxDEV("p", { className: "dim-comp-rview-note", children: activity ? labels.nocompetencymodule : labels.nocompetencies }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 266,
        columnNumber: 21
      }) : null,
      all ? /* @__PURE__ */ jsxDEV("ul", { className: "dim-comp-rview-areas", children: groups.map((area) => /* @__PURE__ */ jsxDEV(
        AreaGroup,
        {
          labels,
          area,
          learners,
          open: isOpen(area.key),
          onToggle: () => setTurned({ ...turned, [area.key]: !isOpen(area.key) })
        },
        area.key,
        false,
        {
          fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
          lineNumber: 271,
          columnNumber: 29
        }
      )) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 269,
        columnNumber: 21
      }) : /* @__PURE__ */ jsxDEV("ul", { className: "dim-comp-rview-lows", children: (many ? lowest(competencies) : competencies).map((figures) => /* @__PURE__ */ jsxDEV(LowLine, { labels, figures, learners }, figures.key, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 284,
        columnNumber: 29
      })) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 282,
        columnNumber: 21
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 264,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 237,
    columnNumber: 9
  });
}, "ByCompetency");
const BandSkeleton = /* @__PURE__ */ __name(() => /* @__PURE__ */ jsxDEV("div", { "aria-hidden": "true", children: [
  /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-band", children: Array.from({ length: 3 }, (_, i) => /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-tile dim-comp-rview-sk", children: /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-skb dim-comp-rview-skb--big" }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 303,
    columnNumber: 21
  }) }, i, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 302,
    columnNumber: 17
  })) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 300,
    columnNumber: 9
  }),
  /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-panel dim-comp-rview-sk", children: [
    /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-skb dim-comp-rview-skb--w40" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 308,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("span", { className: "dim-comp-rview-skb" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 309,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 307,
    columnNumber: 9
  })
] }, void 0, true, {
  fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
  lineNumber: 299,
  columnNumber: 5
}), "BandSkeleton");
const tiles = /* @__PURE__ */ __name((labels, summary) => {
  const share = /* @__PURE__ */ __name((name, label, part) => ({
    name,
    label,
    value: shareText(labels, percent(part, summary.cells)),
    sub: summary.cells === 0 ? NONE : fillObject(labels.of, { part: num(part), whole: num(summary.cells) })
  }), "share");
  return [
    share("rated", labels.ratingsgiven, summary.rated),
    share("proficient", labels.proficienttile, summary.proficient),
    {
      name: "unrated",
      label: labels.unratedtile,
      value: summary.competencies.length === 0 ? NONE : num(summary.unrated),
      sub: labels.unratedsub
    }
  ];
}, "tiles");
const Band = /* @__PURE__ */ __name((props) => {
  const { labels, summary, activity, loading, error } = props;
  const region = useRef(null);
  const onRetry = /* @__PURE__ */ __name(() => {
    region.current?.focus({ preventScroll: true });
    props.onRetry();
  }, "onRetry");
  const retry = /* @__PURE__ */ jsxDEV("p", { className: "dim-comp-rview-error", role: "alert", children: [
    labels.loaderror,
    " ",
    /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-sm btn-outline-secondary", onClick: onRetry, children: labels.retry }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 371,
      columnNumber: 13
    })
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
    lineNumber: 369,
    columnNumber: 9
  });
  let body;
  if (summary === null && error) {
    body = retry;
  } else if (summary === null) {
    body = /* @__PURE__ */ jsxDEV(Fragment, { children: [
      /* @__PURE__ */ jsxDEV(BandSkeleton, {}, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 380,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", role: "status", children: labels.loadband }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 381,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 379,
      columnNumber: 13
    });
  } else {
    body = /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-dim", children: [
      error ? retry : null,
      /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-band", children: tiles(labels, summary).map((tile) => /* @__PURE__ */ jsxDEV(Tile, { name: tile.name, label: tile.label, value: tile.value, sub: tile.sub }, tile.name, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 390,
        columnNumber: 25
      })) }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 388,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV(ByCompetency, { labels, summary, activity }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
        lineNumber: 393,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 386,
      columnNumber: 13
    });
  }
  return /* @__PURE__ */ jsxDEV(
    "section",
    {
      ref: region,
      className: "dim-comp-rview-region dim-comp-rview-bandregion",
      "aria-label": labels.bandlabel,
      "aria-busy": loading,
      "data-region": "dim-comp-rview-band",
      tabIndex: -1,
      children: [
        loading && summary !== null ? /* @__PURE__ */ jsxDEV("div", { className: "dim-comp-rview-progress" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
          lineNumber: 407,
          columnNumber: 44
        }) : null,
        body
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/classreport/Band.tsx",
      lineNumber: 399,
      columnNumber: 9
    }
  );
}, "Band");
export {
  Band,
  FEW,
  NONE,
  areas,
  lowest,
  percent,
  tiles
};
//# sourceMappingURL=Band.dev.js.map
