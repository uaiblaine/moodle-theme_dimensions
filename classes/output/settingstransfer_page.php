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
 * Theme Dimensions - The page of the settings export and import
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use theme_dimensions\local\settingstransfer\catalogue;
use theme_dimensions\local\settingstransfer\format;
use theme_dimensions\local\settingstransfer\imagereport;
use theme_dimensions\local\settingstransfer\snapshots;

/**
 * The three blocks of the page: export, import (core's form, rendered by the entry script) and the earlier states.
 *
 * Every request that sends something (an export, a snapshot's download) is a POST carrying the session key in its
 * body; the restore link only opens the read-only preview of a snapshot. The export block carries the report of the
 * images the export would carry (local\settingstransfer\imagereport), computed here, when the page renders.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settingstransfer_page implements renderable, templatable {
    /** @var string The import form's markup, rendered by core's form library. */
    private string $importform;

    /**
     * Build the page.
     *
     * @param string $importform The import form's markup, rendered by moodleform::render().
     */
    public function __construct(string $importform) {
        $this->importform = $importform;
    }

    /**
     * The template's context.
     *
     * @param renderer_base $output The renderer.
     * @return array The context.
     */
    public function export_for_template(renderer_base $output): array {
        $url = new \core\url('/theme/dimensions/settingstransfer.php');
        $components = [];
        foreach (format::COMPONENTS as $component) {
            $components[] = [
                'value' => $component,
                'label' => get_string('pluginname', $component),
                'id' => 'dim-transfer-export-' . $component,
            ];
        }

        $files = snapshots::all();
        $appliers = snapshots::appliers($files);
        $names = [];
        $snapshots = [];
        foreach ($files as $file) {
            $userid = $appliers[(int) $file->get_id()] ?? null;
            if ($userid !== null && !array_key_exists($userid, $names)) {
                $user = \core_user::get_user($userid);
                $names[$userid] = $user ? fullname($user) : '';
            }
            $applier = $userid !== null ? $names[$userid] : '';
            $snapshots[] = [
                'itemid' => (int) $file->get_itemid(),
                'date' => userdate((int) $file->get_timecreated(), get_string('strftimedatetime', 'langconfig')),
                'applier' => $applier,
                'hasapplier' => $applier !== '',
                'size' => display_size((int) $file->get_filesize()),
                'restoreurl' => (new \core\url($url, ['restore' => (int) $file->get_itemid()]))->out(false),
            ];
        }

        return [
            'images' => self::images(),
            'actionurl' => $url->out(false),
            'sesskey' => sesskey(),
            'components' => $components,
            'importform' => $this->importform,
            'snapshots' => $snapshots,
            'hassnapshots' => $snapshots !== [],
            'snapshotsintro' => get_string('settingstransfer_snapshots_intro', 'theme_dimensions', snapshots::KEEP),
        ];
    }

    /**
     * The image report's context, for the partial settingstransfer_images.
     *
     * @return array title, count line, whether anything is flagged, and the rows.
     */
    public static function images(): array {
        $report = imagereport::build(catalogue::for_user());
        if ($report['total'] === 0) {
            $summary = get_string('settingstransfer_img_noimages', 'theme_dimensions');
        } else if ($report['flagged'] === 0) {
            $summary = get_string('settingstransfer_img_none', 'theme_dimensions', $report['total']);
        } else {
            $summary = get_string('settingstransfer_img_count', 'theme_dimensions', (object) [
                'flagged' => $report['flagged'],
                'total' => $report['total'],
            ]);
        }
        return [
            'summary' => $summary,
            'hasrows' => $report['rows'] !== [],
            'rows' => $report['rows'],
        ];
    }
}
