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
 * Theme Dimensions - Tests for the entry script of the settings transfer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The two downloads of settingstransfer.php act only on a POST that carries the session key. The script ends in
 * send_file() and die() once it serves, so the tests stop at its refusals: the session key's own, and, with the key, the
 * first answer past it, a redirect (the control: the key is read, not merely absent from the tests).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class entry_script_test extends \advanced_testcase {
    /**
     * Run the entry script as the administrator with a POST.
     *
     * @param array $post The posted fields; a sesskey of true is the current user's key.
     * @return void
     */
    private function run_script(array $post): void {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        admin_get_root(true);
        // The session key belongs to the user just set: true stands for it.
        $_POST = array_map(fn($value) => $value === true ? sesskey() : $value, $post);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        require($CFG->dirroot . '/theme/dimensions/settingstransfer.php');
    }

    /**
     * The actions and what a request with the key reaches first.
     *
     * @return array The action, the extra fields, and the error code a redirect throws.
     */
    public static function downloads(): array {
        return [
            'the export' => ['export', []],
            'the snapshot download' => ['download', ['snapshot' => 123456]],
        ];
    }

    /**
     * A download without the session key, or with another one, is refused before anything is read or sent; with the key
     * the script goes on to its own first answer.
     *
     * @param string $action The action.
     * @param array $extra The other fields.
     * @return void
     */
    #[DataProvider('downloads')]
    public function test_the_export_and_the_download_need_the_session_key(string $action, array $extra): void {
        foreach ([[], ['sesskey' => 'notthekey']] as $key) {
            try {
                $this->run_script(['action' => $action] + $key + $extra);
                $this->fail('The ' . $action . ' must be refused without the session key.');
            } catch (\moodle_exception $e) {
                $this->assertContains($e->errorcode, ['missingparam', 'invalidsesskey']);
            }
        }

        try {
            $this->run_script(['action' => $action, 'sesskey' => true] + $extra);
            $this->fail('Control: with the key the script must reach its redirect.');
        } catch (\moodle_exception $e) {
            $this->assertNotSame('invalidsesskey', $e->errorcode, 'Control: the key is accepted.');
        }
    }
}
