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
 * Theme Dimensions - What the theme takes from tool_muprog, asked of muprog's own API.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\trails;
use theme_dimensions\local\category\fixture;
use theme_dimensions\local\category\navgroups;
use theme_dimensions\local\programfixture;
use theme_dimensions\local\upstream;
use theme_dimensions\output\myprograms_page;
use theme_dimensions\output\program_page;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../category/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/programshapes.php');

/**
 * The tables and columns, the vocabulary, the strings, the set rules, the certificate, the navigation key and the
 * program page's address the theme relies on, each asked of tool_muprog's real API so that a muprog release changing
 * one reddens here. The snapshots of the code the theme mirrors are upstream_test's.
 *
 * The scans of the theme's own code and the guard below run everywhere. The rest needs tool_muprog and skips where it
 * is absent (GitHub's CI), but FAILS where its directory is there and the plugin is unknown or a class the theme names
 * is missing: a renamed or broken muprog must not turn these tests into silent skips.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(upstream::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(structure::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(states::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(certificate::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(program_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(myprograms_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(trails::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(navgroups::class)]
final class muprog_contract_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    /**
     * @var array The tables the theme reads and, of each, the columns it reads: every SQL and $DB call of classes/
     *      and lib.php, and the fields of the rows muprog's API hands it.
     */
    private const SCHEMA = [
        'tool_certificate_issues' => ['id', 'code', 'userid', 'component', 'archived', 'templateid'],
        'tool_certificate_templates' => ['id'],
        'tool_muprog_allocation' => ['id', 'programid', 'userid', 'sourceid', 'timestart', 'timedue', 'timeend',
            'timecompleted', 'archived'],
        'tool_muprog_attendance' => ['id', 'itemid', 'userid', 'status'],
        'tool_muprog_cert' => ['programid'],
        'tool_muprog_cert_issue' => ['id', 'programid', 'allocationid', 'issueid'],
        'tool_muprog_completion' => ['id', 'allocationid', 'itemid', 'timecompleted'],
        'tool_muprog_item' => ['id', 'programid', 'type', 'topitem', 'courseid', 'previtemid', 'fullname', 'sequencejson',
            'minprerequisites', 'minpoints', 'points'],
        'tool_muprog_program' => ['id', 'contextid', 'fullname', 'draft', 'presentationjson', 'description',
            'descriptionformat'],
        'tool_muprog_source' => ['id', 'type'],
    ];

    /** @var string[] The tables of {@see SCHEMA} whose rows reach the theme through muprog's API, never by their name. */
    private const THROUGH_API = ['tool_muprog_allocation'];

    /** @var array A name spelled like a table that is not one => what it is. */
    private const NOT_TABLES = ['tool_muprog_programs' => 'the category navigation node key (local\category\navgroups)'];

    /** @var string[] The tool_muprog strings the theme reads; programstatus_<state> are those of states::program(). */
    private const STRINGS = [
        'myprograms',
        'programstatus_completed',
        'programstatus_failed',
        'programstatus_future',
        'programstatus_open',
        'programstatus_overdue',
        'sequencetype_allinanyorder',
        'sequencetype_allinorder',
        'sequencetype_atleast',
        'sequencetype_minpoints',
    ];

    /** @var string[] The placeholders the theme passes a set's rule string (programs::groups()). */
    private const RULE_PLACEHOLDERS = ['min', 'minpoints', 'total'];

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget();
    }

    /**
     * Skip without tool_muprog; fail where its directory is there but the plugin is unknown or broken.
     *
     * @return void
     */
    private function contract_or_skip(): void {
        try {
            $installed = upstream::muprog();
        } catch (\coding_exception $e) {
            $this->fail($e->getMessage());
        }
        if (!$installed) {
            $this->markTestSkipped('tool_muprog is not installed (GitHub\'s CI); the local gate installs it.');
        }
        $this->programs_or_skip();
    }

    /**
     * The PHP files of the theme's own code: classes/ and lib.php, snapshots never (they hold muprog's code).
     *
     * @return string[] Absolute paths.
     */
    private static function sources(): array {
        $root = upstream::root();
        $files = [$root . '/lib.php'];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/classes', \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        sort($files);
        return $files;
    }

    /**
     * The table names one source spells: in braces (SQL) or quoted (a $DB call's table argument).
     *
     * @param string $code The source.
     * @return string[] Unique, sorted.
     */
    private static function tables_in(string $code): array {
        preg_match_all("/\\{(tool_(?:muprog|certificate)_\\w+)\\}|'(tool_(?:muprog|certificate)_\\w+)'/", $code, $matches);
        $names = array_unique(array_filter(array_merge($matches[1], $matches[2])));
        sort($names);
        return $names;
    }

    /**
     * Where the directory of a plugin core does not know is there, or a class the plugin must have is missing, the
     * answer is an error, never "absent". The controls: no directory is absent, every class present is installed.
     *
     * @return void
     */
    public function test_a_broken_muprog_fails_instead_of_skipping(): void {
        $this->assertFalse(upstream::muprog('tool_nosuchplugin', 'admin/tool/nosuchplugin'));
        try {
            upstream::muprog('tool_nosuchplugin', 'theme/dimensions');
            $this->fail('A directory core does not know as the plugin reads as absent.');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('theme/dimensions exists but Moodle does not know', $e->getMessage());
        }

        $this->assertTrue(upstream::muprog('theme_dimensions', 'theme/dimensions', [upstream::class]));
        try {
            upstream::muprog('theme_dimensions', 'theme/dimensions', ['theme_dimensions\no_such_class']);
            $this->fail('A missing class reads as installed.');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('no class theme_dimensions\no_such_class', $e->getMessage());
        }
    }

    /**
     * Every class of tool_muprog or tool_mulib the theme's code names is one the guard requires, so a muprog that loses
     * it fails rather than skips. Comments are not code: a docblock's name loads nothing.
     *
     * @return void
     */
    public function test_every_class_the_theme_names_is_in_the_contract(): void {
        $named = [];
        foreach (self::sources() as $file) {
            foreach (\PhpToken::tokenize((string) file_get_contents($file)) as $token) {
                if (!$token->is([T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED, T_CONSTANT_ENCAPSED_STRING])) {
                    continue;
                }
                $text = ltrim(trim($token->text, '\'"'), '\\');
                if (preg_match('/^tool_mu(?:prog|lib)\\\\[A-Za-z_\\\\]+$/', $text)) {
                    $named[$text] = $text;
                }
            }
        }
        sort($named);

        $this->assertContains('tool_muprog\local\allocation', $named, 'The scan reads the reader\'s calls.');
        $this->assertSame([], array_values(array_diff($named, upstream::MUPROG_CLASSES)));
    }

    /**
     * Every table the theme reads by name is in the contract, and every table of the contract but those reached
     * through muprog's API is read by name: a new read without its contract entry reddens, and so does a dead entry.
     *
     * @return void
     */
    public function test_every_table_the_theme_reads_is_in_the_contract(): void {
        $found = [];
        foreach (self::sources() as $file) {
            foreach (self::tables_in((string) file_get_contents($file)) as $name) {
                $found[$name] = $name;
            }
        }
        $found = array_diff($found, array_keys(self::NOT_TABLES));
        sort($found);

        $expected = array_values(array_diff(array_keys(self::SCHEMA), self::THROUGH_API));
        sort($expected);
        $this->assertSame($expected, $found);
        $this->assertSame(
            ['tool_certificate_issues', 'tool_muprog_cert_issue', 'tool_muprog_item'],
            self::tables_in("FROM {tool_certificate_issues} JOIN {tool_muprog_cert_issue}\n\$DB->get_records(\n"
                . "'tool_muprog_item')"),
            'Both spellings are read.'
        );
        $this->assertSame([], self::tables_in("tool_muprog_item 'tool_muprog' \\tool_muprog\\local\\program"));
    }

    /**
     * Every table and column of the contract exists in the installed schema; one muprog drops or renames reddens.
     *
     * @return void
     */
    public function test_every_column_the_theme_reads_exists(): void {
        global $DB;

        $this->contract_or_skip();
        $missing = [];
        foreach (self::SCHEMA as $table => $columns) {
            if (str_starts_with($table, 'tool_certificate_') && !certificate::available()) {
                continue;
            }
            $have = $DB->get_columns($table, false);
            if (!$have) {
                $missing[] = $table;
                continue;
            }
            foreach (array_diff($columns, array_keys($have)) as $column) {
                $missing[] = "{$table}.{$column}";
            }
        }
        foreach (array_keys(self::NOT_TABLES) as $name) {
            $this->assertFalse($DB->get_manager()->table_exists($name), "{$name} is a table now.");
        }

        $this->assertSame([], $missing, 'tool_muprog no longer has what the theme reads: re-read the readers in '
            . 'classes/local/programs/ and classes/output/program_page.php.');
    }

    /**
     * The sets' sequence types, the item types the walk knows, the attendance statuses the page maps by number and the
     * calendar event type the calendar keys on are muprog's.
     *
     * @return void
     */
    public function test_the_vocabulary_is_muprogs(): void {
        $this->contract_or_skip();

        $sequences = (new \ReflectionClassConstant(structure::class, 'SEQUENCES'))->getValue();
        sort($sequences);
        $constants = array_values(array_filter(
            (new \ReflectionClass(\tool_muprog\local\content\set::class))->getConstants(),
            static fn(string $name): bool => str_starts_with($name, 'SEQUENCE_TYPE_'),
            ARRAY_FILTER_USE_KEY
        ));
        sort($constants);
        $this->assertSame($constants, $sequences);
        $types = array_keys(\tool_muprog\local\content\set::get_sequencetype_types());
        sort($types);
        $this->assertSame($sequences, $types);

        $items = array_merge(structure::TYPES, ['set', 'top']);
        sort($items);
        $theirs = array_keys(\tool_muprog\local\content\item::get_types());
        sort($theirs);
        $this->assertSame($theirs, $items, 'A new item type is one the walk leaves out.');
        $this->assertSame(
            ['course', 'attendance', 'credits', 'set', 'top'],
            [
                \tool_muprog\local\content\course::get_type(),
                \tool_muprog\local\content\attendance::get_type(),
                \tool_muprog\local\content\credits::get_type(),
                \tool_muprog\local\content\set::get_type(),
                \tool_muprog\local\content\top::get_type(),
            ]
        );

        // The numbers program_page::step_label() matches on.
        $this->assertSame(
            [0, 1, 2, 3],
            [
                \tool_muprog\local\content\attendance::STATUS_NOTSET,
                \tool_muprog\local\content\attendance::STATUS_COMPLETED,
                \tool_muprog\local\content\attendance::STATUS_FAILED,
                \tool_muprog\local\content\attendance::STATUS_NOSHOW,
            ]
        );
        $statuses = array_keys(\tool_muprog\local\content\attendance::get_statuses());
        sort($statuses);
        $this->assertSame([0, 1, 2, 3], $statuses, 'A new attendance status is one the page has no label for.');

        $notdeadlines = (new \ReflectionClassConstant(
            \theme_dimensions\local\calendar\source\core_events::class,
            'NOT_DEADLINES'
        ))->getValue();
        $this->assertSame([\tool_muprog\local\calendar::EVENTTYPE_START], $notdeadlines['tool_muprog']);
        $this->assertSame(
            ['programstart', 'programdue', 'programend'],
            [
                \tool_muprog\local\calendar::EVENTTYPE_START,
                \tool_muprog\local\calendar::EVENTTYPE_DUE,
                \tool_muprog\local\calendar::EVENTTYPE_END,
            ]
        );
    }

    /**
     * Each attendance status taken through muprog's own API gets its label on the program page; a step with none
     * taken awaits its record.
     *
     * @return void
     */
    public function test_each_attendance_status_taken_by_muprog_gets_its_label(): void {
        global $DB, $PAGE;

        $this->contract_or_skip();
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Attended', [
            ['attendance' => 'Present'],
            ['attendance' => 'Failed'],
            ['attendance' => 'Absent'],
            ['attendance' => 'Untaken'],
        ], [], 'allinanyorder');
        $this->allocate($program, $learner);

        $this->setAdminUser();
        $taken = [
            'Present' => \tool_muprog\local\content\attendance::STATUS_COMPLETED,
            'Failed' => \tool_muprog\local\content\attendance::STATUS_FAILED,
            'Absent' => \tool_muprog\local\content\attendance::STATUS_NOSHOW,
        ];
        foreach ($taken as $name => $status) {
            \tool_muprog\local\content\attendance::take_attendance((object) [
                'itemid' => $DB->get_field('tool_muprog_item', 'id', ['programid' => $program->id, 'fullname' => $name]),
                'userid' => $learner->id,
                'status' => $status,
                'timeeffective' => time() - HOURSECS,
            ]);
        }

        $this->become($learner);
        $now = time();
        $answer = programs::page((int) $program->id, $now);
        $this->assertNotNull($answer);
        $context = (new program_page($answer, $now))->export_for_template($PAGE->get_renderer('core'));
        $labels = [];
        foreach ($context->sections as $section) {
            foreach ($section['steps'] as $step) {
                $labels[$step['name']] = $step['statelabel'];
            }
        }
        ksort($labels);

        $this->assertSame([
            'Absent' => get_string('programpage_step_absent', 'theme_dimensions'),
            'Failed' => get_string('programpage_step_failed', 'theme_dimensions'),
            'Present' => get_string('programpage_step_present', 'theme_dimensions'),
            'Untaken' => get_string('programpage_step_awaiting', 'theme_dimensions'),
        ], $labels);
    }

    /**
     * Every tool_muprog string the theme reads exists, and the raw rule strings ask only the placeholders the theme
     * passes, each of the two with its own. Read raw: get_string() would hide a placeholder muprog dropped.
     *
     * @return void
     */
    public function test_the_strings_the_theme_reads_exist_with_their_placeholders(): void {
        $this->contract_or_skip();

        $codes = [];
        foreach ([['timecompleted' => 1], ['timestart' => 20], ['timeend' => 1], ['timedue' => 1], []] as $dates) {
            $codes[] = states::program((object) ($dates + ['timestart' => 0, 'timeend' => 0, 'timedue' => 0,
                'timecompleted' => 0]), 10);
        }
        $statuses = array_values(array_filter(
            self::STRINGS,
            static fn(string $id): bool => str_starts_with($id, 'programstatus_')
        ));
        $this->assertSame($statuses, array_map(static fn(string $code): string => 'programstatus_' . $code, [
            'completed', 'failed', 'future', 'open', 'overdue',
        ]));
        sort($codes);
        $this->assertSame(['completed', 'failed', 'future', 'open', 'overdue'], $codes);

        $literal = [];
        foreach (self::sources() as $file) {
            preg_match_all("/get_string\\(\\s*'(\\w+)',\\s*'tool_muprog'/", (string) file_get_contents($file), $matches);
            $literal = array_merge($literal, $matches[1]);
        }
        $this->assertContains('myprograms', $literal, 'The scan reads the theme\'s calls.');
        $this->assertSame([], array_values(array_diff($literal, self::STRINGS)));

        $raw = get_string_manager()->load_component_strings('tool_muprog', 'en');
        foreach (self::STRINGS as $id) {
            $this->assertArrayHasKey($id, $raw, "tool_muprog has no string {$id}.");
        }
        foreach (self::STRINGS as $id) {
            if (!str_starts_with($id, 'sequencetype_')) {
                continue;
            }
            preg_match_all('/\{\$a->(\w+)\}/', $raw[$id], $matches);
            $this->assertSame([], array_diff($matches[1], self::RULE_PLACEHOLDERS), "{$id} asks for what the theme never passes.");
        }
        $this->assertStringContainsString('{$a->min}', $raw['sequencetype_atleast']);
        $this->assertStringContainsString('{$a->minpoints}', $raw['sequencetype_minpoints']);
    }

    /**
     * Each set's minimum is muprog's own, for the four types: the number of children an "at least" set needs (one for
     * a row saved with none, the walk's `?: 1`), all of them for the two "all" types, the points of a points set.
     *
     * @return void
     */
    public function test_a_sets_minimum_is_muprogs(): void {
        global $DB;

        $this->contract_or_skip();
        $program = $this->shaped('Minimums', [
            ['set' => 'Ordered', 'type' => 'allinorder', 'children' => [['attendance' => 'A1'], ['attendance' => 'A2']]],
            ['set' => 'Any', 'type' => 'allinanyorder', 'children' => [['attendance' => 'B1'], ['attendance' => 'B2'],
                ['attendance' => 'B3']]],
            ['set' => 'Two', 'type' => 'atleast', 'min' => 2, 'children' => [['attendance' => 'C1'], ['attendance' => 'C2'],
                ['attendance' => 'C3']]],
            ['set' => 'Zero', 'type' => 'atleast', 'min' => 1, 'children' => [['attendance' => 'D1'], ['attendance' => 'D2']]],
            ['set' => 'Empty', 'type' => 'atleast', 'min' => 1, 'children' => [['attendance' => 'E1'], ['attendance' => 'E2']]],
            ['set' => 'Points', 'type' => 'minpoints', 'minpoints' => 7, 'children' => [['attendance' => 'F1']]],
        ]);
        $this->item_field($program, 'Zero', 'minprerequisites', 0);
        $this->item_field($program, 'Empty', 'minprerequisites', null);

        $structure = structure::of($DB->get_records('tool_muprog_item', ['programid' => $program->id]));
        $top = \tool_muprog\local\program::load_content((int) $program->id);
        // The loader of muprog reports each row it reads a minimum into, and keeps going.
        $this->assertDebuggingCalledCount(2);

        $theirs = [];
        $ours = [];
        $sets = [$top];
        while ($sets) {
            $set = array_shift($sets);
            $id = (int) $set->get_id();
            if ($set->get_sequencetype() === \tool_muprog\local\content\set::SEQUENCE_TYPE_MINPOINTS) {
                $theirs[$id] = ['minpoints', (int) $set->get_minpoints()];
                $ours[$id] = ['minpoints', $structure->sets[$id]['minpoints']];
            } else {
                $theirs[$id] = ['min', (int) $set->get_minprerequisites()];
                $ours[$id] = ['min', $structure->sets[$id]['min']];
            }
            foreach ($set->get_children() as $child) {
                if ($child instanceof \tool_muprog\local\content\set) {
                    $sets[] = $child;
                }
            }
        }

        $this->assertCount(7, $theirs);
        $this->assertSame($theirs, $ours);
        $byname = [];
        foreach ($structure->sets as $set) {
            $byname[$set['name']] = [$set['type'], $set['min']];
        }
        $this->assertSame(['atleast', 1], $byname['Zero']);
        $this->assertSame(['atleast', 1], $byname['Empty']);
        $this->assertSame(['atleast', 2], $byname['Two'], 'The control: a minimum saved is read as saved.');
    }

    /**
     * The certificate through muprog's own issuing path: configured as muprog's form saves it, the program completed
     * by an attendance muprog takes, issued by muprog's task. Before the issue the page says it is being issued, after
     * it links tool_certificate's view of the code muprog recorded for this allocation.
     *
     * The task empties muprog's queue, which refuses to run inside a transaction: the test gives up PHPUnit's own.
     *
     * @return void
     */
    public function test_the_certificate_is_the_one_muprog_issues(): void {
        global $DB;

        $this->contract_or_skip();
        if (!certificate::available()) {
            $this->markTestSkipped('tool_certificate, or muprog\'s certificate feature, is not available.');
        }
        $this->preventResetByRollback();
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Certified', [['attendance' => 'Session']]);
        $this->setAdminUser();
        $template = self::getDataGenerator()->get_plugin_generator('tool_certificate')
            ->create_template((object) ['name' => 'Certified certificate']);
        \tool_muprog\local\certificate::update_program_certificate([
            'id' => $program->id,
            'templateid' => $template->get_id(),
            'expirydatetype' => 0,
            'expirydateabsolute' => 0,
            'expirydaterelative' => 0,
        ]);
        $allocation = $this->allocate($program, $learner);

        $this->become($learner);
        $this->assertSame(['state' => certificate::PROMISED, 'url' => null], certificate::of($allocation));

        $this->setAdminUser();
        \tool_muprog\local\content\attendance::take_attendance((object) [
            'itemid' => $DB->get_field('tool_muprog_item', 'id', ['programid' => $program->id, 'fullname' => 'Session']),
            'userid' => $learner->id,
            'status' => \tool_muprog\local\content\attendance::STATUS_COMPLETED,
            'timeeffective' => time() - HOURSECS,
        ]);
        $allocation = $DB->get_record('tool_muprog_allocation', ['id' => $allocation->id], '*', MUST_EXIST);
        $this->assertNotEmpty($allocation->timecompleted, 'muprog completed the program from the attendance.');
        $this->become($learner);
        $this->assertSame(['state' => certificate::ISSUING, 'url' => null], certificate::of($allocation));

        // The task traces what it runs, and PHPUnit calls a test that prints risky.
        ob_start();
        try {
            (new \tool_muprog\task\certificate())->execute();
        } finally {
            ob_end_clean();
        }
        $issue = $DB->get_record('tool_muprog_cert_issue', ['allocationid' => $allocation->id], '*', MUST_EXIST);
        $code = $DB->get_field('tool_certificate_issues', 'code', ['id' => $issue->issueid], MUST_EXIST);

        $this->become($learner);
        $this->assertSame(
            ['state' => certificate::ISSUED, 'url' => \tool_certificate\template::view_url($code)->out(false)],
            certificate::of($allocation)
        );
    }

    /**
     * The key the category navigation groups muprog's node by is the key muprog's lib.php gives it, in the settings
     * navigation core builds for a category.
     *
     * @return void
     */
    public function test_the_category_navigation_node_is_muprogs(): void {
        global $PAGE;

        $this->contract_or_skip();
        $this->setAdminUser();
        $category = self::getDataGenerator()->create_category();
        // The page is the global one: other plugins' navigation callbacks (tool_usertours) read $PAGE.
        $PAGE = new \moodle_page();
        $PAGE->set_category_by_id((int) $category->id);
        $PAGE->set_url('/course/index.php', ['categoryid' => $category->id]);
        $nav = new \core\navigation\settings_navigation($PAGE);
        $nav->initialise();

        $this->assertArrayHasKey('tool_muprog_programs', navgroups::DESTINATIONS);
        $node = $nav->find('tool_muprog_programs', \core\navigation\navigation_node::TYPE_CUSTOM);
        $this->assertNotFalse($node, 'muprog adds no node under the key the theme groups it by.');
        $this->assertSame(
            (new \core\url('/admin/tool/muprog/management/index.php'))->out_omit_querystring(),
            $node->action->out_omit_querystring()
        );
    }

    /**
     * The program page's address the theme links ("My programs"' cards, the Trails view's program rows) is the one muprog
     * gives its own calendar events.
     *
     * @return void
     */
    public function test_the_program_page_address_is_muprogs(): void {
        global $CFG, $DB, $PAGE;

        $this->contract_or_skip();
        require_once(\core_component::get_component_directory('tool_muprog') . '/lib.php');
        require_once($CFG->dirroot . '/calendar/lib.php');
        $learner = self::getDataGenerator()->create_user();
        $program = $this->shaped('Addressed', [['attendance' => 'Session']]);
        $allocation = $this->allocate($program, $learner);

        $event = $DB->get_record('event', [
            'component' => 'tool_muprog',
            'instance' => $allocation->id,
            'eventtype' => \tool_muprog\local\calendar::EVENTTYPE_START,
        ], 'id', MUST_EXIST);
        $action = tool_muprog_core_calendar_provide_event_action(
            \calendar_event::load($event->id),
            new \core_calendar\action_factory()
        );
        $theirs = $action->get_url()->out(false);

        $this->become($learner);
        $now = time();
        $list = programs::mine(false, $now);
        $cards = (new myprograms_page($list, new \core\url('/admin/tool/muprog/my/index.php')))
            ->export_for_template($PAGE->get_renderer('core'))->cards;
        $this->assertSame([$theirs], array_column($cards, 'url'));

        $answer = trails::answer(trails::month_window(date('Y-m', $now), trails::OPENING), scope::for_viewer(), 0, false, $now);
        $rows = array_values(array_filter($answer['trails'], static fn(array $row): bool => $row['kind'] === trails::PROGRAM));
        $this->assertSame([$theirs], array_column($rows, 'url'));
    }
}
