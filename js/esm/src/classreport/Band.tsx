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
 * The class report's band: the figures of the listed learners over the shown competency columns.
 *
 * Three tiles in one line - the share of the cells (learners times shown columns) that is rated, the share that is
 * proficient, each with its count beside it, and the learners with no rating in any shown column. The learners are the
 * bar's count, and not said again. Under them one panel, "By competency", the same height whatever their number: the
 * three with the lowest share of proficient learners, and every one behind "Show all", by the area it belongs to (its
 * parent competency, or its framework), each area opening and closing on its own (progress-bar.md for the meters). No
 * tile is a link and no line a filter. A figure with no value reads "–": a share of no cell, the figures over no
 * competency column, a competency's line over no learner (which draws no meter, never "0 %").
 *
 * Every number is the server's (classreportengine::summary()), over the rows the rows call lists: the group,
 * the search and the stored filters included. Shaped after local_evidencehub's hub/Band.tsx.
 *
 * @module     theme_dimensions/classreport/Band
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useId, useRef, useState} from 'react';
import type {ReactElement} from 'react';
import {fill, fillObject, num} from '../datareport/str';
import type {CompetencyFigures, SummaryAnswer} from './types';

/** What a figure without a value reads (data-report.md, "Empty"). */
export const NONE = '–';

/** How many competencies the panel shows at rest. */
export const FEW = 3;

/** With more competencies than this, the areas start closed: open, they would push the learners off the screen. */
const OPEN_AREAS = 12;

type BandProps = {
    labels: Record<string, string>,
    summary: SummaryAnswer | null,
    /** Whether an activity narrows the columns: with none of them, that is why. */
    activity: boolean,
    loading: boolean,
    error: boolean,
    onRetry: () => void,
};

/** The competencies of one area and the share of proficient cells over them all. */
export type Area = {key: string, title: string, share: number | null, items: CompetencyFigures[]};

/**
 * A share as a whole percentage, or null when there is nothing to take it of.
 *
 * @param {number} part The part.
 * @param {number} whole The whole.
 * @returns {number|null} 0 to 100, or null.
 */
export const percent = (part: number, whole: number): number | null =>
    (whole > 0 ? Math.round(Math.min(1, Math.max(0, part / whole)) * 100) : null);

/**
 * The competencies with the fewest proficient learners, the course's order between equals.
 *
 * @param {Array} competencies Every shown competency's figures, in the course's order.
 * @returns {Array} At most FEW of them.
 */
export const lowest = (competencies: CompetencyFigures[]): CompetencyFigures[] =>
    [...competencies].sort((one, other) => one.proficient - other.proficient).slice(0, FEW);

/**
 * The competencies by the area they belong to, areas and competencies in the course's order.
 *
 * @param {object} summary The answer.
 * @returns {Array} The areas.
 */
export const areas = (summary: SummaryAnswer): Area[] => {
    const found = new Map<string, Area>();
    summary.competencies.forEach((figures) => {
        const area = found.get(figures.areakey) ?? {key: figures.areakey, title: figures.area, share: null, items: []};
        area.items.push(figures);
        found.set(figures.areakey, area);
    });

    return [...found.values()].map((area) => ({
        ...area,
        share: percent(area.items.reduce((sum, one) => sum + one.proficient, 0), area.items.length * summary.learners),
    }));
};

/**
 * One tile.
 *
 * @param {object} props The label, the value and the line under it.
 * @returns {object} The tile.
 */
const Tile = ({label, value, sub, name}: {label: string, value: string, sub: string, name: string}): ReactElement => (
    <div className="dim-comp-rview-tile" data-tile={name}>
        <div className="dim-comp-rview-tile-value">{value}</div>
        <div className="dim-comp-rview-tile-words">
            <div className="dim-comp-rview-tile-label">{label}</div>
            <div className="dim-comp-rview-tile-sub">{sub}</div>
        </div>
    </div>
);

/**
 * A share as a thin bar; its number is always written beside it.
 *
 * @param {object} props The share.
 * @returns {object} The meter.
 */
const Meter = ({share}: {share: number}): ReactElement => (
    <span className="dim-comp-rview-meter-track" aria-hidden="true">
        <span className="dim-comp-rview-meter-fill" style={{width: `${share}%`}} />
    </span>
);

/**
 * A share as text.
 *
 * @param {object} labels The strings.
 * @param {number|null} share The share, or null.
 * @returns {string} The percentage, or the dash.
 */
const shareText = (labels: Record<string, string>, share: number | null): string =>
    (share === null ? NONE : fill(labels.percent, num(share)));

type LineProps = {labels: Record<string, string>, figures: CompetencyFigures, learners: number};

