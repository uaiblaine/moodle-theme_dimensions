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
 * Theme Dimensions - The move of the theme's dark logos to Boost Union's settings
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Hands the uploads of the theme's two retired dark logo settings to Boost Union's dark mode logos, for the upgrade step.
 *
 * A setting of Boost Union that shows a file is the administrator's choice and is left as it is; the theme's file is
 * dropped in both cases, so the site has one place of upload. Run again, it finds nothing.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class darklogoupgrade {
    /** @var array Each retired setting of the theme => Boost Union's setting that takes its file; each names its file area. */
    private const RETIRED = ['logodark' => darklogo::FULL, 'logocompactdark' => darklogo::COMPACT];

    /**
     * Move both files and remove what the retired settings kept, resetting the theme caches once when there was anything.
     *
     * @return bool Whether the theme still held a value or a file.
     */
    public static function run(): bool {
        $changed = false;
        foreach (self::RETIRED as $retired => $setting) {
            $changed = self::move($retired, $setting) || $changed;
        }
        if ($changed) {
            theme_reset_all_caches();
        }

        return $changed;
    }

    /**
     * Move one file, unless Boost Union's setting shows one, and remove the retired setting's value and area.
     *
     * The file moved is the one the setting names, looked up as core serves it: that is what the site was showing. Half
     * a setting in Boost Union (a value whose file is gone, a file no value names) shows nothing, so it gives way, and
     * what it held goes first: the setting keeps one file. The record and the value are written together.
     *
     * @param string $retired The theme's setting and file area.
     * @param string $setting Boost Union's setting and file area.
     * @return bool Whether the theme held a value or a file.
     */
    private static function move(string $retired, string $setting): bool {
        global $DB;

        $fs = get_file_storage();
        $contextid = \core\context\system::instance()->id;
        $value = get_config('theme_dimensions', $retired);
        $changed = $value !== false || !$fs->is_area_empty($contextid, 'theme_dimensions', $retired);

        $file = $value ? $fs->get_file_by_hash(sha1("/{$contextid}/theme_dimensions/{$retired}/0{$value}")) : false;
        if ($file && !self::shows_a_file($contextid, $setting)) {
            $transaction = $DB->start_delegated_transaction();
            $fs->delete_area_files($contextid, 'theme_boost_union', $setting);
            $fs->create_file_from_storedfile([
                'contextid' => $contextid,
                'component' => 'theme_boost_union',
                'filearea' => $setting,
                'itemid' => 0,
                'filepath' => '/',
            ], $file);
            set_config($setting, '/' . $file->get_filename(), 'theme_boost_union');
            $transaction->allow_commit();
        }

        $fs->delete_area_files($contextid, 'theme_dimensions', $retired);
        unset_config($retired, 'theme_dimensions');

        return $changed;
    }

    /**
     * Whether a setting of Boost Union shows a file: its value names one its area stores, looked up as core serves it.
     *
     * @param int $contextid The system context's id.
     * @param string $setting The setting and file area.
     * @return bool
     */
    private static function shows_a_file(int $contextid, string $setting): bool {
        $value = get_config('theme_boost_union', $setting);

        return get_file_storage()->file_exists_by_hash(sha1("/{$contextid}/theme_boost_union/{$setting}/0{$value}"));
    }
}
