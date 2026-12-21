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
 * Theme Dimensions - Tests for the keys an export hides from a user Boost Union's forms would not show them to
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * A cohort or category the exporting user could not pick in Boost Union's own forms leaves the export as a token that
 * maps to nothing, so the restriction it stood for fails closed on import; a snapshot, which keeps the real keys,
 * is not handed to that user either. The administrator, who sees everything, is the control of each.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(mapper::class)]
#[CoversClass(records::class)]
#[CoversClass(snapshots::class)]
final class hidden_keys_test extends \advanced_testcase {
    /** @var string The menus table. */
    private const MENUS = 'theme_boost_union_menus';

    /** @var string The flavours table. */
    private const FLAVOURS = 'theme_boost_union_flavours';

    /** @var array The hidden category's key. */
    private const HIDDENCATEGORY = ['idnumber' => 'hiddencat', 'path' => ['Hidden category']];

    /** @var array The visible category's key. */
    private const OPENCATEGORY = ['idnumber' => 'opencat', 'path' => ['Open category']];

    /**
     * Start every test as the administrator, over a site with a hidden category, a cohort of a category context and a
     * cohort of the system context.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        // Before the categories exist: local_datacleaner keeps the categories of its first settings load in a static.
        $this->as(get_admin());
        $generator = $this->getDataGenerator();
        $generator->create_category(['name' => 'Hidden category', 'idnumber' => 'hiddencat', 'visible' => 0]);
        $open = $generator->create_category(['name' => 'Open category', 'idnumber' => 'opencat']);
        $generator->create_cohort(['idnumber' => 'syscohort']);
        $generator->create_cohort(['idnumber' => 'catcohort', 'contextid' => \context_coursecat::instance((int) $open->id)->id]);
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
     * A user who may configure the theme and nothing else: no hidden category, no cohort of a category context.
     *
     * @return \stdClass The user.
     */
    private function delegate(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('theme/boost_union:configure', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, (int) $user->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        return $user;
    }

    /**
     * The records the fixture site holds, as a file: a menu restricted by both cohorts with an item filtered by both
     * categories, and a flavour applied to both.
     *
     * @return array Records by table.
     */
    private function records(): array {
        $item = [
            'title' => 'Courses',
            'type' => \theme_boost_union\smartmenu\smartmenu_item::TYPEDYNAMIC,
            'mode' => \theme_boost_union\smartmenu\smartmenu_item::MODE_INLINE,
            'visible' => 1,
            'category' => [self::OPENCATEGORY, self::HIDDENCATEGORY],
            'cohorts' => [],
            'roles' => [],
            'languages' => [],
        ];
        return [
            self::MENUS => [[
                'title' => 'Restricted',
                'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_MAIN],
                'presentation' => \theme_boost_union\smartmenu\smartmenu::PRESENTATION_LIST,
                'mode' => \theme_boost_union\smartmenu\smartmenu::MODE_SUBMENU,
                'visible' => 1,
                'cohorts' => ['syscohort', 'catcohort'],
                'roles' => [],
                'languages' => [],
                'items' => [$item],
            ]],
            self::FLAVOURS => [[
                'title' => 'Scoped',
                'applytocohorts' => 1,
                'applytocohorts_ids' => ['syscohort', 'catcohort'],
                'applytocategories' => 1,
                'applytocategories_ids' => [self::OPENCATEGORY, self::HIDDENCATEGORY],
            ]],
        ];
    }

    /**
     * Put the fixture records on the site, as the administrator.
     *
     * @return result The outcome.
     */
    private function import_fixture(): result {
        $_POST['sesskey'] = sesskey();
        $source = $this->source(json_encode($this->file($this->records())));
        return applier::apply($source, applier::preview($source)->changes());
    }

    /**
     * The JSON document of a file carrying records.
     *
     * @param array $records Records by table.
     * @return array The document.
     */
    private function file(array $records): array {
        return [
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => new \stdClass(),
            'files' => new \stdClass(),
            'records' => $records,
        ];
    }

    /**
     * Put a file in the current user's draft area and make it the source.
     *
     * @param string $content The file's content.
     * @return source The source.
     */
    private function source(string $content): source {
        global $USER;

        $itemid = random_int(1, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance((int) $USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => 'settings.json',
        ], $content);
        return source::draft($itemid);
    }

    /**
     * The records of an export of the current user.
     *
     * @return array Records by table.
     */
    private function exported(): array {
        return exporter::build(catalogue::for_user(), format::COMPONENTS)['document']['records'];
    }

    /**
     * The delegate's export carries the token for the hidden category and the context cohort, and the real keys for
     * the open category and the system cohort; the administrator's carries every real key.
     *
     * @return void
     */
    public function test_an_export_hides_what_the_forms_would_not_show_its_user(): void {
        $this->import_fixture();

        $admin = $this->exported();
        $this->assertEqualsCanonicalizing(
            ['syscohort', 'catcohort'],
            $admin[self::MENUS][0]['cohorts'],
            'Control: the administrator.'
        );
        $this->assertEqualsCanonicalizing(
            [self::OPENCATEGORY, self::HIDDENCATEGORY],
            $admin[self::MENUS][0]['items'][0]['category'],
            'Control: the administrator.'
        );
        $this->assertEqualsCanonicalizing(['syscohort', 'catcohort'], $admin[self::FLAVOURS][0]['applytocohorts_ids']);
        $this->assertEqualsCanonicalizing(
            [self::OPENCATEGORY, self::HIDDENCATEGORY],
            $admin[self::FLAVOURS][0]['applytocategories_ids']
        );

        $this->as($this->delegate());
        $delegate = $this->exported();
        $this->assertEqualsCanonicalizing(['syscohort', mapper::HIDDEN], $delegate[self::MENUS][0]['cohorts']);
        $this->assertEqualsCanonicalizing(
            [self::OPENCATEGORY, mapper::HIDDEN],
            $delegate[self::MENUS][0]['items'][0]['category'],
            'The category they may not view is the token.'
        );
        $this->assertEqualsCanonicalizing(['syscohort', mapper::HIDDEN], $delegate[self::FLAVOURS][0]['applytocohorts_ids']);
        $this->assertEqualsCanonicalizing(
            [self::OPENCATEGORY, mapper::HIDDEN],
            $delegate[self::FLAVOURS][0]['applytocategories_ids']
        );
        $this->assertStringNotContainsString('catcohort', json_encode($delegate));
        $this->assertStringNotContainsString('hiddencat', json_encode($delegate));
    }

    /**
     * An import of the token maps it to nothing: the menu and its item are written hidden, with the keys that did map
     * kept, and the preview says what the token was; a file with the real keys writes the menu visible.
     *
     * @return void
     */
    public function test_importing_the_token_writes_the_menu_hidden(): void {
        global $DB;

        $this->import_fixture();
        $this->as($this->delegate());
        $document = $this->file($this->exported());
        $DB->delete_records(self::MENUS);
        $DB->delete_records('theme_boost_union_menuitems');
        $this->as(get_admin());

        $source = $this->source(json_encode($document));
        $plan = applier::preview($source);
        $notes = implode("\n", $plan->row(records::key(self::MENUS, 0))['notes']);
        $this->assertStringContainsString(get_string('settingstransfer_note_hiddenkey', 'theme_dimensions'), $notes);
        $_POST['sesskey'] = sesskey();
        applier::apply($source, $plan->changes());
        $menu = $DB->get_record(self::MENUS, ['title' => 'Restricted'], '*', MUST_EXIST);
        $this->assertSame('0', (string) $menu->visible, 'The menu fails closed.');
        $item = $DB->get_record('theme_boost_union_menuitems', ['menu' => $menu->id], '*', MUST_EXIST);
        $this->assertSame('1', (string) $item->visible, 'The item keeps one category that mapped, so its filter is not empty.');

        $DB->delete_records(self::MENUS);
        $DB->delete_records('theme_boost_union_menuitems');
        $source = $this->source(json_encode($this->file($this->records())));
        $_POST['sesskey'] = sesskey();
        applier::apply($source, applier::preview($source)->changes());
        $menu = $DB->get_record(self::MENUS, ['title' => 'Restricted'], '*', MUST_EXIST);
        $this->assertSame('1', (string) $menu->visible, 'Control: the real keys write the menu visible.');
    }

    /**
     * A category filter that held only the token closes its item: an empty filter would list every course.
     *
     * @return void
     */
    public function test_an_item_filtered_only_by_the_token_is_written_hidden(): void {
        global $DB;

        $records = $this->records();
        $records[self::MENUS][0]['cohorts'] = [];
        $records[self::MENUS][0]['items'][0]['category'] = [mapper::HIDDEN];
        $source = $this->source(json_encode($this->file([self::MENUS => $records[self::MENUS]])));
        $_POST['sesskey'] = sesskey();
        applier::apply($source, applier::preview($source)->changes());
        $menu = $DB->get_record(self::MENUS, ['title' => 'Restricted'], '*', MUST_EXIST);
        $item = $DB->get_record('theme_boost_union_menuitems', ['menu' => $menu->id], '*', MUST_EXIST);
        $this->assertSame('0', (string) $item->visible);
    }

    /**
     * A snapshot keeps the real keys: the delegate may not download one that holds a cohort or category they could not
     * see, the administrator may; a snapshot of keys they can see is the delegate's control.
     *
     * @return void
     */
    public function test_a_snapshot_with_keys_the_user_cannot_see_is_not_downloaded(): void {
        global $DB;

        $this->import_fixture();
        $_POST['sesskey'] = sesskey();
        $records = $this->records();
        $records[self::MENUS][0]['title'] = 'Restricted again';
        $source = $this->source(json_encode($this->file($records)));
        $result = applier::apply($source, applier::preview($source)->changes());
        $this->assertNotNull($result->snapshot, 'Precondition: the second import wrote rows over a site that has some.');
        $file = snapshots::get($result->snapshot);

        $this->as($this->delegate());
        try {
            snapshots::require_download($file);
            $this->fail('The delegate must not download a snapshot that holds keys they could not see.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_snapshotdownload', $e->errorcode);
        }
        $this->as(get_admin());
        snapshots::require_download($file);

        // A snapshot keeps every row of the tables it touches: clear the restricted rows so the control holds none.
        $DB->delete_records(self::MENUS);
        $DB->delete_records('theme_boost_union_menuitems');
        $DB->delete_records(self::FLAVOURS);
        $records = $this->records();
        $records[self::MENUS][0]['title'] = 'Open only';
        $records[self::FLAVOURS][0]['title'] = 'Open flavour';
        $records[self::MENUS][0]['cohorts'] = ['syscohort'];
        $records[self::MENUS][0]['items'][0]['category'] = [self::OPENCATEGORY];
        $records[self::FLAVOURS][0]['applytocohorts_ids'] = ['syscohort'];
        $records[self::FLAVOURS][0]['applytocategories_ids'] = [self::OPENCATEGORY];
        $source = $this->source(json_encode($this->file($records)));
        $_POST['sesskey'] = sesskey();
        applier::apply($source, applier::preview($source)->changes());
        $records[self::MENUS][0]['title'] = 'Open only again';
        $source = $this->source(json_encode($this->file($records)));
        $open = applier::apply($source, applier::preview($source)->changes());
        $this->assertNotNull($open->snapshot);
        $this->as($this->delegate());
        snapshots::require_download(snapshots::get($open->snapshot));
        $this->assertTrue(true, 'Control: a snapshot of keys the delegate can see is downloaded.');
    }

    /**
     * The download rule is the snapshot's own, so every door that reads a snapshot asks it: the preview and the apply
     * of one the delegate could not download are refused the same way, and the apply writes nothing, takes no snapshot.
     * The administrator, and the delegate over a snapshot of keys they can see, are the controls.
     *
     * @return void
     */
    public function test_a_snapshot_the_user_may_not_download_is_neither_previewed_nor_applied(): void {
        global $DB;

        $this->import_fixture();
        $_POST['sesskey'] = sesskey();
        $records = $this->records();
        $records[self::MENUS][0]['title'] = 'Restricted again';
        $source = $this->source(json_encode($this->file($records)));
        $result = applier::apply($source, applier::preview($source)->changes());
        $snapshot = source::snapshot($result->snapshot);
        $menus = $DB->get_records(self::MENUS, null, 'id');
        $kept = count(snapshots::all());

        $this->as(get_admin());
        $this->assertInstanceOf(plan::class, applier::preview($snapshot), 'Control: the administrator previews it.');

        $this->as($this->delegate());
        try {
            applier::preview($snapshot);
            $this->fail('The preview of a snapshot the user may not download must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_snapshotdownload', $e->errorcode);
        }
        $_POST['sesskey'] = sesskey();
        try {
            applier::apply($snapshot, ['records/' . self::MENUS . '/0']);
            $this->fail('The apply of a snapshot the user may not download must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_snapshotdownload', $e->errorcode);
        }
        $this->assertEquals($menus, $DB->get_records(self::MENUS, null, 'id'));
        $this->assertCount($kept, snapshots::all());
    }

    /**
     * An import maps a cohort or category key the delegate could not pick as a key that names nothing, with the very
     * note a missing key gets, so an upload cannot probe the site's idnumbers or bind a record to what they may not see.
     * The snapshot's own reader of the raw key still sees it, and the administrator maps it.
     *
     * @return void
     */
    public function test_an_import_maps_a_key_the_user_cannot_see_as_a_missing_one(): void {
        $this->as($this->delegate());
        $mapper = new mapper();
        $this->assertSame(['ids' => [], 'lost' => ['catcohort']], $mapper->map(['catcohort'], 'cohort'));
        $this->assertSame(['ids' => [], 'lost' => ['nosuchcohort']], $mapper->map(['nosuchcohort'], 'cohort'));
        $this->assertSame(['ids' => [], 'lost' => ['hiddencat']], $mapper->map([self::HIDDENCATEGORY], 'category'));
        $missing = ['idnumber' => 'nosuchcat', 'path' => ['X']];
        $this->assertSame(['ids' => [], 'lost' => ['nosuchcat']], $mapper->map([$missing], 'category'));
        $open = $mapper->map([self::OPENCATEGORY], 'category');
        $this->assertCount(1, $open['ids'], 'Control: the category they may view maps.');
        $this->assertCount(1, $mapper->map(['syscohort'], 'cohort')['ids'], 'Control: the system cohort maps.');
        $this->assertTrue($mapper->names_unseen('catcohort', 'cohort'), 'The raw reader still names it.');
        $this->assertTrue($mapper->names_unseen(self::HIDDENCATEGORY, 'category'));

        $this->as(get_admin());
        $mapper = new mapper();
        $this->assertCount(1, $mapper->map(['catcohort'], 'cohort')['ids'], 'Control: the administrator maps it.');
        $this->assertCount(1, $mapper->map([self::HIDDENCATEGORY], 'category')['ids']);
    }
}
