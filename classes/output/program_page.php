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
 * Theme Dimensions - The learner's page of a tool_muprog program
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use local_unlistedcourses\category_access;
use theme_dimensions\local\calendar\page;
use theme_dimensions\local\category\cards;
use theme_dimensions\local\coursestaff;
use theme_dimensions\local\programs\certificate;
use theme_dimensions\local\programs\programs;
use theme_dimensions\local\programs\states;
use theme_dimensions\local\styleurl;

/**
 * The program page's context, drawn in two places from one export: the hero in the page header
 * ({@see program_hero}, theme_dimensions/program_header) and the body in place of muprog's three blocks
 * ({@see \theme_dimensions\output\tool_muprog\my_renderer}, theme_dimensions/program_page).
 *
 * Built from {@see programs::page()}'s answer, which {@see \theme_dimensions\local\programs\learnerpage} decided for the
 * session user's own allocation; it reads only what the page draws beside it (the description and image, the source's
 * words, the custom fields muprog's allocation view lists, the course covers, a course's own progress, the
 * certificate), never decides who may see the page, and writes nothing.
 *
 * There is no percentage of the program anywhere: the hero says how many items are complete, and a course step the
 * person can enter and has not completed carries the course's own progress. Every name is plain text, escaped once by
 * the templates; the description is muprog's, formatted as muprog formats it; the source's words are muprog's own
 * HTML. The two values printed into a style attribute are the hero's picture, through {@see styleurl::safe()}, and a
 * course's progress, an integer clamped to 0..100.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class program_page implements \core\output\renderable, \core\output\templatable {
    /** @var string The component of the strings. */
    private const COMPONENT = 'theme_dimensions';

    /** @var string The body class the page's own rules are scoped by. */
    public const BODY_CLASS = 'dim-program-page';

    /** @var string The body class of the landing page, whose hero, cards and trail rules the page reuses. */
    public const LANDING_CLASS = 'theme_dimensions-landing';

    /** @var int The most custom field chips the hero shows. */
    public const FIELD_CHIPS = 3;

    /**
     * @var int The longest custom field chip, in characters: a longer value is shown in muprog's own details below the
     *      page ({@see left_to_muprog()}).
     */
    public const FIELD_CHIP_LENGTH = 40;

    /** @var \stdClass|null The export, once computed: the hero and the body read the same one. */
    private ?\stdClass $exported = null;

    /** @var \stdClass[] The course rows of the steps whose progress is shown, by id, read once for the page. */
    private array $records = [];

    /** @var array|null {@see field_chips()}'s answer, once computed: the hero and muprog's two blocks read it. */
    private ?array $fieldchips = null;

    /** @var array|null {@see left_to_muprog()}'s answer, once computed: muprog's renderer asks it per block. */
    private ?array $left = null;

    /** @var \core_tag_tag[]|null {@see tags()}'s answer, once computed. */
    private ?array $tags = null;

    /**
     * Constructor.
     *
     * @param array $answer {@see programs::page()}'s answer.
     * @param int $now The instant the answer was decided for.
     */
    public function __construct(
        /** @var array The reader's answer. */
        private readonly array $answer,
        /** @var int The instant. */
        private readonly int $now,
    ) {
    }

    /**
     * The program this page draws.
     *
     * @return int
     */
    public function programid(): int {
        return (int) $this->answer['id'];
    }

    /**
     * The page's context: the hero's keys and the body's.
     *
     * @param \core\output\renderer_base $output The renderer.
     * @return \stdClass
     */
    public function export_for_template(\core\output\renderer_base $output): \stdClass {
        if ($this->exported !== null) {
            return $this->exported;
        }
        $steps = [];
        foreach ($this->answer['steps'] as $step) {
            $steps[(int) $step['id']] = $step;
        }
        $images = cards::images($this->answer['courses']);
        $this->records = $this->progress_courses($steps);
        $sections = $this->sections($steps, $images);
        $certificate = certificate::of($this->answer['allocation']);
        $next = null;
        foreach ($steps as $step) {
            if ($step['next']) {
                $next = $step;
                break;
            }
        }

        $context = [
            'programid' => $this->programid(),
            'fullname' => $this->answer['name'],
            'kicker' => $this->kicker(),
            'heroimageurl' => $this->hero_image_url(),
            'chips' => $this->chips(),
            'itemsdone' => get_string('programpage_itemsdone', self::COMPONENT, (object) [
                'done' => $this->answer['done'],
                'total' => count($steps),
            ]),
            'hiddenlabel' => $this->hidden_label(),
            'setprogress' => $this->set_progress($next),
            'seggroups' => array_map(static fn(array $section): array => [
                'segs' => array_map(static fn(array $step): array => ['state' => $step['state']], $section['steps']),
            ], $sections),
            'herodate' => $this->hero_date(),
            'abouthtml' => $this->about(),
            'contentrule' => $this->answer['top']['printable'] ? $this->rule($this->answer['top']) : null,
            'sections' => $sections,
            'certificate' => $this->certificate($certificate),
            'statuslabel' => $this->status_label(),
            'statustone' => $this->status_tone(),
            'dates' => $this->dates(),
            'completedon' => $this->answer['completed']
                ? userdate($this->answer['completed'], get_string('strftimedate', 'langconfig')) : null,
            'sourcehtml' => $this->source(),
            'nextname' => $next === null ? null : $next['name'],
            'primary' => $this->primary($certificate, $next),
            'calendarurl' => $this->calendar_url(),
        ];
        $context['hasbar'] = $context['primary'] !== null;
        $context['haschips'] = !empty($context['chips']);
        $this->exported = (object) $context;
        return $this->exported;
    }

    /**
     * The steps in runs of one set each, in the program's order: a set's run is drawn as its shape says (D5).
     *
     * A run is the consecutive steps directly in one set, so a set whose steps a nested set interrupts is drawn in two
     * runs, each in its place. A set whose own completion is in effect is folded.
     *
     * @param array[] $steps The reader's steps by id.
     * @param array $images courseid => the cover's \moodle_url or null.
     * @return array[] Each: isset, title, rule (null where not printable), completed, completedlabel, inorder, points
     *      (the set counts its items' points), steps.
     */
    private function sections(array $steps, array $images): array {
        $groups = [];
        foreach ($this->answer['groups'] as $group) {
            $groups[(int) $group['id']] = $group;
        }
        $sections = [];
        $current = null;
        foreach ($steps as $step) {
            $groupid = (int) $step['group'];
            if ($current === null || $current['id'] !== $groupid) {
                if ($current !== null) {
                    $sections[] = $current;
                }
                $group = $groups[$groupid] ?? null;
                $shape = $group ?? $this->answer['top'];
                $current = [
                    'id' => $groupid,
                    'isset' => $group !== null,
                    'title' => $group['label'] ?? '',
                    'rule' => $group !== null && $group['rule'] !== '' ? $this->rule($group) : null,
                    'completed' => $group !== null && $group['completed'],
                    'completedlabel' => get_string('programpage_status_completed', self::COMPONENT),
                    'inorder' => $shape['type'] === 'allinorder',
                    'points' => $shape['type'] === 'minpoints',
                    'steps' => [],
                ];
            }
            $current['steps'][] = $this->step($step, $steps, $images, $current['points']);
        }
        if ($current !== null) {
            $sections[] = $current;
        }
        return $sections;
    }

    /**
     * A set's rule in words, as this page words it.
     *
     * @param array $set type, min, minpoints and total.
     * @return string Plain.
     */
    private function rule(array $set): string {
        return match ($set['type']) {
            'allinanyorder' => get_string('programpage_rule_allinanyorder', self::COMPONENT),
            'atleast' => get_string('programpage_rule_atleast', self::COMPONENT, (object) [
                'min' => $set['min'],
                'total' => $set['total'],
            ]),
            'minpoints' => get_string('programpage_rule_minpoints', self::COMPONENT, $set['minpoints']),
            default => get_string('programpage_rule_allinorder', self::COMPONENT),
        };
    }

    /**
     * One step card.
     *
     * The course is linked, and its own progress shown, only where the person enters the course now
     * ({@see coursestaff::enters()}: visible to them and an active enrolment, which a step muprog keeps locked does
     * not have); the progress only while the step is still to take, which a step whose completion is pending is not.
     *
     * @param array $step The reader's step.
     * @param array[] $steps Every step by id, to name the one a locked step waits on.
     * @param array $images courseid => the cover's \moodle_url or null.
     * @param bool $points Whether the step's set counts points, so the card says what the step counts.
     * @return array The card's context.
     */
    private function step(array $step, array $steps, array $images, bool $points): array {
        $state = $step['state'];
        $courseid = (int) $step['courseid'];
        $url = null;
        $progress = null;
        $imageurl = null;
        if ($courseid) {
            $row = $this->answer['courses'][$courseid];
            $image = $images[$courseid] ?? null;
            $safe = $image instanceof \moodle_url ? styleurl::safe($image->out(false)) : '';
            $imageurl = $safe === '' ? null : $safe;
            if (coursestaff::enters($row)) {
                $url = (new \core\url('/course/view.php', ['id' => $courseid]))->out(false);
                if (isset($this->records[$courseid]) && !$step['pending']) {
                    $progress = self::course_progress($this->records[$courseid]);
                }
            }
        }
        $lock = $state === states::LOCKED ? $this->lock($step, $steps) : null;

        return [
            'n' => $step['position'],
            'stepnumber' => get_string('programpage_stepnumber', self::COMPONENT, $step['position']),
            'name' => $step['name'],
            'url' => $url,
            'state' => $state,
            'statelabel' => $this->step_label($step),
            'isdone' => $state === states::DONE,
            'islocked' => $state === states::LOCKED,
            'imageurl' => $imageurl,
            'icon' => match ($step['type']) {
                'attendance' => 'fa-user-check',
                'credits' => 'fa-award',
                default => 'fa-graduation-cap',
            },
            'typelabel' => match ($step['type']) {
                'attendance' => get_string('programpage_attendance', self::COMPONENT),
                'credits' => get_string('programpage_credits', self::COMPONENT),
                default => null,
            },
            'when' => $this->period((int) $step['start'], (int) $step['end'], 'strftimedateshort'),
            'pointslabel' => $points ? self::points_label((int) $step['points']) : null,
            'hasprogress' => $progress !== null,
            'progress' => $progress ?? 0,
            'progresslabel' => $progress === null ? '' : get_string('programpage_courseprogress', self::COMPONENT, $progress),
            'lock' => $lock,
        ];
    }

    /**
     * The course rows of the steps that may show their course's progress (a course step still to take), in one
     * statement for the page, so a step asks core's progress without reading its course again.
     *
     * @param array[] $steps The reader's steps by id.
     * @return \stdClass[] By course id.
     */
    private function progress_courses(array $steps): array {
        global $DB;

        $ids = [];
        foreach ($steps as $step) {
            if (
                $step['courseid'] && !$step['pending']
                && in_array($step['state'], [states::CURRENT, states::LATE, states::UPCOMING], true)
            ) {
                $ids[(int) $step['courseid']] = (int) $step['courseid'];
            }
        }
        return $ids ? $DB->get_records_list('course', 'id', array_values($ids)) : [];
    }

    /**
     * What a step counts towards a set of minimum points, in words.
     *
     * @param int $points The step's points.
     * @return string Plain.
     */
    private static function points_label(int $points): string {
        return $points === 1 ? get_string('programpage_points_one', self::COMPONENT)
            : get_string('programpage_points_many', self::COMPONENT, $points);
    }

    /**
     * "N items not shown": the program's items the page does not draw (course steps the showcase withholds), counted
     * and never named; null when every item is drawn.
     *
     * @return string|null Plain.
     */
    private function hidden_label(): ?string {
        return self::hidden_count_label((int) ($this->answer['hidden'] ?? 0));
    }

    /**
     * "N items not shown" for a count of items not drawn, the hero's and a card's on "My programs"; null for none.
     *
     * @param int $hidden The items not drawn.
     * @return string|null Plain.
     */
    public static function hidden_count_label(int $hidden): ?string {
        if ($hidden <= 0) {
            return null;
        }
        return $hidden === 1 ? get_string('programpage_hidden_one', self::COMPONENT)
            : get_string('programpage_hidden_many', self::COMPONENT, $hidden);
    }

    /**
     * Core's progress of a course for the session user, as a whole percentage from 0 to 100, or null where core
     * tracks none.
     *
     * @param \stdClass $course The course row.
     * @return int|null
     */
    private static function course_progress(\stdClass $course): ?int {
        global $CFG;

        require_once($CFG->libdir . '/completionlib.php');
        $percentage = \core_completion\progress::get_course_progress_percentage($course);
        if ($percentage === null) {
            return null;
        }
        return max(0, min(100, (int) round((float) $percentage)));
    }

    /**
     * A step's status label: "Completes on <date>" for a step completed whose completion takes effect later (the
     * item's completion delay), muprog's attendance record where it has one, "Awaiting record" for an attendance or a
     * credits step still to take, the step's state otherwise. The numbers are the statuses of
     * {@see \tool_muprog\local\content\attendance} (STATUS_COMPLETED, STATUS_FAILED, STATUS_NOSHOW).
     *
     * @param array $step The reader's step.
     * @return string Plain.
     */
    private function step_label(array $step): string {
        if ($step['pending'] && $step['state'] !== states::DONE) {
            return get_string('programpage_step_pending', self::COMPONENT, userdate(
                (int) $step['pending'],
                get_string('strftimedate', 'langconfig')
            ));
        }
        if ($step['type'] === 'attendance') {
            $status = $this->answer['attendance'][(int) $step['id']] ?? 0;
            $recorded = match ($status) {
                1 => get_string('programpage_step_present', self::COMPONENT),
                2 => get_string('programpage_step_failed', self::COMPONENT),
                3 => get_string('programpage_step_absent', self::COMPONENT),
                default => null,
            };
            if ($recorded !== null) {
                return $recorded;
            }
        }
        $totake = in_array($step['state'], [states::CURRENT, states::LATE, states::UPCOMING], true);
        if ($step['type'] !== 'course' && $totake) {
            return get_string('programpage_step_awaiting', self::COMPONENT);
        }
        return match ($step['state']) {
            states::DONE => get_string('landing_trail_state_done', self::COMPONENT),
            states::NOTREQUIRED => get_string('landing_trail_state_notrequired', self::COMPONENT),
            states::CLOSED => get_string('landing_trail_state_closed', self::COMPONENT),
            states::LOCKED => get_string('landing_trail_state_locked', self::COMPONENT),
            states::LATE => get_string('landing_trail_state_late', self::COMPONENT),
            states::CURRENT => get_string('landing_trail_state_current', self::COMPONENT),
            default => get_string('landing_trail_state_upcoming', self::COMPONENT),
        };
    }

    /**
     * Why a locked step has not opened: the sentence on the card and the explaining popover's two lines.
     *
     * The step it waits on is named only while it is drawn (the reader leaves a withheld one nameless), as the step
     * above for a connected one, else in the reader's words; a set by its name.
     *
     * @param array $step The reader's locked step.
     * @param array[] $steps Every step by id.
     * @return array reason (the card's sentence and the popover's lead) and explain, plain.
     */
    private function lock(array $step, array $steps): array {
        $dateformat = get_string('strftimedate', 'langconfig');
        switch ($step['reason']) {
            case 'start':
                $date = userdate($step['opens'], $dateformat);
                return [
                    'reason' => get_string('programpage_reason_start', self::COMPONENT, $date),
                    'explain' => get_string('programpage_why_start', self::COMPONENT, $date),
                ];
            case 'set':
            case 'step':
                // What it waits on is complete and takes effect on a date: it opens then, whatever it is.
                if ($step['opens']) {
                    $date = userdate($step['opens'], $dateformat);
                    return [
                        'reason' => get_string('programpage_reason_start', self::COMPONENT, $date),
                        'explain' => get_string('programpage_why_pending', self::COMPONENT, $date),
                    ];
                }
                $name = $step['reason'] === 'set' ? $step['reasonname']
                    : ($step['after'] ? ($steps[(int) $step['after']]['name'] ?? '') : $step['waitsname']);
                return [
                    'reason' => $name === '' ? get_string('programpage_reason_previous', self::COMPONENT)
                        : get_string('programpage_reason_after', self::COMPONENT, $name),
                    'explain' => get_string('programpage_why_order', self::COMPONENT),
                ];
            default:
                return [
                    'reason' => get_string('programpage_reason_waiting', self::COMPONENT),
                    'explain' => get_string('programpage_why_waiting', self::COMPONENT),
                ];
        }
    }

    /**
     * A period in words: both ends, or from its start when open; null with no start.
     *
     * @param int $start The start, 0 for none.
     * @param int $end The end, 0 for an open period.
     * @param string $format The langconfig date format.
     * @return string|null Plain.
     */
    private function period(int $start, int $end, string $format): ?string {
        if (!$start) {
            return null;
        }
        $format = get_string($format, 'langconfig');
        if (!$end) {
            return get_string('programpage_periodopen', self::COMPONENT, userdate($start, $format));
        }
        return get_string('programpage_period', self::COMPONENT, (object) [
            'start' => userdate($start, $format),
            'end' => userdate($end, $format),
        ]);
    }

    /**
     * The kicker: the program's category, where the session user may be told its name ({@see self::category_name()}),
     * else "Program".
     *
     * @return string Plain.
     */
    private function kicker(): string {
        return self::category_name((int) $this->answer['categoryid']) ?? get_string('programpage_kind', self::COMPONENT);
    }

    /**
     * A program's category name, where the session user may be told it: the landing page's rule for a logged-in reader
     * ({@see landing_page}), local_unlistedcourses' category predicate, then core's own visibility.
     *
     * Also the category line of a card of "My programs" ({@see myprograms_page}).
     *
     * @param int $categoryid The program's category, 0 for a system program.
     * @return string|null Plain, or null where there is none to tell.
     */
    public static function category_name(int $categoryid): ?string {
        $category = $categoryid ? \core_course_category::get($categoryid, IGNORE_MISSING, true) : null;
        if (!$category || !category_access::is_category_discoverable($categoryid) || !$category->is_uservisible()) {
            return null;
        }
        return format_string($category->name, true, [
            'context' => \core\context\coursecat::instance($categoryid),
            'escape' => false,
        ]);
    }

    /**
     * The hero's picture: the program's image as muprog serves it ({@see \tool_muprog\local\program::get_image_url()}),
     * when its address may stand in a style attribute.
     *
     * @return string|null
     */
    private function hero_image_url(): ?string {
        $url = \tool_muprog\local\program::get_image_url($this->answer['program'], false);
        $safe = $url === null ? '' : styleurl::safe($url->out(false));
        return $safe === '' ? null : $safe;
    }

    /**
     * The hero's chips: the kind, the counts, and the short custom fields muprog's allocation view lists.
     *
     * @return string[] Plain.
     */
    private function chips(): array {
        [$fields] = $this->field_chips();
        $sets = count(array_unique(array_column($this->answer['groups'], 'id')));
        $items = count($this->answer['steps']);
        $counts = [];
        if ($sets) {
            $counts[] = $sets === 1 ? get_string('programpage_setcount_one', self::COMPONENT)
                : get_string('programpage_setcount_many', self::COMPONENT, $sets);
        }
        $counts[] = $items === 1 ? get_string('programpage_itemcount_one', self::COMPONENT)
            : get_string('programpage_itemcount_many', self::COMPONENT, $items);
        return array_merge([get_string('programpage_kind', self::COMPONENT), implode(' · ', $counts)], $fields);
    }

    /**
     * The program's custom fields muprog's allocation view lists, as the hero's chips: at most {@see FIELD_CHIPS}, each
     * at most {@see FIELD_CHIP_LENGTH} characters; and whether a field with a value was left out of them.
     *
     * @return array [string[] the chips, plain; bool whether a field with a value is not among them]
     */
    private function field_chips(): array {
        if ($this->fieldchips !== null) {
            return $this->fieldchips;
        }
        $chips = [];
        $left = false;
        $handler = \tool_muprog\customfield\program_handler::create();
        $context = $handler->get_configuration_context();
        foreach ($handler->get_instance_data($this->programid()) as $data) {
            $value = $data->export_value();
            if ($value === null || $value === '') {
                continue;
            }
            $text = trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $chip = get_string('programpage_field', self::COMPONENT, (object) [
                'name' => format_string($data->get_field()->get('name'), true, ['context' => $context, 'escape' => false]),
                'value' => $text,
            ]);
            if ($text === '' || \core_text::strlen($chip) > self::FIELD_CHIP_LENGTH || count($chips) === self::FIELD_CHIPS) {
                $left = true;
                continue;
            }
            $chips[] = $chip;
        }
        return $this->fieldchips = [$chips, $left];
    }

    /**
     * What muprog's own blocks show that this page does not, so its renderer prints them below the page instead of
     * nothing: the program's tags, a custom field the hero's chips leave out or any allocation custom field (both in
     * muprog's details list), and the credits of a credits step (in muprog's content table, which names every item, so
     * only when every item is drawn here).
     *
     * @return array tags (bool), details (bool) and progress (bool).
     */
    public function left_to_muprog(): array {
        global $CFG;

        if ($this->left !== null) {
            return $this->left;
        }
        [, $fieldsleft] = $this->field_chips();
        $allocation = \core_customfield\handler::get_handler('tool_muprog', 'allocation');
        $allocationfields = array_filter(
            $allocation->get_instance_data((int) $this->answer['allocation']->id),
            static fn($data): bool => !in_array($data->export_value(), [null, ''], true)
        );
        $credits = in_array('credits', array_column($this->answer['steps'], 'type'), true);
        return $this->left = [
            'tags' => !empty($CFG->usetags) && (bool) $this->tags(),
            'details' => $fieldsleft || (bool) $allocationfields,
            'progress' => $credits && (int) ($this->answer['hidden'] ?? 0) === 0,
        ];
    }

    /**
     * The program's tags, as muprog's own program block lists them.
     *
     * @return \core_tag_tag[]
     */
    public function tags(): array {
        return $this->tags ??= \core_tag_tag::get_item_tags('tool_muprog', 'tool_muprog_program', $this->programid());
    }

    /**
     * "Set k of n in progress": the set holding the next step, among the program's sets; null outside a set.
     *
     * @param array|null $next The next step, or null.
     * @return string|null Plain.
     */
    private function set_progress(?array $next): ?string {
        if ($next === null || !$next['group']) {
            return null;
        }
        $ids = array_values(array_unique(array_map('intval', array_column($this->answer['groups'], 'id'))));
        $index = array_search((int) $next['group'], $ids, true);
        if ($index === false) {
            return null;
        }
        return get_string('programpage_setprogress', self::COMPONENT, (object) [
            'current' => $index + 1,
            'total' => count($ids),
        ]);
    }

    /**
     * The hero's date block: the due date, else the end; the period; the days left, or "Overdue".
     *
     * @return array datebig, label (null without a date), period and countdown (null for none), late.
     */
    private function hero_date(): array {
        $allocation = $this->answer['allocation'];
        $due = (int) $allocation->timedue;
        $end = (int) $allocation->timeend;
        $target = $due ?: $end;
        $state = $this->answer['state'];
        $countdown = null;
        if ($state === 'overdue') {
            $countdown = get_string('programpage_status_overdue', self::COMPONENT);
        } else if ($target > $this->now && in_array($state, ['open', 'future'], true)) {
            $days = (int) ceil(($target - $this->now) / DAYSECS);
            $countdown = $days === 1 ? get_string('programpage_dayleft', self::COMPONENT)
                : get_string('programpage_daysleft', self::COMPONENT, $days);
        }
        $period = $this->period((int) $allocation->timestart, $end, 'strftimedate');
        return [
            'datebig' => $target ? userdate($target, get_string('strftimedate', 'langconfig')) : $period,
            'label' => $target ? get_string($due ? 'programpage_duedate' : 'programpage_enddate', self::COMPONENT) : null,
            'period' => $target ? $period : null,
            'countdown' => $countdown,
            'late' => $state === 'overdue',
        ];
    }

    /**
     * The program's description, formatted as muprog's own page formats it, or null when it says nothing.
     *
     * @return string|null HTML.
     */
    private function about(): ?string {
        $program = $this->answer['program'];
        $syscontext = \core\context\system::instance();
        $description = file_rewrite_pluginfile_urls(
            (string) $program->description,
            'pluginfile.php',
            $syscontext->id,
            'tool_muprog',
            'description',
            $program->id
        );
        $html = format_text($description, $program->descriptionformat, ['context' => $syscontext]);
        return trim(strip_tags($html, '<img><video><audio><iframe><object>')) === '' ? null : $html;
    }

    /**
     * The certificate block, or null when the program issues none.
     *
     * @param array|null $certificate {@see certificate::of()}'s answer.
     * @return array|null message (plain) and url (null unless issued).
     */
    private function certificate(?array $certificate): ?array {
        if ($certificate === null) {
            return null;
        }
        $message = match ($certificate['state']) {
            certificate::ISSUED => get_string('programpage_certificate_issued', self::COMPONENT),
            certificate::ISSUING => get_string('programpage_certificate_issuing', self::COMPONENT),
            default => get_string('programpage_certificate_promised', self::COMPONENT),
        };
        return ['message' => $message, 'url' => $certificate['url']];
    }

    /**
     * The program's state in words (D4: muprog's `open` reads "In progress").
     *
     * @return string Plain.
     */
    private function status_label(): string {
        return self::state_label($this->answer['state']);
    }

    /**
     * A program's state in words (D4: muprog's `open` reads "In progress"), for this page and the cards of "My
     * programs" ({@see myprograms_page}).
     *
     * @param string $state {@see states::program()}'s answer.
     * @return string Plain.
     */
    public static function state_label(string $state): string {
        return match ($state) {
            'completed' => get_string('programpage_status_completed', self::COMPONENT),
            'future' => get_string('programpage_status_future', self::COMPONENT),
            'failed' => get_string('programpage_status_failed', self::COMPONENT),
            'overdue' => get_string('programpage_status_overdue', self::COMPONENT),
            default => get_string('programpage_status_open', self::COMPONENT),
        };
    }

    /**
     * The status label's tone, one of the family's.
     *
     * @return string success, neutral, danger, warning or brand.
     */
    private function status_tone(): string {
        return self::state_tone($this->answer['state']);
    }

    /**
     * A program's status label tone, one of the family's, for this page and the cards of "My programs".
     *
     * @param string $state {@see states::program()}'s answer.
     * @return string success, neutral, danger, warning or brand.
     */
    public static function state_tone(string $state): string {
        return match ($state) {
            'completed' => 'success',
            'future' => 'neutral',
            'failed' => 'danger',
            'overdue' => 'warning',
            default => 'brand',
        };
    }

    /**
     * The side card's three dates: start, due and end, "Not set" for one muprog left unset.
     *
     * @return array[] label and value, plain.
     */
    private function dates(): array {
        $allocation = $this->answer['allocation'];
        $format = get_string('strftimedate', 'langconfig');
        $notset = get_string('programpage_notset', self::COMPONENT);
        return [
            ['label' => get_string('programpage_start', self::COMPONENT),
                'value' => userdate((int) $allocation->timestart, $format)],
            ['label' => get_string('programpage_due', self::COMPONENT),
                'value' => $allocation->timedue ? userdate((int) $allocation->timedue, $format) : $notset],
            ['label' => get_string('programpage_end', self::COMPONENT),
                'value' => $allocation->timeend ? userdate((int) $allocation->timeend, $format) : $notset],
        ];
    }

    /**
     * How the person was allocated, in muprog's own words (its source's render_allocation_source()), or null for a
     * source muprog no longer knows.
     *
     * @return string|null HTML, muprog's.
     */
    private function source(): ?string {
        global $DB;

        $allocation = $this->answer['allocation'];
        $source = $DB->get_record('tool_muprog_source', ['id' => $allocation->sourceid]);
        $class = $source ? \tool_muprog\local\allocation::get_source_classname($source->type) : null;
        if ($class === null) {
            return null;
        }
        return $class::render_allocation_source($this->answer['program'], $source, $allocation);
    }

    /**
     * The one main action: the certificate once issued and the program completed (or with no step left to take),
     * else "Continue: <next step>" for a next step the person enters now, else none.
     *
     * An issued certificate outlives a reset of the allocation (muprog's reset clears the completion and keeps the
     * issue), so the certificate block still links it, but the learner's next step is what the page leads to.
     *
     * @param array|null $certificate {@see certificate::of()}'s answer.
     * @param array|null $next The next step, or null.
     * @return array|null url, label and icon.
     */
    private function primary(?array $certificate, ?array $next): ?array {
        $finished = $this->answer['state'] === 'completed' || $next === null;
        if ($certificate !== null && $certificate['url'] !== null && $finished) {
            return [
                'url' => $certificate['url'],
                'label' => get_string('programpage_certificate_download', self::COMPONENT),
                'icon' => 'fa-download',
            ];
        }
        if ($next === null || !$next['courseid']) {
            return null;
        }
        if (!coursestaff::enters($this->answer['courses'][(int) $next['courseid']])) {
            return null;
        }
        return [
            'url' => (new \core\url('/course/view.php', ['id' => (int) $next['courseid']]))->out(false),
            'label' => get_string('programpage_continue', self::COMPONENT, $next['name']),
            'icon' => 'fa-arrow-right',
        ];
    }

    /**
     * "See in calendar": the calendar's Trails view keeping this program, on the month the program is in; null while
     * the site offers the Trails view no programs.
     *
     * Today's month while the program runs; before it starts, its first month; once it has ended, its last.
     *
     * @return string|null
     */
    private function calendar_url(): ?string {
        if (!page::trails_enabled() || !programs::offered()) {
            return null;
        }
        $first = (int) $this->answer['first'];
        $last = (int) $this->answer['last'];
        $at = $this->now;
        if ($first > $at) {
            $at = $first;
        } else if ($last > 0 && $last < $at) {
            $at = $last;
        }
        $month = (new \DateTimeImmutable('@' . $at))->setTimezone(\core_date::get_user_timezone_object())->format('Y-m');
        return page::url(page::trail_params($month, 0, false, '', $this->programid()))->out(false);
    }
}
