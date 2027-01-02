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
 * Theme Dimensions - Language pack
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['brandheading'] = 'Brand';
$string['cachedef_badgeurls'] = 'The address each badge picture is shown by on one page, so a picture carried by many courses is downloaded once.';
$string['cachedef_categorybranding'] = 'The appearance of a course category on the category showcase: its layout, colours, tagline and the name of its hero image.';
$string['cachedef_categoryoffers'] = 'Which course categories hold an enrolment method or guest access on offer, the cohort a restricted method admits, and the revision they are kept under; the same for everybody, no person in it.';
$string['cachedef_coursecategory'] = 'The category of each course, to draw the cover of a course card without an image.';
$string['cachedef_coursecompetencyclass'] = 'The class distribution of each course\'s competencies page: how many enrolled learners are proficient, rated and counted per competency, counts only.';
$string['cachedef_coursecompetencyrev'] = 'The revision of each course\'s class distribution, and the site\'s, renewed by the events that change who is counted or how they are rated.';
$string['cachedef_flavourchoice'] = 'Which Boost Union flavour the session last applied as the person\'s chosen look, with that flavour\'s settings.';
$string['cachedef_flavourmenu'] = 'The look a person may pick in the user menu: the offered Boost Union flavours, their titles and their marks.';
$string['cachedef_identityfields'] = 'The custom profile fields the identity settings offer: their short names, types, order and visibility.';
$string['cachedef_livestatus'] = 'What the meeting, room and quiz services last reported to the calendar\'s Guide (running or not, how many, since when) and when it was read, read again after a minute and a half; the same for everybody, no person in it.';
$string['cachedef_paymentterms'] = 'The terms of each payment account\'s gateways that change what a price means (a subscription\'s period, a first period free, taxes, discount codes), read from core\'s payment accounts and kept without any key or secret; the same for everybody, no person in it.';
$string['cachedef_publiccalendar'] = 'The public calendar shown to visitors: the events of the public categories and the public event courses, per window and language, the same for everybody.';
$string['cachedef_publiccalendarrev'] = 'The revision of each half of the public calendar, renewed whenever an event, a course or a category it shows changes.';
$string['calendar_actiononly'] = 'Only what I have to do';
$string['calendar_agendaempty'] = 'Nothing on the calendar this month.';
$string['calendar_allday'] = 'All day';
$string['calendar_alsoin'] = 'Also in: {$a}';
$string['calendar_alsoinprogram'] = '{$a} · also in a program';
$string['calendar_alsointrail'] = '{$a} · also in a trail';
$string['calendar_apply'] = 'Apply';
$string['calendar_barlabel'] = '{$a->name}, {$a->span}';
$string['calendar_category'] = 'Course category';
$string['calendar_categoryall'] = 'All my categories';
$string['calendar_categorycourses'] = '{$a} courses';
$string['calendar_categorynone'] = 'No category matches.';
$string['calendar_categorysearch'] = 'Search categories';
$string['calendar_categorysearchplaceholder'] = 'Category name';
$string['calendar_categorytree'] = 'Categories';
$string['calendar_chip'] = '{$a->name}: {$a->value}';
$string['calendar_city'] = 'City';
$string['calendar_cityany'] = 'All';
$string['calendar_clearall'] = 'Clear all';
$string['calendar_close'] = 'Close';
$string['calendar_colourby'] = 'Colour by';
$string['calendar_colourbycategory'] = 'Course category';
$string['calendar_colourbykey'] = 'Event type';
$string['calendar_colourbyorigin'] = 'Origin';
$string['calendar_course'] = 'Course';
$string['calendar_coursepage'] = 'Course page';
$string['calendar_dayempty'] = 'Nothing on this day.';
$string['calendar_dayitems_many'] = '{$a} events';
$string['calendar_dayitems_none'] = 'no events';
$string['calendar_dayitems_one'] = '1 event';
$string['calendar_daylabel'] = '{$a->date}, {$a->count}';
$string['calendar_daytoday'] = 'today';
$string['calendar_delete'] = 'Delete';
$string['calendar_descriptionloading'] = 'Loading the description…';
$string['calendar_edit'] = 'Edit';
$string['calendar_eventpage'] = 'Event page';
$string['calendar_export'] = 'Export calendar (iCal)';
$string['calendar_filtercount'] = '{$a} filters on';
$string['calendar_filtersome'] = '{$a->on} of {$a->total}';
$string['calendar_guideafter'] = '{$a} after';
$string['calendar_guideahead'] = 'Show 30 minutes later';
$string['calendar_guidealerts_many'] = '{$a} should be on air';
$string['calendar_guidealerts_one'] = '1 should be on air';
$string['calendar_guideattempts_many'] = '{$a} attempts in progress';
$string['calendar_guideattempts_one'] = '1 attempt in progress';
$string['calendar_guideattemptsnone'] = 'No attempt in progress';
$string['calendar_guideattemptssome'] = 'Attempts in progress';
$string['calendar_guideback'] = 'Show 30 minutes earlier';
$string['calendar_guidebar'] = '{$a->name}, {$a->row}, {$a->span}, {$a->state}';
$string['calendar_guidebefore'] = '{$a} before';
$string['calendar_guidecategory'] = 'Course category: {$a}';
$string['calendar_guideclashes'] = 'Clashes with';
$string['calendar_guideclashhost'] = '{$a->name}: same host, {$a->host}';
$string['calendar_guideclashroom'] = '{$a->name}: same room, {$a->room}';
$string['calendar_guideconflicts_many'] = '{$a} conflicts';
$string['calendar_guideconflicts_one'] = '1 conflict';
$string['calendar_guidecount_many'] = '{$a} events';
$string['calendar_guidecount_one'] = '1 event';
$string['calendar_guideearlier'] = 'Earlier hours';
$string['calendar_guideemptyclear'] = 'Clear the filters';
$string['calendar_guideemptyfiltered'] = 'Filters are on: clearing them may show more.';
$string['calendar_guideemptytext'] = 'Live shows, hour by hour, the sessions and deadlines of the courses you follow on the day.';
$string['calendar_guideemptytitle'] = 'Nothing live on {$a}';
$string['calendar_guideended'] = 'Ended';
$string['calendar_guideentered_many'] = '{$a} people entered in the last 10 min';
$string['calendar_guideentered_one'] = '1 person entered in the last 10 min';
$string['calendar_guideenterednone'] = 'Nobody entered this session';
$string['calendar_guideenteredsome'] = 'People entered in the last 10 min';
$string['calendar_guidegroup'] = 'Group by';
$string['calendar_guidegroupcategory'] = 'Course category';
$string['calendar_guidegroupcourse'] = 'Course';
$string['calendar_guidegrouphost'] = 'Host';
$string['calendar_guidegrouproom'] = 'Room';
$string['calendar_guidehintahead'] = '{$a->count} later in {$a->row}: show the nearest';
$string['calendar_guidehintback'] = '{$a->count} earlier in {$a->row}: show the nearest';
$string['calendar_guidein'] = 'In {$a} min';
$string['calendar_guidelater'] = 'Later hours';
$string['calendar_guidelegend'] = 'Legend';
$string['calendar_guidelegendalert'] = 'Should be on air: on schedule and nobody in yet';
$string['calendar_guidelegendbar'] = 'An event with a duration';
$string['calendar_guidelegendconflict'] = 'A session that clashes with another on its host or its room';
$string['calendar_guidelegenddeadline'] = 'Deadline (diamond)';
$string['calendar_guidelegendlive'] = 'On air, confirmed by the service';
$string['calendar_guidelegendnow'] = 'Now';
$string['calendar_guidelegendroom'] = 'Open room, no end time';
$string['calendar_guidelive'] = 'On air';
$string['calendar_guideliveannounce'] = 'Now {$a->time}, {$a->count} on air';
$string['calendar_guidelivesince'] = 'On air since {$a}';
$string['calendar_guidelivestale'] = 'On-air status not updated since {$a}';
$string['calendar_guideloadall'] = 'Load all';
$string['calendar_guidemine'] = 'Personal';
$string['calendar_guidenohost'] = 'No host';
$string['calendar_guidenoroom'] = 'No room';
$string['calendar_guidenotrunning'] = 'The service reports nothing running';
$string['calendar_guidenow'] = 'Now';
$string['calendar_guidenowat'] = 'Now {$a}';
$string['calendar_guidenowon'] = 'Happening now';
$string['calendar_guideoffroom'] = '{$a->name}, {$a->course}, on air without a schedule, {$a->state}';
$string['calendar_guideoffschedule'] = 'On air without a schedule';
$string['calendar_guidepresent_many'] = '{$a} people present';
$string['calendar_guidepresent_one'] = '1 person present';
$string['calendar_guidepresentsome'] = 'People present';
$string['calendar_guideroomcloses'] = 'Closes';
$string['calendar_guideroomcontacts'] = 'Contacts';
$string['calendar_guideroomjoin'] = 'Join the room';
$string['calendar_guideroomkindmeet'] = 'Google Meet room';
$string['calendar_guideroomkindplace'] = 'Place';
$string['calendar_guideroomkindzoom'] = 'Zoom account';
$string['calendar_guideroomloading'] = 'Loading the room…';
$string['calendar_guideroomopen'] = 'Opens at {$a}';
$string['calendar_guideroomopens'] = 'Opens';
$string['calendar_guideroomprovider'] = 'Service';
$string['calendar_guideroomsince'] = 'Open since {$a}';
$string['calendar_guidescheduled'] = 'Scheduled';
$string['calendar_guideshared_many'] = 'Shared with {$a} other hosts';
$string['calendar_guideshared_one'] = 'Shared with 1 other host';
$string['calendar_guideshouldbelive'] = 'Should be on air';
$string['calendar_guideshowing'] = 'Showing {$a->shown} of {$a->total} courses with events on this day. To see fewer, choose a course category or an event type.';
$string['calendar_guideshowingtoday'] = 'Showing {$a->shown} of {$a->total} courses with events today. To see fewer, choose a course category or an event type.';
$string['calendar_guidesite'] = 'From the site';
$string['calendar_guidesiteandmine'] = 'From the site and personal';
$string['calendar_guidestep'] = '30 min';
$string['calendar_guidetime'] = 'Time';
$string['calendar_guidezoom'] = 'Hours in view';
$string['calendar_guidezoom24h'] = '24 h';
$string['calendar_guidezoom3h'] = '3 h';
$string['calendar_guidezoom5h'] = '5 h';
$string['calendar_guidezoomaccount'] = 'Zoom account {$a}';
$string['calendar_guidezoomunknown'] = 'Zoom does not report whether it started';
$string['calendar_hoursbox'] = 'Hours of the day';
$string['calendar_join_free'] = 'Enter as a guest';
$string['calendar_join_key'] = 'Enrol with a key';
$string['calendar_join_open'] = 'Enrol';
$string['calendar_key_activity'] = 'From activities';
$string['calendar_key_category'] = 'From a course category';
$string['calendar_key_course'] = 'From the course';
$string['calendar_key_group'] = 'From a group';
$string['calendar_key_open'] = 'Open events';
$string['calendar_key_other'] = 'Other';
$string['calendar_key_site'] = 'From the site';
$string['calendar_key_user'] = 'Personal';
$string['calendar_kind_assessment'] = 'Assessment';
$string['calendar_kind_other'] = 'Other with a time';
$string['calendar_kind_presence'] = 'Attendance';
$string['calendar_kind_videoconference'] = 'Videoconference';
$string['calendar_kindprogram'] = 'Program';
$string['calendar_kinds'] = 'Event type';
$string['calendar_kinds_all'] = 'All';
$string['calendar_kindshint'] = 'What you will do at the event';
$string['calendar_modality'] = 'Modality';
$string['calendar_model'] = 'Model';
$string['calendar_modelpage'] = '{$a} page';
$string['calendar_moreaction'] = '{$a->count} more on {$a->date}';
$string['calendar_morefilters'] = 'More filters';
$string['calendar_morelabel'] = '+{$a} more';
$string['calendar_newevent'] = 'New event';
$string['calendar_neweventat'] = 'New event at {$a}';
$string['calendar_neweventon'] = 'New event on {$a}';
$string['calendar_nextday'] = 'Next day';
$string['calendar_nextmonth'] = 'Next month';
$string['calendar_nextweek'] = 'Next week';
$string['calendar_noscript'] = 'Without JavaScript the month is listed here, day by day.';
$string['calendar_noscriptguide'] = 'Without JavaScript the day is listed here.';
$string['calendar_noscriptweek'] = 'Without JavaScript the week is listed here, day by day.';
$string['calendar_open'] = 'Open';
$string['calendar_origin'] = 'Origin';
$string['calendar_origin_all'] = 'All';
$string['calendar_originhint'] = 'Where the event was created';
$string['calendar_overdue'] = 'Overdue';
$string['calendar_overlapmark'] = 'Overlaps';
$string['calendar_overlaps'] = 'Overlaps with {$a}';
$string['calendar_participants_many'] = '{$a} participants';
$string['calendar_participants_one'] = '1 participant';
$string['calendar_place'] = 'Where';
$string['calendar_prevday'] = 'Previous day';
$string['calendar_prevmonth'] = 'Previous month';
$string['calendar_prevweek'] = 'Previous week';
$string['calendar_programattendance'] = 'Attendance';
$string['calendar_programattendancerecord'] = 'Attendance record';
$string['calendar_programcompletedon'] = 'Completed on {$a}';
$string['calendar_programcountmany'] = '{$a} programs';
$string['calendar_programcountone'] = '1 program';
$string['calendar_programcredits'] = 'Credits';
$string['calendar_programcreditsrecord'] = 'Credits record';
$string['calendar_programdue'] = 'Program due date: {$a}';
$string['calendar_programduetag'] = 'Due {$a}';
$string['calendar_programnodates'] = 'No dates of its own';
$string['calendar_programnodatesdone'] = 'No dates of its own · completed on {$a}';
$string['calendar_programnodatestype'] = '{$a} · no dates of its own';
$string['calendar_programnotcourse'] = 'Not a course: no date of its own and no page';
$string['calendar_programpage'] = 'View program';
$string['calendar_programpending'] = 'Completion recorded, counts from {$a}';
$string['calendar_programposition'] = 'Step {$a->position} of {$a->count} · {$a->trail}';
$string['calendar_programprogress'] = '{$a->done} of {$a->count} steps completed';
$string['calendar_programreason_set'] = 'Opens after the set {$a}';
$string['calendar_programreason_start'] = 'Opens on {$a}';
$string['calendar_programreason_step'] = 'Opens after the previous step';
$string['calendar_programreason_waiting'] = 'Waiting for release';
$string['calendar_programs'] = 'Programs';
$string['calendar_programstatus_completed'] = 'Completed';
$string['calendar_programstatus_failed'] = 'Not completed';
$string['calendar_programstatus_future'] = 'Not open yet';
$string['calendar_programstatus_overdue'] = 'Overdue';
$string['calendar_programstep'] = 'Step {$a->position} of {$a->count}';
$string['calendar_programtoggle'] = 'Steps of {$a}';
$string['calendar_programtruncated'] = 'More steps on the program\'s page';
$string['calendar_programwaitsset'] = '{$a->a} · after the set {$a->b}';
$string['calendar_programwaitssetany'] = '{$a} · after an earlier set';
$string['calendar_programwaitsstep'] = '{$a->a} · after the step {$a->b}';
$string['calendar_programwaitsstepany'] = '{$a} · after an earlier step';
$string['calendar_publicnoscript'] = 'Without JavaScript the month is listed here, day by day.';
$string['calendar_publicnoscriptweek'] = 'Without JavaScript the week is listed here, day by day.';
$string['calendar_recursive'] = 'Include subcategories';
$string['calendar_removefilter'] = 'Remove filter {$a}';
$string['calendar_selectall'] = 'Select all';
$string['calendar_span'] = '{$a->from} to {$a->to}';
$string['calendar_timed'] = 'At set times';
$string['calendar_title'] = 'Calendar';
$string['calendar_today'] = 'Today';
$string['calendar_trail'] = 'Trail';
$string['calendar_trailall'] = 'All trails';
$string['calendar_trailcollapseall'] = 'Collapse all';
$string['calendar_trailcountmany'] = '{$a} trails';
$string['calendar_trailcountone'] = '1 trail';
$string['calendar_trailcourse'] = 'Open course';
$string['calendar_trailcoursedates'] = 'The course\'s dates';
$string['calendar_trailcoursestep'] = 'Course {$a->position} of {$a->count}';
$string['calendar_trailearlier'] = 'Earlier days';
$string['calendar_trailenrolled'] = 'Enrolled';
$string['calendar_trailexpandall'] = 'Expand all';
$string['calendar_trailexpected'] = 'Expected completion date';
$string['calendar_trailfrom'] = 'From {$a}';
$string['calendar_trailheading'] = 'Trails and programs';
$string['calendar_traillater'] = 'Later days';
$string['calendar_traillegendlink'] = 'Waits on the step above';
$string['calendar_traillegendmilestone'] = 'Due date, expected end or completion';
$string['calendar_trailmine'] = 'Only mine';
$string['calendar_trailmonths'] = 'Months';
$string['calendar_trailnodates'] = 'No dates';
$string['calendar_trailnotenrolled'] = 'Not enrolled';
$string['calendar_trailopenchip'] = '→ no end date';
$string['calendar_trailopenfull'] = 'No end date set';
$string['calendar_trailorprogram'] = 'Trail or program';
$string['calendar_trailorprogramall'] = 'All trails and programs';
$string['calendar_trailpage'] = 'View trail';
$string['calendar_trailposition'] = 'Course {$a->position} of {$a->count} · {$a->trail}';
$string['calendar_trailprogress'] = '{$a->done} of {$a->count} done';
$string['calendar_trails'] = 'Trails';
$string['calendar_trailsempty'] = 'No trail runs in these months.';
$string['calendar_trailshow'] = '{$a}: show on the timeline';
$string['calendar_trailstruncated'] = 'There are more trails than the calendar shows.';
$string['calendar_trailtoggle'] = 'Courses of {$a}';
$string['calendar_trailzoom'] = 'Timeline scale';
$string['calendar_trailzoomday'] = 'Days';
$string['calendar_trailzoommonth'] = 'Months';
$string['calendar_trailzoomweek'] = 'Weeks';
$string['calendar_truncated'] = 'There are more open events than the calendar shows.';
$string['calendar_truncatedpublic'] = 'There are more events than the calendar shows.';
$string['calendar_until'] = 'Until {$a}';
$string['calendar_view'] = 'View';
$string['calendar_viewday'] = 'Day';
$string['calendar_viewguide'] = 'Live';
$string['calendar_viewmonth'] = 'Month';
$string['calendar_viewtrail'] = 'Trails';
$string['calendar_viewweek'] = 'Week';
$string['calendar_visitorlink'] = 'Calendar';
$string['calendar_weekempty'] = 'Nothing this week.';
$string['calendar_when'] = 'When';
$string['calendar_withsub'] = 'with subcategories';
$string['calendarblock_full'] = 'Full calendar';
$string['calendarblock_upcomingempty'] = 'Nothing coming up.';
$string['calendarblock_when'] = '{$a->date}, {$a->time}';
$string['calendarblocks'] = 'Draw the calendar blocks with the theme\'s calendar';
$string['calendarblocks_desc'] = 'Draws Moodle\'s "Calendar" and "Upcoming events" blocks with the theme\'s calendar: a month with a dot per event type and a short agenda, with the same events, saved filters and links as the calendar page.

On a course page, for visitors and the guest account, and for non-Gregorian calendars, the blocks keep Moodle\'s content.

<div class="alert alert-info mb-0" markdown="span">Unticked, both blocks follow Moodle\'s rules instead of the calendar page\'s. To show only one set of rules, remove them from the default block regions.</div>';
$string['calendarcolouractivity'] = 'Activity events';
$string['calendarcolouractivity_desc'] = 'The colour of the dates of activities: openings, closings and deadlines.';
$string['calendarcolourcategory'] = 'Category events';
$string['calendarcolourcategory_desc'] = 'The colour of the events of a course category.';
$string['calendarcolourcourse'] = 'Course events';
$string['calendarcolourcourse_desc'] = 'The colour of the events of a course.';
$string['calendarcolourgroup'] = 'Group events';
$string['calendarcolourgroup_desc'] = 'The colour of the events of a group.';
$string['calendarcolouropen'] = 'Open events';
$string['calendarcolouropen_desc'] = 'The colour of the event courses the reader is not enrolled in but could join.';
$string['calendarcolourother'] = 'Other events';
$string['calendarcolourother_desc'] = 'The colour of events of any other type, such as those a plugin writes without an activity.';
$string['calendarcolouroverdue'] = 'Overdue';
$string['calendarcolouroverdue_desc'] = 'The colour of the warning on an activity whose deadline has passed.';
$string['calendarcolourpicker'] = 'Pick a colour';
$string['calendarcolours'] = 'Event type colours';
$string['calendarcolours_desc'] = 'The colour of each event type on the calendar page, in the calendar blocks and on the public calendar: the border and the dot of its events.

A background and a text colour are derived from it for the light and dark modes, keeping both readable. Hexadecimal colours only, such as #2a31c9; the default keeps the theme\'s colours.';
$string['calendarcoloursite'] = 'Site events';
$string['calendarcoloursite_desc'] = 'The colour of the events of the whole site.';
$string['calendarcolouruser'] = 'Personal events';
$string['calendarcolouruser_desc'] = 'The colour of the events a person created for themselves.';
$string['calendarcoreview'] = 'Send core\'s calendar to the theme\'s calendar';
$string['calendarcoreview_desc'] = 'Sends logged-in readers from Moodle\'s calendar to the theme\'s calendar page, keeping the month, day and category.

