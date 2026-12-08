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
 * Theme Dimensions - The calendar's event types: what a person will do at an event.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\calendar;

/**
 * The four event types and the one classification every view reads: an item's type is its module's.
 *
 * The type is derived, never stored: a videoconference is an event of a module that holds one (BigBlueButton, Google
 * Meet, Zoom, Jitsi), an assessment one of a quiz or an assignment, presence one of an attendance; every other item (an
 * event of another module, of no module, an event course) is "other". The client classifies with the same map,
 * {@see \theme_dimensions\local\calendar\kinds::MODULES} copied into js/esm/src/calendar/kinds.ts (kinds_test holds the
 * two equal), so a filter the server applied and a colour the client drew agree.
 *
 * Where the origin keys ({@see keys}) narrow the answer, so do the types: the range drops the items of a type that is off
 * ({@see filters::keeps()}), and the Guide's added courses are only those with an event of a type that is on
 * ({@see sql()}, in {@see scope::for_guide()}'s candidates), so the cap counts what the Guide will show.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kinds {
    /** @var string A videoconference: an event of a module that holds one. */
    public const VIDEOCONFERENCE = 'videoconference';

    /** @var string An assessment: an event of a quiz or an assignment. */
    public const ASSESSMENT = 'assessment';

    /** @var string Presence: an event of an attendance. */
    public const PRESENCE = 'presence';

    /** @var string Any other item with a time. */
    public const OTHER = 'other';

    /** @var string[] The types, in the order the filter lists them. */
    public const ALL = [self::VIDEOCONFERENCE, self::ASSESSMENT, self::PRESENCE, self::OTHER];

    /** @var array The modules with a type of their own: module name => type. Every other module is OTHER. */
    public const MODULES = [
        'bigbluebuttonbn' => self::VIDEOCONFERENCE,
        'googlemeet' => self::VIDEOCONFERENCE,
        'zoom' => self::VIDEOCONFERENCE,
        'jitsi' => self::VIDEOCONFERENCE,
        'quiz' => self::ASSESSMENT,
        'assign' => self::ASSESSMENT,
        'attendance' => self::PRESENCE,
    ];

    /**
     * The type of a range item.
     *
     * @param array $item A range item ({@see range::ITEM_KEYS}): its modulename is read.
     * @return string One of {@see ALL}.
     */
    public static function of(array $item): string {
        return self::MODULES[(string) ($item['modulename'] ?? '')] ?? self::OTHER;
    }

    /**
     * The name of a type, in the current language.
     *
     * @param string $kind One of {@see ALL}; anything else is named as OTHER.
     * @return string Plain text.
     */
    public static function label(string $kind): string {
        return match ($kind) {
            self::VIDEOCONFERENCE => get_string('calendar_kind_videoconference', 'theme_dimensions'),
            self::ASSESSMENT => get_string('calendar_kind_assessment', 'theme_dimensions'),
            self::PRESENCE => get_string('calendar_kind_presence', 'theme_dimensions'),
            default => get_string('calendar_kind_other', 'theme_dimensions'),
        };
    }

    /**
     * The types that are on, validated: an empty list means every type; a name outside the vocabulary is refused.
     *
     * @param string[] $names The types asked for.
     * @return string[] The types on, in vocabulary order.
     * @throws refusal On a name outside the vocabulary.
     */
    public static function parse(array $names): array {
        if (!$names) {
            return self::ALL;
        }
        foreach ($names as $name) {
            if (!in_array($name, self::ALL, true)) {
                throw new refusal();
            }
        }
        return array_values(array_intersect(self::ALL, $names));
    }

    /**
     * The types that are on, of a list that may hold anything: what is outside the vocabulary is dropped.
     *
     * @param array $names The types.
     * @return string[] In vocabulary order.
     */
    public static function kept(array $names): array {
        return array_values(array_intersect(self::ALL, array_filter($names, 'is_string')));
    }

    /**
     * The SQL clause of an event's module that keeps the types on, or null when every type is on.
     *
     * An event's module reads as its type exactly as {@see of()} reads it: a module of the map is its type, every other
     * value (another module, none, null) is OTHER.
     *
     * @param string[] $on The types that are on, validated.
     * @param string $column The column holding the event's module name.
     * @return array|null [sql, named params], or null for no clause.
     */
    public static function sql(array $on, string $column): ?array {
        global $DB;

        if (!array_diff(self::ALL, $on)) {
            return null;
        }
        $module = "COALESCE({$column}, '')";
        $clauses = [];
        $params = [];
        $named = array_keys(array_filter(self::MODULES, static fn(string $kind): bool => in_array($kind, $on, true)));
        if ($named) {
            [$insql, $inparams] = $DB->get_in_or_equal($named, SQL_PARAMS_NAMED, 'gkind');
            $clauses[] = "{$module} {$insql}";
            $params += $inparams;
        }
        if (in_array(self::OTHER, $on, true)) {
            [$outsql, $outparams] = $DB->get_in_or_equal(array_keys(self::MODULES), SQL_PARAMS_NAMED, 'gkindx', false);
            $clauses[] = "{$module} {$outsql}";
            $params += $outparams;
        }
        if (!$clauses) {
            return ['1 = 0', []];
        }
        return ['(' . implode(' OR ', $clauses) . ')', $params];
    }
}
