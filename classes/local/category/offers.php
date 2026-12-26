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
 * Theme Dimensions - Which areas of the showcase hold something for the viewer.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\category;

use local_unlistedcourses\access;
use local_unlistedcourses\discoverability;

/**
 * The areas worth offering a logged-in viewer: those holding a course of theirs or one they could join.
 *
 * With the setting {@see SETTING} on, the showcase names an area (the root's directory, a page's
 * posters, its tree and a panel's strip) only when somewhere below it the viewer is enrolled (an
 * active row, one that starts later, an application awaiting a decision or on the waiting list),
 * keeps a favourite, or could join a course: an enrolment method on offer, including one whose
 * window opens later, or guest access with or without a key. A viewer who manages a category
 * ({@see MANAGE}) is offered it and everything under it; one who manages at the system context
 * is offered everything, as without the setting. A visitor is never judged here: the anonymous
 * shell already names only the areas holding a public course.
 *
 * It only prunes what is offered. It withholds nothing: the courses of a pruned area stay in the
 * population (a search and a flat listing still find them) and its address still opens, because
 * nothing in it is secret - local_unlistedcourses is what decides that. So it errs towards showing,
 * as {@see classifier} does: a capped method counts as on offer however full it is, and a cohort
 * restriction is judged and nothing else of the viewer is. Two offers are judged per viewer instead.
 * enrol_coursecompleted offers its area to a viewer actively enrolled in the course it names, as the
 * classifier promises it to them. A course local_unlistedcourses holds unlisted offers its area only
 * when that plugin would name the course to this viewer ({@see access::filter_courses()}, asked per
 * request for the unlisted courses of the areas nothing else offers, up to
 * {@see population::PROBE_CAP}): its rule (a way in now, guest
 * access included) is narrower than an offer here (a later window, a full course), and an area shown
 * for a course nobody may name to the viewer would tell them it exists. A hidden course is no offer:
 * its own people are enrolled, and staff who may see hidden courses in a category usually manage it.
 *
 * What a method offers is the same for everybody but its cohort, so it is read once for the whole
 * site and kept in the MUC application cache {@see CACHE}: per category, whether a method is on offer
 * to anybody, whether guest access is, and which cohorts a restricted one admits. That is
 * configuration, never an answer about a viewer, and the cohort MEMBERSHIP it is matched against is
 * read per request, because tool_dynamic_cohorts writes members without events (the reason
 * local_unlistedcourses caches nothing across requests). The index carries the revision token it was
 * built under, as {@see \theme_dimensions\local\calendar\publiccache} keeps its halves, and serves only
 * while that token is the current one: the observers of db/events.php mint a new one after a method or a
 * course changes, a token older than {@see ROTATION} is replaced for the writes no event announces, and
 * an index stops serving once a method it counted has closed. The site's list of enabled methods and the paying methods' default
 * costs are part of the index's signature, because a configuration change fires no event.
 *
 * Every store is shared (database, MUC application cache): a cold node reads the same index, and
 * no task or node-local file is involved. One request at a time builds it, under a core lock: the
 * others wait up to {@see LOCK_WAIT} seconds and read what it stored, and one that waits longer
 * builds its own and stores nothing.
 *
 * Per request: the cached index, the viewer's enrolments the scope already holds, and two statements
 * driven by the viewer's id (cohorts and favourites), plus one for the contexts of their own hidden
 * courses when they have any, and local_unlistedcourses' bulk probe (at most four, over at most
 * {@see population::PROBE_CAP} courses) when an area holds
 * nothing for them but unlisted courses with an offer; the areas are rolled up the stored paths in PHP.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class offers {
    /** @var string The setting that switches the rule on; only a stored '1' does. */
    public const SETTING = 'categoryrelevantareas';

    /** @var string The capability that exempts a category, and its subtree, from the rule. */
    public const MANAGE = 'moodle/category:manage';

    /** @var string What a method open to people offers. */
    public const KIND_ENROL = 'enrol';

    /** @var string What guest access offers. */
    public const KIND_GUEST = 'guest';

    /** @var string What enrol_coursecompleted offers: a place for whoever is enrolled in the course it names. */
    public const KIND_AFTER = 'after';

    /** @var int How long a revision token stands without an event, in seconds. */
    public const ROTATION = HOURSECS;

    /** @var string The type of the core lock the index is built under. */
    public const LOCK_TYPE = 'theme_dimensions_offers';

    /** @var int How long a request waits for another's build, in seconds. */
    public const LOCK_WAIT = 2;

    /** @var string The MUC definition of the index and its token. */
    private const CACHE = 'categoryoffers';

    /** @var string The key of the revision token in {@see CACHE}. */
    private const TOKEN_KEY = 'token';

    /**
     * @var string The key of the index in {@see CACHE}, stored with the token it was built under beside it.
     *
     * Not a key per token: a new index is written over the old one, so every store holds one, the file store
     * included, which never removes an entry by age.
     */
    private const INDEX_KEY = 'index';

    /**
     * Whether the rule is switched on for the site.
     *
     * @return bool
     */
    public static function enabled(): bool {
        return (string) get_config('theme_dimensions', self::SETTING) === '1';
    }

    /**
     * Whether the rule judges this scope: on, a logged-in viewer, and nobody who manages the whole site's categories.
     *
     * A visitor's scope carries viewer 0 (the anonymous shell's), so the id alone keeps every visitor out. The
     * site-wide manager would be offered every category anyway, since the capability is inherited; leaving them
     * out spares their every page the index and the two statements.
     *
     * @param scope $scope The scope being built.
     * @return bool
     */
    public static function applies(scope $scope): bool {
        if (!self::enabled() || $scope->viewerid <= 0) {
            return false;
        }
        return !has_capability(self::MANAGE, \core\context\system::instance(), $scope->viewerid);
    }

    /**
     * The categories of the scope worth offering this viewer, each with every ancestor of it.
     *
     * Only an open category's methods count (a clamped one shows the viewer nothing but their own
     * courses); the viewer's own courses and favourites count wherever they sit, because the
     * listing rescues them from a clamp. Each seed marks every category on its stored path.
     *
     * @param scope $scope The scope, its categories, clamps and the viewer's enrolments filled.
     * @return array categoryid => true, over the scope's categories and their ancestors.
     */
    public static function relevant(scope $scope): array {
        // The viewer's own courses: an enrolment that counts, or a favourite. A visible one seeds its category at once.
        $seeds = [];
        $hidden = [];
        $own = [];
        $active = [];
        foreach ($scope->enrolments as $courseid => $mine) {
            if ($mine->active) {
                $active[(int) $courseid] = true;
            }
            if ($mine->active || $mine->scheduled || $mine->pending || $mine->locked) {
                $own[(int) $courseid] = ['category' => (int) $mine->category, 'visible' => !empty($mine->visible)];
            }
        }
        foreach (self::favourites($scope->viewerid) as $courseid => $row) {
            $own[(int) $courseid] = ['category' => (int) $row->category, 'visible' => !empty($row->visible)];
        }
        foreach ($own as $courseid => $course) {
            if ($course['visible']) {
                $seeds[$course['category']] = true;
            } else {
                $hidden[$courseid] = $course['category'];
            }
        }
        // A hidden one only for somebody who may see it, as the listing decides; one statement for their contexts.
        $hidden = array_filter($hidden, static fn(int $categoryid): bool => !isset($seeds[$categoryid]));
        if ($hidden) {
            self::preload_course_contexts(array_keys($hidden));
            foreach ($hidden as $courseid => $categoryid) {
                $context = \core\context\course::instance($courseid, IGNORE_MISSING);
                if ($context && has_capability('moodle/course:viewhiddencourses', $context, $scope->viewerid)) {
                    $seeds[$categoryid] = true;
                }
            }
        }

        $index = self::index();
        $guest = isguestuser($scope->viewerid);
        $cohorts = $guest ? [] : self::cohorts($scope->viewerid);
        $unlisted = [];
        foreach ($scope->open as $categoryid) {
            if (isset($seeds[$categoryid])) {
                continue;
            }
            $offer = $index['categories'][$categoryid] ?? null;
            if ($offer && self::admits($offer, $guest, $cohorts, $active)) {
                $seeds[$categoryid] = true;
                continue;
            }
            $context = \core\context\coursecat::instance($categoryid, IGNORE_MISSING);
            if ($context && has_capability(self::MANAGE, $context, $scope->viewerid)) {
                $seeds[$categoryid] = true;
                continue;
            }
            foreach (array_keys($offer['unlisted'] ?? []) as $courseid) {
                $unlisted[(int) $courseid] = $categoryid;
            }
        }
        foreach (self::nameable($unlisted, $scope->viewerid, $guest) as $categoryid) {
            $seeds[$categoryid] = true;
        }

        $relevant = [];
        foreach (array_keys($seeds) as $categoryid) {
            $path = $scope->categories[$categoryid]->path ?? null;
            if ($path === null) {
                // A course of the viewer's outside this scope's subtree: nothing here to mark.
                continue;
            }
            foreach (explode('/', trim((string) $path, '/')) as $ancestor) {
                if ($ancestor !== '') {
                    $relevant[(int) $ancestor] = true;
                }
            }
        }
        return $relevant;
    }

    /**
     * Whether one category's offer of its listed courses admits this viewer.
     *
     * @param array $offer The category's entry of the index: enrol, guest, cohorts, after.
     * @param bool $guest Whether the viewer is the guest account, which can only use guest access.
     * @param array $cohorts The viewer's cohort ids as keys.
     * @param array $active The courses the viewer is actively enrolled in, as keys.
     * @return bool
     */
    public static function admits(array $offer, bool $guest, array $cohorts, array $active = []): bool {
        if (!empty($offer['guest'])) {
            return true;
        }
        if ($guest) {
            return false;
        }
        if (!empty($offer['enrol'])) {
            return true;
        }
        if (array_intersect_key($offer['after'] ?? [], $active)) {
            return true;
        }
        return (bool) array_intersect_key($offer['cohorts'] ?? [], $cohorts);
    }

    /**
     * The categories of the unlisted courses local_unlistedcourses would name to this viewer.
     *
     * That plugin answers for the session's user only (enrol_self reads $USER), so a scope built for
     * anybody else, and the guest account, which it never names an unlisted course to, get nothing:
     * the area is pruned rather than shown on a guess.
     *
     * The plugin answers course by course, so past {@see population::PROBE_CAP} courses, the listing's own
     * bound, only some are asked: each area's newest first, one an area before a second of any. An area
     * whose only nameable course is left out is not offered at rest; the course stays in a flat listing, and
     * a search that matches it offers its area again ({@see population::resolve()}).
     *
     * @param array $unlisted courseid => categoryid, the unlisted courses with an offer in the areas nothing else offers.
     * @param int $viewerid The scope's viewer.
     * @param bool $guest Whether the viewer is the guest account.
     * @return int[] The category ids, one per nameable course.
     */
    private static function nameable(array $unlisted, int $viewerid, bool $guest): array {
        global $USER;
        if (!$unlisted || $guest || $viewerid !== (int) $USER->id) {
            return [];
        }
        if (count($unlisted) > population::PROBE_CAP) {
            krsort($unlisted);
            $turns = [];
            $asked = [];
            foreach ($unlisted as $courseid => $categoryid) {
                $turns[$courseid] = $asked[$categoryid] = ($asked[$categoryid] ?? 0) + 1;
            }
            // Stable: courses of one turn keep the order above.
            asort($turns, SORT_NUMERIC);
            $unlisted = array_intersect_key($unlisted, array_slice($turns, 0, population::PROBE_CAP, true));
        }
        $courses = [];
        foreach ($unlisted as $courseid => $categoryid) {
            $courses[$courseid] = (object) ['id' => $courseid, 'category' => $categoryid];
        }
        return array_column(access::filter_courses($courses), 'category');
    }

    /**
     * What one enabled instance offers anybody, judged without a viewer, or null for nothing.
     *
     * {@see classifier::instance_state()}'s rule for each method with every term about a viewer left
     * out - whether they hold a row, how many places are taken, their cohorts - and with a window
     * that opens later counting as on offer, so an area announcing its next classes is shown. A
     * window that has closed, a method closed to new enrolments, a restore sentinel and a paying
     * method without a price offer nothing. enrol_coursecompleted enrols nobody now: it offers a place
     * only to a viewer enrolled in the course it names, which {@see admits()} judges.
     *
     * @param \stdClass $instance The {enrol} row: enrol, password, enrolenddate, customint1, customint4, customint5,
     *   customint6, cost.
     * @param array $defaultcosts The site-wide default cost of each paying plugin, keyed by plugin name ('fee', 'paypal').
     * @param int $now The time the window is judged against.
     * @return array|null ['kind' => KIND_ENROL, KIND_GUEST or KIND_AFTER, 'cohortid' => the cohort a viewer must belong
     *   to, 0 for none, 'after' => the course a viewer must be enrolled in, 0 for none].
     */
    public static function terms(\stdClass $instance, array $defaultcosts, int $now): ?array {
        if ($instance->enrol === 'guest') {
            // Guest access has no window: free or behind a key, the enrolment page lets the viewer in.
            return ['kind' => self::KIND_GUEST, 'cohortid' => 0, 'after' => 0];
        }
        $end = (int) $instance->enrolenddate;
        if ($end > 0 && $end < $now) {
            return null;
        }
        $open = ['kind' => self::KIND_ENROL, 'cohortid' => 0, 'after' => 0];
        switch ($instance->enrol) {
            case 'self':
            case 'apply':
                if ((int) $instance->customint6 !== 1) {
                    return null;
                }
                $cohortid = (int) $instance->customint5;
                if ($cohortid < 0) {
                    // The enrol_apply restore sentinel: a restriction this site cannot honour.
                    return null;
                }
                $open['cohortid'] = $cohortid;
                return $open;

            case 'conditional':
                return ((int) $instance->customint6 === 0) ? null : $open;

            case 'fee':
            case 'paypal':
                $cost = (float) $instance->cost;
                if ($cost <= 0) {
                    $cost = (float) ($defaultcosts[$instance->enrol] ?? 0);
                }
                return (abs($cost) < 0.01) ? null : $open;

            case 'autoenrol':
                return ((int) $instance->customint4 === 0) ? null : $open;

            case 'coursecompleted':
                $after = (int) $instance->customint1;
                return ($after > 0) ? ['kind' => self::KIND_AFTER, 'cohortid' => 0, 'after' => $after] : null;

            default:
                return null;
        }
    }

    /**
     * The site's index of what is on offer, from the shared cache or built and kept there.
     *
     * After a change every reader misses at once, so the build is one request's, under a lock; the token
     * and the index are read again once it is held, since the request before may have stored it. While
     * courses are being edited one after another the token read then may be newer still, and that reader
     * builds in its turn: each build is one statement, and nobody waits longer than {@see LOCK_WAIT}.
     * The index is stored with the token read before the build, so one built across a {@see bump()} is refused.
     *
     * @return array ['categories' => categoryid => ['enrol' => bool, 'guest' => bool, 'cohorts' => cohortid => true,
     *   'after' => courseid => true, 'unlisted' => courseid => true], 'signature' => string, 'validuntil' => int]. An
     *   unlisted course's offer is kept apart, under its id, whatever its kind.
     */
    public static function index(): array {
        $now = \core\di::get(\core\clock::class)->time();
        $signature = self::signature();
        $index = self::kept(self::token($now), $signature, $now);
        if ($index !== null) {
            return $index;
        }
        $lock = \core\lock\lock_config::get_lock_factory(self::LOCK_TYPE)->get_lock('index', self::LOCK_WAIT);
        if (!$lock) {
            return self::build($now, $signature);
        }
        try {
            $token = self::token($now);
            $index = self::kept($token, $signature, $now);
            if ($index === null) {
                $index = self::build($now, $signature);
                \cache::make('theme_dimensions', self::CACHE)->set(
                    self::INDEX_KEY,
                    ['token' => $token, 'index' => $index]
                );
            }
        } finally {
            $lock->release();
        }
        return $index;
    }

    /**
     * The stored index, or null when there is none that may still be served.
     *
     * Served through the second it is valid until: a window is still open in the second it ends ({@see terms()}).
     *
     * @param string $token The current revision token, which it must have been built under.
     * @param string $signature The configuration it must have been built under.
     * @param int $now The time now.
     * @return array|null
     */
    private static function kept(string $token, string $signature, int $now): ?array {
        $stored = \cache::make('theme_dimensions', self::CACHE)->get(self::INDEX_KEY);
        if (!is_array($stored) || ($stored['token'] ?? null) !== $token) {
            return null;
        }
        $index = $stored['index'] ?? null;
        if (is_array($index) && ($index['signature'] ?? null) === $signature && (int) ($index['validuntil'] ?? 0) >= $now) {
            return $index;
        }
        return null;
    }

    /**
     * Read the index from the database: one statement over the enabled instances of the methods the classifier reads.
     *
     * @param int $now The time the windows are judged against.
     * @param string $signature The configuration it is built under ({@see signature()}).
     * @return array The index, in {@see index()}'s shape.
     */
    public static function build(int $now, string $signature): array {
        global $CFG, $DB;

        $index = ['categories' => [], 'signature' => $signature, 'validuntil' => $now + self::ROTATION];
        $enabled = array_filter(explode(',', (string) ($CFG->enrol_plugins_enabled ?? '')));
        $plugins = array_values(array_intersect(classifier::PLUGINS, $enabled));
        if (!$plugins) {
            return $index;
        }
        $defaultcosts = self::default_costs();
        [$plsql, $params] = $DB->get_in_or_equal($plugins, SQL_PARAMS_NAMED, 'pl');
        $state = discoverability::state_sql('c', 'lus');
        // Rides the courseid foreign key of {enrol}; a hidden course is nobody's offer (its own people are enrolled).
        $rows = $DB->get_recordset_sql(
            "SELECT e.id, e.enrol, e.password, e.enrolenddate, e.customint1, e.customint4, e.customint5, e.customint6,
                    e.cost, c.id AS courseid, c.category, {$state['column']} AS discoverability
               FROM {enrol} e
               JOIN {course} c ON c.id = e.courseid
                    {$state['join']}
              WHERE e.status = :enabled AND e.enrol {$plsql} AND c.visible = 1 AND c.id <> :siteid",
            $params + ['enabled' => ENROL_INSTANCE_ENABLED, 'siteid' => SITEID]
        );
        foreach ($rows as $row) {
            $terms = self::terms($row, $defaultcosts, $now);
            if ($terms === null) {
                continue;
            }
            $categoryid = (int) $row->category;
            $entry = $index['categories'][$categoryid]
                ?? ['enrol' => false, 'guest' => false, 'cohorts' => [], 'after' => [], 'unlisted' => []];
            if ((int) $row->discoverability === discoverability::STATE_UNLISTED) {
                // Whether it offers anything to a viewer is local_unlistedcourses' to say, per request.
                $entry['unlisted'][(int) $row->courseid] = true;
            } else if ($terms['kind'] === self::KIND_AFTER) {
                $entry['after'][$terms['after']] = true;
            } else if ($terms['kind'] === self::KIND_GUEST) {
                $entry['guest'] = true;
            } else if ($terms['cohortid'] > 0) {
                $entry['cohorts'][$terms['cohortid']] = true;
            } else {
                $entry['enrol'] = true;
            }
            $index['categories'][$categoryid] = $entry;
            // The index stops serving when a method it counted closes, so a closed window is never offered for long. A
            // guest instance counts past its end date, which core reads nowhere: a past one closes nothing.
            $end = (int) $row->enrolenddate;
            if ($end >= $now && $end < $index['validuntil']) {
                $index['validuntil'] = $end;
            }
        }
        $rows->close();
        return $index;
    }

    /**
     * Mint a new revision token: every node rebuilds the index on its next read.
     *
     * @return void
     */
    public static function bump(): void {
        self::mint(\core\di::get(\core\clock::class)->time());
    }

    /**
     * Observer of the enrolment method, course and course state events: what is on offer may have changed.
     *
     * Runs after the write commits (internal false in db/events.php), so a rebuild that starts after the
     * new token reads the change.
     *
     * @param \core\event\base $event The event.
     * @return void
     */
    public static function changed(\core\event\base $event): void {
        self::bump();
    }

    /**
     * The current revision token, minted when there is none or when it is older than {@see ROTATION}.
     *
     * @param int $now The time now.
     * @return string Eight lower-case hexadecimal characters.
     */
    private static function token(int $now): string {
        $stored = \cache::make('theme_dimensions', self::CACHE)->get(self::TOKEN_KEY);
        if (is_array($stored) && isset($stored['token'], $stored['minted']) && $now - (int) $stored['minted'] < self::ROTATION) {
            return (string) $stored['token'];
        }
        return self::mint($now);
    }

    /**
     * Write a fresh token. Random rather than counted: MUC has no atomic increment.
     *
     * The index is left where it is: {@see kept()} refuses it from now on, and the next one is written over it.
     *
     * @param int $now The time it is minted at.
     * @return string The token.
     */
    private static function mint(int $now): string {
        $token = bin2hex(random_bytes(4));
        \cache::make('theme_dimensions', self::CACHE)->set(self::TOKEN_KEY, ['token' => $token, 'minted' => $now]);
        return $token;
    }

    /**
     * The configuration the index depends on and no event announces: the enabled methods and the default costs.
     *
     * @return string
     */
    private static function signature(): string {
        global $CFG;
        $costs = self::default_costs();
        return sha1(((string) ($CFG->enrol_plugins_enabled ?? '')) . '|' . $costs['fee'] . '|' . $costs['paypal']);
    }

    /**
     * The site-wide default cost of each paying plugin, as {@see classifier::classify()} reads it.
     *
     * @return array ['fee' => float, 'paypal' => float].
     */
    private static function default_costs(): array {
        return [
            'fee' => (float) get_config('enrol_fee', 'cost'),
            'paypal' => (float) get_config('enrol_paypal', 'cost'),
        ];
    }

    /**
     * The viewer's cohort ids; rides the userid foreign key of {cohort_members}.
     *
     * @param int $userid The viewer.
     * @return array cohortid => true.
     */
    private static function cohorts(int $userid): array {
        global $DB;
        return array_flip(array_map('intval', $DB->get_fieldset_select('cohort_members', 'cohortid', 'userid = :userid', [
            'userid' => $userid,
        ])));
    }

    /**
     * The viewer's favourite courses with their category and visibility; rides the userid foreign key of {favourite}.
     *
     * @param int $userid The viewer.
     * @return \stdClass[] courseid => {category, visible}.
     */
    private static function favourites(int $userid): array {
        global $DB;
        if (isguestuser($userid)) {
            return [];
        }
        return $DB->get_records_sql(
            "SELECT c.id, c.category, c.visible
               FROM {favourite} f
               JOIN {course} c ON c.id = f.itemid
              WHERE f.userid = :userid AND f.component = :component AND f.itemtype = :itemtype",
            ['userid' => $userid, 'component' => 'core_course', 'itemtype' => 'courses']
        );
    }

    /**
     * Preload the contexts of some of the viewer's own courses in one statement, driven by those ids.
     *
     * @param int[] $courseids The courses: the viewer's hidden ones, bounded by their own enrolments and favourites.
     * @return void
     */
    private static function preload_course_contexts(array $courseids): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'own');
        $ctxselect = \core\context_helper::get_preload_record_columns_sql('ctx');
        $rows = $DB->get_records_sql(
            "SELECT ctx.instanceid AS courseid, {$ctxselect}
               FROM {context} ctx
              WHERE ctx.contextlevel = :level AND ctx.instanceid {$insql}",
            $params + ['level' => CONTEXT_COURSE]
        );
        foreach ($rows as $row) {
            \core\context_helper::preload_from_record($row);
        }
    }
}
