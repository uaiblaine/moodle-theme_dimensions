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
 * Theme Dimensions - The hero of a learner's program page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

/**
 * The hero of tool_muprog's program page, drawn as the page header, and the registry that carries the page's
 * context from the header to the body.
 *
 * Armed by {@see \theme_dimensions\local\hook\output\program_page_arm} at the start of the header, for a page
 * {@see \theme_dimensions\local\programs\learnerpage} decided; drawn by the core renderer's full_header() and, below
 * it, by the muprog renderer's override ({@see \theme_dimensions\output\tool_muprog\my_renderer}), both from
 * {@see program_page}'s one export.
 * The header keeps core's breadcrumb, page heading button (muprog's management menu) and header actions. The
 * registry is static: a test that draws a program page resets it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class program_hero implements \core\output\named_templatable, \core\output\renderable {
    /** @var self|null The hero armed for the page being rendered. */
    private static ?self $current = null;

    /**
     * Constructor.
     *
     * @param program_page $page The program page the hero belongs to.
     */
    public function __construct(
        /** @var program_page The program page the hero belongs to. */
        private readonly program_page $page,
    ) {
    }

    /**
     * Arm a hero for the page being rendered.
     *
     * @param self $hero The hero.
     * @return void
     */
    public static function arm(self $hero): void {
        self::$current = $hero;
    }

    /**
     * The hero armed for the page being rendered, or null.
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
     * The program page this hero belongs to.
     *
     * @return program_page
     */
    public function page(): program_page {
        return $this->page;
    }

    /**
     * The template rendering this renderable.
     *
     * @param \core\output\renderer_base $renderer The renderer.
     * @return string The template name.
     */
    public function get_template_name(\core\output\renderer_base $renderer): string {
        return 'theme_dimensions/program_header';
    }

    /**
     * Export the hero's context: the page's own, with core's breadcrumb, page heading button, actions and extras.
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
