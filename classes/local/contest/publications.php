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
 * Theme Dimensions - The notices of a selection's page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\contest;

/**
 * Which notice stands out, the one that opened the selection, and the newest of the others.
 *
 * Every value is plain: the template escapes once. An address is the activity's own.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class publications {
    /** @var string Component name, for strings. */
    private const COMPONENT = 'theme_dimensions';

    /** @var string The id of the list on the page. */
    public const SECTION_ID = 'dimensions-contest-publications';

    /** @var int How many notices are listed after the opening one. */
    private const SHOWN = 5;

    /**
     * Takes the board.
     *
     * @param board $board What the activity says.
     */
    public function __construct(
        /** @var board What the activity says. */
        private readonly board $board,
    ) {
    }

    /**
     * The notice that stands out: today's newest result, else the pinned one, else the newest that is live.
     *
     * @return array|null Null when there is none, and when it would be the opening notice, which the list begins with.
     */
    public function highlight(): ?array {
        $live = array_filter($this->board->data['notices'], fn(array $notice): bool => $notice['withdrawn'] === null);
        $notice = $this->board->result_of_today() ?? $this->board->data['pinned'] ?? (reset($live) ?: null);
        if ($notice === null || $notice['id'] === ($this->board->data['opening']['id'] ?? null)) {
            return null;
        }
        return $this->notice($notice) + [
            'hasfiles' => $notice['documents'] !== [],
            'files' => array_map($this->file(...), $notice['documents']),
        ];
    }

    /**
     * The section, or null when nothing was ever published.
     *
     * @return array|null
     */
    public function export(): ?array {
        $data = $this->board->data;
        $openingid = $data['opening']['id'] ?? null;
        $others = array_slice(array_filter(
            $data['notices'],
            fn(array $notice): bool => $notice['id'] !== $openingid
        ), 0, self::SHOWN);
        $shown = count($others) + (int) ($openingid !== null);
        if (!$shown) {
            return null;
        }
        return [
            'updated' => $data['lastchange'] === null ? null
                : get_string('contest_updated', self::COMPONENT, when::stamp($data['lastchange']['time'])),
            'opening' => $data['opening'] === null ? null : $this->opening($data['opening']),
            'hasothers' => $others !== [],
            'others' => array_map($this->notice(...), $others),
            'all' => $data['total'] > $shown
                ? ['label' => get_string('contest_seeall', self::COMPONENT, $data['total']), 'url' => $data['url']] : null,
        ];
    }

    /**
     * The opening notice: where it is read, and its annexes.
     *
     * @param array $notice The notice.
     * @return array
     */
    private function opening(array $notice): array {
        $main = null;
        $annexes = [];
        foreach ($notice['documents'] as $file) {
            if ($file['ismain'] && $main === null) {
                $main = $file;
            } else {
                $annexes[] = $this->file($file);
            }
        }
        $original = $main['url'] ?? $notice['url'];
        $updated = $notice['updatedtext']['file'] ?? null;
        return $this->notice($notice) + [
            'button' => $updated
                ? ['label' => get_string('contest_readupdated', self::COMPONENT), 'url' => $updated['url']]
                : ['label' => get_string('contest_read_notice', self::COMPONENT), 'url' => $original],
            'original' => $updated ? $original : null,
            'hasannexes' => $annexes !== [],
            'annexes' => $annexes,
        ];
    }

    /**
     * A notice. Of one that was withdrawn, what stays on the record.
     *
     * @param array $notice The notice.
     * @return array
     */
    private function notice(array $notice): array {
        $published = when::stamp($notice['published']['time']);
        $withdrawn = $notice['withdrawn'];
        $dates = $notice['reference'] === '' ? $published
            : get_string('contest_dateandreference', self::COMPONENT, ['date' => $published, 'reference' => $notice['reference']]);
        return [
            'tone' => match ($notice['kind']) {
                'notice' => 'brand',
                'amendment' => 'warning',
                'result' => 'success',
                'summons' => 'info',
                default => 'neutral',
            },
            'label' => $notice['label'],
            'iswithdrawn' => $withdrawn !== null,
            'dates' => $withdrawn === null ? $dates : get_string('contest_withdrawndates', self::COMPONENT, [
                'published' => $published, 'withdrawn' => when::stamp($withdrawn['time']),
            ]),
            'title' => $notice['title'],
            'text' => $withdrawn === null ? $notice['summary']
                : get_string('contest_withdrawnreason', self::COMPONENT, $withdrawn['reason']),
            'url' => $notice['url'],
            'read' => match ($notice['kind']) {
                'notice' => get_string('contest_read_notice', self::COMPONENT),
                'amendment' => get_string('contest_read_amendment', self::COMPONENT),
                'announcement' => get_string('contest_read_announcement', self::COMPONENT),
                'result' => get_string('contest_read_result', self::COMPONENT),
                'summons' => get_string('contest_read_summons', self::COMPONENT),
                default => get_string('contest_readnotice', self::COMPONENT),
            },
        ];
    }

    /**
     * A file, by its name without the extension, which is said beside it with the size.
     *
     * @param array $file The file.
     * @return array
     */
    private function file(array $file): array {
        $name = pathinfo($file['name'], PATHINFO_FILENAME);
        $type = \core_text::strtoupper(pathinfo($file['name'], PATHINFO_EXTENSION));
        return [
            'name' => $name === '' ? $file['name'] : $name,
            'meta' => $type === '' ? $file['size']
                : get_string('contest_filemeta', self::COMPONENT, ['type' => $type, 'size' => $file['size']]),
            'url' => $file['url'],
        ];
    }
}
