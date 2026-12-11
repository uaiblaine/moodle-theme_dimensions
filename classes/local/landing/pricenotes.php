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

/**
 * What the landing page says about the price of one paid way in, from facts core and the instance hold.
 *
 * The amount is the cost the resolver settled ({@see resolver}, whose instance rule is the showcase's
 * {@see price::cost()}), formatted by core's payment helper as core's own enrolment page formats it. The notes are
 * never typed: the access period is the instance's enrolperiod; the gateways are those core's payment dialogue would
 * list for the instance ({@see \core_payment\helper::get_available_gateways()}: enabled on the instance's payment
 * account and supporting its currency), named as that dialogue names them; and the surcharge note says only that one of
 * them carries a surcharge, never a total, which is the gateway's to compute. Nothing here drives a charge: core
 * reads the cost again on the server when the payment is made.
 *
 * The amount and the "From" of several prices mirror the showcase card's ({@see price::fact()},
 * {@see price::tiles()}): keep the two in step.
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
     * @param \core\context\course $context The course context.
     * @return array ['amount' => plain, 'description' => plain|null, 'access' => plain|null, 'gateways' => plain|null,
     *   'surcharge' => bool, 'hasnotes' => bool]; every text in its plain spelling, for a double stash.
     */
    public static function export(method $method, \core\context\course $context): array {
        $instance = $method->instance;
        [$names, $surcharge] = self::gateways($instance);
        $access = self::access((int) ($instance->enrolperiod ?? 0));
        $gateways = $names ? get_string('landing_price_gateways', self::COMPONENT, self::join($names)) : null;
        return [
            'amount' => \core_payment\helper::get_cost_as_string((float) $method->cost, (string) $method->currency),
            'description' => self::description($instance, $context),
            'access' => $access,
            'gateways' => $gateways,
            'surcharge' => $surcharge,
            'hasnotes' => $access !== null || $gateways !== null || $surcharge,
        ];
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
        return $fact['from'] ? get_string('category_price_fromamount', self::COMPONENT, $amount) : $amount;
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
     * @param \stdClass $instance The {enrol} record.
     * @return array Two values: the gateways' names as the dialogue spells them (plain), and whether one has a surcharge.
     */
    public static function gateways(\stdClass $instance): array {
        if ($instance->enrol !== 'fee') {
            return [[], false];
        }
        $names = [];
        $surcharge = false;
        foreach (\core_payment\helper::get_available_gateways('enrol_fee', 'fee', (int) $instance->id) as $gateway) {
            $names[] = get_string('gatewayname', 'paygw_' . $gateway);
            $surcharge = $surcharge || \core_payment\helper::get_gateway_surcharge($gateway) > 0;
        }
        return [$names, $surcharge];
    }

    /**
     * The instance's own description (enrol_fee's "Instance description", customchar1), plain, or null.
     *
     * enrol_fee shows it on the enrolment methods page through format_string(); a course editor holding enrol/fee:config
     * writes it, so it is read here the same way, in its plain spelling for the template's double stash.
     *
     * @param \stdClass $instance The {enrol} record.
     * @param \core\context\course $context The course context.
     * @return string|null
     */
    private static function description(\stdClass $instance, \core\context\course $context): ?string {
        if ($instance->enrol !== 'fee') {
            return null;
        }
        $text = trim((string) ($instance->customchar1 ?? ''));
        if ($text === '') {
            return null;
        }
        $plain = trim(format_string($text, true, ['context' => $context, 'escape' => false]));
        return $plain === '' ? null : $plain;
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
