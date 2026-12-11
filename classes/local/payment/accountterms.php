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
 * Theme Dimensions - The terms of payment accounts, cached for every node
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\payment;

/**
 * What core's payment accounts in hand offer, and the Stripe terms among them, through the MUC cache `paymentterms`.
 *
 * An entry per account: whether the account is enabled, and its enabled gateways, each null except Stripe's, which
 * carries {@see stripeterms::terms()} (null where they cannot be read). The same for every viewer, no person in it, and
 * nothing outside the allowlist: the gateway configuration is read once per edit, by {@see build()}, and only the
 * adapter's answer is kept.
 *
 * Fresh by its stamp, never by a time to live: every read checks the stamps of the accounts in hand with ONE statement
 * (the newest `timemodified` of the account row and of its gateway rows, and how many gateway rows it has, which core's
 * persistents move on every save, the account's enabling and archiving included) and rebuilds, with one more statement
 * for all of them, only an entry that is missing or whose stamp moved. So an edit on one node is read by every node at
 * its next page, a cold node pays one rebuild, and nothing is node-local or left to cron. An entry whose newest change is
 * younger than {@see SETTLE} seconds is served but not stored: two edits in the same second leave the same stamp.
 *
 * The stamp starts with {@see REVISION}, which moves when the rules that build an entry change: every node, through the
 * shared cache alone, then reads the entries stored by older code as stale and rebuilds them, with no purge to run.
 *
 * Nothing is read while paygw_stripe is absent or disabled ({@see stripeterms::enabled()}): the only use of these
 * entries is the Stripe wording, so the budget of a site without it does not move.
 *
 * {@see available()} mirrors {@see \core_payment\helper::get_available_gateways()} over an entry, so the showcase can
 * ask it per course without core's statements per course; the landing page keeps core's own list for the gateways it
 * names ({@see \theme_dimensions\local\landing\pricenotes}). Keep the two in step: accountterms_test compares them.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class accountterms {
    /** @var string The cache definition (db/caches.php). */
    public const CACHE = 'paymentterms';

    /** @var int The revision of what an entry holds; part of the stamp, so a node reads an older entry as stale at once. */
    public const REVISION = 2;

    /** @var int Seconds an entry's newest change must be old before the entry is stored. */
    public const SETTLE = 2;

    /**
     * The entries of these payment accounts, built again where an account or its gateways changed.
     *
     * @param int[] $accountids Payment account ids, as enrol_fee keeps them in customint1; 0 and repeats are skipped.
     * @return array accountid => ['enabled' => bool, 'gateways' => [gateway => terms|null]]; an account that no longer
     *   exists is absent, and so is every account while paygw_stripe is not enabled.
     */
    public static function read(array $accountids): array {
        global $DB;
        $ids = array_values(array_unique(array_filter(array_map('intval', $accountids), static fn(int $id): bool => $id > 0)));
        if (!$ids || !stripeterms::enabled()) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'acc');
        $stamps = $DB->get_records_sql(
            "SELECT a.id, a.timemodified, MAX(g.timemodified) AS gatewaytime, COUNT(g.id) AS gatewaycount
               FROM {payment_accounts} a
          LEFT JOIN {payment_gateways} g ON g.accountid = a.id
              WHERE a.id {$insql}
           GROUP BY a.id, a.timemodified",
            $params
        );
        if (!$stamps) {
            return [];
        }
        $cache = \cache::make('theme_dimensions', self::CACHE);
        $cached = $cache->get_many(array_keys($stamps));
        $entries = [];
        $stale = [];
        foreach ($stamps as $id => $row) {
            $stamp = self::stamp($row);
            $entry = $cached[$id] ?? false;
            if (is_array($entry) && ($entry['stamp'] ?? null) === $stamp['key']) {
                $entries[(int) $id] = $entry;
            } else {
                $stale[(int) $id] = $stamp;
            }
        }
        if ($stale) {
            $built = self::build(array_keys($stale));
            $store = [];
            foreach ($stale as $id => $stamp) {
                $entry = ['stamp' => $stamp['key']] + ($built[$id] ?? ['enabled' => false, 'gateways' => []]);
                $entries[$id] = $entry;
                if ($stamp['newest'] < time() - self::SETTLE) {
                    $store[$id] = $entry;
                }
            }
            if ($store) {
                $cache->set_many($store);
            }
        }
        $answer = [];
        foreach ($entries as $id => $entry) {
            $answer[$id] = ['enabled' => !empty($entry['enabled']), 'gateways' => (array) ($entry['gateways'] ?? [])];
        }
        return $answer;
    }

    /**
     * The gateways core's payment dialogue would offer on an account in a currency, each with what the entry holds.
     *
     * A mirror of {@see \core_payment\helper::get_available_gateways()}: the account enabled, the gateway enabled on it,
     * its plugin enabled on the site, and the currency among those its plugin supports.
     *
     * @param array|null $entry An entry of {@see read()}, null for none.
     * @param string $currency The instance's currency.
     * @return array gateway => terms|null.
     */
    public static function available(?array $entry, string $currency): array {
        if ($entry === null || empty($entry['enabled'])) {
            return [];
        }
        $enabled = \core\plugininfo\paygw::get_enabled_plugins();
        $available = [];
        foreach ($entry['gateways'] as $gateway => $terms) {
            if (!isset($enabled[$gateway])) {
                continue;
            }
            $currencies = component_class_callback('\\paygw_' . $gateway . '\\gateway', 'get_supported_currencies', [], []);
            if (in_array($currency, (array) $currencies, true)) {
                $available[$gateway] = $terms;
            }
        }
        return $available;
    }

    /**
     * The Stripe subscription terms of a price, where the account offers, in its currency, nothing but Stripe and
     * Stripe sells a subscription: the one rule of "per month" on the card, the list row, the dialogue, the landing
     * page's amount and its "Subscribe" button. Any other way to pay there (PayPal, or Stripe one-time or by invoice)
     * lets a buyer pay once, so the price is no subscription's.
     *
     * @param array|null $entry An entry of {@see read()}, null for none.
     * @param string $currency The instance's currency.
     * @return array|null The Stripe terms, null where the price is not a subscription.
     */
    public static function subscription(?array $entry, string $currency): ?array {
        $available = self::available($entry, $currency);
        if (array_keys($available) !== [stripeterms::GATEWAY]) {
            return null;
        }
        $terms = $available[stripeterms::GATEWAY];
        return is_array($terms) && ($terms['type'] ?? null) === stripeterms::TYPE_SUBSCRIPTION ? $terms : null;
    }

    /**
     * An account's stamp: its newest change and how many gateway rows it has.
     *
     * @param \stdClass $row A row of the stamp statement.
     * @return array ['key' => string, 'newest' => int].
     */
    private static function stamp(\stdClass $row): array {
        $account = (int) ($row->timemodified ?? 0);
        $gateway = (int) ($row->gatewaytime ?? 0);
        $count = (int) ($row->gatewaycount ?? 0);
        return ['key' => self::REVISION . ':' . $account . ':' . $gateway . ':' . $count, 'newest' => max($account, $gateway)];
    }

    /**
     * Build the entries of these accounts from core's records, in one statement.
     *
     * A disabled gateway is left out, as core leaves it out; only Stripe's configuration is read (the statement selects
     * `config` for Stripe's rows alone, so no other gateway's keys reach memory), and only through the adapter. Where an
     * account has two rows for one gateway (nothing in the schema forbids it) no row is picked: core's
     * {@see \core_payment\account::get_gateways()} reads whichever the database returns first, with no ORDER BY, so the
     * gateway is listed (when any of its rows is enabled) with no terms, and the subscription rule states nothing.
     *
     * @param int[] $ids Account ids.
     * @return array accountid => ['enabled' => bool, 'gateways' => [gateway => terms|null]].
     */
    private static function build(array $ids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'acc');
        // An array, not a recordset: the accounts in hand are few, and PostgreSQL spends three statements on a cursor.
        // The first column is unique per row: the gateway's id, or the account's negated where it has no gateway.
        $rows = $DB->get_records_sql(
            "SELECT COALESCE(g.id, -a.id) AS rowkey, a.id AS accountid, a.enabled, g.gateway, g.enabled AS gatewayenabled,
                    CASE WHEN g.gateway = :stripe THEN g.config ELSE NULL END AS config
               FROM {payment_accounts} a
          LEFT JOIN {payment_gateways} g ON g.accountid = a.id
              WHERE a.id {$insql}
           ORDER BY a.id, g.id",
            $params + ['stripe' => stripeterms::GATEWAY]
        );
        $entries = [];
        $bygateway = [];
        foreach ($rows as $row) {
            $id = (int) $row->accountid;
            $entries[$id] = $entries[$id] ?? ['enabled' => !empty($row->enabled), 'gateways' => []];
            $gateway = (string) ($row->gateway ?? '');
            if (preg_match('/^[a-z][a-z0-9_]*$/', $gateway) === 1) {
                $bygateway[$id][$gateway][] = $row;
            }
        }
        foreach ($bygateway as $id => $gateways) {
            foreach ($gateways as $gateway => $list) {
                $enabled = array_filter($list, static fn(\stdClass $row): bool => !empty($row->gatewayenabled));
                if (!$enabled) {
                    continue;
                }
                // Two rows for one gateway (nothing in the schema forbids it): core reads an unordered first one, so
                // which is unknowable here; the gateway is listed with no terms, and no period or subscription is stated.
                $row = reset($enabled);
                $entries[$id]['gateways'][$gateway] = $gateway === stripeterms::GATEWAY && count($list) === 1
                    ? stripeterms::terms($row->config === null ? null : (string) $row->config)
                    : null;
            }
        }
        return $entries;
    }
}
