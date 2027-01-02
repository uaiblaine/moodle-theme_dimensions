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
 * Theme Dimensions - Tests for the class competency report's stylesheet
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/order_assertions.php');

/**
 * Guards the properties of scss/competencyreport.scss that nothing else in the pipeline reads.
 *
 * The file reaches every page of the site, so every rule sits under the shell's root class and every animation is
 * named with its prefix. Its colours are the family tokens, read directly, so the flavour and the colour mode move
 * them; it uses no !important, no :has(), no clamp()/min()/max() and no transition under 100 ms (the fleet's stylelint
 * rules, which the gate reads in plugin CSS but this SCSS reaches only compiled). The progress line runs the other
 * way in a right-to-left page, which RTLCSS does not do for a transform.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class competencyreport_scss_test extends \basic_testcase {
    use order_assertions;

    /** @var string The shell's root class, the only top-level selector. */
    private const ROOT = '.dim-comp-rview';

    /** @var array The properties that carry a colour. */
    private const COLOUR_PROPERTIES = [
        'color', 'background', 'background-color', 'border', 'border-color', 'border-top', 'border-bottom',
        'border-top-color', 'box-shadow', 'outline', 'outline-color', 'fill', 'stroke',
    ];

    /**
     * Absolute path to the theme root.
     *
     * @return string
     */
    private function plugin_root(): string {
        return dirname(__DIR__, 2);
    }

    /**
     * The stylesheet without its comments.
     *
     * @return string
     */
    private function stylesheet(): string {
        $source = (string) file_get_contents($this->plugin_root() . '/scss/competencyreport.scss');
        $source = (string) preg_replace('~/\*.*?\*/~s', '', $source);

        return (string) preg_replace('~(^|\s)//[^\n]*~m', '$1', $source);
    }

    /**
     * Every block of a stylesheet with its own declarations, nested blocks flattened into a chain.
     *
     * @param string $scss The source, comments removed.
     * @return array Each entry [the selector chain joined by " | ", the chain's depth, the block's own declarations].
     */
    private function rules(string $scss): array {
        $rules = [];
        $stack = [];
        $buffer = '';
        $length = strlen($scss);
        for ($i = 0; $i < $length; $i++) {
            $char = $scss[$i];
            if ($char === '{') {
                $stack[] = ['selector' => trim((string) preg_replace('~\s+~', ' ', $buffer)), 'own' => ''];
                $buffer = '';
            } else if ($char === ';') {
                if ($stack) {
                    $stack[count($stack) - 1]['own'] .= trim($buffer) . ";\n";
                }
                $buffer = '';
            } else if ($char === '}') {
                $frame = array_pop($stack);
                if (trim($buffer) !== '') {
                    $frame['own'] .= trim($buffer) . ";\n";
                }
                $chain = array_merge(array_column($stack, 'selector'), [$frame['selector']]);
                $rules[] = [implode(' | ', $chain), count($chain), $frame['own']];
                $buffer = '';
            } else {
                $buffer .= $char;
            }
        }

        return $rules;
    }

    /**
     * A block's declarations as property => value.
     *
     * @param string $own The declarations, one per line.
     * @return array
     */
    private function declarations(string $own): array {
        $result = [];
        foreach (explode(";\n", $own) as $line) {
            $line = trim($line, " ;\n\t");
            if ($line === '' || !str_contains($line, ':')) {
                continue;
            }
            [$property, $value] = array_map('trim', explode(':', $line, 2));
            $result[strtolower($property)] = $value;
        }

        return $result;
    }

    /**
     * The stylesheet is served, once, after the competency pages' own.
     *
     * @return void
     */
    public function test_lib_serves_the_stylesheet_after_the_competency_pages(): void {
        $lib = (string) file_get_contents($this->plugin_root() . '/lib.php');
        $this->assertSame(1, substr_count($lib, "'/theme/dimensions/scss/competencyreport.scss'"));
        $this->assert_position_before(
            strpos($lib, "'/theme/dimensions/scss/competency.scss'"),
            strpos($lib, "'/theme/dimensions/scss/competencyreport.scss'")
        );
    }

    /**
     * Every top-level block is the root class or one of its own animations; the root holds every rule.
     *
     * @return void
     */
    public function test_every_rule_is_under_the_root(): void {
        $tops = array_filter($this->rules($this->stylesheet()), static fn(array $rule): bool => $rule[1] === 1);
        $this->assertGreaterThan(3, count($tops));
        $roots = 0;
        foreach ($tops as [$selector]) {
            if ($selector === self::ROOT) {
                $roots++;
                continue;
            }
            $this->assertMatchesRegularExpression('~^@keyframes dim-comp-rview-[a-z-]+$~', $selector, "Unscoped: {$selector}");
        }
        $this->assertSame(1, $roots, 'One root block holds every rule.');
        $nested = array_filter($this->rules($this->stylesheet()), static fn(array $rule): bool =>
            str_starts_with($rule[0], self::ROOT . ' | '));
        $this->assertGreaterThan(80, count($nested), 'Almost nothing is nested, so this proves nothing.');
    }

    /**
     * Colours come from the family tokens, which the theme declares; no literal colour anywhere.
     *
     * @return void
     */
    public function test_colours_are_family_tokens(): void {
        $post = (string) file_get_contents($this->plugin_root() . '/scss/post.scss');
        preg_match_all('~(--dimensions-[a-z0-9-]+)\s*:~', $post, $declared);
        $own = $this->stylesheet();
        preg_match_all('~(--dim-comp-rview-[a-z0-9-]+)\s*:~', $own, $owndeclared);
        $literal = '~#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(|' .
            '\b(?:white|black|red|green|blue|gray|grey|yellow|orange|purple|navy|silver|pink|brown|cyan|magenta|teal)\b~i';
        $read = 0;
        foreach ($this->rules($own) as [$chain, , $block]) {
            foreach ($this->declarations($block) as $property => $value) {
                $this->assertDoesNotMatchRegularExpression($literal, $value, "{$chain} {$property}: a literal colour.");
                preg_match_all('~var\(\s*(--[a-z0-9-]+)~i', $value, $tokens);
                foreach ($tokens[1] as $token) {
                    $read++;
                    if (in_array($property, self::COLOUR_PROPERTIES, true)) {
                        $message = "{$chain} {$property} takes a colour from {$token}.";
                        $this->assertStringStartsWith('--dimensions-', $token, $message);
                    }
                    $known = in_array($token, $declared[1], true) || in_array($token, $owndeclared[1], true);
                    $this->assertTrue($known, "{$chain} reads {$token}, declared nowhere.");
                }
            }
        }
        $this->assertGreaterThan(50, $read, 'Almost no token was read, so this proves nothing.');
    }

    /**
     * The fleet's stylelint rules: no !important, no :has(), no clamp()/min()/max() in a value, no transition under
     * 100 ms, no container query.
     *
     * @return void
     */
    public function test_the_fleet_stylelint_rules(): void {
        $source = $this->stylesheet();
        $this->assertStringNotContainsString('!important', $source);
        $this->assertStringNotContainsString(':has(', $source);
        $this->assertStringNotContainsString('@container', $source);
        $this->assertDoesNotMatchRegularExpression('~(?<![a-z-])(?:clamp|min|max)\(~', $source);
        foreach ($this->rules($source) as [$chain, , $block]) {
            foreach ($this->declarations($block) as $property => $value) {
                if (!str_starts_with($property, 'transition')) {
                    continue;
                }
                preg_match_all('~(?<![\w.-])(\d+(?:\.\d+)?)(ms|s)\b~', $value, $times, PREG_SET_ORDER);
                foreach ($times as [, $number, $unit]) {
                    $ms = $unit === 's' ? (float) $number * 1000 : (float) $number;
                    $this->assertGreaterThanOrEqual(100, $ms, "{$chain} {$property}: {$value}");
                }
            }
        }
    }

    /**
     * The progress line travels the other way in a right-to-left page, through its own animation.
     *
     * @return void
     */
    public function test_the_progress_line_runs_backwards_in_rtl(): void {
        $found = false;
        foreach ($this->rules($this->stylesheet()) as [$chain, , $block]) {
            if (str_ends_with($chain, '.dir-rtl & .dim-comp-rview-progress::before')) {
                $this->assertSame('dim-comp-rview-indeterminate-rtl', $this->declarations($block)['animation-name'] ?? null);
                $found = true;
            }
        }
        $this->assertTrue($found, 'No right-to-left rule for the progress line.');
        $this->assertMatchesRegularExpression(
            '~@keyframes dim-comp-rview-indeterminate-rtl\s*\{\s*from\s*\{\s*transform: translateX\(100%\);~',
            $this->stylesheet()
        );
    }

    /**
     * The open picker is drawn over everything the report keeps in place as it scrolls: its list hangs over the grid,
     * whose sticky cells have a layer of their own.
     *
     * Changes that must make it fail: the picker given one layer, open or not, under the grid's.
     *
     * @return void
     */
    public function test_the_open_picker_is_over_the_grid(): void {
        $layers = ['open' => 0, 'sticky' => 0];
        foreach ($this->rules($this->stylesheet()) as [$chain, , $own]) {
            $declarations = $this->declarations($own);
            if (str_ends_with($chain, '.dim-comp-rview-picker--open')) {
                $layers['open'] = (int) ($declarations['z-index'] ?? 0);
            } else if (str_contains($chain, 'rview-grid')) {
                $layers['sticky'] = max($layers['sticky'], (int) ($declarations['z-index'] ?? 0));
            }
        }
        $this->assertGreaterThan(0, $layers['sticky'], 'Precondition: the grid has sticky cells with a layer.');
        $this->assertGreaterThan($layers['sticky'], $layers['open']);
        $this->assertStringContainsString(
            "(open ? ' dim-comp-rview-picker--open' : '')",
            (string) file_get_contents($this->plugin_root() . '/js/esm/src/classreport/LearnerPicker.tsx')
        );
    }

    /**
     * A selector's specificity as [ids, classes, elements]: an attribute and a pseudo-class count as a class, a :not()
     * counts as its argument, and the universal selector and the combinators count nothing.
     *
     * The same in calendar_scss_test, category_scss_test, competency_scss_test, competencyreport_scss_test and
     * link_buttons_scss_test: keep the five copies, and those of cores_dark_underline(), in step.
     *
     * @param string $selector One complex selector, no list.
     * @return int[]
     */
    private static function specificity(string $selector): array {
        $total = [0, 0, 0];
        while (preg_match('~:not\(([^()]*)\)~', $selector, $not)) {
            $inner = self::specificity($not[1]);
            foreach ($inner as $i => $count) {
                $total[$i] += $count;
            }
            $selector = str_replace($not[0], ' ', $selector);
        }
        $selector = (string) preg_replace('~\[[^\]]*\]~', ' .attr ', $selector);
        $total[0] += preg_match_all('~#[\w-]+~', $selector);
        $total[1] += preg_match_all('~\.[\w-]+|:(?!:)[\w-]+~', $selector);
        $total[2] += preg_match_all('/(?:^|[\s>+~])([a-z][\w-]*)/i', $selector);
        return $total;
    }

    /**
     * The weight of core's dark-mode underline of a region's links, read from core's stylesheet in either spelling 5.3
     * has shipped, as the heavier, today's selector weighs: the weight a theme rule must outweigh on any 5.3 core.
     *
     * Core's rule (theme/boost/scss/moodle/dark.scss) underlines the links of #page-header, #region-main and
     * #page-footer. Up to 5.3.1+ of 2026-11-17 it spared every .btn, at (1,6,1); from 5.3.1+ of 2026-12-03 it spares a
     * .btn but a .btn-link, and a .btn-icon, at (1,8,1), and underlines a button.btn-link at (1,7,1) as well.
     *
     * @param string $region The id core's rule names, with its '#'.
     * @return array The three counts of today's selector under that id, ids first: [1, 8, 1].
     */
    private function cores_dark_underline(string $region): array {
        global $CFG;
        $core = (string) file_get_contents($CFG->dirroot . '/theme/boost/scss/moodle/dark.scss');
        $old = 'a:not(.btn):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)';
        $new = 'a:not(.btn:not(.btn-link)):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)'
            . ':not(.btn-icon)';
        $spelt = [
            $old . " {\n            text-decoration: underline;",
            "a:not(.btn:not(.btn-link)),\n        button.btn-link {\n"
                . "            &:not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link):not(.btn-icon) {\n"
                . "                text-decoration: underline;",
        ];
        $this->assertTrue(
            str_contains($core, $spelt[0]) || str_contains($core, $spelt[1]),
            "Precondition: core's dark-mode underline of links, in one of the two spellings 5.3 has shipped."
        );
        $this->assertStringContainsString("    {$region},\n", $core, "Precondition: core's rule reaches {$region}.");

        $this->assertSame([0, 2, 0], self::specificity(':not(.btn:not(.btn-link))'), 'A nested :not() counts its argument.');
        $this->assertSame([1, 6, 1], self::specificity('[data-bs-theme="dark"] ' . $region . ' ' . $old));
        $cores = self::specificity('[data-bs-theme="dark"] ' . $region . ' ' . $new);
        $this->assertSame([1, 8, 1], $cores, 'The helper reads core\'s weight as a browser does.');
        return $cores;
    }

    /**
     * The rating view's cell keeps no underline in dark mode: its rule, nested under the root, outweighs core's
     * dark-mode underline of #region-main's links, read from core's stylesheet, by #page, the second id it sits under.
     *
     * @return void
     */
    public function test_the_rating_cell_outranks_cores_dark_underline(): void {
        $cores = $this->cores_dark_underline('#region-main');
        $nested = ':root[data-bs-theme="dark"] body.path-report-competency #page #region-main & a[href].dim-comp-classreport__cell';
        $this->assertMatchesRegularExpression(
            '~^\.dim-comp-rview \{.*^    ' . preg_quote($nested, '~') . ' \{\s*text-decoration: none;\s*\}~ms',
            $this->stylesheet()
        );
        $ours = self::specificity(str_replace('&', self::ROOT, $nested));
        $this->assertGreaterThan(0, $ours <=> $cores, 'The cell\'s rule must outweigh core\'s: ' . implode(',', $ours));
    }
}
