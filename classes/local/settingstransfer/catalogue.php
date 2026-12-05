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
 * Theme Dimensions - The settings a transfer may move, read from the admin tree
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use core_admin\setting;
use core_admin\setting\setting\configcheckbox;
use core_admin\setting\setting\configduration;
use core_admin\setting\setting\configempty;
use core_admin\setting\setting\configmulticheckbox;
use core_admin\setting\setting\configmultiselect;
use core_admin\setting\setting\configpasswordunmask;
use core_admin\setting\setting\configselect;
use core_admin\setting\setting\configtext;
use core_admin\setting\setting\configtextarea;
use core_admin\setting\setting\description;
use core_admin\setting\setting\encryptedpassword;
use core_admin\setting\setting\heading;

/**
 * The allowlist of a transfer: every setting of the two themes on a page of Boost Union's settings category.
 *
 * A key is a setting of this site only when an admin_setting with that plugin and name sits on a page of the
 * `theme_boost_union` category (the Dimensions page included) and is not a heading, a description, an empty setting
 * or a password. A stored file setting is an entry marked `files`: it moves by its files ({@see filesetting}).
 * Whether the user may write it is the page's own check_access(), the rule of saving that page; the applier asks
 * core's admin_find_write_settings() again at write time.
 *
 * The values are the stored strings (config_read()), and form_value() turns one back into the data the setting's own
 * write_setting() takes from its form, which is where the classes differ.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class catalogue {
    /** @var string The admin category whose pages hold the settings. */
    public const CATEGORY = 'theme_boost_union';

    /** @var array The setting classes never transferred: no value, or a secret. */
    private const EXCLUDED = [
        heading::class,
        description::class,
        configempty::class,
        configpasswordunmask::class,
        encryptedpassword::class,
    ];

    /** @var array The entries by 'component/name'. */
    private array $entries = [];

    /**
     * Read the allowlist from an admin tree.
     *
     * @param \admin_root $root The tree, as the current user's request built it.
     */
    public function __construct(\admin_root $root) {
        $category = $root->locate(self::CATEGORY);
        if ($category instanceof \admin_category) {
            $this->walk($category);
        }
    }

    /**
     * The allowlist of the current user's admin tree.
     *
     * @return self The catalogue.
     */
    public static function for_user(): self {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        return new self(admin_get_root());
    }

    /**
     * Collect the settings of every page under a category.
     *
     * A tabbed page (Boost's and Boost Union's) holds every tab's settings in its own list, which is the list core's
     * finder reads; the tab only names the group a setting is shown under.
     *
     * @param \admin_category $category The category.
     * @return void
     */
    private function walk(\admin_category $category): void {
        foreach ($category->children as $child) {
            if ($child instanceof \admin_category) {
                $this->walk($child);
                continue;
            }
            if (!$child instanceof \admin_settingpage) {
                continue;
            }
            $groups = [];
            $tabs = [];
            if (method_exists($child, 'get_tabs')) {
                foreach ($child->get_tabs() as $tab) {
                    if ($tab instanceof \admin_settingpage) {
                        foreach ($tab->settings as $setting) {
                            $groups[$setting->name] = (string) $tab->visiblename;
                            $tabs[$setting->name] = (string) $tab->name;
                        }
                    }
                }
            }
            $allowed = $child->check_access();
            foreach ($child->settings as $setting) {
                if (!self::exportable($setting)) {
                    continue;
                }
                $key = $setting->plugin . '/' . $setting->name;
                if (isset($this->entries[$key])) {
                    continue;
                }
                $group = (string) $child->visiblename;
                if (isset($groups[$setting->name])) {
                    $group .= ': ' . $groups[$setting->name];
                }
                $this->entries[$key] = [
                    'key' => $key,
                    'component' => $setting->plugin,
                    'name' => $setting->name,
                    'title' => (string) $setting->visiblename,
                    'group' => $group,
                    'section' => (string) $child->name,
                    'tab' => $tabs[$setting->name] ?? '',
                    'setting' => $setting,
                    'allowed' => $allowed,
                    'code' => $setting instanceof configtextarea || filesetting::carries_code($setting),
                    'files' => filesetting::is($setting),
                ];
            }
        }
    }

    /**
     * Whether a setting may move at all: one of the two themes', saved by its page, and holding a value of its own.
     *
     * @param setting $setting The setting.
     * @return bool
     */
    public static function exportable(setting $setting): bool {
        if (!in_array($setting->plugin, format::COMPONENTS, true) || $setting->nosave) {
            return false;
        }
        foreach (self::EXCLUDED as $class) {
            if ($setting instanceof $class) {
                return false;
            }
        }
        return true;
    }

    /**
     * Every entry, by 'component/name': key, component, name, title, group, section (the page's name, for
     * admin/settings.php), tab (the name of the page's tab holding it, or ''), setting, allowed, code, files.
     *
     * @return array The entries.
     */
    public function entries(): array {
        return $this->entries;
    }

    /**
     * One entry.
     *
     * @param string $key 'component/name'.
     * @return array|null The entry, or null when the key is not a setting of this site.
     */
    public function entry(string $key): ?array {
        return $this->entries[$key] ?? null;
    }

    /**
     * The stored value of a setting, as its own config_read() reads it.
     *
     * @param setting $setting The setting.
     * @return string|null The stored string, or null when nothing is stored.
     */
    public static function stored(setting $setting): ?string {
        $value = $setting->config_read($setting->name);
        return $value === null ? null : (string) $value;
    }

    /**
     * The data a setting's write_setting() takes from its form, for a stored value.
     *
     * Most settings post their stored string. A multi-select posts its values as a list and a set of check boxes posts
     * one entry per ticked key (both store a comma-separated list), and a duration posts a number and a unit (it stores
     * seconds, so the unit is one second). Boost Union's date and time setting takes the stored timestamp as it is.
     *
     * @param setting $setting The setting.
     * @param string $stored The stored value to write.
     * @return mixed The form's data.
     */
    public static function form_value(setting $setting, string $stored) {
        if ($setting instanceof configmulticheckbox) {
            $data = [];
            foreach ($stored === '' ? [] : explode(',', $stored) as $key) {
                $data[$key] = 1;
            }
            return $data;
        }
        if ($setting instanceof configmultiselect) {
            return $stored === '' ? [] : explode(',', $stored);
        }
        if ($setting instanceof configduration) {
            return ['v' => (int) $stored, 'u' => 1];
        }
        return $stored;
    }

    /**
     * Why a value cannot be written to a setting, judged before any write, or '' when nothing is known against it.
     *
     * Choices, the check box's two values, numbers, the value cap, and the setting's own public validate() where it
     * has one (text, text area, HTML editor, SCSS, Boost Union's URL). A setting whose validation is not public (the
     * colour picker's) is judged by its write and by the read back after it.
     *
     * @param setting $setting The setting.
     * @param mixed $value The value of the file.
     * @return string The reason, or ''.
     */
    public static function problem(setting $setting, $value): string {
        if ($value === null) {
            return get_string('settingstransfer_reason_novalue', 'theme_dimensions');
        }
        if (!is_string($value)) {
            return get_string('settingstransfer_reason_notastring', 'theme_dimensions');
        }
        if (strlen($value) > format::MAX_VALUE) {
            return get_string('settingstransfer_reason_toolong', 'theme_dimensions', display_size(format::MAX_VALUE));
        }
        $notachoice = get_string('settingstransfer_reason_notachoice', 'theme_dimensions');
        if ($setting instanceof configmulticheckbox || $setting instanceof configmultiselect) {
            $setting->load_choices();
            $choices = is_array($setting->choices) ? $setting->choices : [];
            foreach ($value === '' ? [] : explode(',', $value) as $key) {
                if (!array_key_exists($key, $choices)) {
                    return $notachoice;
                }
            }
            return '';
        }
        if ($setting instanceof configselect) {
            $setting->load_choices();
            if (!is_array($setting->choices) || !array_key_exists($value, $setting->choices)) {
                return $notachoice;
            }
            return '';
        }
        if ($setting instanceof configcheckbox) {
            return in_array($value, [(string) $setting->yes, (string) $setting->no], true) ? '' : $notachoice;
        }
        if ($setting instanceof configduration || $setting instanceof \theme_boost_union\admin_setting_configdatetime) {
            return ctype_digit($value) ? '' : get_string('settingstransfer_reason_notanumber', 'theme_dimensions');
        }
        if ($setting instanceof configtext) {
            $valid = $setting->validate($value);
            return $valid === true ? '' : (string) $valid;
        }
        return '';
    }

    /**
     * The version of an installed component.
     *
     * @param string $component The component.
     * @return int|null The version, or null when the component is not installed.
     */
    public static function installed(string $component): ?int {
        if (!in_array($component, format::COMPONENTS, true)) {
            return null;
        }
        $version = get_config($component, 'version');
        return $version === false ? null : (int) $version;
    }
}
