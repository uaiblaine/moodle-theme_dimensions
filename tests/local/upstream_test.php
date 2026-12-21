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
 * Theme Dimensions - Tests for the upstream snapshots of the theme's copies
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Every copy of core or Boost Union code has a snapshot of its upstream, and every snapshot is today's upstream.
 *
 * The second test is the one that reddens on purpose: when core or Boost Union changes a template or a method
 * the theme copies, the copy has to be brought back to parity in the same change that takes the new upstream
 * in. scripts/upstream-merge.sh applies the upstream change to the copy and refreshes the snapshot.
 *
 * The tool_muprog code the theme mirrors is held the same way by its own test, which names the theme files to re-read
 * and skips where muprog is absent; the copies' half runs everywhere.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(upstream::class)]
final class upstream_test extends \advanced_testcase {
    /**
     * Each copy has its snapshot on disk, and no snapshot is left without a copy.
     *
     * @return void
     */
    public function test_every_copy_has_a_snapshot_and_every_snapshot_a_copy(): void {
        $expected = array_column(upstream::entries(), 'snapshot');

        $this->assertNotEmpty($expected);
        $this->assertSame($expected, upstream::snapshot_files());
    }

    /**
     * Every snapshot of a copy holds, byte for byte, the upstream the page would use today.
     *
     * All the stale ones are named at once, so one run lists the whole re-diff. tool_muprog's entries are the next
     * test's: this one runs wherever the theme does, GitHub's CI included.
     *
     * @return void
     */
    public function test_every_snapshot_is_todays_upstream(): void {
        $stale = [];
        foreach (upstream::entries() as $entry) {
            if ($entry['kind'] !== 'copy') {
                continue;
            }
            $snapshot = upstream::root() . '/' . $entry['snapshot'];
            if (!is_readable($snapshot) || file_get_contents($snapshot) !== $entry['text']) {
                $stale[] = "{$entry['copy']} (upstream {$entry['source']})";
            }
        }

        $this->assertSame(
            [],
            $stale,
            'Upstream changed since these copies were last re-diffed: run scripts/upstream-merge.sh, '
                . 'review the merged copies, and commit them with their refreshed snapshots.'
        );
    }

    /**
     * Every snapshot of the tool_muprog code the theme mirrors holds, byte for byte, today's muprog.
     *
     * Nothing is merged: each stale entry names the theme files to re-read against muprog's change. Skipped where
     * muprog is absent (GitHub's CI); the local gate installs it through .mdl-ci.yml.
     *
     * @return void
     */
    public function test_every_muprog_snapshot_is_todays_muprog(): void {
        if (!upstream::muprog()) {
            $this->markTestSkipped('tool_muprog is not installed (GitHub\'s CI): its snapshots are checked by the local '
                . 'gate, which installs it through .mdl-ci.yml.');
        }
        $stale = [];
        foreach (upstream::entries() as $entry) {
            if ($entry['kind'] !== 'muprog') {
                continue;
            }
            $snapshot = upstream::root() . '/' . $entry['snapshot'];
            if (!is_readable($snapshot) || file_get_contents($snapshot) !== $entry['text']) {
                $stale[] = "tool_muprog changed {$entry['source']}; re-read {$entry['reread']}, then refresh the snapshot "
                    . "{$entry['snapshot']}";
            }
        }

        $this->assertSame(
            [],
            $stale,
            'tool_muprog changed code the theme mirrors: re-read each theme file named, change it where muprog\'s change '
                . 'reaches it, then run scripts/upstream-merge.sh to refresh the snapshots and commit them together.'
        );
    }

    /**
     * Without tool_muprog the copies are still checked: muprog's entries and snapshots leave both sides, and only they.
     *
     * The site GitHub's CI is, seen on this one: the copies' entries are those of the full list, and their snapshots
     * the files left once muprog's are taken out. The full list is compared only where muprog is installed.
     *
     * @return void
     */
    public function test_without_muprog_only_muprogs_half_is_left_out(): void {
        $without = upstream::entries(false);
        $copies = array_column($without, 'snapshot');

        $this->assertContains('classes/output/core/course_renderer.php.coursecat_subcategories.upstream', $copies);
        $this->assertSame(['copy'], array_values(array_unique(array_column($without, 'kind'))));
        $this->assertSame($copies, upstream::snapshot_files(false));
        $this->assertSame([], array_intersect(upstream::muprog_snapshots(), $copies));
        if (!upstream::muprog()) {
            // Muprog's entries are read from muprog itself, so the full list exists only where it is installed.
            return;
        }
        $this->assertSame(
            array_values(array_filter(
                array_column(upstream::entries(true), 'snapshot'),
                static fn(string $path): bool => !in_array($path, upstream::muprog_snapshots(), true)
            )),
            $copies,
            'Leaving muprog out takes nothing else with it.'
        );
    }

    /**
     * A muprog entry is read from muprog's own class, not from the theme's override of it, and named for what to
     * re-read.
     *
     * The control: the theme's my_renderer overrides render_program(), so reading the method through the theme's class
     * would be the theme's own code.
     *
     * @return void
     */
    public function test_a_muprog_upstream_is_muprogs_own_code(): void {
        if (!upstream::muprog()) {
            $this->markTestSkipped('tool_muprog is not installed.');
        }
        $entries = array_column(upstream::entries(), null, 'snapshot');
        $entry = $entries['classes/output/tool_muprog/my_renderer.php.muprog_my_renderer_render_program.upstream'];

        $this->assertSame('tool_muprog\output\my\renderer::render_program', $entry['source']);
        $this->assertSame('muprog', $entry['kind']);
        $this->assertStringContainsString('classes/output/program_page.php', $entry['reread']);
        $this->assertStringStartsWith('    public function render_program(', $entry['text']);
        $this->assertSame(
            \theme_dimensions\output\tool_muprog\my_renderer::class,
            (new \ReflectionMethod(\theme_dimensions\output\tool_muprog\my_renderer::class, 'render_program'))
                ->getDeclaringClass()->getName()
        );

        $file = $entries['classes/local/programs/learnerpage.php.muprog_my_program.upstream'];
        $this->assertSame('tool_muprog/my/program.php', $file['source']);
        $this->assertStringContainsString("echo \$OUTPUT->header();", $file['text']);
    }

