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
 * Theme Dimensions - Badge pictures through a course backup
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use core_course\customfield\course_handler;
use core_customfield\api;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The badge pictures and the share picture survive a course backup and restore although their fields are visible to nobody.
 *
 * backup_theme_dimensions_plugin carries their rows and annotates their
 * file area itself ({@see landingfields::badge_definitions()} says why). Changes that must
 * make each test fail: dropping the annotation, or dropping the rows; the files come back
 * only when both halves are in the archive.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(landingfields::class)]
final class landingfields_backup_test extends \advanced_testcase {
    /**
     * A hidden badge makes the round trip into the copied course.
     */
    public function test_a_hidden_badge_survives_a_course_copy(): void {
        global $CFG;

        if (!landingfields::picture_type_available()) {
            $this->markTestSkipped('customfield_picture is not installed or not enabled.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();

        /* Precondition: core's picture callbacks annotate files only for fields the acting user
           can view (the handler reads get_visible_fields()), while the data rows travel for
           fields the user can view or edit (can_backup()). With no visible picture field the
           theme's annotation is the only route for the files, and a visible one anywhere would
           register core's own and let this test pass for the wrong reason. */
        foreach (api::get_categories_with_fields('core_course', 'course', 0) as $category) {
            foreach ($category->get_fields() as $field) {
                if ($field->get('type') === landingfields::PICTURE_TYPE) {
                    $visibility = $field->get_configdata_property('visibility');
                    $this->assertEquals(course_handler::NOTVISIBLE, $visibility, $field->get('shortname'));
                }
            }
        }

        $course = self::getDataGenerator()->create_course();
        /** @var \core_customfield_generator $generator */
        $generator = self::getDataGenerator()->get_plugin_generator('core_customfield');
        $data = $generator->add_instance_data(landingfields::get_field(landingfields::SHORTNAME_CREST2), (int) $course->id, 1);
        $file = get_file_storage()->create_file_from_pathname([
            'contextid' => \core\context\course::instance($course->id)->id,
            'component' => 'customfield_picture',
            'filearea' => 'file',
            'itemid' => (int) $data->get('id'),
            'filepath' => '/',
            'filename' => 'crest.png',
        ], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');
        $this->assertCount(1, landingfields::values($course->id)->crests);

        $newcourseid = $this->restore_course($this->backup_course($course), $course, '_copy');

        $badges = landingfields::values($newcourseid)->crests;
        $this->assertCount(1, $badges);
        $this->assertSame($file->get_contenthash(), $badges[0]->get_contenthash());
        $this->assertSame('crest.png', $badges[0]->get_filename());
        // The copy holds its own file, in its own context, not a pointer to the original.
        $this->assertNotEquals($file->get_contextid(), $badges[0]->get_contextid());
    }

    /**
     * The hidden share picture makes the same round trip, beside a badge, each onto its own field.
     *
     * Its row travels with the badges' (one "picture" element each in the archive), and it is
     * mapped by its own shortname: restored onto the badge's field it would come back as a fifth
     * tile of the grid and no share picture at all.
     */
    public function test_a_hidden_share_picture_survives_a_course_copy(): void {
        global $CFG;

        if (!landingfields::picture_type_available()) {
            $this->markTestSkipped('customfield_picture is not installed or not enabled.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();

        $course = self::getDataGenerator()->create_course();
        /** @var \core_customfield_generator $generator */
        $generator = self::getDataGenerator()->get_plugin_generator('core_customfield');
        $context = \core\context\course::instance($course->id);
        $files = [];
        $uploads = [landingfields::SHORTNAME_SHAREIMAGE => 'partilha.png', landingfields::SHORTNAME_CREST1 => 'crest.png'];
        foreach ($uploads as $shortname => $filename) {
            $data = $generator->add_instance_data(landingfields::get_field($shortname), (int) $course->id, 1);
            $files[$shortname] = get_file_storage()->create_file_from_pathname([
                'contextid' => $context->id,
                'component' => 'customfield_picture',
                'filearea' => 'file',
                'itemid' => (int) $data->get('id'),
                'filepath' => '/',
                'filename' => $filename,
            ], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');
        }
        $this->assertSame('partilha.png', landingfields::share_picture($course->id)?->get_filename(), 'Precondition.');

        $newcourseid = $this->restore_course($this->backup_course($course), $course, '_copy');

        $share = landingfields::share_picture($newcourseid);
        $this->assertNotNull($share, 'The share picture came back.');
        $this->assertSame('partilha.png', $share->get_filename());
        $this->assertSame($files[landingfields::SHORTNAME_SHAREIMAGE]->get_contenthash(), $share->get_contenthash());
        $this->assertNotEquals($context->id, $share->get_contextid(), 'In the copy, not a pointer to the original.');
        $this->assertSame(
            ['crest.png'],
            array_map(fn($f) => $f->get_filename(), landingfields::badges($newcourseid)),
            'And the badge came back onto its own field, alone in the grid.'
        );
    }

    /**
     * A locked badge is restored only by somebody who may change locked fields, as core restores its value.
     *
     * The target course already holds a row for the badge (an earlier picture, or an emptied one), and the restore
     * overwrites the course, so core's own rule for that row is the field's editability alone: a teacher without
     * moodle/course:changelockedcustomfields gets no file onto it; a manager, who holds it, does.
     */
    public function test_a_locked_badge_is_restored_only_by_who_may_edit_it(): void {
        $this->provision();
        $this->lock(landingfields::SHORTNAME_CREST1);
        $source = $this->course_with_picture(landingfields::SHORTNAME_CREST1, 'crest.png');
        $generator = self::getDataGenerator();

        $teacher = $generator->create_user();
        $refused = $generator->create_course();
        $refusedrow = $this->picture_row(landingfields::SHORTNAME_CREST1, (int) $refused->id);
        // At the category: a restore over the course removes the course's own role assignments as it goes.
        role_assign($this->role_id('editingteacher'), $teacher->id, \core\context\coursecat::instance($refused->category)->id);
        $context = \core\context\course::instance($refused->id);
        $this->assertTrue(has_capability('moodle/restore:restorecourse', $context, $teacher), 'Precondition: may restore.');
        $this->assertFalse(has_capability('moodle/course:changelockedcustomfields', $context, $teacher), 'Precondition.');

        $backupid = $this->backup_course($source);
        $this->setUser($teacher);
        $this->restore_into($backupid, (int) $refused->id, \backup::TARGET_EXISTING_DELETING);
        $this->assertTrue(has_capability('moodle/restore:restorecourse', $context), 'The teacher kept the right to restore.');
        $this->setAdminUser();
        $this->assertSame([], $this->filenames($refusedrow, (int) $refused->id), 'No file onto the locked field.');

        $manager = $generator->create_user();
        $accepted = $generator->create_course();
        $acceptedrow = $this->picture_row(landingfields::SHORTNAME_CREST1, (int) $accepted->id);
        role_assign($this->role_id('manager'), $manager->id, \core\context\coursecat::instance($accepted->category)->id);

        $backupid = $this->backup_course($source);
        $this->setUser($manager);
        $this->restore_into($backupid, (int) $accepted->id, \backup::TARGET_EXISTING_DELETING);
        $this->assertTrue(has_capability('moodle/course:changelockedcustomfields', \core\context\course::instance($accepted->id)));
        $this->setAdminUser();
        $this->assertSame(['crest.png'], $this->filenames($acceptedrow, (int) $accepted->id), 'The control: a manager may.');
    }

    /**
     * Restoring into an existing course keeps a badge it already held, as core keeps the value of a row it held.
     *
     * Adding into a course with the badge's row leaves that row's file alone; adding into one without the row, and
     * overwriting one with it, bring the archived file, so the refusal is about the row held before, not the target.
     */
    public function test_an_adding_restore_keeps_a_badge_the_course_held(): void {
        $this->provision();
        $source = $this->course_with_picture(landingfields::SHORTNAME_CREST2, 'crest.png');

        $held = $this->course_with_picture(landingfields::SHORTNAME_CREST2, 'old.png');
        $heldrow = $this->picture_row(landingfields::SHORTNAME_CREST2, (int) $held->id);
        $this->restore_into($this->backup_course($source), (int) $held->id, \backup::TARGET_EXISTING_ADDING);
        $this->assertSame(['old.png'], $this->filenames($heldrow, (int) $held->id), 'The badge the course held stays alone.');

        $empty = self::getDataGenerator()->create_course();
        $this->restore_into($this->backup_course($source), (int) $empty->id, \backup::TARGET_EXISTING_ADDING);
        $emptyrow = $this->picture_row(landingfields::SHORTNAME_CREST2, (int) $empty->id);
        $this->assertSame(['crest.png'], $this->filenames($emptyrow, (int) $empty->id), 'Control: a course without the row.');

        $overwritten = $this->course_with_picture(landingfields::SHORTNAME_CREST2, 'old.png');
        $overwrittenrow = $this->picture_row(landingfields::SHORTNAME_CREST2, (int) $overwritten->id);
        $this->restore_into($this->backup_course($source), (int) $overwritten->id, \backup::TARGET_EXISTING_DELETING);
        $this->assertContains(
            'crest.png',
            $this->filenames($overwrittenrow, (int) $overwritten->id),
            'Control: a deleting restore overwrites the row, as core does.'
        );
    }

    /**
     * The archive carries the files of the theme's own picture rows the acting user may back up, and nothing else.
     *
     * A picture field outside the theme's list, hidden like the theme's, has no route into the archive through the
     * theme (core's own callbacks skip a field nobody can view); a locked badge, which a teacher may neither view nor
     * edit, stays out of the teacher's archive and is in the administrator's.
     */
    public function test_the_archive_holds_only_the_theme_pictures_the_user_may_back_up(): void {
        global $CFG;

        $this->provision();
        $this->lock(landingfields::SHORTNAME_CREST1);
        $course = $this->course_with_picture(landingfields::SHORTNAME_CREST1, 'crest.png');

        /** @var \core_customfield_generator $generator */
        $generator = self::getDataGenerator()->get_plugin_generator('core_customfield');
        $category = $generator->create_category(['component' => 'core_course', 'area' => 'course']);
        $other = $generator->create_field([
            'categoryid' => $category->get('id'),
            'type' => landingfields::PICTURE_TYPE,
            'shortname' => 'notthethemes',
            'configdata' => ['visibility' => course_handler::NOTVISIBLE, 'locked' => 0],
        ]);
        course_handler::reset_caches();
        $data = $generator->add_instance_data($other, (int) $course->id, 1);
        get_file_storage()->create_file_from_pathname([
            'contextid' => \core\context\course::instance($course->id)->id,
            'component' => 'customfield_picture',
            'filearea' => 'file',
            'itemid' => (int) $data->get('id'),
            'filepath' => '/',
            'filename' => 'other.png',
        ], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');

        $files = $this->archived_files($this->backup_course($course));
        $this->assertContains('crest.png', $files, 'Control: the administrator\'s archive holds the badge.');
        $this->assertNotContains('other.png', $files, 'Another field\'s picture is not the theme\'s to carry.');

        $teacher = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->setUser($teacher);
        course_handler::reset_caches();
        $files = $this->archived_files($this->backup_course($course));
        $this->assertNotContains('crest.png', $files, 'A field the teacher may neither view nor edit stays out.');
    }

    /**
     * Provision the theme's fields as the administrator, or skip without the picture type.
     *
     * @return void
     */
    private function provision(): void {
        if (!landingfields::picture_type_available()) {
            $this->markTestSkipped('customfield_picture is not installed or not enabled.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
    }

    /**
     * Lock one of the theme's fields, as an administrator does on the course custom fields page.
     *
     * @param string $shortname The field.
     * @return void
     */
    private function lock(string $shortname): void {
        global $DB;

        $field = landingfields::get_field($shortname);
        $config = (array) $field->get('configdata');
        $config['locked'] = 1;
        $DB->set_field('customfield_field', 'configdata', json_encode($config), ['id' => $field->get('id')]);
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        $this->assertTrue((bool) landingfields::get_field($shortname)->get_configdata_property('locked'), 'Precondition.');
    }

    /**
     * A new course holding one picture of the theme's fields.
     *
     * @param string $shortname The field.
     * @param string $filename The picture's file name.
     * @return \stdClass The course.
     */
    private function course_with_picture(string $shortname, string $filename): \stdClass {
        global $CFG;

        $course = self::getDataGenerator()->create_course();
        /** @var \core_customfield_generator $generator */
        $generator = self::getDataGenerator()->get_plugin_generator('core_customfield');
        $data = $generator->add_instance_data(landingfields::get_field($shortname), (int) $course->id, 1);
        get_file_storage()->create_file_from_pathname([
            'contextid' => \core\context\course::instance($course->id)->id,
            'component' => 'customfield_picture',
            'filearea' => 'file',
            'itemid' => (int) $data->get('id'),
            'filepath' => '/',
            'filename' => $filename,
        ], $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');
        return $course;
    }

    /**
     * The id of a course's row of one of the theme's fields, created empty when the course has none.
     *
     * @param string $shortname The field.
     * @param int $courseid The course.
     * @return int The data row id.
     */
    private function picture_row(string $shortname, int $courseid): int {
        global $DB;

        $fieldid = (int) landingfields::get_field($shortname)->get('id');
        $id = $DB->get_field('customfield_data', 'id', ['fieldid' => $fieldid, 'instanceid' => $courseid]);
        if ($id) {
            return (int) $id;
        }
        /** @var \core_customfield_generator $generator */
        $generator = self::getDataGenerator()->get_plugin_generator('core_customfield');
        return (int) $generator->add_instance_data(landingfields::get_field($shortname), $courseid, 1)->get('id');
    }

    /**
     * The names of the files of one picture row.
     *
     * @param int $dataid The data row id.
     * @param int $courseid Its course.
     * @return string[] Sorted.
     */
    private function filenames(int $dataid, int $courseid): array {
        $files = get_file_storage()->get_area_files(
            \core\context\course::instance($courseid)->id,
            'customfield_picture',
            'file',
            $dataid,
            'filename',
            false
        );
        return array_values(array_map(static fn(\stored_file $file): string => $file->get_filename(), $files));
    }

    /**
     * The file names an unzipped archive lists in its files.xml.
     *
     * @param string $backupid The backup id.
     * @return string[]
     */
    private function archived_files(string $backupid): array {
        global $CFG;

        $xml = simplexml_load_file($CFG->tempdir . '/backup/' . $backupid . '/files.xml');
        $names = [];
        foreach ($xml->file as $file) {
            if ((string) $file->component === 'customfield_picture') {
                $names[] = (string) $file->filename;
            }
        }
        return $names;
    }

    /**
     * Restore a backup into an existing course, as the current user, over its configuration.
     *
     * "Overwrite course configuration" on: without it core restores neither the course's custom fields nor any
     * theme part on an existing course (restore_course_task::build()), and a refusal would hold for that reason.
     *
     * @param string $backupid Backup id.
     * @param int $courseid The target course.
     * @param int $target One of the backup::TARGET_EXISTING_* constants.
     * @return void
     */
    private function restore_into(string $backupid, int $courseid, int $target): void {
        global $USER, $CFG;

        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $rc = new \restore_controller($backupid, $courseid, \backup::INTERACTIVE_NO, \backup::MODE_GENERAL, $USER->id, $target);
        $overwrite = $rc->get_plan()->get_setting('overwrite_conf');
        $overwrite->set_value(true);
        $this->assertTrue((bool) $overwrite->get_value(), 'Precondition: the course configuration is restored.');
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
    }

    /**
     * Look up a role id by shortname.
     *
     * @param string $shortname The role shortname.
     * @return int The role id.
     */
    private function role_id(string $shortname): int {
        global $DB;

        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * Back a course up to the (unzipped) backup temp directory.
     *
     * @param \stdClass $course Course object to back up.
     * @return string Backup id.
     */
    private function backup_course(\stdClass $course): string {
        global $USER, $CFG;

        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        $CFG->backup_file_logger_level = \backup::LOG_NONE;

        // MODE_IMPORT leaves the archive as a directory, which the restore below reads directly.
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        return $backupid;
    }

    /**
     * Restore a backup into a new course.
     *
     * @param string $backupid Backup id.
     * @param \stdClass $course Original course object.
     * @param string $suffix Suffix added to the original names.
     * @return int New course id.
     */
    private function restore_course(string $backupid, \stdClass $course, string $suffix): int {
        global $USER, $CFG;

        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $newcourseid = \restore_dbops::create_new_course(
            $course->fullname . $suffix,
            $course->shortname . $suffix,
            $course->category,
        );
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE,
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        return $newcourseid;
    }
}
