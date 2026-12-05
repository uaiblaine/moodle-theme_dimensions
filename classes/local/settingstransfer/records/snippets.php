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
 * Theme Dimensions - Boost Union's SCSS snippets in a transfer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer\records;

use theme_dimensions\local\settingstransfer\package;

/**
 * Boost Union's snippets, matched by source and name: whether each is enabled, and their order.
 *
 * A snippet row is Boost Union's catalogue of a snippet file (a built-in one on disk, or one of the uploaded snippets
 * setting), so a transfer never creates or deletes one: a record names a row this site holds, or is not mappable. The
 * applier runs snippets::add_builtin_snippets() under the lock before the plan is rebuilt, as Boost Union's install and
 * upgrade do, so every built-in snippet on disk has its row. An uploaded snippet's row exists once the uploaded snippets
 * setting holds its file: an import that brings that file and enables the snippet needs a second import (the preview
 * says the row is not mappable the first time).
 *
 * `enabled` is set as `snippets/overview.php`'s enable and disable actions set it. Positions are ranks, one to the last
 * in Boost Union's order (`sortorder`, then id). The order is the file's among the snippets the file names: they take,
 * in the file's `sortorder`, the ranks they hold now, so the snippets the file does not name keep theirs. A snippet
 * written lands on the rank the preview showed, whichever rows were ticked; the others close up around it in their
 * order ({@see finish()}), so no two share one and the read back finds what the preview promised.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class snippets extends table {
    /** @var array|null The target position of each matched snippet id, computed once per plan from the whole file. */
    private ?array $positions = null;

    /** @var array|null The rows of this site, read once per plan. */
    private ?array $rows = null;

    /** @var array|null The rank of every snippet id, one to the last by (sortorder, id), read once per plan. */
    private ?array $ranks = null;

    /**
     * The table's name.
     *
     * @return string The name.
     */
    public static function name(): string {
        return 'theme_boost_union_snippets';
    }

    /**
     * The component whose export carries the table.
     *
     * @return string The component.
     */
    public function component(): string {
        return 'theme_boost_union';
    }

    /**
     * The table as the preview names it.
     *
     * @return string The name.
     */
    public function title(): string {
        return get_string('snippetssnippets', 'theme_boost_union');
    }

    /**
     * The allowlist.
     *
     * @return array field => [type, length].
     */
    protected function fields(): array {
        return [
            'source' => [self::CHAR, 255],
            'name' => [self::CHAR, 255],
            'enabled' => [self::INT],
            'sortorder' => [self::INT],
        ];
    }

    /**
     * Every snippet, by source and name, read once per instance (one instance per plan, another for the read back).
     *
     * @return array key => row.
     */
    public function site(): array {
        global $DB;

        if ($this->rows === null) {
            $this->rows = [];
            foreach ($DB->get_records(self::name(), null, 'sortorder ASC, id ASC') as $row) {
                $this->rows[self::key_of((string) $row->source, (string) $row->name)] ??= $row;
            }
        }
        return $this->rows;
    }

    /**
     * The rank of every snippet: one to the last in Boost Union's order, every row of the table counted.
     *
     * @return array id => rank.
     */
    private function ranks(): array {
        global $DB;

        if ($this->ranks === null) {
            $this->ranks = [];
            foreach ($DB->get_fieldset_select(self::name(), 'id', '1 = 1', [], 'sortorder ASC, id ASC') as $id) {
                $this->ranks[(int) $id] = count($this->ranks) + 1;
            }
        }
        return $this->ranks;
    }

    /**
     * The key of a source and a name.
     *
     * @param string $source The source.
     * @param string $name The name.
     * @return string The key.
     */
    private static function key_of(string $source, string $name): string {
        return json_encode([$source, $name]);
    }

    /**
     * A snippet in the file's shape.
     *
     * @param \stdClass $row The row.
     * @return array The record.
     */
    public function export(\stdClass $row): array {
        return [
            'source' => (string) $row->source,
            'name' => (string) $row->name,
            'enabled' => (int) $row->enabled,
            'sortorder' => (int) $row->sortorder,
        ];
    }

    /**
     * The key: source and name, of a row this site holds.
     *
     * @param array $record The cleaned record.
     * @return array key, unmappable.
     */
    public function key(array $record): array {
        $key = self::key_of((string) ($record['source'] ?? ''), (string) ($record['name'] ?? ''));
        if (!isset($this->site()[$key])) {
            return ['key' => null, 'unmappable' => get_string('settingstransfer_reason_nosnippet', 'theme_dimensions')];
        }
        return ['key' => $key, 'unmappable' => ''];
    }

    /**
     * The label: the name.
     *
     * @param array $record The record.
     * @return string The label.
     */
    public function label(array $record): string {
        return (string) ($record['name'] ?? '');
    }

    /**
     * Set the file's snippets in order: the target position of each snippet the file names and this site holds.
     *
     * Called by the plan with every cleaned record of the table before resolve(), so a row's position depends on the
     * whole file and not on which rows the reader ticks.
     *
     * @param array $records The cleaned records.
     * @return void
     */
    public function order(array $records): void {
        $site = $this->site();
        $named = [];
        foreach ($records as $n => $record) {
            $key = self::key_of((string) ($record['source'] ?? ''), (string) ($record['name'] ?? ''));
            if (isset($site[$key]) && isset($record['sortorder']) && !isset($named[(int) $site[$key]->id])) {
                $named[(int) $site[$key]->id] = [(int) $record['sortorder'], $n];
            }
        }
        $ranks = $this->ranks();
        $slots = [];
        foreach (array_keys($named) as $id) {
            $slots[] = $ranks[$id];
        }
        sort($slots);
        uasort($named, fn($a, $b) => $a <=> $b);
        $this->positions = array_combine(array_keys($named), $slots) ?: [];
    }

    /**
     * The stored shape: enabled from the file, the rank the order gives, else the snippet's own rank.
     *
     * @param array $record The cleaned record.
     * @param \stdClass|null $site The matched row.
     * @return array data, notes, invalid.
     */
    public function resolve(array $record, ?\stdClass $site): array {
        $data = $site ? $this->stored($site) : ['enabled' => 0, 'sortorder' => null];
        if (array_key_exists('enabled', $record)) {
            $data['enabled'] = empty($record['enabled']) ? 0 : 1;
        }
        if ($site) {
            $data['sortorder'] = $this->positions[(int) $site->id] ?? $this->ranks()[(int) $site->id];
        }
        return ['data' => $data, 'notes' => [], 'invalid' => ''];
    }

    /**
     * The stored shape of a snippet.
     *
     * @param \stdClass $row The row.
     * @return array The stored shape.
     */
    public function stored(\stdClass $row): array {
        return ['enabled' => (int) $row->enabled, 'sortorder' => (int) $row->sortorder];
    }

    /**
     * Set a snippet's enabled flag and position, as the overview page's actions set them.
     *
     * @param array $row The plan's row.
     * @param package $package The file (no entries for snippets).
     * @return void
     */
    public function write(array $row, package $package): void {
        global $DB;

        $record = $DB->get_record(self::name(), ['id' => $row['site']->id], '*', MUST_EXIST);
        $record->enabled = (int) $row['data']['enabled'];
        $record->sortorder = (int) $row['data']['sortorder'];
        $DB->update_record(self::name(), $record);
        $this->rows = null;
        $this->ranks = null;
    }

    /**
     * Number the snippets one to the last: each snippet written on the rank its row carries, the others on the ranks
     * left, in Boost Union's order (`sortorder`, then id), as its cleanup_snippets() numbers them.
     *
     * The ranks were computed from the whole file and written for the rows ticked only, so a row left out of a swap
     * still holds the rank a ticked one took. The ticked row keeps it, because the preview showed it there and the read
     * back compares it; the row left out moves to the rank freed, its order among the others kept. A rank outside the
     * table or taken twice is not held (never the case for ranks this class computed). Runs once, after the last row,
     * in one transaction.
     *
     * @param array $rows The plan's rows written.
     * @return void
     */
    public function finish(array $rows): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $current = $DB->get_records(self::name(), null, 'sortorder ASC, id ASC', 'id, sortorder');
        $count = count($current);
        $held = [];
        foreach ($rows as $row) {
            $id = (int) $row['site']->id;
            $rank = (int) ($row['data']['sortorder'] ?? 0);
            if (isset($current[$id]) && $rank >= 1 && $rank <= $count && !isset($held[$rank]) && !in_array($id, $held, true)) {
                $held[$rank] = $id;
            }
        }
        $others = array_values(array_diff(array_map('intval', array_keys($current)), $held));
        for ($rank = 1; $rank <= $count; $rank++) {
            $id = $held[$rank] ?? array_shift($others);
            if ((int) $current[$id]->sortorder !== $rank) {
                $DB->set_field(self::name(), 'sortorder', $rank, ['id' => $id]);
            }
        }
        $transaction->allow_commit();
        $this->rows = null;
        $this->ranks = null;
    }

    /**
     * Snippets are code: enabling one compiles its SCSS into every page, so the preview marks the table as code.
     *
     * @return bool
     */
    public function code(): bool {
        return true;
    }

    /**
     * Snippets are Boost Union's catalogue of files: a restore never deletes one.
     *
     * @return bool
     */
    public function removable(): bool {
        return false;
    }

    /**
     * Never called: snippets are not removable.
     *
     * @param \stdClass $row The row.
     * @return void
     */
    public function remove(\stdClass $row): void {
    }
}
