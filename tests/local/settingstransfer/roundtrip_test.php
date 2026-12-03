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
 * Theme Dimensions - The settings export and import round trip over every setting of both themes
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\settingstransfer;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Every setting the admin tree holds for the two themes survives an export and an import through its own write.
 *
 * The settings are enumerated from the tree, never listed, so a setting class a new release adds is covered the day
 * it appears: its stored value must go back through its own write_setting() unchanged, or the class needs a rule in
 * catalogue::form_value().
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(catalogue::class)]
#[CoversClass(exporter::class)]
#[CoversClass(applier::class)]
#[CoversClass(plan::class)]
final class roundtrip_test extends \advanced_testcase {
    /**
     * Export, change every stored value behind the tree's back, import: every value is the exported one again.
     *
     * @return void
     */
    public function test_every_setting_of_both_themes_round_trips(): void {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        admin_get_root(true);

        $catalogue = catalogue::for_user();
        $document = exporter::document($catalogue, format::COMPONENTS);
        $exported = [];
        foreach ($document['components'] as $component => $part) {
            foreach ($part['settings'] as $name => $value) {
                $exported[$component . '/' . $name] = $value;
            }
        }
        $this->assertGreaterThan(300, count($exported), 'Both themes export their settings.');
        $this->assertArrayHasKey('theme_dimensions/planscardlayout', $exported);
        $this->assertArrayHasKey('theme_boost_union/footnote', $exported);

        $classes = [];
        foreach ($catalogue->entries() as $key => $entry) {
            $classes[get_class($entry['setting'])] = true;
            if ($entry['files']) {
                $this->assertArrayHasKey($key, $document['files'], "{$key} is exported by its files.");
                $this->assertArrayNotHasKey($key, $exported, "{$key} is not exported as a value.");
                continue;
            }
            $this->assertArrayHasKey($key, $exported, "{$key} is exported.");
        }
        $this->assertGreaterThanOrEqual(10, count($classes), 'The tree holds the setting classes of both themes.');

        foreach ($exported as $key => $value) {
            [$component, $name] = explode('/', $key, 2);
            set_config($name, $value === '' ? '0' : '', $component);
        }

        $_POST['sesskey'] = sesskey();
        $itemid = random_int(1, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance((int) get_admin()->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => 'settings.json',
        ], format::encode($document));
        $source = source::draft($itemid);
        admin_get_root(true);
        $plan = applier::preview($source);
        $this->assertSame(array_keys($exported), array_values(array_intersect(array_keys($exported), $plan->changes())));

        // Core's multicheckbox answers success and writes nothing while it has no choices (the offered looks on a
        // site without a flavour): the value set behind the tree's back stays, and the read-back reports it.
        $unwritable = [];
        foreach ($catalogue->entries() as $key => $entry) {
            $setting = $entry['setting'];
            if ($setting instanceof \admin_setting_configmulticheckbox && (!$setting->load_choices() || !$setting->choices)) {
                $unwritable[$key] = get_string('settingstransfer_reason_readback', 'theme_dimensions');
            }
        }
        $this->assertArrayHasKey('theme_dimensions/selectableflavours', $unwritable, 'Control: the case is on this site.');

        $result = applier::apply($source, $plan->changes());
        $failed = array_filter($result->rows, fn($row) => $row['outcome'] !== 'applied');
        $this->assertSame($unwritable, array_map(fn($row) => $row['reason'], $failed), 'Every other setting was written.');
        foreach ($exported as $key => $value) {
            if (isset($unwritable[$key])) {
                continue;
            }
            [$component, $name] = explode('/', $key, 2);
            $this->assertSame($value, (string) get_config($component, $name), "{$key} is the exported value again.");
        }
    }
}
