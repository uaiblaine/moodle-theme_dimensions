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
 * Theme Dimensions - Tests for the price on the landing page, through the page's own request
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use theme_dimensions\local\landingfields;
use theme_dimensions\output\landing_page;
use theme_dimensions\output\opengraph;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The price block, the payment button and the phone bar of a paid course, as request::handle() serves them.
 *
 * Every test enters through the page's request and renders what it answers, for a visitor, the guest account and an
 * account, so the trigger of core's payment dialogue is read where it is armed (the AMD call) and where it is drawn
 * (the button). Each refusal has its control in the same method: the same course and reader with the one condition
 * put back. The gateway is core's paygw_paypal on a payment account of core's generator, BRL being a currency it
 * takes and ZAR one it does not.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(request::class)]
#[CoversClass(resolver::class)]
#[CoversClass(pricenotes::class)]
#[CoversClass(landing_page::class)]
final class request_price_test extends \advanced_testcase {
    /** @var string The payment dialogue's trigger, as core's module finds it. */
    private const TRIGGER = 'data-action="core_payment/triggerPayment"';

    /**
     * Forget what local_unlistedcourses memoised for the last test, and start with the router off.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        \local_unlistedcourses\discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
        $CFG->routerconfigured = false;
        \core\di::reset_container();
        \core\plugininfo\enrol::enable_plugin('fee', true);
        \core\plugininfo\paygw::enable_plugin('paypal', 1);
    }

    /**
     * Leave no head tags or router behind.
     */
    protected function tearDown(): void {
        opengraph::set(null);
        \core\di::reset_container();
        parent::tearDown();
    }

    /**
     * A public course with a landing page model.
     *
     * @param string $fullname The course's full name.
     * @param array $fields Landing page fields over the course model, shortname => value.
     * @return \stdClass The course.
     */
    private function make_course(string $fullname = 'Gestão de Riscos & Barragens', array $fields = []): \stdClass {
        \core_course\customfield\course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['fullname' => $fullname]);
        $values = ['id' => $course->id, 'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_COURSE];
        foreach ($fields as $shortname => $value) {
            $values['customfield_' . $shortname] = $value;
        }
        \core_course\customfield\course_handler::create()->instance_form_save((object) $values);
        \local_unlistedcourses\discoverability::set_state(
            (int) $course->id,
            \local_unlistedcourses\discoverability::STATE_PUBLIC,
            (int) get_admin()->id
        );
        return $course;
    }

    /**
     * A payment account with core's PayPal gateway enabled on it.
     *
     * @return int The account id.
     */
    private function make_account(): int {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        return (int) $generator->create_payment_account(['gateways' => 'paypal'])->get('id');
    }

