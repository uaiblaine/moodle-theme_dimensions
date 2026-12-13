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
 * Theme Dimensions - The display terms of a paygw_stripe gateway, read from its stored configuration
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\payment;

/**
 * The theme's only reader of paygw_stripe: what a Stripe gateway of a payment account says about the meaning of a price.
 *
 * paygw_stripe keeps its settings per payment account, in the `config` JSON of core's {payment_gateways} row, beside
 * its API keys. This adapter answers an ALLOWLIST of display facts from that JSON, each checked against its vocabulary
 * (the options of paygw_stripe's own gateway form, `classes/gateway.php`):
 *
 * - `type`: onetime, subscription or invoice. Missing or unknown, the gateway has no terms at all, so every caller
 *   falls back to the plain one-time wording, never a wrong period. This is the ONE known disagreement with
 *   paygw_stripe: its `pay.php` sends any type other than missing or `onetime` to the subscription service, so an
 *   unknown type would be charged monthly; the adapter cannot tell a typo from a type a later release adds, so it
 *   states nothing;
 * - for a subscription, `subscriptioninterval` (daily, weekly, monthly, every3months, every6months, yearly, custom) and,
 *   for custom, `customsubscriptioninterval` (day, week, month, year) with `customsubscriptionintervalcount` (an integer
 *   from 1 to its unit's three years, {@see MAX_COUNTS}). A subscription whose interval is missing or unknown is
 *   MONTHLY, once: the default arm of paygw_stripe's `get_subscription_config_price_details()`, the period the gateway
 *   charges. A custom interval has
 *   no default there (the unit and count go to Stripe as stored), so one whose unit or count does not read has no
 *   terms;
 * - `firstintervalfree` (a subscription's first period free);
 * - `defaulttaxbehavior` (inclusive or exclusive), held only while the gateway's `enableautomatictax` is on: paygw_stripe
 *   sends the behaviour to Stripe only then, so with automatic tax off the price is charged as it is and saying "taxes
 *   not included" would be false. `enableautomatictax` is read for that condition alone and never kept;
 * - `allowpromotioncodes` (one-time and subscription) and `invoicepromotioncodes` (invoice), whichever the type uses.
 *
 * A secondary fact that is missing or outside its vocabulary is left out (not stated), never guessed. Nothing else of
 * the configuration is read into the result: never `apikey`, `secretkey`, the payment method configuration, the bank
 * country, the webhook secrets ({paygw_stripe_webhooks}, never read) or any key a later release adds. The result is
 * cached for every reader ({@see accountterms}), so this allowlist is the whole of what the theme keeps.
 *
 * Anchored billing (`anchorbilling`) is not worded: it moves the first charge to a calendar anchor and leaves the
 * amount and the period as they are. With a first period free, paygw_stripe then gives the time up to the anchor for
 * free instead of a whole period; the theme still says "first month free" there.
 *
 * This class is swapped for a hook paygw_stripe answers once the gateway joins the fleet standard (the design record's
 * Q8): keep every read of the gateway's configuration here, and nowhere else.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class stripeterms {
    /** @var string The gateway's plugin name, as core's {payment_gateways}.gateway spells it. */
    public const GATEWAY = 'stripe';

    /** @var string A one-time payment. */
    public const TYPE_ONETIME = 'onetime';

    /** @var string A recurring payment. */
    public const TYPE_SUBSCRIPTION = 'subscription';

    /** @var string An invoice sent to the buyer. */
    public const TYPE_INVOICE = 'invoice';

    /** @var string[] The payment types of paygw_stripe's form. */
    public const TYPES = [self::TYPE_ONETIME, self::TYPE_SUBSCRIPTION, self::TYPE_INVOICE];

    /** @var string The interval whose unit and count are the two custom keys. */
    public const INTERVAL_CUSTOM = 'custom';

    /** @var array The named intervals of paygw_stripe's form: interval => [unit, count], as its subscription service maps them. */
    public const INTERVALS = [
        'daily' => ['day', 1],
        'weekly' => ['week', 1],
        'monthly' => ['month', 1],
        'every3months' => ['month', 3],
        'every6months' => ['month', 6],
        'yearly' => ['year', 1],
    ];

    /** @var array The period of a subscription whose interval is missing or unknown: paygw_stripe's own default arm. */
    private const DEFAULT_PERIOD = ['subscriptioninterval' => 'monthly'];

    /** @var string[] The units of a custom interval. */
    public const UNITS = ['day', 'week', 'month', 'year'];

    /** @var array The longest custom count read per unit: Stripe's own ceiling, three years in each unit. */
    public const MAX_COUNTS = ['day' => 1095, 'week' => 156, 'month' => 36, 'year' => 3];

    /** @var string[] The tax behaviours of paygw_stripe's form. */
    public const TAXES = ['inclusive', 'exclusive'];

    /** @var string[] Every key the terms may hold: the allowlist. */
    public const ALLOWED = [
        'type',
        'subscriptioninterval',
        'customsubscriptioninterval',
        'customsubscriptionintervalcount',
        'firstintervalfree',
        'defaulttaxbehavior',
        'allowpromotioncodes',
        'invoicepromotioncodes',
    ];

    /** @var int The deepest JSON read; paygw_stripe's configuration is one flat object. */
    private const DEPTH = 16;

    /**
     * Whether paygw_stripe is present and enabled on the site: until it is, no terms are read anywhere.
     *
     * The two cheap facts first (the site's enabled list in $CFG, the code on disk), so a site without the gateway
     * runs no statement; then core's own list of enabled gateways, which also requires the plugin installed.
     *
     * @return bool
     */
    public static function enabled(): bool {
        global $CFG;
        $order = ',' . (string) ($CFG->paygw_plugins_sortorder ?? '') . ',';
        if (strpos($order, ',' . self::GATEWAY . ',') === false) {
            return false;
        }
        if (\core_component::get_component_directory('paygw_' . self::GATEWAY) === null) {
            return false;
        }
        return array_key_exists(self::GATEWAY, \core\plugininfo\paygw::get_enabled_plugins());
    }

    /**
     * The display terms of one Stripe gateway, from its stored configuration.
     *
     * @param string|null $config The gateway row's `config`, JSON as core's payment helper stores it.
     * @return array|null The allowlisted keys that read as their vocabulary ({@see ALLOWED}), `type` always among them;
     *   null where the type, or a subscription's period, cannot be read: no terms, the plain wording.
     */
    public static function terms(?string $config): ?array {
        if ($config === null || $config === '') {
            return null;
        }
        try {
            $data = json_decode($config, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return null;
        }
        if (!is_array($data)) {
            return null;
        }
        $type = $data['type'] ?? null;
        if (!is_string($type) || !in_array($type, self::TYPES, true)) {
            return null;
        }
        $terms = ['type' => $type];
        if ($type === self::TYPE_SUBSCRIPTION) {
            $period = self::period($data);
            if ($period === null) {
                return null;
            }
            $terms += $period;
            $free = self::flag($data['firstintervalfree'] ?? null);
            if ($free !== null) {
                $terms['firstintervalfree'] = $free;
            }
        }
        $tax = $data['defaulttaxbehavior'] ?? null;
        if (self::flag($data['enableautomatictax'] ?? null) === true && is_string($tax) && in_array($tax, self::TAXES, true)) {
            $terms['defaulttaxbehavior'] = $tax;
        }
        $promotion = $type === self::TYPE_INVOICE ? 'invoicepromotioncodes' : 'allowpromotioncodes';
        $codes = self::flag($data[$promotion] ?? null);
        if ($codes !== null) {
            $terms[$promotion] = $codes;
        }
        return $terms;
    }

    /**
     * The unit and count of a subscription's period, as paygw_stripe's subscription service builds Stripe's price.
     *
     * @param array $terms Terms of {@see terms()} with the subscription keys.
     * @return array|null [unit, count], null where the terms are not a subscription's.
     */
    public static function unit_count(array $terms): ?array {
        if (($terms['type'] ?? null) !== self::TYPE_SUBSCRIPTION) {
            return null;
        }
        $interval = $terms['subscriptioninterval'] ?? null;
        if ($interval === self::INTERVAL_CUSTOM) {
            return [(string) $terms['customsubscriptioninterval'], (int) $terms['customsubscriptionintervalcount']];
        }
        return self::INTERVALS[$interval] ?? null;
    }

    /**
     * A subscription's period keys, each in its vocabulary.
     *
     * @param array $data The decoded configuration.
     * @return array|null The period keys, null where they do not read as a period.
     */
    private static function period(array $data): ?array {
        $interval = $data['subscriptioninterval'] ?? null;
        if (!is_string($interval)) {
            return self::DEFAULT_PERIOD;
        }
        if (isset(self::INTERVALS[$interval])) {
            return ['subscriptioninterval' => $interval];
        }
        if ($interval !== self::INTERVAL_CUSTOM) {
            return self::DEFAULT_PERIOD;
        }
        $unit = $data['customsubscriptioninterval'] ?? null;
        if (!is_string($unit) || !in_array($unit, self::UNITS, true)) {
            return null;
        }
        $count = self::count($data['customsubscriptionintervalcount'] ?? null, self::MAX_COUNTS[$unit]);
        if ($count === null) {
            return null;
        }
        return [
            'subscriptioninterval' => $interval,
            'customsubscriptioninterval' => $unit,
            'customsubscriptionintervalcount' => $count,
        ];
    }

    /**
     * A custom count: a whole number from 1 to its unit's ceiling ({@see MAX_COUNTS}), as the form's integer or its digits.
     *
     * @param mixed $value The stored value.
     * @param int $max The unit's ceiling.
     * @return int|null
     */
    private static function count($value, int $max): ?int {
        if (is_string($value) && preg_match('/^[0-9]{1,4}$/', $value) === 1) {
            $value = (int) $value;
        }
        if (!is_int($value) || $value < 1 || $value > $max) {
            return null;
        }
        return $value;
    }

    /**
     * A checkbox as the form stores it: '1' or '0', 1 or 0, true or false.
     *
     * @param mixed $value The stored value.
     * @return bool|null Null for anything else.
     */
    private static function flag($value): ?bool {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }
        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }
        return null;
    }
}
