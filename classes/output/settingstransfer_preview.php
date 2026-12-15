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
 * Theme Dimensions - The preview of a settings import
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use theme_dimensions\local\settingstransfer\plan;
use theme_dimensions\local\settingstransfer\source;

/**
 * One row per setting and per record of the file, grouped by component and page or table, with a tick box on each row
 * that would change, create or remove something.
 *
 * Every value of the file reaches the template in its plain spelling and is printed through a double stash, so
 * nothing of the file is ever markup on the page; a long value is shown in a collapsed `<pre>`.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settingstransfer_preview implements renderable, templatable {
    /** @var int A value longer than this, or holding a line break, is shown collapsed. */
    private const SHORT = 60;

    /** @var plan The plan. */
    private plan $plan;

    /** @var source The file the plan is of. */
    private source $source;

    /**
     * Build the preview.
     *
     * @param plan $plan The plan.
     * @param source $source The file the plan is of, named again by the apply form.
     */
    public function __construct(plan $plan, source $source) {
        $this->plan = $plan;
        $this->source = $source;
    }

    /**
     * The value cell's context.
     *
     * @param mixed $value A stored or file value.
     * @return array isnull, long, value.
     */
    public static function value($value): array {
        if ($value === null) {
            return ['isnull' => true, 'long' => false, 'value' => ''];
        }
        $text = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        return [
            'isnull' => false,
            'long' => strlen($text) > self::SHORT || strpos($text, "\n") !== false,
            'value' => $text,
        ];
    }

    /**
     * The files of a file setting's row as a page prints them: the name, the size, whether the bytes match the manifest.
     *
     * Never the content: a file of an import is named, sized and checked, not shown.
     *
     * @param array $files The plan's files: filename, size, matches.
     * @param bool $checked Whether the files are the file's, checked against its manifest (the site's are not).
     * @return array name, size, checked, matches.
     */
    private static function files(array $files, bool $checked): array {
        return array_map(fn(array $file) => [
            'name' => $file['filename'],
            'size' => display_size($file['size']),
            'checked' => $checked,
            'matches' => $file['matches'],
        ], $files);
    }

    /**
     * The status label of a row.
     *
     * @param string $status A plan status.
     * @return array label and tone.
     */
    private static function status(string $status): array {
        $tones = [
            plan::CHANGES => 'info',
            plan::UNCHANGED => 'neutral',
            plan::UNKNOWN => 'warning',
            plan::NOTALLOWED => 'warning',
            plan::INVALID => 'danger',
            plan::NEW => 'success',
            plan::UNMAPPABLE => 'warning',
            plan::REMOVES => 'danger',
        ];
        $label = match ($status) {
            plan::CHANGES => get_string('settingstransfer_status_changes', 'theme_dimensions'),
            plan::UNCHANGED => get_string('settingstransfer_status_unchanged', 'theme_dimensions'),
            plan::UNKNOWN => get_string('settingstransfer_status_unknown', 'theme_dimensions'),
            plan::NOTALLOWED => get_string('settingstransfer_status_notallowed', 'theme_dimensions'),
            plan::NEW => get_string('settingstransfer_status_new', 'theme_dimensions'),
            plan::UNMAPPABLE => get_string('settingstransfer_status_unmappable', 'theme_dimensions'),
            plan::REMOVES => get_string('settingstransfer_status_removes', 'theme_dimensions'),
            default => get_string('settingstransfer_status_invalid', 'theme_dimensions'),
        };
        return ['label' => $label, 'tone' => $tones[$status] ?? 'danger'];
    }

    /**
     * A record's value cell: the fields that differ, then its files by area, one line each.
     *
     * @param string|null $fields The fields, as the plan prints them.
     * @param array $files The files: area, filename, size.
     * @return string|null The text, or null when there is nothing to show.
     */
    private static function record_text(?string $fields, array $files): ?string {
        $lines = $fields === null ? [] : [$fields];
        foreach ($files as $file) {
            $lines[] = $file['area'] . ': ' . $file['filename'] . ' (' . display_size($file['size']) . ')';
        }
        return $lines ? implode("\n", $lines) : null;
    }

    /**
     * The template's context.
     *
     * @param renderer_base $output The renderer.
     * @return array The context.
     */
    public function export_for_template(renderer_base $output): array {
        $sections = [];
        $changes = 0;
        $index = 0;
        foreach ($this->plan->rows() as $row) {
            $heading = $row['component'] . ($row['group'] !== '' ? ' - ' . $row['group'] : '');
            if (!isset($sections[$heading])) {
                $sections[$heading] = ['heading' => $heading, 'rows' => []];
            }
            $selectable = plan::selectable($row);
            $changes += $selectable ? 1 : 0;
            if ($row['record']) {
                $row['current'] = self::record_text($row['current'], $row['currentfiles']);
                $row['new'] = self::record_text($row['new'], $row['newfiles']);
                $row['files'] = false;
                $row['currentfiles'] = [];
                $row['newfiles'] = [];
            }
            $notes = array_map(fn(string $note) => ['text' => $note], $row['record'] ? $row['notes'] : []);
            $sections[$heading]['rows'][] = [
                'index' => $index++,
                'key' => $row['key'],
                // The manifest's key as the file wrote it, plain: the template escapes the label once.
                'applylabel' => get_string('settingstransfer_apply_row', 'theme_dimensions', $row['key']),
                'title' => $row['title'],
                'hastitle' => $row['title'] !== '',
                'current' => self::value($row['current']),
                'new' => self::value($row['new']),
                'choice' => $row['choice'],
                'haschoice' => $row['choice'] !== '',
                'status' => self::status($row['status']),
                'reason' => $row['reason'],
                'hasreason' => $row['reason'] !== '',
                'code' => $row['code'],
                'selectable' => $selectable,
                'files' => $row['files'],
                'currentfiles' => ['items' => self::files($row['currentfiles'], false)],
                'hascurrentfiles' => $row['currentfiles'] !== [],
                'newfiles' => ['items' => self::files($row['newfiles'], true)],
                'hasnewfiles' => $row['newfiles'] !== [],
                'notes' => $notes,
                'hasnotes' => $notes !== [],
            ];
        }

        $warnings = [];
        foreach ($this->plan->warnings() as $component => $versions) {
            $warnings[] = [
                'text' => get_string('settingstransfer_versionwarning', 'theme_dimensions', [
                    'component' => $component,
                    'file' => $versions['file'],
                    'site' => $versions['site'],
                ]),
            ];
        }

        foreach ($this->plan->unknown_tables() as $table) {
            $warnings[] = ['text' => get_string('settingstransfer_unknowntable', 'theme_dimensions', $table)];
        }

        $params = [];
        foreach ($this->source->params() as $name => $value) {
            $params[] = ['name' => $name, 'value' => $value];
        }
        return [
            'actionurl' => (new \core\url('/theme/dimensions/settingstransfer.php'))->out(false),
            'backurl' => (new \core\url('/theme/dimensions/settingstransfer.php'))->out(false),
            'sesskey' => sesskey(),
            'params' => $params,
            'restore' => $this->source->kind() === source::SNAPSHOT,
            'sections' => array_values($sections),
            'hasrows' => $index > 0,
            'changes' => $changes,
            'haschanges' => $changes > 0,
            'warnings' => $warnings,
            'haswarnings' => $warnings !== [],
            'ignored' => array_map(fn(string $name) => ['name' => $name], $this->plan->ignored()),
            'hasignored' => $this->plan->ignored() !== [],
            'ignorednote' => get_string('settingstransfer_ignored', 'theme_dimensions', count($this->plan->ignored())),
        ];
    }
}
