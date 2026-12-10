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
 * Theme Dimensions - Whether tool_muprog's "My programs" gets the theme's cards
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

/**
 * The one decision of "My programs": whether the page whose header is starting is tool_muprog's my/index.php for the
 * session user's own list, drawn by this theme with program cards above muprog's report.
 *
 * muprog's script has decided everything before its header (login, the guest, its report's access, which asks
 * `tool/muprog:viewuserprograms` for another user's list) and printed nothing; the theme only draws. So, as
 * {@see learnerpage} does, this reads what the script recorded on the page, never the request's `userid`: the page
 * type, the address and the layout muprog set (which tell its page from core's error and redirect pages on the same
 * page object), and the page's context, which muprog's report sets to the user context of the `userid` it was asked
 * for (the session user's when absent). A manager looking at somebody else's programs, an administrator included,
 * keeps muprog's own page; so does a learner the reader draws no card for ({@see programs::mine()}), and a "log in
 * as" session confined to a course, whose programs reach beyond it.
 *
 * The one value taken from the request is the theme's own list choice, {@see PARAM}, read only once the page is
 * decided, as one scalar ({@see requested()}) and through an allowlist ({@see completed()}): it chooses between two
 * lists of the session user's own programs and reaches no query.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class learnerlist {
    /** @var string The page type core derives for admin/tool/muprog/my/index.php. */
    public const PAGETYPE = 'admin-tool-muprog-my-index';

    /** @var string The theme that draws the cards: another theme has neither the header nor the heading. */
    public const THEME = 'dimensions';

    /** @var string The script whose page this is: core keeps the page type when an error page replaces the address. */
    public const PATH = '/admin/tool/muprog/my/index.php';

    /** @var string The layout muprog's script sets; core's error and redirect pages set their own. */
    public const LAYOUT = 'report';

    /** @var string The theme's own query parameter choosing the list of cards; muprog's report never reads it. */
    public const PARAM = 'dimprograms';

    /** @var string The one value of {@see PARAM} that chooses the completed programs. */
    public const COMPLETED = 'completed';

    /**
     * The reader's cards for this page, or null when muprog's own page stands.
     *
     * @param \moodle_page $page The page whose header is starting.
     * @param int $now The instant the states are decided for.
     * @return array|null {@see programs::mine()}'s answer.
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
        // Whose list it is: the user context muprog's report set from its `userid`, which must be the session user's.
        $context = $page->context;
        if ((int) $context->contextlevel !== CONTEXT_USER || (int) $context->instanceid !== (int) $USER->id) {
            return null;
        }
        return programs::mine(self::completed(self::requested()), $now);
    }

    /**
     * The list asked for, as the request carries {@see PARAM}: where core's optional_param() reads it (the posted value
     * first, then the address's), but only as one scalar. An array, which optional_param() refuses by throwing, reads
     * as no choice: the header hook runs again inside core's error page, and a throw there breaks that page too.
     *
     * @return string PARAM_ALPHA, '' for none.
     */
    public static function requested(): string {
        $raw = $_POST[self::PARAM] ?? $_GET[self::PARAM] ?? '';
        return is_string($raw) ? clean_param($raw, PARAM_ALPHA) : '';
    }

    /**
     * Whether the list asked for is the completed programs: only for {@see COMPLETED} exactly; anything else, its
     * absence included, is the default, the programs in progress.
     *
     * @param string $raw The parameter's value.
     * @return bool
     */
    public static function completed(string $raw): bool {
        return $raw === self::COMPLETED;
    }
}
