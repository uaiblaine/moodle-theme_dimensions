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
 * Theme Dimensions - Tests for the move of the theme's dark logos to Boost Union's settings
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The upgrade hands each of the theme's dark logos to Boost Union's free setting, never replaces one set there, and leaves
 * nothing of its own behind.
 *
 * The uploads are written by core's own file setting, from a draft, as the retired settings page wrote them; what Boost
 * Union then holds is read back through Boost Union's setting as its page reads it.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(darklogoupgrade::class)]
final class darklogoupgrade_test extends \advanced_testcase {
    /** @var string The bytes of the theme's upload. */
    private const OURS = "\x89PNG the theme's";

    /** @var string The bytes of Boost Union's upload. */
    private const THEIRS = "\x89PNG Boost Union's";

    /** @var array Each retired setting => the setting of Boost Union that takes its file. */
    private const PAIRS = ['logodark' => 'logodarkmode', 'logocompactdark' => 'logocompactdarkmode'];

    /**
     * Log in as the administrator who uploads.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Upload a file to a file setting through core's own write.
     *
     * @param string $component The theme's component.
     * @param string $name The setting, which names its file area.
     * @param string $filename The file's name.
     * @param string $bytes The file's bytes.
     * @return void
     */
    private function upload(string $component, string $name, string $filename, string $bytes): void {
        global $USER;

        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance((int) $USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => $filename,
        ], $bytes);
        $options = ['maxfiles' => 1, 'accepted_types' => 'web_image'];
        $setting = new \admin_setting_configstoredfile($component . '/' . $name, $name, '', $name, 0, $options);
        $this->assertSame('', $setting->write_setting($draftid));
        $this->assertSame('/' . $filename, get_config($component, $name), 'Precondition: core stored the upload.');
    }

    /**
     * The theme revision as the site stores it.
     *
     * PHPUnit's bootstrap pins the revision in memory as a setting of config.php, so a reset shows in the stored row alone.
     *
     * @return int
     */
    private function stored_revision(): int {
        global $DB;

        return (int) $DB->get_field('config', 'value', ['name' => 'themerev'], MUST_EXIST);
    }

    /**
     * What an area of the system context holds: the content hash of each file by its item, folder and name.
     *
     * @param string $component The theme's component.
     * @param string $area The file area.
     * @return array
     */
    private function area(string $component, string $area): array {
        $held = [];
        $contextid = \core\context\system::instance()->id;
        foreach (get_file_storage()->get_area_files($contextid, $component, $area, false, 'id', false) as $file) {
            $held[$file->get_itemid() . $file->get_filepath() . $file->get_filename()] = $file->get_contenthash();
        }

        return $held;
    }

    /**
     * The theme holds nothing for either retired setting: no value, no file and no folder record.
     *
     * @return void
     */
    private function assert_nothing_left(): void {
        global $DB;

        foreach (array_keys(self::PAIRS) as $retired) {
            $this->assertFalse($DB->record_exists('config_plugins', ['plugin' => 'theme_dimensions', 'name' => $retired]));
            $this->assertFalse($DB->record_exists('files', ['component' => 'theme_dimensions', 'filearea' => $retired]));
        }
    }

    /**
     * Both uploads become Boost Union's, each in its own setting, and the compact one arms its variant; the caches are reset once.
     *
     * @return void
     */
    public function test_both_uploads_become_boost_unions(): void {
        $this->upload('theme_dimensions', 'logodark', 'dark.png', self::OURS);
        $this->upload('theme_dimensions', 'logocompactdark', 'dark mark.png', self::OURS . ' mark');
        set_config('logo', '/light.png', 'theme_boost_union');
        set_config('logocompact', '/lightcompact.png', 'theme_boost_union');
        $this->assertSame([], darklogo::body_classes(null), 'Precondition: Boost Union has no dark logo.');
        set_config('themerev', 3000);

        $this->assertTrue(darklogoupgrade::run());

        $this->assertSame('/dark.png', get_config('theme_boost_union', 'logodarkmode'));
        $this->assertSame('/dark mark.png', get_config('theme_boost_union', 'logocompactdarkmode'));
        $this->assertSame(['0/dark.png' => sha1(self::OURS)], $this->area('theme_boost_union', 'logodarkmode'));
        $mark = ['0/dark mark.png' => sha1(self::OURS . ' mark')];
        $this->assertSame($mark, $this->area('theme_boost_union', 'logocompactdarkmode'));
        $contextid = \core\context\system::instance()->id;
        $moved = get_file_storage()->get_file($contextid, 'theme_boost_union', 'logodarkmode', 0, '/', 'dark.png');
        $this->assertSame(self::OURS, $moved->get_content(), 'The bytes outlive the record they came from.');
        $this->assert_nothing_left();
        $this->assertSame([darklogo::BODY_CLASS], darklogo::body_classes(null), 'The compact file moved arms its variant.');
        $this->assertGreaterThan(3000, $this->stored_revision(), 'The caches are reset for the files moved.');
    }

    /**
     * A dark logo set in Boost Union stays, value and file, and the theme's is dropped; the other variant is the control.
     *
     * @return void
     */
    public function test_a_logo_set_in_boost_union_is_kept(): void {
        $this->upload('theme_dimensions', 'logodark', 'dark.png', self::OURS);
        $this->upload('theme_dimensions', 'logocompactdark', 'dark.png', self::OURS);
        $this->upload('theme_boost_union', 'logodarkmode', 'night.png', self::THEIRS);

        $this->assertTrue(darklogoupgrade::run());

        $this->assertSame('/night.png', get_config('theme_boost_union', 'logodarkmode'));
        $this->assertSame(['0/night.png' => sha1(self::THEIRS)], $this->area('theme_boost_union', 'logodarkmode'));
        $this->assertSame('/dark.png', get_config('theme_boost_union', 'logocompactdarkmode'), 'Control: the free one is taken.');
        $this->assertSame(['0/dark.png' => sha1(self::OURS)], $this->area('theme_boost_union', 'logocompactdarkmode'));
        $this->assert_nothing_left();
    }

    /**
     * Half a setting in Boost Union shows nothing, so the upload takes its place and what the half held goes.
     *
     * A value whose file is gone, and a file no value names; a setting that shows its file is the control, in
     * {@see self::test_a_logo_set_in_boost_union_is_kept()}.
     *
     * @return void
     */
    public function test_half_a_setting_in_boost_union_gives_way_to_the_upload(): void {
        $this->upload('theme_dimensions', 'logodark', 'dark.png', self::OURS);
        $this->upload('theme_dimensions', 'logocompactdark', 'dark.png', self::OURS);
        set_config('logodarkmode', '/gone.png', 'theme_boost_union');
        $this->upload('theme_boost_union', 'logocompactdarkmode', 'night.png', self::THEIRS);
        unset_config('logocompactdarkmode', 'theme_boost_union');
        $stray = ['0/night.png' => sha1(self::THEIRS)];
        $this->assertSame($stray, $this->area('theme_boost_union', 'logocompactdarkmode'), 'Precondition: a file alone.');

        $this->assertTrue(darklogoupgrade::run());

        $ours = ['0/dark.png' => sha1(self::OURS)];
        $this->assertSame('/dark.png', get_config('theme_boost_union', 'logodarkmode'));
        $this->assertSame($ours, $this->area('theme_boost_union', 'logodarkmode'));
        $this->assertSame('/dark.png', get_config('theme_boost_union', 'logocompactdarkmode'));
        $this->assertSame($ours, $this->area('theme_boost_union', 'logocompactdarkmode'));
        $this->assert_nothing_left();
    }

    /**
     * A value naming a file that is gone moves nothing and throws nothing; the other variant's file is moved beside it.
     *
     * @return void
     */
    public function test_a_value_without_its_file_moves_nothing(): void {
        $before = get_config('theme_boost_union', 'logodarkmode');
        $this->assertEmpty($before, 'Precondition: Boost Union has no dark logo.');
        set_config('logodark', '/gone.png', 'theme_dimensions');
        $this->upload('theme_dimensions', 'logocompactdark', 'dark.png', self::OURS);

        $this->assertTrue(darklogoupgrade::run());

        $this->assertSame($before, get_config('theme_boost_union', 'logodarkmode'));
        $this->assertSame([], $this->area('theme_boost_union', 'logodarkmode'));
        $this->assertSame('/dark.png', get_config('theme_boost_union', 'logocompactdarkmode'), 'Control.');
        $this->assert_nothing_left();
    }

    /**
     * A site that holds nothing is not touched, its caches included; a second run after a move is such a site.
     *
     * @return void
     */
    public function test_a_second_run_changes_nothing(): void {
        set_config('themerev', 3000);
        $this->assertFalse(darklogoupgrade::run(), 'Nothing was ever uploaded.');
        $this->assertSame(3000, $this->stored_revision(), 'No reset.');

        $this->upload('theme_dimensions', 'logodark', 'dark.png', self::OURS);
        $this->assertTrue(darklogoupgrade::run());
        $this->assertGreaterThan(3000, $this->stored_revision(), 'Control: a move resets the caches.');

        set_config('themerev', 3000);
        $this->assertFalse(darklogoupgrade::run());
        $this->assertSame(3000, $this->stored_revision());
        $this->assertSame('/dark.png', get_config('theme_boost_union', 'logodarkmode'));
        $this->assertSame(['0/dark.png' => sha1(self::OURS)], $this->area('theme_boost_union', 'logodarkmode'));
        $this->assert_nothing_left();
    }

    /**
     * The settings saved empty, as an installation saves them, leave no value behind and give Boost Union none.
     *
     * @return void
     */
    public function test_an_empty_setting_is_removed(): void {
        set_config('logodark', '', 'theme_dimensions');
        set_config('logocompactdark', '', 'theme_dimensions');

        $this->assertTrue(darklogoupgrade::run());

        $this->assertEmpty(get_config('theme_boost_union', 'logodarkmode'));
        $this->assertEmpty(get_config('theme_boost_union', 'logocompactdarkmode'));
        $this->assert_nothing_left();
    }

    /**
     * The upgrade from the version before runs the move.
     *
     * @return void
     */
    public function test_the_upgrade_step_moves_the_uploads(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/theme/dimensions/db/upgrade.php');
        $this->upload('theme_dimensions', 'logodark', 'dark.png', self::OURS);

        set_config('version', 2026100730, 'theme_dimensions');
        xmldb_theme_dimensions_upgrade(2026100730);

        $this->assertSame('/dark.png', get_config('theme_boost_union', 'logodarkmode'));
        $this->assert_nothing_left();
        $this->assertGreaterThanOrEqual(2026100731, (int) get_config('theme_dimensions', 'version'));
    }
}
