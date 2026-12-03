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
 * Theme Dimensions - Export and import the settings of the theme and of Boost Union
 *
 * One admin external page (theme_dimensions_settingstransfer, in Boost Union's settings category, capability
 * theme/boost_union:configure, as every page of that category). Its requests, in order:
 *
 * - GET: the page (export form, import form, undo snapshots);
 * - POST action=export, with the session key: the transfer file of the settings the user may open, as a download
 *   (a zip of the manifest and the stored files when a file setting holds any, the JSON alone otherwise);
 * - POST of the import form (core's form checks the session key): the upload goes to the user's draft area and the
 *   browser is sent to the preview;
 * - GET draftid=N, or restore=N for a snapshot: the read-only preview;
 * - POST action=apply, with the session key and the source: applier::apply() reads the file again and writes; the
 *   results are printed in the answer;
 * - POST action=download, with the session key: one snapshot, as a download, when it holds no category branding the
 *   user may not edit (snapshots::require_download()).
 *
 * Every decision is in local\settingstransfer\applier and the classes beside it; this script only routes.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use theme_dimensions\form\settingstransfer_import;
use theme_dimensions\local\settingstransfer\applier;
use theme_dimensions\local\settingstransfer\catalogue;
use theme_dimensions\local\settingstransfer\exporter;
use theme_dimensions\local\settingstransfer\format;
use theme_dimensions\local\settingstransfer\refused;
use theme_dimensions\local\settingstransfer\snapshots;
use theme_dimensions\local\settingstransfer\source;
use theme_dimensions\output\settingstransfer_page;
use theme_dimensions\output\settingstransfer_preview;
use theme_dimensions\output\settingstransfer_results;

$action = optional_param('action', '', PARAM_ALPHA);
$draftid = optional_param('draftid', 0, PARAM_INT);
$restore = optional_param('restore', 0, PARAM_INT);
$snapshotid = optional_param('snapshot', 0, PARAM_INT);

admin_externalpage_setup('theme_dimensions_settingstransfer');
applier::require_access();
$url = new \core\url('/theme/dimensions/settingstransfer.php');
$posted = data_submitted() !== false;
$error = \core\output\notification::NOTIFY_ERROR;

if ($posted && $action === 'export') {
    require_sesskey();
    $components = array_values(array_intersect(format::COMPONENTS, optional_param_array('components', [], PARAM_COMPONENT)));
    if (!$components) {
        redirect($url, get_string('settingstransfer_export_nocomponent', 'theme_dimensions'), null, $error);
    }
    try {
        $built = exporter::build(catalogue::for_user(), $components);
        $zip = $built['files'] ? exporter::zip($built) : null;
    } catch (refused $e) {
        redirect($url, $e->getMessage(), null, $error);
    }
    if ($zip === null) {
        send_file(format::encode($built['document']), exporter::filename(time()), 0, 0, true, true, 'application/json');
    } else {
        send_file($zip, exporter::filename(time(), true), 0, 0, false, true, 'application/zip');
    }
    die();
}

if ($posted && $action === 'download') {
    require_sesskey();
    $file = snapshots::get($snapshotid);
    if (!$file) {
        redirect($url, get_string('settingstransfer_err_nosource', 'theme_dimensions'), null, $error);
    }
    try {
        snapshots::require_download($file);
    } catch (refused $e) {
        redirect($url, $e->getMessage(), null, $error);
    }
    send_stored_file($file, 0, 0, true);
}

if ($posted && $action === 'apply') {
    $source = $draftid > 0 ? source::draft($draftid) : source::snapshot($snapshotid);
    try {
        $result = applier::apply($source, optional_param_array('keys', [], PARAM_TEXT));
    } catch (refused $e) {
        redirect($url, $e->getMessage(), null, $error);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('settingstransfer', 'theme_dimensions'));
    echo $OUTPUT->render_from_template(
        'theme_dimensions/settingstransfer_results',
        (new settingstransfer_results($result))->export_for_template($OUTPUT)
    );
    echo $OUTPUT->footer();
    die();
}

$form = new settingstransfer_import($url->out(false));
if ($data = $form->get_data()) {
    redirect(new \core\url($url, ['draftid' => (int) $data->importfile]));
}

if ($draftid > 0 || $restore > 0) {
    $source = $draftid > 0 ? source::draft($draftid) : source::snapshot($restore);
    try {
        $plan = applier::preview($source);
    } catch (refused $e) {
        redirect($url, $e->getMessage(), null, $error);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('settingstransfer', 'theme_dimensions'));
    echo $OUTPUT->render_from_template(
        'theme_dimensions/settingstransfer_preview',
        (new settingstransfer_preview($plan, $source))->export_for_template($OUTPUT)
    );
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('settingstransfer', 'theme_dimensions'));
echo $OUTPUT->render_from_template(
    'theme_dimensions/settingstransfer_page',
    (new settingstransfer_page($form->render()))->export_for_template($OUTPUT)
);
echo $OUTPUT->footer();
