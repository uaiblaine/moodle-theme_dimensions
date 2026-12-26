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
 * Theme Dimensions - Tests for the selection model of a course's page
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local;

use core_course\customfield\course_handler;
use core_customfield\api;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\calendar\filters;
use theme_dimensions\local\calendar\keys;
use theme_dimensions\local\calendar\range;
use theme_dimensions\local\calendar\scope;
use theme_dimensions\local\calendar\window;
use theme_dimensions\local\category\classifier;
use theme_dimensions\local\hook\course\after_form_definition;
use theme_dimensions\local\hook\course\after_form_validation;
use theme_dimensions\local\landing\resolution;
use theme_dimensions\local\related\choice;
use theme_dimensions\output\category_card;
use theme_dimensions\output\landing_page;

/**
 * When a stored 4 is a selection, where its line is offered, and what a selection's course fields say.
 *
 * What needs a selection to exist skips where mod_noticeboard is not installed.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(contest::class)]
#[CoversClass(landingfields::class)]
#[CoversClass(after_form_definition::class)]
#[CoversClass(after_form_validation::class)]
#[CoversClass(landing_page::class)]
final class contest_test extends \advanced_testcase {
    /** @var int The model as it is stored: the fourth line. */
    private const STORED = 4;

    /**
     * The page model field as a new site gets it.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        foreach (array_keys(landingfields::FIELD_TYPES) as $shortname) {
            landingfields::reset_field_cache();
            if ($field = landingfields::get_field($shortname)) {
                api::delete_field_configuration($field);
            }
        }
        course_handler::reset_caches();
        landingfields::reset_field_cache();
        landingfields::ensure_fields();
        $this->forget();
    }

    /**
     * Forget the fields read so far.
     */
    private function forget(): void {
        course_handler::reset_caches();
        landingfields::reset_field_cache();
    }

    /**
     * Skip where the activity is not installed; enable it otherwise.
     */
    private function need_activity(): void {
        if (\core_component::get_component_directory('mod_noticeboard') === null) {
            $this->markTestSkipped('mod_noticeboard is not installed.');
        }
        \core\plugininfo\mod::enable_plugin('noticeboard', 1);
        $this->assertTrue(contest::available(), 'Precondition: the activity is there.');
    }

    /**
     * Take the activity away, as an administrator does.
     */
    private function disable_activity(): void {
        if (\core_component::get_component_directory('mod_noticeboard') !== null) {
            \core\plugininfo\mod::enable_plugin('noticeboard', 0);
        }
        $this->assertFalse(contest::available());
    }

    /**
     * Write the lines of the page model select, as an administrator does, on a site where the theme wrote none of the fourth.
     *
     * @param string[] $lines The lines.
     */
    private function configure(array $lines): void {
        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        $field = landingfields::get_field(landingfields::SHORTNAME_MODEL);
        $config = ['options' => implode("\n", $lines)] + (array) $field->get('configdata');
        api::save_field_configuration($field, (object) ['configdata' => $config]);
        $this->forget();
    }

    /**
     * A course with every field of the landing page stored.
     *
     * @param int $model Its page model.
     * @return \stdClass The course.
     */
    private function full_course(int $model = self::STORED): \stdClass {
        $course = self::getDataGenerator()->create_course(['fullname' => 'Exemplópolis 1/2026', 'summary' => 'About it']);
        $html = fn(string $text): array => ['text' => "<p>{$text}</p>", 'format' => FORMAT_HTML];
        $values = [
            landingfields::SHORTNAME_MODEL => $model,
            landingfields::SHORTNAME_MODALITY => landingfields::MODALITY_HYBRID,
            landingfields::SHORTNAME_WORKLOAD => 60,
            landingfields::SHORTNAME_FORMAT => landingfields::FORMAT_TUTORED,
            landingfields::SHORTNAME_LIVECLASSES => 1,
            landingfields::SHORTNAME_LIVECLASSESWHEN => 'On Mondays',
            landingfields::SHORTNAME_INPERSONWORKLOAD => 24,
            landingfields::SHORTNAME_MEETINGS => 'Two meetings',
            landingfields::SHORTNAME_AUDIENCE . '_editor' => $html('For whom'),
            landingfields::SHORTNAME_PROGRAMME . '_editor' => $html('What for'),
            landingfields::SHORTNAME_CERTIFICATION . '_editor' => $html('And then'),
            landingfields::SHORTNAME_CITY => 'Exemplópolis',
            landingfields::SHORTNAME_VENUE => 'Main hall',
            landingfields::SHORTNAME_ADDRESS => 'First street',
            landingfields::SHORTNAME_PUBLICDESCRIPTION => 'In a sentence',
            landingfields::SHORTNAME_VIDEOURL => 'https://www.youtube.com/watch?v=abcdefghijk',
            landingfields::SHORTNAME_RELATED => landingfields::RELATED_MANUAL,
            landingfields::SHORTNAME_RELATEDPAIRS => 'pairs',
        ];
        $data = ['id' => $course->id];
        foreach ($values as $shortname => $value) {
            $data["customfield_{$shortname}"] = $value;
        }
        course_handler::create()->instance_form_save((object) $data);
        return $course;
    }

    /**
     * A stored 4 is a selection only with the theme's line and with the activity; nothing else ever is.
     */
    public function test_a_stored_value_is_a_selection_only_with_the_line_and_the_activity(): void {
        $this->need_activity();
        $this->assertSame([4], array_values(array_filter(range(-1, 9), contest::is(...))));
        $this->assertSame([0, 1, 2, 3, 1, 5], array_map(contest::named_as(...), range(0, 5)));

        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        $this->assertFalse(contest::is(self::STORED), 'A line the theme did not write.');
        $this->assertSame(self::STORED, contest::named_as(self::STORED));

        contest::remember_line();
        $this->assertTrue(contest::is(self::STORED));
        $this->disable_activity();
        $this->assertFalse(contest::is(self::STORED), 'No activity to draw the page from.');
        $this->assertSame(self::STORED, contest::named_as(self::STORED));
    }

    /**
     * A new site has the line, and remembers that it is the theme's.
     */
    public function test_a_new_site_has_the_line(): void {
        $lines = landingfields::option_lines(landingfields::SHORTNAME_MODEL);
        $this->assertSame(get_string('landingfield_model_contest', landingfields::COMPONENT), $lines[self::STORED - 1]);
        $this->assertCount(4, $lines);
        $this->assertSame('1', get_config(landingfields::COMPONENT, contest::LINE_CONFIG));
    }

    /**
     * Page model selects of sites provisioned before the selection.
     *
     * @return array The lines, and whether the step appends the fourth.
     */
    public static function selects(): array {
        return [
            'the three lines' => [['Course', 'Event', 'Trail'], true],
            'in another language' => [['Curso', 'Evento', 'Trilha'], true],
            'renamed lines' => [['Open course', 'Live & held', 'Path'], true],
            'a third line of its own' => [['Course', 'Event', 'Workshop'], true],
            'two lines' => [['Course', 'Event'], false],
            'a fourth line of its own' => [['Course', 'Event', 'Trail', 'Workshop'], false],
            'a line of its own with the same word' => [['Course', 'Event', 'Trail', 'Selection'], false],
            'five lines' => [['Course', 'Event', 'Trail', 'Workshop', 'Fair'], false],
        ];
    }

    /**
     * The upgrade appends the line to a select of exactly three, once, and only then remembers it.
     *
     * @param string[] $lines The lines.
     * @param bool $appended Whether the step appends the fourth.
     */
    #[DataProvider('selects')]
    public function test_the_upgrade_appends_the_fourth_line_to_three(array $lines, bool $appended): void {
        $this->configure($lines);
        $word = get_string('landingfield_model_contest', landingfields::COMPONENT);
        for ($run = 1; $run <= 2; $run++) {
            $this->assertSame($appended && $run === 1, landingfields::add_contest_option());
            $this->assertSame(
                $appended ? [...$lines, $word] : $lines,
                landingfields::option_lines(landingfields::SHORTNAME_MODEL),
                "Run {$run}."
            );
            $this->assertSame($appended, (bool) get_config(landingfields::COMPONENT, contest::LINE_CONFIG));
        }
    }

    /**
     * The step itself, on a site of the version before; and a site without the field gets nothing.
     */
    public function test_the_upgrade_step_runs_the_append(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once(__DIR__ . '/../../db/upgrade.php');
        $this->configure(['Course', 'Event', 'Trail']);
        // The step's savepoint refuses to go back from the version the test site has.
        set_config('version', 2026100731, 'theme_dimensions');
        xmldb_theme_dimensions_upgrade(2026100731);
        $this->forget();
        $this->assertCount(4, landingfields::option_lines(landingfields::SHORTNAME_MODEL));
        $this->assertTrue((bool) get_config(landingfields::COMPONENT, contest::LINE_CONFIG));

        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        api::delete_field_configuration(landingfields::get_field(landingfields::SHORTNAME_MODEL));
        $this->forget();
        $this->assertFalse(landingfields::add_contest_option());
        $this->assertFalse(get_config(landingfields::COMPONENT, contest::LINE_CONFIG));
    }

    /**
     * Without the activity the theme's line is withheld; a line of the site's own at that place never is.
     */
    public function test_the_line_is_withheld_without_the_activity(): void {
        $model = landingfields::SHORTNAME_MODEL;
        $this->disable_activity();
        $withheld = fn(): array => array_values(
            array_filter(range(1, 5), fn(int $value): bool => contest::hides_option($model, $value))
        );
        $this->assertSame([self::STORED], $withheld());
        $this->assertTrue(landingfields::hides_option($model, self::STORED));
        $this->assertFalse(contest::hides_option(landingfields::SHORTNAME_MODALITY, self::STORED));
        set_config(landingdefaults::SETTING_MODEL, self::STORED, landingfields::COMPONENT);
        $this->assertArrayNotHasKey(self::STORED, landingdefaults::choices($model));
        $this->assertSame(landingdefaults::NONE, landingdefaults::value($model));

        $this->configure(['Course', 'Event', 'Trail', 'Workshop']);
        $this->assertSame([], $withheld());
        $this->assertSame('Workshop', landingdefaults::choices($model)[self::STORED]);
        $this->assertSame(self::STORED, landingdefaults::value($model));

        // Before the field exists the settings page offers the lines the theme will write.
        api::delete_field_configuration(landingfields::get_field($model));
        $this->forget();
        $this->assertArrayNotHasKey(self::STORED, landingdefaults::choices($model));
        $this->assertArrayHasKey(landingfields::MODEL_EVENT, landingdefaults::choices($model));
    }

    /**
     * With the activity the line is offered.
     */
    public function test_the_line_is_offered_with_the_activity(): void {
        $this->need_activity();
        $model = landingfields::SHORTNAME_MODEL;
        set_config(landingdefaults::SETTING_MODEL, self::STORED, landingfields::COMPONENT);
        $this->assertFalse(landingfields::hides_option($model, self::STORED));
        $this->assertArrayHasKey(self::STORED, landingdefaults::choices($model));
        $this->assertSame(self::STORED, landingdefaults::value($model));
    }

    /**
     * The values of a selection are empty where its page draws nothing of them, and whole again once it is no selection.
     */
    public function test_a_selection_reads_the_fields_its_page_ignores_as_empty(): void {
        $this->need_activity();
        $course = $this->full_course();
        $plain = landingfields::values((int) $this->full_course(landingfields::MODEL_COURSE)->id);
        $values = landingfields::values((int) $course->id);
        $kept = ['model', 'names', 'crests', 'publicdescription', 'related', 'relatedpairs'];
        foreach (get_object_vars($values) as $key => $value) {
            if (in_array($key, $kept, true)) {
                continue;
            }
            $this->assertEmpty($value, $key);
            $this->assertNotEmpty($plain->$key, "Precondition: a course's {$key} is stored.");
        }
        $this->assertSame(self::STORED, $values->model);
        $this->assertSame('In a sentence', $values->publicdescription);
        $this->assertSame(landingfields::RELATED_OFF, $values->related);
        $this->assertSame('pairs', $values->relatedpairs, 'The form saves back what it reads here.');

        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        $values = landingfields::values((int) $course->id);
        $this->assertSame(landingfields::MODALITY_HYBRID, $values->modality);
        $this->assertStringContainsString('What for', $values->programme);
    }

    /**
     * A reading of a few fields knows a selection too, as the related courses' cards and a trail's steps read the hours; and
     * it answers for those fields alone.
     */
    public function test_a_narrow_reading_knows_a_selection(): void {
        $this->need_activity();
        $selection = (int) $this->full_course()->id;
        $course = (int) $this->full_course(landingfields::MODEL_COURSE)->id;
        $read = landingfields::values_many([$selection, $course], false, [landingfields::SHORTNAME_WORKLOAD]);
        $this->assertNull($read[$selection]->workload);
        $this->assertSame(60.0, $read[$course]->workload);
        $this->assertSame([landingfields::SHORTNAME_WORKLOAD], array_keys($read[$course]->names));
    }

    /**
     * A page served to visitors reads its sections a second time, cleaned, and a selection's stay empty there too.
     */
    public function test_a_public_selection_draws_no_section_of_the_course_fields(): void {
        global $PAGE;
        $this->need_activity();
        $course = $this->full_course();
        $PAGE->set_url('/theme/dimensions/landing.php', ['id' => $course->id]);
        $closed = new resolution(resolution::STATE_CLOSED);
        $export = fn(bool $public): \stdClass => (new landing_page(
            $course,
            landingfields::values((int) $course->id),
            $closed,
            [],
            $public
        ))->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame([], $export(true)->sections);
        $this->assertSame([], $export(false)->sections);
        $this->assertStringContainsString('About it', $export(true)->summaryhtml);

        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        $this->assertCount(3, $export(true)->sections, 'A stored 4 that is no selection is a course\'s page, whole.');
    }

    /**
     * The course form of a course.
     *
     * @param \stdClass $course The course.
     * @return \MoodleQuickForm The form, after the theme's hook.
     */
    private function form(\stdClass $course): \MoodleQuickForm {
        global $CFG;
        require_once($CFG->dirroot . '/course/edit_form.php');
        $category = \core_course_category::get($course->category);
        $form = new \course_edit_form(null, [
            'course' => get_course($course->id),
            'category' => $category,
            'editoroptions' => ['context' => \core\context\course::instance($course->id), 'maxfiles' => 0, 'subdirs' => 0],
            'returnto' => '',
            'returnurl' => new \core\url('/'),
        ]);
        return (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
    }

    /**
     * The elements a form hides while its page model is the fourth line.
     *
     * @param \MoodleQuickForm $mform The form.
     * @return string[]
     */
    private static function hidden(\MoodleQuickForm $mform): array {
        // The second member is the dependency map; the first is the form's id.
        $rules = $mform->getLockOptionObject()[1]['customfield_' . landingfields::SHORTNAME_MODEL]['eq'] ?? [];
        return $rules[self::STORED][\MoodleQuickForm::DEP_HIDE] ?? [];
    }

    /**
     * The course form hides what a selection's page does not draw, but the two numbers, which core cannot hide.
     */
    public function test_the_form_hides_what_the_page_does_not_draw(): void {
        $this->need_activity();
        set_config('enabled', 1, 'core_competency');
        $course = $this->full_course();
        $hidden = self::hidden($this->form($course));
        // Core names a control of several values both ways.
        $expected = [choice::ELEMENT, choice::ELEMENT . '[]'];
        foreach ([...contest::UNUSED, landingfields::SHORTNAME_RELATED] as $shortname) {
            if (!in_array($shortname, [landingfields::SHORTNAME_WORKLOAD, landingfields::SHORTNAME_INPERSONWORKLOAD], true)) {
                $suffix = landingfields::FIELD_TYPES[$shortname] === 'textarea' ? '_editor' : '';
                $expected[] = "customfield_{$shortname}{$suffix}";
            }
        }
        $described = [];
        foreach ($hidden as $name) {
            if (str_ends_with($name, '_static')) {
                $described[] = $name;
            }
        }
        $this->assertEqualsCanonicalizing($expected, array_values(array_diff($hidden, $described)));
        $this->assertCount(count($expected) - 2, $described, 'Each field goes with its description; the autocomplete has none.');
        $this->assertNotContains('customfield_' . landingfields::SHORTNAME_PUBLICDESCRIPTION, $hidden);

        $this->configure(['Course', 'Event', 'Trail', 'Workshop']);
        $this->assertSame([], self::hidden($this->form($course)), 'A fourth line of the site\'s own hides nothing.');
    }

    /**
     * The form keeps the choice of a course saved as a selection, and offers it to no other, without the activity.
     */
    public function test_the_form_keeps_a_saved_selection(): void {
        $this->need_activity();
        $offered = fn(\stdClass $course): array => array_map(
            fn(array $option): int => (int) $option['attr']['value'],
            $this->form($course)->getElement('customfield_' . landingfields::SHORTNAME_MODEL)->_options
        );
        $selection = $this->full_course();
        $plain = $this->full_course(landingfields::MODEL_COURSE);
        $this->assertContains(self::STORED, $offered($plain));
        $this->disable_activity();
        $this->assertNotContains(self::STORED, $offered($plain));
        $this->assertContains(landingfields::MODEL_EVENT, $offered($plain));
        $this->assertContains(self::STORED, $offered($selection));
    }

    /**
     * The form refuses nothing over a field it hides from a selection, and does over the same post of a course.
     */
    public function test_the_form_refuses_nothing_over_a_hidden_field(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/edit_form.php');
        $this->need_activity();
        $errors = function (int $model): array {
            $values = [
                landingfields::SHORTNAME_MODEL => $model,
                landingfields::SHORTNAME_MODALITY => landingfields::MODALITY_HYBRID,
                landingfields::SHORTNAME_FORMAT => landingfields::FORMAT_SELFPACED,
                landingfields::SHORTNAME_WORKLOAD => 10,
                landingfields::SHORTNAME_INPERSONWORKLOAD => 20,
                landingfields::SHORTNAME_VIDEOURL => 'https://example.com/no-player',
            ];
            $data = [];
            foreach ($values as $shortname => $value) {
                $data["customfield_{$shortname}"] = (string) $value;
            }
            $hook = new \core_course\hook\after_form_validation($this->createMock(\course_edit_form::class), $data, []);
            after_form_validation::callback($hook);
            return $hook->get_errors();
        };
        $this->assertCount(3, $errors(landingfields::MODEL_COURSE));
        $this->assertSame([], $errors(self::STORED));
        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        $this->assertCount(3, $errors(self::STORED), 'A fourth line of the site\'s own is a course\'s page.');
    }

    /**
     * A surface that has no words for a selection yet calls it a course: the card, the calendar's popover, the drawer and
     * block_compass, which counts a value nobody named as a course.
     */
    public function test_a_selection_is_named_as_a_course(): void {
        global $PAGE;
        $this->need_activity();
        $course = $this->full_course();
        $PAGE->set_url('/course/index.php');
        $row = (object) ['state' => classifier::STATE_OPEN, 'favourite' => false, 'visible' => 1, 'category' => $course->category];
        $card = fn(): \stdClass => (new category_card(
            get_course($course->id),
            $row,
            landingfields::values((int) $course->id),
            null,
            null,
            false
        ))->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame(get_string('landingfield_model_course', landingfields::COMPONENT), $card()->kindlabel);
        $this->assertSame('fa-graduation-cap', $card()->kindicon);
        $this->assertSame('course', drawersummary::KINDS[self::STORED] ?? drawersummary::KIND_DEFAULT);

        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        $this->assertFalse($card()->haskind, 'A fourth line of the site\'s own has no kind.');
    }

    /**
     * The calendar names a selection's page as a course's, and the filter by the selection's own line still finds it.
     *
     * A visitor's calendar holds no course but the events.
     */
    public function test_the_calendar_names_a_selection_as_a_course(): void {
        $this->need_activity();
        $course = $this->full_course();
        $reader = self::getDataGenerator()->create_and_enrol($course);
        $noon = usergetmidnight(time()) + 12 * HOURSECS;
        self::getDataGenerator()->create_event(['eventtype' => 'course', 'courseid' => $course->id, 'timestart' => $noon]);
        $month = window::whole_months(userdate($noon, '%Y-%m', 99, false), 1);

        $this->setUser($reader);
        $answer = range::answer($month, scope::for_viewer(), keys::ALL, new filters([self::STORED]));
        $models = array_column($answer['courses'], 'model', 'id');
        $this->assertSame([(int) $course->id => landingfields::MODEL_COURSE], $models);
        $this->assertStringContainsString('landing', $answer['courses'][0]['landingurl']);

        unset_config(contest::LINE_CONFIG, landingfields::COMPONENT);
        $answer = range::answer($month, scope::for_viewer(), keys::ALL, new filters());
        $this->assertSame([(int) $course->id => self::STORED], array_column($answer['courses'], 'model', 'id'));
    }

    /**
     * The setting that remembers the line is of this site's field: it leaves with no export of the theme's settings.
     */
    public function test_the_memory_of_the_line_is_not_exported(): void {
        $keys = array_keys(settingstransfer\catalogue::for_user()->entries());
        $this->assertContains('theme_dimensions/' . landingdefaults::SETTING_MODEL, $keys);
        $this->assertNotContains('theme_dimensions/' . contest::LINE_CONFIG, $keys);
    }
}
