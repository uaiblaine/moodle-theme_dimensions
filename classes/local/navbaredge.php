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
 * The edge under the navbar: a band, a shadow or nothing, and its colour.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * What the navbar's lower edge is drawn as, and in which colour.
 *
 * Both choices are compiled into the stylesheet as Sass variables, so they are read in the pre SCSS callback and a change
 * rebuilds the theme's CSS (scss/post.scss, "Navbar: the lower edge"). Every value is written with a !default, so a
 * flavour's raw initial SCSS, compiled before the theme's pre SCSS, may choose its own, and a flavour's
 * --dimensions-navbar-band in look_rawscss still recolours the band over all of it.
 *
 * The band is also the reading progress (readingbar): under a shadow or no edge, the band is drawn on a reading page
 * alone, at the band's own 3px, and only to carry the progress.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class navbaredge {
    /** @var string Component name, used for every config read and string. */
    public const COMPONENT = 'theme_dimensions';

    /** @var string The edge's setting, an admin_setting_configselect of the constants below. */
    public const SETTING = 'navbaredge';

    /** @var string The edge's colour, an admin_setting_configcolourpicker that ships empty. */
    public const SETTING_COLOUR = 'navbaredgecolor';

    /**
     * @var string The edge's colour on a dark page, a hexcolour_setting that ships empty. Its name is the light one's with
     *      the suffix Boost Union's theme_boost_union/darkmodetabs pairs two settings by.
     */
    public const SETTING_COLOUR_DARK = 'navbaredgecolordarkmode';

    /** @var string A 1px line. */
    public const THIN = 'thin';

    /** @var string The 3px signature band, the default and the look before the setting existed. */
    public const BAND = 'band';

    /** @var string A 5px band. */
    public const WIDE = 'wide';

    /** @var string The design system's small elevation under the bar. */
    public const SHADOW_SOFT = 'shadowsoft';

    /** @var string The design system's medium elevation under the bar. */
    public const SHADOW_MEDIUM = 'shadowmedium';

    /** @var string The design system's large elevation under the bar. */
    public const SHADOW_STRONG = 'shadowstrong';

    /** @var string No edge at all. */
    public const NONE = 'none';

    /** @var string The ground the derived band is measured on: the brand colour, the navbar this theme paints. */
    public const GROUND_PRIMARY = 'primary';

    /** @var string The ground of Boost Union's light navbar: the body's background. */
    public const GROUND_LIGHT = 'light';

    /** @var string The ground of Boost Union's dark navbar: Bootstrap's dark. */
    public const GROUND_DARK = 'dark';

    /**
     * The setting's choices, value => label, in the order the setting lists them.
     *
     * @return array
     */
    public static function choices(): array {
        $choices = [];
        foreach (self::styles() as $style) {
            $choices[$style] = get_string('navbaredge_' . $style, self::COMPONENT);
        }
        return $choices;
    }

    /**
     * Every edge style, in the order the setting lists them.
     *
     * @return string[]
     */
    public static function styles(): array {
        return [
            self::THIN,
            self::BAND,
            self::WIDE,
            self::SHADOW_SOFT,
            self::SHADOW_MEDIUM,
            self::SHADOW_STRONG,
            self::NONE,
        ];
    }

    /**
     * The edge in force: the stored choice, and the band for anything else (unset, or a value this code never wrote).
     *
     * @return string One of the style constants.
     */
    public static function current(): string {
        $value = (string) get_config(self::COMPONENT, self::SETTING);
        return in_array($value, self::styles(), true) ? $value : self::BAND;
    }

    /**
     * The edge's own colour as the stylesheet may read it, or null for the colour derived from the brand colour.
     *
     * Only a hexadecimal colour is handed on, with its hash, as readingbar::context_colour() does and for the same reason:
     * the value is written into the SCSS before it is compiled, so anything else - a colour name or an rgb() the picker
     * also accepts, or a value forced in config.php that no validation saw - is read as unset rather than risk the
     * compilation of the whole stylesheet.
     *
     * @return string|null A lowercase colour such as #1d4f91.
     */
    public static function colour(): ?string {
        return self::hex(self::SETTING_COLOUR);
    }

    /**
     * The edge's own colour on a dark page, held to the same rule, or null for the one the light colour gives.
     *
     * @return string|null A lowercase colour such as #7fb2e6.
     */
    public static function dark_colour(): ?string {
        return self::hex(self::SETTING_COLOUR_DARK);
    }

    /**
     * A stored colour as the stylesheet may read it, or null for anything but a hexadecimal one.
     *
     * @param string $setting One of the SETTING_COLOUR constants.
     * @return string|null
     */
    private static function hex(string $setting): ?string {
        $stored = trim((string) get_config(self::COMPONENT, $setting));
        if (!preg_match('/\A#?(?:[0-9a-f]{3}){1,2}\z/i', $stored)) {
            return null;
        }

        return '#' . strtolower(ltrim($stored, '#'));
    }

    /**
     * The navbar's ground, which the derived band must stand out from.
     *
     * What {@see \theme_dimensions\output\core_renderer::apply_navbar_style()} leaves on the page: Boost Union's navbarcolor
     * setting when it chose the dark or a coloured navbar, whoever paints the rest; its light default is the brand colour
     * under this theme's own navbar and the body's background once the navbar is handed back. A flavour's
     * look_navbarcolor is not seen here (the callback reads configuration only, never the page), so a flavour that
     * changes the navbar's colour chooses the band's colour as well.
     *
     * @return string One of the GROUND_ constants.
     */
    public static function ground(): string {
        global $CFG;

        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        require_once($CFG->dirroot . '/theme/boost_union/lib.php');
        $navbarcolor = get_config('theme_boost_union', 'navbarcolor');
        if ($navbarcolor === THEME_BOOST_UNION_SETTING_NAVBARCOLOR_DARK) {
            return self::GROUND_DARK;
        }
        if (
            $navbarcolor === THEME_BOOST_UNION_SETTING_NAVBARCOLOR_COLOREDLIGHT
            || $navbarcolor === THEME_BOOST_UNION_SETTING_NAVBARCOLOR_COLOREDDARK
        ) {
            return self::GROUND_PRIMARY;
        }

        $style = (string) get_config(self::COMPONENT, 'navbarstyle');
        return $style === (string) THEME_DIMENSIONS_SETTING_NAVBARSTYLE_INHERIT ? self::GROUND_LIGHT : self::GROUND_PRIMARY;
    }

    /**
     * Whether the adaptive dark palette keeps the navbar in the brand colour on a dark page.
     *
     * Its rule names the brand navbar with light text (scss/adaptivepalette.scss); every other navbar is the page's own
     * surface there, Boost Union's coloured one with dark text among them.
     *
     * @return bool
     */
    private static function keeps_brand_when_dark(): bool {
        return self::ground() === self::GROUND_PRIMARY
            && get_config('theme_boost_union', 'navbarcolor') !== THEME_BOOST_UNION_SETTING_NAVBARCOLOR_COLOREDLIGHT;
    }

    /**
     * The pre SCSS lines choosing the edge, its colour in either mode and its ground, written before scss/post.scss's own defaults.
     *
     * Each line is left out at its default (the band, no colour, the brand colour's ground), so a site that never saved
     * the settings compiles the same stylesheet as one that saved the defaults.
     *
     * @return string
     */
    public static function scss(): string {
        $scss = '';
        $style = self::current();
        if ($style !== self::BAND) {
            $scss .= "\n\$dimensions-navbar-edge: {$style} !default;\n";
        }
        $colour = self::colour();
        if ($colour !== null) {
            $scss .= "\n\$dimensions-navbar-edge-color: {$colour} !default;\n";
        }
        $dark = self::dark_colour();
        if ($dark !== null) {
            $scss .= "\n\$dimensions-navbar-edge-color-dark: {$dark} !default;\n";
        }
        $ground = self::ground();
        if ($ground !== self::GROUND_PRIMARY) {
            $scss .= "\n\$dimensions-navbar-edge-ground: {$ground} !default;\n";
        }
        if (!self::keeps_brand_when_dark()) {
            $scss .= "\n\$dimensions-navbar-edge-keeps-brand: false !default;\n";
        }
        return $scss;
    }
}
