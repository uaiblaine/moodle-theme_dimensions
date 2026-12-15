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
 * Theme Dimensions - Tests for the group name a tertiary navigation selector shows above its page
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core\output\select_menu;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * The theme's copy of core/select_menu marks the group of the page in force, and scss/tertiarynav.scss shows it.
 *
 * The selector is rendered as core's pages render it (a select_menu exported into core/tertiary_navigation_selector),
 * so the copy is reached through the partial, as on the participants page.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class tertiary_section_test extends \advanced_testcase {
    /** @var string The compiled toggle the stylesheet styles. */
    private const TOGGLE = 'nav.tertiary-navigation-selector > .select-menu > .dropdown-toggle:not(.d-flex)';

    /**
     * The participants page's menu: three groups, and one page outside them.
     *
     * @param string $selected The value of the page in force.
     * @return select_menu The menu.
     */
    private static function menu(string $selected): select_menu {
        return new select_menu('jump', [
            '/user/index.php' => 'Participants',
            ['Enrolments' => ['/enrol/users.php' => 'Enrolled users', '/enrol/instances.php' => 'Enrolment methods']],
            ['Groups' => ['/group/index.php' => 'Groups', '' => '', '/group/groupings.php' => 'Groupings']],
            ['Permissions' => ['/admin/roles/permissions.php' => 'Permissions']],
        ], $selected);
    }

    /**
     * The selector as a page of the given theme renders it.
     *
     * @param select_menu $menu The menu.
     * @param string $theme The theme drawing the page.
     * @return \DOMXPath The rendered selector.
     */
    private function render(select_menu $menu, string $theme = 'dimensions'): \DOMXPath {
        global $PAGE, $SITE;
        $this->resetAfterTest();
        // A page of its own per render, since a page's theme cannot change once it is set up, and the global one,
        // because core's template finder picks the override by $PAGE's theme, not by the renderer's page.
        $PAGE = new \moodle_page();
        $page = $PAGE;
        $page->set_context(\context_system::instance());
        $page->set_course($SITE);
        $page->set_url('/user/index.php');
        $page->force_theme($theme);
        $page->initialise_theme_and_output();
        // The target is explicit: under PHPUnit the factory would answer with core's CLI renderer.
        $output = $page->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $html = $output->render_from_template('core/tertiary_navigation_selector', $menu->export_for_template($output));

        $doc = new \DOMDocument();
        $this->assertTrue(@$doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>'));
        return new \DOMXPath($doc);
    }

    /**
     * A class test for an XPath expression.
     *
     * @param string $class The class.
     * @return string The predicate.
     */
    private static function has_class(string $class): string {
        return "contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')";
    }

    /**
     * The names of the groups the toggle carries, and the ones of them holding the marker.
     *
     * @param \DOMXPath $xpath The rendered selector.
     * @return array Two lists of names: 'all' and 'current'.
     */
    private static function sections(\DOMXPath $xpath): array {
        $section = "//*[@role='combobox']/span[" . self::has_class('dim-tn-sections') . "]/span["
            . self::has_class('dim-tn-section') . ']';
        $names = fn(string $query): array => array_map(
            fn(\DOMNode $node): string => trim($node->textContent),
            iterator_to_array($xpath->query($query))
        );
        return [
            'all' => $names($section),
            'current' => $names($section . '[span[' . self::has_class('dim-tn-section-current') . ']]'),
        ];
    }

    /**
     * A page inside a group marks that group alone, in a part of the toggle assistive technology does not read.
     *
     * @return void
     */
    public function test_the_group_of_the_page_in_force_is_marked(): void {
        $xpath = $this->render(self::menu('/group/groupings.php'));

        $this->assertSame(
            ['all' => ['Enrolments', 'Groups', 'Permissions'], 'current' => ['Groups']],
            self::sections($xpath)
        );
        $wrapper = $xpath->query("//span[" . self::has_class('dim-tn-sections') . "]")->item(0);
        $this->assertSame('true', $wrapper->getAttribute('aria-hidden'));
        // The page's name is still the toggle's text, after the group names.
        $this->assertStringEndsWith('Groupings', trim($xpath->query("//*[@role='combobox']")->item(0)->textContent));

        $this->assertSame(['Enrolments'], self::sections($this->render(self::menu('/enrol/instances.php')))['current']);
    }

    /**
     * A page outside every group marks none, so the stylesheet keeps the section the head prints.
     *
     * @return void
     */
    public function test_a_page_outside_the_groups_marks_none(): void {
        $sections = self::sections($this->render(self::menu('/user/index.php')));

        $this->assertSame(['Enrolments', 'Groups', 'Permissions'], $sections['all']);
        $this->assertSame([], $sections['current']);
    }

    /**
     * A menu with an inline label (core's d-flex toggle, which the stylesheet leaves alone) carries no group names.
     *
     * @return void
     */
    public function test_an_inline_label_carries_no_group_names(): void {
        $menu = self::menu('/group/groupings.php');
        $menu->set_label('Participants', [], true);

        $this->assertSame(['all' => [], 'current' => []], self::sections($this->render($menu)));
    }

    /**
     * The control: core's own template, drawn under Boost, has no group names, so the theme's copy is the one rendered.
     *
     * @return void
     */
    public function test_core_template_carries_no_group_names(): void {
        $xpath = $this->render(self::menu('/group/groupings.php'), 'boost');

        $this->assertSame(['all' => [], 'current' => []], self::sections($xpath));
    }

    /**
     * The stylesheet hides the names in every select menu, and in a tertiary selector shows the marked group in place
     * of the section the head prints.
     *
     * @return void
     */
    public function test_the_stylesheet_shows_the_marked_group_in_place_of_the_section(): void {
        global $CFG;
        $compiler = new \core_scss();
        $compiler->append_raw_scss(file_get_contents($CFG->dirroot . '/theme/dimensions/scss/tertiarynav.scss'));
        $css = preg_replace('/\s+/', ' ', $compiler->to_css());
        $marked = self::TOGGLE . ':has(> .dim-tn-sections .dim-tn-section-current)';

        $this->assertStringStartsWith('.dim-tn-sections { display: none; }', trim($css));
        $this->assertStringContainsString($marked . '::before { content: none; }', $css);
        $this->assertStringContainsString($marked . ' > .dim-tn-sections { display: block; }', $css);
        $this->assertStringContainsString(self::TOGGLE . ' > .dim-tn-sections > .dim-tn-section { display: none; }', $css);
        $this->assertStringContainsString(
            self::TOGGLE . ' > .dim-tn-sections > .dim-tn-section:has(> .dim-tn-section-current) { display: inline; }',
            $css
        );
    }
}
