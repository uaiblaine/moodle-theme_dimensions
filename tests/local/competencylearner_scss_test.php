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
 * Theme Dimensions - Tests for the stylesheet of a learner's competency in a plan and in a course
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;
use theme_dimensions\local\category\branding;

/**
 * Guards the properties of scss/competencylearner.scss that nothing else in the pipeline reads: the file is served, reaches
 * only what the theme's own template writes, takes its colours from the family tokens, answers core's dark rule on links, and
 * lets a scale wrap.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class competencylearner_scss_test extends \basic_testcase {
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
        $source = (string) file_get_contents($this->plugin_root() . '/scss/competencylearner.scss');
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
     * The stylesheet is served, once, after core's pages' own (scss/competency.scss), whose rules on core's regions it answers.
     *
     * @return void
     */
    public function test_lib_serves_the_stylesheet(): void {
        $lib = (string) file_get_contents($this->plugin_root() . '/lib.php');
        $this->assertSame(1, substr_count($lib, "'/theme/dimensions/scss/competencylearner.scss'"));
        $this->assertGreaterThan(
            strpos($lib, "'/theme/dimensions/scss/competency.scss'"),
            strpos($lib, "'/theme/dimensions/scss/competencylearner.scss'")
        );
    }

    /**
     * Every rule needs a class only the theme's template writes, so the file changes no other page.
     *
     * @return void
     */
    public function test_every_rule_needs_a_class_of_the_page(): void {
        $seen = 0;
        foreach ($this->rules($this->stylesheet()) as [$chain]) {
            $blocks = array_values(array_filter(explode(' | ', $chain), static fn(string $part): bool => $part[0] !== '@'));
            foreach (explode(',', $blocks[0] ?? '') as $selector) {
                if ($selector !== '') {
                    $seen++;
                    $this->assertMatchesRegularExpression('~\.dim-comp-learner(?![\w])~', $selector, "Unscoped: {$selector}");
                }
            }
        }
        $this->assertGreaterThan(50, $seen);
    }

    /**
     * Colours come from the family tokens, which the theme declares, the two states' signs being the sheet's own over them and
     * Bootstrap's fills; no literal colour, and every ground states its ink.
     *
     * @return void
     */
    public function test_colours_are_family_tokens(): void {
        $post = (string) file_get_contents($this->plugin_root() . '/scss/post.scss');
        preg_match_all('~(--dimensions-[a-z0-9-]+)\s*:~', $post, $declared);
        $signs = ['--dim-comp-learner-good', '--dim-comp-learner-below'];
        array_push($declared[1], '--bs-success', '--bs-warning', ...$signs);
        $literal = '~#[0-9a-f]{3,8}\b|\b(?:rgba?|hsla?|color)\(|\b(?:white|black|red|green|blue|gray|grey)\b~i';
        $read = 0;
        foreach ($this->rules($this->stylesheet()) as [$chain, , $own]) {
            $declarations = $this->declarations($own);
            foreach ($declarations as $property => $value) {
                // A property of white-space or a name is no colour.
                if ($property !== 'white-space') {
                    $this->assertDoesNotMatchRegularExpression($literal, $value, "{$chain} {$property}");
                }
                $this->assertStringNotContainsString('!important', $value, "{$chain} {$property}");
                preg_match_all('~var\(\s*(--[a-z0-9-]+)~i', $value, $tokens);
                foreach ($tokens[1] as $token) {
                    $read++;
                    $this->assertContains($token, $declared[1], "{$chain} reads {$token}, declared nowhere.");
                }
            }
            // The timeline's dots and line hold no text.
            if (isset($declarations['background']) && !preg_match('~__piece(?::not\([^)]*\))*::~', $chain)) {
                $this->assertArrayHasKey('color', $declarations, "{$chain} paints a ground without its ink.");
            }
        }
        $this->assertGreaterThan(60, $read, 'Almost no token was read, so this proves nothing.');
    }

    /**
     * In the dark mode core underlines every link of the content: the other competencies answer it with a second id.
     *
     * @return void
     */
    public function test_the_links_to_competencies_answer_cores_dark_underline(): void {
        $answered = [];
        foreach ($this->rules($this->stylesheet()) as [$chain, , $own]) {
            if (str_starts_with($chain, ':root[data-bs-theme="dark"]')) {
                $this->assertSame('none', $this->declarations($own)['text-decoration'] ?? null);
                foreach (explode(',', $chain) as $selector) {
                    $this->assertStringContainsString('#page #region-main .dim-comp-learner a[href].', $selector);
                    $answered[] = substr($selector, strrpos($selector, '.') + 1);
                }
            }
        }
        $this->assertSame(['dim-comp-learner__entry', 'dim-comp-learner__step', 'dropdown-item'], $answered);
    }

    /**
     * The two states' signs and edges show at 3:1 or more on every ground they stand on, in both modes, in two hues.
     *
     * The colours are core's palette as the page resolves it: the surface, the three tints, and each state's fill and ink.
     *
     * @return void
     */
    public function test_the_states_signs_show(): void {
        $modes = [
            'light' => [
                'grounds' => ['#f8f9fa', '#cfe2f2', '#d7e4d6', '#fcefdc'],
                'success' => ['#357a32', '#153114'],
                'warning' => ['#f0ad4e', '#60451f'],
            ],
            'dark' => [
                'grounds' => ['#242525', '#283b4a', '#344033', '#3b301e'],
                'success' => ['#357a32', '#d2ebd1'],
                'warning' => ['#f0ad4e', '#dec7a6'],
            ],
        ];
        $mix = '~--dim-comp-learner-%s:\s*color-mix\(in srgb, var\(--bs-%2$s\) (\d+)%%, var\(--dimensions-%2$s-ink\)\)~';
        $scss = $this->stylesheet();
        $read = static fn(string $hex): array => array_map('hexdec', str_split(substr($hex, 1), 2));
        foreach ($modes as $mode => $colours) {
            $signs = [];
            foreach (['good' => 'success', 'below' => 'warning'] as $name => $tone) {
                $this->assertSame(1, preg_match(sprintf($mix, $name, $tone), $scss, $share), $name);
                [$fill, $ink] = array_map($read, $colours[$tone]);
                $part = (int) $share[1] / 100;
                $mixed = static fn(int $f, int $i): int => (int) round($f * $part + $i * (1 - $part));
                $signs[$name] = array_map($mixed, $fill, $ink);
                $hex = vsprintf('#%02x%02x%02x', $signs[$name]);
                foreach ($colours['grounds'] as $ground) {
                    $this->assertGreaterThanOrEqual(3, branding::contrast($ground, $hex), "{$mode}: {$name}, {$hex} on {$ground}.");
                }
            }
            $this->assertGreaterThan($signs['good'][0], $signs['good'][1], "{$mode}: green.");
            $this->assertGreaterThan($signs['below'][1], $signs['below'][0], "{$mode}: amber.");
        }
    }

    /**
     * The sentence has no second column beside the rating: it is as wide as its words, and wraps whole when they do not fit.
     *
     * @return void
     */
    public function test_the_sentence_is_whole_on_its_line(): void {
        $own = [];
        foreach ($this->rules($this->stylesheet()) as [$chain, , $declarations]) {
            if (str_ends_with($chain, '__sentence')) {
                $own += $this->declarations($declarations);
            }
        }
        $this->assertSame('0 1 auto', $own['flex'] ?? null);
    }

    /**
     * A scale of any length wraps: its values share the width and a long name breaks, so nothing runs sideways.
     *
     * @return void
     */
    public function test_a_scale_wraps(): void {
        $columns = [];
        foreach ($this->rules($this->stylesheet()) as [$chain, , $own]) {
            $declarations = $this->declarations($own);
            if (preg_match('~__scale(?:--many)?$~', $chain) && isset($declarations['grid-template-columns'])) {
                $columns[] = $declarations['grid-template-columns'];
            }
            if (str_ends_with($chain, '__valuename')) {
                $this->assertSame(['0', 'anywhere'], [$declarations['min-width'], $declarations['overflow-wrap']]);
            }
        }
        $this->assertSame([
            'repeat(2, minmax(0, 1fr))',
            'repeat(4, minmax(0, 1fr))',
            'repeat(5, minmax(0, 1fr))',
        ], $columns);
    }
}
