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
 * Theme Dimensions - The calendar page: the server-drawn shell and the client's first answer.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use theme_dimensions\local\calendar\blocks;
use theme_dimensions\local\calendar\editing;
use theme_dimensions\local\calendar\source\event_courses;
use theme_dimensions\local\calendar\keys;
use theme_dimensions\local\calendar\kinds;
use theme_dimensions\local\calendar\page;
use theme_dimensions\local\calendar\range;
use theme_dimensions\local\calendar\publiccache;
use theme_dimensions\local\calendar\state;
use theme_dimensions\local\calendar\trails;
use theme_dimensions\local\calendar\visitor;
use theme_dimensions\local\calendar\window;
use theme_dimensions\local\card\boost_union;
use theme_dimensions\local\landingfields;
use theme_dimensions\local\plaintext;
use theme_dimensions\local\programs\states as programs_states;
use theme_dimensions\local\trail\progress;
use theme_dimensions\route\controller\calendar_public;

/**
 * The calendar page as theme_dimensions/calendar_page draws it.
 *
 * Two layers in one template. The server's layer works without JavaScript: the toolbar's previous, next and today
 * are links, the key chips, the category and the "More" filters are one GET form, and the month's items are a
 * plain agenda grouped by day under a notice. The client's layer is the mount node of
 * `calendar/Calendar`, whose props embed the range's answer for the month grid ({@see range::answer()}, computed
 * once by {@see page::handle()}), so the first paint asks for nothing; the component hides the server's layer
 * when it has drawn its own.
 *
 * Every text in the props is in the plain spelling (the answer's own, {@see plaintext::format()}), for the
 * client's textContent; the template's double stashes escape the server's layer once.
 *
 * In the week view ({@see page::VIEW_WEEK}) the window is the week's seven days: the toolbar's links move by the week
 * and the agenda lists the week's days. The view switch is one link per view.
 *
 * For an account the props carry core's editing answers ({@see editing}: "New event", the form's context) and the
 * page's footer links core's iCal export where core's calendar offers it.
 *
 * In its visitor mode ({@see page::handle()}'s public calendar) the page draws the visitor's two keys and nothing that
 * needs a session or a login: no category, no "More" filters, no editing and no export, and the mount names the
 * visitor's shell, {@see COMPONENT_PUBLIC}, whose props carry no tree, no field options and no editing answers.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class calendar_page implements renderable, templatable {
    /** @var string The component the mount node names. */
    public const COMPONENT = '@moodle/lms/theme_dimensions/calendar/Calendar';

    /** @var string The component a visitor's mount node names: the visitor's shell, which reaches nothing of a session. */
    public const COMPONENT_PUBLIC = '@moodle/lms/theme_dimensions/calendar/PublicCalendar';

    /** @var string[] The strings the client reads, handed to it with the page so its first paint asks for none. */
    public const STRINGS = [
        'calendar_actiononly',
        'calendar_allday',
        'calendar_alsoin',
        'calendar_alsoinprogram',
        'calendar_alsointrail',
        'calendar_barlabel',
        'calendar_category',
        'calendar_categoryall',
        'calendar_categorycourses',
        'calendar_categorynone',
        'calendar_categorysearch',
        'calendar_categorysearchplaceholder',
        'calendar_categorytree',
        'calendar_chip',
        'calendar_city',
        'calendar_cityany',
        'calendar_clearall',
        'calendar_close',
        'calendar_colourby',
        'calendar_colourbycategory',
        'calendar_colourbykey',
        'calendar_colourbyorigin',
        'calendar_course',
        'calendar_coursepage',
        'calendar_dayempty',
        'calendar_dayitems_many',
        'calendar_dayitems_none',
        'calendar_dayitems_one',
        'calendar_daylabel',
        'calendar_daytoday',
        'calendar_delete',
        'calendar_descriptionloading',
        'calendar_edit',
        'calendar_eventpage',
        'calendar_filtercount',
        'calendar_filtersome',
        'calendar_guideafter',
        'calendar_guideahead',
        'calendar_guidealerts_many',
        'calendar_guidealerts_one',
        'calendar_guideattempts_many',
        'calendar_guideattempts_one',
        'calendar_guideattemptsnone',
        'calendar_guideattemptssome',
        'calendar_guideback',
        'calendar_guidebar',
        'calendar_guidebefore',
        'calendar_guidecategory',
        'calendar_guideclashes',
        'calendar_guideclashhost',
        'calendar_guideclashroom',
        'calendar_guideconflicts_many',
        'calendar_guideconflicts_one',
        'calendar_guidecount_many',
        'calendar_guidecount_one',
        'calendar_guideearlier',
        'calendar_guideemptyclear',
        'calendar_guideemptyfiltered',
        'calendar_guideemptytext',
        'calendar_guideemptytitle',
        'calendar_guideended',
        'calendar_guideentered_many',
        'calendar_guideentered_one',
        'calendar_guideenterednone',
        'calendar_guideenteredsome',
        'calendar_guidegroup',
        'calendar_guidegroupcategory',
        'calendar_guidegroupcourse',
        'calendar_guidegrouphost',
        'calendar_guidegrouproom',
        'calendar_guidehintahead',
        'calendar_guidehintback',
        'calendar_guidein',
        'calendar_guidelater',
        'calendar_guidelegend',
        'calendar_guidelegendalert',
        'calendar_guidelegendbar',
        'calendar_guidelegendconflict',
        'calendar_guidelegenddeadline',
        'calendar_guidelegendlive',
        'calendar_guidelegendnow',
        'calendar_guidelegendroom',
        'calendar_guidelive',
        'calendar_guideliveannounce',
        'calendar_guidelivesince',
        'calendar_guidelivestale',
        'calendar_guideloadall',
        'calendar_guidemine',
        'calendar_guidenohost',
        'calendar_guidenoroom',
        'calendar_guidenotrunning',
        'calendar_guidenow',
        'calendar_guidenowat',
        'calendar_guidenowon',
        'calendar_guideoffroom',
        'calendar_guideoffschedule',
        'calendar_guidepresent_many',
        'calendar_guidepresent_one',
        'calendar_guidepresentsome',
        'calendar_guideroomcloses',
        'calendar_guideroomcontacts',
        'calendar_guideroomjoin',
        'calendar_guideroomkindmeet',
        'calendar_guideroomkindplace',
        'calendar_guideroomkindzoom',
        'calendar_guideroomloading',
        'calendar_guideroomopen',
        'calendar_guideroomopens',
        'calendar_guideroomprovider',
        'calendar_guideroomsince',
        'calendar_guidescheduled',
        'calendar_guideshared_many',
        'calendar_guideshared_one',
        'calendar_guideshouldbelive',
        'calendar_guideshowing',
        'calendar_guideshowingtoday',
        'calendar_guidesite',
        'calendar_guidesiteandmine',
        'calendar_guidestep',
        'calendar_guidetime',
        'calendar_guidezoom',
        'calendar_guidezoom24h',
        'calendar_guidezoom3h',
        'calendar_guidezoom5h',
        'calendar_guidezoomunknown',
        'calendar_hoursbox',
        'calendar_join_free',
        'calendar_join_key',
        'calendar_join_open',
        'calendar_key_activity',
        'calendar_key_category',
        'calendar_key_course',
        'calendar_key_group',
        'calendar_key_open',
        'calendar_key_other',
        'calendar_key_site',
        'calendar_key_user',
        'calendar_kind_assessment',
        'calendar_kind_other',
        'calendar_kind_presence',
        'calendar_kind_videoconference',
        'calendar_kindprogram',
        'calendar_kinds',
        'calendar_kinds_all',
        'calendar_kindshint',
        'calendar_modality',
        'calendar_model',
        'calendar_modelpage',
        'calendar_moreaction',
        'calendar_morefilters',
        'calendar_morelabel',
        'calendar_newevent',
        'calendar_neweventat',
        'calendar_neweventon',
        'calendar_nextday',
        'calendar_nextmonth',
        'calendar_nextweek',
        'calendar_open',
        'calendar_origin',
        'calendar_origin_all',
        'calendar_originhint',
        'calendar_overdue',
        'calendar_overlapmark',
        'calendar_overlaps',
        'calendar_participants_many',
        'calendar_participants_one',
        'calendar_place',
        'calendar_prevday',
        'calendar_prevmonth',
        'calendar_prevweek',
        'calendar_programattendance',
        'calendar_programattendancerecord',
        'calendar_programcompletedon',
        'calendar_programcountmany',
        'calendar_programcountone',
        'calendar_programcredits',
        'calendar_programcreditsrecord',
        'calendar_programdue',
        'calendar_programduetag',
        'calendar_programnodates',
        'calendar_programnodatesdone',
        'calendar_programnodatestype',
        'calendar_programnotcourse',
        'calendar_programpage',
        'calendar_programpending',
        'calendar_programposition',
        'calendar_programprogress',
        'calendar_programs',
        'calendar_programstatus_completed',
        'calendar_programstatus_failed',
        'calendar_programstatus_future',
        'calendar_programstatus_overdue',
        'calendar_programstep',
        'calendar_programtoggle',
        'calendar_programtruncated',
        'calendar_programwaitsset',
        'calendar_programwaitssetany',
        'calendar_programwaitsstep',
        'calendar_programwaitsstepany',
        'calendar_recursive',
        'calendar_removefilter',
        'calendar_selectall',
        'calendar_span',
        'calendar_timed',
        'calendar_title',
        'calendar_today',
        'calendar_trail',
        'calendar_trailall',
        'calendar_trailcollapseall',
        'calendar_trailcountmany',
        'calendar_trailcountone',
        'calendar_trailcourse',
        'calendar_trailcoursedates',
        'calendar_trailcoursestep',
        'calendar_trailearlier',
        'calendar_trailenrolled',
        'calendar_trailexpandall',
        'calendar_trailexpected',
        'calendar_trailfrom',
        'calendar_trailheading',
        'calendar_traillater',
        'calendar_traillegendlink',
        'calendar_traillegendmilestone',
        'calendar_trailmine',
        'calendar_trailmonths',
        'calendar_trailnodates',
        'calendar_trailnotenrolled',
        'calendar_trailopenchip',
        'calendar_trailopenfull',
        'calendar_trailorprogram',
        'calendar_trailorprogramall',
        'calendar_trailpage',
        'calendar_trailposition',
        'calendar_trailprogress',
        'calendar_trails',
        'calendar_trailsempty',
        'calendar_trailshow',
        'calendar_trailstruncated',
        'calendar_trailtoggle',
        'calendar_trailzoom',
        'calendar_trailzoomday',
        'calendar_trailzoommonth',
        'calendar_trailzoomweek',
        'calendar_truncated',
        'calendar_truncatedpublic',
        'calendar_until',
        'calendar_view',
        'calendar_viewday',
        'calendar_viewguide',
        'calendar_viewmonth',
        'calendar_viewtrail',
        'calendar_viewweek',
        'calendar_weekempty',
        'calendar_when',
        'calendar_withsub',
        'category_cta_review',
        'landing_trail_coursecount',
        'landing_trail_onecourse',
        'landing_trail_startson',
        'landing_trail_state_closed',
        'landing_trail_state_current',
        'landing_trail_state_done',
        'landing_trail_state_late',
        'landing_trail_state_locked',
        'landing_trail_state_notrequired',
        'landing_trail_state_upcoming',
        'landing_trail_whenjoin',
    ];

    /** @var string The month, YYYY-MM. */
    private string $month;

    /** @var string Today in the viewer's timezone, YYYY-MM-DD. */
    private string $today;

    /** @var int The weekday a week begins on, 0 for Sunday. */
    private int $firstday;

    /** @var string The viewer's timezone, as core_date names it. */
    private string $timezone;

    /** @var window The month grid's days. */
    private window $window;

    /** @var array The range's answer for the window. */
    private array $answer;

    /** @var state What the page shows. */
    private state $state;

    /** @var array The categories the picker offers. */
    private array $tree;

    /** @var string The day the drawer opens on, YYYY-MM-DD, inside the window; '' for none. */
    private string $day;

    /** @var bool Whether the page is drawn for a visitor who is not logged in: the public calendar. */
    private bool $visitor;

    /**
     * @var string The view, page::VIEW_MONTH, page::VIEW_WEEK, page::VIEW_DAY, page::VIEW_TRAIL or page::VIEW_GUIDE.
     *
     * The day view is the client's alone (a phone's): its window is the day's month grid and the
     * no-JavaScript layer draws that month, so only the props carry it.
     */
    private string $view;

    /** @var string The week's first day, YYYY-MM-DD, in the week view; '' in the month view. */
    private string $week;

    /** @var array|null The Trilhas view's answer ({@see \theme_dimensions\local\calendar\trails::answer()}), or null. */
    private ?array $trails;

    /** @var int The one trail the Trilhas view keeps, 0 for every trail. */
    private int $trailid;

    /** @var bool Whether the Trilhas view keeps only the viewer's own trails. */
    private bool $mine;

    /** @var string The Trilhas timeline's zoom, {@see page::ZOOM_WEEK} or {@see page::ZOOM_MONTH}; '' for days. */
    private string $zoom;

    /** @var string The Guide's zoom, {@see page::GUIDE_ZOOM_SHORT} or {@see page::GUIDE_ZOOM_DAY}; '' for five hours. */
    private string $guidezoom;

    /** @var string The Guide's rows, {@see page::GROUP_CATEGORY} or {@see page::GROUP_COURSE}; '' for the default. */
    private string $group;

    /** @var bool Whether the viewer holds the Guide's capability: their default rows are by category. */
    private bool $holder;

    /**
     * Hold what the page draws; {@see page::handle()} computes every part.
     *
     * @param string $month The month, YYYY-MM.
     * @param string $today Today in the viewer's timezone, YYYY-MM-DD.
     * @param int $firstday The weekday a week begins on, 0 for Sunday.
     * @param string $timezone The viewer's timezone, as core_date names it.
     * @param window $window The month grid's days.
     * @param array $answer The range's answer for the window.
     * @param state $state What the page shows.
     * @param array $tree The categories the picker offers ({@see \theme_dimensions\local\calendar\tree}).
     * @param string $day The day the drawer opens on, kept by {@see page::day_from_request()}; '' for none.
     * @param bool $visitor Whether the page is the public calendar, drawn for a visitor.
     * @param string $view The view, {@see page::VIEW_MONTH}, {@see page::VIEW_WEEK}, {@see page::VIEW_DAY},
     *   {@see page::VIEW_TRAIL} (kept only for an account with a Trilhas answer) or {@see page::VIEW_GUIDE} (kept only
     *   for an account, with its day).
     * @param string $week The week's first day in the week view ({@see page::week_from_request()}); '' in the month's.
     * @param array|null $trails The Trilhas view's answer in that view, else null.
     * @param int $trailid The one trail the Trilhas view keeps, 0 for every trail.
     * @param bool $mine Whether the Trilhas view keeps only the viewer's own trails.
     * @param string $zoom The timeline's zoom: the Trilhas view's ({@see page::zoom_from_request()}), '' for days; in the
     *   Guide the Guide's ({@see page::guide_zoom_from_request()}), '' for five hours.
     * @param string $group The Guide's rows ({@see page::group_from_request()}); '' for the viewer's default.
     * @param bool $holder Whether the viewer holds the Guide's capability
     *   ({@see \theme_dimensions\local\calendar\scope::guide_holder()}).
     */
    public function __construct(
        string $month,
        string $today,
        int $firstday,
        string $timezone,
        window $window,
        array $answer,
        state $state,
        array $tree,
        string $day = '',
        bool $visitor = false,
        string $view = page::VIEW_MONTH,
        string $week = '',
        ?array $trails = null,
        int $trailid = 0,
        bool $mine = false,
        string $zoom = '',
        string $group = '',
        bool $holder = false
    ) {
        $this->month = $month;
        $this->today = $today;
        $this->firstday = $firstday;
        $this->timezone = $timezone;
        $this->window = $window;
        $this->answer = $answer;
        $this->state = $state;
        $this->tree = $tree;
        $this->day = $day;
        $this->visitor = $visitor;
        $this->week = $view === page::VIEW_WEEK ? $week : '';
        $this->view = $this->week !== '' ? page::VIEW_WEEK : page::VIEW_MONTH;
        if ($view === page::VIEW_DAY && $day !== '') {
            $this->view = page::VIEW_DAY;
        }
        $this->trails = !$visitor && $view === page::VIEW_TRAIL ? $trails : null;
        if ($this->trails !== null) {
            $this->view = page::VIEW_TRAIL;
        }
        if (!$visitor && $view === page::VIEW_GUIDE && $day !== '') {
            $this->view = page::VIEW_GUIDE;
        }
        $this->trailid = $trailid;
        $this->mine = $mine;
        $guide = $this->view === page::VIEW_GUIDE;
        $this->zoom = !$guide && in_array($zoom, [page::ZOOM_WEEK, page::ZOOM_MONTH], true) ? $zoom : '';
        $this->guidezoom = $guide && in_array($zoom, [page::GUIDE_ZOOM_SHORT, page::GUIDE_ZOOM_DAY], true) ? $zoom : '';
        $this->holder = !$visitor && $holder;
        // Host and Room read the lenses, a holder's alone: anybody else's address names their default.
        $known = in_array($group, page::GROUPS, true);
        $this->group = $known && ($this->holder || !in_array($group, page::HOLDER_GROUPS, true)) ? $group : '';
    }

    /**
     * The name of a key, as the chips print it.
     *
     * @param string $key One of keys::ALL.
     * @return string
     */
    public static function key_label(string $key): string {
        return match ($key) {
            keys::SITE => get_string('calendar_key_site', 'theme_dimensions'),
            keys::CATEGORY => get_string('calendar_key_category', 'theme_dimensions'),
            keys::COURSE => get_string('calendar_key_course', 'theme_dimensions'),
            keys::GROUP => get_string('calendar_key_group', 'theme_dimensions'),
            keys::USER => get_string('calendar_key_user', 'theme_dimensions'),
            keys::ACTIVITY => get_string('calendar_key_activity', 'theme_dimensions'),
            keys::OPEN => get_string('calendar_key_open', 'theme_dimensions'),
            default => get_string('calendar_key_other', 'theme_dimensions'),
        };
    }

    /**
     * The month after or before this one.
     *
     * @param string $month YYYY-MM.
     * @param int $offset Whole months.
     * @return string YYYY-MM.
     */
    public static function month_at(string $month, int $offset): string {
        $first = \DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01', new \DateTimeZone('UTC'));
        return $first->modify(($offset >= 0 ? '+' : '') . $offset . ' months')->format('Y-m');
    }

    /**
     * Where an item leads: its own page, else its course's page, else the site's home.
     *
     * The no-JavaScript agenda's link, and the client's fallback (model.ts itemHref()): with JavaScript an item
     * opens the event popover, and this address stays the item's href for a middle click or a copied link. One rule
     * with the upcoming block's: {@see blocks::item_url()}, which refuses anything but an http(s) address.
     *
     * @param array $item A range item.
     * @param array $courses The answer's courses, keyed by id.
     * @return string The address.
     */
    public static function item_url(array $item, array $courses): string {
        return blocks::item_url($item, $courses);
    }

    /**
     * The option lines of one of the course select fields, as the "More" panel offers them.
     *
     * @param string $shortname The field.
     * @return array[] ['value' => int, 'label' => string] each.
     */
    private static function options(string $shortname): array {
        $options = [];
        foreach (landingfields::option_lines($shortname) ?? [] as $index => $line) {
            if (!landingfields::hides_option($shortname, $index + 1)) {
                $options[] = ['value' => $index + 1, 'label' => plaintext::format($line)];
            }
        }
        return $options;
    }

    /**
     * The cities the "More" panel offers: those of the courses the answer names, and the one kept.
     *
     * @return string[] Sorted.
     */
    private function cities(): array {
        $cities = [];
        foreach ($this->answer['courses'] as $course) {
            if ($course['city'] !== '') {
                $cities[$course['city']] = true;
            }
        }
        if ($this->state->city !== '') {
            $cities[$this->state->city] = true;
        }
        $cities = array_keys($cities);
        \core_collator::asort($cities);
        return array_values($cities);
    }

    /**
     * The client's props: everything it draws its first paint from.
     *
     * @return array
     */
    public function props(): array {
        if ($this->visitor) {
            return [
                'month' => $this->month,
                'view' => $this->view,
                'week' => $this->week,
                'day' => $this->day,
                'today' => $this->today,
                'now' => time(),
                'firstday' => $this->firstday,
                'timezone' => $this->timezone,
                'answer' => $this->answer,
                'keys' => visitor::on($this->state->on()),
                'modalities' => self::options(landingfields::SHORTNAME_MODALITY),
                'models' => self::options(landingfields::SHORTNAME_MODEL),
                'urls' => [
                    'page' => page::url()->out(false),
                    'home' => (new \core\url('/'))->out(false),
                    // Each half's address under its current token, completed by the client with /{from}/{to}.
                    'events' => calendar_public::prefix(
                        publiccache::EVENTS,
                        publiccache::token(publiccache::EVENTS),
                        current_language()
                    ),
                    'courses' => calendar_public::prefix(
                        publiccache::COURSES,
                        publiccache::token(publiccache::COURSES),
                        current_language()
                    ),
                ],
            ];
        }
        return [
            'month' => $this->month,
            'view' => $this->view,
            'week' => $this->week,
            'day' => $this->day,
            'today' => $this->today,
            'now' => time(),
            'firstday' => $this->firstday,
            'timezone' => $this->timezone,
            'answer' => $this->answer,
            'state' => $this->state->to_array(),
            'tree' => $this->tree,
            'options' => [
                'model' => self::options(landingfields::SHORTNAME_MODEL),
                'modality' => self::options(landingfields::SHORTNAME_MODALITY),
                'city' => $this->cities(),
            ],
            'urls' => [
                'page' => page::url()->out(false),
                'home' => (new \core\url('/'))->out(false),
            ],
            // The Trilhas view offered while trails are available, its answer in that view only; the trail, the
            // viewer's-own filter and the zoom are navigation, like the view. `covers` is Boost Union's card view
            // image setting: off, the step's popover draws no cover, and the answer carries no image.
            'trails' => [
                'offered' => page::trails_offered(),
                'answer' => $this->trails,
                'trail' => $this->trailid,
                'program' => $this->trailid > 0 ? 0 : page::program_from_request(),
                'mine' => $this->mine,
                'zoom' => $this->zoom,
                'icons' => self::fold_icons(),
                'covers' => boost_union::show_images(boost_union::VIEW_CARD),
            ],
            // The Guide view offered to an account while the site offers it; its rows and its zoom are navigation, like
            // the view, and read the shown day's answer above. The rows the address names, '' for the default, which is
            // by category for a holder of the Guide's capability and by course for anybody else.
            'guide' => [
                'offered' => page::guide_offered(),
                'group' => $this->group,
                'zoom' => $this->guidezoom,
                'holder' => $this->holder,
            ],
            // Core's own answers ({@see editing}): whether core's calendar shows this viewer "New event", and the
            // context and the course core's site calendar hands its event form.
            'edits' => [
                'create' => editing::create(),
                'context' => editing::form_context(),
                'course' => (int) SITEID,
            ],
        ];
    }

    /**
     * Core's course-section chevrons for the Trilhas view's fold, rendered here so the client draws core's own toggle
     * (`btn-icon icons-collapse-expand`): the expanded glyph and the collapsed one in each direction, decorative (no
     * alternative text: the button carries the name).
     *
     * @return array ['expanded', 'collapsed', 'collapsedrtl'], each the icon's HTML.
     */
    private static function fold_icons(): array {
        global $PAGE;
        $output = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        return [
            'expanded' => $output->render(new \pix_icon('t/expandedchevron', '')),
            'collapsed' => $output->render(new \pix_icon('t/collapsedchevron', '')),
            'collapsedrtl' => $output->render(new \pix_icon('t/collapsedchevron_rtl', '')),
        ];
    }

    /**
     * The shown span's items as an agenda: each item once, under the first day of the span it touches.
     *
     * The span is the month's own days (the neighbours' days are the grid's padding), or in the week view the whole
     * window, the week's seven days.
     *
     * @return array[] One entry per day that has items: ['label', 'items' => [['name', 'url', 'when', 'key', 'keylabel']]].
     */
    private function agenda(): array {
        $timezone = \core_date::get_user_timezone_object();
        $courses = [];
        foreach ($this->answer['courses'] as $course) {
            $courses[$course['id']] = $course;
        }
        $days = [];
        foreach ($this->answer['events'] as $item) {
            $start = $item['timestart'];
            $last = $start + max(0, $item['timeduration'] - 1);
            $first = max($this->window->day_index($start), 0);
            $end = $this->window->day_index($last);
            $index = null;
            for ($i = $first; $i <= $end; $i++) {
                if ($this->week !== '' || str_starts_with($this->window->days[$i], $this->month)) {
                    $index = $i;
                    break;
                }
            }
            if ($index === null || $last < $this->window->tstart || $start > $this->window->tend) {
                continue;
            }
            // An index is clamped to the window: an item that reaches past its edge also has a day outside it.
            $isclipped = $start < $this->window->tstart || $last > $this->window->tend;
            $multiday = $first !== $end || $isclipped || $item['source'] === event_courses::SOURCE;
            if ($multiday) {
                $when = get_string('calendar_span', 'theme_dimensions', (object) [
                    'from' => userdate($start, get_string('strftimedateshort', 'langconfig')),
                    'to' => userdate($last, get_string('strftimedateshort', 'langconfig')),
                ]);
            } else {
                $when = userdate($start, get_string('strftimetime', 'langconfig'));
            }
            $days[$index][] = [
                'name' => $item['name'],
                'url' => self::item_url($item, $courses),
                'when' => $when,
                'key' => $item['key'],
                'keylabel' => self::key_label($item['key']),
            ];
        }
        ksort($days);
        $agenda = [];
        foreach ($days as $index => $items) {
            $midnight = \DateTimeImmutable::createFromFormat('!Y-m-d', $this->window->days[$index], $timezone);
            $agenda[] = [
                'label' => userdate($midnight->getTimestamp(), get_string('strftimedaydate', 'langconfig')),
                'items' => $items,
            ];
        }
        return $agenda;
    }

    /**
     * What the toolbar draws for the view: the caption, "Today", previous and next, and the view switch's links.
     *
     * In the week view the caption is the week's span and the links move by the week; in the month and Trilhas views
     * by the month; in the Guide the caption is the day and the links move by the day, keeping its rows and zoom.
     * Every link carries the state (or the visitor's keys), never the open day: the server's layer opens no drawer.
     *
     * @param array $query The address parameters naming the state or the keys.
     * @return array The toolbar's part of the context.
     */
    private function toolbar(array $query): array {
        $timezone = \core_date::get_user_timezone_object();
        $todayweek = page::week_start($this->today, $this->firstday);
        $weekof = page::week_start(page::opening_day($this->month), $this->firstday);
        $weekparams = static fn(string $week): array => [page::PARAM_VIEW => page::VIEW_WEEK, page::PARAM_WEEK => $week];
        $trailview = $this->view === page::VIEW_TRAIL;
        $trailparams = fn(string $month): array => page::trail_params(
            $month,
            $this->trailid,
            $this->mine,
            $this->zoom,
            $this->trailid > 0 ? 0 : page::program_from_request()
        );
        $guideview = $this->view === page::VIEW_GUIDE;
        $guidedefault = page::guide_default_group($this->holder);
        $guideparams = fn(string $day): array => page::guide_params($day, $this->group, $this->guidezoom, $guidedefault);
        $parts = [
            'weekview' => $this->week !== '',
            'week' => $this->week,
            'monthview' => $this->week === '' && !$trailview && !$guideview,
            'trailview' => $trailview,
            'trailsoffered' => !$this->visitor && page::trails_offered(),
            'guideview' => $guideview,
            'guideoffered' => !$this->visitor && page::guide_offered(),
            'day' => $this->day,
            'monthurl' => page::url([state::PARAM_MONTH => $this->month] + $query)->out(false),
            'weekurl' => page::url($weekparams($this->week !== '' ? $this->week : $weekof) + $query)->out(false),
            'trailurl' => page::url(page::trail_params($this->month) + $query)->out(false),
            'guideurl' => page::url(page::guide_params($guideview ? $this->day : page::opening_day($this->month)) + $query)
                ->out(false),
        ];
        if ($guideview) {
            $utc = new \DateTimeZone('UTC');
            $shifted = fn(int $days): string => \DateTimeImmutable::createFromFormat('!Y-m-d', $this->day, $utc)
                ->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
            return $parts + [
                'caption' => userdate(
                    \DateTimeImmutable::createFromFormat('!Y-m-d', $this->day, $timezone)->getTimestamp(),
                    get_string('strftimedaydate', 'langconfig')
                ),
                'todayurl' => page::url($guideparams($this->today) + $query)->out(false),
                'prevurl' => page::url($guideparams($shifted(-1)) + $query)->out(false),
                'nexturl' => page::url($guideparams($shifted(1)) + $query)->out(false),
            ];
        }
        if ($trailview) {
            return $parts + [
                'caption' => userdate(
                    \DateTimeImmutable::createFromFormat('!Y-m-d', $this->month . '-01', $timezone)->getTimestamp(),
                    get_string('strftimemonthyear', 'langconfig')
                ),
                'todayurl' => page::url($trailparams(substr($this->today, 0, 7)) + $query)->out(false),
                'prevurl' => page::url($trailparams(self::month_at($this->month, -1)) + $query)->out(false),
                'nexturl' => page::url($trailparams(self::month_at($this->month, 1)) + $query)->out(false),
            ];
        }
        if ($this->week === '') {
            return $parts + [
                'caption' => userdate(
                    \DateTimeImmutable::createFromFormat('!Y-m-d', $this->month . '-01', $timezone)->getTimestamp(),
                    get_string('strftimemonthyear', 'langconfig')
                ),
                'todayurl' => page::url([state::PARAM_MONTH => substr($this->today, 0, 7)] + $query)->out(false),
                'prevurl' => page::url([state::PARAM_MONTH => self::month_at($this->month, -1)] + $query)->out(false),
                'nexturl' => page::url([state::PARAM_MONTH => self::month_at($this->month, 1)] + $query)->out(false),
            ];
        }
        [$from, $to] = page::week($this->week);
        $at = static fn(string $day): int => \DateTimeImmutable::createFromFormat('!Y-m-d', $day, $timezone)->getTimestamp();
        $utc = new \DateTimeZone('UTC');
        $shifted = static fn(int $days): string => \DateTimeImmutable::createFromFormat('!Y-m-d', $from, $utc)
            ->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
        return $parts + [
            'caption' => get_string('calendar_span', 'theme_dimensions', (object) [
                'from' => userdate($at($from), get_string('strftimedateshort', 'langconfig')),
                'to' => userdate($at($to), get_string('strftimedate', 'langconfig')),
            ]),
            'todayurl' => page::url($weekparams($todayweek) + $query)->out(false),
            'prevurl' => page::url($weekparams($shifted(-7)) + $query)->out(false),
            'nexturl' => page::url($weekparams($shifted(7)) + $query)->out(false),
        ];
    }

    /**
     * The Trilhas view's trails as a list, for the server's layer: each trail with its steps and their dates.
     *
     * @return array[] ['name', 'url', 'kind' (the kind's label), 'progress' (or null), 'truncated' (a program with
     *   steps past its cap), 'steps' => [['heading', 'name', 'url', 'when', 'state' (or null)]]]: a step with a heading
     *   is a program's set heading, with no name or link.
     */
    private function trail_list(): array {
        $format = get_string('strftimedateshort', 'langconfig');
        $list = [];
        foreach ($this->trails['trails'] ?? [] as $trail) {
            $steps = [];
            $groups = array_column($trail['groups'], null, 'key');
            $heading = '';
            foreach ($trail['steps'] as $step) {
                // A program's step under a set is preceded, once, by the set's heading and its rule.
                $group = $groups[$step['group']] ?? null;
                if ($group !== null && $step['group'] !== $heading) {
                    $steps[] = [
                        'heading' => $group['rule'] !== '' ? $group['label'] . ': ' . $group['rule'] : $group['label'],
                        'name' => '',
                        'url' => '',
                        'when' => '',
                        'state' => null,
                    ];
                }
                $heading = $step['group'];
                $steps[] = [
                    'heading' => '',
                    'name' => $step['name'],
                    'url' => $step['url'],
                    'when' => self::step_when($step['start'], $step['end'], $format),
                    'state' => self::state_label($step['state']),
                ];
            }
            $program = $trail['kind'] === trails::PROGRAM;
            $progressstring = $program ? 'calendar_programprogress' : 'calendar_trailprogress';
            $list[] = [
                'name' => $trail['name'],
                'url' => $trail['url'],
                'kind' => get_string($program ? 'calendar_kindprogram' : 'calendar_trail', 'theme_dimensions'),
                'progress' => $trail['enrolled'] ? get_string($progressstring, 'theme_dimensions', (object) [
                    'done' => $trail['done'],
                    'count' => count($trail['steps']),
                ]) : null,
                'steps' => $steps,
                'truncated' => !empty($trail['stepstruncated']),
            ];
        }
        return $list;
    }

    /**
     * A step's state as its tag reads, or null for a reader who is not a learner of the trail.
     *
     * @param string $state One of the progress states, or ''.
     * @return string|null
     */
    private static function state_label(string $state): ?string {
        return match ($state) {
            progress::DONE => get_string('landing_trail_state_done', 'theme_dimensions'),
            progress::CURRENT => get_string('landing_trail_state_current', 'theme_dimensions'),
            progress::LATE => get_string('landing_trail_state_late', 'theme_dimensions'),
            progress::LOCKED => get_string('landing_trail_state_locked', 'theme_dimensions'),
            programs_states::NOTREQUIRED => get_string('landing_trail_state_notrequired', 'theme_dimensions'),
            programs_states::CLOSED => get_string('landing_trail_state_closed', 'theme_dimensions'),
            progress::UPCOMING => get_string('landing_trail_state_upcoming', 'theme_dimensions'),
            default => null,
        };
    }

    /**
     * A step's dates in one line: its span, "From" an open start, "Until" an end alone, or nothing.
     *
     * @param int $start When the step opens, 0 for unset.
     * @param int $end When it closes, 0 for an open window.
     * @param string $format The strftime format of a day.
     * @return string
     */
    public static function step_when(int $start, int $end, string $format): string {
        if ($start > 0 && $end > 0) {
            return get_string('calendar_span', 'theme_dimensions', (object) [
                'from' => userdate($start, $format),
                'to' => userdate($end, $format),
            ]);
        }
        if ($start > 0) {
            return get_string('calendar_trailfrom', 'theme_dimensions', userdate($start, $format));
        }
        return $end > 0 ? get_string('calendar_until', 'theme_dimensions', userdate($end, $format)) : '';
    }

    /**
     * The template context.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $on = $this->state->on();
        $query = $this->visitor ? visitor::query($on) : $this->state->query();
        $counts = array_fill_keys(keys::ALL, 0);
        foreach ($this->answer['events'] as $item) {
            $counts[$item['key']]++;
        }
        $keyrows = [];
        foreach ($this->visitor ? visitor::KEYS : keys::ALL as $key) {
            $keyrows[] = [
                'key' => $key,
                'label' => self::key_label($key),
                'checked' => in_array($key, $on, true),
                'count' => $counts[$key],
            ];
        }

        if ($this->visitor) {
            return $this->visitor_context($keyrows, $query);
        }

        $categories = [];
        foreach ($this->tree as $node) {
            $categories[] = [
                'id' => $node['id'],
                // A select cannot nest: the depth is drawn with non-breaking spaces, as core's own category menus do.
                'label' => str_repeat("\u{00A0}\u{00A0}", $node['depth']) . $node['name'],
                'selected' => $node['id'] === $this->state->categoryid,
            ];
        }

        $fieldoptions = static function (array $options, array $kept): array {
            return array_map(static fn(array $option): array => $option + [
                'checked' => in_array($option['value'], $kept, true),
            ], $options);
        };
        $props = $this->props();
        $filtercount = count($this->state->models) + count($this->state->modalities)
            + ($this->state->city !== '' ? 1 : 0) + ($this->state->actiononly ? 1 : 0);
        $agenda = $this->agenda();
        $traillist = $this->trail_list();

        return $this->toolbar($query) + [
            'month' => $this->month,
            'action' => page::url()->out(false),
            'clearurl' => page::url([state::PARAM_MONTH => $this->month] + (new state())->query())->out(false),
            'keys' => $keyrows,
            'categories' => $categories,
            'hascategories' => !empty($categories),
            'nocategory' => $this->state->categoryid === 0,
            'recursive' => $this->state->recursive,
            'kinds' => array_map(fn(string $kind): array => [
                'kind' => $kind,
                'label' => kinds::label($kind),
                'checked' => !in_array($kind, $this->state->kindsoff, true),
            ], kinds::ALL),
            'models' => $fieldoptions($props['options']['model'], $this->state->models),
            'modalities' => $fieldoptions($props['options']['modality'], $this->state->modalities),
            'cities' => array_map(fn(string $city): array => [
                'value' => $city,
                'selected' => $city === $this->state->city,
            ], $props['options']['city']),
            'actiononly' => $this->state->actiononly,
            'colourkey' => $this->state->colour === state::COLOUR_KEY,
            'colourorigin' => $this->state->colour === state::COLOUR_ORIGIN,
            'colourcategory' => $this->state->colour === state::COLOUR_CATEGORY,
            'filtercount' => $filtercount,
            'truncated' => !empty($this->answer['truncated']),
            'agenda' => $agenda,
            'agendaempty' => empty($agenda),
            'trails' => $traillist,
            'trailsempty' => empty($traillist),
            'trailstruncated' => !empty($this->trails['truncated']),
            'component' => self::COMPONENT,
            'props' => json_encode($props, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'exporturl' => editing::export_url(),
        ];
    }

    /**
     * The template context of the public calendar: the toolbar's links, the two chips and the agenda, nothing else.
     *
     * @param array $keyrows The chips, the visitor's two.
     * @param array $query The address parameters naming the keys ({@see visitor::query()}).
     * @return array
     */
    private function visitor_context(array $keyrows, array $query): array {
        $agenda = $this->agenda();
        return $this->toolbar($query) + [
            'visitor' => true,
            'month' => $this->month,
            'action' => page::url()->out(false),
            'keys' => $keyrows,
            'truncated' => !empty($this->answer['truncated']),
            'agenda' => $agenda,
            'agendaempty' => empty($agenda),
            'component' => self::COMPONENT_PUBLIC,
            'props' => json_encode($this->props(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        ];
    }
}
