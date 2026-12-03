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
 * Theme Dimensions - A transfer file read: its document and, for a zip, its entries
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * A transfer file opened for one request: a JSON document, or a zip of a manifest and the files it lists.
 *
 * A zip is copied out of the file storage into the request's temporary directory so ZipArchive can open it, and is
 * never extracted: an entry is read into memory only when the manifest lists it, no further than the entry cap, and is
 * handed out only when its bytes match the manifest's size and sha1. Every cap is checked on the zip's directory before
 * the manifest is read. Entries the manifest does not list are never read, only named by ignored().
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package {
    /** @var string The name of a zip's manifest. */
    public const MANIFEST = 'manifest.json';

    /** @var \ZipArchive|null The open zip; null for a JSON file. */
    private ?\ZipArchive $zip = null;

    /** @var string|null The zip's temporary copy, removed by close(). */
    private ?string $path = null;

    /** @var array The parsed document, as format::parse() returns it. */
    private array $parsed = [];

    /** @var array The names of the zip's entries the manifest does not list. */
    private array $ignored = [];

    /**
     * Read a source, or refuse it whole.
     *
     * @param source $source The file.
     * @return self The package; close() it.
     * @throws refused When the file is missing, not the user's, over a cap, not a readable zip, without a manifest, or
     *         its document is refused.
     */
    public static function open(source $source): self {
        $package = new self();
        $file = $source->file();
        if (!source::is_zip($file)) {
            $package->parsed = format::parse($file->get_content(), false);
            return $package;
        }
        try {
            $package->open_zip($file);
        } catch (\Throwable $e) {
            $package->close();
            throw $e;
        }
        return $package;
    }

    /**
     * Open the zip, check its caps on its directory, and parse its manifest.
     *
     * @param \stored_file $file The zip.
     * @return void
     * @throws refused As open().
     */
    private function open_zip(\stored_file $file): void {
        $this->path = $file->copy_content_to_temp('theme_dimensions', 'settingstransfer_');
        $zip = new \ZipArchive();
        if (!$this->path || $zip->open($this->path, \ZipArchive::RDONLY) !== true) {
            throw new refused('settingstransfer_err_badzip');
        }
        $this->zip = $zip;
        if ($zip->numFiles > format::MAX_ZIP_ENTRIES) {
            throw new refused('settingstransfer_err_toomanyentries', format::MAX_ZIP_ENTRIES);
        }
        $total = 0;
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                throw new refused('settingstransfer_err_badzip');
            }
            $total += (int) $stat['size'];
            $names[] = (string) $stat['name'];
        }
        if ($total > format::MAX_ZIP_TOTAL) {
            throw new refused('settingstransfer_err_toolarge', display_size(format::MAX_ZIP_TOTAL));
        }
        $stat = $zip->statName(self::MANIFEST);
        if ($stat === false) {
            throw new refused('settingstransfer_err_nomanifest');
        }
        if ((int) $stat['size'] > format::MAX_JSON) {
            throw new refused('settingstransfer_err_toolarge', display_size(format::MAX_JSON));
        }
        $this->parsed = format::parse((string) $zip->getFromName(self::MANIFEST, format::MAX_JSON + 1), true);

        $listed = [self::MANIFEST => true];
        foreach ($this->parsed['files'] as $entries) {
            foreach ($entries as $entry) {
                $listed[$entry['path']] = true;
            }
        }
        foreach ($this->parsed['records'] as $list) {
            foreach ($list as $record) {
                foreach ($record['files'] ?? [] as $entries) {
                    foreach ($entries as $entry) {
                        $listed[$entry['path']] = true;
                    }
                }
            }
        }
        foreach ($names as $name) {
            if (!isset($listed[$name]) && !str_ends_with($name, '/')) {
                $this->ignored[] = $name;
            }
        }
    }

    /**
     * The document: components and their settings, the files listed per file setting, the records by table.
     *
     * @return array As format::parse() returns it.
     */
    public function parsed(): array {
        return $this->parsed;
    }

    /**
     * The zip's entries that no manifest entry lists (folders left out): never read.
     *
     * @return array Their names.
     */
    public function ignored(): array {
        return $this->ignored;
    }

    /**
     * The bytes of one listed entry, when they are what the manifest says.
     *
     * @param array $entry The manifest's entry.
     * @return string|null The bytes, or null when the entry is missing, over the cap, or of another size or sha1.
     */
    public function read(array $entry): ?string {
        if (!$this->zip || $entry['size'] > format::MAX_ZIP_ENTRY) {
            return null;
        }
        $stat = $this->zip->statName($entry['path']);
        if ($stat === false || (int) $stat['size'] !== $entry['size']) {
            return null;
        }
        $bytes = $this->zip->getFromName($entry['path'], format::MAX_ZIP_ENTRY + 1);
        if ($bytes === false || strlen($bytes) !== $entry['size'] || sha1($bytes) !== $entry['sha1']) {
            return null;
        }
        return $bytes;
    }

    /**
     * Close the zip and remove its temporary copy.
     *
     * @return void
     */
    public function close(): void {
        if ($this->zip) {
            $this->zip->close();
            $this->zip = null;
        }
        if ($this->path !== null && file_exists($this->path)) {
            unlink($this->path);
        }
        $this->path = null;
    }
}
