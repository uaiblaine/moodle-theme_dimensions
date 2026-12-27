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
 * Theme Dimensions - The HTML of the landing page, compared with the copies in tests/fixtures/landing
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core_course\customfield\course_handler;
use local_unlistedcourses\access;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\landing\method;
use theme_dimensions\local\landing\resolution;
use theme_dimensions\local\landingfields;

/**
 * The page of a course, an event and a trail, state by state, is the HTML it was when each copy was taken.
 *
 * The page's card and bar are partials that the page of a selection draws too, so a change made for one page is seen here
 * on the others. Runs of white space count as one, and what differs from site to site (addresses, ids, the session key) is
 * masked. When a change of the markup is meant, take the copies again: run this file with DIMENSIONS_LANDING_COPIES naming
 * a directory to write them to, and review their diff.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(landing_page::class)]
#[CoversClass(landing_hero::class)]
final class landing_html_test extends \advanced_testcase {
    /** @var int A deadline, a start or an end no test run reaches: 1 March 2040. */
    private const LATER = 2214172800;

    /** @var string[] The states drawn for the course model; `banner` is the open page with its banner in the page header. */
    private const COURSE = [
        'visitor', 'visitor_guest', 'visitor_nothing', 'enrolled', 'pending', 'waitlisted', 'scheduled', 'self', 'key',
        'application', 'side', 'stacked', 'paid', 'paid_choice', 'guest', 'widget', 'suspended', 'expired', 'program',
        'conditional', 'closed', 'manage', 'twins', 'banner',
    ];

    /** @var string[] The states drawn for the event model. */
    private const EVENT = ['visitor', 'enrolled', 'self', 'tracks', 'held', 'held_enrolled', 'banner'];

    /** @var string[] The states drawn for the trail model. */
    private const TRAIL = ['visitor', 'enrolled', 'self', 'closed', 'banner'];

    /**
     * Every page drawn: its model and its state.
     *
     * @return array
     */
    public static function pages(): array {
        $pages = [];
        foreach (['course' => self::COURSE, 'event' => self::EVENT, 'trail' => self::TRAIL] as $model => $states) {
            foreach ($states as $state) {
                $pages["{$model} {$state}"] = [$model, $state];
            }
        }
        return $pages;
    }

    /**
     * The page is its copy.
     *
     * @param string $model The page model: course, event or trail.
     * @param string $state The state of the card.
     */
    #[DataProvider('pages')]
    public function test_the_page_is_its_copy(string $model, string $state): void {
        global $PAGE;
        if ($model === 'trail' && \core_component::get_component_directory('mod_subcourse') === null) {
            $this->markTestSkipped('mod_subcourse is not installed.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        landingfields::reset_field_cache();
        access::reset_caches();

        $course = $this->course($model, $state);
        // Somebody who manages the course reads these two: the button into it, and the warning about two equal names.
        if (!in_array($state, ['manage', 'twins'], true)) {
            $this->setUser(str_starts_with($state, 'visitor') ? null : self::getDataGenerator()->create_user());
        }
        $PAGE->set_url('/theme/dimensions/landing.php', ['id' => $course->id]);
        [$resolution, $widgets] = $this->resolution($course, $state);
        $banner = $state === 'banner';
        $page = new landing_page($course, landingfields::values((int) $course->id), $resolution, $widgets, false, $banner);
        $renderer = $PAGE->get_renderer('core');
        $html = ($banner ? $renderer->render(new landing_hero($page)) : '') . $renderer->render($page);

        $masked = self::mask($html, $course);
        $directory = (string) getenv('DIMENSIONS_LANDING_COPIES');
        if ($directory !== '') {
            file_put_contents("{$directory}/{$model}_{$state}.html", $masked);
        }
        $this->assertStringEqualsFile(__DIR__ . "/../fixtures/landing/{$model}_{$state}.html", $masked);
    }

    /**
     * Every copy is one this test compares.
     */
    public function test_no_copy_is_left_over(): void {
        $copies = array_map(fn(string $path): string => basename($path, '.html'), glob(__DIR__ . '/../fixtures/landing/*.html'));
        $pages = array_map(fn(array $page): string => implode('_', $page), array_values(self::pages()));
        $this->assertEqualsCanonicalizing($pages, $copies);
    }

    /**
     * A course of a model with every text the page prints beside the card.
     *
     * @param string $model The page model.
     * @param string $state The state of the card.
     * @return \stdClass The course.
     */
    private function course(string $model, string $state): \stdClass {
        $generator = self::getDataGenerator();
        $held = str_starts_with($state, 'held');
        $course = $generator->create_course([
            'fullname' => 'Rescue & Safety',
            'shortname' => 'RS1',
            'category' => $generator->create_category(['name' => 'Health & Care'])->id,
            'summary' => '<p>What the <strong>course</strong> is.</p>',
            'summaryformat' => FORMAT_HTML,
            'startdate' => $held ? make_timestamp(2026, 3, 2, 12) : self::LATER,
            'enddate' => $held ? make_timestamp(2026, 3, 3, 12) : self::LATER + 10 * DAYSECS,
            'enablecompletion' => 1,
        ]);
        $hybrid = $model === 'trail' || $state === 'tracks' || $state === 'side';
        $values = [
            landingfields::SHORTNAME_MODEL => [
                'course' => landingfields::MODEL_COURSE,
                'event' => landingfields::MODEL_EVENT,
                'trail' => landingfields::MODEL_TRAIL,
            ][$model],
            landingfields::SHORTNAME_MODALITY => $hybrid ? landingfields::MODALITY_HYBRID : landingfields::MODALITY_INPERSON,
            landingfields::SHORTNAME_WORKLOAD => 60,
            landingfields::SHORTNAME_INPERSONWORKLOAD => 24,
            landingfields::SHORTNAME_MEETINGS => 'Two meetings',
            landingfields::SHORTNAME_CITY => 'Exemplópolis',
            landingfields::SHORTNAME_VENUE => 'Main hall & annex',
            landingfields::SHORTNAME_PROGRAMME . '_editor' => ['text' => '<ul><li>One</li></ul>', 'format' => FORMAT_HTML],
        ];
        $data = ['id' => $course->id];
        foreach ($values as $shortname => $value) {
            $data["customfield_{$shortname}"] = $value;
        }
        course_handler::create()->instance_form_save((object) $data);
        if ($model === 'trail') {
            foreach (['First & basic', 'Second'] as $name) {
                $dates = ['startdate' => self::LATER, 'enddate' => self::LATER + DAYSECS];
                $step = $generator->create_course(['fullname' => $name] + $dates);
                $generator->create_module('subcourse', ['course' => $course->id, 'refcourse' => $step->id, 'name' => $name]);
            }
        }
        return get_course($course->id);
    }

    /**
     * What the card says of the reader, and the widgets the enrolment plugins gave.
     *
     * @param \stdClass $course The course.
     * @param string $state The state of the card.
     * @return array The resolution, and the widgets by instance.
     */
    private function resolution(\stdClass $course, string $state): array {
        global $DB;
        $open = resolution::STATE_OPEN;
        $closed = resolution::STATE_CLOSED;
        $visitor = resolution::STATE_VISITOR;
        $instance = fn(int $id, string $enrol, string $name, array $more = []): \stdClass => (object) ($more + [
            'id' => $id, 'enrol' => $enrol, 'courseid' => $course->id, 'name' => $name, 'password' => '', 'enrolenddate' => 0,
            'customint3' => 0, 'customint4' => 0,
        ]);
        $deadline = ['enrolenddate' => self::LATER, 'customint3' => 30];
        $self = method::for_self($instance(910001, 'self', 'Self & quick', $deadline), false);
        $apply = fn(int $id, string $name): method => method::for_apply($instance($id, 'apply', $name, ['customint4' => 20]));
        $guest = method::for_guest($instance(910005, 'guest', ''), false);
        $fee = function (int $sortorder, string $name) use ($course, $DB): method {
            $id = enrol_get_plugin('fee')->add_instance($course, [
                'status' => ENROL_INSTANCE_ENABLED, 'name' => $name, 'cost' => 90 + $sortorder, 'currency' => 'BRL',
                'enrolperiod' => 30 * DAYSECS, 'customint1' => 0,
            ]);
            return method::for_fee($DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST), 90 + $sortorder, 'BRL');
        };
        $related = fn(string $relationship, array $more = []): resolution => new resolution(
            ...($more + ['state' => $closed, 'relationship' => $relationship])
        );
        $widgets = [910006 => '<div class="box"><p>From the plugin</p></div>'];
        $resolution = match ($state) {
            'visitor' => new resolution($visitor, offers: [$self->instance], prices: [$fee(1, 'Paid & quick'), $fee(2, 'Other')]),
            'visitor_guest' => new resolution($visitor, [$guest], loginwayin: false),
            'visitor_nothing' => new resolution($visitor, loginwayin: false),
            'enrolled', 'held_enrolled' => new resolution(resolution::STATE_ENROLLED),
            'pending' => new resolution(resolution::STATE_PENDING, appliedtime: make_timestamp(2026, 3, 2, 12)),
            'waitlisted' => new resolution(
                resolution::STATE_PENDING,
                appliedtime: make_timestamp(2026, 3, 2, 12),
                relationship: access::RELATIONSHIP_WAITLISTED
            ),
            'scheduled' => new resolution(resolution::STATE_SCHEDULED, startsat: self::LATER, endsat: self::LATER + DAYSECS),
            'self', 'held', 'banner' => new resolution($open, [$self, $guest]),
            'key' => new resolution($open, [method::for_self($instance(910001, 'self', 'With a key'), true)]),
            'application' => new resolution($open, [$apply(910002, 'Student')]),
            'side' => new resolution($open, [$apply(910002, 'Student'), $apply(910003, 'Auditor')]),
            'stacked' => new resolution($open, [$apply(910002, 'Student of the first term'), $apply(910003, 'Auditor'), $self]),
            'twins' => new resolution($open, [$apply(910002, 'Student'), $apply(910003, 'Student')]),
            'paid' => new resolution($open, [$fee(1, 'Paid & quick')]),
            'paid_choice' => new resolution($open, [
                $fee(1, 'Paid & quick'), $apply(910002, 'Student'),
                method::for_fallback($instance(910006, 'paypal', 'By PayPal', ['cost' => 95, 'currency' => 'BRL']), 95, 'BRL'),
            ]),
            'guest' => new resolution($open, [$guest]),
            'widget' => new resolution($open, [method::for_fallback($instance(910006, 'autoenrol', ''))]),
            'tracks' => new resolution($open, [$self, $apply(910002, 'On site')]),
            'suspended' => $related(access::RELATIONSHIP_SUSPENDED, ['state' => $open, 'methods' => [$self]]),
            'expired' => $related(access::RELATIONSHIP_EXPIRED, ['endsat' => make_timestamp(2026, 3, 2, 12)]),
            'program' => $related(access::RELATIONSHIP_SUSPENDED, ['unlocksat' => self::LATER]),
            'conditional' => new resolution($closed, prerequisiteid: (int) self::getDataGenerator()->create_course(
                ['fullname' => 'Before & first']
            )->id),
            'closed', 'manage' => new resolution($closed),
        };
        return [$resolution, $widgets];
    }

    /**
     * One element a line, with what belongs to this site alone put aside.
     *
     * @param string $html The page.
     * @param \stdClass $course The course.
     * @return string
     */
    private static function mask(string $html, \stdClass $course): string {
        global $CFG;
        $html = str_replace([$CFG->wwwroot, sesskey()], ['WWWROOT', 'SESSKEY'], $html);
        $html = preg_replace([
            '~\b((?:data-)?(?:id|courseid|course|trail|itemid|instance|instanceid|refcourse)=(?:")?)\d+~',
            '~(value="|choicemore-)\d+~',
            '~(/(?:landing|pluginfile\.php|courses/id)/)\d+~',
            '~data:image/svg\+xml;base64,[A-Za-z0-9+/=]+~',
            '~[0-9]+ days to go~',
            '~(theme/image\.php/[^"]*?/)-?\d+/~',
        ], ['$1N', '$1N', '$1N', 'PATTERN', 'N days to go', '$1REV/'], $html);
        $html = trim(preg_replace('~\s+~', ' ', $html));
        return preg_replace('~ ?(</?[a-zA-Z!])~', "\n\$0", $html) . "\n";
    }
}
