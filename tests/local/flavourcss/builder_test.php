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
 * Theme Dimensions - Tests for the flavour stylesheet builder
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\flavourcss;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The builder stores a flavour's sheet where Boost Union's styles.php reads it, and never a wrong one.
 *
 * No test compiles a real theme: the compiler is replaced. The real compile runs one flavour per process, in
 * cli/build_flavour_css.php.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(builder::class)]
final class builder_test extends \advanced_testcase {
    /** @var string A compiled sheet carrying the theme's marker. */
    private const SHEET = ':root{--dim-ds-surface-page:#fff}';

    /** @var int The global theme revision of every test. */
    private const REV = 1000;

    /** @var int The theme's sub-revision of every test. */
    private const SUBREV = 7;

    /**
     * A site on this theme, at known revisions, with no flavour sheet anywhere.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'dimensions');
        set_config('themerev', self::REV);
        set_config('themerev', self::SUBREV, 'theme_dimensions');
        $this->clear_stores();
    }

    /**
     * Leave no sheet for the next test: flavour ids restart with the sequences.
     *
     * @return void
     */
    protected function tearDown(): void {
        $this->clear_stores();
        parent::tearDown();
    }

    /**
     * A build stores the sheet in the three places, compiled with the flavour applied in the given direction.
     *
     * @param string $direction 'ltr' or 'rtl'.
     * @return void
     */
    #[DataProvider('directions')]
    public function test_a_build_fills_the_three_stores_with_the_flavour_applied(string $direction): void {
        $id = $this->flavour();
        $seen = [];
        $compiler = function (\core\output\theme_config $theme) use (&$seen): string {
            $seen[] = [$GLOBALS['themeboostunionappliedflavour'] ?? null, $theme->name, $theme->get_rtl_mode()];
            return self::SHEET;
        };

        $this->assertSame(builder::BUILT, $this->builder($compiler)->build($id, $direction));

        $this->assertSame([[$id, 'dimensions', $direction === 'rtl']], $seen);
        $this->assertArrayNotHasKey('themeboostunionappliedflavour', $GLOBALS);
        $this->assert_stored($id, $direction);
    }

    /**
     * The directions a sheet is built in.
     *
     * @return array
     */
    public static function directions(): array {
        return [
            'left to right' => ['ltr'],
            'right to left' => ['rtl'],
        ];
    }

    /**
     * The flavour global is gone even when the compile throws, so it cannot re-flavour what the process does next.
     *
     * @return void
     */
    public function test_the_flavour_global_is_unset_when_the_compile_throws(): void {
        $id = $this->flavour();
        $compiler = function (): string {
            throw new \RuntimeException('Sass error');
        };

        try {
            $this->builder($compiler)->build($id);
            $this->fail('The compile error was swallowed.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Sass error', $e->getMessage());
        }

        $this->assertArrayNotHasKey('themeboostunionappliedflavour', $GLOBALS);
        $this->assert_nothing_stored($id, self::REV, self::SUBREV);
    }

    /**
     * A sheet compiled while a reset moved a revision is discarded: the MUC key carries no revision.
     *
     * The control is the next build at the new revision, which stores.
     *
     * @param string|null $plugin The revision's plugin: null for the global one, theme_dimensions for the theme's.
     * @return void
     */
    #[DataProvider('revisions')]
    public function test_nothing_is_written_when_a_revision_moves_during_the_compile(?string $plugin): void {
        $id = $this->flavour();
        $moves = function () use ($plugin): string {
            set_config('themerev', ($plugin === null ? self::REV : self::SUBREV) + 1, $plugin);
            return self::SHEET;
        };

        $this->assertSame(builder::STALE, $this->builder($moves)->build($id));
        $this->assert_nothing_stored($id, self::REV, self::SUBREV);
        $this->assert_nothing_stored($id, self::REV + 1, self::SUBREV);
        $this->assert_nothing_stored($id, self::REV, self::SUBREV + 1);

        $this->assertSame(builder::BUILT, $this->builder()->build($id));
        $this->assertFileExists(builder::sheet_path(
            $plugin === null ? self::REV + 1 : self::REV,
            $plugin === null ? self::SUBREV : self::SUBREV + 1,
            $id,
            'ltr'
        ));
    }

