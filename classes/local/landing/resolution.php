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
 * Theme Dimensions - The resolved enrolment state of the landing page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

/**
 * What the enrolment area of the landing page shows the current user.
 *
 * One of six states, plus the usable methods where applicable. STATE_OPEN
 * with only TYPE_FALLBACK methods is provisional: {@see request::handle()}
 * calls each fallback's enrol_page_hook() before output starts, and the page
 * downgrades to STATE_CLOSED when every hook returns falsy.
 *
 * The state says what the area offers; the relationship says what the
 * viewer's own rows are, in local_unlistedcourses' vocabulary, so the page can
 * add the note that goes with it - a waiting list under the pending state, a
 * suspension or an ended enrolment above whatever methods are open or closed -
 * without a state of its own for each, which would take the methods and the
 * mobile bar away from them. The prerequisite is the course a conditional
 * enrolment waits for, when no method is open. A suspension that is a program
 * holding the course back is told apart by when the program releases it
 * ({@see $unlocksat}), so the page sends the viewer to their program rather than
 * calling the enrolment suspended. Whether a visitor has a login
 * way in decides whether the visitor's page leads with the login button at all.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class resolution {
    /** @var string Not logged in (or browsing as the guest account): the CTA is the login. */
    public const STATE_VISITOR = 'visitor';

    /** @var string Actively enrolled: the CTA is the course itself. */
    public const STATE_ENROLLED = 'enrolled';

    /** @var string Enrolled from a later date: the course opens on that date; another method may be offered meanwhile. */
    public const STATE_SCHEDULED = 'scheduled';

    /** @var string An enrol_apply application is waiting for a decision. */
    public const STATE_PENDING = 'pending';

    /** @var string At least one method is usable right now. */
    public const STATE_OPEN = 'open';

    /** @var string No method is usable: the area shows the contact fallback. */
    public const STATE_CLOSED = 'closed';

    /**
     * Constructor.
     *
     * @param string $state One of the STATE_* constants.
     * @param method[] $methods The usable methods, in instance sortorder.
     * @param int|null $appliedtime When the pending application was submitted (STATE_PENDING only).
     * @param int|null $startsat When the enrolment starts (STATE_SCHEDULED only).
     * @param int|null $endsat When the enrolment ends, 0 or null for no end (STATE_SCHEDULED), or ended (an expired relationship).
     * @param string $relationship The viewer's relationship, a RELATIONSHIP_* value of local_unlistedcourses.
     * @param int|null $prerequisiteid The course a conditional enrolment waits for, when no method is open.
     * @param \stdClass[] $offers The instances a visitor is told the seats and deadline of (STATE_VISITOR only).
     * @param bool $loginwayin Whether logging in could lead a visitor to an enrolment, an application, a payment or a
     *   prerequisite (STATE_VISITOR only; true elsewhere, where nobody is asked to log in).
     * @param int|null $unlocksat For a viewer who has the course locked in a program, when the program releases it: a
     *   timestamp, or 0 for "after the previous step"; null for anybody else.
     * @param method[] $prices The paid instances a visitor is told the price of (STATE_VISITOR only): enrol_fee ones as
     *   TYPE_FEE, enrol_paypal ones as TYPE_FALLBACK, each with its cost. Never a way in: nothing arms a payment for them.
     * @param bool $freewayin Whether a visitor could enter for free, through guest access with no password or a free
     *   method open to anybody (STATE_VISITOR only; false elsewhere, where the card's own methods say it).
     * @param \stdClass[] $openways The instances any account that logs in may try now (STATE_VISITOR only): their windows are
     *   open and they have places. Unlike $loginwayin it counts no plugin the theme cannot read the dates of.
     */
    public function __construct(
        /** @var string One of the STATE_* constants. */
        public readonly string $state,
        /** @var method[] The usable methods, in instance sortorder. */
        public readonly array $methods = [],
        /** @var int|null When the pending application was submitted (STATE_PENDING only). */
        public readonly ?int $appliedtime = null,
        /** @var int|null When the enrolment starts (STATE_SCHEDULED only). */
        public readonly ?int $startsat = null,
        /** @var int|null When the enrolment ends (STATE_SCHEDULED), or ended (an expired relationship). */
        public readonly ?int $endsat = null,
        /** @var string The viewer's relationship, a RELATIONSHIP_* value of local_unlistedcourses. */
        public readonly string $relationship = 'none',
        /** @var int|null The course a conditional enrolment waits for, when no method is open. */
        public readonly ?int $prerequisiteid = null,
        /** @var \stdClass[] The instances a visitor is told the seats and deadline of (STATE_VISITOR only). */
        public readonly array $offers = [],
        /** @var bool Whether logging in could lead a visitor anywhere on the course (STATE_VISITOR only). */
        public readonly bool $loginwayin = true,
        /** @var int|null When a program releases the course to a viewer who has it locked there; null when not locked. */
        public readonly ?int $unlocksat = null,
        /** @var method[] The paid instances a visitor is told the price of (STATE_VISITOR only), never offered. */
        public readonly array $prices = [],
        /** @var bool Whether a visitor could enter for free (STATE_VISITOR only), so no price stands beside the login. */
        public readonly bool $freewayin = false,
        /** @var \stdClass[] The instances any account that logs in may try now (STATE_VISITOR only). */
        public readonly array $openways = [],
    ) {
    }

    /**
     * The same person on a page that lets nobody in: no method, no price and nothing a login would lead to.
     *
     * What their own rows say stays. The caller asks for this before any method's hook is called, so none is.
     *
     * @return self
     */
    public function without_ways(): self {
        return new self(
            $this->state === self::STATE_OPEN ? self::STATE_CLOSED : $this->state,
            [],
            $this->appliedtime,
            $this->startsat,
            $this->endsat,
            $this->relationship,
            loginwayin: false,
            unlocksat: $this->unlocksat
        );
    }

    /**
     * The same person, a visitor, on a page that says by itself that logging in leads to no registration now.
     *
     * Guest access stays, and is the card's own action then.
     *
     * @return self
     */
    public function without_login(): self {
        return new self($this->state, $this->methods, loginwayin: false, freewayin: $this->freewayin);
    }
}
