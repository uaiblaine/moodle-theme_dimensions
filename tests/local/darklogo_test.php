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
 * Theme Dimensions - Tests for the logo variants for dark surfaces
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the compact logo's variant for dark surfaces: the addresses, the logo in force, the stylesheet and the retired
 * file route.
 *
 * Every refusal is asserted beside a control that passes in the same test, so a method answering null, false or ''
 * for everything reddens as surely as one answering for everything.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(darklogo::class)]
final class darklogo_test extends \advanced_testcase {
    /** @var string A 1x1 transparent PNG. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /**
     * This theme's configuration as the SCSS callback gets it, read after the settings were written.
     *
     * @return \core\output\theme_config
     */
    private function theme(): \core\output\theme_config {
        return \core\output\theme_config::load('dimensions');
    }

    /**
     * Give the site both of Boost Union's light logos and both of its dark ones.
     *
     * The settings hold what an admin_setting_configstoredfile writes: the file's path and name.
     *
     * @return void
     */
    private function all_logos(): void {
        set_config('logo', '/light.png', 'theme_boost_union');
        set_config('logocompact', '/lightcompact.png', 'theme_boost_union');
        set_config(darklogo::FULL, '/dark.png', 'theme_boost_union');
        set_config(darklogo::COMPACT, '/darkcompact.png', 'theme_boost_union');
    }

