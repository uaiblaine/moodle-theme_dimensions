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
 * Tests for the posters' result layer, the rail's reading of its scroll and the marks on a panel's titles.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {markTitles} from '../../src/areas/mark';
import {
    fitAreas, fitReveal, focusShown, isZeroed, loadedAllEmpty, paintAllEmpty, paintOthers, paintPosters, paintReveal, paintSearchAll,
    setHidden,
} from '../../src/areas/posters';
import {paintRail, railFrom} from '../../src/areas/rail';
import {controlOf, drawPage, posterEl} from './page';

describe('theme_dimensions/areas/posters', () => {
    it('sends a search cleared in place back to rest on every poster the answer does not name', () => {
        const {areas} = drawPage({filtered: true, posters: [
            {id: 8, name: 'A', count: 2, label: '2 results'},
            {id: 9, name: 'B', count: 0, label: '0 results', hidden: true},
        ]});
        paintPosters(areas, [], false, 0, new Map());
        const pill = posterEl(9).querySelector('[data-region="dim-poster-pill"]') as HTMLElement;
        expect(pill.hidden).toBe(true);
        expect(posterEl(9).dataset.resultlabel).toBe('');
        expect((posterEl(9).parentElement as HTMLElement).hidden).toBe(false);
        expect(posterEl(8).querySelector('[data-region="dim-poster-control"]')?.hasAttribute('aria-describedby')).toBe(false);
    });

    it('takes a poster that was there for a search\'s matches away with them, and leaves the others', () => {
        // Changes that must make it fail: the mark not read, on the way back to rest or on the way to another search.
        const {areas} = drawPage({filtered: true, posters: [
            {id: 8, name: 'A', count: 1, label: '1 result'},
            {id: 9, name: 'B', count: 2, label: '2 results', matchonly: true},
        ]});
        const item = (id: number): HTMLElement => posterEl(id).parentElement as HTMLElement;
        paintPosters(areas, [{id: 8, count: 12}], false, 0, new Map());
        expect([item(8).hidden, item(9).hidden]).toEqual([false, true]);
        // A search that names it brings it back, and one that does not takes it away again, its number with it.
        paintPosters(areas, [{id: 8, count: 1}, {id: 9, count: 1, resultlabel: '1 result'}], true, 0, new Map());
        expect([item(8).hidden, item(9).hidden]).toEqual([false, false]);
        paintPosters(areas, [{id: 8, count: 1}], true, 0, new Map());
        expect([item(8).hidden, item(9).hidden]).toEqual([false, true]);
        expect(posterEl(9).dataset.count).toBe('0');
        // The open one stays until the reader closes it.
        paintPosters(areas, [{id: 8, count: 12}], false, 9, new Map());
        expect(item(9).hidden).toBe(false);
        expect(isZeroed(areas, posterEl(9))).toBe(true);
        expect(isZeroed(areas, posterEl(8))).toBe(false);
    });

    it('shows the areas while they have something to say, and else the courses sitting here', () => {
        const {areas} = drawPage({posters: [{id: 9, name: 'B', count: 2, matchonly: true}]});
        const direct = document.querySelector('[data-region="dim-direct"]') as HTMLElement;
        direct.hidden = true;
        fitAreas(areas);
        expect([areas.hidden, direct.hidden]).toEqual([false, true]);
        paintPosters(areas, [], false, 0, new Map());
        fitAreas(areas);
        expect([areas.hidden, direct.hidden]).toEqual([true, false]);
        // The list of the areas with a result and no poster is something to say.
        direct.hidden = true;
        paintOthers(areas, [{id: 10, name: 'C', count: 1}], true);
        fitAreas(areas);
        expect([areas.hidden, direct.hidden]).toEqual([false, true]);
        expect((areas.querySelector('[data-region="dim-areas-hint"]') as HTMLElement).hidden).toBe(true);
        // So is the summary of the areas with none, over zeroed posters: a search matching the courses sitting here alone.
        paintOthers(areas, [], false);
        const nomatch = areas.querySelector('[data-region="dim-areas-nomatch"]') as HTMLElement;
        nomatch.hidden = false;
        fitAreas(areas);
        expect(areas.hidden).toBe(false);
        nomatch.hidden = true;
        // The root says so in its own box, and keeps its heading.
        paintOthers(areas, [], false);
        areas.insertAdjacentHTML('beforeend', '<div data-region="dim-vitrine-empty" hidden></div>');
        const empty = areas.querySelector('[data-region="dim-vitrine-empty"]') as HTMLElement;
        fitAreas(areas);
        expect([areas.hidden, empty.hidden]).toEqual([false, false]);
        setHidden(posterEl(9).parentElement as HTMLElement, false);
        fitAreas(areas);
        expect(empty.hidden).toBe(true);
    });

    it('hides the hint while there is no poster to press, and brings it back unless a panel had taken it away', () => {
        const {areas} = drawPage({posters: [{id: 9, name: 'B', count: 2}]});
        const hint = areas.querySelector('[data-region="dim-areas-hint"]') as HTMLElement;
        const item = posterEl(9).parentElement as HTMLElement;
        const turn = (hidden: boolean): boolean => {
            setHidden(item, hidden);
            fitAreas(areas);
            return hint.hidden;
        };
        expect([turn(true), turn(false)]).toEqual([true, false]);
        // A panel the reader opened hides it for good.
        hint.hidden = true;
        expect([turn(true), turn(false)]).toEqual([true, true]);
    });

    it('records whether each area opens, and hides the reveal when nothing behind it is left', () => {
        const {areas} = drawPage({filtered: true, more: [{id: 20, name: 'Late', count: 0}]});
        const record = new Map<number, boolean>();
        paintPosters(areas, [{id: 20, count: 0, expandable: true}], true, 0, record);
        expect(record.get(20)).toBe(true);
        fitReveal(areas);
        const more = areas.querySelector('[data-region="dim-areas-more"]') as HTMLDetailsElement;
        expect(more.hidden).toBe(true);
        // The open poster behind the reveal keeps it.
        paintPosters(areas, [{id: 20, count: 0, expandable: true}], true, 20, record);
        fitReveal(areas);
        expect(more.hidden).toBe(false);
        paintReveal(areas, {filtered: true, moreresults: 1, morelabel: 'Show 1 more area'});
        expect(more.open).toBe(true);
        expect(more.querySelector('summary')?.textContent).toBe('Show 1 more area');
    });

    it('gives the focus to a poster behind the reveal only while the reveal is open', () => {
        // Changes that must make it fail: a poster inside the closed reveal chosen, which leaves the focus on the page.
        const {areas} = drawPage({posters: [{id: 8, name: 'A', count: 0, hidden: true}], more: [{id: 20, name: 'Late', count: 1}]});
        const more = areas.querySelector('[data-region="dim-areas-more"]') as HTMLDetailsElement;
        focusShown(areas);
        expect(document.activeElement?.id).toBe('dim-direct-title');
        more.open = true;
        focusShown(areas);
        expect(document.activeElement).toBe(controlOf(20));
    });

    it('shows "nothing anywhere" only with no panel open, and its second way out only with an address', () => {
        const {areas} = drawPage({filtered: true});
        const box = areas.querySelector('[data-region="dim-areas-empty"]') as HTMLElement;
        paintAllEmpty(areas, true, 8);
        expect(box.hidden).toBe(true);
        paintAllEmpty(areas, true, 0);
        expect(box.hidden).toBe(false);
        const link = areas.querySelector('[data-region="dim-areas-searchall"]') as HTMLAnchorElement;
        paintSearchAll(areas, 'https://example.com/course/index.php?q=x');
        expect(link.hidden).toBe(false);
        expect(link.getAttribute('href')).toBe('https://example.com/course/index.php?q=x');
        paintSearchAll(areas, '');
        expect(link.hidden).toBe(true);
    });

    it('lists the areas holding a result that have no poster, each a link to its results, and none at rest', () => {
        const {areas} = drawPage({posters: [{id: 8, name: 'A', count: 0}]});
        const box = areas.querySelector('[data-region="dim-areas-others"]') as HTMLElement;
        const answer = [
            {id: 8, name: 'A', count: 2, resultlabel: '2 results', ctaurl: 'https://example.com/c?categoryid=8&q=x'},
            {id: 9, name: 'B <b>&', count: 1, resultlabel: '1 result', ctaurl: 'https://example.com/c?categoryid=9&q=x'},
            {id: 10, name: 'C', count: 0, resultlabel: '0 results', ctaurl: 'https://example.com/c?categoryid=10&q=x'},
        ];
        paintOthers(areas, answer, true);
        expect(box.hidden).toBe(false);
        const links = Array.from(box.querySelectorAll('a'));
        expect(links.map((link) => [link.textContent, link.href])).toEqual([
            ['B <b>& \u00b7 1 result', 'https://example.com/c?categoryid=9&q=x'],
        ]);
        paintOthers(areas, answer, false);
        expect(box.hidden).toBe(true);
        expect(box.querySelectorAll('li')).toHaveLength(0);
    });

    it('reads "nothing anywhere" off a render drawn with a zeroed area open', () => {
        const {areas} = drawPage({filtered: true, open: 8, posters: [{id: 8, name: 'A', count: 0}, {id: 9, name: 'B', count: 0}]});
        // The root has no course of its own.
        expect(loadedAllEmpty(areas, true)).toBe(true);
        expect(loadedAllEmpty(areas, false)).toBe(false);
        setHidden(areas.querySelector('[data-region="dim-areas-empty"]') as HTMLElement, false);
        expect(loadedAllEmpty(areas, false)).toBe(true);
    });

    it('reads the rail\'s arrows and counter from four numbers and writes only what changed', () => {
        expect(railFrom(0, 400, 200, 4)).toEqual({prevoff: true, nextoff: false, at: 1, count: 4});
        expect(railFrom(399, 400, 200, 4)).toEqual({prevoff: false, nextoff: true, at: 3, count: 4});
        expect(railFrom(0, 0, 0, 0)).toEqual({prevoff: true, nextoff: true, at: 0, count: 0});
        document.body.innerHTML = '<li data-region="dim-panel"><button data-action="dim-panel-prev" class="dim-panel__arrow--off"></button>'
            + '<button data-action="dim-panel-next"></button><span data-region="dim-panel-counter">1 / 4</span></li>';
        const panel = document.body.firstElementChild as HTMLElement;
        paintRail(panel, railFrom(200, 400, 200, 4));
        expect(panel.querySelector('[data-action="dim-panel-prev"]')?.className).toBe('');
        expect(panel.querySelector('[data-region="dim-panel-counter"]')?.textContent).toBe('2 / 4');
    });

    it('marks the term on the titles\' text, folded, and unmarks first', () => {
        document.body.innerHTML = '<div><h3 data-region="dim-card-title"><a href="#">Resgate e Salvamento</a></h3></div>';
        const root = document.body.firstElementChild as HTMLElement;
        markTitles(root, 'salvamento');
        expect(root.querySelector('mark.dim-mark')?.textContent).toBe('Salvamento');
        markTitles(root, 'RESGATE');
        expect(Array.from(root.querySelectorAll('mark')).map((mark) => mark.textContent)).toEqual(['Resgate']);
        markTitles(root, 'r');
        expect(root.querySelector('mark')).toBeNull();
        expect(root.textContent).toBe('Resgate e Salvamento');
    });
});
