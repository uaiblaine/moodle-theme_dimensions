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
 * Theme Dimensions - The settings import form
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\form;

use theme_dimensions\local\settingstransfer\format;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The upload of a transfer file: one JSON file or zip, under the zip cap, into the user's draft area.
 *
 * Submitting it writes nothing: the entry script sends the browser to the preview of the draft. The file picker's
 * type and size limits are a courtesy; the reader refuses a file over the cap or of another shape itself.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settingstransfer_import extends \moodleform {
    /**
     * The form's one field and its button.
     *
     * @return void
     */
    protected function definition() {
        $form = $this->_form;
        $form->addElement('hidden', 'action', 'upload');
        $form->setType('action', PARAM_ALPHA);
        $form->addElement(
            'filepicker',
            'importfile',
            get_string('settingstransfer_importfile', 'theme_dimensions'),
            null,
            ['accepted_types' => ['.json', '.zip'], 'maxbytes' => format::MAX_ZIP]
        );
        $form->addHelpButton('importfile', 'settingstransfer_importfile', 'theme_dimensions');
        $form->addRule('importfile', null, 'required', null, 'client');
        $this->add_action_buttons(false, get_string('settingstransfer_import_button', 'theme_dimensions'));
    }
}