* **Calendar** (<code>/calendar/view.php</code>, any view): opens the theme\'s calendar. A course calendar opens on that course\'s category when the reader may open the course.
* **iCal feed** (<code>/calendar/export_execute.php</code>): answered by the theme, without the events of the categories its calendar withholds.

Event editing, import and export, the guest account and non-Gregorian calendars stay on Moodle\'s calendar. Unticked, Moodle\'s calendar and feed work as usual.';
$string['calendarguide'] = 'Live view';
$string['calendarguide_desc'] = 'Adds the Live view to the calendar page for logged-in readers: one day as a timeline, a row per course (or per category, with its courses folded under it), each event a bar at its hours and the current time marked.

It shows the same events as the other views, in the reader\'s scope. Unticked, the view is not offered and a link to it opens the month.';
$string['calendarprograms'] = 'Programs in Trails';
$string['calendarprograms_desc'] = 'Adds to the Trails view the programs (tool_muprog) the reader is allocated to, each with its sets, steps, dates and state.

Only the reader\'s own allocations: managing a program does not show it. Unticked, the view shows trails only, and is not offered when there are none.

<div class="alert alert-info mb-0" markdown="span">Needs tool_muprog and its enrolment method.</div>';
$string['calendarpublic'] = 'Public calendar';
$string['calendarpublic_desc'] = 'Opens the theme\'s calendar page to visitors who are not logged in: the events of the public categories and the public event courses, each leading to its public page.

* **Public categories**: those "Course discoverability" marks public, with every category above them visible and listed.
* **Content**: descriptions as text, without images. Nothing about the visitor is stored; the page is indexed only if the site is open to search engines.

Unticked, a visitor is sent to the login page.

<div class="alert alert-warning mb-0" markdown="span">Ticked, a page and a web service answer on the internet even while the site forces login.</div>';
$string['calendarpubliccourseslifetime'] = 'Public calendar: how long a shared cache may keep the courses';
$string['calendarpubliccourseslifetime_desc'] = 'How long a CDN or a proxy in front of the site may keep the public event courses of the public calendar (sent as <code>s-maxage</code>).

**Example**: 5 minutes, the default.

<div class="alert alert-warning mb-0" markdown="span">Keep it short: a course published by mistake and withdrawn stays visible in open pages and caches for this long.</div>';
$string['calendarpubliceventslifetime'] = 'Public calendar: how long a shared cache may keep the events';
$string['calendarpubliceventslifetime_desc'] = 'How long a CDN or a proxy in front of the site may keep the events of the public calendar (sent as <code>s-maxage</code>).

**Example**: 1 day, the default, for events that rarely change.

Pages loaded after a change always get the new events, so no cache needs purging; this is how long an open page or a cache may still show the old ones.';
$string['calendarrangeunavailable'] = 'This part of the calendar is not available.';
$string['calendartab'] = 'Calendar';
$string['calendartrails'] = 'Trails view';
$string['calendartrails_desc'] = 'Adds the Trails view to the calendar page for logged-in readers, beside Month and Week: the trails of the months in view, each with its courses.

* **Which trails**: those the reader takes part in, may join, may see as public or may edit.

Unticked, only Month and Week are offered, a link to the Trails view opens the month, and course landing pages offer no link to the trail\'s calendar.

<div class="alert alert-info mb-0" markdown="span">Trails need mod_subcourse. Programs need tool_muprog and are set in "Programs in Trails".</div>';
$string['category_allempty'] = 'No course matches the search and the filters.';
$string['category_allemptyhint'] = 'Try another term or clear the filters.';
$string['category_areas'] = 'Areas in {$a}';
$string['category_areas_hint'] = 'Tap an area to see its courses.';
$string['category_areas_others'] = 'Other areas with results';
$string['category_areas_root'] = 'Areas';
$string['category_badges'] = 'Institutions';
$string['category_card_close'] = 'Hide courses';
$string['category_card_nocourses'] = 'No courses yet';
$string['category_card_nocourseslink'] = '(no courses yet; opens the area\'s page)';
$string['category_card_open'] = 'View courses';
$string['category_chip_all'] = 'All';
$string['category_chip_enrolled'] = 'My courses';
$string['category_chip_free'] = 'Free access';
$string['category_chip_open'] = 'Open for enrolment';
$string['category_chip_pending'] = 'Under review';
$string['category_chip_scheduled'] = 'Scheduled';
$string['category_clearall'] = 'Clear all';
$string['category_clearfilters'] = 'Clear filters';
$string['category_clearsearch'] = 'Clear the search';
$string['category_contact'] = 'Contact';
$string['category_continuenextpage'] = 'Continue on the next page';
$string['category_countline'] = 'courses in {$a}';
$string['category_countline_and'] = '{$a->first} and {$a->second}';
$string['category_countline_areas'] = '{$a->count} in {$a->areas} areas';
$string['category_countline_areas_one'] = '{$a} in 1 area';
$string['category_countline_autoopened'] = 'Only {$a} has results; its courses are open below.';
$string['category_countline_detail'] = '{$a->head}: {$a->parts}';
$string['category_countline_direct'] = '{$a} in this category';
$string['category_countline_filters'] = 'courses with these filters';
$string['category_countline_filters_one'] = 'course with these filters';
$string['category_countline_one'] = 'course in {$a}';
$string['category_countline_search'] = 'courses for “{$a}”';
$string['category_countline_search_one'] = 'course for “{$a}”';
$string['category_countline_searchin'] = 'courses for “{$a->term}” in {$a->name}';
$string['category_countline_searchin_one'] = 'course for “{$a->term}” in {$a->name}';
$string['category_cover_fullscreen'] = 'Film of {$a} in full screen';
$string['category_cover_mute'] = 'Mute the film of {$a}';
$string['category_cover_play'] = 'Play the film of {$a}';
$string['category_cta_access'] = 'Access';
$string['category_cta_details'] = 'View details';
$string['category_cta_enrol'] = 'Enrol';
$string['category_cta_enrolnow'] = 'Enrol now';
$string['category_cta_key'] = 'Enter with key';
$string['category_cta_landing'] = 'Learn more';
$string['category_cta_prerequisite'] = 'View prerequisite';
$string['category_cta_program'] = 'See program';
$string['category_cta_review'] = 'Review';
$string['category_cta_status'] = 'View status';
$string['category_datebutton'] = '{$a->filter}: {$a->period}';
$string['category_datechoosefrom'] = 'Choose the first day';
$string['category_datechooseto'] = 'Choose the last day';
$string['category_dateclear'] = 'Clear period';
$string['category_dateclearfrom'] = 'Clear the first day';
$string['category_dateclearto'] = 'Clear the last day';
$string['category_datefrom'] = 'From';
$string['category_dategroup'] = 'Start date';
$string['category_datenextmonth'] = 'Next month';
$string['category_datenextweek'] = 'Next week';
$string['category_dateprevmonth'] = 'Previous month';
$string['category_daterange'] = 'Period';
$string['category_daterangepill'] = '{$a->from} to {$a->to}';
$string['category_daterangepillfrom'] = 'From {$a}';
$string['category_daterangepillto'] = 'Until {$a}';
$string['category_datethisweek'] = 'This week';
$string['category_dateto'] = 'To';
$string['category_datetoday'] = 'Today';
$string['category_datetomorrow'] = 'Tomorrow';
$string['category_details'] = 'More information';
$string['category_direct'] = 'Courses in {$a}';
$string['category_directory_empty'] = 'There is no category to show here yet.';
$string['category_directory_more'] = 'Show {$a} more areas';
$string['category_directory_more_one'] = 'Show 1 more area';
$string['category_directory_moreresults'] = '{$a} more areas with results';
$string['category_directory_moreresults_one'] = '1 more area with results';
$string['category_empty'] = 'No course matches these filters.';
$string['category_emptycategory'] = 'There is no course to show here yet.';
$string['category_favourites'] = 'Favourites';
$string['category_filter'] = 'Filter';
$string['category_filtercount'] = 'Filters applied: {$a}';
$string['category_filters'] = 'Filters';
$string['category_group_category'] = 'Area';
$string['category_group_none'] = 'No grouping';
$string['category_groupby'] = 'Group by';
$string['category_hiddenbadge'] = 'Hidden from students';
$string['category_kind_category'] = 'Category';
$string['category_learn'] = 'What you will learn';
$string['category_loading'] = 'Loading…';
$string['category_loadmore'] = 'Load more';
$string['category_modal_access'] = 'Access';
$string['category_modal_accessday'] = '1 day';
$string['category_modal_accessdays'] = '{$a} days';
$string['category_modal_continue'] = 'Continue course';
$string['category_modal_coursepage'] = 'Course page';
$string['category_modal_enrol'] = 'Enrol';
$string['category_modal_eventpage'] = 'Event page';
$string['category_modal_facts'] = 'Course information';
$string['category_modal_failed'] = 'The details of this course could not be loaded.';
$string['category_modal_free'] = 'Free access';
$string['category_modal_opens'] = 'Enrolment from {$a}';
$string['category_modal_opensformat'] = '%d/%m/%Y';
$string['category_modal_opensnote'] = 'Enrolment in this course has not opened yet.';
$string['category_modal_price'] = 'Investment';
$string['category_morestatuses'] = 'More statuses';
$string['category_nomatch'] = 'Nothing for “{$a->term}” in {$a->count} other areas';
$string['category_nomatch_one'] = 'Nothing for “{$a}” in one other area';
$string['category_nomatchfilters'] = 'Nothing with these filters in {$a} other areas';
$string['category_nomatchfilters_one'] = 'Nothing with these filters in one other area';
$string['category_pages'] = 'Pages of this area';
$string['category_panel_also'] = 'Also in {$a}:';
$string['category_panel_alsoall'] = 'Every subarea of {$a}';
$string['category_panel_closelabel'] = 'Close the courses of {$a}';
$string['category_panel_count'] = '{$a} courses';
$string['category_panel_count_one'] = '1 course';
$string['category_panel_countresults'] = '{$a->count} results for “{$a->term}”';
$string['category_panel_countresults_one'] = '1 result for “{$a}”';
$string['category_panel_countresultsfilters'] = '{$a} results with the filters';
$string['category_panel_countresultsfilters_one'] = '1 result with the filters';
$string['category_panel_cta'] = 'Go to {$a}';
$string['category_panel_cta_more'] = 'Go to {$a->name} · {$a->count} more courses';
$string['category_panel_cta_more_one'] = 'Go to {$a} · 1 more course';
$string['category_panel_cta_moreresults'] = 'Go to {$a->name} · {$a->count} more results';
$string['category_panel_cta_moreresults_one'] = 'Go to {$a} · 1 more result';
$string['category_panel_empty'] = 'There are no courses in {$a} yet.';
$string['category_panel_emptyhint'] = 'When there are, they appear here.';
$string['category_panel_error'] = 'Could not load the courses of {$a}.';
$string['category_panel_errorhint'] = 'The area\'s page is still there, through the button below.';
$string['category_panel_loading'] = 'Loading the courses of {$a}…';
$string['category_panel_moretile'] = 'courses';
$string['category_panel_moretile_one'] = 'course';
$string['category_panel_moretileresults'] = 'results';
$string['category_panel_moretileresults_one'] = 'result';
$string['category_panel_next'] = 'Next courses';
$string['category_panel_prev'] = 'Previous courses';
$string['category_panel_resultsin'] = 'Results in:';
$string['category_panel_retry'] = 'Try again';
$string['category_panel_showing'] = 'Showing {$a->shown} of {$a->total}';
$string['category_panel_showingresults'] = 'Showing {$a->shown} of {$a->total} results for “{$a->term}”';
$string['category_panel_showingresultsfilters'] = 'Showing {$a->shown} of {$a->total} results with the filters';
$string['category_panel_sort'] = 'Sort the courses of {$a}';
$string['category_panel_title'] = 'Courses in';
$string['category_panel_zero'] = 'No results for “{$a->term}” in {$a->name}.';
$string['category_panel_zeroelsewhere'] = 'There are results in {$a} other areas.';
$string['category_panel_zeroelsewhere_one'] = 'There are results in one other area.';
$string['category_panel_zerofilters'] = 'No results with these filters in {$a}.';
$string['category_panel_zeronowhere'] = 'No other area has results.';
$string['category_poster_open'] = 'Open';
$string['category_price_free'] = 'Free';
$string['category_price_from'] = 'From';
$string['category_price_fromamount'] = 'From {$a}';
$string['category_pricefacet'] = 'Price';
$string['category_pricefacet_free'] = 'Free';
$string['category_pricefacet_paid'] = 'Paid';
$string['category_pricefacet_subscription'] = 'Subscription';
$string['category_progress'] = '{$a}% complete';
$string['category_progress_pct'] = '{$a}%';
$string['category_publicfallback'] = 'The courses could not be updated in place, so the page is loading them.';
$string['category_rating_count'] = '{$a} ratings';
$string['category_rating_count_one'] = '1 rating';
$string['category_rating_heading'] = 'Ratings';
$string['category_rating_label'] = 'Rating {$a->avg} out of 5, {$a->count} ratings';
$string['category_rating_label_one'] = 'Rating {$a->avg} out of 5, 1 rating';
$string['category_rating_reviews'] = 'Read {$a} reviews';
$string['category_rating_reviews_one'] = 'Read 1 review';
$string['category_rating_row'] = '{$a->stars} stars: {$a->count}';
$string['category_rating_row_one'] = '1 star: {$a->count}';
$string['category_removefilter'] = 'Remove filter';
$string['category_results'] = '{$a} results';
$string['category_results_one'] = '1 result';
$string['category_rootallempty'] = 'No course of any area matches the search.';
$string['category_rootallemptyhint'] = 'Try another term, or a shorter one.';
$string['category_route_enrol'] = 'You can also enrol now';
$string['category_search'] = 'Search courses';
$string['category_searchall'] = 'Search all areas';
$string['category_searchclear'] = 'Clear text';
$string['category_searchclose'] = 'Close search';
$string['category_searchplaceholder'] = 'Search by name';
$string['category_searchtooshort'] = 'Type at least {$a} characters to search.';
$string['category_seeaslist'] = 'See all as a list';
$string['category_showas'] = 'Show as';
$string['category_showcount'] = 'Show {$a}';
$string['category_skiptocourses'] = 'Go to this category\'s courses';
$string['category_sort_category'] = 'By area';
$string['category_sort_name'] = 'A-Z';
$string['category_sort_recent'] = 'Recent';
$string['category_sortby'] = 'Sort by';
$string['category_sortby_highprice'] = 'Highest price';
$string['category_sortby_lowprice'] = 'Lowest price';
$string['category_sortby_name'] = 'Name';
$string['category_sortby_recent'] = 'Most recent';
$string['category_sortgroup'] = 'Organise';
$string['category_star_add'] = 'Add to favourites: {$a}';
$string['category_star_remove'] = 'Remove from favourites: {$a}';
$string['category_state_completed'] = 'Completed';
$string['category_state_conditional'] = 'Unlocks when you complete {$a}';
$string['category_state_enrolled'] = 'Enrolled';
$string['category_state_enrolmentopens'] = 'Enrolment opens on {$a}';
$string['category_state_expired'] = 'Enrolment ended {$a}';
$string['category_state_free'] = 'Free access';
$string['category_state_held'] = 'Held';
$string['category_state_key'] = 'Access with a key';
$string['category_state_locked'] = 'Not yet released';
$string['category_state_lockedstep'] = 'Released after the previous step';
$string['category_state_lockeduntil'] = 'Released on {$a}';
$string['category_state_none'] = 'No enrolment available';
$string['category_state_open'] = 'Open for enrolment';
$string['category_state_pending'] = 'Application under review';
$string['category_state_public'] = 'Public access';
$string['category_state_scheduled'] = 'Access from {$a}';
$string['category_state_suspended'] = 'Enrolment suspended';
$string['category_state_waitlisted'] = 'On the waiting list';
$string['category_statusgroup'] = 'Status';
$string['category_suggestfilters'] = 'Filters';
$string['category_suggeststart'] = 'Start with a filter';
$string['category_tree'] = 'Categories';
$string['category_treebox'] = 'Categories';
$string['category_view'] = 'View';
$string['category_view_cards'] = 'Cards';
$string['category_view_list'] = 'List';
$string['categorycovervideomaxbytes'] = 'Cover video size limit';
$string['categorycovervideomaxbytes_desc'] = 'The largest cover video a category may have.

**Example**: 20 MB, a few seconds of 720p: enough for a card preview.

The site\'s upload limit still applies; the smaller of the two wins.';
$string['categoryfilterfields'] = 'Filter groups';
$string['categoryfilterfields_desc'] = 'Up to four course custom fields of the "Dropdown menu" type, each shown as a group of filter pills on the category page with the number of courses per option.

**Example**: "Enrolment page model" and "Modality", from the course landing page fields.

A field is listed here once it exists under Course custom fields.';
$string['categoryfilterfields_toomany'] = 'Choose at most {$a} fields.';
$string['categoryhero_appearance'] = 'Appearance';
$string['categoryhero_badge1'] = 'Badge 1';
$string['categoryhero_badge1_help'] = 'An institutional badge of the category, shown on its page and on its card.

* **File**: an image up to 2 MB, ideally PNG or SVG with a transparent background. It is shown whole, never cropped.
* **Alternative text**: the file name without its extension, with hyphens and underscores read as spaces.
* **Order**: "Badge 1", "Badge 2" and "Badge 3" appear in this order. An empty one leaves no gap.
* **Replace or remove**: adding another file replaces this one; deleting it removes the badge everywhere.

**Example**: health-department.png is read aloud as "health department".

Subcategories do not inherit badges. On a card with no "Card cover" and no "Background image", the first badge may also appear as a faint watermark.';
$string['categoryhero_badge2'] = 'Badge 2';
$string['categoryhero_badge2_help'] = 'The second badge of the category, shown after "Badge 1".

* **File**: an image up to 2 MB, ideally PNG or SVG with a transparent background.
* **"Badge 1" empty**: this one is shown first.
* **Replace or remove**: adding another file replaces this one; deleting it removes the badge everywhere.

**Example**: the badge of a partner institution beside your own.';
$string['categoryhero_badge3'] = 'Badge 3';
$string['categoryhero_badge3_help'] = 'The third badge of the category, shown after "Badge 1" and "Badge 2".

* **File**: an image up to 2 MB, ideally PNG or SVG with a transparent background.
* **Earlier fields empty**: it moves up, leaving no gap.
* **Replace or remove**: adding another file replaces this one; deleting it removes the badge everywhere.

**Example**: the seal of a certification your courses in this category hold.';
$string['categoryhero_bgcolour'] = 'Background colour';
$string['categoryhero_bgcolour_help'] = 'The colour of the band behind the category name, on its page and on its card.

* **How to enter it**: as #rrggbb, typed or picked with the colour swatch beside the field.
* **Contrast**: with "Text colour" it must reach 4.5:1, or the form is not saved. The contrast panel checks the pair as you type and suggests colours.

**Example**: #0a4a85 (a deep blue) with white text.

It can be edited only with "Own colours" ticked. Over a photograph, "Overlay intensity" sets how much of this colour covers it.';
$string['categoryhero_cardsummary'] = 'Card text';
$string['categoryhero_cardsummary_help'] = 'The short text under the category name on its card, in the course index and on the page of the category above it.

* **Length**: plain text, up to 160 characters.
* **Empty**: the card shows the beginning of the category description.
* **The category\'s own page**: not affected; it keeps showing the description.

**Example**: "Training for new staff: safety, systems and conduct."';
$string['categoryhero_colourpicker_bg'] = 'Colour picker: background colour';
$string['categoryhero_colourpicker_ink'] = 'Colour picker: text colour';
$string['categoryhero_colours'] = 'Colours';
$string['categoryhero_contrast_apply'] = 'Apply';
$string['categoryhero_contrast_attention'] = 'Needs attention';
$string['categoryhero_contrast_belowaa'] = 'Contrast below the AA minimum ({$a}).';
$string['categoryhero_contrast_excellent'] = 'Excellent';
$string['categoryhero_contrast_fail'] = 'Fail';
$string['categoryhero_contrast_heading'] = 'Accessibility contrast';
$string['categoryhero_contrast_invalidhex'] = 'Enter a valid hex value in both fields to calculate the contrast.';
$string['categoryhero_contrast_min'] = 'min.';
$string['categoryhero_contrast_pass'] = 'Pass';
$string['categoryhero_contrast_ratio'] = 'Contrast ratio';
$string['categoryhero_contrast_smalltextnote'] = 'Small text with low contrast harms readability - increase the contrast.';
$string['categoryhero_contrast_suggest_bg'] = 'Change background colour';
$string['categoryhero_contrast_suggest_heading'] = 'Suggestions to reach {$a}';
$string['categoryhero_contrast_suggest_text'] = 'Change text colour';
$string['categoryhero_contrast_wcag_aa'] = 'WCAG AA';
$string['categoryhero_contrast_wcag_aaa'] = 'WCAG AAA';
$string['categoryhero_contrast_wcagversion'] = 'WCAG 2.2';
$string['categoryhero_contrastfloor'] = 'These colours read {$a->ratio}:1; the minimum is {$a->floor}:1. Use a suggestion of the contrast panel.';
$string['categoryhero_cover'] = 'Card cover';
$string['categoryhero_cover_help'] = 'The still image of the category\'s card, in the course index and on the page of the category above it.

* **Shape**: wide and short, around 640 x 300 pixels. What does not fit is cropped.
* **Empty**: the card uses the "Background image"; with neither, it shows only the colour.
* **Replace or remove**: adding another file replaces it; deleting it brings back the "Background image".

**Example**: a photo of a class in session, 640 x 300 pixels.';
$string['categoryhero_covervideo'] = 'Cover video';
$string['categoryhero_covervideo_help'] = 'A short film that plays on the category\'s card.

