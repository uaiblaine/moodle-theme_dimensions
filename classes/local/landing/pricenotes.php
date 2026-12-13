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
 * Theme Dimensions - The landing page's price block for one paid enrolment instance
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use theme_dimensions\local\category\price;
use theme_dimensions\local\payment\accountterms;
use theme_dimensions\local\payment\stripeterms;
use theme_dimensions\local\payment\wording;

/**
 * What the landing page says about the price of one paid way in, from facts core and the instance hold.
 *
 * The amount is the cost the resolver settled ({@see resolver}, whose instance rule is the showcase's
 * {@see price::cost()}), formatted by core's payment helper as core's own enrolment page formats it. The notes are
 * never typed: the access period is the instance's enrolperiod; the gateways are those core's payment dialogue would
 * list for the instance ({@see \core_payment\helper::get_available_gateways()}: enabled on the instance's payment
 * account and supporting its currency), named as that dialogue names them; and the surcharge note says only that one of
 * them carries a surcharge, never a total, which is the gateway's to compute. Nothing here drives a charge: core
 * reads the cost again on the server when the payment is made. The instance's own description (enrol_fee's
 * "Instance description") is never shown: core documents it as internal to the enrolment methods page.
 *
 * The amount and the "From" of several prices mirror the showcase card's ({@see price::fact()},
 * {@see price::tiles()}): keep the two in step.
 *
 * Stripe's terms (P4 of docs/paid-showcase) come from the account's cached entry ({@see accountterms}, through the
 * adapter {@see stripeterms}): the period after the amount and "Subscribe" on the button where core's list offers
 * Stripe alone and Stripe sells a subscription (the card's rule, {@see accountterms::subscription()}, read over core's
 * list rather than the entry's, which can list a gateway core no longer offers until its stamp moves); and, where core's
 * list holds Stripe, its notes (the first period free, taxes, discount codes, invoice), each naming Stripe when another
 * gateway is offered beside it ({@see wording::notes()}). The gateways named are still core's own list: the cache does
 * not replace {@see \core_payment\helper::get_available_gateways()} here, it only answers what Stripe's configuration
 * means. Anchored billing is not worded ({@see stripeterms}).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pricenotes {
    /** @var string The component of the strings. */
    private const COMPONENT = 'theme_dimensions';

    /**
     * The price block of one paid way in.
     *
     * @param method $method An enrol_fee method, or an enrol_paypal fallback carrying its cost.
     * @return array ['amount' => plain, 'hasperiod' => bool, 'period' => plain, 'subscription' => bool,
     *   'access' => plain|null, 'gateways' => plain|null, 'surcharge' => bool, 'terms' => plain[], 'hasnotes' => bool];
     *   every text in its plain spelling, for a double stash.
     */
    public static function export(method $method): array {
        $instance = $method->instance;
        [$names, $surcharge, $keys] = self::gateways($instance);
        $access = self::access((int) ($instance->enrolperiod ?? 0));
        $gateways = $names ? get_string('landing_price_gateways', self::COMPONENT, self::join($names)) : null;
        [$subscription, $stripe] = self::stripe($instance, $keys);
        $period = $subscription !== null ? wording::period($subscription) : null;
        $terms = $stripe !== null ? wording::notes($stripe, count($keys) > 1) : [];
        return [
            'amount' => \core_payment\helper::get_cost_as_string((float) $method->cost, (string) $method->currency),
            'hasperiod' => $period !== null,
            'period' => (string) $period,
            'subscription' => $subscription !== null,
            'access' => $access,
            'gateways' => $gateways,
            'surcharge' => $surcharge,
            'terms' => $terms,
            'hasnotes' => $access !== null || $gateways !== null || $surcharge || $terms,
        ];
    }

    /**
     * The Stripe terms of an enrol_fee instance: its subscription, and the terms of Stripe where core's list holds it.
     *
     * The subscription is read off core's list, which already holds only gateways that take the instance's currency:
     * Stripe alone there, selling a subscription. The account's entry answers only what Stripe's configuration means.
     *
     * @param \stdClass $instance The {enrol} record.
     * @param string[] $gateways The gateways core's list offers for the instance ({@see gateways()}).
     * @return array Two values: the subscription terms where the amount is a subscription's only, else null; and
     *   Stripe's terms where core's list holds Stripe and they can be read, else null.
     */
    private static function stripe(\stdClass $instance, array $gateways): array {
        $accountid = $instance->enrol === 'fee' ? (int) ($instance->customint1 ?? 0) : 0;
        $entry = accountterms::read([$accountid])[$accountid] ?? null;
        if ($entry === null) {
            return [null, null];
        }
        $stripe = in_array(stripeterms::GATEWAY, $gateways, true) ? ($entry['gateways'][stripeterms::GATEWAY] ?? null) : null;
        $stripe = is_array($stripe) ? $stripe : null;
        $subscription = $gateways === [stripeterms::GATEWAY] && ($stripe['type'] ?? null) === stripeterms::TYPE_SUBSCRIPTION;
        return [$subscription ? $stripe : null, $stripe];
    }

    /**
     * The one amount of several paid ways in: the lowest, with "From" when their costs differ.
     *
     * The showcase card's rule over the same instances ({@see price::fact()}): one currency, enrol_fee's default when an
     * instance is in it, never converted.
     *
     * @param method[] $methods The paid ways in, each an enrol_fee or enrol_paypal instance.
     * @return string|null The plain amount, or null where none states a price.
     */
    public static function lowest(array $methods): ?string {
        $instances = array_map(fn(method $method): \stdClass => $method->instance, $methods);
        $fact = price::fact($instances, [], price::default_costs(), price::site_currency(), time());
        if ($fact === null) {
            return null;
        }
        $amount = \core_payment\helper::get_cost_as_string((float) $fact['cost'], (string) $fact['currency']);
        $fact['subscription'] = price::subscriptions([$fact])[0] ?? null;
        return wording::amount(
            $fact['from'] ? get_string('category_price_fromamount', self::COMPONENT, $amount) : $amount,
            price::period($fact)
        );
    }

    /**
     * The access period a payment buys: the instance's enrolperiod, which both plugins start at the payment.
     *
     * Whole days, as the showcase's dialogue counts them ({@see price::tiles()}); none under a day.
     *
     * @param int $enrolperiod The instance's enrolperiod, in seconds.
     * @return string|null The plain note, or null where the enrolment has no end.
     */
    public static function access(int $enrolperiod): ?string {
        $days = intdiv(max(0, $enrolperiod), DAYSECS);
        if ($days < 1) {
            return null;
        }
        return $days === 1
            ? get_string('landing_price_accessday', self::COMPONENT)
            : get_string('landing_price_accessdays', self::COMPONENT, $days);
    }

    /**
     * The gateways core's payment dialogue would offer for an enrol_fee instance, and whether any adds a surcharge.
     *
     * Core's own list ({@see \core_payment\helper::get_available_gateways()}), so a gateway disabled on the account, a
     * gateway plugin disabled on the site and one that does not take the instance's currency are never named. An
     * enrol_paypal instance pays through PayPal's own form, outside core's payment accounts: it is named nothing here.
     *
     * Core reads the instance's row again and builds its payable from it with no check ({@see core_can_read()}): a row
     * it cannot read names no gateway, and the price above is still stated. The landing page reaches visitors, so its
     * answer to a broken row is never an error page.
     *
     * @param \stdClass $instance The {enrol} record.
     * @return array Three values: the gateways' names as the dialogue spells them (plain), whether one has a surcharge,
     *   and the gateways' plugin names.
     */
    public static function gateways(\stdClass $instance): array {
        if ($instance->enrol !== 'fee' || !self::core_can_read($instance)) {
            return [[], false, []];
        }
        $names = [];
        $surcharge = false;
        $keys = [];
        try {
            foreach (\core_payment\helper::get_available_gateways('enrol_fee', 'fee', (int) $instance->id) as $gateway) {
                $names[] = get_string('gatewayname', 'paygw_' . $gateway);
                $surcharge = $surcharge || \core_payment\helper::get_gateway_surcharge($gateway) > 0;
                $keys[] = (string) $gateway;
            }
        } catch (\dml_missing_record_exception | \TypeError $e) {
            // The row changed after the checks above read it: core read it again. Unexpected, so a developer hears of it.
            debugging('The payment gateways of enrol instance ' . (int) $instance->id . ' could not be read: '
                . get_class($e), DEBUG_DEVELOPER);
            return [[], false, []];
        }
        return [$names, $surcharge, $keys];
    }

    /**
     * Whether core can build the payable of an enrol_fee instance and read its account.
     *
     * {@see \enrol_fee\payment\service_provider::get_payable()} hands the raw row to
     * {@see \core_payment\local\entities\payable}, whose float, string and int parameters take no null and no empty
     * cost (a TypeError), and core then reads the account with MUST_EXIST (a dml_missing_record_exception). Both happen:
     * core deletes an account no payment used without asking the enrolment methods, a restore copies the account id
     * raw, and an instance added in code may carry no cost of its own, its price being the plugin's default.
     *
     * @param \stdClass $instance The {enrol} record of an enrol_fee instance.
     * @return bool Whether core's list can be asked for it.
     */
    private static function core_can_read(\stdClass $instance): bool {
        if (!is_numeric($instance->cost ?? null) || !is_string($instance->currency ?? null)) {
            return false;
        }
        $accountid = (int) ($instance->customint1 ?? 0);
        return $accountid > 0 && \core_payment\account::record_exists($accountid);
    }

    /**
     * Names joined as a sentence: "A", "A or B", "A, B or C".
     *
     * @param string[] $names The names.
     * @return string
     */
    private static function join(array $names): string {
        if (count($names) === 1) {
            return $names[0];
        }
        $last = array_pop($names);
        return get_string('landing_price_gatewaylist', self::COMPONENT, (object) [
            'list' => implode(', ', $names),
            'last' => $last,
        ]);
    }
}