    /**
     * A reset that lands while the sheet is being written is caught after the writes, and the writes are undone.
     *
     * The revisions answer as the database would to a reset that moved the revision after the compile: steady for
     * the two reads before it (before the lock, under it), moved at the third, after the writes. The control is a
     * second flavour whose revisions never move, which is stored.
     *
     * @return void
     */
    public function test_a_reset_landing_during_the_writes_is_undone(): void {
        $id = $this->flavour('Reset during the writes');
        $reads = 0;
        $moving = function () use (&$reads): array {
            $reads++;
            return [$reads <= 2 ? self::REV : self::REV + 1, self::SUBREV];
        };

        $this->assertSame(builder::STALE, $this->builder(null, null, $moving)->build($id));
        $this->assertSame(3, $reads);
        $this->assert_nothing_stored($id, self::REV, self::SUBREV);

        $steady = $this->flavour('No reset');
        $still = fn(): array => [self::REV, self::SUBREV];
        $this->assertSame(builder::BUILT, $this->builder(null, null, $still)->build($steady));
        $this->assert_stored($steady, 'ltr');
    }

    /**
     * A direction other than the two styles.php serves is refused before it reaches a cache key or a file name.
     *
     * @return void
     */
    public function test_an_unknown_direction_is_refused(): void {
        $id = $this->flavour();

        $this->expectException(\coding_exception::class);
        $this->builder(fn(): string => $this->fail('An unknown direction was compiled.'))->build($id, '../rtl');
    }

    /**
     * The two revisions a reset can move.
     *
     * @return array
     */
    public static function revisions(): array {
        return [
            'the global revision' => [null],
            'the theme sub-revision' => ['theme_dimensions'],
        ];
    }

    /**
     * Without the theme's lock nothing is compiled or written, and the caller hears "busy".
     *
     * @return void
     */
    public function test_a_lock_held_elsewhere_answers_busy(): void {
        $id = $this->flavour();
        $compiles = 0;
        $compiler = function () use (&$compiles): string {
            $compiles++;
            return self::SHEET;
        };

        $this->assertSame(builder::BUSY, $this->builder($compiler, $this->lock_factory(false))->build($id));

        $this->assertSame(0, $compiles);
        $this->assert_nothing_stored($id, self::REV, self::SUBREV);
    }

