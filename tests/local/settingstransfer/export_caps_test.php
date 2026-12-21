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
 * Theme Dimensions - Tests for the caps an export checks
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * An export an import would refuse is refused when it is built, with the import's own reason, beside a control one
 * step under the cap that is written.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(exporter::class)]
#[CoversClass(format::class)]
final class export_caps_test extends \advanced_testcase {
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
        $this->setAdminUser();
        admin_get_root(true);
    }

    /**
     * A smart menu with more items than an import reads is refused by the export; one item fewer is exported.
     *
     * @return void
     */
    public function test_a_menu_over_the_item_cap_is_not_exported(): void {
        global $DB;

        $menu = $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_smartmenu([
            'title' => 'Crowded',
            'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_MAIN],
        ]);
        for ($n = 1; $n <= format::MAX_MENU_ITEMS + 1; $n++) {
            $DB->insert_record('theme_boost_union_menuitems', (object) [
                'menu' => (int) $menu->id,
                'title' => 'Item ' . $n,
                'type' => \theme_boost_union\smartmenu\smartmenu_item::TYPESTATIC,
                'url' => 'https://example.com/' . $n,
                'mode' => \theme_boost_union\smartmenu\smartmenu_item::MODE_INLINE,
                'sortorder' => $n,
                'visible' => 1,
                'byadmin' => 0,
            ]);
        }

        try {
            exporter::build(catalogue::for_user(), format::COMPONENTS);
            $this->fail('An export an import would refuse must not be built.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_toomanyrecords', $e->errorcode);
        }

        $last = $DB->get_field('theme_boost_union_menuitems', 'MAX(id)', ['menu' => (int) $menu->id]);
        $DB->delete_records('theme_boost_union_menuitems', ['id' => $last]);
        $built = exporter::build(catalogue::for_user(), format::COMPONENTS);
        $menus = $built['document']['records']['theme_boost_union_menus'];
        $this->assertCount(format::MAX_MENU_ITEMS, $menus[0]['items'], 'Control: at the cap the export is built.');
    }

    /**
     * Every cap the import's reader counts refuses the document an export would write; the control one step under it
     * passes.
     *
     * @param string $cap The cap, for the message.
     * @param array $over The document's parts over the cap.
     * @param array $under The same parts one step under it.
     * @param string $errorcode The import's reason.
     * @return void
     */
    #[DataProvider('caps_provider')]
    public function test_every_cap_of_the_reader_holds_for_an_export(
        string $cap,
        array $over,
        array $under,
        string $errorcode
    ): void {
        try {
            exporter::check_document($this->document($over), true);
            $this->fail($cap . ': a document over the cap must be refused.');
        } catch (refused $e) {
            $this->assertSame($errorcode, $e->errorcode, $cap);
        }
        exporter::check_document($this->document($under), true);
        $this->assertTrue(true, $cap . ': control, one step under the cap is accepted.');
    }

    /**
     * The caps: tables, records of a table, items of a menu, items in all, manifest entries, settings.
     *
     * @return array Cases.
     */
    public static function caps_provider(): array {
        $tables = fn(int $count): array => ['records' => array_fill_keys(
            array_map(fn($n) => 'table' . $n, range(1, $count)),
            []
        )];
        $records = fn(int $count): array => ['records' => [
            'theme_boost_union_flavours' => array_fill(0, $count, ['title' => 'x']),
        ]];
        $items = fn(int $count): array => ['records' => ['theme_boost_union_menus' => [
            ['title' => 'm', 'items' => array_fill(0, $count, ['title' => 'i'])],
        ]]];
        $allitems = function (int $count): array {
            $menus = array_fill(0, intdiv($count, format::MAX_MENU_ITEMS), [
                'title' => 'm',
                'items' => array_fill(0, format::MAX_MENU_ITEMS, ['title' => 'i']),
            ]);
            $menus[] = ['title' => 'last', 'items' => array_fill(0, $count % format::MAX_MENU_ITEMS, ['title' => 'i'])];
            return ['records' => ['theme_boost_union_menus' => $menus]];
        };
        $entry = fn(int $n): array => [
            'path' => 'files/x/' . $n,
            'filepath' => '/',
            'filename' => 'f' . $n . '.png',
            'mimetype' => 'image/png',
            'sha1' => str_repeat('a', 40),
            'size' => 1,
        ];
        $entries = fn(int $count): array => ['files' => ['theme_boost_union/logo' => array_map($entry, range(1, $count))]];
        $settings = fn(int $count): array => ['settings' => ['theme_boost_union' => array_fill_keys(
            array_map(fn($n) => 's' . $n, range(1, $count)),
            '1'
        )]];
        return [
            'tables' => [
                'tables',
                $tables(format::MAX_TABLES + 1),
                $tables(format::MAX_TABLES),
                'settingstransfer_err_toomanyrecords',
            ],
            'records' => [
                'records',
                $records(format::MAX_RECORDS + 1),
                $records(format::MAX_RECORDS),
                'settingstransfer_err_toomanyrecords',
            ],
            'items of a menu' => [
                'items of a menu',
                $items(format::MAX_MENU_ITEMS + 1),
                $items(format::MAX_MENU_ITEMS),
                'settingstransfer_err_toomanyrecords',
            ],
            'items in all' => [
                'items in all',
                $allitems(format::MAX_ITEMS + 1),
                $allitems(format::MAX_ITEMS),
                'settingstransfer_err_toomanyrecords',
            ],
            'entries' => [
                'entries',
                $entries(format::MAX_ZIP_ENTRIES + 1),
                $entries(format::MAX_ZIP_ENTRIES),
                'settingstransfer_err_toomanyentries',
            ],
            'settings' => [
                'settings',
                $settings(format::MAX_SETTINGS + 1),
                $settings(format::MAX_SETTINGS),
                'settingstransfer_err_toomany',
            ],
        ];
    }

    /**
     * What a stored file of a given size looks like to check_caps(), which reads nothing else of it.
     *
     * @param int $size The size in bytes.
     * @return object The stand-in.
     */
    private function sized(int $size): object {
        return new class ($size) {
            /** @var int The size. */
            private int $size;

            /**
             * Remember the size.
             *
             * @param int $size The size in bytes.
             */
            public function __construct(int $size) {
                $this->size = $size;
            }

            /**
             * The size.
             *
             * @return int
             */
            public function get_filesize(): int {
                return $this->size;
            }
        };
    }

    /**
     * The files of an export are refused for each cap an import reads: the count (the manifest is one entry too), one
     * entry, and the sum; each beside a control one step under it.
     *
     * @return void
     */
    public function test_the_files_of_an_export_are_checked_against_the_caps_of_an_import(): void {
        $few = array_fill(0, format::MAX_ZIP_ENTRIES - 1, $this->sized(1));
        exporter::check_caps($few);
        $this->assertTrue(true, 'Control: the entries and the manifest fill the cap.');
        try {
            exporter::check_caps(array_fill(0, format::MAX_ZIP_ENTRIES, $this->sized(1)));
            $this->fail('One entry too many must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_toomanyentries', $e->errorcode);
        }

        exporter::check_caps([$this->sized(format::MAX_ZIP_ENTRY)]);
        try {
            exporter::check_caps([$this->sized(format::MAX_ZIP_ENTRY + 1)]);
            $this->fail('An entry over its cap must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_toolarge', $e->errorcode);
        }

        $per = format::MAX_ZIP_ENTRY;
        $fits = intdiv(format::MAX_ZIP_TOTAL, $per);
        exporter::check_caps(array_fill(0, $fits, $this->sized($per)));
        try {
            exporter::check_caps(array_fill(0, $fits + 1, $this->sized($per)));
            $this->fail('Entries summing over the total cap must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_toolarge', $e->errorcode);
        }
    }

    /**
     * A document as format::document() builds it, from parts.
     *
     * @param array $parts 'settings', 'files' and 'records', each optional.
     * @return array The document.
     */
    private function document(array $parts): array {
        return format::document($parts['settings'] ?? [], $parts['files'] ?? [], $parts['records'] ?? []);
    }
}
