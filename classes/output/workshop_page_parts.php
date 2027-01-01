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
 * Theme Dimensions - What the two pages of a Workshop activity draw alike
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use theme_dimensions\local\plaintext;

/**
 * What the two pages of a Workshop activity draw alike: the phases, the published works, and how a date or a name is written.
 *
 * The page that uses it holds the activity in `$workshop` and its context in `$context`.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait workshop_page_parts {
    /**
     * The five phases, each with its state and its dates.
     *
     * @param string $ahead What the last phase says until it comes.
     * @param string $closed What it says once it is in force.
     * @return array
     */
    private function trail(string $ahead, string $closed): array {
        $names = [
            \workshop::PHASE_SETUP => get_string('workshopphasesetup', 'theme_dimensions'),
            \workshop::PHASE_SUBMISSION => get_string('workshopphasesubmission', 'theme_dimensions'),
            \workshop::PHASE_ASSESSMENT => get_string('workshopphaseassessment', 'theme_dimensions'),
            \workshop::PHASE_EVALUATION => get_string('workshopphaseevaluation', 'theme_dimensions'),
            \workshop::PHASE_CLOSED => get_string('workshopphaseclosed', 'theme_dimensions'),
        ];
        $workshop = $this->workshop;
        $phases = [];
        foreach ($names as $code => $name) {
            $done = $code < $workshop->phase;
            $current = $code == $workshop->phase;
            $detail = match ($code) {
                \workshop::PHASE_SUBMISSION => $this->dates($workshop->submissionstart, $workshop->submissionend, $current),
                \workshop::PHASE_ASSESSMENT => $this->dates($workshop->assessmentstart, $workshop->assessmentend, $current),
                \workshop::PHASE_EVALUATION => $done || $current
                    ? ''
                    : $this->after($workshop->assessmentend),
                default => '',
            };
            if ($detail === '') {
                $detail = match (true) {
                    $done => get_string('workshopphasedone', 'theme_dimensions'),
                    $code === \workshop::PHASE_CLOSED => $current ? $closed : $ahead,
                    $current => get_string('workshopphasecurrent', 'theme_dimensions'),
                    default => '',
                };
            }
            $phases[] = [
                'number' => count($phases) + 1,
                'name' => $name,
                'detail' => $detail,
                'done' => $done,
                'current' => $current,
            ];
        }
        $position = array_search(true, array_column($phases, 'current'), true);
        return [
            'phases' => $phases,
            'name' => $phases[$position]['name'],
            'detail' => $phases[$position]['detail'],
            'position' => get_string(
                'workshopphaseof',
                'theme_dimensions',
                ['number' => $phases[$position]['number'], 'total' => count($phases)]
            ),
        ];
    }

    /**
     * The dates of a phase in a few words.
     *
     * @param int|string $start When it starts, 0 for no date.
     * @param int|string $end When it ends, 0 for no date.
     * @param bool $current Whether it is the phase in force, whose end matters to the minute.
     * @return string Empty without a date.
     */
    private function dates(int|string $start, int|string $end, bool $current): string {
        $day = static fn(int|string $time): string => userdate($time, get_string('strftimedateshort', 'langconfig'));
        $moment = static fn(int|string $time): string => $day($time) . ', '
            . userdate($time, get_string('strftimetime', 'langconfig'));
        return match (true) {
            $current && $start > time() => get_string('workshopphasefrom', 'theme_dimensions', $moment($start)),
            $current && $end > 0 => get_string('workshopphaseuntil', 'theme_dimensions', $moment($end)),
            $start > 0 && $end > 0 => get_string(
                'workshopphaserange',
                'theme_dimensions',
                ['start' => $day($start), 'end' => $day($end)]
            ),
            $start > 0 => get_string('workshopphasefrom', 'theme_dimensions', $day($start)),
            $end > 0 => get_string('workshopphaseuntil', 'theme_dimensions', $day($end)),
            default => '',
        };
    }

    /**
     * When a phase without dates begins: after the last day of the one before it.
     *
     * @param int|string $end When the phase before it ends, 0 for no date.
     * @return string Empty without a date.
     */
    private function after(int|string $end): string {
        return $end > 0
            ? get_string('workshopphaseafter', 'theme_dimensions', userdate($end, get_string('strftimedateshort', 'langconfig')))
            : '';
    }

    /**
     * The works the teacher published for everybody.
     *
     * @param \renderer_base $output The renderer.
     * @return array|null
     */
    private function published(\renderer_base $output): ?array {
        if (!has_capability('mod/workshop:viewpublishedsubmissions', $this->context)) {
            return null;
        }
        $shownames = has_capability('mod/workshop:viewauthorpublished', $this->context);
        $rows = [];
        foreach ($this->workshop->get_published_submissions() as $submission) {
            $author = $shownames ? $this->person($output, $submission, 'author') : null;
            $rows[] = [
                'title' => $this->plain($submission->title),
                'url' => $this->workshop->submission_url($submission->id)->out(false),
                'picture' => $author['picture'] ?? '',
                'meta' => $author['name'] ?? '',
            ];
        }
        return $rows ? ['title' => get_string('publishedsubmissions', 'workshop'), 'rows' => $rows] : null;
    }

    /**
     * A person's name and picture from the prefixed fields of a core record.
     *
     * @param \renderer_base $output The renderer.
     * @param \stdClass $record The record.
     * @param string $prefix The prefix of the person's fields.
     * @return array The plain `name` and the HTML `picture`.
     */
    private function person(\renderer_base $output, \stdClass $record, string $prefix): array {
        $fields = \core_user\fields::get_picture_fields();
        $user = username_load_fields_from_object(new \stdClass(), $record, $prefix, $fields);
        $user->id = $record->{$prefix . 'id'};
        return [
            'name' => fullname($user),
            'picture' => $output->user_picture($user, ['courseid' => $this->workshop->course->id, 'size' => 35, 'link' => false]),
        ];
    }

    /**
     * A deadline that has not passed, as a sentence.
     *
     * @param int|string $time The deadline, 0 for none.
     * @return string Empty without a deadline ahead.
     */
    private function deadline(int|string $time): string {
        return $time > time()
            ? get_string('workshopdeadline', 'theme_dimensions', [
                'date' => userdate($time, get_string('strftimedaydatetime', 'langconfig')),
                'distance' => \workshop::timestamp_formats($time)->distanceday,
            ])
            : '';
    }

    /**
     * A moment in full.
     *
     * @param int|string $time The timestamp.
     * @return string
     */
    private function moment(int|string $time): string {
        return userdate($time, get_string('strftimedatetime', 'langconfig'));
    }

    /**
     * A text of the activity's settings, formatted, with its files.
     *
     * @param string $area The file area, which is the field's name.
     * @param string|null $text The stored text.
     * @param int|string $format Its format.
     * @return string HTML, empty for an empty text.
     */
    private function written(string $area, ?string $text, int|string $format): string {
        if (trim((string) $text) === '') {
            return '';
        }
        $text = file_rewrite_pluginfile_urls(
            $text,
            'pluginfile.php',
            $this->context->id,
            'mod_workshop',
            $area,
            null,
            \workshop::instruction_editors_options($this->context)
        );
        return format_text($text, $format, ['overflowdiv' => true, 'context' => $this->context]);
    }

    /**
     * A title somebody wrote, plain: the template escapes it.
     *
     * @param string $title The title as stored.
     * @return string
     */
    private function plain(string $title): string {
        return plaintext::format($title, $this->context);
    }
}
