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
 * Theme Dimensions - Tests for the landing page's brand ground
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use theme_dimensions\local\category\branding;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/order_assertions.php');

/**
 * Compiles scss/landing.scss against Bootstrap with a given $primary and reads the ground it declares.
 *
 * The decision is the compiler's, so it is tested on compiled CSS: a brand colour that keeps white
 * text at 4.5:1 on its lightest stop becomes the gradient of branding::stops(), any other is shaded
 * until it does and stays in its own hue, and both roots that paint the ground, the landing page and
 * the guest entry, carry the same three stops. The panel's ink is that colour, lifted on a dark card.
 * Boost Union compiles the same sheet once per flavour with the flavour's brand colour as $primary,
 * which is the $primary set here.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class landing_scss_test extends \advanced_testcase {
    use order_assertions;

    /** @var array The two roots that paint the ground. */
    private const ROOTS = ['.theme_dimensions-landing', '.theme_dimensions-guestentry'];

    /** @var string The raised surface core's colour mode paints a card with ($dark-surface-raised, $gray-800). */
    private const DARK_CARD = '#343a40';

    /**
     * Compile the landing sheet with a brand colour.
     *
     * @param string $primary The brand colour, as #rrggbb.
     * @return string The compiled CSS.
     */
    private function compile(string $primary): string {
        global $CFG;
        $compiler = new \core_scss();
        $compiler->setImportPaths([$CFG->root . '/lib/bundles/bootstrap/scss']);
        $compiler->append_raw_scss(
            '@import "functions"; @import "variables"; @import "variables-dark"; @import "maps"; @import "mixins";'
            . "\n\$primary: {$primary};\n"
            . file_get_contents(dirname(__DIR__, 2) . '/scss/landing.scss')
        );
        return $compiler->to_css();
    }

    /**
     * The declarations of the first rule whose selector is exactly the one given.
     *
     * @param string $css The compiled CSS.
     * @param string $selector The selector, as the compiler prints it.
     * @return string The declaration block, without its braces.
     */
    private function rule(string $css, string $selector): string {
        $found = preg_match('~(?:^|[}\s])' . preg_quote($selector, '~') . '\s*\{([^}]*)\}~', $css, $matches);
        $this->assertSame(1, $found, "No rule for {$selector}.");
        return $matches[1];
    }

    /**
     * The three stops a root declares.
     *
     * @param string $css The compiled CSS.
     * @param string $root The root's selector.
     * @return array Keys from, mid and to, each the declared value.
     */
    private function stops(string $css, string $root): array {
        $block = $this->rule($css, $root);
        $stops = [];
        foreach (['from', 'mid', 'to'] as $stop) {
            $found = preg_match('~--dim-landing-' . $stop . ':\s*([^;]+);~', $block, $matches);
            $this->assertSame(1, $found, "{$root} has no {$stop}.");
            $stops[$stop] = trim($matches[1]);
        }
        return $stops;
    }

    /**
     * Brand colours on whose lightest stop white text reads at 4.5:1 or more.
     *
     * @return array Named cases of one colour.
     */
    public static function branded_provider(): array {
        return [
            'burgundy' => ['#7a1f2b'],
            'the design system navy as a brand' => ['#070093'],
        ];
    }

    /**
     * A brand colour dark enough for white text becomes the ground, with branding::stops()'s stops.
     *
     * @param string $primary The brand colour.
     */
    #[DataProvider('branded_provider')]
    public function test_a_dark_brand_colour_is_the_ground(string $primary): void {
        $css = $this->compile($primary);
        foreach (self::ROOTS as $root) {
            $this->assertSame(branding::stops($primary), array_map(
                fn(string $value): ?string => branding::hex($value),
                $this->stops($css, $root)
            ), $root);
        }
    }

    /**
     * Brand colours on whose lightest stop white text reads under 4.5:1.
     *
     * Boost's default blue is the case that matters: a site with no brand colour gets it, one step darker.
     * Its lightest stop reads about 4.3:1, so a floor lowered under that would leave it unshaded and fail here.
     *
     * @return array Named cases of one colour.
     */
    public static function light_provider(): array {
        return [
            'Boost default blue' => ['#0f6cbf'],
            'amber' => ['#f0b400'],
        ];
    }

    /**
     * The first 4% step of shade of a colour whose lightest stop carries white text at the floor, as the sheet finds it.
     *
     * @param string $primary The brand colour.
     * @return array The step and the shaded colour's channels.
     */
    private static function expected_base(string $primary): array {
        $channels = array_map('hexdec', str_split(ltrim($primary, '#'), 2));
        for ($step = 0; $step <= 25; $step++) {
            $shaded = array_map(fn(int $c): int => (int) round($c * (1 - $step * 0.04)), $channels);
            $lightest = branding::stops(vsprintf('#%02x%02x%02x', $shaded))['to'];
            if (branding::contrast($lightest, '#ffffff') >= branding::FLOOR) {
                return [$step, $shaded];
            }
        }
        return [25, $shaded];
    }

    /**
     * A brand colour too light for white text is shaded until white reads on its lightest stop, and keeps its hue.
     *
     * The control is the colour's own stops, which fail the floor: they are what a missing guard would have declared.
     *
     * @param string $primary The brand colour.
     */
    #[DataProvider('light_provider')]
    public function test_a_light_brand_colour_is_shaded_until_white_reads(string $primary): void {
        $this->assertLessThan(branding::FLOOR, branding::contrast(branding::stops($primary)['to'], '#ffffff'));
        [$step, $base] = self::expected_base($primary);
        $this->assertGreaterThan(0, $step);
        $css = $this->compile($primary);
        foreach (self::ROOTS as $root) {
            $stops = $this->stops($css, $root);
            $this->assertGreaterThanOrEqual(branding::FLOOR, branding::contrast($stops['to'], '#ffffff'), $root);
            $mid = array_map('hexdec', str_split(ltrim((string) branding::hex($stops['mid']), '#'), 2));
            foreach ($base as $i => $channel) {
                $this->assertEqualsWithDelta($channel, $mid[$i], 1, "{$root}: the mid stop is the brand colour, shaded.");
            }
        }
    }

    /**
     * The panel's ink (section titles, checks) is the base on the white card and reads at the floor on the dark one.
     *
     * @param string $primary The brand colour.
     */
    #[DataProvider('light_provider')]
    #[DataProvider('branded_provider')]
    public function test_the_panel_ink_reads_on_the_card_in_both_modes(string $primary): void {
        $css = $this->compile($primary);
        $light = $this->rule($css, '.theme_dimensions-landing');
        $this->assertSame(1, preg_match('~--dim-landing-ink:\s*([^;]+);~', $light, $matches));
        $this->assertSame($this->stops($css, '.theme_dimensions-landing')['mid'], trim($matches[1]));
        $this->assertGreaterThanOrEqual(branding::FLOOR, branding::contrast(trim($matches[1]), '#ffffff'));

        $dark = $this->rule($css, ':root[data-bs-theme="dark"] .theme_dimensions-landing');
        $this->assertSame(1, preg_match('~--dim-landing-ink:\s*([^;]+);~', $dark, $matches));
        $this->assertGreaterThanOrEqual(branding::FLOOR, branding::contrast(trim($matches[1]), self::DARK_CARD));
    }

    /**
     * The kicker over the hero's title reads at the floor on the ground's darkest and middle stops, which its line covers, and
     * is white on a right-to-left page, whose line starts at the lightest.
     *
     * @param string $primary The brand colour.
     */
    #[DataProvider('light_provider')]
    #[DataProvider('branded_provider')]
    #[TestWith(['#0f6cbf'])]
    #[TestWith(['#d6006c'])]
    #[TestWith(['#ff0000'])]
    public function test_the_kicker_reads_on_the_hero(string $primary): void {
        $css = $this->compile($primary);
        $stops = $this->stops($css, '.theme_dimensions-landing');
        $kicker = $this->rule($css, '.theme_dimensions-landing .dimensions-landing__kicker');
        $this->assertSame(1, preg_match('~(?:^|;)\s*color:\s*([^;]+);~', $kicker, $ink));
        foreach (['from', 'mid'] as $stop) {
            $ratio = branding::contrast(branding::hex($ink[1]), branding::hex($stops[$stop]));
            $this->assertGreaterThanOrEqual(branding::FLOOR, $ratio, "{$ink[1]} on {$stop}");
        }
        $mirrored = $this->rule($css, '.theme_dimensions-landing.dir-rtl .dimensions-landing__kicker');
        $this->assertStringContainsString('color: var(--dim-ds-text-inverse);', $mirrored);
        $this->assertGreaterThanOrEqual(branding::FLOOR, branding::contrast('#ffffff', branding::hex($stops['to'])));
    }

    /**
     * A brand dark enough for the progress green keeps it, unmixed.
     */
    public function test_the_kicker_is_the_progress_green_where_it_reads(): void {
        $kicker = $this->rule($this->compile('#070093'), '.theme_dimensions-landing .dimensions-landing__kicker');
        $this->assertStringContainsString('color: #69e000;', $kicker);
    }

    /**
     * The summary and the panel take the hero's inset, and the panel's titles and checks read the ink.
     */
    public function test_the_text_lines_up_with_the_title_and_the_panel_reads_the_ink(): void {
        $css = $this->compile('#0f6cbf');
        $this->assertStringContainsString(
            'padding: 2.5rem var(--dim-landing-inset) 3.25rem',
            $this->rule($css, '.theme_dimensions-landing .dimensions-landing__hero')
        );
        $this->assertStringContainsString(
            'padding-inline: var(--dim-landing-inset)',
            $this->rule($css, '.theme_dimensions-landing .dimensions-landing__section--summary')
        );
        $panel = $this->rule($css, '.theme_dimensions-landing .dimensions-landing__panel');
        $this->assertStringContainsString('var(--dim-landing-inset)', $panel);
        $this->assertStringContainsString('border: 1px solid var(--dim-landing-soft)', $panel);
        $this->assertStringContainsString(
            'color: var(--dim-landing-ink)',
            $this->rule($css, '.theme_dimensions-landing .dimensions-landing__sectiontitle')
        );
        $checklist = '.theme_dimensions-landing .dimensions-landing__panel ul:not(.dimensions-landing__relatedlist)';
        $this->assertStringContainsString('background: var(--dim-landing-ink)', $this->rule($css, "{$checklist} > li::before"));
        $this->assertStringContainsString('list-style: none', $this->rule($css, $checklist));
    }

    /**
     * The summary is clipped at the measured cut only while cut, and the calendar link keeps off the button above it.
     */
    public function test_the_summary_cut_and_the_calendar_gap(): void {
        $css = $this->compile('#0f6cbf');
        $cut = $this->rule(
            $css,
            '.theme_dimensions-landing .dimensions-landing__summary--cut .dimensions-landing__summarytext'
        );
        $this->assertStringContainsString('max-height: calc(var(--dim-landing-summary-cut) + 3rem)', $cut);
        $this->assertStringContainsString('overflow: hidden', $cut);
        $this->assertStringContainsString('mask-image: linear-gradient(', $cut);
        // The text is clipped through the class alone: a bare summary is never cut.
        $this->assertDoesNotMatchRegularExpression(
            '~\.theme_dimensions-landing \.dimensions-landing__summarytext\s*\{[^}]*max-height~',
            $css
        );
        $this->assertStringContainsString(
            'margin-top: 0.5rem',
            $this->rule($css, '.theme_dimensions-landing .dimensions-landing__trailcalendar')
        );
        $toggle = $this->rule($css, '.theme_dimensions-landing .dimensions-landing__summarytoggle');
        $this->assertStringContainsString('color: var(--bs-link-color)', $toggle);
    }

    /**
     * The trail's connector runs from each circle to the next and ends in the last one, whatever the last card's height.
     */
    public function test_the_trail_connector_ends_in_the_last_circle(): void {
        $css = $this->compile('#0f6cbf');
        $segment = $this->rule($css, '.theme_dimensions-landing .dimensions-landing__step:not(:last-child)::before');
        // From the circle's centre (2.5rem down, 32px tall) to the next one's: the step plus the list's gap.
        $this->assertStringContainsString('top: calc(2.5rem + 16px)', $segment);
        $this->assertStringContainsString('height: calc(100% + 1rem)', $segment);
        $this->assertStringContainsString(
            'margin-top: 2.5rem',
            $this->rule($css, '.theme_dimensions-landing .dimensions-landing__stepnum')
        );
        $this->assertStringContainsString('gap: 1rem', $this->rule($css, '.theme_dimensions-landing .dimensions-landing__steps'));
        // No line drawn over the whole list, which ran past the last circle on a card taller than its offset.
        $this->assertStringNotContainsString('.dimensions-landing__steps::before', $css);
        $this->assertDoesNotMatchRegularExpression('~\.dimensions-landing__step::before~', $css);
    }

    /**
     * The hero, the guest entry's card and its button read the ground, not the navy tokens.
     */
    public function test_the_painted_rules_read_the_ground(): void {
        $css = $this->compile('#7a1f2b');
        $gradient = 'linear-gradient(135deg, var(--dim-landing-from), var(--dim-landing-mid) 55%, var(--dim-landing-to))';
        $this->assertStringContainsString(
            $gradient,
            $this->rule($css, '.theme_dimensions-landing .dimensions-landing__hero')
        );
        $this->assertStringContainsString(
            $gradient,
            $this->rule($css, '.theme_dimensions-guestentry .dimensions-guestentry__card')
        );
        $this->assertMatchesRegularExpression(
            '~(^|;)\s*color:\s*var\(--dim-landing-mid\);~',
            $this->rule($css, '.theme_dimensions-guestentry .dimensions-guestentry__button')
        );
    }

    /**
     * Full width, the banner takes the category hero's geometry and veils the course image in the page's own stops.
     *
     * Below md the header escapes .main-inner's 8px; from md up .main-inner spans the page and pays the 56px itself,
     * the header escapes them and every other child keeps Boost's column (830px less the 8px each side). The image is
     * veiled at the category hero's default overlay, 78%, in the three stops the ground declares.
     */
    public function test_the_full_width_banner_takes_the_category_geometry(): void {
        $primary = '#7a1f2b';
        $css = $this->compile($primary);

        $this->assertMatchesRegularExpression(
            '~(^|;)\s*margin-inline:\s*-8px;~',
            $this->rule($css, 'body.dim-landing-fullwidth #page-header')
        );
        $this->assertMatchesRegularExpression(
            '~@media \(min-width: 768px\)\s*\{[^@]*?body\.dim-landing-fullwidth #page\.drawers \.main-inner\s*\{'
            . '\s*width: auto;\s*max-width: none;\s*margin-inline: -48px;\s*padding-inline: 56px;~',
            $css
        );
        $this->assertMatchesRegularExpression(
            '~body\.dim-landing-fullwidth #page\.drawers \.main-inner > :not\(#page-header\)\s*\{\s*max-width: 814px;'
            . '\s*margin-inline: auto;~',
            $css
        );
        $this->assertMatchesRegularExpression(
            '~@media \(min-width: 768px\)\s*\{[^@]*?body\.dim-landing-fullwidth #page-header\s*\{\s*max-width: none;'
            . '\s*margin-inline: -56px;~',
            $css
        );

        $veil = $this->rule($css, 'body.dim-landing-fullwidth .dimensions-landing__hero--image::before');
        $stops = branding::stops($primary);
        foreach (['from', 'mid', 'to'] as $stop) {
            $this->assertStringContainsString(branding::rgba($stops[$stop], 0.78), $veil, $stop);
        }
        $this->assertStringContainsString(
            'opacity: 1',
            $this->rule($css, 'body.dim-landing-fullwidth .dimensions-landing__hero--image .dimensions-landing__hero-media')
        );
    }

    /**
     * From lg up Boost's standard layout pays its toggle reserve on each side of the page instead of the 3rem
     * (MDL-90206), and the banner escapes that much: with the 3rem the band stops short of the viewport edges.
     *
     * The sheet compiled alone reads the default (3rem); the theme's compile reads Boost's $drawer-toggle-reserve.
     */
    public function test_the_full_width_banner_follows_boosts_gutter_from_lg_up(): void {
        $scss = (string) file_get_contents(dirname(__DIR__, 2) . '/scss/landing.scss');
        $this->assertStringContainsString("\n\$drawer-toggle-reserve: 3rem !default;\n", $scss, 'Boost\'s value wins.');

        $css = $this->compile('#7a1f2b');
        $this->assertMatchesRegularExpression(
            '~@media \(min-width: 992px\)\s*\{[^@]*?body\.dim-landing-fullwidth #page\.drawers \.main-inner\s*\{'
            . '\s*margin-inline: calc\(-1 \* 3rem\);\s*padding-inline: calc\(3rem \+ 8px\);~',
            $css
        );
        $this->assertMatchesRegularExpression(
            '~@media \(min-width: 992px\)\s*\{[^@]*?body\.dim-landing-fullwidth #page-header\s*\{'
            . '\s*margin-inline: calc\(-1 \* calc\(3rem \+ 8px\)\);~',
            $css
        );
    }

    /**
     * The shortcode's block draws the band with the landing page's own rules, and declares the ground it reads.
     */
    public function test_the_shortcode_block_takes_the_landing_bands_rules(): void {
        $css = $this->compile('#0f6cbf');

        $parts = [
            'dimensions-landing__stepcard',
            'dimensions-landing__stepname a',
            'dimensions-landing__relateditem',
            'dimensions-landing__sectiontitle',
        ];
        foreach ($parts as $part) {
            $this->assertSame(
                $this->rule($css, ".theme_dimensions-landing .{$part}"),
                $this->rule($css, ".theme_dimensions-related .{$part}"),
                $part
            );
        }
        $this->assertSame($this->stops($css, '.theme_dimensions-landing'), $this->stops($css, '.theme_dimensions-related'));
        $dark = $this->rule($css, ':root[data-bs-theme="dark"] .theme_dimensions-related');
        $this->assertSame($this->rule($css, ':root[data-bs-theme="dark"] .theme_dimensions-landing'), $dark);
    }

    /**
     * The panel's checklist marks the editor's lists only: the related courses band a section holds keeps its cards.
     */
    public function test_the_panel_checklist_leaves_the_related_band_alone(): void {
        $css = $this->compile('#0f6cbf');
        $panel = '.theme_dimensions-landing .dimensions-landing__panel ul';

        foreach (['', ' > li', ' > li::before', ' > li::after'] as $part) {
            $this->assertStringNotContainsString("{$panel}{$part} {", $css, "A bare list{$part} would reach the band.");
            $this->rule($css, "{$panel}:not(.dimensions-landing__relatedlist){$part}");
        }
    }

    /**
     * The current step's status label, filled with the ink, draws a 1px edge that shows against that fill in both modes.
     *
     * The edge is the label's own ink mixed into its fill at 30% (the theme's rule for a state's edge), so it is
     * lighter than the brand fill on the light page and darker than the lifted ink on the dark one, at no less than
     * the theme's floor for a state's edge (family_tokens_test::EDGE_FLOOR, 1.25:1).
     *
     * @param string $primary The brand colour.
     */
    #[DataProvider('light_provider')]
    #[DataProvider('branded_provider')]
    public function test_the_current_step_label_shows_its_edge_in_both_modes(string $primary): void {
        $css = $this->compile($primary);
        $current = $this->rule($css, '.theme_dimensions-landing .dimensions-landing__step--current .dimensions-landing__stepstate');
        $this->assertStringContainsString('border-color: var(--dim-landing-ink-edge)', $current);
        $this->assertStringContainsString('background: var(--dim-landing-ink)', $current);
        foreach (['.theme_dimensions-landing', ':root[data-bs-theme="dark"] .theme_dimensions-landing'] as $root) {
            $block = $this->rule($css, $root);
            $this->assertSame(1, preg_match('~--dim-landing-ink:\s*([^;]+);~', $block, $ink), "{$root} declares the ink.");
            $this->assertSame(1, preg_match('~--dim-landing-ink-edge:\s*([^;]+);~', $block, $edge), "{$root} declares the edge.");
            [$ink, $edge] = [trim($ink[1]), trim($edge[1])];
            $this->assertNotSame($ink, $edge, "{$root}: the edge is not the fill.");
            $this->assertGreaterThanOrEqual(1.25, branding::contrast($ink, $edge), "{$root}: {$edge} shows on {$ink}.");
        }
    }

    /**
     * The chooser shows the body of the checked choice, one rule per position up to the page's limit, and every body
     * where the browser has no :has().
     */
    public function test_the_chooser_shows_the_checked_choice_up_to_the_pages_limit(): void {
        $css = $this->compile('#0f6cbf');
        $max = (new \ReflectionClassConstant(\theme_dimensions\output\landing_page::class, 'CHOICES_MAX'))->getValue();
        $supports = strpos($css, '@supports selector(:has(a))');
        $this->assertNotFalse($supports, 'The bodies are hidden only where :has() can show one again.');
        $hidden = strpos($css, '.dimensions-landing__choicebody,');
        $this->assert_position_before($supports, $hidden, 'No body is hidden outside the @supports block.');
        for ($position = 1; $position <= $max + 1; $position++) {
            $selector = '.theme_dimensions-landing .dimensions-landing__chooser:has(.dimensions-landing__choiceinput--'
                . $position . ':checked) .dimensions-landing__choicebody--' . $position;
            if ($position <= $max) {
                $this->assertStringContainsString('display: block', $this->rule($css, $selector), "Position {$position}.");
            } else {
                $this->assertStringNotContainsString($selector, $css, 'No rule past the page\'s limit.');
            }
        }
    }

    /**
     * Side by side, one surface slides to the chosen cell; stacked, the chosen row alone opens; and every motion of
     * the choice runs only for a reader who did not ask for reduced motion.
     */
    public function test_the_choice_moves_only_without_reduced_motion(): void {
        $css = $this->compile('#0f6cbf');
        $supports = strpos($css, '@supports selector(:has(a))');
        $this->assertNotFalse($supports);
        $thumb = strpos($css, '.dimensions-landing__chooser--side .dimensions-landing__choicethumb');
        $this->assert_position_before($supports, $thumb, 'The sliding surface is drawn only where :has() can place it.');
        for ($position = 2; $position <= 4; $position++) {
            $this->assertStringContainsString(
                '--dim-landing-choice-i: ' . ($position - 1),
                $this->rule($css, '.theme_dimensions-landing .dimensions-landing__chooser:has(.dimensions-landing__choiceinput--'
                    . $position . ':checked)'),
                "Position {$position}."
            );
        }
        $collapsed = '.theme_dimensions-landing .dimensions-landing__chooser--stacked .dimensions-landing__choicemore';
        $this->assertStringContainsString('grid-template-rows: 0fr', $this->rule($css, $collapsed));

        $motion = strpos($css, '@media (prefers-reduced-motion: no-preference)');
        $this->assertNotFalse($motion);
        $movements = [
            'transform var(--dimensions-motion-base)',
            'grid-template-rows var(--dimensions-motion-base)',
            'animation: dim-landing-choice-in',
        ];
        foreach ($movements as $moving) {
            $at = strpos($css, $moving);
            $this->assertNotFalse($at, "{$moving} is declared.");
            $this->assertGreaterThan($motion, $at, "{$moving} is inside the no-preference block.");
        }
    }

    /**
     * A long amount wraps between its figure and its period, never past the card's clipped edge or the phone's width.
     *
     * The card is 300 pixels wide and clipped, and "R$ 1.290,00 a cada 3 meses" is wider: only the figure itself stays on
     * one line (the template wraps it, theme_dimensions/landing_price, in a span of its own), while the amount in the card,
     * a chooser cell's amount and the phone bar's amount may wrap (a cell's at the space inside the figure, too: a cell
     * of a three-way chooser is narrower than a long figure, and a chooser holding a period is stacked). The bar's
     * amount shares its row with the button, so it may also shrink. The figure's own rule is the control: the one place
     * nowrap stays.
     */
    public function test_a_long_amount_wraps_between_its_figure_and_its_period(): void {
        $css = $this->compile('#0f6cbf');
        $root = '.theme_dimensions-landing ';
        $this->assertStringContainsString('white-space: nowrap', $this->rule($css, $root . '.dimensions-landing__figure'));
        foreach (['amount', 'choiceamount', 'baramount'] as $amount) {
            $block = $this->rule($css, $root . '.dimensions-landing__' . $amount);
            $this->assertStringNotContainsString('nowrap', $block, "{$amount} wraps.");
        }
        $bar = $this->rule($css, $root . '.dimensions-landing__baramount');
        $this->assertStringContainsString('min-width: 0', $bar, 'The bar\'s amount may shrink beside the button.');
        $this->assertStringContainsString('overflow-wrap: anywhere', $bar);

        $template = file_get_contents(dirname(__DIR__, 2) . '/templates/landing_price.mustache');
        $this->assertStringContainsString('<span class="dimensions-landing__figure">{{amount}}</span>', $template);
    }
}
