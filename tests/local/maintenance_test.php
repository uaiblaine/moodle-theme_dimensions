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
 * Theme Dimensions - Tests for the maintenance mode at the theme's own doors
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use core\router\route;
use core_course\customfield\course_handler;
use local_unlistedcourses\category_discoverability;
use local_unlistedcourses\discoverability;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\calendar\page as calendarpage;
use theme_dimensions\local\calendar\visitor;
use theme_dimensions\local\category\branding;
use theme_dimensions\local\category\request as categoryrequest;
use theme_dimensions\local\landing\publicfiles;
use theme_dimensions\local\landing\request as landingrequest;
use theme_dimensions\output\category_hero;
use theme_dimensions\output\landing_hero;
use theme_dimensions\output\opengraph;

/**
 * What the theme's anonymous doors do while the site is in maintenance, and that there is no other such door.
 *
 * The refusals of the two services are in their own tests, beside every other refusal of theirs:
 * get_public_category_rows_test and calendar_public_test.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(maintenance::class)]
#[CoversClass(landingrequest::class)]
#[CoversClass(categoryrequest::class)]
#[CoversClass(calendarpage::class)]
#[CoversClass(publicfiles::class)]
#[CoversClass(branding::class)]
final class maintenance_test extends \advanced_testcase {
    /** @var string A picture core takes for one: a PNG of one pixel. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    /** @var array Every door of the theme that lets in somebody who never met require_login(), and the file where it asks. */
    private const DOORS = [
        'script calendar.php' => 'classes/local/calendar/page.php',
        'script category.php' => 'classes/local/category/request.php',
        'script landing.php' => 'classes/local/landing/request.php',
        'route calendar::view' => 'classes/local/calendar/page.php',
        'route calendar_public::half' => 'classes/route/controller/calendar_public.php',
        'route category::view' => 'classes/local/category/request.php',
        'route landing::view' => 'classes/local/landing/request.php',
        'service theme_dimensions_get_public_category_rows' => 'classes/external/get_public_category_rows.php',
        'files branding' => 'classes/local/category/branding.php',
        'files publicfiles' => 'classes/local/landing/publicfiles.php',
    ];

    /** @var \stdClass A public course with a page of its own. */
    private \stdClass $course;

    /** @var int A public category. */
    private int $categoryid;

    /**
     * A site with a public course, a public category and the public calendar.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $CFG->routerconfigured = false;
        \core\di::reset_container();
        $_SERVER['SERVER_PROTOCOL'] ??= 'HTTP/1.1';
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        $this->categoryid = (int) self::getDataGenerator()->create_category()->id;
        $this->course = self::getDataGenerator()->create_course(['category' => $this->categoryid]);
        course_handler::create()->instance_form_save((object) [
            'id' => $this->course->id,
            'customfield_' . landingfields::SHORTNAME_MODEL => landingfields::MODEL_COURSE,
        ]);
        $adminid = (int) get_admin()->id;
        category_discoverability::set_state($this->categoryid, category_discoverability::STATE_PUBLIC, $adminid);
        discoverability::set_state((int) $this->course->id, discoverability::STATE_PUBLIC, $adminid);
        set_config(visitor::SETTING, '1', 'theme_dimensions');
    }

    /**
     * Leave nothing the pages arm for the next test.
     */
    protected function tearDown(): void {
        opengraph::set(null);
        landing_hero::reset();
        category_hero::reset();
        \core\di::reset_container();
        parent::tearDown();
    }

    /**
     * Who asks, with a new page and nothing remembered.
     *
     * @param string $who visitor, guest, account or administrator.
     */
    private function become(string $who): void {
        global $PAGE;
        $this->setUser(match ($who) {
            'visitor' => null,
            'guest' => guest_user(),
            'account' => self::getDataGenerator()->create_user(),
            'administrator' => get_admin(),
        });
        discoverability::reset_caches();
        category_discoverability::reset_caches();
        \local_unlistedcourses\access::reset_caches();
        \local_unlistedcourses\category_access::reset_caches();
        $PAGE = new \moodle_page();
    }

    /**
     * What a page answers: "page", "redirect" or the layout of what core printed instead.
     *
     * @param \Closure $ask Asks for the page.
     * @return string
     */
    private function answer(\Closure $ask): string {
        global $OUTPUT, $PAGE;
        $kept = $OUTPUT;
        // Core's message ends the process once it is printed: its header is where it is caught.
        $OUTPUT = new class {
            /**
             * Stops at the header.
             */
            public function header(): never {
                throw new \LogicException('printed');
            }
        };
        // The test run has printed already, so core's status lines find the headers sent.
        set_error_handler(fn(int $level, string $text): bool => str_contains($text, 'headers already sent'), E_WARNING);
        try {
            return $ask()->redirect === null ? 'page' : 'redirect';
        } catch (\LogicException $printed) {
            return "{$printed->getMessage()}: {$PAGE->pagelayout}";
        } finally {
            restore_error_handler();
            $OUTPUT = $kept;
        }
    }

    /**
     * The public pages and who meets them without require_login().
     *
     * @return array
     */
    public static function pages(): array {
        return [
            'landing page, visitor' => ['landing', 'visitor'],
            'landing page, guest' => ['landing', 'guest'],
            'guest entry, visitor' => ['guestentry', 'visitor'],
            'category, visitor' => ['category', 'visitor'],
            'calendar, visitor' => ['calendar', 'visitor'],
        ];
    }

    /**
     * A public page prints core's message while the site is in maintenance, and its own content otherwise.
     *
     * @param string $page The page.
     * @param string $who Who asks.
     */
    #[DataProvider('pages')]
    public function test_a_public_page_in_maintenance(string $page, string $who): void {
        set_config('autologinguests', 1);
        $ask = fn(): object => match ($page) {
            'landing' => landingrequest::handle((int) $this->course->id),
            'guestentry' => landingrequest::handle((int) $this->course->id, true),
            'category' => categoryrequest::handle($this->categoryid),
            'calendar' => calendarpage::handle(),
        };
        set_config('maintenance_enabled', 1);
        $this->become($who);
        $this->assertSame('printed: maintenance', $this->answer($ask));
        set_config('maintenance_enabled', 0);
        $this->become($who);
        $this->assertSame('page', $this->answer($ask), 'The control: the same request, out of maintenance.');
    }

    /**
     * In maintenance the landing page opens for whoever may work under it, and to an account that may not core says so itself.
     */
    public function test_who_works_under_maintenance_goes_on(): void {
        $ask = fn(): object => landingrequest::handle((int) $this->course->id);
        set_config('maintenance_enabled', 1);
        $this->become('administrator');
        $this->assertSame('page', $this->answer($ask));
        $this->become('account');
        $this->assertSame('printed: maintenance', $this->answer($ask));
    }

    /**
     * No file of a public course or category is served in maintenance but to whoever may work under it.
     */
    public function test_the_files_in_maintenance(): void {
        $store = fn(\core\context $context, string $component, string $area): \stored_file
            => get_file_storage()->create_file_from_string([
                'contextid' => $context->id, 'component' => $component, 'filearea' => $area,
                'itemid' => 0, 'filepath' => '/', 'filename' => 'picture.png',
            ], base64_decode(self::PNG));
        $coursecontext = \core\context\course::instance($this->course->id);
        $categorycontext = \core\context\coursecat::instance($this->categoryid);
        $ofcourse = $store($coursecontext, 'course', 'overviewfiles');
        $ofcategory = $store($categorycontext, branding::COMPONENT, branding::AREA_HERO);
        $served = fn(): array => [
            publicfiles::resolve(
                $coursecontext,
                publicfiles::AREA_HERO,
                [(string) $this->course->id, $ofcourse->get_contenthash(), 'picture.png']
            ) !== null,
            branding::resolve(
                $categorycontext,
                [(string) $this->categoryid, $ofcategory->get_contenthash(), 'picture.png']
            ) !== null,
        ];
        foreach (['visitor' => false, 'guest' => false, 'account' => false, 'administrator' => true] as $who => $isserved) {
            $this->become($who);
            set_config('maintenance_enabled', 1);
            $this->assertSame([$isserved, $isserved], $served(), $who);
            set_config('maintenance_enabled', 0);
            $this->assertSame([true, true], $served(), "The control: {$who}, out of maintenance.");
        }
    }

    /**
     * The list of doors is the tree's: a new door for somebody who is not logged in says here what it does in maintenance.
     */
    public function test_every_anonymous_door_is_listed(): void {
        $root = dirname(__DIR__, 2);
        $found = [];
        foreach (glob("{$root}/*.php") as $file) {
            // Core's own sniff makes a script that calls no require_login() say so.
            $isscript = basename($file) !== 'config.php';
            if ($isscript && str_contains(file_get_contents($file), 'phpcs:disable moodle.Files.RequireLogin.Missing')) {
                $found[] = 'script ' . basename($file);
            }
        }
        foreach (glob("{$root}/classes/route/controller/*.php") as $file) {
            $name = basename($file, '.php');
            $class = new \ReflectionClass("theme_dimensions\\route\\controller\\{$name}");
            foreach ($class->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes(route::class) as $attribute) {
                    if (!isset($attribute->getArguments()['requirelogin'])) {
                        $found[] = "route {$name}::{$method->getName()}";
                    }
                }
            }
        }
        $functions = [];
        require("{$root}/db/services.php");
        foreach ($functions as $name => $function) {
            if (($function['loginrequired'] ?? true) === false) {
                $found[] = "service {$name}";
            }
        }
        // The classes the file callback hands a request to. Its third branch is a picture of the theme's own settings, which core
        // serves to anybody, as it does the logo of its maintenance page.
        preg_match_all('~(\w+)::serve\(~', file_get_contents("{$root}/lib.php"), $matches);
        foreach (array_unique($matches[1]) as $class) {
            $found[] = "files {$class}";
        }
        $this->assertEqualsCanonicalizing(array_keys(self::DOORS), $found);
        foreach (self::DOORS as $door => $file) {
            $this->assertMatchesRegularExpression(
                '~\bmaintenance::(is_closed|require_open)\(~',
                file_get_contents("{$root}/{$file}"),
                $door
            );
        }
    }
}
