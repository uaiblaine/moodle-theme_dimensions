var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The event popover: one item's facts and actions, anchored to the bar or line that opened it, a bottom sheet on a
 * phone.
 *
 * One at a time. role="dialog" labelled by the item's name, not modal: the focus moves to its heading on open;
 * Escape, the close button or a press outside close it and give the focus back to the item; Tab past its last
 * control closes it and gives the focus back to the item too, from which the next Tab moves on.
 *
 * - The time is the viewer's timezone's (the zone reader, as the grid places items), "all day" for a whole day, the
 *   span for a multi-day item. The place is the item's location, or an event course's venue and city.
 * - The overlap warning is text naming the other timed items the item intersects (calendar/overlap.ts), never
 *   colour alone. On the Guide of a holder, the schedule conflicts follow it as a list (`clashes`, guide.ts
 *   clashesOf()): each clashing session with the room or the host it shares, plain text.
 * - The description is read lazily, for core's events alone, through the `describe` it is handed: the logged-in page
 *   hands core's own formatted description, the one feeder of the trusted sink below. The latest popover wins: a
 *   ticket is taken per opening and checked when the answer comes, so an answer for an item no longer shown, or
 *   for a popover already closed, is dropped; a Pending token (theme_dimensions/calendar:description) spans it.
 *   The visitor's page hands no `describe` and a `plain` text instead, drawn as text.
 * - The actions: the primary is model.ts primaryOf()'s; "Open" stays beside it when the primary is something else
 *   and the item has a page of its own; the course's page comes third. An item with no page of its own (a personal
 *   event, a site event) has neither: the popover never leads to the site's home.
 * - A room of the Guide (guide.ts isRoom()) shows its access data through the `room` it is handed (the logged-in page's
 *   room.ts roomOf(), already asked on intent): a skeleton at once, then the service's provider, opening, closing and
 *   the course's contacts, and "Open" becomes "Join the room" on the room's own page. The latest opening wins, as the
 *   description's, under the Pending token theme_dimensions/calendar:guideroom; a refusal draws nothing. Every value
 *   is drawn as text. The visitor's page hands no `room`.
 * - On the Guide, `live` is the line the live status says of the item (live.ts liveLine()), drawn as text when not empty.
 * - An event course (source `course`) opens with its cover: the course's image, an <img> with an empty alt (never a
 *   url in a style), else its category's branding pair (look.ts coverStyle()), else its key's colours, and a date tile
 *   (the month's abbreviation and the day), hidden from the screen reader, which reads the date in the facts.
 *
 * The position is measured when the popover opens, never on the page's mount: the opener's box and the popover's
 * own, and the fixed navbar's bottom, read once in a layout effect, and {@see anchor()} keeps it inside the viewport
 * below the navbar.
 *
 * @module     theme_dimensions/calendar/EventPopover
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useLayoutEffect, useRef, useState } from "react";
import Pending from "@moodle/lms/core/pending";
import { say } from "../daterange/calendar";
import { pressThrough } from "../filterline/press";
import { keyLabel } from "./EventTypes";
import { isRoom } from "./guide";
import { colourStyle, coverStyle, keyClass, placeOf, whenOf } from "./look";
import { itemHref, opens, primaryOf, safeHref } from "./model";
import { isAllDay } from "./overlap";
import { fill } from "./strings";
const TITLE = "dim-cal-pop-title";
const GAP = 8;
const DAY = { weekday: "long", day: "numeric", month: "long" };
const SPAN_DAY = { day: "numeric", month: "long" };
const TILE_MONTH = { month: "short" };
const Clashes = /* @__PURE__ */ __name(({ lines, strings }) => lines && lines.length ? /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__clashes", "data-region": "dim-cal-clashes", children: [
  /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__clasheshead", children: [
    /* @__PURE__ */ jsxDEV("i", { className: "fa fa-clone", "aria-hidden": "true" }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 103,
      columnNumber: 13
    }),
    strings.calendar_guideclashes
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
    lineNumber: 102,
    columnNumber: 9
  }),
  /* @__PURE__ */ jsxDEV("ul", { className: "dim-cal__clasheslist", children: lines.map((line, at) => /* @__PURE__ */ jsxDEV("li", { children: line }, at, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
    lineNumber: 107,
    columnNumber: 38
  })) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
    lineNumber: 106,
    columnNumber: 9
  })
] }, void 0, true, {
  fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
  lineNumber: 101,
  columnNumber: 5
}) : null, "Clashes");
const anchor = /* @__PURE__ */ __name((opener, size, viewport, reserved = 0) => {
  const least = reserved + GAP;
  const most = viewport.height - GAP;
  const below = opener.bottom + GAP;
  const above = opener.top - GAP - size.height;
  let top = below;
  if (below + size.height > most) {
    top = above >= least || opener.top - GAP - least > most - below ? above : below;
  }
  const height = Math.min(size.height, most - least);
  top = Math.max(least, Math.min(top, most - height));
  const left = Math.max(GAP, Math.min(opener.left, viewport.width - GAP - size.width));
  return size.height > height ? { top, left, maxHeight: height } : { top, left };
}, "anchor");
const navbarBottom = /* @__PURE__ */ __name(() => {
  const bar = document.querySelector(".navbar.fixed-top");
  return bar ? Math.max(0, bar.getBoundingClientRect().bottom) : 0;
}, "navbarBottom");
const whenText = /* @__PURE__ */ __name((entry, look) => {
  if (entry.first !== entry.last) {
    return fill(look.strings.calendar_span, {
      from: say(entry.first, SPAN_DAY, look.language),
      to: say(entry.last, SPAN_DAY, look.language)
    });
  }
  const day = say(entry.first, DAY, look.language);
  return `${day} \xB7 ${isAllDay(entry.item, look.zone) ? look.strings.calendar_allday : whenOf(entry.item, look)}`;
}, "whenText");
const primaryLabel = /* @__PURE__ */ __name((primary, look) => {
  switch (primary.kind) {
    case "action":
      return primary.name;
    case "join":
      switch (primary.join) {
        case "free":
          return look.strings.calendar_join_free;
        case "key":
          return look.strings.calendar_join_key;
        default:
          return look.strings.calendar_join_open;
      }
    default:
      return look.strings.calendar_open;
  }
}, "primaryLabel");
const cover = /* @__PURE__ */ __name((entry, look) => {
  const course = entry.item.source === "course" ? look.courses.get(entry.item.courseid) : void 0;
  if (!course) {
    return null;
  }
  const image = safeHref(course.image, "");
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      className: `dim-cal__popcover ${keyClass(entry.item)}`,
      style: coverStyle(course, look),
      "data-region": "dim-cal-popcover",
      children: [
        image !== "" ? /* @__PURE__ */ jsxDEV("img", { className: "dim-cal__popcoverimg", src: image, alt: "" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 235,
          columnNumber: 29
        }) : null,
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__poptile", "aria-hidden": "true", children: [
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__poptilemonth", children: say(entry.first, TILE_MONTH, look.language) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 237,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__poptileday", children: Number(entry.first.slice(8, 10)) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 238,
            columnNumber: 17
          })
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 236,
          columnNumber: 13
        })
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 230,
      columnNumber: 9
    }
  );
}, "cover");
const factsOf = /* @__PURE__ */ __name((item, look, modalities) => {
  const course = look.courses.get(item.courseid) || null;
  const eventcourse = course !== null && item.source === "course";
  return {
    // The course has a row of its own below, so the place never falls back to its name.
    place: placeOf(item, look, false),
    modality: eventcourse ? modalities.find((option) => option.value === course.modality)?.label || "" : "",
    course,
    participants: eventcourse ? course.participants : null
  };
}, "factsOf");
const MODEL_COURSE = 1;
const MODEL_EVENT = 2;
const coursePageLabel = /* @__PURE__ */ __name((course, models, strings) => {
  if (course.model === MODEL_EVENT) {
    return strings.calendar_eventpage;
  }
  const option = course.model !== MODEL_COURSE ? models.find((one) => one.value === course.model) : void 0;
  return option ? fill(strings.calendar_modelpage, option.label) : strings.calendar_coursepage;
}, "coursePageLabel");
const roomTime = /* @__PURE__ */ __name((timestamp, look) => `${say(look.zone.day(timestamp), SPAN_DAY, look.language)} \xB7 ${look.zone.time(timestamp)}`, "roomTime");
const asksRoom = /* @__PURE__ */ __name((room, item) => Boolean(room) && isRoom(item), "asksRoom");
const RoomFacts = /* @__PURE__ */ __name(({ room, look }) => {
  if (room === null) {
    return null;
  }
  const strings = look.strings;
  if (room === void 0) {
    return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__poproom", "data-region": "dim-cal-poproom", "aria-busy": "true", children: [
      /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__popsk", "aria-hidden": "true", children: [
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__popskblock" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 332,
          columnNumber: 21
        }),
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__popskblock dim-cal__popskblock--short" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 333,
          columnNumber: 21
        }),
        /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__popskblock" }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 334,
          columnNumber: 21
        })
      ] }, void 0, true, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
        lineNumber: 331,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("span", { className: "visually-hidden", role: "status", children: strings.calendar_guideroomloading }, void 0, false, {
        fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
        lineNumber: 336,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 330,
      columnNumber: 13
    });
  }
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__poproom", "data-region": "dim-cal-poproom", children: /* @__PURE__ */ jsxDEV("dl", { className: "dim-cal__popfacts", children: [
    /* @__PURE__ */ jsxDEV("dt", { children: strings.calendar_guideroomprovider }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 343,
      columnNumber: 17
    }),
    /* @__PURE__ */ jsxDEV("dd", { children: room.provider }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 344,
      columnNumber: 17
    }),
    room.openingtime > 0 ? /* @__PURE__ */ jsxDEV("dt", { children: strings.calendar_guideroomopens }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 345,
      columnNumber: 41
    }) : null,
    room.openingtime > 0 ? /* @__PURE__ */ jsxDEV("dd", { children: roomTime(room.openingtime, look) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 346,
      columnNumber: 41
    }) : null,
    room.closingtime > 0 ? /* @__PURE__ */ jsxDEV("dt", { children: strings.calendar_guideroomcloses }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 347,
      columnNumber: 41
    }) : null,
    room.closingtime > 0 ? /* @__PURE__ */ jsxDEV("dd", { children: roomTime(room.closingtime, look) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 348,
      columnNumber: 41
    }) : null,
    room.contacts.length ? /* @__PURE__ */ jsxDEV("dt", { children: strings.calendar_guideroomcontacts }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 349,
      columnNumber: 41
    }) : null,
    room.contacts.length ? /* @__PURE__ */ jsxDEV("dd", { children: /* @__PURE__ */ jsxDEV("ul", { className: "dim-cal__poproomcontacts", children: room.contacts.map((contact, index) => /* @__PURE__ */ jsxDEV("li", { children: [
      contact.fullname,
      contact.rolename !== "" ? ` \xB7 ${contact.rolename}` : ""
    ] }, index, true, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 354,
      columnNumber: 33
    })) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 352,
      columnNumber: 25
    }) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 351,
      columnNumber: 21
    }) : null
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
    lineNumber: 342,
    columnNumber: 13
  }) }, void 0, false, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
    lineNumber: 341,
    columnNumber: 9
  });
}, "RoomFacts");
const PopActions = /* @__PURE__ */ __name(({ item, course, look, models, room = null, actions }) => {
  const primary = primaryOf(item, look.courses, look.home);
  const join = room ? safeHref(room.url, "") : "";
  const open = opens(item, look.courses) ? itemHref(item, look.courses, look.home) : "";
  const coursepage = course && course.url !== course.landingurl ? safeHref(course.url, "") : "";
  const joined = primary.kind === "open" && join !== "";
  return /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__popactions", children: [
    joined ? /* @__PURE__ */ jsxDEV("a", { className: "btn btn-primary", href: join, "data-action": "dim-cal-joinroom", children: look.strings.calendar_guideroomjoin }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 387,
      columnNumber: 17
    }) : null,
    primary.kind !== "none" && !joined ? /* @__PURE__ */ jsxDEV("a", { className: "btn btn-primary", href: primary.url, "data-action": `dim-cal-${primary.kind}`, children: primaryLabel(primary, look) }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 392,
      columnNumber: 17
    }) : null,
    primary.kind !== "open" && open !== "" ? /* @__PURE__ */ jsxDEV("a", { className: "btn btn-secondary", href: open, "data-action": "dim-cal-open", children: look.strings.calendar_open }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 397,
      columnNumber: 17
    }) : null,
    coursepage !== "" ? /* @__PURE__ */ jsxDEV("a", { className: "btn btn-outline-secondary dim-cal__coursebtn", href: coursepage, "data-action": "dim-cal-course", children: course ? coursePageLabel(course, models, look.strings) : look.strings.calendar_coursepage }, void 0, false, {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 400,
      columnNumber: 17
    }) : null,
    actions
  ] }, void 0, true, {
    fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
    lineNumber: 385,
    columnNumber: 9
  });
}, "PopActions");
const EventPopover = /* @__PURE__ */ __name((props) => {
  const { look, entry, overlaps, opener, sheet, modalities, models, describe, room, live, plain, actions, onClose } = props;
  const { item } = entry;
  const dialog = useRef(null);
  const heading = useRef(null);
  const ticket = useRef(0);
  const roomticket = useRef(0);
  const [access, setAccess] = useState(null);
  const asks = asksRoom(room, item);
  const focused = useRef("");
  const [text, setText] = useState(null);
  const [at, setAt] = useState(null);
  useEffect(() => {
    const turn = ++ticket.current;
    if (item.source !== "core" || describe === null) {
      setText("");
      return void 0;
    }
    setText(null);
    const pending = new Pending("theme_dimensions/calendar:description");
    describe(item.id).then(async (html) => {
      await pressThrough();
      if (turn === ticket.current) {
        setText(html);
      }
      return html;
    }).finally(() => pending.resolve());
    return () => {
      ticket.current++;
    };
  }, [item.source, item.id, describe]);
  useEffect(() => {
    const turn = ++roomticket.current;
    if (!asks || !room) {
      setAccess(null);
      return void 0;
    }
    setAccess(void 0);
    const pending = new Pending("theme_dimensions/calendar:guideroom");
    room(item).then(async (answer) => {
      await pressThrough();
      if (turn === roomticket.current) {
        setAccess(answer);
      }
      return answer;
    }).catch(() => {
      if (turn === roomticket.current) {
        setAccess(null);
      }
    }).finally(() => pending.resolve());
    return () => {
      roomticket.current++;
    };
  }, [item, asks, room]);
  useLayoutEffect(() => {
    if (sheet || !dialog.current) {
      setAt(null);
      return;
    }
    const box = opener.getBoundingClientRect();
    const own = dialog.current.getBoundingClientRect();
    setAt(anchor(
      box,
      { width: own.width, height: own.height },
      { width: window.innerWidth, height: window.innerHeight },
      navbarBottom()
    ));
  }, [item.source, item.id, opener, sheet]);
  useLayoutEffect(() => {
    const key = `${item.source}-${item.id}`;
    if ((sheet || at !== null) && focused.current !== key) {
      focused.current = key;
      heading.current?.focus();
    }
  }, [sheet, at, item.source, item.id]);
  useEffect(() => {
    const outside = /* @__PURE__ */ __name((event) => {
      const target = event.target;
      const over = target instanceof Element && target.closest('[role="dialog"]') !== null;
      if (target && !over && !dialog.current?.contains(target) && !opener.contains(target)) {
        onClose(true);
      }
    }, "outside");
    document.addEventListener("mousedown", outside);
    return () => document.removeEventListener("mousedown", outside);
  }, [opener, onClose]);
  const onKeyDown = /* @__PURE__ */ __name((event) => {
    if (event.key === "Escape") {
      event.preventDefault();
      event.stopPropagation();
      onClose(true);
      return;
    }
    if (event.key === "Tab" && !event.shiftKey) {
      const controls = Array.from(dialog.current?.querySelectorAll("a[href], button") || []);
      if (controls.length && event.target === controls[controls.length - 1]) {
        event.preventDefault();
        onClose(true);
      }
    }
  }, "onKeyDown");
  const { place, modality, course, participants } = factsOf(item, look, modalities);
  const style = { ...colourStyle(item, look) };
  if (at) {
    style.top = `${at.top}px`;
    style.left = `${at.left}px`;
    if (at.maxHeight !== void 0) {
      style.maxHeight = `${at.maxHeight}px`;
      style.overflowY = "auto";
    }
  }
  return /* @__PURE__ */ jsxDEV(
    "div",
    {
      ref: dialog,
      className: `dim-cal__pop${sheet ? " dim-cal__pop--sheet" : ""}${!sheet && !at ? " dim-cal__pop--measuring" : ""}`,
      role: "dialog",
      "aria-labelledby": TITLE,
      "data-region": "dim-cal-popover",
      "data-source": item.source,
      "data-id": item.id,
      style,
      onKeyDown,
      children: [
        cover(entry, look),
        /* @__PURE__ */ jsxDEV("div", { className: "dim-cal__pophead", children: [
          /* @__PURE__ */ jsxDEV("span", { className: `dim-cal__kind ${keyClass(item)}`, children: [
            /* @__PURE__ */ jsxDEV("span", { className: "dim-cal__swatch", "aria-hidden": "true" }, void 0, false, {
              fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
              lineNumber: 576,
              columnNumber: 21
            }),
            keyLabel(look.strings, item.key)
          ] }, void 0, true, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 575,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV(
            "button",
            {
              type: "button",
              className: "btn btn-icon dim-cal__close",
              "aria-label": look.strings.calendar_close,
              "data-action": "dim-cal-pop-close",
              onClick: () => onClose(true),
              children: /* @__PURE__ */ jsxDEV("i", { className: "fa fa-xmark", "aria-hidden": "true" }, void 0, false, {
                fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
                lineNumber: 586,
                columnNumber: 21
              })
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
              lineNumber: 579,
              columnNumber: 17
            }
          )
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 574,
          columnNumber: 13
        }),
        /* @__PURE__ */ jsxDEV("h2", { ref: heading, className: "dim-cal__poptitle", id: TITLE, tabIndex: -1, children: item.name }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 589,
          columnNumber: 13
        }),
        /* @__PURE__ */ jsxDEV("dl", { className: "dim-cal__popfacts", children: [
          /* @__PURE__ */ jsxDEV("dt", { children: look.strings.calendar_when }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 591,
            columnNumber: 17
          }),
          /* @__PURE__ */ jsxDEV("dd", { children: whenText(entry, look) }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 592,
            columnNumber: 17
          }),
          place !== "" ? /* @__PURE__ */ jsxDEV("dt", { children: look.strings.calendar_place }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 593,
            columnNumber: 33
          }) : null,
          place !== "" ? /* @__PURE__ */ jsxDEV("dd", { children: place }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 594,
            columnNumber: 33
          }) : null,
          modality !== "" ? /* @__PURE__ */ jsxDEV("dt", { children: look.strings.calendar_modality }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 595,
            columnNumber: 36
          }) : null,
          modality !== "" ? /* @__PURE__ */ jsxDEV("dd", { children: modality }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 596,
            columnNumber: 36
          }) : null,
          course ? /* @__PURE__ */ jsxDEV("dt", { children: look.strings.calendar_course }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 597,
            columnNumber: 27
          }) : null,
          course ? /* @__PURE__ */ jsxDEV("dd", { children: course.fullname }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 598,
            columnNumber: 27
          }) : null
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 590,
          columnNumber: 13
        }),
        participants !== null ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__popnote", children: participants === 1 ? look.strings.calendar_participants_one : fill(look.strings.calendar_participants_many, participants) }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 601,
          columnNumber: 17
        }) : null,
        overlaps.length ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__overlapwarn", "data-region": "dim-cal-overlap", children: [
          /* @__PURE__ */ jsxDEV("i", { className: "fa fa-triangle-exclamation", "aria-hidden": "true" }, void 0, false, {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 608,
            columnNumber: 21
          }),
          fill(look.strings.calendar_overlaps, overlaps.map((other) => other.item.name).join(", "))
        ] }, void 0, true, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 607,
          columnNumber: 17
        }) : null,
        /* @__PURE__ */ jsxDEV(Clashes, { lines: props.clashes, strings: look.strings }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 612,
          columnNumber: 13
        }),
        live ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__poplive", "data-region": "dim-cal-poplive", children: live }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 613,
          columnNumber: 21
        }) : null,
        asks ? /* @__PURE__ */ jsxDEV(RoomFacts, { room: access, look }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 614,
          columnNumber: 21
        }) : null,
        text === null ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__poploading", children: look.strings.calendar_descriptionloading }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 615,
          columnNumber: 30
        }) : null,
        plain !== "" ? /* @__PURE__ */ jsxDEV("p", { className: "dim-cal__popdesc dim-cal__popdesc--text", "data-region": "dim-cal-description", children: plain }, void 0, false, {
          fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
          lineNumber: 617,
          columnNumber: 17
        }) : null,
        text ? (
          // Core's own formatted HTML: core's event service's description, which core's event exporter ran
          // through format_text() for this viewer, handed in as describe by the logged-in page alone; nothing
          // else may reach it. The calendar's one trusted sink of event content (the Trilhas view's fold icons
          // are the server's pix icons).
          /* @__PURE__ */ jsxDEV(
            "div",
            {
              className: "dim-cal__popdesc",
              "data-region": "dim-cal-description",
              dangerouslySetInnerHTML: { __html: text }
            },
            void 0,
            false,
            {
              fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
              lineNumber: 624,
              columnNumber: 17
            }
          )
        ) : null,
        /* @__PURE__ */ jsxDEV(
          PopActions,
          {
            item,
            course,
            look,
            models,
            room: access,
            actions
          },
          void 0,
          false,
          {
            fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
            lineNumber: 630,
            columnNumber: 13
          }
        )
      ]
    },
    void 0,
    true,
    {
      fileName: "public/theme/dimensions/js/esm/src/calendar/EventPopover.tsx",
      lineNumber: 562,
      columnNumber: 9
    }
  );
}, "EventPopover");
var EventPopover_default = EventPopover;
export {
  MODEL_COURSE,
  MODEL_EVENT,
  TITLE,
  anchor,
  coursePageLabel,
  EventPopover_default as default,
  factsOf,
  primaryLabel,
  whenText
};
//# sourceMappingURL=EventPopover.dev.js.map
