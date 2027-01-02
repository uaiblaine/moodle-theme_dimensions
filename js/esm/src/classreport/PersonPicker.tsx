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
 * The picker of learners on a page about one of them: the mount of the person header
 * (templates/competency_person.mustache), on the breakdown of a learner and on their competency in a course.
 *
 * The props name nobody: the learner's name is read from the heading the server drew beside the mount.
 *
 * @module     theme_dimensions/classreport/PersonPicker
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useMemo} from 'react';
import type {ReactElement} from 'react';
import {LearnerPicker} from './LearnerPicker';
import type {LearnersTarget} from './repository';

/** What theme_dimensions\output\person_header writes: ids, an address and strings. */
export type PersonPickerProps = {
    courseid: number,
    moduleid: number,
    groupid: number,
    competencyid: number,
    userid: number,
    nameid: string,
    searchmin: number,
    allurl: string,
    labels: Record<string, string>,
};

/**
 * The picker, closed until the reader opens it.
 *
 * @param {object} props See PersonPickerProps.
 * @returns {object} The picker.
 */
const PersonPicker = ({courseid, moduleid, groupid, competencyid, userid, nameid, searchmin, allurl,
        labels}: PersonPickerProps): ReactElement => {
    // The list is asked for again whenever this changes: one object for the life of the page.
    const target: LearnersTarget = useMemo(
        () => ({courseid, moduleid, groupid, competencyid}),
        [courseid, moduleid, groupid, competencyid]
    );
    const name = (document.getElementById(nameid)?.textContent ?? '').trim();

    return <LearnerPicker labels={labels} searchmin={searchmin} target={target} onshow={{id: userid, name, allurl}} />;
};

export default PersonPicker;
