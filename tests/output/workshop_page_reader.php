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

namespace theme_dimensions\output;

/**
 * Draws the page of a Workshop activity as core's script does, and reads its markup.
 *
 * The test that uses it also uses {@see \theme_dimensions\local\workshop_fixture}.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait workshop_page_reader {
    /**
     * The activity's page as view.php prints it for the current user.
     *
     * @param \workshop $workshop The activity.
     * @param array $params What the address asks for besides the activity.
     * @return string The markup.
     */
    private function page(\workshop $workshop, array $params = []): string {
        global $PAGE, $USER;
        $_GET = $params;
        $PAGE = new \moodle_page();
        $PAGE->set_url($workshop->view_url());
        $PAGE->set_cm($workshop->cm, $this->course);
        $PAGE->force_theme('dimensions');
        $this->assertSame('mod-workshop-view', $PAGE->pagetype);
        $workshop = $this->reload($workshop->id);
        $workshop->init_initial_bar();
        return $PAGE->get_renderer('mod_workshop', null, RENDERER_TARGET_GENERAL)
            ->view_page($workshop, new \workshop_user_plan($workshop, $USER->id), 'Phase', 0, 'lastname', 'ASC');
    }

    /**
     * The elements a class names in some markup.
     *
     * @param string $html The markup.
     * @param string $path An XPath, in which `.name` in brackets is a class: `//section[.dim-workshop-now]`.
     * @return array The elements.
     */
    private static function find(string $html, string $path): array {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $path = preg_replace('~\[\.([\w-]+)\]~', '[contains(concat(" ", normalize-space(@class), " "), " $1 ")]', $path);
        return iterator_to_array((new \DOMXPath($document))->query($path));
    }

    /**
     * The text of the elements a path finds.
     *
     * @param string $html The markup.
     * @param string $path The path, as {@see self::find()} reads it.
     * @return array
     */
    private static function texts(string $html, string $path): array {
        return array_map(
            static fn(\DOMNode $node): string => trim((string) preg_replace('~\s+~u', ' ', $node->textContent)),
            self::find($html, $path)
        );
    }
}
