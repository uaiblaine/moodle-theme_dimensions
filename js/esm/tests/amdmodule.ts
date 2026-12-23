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
 * The theme's AMD modules for the suites: a module is outside core's Jest transform, so its own source is compiled here
 * and run with the core modules a suite stands in for; the theme's modules it imports are its own too.
 *
 * @module     theme_dimensions/tests/amdmodule
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readFileSync} from 'fs';
import {join} from 'path';
import {ModuleKind, ScriptTarget, transpileModule} from 'typescript';

/** The theme's directory. */
const THEME = join(__dirname, '../../..');

/** What a module exports. */
type Exported = {init?: () => void};

/**
 * Compile and run a module, a fresh copy at each call.
 *
 * @param {string} name Its path under amd/src, without the extension.
 * @param {object} core The core modules it finds, by name.
 * @returns {object} What it exports.
 */
export const load = (name: string, core: Record<string, unknown>): Exported => {
    const {outputText} = transpileModule(readFileSync(join(THEME, `amd/src/${name}.js`), 'utf8'),
        {compilerOptions: {module: ModuleKind.CommonJS, target: ScriptTarget.ES2022, esModuleInterop: true}});
    const exported: Exported = {};
    const prefix = 'theme_dimensions/';
    // eslint-disable-next-line no-new-func
    new Function('require', 'exports', outputText)((wanted: string) =>
        (wanted.startsWith(prefix) ? load(wanted.slice(prefix.length), core) : core[wanted]), exported);
    return exported;
};

/**
 * A template with its strings and its comment left out: one row of each list, every value empty.
 *
 * @param {string} name Its path under templates, without the extension.
 * @returns {string} The HTML.
 */
export const markup = (name: string): string => readFileSync(join(THEME, `templates/${name}.mustache`), 'utf8')
    .replace(/\{\{!.*?\n\}\}\n/gs, '')
    .replace(/\{\{!.*?\}\}/gs, '')
    .replace(/\{\{#js\}\}.*?\{\{\/js\}\}/s, '')
    .replace(/\{\{[^}]*\}\}\}?/g, '');
