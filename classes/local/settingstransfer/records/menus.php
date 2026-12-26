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
 * Theme Dimensions - Boost Union's smart menus and their items in a transfer
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer\records;

use theme_boost_union\smartmenu\provider_registry;
use theme_boost_union\smartmenu\smartmenu;
use theme_boost_union\smartmenu\smartmenu_item;
use theme_boost_union\util\icons;
use theme_dimensions\local\addressscheme;
use theme_dimensions\local\settingstransfer\package;

/**
 * Boost Union's smart menus, matched by title and location, each carrying its items as a unit (`items`, in order).
 *
 * A menu is written through smartmenu::manage_instance(), Boost Union's own create-or-update; when its items differ
 * from the site's, the menu's items are deleted (smartmenu_item::delete_menuitem()) and recreated in the file's order
 * with smartmenu_item::manage_instance(), the pattern of smartmenu::duplicate(). A restore deletes a menu the snapshot
 * does not hold with smartmenu::delete_menu().
 *
 * **A restriction that cannot be mapped fails closed.** Boost Union shows a menu or item whose role or cohort rule is
 * empty to everybody. So when a key of a `roles` or `cohorts` rule has no match here, the row is written with
 * `visible` 0 and the mapped ids kept. The same holds for an item's course filters (`category`, `enrolmentrole`, a
 * custom field value) that lose every key, because an empty filter lists every course: a filter that loses only some
 * keys keeps the rest, reported.
 *
 * A menu's `location` (a list) and `presentation` are the keys of Boost Union's location and presentation providers,
 * offered as {@see provider_registry} lists them on this site, so a file naming a provider a plugin brings is refused
 * where that plugin is absent.
 *
 * Left out: `id`, `sortorder` (a created menu takes the next position, items take the file's order), an item's `menu`
 * and `timemodified`, and the provider settings of a menu and of an item (`locationdata`, `presentationdata`): their
 * shape is each provider's own, so no allowlist here can clean them. A written menu keeps the provider settings it had
 * (Boost Union's save leaves them alone when they are not given); a recreated item starts without any. A file written
 * before Boost Union 2026100515 holds the former model, location ids and a `type`; {@see self::from_former_model()}
 * reads it as Boost Union's upgrade converts the stored menus.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class menus extends table {
    /** @var array The schemes an item's address may name; an address without one is relative to the site. */
    private const SCHEMES = addressscheme::LINKS;

    /**
     * @var array The placeholders of Boost Union's items that stand for an id, a word or an address the site builds. The
     *      others stand for text a person typed: the names of the course and of the person, and the username.
     */
    private const SITE_VALUES = [
        '{courseid}',
        '{courseurl}',
        '{editingtoggle}',
        '{userid}',
        '{pagecontextid}',
        '{pagepath}',
        '{pageurl}',
        '{sesskey}',
    ];

    /** @var array The id lists of a rule that fails closed, by field. */
    private const RULES = ['roles' => 'role', 'cohorts' => 'cohort'];

    /** @var array The location ids of the former model and their provider keys, as Boost Union's upgrade maps them. */
    private const FORMER_LOCATIONS = [1 => 'main', 2 => 'menu', 3 => 'user', 4 => 'bottom'];

    /**
     * The table's name.
     *
     * @return string The name.
     */
    public static function name(): string {
        return 'theme_boost_union_menus';
    }

    /**
     * The component whose export carries the table.
     *
     * @return string The component.
     */
    public function component(): string {
        return 'theme_boost_union';
    }

    /**
     * The table as the preview names it.
     *
     * @return string The name.
     */
    public function title(): string {
        return get_string('smartmenus', 'theme_boost_union');
    }

    /**
     * A smart menu carries a description in HTML, addresses and classes that reach every page it is drawn on.
     *
     * @return bool
     */
    public function code(): bool {
        return true;
    }

    /**
     * The allowlist of a menu; its items are cleaned by item_fields().
     *
     * @return array field => [type, length].
     */
    protected function fields(): array {
        return [
            'title' => [self::CHAR, 255],
            'description' => [self::TEXT],
            'description_format' => [self::INT],
            'showdesc' => [self::INT],
            'location' => [self::LIST],
            'presentation' => [self::CHAR, 50],
            'mode' => [self::INT],
            'cssclass' => [self::CHAR, 50],
            'moremenubehavior' => [self::INT],
            'roles' => [self::ROLES],
            'rolecontext' => [self::INT],
            'cohorts' => [self::COHORTS],
            'operator' => [self::INT],
            'languages' => [self::LIST],
            'start_date' => [self::INT],
            'end_date' => [self::INT],
            'visible' => [self::INT],
            'byadmin' => [self::INT],
        ];
    }

    /**
     * The allowlist of an item.
     *
     * @return array field => [type, length].
     */
    private static function item_fields(): array {
        return [
            'title' => [self::CHAR, 255],
            'type' => [self::INT],
            'url' => [self::TEXT],
            'email' => [self::TEXT],
            'email_cc' => [self::TEXT],
            'email_bcc' => [self::TEXT],
            'email_subject' => [self::TEXT],
            'email_body' => [self::TEXT],
            'category' => [self::CATEGORIES],
            'category_subcats' => [self::INT],
            'enrolmentrole' => [self::ROLES],
            'completionstatus' => [self::LIST],
            'daterange' => [self::LIST],
            'starredcourses' => [self::INT],
            'customfields' => [self::MAP],
            'listsort' => [self::INT],
            'displayhiddencourses' => [self::INT],
            'hiddencoursesort' => [self::INT],
            'displayfield' => [self::INT],
            'displayfieldcustomfield' => [self::CHAR, 255],
            'displayfieldsecond' => [self::INT],
            'displayfieldsecondcustomfield' => [self::CHAR, 255],
            'textcount' => [self::INT],
            'textcountsecond' => [self::INT],
            'mode' => [self::INT],
            'menuicon' => [self::CHAR, 50],
            'display' => [self::INT],
            'tooltip' => [self::CHAR, 255],
            'target' => [self::INT],
            'cssclass' => [self::CHAR, 50],
            'desktop' => [self::INT],
            'tablet' => [self::INT],
            'mobile' => [self::INT],
            'roles' => [self::ROLES],
            'rolecontext' => [self::INT],
            'cohorts' => [self::COHORTS],
            'operator' => [self::INT],
            'languages' => [self::LIST],
            'start_date' => [self::INT],
            'end_date' => [self::INT],
            'visible' => [self::INT],
            'byadmin' => [self::INT],
        ];
    }

    /**
     * Whether a value stays inside a double-quoted attribute it is printed into raw, and decodes to itself there.
     *
     * Refused: a quote, an angle bracket or a backtick, which leave the attribute; a control character, which lets a
     * browser read "java\nscript:" as a scheme; and a character reference (`&#106;`, `&colon;`), which the browser
     * decodes in the attribute after every check here has read the raw text. An `&` that starts no reference, as
     * between the parameters of a query string, is kept.
     *
     * @param string $value The value.
     * @return bool
     */
    private static function attribute_safe(string $value): bool {
        return !preg_match('/[\x00-\x1f\x7f"\'<>\x60]|&#|&[A-Za-z][A-Za-z0-9]*;/', $value);
    }

    /**
     * Whether an address carries, before its first ? or #, a placeholder that stands for text a person typed: any brace
     * the placeholders of {@see self::SITE_VALUES} do not account for, so one Boost Union adds is refused until it is listed.
     *
     * Boost Union substitutes after every check here has read the address, and encodes nothing: there a course's name could
     * hold a quote that leaves the href, or a scheme. In the query and the fragment \core\url encodes it.
     *
     * @param string $address The address.
     * @return bool
     */
    private static function names_free_text(string $address): bool {
        $path = substr($address, 0, strcspn($address, '?#'));
        return strpbrk(str_replace(self::SITE_VALUES, '', $path), '{}') !== false;
    }

    /**
     * A CSS class list as Boost Union prints it into a class attribute: letters, digits, '-', '_' and spaces.
     *
     * Boost Union's form takes any PARAM_TEXT; the import takes a class list and nothing else, so a file cannot carry
     * a quote or markup into the attribute of every page the menu is drawn on.
     *
     * @return \Closure The rule.
     */
    private static function class_list(): \Closure {
        return static fn($value): bool => is_string($value) && preg_match('/^[A-Za-z0-9_ -]*\z/', $value) === 1;
    }

    /**
     * The vocabularies of the menu form, read from Boost Union's own option lists.
     *
     * @return array field => values offered, or a closure.
     */
    protected function vocabulary(): array {
        $notbefore = static fn($value): bool => is_int($value) && $value >= 0;
        return [
            'cssclass' => self::class_list(),
            'showdesc' => array_keys(smartmenu::get_showdescription_options()),
            'location' => array_keys(provider_registry::get_location_options()),
            'presentation' => array_keys(provider_registry::get_presentation_options()),
            'mode' => array_keys(smartmenu::get_mode_options()),
            'moremenubehavior' => array_keys(smartmenu::get_moremenu_options()),
            'rolecontext' => array_keys(smartmenu::get_rolecontext_options()),
            'operator' => array_keys(smartmenu::get_operator_options()),
            'byadmin' => array_keys(smartmenu::get_byadmin_options()),
            'visible' => [0, 1],
            'description_format' => [FORMAT_MOODLE, FORMAT_HTML, FORMAT_PLAIN, FORMAT_MARKDOWN],
            'start_date' => $notbefore,
            'end_date' => $notbefore,
        ];
    }

    /**
     * The vocabularies of the item form, read from Boost Union's own option lists.
     *
     * On a restore the free-text rule alone stands down: a restore puts back what the site was running, and the drawer and
     * the profile layer judge the address again when they print it. Every other rule holds.
     *
     * @param bool $restoring Whether the record is a snapshot of this site being put back.
     * @return array field => values offered, or a closure.
     */
    private static function item_vocabulary(bool $restoring): array {
        $notbefore = static fn($value): bool => is_int($value) && $value >= 0;
        // An address is an allowlist: a relative one (placeholders included) or one of the schemes above
        // ({@see addressscheme::allowed()}). \core\url() in Boost Union's navigation code throws on an address it cannot
        // read, which would break every page that draws the navigation, so the address is given to it here first. It prints
        // the path as given, which the more menu's template puts in an href with a triple stash between double quotes
        // ({@see attribute_safe()}). A blank at either end is refused too, since a browser strips it before it reads the
        // scheme; a blank inside stays in the attribute and names none. A placeholder for free text is refused before the
        // first ? or #, whatever the item's type ({@see self::names_free_text()}), except on a restore.
        $address = static function ($value) use ($restoring): bool {
            if (!is_string($value)) {
                return false;
            }
            if ($value === '') {
                return true;
            }
            if (trim($value, ' ') !== $value || !self::attribute_safe($value)) {
                return false;
            }
            if (!addressscheme::allowed($value, self::SCHEMES) || (!$restoring && self::names_free_text($value))) {
                return false;
            }
            try {
                new \core\url($value);
            } catch (\core\exception\moodle_exception $e) {
                return false;
            }
            return true;
        };
        // A mail item's addresses as Boost Union's form checks them (each one by validate_email()), and attribute-safe:
        // build_mailto_href() prints the "to" list into the same href unencoded, and validate_email() takes a quoted
        // local part, quotes and slashes included.
        $mail = static function ($value): bool {
            if (!is_string($value)) {
                return false;
            }
            if ($value === '') {
                return true;
            }
            $list = smartmenu_item::parse_mailto_address_list($value);
            return self::attribute_safe($value) && $list !== [] && smartmenu_item::validate_mailto_address_list($list);
        };
        // An icon is one Boost Union's picker offers, a key of its icon map, or none ('' or the '0' its form stores for a
        // cleared one): get_fontawesome_icon_map() reads every stored icon back into the site's icon map as a class list.
        // The map is built once, for the first item that names an icon.
        $map = null;
        $icon = static function ($value) use (&$map): bool {
            if ($value === '' || $value === '0') {
                return true;
            }
            $map ??= icons::build_fa_icon_map();
            return is_string($value) && array_key_exists($value, $map);
        };
        return [
            'url' => $address,
            'email' => $mail,
            'menuicon' => $icon,
            'email_cc' => $mail,
            'email_bcc' => $mail,
            'cssclass' => self::class_list(),
            'type' => array_keys(smartmenu_item::get_types()),
            'mode' => array_keys(smartmenu_item::get_mode_options()),
            'display' => array_keys(smartmenu_item::get_display_options()),
            'target' => array_keys(smartmenu_item::get_target_options()),
            'starredcourses' => array_keys(smartmenu_item::get_starredcourses_options()),
            'listsort' => array_keys(smartmenu_item::get_listsort_options()),
            'displayfield' => array_keys(smartmenu_item::get_displayfield_options()),
            'displayfieldsecond' => array_keys(smartmenu_item::get_displayfieldsecond_options()),
            'hiddencoursesort' => array_keys(smartmenu_item::get_hiddencoursesorting_options()),
            'completionstatus' => array_keys(smartmenu_item::get_completionstatus_options()),
            'daterange' => array_keys(smartmenu_item::get_daterange_options()),
            'rolecontext' => array_keys(smartmenu::get_rolecontext_options()),
            'operator' => array_keys(smartmenu::get_operator_options()),
            'byadmin' => array_keys(smartmenu::get_byadmin_options()),
            'displayhiddencourses' => [0, 1],
            'category_subcats' => [0, 1],
            'desktop' => [0, 1],
            'tablet' => [0, 1],
            'mobile' => [0, 1],
            'visible' => [0, 1],
            'textcount' => $notbefore,
            'textcountsecond' => $notbefore,
            'start_date' => $notbefore,
            'end_date' => $notbefore,
        ];
    }

    /**
     * Clean a menu and each of its items; an item that is not an object, or not of its types, makes the menu invalid.
     *
     * @param array $raw The record as the file holds it.
     * @return array record, invalid.
     */
    public function clean(array $raw): array {
        $cleaned = parent::clean(self::from_former_model($raw));
        if ($cleaned['invalid'] !== '' || !array_key_exists('items', $raw)) {
            return $cleaned;
        }
        if (!is_array($raw['items']) || !array_is_list($raw['items'])) {
            $cleaned['invalid'] = get_string('settingstransfer_reason_field', 'theme_dimensions', 'items');
            return $cleaned;
        }
        $items = [];
        $vocabulary = self::item_vocabulary($this->restoring);
        foreach ($raw['items'] as $item) {
            $result = is_array($item)
                ? $this->clean_fields($item, self::item_fields(), $vocabulary)
                : ['invalid' => 'items'];
            if ($result['invalid'] !== '') {
                $cleaned['invalid'] = get_string('settingstransfer_reason_field', 'theme_dimensions', 'items');
                return $cleaned;
            }
            $items[] = $result['record'];
        }
        $cleaned['record']['items'] = $items;
        return $cleaned;
    }

    /**
     * A menu of a file written before Boost Union 2026100515 in today's model; any other record as it is.
     *
     * Converts as theme_boost_union_upgrade_smartmenu_to_providers() (db/upgradelib.php of Boost Union) does: location
     * ids become provider keys, `type` 0 or null the list presentation and 1 the `card` one. A key this site's providers
     * do not offer (`bottom`, `card`) is then refused as any other would be. The upgrade guesses at anything else (it
     * drops an unknown id and reads an unknown type as the list); a file is not trusted that far, so whatever is not an
     * id of the former model is handed on as it is, for the type and vocabulary checks to refuse. A record that names a
     * presentation is today's model, and is left alone.
     *
     * @param array $raw The record as the file holds it.
     * @return array The record.
     */
    private static function from_former_model(array $raw): array {
        if (array_key_exists('presentation', $raw) || !array_key_exists('type', $raw)) {
            return $raw;
        }
        $raw['presentation'] = match ($raw['type'] === null ? 0 : self::former_id($raw['type'])) {
            0 => smartmenu::PRESENTATION_LIST,
            1 => 'card',
            // No presentation key is a boolean, so the record is refused, even for a type spelt as one of today's keys.
            default => false,
        };
        unset($raw['type']);
        if (is_array($raw['location'] ?? null)) {
            // The array keeps its keys and its length, which the type check reads.
            $raw['location'] = array_map(
                static fn($location) => self::FORMER_LOCATIONS[self::former_id($location) ?? 0] ?? $location,
                $raw['location']
            );
        }
        return $raw;
    }

    /**
     * An id of the former model as a file spells it: a whole number, or a string of digits.
     *
     * @param mixed $value The value.
     * @return int|null The id, or null for anything else (a fraction, an exponent, a blank, a boolean, a list).
     */
    private static function former_id($value): ?int {
        return is_int($value) || (is_string($value) && preg_match('/\A\d{1,9}\z/', $value)) ? (int) $value : null;
    }

    /**
     * Every menu, by title and location; the first by sortorder wins.
     *
     * @return array key => row.
     */
    public function site(): array {
        return array_map(static fn(array $rows): \stdClass => $rows[0], $this->rows());
    }

    /**
     * Every menu, by title and location: Boost Union lets two share both.
     *
     * @return array key => rows.
     */
    public function rows(): array {
        global $DB;

        $rows = [];
        foreach ($DB->get_records(self::name(), null, 'sortorder ASC, id ASC') as $row) {
            $rows[self::key_of((string) $row->title, self::ids($row->location) ?? [])][] = $row;
        }
        return $rows;
    }

    /**
     * The key of a title and a location.
     *
     * @param string $title The title.
     * @param array $location The locations, sorted strings.
     * @return string The key.
     */
    private static function key_of(string $title, array $location): string {
        return json_encode([$title, $location]);
    }

    /**
     * A menu in the file's shape, its items in order.
     *
     * @param \stdClass $row The row.
     * @return array The record.
     */
    public function export(\stdClass $row): array {
        $record = $this->export_fields($row, $this->fields());
        $record['items'] = [];
        foreach ($this->items((int) $row->id) as $item) {
            $record['items'][] = $this->export_item($item);
        }
        return $record;
    }

    /**
     * The items of a menu as stored, in their order.
     *
     * @param int $menuid The menu.
     * @return array The rows.
     */
    private function items(int $menuid): array {
        global $DB;

        return array_values($DB->get_records('theme_boost_union_menuitems', ['menu' => $menuid], 'sortorder ASC, id ASC'));
    }

    /**
     * Fields of a row in the file's shape.
     *
     * @param \stdClass $row The row.
     * @param array $fields The allowlist.
     * @return array The record.
     */
    private function export_fields(\stdClass $row, array $fields): array {
        $record = [];
        foreach ($fields as $field => $spec) {
            $value = $row->$field ?? null;
            $record[$field] = match ($spec[0]) {
                self::ROLES => $this->keys($value, 'role'),
                self::COHORTS => $this->keys($value, 'cohort'),
                self::CATEGORIES => $this->keys($value, 'category'),
                self::LIST => self::ids($value),
                self::MAP => is_string($value) ? (array) json_decode($value, true) : null,
                self::INT => $value === null ? null : (int) $value,
                default => $value,
            };
        }
        return $record;
    }

    /**
     * An item in the file's shape: its custom field references by shortname.
     *
     * @param \stdClass $item The item row.
     * @return array The record.
     */
    private function export_item(\stdClass $item): array {
        $record = $this->export_fields($item, self::item_fields());
        foreach (['displayfieldcustomfield', 'displayfieldsecondcustomfield'] as $field) {
            $record[$field] = empty($item->$field) ? null : $this->mapper->field_key((int) $item->$field);
        }
        return $record;
    }

    /**
     * The key: the title and the locations.
     *
     * @param array $record The cleaned record.
     * @return array key, unmappable.
     */
    public function key(array $record): array {
        $location = self::ids($record['location'] ?? null) ?? [];
        if (!$location) {
            return ['key' => null, 'unmappable' => get_string('settingstransfer_reason_nokey', 'theme_dimensions')];
        }
        return ['key' => self::key_of((string) ($record['title'] ?? ''), $location), 'unmappable' => ''];
    }

    /**
     * The key a record names, its values unread: a menu whose location no provider offers any more, or that has none,
     * is still that menu. A record of the former model names it by the keys Boost Union's upgrade gave its locations, the
     * unknown ids dropped as there.
     *
     * @param array $raw The record as the file holds it.
     * @return string|null The key.
     */
    public function names(array $raw): ?string {
        $location = self::from_former_model($raw)['location'] ?? [];
        if (!is_string($raw['title'] ?? '') || !is_array($location)) {
            return null;
        }
        $location = self::ids($location);
        if (!array_key_exists('presentation', $raw) && array_key_exists('type', $raw)) {
            $location = array_values(array_intersect($location, self::FORMER_LOCATIONS));
        }
        return self::key_of((string) ($raw['title'] ?? ''), $location);
    }

    /**
     * The label: the title.
     *
     * @param array $record The record.
     * @return string The label.
     */
    public function label(array $record): string {
        return (string) ($record['title'] ?? '');
    }

    /**
     * The stored shape of a menu and its items, rules mapped, closed where a rule lost a key.
     *
     * @param array $record The cleaned record.
     * @param \stdClass|null $site The matched row.
     * @return array data, notes, invalid.
     */
    public function resolve(array $record, ?\stdClass $site): array {
        $notes = [];
        $data = $site ? $this->stored($site) : $this->defaults();
        $closed = $this->resolve_fields($record, $this->fields(), $data, $notes);
        $data = self::filled($data, $this->defaults());
        $data['description'] = (string) $data['description'];
        $refused = trim((string) $data['title']) === '' ? 'title' : self::unsupported($data);
        if ($refused !== null) {
            $reason = get_string('settingstransfer_reason_field', 'theme_dimensions', $refused);
            return ['data' => $data, 'notes' => $notes, 'invalid' => $reason];
        }
        if ($closed) {
            $data['visible'] = 0;
            $notes[] = get_string('settingstransfer_note_hidden', 'theme_dimensions');
        }
        if (array_key_exists('items', $record)) {
            $data['items'] = [];
            foreach ($record['items'] as $n => $item) {
                $itemnotes = [];
                $itemdata = self::item_defaults();
                $closed = $this->resolve_fields($item, self::item_fields(), $itemdata, $itemnotes);
                $closed = $this->resolve_item_filters($item, $itemdata, $itemnotes) || $closed;
                $itemdata = self::filled($itemdata, self::item_defaults());
                $mailtypes = [smartmenu_item::TYPEMAILTO, smartmenu_item::TYPEMAILTOWITHPLACEHOLDERS];
                if (!in_array((int) $itemdata['type'], $mailtypes, true)) {
                    // Boost Union's save drops the mail fields of every other type.
                    foreach (['email', 'email_cc', 'email_bcc', 'email_subject', 'email_body'] as $field) {
                        $itemdata[$field] = null;
                    }
                }
                $missing = $this->missing($itemdata);
                if ($missing !== null) {
                    $reason = get_string('settingstransfer_reason_itemrequired', 'theme_dimensions', (object) [
                        'item' => (string) ($itemdata['title'] ?? '') === '' ? $n + 1 : $itemdata['title'],
                        'field' => $missing,
                    ]);
                    return ['data' => $data, 'notes' => $notes, 'invalid' => $reason];
                }
                if ($closed) {
                    $itemdata['visible'] = 0;
                    $itemnotes[] = get_string('settingstransfer_note_itemhidden', 'theme_dimensions');
                }
                foreach ($itemnotes as $note) {
                    $notes[] = get_string('settingstransfer_note_item', 'theme_dimensions', (object) [
                        'item' => (string) ($item['title'] ?? ($n + 1)),
                        'note' => $note,
                    ]);
                }
                $data['items'][] = $itemdata;
            }
        }
        return ['data' => $data, 'notes' => $notes, 'invalid' => ''];
    }

    /**
     * The field Boost Union's item form requires for the item's type and the item lacks, or null.
     *
     * Mirrors the required fields of smartmenu_item_edit_form::validation() of Boost Union: a title for everything but a
     * divider, an address for a static item, a recipient for a mail item. Boost Union hands them as they are stored to
     * functions that take a string, so one stored null ends every page that draws the menu in a TypeError. A blank one draws,
     * so a restore puts back an item the site held with one. What the fields may hold is {@see self::item_vocabulary()}'s.
     *
     * @param array $item The item's stored shape.
     * @return string|null The field missing.
     */
    private function missing(array $item): ?string {
        $type = (int) $item['type'];
        $lacks = fn(string $field): bool => $this->restoring ? !isset($item[$field]) : empty($item[$field]);
        if ($type !== smartmenu_item::TYPEDIVIDER && $lacks('title')) {
            return 'title';
        }
        $static = [smartmenu_item::TYPESTATIC, smartmenu_item::TYPESTATICWITHPLACEHOLDERS];
        if (in_array($type, $static, true) && $lacks('url')) {
            return 'url';
        }
        $mail = [smartmenu_item::TYPEMAILTO, smartmenu_item::TYPEMAILTOWITHPLACEHOLDERS];
        if (in_array($type, $mail, true) && $lacks('email')) {
            return 'email';
        }
        return null;
    }

    /**
     * The field Boost Union's menu form would refuse for this combination of presentation, locations and mode, or null.
     *
     * Mirrors smartmenu_edit_form::validation() of Boost Union: a presentation and a location that do not support each
     * other ({@see provider_registry::is_supported_combination()}), and the inline mode at a location without it, unless
     * the presentation shows its menus as a submenu anyway. A presentation or a location the site no longer offers is not
     * validated, as there. The providers' own validation reads their own form fields, which a file does not carry.
     *
     * @param array $data The menu's stored shape, the file's values over the site's.
     * @return string|null The field refused.
     */
    private static function unsupported(array $data): ?string {
        $presentation = provider_registry::get_presentation((string) ($data['presentation'] ?? ''));
        $keys = array_map('strval', (array) ($data['location'] ?? []));
        $locations = array_filter(
            provider_registry::get_locations(),
            static fn($key): bool => in_array((string) $key, $keys, true),
            ARRAY_FILTER_USE_KEY
        );
        if ($presentation !== null) {
            foreach ($locations as $location) {
                if (!provider_registry::is_supported_combination($presentation, $location)) {
                    return 'location';
                }
            }
        }
        $inline = (int) ($data['mode'] ?? 0) === smartmenu::MODE_INLINE;
        if ($inline && ($presentation === null || $presentation->menu_supports_inline_mode())) {
            foreach ($locations as $location) {
                if (!$location->menu_supports_inline_mode()) {
                    return 'mode';
                }
            }
        }
        return null;
    }

    /**
     * A stored shape with every field the file left null and the defaults name taken from the defaults.
     *
     * Boost Union's save fills those itself (a type, a mode, the viewports, the starred courses) or refuses a null in a
     * NOT NULL column, so a null kept here would be written as something else and read back as not applied.
     *
     * @param array $data The stored shape.
     * @param array $defaults The defaults.
     * @return array The stored shape.
     */
    private static function filled(array $data, array $defaults): array {
        foreach ($defaults as $field => $default) {
            if ($default !== null && ($data[$field] ?? null) === null) {
                $data[$field] = $default;
            }
        }
        return $data;
    }

    /**
     * Resolve the fields of a menu or an item into its stored shape.
     *
     * @param array $record The cleaned record.
     * @param array $fields The allowlist.
     * @param array $data The stored shape, written into.
     * @param array $notes The notes, added to.
     * @return bool Whether a role or cohort rule lost a key, so the row fails closed.
     */
    private function resolve_fields(array $record, array $fields, array &$data, array &$notes): bool {
        $closed = false;
        foreach ($fields as $field => $spec) {
            if (!array_key_exists($field, $record)) {
                continue;
            }
            $value = $record[$field];
            if (isset(self::RULES[$field])) {
                $lost = false;
                $data[$field] = $this->mapped($value ?? [], self::RULES[$field], $field, $notes, $lost);
                $closed = $closed || $lost;
            } else if ($spec[0] === self::LIST) {
                $data[$field] = self::ids($value) ?? [];
            } else if (!in_array($spec[0], [self::CATEGORIES, self::ROLES, self::MAP], true)) {
                $data[$field] = $value;
            }
        }
        return $closed;
    }

    /**
     * Resolve an item's course filters and custom field references; a filter that loses every key closes the item.
     *
     * @param array $item The cleaned item.
     * @param array $data The item's stored shape, written into.
     * @param array $notes The notes, added to.
     * @return bool Whether the item fails closed.
     */
    private function resolve_item_filters(array $item, array &$data, array &$notes): bool {
        $closed = false;
        foreach (['category' => 'category', 'enrolmentrole' => 'role'] as $field => $kind) {
            if (!array_key_exists($field, $item)) {
                continue;
            }
            $data[$field] = $this->mapped($item[$field] ?? [], $kind, $field, $notes);
            $closed = $closed || (!empty($item[$field]) && $data[$field] === []);
        }
        if (array_key_exists('customfields', $item)) {
            $values = [];
            foreach ($item['customfields'] ?? [] as $shortname => $value) {
                if ($value === '') {
                    continue;
                }
                if (!$this->mapper->has_field((string) $shortname)) {
                    $notes[] = get_string('settingstransfer_note_lost', 'theme_dimensions', (object) [
                        'field' => 'customfields',
                        'keys' => (string) $shortname,
                    ]);
                    $closed = true;
                    continue;
                }
                $values[(string) $shortname] = (string) $value;
            }
            ksort($values);
            $data['customfields'] = $values;
        }
        foreach (['displayfieldcustomfield', 'displayfieldsecondcustomfield'] as $field) {
            if (!array_key_exists($field, $item)) {
                continue;
            }
            $shortname = (string) ($item[$field] ?? '');
            $id = $shortname === '' ? null : $this->mapper->field($shortname);
            if ($shortname !== '' && $id === null) {
                $notes[] = get_string('settingstransfer_note_lost', 'theme_dimensions', (object) [
                    'field' => $field,
                    'keys' => $shortname,
                ]);
            }
            $data[$field] = $id;
        }
        return $closed;
    }

    /**
     * The stored shape of a new menu: what Boost Union's form leaves when a field is not given.
     *
     * @return array The stored shape.
     */
    private function defaults(): array {
        $data = array_fill_keys(array_keys($this->fields()), null);
        $data['location'] = [];
        $data['roles'] = [];
        $data['cohorts'] = [];
        $data['languages'] = [];
        $data['presentation'] = smartmenu::PRESENTATION_LIST;
        $data['mode'] = smartmenu::MODE_SUBMENU;
        $data['visible'] = 1;
        $data['byadmin'] = smartmenu::BYADMIN_ALL;
        $data['description'] = '';
        $data['description_format'] = FORMAT_HTML;
        $data['items'] = [];
        return $data;
    }

    /**
     * The stored shape of a new item.
     *
     * @return array The stored shape.
     */
    private static function item_defaults(): array {
        $data = array_fill_keys(array_keys(self::item_fields()), null);
        foreach (['category', 'enrolmentrole', 'completionstatus', 'daterange', 'roles', 'cohorts', 'languages'] as $list) {
            $data[$list] = [];
        }
        $data['customfields'] = [];
        $data['type'] = smartmenu_item::TYPESTATIC;
        $data['mode'] = smartmenu_item::MODE_INLINE;
        $data['starredcourses'] = smartmenu_item::STARREDCOURSES_ALL;
        // The three are "Hide on desktop", "Hide on tablet" and "Hide on mobile": unticked, as Boost Union's save fills them.
        $data['desktop'] = 0;
        $data['tablet'] = 0;
        $data['mobile'] = 0;
        $data['visible'] = 1;
        $data['byadmin'] = 0;
        return $data;
    }

    /**
     * The stored shape of a menu of this site, items included.
     *
     * @param \stdClass $row The row.
     * @return array The stored shape.
     */
    public function stored(\stdClass $row): array {
        $data = self::stored_fields($row, $this->fields());
        // The menu form always posts a description, so write() always stores one: an empty text in HTML at the least.
        $data['description'] = (string) $data['description'];
        $data['description_format'] = $data['description_format'] ?? FORMAT_HTML;
        $data['items'] = [];
        foreach ($this->items((int) $row->id) as $item) {
            $itemdata = self::stored_fields($item, self::item_fields());
            $customfields = array_filter((array) json_decode((string) $item->customfields, true), fn($v) => $v !== '');
            ksort($customfields);
            $itemdata['customfields'] = array_map('strval', $customfields);
            foreach (['displayfieldcustomfield', 'displayfieldsecondcustomfield'] as $field) {
                $itemdata[$field] = empty($item->$field) ? null : (int) $item->$field;
            }
            if (!in_array((int) $item->type, [smartmenu_item::TYPEMAILTO, smartmenu_item::TYPEMAILTOWITHPLACEHOLDERS], true)) {
                foreach (['email', 'email_cc', 'email_bcc', 'email_subject', 'email_body'] as $field) {
                    $itemdata[$field] = null;
                }
            }
            $data['items'][] = $itemdata;
        }
        return $data;
    }

    /**
     * The stored shape of a row's fields.
     *
     * @param \stdClass $row The row.
     * @param array $fields The allowlist.
     * @return array The stored shape.
     */
    private static function stored_fields(\stdClass $row, array $fields): array {
        $data = [];
        foreach ($fields as $field => $spec) {
            $value = $row->$field ?? null;
            if (in_array($spec[0], [self::LIST, self::ROLES, self::COHORTS, self::CATEGORIES], true)) {
                $data[$field] = self::ids($value) ?? [];
            } else if ($spec[0] === self::INT) {
                $data[$field] = $value === null ? null : (int) $value;
            } else {
                $data[$field] = $value;
            }
        }
        return $data;
    }

    /**
     * Write a menu through Boost Union's API, and recreate its items when they differ.
     *
     * Boost Union's API adds a success notification per call, meant for its own page; they are dropped, so the results
     * page shows only the import's own outcome.
     *
     * @param array $row The plan's row.
     * @param package $package The file (no entries for menus).
     * @return void
     */
    public function write(array $row, package $package): void {
        global $CFG;

        require_once($CFG->dirroot . '/theme/boost_union/lib.php');
        $data = $row['data'];
        $site = $row['site'];
        $before = \core\notification::fetch();
        try {
            $menu = (object) array_diff_key($data, ['items' => true]);
            $menu->description = [
                'text' => (string) $data['description'],
                'format' => (int) ($data['description_format'] ?? FORMAT_HTML),
            ];
            foreach (['location', 'roles', 'cohorts', 'languages'] as $list) {
                $menu->$list = array_values($data[$list] ?? []);
            }
            if ($site) {
                $menu->id = (int) $site->id;
            }
            $menuid = (int) smartmenu::manage_instance($menu);
            $current = $site ? $this->stored($site)['items'] : [];
            if (!$site || self::normal($current) !== self::normal($data['items'])) {
                foreach ($this->items($menuid) as $item) {
                    smartmenu_item::instance($item->id)->delete_menuitem();
                }
                foreach ($data['items'] as $n => $itemdata) {
                    smartmenu_item::manage_instance($this->item_formdata($itemdata, $menuid, $n + 1));
                }
            }
        } finally {
            \core\notification::fetch();
            foreach ($before as $notification) {
                \core\notification::add($notification->get_message(), $notification->get_message_type());
            }
        }
    }

    /**
     * The form data smartmenu_item::manage_instance() takes for an item's stored shape.
     *
     * @param array $data The item's stored shape.
     * @param int $menuid The menu.
     * @param int $sortorder The item's position.
     * @return \stdClass The form data.
     */
    private function item_formdata(array $data, int $menuid, int $sortorder): \stdClass {
        $item = (object) array_diff_key($data, ['customfields' => true]);
        $item->id = 0;
        $item->menu = $menuid;
        $item->sortorder = $sortorder;
        foreach (['category', 'enrolmentrole', 'completionstatus', 'daterange', 'roles', 'cohorts', 'languages'] as $list) {
            $item->$list = array_values($data[$list] ?? []);
        }
        foreach ($data['customfields'] ?? [] as $shortname => $value) {
            $item->{'customfield_' . $shortname} = $value;
        }
        return $item;
    }

    /**
     * Drop the menus cache a rolled back write may have filled with the half it had written.
     *
     * @return void
     */
    public function rolled_back(): void {
        smartmenu::invalidate_shared_cache(\cache::make('theme_boost_union', 'smartmenus'));
    }

    /**
     * Delete a menu and its items through Boost Union's API.
     *
     * @param \stdClass $row The row.
     * @return void
     */
    public function remove(\stdClass $row): void {
        smartmenu::instance((int) $row->id)->delete_menu();
    }
}
