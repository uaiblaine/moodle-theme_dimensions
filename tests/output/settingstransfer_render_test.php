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
 * Theme Dimensions - Tests for what the settings transfer pages print of a file
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\settingstransfer\applier;
use theme_dimensions\local\settingstransfer\format;
use theme_dimensions\local\settingstransfer\snapshots;
use theme_dimensions\local\settingstransfer\source;

/**
 * Nothing of an imported file reaches the page as markup: the preview and the results print every value as text.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(settingstransfer_preview::class)]
#[CoversClass(settingstransfer_results::class)]
#[CoversClass(settingstransfer_page::class)]
final class settingstransfer_render_test extends \advanced_testcase {
    /** @var string A value that would run as script if it were printed as markup, with a bare ampersand. */
    private const HOSTILE = '<script>alert(1)</script> & co';

    /** @var string The same value as a page prints it as text. */
    private const ESCAPED = '&lt;script&gt;alert(1)&lt;/script&gt; &amp; co';

    /**
     * A draft holding a file that sets the footnote, the unknown key and the bad select value to the hostile value.
     *
     * @return source The draft.
     */
    private function hostile_source(): source {
        global $USER;

        $itemid = random_int(1, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance((int) $USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => 'settings.json',
        ], json_encode([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => [
                'theme_boost_union' => ['version' => 1, 'settings' => [
                    'footnote' => self::HOSTILE,
                    'backtotopbutton' => self::HOSTILE,
                    self::HOSTILE => 'x',
                ]],
            ],
        ]));
        return source::draft($itemid);
    }

    /**
     * The preview prints the values, the unknown key and the invalid value as text; a control row is rendered.
     *
     * @return void
     */
    public function test_the_preview_prints_file_values_as_text(): void {
        global $CFG, $PAGE;

        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        admin_get_root(true);
        $source = $this->hostile_source();
        $output = $PAGE->get_renderer('core');
        $preview = new settingstransfer_preview(applier::preview($source), $source);
        $html = $output->render_from_template('theme_dimensions/settingstransfer_preview', $preview->export_for_template($output));

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertGreaterThanOrEqual(3, substr_count($html, self::ESCAPED), 'The value, the bad choice and the key.');
        $this->assertStringContainsString('name="keys[]" value="theme_boost_union/footnote"', $html, 'Control: the row is drawn.');
        $this->assertStringContainsString('name="sesskey"', $html);
    }

    /**
     * The results print a key and a reason as text.
     *
     * @return void
     */
    public function test_the_results_print_keys_as_text(): void {
        global $CFG, $PAGE;

        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        admin_get_root(true);
        $_POST['sesskey'] = sesskey();
        $source = $this->hostile_source();
        $result = applier::apply($source, ['theme_boost_union/' . self::HOSTILE, 'theme_boost_union/footnote']);
        $output = $PAGE->get_renderer('core');
        $page = new settingstransfer_results($result);
        $html = $output->render_from_template('theme_dimensions/settingstransfer_results', $page->export_for_template($output));

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString(self::ESCAPED, $html);
        $this->assertSame(
            self::HOSTILE,
            get_config('theme_boost_union', 'footnote'),
            'Control: the footnote is code, written as given.'
        );
    }

    /**
     * The main page lists the snapshots with a restore link and a download form that carries the session key in its body.
     *
     * @return void
     */
    public function test_the_page_lists_the_snapshots(): void {
        global $CFG, $PAGE;

        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $file = snapshots::store('{}', 4242);
        $output = $PAGE->get_renderer('core');
        $page = new settingstransfer_page('<form id="importform"></form>');
        $html = $output->render_from_template('theme_dimensions/settingstransfer_page', $page->export_for_template($output));

        $this->assertStringContainsString('restore=' . $file->get_itemid(), $html);
        $this->assertStringContainsString('name="snapshot" value="' . $file->get_itemid() . '"', $html);
        $this->assertStringNotContainsString('sesskey=', $html, 'The session key travels in a form body only.');
        $this->assertStringContainsString('<form id="importform"></form>', $html);
    }
}
