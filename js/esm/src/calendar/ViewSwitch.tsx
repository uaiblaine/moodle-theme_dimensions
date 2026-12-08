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
 * The toolbar's view switch: Month and Week on both shells, Day on a phone, and Trilhas and the Guide on the logged-in
 * shell where the page offers them (the Guide off a phone: a phone shows the Guide's day as its Day view).
 *
 * The Design System's segmented control (components/segmented-control.md): a group of toggle buttons, the view shown
 * pressed, each with its icon before its name (the icon hidden from assistive technology, the name always shown, so it
 * is the button's accessible name): Month and Week a calendar, Day a calendar's day, Trilhas a route, Ao vivo ("Live",
 * the Guide's view) a video camera. Pressing another one is the shell's: it keeps the selected day and shows the week
 * holding it, its month, or the day itself. The choices are weeks.ts viewsOf(): the day only while the frame is a
 * phone's.
 *
 * @module     theme_dimensions/calendar/ViewSwitch
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {Strings} from './strings';
import {viewsOf} from './weeks';
import type {View} from './weeks';

/** What the switch is handed. */
type ViewSwitchProps = {
    strings: Strings,
    view: View,
    phone: boolean,
    trails?: boolean,
    guide?: boolean,
    onView: (view: View) => void,
};

/**
 * A view's name on its button.
 *
 * @param {object} strings The page's strings.
 * @param {string} view The view.
 * @returns {string}
 */
const nameOf = (strings: Strings, view: View): string => {
    if (view === 'day') {
        return strings.calendar_viewday;
    }
    if (view === 'trail') {
        return strings.calendar_viewtrail;
    }
    if (view === 'guide') {
        return strings.calendar_viewguide;
    }
    return view === 'week' ? strings.calendar_viewweek : strings.calendar_viewmonth;
};

/**
 * A view's icon, a Font Awesome class.
 *
 * @param {string} view The view.
 * @returns {string}
 */
export const iconOf = (view: View): string => {
    if (view === 'day') {
        return 'fa-calendar-day';
    }
    if (view === 'trail') {
        return 'fa-route';
    }
    return view === 'guide' ? 'fa-video' : 'fa-calendar';
};

/** What one of the switch's buttons is handed. */
type ViewButtonProps = {strings: Strings, one: View, view: View, onView: (view: View) => void};

/**
 * One view's button, pressed while its view is shown.
 *
 * @param {object} props See ViewButtonProps.
 * @returns {object} The button.
 */
const ViewButton = ({strings, one, view, onView}: ViewButtonProps) => (
    <button
        type="button"
        className="dim-cal__view"
        aria-pressed={view === one}
        data-action={`dim-cal-view-${one}`}
        onClick={() => onView(one)}
    >
        <i className={`fa ${iconOf(one)} dim-cal__viewicon`} aria-hidden="true"></i>
        <span className="dim-cal__viewname">{nameOf(strings, one)}</span>
    </button>
);

/**
 * The switch.
 *
 * @param {object} props See ViewSwitchProps.
 * @returns {object} The group.
 */
const ViewSwitch = ({strings, view, phone, trails = false, guide = false, onView}: ViewSwitchProps) => {
    // A phone draws the Guide's day as its Day view, and says so.
    const shown = phone && view === 'guide' ? 'day' : view;
    return (
        <div className="dim-cal__views" role="group" aria-label={strings.calendar_view} data-region="dim-cal-views">
            {viewsOf(phone).map((one) => (
                <ViewButton key={one} strings={strings} one={one} view={shown} onView={onView} />
            ))}
            {trails ? <ViewButton strings={strings} one="trail" view={shown} onView={onView} /> : null}
            {guide && !phone ? <ViewButton strings={strings} one="guide" view={shown} onView={onView} /> : null}
        </div>
    );
};

export default ViewSwitch;
