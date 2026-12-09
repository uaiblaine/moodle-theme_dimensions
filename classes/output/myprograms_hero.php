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
 * Theme Dimensions - The header of a learner's "My programs"
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

/**
 * The header of tool_muprog's "My programs", drawn as the page header with the program cards under it, and the
 * registry that carries the page from the start of the header to muprog's heading.
 *
 * Armed by {@see \theme_dimensions\local\hook\output\program_page_arm} at the start of the header, for a page
 * {@see \theme_dimensions\local\programs\learnerlist} decided; drawn by the core renderer's full_header(), which keeps
 * core's breadcrumb, page heading button (muprog's catalogue button) and header actions. muprog prints its title as a
 * heading right after the header and its report after that: the core renderer's heading() hands that one heading to
 * {@see self::claims_heading()}, which turns it into "All my programs", the anchor of the filter line's "All". The
 * registry is static: a test that draws the page resets it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class myprograms_hero implements \core\output\named_templatable, \core\output\renderable {
    /** @var self|null The header armed for the page being rendered. */
    private static ?self $current = null;

    /** @var bool Whether muprog's heading was taken over already: only the first is the report's. */
    private bool $claimed = false;

    /**
     * Constructor.
     *
     * @param myprograms_page $page The page the header belongs to.
     */
    public function __construct(
        /** @var myprograms_page The page the header belongs to. */
        private readonly myprograms_page $page,
    ) {
    }

    /**
     * Arm a header for the page being rendered.
     *
     * @param self $hero The header.
     * @return void
     */
    public static function arm(self $hero): void {
        self::$current = $hero;
    }

    /**
     * The header armed for the page being rendered, or null.
     *
     * @return self|null
     */
    public static function current(): ?self {
        return self::$current;
    }

    /**
     * Disarm the registry.
     *
     * @return void
     */
    public static function reset(): void {
        self::$current = null;
    }

    /**
     * The page this header belongs to.
     *
     * @return myprograms_page
     */
    public function page(): myprograms_page {
        return $this->page;
    }

    /**
     * Whether a heading is muprog's title above its report, the one "All my programs" takes over: its own string at
     * the level muprog prints it, the first time only: admin/tool/muprog/my/index.php prints
     * `$OUTPUT->heading($title)` right after the header (snapshot learnerlist.php.muprog_my_index.upstream).
     *
     * @param string $text The heading's text.
     * @param int $level The heading's level.
     * @return bool
     */
    public function claims_heading(string $text, int $level): bool {
        if ($this->claimed || $level !== 2 || $text !== get_string('myprograms', 'tool_muprog')) {
            return false;
        }
        $this->claimed = true;
        return true;
    }

    /**
     * The template rendering this renderable.
     *
     * @param \core\output\renderer_base $renderer The renderer.
     * @return string The template name.
     */
    public function get_template_name(\core\output\renderer_base $renderer): string {
        return 'theme_dimensions/myprograms_header';
    }

    /**
     * Export the header's context: the page's own, with core's breadcrumb, page heading button, actions and extras.
     *
     * @param \core\output\renderer_base $output The renderer.
     * @return \stdClass The template context.
     */
    public function export_for_template(\core\output\renderer_base $output): \stdClass {
        global $PAGE;

        $context = clone $this->page->export_for_template($output);
        $context->hasnavbar = empty($PAGE->layout_options['nonavbar']);
        $context->navbar = $context->hasnavbar ? $output->navbar() : '';
        $context->pageheadingbutton = $output->page_heading_button();
        $context->headeractions = $PAGE->get_header_actions();
        $context->headerextras = $PAGE->get_header_extras();
        $context->hasheaderextras = !empty($context->headerextras);
        return $context;
    }
}
