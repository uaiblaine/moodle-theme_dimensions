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
 * Theme Dimensions - Tests for the phone's user menu entries: the stylesheet and the client module
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Guards what no other test reads about scss/phonenav.scss and amd/src/phonemenu.js: the two name the same controls,
 * a control is hidden only once the module has put its entry in the menu, and only below md.
 *
 * Behat cannot see any of it: the Behat site's window is wider than md.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class phonenav_source_test extends \basic_testcase {
    /**
     * A file of the theme, comments removed.
     *
     * @param string $file The file under the theme's root.
     * @return string
     */
    private function file(string $file): string {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/' . $file);
        $source = (string) preg_replace('~/\*.*?\*/~s', '', $source);

        return (string) preg_replace('~(^|\s)//[^\n]*~m', '$1', $source);
    }

    /**
     * The controls the stylesheet hides, as its Sass map names them.
     *
     * @return array key => selector.
     */
    private function scss_controls(): array {
        $scss = $this->file('scss/phonenav.scss');
        $this->assertSame(1, preg_match('~\$dimensions-phonenav-controls: \((.*?)\);~s', $scss, $map));
        preg_match_all('~"([a-z]+)": "((?:[^"\\\\]|\\\\.)*)"~', $map[1], $pairs, PREG_SET_ORDER);

        $controls = [];
        foreach ($pairs as $pair) {
            $controls[$pair[1]] = stripslashes($pair[2]);
        }

        return $controls;
    }

    /**
     * The stylesheet hides six controls, and the ones the module presses or reads a count from have the same selectors, as
     * the direct children of #usernavigation: the context layer's own focus form and edit switch are deeper and stay.
     *
     * @return void
     */
    public function test_the_stylesheet_and_the_module_name_the_same_controls(): void {
        $scss = $this->scss_controls();
        $this->assertSame([
            phonenav::MESSAGES,
            phonenav::MAIL,
            phonenav::FOCUS,
            phonenav::EDIT,
            phonenav::SEARCH,
            phonenav::NOTIFICATIONS,
        ], array_keys($scss));

        $js = $this->file('amd/src/phonemenu.js');
        // An entry with an address of its own presses nothing: the rest are the messages' and the two with none.
        $named = [
            'CONTROLS' => [phonenav::MESSAGES, phonenav::FOCUS, phonenav::EDIT],
            'COUNTS' => [phonenav::MESSAGES, phonenav::MAIL, phonenav::NOTIFICATIONS],
        ];
        foreach ($named as $constant => $keys) {
            $this->assertSame(1, preg_match("~const $constant = \{(.*?)\};~s", $js, $block));
            preg_match_all("~\b([a-z]+): '~", $block[1], $found);
            $this->assertSame($keys, $found[1], $constant);
            foreach ($keys as $key) {
                $this->assertMatchesRegularExpression(
                    "~\\b$key: '#usernavigation > " . preg_quote($scss[$key], '~') . "[ ']~",
                    $block[1],
                    "$constant names the control the stylesheet hides: $key."
                );
            }
        }
        $this->assertStringContainsString(
            '&.dimensions-phonenav-#{$key} #usernavigation > #{$control} {',
            $this->file('scss/phonenav.scss')
        );
    }

    /**
     * A control is hidden in place and at once, below md only, and the entries go from md up.
     *
     * @return void
     */
    public function test_a_control_is_hidden_below_md_in_place_and_at_once(): void {
        $scss = $this->file('scss/phonenav.scss');

        $this->assertMatchesRegularExpression(
            '~@include media-breakpoint-down\(md\) \{\s*@each \$key, \$control in \$dimensions-phonenav-controls \{\s*'
                . '&\.dimensions-phonenav-#\{\$key\} #usernavigation > #\{\$control\} \{\s*position: absolute;\s*top: 0;\s*'
                . 'left: 0;\s*visibility: hidden;\s*transition: none;\s*\}~',
            $scss
        );
        $this->assertMatchesRegularExpression(
            '~@include media-breakpoint-up\(md\) \{\s*#user-action-menu \.dimensions-phonemenu-item,\s*'
                . '#user-action-menu \.dimensions-phonemenu-divider \{\s*display: none;~',
            $scss
        );
        $this->assertStringNotContainsString(':has(', $scss, 'scssphp compiles a nested :has() with warnings.');
    }

    /**
     * An open notifications popover leaves the screen with its control, below md, and no other control's: core declares
     * the popover's container visible, so the control's own hidden state does not reach it.
     *
     * @return void
     */
    public function test_an_open_popover_leaves_with_the_notifications_control(): void {
        global $CFG;

        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss']);
        $css = $compiler->compileString(
            '@import "functions"; @import "variables"; @import "mixins";'
                . file_get_contents(dirname(__DIR__, 2) . '/scss/phonenav.scss')
        )->getCss();
        $this->assertSame(
            1,
            preg_match_all('~([^{}]*\.popover-region-container)\s*\{([^}]*)\}~', $css, $rules, PREG_SET_ORDER),
            'One control has a popover of its own to hide.'
        );
        $selector = trim($rules[0][1]);
        $this->assertStringStartsWith('.navbar.fixed-top.dimensions-phonenav-' . phonenav::NOTIFICATIONS . ' ', $selector);
        $this->assertStringContainsString($this->scss_controls()[phonenav::NOTIFICATIONS] . ' ', $selector);
        $this->assertMatchesRegularExpression('~\bdisplay:\s*none\b~', $rules[0][2]);

        // The premise, in core's own sheet; and nothing there gives the container a display of its own to beat.
        $core = (string) file_get_contents($CFG->dirroot . '/theme/boost/scss/moodle/popover-region.scss');
        $this->assertMatchesRegularExpression('~\n\.popover-region-container \{\s*@include visible\(\);~', $core);
        $this->assertDoesNotMatchRegularExpression('~\.popover-region-container \{[^{}]*\bdisplay:~', $core);
        $media = strrpos(substr($css, 0, (int) strpos($css, $selector)), '@media');
        $this->assertNotFalse($media);
        $this->assertStringStartsWith('@media (max-width: 767.98px)', substr($css, $media), 'From md up the control is there.');
    }

    /**
     * Every top-level selector is the navbar's own class.
     *
     * @return void
     */
    public function test_every_rule_is_under_the_navbar(): void {
        $scss = $this->file('scss/phonenav.scss');
        $depth = 0;
        $buffer = '';
        $roots = [];
        foreach (str_split($scss) as $at => $char) {
            if ($char === '{' && $depth === 0 && ($scss[$at - 1] ?? '') === '#') {
                $buffer .= $char;
                $depth = -1;
            } else if ($char === '}' && $depth === -1) {
                $buffer .= $char;
                $depth = 0;
            } else if ($char === '{') {
                if ($depth === 0) {
                    $roots[] = trim((string) preg_replace('~\s+~', ' ', $buffer));
                }
                $depth++;
                $buffer = '';
            } else if ($char === '}') {
                $depth--;
                $buffer = '';
            } else if ($char === ';') {
                $buffer = '';
            } else {
                $buffer .= $char;
            }
        }

        $this->assertNotEmpty($roots);
        foreach ($roots as $root) {
            $this->assertStringStartsWith('.navbar.fixed-top', $root);
        }
    }

    /**
     * The module marks the nav only after the entries are in the menu or the armed profile layer, so nothing is hidden
     * before its stand-in exists; focus mode is submitted through its own form, so focusmode.js intercepts it; the
     * counts are read on each opening of either.
     *
     * @return void
     */
    public function test_the_module_hides_nothing_before_the_entry_is_in_the_menu(): void {
        $js = $this->file('amd/src/phonemenu.js');

        $moved = strpos($js, 'holder.remove();');
        $placed = strpos($js, 'intoMenu(main, fragment);');
        $marked = strpos($js, 'nav.classList.add(MARK + entry.dataset.dimensionsPhone);');
        $this->assertNotFalse($moved);
        $this->assertNotFalse($placed);
        $this->assertNotFalse($marked);
        $this->assertGreaterThan($moved, $marked);
        $this->assertGreaterThan($placed, $marked, 'Marked once the entries are in the menu or the layer.');
        $this->assertSame(1, substr_count($js, 'dimensions-phonenav-'), 'One spelling of the mark.');
        $this->assertSame(1, substr_count($js, 'nav.classList.add('), 'One place marks the nav for good.');
        $this->assertStringContainsString('entries.forEach((entry) => {', $js);
        $this->assertStringContainsString('document.addEventListener(LAYER.SHOWNEVENT, () => {', $js);

        $this->assertStringContainsString('control.form.requestSubmit(control);', $js);
        // Core's message drawer closes on the click that would open it, unless the opening waits for it to finish.
        $this->assertStringContainsString('window.setTimeout(() => control.click());', $js);
        $this->assertStringContainsString("dropdown.addEventListener('show.bs.dropdown', () => {", $js);
        $this->assertStringContainsString("getString('navbarphone_unread', 'theme_dimensions', count)", $js);
    }

    /**
     * With larger text the user button comes first: the search, the notifications and the brand leave the navbar in
     * that order, each only while the button is measured out of the nav, below md, and come back when it fits.
     *
     * The controls that leave have their entry shown by the same step, a control without one stays, and nothing moves
     * under a person who is typing in the search or reading the notifications.
     *
     * @return void
     */
    public function test_the_user_button_keeps_its_place_when_the_text_grows(): void {
        $js = $this->file('amd/src/phonemenu.js');
        $this->assertStringContainsString("const SPARE = ['search', 'notifications', 'brand'];", $js);
        $this->assertSame(1, preg_match('~\nconst fit = \(nav, toggle, spares\) => \{\n(.*?)\n\};~s', $js, $match));
        $fit = $match[1];

        $held = strpos($fit, 'if (document.activeElement?.closest(SELECTORS.SPARECONTROLS)) {');
        $back = strpos($fit, 'SPARE.forEach((key) => leaves(key, false));');
        $phone = strpos($fit, 'if (window.matchMedia(PHONE).matches) {');
        $measured = strpos($fit, 'if (overflows(nav, toggle)) {');
        $this->assertSame(0, $held === false ? -1 : strlen(trim(substr($fit, 0, $held))), 'The focus is asked first.');
        $this->assertNotFalse($back);
        $this->assertGreaterThan($back, $phone, 'Everything is back before it is measured.');
        $this->assertGreaterThan($phone, $measured);
        $this->assertMatchesRegularExpression('~if \(overflows\(nav, toggle\)\) \{\s*leaves\(key, true\);\s*\}~', $fit);
        $this->assertStringContainsString("filter((key) => key === 'brand' || spares.has(key))", $fit);
        $this->assertStringContainsString('spares.get(key).hidden = !out;', $fit);

        $this->assertStringContainsString("window.addEventListener('resize', refit);", $js);
        $this->assertStringContainsString('new ResizeObserver(refit)', $js, 'The text size has no event of its own.');
        $this->assertMatchesRegularExpression(
            '~&\.dimensions-phonenav-brand \.navbar-brand \{\s*position: absolute;~',
            $this->file('scss/phonenav.scss')
        );
        $this->assertStringContainsString(
            '{{#spare}} data-dimensions-spare hidden{{/spare}}',
            $this->file('templates/navbar_phonemenu.mustache'),
            'A spare entry is printed hidden: its control is still in the navbar.'
        );
    }
}
