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
 * Theme Dimensions - Tests for the row another plugin gives the profile layer's "Display" group
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use core\hook\manager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\hook\display_row;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/order_assertions.php');

/**
 * Tests for the display_row hook, entered through profilelayer::context() and the rendered template.
 *
 * The listeners are real ones, called by core's hook manager: redirected for a test of one listener, registered from a
 * hooks file for the test of two. What a refused answer leaves is compared with the layer nobody answered for, whole.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(display_row::class)]
#[CoversClass(profilelayer::class)]
final class profilelayer_displayrow_test extends \advanced_testcase {
    use order_assertions;

    /**
     * A logged-in person on a site with no colour modes, no look and one language: "Display" has nothing of its own.
     *
     * @return void
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setUser(self::getDataGenerator()->create_user());
        set_config('enablecolourmodes', 0, 'theme_boost');
        $this->nobody_listens();
    }

    /**
     * Forget the hook manager a test put in the container.
     *
     * @return void
     */
    protected function tearDown(): void {
        \core\di::reset_container();
        parent::tearDown();
    }

    /**
     * No listener: the layer as a site without such a plugin has it, whatever is installed beside the theme here.
     *
     * @return void
     */
    private function nobody_listens(): void {
        \core\di::set(manager::class, manager::phpunit_get_instance([]));
    }

    /**
     * Register one listener.
     *
     * @param callable $listener Given the hook.
     * @return void
     */
    private function listen(callable $listener): void {
        $this->redirectHook(display_row::class, $listener);
    }

    /**
     * The template data for some items of core's user menu, on a standard page.
     *
     * @param array $items The items, besides Log out.
     * @param array|null $lookmenu flavourchoice::menu()'s answer.
     * @param array $submenus The submenus.
     * @return array
     */
    private function context(array $items, ?array $lookmenu = null, array $submenus = []): array {
        global $PAGE;

        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url('/my/');
        $items[] = $this->item('Log out', '/login/logout.php?sesskey=x', 'logout,moodle');

        return profilelayer::context(
            ['items' => $items, 'submenus' => $submenus],
            $page,
            $PAGE->get_renderer('core'),
            $lookmenu
        );
    }

    /**
     * A link item of core's user menu.
     *
     * @param string $title The item's title.
     * @param string $url Its address.
     * @param string $identifier Its title identifier.
     * @return \stdClass
     */
    private function item(string $title, string $url, string $identifier = ''): \stdClass {
        return (object) [
            'itemtype' => 'link',
            'link' => true,
            'url' => new \moodle_url($url),
            'title' => $title,
            'titleidentifier' => $identifier,
        ];
    }

    /**
     * The groups' rows by the group's key.
     *
     * @param array $context The template data.
     * @return array key => rows.
     */
    private function rows(array $context): array {
        return array_column($context['groups'], 'rows', 'key');
    }

    /**
     * The layer's markup.
     *
     * @param array $context The template data.
     * @return string
     */
    private function render(array $context): string {
        global $OUTPUT;

        return $OUTPUT->render_from_template('theme_dimensions/profile_layer', $context);
    }

    /**
     * A Look the layer offers, so "Display" has a row of its own.
     *
     * @return array
     */
    private function lookmenu(): array {
        return ['current' => 'Harbour', 'items' => [
            ['id' => 3, 'text' => 'Harbour', 'url' => new \moodle_url('/theme/dimensions/flavour.php', ['flavour' => 3]),
                'iscurrent' => true, 'mark' => null],
        ]];
    }

    /**
     * The hook is asked once a layer, for the session's user, and its row takes the place of core's in "My area".
     *
     * @return void
     */
    public function test_the_row_moves_from_my_area_to_the_top_of_display(): void {
        global $USER;
        $items = [
            $this->item('Grades', '/grade/report/mygrades.php', 'grades,grades'),
            $this->item('Reading aids', '#reading-aids'),
            $this->item('Calendar', '/calendar/view.php?view=month', 'calendar,core_calendar'),
        ];

        $before = $this->context($items, $this->lookmenu());
        $this->assertSame(
            ['Grades', 'Reading aids', 'Calendar'],
            array_column($this->rows($before)[profilelayer::GROUP_MYAREA], 'label'),
            'Control: with no answer the row stays where core has it.'
        );
        $this->assertSame(['Look'], array_column($this->rows($before)[profilelayer::GROUP_DISPLAY], 'label'));

        $asked = [];
        $this->listen(static function (display_row $hook) use (&$asked): void {
            $asked[] = $hook->get_userid();
            $hook->set_row('reading-aids', 'Reading aids', '3 on');
        });
        $after = $this->context($items, $this->lookmenu());

        $this->assertSame([(int) $USER->id], $asked, 'Asked once, for the session\'s user.');
        $display = $this->rows($after)[profilelayer::GROUP_DISPLAY];
        $this->assertSame(['Reading aids', 'Look'], array_column($display, 'label'));
        $this->assertSame(
            ['label' => 'Reading aids', 'url' => '#reading-aids', 'icon' => profilelayer::ICON_DISPLAYROW,
                'ownicon' => false, 'subview' => '', 'value' => '3 on'],
            $display[0]
        );

        // Everything else is as it was: put the two changes back and the data is the same, key by key.
        $restored = $after;
        $restored['groups'][0]['rows'] = $before['groups'][0]['rows'];
        array_shift($restored['groups'][1]['rows']);
        $this->assertSame($before, $restored);
        $this->assertSame(
            ['Grades', 'Calendar'],
            array_column($this->rows($after)[profilelayer::GROUP_MYAREA], 'label')
        );
    }

    /**
     * Only a row of "My area" with exactly the target's address leaves; a near miss, a smart menu and "Account" stay.
     *
     * @return void
     */
    public function test_only_the_exact_same_page_address_leaves_my_area(): void {
        $items = [
            $this->item('Another element', '#reading-aids-2'),
            $this->item('Another case', '#Reading-aids'),
            $this->item('Another page', '/my/courses.php#reading-aids'),
            (object) ['submenulink' => true, 'submenuid' => 'sm1', 'title' => 'Library', 'text' => 'Library'],
            $this->item('Reading aids', '#reading-aids'),
            $this->item('Preferences', '#reading-aids', 'preferences,moodle'),
        ];
        $submenus = [(object) ['id' => 'sm1', 'title' => 'Library', 'items' => [
            ['title' => 'Aids', 'url' => '#reading-aids', 'itemtype' => 'link'],
        ]]];
        $this->listen(static fn(display_row $hook) => $hook->set_row('reading-aids', 'Aids'));

        $context = $this->context($items, null, $submenus);

        $rows = $this->rows($context);
        $this->assertSame(
            ['Another element', 'Another case', 'Another page', 'Library'],
            array_column($rows[profilelayer::GROUP_MYAREA], 'label')
        );
        $this->assertSame(['Preferences'], array_column($rows[profilelayer::GROUP_ACCOUNT], 'label'));
        $this->assertSame(['Aids'], array_column($context['subviews'][0]['options'], 'label'));
    }

    /**
     * "My area" emptied by the move is not drawn, and "Display" is drawn for the row alone.
     *
     * @return void
     */
    public function test_an_emptied_my_area_goes_and_display_stands_for_the_row_alone(): void {
        $items = [$this->item('Reading aids', '#reading-aids')];
        $this->assertSame([profilelayer::GROUP_MYAREA], array_keys($this->rows($this->context($items))), 'Control.');

        $this->listen(static fn(display_row $hook) => $hook->set_row('reading-aids', 'Reading aids'));
        $context = $this->context($items);

        $this->assertSame([profilelayer::GROUP_DISPLAY], array_keys($this->rows($context)));
        $this->assertTrue($context['groups'][0]['first'], 'No separator stands above the first group.');
        $this->assertFalse($context['groups'][0]['modes']);
        $this->assertTrue($context['groups'][0]['hasrows']);
        $html = $this->render($context);
        $this->assertSame(1, substr_count($html, '<h3 class="dimensions-layer-head"'));
        $this->assertStringContainsString('href="#reading-aids"', $html);
    }

    /**
     * What a listener may throw.
     *
     * @return array
     */
    public static function failing_listeners(): array {
        return [
            'an exception after a valid answer' => [static function (display_row $hook): void {
                $hook->set_row('reading-aids', 'Reading aids');
                throw new \moodle_exception('error');
            }],
            'an error' => [static function (): void {
                throw new \Error('Broken listener');
            }],
            'an answer of the wrong type' => [static function (display_row $hook): void {
                $hook->set_row(['reading-aids'], 'Reading aids');
            }],
        ];
    }

    /**
     * A listener that throws costs its row: the layer is the one nobody answered for.
     *
     * @param callable $listener The listener.
     * @return void
     */
    #[DataProvider('failing_listeners')]
    public function test_a_listener_that_throws_leaves_the_layer_as_it_was(callable $listener): void {
        $items = [$this->item('Reading aids', '#reading-aids')];
        $before = $this->context($items);
        $this->listen($listener);

        $after = $this->context($items);

        $this->assertDebuggingCalled(null, DEBUG_DEVELOPER);
        $this->assertSame($before, $after);

        $this->listen(static fn(display_row $hook) => $hook->set_row('reading-aids', 'Reading aids'));
        $this->assertNotSame($before, $this->context($items), 'Control: the same answer, given whole, is drawn.');
    }

    /**
     * Answers that are not an element's id, a readable label and a short value.
     *
     * @return array
     */
    public static function rubbish(): array {
        return [
            'a fragment' => ['#reading-aids', 'Reading aids', ''],
            'an address' => ['https://example.com/', 'Reading aids', ''],
            'a script' => ['javascript:alert(1)', 'Reading aids', ''],
            'no target' => ['', 'Reading aids', ''],
            'a target that starts with a digit' => ['1reading', 'Reading aids', ''],
            'a target with a line break after it' => ["reading-aids\n", 'Reading aids', ''],
            'a target with something before it' => ['/reading-aids', 'Reading aids', ''],
            'no label' => ['reading-aids', '', '3 on'],
            'a label of spaces' => ['reading-aids', " \u{00A0}\t", '3 on'],
            'a label nobody can see' => ['reading-aids', "\u{200B}\u{200B}", '3 on'],
            'a label that is not UTF-8' => ['reading-aids', "Reading \xff", ''],
            'a label too long' => ['reading-aids', str_repeat('ã', display_row::MAX_LABEL + 1), ''],
            'a value that is not UTF-8' => ['reading-aids', 'Reading aids', "\xff"],
            'a value too long' => ['reading-aids', 'Reading aids', str_repeat('ã', display_row::MAX_VALUE + 1)],
        ];
    }

    /**
     * An invalid answer is not kept: alone it leaves the layer as it was, after a valid one the valid one stands.
     *
     * @param string $target The target.
     * @param string $label The label.
     * @param string $value The value.
     * @return void
     */
    #[DataProvider('rubbish')]
    public function test_rubbish_is_not_kept(string $target, string $label, string $value): void {
        $items = [$this->item('Reading aids', '#reading-aids')];
        $before = $this->context($items);

        $this->listen(static fn(display_row $hook) => $hook->set_row($target, $label, $value));
        $this->assertSame($before, $this->context($items));
        $this->assertDebuggingCalled(null, DEBUG_DEVELOPER);

        $this->listen(static function (display_row $hook) use ($target, $label, $value): void {
            $hook->set_row('valid', 'Valid', '1 on');
            $hook->set_row($target, $label, $value);
        });
        $row = $this->rows($this->context($items))[profilelayer::GROUP_DISPLAY][0];
        $this->assertDebuggingCalled(null, DEBUG_DEVELOPER);
        $this->assertSame(['Valid', '#valid', '1 on'], [$row['label'], $row['url'], $row['value']], 'Control.');
    }

    /**
     * The longest label and value are kept whole, in characters and not bytes, on one line.
     *
     * @return void
     */
    public function test_the_longest_texts_are_kept_on_one_line(): void {
        $label = str_repeat('ã', display_row::MAX_LABEL);
        $value = str_repeat('é', display_row::MAX_VALUE - 2);
        $this->listen(static fn(display_row $hook) => $hook->set_row('a', " {$label}\n", "1\n\n{$value}"));

        $row = $this->rows($this->context([]))[profilelayer::GROUP_DISPLAY][0];

        $this->assertSame($label, $row['label']);
        $this->assertSame('1 ' . $value, $row['value']);
    }

    /**
     * The first of two listeners registered in a hooks file.
     *
     * @param display_row $hook The hook.
     * @return void
     */
    public static function first_listener(display_row $hook): void {
        $hook->set_row('first', 'First', '1 on');
    }

    /**
     * The second of two listeners registered in a hooks file.
     *
     * @param display_row $hook The hook.
     * @return void
     */
    public static function second_listener(display_row $hook): void {
        $hook->set_row('second', 'Second');
    }

    /**
     * Two plugins answer: one row, the later one's whole, and only its target leaves "My area".
     *
     * @return void
     */
    public function test_the_later_of_two_listeners_wins(): void {
        $file = make_request_directory() . '/hooks.php';
        $callback = static fn(string $method, int $priority): array => [
            'hook' => display_row::class,
            'callback' => self::class . '::' . $method,
            'priority' => $priority,
        ];
        $callbacks = [$callback('second_listener', 100), $callback('first_listener', 200)];
        file_put_contents($file, '<?php $callbacks = ' . var_export($callbacks, true) . ';');
        \core\di::set(manager::class, manager::phpunit_get_instance(['theme_dimensions' => $file]));

        $rows = $this->rows($this->context([$this->item('One', '#first'), $this->item('Two', '#second')]));

        $this->assertSame(['One'], array_column($rows[profilelayer::GROUP_MYAREA], 'label'));
        $this->assertCount(1, $rows[profilelayer::GROUP_DISPLAY]);
        $row = $rows[profilelayer::GROUP_DISPLAY][0];
        $this->assertSame(['Second', '#second', ''], [$row['label'], $row['url'], $row['value']]);
    }

    /**
     * The row is a link between the colour modes and the Look, its value inside it, with no arrow, escaped once.
     *
     * @return void
     */
    public function test_the_row_is_drawn_as_a_link_with_its_value(): void {
        set_config('enablecolourmodes', 1, 'theme_boost');
        $value = '3 on & <b>';
        $this->listen(static function (display_row $hook) use (&$value): void {
            $hook->set_row('reading-aids', 'Aids & <i>more</i>', $value);
        });

        $html = $this->render($this->context([], $this->lookmenu()));

        // The class and the address are the ones the module closes the layer by (SELECTORS.SAMEPAGE).
        $found = preg_match('~<a class="dimensions-layer-row" href="#reading-aids">.*?</a>~s', $html, $matches);
        $this->assertSame(1, $found, 'The row is a link of the main view.');
        $this->assertSame(
            '<a class="dimensions-layer-row" href="#reading-aids"><i class="icon fa fa-universal-access fa-fw"'
                . ' aria-hidden="true"></i><span>Aids &amp; &lt;i&gt;more&lt;/i&gt;</span>'
                . ' <span class="dimensions-layer-value">3 on &amp; &lt;b&gt;</span></a>',
            $matches[0],
            'One glyph, hidden; a space between the label and the value, so the name reads as two words.'
        );
        $at = strpos($html, $matches[0]);
        $this->assert_position_before(strpos($html, 'data-region="colourmode-menu"'), $at, 'Under the colour modes.');
        $this->assert_position_before($at, strpos($html, '-view-look"'), 'Before the Look.');

        $value = '';
        $html = $this->render($this->context([], $this->lookmenu()));
        preg_match('~<a class="dimensions-layer-row" href="#reading-aids">.*?</a>~s', $html, $matches);
        $this->assertStringEndsWith('&lt;/i&gt;</span></a>', $matches[0], 'No value, no empty element.');
    }
}
