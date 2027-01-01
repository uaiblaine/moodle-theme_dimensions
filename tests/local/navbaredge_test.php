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
 * Tests for the navbar's lower edge.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The navbar's lower edge: the settings' readers, their way into the SCSS, and the Sass that resolves them.
 *
 * The Sass is compiled as it is written in scss/post.scss, over Bootstrap's own functions and variables, and its answer is
 * measured with a WCAG implementation of this test's own, so the two cannot agree by sharing a mistake.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(navbaredge::class)]
final class navbaredge_test extends \advanced_testcase {
    /** @var float The contrast the stylesheet promises between a derived band and the navbar's ground. */
    private const MIN = 3.0;

    /**
     * The relative luminance of a six-digit hex colour, as WCAG 2 defines it.
     *
     * @param string $hex A colour such as #0f6cbf.
     * @return float
     */
    private function luminance(string $hex): float {
        $channels = array_map(
            static function (string $pair): float {
                $value = hexdec($pair) / 255;
                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(ltrim($hex, '#'), 2)
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * The contrast ratio of two six-digit hex colours.
     *
     * @param string $a One colour.
     * @param string $b The other.
     * @return float
     */
    private function contrast(string $a, string $b): float {
        $la = $this->luminance($a);
        $lb = $this->luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * A colour as six lowercase hexadecimal digits after a hash.
     *
     * @param string $hex Three or six digits, with or without the hash.
     * @return string
     */
    private function six(string $hex): string {
        $hex = strtolower(ltrim($hex, '#'));
        return '#' . (strlen($hex) === 3 ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex);
    }

    /**
     * Compile the stylesheet's edge block over Bootstrap's functions and variables.
     *
     * @param string $primary The brand colour, $primary.
     * @param string $before The pre SCSS lines, as navbaredge::scss() writes them.
     * @return array ['band' => hex, 'height' => string, 'always' => string, 'shadow' => string]
     */
    private function resolve(string $primary, string $before = ''): array {
        global $CFG;

        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/post.scss');
        $start = strpos($source, '$dimensions-navbar-edge: band !default;');
        $this->assertNotFalse($start, 'The block starts where the setting is read.');
        $end = strpos($source, "\n:root {", $start);
        $this->assertNotFalse($end, 'The block ends before the tokens.');

        $code = '@import "functions"; @import "variables"; $primary: ' . $primary . ';' . $before
            . substr($source, $start, $end - $start)
            . '.probe { b: #{$dimensions-navbar-band}; h: #{$dimensions-navbar-band-height}; '
            . 'a: #{$dimensions-navbar-band-always}; s: #{$dimensions-navbar-shadow}; }';
        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss']);
        $css = $compiler->compileString($code)->getCss();
        $pattern = '~b:\s*(#[0-9a-f]{3,6});\s*h:\s*([^;]+);\s*a:\s*([^;]+);\s*s:\s*([^;]+);~i';
        $this->assertSame(1, preg_match($pattern, $css, $matches), $css);

        return ['band' => $this->six($matches[1]), 'height' => $matches[2], 'always' => $matches[3], 'shadow' => $matches[4]];
    }

    /**
     * Brand colours across the range: core's blue, the design system's navy, a dark red, a light yellow, a mid grey.
     *
     * @return array
     */
    public static function brand_colours(): array {
        return [
            'core blue' => ['#0f6cbf'],
            'navy' => ['#070093'],
            'dark red' => ['#7a1f2b'],
            'light yellow' => ['#ffd54a'],
            'mid grey' => ['#777777'],
        ];
    }

    /**
     * With no colour chosen, the band on the theme's navbar is a step of the brand colour that stands out from it at 3:1.
     *
     * @param string $primary The brand colour.
     * @return void
     */
    #[DataProvider('brand_colours')]
    public function test_the_derived_band_stands_out_from_the_brand_navbar(string $primary): void {
        $band = $this->resolve($primary)['band'];

        $this->assertNotSame($primary, $band, 'A step, not the navbar\'s own colour.');
        $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($band, $primary), "{$band} on {$primary}");
    }

    /**
     * The derived band is the brand colour's step nearest to it that reaches the contrast, so it still reads as the brand.
     *
     * @return void
     */
    public function test_the_derived_band_is_the_nearest_step_that_reads(): void {
        $band = $this->resolve('#070093')['band'];
        $nearer = '#' . implode('', array_map(
            static fn(int $navy, int $white): string => sprintf('%02x', (int) round($white * .3 + $navy * .7)),
            [7, 0, 147],
            [255, 255, 255]
        ));

        $this->assertLessThan(self::MIN, $this->contrast($nearer, '#070093'), 'Precondition: 30% towards white is short.');
        $this->assertGreaterThan($this->luminance($nearer), $this->luminance($band), 'Lighter than the short step.');
        $this->assertLessThan($this->luminance('#ffffff') * .5, $this->luminance($band), 'Far from white.');
    }

    /**
     * On Boost Union's light navbar the brand colour is the band when it already stands out from the page's white.
     *
     * @return void
     */
    public function test_on_a_light_navbar_a_dark_brand_colour_is_the_band(): void {
        $before = "\n\$dimensions-navbar-edge-ground: light !default;\n";

        $this->assertSame('#070093', $this->resolve('#070093', $before)['band']);
        $yellow = $this->resolve('#ffd54a', $before)['band'];
        $this->assertNotSame('#ffd54a', $yellow, 'Control: a light brand colour is darkened.');
        $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($yellow, '#ffffff'));
    }

    /**
     * An administrator's colour is the band as it is, and the tint of the shadow.
     *
     * @return void
     */
    public function test_a_chosen_colour_is_used_as_it_is(): void {
        $resolved = $this->resolve('#070093', "\n\$dimensions-navbar-edge-color: #ffb000 !default;\n");
        $this->assertSame('#ffb000', $resolved['band']);
        $this->assertSame('none', $resolved['shadow'], 'Control: the band carries no shadow.');

        $before = "\n\$dimensions-navbar-edge: shadowmedium !default;\n\$dimensions-navbar-edge-color: #ffb000 !default;\n";
        $this->assertStringContainsString('rgba(255, 176, 0, 0.1)', $this->resolve('#070093', $before)['shadow']);
    }

    /**
     * Each style's height, shadow and whether the band is drawn on every page.
     *
     * @return void
     */
    public function test_each_style_resolves_its_height_shadow_and_band(): void {
        $expected = [
            navbaredge::THIN => ['1px', 'true', 'none'],
            navbaredge::BAND => ['3px', 'true', 'none'],
            navbaredge::WIDE => ['5px', 'true', 'none'],
            navbaredge::SHADOW_SOFT => ['3px', 'false', '0 1px 2px rgba(7, 0, 147, 0.08), 0 1px 3px rgba(7, 0, 147, 0.06)'],
            navbaredge::SHADOW_MEDIUM => ['3px', 'false', '0 4px 12px rgba(7, 0, 147, 0.1)'],
            navbaredge::SHADOW_STRONG => ['3px', 'false', '0 12px 32px rgba(7, 0, 147, 0.14)'],
            navbaredge::NONE => ['3px', 'false', 'none'],
        ];
        $this->assertSame(navbaredge::styles(), array_keys($expected), 'Every style is measured.');

        foreach ($expected as $style => [$height, $always, $shadow]) {
            $resolved = $this->resolve('#070093', "\n\$dimensions-navbar-edge: {$style} !default;\n");
            $this->assertSame([$height, $always, $shadow], [$resolved['height'], $resolved['always'], $resolved['shadow']], $style);
            // A flavour's raw initial SCSS may write the name as a string.
            $quoted = $this->resolve('#070093', "\n\$dimensions-navbar-edge: \"{$style}\";\n");
            $this->assertSame([$height, $always, $shadow], [$quoted['height'], $quoted['always'], $quoted['shadow']], $style);
        }
    }

    /**
     * The band is the default and the answer for anything the setting never stores; the other styles are read as stored.
     *
     * @return void
     */
    public function test_the_style_reads_the_band_for_anything_unknown(): void {
        $this->resetAfterTest();

        $this->assertSame(navbaredge::BAND, navbaredge::current(), 'Unset.');
        foreach (['', 'shadow', 'band; } body {', 'NONE'] as $stored) {
            set_config(navbaredge::SETTING, $stored, navbaredge::COMPONENT);
            $this->assertSame(navbaredge::BAND, navbaredge::current(), $stored);
        }
        foreach (navbaredge::styles() as $style) {
            set_config(navbaredge::SETTING, $style, navbaredge::COMPONENT);
            $this->assertSame($style, navbaredge::current(), $style);
        }
        $this->assertSame(navbaredge::styles(), array_keys(navbaredge::choices()), 'Every style has its label.');
    }

    /**
     * Only a hexadecimal colour reaches the stylesheet, with its hash and in lower case; anything else reads as unset.
     *
     * @return void
     */
    public function test_only_a_hexadecimal_colour_is_read(): void {
        $this->resetAfterTest();

        $this->assertNull(navbaredge::colour(), 'Unset.');
        foreach (['#1D4F91' => '#1d4f91', '1d4f91' => '#1d4f91', '#abc' => '#abc', ' #abc ' => '#abc'] as $stored => $read) {
            set_config(navbaredge::SETTING_COLOUR, $stored, navbaredge::COMPONENT);
            $this->assertSame($read, navbaredge::colour(), $stored);
        }
        foreach (['', 'red', 'rgb(1, 2, 3)', '#abcd', '#12345g', '#fff;} body {display:none', '#abc #def'] as $stored) {
            set_config(navbaredge::SETTING_COLOUR, $stored, navbaredge::COMPONENT);
            $this->assertNull(navbaredge::colour(), $stored);
        }
    }

    /**
     * The dark page's colour is read by the same rule, from its own setting.
     *
     * @return void
     */
    public function test_only_a_hexadecimal_dark_colour_is_read(): void {
        $this->resetAfterTest();

        set_config(navbaredge::SETTING_COLOUR, '#ffb000', navbaredge::COMPONENT);
        $this->assertNull(navbaredge::dark_colour(), 'Unset, whatever the light one is.');
        set_config(navbaredge::SETTING_COLOUR_DARK, '1D4F91', navbaredge::COMPONENT);
        $this->assertSame('#1d4f91', navbaredge::dark_colour());
        $this->assertSame('#ffb000', navbaredge::colour(), 'The light one is still its own.');
        foreach (['', 'red', '#abcd', '#fff;} body {display:none'] as $stored) {
            set_config(navbaredge::SETTING_COLOUR_DARK, $stored, navbaredge::COMPONENT);
            $this->assertNull(navbaredge::dark_colour(), $stored);
        }
    }

    /**
     * Each dark colour is named after its light one plus the suffix Boost Union's tabs look for, on the same page, and is
     * hidden with it.
     *
     * The suffix is read from Boost Union's own module: a release that renames it leaves two plain rows, and reddens this.
     *
     * @return void
     */
    public function test_each_dark_colour_pairs_with_its_light_one(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $module = (string) file_get_contents($CFG->dirroot . '/theme/boost_union/amd/src/darkmodetabs.js');
        $this->assertSame(1, preg_match("~^const SUFFIX = '(\w+)';~m", $module, $matches), 'Boost Union names its suffix.');

        $page = admin_get_root(true, true)->locate('theme_dimensions');
        $names = array_map(static fn($setting): string => $setting->name, array_values((array) $page->settings));
        $pairs = [
            navbaredge::SETTING_COLOUR => navbaredge::SETTING_COLOUR_DARK,
            readingbar::SETTING_COLOUR => readingbar::SETTING_COLOUR_DARK,
        ];
        foreach ($pairs as $light => $dark) {
            $this->assertSame($light . $matches[1], $dark);
            $at = array_search($light, $names, true);
            $this->assertNotFalse($at, "{$light} is on the page.");
            $this->assertSame($dark, $names[$at + 1], "{$dark} comes right after it, for a page without JavaScript.");
        }

        $hidden = $page->get_dependencies_for_javascript()['s_theme_dimensions_' . readingbar::SETTING_CONTEXT];
        $this->assertContains('s_theme_dimensions_' . readingbar::SETTING_COLOUR, $hidden['notchecked']['1'], 'Control.');
        $this->assertContains('s_theme_dimensions_' . readingbar::SETTING_COLOUR_DARK, $hidden['notchecked']['1']);
    }

    /**
     * The ground is the brand colour on the theme's navbar, and Boost Union's navbar colour once the navbar is handed back.
     *
     * @return void
     */
    public function test_the_ground_follows_who_paints_the_navbar(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/boost_union/lib.php');
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();

        $this->assertSame(navbaredge::GROUND_PRIMARY, navbaredge::ground(), 'The theme paints the untouched navbar.');
        set_config('navbarcolor', THEME_BOOST_UNION_SETTING_NAVBARCOLOR_LIGHT, 'theme_boost_union');
        $this->assertSame(navbaredge::GROUND_PRIMARY, navbaredge::ground(), 'And the light one, which is the default.');
        set_config('navbarcolor', THEME_BOOST_UNION_SETTING_NAVBARCOLOR_DARK, 'theme_boost_union');
        $this->assertSame(navbaredge::GROUND_DARK, navbaredge::ground(), 'A dark navbar an administrator chose stands.');

        set_config('navbarstyle', THEME_DIMENSIONS_SETTING_NAVBARSTYLE_INHERIT, navbaredge::COMPONENT);
        $grounds = [
            THEME_BOOST_UNION_SETTING_NAVBARCOLOR_LIGHT => navbaredge::GROUND_LIGHT,
            THEME_BOOST_UNION_SETTING_NAVBARCOLOR_DARK => navbaredge::GROUND_DARK,
            THEME_BOOST_UNION_SETTING_NAVBARCOLOR_COLOREDLIGHT => navbaredge::GROUND_PRIMARY,
            THEME_BOOST_UNION_SETTING_NAVBARCOLOR_COLOREDDARK => navbaredge::GROUND_PRIMARY,
        ];
        foreach ($grounds as $navbarcolor => $ground) {
            set_config('navbarcolor', $navbarcolor, 'theme_boost_union');
            $this->assertSame($ground, navbaredge::ground(), $navbarcolor);
        }
    }

    /**
     * What the stylesheet writes for a dark page and for the heroes, compiled for a brand and a navbar.
     *
     * @param string $primary The brand colour.
     * @param string $before The pre SCSS lines.
     * @param string $page The dark page's surface.
     * @param string $palette The dark palette.
     * @return array 'band' => hex, 'dark' => hex or null, 'hero' => hex or null.
     */
    private function modes(string $primary, string $before, string $page = '#1d2125', string $palette = 'core'): array {
        global $CFG;

        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/post.scss');
        $start = strpos($source, '$dimensions-navbar-edge: band !default;');
        $edge = substr($source, $start, strpos($source, "\n:root {", $start) - $start);
        $start = strpos($source, '$dimensions-navbar-band-dark: $dimensions-navbar-band;');
        $this->assertNotFalse($start, 'The dark half starts where the band is copied.');
        $rules = substr($source, $start, strpos($source, '/* The dark page', $start) - $start);
        $code = '@import "functions"; @import "variables"; $dim-ds-blue-600: #070093; $primary: ' . $primary
            . "; \$dark-surface-page: {$page}; \$dimensions-dark-palette: {$palette};" . $before
            . '$dimensions-navbar-tint: null !default;' . $edge . $rules
            . '.probe { b: #{$dimensions-navbar-band}; }';
        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss']);
        $css = $compiler->compileString($code)->getCss();
        $read = fn(string $pattern): ?string => preg_match($pattern, $css, $matches) ? $this->six($matches[1]) : null;
        return [
            'band' => $read('~\bb:\s*(#[0-9a-f]{3,6});~i'),
            'dark' => $read('~:root:where\(\[data-bs-theme="?dark"?\]\) \{\s*--dimensions-navbar-band:\s*(#[0-9a-f]{3,6});~i'),
            'hero' => $read('~--dimensions-hero-band:\s*(#[0-9a-f]{3,6});~i'),
        ];
    }

    /**
     * On a dark page the band stands out from the navbar's own surface, and on the heroes' navy in both modes, whatever
     * the navbar and the brand; the default site writes neither, since its band already does.
     *
     * @return void
     */
    public function test_the_band_reads_on_a_dark_page_and_on_the_heroes(): void {
        $navbars = [
            'brand' => '',
            'light' => "\n\$dimensions-navbar-edge-ground: light !default;\n"
                . "\$dimensions-navbar-edge-keeps-brand: false !default;\n",
            'dark' => "\n\$dimensions-navbar-edge-ground: dark !default;\n\$dimensions-navbar-edge-keeps-brand: false !default;\n",
        ];
        foreach (self::brand_colours() as [$primary]) {
            foreach ($navbars as $name => $before) {
                foreach (['core' => '#1d2125', 'adaptive' => '#232425'] as $palette => $page) {
                    $modes = $this->modes($primary, $before, $page, $palette);
                    $case = "{$primary} {$name} {$palette}";
                    $dark = $modes['dark'] ?? $modes['band'];
                    $ground = $palette === 'adaptive' && $name === 'brand' ? $primary : $page;
                    $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($dark, $ground), $case . ', dark page');
                    foreach ([$modes['band'], $dark] as $band) {
                        $drawn = $modes['hero'] ?? $band;
                        $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($drawn, '#070093'), $case . ', hero');
                    }
                }
            }
        }

        $this->assertNotNull($this->modes('#070093', $navbars['light'])['dark'], 'Control: navy on a light navbar turns.');
        $default = $this->modes('#0f6cbf', '');
        $this->assertNull($default['dark'], 'The default site writes no dark band.');
        $this->assertNull($default['hero'], 'Nor a hero band.');
        $chosen = $this->modes('#070093', $navbars['light'] . "\n\$dimensions-navbar-edge-color: #0a0a40 !default;\n");
        $this->assertNull($chosen['dark'], 'An administrator\'s colour is the band in both modes.');
        $this->assertNotNull($chosen['hero'], 'And the heroes still read.');
    }

