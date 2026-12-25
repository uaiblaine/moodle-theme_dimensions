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

namespace theme_dimensions\local\dimensionskit;

use core\output\pix_icon;

/**
 * What the filter bar needs from the server: its words in the page's language and its icons, rendered.
 *
 * A surface puts export() in its props as "assets". The icons are core's pix keys, so a theme's icon map and its pix
 * overrides reach the bar; the client writes them as HTML, and takes HTML from nowhere else.
 *
 * Generated copy of local_dimensionskit: change it there and run mdl kit sync, never here.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assets {
    /**
     * The automatic view: a table beside two cards, which is what it chooses between.
     *
     * Font Awesome has no glyph of it, and a pix file would be an image, which takes no colour from its button.
     */
    private const AUTO_ICON = '<svg class="icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . '<path d="M2 3h7v10H2zM11 3h3v4h-3zM11 9h3v4h-3z"/></svg>';

    /**
     * The words and the icons.
     *
     * A surface may add icons of its own under keys of its own, rendered by the same renderer and never from text a
     * user wrote.
     *
     * @return array strings and icons, each name => value.
     */
    public static function export(): array {
        return ['strings' => self::strings(), 'icons' => self::icons()];
    }

    /**
     * The Font Awesome icons behind the pix keys core has no glyph for.
     *
     * The plugin's own icon map callback returns it. There is no pix file behind these keys: they are drawn by the
     * themes that render icons through Font Awesome.
     *
     * @return array Icon name => Font Awesome class.
     */
    public static function icon_map(): array {
        return [
            'theme_dimensions:cards' => 'fa-grip',
            'theme_dimensions:columns' => 'fa-table-columns',
            'theme_dimensions:list' => 'fa-list',
            'theme_dimensions:organise' => 'fa-arrow-down-wide-short',
        ];
    }

    /**
     * The words, with their placeholders: the client fills them, since only it knows the values.
     *
     * @return array Name => string.
     */
    private static function strings(): array {
        return [
            'allgroupings' => get_string('kit_allgroupings', 'theme_dimensions'),
            'alwaysshown' => get_string('kit_alwaysshown', 'theme_dimensions'),
            'any' => get_string('kit_any', 'theme_dimensions'),
            'cards' => get_string('kit_cards', 'theme_dimensions'),
            'clearall' => get_string('kit_clearall', 'theme_dimensions'),
            'clearfilters' => get_string('kit_clearfilters', 'theme_dimensions'),
            'cleartext' => get_string('kit_cleartext', 'theme_dimensions'),
            'columns' => get_string('kit_columns', 'theme_dimensions'),
            'columnsets' => get_string('kit_columnsets', 'theme_dimensions'),
            'count' => get_string('kit_count', 'theme_dimensions'),
            'defaultcolumns' => get_string('kit_defaultcolumns', 'theme_dimensions'),
            'download' => get_string('kit_download', 'theme_dimensions'),
            'facetchip' => get_string('kit_facetchip', 'theme_dimensions'),
            'favourites' => get_string('kit_favourites', 'theme_dimensions'),
            'favouritescount' => get_string('kit_favouritescount', 'theme_dimensions'),
            'filters' => get_string('kit_filters', 'theme_dimensions'),
            'filtersinforce' => get_string('kit_filtersinforce', 'theme_dimensions'),
            'groupby' => get_string('kit_groupby', 'theme_dimensions'),
            'grouping' => get_string('kit_grouping', 'theme_dimensions'),
            'list' => get_string('kit_list', 'theme_dimensions'),
            'more' => get_string('kit_more', 'theme_dimensions'),
            'moregrouping' => get_string('kit_moregrouping', 'theme_dimensions'),
            'new' => get_string('kit_new', 'theme_dimensions'),
            'nomatch' => get_string('kit_nomatch', 'theme_dimensions'),
            'organise' => get_string('kit_organise', 'theme_dimensions'),
            'removefilter' => get_string('kit_removefilter', 'theme_dimensions'),
            'resetwidths' => get_string('kit_resetwidths', 'theme_dimensions'),
            'searchchip' => get_string('kit_searchchip', 'theme_dimensions'),
            'searchoptions' => get_string('kit_searchoptions', 'theme_dimensions'),
            'show' => get_string('kit_show', 'theme_dimensions'),
            'showcount' => get_string('kit_showcount', 'theme_dimensions'),
            'sortby' => get_string('kit_sortby', 'theme_dimensions'),
            'startfilter' => get_string('kit_startfilter', 'theme_dimensions'),
            'table' => get_string('kit_table', 'theme_dimensions'),
            'view' => get_string('kit_view', 'theme_dimensions'),
            'viewauto' => get_string('kit_viewauto', 'theme_dimensions'),
            'viewautohint' => get_string('kit_viewautohint', 'theme_dimensions'),
        ];
    }

    /**
     * The icons, each decorative: the control it is in has the name.
     *
     * @return array Name => HTML.
     */
    private static function icons(): array {
        global $OUTPUT;

        return [
            'auto' => self::AUTO_ICON,
            'cards' => $OUTPUT->render(new pix_icon('cards', '', 'theme_dimensions')),
            'chevron' => $OUTPUT->render(new pix_icon('t/expanded', '')),
            'columns' => $OUTPUT->render(new pix_icon('columns', '', 'theme_dimensions')),
            'download' => $OUTPUT->render(new pix_icon('t/download', '')),
            'eraser' => $OUTPUT->render(new pix_icon('e/clear_formatting', '')),
            'filter' => $OUTPUT->render(new pix_icon('i/filter', '')),
            'list' => $OUTPUT->render(new pix_icon('list', '', 'theme_dimensions')),
            'organise' => $OUTPUT->render(new pix_icon('organise', '', 'theme_dimensions')),
            'remove' => $OUTPUT->render(new pix_icon('e/cancel', '')),
            'reset' => $OUTPUT->render(new pix_icon('t/reset', '')),
            'search' => $OUTPUT->render(new pix_icon('i/search', '')),
            'star' => $OUTPUT->render(new pix_icon('i/star-o', '')),
            'staron' => $OUTPUT->render(new pix_icon('i/star', '')),
            'table' => $OUTPUT->render(new pix_icon('e/table', '')),
            'tick' => $OUTPUT->render(new pix_icon('i/checked', '')),
        ];
    }
}
