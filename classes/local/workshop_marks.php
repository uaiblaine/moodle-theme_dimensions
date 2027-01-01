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
 * Theme Dimensions - What the assessments of a work marked, criterion by criterion
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

/**
 * Puts the marks of several assessments of one work together, criterion by criterion.
 *
 * Core prints one whole form per assessment. The marks are read from the tables of core's four grading strategies; for
 * any other strategy there is nothing here and the page leads to core's forms.
 *
 * The caller decides which assessments the reader may see. No mark says whose it is.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class workshop_marks {
    /** @var array The grading strategies whose answers this class reads. */
    public const STRATEGIES = ['accumulative', 'comments', 'numerrors', 'rubric'];

    /**
     * The criteria of an activity with what the given assessments marked in each.
     *
     * @param \workshop $workshop The activity.
     * @param array $assessmentids The assessments, already known to be the reader's to see.
     * @return array One entry per criterion, in the form's order: `name` (HTML), `marks` (each with `count` and `text`,
     *         HTML, the best mark first) and `comments` (plain texts). Empty for a strategy that is not core's.
     */
    public static function by_criterion(\workshop $workshop, array $assessmentids): array {
        $criteria = [];
        foreach (self::answers($workshop, $assessmentids) as [$criterion, $answers]) {
            $criteria[] = [
                'name' => self::name($workshop, $criterion),
                'marks' => self::count(self::labels($workshop, $criterion), $answers),
                'comments' => array_values(array_filter(
                    array_map(static fn(\stdClass $answer): string => trim((string) $answer->peercomment), $answers),
                    static fn(string $comment): bool => $comment !== ''
                )),
            ];
        }
        return $criteria;
    }

    /**
     * The criteria of an activity with what each of the given assessments marked, side by side.
     *
     * @param \workshop $workshop The activity.
     * @param array $assessmentids The assessments, already known to be the reader's to see.
     * @return array One entry per criterion, in the form's order: `name` (HTML) and `cells`, one per assessment in the order
     *         given, each with the `points` of a rubric's level (plain), the `mark` (HTML) and the `comment` (plain), empty
     *         where it has none. Empty for a strategy that is not core's.
     */
    public static function side_by_side(\workshop $workshop, array $assessmentids): array {
        global $DB;
        $criteria = [];
        foreach (self::answers($workshop, $assessmentids) as [$criterion, $answers]) {
            $label = self::labels($workshop, $criterion);
            // The other strategies say the points, or the choice, in the mark itself.
            $best = $workshop->strategy === 'rubric'
                ? $DB->get_field('workshopform_rubric_levels', 'MAX(grade)', ['dimensionid' => $criterion->id])
                : null;
            $byassessment = array_column($answers, null, 'assessmentid');
            $cells = [];
            foreach ($assessmentids as $id) {
                $answer = $byassessment[$id] ?? null;
                $marked = $answer && $answer->grade !== null;
                $cells[] = [
                    'points' => $marked && $best !== null ? get_string('workshopgrade', 'theme_dimensions', [
                        'received' => format_float($answer->grade, 2, true, true),
                        'max' => format_float($best, 2, true, true),
                    ]) : '',
                    'mark' => $marked ? (string) $label((float) $answer->grade) : '',
                    'comment' => trim((string) ($answer->peercomment ?? '')),
                ];
            }
            $criteria[] = ['name' => self::name($workshop, $criterion), 'cells' => $cells];
        }
        return $criteria;
    }

    /**
     * Each criterion with the answers the given assessments gave to it.
     *
     * @param \workshop $workshop The activity.
     * @param array $assessmentids The assessments.
     * @return array Pairs of the criterion's record and its answers, in the form's order.
     */
    private static function answers(\workshop $workshop, array $assessmentids): array {
        global $DB;
        if (!$assessmentids || !in_array($workshop->strategy, self::STRATEGIES, true)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($assessmentids, SQL_PARAMS_NAMED);
        $given = [];
        $answers = $DB->get_records_select(
            'workshop_grades',
            "strategy = :strategy AND assessmentid $insql",
            ['strategy' => $workshop->strategy] + $params,
            'id',
            'id, assessmentid, dimensionid, grade, peercomment'
        );
        foreach ($answers as $answer) {
            $given[$answer->dimensionid][] = $answer;
        }

        $criteria = [];
        foreach ($DB->get_records('workshopform_' . $workshop->strategy, ['workshopid' => $workshop->id], 'sort, id') as $row) {
            $criteria[] = [$row, $given[$row->id] ?? []];
        }
        return $criteria;
    }

    /**
     * The text of a criterion, with its files.
     *
     * @param \workshop $workshop The activity.
     * @param \stdClass $criterion The criterion's record in its strategy's table.
     * @return string HTML
     */
    private static function name(\workshop $workshop, \stdClass $criterion): string {
        $text = file_rewrite_pluginfile_urls(
            (string) $criterion->description,
            'pluginfile.php',
            $workshop->context->id,
            'workshopform_' . $workshop->strategy,
            'description',
            $criterion->id
        );
        return format_text($text, $criterion->descriptionformat, ['context' => $workshop->context]);
    }

    /**
     * How many answers gave each mark, the best mark first.
     *
     * @param \Closure $label Turns a stored grade into its HTML, or null when it is no mark.
     * @param array $answers The answers to one criterion.
     * @return array
     */
    private static function count(\Closure $label, array $answers): array {
        $grades = [];
        foreach ($answers as $answer) {
            if ($answer->grade !== null) {
                $key = format_float($answer->grade, 5, false);
                $grades[$key] = ($grades[$key] ?? 0) + 1;
            }
        }
        krsort($grades, SORT_NUMERIC);
        $marks = [];
        foreach ($grades as $grade => $count) {
            $text = $label((float) $grade);
            if ($text !== null) {
                $marks[] = ['count' => $count, 'text' => $text];
            }
        }
        return $marks;
    }

    /**
     * What a stored grade means in one criterion.
     *
     * @param \workshop $workshop The activity.
     * @param \stdClass $criterion The criterion's record in its strategy's table.
     * @return \Closure Takes the grade and returns HTML, or null when the criterion gives no mark.
     */
    private static function labels(\workshop $workshop, \stdClass $criterion): \Closure {
        global $DB;
        switch ($workshop->strategy) {
            case 'rubric':
                $levels = $DB->get_records('workshopform_rubric_levels', ['dimensionid' => $criterion->id], 'grade, id');
                return static function (float $grade) use ($levels, $workshop): ?string {
                    foreach ($levels as $level) {
                        if (grade_floats_equal($level->grade, $grade)) {
                            return format_text(
                                (string) $level->definition,
                                $level->definitionformat,
                                ['context' => $workshop->context]
                            );
                        }
                    }
                    return null;
                };

            case 'accumulative':
                if ($criterion->grade < 0) {
                    $scale = $DB->get_field('scale', 'scale', ['id' => -$criterion->grade]);
                    $items = $scale === false ? [] : array_map('trim', explode(',', $scale));
                    return static function (float $grade) use ($items, $workshop): ?string {
                        $item = $items[(int) $grade - 1] ?? null;
                        return $item === null ? null : format_string($item, true, ['context' => $workshop->context]);
                    };
                }
                return static fn(float $grade): ?string => $criterion->grade == 0 ? null : s(get_string(
                    'workshopgrade',
                    'theme_dimensions',
                    ['received' => format_float($grade, 2, true, true), 'max' => $criterion->grade]
                ));

            case 'numerrors':
                // A criterion saved with no word of its own has core's default one, as its table says (install.xml).
                $word = static fn(?string $own, string $default): string => trim((string) $own) === '' ? $default : $own;
                $words = [
                    $word($criterion->grade0, get_string('grade0default', 'workshopform_numerrors')),
                    $word($criterion->grade1, get_string('grade1default', 'workshopform_numerrors')),
                ];
                return static fn(float $grade): string => format_string(
                    $words[(int) ($grade > 0)],
                    true,
                    ['context' => $workshop->context]
                );

            default:
                return static fn(float $grade): ?string => null;
        }
    }
}
