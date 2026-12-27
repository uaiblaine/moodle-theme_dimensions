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
 * Theme Dimensions - Tests for the stored files of the settings transfer (phase 2)
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A zip moves the files of a stored file setting; every entry is checked against its manifest and its setting's rules.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(package::class)]
#[CoversClass(filesetting::class)]
#[CoversClass(format::class)]
#[CoversClass(exporter::class)]
#[CoversClass(applier::class)]
#[CoversClass(plan::class)]
#[CoversClass(snapshots::class)]
final class files_test extends \advanced_testcase {
    /** @var string The logo setting: web images, one file. */
    private const LOGO = 'theme_boost_union/logo';

    /** @var string The compact logo setting: web images, one file; the control of the row tests. */
    private const COMPACT = 'theme_boost_union/logocompact';

    /** @var string The additional resources setting: any type, any number of files. */
    private const RESOURCES = 'theme_boost_union/additionalresources';

    /** @var string Boost Union's uploaded snippets, a setting of its always-callback subclass. */
    private const SNIPPETS = 'theme_boost_union/uploadedsnippets';

    /** @var string The bytes of the site's logo before an import. */
    private const OLD = "\x89PNG old logo";

    /** @var string The bytes of the logo a file brings. */
    private const NEW = "\x89PNG new logo";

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
     * Put files in a setting's area of the system context and store its first path, as its write would.
     *
     * @param string $key The setting's 'component/name'; its area is named after it.
     * @param array $files Bytes by file name.
     * @return void
     */
    private function put(string $key, array $files): void {
        [$component, $name] = explode('/', $key, 2);
        $fs = get_file_storage();
        $system = \context_system::instance()->id;
        $fs->delete_area_files($system, $component, $name, 0);
        foreach ($files as $filename => $bytes) {
            $fs->create_file_from_string([
                'contextid' => $system,
                'component' => $component,
                'filearea' => $name,
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $filename,
            ], $bytes);
        }
        set_config($name, $files ? '/' . array_key_first($files) : '', $component);
    }

    /**
     * A setting's area as stored: content hash by file name.
     *
     * @param string $key The setting's 'component/name'.
     * @return array The files.
     */
    private function area(string $key): array {
        [$component, $name] = explode('/', $key, 2);
        $files = get_file_storage()->get_area_files(\context_system::instance()->id, $component, $name, 0, 'filename', false);
        $area = [];
        foreach ($files as $file) {
            $area[$file->get_filename()] = $file->get_contenthash();
        }
        return $area;
    }

    /**
     * One manifest entry for bytes.
     *
     * @param string $path The entry's name in the zip.
     * @param string $bytes The bytes.
     * @param string $filename The file name in the area.
     * @param string $filepath The folder in the area.
     * @return array The entry.
     */
    private function entry(string $path, string $bytes, string $filename, string $filepath = '/'): array {
        return [
            'path' => $path,
            'filepath' => $filepath,
            'filename' => $filename,
            'mimetype' => 'application/octet-stream',
            'sha1' => sha1($bytes),
            'size' => strlen($bytes),
        ];
    }

    /**
     * The manifest of a transfer file carrying files only.
     *
     * @param array $files Entries by setting key.
     * @param array $settings Values by setting key.
     * @return string The JSON.
     */
    private function manifest(array $files, array $settings = []): string {
        $components = [];
        foreach ($settings as $key => $value) {
            [$component, $name] = explode('/', $key, 2);
            $components[$component]['settings'][$name] = $value;
        }
        return json_encode([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => $components ?: new \stdClass(),
            'files' => $files,
            'records' => new \stdClass(),
        ]);
    }

    /**
     * The bytes of a zip.
     *
     * @param array $entries Bytes by entry name; a null manifest leaves manifest.json out.
     * @return string The zip.
     */
    private function zip(array $entries): string {
        $path = make_request_directory() . '/test.zip';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        foreach ($entries as $name => $bytes) {
            $zip->addFromString((string) $name, $bytes);
        }
        $zip->close();
        return file_get_contents($path);
    }

