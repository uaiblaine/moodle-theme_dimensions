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
 * Theme Dimensions - The text of a selection's page and the index its headings make
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

/**
 * The page's text with its headings below the page's own, and the ones that begin a part of it.
 *
 * The activity cleans the text and runs the site's filters. Only the heading tags are written again here, in place: reading the
 * whole text into a document and printing it back would hand a browser markup that nobody cleaned.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pagetext {
    /** @var string What the ids of the headings begin with. */
    private const ID = 'dimensions-contest-text-';

    /** @var int The level of a heading that begins a part: the page's own sections have it too. */
    private const TOP = 2;

    /** @var string A heading, its attributes and what is in it. */
    private const HEADING = '~<h([1-6])((?:\s[^>]*)?)>(.*?)</h\1\s*>~is';

    /** @var string An attribute, its name apart, taken whole so that a word inside a value is not read as one. */
    private const ATTRIBUTE = '~\s+([^\s=>"\']+)(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?~';

    /** @var string The text, as HTML. */
    public readonly string $html;

    /** @var array The headings that begin a part, in order: "id" and "name", plain. */
    public readonly array $parts;

    /**
     * Reads the text.
     *
     * @param string $html The text, cleaned.
     */
    public function __construct(string $html) {
        preg_match_all(self::HEADING, $html, $found);
        $levels = array_map('intval', $found[1] ?? []);
        $shift = $levels ? self::TOP - min($levels) : 0;
        $parts = [];
        $new = preg_replace_callback(self::HEADING, function (array $match) use ($shift, &$parts): string {
            $level = min(6, (int) $match[1] + $shift);
            // An id of the text's own could be one of the page's.
            $attributes = preg_replace_callback(
                self::ATTRIBUTE,
                fn(array $attribute): string => strtolower($attribute[1]) === 'id' ? '' : $attribute[0],
                $match[2]
            );
            $plain = html_entity_decode(strip_tags($match[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $name = trim((string) preg_replace('~\s+~u', ' ', $plain));
            if ($level === self::TOP && $name !== '') {
                $parts[] = ['id' => self::ID . (count($parts) + 1), 'name' => $name];
                $attributes .= ' id="' . end($parts)['id'] . '"';
            }
            return "<h{$level}{$attributes}>{$match[3]}</h{$level}>";
        }, $html);
        // What cannot be read is printed as the activity gave it, with no index.
        $this->html = $new ?? $html;
        $this->parts = $new === null ? [] : $parts;
    }

    /**
     * Whether there is a text.
     *
     * @return bool
     */
    public function is_blank(): bool {
        return html_is_blank($this->html);
    }
}
