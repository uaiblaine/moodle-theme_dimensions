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
 * Theme Dimensions - The site's maintenance mode at the theme's own doors
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Whether the site is closed for maintenance to whoever is asking, for the doors that never call require_login().
 *
 * Core asks it inside require_login() and, for a visitor, on the front page alone (public/index.php). The theme's public
 * pages, files and services call neither for a visitor or the guest account, so each of them asks here:
 *
 * - a page prints core's message ({@see require_open()}): the landing page, the public category page and the public calendar;
 * - a file is refused as any other the route does not serve: {@see landing\publicfiles::resolve()} and
 *   {@see category\branding::resolve()};
 * - a service gives its one refusal: {@see \theme_dimensions\external\get_public_category_rows} and the route
 *   {@see \theme_dimensions\route\controller\calendar_public}.
 *
 * maintenance_test lists the doors from the tree, so a new one has to say what it does.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class maintenance {
    /**
     * Whether the site is in maintenance and the current user may not work under it: the question of core's front page.
     *
     * @return bool
     */
    public static function is_closed(): bool {
        global $CFG;

        return !empty($CFG->maintenance_enabled)
            && !has_capability('moodle/site:maintenanceaccess', \core\context\system::instance());
    }

    /**
     * Ends the request with core's maintenance message where the site is closed to the current user, as require_login() does.
     *
     * @param \core\url $pageurl The address of the page asked for.
     */
    public static function require_open(\core\url $pageurl): void {
        global $PAGE;

        if (self::is_closed()) {
            $PAGE->set_url($pageurl);
            $PAGE->set_context(null);
            print_maintenance_message();
        }
    }
}
