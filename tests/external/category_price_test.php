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
 * Theme Dimensions - The price a showcase card states, through the two rows services
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\external;

use core_course\customfield\course_handler;
use core_external\external_api;
use local_unlistedcourses\category_discoverability;
use local_unlistedcourses\discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\category\classifier;
use theme_dimensions\local\category\population;
use theme_dimensions\local\category\price;
use theme_dimensions\local\category\publicaccess;
use theme_dimensions\local\landingfields;
use theme_dimensions\output\category_card;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');

/**
 * The price row and the dialogue's two facts, asked of the services a client asks: every rule beside its control.
 *
 * Each refusal (no price, no "Free") has, in the same test, the change that makes the card state it, so no assertion
 * passes against a card that states nothing at all. The amounts are compared with core's own formatter.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(price::class)]
#[CoversClass(classifier::class)]
#[CoversClass(population::class)]
#[CoversClass(category_card::class)]
final class category_price_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;

    /** @var string The account's rows service. */
    private const ROWS = 'theme_dimensions_get_category_rows';

    /** @var string The visitor's rows service. */
    private const PUBLIC_ROWS = 'theme_dimensions_get_public_category_rows';

    /**
     * Both page-cutting modes.
     *
     * @return array
     */
    public static function statesort_provider(): array {
        return [
            'page cut in PHP' => [true],
            'page cut in SQL' => [false],
        ];
    }

    /**
     * A site with enrol_fee on, its default currency set, and a category to list.
     *
     * @param bool $statesort Whether the page is cut in PHP (the state sort on) or in SQL.
     * @return int The category.
     */
    private function site(bool $statesort = true): int {
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $this->enable_enrol('self');
        set_config('currency', 'BRL', 'enrol_fee');
        set_config('cost', 0, 'enrol_fee');
        set_config(population::SETTING_STATESORT, $statesort ? '1' : '0', 'theme_dimensions');
        return (int) self::getDataGenerator()->create_category()->id;
    }

    /**
     * A course with one enrol_fee instance.
     *
     * @param int $categoryid The category.
     * @param string $fullname The course name.
     * @param float $cost The instance's cost.
     * @param string $currency The instance's currency.
     * @param array $fields Other instance fields (enrolstartdate, enrolenddate, enrolperiod, status).
     * @param array $course Other course fields.
     * @return array [course id, instance id].
     */
    private function paid(
        int $categoryid,
        string $fullname,
        float $cost,
        string $currency = 'BRL',
        array $fields = [],
        array $course = []
    ): array {
        $record = self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => $fullname] + $course);
        $instanceid = (int) enrol_get_plugin('fee')->add_instance(
            $record,
            ['cost' => $cost, 'currency' => $currency, 'roleid' => 5] + $fields
        );
        return [(int) $record->id, $instanceid];
    }

    /**
     * A second enrol_fee instance on a course.
     *
     * @param int $courseid The course.
     * @param float $cost The instance's cost.
     * @param string $currency The instance's currency.
     * @param array $fields Other instance fields.
     * @return int The instance id.
     */
    private function another(int $courseid, float $cost, string $currency = 'BRL', array $fields = []): int {
        return (int) enrol_get_plugin('fee')->add_instance(
            get_course($courseid),
            ['cost' => $cost, 'currency' => $currency, 'roleid' => 5] + $fields
        );
    }

    /**
     * A course open to self enrolment, a free way in.
     *
     * @param int $categoryid The category.
     * @param string $fullname The course name.
     * @return int The course id.
     */
    private function free(int $categoryid, string $fullname): int {
        $courseid = (int) self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => $fullname])->id;
        $this->enable_instance($courseid, 'self', ['customint6' => 1]);
        return $courseid;
    }

    /**
     * Ask the account's service for a category's cards, as the client does, and key them by course.
     *
     * @param int $categoryid The category.
     * @param array $args Other arguments.
     * @return array courseid => card.
     */
    private function cards(int $categoryid, array $args = []): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        self::forget();
        $_POST['sesskey'] = sesskey();
        $response = external_api::call_external_function(self::ROWS, ['categoryid' => $categoryid] + $args, false);
        $this->assertFalse($response['error'], 'The service refused: ' . ($response['exception']->message ?? ''));
        return array_column($response['data']['cards'], null, 'id');
    }

    /**
     * Ask the visitor's service for a category's cards, as service-nologin.php does, and key them by course.
     *
     * @param int $categoryid The category.
     * @param array $args Other arguments.
     * @return array courseid => card.
     */
    private function public_cards(int $categoryid, array $args = []): array {
        global $PAGE;
        $this->become(null);
        $PAGE = new \moodle_page();
        get_public_category_rows::reset();
        $response = external_api::call_external_function(self::PUBLIC_ROWS, ['categoryid' => $categoryid] + $args, true);
        $this->assertFalse($response['error'], 'The service refused: ' . ($response['exception']->message ?? ''));
        return array_column($response['data']['cards'], null, 'id');
    }

    /**
     * What core's payment helper prints for an amount, the one spelling the card may use.
     *
     * @param float $cost The amount.
     * @param string $currency The currency.
     * @return string
     */
    private static function amount(float $cost, string $currency = 'BRL'): string {
        return \core_payment\helper::get_cost_as_string($cost, $currency);
    }

    /**
     * A viewer who holds a row on the course is stated no price; another viewer of the same card is.
     */
    public function test_a_viewer_with_a_row_gets_no_price_while_another_viewer_does(): void {
        $categoryid = $this->site();
        [$courseid] = $this->paid($categoryid, 'Paid', 290);
        $buyer = self::getDataGenerator()->create_user();
        $other = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($buyer->id, $courseid, 'student', 'fee');

        $this->become($other);
        $card = $this->cards($categoryid)[$courseid];
        $this->assertTrue($card['hasprice'], 'Control: a viewer with no row is stated the price.');
        $this->assertSame(self::amount(290), $card['price']['amount']);
        $this->assertFalse($card['price']['hasfrom']);
        $this->assertFalse($card['price']['isfree']);

        $this->become($buyer);
        $card = $this->cards($categoryid)[$courseid];
        $this->assertSame(classifier::STATE_ENROLLED, $card['state']);
        $this->assertFalse($card['hasprice'], 'The buyer is stated no price.');
        $this->assertNull($card['price']);

        // A relationship that leaves the card's way in closed states no price either: the viewer is told their state.
        $suspended = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($suspended->id, $courseid, 'student', 'fee', 0, 0, ENROL_USER_SUSPENDED);
        $this->become($suspended);
        $card = $this->cards($categoryid)[$courseid];
        $this->assertSame(classifier::STATE_SUSPENDED, $card['state']);
        $this->assertFalse($card['hasprice'], 'A suspended viewer is stated no price.');
    }

    /**
     * A window that ended states no price; one that opens later still does, and the window reopened states it again.
     */
    public function test_an_ended_window_states_no_price_and_a_later_one_does(): void {
        global $DB;
        $categoryid = $this->site();
        [$courseid, $instanceid] = $this->paid($categoryid, 'Paid', 290, 'BRL', ['enrolenddate' => time() - DAYSECS]);
        $this->become(self::getDataGenerator()->create_user());

        $this->assertFalse($this->cards($categoryid)[$courseid]['hasprice'], 'An ended window states no price.');

        $DB->set_field('enrol', 'enrolenddate', 0, ['id' => $instanceid]);
        $DB->set_field('enrol', 'enrolstartdate', time() + DAYSECS, ['id' => $instanceid]);
        $card = $this->cards($categoryid)[$courseid];
        $this->assertTrue($card['hasprice'], 'Control: a window that opens later states the price.');
        $this->assertSame(self::amount(290), $card['price']['amount']);
    }

    /**
     * A disabled instance states no price; enabled, it does.
     */
    public function test_a_disabled_instance_states_no_price(): void {
        global $DB;
        $categoryid = $this->site();
        [$courseid, $instanceid] = $this->paid($categoryid, 'Paid', 290, 'BRL', ['status' => ENROL_INSTANCE_DISABLED]);
        $this->become(self::getDataGenerator()->create_user());

        $this->assertFalse($this->cards($categoryid)[$courseid]['hasprice']);

        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['id' => $instanceid]);
        $this->assertTrue($this->cards($categoryid)[$courseid]['hasprice'], 'Control: enabled, it states the price.');
    }

    /**
     * Two instances of different costs state the lowest after "From"; equal costs state it plainly.
     */
    public function test_two_instances_state_the_lowest_from(): void {
        global $DB;
        $categoryid = $this->site();
        [$courseid, $first] = $this->paid($categoryid, 'Paid', 290);
        $this->another($courseid, 190, 'BRL', ['enrolperiod' => 30 * DAYSECS]);
        $this->become(self::getDataGenerator()->create_user());

        $card = $this->cards($categoryid)[$courseid];
        $this->assertSame(self::amount(190), $card['price']['amount']);
        $this->assertTrue($card['price']['hasfrom']);
        $this->assertSame(get_string('category_price_from', 'theme_dimensions'), $card['price']['from']);
        $this->assertSame(
            get_string('category_price_fromamount', 'theme_dimensions', self::amount(190)),
            $card['modal']['pricetile']['value']
        );
        $this->assertSame(
            get_string('category_modal_accessdays', 'theme_dimensions', 30),
            $card['modal']['accesstile']['value'],
            'The access period is the instance the amount came from.'
        );

        $DB->set_field('enrol', 'cost', 190, ['id' => $first]);
        $card = $this->cards($categoryid)[$courseid];
        $this->assertSame(self::amount(190), $card['price']['amount']);
        $this->assertFalse($card['price']['hasfrom'], 'Control: equal costs are no "From".');
        $this->assertSame('', $card['price']['from']);
    }

    /**
     * Mixed currencies are never converted: enrol_fee's default currency where an instance has it, else the first's.
     */
    public function test_mixed_currencies_follow_the_site_currency_then_the_first_instance(): void {
        $categoryid = $this->site();
        [$courseid] = $this->paid($categoryid, 'Paid', 50, 'USD');
        $this->another($courseid, 290, 'BRL');
        $this->another($courseid, 40, 'EUR');
        $this->become(self::getDataGenerator()->create_user());

        $card = $this->cards($categoryid)[$courseid];
        $this->assertSame(self::amount(290), $card['price']['amount'], 'The site currency wins, though it costs more.');
        $this->assertFalse($card['price']['hasfrom'], 'No other instance in that currency.');

        set_config('currency', 'GBP', 'enrol_fee');
        $card = $this->cards($categoryid)[$courseid];
        $this->assertSame(self::amount(50, 'USD'), $card['price']['amount'], 'Control: else the first in the course\'s order.');
    }

    /**
     * "Free" is drawn only while the viewer's population holds a priced course; a hidden one never draws it.
     *
     * @param bool $statesort Whether the page is cut in PHP or in SQL.
     */
    #[DataProvider('statesort_provider')]
    public function test_free_is_drawn_only_beside_a_paid_course_the_viewer_sees(bool $statesort): void {
        global $DB;
        $categoryid = $this->site($statesort);
        $freeid = $this->free($categoryid, 'Open course');
        [$paidid] = $this->paid($categoryid, 'Paid course', 290, 'BRL', [], ['visible' => 0]);
        $student = self::getDataGenerator()->create_user();
        $this->become($student);

        $cards = $this->cards($categoryid);
        $this->assertArrayNotHasKey($paidid, $cards, 'The hidden course is not listed to the student.');
        $this->assertFalse($cards[$freeid]['hasprice'], 'A hidden paid course draws no "Free".');

        // Under a search the free course alone is classified: the rest of the population is asked by the probe.
        $this->assertFalse($this->cards($categoryid, ['query' => 'Open'])[$freeid]['hasprice'], 'Nor under a search.');

        $DB->set_field('course', 'visible', 1, ['id' => $paidid]);
        $cards = $this->cards($categoryid);
        $this->assertTrue($cards[$freeid]['hasprice'], 'Control: a paid course the student sees draws it.');
        $this->assertTrue($cards[$freeid]['price']['isfree']);
        $this->assertSame(get_string('category_price_free', 'theme_dimensions'), $cards[$freeid]['price']['amount']);
        $this->assertNull($cards[$freeid]['modal']['pricetile'], 'A free card has no amount in its dialogue.');
        $this->assertTrue($cards[$paidid]['hasprice']);

        $searched = $this->cards($categoryid, ['query' => 'Open']);
        $this->assertArrayNotHasKey($paidid, $searched);
        $this->assertTrue($searched[$freeid]['price']['isfree'], 'The search narrows the page, not the population.');
    }

    /**
     * A course with a free way in and a paid one says "Free", never its price.
     */
    public function test_a_free_way_in_wins_over_a_paid_one(): void {
        $categoryid = $this->site();
        [$bothid] = $this->paid($categoryid, 'Both', 290);
        $this->enable_instance($bothid, 'self', ['customint6' => 1]);
        [$paidid] = $this->paid($categoryid, 'Paid', 190);
        $this->become(self::getDataGenerator()->create_user());

        $cards = $this->cards($categoryid);
        $this->assertTrue($cards[$bothid]['price']['isfree']);
        $this->assertSame(get_string('category_price_free', 'theme_dimensions'), $cards[$bothid]['price']['amount']);
        $this->assertSame(self::amount(190), $cards[$paidid]['price']['amount'], 'Control: the paid course states its price.');
    }

    /**
     * A viewer who may walk in already (staff viewing the course) is stated no price; a learner is.
     */
    public function test_a_viewer_already_inside_is_stated_no_price(): void {
        $categoryid = $this->site();
        [$courseid] = $this->paid($categoryid, 'Paid', 290);
        $viewer = $this->user_with('moodle/course:view', \core\context\course::instance($courseid));
        $this->become($viewer);
        $this->assertTrue(is_viewing(\core\context\course::instance($courseid)));
        $this->assertFalse($this->cards($categoryid)[$courseid]['hasprice']);

        $this->become(self::getDataGenerator()->create_user());
        $this->assertTrue($this->cards($categoryid)[$courseid]['hasprice'], 'Control: a learner is stated it.');
    }

    /**
     * The card's link carries the dialogue's two facts, and the access tile only where the method grants a period.
     */
    public function test_the_link_carries_the_amount_and_the_access_period(): void {
        global $DB, $PAGE;
        $categoryid = $this->site();
        [$courseid, $instanceid] = $this->paid($categoryid, 'Paid', 290, 'BRL', ['enrolperiod' => 365 * DAYSECS]);
        $this->become(self::getDataGenerator()->create_user());

        $card = $this->cards($categoryid)[$courseid];
        $html = $PAGE->get_renderer('core')->render_from_template('theme_dimensions/category_card', $card);
        $this->assertMatchesRegularExpression('~<p class="dim-card__price" data-region="dim-card-price">~', $html);
        $this->assertStringContainsString('data-price-value="' . s(self::amount(290)) . '"', $html);
        $this->assertStringContainsString(
            'data-access-value="' . s(get_string('category_modal_accessdays', 'theme_dimensions', 365)) . '"',
            $html
        );

        $DB->set_field('enrol', 'enrolperiod', 12 * HOURSECS, ['id' => $instanceid]);
        $card = $this->cards($categoryid)[$courseid];
        $html = $PAGE->get_renderer('core')->render_from_template('theme_dimensions/category_card', $card);
        $this->assertStringContainsString('data-price-value=', $html, 'Control: the amount is still carried.');
        $this->assertStringNotContainsString('data-access-', $html, 'Less than a day is no access period.');
    }

    /**
     * An instance with no cost of its own states the plugin's default; with no default either, no price at all.
     */
    public function test_an_instance_without_a_cost_states_the_default_or_nothing(): void {
        $categoryid = $this->site();
        [$courseid] = $this->paid($categoryid, 'Paid', 0);
        $this->become(self::getDataGenerator()->create_user());

        $this->assertFalse($this->cards($categoryid)[$courseid]['hasprice'], 'No cost and no default: no price.');

        set_config('cost', 120, 'enrol_fee');
        $card = $this->cards($categoryid)[$courseid];
        $this->assertTrue($card['hasprice'], 'Control: the plugin\'s default is the price.');
        $this->assertSame(self::amount(120), $card['price']['amount']);
    }

    /**
     * An event already held enrols nobody and states no price; the same event still ahead does.
     */
    public function test_an_event_already_held_states_no_price(): void {
        global $DB;
        $categoryid = $this->site();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        [$courseid] = $this->paid($categoryid, 'Event', 290, 'BRL', [], [
            'startdate' => time() - 3 * DAYSECS,
            'enddate' => time() - DAYSECS,
        ]);
        course_handler::create()->instance_form_save((object) [
            'id' => $courseid,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_EVENT,
        ]);
        $this->become(self::getDataGenerator()->create_user());

        $this->assertFalse($this->cards($categoryid)[$courseid]['hasprice'], 'A held event states no price.');

        $DB->set_field('course', 'enddate', time() + DAYSECS, ['id' => $courseid]);
        $this->assertTrue($this->cards($categoryid)[$courseid]['hasprice'], 'Control: an event ahead states it.');
    }

    /**
     * A visitor's "Free" follows the public population alone: a paid course that is not public never draws it.
     *
     * @param bool $statesort Whether the page is cut in PHP or in SQL.
     */
    #[DataProvider('statesort_provider')]
    public function test_a_visitors_free_follows_the_public_population(bool $statesort): void {
        $categoryid = $this->site($statesort);
        $this->setAdminUser();
        $adminid = (int) get_admin()->id;
        set_config(publicaccess::SETTING_ROOT, '1', 'theme_dimensions');
        set_config(publicaccess::SETTING_CLIENT, '1', 'theme_dimensions');
        category_discoverability::set_state($categoryid, category_discoverability::STATE_PUBLIC, $adminid);
        $guestid = (int) self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => 'Guest'])->id;
        $this->enable_instance($guestid, 'guest', ['password' => '']);
        discoverability::set_state($guestid, discoverability::STATE_PUBLIC, $adminid);
        [$paidid] = $this->paid($categoryid, 'Paid', 290);
        // Under a search the guest course alone is classified, so the rest of the population is the probe's to read.
        foreach ([[], ['query' => 'Guest']] as $args) {
            $cards = $this->public_cards($categoryid, $args);
            $this->assertArrayHasKey($guestid, $cards);
            $this->assertArrayNotHasKey($paidid, $cards);
            $this->assertFalse($cards[$guestid]['hasprice'], 'A paid course that is not public draws no "Free".');
        }

        $this->setAdminUser();
        discoverability::set_state($paidid, discoverability::STATE_PUBLIC, $adminid);
        foreach ([[], ['query' => 'Guest']] as $args) {
            $cards = $this->public_cards($categoryid, $args);
            $this->assertTrue($cards[$guestid]['hasprice'], 'Control: a public paid course draws it.');
            $this->assertTrue($cards[$guestid]['price']['isfree']);
        }
    }

    /**
     * A visitor's card of a public course states the same price, in the same shape, as an account's.
     */
    public function test_a_visitor_is_stated_the_same_price(): void {
        $categoryid = $this->site();
        $this->setAdminUser();
        set_config(publicaccess::SETTING_ROOT, '1', 'theme_dimensions');
        set_config(publicaccess::SETTING_CLIENT, '1', 'theme_dimensions');
        category_discoverability::set_state($categoryid, category_discoverability::STATE_PUBLIC, (int) get_admin()->id);
        [$courseid] = $this->paid($categoryid, 'Paid', 290);
        [$internalid] = $this->paid($categoryid, 'Internal', 190);
        discoverability::set_state($courseid, discoverability::STATE_PUBLIC, (int) get_admin()->id);

        $this->become(self::getDataGenerator()->create_user());
        $account = $this->cards($categoryid)[$courseid];
        $visitor = $this->public_cards($categoryid);

        $this->assertArrayNotHasKey($internalid, $visitor, 'Control: a course that is not public is not listed.');
        $this->assertTrue($visitor[$courseid]['hasprice']);
        $this->assertSame($account['price'], $visitor[$courseid]['price']);
        $this->assertSame(array_keys($account), array_keys($visitor[$courseid]), 'One card shape for both services.');
    }

    /**
     * A viewer who may walk into every paid course is shown no price, so no "Free" is drawn; a student sees both.
     *
     * The card hides the price from such a viewer (an administrator, a holder of course:view in the paid course), and
     * "Free" needs a price in sight: the paid course counts only where this viewer would be shown it, in the verdicts
     * in hand and in the probe a search sends.
     *
     * @param bool $statesort Whether the page is cut in PHP or in SQL.
     */
    #[DataProvider('statesort_provider')]
    public function test_free_is_not_drawn_beside_a_price_only_a_viewer_inside_would_have_hidden(bool $statesort): void {
        $categoryid = $this->site($statesort);
        $this->enable_enrol('guest');
        $guestid = (int) self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => 'Guest'])->id;
        $this->enable_instance($guestid, 'guest', ['password' => '']);
        [$paidid] = $this->paid($categoryid, 'Paid', 290);
        $inside = $this->user_with('moodle/course:view', \core\context\course::instance($paidid));
        $this->assertTrue(is_viewing(\core\context\course::instance($paidid), $inside), 'The precondition: they may walk in.');

        foreach ([[], ['query' => 'Guest']] as $args) {
            $this->setAdminUser();
            $cards = $this->cards($categoryid, $args);
            $this->assertFalse($cards[$guestid]['hasprice'], 'An administrator is shown no price, so no "Free" either.');
            if (!$args) {
                $this->assertFalse($cards[$paidid]['hasprice']);
            }

            $this->become($inside);
            $this->assertFalse($this->cards($categoryid, $args)[$guestid]['hasprice'], 'Nor a viewer inside the paid course.');

            $this->become(self::getDataGenerator()->create_user());
            $cards = $this->cards($categoryid, $args);
            $this->assertTrue($cards[$guestid]['price']['isfree'], 'Control: a student is shown "Free"...');
            if (!$args) {
                $this->assertSame(self::amount(290), $cards[$paidid]['price']['amount'], 'Control: ...beside the price.');
            }
        }
    }

    /**
     * A paid instance whose enrolment window opens later states its price to an account and to a visitor.
     *
     * Deliberate: the card states what the course costs and, as for any course not open yet, draws the opening line
     * and no main action.
     */
    public function test_a_window_that_opens_later_still_states_the_price_to_an_account_and_a_visitor(): void {
        $categoryid = $this->site();
        $this->setAdminUser();
        set_config(publicaccess::SETTING_ROOT, '1', 'theme_dimensions');
        set_config(publicaccess::SETTING_CLIENT, '1', 'theme_dimensions');
        category_discoverability::set_state($categoryid, category_discoverability::STATE_PUBLIC, (int) get_admin()->id);
        $opens = time() + 3 * DAYSECS;
        [$courseid] = $this->paid($categoryid, 'Later', 290, 'BRL', ['enrolstartdate' => $opens]);
        [$nowid] = $this->paid($categoryid, 'Now', 190);
        discoverability::set_state($courseid, discoverability::STATE_PUBLIC, (int) get_admin()->id);
        discoverability::set_state($nowid, discoverability::STATE_PUBLIC, (int) get_admin()->id);

        $this->become(self::getDataGenerator()->create_user());
        $card = $this->cards($categoryid)[$courseid];
        $this->assertTrue($card['hasprice']);
        $this->assertSame(self::amount(290), $card['price']['amount']);
        $this->assertTrue($card['hasopens'], 'The account\'s card says when it opens.');
        $this->assertSame(self::amount(190), $this->cards($categoryid)[$nowid]['price']['amount'], 'Control: an open one.');

        $visitor = $this->public_cards($categoryid);
        $this->assertTrue($visitor[$courseid]['hasprice']);
        $this->assertSame(self::amount(290), $visitor[$courseid]['price']['amount']);
        $this->assertSame(self::amount(190), $visitor[$nowid]['price']['amount'], 'Control: an open one.');
    }
}
