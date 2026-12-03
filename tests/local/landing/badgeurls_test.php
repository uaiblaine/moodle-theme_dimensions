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
 * Theme Dimensions - Tests for the one address per badge picture within a request
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\landing;

use core_course\customfield\course_handler;
use local_unlistedcourses\access;
use local_unlistedcourses\discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\category\criteria;
use theme_dimensions\local\category\population;
use theme_dimensions\local\landingfields;
use theme_dimensions\output\category_card;
use theme_dimensions\output\category_listing;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../category/fixture.php');

/**
 * Tests for badgeurls and the two callers that share through it.
 *
 * The same picture in several courses is named by one address, and only by an address the route serves the reader:
 * a different picture beside it keeps its own, a second reader never gets the first reader's address, and the shells
 * whose listing may hold a course the route refuses do not share at all.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(badgeurls::class)]
#[CoversClass(category_card::class)]
final class badgeurls_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;

    /**
     * Provision the landing page fields and load the theme's library, as the hook callback does.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        require_once($CFG->dirroot . '/theme/dimensions/lib.php');
        $this->resetAfterTest();
        // The picture generator writes through a draft area, which needs a user.
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        discoverability::reset_caches();
        access::reset_caches();
    }

    /**
     * Forget local_unlistedcourses' memos, which are keyed by user and course id.
     *
     * @return void
     */
    protected function tearDown(): void {
        discoverability::reset_caches();
        access::reset_caches();
        parent::tearDown();
    }

    /**
     * A one-pixel PNG of the given red: equal reds are equal bytes, so one content hash.
     *
     * @param int $red The red channel, 0-255.
     * @return string The PNG's bytes.
     */
    private static function png(int $red): string {
        $image = imagecreatetruecolor(1, 1);
        imagefill($image, 0, 0, imagecolorallocate($image, $red, 0, 0));
        ob_start();
        imagepng($image);
        return (string) ob_get_clean();
    }

    /**
     * A course with a landing page model and one badge file.
     *
     * @param string $filename The badge's file name.
     * @param string $bytes The badge's bytes.
     * @param array $record Extra course fields.
     * @return int The course id.
     */
    private function course_with_badge(string $filename, string $bytes, array $record = []): int {
        if (!landingfields::picture_type_available()) {
            $this->markTestSkipped('customfield_picture is not installed or not enabled.');
        }
        $generator = self::getDataGenerator();
        /** @var \core_customfield_generator $customfields */
        $customfields = $generator->get_plugin_generator('core_customfield');
        $course = $generator->create_course($record);
        course_handler::create()->instance_form_save((object) [
            'id' => $course->id,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_COURSE,
        ]);
        $data = $customfields->add_instance_data(
            landingfields::get_field(landingfields::CREST_SHORTNAMES[0]),
            (int) $course->id,
            1
        );
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\course::instance((int) $course->id)->id,
            'component' => 'customfield_picture',
            'filearea' => 'file',
            'itemid' => (int) $data->get('id'),
            'filepath' => '/',
            'filename' => $filename,
        ], $bytes);
        return (int) $course->id;
    }

    /**
     * Whether the badge route serves the current reader the file an address names.
     *
     * @param string $url A badge address as the callback wrote it.
     * @return bool
     */
    private function served(string $url): bool {
        $this->assertSame(1, preg_match('~/theme_dimensions/badge/(\d+)/([0-9a-f]{40})/([^/?]+)$~', $url, $parts), $url);
        access::reset_caches();
        return publicfiles::resolve(
            \core\context\course::instance((int) $parts[1]),
            publicfiles::AREA_BADGE,
            [(int) $parts[1], $parts[2], rawurldecode($parts[3])]
        ) !== null;
    }

    /**
     * One picture in three courses is one address, the first course's, served to the reader; another picture keeps its own.
     *
     * @return void
     */
    public function test_one_picture_in_many_courses_is_one_address(): void {
        $first = $this->course_with_badge('crest.png', self::png(10));
        $second = $this->course_with_badge('same-crest.png', self::png(10));
        $third = $this->course_with_badge('crest-again.png', self::png(10));
        $other = $this->course_with_badge('crest.png', self::png(200));
        $this->setUser(self::getDataGenerator()->create_user());

        $badges = theme_dimensions_course_badges([$first, $second, $third, $other]);

        // Whichever of the three the callback reads first mints it: values_many() promises no order.
        $url = $badges[$first][0]['url'];
        $this->assertSame(1, preg_match('~/theme_dimensions/badge/(\d+)/~', $url, $minter));
        $this->assertContains((int) $minter[1], [$first, $second, $third], 'One of the three courses mints it.');
        $this->assertSame($url, $badges[$second][0]['url'], 'The same bytes reuse the address.');
        $this->assertSame($url, $badges[$third][0]['url'], 'Whatever the file is called.');
        $this->assertSame('same crest', $badges[$second][0]['alt'], 'The alternative text stays the course\'s own.');
        $this->assertStringContainsString(
            '/theme_dimensions/badge/' . $other . '/',
            $badges[$other][0]['url'],
            'Control: other bytes keep their own address.'
        );
        foreach ([$first, $second, $third, $other] as $courseid) {
            $this->assertTrue($this->served($badges[$courseid][0]['url']), "The address drawn for {$courseid} is served.");
        }
    }

    /**
     * A second reader in the same process never gets an address minted from a course only the first may see.
     *
     * The first reader is enrolled in an unlisted course and is handed its address for the shared picture; the second,
     * who may not discover that course, asks for the listed one alone and gets the listed course's own address.
     *
     * @return void
     */
    public function test_a_second_reader_never_gets_the_first_readers_address(): void {
        $unlisted = $this->course_with_badge('crest.png', self::png(10));
        $listed = $this->course_with_badge('crest.png', self::png(10));
        discoverability::set_state($unlisted, discoverability::STATE_UNLISTED);
        $insider = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($insider->id, $unlisted);
        $outsider = self::getDataGenerator()->create_user();

        $this->setUser($insider);
        access::reset_caches();
        // The course read first names the shared address, and the query has no order: seed it with the unlisted one.
        theme_dimensions_course_badges([$unlisted]);
        $first = theme_dimensions_course_badges([$unlisted, $listed]);
        $this->assertStringContainsString(
            '/theme_dimensions/badge/' . $unlisted . '/',
            $first[$listed][0]['url'],
            'Precondition: the listed course shares the unlisted one\'s address for this reader.'
        );

        $this->setUser($outsider);
        access::reset_caches();
        $second = theme_dimensions_course_badges([$listed]);
        $this->assertStringContainsString('/theme_dimensions/badge/' . $listed . '/', $second[$listed][0]['url']);
        $this->assertTrue($this->served($second[$listed][0]['url']), 'The second reader\'s address is served to them.');
        $this->assertFalse($this->served($first[$listed][0]['url']), 'Control: the first reader\'s is refused to them.');
    }

    /**
     * The anonymous shell and a real account share; a visitor or the guest on the logged-in shell do not.
     *
     * @return void
     */
    public function test_only_shells_whose_courses_are_all_served_share(): void {
        $first = $this->course_with_badge('crest.png', self::png(10));
        $second = $this->course_with_badge('crest.png', self::png(10));
        $values = landingfields::values_many([$first, $second], false);

        $this->setUser(null);
        $this->assertTrue(category_card::shares_crests(true), 'The anonymous shell lists public courses alone.');
        $this->assertFalse(category_card::shares_crests(false), 'A visitor on the logged-in shell.');
        $this->setGuestUser();
        $this->assertTrue(category_card::shares_crests(true), 'The guest on the anonymous shell.');
        $this->assertFalse(category_card::shares_crests(false), 'The guest on the logged-in shell.');
        $this->setUser(self::getDataGenerator()->create_user());
        $this->assertTrue(category_card::shares_crests(false), 'A real account.');

        $own = category_card::crests((object) ['id' => $second], $values[$second], false);
        $this->assertStringContainsString('/theme_dimensions/badge/' . $second . '/', $own[0]['url'], 'Not sharing: its own.');
        category_card::crests((object) ['id' => $first], $values[$first], true);
        $shared = category_card::crests((object) ['id' => $second], $values[$second], true);
        $this->assertStringContainsString('/theme_dimensions/badge/' . $first . '/', $shared[0]['url'], 'Sharing: the first.');
    }

    /**
     * Every crest a real account's listing draws is one the badge route serves that reader.
     *
     * The sharing rule rests on it ({@see category_card::shares_crests()}): a course the listing drew and the route
     * refused would lend its dead address to every card carrying the same picture. Each course here has a picture of
     * its own, so each crest names its own course; the tree holds the cases where the listing's gates and the route's
     * could part - a hidden course (enrolled or not), unlisted ones (enrolled or not), a category whose listing the
     * reader may not view (an active, a suspended and no enrolment) - and the listing must draw some of them.
     *
     * @return void
     */
    public function test_every_crest_a_real_accounts_listing_draws_is_served(): void {
        global $CFG, $PAGE;

        $generator = self::getDataGenerator();
        $root = $generator->create_category(['name' => 'Root']);
        $closed = $generator->create_category(['parent' => $root->id, 'name' => 'Closed']);
        assign_capability(
            'moodle/category:viewcourselist',
            CAP_PROHIBIT,
            (int) $CFG->defaultuserroleid,
            \core\context\coursecat::instance((int) $closed->id)->id,
            true
        );
        $courses = [];
        $red = 0;
        $records = [
            'listed' => ['category' => $root->id],
            'hidden' => ['category' => $root->id, 'visible' => 0],
            'hiddenmine' => ['category' => $root->id, 'visible' => 0],
            'unlisted' => ['category' => $root->id],
            'unlistedmine' => ['category' => $root->id],
            'closed' => ['category' => $closed->id],
            'closedmine' => ['category' => $closed->id],
            'closedsuspended' => ['category' => $closed->id],
        ];
        foreach ($records as $label => $record) {
            $courses[$label] = $this->course_with_badge($label . '.png', self::png($red += 20), $record + ['fullname' => $label]);
        }
        discoverability::set_state($courses['unlisted'], discoverability::STATE_UNLISTED);
        discoverability::set_state($courses['unlistedmine'], discoverability::STATE_UNLISTED);
        $student = $generator->create_user();
        foreach (['hiddenmine', 'unlistedmine', 'closedmine'] as $label) {
            $generator->enrol_user($student->id, $courses[$label]);
        }
        $generator->enrol_user($student->id, $courses['closedsuspended'], null, 'manual', 0, 0, ENROL_USER_SUSPENDED);

        $this->become($student);
        $PAGE->set_url('/course/index.php', ['categoryid' => $root->id]);
        $criteria = new criteria((int) $root->id, ['sort' => criteria::SORT_NAME]);
        $category = \core_course_category::get((int) $root->id, MUST_EXIST, true);
        $listing = new category_listing($category, $criteria, population::resolve($criteria), 'cards', '', null, false);
        $context = $listing->export_for_template($PAGE->get_renderer('core'));

        $drawn = [];
        foreach ($context->cards as $card) {
            foreach ($card->badges as $badge) {
                $drawn[(int) $card->id] = $badge['url'];
                $this->assertTrue($this->served($badge['url']), "The crest of {$card->fullname} is served to the reader.");
            }
        }
        $this->assertEqualsCanonicalizing(
            [$courses['listed'], $courses['unlistedmine'], $courses['closedmine']],
            array_keys($drawn),
            'Precondition: the listing draws the three the reader may discover, and no other.'
        );
    }
}
