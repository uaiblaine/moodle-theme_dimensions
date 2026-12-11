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
 * Theme Dimensions - The words of a payment's terms
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\payment;

/**
 * What the card, the course dialogue and the landing page say about the terms of a Stripe gateway ({@see stripeterms}).
 *
 * Every text is plain, for a double stash or a string parameter; every key is a literal. A term that cannot be worded
 * (a unit outside the vocabulary, which the adapter never lets through) is said nothing about.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class wording {
    /** @var string The component of the strings. */
    private const COMPONENT = 'theme_dimensions';

    /**
     * The period after a subscription's amount: "per month", "every 3 months".
     *
     * @param array $terms Stripe terms ({@see stripeterms::terms()}).
     * @return string|null Null where the terms are not a subscription's.
     */
    public static function period(array $terms): ?string {
        $unitcount = stripeterms::unit_count($terms);
        if ($unitcount === null) {
            return null;
        }
        [$unit, $count] = $unitcount;
        if ($count === 1) {
            return match ($unit) {
                'day' => get_string('payment_period_day', self::COMPONENT),
                'week' => get_string('payment_period_week', self::COMPONENT),
                'month' => get_string('payment_period_month', self::COMPONENT),
                'year' => get_string('payment_period_year', self::COMPONENT),
                default => null,
            };
        }
        return match ($unit) {
            'day' => get_string('payment_period_days', self::COMPONENT, $count),
            'week' => get_string('payment_period_weeks', self::COMPONENT, $count),
            'month' => get_string('payment_period_months', self::COMPONENT, $count),
            'year' => get_string('payment_period_years', self::COMPONENT, $count),
            default => null,
        };
    }

    /**
     * The first period free, in the interval's own word: "First month free", "First 3 months free".
     *
     * @param array $terms Stripe terms.
     * @return string|null Null unless a subscription gives its first period free.
     */
    public static function first_free(array $terms): ?string {
        $unitcount = stripeterms::unit_count($terms);
        if ($unitcount === null || ($terms['firstintervalfree'] ?? false) !== true) {
            return null;
        }
        [$unit, $count] = $unitcount;
        if ($count === 1) {
            return match ($unit) {
                'day' => get_string('payment_firstfree_day', self::COMPONENT),
                'week' => get_string('payment_firstfree_week', self::COMPONENT),
                'month' => get_string('payment_firstfree_month', self::COMPONENT),
                'year' => get_string('payment_firstfree_year', self::COMPONENT),
                default => null,
            };
        }
        return match ($unit) {
            'day' => get_string('payment_firstfree_days', self::COMPONENT, $count),
            'week' => get_string('payment_firstfree_weeks', self::COMPONENT, $count),
            'month' => get_string('payment_firstfree_months', self::COMPONENT, $count),
            'year' => get_string('payment_firstfree_years', self::COMPONENT, $count),
            default => null,
        };
    }

    /**
     * The landing page's notes of a Stripe gateway's terms.
     *
     * In order: the billing period (only beside another way to pay, since a subscription-only price carries its period
     * after the amount), the first period free, the taxes where Stripe states a behaviour, discount codes, payment by
     * invoice. Beside another way to pay, each note names Stripe as the gateway it belongs to.
     *
     * @param array $terms Stripe terms.
     * @param bool $mixed Whether the instance can also be paid through another gateway.
     * @return string[] Plain notes.
     */
    public static function notes(array $terms, bool $mixed): array {
        $notes = [];
        $period = self::period($terms);
        if ($mixed && $period !== null) {
            $notes[] = get_string('payment_billing', self::COMPONENT, $period);
        }
        $free = self::first_free($terms);
        if ($free !== null) {
            $notes[] = $free;
        }
        $tax = $terms['defaulttaxbehavior'] ?? null;
        if ($tax === 'inclusive') {
            $notes[] = get_string('payment_taxinclusive', self::COMPONENT);
        } else if ($tax === 'exclusive') {
            $notes[] = get_string('payment_taxexclusive', self::COMPONENT);
        }
        $type = $terms['type'] ?? null;
        $codes = $type === stripeterms::TYPE_INVOICE ? 'invoicepromotioncodes' : 'allowpromotioncodes';
        if (($terms[$codes] ?? false) === true) {
            $notes[] = get_string('payment_promotioncodes', self::COMPONENT);
        }
        if ($type === stripeterms::TYPE_INVOICE) {
            $notes[] = get_string('payment_invoice', self::COMPONENT);
        }
        if (!$mixed) {
            return $notes;
        }
        $gateway = get_string('gatewayname', 'paygw_' . stripeterms::GATEWAY);
        return array_map(static fn(string $note): string => get_string(
            'payment_ongateway',
            self::COMPONENT,
            (object) ['fact' => $note, 'gateway' => $gateway]
        ), $notes);
    }

    /**
     * An amount followed by its period, as one plain string: the dialogue's tile and the phone bar.
     *
     * @param string $amount The amount (or "From {amount}").
     * @param string|null $period The period, null for none.
     * @return string
     */
    public static function amount(string $amount, ?string $period): string {
        if ($period === null) {
            return $amount;
        }
        return get_string('payment_amountperiod', self::COMPONENT, (object) ['amount' => $amount, 'period' => $period]);
    }
}