* **Playing**: it starts without sound when the mouse rests on the card, and repeats. On touch screens, with the keyboard, or on a device set to reduce motion, it plays only with the play button. Sound is turned on with its own button.
* **File**: MP4 or WebM, up to the site\'s "Cover video size limit".
* **No subtitles**: nothing in the film may depend on speech.
* **Replace or remove**: adding another file replaces it; deleting it leaves the card with its still image.

**Example**: 10 seconds of a training session, in 720p.

Add a "Card cover" too: it is what shows before the film plays.';
$string['categoryhero_defaultsort'] = 'Default organisation';
$string['categoryhero_defaultsort_help'] = 'How the category page is organised for someone who has not chosen an organisation.

* **Theme default (by area)**: follows the theme, which organises by area.
* **By area**: one card for each subcategory. A category without subcategories simply lists its courses.
* **A-Z**: the courses in one list, by name.
* **Recent**: the courses in one list, latest start date first.

**When to use each one**

* Subcategories that people recognise: "By area".
* People look for a course by its name: "A-Z".
* Classes open all the time and the newest matter most: "Recent".
* No preference: "Theme default (by area)".

Readers can change it under "Organise". The choice of a logged-in reader is remembered, and a link that names an organisation keeps it.';
$string['categoryhero_defaultsort_theme'] = 'Theme default (by area)';
$string['categoryhero_descriptionheader'] = 'Description';
$string['categoryhero_fold'] = 'Collapse';
$string['categoryhero_image'] = 'Background image';
$string['categoryhero_image_help'] = 'The photograph of the category, mainly the one behind the band at the top of its page.

* **On the page**: only with the "Band with a background image" option of "Hero layout", under the colour set by "Overlay intensity".
* **On the card**: used while there is no "Card cover".
* **In shared links**: it is the picture shown when the link to the public page is shared.
* **Empty**: the page and shared links use the "Site-wide hero image"; if the site has none, the band shows only the colour.

**Example**: a landscape photo of a training session, 1920 x 1080 pixels.

Keep what matters in the middle: shared links crop it from the centre to 1200 x 630 pixels. Use a photo at least 1200 pixels wide.';
$string['categoryhero_inheritedabove'] = 'Without colours of its own, this category uses the colours of a category above it.';
$string['categoryhero_inheritedfrom'] = 'Without colours of its own, this category uses the colours of {$a}.';
$string['categoryhero_inheritedtheme'] = 'Without colours of its own, this category uses the theme\'s colours: no category above it has any.';
$string['categoryhero_inkcolour'] = 'Text colour';
$string['categoryhero_inkcolour_help'] = 'The colour of the text on the band: the name, the tagline and the description.

* **How to enter it**: as #rrggbb, typed or picked with the colour swatch beside the field.
* **Contrast**: against "Background colour" it must reach 4.5:1, or the form is not saved.
* **Keyboard focus**: the outline around the button in focus on the band uses this colour too.

**Example**: #ffffff (white) on a dark background; #1d2125 on a pale one.

It can be edited only with "Own colours" ticked.';
$string['categoryhero_invalidchoice'] = 'This is not one of the choices offered.';
$string['categoryhero_invalidcolour'] = 'Enter a colour as #rrggbb.';
$string['categoryhero_invalidvideo'] = 'This file is not an MP4 or a WebM video. Choose a file whose contents really are one: the name of a file is not what is checked.';
$string['categoryhero_layout'] = 'Hero layout';
$string['categoryhero_layout_compact'] = 'Compact, title only';
$string['categoryhero_layout_image'] = 'Band with a background image';
$string['categoryhero_layout_solid'] = 'Band in a solid colour';
$string['categoryhero_nav'] = 'Category appearance';
$string['categoryhero_overlay'] = 'Overlay intensity';
$string['categoryhero_overlay_60'] = 'Light - 60%';
$string['categoryhero_overlay_78'] = 'Medium - 78%';
$string['categoryhero_overlay_90'] = 'Strong - 90%';
$string['categoryhero_overlay_help'] = 'How much of the "Background colour" covers the photograph.

* **Transparent - 0%**: no colour; the photograph as it is.
* **Light - 60%**: the photograph stands out.
* **Medium - 78%**: a balance between photograph and text.
* **Strong - 90%**: the text stands out; the photograph is faint.

**When to use each one**

* A dark, calm photograph that should be seen: "Light - 60%".
* A bright or busy photograph: "Medium - 78%" or "Strong - 90%".
* A pale "Background colour": "Strong - 90%".
* A photograph on which you have checked that the text reads well: "Transparent - 0%".

<div class="alert alert-info mb-0" markdown="span">The contrast panel measures the colours without the photograph, so check the result on the page. This field appears only with the "Band with a background image" layout.</div>';
$string['categoryhero_overlay_transparent'] = 'Transparent - 0%';
$string['categoryhero_owncolours'] = 'Own colours';
$string['categoryhero_owncolours_help'] = 'Whether this category has colours of its own.

* **Ticked**: "Background colour" and "Text colour" belong to this category, and also apply to the subcategories that have none of their own.
* **Unticked**: the category uses the colours of the nearest category above it that has its own, or the theme\'s. The two fields show those colours and cannot be edited.

**When to use each one**

* The category has its own visual identity: tick it.
* It should follow the area it belongs to: leave it unticked.

**Example**: tick it on "Health" and choose green; "Nursing", inside it and unticked, turns green too.

Only the two colours are inherited. The layout, the overlay, the texts and the images are not.';
$string['categoryhero_owncolours_label'] = 'Use colours of its own for this category';
$string['categoryhero_pairpreview'] = 'Preview of the pair on the solid band';
$string['categoryhero_pencil'] = 'Customise category';
$string['categoryhero_public'] = 'Public page';
$string['categoryhero_publicsummary'] = 'Public description';
$string['categoryhero_publicsummary_help'] = 'One or two sentences about the category for people outside the platform, shown under the link when its public page is shared.

* **Length**: plain text, up to 200 characters.
* **Empty**: the shared link carries no description.
* **On the page itself**: visitors read the "Public page text", not this one.

**Example**: "Free short courses on first aid, open to the community."';
$string['categoryhero_publicsummary_toolong'] = 'The public description is limited to {$a} characters, which is what a share preview shows.';
$string['categoryhero_publictext'] = 'Public page text';
$string['categoryhero_publictext_help'] = 'What a visitor who is not logged in reads on the category\'s public page.

* **Not the category description**: that one is for people who are logged in.
* **Images and videos**: the buttons only link to media published elsewhere. A pasted or dropped image stops the form from saving.
* **Empty**: visitors see no text there.

**Example**: who the courses are for, how to enrol, and a link to a presentation video.

<div class="alert alert-info mb-0" markdown="span">It is used only once the category is public, and is not shown with the "Compact, title only" layout.</div>';
$string['categoryhero_publictext_nofiles'] = 'This text can only link to media published somewhere else, and an image pasted or dropped into it is stored nowhere. Remove it and use its address instead.';
$string['categoryhero_saved'] = 'Category appearance saved.';
$string['categoryhero_tagline'] = 'Tagline';
$string['categoryhero_tagline_help'] = 'A short sentence shown under the category name, in the band of its page.

* **Length**: up to 160 characters.
* **Description**: the category description is still shown below it.
* **Empty**: nothing is added.

**Example**: "Learning that goes with you into the field."

It is not shown with the "Compact, title only" layout, nor while the reader has the band collapsed.';
$string['categoryhero_unfold'] = 'Expand';
$string['categoryherofallback'] = 'Site-wide hero image';
$string['categoryherofallback_desc'] = 'The photograph behind a category banner whose layout asks for an image while the category has none. Shared links to that category show it too.

At least 1200 pixels wide, with the subject in the middle: shared links crop it from the centre.';
$string['categorynavigation'] = 'Category navigation';
$string['categorypageenabled'] = 'Show the category showcase';
$string['categorypageenabled_desc'] = 'The theme\'s category page: the courses of the category and its subcategories that the person may discover, as cards or a list, with each one\'s enrolment state, search, filters and favourites.

* **Yes**: the showcase replaces the category page. Boost Union\'s "Course listing presentation" does not apply.
* **No**: the category page is Boost Union\'s, whatever the other settings of this tab say.';
$string['categorypagesize'] = 'Courses per page';
$string['categorypagesize_desc'] = 'How many courses the page lists before offering the next page.';
$string['categorypublicclient'] = 'Live listing for visitors';
$string['categorypublicclient_desc'] = 'Lets a public category page search, filter and change page without reloading, through a web service that needs no login.

* **Ticked**: the service answers only what the public page shows the same visitor, and refuses logged-in sessions and categories that are not public.
* **Unticked**: the public pages still work, reloading for every search, filter and page.

<div class="alert alert-warning mb-0" markdown="span">Before ticking it, limit the rate of requests to <code>/lib/ajax/service-nologin.php</code> in the web server.</div>';
$string['categorypublicenabled'] = 'Serve public categories to visitors';
$string['categorypublicenabled_desc'] = 'The public page of a category that "Course discoverability" (local_unlistedcourses) marks public, for visitors who are not logged in: its banner and public courses, with previews for shared links.

* **Yes**: those pages are served, at <code>/theme/dimensions/category.php?id=N</code>.
* **No**: every anonymous request gets the login page, whatever state a category is in. The states stay stored.';
$string['categoryrelevantareas'] = 'Offer only the areas with something for the person';
$string['categoryrelevantareas_desc'] = 'Whether a logged-in person is offered only the areas (categories) with something for them.

* **Yes**: an area appears only if, somewhere below it, the person is enrolled, has applied, keeps a favourite, or could join a course (an open method, a later enrolment period or guest access).
* **No**: every area the person may browse.

Nothing is locked: courses of a hidden area are still found by search and in the listing above it, and its address opens. Category managers see their categories in full; visitors are not affected.';
$string['categoryrootpublic'] = 'Serve the root of the course index to visitors';
$string['categoryrootpublic_desc'] = 'The root of the course index, the directory of top-level categories, for visitors who are not logged in, at <code>/theme/dimensions/category/0</code>.

* **Ticked**: only the top-level categories marked public get a card. The page names no course and has no search, filter or favourites.
* **Unticked**: visitors asking for the root get the login page, as for a category that is not public.

The categories keep their states either way.';
$string['categorystatesort'] = 'Group courses by enrolment state';
$string['categorystatesort_desc'] = 'Whether a category page groups the courses by the person\'s enrolment state.

* **Yes**: enrolled or applied first, then those they could join, then the rest, with status chips counting each state.
* **No**: the category\'s order alone, without status chips. Faster: choose it for a category tree of more than ten thousand courses.';
$string['categorytreedepth'] = 'Navigation depth';
$string['categorytreedepth_all'] = 'Every level';
$string['categorytreedepth_desc'] = 'How many levels below the current category the navigation offers: the tree beside the listing and the "By area" accordion.

* **Every level**: the whole subtree.
* **1 to 4**: that many levels; a deeper category opens from the "Go to …" button of the nearest one shown.

