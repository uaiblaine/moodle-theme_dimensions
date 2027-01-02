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
 * Theme Dimensions - One competency of one learner: the verdict, the scale, what is new and the evidence
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use core_competency\api;
use core_competency\evidence;
use core_competency\plan;
use core_competency\user_competency;
use theme_dimensions\local\competency\classreport;
use theme_dimensions\local\competency\competencylist;
use theme_dimensions\local\competency\judgement;
use theme_dimensions\local\competency\ownerredirect;
use theme_dimensions\local\plaintext;
use tool_lp\output\user_competency_summary_in_course;
use tool_lp\output\user_competency_summary_in_plan;

/**
 * The content of core's pages of a learner's competency in a plan and in a course (`user_competency_in_plan.php`,
 * `user_competency_in_course.php`), for the page and for every redraw after an action on it ({@see from_fragment()}).
 *
 * What the reader is told is core's export for the same page, which checks the reader: the rating, each piece of
 * evidence with its author and its note, the activities, the plans, the comments and which action is offered. This
 * class adds no fact about the learner but one: in a plan, the state of its other competencies
 * ({@see competencylist::of_plan()}). It puts the facts in order and into words.
 *
 * Every text is handed over plain and escaped once by the template, but for what core formats as HTML (`about`).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class learner_competency implements renderable, templatable {
    /** @var string The name of the fragment (lib.php), which amd/src/learnercompetency.js asks for. */
    public const FRAGMENT = 'learner_competency';

    /** @var int How many pieces of evidence a group shows before the rest, which opens in place. */
    public const SHOWN = 20;

    /**
     * Constructor; {@see in_plan()}, {@see in_course()} and {@see from_fragment()} are the ways in.
     *
     * @param plan|null $plan The plan, or null in a course.
     * @param int $courseid The course, or 0 in a plan.
     * @param int $userid The learner.
     * @param int $competencyid The competency.
     * @param int|null $groupid In a course, the group its links name, or null for none.
     */
    private function __construct(
        /** @var plan|null The plan. */
        private readonly ?plan $plan,
        /** @var int The course. */
        private readonly int $courseid,
        /** @var int The learner. */
        private readonly int $userid,
        /** @var int The competency. */
        private readonly int $competencyid,
        /** @var int|null The group of the links. */
        private readonly ?int $groupid,
    ) {
    }

    /**
     * A competency of a plan. The learner is the plan's owner, whoever the address named.
     *
     * @param int $planid The plan, read through core's check of its reader.
     * @param int $competencyid The competency.
     * @return self
     */
    public static function in_plan(int $planid, int $competencyid): self {
        $plan = api::read_plan($planid);

        return new self($plan, 0, (int) $plan->get('userid'), $competencyid, null);
    }

    /**
     * A competency of a course, for one learner. Core's export refuses who may not read it.
     *
     * @param int $courseid The course.
     * @param int $userid The learner.
     * @param int $competencyid The competency.
     * @param int|null $groupid The group the page's links name ({@see classreport::link_group()}), or null for none.
     * @return self
     */
    public static function in_course(int $courseid, int $userid, int $competencyid, ?int $groupid): self {
        return new self(null, $courseid, $userid, $competencyid, $groupid);
    }

    /**
     * What an action on the page asks to be drawn again, after every check the page itself makes.
     *
     * The learner is the one of the context, which the service has validated as core's own services of these pages do;
     * the other ids only say what to load. In a plan, the plan has to be that learner's. In a course, the page shows
     * somebody it can rate, of the group in force, and anybody else's address shows another learner; here that is refused.
     *
     * @param array $args The fragment's arguments: context, and as the page wrote them planid or courseid,
     *     competencyid and groupid (-1 for none).
     * @return self
     */
    public static function from_fragment(array $args): self {
        $context = $args['context'];
        if (isguestuser()) {
            throw new \require_login_exception('Guests are not allowed here.');
        }
        api::require_enabled();
        $planid = (int) ($args['planid'] ?? 0);
        $courseid = (int) ($args['courseid'] ?? 0);
        $competencyid = (int) ($args['competencyid'] ?? 0);
        if (!$context instanceof \context_user || ($planid > 0) === ($courseid > 0)) {
            throw new \invalid_parameter_exception('A plan or a course of the learner of the context.');
        }
        $userid = (int) $context->instanceid;
        if ($planid > 0) {
            $asked = self::in_plan($planid, $competencyid);
            if ($asked->userid !== $userid) {
                throw new \invalid_parameter_exception('The plan is not of the learner of the context.');
            }

            return $asked;
        }
        $groupid = (int) ($args['groupid'] ?? -1);
        $groupid = $groupid < 0 ? null : $groupid;
        self::require_read($courseid, $userid);
        if (!self::on_page($courseid, $userid, $groupid)) {
            throw new \invalid_parameter_exception('The course does not show this learner to this reader.');
        }

        return self::in_course($courseid, $userid, $competencyid, $groupid);
    }

    /**
     * Refuse who may not read this learner's ratings in the course, in core's own two checks and in one answer.
     *
     * It comes before anything is asked about the learner there ({@see on_page()}): who may read none of it gets the same answer
     * for a learner of the course, for anybody else and for a course that does not exist.
     *
     * @param int $courseid The course.
     * @param int $userid The learner.
     * @return void
     */
    private static function require_read(int $courseid, int $userid): void {
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (
            !$context
            || !has_any_capability(classreport::COURSEVIEW, $context)
            || !user_competency::can_read_user_in_course($userid, $courseid)
        ) {
            throw new \required_capability_exception(\context_user::instance($userid), classreport::USERVIEW, 'nopermissions', '');
        }
    }

    /**
     * Whether core's page of a course would show this learner to this reader, and not another in their place.
     *
     * The page lists who can be rated in the group in force and answers anybody else with the first of them. This asks core's
     * own list (`get_enrolled_users()` with the gradable capability, suspended enrolments included) for one person, so that a
     * membership core hides from this reader is not told. The group is the one the page's links name, held to the reader's
     * groups ({@see classreport::groups()}), or else the session's. A reader of no group in separate groups is core's group 0,
     * which is everybody.
     *
     * @param int $courseid The course.
     * @param int $userid The learner.
     * @param int|null $groupid The group the page named, or null.
     * @return bool
     */
    private static function on_page(int $courseid, int $userid, ?int $groupid): bool {
        global $DB;

        $course = get_course($courseid);
        $groupid ??= (int) groups_get_course_group($course);
        $groups = classreport::groups($course, $groupid);
        if ($groups === [] && $groupid !== 0) {
            return false;
        }
        $listed = get_enrolled_with_capabilities_join(
            \context_course::instance($courseid),
            '',
            classreport::GRADABLE,
            $groups ?? 0
        );

        return !$listed->cannotmatchanyrows && $DB->record_exists_sql(
            "SELECT 1 FROM {user} u {$listed->joins} WHERE {$listed->wheres} AND u.id = :dimlearner",
            $listed->params + ['dimlearner' => $userid]
        );
    }

    /**
     * Export the content.
     *
     * @param renderer_base $output The renderer.
     * @return array The context of theme_dimensions/competency_learner.
     */
    public function export_for_template(renderer_base $output): array {
        $inplan = $this->plan !== null;
        $data = $inplan
            ? (new user_competency_summary_in_plan($this->competencyid, (int) $this->plan->get('id')))->export_for_template($output)
            : (new user_competency_summary_in_course($this->userid, $this->competencyid, $this->courseid))
                ->export_for_template($output);
        $summary = $data->usercompetencysummary;
        $completed = $inplan && (int) $this->plan->get('status') === plan::STATUS_COMPLETE;
        $rated = $summary->usercompetencyplan ?? $summary->usercompetency ?? $summary->usercompetencycourse;
        $grade = $rated->grade === null ? null : (int) $rated->grade;
        $state = competencylist::state($grade, (bool) $rated->proficiency);
        $scale = classreport::scales([(object) ['scaleid' => (int) $summary->competency->scaleid]], \context_system::instance());
        $scale = $scale[(int) $summary->competency->scaleid]['plain'] ?? [];

        $pieces = judgement::newest_first($summary->evidence);
        foreach ($pieces as $piece) {
            $level = (int) (\context::instance_by_id((int) $piece->contextid, IGNORE_MISSING)->contextlevel ?? 0);
            $piece->incourse = $inplan && in_array($level, [CONTEXT_COURSE, CONTEXT_MODULE], true);
            // Core offers it, and the page says the record is frozen: a deletion would change what it reads.
            $piece->candelete = $piece->candelete && !$completed;
        }
        $setter = judgement::setter($grade, $pieces);
        $since = $setter === null ? null : judgement::since($pieces, $setter);
        $new = $completed ? 0 : (int) $since;
        $uc = $completed ? null : $summary->usercompetency ?? null;
        $commentarea = $summary->commentarea ?? null;

        return [
            'rootid' => 'dim-comp-learner',
            'inplan' => $inplan,
            'contextid' => (int) \context_user::instance($this->userid)->id,
            'userid' => $this->userid,
            'competencyid' => $this->competencyid,
            'planid' => $inplan ? (int) $this->plan->get('id') : '',
            'courseid' => $inplan ? '' : $this->courseid,
            'groupid' => $this->groupid ?? -1,
            'scaleid' => (int) $summary->competency->scaleid,
            'siblings' => $this->siblings(),
            'parent' => $this->parent($summary->competency),
            'idnumber' => (string) $summary->competency->competency->idnumber,
            'name' => (string) $summary->competency->competency->shortname,
            // A completed plan is read only. Core's exporter still says who may rate the learner, and its page asks no more.
            'cangrade' => $summary->cangrade && !$completed,
            'canrequest' => (bool) ($uc->isrequestreviewallowed ?? false),
            'review' => $uc === null || $uc->isstatusidle ? false : [
                'status' => $uc->isstatusinreview
                    ? get_string('competency_learner_inreview', 'theme_dimensions', $uc->reviewer->fullname)
                    : (string) $uc->statusname,
                'cancel' => (bool) $uc->iscancelreviewrequestallowed,
                'start' => (bool) $uc->isstartreviewallowed,
                'stop' => (bool) $uc->isstopreviewallowed,
            ],
            'verdict' => $this->verdict($state, $grade === null ? '' : $scale[$grade] ?? '', $pieces, $setter),
            'scale' => self::scale($scale, self::proficient($summary->competency), $grade),
            'completed' => $completed,
            'hasnew' => $new > 0,
            'new' => self::said_new($new),
            'recheck' => $new > 0 && $summary->cangrade,
            'evidencetitle' => $inplan ? get_string('competency_learner_evidence', 'theme_dimensions')
                : get_string('competency_learner_evidence_course', 'theme_dimensions'),
            'groups' => $this->groups($pieces, $setter, $since, $scale),
            'about' => $summary->competency,
            'showrelatedcompetencies' => $summary->showrelatedcompetencies,
            'course' => $inplan ? false : [
                'coursemodules' => $data->coursemodules,
                'hascoursemodules' => $data->coursemodules !== [],
                'plans' => $data->plans,
                'hasplans' => $data->plans !== [],
                'pluginbaseurl' => $data->pluginbaseurl,
            ],
            'comments' => !empty($commentarea->canpostorhascomments) ? $commentarea : false,
        ];
    }

    /**
     * What the competency hangs from: its parent, or its framework at the top of it.
     *
     * Core's export of the path names an ancestor by its ID number alone, so the parent's name is asked of core, whose check is
     * the one the export has just passed: it is on the framework, which the two share.
     *
     * @param \stdClass $competency Core's export of the competency.
     * @return string HTML, formatted by core.
     */
    private function parent(\stdClass $competency): string {
        $parentid = (int) $competency->competency->parentid;
        if ($parentid <= 0) {
            return (string) $competency->framework->shortname;
        }
        $parent = api::read_competency($parentid);

        return format_string($parent->get('shortname'), true, ['context' => $parent->get_context()]);
    }

    /**
     * The verdict: how the learner stands, in the words of the scale, and the sentence that says what it means and where
     * it comes from.
     *
     * @param string $state One of competencylist's states.
     * @param string $rating The rating's name, or ''.
     * @param array $pieces The evidence, the newest first.
     * @param int|null $setter The place of the piece that set the rating, or null.
     * @return array
     */
    private function verdict(string $state, string $rating, array $pieces, ?int $setter): array {
        $inplan = $this->plan !== null;
        $said = match ($state) {
            competencylist::PROFICIENT => [$inplan ? get_string('competency_learner_meets_plan', 'theme_dimensions')
                : get_string('competency_learner_meets_course', 'theme_dimensions')],
            competencylist::BELOW => [$inplan ? get_string('competency_learner_below_plan', 'theme_dimensions')
                : get_string('competency_learner_below_course', 'theme_dimensions')],
            default => [],
        };
        if ($setter !== null) {
            array_push($said, ...self::source($pieces, $setter));
        } else if ($state === competencylist::NOTRATED) {
            $said[] = self::unrated($pieces);
        }

        return [
            'state' => $state,
            'proficient' => $state === competencylist::PROFICIENT,
            'below' => $state === competencylist::BELOW,
            'rated' => $rating !== '',
            'rating' => $rating !== '' ? $rating : get_string('competency_learner_notrated', 'theme_dimensions'),
            'proficiency' => $state === competencylist::PROFICIENT ? get_string('yes') : get_string('no'),
            'sentence' => implode(' ', $said),
        ];
    }

    /**
     * Where a rating comes from, told from the piece that set it.
     *
     * That nobody rated it by hand is said only while no piece listed is a rating by hand.
     *
     * @param array $pieces The evidence, the newest first.
     * @param int $setter The place of the piece.
     * @return array Sentences.
     */
    private static function source(array $pieces, int $setter): array {
        $piece = $pieces[$setter];
        $date = self::date($piece);
        $kind = judgement::kind($piece);
        if ($kind === judgement::HAND) {
            return [empty($piece->actionuser)
                ? get_string('competency_learner_set_hand', 'theme_dimensions', $date)
                : get_string('competency_learner_ratedby', 'theme_dimensions', [
                    'name' => $piece->actionuser->fullname,
                    'date' => $date,
                ])];
        }
        $said = [match ($kind) {
            judgement::ACTIVITY => get_string('competency_learner_set_activity', 'theme_dimensions', $date),
            judgement::COURSE => get_string('competency_learner_set_course', 'theme_dimensions', $date),
            judgement::RULE => get_string('competency_learner_set_rule', 'theme_dimensions', $date),
            judgement::RESTORED => get_string('competency_learner_set_restored', 'theme_dimensions', $date),
            default => get_string('competency_learner_set_other', 'theme_dimensions', $date),
        }];
        $byhand = array_filter($pieces, static fn(\stdClass $piece): bool => judgement::kind($piece) === judgement::HAND);
        // A restored course brings a rating whose author it does not name.
        if ($byhand === [] && $kind !== judgement::RESTORED) {
            $said[] = get_string('competency_learner_nobody', 'theme_dimensions');
        }

        return $said;
    }

    /**
     * Why there is no rating: somebody removed it, when the newest piece that could carry one says so.
     *
     * @param array $pieces The evidence, the newest first.
     * @return string
     */
    private static function unrated(array $pieces): string {
        foreach ($pieces as $piece) {
            if ((int) $piece->action === evidence::ACTION_LOG) {
                continue;
            }
            if ($piece->grade === null && !empty($piece->actionuser)) {
                return get_string('competency_learner_cleared', 'theme_dimensions', [
                    'name' => $piece->actionuser->fullname,
                    'date' => self::date($piece),
                ]);
            }
            break;
        }

        return get_string('competency_learner_notset', 'theme_dimensions');
    }

    /**
     * The day of a piece of evidence.
     *
     * @param \stdClass $piece The piece.
     * @return string
     */
    private static function date(\stdClass $piece): string {
        return trim(userdate($piece->timecreated, get_string('strftimedate', 'langconfig')));
    }

    /**
     * The values the competency takes for proficient: its own configuration, or its framework's.
     *
     * @param \stdClass $competency Core's export of the competency.
     * @return array Ratings.
     */
    private static function proficient(\stdClass $competency): array {
        $found = [];
        foreach ((array) json_decode((string) $competency->scaleconfiguration) as $value) {
            // The first entry names the scale, the others its values.
            if (!empty($value->proficient) && isset($value->id)) {
                $found[] = (int) $value->id;
            }
        }

        return $found;
    }

    /**
     * The scale, every value in order, with the learner's and the first proficient one marked.
     *
     * @param array $scale Rating => name, plain.
     * @param array $proficient The proficient ratings.
     * @param int|null $grade The learner's.
     * @return array values (each number, name, current, goal) and many, for a scale that takes more than one row and is numbered.
     */
    private static function scale(array $scale, array $proficient, ?int $grade): array {
        $goal = $proficient === [] ? null : min($proficient);
        $values = [];
        foreach ($scale as $rating => $name) {
            $values[] = ['number' => $rating, 'name' => $name, 'current' => $rating === $grade, 'goal' => $rating === $goal];
        }

        return ['values' => $values, 'many' => count($values) > 4];
    }

    /**
     * How many pieces of evidence are newer than the rating, in words.
     *
     * @param int $count How many.
     * @return string '' for none.
     */
    private static function said_new(int $count): string {
        return match ($count) {
            0 => '',
            1 => get_string('competency_learner_since_one', 'theme_dimensions'),
            default => get_string('competency_learner_since_many', 'theme_dimensions', $count),
        };
    }

    /**
     * The evidence in its groups: since the rating and behind it, or one without a name where nothing says which set it.
     *
     * Behind the rating the piece that set it leads, over what was stored in the same second.
     *
     * @param array $pieces The evidence, the newest first.
     * @param int|null $setter The place of the piece that set the rating, or null.
     * @param int|null $since How many of them are newer than the rating, or null.
     * @param array $scale Rating => name, plain.
     * @return array Each: title, count, since, items, rest and more; no group is empty.
     */
    private function groups(array $pieces, ?int $setter, ?int $since, array $scale): array {
        $split = $setter === null ? ['' => $pieces] : [
            'since' => array_slice($pieces, 0, $since),
            'behind' => [$pieces[$setter], ...array_diff_key(array_slice($pieces, $since, null, true), [$setter => true])],
        ];
        $groups = [];
        foreach (array_filter($split) as $name => $list) {
            $items = array_map(fn(\stdClass $piece): array => $this->item($piece, $scale), $list);
            $rest = array_slice($items, self::SHOWN);
            $groups[] = [
                'key' => $name === '' ? 'all' : $name,
                'title' => match ($name) {
                    'since' => get_string('competency_learner_since', 'theme_dimensions'),
                    'behind' => get_string('competency_learner_behind', 'theme_dimensions'),
                    default => '',
                },
                'since' => $name === 'since',
                'count' => count($items),
                'items' => array_slice($items, 0, self::SHOWN),
                'hasrest' => $rest !== [],
                'rest' => $rest,
                'more' => get_string('competency_learner_more', 'theme_dimensions', count($rest)),
            ];
        }

        return $groups;
    }

    /**
     * One piece of evidence, in words: what happened, when, by whom, where.
     *
     * What core completes is told with the name of what was completed, linked to the address core gives with the piece; a
     * rating by hand with the rating, and its place when that is not the page's own. Anything else keeps core's words.
     *
     * @param \stdClass $piece Core's export of the piece.
     * @param array $scale Rating => name, plain.
     * @return array
     */
    private function item(\stdClass $piece, array $scale): array {
        $rating = $piece->grade === null ? '' : $scale[(int) $piece->grade] ?? '';
        $kind = judgement::kind($piece);
        $about = self::argument($piece);
        $url = (string) $piece->url;
        $before = '';
        $name = '';
        $after = '';
        $place = '';
        if (($kind === judgement::ACTIVITY || $kind === judgement::COURSE) && $about !== '') {
            $name = $about;
            [$before, $after] = explode("\n", get_string('competency_learner_done', 'theme_dimensions', "\n"), 2) + ['', ''];
        } else if ($kind === judgement::HAND && $piece->desccomponent === 'core_competency') {
            $before = $rating === '' ? get_string('competency_learner_removed', 'theme_dimensions')
                : get_string('competency_learner_rated', 'theme_dimensions', $rating);
            $url = '';
            $place = $this->is_here($piece, $about) ? '' : $about;
        } else {
            // Core's exporter hands its words over with their signs as numeric entities, which a double stash leaves as they are.
            $name = (string) $piece->description;
        }

        return [
            'id' => (int) $piece->id,
            'before' => $before,
            'name' => $name,
            'after' => $after,
            'url' => $name === '' ? '' : $url,
            'when' => trim(userdate($piece->timecreated, get_string('strftimedatetime', 'langconfig'))),
            'iso' => gmdate('Y-m-d\TH:i:s\Z', (int) $piece->timecreated),
            'who' => empty($piece->actionuser) ? '' : (string) $piece->actionuser->fullname,
            'place' => $place,
            'rating' => $kind === judgement::HAND && $before !== '' ? '' : $rating,
            'note' => (string) $piece->note,
            'candelete' => (bool) $piece->candelete,
            'deletelabel' => get_string('competency_learner_delete', 'theme_dimensions', trim($before . $name . $after)),
        ];
    }

    /**
     * What a piece of core's is about (an activity, a course, a plan), which core stores beside its words.
     *
     * @param \stdClass $piece Core's export of the piece.
     * @return string Plain, or ''.
     */
    private static function argument(\stdClass $piece): string {
        $about = json_decode((string) $piece->desca);
        if (!is_string($about) || $piece->desccomponent !== 'core_competency') {
            return '';
        }
        $context = \context::instance_by_id((int) $piece->contextid, IGNORE_MISSING) ?: \context_system::instance();

        return plaintext::format($about, $context);
    }

    /**
     * Whether a rating by hand was given on the page's own plan or course, which need not be said.
     *
     * @param \stdClass $piece Core's export of the piece.
     * @param string $about The name core stored with it, or ''.
     * @return bool
     */
    private function is_here(\stdClass $piece, string $about): bool {
        return $this->plan === null
            || ($piece->descidentifier === 'evidence_manualoverrideinplan'
                && $about === plaintext::format($this->plan->get('name'), $this->plan->get_context()));
    }

    /**
     * The other competencies of the plan or of the course: links, with the place of this one among them.
     *
     * @return array
     */
    private function siblings(): array {
        $inplan = $this->plan !== null;
        $items = $inplan ? competencylist::of_plan($this->plan) : competencylist::of_course($this->courseid);
        $place = array_search($this->competencyid, array_column($items, 'id'), true);
        foreach ($items as $index => $item) {
            $items[$index] += [
                'url' => $this->url($item['id'])->out(false),
                'current' => $index === $place,
            ];
            if ($inplan) {
                $items[$index] = [
                    'proficient' => $item['state'] === competencylist::PROFICIENT,
                    'below' => $item['state'] === competencylist::BELOW,
                    'rating' => $item['rating'] !== '' ? $item['rating']
                        : get_string('competency_learner_notrated', 'theme_dimensions'),
                    'newlabel' => $item['new'] === 1 ? get_string('competency_learner_new_one', 'theme_dimensions')
                        : get_string('competency_learner_new_many', 'theme_dimensions', $item['new']),
                    'newsaid' => self::said_new($item['new']),
                ] + $items[$index];
            }
        }
        $step = static fn(int $index, string $key): array|false => isset($items[$index]) ? [
            'url' => $items[$index]['url'],
            'label' => $key === 'previous'
                ? get_string('competency_learner_previous', 'theme_dimensions', $items[$index]['name'])
                : get_string('competency_learner_next', 'theme_dimensions', $items[$index]['name']),
        ] : false;

        return [
            'title' => $inplan ? get_string('competency_learner_plancompetencies', 'theme_dimensions')
                : get_string('competency_learner_coursecompetencies', 'theme_dimensions'),
            'items' => $items,
            'current' => $place === false ? '' : $items[$place]['name'],
            'change' => $place === false ? ''
                : get_string('competency_learner_change', 'theme_dimensions', $items[$place]['name']),
            'several' => $place !== false && count($items) > 1,
            'position' => $place === false ? '' : get_string('competency_classreport_of', 'theme_dimensions', [
                'part' => $place + 1,
                'whole' => count($items),
            ]),
            'previous' => $place === false ? false : $step($place - 1, 'previous'),
            'next' => $place === false ? false : $step($place + 1, 'next'),
        ];
    }

    /**
     * The address of another competency of the same learner, in the same plan or course.
     *
     * The plan's owner is sent from core's page to local_dimensions' overview unless the address says to stay, so a link
     * from the page they did stay on says it again.
     *
     * @param int $competencyid The competency.
     * @return \moodle_url
     */
    private function url(int $competencyid): \moodle_url {
        global $USER;

        if ($this->plan === null) {
            return classreport::learner_url($this->courseid, $this->userid, 0, $this->groupid, $competencyid);
        }

        return new \moodle_url('/admin/tool/lp/user_competency_in_plan.php', [
            'userid' => $this->userid,
            'competencyid' => $competencyid,
            'planid' => (int) $this->plan->get('id'),
        ] + ($this->userid === (int) $USER->id ? [ownerredirect::PARAM_STAY => 1] : []));
    }
}
