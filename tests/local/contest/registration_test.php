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
 * Theme Dimensions - What the card of a selection says of registering, line by line
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

use local_unlistedcourses\access;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\landing\method;
use theme_dimensions\local\landing\resolution;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/board_fixture.php');

/**
 * The card joins what the board says to everybody with what this person can do.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(registration::class)]
#[CoversClass(resolution::class)]
final class registration_test extends \advanced_testcase {
    use board_fixture;

    /**
     * An enrolment method.
     *
     * @param int $id Its id.
     * @param string|null $end Its deadline.
     * @return \stdClass
     */
    private static function instance(int $id, ?string $end = null): \stdClass {
        return (object) ['id' => $id, 'enrol' => 'self', 'enrolenddate' => $end === null ? 0 : self::at($end)];
    }

    /**
     * A visitor.
     *
     * @param array $ways The methods anybody who logs in may try.
     * @param bool $loginwayin What the theme says of logging in.
     * @return resolution
     */
    private static function visitor(array $ways = [], bool $loginwayin = true): resolution {
        return new resolution(resolution::STATE_VISITOR, loginwayin: $loginwayin, openways: $ways);
    }

    /**
     * An account with these methods.
     *
     * @param method[] $methods The methods.
     * @return resolution
     */
    private static function account(array $methods = []): resolution {
        return new resolution($methods ? resolution::STATE_OPEN : resolution::STATE_CLOSED, $methods);
    }

    /**
     * Schedules, and what the card says to who cannot register.
     *
     * @return array
     */
    public static function closed(): array {
        $bound = fn(string $moment, ?string $start, ?string $end): array
            => self::stage('Registration', $moment, $start, $end, ['enrolid' => 7]);
        $over = $bound('over', '2026-10-01', '2026-10-30 23:59');
        $soon = $bound('coming', '2026-12-01 10:00', '2026-12-12 23:59');
        $later = $bound('coming', '2026-12-20', '2026-12-31 23:59');
        $open = $bound('open', '2026-11-01', '2026-12-12 23:59');
        $freeover = self::stage('Test', 'over', '2026-11-01', '2026-11-02 23:59');
        $freesoon = self::stage('Test', 'coming', '2026-12-01', '2026-12-02 23:59');
        return [
            'to open' => [[$later, $soon], registration::SOON, 'Registration opens on 01 December 2026, at 10:00.'],
            'a second round' => [[$over, $later], registration::SOON, 'Registration opens on 20 December 2026.'],
            'one of two is open' => [[$open, $later], registration::THEME, null],
            'over, by the last of them' => [
                [$over, $bound('over', '2026-11-01', '2026-11-20 18:00'), $freesoon],
                registration::OVER, 'Registration ended on 20 November 2026, at 18:00.',
            ],
            'a method switched off after its end' => [
                [$bound('paused', '2026-10-01', '2026-10-30 23:59')],
                registration::OVER, 'Registration ended on 30 October 2026.',
            ],
            'a method switched off before its end' => [
                [$over, $bound('paused', '2026-11-01', '2026-12-30 23:59')], registration::THEME, null,
            ],
            'one with no date' => [[$over, $bound('undated', null, null)], registration::THEME, null],
            'no stage people register in' => [[$freeover, $freesoon], registration::THEME, null],
            'no stage' => [[], registration::THEME, null],
        ];
    }

    /**
     * Somebody who cannot register is told when it opens or when it ended, and the theme's own reason otherwise.
     *
     * @param array $stages The stages.
     * @param string $state What is decided.
     * @param string|null $text What the card says.
     */
    #[DataProvider('closed')]
    public function test_somebody_who_cannot_register(array $stages, string $state, ?string $text): void {
        $guest = self::account([method::for_guest(self::instance(1), false)]);
        // For a visitor another plugin's method is on, which the theme cannot read the dates of.
        foreach (['account' => self::account(), 'guest access' => $guest, 'visitor' => self::visitor()] as $who => $resolution) {
            $registration = new registration($this->board($stages), $resolution, []);
            $this->assertSame($state, $registration->state, $who);
            $this->assertSame($text, $registration->export()['text'] ?? null, $who);
        }
        // A visitor is asked to log in to register only where the theme speaks, and guest access stays.
        $this->assertSame($state === registration::THEME, $registration->resolution()->loginwayin);
    }

    /**
     * Somebody who can register is told so, whatever the stages say.
     */
    public function test_somebody_who_can_register(): void {
        $over = $this->board([self::stage('Registration', 'over', '2026-10-01', '2026-10-30 23:59', ['enrolid' => 7])]);
        $way = self::instance(8, '2026-12-12 23:59');
        $says = fn(resolution $resolution, array $widgets = []): ?string
            => (new registration($over, $resolution, $widgets))->export()['text'];
        $visitor = 'You log in or create your account and come back to finish.';

        $this->assertSame('Until 12 December 2026, at 23:59.', $says(self::account([method::for_self($way, false)])));
        $this->assertSame("Until 12 December 2026, at 23:59. {$visitor}", $says(self::visitor([$way])));
        $this->assertSame($visitor, $says(self::visitor([$way, self::instance(9)])), 'Each has its own deadline.');
        $this->assertNull($says(self::account([method::for_self(self::instance(9), false)])));

        // A method the theme has no card for counts when it draws something.
        $widget = self::account([method::for_fallback($way)]);
        $this->assertSame(registration::OPEN, (new registration($over, $widget, [8 => '<p>Press</p>']))->state);
        $this->assertSame(registration::OVER, (new registration($over, $widget, []))->state);
    }

    /**
     * A selection that is suspended or cancelled registers nobody.
     */
    public function test_a_selection_that_does_not_go_on(): void {
        $notice = ['name' => 'Announcement no. 4', 'url' => 'https://example.com/notice/4'];
        $stages = [self::stage('Registration', 'coming', '2026-12-01', '2026-12-12 23:59', ['enrolid' => 7])];
        $says = fn(string $state, ?array $notice): array => array_filter((new registration(
            $this->board($stages, ['situation' => ['state' => $state, 'notice' => $notice]]),
            self::account()->without_ways(),
            []
        ))->export());
        $this->assertSame([
            'label' => 'Suspended', 'tone' => 'pending', 'text' => 'Announcement no. 4',
            'button' => ['label' => 'Read the notice', 'url' => 'https://example.com/notice/4'],
        ], $says('suspended', $notice));
        $this->assertSame('Cancelled', $says('cancelled', $notice)['label']);
        $this->assertSame([
            'label' => 'Suspended', 'tone' => 'pending',
            'text' => 'Nobody registers on this page while the selection is suspended.',
        ], $says('suspended', null));
        $this->assertSame('The selection was cancelled, and nobody registers any more.', $says('cancelled', null)['text']);
    }

    /**
     * Whoever has a row of their own reads what the theme says of it, going on or not.
     */
    public function test_somebody_with_a_row_of_their_own(): void {
        $way = [method::for_self(self::instance(8), false)];
        $rows = [
            'enrolled' => new resolution(resolution::STATE_ENROLLED),
            'pending' => new resolution(resolution::STATE_PENDING, $way, 1),
            'waiting' => new resolution(resolution::STATE_PENDING, $way, 1, relationship: access::RELATIONSHIP_WAITLISTED),
            'scheduled' => new resolution(resolution::STATE_SCHEDULED, $way, null, 1),
            'suspended' => new resolution(resolution::STATE_OPEN, $way, relationship: access::RELATIONSHIP_SUSPENDED),
            'ended' => new resolution(resolution::STATE_OPEN, $way, relationship: access::RELATIONSHIP_EXPIRED),
        ];
        foreach ($rows as $row => $resolution) {
            foreach (['running', 'suspended', 'cancelled'] as $situation) {
                $registration = new registration($this->board([], ['situation' => $situation]), $resolution, []);
                $this->assertNull($registration->export(), "{$row}, {$situation}");
            }
        }
        $control = new registration($this->board(), self::account($way), []);
        $this->assertNotNull($control->export(), 'The same method, for somebody with no row.');
    }

    /**
     * What is left of a person's state where nobody gets in.
     */
    public function test_a_resolution_without_ways(): void {
        $way = [method::for_self(self::instance(8), false)];
        $open = (new resolution(resolution::STATE_OPEN, $way, relationship: 'suspended', unlocksat: 5, prerequisiteid: 3))
            ->without_ways();
        $this->assertSame([resolution::STATE_CLOSED, [], 'suspended', 5, null], [
            $open->state, $open->methods, $open->relationship, $open->unlocksat, $open->prerequisiteid,
        ]);
        $pending = (new resolution(resolution::STATE_PENDING, $way, 11, 12, 13))->without_ways();
        $this->assertSame([resolution::STATE_PENDING, [], 11, 12, 13], [
            $pending->state, $pending->methods, $pending->appliedtime, $pending->startsat, $pending->endsat,
        ]);
        $visitor = (new resolution(
            resolution::STATE_VISITOR,
            [method::for_guest(self::instance(1), false)],
            offers: [self::instance(8)],
            prices: $way,
            freewayin: true,
            openways: [self::instance(8)]
        ))->without_ways();
        $this->assertSame([[], [], [], [], false, false], [
            $visitor->methods, $visitor->offers, $visitor->prices, $visitor->openways, $visitor->loginwayin, $visitor->freewayin,
        ]);
    }

    /**
     * A visitor always has the way to log in, in the words of the moment.
     */
    public function test_the_way_to_log_in(): void {
        $soon = [self::stage('Registration', 'coming', '2026-12-01', '2026-12-12 23:59', ['enrolid' => 7])];
        $label = fn(array $stages, resolution $who, string $situation = 'running'): ?string
            => (new registration($this->board($stages, ['situation' => $situation]), $who, []))->login_label();
        $this->assertSame('Log in', $label($soon, self::visitor()));
        $this->assertSame('I have registered: log in', $label([], self::visitor([self::instance(8)])));
        $this->assertSame('I am a candidate: log in', $label([], self::visitor()));
        $this->assertSame('I am a candidate: log in', $label($soon, self::visitor(), 'suspended'));
        $this->assertNull($label($soon, self::account()));
    }
}
