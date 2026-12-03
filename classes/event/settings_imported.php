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
 * Theme Dimensions - Settings imported event
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\event;

/**
 * An administrator imported settings of the two themes from a transfer file or an undo snapshot.
 *
 * The object is the undo snapshot the import took (a row of `files`), in the system context. Fired by
 * {@see \theme_dimensions\local\settingstransfer\applier::apply()} once per import that wrote a snapshot. The page's
 * list of snapshots reads who applied each import from this event, never from the file. Each setting's own change is
 * also in core's config log, as on a save of its page.
 *
 * @property-read array $other {
 *      - int applied: how many settings now hold the file's value.
 *      - int notapplied: how many ticked or eligible settings were not written.
 *      - string source: 'draft' (an uploaded file) or 'snapshot' (a restore).
 * }
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings_imported extends \core\event\base {
    /**
     * Set the basic properties.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'files';
    }

    /**
     * The localised event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_settings_imported', 'theme_dimensions');
    }

    /**
     * A non-localised description of what happened.
     *
     * @return string
     */
    public function get_description() {
        $applied = (int) ($this->other['applied'] ?? 0);
        return "The user with id '{$this->userid}' imported {$applied} settings of theme_dimensions and theme_boost_union; " .
            "the values they replaced are kept in the snapshot with file id '{$this->objectid}'.";
    }

    /**
     * The URL related to the event: the page of the export and import.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/theme/dimensions/settingstransfer.php');
    }

    /**
     * Validate the data.
     *
     * @return void
     * @throws \coding_exception When the counts or the source are missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['applied', 'notapplied', 'source'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Mapping of the object id for backup and restore of logs: a snapshot is not carried by any backup.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'files', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other fields for backup and restore of logs: they hold no ids.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
