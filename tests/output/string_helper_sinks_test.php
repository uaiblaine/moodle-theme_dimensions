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
 * Theme Dimensions - The sentences built from a value are printed escaped once
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core_course_category;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\category\criteria;
use theme_dimensions\local\category\population;
use theme_dimensions\local\settingstransfer\applier;
use theme_dimensions\local\settingstransfer\format;
use theme_dimensions\local\settingstransfer\source;

/**
 * Each sentence a template used to build with core's string helper from a value is now built on the server from the
 * plain value and printed by a double stash: the whole sentence, lang string included, escaped once.
 *
 * The force is a site's language customisation holding a quote, an ampersand and a tag, which core's helper printed
 * as they are (a broken attribute, live markup), and a value holding the same characters. Each assertion reads the
 * raw markup of the one element the sentence is printed in, and expects s() of the string get_string() builds from
 * the plain value.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(category_panel::class)]
#[CoversClass(tool_lp_renderer::class)]
#[CoversClass(settingstransfer_preview::class)]
final class string_helper_sinks_test extends \advanced_testcase {
    /** @var string A value holding every character a sink must escape. */
    private const HOSTILE = 'O\'Brien "A&B" <i>';

    /** @var string The same without the tag, for a name core stores as PARAM_TEXT, which refuses a tag. */
    private const NAMED = 'O\'Brien "A&B"';

    /** @var string A customised sentence holding them too: a site's translator may write any of them. */
    private const CUSTOM = 'Here "{$a}" & <b>now</b>';

    /** @var array Customised component => the file written, removed after the test. */
    private array $customised = [];

    /**
     * Remove the language customisations a test wrote.
     *
     * @return void
     */
    protected function tearDown(): void {
        foreach ($this->customised as $file) {
            @unlink($file);
        }
        $this->customised = [];
        get_string_manager()->reset_caches(true);
        parent::tearDown();
    }

    /**
     * Customise strings the way a site's language customisation does: a local language pack's file.
     *
     * @param string $component The component.
     * @param array $keys The string identifiers, each set to {@see self::CUSTOM}.
     * @return void
     */
    private function customise(string $component, array $keys): void {
        global $CFG;
        $dir = $CFG->langlocalroot . '/en_local';
        check_dir_exists($dir);
        $file = $dir . '/' . $component . '.php';
        $source = "<?php\n";
        foreach ($keys as $key) {
            $source .= '$string[' . var_export($key, true) . '] = ' . var_export(self::CUSTOM, true) . ";\n";
        }
        file_put_contents($file, $source);
        $this->customised[$component] = $file;
        get_string_manager()->reset_caches(true);
        $this->assertSame(
            str_replace('{$a}', 'x', self::CUSTOM),
            get_string($keys[0], $component, 'x'),
            'Precondition: the customisation is read.'
        );
    }

    /**
     * Every attribute an element carrying one marker prints, raw, from the markup.
     *
     * @param string $html The markup.
     * @param string $marker A fragment only the wanted elements' opening tag carries.
     * @param string $attribute The attribute.
     * @return array The raw values, in document order.
     */
    private static function attributes(string $html, string $marker, string $attribute): array {
        preg_match_all('~<[a-z]+\b[^>]*' . preg_quote($marker, '~') . '[^>]*>~', $html, $tags);
        $values = [];
        foreach ($tags[0] as $tag) {
            if (preg_match('~\s' . preg_quote($attribute, '~') . '="([^"]*)"~', $tag, $match)) {
                $values[] = $match[1];
            }
        }
        return $values;
    }

    /**
     * The text of every element whose opening tag carries one marker, raw, up to its first closing tag.
     *
     * @param string $html The markup.
     * @param string $marker A fragment only the wanted elements' opening tag carries.
     * @return array The raw texts, in document order.
     */
    private static function texts(string $html, string $marker): array {
        preg_match_all('~<([a-z]+)\b[^>]*' . preg_quote($marker, '~') . '[^>]*>(.*?)</\1>~s', $html, $matches);
        return $matches[2];
    }

    /**
     * The panel's five accessible names and its two sentences are its area's name in the plain spelling, escaped once.
     *
     * @return void
     */
    public function test_the_panels_labels_are_escaped_once(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->customise('theme_dimensions', array_values(category_panel::LABELS));
        $generator = self::getDataGenerator();
        $root = $generator->create_category(['name' => 'Root']);
        $area = (int) $generator->create_category(['parent' => $root->id, 'name' => self::HOSTILE])->id;
        $generator->create_course(['category' => $area, 'fullname' => 'Flight']);
        $other = (int) $generator->create_category(['parent' => $root->id, 'name' => 'Brigade'])->id;
        $generator->create_course(['category' => $other, 'fullname' => 'Fire']);
        $this->setUser($generator->create_user());
        $PAGE->set_url('/course/index.php', ['categoryid' => $root->id]);
        $criteria = new criteria((int) $root->id, ['open' => $area, 'withposters' => true]);
        $listing = new category_listing(
            core_course_category::get((int) $root->id),
            $criteria,
            population::resolve($criteria),
            category_toolbar::VIEW_CARDS
        );
        $output = $PAGE->get_renderer('core');
        $panel = $listing->export_for_template($output)->areas['panel'];
        $this->assertArrayHasKey('labels', $panel, 'Precondition: the page draws the area\'s panel.');

        // The category's name in its plain spelling: format_string() strips the tag and leaves the quote and the
        // ampersand unescaped. (With formatstringstriptags off it returns purified HTML instead, as core does.)
        $plain = format_string(self::HOSTILE, true, ['context' => \core\context\coursecat::instance($area), 'escape' => false]);
        $this->assertStringContainsString('O\'Brien "A&B"', $plain, 'Control: the name is plain.');
        $expected = static fn(string $key): string => s(get_string($key, 'theme_dimensions', $plain));
        // Every state of the panel at once: the sentences are the export's, the flags only choose where they print.
        $also = ['has' => true, 'hasmore' => true, 'morecount' => 2, 'moreurl' => 'https://example.com/', 'pills' => []];
        $context = ['isloading' => true, 'iserror' => true, 'also' => $also] + $panel;
        foreach ([false, true] as $jsmode) {
            $html = $output->render_from_template('theme_dimensions/category_panel', ['jsmode' => $jsmode] + $context);
            $this->assertSame(
                [$expected('category_panel_sort')],
                self::attributes($html, 'data-region="dim-panel-sort"', 'aria-label')
            );
            $this->assertSame(
                [$expected('category_panel_closelabel')],
                self::attributes($html, 'data-action="dim-panel-close"', 'aria-label')
            );
            $this->assertSame(
                [$expected('category_panel_alsoall')],
                self::attributes($html, 'dim-panel__alsopill--more', 'aria-label')
            );
            $this->assertSame([$expected('category_panel_also')], self::texts($html, 'id="dim-panel-also-label"'));
            $this->assertSame(
                [$expected('category_panel_loading') . $expected('category_panel_error')],
                self::texts($html, 'id="dim-panel-sub"')
            );
        }
        $this->assertStringNotContainsString('<b>now</b>', $html, 'No customised markup reaches the page.');
    }

    /**
     * The panel's label keys are the client's: the module that renders the panel again builds the same sentences.
     *
     * @return void
     */
    public function test_the_panels_labels_are_the_clients(): void {
        $source = file_get_contents(dirname(__DIR__, 2) . '/js/esm/src/areas/model.ts');
        $this->assertSame(1, preg_match('~export const LABELS = \{(.*?)\} as const;~s', $source, $block));
        preg_match_all('~(\w+):\s*\'([a-z_]+)\'~', $block[1], $pairs);

        $this->assertSame(category_panel::LABELS, array_combine($pairs[1], $pairs[2]));
    }

    /**
     * A plan's menu label is built from its stored name and printed escaped once; core's client re-render can rebuild it.
     *
     * @return void
     */
    public function test_a_plans_menu_label_is_escaped_once(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->customise('theme_dimensions', ['competency_planactions']);
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $generator->get_plugin_generator('core_competency')->create_plan(['userid' => $learner->id, 'name' => self::NAMED]);
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/admin/tool/lp/plans.php');
        $PAGE->force_theme('dimensions');

        $html = $PAGE->get_renderer('tool_lp')->render(new \tool_lp\output\plans_page((int) $learner->id));

        $marker = 'data-dim-label="competency_planactions"';
        $this->assertSame(
            [s(get_string('competency_planactions', 'theme_dimensions', self::NAMED))],
            self::texts($html, $marker)
        );
        $carried = self::attributes($html, $marker, 'data-dim-label-html');
        $this->assertCount(1, $carried, 'The span carries the name the client builds the label from.');
        // The text amd/src/labels.js reads from the attribute (it parses the value as HTML and keeps the text) is the
        // plain name; the server-built label beside it is not empty, so the module leaves it as it is.
        $html = html_entity_decode($carried[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertSame(
            format_string(self::NAMED, true, ['context' => \context_user::instance((int) $learner->id), 'escape' => false]),
            html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'The attribute carries the name the client builds the label from.'
        );
        $this->assertStringNotContainsString('<b>now</b>', $html);
    }

    /**
     * A template's statistics sentences are built from the exporter's numbers and printed escaped once.
     *
     * @return void
     */
    public function test_a_templates_statistics_are_escaped_once(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->customise('tool_lp', ['xcompetencieslinkedoutofy', 'xplanscompletedoutofy', 'averageproficiencyrate']);
        $this->setAdminUser();
        $lpg = self::getDataGenerator()->get_plugin_generator('core_competency');
        $framework = $lpg->create_framework();
        $template = $lpg->create_template();
        for ($i = 0; $i < 2; $i++) {
            $competency = $lpg->create_competency(['competencyframeworkid' => $framework->get('id')]);
            $lpg->create_template_competency(['templateid' => $template->get('id'), 'competencyid' => $competency->get('id')]);
        }
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url('/admin/tool/lp/templatecompetencies.php');
        $PAGE->force_theme('dimensions');

        $html = $PAGE->get_renderer('tool_lp')->render(
            new \tool_lp\output\template_competencies_page($template, \context_system::instance())
        );

        $linked = self::texts($html, 'data-dim-label="xcompetencieslinkedoutofy"');
        $this->assertSame([s(get_string('xcompetencieslinkedoutofy', 'tool_lp', (object) ['x' => 0, 'y' => 2]))], $linked);
        $this->assertSame(
            ['0', '2'],
            [
                self::attributes($html, 'data-dim-label="xcompetencieslinkedoutofy"', 'data-dim-label-x')[0],
                self::attributes($html, 'data-dim-label="xcompetencieslinkedoutofy"', 'data-dim-label-y')[0],
            ],
            'The span carries the numbers the client builds the sentence from.'
        );
        $this->assertStringNotContainsString('<b>now</b>', $html);
    }

    /**
     * A row's checkbox label in the settings transfer preview is built from the row's key and printed escaped once.
     *
     * @return void
     */
    public function test_a_preview_rows_label_is_escaped_once(): void {
        global $CFG, $PAGE, $USER;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->customise('theme_dimensions', ['settingstransfer_apply_row']);
        $this->setAdminUser();
        admin_get_root(true);
        $itemid = random_int(1, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance((int) $USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => 'settings.json',
        ], json_encode([
            'format' => format::FORMAT,
            'formatversion' => format::VERSION,
            'components' => ['theme_boost_union' => ['version' => 1, 'settings' => ['footnote' => 'Footnote']]],
        ]));
        $source = source::draft($itemid);
        $output = $PAGE->get_renderer('core');
        $preview = new settingstransfer_preview(applier::preview($source), $source);

        $html = $output->render_from_template('theme_dimensions/settingstransfer_preview', $preview->export_for_template($output));

        $this->assertContains(
            s(get_string('settingstransfer_apply_row', 'theme_dimensions', 'theme_boost_union/footnote')),
            self::texts($html, 'class="visually-hidden" for="dim-transfer-row-')
        );
        $this->assertStringNotContainsString('<b>now</b>', $html);
    }
}
