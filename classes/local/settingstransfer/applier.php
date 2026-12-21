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
 * Theme Dimensions - The settings import: preview and apply
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use theme_dimensions\event\settings_imported;

/**
 * Every door of the import: the preview and the apply, each deciding everything itself.
 *
 * An import is a save of the settings pages. apply() mirrors core's admin_write_settings() (lib/adminlib.php): it
 * builds the `s_<plugin>_<name>` data of the plan, asks admin_find_write_settings() for the settings (which skips every
 * category and page whose check_access() refuses the user), and for each calls get_setting(), write_setting() and
 * post_write_settings(), then reloads the admin tree. It differs from core in three recorded ways:
 *
 * - it keeps the error of each setting instead of the tree's error list;
 * - after the write it reads the stored value back, because a select's write_setting() answers success while ignoring
 *   a value outside its choices, and a setting that stores another spelling (the colour picker's '#') did not store
 *   the file's value: such a setting is reported as not applied;
 * - it does not call write_setting_flags(): the file carries no flags (advanced, locked, Boost Union's course
 *   override), and core's method would read every enabled flag of the setting as unticked from a request that posts
 *   none. The flags stay as this site has them.
 *
 * Every refusal of the whole import happens before the lock (session key, capability, source, format, caps) or under
 * it before any write (the plan rebuilt, the snapshot written); per-setting refusals are rows of the plan.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class applier {
    /** @var string The core lock type that serialises imports on the whole site. */
    public const LOCK = 'theme_dimensions_settingstransfer';

    /** @var int Seconds a second import waits for the first before it is refused. */
    public const LOCK_TIMEOUT = 10;

    /** @var string The capability of every page of Boost Union's settings category, and of this one. */
    public const CAPABILITY = 'theme/boost_union:configure';

    /**
     * Refuse a user who may not open the page.
     *
     * @return void
     * @throws \required_capability_exception Without the capability in the system context.
     */
    public static function require_access(): void {
        require_capability(self::CAPABILITY, \context_system::instance());
    }

    /**
     * Refuse a snapshot the user may not download, whatever door reads it.
     *
     * A snapshot keeps the real keys and every row of the tables it touched, so the preview and the apply of one show
     * and bind what its download would hand over: they ask the download's rule, here, and not the entry script.
     *
     * @param source $source The file.
     * @return void
     * @throws refused When the snapshot does not exist, or holds what the user could not have exported.
     */
    private static function require_readable(source $source): void {
        if ($source->kind() === source::SNAPSHOT) {
            snapshots::require_download($source->file());
        }
    }

    /**
     * What an import of a file would change, for the preview. Writes nothing.
     *
     * @param source $source The file.
     * @return plan The plan.
     * @throws refused When the source is not the user's, the snapshot may not be downloaded by them or the file is refused
     *         whole.
     */
    public static function preview(source $source): plan {
        self::require_access();
        self::require_readable($source);
        $package = package::open($source);
        try {
            return plan::build($package->parsed(), catalogue::for_user(), $package, $source->kind() === source::SNAPSHOT);
        } finally {
            $package->close();
        }
    }

    /**
     * Apply the ticked rows of a file's plan, after keeping what they replace in a snapshot.
     *
     * Only the intersection of the ticked keys and the plan's selectable rows is written: the ticks select, they never
     * add a key or a value, and the value written is the file's, read again here. Applying twice applies what still
     * differs.
     *
     * @param source $source The file, read again here.
     * @param array $keys The ticked 'component/name' keys.
     * @return result What was applied, what was not and why.
     * @throws \moodle_exception Without the session key.
     * @throws \required_capability_exception Without the capability.
     * @throws refused When the source is not the user's, the snapshot may not be downloaded by them, the file is refused
     *         whole, another import holds the lock, or the snapshot cannot be written.
     */
    public static function apply(source $source, array $keys): result {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        require_sesskey();
        self::require_access();
        self::require_readable($source);
        $ticked = array_fill_keys(array_map('strval', array_filter($keys, 'is_scalar')), true);
        $package = package::open($source);
        try {
            $lock = \core\lock\lock_config::get_lock_factory(self::LOCK)->get_lock('import', self::LOCK_TIMEOUT);
            if (!$lock) {
                throw new refused('settingstransfer_err_locked');
            }
            try {
                return self::apply_locked($source, $package, $ticked);
            } finally {
                $lock->release();
            }
        } finally {
            $package->close();
        }
    }

    /**
     * The import under the lock: the plan rebuilt from the live tree and the stored values, the snapshot, the writes.
     *
     * A file setting is written as its settings page writes it: its files are put in a new draft area of the user,
     * each read from the package and checked against the manifest once more, and the setting's write_setting() is
     * handed that draft's item id. The records are written after the settings, by records::write(), so a flavour or a
     * menu reads the settings the same import brought.
     *
     * A file carrying snippet records first runs Boost Union's own catalogue sync, snippets::add_builtin_snippets(), as
     * its install and upgrade do, so every built-in snippet on disk has the row a record names. It writes nothing the
     * file decides, and runs before the plan is rebuilt and before the snapshot.
     *
     * The snapshot holds every row of each table a selected record touches, with its files, and is checked to read
     * back as an import (the caps of format::parse() and of an export) before anything is written: a snapshot that
     * could not be restored refuses the import.
     *
     * @param source $source The file.
     * @param package $package The file, opened.
     * @param array $ticked The ticked keys, as keys.
     * @return result The outcome.
     * @throws refused When the snapshot cannot be written.
     */
    private static function apply_locked(source $source, package $package, array $ticked): result {
        if (array_key_exists(records\snippets::name(), $package->parsed()['records'])) {
            \theme_boost_union\snippets\snippets::add_builtin_snippets();
        }
        $catalogue = catalogue::for_user();
        $plan = plan::build($package->parsed(), $catalogue, $package, $source->kind() === source::SNAPSHOT);
        $result = new result();

        $write = [];
        foreach ($ticked as $key => $unused) {
            $row = $plan->row((string) $key);
            if ($row === null) {
                $reason = get_string('settingstransfer_reason_notinfile', 'theme_dimensions');
                $result->add((string) $key, '', '', result::NOTAPPLIED, $reason);
            } else if (!plan::selectable($row)) {
                $result->add($row['key'], $row['title'], $row['group'], result::NOTAPPLIED, self::status_reason($row));
            } else {
                $write[$row['key']] = $row;
            }
        }
        if (!$write) {
            return $result;
        }

        $snapshot = [];
        $snapshotfiles = [];
        $pack = [];
        $tables = [];
        foreach ($write as $key => $row) {
            if ($row['record']) {
                $tables[$row['table']] = $row['table'];
                continue;
            }
            if (!$row['files']) {
                $snapshot[$row['component']][$row['name']] = $row['current'];
                continue;
            }
            $stored = filesetting::files($catalogue->entry($key)['setting']);
            $snapshotfiles[$key] = filesetting::describe($key, $stored);
            foreach ($snapshotfiles[$key] as $n => $described) {
                $pack[$described['path']] = $stored[$n];
            }
        }
        $time = time();
        try {
            $kept = records::snapshot(array_values($tables));
            $pack += $kept['files'];
            $content = format::encode(format::document($snapshot, $snapshotfiles, $kept['records']));
            format::parse($content, true);
            exporter::check_caps($pack);
            $file = snapshots::store($content, $time, $pack);
        } catch (\Throwable $e) {
            throw new refused('settingstransfer_err_snapshot');
        }
        $result->snapshot = (int) $file->get_itemid();

        $recordrows = array_filter($write, fn(array $row) => $row['record']);
        $write = array_diff_key($write, $recordrows);
        $data = [];
        $drafts = [];
        try {
            foreach ($write as $key => $row) {
                $setting = $catalogue->entry($key)['setting'];
                if (!$row['files']) {
                    $data[$setting->get_full_name()] = catalogue::form_value($setting, (string) $row['new']);
                    continue;
                }
                $draftid = filesetting::draft($row['entries'], $package);
                if ($draftid === null) {
                    $reason = get_string('settingstransfer_reason_entrymismatch', 'theme_dimensions');
                    $result->add($key, $row['title'], $row['group'], result::NOTAPPLIED, $reason);
                    unset($write[$key]);
                    continue;
                }
                $drafts[] = $draftid;
                $data[$setting->get_full_name()] = $draftid;
            }
            $root = admin_get_root();
            $found = admin_find_write_settings($root, $data);

            foreach ($write as $key => $row) {
                $setting = $catalogue->entry($key)['setting'];
                $fullname = $setting->get_full_name();
                if (!isset($found[$fullname])) {
                    $reason = self::status_reason(['status' => plan::NOTALLOWED]);
                    $result->add($key, $row['title'], $row['group'], result::NOTAPPLIED, $reason);
                    continue;
                }
                $setting = $found[$fullname];
                try {
                    // Core's own reader of a stored value it cannot parse (a duration that is not a number, written by
                    // admin/cli/cfg.php) throws; the value is being replaced, so it only stops being the callback's original.
                    $original = $setting->get_setting();
                } catch (\TypeError | \ValueError $e) {
                    $original = null;
                }
                $error = $setting->write_setting($data[$fullname]);
                $setting->post_write_settings($original);
                if ($error !== '') {
                    $result->add($key, $row['title'], $row['group'], result::NOTAPPLIED, (string) $error);
                } else if (!self::reads_back($setting, $row)) {
                    $reason = get_string('settingstransfer_reason_readback', 'theme_dimensions');
                    $result->add($key, $row['title'], $row['group'], result::NOTAPPLIED, $reason);
                } else {
                    $result->add($key, $row['title'], $row['group'], result::APPLIED);
                }
            }
        } finally {
            foreach ($drafts as $draftid) {
                filesetting::forget_draft($draftid);
            }
        }

        records::write($recordrows, $package, $result);

        settings_imported::create([
            'context' => \context_system::instance(),
            'objectid' => (int) $file->get_id(),
            'other' => [
                'applied' => $result->applied,
                'notapplied' => count($result->rows) - $result->applied,
                'source' => $source->kind(),
            ],
        ])->trigger();

        theme_reset_all_caches();
        admin_get_root(true);
        return $result;
    }

    /**
     * Whether a setting now holds what its row wrote: the value, or for a file setting the files.
     *
     * @param \core_admin\setting $setting The setting, as written.
     * @param array $row The plan's row.
     * @return bool
     */
    private static function reads_back(\core_admin\setting $setting, array $row): bool {
        if (!$row['files']) {
            return catalogue::stored($setting) === $row['new'];
        }
        $now = filesetting::describe($row['key'], filesetting::files($setting));
        return filesetting::signature($now) === filesetting::signature($row['entries']);
    }

    /**
     * The sentence of a row that is not written, by its status.
     *
     * @param array $row The plan's row (status, and reason for an invalid one).
     * @return string The reason.
     */
    private static function status_reason(array $row): string {
        return match ($row['status']) {
            plan::UNCHANGED => get_string('settingstransfer_status_unchanged', 'theme_dimensions'),
            plan::UNKNOWN => get_string('settingstransfer_status_unknown', 'theme_dimensions'),
            plan::NOTALLOWED => get_string('settingstransfer_status_notallowed', 'theme_dimensions'),
            plan::INVALID => $row['reason'] ?: get_string('settingstransfer_status_invalid', 'theme_dimensions'),
            plan::UNMAPPABLE => $row['reason'] ?: get_string('settingstransfer_status_unmappable', 'theme_dimensions'),
            default => get_string('settingstransfer_reason_notinfile', 'theme_dimensions'),
        };
    }
}
