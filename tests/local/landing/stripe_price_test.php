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
 * Theme Dimensions - Stripe's terms on the landing page, through the page's own request
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\landingfields;
use theme_dimensions\local\payment\accountterms;
use theme_dimensions\local\payment\stripefixture;
use theme_dimensions\local\payment\wording;
use theme_dimensions\output\landing_page;
use theme_dimensions\output\opengraph;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../payment/stripefixture.php');

/**
 * The period, the notes of Stripe's terms and the button's word of a paid course, as request::handle() serves them.
 *
 * The wording is public: a visitor reads it as an account does, and still never gets core's payment trigger. The tests
 * skip where paygw_stripe is not installed (GitHub's CI).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(pricenotes::class)]
#[CoversClass(landing_page::class)]
#[CoversClass(wording::class)]
final class stripe_price_test extends \advanced_testcase {
    /** @var string The payment dialogue's trigger, as core's module finds it. */
    private const TRIGGER = 'data-action="core_payment/triggerPayment"';

    /**
     * The pattern of the payment button whose label is this string of the theme.
     *
     * @param string $identifier The string's identifier.
     * @return string
     */
    private static function button(string $identifier): string {
        $label = get_string($identifier, 'theme_dimensions');
        return '~' . preg_quote(self::TRIGGER, '~') . '[^>]*>\s*' . preg_quote($label, '~') . '\s*<~';
    }

    /**
     * Skip without paygw_stripe; enable the fee method and both gateways, the router off.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        if (!\core_component::get_component_directory('paygw_stripe')) {
            $this->markTestSkipped('paygw_stripe is not installed.');
        }
        $this->resetAfterTest();
        \local_unlistedcourses\discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
        $CFG->routerconfigured = false;
        \core\di::reset_container();
        \core\plugininfo\enrol::enable_plugin('fee', true);
        \core\plugininfo\paygw::enable_plugin('paypal', 1);
        \core\plugininfo\paygw::enable_plugin('stripe', 1);
    }

    /**
     * Leave no head tags or router behind.
     */
    protected function tearDown(): void {
        opengraph::set(null);
        \core\di::reset_container();
        parent::tearDown();
    }

    /**
     * A public course with a landing page model, sold through one enrol_fee instance on a new account.
     *
     * @param array $gateways The account's gateways ({@see stripefixture::account()}).
     * @param string $currency The instance's currency.
     * @return array Two values: the course and the {enrol} record.
     */
    private function sold(array $gateways, string $currency = 'BRL'): array {
        global $DB;
        \core_course\customfield\course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Gestão & Riscos']);
        \core_course\customfield\course_handler::create()->instance_form_save((object) [
            'id' => $course->id,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_COURSE,
        ]);
        \local_unlistedcourses\discoverability::set_state(
            (int) $course->id,
            \local_unlistedcourses\discoverability::STATE_PUBLIC,
            (int) get_admin()->id
        );
        $accountid = stripefixture::account($gateways);
        stripefixture::settle($accountid);
        $id = enrol_get_plugin('fee')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
            'cost' => '49.00',
            'currency' => $currency,
            'customint1' => $accountid,
        ]);
        return [$course, $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST)];
    }

    /**
     * Serve the landing page to the current user, as landing.php does, and render it.
     *
     * @param \stdClass $course The course.
     * @return array Three values: the page's HTML, the AMD calls the request registered, and the exported context.
     */
    private function serve(\stdClass $course): array {
        global $PAGE;
        \local_unlistedcourses\access::reset_caches();
        $PAGE = new \moodle_page();
        $GLOBALS['PAGE'] = $PAGE;
        $answer = request::handle((int) $course->id);
        $this->assertInstanceOf(landing_page::class, $answer->page);
        $renderer = $PAGE->get_renderer('core');
        $html = $renderer->render($answer->page);
        $calls = implode("\n", (new \ReflectionProperty($PAGE->requires, 'amdjscode'))->getValue($PAGE->requires));
        return [$html, $calls, $answer->page->export_for_template($renderer)];
    }

    /**
     * A visitor reads the period and Stripe's notes and never gets the payment trigger; an account gets "Subscribe".
     */
    public function test_a_visitor_reads_the_terms_and_never_gets_the_payment(): void {
        [$course] = $this->sold(['stripe' => ['config' => stripefixture::config()]]);
        $amount = \core_payment\helper::get_cost_as_string(49.0, 'BRL');
        $figure = '<span class="dimensions-landing__figure">' . s($amount) . '</span>';
        $period = '<span class="dimensions-landing__period">per month</span>';
        $notes = ['First month free', 'Taxes included', 'Discount codes accepted'];

        foreach (['a visitor' => null, 'the guest account' => guest_user()] as $who => $user) {
            $this->setUser($user);
            [$html, $calls, $context] = $this->serve($course);
            $this->assertStringContainsString($figure . ' ' . $period, $html, "{$who}: the period after the amount.");
            foreach ($notes as $note) {
                $this->assertStringContainsString('<span>' . $note . '</span>', $html, "{$who}: {$note}.");
            }
            $this->assertStringNotContainsString('(with Stripe)', $html, "{$who}: Stripe alone is not named per note.");
            $this->assertStringNotContainsString(self::TRIGGER, $html, "{$who}: no payment button.");
            $this->assertStringNotContainsString('core_payment/gateways_modal', $calls, "{$who}: core's dialogue is not armed.");
            $this->assertStringNotContainsString(get_string('landing_subscribebutton', 'theme_dimensions'), $html);
            $this->assertSame($amount . ' per month', $context->bar['amount'], "{$who}: the phone bar says the period too.");
            foreach ([stripefixture::APIKEY, stripefixture::SECRETKEY, 'whsec_SecretWebhook000'] as $secret) {
                $this->assertStringNotContainsString($secret, $html . $calls . json_encode($context));
            }
        }

        // The control: an account on the same course is offered the payment, under "Subscribe".
        $this->setUser($this->getDataGenerator()->create_user());
        [$html, $calls] = $this->serve($course);
        $this->assertStringContainsString(self::TRIGGER, $html);
        $this->assertStringContainsString('core_payment/gateways_modal', $calls);
        $this->assertMatchesRegularExpression(self::button('landing_subscribebutton'), $html);
        $this->assertStringNotContainsString(get_string('landing_enrolpaybutton', 'theme_dimensions'), $html);
        $this->assertStringContainsString($figure . ' ' . $period, $html);
    }

    /**
     * The phone and visitor bar states the period only where every instance at the lowest cost is a subscription alone.
     */
    public function test_the_bar_states_no_period_for_a_tie_with_another_gateway(): void {
        global $DB;
        $subscription = ['stripe' => ['config' => stripefixture::config()]];
        [$course, $instance] = $this->sold($subscription);
        $second = stripefixture::account($subscription);
        stripefixture::settle($second);
        $add = function (int $accountid) use ($course, $instance): void {
            enrol_get_plugin('fee')->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'roleid' => $instance->roleid,
                'cost' => '49.00', 'currency' => 'BRL', 'customint1' => $accountid]);
        };
        $add($second);
        $amount = \core_payment\helper::get_cost_as_string(49.0, 'BRL');
        $this->setUser(null);
        [, , $context] = $this->serve($course);
        $this->assertSame($amount . ' per month', $context->bar['amount'], 'Control: both subscription alone.');

        $paypal = stripefixture::account(['paypal' => []]);
        stripefixture::settle($paypal);
        $add($paypal);
        [, , $context] = $this->serve($course);
        $this->assertSame($amount, $context->bar['amount'], 'A tie with PayPal reads plain.');
    }

    /**
     * Beside PayPal the amount is plain, each of Stripe's facts names Stripe, and the button keeps "Enrol and pay".
     */
    public function test_beside_another_gateway_the_amount_is_plain_and_the_facts_are_stripes(): void {
        [$course] = $this->sold(['stripe' => ['config' => stripefixture::config()], 'paypal' => []]);
        $this->setUser($this->getDataGenerator()->create_user());
        [$html, , $context] = $this->serve($course);
        $amount = \core_payment\helper::get_cost_as_string(49.0, 'BRL');
        $this->assertStringNotContainsString('dimensions-landing__period', $html, 'No period after the amount.');
        foreach (['Billed per month', 'First month free', 'Taxes included', 'Discount codes accepted'] as $fact) {
            $this->assertStringContainsString('<span>' . $fact . ' (with Stripe)</span>', $html, $fact);
        }
        $this->assertStringContainsString('PayPal or Stripe', $html, 'Core\'s list names both.');
        $this->assertMatchesRegularExpression(self::button('landing_enrolpaybutton'), $html);
        $this->assertStringNotContainsString(get_string('landing_subscribebutton', 'theme_dimensions'), $html);
        $this->assertSame($amount, $context->bar['amount'], 'The bar states the plain amount.');
    }

    /**
     * A Stripe gateway disabled on the account, an unknown type or Stripe off on the site: no Stripe wording at all.
     */
    public function test_no_terms_where_stripe_is_not_offered_or_not_understood(): void {
        $cases = [
            'a disabled gateway' => ['stripe' => ['enabled' => 0, 'config' => stripefixture::config()], 'paypal' => []],
            'an unknown type' => ['stripe' => ['config' => stripefixture::config(['type' => 'lifetime'])]],
        ];
        foreach ($cases as $why => $gateways) {
            [$course] = $this->sold($gateways);
            $this->setUser($this->getDataGenerator()->create_user());
            [$html] = $this->serve($course);
            $this->assertStringContainsString(self::TRIGGER, $html, "{$why}: the payment is still core's.");
            $this->assertStringNotContainsString('dimensions-landing__period', $html, $why);
            foreach (['First month free', 'Taxes included', 'Discount codes accepted', 'Billed'] as $fact) {
                $this->assertStringNotContainsString($fact, $html, "{$why}: {$fact}.");
            }
            $this->assertStringNotContainsString(get_string('landing_subscribebutton', 'theme_dimensions'), $html, $why);
            $this->assertStringContainsString(get_string('landing_enrolpaybutton', 'theme_dimensions'), $html, $why);
        }

        // A currency Stripe does not take: core's list does not hold Stripe, so none of its facts is said.
        $this->assertNotContains('ZZZ', \paygw_stripe\gateway::get_supported_currencies(), 'The premise.');
        [$course] = $this->sold(['stripe' => ['config' => stripefixture::config(['type' => 'invoice'])]], 'ZZZ');
        $this->setUser($this->getDataGenerator()->create_user());
        [$html] = $this->serve($course);
        $this->assertStringContainsString('dimensions-landing-price', $html, 'The price is still stated.');
        $this->assertStringNotContainsString('Payment by invoice', $html, 'Not Stripe\'s to say in that currency.');

        // Stripe off on the site, then on again as the control, on one course.
        [$course] = $this->sold(['stripe' => ['config' => stripefixture::config(['type' => 'invoice',
            'invoicepromotioncodes' => '1'])]]);
        $this->setUser($this->getDataGenerator()->create_user());
        \core\plugininfo\paygw::enable_plugin('stripe', 0);
        [$html] = $this->serve($course);
        $this->assertStringNotContainsString('Payment by invoice', $html, 'Stripe off: nothing of it is said.');
        \core\plugininfo\paygw::enable_plugin('stripe', 1);
        [$html] = $this->serve($course);
        $this->assertStringContainsString('<span>Payment by invoice</span>', $html, 'Control: an invoice is said.');
        $this->assertStringContainsString('<span>Discount codes accepted</span>', $html);
        $this->assertStringNotContainsString('dimensions-landing__period', $html, 'An invoice has no period.');
        $this->assertStringContainsString(get_string('landing_enrolpaybutton', 'theme_dimensions'), $html);
    }

    /**
     * The period after the amount and "Subscribe" follow core's own list of gateways, not the cached terms of the account.
     *
     * The cached entry is checked against a stamp of core's rows, so it lags only behind a write that leaves the stamp
     * alone; then it can list a gateway core no longer offers. The control: Stripe beside PayPal, both offered, reads a
     * plain amount and "Enrol and pay". PayPal is then switched off on the account by such a write: core offers Stripe
     * alone and the cache still lists PayPal, and the page says what core's dialogue will offer, a subscription.
     */
    public function test_the_period_and_subscribe_follow_cores_list_when_the_cache_lags(): void {
        global $DB;
        [$course, $instance] = $this->sold(['stripe' => ['config' => stripefixture::config()], 'paypal' => []]);
        $accountid = (int) $instance->customint1;
        $amount = \core_payment\helper::get_cost_as_string(49.0, 'BRL');
        $figure = '<span class="dimensions-landing__figure">' . s($amount) . '</span>';
        $this->setUser($this->getDataGenerator()->create_user());

        [$html] = $this->serve($course);
        $this->assertStringNotContainsString('dimensions-landing__period', $html, 'The control: two gateways, no period.');
        $this->assertMatchesRegularExpression(self::button('landing_enrolpaybutton'), $html);

        $DB->set_field('payment_gateways', 'enabled', 0, ['accountid' => $accountid, 'gateway' => 'paypal']);
        $entry = accountterms::read([$accountid])[$accountid];
        $this->assertArrayHasKey('paypal', $entry['gateways'], 'The premise: the cached entry still lists PayPal.');
        $this->assertSame(['stripe'], pricenotes::gateways($instance)[2], 'The premise: core offers Stripe alone.');

        [$html] = $this->serve($course);
        $this->assertStringContainsString(
            $figure . ' <span class="dimensions-landing__period">per month</span>',
            $html,
            'Core offers a subscription alone: its period.'
        );
        $this->assertMatchesRegularExpression(self::button('landing_subscribebutton'), $html);
        $this->assertStringContainsString('<span>First month free</span>', $html, 'Stripe\'s notes, unnamed: it is alone.');
    }

    /**
     * A chooser holding a subscription is stacked whatever the length of the names: the period takes a cell's width.
     *
     * Two short names would sit side by side; one of them on an account that sells nothing but Stripe's subscription
     * carries "per month" after its amount, and the chooser stacks. The control, in the same method, is the same two
     * choices once that instance is moved to the PayPal account: no period, side by side again.
     */
    public function test_a_chooser_holding_a_subscription_is_stacked(): void {
        global $DB;
        [$course, $instance] = $this->sold(['stripe' => ['config' => stripefixture::config()]]);
        $paypal = stripefixture::account(['paypal' => []]);
        stripefixture::settle($paypal);
        enrol_get_plugin('fee')->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'roleid' => $instance->roleid,
            'name' => 'Avulso', 'cost' => '290.00', 'currency' => 'BRL', 'customint1' => $paypal]);
        $DB->set_field('enrol', 'name', 'Mensal', ['id' => $instance->id]);
        $this->setUser($this->getDataGenerator()->create_user());

        [, , $context] = $this->serve($course);
        $this->assertSame([true], array_column($context->methods, 'ischooser'), 'The premise: one chooser.');
        $this->assertSame([true, false], array_column(array_column($context->methods[0]['choices'], 'price'), 'hasperiod'));
        $this->assertTrue($context->methods[0]['stacked'], 'A subscription\'s period: stacked.');

        $DB->set_field('enrol', 'customint1', $paypal, ['id' => $instance->id]);
        [, , $context] = $this->serve($course);
        $this->assertSame([false, false], array_column(array_column($context->methods[0]['choices'], 'price'), 'hasperiod'));
        $this->assertFalse($context->methods[0]['stacked'], 'The control: short names, no period, side by side.');
    }
}