    /**
     * A draft of the current user holding one file.
     *
     * @param string $content The file's bytes.
     * @param string $filename The file's name.
     * @return source The draft.
     */
    private function draft(string $content, string $filename = 'settings.zip'): source {
        global $USER;

        $itemid = random_int(1, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance((int) $USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
        return source::draft($itemid);
    }

    /**
     * Apply with the session key in the request.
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
     * A zip moving one new logo, the control every refusal is set beside.
     *
     * @return string The zip.
     */
    private function logo_zip(): string {
        $path = 'files/theme_boost_union/logo/1';
        return $this->zip([
            'manifest.json' => $this->manifest([self::LOGO => [$this->entry($path, self::NEW, 'new.png')]]),
            $path => self::NEW,
        ]);
    }

    /**
     * A file setting whose area takes code is marked as code on its row, as a text area is (the fourth review of
     * 2026-12-04, F1): Boost Union compiles uploaded snippets into every page and serves additional resources of any type.
     *
     * @return void
     */
    public function test_a_file_setting_that_takes_code_is_marked_as_code(): void {
        $catalogue = catalogue::for_user();
        $this->assertTrue($catalogue->entry(self::SNIPPETS)['code'], 'Uploaded snippets take SCSS and archives of it.');
        $this->assertTrue($catalogue->entry(self::RESOURCES)['code'], 'Additional resources take any type of file.');
        $this->assertFalse($catalogue->entry(self::LOGO)['code'], 'Control: a logo takes web images only.');
        // Boost Union registers the font types only where config.php does not set customfiletypes, and never under PHPUnit;
        // without them its fonts setting takes any file, which is code.
        $this->assertTrue($catalogue->entry('theme_boost_union/customfonts')['code'], 'Unregistered fonts take any file.');
    }

    /**
     * Which accepted types make a stored file setting code: no restriction, a style sheet, a script, markup or an archive.
     *
     * @param mixed $types The setting's accepted_types option; null leaves core's default.
     * @param bool $code Whether the setting is code.
     * @return void
     */
    #[DataProvider('accepted_types_provider')]
    public function test_which_accepted_types_are_code($types, bool $code): void {
        $options = ($types === null) ? [] : ['accepted_types' => $types];
        $setting = new \core_admin\setting\setting\configstoredfile('theme_dimensions/probe', 'Probe', '', 'probe', 0, $options);
        $this->assertSame($code, filesetting::carries_code($setting));
    }

    /**
     * The premises of two cases of {@see accepted_types_provider()}: core registers `.scss` and not `.less`.
     *
     * The "not a registered type" case holds the read of an extension by its own spelling only while core does not know
     * it; if core registers `.less`, this fails and the case needs another unregistered extension.
     *
     * @return void
     */
    public function test_the_type_cases_read_what_core_registers(): void {
        $this->assertSame([], file_get_typegroup('extension', '.less'), 'Core does not register .less.');
        $this->assertSame(['.scss'], file_get_typegroup('extension', '.scss'), 'Core registers .scss.');
    }

    /**
     * Accepted types and whether they are code.
     *
     * @return array
     */
    public static function accepted_types_provider(): array {
        return [
            'core default' => [null, true],
            'star' => ['*', true],
            'star in a list' => [['web_image', '*'], true],
            'empty list' => [[], true],
            'scss' => [['.png', '.scss'], true],
            'less, not a registered type' => [['.png', '.less'], true],
            'upper case' => [['.CSS'], true],
            'zip' => [['.zip'], true],
            'web file group' => [['web_file'], true],
            'javascript' => ['.js', true],
            'web images' => ['web_image', false],
            'web images in a list' => [['web_image'], false],
            'fonts' => [['.eot', '.otf', '.svg', '.ttf', '.woff', '.woff2'], false],
            'a document' => [['.pdf'], false],
        ];
    }

    /**
     * The export carries the files of the stored file settings; an import of it puts them back, the first path too.
     *
     * @return void
     */
    public function test_an_export_moves_the_files_back(): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $this->put(self::RESOURCES, ['a.pdf' => 'first', 'b.txt' => 'second']);
        $built = exporter::build(catalogue::for_user(), format::COMPONENTS);
        $this->assertCount(3, $built['files'], 'The logo and the two resources are packed.');
        $this->assertSame(['old.png'], array_column($built['document']['files'][self::LOGO], 'filename'));
        $this->assertArrayNotHasKey('logo', $built['document']['components']['theme_boost_union']['settings']);
        $zip = file_get_contents(exporter::zip($built));

        $this->put(self::LOGO, ['other.png' => self::NEW]);
        $this->put(self::RESOURCES, []);
        $source = $this->draft($zip);
        $plan = applier::preview($source);
        $this->assertSame(plan::CHANGES, $plan->row(self::LOGO)['status']);
        $this->assertSame(plan::CHANGES, $plan->row(self::RESOURCES)['status']);
        $result = $this->apply($source, [self::LOGO, self::RESOURCES]);

        $this->assertSame(2, $result->applied);
        $this->assertSame(['old.png' => sha1(self::OLD)], $this->area(self::LOGO));
        $this->assertSame(['a.pdf' => sha1('first'), 'b.txt' => sha1('second')], $this->area(self::RESOURCES));
        $this->assertSame('/old.png', get_config('theme_boost_union', 'logo'));
        $this->assertSame(plan::UNCHANGED, applier::preview($this->draft($zip))->row(self::LOGO)['status']);
    }

    /**
     * The draft area a file setting's write is handed is the user's for that write only: it is gone when the write
     * succeeds and when the setting's own after-write code throws.
     *
     * @return void
     */
    public function test_the_draft_of_a_file_setting_is_forgotten_when_its_write_throws(): void {
        global $USER;

        $drafts = fn(): int => count(get_file_storage()->get_area_files(
            \context_user::instance((int) $USER->id)->id,
            'user',
            'draft',
            false,
            'id',
            false
        ));
        $source = $this->draft($this->logo_zip());
        $held = $drafts();
        $this->apply($source, [self::LOGO]);
        $this->assertSame($held, $drafts(), 'Control: a write that succeeds leaves no draft behind.');

        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $found = admin_find_write_settings(admin_get_root(), ['s_theme_boost_union_logo' => '1']);
        $setting = $found['s_theme_boost_union_logo'];
        require_once(__DIR__ . '/../../fixtures/failing_updatedcallback.php');
        $setting->set_updatedcallback('theme_dimensions\\tests\\fixtures\\failing_updatedcallback');
        $source = $this->draft($this->logo_zip());
        $held = $drafts();
        try {
            $this->apply($source, [self::LOGO]);
            $this->fail('The throw of the setting must reach the caller.');
        } catch (\RuntimeException $e) {
            $this->assertSame('after-write code failed', $e->getMessage());
        }
        $this->assertSame($held, $drafts(), 'The draft made for the write is gone.');
    }

    /**
     * With no file in any area the export stays JSON: the file settings are named with no files.
     *
     * @return void
     */
    public function test_an_export_without_files_is_json(): void {
        $this->put(self::LOGO, []);
        $built = exporter::build(catalogue::for_user(), format::COMPONENTS);
        foreach ($built['document']['files'] as $key => $entries) {
            $this->assertSame([], $entries, "{$key} holds no file.");
        }
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $this->assertNotEmpty(exporter::build(catalogue::for_user(), format::COMPONENTS)['files'], 'Control: a file is packed.');
    }

    /**
     * The names a manifest may not give an entry.
     *
     * @return array Cases.
     */
    public static function unsafe_paths(): array {
        return [
            'parent folder' => ['files/../manifest.json'],
            'leading slash' => ['/files/theme_boost_union/logo/1'],
            'backslash' => ['files/theme_boost_union\\logo\\1'],
            'NUL' => ["files/theme_boost_union/logo/1\0.png"],
            'outside files/' => ['manifest.json'],
        ];
    }

    /**
     * A manifest naming an unsafe entry is refused whole, before any entry is read; the safe one writes.
     *
     * @param string $path The entry's name in the manifest.
     * @return void
     */
    #[DataProvider('unsafe_paths')]
    public function test_an_unsafe_entry_name_is_refused(string $path): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $zip = $this->zip([
            'manifest.json' => $this->manifest([self::LOGO => [$this->entry($path, self::NEW, 'new.png')]]),
            'files/theme_boost_union/logo/1' => self::NEW,
        ]);
        try {
            $this->apply($this->draft($zip), [self::LOGO]);
            $this->fail('The manifest must be refused.');
        } catch (refused $e) {
            $this->assertSame('settingstransfer_err_unsafepath', $e->errorcode);
        }
        $this->assertSame(['old.png' => sha1(self::OLD)], $this->area(self::LOGO));

        $this->apply($this->draft($this->logo_zip()), [self::LOGO]);
        $this->assertSame(['new.png' => sha1(self::NEW)], $this->area(self::LOGO), 'Control: the safe name writes.');
    }

