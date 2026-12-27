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
 * Theme Dimensions - The selection model of a course's page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * When a course is a selection: a public contest, a prize or an internal selection, run over mod_noticeboard.
 *
 * A select stores the position of its line, and a site may have a fourth line of its own in the page model's. So a stored
 * {@see landingfields::MODEL_CONTEST} is a selection only while the theme remembers that it wrote that line
 * ({@see LINE_CONFIG}) and the activity is enabled. Otherwise it is what any value the theme does not know is: a course's
 * page, with no kind on its card.
 *
 * mod_noticeboard is optional: the theme asks for it here and never declares it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contest {
    /** @var string The activity module whose notices and schedule are a selection's page. */
    public const MODNAME = 'noticeboard';

    /**
     * @var string The setting that remembers the theme wrote the fourth line of the page model select.
     *
     * It says something of this site's field, so it is on no settings page, and the settings transfer, which reads those
     * pages, leaves it out.
     */
    public const LINE_CONFIG = 'landingcontestline';

    /**
     * @var string[] The course fields a selection's page draws nothing of: its texts, dates and facts are the activity's.
     *
     * The course form hides them and {@see landingfields::coherent()} reads them as empty. The crests stay, for the
     * showcase's card, and so do the public description and the share picture, for the head tags.
     */
    public const UNUSED = [
        landingfields::SHORTNAME_MODALITY,
        landingfields::SHORTNAME_WORKLOAD,
        landingfields::SHORTNAME_FORMAT,
        landingfields::SHORTNAME_LIVECLASSES,
        landingfields::SHORTNAME_LIVECLASSESWHEN,
        landingfields::SHORTNAME_INPERSONWORKLOAD,
        landingfields::SHORTNAME_MEETINGS,
        landingfields::SHORTNAME_AUDIENCE,
        landingfields::SHORTNAME_PROGRAMME,
        landingfields::SHORTNAME_CERTIFICATION,
        landingfields::SHORTNAME_CITY,
        landingfields::SHORTNAME_VENUE,
        landingfields::SHORTNAME_ADDRESS,
        landingfields::SHORTNAME_VIDEOURL,
    ];

    /**
     * Whether selections exist on this site: mod_noticeboard is installed and enabled.
     *
     * @return bool
     */
    public static function available(): bool {
        if (\core_component::get_component_directory('mod_' . self::MODNAME) === null) {
            return false;
        }
        return isset(\core_plugin_manager::instance()->get_enabled_plugins('mod')[self::MODNAME]);
    }

    /**
     * Whether a stored page model is a selection's.
     *
     * @param int $model The stored value, 0 for none.
     * @return bool
     */
    public static function is(int $model): bool {
        return $model === landingfields::MODEL_CONTEST && self::wrote_line() && self::available();
    }

    /**
     * The page model a surface that has no words for a selection names it by: the course's.
     *
     * @param int $model The stored value, 0 for none.
     * @return int The same value for any other model.
     */
    public static function named_as(int $model): int {
        return self::is($model) ? landingfields::MODEL_COURSE : $model;
    }

    /**
     * Whether the selection line of the page model is withheld from the choices offered on this site.
     *
     * Asked through {@see landingfields::hides_option()}, beside the trail's.
     *
     * @param string $shortname The select field's shortname.
     * @param int $value The line's stored value (1-based position).
     * @return bool
     */
    public static function hides_option(string $shortname, int $value): bool {
        return $shortname === landingfields::SHORTNAME_MODEL
            && $value === landingfields::MODEL_CONTEST
            && (self::wrote_line() || landingfields::option_lines($shortname) === null)
            && !self::available();
    }

    /**
     * Whether the theme wrote the fourth line of the page model select.
     *
     * @return bool
     */
    private static function wrote_line(): bool {
        return (bool) get_config(landingfields::COMPONENT, self::LINE_CONFIG);
    }

    /**
     * Remember that the theme wrote the fourth line of the page model select.
     *
     * @return void
     */
    public static function remember_line(): void {
        set_config(self::LINE_CONFIG, 1, landingfields::COMPONENT);
    }
}
