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
     * Set a page up as a course's participants page, as user/index.php does.
     *
     * @param string $layout The page layout.
     * @param string $theme The theme that draws the page.
     * @param \moodle_page|null $page The page; the global one by default.
     * @return \moodle_page The page.
     */
    private function participants_page(
        string $layout = 'incourse',
        string $theme = 'dimensions',
        ?\moodle_page $page = null
    ): \moodle_page {
        global $PAGE;
        $page = $page ?? $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $url = new \moodle_url('/user/index.php', ['id' => $course->id]);
        $page->set_url($url);
        navigation_node::override_active_url($url);
        $page->set_course($course);
        $page->set_context(\context_course::instance($course->id));
        // Last: the theme is set up here, and core refuses a course change after that.
        $page->force_theme($theme);
        $page->set_pagelayout($layout);
        return $page;
    }

    /**
     * A CSS string's value, read as a CSS parser reads it (CSS Syntax Level 3, "consume an escaped code point"): up to
     * six hex digits and one white space after them are one escape; a backslash before any other character keeps it.
     *
     * @param string $css The quoted string.
     * @return string The value.
     */
    private static function css_value(string $css): string {
        return preg_replace_callback(
            '/\\\\(?:([0-9a-fA-F]{1,6})[ \t\n]?|(.))/su',
            static fn(array $m): string => ($m[1] ?? '') !== '' ? mb_chr((int) hexdec($m[1]), 'UTF-8') : $m[2],
            substr($css, 1, -1)
        );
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
        $this->assertStringContainsString('"Q\\000026 A one"', tertiarylabel::style($page));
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
        $text = "a\"\\</style>\n;}";
        $this->assertSame(
            '"a\\000022 \\00005c \\00003c \\00002f style\\00003e \\00000a \\00003b \\00007d "',
            tertiarylabel::css_string($text)
        );
        $this->assertSame($text, self::css_value(tertiarylabel::css_string($text)), 'A parser reads the text back.');
    }

    /**
     * A space after an escaped character stays: the parser takes the escape's own space, never the text's.
     *
     * @return void
     */
    public function test_a_space_after_an_escaped_character_stays(): void {
        foreach (['Reports / Grades', 'Course & Users', 'Q&A', 'a  /  b', "x\ty", 'Café: 2'] as $text) {
            $this->assertSame($text, self::css_value(tertiarylabel::css_string($text)), $text);
        }
        $this->assertSame('"Reports \\00002f  Grades"', tertiarylabel::css_string('Reports / Grades'));
    }

    /**
     * An item whose text is not valid UTF-8 names nothing, and quietly: core's format_string() lets the bytes through,
     * and the white-space cleaning fails on them. The control: the same item with valid text is named.
     *
     * @return void
     */
    public function test_an_item_that_is_not_utf8_names_nothing(): void {
        $page = $this->participants_page();
        $node = $page->secondarynav->find_active_node();
        $node->text = "Grades \xff one";
        $this->assertFalse(mb_check_encoding($node->get_content(), 'UTF-8'), 'The case: core lets the bytes through.');
        $deprecations = [];
        set_error_handler(static function (int $errno, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;
            return true;
        }, E_DEPRECATED);
        try {
            $this->assertSame('', trim(preg_replace('/\s+/u', ' ', "\xff")), 'Control: the handler hears the bare cleaning.');
            $this->assertCount(1, $deprecations, 'Control: a null reaching trim() is a deprecation.');
            $deprecations = [];
            $this->assertNull(tertiarylabel::text($page));
        } finally {
            restore_error_handler();
        }
        $this->assertSame([], $deprecations, 'Quietly.');
        $node->text = 'Grades one';
        $this->assertSame('Grades one', tertiarylabel::text($page), 'Control: valid text is named.');
    }

    /**
     * A page another theme draws names nothing, though its layout is a drawers.php that shows the secondary navigation
     * with a current item: core runs the hook of every installed theme, and only this theme's sheet reads the property.
     * The control: the same page drawn by this theme names its section.
     *
     * @return void
     */
    public function test_a_page_another_theme_draws_names_nothing(): void {
        $page = $this->participants_page();
        $this->assertSame(get_string('participants'), tertiarylabel::text($page), 'Control: this theme names it.');

        $boost = $this->participants_page('incourse', 'boost', new \moodle_page());
        $this->assertSame('drawers.php', $boost->theme->layouts['incourse']['file'], 'The case: the same layout file.');
        $this->assertTrue($boost->has_secondary_navigation(), 'The case: the secondary navigation is drawn.');
        $this->assertNotFalse($boost->secondarynav->find_active_node(), 'The case: an item is current.');
        $this->assertNull(tertiarylabel::text($boost));
        $this->assertSame('', tertiarylabel::style($boost));
    }

    /**
     * The head hook reads the page its renderer draws, not the global one: a renderer of a page another theme draws
     * prints nothing while the global page would. The control: the global page's renderer prints the name.
     *
     * @return void
     */
    public function test_the_head_hook_reads_the_renderers_page(): void {
        global $PAGE;
        $this->participants_page();
        $boost = $this->participants_page('incourse', 'boost', new \moodle_page());

        $other = new \core\hook\output\before_standard_head_html_generation($boost->get_renderer('core'));
        before_standard_head_html_generation::callback($other);
        $this->assertStringNotContainsString(tertiarylabel::PROPERTY, $other->get_output());

        $own = new \core\hook\output\before_standard_head_html_generation($PAGE->get_renderer('core'));
        before_standard_head_html_generation::callback($own);
        $this->assertStringContainsString(tertiarylabel::PROPERTY, $own->get_output(), 'Control: the global page prints it.');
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
