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
 * Theme Dimensions - Whether tool_muprog's program page gets the theme's view
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

/**
 * The one decision of the learner's program page: whether the page whose header is starting is tool_muprog's
 * my/program.php for the session user's own live allocation, drawn by this theme.
 *
 * muprog's script has decided everything before its header (login, the guest, the program neither draft nor archived,
 * the allocation not archived, `tool/muprog:viewuserprograms` for another user's page), repaired the enrolments,
 * triggered the notifications and logged the view; the theme only draws. So this reads what the script recorded on the
 * page, never the request: the page type, the address and the layout muprog set, and the page's context, which muprog
 * sets to the user context of the `userid` it was asked for (the session user's when absent). The address and the
 * layout tell muprog's page from the pages core prints in its place on the same page object: the error page after an
 * exception keeps the page type and the context and replaces the address with the site's root, and a redirect page
 * sets the `redirect` layout. A manager looking at somebody else's programs, an
 * administrator included, keeps muprog's own page; so does anything the reader does not answer
 * ({@see programs::page()}), and a program with more steps than the reader draws ({@see programs::STEPS}), whose rest
 * only muprog's table shows. A "log in as" session confined to a course keeps muprog's page too: the reader answers
 * it nothing ({@see programs::page()}), since the theme's page shows the progress of courses outside that course and
 * the certificate's address, which tool_certificate opens to the session's user.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class learnerpage {
    /** @var string The page type core derives for admin/tool/muprog/my/program.php. */
    public const PAGETYPE = 'admin-tool-muprog-my-program';

    /** @var string The theme that draws the view: another theme has neither the renderer override nor the header. */
    public const THEME = 'dimensions';

    /** @var string The script whose page this is: core keeps the page type when an error page replaces the address. */
    public const PATH = '/admin/tool/muprog/my/program.php';

    /** @var string The layout muprog's script sets; core's error and redirect pages set their own. */
    public const LAYOUT = 'report';

    /**
     * The reader's answer for this page, or null when muprog's own page stands.
     *
     * @param \moodle_page $page The page whose header is starting.
     * @param int $now The instant the states are decided for.
     * @return array|null {@see programs::page()}'s answer.
     */
    public static function decide(\moodle_page $page, int $now): ?array {
        global $USER;

        if ($page->pagetype !== self::PAGETYPE) {
            return null;
        }
        if (!isloggedin() || isguestuser()) {
            return null;
        }
        if (!$page->has_set_url() || !$page->url->compare(new \core\url(self::PATH), URL_MATCH_BASE)) {
            return null;
        }
        if ($page->pagelayout !== self::LAYOUT) {
            return null;
        }
        if ($page->theme->name !== self::THEME) {
            return null;
        }
        // Whose page it is: the user context muprog set from its `userid`, which must be the session user's own.
        $context = $page->context;
        if ((int) $context->contextlevel !== CONTEXT_USER || (int) $context->instanceid !== (int) $USER->id) {
            return null;
        }
        $programid = (int) $page->url->get_param('id');
        $answer = programs::page($programid, $now);
        if ($answer === null || $answer['truncated']) {
            return null;
        }
        return $answer;
    }
}
