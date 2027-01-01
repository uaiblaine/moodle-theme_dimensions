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
 * therefore turned by the flip, and a chevron turned by a rotation alone is not: the tertiary selector's chevron, the
 * landing page's tick, the showcase panel's arrow and the Workshop's phases must keep their borders, the calendar
 * guide's folded chevron needs its own right-to-left rotation. A logical border turns by itself and its rotation does
 * not, and a gradient has no logical side, so neither may stand in a rule placed by the reading direction. Each is
 * compiled and flipped as the theme's sheet is (core_scss, core_cssparser, core_rtlcss), beside a control showing what
 * the flip does without it.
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

    /** @var string The landing page's tick, as written and compiled alone. */
    private const TICK = 'ul:not(.dimensions-landing__relatedlist) > li::after';

    /** @var string The chevron of the Workshop's folded phases, as written and compiled alone. */
    private const PHASES = '.dim-workshop-trailphone__head::after';

    /** @var string The showcase panel's arrow, as compiled in the page's block. */
    private const ARROW = 'body.dim-category .dim-panel::before';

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
        $flipped = $this->declarations($this->compile($this->bare($scss), true), self::TERTIARY);
        $this->assertSame(['0 0 2px 2px', 'rotate(45deg)'], [$flipped['border-width'], $flipped['transform']]);
    }

    /**
     * The landing page's tick stays a tick on a right-to-left page, where its place is already the reading side's.
     *
     * @return void
     */
    public function test_the_landing_tick_keeps_its_borders_on_a_right_to_left_page(): void {
        $scss = $this->rule('landing.scss', 8, 'ul:not\(\.dimensions-landing__relatedlist\) > li::after');
        $ltr = $this->declarations($this->compile($scss, false), self::TICK);
        $rtl = $this->declarations($this->compile($scss, true), self::TICK);
        $this->assertSame(['0 2px 2px 0', 'rotate(45deg)'], [$ltr['border-width'], $ltr['transform']]);
        $this->assertSame(['0 2px 2px 0', 'rotate(45deg)'], [$rtl['border-width'], $rtl['transform']]);
        // Its place is a logical property, which the flip leaves alone and the browser reads from the end.
        $this->assertSame(['.45rem', '.45rem'], [$ltr['inset-inline-start'], $rtl['inset-inline-start']]);
        $this->assertSame([], array_intersect(['left', 'right'], array_keys($rtl)));
        // The control: without the directive the flip mirrors the strokes, and the tick no longer reads as one.
        $flipped = $this->declarations($this->compile($this->bare($scss), true), self::TICK);
        $this->assertSame(['0 0 2px 2px', 'rotate(45deg)'], [$flipped['border-width'], $flipped['transform']]);
    }

    /**
     * The showcase panel's arrow points up at its poster on a right-to-left page, and follows the poster to the right.
     *
     * @return void
     */
    public function test_the_panel_arrow_keeps_its_borders_on_a_right_to_left_page(): void {
        $scss = "body.dim-category {\n" . $this->rule('category.scss', 4, '\.dim-panel::before') . "\n}\n";
        $ltr = $this->declarations($this->compile($scss, false), self::ARROW);
        $rtl = $this->declarations($this->compile($scss, true), self::ARROW);
        $this->assertSame(['1px 0 0 1px', 'rotate(45deg)'], [$ltr['border-width'], $ltr['transform']]);
        $this->assertSame(['1px 0 0 1px', 'rotate(45deg)'], [$rtl['border-width'], $rtl['transform']]);
        // Its offset is the reading side's: the columns of the grid run from the right, and the slide follows it.
        $this->assertArrayHasKey('left', $ltr);
        $this->assertArrayHasKey('right', $rtl);
        $this->assertArrayNotHasKey('left', $rtl);
        $this->assertStringStartsWith('right ', $rtl['transition']);
        // The control: without the directive the flip moves a stroke to the right edge, an arrow pointing sideways.
        $flipped = $this->declarations($this->compile($this->bare($scss), true), self::ARROW);
        $this->assertSame(['1px 1px 0 0', 'rotate(45deg)'], [$flipped['border-width'], $flipped['transform']]);
    }

    /**
     * The chevron of the Workshop's folded phases points down on a right-to-left page.
     *
     * @return void
     */
    public function test_the_phases_chevron_keeps_its_borders_on_a_right_to_left_page(): void {
        $source = $this->source('workshop_learner.scss');
        $this->assertSame(1, preg_match('~\.dim-workshop-trailphone__head \{.*?&(::after \{[^}]*\})~s', $source, $found));
        $scss = '.dim-workshop-trailphone__head' . $found[1];
        $ltr = $this->declarations($this->compile($scss, false), self::PHASES);
        $rtl = $this->declarations($this->compile($scss, true), self::PHASES);
        $drawn = ['0 2px 2px 0', 'translateY(-25%) rotate(45deg)'];
        $this->assertSame($drawn, [$ltr['border-width'], $ltr['transform']]);
        $this->assertSame($drawn, [$rtl['border-width'], $rtl['transform']]);
        // The control: without the directive the flip puts the borders on the other side.
        $flipped = $this->declarations($this->compile($this->bare($scss), true), self::PHASES);
        $this->assertSame('0 0 2px 2px', $flipped['border-width']);
    }

    /**
     * No sheet draws a glyph with logical borders and a rotation, and every horizontal gradient of a rule placed by the
     * reading direction has its right-to-left twin, which turns it round.
     *
     * @return void
     */
    public function test_no_direction_is_left_half_turned(): void {
        $twins = [];
        $files = glob(dirname(__DIR__, 2) . '/scss/*.scss');
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $name = basename($file);
            $scss = (string) preg_replace(['~/\*.*?\*/~s', '~(?<!:)//.*$~m'], '', $this->source($name));
            preg_match_all('~([^{};]+)\{(?=([^{}]*))~', (string) preg_replace('~#\{[^}]*\}~', 'x', $scss), $rules, PREG_SET_ORDER);
            foreach ($rules as [, $selector, $body]) {
                $selector = trim($selector);
                $this->assertFalse(
                    preg_match('~border-(?:inline|block)-(?:start|end)~', $body) && preg_match('~rotate\(~', $body),
                    "{$name}: {$selector} turns by its borders and not by its rotation."
                );
                $sided = '~gradient\((to (?:left|right)|90deg|270deg),~';
                if (preg_match($sided, $body, $way) && preg_match('~(?:inset|padding|margin)-inline-(?:start|end)~', $body)) {
                    $found = preg_match('~&\.dir-rtl ' . preg_quote($selector, '~') . ' \{([^}]*)\}~', $scss, $twin);
                    $this->assertSame(1, $found, "{$name}: {$selector} has no right-to-left twin.");
                    $turned = [
                        'to left' => 'to right', 'to right' => 'to left', '90deg' => '270deg', '270deg' => '90deg',
                    ][$way[1]];
                    $this->assertStringContainsString("gradient({$turned},", $twin[1], $selector);
                    $this->assertStringNotContainsString("gradient({$way[1]},", $twin[1], $selector);
                    $twins[] = $selector;
                }
            }
        }
        $expected = ['.dim-cal__trailfade--ahead', '.dim-cal__trailfade--back', '.dimensions-contest__index'];
        $this->assertEqualsCanonicalizing($expected, $twins, 'The rules this reads.');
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
     * One rule of a stylesheet of the theme as written, its comments (and so its directives) included.
     *
     * @param string $name Its file name under scss/.
     * @param int $indent The spaces before its selector.
     * @param string $selector Its selector, as a regular expression.
     * @return string
     */
    private function rule(string $name, int $indent, string $selector): string {
        $pattern = '~^' . str_repeat(' ', $indent) . $selector . ' \{[^}]*\}~m';
        $this->assertSame(1, preg_match_all($pattern, $this->source($name), $found), $selector);
        return $found[0][0];
    }

    /**
     * The SCSS without its one right-to-left directive, to show what the flip does without it.
     *
     * @param string $scss The SCSS.
     * @return string
     */
    private function bare(string $scss): string {
        $bare = (string) preg_replace('~/\*\s*!?rtl:ignore\s*\*/\s*~', '', $scss, -1, $removed);
        $this->assertSame(1, $removed);
        return $bare;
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
