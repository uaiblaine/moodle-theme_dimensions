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
 * Theme Dimensions - The settings transfer file
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * The file an export writes and an import reads: its shape, its caps, its writer and its reader.
 *
 * The shape is docs/settings-transfer/DESIGN.md's ("The file"). Values are the stored strings of the settings; `files`
 * lists the stored files of file settings, `records` the rows of the tables of records::TABLES, each list bounded here
 * so an oversized file is refused whole before any row is judged.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class format {
    /** @var string The value of the file's `format` key. */
    public const FORMAT = 'theme_dimensions_settingstransfer';

    /** @var int The newest format version this reader knows; a file of a newer one is refused. */
    public const VERSION = 1;

    /** @var array The components whose settings move, in the order a file lists them. */
    public const COMPONENTS = ['theme_dimensions', 'theme_boost_union'];

    /** @var int The largest JSON file read, in bytes: refused before it is read into memory. */
    public const MAX_JSON = 5 * 1024 * 1024;

    /** @var int The longest value of one setting, in bytes: a longer one is an invalid row. */
    public const MAX_VALUE = 1024 * 1024;

    /** @var int The most settings one file may name across its components, or it is refused whole. */
    public const MAX_SETTINGS = 5000;

    /** @var int The largest zip, in bytes: refused before it is opened. */
    public const MAX_ZIP = 100 * 1024 * 1024;

    /** @var int The most entries of a zip, and the most files a manifest may list. */
    public const MAX_ZIP_ENTRIES = 500;

    /** @var int The largest entry of a zip, uncompressed, in bytes: never read further. */
    public const MAX_ZIP_ENTRY = 20 * 1024 * 1024;

    /** @var int The largest sum of a zip's uncompressed entries, in bytes, from its directory. */
    public const MAX_ZIP_TOTAL = 200 * 1024 * 1024;

    /** @var int The most records of one table a file may carry. */
    public const MAX_RECORDS = 500;

    /** @var int The most items one smart menu record may carry. */
    public const MAX_MENU_ITEMS = 200;

    /** @var int The most items all the smart menu records of a file may carry together. */
    public const MAX_ITEMS = 2000;

    /** @var int The most tables a file's records may name. */
    public const MAX_TABLES = 10;

    /** @var int The deepest nesting json_decode() follows: a menu item's category key path is the deepest, at ten. */
    private const DEPTH = 12;

    /**
     * Build a file's document from settings values.
     *
     * The source site's address is not written: the file may travel. The version of each component is the one
     * installed here, so the reader can warn when it differs from its own.
     *
     * @param array $settings Stored values by component, then by setting name.
     * @param array $files Manifest entries by file setting key ('component/name'), as filesetting::describe() writes them.
     * @param array $records Records by table, as records::export() writes them.
     * @return array The document, for encode().
     */
    public static function document(array $settings, array $files = [], array $records = []): array {
        global $CFG;

        $components = [];
        foreach ($settings as $component => $values) {
            $version = get_config($component, 'version');
            $components[$component] = [
                'version' => $version === false ? null : (int) $version,
                'settings' => $values,
            ];
        }
        return [
            'format' => self::FORMAT,
            'formatversion' => self::VERSION,
            'exported' => date('c'),
            'source' => ['release' => (string) $CFG->release, 'branch' => (string) $CFG->branch],
            'components' => $components,
            'files' => $files,
            'records' => $records,
        ];
    }

    /**
     * The JSON of a document.
     *
     * The maps of the shape are written as JSON objects even when they are empty, so a reader in any language sees
     * `{}` where the shape has a map, never `[]`.
     *
     * @param array $document The document, as document() builds it.
     * @return string The file's content.
     */
    public static function encode(array $document): string {
        foreach ($document['components'] as $component => $part) {
            $document['components'][$component]['settings'] = (object) $part['settings'];
        }
        $document['components'] = (object) $document['components'];
        $document['files'] = (object) $document['files'];
        foreach ($document['records'] as $table => $list) {
            foreach ($list as $n => $record) {
                if (array_key_exists('files', $record)) {
                    $list[$n]['files'] = (object) $record['files'];
                }
            }
            $document['records'][$table] = array_values($list);
        }
        $document['records'] = (object) $document['records'];
        return json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Read a file into its settings and its listed files, or refuse it whole.
     *
     * Only the shape is judged here; whether a key names a setting of this site, and whether its value or its files
     * are ones the setting takes, is the plan's, row by row. Every entry name a manifest lists is judged here, so an
     * unsafe one refuses the file before any entry is read.
     *
     * @param string $content The file's content: a JSON file, or a zip's manifest.
     * @param bool $zip Whether the document is a zip's manifest; only a manifest may list files.
     * @return array 'components' => [component => ['version' => ?int, 'settings' => [name => mixed]]],
     *         'files' => ['component/name' => [entry]], each entry path, filepath, filename, mimetype, sha1, size;
     *         'records' => [table => [record]], each record a map whose `files`, when present, is area => [entry].
     * @throws refused When the file is too large, not JSON, of another format or a newer version, lists files without
     *         being a zip, names an unsafe entry, names too many settings, files, tables, records or items, or is not
     *         shaped as a transfer file.
     */
    public static function parse(string $content, bool $zip = false): array {
        if (strlen($content) > self::MAX_JSON) {
            throw new refused('settingstransfer_err_toolarge', display_size(self::MAX_JSON));
        }
        try {
            $document = json_decode($content, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new refused('settingstransfer_err_notjson');
        }
        if (!is_array($document) || ($document['format'] ?? null) !== self::FORMAT) {
            throw new refused('settingstransfer_err_wrongformat');
        }
        $version = $document['formatversion'] ?? null;
        if (!is_int($version) || $version < 1) {
            throw new refused('settingstransfer_err_malformed');
        }
        if ($version > self::VERSION) {
            throw new refused('settingstransfer_err_newerformat');
        }
        $entries = 0;
        $paths = [];
        $files = self::parse_files($document['files'] ?? [], $entries, $paths);
        $records = self::parse_records($document['records'] ?? [], $entries, $paths);
        if ($entries > 0 && !$zip) {
            throw new refused('settingstransfer_err_needszip');
        }
        $components = $document['components'] ?? null;
        if (!is_array($components)) {
            throw new refused('settingstransfer_err_malformed');
        }

        $parsed = [];
        $count = 0;
        foreach ($components as $component => $part) {
            if (!is_string($component) || $component === records::KEY || !is_array($part) || !is_array($part['settings'] ?? null)) {
                throw new refused('settingstransfer_err_malformed');
            }
            $count += count($part['settings']);
            if ($count > self::MAX_SETTINGS) {
                throw new refused('settingstransfer_err_toomany', self::MAX_SETTINGS);
            }
            $settings = [];
            foreach ($part['settings'] as $name => $value) {
                $settings[(string) $name] = $value;
            }
            $parsed[$component] = [
                'version' => is_int($part['version'] ?? null) ? $part['version'] : null,
                'settings' => $settings,
            ];
        }
        return ['components' => $parsed, 'files' => $files, 'records' => $records];
    }

    /**
     * Read the files map: a list of entries per file setting key, each well formed and named safely.
     *
     * @param mixed $files The document's `files`.
     * @param int $count The entries read so far across the document, added to.
     * @param array $paths The entry paths named so far, by path, added to.
     * @return array Entries by key.
     * @throws refused When the map is malformed, lists too many files, names an unsafe entry or names a path twice.
     */
    private static function parse_files($files, int &$count, array &$paths): array {
        if (!is_array($files)) {
            throw new refused('settingstransfer_err_malformed');
        }
        $parsed = [];
        foreach ($files as $key => $entries) {
            if (!is_string($key) || str_starts_with($key, records::KEY . '/')) {
                throw new refused('settingstransfer_err_malformed');
            }
            $parsed[$key] = self::parse_entries($entries, $count, $paths);
        }
        return $parsed;
    }

    /**
     * Read one list of manifest entries, counting them against the document's cap.
     *
     * @param mixed $entries The list.
     * @param int $count The entries read so far, added to.
     * @param array $paths The entry paths named so far, by path, added to.
     * @return array The entries.
     * @throws refused When the list is malformed, over the cap, names an unsafe entry or a path the document named
     *         before: every reference is read and hashed in full, and the zip's total size counts an entry once.
     */
    private static function parse_entries($entries, int &$count, array &$paths): array {
        if (!is_array($entries) || !array_is_list($entries)) {
            throw new refused('settingstransfer_err_malformed');
        }
        $count += count($entries);
        if ($count > self::MAX_ZIP_ENTRIES) {
            throw new refused('settingstransfer_err_toomanyentries', self::MAX_ZIP_ENTRIES);
        }
        $parsed = [];
        foreach ($entries as $entry) {
            $parsed[] = self::parse_entry($entry);
            $path = end($parsed)['path'];
            if (isset($paths[$path])) {
                throw new refused('settingstransfer_err_duplicatepath');
            }
            $paths[$path] = true;
        }
        return $parsed;
    }

    /**
     * Read the records map: a list of records per table, each a map, every count within its cap.
     *
     * Whether a table is one this site moves and whether a record's fields are its table's is the plan's; here only
     * the shape and the counts are judged, so a file over a cap is refused before any row is.
     *
     * @param mixed $records The document's `records`.
     * @param int $count The manifest entries read so far, added to.
     * @param array $paths The entry paths named so far, by path, added to.
     * @return array Records by table.
     * @throws refused When the map is malformed, over a cap or names an entry path twice.
     */
    private static function parse_records($records, int &$count, array &$paths): array {
        if (!is_array($records)) {
            throw new refused('settingstransfer_err_malformed');
        }
        if (count($records) > self::MAX_TABLES) {
            throw new refused('settingstransfer_err_toomanyrecords');
        }
        $parsed = [];
        $items = 0;
        foreach ($records as $table => $list) {
            if (!is_string($table) || !is_array($list) || !array_is_list($list)) {
                throw new refused('settingstransfer_err_malformed');
            }
            if (count($list) > self::MAX_RECORDS) {
                throw new refused('settingstransfer_err_toomanyrecords');
            }
            $parsed[$table] = [];
            foreach ($list as $record) {
                if (!self::is_map($record)) {
                    throw new refused('settingstransfer_err_malformed');
                }
                if (array_key_exists('items', $record)) {
                    if (!is_array($record['items']) || !array_is_list($record['items'])) {
                        throw new refused('settingstransfer_err_malformed');
                    }
                    $items += count($record['items']);
                    if (count($record['items']) > self::MAX_MENU_ITEMS || $items > self::MAX_ITEMS) {
                        throw new refused('settingstransfer_err_toomanyrecords');
                    }
                    foreach ($record['items'] as $item) {
                        if (!self::is_map($item)) {
                            throw new refused('settingstransfer_err_malformed');
                        }
                    }
                }
                if (array_key_exists('files', $record)) {
                    if (!is_array($record['files'])) {
                        throw new refused('settingstransfer_err_malformed');
                    }
                    foreach ($record['files'] as $area => $entries) {
                        if (!is_string($area)) {
                            throw new refused('settingstransfer_err_malformed');
                        }
                        $record['files'][$area] = self::parse_entries($entries, $count, $paths);
                    }
                }
                $parsed[$table][] = $record;
            }
        }
        return $parsed;
    }

    /**
     * Whether a decoded value is a JSON object: an array that is not a non-empty list.
     *
     * @param mixed $value The value.
     * @return bool
     */
    private static function is_map($value): bool {
        return is_array($value) && ($value === [] || !array_is_list($value));
    }

    /**
     * Read one manifest entry.
     *
     * @param mixed $entry The entry.
     * @return array path, filepath, filename, mimetype, sha1, size.
     * @throws refused When it is malformed or its name is unsafe.
     */
    private static function parse_entry($entry): array {
        $strings = ['path', 'filepath', 'filename', 'sha1'];
        foreach ($strings as $field) {
            if (!is_array($entry) || !is_string($entry[$field] ?? null)) {
                throw new refused('settingstransfer_err_malformed');
            }
        }
        if (!is_int($entry['size'] ?? null) || $entry['size'] < 0 || !preg_match('~^[0-9a-f]{40}$~', $entry['sha1'])) {
            throw new refused('settingstransfer_err_malformed');
        }
        if (!self::safe_path($entry['path'])) {
            throw new refused('settingstransfer_err_unsafepath');
        }
        return [
            'path' => $entry['path'],
            'filepath' => $entry['filepath'],
            'filename' => $entry['filename'],
            'mimetype' => is_string($entry['mimetype'] ?? null) ? $entry['mimetype'] : '',
            'sha1' => $entry['sha1'],
            'size' => $entry['size'],
        ];
    }

    /**
     * Whether an entry name may be read: under files/, with no parent folder, no leading slash, no backslash, no NUL.
     *
     * @param string $path The entry's name.
     * @return bool
     */
    public static function safe_path(string $path): bool {
        return str_starts_with($path, 'files/') && strlen($path) <= 255
            && !str_contains($path, '..') && !str_contains($path, '\\') && !str_contains($path, "\0");
    }
}