    /**
     * The archives refused whole: a JSON listing files, a zip without a manifest, bytes that are no zip, too many entries.
     *
     * @return void
     */
    public function test_archives_refused_whole(): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $listed = [self::LOGO => [$this->entry('files/theme_boost_union/logo/1', self::NEW, 'new.png')]];
        $many = ['manifest.json' => $this->manifest([])];
        for ($i = 0; $i < format::MAX_ZIP_ENTRIES; $i++) {
            $many['files/x/' . $i] = 'x';
        }
        $cases = [
            'settingstransfer_err_needszip' => [$this->manifest($listed), 'settings.json'],
            'settingstransfer_err_nomanifest' => [$this->zip(['files/theme_boost_union/logo/1' => self::NEW]), 'settings.zip'],
            'settingstransfer_err_badzip' => ["PK\x03\x04" . str_repeat('not a zip', 10), 'settings.zip'],
            'settingstransfer_err_toomanyentries' => [$this->zip($many), 'settings.zip'],
        ];
        foreach ($cases as $errorcode => [$content, $filename]) {
            try {
                $this->apply($this->draft($content, $filename), [self::LOGO]);
                $this->fail("{$errorcode}: the file must be refused.");
            } catch (refused $e) {
                $this->assertSame($errorcode, $e->errorcode);
            }
            $this->assertSame(['old.png' => sha1(self::OLD)], $this->area(self::LOGO), "{$errorcode}: nothing written.");
        }

