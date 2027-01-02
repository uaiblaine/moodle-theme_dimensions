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
 * Theme Dimensions - The rules of the class report of competency ratings
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\competency;

use context;
use context_course;
use core_competency\api;
use core_group\visibility;
use core_reportbuilder\local\helpers\database;
use core_user\fields;
use report_competency\output\report;
use report_competency\output\user_course_navigation;
use theme_dimensions\local\coursestaff;
use theme_dimensions\local\plaintext;

/**
 * Who may read the class report, which learners it lists, and which competencies it shows as columns.
 *
 * The class report replaces core's one-learner breakdown (report/competency/index.php without a `user` parameter)
 * with one row per learner and one column per course competency
 * ({@see \theme_dimensions\reportbuilder\local\systemreports\class_ratings}). Every rule it applies lives here, so
 * the page, the table's own requests and the download read the same answer:
 *
 * - {@see may_view()} repeats core's check, which lived in core's export
 *   (`api::list_user_competencies_in_course()`), the call the class mode no longer makes;
 * - {@see groups()} is the group rule, stricter than core's page on purpose;
 * - {@see learners()} is the base condition built from both.
 *
 * Nothing here writes: core's export inserts a `competency_usercompcourse` row per missing competency on a read,
 * and the class report reads those rows in SQL instead.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class classreport {
    /**
     * The most competency columns one request builds, in the course's order.
     *
     * Each column is two correlated subqueries per row read, and core's table computes every row of the report
     * before it pages. Past the cap the page says how many it shows; a learner's breakdown lists every competency,
     * and the activity filter keeps one activity's competencies.
     */
    public const MAX_COLUMNS = 30;

    /** @var string The parameter of report/competency/index.php naming the learner of core's breakdown. */
    public const PARAM_USER = 'user';

    /** @var string Who is a row: core's capability for a learner rated in a course, as core's page lists them. */
    public const GRADABLE = 'moodle/competency:coursecompetencygradable';

    /** @var string Who may rate in the course, and so gets the grading dialogue's hooks on a cell. */
    public const GRADE = 'moodle/competency:competencygrade';

    /** @var string Who may read the user competencies of the class as a whole, asked at the course context. */
    public const USERVIEW = 'moodle/competency:usercompetencyview';

    /** @var string[] Either of them lets the viewer read the course's competencies, as core asks. */
    public const COURSEVIEW = ['moodle/competency:coursecompetencyview', 'moodle/competency:coursecompetencymanage'];

    /** @var int A search shorter than this many characters searches nothing. */
    public const SEARCH_MIN = 2;

    /** @var int The longest search kept, in characters. */
    public const SEARCH_MAX = 100;

    /** @var int The most learners one answer of the page's picker names; a search reaches the others. */
    public const PICKER_MAX = 50;

    /** @var string The alias of the group a learner's link names ({@see link_group()}). */
    public const LINK_GROUP = 'linkgroup';

    /**
     * Whether the request asks for the class rather than one learner: report/competency/index.php without a
     * positive `user` parameter.
     *
     * Read from the request, not from the page's URL: index.php fills its URL's `user` with the first gradable
     * learner when none was asked for, so the URL never tells the two modes apart.
     *
     * @return bool True when no learner is named.
     */
    public static function requested(): bool {
        return optional_param(self::PARAM_USER, 0, PARAM_INT) <= 0;
    }

    /**
     * Whether the current user may read the class report of this context.
     *
     * Core's page relies on the check of its export (`api::list_user_competencies_in_course()`): one of
     * {@see COURSEVIEW} in the course, and `user_competency::can_read_user_in_course()` for the learner shown. For
     * a whole class the second is asked once, as its course-level half: {@see USERVIEW} in the course context. A
     * viewer who reads learners only through per-user grants (a parent, a mentor, a plan reviewer) does not pass
     * and keeps core's one-learner page. Self-sufficient, because core's download.php calls only the site-level
     * require_login() before the report's can_view(): the course gate is {@see coursestaff::enters()}, the course
     * entry require_login($course) asks without its temporary guest access. A teacher whose own enrolment has lapsed
     * keeps the role, and both capabilities with it, and a password-less guest method would let them in as a guest:
     * the report lists every learner's ratings, a staff read. The site course is no class: every user is enrolled
     * there, so it is refused before anything is read.
     *
     * @param context $context The report's context.
     * @return bool True when the class report may be shown.
     */
    public static function may_view(context $context): bool {
        if (!$context instanceof context_course || !api::is_enabled()) {
            return false;
        }
        if ((int) $context->instanceid === (int) SITEID) {
            return false;
        }
        if (!coursestaff::enters(get_course((int) $context->instanceid))) {
            return false;
        }
        if (!has_any_capability(self::COURSEVIEW, $context)) {
            return false;
        }

        return has_capability(self::USERVIEW, $context);
    }

    /**
     * The groups the current user's class report is narrowed to.
     *
     * - A course without groups: everybody (null).
     * - Visible groups, or a viewer holding `moodle/site:accessallgroups` in the course: the group chosen in the
     *   page's group selector, or everybody when "All participants" is chosen (null).
     * - Separate groups, without `accessallgroups`: the chosen group when it is one of the viewer's own groups, or
     *   all of the viewer's own groups; a viewer in NO group gets no group at all ([]), so no row.
     *
     * The last case is stricter than core's page on purpose: core's active group is 0 for such a viewer, and 0
     * means everybody to core's enrolled-users query. Decided here, before any join is built, because an empty
     * list handed to `get_enrolled_with_capabilities_join()` also means every group.
     *
     * The choice is read from the session (`groups_get_course_group()` without update): the page's selector writes
     * it in index.php, and the table's own requests and the download, which carry no `group` parameter, read it.
     * A report built with the group parameter (`class_ratings::PARAM_GROUP`, which the class report's web services
     * pass) hands it here in place of the session's choice, and it goes through the same rule: a client posts it, so
     * it can only choose among what the rule already admits. The viewer's groups, and the
     * groups a viewer who reads every group may choose, are those of the course's default grouping, as core's selector
     * offers them; any other group lists nobody.
     *
     * @param \stdClass $course The course.
     * @param int|null $requested A group a client asked for (0 for all participants), or null for the session's choice.
     * @return array|null Group ids; null for no narrowing; an empty array for no row.
     */
    public static function groups(\stdClass $course, ?int $requested = null): ?array {
        global $USER;

        $mode = (int) groups_get_course_groupmode($course);
        if ($mode === NOGROUPS) {
            return null;
        }
        $chosen = $requested ?? (int) groups_get_course_group($course, false);
        $context = context_course::instance((int) $course->id);
        if ($mode !== SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context)) {
            if ($chosen <= 0) {
                return null;
            }
            $offered = array_map('intval', array_keys(
                groups_get_all_groups((int) $course->id, 0, (int) $course->defaultgroupingid, 'g.id')
            ));

            return in_array($chosen, $offered, true) ? [$chosen] : [];
        }

        $own = array_map('intval', array_keys(
            groups_get_all_groups((int) $course->id, (int) $USER->id, (int) $course->defaultgroupingid, 'g.id')
        ));
        if (!$own) {
            return [];
        }
        if ($chosen > 0) {
            return in_array($chosen, $own, true) ? [$chosen] : [];
        }

        return $own;
    }

    /**
     * The base condition of the class report: the user is a gradable learner of the course, in the viewer's groups.
     *
     * Core's enrolled-with-capability join ({@see GRADABLE}) as a subquery, so a learner enrolled by two methods is
     * still one row; active enrolments only where the viewer reads them so, as core's navigation of the breakdown
     * lists its learners (the grade report's `showonlyactiveenrol`, or a viewer without
     * `moodle/course:viewsuspendedusers`). Core's parameter names are renamed to Report Builder's, which a base
     * condition requires, each once per statement.
     *
     * @param context_course $context The course's context.
     * @param string $useridsql The SQL of the report's user id, the main table's `id`.
     * @param int|null $requested A group a client asked for, or null for the session's choice ({@see groups()}).
     * @return array [the SQL condition, its named parameters].
     */
    public static function learners(context_course $context, string $useridsql, ?int $requested = null): array {
        global $CFG;

        $groups = self::groups(get_course((int) $context->instanceid), $requested);
        if ($groups === []) {
            return ['1 = 0', []];
        }

        $default = !empty($CFG->grade_report_showonlyactiveenrol);
        $onlyactive = get_user_preferences('grade_report_showonlyactiveenrol', $default)
            || !has_capability('moodle/course:viewsuspendedusers', $context);
        $join = get_enrolled_with_capabilities_join($context, 'dimcr', self::GRADABLE, $groups ?? 0, (bool) $onlyactive);
        if ($join->cannotmatchanyrows) {
            return ['1 = 0', []];
        }

        $names = [];
        $rename = static function (string $name) use (&$names): string {
            if (!isset($names[$name])) {
                $names[$name] = database::generate_param_name();
            }
            return $names[$name];
        };
        [$sql, $params] = database::sql_replace_parameters(
            "SELECT dimcru.id FROM {user} dimcru {$join->joins} WHERE {$join->wheres}",
            $join->params,
            $rename
        );

        return ["{$useridsql} IN ({$sql})", $params];
    }

    /**
     * The competencies the class report shows as columns: the viewer's choice, else the first {@see MAX_COLUMNS}.
     *
     * The choice is a list of competency ids ({@see classreportpreference}); only those of the catalogue are kept, in
     * the course's order whatever order they were chosen in, at most {@see MAX_COLUMNS}, so a forged id, one of another
     * course or one the course no longer has matches nothing. A choice of which nothing is left reads as no choice.
     *
     * @param array $catalogue Competency id => record, as {@see catalogue()} returns them.
     * @param array|null $chosen The chosen competency ids, or null for no choice.
     * @return array Competency id => record, in display order.
     */
    public static function chosen(array $catalogue, ?array $chosen): array {
        $wanted = array_flip(array_map('intval', $chosen ?? []));
        $shown = array_intersect_key($catalogue, $wanted);
        if ($shown === []) {
            return array_slice($catalogue, 0, self::MAX_COLUMNS, true);
        }

        return array_slice($shown, 0, self::MAX_COLUMNS, true);
    }

    /**
     * The search a client asked for, as the class report applies it: cleaned, trimmed, at most {@see SEARCH_MAX}
     * characters, and empty when shorter than {@see SEARCH_MIN}.
     *
     * @param string $search The requested search.
     * @return string The search, or ''.
     */
    public static function search(string $search): string {
        $search = \core_text::substr(trim(clean_param($search, PARAM_TEXT)), 0, self::SEARCH_MAX);

        return \core_text::strlen($search) >= self::SEARCH_MIN ? $search : '';
    }

    /**
     * Every competency of the course, in the course's order, and the scale each is rated on.
     *
     * One statement. The scale is the competency's own or, without one, its framework's
     * (`competency::get_scale()`). With an activity, only the competencies linked to it, and only when the
     * activity is the course's (a module id is a parameter a client sends).
     *
     * @param int $courseid The course.
     * @param int $moduleid A course module of the course the current user can see, or 0; any other reads as unknown.
     * @return array Competency id => record (id, shortname, idnumber, scaleid, and the area it belongs to: areakey and
     *     area, its parent competency's or, at the top of a framework, the framework's), in the course's order.
     */
    public static function catalogue(int $courseid, int $moduleid): array {
        global $DB;

        $params = ['courseid' => $courseid];
        $modulesql = '';
        if ($moduleid > 0) {
            /* An activity the viewer cannot see, or one the course does not have, is an unknown activity: no
               competency matches, so it adds no column and answers nothing about itself. */
            $cm = get_fast_modinfo($courseid)->cms[$moduleid] ?? null;
            if ($cm === null || !$cm->uservisible) {
                return [];
            }
            $modulesql = "AND cc.competencyid IN (
                              SELECT mc.competencyid
                                FROM {competency_modulecomp} mc
                                JOIN {course_modules} cm ON cm.id = mc.cmid
                               WHERE mc.cmid = :cmid AND cm.course = :cmcourse)";
            $params += ['cmid' => $moduleid, 'cmcourse' => $courseid];
        }
        $records = $DB->get_records_sql(
            "SELECT c.id, c.shortname, c.idnumber, COALESCE(c.scaleid, f.scaleid) AS scaleid,
                    p.id AS parentid, p.shortname AS parentname, f.id AS frameworkid, f.shortname AS frameworkname
               FROM {competency_coursecomp} cc
               JOIN {competency} c ON c.id = cc.competencyid
               JOIN {competency_framework} f ON f.id = c.competencyframeworkid
          LEFT JOIN {competency} p ON p.id = c.parentid
              WHERE cc.courseid = :courseid {$modulesql}
           ORDER BY cc.sortorder, cc.id",
            $params
        );

        $competencies = [];
        foreach ($records as $record) {
            $competencies[(int) $record->id] = (object) [
                'id' => (int) $record->id,
                'shortname' => (string) $record->shortname,
                'idnumber' => (string) $record->idnumber,
                'scaleid' => (int) $record->scaleid,
                // Core names both beside a course's competency to whoever reads the course's competencies.
                'areakey' => $record->parentid ? 'c' . (int) $record->parentid : 'f' . (int) $record->frameworkid,
                'area' => (string) ($record->parentid ? $record->parentname : $record->frameworkname),
            ];
        }

        return $competencies;
    }

    /**
     * The activities the class report can be narrowed to: those the current user sees that a competency of the course is
     * linked to, in the course's order.
     *
     * The activity in force is listed too when the user sees it, linked to a competency or not, so a page opened on it can
     * say its name; one they cannot see is unknown here as in {@see catalogue()}.
     *
     * @param int $courseid The course.
     * @param int $moduleid The activity in force, or 0.
     * @return array Course module id => its name, plain.
     */
    public static function offered_modules(int $courseid, int $moduleid): array {
        global $DB;

        $linked = $DB->get_fieldset_sql(
            "SELECT DISTINCT mc.cmid
               FROM {competency_modulecomp} mc
               JOIN {course_modules} cm ON cm.id = mc.cmid
               JOIN {competency_coursecomp} cc ON cc.competencyid = mc.competencyid AND cc.courseid = cm.course
              WHERE cm.course = :courseid",
            ['courseid' => $courseid]
        );
        $wanted = array_flip(array_map('intval', $linked)) + [$moduleid => true];
        $modules = [];
        foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
            if (isset($wanted[(int) $cm->id]) && $cm->uservisible) {
                $modules[(int) $cm->id] = plaintext::from_formatted($cm->get_formatted_name(['escape' => false]));
            }
        }

        return $modules;
    }

    /**
     * The groups the class report can be narrowed to, as core's group selector of the course offers them: every group of
     * the default grouping to a viewer holding `moodle/site:accessallgroups`, the viewer's own to anybody else.
     *
     * The group in force is listed too when the group rule admits it and core shows it to the viewer: with visible groups
     * core opens the page of a viewer in no group on the course's first one.
     *
     * @param \stdClass $course The course.
     * @param int $groupid The group in force, or 0.
     * @return array Group id => its name, plain; empty for a course without groups.
     */
    public static function offered_groups(\stdClass $course, int $groupid): array {
        global $USER;

        if ((int) groups_get_course_groupmode($course) === NOGROUPS) {
            return [];
        }
        $context = context_course::instance((int) $course->id);
        $grouping = (int) $course->defaultgroupingid;
        $every = has_capability('moodle/site:accessallgroups', $context);
        $groups = groups_get_all_groups((int) $course->id, $every ? 0 : (int) $USER->id, $grouping);
        if ($groupid > 0 && !isset($groups[$groupid]) && self::groups($course, $groupid) === [$groupid]) {
            $groups += array_intersect_key(groups_get_all_groups((int) $course->id, 0, $grouping), [$groupid => true]);
        }

        return array_map(static fn(\stdClass $group): string => plaintext::format($group->name, $context), $groups);
    }

    /**
     * The group a link to a learner's breakdown has to name, for a report whose group a client chose.
     *
     * Core's page reads the group from its address into the session, lists the learners of that group and, for a learner
     * who is not among them, answers with the first one instead. So a link names the group the list was read under. A
     * viewer limited to several groups of their own reads them all together, which core's page cannot: there each link
     * names a group of theirs the learner is in, among the memberships core lets the viewer see: a group may keep its
     * members to themselves, and core's page would not find the learner there either.
     *
     * @param \stdClass $course The course.
     * @param int|null $requested The group a client asked for, or null for the session's choice, which the page keeps.
     * @param string $useralias The alias of the learner's row of the user table.
     * @return array [the group every link names or null for none, the SQL of the learner's own one or '', its parameters].
     */
    public static function link_group(\stdClass $course, ?int $requested, string $useralias): array {
        global $DB;

        if ($requested === null || (int) groups_get_course_groupmode($course) === NOGROUPS) {
            return [null, '', []];
        }
        $groups = self::groups($course, $requested);
        if ($groups === null || count($groups) < 2) {
            return [$groups[0] ?? 0, '', []];
        }
        [$insql, $params] = $DB->get_in_or_equal($groups, SQL_PARAMS_NAMED, database::generate_param_name('_'));

        $seen = '1 = 1';
        if (!visibility::can_view_all_groups((int) $course->id)) {
            [$seen, $seenparams] = visibility::sql_member_visibility_where(
                'dimg',
                'dimlg',
                $useralias,
                database::generate_param_name('_')
            );
            $params += $seenparams;
        }

        return [null, "(SELECT MIN(dimlg.groupid) FROM {groups_members} dimlg
                          JOIN {groups} dimg ON dimg.id = dimlg.groupid
                         WHERE dimlg.userid = {$useralias}.id AND dimlg.groupid {$insql} AND {$seen})", $params];
    }

    /**
     * A learner on core's page: their breakdown or, with a competency, their page of that competency in the course.
     *
     * @param int $courseid The course.
     * @param int $userid The learner.
     * @param int $moduleid The activity in force, or 0; the competency's page has none.
     * @param int|null $groupid The group the page has to be on ({@see link_group()}), or null to leave the session's.
     * @param int $competencyid A competency to stay on, or 0 for the breakdown.
     * @return \moodle_url
     */
    public static function learner_url(
        int $courseid,
        int $userid,
        int $moduleid,
        ?int $groupid,
        int $competencyid = 0
    ): \moodle_url {
        $group = $groupid === null ? [] : ['group' => $groupid];
        if ($competencyid > 0) {
            return new \moodle_url('/admin/tool/lp/user_competency_in_course.php', [
                'courseid' => $courseid,
                'competencyid' => $competencyid,
                'userid' => $userid,
            ] + $group);
        }
        $params = ['id' => $courseid, self::PARAM_USER => $userid];
        if ($moduleid > 0) {
            $params['mod'] = $moduleid;
        }

        return new \moodle_url('/report/competency/index.php', $params + $group);
    }

    /**
     * A person's identity fields in one line, plain.
     *
     * @param \stdClass $person A row holding the fields.
     * @param string[] $fields The fields core shows this reader (`core_user\fields::get_identity_fields()`).
     * @return string The fields that say something, or ''.
     */
    public static function identity(\stdClass $person, array $fields): string {
        $shown = array_map(static fn(string $field): string => trim((string) ($person->{$field} ?? '')), $fields);

        return implode(', ', array_filter($shown, static fn(string $value): bool => $value !== ''));
    }

    /**
     * The learners of the class report by name, for the picker beside it: the report's own rule ({@see learners()}) and
     * no filter of it, at most {@see PICKER_MAX} of them.
     *
     * The identity is what core shows this viewer of a person in the course
     * (`core_user\fields::get_identity_fields()`), nothing without `moodle/site:viewuseridentity`. Two statements.
     *
     * @param context_course $context The course's context.
     * @param int $moduleid The activity in force, or 0: the links keep it.
     * @param int $groupid A group asked for, 0 for every group the group rule admits.
     * @param string $search Part of a name, as {@see search()} cleans it.
     * @param int $competencyid A competency the links stay on ({@see learner_url()}), or 0; it is only written in them.
     * @return array total (how many the search matches) and learners, each: id, name, identity, url.
     */
    public static function find_learners(
        context_course $context,
        int $moduleid,
        int $groupid,
        string $search,
        int $competencyid = 0
    ): array {
        global $DB;

        $course = get_course((int) $context->instanceid);
        $viewfullnames = has_capability('moodle/site:viewfullnames', $context);
        [$where, $params] = self::learners($context, 'u.id', $groupid);
        $search = self::search($search);
        if ($search !== '') {
            [$namesql, $nameparams] = fields::get_sql_fullname('u', $viewfullnames);
            $where .= ' AND ' . $DB->sql_like($namesql, ':dimsearch', false, false);
            $params += $nameparams + ['dimsearch' => '%' . $DB->sql_like_escape($search) . '%'];
        }
        $total = $DB->count_records_sql("SELECT COUNT(1) FROM {user} u WHERE {$where}", $params);
        if ($total === 0) {
            return ['total' => 0, 'learners' => []];
        }

        $identity = fields::get_identity_fields($context);
        $names = fields::for_identity($context)->with_name()->get_sql('u', true, '', '', true);
        // The report's own order, by the name as it is written; a placeholder is used once in a statement.
        [$sort, $sortparams] = fields::get_sql_fullname('u', $viewfullnames);
        [$group, $groupsql, $groupparams] = self::link_group($course, $groupid, 'u');
        $groupselect = $groupsql === '' ? '' : ", {$groupsql} AS " . self::LINK_GROUP;
        $records = $DB->get_records_sql(
            "SELECT u.id {$names->selects} {$groupselect}
               FROM {user} u {$names->joins}
              WHERE {$where}
           ORDER BY {$sort}, u.id",
            $params + $names->params + $groupparams + $sortparams,
            0,
            self::PICKER_MAX
        );
        $learners = [];
        foreach ($records as $record) {
            $learners[] = [
                'id' => (int) $record->id,
                'name' => fullname($record, $viewfullnames),
                'identity' => self::identity($record, $identity),
                'url' => self::learner_url(
                    (int) $course->id,
                    (int) $record->id,
                    $moduleid,
                    $groupsql === '' ? $group : (int) $record->{self::LINK_GROUP},
                    $competencyid
                )->out(false),
            ];
        }

        return ['total' => $total, 'learners' => $learners];
    }

    /**
     * Every learner the class report lists, in the report's own order, which is the picker's ({@see find_learners()}).
     *
     * @param context_course $context The course's context.
     * @param int $groupid A group asked for, 0 for every group the group rule admits.
     * @return array User ids.
     */
    public static function ordered(context_course $context, int $groupid): array {
        global $DB;

        [$where, $params] = self::learners($context, 'u.id', $groupid);
        [$sort, $sortparams] = fields::get_sql_fullname('u', has_capability('moodle/site:viewfullnames', $context));
        $records = $DB->get_records_sql(
            "SELECT u.id, {$sort} AS dimname FROM {user} u WHERE {$where} ORDER BY dimname, u.id",
            $sortparams + $params
        );

        return array_map('intval', array_keys($records));
    }

    /**
     * The items of each scale the competencies are rated on, read once for the whole request.
     *
     * One statement for every scale. The items are numbered from 1, as a rating stores them, and trimmed as
     * `grade_scale::load_items()` does; each in two spellings: plain for a template's double stash, escaped for a
     * select option of the filter form, which prints its labels raw.
     *
     * @param array $competencies The competencies, as {@see catalogue()} and {@see chosen()} return them.
     * @param context $context The context the names are formatted in.
     * @return array Scale id => ['plain' => rating => name, 'escaped' => rating => name].
     */
    public static function scales(array $competencies, context $context): array {
        global $DB;

        $ids = array_values(array_unique(array_map(static fn(\stdClass $c): int => $c->scaleid, $competencies)));
        $scales = [];
        if (!$ids) {
            return $scales;
        }
        foreach ($DB->get_records_list('scale', 'id', $ids, '', 'id, scale') as $record) {
            $plain = [];
            $escaped = [];
            foreach (explode(',', (string) $record->scale) as $index => $item) {
                $plain[$index + 1] = plaintext::format(trim($item), $context);
                $escaped[$index + 1] = format_string(trim($item), true, ['context' => $context]);
            }
            $scales[(int) $record->id] = ['plain' => $plain, 'escaped' => $escaped];
        }

        return $scales;
    }

    /**
     * The course and the activity of core's report renderable.
     *
     * Core keeps them protected and exports them only together with the learner's breakdown, whose export writes
     * rows; they are read from the object being rendered, never from the request.
     *
     * @param report $page Core's renderable.
     * @return array [the course id, the course module id or 0].
     */
    public static function renderable_ids(report $page): array {
        $read = static fn(string $name): int => (int) (new \ReflectionProperty($page, $name))->getValue($page);

        return [$read('courseid'), max(0, $read('moduleid'))];
    }

    /**
     * The course and the learner of core's navigation renderable, without its export, which reads every learner.
     *
     * @param user_course_navigation $nav Core's renderable.
     * @return array [the course id, the learner index.php picked or 0 when nobody can be graded].
     */
    public static function navigation_ids(user_course_navigation $nav): array {
        $read = static fn(string $name): int => (int) (new \ReflectionProperty($nav, $name))->getValue($nav);

        return [$read('courseid'), $read('userid')];
    }
}
