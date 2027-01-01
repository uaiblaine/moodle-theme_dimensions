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
 * Theme Dimensions - Keeps that a teacher reviewed a work of a Workshop activity, and goes on to the next one
 *
 * The form of the page that shows one work in detail posts here. It writes one preference of the reader's and nothing of
 * the activity; whether it may be written, and about which work, is local\workshop_review's decision.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use theme_dimensions\local\category\criteria;
use theme_dimensions\local\workshop_review;
use theme_dimensions\local\workshop_signs;
use theme_dimensions\local\workshop_staff;

$cmid = required_param('cmid', PARAM_INT);
$work = required_param('work', PARAM_INT);
$facts = required_param('facts', PARAM_ALPHANUMEXT);
$reviewed = required_param('reviewed', PARAM_BOOL);
$next = criteria::param('next', 0, PARAM_INT);
$state = [
    'wsshow' => criteria::param('wsshow', '', PARAM_ALPHA),
    'wsseed' => criteria::param('wsseed', 0, PARAM_INT),
    'wsby' => criteria::param('wsby', 0, PARAM_INT),
];

// Before the activity is read, so a visitor is answered the same whether or not the id names one.
require_login(null, false);
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'workshop');
require_login($course, false, $cm);
require_sesskey();

require_once($CFG->dirroot . '/mod/workshop/locallib.php');
$workshop = new \workshop($DB->get_record('workshop', ['id' => $cm->instance], '*', MUST_EXIST), $cm, $course);
$staff = new workshop_staff($workshop);
if (!workshop_review::allowed($staff)) {
    $what = get_string('workshopreviewmark', 'theme_dimensions');
    throw new \moodle_exception('nopermissions', 'error', $workshop->view_url(), $what);
}

$page = new \core\url($workshop->view_url(), array_filter($state));
if (!workshop_review::record(new workshop_signs($staff), $work, $facts, $reviewed)) {
    $page->param('wswork', $work);
    redirect($page, get_string('workshopreviewchanged', 'theme_dimensions'), null, \core\output\notification::NOTIFY_WARNING);
}
if ($next) {
    $page->param('wswork', $next);
}
redirect($page);
