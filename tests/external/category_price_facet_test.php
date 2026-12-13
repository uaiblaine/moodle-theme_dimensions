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
 * Theme Dimensions - The price facet and the two price sorts, through the rows services
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_course\customfield\course_handler;
use core_external\external_api;
use local_unlistedcourses\category_discoverability;
use local_unlistedcourses\discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\category\branding;
use theme_dimensions\local\category\classifier;
use theme_dimensions\local\category\criteria;
use theme_dimensions\local\category\population;
use theme_dimensions\local\category\price;
use theme_dimensions\local\category\publicaccess;
use theme_dimensions\local\category\remembered;
use theme_dimensions\local\landingfields;
use theme_dimensions\output\category_toolbar;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');

/**
 * The "Price" facet ("Free", "Paid") and the "Lowest price" and "Highest price" sorts, asked of the services a client asks.
 *
 * Every refusal is a drop: the value is taken off the request object and the answer is the one the request without it
 * gets. Each drop has its control in the same test, the same request answered with the facet or the sort applied,
 * so no assertion passes against a page that offers nothing at all.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(population::class)]
#[CoversClass(criteria::class)]
#[CoversClass(price::class)]
#[CoversClass(category_toolbar::class)]
final class category_price_facet_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;

    /** @var string The account's rows service. */
    private const ROWS = 'theme_dimensions_get_category_rows';

    /** @var string The visitor's rows service. */
    private const PUBLIC_ROWS = 'theme_dimensions_get_public_category_rows';

    /**
     * Both page-cutting modes.
     *
     * @return array
     */
    public static function statesort_provider(): array {
        return [
            'page cut in PHP' => [true],
            'page cut in SQL' => [false],
        ];
    }

    /**
     * A site with enrol_fee and enrol_self on, its default currency set, and a category to list.
     *
     * @param bool $statesort Whether the page is cut in PHP (the state sort on) or in SQL.
     * @return int The category.
     */
    private function site(bool $statesort = true): int {
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $this->enable_enrol('self');
        set_config('currency', 'BRL', 'enrol_fee');
        set_config('cost', 0, 'enrol_fee');
        set_config(population::SETTING_STATESORT, $statesort ? '1' : '0', 'theme_dimensions');
        $categoryid = (int) self::getDataGenerator()->create_category()->id;
        // A dropped price order falls to the category's default organisation: name here, so the flat order stays in sight.
        branding::save($categoryid, (object) ['defaultsort' => criteria::SORT_NAME]);
        return $categoryid;
    }

    /**
     * A course with one enrol_fee instance.
     *
     * @param int $categoryid The category.
     * @param string $fullname The course name.
     * @param float $cost The instance's cost.
     * @param string $currency The instance's currency.
     * @param array $course Other course fields.
     * @return int The course id.
     */
    private function paid(int $categoryid, string $fullname, float $cost, string $currency = 'BRL', array $course = []): int {
        $record = self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => $fullname] + $course);
        enrol_get_plugin('fee')->add_instance($record, ['cost' => $cost, 'currency' => $currency, 'roleid' => 5]);
        return (int) $record->id;
    }

    /**
     * A course open to self enrolment, a free way in.
     *
     * @param int $categoryid The category.
     * @param string $fullname The course name.
     * @param array $course Other course fields.
     * @return int The course id.
     */
    private function free(int $categoryid, string $fullname, array $course = []): int {
        $courseid = (int) self::getDataGenerator()->create_course(
            ['category' => $categoryid, 'fullname' => $fullname] + $course
        )->id;
        $this->enable_instance($courseid, 'self', ['customint6' => 1]);
        return $courseid;
    }

    /**
     * A course nobody may enrol in: no price, no "Free".
     *
     * @param int $categoryid The category.
     * @param string $fullname The course name.
     * @return int The course id.
     */
    private function closed(int $categoryid, string $fullname): int {
        return (int) self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => $fullname])->id;
    }

    /**
     * Ask the account's service for a flat listing, as the client does.
     *
     * @param int $categoryid The category.
     * @param array $args Other arguments; the listing is flat by name unless they say otherwise.
     * @return array The answer.
     */
    private function rows(int $categoryid, array $args = []): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        self::forget();
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function(
            self::ROWS,
            ['categoryid' => $categoryid] + $args + ['group' => criteria::GROUP_NONE, 'sort' => criteria::SORT_NAME],
            false
        );
        $this->assertFalse($response['error'], 'The service refused: ' . ($response['exception']->message ?? ''));
        return $response['data'];
    }

    /**
     * The course ids of an answer, in the order the cards come.
     *
     * @param array $answer The answer.
     * @return int[]
     */
    private static function order(array $answer): array {
        return array_map(static fn(array $card): int => (int) $card['id'], $answer['cards']);
    }

    /**
     * The price group of an answer as option value => count, or null where the answer offers none.
     *
     * @param array $answer The answer.
     * @return array|null
     */
    private static function pricecounts(array $answer): ?array {
        if (!$answer['pricefacets']) {
            return null;
        }
        $counts = [];
        foreach ($answer['pricefacets'][0]['options'] as $option) {
            $counts[$option['value']] = (int) $option['count'];
        }
        return $counts;
    }

    /**
     * Where no course of the viewer's population shows a price, the facet and the sorts are not offered and a request
     * naming them is answered as the request without them; with a priced course in sight, the same request applies both.
     */
    public function test_the_facet_and_the_sorts_are_dropped_where_no_price_is_shown(): void {
        global $DB;
        $categoryid = $this->site();
        $freeid = $this->free($categoryid, 'Bravo free');
        $closedid = $this->closed($categoryid, 'Alpha closed');
        $paidid = $this->paid($categoryid, 'Charlie paid', 290, 'BRL', ['visible' => 0]);
        $this->become(self::getDataGenerator()->create_user());

        $plain = $this->rows($categoryid);
        $asked = $this->rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_LOWPRICE]);
        $this->assertSame([], $asked['pricefacets'], 'No price in sight: no facet.');
        $this->assertSame([$closedid, $freeid], self::order($asked), 'The facet and the sort are dropped, not refused.');
        $this->assertSame(self::order($plain), self::order($asked));
        $this->assertSame($plain['countline'], $asked['countline']);
        $this->assertSame([], $asked['chips'], 'A dropped facet draws no chip.');
        $this->assertSame($plain['clearurl'], $asked['clearurl'], 'Nor any address naming it.');

        // Control: the same request, with the paid course in sight.
        $DB->set_field('course', 'visible', 1, ['id' => $paidid]);
        $asked = $this->rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_LOWPRICE]);
        $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 1], self::pricecounts($asked));
        $this->assertSame([$paidid], self::order($asked), 'Control: the facet keeps the paid course alone.');
        $this->assertSame([criteria::PARAM_PRICE], array_column($asked['chips'], 'param'), 'Its chip is drawn.');
        $this->assertSame(get_string('category_pricefacet_paid', 'theme_dimensions'), $asked['chips'][0]['label']);
        $this->assertSame([$freeid, $paidid, $closedid], self::order($this->rows($categoryid, [
            'sort' => criteria::SORT_LOWPRICE,
        ])), 'Control: the lowest price first, free first and no price last.');
    }

    /**
     * A site where neither enrol_fee nor enrol_paypal is enabled offers neither, whatever its instances say.
     */
    public function test_nothing_is_offered_while_no_plugin_sells(): void {
        $categoryid = $this->site();
        $paidid = $this->paid($categoryid, 'Paid', 290);
        $freeid = $this->free($categoryid, 'Free');
        $this->become(self::getDataGenerator()->create_user());
        $this->assertNotNull(self::pricecounts($this->rows($categoryid)), 'Control: enrol_fee on, the facet is offered.');

        set_config('enrol_plugins_enabled', 'manual,self');
        \core_plugin_manager::reset_caches();
        $this->assertFalse(price::enabled());
        $asked = $this->rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_HIGHPRICE]);
        $this->assertSame([], $asked['pricefacets']);
        $this->assertEqualsCanonicalizing([$paidid, $freeid], self::order($asked));
    }

    /**
     * A value outside the facet's vocabulary is dropped, never refused; a known one narrows.
     */
    public function test_an_unknown_price_value_is_dropped(): void {
        $categoryid = $this->site();
        $paidid = $this->paid($categoryid, 'Paid', 290);
        $freeid = $this->free($categoryid, 'Free');
        $this->become(self::getDataGenerator()->create_user());

        $answer = $this->rows($categoryid, ['price' => 'gold']);
        $this->assertSame([$freeid, $paidid], self::order($answer));
        $this->assertSame([], $answer['chips']);
        $this->assertTrue($answer['pricefacets'][0]['anychecked'], 'No option is picked.');

        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_FREE]);
        $this->assertSame([$freeid], self::order($answer), 'Control: a known value narrows.');
        $this->assertFalse($answer['pricefacets'][0]['anychecked']);
    }

    /**
     * The page cut in SQL classifies nothing and has no state sort, so it offers neither the facet nor the sorts and
     * drops both; the page cut in PHP applies both to the same request.
     *
     * @param bool $statesort Whether the page is cut in PHP or in SQL.
     */
    #[DataProvider('statesort_provider')]
    public function test_each_mode_offers_the_facet_exactly_where_it_classifies(bool $statesort): void {
        $categoryid = $this->site($statesort);
        $paidid = $this->paid($categoryid, 'Bravo paid', 290);
        $freeid = $this->free($categoryid, 'Alpha free');
        $closedid = $this->closed($categoryid, 'Charlie closed');
        $this->become(self::getDataGenerator()->create_user());

        $asked = $this->rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_HIGHPRICE]);
        if ($statesort) {
            $this->assertSame([$paidid], self::order($asked), 'The page cut in PHP applies the facet.');
            $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 1], self::pricecounts($asked));
            $this->assertSame(
                [$paidid, $freeid, $closedid],
                self::order($this->rows($categoryid, ['sort' => criteria::SORT_HIGHPRICE])),
                'And the sort: the highest price first, then free, then no price.'
            );
        } else {
            $this->assertSame([], $asked['pricefacets'], 'The page cut in SQL offers no facet.');
            $this->assertSame([$freeid, $paidid, $closedid], self::order($asked), 'Both dropped: the name order, unfiltered.');
            $this->assertSame([], $asked['chips']);
        }
    }

    /**
     * The grouped organisation offers neither: its panels are each an area's own population, whose "Free" is its own.
     */
    public function test_the_grouped_organisation_drops_the_facet(): void {
        $categoryid = $this->site();
        $paidid = $this->paid($categoryid, 'Paid', 290);
        $freeid = $this->free($categoryid, 'Free');
        $this->become(self::getDataGenerator()->create_user());

        $grouped = $this->rows($categoryid, ['group' => criteria::GROUP_CATEGORY, 'sort' => '', 'price' => criteria::PRICE_PAID]);
        $this->assertSame([], $grouped['pricefacets']);
        $this->assertEqualsCanonicalizing([$paidid, $freeid], self::order($grouped), 'The facet is dropped.');

        $flat = $this->rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([$paidid], self::order($flat), 'Control: the flat organisation applies it.');

        // The request object itself drops it under the grouping, before anything reads it (the toolbar, the links).
        $request = new criteria($categoryid, ['sort' => criteria::SORT_CATEGORY, 'price' => criteria::PRICE_PAID]);
        $this->assertSame(['', false], [$request->price, $request->has_filters()]);
        $control = new criteria($categoryid, ['sort' => criteria::SORT_NAME, 'price' => criteria::PRICE_PAID]);
        $this->assertSame([criteria::PRICE_PAID, true], [$control->price, $control->has_filters()]);
    }

    /**
     * A course the viewer cannot see is never counted under "Paid" or "Free", nor kept by either.
     */
    public function test_a_hidden_course_never_counts(): void {
        global $DB;
        $categoryid = $this->site();
        $paidid = $this->paid($categoryid, 'Paid', 290);
        $hiddenpaidid = $this->paid($categoryid, 'Hidden paid', 90, 'BRL', ['visible' => 0]);
        $freeid = $this->free($categoryid, 'Free');
        $hiddenfreeid = $this->free($categoryid, 'Hidden free', ['visible' => 0]);
        $this->become(self::getDataGenerator()->create_user());

        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 1], self::pricecounts($answer));
        $this->assertSame([$paidid], self::order($answer));
        $this->assertSame([$freeid], self::order($this->rows($categoryid, ['price' => criteria::PRICE_FREE])));

        // Control: shown, both count and both are kept.
        $DB->set_field('course', 'visible', 1, ['id' => $hiddenpaidid]);
        $DB->set_field('course', 'visible', 1, ['id' => $hiddenfreeid]);
        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([criteria::PRICE_FREE => 2, criteria::PRICE_PAID => 2], self::pricecounts($answer));
        $this->assertEqualsCanonicalizing([$paidid, $hiddenpaidid], self::order($answer));
    }

    /**
     * "Paid" holds what a card states a price on and "Free" what it says "Free" on: a viewer who may walk in, a viewer
     * already enrolled and an event already held are in neither, each beside a control that is.
     */
    public function test_each_option_holds_what_its_card_says(): void {
        global $DB;
        $categoryid = $this->site();
        $paidid = $this->paid($categoryid, 'Paid', 290);
        $insideid = $this->paid($categoryid, 'Inside', 190);
        $enrolledid = $this->paid($categoryid, 'Enrolled', 90);
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        $past = ['startdate' => time() - 3 * DAYSECS, 'enddate' => time() - DAYSECS];
        $eventid = $this->paid($categoryid, 'Event', 50, 'BRL', $past);
        course_handler::create()->instance_form_save((object) [
            'id' => $eventid,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_EVENT,
        ]);
        $freeid = $this->free($categoryid, 'Free');
        $viewer = $this->user_with('moodle/course:view', \core\context\course::instance($insideid));
        self::getDataGenerator()->enrol_user($viewer->id, $enrolledid, 'student', 'fee');
        $this->become($viewer);
        $this->assertTrue(is_viewing(\core\context\course::instance($insideid)), 'The precondition: they may walk in.');

        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([$paidid], self::order($answer), 'Not the course they walk into, nor theirs, nor a held event.');
        $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 1], self::pricecounts($answer));
        $this->assertSame([$freeid], self::order($this->rows($categoryid, ['price' => criteria::PRICE_FREE])));
        $cards = array_column($this->rows($categoryid)['cards'], null, 'id');
        $this->assertTrue($cards[$paidid]['hasprice']);
        foreach ([$insideid, $enrolledid, $eventid] as $courseid) {
            $this->assertFalse($cards[$courseid]['hasprice'], 'Its card states no price either.');
        }

        // Control: the event ahead, and another viewer, who walks into nothing and holds no row.
        $DB->set_field('course', 'enddate', time() + DAYSECS, ['id' => $eventid]);
        $this->become(self::getDataGenerator()->create_user());
        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertEqualsCanonicalizing([$paidid, $insideid, $enrolledid, $eventid], self::order($answer));
        $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 4], self::pricecounts($answer));
        $this->assertTrue(array_column($answer['cards'], null, 'id')[$eventid]['hasprice'], 'The event ahead states its price.');
    }

    /**
     * Each option is counted with every other criterion applied but its own group: "Free" keeps its number under "Paid".
     */
    public function test_the_counts_follow_the_other_criteria(): void {
        $categoryid = $this->site();
        $alphaid = $this->paid($categoryid, 'Alpha paid', 290);
        $this->paid($categoryid, 'Beta paid', 190);
        $this->free($categoryid, 'Alpha free');
        $viewer = self::getDataGenerator()->create_user();
        $this->become($viewer);

        $this->assertSame(
            [criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 2],
            self::pricecounts($this->rows($categoryid, ['price' => criteria::PRICE_PAID]))
        );
        $this->assertSame(
            [criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 1],
            self::pricecounts($this->rows($categoryid, ['query' => 'Alpha'])),
            'A search narrows the counts.'
        );
        $answer = $this->rows($categoryid, ['query' => 'Beta', 'price' => criteria::PRICE_FREE]);
        $this->assertSame([], $answer['cards']);
        $this->assertSame(
            [criteria::PRICE_FREE => 0, criteria::PRICE_PAID => 1],
            self::pricecounts($answer),
            'The picked option stays, at zero, as a field\'s does.'
        );
        $this->assertSame(
            [criteria::PARAM_SEARCH, criteria::PARAM_PRICE],
            array_column($answer['chips'], 'param'),
            'And keeps its chip.'
        );
        $this->assertSame(
            [criteria::PRICE_PAID => 1],
            self::pricecounts($this->rows($categoryid, ['query' => 'Beta'])),
            'An option nobody holds is not offered while it is not picked.'
        );

        // The state chip and the favourites narrow the counts as they narrow the cards: a guest course says "Free"
        // under the chip "free", the self-enrolment course and the paid ones are "open".
        $guestid = (int) self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => 'Gamma guest'])->id;
        $this->enable_instance($guestid, 'guest', ['password' => '']);
        $this->assertSame(
            [criteria::PRICE_FREE => 2, criteria::PRICE_PAID => 2],
            self::pricecounts($this->rows($categoryid)),
            'Control: both free courses and both paid ones, unnarrowed.'
        );
        $this->assertSame(
            [criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 2],
            self::pricecounts($this->rows($categoryid, ['chip' => classifier::STATE_OPEN])),
            'The chip "open" leaves the guest course out of "Free".'
        );
        $this->assertSame(
            [criteria::PRICE_FREE => 1],
            self::pricecounts($this->rows($categoryid, ['chip' => classifier::STATE_FREE])),
            'The chip "free" leaves both paid courses out.'
        );
        $favourites = \core_favourites\service_factory::get_service_for_user_context(\core\context\user::instance($viewer->id));
        $favourites->create_favourite(
            'core_course',
            'courses',
            $alphaid,
            \core\context\course::instance($alphaid)
        );
        $this->assertSame(
            [criteria::PRICE_PAID => 1],
            self::pricecounts($this->rows($categoryid, ['fav' => 1])),
            'The favourites leave the one starred paid course.'
        );
    }

    /**
     * The two sorts order by the amount a card states, within one currency, currencies by code; ties by name.
     */
    public function test_the_sorts_order_by_the_stated_amount_within_a_currency(): void {
        $categoryid = $this->site();
        $closedid = $this->closed($categoryid, 'Alpha closed');
        $freeid = $this->free($categoryid, 'Zulu free');
        $dearid = $this->paid($categoryid, 'Delta', 290);
        $cheapid = $this->paid($categoryid, 'Echo', 100);
        $tieid = $this->paid($categoryid, 'Bravo', 100);
        $dollarid = $this->paid($categoryid, 'Charlie', 50, 'USD');
        $this->become(self::getDataGenerator()->create_user());

        $this->assertSame(
            [$freeid, $tieid, $cheapid, $dearid, $dollarid, $closedid],
            self::order($this->rows($categoryid, ['sort' => criteria::SORT_LOWPRICE]))
        );
        $this->assertSame(
            [$dearid, $tieid, $cheapid, $dollarid, $freeid, $closedid],
            self::order($this->rows($categoryid, ['sort' => criteria::SORT_HIGHPRICE]))
        );
        $this->assertSame(
            [$closedid, $tieid, $dollarid, $dearid, $cheapid, $freeid],
            self::order($this->rows($categoryid, ['sort' => criteria::SORT_NAME])),
            'Control: the name order is another order.'
        );
    }

    /**
     * The root of the course index, which offers a search alone, drops the price facet and a price order it is sent.
     */
    public function test_the_root_drops_the_facet_and_the_sort(): void {
        $categoryid = $this->site();
        $this->paid($categoryid, 'Alpha paid', 290);
        $this->free($categoryid, 'Alpha free');
        $this->become(self::getDataGenerator()->create_user());

        $root = new criteria(0, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_LOWPRICE]);
        population::resolve($root);
        $this->assertSame(['', ''], [$root->price, $root->sort], 'The root has no default organisation of its own.');
        $this->assertFalse($root->has_filters(), 'So the root names no filter in its links.');

        // Control: the category below offers both, and keeps them on the same request.
        $category = new criteria($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_LOWPRICE]);
        population::resolve($category);
        $this->assertSame([criteria::PRICE_PAID, criteria::SORT_LOWPRICE], [$category->price, $category->sort]);
    }

    /**
     * Ask the visitor's service, logged out, as the visitor's client does.
     *
     * @param int $categoryid The category.
     * @param array $args Other arguments; the listing is flat by name unless they say otherwise.
     * @return array The answer.
     */
    private function visitor_rows(int $categoryid, array $args = []): array {
        global $PAGE;
        $this->become(null);
        $PAGE = new \moodle_page();
        $response = external_api::call_external_function(
            self::PUBLIC_ROWS,
            ['categoryid' => $categoryid] + $args + ['group' => criteria::GROUP_NONE, 'sort' => criteria::SORT_NAME],
            true
        );
        $this->assertFalse($response['error'], 'The service refused: ' . ($response['exception']->message ?? ''));
        return $response['data'];
    }

    /**
     * A public category holding two public paid courses, a public one open to guests (a visitor's "Free"), a public one
     * open to self enrolment (free to an account, nothing a visitor may take) and a paid course that is not public.
     *
     * @param bool $statesort Whether the page is cut in PHP or in SQL.
     * @return array [categoryid, dearid, cheapid, guestid, selfid, secretid].
     */
    private function public_site(bool $statesort = true): array {
        $categoryid = $this->site($statesort);
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;
        set_config(publicaccess::SETTING_ROOT, '1', 'theme_dimensions');
        set_config(publicaccess::SETTING_CLIENT, '1', 'theme_dimensions');
        category_discoverability::set_state($categoryid, category_discoverability::STATE_PUBLIC, $adminid);
        $dearid = $this->paid($categoryid, 'Alpha dear', 290);
        $cheapid = $this->paid($categoryid, 'Bravo cheap', 100);
        $this->enable_enrol('guest');
        $guestid = (int) self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => 'Charlie guest'])->id;
        $this->enable_instance($guestid, 'guest', ['password' => '']);
        $selfid = $this->free($categoryid, 'Delta self');
        $secretid = $this->paid($categoryid, 'Echo secret', 50);
        foreach ([$dearid, $cheapid, $guestid, $selfid] as $courseid) {
            discoverability::set_state($courseid, discoverability::STATE_PUBLIC, $adminid);
        }
        return [$categoryid, $dearid, $cheapid, $guestid, $selfid, $secretid];
    }

    /**
     * A visitor's flat page cut in PHP offers the facet and the sorts over the public population, as an account's does;
     * the page cut in SQL, which prices its page's rows alone, drops both.
     *
     * @param bool $statesort Whether the page is cut in PHP or in SQL.
     */
    #[DataProvider('statesort_provider')]
    public function test_the_visitor_service_offers_the_facet_where_the_page_is_cut_in_php(bool $statesort): void {
        [$categoryid, $dearid, $cheapid, $guestid, $selfid] = $this->public_site($statesort);

        $answer = $this->visitor_rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_LOWPRICE]);
        if ($statesort) {
            $this->assertSame([$cheapid, $dearid], self::order($answer), 'The facet and the lowest price first.');
            $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 2], self::pricecounts($answer));
            $this->assertSame(
                [$dearid, $cheapid, $guestid, $selfid],
                self::order($this->visitor_rows($categoryid, ['sort' => criteria::SORT_HIGHPRICE])),
                'And the sort alone: the highest price first, then free, then no price.'
            );
            $free = $this->visitor_rows($categoryid, ['price' => criteria::PRICE_FREE]);
            $this->assertSame([$guestid], self::order($free), 'Free to a visitor: guest access, not self enrolment.');
        } else {
            $this->assertSame([], $answer['pricefacets'], 'The page cut in SQL offers no facet.');
            $this->assertSame([$dearid, $cheapid, $guestid, $selfid], self::order($answer), 'Both dropped: the name order.');
        }
    }

    /**
     * A course a visitor cannot list is never counted under "Paid" nor kept by it, and the grouped page offers nothing.
     */
    public function test_a_visitor_counts_only_the_public_population(): void {
        [$categoryid, $dearid, $cheapid, , , $secretid] = $this->public_site();

        $answer = $this->visitor_rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 2], self::pricecounts($answer));
        $this->assertSame([$dearid, $cheapid], self::order($answer), 'Not the course that is not public.');

        $grouped = $this->visitor_rows($categoryid, ['group' => criteria::GROUP_CATEGORY, 'sort' => '', 'price' => 'paid']);
        $this->assertSame([], $grouped['pricefacets'], 'The grouped organisation offers no facet to a visitor either.');

        // Control: made public, it counts and is kept, the cheapest first.
        $this->setAdminUser();
        discoverability::set_state($secretid, discoverability::STATE_PUBLIC, (int) get_admin()->id);
        $answer = $this->visitor_rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_LOWPRICE]);
        $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 3], self::pricecounts($answer));
        $this->assertSame([$secretid, $cheapid, $dearid], self::order($answer));
    }

    /**
     * A visitor's option is what the visitor's card states, which an account's may not: a course an account may walk
     * into states no price to it, while the visitor's card, which never lets anybody in, states it and is in "Paid".
     */
    public function test_a_visitors_option_is_what_the_visitors_card_states(): void {
        [$categoryid, $dearid, $cheapid, , , $secretid] = $this->public_site();
        $viewer = $this->user_with('moodle/course:view', \core\context\course::instance($dearid));
        $this->become($viewer);
        $this->assertTrue(is_viewing(\core\context\course::instance($dearid)), 'The precondition: the account walks in.');
        $account = $this->rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([$cheapid, $secretid], self::order($account), 'Not the price of the course it walks into.');

        $answer = $this->visitor_rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([$dearid, $cheapid], self::order($answer));
        foreach ($answer['cards'] as $card) {
            $this->assertTrue($card['hasprice'], 'Each card in "Paid" states its price to the visitor.');
        }

        /* An open site whose visitors' role may view the course (forced login denies user 0 every capability): the
           visitor's card still never lets them in, nor does its option. */
        global $CFG;
        set_config('forcelogin', 0);
        $context = \core\context\course::instance($dearid);
        assign_capability('moodle/course:view', CAP_ALLOW, (int) $CFG->notloggedinroleid, $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->become(null);
        $this->assertTrue(is_viewing($context), 'The precondition: the visitor would walk in by capability.');
        $answer = $this->visitor_rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([$dearid, $cheapid], self::order($answer));
        $this->assertTrue(array_column($answer['cards'], null, 'id')[$dearid]['hasprice'], 'Its card states the price.');
    }

    /**
     * A price sort is an order the reader leaves a category in, remembered like the others.
     */
    public function test_a_price_sort_is_remembered(): void {
        $categoryid = $this->site();
        $this->become(self::getDataGenerator()->create_user());
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function('theme_dimensions_remember_category_state', [
            'categoryid' => $categoryid,
            'group' => criteria::GROUP_NONE,
            'sort' => criteria::SORT_LOWPRICE,
        ], false);
        $this->assertFalse($response['error'], 'The service refused: ' . ($response['exception']->message ?? ''));
        $this->assertSame(criteria::SORT_LOWPRICE, remembered::for_category($categoryid)[remembered::KEY_SORT] ?? null);
    }

    /**
     * Without JavaScript the toolbar offers the facet as radios of the Filters panel and the sorts as items of "Sort by",
     * and only where the population shows a price. Elsewhere on a flat page the client is handed the group as a hidden
     * shell with no radio and the two sorts on an inert shelf (category_toolbar_price_shell_test), nothing a form posts.
     */
    public function test_the_toolbar_offers_the_radios_and_the_items_only_beside_a_shown_price(): void {
        global $DB;
        $categoryid = $this->site();
        $paidid = $this->paid($categoryid, 'Paid', 290, 'BRL', ['visible' => 0]);
        $this->free($categoryid, 'Free');
        $this->become(self::getDataGenerator()->create_user());
        $draw = function () use ($categoryid): array {
            global $PAGE;
            $PAGE = new \moodle_page();
            self::forget();
            $criteria = new criteria($categoryid, ['sort' => criteria::SORT_NAME, 'price' => criteria::PRICE_PAID]);
            $result = population::resolve($criteria);
            $toolbar = new category_toolbar($categoryid, $criteria, $result, category_toolbar::VIEW_CARDS);
            $context = $toolbar->export_for_template($PAGE->get_renderer('core'));
            $html = $PAGE->get_renderer('core')->render_from_template('theme_dimensions/category_toolbar', $context);
            $sorts = array_column($context->organise['sections'][1]['items'], 'value');
            return [$sorts, $html, $criteria];
        };

        [$sorts, $html, $criteria] = $draw();
        $this->assertSame(criteria::ORDERS, $sorts);
        $this->assertDoesNotMatchRegularExpression('~<input[^>]+name="' . criteria::PARAM_PRICE . '"~', $html, 'No price radio.');
        $this->assertMatchesRegularExpression(
            '~<fieldset[^>]+data-name="' . criteria::PARAM_PRICE . '" hidden>~',
            $html,
            'The hidden shell alone.'
        );
        $this->assertMatchesRegularExpression(
            '~<template data-region="dim-price-orders">\s*<button[^>]+name="sort" value="lowprice"~',
            $html,
            'The sorts wait on the shelf, out of the menu.'
        );
        $this->assertSame('', $criteria->price, 'Dropped on the request object.');

        $DB->set_field('course', 'visible', 1, ['id' => $paidid]);
        [$sorts, $html, $criteria] = $draw();
        $this->assertSame(array_merge(criteria::ORDERS, criteria::PRICE_ORDERS), $sorts, 'Control: the two sorts are items.');
        $this->assertStringNotContainsString('dim-price-orders', $html, 'Control: no shelf beside the items.');
        $this->assertDoesNotMatchRegularExpression('~data-name="' . criteria::PARAM_PRICE . '" hidden~', $html, 'Control: shown.');
        $this->assertMatchesRegularExpression(
            '~<input[^>]+type="radio" name="price" id="[^"]+" value="paid" checked>~',
            $html,
            'Control: the facet is a radio group of the panel.'
        );
        $this->assertSame(criteria::PRICE_PAID, $criteria->price);
    }

    /**
     * A narrowed request whose price order is dropped on a category whose default is the grouped page falls to the name
     * order: its search or tree branch narrowed the whole subtree as the flat request it was, and the grouped page would
     * keep the root's own courses alone, emptying the listing. Unnarrowed, it falls to the grouped default.
     */
    public function test_a_dropped_price_order_stays_flat_where_the_default_is_grouped(): void {
        $categoryid = $this->site();
        branding::save($categoryid, (object) ['defaultsort' => '']);
        $this->assertSame('', criteria::default_sort($categoryid), 'The precondition: the grouped page is the default.');
        $childid = (int) self::getDataGenerator()->create_category(['parent' => $categoryid])->id;
        $this->paid($categoryid, 'Charlie paid', 290);
        $deltaid = $this->free($childid, 'Delta free');
        $this->become(self::getDataGenerator()->create_user());
        $defaults = ['defaultsort' => criteria::default_sort($categoryid)];

        foreach (['search' => ['search' => 'Delta'], 'branch' => ['cat' => $childid]] as $case => $narrowing) {
            $control = population::resolve(new criteria($categoryid, ['sort' => criteria::SORT_NAME] + $narrowing + $defaults));
            $this->assertSame([$deltaid], array_keys($control->rows), "Control ($case): the name order finds the course.");

            $asked = new criteria($categoryid, ['sort' => criteria::SORT_LOWPRICE] + $narrowing + $defaults);
            $result = population::resolve($asked);
            $this->assertSame(criteria::SORT_NAME, $asked->sort, "$case: no price in sight, a flat order.");
            $this->assertFalse($asked->is_grouped());
            $this->assertSame([$deltaid], array_keys($result->rows), "$case: the subcategory's course stays listed.");
        }
        $plain = new criteria($categoryid, ['sort' => criteria::SORT_LOWPRICE] + $defaults);
        population::resolve($plain);
        $this->assertSame(criteria::SORT_LOWPRICE, $plain->sort, 'Control: unnarrowed, the paid course is in sight.');
    }

    /**
     * A flat listing's rows request whose price order is dropped stays flat on a category whose default is the grouped
     * page, though nothing narrows it: the page that asked draws no poster, and the grouped answer keeps the root's own
     * courses alone. A request any criterion narrows (here the favourites) stays flat too, whether or not it names the
     * grouping.
     */
    public function test_a_dropped_price_order_keeps_a_flat_request_flat(): void {
        global $DB;
        $categoryid = $this->site();
        branding::save($categoryid, (object) ['defaultsort' => '']);
        $this->assertSame('', criteria::default_sort($categoryid), 'The precondition: the grouped page is the default.');
        $childid = (int) self::getDataGenerator()->create_category(['parent' => $categoryid])->id;
        $paidid = $this->paid($categoryid, 'Charlie paid', 290, 'BRL', ['visible' => 0]);
        $deltaid = $this->free($childid, 'Delta free');
        $user = self::getDataGenerator()->create_user();
        $this->become($user);
        $flat = ['group' => criteria::GROUP_NONE, 'sort' => criteria::SORT_LOWPRICE];

        // No price in sight: the order falls to the name order and the subcategory's course stays listed.
        $answer = $this->rows($categoryid, $flat);
        $this->assertSame([], $answer['pricefacets'], 'The precondition: the server dropped the price.');
        $this->assertSame([$deltaid], self::order($answer));
        $asked = new criteria($categoryid, $flat + ['defaultsort' => criteria::default_sort($categoryid)]);
        population::resolve($asked);
        $this->assertSame(criteria::SORT_NAME, $asked->sort);
        $this->assertFalse($asked->is_grouped());

        // Narrowed by the favourites alone, an address that names no grouping stays flat as well.
        $context = \core\context\course::instance($deltaid);
        \core_favourites\service_factory::get_service_for_user_context(\core\context\user::instance($user->id))
            ->create_favourite('core_course', 'courses', $deltaid, $context);
        self::forget();
        $starred = new criteria($categoryid, [
            'sort' => criteria::SORT_LOWPRICE,
            'favourites' => true,
            'defaultsort' => criteria::default_sort($categoryid),
        ]);
        $this->assertTrue($starred->favourites, 'The precondition: the favourites narrow the request.');
        $result = population::resolve($starred);
        $this->assertSame(criteria::SORT_NAME, $starred->sort);
        $this->assertSame([$deltaid], array_keys($result->rows));

        // The control: with the paid course in sight the same request keeps its order and lists both courses.
        $DB->set_field('course', 'visible', 1, ['id' => $paidid]);
        $kept = $this->rows($categoryid, $flat);
        $this->assertNotSame([], $kept['pricefacets']);
        $this->assertEqualsCanonicalizing([$paidid, $deltaid], self::order($kept));
    }

    /**
     * A price order the page does not offer falls to the category's default organisation when that is a flat order, as
     * any other order does, and not to the name order; a category cannot be given a price order as its default.
     */
    public function test_a_dropped_price_order_falls_to_the_categorys_default_organisation(): void {
        global $DB;
        $categoryid = $this->site();
        branding::save($categoryid, (object) ['defaultsort' => criteria::SORT_RECENT]);
        $this->assertSame(criteria::SORT_RECENT, branding::for_category($categoryid)['defaultsort'], 'The precondition.');
        $this->free($categoryid, 'Bravo free');
        $paidid = $this->paid($categoryid, 'Charlie paid', 290, 'BRL', ['visible' => 0]);
        $this->become(self::getDataGenerator()->create_user());
        $options = ['sort' => criteria::SORT_LOWPRICE, 'defaultsort' => criteria::default_sort($categoryid)];

        $asked = new criteria($categoryid, $options);
        population::resolve($asked);
        $this->assertSame(criteria::SORT_RECENT, $asked->sort, 'No price in sight: the default order, not the name order.');

        // Control: with the paid course in sight the same request keeps its order.
        $DB->set_field('course', 'visible', 1, ['id' => $paidid]);
        self::forget();
        $kept = new criteria($categoryid, $options);
        population::resolve($kept);
        $this->assertSame(criteria::SORT_LOWPRICE, $kept->sort);

        // A category cannot be given a price order as its default, so the fall never lands on one.
        try {
            branding::save($categoryid, (object) ['defaultsort' => criteria::SORT_LOWPRICE]);
            $this->fail('A price order was stored as a category default.');
        } catch (\core\exception\invalid_parameter_exception $e) {
            $this->assertSame(criteria::SORT_RECENT, branding::for_category($categoryid)['defaultsort']);
        }
        $this->assertNotContains(criteria::SORT_LOWPRICE, criteria::SORTS);
        $this->assertNotContains(criteria::SORT_HIGHPRICE, criteria::SORTS);
    }

    /**
     * A price order the reader remembered, read where the page offers none, is the category's default organisation.
     */
    public function test_a_remembered_price_order_falls_to_the_default_where_no_price_is_offered(): void {
        $categoryid = $this->site();
        branding::save($categoryid, (object) ['defaultsort' => criteria::SORT_RECENT]);
        $this->free($categoryid, 'Free');
        $this->become(self::getDataGenerator()->create_user());
        remembered::record($categoryid, [remembered::KEY_SORT => criteria::SORT_LOWPRICE]);
        $this->assertSame(criteria::SORT_LOWPRICE, remembered::for_category($categoryid)[remembered::KEY_SORT], 'Precondition.');

        $options = criteria::with_remembered(
            ['defaultsort' => criteria::default_sort($categoryid)],
            remembered::for_category($categoryid)
        );
        $criteria = new criteria($categoryid, $options);
        $this->assertSame(criteria::SORT_LOWPRICE, $criteria->sort, 'Read as remembered.');
        population::resolve($criteria);
        $this->assertSame(criteria::SORT_RECENT, $criteria->sort);
    }

    /**
     * An event already held hides its price, so a population whose only paid course is one offers neither the facet nor
     * the sorts and a request naming them is answered without; the same event still ahead offers both.
     */
    public function test_a_held_event_alone_offers_no_price_facet_or_order(): void {
        global $DB;
        $categoryid = $this->site();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        $past = ['startdate' => time() - 3 * DAYSECS, 'enddate' => time() - DAYSECS];
        $eventid = $this->paid($categoryid, 'Event', 50, 'BRL', $past);
        course_handler::create()->instance_form_save((object) [
            'id' => $eventid,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_EVENT,
        ]);
        $freeid = $this->free($categoryid, 'Alpha free');
        $this->become(self::getDataGenerator()->create_user());

        $plain = $this->rows($categoryid);
        $asked = $this->rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_HIGHPRICE]);
        $this->assertSame([], $asked['pricefacets'], 'No card states a price: no facet.');
        $this->assertSame(self::order($plain), self::order($asked), 'Both dropped, the course list is the plain one.');
        $this->assertSame([$freeid, $eventid], self::order($asked));
        $criteria = new criteria($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_HIGHPRICE]);
        $result = population::resolve($criteria);
        $this->assertNull($result->prices, 'The toolbar reads the same decision.');
        $this->assertSame(['', ''], [$criteria->price, $criteria->sort]);
        $this->assertTrue(
            array_column($asked['cards'], null, 'id')[$freeid]['price']['isfree'] ?? false,
            'The held event still counts for "Free" (P1): the free card says so.'
        );

        // Control: the same event, still ahead.
        $DB->set_field('course', 'enddate', time() + DAYSECS, ['id' => $eventid]);
        $asked = $this->rows($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_HIGHPRICE]);
        $this->assertSame([criteria::PRICE_FREE => 1, criteria::PRICE_PAID => 1], self::pricecounts($asked));
        $this->assertSame([$eventid], self::order($asked));
        $kept = new criteria($categoryid, ['price' => criteria::PRICE_PAID, 'sort' => criteria::SORT_HIGHPRICE]);
        $this->assertNotNull(population::resolve($kept)->prices);
        $this->assertSame([criteria::PRICE_PAID, criteria::SORT_HIGHPRICE], [$kept->price, $kept->sort]);
    }
}