    /**
     * The hue of a six-digit hex colour, in degrees.
     *
     * @param string $hex A colour that is not a grey.
     * @return float
     */
    private function hue(string $hex): float {
        [$r, $g, $b] = array_map('hexdec', str_split(ltrim($hex, '#'), 2));
        $max = max($r, $g, $b);
        $span = $max - min($r, $g, $b);
        $this->assertGreaterThan(0, $span, "{$hex} is a grey, which has no hue.");
        $sixth = match ($max) {
            $r => fmod(($g - $b) / $span + 6, 6),
            $g => ($b - $r) / $span + 2,
            default => ($r - $g) / $span + 4,
        };

        return $sixth * 60;
    }

    /**
     * A colour chosen for the dark page that reads on its navbar is the band there as it is; the light page keeps its own,
     * and so do the heroes, whose navy is the same in both modes.
     *
     * @return void
     */
    public function test_a_chosen_dark_colour_that_reads_is_the_dark_band(): void {
        $light = "\n\$dimensions-navbar-edge-ground: light !default;\n\$dimensions-navbar-edge-keeps-brand: false !default;\n";
        $edge = "\$dimensions-navbar-edge-color: #1d4f91 !default;\n";
        $dark = "\$dimensions-navbar-edge-color-dark: #ffb000 !default;\n";

        // Beside a derived light colour, and beside a chosen one, which today is the band in both modes.
        $this->assertNull($this->modes('#0f6cbf', '')['dark'], 'Control: the default brand needs no dark band.');
        $modes = $this->modes('#0f6cbf', $dark);
        $this->assertSame('#ffb000', $modes['dark']);
        $this->assertSame($this->modes('#0f6cbf', '')['band'], $modes['band'], 'The light band is not the dark colour\'s.');
        $this->assertSame($modes['band'], $modes['hero'], 'The heroes keep the band they had.');

        $this->assertNull($this->modes('#070093', $light . $edge)['dark'], 'Control: a chosen light colour stands alone.');
        $modes = $this->modes('#070093', $light . $edge . $dark);
        $this->assertSame(['#1d4f91', '#ffb000'], [$modes['band'], $modes['dark']]);

        // Where the band is derived again for the dark page, the choice takes that one's place.
        $derived = $this->modes('#070093', $light)['dark'];
        $this->assertNotNull($derived, 'Control: navy on a light navbar turns.');
        $this->assertNotSame('#ffb000', $derived);
        $this->assertSame('#ffb000', $this->modes('#070093', $light . $dark)['dark']);
    }