Only the navigation is limited: the listing always holds every course of the subtree.';
$string['categoryunavailable'] = 'This category is not available.';
$string['choosereadme'] = 'Dimensions is a child theme of Boost Union. It looks and behaves like Boost Union and adds its own category showcase, landing pages and focus mode on top of it.';
$string['compass_kind_course'] = 'course';
$string['compass_kind_courses'] = 'courses';
$string['compass_kind_event'] = 'event';
$string['compass_kind_events'] = 'events';
$string['compass_kind_trail'] = 'trail';
$string['compass_kind_trails'] = 'trails';
$string['competency_classreport_activity'] = 'Activity';
$string['competency_classreport_activityonly'] = 'Only the competencies of the activity "{$a}" are shown.';
$string['competency_classreport_alllearners'] = 'All learners';
$string['competency_classreport_back'] = 'Back to the class report';
$string['competency_classreport_bandlabel'] = 'Figures of the class';
$string['competency_classreport_bar'] = 'Class report filters';
$string['competency_classreport_bycompetency'] = 'By competency';
$string['competency_classreport_cap'] = 'The report shows the first {$a->shown} of the {$a->total} competencies, in the course\'s order. A learner\'s breakdown, opened from their name, lists every competency, and the activity filter keeps the competencies of one activity.';
$string['competency_classreport_caption'] = 'Learners and their competency ratings';
$string['competency_classreport_cardproficient'] = 'proficient';
$string['competency_classreport_collapseall'] = 'Collapse all';
$string['competency_classreport_column'] = '{$a}';
$string['competency_classreport_columnlimit'] = 'At most {$a} competencies can be shown at once. Hide one to show another.';
$string['competency_classreport_empty'] = 'No learner to list yet.';
$string['competency_classreport_expandall'] = 'Expand all';
$string['competency_classreport_filter'] = 'Rating in {$a}';
$string['competency_classreport_grid'] = 'Learners by competency';
$string['competency_classreport_learner'] = 'Learner';
$string['competency_classreport_less'] = 'Less';
$string['competency_classreport_loadband'] = 'Loading the figures';
$string['competency_classreport_loaderror'] = 'The report could not be loaded.';
$string['competency_classreport_loading'] = 'Loading the learners';
$string['competency_classreport_lowestfirst'] = 'the lowest proficiency first';
$string['competency_classreport_more'] = 'More';
$string['competency_classreport_morefilters'] = 'Open the Moodle table';
$string['competency_classreport_morefiltershelp'] = 'Filters by name and by the identity fields are set in the Moodle table.';
$string['competency_classreport_mountfailed'] = 'The report view did not load. The Moodle table shows the same learners.';
$string['competency_classreport_next'] = 'Next';
$string['competency_classreport_nocompetencies'] = 'No competency column is shown.';
$string['competency_classreport_nocompetency'] = 'No competency is linked to this course yet.';
$string['competency_classreport_nocompetencymodule'] = 'No competency of this course is linked to the chosen activity.';
$string['competency_classreport_nofacets'] = 'Show a competency column to filter by its rating.';
$string['competency_classreport_nogroup'] = 'This course keeps its groups separate and you are in none of them, so the report lists no learner.';
$string['competency_classreport_nomatch'] = 'No learner matches';
$string['competency_classreport_nomatchhelp'] = 'Clear a filter or the search to see more.';
$string['competency_classreport_nooptionmatch'] = 'No rating matches.';
$string['competency_classreport_notrated'] = 'Not rated';
$string['competency_classreport_of'] = '{$a->part} of {$a->whole}';
$string['competency_classreport_pageof'] = 'Page {$a->page} of {$a->pages}';
$string['competency_classreport_pages'] = 'Pages';
$string['competency_classreport_percent'] = '{$a}%';
$string['competency_classreport_perpage'] = 'Per page';
$string['competency_classreport_picker'] = 'Go to a learner';
$string['competency_classreport_pickererror'] = 'The learners could not be loaded.';
$string['competency_classreport_pickermore'] = '{$a} more. Search by name to find them.';
$string['competency_classreport_pickernone'] = 'No learner matches.';
$string['competency_classreport_previous'] = 'Previous';
$string['competency_classreport_proficient'] = 'Proficient';
$string['competency_classreport_proficienttile'] = 'Proficient';
$string['competency_classreport_range'] = '{$a->from}-{$a->to} of {$a->total}';
$string['competency_classreport_ratingsgiven'] = 'Ratings given';
$string['competency_classreport_resize'] = 'Resize the column {$a}';
$string['competency_classreport_retry'] = 'Retry';
$string['competency_classreport_saveerror'] = 'Your last choice was not saved, so this list does not follow it.';
$string['competency_classreport_scrollhint'] = 'Scroll the table sideways to see every competency.';
$string['competency_classreport_search'] = 'Search by name';
$string['competency_classreport_searchoptions'] = 'Search the {$a} ratings';
$string['competency_classreport_showall'] = 'Show all {$a}';
$string['competency_classreport_showless'] = 'Show less';
$string['competency_classreport_tableview'] = 'Moodle table';
$string['competency_classreport_thing'] = 'learner';
$string['competency_classreport_things'] = 'learners';
$string['competency_classreport_unratedsub'] = 'No rating in these competencies';
$string['competency_classreport_unratedtile'] = 'Not rated yet';
$string['competency_courseclass'] = 'In the class';
$string['competency_courseclassnone'] = 'No learner to rate in this course yet.';
$string['competency_courseclassnote'] = 'Counts the learners enrolled in this course who can be rated in it.';
$string['competency_courseclassnotrated'] = '{$a} not rated';
$string['competency_courseclassproficient'] = '{$a->proficient} of {$a->learners} proficient';
$string['competency_courseclassrated'] = '{$a} rated, not proficient';
$string['competency_coursecmdone'] = 'Completed on {$a}';
$string['competency_coursecmoutcome'] = 'When the activity is completed:';
$string['competency_coursecmtodo'] = 'Not completed yet';
$string['competency_courseevidencemany'] = '{$a->count} pieces of evidence from this course, the latest on {$a->date}';
$string['competency_courseevidencenone'] = 'No evidence from this course yet';
$string['competency_courseevidenceone'] = '1 piece of evidence from this course, on {$a}';
$string['competency_evidenceactions'] = 'Actions for {$a}';
$string['competency_evidenceaddress'] = 'Address';
$string['competency_evidenceby'] = 'Recorded by';
$string['competency_evidenceclearall'] = 'Clear all';
$string['competency_evidenceclearfilters'] = 'Clear filters';
$string['competency_evidenceclose'] = 'Close the details';
$string['competency_evidencecompetency'] = 'Competency';
$string['competency_evidencecount'] = '{$a} records';
$string['competency_evidencecountone'] = '1 record';
$string['competency_evidencedetail'] = 'Details of the selected record';
$string['competency_evidencefailed'] = 'The platform\'s records could not be loaded.';
$string['competency_evidencefeeds'] = 'Feeds {$a}';
$string['competency_evidencefilter_competency'] = 'Competency';
$string['competency_evidencefilter_course'] = 'Course';
$string['competency_evidencefilter_plan'] = 'Learning plan';
$string['competency_evidencefilterchip'] = '{$a->group}: {$a->value}';
$string['competency_evidencefilters'] = 'Filters';
$string['competency_evidencefilterscount'] = 'Filters applied: {$a}';
$string['competency_evidencefind_competency'] = 'Search {$a} competencies';
$string['competency_evidencefind_course'] = 'Search {$a} courses';
$string['competency_evidencefind_plan'] = 'Search {$a} learning plans';
$string['competency_evidencefold'] = '{$a->count} records from {$a->component} in {$a->month}';
$string['competency_evidencefoldearlier'] = '{\$a->count} earlier records from {\$a->component}';
$string['competency_evidencefoldearlierone'] = '1 earlier record from {\$a->component}';
$string['competency_evidencefoldone'] = '1 record from {$a->component} in {$a->month}';
$string['competency_evidencekind_activity'] = 'Activity completed';
$string['competency_evidencekind_course'] = 'Course completed';
$string['competency_evidencekind_prior'] = 'Evidence of prior learning';
$string['competency_evidencekind_rating'] = 'Rating';
$string['competency_evidencekind_record'] = 'Record';
$string['competency_evidencekind_restore'] = 'Restored with a course';
$string['competency_evidencekind_rule'] = 'Competency rule met';
$string['competency_evidencekind_unlinked'] = 'Evidence of prior learning unlinked';
$string['competency_evidenceloading'] = 'Loading the platform\'s records';
$string['competency_evidencemore'] = 'Show older records';
$string['competency_evidencenolink'] = 'No competency linked';
$string['competency_evidencenomatch'] = 'No record matches.';
$string['competency_evidencenone_competency'] = 'No competency matches.';
$string['competency_evidencenone_course'] = 'No course matches.';
$string['competency_evidencenone_plan'] = 'No learning plan matches.';
$string['competency_evidenceperiod'] = 'Period';
$string['competency_evidenceperiod_month'] = 'This month';
$string['competency_evidenceperiod_quarter'] = 'Last three months';
$string['competency_evidenceperiod_year'] = 'Last twelve months';
$string['competency_evidenceperiodclear'] = 'Clear period';
$string['competency_evidenceperiodfrom'] = 'From';
$string['competency_evidenceperiodrange'] = '{$a->from} to {$a->to}';
$string['competency_evidenceperiodset'] = 'Period: {$a}';
$string['competency_evidenceperiodsince'] = 'From {$a}';
$string['competency_evidenceperiodto'] = 'To';
$string['competency_evidenceperioduntil'] = 'Until {$a}';
$string['competency_evidenceremovefilter'] = 'Remove filter {$a}';
$string['competency_evidenceretry'] = 'Try again';
$string['competency_evidencescope'] = 'Origin';
$string['competency_evidencescope_all'] = 'All';
$string['competency_evidencescope_platform'] = 'From the platform';
$string['competency_evidencescope_prior'] = 'Prior learning';
$string['competency_evidencesearch'] = 'Search records';
$string['competency_evidencesearchchip'] = 'Search: {$a}';
$string['competency_evidenceshow'] = 'Show results';
$string['competency_learner_about'] = 'About this competency';
$string['competency_learner_activities'] = 'Activities that build it';
$string['competency_learner_behind'] = 'Behind the rating';
$string['competency_learner_below_course'] = 'Not yet proficient.';
$string['competency_learner_below_plan'] = 'Below the level this plan asks for.';
$string['competency_learner_change'] = '{$a}: choose another competency';
$string['competency_learner_cleared'] = 'The rating was removed by {$a->name} on {$a->date}.';
$string['competency_learner_coursecompetencies'] = 'Competencies of this course';
$string['competency_learner_delete'] = 'Delete this evidence: {$a}';
$string['competency_learner_done'] = 'Completed {$a}';
$string['competency_learner_evidence'] = 'Evidence';
$string['competency_learner_evidence_course'] = 'Evidence in this course';
$string['competency_learner_fewer'] = 'Show fewer';
$string['competency_learner_goal'] = 'the goal';
$string['competency_learner_inreview'] = 'In review with {$a}';
$string['competency_learner_meets_course'] = 'Proficient.';
$string['competency_learner_meets_plan'] = 'Meets the level this plan asks for.';
$string['competency_learner_more'] = 'Show {$a} more';
$string['competency_learner_new_many'] = '{$a} new';
$string['competency_learner_new_one'] = '1 new';
$string['competency_learner_next'] = 'Next competency: {$a}';
$string['competency_learner_nobody'] = 'Nobody has rated it by hand.';
$string['competency_learner_notrated'] = 'Not rated yet';
$string['competency_learner_notset'] = 'No rating has been set here yet.';
$string['competency_learner_plancompetencies'] = 'Competencies of this plan';
$string['competency_learner_plans'] = 'Learning plans with it';
$string['competency_learner_previous'] = 'Previous competency: {$a}';
$string['competency_learner_rated'] = 'Rated \'{$a}\' by hand';
$string['competency_learner_ratedby'] = 'Rated by {$a->name} on {$a->date}.';
$string['competency_learner_recheck'] = 'Check whether the rating still holds.';
$string['competency_learner_removed'] = 'Rating removed by hand';
$string['competency_learner_scale'] = 'The scale, lowest value first';
$string['competency_learner_set_activity'] = 'Set by finishing an activity on {$a}.';
$string['competency_learner_set_course'] = 'Set by finishing the course on {$a}.';
$string['competency_learner_set_hand'] = 'Rated by hand on {$a}.';
$string['competency_learner_set_other'] = 'Set on {$a}.';
$string['competency_learner_set_restored'] = 'Restored with a course on {$a}.';
$string['competency_learner_set_rule'] = 'Set by the rule of the competency on {$a}.';
$string['competency_learner_since'] = 'Since the rating';
$string['competency_learner_since_many'] = '{$a} new pieces of evidence since this rating.';
$string['competency_learner_since_one'] = '1 new piece of evidence since this rating.';
$string['competency_navactivity'] = 'Filter by activity';
$string['competency_notproficient'] = 'Not proficient';
$string['competency_person_change'] = '{$a}: choose another learner';
$string['competency_person_next'] = 'Next learner: {$a}';
$string['competency_person_nextdue'] = 'Next due';
$string['competency_person_others'] = 'Other learners';
$string['competency_person_previous'] = 'Previous learner: {$a}';
$string['competency_person_proficient'] = 'proficient in the plan';
$string['competency_person_proficientcourse'] = 'proficient in the course';
$string['competency_planactions'] = 'Actions for {$a}';
$string['competency_planclearall'] = 'Clear all';
$string['competency_planclearfilters'] = 'Clear filters';
$string['competency_plancount'] = '{$a} plans';
$string['competency_plancountone'] = '1 plan';
$string['competency_planfavourites'] = 'Favourites only';
$string['competency_planfilterchip'] = '{$a->group}: {$a->value}';
$string['competency_planfilters'] = 'Filters';
$string['competency_planfilterscount'] = 'Filters applied: {$a}';
$string['competency_planfindmore'] = '{$a} more: refine the search.';
$string['competency_planfindnone'] = 'No value matches.';
$string['competency_planfindvalues'] = 'Search {$a} values';
$string['competency_plannomatch'] = 'No plan matches.';
$string['competency_planorganise'] = 'Organise';
$string['competency_planremovefilter'] = 'Remove filter {$a}';
$string['competency_planscope'] = 'Plan status';
$string['competency_planscope_active'] = 'Active';
$string['competency_planscope_complete'] = 'Completed';
$string['competency_planscope_draft'] = 'Drafts';
$string['competency_planscope_review'] = 'In review';
$string['competency_plansearch'] = 'Search plans';
$string['competency_plansearchchip'] = 'Search: {$a}';
$string['competency_planshow'] = 'Show results';
$string['competency_plansort'] = 'Sort by';
$string['competency_plansort_due'] = 'Due date';
$string['competency_plansort_modified'] = 'Last change';
$string['competency_plansort_name'] = 'Name';
$string['competency_usercourse_actions'] = 'Actions';
$string['competency_usercourse_activities'] = 'Linked activities';
$string['competency_usercourse_band'] = 'Summary';
$string['competency_usercourse_by'] = 'By';
$string['competency_usercourse_caption'] = 'Evidence in this course, newest first';
$string['competency_usercourse_evidence'] = 'Evidence in this course';
$string['competency_usercourse_latest'] = 'Most recent:';
$string['competency_usercourse_note'] = 'Note';
$string['competency_usercourse_plans'] = 'In learning plans';
$string['competency_usercourse_planslist'] = 'Learning plans with this competency';
$string['competency_usercourse_what'] = 'What happened';
$string['competency_usercourse_when'] = 'When';
$string['competencyheading'] = 'Competency pages';
$string['competencytab'] = 'Competencies';
$string['configtitle'] = 'Dimensions';
$string['contest_afterfrom'] = 'Then: {$a->stage}, from {$a->date}';
$string['contest_afteron'] = 'Then: {$a->stage}, on {$a->date}';
$string['contest_alsoopen'] = 'Also open: {$a}';
$string['contest_barnote'] = 'until {$a}';
$string['contest_before'] = 'Before: {$a}.';
$string['contest_beforeby'] = 'Before: {$a}, changed by';
$string['contest_cancelled'] = 'Selection cancelled';
$string['contest_dateandreference'] = '{$a->date} · {$a->reference}';
$string['contest_datesdonothold'] = 'The dates of the schedule do not hold until a new notice.';
$string['contest_dayattime'] = '{$a->day}, at {$a->time}';
$string['contest_dayleft'] = '1 day left';
$string['contest_daysleft'] = '{$a} days left';
$string['contest_daytime'] = '{$a->day}, {$a->time}';
$string['contest_filemeta'] = '{$a->type}, {$a->size}';
$string['contest_fmtday'] = '%d %B %Y';
$string['contest_fmtdayshort'] = '%d %B';
$string['contest_fmthour'] = '%H:%M';
$string['contest_from'] = 'From {$a}';
$string['contest_hours'] = '{$a->day}, from {$a->start} to {$a->end}';
$string['contest_index'] = 'On this page';
$string['contest_lastday'] = 'Last day';
$string['contest_login'] = 'Log in';
$string['contest_login_candidate'] = 'I am a candidate: log in';
$string['contest_login_registered'] = 'I have registered: log in';
$string['contest_next'] = 'Next stage';
$string['contest_noend'] = 'No end date';
$string['contest_nothing'] = 'There is nothing of the notice board to show here: no board of this course feeds this page, or you may not see it. See the course.';
$string['contest_now'] = 'Now';
$string['contest_ongoing'] = 'Going on';
$string['contest_openresult'] = 'Open the result';
$string['contest_original'] = 'Original notice';
$string['contest_over'] = 'Selection finished';
$string['contest_previousdeadline'] = 'The previous deadline was {$a}';
$string['contest_publications'] = 'Notices';
$string['contest_publicrecord'] = 'This page stays here as the public record of the selection.';
$string['contest_publishedtoday'] = 'Published today';
$string['contest_range'] = '{$a->start} to {$a->end}';
$string['contest_read_amendment'] = 'Read the amendment';
$string['contest_read_announcement'] = 'Read the announcement';
$string['contest_read_notice'] = 'Read the notice';
$string['contest_read_result'] = 'Read about the result';
$string['contest_read_summons'] = 'Read the summons';
$string['contest_readnotice'] = 'Read the notice';
$string['contest_readupdated'] = 'Read the updated notice';
$string['contest_record'] = 'This page stays here as the record of the selection.';
$string['contest_registration_cancelled'] = 'Cancelled';
$string['contest_registration_cancelledtext'] = 'The selection was cancelled, and nobody registers any more.';
$string['contest_registration_ended'] = 'Registration ended on {$a}.';
$string['contest_registration_open'] = 'Open';
$string['contest_registration_opens'] = 'Registration opens on {$a}.';
$string['contest_registration_over'] = 'Closed';
$string['contest_registration_soon'] = 'Soon';
$string['contest_registration_suspended'] = 'Suspended';
$string['contest_registration_suspendedtext'] = 'Nobody registers on this page while the selection is suspended.';
$string['contest_registration_visitor'] = 'You log in or create your account and come back to finish.';
$string['contest_schedule'] = 'Schedule';
$string['contest_seeall'] = 'See all {$a} notices';
$string['contest_seeschedule'] = 'See the schedule';
$string['contest_since'] = 'Since {$a}';
$string['contest_stage'] = 'Stage';
$string['contest_stageuntil'] = '{$a->stage}, until {$a->date}';
$string['contest_suspended'] = 'Selection suspended';
$string['contest_today'] = 'Today';
$string['contest_undated'] = 'Date to be set';
$string['contest_until'] = 'Until {$a}';
$string['contest_untilsentence'] = 'Until {$a}.';
$string['contest_updated'] = 'Updated on {$a}';
$string['contest_updatedprevails'] = 'The updated text puts the notice and its amendments together, to make reading easier. The published documents prevail.';
$string['contest_withdrawn'] = 'Withdrawn';
$string['contest_withdrawndates'] = 'Published on {$a->published}. Withdrawn on {$a->withdrawn}';
$string['contest_withdrawnreason'] = 'Reason: {$a}';
$string['contest_withzone'] = '{$a->time} ({$a->zone})';
$string['coursenotice_changecategorydiscoverability'] = 'Change the category\'s discoverability';
$string['coursenotice_changediscoverability'] = 'Change the discoverability';
$string['coursenotice_chip_guest'] = 'Guest access on';
$string['coursenotice_chip_guestaccess'] = 'Viewing as a guest';
$string['coursenotice_chip_guestenrol'] = 'Guest access';
$string['coursenotice_chip_guestenrolpassword'] = 'Guest access with password';
$string['coursenotice_chip_hidden'] = 'Hidden course';
$string['coursenotice_chip_hiddencategory'] = 'Hidden category';
$string['coursenotice_chip_landing'] = 'Landing page · {$a}';
$string['coursenotice_chip_landingmodality'] = 'Landing page · {$a->model} {$a->modality}';
$string['coursenotice_chip_loginonly'] = 'Login only';
$string['coursenotice_chip_public'] = 'Public';
$string['coursenotice_chip_publicwithheld'] = 'Public, not in effect';
$string['coursenotice_chip_selfenrol'] = 'Self enrolment without key';
$string['coursenotice_chip_switchedrole'] = 'Role switched';
$string['coursenotice_chip_unlisted'] = 'Unlisted';
$string['coursenotice_chip_unlistedcategory'] = 'Unlisted category';
$string['coursenotice_copy'] = 'Copy {$a}';
$string['coursenotice_copyquick'] = 'Copy the address: {$a}';
$string['coursenotice_editcategory'] = 'Edit the category';
$string['coursenotice_hiddencategoryanon'] = 'A category above this course is hidden. A course inside a hidden category is never shown to visitors who are not logged in, and only people allowed to see hidden categories find it by browsing the course catalogue.';
$string['coursenotice_hiddencategorytext'] = 'The category “{$a}” is hidden. A course inside a hidden category is never shown to visitors who are not logged in, and only people allowed to see hidden categories find it by browsing the course catalogue.';
$string['coursenotice_landing'] = 'Landing page';
$string['coursenotice_landingsub'] = 'Enrolment page';
$string['coursenotice_loginonlytext'] = 'Whoever is not logged in goes to the login page and comes back to the landing page afterwards. For the preview to appear on social networks, the course needs to be public.';
$string['coursenotice_open'] = 'Open {$a} in a new tab';
$string['coursenotice_promotitle'] = 'Promotion';
$string['coursenotice_publichiddentext'] = 'The course is hidden, and a hidden course is never shown to visitors who are not logged in.';
$string['coursenotice_publiclead'] = 'Public:';
$string['coursenotice_publictext'] = 'anybody with the link sees the landing page and its preview on social networks, without logging in.';
$string['coursenotice_publicwithheldlead'] = 'Public, but not in effect:';
$string['coursenotice_publicwithheldtext'] = 'the course is set to public, yet whoever is not logged in still goes to the login page, and a shared link shows no preview on social networks.';
$string['coursenotice_title'] = 'Course notices';
$string['coursenotice_toggle'] = 'Show details';
$string['coursenotice_unlistedcategoryanon'] = 'A category above this course is unlisted. Visitors who are not logged in never see a course inside it, whatever the course\'s own setting, and course listings show the course only to the category\'s cohort members, people with a role in the category, staff, and people enrolled in or applying to this course.';
$string['coursenotice_unlistedcategorytext'] = 'The category “{$a}” is unlisted. Visitors who are not logged in never see a course inside it, whatever the course\'s own setting, and course listings show the course only to the category\'s cohort members, people with a role in the category, staff, and people enrolled in or applying to this course.';
$string['coursenotice_unlistedlead'] = 'Unlisted:';
$string['coursenotice_unlistedtext'] = 'only staff and people who are enrolled in the course, have an application awaiting a decision or could enrol right now learn that it exists. Anybody else who opens the landing page address, logged in or not, is told it is not available.';
$string['darkcontrolcolor'] = 'Control colour in dark mode';
$string['darkcontrolcolor_desc'] = 'The colour that fills controls on a dark page. A hexadecimal colour such as #03a51a.

* It fills ticked checkboxes, chosen options, switches that are on, progress bars and range sliders.
* A colour too dark for the page is lightened until it reads at the 3:1 contrast WCAG asks of a control; any other is used as it is.
* Buttons, links and the light mode keep their colours.

**Example**: with the dark green brand #024600, the controls are drawn in a pale green in dark mode. #03a51a makes them a vivid green.

Empty, the controls take the dark mode brand colour of Boost Union, lightened in the same way, and without one a colour derived from the brand colour. A Boost Union flavour with a brand colour of its own never takes the colour set here: its controls follow its own dark mode brand colour, or its brand colour.

<div class="alert alert-info mb-0" markdown="span">No effect while "Enable colour modes" is off in the Boost theme settings: the site is always light.</div>';
$string['darkmodeheading'] = 'Dark mode';
$string['darkmodeheading_desc'] = 'How this theme draws the pages in the dark colour mode. The site\'s dark logos ("Logo" and "Compact logo") and dark colours ("Primary brand color", "Link brand color", "Button brand color" and the others) are set on Boost Union\'s "Look" page, on the "Dark mode" tab of each setting. A colour of this page with the tabs "Light mode" and "Dark mode", such as "Navbar edge colour", is set for the dark mode on its own row.';
$string['darkpalette'] = 'Dark palette';
$string['darkpalette_adaptive'] = 'Adaptive';
$string['darkpalette_core'] = 'Moodle default';
$string['darkpalette_desc'] = 'The colours of the dark colour mode.

* **Moodle default**: Moodle\'s dark greys; brand and status colours are lightened until they read, which makes them paler.
* **Adaptive**: each light colour gets its dark counterpart and keeps its hue: backgrounds and tinted panels darken, text and links lighten, cards stand lighter than the page. Like Safari\'s adaptive dark mode, in every browser. A dark mode colour set in Boost Union, for the site or in a flavour, is used instead of the derived one, and lightened only where it would not read.

**When to use each one**

* The site keeps Moodle\'s look, or other plugins were styled for Moodle\'s dark greys: **Moodle default**.
* The brand colour, status labels and tinted notices should stay recognisable in dark mode: **Adaptive**.

**Example**: with **Adaptive**, a link in the brand blue #0f6cbf is drawn #67b5fd in dark mode, and an information notice keeps a dark blue background instead of a near-black one.

<div class="alert alert-info mb-0" markdown="span">No effect while "Enable colour modes" is off in the Boost theme settings: the site is always light.</div>';
$string['dimensions:viewguide'] = 'See every course of a category in the calendar\'s Live view';
$string['drawer_back'] = 'Back to {$a}';
$string['drawer_browse'] = 'Browse';
$string['drawer_nav'] = 'Site navigation';
$string['drawer_openparent'] = 'Go to {$a}';
$string['drawer_progress'] = '{$a->completed} of {$a->total} completed';
$string['drawer_resume'] = 'Continue where you left off';
$string['entity:coursecompetency'] = 'Course competency rating';
$string['event_category_branding_updated'] = 'Category appearance updated';
$string['event_settings_imported'] = 'Theme settings imported';
$string['event_wishlist_updated'] = 'Favourite updated on the category showcase';
$string['flavourchoice_saved'] = 'Your look was saved.';
$string['flavourchoice_unavailable'] = 'This look cannot be chosen on this site.';
$string['flavourcssfailed'] = 'The stylesheet of flavour {$a} was not stored: the theme\'s own rules are missing from the compiled sheet, so its SCSS did not compile.';
$string['flavoursitedefault'] = 'Site default';
$string['focusmode'] = 'Focus mode on activities';
$string['focusmode_bar'] = 'Focus mode';
$string['focusmode_close'] = 'Exit focus mode';
$string['focusmode_close_title'] = 'Back to the ordinary page of this activity';
$string['focusmode_close_title_site'] = 'Leave the course for the site home page';
$string['focusmode_completionkicker'] = 'To complete';
$string['focusmode_desc'] = 'The site-wide switch of focus mode, a reading layout for activities without the site\'s navigation.

* **Yes**: each course turns it on in its settings ("Focus mode on activities"). A learner may also open or leave it from the navbar button on any activity, for the rest of the session in that course.
* **No**: nothing of focus mode is loaded, and the box leaves the course settings. Each course keeps its answer for when it is turned back on.

<div class="alert alert-info mb-0" markdown="span">To see an activity\'s ordinary page once, for support, add <code>?focusoff=1</code> to its address.</div>';
$string['focusmode_enter'] = 'Focus mode';
$string['focusmode_enter_title'] = 'Open this activity in focus mode';
$string['focusmode_more'] = 'More';
$string['focusmode_status_off'] = 'Focus mode off';
$string['focusmode_status_on'] = 'Focus mode on';
$string['focusmode_unavailable'] = 'Focus mode is not available here.';
$string['focusmode_width'] = 'Wide reading column';
$string['focusmodedefaultwidth'] = 'Default width';
$string['focusmodedefaultwidth_contracted'] = 'Contracted (830px, the activity page width)';
$string['focusmodedefaultwidth_desc'] = 'The reading column a person sees until they choose one; each choice is remembered.

* **Contracted (830px, the activity page width)**: shorter lines, for long texts.
* **Expanded (1200px, the content maximum)**: room for wide tables and media.';
$string['focusmodedefaultwidth_expanded'] = 'Expanded (1200px, the content maximum)';
$string['focusmodeexcludedpagetypes'] = 'Excluded page types';
$string['focusmodeexcludedpagetypes_desc'] = 'Pages that always open in the ordinary layout, whatever the course says. One page type per line.

**Example**: <code>mod-quiz-attempt</code>, a quiz attempt.

A page\'s type is the id of its body element without the <code>page-</code> prefix.';
$string['focusmodefield_category'] = 'Focus mode';
$string['focusmodefield_enabled'] = 'Focus mode on activities';
$string['focusmodefield_enabled_desc'] = 'Activities of this course open in focus mode: a bar with the activity name in place of the navbar, the course index on the left, no breadcrumb or tabs. Learners leave it with "Exit focus mode".';
$string['focusmodeheading'] = 'Focus mode on activities';
$string['focusmodenewcourses'] = 'Default for new courses';
$string['focusmodenewcourses_desc'] = 'Whether courses created from now on start with focus mode on.

Existing courses keep their answer: when this default changes, the previous one is written into the courses that never chose (on the next cron run on large sites).';
$string['focusmodetab'] = 'Focus mode';
$string['guesthomepage'] = 'Guest home page';
$string['guesthomepage_desc'] = 'Where the guest account goes when it opens the site\'s home page, from the logo, the Home link or the breadcrumb.

* **Site home page**: the site\'s front page.
* **Custom URL**: the address in "Guest home page URL".

<div class="alert alert-info mb-0" markdown="span">Applies only while "Start page for users" is a URL: Moodle would send the guest there too, and a page meant for accounts refuses it. The site setting is not changed.</div>';
$string['guesthomepage_site'] = 'Site home page';
$string['guesthomepage_url'] = 'Custom URL';
$string['guesthomepageheading'] = 'Guest account';
$string['guesthomepageurl'] = 'Guest home page URL';
$string['guesthomepageurl_desc'] = 'The page of this site the guest account opens with "Custom URL", starting with a slash.

**Example**: <code>/course/index.php</code>, the course index.

An empty or invalid address leads to the site home page.';
$string['guestnav_card_text'] = 'Create an account to enrol in open courses, keep your progress and receive your certificates.';
$string['guestnav_card_title'] = 'New here?';
$string['guestnav_chip'] = 'Guest';
$string['guestnav_chip_label'] = 'Guest access: what you can do here';
$string['guestnav_explain'] = 'As a guest you can read the materials of the courses open to guests. To enrol, hand in work and keep your progress, log in.';
$string['guestnav_signup'] = 'Create account';
$string['identityfield_fullname'] = 'Full name (site format)';
$string['identityfield_profile'] = 'Profile field: {$a}';
$string['identityfieldsheading'] = 'Who the person is shown as';
$string['identityfieldsheading_desc'] = 'The fields that identify the logged-in person in the navbar and in the "Profile layer". By default the full name, as Moodle shows it. Under "Log in as", the fields of the account logged in as.';
$string['identitylines'] = 'Further lines';
$string['identitylines_desc'] = 'The fields shown under the title in the "Profile layer", in the order listed here.

**Example**: "Email address" and "ID number" for staff identified by a registration number.

An empty field, or one whose text is the same as the title, is skipped.';
$string['identitynavbar'] = 'Name in the navbar';
$string['identitynavbar_desc'] = 'The field shown beside the avatar in the navbar.

**Example**: "Alternate name" where people go by a chosen name.

When the field is empty, or is a profile field the person may not see, the full name is shown.';
$string['identitypatterns'] = 'Display patterns';
$string['identitypatterns_desc'] = 'Formats or partly hides a field wherever the settings above show it. One <code>field=pattern</code> per line.

