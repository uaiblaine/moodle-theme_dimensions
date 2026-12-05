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
 * Theme Dimensions - The stored file settings of the settings transfer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use core_admin\setting\setting\configstoredfile;

/**
 * A stored file setting (core's, and Boost Union's always-callback subclass): its area, its files and its rules.
 *
 * Core keeps the area (file area, item id, options) in protected members and offers no reader, so area() reads them
 * through reflection on core's class; the values are the ones its write_setting() and the file picker use. The
 * setting's stored value is only the path of its area's first file, which its write derives: a file setting moves by
 * its files.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class filesetting {
    /** @var string[] The extensions of files that are code where they are served or compiled: styles, scripts, markup, archives. */
    private const CODE_EXTENSIONS = [
        '.css', '.scss', '.sass', '.less',
        '.js', '.mjs',
        '.html', '.htm', '.xhtml', '.shtml', '.xml', '.xsl',
        '.php', '.phtml',
        '.zip', '.tar', '.tgz', '.gz', '.7z', '.rar',
    ];

    /**
     * Whether a setting holds files.
     *
     * @param \core_admin\setting $setting The setting.
     * @return bool
     */
    public static function is(\core_admin\setting $setting): bool {
        return $setting instanceof configstoredfile;
    }

    /**
     * Whether a setting's files can carry code: an area with no type restriction, or one that takes a style sheet, a
     * script, markup or an archive.
     *
     * Boost Union compiles its uploaded snippets (`.scss`, and `.zip` archives of them) into every page and serves its
     * additional resources, which take any type, from the site's own origin; such a row is marked as code in the preview,
     * as a text area is. An extension the site never registered (Boost Union's `.scss`) is read as written, because
     * core's {@see file_get_typegroup()} knows only registered types; a type group is expanded through it.
     *
     * @param \core_admin\setting $setting The setting.
     * @return bool
     */
    public static function carries_code(\core_admin\setting $setting): bool {
        if (!self::is($setting)) {
            return false;
        }
        $types = self::area($setting)['options']['accepted_types'] ?? '*';
        if (!is_array($types)) {
            $types = preg_split('/[\s,;:"\']+/', (string) $types, -1, PREG_SPLIT_NO_EMPTY);
        }
        if ($types === [] || in_array('*', $types, true)) {
            return true;
        }
        $extensions = [];
        foreach ($types as $type) {
            $type = strtolower((string) $type);
            if (str_starts_with($type, '.')) {
                $extensions[] = $type;
            }
            foreach (file_get_typegroup('extension', $type) as $extension) {
                $extensions[] = strtolower($extension);
            }
        }
        return array_intersect($extensions, self::CODE_EXTENSIONS) !== [];
    }

    /**
     * Where a setting keeps its files, and the options its picker and its write apply.
     *
     * @param configstoredfile $setting The setting.
     * @return array contextid, component, filearea, itemid, options (with core's defaults).
     */
    public static function area(configstoredfile $setting): array {
        $filearea = (new \ReflectionProperty(configstoredfile::class, 'filearea'))->getValue($setting);
        $itemid = (int) (new \ReflectionProperty(configstoredfile::class, 'itemid'))->getValue($setting);
        $options = (new \ReflectionMethod(configstoredfile::class, 'get_options'))->invoke($setting);
        return [
            'contextid' => (int) $options['context']->id,
            'component' => $setting->plugin ?? 'core',
            'filearea' => (string) $filearea,
            'itemid' => $itemid,
            'options' => $options,
        ];
    }

    /**
     * The files of a setting's area, folders left out, in the order core's write reads them.
     *
     * @param configstoredfile $setting The setting.
     * @return array The stored files.
     */
    public static function files(configstoredfile $setting): array {
        $area = self::area($setting);
        $files = get_file_storage()->get_area_files(
            $area['contextid'],
            $area['component'],
            $area['filearea'],
            $area['itemid'],
            'sortorder, filepath, filename',
            false
        );
        return array_values($files);
    }

    /**
     * The manifest entries of stored files, each named in the zip by its setting and its place.
     *
     * The entry's name holds no part of the file's own name, so it is the same ASCII spelling in every zip tool.
     *
     * @param string $key The setting's 'component/name'.
     * @param array $files The stored files.
     * @return array Entries: path, filepath, filename, mimetype, sha1, size.
     */
    public static function describe(string $key, array $files): array {
        $entries = [];
        foreach (array_values($files) as $n => $file) {
            $entries[] = [
                'path' => 'files/' . $key . '/' . ($n + 1),
                'filepath' => $file->get_filepath(),
                'filename' => $file->get_filename(),
                'mimetype' => (string) $file->get_mimetype(),
                'sha1' => $file->get_contenthash(),
                'size' => (int) $file->get_filesize(),
            ];
        }
        return $entries;
    }

    /**
     * What an area holds, for comparing two: the folder, name and content of every file, sorted.
     *
     * @param array $entries Entries as describe() or a manifest gives them.
     * @return array The signature.
     */
    public static function signature(array $entries): array {
        $signature = array_map(fn(array $entry) => $entry['filepath'] . $entry['filename'] . ' ' . $entry['sha1'], $entries);
        sort($signature);
        return $signature;
    }

    /**
     * Why a file setting would refuse these entries, or ''.
     *
     * The rules are the ones its file picker applies: the accepted types (by the file name, as the picker checks them),
     * the most files, the largest file, no folder unless the setting takes folders; and every name one a file area
     * accepts, once.
     *
     * @param configstoredfile $setting The setting.
     * @param array $entries The manifest's entries.
     * @return string The reason, or ''.
     */
    public static function problem(configstoredfile $setting, array $entries): string {
        return self::problem_for(self::area($setting)['options'], $entries);
    }

    /**
     * Why a file area of these options would refuse these entries, or ''.
     *
     * The rules of problem(), for an area that is not a setting's (a record's file area).
     *
     * @param array $options The area's options: maxfiles, subdirs, maxbytes, accepted_types.
     * @param array $entries The manifest's entries.
     * @return string The reason, or ''.
     */
    public static function problem_for(array $options, array $entries): string {
        $options += ['maxfiles' => -1, 'subdirs' => 0, 'maxbytes' => 0, 'accepted_types' => '*'];
        $maxfiles = (int) $options['maxfiles'];
        if ($maxfiles > 0 && count($entries) > $maxfiles) {
            return get_string('settingstransfer_reason_toomanyfiles', 'theme_dimensions', $maxfiles);
        }
        $types = new \core_form\filetypes_util();
        $seen = [];
        foreach ($entries as $entry) {
            $filename = $entry['filename'];
            $filepath = $entry['filepath'];
            $valid = $filename !== '' && $filename !== '.' && clean_param($filename, PARAM_FILE) === $filename
                && clean_param($filepath, PARAM_PATH) === $filepath && str_starts_with($filepath, '/')
                && str_ends_with($filepath, '/') && ($filepath === '/' || !empty($options['subdirs']))
                && !isset($seen[$filepath . $filename]);
            if (!$valid) {
                return get_string('settingstransfer_reason_badfilename', 'theme_dimensions');
            }
            $seen[$filepath . $filename] = true;
            if (!$types->is_allowed_file_type($filename, $options['accepted_types'])) {
                return get_string('settingstransfer_reason_filetype', 'theme_dimensions', $filename);
            }
            $maxbytes = (int) $options['maxbytes'];
            if ($maxbytes > 0 && $entry['size'] > $maxbytes) {
                return get_string('settingstransfer_reason_filetoolarge', 'theme_dimensions', $filename);
            }
        }
        return '';
    }

    /**
     * Write the entries into a new draft area of the current user, for the setting's own write.
     *
     * @param array $entries The manifest's entries.
     * @param package $package The archive, whose every read is checked against the manifest again.
     * @return int|null The draft item id, or null when an entry no longer reads as its manifest says.
     */
    public static function draft(array $entries, package $package): ?int {
        global $USER;

        $fs = get_file_storage();
        $usercontextid = \context_user::instance((int) $USER->id)->id;
        $draftid = file_get_unused_draft_itemid();
        $fs->create_directory($usercontextid, 'user', 'draft', $draftid, '/');
        foreach ($entries as $entry) {
            $bytes = $package->read($entry);
            if ($bytes === null) {
                $fs->delete_area_files($usercontextid, 'user', 'draft', $draftid);
                return null;
            }
            $fs->create_file_from_string([
                'contextid' => $usercontextid,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => $entry['filepath'],
                'filename' => $entry['filename'],
                'userid' => (int) $USER->id,
            ], $bytes);
            unset($bytes);
        }
        return $draftid;
    }

    /**
     * Remove a draft area of the current user once the setting's write has copied it.
     *
     * @param int $draftid The draft's item id.
     * @return void
     */
    public static function forget_draft(int $draftid): void {
        global $USER;

        $usercontextid = \context_user::instance((int) $USER->id)->id;
        get_file_storage()->delete_area_files($usercontextid, 'user', 'draft', $draftid);
    }
}
