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
 * Theme Dimensions - The text of a selection's page and its index
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The headings go below the page's own with ids of the theme's, and the rest of the text is left as it came.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(pagetext::class)]
final class pagetext_test extends \basic_testcase {
    /**
     * Texts, how they are printed and what they put in the index.
     *
     * @return array
     */
    public static function texts(): array {
        $id = fn(int $n): string => 'id="dimensions-contest-text-' . $n . '"';
        return [
            'no heading' => ['<p>Only a &lt;h3&gt; in words</p>', '<p>Only a &lt;h3&gt; in words</p>', []],
            'the highest becomes the page\'s second' => [
                '<h3>One</h3><p>x</p><h4>Inside</h4><h3>Two</h3>',
                "<h2 {$id(1)}>One</h2><p>x</p><h3>Inside</h3><h2 {$id(2)}>Two</h2>",
                ['One', 'Two'],
            ],
            'one that is too high' => [
                '<h1>One</h1><h2>Inside</h2><h6>Deep</h6>', "<h2 {$id(1)}>One</h2><h3>Inside</h3><h6>Deep</h6>", ['One'],
            ],
            'the same words twice' => [
                '<h3>Fee</h3><h3>Fee</h3>', "<h2 {$id(1)}>Fee</h2><h2 {$id(2)}>Fee</h2>", ['Fee', 'Fee'],
            ],
            'an id of the page\'s own' => [
                '<h3 id="dimensions-landing-card" class="a">One</h3><h3 class="b" ID=\'x\'>Two</h3><h4 id=y>In</h4>',
                "<h2 class=\"a\" {$id(1)}>One</h2><h2 class=\"b\" {$id(2)}>Two</h2><h3>In</h3>",
                ['One', 'Two'],
            ],
            'what only looks like an id' => [
                '<h3 data-id="7">One</h3>', "<h2 data-id=\"7\" {$id(1)}>One</h2>", ['One'],
            ],
            'the word inside another attribute' => [
                '<h3 title="Form id=3 and id" class="a">One</h3>', "<h2 title=\"Form id=3 and id\" class=\"a\" {$id(1)}>One</h2>",
                ['One'],
            ],
            'markup and entities in it' => [
                "<h3><strong>Fee</strong> &amp;\n &lt;b&gt;</h3>", "<h2 {$id(1)}><strong>Fee</strong> &amp;\n &lt;b&gt;</h2>",
                ['Fee & <b>'],
            ],
            'an empty one' => ['<h3> </h3><h3>One</h3>', "<h2> </h2><h2 {$id(1)}>One</h2>", ['One']],
            'a header is no heading' => ['<header>x</header><hr>', '<header>x</header><hr>', []],
        ];
    }

    /**
     * The headings alone are written again.
     *
     * @param string $html The text.
     * @param string $printed How it is printed.
     * @param array $names What the index has.
     */
    #[DataProvider('texts')]
    public function test_the_headings(string $html, string $printed, array $names): void {
        $text = new pagetext($html);
        $this->assertSame($printed, $text->html);
        $this->assertSame($names, array_column($text->parts, 'name'));
        foreach ($text->parts as $part) {
            $this->assertSame(1, substr_count($text->html, "id=\"{$part['id']}\""));
        }
    }

    /**
     * A text whose bytes cannot be read is printed as it came, with no index.
     */
    public function test_a_text_that_cannot_be_read(): void {
        $html = "<h3>One \xC3\x28</h3>";
        $text = new pagetext($html);
        $this->assertStringContainsString('One', $text->html);
        $this->assertFalse($text->is_blank());
        $this->assertTrue((new pagetext('<p> </p>'))->is_blank());
    }
}
