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
 * Theme Dimensions - Tests for how the shared listing hands its filter line to the component
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\category;

use PHPUnit\Framework\Attributes\CoversNothing;
use theme_dimensions\local\order_assertions;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../order_assertions.php');

/**
 * Pins the listing's half of the filter line component by reading the source.
 *
 * The component's behaviour is Jest's (js/esm/tests/filterline). What Jest cannot see is how the listing
 * hands the line over and keeps out of it: the mount is the server's line itself, named for core's
 * react_autoinit and put back where it stands; the component draws the line's own controls and adopts
 * three frames of server markup (the Filters panel, the Organise menu, the managers' menu); and no
 * painter of the shared listing writes into what the component draws - it tells the component through
 * events on the line, spelled alike on both sides. Both shells hand their line over, the component
 * named once in the shared listing (the visitor's import walk, which reaches it, is categorypublic_source_test's).
 * And the Jest suites run over a copy of the template's markup, which is held equal to the template here.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class filterline_component_source_test extends \advanced_testcase {
    use order_assertions;

    /** @var string The component's specifier, resolved by core's import map to js/esm/build/filterline/FilterLine.js. */
    private const SPECIFIER = '@moodle/lms/theme_dimensions/filterline/FilterLine';

    /** @var string[] The painters of the shared listing that write into the line, each guarded. */
    private const PAINTERS = [
        'paintView',
        'paintFavToggle',
        'paintEraser',
        'paintControls',
        'paintFavourites',
        'paintFilterBadge',
        'paintGroups',
        'paintCount',
    ];

    /**
     * Absolute path to the theme root.
     *
     * @return string
     */
    private function plugin_root(): string {
        return dirname(__DIR__, 3);
    }

    /**
     * One file of the theme.
     *
     * @param string $path The path under the theme root.
     * @return string
     */
    private function read(string $path): string {
        $file = $this->plugin_root() . '/' . $path;
        $this->assertFileExists($file);
        return (string) file_get_contents($file);
    }

    /**
     * The body of one top-level arrow function of the shared listing or of one TypeScript module.
     *
     * A signature may run over several lines in the TypeScript, one parameter a line.
     *
     * @param string $name The function's name.
     * @param string $module Listing for the shared listing's sources, or a path under js/esm/src without its extension.
     * @return string The body, without the signature or the closing brace.
     */
    private function body(string $name, string $module = 'listing'): string {
        $text = $module === 'listing' ? $this->listing() : $this->read('js/esm/src/' . $module . '.ts');
        $pattern = '~\n(?:export )?const ' . preg_quote($name, '~')
            . ' = (?:[^\n]*\(\n(?:    [^\n]*\n)*?\)[^\n]*|[^\n]*)\{\n(.*?)\n\};~s';
        $found = preg_match($pattern, $text, $matches);
        $this->assertSame(1, $found, "No top-level function named {$name} in {$module}.");
        $this->assertNotSame('', trim($matches[1]), "The body of {$name} is empty.");
        return $matches[1];
    }

    /**
     * The shared listing's TypeScript sources, one after the other.
     *
     * @return string
     */
    private function listing(): string {
        $text = '';
        foreach (['events', 'address', 'history', 'mounts', 'paint'] as $file) {
            $text .= $this->read('js/esm/src/listing/' . $file . '.ts') . "\n";
        }
        return $text;
    }

    /**
     * A text without its block comments and its whole-line comments.
     *
     * @param string $text Source text.
     * @return string
     */
    private function uncommented(string $text): string {
        $code = (string) preg_replace('~/\*.*?\*/~s', '', $text);
        return (string) preg_replace('~^\s*//.*$~m', '', $code);
    }

    /**
     * The names of an object literal of a source, as name => value.
     *
     * @param string $source The source.
     * @param string $declaration The literal's opening line, up to its brace.
     * @return array
     */
    private function names(string $source, string $declaration): array {
        $found = preg_match('~\n' . preg_quote($declaration, '~') . '\n(.*?)\n\};~s', $source, $matches);
        $this->assertSame(1, $found, "No {$declaration}.");
        preg_match_all("~(\\w+): '([^']+)'~", $matches[1], $pairs, PREG_SET_ORDER);
        return array_column($pairs, 2, 1);
    }

    /**
     * An element and everything in it as a string to compare: tag, attributes sorted, text with its
     * whitespace collapsed, and the whitespace between elements dropped (every container of the line is a
     * flex box, which lays it out as nothing).
     *
     * @param \DOMNode $node The element.
     * @return string
     */
    private function shape(\DOMNode $node): string {
        if ($node instanceof \DOMText) {
            $text = (string) preg_replace('~\s+~', ' ', $node->textContent);
            return trim($text) === '' ? '' : $text;
        }
        if (!$node instanceof \DOMElement) {
            return '';
        }
        $attributes = [];
        foreach ($node->attributes as $attribute) {
            $attributes[] = $attribute->name . '="' . $attribute->value . '"';
        }
        sort($attributes);
        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= $this->shape($child);
        }
        return '<' . implode(' ', array_merge([$node->tagName], $attributes)) . '>' . $children . '</' . $node->tagName . '>';
    }

    /**
     * The line of a toolbar's markup, as a string to compare.
     *
     * @param string $html The toolbar's markup.
     * @return string
     */
    private function line_of(string $html): string {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $lines = (new \DOMXPath($document))->query('//div[@data-region="dim-line"]');
        $this->assertSame(1, $lines->length, 'One line in the toolbar.');
        return $this->shape($lines->item(0));
    }

    /**
     * The extractor returns one function and not the module around it.
     */
    public function test_the_extractor_returns_one_function_and_not_the_file(): void {
        $mount = $this->body('mountLine');
        $this->assertStringContainsString('reactComponent', $mount);
        $this->assertStringNotContainsString('appendCalendar(', $mount, 'The extractor is returning more than one function.');
    }

    /**
     * The line is the mount: named for the component and put back where it stands, its listeners on first.
     *
     * Changes that must make it fail: the guard on the field and the listbox dropped (the component would
     * replace a line it cannot draw with nothing); the line not put back (react_autoinit hears no added
     * node and the line is never drawn); the props nested under a key (the component renders nothing); the
     * dropterm listener added after the node goes in; the pending mount never released, or released only when
     * the component draws (a line it cannot draw would hold every Behat step on the page);
     * the form's id read as a property: the visitor's script form carries a hidden
     * field named "id", which form.id returns, so the component is handed {} and finds no line to draw or to
     * report failed on. Only the script entry has that field, so only a site without the router shows it.
     */
    public function test_the_line_is_handed_over_only_where_the_component_can_draw_it(): void {
        $mount = $this->body('mountLine');
        $listing = $this->listing();
        $this->assertStringContainsString(
            'export const mountLine = (root: HTMLElement, dropTerm: () => void): boolean => {',
            $listing
        );
        $this->assertStringContainsString("const formid = form ? form.getAttribute('id') : null;", $mount);
        $this->assertDoesNotMatchRegularExpression(
            '~\bform\.id\b~',
            $this->uncommented($mount),
            'A form\'s id property is the control named "id" when the form has one.'
        );
        $this->assertMatchesRegularExpression(
            '~if \(!line \|\| !line\.querySelector\(SELECTORS\.linefield\) \|\| '
                . '!line\.querySelector\(SELECTORS\.listbox\) \|\| !formid\) \{\s*return false;\s*\}~',
            $mount,
            'A line without its field or its listbox stays the server\'s, which works without the component.'
        );
        $this->assertStringContainsString("listbox: '[data-region=\"dim-line-suggest\"]',", $listing);
        $this->assertStringContainsString('line.dataset.reactComponent = COMPONENTS.line;', $mount);
        $this->assertStringContainsString(
            'line.dataset.reactProps = JSON.stringify({form: formid});',
            $mount,
            'The props object itself.'
        );
        $this->assertStringContainsString('line.parentNode?.insertBefore(line, line.nextSibling);', $mount);
        $named = strpos($mount, 'line.dataset.reactComponent');
        $listeners = [
            'line.addEventListener(LINE.dropterm, () => dropTerm());',
            'line.addEventListener(LINE.mounted, () => pending.resolve(), {once: true});',
            'line.addEventListener(LINE.failed, () => pending.resolve(), {once: true});',
        ];
        foreach ($listeners as $listener) {
            $at = strpos($mount, $listener);
            $this->assertNotFalse($at, $listener . ' is missing.');
            $this->assert_position_before($at, $named, $listener . ' comes after the line is named.');
        }
        $this->assertStringContainsString("const pending = new Pending('theme_dimensions/listing:line');", $mount);
    }

    /**
     * The four event names and the drawn mark are spelled alike on both sides.
     *
     * A name spelled differently on one side errors nowhere: the line never hears an answer, or the
     * listing never drops the term before a suggestion's press, or every painter writes into the
     * component's markup because it never sees the mark.
     */
    public function test_the_two_sides_spell_the_events_and_the_mark_alike(): void {
        $shared = $this->names($this->read('js/esm/src/listing/events.ts'), 'export const LINE = {');
        $this->assertSame(
            [
                'mounted' => 'dim-line:mounted',
                'failed' => 'dim-line:failed',
                'state' => 'dim-line:state',
                'answer' => 'dim-line:answer',
                'dropterm' => 'dim-line:dropterm',
            ],
            $shared
        );
        $this->assertStringContainsString(
            "export const LINE_DRAWN = 'data-line-drawn';",
            $this->read('js/esm/src/listing/events.ts')
        );
        // One spelling: the component imports the names and the mark the listing's painters read.
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $this->assertStringContainsString("import {LINE, LINE_DRAWN} from '../listing/events';", $component);
        $this->assertStringContainsString('export const EVENTS = LINE;', $component);
        $this->assertStringContainsString('export const DRAWN = LINE_DRAWN;', $component);
        $this->assertStringContainsString(
            "drawnline: '[data-region=\"dim-line\"][data-line-drawn]',",
            $this->read('js/esm/src/listing/events.ts')
        );
    }

    /**
     * No painter of the shared listing writes into what the component draws; it tells the component instead.
     *
     * The guard is one function: inside a line the component marked drawn, and outside the four frames it
     * adopts, which stay the listing's to paint. A line the component did not draw is painted as the server
     * drew it.
     *
     * Changes that must make it fail: any painter's guard dropped (React redraws over the write, or loses
     * its focus); the adopted frames left out of the guard (More statuses, the fields, the sort and the
     * panel's foot would stop being painted); the state not told from paintControls() (Back
     * and Clear all would leave the line's controls on the old state); the bar's count written into a drawn
     * line (it is told in the answer instead).
     */
    public function test_no_painter_writes_into_what_the_component_draws(): void {
        $drawn = $this->body('drawnByLine');
        $this->assertStringContainsString(
            'return element !== null && line !== null && line.hasAttribute(LINE_DRAWN) && !element.closest(SELECTORS.adopted);',
            $drawn
        );
        $this->assertStringContainsString(
            "adopted: '[data-region=\"dim-filters-panel\"], [data-region=\"dim-period-layer\"], "
                . "[data-region=\"dim-organise-menu\"], '\n        + '[data-region=\"dim-line-manage\"]',",
            $this->listing()
        );
        $guards = [
            'paintView' => 'if (!drawnByLine(button)) {',
            'paintFavToggle' => 'if (!star || drawnByLine(star)) {',
            'paintEraser' => "if (search && eraser && !drawnByLine(eraser)) {",
            'paintControls' => 'if (search && !drawnByLine(search)) {',
            'paintFavourites' => 'if (count && !drawnByLine(count)) {',
            'paintFilterBadge' => 'if (!badge || drawnByLine(badge)) {',
            'paintGroups' => 'if (drawnByLine(fieldset)) {',
            'paintCount' => 'if (total && !drawnByLine(total)) {',
        ];
        $this->assertSame(self::PAINTERS, array_keys($guards));
        foreach ($guards as $painter => $guard) {
            $this->assertStringContainsString($guard, $this->body($painter), "{$painter} writes into the component's markup.");
        }
        $this->assertMatchesRegularExpression(
            '~root\.querySelectorAll<HTMLElement>\(SELECTORS\.group\)\.forEach\(\(fieldset\) => \{\s*'
                . 'if \(drawnByLine\(fieldset\)\) \{\s*return;~',
            $this->body('paintControls'),
            'Back and Clear all check no radio the component draws.'
        );
        $this->assertStringContainsString(
            'tellLine(root, LINE.state, {query: state.query, chip: state.chip, fav: Boolean(state.fav), view: state.view});',
            $this->body('paintControls')
        );
        $this->assertStringContainsString("tellLine(root, LINE.state, {fav: Boolean(on)});", $this->body('paintFavToggle'));
        $this->assertStringContainsString('tellLine(root, LINE.state, {view: view});', $this->body('paintView'));
        $tell = $this->body('tellLine');
        $this->assertMatchesRegularExpression('~if \(!line \|\| !line\.hasAttribute\(LINE_DRAWN\)\) \{\s*return false;~', $tell);
        $this->assertStringContainsString('line.dispatchEvent(new CustomEvent(type, {detail: detail}));', $tell);
        // The hidden favourites field is the form's, before the line: still painted on both shells.
        $this->assertMatchesRegularExpression(
            '~const field = root\.querySelector<HTMLInputElement>\(SELECTORS\.favfield\);\s*'
                . 'if \(field\) \{\s*field\.disabled = !on;\s*\}\s*'
                . 'const star = root\.querySelector<HTMLButtonElement>\(SELECTORS\.star\);~',
            $this->body('paintFavToggle')
        );
    }

    /**
     * An answer's numbers reach the component as one event, after the painters, in SCOPE's order.
     *
     * The bar's count is the count sentence's number, told as the server formatted it, so the two never differ.
     *
     * Changes that must make it fail: the bar's count left out of the answer, or told from another key; the
     * scope told in the answer's order; an answer with no status option
     * telling an empty scope (every cell would hide on a page whose state sort was switched off under it);
     * the store repainting the line instead of telling the component; tellAnswer() before the
     * painters (the suggestions would read the panel's old counts).
     */
    public function test_an_answer_is_told_to_the_component_after_the_painters(): void {
        $answer = $this->body('tellAnswer');
        $this->assertStringContainsString('const rank = (option: Option): number => SCOPE.indexOf(String(option.value));', $answer);
        $this->assertStringContainsString(
            'scope: options.length ? options.filter((option) => rank(option) >= 0).sort((a, b) => rank(a) - rank(b)) : null,',
            $answer
        );
        $parts = [
            "total: typeof response.countnumber === 'string' ? response.countnumber : undefined,",
            'favourites: response.favourites || null,',
            'filtercount: Number(response.filtercount || 0),',
            'filtercountlabel: response.filtercountlabel || \'\',',
        ];
        foreach ($parts as $part) {
            $this->assertStringContainsString($part, $answer);
        }
        $apply = $this->body('applyResponse', 'listing/store');
        $told = strpos($apply, 'Listing.tellAnswer(root, response);');
        $this->assertNotFalse($told);
        $painters = ['Listing.paintFilterBadge(root, response);', 'Listing.paintGroups(root, response);',
            'Listing.paintFavourites(root, response);'];
        foreach ($painters as $painter) {
            $this->assert_position_before(strpos($apply, $painter), $told, $painter . ' comes after the line is told.');
        }
    }

    /**
     * The shared listing names the component, which is built, and both shells hand their line to it.
     *
     * Changes that must make it fail: a client naming the component itself; the
     * store handing its line to nothing; the component not built.
     */
    public function test_both_shells_hand_their_line_to_the_component_named_in_the_listing(): void {
        $this->assertStringContainsString("    line: '" . self::SPECIFIER . "',\n", $this->listing());
        foreach (['FilterLine', 'lazy', 'preview', 'model', 'measure', 'steps', 'suggest', 'mark'] as $module) {
            foreach (['js', 'dev.js'] as $build) {
                $this->assertFileExists($this->plugin_root() . "/js/esm/build/filterline/{$module}.{$build}");
            }
        }
        $store = $this->uncommented($this->read('js/esm/src/listing/store.ts'));
        $this->assertStringContainsString('Listing.mountLine(root, dropTerm);', $store);
        $this->assertStringContainsString('Listing.tellAnswer(root, response);', $store);
        $this->assertStringNotContainsString(
            '@moodle/lms/theme_dimensions/filterline',
            $this->read('js/esm/src/listing/store.ts'),
            'The store names the component: the listing names it, once.'
        );
    }

    /**
     * The line is handed over before the calendar's node goes into it.
     *
     * The line is put back where it stands, which core's observer reads as the line leaving and coming
     * back; a calendar already mounted inside it would be unmounted and drawn again.
     *
     * Changes that must make it fail: mountLine() called after mountCalendar().
     */
    public function test_the_line_is_handed_over_before_the_calendar_goes_in(): void {
        $init = $this->body('init', 'listing/store');
        $line = strpos($init, "\n    Listing.mountLine(root, dropTerm);");
        $calendar = strpos($init, "\n    Listing.mountCalendar(root, state, setRange).catch(shell.unmounted);");
        $this->assertNotFalse($line);
        $this->assertNotFalse($calendar);
        $this->assertLessThan($calendar, $line);
    }

    /**
     * The store reads the component's field without holding the server's, and writes into neither.
     *
     * Changes that must make it fail: the input listener bound to the server's field (the component
     * replaces it, and typing would never search); the eraser's handler writing the component's field;
     * the focus after a clear sent to a field folded away instead of its icon; the term kept in the
     * state when the component says a suggestion is about to press its control (the one request would
     * carry it).
     */
    public function test_the_logged_in_module_reads_the_line_and_never_writes_into_it(): void {
        $drop = $this->body('dropTerm', 'listing/store');
        $this->assertMatchesRegularExpression(
            "~cancelSearch\\(\\);\\s*state\\.query = '';~",
            $drop,
            'A suggestion\'s press carries no term.'
        );
        $this->assertStringContainsString('Listing.paintEraser(root);', $drop);
        $erase = $this->body('onErase', 'listing/store');
        $this->assertMatchesRegularExpression(
            "~if \(search && !search\.closest\(SELECTORS\.drawnline\)\) \{\s*search\.value = '';~",
            $erase
        );
        $this->assertStringContainsString("await onSearch('');", $erase);
        $listen = $this->body('listen', 'listing/store');
        $this->assertStringNotContainsString("search.addEventListener('input'", $listen);
        $this->assertStringContainsString("form.addEventListener('input', (event) => {", $listen);
        $target = $this->body('focusTarget');
        $this->assertStringContainsString(
            'if (!search || search.getClientRects().length > 0 || !opener || opener.getClientRects().length === 0) {',
            $target
        );
        $this->assertMatchesRegularExpression('~\}\s*return opener;\s*$~', $target);
        $this->assertStringContainsString('const search = Listing.focusTarget(root);', $this->body('focusSearch', 'listing/store'));
        foreach (['onClear', 'onChipRemove'] as $handler) {
            $this->assertStringContainsString("\n    focusSearch();", $this->body($handler, 'listing/store'));
        }
    }

    /**
     * The first commit reads no layout: the line's first measure is the ResizeObserver's first entry's.
     *
     * A measure inside React's commit forces the page's first full layout; the observer's first entry
     * comes after the browser's own layout and before the paint, so the line is still folded before it is painted.
     * The component's behaviour around it is Jest's (FilterLine.test.tsx); this pins its source shape from PHPUnit.
     *
     * The line is hidden from the commit to that first fold (a fold in the callback moves nodes the browser already
     * laid out, a layout shift; hidden nodes count for none), unless it holds the focus, and shown again by the
     * measure, whether it succeeded or not, and by the effect's cleanup.
     *
     * Changes that must make it fail: the measure taken in the first commit's effect where an observer exists; the
     * observer's first entry taking no measure; the layers placed, the fonts' or a new content's remeasure taken
     * before that first measure; the line not hidden, hidden while it holds the focus, or not shown again.
     */
    public function test_the_first_measure_waits_for_the_observers_first_entry(): void {
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $found = preg_match("~\n    // The first commit: (.*?)\n    // The first commit's effect, once~s", $component, $matches);
        $this->assertSame(1, $found, 'No first commit effect in FilterLine.tsx.');
        $effect = $this->uncommented($matches[1]);
        $this->assertMatchesRegularExpression(
            "~\n        if \(typeof ResizeObserver === 'undefined'\) \{\s*measureFirst\(\);\s*\} else if "
                . "\(!setup\.focused && !line\.contains\(document\.activeElement\)\) \{\s*"
                . "st\.veiled = line\.style\.visibility;\s*line\.style\.visibility = 'hidden';\s*\}\n~",
            $effect
        );
        $this->assertMatchesRegularExpression('~return \(\) => \{\s*observer\?\.disconnect\(\);\s*unveil\(\);~', $effect);
        $this->assertSame(1, substr_count($effect, 'measureFirst('), 'The first commit measures outside the fallback.');
        foreach (['stepWidths(', 'contentWidth(', 'refold(', 'remeasure()'] as $measure) {
            $this->assertStringNotContainsString($measure, $effect, "The first commit calls {$measure}.");
        }
        $this->assertMatchesRegularExpression(
            '~const width = entries\[0\]\.contentRect\.width;\s*if \(!live\.current\.measuredOnce\) \{\s*'
                . 'flushSync\(\(\) => \(api\.current\.measureFirst as \(width: number\) => void\)\(width\)\);\s*return;~',
            $effect
        );
        $this->assertStringContainsString('if (line.isConnected && live.current.measuredOnce) {', $effect);
        $this->assertMatchesRegularExpression(
            '~const measureFirst = \(width\?: number\): void => \{.*?st\.measuredOnce = true;.*?'
                . 'st\.widths = stepWidths\(line, st\.fold, st\.width\);\s*refold\(\);\s*\} catch \(error\) \{\s*'
                . 'st\.widths = \[\];\s*\}\s*(//[^\n]*\s*)?rerender\(\);~s',
            $component
        );
        // Shown by the draw that folds it: the step that measures it asks for that draw, which comes later on a site.
        $this->assertMatchesRegularExpression(
            '~if \(!line \|\| !drawn\.current \|\| !st\.measuredOnce\) \{\s*return;\s*\}\s*unveil\(\);\s*place\(~',
            $component
        );
        $this->assertSame(2, substr_count($component, 'unveil();'), 'The line is shown by its fold, or as it is unmounted.');
        $this->assertMatchesRegularExpression(
            '~measured\.current = signature;\s*(//[^\n]*\s*)?if \(st\.measuredOnce\) \{\s*remeasure\(\);~',
            $component
        );
        $this->assertStringContainsString('if (!line || !drawn.current || !st.measuredOnce) {', $component);
    }

    /**
     * The component adopts exactly the four frames the painters keep painting, and calls nothing itself.
     *
     * Changes that must make it fail: a frame adopted that the guard does not exempt, or exempted and never
     * adopted; the component calling a service or composing a string.
     */
    public function test_the_component_adopts_the_four_frames_and_asks_for_nothing(): void {
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        foreach (['panel', 'layer', 'menu', 'manage'] as $frame) {
            $this->assertStringContainsString("adopt(setup.{$frame}, {$frame}.current);", $component);
            $this->assertStringContainsString("adopt({$frame}.current, setup.{$frame});", $component, 'Given back on unmount.');
        }
        $model = $this->read('js/esm/src/filterline/model.ts');
        $frames = [
            'panel' => 'dim-filters-panel',
            'datelayer' => 'dim-period-layer',
            'menu' => 'dim-organise-menu',
            'manage' => 'dim-line-manage',
        ];
        foreach ($frames as $key => $region) {
            $this->assertStringContainsString("{$key}: '[data-region=\"{$region}\"]',", $model);
        }
        foreach (glob($this->plugin_root() . '/js/esm/src/filterline/*.ts*') as $file) {
            $code = $this->uncommented((string) file_get_contents($file));
            foreach (['methodname', 'core/ajax', '../amd', 'getString', 'stringUtils'] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, $code, basename($file) . " names {$forbidden}.");
            }
        }
    }

    /**
     * The search is its button at rest at every step, and opens in place or over the line as the fold says.
     *
     * The component's behaviour is Jest's (FilterLine.test.tsx, steps.test.ts, measure.test.ts); this pins the
     * source shape of each guard from PHPUnit, which the mutation sweep runs. The fold's one bit is whether the
     * open field fits beside the controls (over); the measure draws the field open for the try that opens it in
     * place; the search stays open while it holds the focus, and in place while it holds a text; Escape puts the
     * tooltips off; the panel foot's "Show" closes the panel; the star's word in the suggestions is its tooltip's.
     *
     * Changes that must make it fail: the search kept open over the line by its text (it would cover the line);
     * an empty field left open when the focus leaves it; the measure taking the in-place try with the search
     * folded; the fold's over bit ignored; Escape no longer putting the tooltips off; "Show" leaving the panel
     * open; the star's word read from a title the controls no longer carry.
     */
    public function test_the_search_is_a_button_at_rest_and_opens_as_the_fold_says(): void {
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $this->assertStringContainsString(
            "const keepsOpen = (): boolean => !morphs(st.fold) && field.current !== null && field.current.value !== '';",
            $component
        );
        $this->assertMatchesRegularExpression(
            '~const onLineBlur = \(event: FocusEvent\): void => \{.*?closeList\(\);\s*'
                . 'if \(next && line\.contains\(next\) && next\.closest\(HOOKS\.searchpart\)\) \{\s*return;\s*\}\s*'
                . 'if \(!keepsOpen\(\)\) \{\s*foldSearch\(\);\s*\}\s*\};~s',
            $component,
            'The focus leaving the search folds it, unless it went to the eraser or the close button, or a text holds it.'
        );
        $this->assertMatchesRegularExpression(
            '~const settleSearch = \(\): void => \{\s*if \(!inSearch\(document\.activeElement\)\) \{\s*'
                . 'const keep = keepsOpen\(\);~',
            $component
        );
        $this->assertMatchesRegularExpression(
            "~line\?\.classList\.toggle\(STEP_CLASSES\.open, st\.searching && !over\);\s*"
                . "line\?\.classList\.toggle\(STEP_CLASSES\.searching, st\.searching && over\);~",
            $component,
            'In place or over the line, as the fold says.'
        );
        $this->assertMatchesRegularExpression(
            "~if \(event\.key === 'Escape'\) \{\s*tipsOff\(\);\s*return;\s*\}~",
            $component,
            'Escape puts the tooltips off.'
        );
        $this->assertStringContainsString('line.classList.add(TIPSOFF);', $component);
        $this->assertMatchesRegularExpression(
            '~if \(target && target\.closest\(HOOKS\.show\)\) \{\s*details = filters\.current;\s*\}'
                . '.*?if \(details\) \{\s*details\.open = false;~s',
            $component,
            'The panel foot\'s "Show" closes the panel.'
        );
        $steps = $this->read('js/esm/src/filterline/steps.ts');
        $this->assertStringContainsString(
            'export const morphs = (fold: Fold | null): boolean => fold !== null && fold.over;',
            $steps
        );
        $this->assertMatchesRegularExpression(
            "~export const TRIES: Fold\[\] = \[\s*\{step: 's1', over: false\},\s*\{step: 's1', over: true\},\s*"
                . "\{step: 's2', over: true\},\s*\];~",
            $steps
        );
        $this->assertStringContainsString(
            'line.classList.toggle(CLASSES.open, !fold.over);',
            $this->read('js/esm/src/filterline/measure.ts'),
            'The in-place try is measured with the field open.'
        );
        $this->assertStringContainsString(
            "add(star, star.getAttribute(TIP) || '', '', known.count);",
            $this->read('js/esm/src/filterline/suggest.ts')
        );
        $this->assertStringContainsString(
            'const known = rest.get(input) || {count: countOf(label), hidden: fieldset.hidden || input.hidden || label.hidden};',
            $this->read('js/esm/src/filterline/suggest.ts'),
            'A group the answer hid is offered by no suggestion, with or without the counts kept from before a term.'
        );
        $this->assertStringContainsString("export const TIP = 'data-dim-tip';", $this->read('js/esm/src/filterline/model.ts'));
    }

    /**
     * A press never moves the page under the pointer: the search it makes the reader leave folds as the click arrives.
     *
     * The fold slides the controls beside the field and, over the line, shows the text's chip above the cards, so
     * between the press and the release it put another element under the pointer and the click reached neither. Both
     * ways a press leaves the search (the document's listener and the focus leaving) go through foldSearch(), which
     * waits; Escape and the close button call closeSearch() themselves. The behaviour is Jest's
     * (FilterLine.test.tsx); this holds the source on every leg.
     *
     * Changes that must make it fail: a way of leaving that folds at once; a press that ends with the release (a tap
     * is aimed after it) or never ends (a drag, a scroll, a context menu); the Tab key waiting for a pointer; a fold
     * that outlives the search being asked for again.
     */
    public function test_a_press_that_leaves_the_search_folds_it_with_its_click(): void {
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $this->assertStringContainsString(
            'const foldSearch = (): void => press.afterPress(() => closeSearch(false));',
            $component
        );
        $this->assertSame(1, substr_count($component, 'closeSearch(false)'), 'Only foldSearch() folds without the focus.');
        foreach (['onLineBlur', 'onDocumentPress'] as $leaving) {
            $body = $this->body_of($component, $leaving);
            $this->assertStringContainsString('foldSearch();', $body, $leaving);
            $this->assertStringNotContainsString('closeSearch(', $body, $leaving);
            $this->assertStringNotContainsString('setSearching(', $body, $leaving);
        }
        $this->assertMatchesRegularExpression(
            '~const openSearch = \(from: HTMLElement \| null\): void => \{\s*(?://[^\n]*\s*)*press\.forget\(\);~',
            $component,
            'A fold that waits is dropped when the search opens.'
        );
        $this->assertStringContainsString(
            'press.listeners.forEach(([type, listener]) => listeners.push([document, type, listener, true]));',
            $component
        );
        $this->assertStringContainsString('press.stop();', $component);

        $press = $this->read('js/esm/src/filterline/press.ts');
        $this->assertMatchesRegularExpression('~if \(!pressed\) \{\s*change\(\);\s*return;\s*\}~', $press);
        $this->assertMatchesRegularExpression('~\nconst CLICK_WAIT = [4-9]\d\d;~', $press, 'Shorter than a double tap.');
        $this->assertMatchesRegularExpression(
            "~\['pointerup', \(\) => \{\s*window\.clearTimeout\(timer\);\s*"
                . "timer = window\.setTimeout\(end, CLICK_WAIT\);\s*\}\],~",
            $press,
            'The release waits for its click.'
        );
        foreach (['click', 'contextmenu', 'pointercancel'] as $event) {
            $this->assertStringContainsString("['{$event}', end],", $press);
        }
        $this->assertMatchesRegularExpression("~\.key === 'Tab'\) \{\s*end\(\);~", $press, 'Tab folds at once.');
    }

    /**
     * The scope's radios are the server's own, never React's: "More statuses" holds radios of the same name in the same form,
     * and React raises an error on a press in a radio group it does not own whole.
     *
     * Changes that must make it fail: a radio drawn by React in the line; the cells not adopted, or not given back on unmount;
     * the model no longer written to them; a radio of the panel's given another name, which would post another form.
     */
    public function test_the_scopes_radios_are_the_servers(): void {
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $this->assertDoesNotMatchRegularExpression('~^\s*type="radio"~m', $component, 'React draws no radio of the group.');
        $this->assertStringContainsString('adopt(setup.track, track.current);', $component);
        $this->assertStringContainsString('adopt(track.current, setup.track);', $component, 'Given back on unmount.');
        $this->assertStringContainsString('paintCells(track.current, ', $component);
        $cells = $this->read('js/esm/src/filterline/cells.ts');
        $this->assertStringContainsString('input.checked = cell.checked;', $cells);
        $this->assertStringContainsString('input.hidden = cell.absent;', $cells);
        $this->assertStringContainsString('label.hidden = cell.absent;', $cells);
        $this->assertStringNotContainsString('replaceChildren', $cells, 'A pressed radio is never taken out of the page.');
        $toolbar = $this->read('templates/category_toolbar.mustache');
        $this->assertGreaterThan(1, substr_count($toolbar, 'type="radio" name="{{name}}"'), 'Both groups post the group\'s name.');
    }

    /**
     * The field drives its own suggestions: core's handler, theme_boost/aria, takes every [role="combobox"] by that exact
     * value and throws on Enter with no option of its own active, so the role carries a trailing space it does not match.
     *
     * Changes that must make it fail: the role written as core matches it, or with a second token, whose attributes axe
     * reports as critical (aria-allowed-attr).
     */
    public function test_the_search_field_is_a_combobox_core_does_not_drive(): void {
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        preg_match_all('~^\s*role="(combobox[^"]*)"~m', $component, $roles);
        $this->assertSame(['combobox '], $roles[1]);
        $aria = (string) file_get_contents(\core_component::get_component_directory('theme_boost') . '/amd/src/aria.js');
        $this->assertStringContainsString("e.target.matches('[role=\"combobox\"][aria-controls]", $aria, 'Core matches it whole.');
    }

    /**
     * The Jest suites' toolbar is the template rendered from its example context, line for line.
     *
     * The component's first render must draw the boxes the server drew, which Jest checks against
     * js/esm/tests/filterline/toolbar.ts; this is what makes that copy the template's markup and not a
     * markup of its own.
     *
     * Changes that must make it fail: the line's markup changed in the template and not in the copy.
     */
    public function test_the_jest_fixture_is_the_template_rendered_from_its_example(): void {
        global $PAGE;
        $this->resetAfterTest();
        $source = $this->read('templates/category_toolbar.mustache');
        $this->assertSame(1, preg_match('/Example context \(json\):\s*(.*?)\n\}\}/s', $source, $matches));
        $context = json_decode($matches[1], true);
        $this->assertIsArray($context);
        $PAGE->set_url('/course/index.php');
        $html = $PAGE->get_renderer('core')->render_from_template('theme_dimensions/category_toolbar', $context);

        $fixture = $this->read('js/esm/tests/filterline/toolbar.ts');
        $this->assertSame(1, preg_match('~export const TOOLBAR = \\x60(.*)\\x60;~s', $fixture, $copy));
        $this->assertSame($this->line_of($html), $this->line_of($copy[1]));
    }

    /**
     * The date button and its layer: drawn after Filters, named and dotted from each answer, one layer open at a time.
     *
     * The component's behaviour is Jest's (FilterLine.test.tsx, model.test.ts); this pins the source shape of each
     * guard from PHPUnit, which the mutation sweep runs. The button's name is the server's sentence filled with the
     * answer's period chip, its dot drawn exactly while there is one; opening one layer of the capsule closes the
     * others; the date layer closes on its own "Show", giving its summary the focus, and on a press outside it at
     * every step; it is placed under the line and is a bottom sheet at the two-line step, as the Filters panel is.
     *
     * Changes that must make it fail: the name or the dot left as the page drew them after an answer; two layers
     * open together; the date layer's "Show" or a press outside leaving it open; the layer never placed, or never
     * a sheet.
     */
    public function test_the_date_button_and_its_layer_follow_the_bars_contract(): void {
        $model = $this->read('js/esm/src/filterline/model.ts');
        $this->assertStringContainsString(
            "next.date = Object.assign({}, model.date, {name: dateName(model.date, answer.period), set: answer.period !== ''});",
            $model,
            'The name and the dot follow the answer\'s period chip.'
        );
        $this->assertMatchesRegularExpression(
            "~if \(period === '' \|\| date\.template\.indexOf\(PERIOD\) < 0\) \{\s*return date\.label;\s*\}\s*"
                . "return date\.template\.split\(PERIOD\)\.join\(period\);~",
            $model,
            'No period, the filter\'s name alone; a period, the server\'s sentence filled.'
        );
        $this->assertStringContainsString("export const PERIOD = '{period}';", $model);
        $this->assertSame(\theme_dimensions\output\category_toolbar::PERIOD_PLACEHOLDER, '{period}');

        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $this->assertMatchesRegularExpression(
            '~\{drawFilters\(model, filters, panel\)\}\s*\{drawDate\(model, period, layer\)\}~',
            $component,
            'Right after Filters.'
        );
        $this->assertStringContainsString(
            '<span className="dim-line__dot" data-region="dim-period-dot" aria-hidden="true" hidden={!date.set}></span>',
            $component
        );
        $this->assertStringContainsString('aria-label={date.name}', $component);
        $this->assertMatchesRegularExpression(
            '~const layers = \[filters\.current, period\.current, organise\.current, viewmenu\.current\];\s*'
                . 'const opened = layers\.find\(\(one\) => one !== null && one === event\.target && one\.open\);\s*'
                . 'if \(opened\) \{.*?layers\.forEach\(\(one\) => \{\s*'
                . 'if \(one && one !== opened && one\.open\) \{\s*one\.open = false;~s',
            $component,
            'Opening one layer of the capsule closes the others.'
        );
        $this->assertMatchesRegularExpression(
            '~\} else if \(target && target\.closest\(HOOKS\.periodshow\)\) \{\s*details = period\.current;\s*\}~',
            $component,
            'The date layer\'s "Show" closes it.'
        );
        $this->assertStringContainsString('quietly(details.querySelector(\'summary\'));', $component);
        $this->assertMatchesRegularExpression(
            '~\[filters\.current, period\.current, organise\.current, viewmenu\.current\]\.forEach\(\(layer\) => \{\s*'
                . 'if \(layer && layer\.open && !layer\.contains\(target\)\) \{\s*layer\.open = false;~',
            $component,
            'A press outside closes the date layer, at every step.'
        );
        $this->assertSame(
            2,
            substr_count($component, 'place(line, layer.current, twolines(), twolines());'),
            'Placed when it opens and when the fold moves, a sheet at the two-line step.'
        );
        $this->assertMatchesRegularExpression(
            '~const sheeted = \(\): boolean => twolines\(\)\s*'
                . '&& Boolean\(\(filters\.current && filters\.current\.open\) '
                . '\|\| \(period\.current && period\.current\.open\)\);~',
            $component
        );
        $this->assertStringNotContainsString('HOOKS.daterange', $component, 'The calendar keeps no Escape of its own.');
    }
    /**
     * One press rule for the three layers of the capsule, and the managers' menu shut as the search opens.
     *
     * A pointer press outside an open Filters panel, date layer or Organise menu closes it - the details holds its own
     * summary, so the press that closes it natively is not undone - and the press is neither stopped nor given a focus;
     * the bottom sheet is the same layer. Opening the search shuts an open managers' menu, which the stylesheet hides
     * while the field is open.
     *
     * Changes that must make it fail: a layer left out of the rule, or the rule dropped; the press stopped or the
     * focus moved; the managers' menu left open under the field.
     */
    public function test_a_press_outside_closes_any_open_layer_and_the_search_shuts_the_managers_menu(): void {
        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $this->assertMatchesRegularExpression(
            '~\[filters\.current, period\.current, organise\.current, viewmenu\.current\]\.forEach\(\(layer\) => \{\s*'
                . 'if \(layer && layer\.open && !layer\.contains\(target\)\) \{\s*layer\.open = false;\s*\}\s*\}\);~',
            $component,
            'All four layers, the View menu included, one rule.'
        );
        $press = $this->body_of($component, 'onDocumentPress');
        $this->assertStringNotContainsString('preventDefault', $press);
        $this->assertStringNotContainsString('stopPropagation', $press);
        $this->assertStringNotContainsString('focus', $press, 'An outside press moves no focus.');
        $this->assertStringNotContainsString('twolines()', $press, 'The sheet and the popover are one rule.');
        $this->assertMatchesRegularExpression(
            '~if \(on\) \{[^}]*const toggle = manage\.current\?\.querySelector<HTMLElement>\(\'\[aria-expanded="true"\]\'\);\s*'
                . 'toggle\?\.click\(\);~',
            $component,
            'An open managers\' menu is shut as the search opens.'
        );
    }

    /**
     * The Filters control follows its panel: hidden while the panel holds no group, on the page's own line and the component's.
     *
     * One rule - a group is shown unless it carries the hidden attribute, among the groups of the panel (the scope sits
     * outside it) - read after every answer. The server's line gets the attribute from the painter and the panel closes
     * with it; the component's line is told the fact with the answer and draws the attribute from its model, closing the
     * panel it holds.
     *
     * Changes that must make it fail: the scope counted as a group; the attribute never written, or an open panel left
     * open; the component never told; its model or its element ignoring the fact.
     */
    public function test_the_filters_control_follows_the_groups_of_its_panel(): void {
        $mounts = $this->read('js/esm/src/listing/mounts.ts');
        $this->assertStringContainsString(
            "const panel = root.querySelector(SELECTORS.filterspanel);\n"
                . "    return panel !== null\n        && Array.from(panel.querySelectorAll<HTMLElement>(SELECTORS.group))"
                . '.some((group) => !group.hidden);',
            $mounts,
            'Groups of the panel only, shown unless hidden.'
        );
        $this->assertStringContainsString('filtergroups: filterGroupsShown(root),', $mounts, 'The component is told.');

        $paint = $this->read('js/esm/src/listing/paint.ts');
        $this->assertMatchesRegularExpression(
            '~export const paintFiltersControl = .*?if \(!control \|\| drawnByLine\(control\)\) \{\s*return;\s*\}\s*'
                . 'const shown = filterGroupsShown\(root\);\s*control\.hidden = !shown;\s*if \(!shown\) \{\s*'
                . 'control\.open = false;\s*\}~s',
            $paint,
            'The server\'s line: the attribute follows the rule, an open panel goes with it, the component\'s line is left.'
        );
        $this->assertMatchesRegularExpression(
            '~Listing\.paintGroups\(root, response\);\s*Listing\.paintFiltersControl\(root\);~',
            $this->read('js/esm/src/listing/store.ts'),
            'After the groups are painted.'
        );

        $model = $this->read('js/esm/src/filterline/model.ts');
        $this->assertStringContainsString('available: filters !== null && !(filters as HTMLElement).hidden,', $model);
        $this->assertMatchesRegularExpression(
            '~if \(typeof answer\.filtergroups === \'boolean\'\) \{\s*'
                . 'next\.filters = Object\.assign\(\{\}, next\.filters, \{available: answer\.filtergroups\}\);~',
            $model,
            'An answer that says nothing of the groups leaves the control as it is.'
        );

        $component = $this->read('js/esm/src/filterline/FilterLine.tsx');
        $this->assertStringContainsString('hidden={!model.filters.available}', $component);
        $this->assertMatchesRegularExpression(
            '~if \(answer\.filtergroups === false && filters\.current\) \{\s*filters\.current\.open = false;~',
            $component,
            'The panel the control takes away is shut.'
        );
    }

    /**
     * The body of one arrow function of a module, from its declaration to the closing brace at its indent.
     *
     * @param string $source The module.
     * @param string $name The function's name.
     * @return string
     */
    private function body_of(string $source, string $name): string {
        $this->assertSame(
            1,
            preg_match('~const ' . preg_quote($name, '~') . ' = [^\n]*\{\n(.*?)\n    \};~s', $source, $matches),
            $name . ' is a function of the component.'
        );
        return $matches[1];
    }

    /**
     * The close-search button is the last control of the search's capsule, in the managers' menu's place.
     *
     * It is drawn by the component inside the capsule, after the field and the menu's frame, with its ref kept: the
     * stylesheet shows it in both open states and hides the menu there.
     *
     * Changes that must make it fail: the button drawn outside the capsule again; its ref dropped.
     */
    public function test_the_close_button_sits_in_the_search_capsule_after_the_managers_frame(): void {
        $this->assertMatchesRegularExpression(
            '~data-region="dim-line-manage"></div>\s*\) : null\}\n                <button\n                    ref=\{closer\}\n'
                . '                    type="button"\n                    className="dim-line__iconbtn dim-line__searchclose"'
                . '.*?onClick=\{\(\) => closeSearch\(true\)\}\n'
                . '                ><i className="fa fa-xmark" aria-hidden="true"></i></button>\n'
                . '            </div>~s',
            $this->read('js/esm/src/filterline/FilterLine.tsx')
        );
    }
}
