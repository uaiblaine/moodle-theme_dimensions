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
 * Theme Dimensions - A subscription's period on the cards and the "Subscription" option, through the rows services
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_external\external_api;
use local_unlistedcourses\category_discoverability;
use local_unlistedcourses\discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\category\branding;
use theme_dimensions\local\category\criteria;
use theme_dimensions\local\category\population;
use theme_dimensions\local\category\price;
use theme_dimensions\local\category\publicaccess;
use theme_dimensions\local\payment\accountterms;
use theme_dimensions\local\payment\stripefixture;
use theme_dimensions\output\category_toolbar;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');
require_once(__DIR__ . '/../local/payment/stripefixture.php');

/**
 * The period after a card's amount where its account offers nothing but a Stripe subscription, and the facet's
 * "Subscription" option, which follows the cards and is dropped where it is not offered.
 *
 * Every account is written through core's payment helper and settled into the past, so the terms come from the cache
 * as on a real page. The tests skip where paygw_stripe is not installed (GitHub's CI).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(price::class)]
#[CoversClass(population::class)]
#[CoversClass(criteria::class)]
#[CoversClass(category_toolbar::class)]
#[CoversClass(accountterms::class)]
final class category_subscription_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;

    /** @var string The account's rows service. */
    private const ROWS = 'theme_dimensions_get_category_rows';

    /** @var string The visitor's rows service. */
    private const PUBLIC_ROWS = 'theme_dimensions_get_public_category_rows';

    /**
     * A site with enrol_fee on, PayPal and Stripe enabled, and a category to list by name.
     *
     * @return int The category.
     */
    private function site(): int {
        if (!\core_component::get_component_directory('paygw_stripe')) {
            $this->markTestSkipped('paygw_stripe is not installed.');
        }
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $this->enable_enrol('self');
        set_config('currency', 'BRL', 'enrol_fee');
        set_config('cost', 0, 'enrol_fee');
        \core\plugininfo\paygw::enable_plugin('paypal', 1);
        \core\plugininfo\paygw::enable_plugin('stripe', 1);
        $categoryid = (int) self::getDataGenerator()->create_category()->id;
        branding::save($categoryid, (object) ['defaultsort' => criteria::SORT_NAME]);
        return $categoryid;
    }

    /**
     * A payment account, settled so its entry is stored.
     *
     * @param array $gateways gateway => ['enabled' => int, 'config' => string|null].
     * @return int The account id.
     */
    private static function account(array $gateways): int {
        $accountid = stripefixture::account($gateways);
        stripefixture::settle($accountid);
        return $accountid;
    }

    /**
     * A course sold through one enrol_fee instance on an account.
     *
     * @param int $categoryid The category.
     * @param string $fullname The course name.
     * @param int $accountid The payment account.
     * @param float $cost The cost.
     * @return int The course id.
     */
    private function sold(int $categoryid, string $fullname, int $accountid, float $cost = 49): int {
        $record = self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => $fullname]);
        enrol_get_plugin('fee')->add_instance($record, ['cost' => $cost, 'currency' => 'BRL', 'roleid' => 5,
            'customint1' => $accountid]);
        return (int) $record->id;
    }

    /**
     * Ask the account's service for a flat listing, as the client does.
     *
     * @param int $categoryid The category.
     * @param array $args Other arguments.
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
     * The cards of an answer by course id.
     *
     * @param array $answer The answer.
     * @return array
     */
    private static function cards(array $answer): array {
        return array_column($answer['cards'], null, 'id');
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
     * "per month" follows the amount only where the account offers Stripe's subscription alone: beside PayPal, which lets
     * a buyer pay once, the card states the plain amount.
     */
    public function test_the_period_is_absent_when_the_account_also_offers_paypal(): void {
        $categoryid = $this->site();
        $config = stripefixture::config();
        $aloneid = $this->sold($categoryid, 'Alpha', self::account(['stripe' => ['config' => $config]]));
        $mixedid = $this->sold($categoryid, 'Bravo', self::account(['stripe' => ['config' => $config], 'paypal' => []]));
        $onetime = stripefixture::config(['type' => 'onetime']);
        $onetimeid = $this->sold($categoryid, 'Charlie', self::account(['stripe' => ['config' => $onetime]]));
        $fortnightly = stripefixture::config(['subscriptioninterval' => 'fortnightly']);
        $unknownid = $this->sold($categoryid, 'Delta', self::account(['stripe' => ['config' => $fortnightly]]));
        $disabled = ['stripe' => ['enabled' => 0, 'config' => $config]];
        $disabledid = $this->sold($categoryid, 'Echo', self::account($disabled));
        $this->become(self::getDataGenerator()->create_user());

        $answer = $this->rows($categoryid);
        $cards = self::cards($answer);
        $amount = \core_payment\helper::get_cost_as_string(49.0, 'BRL');
        $this->assertSame(
            [criteria::PRICE_PAID => 5, criteria::PRICE_SUBSCRIPTION => 2],
            self::pricecounts($answer),
            'The option counts the courses whose card says a period, an unknown interval (monthly, as paygw charges it) too.'
        );
        // Control: Stripe alone states the period after the amount.
        $this->assertSame(
            ['amount' => $amount, 'hasperiod' => true, 'period' => 'per month'],
            array_intersect_key($cards[$aloneid]['price'], array_flip(['amount', 'hasperiod', 'period']))
        );
        $plain = [
            'beside PayPal' => $mixedid,
            'one-time' => $onetimeid,
            'a disabled Stripe gateway' => $disabledid,
        ];
        foreach ($plain as $why => $courseid) {
            $this->assertSame($amount, $cards[$courseid]['price']['amount'], "{$why}: the amount stands.");
            $this->assertFalse($cards[$courseid]['price']['hasperiod'], "{$why}: no period.");
            $this->assertSame('', $cards[$courseid]['price']['period'], $why);
        }

        $this->assertSame(
            ['amount' => $amount, 'hasperiod' => true, 'period' => 'per month'],
            array_intersect_key($cards[$unknownid]['price'], array_flip(['amount', 'hasperiod', 'period'])),
            'An unknown interval is paygw_stripe\'s default, monthly.'
        );

        // The dialogue's tile reads the same rule: "per month" after the subscription's amount alone.
        $this->assertSame($amount . ' per month', $cards[$aloneid]['modal']['pricetile']['value']);
        $this->assertSame($amount, $cards[$mixedid]['modal']['pricetile']['value'], 'Control: the plain amount beside PayPal.');
    }

    /**
     * Two instances at the lowest cost on two accounts are two ways to pay the same amount: the period is stated only
     * where every one of them is Stripe's subscription, on every surface that reads it.
     */
    public function test_a_tie_on_the_lowest_cost_states_the_period_only_if_every_instance_is_a_subscription(): void {
        $categoryid = $this->site();
        $subscription = ['stripe' => ['config' => stripefixture::config()]];
        $paypal = ['paypal' => []];
        $onetime = ['stripe' => ['config' => stripefixture::config(['type' => 'onetime'])]];
        $sold = function (string $name, array $accounts) use ($categoryid): int {
            $course = self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => $name]);
            foreach ($accounts as $accountid) {
                enrol_get_plugin('fee')->add_instance($course, ['cost' => 49, 'currency' => 'BRL', 'roleid' => 5,
                    'customint1' => $accountid]);
            }
            return (int) $course->id;
        };
        $suba = self::account($subscription);
        $subb = self::account($subscription);
        // Control: both instances are a subscription alone, so the period is stated and counted.
        $bothid = $sold('Alpha', [$suba, $subb]);
        // The refusals: the same amount, one of the two lets a buyer pay once (PayPal, or Stripe one-time), in either order.
        $paypalid = $sold('Bravo', [$suba, self::account($paypal)]);
        $reverseid = $sold('Charlie', [self::account($paypal), $suba]);
        $onetimeid = $sold('Delta', [$suba, self::account($onetime)]);
        $this->become(self::getDataGenerator()->create_user());

        $answer = $this->rows($categoryid);
        $cards = self::cards($answer);
        $amount = \core_payment\helper::get_cost_as_string(49.0, 'BRL');
        $this->assertSame(
            [criteria::PRICE_PAID => 4, criteria::PRICE_SUBSCRIPTION => 1],
            self::pricecounts($answer),
            'Only the course whose every instance is a subscription is counted under the option.'
        );
        $this->assertSame(
            ['amount' => $amount, 'hasperiod' => true, 'period' => 'per month'],
            array_intersect_key($cards[$bothid]['price'], array_flip(['amount', 'hasperiod', 'period'])),
            'Control: every tied instance a subscription states the period.'
        );
        $this->assertSame($amount . ' per month', $cards[$bothid]['modal']['pricetile']['value']);
        foreach (['PayPal second' => $paypalid, 'PayPal first' => $reverseid, 'Stripe one-time' => $onetimeid] as $why => $id) {
            $this->assertFalse($cards[$id]['price']['hasperiod'], $why);
            $this->assertSame('', $cards[$id]['price']['period'], $why);
            $this->assertSame($amount, $cards[$id]['modal']['pricetile']['value'], $why);
        }
    }

    /**
     * Two tied subscription-only accounts state the period only when their periods are the same.
     */
    public function test_tied_subscriptions_of_different_periods_state_no_period(): void {
        $categoryid = $this->site();
        $monthly = ['stripe' => ['config' => stripefixture::config()]];
        $yearly = ['stripe' => ['config' => stripefixture::config(['subscriptioninterval' => 'yearly'])]];
        $sold = function (string $name, array $accounts) use ($categoryid): int {
            $course = self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => $name]);
            foreach ($accounts as $accountid) {
                enrol_get_plugin('fee')->add_instance($course, ['cost' => 49, 'currency' => 'BRL', 'roleid' => 5,
                    'customint1' => $accountid]);
            }
            return (int) $course->id;
        };
        $samepid = $sold('Alpha', [self::account($monthly), self::account($monthly)]);
        $differid = $sold('Bravo', [self::account($monthly), self::account($yearly)]);
        $this->become(self::getDataGenerator()->create_user());
        $cards = self::cards($this->rows($categoryid));
        $this->assertTrue($cards[$samepid]['price']['hasperiod'], 'Control: the same period is stated.');
        $this->assertFalse($cards[$differid]['price']['hasperiod'], 'Different periods state none.');
    }

    /**
     * A visitor's card states the period as an account's does (the wording is public, the payment is not).
     */
    public function test_a_visitor_reads_the_period_on_a_public_card(): void {
        $categoryid = $this->site();
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;
        set_config(publicaccess::SETTING_ROOT, '1', 'theme_dimensions');
        set_config(publicaccess::SETTING_CLIENT, '1', 'theme_dimensions');
        category_discoverability::set_state($categoryid, category_discoverability::STATE_PUBLIC, $adminid);
        $config = stripefixture::config();
        $aloneid = $this->sold($categoryid, 'Alpha', self::account(['stripe' => ['config' => $config]]));
        $mixedid = $this->sold($categoryid, 'Bravo', self::account(['stripe' => ['config' => $config], 'paypal' => []]));
        discoverability::set_state($aloneid, discoverability::STATE_PUBLIC, $adminid);
        discoverability::set_state($mixedid, discoverability::STATE_PUBLIC, $adminid);

        $ask = function (array $args): array {
            global $PAGE;
            $this->become(null);
            $PAGE = new \moodle_page();
            get_public_category_rows::reset();
            $answer = external_api::call_external_function(self::PUBLIC_ROWS, $args, true);
            $this->assertFalse($answer['error']);
            return $answer['data'];
        };
        $base = ['categoryid' => $categoryid, 'group' => criteria::GROUP_NONE];
        // The visitor's flat page offers "Subscription" as an account's does, over what the visitor's cards state.
        $subscribed = $ask($base + ['price' => criteria::PRICE_SUBSCRIPTION]);
        $this->assertSame([$aloneid], array_keys(self::cards($subscribed)), 'Only the course whose card states a period.');
        $options = array_column($subscribed['pricefacets'][0]['options'] ?? [], 'count', 'value');
        $this->assertSame(1, (int) ($options[criteria::PRICE_SUBSCRIPTION] ?? 0));

        $cards = self::cards($ask($base));
        $this->assertEqualsCanonicalizing([$aloneid, $mixedid], array_keys($cards), 'Control: unfiltered, both.');
        $this->assertTrue($cards[$aloneid]['price']['hasperiod']);
        $this->assertSame('per month', $cards[$aloneid]['price']['period']);
        $this->assertFalse($cards[$mixedid]['price']['hasperiod'], 'Beside PayPal, the plain amount.');
    }

    /**
     * "Subscription" is offered only where a course of the population states a subscription's price, and a request for it
     * elsewhere is answered as the request without it; where it is offered it holds the courses whose card says a period.
     */
    public function test_the_subscription_option_is_dropped_where_it_is_not_offered(): void {
        $categoryid = $this->site();
        $config = stripefixture::config();
        $mixed = self::account(['stripe' => ['config' => $config], 'paypal' => []]);
        $mixedid = $this->sold($categoryid, 'Alpha', $mixed);
        $paypalid = $this->sold($categoryid, 'Bravo', self::account(['paypal' => []]), 90);
        $this->become(self::getDataGenerator()->create_user());

        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_SUBSCRIPTION]);
        $this->assertSame([$mixedid, $paypalid], array_keys(self::cards($answer)), 'Dropped, not refused: every course.');
        $this->assertSame([criteria::PRICE_PAID => 2], self::pricecounts($answer), 'The option is not drawn.');
        $this->assertSame([], $answer['chips'], 'No chip for a dropped option.');

        // Control: one course sold through Stripe's subscription alone, and the same request applies the option.
        $aloneid = $this->sold($categoryid, 'Charlie', self::account(['stripe' => ['config' => $config]]));
        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_SUBSCRIPTION]);
        $this->assertSame([$aloneid], array_keys(self::cards($answer)), 'The option holds what its card says.');
        $this->assertTrue(self::cards($answer)[$aloneid]['price']['hasperiod']);
        $this->assertSame(
            [criteria::PRICE_PAID => 3, criteria::PRICE_SUBSCRIPTION => 1],
            self::pricecounts($answer)
        );
        $this->assertSame([criteria::PARAM_PRICE], array_column($answer['chips'], 'param'));
        // The option "Paid" keeps every paid course, the subscription's included.
        $paid = $this->rows($categoryid, ['price' => criteria::PRICE_PAID]);
        $this->assertSame([$mixedid, $paypalid, $aloneid], array_keys(self::cards($paid)));
        // The price orders order by the amount alone: the 49.00 subscription before the 90.00 one-time course.
        $lowest = $this->rows($categoryid, ['sort' => criteria::SORT_LOWPRICE]);
        $this->assertSame([$mixedid, $aloneid, $paypalid], array_keys(self::cards($lowest)));

        // Stripe switched off on the site: nothing is a subscription, and the option goes with it.
        \core\plugininfo\paygw::enable_plugin('stripe', 0);
        $answer = $this->rows($categoryid, ['price' => criteria::PRICE_SUBSCRIPTION]);
        $this->assertCount(3, $answer['cards']);
        $this->assertSame([criteria::PRICE_PAID => 3], self::pricecounts($answer));
        $this->assertFalse(self::cards($answer)[$aloneid]['price']['hasperiod']);
    }

    /**
     * The toolbar draws the option's radio where it is offered and not otherwise.
     */
    public function test_the_toolbar_draws_the_option_only_where_it_is_offered(): void {
        $categoryid = $this->site();
        $this->sold($categoryid, 'Alpha', self::account(['paypal' => []]));
        $this->become(self::getDataGenerator()->create_user());
        $label = get_string('category_pricefacet_subscription', 'theme_dimensions');
        $draw = function () use ($categoryid): array {
            global $PAGE;
            $PAGE = new \moodle_page();
            self::forget();
            $criteria = new criteria($categoryid, ['sort' => criteria::SORT_NAME, 'price' => criteria::PRICE_SUBSCRIPTION]);
            $result = population::resolve($criteria);
            $toolbar = new category_toolbar($categoryid, $criteria, $result, category_toolbar::VIEW_CARDS);
            $context = $toolbar->export_for_template($PAGE->get_renderer('core'));
            return [$PAGE->get_renderer('core')->render_from_template('theme_dimensions/category_toolbar', $context), $criteria];
        };
        $radio = '~<input[^>]+type="radio" name="price" id="[^"]+" value="subscription"~';
        [$html, $criteria] = $draw();
        $this->assertDoesNotMatchRegularExpression($radio, $html);
        $this->assertStringNotContainsString(s($label), $html);
        $this->assertSame('', $criteria->price, 'Dropped on the request object.');
        // Control.
        $this->sold($categoryid, 'Bravo', self::account(['stripe' => ['config' => stripefixture::config()]]));
        [$html, $criteria] = $draw();
        $this->assertMatchesRegularExpression($radio, $html);
        $this->assertSame(criteria::PRICE_SUBSCRIPTION, $criteria->price);
    }
}
