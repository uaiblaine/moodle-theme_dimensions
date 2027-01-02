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
 * The picker of the class report: whose ratings the page shows, and the way to one learner or to all of them. Over the
 * report that is every learner; on a learner's page it is that learner, whom the page names already: there the button is
 * a chevron beside the name, which a screen reader hears with it.
 *
 * It navigates and filters nothing: a learner is a page of their own (core's breakdown), so the picker stands apart from
 * the filter bar. The names come from theme_dimensions_class_report_learners when it opens and as the reader types,
 * under the group in force, and are never in the page's props. Each is a link the server wrote, with the activity and
 * the group that page has to be on.
 *
 * It closes as the bar's layers do: on Escape, which gives the focus back to its button, and on a press or a focus
 * elsewhere.
 *
 * @module     theme_dimensions/classreport/LearnerPicker
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useId, useRef, useState} from 'react';
import type {KeyboardEvent, ReactElement} from 'react';
import {hold} from '../datareport/pending';
import {fill, num} from '../datareport/str';
import {getLearners} from './repository';
import type {LearnersTarget} from './repository';
import type {LearnersAnswer} from './types';

/** The wait before a typed name is sent, after the last key (data-report.md). */
const SEARCH_DELAY = 300;

/** The learner whose page it is: their id, their name as the page prints it, and where every learner is. */
export type OnShow = {id: number, name: string, allurl: string};

type PickerProps = {
    labels: Record<string, string>,
    searchmin: number,
    target: LearnersTarget,
    onshow?: OnShow,
};

/**
 * The list: every learner first, then those found; what the list leaves out; or why there is none.
 *
 * @param {object} props The strings, the last answer, whether the last read failed and the learner on show, if one is.
 * @returns {object} The list.
 */
const Found = ({labels, answer, failed, onshow}: {labels: Record<string, string>, answer: LearnersAnswer | null,
        failed: boolean, onshow?: OnShow}): ReactElement => {
    const more = answer === null ? 0 : answer.total - answer.learners.length;

    return (
        <>
            <ul className="dim-comp-rview-picker-list">
                <li>
                    <a
                        className="dim-comp-rview-picker-row"
                        href={onshow ? onshow.allurl : window.location.href}
                        aria-current={onshow ? undefined : 'page'}
                    >
                        {labels.alllearners}
                    </a>
                </li>
                {(answer?.learners ?? []).map((learner) => (
                    <li key={learner.id}>
                        <a
                            className="dim-comp-rview-picker-row"
                            href={learner.url}
                            aria-current={learner.id === onshow?.id ? 'page' : undefined}
                        >
                            <span className="dim-comp-rview-c">{learner.name}</span>{' '}
                            {learner.identity === '' ? null : (
                                <span className="dim-comp-rview-sub">{learner.identity}</span>
                            )}
                        </a>
                    </li>
                ))}
            </ul>
            <div role="status" className="dim-comp-rview-picker-note">
                {failed ? <span className="dim-comp-rview-error">{labels.pickererror}</span> : null}
                {!failed && answer === null ? labels.loading : null}
                {!failed && answer?.total === 0 ? labels.pickernone : null}
                {!failed && more > 0 ? fill(labels.pickermore, num(more)) : null}
            </div>
        </>
    );
};

/**
 * The picker.
 *
 * @param {object} props See PickerProps.
 * @returns {object} The button and, while it is open, its layer.
 */
export const LearnerPicker = ({labels, searchmin, target, onshow}: PickerProps): ReactElement => {
    const id = useId();
    const root = useRef<HTMLDivElement | null>(null);
    const button = useRef<HTMLButtonElement | null>(null);
    const field = useRef<HTMLInputElement | null>(null);
    const [open, setOpen] = useState(false);
    const [text, setText] = useState('');
    const [answer, setAnswer] = useState<LearnersAnswer | null>(null);
    const [failed, setFailed] = useState(false);
    const trimmed = text.trim();
    const search = trimmed.length >= searchmin ? trimmed : '';

    // The names, as it opens and then a moment after the last key; an answer to anything older is dropped.
    const first = useRef(true);
    useEffect(() => {
        if (!open) {
            first.current = true;
            return undefined;
        }
        let current = true;
        const release = hold('theme_dimensions/classreport:picker');
        const timer = window.setTimeout(() => {
            getLearners(target, search).then((found) => {
                if (current) {
                    setAnswer(found);
                    setFailed(false);
                }
                return;
            }).catch(() => {
                if (current) {
                    setAnswer(null);
                    setFailed(true);
                }
            }).finally(release);
        }, first.current ? 0 : SEARCH_DELAY);
        first.current = false;

        return () => {
            current = false;
            window.clearTimeout(timer);
            release();
        };
    }, [open, search, target]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }
        field.current?.focus();
        /**
         * Close it when the reader goes elsewhere.
         *
         * @param {object} event The press or the focus.
         * @returns {void}
         */
        const elsewhere = (event: Event): void => {
            if (!root.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener('pointerdown', elsewhere, true);
        document.addEventListener('focusin', elsewhere);

        return () => {
            document.removeEventListener('pointerdown', elsewhere, true);
            document.removeEventListener('focusin', elsewhere);
        };
    }, [open]);

    /**
     * Escape closes it; the arrows walk from the field through the names and back.
     *
     * @param {object} event The key.
     * @returns {void}
     */
    const onKeyDown = (event: KeyboardEvent): void => {
        if (!open) {
            return;
        }
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            setOpen(false);
            button.current?.focus();
            return;
        }
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
            return;
        }
        const stops: HTMLElement[] = [
            ...(field.current ? [field.current] : []),
            ...Array.from(root.current?.querySelectorAll<HTMLElement>('.dim-comp-rview-picker-row') ?? []),
        ];
        const next = stops[stops.indexOf(document.activeElement as HTMLElement) + (event.key === 'ArrowDown' ? 1 : -1)];
        if (next) {
            event.preventDefault();
            next.focus();
        }
    };

    return (
        <div
            className={'dim-comp-rview-picker' + (open ? ' dim-comp-rview-picker--open' : '')}
            ref={root}
            onKeyDown={onKeyDown}
            data-region="dim-comp-rview-picker"
        >
            <button
                type="button"
                ref={button}
                className="dim-comp-rview-picker-btn"
                aria-haspopup="dialog"
                aria-expanded={open}
                aria-controls={open ? id : undefined}
                aria-label={onshow ? fill(labels.change, onshow.name) : undefined}
                onClick={() => {
                    setText('');
                    setAnswer(null);
                    setFailed(false);
                    setOpen(!open);
                }}
            >
                {onshow ? null : labels.alllearners}
                <span className="dim-comp-rview-chevron" aria-hidden="true" />
            </button>
            {open ? (
                <div className="dim-comp-rview-picker-pop" id={id} role="dialog" aria-label={labels.picker}>
                    <input
                        ref={field}
                        type="search"
                        className="form-control form-control-sm"
                        aria-label={labels.search}
                        placeholder={labels.search}
                        autoComplete="off"
                        value={text}
                        onChange={(event) => setText(event.target.value)}
                    />
                    <Found labels={labels} answer={answer} failed={failed} onshow={onshow} />
                </div>
            ) : null}
        </div>
    );
};
