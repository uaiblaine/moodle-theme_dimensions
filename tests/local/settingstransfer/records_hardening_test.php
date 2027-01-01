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
 * Theme Dimensions - Tests for the hardening of the settings transfer's records
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\settingstransfer\records\branding;
use theme_dimensions\local\settingstransfer\records\flavours;
use theme_dimensions\local\settingstransfer\records\menus;
use theme_dimensions\output\settingstransfer_results;

/**
 * A record is written whole or not at all, a value the page's own form would refuse never reaches a row, the preview
 * names no category its viewer may not manage, and a manifest names each entry once; each refusal beside a control.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(records::class)]
#[CoversClass(menus::class)]
#[CoversClass(flavours::class)]
#[CoversClass(branding::class)]
#[CoversClass(format::class)]
final class records_hardening_test extends \advanced_testcase {
    /** @var string The menus table. */
    private const MENUS = 'theme_boost_union_menus';

    /** @var string The menu items table. */
    private const ITEMS = 'theme_boost_union_menuitems';

    /** @var string The flavours table. */
    private const FLAVOURS = 'theme_boost_union_flavours';

    /** @var string The category branding table. */
    private const BRANDING = 'theme_dimensions_cat';

    /** @var int A number no INT column of Boost Union's tables (length 9) holds: the write fails inside the database. */
    private const OVERFLOW = 5000000000;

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
        // Each record is written in a transaction of its own, which a test-wide one would swallow.
        $this->preventResetByRollback();
        $this->as(get_admin());
        // Boost Union keeps its smart menu providers for the request; a test that registers its own leaves none behind.
        \theme_boost_union\smartmenu\provider_registry::reset();
    }

    /**
     * Forget the smart menu providers a test registered.
     *
     * @return void
     */
    protected function tearDown(): void {
        \theme_boost_union\smartmenu\provider_registry::reset();
        parent::tearDown();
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
     * The JSON of a transfer file carrying records.
     *
     * @param array $records Rows by table.
     * @return string The file's content.
     */
    private function file(array $records): string {
        return json_encode([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => new \stdClass(),
            'files' => new \stdClass(),
            'records' => $records,
        ]);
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
     * Apply every selectable row of a file's plan, as a preview left fully ticked posts it.
     *
     * @param source $source The file.
     * @return result The outcome.
     */
    private function apply_all(source $source): result {
        $_POST['sesskey'] = sesskey();
        return applier::apply($source, applier::preview($source)->changes());
    }

    /**
     * The plan's rows of one table for the restore of a snapshot.
     *
     * @param result $result The import that kept it.
     * @param string $table The table.
     * @return array[] Each [title, whether it is a deletion, status].
     */
    private function restore_rows(result $result, string $table): array {
        $rows = applier::preview(source::snapshot($result->snapshot))->rows();
        $rows = array_filter($rows, static fn(array $row): bool => $row['name'] === $table);
        return array_map(static fn(array $row): array => [$row['title'], $row['remove'], $row['status']], array_values($rows));
    }

    /**
     * A copy of a snapshot as an earlier version kept it, its records without their rows' ids.
     *
     * @param result $result The import that kept the snapshot.
     * @return result One naming the copy.
     */
    private function without_ids(result $result): result {
        $file = snapshots::get($result->snapshot);
        $document = json_decode($file->get_content(), true, 512, JSON_THROW_ON_ERROR);
        foreach ($document['records'] as $table => $records) {
            foreach (array_keys($records) as $n) {
                $this->assertArrayHasKey(records::ROWID, $document['records'][$table][$n], 'Precondition.');
                unset($document['records'][$table][$n][records::ROWID]);
            }
        }
        foreach (['components', 'files'] as $map) {
            $document[$map] = (object) $document[$map];
        }
        $older = new result();
        $older->snapshot = (int) snapshots::store(json_encode($document), time())->get_itemid();
        return $older;
    }

    /**
     * A copy of a snapshot as a version kept it before Boost Union's flavours had dark mode colours and logos: its
     * flavour records without those fields, and without those file areas in the list of their files.
     *
     * @param result $result The import that kept the snapshot.
     * @return result One naming the copy.
     */
    private function without_dark_mode(result $result): result {
        $file = snapshots::get($result->snapshot);
        $document = json_decode($file->get_content(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($document['records'][self::FLAVOURS], 'Precondition: the snapshot holds the flavours.');
        $darkmode = static fn($name): bool => str_ends_with((string) $name, 'darkmode');
        foreach ($document['records'][self::FLAVOURS] as $n => $record) {
            $dark = array_filter(array_keys($record), $darkmode);
            $this->assertCount(14, $dark, 'Precondition: the record carries the dark mode colours.');
            $areas = array_filter(array_keys($record['files']), $darkmode);
            $this->assertContains('flavours_look_logodarkmode', $areas, 'Precondition: the record lists the area, empty or not.');
            $record['files'] = (object) array_diff_key($record['files'], array_flip($areas));
            $document['records'][self::FLAVOURS][$n] = array_diff_key($record, array_flip($dark));
        }
        foreach (['components', 'files'] as $map) {
            $document[$map] = (object) $document[$map];
        }
        $older = new result();
        $older->snapshot = (int) snapshots::store(json_encode($document), time())->get_itemid();
        return $older;
    }

    /**
     * Assert that every row of an import read back as written.
     *
     * @param result $result The outcome.
     * @return void
     */
    private function assert_all_applied(result $result): void {
        $outcomes = array_column($result->rows, 'outcome');
        $this->assertNotEmpty($outcomes);
        $this->assertSame([result::APPLIED], array_values(array_unique($outcomes)));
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
     * Both menu tables as they are, for a before and after.
     *
     * @return array menus and items, by id.
     */
    private function menu_tables(): array {
        global $DB;

        return [
            'menus' => $DB->get_records(self::MENUS, null, 'id'),
            'items' => $DB->get_records(self::ITEMS, null, 'id'),
        ];
    }

    /**
     * Render the results page of an outcome.
     *
     * @param result $result The outcome.
     * @return string The HTML.
     */
    private function render_results(result $result): string {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $page = new settingstransfer_results($result);
        return $output->render_from_template('theme_dimensions/settingstransfer_results', $page->export_for_template($output));
    }

    /**
     * A menu whose second item fails inside the database is rolled back whole: the menu and its items are exactly as
     * before, the row reads not applied, a later menu of the same import is written, and the results page renders.
     * The same menu with a valid second item is the control.
     *
     * @return void
     */
    public function test_a_menu_that_fails_on_its_second_item_is_rolled_back_whole(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Atomic', ['items' => [$this->item('A1'), $this->item('A2')]]),
        ]])));
        $before = $this->menu_tables();
        $this->assertCount(2, $before['items'], 'Precondition: the menu holds its two items.');

        $failing = $this->menu('Atomic', ['showdesc' => 1, 'description' => 'Changed', 'items' => [
            $this->item('B1'),
            $this->item('B2', ['textcount' => self::OVERFLOW]),
        ]]);
        $result = $this->apply_all($this->source($this->file([self::MENUS => [$failing, $this->menu('Later')]])));

        $row = $result->rows[records::key(self::MENUS, 0)];
        $this->assertSame(result::NOTAPPLIED, $row['outcome']);
        $this->assertSame(get_string('settingstransfer_reason_writefailed', 'theme_dimensions'), $row['reason']);
        $this->assertSame(result::APPLIED, $result->rows[records::key(self::MENUS, 1)]['outcome'], json_encode($result->rows));
        $after = $this->menu_tables();
        $this->assertEquals($before['items'], array_intersect_key($after['items'], $before['items']));
        $this->assertEquals($before['menus'], array_intersect_key($after['menus'], $before['menus']));
        $this->assertCount(2, $after['items'], 'No half of the new items stays.');
        $this->assertTrue($DB->record_exists(self::MENUS, ['title' => 'Later']), 'A later record is written.');
        $this->assertStringContainsString('Atomic', $this->render_results($result));

        $control = $this->menu('Atomic', ['showdesc' => 1, 'description' => 'Changed', 'items' => [
            $this->item('B1'),
            $this->item('B2'),
        ]]);
        $result = $this->apply_all($this->source($this->file([self::MENUS => [$control]])));
        $this->assertSame(result::APPLIED, $result->rows[records::key(self::MENUS, 0)]['outcome']);
        $titles = array_column($DB->get_records(self::ITEMS, null, 'sortorder'), 'title');
        $this->assertSame(['B1', 'B2'], array_values($titles), 'Control: the same menu with a valid item is written.');
    }

    /**
     * A flavour whose file no longer reads as its manifest says leaves no row behind; the same flavour without files
     * is the control.
     *
     * @return void
     */
    public function test_a_flavour_with_a_missing_draft_leaves_no_row(): void {
        global $DB;

        $handler = records::handlers()[self::FLAVOURS];
        $package = package::open($this->source($this->file([])));
        $entry = [
            'path' => 'files/records/' . self::FLAVOURS . '/0/flavours_look_logo/1',
            'filepath' => '/',
            'filename' => 'logo.png',
            'mimetype' => 'image/png',
            'sha1' => sha1('absent'),
            'size' => 6,
        ];
        $row = function (string $title, array $files) use ($handler): array {
            return [
                'key' => records::key(self::FLAVOURS, 0),
                'table' => self::FLAVOURS,
                'remove' => false,
                'site' => null,
                'title' => $title,
                'group' => 'Flavours',
                'match' => $title,
                'files' => $files,
                'data' => $handler->resolve(['title' => $title], null)['data'],
            ];
        };
        $before = $DB->count_records(self::FLAVOURS);

        $result = new result();
        records::write([$row('Ghost', ['flavours_look_logo' => [$entry]])], $package, $result);
        $this->assertSame($before, $DB->count_records(self::FLAVOURS), 'No new flavour row.');
        $this->assertSame(result::NOTAPPLIED, reset($result->rows)['outcome']);
        $this->assertSame(
            get_string('settingstransfer_reason_entrymismatch', 'theme_dimensions'),
            reset($result->rows)['reason']
        );

        $result = new result();
        records::write([$row('Visible', [])], $package, $result);
        $this->assertSame($before + 1, $DB->count_records(self::FLAVOURS), 'Control: without a file the flavour is written.');
        $this->assertSame(result::APPLIED, reset($result->rows)['outcome'], json_encode($result->rows));
        $package->close();
    }

    /**
     * A flavour colour or background position its form would refuse is an invalid row and writes nothing; valid ones
     * are the control, and every colour field is held.
     *
     * @return void
     */
    public function test_a_flavour_value_its_form_refuses_writes_nothing(): void {
        global $DB;

        $refused = [
            'look_brandcolor' => 'red; } x{',
            'look_aicolcontent' => "#fff\n",
            'look_navbartint' => 'url(javascript:1)',
            'look_brandcolordarkmode' => 'red; } x{',
            'look_aicolinterfacedarkmode' => 'url(javascript:1)',
            'look_backgroundimagepos' => 'center center; } x{',
            'look_navbarcolor' => 'purple',
            'look_brandedgraytones' => 'maybe',
        ];
        $n = 0;
        foreach ($refused as $field => $value) {
            $title = 'Bad ' . $n++;
            $source = $this->source($this->file([self::FLAVOURS => [['title' => $title, $field => $value]]]));
            $plan = applier::preview($source);
            $row = $plan->row(records::key(self::FLAVOURS, 0));
            $this->assertSame(plan::INVALID, $row['status'], $field);
            $this->assertStringContainsString($field, $row['reason']);
            $this->apply_all($source);
            $this->assertFalse($DB->record_exists(self::FLAVOURS, ['title' => $title]), $field);
        }

        $valid = [
            'look_brandcolor' => '#0f6cbf',
            'look_linkcolor' => 'rgb(1, 2, 3)',
            'look_navbartint' => 'red',
            'look_linkcolordarkmode' => '#abcdef',
            'look_backgroundimagepos' => 'left top',
            'look_navbarcolor' => 'coloreddark',
            'look_brandedgraytones' => 'yes',
        ];
        $source = $this->source($this->file([self::FLAVOURS => [['title' => 'Good'] + $valid]]));
        $this->assertSame(plan::NEW, applier::preview($source)->row(records::key(self::FLAVOURS, 0))['status']);
        $this->apply_all($source);
        $stored = $DB->get_record(self::FLAVOURS, ['title' => 'Good'], '*', MUST_EXIST);
        foreach ($valid as $field => $value) {
            $this->assertSame($value, $stored->$field, 'Control: ' . $field);
        }
    }

    /**
     * An integer field of a menu or an item outside the form's list (an unknown `byadmin` would show the menu to
     * everyone) makes the record invalid and writes nothing; a value in the list is the control.
     *
     * @return void
     */
    public function test_a_menu_integer_outside_its_list_writes_nothing(): void {
        global $DB;

        $badmenu = $this->menu('Bad menu', ['byadmin' => 7]);
        $baditem = $this->menu('Bad item', ['items' => [$this->item('I', ['byadmin' => 9])]]);
        $badtype = $this->menu('Bad type', ['items' => [$this->item('T', ['type' => 99])]]);
        $badlist = $this->menu('Bad list', ['items' => [$this->item('L', ['daterange' => [9]])]]);
        $source = $this->source($this->file([self::MENUS => [$badmenu, $baditem, $badtype, $badlist]]));
        $plan = applier::preview($source);
        foreach ([0, 1, 2, 3] as $n) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], 'Record ' . $n);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));
        $this->assertSame(0, $DB->count_records(self::ITEMS));

        $good = $this->menu('Good', ['byadmin' => \theme_boost_union\smartmenu\smartmenu::BYADMIN_ADMINS, 'items' => [
            $this->item('I', ['byadmin' => \theme_boost_union\smartmenu\smartmenu::BYADMIN_NONADMINS, 'daterange' => [2]]),
        ]]);
        $this->apply_all($this->source($this->file([self::MENUS => [$good]])));
        $this->assertSame(
            '1',
            $DB->get_field(self::MENUS, 'byadmin', ['title' => 'Good']),
            'Control: a value in the list is stored.'
        );
        $this->assertSame('2', $DB->get_field(self::ITEMS, 'byadmin', ['title' => 'I']));
    }

    /**
     * A location or a presentation no provider of this site offers makes the menu invalid and writes nothing: Boost
     * Union would store the key and show the menu nowhere, or flag it as broken. So does a file of the former model
     * (location ids and a `type`) whose card presentation no provider offers. The control is a file of the former model
     * with the list: it is written with the provider keys Boost Union's upgrade would have given it.
     *
     * @return void
     */
    public function test_a_menu_provider_this_site_lacks_writes_nothing(): void {
        global $DB;

        $badlocation = $this->menu('Bad location', ['location' => ['bottombar']]);
        $badpresentation = $this->menu('Bad presentation', ['presentation' => 'card']);
        $formercard = $this->menu('Former card', ['location' => ['1'], 'type' => 1]);
        unset($formercard['presentation']);
        $source = $this->source($this->file([self::MENUS => [$badlocation, $badpresentation, $formercard]]));
        $plan = applier::preview($source);
        foreach ([0, 1, 2] as $n) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], 'Record ' . $n);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));

        $former = $this->menu('Former list', ['location' => ['1', 3], 'type' => 0]);
        unset($former['presentation']);
        $this->apply_all($this->source($this->file([self::MENUS => [$former]])));
        $stored = $DB->get_record(self::MENUS, ['title' => 'Former list'], '*', MUST_EXIST);
        $this->assertSame('list', $stored->presentation, 'Control: the former list is the list presentation.');
        $this->assertSame(['main', 'user'], json_decode($stored->location), 'Control: location ids become keys.');
    }

    /**
     * A former-model record converts only what the former model could hold: a type or a location of any other spelling is
     * refused by the checks today's model has, and never read as the nearest valid one.
     *
     * @return void
     */
    public function test_a_malformed_former_menu_is_not_repaired(): void {
        global $DB;

        $refused = [
            'type of words' => ['type' => 'garbage'],
            'type past the two' => ['type' => 7],
            'type a fraction' => ['type' => 0.9],
            'type a boolean' => ['type' => false],
            'type a list' => ['type' => []],
            'type a presentation key' => ['type' => 'list'],
            'location with a suffix' => ['type' => 0, 'location' => ['1x']],
            'location a fraction' => ['type' => 0, 'location' => [1.7]],
            'location a list' => ['type' => 0, 'location' => [[1]]],
            'location unknown beside a known one' => ['type' => 0, 'location' => [1, 9]],
            'location a map' => ['type' => 0, 'location' => ['a' => 1]],
            'location past the cap' => ['type' => 0, 'location' => array_fill(0, 1001, 1)],
        ];
        $records = [];
        foreach ($refused as $title => $extra) {
            $record = $this->menu($title, $extra);
            unset($record['presentation']);
            $records[] = $record;
        }
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        foreach (array_keys($refused) as $n => $title) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], $title);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));

        $good = [];
        foreach (['Null' => null, 'Digits' => '0', 'Number' => 0] as $title => $type) {
            $record = $this->menu($title, ['type' => $type, 'location' => [1]]);
            unset($record['presentation']);
            $good[] = $record;
        }
        $this->apply_all($this->source($this->file([self::MENUS => $good])));
        $this->assertSame(3, $DB->count_records(self::MENUS, ['presentation' => 'list']), 'Control: the list, as spelt then.');
    }

    /**
     * An item without what its type needs makes its menu invalid, as Boost Union's item form refuses it: stored, it ends
     * every page that draws the menu in a TypeError. The controls are written: the same items whole, and a divider,
     * which needs no title.
     *
     * @return void
     */
    public function test_an_item_without_what_its_type_needs_writes_nothing(): void {
        global $DB;

        $item = \theme_boost_union\smartmenu\smartmenu_item::class;
        $refused = [];
        foreach ([$item::TYPESTATIC, $item::TYPESTATICWITHPLACEHOLDERS] as $type) {
            foreach ([null, '', '0'] as $value) {
                $refused['url'][] = ['type' => $type, 'url' => $value];
            }
        }
        foreach ([$item::TYPEMAILTO, $item::TYPEMAILTOWITHPLACEHOLDERS] as $type) {
            foreach ([null, ''] as $value) {
                $refused['email'][] = ['type' => $type, 'url' => null, 'email' => $value];
            }
        }
        foreach ([$item::TYPESTATIC, $item::TYPEHEADING] as $type) {
            foreach ([null, ''] as $value) {
                $refused['title'][] = ['type' => $type, 'title' => $value];
            }
        }
        $records = [];
        $fields = [];
        foreach ($refused as $field => $items) {
            foreach ($items as $extra) {
                $fields[] = $field;
                $records[] = $this->menu('Bad ' . count($fields), ['items' => [$this->item('One'), $this->item('Two', $extra)]]);
            }
        }
        $records[] = $this->menu('');
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        foreach ($fields as $n => $field) {
            $row = $plan->row(records::key(self::MENUS, $n));
            $this->assertSame(plan::INVALID, $row['status'], $field . ' of record ' . $n);
            $this->assertStringContainsString('no ' . $field . ',', $row['reason']);
        }
        $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, count($fields)))['status'], 'A menu untitled.');
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));

        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Good', ['items' => [
            $this->item('Static'),
            $this->item('Mail', ['type' => $item::TYPEMAILTO, 'url' => null, 'email' => 'a@example.com']),
            $this->item('', ['type' => $item::TYPEDIVIDER, 'url' => null]),
        ]])]])));
        $this->assertSame(3, $DB->count_records(self::ITEMS), 'Control: whole items and an untitled divider.');
    }

    /**
     * Restoring a snapshot keeps a menu whose own record an import would refuse: its location's provider is gone since,
     * or an item of it lacks an address. Such a menu is unchanged while the site holds it as it was, and refused, never
     * deleted, once it differs. The menu the import created is the control: it is deleted.
     *
     * @return void
     */
    public function test_a_restore_keeps_the_row_of_a_refused_record(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Provider gone', ['items' => [$this->item('Kept')]]),
            $this->menu('Item bare', ['items' => [$this->item('Bare')]]),
            $this->menu('Changed since', ['items' => [$this->item('Bare too')]]),
            $this->menu('Nowhere'),
        ]])));
        $DB->set_field(self::MENUS, 'location', '["gone"]', ['title' => 'Provider gone']);
        $DB->set_field(self::MENUS, 'location', '[]', ['title' => 'Nowhere']);
        $DB->set_field(self::ITEMS, 'url', null, ['title' => 'Bare']);
        $DB->set_field(self::ITEMS, 'url', null, ['title' => 'Bare too']);
        $result = $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Created')]])));
        $DB->set_field(self::MENUS, 'cssclass', 'edited', ['title' => 'Changed since']);

        $restore = source::snapshot($result->snapshot);
        $statuses = array_column(applier::preview($restore)->rows(), 'status', 'title');
        $this->assertSame(plan::REMOVES, $statuses['Created'], 'Control: the row the snapshot lacks.');
        $this->assertSame(plan::UNCHANGED, $statuses['Provider gone']);
        $this->assertSame(plan::UNCHANGED, $statuses['Item bare']);
        $this->assertSame(plan::INVALID, $statuses['Changed since']);
        $this->apply_all($restore);
        $titles = $DB->get_fieldset_select(self::MENUS, 'title', '1 = 1');
        $this->assertEqualsCanonicalizing(['Provider gone', 'Item bare', 'Changed since', 'Nowhere'], $titles);
        $this->assertSame(3, $DB->count_records(self::ITEMS), 'Their items too.');
    }

    /**
     * A snapshot kept before a table gained fields and file areas still knows its rows: a flavour the form refuses
     * today is unchanged while the fields and the areas the snapshot carries are the row's, whatever the fields and
     * the areas it never knew hold now. The flavours edited since, one in a field and one in an area the snapshot
     * lists, are the controls: refused, and kept.
     *
     * @return void
     */
    public function test_a_snapshot_older_than_a_tables_new_fields_knows_its_rows(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::FLAVOURS => [
            ['title' => 'Legacy', 'look_linkcolor' => '#112233'],
            ['title' => 'Edited', 'look_linkcolor' => '#112233'],
            ['title' => 'Relogoed', 'look_linkcolor' => '#112233'],
        ]])));
        // A colour the form refuses, as a row written before the form checked it holds one.
        $DB->set_field(self::FLAVOURS, 'look_brandcolor', 'red; } x{', []);
        $result = $this->apply_all($this->source($this->file([self::FLAVOURS => [['title' => 'Created']]])));
        $older = $this->without_dark_mode($result);
        $DB->set_field(self::FLAVOURS, 'look_linkcolor', '#445566', ['title' => 'Edited']);
        $DB->set_field(self::FLAVOURS, 'look_linkcolordarkmode', '#abcdef', ['title' => 'Legacy']);
        // A logo uploaded since: in an area the older snapshot never listed, and in one it lists as empty.
        $logo = static function (string $title, string $area): array {
            global $DB;
            return [
                'contextid' => \context_system::instance()->id,
                'component' => 'theme_boost_union',
                'filearea' => $area,
                'itemid' => (int) $DB->get_field(self::FLAVOURS, 'id', ['title' => $title], MUST_EXIST),
                'filepath' => '/',
                'filename' => 'since.png',
            ];
        };
        $fs = get_file_storage();
        $night = $fs->create_file_from_string($logo('Legacy', 'flavours_look_logodarkmode'), "\x89PNG uploaded since");
        $fs->create_file_from_string($logo('Relogoed', 'flavours_look_logo'), "\x89PNG uploaded since");

        $this->assertEqualsCanonicalizing([
            ['Legacy', false, plan::UNCHANGED], ['Edited', false, plan::INVALID], ['Relogoed', false, plan::INVALID],
            ['Created', true, plan::REMOVES],
        ], $this->restore_rows($older, self::FLAVOURS));
        $this->apply_all(source::snapshot($older->snapshot));
        $this->assertEqualsCanonicalizing(
            ['Legacy', 'Edited', 'Relogoed'],
            $DB->get_fieldset_select(self::FLAVOURS, 'title', '1 = 1'),
            'No refused row is deleted.'
        );
        $this->assertSame('#abcdef', $DB->get_field(self::FLAVOURS, 'look_linkcolordarkmode', ['title' => 'Legacy']));
        $this->assertTrue($fs->file_exists_by_hash($night->get_pathnamehash()), 'The logo of an area it never knew stays.');
    }

    /**
     * A menu renamed since is told by its id: it takes its name back in its own row, and is never offered for deletion,
     * not even while its record is refused and a new menu has taken its former name.
     *
     * @return void
     */
    public function test_a_restore_knows_a_renamed_row(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Renamed', ['items' => [$this->item('Only copy')]]),
        ]])));
        $id = (int) $DB->get_field(self::MENUS, 'id', ['title' => 'Renamed'], MUST_EXIST);
        $good = $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('First')]])));
        $DB->set_field(self::ITEMS, 'url', null, ['title' => 'Only copy']);
        $refused = $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Second')]])));
        $DB->set_field(self::MENUS, 'title', 'New name', ['id' => $id]);
        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Renamed', ['cssclass' => 'stranger'])]])));

        $this->assertEqualsCanonicalizing([
            ['Renamed', false, plan::INVALID], ['First', false, plan::UNCHANGED],
            ['Second', true, plan::REMOVES], ['Renamed', true, plan::REMOVES],
        ], $this->restore_rows($refused, self::MENUS), 'The stranger goes, the renamed menu is not named.');
        $this->apply_all(source::snapshot($refused->snapshot));
        $this->assertSame('New name', $DB->get_field(self::MENUS, 'title', ['id' => $id]));
        $this->assertTrue($DB->record_exists(self::ITEMS, ['title' => 'Only copy', 'menu' => $id]));

        $this->assertEqualsCanonicalizing([
            ['Renamed', false, plan::CHANGES], ['First', true, plan::REMOVES],
        ], $this->restore_rows($good, self::MENUS));
        $this->apply_all(source::snapshot($good->snapshot));
        $this->assertSame([$id => 'Renamed'], $DB->get_records_menu(self::MENUS, null, '', 'id, title'));
    }

    /**
     * A row deleted since and created again has another id: once renamed it can be told neither by its id nor by its name,
     * so while its record can be neither written nor found as it was, nothing of the table is deleted, a new row under
     * the former name notwithstanding. As it was, and with its record writable, are the controls.
     *
     * @return void
     */
    public function test_a_restore_deletes_nothing_while_a_row_created_again_cannot_be_told(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Again', ['items' => [$this->item('Only copy')]]),
        ]])));
        $DB->set_field(self::ITEMS, 'url', null, ['title' => 'Only copy']);
        $result = $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Created')]])));
        // Created again: the same row under an id the snapshot does not hold.
        $id = (int) $DB->get_field(self::MENUS, 'id', ['title' => 'Again'], MUST_EXIST);
        $new = 1000 + (int) $DB->get_field(self::MENUS, 'MAX(id)', []);
        $DB->execute('UPDATE {' . self::MENUS . '} SET id = ? WHERE id = ?', [$new, $id]);
        $DB->set_field(self::ITEMS, 'menu', $new, ['menu' => $id]);
        \cache_helper::purge_all();
        $this->assertSame(
            [['Again', false, plan::UNCHANGED], ['Created', true, plan::REMOVES]],
            $this->restore_rows($result, self::MENUS),
            'Control: known by what it holds.'
        );

        $DB->set_field(self::MENUS, 'title', 'Renamed since', ['id' => $new]);
        $kept = [
            ['Again', false, plan::INVALID], ['Renamed since', true, plan::UNMAPPABLE], ['Created', true, plan::UNMAPPABLE],
        ];
        $this->assertEqualsCanonicalizing($kept, $this->restore_rows($result, self::MENUS));
        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Again')]])));
        $this->assertEqualsCanonicalizing($kept, $this->restore_rows($result, self::MENUS), 'A stranger took the name.');
        $this->apply_all(source::snapshot($result->snapshot));
        $this->assertTrue($DB->record_exists(self::ITEMS, ['title' => 'Only copy', 'menu' => $new]));
        $this->assertTrue($DB->record_exists(self::MENUS, ['id' => $new]));
    }

    /**
     * A snapshot kept before its records carried ids tells the rows by name: while one of its records can be neither
     * written nor found as it was, nothing of its table is deleted, a new row under its name notwithstanding. A record
     * that can be written, and one the site holds as it was, are the controls.
     *
     * @return void
     */
    public function test_an_older_snapshot_deletes_nothing_while_a_row_cannot_be_told(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Renamed', ['items' => [$this->item('Only copy')]]),
        ]])));
        $good = $this->without_ids($this->apply_all($this->source($this->file([self::MENUS => [$this->menu('First')]]))));
        $DB->set_field(self::ITEMS, 'url', null, ['title' => 'Only copy']);
        $refused = $this->without_ids($this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Second')]]))));
        $this->assertEqualsCanonicalizing([
            ['Renamed', false, plan::UNCHANGED], ['First', false, plan::UNCHANGED], ['Second', true, plan::REMOVES],
        ], $this->restore_rows($refused, self::MENUS), 'Control: every record is as it was.');
        $DB->set_field(self::MENUS, 'title', 'First', ['title' => 'Second']);
        $this->assertSame(
            [['Renamed', false, plan::UNCHANGED], ['First', false, plan::UNCHANGED]],
            $this->restore_rows($refused, self::MENUS),
            'An earlier version kept one of two rows of a name: the other is not one the snapshot lacks.'
        );
        $DB->set_field(self::MENUS, 'title', 'Second', ['id' => $DB->get_field(self::MENUS, 'MAX(id)', [])]);

        $DB->set_field(self::MENUS, 'title', 'New name', ['title' => 'Renamed']);
        $this->assertEqualsCanonicalizing([
            ['Renamed', false, plan::NEW], ['New name', true, plan::REMOVES],
            ['First', true, plan::REMOVES], ['Second', true, plan::REMOVES],
        ], $this->restore_rows($good, self::MENUS), 'Control: the menu comes back under its former name.');
        $kept = [
            ['Renamed', false, plan::INVALID], ['First', false, plan::UNCHANGED],
            ['New name', true, plan::UNMAPPABLE], ['Second', true, plan::UNMAPPABLE],
        ];
        $this->assertEqualsCanonicalizing($kept, $this->restore_rows($refused, self::MENUS));
        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Renamed')]])));
        $this->assertEqualsCanonicalizing($kept, $this->restore_rows($refused, self::MENUS), 'A stranger took the name.');
        $this->apply_all(source::snapshot($refused->snapshot));
        $this->assertTrue($DB->record_exists(self::MENUS, ['title' => 'New name']));
        $this->assertTrue($DB->record_exists(self::ITEMS, ['title' => 'Only copy']));
    }

    /**
     * Restoring puts back a menu whose item the site held with a blank address, which an import refuses.
     *
     * @return void
     */
    public function test_a_restore_puts_back_a_blank_address(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Menu', ['items' => [$this->item('Blank')]])]])));
        $DB->set_field(self::ITEMS, 'url', '', ['title' => 'Blank']);
        $result = $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Menu', ['items' => [$this->item('Imported')]]),
        ]])));
        $this->assertSame(['Imported'], array_values($DB->get_fieldset_select(self::ITEMS, 'title', '1 = 1')), 'Precondition.');

        $this->apply_all(source::snapshot($result->snapshot));
        $this->assertSame('', $DB->get_field(self::ITEMS, 'url', ['title' => 'Blank'], MUST_EXIST));
    }

    /**
     * Restoring keeps an untitled flavour, which no import can match by title.
     *
     * @return void
     */
    public function test_a_restore_keeps_an_untitled_flavour(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::FLAVOURS => [['title' => 'Blank']]])));
        $DB->set_field(self::FLAVOURS, 'title', '', ['title' => 'Blank']);
        $result = $this->apply_all($this->source($this->file([self::FLAVOURS => [['title' => 'Created']]])));
        $this->assertSame(2, $DB->count_records(self::FLAVOURS), 'Precondition: both are there.');

        $this->apply_all(source::snapshot($result->snapshot));
        $this->assertSame([''], array_values($DB->get_fieldset_select(self::FLAVOURS, 'title', '1 = 1')));
    }

    /**
     * A record no import can match holds its row: a flavour without a title and a menu without a location read unchanged
     * as they were, and given one since they are not offered for deletion. What the import created is, throughout. In a
     * snapshot whose records carry no ids the edited rows cannot be told, and nothing is deleted.
     *
     * @return void
     */
    public function test_a_restore_keeps_the_row_of_a_record_without_a_key(): void {
        global $DB;

        $this->apply_all($this->source($this->file([
            self::FLAVOURS => [['title' => 'Blank']],
            self::MENUS => [$this->menu('Nowhere', ['items' => [$this->item('Only copy')]])],
        ])));
        $DB->set_field(self::FLAVOURS, 'title', '', ['title' => 'Blank']);
        $DB->set_field(self::MENUS, 'location', '[]', ['title' => 'Nowhere']);
        $result = $this->apply_all($this->source($this->file([
            self::FLAVOURS => [['title' => 'Created flavour']],
            self::MENUS => [$this->menu('Created menu')],
        ])));
        $older = $this->without_ids($result);
        foreach ([$result, $older] as $snapshot) {
            $this->assertSame(
                [['', false, plan::UNCHANGED], ['Created flavour', true, plan::REMOVES]],
                $this->restore_rows($snapshot, self::FLAVOURS)
            );
            $this->assertSame(
                [['Nowhere', false, plan::UNCHANGED], ['Created menu', true, plan::REMOVES]],
                $this->restore_rows($snapshot, self::MENUS)
            );
        }

        $DB->set_field(self::FLAVOURS, 'title', 'Titled since', ['title' => '']);
        $DB->set_field(self::MENUS, 'location', '["main"]', ['title' => 'Nowhere']);
        $this->assertEqualsCanonicalizing([
            ['', false, plan::UNMAPPABLE], ['Titled since', true, plan::UNMAPPABLE], ['Created flavour', true, plan::UNMAPPABLE],
        ], $this->restore_rows($older, self::FLAVOURS));
        $this->assertEqualsCanonicalizing([
            ['Nowhere', false, plan::UNMAPPABLE], ['Nowhere', true, plan::UNMAPPABLE], ['Created menu', true, plan::UNMAPPABLE],
        ], $this->restore_rows($older, self::MENUS));

        $this->apply_all(source::snapshot($result->snapshot));
        $this->assertSame(['Titled since'], array_values($DB->get_fieldset_select(self::FLAVOURS, 'title', '1 = 1')));
        $this->assertSame(['Nowhere'], array_values($DB->get_fieldset_select(self::MENUS, 'title', '1 = 1')));
        $this->assertTrue($DB->record_exists(self::ITEMS, ['title' => 'Only copy']));
    }

    /**
     * A record without a row's id whose title is not text names no row, so it holds none: the untitled flavour is shown
     * among the rows the snapshot seems to lack, kept like the others because that record's own row cannot be told. A record
     * with a blank title, which names it, is the control: the flavour is that record's, and is not listed for deletion.
     *
     * @return void
     */
    public function test_a_record_that_names_no_row_does_not_hold_the_untitled_one(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::FLAVOURS => [['title' => 'Named']]])));
        $older = $this->without_ids(
            $this->apply_all($this->source($this->file([self::FLAVOURS => [['title' => 'Untitled since']]])))
        );
        $DB->set_field(self::FLAVOURS, 'title', '', ['title' => 'Untitled since']);
        $retitled = function ($title) use ($older): result {
            $document = json_decode(snapshots::get($older->snapshot)->get_content(), true, 512, JSON_THROW_ON_ERROR);
            $this->assertCount(1, $document['records'][self::FLAVOURS], 'Precondition: one record, of the named flavour.');
            $document['records'][self::FLAVOURS][0]['title'] = $title;
            foreach (['components', 'files'] as $map) {
                $document[$map] = (object) $document[$map];
            }
            $changed = new result();
            $changed->snapshot = (int) snapshots::store(json_encode($document), time())->get_itemid();
            return $changed;
        };

        $this->assertEqualsCanonicalizing(
            [['', false, plan::UNCHANGED], ['Named', true, plan::REMOVES]],
            $this->restore_rows($retitled(''), self::FLAVOURS),
            'Control: a blank title names the untitled flavour.'
        );
        $this->assertEqualsCanonicalizing(
            [['', false, plan::INVALID], ['Named', true, plan::UNMAPPABLE], ['', true, plan::UNMAPPABLE]],
            $this->restore_rows($retitled(5), self::FLAVOURS)
        );
    }

    /**
     * Two rows of one name are two records of a snapshot, each put back over its own row: untouched they read unchanged;
     * with the first renamed and the second edited, each gets its own content back; and one deleted since is created
     * again beside the other.
     *
     * @return void
     */
    public function test_a_restore_tells_two_rows_of_one_name_apart(): void {
        global $DB;

        $this->apply_all($this->source($this->file([
            self::FLAVOURS => [['title' => 'First', 'description' => 'one'], ['title' => 'Second', 'description' => 'two']],
            self::MENUS => [$this->menu('First', ['cssclass' => 'one']), $this->menu('Second', ['cssclass' => 'two'])],
        ])));
        $fields = [self::FLAVOURS => 'description', self::MENUS => 'cssclass'];
        $ranks = [self::FLAVOURS => 'sort', self::MENUS => 'sortorder'];
        $twins = [];
        foreach ($fields as $table => $field) {
            $DB->set_field($table, 'title', 'Twin');
            $twins[$table] = $DB->get_records_menu($table, null, 'id', "id, {$field}");
            $this->assertSame(['one', 'two'], array_values($twins[$table]), 'Precondition.');
        }
        $result = $this->apply_all($this->source($this->file([
            self::FLAVOURS => [['title' => 'Created']],
            self::MENUS => [$this->menu('Created')],
        ])));
        $older = $this->without_ids($result);
        foreach ($fields as $table => $field) {
            $this->assertSame([
                ['Twin', false, plan::UNCHANGED], ['Twin', false, plan::UNCHANGED], ['Created', true, plan::REMOVES],
            ], $this->restore_rows($result, $table), 'Control: only what the import created.');
            [$first, $second] = array_keys($twins[$table]);
            $rank = $DB->get_field($table, $ranks[$table], ['id' => $first]);
            $DB->set_field($table, $ranks[$table], 99, ['id' => $first]);
            $this->assertSame([
                ['Twin', false, plan::UNCHANGED], ['Twin', false, plan::UNCHANGED], ['Created', true, plan::REMOVES],
            ], $this->restore_rows($older, $table), 'Without ids and reordered, each is known by what it holds.');
            $DB->set_field($table, $ranks[$table], $rank, ['id' => $first]);
            $DB->set_field($table, 'title', 'Renamed since', ['id' => $first]);
            $DB->set_field($table, $field, 'edited', ['id' => $second]);
            $this->assertSame([
                ['Twin', false, plan::CHANGES], ['Twin', false, plan::CHANGES], ['Created', true, plan::REMOVES],
            ], $this->restore_rows($result, $table));
        }
        $this->assert_all_applied($this->apply_all(source::snapshot($result->snapshot)));
        foreach ($fields as $table => $field) {
            $this->assertSame($twins[$table], $DB->get_records_menu($table, ['title' => 'Twin'], 'id', "id, {$field}"));
            $this->assertSame(2, $DB->count_records($table));
            $DB->delete_records($table, ['id' => array_key_first($twins[$table])]);
            $this->assertSame([
                ['Twin', false, plan::NEW], ['Twin', false, plan::UNCHANGED],
            ], $this->restore_rows($result, $table));
        }
        $this->assert_all_applied($this->apply_all(source::snapshot($result->snapshot)));
        foreach ($fields as $table => $field) {
            $contents = $DB->get_fieldset_select($table, $field, 'title = :title', ['title' => 'Twin']);
            $this->assertEqualsCanonicalizing(['one', 'two'], $contents);
            $this->assertSame([
                ['Twin', false, plan::UNCHANGED], ['Twin', false, plan::UNCHANGED],
            ], $this->restore_rows($result, $table), 'The one created again is known by what it holds.');
        }
    }

    /**
     * An import takes no row from the id a record carries, as a downloaded snapshot does: it matches by name.
     *
     * @return void
     */
    public function test_an_import_ignores_the_row_a_record_names(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Own', ['cssclass' => 'own'])]])));
        $id = (int) $DB->get_field(self::MENUS, 'id', ['title' => 'Own'], MUST_EXIST);
        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Other', [records::ROWID => $id])]])));
        $this->assertSame('Own', $DB->get_field(self::MENUS, 'title', ['id' => $id]));
        $this->assertTrue($DB->record_exists(self::MENUS, ['title' => 'Other']), 'Control: the record is written.');
    }

    /**
     * A branding whose category was renamed since keeps its row, though its record names no category any more: the one the
     * import created is still the only deletion offered. In a snapshot whose records carry no ids that row cannot be told,
     * and nothing is deleted.
     *
     * @return void
     */
    public function test_a_restore_keeps_the_branding_of_a_renamed_category(): void {
        global $DB;

        $kept = $this->getDataGenerator()->create_category(['name' => 'Kept']);
        $created = $this->getDataGenerator()->create_category(['name' => 'Created']);
        $this->apply_all($this->source($this->file([self::BRANDING => [
            $this->branding(['idnumber' => '', 'path' => ['Kept']]),
        ]])));
        $result = $this->apply_all($this->source($this->file([self::BRANDING => [
            $this->branding(['idnumber' => '', 'path' => ['Created']]),
        ]])));
        $older = $this->without_ids($result);
        $removals = fn(result $snapshot): array => array_values(array_filter(
            $this->restore_rows($snapshot, self::BRANDING),
            static fn(array $row): bool => $row[1]
        ));
        $this->assertSame([['Created', true, plan::REMOVES]], $removals($result), 'Control.');
        $this->assertSame([['Created', true, plan::REMOVES]], $removals($older), 'Control.');

        $kept->update(['name' => 'Renamed']);
        $this->assertSame([['Created', true, plan::REMOVES]], $removals($result));
        $this->assertEqualsCanonicalizing(
            [['Renamed', true, plan::UNMAPPABLE], ['Created', true, plan::UNMAPPABLE]],
            $removals($older)
        );
        $this->apply_all(source::snapshot($older->snapshot));
        $this->assertTrue($DB->record_exists(self::BRANDING, ['categoryid' => $created->id]));
        $this->apply_all(source::snapshot($result->snapshot));
        $this->assertTrue($DB->record_exists(self::BRANDING, ['categoryid' => $kept->id]));
        $this->assertFalse($DB->record_exists(self::BRANDING, ['categoryid' => $created->id]));

        // Branded again since, the category has a row of another id, which nothing tells.
        $DB->delete_records(self::BRANDING, ['categoryid' => $kept->id]);
        $this->apply_all($this->source($this->file([self::BRANDING => [
            $this->branding(['idnumber' => '', 'path' => ['Renamed']]),
        ]])));
        $this->assertSame([['Renamed', true, plan::UNMAPPABLE]], $removals($result));
    }

    /**
     * A branding is put back to the category its record names, not to the row it was read from: with the idnumbers of two
     * categories exchanged since, each gets the branding that goes by its idnumber now.
     *
     * @return void
     */
    public function test_a_restore_writes_a_branding_to_the_category_it_names(): void {
        global $DB;

        $one = $this->getDataGenerator()->create_category(['name' => 'One', 'idnumber' => 'one']);
        $two = $this->getDataGenerator()->create_category(['name' => 'Two', 'idnumber' => 'two']);
        $record = fn(string $idnumber, string $tagline): array =>
            $this->branding(['idnumber' => $idnumber, 'path' => []], ['tagline' => $tagline]);
        $this->apply_all($this->source($this->file([self::BRANDING => [$record('one', 'Of one'), $record('two', 'Of two')]])));
        $result = $this->apply_all($this->source($this->file([self::BRANDING => [$record('one', 'Imported')]])));
        $taglines = fn(): array => $DB->get_records_menu(self::BRANDING, null, 'categoryid', 'categoryid, tagline');
        $this->assertSame([$one->id => 'Imported', $two->id => 'Of two'], $taglines(), 'Precondition.');

        $one->update(['idnumber' => 'other']);
        $two->update(['idnumber' => 'one']);
        $one->update(['idnumber' => 'two']);
        $this->assert_all_applied($this->apply_all(source::snapshot($result->snapshot)));
        $this->assertSame([$one->id => 'Of two', $two->id => 'Of one'], $taglines());
    }

    /**
     * A combination Boost Union's menu form refuses is refused by the import too, with a provider plugin that narrows
     * them registered: a presentation at a location it does not support, and the inline mode at a location without
     * it. Each refused record writes nothing; the same presentation at a location it supports, and the same location in
     * submenu mode, are the controls, written.
     *
     * @return void
     */
    public function test_a_menu_combination_its_form_refuses_writes_nothing(): void {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/theme/boost_union/tests/fixtures/smartmenu/testlocation.php');
        require_once($CFG->dirroot . '/theme/boost_union/tests/fixtures/smartmenu/testpresentation.php');
        $this->redirectHook(
            \theme_boost_union\hook\smartmenu\collect_providers::class,
            static function (\theme_boost_union\hook\smartmenu\collect_providers $hook): void {
                $hook->add_location(new \theme_boost_union_fixtures\smartmenu\testlocation());
                $hook->add_presentation(new \theme_boost_union_fixtures\smartmenu\testpresentation());
            }
        );
        $inline = \theme_boost_union\smartmenu\smartmenu::MODE_INLINE;
        $submenu = \theme_boost_union\smartmenu\smartmenu::MODE_SUBMENU;
        $this->assertFalse(
            \theme_boost_union\smartmenu\provider_registry::is_supported_combination(
                \theme_boost_union\smartmenu\provider_registry::get_presentation('testpresentation'),
                \theme_boost_union\smartmenu\provider_registry::get_location('menu')
            ),
            'Precondition: the test presentation does not support the menu bar.'
        );

        $wrongplace = $this->menu('Wrong place', ['presentation' => 'testpresentation', 'location' => ['main', 'menu']]);
        $noinline = $this->menu('No inline', ['location' => ['testlocation'], 'mode' => $inline]);
        $source = $this->source($this->file([self::MENUS => [$wrongplace, $noinline]]));
        $plan = applier::preview($source);
        foreach ([0, 1] as $n) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], 'Record ' . $n);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));

        $rightplace = $this->menu('Right place', ['presentation' => 'testpresentation', 'location' => ['main', 'user']]);
        $submenuhere = $this->menu('Submenu', ['location' => ['testlocation'], 'mode' => $submenu]);
        $this->apply_all($this->source($this->file([self::MENUS => [$rightplace, $submenuhere]])));
        $this->assertSame(
            'testpresentation',
            $DB->get_field(self::MENUS, 'presentation', ['title' => 'Right place']),
            'Control: the presentation at the locations it supports is written.'
        );
        $this->assertTrue($DB->record_exists(self::MENUS, ['title' => 'Submenu']), 'Control: the submenu mode is written.');
    }

    /**
     * The address of a smart menu item is an allowlist: relative (placeholders included), or http, https, mailto or tel.
     * A script scheme (a control character spelled into it included), another scheme, an address `parse_url()` refuses
     * (which breaks every page carrying the navigation), an address holding a quote, an angle bracket, a backtick or a
     * character reference the browser decodes into a scheme (Boost Union's more menu prints it into an href with a
     * triple stash; the third review of 2026-12-04, N3) and one
     * with a blank at either end (which a browser strips before it reads the scheme) make the menu invalid and write
     * nothing. A fixed address, one with a blank inside, a relative one, a protocol-relative one, one with
     * placeholders, a mail and a phone address and an empty one are the controls.
     *
     * @return void
     */
    public function test_a_menu_item_address_its_form_refuses_writes_nothing(): void {
        global $DB;

        $refused = [
            'javascript:alert(1)',
            "  JavaScript : alert(1)",
            "java\nscript:alert(1)",
            "java\tscript:alert(1)",
            'vbscript:msgbox(1)',
            'data:text/html;base64,AAAA',
            'http:///x',
            "https://example.com/\x7f",
            '/a"onmouseover="alert(1)',
            "/a'b",
            '/a<b>c',
            ' javascript:alert(1)',
            'javascript:alert(1) ',
            ' /course/view.php?id=2',
            '/course/view.php?id=2 ',
            "/a\x60b",
            'ftp://example.com/a',
            'file:///etc/passwd',
            'javascript&colon;alert(1)',
            '&#106;avascript:alert(1)',
            'java&Tab;script:alert(1)',
        ];
        $records = [];
        foreach ($refused as $n => $url) {
            $records[] = $this->menu('Bad ' . $n, ['items' => [$this->item('I', ['url' => $url])]]);
        }
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        foreach (array_keys($refused) as $n) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], 'Address ' . $n);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));
        $this->assertSame(0, $DB->count_records(self::ITEMS));

        $accepted = [
            'https://example.com/a?b=c#d',
            '/course/view.php?id=2',
            '{courseurl}',
            '/course/view.php?id={courseid}&sesskey={sesskey}',
            '{pageurl}#top',
            'mailto:someone@example.com',
            'tel:+5561999999999',
            '//example.com/a',
            'https://example.com/Open item',
            '/course/view.php?id=2&section=3',
            '',
        ];
        $records = [];
        foreach ($accepted as $n => $url) {
            $type = $url === '{courseurl}' || str_contains($url, '{')
                ? \theme_boost_union\smartmenu\smartmenu_item::TYPESTATICWITHPLACEHOLDERS
                : \theme_boost_union\smartmenu\smartmenu_item::TYPESTATIC;
            // An empty address is only for a type that needs none.
            $type = $url === '' ? \theme_boost_union\smartmenu\smartmenu_item::TYPEHEADING : $type;
            $records[] = $this->menu('Good ' . $n, ['items' => [$this->item('I' . $n, ['url' => $url, 'type' => $type])]]);
        }
        $this->apply_all($this->source($this->file([self::MENUS => $records])));
        $this->assertSame(count($accepted), $DB->count_records(self::MENUS), 'Control: each accepted address is written.');
        $this->assertSame(count($accepted), $DB->count_records(self::ITEMS));
    }

    /**
     * A placeholder for text a person typed (the names of the course and of the person, the username) is refused before the
     * first ? or # of an item's address, where Boost Union puts the text unencoded: the menu is invalid and nothing is
     * written, whatever the item's type. The controls, written as given: the same placeholders in the query and in the
     * fragment, and the placeholders of the site's own values anywhere.
     *
     * @return void
     */
    public function test_a_free_text_placeholder_before_the_query_writes_nothing(): void {
        global $DB;

        $type = \theme_boost_union\smartmenu\smartmenu_item::TYPESTATICWITHPLACEHOLDERS;
        $static = \theme_boost_union\smartmenu\smartmenu_item::TYPESTATIC;
        $refused = [];
        $accepted = [];
        foreach (['{coursefullname}', '{courseshortname}', '{userfullname}', '{userusername}'] as $text) {
            $refused[] = [$text, $type];
            $refused[] = ['/a/' . $text, $type];
            $refused[] = ['https://' . $text . '.example.com/x?a=b', $type];
            $refused[] = ['/a/' . $text . '#top', $static];
            $accepted[] = '/course/view.php?name=' . $text;
            $accepted[] = '/x#' . $text;
        }
        foreach (['{courseid}', '{editingtoggle}', '{userid}', '{pagecontextid}', '{pagepath}', '{sesskey}'] as $value) {
            $accepted[] = '/x/' . $value . '/y?a=' . $value . '#' . $value;
        }
        $accepted[] = '{courseurl}&section=1';
        $accepted[] = '{pageurl}';
        $records = [];
        foreach ($refused as $n => [$url, $itemtype]) {
            $records[] = $this->menu('Bad ' . $n, ['items' => [$this->item('I', ['url' => $url, 'type' => $itemtype])]]);
        }
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        $reason = get_string('settingstransfer_reason_field', 'theme_dimensions', 'items');
        foreach ($refused as $n => [$url]) {
            $row = $plan->row(records::key(self::MENUS, $n));
            $this->assertSame([plan::INVALID, $reason], [$row['status'], $row['reason']], $url);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));
        $this->assertSame(0, $DB->count_records(self::ITEMS));

        $records = [];
        foreach ($accepted as $n => $url) {
            $records[] = $this->menu('Good ' . $n, ['items' => [$this->item('I' . $n, ['url' => $url, 'type' => $type])]]);
        }
        $this->apply_all($this->source($this->file([self::MENUS => $records])));
        $this->assertEqualsCanonicalizing($accepted, $DB->get_fieldset_select(self::ITEMS, 'url', '1 = 1'), 'Control: written.');
    }

    /**
     * A menu the site already runs with such an address: its export carries the address, and an import refuses that menu
     * whole and writes the file's others. A restore puts it back, the address included: it leaves it alone while the site
     * holds it as it was, rewrites it once it differs, and creates it again once it was deleted.
     *
     * @return void
     */
    public function test_a_menu_already_running_with_a_free_text_address(): void {
        global $DB;

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Named', ['items' => [$this->item('Wiki', [
                'type' => \theme_boost_union\smartmenu\smartmenu_item::TYPESTATICWITHPLACEHOLDERS,
            ])]]),
            $this->menu('Plain', ['items' => [$this->item('Page')]]),
        ]])));
        $DB->set_field(self::ITEMS, 'url', '/wiki/{coursefullname}', ['title' => 'Wiki']);
        $exported = records::export(['theme_boost_union'])['records'][self::MENUS];
        $this->assertSame('/wiki/{coursefullname}', $exported[0]['items'][0]['url'], 'The export carries it.');
        $result = $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Created')]])));
        $this->assertSame([
            ['Named', false, plan::UNCHANGED], ['Plain', false, plan::UNCHANGED], ['Created', true, plan::REMOVES],
        ], $this->restore_rows($result, self::MENUS));

        $id = (int) $DB->get_field(self::MENUS, 'id', ['title' => 'Named'], MUST_EXIST);
        $DB->set_field(self::MENUS, 'cssclass', 'edited', ['id' => $id]);
        $DB->set_field(self::ITEMS, 'url', '/wiki', ['menu' => $id]);
        $import = applier::preview($this->source($this->file([self::MENUS => [$exported[0]]])));
        $this->assertSame(plan::INVALID, $import->row(records::key(self::MENUS, 0))['status'], 'An import refuses it.');
        $this->assertSame([
            ['Named', false, plan::CHANGES], ['Plain', false, plan::UNCHANGED], ['Created', true, plan::REMOVES],
        ], $this->restore_rows($result, self::MENUS));
        $this->apply_all(source::snapshot($result->snapshot));
        $this->assertNotSame('edited', $DB->get_field(self::MENUS, 'cssclass', ['id' => $id]));
        $this->assertSame('/wiki/{coursefullname}', $DB->get_field(self::ITEMS, 'url', ['menu' => $id]));

        $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Created')]])));
        \theme_boost_union\smartmenu\smartmenu::instance($id)->delete_menu();
        $this->assertSame([
            ['Named', false, plan::NEW], ['Plain', false, plan::UNCHANGED], ['Created', true, plan::REMOVES],
        ], $this->restore_rows($result, self::MENUS));
        $this->apply_all(source::snapshot($result->snapshot));
        $id = (int) $DB->get_field(self::MENUS, 'id', ['title' => 'Named'], MUST_EXIST);
        $this->assertSame('/wiki/{coursefullname}', $DB->get_field(self::ITEMS, 'url', ['menu' => $id]));

        foreach (['Named', 'Plain'] as $title) {
            \theme_boost_union\smartmenu\smartmenu::instance(
                (int) $DB->get_field(self::MENUS, 'id', ['title' => $title], MUST_EXIST)
            )->delete_menu();
        }
        $this->apply_all($this->source($this->file([self::MENUS => $exported])));
        $titles = $DB->get_fieldset_select(self::MENUS, 'title', '1 = 1');
        $this->assertSame(['Plain'], array_values($titles), 'The import writes the other menu alone.');
    }

    /**
     * On a restore only the free-text rule stands down: an address the site ran with a script scheme, or with a character
     * that leaves an attribute, is refused there too and its row kept. The control, in the same restore: a menu whose
     * address carries a free-text placeholder alone is put back.
     *
     * @return void
     */
    public function test_a_restore_still_refuses_a_script_scheme_and_an_unsafe_character(): void {
        global $DB;

        $running = [
            'Script' => 'javascript:alert({coursefullname})',
            'Quoted' => '/a"b/{coursefullname}',
            'Named' => '/wiki/{coursefullname}',
        ];
        $records = [];
        foreach (array_keys($running) as $title) {
            $records[] = $this->menu($title, ['items' => [$this->item($title . ' item')]]);
        }
        $this->apply_all($this->source($this->file([self::MENUS => $records])));
        foreach ($running as $title => $url) {
            $DB->set_field(self::ITEMS, 'url', $url, ['title' => $title . ' item']);
        }
        $result = $this->apply_all($this->source($this->file([self::MENUS => [$this->menu('Created')]])));
        foreach (array_keys($running) as $title) {
            $DB->set_field(self::MENUS, 'cssclass', 'edited', ['title' => $title]);
        }

        $this->assertSame([
            ['Script', false, plan::INVALID], ['Quoted', false, plan::INVALID], ['Named', false, plan::CHANGES],
            ['Created', true, plan::REMOVES],
        ], $this->restore_rows($result, self::MENUS));
        $this->apply_all(source::snapshot($result->snapshot));
        $this->assertSame('edited', $DB->get_field(self::MENUS, 'cssclass', ['title' => 'Script']));
        $this->assertSame('edited', $DB->get_field(self::MENUS, 'cssclass', ['title' => 'Quoted']));
        $this->assertNotSame('edited', $DB->get_field(self::MENUS, 'cssclass', ['title' => 'Named']), 'Control.');
    }

    /**
     * An item's address with a colon in its path is judged by what stands before the first one, unless it starts with a
     * slash: anything but an allowed scheme makes the menu invalid and writes nothing. The controls, written as given: an
     * allowed scheme before a number, an address of this site with a colon in its path, and relative addresses with a
     * colon in the query or the fragment.
     *
     * @return void
     */
    public function test_a_menu_item_address_is_judged_by_what_stands_before_its_colon(): void {
        global $DB;

        $refused = [
            'other:name',
            'other:1',
            'OTHER:80/a',
            'other/a:80',
            'other/a:{courseid}',
            '{courseurl}:1/a',
            ':#top',
        ];
        $records = [];
        foreach ($refused as $n => $url) {
            $records[] = $this->menu('Bad ' . $n, ['items' => [$this->item('I', ['url' => $url])]]);
        }
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        foreach ($refused as $n => $url) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], $url);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));
        $this->assertSame(0, $DB->count_records(self::ITEMS));

        $accepted = [
            'tel:112',
            'TEL:61999',
            'https:443/a',
            '/course/view.php/a:1/b',
            'course/view.php?next=a:b',
            '?next=a:b',
            '#a:b',
            '{pageurl}?next=a:b',
        ];
        $records = [];
        foreach ($accepted as $n => $url) {
            $records[] = $this->menu('Good ' . $n, ['items' => [$this->item('I' . $n, ['url' => $url])]]);
        }
        $this->apply_all($this->source($this->file([self::MENUS => $records])));
        foreach ($accepted as $n => $url) {
            $this->assertSame($url, $DB->get_field(self::ITEMS, 'url', ['title' => 'I' . $n]), 'Control: ' . $url);
        }
    }

    /**
     * A mail item's addresses Boost Union's form would refuse, or that it takes but that leave the href, make the menu
     * invalid and write nothing (the review of the third round's fix, 2026-12-04).
     *
     * build_mailto_href() prints the "to" list into the more menu's href unencoded, and validate_email() takes a quoted
     * local part with a quote and slashes in it. The refusals: such an address, an address with a quote after it, one
     * that is not an address, and a cc and a bcc with a quote or a character reference. The control: a list of valid
     * addresses in each field is written.
     *
     * @return void
     */
    public function test_a_mail_item_address_that_leaves_the_href_writes_nothing(): void {
        global $DB;

        $mailto = \theme_boost_union\smartmenu\smartmenu_item::TYPEMAILTO;
        $mail = fn(array $fields): array => $this->item('M', array_merge(['type' => $mailto, 'url' => ''], $fields));
        $refused = [
            ['email' => '"/onmouseover=alert(1)//"@example.com'],
            ['email' => 'a@example.com" onmouseover="x'],
            ['email' => 'not an address'],
            ['email' => 'a@example.com', 'email_cc' => '"x"@example.com'],
            ['email' => 'a@example.com', 'email_bcc' => 'a&#106;@example.com'],
        ];
        $records = [];
        foreach ($refused as $n => $fields) {
            $this->assertTrue(
                $n !== 0 || validate_email($fields['email']),
                'Precondition: validate_email() takes the quoted local part.'
            );
            $records[] = $this->menu('Bad ' . $n, ['items' => [$mail($fields)]]);
        }
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        foreach (array_keys($refused) as $n) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], 'Record ' . $n);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Good', ['items' => [$mail([
                'email' => 'a@example.com, b@example.com',
                'email_cc' => 'c@example.com',
                'email_bcc' => 'd@example.com',
            ])]]),
        ]])));
        $this->assertSame('a@example.com, b@example.com', $DB->get_field(self::ITEMS, 'email', ['title' => 'M']), 'Control.');
    }

    /**
     * A class list with a quote or an angle bracket makes the menu invalid and writes nothing, the providers' own
     * settings a file carries are never stored, and the preview marks a smart menu as code that reaches every page
     * (the third review of 2026-12-04, N3).
     *
     * Boost Union prints a menu's and an item's class list into a class attribute. The refusals: a menu's and an
     * item's class list each in a menu of its own. The controls: class lists of letters, digits, '-', '_' and spaces
     * are written, and the provider settings of the same file (a card size no form offers, a colour that would leave a
     * style attribute, in the shape Boost Union's upgrade gives the former card columns) stay empty.
     *
     * @return void
     */
    public function test_a_menu_class_list_its_form_refuses_writes_nothing(): void {
        global $DB;

        $refused = [
            ['items' => [$this->item('I', ['cssclass' => 'a"b'])]],
            ['items' => [$this->item('I', ['cssclass' => 'a<b'])]],
            ['cssclass' => 'x<y'],
            ['cssclass' => "x'y"],
        ];
        $records = [];
        foreach ($refused as $n => $extra) {
            $records[] = $this->menu('Bad ' . $n, $extra);
        }
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        foreach (array_keys($refused) as $n) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], 'Record ' . $n);
        }
        $this->assertTrue($plan->row(records::key(self::MENUS, 0))['code'], 'A smart menu is marked as code.');
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Good', [
                'cssclass' => 'my-menu other_2',
                'presentationdata' => '{"card":{"cardsize":99}}',
                'items' => [
                    $this->item('A', [
                        'cssclass' => 'x-y',
                        'presentationdata' => '{"card":{"textcolor":"\\"><b>","backgroundcolor":"url(x)"}}',
                    ]),
                ],
            ]),
        ]])));
        $menu = $DB->get_record(self::MENUS, ['title' => 'Good'], '*', MUST_EXIST);
        $item = $DB->get_record(self::ITEMS, ['title' => 'A'], '*', MUST_EXIST);
        $this->assertSame('my-menu other_2', $menu->cssclass);
        $this->assertSame('x-y', $item->cssclass, 'Control: a class list is written.');
        $this->assertStringNotContainsString('card', (string) $menu->presentationdata, 'A card size is not stored.');
        $this->assertStringNotContainsString('card', (string) $item->presentationdata, 'A card colour is not stored.');
    }

    /**
     * An item icon Boost Union's form does not offer makes the menu invalid and writes nothing.
     *
     * Boost Union's icon picker offers the keys of its icon map only, and it reads a stored icon back into that map as a
     * class list (\theme_boost_union\util\icons::get_fontawesome_icon_map()), so an icon from a file would put any class it names
     * on every icon of the site. The refusals: an icon key with classes after it, and a key the map lacks, each in a menu
     * of its own. The controls: a key of the map and an empty icon are written.
     *
     * @return void
     */
    public function test_an_item_icon_its_form_does_not_offer_writes_nothing(): void {
        global $DB;

        $known = array_values(array_filter(
            array_keys(\theme_boost_union\util\icons::build_fa_icon_map()),
            static fn(string $key): bool => str_starts_with($key, 'theme_boost_union:fa-')
        ))[0];
        $refused = [$known . ' position-fixed w-100 h-100', 'theme_boost_union:fa-no-such-icon-anywhere'];
        $records = [];
        foreach ($refused as $n => $icon) {
            $records[] = $this->menu('Bad ' . $n, ['items' => [$this->item('I' . $n, ['menuicon' => $icon])]]);
        }
        $source = $this->source($this->file([self::MENUS => $records]));
        $plan = applier::preview($source);
        foreach (array_keys($refused) as $n) {
            $this->assertSame(plan::INVALID, $plan->row(records::key(self::MENUS, $n))['status'], 'Icon ' . $n);
        }
        $this->apply_all($source);
        $this->assertSame(0, $DB->count_records(self::MENUS));

        $this->apply_all($this->source($this->file([self::MENUS => [
            $this->menu('Good', ['items' => [
                $this->item('Known', ['menuicon' => $known]),
                $this->item('None', ['menuicon' => '']),
            ]]),
        ]])));
        $this->assertSame($known, $DB->get_field(self::ITEMS, 'menuicon', ['title' => 'Known']), 'Control: a known icon.');
        $this->assertSame('', (string) $DB->get_field(self::ITEMS, 'menuicon', ['title' => 'None']), 'Control: no icon.');
    }

    /**
     * A branding record of the file as the preview of a delegate sees it.
     *
     * @param array $key The category key.
     * @param array $extra Fields to add or replace.
     * @return array The record.
     */
    private function branding(array $key, array $extra = []): array {
        return array_merge([
            'category' => $key,
            'layout' => 'solid',
            'owncolours' => 0,
            'overlay' => 78,
            'tagline' => 'Secret words',
            'defaultsort' => '',
            'publicdescription' => '',
            'publicdescriptionformat' => FORMAT_HTML,
        ], $extra);
    }

    /**
     * A manager of one category previews a file naming a category they cannot manage, mapped or not, in the invalid
     * and the unmappable case and as a duplicate: the row shows nothing of it. The administrator sees all of it, and
     * the delegate sees the row of the category they manage.
     *
     * @return void
     */
    public function test_the_preview_does_not_name_a_category_the_viewer_cannot_manage(): void {
        $closed = $this->getDataGenerator()->create_category(['name' => 'Closed Path', 'idnumber' => 'closed']);
        $managed = $this->getDataGenerator()->create_category(['name' => 'Managed Path', 'idnumber' => 'managed']);
        $this->getDataGenerator()->create_category(['name' => 'Second Path', 'idnumber' => 'second']);
        $lost = ['idnumber' => 'nosuchcategory', 'path' => ['Lost Path']];
        $closedkey = ['idnumber' => 'closed', 'path' => ['Closed Path']];
        $managedkey = ['idnumber' => 'managed', 'path' => ['Managed Path']];
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $coursectx = \context_coursecat::instance((int) $managed->id);
        assign_capability('moodle/category:manage', CAP_ALLOW, $roleid, $coursectx->id);
        role_assign($roleid, (int) $user->id, $coursectx->id);
        $configurer = $this->getDataGenerator()->create_role();
        assign_capability('theme/boost_union:configure', CAP_ALLOW, $configurer, \context_system::instance()->id);
        role_assign($configurer, (int) $user->id, \context_system::instance()->id);
        $systemrole = $this->getDataGenerator()->create_role();
        assign_capability('theme/boost_union:configure', CAP_ALLOW, $systemrole, \context_system::instance()->id);
        assign_capability('moodle/category:manage', CAP_ALLOW, $systemrole, \context_system::instance()->id);
        $systemuser = $this->getDataGenerator()->create_user();
        role_assign($systemrole, (int) $systemuser->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();

        $content = $this->file([self::BRANDING => [
            $this->branding($lost),
            $this->branding($closedkey),
            $this->branding($closedkey, ['overlay' => 'not a number']),
            $this->branding(['idnumber' => 'second', 'path' => ['Second Path']], ['layout' => 'nonsense']),
            $this->branding($closedkey, ['tagline' => 'Twice']),
            $this->branding($managedkey, ['layout' => 'nonsense']),
            $this->branding(['idnumber' => 'nosuchtoo', 'path' => ['Lost Too']], ['layout' => 'nonsense']),
        ]]);
        $rows = function (\stdClass $viewer) use ($content): array {
            $this->as($viewer);
            $plan = applier::preview($this->source($content));
            $out = [];
            foreach (range(0, 6) as $n) {
                $out[$n] = $plan->row(records::key(self::BRANDING, $n));
            }
            return $out;
        };

        $delegate = $rows($user);
        $this->assertSame(
            $delegate[0]['status'],
            $delegate[1]['status'],
            'A category that does not exist and one the viewer may not manage get one status.'
        );
        $this->assertSame(plan::NOTALLOWED, $delegate[1]['status']);
        $this->assertSame($delegate[0]['reason'], $delegate[1]['reason']);
        // Whatever made a hidden row fail, its status is the one a missing category gets: an invalid record of an existing
        // category would otherwise answer differently from the same record of a missing one.
        $this->assertSame(plan::NOTALLOWED, $delegate[2]['status'], 'A field of the wrong type.');
        $this->assertSame(plan::NOTALLOWED, $delegate[3]['status'], 'A value the branding refuses.');
        $this->assertSame(plan::NOTALLOWED, $delegate[4]['status'], 'The duplicate.');
        $this->assertSame($delegate[6]['status'], $delegate[3]['status'], 'The same refused value of a missing category.');
        $this->assertSame($delegate[6]['reason'], $delegate[3]['reason']);
        foreach ([0, 1, 2, 3, 4, 6] as $n) {
            $this->assertSame('', $delegate[$n]['title'], 'Record ' . $n . ' names nothing.');
            $this->assertStringNotContainsString('Path', json_encode($delegate[$n]), 'Record ' . $n);
            $this->assertStringNotContainsString('Secret', json_encode($delegate[$n]), 'Record ' . $n);
        }
        $this->assertSame('Managed Path', $delegate[5]['title'], 'Control: the category they manage is named.');
        $this->assertSame(plan::INVALID, $delegate[5]['status']);

        $system = $rows($systemuser);
        $this->assertSame('Lost Path', $system[0]['title'], 'A system-level manager sees the unmappable one.');
        $this->assertSame('Closed Path', $system[1]['title']);
        $this->assertSame('Closed Path', $system[2]['title']);
        $this->assertSame('Second Path', $system[3]['title']);
        $this->assertSame('Closed Path', $system[4]['title']);
        $this->assertNotSame('', $system[3]['reason']);
    }

    /**
     * A setting's plan row and a record's plan row live in one map, so no document may name a component or a file key
     * that spells a record's key: `records` as a component, or a file setting under `records/`. Both are refused whole,
     * as a malformed document, beside a document that names neither.
     *
     * @return void
     */
    public function test_a_manifest_cannot_name_a_key_a_record_row_uses(): void {
        $base = [
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => new \stdClass(),
            'files' => new \stdClass(),
            'records' => new \stdClass(),
        ];
        $component = ['records' => ['version' => 1, 'settings' => ['theme_boost_union_menus/0' => 'x']]];
        $files = ['records/theme_boost_union_menus/0' => []];
        foreach ([['components', $component], ['files', $files]] as [$field, $value]) {
            try {
                format::parse(json_encode(array_merge($base, [$field => $value])));
                $this->fail('A document naming ' . key($value) . ' must be refused.');
            } catch (refused $e) {
                $this->assertSame('settingstransfer_err_malformed', $e->errorcode);
            }
        }
        $fine = ['theme_boost_union' => ['version' => 1, 'settings' => ['sitecolor' => '#123456']]];
        $ordinary = array_merge($base, ['components' => $fine, 'files' => ['theme_boost_union/logo' => []]]);
        $parsed = format::parse(json_encode($ordinary));
        $this->assertArrayHasKey('theme_boost_union', $parsed['components'], 'Control: ordinary keys parse.');
    }

    /**
     * A manifest names each entry path once: a repeated path would be read and hashed again for each reference while
     * the zip's size caps count the entry once. Two distinct paths are the control.
     *
     * @return void
     */
    public function test_a_manifest_naming_a_path_twice_is_refused(): void {
        $entry = fn(string $path): array => [
            'path' => $path,
            'filepath' => '/',
            'filename' => 'a.png',
            'mimetype' => 'image/png',
            'sha1' => sha1('a'),
            'size' => 1,
        ];
        $document = fn(array $files, array $records = []): string => json_encode([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => new \stdClass(),
            'files' => $files ?: new \stdClass(),
            'records' => $records ?: new \stdClass(),
        ]);
        $one = $entry('files/one');
        $two = $entry('files/two');

        $parsed = format::parse($document(['theme_boost_union/logo' => [$one, $two]]), true);
        $this->assertCount(2, $parsed['files']['theme_boost_union/logo'], 'Control: two distinct paths are read.');

        $cases = [
            'in one list' => $document(['theme_boost_union/logo' => [$one, $one]]),
            'across two settings' => $document(['theme_boost_union/logo' => [$one], 'theme_boost_union/favicon' => [$one]]),
            'across a setting and a record' => $document(
                ['theme_boost_union/logo' => [$one]],
                [self::FLAVOURS => [['title' => 'F', 'files' => ['flavours_look_logo' => [$one]]]]]
            ),
            'in records' => $document([], [self::FLAVOURS => [
                ['title' => 'F', 'files' => ['flavours_look_logo' => [$two]]],
                ['title' => 'G', 'files' => ['flavours_look_logo' => [$two]]],
            ]]),
        ];
        foreach ($cases as $name => $content) {
            try {
                format::parse($content, true);
                $this->fail('A repeated path must be refused ' . $name . '.');
            } catch (refused $e) {
                $this->assertSame('settingstransfer_err_duplicatepath', $e->errorcode, $name);
            }
        }
    }
}
