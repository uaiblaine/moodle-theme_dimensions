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
     * @param string $between Sass compiled between Bootstrap's and the palette's own rules, where Boost Union's stand.
     * @return string The CSS.
     */
    private function compile(string $brand, string $before = '', string $palette = 'adaptive', string $between = ''): string {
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
            . '@import "moodle/colour-mode"; $activity-icon-colors: () !default; '
            . '@mixin recolor-icon($color, $opacity) { --recoloured: #{$color}; }'
            . implode("\n", $primitives[0])
            . $between
            . file_get_contents($scss . 'adaptivepalette.scss')
            . file_get_contents($scss . 'darkrepairs.scss')
            . '.surfaces { --page: #{$dark-surface-page}; --white: #{$dark-surface-raised}; '
            . '--recessed: #{$dark-surface-recessed}; --secondary: #{$body-secondary-bg-dark}; '
            . ($palette === 'adaptive' ? '--card: #{$dimensions-dark-card}; ' : '') . '}'
            . '.rows { --primary: #{$primary-bg-subtle-dark}; --secondary: #{$secondary-bg-subtle-dark}; '
            . '--success: #{$success-bg-subtle-dark}; --info: #{$info-bg-subtle-dark}; '
            . '--warning: #{$warning-bg-subtle-dark}; --danger: #{$danger-bg-subtle-dark}; '
            . '--light: #{$body-tertiary-bg-dark}; }'
            . '.body { --ink: #{$body-color-dark}; }'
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
     * The options of an unanswered question stay empty: of the controls in an indeterminate state, only a checkbox is filled.
     *
     * A radio button matches :indeterminate while no button of its group is checked.
     *
     * @param string $palette The dark palette.
     */
    #[TestWith(['adaptive'])]
    #[TestWith(['core'])]
    public function test_an_unanswered_radio_button_is_not_filled(string $palette): void {
        $css = $this->compile('#0f6cbf', '', $palette);
        $this->assertSame(1, preg_match('/accent-color: ([^;]+);/', $css, $accent));
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER);
        $painted = '';
        foreach ($rules as [, $selectors, $body]) {
            foreach (explode(',', $selectors) as $selector) {
                if (str_contains($selector, ':indeterminate')) {
                    $this->assertStringContainsString('[type="checkbox"]', $selector);
                    $painted .= $body;
                }
            }
        }
        foreach (['background-color', 'border-color'] as $property) {
            $this->assertStringContainsString("{$property}: {$accent[1]};", $painted, 'A checkbox keeps the fill of a ticked one.');
        }
    }

    /**
     * The colour of a filled control, of the card's progress and of the design system's switch that is on.
     *
     * @param string $before Sass written before the palette's files.
     * @param string $palette The dark palette.
     * @return array The three fills by name, '' for one the sheet does not draw, and the surfaces.
     */
    private function control_fills(string $before, string $palette): array {
        $css = $this->compile('#024600', $before, $palette);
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
        $fills = fn(string $chosen): array => $this->control_fills(
            $chosen === '' ? '' : "\$dimensions-dark-control: {$chosen};",
            $palette
        );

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
     * Without a control colour, Boost Union's dark brand colour fills the controls, lifted where it does not read; with one,
     * it changes nothing in them.
     *
     * @param string $palette The dark palette.
     */
    #[TestWith(['adaptive'])]
    #[TestWith(['core'])]
    public function test_the_controls_fall_back_to_the_dark_brand(string $palette): void {
        $all = static fn(string $colour): array => ['control' => $colour, 'card' => $colour, 'switch' => $colour];

        [$both] = $this->control_fills('$dimensions-dark-control: #03a51a; $bu-brandcolor-darkmode: #8ab4f8;', $palette);
        $this->assertSame($all('#03a51a'), $both, 'The control colour wins.');

        [$brand] = $this->control_fills('$bu-brandcolor-darkmode: #8ab4f8;', $palette);
        $this->assertSame($all('#8ab4f8'), $brand, 'The dark brand, as it was chosen.');

        [$dark, $surfaces] = $this->control_fills('$bu-brandcolor-darkmode: #7a1010;', $palette);
        foreach ($dark as $name => $fill) {
            $this->assert_same_hue('#7a1010', $fill, $name);
            foreach ($surfaces as $surface => $ground) {
                $this->assertGreaterThanOrEqual(3.0, $this->contrast($ground, $fill), "{$name} on {$surface}");
            }
        }

        [$derived] = $this->control_fills('', $palette);
        $this->assertNotContains('#8ab4f8', $derived, 'Control: neither is set.');
        $this->assert_same_hue('#024600', $derived['control'], 'Control: the light brand, green.');
    }

    /**
     * The Sass Boost Union's pre SCSS writes for dark colours that are set.
     *
     * @param array $colours Role => colour: brand, link, button, a Bootstrap colour or content, an activity's purpose.
     * @return string
     */
    private function chosen(array $colours): string {
        $scss = '$activity-icon-colors: ("assessment": #eb66a2, "content": #399be2);';
        $variables = [
            'brand' => 'bu-brandcolor-darkmode',
            'link' => 'bu-linkcolor-darkmode',
            'button' => 'bu-button-brand-color-darkmode',
        ];
        foreach (array_intersect_key($variables, $colours) as $role => $variable) {
            $scss .= "\${$variable}: {$colours[$role]};";
        }
        $map = static function (array $names) use ($colours): string {
            $pairs = [];
            foreach (array_intersect_key($colours, array_flip($names)) as $name => $colour) {
                $pairs[] = "\"{$name}\": {$colour}";
            }
            return '(' . implode(', ', $pairs) . ')';
        };
        return $scss . '$bu-bootstrapcolors-darkmode: ' . $map(['success', 'info', 'warning', 'danger']) . ';'
            . '$bu-activity-icon-colors-darkmode: ' . $map(['content']) . ';';
    }

    /**
     * What each role a dark colour can be set for compiles to.
     *
     * @param string $css The CSS.
     * @return array Name => colour.
     */
    private function roles(string $css): array {
        $root = $this->properties($css);
        $icon = $this->properties($css, '.activityiconcontainer.content:not(.isbranded) .icon:not(.nofilter)');
        $roles = [
            'link' => $root['--bs-link-color'],
            'link hover' => $root['--bs-link-hover-color'],
            'ring' => $root['--bs-focus-ring-color'],
            'card icon' => $root['--dimensions-card-extra-icon'],
            'subtle' => $root['--subtle-primary'],
            'subtle strong' => $root['--subtle-primary-1'],
            'activity' => $root['--activitycontent'],
            'activity filter' => $icon['--recoloured'],
        ];
        foreach (['primary', 'success', 'info', 'warning', 'danger'] as $tone) {
            $roles["{$tone} ink"] = $root["--bs-{$tone}-text-emphasis"];
            $roles["{$tone} tint"] = $root["--bs-{$tone}-bg-subtle"];
            $roles["{$tone} line"] = $root["--bs-{$tone}-border-subtle"];
        }
        foreach (['primary', 'success', 'danger'] as $tone) {
            $roles["{$tone} fill"] = $this->properties($css, '.btn-' . $tone)['--bs-btn-bg'];
            $roles["{$tone} outline"] = $this->properties($css, '.btn-outline-' . $tone)['--bs-btn-color'];
        }
        return $roles;
    }

    /**
     * The hue of a colour in degrees, its opacity aside.
     *
     * @param string $colour A hex or an rgba().
     * @return float
     */
    private function hue(string $colour): float {
        [$red, $green, $blue] = $this->drawn(preg_replace('/^rgba\((.+),[^,]+\)$/', 'rgb($1)', $colour));
        $range = max($red, $green, $blue) - min($red, $green, $blue);
        $this->assertGreaterThan(0.0, $range, "{$colour} has a hue.");
        return match (max($red, $green, $blue)) {
            $red => fmod(60 * ($green - $blue) / $range + 360, 360),
            $green => 60 * ($blue - $red) / $range + 120,
            $blue => 60 * ($red - $green) / $range + 240,
        };
    }

    /**
     * Asserts that two colours share a hue, but for the rounding of their channels.
     *
     * @param string $expected A colour.
     * @param string $actual Another.
     * @param string $message What is compared.
     */
    private function assert_same_hue(string $expected, string $actual, string $message): void {
        $apart = abs($this->hue($expected) - $this->hue($actual));
        $this->assertLessThan(8.0, min($apart, 360 - $apart), "{$message}: {$actual} keeps the hue of {$expected}.");
    }

    /**
     * A dark colour set in Boost Union that reads is the colour drawn, in every role the palette derives one for.
     */
    public function test_a_chosen_dark_colour_that_reads_is_drawn_as_it_is(): void {
        $colours = [
            'brand' => '#8ab4f8', 'link' => '#f5ccff', 'button' => '#ffd27a', 'success' => '#81c995', 'info' => '#78d9ec',
            'warning' => '#fdd663', 'danger' => '#f6aea9', 'content' => '#c58af9',
        ];
        $expected = [
            'link' => '#f5ccff', 'link hover' => '#f5ccff', 'ring' => 'rgba(138, 180, 248, 0.75)', 'card icon' => '#8ab4f8',
            'subtle' => 'rgba(138, 180, 248, 0.1)', 'subtle strong' => 'rgba(138, 180, 248, 0.4)',
            'activity' => '#c58af9', 'activity filter' => '#c58af9',
            'primary ink' => '#8ab4f8', 'success ink' => '#81c995', 'info ink' => '#78d9ec', 'warning ink' => '#fdd663',
            'danger ink' => '#f6aea9', 'primary fill' => '#ffd27a', 'primary outline' => '#8ab4f8', 'success fill' => '#81c995',
            'success outline' => '#81c995', 'danger fill' => '#f6aea9', 'danger outline' => '#f6aea9',
        ];
        $css = $this->compile('#024600', $this->chosen($colours));
        $drawn = $this->roles($css);
        $derived = $this->roles($this->compile('#024600', $this->chosen([])));
        foreach ($expected as $role => $colour) {
            $this->assertSame($colour, $drawn[$role], $role);
            $this->assertNotSame($colour, $derived[$role], "Control: {$role} with no dark colour set.");
        }
        $this->assertStringContainsString('--bs-link-color-rgb: 245, 204, 255;', $css);
        $this->assertStringContainsString('--bs-link-hover-color-rgb: 245, 204, 255;', $css);
    }

    /**
     * Dark colours that do not read on the adaptive surfaces: two that sink into them, and one that reads on its own tint
     * and not on the card.
     *
     * @return array
     */
    public static function sinking(): array {
        return [
            'dark red' => ['#7a1010'],
            'near-black' => ['#0a0a12'],
            'mid blue' => ['#6c94dc'],
        ];
    }

    /**
     * A chosen dark colour that does not read is lifted to its role's contrast on every surface, and keeps its hue, as do the
     * tint and the line of its tone.
     *
     * @param string $colour The colour set for every role.
     */
    #[DataProvider('sinking')]
    public function test_a_chosen_dark_colour_that_sinks_is_lifted(string $colour): void {
        $roles = array_fill_keys(
            ['brand', 'link', 'button', 'success', 'info', 'warning', 'danger', 'content'],
            $colour
        );
        $css = $this->compile('#024600', $this->chosen($roles));
        $surfaces = $this->properties($css, '.surfaces');
        $drawn = $this->roles($css);
        foreach ($drawn as $role => $value) {
            $this->assert_same_hue($colour, $value, $role);
        }

        $floors = ['link' => 4.5, 'link hover' => 7.0, 'ring' => 3.0, 'card icon' => 3.0];
        foreach (['primary', 'success', 'info', 'warning', 'danger'] as $tone) {
            $floors["{$tone} ink"] = 4.5;
            $ratio = $this->contrast($drawn["{$tone} tint"], $drawn["{$tone} ink"]);
            $this->assertGreaterThanOrEqual(4.5, $ratio, "{$tone} ink on its tint");
        }
        foreach (['primary', 'success', 'danger'] as $tone) {
            $floors["{$tone} outline"] = 4.5;
            $label = $this->properties($css, '.btn-' . $tone)['--bs-btn-color'];
            $this->assertGreaterThanOrEqual(4.5, $this->contrast($drawn["{$tone} fill"], $label), "{$tone} label");
        }
        foreach ($floors as $role => $min) {
            foreach ($surfaces as $surface => $ground) {
                $ratio = $this->contrast($ground, $drawn[$role]);
                $this->assertGreaterThanOrEqual($min, $ratio, sprintf('%s %s on %s: %.2f', $role, $drawn[$role], $surface, $ratio));
            }
        }
        foreach (['activity', 'activity filter'] as $role) {
            $this->assertGreaterThanOrEqual(3.0, $this->contrast($surfaces['--page'], $drawn[$role]), $role);
        }
    }

    /**
     * What Boost Union compiles for its dark colours, out of its own sheet.
     *
     * @return string
     */
    private function boost_unions_dark_rules(): string {
        global $CFG;

        $sheet = (string) file_get_contents($CFG->dirroot . '/theme/boost_union/scss/boost_union/post.scss');
        $from = strpos($sheet, '@mixin bu-darkmode-hued-color');
        $to = strpos($sheet, ' * Setting: Navbar color');
        $this->assertNotFalse($from);
        $this->assertNotFalse($to);
        $rules = substr($sheet, $from, $to - $from);
        return substr($rules, 0, (int) strrpos($rules, '/*'));
    }

    /**
     * The colours of a text that Boost Union writes itself read on every surface as well: the design system's tokens, which
     * the theme may not declare, and the text utilities.
     *
     * @param string $colour The colour set for every role.
     */
    #[DataProvider('sinking')]
    #[DataProvider('translucent')]
    public function test_the_inks_boost_union_writes_read(string $colour): void {
        $roles = array_fill_keys(['brand', 'link', 'success', 'info', 'warning', 'danger'], $colour);
        $css = $this->compile('#024600', $this->chosen($roles), 'adaptive', $this->boost_unions_dark_rules());
        $surfaces = $this->properties($css, '.surfaces');
        preg_match_all('/(--mds-text-(?:link-primary|feedback|danger)[a-z-]*): ([^;]+);/', $css, $tokens, PREG_SET_ORDER);
        $inks = array_map(static fn(array $token): array => [$token[1], $token[2]], $tokens);
        $this->assertCount(11, $inks, 'Two of a link by two settings, five of feedback and two of danger.');
        foreach (['primary', 'success', 'info', 'warning', 'danger'] as $tone) {
            $utility = $this->properties($css, ':root[data-bs-theme="dark"] .text-' . $tone);
            $inks[] = [".text-{$tone}", 'rgb(' . $utility["--bs-{$tone}-rgb"] . ')'];
        }
        foreach ($surfaces as $surface => $ground) {
            foreach ($inks as [$name, $ink]) {
                $ratio = $this->contrast($ground, $ink);
                $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('%s %s on %s: %.2f', $name, $ink, $surface, $ratio));
            }
        }
    }

    /**
     * A text utility reads on every surface for a site that set no dark colour.
     *
     * @param string $brand The brand colour.
     */
    #[DataProvider('brands')]
    public function test_a_derived_text_utility_reads(string $brand): void {
        $css = $this->compile($brand);
        foreach (['primary', 'success', 'info', 'warning', 'danger'] as $tone) {
            $ink = 'rgb(' . $this->properties($css, ':root[data-bs-theme="dark"] .text-' . $tone)["--bs-{$tone}-rgb"] . ')';
            foreach ($this->properties($css, '.surfaces') as $surface => $ground) {
                $ratio = $this->contrast($ground, $ink);
                $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('%s %s on %s: %.2f', $tone, $ink, $surface, $ratio));
            }
        }
    }

    /**
     * See-through colours that Boost Union's settings take.
     *
     * @return array
     */
    public static function translucent(): array {
        return [
            'half red' => ['rgba(200, 30, 30, .5)'],
            'a trace of blue' => ['hsla(210, 80%, 60%, 0.1)'],
        ];
    }

    /**
     * A see-through colour is lifted as it is seen: every ink but the focus ring's, whose opacity is the theme's, is opaque and
     * reads.
     *
     * @param string $colour The colour set for every role.
     */
    #[DataProvider('translucent')]
    public function test_a_see_through_dark_colour_is_lifted_as_it_is_seen(string $colour): void {
        $roles = array_fill_keys(
            ['brand', 'link', 'button', 'success', 'info', 'warning', 'danger', 'content'],
            $colour
        );
        $css = $this->compile('#024600', $this->chosen($roles));
        $surfaces = $this->properties($css, '.surfaces');
        $drawn = $this->roles($css);
        $this->assertStringContainsString('0.75)', $drawn['ring'], 'The opacity of the ring is kept.');
        $floors = [
            'link' => 4.5, 'link hover' => 7.0, 'ring' => 3.0, 'card icon' => 3.0, 'primary ink' => 4.5, 'success ink' => 4.5,
            'info ink' => 4.5, 'warning ink' => 4.5, 'danger ink' => 4.5, 'primary outline' => 4.5, 'success outline' => 4.5,
            'danger outline' => 4.5,
        ];
        foreach ($floors as $role => $min) {
            foreach ($surfaces as $surface => $ground) {
                $ratio = $this->contrast($ground, $drawn[$role]);
                $this->assertGreaterThanOrEqual($min, $ratio, sprintf('%s %s on %s: %.2f', $role, $drawn[$role], $surface, $ratio));
            }
        }
        $this->assertGreaterThanOrEqual(3.0, $this->contrast($surfaces['--page'], $drawn['activity']), 'The icon.');
        foreach (['adaptive', 'core'] as $palette) {
            [$fills, $grounds] = $this->control_fills("\$bu-brandcolor-darkmode: {$colour};", $palette);
            foreach ($grounds as $surface => $ground) {
                $this->assertGreaterThanOrEqual(3.0, $this->contrast($ground, $fills['control']), "{$palette} on {$surface}");
            }
        }
    }

    /**
     * Values the colour settings of core and of Boost Union take and Sass has no colour for, or none that is seen: they read
     * as unset.
     *
     * @return array
     */
    public static function unusable(): array {
        return [
            'transparent' => ['transparent'],
            'no opacity' => ['rgba(10, 20, 30, 0)'],
            'a word of CSS' => ['currentColor'],
            'inherited' => ['inherit'],
            'no channels' => ['rgb(,,)'],
        ];
    }

    /**
     * A dark colour that cannot be used compiles to what the palette derives, Boost Union's own rules included.
     *
     * @param string $value The value stored for every role.
     */
    #[DataProvider('unusable')]
    public function test_an_unusable_dark_colour_reads_as_unset(string $value): void {
        $all = ['brand', 'link', 'button', 'success', 'info', 'warning', 'danger', 'content'];
        $chosen = $this->chosen(array_fill_keys($all, $value));
        $this->assertSame($this->compile('#024600', $this->chosen([])), $this->compile('#024600', $chosen));
        $css = $this->compile('#024600', $chosen, 'adaptive', $this->boost_unions_dark_rules());
        $this->assertDoesNotMatchRegularExpression('/--mds-[a-z-]+: ' . preg_quote($value, '/') . ';/i', $css);
        $this->assertSame(1, preg_match('/--mds-text-link-primary-default: ([^;]+);/', $css, $link));
        $card = $this->properties($css, '.surfaces')['--card'];
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($card, $link[1]), 'The link of the design system.');
    }

    /**
     * An opacity over 1, which the settings take in hsla(), is the opaque colour a browser reads, and compiles.
     *
     * Sass prints such a colour and throws when it mixes it, which takes the whole sheet down.
     */
    public function test_an_opacity_over_one_is_opaque(): void {
        $all = ['brand', 'link', 'button', 'success', 'info', 'warning', 'danger', 'content'];
        $colours = fn(string $value): string => $this->chosen(array_fill_keys($all, $value));
        $rules = $this->boost_unions_dark_rules();
        $opaque = $this->compile('#024600', $colours('hsl(210, 80%, 70%)'), 'adaptive', $rules);
        foreach (['2', '9.9'] as $opacity) {
            $over = $this->compile('#024600', $colours("hsla(210, 80%, 70%, {$opacity})"), 'adaptive', $rules);
            $this->assertSame($opaque, $over, $opacity);
        }

        $icon = '$activity-icon-colors: ("content": %s);';
        $this->assertSame(
            $this->compile('#024600', sprintf($icon, 'hsl(210, 80%, 30%)')),
            $this->compile('#024600', sprintf($icon, 'hsla(210, 80%, 30%, 2)')),
            'The light colour of an activity.'
        );
    }

    /**
     * The dark brand colour is the links' and the primary button's too, unless they have a light colour of their own: theirs
     * is then derived from that one.
     */
    public function test_the_dark_brand_reaches_only_what_follows_the_brand(): void {
        $brand = $this->chosen(['brand' => '#a7c7fa']);
        $follows = $this->roles($this->compile('#024600', $brand));
        $this->assertSame('#a7c7fa', $follows['link']);
        $this->assertSame('#a7c7fa', $follows['primary fill']);

        $own = '$link-color: #a02020; $bu-linkcolor-configured: true; $bu-button-brand-color: #a05a00;';
        $kept = $this->roles($this->compile('#024600', $own . $brand));
        $derived = $this->roles($this->compile('#024600', $own . $this->chosen([])));
        foreach (['link', 'link hover', 'primary fill'] as $role) {
            $this->assertSame($derived[$role], $kept[$role], $role);
        }
        $this->assertSame('#a7c7fa', $kept['primary ink'], 'Control: the brand colour is set.');
        $this->assertSame('#a7c7fa', $kept['primary outline'], 'The outline button is the brand\'s.');
    }

    /**
     * A role with no dark colour set is derived as if none were: one colour moves its own role alone, and Boost Union's empty
     * maps, which it always writes, move nothing.
     */
    public function test_a_role_without_a_chosen_colour_is_derived(): void {
        $none = $this->compile('#0f6cbf', $this->chosen([]));
        $before = $this->roles($none);
        $after = $this->roles($this->compile('#0f6cbf', $this->chosen(['success' => '#f5ccff'])));
        $moved = ['success ink', 'success tint', 'success line', 'success fill', 'success outline'];
        $this->assertEqualsCanonicalizing($moved, array_keys(array_diff_assoc($after, $before)));

        $icons = '$activity-icon-colors: ("assessment": #eb66a2, "content": #399be2);';
        $this->assertSame($this->compile('#0f6cbf', $icons), $none);
    }

    /**
     * What stands on a fill that is light in both modes takes the ink that reads on it: a button, and whatever asks for a dark
     * ink inside a surface that goes dark.
     *
     * The page's ink is the control: a button takes it, and it is lost on the two light fills. A container on such a fill
     * keeps it, because what the container holds can be dark, and so does the interactive video, whose own fill is dark.
     *
     * @param string $palette The dark palette.
     * @param string $secondary The secondary colour.
     * @param string $warning The warning colour.
     * @param bool $light Whether the two are light enough to lose the page's ink.
     */
    #[TestWith(['adaptive', '#ced4da', '#f0ad4e', true])]
    #[TestWith(['core', '#ced4da', '#f0ad4e', true])]
    #[TestWith(['adaptive', '#343a40', '#5c3c00', false])]
    public function test_an_ink_reads_on_a_fill_that_stays_light(
        string $palette,
        string $secondary,
        string $warning,
        bool $light
    ): void {
        // Boost Union extends .btn, which copies every selector that names it.
        $extend = '.btn { display: block; } .collapseexpand { @extend .btn; }';
        $css = $this->compile('#0f6cbf', "\$secondary: {$secondary}; \$warning: {$warning}; {$extend}", $palette);
        $body = $this->properties($css, '.body')['--ink'];
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', preg_replace('~/\*.*?\*/~s', '', $css), $rules, PREG_SET_ORDER);
        $video = ':not(.path-mod-interactivevideo [role="main"] *):not(.path-mod-interactivevideo .modal *)';
        $inks = [];
        foreach ($rules as [, $selectors, $declarations]) {
            if (preg_match('/\.bg-(?:secondary|warning)(?![a-z-])/', $selectors)) {
                $copies = explode(',', $selectors);
                $selector = array_shift($copies);
                $this->assertCount(str_contains($selector, '.btn') ? 1 : 0, $copies, $selectors);
                foreach ($copies as $copy) {
                    $this->assertSame(substr_count($selector, $video), substr_count($copy, $video), "Garbled: {$copy}");
                }
                $this->assertSame(1, preg_match('/^\s*(?:color|--bs-dark-rgb): ([^;]+);\s*$/', $declarations, $ink), $selector);
                $inks[trim($selector)] = str_contains($ink[1], ',') ? "rgb({$ink[1]})" : $ink[1];
            }
        }
        $root = ':root[data-bs-theme="dark"] ';
        $elements = ["{$root}.btn", "{$root}.text-dark"];
        $this->assertEqualsCanonicalizing(
            [...array_map(static fn(string $element): string => "{$element}.bg-secondary{$video}", $elements),
                ...array_map(static fn(string $element): string => "{$element}.bg-warning", $elements)],
            array_keys($inks),
            'A button or a dark ink, never a container, and never where the interactive video darkens the fill.'
        );
        foreach (["bg-secondary{$video}" => $secondary, 'bg-warning' => $warning] as $name => $fill) {
            $this->assertSame($light, $this->contrast($fill, $body) < 3.0, "Control: the page's ink on {$name}.");
            $ratio = $this->contrast($fill, $inks["{$root}.btn.{$name}"]);
            $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('A button on %s: %.2f', $name, $ratio));
            if ($light) {
                $ratio = $this->contrast($fill, $inks["{$root}.text-dark.{$name}"]);
                $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('A dark ink on %s: %.2f', $name, $ratio));
            }
        }
    }

    /**
     * The icon buttons of Boost Union's course header keep the page's ink: Boost Union repaints their light fill with a grey
     * that goes dark.
     *
     * Its rule is the premise, read from its own sheet, and the ink of a button on the fill they name is the control.
     *
     * @param string $palette The dark palette.
     */
    #[TestWith(['adaptive'])]
    #[TestWith(['core'])]
    public function test_the_icons_of_the_course_header_read(string $palette): void {
        global $CFG;

        $sheet = (string) file_get_contents($CFG->dirroot . '/theme/boost_union/scss/boost_union/post.scss');
        $header = substr($sheet, (int) strpos($sheet, '#bucourseheader {'));
        $repainted = '/\.popupbutton,\s*\.courseheaderediticon a \{[^}]*'
            . 'background-color: var\(--#\{\$prefix\}gray-200\) !important/';
        $this->assertMatchesRegularExpression($repainted, $header);

        $css = $this->compile('#0f6cbf', '$secondary: #ced4da;', $palette);
        $rule = '/' . preg_quote(':root[data-bs-theme="dark"] #bucourseheader .popupbutton', '/') . ',\s*'
            . preg_quote(':root[data-bs-theme="dark"] #bucourseheader .courseheaderediticon a', '/')
            . ' \{\s*color: var\(--bs-body-color\);/';
        $this->assertMatchesRegularExpression($rule, $css);

        // The dark mode's gray-200 is the recessed surface.
        $ground = $this->properties($css, '.surfaces')['--recessed'];
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($ground, $this->properties($css, '.body')['--ink']));
        $this->assertSame(1, preg_match('/\.btn\.bg-secondary[^{]*\{\s*color: ([^;]+);/', $css, $button));
        $this->assertLessThan(3.0, $this->contrast($ground, $button[1]), 'Control: the ink of the fill they name.');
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

    /**
     * The links that switch the phase of a Workshop take the ink of their cell, which core paints light in both modes.
     *
     * Core's own colours are the premise: the day the board follows the mode this fails, and the rule can go.
     *
     * @param string $palette The dark palette.
     */
    #[TestWith(['adaptive'])]
    #[TestWith(['core'])]
    public function test_the_links_of_the_workshops_phases_read(string $palette): void {
        global $CFG;
        $core = (string) file_get_contents($CFG->dirroot . '/mod/workshop/styles.css');
        $this->assertSame(1, preg_match('~\n\.path-mod-workshop \.userplan dt \{([^}]*)\}~', $core, $cell));
        $this->assertSame(1, preg_match('~\bbackground-color: (#[0-9a-f]{6});~', $cell[1], $ground));
        $this->assertSame(1, preg_match('~(?<!-)\bcolor: (#[0-9a-f]{6});~', $cell[1], $ink));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($ground[1], $ink[1]), 'The ink core gives the cell reads on it.');

        $rule = preg_quote(':root[data-bs-theme="dark"] .path-mod-workshop .userplan dt a', '~') . ' \{\s*color: inherit;\s*\}';
        $this->assertMatchesRegularExpression("~{$rule}~", $this->compile('#0f6cbf', '', $palette));
    }
}
