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
 * Theme Dimensions - One table a transfer moves by natural keys
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer\records;

use theme_dimensions\local\settingstransfer\applier;
use theme_dimensions\local\settingstransfer\format;
use theme_dimensions\local\settingstransfer\mapper;
use theme_dimensions\local\settingstransfer\package;

/**
 * A table of a transfer: its allowlist of fields, its natural key, how its ids travel, and the code that writes it.
 *
 * A record of a file goes through three shapes. The file's shape names other rows by natural key (a cohort's idnumber,
 * a category's idnumber and name path). clean() keeps only the fields of fields(), each of its type and bound, and drops
 * everything else (an id, a sort position, a column the table does not move). resolve() turns the cleaned record into
 * the stored shape: what the table would hold, ids lists as sorted string lists, so it compares with stored() of a row
 * of this site. write() hands the stored shape to the code that writes the table (Boost Union's API, a mirror of its
 * page, or this theme's own), never to insert_record() of the file.
 *
 * Who may write a row is allowed(): theme/boost_union:configure in the system context by default (the capability of
 * Boost Union's flavour, smart menu and snippet pages), asked again here so the importer is not the only holder of it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class table {
    /** @var string A string of at most the given number of characters, or null. */
    public const CHAR = 'char';

    /** @var string A string of at most format::MAX_VALUE bytes, or null. */
    public const TEXT = 'text';

    /** @var string A whole number, or null. */
    public const INT = 'int';

    /** @var string A list of short scalars (a site-independent vocabulary), or null. */
    public const LIST = 'list';

    /** @var string A list of cohort idnumbers, or null. */
    public const COHORTS = 'cohorts';

    /** @var string A list of role shortnames, or null. */
    public const ROLES = 'roles';

    /** @var string A list of category keys, or null. */
    public const CATEGORIES = 'categories';

    /** @var string One category key. */
    public const CATEGORY = 'category';

    /** @var string A map of short names to short scalars, or null. */
    public const MAP = 'map';

    /** @var bool Whether the records are a snapshot of this site being put back, not a file being imported. */
    public bool $restoring = false;

    /** @var int The longest list or map a field takes. */
    private const MAX_LIST = 1000;

    /** @var int The longest entry of a list, a map, a key. */
    private const MAX_ENTRY = 255;

    /** @var mapper The keys of this plan. */
    protected mapper $mapper;

    /**
     * Build the table over the plan's mapper.
     *
     * @param mapper $mapper The mapper, shared by every table of one plan.
     */
    public function __construct(mapper $mapper) {
        $this->mapper = $mapper;
    }

    /**
     * The table's name, the key of its records in a file.
     *
     * @return string The name.
     */
    abstract public static function name(): string;

    /**
     * The component whose export carries the table.
     *
     * @return string theme_boost_union or theme_dimensions.
     */
    abstract public function component(): string;

    /**
     * The table as the preview names it.
     *
     * @return string The name, localised.
     */
    abstract public function title(): string;

    /**
     * The allowlist: every field a record may carry, with its type and, for CHAR, its length.
     *
     * @return array field => [type, length].
     */
    abstract protected function fields(): array;

    /**
     * The file areas a record carries, by name, with the options they are written with.
     *
     * @return array area => options (maxfiles, accepted_types, maxbytes, subdirs).
     */
    public function areas(): array {
        return [];
    }

    /**
     * Every row of this site, by natural key; the first row of a key wins, as a lookup by key finds it.
     *
     * @return array key => \stdClass row.
     */
    abstract public function site(): array;

    /**
     * Every row of this site, the ones site() leaves out because an earlier row has their key included.
     *
     * A snapshot holds these, since a restore puts the table back whole. A table whose key is unique, or whose rows a
     * restore never deletes, has none to add.
     *
     * @return array key => \stdClass[] rows, in site()'s order.
     */
    public function rows(): array {
        return array_map(static fn(\stdClass $row): array => [$row], $this->site());
    }

    /**
     * A row of this site in the file's shape.
     *
     * @param \stdClass $row The row.
     * @return array The record, without files.
     */
    abstract public function export(\stdClass $row): array;

    /**
     * The stored files of a row, by area.
     *
     * @param \stdClass $row The row.
     * @return array area => stored files.
     */
    public function files(\stdClass $row): array {
        return [];
    }

    /**
     * An area as the page that writes it labels its field.
     *
     * @param string $area The area, one of areas().
     * @return string The label.
     * @throws \coding_exception For an area the table does not carry.
     */
    public function area_title(string $area): string {
        throw new \coding_exception('No file area ' . $area . ' in ' . static::name());
    }

    /**
     * The page where a row of this site is edited, files included.
     *
     * @param \stdClass $row The row.
     * @return \core\url|null The address, or null for a table without files.
     */
    public function edit_url(\stdClass $row): ?\core\url {
        return null;
    }

    /**
     * The address of one of a row's files on its own pluginfile route, as the pages that draw it address it.
     *
     * @param \stdClass $row The row.
     * @param string $area The area.
     * @param \stored_file $file The file.
     * @return \core\url|null The address, or null for a table without files.
     */
    public function file_url(\stdClass $row, string $area, \stored_file $file): ?\core\url {
        return null;
    }

    /**
     * The natural key of a cleaned record, or why it names no row this site could hold.
     *
     * @param array $record The cleaned record.
     * @return array 'key' => string|null, 'unmappable' => string ('' when the key resolved).
     */
    abstract public function key(array $record): array;

    /**
     * The key of the row of this site a record names, in site()'s spelling, whether or not the record could be written.
     *
     * Read for a restore only, which deletes the rows its snapshot lacks: a record refused for one of its values still
     * holds its row, and must keep it from being deleted. key() cannot answer that, since it reads the cleaned record,
     * which stops at the first field refused.
     *
     * @param array $raw The record as the file holds it.
     * @return string|null The key, or null when the record names no row that can be told.
     */
    public function names(array $raw): ?string {
        return $this->key($raw)['key'];
    }

    /**
     * What a record is called on the preview.
     *
     * @param array $record The record, cleaned or exported.
     * @return string The label.
     */
    abstract public function label(array $record): string;

    /**
     * The stored shape of a cleaned record: what writing it would leave in the table.
     *
     * @param array $record The cleaned record.
     * @param \stdClass|null $site The row of this site it matches, or null for a new one.
     * @return array 'data' => the stored shape, 'notes' => what the reader should know (a key not found, a row written
     *         hidden), 'invalid' => why it cannot be written, or ''.
     */
    abstract public function resolve(array $record, ?\stdClass $site): array;

    /**
     * The stored shape of a row of this site, the same fields as resolve()'s data.
     *
     * @param \stdClass $row The row.
     * @return array The stored shape.
     */
    abstract public function stored(\stdClass $row): array;

    /**
     * Write one record: create its row or update the row it matched, and its files.
     *
     * @param array $row The plan's row: data, site (the matched row or null), files (area => entries).
     * @param package $package The file, for the entries.
     * @return void
     * @throws \moodle_exception When the write fails.
     */
    abstract public function write(array $row, package $package): void;

    /**
     * Delete a row of this site, through the same code its page deletes it with (restore only).
     *
     * @param \stdClass $row The row.
     * @return void
     */
    abstract public function remove(\stdClass $row): void;

    /**
     * Run after a record's write was rolled back: drop what the write may have cached before it failed.
     *
     * @return void
     */
    public function rolled_back(): void {
    }

    /**
     * Whether a restore may delete rows of this table that its snapshot does not hold.
     *
     * @return bool
     */
    public function removable(): bool {
        return true;
    }

    /**
     * Whether a row stays itself when its key changes, as a retitled flavour does: a restore then writes a record over
     * the row it was read from. A table whose key is another object's id answers false, and is written by its key.
     *
     * @return bool
     */
    public function renames(): bool {
        return true;
    }

    /**
     * Whether the current user may write a row: theme/boost_union:configure in the system context.
     *
     * @param \stdClass|null $site The matched row, or null.
     * @param array $data The stored shape to be written, or [] for a removal.
     * @return bool
     */
    public function allowed(?\stdClass $site, array $data): bool {
        return has_capability(applier::CAPABILITY, \context_system::instance());
    }

    /**
     * Whether a row of this site goes into the current user's export.
     *
     * @param \stdClass $row The row.
     * @return bool
     */
    public function exportable(\stdClass $row): bool {
        return $this->allowed($row, []);
    }

    /**
     * Whether the preview may name a record of the file and show its values to the current user, whatever its status.
     *
     * Asked for every row, the invalid, unmappable and duplicate ones included: a table whose rows are the user's only
     * for part of the site (a category's branding) answers for the record's own key.
     *
     * @param array $record The cleaned record (only the fields read so far when it is invalid).
     * @param string|null $key The natural key the record resolved to, or null when it names no row of this site.
     * @return bool
     */
    public function shown(array $record, ?string $key): bool {
        return true;
    }

    /**
     * Why one entry of a record's area would be refused for its bytes, beyond the area's options, or ''.
     *
     * @param string $area The area.
     * @param string $bytes The entry's bytes, checked against the manifest.
     * @return string The reason, or ''.
     */
    public function entry_problem(string $area, string $bytes): string {
        return '';
    }

    /**
     * Read the whole file's records of this table before any is resolved, for a field that depends on all of them.
     *
     * @param array $records The cleaned records, by their place in the file.
     * @return void
     */
    public function order(array $records): void {
    }

    /**
     * Whether a record carries code that reaches every page (SCSS, HTML), so the preview says so.
     *
     * @return bool
     */
    public function code(): bool {
        return false;
    }

    /**
     * Run once after the writes of this table, with the rows written: caches, events.
     *
     * @param array $rows The plan's rows written.
     * @return void
     */
    public function finish(array $rows): void {
    }

    /**
     * Keep the allowlisted fields of a record, each of its type, and drop the rest; and its known file areas.
     *
     * @param array $raw The record as the file holds it.
     * @return array 'record' => the cleaned record (only the fields the file carried), 'invalid' => the first field that
     *         is not of its type, or ''.
     */
    public function clean(array $raw): array {
        $cleaned = $this->clean_fields($raw, $this->fields(), $this->vocabulary());
        if ($cleaned['invalid'] === '' && $this->areas() && array_key_exists('files', $raw)) {
            $cleaned['record']['files'] = array_intersect_key($raw['files'], $this->areas());
        }
        return $cleaned;
    }

    /**
     * Keep the fields of an allowlist, each of its type, and drop the rest.
     *
     * @param array $raw The record as the file holds it.
     * @param array $fields The allowlist: field => [type, length].
     * @param array $vocabulary The values a field takes, as vocabulary() gives them.
     * @return array record, invalid.
     */
    protected function clean_fields(array $raw, array $fields, array $vocabulary = []): array {
        $record = [];
        foreach ($fields as $field => $spec) {
            if (!array_key_exists($field, $raw)) {
                continue;
            }
            [$ok, $value] = $this->typed($raw[$field], $spec[0], (int) ($spec[1] ?? 0));
            if (!$ok) {
                return ['record' => $record, 'invalid' => get_string('settingstransfer_reason_field', 'theme_dimensions', $field)];
            }
            if ($value !== null && isset($vocabulary[$field]) && !self::offered($vocabulary[$field], $value)) {
                $reason = get_string('settingstransfer_reason_vocabulary', 'theme_dimensions', $field);
                return ['record' => $record, 'invalid' => $reason];
            }
            $record[$field] = $value;
        }
        return ['record' => $record, 'invalid' => ''];
    }

    /**
     * The values a field takes where the page that writes the table offers a closed list or checks a rule.
     *
     * A value outside it makes the whole record invalid, because the table's own code would store it as given: Boost
     * Union's flavour code reads a colour into SCSS and a menu's `byadmin` falls through to "everyone".
     *
     * @return array field => a list of the values offered, or a closure taking the cleaned value and answering whether
     *         it is acceptable. For a list-typed field every element must be offered.
     */
    protected function vocabulary(): array {
        return [];
    }

    /**
     * Whether a cleaned value is one a vocabulary entry offers.
     *
     * @param array|\Closure $rule A list of values offered, or a closure.
     * @param mixed $value The cleaned value, not null.
     * @return bool
     */
    protected static function offered($rule, $value): bool {
        if ($rule instanceof \Closure) {
            return (bool) $rule($value);
        }
        $allowed = array_map('strval', $rule);
        foreach (is_array($value) ? $value : [$value] as $one) {
            if (!is_scalar($one) || !in_array((string) $one, $allowed, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * One value against its type.
     *
     * @param mixed $value The value.
     * @param string $type One of the type constants.
     * @param int $length The length of a CHAR.
     * @return array [whether it is of the type, the value as kept].
     */
    private function typed($value, string $type, int $length): array {
        $short = fn($entry) => is_scalar($entry) && !is_bool($entry) && strlen((string) $entry) <= self::MAX_ENTRY;
        $list = fn($v) => is_array($v) && array_is_list($v) && count($v) <= self::MAX_LIST;
        if ($value === null) {
            return [$type !== self::CATEGORY, null];
        }
        switch ($type) {
            case self::CHAR:
                return [is_string($value) && \core_text::strlen($value) <= $length, $value];
            case self::TEXT:
                return [is_string($value) && strlen($value) <= format::MAX_VALUE, $value];
            case self::INT:
                $int = is_int($value) || (is_string($value) && preg_match('~^-?\d{1,15}$~', $value));
                return [$int, $int ? (int) $value : null];
            case self::LIST:
                $ok = $list($value) && count(array_filter($value, $short)) === count($value);
                return [$ok, $ok ? array_map('strval', $value) : null];
            case self::COHORTS:
            case self::ROLES:
                $ok = $list($value) && count(array_filter($value, fn($e) => is_string($e) && $short($e))) === count($value);
                if ($type === self::COHORTS) {
                    // A cohort the exporting user could not see is the token mapper::HIDDEN, which maps to nothing.
                    $ok = $list($value) && count(array_filter(
                        $value,
                        fn($e) => mapper::is_hidden($e) || (is_string($e) && $short($e))
                    )) === count($value);
                }
                return [$ok, $value];
            case self::CATEGORIES:
                $ok = $list($value) && count(array_filter(
                    $value,
                    fn($e) => mapper::is_hidden($e) || $this->is_category_key($e)
                )) === count($value);
                return [$ok, $value];
            case self::CATEGORY:
                return [$this->is_category_key($value), $value];
            case self::MAP:
                $ok = is_array($value) && count($value) <= self::MAX_LIST
                    && count(array_filter($value, $short)) === count($value)
                    && count(array_filter(array_keys($value), fn($k) => is_string($k) && $short($k))) === count($value);
                return [$ok, $ok ? array_map('strval', $value) : null];
        }
        return [false, null];
    }

    /**
     * Whether a value is a category key: an idnumber and a name path of short strings.
     *
     * @param mixed $key The value.
     * @return bool
     */
    public function is_category_key($key): bool {
        if (!is_array($key) || !is_string($key['idnumber'] ?? null) || strlen($key['idnumber']) > self::MAX_ENTRY) {
            return false;
        }
        $path = $key['path'] ?? null;
        return is_array($path) && array_is_list($path) && count($path) <= 100
            && count(array_filter($path, fn($name) => is_string($name) && strlen($name) <= self::MAX_ENTRY)) === count($path);
    }

    /**
     * A list of ids as the stored shape compares them: unique strings, sorted.
     *
     * @param mixed $ids The ids (a list, a JSON list, or null).
     * @return array|null The ids, or null for null.
     */
    public static function ids($ids): ?array {
        if (is_string($ids)) {
            $ids = json_decode($ids, true);
        }
        if (!is_array($ids)) {
            return null;
        }
        $ids = array_values(array_unique(array_map('strval', array_filter($ids, 'is_scalar'))));
        sort($ids);
        return $ids;
    }

    /**
     * A stored-shape value as it compares: scalars as strings, null as null, arrays element by element.
     *
     * @param mixed $value The value.
     * @return mixed The value to compare.
     */
    public static function normal($value) {
        if (is_array($value)) {
            return array_map([self::class, 'normal'], $value);
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        return $value === null ? null : (string) $value;
    }

    /**
     * Map a list of keys and say which were lost.
     *
     * @param mixed $keys The file's keys, or null.
     * @param string $kind cohort, role or category.
     * @param string $field The field, for the note.
     * @param array $notes The notes, added to.
     * @param bool $lost Set to whether a key was not found.
     * @return array|null The ids found, sorted, or null when the file had none.
     */
    protected function mapped($keys, string $kind, string $field, array &$notes, bool &$lost = false): ?array {
        $lost = false;
        if ($keys === null) {
            return null;
        }
        $mapped = $this->mapper->map($keys, $kind);
        $lost = $mapped['lost'] !== [];
        if ($mapped['lost']) {
            $notes[] = get_string('settingstransfer_note_lost', 'theme_dimensions', (object) [
                'field' => $field,
                'keys' => implode(', ', $mapped['lost']),
            ]);
        }
        return self::ids($mapped['ids']);
    }

    /**
     * The keys of a stored list of ids, for an export.
     *
     * @param mixed $ids The stored ids (a JSON list, or null).
     * @param string $kind cohort, role or category.
     * @return array|null The keys, or null.
     */
    protected function keys($ids, string $kind): ?array {
        $ids = self::ids($ids);
        return $ids === null ? null : $this->mapper->keys($ids, $kind);
    }
}
