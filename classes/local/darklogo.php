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
 * Theme Dimensions - The compact logo's variant for dark surfaces
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * The compact logo's variant for dark surfaces: the file it is, when it applies, and the stylesheet that paints it.
 *
 * The file is Boost Union's dark mode compact logo: the site's `theme_boost_union | logocompactdarkmode`
 * ({@see self::COMPACT}, the partner of its `logocompact`), or the `look_logocompactdarkmode` of a flavour that has a
 * compact logo of its own. The theme has no upload of its own. A dark file is a variant, never a logo of its own:
 * without its light partner on the same level it is not used, which is Boost Union's rule as well, and the page shows
 * what Boost Union shows.
 *
 * Boost Union draws that file as a second image, shown in place of the light one in the dark colour mode. That follows
 * the colour mode; the theme follows the surface, which is also dark under a `.navbar-dark` bar in the light mode. So in
 * the dark mode Boost Union's image is what the page shows and the stylesheet leaves it alone (scss/post.scss), and
 * the variant here paints the dark bar of the light mode with the same file.
 *
 * Only the compact logo has such a surface. The full logo ({@see self::FULL}) is drawn on the login page's own
 * ground, which is dark in the dark colour mode alone, where Boost Union's swap already shows the dark file: the theme
 * paints nothing for it, and the name is kept for the upgrade that moved the theme's retired upload there
 * ({@see darklogoupgrade}).
 *
 * The stylesheet decides which surface is dark (scss/post.scss: the colour mode, a `.navbar-dark` bar, the nearest
 * `data-bs-theme` pin); this class decides whether the rules that paint the variant are armed, and with which file,
 * from two facts recorded in two different places:
 *
 * - The addresses, which the extra SCSS callback writes into the stylesheet ({@see self::scss()}): the site's
 *   ({@see self::url()}) in every sheet, and a flavour's ({@see self::flavour_url()}) in that flavour's own sheet, under
 *   a name of its own. Config and the flavour's row only, never the page, because the callback also runs on the
 *   command line.
 * - The logo the page shows, the way Boost Union's renderer resolves it (get_compact_logo_url()): an applicable
 *   flavour's look_logocompact first, then the multi-tenancy extension's override, then the site setting.
 *   {@see self::body_classes()} arms the site's file only while the logo shown is the site's own, and a flavour's file
 *   only on that flavour's pages, with a second class that points the rules at the flavour's address. A page that got
 *   another sheet than its flavour's (slash arguments off, a sheet still being built) finds no such address and keeps
 *   the light image, never another organisation's logo.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class darklogo {
    /** @var string The full logo's dark partner: Boost Union's setting and its file area, the name being the same. */
    public const FULL = 'logodarkmode';

    /** @var string The compact logo's dark partner: Boost Union's setting and its file area. */
    public const COMPACT = 'logocompactdarkmode';

    /** @var string The compact logo, a setting of theme_boost_union: the light partner the dark file needs. */
    private const LIGHT = 'logocompact';

    /** @var string A flavour's own compact logo (theme_boost_union_flavours), which replaces the site's on its pages. */
    private const FLAVOUR_LIGHT = 'look_logocompact';

    /** @var string That logo's dark partner, a field of the flavour. */
    private const FLAVOUR_DARK = 'look_logocompactdarkmode';

    /** @var string The file area of a flavour's dark compact logo, the flavour's id being the item. */
    private const FLAVOUR_AREA = 'flavours_look_logocompactdarkmode';

    /**
     * @var string The size the addresses ask for, the default of Boost Union's get_compact_logo_url_darkmode(): the
     *      page's two uses of one file are then one address and one download.
     */
    private const SIZE = '300x300';

    /** @var string The image the multi-tenancy extension overrides the compact logo with, as Boost Union asks for it. */
    private const MWP_IMAGE = 'headerlogo';

    /** @var string The body class that arms the rules. */
    public const BODY_CLASS = 'dimensions-darklogo-compact';

    /** @var string The body class that points the rules at the flavour's address, beside {@see self::BODY_CLASS}. */
    public const FLAVOUR_BODY_CLASS = 'dimensions-darklogo-flavour';

    /** @var string The stem of the custom properties scss/post.scss reads for the site's file. */
    private const PROPERTY = '--dimensions-logo-compact';

    /** @var string The stem of the ones it reads for a flavour's file, declared in that flavour's sheet alone. */
    private const FLAVOUR_PROPERTY = '--dimensions-logo-compact-flavour';

    /**
     * @var string How far the light image is moved out of its own box on a dark surface.
     *
     * The light image is moved rather than faded: an <img> with opacity 0 hides its own background as well, which is
     * where the dark file is painted. Any length larger than the widest box works; the replaced content beyond the
     * content box is clipped.
     */
    private const SHIFT = '10000px';

    /**
     * The address of the site's dark compact logo for a stylesheet, or null when it must not be painted.
     *
     * Null without the dark file, without its light partner in Boost Union, and for an address
     * {@see styleurl::safe()} refuses. The dark file is asked first, so a site without one pays one config read.
     *
     * The address is the one Boost Union's renderer composes for the site's own dark mode logo, on the file route Boost
     * Union serves without a login. Its renderer is not asked: it answers nothing while the colour modes are off, where a
     * navbar may still be dark, and it reads the page.
     *
     * @return string|null
     */
    public static function url(): ?string {
        $file = (string) get_config('theme_boost_union', self::COMPACT);
        if ($file === '') {
            return null;
        }
        if (empty(get_config('theme_boost_union', self::LIGHT))) {
            return null;
        }

        return self::address(self::COMPACT, '', $file);
    }

    /**
     * The address of a flavour's dark compact logo for a stylesheet, or null when it must not be painted.
     *
     * Null without the flavour's dark file, without the flavour's own light compact logo (Boost Union's "same level"
     * rule: a flavour's dark file beside the site's light logo is not used), and for an address
     * {@see styleurl::safe()} refuses. The address is the one Boost Union's renderer composes for it.
     *
     * @param \stdClass $flavour The flavour's record, or an object carrying its id and its two compact logo fields.
     * @return string|null
     */
    public static function flavour_url(\stdClass $flavour): ?string {
        $dark = (string) ($flavour->{self::FLAVOUR_DARK} ?? '');
        if ($dark === '') {
            return null;
        }
        if (empty($flavour->{self::FLAVOUR_LIGHT})) {
            return null;
        }

        return self::address(self::FLAVOUR_AREA, ((int) $flavour->id) . '/', '/' . $dark);
    }

    /**
     * An address on Boost Union's file route, as its renderer composes one, made safe for a stylesheet.
     *
     * @param string $area The file area.
     * @param string $item The path before the size: '' for a site setting, a flavour's id and a slash for a flavour.
     * @param string $file The file's path and name, with its leading slash.
     * @return string|null Null for an address {@see styleurl::safe()} refuses.
     */
    private static function address(string $area, string $item, string $file): ?string {
        // Boost Union's route reads a size before the revision, and a segment that is no size as "do not resize", which
        // is what a vector image needs.
        $vector = in_array(pathinfo($file, PATHINFO_EXTENSION), ['svg', 'svgz'], true);
        $url = \core\url::make_pluginfile_url(
            \core\context\system::instance()->id,
            'theme_boost_union',
            $area,
            $item . ($vector ? '1' : self::SIZE) . '/',
            theme_get_revision(),
            $file
        )->out(false);

        // A stylesheet context like the inline styles styleurl was written for: a quote would close url("..."), and
        // PARAM_URL already refuses the braces Sass would read as an interpolation.
        $url = styleurl::safe($url);

        return ($url === '') ? null : $url;
    }

    /**
     * Whether the flavour replaces the compact logo on its pages, as Boost Union's renderer decides it.
     *
     * @param \stdClass|null $flavour The Boost Union flavour that applies to the page, from {@see self::applied_flavour()}.
     * @return bool
     */
    public static function flavour_logo_in_force(?\stdClass $flavour): bool {
        return $flavour !== null && !empty($flavour->{self::FLAVOUR_LIGHT});
    }

    /**
     * Whether the multi-tenancy extension replaces the compact logo on the current page.
     *
     * @return bool
     */
    public static function tenant_logo_in_force(): bool {
        $branding = '\\local_boost_union_mwp\\local\\branding';
        if (
            \theme_boost_union\local\mwp::extension_present()
            && class_exists($branding)
            && method_exists($branding, 'get_overridden_image')
        ) {
            [$overridden] = $branding::get_overridden_image(self::MWP_IMAGE);
            if ($overridden) {
                return true;
            }
        }

        return false;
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
     * The body classes that arm the dark variant on the current page.
     *
     * Boost Union's order decides whose logo the page shows, and only that level's dark file is painted over it: a
     * flavour with a compact logo of its own gets its own dark file or none, never the site's. For the site's logo the
     * address is asked first, so a site without a dark file pays one config read.
     *
     * @param \stdClass|null $flavour The flavour that applies to the page.
     * @return string[]
     */
    public static function body_classes(?\stdClass $flavour): array {
        if (self::flavour_logo_in_force($flavour)) {
            return (self::flavour_url($flavour) !== null) ? [self::BODY_CLASS, self::FLAVOUR_BODY_CLASS] : [];
        }
        if (self::url() !== null && !self::tenant_logo_in_force()) {
            return [self::BODY_CLASS];
        }

        return [];
    }

    /**
     * The settings-driven half of the stylesheet: the addresses, declared on the root.
     *
     * Two properties per address, the address and the shift that moves the light image out of its box, emitted together
     * and only with an address: a stylesheet compiled before the file existed leaves the light image where it is.
     * scss/post.scss hands them to the dark surfaces and its consumers read them under the body classes.
     *
     * The site's address is in every sheet. A flavour's is in the sheet Boost Union compiles for that flavour, which
     * its flavours/styles.php names in a global ({@see darkpalette::control_scss()} reads it the same way), and under
     * a name of its own, so the site's sheet can never paint it; a flavour's sheet carries the site's as well, for a
     * flavour that leaves the compact logo to the site.
     *
     * @return string SCSS, '' when no address is available.
     */
    public static function scss(): string {
        global $themeboostunionappliedflavour;

        $addresses = [self::PROPERTY => self::url()];
        if (!empty($themeboostunionappliedflavour)) {
            $addresses[self::FLAVOUR_PROPERTY] = self::flavour_url(self::compiled_flavour((int) $themeboostunionappliedflavour));
        }

        $declarations = '';
        foreach ($addresses as $property => $url) {
            if ($url === null) {
                continue;
            }
            $declarations .= '    ' . $property . '-dark-src: url("' . $url . '");' . "\n";
            $declarations .= '    ' . $property . '-dark-shift: ' . self::SHIFT . ';' . "\n";
        }
        if ($declarations === '') {
            return '';
        }

        return "\n:root {\n" . $declarations . "}\n";
    }

    /**
     * The compact logo fields of the flavour whose sheet is being compiled.
     *
     * Read through the helper Boost Union keeps for the SCSS generation, which fetches the row by id and never asks
     * the page. A flavour deleted since the address was written answers no field, and so no address.
     *
     * @param int $flavourid The flavour's id.
     * @return \stdClass Its id and its two compact logo fields, empty where it has none.
     */
    private static function compiled_flavour(int $flavourid): \stdClass {
        $flavour = (object) ['id' => $flavourid];
        foreach ([self::FLAVOUR_LIGHT, self::FLAVOUR_DARK] as $field) {
            $flavour->{$field} = (string) \theme_boost_union\flavours\flavours::get_flavour_config_item_for_flavourid(
                (string) $flavourid,
                $field
            );
        }

        return $flavour;
    }
}
