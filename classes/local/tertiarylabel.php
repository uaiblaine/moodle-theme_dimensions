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
 * Theme Dimensions - The section name above a tertiary navigation selector
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * The name of the section a page's tertiary navigation selector belongs to, as a CSS custom property.
 *
 * Core's selector (core/tertiary_navigation_selector, a core/select_menu) carries the page in force and its
 * options, never the section they belong to, and each page renders it through its own renderer, so no template
 * context or Mustache helper of the theme reaches it. The section is the secondary navigation's current item
 * ("Participants" above "Groupings"). The head hook prints it here as {@see self::PROPERTY}, which
 * scss/tertiarynav.scss writes above the page's name; a page that prints nothing draws the field with the page alone.
 * Where the page in force sits in a group of the menu, the group's name takes that place instead ("Groups" above
 * "Groupings"): the theme's copy of core/select_menu writes it into the toggle.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tertiarylabel {
    /** @var string The custom property scss/tertiarynav.scss reads. */
    public const PROPERTY = '--dim-tertiary-label';

    /**
     * @var string The layout file that draws the secondary navigation. On any other layout the page shows none, and
     * reading $PAGE->secondarynav there would build a navigation the page never draws.
     */
    private const LAYOUT = 'drawers.php';

    /**
     * The secondary navigation's current item, as plain text.
     *
     * Only a page this theme (or a child of it) draws: the hook that asks runs whatever theme draws the page, and
     * another theme's drawers.php shows the selector without scss/tertiarynav.scss to read the property.
     *
     * @param \moodle_page $page The page being rendered.
     * @return string|null The item's text, or null when another theme draws the page, the page draws no secondary
     *     navigation or none of its items is current.
     */
    public static function text(\moodle_page $page): ?string {
        if (!flavourchoice::drawn_by_this_theme($page)) {
            return null;
        }
        $layout = $page->theme->layouts[$page->pagelayout]['file'] ?? '';
        if ($layout !== self::LAYOUT || !$page->has_secondary_navigation()) {
            return null;
        }
        $node = $page->secondarynav->find_active_node();
        if (!$node) {
            return null;
        }
        // The item as the navigation prints it (filtered and HTML-escaped), back to the text a CSS string shows.
        $text = html_entity_decode(strip_tags($node->get_content()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // The function answers null for a text that is not valid UTF-8, which format_string() lets through: no name then.
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        return $text === '' ? null : $text;
    }

    /**
     * A text as a quoted CSS string that nothing in it can close.
     *
     * Letters, digits and spaces are kept; every other character, the quote, the backslash, a line break and the
     * '<' of a closing style tag among them, is written as a six-digit CSS escape followed by a space. A CSS parser
     * takes one white space after an escape as part of it, six digits or not, so the escape's own space is the one
     * taken and a real space after the character ("Reports / Grades") stays.
     *
     * @param string $text The text, in UTF-8.
     * @return string The text between double quotes.
     */
    public static function css_string(string $text): string {
        $out = '';
        foreach (mb_str_split($text, 1, 'UTF-8') as $char) {
            $out .= preg_match('/^[\p{L}\p{N} ]$/u', $char) ? $char : sprintf('\\%06x ', (int) mb_ord($char, 'UTF-8'));
        }
        return '"' . $out . '"';
    }

    /**
     * The style element that declares the property for the page, for the document head.
     *
     * @param \moodle_page $page The page being rendered.
     * @return string The element, or an empty string when the page has no section name.
     */
    public static function style(\moodle_page $page): string {
        $text = self::text($page);
        if ($text === null) {
            return '';
        }
        return '<style>:root{' . self::PROPERTY . ':' . self::css_string($text) . '}</style>' . "\n";
    }
}
