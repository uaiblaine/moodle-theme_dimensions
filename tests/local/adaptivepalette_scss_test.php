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
 * Theme Dimensions - Tests for the adaptive dark palette's Sass
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The colours scss/adaptivepalette.scss derives, compiled for brand colours across the range, read on every surface the
 * adaptive palette draws them on, the lifted card above all: it is the lightest, and a white surface the darkest.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class adaptivepalette_scss_test extends \advanced_testcase {
    /** @var array The inks that may stand on any surface, and the contrast each must reach. */
    private const INKS = [
        '--bs-gray-500' => 4.5,
        '--bs-gray-600' => 4.5,
        '--bs-gray-700' => 4.5,
        '--bs-link-color' => 4.5,
        '--bs-link-hover-color' => 7.0,
        '--bs-focus-ring-color' => 3.0,
        '--dim-ds-text-muted' => 4.5,
        '--dim-ds-text-subtle' => 3.0,
        '--dim-ds-text-heading' => 4.5,
        '--dim-ds-text-link' => 4.5,
        '--dim-ds-text-link-hover' => 7.0,
        '--dim-ds-text-success' => 4.5,
        '--dim-ds-border-strong' => 3.0,
        '--dim-ds-focus-ring' => 3.0,
        '--dim-ds-accent-rating' => 3.0,
        '--dimensions-favourite' => 3.0,
        '--dimensions-card-extra-icon' => 3.0,
    ];

    /**
     * Compiles the palette for a brand colour, and the surfaces it stands on.
     *
     * @param string $brand The brand colour.
     * @param string $before Sass written before the palette's files.
     * @return string The CSS.
     */
    private function compile(string $brand, string $before = ''): string {
        global $CFG;

        $scss = dirname(__DIR__, 2) . '/scss/';
        $post = (string) file_get_contents($scss . 'post.scss');
        preg_match_all('/^\$dim-ds-[a-z]+(?:-\d+)?: #[0-9a-f]{3,6};$/m', $post, $primitives);
        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss', $CFG->dirroot . '/theme/boost/scss']);
        return $compiler->compileString(
            '$prefix: bs-; $focus-ring-opacity: .75; $primary: ' . $brand . '; $dimensions-dark-palette: adaptive;' . $before
            . file_get_contents($scss . 'adaptivedark.scss')
            . '@import "functions"; @import "variables"; @import "variables-dark"; @import "maps"; @import "mixins";'
            . '@import "moodle/colour-mode"; $activity-icon-colors: (); @mixin recolor-icon($color, $opacity) {}'
            . implode("\n", $primitives[0])
            . file_get_contents($scss . 'adaptivepalette.scss')
            . '.surfaces { --page: #{$dark-surface-page}; --white: #{$dark-surface-raised}; '
            . '--secondary: #{$body-secondary-bg-dark}; --card: #{$dimensions-dark-card}; }'
        )->getCss();
    }

    /**
     * The custom properties of the first rule whose selector ends as given, or of the whole sheet.
     *
     * @param string $css The CSS.
     * @param string $selector The end of the selector, or '' for every rule.
     * @return array name => value, the first declaration of each.
     */
    private function properties(string $css, string $selector = ''): array {
        if ($selector !== '') {
            $this->assertSame(1, preg_match('~' . preg_quote($selector, '~') . ' \{([^}]*)\}~', $css, $rule), $selector);
            $css = $rule[1];
        }
        preg_match_all('/(--[a-z0-9-]+):\s*([^;}]+)/', $css, $found, PREG_SET_ORDER);
        $values = [];
        foreach ($found as [, $name, $value]) {
            $values[$name] ??= trim($value);
        }
        return $values;
    }

    /**
     * The channels of a compiled colour, 0..255, drawn over a ground when it is translucent.
     *
     * @param string $colour A hex or an rgba().
     * @param float[] $ground The ground's channels.
     * @return float[]
     */
    private function drawn(string $colour, array $ground = [0, 0, 0]): array {
        if (preg_match('/^rgba?\(([^)]+)\)$/', $colour, $matches)) {
            $parts = array_map('floatval', explode(',', $matches[1]));
            $alpha = $parts[3] ?? 1.0;
            return array_map(static fn(int $n): float => $parts[$n] * $alpha + $ground[$n] * (1 - $alpha), [0, 1, 2]);
        }
        $this->assertMatchesRegularExpression('/^#(?:[0-9a-f]{3}){1,2}$/', $colour);
        $hex = ltrim($colour, '#');
        $hex = strlen($hex) === 3 ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
        return array_map('floatval', array_map('hexdec', str_split($hex, 2)));
    }

    /**
     * WCAG 2 contrast of an ink on a ground.
     *
     * @param string $ground The ground.
     * @param string $ink The ink.
     * @return float
     */
    private function contrast(string $ground, string $ink): float {
        $luminance = static function (array $channels): float {
            $linear = array_map(static function (float $value): float {
                $value /= 255;
                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, $channels);
            return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        };
        $below = $this->drawn($ground);
        $pair = [$luminance($below), $luminance($this->drawn($ink, $below))];
        return (max($pair) + 0.05) / (min($pair) + 0.05);
    }

    /**
     * Brand colours across the range, the red and the violet whose inversion is a mid tone and the light ones whose
     * inversion is dark among them.
     *
     * @return array
     */
    public static function brands(): array {
        return [
            'core blue' => ['#0f6cbf'],
            'navy' => ['#070093'],
            'red' => ['#c91d1d'],
            'violet' => ['#731dc9'],
            'dark red' => ['#7a1f2b'],
            'mid grey' => ['#777777'],
            'light yellow' => ['#ffd54a'],
            'pale yellow' => ['#fff3b0'],
            'cyan' => ['#00e5ff'],
        ];
    }

    /**
     * Every ink reads on every surface, the card's included.
     *
     * @param string $brand The brand colour.
     */
    #[DataProvider('brands')]
    public function test_every_ink_reads_on_every_surface(string $brand): void {
        $css = $this->compile($brand);
        $values = $this->properties($css);
        $surfaces = $this->properties($css, '.surfaces');
        $this->assertSame($values['--dimensions-card-surface'], $surfaces['--card'], 'The card is the surface measured.');
        foreach ($surfaces as $name => $ground) {
            $this->assertLessThanOrEqual(
                $this->contrast('#000', $surfaces['--card']),
                $this->contrast('#000', $ground),
                "No surface is lighter than the card: {$name}."
            );
            foreach (self::INKS as $ink => $min) {
                $ratio = $this->contrast($ground, $values[$ink]);
                $this->assertGreaterThanOrEqual($min, $ratio, sprintf('%s %s on %s: %.2f', $ink, $values[$ink], $name, $ratio));
            }
        }
        $contrast = $this->contrast($values['--dimensions-card-track'], $values['--dimensions-card-fill']);
        $this->assertGreaterThanOrEqual(3.0, $contrast);
    }

    /**
     * A filled button's label reads on its fill, at rest and hovered, and an outline button's label and line on any
     * surface.
     *
     * @param string $brand The brand colour.
     */
    #[DataProvider('brands')]
    public function test_every_button_reads(string $brand): void {
        $css = $this->compile($brand);
        $card = $this->properties($css, '.surfaces')['--card'];
        foreach (['primary', 'success', 'danger'] as $tone) {
            $filled = $this->properties($css, '.btn-' . $tone);
            foreach (['', 'hover-', 'active-'] as $state) {
                $ratio = $this->contrast($filled["--bs-btn-{$state}bg"], $filled["--bs-btn-{$state}color"]);
                $this->assertGreaterThanOrEqual(4.5, $ratio, "{$tone} {$state}");
            }
            $outline = $this->properties($css, '.btn-outline-' . $tone);
            $this->assertGreaterThanOrEqual(4.5, $this->contrast($card, $outline['--bs-btn-color']), "outline {$tone}");
            $this->assertGreaterThanOrEqual(3.0, $this->contrast($card, $outline['--bs-btn-border-color']), "line {$tone}");
            $hover = $this->contrast($outline['--bs-btn-hover-bg'], $outline['--bs-btn-hover-color']);
            $this->assertGreaterThanOrEqual(4.5, $hover, "outline {$tone} hovered");
        }
        preg_match('/input:checked \+ \.mds-switch-control \.mds-switch-track \{\s*background-color: ([^;]+);/', $css, $switch);
        $this->assertGreaterThanOrEqual(3.0, $this->contrast($card, $switch[1]), 'The switch that is on.');
    }

    /**
     * The primary button is Boost Union's button colour when the site sets one, and the brand's otherwise; the outline
     * button keeps the brand's in both, as Boost Union leaves it.
     */
    public function test_the_primary_button_takes_boost_unions_button_colour(): void {
        $brand = $this->compile('#0f6cbf');
        $own = $this->compile('#0f6cbf', '$bu-button-brand-color: #2f8f2f;');
        $green = $this->compile('#2f8f2f');
        $fill = fn(string $css, string $name): string => $this->properties($css, $name)['--bs-btn-border-color'];

        $this->assertSame($fill($green, '.btn-primary'), $fill($own, '.btn-primary'));
        $this->assertNotSame($fill($brand, '.btn-primary'), $fill($own, '.btn-primary'), 'Control.');
        $this->assertSame($fill($brand, '.btn-outline-primary'), $fill($own, '.btn-outline-primary'));
    }

    /**
     * The brand navbar kept on a dark page is Boost Union's tint when there is one, and the brand colour otherwise.
     */
    public function test_the_navbar_keeps_its_tint(): void {
        $tinted = $this->compile('#0f6cbf', '$dimensions-navbar-tint: #123456;');
        $this->assertStringContainsString('--bu-navbar-bg: #123456;', $tinted);
        $this->assertStringContainsString('--bu-navbar-bg: rgba(var(--bs-primary-rgb), 1);', $this->compile('#0f6cbf'), 'Control.');
    }
}
