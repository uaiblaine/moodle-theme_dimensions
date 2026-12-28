<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Theme Dimensions - Enrolment landing page renderable
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use local_unlistedcourses\access;
use local_unlistedcourses\category_access;
use theme_dimensions\local\landing\guestaccess;
use theme_dimensions\local\landing\links;
use theme_dimensions\local\landing\method;
use theme_dimensions\local\landing\offer;
use theme_dimensions\local\landing\pricenotes;
use theme_dimensions\local\landing\publicfiles;
use theme_dimensions\local\landing\redirector;
use theme_dimensions\local\hook\course\after_form_validation;
use theme_dimensions\local\landing\resolution;
use theme_dimensions\local\calendar\page;
use theme_dimensions\local\calendar\trails;
use theme_dimensions\local\category\cards;
use theme_dimensions\local\landingfields;
use theme_dimensions\local\plaintext;
use theme_dimensions\local\programlock;
use theme_dimensions\local\related\band;
use theme_dimensions\local\related\shortcode;
use theme_dimensions\local\styleurl;
use theme_dimensions\local\trail\display;
use theme_dimensions\local\trail\progress;
use theme_dimensions\local\trail\trail;

/**
 * Builds the template context of the enrolment landing page.
 *
 * All escaping decisions live here: names and plain-text values arrive in the
 * plain spelling (the template's double stashes escape for themselves), while
 * the summary, the textarea sections and the fallback widgets are final HTML
 * for triple stashes.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class landing_page implements course_page {
    /** @var string Component name for get_string calls. */
    private const COMPONENT = 'theme_dimensions';

    /** @var int The most ways in drawn as one choice: the cells a segmented control holds, and the stylesheet's rules. */
    private const CHOICES_MAX = 4;

    /** @var int The most choices drawn side by side; more are stacked. */
    private const CHOICES_SIDE_BY_SIDE = 3;

    /** @var int The longest name, in characters, a side-by-side cell holds on one line at the card's width. */
    private const CHOICE_SHORT_LABEL = 14;

    /** @var string[] The textarea fields drawn as the page's content sections, in their order. */
    private const SECTION_SHORTNAMES = [
        landingfields::SHORTNAME_AUDIENCE,
        landingfields::SHORTNAME_PROGRAMME,
        landingfields::SHORTNAME_CERTIFICATION,
    ];

    /** @var \stdClass|null The exported context, once computed: the full width banner and the page read the same one. */
    private ?\stdClass $exported = null;

    /**
     * Constructor.
     *
     * @param \stdClass $course The course record.
     * @param \stdClass $values The course's landing page field values ({@see landingfields::values()}).
     * @param resolution $resolution The resolved enrolment state.
     * @param array $fallbackhtml Map of instance id => HTML for TYPE_FALLBACK methods whose
     *   enrol_page_hook() returned a widget (collected by the page before output started).
     * @param bool $ispublic Whether the course is public - served to visitors who are not logged in -
     *   in which case the summary is cleaned for everybody.
     * @param bool $fullwidth Whether the banner is drawn full width in the page header ({@see landing_hero}),
     *   in which case the page leaves its own out.
     * @param int|string $timezone The timezone the enrolment area says its dates in, 99 for the viewer's.
     */
    public function __construct(
        /** @var \stdClass The course record. */
        private readonly \stdClass $course,
        /** @var \stdClass The course's landing page field values. */
        private readonly \stdClass $values,
        /** @var resolution The resolved enrolment state. */
        private readonly resolution $resolution,
        /** @var array Map of instance id => fallback widget HTML. */
        private readonly array $fallbackhtml = [],
        /** @var bool Whether the course is public: served to visitors who are not logged in. */
        private readonly bool $ispublic = false,
        /** @var bool Whether the banner is drawn full width in the page header. */
        private readonly bool $fullwidth = false,
        /** @var int|string The timezone the enrolment area says its dates in, 99 for the viewer's. */
        private readonly int|string $timezone = 99,
    ) {
    }

    /**
     * The template rendering this renderable.
     *
     * @param \core\output\renderer_base $renderer The renderer.
     * @return string The template name.
     */
    public function get_template_name(\core\output\renderer_base $renderer): string {
        return 'theme_dimensions/landing_page';
    }

    /**
     * Export the page context, once: a full width banner asks for it while the header is drawn, the page after.
     *
     * @param \core\output\renderer_base $output The renderer.
     * @return \stdClass The template context.
     */
    public function export_for_template(\core\output\renderer_base $output): \stdClass {
        if ($this->exported === null) {
            $this->exported = $this->export($output);
        }
        return $this->exported;
    }

    /**
     * Compute the page context.
     *
     * @param \core\output\renderer_base $output The renderer.
     * @return \stdClass The template context.
     */
    private function export(\core\output\renderer_base $output): \stdClass {
        $context = \core\context\course::instance($this->course->id);

        // A trail's page reads its trail once: its part of the page, and the courses the related band leaves out.
        $trailof = $this->values->model === landingfields::MODEL_TRAIL ? trail::of($this->course) : null;
        $trail = $this->trail_part($context, $trailof);
        $chips = $this->chips();
        $facts = $this->facts();
        if ($trail !== null) {
            array_unshift($chips, get_string('landing_trail_kind', self::COMPONENT), $trail['countlabel']);
            $facts[] = $this->fact(get_string('landing_trail_factcourses', self::COMPONENT), (string) $trail['count']);
            if ($trail['periodshort'] !== null) {
                $facts[] = $this->fact(get_string('landing_trail_factperiod', self::COMPONENT), $trail['periodshort']);
            }
        }
        $sections = $this->sections();
        $summaryhtml = $this->summary_html($context);
        // After the summary and the sections, whose [relatedcourses] instances it draws.
        $related = $this->related($trailof, $output);
        $enrolment = $this->enrolment($trail);

        $badges = $this->badges();
        $haslivechip = $this->values->liveclasses;
        return (object) ([
            // The banner is the page header's: the page draws none of its own.
            'herofullwidth' => $this->fullwidth,
            'fullname' => $this->plain($this->course->fullname, $context),
            'categoryname' => $this->category_name(),
            'heroimageurl' => $this->hero_image_url(),
            'badges' => $badges,
            'hasbadges' => !empty($badges),
            'video' => $this->video($context, $enrolment->isheld),
            'summaryhtml' => $summaryhtml,
            'chips' => $chips,
            // The list is drawn for either half: the text chips, or the live-classes chip after them.
            'haschips' => !empty($chips) || $haslivechip,
            'haslivechip' => $haslivechip,
            'herodate' => $this->hero_date(),
            'heroticket' => $this->hero_ticket(),
            // A trail's hero says its courses; the course scenarios' blocks would stack under it.
            'herocomp' => $trail === null ? $this->hero_comp() : null,
            'heroplace' => $trail === null ? $this->hero_place() : null,
            'facts' => $facts,
            'hasfacts' => !empty($facts),
            'sections' => $sections,
            'hassections' => !empty($sections),
            'related' => $related['band'],
            'relatednotice' => $related['notice'],
        ] + (array) $enrolment);
    }

    /**
     * The enrolment area of the card and the phone's bar: the keys of theme_dimensions/landing_enrol and landing_bar.
     *
     * The page of a selection, which is another renderable ({@see contest_page}), draws the same area.
     *
     * @param array|null $trail The trail's part of the page ({@see trail_part()}), null for a page that has none.
     * @return \stdClass
     */
    public function enrolment(?array $trail = null): \stdClass {
        $context = \core\context\course::instance($this->course->id);
        $methods = $this->method_contexts();

        $state = $this->resolution->state;
        if ($state === resolution::STATE_OPEN && !$methods) {
            // Every method was a fallback whose hook rendered nothing: closed after all.
            $state = resolution::STATE_CLOSED;
        }

        /* A held event enrols nobody, whatever an instance's window says: the seal
           replaces the whole enrolment area. Enrolled participants keep their way
           into the course (that is where the materials live), with the seal beside it. */
        $isheld = $this->event_held();
        if ($isheld && $state !== resolution::STATE_ENROLLED) {
            $state = null;
            $methods = [];
        }
        /* The note that goes with the viewer's own row, above the methods: a waiting list under the pending
           state, a suspension or an end under whatever is open or closed, and the prerequisite of a conditional
           enrolment where nothing is open. A held event drops them with everything else. */
        $relationship = $state === null ? access::RELATIONSHIP_NONE : $this->resolution->relationship;
        $iswaitlisted = $state === resolution::STATE_PENDING && $relationship === access::RELATIONSHIP_WAITLISTED;
        /* A suspension that is a program holding the course back: the program, not a suspension, is what the reader is
           told. The resolver sets unlocksat on such a suspension alone. Read through $relationship, which a held event
           has already reset, never through the resolution: a held event offers no way in, the program's included. */
        $programlocked = $relationship === access::RELATIONSHIP_SUSPENDED && $this->resolution->unlocksat !== null;
        $prerequisite = $state === resolution::STATE_CLOSED ? $this->prerequisite() : null;

        /* The tracks of a hybrid event: two or more ways to enrol in one event are its two ways to take
           part, each headed by its instance's own name. Read off the methods as they will be drawn, after a
           held event or an empty fallback has emptied them. */
        $istracks = $state === resolution::STATE_OPEN && $this->is_event() && $this->is_hybrid() && count($methods) >= 2;
        if ($istracks) {
            $methods = $this->name_tracks($methods);
        }
        // Anywhere else, several applications or paid ways in are one choice; a hybrid event's tracks already name each.
        $choicenames = false;
        if ($state === resolution::STATE_OPEN && !$istracks) {
            [$methods, $choicenames] = $this->choose_ways($methods, $context);
        }

        $exported = (object) [
            'courseid' => $this->course->id,
            'trail' => $trail,
            // A learner's way on along the trail: its next step's activity, which forwards to that course.
            'trailcontinue' => $trail['continue'] ?? null,
            'trailcalendarurl' => $trail['calendarurl'] ?? null,
            'isheld' => $isheld,
            'isheldonly' => $isheld && $state !== resolution::STATE_ENROLLED,
            'heldon' => $isheld ? userdate((int) $this->course->enddate, $this->format_date()) : null,
            'isvisitor' => $state === resolution::STATE_VISITOR,
            /* The login leads a visitor's card only where a login could take them somewhere;
               otherwise guest access is the way in, or nothing is. */
            'showlogin' => $state === resolution::STATE_VISITOR && $this->resolution->loginwayin,
            'isguestaccess' => $state === resolution::STATE_VISITOR && !$this->resolution->loginwayin && !empty($methods),
            'isenrolled' => $state === resolution::STATE_ENROLLED,
            'ispending' => $state === resolution::STATE_PENDING && !$iswaitlisted,
            'iswaitlisted' => $iswaitlisted,
            'issuspended' => $relationship === access::RELATIONSHIP_SUSPENDED && !$programlocked,
            'isprogramlocked' => $programlocked,
            'programnote' => $programlocked ? $this->program_note((int) $this->resolution->unlocksat) : null,
            'programurl' => $programlocked ? programlock::url((int) $this->course->id)->out(false) : null,
            'isexpired' => $relationship === access::RELATIONSHIP_EXPIRED,
            'expiredon' => $relationship === access::RELATIONSHIP_EXPIRED ? $this->scheduled_date($this->resolution->endsat) : null,
            'isconditional' => $prerequisite !== null,
            'prerequisite' => $prerequisite,
            'isscheduled' => $state === resolution::STATE_SCHEDULED,
            'scheduledfrom' => $this->scheduled_date($this->resolution->startsat),
            'scheduleduntil' => $this->scheduled_date($this->resolution->endsat),
            'isopen' => $state === resolution::STATE_OPEN,
            'tracksheading' => $istracks ? get_string('landing_tracksheading', self::COMPONENT) : null,
            'choicenames' => $choicenames,
            'isclosed' => $state === resolution::STATE_CLOSED,
            // The closed sentence sends the reader to a focal point; a conditional enrolment says what to do instead.
            'showclosed' => $state === resolution::STATE_CLOSED && $prerequisite === null && !$programlocked,
            'loginurl' => get_login_url(),
            'courseurl' => (new \moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false),
            'appliedon' => $this->applied_on(),
            'methods' => $methods,
            'hasmethods' => !empty($methods),
            'offers' => $state === resolution::STATE_VISITOR ? $this->visitor_offers() : [],
            // What an account would pay, told to a visitor beside the login and never armed (owner, Q2 of docs/paid-showcase).
            'prices' => $state === resolution::STATE_VISITOR ? $this->visitor_prices() : [],
            'manage' => $this->manage($state),
        ];
        $exported->hasoffers = !empty($exported->offers);
        $exported->hasprices = !empty($exported->prices);
        /* A visitor no login would take anywhere, on a course without guest access, has nothing to press:
           the closed sentence, as a closed course says it, and no bar. */
        if ($exported->isvisitor && !$exported->showlogin && !$exported->hasmethods) {
            $exported->showclosed = true;
        }

        $this->add_notes($exported);
        $this->add_bar($exported);
        return $exported;
    }

    /**
     * The sentences built from a date or a course name, each from the plain value the context already holds.
     *
     * The template prints each escaped once with a double stash; core's string helper would print the lang string
     * unescaped beside a value it escaped. A note whose value is absent is null, as the value is.
     *
     * @param \stdClass $exported The context so far: heldon, appliedon, scheduledfrom, scheduleduntil, expiredon and
     *   prerequisite are read.
     * @return void
     */
    private function add_notes(\stdClass $exported): void {
        $exported->heldonnote = $exported->heldon === null ? null
            : get_string('landing_heldon', self::COMPONENT, $exported->heldon);
        $exported->appliednote = $exported->appliedon === null ? null
            : get_string('landing_pendingnote', self::COMPONENT, $exported->appliedon);
        $exported->scheduledheading = $exported->scheduledfrom === null ? null
            : get_string('landing_scheduledheading', self::COMPONENT, $exported->scheduledfrom);
        $exported->scheduledendnote = $exported->scheduleduntil === null ? null
            : get_string('landing_scheduledend', self::COMPONENT, $exported->scheduleduntil);
        $exported->expirednote = $exported->expiredon === null ? null
            : get_string('landing_expirednote', self::COMPONENT, $exported->expiredon);
        $exported->conditionalnote = $exported->prerequisite === null ? null
            : get_string('landing_conditionalnote', self::COMPONENT, $exported->prerequisite['name']);
    }

    /**
     * Whether "View in the calendar" is offered: exactly when the calendar's Trails view would list this trail to this
     * reader ({@see trails::offers()}: the view's own gate and rule over this course, never a copy of them), so a reader
     * the listing withholds the trail from (an unlisted category, a hidden course) gets no link that opens on nothing.
     * A visitor is offered none, and nobody is while the site has the view switched off ({@see page::trails_enabled()},
     * asked first so that site pays no read).
     *
     * @return bool
     */
    private function shows_in_calendar(): bool {
        return page::trails_enabled() && trails::offers((int) $this->course->id);
    }

    /**
     * Where "View in the calendar" leads: the calendar's Trails view with this trail kept, on the month the trail is in.
     *
     * Today's month while the trail runs; before it starts, its first month; once it has ended, its last. Offered only
     * where {@see shows_in_calendar()} says so: the calendar asks a visitor to log in, and the view is an account's.
     *
     * @param int $first The period's first start, 0 for none.
     * @param int $last The period's last end, 0 for an open period.
     * @return \core\url
     */
    private function calendar_url(int $first, int $last): \core\url {
        $at = time();
        if ($first > $at) {
            $at = $first;
        } else if ($last > 0 && $last < $at) {
            $at = $last;
        }
        $month = (new \DateTimeImmutable('@' . $at))->setTimezone(\core_date::get_user_timezone_object())->format('Y-m');
        return page::url(page::trail_params($month, (int) $this->course->id));
    }

    /**
     * The trail's part of the page: its steps as this reader sees them, and what the hero and the card say of them.
     *
     * Only for a course whose model is the trail while trails are available ({@see trail::available()}): a course
     * saved as a trail without mod_subcourse reads as a course, and so does a trail none of whose steps this reader
     * sees. Who sees which step, and whether in full or as a ghost, is {@see display::steps()}; a ghost carries its
     * place and nothing read from its course. The positions count the cards drawn, so a step this reader does not
     * see leaves no gap, and the period reads the full cards only.
     *
     * @param \core\context\course $context The trail course's context.
     * @param trail|null $trail The course's trail ({@see trail::of()}), read by the caller for the trail model only:
     *   null for any other page, which has no trail part.
     * @return array|null The part, or null for a page that is not a trail's.
     */
    private function trail_part(\core\context\course $context, ?trail $trail): ?array {
        $drawn = $trail === null ? [] : display::steps($trail);
        if (!$drawn) {
            return null;
        }

        $rows = [];
        foreach ($drawn as $entry) {
            if ($entry['row'] !== null) {
                $rows[(int) $entry['row']->id] = $entry['row'];
            }
        }
        // A visitor's covers go through the theme's route: core's own answers them with the login page.
        $images = $rows ? cards::images($rows, display::visitor()) : [];
        $hours = $rows ? landingfields::values_many(array_keys($rows), false, [landingfields::SHORTNAME_WORKLOAD]) : [];
        $categories = $rows ? \core_course_category::get_many(
            array_values(array_unique(array_map(static fn(\stdClass $row): int => (int) $row->category, $rows)))
        ) : [];

        // How far the reader has gone, for a learner of the trail course only, over the full cards: an account is
        // never shown a ghost, and a ghost's activity must never become the button's label if one ever were.
        $progress = null;
        if ($this->resolution->state === resolution::STATE_ENROLLED) {
            $full = [];
            foreach ($drawn as $entry) {
                if ($entry['kind'] === display::FULL) {
                    $full[] = $entry['step'];
                }
            }
            $progress = progress::of($this->course, $full, time());
        }

        $steps = [];
        $first = 0;
        $last = 0;
        $open = false;
        $continue = null;
        foreach ($drawn as $index => $entry) {
            $position = $index + 1;
            if ($entry['kind'] === display::GHOST) {
                $steps[] = [
                    'n' => $position,
                    'numberlabel' => get_string('landing_trail_stepnumber', self::COMPONENT, $position),
                    'isghost' => true,
                ];
                continue;
            }
            $step = $entry['step'];
            $refid = (int) $entry['row']->id;
            $category = $categories[(int) $entry['row']->category] ?? null;
            $workload = isset($hours[$refid]) ? $hours[$refid]->workload : null;
            $image = $images[$refid] ?? null;
            $imageurl = $image === null ? '' : styleurl::safe($image->out(false));
            $name = $this->plain($step->name, $context);
            $card = [
                'n' => $position,
                'numberlabel' => get_string('landing_trail_stepnumber', self::COMPONENT, $position),
                'isghost' => false,
                'name' => $name,
                'url' => links::page($refid)->out(false),
                'imageurl' => $imageurl === '' ? null : $imageurl,
                'category' => $category === null ? null : plaintext::format(
                    $category->name,
                    \core\context\coursecat::instance($category->id)
                ),
                'hours' => $workload === null ? null
                    : get_string('landing_hours', self::COMPONENT, $this->hours_number($workload)),
                'when' => $this->step_when($step),
            ];
            if ($progress !== null) {
                $card = $this->step_progress($card, $step, $progress['states'][$step->cmid]);
                if ($progress['next'] === $step->cmid) {
                    $continue = [
                        'url' => (new \core\url('/mod/subcourse/view.php', ['id' => $step->cmid]))->out(false),
                        'label' => get_string('landing_trail_continue', self::COMPONENT, $name),
                    ];
                }
            }
            $steps[] = $card;
            if ($step->start > 0) {
                $first = $first > 0 ? min($first, $step->start) : $step->start;
                // A step that opens and never closes leaves the trail open: no later end can close it.
                $open = $open || $step->end <= 0;
            }
            $last = max($last, $step->end);
        }
        if ($open) {
            $last = 0;
        }

        $count = count($steps);
        $countlabel = $count === 1 ? get_string('landing_trail_onecourse', self::COMPONENT)
            : get_string('landing_trail_coursecount', self::COMPONENT, $count);
        $period = $this->period($first, $last, get_string('strftimedate', 'langconfig'));
        $sequence = $count === 1 ? $countlabel : get_string('landing_trail_sequence', self::COMPONENT, $count);
        if ($progress !== null) {
            $sequence = get_string('landing_trail_progress', self::COMPONENT, (object) [
                'done' => $progress['done'],
                'count' => $count,
            ]);
            // The learner's hero says when the trail is due, not when it began.
            if ($last > 0) {
                $due = userdate($last, get_string('strftimedate', 'langconfig'));
                $period = get_string('landing_trail_until', self::COMPONENT, $due);
            }
        }
        return [
            'steps' => $steps,
            'count' => $count,
            'countlabel' => $countlabel,
            'sequence' => $sequence,
            'segmentslabel' => $progress === null ? $countlabel : $sequence,
            'period' => $period,
            'periodshort' => $this->period($first, $last, $this->format_date()),
            'continue' => $continue,
            'calendarurl' => $this->shows_in_calendar() ? $this->calendar_url($first, $last)->out(false) : null,
        ];
    }

    /**
     * A step card as a learner of the trail reads it: its state, its tag and the date line that goes with it.
     *
     * @param array $card The card as anybody reads it.
     * @param \theme_dimensions\local\trail\step $step The step.
     * @param array $state The step's entry of {@see progress::of()}.
     * @return array The card with the state's keys.
     */
    private function step_progress(array $card, \theme_dimensions\local\trail\step $step, array $state): array {
        $name = $state['state'];
        $card['state'] = $name;
        $card['statelabel'] = match ($name) {
            progress::DONE => get_string('landing_trail_state_done', self::COMPONENT),
            progress::CURRENT => get_string('landing_trail_state_current', self::COMPONENT),
            progress::LATE => get_string('landing_trail_state_late', self::COMPONENT),
            progress::LOCKED => get_string('landing_trail_state_locked', self::COMPONENT),
            progress::UPCOMING => get_string('landing_trail_state_upcoming', self::COMPONENT),
        };
        $card['isdone'] = $name === progress::DONE;
        $card['islocked'] = $name === progress::LOCKED;
        $card['isnext'] = $name === progress::CURRENT || $name === progress::LATE;

        $format = get_string('strftimedatemonthabbr', 'langconfig');
        if ($name === progress::DONE) {
            $card['when'] = get_string('landing_trail_donedate', self::COMPONENT, userdate($state['completed'], $format));
        } else if ($name === progress::LOCKED && $state['reason'] !== null) {
            $card['when'] = $card['when'] === null ? $state['reason'] : $this->join($state['reason'], $card['when']);
        } else if ($name === progress::CURRENT && $step->start > time()) {
            // The next course has not begun: it is the one to go on with, not one in progress, and no day is counted yet.
            $card['statelabel'] = get_string('landing_trail_startson', self::COMPONENT, userdate($step->start, $format));
        } else if ($name === progress::CURRENT && $step->end > 0) {
            $days = (int) ceil(($step->end - time()) / DAYSECS);
            $left = $days === 1 ? get_string('landing_trail_dayleft', self::COMPONENT)
                : get_string('landing_trail_daysleft', self::COMPONENT, $days);
            $card['when'] = $this->join($card['when'], $left);
        }
        return $card;
    }

    /**
     * Two parts of a step's date line, in the order read.
     *
     * @param string $first The first part.
     * @param string $second The second part.
     * @return string The line.
     */
    private function join(string $first, string $second): string {
        return get_string('landing_trail_whenjoin', self::COMPONENT, (object) ['a' => $first, 'b' => $second]);
    }

    /**
     * When a step runs, as its card says it: the expected completion date, else the referenced course's own dates.
     *
     * @param \theme_dimensions\local\trail\step $step The step.
     * @return string|null The line, or null when the step has no date at all.
     */
    private function step_when(\theme_dimensions\local\trail\step $step): ?string {
        $format = get_string('strftimedatemonthabbr', 'langconfig');
        if ($step->expected) {
            return get_string('landing_trail_due', self::COMPONENT, userdate($step->end, $format));
        }
        return $this->period($step->start, $step->end, $format);
    }

    /**
     * A span of two dates in one format: both, the start alone, or nothing.
     *
     * @param int $from The first date, 0 for none.
     * @param int $to The last date, 0 for none.
     * @param string $format The strftime format.
     * @return string|null The line, or null without a start.
     */
    private function period(int $from, int $to, string $format): ?string {
        if ($from <= 0) {
            return null;
        }
        if ($to <= 0) {
            return get_string('landing_trail_periodfrom', self::COMPONENT, userdate($from, $format));
        }
        return get_string('landing_trail_period', self::COMPONENT, (object) [
            'from' => userdate($from, $format),
            'to' => userdate($to, $format),
        ]);
    }

    /**
     * The related courses band at the end of the page, after both columns.
     *
     * What it lists, and to whom, is {@see band::courses()}'s decision; nothing is drawn, the heading included, when
     * it lists nothing. A `[relatedcourses]` shortcode written in the course's summary or sections takes the band's
     * place instead ({@see shortcode::lifted()}): it draws nothing where it is written, and its answer, with the
     * editors' notice, is drawn here, whatever the course's own choice for the band says. The cards are
     * {@see related_band}'s in both cases.
     *
     * @param trail|null $trail The course's trail, for a trail's page.
     * @param \core\output\renderer_base $output The renderer.
     * @return array ['band' => {@see related_band::export_for_template()}'s context or null, 'notice' => the
     *   shortcode's notice for an editor (core/notification_warning's context) or null].
     */
    private function related(?trail $trail, \core\output\renderer_base $output): array {
        // Read after the summary and the sections were formatted: an instance written there is kept, not drawn.
        $lifted = shortcode::lifted();
        $found = $lifted === null ? band::courses($this->course, $this->values, $trail) : $lifted['found'];
        return [
            'band' => $found ? (new related_band($found, 'dimensions-landing-related'))->export_for_template($output) : null,
            'notice' => $lifted['notice'] ?? null,
        ];
    }

    /**
     * The way into the course for somebody who manages it without an enrolment, or null.
     *
     * An administrator, a manager or an editor who holds no enrolment reads the card as anybody does and had no way
     * in from it. Offered to a reader who views the course without an enrolment (is_viewing(), core's
     * moodle/course:view) or may edit it (moodle/course:update), and only where they enter it as staff
     * ({@see \theme_dimensions\local\coursestaff::enters()}): an editor core keeps out, or whose own enrolment has
     * lapsed (the role, and moodle/course:update, survive it), gets no button that lands on the enrolment page or
     * lets them in as a temporary guest.
     * An enrolled reader already has the card's own way in. A visitor and the guest account hold neither capability.
     *
     * @param string|null $state The state the card is drawn in (null for a held event).
     * @return array|null The address, the label and the note under it, or null.
     */
    private function manage(?string $state): ?array {
        if ($state === resolution::STATE_ENROLLED) {
            return null;
        }
        $context = \core\context\course::instance($this->course->id);
        if (!is_viewing($context) && !has_capability('moodle/course:update', $context)) {
            return null;
        }
        if (!\theme_dimensions\local\coursestaff::enters($this->course)) {
            return null;
        }
        $event = $this->is_event();
        return [
            'url' => (new \moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false),
            'label' => $event
                ? get_string('landing_manage_event', self::COMPONENT)
                : get_string('landing_manage_course', self::COMPONENT),
            'note' => $event
                ? get_string('landing_managenote_event', self::COMPONENT)
                : get_string('landing_managenote_course', self::COMPONENT),
        ];
    }

    /**
     * What a visitor is told of the methods open to anybody, above the login button.
     *
     * Each entry is {@see offer::export()}'s lines, named after its instance when there are
     * several, so two deadlines on one card are never read as one.
     *
     * @return array The offer contexts.
     */
    private function visitor_offers(): array {
        $offers = [];
        $several = count($this->resolution->offers) > 1;
        foreach ($this->resolution->offers as $instance) {
            $lines = offer::export($instance, time(), $this->timezone);
            if ($lines === null) {
                continue;
            }
            $component = 'enrol_' . $instance->enrol;
            $offers[] = ['name' => $several ? $this->instance_title($instance, $component) : null] + $lines;
        }
        return $offers;
    }

    /**
     * The prices a visitor is told: one price block per paid instance an account without a row would be offered.
     *
     * The resolver's {@see resolution::$prices}, drawn as an account's price block is drawn and named after its instance
     * when there are several, as {@see visitor_offers()} names its offers. A visitor has one action, the login, so
     * several prices are listed rather than chosen between; none carries a payment button.
     *
     * @return array The price contexts of {@see pricenotes::export()}, each with its 'name' (null for a single price).
     */
    private function visitor_prices(): array {
        $several = count($this->resolution->prices) > 1;
        $prices = [];
        foreach ($this->resolution->prices as $enrolmethod) {
            $instance = $enrolmethod->instance;
            $name = $several ? $this->instance_title($instance, 'enrol_' . $instance->enrol) : null;
            $prices[] = ['name' => $name] + pricenotes::export($enrolmethod);
        }
        return $prices;
    }

    /**
     * Name each method of a hybrid event as one of its tracks.
     *
     * The track's label is the instance's custom name, or the plugin's own name when it has none: no
     * naming convention is read, so nothing here guesses which track is the on-site one, and no icon is
     * drawn beside the name.
     *
     * @param array $methods The method contexts, each carrying its instance id.
     * @return array The same contexts, each with its trackname.
     */
    private function name_tracks(array $methods): array {
        $instances = [];
        foreach ($this->resolution->methods as $enrolmethod) {
            $instances[(int) $enrolmethod->instance->id] = $enrolmethod->instance;
        }
        foreach ($methods as $i => $entry) {
            $instance = $instances[$entry['instanceid']];
            $methods[$i]['trackname'] = $this->instance_title($instance, 'enrol_' . $instance->enrol);
            if ($entry['price'] !== null) {
                // The track's heading already names its price block.
                $methods[$i]['price']['name'] = null;
            }
        }
        return $methods;
    }

    /**
     * Draw two to four ways in as one choice, each with its own button below it: applications, paid ways in, or both.
     *
     * The chooser is drawn where the open card holds two or more applications, or two or more paid ways in (enrol_fee
     * methods and enrol_paypal fallbacks carrying a cost), and then holds every application and every paid way in, in
     * the card's order. Self enrolment, guest access and other fallbacks stay beside it. More than CHOICES_MAX such ways
     * are drawn apart, as before.
     *
     * A choice is named by the instance's custom name, or else by the role its method grants in this course
     * ({@see choice_label()}). The name a plugin makes up for an unnamed method (enrol_apply's get_instance_name(),
     * "Enrolment with group key and review"; enrol_fee's "Payment required") is a label for the enrolment methods page and
     * never shown here. Names that repeat tell a reader nothing: the ways are then drawn apart as before, and the second
     * value says whether the viewer may configure the course's enrolment methods and so should be told to name them.
     * A paid choice carries its amount in its cell (P5 of docs/paid-showcase).
     *
     * The page cannot measure a name before drawing it and runs no script, so the form is decided here: side by side,
     * the chosen method's offer above its button, while there are at most CHOICES_SIDE_BY_SIDE choices, every name
     * has at most CHOICE_SHORT_LABEL characters and no amount carries a subscription's period (an amount and its period
     * are wider than a cell); stacked otherwise, the chosen row opening on its offer.
     *
     * Each choice keeps the form and the button its way in has without the chooser, because enrol_apply/enrol_page binds
     * an application's button by its instance id when the page loads (request::handle() arms it once per method) and
     * core_payment/gateways_modal binds every [data-action=core_payment/triggerPayment] on the page: the template shows
     * the chosen one by a stylesheet rule on the checked radio, and needs no script. The radios' own form has no submit
     * button, so Enter on a radio sends the chosen instance to apply.php; it is a form only while every choice is an
     * application (choicesform), since apply.php refuses any other instance.
     *
     * @param array $methods The method contexts, as method_contexts() built them.
     * @param \core\context\course $context The course context.
     * @return array Two values: the method contexts, with the chooser in place of the first way it holds and the other
     *   ways gone; and whether the names repeat for a viewer who may configure the enrolment methods.
     */
    private function choose_ways(array $methods, \core\context\course $context): array {
        $applications = array_filter($methods, fn(array $entry): bool => $entry['isapply']);
        $paid = array_filter($methods, fn(array $entry): bool => $entry['ispaid']);
        if (count($applications) < 2 && count($paid) < 2) {
            return [$methods, false];
        }
        $positions = array_keys(array_filter($methods, fn(array $entry): bool => $entry['isapply'] || $entry['ispaid']));
        if (count($positions) > self::CHOICES_MAX) {
            return [$methods, false];
        }
        $instances = [];
        foreach ($this->resolution->methods as $enrolmethod) {
            $instances[(int) $enrolmethod->instance->id] = $enrolmethod->instance;
        }
        $roles = get_all_roles($context);
        $primary = false;
        $choices = [];
        foreach ($positions as $i => $position) {
            $entry = $methods[$position];
            $primary = $primary || $entry['primary'];
            // Every key the choice's markup reads is set here, null where it does not apply, so none is read from the chooser.
            $choices[] = [
                'position' => $i + 1,
                'instanceid' => $entry['instanceid'],
                'label' => $this->choice_label($instances[$entry['instanceid']], $roles, $context),
                'checked' => $i === 0,
                'isapply' => $entry['isapply'],
                'isfee' => $entry['isfee'],
                'isfallback' => $entry['isfallback'],
                'offer' => $entry['offer'],
                'price' => $entry['price'],
                'subscribe' => $entry['subscribe'],
                'applyurl' => $entry['applyurl'] ?? null,
                'dataform' => $entry['dataform'] ?? null,
                'datatitle' => $entry['datatitle'] ?? null,
                'datacost' => $entry['datacost'] ?? null,
                'successurl' => $entry['successurl'] ?? null,
                'description' => $entry['description'] ?? null,
                'pageurl' => $entry['pageurl'] ?? null,
                'widgethtml' => $entry['widgethtml'] ?? null,
            ];
        }
        $labels = array_column($choices, 'label');
        if (in_array(null, $labels, true) || count(array_unique($labels)) !== count($labels)) {
            return [$methods, has_capability('moodle/course:enrolconfig', $context)];
        }

        // Side by side while every name fits a cell, stacked otherwise (fleet Design System D172, D173).
        $stacked = count($choices) > self::CHOICES_SIDE_BY_SIDE
            || array_filter($choices, fn(array $choice): bool => !empty($choice['price']['hasperiod']))
            || max(array_map(fn(string $label): int => \core_text::strlen($label), $labels)) > self::CHOICE_SHORT_LABEL;

        $chooser = $methods[$positions[0]];
        foreach (['isapply', 'isfee', 'isfallback', 'ispaid'] as $flag) {
            $chooser[$flag] = false;
        }
        $chooser['ischooser'] = true;
        $chooser['choicesform'] = count($applications) === count($choices);
        $chooser['primary'] = $primary;
        $chooser['stacked'] = $stacked;
        $chooser['choicecount'] = count($choices);
        // Each choice carries its own offer and price; the bar names no deadline for a choice not yet made.
        $chooser['offer'] = null;
        $chooser['price'] = null;
        $chooser['choices'] = array_map(
            fn(array $choice): array => ['primary' => $primary, 'stacked' => $stacked] + $choice,
            $choices
        );
        $methods[$positions[0]] = $chooser;
        foreach (array_slice($positions, 1) as $position) {
            unset($methods[$position]);
        }
        return [array_values($methods), false];
    }

    /**
     * What a choice of the chooser is called: the instance's custom name, else the name of the role it grants.
     *
     * The role is named as the course names it: the course's alias first. Each source is read in its plain spelling
     * for the template's double stash, as {@see \enrol_apply\local\preset::moderator_role_name()} reads it: an alias or
     * a name an administrator typed comes out of role_get_name() escaped, a stock role's localised name plain.
     *
     * @param \stdClass $instance The {enrol} record of the way in.
     * @param \stdClass[] $roles Every role, keyed by id, with its alias in the course (get_all_roles()).
     * @param \core\context\course $context The course context.
     * @return string|null The plain name, or null when the method grants a role that no longer exists.
     */
    private function choice_label(\stdClass $instance, array $roles, \core\context\course $context): ?string {
        $name = trim((string) ($instance->name ?? ''));
        if ($name !== '') {
            return $this->plain($name, $context);
        }
        $role = $roles[(int) ($instance->roleid ?? 0)] ?? null;
        if ($role === null) {
            return null;
        }
        $alias = role_get_name($role, $context, ROLENAME_ALIAS_RAW);
        if ($alias !== null && trim($alias) !== '') {
            return plaintext::format($alias, $context);
        }
        if (trim((string) $role->name) !== '') {
            return plaintext::format($role->name, \core\context\system::instance());
        }
        return role_get_name($role, $context, ROLENAME_ORIGINAL);
    }

    /**
     * The mobile enrolment bar: one action, mirroring the card.
     *
     * Direct links where the action is a plain navigation (enrolled, the
     * visitor's login, guest access as the primary action); an anchor down to
     * the card where the card's own controls carry modal or
     * payment wiring that must not be duplicated (the plugins' AMD modules
     * bind their buttons by data attributes, and a second button with the
     * same attributes would confuse them).
     *
     * @param \stdClass $exported The context being built.
     * @return void
     */
    private function add_bar(\stdClass $exported): void {
        $exported->bar = null;
        /* The bar keeps the deadline of the action it stands for in sight: the primary method's
           on an open card, and on a visitor's the first listed offer's. */
        $note = null;
        $primary = null;
        foreach ($exported->methods as $entry) {
            if (!empty($entry['primary'])) {
                $primary = $entry;
                $note = $entry['offer']['untilshort'] ?? null;
                break;
            }
        }
        if ($exported->isvisitor) {
            $note = $exported->offers[0]['untilshort'] ?? null;
        }
        /* Guest access standing as the card's primary action (a visitor no login would take anywhere, or an
           open card with nothing else to press) is a plain link as well, and declares no deadline. */
        $guest = $primary !== null && $primary['isguest'] ? $primary : null;
        if ($exported->isenrolled && $exported->trailcontinue !== null) {
            $exported->bar = [
                'url' => $exported->trailcontinue['url'],
                'label' => get_string('landing_trail_continueshort', self::COMPONENT),
            ];
        } else if ($exported->isenrolled) {
            $exported->bar = [
                'url' => $exported->courseurl,
                'label' => get_string('landing_accesscourse', self::COMPONENT),
            ];
        } else if ($exported->showlogin) {
            $exported->bar = [
                'url' => $exported->loginurl,
                'label' => get_string('landing_loginbutton', self::COMPONENT),
            ];
        } else if ($guest !== null && ($exported->isvisitor || $exported->isopen)) {
            $exported->bar = [
                'url' => $guest['guesturl'],
                'label' => get_string('landing_guestbutton', self::COMPONENT),
            ];
        } else if ($exported->isopen) {
            $exported->bar = [
                'url' => '#dimensions-landing-card',
                'label' => get_string('landing_enrolbutton', self::COMPONENT),
            ];
        } else if ($exported->isprogramlocked) {
            $exported->bar = [
                'url' => $exported->programurl,
                'label' => get_string('landing_programbutton', self::COMPONENT),
            ];
        }
        if ($exported->bar !== null) {
            $exported->bar['note'] = $exported->isenrolled ? null : $note;
            $exported->bar['amount'] = $this->bar_amount($exported);
        }
    }

    /**
     * The price the phone bar keeps in sight beside its action, or null.
     *
     * Only where the bar's action leads to a payment and nothing free stands beside it, which the bar would otherwise
     * seem to sell. A visitor's login, with the lowest of the prices the card lists, unless the course lets anybody in
     * for free ({@see resolution::$freewayin}). An open card whose every way in is paid, with the lowest of them ("From"
     * when they differ, {@see pricenotes::lowest()}), whether a chooser holds them or they are drawn apart (names that
     * repeat, a hybrid event's tracks, more than CHOICES_MAX ways), and where the only way is enrol_paypal's own
     * widget, which is never the card's primary action. Guest access behind a password lets nobody in for free and is
     * not counted, on either side.
     *
     * @param \stdClass $exported The context being built, its bar set.
     * @return string|null The plain amount.
     */
    private function bar_amount(\stdClass $exported): ?string {
        if ($exported->isvisitor) {
            return $exported->showlogin && !$this->resolution->freewayin ? pricenotes::lowest($this->resolution->prices) : null;
        }
        if (!$exported->isopen || $exported->bar['url'] !== '#dimensions-landing-card') {
            return null;
        }
        $methods = [];
        foreach ($this->resolution->methods as $enrolmethod) {
            $methods[(int) $enrolmethod->instance->id] = $enrolmethod;
        }
        // Every way the card draws, a chooser's choices included; each must be paid.
        $paid = [];
        foreach ($exported->methods as $drawn) {
            foreach ($drawn['ischooser'] ? $drawn['choices'] : [$drawn] as $choice) {
                if (!empty($choice['isguest']) && !empty($choice['requirespassword'])) {
                    continue;
                }
                if ($choice['price'] === null) {
                    // A free way in: the bar would seem to sell what costs nothing.
                    return null;
                }
                $paid[] = $methods[$choice['instanceid']];
            }
        }
        return $paid ? pricenotes::lowest($paid) : null;
    }

    /**
     * Whether this is an event whose end has passed.
     *
     * Only an explicit course end date can hold an event: with no end date
     * there is no moment after which "held" is a fact rather than a guess.
     *
     * @return bool Whether the event was held.
     */
    private function event_held(): bool {
        return $this->is_event()
            && (int) $this->course->enddate > 0
            && (int) $this->course->enddate < time();
    }

    /**
     * The hero's big date block (online events only): time is the place.
     *
     * A hybrid event carries its date in the double ticket instead (hero_ticket(), just below), where the
     * broadcast is one of two ways to take part rather than the whole of it.
     *
     * @return array|null Block of datebig/sub/countdown, or null off the online-event scenario.
     */
    private function hero_date(): ?array {
        if (!$this->is_event() || $this->is_inperson() || $this->is_hybrid()) {
            return null;
        }
        $start = (int) $this->course->startdate;
        if (!$start) {
            return null;
        }
        $sub = $this->event_schedule_line(false);
        $live = get_string('landing_live', self::COMPONENT);
        return [
            'datebig' => userdate($start, get_string('landing_fmtdatebig', self::COMPONENT)),
            'sub' => $sub !== null ? ($sub . ' · ' . $live) : $live,
            'countdown' => $this->countdown(),
        ];
    }

    /**
     * The hybrid event's double ticket: the date, which holds for every participant, then the two
     * ways to take part - on site, in the city, or live from anywhere.
     *
     * The city is one of the two ways and never the headline: a big city tells the remote audience the
     * event is not for them.
     *
     * @return array|null Keys datebig, sub, countdown, site, venue, live and livesub (plain spelling), or
     *   null off the hybrid event or without a start date.
     */
    private function hero_ticket(): ?array {
        if (!$this->is_event() || !$this->is_hybrid()) {
            return null;
        }
        $start = (int) $this->course->startdate;
        if (!$start) {
            return null;
        }
        $city = $this->values->city;
        $weekday = userdate($start, get_string('landing_fmtweekday', self::COMPONENT));
        return [
            'datebig' => userdate($start, get_string('landing_fmtdatebig', self::COMPONENT)),
            'sub' => $weekday . ' · ' . $this->event_schedule_line(false),
            'countdown' => $this->countdown(),
            'site' => $city !== null
                ? get_string('landing_ticketsitein', self::COMPONENT, $city)
                : get_string('landing_ticketsite', self::COMPONENT),
            'venue' => $this->values->venue,
            'live' => get_string('landing_ticketlive', self::COMPONENT),
            'livesub' => get_string('landing_ticketlivesub', self::COMPONENT),
        ];
    }

    /**
     * The workload of a hybrid course split into its online and in-person hours, or null.
     *
     * The one reading of the split, shared by the hero's composition bar and the workload row of the
     * card, so the two cannot disagree. Both hours must be known; an in-person figure above the total
     * (which the course form refuses, and a restore or a web service can still write) is no split at
     * all rather than a negative online share.
     *
     * @return array|null Keys online, inperson and total (hours, float), or null.
     */
    private function hours_split(): ?array {
        $total = $this->values->workload;
        $inperson = $this->values->inpersonworkload;
        if ($this->is_event() || !$this->is_hybrid() || $total === null || $inperson === null) {
            return null;
        }
        if ($inperson > $total) {
            return null;
        }
        return ['online' => $total - $inperson, 'inperson' => $inperson, 'total' => $total];
    }

    /**
     * The hybrid course's composition: the total workload as one bar split into online and in-person
     * hours, with the in-person meetings and their city.
     *
     * The bar's two widths are printed into a style attribute, a CSS-context sink that Mustache's escaping does
     * not protect ({@see \theme_dimensions\local\styleurl}): onlinepct is an INTEGER made here, by round() and an
     * (int) cast, clamped to 0..100, and inpersonpct is 100 minus it; the attribute can only ever read
     * `width: N%`. hours_split() already keeps the share inside that range; the clamp is the sink's own guard.
     *
     * @return array|null Keys total, onlinelabel, inpersonlabel, meetings and arialabel (plain spelling),
     *   onlinepct and inpersonpct (int 0..100), or null when the hours are not both known.
     */
    private function hero_comp(): ?array {
        $split = $this->hours_split();
        if ($split === null) {
            return null;
        }
        $onlinepct = max(0, min(100, (int) round($split['online'] / $split['total'] * 100)));
        $hours = [
            'online' => $this->hours_number($split['online']),
            'inperson' => $this->hours_number($split['inperson']),
        ];
        return [
            'total' => $this->hours_label(),
            'onlinelabel' => get_string('landing_componline', self::COMPONENT, $hours['online']),
            'inpersonlabel' => get_string('landing_compinperson', self::COMPONENT, $hours['inperson']),
            'onlinepct' => $onlinepct,
            'inpersonpct' => 100 - $onlinepct,
            'meetings' => $this->meetings_line(),
            'arialabel' => get_string('landing_comparia', self::COMPONENT, (object) $hours),
        ];
    }

    /**
     * The in-person meetings with their city, for the composition's head.
     *
     * @return string|null The meetings "in" the city, either half alone, or null when neither is known.
     */
    private function meetings_line(): ?string {
        $meetings = $this->values->meetings;
        $city = $this->values->city;
        if ($meetings !== null && $city !== null) {
            return get_string('landing_compmeetingsin', self::COMPONENT, (object) ['meetings' => $meetings, 'city' => $city]);
        }
        if ($city !== null) {
            return get_string('landing_compcity', self::COMPONENT, $city);
        }
        return $meetings;
    }

    /**
     * The hero's place block (in-person offerings): the place decides.
     *
     * Big for events - the city is the first filter between editions in
     * different cities - and medium for courses, which are chosen by content
     * and confirmed by place. A hybrid course whose two workloads are not both
     * known has no composition to draw ({@see self::hero_comp()}), and falls back
     * to the medium block with its meetings line.
     *
     * @return array|null Block of city/venue/dateline/meetings/big, or null off the in-person scenarios.
     */
    private function hero_place(): ?array {
        $hybridcourse = !$this->is_event() && $this->is_hybrid();
        if ((!$this->is_inperson() && !$hybridcourse) || $this->values->city === null) {
            return null;
        }
        if ($hybridcourse && $this->hero_comp() !== null) {
            return null;
        }
        $isevent = $this->is_event();
        return [
            'city' => $this->values->city,
            'venue' => $this->values->venue,
            'dateline' => $isevent ? $this->event_dateline() : null,
            'meetings' => $hybridcourse ? $this->values->meetings : null,
            'big' => $isevent,
        ];
    }

    /**
     * The event's full date line: the whole range on a multi-day event, the
     * date plus its times on a one-day one. For the hero and the card.
     *
     * @return string|null The line, or null when there is no start date.
     */
    private function event_dateline(): ?string {
        $start = (int) $this->course->startdate;
        if (!$start) {
            return null;
        }
        $end = (int) $this->course->enddate;
        if ($end && usergetmidnight($start) !== usergetmidnight($end)) {
            return userdate($start, $this->format_date()) . ' – ' . userdate($end, $this->format_date());
        }
        return userdate($start, $this->format_date()) . ' · ' . $this->event_schedule_line(true);
    }

    /**
     * The event's schedule: a time range on a one-day event, a date range across days.
     *
     * @param bool $timeonly With true, a multi-day event returns null (the caller prints its date range).
     * @return string|null The schedule text (the start time alone when there is no end date), or null.
     */
    private function event_schedule_line(bool $timeonly): ?string {
        $start = (int) $this->course->startdate;
        $end = (int) $this->course->enddate;
        $fmttime = get_string('landing_fmttime', self::COMPONENT);
        if (!$end) {
            return userdate($start, $fmttime);
        }
        if (usergetmidnight($start) === usergetmidnight($end)) {
            return userdate($start, $fmttime) . '–' . userdate($end, $fmttime);
        }
        // A multi-day event: the range is dates, not times.
        $range = userdate($start, $this->format_date()) . ' – ' . userdate($end, $this->format_date());
        return $timeonly ? null : $range;
    }

    /**
     * The discreet countdown chip: whole days to the event, in the user's timezone.
     *
     * @return string|null The chip text ("today" for a later hour of today), or null once the event has started.
     */
    private function countdown(): ?string {
        $start = (int) $this->course->startdate;
        $now = time();
        if (!$start || $start <= $now) {
            return null;
        }
        $days = (int) round((usergetmidnight($start) - usergetmidnight($now)) / DAYSECS);
        if ($days <= 0) {
            return get_string('landing_today', self::COMPONENT);
        }
        if ($days === 1) {
            return get_string('landing_oneday', self::COMPONENT);
        }
        return get_string('landing_daysleft', self::COMPONENT, $days);
    }

    /**
     * Whether the course picked the event page model.
     *
     * @return bool Whether the model field holds the event option.
     */
    private function is_event(): bool {
        return $this->values->model === landingfields::MODEL_EVENT;
    }

    /**
     * The short date format shared by the seal, the date line and the card row.
     *
     * @return string The strftime format.
     */
    private function format_date(): string {
        return get_string('strftimedatefullshort', 'langconfig');
    }

    /**
     * The hero chips: modality, workload and the study format.
     *
     * The city is deliberately absent: on in-person offerings it lives in the
     * hero's place block, with the emphasis the scenario gives it. The live
     * classes are a chip of their own, with a dot, drawn by the template after
     * these from haslivechip. The format arrives already dropped where it would
     * contradict the model or the modality (landingfields::coherent()).
     *
     * @return string[] The chip texts, plain spelling.
     */
    private function chips(): array {
        $chips = [];
        $modality = landingfields::option_label(landingfields::SHORTNAME_MODALITY, $this->values->modality);
        if ($modality !== null) {
            $chips[] = $modality;
        }
        if ($this->values->workload !== null) {
            $chips[] = $this->hours_label();
        }
        $format = landingfields::option_label(landingfields::SHORTNAME_FORMAT, $this->values->format);
        if ($format !== null) {
            $chips[] = $format;
        }
        return $chips;
    }

    /**
     * The enrolment card's fact rows, labelled with the stored field names.
     *
     * The hybrid and format rows read values landingfields::coherent() has already
     * cleared of contradictions: the format only on a course, the live
     * classes only on a tutored one, the meetings only on a hybrid offering.
     *
     * @return array Rows of ['label' => string, 'value' => string, 'note' => string|null], plain spelling.
     */
    private function facts(): array {
        $names = $this->values->names;
        $facts = [];
        if ($this->is_event()) {
            $dateline = $this->event_dateline();
            if ($dateline !== null) {
                $facts[] = $this->fact(get_string('date'), $dateline);
            }
        }
        $modality = landingfields::option_label(landingfields::SHORTNAME_MODALITY, $this->values->modality);
        if ($modality !== null && isset($names[landingfields::SHORTNAME_MODALITY])) {
            $facts[] = $this->fact($names[landingfields::SHORTNAME_MODALITY], $modality);
        }
        $format = landingfields::option_label(landingfields::SHORTNAME_FORMAT, $this->values->format);
        if ($format !== null && isset($names[landingfields::SHORTNAME_FORMAT])) {
            // A self-paced course gives immediate access and a pace of the learner's own.
            $selfpaced = $this->values->format === landingfields::FORMAT_SELFPACED;
            $note = $selfpaced ? get_string('landing_selfpacednote', self::COMPONENT) : null;
            $facts[] = $this->fact($names[landingfields::SHORTNAME_FORMAT], $format, $note);
        }
        // A tutored course starts with its class, on the course's own start date.
        if ($this->values->format === landingfields::FORMAT_TUTORED && (int) $this->course->startdate > 0) {
            $facts[] = $this->fact(
                get_string('landing_factstart', self::COMPONENT),
                userdate((int) $this->course->startdate, $this->format_date())
            );
        }
        if ($this->values->liveclasses && isset($names[landingfields::SHORTNAME_LIVECLASSES])) {
            $facts[] = $this->fact(
                $names[landingfields::SHORTNAME_LIVECLASSES],
                $this->values->liveclasseswhen ?? get_string('yes')
            );
        }
        if ($this->values->meetings !== null && isset($names[landingfields::SHORTNAME_MEETINGS])) {
            $facts[] = $this->fact($names[landingfields::SHORTNAME_MEETINGS], $this->values->meetings);
        }
        if ($this->values->workload !== null && isset($names[landingfields::SHORTNAME_WORKLOAD])) {
            $split = $this->hours_split();
            $note = $split === null ? null : get_string('landing_workloadsplit', self::COMPONENT, (object) [
                'online' => $this->hours_number($split['online']),
                'inperson' => $this->hours_number($split['inperson']),
            ]);
            $facts[] = $this->fact($names[landingfields::SHORTNAME_WORKLOAD], $this->hours_label(), $note);
        }
        if ($this->is_inperson() || $this->is_hybrid()) {
            if ($this->values->venue !== null && isset($names[landingfields::SHORTNAME_VENUE])) {
                $facts[] = $this->fact($names[landingfields::SHORTNAME_VENUE], $this->values->venue);
            }
            if ($this->values->city !== null && isset($names[landingfields::SHORTNAME_CITY])) {
                $facts[] = $this->fact($names[landingfields::SHORTNAME_CITY], $this->values->city);
            }
            // The street address is for whoever goes there once, on a date: not for a hybrid course's meetings.
            $withaddress = !$this->is_hybrid() || $this->is_event();
            if ($withaddress && $this->values->address !== null && isset($names[landingfields::SHORTNAME_ADDRESS])) {
                $facts[] = $this->fact($names[landingfields::SHORTNAME_ADDRESS], $this->values->address);
            }
        }
        return $facts;
    }

    /**
     * One row of the card's facts.
     *
     * @param string $label The row's label, plain spelling.
     * @param string $value The row's value, plain spelling.
     * @param string|null $note A second, smaller line under the value, or null.
     * @return array The row.
     */
    private function fact(string $label, string $value, ?string $note = null): array {
        return ['label' => $label, 'value' => $value, 'note' => $note];
    }

    /**
     * The content sections: one per non-empty textarea field, in a fixed order.
     *
     * On a public course every section is cleaned whoever is looking, as the summary is ({@see summary_html()} says
     * why), and the cleaning happens where format_text() does it, BEFORE the text filters: the sections are read again
     * with {@see landingfields::values_many()}'s $clean. Cleaning the finished HTML instead also stripped what a filter
     * added, such as the markup of the [relatedcourses] shortcode, which no other page of Moodle cleans.
     *
     * @return array Sections of ['title' => plain string, 'html' => final HTML].
     */
    private function sections(): array {
        $values = $this->values;
        if ($this->ispublic) {
            /* The textarea's export_value() honours the value's trust mark, so with enabletrusttext on, an editor
               holding moodle/site:trustcontent ships uncleaned HTML: fine behind login, stored script on the open
               internet. One more statement, on a public page only. */
            $courseid = (int) $this->course->id;
            $values = landingfields::values_many([$courseid], true, self::SECTION_SHORTNAMES, true)[$courseid];
        }
        $sections = [];
        $order = [
            landingfields::SHORTNAME_AUDIENCE => $values->audience,
            landingfields::SHORTNAME_PROGRAMME => $values->programme,
            landingfields::SHORTNAME_CERTIFICATION => $values->certification,
        ];
        foreach ($order as $shortname => $html) {
            // A section that held only a [relatedcourses] shortcode, drawn in the band's place, is blank now.
            if ($html !== null && !html_is_blank((string) $html) && isset($this->values->names[$shortname])) {
                $sections[] = ['title' => $this->values->names[$shortname], 'html' => $html];
            }
        }
        return $sections;
    }

    /**
     * One template context per usable method.
     *
     * The markup contracts come from the plugins' own hooks and AMD modules:
     * enrol_self/enrol_page binds a button[type=submit][data-instance] with
     * data-form/data-id/data-title; enrol_apply/enrol_page binds
     * [data-instance][data-form] with apply.php as the no-JS transport; and
     * core_payment/gateways_modal binds [data-action=core_payment/triggerPayment]
     * carrying component/paymentarea/itemid/cost/successurl/description. Only an account's
     * enrol_fee method carries that trigger: a visitor's prices are drawn apart
     * ({@see visitor_prices()}) and never reach this list.
     *
     * @return array The method contexts.
     */
    private function method_contexts(): array {
        $context = \core\context\course::instance($this->course->id);
        $contexts = [];
        $primaryassigned = false;
        $isvisitor = $this->resolution->state === resolution::STATE_VISITOR;
        // The visitor's login button is the card's primary action wherever a login could lead somewhere.
        $loginprimary = $isvisitor && $this->resolution->loginwayin;
        /* Two or more paid ways are told apart by their instances' names, as a visitor's prices are: outside an open card
           (a dated enrolment, an application awaiting a decision) no chooser names them. */
        $severalpaid = count(array_filter($this->resolution->methods, fn(method $paid): bool => $paid->cost !== null)) > 1;
        foreach ($this->resolution->methods as $enrolmethod) {
            $instance = $enrolmethod->instance;
            $entry = [
                'instanceid' => (int) $instance->id,
                'isself' => false,
                'isapply' => false,
                'isfee' => false,
                'isguest' => false,
                'isfallback' => false,
                // A way in that takes a payment: an enrol_fee method, or an enrol_paypal fallback carrying its cost.
                'ispaid' => false,
                'price' => null,
                // Whether the payment button reads "Subscribe" (an enrol_fee method whose amount is a subscription's).
                'subscribe' => false,
                // Two to four applications or paid ways in become one chooser afterwards (choose_ways()).
                'ischooser' => false,
                'choices' => [],
                'primary' => false,
                'guestnote' => false,
                // A hybrid event names its tracks afterwards, once the methods to be drawn are known.
                'trackname' => null,
            ];
            switch ($enrolmethod->type) {
                case method::TYPE_SELF:
                    $entry['isself'] = true;
                    $entry['requirespassword'] = $enrolmethod->requirespassword;
                    $entry['datatitle'] = $this->instance_title($instance, 'enrol_self');
                    $entry['dataform'] = \enrol_self\form\enrol_form::class;
                    $entry['pageurl'] = $this->page_url();
                    $entry['enrolurl'] = (new \moodle_url('/enrol/index.php', [
                        'id' => $this->course->id,
                        'action' => 'enrol',
                        'sesskey' => sesskey(),
                    ]))->out(false);
                    break;
                case method::TYPE_APPLY:
                    $entry['isapply'] = true;
                    $entry['datatitle'] = $this->instance_title($instance, 'enrol_apply');
                    $entry['dataform'] = 'enrol_apply\\form\\application_form';
                    $entry['applyurl'] = (new \moodle_url('/enrol/apply/apply.php'))->out(false);
                    break;
                case method::TYPE_FEE:
                    $entry['isfee'] = true;
                    $entry['ispaid'] = true;
                    $entry['price'] = ['name' => $severalpaid ? $this->instance_title($instance, 'enrol_fee') : null]
                        + pricenotes::export($enrolmethod);
                    // The word "Subscribe" where the amount is a Stripe subscription's only, else P2's "Enrol and pay".
                    $entry['subscribe'] = $entry['price']['subscription'];
                    // As enrol_fee's own hook sets it: core's dialogue shows it until a gateway is chosen.
                    $entry['datacost'] = $enrolmethod->cost;
                    $entry['successurl'] = \enrol_fee\payment\service_provider::get_success_url('fee', (int) $instance->id)
                        ->out(false);
                    $coursename = $this->plain($this->course->fullname, $context);
                    $entry['description'] = get_string('purchasedescription', 'enrol_fee', $coursename);
                    $entry['pageurl'] = $this->page_url();
                    break;
                case method::TYPE_GUEST:
                    $entry['isguest'] = true;
                    // Guest access behind a password is no free way in: the bar still states a price beside it.
                    $entry['requirespassword'] = $enrolmethod->requirespassword;
                    // Guest access is the only way in for this visitor: say that nothing is enrolled.
                    $entry['guestnote'] = $isvisitor && !$this->resolution->loginwayin;
                    $entry['guesturl'] = $this->guest_url($enrolmethod)->out(false);
                    break;
                case method::TYPE_FALLBACK:
                    if (empty($this->fallbackhtml[$instance->id])) {
                        // The plugin's own hook decided to render nothing: hidden.
                        continue 2;
                    }
                    $entry['isfallback'] = true;
                    $entry['widgethtml'] = $this->fallbackhtml[$instance->id];
                    if ($enrolmethod->cost !== null) {
                        // An enrol_paypal instance: its own widget states the price; the chooser's cell and the bar read it here.
                        $entry['ispaid'] = true;
                        $entry['price'] = ['name' => null] + pricenotes::export($enrolmethod);
                    }
                    break;
            }
            // What the instance declares about its seats and its deadline, above its own button.
            $entry['offer'] = offer::export($instance, time(), $this->timezone);
            /* The first real enrolment action gets the primary button; a fallback widget
               never does, because it carries its own button. Guest access is secondary
               beside a real enrolment and is promoted below only where none was found. */
            if (!$primaryassigned && in_array($enrolmethod->type, [method::TYPE_SELF, method::TYPE_APPLY, method::TYPE_FEE])) {
                $entry['primary'] = true;
                $primaryassigned = true;
            }
            $contexts[] = $entry;
        }
        /* With nothing else to enrol through, the first guest access is the card's primary action:
           a guest-only course, for a visitor no login would take further or for a reader already logged in.
           Never beside the visitor's login button, which then stays the primary action. */
        if (!$primaryassigned && !$loginprimary) {
            foreach ($contexts as $i => $entry) {
                if ($entry['isguest']) {
                    $contexts[$i]['primary'] = true;
                    break;
                }
            }
        }
        return $contexts;
    }

    /**
     * Where a guest access method's button leads.
     *
     * Guest access with a password lives in enrol_guest's widget on the standard page; the bypass
     * parameter keeps that request there instead of being forwarded straight back to this landing page.
     * Without a password, a reader who is logged in - the guest account included - opens the course
     * page, where enrol_guest lets them in. A visitor who is not logged in would only meet the login
     * page there, so where the course offers the guest entry the button leads to it instead
     * ({@see guestaccess}): the entry logs the visitor in as the guest and opens the course.
     *
     * @param method $enrolmethod The guest access method.
     * @return \core\url The button's address.
     */
    private function guest_url(method $enrolmethod): \core\url {
        $courseid = (int) $this->course->id;
        if ($enrolmethod->requirespassword) {
            return redirector::standard_page($courseid);
        }
        if (!isloggedin() && guestaccess::available($this->course)) {
            return links::guest_page($courseid);
        }
        return guestaccess::target($courseid);
    }

    /**
     * Whether the course is configured as an in-person offering.
     *
     * @return bool Whether the modality field holds the in-person option.
     */
    private function is_inperson(): bool {
        return $this->values->modality === landingfields::MODALITY_INPERSON;
    }

    /**
     * Whether the course is configured as a hybrid offering: on site and online at once.
     *
     * @return bool Whether the modality field holds the hybrid option.
     */
    private function is_hybrid(): bool {
        return $this->values->modality === landingfields::MODALITY_HYBRID;
    }

    /**
     * The landing page URL, for the modal and payment forms' no-JS transports.
     *
     * @return string The URL.
     */
    private function page_url(): string {
        return links::page((int) $this->course->id)->out(false);
    }

    /**
     * The workload chip/fact text.
     *
     * @return string The localised label.
     */
    private function hours_label(): string {
        return get_string('landing_hours', self::COMPONENT, $this->hours_number($this->values->workload));
    }

    /**
     * A number of hours as the page prints it: one decimal at most, trailing zeros stripped, localised.
     *
     * @param float $hours The hours.
     * @return string The number.
     */
    private function hours_number(float $hours): string {
        return format_float($hours, 1, true, true);
    }

    /**
     * What the enrolment card tells a reader who has this course locked in a program: when the program releases it.
     *
     * The program's name is not printed: the course may be in several of the reader's programs, and the program
     * page the button opens names them.
     *
     * @param int $unlocksat When the program releases the course, 0 for "after the previous step".
     * @return string The plain sentence.
     */
    private function program_note(int $unlocksat): string {
        if ($unlocksat > 0) {
            return get_string('landing_programnoteuntil', self::COMPONENT, $this->scheduled_date($unlocksat));
        }
        return get_string('landing_programnote', self::COMPONENT);
    }

    /**
     * A scheduled enrolment's start or end date, formatted in the page's time zone.
     *
     * @param int|null $timestamp The time, 0 or null for none.
     * @return string|null The short date, or null when there is no date.
     */
    private function scheduled_date(?int $timestamp): ?string {
        if (!$timestamp) {
            return null;
        }
        return userdate($timestamp, get_string('strftimedatefullshort', 'langconfig'), $this->timezone);
    }

    /**
     * The course a conditional enrolment waits for: its name in the plain spelling and its address.
     *
     * The resolver names it only to a viewer actively enrolled in it ({@see access::get_next_action()}), so
     * the link opens a course the reader may enter.
     *
     * @return array|null ['name' => plain, 'url' => string], or null when the enrolment is not conditional.
     */
    private function prerequisite(): ?array {
        $courseid = (int) $this->resolution->prerequisiteid;
        if (!$courseid) {
            return null;
        }
        $course = get_course($courseid);
        $context = \core\context\course::instance($courseid);
        return [
            'name' => $this->plain($course->fullname, $context),
            'url' => (new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
        ];
    }

    /**
     * The submission date of the pending application, formatted, when there is one.
     *
     * @return string|null The formatted date.
     */
    private function applied_on(): ?string {
        if (!$this->resolution->appliedtime) {
            return null;
        }
        return userdate($this->resolution->appliedtime, get_string('strftimedatefullshort', 'langconfig'), $this->timezone);
    }

    /**
     * The category name in the plain spelling, for the hero kicker.
     *
     * The third argument of get() is alwaysreturnhidden, and it stays true: an anonymous
     * visitor of a public course must read the name under forcelogin, and
     * discoverability::is_public() already refuses a public course under an unlisted
     * category, so nothing reaches here that the visitor may not be told.
     *
     * The category guard below backs up redirector::is_ghosted(), which request::handle()
     * asks first: a viewer who reaches this page through a relationship with the course
     * (enrolled, awaiting a decision, staff) passes that guard and would otherwise read the
     * name of a category they must not discover. A visitor is not asked: is_public() has
     * already refused every course under an unlisted category.
     *
     * A logged-in viewer, the guest account included, is told the name of a hidden category only
     * where core would show it to them (is_uservisible(): moodle/category:viewhiddencategories),
     * since alwaysreturnhidden hands this method the hidden one too; enrolment in the course does
     * not reveal the hidden category above it. The visitor keeps the reasoning above: a public
     * course has no hidden category on its path.
     *
     * @return string|null The name, or null when the category cannot be read or must not be named.
     */
    public function category_name(): ?string {
        $category = \core_course_category::get($this->course->category, IGNORE_MISSING, true);
        if (!$category) {
            return null;
        }
        $loggedin = isloggedin() && !isguestuser();
        if ($loggedin && !category_access::is_category_discoverable((int) $this->course->category)) {
            return null;
        }
        if (isloggedin() && !$category->is_uservisible()) {
            return null;
        }
        return plaintext::format($category->name, \core\context\coursecat::instance($category->id));
    }

    /**
     * The badge grid: the stored pictures, each through the theme's own file route.
     *
     * Always the theme's route, public course or not: the picture type's own URL
     * applies the field's visibility rule, and the badge fields are visible to
     * nobody. The alternative text is the file name without its extension - what
     * the field's description tells the editor, and the one thing the editor
     * controls (the picture field has no caption).
     *
     * @return array Entries of url and alt, in grid order, plain spelling.
     */
    private function badges(): array {
        $badges = [];
        foreach ($this->values->crests as $file) {
            $badges[] = [
                'url' => publicfiles::badge_url($this->course, $file)->out(false),
                'alt' => publicfiles::badge_alt($file->get_filename()),
            ];
        }
        return $badges;
    }

    /**
     * The presentation video, embedded by core's media manager, or null.
     *
     * The same check the course form made decides again here, so an address a
     * later change of the enabled players stopped embedding renders nothing
     * rather than a bare link. The player's own markup arrives as HTML for a
     * triple stash, sized by the stylesheet's 16:9 box: whichever enabled player
     * takes the address first (Video.JS by default, which also plays YouTube, or
     * the YouTube and Vimeo players' iframes). The caption follows the model, and
     * a held event shows the same address as its recording.
     *
     * The caption is also the frame's title, on purpose: the YouTube and Vimeo
     * players escape the name they are given with s() and then print it through
     * a double stash ({@see \media_youtube_plugin::embed_external()}), so a course
     * name holding an ampersand would read "&amp;" to a screen reader. The caption
     * has none, and it says what the frame holds.
     *
     * @param \core\context\course $context The course context.
     * @param bool $isheld Whether the event was held.
     * @return array|null Keys html, caption and host (the address's host name, plain spelling).
     */
    private function video(\core\context\course $context, bool $isheld): ?array {
        $url = $this->values->videourl;
        if ($url === null || !after_form_validation::embeddable($url)) {
            return null;
        }
        if ($isheld) {
            $caption = get_string('landing_videorecording', self::COMPONENT);
        } else if ($this->is_event()) {
            $caption = get_string('landing_videoevent', self::COMPONENT);
        } else {
            $caption = get_string('landing_videocourse', self::COMPONENT);
        }
        $html = \core_media_manager::instance()->embed_url(new \moodle_url($url), $caption);
        return [
            'html' => $html,
            'caption' => $caption,
            'host' => preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)),
        ];
    }

    /**
     * The course image URL (first overview file), safe for a style attribute.
     *
     * On a public course the image goes through the theme's own file route,
     * whoever is looking: core's course/overviewfiles answers a visitor with
     * a redirect to the login page under forcelogin, and a public page is the
     * same page for everybody. Otherwise, core's cached course image URL.
     *
     * The template prints the URL into a style attribute, which the double stash
     * does not protect, so a URL {@see styleurl::safe()} refuses is dropped and
     * the hero shows no image; the styleurl class says why and what it costs.
     *
     * @return string|null The URL, or null when the course has no image.
     */
    public function hero_image_url(): ?string {
        if ($this->ispublic) {
            $file = publicfiles::hero_file($this->course);
            $url = ($file === null) ? null : publicfiles::hero_url($this->course, $file)->out(false);
        } else {
            $url = \core_course\external\course_summary_exporter::get_course_image($this->course);
        }
        if (!$url) {
            return null;
        }
        $safe = styleurl::safe((string) $url);
        return ($safe === '') ? null : $safe;
    }

    /**
     * The course summary as final HTML (the canonical core rendering path).
     *
     * On a public course the summary is cleaned, whoever is looking. noclean
     * skips HTMLPurifier unless the site sets forceclean - it bypasses even the
     * trusted-author gate, because format_text() consults trust only when the
     * flag is left null - and moodle/course:update is RISK_XSS and CAP_ALLOW for
     * editing teachers. Behind login that is the accepted trust model, and the
     * non-public page keeps it; on a page served to the open internet it is
     * stored script executing same-origin.
     *
     * @param \core\context\course $context The course context.
     * @return string|null The HTML, or null when the summary is empty or blank once formatted.
     */
    public function summary_html(\core\context\course $context): ?string {
        global $CFG;
        if (trim((string) $this->course->summary) === '') {
            return null;
        }
        require_once($CFG->libdir . '/filelib.php');
        if ($this->ispublic) {
            // Embedded files go through the theme's route, the only one a visitor can fetch.
            $text = publicfiles::rewrite_summary((string) $this->course->summary, $context);
        } else {
            // Files are stored under itemid 0 but the pluginfile URL carries no itemid segment.
            $text = file_rewrite_pluginfile_urls($this->course->summary, 'pluginfile.php', $context->id, 'course', 'summary', null);
        }
        $html = format_text($text, $this->course->summaryformat, [
            'context' => $context,
            'overflowdiv' => true,
            'noclean' => !$this->ispublic,
            'para' => false,
        ]);
        // A summary that held only a [relatedcourses] shortcode, drawn in the band's place ({@see related()}), is blank.
        return html_is_blank($html) ? null : $html;
    }

    /**
     * A modal title for one enrol instance: its name, or the plugin's own name.
     *
     * @param \stdClass $instance The {enrol} instance record.
     * @param string $component The enrol plugin component for the fallback name.
     * @return string The title, plain spelling.
     */
    private function instance_title(\stdClass $instance, string $component): string {
        $context = \core\context\course::instance($this->course->id);
        $name = trim((string) $instance->name);
        return ($name !== '') ? $this->plain($name, $context) : get_string('pluginname', $component);
    }

    /**
     * Format an admin-set name for a double-stash sink (which escapes for itself).
     *
     * @param string $value The stored value.
     * @param \core\context\course $context The course context.
     * @return string The plain spelling.
     */
    private function plain(string $value, \core\context\course $context): string {
        return plaintext::format($value, $context);
    }
}
