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
 * Theme Dimensions - Course form after_form_validation hook callback
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\hook\course;

use theme_dimensions\local\addressscheme;
use theme_dimensions\local\contest;
use theme_dimensions\local\landingfields;

/**
 * Validates the landing page fields of the course settings form.
 *
 * Three rules:
 * - The video address: the landing page embeds it through core's media manager, so an
 *   address no enabled media player handles would save and then render as nothing. The
 *   check is the one the page makes, {@see embeddable()}.
 * - A self-paced course is always online.
 * - A hybrid offering's in-person hours fit inside its total.
 *
 * Only what the editor can see is refused. A field the form hides
 * ({@see after_form_definition::hide_inapplicable_fields()}) keeps its value and is
 * submitted with it; an error on it would stop the save with nothing on screen to fix, so
 * the page reads such values away instead ({@see landingfields::coherent()}).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class after_form_validation {
    /**
     * Add the errors of the three rules to the form's validation.
     *
     * @param \core_course\hook\after_form_validation $hook The hook.
     * @return void
     */
    public static function callback(\core_course\hook\after_form_validation $hook): void {
        $data = $hook->get_data();
        // The form hides from a selection every field the rules below read.
        if (contest::is((int) ($data['customfield_' . landingfields::SHORTNAME_MODEL] ?? 0))) {
            return;
        }
        $hook->add_errors(self::format_and_workload_errors($data));
        $element = 'customfield_' . landingfields::SHORTNAME_VIDEOURL;
        if (!isset($data[$element])) {
            return;
        }
        $url = trim((string) $data[$element]);
        if ($url === '' || self::embeddable($url)) {
            return;
        }
        $hook->add_errors([$element => get_string('landing_videourlinvalid', landingfields::COMPONENT)]);
    }

    /**
     * The refusals of the format and hybrid fields: a self-paced course that is not online, in-person hours past the total.
     *
     * The format is visible unless the model is an event, so a self-paced format is refused
     * beside an in-person or hybrid modality on any other model, the error on the modality,
     * which is the one of the two that names what a self-paced course must be. The in-person
     * workload is visible only on a hybrid offering, so it is compared with the total only there,
     * and only when both are numbers (an empty total leaves nothing to exceed).
     *
     * @param array $data The submitted data.
     * @return array Errors keyed by element name, empty when the submission passes.
     */
    private static function format_and_workload_errors(array $data): array {
        $model = (int) ($data['customfield_' . landingfields::SHORTNAME_MODEL] ?? 0);
        $modality = (int) ($data['customfield_' . landingfields::SHORTNAME_MODALITY] ?? 0);
        $format = (int) ($data['customfield_' . landingfields::SHORTNAME_FORMAT] ?? 0);
        $errors = [];

        $notonline = in_array($modality, [landingfields::MODALITY_INPERSON, landingfields::MODALITY_HYBRID], true);
        if ($model !== landingfields::MODEL_EVENT && $format === landingfields::FORMAT_SELFPACED && $notonline) {
            $errors['customfield_' . landingfields::SHORTNAME_MODALITY] =
                get_string('landing_selfpacedonline', landingfields::COMPONENT);
        }

        if ($modality === landingfields::MODALITY_HYBRID) {
            $total = $data['customfield_' . landingfields::SHORTNAME_WORKLOAD] ?? '';
            $inperson = $data['customfield_' . landingfields::SHORTNAME_INPERSONWORKLOAD] ?? '';
            if (is_numeric($total) && is_numeric($inperson) && (float) $total > 0 && (float) $inperson > (float) $total) {
                $errors['customfield_' . landingfields::SHORTNAME_INPERSONWORKLOAD] =
                    get_string('landing_inpersonworkloadtoobig', landingfields::COMPONENT, format_float((float) $total, -1));
            }
        }
        return $errors;
    }

    /**
     * Whether an address is a web address, or one of this site, that an enabled media player embeds.
     *
     * Only http and https: a player takes a video file by its extension alone. An address with a blank or a line break at
     * either end is refused: core's pattern for a URL accepts one final newline.
     *
     * @param string $url The address, trimmed by the caller.
     * @return bool Whether the page will be able to embed it.
     */
    public static function embeddable(string $url): bool {
        if ($url === '' || trim($url) !== $url) {
            return false;
        }
        if (clean_param($url, PARAM_URL) !== $url || !addressscheme::allowed($url, ['http', 'https'])) {
            return false;
        }
        return \core_media_manager::instance()->can_embed_url(new \moodle_url($url));
    }
}