    /**
     * Add an enabled enrol_fee instance to a course.
     *
     * @param \stdClass $course The course.
     * @param int $accountid The payment account.
     * @param array $fields Instance fields over the defaults (290.00 BRL, no name, no period).
     * @return \stdClass The {enrol} record.
     */
    private function add_fee(\stdClass $course, int $accountid, array $fields = []): \stdClass {
        global $DB;
        $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $id = enrol_get_plugin('fee')->add_instance($course, $fields + [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $studentrole,
            'cost' => '290.00',
            'currency' => 'BRL',
            'customint1' => $accountid,
        ]);
        return $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Serve the landing page to the current user, as landing.php does, and render it.
     *
     * @param \stdClass $course The course.
     * @return array Three values: the page's HTML, the AMD calls the request registered, and the exported context.
     */
    private function serve(\stdClass $course): array {
        global $PAGE;
        \local_unlistedcourses\access::reset_caches();
        $PAGE = new \moodle_page();
        $GLOBALS['PAGE'] = $PAGE;
        $answer = request::handle((int) $course->id);
        $this->assertNull($answer->redirect, 'The page is served, not redirected.');
        $this->assertInstanceOf(landing_page::class, $answer->page);
        $renderer = $PAGE->get_renderer('core');
        $html = $renderer->render($answer->page);
        $calls = implode("\n", (new \ReflectionProperty($PAGE->requires, 'amdjscode'))->getValue($PAGE->requires));
        return [$html, $calls, $answer->page->export_for_template($renderer)];
    }

    /**
     * A visitor of a public course is told the price and asked to log in, and nothing arms a payment; an account is.
     *
     * The price block reads core's facts: the amount, the access period and the gateway core's dialogue would list; the
     * instance's internal description (customchar1, which core never shows a learner) is never in it. The visitor and the
     * guest account get the login (with the way back to this page) and neither the trigger nor core's module; the
     * control is a new account on the same course, who gets the trigger, the module and the button's own words.
     */
    public function test_a_visitor_sees_the_price_and_the_login_and_never_the_payment(): void {
        global $SESSION;
        $this->resetAfterTest();
        $course = $this->make_course();
        $fee = $this->add_fee($course, $this->make_account(), [
            'customchar1' => 'INTERNAL-X',
            'enrolperiod' => 365 * DAYSECS,
        ]);
        $amount = \core_payment\helper::get_cost_as_string(290.0, 'BRL');
        $component = 'theme_dimensions';

        foreach (['a visitor' => null, 'the guest account' => guest_user()] as $who => $user) {
            $this->setUser($user);
            unset($SESSION->wantsurl);
            [$html, $calls, $context] = $this->serve($course);
            $this->assertStringContainsString('data-region="dimensions-landing-price"', $html, "{$who}: the price block.");
            $this->assertStringContainsString(s($amount), $html, "{$who}: the amount.");
            $this->assertStringNotContainsString('INTERNAL-X', $html, "{$who}: the internal description is not published.");
            $this->assertStringContainsString(s(get_string('landing_price_accessdays', $component, 365)), $html);
            $this->assertStringContainsString(s(get_string('landing_price_gateways', $component, 'PayPal')), $html);
            $this->assertStringContainsString(get_string('landing_loginbutton', $component), $html, "{$who}: the login.");
            $this->assertStringContainsString('href="' . s(get_login_url()) . '"', $html);
            $this->assertSame(links::page((int) $course->id)->out(false), $SESSION->wantsurl, "{$who}: the way back.");
            $this->assertStringNotContainsString(self::TRIGGER, $html, "{$who}: no payment button.");
            $this->assertStringNotContainsString('core_payment/gateways_modal', $calls, "{$who}: core's dialogue is not armed.");
            $this->assertStringNotContainsString(get_string('landing_enrolpaybutton', $component), $html);
            $this->assertSame($amount, $context->bar['amount'], "{$who}: the phone bar keeps the price beside the login.");
            $this->assertSame(get_string('landing_loginbutton', $component), $context->bar['label']);
        }

        // The control: an account on the same course is offered the payment.
        $this->setUser($this->getDataGenerator()->create_user());
        [$html, $calls, $context] = $this->serve($course);
        $this->assertStringContainsString(self::TRIGGER, $html);
        $this->assertStringContainsString('data-itemid="' . $fee->id . '"', $html);
        $this->assertStringContainsString('core_payment/gateways_modal', $calls);
        $this->assertStringContainsString(get_string('landing_enrolpaybutton', $component), $html);
        $this->assertStringContainsString('data-region="dimensions-landing-price"', $html);
        $this->assertStringNotContainsString('INTERNAL-X', $html, 'An account: the internal description is not published.');
        $this->assertStringNotContainsString(get_string('landing_loginbutton', $component), $html);
        $this->assertSame($amount, $context->bar['amount'], 'The bar keeps the price beside the anchor to the card.');
    }

    /**
     * An enrolled reader, an ended window and a disabled instance state no price; the control states one.
     */
    public function test_no_price_where_no_payment_would_be_taken(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->make_course();
        $fee = $this->add_fee($course, $this->make_account());
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $account = $this->getDataGenerator()->create_user();

        $this->setUser($student);
        [$html] = $this->serve($course);
        $this->assertStringNotContainsString('dimensions-landing-price', $html, 'Enrolled: no price.');
        $this->assertStringNotContainsString(self::TRIGGER, $html);
        $this->setUser($account);
        [$html] = $this->serve($course);
        $this->assertStringContainsString('dimensions-landing-price', $html, 'The control: an account without a row.');

        $cases = [
            'an ended window' => ['enrolenddate', time() - DAYSECS, 0],
            'a window still to open' => ['enrolstartdate', time() + DAYSECS, 0],
            'a disabled instance' => ['status', ENROL_INSTANCE_DISABLED, ENROL_INSTANCE_ENABLED],
        ];
        foreach ($cases as $case => [$field, $closed, $open]) {
            $DB->set_field('enrol', $field, $closed, ['id' => $fee->id]);
            foreach (['a visitor' => null, 'an account' => $account] as $who => $user) {
                $this->setUser($user);
                [$html, , $context] = $this->serve($course);
                $this->assertStringNotContainsString('dimensions-landing-price', $html, "{$case}, {$who}: no price.");
                $this->assertStringNotContainsString(self::TRIGGER, $html, "{$case}, {$who}.");
                $this->assertNull($context->bar['amount'] ?? null, "{$case}, {$who}: no price in the bar.");
            }
            $DB->set_field('enrol', $field, $open, ['id' => $fee->id]);
            $this->setUser(null);
            [$html] = $this->serve($course);
            $this->assertStringContainsString('dimensions-landing-price', $html, "The control of {$case}: open again.");
        }
    }

    /**
     * Two paid ways in are one choice, each named by its instance with its amount and its own payment button.
     *
     * The radios are no form (apply.php would refuse a fee instance), every choice body keeps core's trigger with its own
     * instance id, and the bar says "From" the lowest. The control is the same course with one of them switched off:
     * one price block and one button, no chooser. A visitor of the course gets both prices, named, and no chooser.
     */
    public function test_two_paid_ways_in_are_one_choice(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->make_course();
        $accountid = $this->make_account();
        $student = $this->add_fee($course, $accountid, ['name' => 'Estudante', 'enrolperiod' => 365 * DAYSECS]);
        $auditor = $this->add_fee($course, $accountid, ['name' => 'Ouvinte & co', 'cost' => '90.00']);
        $component = 'theme_dimensions';
        $low = \core_payment\helper::get_cost_as_string(90.0, 'BRL');
        $high = \core_payment\helper::get_cost_as_string(290.0, 'BRL');

        $this->setUser($this->getDataGenerator()->create_user());
        [$html, , $context] = $this->serve($course);
        $this->assertSame([true], array_column($context->methods, 'ischooser'), 'One chooser holds both.');
        $chooser = $context->methods[0];
        $this->assertSame(['Estudante', 'Ouvinte & co'], array_column($chooser['choices'], 'label'));
        $this->assertSame([true, true], array_column($chooser['choices'], 'isfee'));
        $this->assertFalse($chooser['choicesform']);
        $this->assertStringContainsString('data-region="dimensions-landing-chooser"', $html);
        $this->assertStringContainsString('Ouvinte &amp; co', $html);
        $this->assertSame(2, substr_count($html, self::TRIGGER));
        foreach ([$student, $auditor] as $instance) {
            $this->assertStringContainsString('data-itemid="' . $instance->id . '"', $html);
        }
        $this->assertStringContainsString('<span class="dimensions-landing__choiceamount">' . s($low) . '</span>', $html);
        $this->assertStringContainsString('<span class="dimensions-landing__choiceamount">' . s($high) . '</span>', $html);
        $this->assertStringNotContainsString('apply.php', $html, 'The radios send nothing to apply.php.');
        $this->assertSame(get_string('category_price_fromamount', $component, $low), $context->bar['amount']);

        // A visitor: both prices, named, under one login.
        $this->setUser(null);
        [$html, , $context] = $this->serve($course);
        $this->assertSame(['Estudante', 'Ouvinte & co'], array_column($context->prices, 'name'));
        $this->assertStringNotContainsString('dimensions-landing-chooser', $html);
        $this->assertStringNotContainsString(self::TRIGGER, $html);
        $this->assertSame(get_string('category_price_fromamount', $component, $low), $context->bar['amount']);

        // The control: one paid way in keeps its own block and button.
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['id' => $auditor->id]);
        $this->setUser($this->getDataGenerator()->create_user());
        [$html, , $context] = $this->serve($course);
        $this->assertSame([false], array_column($context->methods, 'ischooser'));
        $this->assertSame([true], array_column($context->methods, 'isfee'));
        $this->assertSame(1, substr_count($html, self::TRIGGER));
        $this->assertSame($high, $context->bar['amount']);
        $this->setUser(null);
        [, , $context] = $this->serve($course);
        $this->assertSame([null], array_column($context->prices, 'name'), 'A single price is not named.');
    }

