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
 * Theme Dimensions - The rule on the scheme of an address
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Judges the scheme of an address against an allowlist, from the text of the address: a parser's answer is not always
 * the browser's.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class addressscheme {
    /** @var array The schemes a link of the site's navigation may name. */
    public const LINKS = ['http', 'https', 'mailto', 'tel'];

    /**
     * Whether an address is relative or names one of the schemes allowed.
     *
     * An address that starts with a slash is one of this site, `//host` and `/\host` included, only because the caller
     * passes it through \core\url, which puts the site's address before it: printed as it stands, a browser reads those
     * two as another host. In any other, whatever stands before the first colon of its path is compared as it stands,
     * slashes included, which is stricter than a browser on purpose: a relative address with a colon in its path has to
     * start with a slash. A colon in the query or the fragment names nothing.
     *
     * The caller refuses what a browser strips or decodes before it reads the scheme: control characters, blanks at
     * either end and character references.
     *
     * @param string $address The address.
     * @param array $schemes The schemes allowed, lower case.
     * @return bool
     */
    public static function allowed(string $address, array $schemes): bool {
        if (str_starts_with($address, '/')) {
            return true;
        }
        $path = substr($address, 0, strcspn($address, '?#'));
        $colon = strpos($path, ':');
        return $colon === false || in_array(strtolower(substr($path, 0, $colon)), $schemes, true);
    }

    /**
     * Whether an address \core\url built may be printed as a link of the site's navigation: relative or of one of
     * {@see self::LINKS}, and without a numeric character reference.
     *
     * Core's s(), behind every double stash, leaves such a reference as it is, so a browser would decode one into the
     * colon of a scheme this rule never saw.
     *
     * @param string $address The address, unescaped.
     * @return bool
     */
    public static function linkable(string $address): bool {
        return !str_contains($address, '&#') && self::allowed($address, self::LINKS);
    }

    /**
     * The address of a smart menu item, plain, or null when it may not be printed as a link.
     *
     * Boost Union puts a course's name into an address through format_string(), which writes `&`, `<` and `>` as character
     * references. That is undone once, no more: what the name itself spells as a reference stays one. The address is
     * judged by {@see self::linkable()} after it, because a name can spell a numeric reference this way.
     *
     * @param string $address The address \core\url built, unescaped.
     * @return string|null The address, unescaped.
     */
    public static function named(string $address): ?string {
        $plain = htmlspecialchars_decode($address, ENT_NOQUOTES);

        return self::linkable($plain) ? $plain : null;
    }
}
