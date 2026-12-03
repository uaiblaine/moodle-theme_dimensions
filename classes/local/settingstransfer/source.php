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
 * Theme Dimensions - Where an import's file comes from
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * The file of an import: an upload in the current user's draft area, or an undo snapshot.
 *
 * A source is only an item id; the file is looked up again on every read, so the preview and the apply read the same
 * stored file and nothing posted stands in for it. A draft is looked up in the CURRENT user's own draft area only:
 * the item id of another user's draft finds nothing here.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source {
    /** @var string An upload in the user's draft area. */
    public const DRAFT = 'draft';

    /** @var string An undo snapshot. */
    public const SNAPSHOT = 'snapshot';

    /** @var string One of DRAFT and SNAPSHOT. */
    private string $kind;

    /** @var int The draft item id, or the snapshot's item id. */
    private int $itemid;

    /**
     * Build a source.
     *
     * @param string $kind One of DRAFT and SNAPSHOT.
     * @param int $itemid The item id.
     */
    private function __construct(string $kind, int $itemid) {
        $this->kind = $kind;
        $this->itemid = $itemid;
    }

    /**
     * An upload of the current user.
     *
     * @param int $draftid The draft item id the file picker filled.
     * @return self The source.
     */
    public static function draft(int $draftid): self {
        return new self(self::DRAFT, $draftid);
    }

    /**
     * An undo snapshot.
     *
     * @param int $itemid The snapshot's item id.
     * @return self The source.
     */
    public static function snapshot(int $itemid): self {
        return new self(self::SNAPSHOT, $itemid);
    }

    /**
     * Which kind of source this is.
     *
     * @return string One of DRAFT and SNAPSHOT.
     */
    public function kind(): string {
        return $this->kind;
    }

    /**
     * The parameter that names this source in a request: draftid or snapshot.
     *
     * @return array The one parameter.
     */
    public function params(): array {
        return $this->kind === self::DRAFT ? ['draftid' => $this->itemid] : ['snapshot' => $this->itemid];
    }

    /**
     * The stored file, or a refusal.
     *
     * A draft area must hold exactly one file, the way the file picker of the import form leaves it.
     *
     * @return \stored_file The file.
     * @throws refused When there is no such file for this user, or the file is over the cap.
     */
    public function file(): \stored_file {
        global $USER;

        $fs = get_file_storage();
        $file = null;
        if ($this->itemid > 0 && $this->kind === self::DRAFT && isloggedin() && !isguestuser()) {
            $files = $fs->get_area_files(\context_user::instance((int) $USER->id)->id, 'user', 'draft', $this->itemid, 'id', false);
            $file = count($files) === 1 ? reset($files) : null;
        } else if ($this->itemid > 0 && $this->kind === self::SNAPSHOT) {
            $file = snapshots::get($this->itemid);
        }
        if (!$file) {
            throw new refused('settingstransfer_err_nosource');
        }
        $cap = self::is_zip($file) ? format::MAX_ZIP : format::MAX_JSON;
        if ($file->get_filesize() > $cap) {
            throw new refused('settingstransfer_err_toolarge', display_size($cap));
        }
        return $file;
    }

    /**
     * Whether a stored file is a zip, by its first bytes (a local file header), never by its name or type.
     *
     * @param \stored_file $file The file.
     * @return bool
     */
    public static function is_zip(\stored_file $file): bool {
        $handle = $file->get_content_file_handle();
        if (!$handle) {
            return false;
        }
        $magic = fread($handle, 4);
        fclose($handle);
        return $magic === "PK\x03\x04";
    }
}
