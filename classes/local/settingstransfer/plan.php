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
 * Theme Dimensions - What an import would change, setting by setting
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * One row per setting and per record of a file, with what the site holds now and what would happen to it.
 *
 * Built for the preview and built again, under the lock, by the applier: only the selectable rows (CHANGES, NEW,
 * REMOVES) are ever written, and the ticks of the preview can only select among them. Nothing here writes. The rows of
 * records are records::plan()'s, keyed `records/<table>/<n>`; they carry `record` true.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plan {
    /** @var string The file's value differs from the stored one and may be written. */
    public const CHANGES = 'changes';

    /** @var string The file's value is the stored one. */
    public const UNCHANGED = 'unchanged';

    /** @var string The key names no setting of this site: another component, a core or internal key, a component not installed. */
    public const UNKNOWN = 'unknown';

    /** @var string The setting's page refuses the current user. */
    public const NOTALLOWED = 'notallowed';

    /** @var string The value is not one the setting takes. */
    public const INVALID = 'invalid';

    /** @var string A record that names no row of this site: writing it creates one. */
    public const NEW = 'new';

    /** @var string A record whose key cannot be found or made here (a snippet this site lacks, a category not found). */
    public const UNMAPPABLE = 'unmappable';

    /** @var string A row of this site that the snapshot being restored does not hold: restoring deletes it. */
    public const REMOVES = 'removes';

    /** @var array The statuses a tick may select. */
    public const SELECTABLE = [self::CHANGES, self::NEW, self::REMOVES];

    /** @var array The rows by 'component/name', in the file's order. */
    private array $rows = [];

    /** @var array Components of the file whose version differs from the installed one: component => [file, site]. */
    private array $warnings = [];

    /** @var array The names of the zip's entries its manifest does not list, never read. */
    private array $ignored = [];

    /** @var array The tables of the file's records this site does not move. */
    private array $unknowntables = [];

    /**
     * Build the plan of a parsed file against the current user's allowlist.
     *
     * The files of a file setting are read from the package and checked against the manifest here, so a row of
     * status CHANGES carries files that matched when the plan was built; the applier reads them again to write.
     *
     * @param array $parsed The file, as format::parse() returns it.
     * @param catalogue $catalogue The allowlist.
     * @param package|null $package The file's package, for the files it lists; null reads none.
     * @param bool $replace Whether the file is a snapshot being restored: its tables are put back whole, so a row it
     *        does not hold is a REMOVES row. Never true for an uploaded file.
     * @return self The plan.
     */
    public static function build(array $parsed, catalogue $catalogue, ?package $package = null, bool $replace = false): self {
        $plan = new self();
        $plan->ignored = $package ? $package->ignored() : [];
        foreach ($parsed['components'] as $component => $part) {
            $installed = catalogue::installed($component);
            if ($installed !== null && $part['version'] !== null && $part['version'] !== $installed) {
                $plan->warnings[$component] = ['file' => $part['version'], 'site' => $installed];
            }
            foreach ($part['settings'] as $name => $value) {
                $plan->add($component . '/' . $name, $component, (string) $name, $value, $catalogue);
            }
        }
        foreach ($parsed['files'] ?? [] as $key => $entries) {
            $plan->add_files((string) $key, $entries, $catalogue, $package);
        }
        $records = records::plan($parsed['records'] ?? [], $package, $replace);
        $plan->rows += $records['rows'];
        $plan->unknowntables = $records['unknown'];
        return $plan;
    }

    /**
     * The row of one key, before its status is decided.
     *
     * @param string $key 'component/name'.
     * @param array|null $entry The catalogue's entry, or null.
     * @return array The row.
     */
    private static function row_of(string $key, ?array $entry): array {
        [$component, $name] = array_pad(explode('/', $key, 2), 2, '');
        return [
            'key' => $key,
            'component' => $component,
            'name' => $name,
            'title' => $entry['title'] ?? '',
            'group' => $entry['group'] ?? '',
            'current' => null,
            'new' => null,
            'status' => self::UNKNOWN,
            'reason' => '',
            'code' => (bool) ($entry['code'] ?? false),
            'choice' => '',
            'files' => false,
            'currentfiles' => [],
            'newfiles' => [],
            'entries' => [],
            'record' => false,
        ];
    }

    /**
     * Add the row of one file setting of the file: its files now, the file's, and whether they may be written.
     *
     * A file setting's row replaces a row its key had among the values: the files are what moves it.
     *
     * @param string $key 'component/name'.
     * @param array $entries The manifest's entries for it.
     * @param catalogue $catalogue The allowlist.
     * @param package|null $package The package the entries are read from.
     * @return void
     */
    private function add_files(string $key, array $entries, catalogue $catalogue, ?package $package): void {
        $entry = $catalogue->entry($key);
        $row = self::row_of($key, $entry);
        $row['files'] = true;
        $row['entries'] = $entries;
        $matched = true;
        foreach ($entries as $listed) {
            $matches = $package !== null && $package->read($listed) !== null;
            $matched = $matched && $matches;
            $row['newfiles'][] = [
                'filename' => $listed['filepath'] === '/' ? $listed['filename'] : $listed['filepath'] . $listed['filename'],
                'size' => $listed['size'],
                'matches' => $matches,
            ];
        }
        if ($entry === null) {
            $this->rows[$key] = $row;
            return;
        }
        if (!$entry['files']) {
            $row['status'] = self::INVALID;
            $row['reason'] = get_string('settingstransfer_reason_notafilesetting', 'theme_dimensions');
            $this->rows[$key] = $row;
            return;
        }
        $current = filesetting::describe($key, filesetting::files($entry['setting']));
        foreach ($current as $file) {
            $row['currentfiles'][] = [
                'filename' => $file['filepath'] === '/' ? $file['filename'] : $file['filepath'] . $file['filename'],
                'size' => $file['size'],
                'matches' => true,
            ];
        }
        if (!$entry['allowed']) {
            $row['status'] = self::NOTALLOWED;
        } else if (!$matched) {
            $row['status'] = self::INVALID;
            $row['reason'] = get_string('settingstransfer_reason_entrymismatch', 'theme_dimensions');
        } else if (($problem = filesetting::problem($entry['setting'], $entries)) !== '') {
            $row['status'] = self::INVALID;
            $row['reason'] = $problem;
        } else {
            $same = filesetting::signature($current) === filesetting::signature($entries);
            $row['status'] = $same ? self::UNCHANGED : self::CHANGES;
        }
        $this->rows[$key] = $row;
    }

    /**
     * Add the row of one key of the file.
     *
     * @param string $key 'component/name'.
     * @param string $component The component as the file names it.
     * @param string $name The setting's name as the file names it.
     * @param mixed $value The file's value.
     * @param catalogue $catalogue The allowlist.
     * @return void
     */
    private function add(string $key, string $component, string $name, $value, catalogue $catalogue): void {
        $entry = $catalogue->entry($key);
        $row = ['component' => $component, 'name' => $name] + self::row_of($key, $entry);
        $row['new'] = is_scalar($value) || $value === null ? $value : json_encode($value);
        if ($entry === null) {
            $this->rows[$key] = $row;
            return;
        }
        $setting = $entry['setting'];
        $row['current'] = catalogue::stored($setting);
        if (!$entry['allowed']) {
            $row['status'] = self::NOTALLOWED;
            $this->rows[$key] = $row;
            return;
        }
        if ($entry['files']) {
            $row['status'] = self::INVALID;
            $row['reason'] = get_string('settingstransfer_reason_filesetting', 'theme_dimensions');
            $this->rows[$key] = $row;
            return;
        }
        $problem = catalogue::problem($setting, $value);
        if ($problem !== '') {
            $row['status'] = self::INVALID;
            $row['reason'] = $problem;
        } else {
            $row['status'] = $row['current'] === $value ? self::UNCHANGED : self::CHANGES;
            if ($setting instanceof \core_admin\setting\setting\configselect && is_array($setting->choices)) {
                $row['choice'] = (string) ($setting->choices[$value] ?? '');
            }
        }
        $this->rows[$key] = $row;
    }

    /**
     * Every row, by 'component/name'.
     *
     * @return array The rows: key, component, name, title, group, current, new, status, reason, code, choice; and for
     *         a file setting files (true), currentfiles and newfiles (filename, size, matches) and entries (the manifest's).
     */
    public function rows(): array {
        return $this->rows;
    }

    /**
     * One row.
     *
     * @param string $key 'component/name'.
     * @return array|null The row, or null when the file does not name the key.
     */
    public function row(string $key): ?array {
        return $this->rows[$key] ?? null;
    }

    /**
     * The keys of the rows a tick may select: those that would change, create or remove something.
     *
     * @return array The keys.
     */
    public function changes(): array {
        return array_keys(array_filter($this->rows, fn(array $row) => self::selectable($row)));
    }

    /**
     * Whether a row may be ticked and written.
     *
     * @param array $row A row.
     * @return bool
     */
    public static function selectable(array $row): bool {
        return in_array($row['status'], self::SELECTABLE, true);
    }

    /**
     * The tables of the file's records that this site does not move: named on the preview, never read.
     *
     * @return array Their names.
     */
    public function unknown_tables(): array {
        return $this->unknowntables;
    }

    /**
     * The components of another version than the installed one.
     *
     * @return array component => ['file' => int, 'site' => int].
     */
    public function warnings(): array {
        return $this->warnings;
    }

    /**
     * The zip's entries its manifest does not list: never read, named on the preview.
     *
     * @return array Their names.
     */
    public function ignored(): array {
        return $this->ignored;
    }
}