    /**
     * The upstream of a template is the one the parent theme renders: Boost Union's override shadows core's.
     *
     * The control for the resolution: theme_boost/primary-drawer-mobile exists in Boost and in Boost Union, and
     * the theme's copy is Boost Union's.
     *
     * @return void
     */
    public function test_a_template_upstream_is_the_parent_themes_override(): void {
        $entries = array_column(upstream::entries(), null, 'copy');
        $entry = $entries['templates/theme_boost/primary-drawer-mobile.mustache'];

        $this->assertStringEndsWith('/theme/boost_union/templates/theme_boost/primary-drawer-mobile.mustache', $entry['source']);
        $this->assertFileExists(
            \core_component::get_component_directory('theme_boost') . '/templates/primary-drawer-mobile.mustache'
        );
    }

    /**
     * The theme's own templates under a component's name have no upstream, and none of them may gain one unseen.
     *
     * If core or Boost Union ships one of these names, the theme's file becomes an override of it, and has to be
     * re-diffed and snapshotted like the others.
     *
     * @return void
     */
    public function test_the_own_templates_have_no_upstream(): void {
        $parent = \theme_config::load('dimensions')->parents[0];
        foreach (upstream::OWN_TEMPLATES as $name) {
            $this->assertFileExists(upstream::root() . '/templates/' . $name . '.mustache');
            try {
                $found = \core\output\mustache_template_finder::get_template_filepath($name, $parent);
            } catch (\moodle_exception $e) {
                $found = null;
            }
            $this->assertNull($found, "{$name} has an upstream now: take it out of OWN_TEMPLATES and snapshot it.");
        }
    }

    /**
     * The upstream of a method copy is the method it replaces, found through the parent class.
     *
     * The control: Boost Union's course renderer (and its intermediate class) does not override
     * coursecat_subcategories(), so the upstream is core_course_renderer's.
     *
     * @return void
     */
    public function test_a_method_upstream_is_the_method_the_copy_replaces(): void {
        $entries = array_column(upstream::entries(), null, 'snapshot');
        $entry = $entries['classes/output/core/course_renderer.php.coursecat_subcategories.upstream'];

        $this->assertSame('core_course_renderer::coursecat_subcategories', $entry['source']);
        $this->assertStringStartsWith('    protected function coursecat_subcategories(', $entry['text']);
        $this->assertStringEndsWith("    }\n", $entry['text']);
    }

    /**
     * The upstream of a function copy is read from its file's tokens, from its signature to its closing brace.
     *
     * Boost Union's flavours/styles.php serves a request from its top level, so it is never included. The control
     * is the function declared right after the one read: its signature is not in the text.
     *
     * @return void
     */
    public function test_a_function_upstream_is_read_from_its_file_without_including_it(): void {
        $entries = array_column(upstream::entries(), null, 'snapshot');
        $entry = $entries['classes/local/flavourcss/builder.php.store.upstream'];

        $this->assertSame(
            'theme/boost_union/flavours/styles.php::theme_boost_union_flavour_styles_generate_and_store',
            $entry['source']
        );
        $this->assertStringStartsWith('function theme_boost_union_flavour_styles_generate_and_store(', $entry['text']);
        $this->assertStringEndsWith("    return \$candidatesheet;\n}\n", $entry['text']);
        $this->assertStringNotContainsString('function theme_boost_union_flavour_styles_fallback_content', $entry['text']);
        $this->assertFalse(function_exists('theme_boost_union_flavour_styles_generate_and_store'));
    }

    /**
     * The upstream of a script copied whole is the script, verbatim, read as text: core's iCal feed, which the theme's
     * calendar answers in its place (classes/local/calendar/ical.php).
     *
     * @return void
     */
    public function test_a_whole_file_upstream_is_the_script_itself(): void {
        global $CFG;

        $entries = array_column(upstream::entries(), null, 'snapshot');
        $entry = $entries['classes/local/calendar/ical.php.export_execute.upstream'];

        $this->assertSame('calendar/export_execute.php', $entry['source']);
        $this->assertSame('classes/local/calendar/ical.php', $entry['copy']);
        $raw = (string) file_get_contents($CFG->dirroot . '/calendar/export_execute.php');
        $this->assertSame(upstream::masked($raw), $entry['text']);
        $this->assertStringNotContainsString('TO' . 'DO', $entry['text'], 'The leftover gate refuses the marker.');
        $this->assertSame(strlen($raw) + substr_count($raw, 'TO' . 'DO'), strlen($entry['text']), 'One byte per marker.');
        $this->assertStringContainsString("define('NO_MOODLE_COOKIES', true);", $entry['text']);
    }

    /**
     * A function the file does not declare is an error, never an empty upstream.
     *
     * @return void
     */
    public function test_a_function_the_file_does_not_declare_is_refused(): void {
        global $CFG;

        $this->expectException(\coding_exception::class);
        upstream::function_source($CFG->dirroot . '/theme/boost_union/flavours/styles.php', 'theme_boost_union_no_such_function');
    }
}