* **<code>#</code>**: shows the next letter or digit of the value.
* **<code>\\*</code>**: hides it, shown as •.
* **Any other character**: shown as written.

**Example**: <code>username=\\*\\*\\*.###.###-\\*\\*</code> shows <code>12345678909</code> as <code>•••.456.789-••</code>.

Fields: <code>fullname</code>, <code>alternatename</code>, <code>firstname</code>, <code>username</code>, <code>email</code>, <code>idnumber</code>, and <code>profile_field_shortname</code> for a custom profile field. Only letters and digits fill the pattern, so stored separators are ignored; a value of another length is shown as stored.

<div class="alert alert-warning mb-0" markdown="span">Applies only to the navbar and the "Profile layer". Moodle still shows the whole field on its own pages, such as the profile and the participants list.</div>';
$string['identitypatterns_duplicate'] = 'Line {$a->line}: this field already has a pattern on an earlier line ({$a->text}).';
$string['identitypatterns_noequals'] = 'Line {$a->line}: write the field, an equals sign and the pattern ({$a->text}).';
$string['identitypatterns_noslot'] = 'Line {$a->line}: the pattern needs at least one # or * ({$a->text}).';
$string['identitypatterns_unknownfield'] = 'Line {$a->line}: this is not one of the fields listed below ({$a->text}).';
$string['identitytab'] = 'Identity';
$string['identitytitle'] = 'Title in the profile layer';
$string['identitytitle_desc'] = 'The field shown as the title beside the photo in the "Profile layer".

When the field is empty, or is a profile field the person may not see, the full name is shown.';
$string['invalidcourseid'] = 'This course is not available.';
$string['kit_allgroupings'] = 'Every grouping';
$string['kit_alwaysshown'] = 'Always shown';
$string['kit_any'] = 'Any';
$string['kit_cards'] = 'Cards';
$string['kit_clearall'] = 'Clear all';
$string['kit_clearfilters'] = 'Clear filters';
$string['kit_cleartext'] = 'Clear text';
$string['kit_columns'] = 'Columns';
$string['kit_columnsets'] = 'Sets';
$string['kit_count'] = '{$a->count} {$a->things}';
$string['kit_defaultcolumns'] = 'Default columns';
$string['kit_download'] = 'Download';
$string['kit_facetchip'] = '{$a->facet}: {$a->value}';
$string['kit_favourites'] = 'Favourites';
$string['kit_favouritescount'] = 'Favourites ({$a})';
$string['kit_filters'] = 'Filters';
$string['kit_filtersinforce'] = 'Filters: {$a} in force';
$string['kit_groupby'] = 'Group by';
$string['kit_grouping'] = 'Grouping';
$string['kit_list'] = 'List';
$string['kit_more'] = '{$a} more: refine the search.';
$string['kit_moregrouping'] = '{$a} more: refine the search or pick a grouping.';
$string['kit_new'] = 'New';
$string['kit_nomatch'] = 'No option matches.';
$string['kit_organise'] = 'Organise';
$string['kit_removefilter'] = 'Remove filter {$a}';
$string['kit_resetwidths'] = 'Reset column widths';
$string['kit_searchchip'] = 'Search: {$a}';
$string['kit_searchoptions'] = 'Search {$a} options';
$string['kit_show'] = 'Show results';
$string['kit_showcount'] = 'Show {$a}';
$string['kit_sortby'] = 'Sort by';
$string['kit_startfilter'] = 'Start with a filter';
$string['kit_table'] = 'Table';
$string['kit_view'] = 'View';
$string['kit_viewauto'] = 'Automatic';
$string['kit_viewautohint'] = 'Cards on a narrow screen';
$string['landing_accesscourse'] = 'Access course';
$string['landing_accessheading'] = 'Access';
$string['landing_address'] = 'Public address';
$string['landing_addresscopied'] = 'Address copied';
$string['landing_addressrouteroff'] = 'This site\'s web server is not set up for Moodle\'s router, so the landing page has no short address yet. Share the address above meanwhile.';
$string['landing_alreadyenrolled'] = 'You are enrolled in this course';
$string['landing_applybutton'] = 'Request enrolment';
$string['landing_applynote'] = 'Subject to approval. You will be notified by email.';
$string['landing_badges'] = 'Institutions';
$string['landing_choicenames'] = 'Applicants cannot tell these enrolment methods apart: they have no custom name and grant the same role. Give each one a custom name on the course\'s enrolment methods page. Only those who configure enrolment see this.';
$string['landing_choicenooffer'] = 'No closing date or limit of places';
$string['landing_closed'] = 'Enrolments are unavailable at the moment. Contact your organisation\'s focal point.';
$string['landing_comparia'] = '{$a->online} hours online and {$a->inperson} hours in person';
$string['landing_compcity'] = 'In {$a}';
$string['landing_compinperson'] = '{$a}h in person';
$string['landing_compmeetingsin'] = '{$a->meetings} in {$a->city}';
$string['landing_componline'] = '{$a}h online';
$string['landing_conditionalnote'] = 'This course unlocks when you complete {$a}.';
$string['landing_copyaddress'] = 'Copy address';
$string['landing_daysleft'] = '{$a} days to go';
$string['landing_enrolbutton'] = 'Enrol';
$string['landing_enrolheading'] = 'Enrolment';
$string['landing_enrolledlogin'] = 'Already enrolled? Log in';
$string['landing_enrolpaybutton'] = 'Enrol and pay';
$string['landing_expirednote'] = 'Your enrolment ended on {$a}.';
$string['landing_factstart'] = 'Start';
$string['landing_fmtdatebig'] = '%d %b %Y';
$string['landing_fmtdayshort'] = '%d/%m';
$string['landing_fmttime'] = '%Hh%M';
$string['landing_fmtweekday'] = '%A';
$string['landing_guestaddress'] = 'Enter as guest';
$string['landing_guestaddressnotpublic'] = 'This course is not public, so this address only takes in people who are already logged in; anybody else is asked to log in.';
$string['landing_guestaddresssub'] = 'Skips the landing page';
$string['landing_guestbutton'] = 'Access as guest';
$string['landing_guestentrybutton'] = 'Enter now';
$string['landing_guestentryheading'] = 'Opening “{$a}”…';
$string['landing_guestentryheadingpress'] = 'Enter “{$a}”';
$string['landing_guestentrymessage'] = 'You are entering as a guest.';
$string['landing_guestentrymessagepress'] = 'Press the button to enter as a guest.';
$string['landing_guestnote'] = 'No enrolment needed: you browse the course as a guest.';
$string['landing_guestviewlink'] = 'Open the course as a guest';
$string['landing_heldnote'] = 'Materials and certificates are available to enrolled participants, inside the course.';
$string['landing_heldon'] = 'Held on {$a}';
$string['landing_hours'] = '{$a} hours';
$string['landing_inpersonworkloadtoobig'] = 'The in-person workload cannot exceed the total workload ({$a} hours).';
$string['landing_keynote'] = 'An enrolment key is required.';
$string['landing_live'] = 'Live online';
$string['landing_livechip'] = 'Live classes';
$string['landing_loginbutton'] = 'Log in to enrol';
$string['landing_loginnote'] = 'After logging in you will come back to this page.';
$string['landing_manage_course'] = 'Access the course';
$string['landing_manage_event'] = 'Access the event';
$string['landing_managenote_course'] = 'Shown only to those who manage this course.';
$string['landing_managenote_event'] = 'Shown only to those who manage this event.';
$string['landing_nodeadline'] = 'This event takes enrolments until it is held: no enrolment end date is set on {$a}. Set one in the enrolment method, and the landing page will show it.';
$string['landing_offerapplications'] = 'Up to {$a} applications';
$string['landing_offerclosesindays'] = 'Closes in {$a} days';
$string['landing_offerclosestoday'] = 'Closes today at {$a}';
$string['landing_offerclosestomorrow'] = 'Closes tomorrow';
$string['landing_offerdatetime'] = '{$a->date}, {$a->time}';
$string['landing_offerseat'] = '{$a} seat';
$string['landing_offerseats'] = '{$a} seats';
$string['landing_offeruntil'] = 'Enrolment until {$a}';
$string['landing_oneday'] = '1 day to go';
$string['landing_pendingheading'] = 'Application sent';
$string['landing_pendingnote'] = 'Sent on {$a}. You will be notified by email when it is decided.';
$string['landing_prerequisitebutton'] = 'View prerequisite';
$string['landing_price_accessday'] = 'Access for 1 day after payment';
$string['landing_price_accessdays'] = 'Access for {$a} days after payment';
$string['landing_price_gatewaylist'] = '{$a->list} or {$a->last}';
$string['landing_price_gateways'] = 'Pay with {$a}';
$string['landing_price_surcharge'] = 'A payment method fee may apply at checkout';
$string['landing_programbutton'] = 'See program';
$string['landing_programnote'] = 'This course is part of your program. It is released to you after the previous step.';
$string['landing_programnoteuntil'] = 'This course is part of your program. It is released to you on {$a}.';
$string['landing_related'] = 'Related courses';
$string['landing_scheduledend'] = 'Available until {$a}.';
$string['landing_scheduledheading'] = 'Your access starts on {$a}';
$string['landing_schedulednote'] = 'You are enrolled in this course. It opens to you on that date.';
$string['landing_selfnote'] = 'Immediate access after confirmation.';
$string['landing_selfpacednote'] = 'at your own pace';
$string['landing_selfpacedonline'] = 'A self-paced course is always online. Choose "Online", or change the study format to "Tutored".';
$string['landing_shortcodeexhausted'] = 'No free short code could be found for this landing page. Try again later.';
$string['landing_subscribebutton'] = 'Subscribe';
$string['landing_summary_less'] = 'See less';
$string['landing_summary_more'] = 'See more';
$string['landing_suspendednote'] = 'Your enrolment in this course is suspended.';
$string['landing_ticketlive'] = 'Live, from wherever you are';
$string['landing_ticketlivesub'] = 'Broadcast on the platform';
$string['landing_ticketsite'] = 'On site';
$string['landing_ticketsitein'] = 'On site, in {$a}';
$string['landing_today'] = 'Today';
$string['landing_tracksheading'] = 'Choose how to take part';
$string['landing_trail_calendar'] = 'View in the calendar';
$string['landing_trail_continue'] = 'Continue: {$a}';
$string['landing_trail_continueshort'] = 'Continue';
$string['landing_trail_coursecount'] = '{$a} courses';
$string['landing_trail_dayleft'] = '1 day left';
$string['landing_trail_daysleft'] = '{$a} days left';
$string['landing_trail_donedate'] = 'Completed on {$a}';
$string['landing_trail_due'] = 'Expected completion by {$a}';
$string['landing_trail_enrolled'] = 'You are enrolled in this trail';
$string['landing_trail_factcourses'] = 'Courses';
$string['landing_trail_factperiod'] = 'Period';
$string['landing_trail_ghost'] = 'This course is not open to the public.';
$string['landing_trail_kind'] = 'Course trail';
$string['landing_trail_onecourse'] = '1 course';
$string['landing_trail_period'] = 'From {$a->from} to {$a->to}';
$string['landing_trail_periodfrom'] = 'From {$a}';
$string['landing_trail_progress'] = '{$a->done} of {$a->count} courses completed';
$string['landing_trail_sequence'] = '{$a} courses in sequence';
$string['landing_trail_startson'] = 'Starts on {$a}';
$string['landing_trail_state_closed'] = 'Closed';
$string['landing_trail_state_current'] = 'In progress';
$string['landing_trail_state_done'] = 'Completed';
$string['landing_trail_state_late'] = 'Overdue';
$string['landing_trail_state_locked'] = 'Locked';
$string['landing_trail_state_notrequired'] = 'No longer required';
$string['landing_trail_state_upcoming'] = 'Up next';
$string['landing_trail_stepnumber'] = 'Course {$a}';
$string['landing_trail_steps'] = 'Courses of the trail';
$string['landing_trail_until'] = 'Until {$a}';
$string['landing_trail_whenjoin'] = '{$a->a} · {$a->b}';
$string['landing_videocourse'] = 'Course presentation';
$string['landing_videoevent'] = 'Event presentation';
$string['landing_videorecording'] = 'Event recording';
$string['landing_videourlinvalid'] = 'No enabled media player embeds this address. Use a YouTube video address (or Vimeo, once its media player is enabled on the site).';
$string['landing_viewlink'] = 'View the enrolment landing page';
$string['landing_viewlinknote'] = 'This is the public address to share. It opens the enrolment landing page as it is saved right now, so save your changes first to see them there.';
$string['landing_waitlistedheading'] = 'You are on the waiting list';
$string['landing_workloadsplit'] = '{$a->online} online + {$a->inperson} in person';
$string['landingdefault_none'] = 'None';
$string['landingdefaultformat'] = 'Study format';
$string['landingdefaultformat_desc'] = 'The study format a new course starts with. It matters only for the "Course" model: events show no format.

<div class="alert alert-warning mb-0" markdown="span">Do not pair a self-paced default with an in-person or hybrid "Modality": the course form refuses the pair until its creator changes one of them.</div>';
$string['landingdefaultmodality'] = 'Modality';
$string['landingdefaultmodality_desc'] = 'The modality a new course starts with.';
$string['landingdefaultmodel'] = 'Enrolment page model';
$string['landingdefaultmodel_desc'] = 'The enrolment page model a new course starts with.

Choosing a model gives every new course a landing page, until its editors empty the field.';
$string['landingdefaultsheading'] = 'Defaults for new courses';
$string['landingdefaultsheading_desc'] = 'The values a new course starts with in its "Course landing page" fields. Its creator sees them preselected and may change them.

* **None**: the field\'s own default under Course custom fields applies.

Existing, restored and duplicated courses never change, and changing a value here writes nothing.';
$string['landingfield_address'] = 'Address';
$string['landingfield_address_desc'] = 'Street address of the venue, shown on the enrolment card of in-person offerings.';
$string['landingfield_audience'] = 'Target audience';
$string['landingfield_audience_desc'] = 'Who this course is for. Rendered as a section of the enrolment landing page.';
$string['landingfield_category'] = 'Course landing page';
$string['landingfield_certification'] = 'Certification';
$string['landingfield_certification_desc'] = 'What the participant receives on completion. Rendered as a section of the enrolment landing page.';
$string['landingfield_city'] = 'City';
$string['landingfield_city_desc'] = 'City where an in-person course or event takes place. The enrolment landing page gives it top billing on in-person offerings.';
$string['landingfield_crest1'] = 'Badge 1';
$string['landingfield_crest1_desc'] = 'Institutional badge shown on the enrolment landing page, first position of the grid (top left). PNG or SVG with a transparent background, fitted inside a 100px square, never cropped. The file name without its extension is the alternative text of the image, with hyphens and underscores read as spaces: name the file after the institution.';
$string['landingfield_crest2'] = 'Badge 2';
$string['landingfield_crest2_desc'] = 'Second position of the badge grid (top right). Same rules as the first badge.';
$string['landingfield_crest3'] = 'Badge 3';
$string['landingfield_crest3_desc'] = 'Third position of the badge grid (bottom left). Same rules as the first badge.';
$string['landingfield_crest4'] = 'Badge 4';
$string['landingfield_crest4_desc'] = 'Fourth position of the badge grid (bottom right). Same rules as the first badge.';
$string['landingfield_format'] = 'Study format';
$string['landingfield_format_desc'] = 'Courses only: whether participants study alone, at their own pace, or with a tutor following the class. A self-paced course is always online, with no live classes and nothing in person.';
$string['landingfield_format_selfpaced'] = 'Self-paced';
$string['landingfield_format_tutored'] = 'Tutored';
$string['landingfield_inpersonworkload'] = 'In-person workload (hours)';
$string['landingfield_inpersonworkload_desc'] = 'Hybrid offerings only: how many of the total hours are spent in person. The rest is online. It cannot exceed the total workload.';
$string['landingfield_liveclasses'] = 'Live classes';
$string['landingfield_liveclasses_desc'] = 'Tick when the course has synchronous classes, broadcast live. Tutored courses only: a self-paced course has no live classes.';
$string['landingfield_liveclasseswhen'] = 'When the live classes happen';
$string['landingfield_liveclasseswhen_desc'] = 'A short line shown with the live classes on the enrolment landing page, such as "Wednesdays, every other week, 7 pm to 8.30 pm". Never the broadcast link: that is delivered inside the course.';
$string['landingfield_meetings'] = 'In-person meetings';
$string['landingfield_meetings_desc'] = 'Hybrid offerings only: a short line about the in-person meetings, such as "2 meetings on Saturdays". The city and the venue are the fields below.';
$string['landingfield_modality'] = 'Modality';
$string['landingfield_modality_desc'] = 'Whether the offering happens online, in person or both (hybrid). Together with the page model it decides what the enrolment landing page emphasises.';
$string['landingfield_modality_hybrid'] = 'Hybrid';
$string['landingfield_modality_inperson'] = 'In-person';
$string['landingfield_modality_online'] = 'Online';
$string['landingfield_model'] = 'Enrolment page model';
$string['landingfield_model_contest'] = 'Selection';
$string['landingfield_model_course'] = 'Course';
$string['landingfield_model_desc'] = 'Which model the enrolment landing page uses for this course: a course page (workload and programme up front), an event page (date and place up front), a trail page (the courses of the trail, in order, up front; offered only where the Subcourse activity is installed) or a selection page (a public contest, a prize or an internal selection; offered only where the Official notices activity is installed). Leave empty to keep the standard enrolment page.';
$string['landingfield_model_event'] = 'Event';
$string['landingfield_model_trail'] = 'Trail';
$string['landingfield_programme'] = 'Programme';
$string['landingfield_programme_desc'] = 'The course programme. Rendered as a section of the enrolment landing page.';
$string['landingfield_publicdescription'] = 'Public description';
$string['landingfield_publicdescription_desc'] = 'One or two sentences about the course for people outside the platform: this is the text a messaging app or social network shows under the link when the enrolment landing page of a public course is shared. Written for an outside audience, reviewed as such, and never replaced by the course summary. Leave it empty and the shared link shows only the course name.';
$string['landingfield_related'] = 'Related courses';
$string['landingfield_related_auto'] = 'Automatic';
$string['landingfield_related_desc'] = 'Whether the enrolment landing page ends with a band of related courses, and which: courses linked to the competencies of this course (for a trail, of the trail and its courses), the ones sharing the same competencies first. Automatic, or left empty, relates by every competency of the course; Manual by the competencies chosen below, among the course\'s own; Off never shows the band. The band shows only when a related course exists that the reader may see.';
$string['landingfield_related_manual'] = 'Manual';
$string['landingfield_related_off'] = 'Off';
$string['landingfield_relatedpairs'] = 'Competencies for related courses';
$string['landingfield_relatedpairs_desc'] = 'The competencies a Manual related courses band relates by, stored as framework and competency ID numbers so the choice survives a backup. The course settings form writes it from the course\'s competencies.';
$string['landingfield_relatedpairs_help'] = 'The competencies that decide which courses appear as related at the end of the course landing page.

* **Courses shown**: those linked to any of the chosen competencies, the ones with more of them first.
* **Competencies offered**: only those linked to this course (for a "Trail", also those of its courses). Link them on the course\'s "Competencies" page first; a new course must be saved before that.
* **Nothing chosen**: no related courses are shown.

**Example**: choose "First aid", and the page suggests the other courses that develop it.

It is used only while "Related courses" is "Manual".';
$string['landingfield_relatedpairs_none'] = 'No competency chosen';
$string['landingfield_relatedpairs_option'] = '{$a->competency} ({$a->idnumber}) · {$a->framework}';
$string['landingfield_shareimage'] = 'Share picture';
$string['landingfield_shareimage_desc'] = 'The picture a messaging app or social network shows under the link when the enrolment landing page of a public course is shared, the pair of the public description. A landscape photo, JPEG or PNG, at least 1200 by 630 pixels: it is cropped from its centre to that shape, so keep what matters in the middle. Never shown on the platform. Leave it empty and the shared link shows the course image; a vector file (SVG) is not used, and the course image stands in for it too.';
$string['landingfield_venue'] = 'Venue';
$string['landingfield_venue_desc'] = 'Name of the venue (building, auditorium), shown with the city on in-person offerings.';
$string['landingfield_videourl'] = 'Presentation video (address)';
$string['landingfield_videourl_desc'] = 'Address of a YouTube video (or Vimeo, once its media player is enabled on the site). The enrolment landing page shows it as a player beside the enrolment card. Once an event has been held, replace the address with the recording: from then on the landing page labels whatever address is here as the recording. Only addresses an enabled media player embeds are accepted.';
$string['landingfield_workload'] = 'Workload (hours)';
$string['landingfield_workload_desc'] = 'Total workload of the course, in hours. Shown as a fact on the enrolment landing page.';
$string['landingheroformat'] = 'Banner format';
$string['landingheroformat_column'] = 'In the content column';
$string['landingheroformat_desc'] = 'How the banner at the top of every course landing page is drawn, the public one included.

* **In the content column**: a card as wide as the text, with rounded corners; the course image fades into the brand colour.
* **Full width**: from edge to edge under the navbar, like the category pages; the text keeps the column\'s edges and the course image is shown whole under the brand colour.';
$string['landingheroformat_fullwidth'] = 'Full width';
$string['landingheroheading'] = 'Banner';
$string['landingrelatedcount'] = 'Related courses shown';
$string['landingrelatedcount_desc'] = 'The most related courses the band at the end of a landing page lists.

A course hides the band with its own "Related courses" field.';
$string['landingrelatedheading'] = 'Related courses';
$string['landingrelatedheading_desc'] = 'Courses that share competencies with the course, listed at the end of its landing page to those who may see them.

