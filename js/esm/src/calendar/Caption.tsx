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
 * The toolbar's caption, and its brief form for a toolbar too narrow for the long one.
 *
 * The long caption is the region every reader of the page names: the grids are labelled by its id, and it announces a
 * move. Below the xxl width (scss/calendar.scss) it is hidden from sight only, never from a screen reader, and the brief
 * one is shown in its place, hidden from assistive technology, so the line of controls holds on one row. A brief caption
 * no shorter than the long one is not drawn.
 *
 * @module     theme_dimensions/calendar/Caption
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** The id of the caption, which labels the grids. */
export const CAPTION = 'dim-cal-caption';

/** What the caption is handed. */
type CaptionProps = {caption: string, brief: string};

/**
 * The caption.
 *
 * @param {object} props See CaptionProps.
 * @returns {object}
 */
const Caption = ({caption, brief}: CaptionProps) => {
    const briefed = brief !== '' && brief.length < caption.length;
    return (
        <>
            <p
                className={`dim-cal__caption${briefed ? ' dim-cal__caption--briefed' : ''}`}
                id={CAPTION}
                aria-live="polite"
                data-region="dim-cal-caption"
            >{caption}</p>
            {briefed ? (
                <p className="dim-cal__caption dim-cal__captionbrief" aria-hidden="true">{brief}</p>
            ) : null}
        </>
    );
};

export default Caption;
