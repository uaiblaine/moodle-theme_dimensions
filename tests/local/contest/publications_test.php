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

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/board_fixture.php');

/**
 * Which notice stands out, what is said of the opening one, and which others are listed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(publications::class)]
#[CoversClass(board::class)]
#[CoversClass(when::class)]
final class publications_test extends \advanced_testcase {
    use board_fixture;

    /**
     * The title of the notice that stands out.
     *
     * @param array $more The board's keys.
     * @return string|null
     */
    private function stands_out(array $more): ?string {
        return (new publications($this->board([], $more)))->highlight()['title'] ?? null;
    }

    /**
     * The section of the notices.
     *
     * @param array $more The board's keys.
     * @return array|null
     */
    private function listed(array $more): ?array {
        return (new publications($this->board([], $more)))->export();
    }

    /**
     * Today's newest result, else the pinned one, else the newest that is live; never the opening notice.
     */
    public function test_which_notice_stands_out(): void {
        $opening = self::notice(1, 'notice', '2026-11-03 08:00');
        $pinned = self::notice(2, 'amendment', '2026-11-10 08:00');
        $newest = self::notice(4, 'announcement', '2026-11-22 08:00');
        $withdrawn = self::notice(5, 'summons', '2026-11-22 09:00', [
            'withdrawn' => self::told('2026-11-22 10:00') + ['reason' => 'Wrong'],
        ]);
        $today = self::notice(6, 'result', '2026-11-23 08:00');
        $later = self::notice(7, 'result', '2026-11-23 09:00');
        $data = ['opening' => $opening, 'pinned' => $pinned];

        $this->assertSame('Title 7', $this->stands_out($data + ['notices' => [$later, $today, $newest, $opening]]));
        $this->assertSame('Title 2', $this->stands_out($data + ['notices' => [$newest, $pinned, $opening]]));
        $this->assertSame('Title 4', $this->stands_out(['opening' => $opening, 'notices' => [$withdrawn, $newest, $opening]]));
        $this->assertNull($this->stands_out(['opening' => $opening, 'notices' => [$withdrawn, $opening]]));
        $this->assertNull(
            $this->stands_out(['opening' => $opening, 'pinned' => $opening, 'notices' => [$newest, $opening]]),
            'The pinned one is chosen, and it is the first of the list.'
        );
        $this->assertNull($this->stands_out([]));
        // While registration is open a result of today stands out without leading the page.
        $stages = [self::stage('Registration', 'open', '2026-11-01', '2026-12-01', ['enrolid' => 7])];
        $board = $this->board($stages, $data + ['notices' => [$today]]);
        $this->assertNull($board->leading_result());
        $this->assertSame('Title 6', (new publications($board))->highlight()['title']);
    }

    /**
     * The notice that stands out has its files, and the words of its kind for its page.
     */
    public function test_what_is_said_of_the_one_that_stands_out(): void {
        $words = [];
        foreach (['notice', 'amendment', 'announcement', 'result', 'summons', 'a new kind'] as $kind) {
            $files = ['documents' => [self::file('List & more.pdf', true), self::file('README')]];
            $highlight = (new publications($this->board([], ['pinned' => self::notice(9, $kind, '2026-11-20 14:00', $files)])))
                ->highlight();
            $words[$kind] = [$highlight['tone'], $highlight['read']];
        }
        $this->assertSame([
            'notice' => ['brand', 'Read the notice'],
            'amendment' => ['warning', 'Read the amendment'],
            'announcement' => ['neutral', 'Read the announcement'],
            'result' => ['success', 'Read about the result'],
            'summons' => ['info', 'Read the summons'],
            'a new kind' => ['neutral', 'Read the notice'],
        ], $words);
        $this->assertSame('20 November 2026, 14:00', $highlight['dates']);
        $this->assertSame([
            ['name' => 'List & more', 'meta' => 'PDF, 1 KB', 'url' => 'https://example.com/file/List & more.pdf'],
            ['name' => 'README', 'meta' => '1 KB', 'url' => 'https://example.com/file/README'],
        ], $highlight['files']);
    }

    /**
     * Where the opening notice is read: the updated text, its main file or its page.
     */
    public function test_the_opening_notice(): void {
        $documents = [self::file('Notice.pdf', true), self::file('Annex I.pdf'), self::file('Annex II.pdf')];
        $said = fn(array $more): array => $this->listed([
            'opening' => self::notice(1, 'notice', '2026-11-03 08:00', $more), 'total' => 1,
        ])['opening'];

        $plain = $said(['documents' => $documents, 'reference' => 'Journal no. 4.512']);
        $this->assertSame('03 November 2026, 08:00 · Journal no. 4.512', $plain['dates']);
        $this->assertSame(['label' => 'Read the notice', 'url' => 'https://example.com/file/Notice.pdf'], $plain['button']);
        $this->assertNull($plain['original']);
        $this->assertSame(['Annex I', 'Annex II'], array_column($plain['annexes'], 'name'));

        $updated = ['updatedtext' => ['file' => self::file('Updated.pdf', true), 'amendment' => []]];
        $amended = $said($updated + ['documents' => $documents]);
        $this->assertSame(
            ['label' => 'Read the updated notice', 'url' => 'https://example.com/file/Updated.pdf'],
            $amended['button']
        );
        $this->assertSame('https://example.com/file/Notice.pdf', $amended['original']);
        $this->assertSame('https://example.com/notice/1', $said($updated)['original'], 'Its page, with no file of its own.');

        $bare = $said([]);
        $this->assertSame('https://example.com/notice/1', $bare['button']['url']);
        $this->assertFalse($bare['hasannexes']);
    }

    /**
     * The newest five others, and the way to all of them only when there are more than are shown.
     */
    public function test_the_others(): void {
        $opening = self::notice(1, 'notice', '2026-11-03 08:00');
        $notices = array_map(fn(int $id): array => self::notice($id, 'announcement', '2026-11-20 08:00'), range(9, 2));
        $ids = fn(array $said): array => array_column($said['others'], 'title');
        $five = ['Title 9', 'Title 8', 'Title 7', 'Title 6', 'Title 5'];

        // The opening one among the newest takes the place of none.
        $said = $this->listed([
            'opening' => $opening, 'total' => 9, 'notices' => [$notices[0], $opening, ...array_slice($notices, 1)],
        ]);
        $this->assertSame($five, $ids($said));
        $this->assertSame(['label' => 'See all 9 notices', 'url' => 'https://example.com/list'], $said['all']);

        $six = ['opening' => $opening, 'notices' => [...array_slice($notices, 0, 5), $opening]];
        $this->assertNull($this->listed($six + ['total' => 6])['all'], 'All six are shown.');
        $this->assertNotNull($this->listed($six + ['total' => 7])['all']);
        // An opening notice older than the ones read is still the first.
        $said = $this->listed(['opening' => $opening, 'total' => 40, 'notices' => $notices]);
        $this->assertSame('Title 1', $said['opening']['title']);
        $this->assertSame($five, $ids($said));
    }

    /**
     * A notice that was withdrawn keeps its dates and the reason, and it alone is still a section.
     */
    public function test_a_withdrawn_notice(): void {
        $withdrawn = self::notice(3, 'announcement', '2026-11-18 09:00', [
            'summary' => '', 'withdrawn' => self::told('2026-11-19 11:30') + ['reason' => 'The address was wrong.'],
        ]);
        $said = $this->listed(['notices' => [$withdrawn], 'total' => 1, 'lastchange' => self::told('2026-11-19 11:30')]);
        $this->assertNull($said['opening']);
        $this->assertSame('Updated on 19 November 2026, 11:30', $said['updated']);
        $other = $said['others'][0];
        $this->assertTrue($other['iswithdrawn']);
        $this->assertSame('Published on 18 November 2026, 09:00. Withdrawn on 19 November 2026, 11:30', $other['dates']);
        $this->assertSame('Reason: The address was wrong.', $other['text']);
        $this->assertNull($this->listed([]), 'Nothing was ever published.');
    }
}
