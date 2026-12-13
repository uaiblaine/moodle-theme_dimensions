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
 * Theme Dimensions - The adapter that reads paygw_stripe's gateway configuration
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\payment;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/stripefixture.php');

/**
 * The allowlist, each fact's vocabulary and the fallback to no terms. Pure: the configuration is handed in as core
 * stores it, so these run with or without paygw_stripe.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(stripeterms::class)]
#[CoversClass(wording::class)]
final class stripeterms_test extends \advanced_testcase {
    /**
     * The terms hold the allowlist alone: no key, no secret, nothing a later release adds.
     */
    public function test_the_secrets_never_leave_the_adapter(): void {
        $terms = stripeterms::terms(stripefixture::config(['futuresecret' => 'rk_live_Future']));
        // Control: the configuration is read, every allowed fact of it.
        $this->assertSame([
            'type' => 'subscription',
            'subscriptioninterval' => 'monthly',
            'firstintervalfree' => true,
            'defaulttaxbehavior' => 'inclusive',
            'allowpromotioncodes' => true,
        ], $terms);
        $this->assertSame([], array_diff(array_keys($terms), stripeterms::ALLOWED));
        $flat = json_encode($terms);
        $secrets = [
            stripefixture::APIKEY,
            stripefixture::SECRETKEY,
            'pmc_1SecretConfiguration',
            'whsec_SecretWebhook000',
            'rk_live_Future',
            'DE',
        ];
        foreach ($secrets as $secret) {
            $this->assertStringNotContainsString($secret, $flat);
        }
        // Not even under a key the allowlist names: a value outside the vocabulary is dropped, never copied.
        $terms = stripeterms::terms(stripefixture::config(['defaulttaxbehavior' => stripefixture::SECRETKEY, 'type' => 'onetime']));
        $this->assertStringNotContainsString(stripefixture::SECRETKEY, json_encode($terms));
        $this->assertSame(['type' => 'onetime', 'allowpromotioncodes' => true], $terms);
    }

    /**
     * Configurations that yield no terms at all, and so the plain one-time wording.
     *
     * @return array
     */
    public static function no_terms_provider(): array {
        return [
            'no configuration' => [null],
            'empty' => [''],
            'unparsable' => ['{"type": "subscription"'],
            'a scalar' => ['"subscription"'],
            'no type' => [json_encode(['subscriptioninterval' => 'monthly'])],
            'an unknown type' => [stripefixture::config(['type' => 'lifetime'])],
            'a type of another kind' => [stripefixture::config(['type' => ['subscription']])],
            'a custom unit outside the vocabulary' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptioninterval' => 'decade'])],
            'a custom count of zero' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptionintervalcount' => 0])],
            'a negative custom count' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptionintervalcount' => -3])],
            'a custom count of days past Stripe\'s three years' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptioninterval' => 'day', 'customsubscriptionintervalcount' => 1096])],
            'a custom count of weeks past Stripe\'s three years' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptioninterval' => 'week', 'customsubscriptionintervalcount' => 157])],
            'a custom count of months past Stripe\'s three years' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptioninterval' => 'month', 'customsubscriptionintervalcount' => 37])],
            'a custom count of years past Stripe\'s three years' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptioninterval' => 'year', 'customsubscriptionintervalcount' => 4])],
            'a custom count that is not a number' => [stripefixture::config(['subscriptioninterval' => 'custom',
                'customsubscriptionintervalcount' => '3 months'])],
            'a custom count with no unit' => [json_encode(['type' => 'subscription', 'subscriptioninterval' => 'custom',
                'customsubscriptionintervalcount' => 3])],
        ];
    }

    /**
     * An unknown type or period yields no terms; the same configuration with a known one yields them.
     *
     * @param string|null $config The stored configuration.
     */
    #[DataProvider('no_terms_provider')]
    public function test_an_unknown_type_or_interval_yields_no_terms(?string $config): void {
        $this->assertNull(stripeterms::terms($config));
        // Control: a known period of each shape is read.
        $this->assertSame('per month', wording::period(stripeterms::terms(stripefixture::config())));
        $custom = stripeterms::terms(stripefixture::config([
            'subscriptioninterval' => 'custom',
            'customsubscriptioninterval' => 'week',
            'customsubscriptionintervalcount' => '2',
        ]));
        $this->assertSame(['week', 2], stripeterms::unit_count($custom));
    }

    /**
     * A subscription whose interval is missing or unknown is monthly, once, as paygw_stripe charges it; a custom
     * interval has no default there, and an unknown type stays no terms.
     */
    public function test_a_missing_or_unknown_interval_is_monthly(): void {
        $cases = [
            'unknown' => stripefixture::config(['subscriptioninterval' => 'fortnightly']),
            'missing' => json_encode(['type' => 'subscription']),
            'not a string' => stripefixture::config(['subscriptioninterval' => ['month']]),
        ];
        foreach ($cases as $why => $config) {
            $terms = stripeterms::terms($config);
            $this->assertNotNull($terms, $why);
            $this->assertSame(['month', 1], stripeterms::unit_count($terms), $why);
            $this->assertSame('per month', wording::period($terms), $why);
        }
        // Control: a named interval keeps its own period, and the unknown TYPE is still no terms.
        $this->assertSame(['week', 1], stripeterms::unit_count(stripeterms::terms(stripefixture::config([
            'subscriptioninterval' => 'weekly',
        ]))));
        $unknowntype = stripefixture::config(['type' => 'lifetime', 'subscriptioninterval' => 'fortnightly']);
        $this->assertNull(stripeterms::terms($unknowntype));
    }

    /**
     * A secondary fact that does not read as its vocabulary is not stated; the rest of the terms stand.
     */
    public function test_a_secondary_fact_outside_its_vocabulary_is_not_stated(): void {
        $terms = stripeterms::terms(stripefixture::config([
            'firstintervalfree' => 'yes',
            'defaulttaxbehavior' => 'both',
            'allowpromotioncodes' => 2,
        ]));
        $this->assertSame(['type' => 'subscription', 'subscriptioninterval' => 'monthly'], $terms);
        $this->assertSame([], wording::notes($terms, false));
        $this->assertSame('per month', wording::period($terms), 'Control: the period still stands.');
    }

    /**
     * Taxes are stated only where paygw_stripe sends the behaviour to Stripe: with automatic tax on.
     */
    public function test_taxes_are_stated_only_with_automatic_tax(): void {
        $off = stripeterms::terms(stripefixture::config(['enableautomatictax' => '0', 'defaulttaxbehavior' => 'exclusive']));
        $this->assertArrayNotHasKey('defaulttaxbehavior', $off);
        $this->assertNotContains('Taxes not included', wording::notes($off, false));
        $missing = json_decode(stripefixture::config(['defaulttaxbehavior' => 'exclusive']), true);
        unset($missing['enableautomatictax']);
        $this->assertArrayNotHasKey('defaulttaxbehavior', stripeterms::terms(json_encode($missing)));
        // Control: on, the behaviour is stated.
        $on = stripeterms::terms(stripefixture::config(['enableautomatictax' => '1', 'defaulttaxbehavior' => 'exclusive']));
        $this->assertSame('exclusive', $on['defaulttaxbehavior']);
        $this->assertContains('Taxes not included', wording::notes($on, false));
    }

    /**
     * Discount codes follow the type's own setting: an invoice reads its own, never the checkout's.
     */
    public function test_discount_codes_follow_the_types_own_setting(): void {
        $invoice = stripeterms::terms(stripefixture::config(['type' => 'invoice', 'allowpromotioncodes' => '1',
            'invoicepromotioncodes' => '0']));
        $this->assertSame(['type' => 'invoice', 'defaulttaxbehavior' => 'inclusive', 'invoicepromotioncodes' => false], $invoice);
        $this->assertSame(['Taxes included', 'Payment by invoice'], wording::notes($invoice, false));
        $invoice = stripeterms::terms(stripefixture::config(['type' => 'invoice', 'invoicepromotioncodes' => '1']));
        $this->assertSame(['Taxes included', 'Discount codes accepted', 'Payment by invoice'], wording::notes($invoice, false));
    }

    /**
     * Every period and first free period, in the interval's own words; a custom count of one is the named period.
     */
    public function test_every_period_is_worded(): void {
        $cases = [
            ['daily', [], 'per day', 'First day free'],
            ['weekly', [], 'per week', 'First week free'],
            ['monthly', [], 'per month', 'First month free'],
            ['every3months', [], 'every 3 months', 'First 3 months free'],
            ['every6months', [], 'every 6 months', 'First 6 months free'],
            ['yearly', [], 'per year', 'First year free'],
            ['custom', ['customsubscriptioninterval' => 'day', 'customsubscriptionintervalcount' => 10], 'every 10 days',
                'First 10 days free'],
            ['custom', ['customsubscriptioninterval' => 'week', 'customsubscriptionintervalcount' => 1], 'per week',
                'First week free'],
            ['custom', ['customsubscriptioninterval' => 'week', 'customsubscriptionintervalcount' => 2], 'every 2 weeks',
                'First 2 weeks free'],
            ['custom', ['customsubscriptioninterval' => 'month', 'customsubscriptionintervalcount' => 3], 'every 3 months',
                'First 3 months free'],
            ['custom', ['customsubscriptioninterval' => 'year', 'customsubscriptionintervalcount' => 2], 'every 2 years',
                'First 2 years free'],
            // Each unit's ceiling is Stripe's three years, and is still read.
            ['custom', ['customsubscriptioninterval' => 'year', 'customsubscriptionintervalcount' => 3], 'every 3 years',
                'First 3 years free'],
            ['custom', ['customsubscriptioninterval' => 'month', 'customsubscriptionintervalcount' => 36], 'every 36 months',
                'First 36 months free'],
            ['custom', ['customsubscriptioninterval' => 'week', 'customsubscriptionintervalcount' => 156], 'every 156 weeks',
                'First 156 weeks free'],
            ['custom', ['customsubscriptioninterval' => 'day', 'customsubscriptionintervalcount' => 1095], 'every 1095 days',
                'First 1095 days free'],
        ];
        foreach ($cases as [$interval, $custom, $period, $free]) {
            $terms = stripeterms::terms(stripefixture::config(['subscriptioninterval' => $interval] + $custom));
            $this->assertSame([$period, $free], [wording::period($terms), wording::first_free($terms)], $interval);
        }
        $nofree = stripeterms::terms(stripefixture::config(['firstintervalfree' => '0']));
        $this->assertNull(wording::first_free($nofree));
        $onetime = stripeterms::terms(stripefixture::config(['type' => 'onetime']));
        $this->assertSame(
            [null, null],
            [wording::period($onetime), wording::first_free($onetime)],
            'A one-time price has no period, whatever its stored interval.'
        );
    }

    /**
     * Beside another gateway each note names Stripe, and the period becomes a note (the amount carries none).
     */
    public function test_beside_another_gateway_each_note_names_stripe(): void {
        if (!\core_component::get_component_directory('paygw_stripe')) {
            $this->markTestSkipped('paygw_stripe names the gateway.');
        }
        $terms = stripeterms::terms(stripefixture::config());
        $this->assertSame(['First month free', 'Taxes included', 'Discount codes accepted'], wording::notes($terms, false));
        $this->assertSame([
            'Billed per month (with Stripe)',
            'First month free (with Stripe)',
            'Taxes included (with Stripe)',
            'Discount codes accepted (with Stripe)',
        ], wording::notes($terms, true));
    }
}
