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
 * Theme Dimensions - Whose page a competency page is, and what its person header may say
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\competency;

use core\output\renderer_base;
use core_competency\api;
use core_competency\plan;
use core_competency\user_competency;
use core_competency\user_evidence;
use core_user\fields;
use report_competency\output\user_course_navigation;
use theme_dimensions\local\plaintext;
use tool_lp\output\user_competency_course_navigation;

/**
 * The competency pages about one learner ({@see PAGES}): who the learner is, and the facts the header over the page tells
 * of them ({@see \theme_dimensions\output\person_header}).
 *
 * {@see current()} is the one decision. Everything the header changes on a page asks it: the header itself, core's
 * navigation it takes the place of, the plan's name it says. Null leaves the page as core draws it, and is the answer
 *
 * - on any page not listed, whatever its header is;
 * - where core does not name the learner to this reader (`\core\user::can_view_profile()`);
 * - on the two pages of a course, for a learner on their own page, whom the navigation bar names already, and for a
 *   reader core refuses the learner's ratings there, which its pages say only after the heading ({@see reads()});
 * - on a plan's pages, where the plan named in the address is not this learner's.
 *
 * On those two pages a reader who may read the class ({@see classreport::may_view()}) has the other learners in the header,
 * in the place of core's navigation ({@see $class}); any other, a mentor or a parent, keeps core's navigation under it.
 *
 * The learner is the one core shows, read from the page: its context on the pages of a person, and on those of a course
 * the page's own address, which core writes with the learner it settled on (the request may name one outside the group).
 * Every fact is asked through core's competency API, which checks the reader again, and a fact it refuses is left out.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class personpage {
    /** @var string The learning plans of a person. */
    public const PLANS = 'plans';

    /** @var string One learning plan. */
    public const PLAN = 'plan';

    /** @var string One competency of a learning plan. */
    public const PLANCOMPETENCY = 'plancompetency';

    /** @var string The evidence of prior learning. */
    public const EVIDENCE = 'evidence';

    /** @var string One competency of a person. */
    public const COMPETENCY = 'competency';

    /** @var string The breakdown report of a course, for one learner. */
    public const REPORT = 'report';

    /** @var string One competency of a learner in a course. */
    public const COURSECOMPETENCY = 'coursecompetency';

    /** @var array The pages that have the header: core's page type => what the page is. */
    public const PAGES = [
        'admin-tool-lp-plans' => self::PLANS,
        'admin-tool-lp-plan' => self::PLAN,
        'admin-tool-lp-user_competency_in_plan' => self::PLANCOMPETENCY,
        'admin-tool-lp-user_evidence_list' => self::EVIDENCE,
        'admin-tool-lp-user_competency' => self::COMPETENCY,
        'report-competency-index' => self::REPORT,
        'admin-tool-lp-user_competency_in_course' => self::COURSECOMPETENCY,
    ];

    /** @var array On a course's page, the parameter of its address that names the learner. */
    private const LEARNER = [self::REPORT => classreport::PARAM_USER, self::COURSECOMPETENCY => 'userid'];

    /** @var array On a plan's page, the parameter of its address that names the plan. */
    private const PLANPARAM = [self::PLAN => 'id', self::PLANCOMPETENCY => 'planid'];

    /** @var \WeakMap|null The decisions of this request: a page => [viewer and address => the page or null]. */
    private static ?\WeakMap $decided = null;

    /** @var array|null Core's navigation of the page with the group its learners were read under, once exported. */
    private ?array $navigation = null;

    /**
     * Constructor; {@see current()} is the way in.
     *
     * @param \moodle_page $page The page.
     * @param string $kind What the page is, one of {@see PAGES}.
     * @param \stdClass $user The learner: the name, the picture and the identity fields this reader may see.
     * @param plan|null $plan The plan a plan's page is about.
     * @param bool $class Whether the reader may read the whole class of a course's page.
     */
    private function __construct(
        /** @var \moodle_page The page. */
        private readonly \moodle_page $page,
        /** @var string What the page is. */
        public readonly string $kind,
        /** @var \stdClass The learner. */
        public readonly \stdClass $user,
        /** @var plan|null The plan. */
        public readonly ?plan $plan,
        /** @var bool Whether the other learners are the header's: a course's page, read by who may read its class. */
        public readonly bool $class,
    ) {
    }

    /**
     * The learner a page is about, when it has the person header for the current user.
     *
     * @param \moodle_page $page The page.
     * @return self|null Null where the page stays as core draws it.
     */
    public static function current(\moodle_page $page): ?self {
        global $USER;

        $kind = self::PAGES[$page->pagetype] ?? null;
        if ($kind === null || !$page->has_set_url()) {
            return null;
        }
        self::$decided ??= new \WeakMap();
        $known = self::$decided[$page] ?? [];
        $key = (int) $USER->id . '|' . $page->url->out(false);
        if (!array_key_exists($key, $known)) {
            $known[$key] = self::decide($page, $kind);
            self::$decided[$page] = $known;
        }

        return $known[$key];
    }

    /**
     * The decision of {@see current()}.
     *
     * @param \moodle_page $page The page.
     * @param string $kind What it is.
     * @return self|null
     */
    private static function decide(\moodle_page $page, string $kind): ?self {
        $param = self::LEARNER[$kind] ?? null;
        $context = $page->context;
        // Core's error page keeps the type of the page that failed, which may have had no context of its own yet.
        if ((int) $context->contextlevel !== ($param === null ? CONTEXT_USER : CONTEXT_COURSE)) {
            return null;
        }
        $userid = $param === null ? (int) $context->instanceid : (int) $page->url->param($param);
        $class = $param !== null && classreport::may_view($context);
        if ($param !== null && !$class && !self::reads($userid, $context)) {
            return null;
        }
        $user = self::learner($userid, $context);
        // The course is core's own argument: in one, the profile is judged by what the reader may see there.
        if ($user === null || !\core\user::can_view_profile($user, $param === null ? null : $page->course)) {
            return null;
        }
        $plan = null;
        if (isset(self::PLANPARAM[$kind])) {
            $plan = self::read_plan((int) $page->url->param(self::PLANPARAM[$kind]));
            // The competency page takes the learner and the plan from two parameters that core does not compare.
            if ($plan === null || (int) $plan->get('userid') !== (int) $user->id) {
                return null;
            }
        }

        return new self($page, $kind, $user, $plan, $class);
    }

    /**
     * Whether a reader who may not read the class is somebody else whom core shows this learner's ratings in the course.
     *
     * Core's own check, `api::list_user_competencies_in_course()`, asked here because the breakdown report prints the
     * heading before it, and because the count of the header asks core only whether the reader sees the course's
     * competencies, which every learner of it does.
     *
     * @param int $userid The learner.
     * @param \context $context The course's context.
     * @return bool
     */
    private static function reads(int $userid, \context $context): bool {
        global $USER;

        return $userid > 0
            && $userid !== (int) $USER->id
            && has_any_capability(classreport::COURSEVIEW, $context)
            && user_competency::can_read_user_in_course($userid, (int) $context->instanceid);
    }

    /**
     * A learner's row: what their name, their picture and the identity fields this reader may see are made of.
     *
     * @param int $userid The learner.
     * @param \context $context The page's context, which decides the identity fields.
     * @return \stdClass|null
     */
    private static function learner(int $userid, \context $context): ?\stdClass {
        global $DB;

        if ($userid <= 0) {
            return null;
        }
        $sql = fields::for_identity($context)->with_name()->with_userpic()->including('deleted')
            ->get_sql('u', true, '', '', false);

        return $DB->get_record_sql(
            "SELECT {$sql->selects} FROM {user} u {$sql->joins} WHERE u.id = :dimuserid",
            $sql->params + ['dimuserid' => $userid]
        ) ?: null;
    }

    /**
     * A plan, through core's own check of who reads it.
     *
     * @param int $planid The plan.
     * @return plan|null Null for none, or for one this reader may not read: core's page answers that.
     */
    private static function read_plan(int $planid): ?plan {
        try {
            return $planid > 0 ? api::read_plan($planid) : null;
        } catch (\moodle_exception) {
            return null;
        }
    }

    /**
     * Whether the page belongs to a course, whose name is the page's title, and not to the learner.
     *
     * @return bool
     */
    public function in_course(): bool {
        return isset(self::LEARNER[$this->kind]);
    }

    /**
     * The learner's name as this reader reads it on this page, plain.
     *
     * @return string
     */
    public function name(): string {
        return fullname($this->user, has_capability('moodle/site:viewfullnames', $this->page->context));
    }

    /**
     * Whether a heading the page prints is the name of the plan, which the header says already.
     *
     * @param string $text The heading's text, as core formats the plan's name.
     * @return bool
     */
    public function says_heading(string $text): bool {
        return $this->kind === self::PLANCOMPETENCY
            && $text === format_string($this->plan->get('name'), true, ['context' => $this->page->context]);
    }

    /**
     * The learner's identity fields this reader may see, plain, or '' (`moodle/site:viewuseridentity`).
     *
     * Core's pages do not print them, so the capability alone does not decide: see {@see identifies()}.
     *
     * @return string
     */
    public function identity(): string {
        if (!$this->identifies()) {
            return '';
        }

        return classreport::identity($this->user, fields::get_identity_fields($this->page->context));
    }

    /**
     * Whether the page may tell the learner's identity fields to this reader.
     *
     * In a course, where the class report lists this learner to them, with the same fields: a role that outlived its
     * enrolment, a mentor's role and a tutor of no group list nobody there. On the pages of a person, where core lets them
     * read what the page is about, which two of its pages ask only after their heading (plans.php, user_evidence_list.php).
     *
     * @return bool
     */
    private function identifies(): bool {
        global $DB;

        $userid = (int) $this->user->id;
        if (!$this->in_course()) {
            return match ($this->kind) {
                self::PLANS => plan::can_read_user($userid) || plan::can_read_user_draft($userid),
                self::EVIDENCE => user_evidence::can_read_user($userid),
                default => true,
            };
        }
        if (!$this->class) {
            return false;
        }
        [$sql, $params] = classreport::learners($this->page->context, 'u.id', 0);

        return $DB->record_exists_sql(
            "SELECT 1 FROM {user} u WHERE u.id = :dimuserid AND {$sql}",
            $params + ['dimuserid' => $userid]
        );
    }

    /**
     * How many competencies the learner is proficient in: of the plan, or of the course.
     *
     * A constant number of statements, whatever the number of competencies.
     *
     * @return array|null [proficient, all], or null where the page states none.
     */
    public function progress(): ?array {
        try {
            if ($this->kind === self::REPORT) {
                $courseid = (int) $this->page->course->id;

                return [
                    (int) api::count_proficient_competencies_in_course_for_user($courseid, (int) $this->user->id),
                    (int) api::count_competencies_in_course($courseid),
                ];
            }
            if ($this->plan === null) {
                return null;
            }
            $competencies = api::list_plan_competencies($this->plan);
        } catch (\moodle_exception) {
            return null;
        }
        // A completed plan keeps the ratings of the day it was completed, as core's page of it shows.
        $proficient = array_filter($competencies, static fn(\stdClass $row): bool =>
            (bool) ($row->usercompetencyplan ?? $row->usercompetency)->get('proficiency'));

        return [count($proficient), count($competencies)];
    }

    /**
     * The learner's plans with a due date still to come, the soonest first, among those this reader may see.
     *
     * Every status is listed, each with whether it is active: completing the first one on the page makes the next one
     * the answer, and activating a draft may put it first (amd/src/personheader.js). One statement.
     *
     * @return array|null Each: id, name (plain), date, active; null where the page states none.
     */
    public function due(): ?array {
        if ($this->kind !== self::PLANS) {
            return null;
        }
        try {
            $plans = api::list_user_plans((int) $this->user->id);
        } catch (\moodle_exception) {
            return null;
        }
        $now = \core\di::get(\core\clock::class)->time();
        $plans = array_filter($plans, static fn(plan $plan): bool => (int) $plan->get('duedate') >= $now);
        usort($plans, static fn(plan $a, plan $b): int =>
            [(int) $a->get('duedate'), (int) $a->get('id')] <=> [(int) $b->get('duedate'), (int) $b->get('id')]);

        return array_map(static fn(plan $plan): array => [
            'id' => (int) $plan->get('id'),
            'name' => plaintext::format($plan->get('name'), $plan->get_context()),
            'date' => userdate($plan->get('duedate'), get_string('strftimedate', 'langconfig')),
            'active' => (int) $plan->get('status') === plan::STATUS_ACTIVE,
        ], $plans);
    }

    /**
     * Core's navigation of a course's page, exported once for the header and for what is left of the navigation.
     *
     * Its list of learners is the page's: core's, in core's order, of the group in force, which is read before the
     * export because core's group menu may write another one into the session.
     *
     * @param renderer_base $output The renderer.
     * @return \stdClass Core's export.
     */
    public function navigation(renderer_base $output): \stdClass {
        if ($this->navigation === null) {
            $course = $this->page->course;
            $current = groups_get_course_group($course);
            [$group] = classreport::link_group($course, $current === false ? null : (int) $current, 'u');
            $script = new \moodle_url($this->page->url->out_omit_querystring());
            $nav = $this->kind === self::REPORT
                ? new user_course_navigation((int) $this->user->id, (int) $course->id, $script, $this->moduleid())
                : new user_competency_course_navigation(
                    (int) $this->user->id,
                    $this->competencyid(),
                    (int) $course->id,
                    $script
                );
            $this->navigation = [$nav->export_for_template($output), $group];
        }

        return $this->navigation[0];
    }

    /**
     * The group every link of the page to a learner has to name ({@see classreport::link_group()}).
     *
     * @param renderer_base $output The renderer.
     * @return int|null Null in a course without groups.
     */
    public function group(renderer_base $output): ?int {
        $this->navigation($output);

        return $this->navigation[1];
    }

    /**
     * The learners before and after this one: those of core's list, in the order of the class report and of its picker,
     * which is by the name as it is written and not, as core's, by the surname.
     *
     * @param renderer_base $output The renderer.
     * @return array 'previous' and 'next', each ['name' => plain, 'url' => string], or missing at an end of the list;
     *     empty for a reader who may not read the class.
     */
    public function neighbours(renderer_base $output): array {
        if (!$this->class) {
            return [];
        }
        $listed = array_column((array) $this->navigation($output)->users, null, 'id');
        $users = [];
        foreach (classreport::ordered($this->page->context, (int) $this->group($output)) as $id) {
            if (isset($listed[$id])) {
                $users[] = $listed[$id];
            }
        }
        $place = array_search((int) $this->user->id, array_map('intval', array_column($users, 'id')), true);
        $found = [];
        foreach ($place === false ? [] : ['previous' => $place - 1, 'next' => $place + 1] as $side => $index) {
            if (isset($users[$index])) {
                $found[$side] = [
                    'name' => (string) $users[$index]->fullname,
                    'url' => classreport::learner_url(
                        (int) $this->page->course->id,
                        (int) $users[$index]->id,
                        $this->moduleid(),
                        $this->group($output),
                        $this->competencyid()
                    )->out(false),
                ];
            }
        }

        return $found;
    }

    /**
     * The course of a course's page.
     *
     * @return int
     */
    public function courseid(): int {
        return (int) $this->page->course->id;
    }

    /**
     * The activity the breakdown report is filtered by, or 0.
     *
     * @return int
     */
    public function moduleid(): int {
        return $this->kind === self::REPORT ? max(0, (int) $this->page->url->param('mod')) : 0;
    }

    /**
     * The competency a learner's page in a course is about, or 0 on any other page.
     *
     * @return int
     */
    public function competencyid(): int {
        return $this->kind === self::COURSECOMPETENCY ? max(0, (int) $this->page->url->param('competencyid')) : 0;
    }
}
