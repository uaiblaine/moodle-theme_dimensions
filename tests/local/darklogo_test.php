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
 * Tests for the logo variants for dark surfaces: the address, the logo in force, the stylesheet and the retired file route.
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
     * Store a small picture in the system context, in an area a theme setting keeps its file in.
     *
     * @param string $component The theme's component.
     * @param string $filearea The file area.
     * @param string $filename The file's name.
     * @return \stored_file
     */
    private function store(string $component, string $filearea, string $filename): \stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => \core\context\system::instance()->id,
            'component' => $component,
            'filearea' => $filearea,
            'itemid' => 0,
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
     * @param array $logos The look_logo and look_logocompact values to store.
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

        $this->assertNull(darklogo::url(darklogo::COMPACT), 'No dark file.');
        $this->assertNull(darklogo::url(darklogo::FULL), 'No dark file.');

        $this->all_logos();
        $base = 'https://www.example.com/moodle/pluginfile.php/' . \core\context\system::instance()->id . '/theme_boost_union/';
        $revision = theme_get_revision();
        $this->assertSame("{$base}logocompactdarkmode/300x300/{$revision}/darkcompact.png", darklogo::url(darklogo::COMPACT));
        $this->assertSame("{$base}logodarkmode/0x200/{$revision}/dark.png", darklogo::url(darklogo::FULL));

        set_config(darklogo::COMPACT, '/darkcompact.svg', 'theme_boost_union');
        $this->assertSame("{$base}logocompactdarkmode/1/{$revision}/darkcompact.svg", darklogo::url(darklogo::COMPACT));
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
        $this->assertCount(2, darklogo::body_classes(null), 'Control: Boost Union\'s dark files are.');
    }

    /**
     * A dark file without Boost Union's light partner is not used: the page shows what Boost Union shows.
     *
     * Each variant is paired with its own partner, so the other variant is the control in the same site.
     *
     * @return void
     */
    public function test_the_address_needs_the_light_partner(): void {
        $this->resetAfterTest();
        set_config('logo', '/light.png', 'theme_boost_union');
        unset_config('logocompact', 'theme_boost_union');
        set_config(darklogo::FULL, '/dark.png', 'theme_boost_union');
        set_config(darklogo::COMPACT, '/darkcompact.png', 'theme_boost_union');

        $this->assertNull(darklogo::url(darklogo::COMPACT), 'The compact logo is not set.');
        $this->assertNotNull(darklogo::url(darklogo::FULL), 'Control: the full logo is.');
    }

    /**
     * The address is asked of styleurl, and one it refuses is not painted.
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

        $this->assertNotNull(darklogo::url(darklogo::COMPACT), 'Control: the ordinary site address.');

        $CFG->wwwroot = "https://www.example.com/a')x";
        $this->assertNull(darklogo::url(darklogo::COMPACT));
        $this->assertNull(darklogo::url(darklogo::FULL));
        $this->assertSame('', darklogo::scss());
    }

    /**
     * A flavour's own logo is in force where it applies, variant by variant; without a flavour the site's is.
     *
     * @return void
     */
    public function test_a_flavours_own_logo_wins_variant_by_variant(): void {
        $this->resetAfterTest();

        $this->assertTrue(darklogo::site_logo_in_force(darklogo::COMPACT, null), 'No flavour applies.');
        $this->assertTrue(darklogo::site_logo_in_force(darklogo::FULL, null));

        $plain = $this->flavour([]);
        $this->assertTrue(darklogo::site_logo_in_force(darklogo::COMPACT, $plain), 'A flavour without logos.');
        $this->assertTrue(darklogo::site_logo_in_force(darklogo::FULL, $plain));

        $compact = $this->flavour(['look_logocompact' => 'org.png']);
        $this->assertFalse(darklogo::site_logo_in_force(darklogo::COMPACT, $compact));
        $this->assertTrue(darklogo::site_logo_in_force(darklogo::FULL, $compact), 'Control: its full logo is the site\'s.');

        $full = $this->flavour(['look_logo' => 'org.png']);
        $this->assertFalse(darklogo::site_logo_in_force(darklogo::FULL, $full));
        $this->assertTrue(darklogo::site_logo_in_force(darklogo::COMPACT, $full), 'Control: its compact logo is the site\'s.');
    }

    /**
     * The body classes join the two facts: an address, and the site's logo in force.
     *
     * @return void
     */
    public function test_the_body_classes_need_the_file_and_the_sites_logo(): void {
        $this->resetAfterTest();
        set_config('logo', '/light.png', 'theme_boost_union');
        set_config('logocompact', '/lightcompact.png', 'theme_boost_union');

        $this->assertSame([], darklogo::body_classes(null), 'No dark file.');

        set_config(darklogo::FULL, '/dark.png', 'theme_boost_union');
        set_config(darklogo::COMPACT, '/darkcompact.png', 'theme_boost_union');
        $this->assertSame(
            ['dimensions-darklogo-full', 'dimensions-darklogo-compact'],
            darklogo::body_classes(null)
        );

        $flavour = $this->flavour(['look_logocompact' => 'org.png']);
        $this->assertSame(['dimensions-darklogo-full'], darklogo::body_classes($flavour));
    }

    /**
     * The extra SCSS declares each available variant's address on the root, and nothing without one.
     *
     * Asked through the theme's own callback, which is what the compiler calls.
     *
     * @return void
     */
    public function test_the_extra_scss_carries_the_addresses(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();

        $this->assertStringNotContainsString('--dimensions-logo', theme_dimensions_get_extra_scss($this->theme()));

        $this->all_logos();
        $scss = theme_dimensions_get_extra_scss($this->theme());
        $compact = darklogo::url(darklogo::COMPACT);
        $full = darklogo::url(darklogo::FULL);
        $this->assertStringContainsString('--dimensions-logo-compact-dark-src: url("' . $compact . '");', $scss);
        $this->assertStringContainsString('--dimensions-logo-compact-dark-shift: ', $scss);
        $this->assertStringContainsString('--dimensions-logo-dark-src: url("' . $full . '");', $scss);
        $this->assertStringContainsString('--dimensions-logo-dark-shift: ', $scss);
        $this->assertStringContainsString(':root {', $scss);

        // One variant alone: the other one's two properties are absent.
        unset_config('logo', 'theme_boost_union');
        $scss = theme_dimensions_get_extra_scss($this->theme());
        $this->assertStringContainsString('--dimensions-logo-compact-dark-src', $scss);
        $this->assertStringNotContainsString('--dimensions-logo-dark-src', $scss);
        $this->assertStringNotContainsString('--dimensions-logo-dark-shift', $scss);
    }

    /**
     * The address names Boost Union's stored file, as Boost Union's route reads it: size, revision, file name.
     *
     * A send cannot be read in a PHPUnit process (core closes the output buffers and writes headers, which warn), so
     * this is the lookup \theme_boost_union\util\pluginfile::serve_pluginfile() makes on the path the address carries. The
     * name needs encoding, which the route undoes before it looks.
     *
     * @return void
     */
    public function test_the_address_names_boost_unions_stored_file(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->all_logos();

        foreach ([darklogo::FULL => 'night (1).png', darklogo::COMPACT => 'noite café.png'] as $variant => $filename) {
            $file = $this->store('theme_boost_union', $variant, $filename);
            set_config($variant, '/' . $filename, 'theme_boost_union');

            $path = rawurldecode(substr(darklogo::url($variant), strlen($CFG->wwwroot . '/pluginfile.php')));
            [, $contextid, $component, $filearea, $size, $revision, $name] = explode('/', $path);
            $this->assertMatchesRegularExpression('/^\d+x\d+$/', $size);
            $this->assertSame((string) theme_get_revision(), $revision);
            $hash = sha1("/{$contextid}/{$component}/{$filearea}/0/" . clean_param($name, PARAM_FILE));
            $this->assertSame($file->get_pathnamehash(), $hash, "The {$variant} address names its stored file.");
        }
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
