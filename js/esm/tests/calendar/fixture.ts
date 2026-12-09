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
 * The calendar tests' data: items of the range's shape, an answer, the page's props.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {Answer, Item, Key, Props} from '../../src/calendar/model';

/**
 * Midnight UTC of a day, or an hour of it, in seconds.
 *
 * @param {string} iso The day.
 * @param {number} hour The hour, UTC.
 * @returns {number}
 */
export const at = (iso: string, hour = 0): number => Date.UTC(Number(iso.slice(0, 4)), Number(iso.slice(5, 7)) - 1,
    Number(iso.slice(8, 10)), hour) / 1000;

/**
 * An item of the range's shape.
 *
 * @param {object} fields The fields that differ from a one-hour site event.
 * @returns {object} The item.
 */
export const item = (fields: Partial<Item> & {id: number}): Item => ({
    source: 'core',
    key: 'site' as Key,
    name: `Item ${fields.id}`,
    timestart: at('2026-11-10', 9),
    timeduration: 3600,
    courseid: 0,
    categoryid: 0,
    groupid: 0,
    modulename: '',
    instance: 0,
    component: '',
    eventtype: 'site',
    location: '',
    url: `https://example.com/event/${fields.id}`,
    actionevent: false,
    action: null,
    overdue: false,
    held: false,
    ...fields,
});

/**
 * An answer holding these items.
 *
 * @param {Array} events The items.
 * @param {string} from The first day.
 * @param {string} to The last day.
 * @returns {object} The answer.
 */
export const answer = (events: Item[], from = '2026-11-01', to = '2026-12-05'): Answer => ({
    from: from,
    to: to,
    truncated: false,
    events: events,
    courses: [],
    categories: [],
    days: [],
});

