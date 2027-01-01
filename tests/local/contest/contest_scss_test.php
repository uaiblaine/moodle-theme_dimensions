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
 * Theme Dimensions - The stylesheet of a selection's page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\category\branding;

/**
 * Compiles scss/contest.scss over the landing page's sheet and reads the rules it stands on.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class contest_scss_test extends \advanced_testcase {
    /** @var string Before every rule of the sheet. */
    private const ROOT = '.theme_dimensions-landing ';

    /**
     * The sheet, compiled with a brand colour, with the landing page's before it or alone.
     *
     * @param string $primary The brand colour.
     * @param bool $alone Whether to leave out what the landing page's sheet prints.
     * @return string
     */
    private static function compile(string $primary, bool $alone = false): string {
        global $CFG;
        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss']);
        $sheets = array_map(fn(string $name): string => file_get_contents(self::path($name)), ['landing', 'contest']);
        $head = '@import "functions"; @import "variables"; @import "variables-dark"; @import "maps"; @import "mixins";'
            . "\n\$primary: {$primary};\n";
        $compiler->append_raw_scss($head . ($alone ? $sheets[1] : implode("\n", $sheets)));
        return $compiler->to_css();
    }

    /**
     * Where a sheet is.
     *
     * @param string $name Its name.
     * @return string
     */
    private static function path(string $name): string {
        return dirname(__DIR__, 3) . "/scss/{$name}.scss";
    }

    /**
     * What a rule declares, outside every media query.
     *
     * @param string $css The compiled sheet.
     * @param string $selector The selector after the root's.
     * @return string
     */
    private function rule(string $css, string $selector): string {
        // A right-to-left page is marked on the root itself.
        $selector = str_starts_with($selector, '.dir-rtl ') ? trim(self::ROOT) . $selector : self::ROOT . $selector;
        $found = preg_match('~(?:^|\})\s*' . preg_quote($selector, '~') . '\s*\{([^}]*)\}~', $css, $match);
        $this->assertSame(1, $found, "No rule for {$selector}.");
        return $match[1];
    }

    /**
     * The value of a property of a rule.
     *
     * @param string $rule The rule.
     * @param string $property The property.
     * @return string
     */
    private function value(string $rule, string $property): string {
        $this->assertSame(1, preg_match('~(?:^|;)\s*' . preg_quote($property, '~') . ':\s*([^;]+)~', $rule, $match), $property);
        return trim($match[1]);
    }

    /**
     * Every rule belongs to the page, and none makes a change anywhere on it dear.
     */
    public function test_the_rules_stay_on_the_page(): void {
        $css = self::compile('#0f6cbf', true);
        preg_match_all('~([^{}]+)\{~', preg_replace('~/\*.*?\*/~s', '', $css), $found);
        $selectors = array_filter(array_map('trim', $found[1]), fn(string $text): bool => !str_starts_with($text, '@media'));
        $this->assertGreaterThan(50, count($selectors));
        foreach ($selectors as $selector) {
            foreach (preg_split('~,(?![^(]*\))~', $selector) as $one) {
                $this->assertMatchesRegularExpression(
                    '~^(?::root\[data-bs-theme="dark"\] body)?\.theme_dimensions-landing(?:\.dir-rtl)?\s~',
                    trim($one)
                );
            }
        }
        $source = preg_replace('~//.*$~m', '', file_get_contents(self::path('contest')));
        foreach ([':has(', '@container', '!important', 'position: sticky'] as $unwanted) {
            $this->assertStringNotContainsString($unwanted, $source);
        }
        // The colours are the brand's ground and the theme's tokens.
        $rules = preg_replace('~^\$dim-ds-green-400:.*$~m', '', $source);
        $this->assertDoesNotMatchRegularExpression('~#[0-9a-f]{3,8}\b~i', $rules);
    }

    /**
     * Brand colours.
     *
     * @return array
     */
    public static function brands(): array {
        return [
            'blue' => ['#0f6cbf'], 'amber' => ['#f0b400'], 'burgundy' => ['#7a1f2b'], 'navy' => ['#070093'],
            'magenta' => ['#d6006c'], 'fuchsia' => ['#ff00ff'], 'red' => ['#ff0000'],
        ];
    }

    /**
     * What is written on the banner reads on it, in the brand's ground and in the neutral one.
     *
     * @param string $primary The brand colour.
     */
    #[DataProvider('brands')]
    public function test_the_banner_reads(string $primary): void {
        $css = self::compile($primary);
        $stops = fn(string $rule): array => array_map(
            fn(string $stop): string => branding::hex($this->value($rule, "--dim-landing-{$stop}")),
            ['from', 'mid', 'to']
        );
        preg_match('~(?:^|\})\s*\.theme_dimensions-landing\s*\{([^}]*--dim-landing-from[^}]*)\}~', $css, $root);
        $kicker = branding::hex($this->value(
            $this->rule($css, '.dimensions-contest__hero .dimensions-landing__kicker'),
            'color'
        ));
        $neutral = $stops($this->rule($css, '.dimensions-contest__hero--stopped'));
        foreach ([$stops($root[1]), $neutral] as [$from, $mid, $to]) {
            $this->assertGreaterThanOrEqual(branding::FLOOR, branding::contrast('#ffffff', $to));
            foreach ([$from, $mid] as $ground) {
                $this->assertGreaterThanOrEqual(branding::FLOOR, branding::contrast($kicker, $ground));
                // The chip and the button are white, with a stop of the ground as their ink.
                $this->assertGreaterThanOrEqual(branding::FLOOR, branding::contrast('#ffffff', $ground));
            }
        }
        $mirrored = $this->rule($css, '.dir-rtl .dimensions-contest__hero .dimensions-landing__kicker');
        $this->assertSame('var(--dim-ds-text-inverse)', $this->value($mirrored, 'color'));
        $this->assertNotSame($stops($root[1]), $neutral, 'A selection that does not go on has a ground of its own.');
    }

    /**
     * The card is first in the document and at the right on a wide screen, and stays with the top.
     */
    public function test_where_the_card_goes(): void {
        $css = self::compile('#0f6cbf', true);
        $this->assertSame('column', $this->value($this->rule($css, '.dimensions-contest__top'), 'flex-direction'));
        $card = $this->rule($css, '.dimensions-contest__top .dimensions-contest__card');
        $this->assertSame('relative', $this->value($card, 'position'));
        $wide = substr($css, (int) strrpos($css, '@media (min-width: 992px)'));
        $this->assertMatchesRegularExpression('~\.dimensions-contest__top\s*\{\s*flex-direction: row~', $wide);
        $this->assertMatchesRegularExpression('~\.dimensions-contest__aside\s*\{[^}]*order: 1~', $wide);
    }

    /**
     * The kinds and the states take a ground and its ink from one triple.
     */
    public function test_the_labels_take_a_whole_triple(): void {
        $css = self::compile('#0f6cbf', true);
        $families = ['brand' => 'tint', 'warning' => 'tint', 'success' => 'tint', 'info' => 'tint', 'danger' => 'tint'];
        foreach ($families + ['open' => 'bg', 'scheduled' => 'bg', 'pending' => 'bg'] as $tone => $ground) {
            $rule = $this->rule($css, ".dimensions-contest__status--{$tone}");
            $prefix = '--dimensions-' . ($ground === 'bg' ? 'state-' : '') . $tone;
            $this->assertSame("var({$prefix}-{$ground})", $this->value($rule, 'background'));
            $this->assertSame("var({$prefix}-ink)", $this->value($rule, 'color'));
            $this->assertSame("var({$prefix}-edge)", $this->value($rule, 'border-color'));
        }
    }
}
