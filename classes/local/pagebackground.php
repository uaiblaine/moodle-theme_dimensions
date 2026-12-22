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
 * Theme Dimensions - Boost Union's page background image in this theme's stylesheet
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Boost Union's page background image, as Boost core prints it, for this theme's compile, exactly once.
 *
 * Boost core writes the rule in theme_boost_get_extra_scss() from the setting of the theme it is handed, and core hands
 * it this theme, which has no such setting. Boost Union makes up for it in its own extra SCSS, for child themes only:
 * when theme_boost_union_is_active_childtheme() reads $PAGE as another theme, it prints Boost core's extra SCSS for Boost
 * Union, the image among it. $PAGE in styles.php is the site theme, so that happens when the site theme is this one and
 * not when this sheet serves a course or category under a Boost Union site. This class prints the same rule from Boost
 * Union's setting in the second case only, deciding from Boost Union's own function so that it follows it. Boost Union's
 * extra SCSS still prints the position, the repeat and the attachment, and a flavour's own image.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pagebackground {
    /**
     * Whether Boost Union's extra SCSS prints Boost core's for Boost Union, and with it the page background image.
     *
     * The fact Boost Union's callback decides on, read through the same function: whatever $PAGE is in this compile,
     * including on the command line, it is the same for both.
     *
     * @return bool
     */
    public static function printed_by_boost_union(): bool {
        global $CFG;
        require_once($CFG->dirroot . '/theme/boost_union/lib.php');

        return theme_boost_union_is_active_childtheme();
    }

    /**
     * The rule for this theme's extra SCSS: '' when Boost Union's callback, which core calls before this theme's, prints it.
     *
     * @return string SCSS.
     */
    public static function extra_scss(): string {
        return self::printed_by_boost_union() ? '' : self::scss();
    }

    /**
     * The rule, or '' while Boost Union has no page background image.
     *
     * Mirrors theme_boost_get_extra_scss() (theme/boost/lib.php): the image from md up, covering the page. The address is
     * the one theme_config::setting_file_url() builds, made with make_pluginfile_url() instead: setting_file_url() answers
     * a scheme-relative address (//host/...), which {@see styleurl::safe()}, the guard of the url('...') it is printed in,
     * refuses. Config and file settings only, never the page: the compile also runs on the command line. Whether to print
     * it is {@see self::extra_scss()}'s question.
     *
     * Under :where(), of no specificity: core compiles this after Boost Union's extra SCSS, which carries a flavour's raw
     * SCSS, so a plain body rule would replace the background a flavour writes there.
     *
     * @return string SCSS.
     */
    public static function scss(): string {
        $filepath = (string) get_config('theme_boost_union', 'backgroundimage');
        if (trim($filepath, '/') === '') {
            return '';
        }
        $url = \core\url::make_pluginfile_url(
            \context_system::instance()->id,
            'theme_boost_union',
            'backgroundimage',
            theme_get_revision(),
            '/',
            ltrim($filepath, '/')
        )->out(false);
        $url = styleurl::safe($url);
        if ($url === '') {
            return '';
        }

        return "\n@media (min-width: 768px) {\n    :where(body) {\n        background-image: url('{$url}');\n"
            . "        background-size: cover;\n    }\n}\n";
    }
}