<div class="alert alert-info mb-0" markdown="span">Nothing is shown while competencies are disabled on the site.</div>';
$string['landingtab'] = 'Course landing page';
$string['loginshell_mfa_subtitle'] = 'Just confirm it is you';
$string['loginshell_mfa_title'] = 'Two-step verification';
$string['loginshell_musudo_subtitle'] = 'Confirm your identity to use your management privileges';
$string['loginshell_musudo_title'] = 'Privileged session';
$string['lookcohortdescription'] = 'Made by the Dimensions theme: its members are exactly the people who chose this look. Restrict a smart menu by it to show the menu to them; the theme keeps the membership, and core refuses to edit or delete the cohort while the theme owns it.';
$string['lookcohortname'] = 'Look: {$a}';
$string['lookheading'] = 'Look';
$string['lookmenu'] = 'Look';
$string['lookmenufavicons'] = 'Show each look\'s favicon in the look menu';
$string['lookmenufavicons_desc'] = 'Shows an image before each look\'s name in the look menus: the user menu, the side menu and the look choice page.

* **Ticked**: the favicon uploaded to the flavour, or a dot in its brand colour when it has none. The site default shows the site\'s favicon.
* **Unticked**: names only.';
$string['myprograms_all'] = 'All my programs';
$string['myprograms_continue'] = 'Continue';
$string['myprograms_empty_completed'] = 'You have not completed a program yet.';
$string['myprograms_empty_inprogress'] = 'You have no program in progress.';
$string['myprograms_line_completed'] = 'Completed on {$a}';
$string['myprograms_line_due'] = 'Due {$a}';
$string['myprograms_line_ends'] = 'Ends on {$a}';
$string['myprograms_line_starts'] = 'Starts on {$a}';
$string['myprograms_line_wasdue'] = 'Was due {$a}';
$string['myprograms_more'] = 'Showing {$a->shown} of {$a->total}.';
$string['myprograms_scope'] = 'Status';
$string['myprograms_scope_all'] = 'All';
$string['myprograms_scope_completed'] = 'Completed';
$string['myprograms_scope_inprogress'] = 'In progress';
$string['myprograms_seeall'] = 'See all my programs';
$string['myprograms_view'] = 'View program';
$string['navbarautohide'] = 'Hide the navbar while reading';
$string['navbarautohide_activity'] = 'Activity pages';
$string['navbarautohide_course'] = 'The course page';
$string['navbarautohide_desc'] = 'The pages where the navbar slides away while the reader scrolls down, and comes back on the first scroll up.

* **Activity pages**: every activity page.
* **The course page**: the course\'s main page.

The band under the navbar stays at the top, showing the reading progress. The navbar stays while the keyboard focus is in it or one of its menus or a side drawer is open.

None ticked by default. Never in the Moodle app, in focus mode or while Boost Union\'s menu bar is shown.';
$string['navbarcompact'] = 'Compact navbar on tablets';
$string['navbarcompact_desc'] = 'On tablets, the navbar switches to the phone layout when its links do not fit.

* **When**: between tablet and desktop widths, if more than two navigation items would go into the "More" menu.
* **Layout**: the menu button, the logo and the icons on the right; the navigation moves to the side menu.

It follows the window width, the language and the number of items. Never in the Moodle app or in focus mode. Unticked, each width keeps its own layout.';
$string['navbarcontextbar'] = 'Context bar while reading';
$string['navbarcontextbar_desc'] = 'On activity pages and the course page, once the reader scrolls past the title, the navbar shows where they are.

* **What it shows**: the activity\'s (or course\'s) name, the course, "X of Y completed", the activity\'s completion status (read only) and a button that opens the course index.
* **Scrolling up**: brings the navbar back.

Not shown in focus mode, on the front page, in the Moodle app, or to visitors while "Log in and sign-up for visitors" is ticked. Unticked, the navbar does not change while scrolling.';
$string['navbarcontextcolor'] = 'Context bar colour';
$string['navbarcontextcolor_desc'] = 'The background colour of the context bar, so the change from the navbar is noticed.

* **Empty**: a lighter or darker shade of the brand colour.
* **A colour**: in hexadecimal, such as #1d4f91.

The text on it turns white or dark, whichever keeps the contrast readable (WCAG AA).';
$string['navbarcontextcolordarkmode'] = 'Context bar colour (Dark mode)';
$string['navbarcontextcolordarkmode_desc'] = 'The background colour of the context bar while the page is in dark mode. A hexadecimal colour such as #2b3a4a.

* The text on it turns white or dark, whichever reads better.
* A colour neither text reads on is moved, a little lighter or darker, until the contrast is readable (WCAG AA); any other is used as it is.
* The light mode keeps its colour.

**Example**: with #ffd54a for the light mode and #1d4f91 here, the context bar is yellow with dark text on a light page and blue with white text on a dark one.

Empty, the bar has the same colour in both modes.

<div class="alert alert-info mb-0" markdown="span">No effect while "Enable colour modes" is off in the Boost theme settings: the site is always light.</div>';
$string['navbardrawer'] = 'Side menu for logged-in accounts';
$string['navbardrawer_desc'] = 'On a phone, the side menu of a logged-in account.

* **At the top**: a "Continue where you left off" card with the last activity opened and the course\'s progress.
* **Below**: the site navigation and each Boost Union smart menu, in labelled sections.
* **Personal options**: the name, colour mode, look and language are in the "Profile layer".

Visitors and the guest account keep Boost Union\'s menu, with the "New here?" card. Not shown in the Moodle app. Unticked, the menu is Boost Union\'s.';
$string['navbaredge'] = 'Navbar edge';
$string['navbaredge_band'] = 'Band, 3px';
$string['navbaredge_desc'] = 'What is drawn along the bottom of the navbar.

* **Line, 1px**: a thin line in the edge colour.
* **Band, 3px**: the theme\'s signature band in the edge colour.
* **Wide band, 5px**: a heavier band in the edge colour.
* **Soft shadow**, **Medium shadow**, **Strong shadow**: no band; a shadow under the navbar, from a faint lift to a clear one, tinted with the edge colour.
* **None**: neither a band nor a shadow.

When to use each one:

* The site keeps the theme\'s own look: **Band, 3px**.
* The navbar should stand apart from the page without a coloured stripe: **Soft shadow** or **Medium shadow**.
* The band should be seen at once, on a navbar whose colour is close to the page\'s: **Wide band, 5px**.

**Example**: with **Medium shadow** and no edge colour, a site whose brand colour is #0f6cbf shows a blue-tinted shadow under the navbar, and the band only on activity pages and the course page, filling as the page is read.

On activity pages and the course page the band is also the reading progress: with a shadow or **None** it is still drawn there, 3px high, for the progress alone. A flavour that sets <code>--dimensions-navbar-band</code> in its raw SCSS recolours the band whatever is chosen here.';
$string['navbaredge_none'] = 'None';
$string['navbaredge_shadowmedium'] = 'Medium shadow';
$string['navbaredge_shadowsoft'] = 'Soft shadow';
$string['navbaredge_shadowstrong'] = 'Strong shadow';
$string['navbaredge_thin'] = 'Line, 1px';
$string['navbaredge_wide'] = 'Wide band, 5px';
$string['navbaredgecolor'] = 'Navbar edge colour';
$string['navbaredgecolor_desc'] = 'The colour of the line or band under the navbar, and the tint of its shadow. A hexadecimal colour such as #1d4f91.

* The line and the band are drawn in it as it is.
* A shadow is this colour at a low opacity.
* The reading progress band of activity pages and the course page is drawn in it too, whatever "Navbar edge" says.

**Example**: #ffb000 draws an amber band under a navy navbar.

Empty, the colour is derived from the brand colour: for the line and the band, a lighter or darker step of it that stands out from the navbar at the 3:1 contrast WCAG asks of a graphic; for a shadow, the brand colour itself.';
$string['navbaredgecolordarkmode'] = 'Navbar edge colour (Dark mode)';
$string['navbaredgecolordarkmode_desc'] = 'The colour of the line or band under the navbar while the page is in dark mode. A hexadecimal colour such as #7fb2e6.

* The reading progress band of activity pages and the course page is drawn in it too.
* A colour that does not stand out from the dark navbar is made lighter or darker until it does, at the 3:1 contrast WCAG asks of a graphic; any other is used as it is.
* A shadow does not take it: on a dark page every shadow is black.
* The light mode keeps its colour.

**Example**: with #1d4f91 for the light mode and #7fb2e6 here, a dark blue band turns light blue on a dark page.

Empty, the colour of the light mode is used as it is; where that one is empty too, the colour derived from the brand colour, derived again if it does not stand out from the dark navbar.

<div class="alert alert-info mb-0" markdown="span">No effect while "Enable colour modes" is off in the Boost theme settings: the site is always light.</div>';
$string['navbarguestactions'] = 'Log in and sign-up for visitors';
$string['navbarguestactions_desc'] = 'Replaces the navbar\'s "Log in" link with two buttons for visitors: "Log in" and "Create account".

* **"Create account"**: shown only while the site takes sign-ups ("Self registration" under Manage authentication).
* **Guest account**: the sentence "You are currently using guest access" becomes a "Guest" button explaining what a guest can and cannot do.
* **On a phone**: only "Log in" stays in the navbar; the side menu opens with a card offering both.

Not shown in the Moodle app or on the login pages. Unticked, the navbar is Boost Union\'s.';
$string['navbarphone_unread'] = '{$a} unread';
$string['navbarstyle'] = 'Navbar style';
$string['navbarstyle_desc'] = 'The colour of the navigation bar.

* **Dark navbar in the brand colour**: Boost Union\'s "Primary brand color", a flavour\'s, or Boost\'s default blue.
* **Leave it to Boost Union**: Boost Union\'s navbar settings and the flavours decide. For an organisation whose flavour sets its own navbar colour.

On a dark navbar the compact logo is drawn in its dark mode version, in the light mode too. That file is set on Boost Union\'s "Look" page, on the "Dark mode" tab of "Compact logo"; a flavour with a compact logo of its own uses the dark mode version set in the flavour, or keeps its logo as it is without one.

<div class="alert alert-info mb-0" markdown="span">The band or shadow under the navbar ("Navbar edge") is shown with both options. A flavour changes the band\'s colour in its "Raw SCSS" with <code>--dimensions-navbar-band</code>.</div>';
$string['navbarstyle_inherit'] = 'Leave it to Boost Union';
$string['navbarstyle_navy'] = 'Dark navbar in the brand colour';
$string['navgroup_access'] = 'User and access';
$string['navgroup_competencies'] = 'Competencies';
$string['navgroup_courses'] = 'Courses and content';
$string['navgroup_settings'] = 'Settings';
$string['payment_amountperiod'] = '{$a->amount} {$a->period}';
$string['payment_billing'] = 'Billed {$a}';
$string['payment_firstfree_day'] = 'First day free';
$string['payment_firstfree_days'] = 'First {$a} days free';
$string['payment_firstfree_month'] = 'First month free';
$string['payment_firstfree_months'] = 'First {$a} months free';
$string['payment_firstfree_week'] = 'First week free';
$string['payment_firstfree_weeks'] = 'First {$a} weeks free';
$string['payment_firstfree_year'] = 'First year free';
$string['payment_firstfree_years'] = 'First {$a} years free';
$string['payment_invoice'] = 'Payment by invoice';
$string['payment_ongateway'] = '{$a->fact} (with {$a->gateway})';
$string['payment_period_day'] = 'per day';
$string['payment_period_days'] = 'every {$a} days';
$string['payment_period_month'] = 'per month';
$string['payment_period_months'] = 'every {$a} months';
$string['payment_period_week'] = 'per week';
$string['payment_period_weeks'] = 'every {$a} weeks';
$string['payment_period_year'] = 'per year';
$string['payment_period_years'] = 'every {$a} years';
$string['payment_promotioncodes'] = 'Discount codes accepted';
$string['payment_taxexclusive'] = 'Taxes not included';
$string['payment_taxinclusive'] = 'Taxes included';
$string['planownerredirect'] = 'Open a learner\'s own plan in the Dimensions plan overview';
$string['planownerredirect_desc'] = 'Whether learners opening their own learning plan, or a competency in it, on Moodle\'s plan page go to the Dimensions plan overview instead, with that competency open.

* **Yes**: only the plan\'s owner holding <code>local/dimensions:view</code> is taken there. Teachers, managers and administrators opening someone else\'s plan stay on Moodle\'s pages, where rating and review happen.
* **No**: everyone stays on Moodle\'s pages.

<div class="alert alert-info mb-0" markdown="span">An address with <code>noredirect=1</code> keeps Moodle\'s page for the owner too; the overview\'s link to Moodle\'s plan page carries it.</div>';
$string['planscardlayout'] = 'Plan card layout';
$string['planscardlayout_desc'] = 'The layout of the plan cards on the learning plans page (Competencies > Learning plans).

* **Horizontal**: the image beside the text.
* **Vertical**: the image above the text.

The Dimensions block has its own setting for its cards.';
$string['planscardlayout_horizontal'] = 'Horizontal';
$string['planscardlayout_vertical'] = 'Vertical';
$string['pluginname'] = 'Dimensions';
$string['privacy:metadata:cat'] = 'The branding of a course category. Its content is institutional; the only link to a person is the authorship stamp.';
$string['privacy:metadata:cat:timemodified'] = 'When the branding of the category was last saved.';
$string['privacy:metadata:cat:usermodified'] = 'The id of the user who last saved a category branding, kept as an authorship stamp. A data request exports the categories a person last saved, and a deletion request clears the stamp and keeps the branding.';
$string['privacy:metadata:core_cohort'] = 'Each look the setting offers has a cohort, and a person who chooses a look is made a member of its cohort and removed from the others. The membership follows the stored preference and is kept by the cohort subsystem.';
$string['privacy:metadata:preference:calendar_state'] = 'How the person left the theme\'s calendar page: the origins switched off, the course category, the filters and the colouring.';
$string['privacy:metadata:preference:category_herofolded'] = 'Whether the person collapsed the header of the category pages.';
$string['privacy:metadata:preference:category_state'] = 'How the person left each of their most recent category pages: the organisation, the view and the filters, by category.';
$string['privacy:metadata:preference:category_view'] = 'Whether the person prefers cards or a list on a category page.';
$string['privacy:metadata:preference:classreport'] = 'The competencies a person chose as the columns of a course\'s class report of competency ratings, in the course\'s order, and the widths they gave the columns, one preference per course (theme_dimensions_classreport_<course id>), kept until they choose the default columns, the course is deleted or the theme is uninstalled.';
$string['privacy:metadata:preference:coursenotice_collapsed'] = 'Whether the person folded the course notice of the course pages to its one line.';
$string['privacy:metadata:preference:flavour'] = 'The Boost Union flavour the person chose as their look, or the site default.';
$string['privacy:metadata:preference:focus_expanded'] = 'Whether the person widened the reading column in focus mode.';
$string['privacy:metadata:preference:workshopreview'] = 'The works of a Workshop activity a teacher marked as reviewed while the grades were calculated, as short codes that hold no grade and no name, one preference per activity (theme_dimensions_workshopreview_<course id>_<activity id>), kept until the activity or the course is deleted or the theme is uninstalled.';
$string['privacy:metadata:reportbuilder_user_filter'] = 'The filter values a person sets on the class report of competency ratings, which Moodle\'s report builder keeps for that person and that course\'s report until they are cleared.';
$string['privacy:metadata:reportbuilder_user_filter:filterdata'] = 'The filter values, which can hold a name or a rating.';
$string['privacy:metadata:reportbuilder_user_filter:reportid'] = 'The report the values are for, which names the course.';
$string['privacy:metadata:reportbuilder_user_filter:timecreated'] = 'When the values were first set.';
$string['privacy:metadata:reportbuilder_user_filter:timemodified'] = 'When the values were last changed.';
$string['privacy:metadata:reportbuilder_user_filter:usercreated'] = 'The id of the person who set the values.';
$string['privacy:metadata:reportbuilder_user_filter:usermodified'] = 'The id of the person who last changed them.';
$string['privacy:path:branding'] = 'Category branding';
$string['privacy:path:reportfilters'] = 'Class report filters';
$string['profilelayer'] = 'Profile layer';
$string['profilelayer_account'] = 'Account';
$string['profilelayer_desc'] = 'The user button opens a side panel (a bottom sheet on a phone) instead of Boost Union\'s user menu.

* **Top**: picture, the title and lines chosen above, "View profile" and "Edit profile".
* **"My area"**, **"Account"**, **"Display"**: the site\'s user menu items; Preferences and the role switch; colour mode, look and language.
* **Foot**: Log out.

Under "Log in as", it offers the way back. On a phone it also holds the navbar\'s controls (messages, mail, focus mode, edit mode) and, when large text leaves no room for them, the search and the notifications.