/**
 * One of the lowest competencies: its name, its share and the meter of it.
 *
 * @param {object} props The strings, the competency's figures and the learners listed.
 * @returns {object} The line.
 */
const LowLine = ({labels, figures, learners}: LineProps): ReactElement => {
    const share = percent(figures.proficient, learners);

    return (
        <li className="dim-comp-rview-low" data-competency={figures.competencyid}>
            <span className="dim-comp-rview-hrow">
                <span className="dim-comp-rview-hrow-label" title={figures.title}>{figures.title}</span>
                <span className="dim-comp-rview-hrow-pct">{shareText(labels, share)}</span>
            </span>
            {share === null ? null : <Meter share={share} />}
        </li>
    );
};

/**
 * One competency of an open area: its name, how many of the learners, and the share.
 *
 * @param {object} props The strings, the competency's figures and the learners listed.
 * @returns {object} The line.
 */
const AreaLine = ({labels, figures, learners}: LineProps): ReactElement => (
    <li className="dim-comp-rview-hrow" data-competency={figures.competencyid}>
        <span className="dim-comp-rview-hrow-label" title={figures.title}>{figures.title}</span>
        <span className="dim-comp-rview-hrow-n">
            {learners === 0 ? NONE : fillObject(labels.of, {part: num(figures.proficient), whole: num(learners)})}
        </span>
        <span className="dim-comp-rview-hrow-pct">{shareText(labels, percent(figures.proficient, learners))}</span>
    </li>
);

/**
 * One area: a heading that opens and closes its competencies.
 *
 * @param {object} props The strings, the area, the learners listed, whether it is open and what a press does.
 * @returns {object} The area.
 */
const AreaGroup = ({labels, area, learners, open, onToggle}: {labels: Record<string, string>, area: Area, learners: number,
        open: boolean, onToggle: () => void}): ReactElement => {
    const id = useId();

    return (
        <li className="dim-comp-rview-area" data-area={area.key}>
            <button
                type="button"
                className="dim-comp-rview-area-head"
                aria-expanded={open}
                aria-controls={id}
                onClick={onToggle}
            >
                <span className="dim-comp-rview-chevron" aria-hidden="true" />
                <span className="dim-comp-rview-area-title" title={area.title}>{area.title}</span>{' '}
                <span className="dim-comp-rview-area-n">{num(area.items.length)}</span>{' '}
                {area.share === null ? null : <Meter share={area.share} />}
                <span className="dim-comp-rview-hrow-pct">{shareText(labels, area.share)}</span>
            </button>
            <ul className="dim-comp-rview-hlist" id={id} hidden={!open}>
                {area.items.map((figures) => (
                    <AreaLine key={figures.key} labels={labels} figures={figures} learners={learners} />
                ))}
            </ul>
        </li>
    );
};

/**
 * "By competency": the lowest ones at rest, every one by area when asked for.
 *
 * @param {object} props The strings, the answer and whether an activity narrows the columns.
 * @returns {object} The panel.
 */
const ByCompetency = ({labels, summary, activity}: {labels: Record<string, string>, summary: SummaryAnswer,
        activity: boolean}): ReactElement => {
    const id = useId();
    const [every, setEvery] = useState(false);
    // The areas whose state the reader changed; the others follow the number of competencies.
    const [turned, setTurned] = useState<Record<string, boolean>>({});
    const {competencies, learners} = summary;
    const many = competencies.length > FEW;
    const all = every && many;
    const groups = all ? areas(summary) : [];
    /**
     * Whether an area is open.
     *
     * @param {string} key The area.
     * @returns {boolean} True when its competencies show.
     */
    const isOpen = (key: string): boolean => turned[key] ?? competencies.length <= OPEN_AREAS;
    const allopen = groups.every((area) => isOpen(area.key));

    return (
        <div className="dim-comp-rview-panel" data-region="dim-comp-rview-bycompetency">
            <div className="dim-comp-rview-panel-title">
                <h3 className="dim-comp-rview-panel-name">{labels.bycompetency}</h3>
                {many && !all ? <span className="dim-comp-rview-panel-note">{labels.lowestfirst}</span> : null}
                <span className="dim-comp-rview-panel-actions">
                    {all && groups.length > 1 ? (
                        <button
                            type="button"
                            className="btn btn-link btn-sm dim-comp-rview-linkbtn"
                            onClick={() => setTurned(Object.fromEntries(groups.map((area) => [area.key, !allopen])))}
                        >
                            {allopen ? labels.collapseall : labels.expandall}
                        </button>
                    ) : null}
                    {many ? (
                        <button
                            type="button"
                            className="btn btn-link btn-sm dim-comp-rview-linkbtn"
                            aria-expanded={all}
                            aria-controls={id}
                            onClick={() => setEvery(!all)}
                        >
                            {all ? labels.showless : fill(labels.showall, num(competencies.length))}
                        </button>
                    ) : null}
                </span>
            </div>
            <div id={id}>
                {competencies.length === 0 ? (
                    <p className="dim-comp-rview-note">{activity ? labels.nocompetencymodule : labels.nocompetencies}</p>
                ) : null}
                {all ? (
                    <ul className="dim-comp-rview-areas">
                        {groups.map((area) => (
                            <AreaGroup
                                key={area.key}
                                labels={labels}
                                area={area}
                                learners={learners}
                                open={isOpen(area.key)}
                                onToggle={() => setTurned({...turned, [area.key]: !isOpen(area.key)})}
                            />
                        ))}
                    </ul>
                ) : (
                    <ul className="dim-comp-rview-lows">
                        {(many ? lowest(competencies) : competencies).map((figures) => (
                            <LowLine key={figures.key} labels={labels} figures={figures} learners={learners} />
                        ))}
                    </ul>
                )}
            </div>
        </div>
    );
};

