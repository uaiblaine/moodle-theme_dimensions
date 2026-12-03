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
 * Theme Dimensions - Tests for the theme's link buttons
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * The theme's own .btn-link controls carry no underline, at rest or hovered, in either colour mode: one rule in
 * scss/post.scss lists them, outweighs core's dark-mode underline of a region's links and Bootstrap's hover, and
 * every btn-link the theme's markup draws is in that list.
 *
 * They are actions standing on their own, never a link inside prose: WCAG 1.4.1 asks a cue other than colour only of
 * the latter, so the pointer changes their ink instead, and the focus ring marks the keyboard.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class link_buttons_scss_test extends \advanced_testcase {
    /** @var string The two ids every page's content sits under. */
    private const PAGE = '#page-wrapper #page';

    /**
     * What tells each kind of link button apart in the markup, and the selector of the list that covers it.
     *
     * @return array marker => selector.
     */
    private static function covered(): array {
        return [
            'dim-cal__' => self::PAGE . ' .dim-cal .btn-link',
            'dim-comp-rview-linkbtn' => self::PAGE . ' .dim-comp-rview-linkbtn',
            'data-action="delete-evidence"' => self::PAGE . ' .btn-link[data-action="delete-evidence"]',
            'dim-cmodal__reviews' => '.modal .btn-link.dim-cmodal__reviews',
        ];
    }

    /**
     * The rule's selector list and its body, from scss/post.scss.
     *
     * @return array [selectors, body].
     */
    private function rule(): array {
        $scss = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/post.scss');
        $this->assertSame(
            1,
            preg_match(
                '~^(' . preg_quote(self::PAGE, '~') . ' \.dim-cal \.btn-link,\n[^{]*)\{\n(.*?)\n\}\n~ms',
                $scss,
                $match
            ),
            'The link buttons\' rule is one top-level rule of post.scss.'
        );
        $selectors = array_map('trim', explode(",\n", trim($match[1])));
        return [$selectors, $match[2]];
    }

    /**
     * Every .btn-link the theme's templates and its client code draw is one of the kinds the rule lists.
     *
     * @return void
     */
    public function test_every_link_button_the_theme_draws_is_in_the_list(): void {
        [$selectors] = $this->rule();
        $root = dirname(__DIR__, 2);
        $files = [];
        foreach (['templates', 'js/esm/src', 'amd/src', 'classes'] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir));
            foreach ($iterator as $file) {
                if ($file->isFile() && preg_match('~\.(mustache|tsx?|js|php)$~', $file->getFilename())) {
                    $files[] = $file->getPathname();
                }
            }
        }
        $found = 0;
        foreach ($files as $path) {
            foreach (file($path) as $number => $line) {
                if (!preg_match('~class(?:Name)?="[^"]*\bbtn-link\b~', $line)) {
                    continue;
                }
                $found++;
                $where = substr($path, strlen($root) + 1) . ':' . ($number + 1);
                $kinds = array_filter(
                    self::covered(),
                    fn(string $marker): bool => str_contains($line, $marker),
                    ARRAY_FILTER_USE_KEY
                );
                $this->assertCount(1, $kinds, "{$where} draws a btn-link the link buttons' rule does not list.");
                $this->assertContains(reset($kinds), $selectors, "{$where}: its kind's selector is in the rule.");
            }
        }
        $this->assertGreaterThanOrEqual(6, $found, 'Precondition: the scan finds the btn-links the theme draws today.');
    }

    /**
     * The rule takes the underline off at rest and hovered and changes the ink on hover; each selector under #page
     * outweighs core's dark-mode underline, read from core's stylesheet, and each one in a dialogue outweighs
     * Bootstrap's .btn-link:hover; the profile card's actions no longer underline on hover either.
     *
     * @return void
     */
    public function test_the_rule_outweighs_core_and_bootstrap(): void {
        [$selectors, $body] = $this->rule();
        $this->assertMatchesRegularExpression(
            '~^    text-decoration: none;\n\n    &:hover,\n    &:focus \{\n        color: var\(--dim-ds-text-link-hover\);\n'
                . '        text-decoration: none;\n    \}$~',
            $body
        );
        $this->assertStringNotContainsString('underline', $body);

        $cores = $this->cores_dark_underline('#region-main');
        $hover = self::specificity('.btn-link:hover');
        $this->assertSame([0, 2, 0], $hover, 'Bootstrap\'s hover underline of a .btn-link.');
        $page = 0;
        foreach ($selectors as $selector) {
            if (str_starts_with($selector, self::PAGE . ' ')) {
                $page++;
                $this->assertGreaterThan(0, self::specificity($selector) <=> $cores, "{$selector} outweighs core's underline.");
            } else {
                $this->assertStringStartsWith('.modal ', $selector, 'A selector outside #page is a dialogue\'s.');
            }
            $this->assertGreaterThan(0, self::specificity($selector . ':hover') <=> $hover, "{$selector} outweighs the hover.");
        }
        $this->assertSame(5, $page, 'Precondition: the five selectors under #page.');

        $scss = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/post.scss');
        $this->assertSame(1, preg_match('~^\.dimensions-profile-actions \{\n(.*?)\n\}\n~ms', $scss, $actions));
        $this->assertStringContainsString('color: var(--dim-ds-text-link-hover);', $actions[1]);
        $this->assertStringNotContainsString('underline', $actions[1], 'A profile card\'s action changes its ink only.');
    }

    /**
     * A selector's specificity as [ids, classes, elements]: an attribute and a pseudo-class count as a class, a :not()
     * counts as its argument, and the universal selector and the combinators count nothing.
     *
     * The same in calendar_scss_test, category_scss_test, competency_scss_test, competencyreport_scss_test and
     * link_buttons_scss_test: keep the five copies, and those of cores_dark_underline(), in step.
     *
     * @param string $selector One complex selector, no list.
     * @return int[]
     */
    private static function specificity(string $selector): array {
        $total = [0, 0, 0];
        while (preg_match('~:not\(([^()]*)\)~', $selector, $not)) {
            $inner = self::specificity($not[1]);
            foreach ($inner as $i => $count) {
                $total[$i] += $count;
            }
            $selector = str_replace($not[0], ' ', $selector);
        }
        $selector = (string) preg_replace('~\[[^\]]*\]~', ' .attr ', $selector);
        $total[0] += preg_match_all('~#[\w-]+~', $selector);
        $total[1] += preg_match_all('~\.[\w-]+|:(?!:)[\w-]+~', $selector);
        $total[2] += preg_match_all('/(?:^|[\s>+~])([a-z][\w-]*)/i', $selector);
        return $total;
    }

    /**
     * The weight of core's dark-mode underline of a region's links, read from core's stylesheet in either spelling 5.3
     * has shipped, as the heavier, today's selector weighs: the weight a theme rule must outweigh on any 5.3 core.
     *
     * Core's rule (theme/boost/scss/moodle/dark.scss) underlines the links of #page-header, #region-main and
     * #page-footer. Up to 5.3.1+ of 2026-11-17 it spared every .btn, at (1,6,1); from 5.3.1+ of 2026-12-03 it spares a
     * .btn but a .btn-link, and a .btn-icon, at (1,8,1), and underlines a button.btn-link at (1,7,1) as well.
     *
     * @param string $region The id core's rule names, with its '#'.
     * @return array The three counts of today's selector under that id, ids first: [1, 8, 1].
     */
    private function cores_dark_underline(string $region): array {
        global $CFG;
        $core = (string) file_get_contents($CFG->dirroot . '/theme/boost/scss/moodle/dark.scss');
        $old = 'a:not(.btn):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)';
        $new = 'a:not(.btn:not(.btn-link)):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)'
            . ':not(.btn-icon)';
        $spelt = [
            $old . " {\n            text-decoration: underline;",
            "a:not(.btn:not(.btn-link)),\n        button.btn-link {\n"
                . "            &:not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link):not(.btn-icon) {\n"
                . "                text-decoration: underline;",
        ];
        $this->assertTrue(
            str_contains($core, $spelt[0]) || str_contains($core, $spelt[1]),
            "Precondition: core's dark-mode underline of links, in one of the two spellings 5.3 has shipped."
        );
        $this->assertStringContainsString("    {$region},\n", $core, "Precondition: core's rule reaches {$region}.");

        $this->assertSame([0, 2, 0], self::specificity(':not(.btn:not(.btn-link))'), 'A nested :not() counts its argument.');
        $this->assertSame([1, 6, 1], self::specificity('[data-bs-theme="dark"] ' . $region . ' ' . $old));
        $cores = self::specificity('[data-bs-theme="dark"] ' . $region . ' ' . $new);
        $this->assertSame([1, 8, 1], $cores, 'The helper reads core\'s weight as a browser does.');
        return $cores;
    }
}
