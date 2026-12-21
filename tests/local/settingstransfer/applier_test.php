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
 * Theme Dimensions - Tests for the refusals of the settings import
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\event\settings_imported;

/**
 * The import writes a setting only where saving its settings page would, and only what the file and the ticks agree on.
 *
 * Every refusal is entered through applier::apply(), the method the entry script's POST calls, and asserts the stored
 * values unchanged beside a control that is accepted and changes them. The two settings the controls move are Boost
 * Union's "Back to top button" (a select of 'yes' and 'no') and the theme's plan card layout (a select of two layouts).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(applier::class)]
#[CoversClass(catalogue::class)]
#[CoversClass(plan::class)]
#[CoversClass(source::class)]
#[CoversClass(format::class)]
#[CoversClass(snapshots::class)]
#[CoversClass(exporter::class)]
#[CoversClass(refused::class)]
#[CoversClass(result::class)]
#[CoversClass(settings_imported::class)]
final class applier_test extends \advanced_testcase {
    /** @var string Boost Union's back to top button, a select of 'yes' and 'no'. */
    private const BACKTOTOP = 'theme_boost_union/backtotopbutton';

    /** @var string The theme's plan card layout, a select of 'horizontal' and 'vertical'. */
    private const LAYOUT = 'theme_dimensions/planscardlayout';

    /** @var string The setting of the fixture page, which only moodle/site:config may save. */
    private const FIXTURE = 'theme_dimensions/transferfixture';

    /**
     * Start every test as the administrator, with the two controls at known values.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->libdir . '/adminlib.php');
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();
        set_config('backtotopbutton', 'no', 'theme_boost_union');
        set_config('planscardlayout', 'horizontal', 'theme_dimensions');
        $this->as(get_admin());
    }

    /**
     * Log in as a user and build the admin tree as that user sees it, as a request of theirs would.
     *
     * @param \stdClass $user The user.
     * @return void
     */
    private function as(\stdClass $user): void {
        $this->setUser($user);
        admin_get_root(true);
    }

    /**
     * A user who holds theme/boost_union:configure and moodle/tag:manage in the system context, not moodle/site:config.
     *
     * @return \stdClass The user.
     */
    private function delegate(): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        $system = \context_system::instance();
        assign_capability('theme/boost_union:configure', CAP_ALLOW, $roleid, $system->id);
        // Core builds the theme settings, Boost Union's category included, only for a holder of moodle/site:config,
        // moodle/my:configsyspages or moodle/tag:manage (admin/settings/appearance.php): a manager holds the last two.
        assign_capability('moodle/tag:manage', CAP_ALLOW, $roleid, $system->id);
        role_assign($roleid, (int) $user->id, $system->id);
        accesslib_clear_all_caches_for_unit_testing();
        return $user;
    }

    /**
     * Add a page to Boost Union's category that only moodle/site:config may open, holding one setting of the theme.
     *
     * Rebuilt into the tree of the current user, so it is called after as().
     *
     * @return void
     */
    private function fixture_page(): void {
        $page = new \admin_settingpage('theme_dimensions_transferfixture', 'Fixture page', 'moodle/site:config');
        $page->add(new \admin_setting_configtext(self::FIXTURE, 'Fixture setting', '', 'a'));
        admin_get_root()->add('theme_boost_union', $page);
    }

    /**
     * The JSON of a transfer file.
     *
     * @param array $settings Values by 'component/name' key.
     * @param array $top Top-level keys to set or replace.
     * @return string The file's content.
     */
    private function file(array $settings, array $top = []): string {
        $components = [];
        foreach ($settings as $key => $value) {
            [$component, $name] = explode('/', $key, 2);
            $components[$component]['settings'][$name] = $value;
        }
        $document = array_merge([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'exported' => '2026-12-02T18:00:00+00:00',
            'source' => ['release' => '5.3', 'branch' => '503'],
            'components' => $components,
            'files' => new \stdClass(),
            'records' => new \stdClass(),
        ], $top);
        return json_encode($document);
    }

    /**
     * Put a file in a user's draft area, as the file picker leaves it.
     *
     * @param string $content The file's content.
     * @param \stdClass|null $owner The draft's owner; the current user when null.
     * @return int The draft item id.
     */
    private function draft(string $content, ?\stdClass $owner = null): int {
        global $USER;

        $userid = $owner ? (int) $owner->id : (int) $USER->id;
        $itemid = random_int(1, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($userid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => 'settings.json',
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
     * The two controls as stored.
     *
     * @return array The stored values of the back to top button and the plan card layout.
     */
    private function controls(): array {
        return [
            get_config('theme_boost_union', 'backtotopbutton'),
            get_config('theme_dimensions', 'planscardlayout'),
        ];
    }

    /**
     * Without theme/boost_union:configure nothing is read or written; the administrator's same call writes.
     *
     * @return void
     */
    public function test_a_user_without_the_capability_is_refused(): void {
        $draft = $this->draft($this->file([self::BACKTOTOP => 'yes']));
        $user = $this->getDataGenerator()->create_user();
        $this->as($user);
        $userdraft = $this->draft($this->file([self::BACKTOTOP => 'yes']));
        try {
            $this->apply(source::draft($userdraft), [self::BACKTOTOP]);
            $this->fail('A user without the capability must be refused.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->assertSame(['no', 'horizontal'], $this->controls());

        $this->as(get_admin());
        $result = $this->apply(source::draft($draft), [self::BACKTOTOP]);
        $this->assertSame(1, $result->applied);
        $this->assertSame(['yes', 'horizontal'], $this->controls(), 'Control: the administrator writes.');
    }

    /**
     * Without the session key, or with another one, nothing is written; with it the same call writes.
     *
     * @return void
     */
    public function test_an_apply_without_the_session_key_is_refused(): void {
        $draft = $this->draft($this->file([self::BACKTOTOP => 'yes']));
        unset($_POST['sesskey'], $_GET['sesskey']);
        try {
            applier::apply(source::draft($draft), [self::BACKTOTOP]);
            $this->fail('An apply without the session key must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('missingparam', $e->errorcode);
        }
        $_POST['sesskey'] = 'notthekey';
        try {
            applier::apply(source::draft($draft), [self::BACKTOTOP]);
            $this->fail('An apply with another session key must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidsesskey', $e->errorcode);
        }
        $this->assertSame(['no', 'horizontal'], $this->controls());

        $this->apply(source::draft($draft), [self::BACKTOTOP]);
        $this->assertSame(['yes', 'horizontal'], $this->controls(), 'Control: with the key it writes.');
    }

    /**
     * A delegate never writes a setting on a page moodle/site:config guards, ticked or not; the administrator does.
     *
     * @return void
     */
    public function test_a_delegate_does_not_write_a_setting_of_a_site_config_page(): void {
        $delegate = $this->delegate();
        $system = \context_system::instance();
        $this->assertTrue(has_capability('theme/boost_union:configure', $system, $delegate));
        $this->assertFalse(has_capability('moodle/site:config', $system, $delegate));
        set_config('transferfixture', 'a', 'theme_dimensions');

        $this->as($delegate);
        $this->fixture_page();
        $content = $this->file([self::FIXTURE => 'b', self::BACKTOTOP => 'yes']);
        $draft = $this->draft($content);
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::NOTALLOWED, $plan->row(self::FIXTURE)['status']);
        $this->assertSame(plan::CHANGES, $plan->row(self::BACKTOTOP)['status']);
        $exported = exporter::document(catalogue::for_user(), format::COMPONENTS);
        $this->assertArrayNotHasKey('transferfixture', $exported['components']['theme_dimensions']['settings']);

        $result = $this->apply(source::draft($draft), [self::FIXTURE, self::BACKTOTOP]);
        $this->assertSame('a', get_config('theme_dimensions', 'transferfixture'), 'The delegate does not write it.');
        $this->assertSame('notapplied', $result->rows[self::FIXTURE]['outcome']);
        $this->assertSame(
            'yes',
            get_config('theme_boost_union', 'backtotopbutton'),
            'Control: the delegate writes a page of theirs.'
        );

        $this->as(get_admin());
        $this->fixture_page();
        $exported = exporter::document(catalogue::for_user(), format::COMPONENTS);
        $this->assertSame('a', $exported['components']['theme_dimensions']['settings']['transferfixture']);
        $this->apply(source::draft($this->draft($content)), [self::FIXTURE]);
        $this->assertSame('b', get_config('theme_dimensions', 'transferfixture'), 'Control: the administrator writes it.');
    }

    /**
     * A key of another component, a core setting among them, is not a setting of this site and is never written; nor is a
     * setting this theme retired (the extra SCSS inheritance, 2026100713), which an older export still carries.
     *
     * @return void
     */
    public function test_a_core_setting_is_not_written(): void {
        $forcelogin = get_config('core', 'forcelogin');
        $retired = 'theme_dimensions/extrascssinheritance';
        $draft = $this->draft($this->file([
            'core/forcelogin' => '1',
            'local_other/thing' => 'x',
            $retired => '1',
            self::BACKTOTOP => 'yes',
        ]));
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::UNKNOWN, $plan->row('core/forcelogin')['status']);
        $this->assertSame(plan::UNKNOWN, $plan->row('local_other/thing')['status']);
        $this->assertSame(plan::UNKNOWN, $plan->row($retired)['status']);

        $result = $this->apply(source::draft($draft), ['core/forcelogin', 'local_other/thing', $retired, self::BACKTOTOP]);
        $this->assertSame($forcelogin, get_config('core', 'forcelogin'));
        $this->assertFalse(get_config('local_other', 'thing'));
        $this->assertFalse(get_config('theme_dimensions', 'extrascssinheritance'));
        $this->assertSame('notapplied', $result->rows['core/forcelogin']['outcome']);
        $this->assertSame('yes', get_config('theme_boost_union', 'backtotopbutton'), 'Control: the theme setting is written.');
    }

    /**
     * An internal key of an allowed component, which no settings page holds, is never written.
     *
     * @return void
     */
    public function test_an_internal_key_is_not_written(): void {
        $version = get_config('theme_boost_union', 'version');
        $draft = $this->draft($this->file(['theme_boost_union/version' => '1', self::BACKTOTOP => 'yes']));
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::UNKNOWN, $plan->row('theme_boost_union/version')['status']);

        $this->apply(source::draft($draft), ['theme_boost_union/version', self::BACKTOTOP]);
        $this->assertSame($version, get_config('theme_boost_union', 'version'));
        $this->assertSame('yes', get_config('theme_boost_union', 'backtotopbutton'), 'Control.');
    }

    /**
     * A select value outside its choices is invalid on the preview and stays unwritten when ticked.
     *
     * @return void
     */
    public function test_a_select_value_outside_its_choices_is_invalid(): void {
        $draft = $this->draft($this->file([self::BACKTOTOP => 'maybe', self::LAYOUT => 'vertical']));
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::INVALID, $plan->row(self::BACKTOTOP)['status']);
        $this->assertNotSame('', $plan->row(self::BACKTOTOP)['reason']);

        $result = $this->apply(source::draft($draft), [self::BACKTOTOP, self::LAYOUT]);
        $this->assertSame(['no', 'vertical'], $this->controls(), 'Only the valid control is written.');
        $this->assertSame('notapplied', $result->rows[self::BACKTOTOP]['outcome']);
        $this->assertSame('applied', $result->rows[self::LAYOUT]['outcome']);
    }

    /**
     * A value its setting stores differently than the file says is reported as not applied, after the write.
     *
     * The colour picker's validation is not public, so the preview cannot judge '0f6cbf' and calls it a change; the
     * setting stores '#0f6cbf', and the read back is what reports it.
     *
     * @return void
     */
    public function test_a_value_stored_otherwise_is_reported_as_not_applied(): void {
        set_config('brandcolor', '', 'theme_boost_union');
        $draft = $this->draft($this->file(['theme_boost_union/brandcolor' => '0f6cbf', self::LAYOUT => 'vertical']));
        $result = $this->apply(source::draft($draft), ['theme_boost_union/brandcolor', self::LAYOUT]);
        $this->assertSame('notapplied', $result->rows['theme_boost_union/brandcolor']['outcome']);
        $this->assertSame(
            get_string('settingstransfer_reason_readback', 'theme_dimensions'),
            $result->rows['theme_boost_union/brandcolor']['reason']
        );
        $this->assertSame('applied', $result->rows[self::LAYOUT]['outcome'], 'Control.');
    }

    /**
     * A posted key the file does not change is not written, whether the setting exists or not; the ticks only select.
     *
     * @return void
     */
    public function test_a_posted_key_outside_the_plan_is_not_written(): void {
        $draft = $this->draft($this->file([self::BACKTOTOP => 'yes']));
        $result = $this->apply(source::draft($draft), [self::LAYOUT, 'theme_dimensions/nosuchsetting']);
        $this->assertSame(['no', 'horizontal'], $this->controls(), 'Neither the posted key nor the unticked one.');
        $this->assertSame(0, $result->applied);
        $this->assertSame('notapplied', $result->rows[self::LAYOUT]['outcome']);
        $this->assertSame(0, count(snapshots::all()), 'Nothing applied, no snapshot.');

        $this->apply(source::draft($draft), [self::BACKTOTOP]);
        $this->assertSame(['yes', 'horizontal'], $this->controls(), 'Control: the ticked row of the plan is written.');
    }

    /**
     * Another user's draft is not a source for this user, by its item id alone.
     *
     * @return void
     */
    public function test_a_draft_of_another_user_is_refused(): void {
        $other = $this->getDataGenerator()->create_user();
        $theirs = $this->draft($this->file([self::BACKTOTOP => 'yes']), $other);
        foreach (['preview', 'apply'] as $door) {
            try {
                if ($door === 'preview') {
                    applier::preview(source::draft($theirs));
                } else {
                    $this->apply(source::draft($theirs), [self::BACKTOTOP]);
                }
                $this->fail("The {$door} of another user's draft must be refused.");
            } catch (refused $e) {
                $this->assertSame('settingstransfer_err_nosource', $e->errorcode);
            }
        }
        $this->assertSame(['no', 'horizontal'], $this->controls());

        $mine = $this->draft($this->file([self::BACKTOTOP => 'yes']));
        $this->apply(source::draft($mine), [self::BACKTOTOP]);
        $this->assertSame(['yes', 'horizontal'], $this->controls(), 'Control: the same file in my own draft.');
    }

    /**
     * The files that are refused whole, before anything is parsed or written.
     *
     * @return array Content and the expected error code.
     */
    public static function refused_files(): array {
        $valid = fn(array $top) => json_encode(array_merge([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => ['theme_boost_union' => ['settings' => ['backtotopbutton' => 'yes']]],
            'files' => new \stdClass(),
            'records' => new \stdClass(),
        ], $top));
        return [
            'over the cap' => [
                $valid(['padding' => str_repeat('a', format::MAX_JSON)]),
                'settingstransfer_err_toolarge',
            ],
            'not JSON' => ['{"format": "theme_dimensions_settingstransfer",', 'settingstransfer_err_notjson'],
            'another format' => [$valid(['format' => 'tool_admin_presets']), 'settingstransfer_err_wrongformat'],
            'a newer format version' => [$valid(['formatversion' => format::VERSION + 1]), 'settingstransfer_err_newerformat'],
            'files without a zip' => [
                $valid(['files' => ['theme_boost_union/logo' => [[
                    'path' => 'files/theme_boost_union/logo/1',
                    'filepath' => '/',
                    'filename' => 'logo.png',
                    'mimetype' => 'image/png',
                    'sha1' => sha1('logo'),
                    'size' => 4,
                ]]]]),
                'settingstransfer_err_needszip',
            ],
            'records not a map of lists' => [
                $valid(['records' => ['theme_boost_union_menus' => 'evil']]),
                'settingstransfer_err_malformed',
            ],
            'components not an object' => [$valid(['components' => 'all']), 'settingstransfer_err_malformed'],
        ];
    }

    /**
     * A file refused whole writes nothing; the valid file beside it writes.
     *
     * @param string $content The file's content.
     * @param string $errorcode The refusal expected.
     * @return void
     */
    #[DataProvider('refused_files')]
    public function test_a_refused_file_writes_nothing(string $content, string $errorcode): void {
        $draft = $this->draft($content);
        try {
            $this->apply(source::draft($draft), [self::BACKTOTOP]);
            $this->fail('The file must be refused.');
        } catch (refused $e) {
            $this->assertSame($errorcode, $e->errorcode);
        }
        $this->assertSame(['no', 'horizontal'], $this->controls());
        $this->assertSame(0, count(snapshots::all()));

        $this->apply(source::draft($this->draft($this->file([self::BACKTOTOP => 'yes']))), [self::BACKTOTOP]);
        $this->assertSame(['yes', 'horizontal'], $this->controls(), 'Control: a valid file writes.');
    }

    /**
     * A value longer than the cap is invalid, and its row is not written.
     *
     * @return void
     */
    public function test_a_value_over_its_cap_is_invalid(): void {
        $footnote = get_config('theme_boost_union', 'footnote');
        $long = str_repeat('a', format::MAX_VALUE + 1);
        $draft = $this->draft($this->file(['theme_boost_union/footnote' => $long, self::LAYOUT => 'vertical']));
        $this->assertSame(plan::INVALID, applier::preview(source::draft($draft))->row('theme_boost_union/footnote')['status']);
        $this->apply(source::draft($draft), ['theme_boost_union/footnote', self::LAYOUT]);
        $this->assertSame($footnote, get_config('theme_boost_union', 'footnote'));
        $this->assertSame('vertical', get_config('theme_dimensions', 'planscardlayout'), 'Control.');
    }

    /**
     * With the lock held elsewhere the import writes nothing, no snapshot either; with the lock it writes.
     *
     * @return void
     */
    public function test_an_import_without_the_lock_writes_nothing(): void {
        global $CFG;

        require_once($CFG->dirroot . '/theme/dimensions/tests/fixtures/refusing_lock_factory.php');
        $draft = $this->draft($this->file([self::BACKTOTOP => 'yes']));
        $CFG->lock_factory = \theme_dimensions\tests\refusing_lock_factory::class;
        try {
            $this->apply(source::draft($draft), [self::BACKTOTOP]);
            $this->fail('An import that cannot take the lock must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_locked', $e->errorcode);
        }
        $this->assertSame(['no', 'horizontal'], $this->controls());
        $this->assertSame(0, count(snapshots::all()));

        unset($CFG->lock_factory);
        $this->apply(source::draft($draft), [self::BACKTOTOP]);
        $this->assertSame(['yes', 'horizontal'], $this->controls(), 'Control: with the lock it writes.');
    }

    /**
     * An import keeps the values it replaced in a snapshot, says so in its event, and restoring the snapshot puts them back.
     *
     * @return void
     */
    public function test_a_snapshot_undoes_an_import(): void {
        global $DB;

        // The log store is an external observer: core holds its events until the test's transaction ends.
        $this->preventResetByRollback();
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        get_log_manager(true);
        $draft = $this->draft($this->file([self::BACKTOTOP => 'yes', self::LAYOUT => 'vertical']));
        $result = $this->apply(source::draft($draft), [self::BACKTOTOP, self::LAYOUT]);
        $events = $DB->get_records('logstore_standard_log', ['eventname' => '\\' . settings_imported::class]);
        $this->assertSame(['yes', 'vertical'], $this->controls());

        $files = snapshots::all();
        $this->assertCount(1, $files);
        $file = reset($files);
        $this->assertSame($result->snapshot, (int) $file->get_itemid());
        $kept = json_decode($file->get_content(), true);
        $this->assertSame(['backtotopbutton' => 'no'], $kept['components']['theme_boost_union']['settings']);
        $this->assertSame(['planscardlayout' => 'horizontal'], $kept['components']['theme_dimensions']['settings']);
        $this->assertNull($file->get_userid());
        $this->assertSame(\context_system::instance()->id, (int) $file->get_contextid());

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertSame((int) $file->get_id(), (int) $event->objectid);
        $this->assertSame('files', $event->objecttable);
        $this->assertSame((int) get_admin()->id, (int) $event->userid);
        $other = json_decode($event->other, true);
        $this->assertSame(['applied' => 2, 'notapplied' => 0, 'source' => source::DRAFT], $other);
        $this->assertSame([(int) $file->get_id() => (int) get_admin()->id], snapshots::appliers([$file]));

        $restore = source::snapshot($result->snapshot);
        $plan = applier::preview($restore);
        $this->assertSame(plan::CHANGES, $plan->row(self::BACKTOTOP)['status']);
        $this->apply($restore, [self::BACKTOTOP, self::LAYOUT]);
        $this->assertSame(['no', 'horizontal'], $this->controls(), 'The snapshot brings the replaced values back.');
        $this->assertCount(2, snapshots::all(), 'The restore kept what it replaced as well.');
    }

    /**
     * A snapshot that does not exist is not a source.
     *
     * @return void
     */
    public function test_a_missing_snapshot_is_refused(): void {
        try {
            applier::preview(source::snapshot(12345));
            $this->fail('A missing snapshot must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_nosource', $e->errorcode);
        }
    }

    /**
     * The eleventh snapshot removes the oldest; the newest ten stay.
     *
     * @return void
     */
    public function test_the_eleventh_snapshot_prunes_the_oldest(): void {
        $items = [];
        for ($i = 0; $i < snapshots::KEEP + 1; $i++) {
            $items[] = (int) snapshots::store('{}', 1000 + $i)->get_itemid();
        }
        $left = array_map(fn($file) => (int) $file->get_itemid(), snapshots::all());
        $this->assertCount(snapshots::KEEP, $left);
        $this->assertNotContains($items[0], $left, 'The oldest is gone.');
        $this->assertContains($items[1], $left, 'Control: the next oldest stays.');
        $this->assertSame(max($items), $left[0], 'Newest first.');
    }

    /**
     * The theme's file route serves no snapshot: every branch of theme_dimensions_pluginfile() refuses the area.
     *
     * A snapshot holds the settings it replaced, secrets of code settings included; it leaves the server only as the
     * page's POST download, behind the capability and the session key.
     *
     * @return void
     */
    public function test_the_file_route_serves_no_snapshot(): void {
        $file = snapshots::store('{}', 4242);
        $system = \context_system::instance();
        $args = [(int) $file->get_itemid(), $file->get_filename()];

        $this->assertNotNull(snapshots::get((int) $file->get_itemid()), 'Control: the snapshot is stored.');
        $this->assertFalse(\theme_dimensions\local\darklogo::serves($system, snapshots::AREA));
        $this->assertNotSame(\theme_dimensions\local\category\branding::AREA_FALLBACK, snapshots::AREA);
        $this->assertNull(\theme_dimensions\local\landing\publicfiles::resolve($system, snapshots::AREA, $args));
    }

    /**
     * Two snapshots stored in the same second get two item ids.
     *
     * @return void
     */
    public function test_two_snapshots_in_one_second_are_both_kept(): void {
        $first = snapshots::store('{"a":1}', 5000);
        $second = snapshots::store('{"a":2}', 5000);
        $this->assertNotSame((int) $first->get_itemid(), (int) $second->get_itemid());
        $this->assertCount(2, snapshots::all());
    }

    /**
     * A code setting is marked on its row; a select is not. A component of another version is a warning.
     *
     * @return void
     */
    public function test_code_rows_and_version_warnings(): void {
        $draft = $this->draft($this->file(
            ['theme_boost_union/footnote' => '<p>x</p>', self::BACKTOTOP => 'yes'],
            ['components' => [
                'theme_boost_union' => ['version' => 1, 'settings' => [
                    'footnote' => '<p>x</p>',
                    'backtotopbutton' => 'yes',
                ]],
            ]]
        ));
        $plan = applier::preview(source::draft($draft));
        $this->assertTrue($plan->row('theme_boost_union/footnote')['code']);
        $this->assertFalse($plan->row(self::BACKTOTOP)['code']);
        $this->assertSame(['theme_boost_union'], array_keys($plan->warnings()));

        $same = $this->draft($this->file([self::BACKTOTOP => 'yes'], ['components' => [
            'theme_boost_union' => [
                'version' => (int) get_config('theme_boost_union', 'version'),
                'settings' => ['backtotopbutton' => 'yes'],
            ],
        ]]));
        $this->assertSame([], applier::preview(source::draft($same))->warnings(), 'Control: the same version warns nothing.');
    }

    /**
     * Without theme/boost_union:configure the preview reads nothing of the file; the administrator's previews it.
     *
     * @return void
     */
    public function test_a_user_without_the_capability_cannot_preview(): void {
        $content = $this->file([self::BACKTOTOP => 'yes']);
        $this->as($this->getDataGenerator()->create_user());
        $draft = $this->draft($content);
        try {
            applier::preview(source::draft($draft));
            $this->fail('A user without the capability must not preview.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        $this->as(get_admin());
        $plan = applier::preview(source::draft($this->draft($content)));
        $this->assertSame(plan::CHANGES, $plan->row(self::BACKTOTOP)['status'], 'Control: the administrator previews.');
    }

    /**
     * A page whose check_access() admits the user while the plan is built and refuses afterwards is not written: the
     * writer takes its settings from core's finder, which asks the page again, not from the plan.
     *
     * @return void
     */
    public function test_the_finder_refuses_what_the_plan_let_through(): void {
        $draft = $this->draft($this->file(['theme_dimensions/findfixture' => 'b']));
        foreach ([1, 100] as $admits) {
            set_config('findfixture', 'a', 'theme_dimensions');
            $this->as(get_admin());
            $page = new class ('theme_dimensions_findfixture', 'Finder fixture', 'moodle/site:config') extends \admin_settingpage {
                /** @var int How many calls of check_access() still answer yes. */
                public int $admits = 1;

                /**
                 * Admit the first calls only.
                 *
                 * @return bool
                 */
                public function check_access() {
                    return $this->admits-- > 0;
                }
            };
            $page->admits = $admits;
            $page->add(new \admin_setting_configtext('theme_dimensions/findfixture', 'Finder setting', '', 'a'));
            admin_get_root()->add('theme_boost_union', $page);

            $result = $this->apply(source::draft($draft), ['theme_dimensions/findfixture']);
            if ($admits === 1) {
                $this->assertSame('notapplied', $result->rows['theme_dimensions/findfixture']['outcome']);
                $this->assertSame('a', get_config('theme_dimensions', 'findfixture'), 'The finder refuses it.');
            } else {
                $this->assertSame('b', get_config('theme_dimensions', 'findfixture'), 'Control: a page that admits is written.');
            }
        }
    }

    /**
     * A password setting and a setting of another component on a page of Boost Union's category are neither exported
     * nor written, whoever the user is; a plain setting of the theme beside them is the control.
     *
     * @return void
     */
    public function test_a_secret_or_foreign_setting_is_neither_exported_nor_written(): void {
        $secret = new \admin_setting_configpasswordunmask('theme_dimensions/transfersecret', 'Secret', '', '');
        $foreign = new \admin_setting_configtext('local_other/thing', 'Foreign', '', 'x');
        $plain = new \admin_setting_configtext('theme_dimensions/transferplain', 'Plain', '', 'p');
        $this->assertFalse(catalogue::exportable($secret));
        $this->assertFalse(catalogue::exportable($foreign));
        $this->assertTrue(catalogue::exportable($plain), 'Control: a plain setting of the theme moves.');

        $page = new \admin_settingpage('theme_dimensions_transferclasses', 'Classes fixture', 'moodle/site:config');
        $page->add($secret);
        $page->add($foreign);
        $page->add($plain);
        admin_get_root()->add('theme_boost_union', $page);
        set_config('transfersecret', 'topsecret', 'theme_dimensions');
        set_config('transferplain', 'p', 'theme_dimensions');
        $entries = catalogue::for_user()->entries();
        $this->assertArrayHasKey('theme_dimensions/transferplain', $entries);
        $this->assertArrayNotHasKey('theme_dimensions/transfersecret', $entries);
        $this->assertArrayNotHasKey('local_other/thing', $entries);

        $exported = json_encode(exporter::document(catalogue::for_user(), format::COMPONENTS));
        $this->assertStringContainsString('transferplain', $exported);
        $this->assertStringNotContainsString('topsecret', $exported);
        $this->assertStringNotContainsString('transfersecret', $exported);

        $draft = $this->draft($this->file(['theme_dimensions/transfersecret' => 'changed', 'local_other/thing' => 'y']));
        $plan = applier::preview(source::draft($draft));
        $this->assertSame(plan::UNKNOWN, $plan->row('theme_dimensions/transfersecret')['status']);
        $this->assertSame(plan::UNKNOWN, $plan->row('local_other/thing')['status']);
    }
}
