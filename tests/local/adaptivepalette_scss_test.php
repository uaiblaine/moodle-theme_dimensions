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
use PHPUnit\Framework\Attributes\TestWith;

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
     * @param string $palette The dark palette, adaptive or core.
     * @return string The CSS.
     */
    private function compile(string $brand, string $before = '', string $palette = 'adaptive'): string {
        global $CFG;

        $scss = dirname(__DIR__, 2) . '/scss/';
        $post = (string) file_get_contents($scss . 'post.scss');
        preg_match_all('/^\$dim-ds-[a-z]+(?:-\d+)?: #[0-9a-f]{3,6};$/m', $post, $primitives);
        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss', $CFG->dirroot . '/theme/boost/scss']);
        return $compiler->compileString(
            '$prefix: bs-; $focus-ring-opacity: .75; $primary: ' . $brand . ';'
            . '$dimensions-dark-palette: ' . $palette . ';' . $before
            . file_get_contents($scss . 'adaptivedark.scss')
            . '@import "functions"; @import "variables"; @import "variables-dark"; @import "maps"; @import "mixins";'
            . '@import "moodle/colour-mode"; $activity-icon-colors: (); @mixin recolor-icon($color, $opacity) {}'
            . implode("\n", $primitives[0])
            . file_get_contents($scss . 'adaptivepalette.scss')
            . file_get_contents($scss . 'darkrepairs.scss')
            . '.surfaces { --page: #{$dark-surface-page}; --white: #{$dark-surface-raised}; '
            . '--recessed: #{$dark-surface-recessed}; --secondary: #{$body-secondary-bg-dark}; '
            . ($palette === 'adaptive' ? '--card: #{$dimensions-dark-card}; ' : '') . '}'
            . '.rows { --primary: #{$primary-bg-subtle-dark}; --secondary: #{$secondary-bg-subtle-dark}; '
            . '--success: #{$success-bg-subtle-dark}; --info: #{$info-bg-subtle-dark}; '
            . '--warning: #{$warning-bg-subtle-dark}; --danger: #{$danger-bg-subtle-dark}; '
            . '--light: #{$body-tertiary-bg-dark}; }'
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
        // Sass prints these two by name when a function returns them.
        $colour = ['white' => '#fff', 'black' => '#000'][$colour] ?? $colour;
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

    /**
     * A table's lines read 2:1 on the page and its header stands apart from the rows, at least as core's dark palette has
     * them (1.98 and 1.19), whatever ground the table is on.
     *
     * The stripe is 5 % of the ink in both palettes, so the line is what tells two rows apart.
     */
    public function test_a_tables_rows_and_header_stand_apart(): void {
        $css = $this->compile('#0f6cbf');
        $surfaces = $this->properties($css, '.surfaces');
        foreach (['.table', '.generaltable'] as $table) {
            $selector = ':root[data-bs-theme="dark"] ' . $table;
            $this->assertMatchesRegularExpression('/' . preg_quote($selector, '/') . '(?:,[^{]*)?\s*\{/', $css);
        }
        $line = $this->properties($css, '.generaltable');
        $this->assertSame($line['--bs-border-color'], $line['--bs-table-border-color']);
        foreach (['--page', '--white'] as $ground) {
            $this->assertGreaterThanOrEqual(1.98, $this->contrast($surfaces[$ground], $line['--bs-border-color']), $ground);
        }
        $header = $this->contrast($surfaces['--white'], $surfaces['--recessed']);
        $this->assertGreaterThanOrEqual(1.19, $header, 'The header, on the rows of a report drawn on a white surface.');
    }

    /**
     * The brand colours under each dark palette.
     *
     * @return array
     */
    public static function palettes(): array {
        $cases = [];
        foreach (self::brands() + ['dark green' => ['#024600'], 'black' => ['#000000']] as $name => [$brand]) {
            $cases["{$name}, adaptive"] = [$brand, 'adaptive'];
            $cases["{$name}, core"] = [$brand, 'core'];
        }
        return $cases;
    }

    /**
     * A control the brand fills tells its state on every dark surface, and the mark on it reads, for any brand.
     *
     * @param string $brand The brand colour.
     * @param string $palette The dark palette.
     */
    #[DataProvider('palettes')]
    public function test_a_filled_control_reads_on_a_dark_page(string $brand, string $palette): void {
        $css = $this->compile($brand, '', $palette);
        $root = ':root[data-bs-theme="dark"] ';
        $rule = function (string $selector) use ($css, $root): array {
            $found = preg_match('/' . preg_quote($root . $selector, '/') . '(?:,[^{]*)?\s*\{([^}]*)\}/', $css, $body);
            $this->assertSame(1, $found, $selector);
            preg_match_all('/(-{0,2}[a-z-]+):\s*((?:url\("[^"]*"\)|[^;])+);/', $body[1], $pairs, PREG_SET_ORDER);
            return array_column($pairs, 2, 1);
        };
        $this->assertSame(1, preg_match('/accent-color: (#[0-9a-f]+|[a-z]+);/', $css, $accent));
        $bar = $rule('.progress-bar:not([class*="bg-"])');
        $fills = [
            'native' => $accent[1],
            'checked' => $rule('.form-check-input:checked')['background-color'],
            'checked edge' => $rule('.form-check-input:checked')['border-color'],
            'bar' => $bar['background-color'],
            'range' => $rule('.form-range:not(:disabled)::-webkit-slider-thumb')['background-color'],
            'range, Firefox' => $rule('.form-range:not(:disabled)::-moz-range-thumb')['background-color'],
            'range, pressed' => $rule('.form-range:not(:disabled)::-webkit-slider-thumb:active')['background-color'],
            'range, pressed, Firefox' => $rule('.form-range:not(:disabled)::-moz-range-thumb:active')['background-color'],
        ];
        $this->assertNotSame($fills['range'], $fills['range, pressed'], 'A pressed thumb shows it.');
        $this->assertNotSame($fills['range, Firefox'], $fills['range, pressed, Firefox'], 'A pressed thumb shows it.');
        $this->assertDoesNotMatchRegularExpression(
            '/\.form-range(?!:not\(:disabled\))/',
            $css,
            'A disabled range keeps the grey of Bootstrap.'
        );
        foreach ($this->properties($css, '.surfaces') as $surface => $ground) {
            foreach ($fills as $name => $fill) {
                $ratio = $this->contrast($ground, $fill);
                $this->assertGreaterThanOrEqual(3.0, $ratio, sprintf('%s %s on %s: %.2f', $name, $fill, $surface, $ratio));
            }
        }
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($bar['background-color'], $bar['color']), 'The amount.');

        $marks = [
            '.form-check-input:checked[type="checkbox"]' => 'stroke',
            '.form-check-input:checked[type="radio"]' => 'fill',
            '.form-check-input[type="checkbox"]:indeterminate' => 'stroke',
            '.form-switch .form-check-input:checked' => 'fill',
        ];
        foreach ($marks as $selector => $paint) {
            $image = rawurldecode(implode('', $rule($selector)));
            $this->assertSame(1, preg_match("/ {$paint}='(#[0-9a-f]{3,6})'/", $image, $mark), $selector);
            $this->assertGreaterThanOrEqual(4.5, $this->contrast($bar['background-color'], $mark[1]), $selector);
        }
        $this->assertSame('var(--dimensions-focus-ring)', $rule('.btn:focus-visible')['outline-color'] ?? '');
    }

    /**
     * The brands under each dark palette, and a chosen control colour just short of white, which a lighter step barely moves.
     *
     * @return array
     */
    public static function switches(): array {
        $chosen = '$dimensions-dark-control: #f7f7f7;';
        return self::palettes() + [
            'near white chosen, adaptive' => ['#0f6cbf', 'adaptive', $chosen],
            'near white chosen, core' => ['#0f6cbf', 'core', $chosen],
        ];
    }

    /**
     * The design system's switch that is on reads on every dark surface, its thumb reads on its track, and it shows a
     * hover on the control and on the input, core's edit switch's, for any brand, with a control colour chosen or not.
     *
     * @param string $brand The brand colour.
     * @param string $palette The dark palette.
     * @param string $before Sass written before the palette's files.
     */
    #[DataProvider('switches')]
    public function test_a_switch_that_is_on_reads_on_a_dark_page(string $brand, string $palette, string $before = ''): void {
        $css = $this->compile($brand, $before, $palette);
        $colour = function (string $selector) use ($css): string {
            $found = preg_match(
                '/' . preg_quote(':root[data-bs-theme="dark"] ' . $selector, '/')
                . '(?:,[^{]*)?\s*\{\s*background-color: ([^;]+);/',
                $css,
                $value
            );
            $this->assertSame(1, $found, $selector);
            return $value[1];
        };
        $on = '.mds-switch-input:checked' . ($palette === 'core' ? ':not(:disabled)' : '') . ' + .mds-switch-control ';
        $thumb = $colour($on . '.mds-switch-thumb');
        $hover = '.mds-switch-input:checked:not(:disabled)';
        $tracks = [
            'rest' => $colour($on . '.mds-switch-track'),
            'control hovered' => $colour($hover . ' + .mds-switch-control:hover .mds-switch-track'),
            'input hovered' => $colour($hover . ':hover + .mds-switch-control .mds-switch-track'),
        ];
        foreach ($tracks as $state => $track) {
            foreach ($this->properties($css, '.surfaces') as $surface => $ground) {
                $ratio = $this->contrast($ground, $track);
                $this->assertGreaterThanOrEqual(3.0, $ratio, sprintf('%s %s on %s: %.2f', $state, $track, $surface, $ratio));
            }
            $ratio = $this->contrast($track, $thumb);
            $this->assertGreaterThanOrEqual(3.0, $ratio, sprintf('The thumb %s on %s %s: %.2f', $thumb, $state, $track, $ratio));
        }
        // A step a person sees: a lighter one moves a track near the top of the scale by next to nothing.
        $step = $this->contrast($tracks['rest'], $tracks['control hovered']);
        $this->assertGreaterThanOrEqual(1.1, $step, "{$tracks['control hovered']} over {$tracks['rest']}");
        $this->assertSame($tracks['control hovered'], $tracks['input hovered']);
    }

    /**
     * An administrator's own colour fills the controls as it was chosen where it reads, and is lifted where it does not.
     *
     * @param string $palette The dark palette.
     */
    #[TestWith(['adaptive'])]
    #[TestWith(['core'])]
    public function test_a_chosen_control_colour_is_kept_or_lifted(string $palette): void {
        $fills = function (string $chosen) use ($palette): array {
            $css = $this->compile('#024600', $chosen === '' ? '' : "\$dimensions-dark-control: {$chosen};", $palette);
            $this->assertSame(1, preg_match('/accent-color: ([^;]+);/', $css, $accent));
            $card = $this->properties($css)['--dimensions-card-fill'] ?? '';
            $switch = preg_match(
                '/\.mds-switch-input:checked(?::not\(:disabled\))? \+ \.mds-switch-control \.mds-switch-track[^{]*\{\s*'
                . 'background-color: ([^;]+);/',
                $css,
                $track
            );
            $found = ['control' => $accent[1], 'card' => $card, 'switch' => $switch ? $track[1] : ''];
            return [$found, $this->properties($css, '.surfaces')];
        };

        [$chosen] = $fills('#03a51a');
        $this->assertSame(['control' => '#03a51a', 'card' => '#03a51a', 'switch' => '#03a51a'], $chosen);

        [$dark, $surfaces] = $fills('#024600');
        foreach ($dark as $name => $fill) {
            $this->assertNotSame('#024600', $fill, $name);
            foreach ($surfaces as $surface => $ground) {
                $this->assertGreaterThanOrEqual(3.0, $this->contrast($ground, $fill), "{$name} on {$surface}");
            }
        }

        [$derived] = $fills('');
        $this->assertNotContains('#03a51a', $derived, 'Control: nothing chosen.');
        if ($palette === 'core') {
            $this->assertSame('', $derived['card'], 'The one of post.scss.');
        }
        $this->assertSame($derived['control'], $derived['switch'], 'The switch takes the fill of the other controls.');
    }

    /**
     * A table's coloured row takes the mode's ink and ground, never Bootstrap's light tint with black text, and the
     * table's own line.
     *
     * @param string $palette The dark palette.
     */
    #[TestWith(['adaptive'])]
    #[TestWith(['core'])]
    public function test_a_coloured_row_takes_the_dark_pair(string $palette): void {
        $css = $this->compile('#0f6cbf', '', $palette);
        foreach (['primary', 'secondary', 'success', 'info', 'warning', 'danger'] as $tone) {
            $row = $this->properties($css, ':root[data-bs-theme="dark"] .table-' . $tone);
            $this->assertSame('var(--bs-border-color)', $row['--bs-table-border-color'] ?? '', $tone);
            foreach (['', 'striped-', 'active-', 'hover-'] as $state) {
                $this->assertSame("var(--bs-{$tone}-text-emphasis)", $row["--bs-table-{$state}color"], $tone . $state);
                $this->assertSame("var(--bs-{$tone}-bg-subtle)", $row["--bs-table-{$state}bg"], $tone . $state);
            }
        }
        $light = $this->properties($css, ':root[data-bs-theme="dark"] .table-light');
        $this->assertSame('var(--bs-body-color)', $light['--bs-table-color']);
        $this->assertSame('var(--bs-tertiary-bg)', $light['--bs-table-bg']);
        $this->assertSame('var(--bs-border-color)', $light['--bs-table-border-color'] ?? '');
    }

    /**
     * Inline code reads on a coloured row's dark ground, in core's colour for code in a table and in the literal that
     * stands in for it on a core without one.
     *
     * Core's colour for code on a light tint is the control: it is lost on these grounds, and only a selector of four
     * classes outweighs the two that set it (table-code.scss: three classes and two elements, two classes and one).
     *
     * @param string $brand The brand colour.
     * @param string $palette The dark palette.
     */
    #[DataProvider('palettes')]
    public function test_code_reads_on_a_coloured_row(string $brand, string $palette): void {
        global $CFG;

        // The preset's colour for code on a dark page, which Bootstrap's default is not.
        $css = $this->compile($brand, '@import "design-system"; $code-color-dark: $mds-color-pink-200;', $palette);
        $moodle = new \core_scss();
        $moodle->setImportPaths([$CFG->dirroot . '/theme/boost/scss']);
        $codes = $this->properties($moodle->compileString(
            '@import "design-system"; .code { --table: #{$mds-color-pink-100}; --tinted: #{$mds-color-pink-700}; }'
        )->getCss(), '.code');
        $values = $this->properties($css);
        foreach ($this->properties($css, '.rows') as $name => $ground) {
            $tone = ltrim($name, '-');
            $ground = $values["--bs-{$tone}-bg-subtle"] ?? $ground;
            $selector = ':root[data-bs-theme="dark"] .table > * :is(.table-' . $tone . ', .table-' . $tone . ' *)';
            $code = $this->properties($css, $selector)['--bs-code-color'] ?? '';
            $this->assertSame(1, preg_match('/^var\(--bs-table-code-color, (#[0-9a-f]{6})\)$/', $code, $literal), $code);
            $this->assertLessThan(4.5, $this->contrast($ground, $codes['--tinted']), "Control: {$tone}.");
            foreach ([$codes['--table'], $literal[1]] as $ink) {
                $ratio = $this->contrast($ground, $ink);
                $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('%s on %s %s: %.2f', $ink, $tone, $ground, $ratio));
            }
        }
    }
}