/**
 * The band's skeleton, in the shape it will settle to.
 *
 * @returns {object} The skeleton.
 */
const BandSkeleton = (): ReactElement => (
    <div aria-hidden="true">
        <div className="dim-comp-rview-band">
            {Array.from({length: 3}, (_, i) => (
                <div key={i} className="dim-comp-rview-tile dim-comp-rview-sk">
                    <span className="dim-comp-rview-skb dim-comp-rview-skb--big" />
                </div>
            ))}
        </div>
        <div className="dim-comp-rview-panel dim-comp-rview-sk">
            <span className="dim-comp-rview-skb dim-comp-rview-skb--w40" />
            <span className="dim-comp-rview-skb" />
        </div>
    </div>
);

/**
 * The tiles' values and sub-lines for an answer.
 *
 * @param {object} labels The strings.
 * @param {object} summary The answer.
 * @returns {Array} Each tile's name, label, value and sub-line.
 */
export const tiles = (labels: Record<string, string>, summary: SummaryAnswer): {name: string, label: string, value: string,
        sub: string}[] => {
    /**
     * The tile of a share of the cells.
     *
     * @param {string} name Its name.
     * @param {string} label Its label.
     * @param {number} part The cells it counts.
     * @returns {object} The tile.
     */
    const share = (name: string, label: string, part: number): {name: string, label: string, value: string, sub: string} => ({
        name,
        label,
        value: shareText(labels, percent(part, summary.cells)),
        sub: summary.cells === 0 ? NONE : fillObject(labels.of, {part: num(part), whole: num(summary.cells)}),
    });

    return [
        share('rated', labels.ratingsgiven, summary.rated),
        share('proficient', labels.proficienttile, summary.proficient),
        {
            name: 'unrated',
            label: labels.unratedtile,
            value: summary.competencies.length === 0 ? NONE : num(summary.unrated),
            sub: labels.unratedsub,
        },
    ];
};

/**
 * The band.
 *
 * @param {object} props See BandProps.
 * @returns {object} The band's region.
 */
export const Band = (props: BandProps): ReactElement => {
    const {labels, summary, activity, loading, error} = props;
    const region = useRef<HTMLElement | null>(null);
    /**
     * Read again, the focus left on the region: the error goes as the read starts, its button with it.
     *
     * @returns {void}
     */
    const onRetry = (): void => {
        region.current?.focus({preventScroll: true});
        props.onRetry();
    };
    const retry = (
        <p className="dim-comp-rview-error" role="alert">
            {labels.loaderror}{' '}
            <button type="button" className="btn btn-sm btn-outline-secondary" onClick={onRetry}>{labels.retry}</button>
        </p>
    );
    let body: ReactElement;
    if (summary === null && error) {
        body = retry;
    } else if (summary === null) {
        body = (
            <>
                <BandSkeleton />
                <span className="visually-hidden" role="status">{labels.loadband}</span>
            </>
        );
    } else {
        body = (
            <div className="dim-comp-rview-dim">
                {error ? retry : null}
                <div className="dim-comp-rview-band">
                    {tiles(labels, summary).map((tile) => (
                        <Tile key={tile.name} name={tile.name} label={tile.label} value={tile.value} sub={tile.sub} />
                    ))}
                </div>
                <ByCompetency labels={labels} summary={summary} activity={activity} />
            </div>
        );
    }

    return (
        <section
            ref={region}
            className="dim-comp-rview-region dim-comp-rview-bandregion"
            aria-label={labels.bandlabel}
            aria-busy={loading}
            data-region="dim-comp-rview-band"
            tabIndex={-1}
        >
            {loading && summary !== null ? <div className="dim-comp-rview-progress" /> : null}
            {body}
        </section>
    );
};
