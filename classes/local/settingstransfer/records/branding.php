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
 * Theme Dimensions - The category branding in a transfer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer\records;

use theme_dimensions\form\categoryhero;
use theme_dimensions\local\category\branding as categorybranding;
use theme_dimensions\local\settingstransfer\filesetting;
use theme_dimensions\local\settingstransfer\package;

/**
 * The branding of a category (`theme_dimensions_cat`), matched by the category's idnumber, else its name path.
 *
 * Written through local\category\branding::save(), the appearance editor's own write: validate() first (the palette's
 * contrast floor, the lengths, the vocabulary), then the row, the six file areas from drafts with the editor's own
 * options, the cache and the event. A row is written, and exported, only for a category the user may edit there:
 * moodle/category:manage in that category, asked by form\categoryhero::editable_category(), the editor's rule. The
 * capability of the transfer page (theme/boost_union:configure in the system context) is not enough on its own.
 *
 * Left out: the row's id, `categoryid` (the key), `colourfrom`, `usermodified` and the times (the write stamps the
 * importer, as the editor stamps its user). The share picture (`categoryogimage`) is a derivative and does not move.
 * A cover video is checked by its first bytes at plan time, as the editor's validation checks the upload.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class branding extends table {
    /** @var int The bytes a cover video's signature is read from. */
    private const SIGNATURE_BYTES = 12;

    /**
     * The table's name.
     *
     * @return string The name.
     */
    public static function name(): string {
        return categorybranding::TABLE;
    }

    /**
     * The component whose export carries the table.
     *
     * @return string The component.
     */
    public function component(): string {
        return 'theme_dimensions';
    }

    /**
     * The table as the preview names it.
     *
     * @return string The name.
     */
    public function title(): string {
        return get_string('settingstransfer_table_branding', 'theme_dimensions');
    }

    /**
     * The allowlist.
     *
     * @return array field => [type, length].
     */
    protected function fields(): array {
        return [
            'category' => [self::CATEGORY],
            'layout' => [self::CHAR, 16],
            'bgcolour' => [self::CHAR, 7],
            'inkcolour' => [self::CHAR, 7],
            'owncolours' => [self::INT],
            'overlay' => [self::INT],
            'tagline' => [self::CHAR, categorybranding::TAGLINE_MAXLENGTH],
            'publicsummary' => [self::CHAR, categorybranding::PUBLICSUMMARY_MAXLENGTH],
            'cardsummary' => [self::CHAR, categorybranding::CARDSUMMARY_MAXLENGTH],
            'defaultsort' => [self::CHAR, 32],
            'publicdescription' => [self::TEXT],
            'publicdescriptionformat' => [self::INT],
        ];
    }

    /**
     * The six areas, with the options the appearance editor writes them with.
     *
     * @return array area => options.
     */
    public function areas(): array {
        return [categorybranding::AREA_HERO => categorybranding::filemanager_options()] + categorybranding::single_file_areas();
    }

    /**
     * Every branding row, by category id.
     *
     * @return array categoryid => row.
     */
    public function site(): array {
        global $DB;

        $rows = [];
        foreach ($DB->get_records(self::name(), null, 'categoryid ASC') as $row) {
            $rows[(string) (int) $row->categoryid] = $row;
        }
        return $rows;
    }

    /**
     * A branding row in the file's shape: the category's key and the editor's values.
     *
     * @param \stdClass $row The row.
     * @return array The record.
     */
    public function export(\stdClass $row): array {
        $record = ['category' => $this->mapper->category_key((int) $row->categoryid)];
        foreach ($this->values($row) as $field => $value) {
            $record[$field] = $value;
        }
        return $record;
    }

    /**
     * The files of a category's six areas.
     *
     * @param \stdClass $row The row.
     * @return array area => stored files.
     */
    public function files(\stdClass $row): array {
        $context = \core\context\coursecat::instance((int) $row->categoryid, IGNORE_MISSING);
        $files = [];
        foreach (array_keys($this->areas()) as $area) {
            $stored = $context ? get_file_storage()->get_area_files(
                $context->id,
                categorybranding::COMPONENT,
                $area,
                0,
                'sortorder, filepath, filename',
                false
            ) : [];
            $files[$area] = array_values($stored);
        }
        return $files;
    }

    /**
     * An area as the appearance editor labels its field.
     *
     * @param string $area The area.
     * @return string The label.
     * @throws \coding_exception For an area the branding does not carry.
     */
    public function area_title(string $area): string {
        return get_string(match ($area) {
            categorybranding::AREA_HERO => 'categoryhero_image',
            categorybranding::AREA_COVER => 'categoryhero_cover',
            categorybranding::AREA_COVERVIDEO => 'categoryhero_covervideo',
            categorybranding::AREA_BADGES[0] => 'categoryhero_badge1',
            categorybranding::AREA_BADGES[1] => 'categoryhero_badge2',
            categorybranding::AREA_BADGES[2] => 'categoryhero_badge3',
            default => throw new \coding_exception('No file area ' . $area . ' in ' . self::name()),
        }, 'theme_dimensions');
    }

    /**
     * The category's appearance editor.
     *
     * @param \stdClass $row The branding row.
     * @return \core\url The address.
     */
    public function edit_url(\stdClass $row): ?\core\url {
        return new \core\url('/theme/dimensions/categoryhero.php', ['id' => (int) $row->categoryid]);
    }

    /**
     * A branding file on the theme's category route: the category id and the content hash, as branding::image_url()
     * and its siblings spell it (the route serves the file the category draws in that area).
     *
     * @param \stdClass $row The branding row.
     * @param string $area The area.
     * @param \stored_file $file The file.
     * @return \core\url The address.
     */
    public function file_url(\stdClass $row, string $area, \stored_file $file): ?\core\url {
        return \core\url::make_pluginfile_url(
            (int) $file->get_contextid(),
            categorybranding::COMPONENT,
            $area,
            (int) $row->categoryid,
            '/' . $file->get_contenthash() . '/',
            $file->get_filename()
        );
    }

    /**
     * The key: the category the record's key names here.
     *
     * @param array $record The cleaned record.
     * @return array key, unmappable.
     */
    public function key(array $record): array {
        $id = $this->mapper->category($record['category'] ?? null);
        if ($id === null) {
            return ['key' => null, 'unmappable' => get_string('settingstransfer_reason_nocategory', 'theme_dimensions')];
        }
        return ['key' => (string) $id, 'unmappable' => ''];
    }

    /**
     * The category a record names, or null when this site has none by that idnumber or name path (it may have been
     * renamed since).
     *
     * @param array $raw The record as the file holds it.
     * @return string|null The key.
     */
    public function names(array $raw): ?string {
        $category = $raw['category'] ?? null;
        return $this->is_category_key($category) ? $this->key(['category' => $category])['key'] : null;
    }

    /**
     * A branding is its category's: a record is written to the category it names.
     *
     * @return bool
     */
    public function renames(): bool {
        return false;
    }

    /**
     * The label: the category's name path, or its idnumber.
     *
     * @param array $record The record.
     * @return string The label.
     */
    public function label(array $record): string {
        $key = $record['category'] ?? null;
        $path = is_array($key) && is_array($key['path'] ?? null) ? array_filter($key['path'], 'is_string') : [];
        return $path ? implode(' / ', $path) : (is_array($key) ? (string) ($key['idnumber'] ?? '') : '');
    }

    /**
     * The stored shape: the matched row (or the editor's defaults) with the file's fields over it, as validate() keeps
     * them; a value validate() refuses makes the record invalid.
     *
     * @param array $record The cleaned record.
     * @param \stdClass|null $site The matched row.
     * @return array data, notes, invalid.
     */
    public function resolve(array $record, ?\stdClass $site): array {
        $categoryid = (int) $this->key($record)['key'];
        $values = $site ? $this->values($site) : $this->values(categorybranding::defaults($categoryid));
        foreach (array_keys($values) as $field) {
            if (array_key_exists($field, $record) && $record[$field] !== null) {
                $values[$field] = $record[$field];
            }
        }
        try {
            $data = categorybranding::validate((object) $values);
        } catch (\invalid_parameter_exception $e) {
            $reason = get_string('settingstransfer_reason_branding', 'theme_dimensions', (string) $e->debuginfo);
            return ['data' => ['categoryid' => $categoryid] + $values, 'notes' => [], 'invalid' => $reason];
        }
        return ['data' => ['categoryid' => $categoryid] + $data, 'notes' => [], 'invalid' => ''];
    }

    /**
     * The stored shape of a row: its category and its values as validate() keeps them.
     *
     * @param \stdClass $row The row.
     * @return array The stored shape.
     */
    public function stored(\stdClass $row): array {
        $values = $this->values($row);
        try {
            return ['categoryid' => (int) $row->categoryid] + categorybranding::validate((object) $values);
        } catch (\invalid_parameter_exception $e) {
            // A row stored by an older version may break a rule validate() now has: it compares as stored.
            return ['categoryid' => (int) $row->categoryid] + $values;
        }
    }

    /**
     * The editor's values of a row, read back into their vocabulary.
     *
     * @param \stdClass $row The row, or branding::defaults().
     * @return array field => value.
     */
    private function values(\stdClass $row): array {
        $read = (int) ($row->id ?? 0) ? categorybranding::record((int) $row->categoryid) : $row;
        return [
            'layout' => (string) $read->layout,
            'bgcolour' => (string) $read->bgcolour,
            'inkcolour' => (string) $read->inkcolour,
            'owncolours' => empty($read->owncolours) ? 0 : 1,
            'overlay' => (int) $read->overlay,
            'tagline' => (string) $read->tagline,
            'publicsummary' => (string) $read->publicsummary,
            'cardsummary' => (string) $read->cardsummary,
            'defaultsort' => (string) $read->defaultsort,
            'publicdescription' => (string) $read->publicdescription,
            'publicdescriptionformat' => (int) $read->publicdescriptionformat,
        ];
    }

    /**
     * Whether the current user may write the branding: moodle/category:manage in that category, as the editor asks.
     *
     * @param \stdClass|null $site The matched row, or null.
     * @param array $data The stored shape, or [] for a removal.
     * @return bool
     */
    public function allowed(?\stdClass $site, array $data): bool {
        $categoryid = $site ? (int) $site->categoryid : (int) ($data['categoryid'] ?? 0);
        if ($categoryid <= 0) {
            return false;
        }
        try {
            categoryhero::editable_category($categoryid);
        } catch (\moodle_exception $e) {
            return false;
        }
        return true;
    }

    /**
     * Whether the preview may name a branding record: the user may manage the category it maps to, or, when it maps to
     * none, holds moodle/category:manage in the system context.
     *
     * @param array $record The cleaned record.
     * @param string|null $key The category id the record resolved to, or null.
     * @return bool
     */
    public function shown(array $record, ?string $key): bool {
        if ($key === null) {
            return has_capability('moodle/category:manage', \context_system::instance());
        }
        return $this->allowed(null, ['categoryid' => (int) $key]);
    }

    /**
     * Why an entry of a cover video area is not a video this theme serves, or ''.
     *
     * @param string $area The area.
     * @param string $bytes The entry's bytes.
     * @return string The reason, or ''.
     */
    public function entry_problem(string $area, string $bytes): string {
        if ($area !== categorybranding::AREA_COVERVIDEO) {
            return '';
        }
        if (categorybranding::video_type_of_header(substr($bytes, 0, self::SIGNATURE_BYTES)) === null) {
            return get_string('settingstransfer_reason_notavideo', 'theme_dimensions');
        }
        return '';
    }

    /**
     * Write a category's branding through the editor's own save.
     *
     * @param array $row The plan's row.
     * @param package $package The file.
     * @return void
     * @throws \moodle_exception When an entry no longer reads as its manifest says.
     */
    public function write(array $row, package $package): void {
        $data = (object) $row['data'];
        $categoryid = (int) $data->categoryid;
        unset($data->categoryid);
        $herodraft = 0;
        $drafts = [];
        try {
            foreach ($row['files'] as $area => $entries) {
                $draftid = filesetting::draft($entries, $package);
                if ($draftid === null) {
                    throw new \moodle_exception('settingstransfer_reason_entrymismatch', 'theme_dimensions');
                }
                $drafts[] = $draftid;
                if ($area === categorybranding::AREA_HERO) {
                    $herodraft = $draftid;
                } else {
                    $data->$area = $draftid;
                }
            }
            categorybranding::save($categoryid, $data, $herodraft);
        } finally {
            foreach ($drafts as $draftid) {
                filesetting::forget_draft($draftid);
            }
        }
    }

    /**
     * Delete a category's branding and empty its six areas (restore only).
     *
     * @param \stdClass $row The row.
     * @return void
     */
    public function remove(\stdClass $row): void {
        $categoryid = (int) $row->categoryid;
        categorybranding::delete_for_category($categoryid);
        $context = \core\context\coursecat::instance($categoryid, IGNORE_MISSING);
        if ($context) {
            foreach (array_keys($this->areas()) as $area) {
                get_file_storage()->delete_area_files($context->id, categorybranding::COMPONENT, $area, 0);
            }
        }
    }
}
