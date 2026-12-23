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
 * Theme Dimensions - The current user's programs, as trails of the calendar
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use core\context_helper;
use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\window;
use theme_dimensions\local\category\population;
use theme_dimensions\local\category\scope as category_scope;
use theme_dimensions\local\plaintext;
use theme_dimensions\local\programlock;
use theme_dimensions\local\trail\display;

/**
 * The one reader of tool_muprog in the theme: which of the current user's programs are rows of a window of the Trails
 * view, with each one's steps, states and dates. tool_muprog is optional and asked for at run time.
 *
 * Who is answered what:
 *
 * - only the current user, never a visitor or the guest, and only when the scope was built for them: no user id is
 *   taken from anybody;
 * - only the programs {@see \tool_muprog\local\allocation::get_my_allocations()} gives them (which leaves out archived
 *   programs and allocations, and keeps muprog's tenant rule), without drafts, and within the category narrowing;
 * - a course is a step only where the showcase would list it to this user ({@see population::admitted()} over the root
 *   scope). A withheld step leaves no gap, count or name, a set with one prints no rule, and a program with no step left
 *   is neither a row nor a choice of the picker;
 * - attendance and credits steps are the program's own content and are named as stored.
 *
 * Nothing is written and no event is triggered: muprog's own program page logs a view and may repair enrolments, this
 * does neither, so what the sync has not done yet reads as waiting. A program's name and dates are those of the user's
 * allocation, never the program's date rules.
 *
 * The statements do not grow with the number of programs or steps: the allocations, the programs with their contexts,
 * the items, the completions, the course rows, the showcase's own gate and local_unlistedcourses' memoised answer.
 * Nothing is cached beyond the request.
 *
 * Every name of a program, group and step is plain text ({@see plaintext::format()}): the caller escapes it once for its
 * own sink.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class programs {
    /** @var int The most programs one answer holds. */
    public const CAP = 20;

    /** @var int The most cards "My programs" draws ({@see mine()}); the rest are in muprog's report below them. */
    public const CARDS = 12;

    /** @var int The most steps one program holds. */
    public const STEPS = 60;

    /** @var string The setting that offers programs in the Trails view; on unless an explicit '0' was stored. */
    public const SETTING = 'calendarprograms';

    /**
     * Whether the site shows programs in the Trails view: on unless an explicit '0' was stored, so no upgrade step writes
     * it. Whether there are programs to show is {@see available()}.
     *
     * @return bool
     */
    public static function enabled(): bool {
        return (string) get_config('theme_dimensions', self::SETTING) !== '0';
    }

    /**
     * Whether the Trails view has programs to offer: the site's setting and a site with programs, asked in that order.
     *
     * @return bool
     */
    public static function offered(): bool {
        return self::enabled() && self::available();
    }

    /**
     * Whether the site has programs to show: tool_muprog installed, enrol_muprog enabled, a live program (muprog's own
     * flag) and the draft column the reader asks for, which an older or not yet upgraded muprog lacks. Reads no table
     * beyond core's cached column list.
     *
     * @param string $class The class whose presence says tool_muprog is installed; a test names a missing one.
     * @param string $column The program column that must exist; a test names a missing one.
     * @return bool
     */
    public static function available(string $class = 'tool_muprog\local\allocation', string $column = 'draft'): bool {
        global $DB;

        // The order matters: tool_mulib, which muprog requires, is only asked once muprog is there.
        return class_exists($class)
            && enrol_is_enabled('muprog')
            && \tool_mulib\local\mulib::is_muprog_active()
            && $DB->get_manager()->table_exists('tool_muprog_program')
            && $DB->get_manager()->field_exists('tool_muprog_program', $column);
    }

    /**
     * The current user's programs for a window.
     *
     * A program is a row when its period meets the window: from the allocation's start to its completion, else to its
     * end, else open. `options` names every program with a step to draw, in or out of the window.
     *
     * @param window $window The months asked.
     * @param scope $scope The current user's calendar scope; only its category narrowing is read.
     * @param int $now The instant the states are decided for.
     * @param int|null $only The one program to keep as a row, null for every program; any id the viewer has no
     *      allocation to (zero and negative ones included) keeps none. It narrows the rows before the cap of
     *      {@see CAP}, so a program past the cap can be asked for; `options` still names every program.
     * @param category_scope|null $root The current user's {@see population::gate_scope()} where the caller has built it,
     *      null to build it here when a course step needs it.
     * @return array 'truncated' (more than {@see CAP} programs meet the window); 'options' (id, name; by name);
     *      'programs', by start then name, each: id, name, categoryid (0 for a system program), state
     *      ({@see states::program()}), first, last (0 when open), due, completed (0 for none), done (steps done among
     *      those held), truncated (more than {@see STEPS} steps), groups (id, label, depth, rule; '' where withheld) and
     *      steps; 'courses', the rows of {@see display::rows()} of the courses the steps name, by course id, as stored
     *      (their names are not formatted: print the step's). A step is:
     *      id, type, courseid (0 outside a course step), name, position, group (a set's id, 0 for none), points (what it
     *      counts towards its set's minimum points), start and end (its bar, 0 for none or open), completed, pending (a
     *      completion recorded and not yet in effect: its time), state, reason ('start', 'step', 'set', 'waiting' or ''
     *      when not locked), reasonname (the set's, for 'set'), opens (the date, for 'start'; for 'step' and 'set', the
     *      date the completion of what it waits on takes effect, 0 when that is not recorded), next (the step the
     *      learner is on: never one whose completion is pending), after (the id of the step above that it waits on, 0
     *      otherwise), waits ('step', 'set' or '': a dependency of a locked step that a line cannot draw) and waitsname
     *      ('' when it is withheld).
     */
    public static function answer(
        window $window,
        scope $scope,
        int $now,
        ?int $only = null,
        ?category_scope $root = null
    ): array {
        global $USER;

        $none = ['truncated' => false, 'options' => [], 'programs' => [], 'courses' => []];
        if (display::visitor()) {
            return $none;
        }
        if ($scope->viewerid !== (int) $USER->id) {
            return $none;
        }
        if (scope::loginas_course() > 0) {
            return $none;
        }
        if (!self::offered()) {
            return $none;
        }

        $allocations = [];
        foreach (\tool_muprog\local\allocation::get_my_allocations() as $allocation) {
            $allocations[(int) $allocation->programid] = $allocation;
        }
        if (!$allocations) {
            return $none;
        }
        $heads = self::heads(array_keys($allocations), $scope->tree);
        if (!$heads) {
            return $none;
        }
        $allocations = array_intersect_key($allocations, $heads);
        $structures = self::structures(array_keys($heads));
        $courses = self::admitted($structures, $root);

        $options = [];
        $rows = [];
        foreach ($heads as $programid => $head) {
            $leaves = array_values(array_filter(
                $structures[$programid]->leaves,
                static fn(array $leaf): bool => $leaf['type'] !== 'course' || isset($courses[$leaf['courseid']])
            ));
            if (!$leaves) {
                continue;
            }
            $options[] = ['id' => $programid, 'name' => $head['name']];
            $allocation = $allocations[$programid];
            $first = (int) $allocation->timestart;
            $last = (int) ($allocation->timecompleted ?: $allocation->timeend);
            // A completion or an end set before the start (muprog checks neither) is a period that starts there.
            if ($last > 0 && $last < $first) {
                $first = $last;
            }
            if (
                ($only === null || $only === $programid)
                && $first <= $window->tend && (!$last || $last >= $window->tstart)
            ) {
                $rows[] = ['sort' => [$first, \core_text::strtolower($head['name']), $programid], 'leaves' => $leaves,
                    'first' => $first, 'last' => $last];
            }
        }
        usort($options, static fn(array $a, array $b): int => [\core_text::strtolower($a['name']), $a['id']]
            <=> [\core_text::strtolower($b['name']), $b['id']]);
        usort($rows, static fn(array $a, array $b): int => $a['sort'] <=> $b['sort']);
        $truncated = count($rows) > self::CAP;
        $rows = array_slice($rows, 0, self::CAP);

        $completions = self::completions(array_map(
            static fn(array $row): int => (int) $allocations[$row['sort'][2]]->id,
            $rows
        ));
        $programs = [];
        $drawn = [];
        foreach ($rows as $row) {
            $programid = $row['sort'][2];
            $allocation = $allocations[$programid];
            $program = self::program(
                $heads[$programid],
                $allocation,
                $structures[$programid],
                $row['leaves'],
                $courses,
                $completions[(int) $allocation->id] ?? [],
                $now
            );
            $programs[] = ['id' => $programid, 'name' => $heads[$programid]['name'],
                'categoryid' => $heads[$programid]['categoryid'], 'state' => states::program($allocation, $now),
                'first' => $row['first'], 'last' => $row['last'], 'due' => (int) $allocation->timedue,
                'completed' => (int) $allocation->timecompleted] + $program;
            foreach ($program['steps'] as $step) {
                if ($step['courseid']) {
                    $drawn[$step['courseid']] = $courses[$step['courseid']];
                }
            }
        }
        return ['truncated' => $truncated, 'options' => $options, 'programs' => $programs, 'courses' => $drawn];
    }

    /**
     * The current user's own live allocation to one program, for the program's page: the steps, states and dates of
     * {@see answer()}, read by the same steps, and what the page draws beside them.
     *
     * The calendar's setting is not asked ({@see available()}, not {@see offered()}): the page does not depend on the
     * Trails view. Answered for the current user only, from {@see \tool_muprog\local\allocation::get_my_allocations()},
     * so an archived allocation or program, another user's allocation and muprog's tenant rule are left out as they are
     * from the calendar; a draft program is left out by {@see heads()}. Nothing is written and no event is triggered.
     *
     * @param int $programid The program.
     * @param int $now The instant the states are decided for.
     * @return array|null Null for a visitor or the guest, a "log in as" session confined to a course, a site without
     *      programs, no live allocation, a draft program or a program with no step to draw. Otherwise one entry of
     *      {@see answer()}'s `programs` (its `groups` each with `completed` too, the set's own completion in effect or
     *      that of a set above it, and the set's own `type`, `min`, `minpoints` and `total`, how many children it
     *      lists), and: `top` (the top set: type, min, minpoints, total, and `printable`, false where a child of it is
     *      withheld, so its rule would tell of it), `courses` (the rows of {@see display::rows()} of the courses the
     *      steps name, by id), `allocation` (the allocation row),
     *      `program` (the program row), `attendance` (item id => muprog's attendance status, 0 for none recorded, for
     *      each attendance step) and `hidden` (how many items of the program are not drawn: the course steps the showcase
     *      withholds, counted and never named).
     */
    public static function page(int $programid, int $now): ?array {
        global $DB, $USER;

        if (display::visitor() || $programid <= 0 || !self::available()) {
            return null;
        }
        // A session confined to a course is answered nothing, as by answer(): the program reaches beyond that course.
        if (scope::loginas_course() > 0) {
            return null;
        }
        $allocation = null;
        foreach (\tool_muprog\local\allocation::get_my_allocations() as $row) {
            if ((int) $row->programid === $programid) {
                $allocation = $row;
                break;
            }
        }
        if ($allocation === null) {
            return null;
        }
        $heads = self::heads([$programid], null);
        if (!isset($heads[$programid])) {
            return null;
        }
        $structure = self::structures([$programid])[$programid];
        $courses = self::admitted([$programid => $structure]);
        $leaves = array_values(array_filter(
            $structure->leaves,
            static fn(array $leaf): bool => $leaf['type'] !== 'course' || isset($courses[$leaf['courseid']])
        ));
        if (!$leaves) {
            return null;
        }
        $completions = self::completions([(int) $allocation->id])[(int) $allocation->id] ?? [];
        $program = self::program($heads[$programid], $allocation, $structure, $leaves, $courses, $completions, $now);

        // The sets above each set: a set is complete once it or any of them is, as a step is not required once a set
        // above it is.
        $above = [];
        foreach ($leaves as $leaf) {
            foreach ($leaf['ancestors'] as $depth => $setid) {
                $above[$setid] ??= array_slice($leaf['ancestors'], 0, $depth);
            }
        }
        // The page words a set's rule itself, so its groups carry the set's own terms beside the calendar's four keys.
        // A program completed as a whole (an override included) completes every set, as it makes every step not
        // required in program().
        $programdone = (bool) $allocation->timecompleted;
        foreach ($program['groups'] as $index => $group) {
            $set = $structure->sets[(int) $group['id']];
            $program['groups'][$index] += [
                'completed' => $programdone || (bool) array_filter(
                    array_merge($above[(int) $group['id']] ?? [], [(int) $group['id']]),
                    static fn(int $setid): bool => self::in_effect($completions, $setid, $now)
                ),
                'type' => $set['type'],
                'min' => $set['min'],
                'minpoints' => $set['minpoints'],
                'total' => $set['listed'],
            ];
        }

        // The top set's rule counts every child it lists, so it is printable only when every one of them is drawn.
        $stepsdrawn = array_flip(array_column($program['steps'], 'id'));
        $setsdrawn = [];
        $drawn = [];
        $attendance = [];
        foreach ($leaves as $leaf) {
            if (!isset($stepsdrawn[$leaf['id']])) {
                continue;
            }
            $setsdrawn += array_flip($leaf['ancestors']);
            if ($leaf['courseid']) {
                $drawn[$leaf['courseid']] = $courses[$leaf['courseid']];
            }
            if ($leaf['type'] === 'attendance') {
                $attendance[$leaf['id']] = 0;
            }
        }
        $topid = (int) $leaves[0]['ancestors'][0];
        $topset = $structure->sets[$topid];
        $topdrawn = array_filter(
            $topset['children'],
            static fn(int $child): bool => isset($stepsdrawn[$child]) || isset($setsdrawn[$child])
        );

        if ($attendance) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($attendance), SQL_PARAMS_NAMED, 'itm');
            $records = $DB->get_records_select(
                'tool_muprog_attendance',
                "userid = :userid AND itemid {$insql}",
                $params + ['userid' => (int) $USER->id],
                '',
                'id, itemid, status'
            );
            foreach ($records as $record) {
                $attendance[(int) $record->itemid] = (int) $record->status;
            }
        }

        $first = (int) $allocation->timestart;
        $last = (int) ($allocation->timecompleted ?: $allocation->timeend);
        // A completion or an end set before the start (muprog checks neither) is a period that starts there, as in
        // answer().
        if ($last > 0 && $last < $first) {
            $first = $last;
        }

        return ['id' => $programid, 'name' => $heads[$programid]['name'],
            'categoryid' => $heads[$programid]['categoryid'], 'state' => states::program($allocation, $now),
            'first' => $first, 'last' => $last,
            'due' => (int) $allocation->timedue, 'completed' => (int) $allocation->timecompleted] + $program + [
            'top' => [
                'type' => $topset['type'],
                'min' => $topset['min'],
                'minpoints' => $topset['minpoints'],
                'total' => $topset['listed'],
                'printable' => count($topdrawn) === $topset['listed'],
            ],
            'courses' => $drawn,
            'allocation' => $allocation,
            'program' => $DB->get_record('tool_muprog_program', ['id' => $programid], '*', MUST_EXIST),
            'attendance' => $attendance,
            'hidden' => count($structure->leaves) - count($leaves),
        ];
    }

    /**
     * The current user's own live programs as the cards of "My programs": those in progress or those completed, with
     * how many of each there are and how many allocations muprog lists in all.
     *
     * Read with the same private steps as {@see page()}, for every allocation of
     * {@see \tool_muprog\local\allocation::get_my_allocations()} at once (so archived allocations and programs, another
     * user's allocations and muprog's tenant rule are left out as they are from the calendar), drafts left out by
     * {@see heads()} and course steps by {@see admitted()}; a program with no step left is no card and in no count but
     * `all`. In progress is muprog's `open`, `overdue` and `future` (overdue first, then open, then not open yet, each by
     * due date, start and name); completed is `completed` (the latest first); a program that ended without completion
     * (`failed`) is in neither, only in the report. A card's `done` is {@see page()}'s count of the same program: the
     * items drawn whose completion is in effect, which is when {@see states::step()} reads done.
     *
     * The statements do not grow with the number of programs: the allocations, the programs with their contexts, the
     * items, the course rows with the showcase's gate, then, for the cards drawn only, the completions and the program
     * rows (their image). Nothing is written and no event is triggered.
     *
     * @param bool $completed The completed programs, else those in progress.
     * @param int $now The instant the states are decided for.
     * @return array|null Null for a visitor or the guest, a "log in as" session confined to a course, a site without
     *      programs, or no program to draw a card for in either list. Otherwise: `completed` (the list asked for),
     *      `counts` (`inprogress`, `completed`, and `all`: every live allocation muprog lists, the report's rows),
     *      `truncated` (more than {@see CARDS} in the list asked for) and `programs`, at most {@see CARDS}, each: id,
     *      name (plain), categoryid (0 for a system program), state ({@see states::program()}), first, last (0 when
     *      open), due, completed (0 for none), done, total (the items drawn), hidden (the items not drawn, as the
     *      program page's answer counts them), allocation (the allocation row) and program (id, contextid,
     *      presentationjson: muprog's image).
     */
    public static function mine(bool $completed, int $now): ?array {
        global $DB;

        if (display::visitor() || !self::available()) {
            return null;
        }
        // A session confined to a course is answered nothing, as by answer(): the programs reach beyond that course.
        if (scope::loginas_course() > 0) {
            return null;
        }
        $allocations = [];
        foreach (\tool_muprog\local\allocation::get_my_allocations() as $allocation) {
            $allocations[(int) $allocation->programid] = $allocation;
        }
        if (!$allocations) {
            return null;
        }
        $heads = self::heads(array_keys($allocations), null);
        if (!$heads) {
            return null;
        }
        $structures = self::structures(array_keys($heads));
        $courses = self::admitted($structures);

        $lists = ['inprogress' => [], 'completed' => []];
        foreach ($heads as $programid => $head) {
            $leaves = array_values(array_filter(
                $structures[$programid]->leaves,
                static fn(array $leaf): bool => $leaf['type'] !== 'course' || isset($courses[$leaf['courseid']])
            ));
            if (!$leaves) {
                continue;
            }
            $allocation = $allocations[$programid];
            $state = states::program($allocation, $now);
            $list = match ($state) {
                'completed' => 'completed',
                'open', 'overdue', 'future' => 'inprogress',
                default => null,
            };
            if ($list === null) {
                continue;
            }
            $due = (int) $allocation->timedue;
            $lists[$list][] = [
                'sort' => $list === 'completed'
                    ? [-(int) $allocation->timecompleted, \core_text::strtolower($head['name']), $programid]
                    : [['overdue' => 0, 'open' => 1, 'future' => 2][$state], $due ?: PHP_INT_MAX,
                        (int) $allocation->timestart, \core_text::strtolower($head['name']), $programid],
                'id' => $programid,
                'state' => $state,
                'leaves' => array_column($leaves, 'id'),
                'hidden' => count($structures[$programid]->leaves) - count($leaves),
            ];
        }
        if (!$lists['inprogress'] && !$lists['completed']) {
            return null;
        }

        $rows = $lists[$completed ? 'completed' : 'inprogress'];
        usort($rows, static fn(array $a, array $b): int => $a['sort'] <=> $b['sort']);
        $truncated = count($rows) > self::CARDS;
        $rows = array_slice($rows, 0, self::CARDS);

        $programs = [];
        if ($rows) {
            $ids = array_column($rows, 'id');
            $completions = self::completions(array_map(static fn(int $id): int => (int) $allocations[$id]->id, $ids));
            $records = $DB->get_records_list('tool_muprog_program', 'id', $ids, '', 'id, contextid, presentationjson');
            foreach ($rows as $row) {
                $programid = $row['id'];
                // A program deleted since heads() read it in this request has no row: it is no card.
                if (!isset($records[$programid])) {
                    continue;
                }
                $allocation = $allocations[$programid];
                $done = $completions[(int) $allocation->id] ?? [];
                $programs[] = [
                    'id' => $programid,
                    'name' => $heads[$programid]['name'],
                    'categoryid' => $heads[$programid]['categoryid'],
                    'state' => $row['state'],
                    'first' => (int) $allocation->timestart,
                    'last' => (int) ($allocation->timecompleted ?: $allocation->timeend),
                    'due' => (int) $allocation->timedue,
                    'completed' => (int) $allocation->timecompleted,
                    'done' => count(array_filter(
                        $row['leaves'],
                        static fn(int $itemid): bool => self::in_effect($done, $itemid, $now)
                    )),
                    'total' => count($row['leaves']),
                    'hidden' => $row['hidden'],
                    'allocation' => $allocation,
                    'program' => $records[$programid],
                ];
            }
        }

        return [
            'completed' => $completed,
            'counts' => [
                'inprogress' => count($lists['inprogress']),
                'completed' => count($lists['completed']),
                'all' => count($allocations),
            ],
            'truncated' => $truncated,
            'programs' => $programs,
        ];
    }

    /**
     * The programs among these that are released and inside the category narrowing, one statement.
     *
     * @param int[] $programids The programs the current user is allocated to.
     * @param int[]|null $tree The categories a program must sit in, null without a narrowing.
     * @return array[] By program id: name (formatted, plain), context and categoryid (0 for a system program).
     */
    private static function heads(array $programids, ?array $tree): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal($programids, SQL_PARAMS_NAMED, 'prg');
        $ctxselect = context_helper::get_preload_record_columns_sql('ctx');
        $records = $DB->get_records_sql(
            "SELECT p.id, p.fullname, {$ctxselect}
               FROM {tool_muprog_program} p
               JOIN {context} ctx ON ctx.id = p.contextid
              WHERE p.id {$insql} AND p.draft = 0",
            $params
        );
        $heads = [];
        foreach ($records as $record) {
            $contextid = (int) $record->ctxid;
            context_helper::preload_from_record($record);
            $context = \core\context::instance_by_id($contextid);
            $categoryid = $context->contextlevel == CONTEXT_COURSECAT ? (int) $context->instanceid : 0;
            if ($tree !== null && !in_array($categoryid, array_map('intval', $tree), true)) {
                continue;
            }
            $heads[(int) $record->id] = [
                'name' => self::text($record->fullname, $context),
                'context' => $context,
                'categoryid' => $categoryid,
            ];
        }
        return $heads;
    }

    /**
     * The trees of these programs, one statement.
     *
     * @param int[] $programids The programs.
     * @return structure[] By program id, one for every id given.
     */
    private static function structures(array $programids): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal($programids, SQL_PARAMS_NAMED, 'prg');
        $records = $DB->get_records_select(
            'tool_muprog_item',
            "programid {$insql}",
            $params,
            'id',
            'id, programid, type, topitem, courseid, previtemid, fullname, sequencejson, minprerequisites, minpoints, points'
        );
        $items = array_fill_keys($programids, []);
        foreach ($records as $record) {
            $items[(int) $record->programid][] = $record;
        }
        return array_map(static fn(array $rows): structure => structure::of($rows), $items);
    }

    /**
     * The rows of the course steps the showcase would list to the current user.
     *
     * @param structure[] $structures The programs' trees.
     * @param category_scope|null $root The current user's {@see population::gate_scope()}, null to build it here.
     * @return \stdClass[] By course id.
     */
    private static function admitted(array $structures, ?category_scope $root = null): array {
        $courseids = [];
        foreach ($structures as $structure) {
            foreach ($structure->leaves as $leaf) {
                if ($leaf['type'] === 'course') {
                    $courseids[$leaf['courseid']] = $leaf['courseid'];
                }
            }
        }
        if (!$courseids) {
            return [];
        }
        $rows = display::rows(array_values($courseids));
        return population::admitted($root ?? population::gate_scope(), $rows);
    }

    /**
     * The item completions of these allocations, one statement.
     *
     * @param int[] $allocationids The allocations.
     * @return array allocationid => itemid => completion time, which may be ahead (a delayed completion).
     */
    private static function completions(array $allocationids): array {
        global $DB;

        if (!$allocationids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($allocationids, SQL_PARAMS_NAMED, 'alc');
        $records = $DB->get_records_select(
            'tool_muprog_completion',
            "allocationid {$insql}",
            $params,
            '',
            'id, allocationid, itemid, timecompleted'
        );
        $completions = [];
        foreach ($records as $record) {
            $completions[(int) $record->allocationid][(int) $record->itemid] = (int) $record->timecompleted;
        }
        return $completions;
    }

    /**
     * Whether an item's completion is in effect: recorded, and its time come. muprog writes a delayed completion ahead
     * (the item's completion delay), and the item is done only from then; the calendar's steps, the program page's sets
     * and the cards' counts all read it here.
     *
     * @param int[] $completions itemid => completion time, of one allocation ({@see completions()}).
     * @param int $itemid The item.
     * @param int $now The instant.
     * @return bool
     */
    private static function in_effect(array $completions, int $itemid, int $now): bool {
        return isset($completions[$itemid]) && $completions[$itemid] <= $now;
    }

    /**
     * One program's done count, groups and steps.
     *
     * @param array $head The program, of {@see heads()}.
     * @param \stdClass $allocation The current user's allocation.
     * @param structure $structure The program's tree.
     * @param array[] $leaves The leaves to draw, withheld courses already out, in tree order.
     * @param \stdClass[] $courses The admitted course rows, by id.
     * @param int[] $completions itemid => completion time, of this allocation.
     * @param int $now The instant.
     * @return array 'done', 'truncated', 'groups' and 'steps', as {@see answer()} documents them.
     */
    private static function program(
        array $head,
        \stdClass $allocation,
        structure $structure,
        array $leaves,
        array $courses,
        array $completions,
        int $now
    ): array {
        $truncated = count($leaves) > self::STEPS;
        $leaves = array_slice($leaves, 0, self::STEPS);

        // What is drawn: each step by id, and each set holding a drawn step anywhere below it.
        $stepsdrawn = array_column($leaves, null, 'id');
        $setsdrawn = [];
        foreach ($leaves as $leaf) {
            $setsdrawn += array_flip($leaf['ancestors']);
        }

        $effective = static fn(int $itemid): bool => self::in_effect($completions, $itemid, $now);
        $start = (int) $allocation->timestart;
        $end = (int) $allocation->timeend;
        $started = $start <= $now;
        // A program completed by hand has no completion row of its own: the allocation's flag says it, as it does for
        // {@see states::program()}.
        $programdone = (bool) $allocation->timecompleted;
        $closed = $end && $end < $now;
        $overdue = states::program($allocation, $now) === 'overdue';
        $locks = programlock::locked_in(
            array_filter(array_column($leaves, 'courseid')),
            (int) $allocation->programid
        );

        $names = [];
        foreach ($leaves as $leaf) {
            $courseid = $leaf['courseid'];
            if ($courseid) {
                context_helper::preload_from_record(clone $courses[$courseid]);
                $names[$leaf['id']] = self::text($courses[$courseid]->fullname, \core\context\course::instance($courseid));
            } else {
                $names[$leaf['id']] = self::text($leaf['name'], $head['context']);
            }
        }

        $steps = [];
        $taken = false;
        $above = 0;
        foreach ($leaves as $index => $leaf) {
            $id = $leaf['id'];
            $courseid = $leaf['courseid'];
            $when = $completions[$id] ?? 0;
            $done = $effective($id);
            // Completed, the completion taking effect later (the item's completion delay): nothing is left to take.
            $pending = !$done && $when > 0;
            $notrequired = $programdone || (bool) array_filter($leaf['ancestors'], $effective);
            $previous = $leaf['previtemid'];
            // A course step is locked while muprog keeps its enrolment suspended. A step without a course has no
            // enrolment, so it is read by the rule that releases one ({@see \tool_muprog\local\allocation::fix_user_enrolments()}):
            // the allocation started and the item before it, a set included, completed with the completion in effect.
            $locked = $courseid ? isset($locks[$courseid]) : (!$started || ($previous && !$effective($previous)));
            [$barstart, $barend] = $courseid
                ? states::bar((int) $courses[$courseid]->startdate, (int) $courses[$courseid]->enddate, $start, $end)
                : [0, 0];

            $next = !$taken && $started && !$done && !$pending && !$notrequired && !$closed && !$locked;
            $taken = $taken || $next;
            $state = states::step(
                $done,
                $notrequired,
                (bool) $closed,
                $locked,
                $barend && $barend < $now,
                $next,
                $overdue
            );

            // The step it waits on: a line to the step above, else words naming it only while it is drawn.
            $kind = '';
            $name = '';
            if ($previous) {
                $isset = isset($structure->sets[$previous]);
                $kind = $isset && isset($setsdrawn[$previous]) ? 'set' : 'step';
                if ($kind === 'set') {
                    $name = self::text($structure->sets[$previous]['name'], $head['context']);
                } else if (isset($stepsdrawn[$previous])) {
                    $name = $names[$previous];
                }
            }
            $connected = $previous && $previous === $above;

            $reason = '';
            $reasonname = '';
            $opens = 0;
            if ($state === states::LOCKED) {
                [$reason, $opens] = states::reason($start, $now, $previous && !$effective($previous));
                if ($reason === 'after') {
                    $reason = $kind;
                    // The wording for a step names none: it is "the previous step".
                    $reasonname = $kind === 'set' ? $name : '';
                    // What it waits on is complete and its completion takes effect later: it opens from then.
                    $opens = $completions[$previous] ?? 0;
                }
            }
            // Words of a dependency only where it holds the step back: a step done or open waits on nothing.
            $waits = $state === states::LOCKED && !$connected;

            $steps[] = [
                'id' => $id,
                'type' => $leaf['type'],
                'courseid' => $courseid,
                'name' => $names[$id],
                'position' => $index + 1,
                'group' => count($leaf['ancestors']) > 1 ? (int) end($leaf['ancestors']) : 0,
                'points' => $leaf['points'],
                'start' => $barstart,
                'end' => $barend,
                'completed' => $done ? $when : 0,
                'pending' => $done ? 0 : $when,
                'state' => $state,
                'reason' => $reason,
                'reasonname' => $reasonname,
                'opens' => $opens,
                'next' => $next,
                'after' => $connected ? $previous : 0,
                'waits' => $waits ? $kind : '',
                'waitsname' => $waits ? $name : '',
            ];
            $above = $id;
        }

        return [
            'done' => count(array_keys(array_column($steps, 'state'), states::DONE, true)),
            'truncated' => $truncated,
            'groups' => self::groups($head, $structure, $leaves, $stepsdrawn, $setsdrawn),
            'steps' => $steps,
        ];
    }

    /**
     * The headings of the drawn steps: each set that directly holds one, in the order its first step comes.
     *
     * @param array $head The program, of {@see heads()}.
     * @param structure $structure The program's tree.
     * @param array[] $leaves The drawn leaves.
     * @param array $stepsdrawn The drawn leaves by id.
     * @param array $setsdrawn The ids of the sets holding a drawn step, as keys.
     * @return array[] id, label (the path of set names below the top), depth and rule ('' where a child is not drawn).
     */
    private static function groups(
        array $head,
        structure $structure,
        array $leaves,
        array $stepsdrawn,
        array $setsdrawn
    ): array {
        $groups = [];
        foreach ($leaves as $leaf) {
            $path = array_slice($leaf['ancestors'], 1);
            if (!$path) {
                continue;
            }
            $setid = end($path);
            if (isset($groups[$setid])) {
                continue;
            }
            $set = $structure->sets[$setid];
            $drawn = array_filter(
                $set['children'],
                static fn(int $child): bool => isset($stepsdrawn[$child]) || isset($setsdrawn[$child])
            );
            // The rule counts all the set's children, so it says something false, or tells of a withheld one, unless
            // every one of them is drawn.
            $rule = '';
            if (count($drawn) === $set['listed']) {
                $rule = get_string('sequencetype_' . $set['type'], 'tool_muprog', (object) [
                    'min' => $set['min'],
                    'minpoints' => $set['minpoints'],
                    'total' => $set['listed'],
                ]);
            }
            $groups[$setid] = [
                'id' => $setid,
                'label' => implode(' › ', array_map(
                    static fn(int $id): string => self::text($structure->sets[$id]['name'], $head['context']),
                    $path
                )),
                'depth' => count($path),
                'rule' => $rule,
            ];
        }
        return array_values($groups);
    }

    /**
     * A stored name as plain text in its context.
     *
     * @param string $name The stored name.
     * @param \core\context $context The context it belongs to.
     * @return string
     */
    private static function text(string $name, \core\context $context): string {
        return plaintext::format($name, $context);
    }
}
