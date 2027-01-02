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
 * Theme Dimensions - Tests for the wording of the theme's Behat steps, read from its contexts
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use Behat\Behat\Definition\Pattern\PatternTransformer;
use Behat\Behat\Definition\Pattern\Policy\RegexPatternPolicy;
use Behat\Behat\Definition\Pattern\Policy\TurnipPatternPolicy;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Behat loads the contexts of every plugin of a site into one suite and refuses all of it when two define one step,
 * which the continuous integration of a single plugin never meets.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class behat_steps_test extends \basic_testcase {
    /**
     * The steps of this theme, with their quoted values left out.
     *
     * They share no word a rule could ask for, so the list itself is held. A step added here needs a wording that says what
     * it is for in this theme: one that reads as well in any plugin ("the response should contain") is soon written by
     * another one too, and every scenario of a site with both then fails before its first step.
     *
     * @var string[]
     */
    private const STEPS = [
        'I focus the calendar day "..."',
        'I mark the page in the browser',
        'I press "..." over the hidden field of its name',
        'I probe the "..." first paint of "..." as "..."(?: pressing "...")?',
        'I should not see the landing page address of course "..."',
        'I should see the landing page address of course "..."',
        'I show the context bar of the navbar',
        'I tap "..." "..." as a touch pointer',
        'focus mode is switched on for the site',
        'somebody is present in the Jitsi room "..."',
        'the Boost Union flavours "..." are offered as looks',
        'the activity "..." develops the competency "..."',
        'the browser is on the landing page of course "..."',
        'the category "..." has a crest',
        'the compact navbar gives its navigation more room than the full navbar',
        'the course "..." has a course image',
        'the course "..." has focus mode "..."',
        'the course "..." is "..." for discoverability',
        'the course "..." is a step of the trail "..."',
        'the current panel of the drawer is in view',
        'the export of the theme settings should contain "..."',
        'the landing page of the selection "..." shows the notice "..."',
        'the navbar keeps its mode for a second, and its menu button agrees',
        'the page in the browser is( not)? the one I marked',
        'the page is drawn in the Boost Union flavour "..."',
        'the platform recorded "..." completed "..." for "..."',
        'the showcase performance fixture exists',
        'the site navigation has "..." custom menu items',
        'the theme_dimensions performance probe is enabled',
    ];

    /**
     * The theme defines the listed steps, each read whole, and no other.
     *
     * @return void
     */
    public function test_the_steps_are_the_listed_ones(): void {
        $found = [];
        foreach ($this->own_steps() as $step) {
            $this->assertMatchesRegularExpression('~^/\\^.*\\$/$~', $step, 'A step matches part of a line');
            $found[] = preg_replace('~"\\(.*?\\)"~', '"..."', substr($step, 2, -2));
        }
        sort($found);
        $this->assertSame(self::STEPS, $found);
    }

    /**
     * Every step is used by a feature, and each line that uses one is answered by that step alone, core's included.
     *
     * A step's placeholders can take in the wording of another one: Behat then calls the line ambiguous.
     *
     * @return void
     */
    public function test_no_line_of_a_feature_is_answered_by_two_steps(): void {
        global $CFG;

        $transformer = new PatternTransformer();
        $transformer->registerPatternPolicy(new RegexPatternPolicy());
        $transformer->registerPatternPolicy(new TurnipPatternPolicy());

        $directories = array_filter(\core_component::get_core_subsystems());
        $directories[] = $CFG->libdir;
        $files = [];
        foreach ($directories as $directory) {
            $files = array_merge($files, glob($directory . '/tests/behat/behat_*.php'));
        }
        $core = $this->steps(array_unique($files));
        // The control: core's general steps are among them.
        $this->assertContains('/^I reload the page$/', $core);

        $lines = [];
        foreach (glob(dirname(__DIR__) . '/behat/*.feature') as $file) {
            preg_match_all('~^\s*(?:Given|When|Then|And|But) (.+?)\s*$~m', (string) file_get_contents($file), $matches);
            $lines = array_merge($lines, $matches[1]);
        }

        $own = $this->own_steps();
        $all = [];
        foreach (array_unique(array_merge($own, $core)) as $step) {
            $all[$step] = $transformer->transformPatternToRegex($step);
        }
        foreach ($own as $step) {
            $uses = preg_grep($all[$step], $lines);
            $this->assertNotEmpty($uses, "No feature uses: $step");
            foreach (array_unique($uses) as $line) {
                $answers = array_keys(array_filter($all, static fn(string $regex): bool => (bool) preg_match($regex, $line)));
                $this->assertSame([$step], $answers, $line);
            }
        }
    }

    /**
     * The steps this plugin's contexts define.
     *
     * @return string[]
     */
    private function own_steps(): array {
        $steps = $this->steps(glob(dirname(__DIR__) . '/behat/behat_*.php'));
        $this->assertNotEmpty($steps);

        return $steps;
    }

    /**
     * The steps some contexts define, as their docblocks or attributes write them.
     *
     * @param string[] $files The contexts' files.
     * @return string[]
     */
    private function steps(array $files): array {
        $steps = [];
        foreach ($files as $file) {
            preg_match_all(
                '~^\s*(?:\*\s*@(?:Given|When|Then)\s+(.+?)|\#\[(?:Given|When|Then)\([\'"](.+)[\'"]\)\])\s*$~m',
                (string) file_get_contents($file),
                $matches,
                PREG_SET_ORDER
            );
            foreach ($matches as $match) {
                $steps[] = $match[2] ?? $match[1];
            }
        }

        return $steps;
    }
}
