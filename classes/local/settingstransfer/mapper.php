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
 * Theme Dimensions - The natural keys of the ids a transferred record names
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

/**
 * Turns the ids of a site into keys that mean the same thing on another site, and back.
 *
 * A cohort travels as its idnumber, a role as its shortname, a course custom field as its shortname, and a category as
 * its idnumber with its name path beside it (the names from the top, as stored). Reading back, a key matches exactly one
 * row or none: an empty idnumber, a cohort idnumber two cohorts share, or a name path two categories share is not
 * mappable, so a record never lands on a row the source did not mean. Answers are kept per instance (one per plan).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mapper {
    /** @var array Category ids by key, memoised. */
    private array $categories = [];

    /** @var array|null Course custom field ids by shortname, read once. */
    private ?array $fields = null;

    /**
     * The key of a cohort id: its idnumber, or '' when it has none or does not exist.
     *
     * @param int $id The cohort id.
     * @return string The key.
     */
    public function cohort_key(int $id): string {
        global $DB;

        return (string) $DB->get_field('cohort', 'idnumber', ['id' => $id]);
    }

    /**
     * The cohort a key names on this site.
     *
     * @param string $idnumber The key.
     * @return int|null Its id, or null when no cohort or more than one holds it.
     */
    public function cohort(string $idnumber): ?int {
        global $DB;

        if (trim($idnumber) === '') {
            return null;
        }
        $ids = $DB->get_fieldset_select('cohort', 'id', 'idnumber = :idnumber', ['idnumber' => $idnumber]);
        return count($ids) === 1 ? (int) reset($ids) : null;
    }

    /**
     * The key of a role id: its shortname, or '' when it does not exist.
     *
     * @param int $id The role id.
     * @return string The key.
     */
    public function role_key(int $id): string {
        global $DB;

        return (string) $DB->get_field('role', 'shortname', ['id' => $id]);
    }

    /**
     * The role a key names on this site.
     *
     * @param string $shortname The key.
     * @return int|null Its id, or null.
     */
    public function role(string $shortname): ?int {
        global $DB;

        if (trim($shortname) === '') {
            return null;
        }
        $id = $DB->get_field('role', 'id', ['shortname' => $shortname]);
        return $id === false ? null : (int) $id;
    }

    /**
     * The course custom fields of this site, shortname => id.
     *
     * @return array The fields.
     */
    private function fields(): array {
        if ($this->fields === null) {
            $this->fields = [];
            foreach (\core_course\customfield\course_handler::create()->get_fields() as $field) {
                $this->fields[(string) $field->get('shortname')] = (int) $field->get('id');
            }
        }
        return $this->fields;
    }

    /**
     * The key of a course custom field id: its shortname, or '' when it does not exist.
     *
     * @param int $id The field id.
     * @return string The key.
     */
    public function field_key(int $id): string {
        $shortname = array_search($id, $this->fields(), true);
        return $shortname === false ? '' : (string) $shortname;
    }

    /**
     * The course custom field a key names on this site.
     *
     * @param string $shortname The key.
     * @return int|null Its id, or null.
     */
    public function field(string $shortname): ?int {
        return $this->fields()[$shortname] ?? null;
    }

    /**
     * Whether a course custom field of this shortname exists here.
     *
     * @param string $shortname The shortname.
     * @return bool
     */
    public function has_field(string $shortname): bool {
        return isset($this->fields()[$shortname]);
    }

    /**
     * The key of a category id: its idnumber and its name path.
     *
     * @param int $id The category id.
     * @return array idnumber (string, '' for none), path (the names from the top); an empty path for a missing one.
     */
    public function category_key(int $id): array {
        global $DB;

        $category = $DB->get_record('course_categories', ['id' => $id], 'id, idnumber, path');
        if (!$category) {
            return ['idnumber' => '', 'path' => []];
        }
        $ids = array_map('intval', array_values(array_filter(explode('/', (string) $category->path))));
        $names = $DB->get_records_list('course_categories', 'id', $ids, '', 'id, name');
        $path = [];
        foreach ($ids as $ancestor) {
            $path[] = isset($names[$ancestor]) ? (string) $names[$ancestor]->name : '';
        }
        return ['idnumber' => (string) $category->idnumber, 'path' => $path];
    }

    /**
     * The category a key names on this site: by idnumber when it has one that matches, else by name path.
     *
     * @param mixed $key The key, as category_key() writes it.
     * @return int|null The category id, or null when nothing matches or a level of the path is ambiguous.
     */
    public function category($key): ?int {
        global $DB;

        if (!is_array($key)) {
            return null;
        }
        $idnumber = is_string($key['idnumber'] ?? null) ? $key['idnumber'] : '';
        $path = is_array($key['path'] ?? null) && array_is_list($key['path']) ? $key['path'] : [];
        $memo = json_encode([$idnumber, $path]);
        if (array_key_exists($memo, $this->categories)) {
            return $this->categories[$memo];
        }
        $found = null;
        if (trim($idnumber) !== '') {
            $id = $DB->get_field('course_categories', 'id', ['idnumber' => $idnumber]);
            $found = $id === false ? null : (int) $id;
        }
        if ($found === null && $path) {
            $found = $this->category_by_path($path);
        }
        return $this->categories[$memo] = $found;
    }

    /**
     * Walk a name path from the top, one level at a time; a level two categories share ends the walk.
     *
     * @param array $path The names from the top.
     * @return int|null The category id, or null.
     */
    private function category_by_path(array $path): ?int {
        global $DB;

        $parent = 0;
        foreach ($path as $name) {
            if (!is_string($name) || $name === '') {
                return null;
            }
            $ids = $DB->get_fieldset_select(
                'course_categories',
                'id',
                'parent = :parent AND name = :name',
                ['parent' => $parent, 'name' => $name]
            );
            if (count($ids) !== 1) {
                return null;
            }
            $parent = (int) reset($ids);
        }
        return $parent ?: null;
    }

    /**
     * Map a list of keys with one of the mappers above.
     *
     * @param array $keys The keys.
     * @param string $kind cohort, role or category.
     * @return array 'ids' => the ids found, as strings (Boost Union's spelling), 'lost' => the keys not found, as text.
     */
    public function map(array $keys, string $kind): array {
        $ids = [];
        $lost = [];
        foreach ($keys as $key) {
            $id = match ($kind) {
                'cohort' => is_string($key) ? $this->cohort($key) : null,
                'role' => is_string($key) ? $this->role($key) : null,
                default => $this->category($key),
            };
            if ($id === null) {
                $lost[] = self::describe($key);
            } else {
                $ids[] = (string) $id;
            }
        }
        return ['ids' => array_values(array_unique($ids)), 'lost' => $lost];
    }

    /**
     * Turn a list of stored ids into keys.
     *
     * @param array $ids The ids.
     * @param string $kind cohort, role or category.
     * @return array The keys, in the ids' order.
     */
    public function keys(array $ids, string $kind): array {
        $keys = [];
        foreach ($ids as $id) {
            if (!is_scalar($id) || !is_numeric($id)) {
                continue;
            }
            $keys[] = match ($kind) {
                'cohort' => $this->cohort_key((int) $id),
                'role' => $this->role_key((int) $id),
                default => $this->category_key((int) $id),
            };
        }
        return $keys;
    }

    /**
     * A key as a reader can name it in a note.
     *
     * @param mixed $key A key.
     * @return string The text.
     */
    public static function describe($key): string {
        if (is_array($key)) {
            $idnumber = is_string($key['idnumber'] ?? null) ? $key['idnumber'] : '';
            $path = is_array($key['path'] ?? null) ? array_filter($key['path'], 'is_string') : [];
            return $idnumber !== '' ? $idnumber : implode(' / ', $path);
        }
        return is_scalar($key) ? (string) $key : '';
    }
}
