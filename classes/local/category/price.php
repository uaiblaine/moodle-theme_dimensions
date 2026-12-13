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
 * Theme Dimensions - The price a showcase card states for one course and viewer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\category;

use theme_dimensions\local\payment\accountterms;
use theme_dimensions\local\payment\stripeterms;
use theme_dimensions\local\payment\wording;

/**
 * One price fact per course and viewer, from the enrolment instances the classifier already read.
 *
 * The rule, the one place it is written:
 *
 * - **The paid ways in** of a course for a viewer are its enabled enrol_fee and enrol_paypal instances whose cost, the
 *   instance's own or else the plugin's default ({@see cost()}), is above zero, whose own currency is a three-letter
 *   code, whose enrolment window has not ended, and on which the viewer holds no {user_enrolments} row of any status.
 *   A window that opens later counts only while no paid way is open now: a course whose paid ways all open later
 *   states their price (and, as before, no main action), one with a paid way open now states the open ones alone, as
 *   the landing page does. That is
 *   what the landing page's {@see \theme_dimensions\local\landing\resolver} asks of the same two plugins
 *   (payable_cost() and instance_cost(), which read {@see cost()} itself), with the window's start left out. The landing
 *   page's amount and "From" ({@see \theme_dimensions\local\landing\pricenotes}) are this class's: keep them in step.
 * - **One amount** ({@see fact()}): the instances in one currency only, never converted - enrol_fee's default
 *   currency when any instance is in it, else the currency of the first instance in the course's own order of
 *   methods - and the lowest cost among them, flagged "from" when their costs differ.
 * - **Only while enrolment is the viewer's next step**: the classifier computes it in its no-relationship branch
 *   alone, so an enrolled, scheduled, pending, waitlisted, locked, suspended or ended viewer is stated no price; the
 *   card adds the viewer who may walk in without enrolling and the event already held
 *   ({@see \theme_dimensions\output\category_card}).
 * - **Free** ({@see shown()}): a course with a free way in for the viewer (guest access with no password, or a method
 *   of another plugin that would take them now) says "Free" and never its price, the free way winning, and says it only
 *   when the page's population, as this viewer sees it, holds a course whose card states a price
 *   ({@see \theme_dimensions\local\category\population}): a course the viewer cannot see never changes the word.
 *
 * - **Per period** ({@see subscriptions()}): the amount's own instance, when its payment account offers, in its
 *   currency, nothing but a Stripe subscription ({@see accountterms::subscription()}), is followed by the period ("per
 *   month"). Any other way to pay there lets a buyer pay once, so the amount is then stated plain.
 *
 * The price never drives a charge: core reads the cost again on the server when the payment is made
 * (\enrol_fee\payment\service_provider::get_payable()), so a stale card can mislead and never undercharge.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class price {
    /** @var string The component of the strings. */
    private const COMPONENT = 'theme_dimensions';

    /** @var string[] The enrol plugins that sell a place. */
    public const PLUGINS = ['fee', 'paypal'];

    /**
     * @var int The most courses of a category with a paid method {@see population} looks at, outside what it has
     *   already classified, to decide whether "Free" is drawn. Fail-closed: past it the word is not drawn.
     */
    public const SAMPLE = 50;

    /** @var float The smallest cost that is a price: what enrol_fee and the resolver read as no cost. */
    private const MIN_COST = 0.01;

    /**
     * Whether a site-enabled plugin sells a place: when none does, no price is read anywhere.
     *
     * @return bool
     */
    public static function enabled(): bool {
        global $CFG;
        $enabled = array_filter(explode(',', (string) ($CFG->enrol_plugins_enabled ?? '')));
        return (bool) array_intersect(self::PLUGINS, $enabled);
    }

    /**
     * The site-wide default cost of each paying plugin, which an instance with no cost of its own falls back to.
     *
     * @return array plugin name => float.
     */
    public static function default_costs(): array {
        return [
            'fee' => (float) get_config('enrol_fee', 'cost'),
            'paypal' => (float) get_config('enrol_paypal', 'cost'),
        ];
    }

    /**
     * What one fee or paypal instance costs: its own cost, else its plugin's default, as both plugins' pages read it.
     *
     * @param \stdClass $instance The {enrol} row (enrol, cost).
     * @param array $defaultcosts {@see default_costs()}.
     * @return float|null The cost, null where it is no price (below a cent, or negative: a default the settings accept).
     */
    public static function cost(\stdClass $instance, array $defaultcosts): ?float {
        $cost = (float) $instance->cost;
        if ($cost <= 0) {
            $cost = (float) ($defaultcosts[$instance->enrol] ?? 0);
        }
        // Both plugins' pages read abs(): a negative default, which their settings accept, is no price here either.
        return ($cost < self::MIN_COST) ? null : $cost;
    }

    /**
     * The price fact of one course for one viewer, or null where it has no paid way in for them.
     *
     * @param \stdClass[] $instances The course's enabled instances of the site-enabled plugins, in its own order of
     *   methods (enrol, id, cost, currency, enrolstartdate, enrolenddate, enrolperiod); instances of other plugins are
     *   skipped.
     * @param array $held The instance ids the viewer holds a row on, as keys.
     * @param array $defaultcosts {@see default_costs()}.
     * @param string $sitecurrency enrol_fee's default currency, '' for none.
     * @param int $now The time the windows are judged against.
     * @return array|null ['cost' => float, 'currency' => string, 'from' => bool, 'enrolid' => int, 'enrolperiod' => int,
     *   'accountid' => int, 'accountids' => int[]]: the lowest cost in the chosen currency, whether another instance in
     *   it costs more, and the instance the amount came from with its enrolment period in seconds and its payment
     *   account (enrol_fee's customint1; 0 for enrol_paypal, which pays outside core's accounts); 'accountids' holds the
     *   accounts of EVERY instance at that cost, so a tie is judged by all of them.
     */
    public static function fact(array $instances, array $held, array $defaultcosts, string $sitecurrency, int $now): ?array {
        $paid = [];
        foreach ($instances as $instance) {
            if (!in_array($instance->enrol, self::PLUGINS, true) || isset($held[(int) $instance->id])) {
                continue;
            }
            $end = (int) $instance->enrolenddate;
            if ($end > 0 && $end < $now) {
                continue;
            }
            $cost = self::cost($instance, $defaultcosts);
            $currency = self::currency($instance);
            if ($cost === null || $currency === null) {
                continue;
            }
            $paid[] = ['cost' => $cost, 'currency' => $currency, 'id' => (int) $instance->id,
                'enrolperiod' => (int) ($instance->enrolperiod ?? 0),
                'accountid' => $instance->enrol === 'fee' ? (int) ($instance->customint1 ?? 0) : 0,
                'open' => (int) ($instance->enrolstartdate ?? 0) <= $now];
        }
        if (!$paid) {
            return null;
        }
        // A paid way open now hides the ones that open later, as the landing page states only what it would sell now.
        $open = array_values(array_filter($paid, fn(array $candidate): bool => $candidate['open']));
        if ($open) {
            $paid = $open;
        }
        $currencies = array_column($paid, 'currency');
        $currency = in_array($sitecurrency, $currencies, true) ? $sitecurrency : $currencies[0];
        $lowest = null;
        $costs = [];
        foreach ($paid as $candidate) {
            if ($candidate['currency'] !== $currency) {
                continue;
            }
            $costs[(string) self::rounded($candidate['cost'], $currency)] = true;
            if ($lowest === null || $candidate['cost'] < $lowest['cost']) {
                $lowest = $candidate;
            }
        }
        // Every instance at the stated amount, whichever account it is on: a buyer may pay through any of them.
        $accountids = [];
        foreach ($paid as $candidate) {
            if (
                $candidate['currency'] === $currency
                && self::rounded($candidate['cost'], $currency) === self::rounded($lowest['cost'], $currency)
            ) {
                $accountids[] = $candidate['accountid'];
            }
        }
        return [
            'cost' => $lowest['cost'],
            'currency' => $currency,
            'from' => count($costs) > 1,
            'enrolid' => $lowest['id'],
            'enrolperiod' => $lowest['enrolperiod'],
            'accountid' => $lowest['accountid'],
            'accountids' => array_values(array_unique($accountids)),
        ];
    }

    /**
     * A cost as the buyer reads it: rounded to its currency's own digits (none for JPY, three for KWD), as core charges it.
     *
     * Memoised per currency and amount for the request: core builds a NumberFormatter on every call, and a population's
     * facts repeat a handful of amounts.
     *
     * @param float $cost The cost.
     * @param string $currency Its three-letter code.
     * @return float The cost {@see \core_payment\helper::get_rounded_cost()} charges.
     */
    private static function rounded(float $cost, string $currency): float {
        static $memo = [];
        $key = $currency . '|' . $cost;
        if (!isset($memo[$key])) {
            $memo[$key] = \core_payment\helper::get_rounded_cost($cost, $currency);
        }
        return $memo[$key];
    }

    /**
     * The Stripe subscription terms of each priced fact: the one place the card's facts meet the accounts' terms.
     *
     * One read of the payment accounts the facts name ({@see accountterms::read()}: one statement, one more for an entry
     * to rebuild), never one per course, and none at all while paygw_stripe is not enabled or no fact names an account.
     * The rule per fact is {@see accountterms::subscription()} over the account and currency of the amount's own
     * instance.
     *
     * @param array $facts key => a fact of {@see fact()} or of {@see shown()}; a "Free" one is skipped.
     * @return array key => terms, for the facts whose amount is a subscription's only.
     */
    public static function subscriptions(array $facts): array {
        $accounts = [];
        foreach ($facts as $fact) {
            if (is_array($fact) && empty($fact['free'])) {
                array_push($accounts, ...self::tied_accounts($fact));
            }
        }
        $entries = accountterms::read($accounts);
        if (!$entries) {
            return [];
        }
        $terms = [];
        foreach ($facts as $key => $fact) {
            if (!is_array($fact) || !empty($fact['free'])) {
                continue;
            }
            $subscription = self::tied_subscription($fact, $entries);
            if ($subscription !== null) {
                $terms[$key] = $subscription;
            }
        }
        return $terms;
    }

    /**
     * The payment accounts of every instance at a fact's stated amount; 0 stands for a way that pays outside accounts.
     *
     * @param array $fact A fact of {@see fact()}.
     * @return int[]
     */
    private static function tied_accounts(array $fact): array {
        return array_map('intval', $fact['accountids'] ?? [(int) ($fact['accountid'] ?? 0)]);
    }

    /**
     * The subscription terms of a fact, stated only when EVERY instance at its amount is a subscription alone.
     *
     * Two instances at one cost on two accounts are two ways to pay the same amount: a buyer may pick the one that
     * charges once, so the period is stated only where every one of them is Stripe's subscription, and the same period.
     *
     * @param array $fact A fact of {@see fact()}.
     * @param array $entries {@see accountterms::read()}.
     * @return array|null The terms, null where any instance at the amount lets a buyer pay once.
     */
    private static function tied_subscription(array $fact, array $entries): ?array {
        $accounts = self::tied_accounts($fact);
        $terms = null;
        foreach ($accounts as $accountid) {
            $subscription = $accountid > 0
                ? accountterms::subscription($entries[$accountid] ?? null, (string) ($fact['currency'] ?? ''))
                : null;
            $same = $terms === null || stripeterms::unit_count($terms) === stripeterms::unit_count($subscription ?? []);
            if ($subscription === null || !$same) {
                return null;
            }
            $terms = $terms ?? $subscription;
        }
        return $terms;
    }

    /**
     * The currency an instance charges in: its own; null where it is not a three-letter currency code (fail closed).
     *
     * Core formats the instance's own currency raw ({@see \core_payment\helper::get_cost_as_string()} is handed only an
     * ISO 4217 code), so an instance without one states no price, never its plugin's default.
     *
     * @param \stdClass $instance The {enrol} row (currency).
     * @return string|null
     */
    public static function currency(\stdClass $instance): ?string {
        $currency = trim((string) ($instance->currency ?? ''));
        return preg_match('/^[A-Z]{3}$/', $currency) === 1 ? $currency : null;
    }

    /**
     * enrol_fee's default currency, the one a course with prices in several currencies is stated in when it has it.
     *
     * @return string
     */
    public static function site_currency(): string {
        return (string) get_config('enrol_fee', 'currency');
    }

    /**
     * Whether a viewer may walk into a course without enrolling: the one rule of the card's call to action and of the
     * price it hides from such a viewer, which {@see \theme_dimensions\local\category\population} reads again to decide
     * whether "Free" has a price beside it.
     *
     * A hidden course needs viewhiddencourses; then the viewer must be inspecting the course ({@see is_viewing()}).
     * The relationship and guest-access states, and the anonymous shell, are the caller's to answer first.
     *
     * @param bool $visible The course's own visible flag.
     * @param \core\context\course $context The course context.
     * @return bool
     */
    public static function walks_in(bool $visible, \core\context\course $context): bool {
        if (!$visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
            return false;
        }
        return is_viewing($context);
    }

    /**
     * Whether a logged-in viewer may enter a course without enrolling: enrolled, free to walk in, or {@see walks_in()}.
     *
     * The card's own door ({@see \theme_dimensions\output\category_card}, which answers false for a visitor first),
     * and the one {@see stated()} reads for the price facet's options.
     *
     * @param string|null $state The classifier state.
     * @param bool $visible The course's own visible flag.
     * @param \core\context\course $context The course context.
     * @return bool
     */
    public static function may_enter(?string $state, bool $visible, \core\context\course $context): bool {
        if ($state === classifier::STATE_ENROLLED || $state === classifier::STATE_FREE) {
            return true;
        }
        return self::walks_in($visible, $context);
    }

    /**
     * What a card states about the price, once the card's own facts are known: the one rule of the card's price row
     * and of the showcase's price facet and sorts ({@see \theme_dimensions\local\category\population}).
     *
     * Only while enrolment is the viewer's next step: never on an event already held, which enrols nobody, and never
     * for a viewer who may walk in already ({@see may_enter()}), except through guest access with no password, where
     * the course still says "Free".
     *
     * @param array|null $shown What {@see shown()} answered for the row.
     * @param bool $held Whether the course is an event already held ({@see \theme_dimensions\local\landingfields::is_held()}).
     * @param bool $mayenter Whether the viewer may enter without enrolling ({@see may_enter()}).
     * @param string|null $state The classifier state.
     * @return array|null The fact of {@see shown()}, or null where the card states nothing.
     */
    public static function stated(?array $shown, bool $held, bool $mayenter, ?string $state): ?array {
        if (!is_array($shown) || $held || ($mayenter && $state !== classifier::STATE_FREE)) {
            return null;
        }
        return $shown;
    }

    /**
     * Whether a verdict is one whose card states a price: a paid way in and no free one.
     *
     * @param array|null $verdict ['price' => array|null, 'freeway' => bool], the classifier's.
     * @return bool
     */
    public static function is_paid(?array $verdict): bool {
        return $verdict !== null && empty($verdict['freeway']) && !empty($verdict['price']);
    }

    /**
     * What one card states: its price, "Free", or nothing.
     *
     * @param array|null $verdict ['price' => array|null, 'freeway' => bool], the classifier's.
     * @param bool $haspaid Whether the page's population, as this viewer sees it, holds a card that states a price.
     * @return array|null The fact of {@see fact()} with 'free' => false, ['free' => true], or null.
     */
    public static function shown(?array $verdict, bool $haspaid): ?array {
        if ($verdict === null) {
            return null;
        }
        if (!empty($verdict['freeway'])) {
            return $haspaid ? ['free' => true] : null;
        }
        return empty($verdict['price']) ? null : ['free' => false] + $verdict['price'];
    }

    /**
     * The card's price keys: the amount as core's payment helper formats it, the "from" word and the free flag.
     *
     * The period follows the amount in words of its own ("R$ 49,00 per month"), never a slash a screen reader reads
     * aloud as a slash; it is drawn as the "From" word is, smaller and in the meta ink.
     *
     * @param array $shown What {@see shown()} answered, with 'subscription' => terms where {@see subscriptions()} found it.
     * @return array ['amount' => plain, 'hasfrom' => bool, 'from' => plain, 'isfree' => bool, 'hasperiod' => bool,
     *   'period' => plain].
     */
    public static function card(array $shown): array {
        if (!empty($shown['free'])) {
            return [
                'amount' => get_string('category_price_free', self::COMPONENT),
                'hasfrom' => false,
                'from' => '',
                'isfree' => true,
                'hasperiod' => false,
                'period' => '',
            ];
        }
        $period = self::period($shown);
        return [
            'amount' => self::amount($shown),
            'hasfrom' => (bool) $shown['from'],
            'from' => $shown['from'] ? get_string('category_price_from', self::COMPONENT) : '',
            'isfree' => false,
            'hasperiod' => $period !== null,
            'period' => (string) $period,
        ];
    }

    /**
     * The period a priced fact's amount is per, or null where it is not a subscription's.
     *
     * @param array $shown A fact of {@see shown()}, with its 'subscription' terms where it has them.
     * @return string|null
     */
    public static function period(array $shown): ?string {
        $terms = $shown['subscription'] ?? null;
        return is_array($terms) ? wording::period($terms) : null;
    }

    /**
     * The course dialogue's two tiles of a priced card: the amount, and the access period where the instance has one.
     *
     * @param array $shown What {@see shown()} answered; a free one has no tiles.
     * @return array ['price' => tile|null, 'access' => tile|null], a tile being ['label' => plain, 'value' => plain]; the
     *   dialogue gives them their icons.
     */
    public static function tiles(array $shown): array {
        if (!empty($shown['free'])) {
            return ['price' => null, 'access' => null];
        }
        $amount = self::amount($shown);
        $days = intdiv(max(0, (int) $shown['enrolperiod']), DAYSECS);
        return [
            'price' => [
                'label' => get_string('category_modal_price', self::COMPONENT),
                'value' => wording::amount(
                    $shown['from'] ? get_string('category_price_fromamount', self::COMPONENT, $amount) : $amount,
                    self::period($shown)
                ),
            ],
            'access' => $days < 1 ? null : [
                'label' => get_string('category_modal_access', self::COMPONENT),
                'value' => $days === 1
                    ? get_string('category_modal_accessday', self::COMPONENT)
                    : get_string('category_modal_accessdays', self::COMPONENT, $days),
            ],
        ];
    }

    /**
     * The amount in the reader's locale, by core's own formatter.
     *
     * @param array $fact A fact of {@see fact()}.
     * @return string
     */
    private static function amount(array $fact): string {
        return \core_payment\helper::get_cost_as_string((float) $fact['cost'], (string) $fact['currency']);
    }
}
