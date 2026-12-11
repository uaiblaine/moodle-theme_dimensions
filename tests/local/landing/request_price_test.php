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
     * @return \stdClass The course.
     */
    private function make_course(string $fullname = 'Gestão de Riscos & Barragens'): \stdClass {
        \core_course\customfield\course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['fullname' => $fullname]);
        \core_course\customfield\course_handler::create()->instance_form_save((object) [
            'id' => $course->id,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_COURSE,
        ]);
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
}