Visitors, the guest account and the Moodle app keep Boost Union\'s user menu. Unticked, the user menu is Boost Union\'s.';
$string['profilelayer_display'] = 'Display';
$string['profilelayer_loggedinas'] = 'You are logged in as this user';
$string['profilelayer_myarea'] = 'My area';
$string['profilelayer_scheme'] = 'A colour scheme from the accessibility settings is on and takes the place of these modes.';
$string['programpage_about'] = 'About the program';
$string['programpage_allocation'] = 'Enrolment';
$string['programpage_attendance'] = 'Attendance';
$string['programpage_calendar'] = 'See in calendar';
$string['programpage_certificate'] = 'Certificate';
$string['programpage_certificate_download'] = 'Download certificate';
$string['programpage_certificate_issued'] = 'Your certificate for this program has been issued.';
$string['programpage_certificate_issuing'] = 'You completed the program. Your certificate is being issued and will appear here shortly.';
$string['programpage_certificate_promised'] = 'A certificate comes with the program\'s completion.';
$string['programpage_completed'] = 'Completion';
$string['programpage_content'] = 'Program content';
$string['programpage_continue'] = 'Continue: {$a}';
$string['programpage_courseprogress'] = '{$a}% complete';
$string['programpage_credits'] = 'Credits';
$string['programpage_dayleft'] = '1 day left';
$string['programpage_daysleft'] = '{$a} days left';
$string['programpage_due'] = 'Due';
$string['programpage_duedate'] = 'Due date';
$string['programpage_end'] = 'End';
$string['programpage_enddate'] = 'End date';
$string['programpage_field'] = '{$a->name}: {$a->value}';
$string['programpage_hidden_many'] = '{$a} items not shown';
$string['programpage_hidden_one'] = '1 item not shown';
$string['programpage_itemcount_many'] = '{$a} items';
$string['programpage_itemcount_one'] = '1 item';
$string['programpage_itemsdone'] = '{$a->done} of {$a->total} items complete';
$string['programpage_kind'] = 'Program';
$string['programpage_next'] = 'Next step';
$string['programpage_notset'] = 'Not set';
$string['programpage_participation'] = 'Your participation';
$string['programpage_period'] = '{$a->start} – {$a->end}';
$string['programpage_periodopen'] = 'From {$a}';
$string['programpage_points_many'] = '{$a} points';
$string['programpage_points_one'] = '1 point';
$string['programpage_reason_after'] = 'Released after you complete {$a}';
$string['programpage_reason_previous'] = 'Released after you complete the previous item';
$string['programpage_reason_start'] = 'Opens on {$a}';
$string['programpage_reason_waiting'] = 'Waiting for release';
$string['programpage_rule_allinanyorder'] = 'All in any order';
$string['programpage_rule_allinorder'] = 'All in order';
$string['programpage_rule_atleast'] = '{$a->min} of {$a->total} required';
$string['programpage_rule_minpoints'] = 'At least {$a} points';
$string['programpage_setcount_many'] = '{$a} sets';
$string['programpage_setcount_one'] = '1 set';
$string['programpage_setprogress'] = 'Set {$a->current} of {$a->total} in progress';
$string['programpage_start'] = 'Start';
$string['programpage_status_completed'] = 'Completed';
$string['programpage_status_failed'] = 'Not completed';
$string['programpage_status_future'] = 'Not open yet';
$string['programpage_status_open'] = 'In progress';
$string['programpage_status_overdue'] = 'Overdue';
$string['programpage_step_absent'] = 'Absent';
$string['programpage_step_awaiting'] = 'Awaiting record';
$string['programpage_step_failed'] = 'Failed';
$string['programpage_step_pending'] = 'Completes on {$a}';
$string['programpage_step_present'] = 'Present';
$string['programpage_stepnumber'] = 'Item {$a}';
$string['programpage_why'] = 'Why it hasn\'t opened';
$string['programpage_why_order'] = 'The items here open in order: each one opens once the one before it is complete.';
$string['programpage_why_pending'] = 'The item before it is complete, and its completion takes effect on {$a}; this item opens from that day.';
$string['programpage_why_start'] = 'Your participation in the program starts on {$a}; its items open from that day.';
$string['programpage_why_waiting'] = 'The program releases this item on its own; it opens without anything more from you.';
$string['readingbar_status_complete'] = 'Completed';
$string['readingbar_status_pending'] = 'Pending';
$string['recommendation_customfieldpicture_description'] = 'The landing page badges, the share picture and the rest of the landing page are course custom fields that this theme creates in its own category. The badges and the share picture are of the Picture type (customfield_picture), which is recommended but not required: without it, or with it disabled, those five fields are not created and the landing page and the category listing draw without them, while everything else works. Install the plugin and enable the Picture type under Site administration > Plugins > Custom fields > Manage custom field types to offer them. A field deleted by hand is a warning: use the automatic fix to create the missing fields; it is safe to repeat.';
$string['recommendation_customfieldpicture_summary_missing'] = 'These course custom fields of the landing page are missing: {$a}.';
$string['recommendation_customfieldpicture_summary_ok'] = 'The picture field type is enabled and every course field of the landing page exists.';
$string['recommendation_customfieldpicture_summary_type'] = 'The Picture custom field type (customfield_picture) is not installed or not enabled. It is recommended, not required: without it the landing page has no badges and no share picture, and everything else works.';
$string['recommendation_customfieldpicture_title'] = 'Dimensions: Landing page picture fields';
$string['recommendation_landingaddresses_description'] = 'Whether each landing page gets a short public address (/p/…) in its course settings depends on Moodle\'s router being configured, which is an assertion in config.php plus a web server rewrite, not a theme setting. Until it is, every landing page is shared under its long address. Set up the rewrite and $CFG->routerconfigured; Site administration > Server > Environment reports the router.';
$string['recommendation_landingaddresses_summary_off'] = 'Moodle\'s router is not configured on this site, so every landing page is shared under its long address.';
$string['recommendation_landingaddresses_summary_ok'] = 'Moodle\'s router is configured: each landing page gets a short public address (/p/…) in its course settings.';
$string['recommendation_landingaddresses_title'] = 'Dimensions: Landing page addresses';
$string['recommendation_lookcohorts_description'] = 'A look cohort was deleted, through a web service or another plugin, while a smart menu or menu item was restricted by it. Boost Union then removes the cohort from the rule, which would show the menu to everyone, so the theme hid the menu or item first. The cohort comes back with the next run of the reconcile task; restrict each hidden menu or item again and show it, on Boost Union\'s smart menus page.';
$string['recommendation_lookcohorts_summary_hidden'] = 'Smart menus hidden after their look cohort was deleted: {$a->menus}; menu items: {$a->items}.';
$string['recommendation_lookcohorts_summary_ok'] = 'No smart menu or item is hidden because a look cohort was deleted.';
$string['recommendation_lookcohorts_title'] = 'Dimensions: Smart menus restricted by look';
$string['recommendation_profileveto_description'] = 'This theme narrows who may open another person\'s profile: a person may open it when they can see every profile (moodle/user:viewdetails or moodle/user:viewalldetails at the other person\'s user context), when they come from the page of a course in which the other person is a course contact, or when they share a course with the other person in which they may view the participants (moodle/course:viewparticipants). Everyone else is refused, which closes the gap that makes every teacher\'s profile open to every user. The rule only withholds; it never opens a profile core keeps closed. Core consults it only while "Force users to log in for profiles" (forceloginforprofiles) is on: when it is off, core opens every profile to everyone, visitors included, without asking the theme. Turn it on under Site administration > Security > Site security settings.';
$string['recommendation_profileveto_summary_off'] = 'Core\'s login requirement for profiles is off, so every profile is open to everyone and the theme\'s rule is not applied.';
$string['recommendation_profileveto_summary_ok'] = 'Core requires a login for profiles, so the theme\'s profile rule applies.';
$string['recommendation_profileveto_title'] = 'Dimensions: Profile access rule';
$string['recommendation_relatedshortcode_description'] = 'The [{$a}] shortcode draws a landing page\'s related courses band in any text: a page, a label, a category description. It is read by the Shortcodes filter (filter_shortcodes), which this theme does not require: without the plugin the shortcode does nothing, and with the filter off a text holding it shows it as written. The landing pages\' own band needs neither. Install filter_shortcodes and turn it on under Site administration > Plugins > Filters > Manage filters to use the shortcode.';
$string['recommendation_relatedshortcode_summary_missing'] = 'The Shortcodes filter (filter_shortcodes) is not installed, so the [{$a}] shortcode does nothing.';
$string['recommendation_relatedshortcode_summary_off'] = 'The Shortcodes filter is installed but disabled, so a text holding [{$a}] shows it as written.';
$string['recommendation_relatedshortcode_summary_ok'] = 'The Shortcodes filter is on: [{$a}] draws the related courses band in any text.';
$string['recommendation_relatedshortcode_title'] = 'Dimensions: Related courses shortcode';
$string['recommendation_unlistedcourses_description'] = 'This theme reads the discoverability states of the Course discoverability plugin (local_unlistedcourses) on the category pages, the landing page and the enrolment forwarding, and calls its classes directly. The plugin has no settings, so what is checked is its presence and its upgrade. When it is missing, the anonymous pages answer as if nothing were public, the enrolment ghost check lets everybody through, and the pages that call the plugin directly fail. Install or upgrade it from Site administration > Plugins > Plugins overview.';
$string['recommendation_unlistedcourses_summary_behind'] = 'The Course discoverability plugin is missing or waiting for an upgrade.';
$string['recommendation_unlistedcourses_summary_ok'] = 'The Course discoverability plugin is installed and upgraded.';
$string['recommendation_unlistedcourses_title'] = 'Dimensions: Course discoverability plugin';
$string['related_shortcode_nocompetencies'] = 'manual mode needs competencies="ID number, ID number"';
$string['related_shortcode_nocourse'] = 'it needs a course: course="short name", or a text inside a course';
$string['related_shortcode_noframework'] = 'competencies need the framework they are read in, framework="ID number"';
$string['related_shortcode_notfound'] = 'this site has no {$a}';
$string['related_shortcode_problem'] = 'The related courses shortcode shows nothing here: {$a}.';
$string['report:class_ratings'] = 'Competency ratings of the class';
$string['selectableflavours'] = 'Looks a person may choose';
$string['selectableflavours_desc'] = 'The Boost Union flavours a logged-in person may choose as their own look.

* **Ticked**: offered. The chosen look applies on every page, over the category and cohort rules.
* **None ticked**: nobody chooses; Boost Union\'s rules decide.

Each offered look gets a cohort "Look: …" with the people who chose it, so a smart menu can be shown by look. A look taken off the list keeps its cohort, emptied.

<div class="alert alert-warning mb-0" markdown="span">Offer only flavours that work outside the category they were made for, and do not use a "Look: …" cohort in a flavour\'s own cohort rule.</div>';
$string['settingsoverviewdesc'] = 'With Dimensions, you extend Boost Union with its own category showcase, landing pages and focus mode.';
$string['settingstransfer'] = 'Dimensions: export and import';
$string['settingstransfer_applier_unknown'] = 'Unknown';
$string['settingstransfer_apply'] = 'Apply the ticked rows';
$string['settingstransfer_apply_row'] = 'Apply {$a}';
$string['settingstransfer_back'] = 'Back to export and import';
$string['settingstransfer_code'] = 'Code';
$string['settingstransfer_code_note'] = 'Written as given; it reaches every page of the site.';
$string['settingstransfer_col_actions'] = 'Actions';
$string['settingstransfer_col_applier'] = 'Replaced by';
$string['settingstransfer_col_apply'] = 'Apply';
$string['settingstransfer_col_current'] = 'Current value';
$string['settingstransfer_col_date'] = 'Date';
$string['settingstransfer_col_new'] = 'Value in the file';
$string['settingstransfer_col_outcome'] = 'Outcome';
$string['settingstransfer_col_setting'] = 'Setting';
$string['settingstransfer_col_size'] = 'Size';
$string['settingstransfer_col_status'] = 'Status';
$string['settingstransfer_err_badzip'] = 'The file is not a zip archive this page can read.';
$string['settingstransfer_err_duplicatepath'] = 'The manifest names the same file entry more than once, so the whole file is refused.';
$string['settingstransfer_err_locked'] = 'Another import is running. Try again in a moment.';
$string['settingstransfer_err_malformed'] = 'The file is not shaped as a settings file of Dimensions.';
$string['settingstransfer_err_needszip'] = 'The file lists stored files but is not a zip. Export again from the source site: a configuration with files is downloaded as a zip.';
$string['settingstransfer_err_newerformat'] = 'The file was written by a newer version of Dimensions. Update the theme on this site first.';
$string['settingstransfer_err_nomanifest'] = 'The zip has no manifest.json, so it is not a settings file of Dimensions.';
$string['settingstransfer_err_nosource'] = 'The file to import was not found. Upload it again.';
$string['settingstransfer_err_notjson'] = 'The file is not valid JSON.';
$string['settingstransfer_err_snapshot'] = 'The values the import would replace could not be kept for undo, so nothing was imported.';
$string['settingstransfer_err_snapshotdownload'] = 'This earlier state holds the branding of a category you may not edit, so it is not downloaded for you.';
$string['settingstransfer_err_toolarge'] = 'The file is larger than {$a}, the most an import reads.';
$string['settingstransfer_err_toomany'] = 'The file names more than {$a} settings.';
$string['settingstransfer_err_toomanyentries'] = 'The file holds more than {$a} files.';
$string['settingstransfer_err_toomanyrecords'] = 'The file carries more tables, records or smart menu items than an import reads.';
$string['settingstransfer_err_unsafepath'] = 'The manifest names a file outside the zip\'s files folder, so the whole file is refused.';
$string['settingstransfer_err_wrongformat'] = 'The file is not a settings file of Dimensions.';
$string['settingstransfer_err_zipfailed'] = 'The zip could not be written.';
$string['settingstransfer_export'] = 'Export';
$string['settingstransfer_export_button'] = 'Export settings';
$string['settingstransfer_export_components'] = 'Themes to export';
$string['settingstransfer_export_intro'] = 'Downloads the settings of the themes ticked below, from the pages you can open. Boost Union brings its flavours, smart menus and snippets; Dimensions, the branding of the categories you may edit. Settings with files (logos, images, fonts, snippets) download as a zip, the rest as a JSON file.';
$string['settingstransfer_export_nocomponent'] = 'Choose at least one theme to export.';
$string['settingstransfer_file_matches'] = 'Checksum matches';
$string['settingstransfer_file_mismatch'] = 'Does not match the manifest';
$string['settingstransfer_files_none'] = 'No files';
$string['settingstransfer_ignored'] = 'The zip holds {$a} entries its manifest does not list. They were not read and will not be imported:';
$string['settingstransfer_img_col_change'] = 'Where to change it';
$string['settingstransfer_img_col_file'] = 'File';
$string['settingstransfer_img_col_image'] = 'Image';
$string['settingstransfer_img_col_problems'] = 'What to do';
$string['settingstransfer_img_count'] = '{$a->flagged} of {$a->total} images need attention.';
$string['settingstransfer_img_edit'] = 'Change it';
$string['settingstransfer_img_format'] = 'Uncompressed format';
$string['settingstransfer_img_format_text'] = '{$a} reaches browsers uncompressed: save it as PNG, or as WebP or JPEG for a photo.';
$string['settingstransfer_img_heavy'] = 'Heavy';
$string['settingstransfer_img_heavy_text'] = 'Save it again under {$a}: WebP or JPEG for a photo, PNG for a flat graphic, a minified SVG for a drawing.';
$string['settingstransfer_img_intro'] = 'Images in the export that are larger than the size they are shown at, with what to do and where to change each one. This list only informs: the export is not changed, and nothing here is resized or converted.';
$string['settingstransfer_img_noimages'] = 'The export carries no images.';
$string['settingstransfer_img_none'] = 'None of the {$a} images needs attention.';
$string['settingstransfer_img_notexported'] = 'Will not be exported';
$string['settingstransfer_img_notexported_text'] = 'Larger than {$a}, the most an import reads: the export is refused while this file is here. Replace it with a file under {$a}.';
$string['settingstransfer_img_notsquare'] = 'Not square';
$string['settingstransfer_img_notsquare_text'] = 'Crop it to a square of at most {$a} × {$a} px: browsers squash a favicon that is not square.';
$string['settingstransfer_img_open'] = 'Open the image';
$string['settingstransfer_img_pixels'] = '{$a->width} × {$a->height} px';
$string['settingstransfer_img_title'] = 'Images to optimise';
$string['settingstransfer_img_wide'] = 'Too many pixels';
$string['settingstransfer_img_wide_text'] = 'Resize it so its longest side is at most {$a} px: it is never drawn larger.';
$string['settingstransfer_import'] = 'Import';
$string['settingstransfer_import_button'] = 'Preview the import';
$string['settingstransfer_import_intro'] = 'Upload a settings file exported from this site or another one. The next page shows what it changes before anything is written.';
$string['settingstransfer_importfile'] = 'Settings file';
$string['settingstransfer_importfile_help'] = 'A file made by "Export" on this page, on this site or on another one: a JSON file, or a zip when it carries images and other files.

* **Nothing changes on upload**: a preview shows each current value beside the file\'s, and you tick what to apply.
* **What is imported**: what this site has of Dimensions and Boost Union, on pages you can open, including flavours, smart menus, snippets and category branding. The rest is listed and skipped.
* **Files**: logos, images, fonts and snippets travel in the zip. A damaged file, or one of a type or number its setting does not accept, is not imported.
* **Going back**: what the import replaces is kept under "Earlier states", where it can be restored.

**Example**: theme-dimensions-settings-20261202-1800.zip, exported from the staging site and applied to the production site, logo included.

<div class="alert alert-warning mb-0" markdown="span">A JSON file over 5 MB, a zip over 100 MB or with more than 500 files, or a file from a newer version of Dimensions is refused.</div>';
$string['settingstransfer_note_appliestonothing'] = '{$a}: no key was found on this site, so the flavour applies to nobody by it.';
$string['settingstransfer_note_hidden'] = 'Written hidden: a role or cohort it is restricted to does not exist here, and an empty restriction would show it to everybody.';
$string['settingstransfer_note_hiddenkey'] = 'a restriction the exporter could not see';
$string['settingstransfer_note_item'] = 'Item {$a->item}: {$a->note}';
$string['settingstransfer_note_itemhidden'] = 'written hidden, because a restriction or a course filter lost its keys.';
$string['settingstransfer_note_lost'] = '{$a->field}: not found on this site: {$a->keys}';
$string['settingstransfer_notset'] = 'Not set';
$string['settingstransfer_outcome_applied'] = 'Applied';
$string['settingstransfer_outcome_notapplied'] = 'Not applied';
$string['settingstransfer_preview'] = 'Preview of the import';
$string['settingstransfer_preview_empty'] = 'The file holds nothing to import.';
$string['settingstransfer_preview_intro'] = 'Nothing has changed yet. Applying writes the ticked rows, each with the same checks as saving it on its own page.';
$string['settingstransfer_preview_restore'] = 'Preview of the restore';
$string['settingstransfer_reason_badfilename'] = 'A file name or folder is not one this setting\'s file area accepts.';
$string['settingstransfer_reason_branding'] = 'The branding is not one the category appearance editor accepts: {$a}';
$string['settingstransfer_reason_entrymismatch'] = 'A file is missing from the zip, or does not match the size and checksum its manifest gives.';
$string['settingstransfer_reason_field'] = 'The field {$a} is not of the type this table takes.';
$string['settingstransfer_reason_filesetting'] = 'This setting holds files: it is imported with its files from a zip, not as a value.';
$string['settingstransfer_reason_filetoolarge'] = 'The file {$a} is larger than this setting accepts.';
$string['settingstransfer_reason_filetype'] = 'The file {$a} is of a type this setting does not accept.';
$string['settingstransfer_reason_itemrequired'] = 'The item "{$a->item}" has no {$a->field}, which its type needs, so nothing of this menu is written.';
$string['settingstransfer_reason_nocategory'] = 'No category of this site has this idnumber or this name path.';
$string['settingstransfer_reason_nokey'] = 'The record has no title or location to be matched by.';
$string['settingstransfer_reason_nosnippet'] = 'This site has no such snippet. A built-in snippet comes with Boost Union; an uploaded one needs the uploaded snippets setting imported first.';
$string['settingstransfer_reason_notachoice'] = 'The value is not one of the setting\'s choices.';
$string['settingstransfer_reason_notafilesetting'] = 'This setting holds a value, not files.';
$string['settingstransfer_reason_notanumber'] = 'The value is not a whole number.';
$string['settingstransfer_reason_notastring'] = 'The value is not text.';
$string['settingstransfer_reason_notavideo'] = 'The cover video is not an MP4 or WebM file.';
$string['settingstransfer_reason_notinfile'] = 'The file does not change this setting.';
$string['settingstransfer_reason_novalue'] = 'No value: the setting had none before, and an import cannot clear it.';
$string['settingstransfer_reason_readback'] = 'The setting stored another value than the file\'s.';
$string['settingstransfer_reason_toolong'] = 'The value is longer than {$a}.';
$string['settingstransfer_reason_toomanyfiles'] = 'This setting takes at most {$a} files.';
$string['settingstransfer_reason_twice'] = 'The file names this row twice; only its first record is used.';
$string['settingstransfer_reason_untold'] = 'This row is not in the snapshot by this name, but another record of this table could not be put back and may be this row, so it is not deleted. Delete it on its own page if it is not wanted.';
$string['settingstransfer_reason_vocabulary'] = 'The field {$a} holds a value this table does not offer, so nothing of this record is written.';
$string['settingstransfer_reason_writefailed'] = 'The record could not be written and was rolled back, so the site keeps what it had.';
$string['settingstransfer_restore'] = 'Restore';
$string['settingstransfer_results'] = 'Results of the import';
$string['settingstransfer_results_none'] = 'No setting was ticked.';
$string['settingstransfer_results_summary'] = '{$a->applied} applied, {$a->notapplied} not applied.';
$string['settingstransfer_results_undo'] = 'The values the import replaced are kept under "Earlier states" on the export and import page.';
$string['settingstransfer_showvalue'] = 'Show the value';
$string['settingstransfer_snapshots'] = 'Earlier states';
$string['settingstransfer_snapshots_intro'] = 'Before an import writes, the values it replaces are kept here; the newest {$a} are kept. Restoring one opens the same preview.';
$string['settingstransfer_snapshots_none'] = 'No import has been applied yet.';
$string['settingstransfer_status_changes'] = 'Changes';
$string['settingstransfer_status_invalid'] = 'Invalid';
$string['settingstransfer_status_new'] = 'New';
$string['settingstransfer_status_notallowed'] = 'Not allowed for you';
$string['settingstransfer_status_removes'] = 'Removed by the restore';
$string['settingstransfer_status_unchanged'] = 'Unchanged';
$string['settingstransfer_status_unknown'] = 'Not a setting of this site';
$string['settingstransfer_status_unmappable'] = 'Not mappable';
$string['settingstransfer_table_branding'] = 'Category branding';
$string['settingstransfer_unknowntable'] = 'The file carries records of {$a}, which this site does not import. They were not read.';
$string['settingstransfer_versionwarning'] = 'The file\'s {$a->component} is version {$a->file}; this site has {$a->site}. Check the preview before applying.';
$string['shortcode:relatedcourses'] = 'Shows the courses related to a course through their competencies, as the end of its landing page does.';
$string['shortcode:relatedcourses_help'] = 'Shows the courses related to a course through its competencies, as cards leading to their landing pages. Each reader gets only the courses they may see; with none, nothing is shown.

All attributes are optional:

* **course**: the short name of the course to relate to. By default, the course the text belongs to.
* **framework** and **competencies**: choose the competencies yourself, by the ID number of the framework and their own ID numbers, separated by commas. In a course, only competencies linked to it count.
* **match**: with chosen competencies, **all** keeps only the courses linked to every one; **any**, the default, to at least one.
* **limit**: how many courses, 1 to 12. By default, the number set for the site\'s landing pages.

**When to use each one**

* The text is inside the course: no attribute is needed.
* The text is outside any course: **course**, or **framework** with **competencies**.
* You want to steer the suggestions: **framework** and **competencies**.

**Examples**:

    [relatedcourses]
    [relatedcourses course="LEAD101" limit="3"]
    [relatedcourses framework="FW01" competencies="LID01,LID02" match="all"]

A mistake in the attributes shows a warning only to people who may edit the course. Written in the texts of a course\'s own landing page, it takes the place of the related courses at the end of that page.';
$string['task_empty_look_cohort'] = 'Empty the cohort of a look no longer offered';
$string['task_materialise_focusmode_default'] = 'Write the previous focus mode default into existing courses';
$string['task_reconcile_look_cohorts'] = 'Keep the look cohorts in step with the chosen looks';
$string['task_warm_flavour_css'] = 'Compile the flavour stylesheets no visitor has asked for yet';
$string['unavailableheading'] = 'This content is not available';
$string['unavailablemessage'] = 'This page is not available for your profile. If you believe you should have access, please contact the course administration.';
$string['unavailabletitle'] = 'Content not available';
$string['vitrineheading'] = 'The category page';
$string['vitrinetab'] = 'Category showcase';
$string['workshopassess'] = 'Assess';
$string['workshopassessed'] = 'Assessed';
$string['workshopassessmentnumber'] = 'Assessment {$a}';
$string['workshopassesstitle'] = 'Assess “{$a}”';
$string['workshopaverage'] = 'Your work\'s grade is the average of the {$a} assessments.';
$string['workshopaverageweighted'] = 'Your work\'s grade is the average of the {$a} assessments, each with its weight.';
$string['workshopchangedon'] = 'Last changed on {$a}.';
$string['workshopcriteriacount'] = '{$a->done} of {$a->total} criteria';
$string['workshopdeadline'] = 'Deadline: {$a->date} ({$a->distance}).';
$string['workshopdesign'] = 'Theme\'s layout for the Workshop activity';
$string['workshopdesign_desc'] = 'Draws the pages of the Workshop activity in the theme\'s own layout.

* **Yes**: on a screen 992 pixels wide or more, the work stays on the left while the criteria are filled in on the right; a grid rubric is shown there as one card per criterion. A learner\'s page of the activity says what to do now, with its deadline and its button, and shows the result by criterion once the activity is closed. A teacher\'s page says what needs them in each phase, who sent a work and who is behind, and what is still missing before the phase changes.
* **No**: the activity keeps Moodle\'s own pages.

