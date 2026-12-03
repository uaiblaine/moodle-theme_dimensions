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
 * Theme Dimensions - The settings export
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * The transfer file of the settings the current user may open, built for one download.
 *
 * Only the settings of pages whose check_access() admits the user are written: the file holds what they could read
 * on those pages, nothing more. A setting with nothing stored is left out (the import could not unset it either). A
 * stored file setting is listed by its files; when any of them holds a file the export is a zip of the manifest and
 * the files, built in the request's temporary directory, and otherwise the JSON alone.
 *
 * The records of the components chosen go beside the settings (records::export()): Boost Union's flavours, smart menus
 * and snippets with theme_boost_union, the category branding the user may edit with theme_dimensions.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exporter {
    /**
     * The document of an export and the files to pack beside it.
     *
     * The export is checked against every cap an import reads before it is written: the files by check_caps(), and
     * the document by the import's own reader (format::parse()), which counts the settings, tables, records, smart menu
     * items and manifest entries and measures the JSON. An export an import would refuse is refused here instead.
     *
     * @param catalogue $catalogue The current user's allowlist.
     * @param array $components The components to export, among format::COMPONENTS.
     * @return array 'document' => the document, for format::encode(); 'files' => stored files by entry name.
     * @throws refused When the files or the document are over a cap an import reads, so the export could not be
     *         imported.
     */
    public static function build(catalogue $catalogue, array $components): array {
        $enumerated = self::enumerate($catalogue, $components);
        self::check_caps($enumerated['pack']);
        $document = format::document($enumerated['settings'], $enumerated['files'], $enumerated['records']);
        self::check_document($document, $enumerated['pack'] !== []);
        return ['document' => $document, 'files' => $enumerated['pack']];
    }

    /**
     * What an export of the current user would carry, before any cap is checked: the one enumeration of its files,
     * read by build() and by the export page's image report (imagereport), so the two cannot disagree.
     *
     * @param catalogue $catalogue The current user's allowlist.
     * @param array $components The components to export, among format::COMPONENTS.
     * @return array 'settings' => values by component and name; 'files' => manifest entries by file setting key;
     *         'records' => records by table; 'pack' => stored files by entry name; 'sources' => by entry name, what the
     *         file belongs to: ['setting' => the catalogue entry] for a setting's file, or ['table' => handler,
     *         'row' => row, 'area' => area, 'label' => the row's label] for a record's.
     */
    public static function enumerate(catalogue $catalogue, array $components): array {
        $settings = [];
        foreach (format::COMPONENTS as $component) {
            if (in_array($component, $components, true)) {
                $settings[$component] = [];
            }
        }
        $files = [];
        $pack = [];
        $sources = [];
        foreach ($catalogue->entries() as $key => $entry) {
            if (!$entry['allowed'] || !array_key_exists($entry['component'], $settings)) {
                continue;
            }
            $value = catalogue::stored($entry['setting']);
            if ($value === null) {
                continue;
            }
            if (!$entry['files']) {
                $settings[$entry['component']][$entry['name']] = $value;
                continue;
            }
            $stored = filesetting::files($entry['setting']);
            $files[$key] = filesetting::describe($key, $stored);
            foreach ($files[$key] as $n => $described) {
                $pack[$described['path']] = $stored[$n];
                $sources[$described['path']] = ['setting' => $entry];
            }
        }
        $records = records::export($components);
        $pack += $records['files'];
        $sources += $records['sources'];
        return [
            'settings' => $settings,
            'files' => $files,
            'records' => $records['records'],
            'pack' => $pack,
            'sources' => $sources,
        ];
    }

    /**
     * Refuse a document the import's reader would refuse, with the import's own reason.
     *
     * @param array $document The document, as format::document() builds it.
     * @param bool $zip Whether it is written as a zip's manifest (it lists files).
     * @return void
     * @throws refused As format::parse(): too many settings, tables, records, items or entries, or too large.
     */
    public static function check_document(array $document, bool $zip): void {
        format::parse(format::encode($document), $zip);
    }

    /**
     * Refuse files an import would refuse: too many, one too large, or too much in all.
     *
     * @param array $pack Stored files by entry name.
     * @return void
     * @throws refused Over a cap.
     */
    public static function check_caps(array $pack): void {
        if (count($pack) + 1 > format::MAX_ZIP_ENTRIES) {
            throw new refused('settingstransfer_err_toomanyentries', format::MAX_ZIP_ENTRIES);
        }
        $total = 0;
        foreach ($pack as $file) {
            if ($file->get_filesize() > format::MAX_ZIP_ENTRY) {
                throw new refused('settingstransfer_err_toolarge', display_size(format::MAX_ZIP_ENTRY));
            }
            $total += $file->get_filesize();
        }
        if ($total > format::MAX_ZIP_TOTAL) {
            throw new refused('settingstransfer_err_toolarge', display_size(format::MAX_ZIP_TOTAL));
        }
    }

    /**
     * The document of an export.
     *
     * @param catalogue $catalogue The current user's allowlist.
     * @param array $components The components to export, among format::COMPONENTS.
     * @return array The document, for format::encode().
     * @throws refused As build().
     */
    public static function document(catalogue $catalogue, array $components): array {
        return self::build($catalogue, $components)['document'];
    }

    /**
     * Write an export with files as a zip in the request's temporary directory.
     *
     * @param array $built As build() returns it.
     * @return string The zip's path, removed with the request's directory.
     * @throws refused When the zip cannot be written, or is larger than an import reads.
     */
    public static function zip(array $built): string {
        $path = make_request_directory() . '/export.zip';
        $entries = [package::MANIFEST => [format::encode($built['document'])]] + $built['files'];
        if (!get_file_packer('application/zip')->archive_to_pathname($entries, $path, false)) {
            throw new refused('settingstransfer_err_zipfailed');
        }
        // The compressed size is known only once written: an import refuses a zip above format::MAX_ZIP unopened.
        if ((int) filesize($path) > format::MAX_ZIP) {
            throw new refused('settingstransfer_err_toolarge', display_size(format::MAX_ZIP));
        }
        return $path;
    }

    /**
     * The download's name.
     *
     * @param int $time The time of the export.
     * @param bool $zip Whether the export is a zip.
     * @return string The file name.
     */
    public static function filename(int $time, bool $zip = false): string {
        return 'theme-dimensions-settings-' . date('Ymd-Hi', $time) . ($zip ? '.zip' : '.json');
    }
}
