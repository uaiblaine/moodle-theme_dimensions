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
 * Theme Dimensions - Boost Union's flavours in a transfer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer\records;

use theme_dimensions\local\settingstransfer\filesetting;
use theme_dimensions\local\settingstransfer\package;

/**
 * Boost Union's flavours, matched by title (the first by `sort`), written as `flavours/edit.php` writes them.
 *
 * Boost Union has no API for a flavour: its page inserts or updates the row inline. write() mirrors the page's create
 * and edit branches (theme/boost_union/flavours/edit.php, the `create` and `edit` cases): the row with its cohort and
 * category lists JSON-encoded as strings, a new row at the next `sort`, the `flavours_look_*` areas saved from a
 * draft with the page's options, the file names read back with \theme_boost_union\flavours\flavours::get_filename(), then
 * theme_reset_all_caches() and the flavours cache purge by event. remove() mirrors its `delete` case. Keep in step with
 * that page on every Boost Union update: a column or an area the page gains and this class lacks is lost by a transfer
 * with no word (the dark mode logos and colours of Boost Union 2026100517 were added that way, and the dark mode
 * background image of 2026100518, whose column an older Boost Union lacks: {@see self::present()}).
 *
 * Left out: `id`, `sort` (a created row takes the next position) and the `look_*` file names, which the write
 * derives from the files. A cohort list or category list that loses every key applies to nothing (Boost Union reads an
 * empty list as no match), which is closed already; the preview says which keys were lost.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class flavours extends table {
    /** @var array The file areas, by the column that holds the file name. Ask {@see self::present()} for this site's. */
    public const AREAS = [
        'flavours_look_logo' => 'look_logo',
        'flavours_look_logodarkmode' => 'look_logodarkmode',
        'flavours_look_logocompact' => 'look_logocompact',
        'flavours_look_logocompactdarkmode' => 'look_logocompactdarkmode',
        'flavours_look_favicon' => 'look_favicon',
        'flavours_look_backgroundimage' => 'look_backgroundimage',
        'flavours_look_backgroundimagedarkmode' => 'look_backgroundimagedarkmode',
    ];

    /** @var array The colour columns, all char(32). */
    private const COLOURS = [
        'look_brandcolor', 'look_brandedgraytones', 'look_linkcolor', 'look_buttonbrandcolor',
        'look_bootstrapcolorsuccess', 'look_bootstrapcolorinfo', 'look_bootstrapcolorwarning', 'look_bootstrapcolordanger',
        'look_aicoladministration', 'look_aicolassessment', 'look_aicolcollaboration', 'look_aicolcommunication',
        'look_aicolcontent', 'look_aicolinteractivecontent', 'look_aicolinterface', 'look_navbarcolor', 'look_navbartint',
        'look_brandcolordarkmode', 'look_linkcolordarkmode', 'look_buttonbrandcolordarkmode',
        'look_bootstrapcolorsuccessdarkmode', 'look_bootstrapcolorinfodarkmode', 'look_bootstrapcolorwarningdarkmode',
        'look_bootstrapcolordangerdarkmode',
        'look_aicoladministrationdarkmode', 'look_aicolassessmentdarkmode', 'look_aicolcollaborationdarkmode',
        'look_aicolcommunicationdarkmode', 'look_aicolcontentdarkmode', 'look_aicolinteractivecontentdarkmode',
        'look_aicolinterfacedarkmode',
    ];

    /** @var bool Whether a flavour was created by this import, for the purge event. */
    private bool $created = false;

    /**
     * The table's name.
     *
     * @return string The name.
     */
    public static function name(): string {
        return 'theme_boost_union_flavours';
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
        return get_string('flavoursflavours', 'theme_boost_union');
    }

    /**
     * The allowlist.
     *
     * @return array field => [type, length].
     */
    protected function fields(): array {
        $fields = [
            'title' => [self::CHAR, 255],
            'description' => [self::TEXT],
            'description_format' => [self::INT],
            'applytocohorts' => [self::INT],
            'applytocohorts_ids' => [self::COHORTS],
            'applytocategories' => [self::INT],
            'applytocategories_ids' => [self::CATEGORIES],
            'applytocategories_subcats' => [self::INT],
            'look_backgroundimagepos' => [self::CHAR, 32],
            'look_rawscss' => [self::TEXT],
            'look_rawscsspre' => [self::TEXT],
            'content_footnote' => [self::TEXT],
            'content_footnote_format' => [self::INT],
            'content_footerpopoverstart' => [self::TEXT],
            'content_footerpopoverstart_format' => [self::INT],
            'content_footerpopoverend' => [self::TEXT],
            'content_footerpopoverend_format' => [self::INT],
        ];
        foreach (self::COLOURS as $colour) {
            $fields[$colour] = [self::CHAR, 32];
        }
        return $fields;
    }

    /**
     * The vocabularies of the flavour form: its selects' option lists and its colour picker's rule.
     *
     * Boost Union's lib.php concatenates the colours and the background position into SCSS, so a value its form would
     * refuse must never reach the row. The option lists are read from Boost Union's constants, the colour rule is its
     * own `colorpicker_rule` (plus a refusal of control characters, which the rule's `$` would let through).
     *
     * @return array field => values offered, or a closure.
     */
    protected function vocabulary(): array {
        global $CFG;

        require_once($CFG->dirroot . '/theme/boost_union/lib.php');
        require_once($CFG->libdir . '/formslib.php');
        $rule = new \theme_boost_union\formelement\colorpicker_rule();
        $colour = static fn($value): bool => is_string($value) && ($value === '' || (
            !preg_match('/[\x00-\x1f\x7f]/', $value) && $rule->validate($value) !== false
        ));
        $nochange = THEME_BOOST_UNION_SETTING_SELECT_NOCHANGE;
        $vocabulary = [
            'look_backgroundimagepos' => [
                $nochange,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_CENTER_CENTER,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_CENTER_TOP,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_CENTER_BOTTOM,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_LEFT_TOP,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_LEFT_CENTER,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_LEFT_BOTTOM,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_RIGHT_TOP,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_RIGHT_CENTER,
                THEME_BOOST_UNION_SETTING_IMAGEPOSITION_RIGHT_BOTTOM,
            ],
            'look_brandedgraytones' => [
                $nochange,
                THEME_BOOST_UNION_SETTING_SELECT_YES,
                THEME_BOOST_UNION_SETTING_SELECT_NO,
            ],
            'look_navbarcolor' => [
                $nochange,
                THEME_BOOST_UNION_SETTING_NAVBARCOLOR_LIGHT,
                THEME_BOOST_UNION_SETTING_NAVBARCOLOR_DARK,
                THEME_BOOST_UNION_SETTING_NAVBARCOLOR_COLOREDLIGHT,
                THEME_BOOST_UNION_SETTING_NAVBARCOLOR_COLOREDDARK,
            ],
            'applytocohorts' => [0, 1],
            'applytocategories' => [0, 1],
            'applytocategories_subcats' => [0, 1],
        ];
        $formats = [
            'description_format',
            'content_footnote_format',
            'content_footerpopoverstart_format',
            'content_footerpopoverend_format',
        ];
        foreach ($formats as $field) {
            $vocabulary[$field] = [FORMAT_MOODLE, FORMAT_HTML, FORMAT_PLAIN, FORMAT_MARKDOWN];
        }
        foreach (self::COLOURS as $field) {
            $vocabulary[$field] ??= $colour;
        }
        return $vocabulary;
    }

    /**
     * A flavour carries SCSS and footnote HTML that reach every page it applies to.
     *
     * @return bool
     */
    public function code(): bool {
        return true;
    }

    /**
     * The areas this site's Boost Union has: those whose column is in its table.
     *
     * An area it lacks is neither exported nor taken from a file, whose picture would be stored where nothing reads or
     * deletes it.
     *
     * @return array area => column.
     */
    public static function present(): array {
        global $DB;

        return array_intersect(self::AREAS, array_keys($DB->get_columns(self::name())));
    }

    /**
     * The areas, with the options of the flavour form's file managers.
     *
     * @return array area => options.
     */
    public function areas(): array {
        $areas = [];
        foreach (array_keys(self::present()) as $area) {
            $types = $area === 'flavours_look_favicon' ? ['image'] : ['web_image'];
            $areas[$area] = ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => 0, 'accepted_types' => $types];
        }
        return $areas;
    }

    /**
     * Every flavour, by title; the first by sort wins.
     *
     * @return array title => row.
     */
    public function site(): array {
        return array_map(static fn(array $rows): \stdClass => $rows[0], $this->rows());
    }

    /**
     * Every flavour, by title: Boost Union lets two share one.
     *
     * @return array title => rows.
     */
    public function rows(): array {
        global $DB;

        $rows = [];
        foreach ($DB->get_records(self::name(), null, 'sort ASC, id ASC') as $row) {
            $rows[(string) $row->title][] = $row;
        }
        return $rows;
    }

    /**
     * A flavour in the file's shape.
     *
     * @param \stdClass $row The row.
     * @return array The record.
     */
    public function export(\stdClass $row): array {
        $record = [];
        foreach ($this->fields() as $field => $spec) {
            $value = $row->$field ?? null;
            $record[$field] = match ($spec[0]) {
                self::COHORTS => $this->keys($value, 'cohort'),
                self::CATEGORIES => $this->keys($value, 'category'),
                self::INT => $value === null ? null : (int) $value,
                default => $value,
            };
        }
        return $record;
    }

    /**
     * The files of a flavour's areas.
     *
     * @param \stdClass $row The row.
     * @return array area => stored files.
     */
    public function files(\stdClass $row): array {
        $fs = get_file_storage();
        $files = [];
        foreach (array_keys(self::present()) as $area) {
            $stored = $fs->get_area_files(
                \context_system::instance()->id,
                'theme_boost_union',
                $area,
                (int) $row->id,
                'sortorder, filepath, filename',
                false
            );
            $files[$area] = array_values($stored);
        }
        return $files;
    }

    /**
     * An area as the flavour form labels its field.
     *
     * @param string $area The area.
     * @return string The label.
     * @throws \coding_exception For an area flavours do not carry.
     */
    public function area_title(string $area): string {
        return match ($area) {
            'flavours_look_logo' => get_string('logo', 'admin'),
            'flavours_look_logodarkmode' => \theme_boost_union\util\settings::get_setting_darkmode_title('logosetting'),
            'flavours_look_logocompact' => get_string('logocompact', 'admin'),
            'flavours_look_logocompactdarkmode' =>
                \theme_boost_union\util\settings::get_setting_darkmode_title('logocompactsetting'),
            'flavours_look_favicon' => get_string('faviconsetting', 'theme_boost_union'),
            'flavours_look_backgroundimage' => get_string('backgroundimagesetting', 'theme_boost_union'),
            'flavours_look_backgroundimagedarkmode' =>
                \theme_boost_union\util\settings::get_setting_darkmode_title('backgroundimagesetting'),
            default => throw new \coding_exception('No file area ' . $area . ' in ' . self::name()),
        };
    }

    /**
     * The flavour's edit page.
     *
     * @param \stdClass $row The flavour.
     * @return \core\url The address.
     */
    public function edit_url(\stdClass $row): ?\core\url {
        return new \core\url('/theme/boost_union/flavours/edit.php', ['action' => 'edit', 'id' => (int) $row->id]);
    }

    /**
     * A flavour's file on Boost Union's route: the item id and the theme revision, with the size `0x0` (the original)
     * for the logos and the favicon, as theme_boost_union_pluginfile() reads them.
     *
     * @param \stdClass $row The flavour.
     * @param string $area The area.
     * @param \stored_file $file The file.
     * @return \core\url The address.
     */
    public function file_url(\stdClass $row, string $area, \stored_file $file): ?\core\url {
        $revision = max(0, (int) theme_get_revision());
        $isbackground = in_array($area, ['flavours_look_backgroundimage', 'flavours_look_backgroundimagedarkmode'], true);
        $path = $isbackground ? '/' . $revision . '/' : '/0x0/' . $revision . '/';
        return \core\url::make_pluginfile_url(
            (int) $file->get_contextid(),
            'theme_boost_union',
            $area,
            (int) $row->id,
            $path,
            $file->get_filename()
        );
    }

    /**
     * The key: the title.
     *
     * @param array $record The cleaned record.
     * @return array key, unmappable.
     */
    public function key(array $record): array {
        $title = $record['title'] ?? null;
        if (!is_string($title) || trim($title) === '') {
            return ['key' => null, 'unmappable' => get_string('settingstransfer_reason_nokey', 'theme_dimensions')];
        }
        return ['key' => $title, 'unmappable' => ''];
    }

    /**
     * The title a record names, a blank one included, which key() refuses.
     *
     * @param array $raw The record as the file holds it.
     * @return string|null The key.
     */
    public function names(array $raw): ?string {
        $title = $raw['title'] ?? '';
        return is_string($title) ? $title : null;
    }

    /**
     * The label: the title.
     *
     * @param array $record The record.
     * @return string The label.
     */
    public function label(array $record): string {
        return (string) ($record['title'] ?? '');
    }

    /**
     * The stored shape of a record: its fields, the cohort and category lists mapped to this site's ids.
     *
     * A field the file does not carry stays as the matched row holds it, and is null on a new row, as the flavour
     * form would leave it.
     *
     * @param array $record The cleaned record.
     * @param \stdClass|null $site The matched row.
     * @return array data, notes, invalid.
     */
    public function resolve(array $record, ?\stdClass $site): array {
        $notes = [];
        $data = $site ? $this->stored($site) : array_fill_keys(array_keys($this->fields()), null);
        foreach ($this->fields() as $field => $spec) {
            if (!array_key_exists($field, $record)) {
                continue;
            }
            $data[$field] = match ($spec[0]) {
                self::COHORTS => $this->mapped($record[$field], 'cohort', $field, $notes),
                self::CATEGORIES => $this->mapped($record[$field], 'category', $field, $notes),
                default => $record[$field],
            };
        }
        foreach (['applytocohorts_ids' => 'applytocohorts', 'applytocategories_ids' => 'applytocategories'] as $list => $flag) {
            if (!empty($data[$flag]) && !empty($record[$list]) && $data[$list] === []) {
                $notes[] = get_string('settingstransfer_note_appliestonothing', 'theme_dimensions', $list);
            }
        }
        return ['data' => $data, 'notes' => $notes, 'invalid' => ''];
    }

    /**
     * The stored shape of a flavour.
     *
     * @param \stdClass $row The row.
     * @return array The stored shape.
     */
    public function stored(\stdClass $row): array {
        $data = [];
        foreach ($this->fields() as $field => $spec) {
            $value = $row->$field ?? null;
            $data[$field] = in_array($spec[0], [self::COHORTS, self::CATEGORIES], true) ? self::ids($value) : $value;
            if ($spec[0] === self::INT && $value !== null) {
                $data[$field] = (int) $value;
            }
        }
        return $data;
    }

    /**
     * Write a flavour as the flavour page's create or edit branch does.
     *
     * @param array $row The plan's row.
     * @param package $package The file.
     * @return void
     * @throws \moodle_exception When an entry no longer reads as its manifest says, before anything is written.
     */
    public function write(array $row, package $package): void {
        global $CFG, $DB;

        require_once($CFG->libdir . '/filelib.php');
        $record = (object) $row['data'];
        foreach (['applytocohorts_ids', 'applytocategories_ids'] as $list) {
            $record->$list = $record->$list === null ? null : json_encode(array_values($record->$list));
        }
        $site = $row['site'];
        $context = \context_system::instance();
        // Every draft is built before the row is touched: an entry that no longer reads as its manifest says leaves
        // nothing written, whether or not the caller's transaction would have undone it.
        $drafts = [];
        try {
            foreach ($row['files'] as $area => $entries) {
                $draftid = filesetting::draft($entries, $package);
                if ($draftid === null) {
                    throw new \moodle_exception('settingstransfer_reason_entrymismatch', 'theme_dimensions');
                }
                $drafts[$area] = $draftid;
            }
            if ($site) {
                $record->id = (int) $site->id;
                $DB->update_record(self::name(), $record);
                $id = (int) $site->id;
            } else {
                // As the create branch: the next sort position, the file name columns left for the read back.
                $count = $DB->count_records(self::name());
                $record->sort = $count ? $count + 1 : 1;
                foreach (self::present() as $column) {
                    $record->$column = null;
                }
                $id = (int) $DB->insert_record(self::name(), $record);
                $this->created = true;
            }
            foreach ($drafts as $area => $draftid) {
                file_save_draft_area_files($draftid, $context->id, 'theme_boost_union', $area, $id, [
                    'subdirs' => 0,
                    'maxfiles' => 1,
                ]);
            }
        } finally {
            foreach ($drafts as $draftid) {
                filesetting::forget_draft($draftid);
            }
        }
        $names = $DB->get_record(self::name(), ['id' => $id], '*', MUST_EXIST);
        foreach (self::present() as $area => $column) {
            $names->$column = \theme_boost_union\flavours\flavours::get_filename(substr($area, strlen('flavours_')), $id);
        }
        $DB->update_record(self::name(), $names);
    }

    /**
     * Delete a flavour as the flavour page's delete branch does.
     *
     * @param \stdClass $row The row.
     * @return void
     */
    public function remove(\stdClass $row): void {
        global $CFG, $DB;

        $DB->delete_records(self::name(), ['id' => $row->id]);
        $fs = get_file_storage();
        foreach (array_keys(self::AREAS) as $area) {
            $fs->delete_area_files(\context_system::instance()->id, 'theme_boost_union', $area, (int) $row->id);
        }
        fulldelete($CFG->tempdir . '/theme/boost_union/');
        \core_cache\helper::purge_by_event('theme_boost_union_flavours_deleted');
    }

    /**
     * Purge the flavours cache by Boost Union's events, as its page does after a write.
     *
     * The theme caches are reset once by the applier after every write of the import.
     *
     * @param array $rows The rows written.
     * @return void
     */
    public function finish(array $rows): void {
        if ($this->created) {
            \core_cache\helper::purge_by_event('theme_boost_union_flavours_created');
        }
        \core_cache\helper::purge_by_event('theme_boost_union_flavours_edited');
    }
}
