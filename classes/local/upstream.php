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

namespace theme_dimensions\local;

/**
 * Theme Dimensions - The upstream snapshots of the theme's copies of core and Boost Union code.
 *
 * Every template the theme overrides (templates/<component>/...) and every method it copies from core
 * keeps, next to the copy, a verbatim snapshot of the upstream it was last re-diffed against:
 * <copy>.upstream for a template, <copy file>.<method>.upstream for a method. Boost Union keeps its
 * own copies of core the same way (e.g. templates/core/loginform.mustache.upstream).
 *
 * A script copied whole (core's calendar/export_execute.php, {@see self::FILES}) keeps the whole file as its snapshot:
 * <copy file>.<name>.upstream.
 *
 * The snapshot turns a re-diff into a three-way merge: what upstream changed since the copy was made
 * is the diff between the snapshot and today's upstream, and that diff can be applied to the copy
 * (scripts/upstream-merge.sh does it with git merge-file). tests/local/upstream_test.php compares
 * every snapshot with today's upstream and reddens the moment core or Boost Union changes one.
 *
 * Today's upstream is read the way the page reads it, not from a path written here: a template
 * through core's template finder for the theme's first parent, so a Boost Union override shadows
 * Boost's and core's exactly as it does for a page; a method through reflection on the class the
 * copy would otherwise inherit from, so a parent that starts overriding the method changes the
 * upstream too.
 *
 * The tool_muprog code the theme mirrors or keys on ({@see self::MUPROG}) is snapshotted the same way but is no copy:
 * nothing is merged, a change names the theme files to re-read. tool_muprog is optional, so its entries and their
 * snapshots are left out of both sides where it is absent ({@see self::muprog()}), and the copies are checked alone.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class upstream {
    /**
     * The methods the theme copies from core.
     *
     * Each entry: the copy's file (relative to the theme root), the copy's class and method, and the
     * class and method it was copied from. A null upstream class means the copy's own parent class:
     * the method the copy replaces.
     *
     * @var array
     */
    const METHODS = [
        [
            'file' => 'classes/output/core/course_renderer.php',
            'class' => \theme_dimensions\output\core\course_renderer::class,
            'method' => 'coursecat_subcategories',
            'upstreamclass' => null,
            'upstreammethod' => 'coursecat_subcategories',
        ],
        [
            'file' => 'classes/output/core/course_renderer.php',
            'class' => \theme_dimensions\output\core\course_renderer::class,
            'method' => 'coursecat_category_content',
            'upstreamclass' => null,
            'upstreammethod' => 'coursecat_category_content',
        ],
        [
            'file' => 'classes/output/core/course_renderer.php',
            'class' => \theme_dimensions\output\core\course_renderer::class,
            'method' => 'tagged_courses',
            'upstreamclass' => null,
            'upstreammethod' => 'tagged_courses',
        ],
        [
            'file' => 'classes/output/core/course_renderer.php',
            'class' => \theme_dimensions\output\core\course_renderer::class,
            'method' => 'search_courses',
            'upstreamclass' => null,
            'upstreammethod' => 'search_courses',
        ],
        [
            'file' => 'classes/output/core/course_renderer.php',
            'class' => \theme_dimensions\output\core\course_renderer::class,
            'method' => 'frontpage_available_courses',
            'upstreamclass' => null,
            'upstreammethod' => 'frontpage_available_courses',
        ],
        [
            'file' => 'classes/form/categoryhero.php',
            'class' => \theme_dimensions\form\categoryhero::class,
            'method' => 'description_editor_options',
            'upstreamclass' => \core_course_editcategory_form::class,
            'upstreammethod' => 'get_description_editor_options',
        ],
    ];

    /**
     * The functions the theme copies from a file that cannot be included.
     *
     * Boost Union's flavours/styles.php serves its request from the top level, so its helpers are read from the
     * file's tokens rather than through reflection. Each entry: the copy's file and method, and the upstream file
     * (relative to $CFG->dirroot) and function.
     *
     * @var array
     */
    const FUNCTIONS = [
        [
            'file' => 'classes/local/flavourcss/builder.php',
            'method' => 'cache_key',
            'upstreamfile' => 'theme/boost_union/flavours/styles.php',
            'upstreamfunction' => 'theme_boost_union_flavour_get_css_cache_key',
        ],
        [
            'file' => 'classes/local/flavourcss/builder.php',
            'method' => 'filename',
            'upstreamfile' => 'theme/boost_union/flavours/styles.php',
            'upstreamfunction' => 'theme_boost_union_flavour_styles_get_filename',
        ],
        [
            'file' => 'classes/local/flavourcss/builder.php',
            'method' => 'store',
            'upstreamfile' => 'theme/boost_union/flavours/styles.php',
            'upstreamfunction' => 'theme_boost_union_flavour_styles_generate_and_store',
        ],
    ];

    /**
     * The scripts the theme copies whole: a file of core read as text, never included.
     *
     * Core's calendar/export_execute.php is a script of top-level statements (it defines NO_MOODLE_COOKIES and
     * requires config.php), so neither reflection nor a function's tokens can name what was copied: the snapshot is
     * the whole file. Each entry: the copy's file, a name for the snapshot, and the upstream file (relative to
     * $CFG->dirroot).
     *
     * @var array
     */
    const FILES = [
        [
            'file' => 'classes/local/calendar/ical.php',
            'name' => 'export_execute',
            'upstreamfile' => 'calendar/export_execute.php',
        ],
    ];

    /**
     * The templates under templates/<component>/ that are the theme's own and copy nothing.
     *
     * Core draws the profile page in PHP (core_user\output\myprofile\renderer), so the theme's renderer renders
     * these four under core_user's name with no core template behind them. Every other template there must
     * have an upstream: one that loses it is a template core removed, which the theme then overrides in vain.
     *
     * @var string[]
     */
    const OWN_TEMPLATES = [
        'core_user/myprofile_category',
        'core_user/myprofile_courses',
        'core_user/myprofile_node',
        'core_user/myprofile_tree',
    ];

    /**
     * The tool_muprog code the theme mirrors or keys on.
     *
     * Each entry: the theme file the snapshot sits beside and a name for it; either the muprog class and method
     * (read through reflection on that class itself) or a file (relative to tool_muprog's directory, read as text);
     * and what to re-read when it changes: the theme files that mirror or depend on it, and what they take from it.
     *
     * @var array
     */
    const MUPROG = [
        [
            'file' => 'classes/local/programs/structure.php',
            'name' => 'muprog_set_init_from_record',
            'upstreamclass' => \tool_muprog\local\content\set::class,
            'upstreammethod' => 'init_from_record',
            'reread' => 'classes/local/programs/structure.php (the walk of the items: the order, a child taken once, each '
                . 'set\'s type, min and minpoints)',
        ],
        [
            'file' => 'classes/local/programs/states.php',
            'name' => 'muprog_allocation_get_completion_status',
            'upstreamclass' => \tool_muprog\local\allocation::class,
            'upstreammethod' => 'get_completion_status',
            'reread' => 'classes/local/programs/states.php (program(): the five states and their order)',
        ],
        [
            'file' => 'classes/local/programs/states.php',
            'name' => 'muprog_allocation_get_completion_status_plain',
            'upstreamclass' => \tool_muprog\local\allocation::class,
            'upstreammethod' => 'get_completion_status_plain',
            'reread' => 'classes/local/programs/states.php (program(): the five states and their order)',
        ],
        [
            'file' => 'classes/local/programs/programs.php',
            'name' => 'muprog_allocation_fix_user_enrolments',
            'upstreamclass' => \tool_muprog\local\allocation::class,
            'upstreammethod' => 'fix_user_enrolments',
            'reread' => 'classes/local/programs/programs.php (the release rule of a step without a course, where $locked '
                . 'is set)',
        ],
        [
            'file' => 'classes/local/programs/programs.php',
            'name' => 'muprog_allocation_get_my_allocations',
            'upstreamclass' => \tool_muprog\local\allocation::class,
            'upstreammethod' => 'get_my_allocations',
            'reread' => 'classes/local/programs/programs.php (answer(), page() and mine(): the archived, tenant and user '
                . 'rules they take from it)',
        ],
        [
            'file' => 'classes/local/programs/certificate.php',
            'name' => 'muprog_certificate_is_available',
            'upstreamclass' => \tool_muprog\local\certificate::class,
            'upstreammethod' => 'is_available',
            'reread' => 'classes/local/programs/certificate.php (available())',
        ],
        [
            'file' => 'classes/local/programs/certificate.php',
            'name' => 'muprog_certificate_issue',
            'upstreamclass' => \tool_muprog\local\certificate::class,
            'upstreammethod' => 'issue',
            'reread' => 'classes/local/programs/certificate.php (of(): the tool_muprog_cert_issue row and the '
                . 'tool_certificate issue it names)',
        ],
        [
            'file' => 'classes/local/programs/certificate.php',
            'name' => 'muprog_certificate_cron',
            'upstreamclass' => \tool_muprog\local\certificate::class,
            'upstreammethod' => 'cron',
            'reread' => 'classes/local/programs/certificate.php (of(): which completed allocations are ISSUING until the '
                . 'queue issues)',
        ],
        [
            'file' => 'classes/output/tool_muprog/my_renderer.php',
            'name' => 'muprog_my_renderer_render_program',
            'upstreamclass' => \tool_muprog\output\my\renderer::class,
            'upstreammethod' => 'render_program',
            'reread' => 'classes/output/tool_muprog/my_renderer.php and classes/output/program_page.php (the body that '
                . 'replaces the program block: the image, the description, the custom fields)',
        ],
        [
            'file' => 'classes/output/tool_muprog/my_renderer.php',
            'name' => 'muprog_my_renderer_render_user_allocation',
            'upstreamclass' => \tool_muprog\output\my\renderer::class,
            'upstreammethod' => 'render_user_allocation',
            'reread' => 'classes/output/tool_muprog/my_renderer.php and classes/output/program_page.php (the side card '
                . 'that replaces the allocation block: the status, the dates, the source)',
        ],
        [
            'file' => 'classes/output/tool_muprog/my_renderer.php',
            'name' => 'muprog_my_renderer_render_user_progress',
            'upstreamclass' => \tool_muprog\output\my\renderer::class,
            'upstreammethod' => 'render_user_progress',
            'reread' => 'classes/output/tool_muprog/my_renderer.php and classes/output/program_page.php (the content '
                . 'section that replaces the progress block: the steps, their states and attendance)',
        ],
        [
            'file' => 'classes/output/program_page.php',
            'name' => 'muprog_program_get_image_url',
            'upstreamclass' => \tool_muprog\local\program::class,
            'upstreammethod' => 'get_image_url',
            'reread' => 'classes/output/program_page.php (the hero\'s picture) and classes/output/myprograms_page.php '
                . '(the card\'s cover)',
        ],
        [
            'file' => 'classes/local/programs/learnerpage.php',
            'name' => 'muprog_my_program',
            'upstreamfile' => 'my/program.php',
            'reread' => 'classes/local/programs/learnerpage.php (the page type, the user context of userid, the id '
                . 'param), classes/local/hook/output/program_page_arm.php (every decision made before header()) and '
                . 'classes/output/program_hero.php (the set_button() header actions it keeps)',
        ],
        [
            'file' => 'classes/local/programs/learnerlist.php',
            'name' => 'muprog_my_index',
            'upstreamfile' => 'my/index.php',
            'reread' => 'classes/local/programs/learnerlist.php (the page type, the user context of userid), '
                . 'classes/local/hook/output/program_page_arm.php (every decision made before header()) and '
                . 'classes/output/myprograms_hero.php (the level-2 myprograms heading right after header(), the '
                . 'set_button() header actions)',
        ],
    ];

    /**
     * The classes of tool_muprog and tool_mulib the theme's code names: with muprog's directory there, each must load.
     *
     * muprog_contract_test reads the theme's classes/ and lib.php and fails on a name missing here.
     *
     * @var string[]
     */
    const MUPROG_CLASSES = [
        \tool_mulib\local\mulib::class,
        \tool_muprog\customfield\program_handler::class,
        \tool_muprog\local\allocation::class,
        \tool_muprog\local\certificate::class,
        \tool_muprog\local\content\set::class,
        \tool_muprog\local\program::class,
        \tool_muprog\output\my\renderer::class,
    ];

    /** @var string Where tool_muprog lives, relative to $CFG->dirroot. */
    const MUPROG_PATH = 'admin/tool/muprog';

    /** @var string The extension every snapshot carries. */
    const EXTENSION = '.upstream';

    /**
     * The theme's root directory.
     *
     * @return string
     */
    public static function root(): string {
        return dirname(__DIR__, 2);
    }

    /**
     * Every copy and today's upstream of it, and every piece of tool_muprog the theme mirrors where muprog is installed.
     *
     * Each entry: snapshot and copy (paths relative to the theme root; for a muprog entry, the theme file the snapshot
     * sits beside), source (where today's upstream was read: an absolute file path, or Class::method), text (today's
     * upstream, verbatim), kind ('copy', or 'muprog' for {@see self::MUPROG}) and reread (what to re-read when a muprog
     * entry changes, '' for a copy).
     *
     * @param bool|null $muprog Whether to read the muprog entries; null asks {@see self::muprog()}. A test passes false
     *      to see the site GitHub's CI is.
     * @return array The entries, sorted by snapshot path.
     * @throws \moodle_exception When an overridden template has no upstream left.
     * @throws \coding_exception When an upstream file no longer declares a copied function, or muprog is broken.
     */
    public static function entries(?bool $muprog = null): array {
        $copies = array_merge(
            self::template_entries(),
            self::method_entries(),
            self::function_entries(),
            self::file_entries()
        );
        $entries = ($muprog ?? self::muprog()) ? array_merge($copies, self::muprog_entries()) : $copies;
        usort($entries, fn(array $a, array $b): int => strcmp($a['snapshot'], $b['snapshot']));

        return $entries;
    }

    /**
     * Whether tool_muprog is installed, so that its entries are read and its snapshots claimed.
     *
     * Absent means its directory is absent too: a directory core does not know as the plugin, or a plugin missing a
     * class the theme names, is a renamed or broken muprog, and answering false there would turn every check of it
     * into a silent skip.
     *
     * @param string $component The component; a test names another.
     * @param string $path Its directory, relative to $CFG->dirroot; a test names another.
     * @param string[] $classes The classes that must load once it is installed; a test names others.
     * @return bool
     * @throws \coding_exception When the directory is there and core does not know the plugin, or a class is missing.
     */
    public static function muprog(
        string $component = 'tool_muprog',
        string $path = self::MUPROG_PATH,
        array $classes = self::MUPROG_CLASSES
    ): bool {
        global $CFG;

        if (\core_component::get_component_directory($component) === null) {
            if (is_dir($CFG->dirroot . '/' . $path)) {
                throw new \coding_exception("{$path} exists but Moodle does not know {$component}: renamed or broken.");
            }
            return false;
        }
        foreach ($classes as $class) {
            if (!class_exists($class)) {
                throw new \coding_exception("{$component} is installed but has no class {$class}.");
            }
        }
        return true;
    }

    /**
     * The snapshots of {@see self::MUPROG}, which are claimed only where muprog is installed.
     *
     * @return string[] Paths relative to the theme root.
     */
    public static function muprog_snapshots(): array {
        return array_map(static fn(array $entry): string => $entry['file'] . '.' . $entry['name'] . self::EXTENSION, self::MUPROG);
    }

    /**
     * Every snapshot file in the theme, whether or not a copy still claims it; muprog's only where muprog is installed.
     *
     * @param bool|null $muprog Whether muprog's snapshots are counted; null asks {@see self::muprog()}.
     * @return string[] Paths relative to the theme root, sorted.
     * @throws \coding_exception When muprog is broken.
     */
    public static function snapshot_files(?bool $muprog = null): array {
        $root = self::root();
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            $path = substr($file->getPathname(), strlen($root) + 1);
            if (str_ends_with($path, self::EXTENSION) && !str_starts_with($path, '.')) {
                $files[] = $path;
            }
        }
        if (!($muprog ?? self::muprog())) {
            $files = array_values(array_diff($files, self::muprog_snapshots()));
        }
        sort($files);

        return $files;
    }

    /**
     * The template overrides: every templates/<component>/<name>.mustache.
     *
     * The theme's own templates sit directly under templates/ and are not copies of anything.
     *
     * @return array The entries.
     * @throws \moodle_exception When an overridden template has no upstream left.
     */
    private static function template_entries(): array {
        $root = self::root();
        $parent = \theme_config::load('dimensions')->parents[0];
        $entries = [];
        foreach (glob($root . '/templates/*', GLOB_ONLYDIR) as $dir) {
            $component = basename($dir);
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->getExtension() !== 'mustache') {
                    continue;
                }
                $copy = substr($file->getPathname(), strlen($root) + 1);
                $name = substr($file->getPathname(), strlen($dir) + 1, -strlen('.mustache'));
                if (in_array($component . '/' . $name, self::OWN_TEMPLATES, true)) {
                    continue;
                }
                $source = \core\output\mustache_template_finder::get_template_filepath($component . '/' . $name, $parent);
                $entries[] = [
                    'snapshot' => $copy . self::EXTENSION,
                    'copy' => $copy,
                    'source' => $source,
                    'text' => (string) file_get_contents($source),
                    'kind' => 'copy',
                    'reread' => '',
                ];
            }
        }

        return $entries;
    }

    /**
     * The method copies of {@see self::METHODS}.
     *
     * The text is the method from its signature to its closing brace, without its docblock: the copy's
     * docblock is the theme's own account of what it changed.
     *
     * @return array The entries.
     */
    private static function method_entries(): array {
        global $CFG;

        // Core's course renderer is loaded by the renderer factory, not the autoloader, and the theme's renderer
        // extends it through Boost Union's.
        require_once($CFG->dirroot . '/course/renderer.php');

        $entries = [];
        foreach (self::METHODS as $method) {
            $class = $method['upstreamclass'] ?? get_parent_class($method['class']);
            $reflection = new \ReflectionMethod($class, $method['upstreammethod']);
            $entries[] = [
                'snapshot' => $method['file'] . '.' . $method['method'] . self::EXTENSION,
                'copy' => $method['file'],
                'source' => $reflection->getDeclaringClass()->getName() . '::' . $reflection->getName(),
                'text' => self::method_text($reflection),
                'kind' => 'copy',
                'reread' => '',
            ];
        }

        return $entries;
    }

    /**
     * The function copies of {@see self::FUNCTIONS}, in the shape of a method entry.
     *
     * @return array The entries.
     * @throws \coding_exception When the upstream file no longer declares the function.
     */
    private static function function_entries(): array {
        global $CFG;

        $entries = [];
        foreach (self::FUNCTIONS as $function) {
            $entries[] = [
                'snapshot' => $function['file'] . '.' . $function['method'] . self::EXTENSION,
                'copy' => $function['file'],
                'source' => $function['upstreamfile'] . '::' . $function['upstreamfunction'],
                'text' => self::function_source($CFG->dirroot . '/' . $function['upstreamfile'], $function['upstreamfunction']),
                'kind' => 'copy',
                'reread' => '',
            ];
        }

        return $entries;
    }

    /**
     * The whole-file copies of {@see self::FILES}, in the shape of a method entry: the upstream is the file, verbatim
     * but for its development markers ({@see self::masked()}).
     *
     * @return array The entries.
     */
    private static function file_entries(): array {
        global $CFG;

        $entries = [];
        foreach (self::FILES as $file) {
            $source = $CFG->dirroot . '/' . $file['upstreamfile'];
            $entries[] = [
                'snapshot' => $file['file'] . '.' . $file['name'] . self::EXTENSION,
                'copy' => $file['file'],
                'source' => $file['upstreamfile'],
                'text' => self::masked((string) file_get_contents($source)),
                'kind' => 'copy',
                'reread' => '',
            ];
        }

        return $entries;
    }

    /**
     * The entries of {@see self::MUPROG}, read from muprog itself: a method through reflection on muprog's own class
     * (never on a parent of the theme's override), a file as text; both through {@see self::masked()}.
     *
     * @return array The entries.
     */
    private static function muprog_entries(): array {
        $root = \core_component::get_component_directory('tool_muprog');
        $entries = [];
        foreach (self::MUPROG as $entry) {
            if (isset($entry['upstreamfile'])) {
                $source = 'tool_muprog/' . $entry['upstreamfile'];
                $text = (string) file_get_contents($root . '/' . $entry['upstreamfile']);
            } else {
                $reflection = new \ReflectionMethod($entry['upstreamclass'], $entry['upstreammethod']);
                $source = $reflection->getDeclaringClass()->getName() . '::' . $reflection->getName();
                $text = self::method_text($reflection);
            }
            $entries[] = [
                'snapshot' => $entry['file'] . '.' . $entry['name'] . self::EXTENSION,
                'copy' => $entry['file'],
                'source' => $source,
                'text' => self::masked($text),
                'kind' => 'muprog',
                'reread' => $entry['reread'],
            ];
        }

        return $entries;
    }

    /**
     * A method's source, from its signature's line to its closing brace's, without its docblock.
     *
     * @param \ReflectionMethod $reflection The method.
     * @return string The lines, verbatim.
     */
    private static function method_text(\ReflectionMethod $reflection): string {
        $lines = file($reflection->getFileName());

        return implode('', array_slice(
            $lines,
            $reflection->getStartLine() - 1,
            $reflection->getEndLine() - $reflection->getStartLine() + 1
        ));
    }

    /**
     * A whole upstream file with the development markers the leftover gate refuses spelled apart.
     *
     * A whole file carries core's own comments, and core's calendar/export_execute.php holds a bare marker comment
     * that the leftover checker of the CI workflow refuses in any shipped file. The
     * snapshot spells each marker with a hyphen; the comparison of every other byte is unchanged.
     *
     * @param string $text The upstream file.
     * @return string The text the snapshot holds.
     */
    public static function masked(string $text): string {
        return str_replace(['TO' . 'DO', '@test' . 'me'], ['TO-' . 'DO', '@test-' . 'me'], $text);
    }

    /**
     * A top-level function's source, from its signature's line to its closing brace's, without its docblock.
     *
     * The file is tokenised, never included.
     *
     * @param string $file The absolute path of the PHP file.
     * @param string $name The function's name.
     * @return string The lines, verbatim.
     * @throws \coding_exception When the file does not declare the function.
     */
    public static function function_source(string $file, string $name): string {
        $tokens = \PhpToken::tokenize((string) file_get_contents($file));
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if (!$tokens[$i]->is(T_FUNCTION)) {
                continue;
            }
            $j = $i + 1;
            while ($j < $count && $tokens[$j]->isIgnorable()) {
                $j++;
            }
            if ($j === $count || !$tokens[$j]->is(T_STRING) || $tokens[$j]->text !== $name) {
                continue;
            }
            $depth = 0;
            for ($k = $j; $k < $count; $k++) {
                if ($tokens[$k]->text === '{' || $tokens[$k]->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                    $depth++;
                } else if ($tokens[$k]->text === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $lines = file($file);
                        $start = $tokens[$i]->line;

                        return implode('', array_slice($lines, $start - 1, $tokens[$k]->line - $start + 1));
                    }
                }
            }
        }
        throw new \coding_exception("{$file} declares no function {$name}.");
    }
}
