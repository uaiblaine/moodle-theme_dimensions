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
 * The functions of scss/adaptivedark.scss, compiled with core's compiler, against what Safari 27.3's Adaptive Dark Mode
 * painted for the same light colours (docs/adaptive-dark/calibration/measured.json, a selection), and the contrast the
 * ink function promises, measured with this test's own WCAG and OKLab maths.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class adaptivedark_scss_test extends \advanced_testcase {
    /** @var float The largest OKLab distance (x100) from Safari's colour a derived one may land at. */
    private const TOLERANCE = 3.0;

    /**
     * Compiles the file over Bootstrap and core's colour-mode helpers and returns each probe's value as hex.
     *
     * @param array $probes name => Sass expression
     * @param string $before Sass written before the file (a palette choice)
     * @return array name => six-digit hex
     */
    private function compile(array $probes, string $before = ''): array {
        global $CFG;

        $code = '@import "functions"; @import "variables";'
            . file_get_contents($CFG->dirroot . '/theme/boost/scss/moodle/colour-mode.scss')
            . $before
            . file_get_contents(dirname(__DIR__, 2) . '/scss/adaptivedark.scss')
            . '.probe {';
        foreach ($probes as $name => $expression) {
            $code .= "{$name}: ie-hex-str({$expression});";
        }
        $code .= '}';
        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss']);
        $css = $compiler->compileString($code)->getCss();

        $values = [];
        foreach (array_keys($probes) as $name) {
            $this->assertSame(1, preg_match('~\b' . $name . ':\s*#FF([0-9A-F]{6});~i', $css, $matches), $css);
            $values[$name] = '#' . strtolower($matches[1]);
        }
        return $values;
    }

    /**
     * The sRGB channels of a hex colour, 0..1.
     *
     * @param string $hex
     * @return float[]
     */
    private function channels(string $hex): array {
        return array_map(static fn(string $pair): float => hexdec($pair) / 255, str_split(ltrim($hex, '#'), 2));
    }

    /**
     * A channel on the linear scale.
     *
     * @param float $value
     * @return float
     */
    private function linear(float $value): float {
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }

    /**
     * WCAG 2 contrast of two hex colours.
     *
     * @param string $a
     * @param string $b
     * @return float
     */
    private function contrast(string $a, string $b): float {
        $luminance = function (string $hex): float {
            [$r, $g, $b] = array_map([$this, 'linear'], $this->channels($hex));
            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $la = $luminance($a);
        $lb = $luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * OKLab coordinates of a hex colour.
     *
     * @param string $hex
     * @return float[]
     */
    private function oklab(string $hex): array {
        [$r, $g, $b] = array_map([$this, 'linear'], $this->channels($hex));
        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;
        [$l, $m, $s] = array_map(static fn(float $v): float => $v ** (1 / 3), [$l, $m, $s]);
        return [
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
            0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
        ];
    }

    /**
     * The OKLab distance of two hex colours, x100.
     *
     * @param string $a
     * @param string $b
     * @return float
     */
    private function distance(string $a, string $b): float {
        [$l1, $a1, $b1] = $this->oklab($a);
        [$l2, $a2, $b2] = $this->oklab($b);
        return 100 * sqrt(($l1 - $l2) ** 2 + ($a1 - $a2) ** 2 + ($b1 - $b2) ** 2);
    }

    /**
     * Light grounds and what Safari painted them: the grey ramp, the theme's tints and a hue wheel of pale tints.
     *
     * @return array
     */
    public static function grounds(): array {
        return [
            'white' => ['#ffffff', '#1f1f1f'],
            'page' => ['#f8f9fa', '#232425'],
            'secondary' => ['#e9ecef', '#2e3032'],
            'line' => ['#dee2e6', '#35393c'],
            'grey 400' => ['#ced4da', '#40454a'],
            'warm' => ['#fdfbf7', '#262320'],
            'primary tint' => ['#cfe2f2', '#2c3d4b'],
            'success tint' => ['#d7e4d6', '#374236'],
            'warning tint' => ['#fcefdc', '#3b301f'],
            'danger tint' => ['#f4d6d2', '#452b27'],
            'info tint' => ['#cce6ea', '#32494d'],
            'scheduled pill' => ['#edeefb', '#232430'],
            'open pill' => ['#f0fbe0', '#2e3820'],
            'pale red' => ['#fae5e5', '#352222'],
            'pale violet' => ['#f0e5fa', '#2e2537'],
        ];
    }

    /**
     * A ground lands within the tolerance of Safari's.
     *
     * @param string $light
     * @param string $safari
     */
    #[DataProvider('grounds')]
    public function test_a_ground_lands_where_safari_painted_it(string $light, string $safari): void {
        $value = $this->compile(['g' => "dim-adaptive-ground({$light})"])['g'];
        $this->assertLessThanOrEqual(
            self::TOLERANCE,
            $this->distance($value, $safari),
            "{$light} gave {$value}, Safari {$safari}."
        );
    }

    /**
     * Inks, the ground Safari drew each on, and the ink Safari painted: greys, the theme's links and tone inks, and a hue
     * wheel of saturated inks, six of which Safari stopped at its 4.5:1 floor.
     *
     * @return array
     */
    public static function inks(): array {
        return [
            'body text' => ['#1d2125', '#1f1f1f', '#dfe2e6'],
            'grey 700' => ['#495057', '#1f1f1f', '#b3b9bf'],
            'grey 600' => ['#6c757d', '#1f1f1f', '#929aa0'],
            'link' => ['#0f6cbf', '#1f1f1f', '#60b3fc'],
            'link hover' => ['#0c5699', '#1f1f1f', '#80c2fd'],
            'navy' => ['#070093', '#1f1f1f', '#918bff'],
            'primary ink' => ['#062b4c', '#2c3d4b', '#c0e1fe'],
            'success ink' => ['#153114', '#374236', '#d3ecd1'],
            'warning ink' => ['#60451f', '#3b301f', '#e0c8a6'],
            'danger ink' => ['#51140d', '#452b27', '#f1bbb5'],
            'info ink' => ['#00343c', '#32494d', '#ccfcff'],
            'sand' => ['#8a6420', '#1f1f1f', '#dcba7e'],
            'red, at the floor' => ['#c91d1d', '#1f1f1f', '#e25757'],
            'blue, at the floor' => ['#1d1dc9', '#1f1f1f', '#7777f7'],
            'violet, at the floor' => ['#731dc9', '#1f1f1f', '#ab62f3'],
        ];
    }

    /**
     * An ink lands within the tolerance of Safari's, and reads 4.5:1 on its ground.
     *
     * @param string $light
     * @param string $ground
     * @param string $safari
     */
    #[DataProvider('inks')]
    public function test_an_ink_lands_where_safari_painted_it_and_reads(string $light, string $ground, string $safari): void {
        $value = $this->compile(['i' => "dim-adaptive-ink({$light}, {$ground})"])['i'];
        $this->assertLessThanOrEqual(
            self::TOLERANCE,
            $this->distance($value, $safari),
            "{$light} gave {$value}, Safari {$safari}."
        );
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($value, $ground), "{$value} on {$ground}.");
    }

    /**
     * The floor moves an ink that would not read, to the contrast it is asked for and not far past it: the control is the
     * same ink without the floor, which falls short.
     */
    public function test_the_floor_lifts_an_ink_to_the_contrast_asked_for(): void {
        $values = $this->compile([
            'raw' => 'dim-adaptive-ink-raw(#4456ff)',
            'text' => 'dim-adaptive-ink(#4456ff, #303030)',
            'line' => 'dim-adaptive-ink(#4456ff, #303030, 3)',
            'strong' => 'dim-adaptive-ink(#4456ff, #303030, 7)',
        ]);
        $this->assertLessThan(4.5, $this->contrast($values['raw'], '#303030'), 'The control falls short without the floor.');
        foreach (['text' => 4.5, 'line' => 3.0, 'strong' => 7.0] as $name => $min) {
            $reached = $this->contrast($values[$name], '#303030');
            $this->assertGreaterThanOrEqual($min, $reached, $name);
            $this->assertLessThan($min + 0.5, $reached, "{$name} is lifted just past the floor, not to white.");
        }
    }

    /**
     * A small saturated fill (a button, a progress bar) turns light, as Safari painted the dashboard's buttons and bars,
     * and its dark label reads on it.
     */
    public function test_a_small_fill_turns_light_as_safari_painted_it(): void {
        $values = $this->compile(['f' => 'dim-adaptive-fill(#0f6cbf)', 'l' => 'dim-adaptive-ground(#fff, 6%)']);
        $this->assertLessThanOrEqual(self::TOLERANCE, $this->distance($values['f'], '#70c1ff'), $values['f']);
        $this->assertLessThanOrEqual(self::TOLERANCE, $this->distance($values['l'], '#2e2e2e'), $values['l']);
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($values['f'], $values['l']));
    }

    /**
     * The adaptive palette moves core's surfaces and Bootstrap's dark body colours before Bootstrap compiles; core's
     * palette leaves them to core. A white surface is darker than the page, as Safari paints it, where core's raised
     * surface is lighter.
     */
    public function test_the_adaptive_palette_moves_the_surfaces_and_core_leaves_them(): void {
        $probes = ['p' => '$dark-surface-page', 'r' => '$dark-surface-raised', 'b' => '$body-bg-dark', 'c' => '$body-color-dark'];
        $adaptive = $this->compile($probes, '$dimensions-dark-palette: adaptive;');
        $core = $this->compile($probes + ['g9' => '$gray-900', 'g8' => '$gray-800']);

        $this->assertLessThanOrEqual(self::TOLERANCE, $this->distance($adaptive['p'], '#232425'), $adaptive['p']);
        $this->assertLessThanOrEqual(self::TOLERANCE, $this->distance($adaptive['r'], '#1f1f1f'), $adaptive['r']);
        $this->assertSame($adaptive['p'], $adaptive['b']);
        $this->assertLessThanOrEqual(self::TOLERANCE, $this->distance($adaptive['c'], '#dfe2e6'), $adaptive['c']);
        $this->assertLessThan($this->oklab($adaptive['p'])[0], $this->oklab($adaptive['r'])[0], 'A white surface is darker.');

        $this->assertSame($core['g9'], $core['p'], "Core's page, its gray-900.");
        $this->assertSame($core['g8'], $core['r'], "Core's raised surface, its gray-800.");
        $this->assertNotSame($core['p'], $adaptive['p'], 'Control: the adaptive page is not core\'s.');
    }

    /**
     * The light colours the file derives its surfaces from are post.scss's primitives, which do not exist yet in the
     * pre SCSS: a change to one without the other would leave the dark page derived from a colour the light page lost.
     */
    public function test_the_light_inputs_are_the_design_systems_own(): void {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/adaptivedark.scss');
        $post = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/post.scss');
        $pairs = [
            '$dark-surface-page: dim-adaptive-ground(#f8f9fa)' => '$dim-ds-gray-050: #f8f9fa;',
            '$dark-surface-raised: dim-adaptive-ground(#fff, -.7%)' => '$dim-ds-white: #fff;',
            '$dark-surface-recessed: dim-adaptive-ground(#e9ecef)' => '$dim-ds-gray-200: #e9ecef;',
            '$body-secondary-bg-dark: dim-adaptive-ground(#e9ecef)' => '$dim-ds-gray-200: #e9ecef;',
            '$border-color-dark: dim-adaptive-ground(#dee2e6)' => '$dim-ds-gray-300: #dee2e6;',
        ];
        foreach ($pairs as $use => $definition) {
            $this->assertStringContainsString($use, $source);
            $this->assertStringContainsString($definition, $post);
        }
    }
}