<div class="alert alert-info mb-0" markdown="span">Only the drawing changes: grades, dates, permissions and forms are the same either way.</div>';
$string['workshoperrorelsewhere'] = 'Also to fix: step {$a}';
$string['workshopexamples'] = 'Examples to practise on';
$string['workshopfinal'] = 'It can no longer be changed.';
$string['workshopfindanystate'] = 'All';
$string['workshopfindasassessor'] = 'of {$a} as assessor';
$string['workshopfindassessed'] = 'Who assessed';
$string['workshopfindassessedby'] = 'Assessed by';
$string['workshopfindauthor'] = 'by';
$string['workshopfindbyname'] = 'By name';
$string['workshopfindbytitle'] = 'By title';
$string['workshopfindcount'] = '{$a->found} of {$a->total}';
$string['workshopfindearned'] = 'earned {$a->grade} of {$a->max}';
$string['workshopfindgave'] = 'gave {$a->grade} of {$a->max}';
$string['workshopfindhigh'] = 'Highest grade';
$string['workshopfindhintassessed'] = 'Name of the assessor';
$string['workshopfindhintsent'] = 'Name or title of the work';
$string['workshopfindhinttitle'] = 'Title of the work';
$string['workshopfindleft'] = 'left {$a} undone';
$string['workshopfindleftundone'] = 'Left an assessment undone';
$string['workshopfindlook'] = 'Look in "{$a}"';
$string['workshopfindlow'] = 'Lowest grade';
$string['workshopfindmissing'] = 'Assessment missing';
$string['workshopfindmore'] = 'Show the other {$a}';
$string['workshopfindnoassessor'] = 'Nobody with this name received works to assess.';
$string['workshopfindnoauthor'] = 'Nobody with this name, and no work with this title.';
$string['workshopfindnostate'] = 'Nobody in this situation.';
$string['workshopfindnotdone'] = 'not done';
$string['workshopfindnotitle'] = 'No work with this title.';
$string['workshopfindnotmade'] = 'Not done';
$string['workshopfindnoweight'] = '{$a}, no weight';
$string['workshopfindorder'] = 'Order';
$string['workshopfindoutside'] = '{$a} more works, by people who are not in this list.';
$string['workshopfindoutsideone'] = '1 more work, by somebody who is not in this list.';
$string['workshopfindreceived'] = 'Received {$a} works';
$string['workshopfindreceivedone'] = 'Received 1 work';
$string['workshopfindsent'] = 'Who sent';
$string['workshopfindshown'] = 'Showing {$a->shown} of {$a->total}';
$string['workshopfindstate'] = 'Situation';
$string['workshopfull'] = 'See the full assessments';
$string['workshopgave'] = 'you gave {$a}';
$string['workshopgrade'] = '{$a->received} of {$a->max}';
$string['workshopheading'] = 'Workshop activity';
$string['workshophowtoassess'] = 'How to assess';
$string['workshophowtosend'] = 'What to send';
$string['workshoplabeldone'] = 'All set';
$string['workshoplabelfornow'] = 'For now';
$string['workshoplabelnow'] = 'What to do now';
$string['workshoplabelwait'] = 'Please wait';
$string['workshoplocked'] = 'Locked';
$string['workshoplocked_text'] = 'Available once you assess the examples.';
$string['workshopmarkcount'] = 'Times marked: {$a}.';
$string['workshopmarks'] = 'What was marked in the {$a} assessments';
$string['workshopmarksone'] = 'What was marked in the assessment';
$string['workshopnext'] = 'Up next';
$string['workshopnextcriterion'] = 'Next criterion';
$string['workshopnogrades'] = 'No grade has been released yet.';
$string['workshopnotassessed'] = 'Not assessed';
$string['workshopnotsent'] = 'You have not sent your work yet.';
$string['workshopnowassess'] = 'Assess {$a} submissions';
$string['workshopnowassessdone'] = 'You have assessed everything';
$string['workshopnowassessdone_phase'] = 'You can review them while this phase is open.';
$string['workshopnowassessdone_until'] = 'You can review them until {$a}.';
$string['workshopnowassessed'] = 'You have assessed {$a->done} of {$a->total}.';
$string['workshopnowassessmore'] = 'Assess {$a} more submissions';
$string['workshopnowassessmoreone'] = 'Assess 1 more submission';
$string['workshopnowassessnone'] = 'There is nothing for you to assess yet';
$string['workshopnowassessnone_text'] = 'Submissions appear here as soon as they are handed out.';
$string['workshopnowassessnotopen'] = 'The assessment opens on {$a}';
$string['workshopnowassessnotopen_text'] = 'You can already see below what you will assess.';
$string['workshopnowassessone'] = 'Assess 1 submission';
$string['workshopnowassessover'] = 'The time to assess is over';
$string['workshopnowassessover_text'] = 'The deadline was {$a}.';
$string['workshopnowassessself'] = 'Assess your own work';
$string['workshopnowevaluating'] = 'The grades are being calculated';
$string['workshopnowexample'] = 'Assess 1 example first';
$string['workshopnowexamples'] = 'Assess {$a} examples first';
$string['workshopnowexamples_assess'] = 'Practise on the examples before you assess your colleagues. They do not count towards your grade.';
$string['workshopnowexamples_send'] = 'Practise on the examples before you send your own work. They do not count towards your grade.';
$string['workshopnowneedswork'] = 'You cannot assess in this activity';
$string['workshopnowneedswork_text'] = 'Only somebody who sent a work can assess, and work can no longer be sent.';
$string['workshopnownothing'] = 'There is nothing for you to do in this phase';
$string['workshopnowork'] = 'You did not send a work.';
$string['workshopnowpreparing'] = 'The activity is still being prepared';
$string['workshopnowpreparing_text'] = 'What to do appears here as soon as it opens.';
$string['workshopnowpreparingfrom'] = 'Work can be sent from {$a}.';
$string['workshopnowresult'] = 'Your result appears on this page when the activity is closed.';
$string['workshopnowsent'] = 'Your work has been sent';
$string['workshopnowsent_final'] = 'It can no longer be changed. What comes next appears here when the assessment begins.';
$string['workshopnowsent_finalfrom'] = 'It can no longer be changed. The assessment begins on {$a}.';
$string['workshopnowsent_phase'] = 'You can change it while this phase is open.';
$string['workshopnowsent_until'] = 'You can change it until {$a}.';
$string['workshopnowsubmit'] = 'Send your work';
$string['workshopnowsubmit_once'] = 'Once sent in this phase, it cannot be changed.';
$string['workshopnowsubmitlate'] = 'You can still send your work, late';
$string['workshopnowsubmitlate_change'] = 'The deadline was {$a}. You can still send your work, and change it while this phase is open.';
$string['workshopnowsubmitlate_text'] = 'The deadline was {$a}. Late work is accepted, but cannot be changed once sent.';
$string['workshopnowsubmitnotopen'] = 'Work can be sent from {$a}';
$string['workshopnowsubmitover'] = 'The time to send a work is over';
$string['workshopnowsubmitover_text'] = 'The deadline was {$a}, and late work is not accepted.';
$string['workshopownwork'] = 'Your work';
$string['workshopphaseafter'] = 'after {$a}';
$string['workshopphaseassessment'] = 'Assessment';
$string['workshopphaseclosed'] = 'Closed';
$string['workshopphasecurrent'] = 'in progress';
$string['workshopphasedone'] = 'done';
$string['workshopphaseevaluation'] = 'Grading';
$string['workshopphasefrom'] = 'from {$a}';
$string['workshopphaseof'] = 'step {$a->number} of {$a->total}';
$string['workshopphaserange'] = '{$a->start} to {$a->end}';
$string['workshopphasereleased'] = 'grades released';
$string['workshopphaseresult'] = 'your result appears here';
$string['workshopphases'] = 'Phases of the activity';
$string['workshopphasesetup'] = 'Setup';
$string['workshopphasesubmission'] = 'Submission';
$string['workshopphaseuntil'] = 'until {$a}';
$string['workshopresult'] = 'Your result';
$string['workshopresultassessing'] = 'for your assessments';
$string['workshopresultwork'] = 'for your work';
$string['workshopreview'] = 'Review';
$string['workshopreviewassess'] = 'Assess it myself';
$string['workshopreviewassessingof'] = 'Grade as assessor, of {$a}';
$string['workshopreviewback'] = 'Back to the grades';
$string['workshopreviewby'] = 'Works assessed by {$a}';
$string['workshopreviewbyhand'] = 'Grade set by hand';
$string['workshopreviewcalculated'] = 'Calculated grade';
$string['workshopreviewchanged'] = 'The assessments of this work changed while you looked at it. Check it again.';
$string['workshopreviewcomments'] = 'This activity is assessed with comments only. There are no grades to compare, so only missing assessments are pointed out.';
$string['workshopreviewcompare'] = 'The assessments side by side';
$string['workshopreviewcriterion'] = 'Criterion';
$string['workshopreviewdone'] = 'Checked';
$string['workshopreviewdraw'] = 'Draw 3 works without a sign';
$string['workshopreviewdraw_text'] = 'To find mistakes that every colleague let pass.';
$string['workshopreviewdrawagain'] = 'Draw another 3';
$string['workshopreviewed'] = 'Checked';
$string['workshopreviewfollowing'] = 'Next work';
$string['workshopreviewforassessing'] = 'Grade as assessor';
$string['workshopreviewforwork'] = 'Grade of the work';
$string['workshopreviewforworkof'] = 'Grade of the work, of {$a}';
$string['workshopreviewgradeof'] = 'Grade, of {$a}';
$string['workshopreviewgrades'] = 'Grades of the class';
$string['workshopreviewlegend'] = 'Each dot is the grade a colleague gave. The upright line is the calculated grade.';
$string['workshopreviewmark'] = 'Mark as checked';
$string['workshopreviewmissing'] = '{$a} assessments were not made.';
$string['workshopreviewmissingby'] = 'Assessment not made: {$a}.';
$string['workshopreviewmissingone'] = '1 assessment was not made.';
$string['workshopreviewnext'] = 'Checked, go to the next one';
$string['workshopreviewnothing'] = 'There is nothing left to review. A work without a sign may still have a wrong grade.';
$string['workshopreviewof'] = 'of {$a}';
$string['workshopreviewopen'] = 'The name of an assessor opens the assessment, where you can change its weight.';
$string['workshopreviewoutdated'] = 'The assessments changed after this grade was calculated.';
$string['workshopreviewown'] = 'Open my assessment';
$string['workshopreviewplace'] = '{$a->number} of {$a->total}';
$string['workshopreviewprevious'] = 'Previous work';
$string['workshopreviewrange'] = 'The grades go from {$a->from} to {$a->to}.';
$string['workshopreviewread'] = 'Read the work';
$string['workshopreviewreceived'] = 'Grades received: {$a->grades}, of {$a->max}.';
$string['workshopreviewreceivedall'] = 'Grades received: {$a->grades}, of {$a->max}. Calculated grade: {$a->calculated}.';
$string['workshopreviewsample'] = 'Draw';
$string['workshopreviewscale'] = 'Grades received, from 0 to {$a}';
$string['workshopreviewset'] = 'Set the grade';
$string['workshopreviewshowall'] = 'Show all';
$string['workshopreviewtodo'] = 'To review';
$string['workshopreviewundo'] = 'Put back on the list to review';
$string['workshopreviewweight'] = 'Weight';
$string['workshopreviewwhy'] = 'Why look';
$string['workshopreviewwork'] = 'Work and author';
$string['workshopscroll'] = 'Scroll to read the work';
$string['workshopsee'] = 'See my work';
$string['workshopsend'] = 'Send my work';
$string['workshopsendlate'] = 'Send my work late';
$string['workshopsenton'] = 'Sent on {$a}.';
$string['workshopsigndifferent'] = 'Grades far apart';
$string['workshopsigndifferent_text'] = 'One grade {$a} points or more away from the others.';
$string['workshopsignmissing'] = 'Assessments missing';
$string['workshopsignmissing_label'] = '{$a->done} of {$a->total} assessments';
$string['workshopsignmissing_text'] = 'They were given to somebody and not made.';
$string['workshopsignmissing_who'] = '{$a->name} did not make {$a->count} assessments';
$string['workshopsignmissing_whoone'] = '{$a} did not make 1 assessment';
$string['workshopsignmore'] = 'and {$a} more';
$string['workshopsignsame'] = 'Same grade for all';
$string['workshopsignsame_text'] = 'Somebody gave every work the same grade.';
$string['workshopsignsame_who'] = '{$a->name} gave {$a->grade} to {$a->count} works';
$string['workshopstaffalldone'] = 'All the assessments are ready';
$string['workshopstaffallocate'] = 'Allocate {$a} works before you open the assessment';
$string['workshopstaffallocate_do'] = 'Allocate the works';
$string['workshopstaffallocate_later'] = 'Allocate the works once the submissions are over.';
$string['workshopstaffallocate_live'] = 'Live allocation gives out the works once the assessment is open.';
$string['workshopstaffallocate_livenow'] = 'Live allocation is giving out the works.';
$string['workshopstaffallocate_scheduled'] = 'The scheduled allocation gives out the works when the submissions end.';
$string['workshopstaffallocate_text'] = 'Without an assessor, a work gets no grade.';
$string['workshopstaffallocateone'] = 'Allocate 1 work before you open the assessment';
$string['workshopstaffallocations'] = 'Works and assessors';
$string['workshopstaffanyway'] = 'Continue anyway';
$string['workshopstaffask20'] = 'Open the submissions?';
$string['workshopstaffask30'] = 'Go to the assessment?';
$string['workshopstaffask40'] = 'Go to the grading?';
$string['workshopstaffask50'] = 'Close the activity and release the grades?';
$string['workshopstaffassesses'] = 'assesses {$a} works';
$string['workshopstaffassessesaway'] = 'Assesses the work of somebody who is not in this list:';
$string['workshopstaffassessesnone'] = 'assesses no work';
$string['workshopstaffassessesone'] = 'assesses 1 work';
$string['workshopstaffassessors'] = '{$a} assessors';
$string['workshopstaffassessorsnone'] = 'No assessor';
$string['workshopstaffassessorsone'] = '1 assessor';
$string['workshopstaffattention'] = 'Attention:';
$string['workshopstaffauto'] = 'Automatic change of phase';
$string['workshopstaffauto_off'] = 'Off. You open the assessment yourself.';
$string['workshopstaffauto_on'] = 'On. The assessment opens when the submissions end.';
$string['workshopstaffcalculate'] = 'Calculate the grades';
$string['workshopstaffcalculate_do'] = 'Go to the calculation';
$string['workshopstaffcalculate_one'] = '1 assessed work has no calculated grade yet.';
$string['workshopstaffcalculate_text'] = '{$a} assessed works have no calculated grade yet.';
$string['workshopstaffcalculated'] = 'The grades are calculated';
$string['workshopstaffcalculated_text'] = 'Read them below before you close. Closing shows them to the participants.';
$string['workshopstaffcalculation'] = 'Calculation of the grades';
$string['workshopstaffcalendar'] = 'Calendar';
$string['workshopstaffcheckexamples'] = 'The examples have your reference assessment.';
$string['workshopstaffcheckform'] = 'The assessment form is ready.';
$string['workshopstaffcheckgiven'] = 'Every work has an assessor.';
$string['workshopstaffcheckgraded'] = 'Every work has a grade.';
$string['workshopstaffchecknoexamples'] = 'The examples are not ready.';
$string['workshopstaffchecknoform'] = 'The assessment form is not ready.';
$string['workshopstaffclosed'] = 'Activity closed';
$string['workshopstaffcount'] = '{$a->done} of {$a->total}';
$string['workshopstaffcoverage'] = 'Assessments per work';
$string['workshopstaffdates_do'] = 'Change the dates';
$string['workshopstaffdeadlineover'] = 'The deadline was {$a}.';
$string['workshopstaffdone'] = '{$a->done} of {$a->total} are ready.';
$string['workshopstaffexamples'] = 'Add the examples';
$string['workshopstaffexamples_text'] = 'The participants practise on examples, and there is none yet.';
$string['workshopstafffew'] = '{$a} works have one assessment or none.';
$string['workshopstafffewlist'] = 'With one assessment or none:';
$string['workshopstafffewone'] = '1 work has one assessment or none.';
$string['workshopstafffilterbehind'] = 'Behind';
$string['workshopstafffiltermissing'] = 'Missing';
$string['workshopstafffiltersent'] = 'Sent';
$string['workshopstaffform'] = 'Prepare the assessment form';
$string['workshopstaffform_do'] = 'Prepare the form';
$string['workshopstaffform_text'] = 'Without it nobody can assess the works.';
$string['workshopstaffformready'] = '{$a->strategy}. Criteria: {$a->criteria}.';
$string['workshopstaffgradebook'] = 'Open the gradebook';
$string['workshopstaffgraded'] = '{$a} works have a grade';
$string['workshopstaffgradedone'] = '1 work has a grade';
$string['workshopstaffgroup'] = 'The numbers on this page are of the chosen group alone.';
$string['workshopstaffin'] = 'Sent';
$string['workshopstafflate'] = 'Sent late';
$string['workshopstaffleft'] = '{$a} assessments are still to be made.';
$string['workshopstaffmade'] = '{$a} assessments';
$string['workshopstaffmadenone'] = 'No assessment';
$string['workshopstaffmadeone'] = '1 assessment';
$string['workshopstaffmissing'] = '{$a} people did not send a work.';
$string['workshopstaffmissingone'] = '1 person did not send a work.';
$string['workshopstaffneeds'] = 'What needs you';
$string['workshopstaffnobody'] = 'Nobody can send a work yet';
$string['workshopstaffnobodyfound'] = 'Nobody found.';
$string['workshopstaffnodates'] = 'No dates. You open and close it yourself.';
$string['workshopstaffnogrades'] = 'No work was assessed, so there is no grade to calculate';
$string['workshopstaffnotgiven'] = 'No work has been given to anybody yet';
$string['workshopstaffnotready'] = 'Not ready yet';
$string['workshopstaffnotsent'] = 'Not sent';
$string['workshopstaffnotwritten'] = 'Not written yet';
$string['workshopstaffnoworks'] = 'There is no work to assess';
$string['workshopstaffotherphase'] = 'Another phase';
$string['workshopstaffoutdated'] = 'Some assessments changed after the last calculation.';
$string['workshopstaffover'] = 'The activity is closed';
$string['workshopstaffown'] = 'Works you assess';
$string['workshopstaffpending'] = '{$a->people} people have {$a->left} assessments left to make';
$string['workshopstaffpendinglast'] = '1 assessment is still to be made';
$string['workshopstaffpendingone'] = '1 person has {$a} assessments left to make';
$string['workshopstaffpendingreview'] = '{$a} works are still to review.';
$string['workshopstaffpendingreviewone'] = '1 work is still to review.';
$string['workshopstaffpreparation'] = 'Preparation';
$string['workshopstaffprogress'] = 'Who assesses';
$string['workshopstaffready20'] = 'Everything is ready to open the submissions';
$string['workshopstaffready20_text'] = 'Until you open them, the participants read that the activity is being prepared.';
$string['workshopstaffready30'] = 'Everything is ready to open the assessment';
$string['workshopstaffrecalculate'] = 'Calculate the grades again';
$string['workshopstaffrecalculate_one'] = 'The assessments of 1 work changed after the last calculation.';
$string['workshopstaffrecalculate_text'] = 'The assessments of {$a} works changed after the last calculation.';
$string['workshopstaffreference'] = 'Assess the {$a} examples';
$string['workshopstaffreference_text'] = 'The participants compare their own assessment with yours, which is still missing.';
$string['workshopstaffreferencedone'] = 'With your reference assessment';
$string['workshopstaffreferencenone'] = 'Without your reference assessment';
$string['workshopstaffreferenceone'] = 'Assess the example';
$string['workshopstaffreleasedhere'] = 'the grades are released here';
$string['workshopstaffreview'] = 'Review {$a} works';
$string['workshopstaffreview_do'] = 'Review the first one';
$string['workshopstaffreviewone'] = 'Review 1 work';
$string['workshopstaffscope'] = 'The change is for the whole activity, every group included.';
$string['workshopstaffsearch'] = 'Search by name';
$string['workshopstaffsent'] = '{$a->sent} of {$a->expected} people sent their work';
$string['workshopstaffsentall'] = 'Everybody sent their work.';
$string['workshopstaffsentnone'] = 'Nobody has sent a work yet';
$string['workshopstaffstay'] = 'Stay in this phase';
$string['workshopstaffsubmissions'] = 'Submissions';
$string['workshopstaffswitch20'] = 'Open the submissions';
$string['workshopstaffswitch30'] = 'Go to the assessment';
$string['workshopstaffswitch40'] = 'Go to the grading';
$string['workshopstaffswitch50'] = 'Close and release the grades';
$string['workshopstafftexts'] = 'Some texts are still to be written';
$string['workshopstafftexts_do'] = 'Write the texts';
$string['workshopstafftexts_text'] = 'The list below shows which. The activity works without them.';
$string['workshopstaffthin'] = 'If the phase ended now, {$a} works would have one assessment or none.';
$string['workshopstaffthinone'] = 'If the phase ended now, 1 work would have one assessment or none.';
$string['workshopstafftoolbox'] = 'Clear grades and assessments';
$string['workshopstaffunallocated'] = '{$a} works have no assessor';
$string['workshopstaffunallocatedone'] = '1 work has no assessor';
$string['workshopstaffungraded'] = '{$a} works have no grade.';
$string['workshopstaffungradedone'] = '1 work has no grade.';
$string['workshopstaffunsigned'] = 'The other {$a} works have no sign, which does not mean that their grades are right.';
$string['workshopstaffunsignedone'] = 'The other work has no sign, which does not mean that its grade is right.';
$string['workshopstaffuptodate'] = 'The calculation is up to date.';
$string['workshopstaffwritten'] = 'Written';
$string['workshopstep'] = 'Step {$a->number} of {$a->total}';
$string['workshoptab'] = 'Workshop';
$string['workshopwork'] = 'Work being assessed';
$string['workshopworks'] = 'Submissions to assess';
$string['workshopworksdone'] = 'Submissions you assessed';
$string['workshopwritten'] = 'Comments of the assessments';
