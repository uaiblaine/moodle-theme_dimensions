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
    /**
     * The key an export writes in place of a cohort or category its user could not see: it names nothing on any site,
     * so an import maps it to nothing and the restriction it stood for fails closed.
     */
    public const HIDDEN = ['hidden' => true];

    /** @var bool Whether keys() writes HIDDEN for a cohort or category the current user would not be offered. */
    private bool $hideunseen;

    /** @var array|null The ids of the cohorts Boost Union's forms offer the current user, as keys; read once. */
    private ?array $cohortsseen = null;

    /** @var array|null The ids of the categories Boost Union's forms offer the current user, as keys; read once. */
    private ?array $categoriesseen = null;

    /** @var array Category ids by key, memoised. */
    private array $categories = [];

    /** @var array|null Course custom field ids by shortname, read once. */
    private ?array $fields = null;

    /**
     * Build a mapper.
     *
     * @param bool $hideunseen Whether keys() hides what the current user could not pick in Boost Union's forms: an
     *        export for a download does, a snapshot (put back on the same site) does not.
     */
    public function __construct(bool $hideunseen = false) {
        $this->hideunseen = $hideunseen;
    }

    /**
     * Whether a key is the token an export writes for a cohort or category its user could not see.
     *
     * @param mixed $key The key.
     * @return bool
     */
    public static function is_hidden($key): bool {
        return $key === self::HIDDEN;
    }

    /**
     * Whether a cohort exists and Boost Union's smart menu and flavour forms would not offer it to the current user:
     * `cohort_get_all_cohorts()`, which leaves out the cohorts of a context where they hold neither
     * moodle/cohort:view nor moodle/cohort:manage (the system context's are always offered).
     *
     * @param int $id The cohort id.
     * @return bool
     */
    public function unseen_cohort(int $id): bool {
        global $CFG, $DB;

        if ($this->cohortsseen === null) {
            require_once($CFG->dirroot . '/cohort/lib.php');
            $this->cohortsseen = array_flip(array_map('intval', array_keys(cohort_get_all_cohorts(0, 0)['cohorts'])));
        }
        return !isset($this->cohortsseen[$id]) && $DB->record_exists('cohort', ['id' => $id]);
    }

    /**
     * Whether a category exists and Boost Union's smart menu item and flavour forms would not offer it to the current
     * user: `core_course_category::make_categories_list()` lists the categories they may view.
     *
     * @param int $id The category id.
     * @return bool
     */
    public function unseen_category(int $id): bool {
        global $DB;

        $this->categoriesseen ??= array_flip(array_map('intval', array_keys(\core_course_category::make_categories_list())));
        return !isset($this->categoriesseen[$id]) && $DB->record_exists('course_categories', ['id' => $id]);
    }

    /**
     * Whether a key of a file names a cohort or category of this site that the current user would not be offered.
     *
     * @param mixed $key The key as written in a file.
     * @param string $kind cohort or category.
     * @return bool False for a key that names nothing here.
     */
    public function names_unseen($key, string $kind): bool {
        $mapped = $this->resolve([$key], $kind, false)['ids'];
        if (!$mapped) {
            return false;
        }
        return $kind === 'cohort' ? $this->unseen_cohort((int) $mapped[0]) : $this->unseen_category((int) $mapped[0]);
    }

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
     * Map a list of keys of a file with one of the mappers above, as an import reads them.
     *
     * A cohort or category the current user would not be offered in Boost Union's forms is lost, with the same note a key
     * that names nothing gets: an upload must neither tell whether an idnumber exists here nor bind a record to what its
     * user may not see. A key that names two rows, or none, is lost as before.
     *
     * @param array $keys The keys.
     * @param string $kind cohort, role or category.
     * @return array 'ids' => the ids found, as strings (Boost Union's spelling), 'lost' => the keys not found, as text.
     */
    public function map(array $keys, string $kind): array {
        return $this->resolve($keys, $kind, true);
    }

    /**
     * Map a list of keys, with or without leaving out what the current user could not see.
     *
     * @param array $keys The keys.
     * @param string $kind cohort, role or category.
     * @param bool $onlyseen Whether a cohort or category the user would not be offered counts as lost.
     * @return array 'ids' => the ids found, as strings, 'lost' => the keys not found, as text.
     */
    private function resolve(array $keys, string $kind, bool $onlyseen): array {
        $ids = [];
        $lost = [];
        foreach ($keys as $key) {
            $id = match ($kind) {
                'cohort' => is_string($key) ? $this->cohort($key) : null,
                'role' => is_string($key) ? $this->role($key) : null,
                default => $this->category($key),
            };
            if ($id !== null && $onlyseen && $this->unseen($id, $kind)) {
                $id = null;
            }
            if ($id === null) {
                $lost[] = self::describe($key);
            } else {
                $ids[] = (string) $id;
            }
        }
        return ['ids' => array_values(array_unique($ids)), 'lost' => $lost];
    }

    /**
     * Whether a cohort or category exists and the current user would not be offered it; false for a role.
     *
     * @param int $id The id.
     * @param string $kind cohort, role or category.
     * @return bool
     */
    private function unseen(int $id, string $kind): bool {
        return match ($kind) {
            'cohort' => $this->unseen_cohort($id),
            'category' => $this->unseen_category($id),
            default => false,
        };
    }

    /**
     * Whether keys() writes the token for an id: the export hides, and the user would not be offered it.
     *
     * @param int $id The id.
     * @param string $kind cohort, role or category.
     * @return bool
     */
    private function hides(int $id, string $kind): bool {
        return $this->hideunseen && $this->unseen($id, $kind);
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
            if ($this->hides((int) $id, $kind)) {
                $keys[] = self::HIDDEN;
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
        if (self::is_hidden($key)) {
            return get_string('settingstransfer_note_hiddenkey', 'theme_dimensions');
        }
        if (is_array($key)) {
            $idnumber = is_string($key['idnumber'] ?? null) ? $key['idnumber'] : '';
            $path = is_array($key['path'] ?? null) ? array_filter($key['path'], 'is_string') : [];
            return $idnumber !== '' ? $idnumber : implode(' / ', $path);
        }
        return is_scalar($key) ? (string) $key : '';
    }
}
