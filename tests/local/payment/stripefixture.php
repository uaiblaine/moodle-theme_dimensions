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
 * Theme Dimensions - Shared helpers of the tests that read paygw_stripe's terms
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\payment;

/**
 * A Stripe gateway configuration carrying its keys, and payment accounts written through core's payment helper.
 *
 * Not a test case (no _test suffix, so PHPUnit never collects it); the test classes require_once this file.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class stripefixture {
    /** @var string A publishable key, as paygw_stripe's form stores it. */
    public const APIKEY = 'pk_test_51SecretPublishableKey0000';

    /** @var string A secret key, as paygw_stripe's form stores it. */
    public const SECRETKEY = 'sk_test_51SecretSecretKey00000000';

    /**
     * A gateway configuration as paygw_stripe's form saves it: every key it writes, the two keys included.
     *
     * @param array $over Keys over the defaults (a monthly subscription, first month free, automatic tax inclusive,
     *   discount codes allowed).
     * @return string The JSON core stores.
     */
    public static function config(array $over = []): string {
        return json_encode($over + [
            'apikey' => self::APIKEY,
            'secretkey' => self::SECRETKEY,
            'paymentmethodconfiguration' => 'pmc_1SecretConfiguration',
            'allowpromotioncodes' => '1',
            'enableautomatictax' => '1',
            'defaulttaxbehavior' => 'inclusive',
            'collectbillingaddress' => '0',
            'type' => 'subscription',
            'invoicepromotioncodes' => '0',
            'invoicebankcountry' => 'DE',
            'invoicecreation' => '0',
            'subscriptioninterval' => 'monthly',
            'customsubscriptioninterval' => 'month',
            'customsubscriptionintervalcount' => 1,
            'anchorbilling' => '0',
            'firstintervalfree' => '1',
            'webhooksecret' => 'whsec_SecretWebhook000',
        ]);
    }

    /**
     * A payment account with these gateways, each through core's helper.
     *
     * @param array $gateways gateway => ['enabled' => int, 'config' => string|null].
     * @param bool $enabled Whether the account is enabled.
     * @return int The account id.
     */
    public static function account(array $gateways, bool $enabled = true): int {
        $account = \core_payment\helper::save_payment_account((object) ['name' => 'Account', 'idnumber' => '',
            'contextid' => \core\context\system::instance()->id, 'enabled' => (int) $enabled]);
        foreach ($gateways as $gateway => $data) {
            \core_payment\helper::save_payment_gateway((object) [
                'accountid' => $account->get('id'),
                'gateway' => $gateway,
                'enabled' => $data['enabled'] ?? 1,
                'config' => $data['config'] ?? null,
            ]);
        }
        return (int) $account->get('id');
    }

    /**
     * Move an account's stamp into the past, as an edit made a while ago, so its entry is stored.
     *
     * @param int $accountid The account.
     * @param int $ago Seconds ago.
     */
    public static function settle(int $accountid, int $ago = 60): void {
        global $DB;
        $DB->set_field('payment_accounts', 'timemodified', time() - $ago, ['id' => $accountid]);
        $DB->set_field('payment_gateways', 'timemodified', time() - $ago, ['accountid' => $accountid]);
    }
}
