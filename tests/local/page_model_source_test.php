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
 * Theme Dimensions - Every place that asks a course's page model, found in the tree
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * A page model the theme gains must be answered wherever a model is asked, and no list written by hand finds those places.
 *
 * When this test names a place that {@see ASKED} lacks, decide there what a selection is ({@see contest}) and add it.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class page_model_source_test extends \basic_testcase {
    /** @var string What asking the model looks like in PHP. */
    private const PHP = '~\bMODEL_(?:COURSE|EVENT|TRAIL|CONTEST)\b|->model\b|\bSHORTNAME_MODEL\b'
        . '|\blandingfields::model\(|\bself::model\(|[\'"]dimensions_model[\'"]~';

    /** @var string And in the client. */
    private const JS = '~\bMODEL_[A-Z]+\b|\b(?:course|facts)\.model\b~';

    /** @var array The places that ask, each file with its members, and what a selection is there. */
    private const ASKED = [
        // Knows it.
        'classes/local/contest.php' => ['is', 'named_as', 'hides_option'],
        'classes/local/landingfields.php' => [
            'const', 'definitions', 'create_field', 'values_many', 'typed_values', 'coherent', 'is_held', 'model',
            'add_trail_option', 'add_contest_option',
        ],
        'classes/local/hook/course/after_form_definition.php' => [
            'hide_unavailable_model', 'offer_related_choice', 'hide_inapplicable_fields', 'add_landing_link',
            'warn_open_ended_event',
        ],
        'classes/local/hook/course/after_form_validation.php' => ['callback', 'format_and_workload_errors'],
        'classes/local/hook/course/after_form_submission.php' => ['store_related_choice'],
        'classes/output/category_card.php' => ['const', 'export_for_template', 'crests', 'url', 'cta'],
        'classes/local/calendar/range.php' => ['const', 'courses'],
        // Has a page of its own.
        'classes/local/landing/request.php' => ['handle'],
        // The page of the other models.
        'classes/output/landing_page.php' => ['export', 'is_event'],
        // Whether the course has a page at all: any line of the field.
        'classes/local/landing/publicfiles.php' => ['resolve'],
        'classes/local/landing/redirector.php' => ['enrol_page_target'],
        // Any line of the field, by its own words.
        'classes/local/landingdefaults.php' => ['settings'],
        'classes/output/calendar_page.php' => ['props'],
        'classes/local/calendar/state.php' => ['__construct'],
        'classes/local/calendar/filters.php' => ['keeps'],
        'classes/local/coursenotice/builder.php' => ['add_promotion', 'landing_chip'],
        // The events alone, or the trails alone.
        'classes/local/calendar/source/event_courses.php' => ['items', 'window_sql'],
        'classes/local/calendar/source/public_courses.php' => ['items'],
        'classes/local/calendar/publicrange.php' => ['courses_of'],
        'classes/local/calendar/trails.php' => ['trail_part', 'offers', 'candidates'],
        'classes/local/category/population.php' => ['price_kinds'],
        'classes/local/category/dialogue.php' => ['const', 'facts'],
        'classes/local/related/band.php' => ['trail_of'],
        'classes/local/trail/trail.php' => ['hides_option'],
        // A course by default, whatever the value.
        'classes/local/drawersummary.php' => ['const', 'kind'],
        'classes/local/category/cards.php' => ['const'],
        'classes/local/hook/block_compass/course_kinds.php' => ['answer'],
        // Reads what the calendar's answer says, which is a course for a selection.
        'js/esm/src/calendar/EventPopover.tsx' => [],
    ];

    /**
     * The places in the tree are the places known, file by file and member by member.
     */
    public function test_every_place_that_asks_the_model_is_known(): void {
        $root = dirname(__DIR__, 2);
        $found = [];
        foreach (['classes', 'db', 'backup', 'amd/src', 'js/esm/src', ''] as $directory) {
            $files = $directory === ''
                ? glob("{$root}/*.php")
                : new \RegexIterator(
                    new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/{$directory}")),
                    '~\.(?:php|js|ts|tsx)$~'
                );
            foreach ($files as $file) {
                $path = (string) $file;
                $php = str_ends_with($path, '.php');
                $members = $php ? self::members((string) file_get_contents($path)) : [];
                $asks = $php ? $members !== [] : preg_match(self::JS, self::code((string) file_get_contents($path))) === 1;
                if ($asks) {
                    $found[substr($path, strlen($root) + 1)] = $members;
                }
            }
        }
        $known = self::ASKED;
        ksort($known);
        ksort($found);
        $this->assertSame(array_map(self::sorted(...), $known), array_map(self::sorted(...), $found));
    }

    /**
     * The members of a PHP file that ask the model; `const` for what is declared outside its functions.
     *
     * @param string $source The file.
     * @return string[]
     */
    private static function members(string $source): array {
        $member = 'const';
        $depth = 0;
        $opened = null;
        $code = ['const' => ''];
        $tokens = \PhpToken::tokenize($source);
        foreach ($tokens as $i => $token) {
            if ($token->is([T_COMMENT, T_DOC_COMMENT])) {
                continue;
            }
            if ($token->is(T_FUNCTION) && $opened === null && ($tokens[$i + 2] ?? null)?->is(T_STRING)) {
                $member = $tokens[$i + 2]->text;
                $opened = $depth;
            }
            $depth += in_array($token->text, ['{', '${'], true) || $token->is(T_CURLY_OPEN) ? 1 : ($token->text === '}' ? -1 : 0);
            $code[$member] = ($code[$member] ?? '') . $token->text;
            if ($opened !== null && $token->text === '}' && $depth === $opened) {
                [$member, $opened] = ['const', null];
            }
        }
        return array_keys(array_filter($code, fn(string $text): bool => preg_match(self::PHP, $text) === 1));
    }

    /**
     * A client file without its comments.
     *
     * @param string $source The file.
     * @return string
     */
    private static function code(string $source): string {
        return (string) preg_replace(['~/\*.*?\*/~s', '~^\s*//.*$~m'], '', $source);
    }

    /**
     * A list in one order.
     *
     * @param string[] $members The list.
     * @return string[]
     */
    private static function sorted(array $members): array {
        sort($members);
        return $members;
    }
}
