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
 * Theme Dimensions - The hook through which a plugin adds one row to the profile layer's "Display" group
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\hook;

/**
 * Asks any listener for one row about how the site is shown to the person, for the profile layer's "Display" group.
 *
 * Dispatched once each time {@see \theme_dimensions\local\profilelayer::context()} builds the layer, which is every page
 * with a navbar of every logged-in account. The theme names no plugin: a listener answers with set_row() and the row is
 * drawn first in the group, under the colour mode control, as a link to an element of the same page. A press closes the
 * layer and leaves the focus to whatever the link opens. A row of core's user menu that leads to the same element is
 * then left out of "My area", so the destination is listed once.
 *
 * The contract a listener keeps:
 *
 * - The target is the id of an element of this page, without the "#": never an address. The label and the value are plain
 *   text, already in the person's language; the template escapes them.
 * - An answer that breaks a rule of {@see self::set_row()} is dropped whole, with a debugging message, and leaves an
 *   earlier valid answer in place; the later valid answer wins, in the order core calls the listeners.
 * - It costs nothing a page has not already paid for: the layer's own data reads no statement. A listener that throws
 *   leaves the layer without the row.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Lets a plugin add one row to the "Display" group of the profile layer')]
#[\core\attribute\tags('theme_dimensions', 'user', 'output')]
final class display_row {
    /** @var int The longest label kept, in characters. */
    public const MAX_LABEL = 100;

    /** @var int The longest value kept, in characters. */
    public const MAX_VALUE = 50;

    /** @var array|null The last valid answer: target, label and value. */
    private ?array $row = null;

    /**
     * Creates the question for one person.
     *
     * @param int $userid The session's user.
     */
    public function __construct(
        /** @var int The session's user. */
        private readonly int $userid
    ) {
    }

    /**
     * The person the layer is drawn for: the session's user, the account logged in as under "log in as".
     *
     * @return int
     */
    public function get_userid(): int {
        return $this->userid;
    }

    /**
     * Gives the row, replacing any earlier listener's.
     *
     * @param string $target The id of an element of the page: a letter, then letters, digits, hyphens and underscores.
     * @param string $label The row's text, plain, at most {@see self::MAX_LABEL} characters.
     * @param string $value What is in force, shown at the row's end, plain, at most {@see self::MAX_VALUE} characters;
     *      '' for none. Mustache reads a lone '0' as empty, so it is not drawn: say what is counted ('0 on').
     * @return void
     */
    public function set_row(string $target, string $label, string $value = ''): void {
        $label = self::plain($label, self::MAX_LABEL);
        $value = self::plain($value, self::MAX_VALUE);
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/D', $target)) {
            debugging('theme_dimensions: a display_row target is not the id of an element.', DEBUG_DEVELOPER);
            return;
        }
        if ($label === null || $label === '' || $value === null) {
            debugging('theme_dimensions: a display_row label or value is empty, too long or not UTF-8.', DEBUG_DEVELOPER);
            return;
        }

        $this->row = ['target' => $target, 'label' => $label, 'value' => $value];
    }

    /**
     * The row, as the last valid answer gave it.
     *
     * @return array|null target, label and value ('' for none), or null while nobody answered.
     */
    public function get_row(): ?array {
        return $this->row;
    }

    /**
     * A text on one line, or null for one that cannot be shown.
     *
     * @param string $text The text as given.
     * @param int $max The most characters it may hold.
     * @return string|null '' for a text with nothing visible in it, null for one that is too long or is not UTF-8.
     */
    private static function plain(string $text, int $max): ?string {
        $text = preg_replace('/[\s\p{Z}\p{Cc}]+/u', ' ', $text);
        if ($text === null) {
            return null;
        }
        $text = trim($text);
        // Zero-width characters alone would draw a link with no name.
        if (!preg_match('/[^\p{Z}\p{C}]/u', $text)) {
            return '';
        }

        return \core_text::strlen($text) > $max ? null : $text;
    }
}
