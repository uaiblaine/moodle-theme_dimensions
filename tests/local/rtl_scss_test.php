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
 * Theme Dimensions - Tests for the chevrons a right-to-left sheet must not turn
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * The right-to-left sheet is the left-to-right one flipped by core_rtlcss (theme_config::rtlize()), which mirrors the
 * sides of a margin or a border and leaves a transform as written. A chevron drawn as two borders and a rotation is
 * therefore turned by the flip, and a chevron turned by a rotation alone is not: the tertiary selector's must keep its
 * borders, the calendar guide's folded one needs its own right-to-left rotation. Each is compiled and flipped as the
 * theme's sheet is (core_scss, core_cssparser, core_rtlcss), beside a control showing what the flip does without it.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class rtl_scss_test extends \advanced_testcase {
    /** @var string The tertiary selector's toggle, as compiled. */
    private const TOGGLE = 'nav.tertiary-navigation-selector > .select-menu > .dropdown-toggle:not(.d-flex)';

    /** @var string Its chevron. */
    private const TERTIARY = self::TOGGLE . '::after';

    /** @var string The same chevron while its menu is open. */
    private const OPEN = self::TOGGLE . '[aria-expanded="true"]::after';

    /** @var string The calendar guide's folded chevron, as compiled. */
    private const FOLDED = 'body.dim-calendar .dim-cal__guidefold.collapsed > .fa';

    /** @var string The same chevron on a right-to-left page, as compiled. */
    private const FOLDED_RTL = 'body.dim-calendar.dir-rtl .dim-cal__guidefold.collapsed > .fa';

    /**
     * The tertiary selector's chevron points down on a right-to-left page: its borders are kept, its margin mirrors.
     *
     * @return void
     */
    public function test_the_tertiary_chevron_keeps_its_borders_on_a_right_to_left_page(): void {
        $scss = $this->source('tertiarynav.scss');
        $ltr = $this->declarations($this->compile($scss, false), self::TERTIARY);
        $rtl = $this->declarations($this->compile($scss, true), self::TERTIARY);
        $this->assertSame(['0 2px 2px 0', 'rotate(45deg)'], [$ltr['border-width'], $ltr['transform']]);
        $this->assertSame(['0 2px 2px 0', 'rotate(45deg)'], [$rtl['border-width'], $rtl['transform']]);
        // Open, it points up on both: the borders it turns are the same two.
        $open = $this->declarations($this->compile($scss, true), self::OPEN);
        $this->assertSame('rotate(225deg)', $open['transform']);
        $this->assertArrayNotHasKey('border-width', $open);
        // The spacing is the reading side's: only the borders are the glyph's.
        $this->assertSame('0 .25rem .25rem 0', $ltr['margin']);
        $this->assertSame('0 0 .25rem .25rem', $rtl['margin']);
        // The control: without the directive the flip puts the borders on the other side, a chevron pointing left.
        $bare = preg_replace('~/\*\s*!?rtl:ignore\s*\*/\s*~', '', $scss, -1, $removed);
        $this->assertSame(1, $removed);
        $flipped = $this->declarations($this->compile($bare, true), self::TERTIARY);
        $this->assertSame(['0 0 2px 2px', 'rotate(45deg)'], [$flipped['border-width'], $flipped['transform']]);
    }

    /**
     * The calendar guide's folded chevron points to the reading side's end on a right-to-left page, as core's does.
     *
     * @return void
     */
    public function test_the_folded_guide_chevron_turns_the_other_way_on_a_right_to_left_page(): void {
        $source = (string) preg_replace(['~/\*.*?\*/~s', '~^\s*//.*$~m'], '', $this->source('calendar.scss'));
        $rules = [];
        foreach (['\.dim-cal__guidefold\.collapsed > \.fa', '&\.dir-rtl \.dim-cal__guidefold\.collapsed > \.fa'] as $selector) {
            $this->assertSame(1, preg_match_all('~^    ' . $selector . ' \{[^}]*\}~m', $source, $found), $selector);
            $rules[] = $found[0][0];
        }
        // The rules as written, in the page's block, compiled and flipped alone.
        $scss = "body.dim-calendar {\n" . implode("\n", $rules) . "\n}\n";
        $ltr = $this->compile($scss, false);
        $rtl = $this->compile($scss, true);
        $this->assertSame('rotate(-90deg)', $this->declarations($ltr, self::FOLDED)['transform']);
        // Core's fact the rule answers: the flip leaves the folded chevron pointing right, the left-to-right end.
        $this->assertSame('rotate(-90deg)', $this->declarations($rtl, self::FOLDED)['transform']);
        $this->assertSame('rotate(90deg)', $this->declarations($rtl, self::FOLDED_RTL)['transform']);
        // And outranks it: one more class than the rule it overrides.
        $this->assertSame(substr_count(self::FOLDED, '.') + 1, substr_count(self::FOLDED_RTL, '.'));
    }

    /**
     * A stylesheet of the theme, as written.
     *
     * @param string $name Its file name under scss/.
     * @return string
     */
    private function source(string $name): string {
        $scss = file_get_contents(dirname(__DIR__, 2) . '/scss/' . $name);
        $this->assertNotFalse($scss);
        return (string) $scss;
    }

    /**
     * Compile SCSS as the theme's sheet is, flipped to right-to-left as theme_config::rtlize() does when asked.
     *
     * @param string $scss The SCSS.
     * @param bool $rtl Whether to flip it.
     * @return \Sabberworm\CSS\CSSList\Document
     */
    private function compile(string $scss, bool $rtl): \Sabberworm\CSS\CSSList\Document {
        $css = (new \core_scss())->compile($scss);
        $tree = (new \core_cssparser($css))->parse();
        if ($rtl) {
            (new \core_rtlcss($tree))->flip();
        }
        return $tree;
    }

    /**
     * The declarations of every block whose selectors include the one given, property to value, a later block's over an
     * earlier one's (a media query's included: the ones these tests read hold no property a media query sets).
     *
     * @param \Sabberworm\CSS\CSSList\Document $tree The parsed sheet.
     * @param string $selector The selector, as compiled.
     * @return array
     */
    private function declarations(\Sabberworm\CSS\CSSList\Document $tree, string $selector): array {
        $declarations = [];
        foreach ($tree->getAllDeclarationBlocks() as $block) {
            $selectors = array_map(fn($one) => $one->getSelector(), $block->getSelectors());
            if (!in_array($selector, $selectors, true)) {
                continue;
            }
            foreach ($block->getRules() as $rule) {
                $declarations[$rule->getRule()] = (string) $rule->getValue();
            }
        }
        $this->assertNotEmpty($declarations, $selector);
        return $declarations;
    }
}