/** The English strings of lang/en, for the keys the page reads. */
export const STRINGS: Record<string, string> = {
    'calendar_actiononly': 'Only what I have to do',
    'calendar_allday': 'All day',
    'calendar_barlabel': '{$a->name}, {$a->span}',
    'calendar_category': 'Course category',
    'calendar_categoryall': 'All my categories',
    'calendar_categorycourses': '{$a} courses',
    'calendar_categorynone': 'No category matches.',
    'calendar_categorysearch': 'Search categories',
    'calendar_categorysearchplaceholder': 'Category name',
    'calendar_categorytree': 'Categories',
    'calendar_chip': '{$a->name}: {$a->value}',
    'calendar_city': 'City',
    'calendar_cityany': 'All',
    'calendar_clearall': 'Clear all',
    'calendar_close': 'Close',
    'calendar_colourby': 'Colour by',
    'calendar_colourbycategory': 'Course category',
    'calendar_colourbykey': 'Event type',
    'calendar_colourbyorigin': 'Origin',
    'calendar_course': 'Course',
    'calendar_coursepage': 'Course page',
    'calendar_dayempty': 'Nothing on this day.',
    'calendar_dayitems_many': '{$a} events',
    'calendar_dayitems_none': 'no events',
    'calendar_dayitems_one': '1 event',
    'calendar_daylabel': '{$a->date}, {$a->count}',
    'calendar_daytoday': 'today',
    'calendar_delete': 'Delete',
    'calendar_descriptionloading': 'Loading the description…',
    'calendar_edit': 'Edit',
    'calendar_eventpage': 'Event page',
    'calendar_filtercount': '{$a} filters on',
    'calendar_filtersome': '{$a->on} of {$a->total}',
    'calendar_guideafter': '{$a} after',
    'calendar_guideahead': 'Show 30 minutes later',
    'calendar_guidealerts_many': '{$a} should be on air',
    'calendar_guidealerts_one': '1 should be on air',
    'calendar_guideattempts_many': '{$a} attempts in progress',
    'calendar_guideattempts_one': '1 attempt in progress',
    'calendar_guideattemptsnone': 'No attempt in progress',
    'calendar_guideattemptssome': 'Attempts in progress',
    'calendar_guideback': 'Show 30 minutes earlier',
    'calendar_guidebar': '{$a->name}, {$a->row}, {$a->span}, {$a->state}',
    'calendar_guidebefore': '{$a} before',
    'calendar_guidecategory': 'Course category: {$a}',
    'calendar_guideclashes': 'Clashes with',
    'calendar_guideclashhost': '{$a->name}: same host, {$a->host}',
    'calendar_guideclashroom': '{$a->name}: same room, {$a->room}',
    'calendar_guideconflicts_many': '{$a} conflicts',
    'calendar_guideconflicts_one': '1 conflict',
    'calendar_guidecount_many': '{$a} events',
    'calendar_guidecount_one': '1 event',
    'calendar_guideearlier': 'Earlier hours',
    'calendar_guideemptyclear': 'Clear the filters',
    'calendar_guideemptyfiltered': 'Filters are on: clearing them may show more.',
    'calendar_guideemptytext': 'Live shows, hour by hour, the sessions and deadlines of the courses you follow on the day.',
    'calendar_guideemptytitle': 'Nothing live on {$a}',
    'calendar_guideended': 'Ended',
    'calendar_guideentered_many': '{$a} people entered in the last 10 min',
    'calendar_guideentered_one': '1 person entered in the last 10 min',
    'calendar_guideenterednone': 'Nobody entered this session',
    'calendar_guideenteredsome': 'People entered in the last 10 min',
    'calendar_guidegroup': 'Group by',
    'calendar_guidegroupcategory': 'Course category',
    'calendar_guidegroupcourse': 'Course',
    'calendar_guidegrouphost': 'Host',
    'calendar_guidegrouproom': 'Room',
    'calendar_guidehintahead': '{$a->count} later in {$a->row}: show the nearest',
    'calendar_guidehintback': '{$a->count} earlier in {$a->row}: show the nearest',
    'calendar_guidein': 'In {$a} min',
    'calendar_guidelater': 'Later hours',
    'calendar_guidelegend': 'Legend',
    'calendar_guidelegendalert': 'Should be on air: on schedule and nobody in yet',
    'calendar_guidelegendbar': 'An event with a duration',
    'calendar_guidelegendconflict': 'A session that clashes with another on its host or its room',
    'calendar_guidelegenddeadline': 'Deadline (diamond)',
    'calendar_guidelegendlive': 'On air, confirmed by the service',
    'calendar_guidelegendnow': 'Now',
    'calendar_guidelegendroom': 'Open room, no end time',
    'calendar_guidelive': 'On air',
    'calendar_guideliveannounce': 'Now {$a->time}, {$a->count} on air',
    'calendar_guidelivesince': 'On air since {$a}',
    'calendar_guidelivestale': 'On-air status not updated since {$a}',
    'calendar_guideloadall': 'Load all',
    'calendar_guidemine': 'Personal',
    'calendar_guidenohost': 'No host',
    'calendar_guidenoroom': 'No room',
    'calendar_guidenotrunning': 'The service reports nothing running',
    'calendar_guidenow': 'Now',
    'calendar_guidenowat': 'Now {$a}',
    'calendar_guidenowon': 'Happening now',
    'calendar_guideoffroom': '{$a->name}, {$a->course}, on air without a schedule, {$a->state}',
    'calendar_guideoffschedule': 'On air without a schedule',
    'calendar_guidepresent_many': '{$a} people present',
    'calendar_guidepresent_one': '1 person present',
    'calendar_guidepresentsome': 'People present',
    'calendar_guideroomcloses': 'Closes',
    'calendar_guideroomcontacts': 'Contacts',
    'calendar_guideroomjoin': 'Join the room',
    'calendar_guideroomkindmeet': 'Google Meet room',
    'calendar_guideroomkindplace': 'Place',
    'calendar_guideroomkindzoom': 'Zoom account',
    'calendar_guideroomloading': 'Loading the room…',
    'calendar_guideroomopen': 'Opens at {$a}',
    'calendar_guideroomopens': 'Opens',
    'calendar_guideroomprovider': 'Service',
    'calendar_guideroomsince': 'Open since {$a}',
    'calendar_guidescheduled': 'Scheduled',
    'calendar_guideshared_many': 'Shared with {$a} other hosts',
    'calendar_guideshared_one': 'Shared with 1 other host',
    'calendar_guideshouldbelive': 'Should be on air',
    'calendar_guideshowing': 'Showing {$a->shown} of {$a->total} courses with events on this day. To see fewer, choose a course '
        + 'category or an event type.',
    'calendar_guideshowingtoday': 'Showing {$a->shown} of {$a->total} courses with events today. To see fewer, choose a course '
        + 'category or an event type.',
    'calendar_guidesite': 'From the site',
    'calendar_guidesiteandmine': 'From the site and personal',
    'calendar_guidestep': '30 min',
    'calendar_guidetime': 'Time',
    'calendar_guidezoom': 'Hours in view',
    'calendar_guidezoom24h': '24 h',
    'calendar_guidezoom3h': '3 h',
    'calendar_guidezoom5h': '5 h',
    'calendar_guidezoomunknown': 'Zoom does not report whether it started',
    'calendar_hoursbox': 'Hours of the day',
    'calendar_join_free': 'Enter as a guest',
    'calendar_join_key': 'Enrol with a key',
    'calendar_join_open': 'Enrol',
    'calendar_key_activity': 'From activities',
    'calendar_key_category': 'From a course category',
    'calendar_key_course': 'From the course',
    'calendar_key_group': 'From a group',
    'calendar_key_open': 'Open events',
    'calendar_key_other': 'Other',
    'calendar_key_site': 'From the site',
    'calendar_key_user': 'Personal',
    'calendar_kind_assessment': 'Assessment',
    'calendar_kind_other': 'Other with a time',
    'calendar_kind_presence': 'Attendance',
    'calendar_kind_videoconference': 'Videoconference',
    'calendar_kinds': 'Event type',
    'calendar_kinds_all': 'All',
    'calendar_kindshint': 'What you will do at the event',
    'calendar_modality': 'Modality',
    'calendar_model': 'Model',
    'calendar_modelpage': '{$a} page',
    'calendar_moreaction': '{$a->count} more on {$a->date}',
    'calendar_morefilters': 'More filters',
    'calendar_morelabel': '+{$a} more',
    'calendar_newevent': 'New event',
    'calendar_neweventon': 'New event on {$a}',
    'calendar_nextday': 'Next day',
    'calendar_nextmonth': 'Next month',
    'calendar_nextweek': 'Next week',
    'calendar_open': 'Open',
    'calendar_origin': 'Origin',
    'calendar_origin_all': 'All',
    'calendar_originhint': 'Where the event was created',
    'calendar_overdue': 'Overdue',
    'calendar_overlapmark': 'Overlaps',
    'calendar_overlaps': 'Overlaps with {$a}',
    'calendar_participants_many': '{$a} participants',
    'calendar_participants_one': '1 participant',
    'calendar_place': 'Where',
    'calendar_prevday': 'Previous day',
    'calendar_prevmonth': 'Previous month',
    'calendar_prevweek': 'Previous week',
    'calendar_recursive': 'Include subcategories',
    'calendar_removefilter': 'Remove filter {$a}',
    'calendar_selectall': 'Select all',
    'calendar_span': '{$a->from} to {$a->to}',
    'calendar_timed': 'At set times',
    'calendar_title': 'Calendar',
    'calendar_today': 'Today',
    'calendar_trail': 'Trail',
    'calendar_trailall': 'All trails',
    'calendar_trailcollapseall': 'Collapse all',
    'calendar_trailcountmany': '{$a} trails',
    'calendar_trailcountone': '1 trail',
    'calendar_trailcourse': 'Open course',
    'calendar_trailcoursedates': 'The course\'s dates',
    'calendar_trailearlier': 'Earlier days',
    'calendar_trailenrolled': 'Enrolled',
    'calendar_trailexpandall': 'Expand all',
    'calendar_trailexpected': 'Expected completion date',
    'calendar_trailfrom': 'From {$a}',
    'calendar_trailheading': 'Trails and courses',
    'calendar_traillater': 'Later days',
    'calendar_trailmine': 'Only mine',
    'calendar_trailmonths': 'Months',
    'calendar_trailnodates': 'No dates',
    'calendar_trailnotenrolled': 'Not enrolled',
    'calendar_trailopenchip': '→ no end date',
    'calendar_trailopenfull': 'No end date set',
    'calendar_trailpage': 'View trail',
    'calendar_trailposition': 'Course {$a->position} of {$a->count} · {$a->trail}',
    'calendar_trailprogress': '{$a->done} of {$a->count} done',
    'calendar_trailsempty': 'No trail runs in these months.',
    'calendar_trailshow': '{$a}: show on the timeline',
    'calendar_trailstruncated': 'There are more trails than the calendar shows.',
    'calendar_trailtoggle': 'Courses of {$a}',
    'calendar_trailzoom': 'Timeline scale',
    'calendar_trailzoomday': 'Days',
    'calendar_trailzoommonth': 'Months',
    'calendar_trailzoomweek': 'Weeks',
    'calendar_truncated': 'There are more open events than the calendar shows.',
    'calendar_truncatedpublic': 'There are more events than the calendar shows.',
    'calendar_until': 'Until {$a}',
    'calendar_view': 'View',
    'calendar_viewday': 'Day',
    'calendar_viewguide': 'Live',
    'calendar_viewmonth': 'Month',
    'calendar_viewtrail': 'Trails',
    'calendar_viewweek': 'Week',
    'calendar_weekempty': 'Nothing this week.',
    'calendar_when': 'When',
    'calendar_withsub': 'with subcategories',
    'category_cta_review': 'Review',
    'landing_trail_coursecount': '{$a} courses',
    'landing_trail_onecourse': '1 course',
    'landing_trail_startson': 'Starts on {$a}',
    'landing_trail_state_current': 'In progress',
    'landing_trail_state_done': 'Completed',
    'landing_trail_state_late': 'Overdue',
    'landing_trail_state_locked': 'Locked',
    'landing_trail_state_upcoming': 'Up next',
    'landing_trail_whenjoin': '{$a->a} · {$a->b}',
};

