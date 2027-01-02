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
 * Theme Dimensions - Tests for the person header's stylesheet
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Guards the properties of scss/personheader.scss that nothing else in the pipeline reads: the file is served, reaches
 * only what the theme's own templates write, takes its colours from the family tokens, and answers core's dark rule on
 * the links of the content.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class personheader_scss_test extends \basic_testcase {
    /**
     * Absolute path to the theme root.
     *
     * @return string
     */
    private function plugin_root(): string {
        return dirname(__DIR__, 2);
    }

    /**
     * The stylesheet without its comments.
     *
     * @return string
     */
    private function stylesheet(): string {
        $source = (string) file_get_contents($this->plugin_root() . '/scss/personheader.scss');
        $source = (string) preg_replace('~/\*.*?\*/~s', '', $source);

        return (string) preg_replace('~(^|\s)//[^\n]*~m', '$1', $source);
    }

    /**
     * Every block of a stylesheet with its own declarations, nested blocks flattened into a chain.
     *
     * @param string $scss The source, comments removed.
     * @return array Each entry [the selector chain joined by " | ", the chain's depth, the block's own declarations].
     */
    private function rules(string $scss): array {
        $rules = [];
        $stack = [];
        $buffer = '';
        $length = strlen($scss);
        for ($i = 0; $i < $length; $i++) {
            $char = $scss[$i];
            if ($char === '{') {
                $stack[] = ['selector' => trim((string) preg_replace('~\s+~', ' ', $buffer)), 'own' => ''];
                $buffer = '';
            } else if ($char === ';') {
                if ($stack) {
                    $stack[count($stack) - 1]['own'] .= trim($buffer) . ";\n";
                }
                $buffer = '';
            } else if ($char === '}') {
                $frame = array_pop($stack);
                if (trim($buffer) !== '') {
                    $frame['own'] .= trim($buffer) . ";\n";
                }
                $chain = array_merge(array_column($stack, 'selector'), [$frame['selector']]);
                $rules[] = [implode(' | ', $chain), count($chain), $frame['own']];
                $buffer = '';
            } else {
                $buffer .= $char;
            }
        }

        return $rules;
    }

    /**
     * A block's declarations as property => value.
     *
     * @param string $own The declarations, one per line.
     * @return array
     */
    private function declarations(string $own): array {
        $result = [];
        foreach (explode(";\n", $own) as $line) {
            $line = trim($line, " ;\n\t");
            if ($line === '' || !str_contains($line, ':')) {
                continue;
            }
            [$property, $value] = array_map('trim', explode(':', $line, 2));
            $result[strtolower($property)] = $value;
        }

        return $result;
    }

    /**
     * The stylesheet is served, once, after the class report's, whose picker it draws its own way.
     *
     * @return void
     */
    public function test_lib_serves_the_stylesheet_after_the_class_report(): void {
        $lib = (string) file_get_contents($this->plugin_root() . '/lib.php');
        $own = strpos($lib, "'/theme/dimensions/scss/personheader.scss'");
        $this->assertSame(1, substr_count($lib, "'/theme/dimensions/scss/personheader.scss'"));
        $this->assertGreaterThan(strpos($lib, "'/theme/dimensions/scss/competencyreport.scss'"), $own);
    }

    /**
     * Every rule needs a class only the theme's templates write, so the file changes no other page.
     *
     * @return void
     */
    public function test_every_rule_needs_a_class_of_the_header(): void {
        $seen = 0;
        foreach ($this->rules($this->stylesheet()) as [$chain, $depth]) {
            if ($depth > 1) {
                continue;
            }
            foreach (explode(',', $chain) as $selector) {
                $seen++;
                $this->assertMatchesRegularExpression('~\.dim-comp-(?:person|under)(?![\w-])~', $selector, "Unscoped: {$selector}");
            }
        }
        $this->assertGreaterThan(4, $seen);
    }

    /**
     * Colours come from the family tokens, which the theme declares; no literal colour, and every ground states its ink.
     *
     * @return void
     */
    public function test_colours_are_family_tokens(): void {
        $post = (string) file_get_contents($this->plugin_root() . '/scss/post.scss');
        preg_match_all('~(--dimensions-[a-z0-9-]+)\s*:~', $post, $declared);
        $literal = '~#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|color)\(|\b(?:white|black|red|green|blue|gray|grey)\b~i';
        $read = 0;
        foreach ($this->rules($this->stylesheet()) as [$chain, , $own]) {
            $declarations = $this->declarations($own);
            foreach ($declarations as $property => $value) {
                $this->assertDoesNotMatchRegularExpression($literal, $value, "{$chain} {$property}");
                $this->assertStringNotContainsString('!important', $value, "{$chain} {$property}");
                preg_match_all('~var\(\s*(--[a-z0-9-]+)~i', $value, $tokens);
                foreach ($tokens[1] as $token) {
                    $read++;
                    $this->assertContains($token, $declared[1], "{$chain} reads {$token}, declared nowhere.");
                }
            }
            // The bar's track and fill hold no text.
            if (isset($declarations['background']) && !preg_match('~__(?:track|fill)~', $chain)) {
                $this->assertArrayHasKey('color', $declarations, "{$chain} paints a ground without its ink.");
            }
        }
        $this->assertGreaterThan(30, $read, 'Almost no token was read, so this proves nothing.');
    }

    /**
     * In the dark mode core underlines every link of the content: the neighbours and the picker's names answer it with a
     * second id, on both pages of a course.
     *
     * @return void
     */
    public function test_the_links_to_learners_answer_cores_dark_underline(): void {
        $answered = [];
        foreach ($this->rules($this->stylesheet()) as [$chain, , $own]) {
            if (str_starts_with($chain, ':root[data-bs-theme="dark"]')) {
                $this->assertSame('none', $this->declarations($own)['text-decoration'] ?? null);
                foreach (explode(',', $chain) as $selector) {
                    $this->assertStringContainsString('#page #region-main .dim-comp-person a[href].', $selector);
                    $answered[] = substr($selector, strrpos($selector, '.') + 1);
                }
            }
        }
        $this->assertSame(['dim-comp-person__neighbour', 'dim-comp-rview-picker-row'], $answered);
    }

    /**
     * On the page of a competency in a course the learner is named by the header alone: the head of the content, which the
     * grading dialogue draws too, leaves the name out only after a header.
     *
     * @return void
     */
    public function test_the_content_leaves_the_name_to_the_header(): void {
        $rules = array_column($this->rules($this->stylesheet()), 2, 0);
        $selector = '.dim-comp-person ~ .dim-comp-ucc .dim-comp-ucc-who';
        $this->assertSame('none', $this->declarations($rules[$selector] ?? '')['display'] ?? null);
        $template = file_get_contents($this->plugin_root() . '/templates/tool_lp/user_competency_summary_in_course.mustache');
        $this->assertMatchesRegularExpression('~class="dim-comp-ucc-who[ "]~', $template);
        $this->assertMatchesRegularExpression('~class="dim-comp-ucc" data-node~', $template);
    }

    /**
     * What amd/src/personheader.js reads of core's own markup for a competency of a plan, which the theme does not copy.
     *
     * @return void
     */
    public function test_the_script_reads_what_core_writes(): void {
        global $CFG;
        $core = file_get_contents($CFG->dirroot . '/admin/tool/lp/templates/user_competency_summary_in_plan.mustache');
        $script = file_get_contents($this->plugin_root() . '/amd/src/personheader.js');
        $hooks = ['data-region="user-competency-full-info"', 'data-competencyid="', '{{#proficiency}}bg-success{{/proficiency}}'];
        foreach ($hooks as $hook) {
            $this->assertStringContainsString($hook, $core);
        }
        $this->assertStringContainsString('[data-region="user-competency-full-info"]', $script);
        $this->assertStringContainsString('.badge.bg-success', $script);
    }
}
