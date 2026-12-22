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
 * The dark palette the theme compiles.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Which dark palette the stylesheet carries: core's greys, or the adaptive palette derived from the light colours
 * (scss/adaptivedark.scss, docs/adaptive-dark/STUDY.md).
 *
 * The choice is compiled into the stylesheet as a Sass variable, so it is read in the pre SCSS callback and a change
 * rebuilds the theme's CSS. It touches nothing while core's colour modes are off: the page is then never dark.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class darkpalette {
    /** @var string The setting's name under theme_dimensions. */
    public const SETTING = 'darkpalette';

    /** @var string Core's dark greys, and inks tinted towards white by core's dark-readable(). */
    public const CORE = 'core';

    /** @var string Every dark colour derived from its light one, as Safari's Adaptive Dark Mode derives it. */
    public const ADAPTIVE = 'adaptive';

    /**
     * The setting's choices, value => label.
     *
     * @return array
     */
    public static function choices(): array {
        return [
            self::CORE => get_string('darkpalette_core', 'theme_dimensions'),
            self::ADAPTIVE => get_string('darkpalette_adaptive', 'theme_dimensions'),
        ];
    }

    /**
     * The palette in force: the stored choice, and core's for anything else (unset, or a value this code never wrote).
     *
     * @return string self::CORE or self::ADAPTIVE
     */
    public static function current(): string {
        $value = get_config('theme_dimensions', self::SETTING);
        return $value === self::ADAPTIVE ? self::ADAPTIVE : self::CORE;
    }

    /**
     * The pre SCSS line choosing the palette, written before scss/adaptivedark.scss's own default.
     *
     * Empty for core's palette, which is that file's default. A !default, so a flavour's raw initial SCSS, compiled
     * before the theme's pre SCSS, may choose its own.
     *
     * @return string
     */
    public static function scss(): string {
        if (self::current() !== self::ADAPTIVE) {
            return '';
        }
        return "\n\$dimensions-dark-palette: " . self::ADAPTIVE . " !default;\n";
    }

    /**
     * The pre SCSS line carrying the colour Boost Union paints a coloured navbar with, which the adaptive palette keeps
     * on a dark page.
     *
     * Boost Union resolves it from its settings and the flavour being compiled (its navbar tint, a flavour's, or the brand
     * colour) and writes it in its extra SCSS, which its own dark rule then outranks; the value is read from what it wrote
     * rather than resolved here again. Empty when it writes none: the navbar is then the brand colour, or not coloured.
     *
     * @param \core\output\theme_config $theme The theme config object.
     * @return string
     */
    public static function navbar_tint_scss(\core\output\theme_config $theme): string {
        global $themeboostunionappliedflavour;

        $scss = \theme_boost_union\util\scss::get_scss_navbar($theme, $themeboostunionappliedflavour ?? null);
        // Boost Union's colour rule lets a channel be blank, which does not compile as Sass.
        $number = '\s*(?:\d[\d.]*|\.\d+)%?\s*';
        $colour = "#(?:[0-9a-f]{3}){1,2}|[a-z]+|(?:rgb|hsl)a?\({$number}(?:,{$number}){2,3}\)";
        if (!preg_match("/--bu-navbar-bg:\s*({$colour})\s*;/i", $scss, $matches)) {
            return '';
        }
        return "\n\$dimensions-navbar-tint: {$matches[1]} !default;\n";
    }
}
