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
 * Theme Dimensions - Tests for the section name above the tertiary navigation selector
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use core\navigation\navigation_node;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\hook\output\before_standard_head_html_generation;

/**
 * Tests for the section name the head prints for the tertiary navigation selector.
 *
 * Each refusal test sets up the participants page, which names its section, and changes one thing, so the guard
 * that answers null is the one the change reaches.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(tertiarylabel::class)]
#[CoversClass(before_standard_head_html_generation::class)]
final class tertiarylabel_test extends \advanced_testcase {
    /**
     * Set the global page up as a course's participants page, as user/index.php does.
     *
     * @param string $layout The page layout.
     * @return \moodle_page The page.
     */
    private function participants_page(string $layout = 'incourse'): \moodle_page {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $url = new \moodle_url('/user/index.php', ['id' => $course->id]);
        $PAGE->set_url($url);
        navigation_node::override_active_url($url);
        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));
        // Last: the theme is set up here, and core refuses a course change after that.
        $PAGE->force_theme('dimensions');
        $PAGE->set_pagelayout($layout);
        return $PAGE;
    }

    /**
     * The participants page names its section, the secondary navigation's current item.
     *
     * @return void
     */
    public function test_the_participants_page_names_its_section(): void {
        $page = $this->participants_page();
        $this->assertSame(get_string('participants'), tertiarylabel::text($page));
        $this->assertSame(
            '<style>:root{--dim-tertiary-label:"' . get_string('participants') . '"}</style>' . "\n",
            tertiarylabel::style($page)
        );
    }

    /**
     * A layout that draws no secondary navigation names nothing, though the page would have a current item.
     *
     * @return void
     */
    public function test_a_layout_without_the_secondary_navigation_names_nothing(): void {
        $page = $this->participants_page('popup');
        $this->assertNull(tertiarylabel::text($page));
        $this->assertSame('', tertiarylabel::style($page));
    }

    /**
     * A page that turned the secondary navigation off names nothing.
     *
     * @return void
     */
    public function test_a_page_without_the_secondary_navigation_names_nothing(): void {
        $page = $this->participants_page();
        $page->set_secondary_navigation(false);
        $this->assertNull(tertiarylabel::text($page));
    }

    /**
     * A page whose secondary navigation has no current item names nothing.
     *
     * @return void
     */
    public function test_a_page_without_a_current_item_names_nothing(): void {
        $page = $this->participants_page();
        while ($node = $page->secondarynav->find_active_node()) {
            $node->make_inactive();
        }
        $this->assertFalse($page->secondarynav->find_active_node(), 'Control: no item is current.');
        $this->assertNull(tertiarylabel::text($page));
    }

    /**
     * The item's text reaches the property as plain text: no tag, no entity, one space between words.
     *
     * @return void
     */
    public function test_the_name_is_the_items_plain_text(): void {
        $page = $this->participants_page();
        $page->secondarynav->find_active_node()->text = "Q&A  <b>one</b>\n";
        $this->assertSame('Q&A one', tertiarylabel::text($page));
        $this->assertStringContainsString('"Q\\000026A one"', tertiarylabel::style($page));
    }

    /**
     * Letters (accented ones included), digits and spaces are kept as they are.
     *
     * @return void
     */
    public function test_letters_digits_and_spaces_are_kept(): void {
        $this->assertSame('"Usuários inscritos 2"', tertiarylabel::css_string('Usuários inscritos 2'));
    }

    /**
     * Nothing in the text can close the string, the declaration or the style element.
     *
     * @return void
     */
    public function test_nothing_in_the_text_can_close_the_string(): void {
        $this->assertSame(
            '"a\\000022\\00005c\\00003c\\00002fstyle\\00003e\\00000a\\00003b\\00007d"',
            tertiarylabel::css_string("a\"\\</style>\n;}")
        );
    }

    /**
     * The head hook prints the property on the participants page.
     *
     * @return void
     */
    public function test_the_head_hook_prints_the_name(): void {
        global $PAGE;
        $page = $this->participants_page();
        $hook = new \core\hook\output\before_standard_head_html_generation($PAGE->get_renderer('core'));
        before_standard_head_html_generation::callback($hook);
        $this->assertStringContainsString(tertiarylabel::style($page), $hook->get_output());
        $this->assertNotSame('', tertiarylabel::style($page), 'Control: the page has a name to print.');
    }
}
