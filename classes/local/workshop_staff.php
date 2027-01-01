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

namespace theme_dimensions\local;

/**
 * What a teacher of a Workshop activity has in front of them: who sent a work, who has it to assess, and who is behind.
 *
 * Everything is counted inside the group the reader is looking at, which core resolves and which is empty for who may see
 * no group. Core's own board counts the whole activity, whatever the group.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_staff {
    /** @var string Nothing gives out the works by itself. */
    public const BY_HAND = '';

    /** @var string Live allocation gives out the works as they come, once the assessment is open. */
    public const LIVE = 'live';

    /** @var string The scheduled allocation gives them out when the submissions end. */
    public const SCHEDULED = 'scheduled';

    /** @var \workshop The activity, without the filter by initials of core's report. */
    public readonly \workshop $workshop;

    /** @var int The group the reader looks at, 0 for everybody. */
    public readonly int $groupid;

    /** @var bool Whether the groups are separate and the reader is in none they may see: nobody is listed or counted. */
    public readonly bool $outside;

    /** @var array|null The people who may send a work, by id. */
    private ?array $authors = null;

    /** @var array|null The works, by id. */
    private ?array $works = null;

    /** @var array|null What each assessor has, by user id. */
    private ?array $assessors = null;

    /**
     * Read the scope of the reader.
     *
     * The activity is loaded again because core keeps the initials chosen in its report on the object, and every list of
     * participants the object gives is cut by them.
     *
     * @param \workshop $workshop The activity.
     */
    public function __construct(\workshop $workshop) {
        global $DB;
        $this->workshop = new \workshop(
            $DB->get_record('workshop', ['id' => $workshop->id], '*', MUST_EXIST),
            $workshop->cm,
            $workshop->course
        );
        $this->groupid = (int) groups_get_activity_group($workshop->cm, true);
        $this->outside = groups_get_activity_groupmode($workshop->cm) == SEPARATEGROUPS
            && !has_capability('moodle/site:accessallgroups', $workshop->context)
            && !array_key_exists($this->groupid, groups_get_activity_allowed_groups($workshop->cm));
    }

    /**
     * Whether the activity separates people in groups, so that a change of phase reaches more people than the page shows.
     *
     * @return bool
     */
    public function has_groups(): bool {
        return groups_get_activity_groupmode($this->workshop->cm) != NOGROUPS;
    }

    /**
     * The people who may send a work, ordered by name.
     *
     * @return array User records by id.
     */
    public function authors(): array {
        return $this->authors ??= $this->outside ? [] : $this->workshop->get_potential_authors(false, $this->groupid);
    }

    /**
     * The works of those people, oldest first, each with how many assessments it was given and how many are made.
     *
     * @return array Records by id: id, title, authorid, timecreated, timemodified, graded (calculated or set by
     *               hand), calculated, allocated, assessed.
     */
    public function works(): array {
        global $DB;
        if ($this->works === null) {
            $authors = $this->authors();
            $records = $authors ? $DB->get_records_sql(
                "SELECT s.id, s.title, s.authorid, s.timecreated, s.timemodified,
                        CASE WHEN s.grade IS NULL AND s.gradeover IS NULL THEN 0 ELSE 1 END AS graded,
                        CASE WHEN s.grade IS NULL THEN 0 ELSE 1 END AS calculated,
                        COUNT(a.id) AS allocated, COUNT(a.grade) AS assessed
                   FROM {workshop_submissions} s
              LEFT JOIN {workshop_assessments} a ON a.submissionid = s.id
                  WHERE s.workshopid = :workshopid AND s.example = 0
               GROUP BY s.id, s.title, s.authorid, s.timecreated, s.timemodified, s.grade, s.gradeover
               ORDER BY s.timecreated, s.id",
                ['workshopid' => $this->workshop->id]
            ) : [];
            $this->works = array_filter(
                $records,
                static fn(\stdClass $work): bool => array_key_exists($work->authorid, $authors)
            );
        }
        return $this->works;
    }

    /**
     * The works nobody was given to assess.
     *
     * @return array
     */
    public function unallocated(): array {
        return array_filter($this->works(), static fn(\stdClass $work): bool => $work->allocated == 0);
    }

    /**
     * The works with one assessment made or none.
     *
     * @return array
     */
    public function thin(): array {
        return array_filter($this->works(), static fn(\stdClass $work): bool => $work->assessed < 2);
    }

    /**
     * The people who have works to assess, those with the most left first.
     *
     * @return array By user id: the user record with `total` and `left`.
     */
    public function assessors(): array {
        global $DB;
        if ($this->assessors === null) {
            $people = $this->outside ? [] : $this->workshop->get_potential_reviewers(false, $this->groupid);
            $counts = $people ? $DB->get_records_sql(
                "SELECT a.reviewerid, COUNT(a.id) AS total, COUNT(a.id) - COUNT(a.grade) AS pending
                   FROM {workshop_assessments} a
                   JOIN {workshop_submissions} s ON s.id = a.submissionid
                  WHERE s.workshopid = :workshopid AND s.example = 0
               GROUP BY a.reviewerid",
                ['workshopid' => $this->workshop->id]
            ) : [];
            $this->assessors = [];
            foreach (array_intersect_key($people, $counts) as $id => $person) {
                $person = clone $person;
                $person->total = (int) $counts[$id]->total;
                $person->left = (int) $counts[$id]->pending;
                $this->assessors[$id] = $person;
            }
            // The order by name of the query holds among equals.
            uasort($this->assessors, static fn(\stdClass $a, \stdClass $b): int => $b->left <=> $a->left);
        }
        return $this->assessors;
    }

    /**
     * The people with an assessment left to make.
     *
     * @return array
     */
    public function behind(): array {
        return array_filter($this->assessors(), static fn(\stdClass $person): bool => $person->left > 0);
    }

    /**
     * What gives out the works by itself, if anything does.
     *
     * @return string One of the constants of this class.
     */
    public function allocator(): string {
        global $DB;
        $workshop = $this->workshop;
        if (class_exists(\workshopallocation_live\local\configuration::class) && $workshop->latesubmissions) {
            if (\workshopallocation_live\local\configuration::form_data($workshop->id)->enabled) {
                return self::LIVE;
            }
        }
        // Core's scheduled allocation runs once, in the first cron after the submissions end.
        return $workshop->phase == \workshop::PHASE_SUBMISSION && $workshop->submissionend > 0 && $DB->record_exists_select(
            'workshopallocation_scheduled',
            'workshopid = :workshopid AND enabled = 1 AND resultstatus IS NULL',
            ['workshopid' => $workshop->id]
        ) ? self::SCHEDULED : self::BY_HAND;
    }
}