/**
 * The page's props for November 2026, Sunday first, in UTC.
 *
 * @param {Array} events The answer's items.
 * @param {object} more Props that differ.
 * @returns {object} The props.
 */
export const props = (events: Item[] = [], more: Partial<Props> = {}): Props => ({
    month: '2026-11',
    view: 'month',
    week: '',
    day: '',
    today: '2026-11-17',
    now: at('2026-11-17', 10),
    firstday: 0,
    timezone: 'UTC',
    answer: answer(events, '2026-11-01', '2026-12-05'),
    state: {
        off: [], categoryid: 0, recursive: true, model: [], modality: [], city: '', actiononly: false, colour: 'key',
        kindsoff: [],
    },
    tree: [
        {id: 3, name: 'School of Government', parent: 0, depth: 0, bg: '#0a4a85', ink: '#ffffff', courses: 2},
        {id: 4, name: 'Public Management', parent: 3, depth: 1, bg: '#2f6b00', ink: '#ffffff', courses: 1},
        {id: 5, name: 'Teacher Training', parent: 0, depth: 0, bg: '#60451f', ink: '#ffffff', courses: 0},
    ],
    options: {model: [{value: 1, label: 'Course'}, {value: 2, label: 'Event'}], modality: [{value: 1, label: 'Online'}], city: []},
    urls: {
        page: 'http://localhost/r.php/theme_dimensions/calendar',
        home: 'http://localhost/',
    },
    ...more,
});
