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
 * Theme Dimensions - The interstitial page of the landing page's guest entry
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\landing\guestaccess;
use theme_dimensions\local\plaintext;

/**
 * The page an anonymous visitor of the guest entry's address gets: a message and one form.
 *
 * The form posts the session key and {@see guestaccess::ENTER_PARAM} to the landing page's own
 * address, where request::handle() logs the visitor in as the guest and sends them to the
 * course. On a site with autologinguests the module landingguest submits it as soon as the page
 * loads (unless the page was reached through the browser's history); the button is the same
 * submission for a browser without JavaScript. Without autologinguests nothing submits it: the
 * page says so and the visitor presses the button. A robot fetching the address for a link preview
 * runs no script and submits nothing, so it reads this page's head tags - the landing page's own,
 * registered by the request - and never opens a guest session.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class landing_guestentry implements \core\output\named_templatable, \core\output\renderable {
    /** @var string Component name for get_string calls. */
    private const COMPONENT = 'theme_dimensions';

    /** @var string The id of the form, which the module is handed. */
    public const FORM_ID = 'theme_dimensions-guestentry';

    /**
     * Constructor.
     *
     * @param \stdClass $course The course record.
     * @param \core\url $action Where the form posts: the landing page's own address.
     * @param bool $auto Whether the module submits the form on load; false when the visitor must press the button.
     */
    public function __construct(
        /** @var \stdClass The course record. */
        private readonly \stdClass $course,
        /** @var \core\url Where the form posts: the landing page's own address. */
        private readonly \core\url $action,
        /** @var bool Whether the module submits the form on load; false when the visitor must press the button. */
        private readonly bool $auto = true,
    ) {
    }

    /**
     * The template rendering this renderable.
     *
     * @param \core\output\renderer_base $renderer The renderer.
     * @return string The template name.
     */
    public function get_template_name(\core\output\renderer_base $renderer): string {
        return 'theme_dimensions/landing_guestentry';
    }

    /**
     * Export the page context.
     *
     * The course name travels in the plain spelling: the template's double stash escapes it once.
     *
     * @param \core\output\renderer_base $output The renderer.
     * @return \stdClass The template context.
     */
    public function export_for_template(\core\output\renderer_base $output): \stdClass {
        $context = \core\context\course::instance($this->course->id);
        $name = plaintext::format($this->course->fullname, $context);
        return (object) [
            'formid' => self::FORM_ID,
            'action' => $this->action->out(false),
            'field' => guestaccess::ENTER_PARAM,
            'sesskey' => sesskey(),
            'auto' => $this->auto,
            'heading' => $this->auto
                ? get_string('landing_guestentryheading', self::COMPONENT, $name)
                : get_string('landing_guestentryheadingpress', self::COMPONENT, $name),
            'message' => $this->auto
                ? get_string('landing_guestentrymessage', self::COMPONENT)
                : get_string('landing_guestentrymessagepress', self::COMPONENT),
            'button' => get_string('landing_guestentrybutton', self::COMPONENT),
        ];
    }
}
