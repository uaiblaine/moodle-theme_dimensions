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
 * Theme Dimensions - What a learner has to do in a Workshop activity now
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * The state of one learner in one Workshop activity: their work, the works to assess, and the one thing to do now.
 *
 * Every right and every deadline is asked of core's \workshop, the same questions the pages behind the buttons ask, so the
 * page offers nothing those pages refuse. What core's own page withholds is withheld here: the works to assess while an
 * example or the learner's own work comes first, and before the assessment phase.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class workshop_learner {
    /** @var string The activity is being set up. */
    public const PREPARING = 'preparing';

    /** @var string The examples come first. */
    public const EXAMPLES = 'examples';

    /** @var string A work can be sent. */
    public const SUBMIT = 'submit';

    /** @var string The deadline has passed and a late work is accepted. */
    public const SUBMIT_LATE = 'submitlate';

    /** @var string The time to send a work has not come. */
    public const SUBMIT_NOT_OPEN = 'submitnotopen';

    /** @var string The deadline has passed with no work sent. */
    public const SUBMIT_OVER = 'submitover';

    /** @var string The work is sent and can be changed. */
    public const SENT = 'sent';

    /** @var string The work is sent and can no longer be changed. */
    public const SENT_FINAL = 'sentfinal';

    /** @var string Assessing asks for a work of one's own, which can no longer be sent. */
    public const NEEDS_WORK = 'needswork';

    /** @var string There are works to assess. */
    public const ASSESS = 'assess';

    /** @var string There are works to assess, and the assessment has not opened. */
    public const ASSESS_NOT_OPEN = 'assessnotopen';

    /** @var string The assessment deadline has passed with something left to assess, or with nothing received. */
    public const ASSESS_OVER = 'assessover';

    /** @var string Everything received is assessed. */
    public const ASSESS_DONE = 'assessdone';

    /** @var string Nothing to assess has been received. */
    public const ASSESS_NONE = 'assessnone';

    /** @var string workshopallocation_live is looking for a work to assess. */
    public const WAITING = 'waiting';

    /** @var string workshopallocation_live can give nothing to somebody in no group of the activity. */
    public const OUTSIDE = 'outside';

    /** @var string The phase asks nothing of this learner. */
    public const NOTHING = 'nothing';

    /** @var string The grades are being calculated. */
    public const EVALUATING = 'evaluating';

    /** @var string The activity is closed. */
    public const CLOSED = 'closed';

    /** @var bool Whether the learner sends a work in this activity. */
    public readonly bool $submits;

    /** @var \stdClass|null The learner's work, as \workshop::get_submission_by_author() returns it. */
    public readonly ?\stdClass $submission;

    /** @var bool Whether the learner's work can be changed now. */
    public readonly bool $editable;

    /** @var array The examples the page shows, by id, as \workshop::get_examples_for_reviewer() returns them. */
    public readonly array $examples;

    /** @var bool Whether the examples stand between the learner and what comes next. */
    public readonly bool $examplesfirst;

    /** @var array The works to assess the page shows, by assessment id, the ones still to assess first. */
    public readonly array $assessments;

    /** @var array The part of them not assessed yet. */
    public readonly array $pending;

    /** @var bool Whether an assessment can be made or changed now. */
    public readonly bool $assessing;

    /** @var string One of the states above. */
    public readonly string $state;

    /**
     * Read the state.
     *
     * @param \workshop $workshop The activity.
     * @param int $userid The learner, who is the current user: core's checks of the examples ask about nobody else.
     */
    public function __construct(
        /** @var \workshop The activity. */
        public readonly \workshop $workshop,
        /** @var int The learner. */
        public readonly int $userid,
    ) {
        $this->submits = has_capability('mod/workshop:submit', $workshop->context, $userid);
        $this->submission = $workshop->get_submission_by_author($userid) ?: null;

        // Core shows the examples in two phases, and in the assessment phase only to those who sent a work when they are
        // asked for before assessing.
        $required = $workshop->useexamples && (
            $workshop->phase == \workshop::PHASE_SUBMISSION && $workshop->examplesmode == \workshop::EXAMPLES_BEFORE_SUBMISSION
            || $workshop->phase == \workshop::PHASE_ASSESSMENT && $workshop->examplesmode == \workshop::EXAMPLES_BEFORE_ASSESSMENT
        );
        // The page of an example opens only to who may assess (exsubmission.php), which core's list does not ask.
        $shown = in_array($workshop->phase, [\workshop::PHASE_SUBMISSION, \workshop::PHASE_ASSESSMENT])
            && $this->submits
            && has_capability('mod/workshop:peerassess', $workshop->context, $userid)
            && $workshop->assessing_examples_allowed()
            && !($required && $workshop->phase == \workshop::PHASE_ASSESSMENT && !$this->submission);
        $this->examples = $shown ? $workshop->get_examples_for_reviewer($userid) : [];
        $this->examplesfirst = $required && $this->next_example() !== null;
        $this->editable = $this->submission && !$this->examplesfirst && $workshop->modifying_submission_allowed($userid);

        // The page that assesses asks the same question before it opens (assessment.php).
        $received = [];
        if (
            $workshop->phase > \workshop::PHASE_ASSESSMENT
            || $workshop->phase == \workshop::PHASE_ASSESSMENT && $workshop->check_examples_assessed_before_assessment($userid)[0]
        ) {
            $received = $workshop->get_assessments_by_reviewer($userid);
            // Core gives them no order.
            ksort($received);
        }
        $this->pending = array_filter($received, static fn(\stdClass $assessment): bool => $assessment->grade === null);
        $this->assessments = $this->pending + $received;
        $this->assessing = $workshop->assessing_allowed($userid);

        $this->state = match ((int) $workshop->phase) {
            \workshop::PHASE_SETUP => self::PREPARING,
            \workshop::PHASE_SUBMISSION => $this->submission_state(),
            \workshop::PHASE_ASSESSMENT => $this->assessment_state(),
            \workshop::PHASE_EVALUATION => self::EVALUATING,
            default => self::CLOSED,
        };
    }

    /**
     * The first example not assessed yet.
     *
     * @return \stdClass|null
     */
    public function next_example(): ?\stdClass {
        foreach ($this->examples as $example) {
            if ($example->grade === null) {
                return $example;
            }
        }
        return null;
    }

    /**
     * What to do while works are being sent.
     *
     * @return string A state.
     */
    private function submission_state(): string {
        if (!$this->submits) {
            return self::NOTHING;
        }
        if ($this->submission) {
            return match (true) {
                $this->examplesfirst => self::EXAMPLES,
                $this->editable => self::SENT,
                default => self::SENT_FINAL,
            };
        }
        if (!$this->workshop->creating_submission_allowed($this->userid)) {
            return $this->workshop->submissionstart > time() ? self::SUBMIT_NOT_OPEN : self::SUBMIT_OVER;
        }
        if ($this->examplesfirst) {
            return self::EXAMPLES;
        }
        return $this->examples_forbid_sending() ? self::NOTHING : $this->sending_state();
    }

    /**
     * What to do while works are being assessed.
     *
     * A learner without a work who may still send one does that first, as on core's page: it can be what lets them assess,
     * and the works they received stay listed under it.
     *
     * @return string A state.
     */
    private function assessment_state(): string {
        if (
            $this->submits
            && !$this->submission
            && $this->workshop->creating_submission_allowed($this->userid)
            && !$this->examples_forbid_sending()
        ) {
            return $this->sending_state();
        }
        [, $notice] = $this->workshop->check_examples_assessed_before_assessment($this->userid);
        if ($notice === 'exampleneedsubmission') {
            return self::NEEDS_WORK;
        }
        if ($this->examplesfirst) {
            return self::EXAMPLES;
        }
        $over = $this->workshop->assessmentend && $this->workshop->assessmentend < time() && !$this->assessing;
        if ($this->pending) {
            return match (true) {
                $this->assessing => self::ASSESS,
                $over => self::ASSESS_OVER,
                default => self::ASSESS_NOT_OPEN,
            };
        }
        if ($over) {
            return $this->assessments ? self::ASSESS_DONE : self::ASSESS_OVER;
        }
        $live = $this->live_state();
        if ($live !== null) {
            return $live;
        }
        if ($this->assessments) {
            return self::ASSESS_DONE;
        }
        return has_capability('mod/workshop:peerassess', $this->workshop->context, $this->userid)
            ? self::ASSESS_NONE
            : self::NOTHING;
    }

    /**
     * Whether the page that sends a work would refuse it for an example left to assess.
     *
     * That page asks in every phase (submission.php), while the examples can be assessed only in the first of them. The
     * question is \workshop::check_examples_assessed_before_submission()'s, which writes the missing assessments as it asks.
     *
     * @return bool
     */
    private function examples_forbid_sending(): bool {
        if (!$this->workshop->useexamples || $this->workshop->examplesmode != \workshop::EXAMPLES_BEFORE_SUBMISSION) {
            return false;
        }
        return (bool) array_filter(
            $this->workshop->get_examples_for_reviewer($this->userid),
            static fn(\stdClass $example): bool => $example->grade === null
        );
    }

    /**
     * A work can be sent: in time, or late.
     *
     * @return string A state.
     */
    private function sending_state(): string {
        return $this->workshop->submissionend && $this->workshop->submissionend < time() ? self::SUBMIT_LATE : self::SUBMIT;
    }

    /**
     * What workshopallocation_live says about a learner with nothing to assess, where the activity uses it.
     *
     * The plugin is optional, and its states are the values it prints in data-state, pinned by its own tests.
     *
     * @return string|null A state, null when the plugin has nothing to add.
     */
    private function live_state(): ?string {
        $participant = '\\workshopallocation_live\\local\\participant';
        if (!class_exists($participant)) {
            return null;
        }
        return match ((new $participant($this->workshop, $this->userid))->state) {
            'waiting' => self::WAITING,
            'outside' => self::OUTSIDE,
            default => null,
        };
    }
}