    /**
     * Store a small picture in the system context, in an area a theme setting or a flavour keeps its file in.
     *
     * @param string $component The theme's component.
     * @param string $filearea The file area.
     * @param string $filename The file's name.
     * @param int $itemid The item: 0 for a setting, a flavour's id for a flavour's file.
     * @return \stored_file
     */
    private function store(string $component, string $filearea, string $filename, int $itemid = 0): \stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => \core\context\system::instance()->id,
            'component' => $component,
            'filearea' => $filearea,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ], base64_decode(self::PNG));
    }

    /**
     * A Boost Union flavour, made the way Boost Union's own tests make one, with the logo fields given.
     *
     * The generator writes no logo field, so they are set on the row and the record is read back as Boost Union's
     * lookup would hand it over.
     *
     * @param array $logos The logo fields to store, by name.
     * @return \stdClass
     */
    private function flavour(array $logos): \stdClass {
        global $DB;

        $flavour = $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_flavour(['title' => 'Org']);
        foreach ($logos as $field => $value) {
            $DB->set_field('theme_boost_union_flavours', $field, $value, ['id' => $flavour->id]);
        }

        return $DB->get_record('theme_boost_union_flavours', ['id' => $flavour->id], '*', MUST_EXIST);
    }

    /**
     * A flavour row under an id no other test of the process has asked Boost Union about.
     *
     * Boost Union's reader for the SCSS generation keeps a flavour by its id for the whole process, and a reset hands the
     * ids out again: a row made by the generator would answer what an earlier test stored under the same id.
     *
     * @param int $id The id.
     * @param array $logos The logo fields to store, by name.
     * @return int The id.
     */
    private function compiled_flavour(int $id, array $logos): int {
        global $DB;

        $row = $logos + ['id' => $id, 'title' => 'Look', 'sort' => 1];
        $DB->insert_record_raw('theme_boost_union_flavours', $row, false, false, true);

        return $id;
    }

    /**
     * No dark file, no address; the dark file with its light partner, an absolute one on Boost Union's own route.
     *
     * The size is the one Boost Union's renderer asks for by default, so the page's second image and this background are
     * one download; a vector image gets the segment Boost Union's route reads as "do not resize".
     *
     * @return void
     */
    public function test_the_address_needs_the_dark_file(): void {
        $this->resetAfterTest();
        set_config('logo', '/light.png', 'theme_boost_union');
        set_config('logocompact', '/lightcompact.png', 'theme_boost_union');

        $this->assertNull(darklogo::url(), 'No dark file.');

        $this->all_logos();
        $base = 'https://www.example.com/moodle/pluginfile.php/' . \core\context\system::instance()->id . '/theme_boost_union/';
        $revision = theme_get_revision();
        $this->assertSame("{$base}logocompactdarkmode/300x300/{$revision}/darkcompact.png", darklogo::url());

        set_config(darklogo::COMPACT, '/darkcompact.svg', 'theme_boost_union');
        $this->assertSame("{$base}logocompactdarkmode/1/{$revision}/darkcompact.svg", darklogo::url());
    }

    /**
     * The theme's retired settings paint nothing: a value left behind by another door is not an address.
     *
     * @return void
     */
    public function test_a_retired_setting_is_not_a_dark_logo(): void {
        $this->resetAfterTest();
        set_config('logo', '/light.png', 'theme_boost_union');
        set_config('logocompact', '/lightcompact.png', 'theme_boost_union');
        set_config('logodark', '/dark.png', 'theme_dimensions');
        set_config('logocompactdark', '/darkcompact.png', 'theme_dimensions');

        $this->assertSame('', darklogo::scss());
        $this->assertSame([], darklogo::body_classes(null));

        $this->all_logos();
        $this->assertSame(['dimensions-darklogo-compact'], darklogo::body_classes(null), 'Control: Boost Union\'s dark file is.');
    }

    /**
     * A dark file without Boost Union's light partner is not used: the page shows what Boost Union shows.
     *
     * The partner is the compact logo, not the full one, which stays set throughout.
     *
     * @return void
     */
    public function test_the_address_needs_the_light_partner(): void {
        $this->resetAfterTest();
        $this->all_logos();
        unset_config('logocompact', 'theme_boost_union');

        $this->assertNull(darklogo::url(), 'The compact logo is not set.');

        set_config('logocompact', '/lightcompact.png', 'theme_boost_union');
        $this->assertNotNull(darklogo::url(), 'Control: with the compact logo.');
    }

    /**
     * A flavour's dark file has an address on the flavour's own route, and only beside the flavour's own compact logo.
     *
     * Boost Union's "same level" rule: a flavour's dark file beside the site's light logo is not shown, so it is not
     * painted either.
     *
     * @return void
     */
    public function test_a_flavours_address_needs_both_of_its_files(): void {
        $this->resetAfterTest();
        $this->all_logos();

        $this->assertNull(darklogo::flavour_url($this->flavour([])), 'A flavour without logos.');
        $this->assertNull(darklogo::flavour_url($this->flavour(['look_logocompact' => 'org.png'])), 'No dark file.');
        $this->assertNull(
            darklogo::flavour_url($this->flavour(['look_logocompactdarkmode' => 'orgdark.png'])),
            'A dark file without the flavour\'s own compact logo.'
        );

        $both = $this->flavour(['look_logocompact' => 'org.png', 'look_logocompactdarkmode' => 'orgdark.png']);
        $base = 'https://www.example.com/moodle/pluginfile.php/' . \core\context\system::instance()->id . '/theme_boost_union/';
        $revision = theme_get_revision();
        $this->assertSame(
            "{$base}flavours_look_logocompactdarkmode/{$both->id}/300x300/{$revision}/orgdark.png",
            darklogo::flavour_url($both)
        );

        $vector = $this->flavour(['look_logocompact' => 'org.svg', 'look_logocompactdarkmode' => 'orgdark.svg']);
        $this->assertSame(
            "{$base}flavours_look_logocompactdarkmode/{$vector->id}/1/{$revision}/orgdark.svg",
            darklogo::flavour_url($vector)
        );
    }

    /**
     * The addresses are asked of styleurl, and one it refuses is not painted.
     *
     * Core encodes every path segment, so only the site's own address can carry what styleurl refuses; a quote and
     * a parenthesis in it would close url("...") in the stylesheet.
     *
     * @return void
     */
    public function test_an_address_styleurl_refuses_is_not_painted(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->all_logos();
        $flavour = $this->flavour(['look_logocompact' => 'org.png', 'look_logocompactdarkmode' => 'orgdark.png']);

        $this->assertNotNull(darklogo::url(), 'Control: the ordinary site address.');
        $this->assertNotNull(darklogo::flavour_url($flavour), 'Control: the ordinary flavour address.');

        $CFG->wwwroot = "https://www.example.com/a')x";
        $this->assertNull(darklogo::url());
        $this->assertNull(darklogo::flavour_url($flavour));
        $this->assertSame('', darklogo::scss());
        $this->assertSame([], darklogo::body_classes(null));
        $this->assertSame([], darklogo::body_classes($flavour));
    }

    /**
     * A flavour's own compact logo takes the page; a flavour without one, or with a full logo alone, leaves the site's.
     *
     * @return void
     */
    public function test_a_flavours_compact_logo_takes_the_page(): void {
        $this->resetAfterTest();

        $this->assertFalse(darklogo::flavour_logo_in_force(null), 'No flavour applies.');
        $this->assertFalse(darklogo::flavour_logo_in_force($this->flavour([])), 'A flavour without logos.');
        $this->assertFalse(
            darklogo::flavour_logo_in_force($this->flavour(['look_logo' => 'org.png'])),
            'A flavour with a full logo alone: its compact logo is the site\'s.'
        );
        $this->assertTrue(darklogo::flavour_logo_in_force($this->flavour(['look_logocompact' => 'org.png'])));
    }

    /**
     * The body classes follow the logo the page shows: the site's dark file over the site's logo, a flavour's over its own.
     *
     * A flavour with a compact logo of its own never gets the site's dark file, and gets its own with the class that
     * points the rules at it. A flavour's dark file without its own compact logo changes nothing: the page shows the
     * site's logo.
     *
     * @return void
     */
    public function test_the_body_classes_follow_the_logo_the_page_shows(): void {
        $this->resetAfterTest();
        set_config('logo', '/light.png', 'theme_boost_union');
        set_config('logocompact', '/lightcompact.png', 'theme_boost_union');
        $own = $this->flavour(['look_logocompact' => 'org.png']);
        $both = $this->flavour(['look_logocompact' => 'org.png', 'look_logocompactdarkmode' => 'orgdark.png']);
        $darkalone = $this->flavour(['look_logocompactdarkmode' => 'orgdark.png']);
        $flavoured = ['dimensions-darklogo-compact', 'dimensions-darklogo-flavour'];

        $this->assertSame([], darklogo::body_classes(null), 'No dark file.');
        $this->assertSame([], darklogo::body_classes($darkalone), 'No dark file on the level in force, the site\'s.');
        $this->assertSame($flavoured, darklogo::body_classes($both), 'The flavour\'s own pair needs nothing of the site.');

        set_config(darklogo::COMPACT, '/darkcompact.png', 'theme_boost_union');
        $this->assertSame(['dimensions-darklogo-compact'], darklogo::body_classes(null));
        $this->assertSame(['dimensions-darklogo-compact'], darklogo::body_classes($darkalone), 'The site\'s logo is shown.');
        $this->assertSame([], darklogo::body_classes($own), 'The flavour\'s logo is never painted over with the site\'s.');
        $this->assertSame($flavoured, darklogo::body_classes($both));
    }

    /**
     * The extra SCSS declares the site's address on the root, and nothing without one.
     *
     * Asked through the theme's own callback, which is what the compiler calls.
     *
     * @return void
     */
    public function test_the_extra_scss_carries_the_address(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();

        $this->assertStringNotContainsString('--dimensions-logo', theme_dimensions_get_extra_scss($this->theme()));

        $this->all_logos();
        $scss = theme_dimensions_get_extra_scss($this->theme());
        $this->assertStringContainsString('--dimensions-logo-compact-dark-src: url("' . darklogo::url() . '");', $scss);
        $this->assertStringContainsString('--dimensions-logo-compact-dark-shift: ', $scss);
        $this->assertStringContainsString(':root {', $scss);
        $this->assertStringNotContainsString('--dimensions-logo-compact-flavour', $scss, 'No flavour is being compiled.');
        $this->assertStringNotContainsString('--dimensions-logo-dark', $scss, 'The full logo has no variant.');
    }

    /**
     * A flavour's sheet carries the flavour's address under a name of its own, beside the site's; no other sheet does.
     *
     * The flavour is the one Boost Union's flavours/styles.php names for the compilation. Its address is never written
     * under the site's name: a page of that flavour served another sheet must find nothing to paint.
     *
     * @return void
     */
    public function test_a_flavours_sheet_carries_the_flavours_address(): void {
        $this->resetAfterTest();
        $this->all_logos();
        $site = '--dimensions-logo-compact-dark-src: url("' . darklogo::url() . '");';
        $both = $this->compiled_flavour(990000101, ['look_logocompact' => 'org.png', 'look_logocompactdarkmode' => 'orgdark.png']);
        $own = $this->compiled_flavour(990000102, ['look_logocompact' => 'org.png']);
        $darkalone = $this->compiled_flavour(990000103, ['look_logocompactdarkmode' => 'orgdark.png']);
        $address = darklogo::flavour_url(
            (object) ['id' => $both, 'look_logocompact' => 'org.png', 'look_logocompactdarkmode' => 'orgdark.png']
        );
        $this->assertNotNull($address, 'Precondition: the flavour has an address.');

        $this->assertStringNotContainsString('-flavour-', darklogo::scss(), 'The site\'s sheet.');

        try {
            $GLOBALS['themeboostunionappliedflavour'] = $both;
            $scss = darklogo::scss();
            $this->assertStringContainsString('--dimensions-logo-compact-flavour-dark-src: url("' . $address . '");', $scss);
            $this->assertStringContainsString('--dimensions-logo-compact-flavour-dark-shift: ', $scss);
            $this->assertStringContainsString($site, $scss, 'The site\'s address keeps its own name.');
            $this->assertSame(1, substr_count($scss, $address), 'The flavour\'s address is written once, under its own name.');

            $GLOBALS['themeboostunionappliedflavour'] = $own;
            $this->assertStringNotContainsString('-flavour-', darklogo::scss(), 'A flavour without a dark file.');
            $GLOBALS['themeboostunionappliedflavour'] = $darkalone;
            $this->assertStringNotContainsString('-flavour-', darklogo::scss(), 'A dark file without the flavour\'s logo.');
            $GLOBALS['themeboostunionappliedflavour'] = 990000104;
            $this->assertStringNotContainsString('-flavour-', darklogo::scss(), 'A flavour deleted since.');
            $this->assertStringContainsString($site, darklogo::scss(), 'Control: such a sheet still carries the site\'s.');
        } finally {
            unset($GLOBALS['themeboostunionappliedflavour']);
        }
    }

    /**
     * The addresses name Boost Union's stored files, as Boost Union's route reads them: size, revision, file name.
     *
     * A send cannot be read in a PHPUnit process (core closes the output buffers and writes headers, which warn), so
     * this is the lookup \theme_boost_union\util\pluginfile::serve_pluginfile() makes on the path the address carries:
     * item 0 for the site's setting, the flavour's id for a flavour's file. The names need encoding, which the route
     * undoes before it looks.
     *
     * @return void
     */
    public function test_the_addresses_name_boost_unions_stored_files(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->all_logos();
        $prefix = strlen($CFG->wwwroot . '/pluginfile.php');

        $file = $this->store('theme_boost_union', darklogo::COMPACT, 'noite café.png');
        set_config(darklogo::COMPACT, '/noite café.png', 'theme_boost_union');
        $path = rawurldecode(substr(darklogo::url(), $prefix));
        [, $contextid, $component, $filearea, $size, $revision, $name] = explode('/', $path);
        $this->assertMatchesRegularExpression('/^\d+x\d+$/', $size);
        $this->assertSame((string) theme_get_revision(), $revision);
        $hash = sha1("/{$contextid}/{$component}/{$filearea}/0/" . clean_param($name, PARAM_FILE));
        $this->assertSame($file->get_pathnamehash(), $hash, 'The site\'s address names its stored file.');

        $flavour = $this->flavour(['look_logocompact' => 'org.png', 'look_logocompactdarkmode' => 'night (1).png']);
        $file = $this->store('theme_boost_union', 'flavours_look_logocompactdarkmode', 'night (1).png', (int) $flavour->id);
        $path = rawurldecode(substr(darklogo::flavour_url($flavour), $prefix));
        [, $contextid, $component, $filearea, $itemid, $size, $revision, $name] = explode('/', $path);
        $this->assertMatchesRegularExpression('/^\d+x\d+$/', $size);
        $this->assertSame((string) theme_get_revision(), $revision);
        $itemid = clean_param($itemid, PARAM_INT);
        $hash = sha1("/{$contextid}/{$component}/{$filearea}/{$itemid}/" . clean_param($name, PARAM_FILE));
        $this->assertSame($file->get_pathnamehash(), $hash, 'The flavour\'s address names its stored file.');
    }

    /**
     * The theme's file route no longer serves the two retired areas, whatever they still hold.
     *
     * The callback is asked as core asks it. A request it does not recognise falls to the landing page's route, whose
     * refusal ends the process, so the person asking owes the site a policy: that route sends them to it before it looks
     * at the file, and the setting route never does. What it then answers for the stored file is asked of its resolver.
     *
     * @return void
     */
    public function test_the_retired_areas_are_not_served(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();
        $system = \core\context\system::instance();
        $CFG->sitepolicy = 'https://policy.example/';

        foreach (['logodark', 'logocompactdark'] as $area) {
            $args = [(string) theme_get_revision(), 'dark.png'];
            $this->setUser($this->getDataGenerator()->create_user());
            $GLOBALS['PAGE'] = new \moodle_page();
            $code = '';
            try {
                theme_dimensions_pluginfile(get_site(), null, $system, $area, $args, false);
            } catch (\moodle_exception $e) {
                $code = $e->errorcode;
            }
            $this->assertSame('redirecterrordetected', $code, "The {$area} area reached the landing page's route.");

            $this->assertNotNull($this->store('theme_dimensions', $area, 'dark.png'), 'Precondition: the file is there.');
            $this->assertNull(landing\publicfiles::resolve($system, $area, $args), "The {$area} area is refused there.");
        }
    }
}
