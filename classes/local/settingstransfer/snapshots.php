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
 * Theme Dimensions - The undo snapshots of the settings import
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use theme_dimensions\event\settings_imported;

/**
 * The values an import replaced, kept as transfer files in the system context so the import can be undone.
 *
 * Component theme_dimensions, file area `settingssnapshot`, item id the snapshot's time (the next free one when two
 * imports fall in the same second), no user: who applied the import is the settings_imported event's, never the
 * file's. The newest KEEP stay; store() prunes the rest, and is only called under the import's lock. The files are
 * shared (filedir); core deletes the area with the component on uninstall. They are never served through pluginfile:
 * the entry script sends them to whoever may open the page and passes require_download().
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class snapshots {
    /** @var string The file area. */
    public const AREA = 'settingssnapshot';

    /** @var int How many snapshots are kept. */
    public const KEEP = 10;

    /**
     * The file record fields of the area, for one item.
     *
     * @param int $itemid The item id.
     * @return array The fields.
     */
    private static function area(int $itemid): array {
        return [
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_dimensions',
            'filearea' => self::AREA,
            'itemid' => $itemid,
            'filepath' => '/',
        ];
    }

    /**
     * Keep a snapshot and drop the ones beyond the newest KEEP.
     *
     * With files, the snapshot is a zip of the document as its manifest and the files it lists, so a restore reads it
     * as any import; without, the JSON alone.
     *
     * @param string $content The snapshot's document, encoded.
     * @param int $time The time of the import, the snapshot's item id unless another snapshot holds it.
     * @param array $files The stored files the document lists, by entry name.
     * @return \stored_file The snapshot.
     * @throws \moodle_exception When the zip cannot be written.
     */
    public static function store(string $content, int $time, array $files = []): \stored_file {
        $fs = get_file_storage();
        $area = self::area($time);
        $itemid = $time;
        while (!$fs->is_area_empty($area['contextid'], $area['component'], $area['filearea'], $itemid, false)) {
            $itemid++;
        }
        $name = 'theme-dimensions-settings-snapshot-' . date('Ymd-Hi', $time);
        if ($files) {
            $file = get_file_packer('application/zip')->archive_to_storage(
                [package::MANIFEST => [$content]] + $files,
                $area['contextid'],
                $area['component'],
                $area['filearea'],
                $itemid,
                '/',
                $name . '.zip',
                null,
                false
            );
            if (!$file) {
                throw new \moodle_exception('settingstransfer_err_zipfailed', 'theme_dimensions');
            }
        } else {
            $record = self::area($itemid) + [
                'filename' => $name . '.json',
                'userid' => null,
                'mimetype' => 'application/json',
                'timecreated' => $time,
                'timemodified' => $time,
            ];
            $file = $fs->create_file_from_string($record, $content);
        }

        foreach (array_slice(self::all(), self::KEEP) as $old) {
            $fs->delete_area_files($old->get_contextid(), 'theme_dimensions', self::AREA, $old->get_itemid());
        }
        return $file;
    }

    /**
     * Every snapshot, newest first.
     *
     * @return \stored_file[] The snapshots, by item id descending.
     */
    public static function all(): array {
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'theme_dimensions',
            self::AREA,
            false,
            'itemid DESC, id DESC',
            false
        );
        return array_values($files);
    }

    /**
     * One snapshot.
     *
     * @param int $itemid The item id.
     * @return \stored_file|null The snapshot, or null.
     */
    public static function get(int $itemid): ?\stored_file {
        $system = \context_system::instance()->id;
        $files = get_file_storage()->get_area_files($system, 'theme_dimensions', self::AREA, $itemid, 'id', false);
        return $files ? reset($files) : null;
    }

    /**
     * Who applied the import that took each snapshot, from the settings_imported event in the log.
     *
     * A snapshot whose event is not in a log store the site reads (logging off, the log purged) has no entry.
     *
     * @param \stored_file[] $files The snapshots.
     * @return array User id by snapshot file id.
     */
    public static function appliers(array $files): array {
        global $DB;

        if (!$files) {
            return [];
        }
        $readers = get_log_manager()->get_readers('\core\log\sql_reader');
        $reader = reset($readers);
        if (!$reader) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_map(fn($file) => (int) $file->get_id(), $files), SQL_PARAMS_NAMED);
        $params['eventname'] = '\\' . settings_imported::class;
        $events = $reader->get_events_select("eventname = :eventname AND objectid {$insql}", $params, 'timecreated ASC', 0, 0);
        $appliers = [];
        foreach ($events as $event) {
            $appliers[(int) $event->objectid] = (int) $event->userid;
        }
        return $appliers;
    }

    /**
     * Refuse the download of a snapshot that holds what the user could not have exported.
     *
     * A snapshot keeps every row of the tables an import touched, with real keys (it is put back on this site), whoever
     * imported it; the page's capability reaches neither a category's branding, which needs moodle/category:manage in
     * that category (the appearance editor's rule; a row whose category cannot be found any more is judged in the system
     * context), nor a cohort or category that a smart menu, item or flavour restricts by and that Boost Union's forms
     * would not offer the user (the export writes a token for those).
     *
     * @param \stored_file $file The snapshot.
     * @return void
     * @throws refused When the snapshot holds a branding row of a category the user may not edit or a key of a cohort
     *         or category the user could not see, or the snapshot cannot be read.
     */
    public static function require_download(\stored_file $file): void {
        $package = package::open(source::snapshot((int) $file->get_itemid()));
        try {
            $records = $package->parsed()['records'];
        } finally {
            $package->close();
        }
        $mapper = new mapper();
        foreach ($records[records\branding::name()] ?? [] as $record) {
            $id = $mapper->category($record['category'] ?? null);
            $context = $id ? \core\context\coursecat::instance($id, IGNORE_MISSING) : null;
            if (!has_capability('moodle/category:manage', $context ?: \context_system::instance())) {
                throw new refused('settingstransfer_err_snapshotdownload');
            }
        }
        foreach (self::restrictions($records) as [$key, $kind]) {
            if ($mapper->names_unseen($key, $kind)) {
                throw new refused('settingstransfer_err_snapshotdownload');
            }
        }
    }

    /**
     * Every cohort and category key a snapshot's menus, items and flavours restrict by.
     *
     * @param array $records The snapshot's records by table.
     * @return \Generator [key, kind] pairs, kind cohort or category.
     */
    private static function restrictions(array $records): \Generator {
        foreach ($records[records\menus::name()] ?? [] as $menu) {
            foreach ((array) ($menu['cohorts'] ?? []) as $key) {
                yield [$key, 'cohort'];
            }
            foreach ((array) ($menu['items'] ?? []) as $item) {
                foreach ((array) ($item['cohorts'] ?? []) as $key) {
                    yield [$key, 'cohort'];
                }
                foreach ((array) ($item['category'] ?? []) as $key) {
                    yield [$key, 'category'];
                }
            }
        }
        foreach ($records[records\flavours::name()] ?? [] as $flavour) {
            foreach ((array) ($flavour['applytocohorts_ids'] ?? []) as $key) {
                yield [$key, 'cohort'];
            }
            foreach ((array) ($flavour['applytocategories_ids'] ?? []) as $key) {
                yield [$key, 'category'];
            }
        }
    }
}
