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
 * The picker on a page about one learner: the mount of the person header, rendered beside the heading the server draws.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {act, fireEvent, render, waitFor} from '@testing-library/react';
import {fetchOne} from '@moodle/lms/core/ajax';
import PersonPicker from '../../src/classreport/PersonPicker';
import type {PersonPickerProps} from '../../src/classreport/PersonPicker';

jest.mock('@moodle/lms/core/ajax', () => ({fetchOne: jest.fn()}));

const fetched = fetchOne as jest.Mock;

/** The props theme_dimensions\output\person_header writes. */
const PROPS: PersonPickerProps = {
    courseid: 7,
    moduleid: 0,
    groupid: 12,
    competencyid: 31,
    userid: 5,
    nameid: 'dim-comp-person-name',
    searchmin: 2,
    allurl: 'https://example.com/report/competency/index.php?id=7&group=12',
    labels: {alllearners: 'All learners', change: '{$a}: choose another learner', picker: 'Go to a learner', search: 'Search'},
};

const LEARNERS = {total: 2, learners: [
    {id: 4, name: 'Ana', identity: 'ana@example.com', url: 'https://example.com/?userid=4&competencyid=31&group=12'},
    {id: 5, name: 'Bia & <b>', identity: '', url: 'https://example.com/?userid=5&competencyid=31&group=12'},
]};

beforeEach(() => {
    document.body.innerHTML = '<h2 id="dim-comp-person-name">\n  Bia &amp; &lt;b&gt;\n</h2>';
    fetched.mockReset();
    fetched.mockResolvedValue(LEARNERS);
});

describe('the picker on a page about one learner', () => {
    it('takes the name of the learner on show from the heading, and shows it nowhere else', () => {
        const button = render(<PersonPicker {...PROPS} />).getByRole('button');
        expect(button.getAttribute('aria-label')).toBe('Bia & <b>: choose another learner');
        expect(button.textContent).toBe('');
        expect(fetched).not.toHaveBeenCalled();
    });

    it('asks under the group and the competency of the page, marks the learner on show and leads to every learner', async() => {
        const {getByRole, container} = render(<PersonPicker {...PROPS} />);
        fireEvent.click(getByRole('button'));
        await waitFor(() => expect(container.querySelectorAll('a')).toHaveLength(3));
        expect(fetched).toHaveBeenCalledTimes(1);
        expect(fetched.mock.calls[0][0]).toEqual({
            methodname: 'theme_dimensions_class_report_learners',
            args: {courseid: 7, moduleid: 0, groupid: 12, competencyid: 31, search: ''},
        });

        const links = Array.from(container.querySelectorAll('a'));
        expect(links.map((link) => link.getAttribute('href')))
            .toEqual([PROPS.allurl, LEARNERS.learners[0].url, LEARNERS.learners[1].url]);
        expect(links.map((link) => link.getAttribute('aria-current'))).toEqual([null, null, 'page']);
    });

    it('asks once, however often the page draws it again', async() => {
        const {getByRole, rerender, container} = render(<PersonPicker {...PROPS} />);
        fireEvent.click(getByRole('button'));
        await waitFor(() => expect(container.querySelectorAll('a')).toHaveLength(3));
        await act(async() => rerender(<PersonPicker {...PROPS} />));
        await act(async() => new Promise((resolve) => {
            setTimeout(resolve, 400);
        }));
        expect(fetched).toHaveBeenCalledTimes(1);
    });
});
