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
 * Theme Dimensions - The logo variants for dark surfaces
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * The site's logo variants for dark surfaces: the files they are, when they apply, and the stylesheet that paints them.
 *
 * The files are Boost Union's dark mode logos, `theme_boost_union | logodarkmode` ({@see self::FULL}, the partner of its
 * `logo`) and `logocompactdarkmode` ({@see self::COMPACT}, the partner of its `logocompact`): the theme has no upload of its
 * own. A dark file is a variant, never a logo of its own: without its light partner it is not used, which is Boost
 * Union's rule as well, and the page shows what Boost Union shows (the site name, for the compact one).
 *
 * Boost Union draws those files as a second image, shown in place of the light one in the dark colour mode. That follows
 * the colour mode; the theme follows the surface, which is also dark under a `.navbar-dark` bar in the light mode. So in
 * the dark mode Boost Union's image is what the page shows and the stylesheet leaves it alone (scss/post.scss), and
 * the variant here paints the dark bar of the light mode with the same file.
 *
 * The stylesheet decides which surface is dark (scss/post.scss: the colour mode, a `.navbar-dark` bar, the nearest
 * `data-bs-theme` pin); this class decides
 * whether the rules that paint the variant are armed, which takes two facts recorded in two different places:
 *
 * - {@see self::url()}: the file, its light partner and an address {@see styleurl::safe()} accepts. Config only, never the
 *   page, because the extra SCSS callback asks it while the stylesheet is compiled, which also happens on the command
 *   line ({@see self::scss()}).
 * - {@see self::site_logo_in_force()}: the logo the page shows is the site's own, the way Boost Union's renderer
 *   resolves it (get_logo_url() and get_compact_logo_url()): an applicable flavour's look_logo or look_logocompact
 *   first, then the multi-tenancy extension's override, then the site setting. A page shows the flavour's logo while
 *   the site's dark file would describe another image, so the rules stay disarmed there. Each variant is decided on
 *   its own field: a flavour that replaces only the compact logo leaves the full one the site's.
 *
 * The renderer joins the two in {@see self::body_classes()}; the stylesheet's consumers are scoped under those classes.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class darklogo {
    /** @var string The full logo's dark variant: Boost Union's setting and its file area, the name being the same. */
    public const FULL = 'logodarkmode';

    /** @var string The compact logo's dark variant: Boost Union's setting and its file area. */
    public const COMPACT = 'logocompactdarkmode';

    /** @var string[] Both variants. */
    public const VARIANTS = [self::FULL, self::COMPACT];

    /** @var array Each variant => its light partner, a setting of theme_boost_union. */
    private const LIGHT = [self::FULL => 'logo', self::COMPACT => 'logocompact'];

    /**
     * @var array Each variant => the size its address asks for, the defaults of Boost Union's get_logo_url_darkmode() and
     *      get_compact_logo_url_darkmode(): the page's two uses of one file are then one address and one download.
     */
    private const SIZE = [self::FULL => '0x200', self::COMPACT => '300x300'];

    /** @var array Each variant => the flavour's field that replaces its light partner (theme_boost_union_flavours). */
    private const FLAVOUR_FIELD = [self::FULL => 'look_logo', self::COMPACT => 'look_logocompact'];

    /**
     * @var array Each variant => the image the multi-tenancy extension overrides it with, as Boost Union's renderer asks for
     *      it: 'loginlogo' in get_logo_url(), 'headerlogo' in get_compact_logo_url().
     */
    private const MWP_IMAGE = [self::FULL => 'loginlogo', self::COMPACT => 'headerlogo'];

    /** @var array Each variant => the body class that arms its rules. */
    public const BODY_CLASSES = [self::FULL => 'dimensions-darklogo-full', self::COMPACT => 'dimensions-darklogo-compact'];

    /** @var array Each variant => the stem of the custom properties scss/post.scss reads for it. */
    private const PROPERTY = [self::FULL => '--dimensions-logo', self::COMPACT => '--dimensions-logo-compact'];

    /**
     * @var string How far the light image is moved out of its own box on a dark surface.
     *
     * The light image is moved rather than faded: an <img> with opacity 0 hides its own background as well, which is
     * where the dark file is painted. Any length larger than the widest box works; the replaced content beyond the
     * content box is clipped.
     */
    private const SHIFT = '10000px';

    /**
     * The dark variant's address for a stylesheet, or null when it must not be painted.
     *
     * Null without the dark file, without its light partner in Boost Union, and for an address
     * {@see styleurl::safe()} refuses. The dark file is asked first, so a site without one pays one config read.
     *
     * The address is the one Boost Union's renderer composes for the site's own dark mode logo, on the file route Boost
     * Union serves without a login. Its renderer is not asked: it answers nothing while the colour modes are off, where a
     * navbar may still be dark, and it reads the page.
     *
     * @param string $variant {@see self::FULL} or {@see self::COMPACT}.
     * @return string|null
     */
    public static function url(string $variant): ?string {
        $file = (string) get_config('theme_boost_union', $variant);
        if ($file === '') {
            return null;
        }
        if (empty(get_config('theme_boost_union', self::LIGHT[$variant]))) {
            return null;
        }

        // Boost Union's route reads a size before the revision, and a segment that is no size as "do not resize", which
        // is what a vector image needs.
        $vector = in_array(pathinfo($file, PATHINFO_EXTENSION), ['svg', 'svgz'], true);
        $url = \core\url::make_pluginfile_url(
            \core\context\system::instance()->id,
            'theme_boost_union',
            $variant,
            ($vector ? '1' : self::SIZE[$variant]) . '/',
            theme_get_revision(),
            $file
        )->out(false);

        // A stylesheet context like the inline styles styleurl was written for: a quote would close url("..."), and
        // PARAM_URL already refuses the braces Sass would read as an interpolation.
        $url = styleurl::safe($url);

        return ($url === '') ? null : $url;
    }

    /**
     * Whether the logo of this variant on the current page is the site's own, as Boost Union's renderer resolves it.
     *
     * @param string $variant {@see self::FULL} or {@see self::COMPACT}.
     * @param \stdClass|null $flavour The Boost Union flavour that applies to the page, from {@see self::applied_flavour()}.
     * @return bool False when the flavour or the multi-tenancy extension replaces the logo.
     */
    public static function site_logo_in_force(string $variant, ?\stdClass $flavour): bool {
        if ($flavour !== null && !empty($flavour->{self::FLAVOUR_FIELD[$variant]})) {
            return false;
        }

        $branding = '\\local_boost_union_mwp\\local\\branding';
        if (
            \theme_boost_union\local\mwp::extension_present()
            && class_exists($branding)
            && method_exists($branding, 'get_overridden_image')
        ) {
            [$overridden] = $branding::get_overridden_image(self::MWP_IMAGE[$variant]);
            if ($overridden) {
                return false;
            }
        }

        return true;
    }

    /**
     * The Boost Union flavour that applies to the current page, or null.
     *
     * Boost Union's own lookup, the one its renderer and its body classes use. It reads the page, so only a renderer
     * may ask: never the SCSS callbacks, which also run on the command line.
     *
     * @return \stdClass|null The flavour's record.
     */
    public static function applied_flavour(): ?\stdClass {
        $flavour = \theme_boost_union\flavours\flavours::get_flavour_which_applies();

        return ($flavour instanceof \stdClass) ? $flavour : null;
    }

    /**
     * The body classes that arm the dark variants on the current page.
     *
     * A variant is armed only while its address exists and the logo in force is the site's own; the address is asked
     * first, so a site without a dark file pays one config read per variant.
     *
     * @param \stdClass|null $flavour The flavour that applies to the page.
     * @return string[]
     */
    public static function body_classes(?\stdClass $flavour): array {
        $classes = [];
        foreach (self::VARIANTS as $variant) {
            if (self::url($variant) !== null && self::site_logo_in_force($variant, $flavour)) {
                $classes[] = self::BODY_CLASSES[$variant];
            }
        }

        return $classes;
    }

    /**
     * The settings-driven half of the stylesheet: each available variant's address, declared on the root.
     *
     * Two properties per variant, the address and the shift that moves the light image out of its box, emitted together
     * and only with an address: a stylesheet compiled before the file existed leaves the light image where it is.
     * scss/post.scss hands them to the dark surfaces and its consumers read them under the body classes.
     *
     * @return string SCSS, '' when no variant is available.
     */
    public static function scss(): string {
        $declarations = '';
        foreach (self::VARIANTS as $variant) {
            $url = self::url($variant);
            if ($url === null) {
                continue;
            }
            $declarations .= '    ' . self::PROPERTY[$variant] . '-dark-src: url("' . $url . '");' . "\n";
            $declarations .= '    ' . self::PROPERTY[$variant] . '-dark-shift: ' . self::SHIFT . ';' . "\n";
        }
        if ($declarations === '') {
            return '';
        }

        return "\n:root {\n" . $declarations . "}\n";
    }
}
