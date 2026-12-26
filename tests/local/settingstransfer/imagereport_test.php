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
 * Theme Dimensions - Tests for the report of unoptimised images on the export page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\category\branding as categorybranding;
use theme_dimensions\local\settingstransfer\records\branding;
use theme_dimensions\local\settingstransfer\records\flavours;
use theme_dimensions\output\settingstransfer_page;

/**
 * Each rule of the image report fires one step above its limit and not at it; the report reads the export's own files,
 * hides a category's branding from a user who may not edit it, and points at the page, flavour and category where each
 * file is changed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(imagereport::class)]
#[CoversClass(exporter::class)]
#[CoversClass(records::class)]
#[CoversClass(flavours::class)]
#[CoversClass(branding::class)]
#[CoversClass(catalogue::class)]
#[CoversClass(settingstransfer_page::class)]
final class imagereport_test extends \advanced_testcase {
    /**
     * Log in as the administrator over a fresh admin tree.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->as(get_admin());
    }

    /**
     * Log in as a user and build the admin tree as that user sees it.
     *
     * @param \stdClass $user The user.
     * @return void
     */
    private function as(\stdClass $user): void {
        $this->setUser($user);
        admin_get_root(true);
    }

    /**
     * Each rule at its limit and one step above it, and each role rule beside the same file with no role.
     *
     * @param string $mimetype The MIME type.
     * @param int $bytes The size.
     * @param array|null $info The pixel size.
     * @param string $role The role.
     * @param array $expected The problem codes expected.
     * @return void
     */
    #[DataProvider('rules_provider')]
    public function test_each_rule_fires_above_its_limit(
        string $mimetype,
        int $bytes,
        ?array $info,
        string $role,
        array $expected
    ): void {
        $codes = array_column(imagereport::problems($mimetype, $bytes, $info, $role), 'code');
        $this->assertSame($expected, $codes);
    }

    /**
     * The rules' cases.
     *
     * @return array Cases.
     */
    public static function rules_provider(): array {
        $other = imagereport::ROLE_OTHER;
        $favicon = imagereport::ROLE_FAVICON;
        $logo = imagereport::ROLE_LOGO;
        $small = ['width' => 100, 'height' => 100];
        $logowide = ['width' => imagereport::LOGO_SIDE + 1, 'height' => 10];
        $png = 'image/png';
        return [
            'raster at its bytes' => [$png, imagereport::RASTER_BYTES, $small, $other, []],
            'raster above its bytes' => [$png, imagereport::RASTER_BYTES + 1, $small, $other, [imagereport::HEAVY]],
            'raster at its side' => ['image/jpeg', 10, ['width' => imagereport::RASTER_SIDE, 'height' => 10], $other, []],
            'raster above its side' => [
                'image/webp', 10, ['width' => 10, 'height' => imagereport::RASTER_SIDE + 1], $other, [imagereport::WIDE],
            ],
            'svg at its bytes' => [imagereport::SVG, imagereport::SVG_BYTES, null, $other, []],
            'svg above its bytes' => [imagereport::SVG, imagereport::SVG_BYTES + 1, null, $other, [imagereport::HEAVY]],
            'svg has no pixel rule' => [imagereport::SVG, 10, ['width' => 9000, 'height' => 9000], $other, []],
            'bmp' => ['image/bmp', 10, null, $other, [imagereport::FORMAT]],
            'tiff' => ['image/tiff', 10, null, $other, [imagereport::FORMAT]],
            'any file at the entry cap' => ['font/woff2', format::MAX_ZIP_ENTRY, null, $other, []],
            'any file above the entry cap' => [
                'font/woff2', format::MAX_ZIP_ENTRY + 1, null, $other, [imagereport::NOTEXPORTED],
            ],
            'favicon at its bytes' => [$png, imagereport::FAVICON_BYTES, $small, $favicon, []],
            'favicon above its bytes' => [$png, imagereport::FAVICON_BYTES + 1, $small, $favicon, [imagereport::HEAVY]],
            'control: the same bytes with no role' => [$png, imagereport::FAVICON_BYTES + 1, $small, $other, []],
            'favicon at its side' => [$png, 10, ['width' => 512, 'height' => 512], $favicon, []],
            'favicon above its side' => [$png, 10, ['width' => 513, 'height' => 513], $favicon, [imagereport::WIDE]],
            'control: the same side with no role' => [$png, 10, ['width' => 513, 'height' => 513], $other, []],
            'favicon not square' => [$png, 10, ['width' => 64, 'height' => 63], $favicon, [imagereport::NOTSQUARE]],
            'control: not square with no role' => [$png, 10, ['width' => 64, 'height' => 63], $other, []],
            'logo at its bytes' => [$png, imagereport::LOGO_BYTES, $small, $logo, []],
            'logo above its bytes' => [$png, imagereport::LOGO_BYTES + 1, $small, $logo, [imagereport::HEAVY]],
            'logo at its side' => [$png, 10, ['width' => imagereport::LOGO_SIDE, 'height' => 10], $logo, []],
            'logo above its side' => [$png, 10, $logowide, $logo, [imagereport::WIDE]],
            'control: the logo side with no role' => [$png, 10, $logowide, $other, []],
            'an svg logo takes the smaller limit' => [
                imagereport::SVG, imagereport::SVG_BYTES + 1, null, $logo, [imagereport::HEAVY],
            ],
        ];
    }

    /**
     * A PNG of a size, drawn by GD.
     *
     * @param int $width The width.
     * @param int $height The height.
     * @return string The bytes.
     */
    private static function png(int $width, int $height): string {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);
        return (string) ob_get_clean();
    }

    /**
     * Store a file.
     *
     * @param int $contextid The context.
     * @param string $component The component.
     * @param string $area The area.
     * @param int $itemid The item.
     * @param string $filename The name.
     * @param string $bytes The bytes.
     * @return \stored_file The file.
     */
    private function store(int $contextid, string $component, string $area, int $itemid, string $filename, string $bytes) {
        return get_file_storage()->create_file_from_string([
            'contextid' => $contextid,
            'component' => $component,
            'filearea' => $area,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ], $bytes);
    }

    /**
     * A site with a heavy Boost Union logo, a flavour with a wide logo and a category with a heavy cover.
     *
     * @param string $flavourtitle The flavour's title.
     * @return array 'flavour' => row, 'category' => category.
     */
    private function site(string $flavourtitle = 'Harbour'): array {
        $system = \context_system::instance()->id;
        $this->store($system, 'theme_boost_union', 'logo', 0, 'logo.png', self::png(2000, 100));
        set_config('logo', '/logo.png', 'theme_boost_union');

        $flavour = $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_flavour([
            'title' => $flavourtitle,
        ]);
        $logo = self::png(1500, 40);
        $this->store($system, 'theme_boost_union', 'flavours_look_logo', (int) $flavour->id, 'flavourlogo.png', $logo);

        $category = $this->getDataGenerator()->create_category(['name' => 'Engineering', 'idnumber' => 'eng']);
        categorybranding::save((int) $category->id, (object) [
            'tagline' => 'Build',
            'layout' => 'solid',
            'overlay' => 78,
            'defaultsort' => '',
        ]);
        $context = \core\context\coursecat::instance((int) $category->id)->id;
        $cover = self::png(10, 10) . str_repeat("\0", imagereport::RASTER_BYTES);
        $this->store($context, 'theme_dimensions', categorybranding::AREA_COVER, 0, 'cover.png', $cover);
        return ['flavour' => $flavour, 'category' => $category];
    }

    /**
     * A row of the report, by its entry name's prefix.
     *
     * @param array $report The report.
     * @param string $prefix The prefix.
     * @return array|null The row.
     */
    private function row(array $report, string $prefix): ?array {
        foreach ($report['rows'] as $row) {
            if (str_starts_with($row['path'], $prefix)) {
                return $row;
            }
        }
        return null;
    }

    /**
     * The report reads exactly the files the export packs.
     *
     * @return void
     */
    public function test_the_population_is_the_exports_files(): void {
        $this->site();
        $report = imagereport::build(catalogue::for_user());
        $built = exporter::build(catalogue::for_user(), format::COMPONENTS);
        $population = $report['population'];
        $packed = array_keys($built['files']);
        sort($population);
        sort($packed);
        $this->assertSame($packed, $population);
        $this->assertCount(3, $report['rows'], 'Control: the three heavy or wide images are flagged.');
        $this->assertSame(3, $report['flagged']);
        $this->assertSame(3, $report['total']);
    }

    /**
     * Boost Union's dark mode logos (2026100517), the site's two and a flavour's two, are logos to the report: held to
     * the logo's width, and shown from the route that reads a size before the revision.
     *
     * The picture is wider than a logo may be and narrower than any other image may be, so only the role flags it: the
     * control is the same picture as Boost Union's page background, which is in the export and not in the report.
     *
     * @return void
     */
    public function test_boost_unions_dark_mode_logos_are_held_as_logos(): void {
        $system = \context_system::instance()->id;
        $wide = self::png(imagereport::LOGO_SIDE + 1, 10);
        foreach (['logodarkmode', 'logocompactdarkmode', 'backgroundimage'] as $area) {
            $this->store($system, 'theme_boost_union', $area, 0, $area . '.png', $wide);
            set_config($area, '/' . $area . '.png', 'theme_boost_union');
        }
        $flavour = $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_flavour(['title' => 'Night']);
        foreach (['flavours_look_logodarkmode', 'flavours_look_logocompactdarkmode'] as $area) {
            $this->store($system, 'theme_boost_union', $area, (int) $flavour->id, $area . '.png', $wide);
        }

        $report = imagereport::build(catalogue::for_user());
        $background = array_filter(
            $report['population'],
            static fn(string $path): bool => str_starts_with($path, 'files/theme_boost_union/backgroundimage/')
        );
        $this->assertCount(1, $background, 'Control: the page background is in the export.');
        $this->assertNull($this->row($report, 'files/theme_boost_union/backgroundimage/'), 'Control: and is not flagged.');

        foreach (['logodarkmode', 'logocompactdarkmode'] as $area) {
            $row = $this->row($report, 'files/theme_boost_union/' . $area . '/');
            $this->assertNotNull($row, 'The site\'s ' . $area . ' is held to the logo\'s width.');
            // The order Boost Union's file callback reads for these areas: size, revision, file name.
            $this->assertMatchesRegularExpression(
                '~/pluginfile\.php/' . $system . '/theme_boost_union/' . $area . '/0x0/\d+/' . $area . '\.png$~',
                $row['imageurl']
            );
        }
        foreach (['flavours_look_logodarkmode', 'flavours_look_logocompactdarkmode'] as $area) {
            $rows = array_values(array_filter(
                $report['rows'],
                static fn(array $row): bool => str_contains($row['path'], '/' . $area . '/')
            ));
            $this->assertCount(1, $rows, 'The flavour\'s ' . $area . ' is held to the logo\'s width.');
            $this->assertMatchesRegularExpression(
                '~/theme_boost_union/' . $area . '/' . (int) $flavour->id . '/0x0/\d+/' . $area . '\.png$~',
                $rows[0]['imageurl']
            );
            $light = $area === 'flavours_look_logodarkmode' ? 'logosetting' : 'logocompactsetting';
            $title = \theme_boost_union\util\settings::get_setting_darkmode_title($light);
            $this->assertNotSame(get_string($light, 'theme_boost_union'), $title, 'Precondition: the two titles differ.');
            $this->assertStringEndsWith(': ' . $title, $rows[0]['where'], 'The area is named as the flavour form names it.');
        }
    }

    /**
     * A category's branding is reported only to a user who may edit that category, as it is exported.
     *
     * @return void
     */
    public function test_a_branding_row_is_hidden_from_a_manager_of_another_category(): void {
        ['category' => $category] = $this->site();
        $other = $this->getDataGenerator()->create_category(['name' => 'Law']);
        $system = \context_system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('theme/boost_union:configure', CAP_ALLOW, $roleid, $system->id);
        assign_capability('moodle/tag:manage', CAP_ALLOW, $roleid, $system->id);
        $managerrole = $this->getDataGenerator()->create_role();
        assign_capability('moodle/category:manage', CAP_ALLOW, $managerrole, $system->id);

        $stranger = $this->getDataGenerator()->create_user();
        role_assign($roleid, (int) $stranger->id, $system->id);
        role_assign($managerrole, (int) $stranger->id, \core\context\coursecat::instance((int) $other->id)->id);
        $owner = $this->getDataGenerator()->create_user();
        role_assign($roleid, (int) $owner->id, $system->id);
        role_assign($managerrole, (int) $owner->id, \core\context\coursecat::instance((int) $category->id)->id);
        accesslib_clear_all_caches_for_unit_testing();

        $this->as($stranger);
        $report = imagereport::build(catalogue::for_user());
        $this->assertNull($this->row($report, 'files/records/' . branding::name() . '/'));
        $this->assertNotNull($this->row($report, 'files/records/' . flavours::name() . '/'), 'Control: the report is drawn.');

        $this->as($owner);
        $report = imagereport::build(catalogue::for_user());
        $this->assertNotNull($this->row($report, 'files/records/' . branding::name() . '/'), 'Control: its manager sees it.');
    }

    /**
     * Each row points at the page, the flavour and the category where its file is changed, and at the file itself.
     *
     * @return void
     */
    public function test_the_addresses_point_where_each_file_is_changed(): void {
        ['flavour' => $flavour, 'category' => $category] = $this->site();
        $report = imagereport::build(catalogue::for_user());
        $entry = catalogue::for_user()->entry('theme_boost_union/logo');
        $this->assertNotSame('', $entry['tab'], 'Boost Union shows its logo on a tab.');

        $setting = $this->row($report, 'files/theme_boost_union/logo/');
        $expected = new \core\url('/admin/settings.php', ['section' => $entry['section']], $entry['tab']);
        $this->assertSame($expected->out(false), $setting['editurl']);
        $this->assertStringContainsString('/theme_boost_union/logo/0x0/', $setting['imageurl']);
        $this->assertStringEndsWith('/logo.png', $setting['imageurl']);
        $this->assertSame([imagereport::WIDE], array_column(
            imagereport::problems('image/png', 10, ['width' => 2000, 'height' => 100], imagereport::ROLE_LOGO),
            'code'
        ));

        $row = $this->row($report, 'files/records/' . flavours::name() . '/');
        $expected = new \core\url('/theme/boost_union/flavours/edit.php', ['action' => 'edit', 'id' => (int) $flavour->id]);
        $this->assertSame($expected->out(false), $row['editurl']);
        $this->assertSame('Harbour', $row['owner']);
        $this->assertStringContainsString('/flavours_look_logo/' . (int) $flavour->id . '/0x0/', $row['imageurl']);

        $row = $this->row($report, 'files/records/' . branding::name() . '/');
        $expected = new \core\url('/theme/dimensions/categoryhero.php', ['id' => (int) $category->id]);
        $this->assertSame($expected->out(false), $row['editurl']);
        $this->assertStringContainsString(
            '/theme_dimensions/' . categorybranding::AREA_COVER . '/' . (int) $category->id . '/',
            $row['imageurl']
        );
    }

    /**
     * The rendered report escapes a hostile name once; the file API keeps markup characters out of file names, so the
     * hostile value is the flavour's title, which names the row.
     *
     * @return void
     */
    public function test_the_rendered_report_escapes_a_hostile_name(): void {
        global $PAGE;

        $this->site('<script>alert(1)</script> & co');
        $html = $PAGE->get_renderer('core')->render_from_template(
            'theme_dimensions/settingstransfer_images',
            settingstransfer_page::images()
        );
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; &amp; co', $html);
        $this->assertStringContainsString('flavourlogo.png', $html, 'Control: the row is drawn.');
        $this->assertStringContainsString(get_string('settingstransfer_img_count', 'theme_dimensions', (object) [
            'flagged' => 3,
            'total' => 3,
        ]), $html);
    }

    /**
     * With nothing flagged the count line is the empty state, and no table is drawn.
     *
     * @return void
     */
    public function test_nothing_flagged_is_the_empty_state(): void {
        global $PAGE;

        $system = \context_system::instance()->id;
        $this->store($system, 'theme_boost_union', 'logo', 0, 'logo.png', self::png(200, 50));
        set_config('logo', '/logo.png', 'theme_boost_union');
        $images = settingstransfer_page::images();
        $this->assertFalse($images['hasrows']);
        $html = $PAGE->get_renderer('core')->render_from_template('theme_dimensions/settingstransfer_images', $images);
        $this->assertStringContainsString(get_string('settingstransfer_img_none', 'theme_dimensions', 1), $html);
        $this->assertStringNotContainsString('<table', $html);
    }
}
