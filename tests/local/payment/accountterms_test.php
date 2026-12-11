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
 * Theme Dimensions - The payment accounts' terms and their cache
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\payment;

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/stripefixture.php');

/**
 * What the cache keeps, when it is read again, and the mirror of core's available gateways.
 *
 * paygw_stripe is optional and not declared: these tests skip where it is not installed (GitHub's CI); the stacks mount
 * it. Every account is written through core's own payment helper, which stamps the rows as a real edit does.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(accountterms::class)]
#[CoversClass(stripeterms::class)]
final class accountterms_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        if (!\core_component::get_component_directory('paygw_stripe')) {
            $this->markTestSkipped('paygw_stripe is not installed.');
        }
        $this->resetAfterTest();
        \core\plugininfo\paygw::enable_plugin('paypal', 1);
        \core\plugininfo\paygw::enable_plugin('stripe', 1);
    }

    /**
     * Every key of a value, at every depth.
     *
     * @param array $value The value.
     * @return string[]
     */
    private static function keys(array $value): array {
        $keys = [];
        foreach ($value as $key => $item) {
            $keys[] = (string) $key;
            if (is_array($item)) {
                $keys = array_merge($keys, self::keys($item));
            }
        }
        return $keys;
    }

    /**
     * The cached entry of an account whose Stripe configuration carries its keys holds the allowlist alone.
     */
    public function test_the_cached_value_holds_no_key_outside_the_allowlist(): void {
        $accountid = stripefixture::account([
            'stripe' => ['config' => stripefixture::config()],
            'paypal' => ['config' => json_encode(['clientid' => 'paypal-client', 'secret' => 'paypal-secret'])],
        ]);
        stripefixture::settle($accountid);
        $entry = accountterms::read([$accountid])[$accountid];
        $this->assertSame('subscription', $entry['gateways']['stripe']['type'], 'Control: the terms are read.');

        $cached = \cache::make('theme_dimensions', accountterms::CACHE)->get($accountid);
        $this->assertIsArray($cached, 'Control: the entry was stored.');
        $allowed = array_merge(['stamp', 'enabled', 'gateways', 'stripe', 'paypal'], stripeterms::ALLOWED);
        $this->assertSame([], array_values(array_diff(self::keys($cached), $allowed)));
        $this->assertNull($cached['gateways']['paypal'], 'Another gateway\'s configuration is never read.');
        $flat = serialize($cached);
        $secrets = [
            stripefixture::APIKEY,
            stripefixture::SECRETKEY,
            'whsec_SecretWebhook000',
            'pmc_1SecretConfiguration',
            'paypal-client',
            'paypal-secret',
        ];
        foreach ($secrets as $secret) {
            $this->assertStringNotContainsString($secret, $flat);
        }
        $this->assertStringNotContainsString(stripefixture::SECRETKEY, serialize(accountterms::read([$accountid])));
    }

    /**
     * A Stripe gateway disabled on the account yields no terms; enabled, the same configuration does.
     */
    public function test_a_disabled_stripe_gateway_yields_no_terms(): void {
        $config = stripefixture::config();
        $disabled = stripefixture::account(['stripe' => ['enabled' => 0, 'config' => $config]]);
        $enabled = stripefixture::account(['stripe' => ['enabled' => 1, 'config' => $config]]);
        $entries = accountterms::read([$disabled, $enabled]);
        $this->assertSame([], $entries[$disabled]['gateways']);
        $this->assertNull(accountterms::subscription($entries[$disabled], 'BRL'));
        $this->assertSame('subscription', accountterms::subscription($entries[$enabled], 'BRL')['type'], 'Control.');

        // The account disabled: no gateway is offered on it, as core says.
        $off = stripefixture::account(['stripe' => ['config' => $config]], false);
        $this->assertNull(accountterms::subscription(accountterms::read([$off])[$off], 'BRL'));
        // A currency Stripe does not take: nothing offered either.
        $this->assertNull(accountterms::subscription($entries[$enabled], 'XXX'));
    }

    /**
     * With the gateway plugin disabled on the site nothing is read: no statement, no entry.
     */
    public function test_nothing_is_read_while_stripe_is_disabled_on_the_site(): void {
        global $DB;
        $accountid = stripefixture::account(['stripe' => ['config' => stripefixture::config()]]);
        \core\plugininfo\paygw::enable_plugin('stripe', 0);
        $this->assertFalse(stripeterms::enabled());
        $reads = $DB->perf_get_reads();
        $this->assertSame([], accountterms::read([$accountid]));
        $this->assertSame($reads, $DB->perf_get_reads(), 'No statement while Stripe is off.');
        $this->assertFalse(\cache::make('theme_dimensions', accountterms::CACHE)->get($accountid));
        // Control: enabled again, the account is read.
        \core\plugininfo\paygw::enable_plugin('stripe', 1);
        $this->assertTrue(stripeterms::enabled());
        $this->assertArrayHasKey($accountid, accountterms::read([$accountid]));
    }

    /**
     * An edit made elsewhere moves the stamp, and the next read rebuilds; an unmoved stamp serves the stored entry.
     */
    public function test_an_edit_is_read_at_the_next_read_by_its_stamp(): void {
        global $DB;
        $accountid = stripefixture::account(['stripe' => ['config' => stripefixture::config()]]);
        stripefixture::settle($accountid);
        $cache = \cache::make('theme_dimensions', accountterms::CACHE);
        $this->assertSame('monthly', accountterms::read([$accountid])[$accountid]['gateways']['stripe']['subscriptioninterval']);

        // The stored entry is what a read serves while the stamp holds: a planted one under the same stamp proves it.
        $planted = $cache->get($accountid);
        $planted['gateways']['stripe']['subscriptioninterval'] = 'yearly';
        $cache->set($accountid, $planted);
        $reads = $DB->perf_get_reads();
        $this->assertSame('yearly', accountterms::read([$accountid])[$accountid]['gateways']['stripe']['subscriptioninterval']);
        $this->assertSame(1, $DB->perf_get_reads() - $reads, 'A warm read is the stamp statement alone.');

        // Another node edits the gateway: core's helper stamps the row, and the next read rebuilds.
        $gateway = $DB->get_record('payment_gateways', ['accountid' => $accountid, 'gateway' => 'stripe']);
        \core_payment\helper::save_payment_gateway((object) ['id' => $gateway->id, 'accountid' => $accountid,
            'gateway' => 'stripe', 'enabled' => 1, 'config' => stripefixture::config(['type' => 'onetime'])]);
        $DB->set_field('payment_gateways', 'timemodified', time() - 30, ['id' => $gateway->id]);
        $reads = $DB->perf_get_reads();
        $this->assertSame('onetime', accountterms::read([$accountid])[$accountid]['gateways']['stripe']['type']);
        $this->assertSame(2, $DB->perf_get_reads() - $reads, 'The stamp statement, then one rebuild.');
        $this->assertSame('onetime', $cache->get($accountid)['gateways']['stripe']['type'], 'The rebuilt entry is stored.');

        // A gateway row added with an older time still moves the stamp, by the count of rows.
        $paypal = stripefixture::account([]);
        \core_payment\helper::save_payment_gateway((object) ['accountid' => $accountid, 'gateway' => 'paypal', 'enabled' => 1]);
        $DB->set_field('payment_gateways', 'timemodified', time() - 300, ['accountid' => $accountid, 'gateway' => 'paypal']);
        $this->assertArrayHasKey('paypal', accountterms::read([$accountid, $paypal])[$accountid]['gateways']);
    }

    /**
     * A change in the same second is served from the rows but not stored, so a second edit in that second is seen.
     */
    public function test_an_unsettled_entry_is_not_stored(): void {
        $accountid = stripefixture::account(['stripe' => ['config' => stripefixture::config()]]);
        $this->assertSame('subscription', accountterms::read([$accountid])[$accountid]['gateways']['stripe']['type']);
        $this->assertFalse(\cache::make('theme_dimensions', accountterms::CACHE)->get($accountid));
        // Control: settled, it is stored.
        stripefixture::settle($accountid);
        accountterms::read([$accountid]);
        $this->assertIsArray(\cache::make('theme_dimensions', accountterms::CACHE)->get($accountid));
    }

    /**
     * The mirror answers what core's own function answers, over every condition core reads.
     */
    public function test_available_mirrors_core(): void {
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $config = stripefixture::config();
        $accounts = [
            'both' => stripefixture::account(['paypal' => [], 'stripe' => ['config' => $config]]),
            'stripe alone' => stripefixture::account(['stripe' => ['config' => $config]]),
            'stripe disabled' => stripefixture::account(['paypal' => [], 'stripe' => ['enabled' => 0, 'config' => $config]]),
            'account disabled' => stripefixture::account(['paypal' => [], 'stripe' => ['config' => $config]], false),
            'no gateway' => stripefixture::account([]),
        ];
        $cases = [];
        foreach ($accounts as $name => $accountid) {
            foreach (['BRL', 'KES', 'XXX'] as $currency) {
                $instanceid = enrol_get_plugin('fee')->add_instance($course, ['cost' => 10, 'currency' => $currency,
                    'customint1' => $accountid, 'roleid' => 5, 'name' => "{$name} {$currency}"]);
                $cases["{$name} {$currency}"] = [$accountid, $currency, (int) $instanceid];
            }
        }
        $check = function (string $when) use ($cases): void {
            $entries = accountterms::read(array_column($cases, 0));
            foreach ($cases as $name => [$accountid, $currency, $instanceid]) {
                $core = \core_payment\helper::get_available_gateways('enrol_fee', 'fee', $instanceid);
                $mirror = array_keys(accountterms::available($entries[$accountid] ?? null, $currency));
                sort($core);
                sort($mirror);
                $this->assertSame($core, $mirror, "{$when}: {$name}");
            }
        };
        $check('both plugins on');
        $this->assertSame(['paypal', 'stripe'], array_keys(accountterms::available(
            accountterms::read([$accounts['both']])[$accounts['both']],
            'BRL'
        )), 'Control: the fixture offers both somewhere.');
        \core\plugininfo\paygw::enable_plugin('paypal', 0);
        $check('PayPal off on the site');
    }

    /**
     * A subscription is the price's only where nothing but Stripe's subscription is offered.
     */
    public function test_a_subscription_needs_stripe_alone(): void {
        $subscription = stripefixture::config();
        $alone = stripefixture::account(['stripe' => ['config' => $subscription]]);
        $withpaypal = stripefixture::account(['stripe' => ['config' => $subscription], 'paypal' => []]);
        $onetime = stripefixture::account(['stripe' => ['config' => stripefixture::config(['type' => 'onetime'])]]);
        $biweekly = stripefixture::config(['subscriptioninterval' => 'biweekly']);
        $unknown = stripefixture::account(['stripe' => ['config' => $biweekly]]);
        $entries = accountterms::read([$alone, $withpaypal, $onetime, $unknown]);
        $this->assertSame('monthly', accountterms::subscription($entries[$alone], 'BRL')['subscriptioninterval'], 'Control.');
        $this->assertNull(accountterms::subscription($entries[$withpaypal], 'BRL'), 'PayPal lets a buyer pay once.');
        $this->assertNull(accountterms::subscription($entries[$onetime], 'BRL'));
        $this->assertSame(
            'monthly',
            accountterms::subscription($entries[$unknown], 'BRL')['subscriptioninterval'] ?? null,
            'An unknown interval is paygw_stripe\'s own default, monthly.'
        );
        // PayPal does not take KES: there, Stripe is alone again.
        $this->assertNotContains('KES', \paygw_paypal\gateway::get_supported_currencies(), 'The premise.');
        $this->assertContains('KES', \paygw_stripe\gateway::get_supported_currencies(), 'The premise.');
        $this->assertNotNull(accountterms::subscription($entries[$withpaypal], 'KES'));
    }

    /**
     * Two rows for one gateway on an account (the schema allows it): the first, as core reads it, decides; a later row
     * never overwrites it, enabled or not.
     */
    public function test_the_first_of_two_rows_for_a_gateway_is_the_one_core_reads(): void {
        global $DB;
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $subscription = stripefixture::config();
        $onetime = stripefixture::config(['type' => 'onetime']);
        // Each account: the first row is the one stripefixture writes, the second is added beside it.
        $cases = [
            'first on, second off' => [['config' => $subscription], ['enabled' => 0, 'config' => $subscription]],
            'first off, second on' => [['enabled' => 0, 'config' => $subscription], ['enabled' => 1, 'config' => $subscription]],
            'first subscription, second one-time' => [['config' => $subscription], ['enabled' => 1, 'config' => $onetime]],
            'first one-time, second subscription' => [['config' => $onetime], ['enabled' => 1, 'config' => $subscription]],
        ];
        $accounts = [];
        $instances = [];
        foreach ($cases as $name => [$first, $second]) {
            $accountid = stripefixture::account(['stripe' => $first]);
            $DB->insert_record('payment_gateways', (object) ['accountid' => $accountid, 'gateway' => 'stripe',
                'enabled' => $second['enabled'] ?? 1, 'config' => $second['config'], 'timecreated' => time(),
                'timemodified' => time()]);
            $this->assertSame(2, $DB->count_records('payment_gateways', ['accountid' => $accountid]), 'The premise.');
            $accounts[$name] = $accountid;
            $instances[$name] = (int) enrol_get_plugin('fee')->add_instance($course, ['cost' => 10, 'currency' => 'BRL',
                'customint1' => $accountid, 'roleid' => 5, 'name' => $name]);
        }
        $entries = accountterms::read(array_values($accounts));
        foreach ($accounts as $name => $accountid) {
            $core = \core_payment\helper::get_available_gateways('enrol_fee', 'fee', $instances[$name]);
            $account = new \core_payment\account($accountid);
            $coretype = json_decode((string) $account->get_gateways()['stripe']->get('config'), true)['type'] ?? null;
            $this->resetDebugging();
            $mirror = accountterms::available($entries[$accountid], 'BRL');
            $this->assertSame(array_values($core), array_keys($mirror), $name);
            if ($core) {
                $this->assertSame($coretype, $mirror['stripe']['type'], "{$name}: the terms are the first row's.");
            }
        }
        // Control: the first-wins answers differ between the cases, so no case passes by accident.
        $this->assertSame([], array_keys(accountterms::available($entries[$accounts['first off, second on']], 'BRL')));
        $this->assertSame(['stripe'], array_keys(accountterms::available($entries[$accounts['first on, second off']], 'BRL')));
        $this->assertSame(
            'onetime',
            accountterms::available($entries[$accounts['first one-time, second subscription']], 'BRL')['stripe']['type']
        );
    }

    /**
     * Another gateway's configuration is never selected: its keys do not reach memory, only Stripe's row carries one.
     * The rows are private to the build, so the statement's text is pinned with the control that Stripe's is read.
     */
    public function test_only_stripes_configuration_is_selected(): void {
        $source = file_get_contents((new \ReflectionClass(accountterms::class))->getFileName());
        $this->assertMatchesRegularExpression('/CASE WHEN g\.gateway = :stripe THEN g\.config ELSE NULL END AS config/', $source);
        $this->assertDoesNotMatchRegularExpression('/^\s*g\.config\s*$/m', $source, 'No bare column.');
        // Control: Stripe's terms still come from its configuration, and a PayPal row with a secret leaves no trace.
        $accountid = stripefixture::account([
            'stripe' => ['config' => stripefixture::config()],
            'paypal' => ['config' => json_encode(['secret' => 'paypal-client-secret'])],
        ]);
        $entry = accountterms::read([$accountid])[$accountid];
        $this->assertSame('subscription', $entry['gateways']['stripe']['type']);
        $this->assertNull($entry['gateways']['paypal']);
        $this->assertStringNotContainsString('paypal-client-secret', serialize($entry));
    }
}