    /**
     * A colour chosen for the dark page that does not read there keeps its hue and is lifted to the contrast.
     *
     * @return void
     */
    public function test_a_chosen_dark_colour_that_does_not_read_is_lifted_in_its_hue(): void {
        foreach (['#5a0f0f', '#0f3d0f', '#3a0a5a'] as $chosen) {
            foreach (['core' => '#1d2125', 'adaptive' => '#232425'] as $palette => $page) {
                $this->assertLessThan(self::MIN, $this->contrast($chosen, $page), "Precondition: {$chosen} sinks.");
                $before = "\n\$dimensions-navbar-edge-color-dark: {$chosen} !default;\n"
                    . "\$dimensions-navbar-edge-keeps-brand: false !default;\n";

                $dark = $this->modes('#0f6cbf', $before, $page, $palette)['dark'];

                $this->assertNotNull($dark, $chosen);
                $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($dark, $page), "{$dark} on {$page}");
                $this->assertEqualsWithDelta($this->hue($chosen), $this->hue($dark), 3, "{$dark} for {$chosen}");
            }
        }
    }

    /**
     * The dark colour is measured on what the dark navbar is painted with: the brand colour where the adaptive palette
     * keeps it, Boost Union's tint over that, and the page's surface everywhere else.
     *
     * @return void
     */
    public function test_the_dark_colour_is_measured_on_the_navbars_own_ground(): void {
        $adaptive = fn(string $chosen, string $before = '', string $primary = '#0f6cbf'): ?string =>
            $this->modes($primary, "\n\$dimensions-navbar-edge-color-dark: {$chosen};\n{$before}\n", '#232425', 'adaptive')['dark'];

        // It reads on the page and not on the brand colour.
        $chosen = '#2f8fe0';
        $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($chosen, '#232425'), 'Precondition.');
        $this->assertLessThan(self::MIN, $this->contrast($chosen, '#0f6cbf'), 'Precondition.');
        $this->assertSame($chosen, $adaptive($chosen, '$dimensions-navbar-edge-keeps-brand: false;'), 'Control: on the page.');
        $core = $this->modes('#0f6cbf', "\n\$dimensions-navbar-edge-color-dark: {$chosen};\n");
        $this->assertSame($chosen, $core['dark'], 'Control: core\'s palette never keeps the brand.');
        $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($adaptive($chosen), '#0f6cbf'), 'On the brand.');

        // It reads on the brand colour and not on the tint.
        $chosen = '#8bc34a';
        $this->assertLessThan(self::MIN, $this->contrast($chosen, '#2e7d32'), 'Precondition.');
        $this->assertSame($chosen, $adaptive($chosen, '', '#070093'), 'Control: without a tint.');
        $tinted = $adaptive($chosen, '$dimensions-navbar-tint: #2e7d32;', '#070093');
        $this->assertGreaterThanOrEqual(self::MIN, $this->contrast($tinted, '#2e7d32'), 'On the tint.');

        // A see-through white tint is a dark grey over the page, where an amber reads as it is.
        $this->assertSame('#ffb000', $adaptive('#ffb000', '$dimensions-navbar-tint: rgba(255, 255, 255, .1);'));
        $this->assertNotSame('#ffb000', $adaptive('#ffb000', '$dimensions-navbar-tint: #fff;'), 'Control: on a solid white.');

        // Boost Union's setting accepts a word that is no colour to Sass; it falls back to the brand colour.
        $this->assertSame('#8bc34a', $adaptive('#8bc34a', '$dimensions-navbar-tint: inherit;', '#070093'));

        // An opacity over 1, which Boost Union's setting takes in hsla(), is an opaque tint and not a sheet that fails.
        $this->assertSame(
            $adaptive($chosen, '$dimensions-navbar-tint: hsl(123, 46%, 34%);', '#070093'),
            $adaptive($chosen, '$dimensions-navbar-tint: hsla(123, 46%, 34%, 2);', '#070093')
        );
    }

    /**
     * The setting refuses a colour the stylesheet would not read, and keeps an empty one.
     *
     * @return void
     */
    public function test_the_colour_settings_refuse_what_the_stylesheet_cannot_read(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $settings = admin_get_root(true, true)->locate('theme_dimensions')->settings;
        $names = [
            navbaredge::SETTING_COLOUR,
            navbaredge::SETTING_COLOUR_DARK,
            readingbar::SETTING_COLOUR,
            readingbar::SETTING_COLOUR_DARK,
        ];
        foreach ($names as $name) {
            $setting = $settings->{'theme_dimensions' . $name} ?? $settings->{$name};
            foreach (['red', 'rgb(1, 2, 3)', '#abcd', "#abc;}"] as $refused) {
                $this->assertNotSame('', $setting->write_setting($refused), $refused);
                $this->assertSame('', (string) get_config('theme_dimensions', $name), $refused);
            }
            foreach (['#1D4F91' => '#1D4F91', 'abc' => '#abc', '' => ''] as $typed => $stored) {
                $this->assertSame('', $setting->write_setting($typed), 'Control: ' . $typed);
                $this->assertSame($stored, get_config('theme_dimensions', $name));
            }
        }
    }

    /**
     * The pre SCSS callback writes the choices, and nothing at the defaults.
     *
     * @return void
     */
    public function test_the_pre_scss_carries_the_choices_and_nothing_at_the_defaults(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();

        $this->assertSame('', navbaredge::scss(), 'The defaults write nothing.');
        $theme = \core\output\theme_config::load('dimensions');
        $this->assertStringNotContainsString('$dimensions-navbar-edge', theme_dimensions_get_pre_scss($theme), 'Control.');

        set_config(navbaredge::SETTING, navbaredge::SHADOW_SOFT, navbaredge::COMPONENT);
        set_config(navbaredge::SETTING_COLOUR, '#1D4F91', navbaredge::COMPONENT);
        set_config('navbarstyle', THEME_DIMENSIONS_SETTING_NAVBARSTYLE_INHERIT, navbaredge::COMPONENT);
        set_config('navbarcolor', 'light', 'theme_boost_union');
        $pre = theme_dimensions_get_pre_scss($theme);

        $this->assertStringContainsString('$dimensions-navbar-edge: shadowsoft !default;', $pre);
        $this->assertStringContainsString('$dimensions-navbar-edge-color: #1d4f91 !default;', $pre);
        $this->assertStringContainsString('$dimensions-navbar-edge-ground: light !default;', $pre);
        $this->assertStringContainsString('$dimensions-navbar-edge-keeps-brand: false !default;', $pre);

        $this->assertStringNotContainsString('$dimensions-navbar-edge-color-dark', $pre, 'Control: no dark colour was chosen.');
        set_config(navbaredge::SETTING_COLOUR_DARK, '#7FB2E6', navbaredge::COMPONENT);
        $pre = theme_dimensions_get_pre_scss($theme);
        $this->assertStringContainsString("\n\$dimensions-navbar-edge-color-dark: #7fb2e6 !default;\n", $pre);
        $this->assertStringContainsString('$dimensions-navbar-edge-color: #1d4f91 !default;', $pre, 'Beside the light one.');
        set_config(navbaredge::SETTING_COLOUR_DARK, 'red', navbaredge::COMPONENT);
        $pre = theme_dimensions_get_pre_scss($theme);
        $this->assertStringNotContainsString('$dimensions-navbar-edge-color-dark', $pre, 'Not a hexadecimal colour.');

        set_config('navbarcolor', 'coloreddark', 'theme_boost_union');
        $this->assertStringNotContainsString('keeps-brand', navbaredge::scss(), 'The adaptive palette keeps this one.');
        set_config('navbarcolor', 'coloredlight', 'theme_boost_union');
        $this->assertStringContainsString('keeps-brand: false', navbaredge::scss(), 'But not the one with dark text.');
    }

    /**
     * Under a shadow or no edge the band is drawn only where it is the reading progress, on the progress track's scope.
     *
     * @return void
     */
    public function test_without_a_band_the_band_is_left_to_the_reading_pages(): void {
        $post = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/post.scss');

        $this->assertSame(1, preg_match('~@if not \$dimensions-navbar-band-always \{(.*?)\n\}~s', $post, $block));
        $this->assertStringContainsString('body:not(.dimensions-readingbar) .navbar.fixed-top::after', $block[1]);
        $this->assertStringContainsString(
            'body.dimensions-readingbar .navbar.fixed-top:is(.boost-union-menubar, .dimensions-focusbar)::after',
            $block[1]
        );
        $this->assertStringContainsString('content: none;', $block[1]);

        $reading = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/readingbar.scss');
        $this->assertStringContainsString(
            '.navbar.fixed-top:not(.boost-union-menubar):not(.dimensions-focusbar)::before',
            $reading,
            'Control: the same two bars carry no progress track.'
        );
    }
}
