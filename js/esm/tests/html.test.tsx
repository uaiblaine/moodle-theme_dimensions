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
 * Tests for the one component that writes the server's HTML: what it holds outlives a render that changes none of it.
 *
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render} from '@testing-library/react';
import {Html} from '../src/html';

describe('theme_dimensions/html', () => {
    it('keeps the link pressed while the view draws itself again, its focus too, and writes HTML that changed', () => {
        // Changes that must make it fail: the HTML written again at every render.
        const view = (html: string, count: number) => (
            <div data-count={count}><Html block name="c" region="r" html={html} /></div>
        );
        const {container, rerender} = render(view('<a href="#a">A</a>', 1));
        const link = container.querySelector('[data-region="r"] a') as HTMLElement;
        link.focus();
        rerender(view('<a href="#a">A</a>', 2));
        expect(container.querySelector('[data-count="2"]')).not.toBeNull();
        expect(container.querySelector('a')).toBe(link);
        expect(document.activeElement).toBe(link);
        rerender(view('<a href="#b">B</a>', 3));
        expect(container.querySelector('a')?.textContent).toBe('B');
    });

    it('is a span with its class and title, or a block, and nothing it was not given', () => {
        const {container} = render(<><Html name="x" title="T" html="<b>1</b>" /><Html block name="y" html="2" /></>);
        expect(container.innerHTML).toBe('<span class="x" title="T"><b>1</b></span><div class="y">2</div>');
    });
});