    /**
     * The phone bar states a price only beside an action that leads to a payment: never beside a free primary action.
     *
     * A course whose self enrolment comes first offers it as the card's primary action, the fee method beside it: the
     * bar's "Enrol" leads to the free way in, and says no price. The control is the same course with the self method
     * switched off, whose bar then carries the fee's amount.
     */
    public function test_the_bar_states_no_price_beside_a_free_primary_action(): void {
        global $DB;
        $this->resetAfterTest();
        \core\plugininfo\enrol::enable_plugin('self', true);
        $course = $this->make_course();
        $self = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'self'], '*', MUST_EXIST);
        enrol_get_plugin('self')->update_status($self, ENROL_INSTANCE_ENABLED);
        $this->add_fee($course, $this->make_account());
        $this->setUser($this->getDataGenerator()->create_user());

        [$html, , $context] = $this->serve($course);
        $this->assertSame([true, false], array_column($context->methods, 'isself'), 'The premise: self enrolment first.');
        $this->assertSame([true, false], array_column($context->methods, 'primary'));
        $this->assertStringContainsString(self::TRIGGER, $html, 'The fee method is still offered beside it.');
        $this->assertSame('#dimensions-landing-card', $context->bar['url']);
        $this->assertNull($context->bar['amount'], 'A free primary action: no price in the bar.');

        enrol_get_plugin('self')->update_status($self, ENROL_INSTANCE_DISABLED);
        [, , $context] = $this->serve($course);
        $this->assertSame(\core_payment\helper::get_cost_as_string(290.0, 'BRL'), $context->bar['amount'], 'The control.');
    }

    /**
     * An instance whose own currency is not a three-letter code states no price anywhere on the page, as the showcase card.
     *
     * The block and the phone bar both read the one currency rule ({@see \theme_dimensions\local\category\price::currency()});
     * the control is the same instance in a valid currency, which both state.
     */
    public function test_an_invalid_currency_states_no_price_in_the_block_or_the_bar(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->make_course();
        $fee = $this->add_fee($course, $this->make_account());
        $amount = \core_payment\helper::get_cost_as_string(290.0, 'BRL');

        foreach (['a visitor' => null, 'an account' => $this->getDataGenerator()->create_user()] as $who => $user) {
            $this->setUser($user);
            $DB->set_field('enrol', 'currency', 'BRL', ['id' => $fee->id]);
            [$html, , $context] = $this->serve($course);
            $this->assertStringContainsString(s($amount), $html, "The control, {$who}: the block states the amount.");
            $this->assertSame($amount, $context->bar['amount'], "The control, {$who}: the bar states it.");

            foreach (['' => 'empty', 'brl' => 'lower case', 'B1R' => 'a digit'] as $currency => $case) {
                $DB->set_field('enrol', 'currency', (string) $currency, ['id' => $fee->id]);
                [$html, , $context] = $this->serve($course);
                $this->assertStringNotContainsString('dimensions-landing-price', $html, "{$who}, {$case}: no price block.");
                $this->assertNull($context->bar['amount'] ?? null, "{$who}, {$case}: no amount in the bar.");
            }
        }
    }

    /**
     * The phone bar states an amount only when every choice of the chooser is paid.
     *
     * An application and two paid ways in make one chooser whose first choice costs nothing: the bar says no "From".
     * The control is two paid ways in alone, whose bar says "From" the lowest.
     */
    public function test_the_bar_states_no_from_beside_a_free_choice(): void {
        global $DB;
        $this->resetAfterTest();
        \core\plugininfo\enrol::enable_plugin('apply', true);
        $course = $this->make_course();
        $apply = enrol_get_plugin('apply');
        if ($apply === null) {
            $this->markTestSkipped('enrol_apply is not installed.');
        }
        $accountid = $this->make_account();
        $this->add_fee($course, $accountid, ['name' => 'Estudante']);
        $auditor = $this->add_fee($course, $accountid, ['name' => 'Ouvinte', 'cost' => '90.00']);
        $low = \core_payment\helper::get_cost_as_string(90.0, 'BRL');
        $this->setUser($this->getDataGenerator()->create_user());

        [, , $context] = $this->serve($course);
        $this->assertSame(
            get_string('category_price_fromamount', 'theme_dimensions', $low),
            $context->bar['amount'],
            'The control: two paid choices, "From" the lowest.'
        );

        $course2 = $this->make_course('Curso com inscricao');
        $apply->add_instance($course2, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
        ]);
        $this->add_fee($course2, $accountid, ['name' => 'Estudante']);
        $this->add_fee($course2, $accountid, ['name' => 'Ouvinte', 'cost' => '90.00']);
        [, , $context] = $this->serve($course2);
        $this->assertSame([true], array_column($context->methods, 'ischooser'), 'The premise: one chooser.');
        $this->assertCount(3, $context->methods[0]['choices'], 'The premise: an application and two paid ways.');
        $this->assertNull($context->bar['amount'], 'A free first choice: no amount in the bar.');
    }

    /**
     * The gateways named are core's dialogue's for the instance, and the surcharge note follows a gateway's surcharge.
     *
     * Named: a gateway enabled on the account that takes the currency. Not named: the same gateway disabled on the
     * account, or asked for a currency it does not take. The surcharge note appears only while the gateway has one,
     * and no total is ever drawn with it.
     */
    public function test_gateways_and_surcharge_follow_core(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->make_course();
        $accountid = $this->make_account();
        $fee = $this->add_fee($course, $accountid);
        $component = 'theme_dimensions';
        $named = s(get_string('landing_price_gateways', $component, 'PayPal'));
        $surcharge = s(get_string('landing_price_surcharge', $component));
        $this->setUser($this->getDataGenerator()->create_user());

        set_config('surcharge', 0, 'paygw_paypal');
        [$html] = $this->serve($course);
        $this->assertStringContainsString($named, $html, 'The control: enabled on the account, and BRL is taken.');
        $this->assertStringNotContainsString($surcharge, $html, 'No surcharge, no note.');

        set_config('surcharge', 3, 'paygw_paypal');
        [$html] = $this->serve($course);
        $this->assertStringContainsString($surcharge, $html, 'A surcharge on the gateway: the note.');
        $this->assertStringNotContainsString(s(\core_payment\helper::get_cost_as_string(290.0, 'BRL', 3)), $html, 'Never a total.');

        $DB->set_field('payment_gateways', 'enabled', 0, ['accountid' => $accountid, 'gateway' => 'paypal']);
        [$html] = $this->serve($course);
        $this->assertStringNotContainsString($named, $html, 'Disabled on the account: not named.');
        $this->assertStringNotContainsString($surcharge, $html, 'Nor its surcharge.');
        $DB->set_field('payment_gateways', 'enabled', 1, ['accountid' => $accountid, 'gateway' => 'paypal']);

        $currencies = \paygw_paypal\gateway::get_supported_currencies();
        $this->assertNotContains('ZAR', $currencies, 'The premise: PayPal does not take ZAR.');
        $DB->set_field('enrol', 'currency', 'ZAR', ['id' => $fee->id]);
        [$html] = $this->serve($course);
        $this->assertStringContainsString('dimensions-landing-price', $html, 'The price is still stated.');
        $this->assertStringNotContainsString($named, $html, 'A currency the gateway does not take: not named.');
        $this->assertStringNotContainsString($surcharge, $html);
    }

    /**
     * An enrol_fee instance whose payment account core cannot read still serves the page: the price, no gateway named.
     *
     * Core builds the instance's payable from its raw row ({@see \enrol_fee\payment\service_provider::get_payable()}) and
     * reads its account with MUST_EXIST, so an account deleted after the instance was saved (core deletes an unused
     * account without asking the enrolment methods), an instance with no account, or one with no cost of its own (its
     * price then the plugin's default) would end the request in a dml_missing_record_exception or a TypeError. Each case
     * is served to a visitor and to an account, and put back in the same method as its control, which names PayPal again.
     * The checks answer without a developer message: the one the catch behind them gives belongs to a race.
     */
    public function test_a_payment_account_core_cannot_read_leaves_the_price_and_names_no_gateway(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->make_course();
        $accountid = $this->make_account();
        $fee = $this->add_fee($course, $accountid);
        enrol_get_plugin('fee')->set_config('cost', '120.00');
        $named = s(get_string('landing_price_gateways', 'theme_dimensions', 'PayPal'));

        $deleted = $this->make_account();
        \core_payment\helper::delete_payment_account(new \core_payment\account($deleted));
        $this->assertFalse(\core_payment\account::record_exists($deleted), 'The premise: core deleted the unused account.');

        $cases = [
            'a deleted account' => ['customint1', $deleted, $accountid, 290.0],
            'no account' => ['customint1', null, $accountid, 290.0],
            'no cost of its own' => ['cost', null, '290.00', 120.0],
            'an empty cost' => ['cost', '', '290.00', 120.0],
        ];
        foreach ($cases as $case => [$field, $broken, $sound, $cost]) {
            $amount = \core_payment\helper::get_cost_as_string($cost, 'BRL');
            $DB->set_field('enrol', $field, $broken, ['id' => $fee->id]);
            foreach (['a visitor' => null, 'an account' => $this->getDataGenerator()->create_user()] as $who => $user) {
                $this->setUser($user);
                [$html, , $context] = $this->serve($course);
                $this->assertStringContainsString('data-region="dimensions-landing-price"', $html, "{$case}, {$who}: the price.");
                $this->assertStringContainsString(s($amount), $html, "{$case}, {$who}: the amount.");
                $this->assertStringNotContainsString($named, $html, "{$case}, {$who}: no gateway is named.");
                $this->assertSame($amount, $context->bar['amount'], "{$case}, {$who}: the bar.");
                // The checks decide it quietly: the catch behind them, which tells a developer, is for a race only.
                $this->assertDebuggingNotCalled();
            }
            $DB->set_field('enrol', $field, $sound, ['id' => $fee->id]);
            [$html] = $this->serve($course);
            $this->assertStringContainsString($named, $html, "The control of {$case}: core's list names PayPal again.");
        }
    }

    /**
     * A row that changes between the page's read and core's own is caught: no gateway named, and a developer is told.
     *
     * The page asks core about the row it read; core reads the row again. An account deleted, or a cost cleared, in
     * between passes the page's checks and fails in core's: the answer is then no gateway, as for a broken row, with a
     * developer message, which every check passing the row it was handed makes unexpected. The control is the same call
     * once the row in the database agrees with the one in hand.
     */
    public function test_a_row_changed_under_the_page_is_caught_with_a_developer_message(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->make_course();
        $accountid = $this->make_account();
        $fee = $this->add_fee($course, $accountid);
        $deleted = $this->make_account();
        \core_payment\helper::delete_payment_account(new \core_payment\account($deleted));

        $races = [
            'the account deleted' => ['customint1', $deleted, $accountid, \dml_missing_record_exception::class],
            'the cost cleared' => ['cost', null, '290.00', \TypeError::class],
        ];
        foreach ($races as $race => [$field, $broken, $sound, $thrown]) {
            $inhand = $DB->get_record('enrol', ['id' => $fee->id], '*', MUST_EXIST);
            $DB->set_field('enrol', $field, $broken, ['id' => $fee->id]);
            $this->assertSame([[], false, []], pricenotes::gateways($inhand), "{$race}: no gateway.");
            $messages = $this->getDebuggingMessages();
            $this->resetDebugging();
            $this->assertCount(1, $messages, "{$race}: a developer is told, once.");
            $this->assertSame(DEBUG_DEVELOPER, $messages[0]->level);
            $this->assertStringContainsString($thrown, $messages[0]->message, "{$race}: core's own exception was caught.");
            $DB->set_field('enrol', $field, $sound, ['id' => $fee->id]);
            $this->assertSame([['PayPal'], false, ['paypal']], pricenotes::gateways($inhand), "The control of {$race}.");
        }
    }

    /**
     * A visitor's bar states no price where the course also lets anybody in for free: guest access with no password, or
     * a free method open to anybody who logs in.
     *
     * The login leads to the free way as much as to the payment, so a price beside it would seem to be the cost of
     * entering. Each free way is switched on beside an enrol_fee instance, and switched off again as the control, whose
     * bar keeps the fee's amount beside the login. Guest access behind a password lets nobody in for free: the price stays.
     */
    public function test_the_visitor_bar_states_no_price_beside_a_free_way_in(): void {
        global $DB;
        $this->resetAfterTest();
        \core\plugininfo\enrol::enable_plugin('self', true);
        \core\plugininfo\enrol::enable_plugin('guest', true);
        $course = $this->make_course();
        $this->add_fee($course, $this->make_account());
        $amount = \core_payment\helper::get_cost_as_string(290.0, 'BRL');
        $component = 'theme_dimensions';

        foreach (['guest', 'self'] as $free) {
            $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => $free], '*', MUST_EXIST);
            enrol_get_plugin($free)->update_status($instance, ENROL_INSTANCE_ENABLED);
            foreach (['a visitor' => null, 'the guest account' => guest_user()] as $who => $user) {
                $this->setUser($user);
                [$html, , $context] = $this->serve($course);
                $this->assertSame(get_string('landing_loginbutton', $component), $context->bar['label'], "{$free}, {$who}.");
                $this->assertStringContainsString(s($amount), $html, "{$free}, {$who}: the card still states the price.");
                $this->assertNull($context->bar['amount'], "{$free}, {$who}: no price in the bar.");
            }
            enrol_get_plugin($free)->update_status($instance, ENROL_INSTANCE_DISABLED);
            $this->setUser(null);
            [, , $context] = $this->serve($course);
            $this->assertSame($amount, $context->bar['amount'], "The control of {$free}: the fee alone.");
        }

        $guest = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'guest'], '*', MUST_EXIST);
        enrol_get_plugin('guest')->update_status($guest, ENROL_INSTANCE_ENABLED);
        $DB->set_field('enrol', 'password', 'secret', ['id' => $guest->id]);
        [, , $context] = $this->serve($course);
        $this->assertSame($amount, $context->bar['amount'], 'Guest access behind a password: the price stays.');
    }

    /**
     * An account's bar states the lowest price of every paid way the card draws apart, and nothing beside a free one.
     *
     * Three ways the card draws paid ways apart, outside a chooser: names that repeat (two unnamed enrol_fee instances
     * granting the same role), a hybrid event's tracks, and enrol_paypal alone, which is never the card's primary action.
     * Each bar says "From" the lowest of the drawn prices, or the one price, never only the first way's. The control is
     * a free way beside them: no amount at all.
     */
    public function test_the_bar_states_the_lowest_of_every_paid_way_drawn_apart(): void {
        global $DB;
        $this->resetAfterTest();
        $component = 'theme_dimensions';
        $low = get_string('category_price_fromamount', $component, \core_payment\helper::get_cost_as_string(100.0, 'BRL'));
        $accountid = $this->make_account();

        $course = $this->make_course();
        $this->add_fee($course, $accountid, ['cost' => '250.00']);
        $this->add_fee($course, $accountid, ['cost' => '100.00']);
        $this->setUser($this->getDataGenerator()->create_user());
        [, , $context] = $this->serve($course);
        $this->assertSame([false, false], array_column($context->methods, 'ischooser'), 'The premise: names repeat, no chooser.');
        $this->assertSame([true, false], array_column($context->methods, 'primary'), 'The premise: the first, R$ 250, leads.');
        $this->assertSame($low, $context->bar['amount'], 'Names that repeat: "From" the lowest.');

        $event = $this->make_course('Encontro híbrido', [
            landingfields::SHORTNAME_MODEL => landingfields::MODEL_EVENT,
            landingfields::SHORTNAME_MODALITY => landingfields::MODALITY_HYBRID,
        ]);
        $this->add_fee($event, $accountid, ['name' => 'Presencial', 'cost' => '250.00']);
        $this->add_fee($event, $accountid, ['name' => 'Online', 'cost' => '100.00']);
        $this->setUser($this->getDataGenerator()->create_user());
        [, , $context] = $this->serve($event);
        $this->assertSame(['Presencial', 'Online'], array_column($context->methods, 'trackname'), 'The premise: two tracks.');
        $this->assertSame($low, $context->bar['amount'], 'A hybrid event\'s tracks: "From" the lowest.');

        // The control: a free way beside the tracks.
        \core\plugininfo\enrol::enable_plugin('self', true);
        $self = $DB->get_record('enrol', ['courseid' => $event->id, 'enrol' => 'self'], '*', MUST_EXIST);
        enrol_get_plugin('self')->update_status($self, ENROL_INSTANCE_ENABLED);
        [, , $context] = $this->serve($event);
        $this->assertContains(true, array_column($context->methods, 'isself'), 'The premise: the free way is drawn.');
        $this->assertNull($context->bar['amount'], 'Beside a free way: no amount.');

        \core\plugininfo\enrol::enable_plugin('paypal', true);
        enrol_get_plugin('paypal')->set_config('cost', 0);
        $paypal = $this->make_course('Curso PayPal');
        enrol_get_plugin('paypal')->add_instance($paypal, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
            'cost' => '80.00',
            'currency' => 'BRL',
        ]);
        $this->setUser($this->getDataGenerator()->create_user());
        [, , $context] = $this->serve($paypal);
        $this->assertSame([true], array_column($context->methods, 'isfallback'), 'The premise: PayPal\'s own widget.');
        $this->assertSame([false], array_column($context->methods, 'primary'), 'The premise: no primary action.');
        $this->assertSame(\core_payment\helper::get_cost_as_string(80.0, 'BRL'), $context->bar['amount'], 'PayPal alone.');
    }

    /**
     * Two paid ways beside an enrolment that starts later are each named, as a visitor's prices are.
     *
     * The chooser is drawn only on an open card, so a reader enrolled from a later date gets the price blocks one under
     * the other: each carries its instance's name. The control is the same reader with one of the two switched off, whose
     * single block is not named.
     */
    public function test_paid_ways_beside_a_dated_enrolment_are_named(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->make_course();
        $accountid = $this->make_account();
        $this->add_fee($course, $accountid, ['name' => 'Estudante & co']);
        $auditor = $this->add_fee($course, $accountid, ['name' => 'Ouvinte', 'cost' => '90.00']);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student', 'manual', time() + 10 * DAYSECS);
        $this->setUser($user);
        $name = '<span class="dimensions-landing__offername">';

        [$html, , $context] = $this->serve($course);
        $this->assertTrue($context->isscheduled, 'The premise: an enrolment that starts later.');
        $this->assertSame([false, false], array_column($context->methods, 'ischooser'), 'The premise: no chooser.');
        $this->assertSame(['Estudante & co', 'Ouvinte'], array_column(array_column($context->methods, 'price'), 'name'));
        $this->assertStringContainsString($name . 'Estudante &amp; co</span>', $html);
        $this->assertStringContainsString($name . 'Ouvinte</span>', $html);

        $DB->set_field('enrol', 'status', ENROL_INSTANCE_DISABLED, ['id' => $auditor->id]);
        [$html, , $context] = $this->serve($course);
        $this->assertSame([null], array_column(array_column($context->methods, 'price'), 'name'), 'The control: one block.');
        $this->assertStringNotContainsString($name, $html);
    }

    /**
     * A paid choice of a stacked chooser is never told it has "no closing date or limit of places": a payment has no
     * places to fill. An application beside it, with neither, is still told so: the control in the same chooser.
     */
    public function test_a_paid_choice_is_not_told_it_has_no_limit_of_places(): void {
        global $DB;
        $this->resetAfterTest();
        if (enrol_get_plugin('apply') === null) {
            $this->markTestSkipped('enrol_apply is not installed.');
        }
        \core\plugininfo\enrol::enable_plugin('apply', true);
        $course = $this->make_course();
        $accountid = $this->make_account();
        enrol_get_plugin('apply')->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
            'name' => 'Inscrição com análise',
            'roleid' => (int) $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
        ]);
        $this->add_fee($course, $accountid, ['name' => 'Estudante com certificado']);
        $this->add_fee($course, $accountid, ['name' => 'Ouvinte sem certificado', 'cost' => '90.00']);
        $this->setUser($this->getDataGenerator()->create_user());

        [$html, , $context] = $this->serve($course);
        $this->assertSame([true], array_column($context->methods, 'ischooser'), 'The premise: one chooser.');
        $this->assertTrue($context->methods[0]['stacked'], 'The premise: long names stack.');
        $this->assertSame([null, null, null], array_column($context->methods[0]['choices'], 'offer'), 'The premise: no offer.');
        $nooffer = get_string('landing_choicenooffer', 'theme_dimensions');
        $this->assertSame(1, substr_count($html, $nooffer), 'The application alone is told it has no limit.');
    }
}
