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
 * Theme Dimensions - The calendar's event types: the vocabulary, the classification, the filter and its SQL
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * An item's event type is its module's, the same on the server and the client, and the filter keeps exactly its types.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(kinds::class)]
#[CoversClass(filters::class)]
final class kinds_test extends \advanced_testcase {
    /**
     * A range item of a module, with the keys the filter reads.
     *
     * @param string $modulename The module, '' for none.
     * @return array
     */
    private static function item(string $modulename): array {
        return [
            'courseid' => 0,
            'modulename' => $modulename,
            'action' => null,
        ];
    }

    /**
     * Each module named reads as its type; every other item, a module's or none, is "other".
     *
     * @return void
     */
    public function test_the_module_decides_the_type(): void {
        $this->assertSame(kinds::VIDEOCONFERENCE, kinds::of(self::item('bigbluebuttonbn')));
        $this->assertSame(kinds::VIDEOCONFERENCE, kinds::of(self::item('googlemeet')));
        $this->assertSame(kinds::VIDEOCONFERENCE, kinds::of(self::item('zoom')));
        $this->assertSame(kinds::VIDEOCONFERENCE, kinds::of(self::item('jitsi')));
        $this->assertSame(kinds::ASSESSMENT, kinds::of(self::item('quiz')));
        $this->assertSame(kinds::ASSESSMENT, kinds::of(self::item('assign')));
        $this->assertSame(kinds::PRESENCE, kinds::of(self::item('attendance')));
        $this->assertSame(kinds::OTHER, kinds::of(self::item('forum')));
        $this->assertSame(kinds::OTHER, kinds::of(self::item('')));
    }

    /**
     * Each type is named by its own string, in the no-JavaScript form as in the client; a value outside the vocabulary
     * is named as "other", the type it would be read as.
     *
     * @return void
     */
    public function test_each_type_has_its_name(): void {
        $this->assertSame(
            ['Videoconference', 'Assessment', 'Attendance', 'Other with a time'],
            array_map([kinds::class, 'label'], kinds::ALL)
        );
        $this->assertSame('Other with a time', kinds::label('holidays'));
    }

    /**
     * The types asked for are validated: none is every type; a name outside the vocabulary is the range's one refusal.
     *
     * @return void
     */
    public function test_parse_refuses_a_name_outside_the_vocabulary(): void {
        $this->assertSame(kinds::ALL, kinds::parse([]));
        $this->assertSame([kinds::ASSESSMENT, kinds::OTHER], kinds::parse(['other', 'assessment', 'other']));
        $this->expectException(refusal::class);
        kinds::parse(['assessment', 'holidays']);
    }

    /**
     * The filter keeps the items of the types on and drops the rest; every type on, or none named, drops nothing.
     *
     * @return void
     */
    public function test_the_filter_keeps_exactly_its_types(): void {
        $quiz = self::item('quiz');
        $forum = self::item('forum');
        $narrowed = new filters([], [], '', false, [kinds::ASSESSMENT]);
        $this->assertTrue($narrowed->keeps($quiz, null));
        $this->assertFalse($narrowed->keeps($forum, null), 'A type that is off is dropped.');
        foreach ([new filters(), new filters([], [], '', false, kinds::ALL)] as $whole) {
            $this->assertTrue($whole->keeps($quiz, null));
            $this->assertTrue($whole->keeps($forum, null));
        }
        $this->assertSame([], (new filters([], [], '', false, kinds::ALL))->kinds, 'Every type on is no filter.');
    }

    /**
     * The candidates' clause names the modules of the types on, and "other" is every event of no module named.
     *
     * @return void
     */
    public function test_the_sql_clause_follows_the_map(): void {
        $this->assertNull(kinds::sql(kinds::ALL, 'e.modulename'));
        [$sql, $params] = kinds::sql([kinds::PRESENCE], 'e.modulename');
        $this->assertStringContainsString("COALESCE(e.modulename, '')", $sql);
        $this->assertSame(['attendance'], array_values($params));
        [$other, $otherparams] = kinds::sql([kinds::OTHER], 'e.modulename');
        $this->assertStringContainsString('NOT IN', $other);
        $this->assertEqualsCanonicalizing(array_keys(kinds::MODULES), array_values($otherparams));
    }

    /**
     * The client classifies with the same map (js/esm/src/calendar/kinds.ts), module for module and in the same order.
     *
     * @return void
     */
    public function test_the_client_map_is_the_servers(): void {
        $source = (string) file_get_contents(dirname(__DIR__, 3) . '/js/esm/src/calendar/kinds.ts');
        $this->assertSame(1, preg_match('~export const KINDS = \[([^\]]*)\] as const;~', $source, $vocabulary));
        $this->assertSame(kinds::ALL, array_map(static fn($one) => trim($one, " '"), explode(',', $vocabulary[1])));
        $this->assertSame(1, preg_match('~export const MODULES: Record<string, Kind> = \{(.*?)\};~s', $source, $map));
        $this->assertSame(count(kinds::MODULES), preg_match_all("~^\s+'?([a-z]+)'?: '([a-z]+)',$~m", $map[1], $pairs));
        $this->assertSame(kinds::MODULES, array_combine($pairs[1], $pairs[2]));
    }
}
