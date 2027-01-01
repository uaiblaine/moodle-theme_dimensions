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
 * Theme Dimensions - Tests for the records of the settings transfer (phase 3)
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\category\branding as categorybranding;
use theme_dimensions\local\settingstransfer\mapper;
use theme_dimensions\local\settingstransfer\records\branding;
use theme_dimensions\local\settingstransfer\records\flavours;
use theme_dimensions\local\settingstransfer\records\menus;
use theme_dimensions\local\settingstransfer\records\snippets;
use theme_dimensions\local\settingstransfer\records\table;

/**
 * Boost Union's flavours, smart menus and snippets and the category branding move by natural keys, under the rules of
 * the pages that write them; every refusal leaves the tables as they were, beside a control that writes.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(records::class)]
#[CoversClass(mapper::class)]
#[CoversClass(table::class)]
#[CoversClass(flavours::class)]
#[CoversClass(menus::class)]
#[CoversClass(snippets::class)]
#[CoversClass(branding::class)]
#[CoversClass(format::class)]
#[CoversClass(plan::class)]
#[CoversClass(applier::class)]
#[CoversClass(exporter::class)]
#[CoversClass(snapshots::class)]
final class records_test extends \advanced_testcase {
    /** @var string The menus table. */
    private const MENUS = 'theme_boost_union_menus';

    /** @var string The flavours table. */
    private const FLAVOURS = 'theme_boost_union_flavours';

    /** @var string The snippets table. */
    private const SNIPPETS = 'theme_boost_union_snippets';

    /** @var string The category branding table. */
    private const BRANDING = 'theme_dimensions_cat';

    /**
     * Start every test as the administrator over a fresh admin tree.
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
     * A user who holds theme/boost_union:configure and moodle/tag:manage in the system context, as a manager does,
     * and moodle/category:manage in no category.
     *
     * @return \stdClass The user.
     */
    private function delegate(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $system = \context_system::instance();
        assign_capability('theme/boost_union:configure', CAP_ALLOW, $roleid, $system->id);
        assign_capability('moodle/tag:manage', CAP_ALLOW, $roleid, $system->id);
        role_assign($roleid, (int) $user->id, $system->id);
        accesslib_clear_all_caches_for_unit_testing();
        return $user;
    }

    /**
     * The JSON of a transfer file carrying records.
     *
     * @param array $records Rows by table.
     * @param array $top Top-level keys to set or replace.
     * @return string The file's content.
     */
    private function file(array $records, array $top = []): string {
        return json_encode(array_merge([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => new \stdClass(),
            'files' => new \stdClass(),
            'records' => $records,
        ], $top));
    }

    /**
     * Put a file in a user's draft area, as the file picker leaves it.
     *
     * @param string $content The file's content.
     * @param \stdClass|null $owner The draft's owner; the current user when null.
     * @param string $filename The file's name.
     * @return int The draft item id.
     */
    private function draft(string $content, ?\stdClass $owner = null, string $filename = 'settings.json'): int {
        global $USER;

        $userid = $owner ? (int) $owner->id : (int) $USER->id;
        $itemid = random_int(1, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($userid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
        return $itemid;
    }

    /**
     * Apply as the entry script's POST does, with the session key in the request.
     *
     * @param source $source The file.
     * @param array $keys The ticked keys.
     * @return result The outcome.
     */
    private function apply(source $source, array $keys): result {
        $_POST['sesskey'] = sesskey();
        return applier::apply($source, $keys);
    }

    /**
     * Apply every selectable row of a file's plan, as a preview left fully ticked posts it.
     *
     * @param source $source The file.
     * @return result The outcome.
     */
    private function apply_all(source $source): result {
        return $this->apply($source, applier::preview($source)->changes());
    }

    /**
     * A smart menu record of a file.
     *
     * @param string $title The title.
     * @param array $extra Fields to add or replace.
     * @return array The record.
     */
    private function menu(string $title, array $extra = []): array {
        return array_merge([
            'title' => $title,
            'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_MAIN],
            'presentation' => \theme_boost_union\smartmenu\smartmenu::PRESENTATION_LIST,
            'mode' => \theme_boost_union\smartmenu\smartmenu::MODE_SUBMENU,
            'visible' => 1,
            'roles' => [],
            'cohorts' => [],
            'languages' => [],
            'items' => [],
        ], $extra);
    }

    /**
     * A static smart menu item record of a file.
     *
     * @param string $title The title.
     * @param array $extra Fields to add or replace.
     * @return array The record.
     */
    private function item(string $title, array $extra = []): array {
        return array_merge([
            'title' => $title,
            'type' => \theme_boost_union\smartmenu\smartmenu_item::TYPESTATIC,
            'url' => 'https://example.com/' . $title,
            'mode' => \theme_boost_union\smartmenu\smartmenu_item::MODE_INLINE,
            'visible' => 1,
            'roles' => [],
            'cohorts' => [],
            'languages' => [],
        ], $extra);
    }

    /**
     * The menu of a title, as stored, or null.
     *
     * @param string $title The title.
     * @return \stdClass|null The row.
     */
    private function stored_menu(string $title): ?\stdClass {
        global $DB;

        $rows = $DB->get_records(self::MENUS, ['title' => $title], 'sortorder');
        return $rows ? reset($rows) : null;
    }

    /**
     * A category branding record of a file.
     *
     * @param \core_course_category $category The category.
     * @param string $tagline The tagline.
     * @return array The record.
     */
    private function branding(\core_course_category $category, string $tagline): array {
        return [
            'category' => ['idnumber' => (string) $category->idnumber, 'path' => [$category->name]],
            'layout' => categorybranding::LAYOUT_SOLID,
            'owncolours' => 0,
            'overlay' => categorybranding::DEFAULT_OVERLAY,
            'tagline' => $tagline,
            'defaultsort' => '',
            'publicdescription' => '',
            'publicdescriptionformat' => FORMAT_HTML,
        ];
    }

    /**
     * The draft of another user is not a source: nothing is read or written; the owner's own draft of the same file writes.
     *
     * @return void
     */
    public function test_a_records_draft_of_another_user_is_refused(): void {
        $other = $this->getDataGenerator()->create_user();
        $content = $this->file([self::MENUS => [$this->menu('Theirs')]]);
        $draft = $this->draft($content, $other);
        try {
            $this->apply(source::draft($draft), [records::key(self::MENUS, 0)]);
            $this->fail('The draft of another user must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_nosource', $e->errorcode);
        }
        $this->assertNull($this->stored_menu('Theirs'));
        $this->assertCount(0, snapshots::all());

        $this->apply(source::draft($this->draft($content)), [records::key(self::MENUS, 0)]);
        $this->assertNotNull($this->stored_menu('Theirs'), 'Control: the user\'s own draft writes the menu.');
    }

    /**
     * A delegate gets "not allowed" for a category they may not manage, and its branding stays; a category they manage
     * in the same file is written.
     *
     * @return void
     */
    public function test_a_delegate_without_category_manage_does_not_write_its_branding(): void {
        global $DB;

        $closed = $this->getDataGenerator()->create_category(['name' => 'Closed', 'idnumber' => 'closed']);
        $managed = $this->getDataGenerator()->create_category(['name' => 'Managed', 'idnumber' => 'managed']);
        $before = ['tagline' => 'Before', 'layout' => 'solid', 'overlay' => 78, 'defaultsort' => ''];
        categorybranding::save((int) $closed->id, (object) $before);
        $user = $this->delegate();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/category:manage', CAP_ALLOW, $roleid, \context_coursecat::instance((int) $managed->id)->id);
        role_assign($roleid, (int) $user->id, \context_coursecat::instance((int) $managed->id)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->as($user);

        $draft = $this->draft($this->file([self::BRANDING => [
            $this->branding($closed, 'Taken over'),
            $this->branding($managed, 'Ours'),
        ]]));
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::NOTALLOWED, $plan->row(records::key(self::BRANDING, 0))['status']);
        $this->assertSame(plan::NEW, $plan->row(records::key(self::BRANDING, 1))['status']);

        $result = $this->apply(source::draft($draft), [records::key(self::BRANDING, 0), records::key(self::BRANDING, 1)]);
        $this->assertSame(result::NOTAPPLIED, $result->rows[records::key(self::BRANDING, 0)]['outcome']);
        $this->assertSame('Before', $DB->get_field(self::BRANDING, 'tagline', ['categoryid' => $closed->id]));
        $this->assertSame('Ours', $DB->get_field(self::BRANDING, 'tagline', ['categoryid' => $managed->id]), 'Control.');
    }

    /**
     * A menu or item whose cohort or role rule names a key this site lacks is written hidden, the mapped ids kept;
     * a menu whose keys all map is written visible with the local ids.
     *
     * @return void
     */
    public function test_an_unmappable_restriction_writes_the_row_hidden(): void {
        $cohort = $this->getDataGenerator()->create_cohort(['idnumber' => 'staff']);
        $editing = (string) $this->getDataGenerator()->create_role(['shortname' => 'mappedrole']);
        $draft = $this->draft($this->file([self::MENUS => [
            $this->menu('Closed', ['cohorts' => ['staff', 'nosuchcohort'], 'items' => [
                $this->item('Item', ['roles' => ['nosuchrole']]),
                $this->item('Open item', ['roles' => ['mappedrole']]),
            ]]),
            $this->menu('Open', ['cohorts' => ['staff']]),
        ]]));
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::NEW, $plan->row(records::key(self::MENUS, 0))['status']);
        $this->assertNotEmpty($plan->row(records::key(self::MENUS, 0))['notes']);

        $this->apply_all(source::draft($draft));
        $closed = $this->stored_menu('Closed');
        $this->assertSame('0', (string) $closed->visible);
        $this->assertSame([(string) $cohort->id], array_map('strval', json_decode($closed->cohorts)));
        $items = \theme_boost_union\smartmenu\smartmenu::instance($closed->id)->get_menu_items();
        $byname = [];
        foreach ($items as $item) {
            $byname[$item->title] = $item;
        }
        $this->assertSame('0', (string) $byname['Item']->visible);
        $this->assertSame('1', (string) $byname['Open item']->visible, 'Control: an item whose role maps is visible.');
        $this->assertSame([$editing], array_map('strval', json_decode($byname['Open item']->roles)));

        $open = $this->stored_menu('Open');
        $this->assertSame('1', (string) $open->visible, 'Control: a menu whose cohort maps is visible.');
    }

    /**
     * Fields outside a table's allowlist (an id, a sort position, an unknown column) are dropped: the row is created
     * with its own id at the next position, whatever the file says.
     *
     * @return void
     */
    public function test_fields_outside_the_allowlist_are_stripped(): void {
        global $DB;

        $existing = $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_smartmenu([
            'title' => 'Existing', 'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_USER],
        ]);
        $draft = $this->draft($this->file([
            self::MENUS => [$this->menu('Crafted', [
                'id' => (int) $existing->id,
                'sortorder' => 77,
                'byadminx' => 1,
                'usermodified' => 2,
                'items' => [$this->item('Child', ['id' => 5, 'menu' => (int) $existing->id, 'sortorder' => 9])],
            ])],
            self::FLAVOURS => [['title' => 'Crafted look', 'id' => 4242, 'sort' => 99, 'look_logo' => '../x.png']],
        ]));
        $this->apply_all(source::draft($draft));

        $crafted = $this->stored_menu('Crafted');
        $this->assertNotEquals((int) $existing->id, (int) $crafted->id);
        $this->assertSame('Existing', $DB->get_field(self::MENUS, 'title', ['id' => $existing->id]));
        $this->assertSame(2, (int) $crafted->sortorder);
        $this->assertSame(1, $DB->count_records('theme_boost_union_menuitems', ['menu' => $crafted->id]));
        $this->assertSame(0, $DB->count_records('theme_boost_union_menuitems', ['menu' => $existing->id]));
        $flavour = $DB->get_record(self::FLAVOURS, ['title' => 'Crafted look'], '*', MUST_EXIST);
        $this->assertNotSame(4242, (int) $flavour->id);
        $this->assertSame(1, (int) $flavour->sort);
        $this->assertNull($flavour->look_logo);
    }

    /**
     * Over a cap, the whole file is refused before anything is read or written; the same file within the cap writes.
     *
     * @return void
     */
    public function test_counts_over_their_caps_refuse_the_file_whole(): void {
        $menus = [];
        for ($i = 0; $i <= format::MAX_RECORDS; $i++) {
            $menus[] = $this->menu('Menu ' . $i);
        }
        $items = [];
        for ($i = 0; $i <= format::MAX_MENU_ITEMS; $i++) {
            $items[] = $this->item('Item' . $i);
        }
        $cases = [
            'records per table' => [self::MENUS => $menus],
            'items per menu' => [self::MENUS => [$this->menu('Many', ['items' => $items])]],
            'tables' => array_fill_keys(array_map(fn($n) => 'table' . $n, range(0, format::MAX_TABLES)), []),
        ];
        foreach ($cases as $name => $records) {
            try {
                $this->apply(source::draft($this->draft($this->file($records))), [records::key(self::MENUS, 0)]);
                $this->fail('A file over a cap must be refused: ' . $name);
            } catch (refused $e) {
                $this->assertSame('settingstransfer_err_toomanyrecords', $e->errorcode, $name);
            }
        }
        $this->assertNull($this->stored_menu('Menu 0'));
        $this->assertNull($this->stored_menu('Many'));
        $this->assertCount(0, snapshots::all());

        $this->apply(source::draft($this->draft($this->file([self::MENUS => array_slice($menus, 0, 2)]))), [
            records::key(self::MENUS, 0),
        ]);
        $this->assertNotNull($this->stored_menu('Menu 0'), 'Control: within the caps the file writes.');
    }

    /**
     * A record that is not an object refuses the file whole: a crafted list is not partly honoured.
     *
     * @return void
     */
    public function test_a_record_that_is_not_an_object_refuses_the_file(): void {
        try {
            applier::preview(source::draft($this->draft($this->file([self::MENUS => [$this->menu('Fine'), 'evil']]))));
            $this->fail('A record that is not an object must refuse the file.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_malformed', $e->errorcode);
        }
    }

    /**
     * Posted keys select among the plan's selectable rows and never add one: a key the file does not name, an
     * unchanged row and a not-mappable row are not written, while the ticked new row beside them is.
     *
     * @return void
     */
    public function test_posted_keys_outside_the_plan_are_not_written(): void {
        global $DB;

        $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_smartmenu([
            'title' => 'Same', 'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_MAIN], 'visible' => 1,
        ]);
        $exported = records::export(['theme_boost_union']);
        $same = null;
        foreach ($exported['records'][self::MENUS] as $record) {
            $same = $record['title'] === 'Same' ? $record : $same;
        }
        $draft = $this->draft($this->file([
            self::MENUS => [$same, $this->menu('Ticked')],
            self::SNIPPETS => [['source' => 'theme_boost_union', 'name' => 'nosuchsnippet.scss', 'enabled' => 1]],
        ]));
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::UNCHANGED, $plan->row(records::key(self::MENUS, 0))['status']);
        $this->assertSame(plan::UNMAPPABLE, $plan->row(records::key(self::SNIPPETS, 0))['status']);

        $before = $DB->count_records(self::MENUS);
        $result = $this->apply(source::draft($draft), [
            records::key(self::MENUS, 0),
            records::key(self::MENUS, 7),
            records::key(self::SNIPPETS, 0),
            'records/' . self::MENUS . '/remove/1',
            records::key(self::MENUS, 1),
        ]);
        $this->assertSame(result::NOTAPPLIED, $result->rows[records::key(self::MENUS, 7)]['outcome']);
        $this->assertSame(result::NOTAPPLIED, $result->rows['records/' . self::MENUS . '/remove/1']['outcome']);
        $this->assertSame($before + 1, $DB->count_records(self::MENUS), 'Only the ticked new menu is created.');
        $this->assertNotNull($this->stored_menu('Ticked'));
        $this->assertSame(0, $DB->count_records(self::SNIPPETS, ['name' => 'nosuchsnippet.scss']));
    }

    /**
     * With the lock held elsewhere nothing is written, no snapshot either; with the lock the same import writes.
     *
     * @return void
     */
    public function test_a_records_import_without_the_lock_writes_nothing(): void {
        global $CFG;

        require_once($CFG->dirroot . '/theme/dimensions/tests/fixtures/refusing_lock_factory.php');
        $draft = $this->draft($this->file([self::MENUS => [$this->menu('Locked')]]));
        $CFG->lock_factory = \theme_dimensions\tests\refusing_lock_factory::class;
        try {
            $this->apply(source::draft($draft), [records::key(self::MENUS, 0)]);
            $this->fail('An import that cannot take the lock must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_locked', $e->errorcode);
        }
        $this->assertNull($this->stored_menu('Locked'));
        $this->assertCount(0, snapshots::all());

        unset($CFG->lock_factory);
        $this->apply(source::draft($draft), [records::key(self::MENUS, 0)]);
        $this->assertNotNull($this->stored_menu('Locked'), 'Control: with the lock it writes.');
    }

    /**
     * A user without theme/boost_union:configure is refused before anything is read; the administrator's call writes.
     *
     * @return void
     */
    public function test_a_records_import_without_the_capability_is_refused(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->as($user);
        $draft = $this->draft($this->file([self::MENUS => [$this->menu('Nobody')]]));
        try {
            $this->apply(source::draft($draft), [records::key(self::MENUS, 0)]);
            $this->fail('A user without the capability must be refused.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->assertNull($this->stored_menu('Nobody'));

        $this->as(get_admin());
        $this->apply(source::draft($this->draft($this->file([self::MENUS => [$this->menu('Nobody')]]))), [
            records::key(self::MENUS, 0),
        ]);
        $this->assertNotNull($this->stored_menu('Nobody'), 'Control.');
    }

    /**
     * An export of the four tables imports back unchanged on the same site, and changes the rows back after they were
     * edited; ids travel as natural keys (cohort idnumber, role shortname, category idnumber or name path, custom field
     * shortname).
     *
     * @return void
     */
    public function test_records_round_trip(): void {
        global $DB;

        $generator = $this->getDataGenerator()->get_plugin_generator('theme_boost_union');
        $cohort = $this->getDataGenerator()->create_cohort(['idnumber' => 'learners']);
        $category = $this->getDataGenerator()->create_category(['name' => 'Engineering']);
        $student = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        $menu = $generator->create_smartmenu([
            'title' => 'Learning',
            'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_MAIN],
            'cohorts' => [(string) $cohort->id],
            'roles' => [(string) $student],
        ]);
        $menuitem = (object) $this->item('Library', [
            'menu' => (int) $menu->id,
            'sortorder' => 1,
            'category' => [(string) $category->id],
            'enrolmentrole' => [],
            'completionstatus' => [],
            'daterange' => [],
            'desktop' => 1, 'tablet' => 1, 'mobile' => 1,
        ]);
        \theme_boost_union\smartmenu\smartmenu_item::manage_instance($menuitem);
        \core\notification::fetch();
        $flavour = $generator->create_flavour(['title' => 'Harbour', 'look_brandcolor' => '#112233']);
        $DB->set_field(self::FLAVOURS, 'applytocohorts', 1, ['id' => $flavour->id]);
        $DB->set_field(self::FLAVOURS, 'applytocohorts_ids', json_encode([(string) $cohort->id]), ['id' => $flavour->id]);
        $build = ['tagline' => 'Build', 'layout' => 'solid', 'overlay' => 78, 'defaultsort' => ''];
        categorybranding::save((int) $category->id, (object) $build);

        $built = exporter::build(catalogue::for_user(), format::COMPONENTS);
        $content = format::encode($built['document']);
        $plan = applier::preview(source::draft($this->draft($content)));
        foreach ($plan->rows() as $key => $row) {
            if (str_starts_with($key, 'records/')) {
                $this->assertSame(plan::UNCHANGED, $row['status'], $key . ': ' . json_encode($row['notes'] ?? []));
            }
        }
        $exported = json_decode($content, true)['records'];
        $this->assertSame(['learners'], $exported[self::FLAVOURS][0]['applytocohorts_ids']);
        $learning = array_values(array_filter($exported[self::MENUS], fn($m) => $m['title'] === 'Learning'))[0];
        $this->assertSame(['student'], $learning['roles']);
        $this->assertSame(['learners'], $learning['cohorts']);
        $this->assertSame([''], array_column($learning['items'][0]['category'], 'idnumber'));
        $this->assertSame([['Engineering']], array_column($learning['items'][0]['category'], 'path'));

        $DB->set_field(self::FLAVOURS, 'look_brandcolor', '#000000', ['id' => $flavour->id]);
        $DB->set_field(self::MENUS, 'cohorts', '[]', ['id' => $menu->id]);
        $DB->set_field(self::BRANDING, 'tagline', 'Other', ['categoryid' => $category->id]);
        $this->apply_all(source::draft($this->draft($content)));
        $this->assertSame('#112233', $DB->get_field(self::FLAVOURS, 'look_brandcolor', ['id' => $flavour->id]));
        $cohorts = json_decode($DB->get_field(self::MENUS, 'cohorts', ['id' => $menu->id]));
        $this->assertSame([(string) $cohort->id], array_map('strval', $cohorts));
        $this->assertSame('Build', $DB->get_field(self::BRANDING, 'tagline', ['categoryid' => $category->id]));
    }

    /**
     * An import creates and changes rows and keeps every row of the touched tables in its snapshot; restoring the
     * snapshot puts the changed row back and deletes the one the import created.
     *
     * @return void
     */
    public function test_a_snapshot_undoes_a_records_import(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('theme_boost_union');
        $generator->create_smartmenu([
            'title' => 'Kept',
            'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_MAIN],
            'cssclass' => 'before',
        ]);
        $draft = $this->draft($this->file([self::MENUS => [
            $this->menu('Kept', ['cssclass' => 'after']),
            $this->menu('Created', ['items' => [$this->item('One')]]),
        ]]));
        $result = $this->apply_all(source::draft($draft));
        $this->assertSame('after', $this->stored_menu('Kept')->cssclass);
        $this->assertNotNull($this->stored_menu('Created'));
        $this->assertNotNull($result->snapshot);

        $restore = source::snapshot($result->snapshot);
        $plan = applier::preview($restore);
        $statuses = array_column(array_filter($plan->rows(), fn($row) => !empty($row['record'])), 'status', 'title');
        $this->assertSame(plan::CHANGES, $statuses['Kept']);
        $this->assertSame(plan::REMOVES, $statuses['Created']);
        $this->apply_all($restore);
        $this->assertSame('before', $this->stored_menu('Kept')->cssclass);
        $this->assertNull($this->stored_menu('Created'), 'The menu the import created is deleted by the restore.');
    }

    /**
     * Only a snapshot removes rows: an uploaded file that leaves a row out never deletes it, whatever it carries.
     *
     * @return void
     */
    public function test_an_uploaded_file_never_removes_a_row(): void {
        $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_smartmenu([
            'title' => 'Untouched', 'location' => [\theme_boost_union\smartmenu\smartmenu::LOCATION_MAIN],
        ]);
        $draft = $this->draft($this->file([self::MENUS => [$this->menu('Other')]]));
        $plan = applier::preview(source::draft($draft));
        $this->assertNotContains(plan::REMOVES, array_column($plan->rows(), 'status'));
        $this->apply_all(source::draft($draft));
        $this->assertNotNull($this->stored_menu('Untouched'));
        $this->assertNotNull($this->stored_menu('Other'), 'Control.');
    }

    /**
     * Snippets move by source and name: enabled is set, and the file's order is applied among the snippets it names.
     *
     * @return void
     */
    public function test_snippets_are_enabled_and_ordered(): void {
        global $DB;

        \theme_boost_union\snippets\snippets::add_builtin_snippets();
        $rows = array_values($DB->get_records(self::SNIPPETS, ['source' => 'theme_boost_union'], 'sortorder', '*', 0, 2));
        $this->assertCount(2, $rows);
        [$first, $second] = $rows;
        $draft = $this->draft($this->file([self::SNIPPETS => [
            ['source' => 'theme_boost_union', 'name' => $first->name, 'enabled' => 1, 'sortorder' => 20],
            ['source' => 'theme_boost_union', 'name' => $second->name, 'enabled' => 0, 'sortorder' => 10],
        ]]));
        $plan = applier::preview(source::draft($draft));
        $this->assertTrue(
            $plan->row(records::key(self::SNIPPETS, 0))['code'],
            'Enabling a snippet compiles its SCSS into every page: the preview marks it as code.'
        );
        $this->apply_all(source::draft($draft));
        $now = $DB->get_records_list(self::SNIPPETS, 'id', [$first->id, $second->id], '', 'id, enabled, sortorder');
        $this->assertSame('1', (string) $now[$first->id]->enabled);
        $this->assertSame((int) $first->sortorder, (int) $now[$second->id]->sortorder);
        $this->assertSame((int) $second->sortorder, (int) $now[$first->id]->sortorder);
    }

    /**
     * A selection of one half of a swap leaves the snippets in distinct, gapless positions: two never share a sortorder
     * (Boost Union's overview sorts on it), whichever rows the reader ticks. The ticked row lands where the preview put
     * it, and so is reported applied (the third review of 2026-12-04, R2: it was renumbered away and reported not
     * applied); the row left out takes the position it freed.
     *
     * @return void
     */
    public function test_a_partial_swap_of_snippets_leaves_distinct_positions(): void {
        global $DB;

        \theme_boost_union\snippets\snippets::add_builtin_snippets();
        $rows = array_values($DB->get_records(self::SNIPPETS, ['source' => 'theme_boost_union'], 'sortorder', '*', 0, 2));
        [$first, $second] = $rows;
        $draft = $this->draft($this->file([self::SNIPPETS => [
            ['source' => 'theme_boost_union', 'name' => $first->name, 'enabled' => 1, 'sortorder' => 20],
            ['source' => 'theme_boost_union', 'name' => $second->name, 'enabled' => 1, 'sortorder' => 10],
        ]]));
        $key = records::key(self::SNIPPETS, 0);
        $result = $this->apply(source::draft($draft), [$key]);

        $orders = array_map('intval', $DB->get_fieldset_select(self::SNIPPETS, 'sortorder', '1 = 1', [], 'sortorder'));
        sort($orders);
        $this->assertSame(range(1, count($orders)), $orders, 'One position each, no gap.');
        $this->assertSame(
            '1',
            (string) $DB->get_field(self::SNIPPETS, 'enabled', ['id' => $first->id]),
            'Control: the ticked row was written.'
        );
        $this->assertSame(2, (int) $DB->get_field(self::SNIPPETS, 'sortorder', ['id' => $first->id]), 'Where the preview put it.');
        $this->assertSame(1, (int) $DB->get_field(self::SNIPPETS, 'sortorder', ['id' => $second->id]), 'The rank it freed.');
        $this->assertSame(result::APPLIED, $result->rows[$key]['outcome'], 'The read back finds what was written.');
        $this->assertSame(1, $result->applied);
    }

    /**
     * A category without an idnumber is found by its name path; a path two categories share is not mappable.
     *
     * @return void
     */
    public function test_a_category_is_found_by_its_name_path(): void {
        $parent = $this->getDataGenerator()->create_category(['name' => 'Faculty']);
        $child = $this->getDataGenerator()->create_category(['name' => 'Law', 'parent' => $parent->id]);
        $this->getDataGenerator()->create_category(['name' => 'Twin']);
        $this->getDataGenerator()->create_category(['name' => 'Twin']);
        $mapper = new mapper();
        $this->assertSame((int) $child->id, $mapper->category(['idnumber' => '', 'path' => ['Faculty', 'Law']]));
        $this->assertNull($mapper->category(['idnumber' => '', 'path' => ['Twin']]));
        $this->assertNull($mapper->category(['idnumber' => 'nosuch', 'path' => ['Nowhere']]));
        $this->assertSame(['idnumber' => '', 'path' => ['Faculty', 'Law']], $mapper->category_key((int) $child->id));
    }

    /**
     * A snapshot holding the branding of a category the user may not manage is not downloaded by them; the
     * administrator downloads it.
     *
     * @return void
     */
    public function test_a_snapshot_with_unmanageable_branding_is_not_downloaded(): void {
        $category = $this->getDataGenerator()->create_category(['name' => 'Secret', 'idnumber' => 'secret']);
        $before = ['tagline' => 'Hidden words', 'layout' => 'solid', 'overlay' => 78, 'defaultsort' => ''];
        categorybranding::save((int) $category->id, (object) $before);
        $draft = $this->draft($this->file([self::BRANDING => [$this->branding($category, 'Other words')]]));
        $result = $this->apply_all(source::draft($draft));
        $file = snapshots::get($result->snapshot);

        $this->as($this->delegate());
        try {
            snapshots::require_download($file);
            $this->fail('A delegate must not download the branding of a category they may not manage.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_snapshotdownload', $e->errorcode);
        }
        $this->as(get_admin());
        snapshots::require_download($file);
        $this->assertTrue(true, 'Control: the administrator may download it.');
    }

    /**
     * A record with files carries them through the zip into the flavour's areas, as the flavour page writes them, and
     * the stored file name is read back from the area.
     *
     * @return void
     */
    public function test_a_flavour_moves_with_its_files(): void {
        global $DB;

        $bytes = "\x89PNG flavour logo";
        $entry = [
            'path' => 'files/records/' . self::FLAVOURS . '/0/flavours_look_logo/1',
            'filepath' => '/',
            'filename' => 'logo.png',
            'mimetype' => 'image/png',
            'sha1' => sha1($bytes),
            'size' => strlen($bytes),
        ];
        $manifest = $this->file([self::FLAVOURS => [[
            'title' => 'With logo',
            'files' => ['flavours_look_logo' => [$entry]],
        ]]]);
        $path = make_request_directory() . '/import.zip';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString(package::MANIFEST, $manifest);
        $zip->addFromString($entry['path'], $bytes);
        $zip->close();
        $this->apply_all(source::draft($this->draft(file_get_contents($path), null, 'settings.zip')));

        $flavour = $DB->get_record(self::FLAVOURS, ['title' => 'With logo'], '*', MUST_EXIST);
        $this->assertSame('logo.png', $flavour->look_logo);
        $files = get_file_storage()->get_area_files(
            \context_system::instance()->id,
            'theme_boost_union',
            'flavours_look_logo',
            (int) $flavour->id,
            'id',
            false
        );
        $this->assertSame([sha1($bytes)], array_values(array_map(fn($f) => $f->get_contenthash(), $files)));
    }

    /**
     * A flavour's dark mode logos and colours (Boost Union 2026100517) and its dark mode background image (2026100518)
     * leave in an export and come back with an import, each in its own area and column.
     *
     * Every dark value differs from its light partner, and the light logo is the control beside the dark ones: a write
     * into the partner's area or column would show. The site is changed between the export and the import, so what is
     * read at the end is what the import wrote.
     *
     * @return void
     */
    public function test_a_flavours_dark_mode_logos_and_colours_round_trip(): void {
        global $DB;

        $flavour = $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_flavour([
            'title' => 'Night harbour',
        ]);
        $id = (int) $flavour->id;
        $colours = [
            'look_brandcolor' => '#112233',
            'look_brandcolordarkmode' => '#aabbcc',
            'look_linkcolordarkmode' => '#bbccdd',
            'look_aicolinterfacedarkmode' => '#ddeeff',
        ];
        $files = [
            'flavours_look_logo' => ['look_logo', 'light.png', "\x89PNG light logo"],
            'flavours_look_logodarkmode' => ['look_logodarkmode', 'night.png', "\x89PNG dark mode logo"],
            'flavours_look_logocompactdarkmode' => ['look_logocompactdarkmode', 'nightmark.png', "\x89PNG dark compact"],
        ];
        if (array_key_exists('look_backgroundimagedarkmode', $DB->get_columns(self::FLAVOURS))) {
            $files += [
                'flavours_look_backgroundimage' => ['look_backgroundimage', 'day.jpg', "\xFF\xD8 light background"],
                'flavours_look_backgroundimagedarkmode' => ['look_backgroundimagedarkmode', 'dusk.jpg', "\xFF\xD8 dark background"],
            ];
        }
        $system = \context_system::instance()->id;
        $fs = get_file_storage();
        $stored = static function (string $area) use ($fs, $system, $id): array {
            $found = [];
            foreach ($fs->get_area_files($system, 'theme_boost_union', $area, $id, 'id', false) as $file) {
                $found[$file->get_filename()] = $file->get_contenthash();
            }
            return $found;
        };
        foreach ($colours as $column => $value) {
            $DB->set_field(self::FLAVOURS, $column, $value, ['id' => $id]);
        }
        foreach ($files as $area => [$column, $filename, $bytes]) {
            $fs->create_file_from_string([
                'contextid' => $system,
                'component' => 'theme_boost_union',
                'filearea' => $area,
                'itemid' => $id,
                'filepath' => '/',
                'filename' => $filename,
            ], $bytes);
            $DB->set_field(self::FLAVOURS, $column, $filename, ['id' => $id]);
        }

        $built = exporter::build(catalogue::for_user(), format::COMPONENTS);
        $exported = $built['document']['records'][self::FLAVOURS][0];
        foreach ($colours as $column => $value) {
            $this->assertSame($value, $exported[$column] ?? null, 'Exported: ' . $column);
        }
        foreach ($files as $area => [, $filename]) {
            $this->assertSame([$filename], array_column($exported['files'][$area] ?? [], 'filename'), 'Exported: ' . $area);
        }
        $zip = file_get_contents(exporter::zip($built));

        foreach (array_keys($colours) as $column) {
            $DB->set_field(self::FLAVOURS, $column, '#000000', ['id' => $id]);
        }
        foreach ($files as $area => [$column]) {
            $fs->delete_area_files($system, 'theme_boost_union', $area, $id);
            $DB->set_field(self::FLAVOURS, $column, null, ['id' => $id]);
            $this->assertSame([], $stored($area), 'Precondition: ' . $area . ' is empty before the import.');
        }
        $this->apply_all(source::draft($this->draft($zip, null, 'settings.zip')));

        $after = $DB->get_record(self::FLAVOURS, ['id' => $id], '*', MUST_EXIST);
        foreach ($colours as $column => $value) {
            $this->assertSame($value, $after->$column, 'Imported: ' . $column);
        }
        foreach ($files as $area => [$column, $filename, $bytes]) {
            $this->assertSame([$filename => sha1($bytes)], $stored($area), 'Imported: ' . $area);
            $this->assertSame($filename, $after->$column, 'The file name read back: ' . $column);
        }
    }

    /**
     * The address of a flavour's background, the dark mode one included, holds no size, which Boost Union's route reads for
     * the logos and the favicon alone; and the preview has a name for each area.
     *
     * @return void
     */
    public function test_a_flavours_backgrounds_are_addressed_without_a_size(): void {
        $flavours = new flavours(new mapper());
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'theme_boost_union',
            'filearea' => 'flavours_look_logo',
            'itemid' => 7,
            'filepath' => '/',
            'filename' => 'a.png',
        ], "\x89PNG");
        $sized = [
            'flavours_look_logo' => true,
            'flavours_look_logodarkmode' => true,
            'flavours_look_logocompact' => true,
            'flavours_look_logocompactdarkmode' => true,
            'flavours_look_favicon' => true,
            'flavours_look_backgroundimage' => false,
            'flavours_look_backgroundimagedarkmode' => false,
        ];
        $this->assertSame(array_keys($sized), array_keys(flavours::AREAS));
        $titles = [];
        foreach ($sized as $area => $hassize) {
            $url = $flavours->file_url((object) ['id' => 7], $area, $file)->out(false);
            $this->assertStringContainsString($area . '/7/' . ($hassize ? '0x0/' : theme_get_revision() . '/'), $url);
            $titles[] = $flavours->area_title($area);
        }
        $this->assertSame(array_unique($titles), $titles, 'Each area has a name of its own.');
    }

    /**
     * The flavour record names every column and every file area Boost Union's flavours have: a column or an area it
     * lacks is lost by an export and by an import with no word, which is how a Boost Union update breaks a transfer.
     *
     * The columns are read from the table and the areas from Boost Union's flavour form, so the test reddens on the
     * update that adds one. Each column is carried as a field, is the file name of an area (the write reads it back
     * from the files), or is one of the two left out on purpose; a field the table lacks would be dropped by the
     * write, so the comparison runs both ways.
     *
     * @return void
     */
    public function test_the_flavour_record_names_every_column_and_area_of_boost_union(): void {
        global $CFG, $DB;

        $this->getDataGenerator()->get_plugin_generator('theme_boost_union')->create_flavour(['title' => 'Every column']);
        $exported = exporter::build(catalogue::for_user(), format::COMPONENTS)['document']['records'][self::FLAVOURS][0];
        $carried = array_values(array_diff(array_keys($exported), ['files']));
        $this->assertContains('look_brandcolor', $carried, 'Precondition: the exported record holds the fields.');

        $named = array_merge($carried, array_values(flavours::present()), ['id', 'sort']);
        $columns = array_keys($DB->get_columns(self::FLAVOURS));
        sort($named);
        sort($columns);
        $this->assertSame($columns, $named);

        $form = (string) file_get_contents($CFG->dirroot . '/theme/boost_union/classes/form/flavour_edit_form.php');
        $this->assertGreaterThan(
            0,
            preg_match_all('/\'filemanager\',\s*\'(flavours_[a-z_]+)\'/', $form, $found),
            'Precondition: the form declares its file managers as the pattern reads them.'
        );
        $areas = array_keys(flavours::present());
        sort($areas);
        sort($found[1]);
        $this->assertSame($found[1], $areas);
    }

    /**
     * An item whose course filter (category, or the role of an enrolment) lost every key is written hidden, as an empty
     * filter would list every course; an item whose filter maps stays visible.
     *
     * @return void
     */
    public function test_an_item_filter_that_loses_every_key_is_written_hidden(): void {
        $this->getDataGenerator()->create_category(['name' => 'Mapped category', 'idnumber' => 'mappedcat']);
        $this->getDataGenerator()->create_role(['shortname' => 'mappedrole']);
        $draft = $this->draft($this->file([self::MENUS => [$this->menu('Filtered', ['items' => [
            $this->item('Lost category', ['category' => [['idnumber' => 'nosuchcat', 'path' => ['No such category']]]]),
            $this->item('Lost role', ['enrolmentrole' => ['nosuchrole']]),
            $this->item('Mapped category', ['category' => [['idnumber' => 'mappedcat', 'path' => ['Mapped category']]]]),
            $this->item('Mapped role', ['enrolmentrole' => ['mappedrole']]),
        ]])]]));
        $this->apply_all(source::draft($draft));

        $menu = $this->stored_menu('Filtered');
        $byname = [];
        foreach (\theme_boost_union\smartmenu\smartmenu::instance($menu->id)->get_menu_items() as $item) {
            $byname[$item->title] = (string) $item->visible;
        }
        $this->assertSame('0', $byname['Lost category']);
        $this->assertSame('0', $byname['Lost role']);
        $this->assertSame('1', $byname['Mapped category'], 'Control: a filter that maps stays visible.');
        $this->assertSame('1', $byname['Mapped role'], 'Control: a filter that maps stays visible.');
    }

    /**
     * A file area the table does not carry is dropped with the record's other unknown fields: the record is applied
     * with the known area's file and nothing is stored for the other.
     *
     * @return void
     */
    public function test_a_file_area_the_table_lacks_is_ignored(): void {
        global $DB;

        $bytes = "\x89PNG flavour logo";
        $entry = [
            'path' => 'files/records/' . self::FLAVOURS . '/0/flavours_look_logo/1',
            'filepath' => '/',
            'filename' => 'logo.png',
            'mimetype' => 'image/png',
            'sha1' => sha1($bytes),
            'size' => strlen($bytes),
        ];
        $evil = ['path' => 'files/records/' . self::FLAVOURS . '/0/evilarea/1'] + $entry;
        $manifest = $this->file([self::FLAVOURS => [[
            'title' => 'Odd areas',
            'files' => ['flavours_look_logo' => [$entry], 'evilarea' => [$evil]],
        ]]]);
        $path = make_request_directory() . '/import.zip';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString(package::MANIFEST, $manifest);
        $zip->addFromString($entry['path'], $bytes);
        $zip->addFromString($evil['path'], $bytes);
        $zip->close();
        $result = $this->apply_all(source::draft($this->draft(file_get_contents($path), null, 'settings.zip')));
        $this->assertSame(1, $result->applied);
        $this->assertCount(1, $result->rows);

        $flavour = $DB->get_record(self::FLAVOURS, ['title' => 'Odd areas'], '*', MUST_EXIST);
        $this->assertSame('logo.png', $flavour->look_logo, 'Control: the known area is written.');
        $this->assertCount(0, $DB->get_records('files', ['component' => 'theme_boost_union', 'filearea' => 'evilarea']));
    }
}
