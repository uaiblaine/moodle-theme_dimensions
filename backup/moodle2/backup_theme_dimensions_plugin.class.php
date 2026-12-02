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
 * Theme Dimensions - Course backup plugin
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Carries the landing page's pictures - the four badges and the share picture - through course backups.
 *
 * The five picture fields are custom fields visible to nobody - the landing page
 * and its shared link are their only display - and core's custom field handler runs the
 * picture type's backup AND restore callbacks only for fields the acting user
 * can view (customfield/classes/handler.php: backup_define_structure() and
 * restore_define_structure() both iterate get_instance_data() without
 * returnall). With every picture field hidden, the data rows still travel
 * (get_instance_data_for_backup() reads every field the user can view or edit,
 * the can_backup() test, and the restore maps the editable ones), but their
 * files would neither enter the archive nor leave it. So this plugin records
 * the id and shortname of every picture data row of the theme's fields, and
 * annotates the files of each row by its id, which is what the restore side
 * ({@see restore_theme_dimensions_plugin}) needs to map the archived
 * files onto the rows core recreated. The elements are named "picture", one
 * per picture data row, the crests and the share picture alike.
 *
 * A row is recorded only when core would back its data up for the acting user
 * (the handler's can_backup(): the user may view or edit the field), so the
 * files follow the data rows core writes into the same archive, and only the
 * rows of the theme's own fields: the files of any other picture field are
 * core's to carry, through that field's own callbacks.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_theme_dimensions_plugin extends backup_theme_plugin {
    /**
     * Define the course plugin structure: the picture rows, and the files of the picture area.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element();

        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        $pictures = new backup_nested_element('pictures');
        $picture = new backup_nested_element('picture', ['id'], ['shortname']);
        $pluginwrapper->add_child($pictures);
        $pictures->add_child($picture);

        $picture->set_source_array(self::picture_rows((int) $this->task->get_courseid()));
        $picture->annotate_files('customfield_picture', 'file', 'id');

        return $plugin;
    }

    /**
     * The picture rows of the theme's fields in the course that the acting user may back up.
     *
     * Mirrors {@see \core_customfield\handler::get_instance_data_for_backup()}: a row with an id, of a field the user
     * may view or edit in the course (can_backup(), which is protected there, so its two terms are asked here).
     *
     * @param int $courseid The course backed up.
     * @return array Rows of ['id' => data row id, 'shortname' => field shortname].
     */
    private static function picture_rows(int $courseid): array {
        global $DB;

        $handler = \core_course\customfield\course_handler::create();
        $shortnames = [];
        foreach (\theme_dimensions\local\landingfields::PICTURE_SHORTNAMES as $shortname) {
            $field = \theme_dimensions\local\landingfields::get_field($shortname);
            if ($field === null) {
                continue;
            }
            if (!$handler->can_view($field, $courseid) && !$handler->can_edit($field, $courseid)) {
                continue;
            }
            $shortnames[(int) $field->get('id')] = $shortname;
        }
        if (!$shortnames) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($shortnames), SQL_PARAMS_NAMED);
        $records = $DB->get_records_select(
            'customfield_data',
            "instanceid = :courseid AND component = 'core_course' AND area = 'course' AND fieldid {$insql}",
            $params + ['courseid' => $courseid],
            'id',
            'id, fieldid'
        );
        $rows = [];
        foreach ($records as $record) {
            $rows[] = ['id' => (int) $record->id, 'shortname' => $shortnames[(int) $record->fieldid]];
        }
        return $rows;
    }
}
