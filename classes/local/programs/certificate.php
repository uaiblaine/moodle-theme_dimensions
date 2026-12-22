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
 * Theme Dimensions - The certificate of a program, as its learner's page says it
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\calendar\scope;

/**
 * Whether a program comes with a certificate and, for the session user's own allocation, whether it was issued.
 *
 * tool_muprog issues a program's certificate through tool_certificate from its task queue, once per allocation, and records
 * the issue in `tool_muprog_cert_issue` (allocation, tool_certificate issue). This reads that record and never writes:
 * an issue is linked only when it was recorded for THIS allocation and tool_certificate's issue is the session user's
 * own, so neither another learner's issue in the same program nor a row naming an issue of somebody else is ever
 * linked, nor an issue tool_certificate archived (muprog archives the issue it invalidates). A "log in as" session
 * confined to a course is answered nothing: tool_certificate lets the session's user view their own issue whatever
 * course the session is confined to. Both tool_certificate and muprog's certificate feature are optional and asked
 * for at run time.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class certificate {
    /** @var string The certificate was issued: the answer carries its address. */
    public const ISSUED = 'issued';

    /** @var string The program is complete and muprog's queue has not issued the certificate yet. */
    public const ISSUING = 'issuing';

    /** @var string The program is not complete: a certificate comes with its completion. */
    public const PROMISED = 'promised';

    /**
     * Whether certificates can be issued for programs: tool_muprog's certificate feature, and tool_certificate at the
     * version that feature asks for ({@see \tool_muprog\local\certificate::is_available()}). muprog is asked first:
     * its check is what names tool_certificate.
     *
     * @param string $class The class whose presence says tool_certificate is installed; a test names a missing one.
     * @return bool
     */
    public static function available(string $class = 'tool_certificate\template'): bool {
        return class_exists('tool_muprog\local\certificate')
            && \tool_muprog\local\certificate::is_available()
            && class_exists($class);
    }

    /**
     * What the page says of the certificate of this allocation.
     *
     * Read from what muprog's queue records: a completion asks for the certificate and
     * {@see \tool_muprog\local\certificate::cron()} asks again for any still missing; both issue through
     * {@see \tool_muprog\local\certificate::issue()}. ISSUING lasts until that row exists.
     *
     * An issue is linked only while tool_certificate's view can open it: its template still there, its code not empty.
     * tool_certificate deletes a template's issues with it and always writes a code, so both are defence in depth.
     *
     * @param \stdClass $allocation The session user's allocation row: id, programid, userid, timecompleted, archived.
     * @return array|null Null when the program issues no certificate (or the allocation is not the session user's or is
     *      archived, or the session is a "log in as" confined to a course);
     *      otherwise 'state' (one of the class's constants) and 'url' (tool_certificate's view of the issue, only when
     *      issued, else null).
     */
    public static function of(\stdClass $allocation): ?array {
        global $DB, $USER;

        if ((int) $allocation->userid !== (int) $USER->id || !self::available()) {
            return null;
        }
        if (!empty($allocation->archived)) {
            return null;
        }
        if (scope::loginas_course() > 0) {
            return null;
        }
        if (!$DB->record_exists('tool_muprog_cert', ['programid' => (int) $allocation->programid])) {
            return null;
        }
        $issue = $DB->get_record_sql(
            "SELECT ci.id, i.code
               FROM {tool_muprog_cert_issue} ci
               JOIN {tool_certificate_issues} i ON i.id = ci.issueid
               JOIN {tool_certificate_templates} t ON t.id = i.templateid
              WHERE ci.allocationid = :allocationid AND ci.programid = :programid AND i.userid = :userid
                    AND i.component = :component AND i.archived = 0
                    AND i.code IS NOT NULL AND i.code <> ''
           ORDER BY ci.id DESC",
            [
                'allocationid' => (int) $allocation->id,
                'programid' => (int) $allocation->programid,
                'userid' => (int) $USER->id,
                'component' => 'tool_muprog',
            ],
            IGNORE_MULTIPLE
        );
        if ($issue) {
            return ['state' => self::ISSUED, 'url' => \tool_certificate\template::view_url($issue->code)->out(false)];
        }
        return ['state' => $allocation->timecompleted ? self::ISSUING : self::PROMISED, 'url' => null];
    }
}