    /**
     * A sheet already there is neither recompiled nor locked for.
     *
     * @return void
     */
    public function test_a_sheet_already_there_is_left_alone(): void {
        $id = $this->flavour();
        $this->write_sheet($id, 'existing');
        $factory = $this->lock_factory(true);
        $compiler = fn(): string => $this->fail('A present sheet was recompiled.');

        $this->assertSame(builder::PRESENT, $this->builder($compiler, $factory)->build($id));

        $this->assertSame(0, $factory->asked);
        $this->assertSame('existing', file_get_contents(builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr')));
    }

    /**
     * A sheet a visitor's request built while the builder waited for the lock is not compiled a second time.
     *
     * @return void
     */
    public function test_a_sheet_built_while_waiting_for_the_lock_is_not_compiled_again(): void {
        $id = $this->flavour();
        $factory = $this->lock_factory(true, fn() => $this->write_sheet($id, 'built by a visitor'));
        $compiler = fn(): string => $this->fail('The sheet was compiled twice.');

        $this->assertSame(builder::PRESENT, $this->builder($compiler, $factory)->build($id));

        $this->assertSame(1, $factory->asked);
        $this->assertSame(1, $factory->released);
        $this->assertSame('built by a visitor', file_get_contents(builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr')));
    }

    /**
     * A compile that fell back to the precompiled sheet, without the theme's rules, is not stored.
     *
     * @return void
     */
    public function test_a_sheet_without_the_themes_rules_is_not_stored(): void {
        $id = $this->flavour();
        $factory = $this->lock_factory(true);

        try {
            $this->builder(fn(): string => 'body{color:red}', $factory)->build($id);
            $this->fail('A fallback sheet was accepted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('flavourcssfailed', $e->errorcode);
        }

        $this->assertSame(1, $factory->released);
        $this->assert_nothing_stored($id, self::REV, self::SUBREV);
    }

    /**
     * Nothing is built where nothing would be served.
     *
     * @param string $case Which precondition fails.
     * @return void
     */
    #[DataProvider('skips')]
    public function test_nothing_is_built_where_nothing_would_be_served(string $case): void {
        global $CFG;

        $id = $this->flavour();
        if ($case === 'designer') {
            $CFG->themedesignermode = 1;
        } else if ($case === 'theme') {
            set_config('theme', 'boost_union');
        } else {
            $id += 100;
        }
        $compiler = fn(): string => $this->fail('A sheet nobody would be served was compiled.');

        $this->assertSame(builder::SKIPPED, $this->builder($compiler)->build($id));
    }

    /**
     * The preconditions of a build.
     *
     * @return array
     */
    public static function skips(): array {
        return [
            'designer mode' => ['designer'],
            'another site theme' => ['theme'],
            'no such flavour' => ['missing'],
        ];
    }

    /**
     * The builder removes older revisions as Boost Union's styles.php does, and keeps the current ones.
     *
     * @return void
     */
    public function test_older_revisions_are_removed_and_current_ones_kept(): void {
        global $CFG;

        $id = $this->flavour('Built');
        $other = $this->flavour('Other');
        $dir = "{$CFG->localcachedir}/theme";
        $files = [
            'olderrev' => "{$dir}/" . (self::REV - 1) . "/dimensions/css/all_" . self::SUBREV . "_{$other}.css",
            'oldersubrev' => "{$dir}/" . self::REV . "/dimensions/css/all_" . (self::SUBREV - 1) . "_{$other}.css",
            'current' => "{$dir}/" . self::REV . "/dimensions/css/all_" . self::SUBREV . "_{$other}.css",
            'main' => "{$dir}/" . self::REV . "/dimensions/css/all_" . self::SUBREV . ".css",
        ];
        foreach ($files as $file) {
            make_writable_directory(dirname($file));
            file_put_contents($file, 'x');
        }

        $this->assertSame(builder::BUILT, $this->builder()->build($id));

        $this->assertFileDoesNotExist($files['olderrev']);
        $this->assertFileDoesNotExist($files['oldersubrev']);
        $this->assertFileExists($files['current']);
        $this->assertFileExists($files['main']);
    }

    /**
     * A machine without the file writes it from the shared MUC entry compiled at these revisions, and compiles nothing.
     *
     * This is a web server's own localcache directory (a new cron container, another node) beside the MUC entry they
     * all share. The MUC entry is left as it was: this process did not compile it.
     *
     * @param string $direction 'ltr' or 'rtl'.
     * @return void
     */
    #[DataProvider('directions')]
    public function test_a_build_writes_this_machines_files_from_a_stamped_entry(string $direction): void {
        $id = $this->flavour();
        $entry = builder::stamp(self::REV, self::SUBREV) . self::SHEET;
        $this->seed_entry($id, $entry, $direction);
        $factory = $this->lock_factory(true);
        $compiler = fn(): string => $this->fail('A sheet the shared cache held was compiled again.');

        $this->assertSame(builder::RESTORED, $this->builder($compiler, $factory)->build($id, $direction));

        $this->assertSame(1, $factory->released);
        $this->assert_stored($id, $direction);
    }

    /**
     * The planner's restore writes the files in its own process, without the theme's lock or a compile.
     *
     * The lock is held elsewhere for the whole test: a visitor's compile of another flavour must not hold it up.
     *
     * @return void
     */
    public function test_a_restore_takes_no_lock_and_compiles_nothing(): void {
        $id = $this->flavour();
        $this->seed_entry($id, builder::stamp(self::REV, self::SUBREV) . self::SHEET);
        $factory = $this->lock_factory(false);
        $compiler = fn(): string => $this->fail('A restore compiled.');

        $this->assertSame(builder::RESTORED, $this->builder($compiler, $factory)->restore($id));

        $this->assertSame(0, $factory->asked);
        $this->assert_stored($id, 'ltr');
    }

    /**
     * A restore leaves the shared disk's fallback sheet alone while it is there: a cron in a new container restores on
     * every run. The controls: the file gone, a restore writes it; a compile writes it over.
     *
     * @return void
     */
    public function test_a_restore_writes_the_fallback_only_where_it_is_gone(): void {
        global $CFG;
        $id = $this->flavour();
        $this->seed_entry($id, builder::stamp(self::REV, self::SUBREV) . self::SHEET);
        $this->builder()->restore($id);
        $sheet = builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr');
        $fallback = glob("{$CFG->tempdir}/theme/dimensions/*{$id}.css");
        $this->assertCount(1, $fallback, 'Control: gone, it is written.');
        file_put_contents($fallback[0], 'kept');

        unlink($sheet);
        $this->assertSame(builder::RESTORED, $this->builder()->restore($id));
        $this->assertFileExists($sheet);
        $this->assertSame('kept', file_get_contents($fallback[0]));

        unlink($sheet);
        \cache::make('core', 'postprocessedcss')->purge();
        $this->assertSame(builder::BUILT, $this->builder()->build($id));
        $this->assertNotSame('kept', file_get_contents($fallback[0]), 'Control: a compile writes it over.');
    }

    /**
     * An entry not stamped at the current revisions is compiled again, never copied; a restore answers null for it.
     *
     * Boost Union's styles.php stores its compile unstamped, and a theme build moves the sub-revision without purging the
     * entry, so its stamp names the old one. The longer sub-revision checks that the stamp is read whole, not as a
     * prefix. The control is the stamped entry of the test above.
     *
     * @param string $stamp The comment the entry starts with.
     * @return void
     */
    #[DataProvider('unrestorable')]
    public function test_an_entry_not_stamped_at_these_revisions_is_compiled_again(string $stamp): void {
        $id = $this->flavour();
        $this->seed_entry($id, $stamp . 'body{color:red}');
        $compiles = 0;
        $compiler = function () use (&$compiles): string {
            $compiles++;
            return self::SHEET;
        };
        $builder = $this->builder($compiler);

        $this->assertNull($builder->restore($id));
        $this->assertFileDoesNotExist(builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr'));

        $this->assertSame(builder::BUILT, $builder->build($id));
        $this->assertSame(1, $compiles);
        $this->assert_stored($id, 'ltr');
    }

    /**
     * Entries a restore must not copy.
     *
     * @return array
     */
    public static function unrestorable(): array {
        return [
            'unstamped, as Boost Union stores it' => [''],
            'an older sub-revision' => [builder::stamp(self::REV, self::SUBREV - 1)],
            'an older global revision' => [builder::stamp(self::REV - 1, self::SUBREV)],
            'a longer sub-revision' => [builder::stamp(self::REV, self::SUBREV * 10)],
        ];
    }

    /**
     * A reset landing while the restore writes removes this machine's file, and leaves the shared entry and fallback.
     *
     * The fallback the restore wrote is a whole sheet of the revisions before, which is what it is for. The control is
     * the same restore with steady revisions, which keeps the file.
     *
     * @return void
     */
    public function test_a_reset_landing_during_a_restore_removes_this_machines_file_alone(): void {
        $id = $this->flavour();
        $entry = builder::stamp(self::REV, self::SUBREV) . self::SHEET;
        $this->seed_entry($id, $entry);
        $reads = 0;
        $moving = function () use (&$reads): array {
            $reads++;
            return [$reads <= 1 ? self::REV : self::REV + 1, self::SUBREV];
        };

        $this->assertSame(builder::STALE, $this->builder(null, null, $moving)->restore($id));
        $this->assertSame(2, $reads);
        $this->assertFileDoesNotExist(builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr'));
        $this->assertSame($entry, file_get_contents(make_temp_directory('theme/dimensions') . "/all_{$id}.css"));
        $this->assertSame($entry, \cache::make('core', 'postprocessedcss')->get("dimensions_{$id}_ltr"));

        $still = fn(): array => [self::REV, self::SUBREV];
        $this->assertSame(builder::RESTORED, $this->builder(null, null, $still)->restore($id));
        $this->assert_stored($id, 'ltr');
    }

    /**
     * A restore a reset overtook never deletes a fallback sheet that was there before it: another process compiled it.
     *
     * The control is a compile a reset overtook, which wrote the fallback itself and removes it.
     *
     * @return void
     */
    public function test_a_stale_restore_leaves_the_fallback_it_did_not_write(): void {
        $id = $this->flavour();
        $this->seed_entry($id, builder::stamp(self::REV, self::SUBREV) . self::SHEET);
        $fallback = make_temp_directory('theme/dimensions') . "/all_{$id}.css";
        file_put_contents($fallback, 'kept');
        $moving = function (int $steady): \Closure {
            $reads = 0;
            return function () use (&$reads, $steady): array {
                $reads++;
                return [$reads <= $steady ? self::REV : self::REV + 1, self::SUBREV];
            };
        };

        $this->assertSame(builder::STALE, $this->builder(null, null, $moving(1))->restore($id));
        $this->assertFileDoesNotExist(builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr'));
        $this->assertSame('kept', file_get_contents($fallback));

        \cache::make('core', 'postprocessedcss')->purge();
        $this->assertSame(builder::STALE, $this->builder(null, null, $moving(2))->build($id));
        $this->assertFileDoesNotExist($fallback, 'Control: a compile removes the fallback it wrote.');
    }

    /**
     * A file the reset or another machine removed first is no warning: there is nothing left to undo.
     *
     * The control is the file of the second restore, still there, which is removed.
     *
     * @return void
     */
    public function test_an_undo_finding_the_file_gone_raises_no_warning(): void {
        $id = $this->flavour();
        $this->seed_entry($id, builder::stamp(self::REV, self::SUBREV) . self::SHEET);
        $sheet = builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr');
        $warnings = [];
        // PHPUnit takes warnings out of the level for its own handler, so the level a request runs at is set here.
        $level = error_reporting(E_ALL);
        set_error_handler(static function (int $number, string $message) use (&$warnings): bool {
            // A silenced warning still reaches a handler, with its level taken out of error_reporting().
            if (error_reporting() & $number) {
                $warnings[] = $message;
            }
            return true;
        });
        try {
            foreach ([true, false] as $gone) {
                $reads = 0;
                $there = null;
                $moving = function () use (&$reads, &$there, $gone, $sheet): array {
                    $reads++;
                    if ($reads > 1) {
                        $there = file_exists($sheet);
                        if ($gone) {
                            unlink($sheet);
                        }
                    }
                    return [$reads <= 1 ? self::REV : self::REV + 1, self::SUBREV];
                };
                $this->assertSame(builder::STALE, $this->builder(null, null, $moving)->restore($id));
                $this->assertTrue($there, 'The restore wrote the file before the revisions were read again.');
                $this->assertFileDoesNotExist($sheet);
            }
        } finally {
            restore_error_handler();
            error_reporting($level);
        }
        $this->assertSame([], $warnings);
    }

    /**
     * A restore answers as a build does where there is nothing to write: a file already there, or nothing served.
     *
     * @param string $case Which precondition fails.
     * @return void
     */
    #[DataProvider('skips')]
    public function test_a_restore_writes_nothing_where_nothing_would_be_served(string $case): void {
        global $CFG;

        $id = $this->flavour();
        $this->seed_entry($id, builder::stamp(self::REV, self::SUBREV) . self::SHEET);
        $asked = $id;
        if ($case === 'designer') {
            $CFG->themedesignermode = 1;
        } else if ($case === 'theme') {
            set_config('theme', 'boost_union');
        } else {
            $asked += 100;
            $this->seed_entry($asked, builder::stamp(self::REV, self::SUBREV) . self::SHEET);
        }

        $this->assertSame(builder::SKIPPED, $this->builder()->restore($asked));
        $this->assertFileDoesNotExist(builder::sheet_path(self::REV, self::SUBREV, $asked, 'ltr'));
    }

    /**
     * A restore leaves a file already there alone, and refuses a direction styles.php does not serve.
     *
     * @return void
     */
    public function test_a_restore_keeps_a_present_file_and_refuses_an_unknown_direction(): void {
        $id = $this->flavour();
        $this->write_sheet($id, 'existing');
        $this->seed_entry($id, builder::stamp(self::REV, self::SUBREV) . self::SHEET);

        $this->assertSame(builder::PRESENT, $this->builder()->restore($id));
        $this->assertSame('existing', file_get_contents(builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr')));

        $this->expectException(\coding_exception::class);
        $this->builder()->restore($id, '../rtl');
    }

    /**
     * A builder with harmless collaborators: a marked sheet and the real lock.
     *
     * @param \Closure|null $compiler The compiler.
     * @param \core\lock\lock_factory|null $lockfactory The lock factory.
     * @param \Closure|null $revisions The reader of the revisions; null for the database.
     * @return builder
     */
    private function builder(
        ?\Closure $compiler = null,
        ?\core\lock\lock_factory $lockfactory = null,
        ?\Closure $revisions = null
    ): builder {
        return new builder(
            $compiler ?? fn(): string => self::SHEET,
            $lockfactory,
            0,
            $revisions
        );
    }

    /**
     * A Boost Union flavour that applies nowhere.
     *
     * @param string $title The title.
     * @return int The id.
     */
    private function flavour(string $title = 'Probe'): int {
        global $DB;

        return (int) $DB->insert_record('theme_boost_union_flavours', (object) [
            'title' => $title,
            'sort' => 1,
            'applytocohorts' => 0,
            'applytocategories' => 0,
        ]);
    }

    /**
     * A lock factory that grants or refuses, counts, and can run something before it answers.
     *
     * @param bool $grant Whether get_lock() grants the lock.
     * @param \Closure|null $before Run inside get_lock(), before it answers.
     * @return \core\lock\lock_factory
     */
    private function lock_factory(bool $grant, ?\Closure $before = null): \core\lock\lock_factory {
        $factory = new class ('core_theme_get_css_content') implements \core\lock\lock_factory {
            /** @var bool Whether get_lock() grants the lock. */
            public bool $grant = true;

            /** @var \Closure|null Run inside get_lock(), before it answers. */
            public ?\Closure $before = null;

            /** @var int How many times a lock was asked for. */
            public int $asked = 0;

            /** @var int How many locks were released. */
            public int $released = 0;

            /**
             * The interface's constructor.
             *
             * @param string $type The lock type.
             */
            public function __construct($type) {
            }

            /**
             * Supported.
             *
             * @return bool
             */
            public function supports_timeout() {
                return true;
            }

            /**
             * Supported.
             *
             * @return bool
             */
            public function supports_auto_release() {
                return true;
            }

            /**
             * Available.
             *
             * @return bool
             */
            public function is_available() {
                return true;
            }

            /**
             * Grant or refuse, after running the hook.
             *
             * @param string $resource The resource.
             * @param int $timeout The timeout.
             * @param int $maxlifetime The lifetime.
             * @return \core\lock\lock|false
             */
            public function get_lock($resource, $timeout, $maxlifetime = 86400) {
                $this->asked++;
                if ($this->before) {
                    ($this->before)();
                }
                return $this->grant ? new \core\lock\lock($resource, $this) : false;
            }

            /**
             * Count the release.
             *
             * @param \core\lock\lock $lock The lock.
             * @return bool
             */
            public function release_lock(\core\lock\lock $lock) {
                $this->released++;
                return true;
            }
        };
        $factory->grant = $grant;
        $factory->before = $before;

        return $factory;
    }

    /**
     * Put a sheet for the current revisions where styles.php reads it.
     *
     * @param int $id The flavour.
     * @param string $content The sheet.
     * @return void
     */
    private function write_sheet(int $id, string $content): void {
        $path = builder::sheet_path(self::REV, self::SUBREV, $id, 'ltr');
        make_writable_directory(dirname($path));
        file_put_contents($path, $content);
    }

    /**
     * Put a sheet in the shared MUC entry alone, as another machine's build leaves it.
     *
     * @param int $id The flavour.
     * @param string $css The entry.
     * @param string $direction 'ltr' or 'rtl'.
     * @return void
     */
    private function seed_entry(int $id, string $css, string $direction = 'ltr'): void {
        \cache::make('core', 'postprocessedcss')->set(builder::cache_key($id, $direction), $css);
    }

    /**
     * The sheet, stamped with the revisions of every test, is in the MUC entry, the localcache file and the tempdir.
     *
     * @param int $id The flavour.
     * @param string $direction 'ltr' or 'rtl'.
     * @return void
     */
    private function assert_stored(int $id, string $direction): void {
        global $CFG;

        $type = $direction === 'rtl' ? 'all-rtl' : 'all';
        $sheet = '/* theme_dimensions flavour sheet, revisions ' . self::REV . '_' . self::SUBREV . ' */' . self::SHEET;
        $this->assertSame($sheet, \cache::make('core', 'postprocessedcss')->get("dimensions_{$id}_{$direction}"));
        $this->assertSame($sheet, file_get_contents(
            "{$CFG->localcachedir}/theme/" . self::REV . "/dimensions/css/{$type}_" . self::SUBREV . "_{$id}.css"
        ));
        $this->assertSame($sheet, file_get_contents("{$CFG->tempdir}/theme/dimensions/{$type}_{$id}.css"));
    }

    /**
     * None of the three stores holds a sheet of this flavour.
     *
     * @param int $id The flavour.
     * @param int $rev The global revision to look under.
     * @param int $subrev The sub-revision to look under.
     * @return void
     */
    private function assert_nothing_stored(int $id, int $rev, int $subrev): void {
        global $CFG;

        $this->assertFalse(\cache::make('core', 'postprocessedcss')->get("dimensions_{$id}_ltr"));
        $this->assertFileDoesNotExist(builder::sheet_path($rev, $subrev, $id, 'ltr'));
        $this->assertFileDoesNotExist("{$CFG->tempdir}/theme/dimensions/all_{$id}.css");
    }

    /**
     * Empty the three stores.
     *
     * @return void
     */
    private function clear_stores(): void {
        global $CFG;
        require_once("{$CFG->libdir}/filelib.php");

        fulldelete("{$CFG->localcachedir}/theme");
        fulldelete("{$CFG->tempdir}/theme/dimensions");
        \cache::make('core', 'postprocessedcss')->purge();
    }
}
