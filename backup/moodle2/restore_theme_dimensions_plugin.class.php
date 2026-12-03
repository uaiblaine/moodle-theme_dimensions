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
 * Theme Dimensions - Course restore plugin
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use theme_dimensions\local\landingfields;

/**
 * Puts the landing page's pictures - the badges and the share picture - back on the rows core restored.
 *
 * The picture rows themselves are restored by core (the handler maps every
 * editable field), but the picture type's own file callback never runs for a
 * field visible to nobody, so the files stay in the archive. The backup side
 * recorded each picture row's old id with its shortname; once the whole course
 * structure is in - the theme's element precedes the custom fields in the
 * XML, so nothing can be mapped while it is being read - the new row of the
 * same field is looked up, the old id mapped onto it, and the files of that
 * mapping pulled from the archive. Files a visible picture field's callback
 * already restored are left alone: core skips a file that exists.
 *
 * A file goes only where core would have put the field's value (mirroring
 * {@see \core_course\customfield\course_handler::restore_instance_data_from_backup()}):
 * on a field the restoring user may edit in the target course, and, when the
 * restore adds into an existing course, not on a row that course held before
 * the restore began. Without the first, a teacher's crafted archive would put
 * a picture on a field the site locked; without the second, an import would
 * add a file beside the one the course already shows.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_theme_dimensions_plugin extends restore_theme_plugin {
    /** @var string The mapping the archived files are restored through. */
    private const MAPPING = 'theme_dimensions_picture';

    /** @var int[] Old data row id keyed by field shortname, collected while the XML is read. */
    private array $oldids = [];

    /** @var bool[] The theme's picture fields the target course held a data row for before the restore, keyed by field id. */
    private array $preexisting = [];

    /**
     * The paths this plugin reads from the course XML.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        $this->preexisting = self::rows_before($this->task);
        return [new restore_path_element('picture', $this->get_pathfor('/pictures/picture'))];
    }

    /**
     * The theme's picture fields the target course holds a data row for now, when the restore adds into it.
     *
     * Read while the step defines its paths, before any element of the archive is processed, so a row
     * core recreates from the archive is never counted. Only the adding targets need the answer: core
     * overwrites a row on every other target, and a deleting target has already emptied the course.
     *
     * @param \restore_task $task The restore task.
     * @return bool[] Field id => true.
     */
    private static function rows_before(\restore_task $task): array {
        global $DB;

        $target = $task->get_target();
        if ($target != backup::TARGET_CURRENT_ADDING && $target != backup::TARGET_EXISTING_ADDING) {
            return [];
        }
        $fieldids = [];
        foreach (landingfields::PICTURE_SHORTNAMES as $shortname) {
            $field = landingfields::get_field($shortname);
            if ($field !== null) {
                $fieldids[] = (int) $field->get('id');
            }
        }
        if (!$fieldids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($fieldids, SQL_PARAMS_NAMED);
        $held = $DB->get_fieldset_select(
            'customfield_data',
            'fieldid',
            "instanceid = :courseid AND fieldid {$insql}",
            $params + ['courseid' => (int) $task->get_courseid()]
        );
        return array_fill_keys(array_map('intval', $held), true);
    }

    /**
     * Remember one picture row of the archived course.
     *
     * @param array $data The element: id and shortname.
     * @return void
     */
    public function process_picture($data) {
        $this->oldids[(string) $data['shortname']] = (int) $data['id'];
    }

    /**
     * Map every remembered row onto the one core recreated and restore its files.
     *
     * @return void
     */
    public function after_restore_course() {
        global $DB;

        $courseid = (int) $this->task->get_courseid();
        $handler = \core_course\customfield\course_handler::create();
        foreach ($this->oldids as $shortname => $oldid) {
            if (!in_array($shortname, landingfields::PICTURE_SHORTNAMES, true)) {
                continue;
            }
            $field = landingfields::get_field($shortname);
            if ($field === null) {
                continue;
            }
            // Core restores the value of an editable field only (get_editable_fields()), and the file is that value.
            if (!$handler->can_edit($field, $courseid)) {
                continue;
            }
            // An adding restore keeps a row the course already held, as core keeps its value.
            if (isset($this->preexisting[(int) $field->get('id')])) {
                continue;
            }
            $newid = $DB->get_field('customfield_data', 'id', ['fieldid' => $field->get('id'), 'instanceid' => $courseid]);
            if (!$newid) {
                continue;
            }
            $this->set_mapping(self::MAPPING, $oldid, (int) $newid, true);
        }
        if ($this->oldids) {
            $this->add_related_files('customfield_picture', 'file', self::MAPPING);
        }
    }
}
