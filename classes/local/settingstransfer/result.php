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
 * Theme Dimensions - What an import did
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * The outcome of an import: one row per key that was ticked or applied, and the snapshot it took.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class result {
    /** @var string The setting now holds the file's value. */
    public const APPLIED = 'applied';

    /** @var string The setting was not written, or does not hold the file's value after the write. */
    public const NOTAPPLIED = 'notapplied';

    /** @var array Rows by 'component/name': key, title, group, outcome, reason. */
    public array $rows = [];

    /** @var int How many settings now hold the file's value. */
    public int $applied = 0;

    /** @var int|null The item id of the snapshot taken, or null when nothing was to be written. */
    public ?int $snapshot = null;

    /**
     * Record the outcome of one key.
     *
     * @param string $key 'component/name'.
     * @param string $title The setting's visible name, or '' for a key that names no setting.
     * @param string $group Where the setting is, or ''.
     * @param string $outcome APPLIED or NOTAPPLIED.
     * @param string $reason Why it was not applied, or ''.
     * @return void
     */
    public function add(string $key, string $title, string $group, string $outcome, string $reason = ''): void {
        $this->rows[$key] = [
            'key' => $key,
            'title' => $title,
            'group' => $group,
            'outcome' => $outcome,
            'reason' => $reason,
        ];
        if ($outcome === self::APPLIED) {
            $this->applied++;
        }
    }
}