        $empty = $this->manifest([self::LOGO => []]);
        $this->apply($this->draft($empty, 'settings.json'), [self::LOGO]);
        $this->assertSame([], $this->area(self::LOGO), 'Control: a JSON naming a file setting with no file empties it.');
    }

    /**
     * An entry whose bytes do not match the manifest, or that is missing, is an invalid row and writes nothing.
     *
     * @return void
     */
    public function test_an_entry_that_does_not_match_its_manifest_is_invalid(): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $this->put(self::RESOURCES, ['a.pdf' => 'first']);
        $this->put(self::COMPACT, ['old.png' => self::OLD]);
        $badsha = $this->entry('files/theme_boost_union/logo/1', self::NEW, 'new.png');
        $badsha['sha1'] = sha1('something else');
        $badsize = $this->entry('files/theme_boost_union/additionalresources/1', 'second', 'b.txt');
        $badsize['size']++;
        $missing = $this->entry('files/theme_boost_union/additionalresources/2', 'third', 'c.txt');
        $zip = $this->zip([
            'manifest.json' => $this->manifest([
                self::LOGO => [$badsha],
                self::RESOURCES => [$badsize, $missing],
                self::COMPACT => [$this->entry('files/theme_boost_union/logocompact/1', self::NEW, 'new.png')],
            ]),
            'files/theme_boost_union/logo/1' => self::NEW,
            'files/theme_boost_union/additionalresources/1' => 'second',
            'files/theme_boost_union/logocompact/1' => self::NEW,
        ]);
        $source = $this->draft($zip);
        $plan = applier::preview($source);
        $mismatch = get_string('settingstransfer_reason_entrymismatch', 'theme_dimensions');
        $this->assertSame([plan::INVALID, $mismatch], [$plan->row(self::LOGO)['status'], $plan->row(self::LOGO)['reason']]);
        $this->assertSame(plan::INVALID, $plan->row(self::RESOURCES)['status']);
        $this->assertFalse($plan->row(self::LOGO)['newfiles'][0]['matches']);

        $result = $this->apply($source, [self::LOGO, self::RESOURCES, self::COMPACT]);
        $this->assertSame(1, $result->applied);
        $this->assertSame(['old.png' => sha1(self::OLD)], $this->area(self::LOGO));
        $this->assertSame(['a.pdf' => sha1('first')], $this->area(self::RESOURCES));
        $this->assertSame(['new.png' => sha1(self::NEW)], $this->area(self::COMPACT), 'Control: the matching entry writes.');
    }

    /**
     * An entry over the per-entry cap is invalid, read no further than the cap.
     *
     * @return void
     */
    public function test_an_entry_over_its_cap_is_invalid(): void {
        $big = str_repeat('a', format::MAX_ZIP_ENTRY + 1);
        $zip = $this->zip([
            'manifest.json' => $this->manifest([
                self::RESOURCES => [$this->entry('files/theme_boost_union/additionalresources/1', $big, 'big.txt')],
            ]),
            'files/theme_boost_union/additionalresources/1' => $big,
        ]);
        unset($big);
        $plan = applier::preview($this->draft($zip));
        $this->assertSame(plan::INVALID, $plan->row(self::RESOURCES)['status']);
    }

    /**
     * Entries the manifest does not list are never read, and are reported.
     *
     * @return void
     */
    public function test_unlisted_entries_are_ignored_and_reported(): void {
        $path = 'files/theme_boost_union/logo/1';
        $zip = $this->zip([
            'manifest.json' => $this->manifest([self::LOGO => [$this->entry($path, self::NEW, 'new.png')]]),
            $path => self::NEW,
            '../evil.php' => '<?php',
            'files/extra' => 'x',
        ]);
        $plan = applier::preview($this->draft($zip));
        $this->assertSame(['../evil.php', 'files/extra'], $plan->ignored());
        $this->assertSame(plan::CHANGES, $plan->row(self::LOGO)['status'], 'Control: the listed entry is read.');
    }

    /**
     * The setting's own rules hold: accepted types, the most files, a plain name, no folder where it takes none.
     *
     * @return void
     */
    public function test_the_settings_rules_hold_for_each_file(): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $cases = [
            'type' => [[$this->entry('files/t/1', 'text', 'logo.txt')], ['files/t/1' => 'text']],
            'count' => [
                [$this->entry('files/c/1', self::NEW, 'a.png'), $this->entry('files/c/2', self::NEW, 'b.png')],
                ['files/c/1' => self::NEW, 'files/c/2' => self::NEW],
            ],
            'name' => [[$this->entry('files/n/1', self::NEW, '../a.png')], ['files/n/1' => self::NEW]],
            'folder' => [[$this->entry('files/f/1', self::NEW, 'a.png', '/sub/')], ['files/f/1' => self::NEW]],
        ];
        foreach ($cases as $case => [$entries, $bytes]) {
            $zip = $this->zip(['manifest.json' => $this->manifest([self::LOGO => $entries])] + $bytes);
            $source = $this->draft($zip);
            $this->assertSame(plan::INVALID, applier::preview($source)->row(self::LOGO)['status'], "{$case}: invalid.");
            $this->apply($source, [self::LOGO]);
            $this->assertSame(['old.png' => sha1(self::OLD)], $this->area(self::LOGO), "{$case}: nothing written.");
        }
        $this->apply($this->draft($this->logo_zip()), [self::LOGO]);
        $this->assertSame(['new.png' => sha1(self::NEW)], $this->area(self::LOGO), 'Control: a web image alone writes.');
    }

    /**
     * A file setting named among the values is invalid: its value is the path of its first file, written by core.
     *
     * @return void
     */
    public function test_a_file_setting_given_as_a_value_is_invalid(): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $source = $this->draft($this->manifest([], [self::LOGO => '/new.png']), 'settings.json');
        $this->assertSame(plan::INVALID, applier::preview($source)->row(self::LOGO)['status']);
        $this->apply($source, [self::LOGO]);
        $this->assertSame('/old.png', get_config('theme_boost_union', 'logo'));
    }

    /**
     * Boost Union's uploaded snippets move as files, through its own setting class.
     *
     * @return void
     */
    public function test_uploaded_snippets_move(): void {
        $path = 'files/theme_boost_union/uploadedsnippets/1';
        $scss = "/**\n * Snippet Title: Moved\n */\n.x { color: red; }\n";
        $zip = $this->zip([
            'manifest.json' => $this->manifest([self::SNIPPETS => [$this->entry($path, $scss, 'moved.scss')]]),
            $path => $scss,
        ]);
        $result = $this->apply($this->draft($zip), [self::SNIPPETS]);
        $this->assertSame(1, $result->applied);
        $this->assertSame(['moved.scss' => sha1($scss)], $this->area(self::SNIPPETS));
    }

    /**
     * The undo snapshot of a file setting is a zip holding the replaced files, and restoring it puts them back.
     *
     * @return void
     */
    public function test_a_snapshot_keeps_and_restores_the_files(): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $result = $this->apply($this->draft($this->logo_zip()), [self::LOGO]);
        $this->assertSame(['new.png' => sha1(self::NEW)], $this->area(self::LOGO));

        $snapshot = snapshots::get($result->snapshot);
        $this->assertStringEndsWith('.zip', $snapshot->get_filename());
        $restore = source::snapshot($result->snapshot);
        $this->assertSame(plan::CHANGES, applier::preview($restore)->row(self::LOGO)['status']);
        $this->apply($restore, [self::LOGO]);
        $this->assertSame(['old.png' => sha1(self::OLD)], $this->area(self::LOGO), 'The snapshot brings the old logo back.');
        $this->assertSame('/old.png', get_config('theme_boost_union', 'logo'));
    }

    /**
     * The theme's retired dark logos (2026100731), which an older export or snapshot still names, are not settings of this
     * site: neither an import nor a restore writes their value or their file, and what else the file holds is written.
     *
     * @return void
     */
    public function test_a_retired_dark_logo_is_neither_imported_nor_restored(): void {
        $file = 'theme_dimensions/logodark';
        $value = 'theme_dimensions/logocompactdark';
        $this->assertNull(catalogue::for_user()->entry($file), 'Precondition: the setting is gone.');
        $logopath = 'files/' . self::LOGO . '/1';
        $darkpath = 'files/' . $file . '/1';
        $manifest = $this->manifest([
            self::LOGO => [$this->entry($logopath, self::NEW, 'new.png')],
            $file => [$this->entry($darkpath, self::OLD, 'dark.png')],
        ], [$value => '/dark.png']);
        $packed = [$logopath => self::NEW, $darkpath => self::OLD];
        $snapshot = snapshots::store($manifest, 1000, array_map(static fn(string $bytes): array => [$bytes], $packed));
        $sources = [
            'import' => $this->draft($this->zip(['manifest.json' => $manifest] + $packed)),
            'restore' => source::snapshot((int) $snapshot->get_itemid()),
        ];

        foreach ($sources as $door => $source) {
            $this->put(self::LOGO, ['old.png' => self::OLD]);
            $plan = applier::preview($source);
            $this->assertSame(plan::UNKNOWN, $plan->row($file)['status'], $door);
            $this->assertSame(plan::UNKNOWN, $plan->row($value)['status'], $door);

            $result = $this->apply($source, [self::LOGO, $file, $value]);
            $this->assertSame(result::NOTAPPLIED, $result->rows[$file]['outcome'], $door);
            $this->assertSame(result::NOTAPPLIED, $result->rows[$value]['outcome'], $door);
            $this->assertSame(1, $result->applied, $door);
            $this->assertSame(['new.png' => sha1(self::NEW)], $this->area(self::LOGO), "Control: the {$door} wrote the logo.");
            foreach ([$file, $value] as $key) {
                $this->assertFalse(get_config('theme_dimensions', explode('/', $key)[1]), $door);
                $this->assertSame([], $this->area($key), $door);
            }
            $this->assertSame([], $this->area('theme_boost_union/logodarkmode'), "The {$door} guesses no successor.");
        }
    }

    /**
     * An entry whose bytes are another size than its manifest says is invalid on its own, with a matching control.
     *
     * @return void
     */
    public function test_an_entry_of_another_size_than_its_manifest_is_invalid(): void {
        $this->put(self::LOGO, ['old.png' => self::OLD]);
        $this->put(self::COMPACT, ['old.png' => self::OLD]);
        $badsize = $this->entry('files/theme_boost_union/logo/1', self::NEW, 'new.png');
        $badsize['size']++;
        $zip = $this->zip([
            'manifest.json' => $this->manifest([
                self::LOGO => [$badsize],
                self::COMPACT => [$this->entry('files/theme_boost_union/logocompact/1', self::NEW, 'new.png')],
            ]),
            'files/theme_boost_union/logo/1' => self::NEW,
            'files/theme_boost_union/logocompact/1' => self::NEW,
        ]);
        $source = $this->draft($zip);
        $plan = applier::preview($source);
        $this->assertSame(plan::INVALID, $plan->row(self::LOGO)['status']);
        $this->assertSame(plan::CHANGES, $plan->row(self::COMPACT)['status'], 'Control: the exact size is read.');

        $result = $this->apply($source, [self::LOGO, self::COMPACT]);
        $this->assertSame(1, $result->applied);
        $this->assertSame(['old.png' => sha1(self::OLD)], $this->area(self::LOGO));
        $this->assertSame(['new.png' => sha1(self::NEW)], $this->area(self::COMPACT));
    }

    /**
     * A zip whose entries sum above the total cap is refused whole, though each stays under the entry cap; one entry
     * fewer than the cap allows, the control, is read. The entries are one stored file of zeros added under several
     * names, which compress to almost nothing and are never read.
     *
     * @return void
     */
    public function test_a_zip_over_the_total_cap_is_refused_whole(): void {
        $dir = make_request_directory();
        $zeros = $dir . '/zeros.bin';
        $handle = fopen($zeros, 'wb');
        for ($i = 0; $i < format::MAX_ZIP_ENTRY / 1048576; $i++) {
            fwrite($handle, str_repeat("\0", 1048576));
        }
        fclose($handle);
        $per = (int) filesize($zeros);
        $this->assertSame(format::MAX_ZIP_ENTRY, $per);
        $entries = intdiv(format::MAX_ZIP_TOTAL, $per);

        foreach ([$entries - 1, $entries + 1] as $count) {
            $path = $dir . '/total' . $count . '.zip';
            $archive = new \ZipArchive();
            $archive->open($path, \ZipArchive::CREATE);
            $archive->addFromString('manifest.json', $this->manifest([]));
            for ($i = 0; $i < $count; $i++) {
                $archive->addFile($zeros, 'files/x/' . $i);
            }
            $archive->close();
            $source = $this->draft(file_get_contents($path));
            if ($count > $entries) {
                try {
                    applier::preview($source);
                    $this->fail('A zip over the total cap must be refused.');
                } catch (refused $e) {
                    $this->assertSame('settingstransfer_err_toolarge', $e->errorcode);
                }
            } else {
                $this->assertInstanceOf(plan::class, applier::preview($source), 'Control: a zip under the cap is read.');
            }
            unlink($path);
        }
    }
}
