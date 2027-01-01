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
 * Theme Dimensions - Where the theme's layout of the Workshop activity applies
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * The switch of the theme's Workshop layout, and the pages of mod_workshop it draws.
 *
 * The switch ships off. Off, the stylesheet is not compiled (lib.php), no page carries a class of the feature and the
 * renderer ({@see \theme_dimensions\output\mod_workshop_renderer}) returns core's markup as it is.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class workshop {
    /** @var string Component name, used for the config read. */
    public const COMPONENT = 'theme_dimensions';

    /** @var string The switch's setting. */
    public const SETTING = 'workshopdesign';

    /** @var string The body class of every page of the activity, which scopes the rules of the phone. */
    public const BODY_CLASS = 'dimensions-workshop';

    /** @var string The body class of the pages that lay the work beside its assessment. */
    public const DESK_CLASS = 'dimensions-workshop-desk';

    /** @var string The body class of the pages the theme draws itself: the activity's own and the allocation. */
    public const PAGE_CLASS = 'dimensions-workshop-page';

    /** @var array The page types with a work and its assessment form: a colleague's work, and an example. */
    private const DESK_PAGETYPES = ['mod-workshop-assessment', 'mod-workshop-exassessment'];

    /** @var string The page type of the page that gives out the works. */
    private const ALLOCATION_PAGETYPE = 'mod-workshop-allocation';

    /** @var string The page type of the activity's own page. */
    private const VIEW_PAGETYPE = 'mod-workshop-view';

    /**
     * @var array The capabilities for which core's page prints something the learner's page does not: who holds one of
     *      them keeps core's page. They are the ones mod_workshop's renderer and user plan ask for.
     */
    public const STAFF_CAPABILITIES = [
        'moodle/course:manageactivities',
        'mod/workshop:allocate',
        'mod/workshop:editdimensions',
        'mod/workshop:manageexamples',
        'mod/workshop:overridegrades',
        'mod/workshop:switchphase',
        'mod/workshop:viewallassessments',
        'mod/workshop:viewallsubmissions',
    ];

    /**
     * Whether the site uses the theme's layout of the activity.
     *
     * Only an explicit Yes reads as on, so a site that never saved the setting agrees with its settings page.
     *
     * @return bool
     */
    public static function enabled(): bool {
        return ((int) get_config(self::COMPONENT, self::SETTING)) === yesno::YES;
    }

    /**
     * Whether a page lays the work beside its assessment.
     *
     * @param \moodle_page $page The page being rendered.
     * @return bool
     */
    public static function is_desk(\moodle_page $page): bool {
        return in_array($page->pagetype, self::DESK_PAGETYPES, true) && self::enabled();
    }

    /**
     * Whether the theme draws the activity's page as a learner's: what to do now, the works to assess, the result.
     *
     * A learner sends a work or assesses one, and manages nothing. A teacher has a page of their own
     * ({@see self::is_staff_page()}), and a visitor who may only look at the activity keeps core's.
     *
     * @param \moodle_page $page The page being rendered.
     * @return bool
     */
    public static function is_learner_page(\moodle_page $page): bool {
        return $page->pagetype === self::VIEW_PAGETYPE
            && self::enabled()
            && $page->context->contextlevel == CONTEXT_MODULE
            && has_any_capability(['mod/workshop:submit', 'mod/workshop:peerassess'], $page->context)
            && !has_any_capability(self::STAFF_CAPABILITIES, $page->context);
    }

    /**
     * Whether the theme draws the activity's page as a teacher's: what needs them, who sent a work and who is behind.
     *
     * It takes one capability of a teacher, and each part of the page asks for its own. Who also sends a work keeps core's
     * page, which has both parts; an administrator, who may do everything without a role for it, does not count as such.
     *
     * @param \moodle_page $page The page being rendered.
     * @return bool
     */
    public static function is_staff_page(\moodle_page $page): bool {
        return $page->pagetype === self::VIEW_PAGETYPE
            && self::enabled()
            && $page->context->contextlevel == CONTEXT_MODULE
            && has_any_capability(self::STAFF_CAPABILITIES, $page->context)
            && !has_capability('mod/workshop:submit', $page->context, null, false);
    }

    /**
     * The body classes a page carries for this feature.
     *
     * @param \moodle_page $page The page being rendered.
     * @return array The class names, none outside the activity or while the switch is off.
     */
    public static function body_classes(\moodle_page $page): array {
        if (!str_starts_with((string) $page->pagetype, 'mod-workshop-') || !self::enabled()) {
            return [];
        }
        return array_merge(
            [self::BODY_CLASS],
            self::is_desk($page) ? [self::DESK_CLASS] : [],
            $page->pagetype === self::ALLOCATION_PAGETYPE || self::is_learner_page($page) || self::is_staff_page($page)
                ? [self::PAGE_CLASS]
                : []
        );
    }
}
