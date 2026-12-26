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
 * Theme Dimensions - The records of a transfer: export, plan rows, writes
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use theme_dimensions\local\settingstransfer\records\branding;
use theme_dimensions\local\settingstransfer\records\flavours;
use theme_dimensions\local\settingstransfer\records\menus;
use theme_dimensions\local\settingstransfer\records\snippets;
use theme_dimensions\local\settingstransfer\records\table;

/**
 * The four tables a transfer moves by natural keys (phase 3 of docs/settings-transfer/DESIGN.md), as one unit.
 *
 * A record's key in the plan is `records/<table>/<n>`, n its place in the file's list; a row a restore would delete is
 * `records/<table>/remove/<id>`. Only a snapshot (a file this site wrote, source::SNAPSHOT) produces removals, so an
 * uploaded file never deletes a row whatever it carries. Every decision a row needs is taken while the plan is built:
 * the key, the allowlist, the mapping, the files against their area's rules, the user's right; write() only writes the
 * rows the applier selected among them.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class records {
    /** @var string The first segment of every record's plan key: no component or file setting may be named so. */
    public const KEY = 'records';

    /** @var string The field of a snapshot's record holding the id of the row it was read from; an import ignores it. */
    public const ROWID = 'rowid';

    /** @var array The tables, in the order they are written. */
    public const TABLES = [flavours::class, menus::class, snippets::class, branding::class];

    /**
     * The handler of each table, over one mapper.
     *
     * @param mapper|null $mapper The mapper; a new one when null.
     * @return table[] By table name.
     */
    public static function handlers(?mapper $mapper = null): array {
        $mapper ??= new mapper();
        $handlers = [];
        foreach (self::TABLES as $class) {
            $handlers[$class::name()] = new $class($mapper);
        }
        return $handlers;
    }

    /**
     * The plan key of the n-th record of a table in the file.
     *
     * @param string $table The table.
     * @param int $n The record's place.
     * @return string The key.
     */
    public static function key(string $table, int $n): string {
        return self::KEY . '/' . $table . '/' . $n;
    }

    /**
     * The plan key of a row a restore would delete.
     *
     * @param string $table The table.
     * @param int $id The row's id.
     * @return string The key.
     */
    public static function remove_key(string $table, int $id): string {
        return self::KEY . '/' . $table . '/remove/' . $id;
    }

    /**
     * The records of the current user's export: every row of the tables of the chosen components that the user may
     * write, with its files.
     *
     * @param array $components The components chosen, among format::COMPONENTS.
     * @return array 'records' => [table => [record]], 'files' => stored files by entry name, 'sources' => by entry
     *         name, what each file belongs to (table, row, area, label), for the export page's image report.
     */
    public static function export(array $components): array {
        $records = [];
        $pack = [];
        $sources = [];
        // A download names no cohort or category the exporting user could not pick in Boost Union's own forms.
        foreach (self::handlers(new mapper(true)) as $name => $handler) {
            if (!in_array($handler->component(), $components, true)) {
                continue;
            }
            $rows = array_filter($handler->site(), fn(\stdClass $row) => $handler->exportable($row));
            if (!$rows) {
                continue;
            }
            [$records[$name], $files, $owners] = self::rows($handler, $rows);
            $pack += $files;
            $sources += $owners;
        }
        return ['records' => $records, 'files' => $pack, 'sources' => $sources];
    }

    /**
     * Every row of the given tables, whoever may write them, for a snapshot: a restore puts back exactly these rows. Each
     * record carries its row's id, since a name may change, or be shared, after the snapshot.
     *
     * @param array $tables The table names.
     * @return array 'records' => [table => [record]] (an empty table as an empty list), 'files' => stored files.
     */
    public static function snapshot(array $tables): array {
        $records = [];
        $pack = [];
        foreach (self::handlers() as $name => $handler) {
            if (!in_array($name, $tables, true)) {
                continue;
            }
            $rows = array_merge(...array_values($handler->rows()));
            [$records[$name], $files] = self::rows($handler, $rows);
            foreach ($rows as $n => $row) {
                $records[$name][$n][self::ROWID] = (int) $row->id;
            }
            $pack += $files;
        }
        return ['records' => $records, 'files' => $pack];
    }

    /**
     * Rows in the file's shape, each with the manifest entries of its areas, and the files to pack.
     *
     * Every area of a table that has areas is listed, empty ones included: an import replaces what it lists.
     *
     * @param table $handler The table.
     * @param array $rows The rows.
     * @return array [records, stored files by entry name, owners by entry name: table, row, area, label].
     */
    private static function rows(table $handler, array $rows): array {
        $records = [];
        $pack = [];
        $owners = [];
        foreach (array_values($rows) as $n => $row) {
            $record = $handler->export($row);
            if ($handler->areas()) {
                $record['files'] = [];
                foreach ($handler->files($row) as $area => $stored) {
                    $entries = filesetting::describe('records/' . $handler::name() . '/' . $n . '/' . $area, $stored);
                    $record['files'][$area] = $entries;
                    foreach ($entries as $k => $entry) {
                        $pack[$entry['path']] = $stored[$k];
                        $owners[$entry['path']] = [
                            'table' => $handler,
                            'row' => $row,
                            'area' => (string) $area,
                            'label' => $handler->label($record),
                        ];
                    }
                }
            }
            $records[] = $record;
        }
        return [$records, $pack, $owners];
    }

    /**
     * The plan's rows of a file's records.
     *
     * @param array $records The file's records by table, as format::parse() returns them.
     * @param package|null $package The file, for the entries.
     * @param bool $replace Whether the file is a snapshot, whose tables are put back whole (rows it lacks removed).
     * @return array 'rows' => plan rows by key, 'unknown' => table names this site does not move.
     */
    public static function plan(array $records, ?package $package, bool $replace): array {
        $handlers = self::handlers();
        $rows = [];
        $unknown = [];
        foreach ($records as $name => $list) {
            $handler = $handlers[$name] ?? null;
            if ($handler === null) {
                $unknown[] = (string) $name;
                continue;
            }
            $rows += self::plan_table($handler, $list, $package, $replace);
        }
        return ['rows' => $rows, 'unknown' => $unknown];
    }

    /**
     * The rows of one table.
     *
     * A restore deletes the rows its snapshot lacks, so each of its records is first given the row it was read from
     * ({@see self::held_rows()}), whatever that row is called now and whatever becomes of the record: refused, or without
     * a key an import could match. A record the site holds as it is has nothing to restore, even one an import would
     * refuse.
     *
     * A record not told by its id is told by its name alone: its row was deleted, and perhaps created again since, or the
     * snapshot was kept before its records carried ids. When such a record will not be written, and the site does not
     * hold it as it is, its row may go by another name now: any row the snapshot seems to lack may be that one, so none
     * is deleted.
     *
     * @param table $handler The table.
     * @param array $list The file's records.
     * @param package|null $package The file.
     * @param bool $replace Whether rows the file lacks are removed.
     * @return array Rows by key.
     */
    private static function plan_table(table $handler, array $list, ?package $package, bool $replace): array {
        $name = $handler::name();
        $cleaned = [];
        // Set before the records are cleaned: a rule of clean() may stand down on a restore.
        $handler->restoring = $replace;
        foreach ($list as $n => $raw) {
            $cleaned[$n] = $handler->clean($raw);
        }
        $handler->order(array_map(fn(array $c) => $c['record'], array_filter($cleaned, fn($c) => $c['invalid'] === '')));
        $site = $handler->site();
        $rows = [];
        $named = [];
        $restores = $replace && $handler->removable();
        // Whether a record is written over the row it was read from, and not over the one its key names.
        $byrow = $restores && $handler->renames();
        [$own, $asstored, $byid] = $restores ? self::held_rows($handler, $list) : [[], [], []];
        $kept = [];
        $held = [];
        $untold = false;
        foreach ($cleaned as $n => $clean) {
            $record = $clean['record'];
            $key = $handler->key($record);
            $shown = $handler->shown($record, $key['key']);
            $row = self::row(self::key($name, $n), $handler, $handler->label($record));
            if ($clean['invalid'] !== '') {
                $row['status'] = plan::INVALID;
                $row['reason'] = $clean['invalid'];
            } else if ($key['key'] === null) {
                $row['status'] = plan::UNMAPPABLE;
                $row['reason'] = $key['unmappable'];
            } else if (!$byrow && isset($named[$key['key']])) {
                $row['status'] = plan::INVALID;
                $row['reason'] = get_string('settingstransfer_reason_twice', 'theme_dimensions');
            } else {
                $named[$key['key']] = true;
                $row['match'] = $key['key'];
                $target = $byrow ? ($own[$n] ?? null) : ($site[$key['key']] ?? null);
                $row = self::plan_record($row, $handler, $record, $target, $package);
            }
            if (isset($asstored[$n]) && in_array($row['status'], [plan::INVALID, plan::UNMAPPABLE], true)) {
                $row = ['status' => plan::UNCHANGED, 'reason' => '', 'notes' => []] + $row;
            }
            foreach ([$own[$n] ?? null, $row['site']] as $siterow) {
                if ($siterow !== null) {
                    $kept[(int) $siterow->id] = true;
                }
            }
            if ($restores && !isset($list[$n][self::ROWID])) {
                // An earlier version kept one row of each name: another of that name is not one the snapshot lacks. A record
                // that names no row holds none, the row without a name included.
                $called = $handler->names($list[$n]);
                if ($called !== null) {
                    $held[$called] = true;
                }
            }
            if ($restores && !isset($byid[$n])) {
                $untold = $untold || !in_array($row['status'], [plan::NEW, plan::CHANGES, plan::UNCHANGED], true);
            }
            $rows[$row['key']] = self::sealed($row, $shown);
        }
        if ($restores) {
            foreach ($handler->rows() as $key => $siterows) {
                foreach ($siterows as $siterow) {
                    if (!isset($kept[(int) $siterow->id]) && !isset($held[(string) $key])) {
                        $row = self::plan_removal($handler, $siterow, $untold);
                        $rows[$row['key']] = $row;
                    }
                }
            }
        }
        return $rows;
    }

    /**
     * The row of a restore that deletes a row its snapshot lacks.
     *
     * @param table $handler The table.
     * @param \stdClass $siterow The row.
     * @param bool $untold Whether it may be a row the snapshot holds under another name, and is kept.
     * @return array The plan's row.
     */
    private static function plan_removal(table $handler, \stdClass $siterow, bool $untold): array {
        $label = $handler->label($handler->export($siterow));
        $row = self::row(self::remove_key($handler::name(), (int) $siterow->id), $handler, $label);
        $row['site'] = $siterow;
        $row['remove'] = true;
        if (!$handler->allowed($siterow, [])) {
            $row['status'] = plan::NOTALLOWED;
            $row['title'] = '';
        } else if ($untold) {
            $row['status'] = plan::UNMAPPABLE;
            $row['reason'] = get_string('settingstransfer_reason_untold', 'theme_dimensions');
        } else {
            $row['status'] = plan::REMOVES;
        }
        return $row;
    }

    /**
     * The row of this site each record of a snapshot holds, no row held twice: the row it was read from, by its id. A
     * record whose row is gone (deleted, and perhaps created again by a restore), or that carries no id, takes a row of
     * its name no other record holds, one stored exactly as it says before any other.
     *
     * @param table $handler The table.
     * @param array $list The snapshot's records.
     * @return array [row by the record's place, those stored as the record says, those told by their id].
     */
    private static function held_rows(table $handler, array $list): array {
        $free = [];
        foreach ($handler->rows() as $name => $siterows) {
            foreach ($siterows as $siterow) {
                $free[(int) $siterow->id] = [(string) $name, $siterow];
            }
        }
        $own = [];
        foreach ($list as $n => $raw) {
            $id = $raw[self::ROWID] ?? null;
            if (is_int($id) && isset($free[$id])) {
                $own[$n] = $free[$id][1];
                unset($free[$id]);
            }
        }
        $byid = $own;
        foreach ([true, false] as $exact) {
            foreach (array_diff_key($list, $own) as $n => $raw) {
                $name = $handler->names($raw);
                foreach ($free as $id => [$called, $siterow]) {
                    if ($name === $called && (!$exact || self::as_stored($handler, $raw, $siterow))) {
                        $own[$n] = $siterow;
                        unset($free[$id]);
                        break;
                    }
                }
            }
        }
        $asstored = array_filter($own, fn($siterow, $n) => self::as_stored($handler, $list[$n], $siterow), ARRAY_FILTER_USE_BOTH);
        return [$own, $asstored, $byid];
    }

    /**
     * Whether a snapshot's record is, field by field and file by file, the row this site holds.
     *
     * Only the fields and the file areas the record carries are compared: a snapshot kept before its table gained a
     * field or an area says nothing of it, and a restore writes nothing to it ({@see records\table::clean_fields()};
     * {@see self::plan_record()} reads the areas the record lists, and a snapshot lists every area it knew, empty
     * ones included).
     *
     * @param table $handler The table.
     * @param array $raw The record as the file holds it.
     * @param \stdClass $siterow The row.
     * @return bool
     */
    private static function as_stored(table $handler, array $raw, \stdClass $siterow): bool {
        $files = $raw['files'] ?? [];
        unset($raw['files'], $raw[self::ROWID]);
        if (json_encode($raw) !== json_encode(array_intersect_key($handler->export($siterow), $raw))) {
            return false;
        }
        $now = $handler->files($siterow);
        foreach (array_keys($handler->areas()) as $area) {
            if (!array_key_exists($area, $files)) {
                continue;
            }
            $signature = filesetting::signature(filesetting::describe('', $now[$area] ?? []));
            if ($signature !== filesetting::signature($files[$area] ?? [])) {
                return false;
            }
        }
        return true;
    }

    /**
     * A row the viewer may not be told about: everything that names or shows the record goes, and so does the difference
     * between a key that names nothing, a record the viewer may not manage and one that is also invalid (all are not
     * allowed).
     *
     * @param array $row The row.
     * @param bool $shown Whether the table lets the viewer see the record.
     * @return array The row, blanked when not shown.
     */
    private static function sealed(array $row, bool $shown): array {
        if ($shown) {
            return $row;
        }
        foreach (['title', 'reason'] as $field) {
            $row[$field] = '';
        }
        foreach (['notes', 'data', 'files', 'currentfiles', 'newfiles'] as $field) {
            $row[$field] = [];
        }
        $row['current'] = null;
        $row['new'] = null;
        // One status whatever stage decided the row: a key that names nothing (unmappable), and a record the viewer
        // may not manage, valid or not, must not tell apart.
        $row['status'] = plan::NOTALLOWED;
        return $row;
    }

    /**
     * Decide one record whose key resolved: its stored shape, its files, the user's right, and whether it changes.
     *
     * @param array $row The row so far.
     * @param table $handler The table.
     * @param array $record The cleaned record.
     * @param \stdClass|null $site The row of this site it matches.
     * @param package|null $package The file.
     * @return array The row.
     */
    private static function plan_record(array $row, table $handler, array $record, ?\stdClass $site, ?package $package): array {
        $resolved = $handler->resolve($record, $site);
        $row['site'] = $site;
        $row['data'] = $resolved['data'];
        $row['notes'] = $resolved['notes'];
        if ($resolved['invalid'] !== '') {
            $row['status'] = plan::INVALID;
            $row['reason'] = $resolved['invalid'];
            return $row;
        }
        if (!$handler->allowed($site, $resolved['data'])) {
            // Nothing of the row is shown to a user who may not write it, not even its name: a snapshot is the site's.
            $row['status'] = plan::NOTALLOWED;
            $row['notes'] = [];
            $row['title'] = '';
            return $row;
        }
        $areas = $handler->areas();
        $current = $site ? $handler->files($site) : [];
        $samefiles = true;
        foreach ($record['files'] ?? [] as $area => $entries) {
            $problem = self::files_problem($handler, $area, $entries, $areas[$area], $package);
            if ($problem !== '') {
                $row['status'] = plan::INVALID;
                $row['reason'] = $problem;
                return $row;
            }
            $row['files'][$area] = $entries;
            $now = filesetting::describe('', $current[$area] ?? []);
            $samefiles = $samefiles && filesetting::signature($now) === filesetting::signature($entries);
            foreach ($now as $file) {
                $row['currentfiles'][] = ['area' => $area, 'filename' => $file['filename'], 'size' => $file['size']];
            }
            foreach ($entries as $entry) {
                $row['newfiles'][] = ['area' => $area, 'filename' => $entry['filename'], 'size' => $entry['size']];
            }
        }
        $stored = $site ? $handler->stored($site) : null;
        [$row['current'], $row['new']] = self::diff($stored, $resolved['data']);
        if ($site === null) {
            $row['status'] = plan::NEW;
        } else {
            $same = table::normal($stored) === table::normal($resolved['data']) && $samefiles;
            $row['status'] = $same ? plan::UNCHANGED : plan::CHANGES;
        }
        return $row;
    }

    /**
     * Why a record's area refuses its entries, or '': an entry that does not read as listed, the area's rules, the
     * table's own check of the bytes.
     *
     * @param table $handler The table.
     * @param string $area The area.
     * @param array $entries The manifest's entries.
     * @param array $options The area's options.
     * @param package|null $package The file.
     * @return string The reason, or ''.
     */
    private static function files_problem(
        table $handler,
        string $area,
        array $entries,
        array $options,
        ?package $package
    ): string {
        foreach ($entries as $entry) {
            $bytes = $package?->read($entry);
            if ($bytes === null) {
                return get_string('settingstransfer_reason_entrymismatch', 'theme_dimensions');
            }
            $problem = $handler->entry_problem($area, $bytes);
            unset($bytes);
            if ($problem !== '') {
                return $problem;
            }
        }
        return filesetting::problem_for($options, $entries);
    }

    /**
     * The fields that differ, as the preview prints them: one line per field, `field: value`.
     *
     * @param array|null $stored The stored shape now, or null for a new row.
     * @param array $data The stored shape the record would leave.
     * @return array [current text or null, new text].
     */
    private static function diff(?array $stored, array $data): array {
        $current = [];
        $new = [];
        foreach ($data as $field => $value) {
            $before = $stored[$field] ?? null;
            if ($stored !== null && table::normal($before) === table::normal($value)) {
                continue;
            }
            if ($stored === null && ($value === null || $value === '' || $value === [])) {
                continue;
            }
            $new[] = $field . ': ' . self::text($value);
            if ($stored !== null) {
                $current[] = $field . ': ' . self::text($before);
            }
        }
        return [$current ? implode("\n", $current) : null, $new ? implode("\n", $new) : null];
    }

    /**
     * A stored-shape value as text.
     *
     * @param mixed $value The value.
     * @return string The text.
     */
    private static function text($value): string {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        return $value === null ? '-' : (string) $value;
    }

    /**
     * A record's row before its status is decided; the shape of plan's rows, with the record's own keys.
     *
     * @param string $key The row's key.
     * @param table $handler The table.
     * @param string $label The record's label.
     * @return array The row.
     */
    private static function row(string $key, table $handler, string $label): array {
        return [
            'key' => $key,
            'component' => $handler->component(),
            'name' => $handler::name(),
            'title' => $label,
            'group' => $handler->title(),
            'current' => null,
            'new' => null,
            'status' => plan::INVALID,
            'reason' => '',
            'code' => $handler->code(),
            'choice' => '',
            'files' => [],
            'currentfiles' => [],
            'newfiles' => [],
            'entries' => [],
            'record' => true,
            'table' => $handler::name(),
            'remove' => false,
            'site' => null,
            'data' => [],
            'notes' => [],
            'match' => null,
        ];
    }

    /**
     * Write the selected rows, table by table in TABLES order, and report each.
     *
     * Every record is written inside one transaction of its own (its row, its items, its files), which Boost Union's
     * own nested transactions join. Anything thrown rolls that record back whole and reports it not applied, with the
     * reason when the exception is one meant to be read (not a database error), and the import goes on with the next
     * record. No permission is asked inside it: every rule was decided while the plan was built. After the writes each
     * row is read back from the table.
     *
     * @param array $rows The plan's record rows to write, by key.
     * @param package $package The file.
     * @param result $result The outcome, added to.
     * @return void
     */
    public static function write(array $rows, package $package, result $result): void {
        global $DB;

        $handlers = self::handlers();
        foreach ($handlers as $name => $handler) {
            $written = [];
            foreach ($rows as $key => $row) {
                if ($row['table'] !== $name) {
                    continue;
                }
                // The import runs under no transaction; one found open is the caller's, which this cannot undo alone.
                $enclosed = $DB->is_transaction_started();
                $transaction = $DB->start_delegated_transaction();
                try {
                    if ($row['remove']) {
                        $handler->remove($row['site']);
                    } else {
                        $handler->write($row, $package);
                    }
                    $transaction->allow_commit();
                    $written[$key] = $row;
                } catch (\Throwable $e) {
                    try {
                        $transaction->rollback($e);
                    } catch (\Throwable $rolledback) {
                        // Core's rollback rethrows what it was given.
                        unset($rolledback);
                    }
                    if ($enclosed) {
                        throw $e;
                    }
                    if ($DB->is_transaction_started()) {
                        // A transaction Boost Union opened inside the write and never closed (the exception left it
                        // on core's stack, and core refuses every later commit): core's own way of dropping it.
                        $DB->force_transaction_rollback();
                    }
                    $handler->rolled_back();
                    $reason = $e instanceof \moodle_exception && !($e instanceof \dml_exception)
                        ? $e->getMessage()
                        : get_string('settingstransfer_reason_writefailed', 'theme_dimensions');
                    $result->add($key, $row['title'], $row['group'], result::NOTAPPLIED, $reason);
                }
            }
            if ($written) {
                $handler->finish($written);
            }
            self::read_back($name, $written, $result);
        }
    }

    /**
     * Report each written row by what its table holds now.
     *
     * @param string $name The table.
     * @param array $written The rows written, by key.
     * @param result $result The outcome, added to.
     * @return void
     */
    private static function read_back(string $name, array $written, result $result): void {
        if (!$written) {
            return;
        }
        $handler = self::handlers()[$name];
        $named = $handler->rows();
        $byid = array_column(array_merge(...array_values($named)), null, 'id');
        foreach ($written as $key => $row) {
            if ($row['remove']) {
                $ok = !isset($byid[(int) $row['site']->id]);
            } else {
                // A row written over is read by its id; a new one is among the rows of its name, which may be several.
                $id = (int) ($row['site']->id ?? 0);
                $ok = false;
                foreach ($id ? array_filter([$byid[$id] ?? null]) : ($named[$row['match']] ?? []) as $now) {
                    $ok = $ok || (table::normal($handler->stored($now)) === table::normal($row['data'])
                        && self::files_read_back($handler, $now, $row['files']));
                }
            }
            $outcome = $ok ? result::APPLIED : result::NOTAPPLIED;
            $reason = $ok ? '' : get_string('settingstransfer_reason_readback', 'theme_dimensions');
            $result->add($key, $row['title'], $row['group'], $outcome, $reason);
        }
    }

    /**
     * Whether the areas a row listed hold its files now.
     *
     * @param table $handler The table.
     * @param \stdClass $row The row as stored.
     * @param array $files The row's entries by area.
     * @return bool
     */
    private static function files_read_back(table $handler, \stdClass $row, array $files): bool {
        if (!$files) {
            return true;
        }
        $now = $handler->files($row);
        foreach ($files as $area => $entries) {
            if (filesetting::signature(filesetting::describe('', $now[$area] ?? [])) !== filesetting::signature($entries)) {
                return false;
            }
        }
        return true;
    }
}
