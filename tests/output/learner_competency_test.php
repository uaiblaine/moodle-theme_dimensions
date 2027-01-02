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
 * Theme Dimensions - Tests of a learner's competency in a plan and in a course, on the page and drawn again
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use core_competency\api;
use core_competency\evidence;
use core_competency\plan;
use core_competency\user_competency;
use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\competency\competencylist;

/**
 * What core's two pages of a learner's competency tell each reader, through the renderer core's script asks and through the
 * service a redraw asks, over ratings and evidence stored by core's own API.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(learner_competency::class)]
#[CoversClass(competencylist::class)]
#[CoversFunction('theme_dimensions_output_fragment_learner_competency')]
final class learner_competency_test extends \advanced_testcase {
    /** @var string The day everything below is counted from. */
    private const DAY = '2026-10-15 12:00:00';

    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The learner, Bia. */
    private \stdClass $learner;

    /** @var \stdClass Who rates: a manager of the site. */
    private \stdClass $rater;

    /** @var array The plan's and the course's competencies, in order. */
    private array $competencies = [];

    /** @var plan Bia's plan. */
    private plan $plan;

    /**
     * A plan and a course with the same competencies, over a scale of four values of which the last two are proficient, and a
     * course that keeps its ratings from the plans.
     *
     * @param int $count How many competencies.
     * @return void
     */
    private function kitchen(int $count = 3): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->setTimezone('UTC');
        $generator = self::getDataGenerator();
        $lpg = $generator->get_plugin_generator('core_competency');
        $scale = $generator->create_scale(['scale' => 'Not yet evident, Developing, Proficient, Exemplary']);
        $framework = $lpg->create_framework([
            'shortname' => 'Cookery',
            'scaleid' => $scale->id,
            'scaleconfiguration' => self::configuration((int) $scale->id, 3, [3, 4]),
        ]);
        $this->course = $generator->create_course(['fullname' => 'Kitchen course']);
        $this->learner = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Bia', 'lastname' => 'Braga']);
        $this->rater = $generator->create_user(['firstname' => 'Rita', 'lastname' => 'Reis']);
        $generator->role_assign('manager', $this->rater->id);
        // Core gives it to no role.
        $manager = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        assign_capability('moodle/competency:evidencedelete', CAP_ALLOW, $manager, \context_system::instance());
        $this->plan = $lpg->create_plan([
            'userid' => $this->learner->id,
            'name' => 'Kitchen plan',
            'status' => plan::STATUS_ACTIVE,
        ]);
        $names = ['Salads', 'Desserts', 'Soups'];
        for ($i = 0; $i < $count; $i++) {
            $competency = $lpg->create_competency([
                'competencyframeworkid' => $framework->get('id'),
                'shortname' => $names[$i] ?? "Dish {$i}",
                'idnumber' => "DISH{$i}",
            ]);
            $lpg->create_plan_competency(['planid' => $this->plan->get('id'), 'competencyid' => $competency->get('id')]);
            $lpg->create_course_competency(['courseid' => $this->course->id, 'competencyid' => $competency->get('id')]);
            $this->competencies[] = $competency;
        }
        api::update_course_competency_settings($this->course->id, (object) ['pushratingstouserplans' => false]);
    }

    /**
     * A scale's configuration as core's form stores it.
     *
     * @param int $scaleid The scale.
     * @param int $default The value a completion gives.
     * @param array $proficient The proficient values.
     * @return string JSON.
     */
    private static function configuration(int $scaleid, int $default, array $proficient): string {
        $values = [['scaleid' => $scaleid]];
        foreach (array_unique([...$proficient, $default]) as $id) {
            $values[] = ['id' => $id, 'scaledefault' => (int) ($id === $default), 'proficient' => (int) in_array($id, $proficient)];
        }

        return json_encode($values);
    }

    /**
     * Give a competency a scale of its own.
     *
     * @param int $which Which competency.
     * @param string $values The scale's values.
     * @param array $proficient The proficient ones, the first of which a completion gives.
     * @return void
     */
    private function own_scale(int $which, string $values, array $proficient): void {
        $scale = self::getDataGenerator()->create_scale(['scale' => $values]);
        $competency = $this->competencies[$which];
        $competency->set('scaleid', $scale->id);
        $competency->set('scaleconfiguration', self::configuration((int) $scale->id, $proficient[0], $proficient));
        $competency->update();
    }

    /**
     * Date a piece of evidence some days after {@see DAY}: core stamps it with the machine's clock.
     *
     * @param evidence $evidence The piece.
     * @param int $days How many days after.
     * @return int Its id.
     */
    private static function dated(evidence $evidence, int $days): int {
        global $DB;
        $DB->set_field('competency_evidence', 'timecreated', strtotime(self::DAY . ' UTC') + $days * DAYSECS, [
            'id' => $evidence->get('id'),
        ]);

        return (int) $evidence->get('id');
    }

    /**
     * Rate in the plan, as the rater.
     *
     * @param int $grade The rating.
     * @param int $days When, in days.
     * @param int $which Which competency.
     * @param string|null $note The note.
     * @return int The piece of evidence.
     */
    private function rate(int $grade, int $days = 0, int $which = 0, ?string $note = null): int {
        $this->setUser($this->rater);
        $id = $this->competencies[$which]->get('id');

        return self::dated(api::grade_competency_in_plan($this->plan, $id, $grade, $note), $days);
    }

    /**
     * Rate in the course, as the rater.
     *
     * @param int $grade The rating.
     * @param int $days When, in days.
     * @param int $which Which competency.
     * @return int The piece of evidence.
     */
    private function rate_in_course(int $grade, int $days = 0, int $which = 0): int {
        $this->setUser($this->rater);
        $id = $this->competencies[$which]->get('id');

        return self::dated(api::grade_competency_in_course($this->course->id, $this->learner->id, $id, $grade), $days);
    }

    /**
     * A piece of evidence core stores by itself.
     *
     * @param int $action One of evidence's actions.
     * @param string $identifier Core's string of it.
     * @param int $days When, in days.
     * @param \context|null $context Where; the learner's own by default.
     * @param string|null $about What it is about.
     * @param int $which Which competency.
     * @param \moodle_url|null $url Its address.
     * @return int The piece of evidence.
     */
    private function happened(
        int $action,
        string $identifier,
        int $days,
        ?\context $context = null,
        ?string $about = null,
        int $which = 0,
        ?\moodle_url $url = null
    ): int {
        return self::dated(api::add_evidence(
            $this->learner->id,
            $this->competencies[$which]->get('id'),
            $context ?? \context_user::instance($this->learner->id),
            $action,
            $identifier,
            'core_competency',
            $about,
            false,
            $url
        ), $days);
    }

    /**
     * A piece of evidence of prior learning the learner linked.
     *
     * @param int $days When, in days.
     * @param string $about Its name.
     * @return int The piece of evidence.
     */
    private function linked(int $days, string $about = 'Photos'): int {
        return $this->happened(evidence::ACTION_LOG, 'evidence_evidenceofpriorlearninglinked', $days, null, $about);
    }

    /**
     * Core's page of the competency in the plan, for the user logged in.
     *
     * @param int $which Which competency.
     * @return \DOMXPath
     */
    private function in_plan(int $which = 0): \DOMXPath {
        $ids = ['competencyid' => $this->competencies[$which]->get('id'), 'planid' => $this->plan->get('id')];
        $address = $ids + ['userid' => $this->learner->id];
        $output = $this->open('user_competency_in_plan', $address, function (\moodle_page $page): void {
            $page->set_context(\context_user::instance($this->learner->id));
        });
        $nav = new \tool_lp\output\competency_plan_navigation($this->learner->id, $ids['competencyid'], $ids['planid'], '');
        $this->assertSame('', $output->render($nav), 'The plan\'s list stands for core\'s selector.');

        return self::parse($output->render(
            new \tool_lp\output\user_competency_summary_in_plan($ids['competencyid'], $ids['planid'])
        ));
    }

    /**
     * Core's page of the competency in the course, for the user logged in.
     *
     * @param int $which Which competency.
     * @return \DOMXPath
     */
    private function in_course(int $which = 0): \DOMXPath {
        $ids = ['courseid' => $this->course->id, 'competencyid' => $this->competencies[$which]->get('id')];
        $address = $ids + ['userid' => $this->learner->id];
        $output = $this->open('user_competency_in_course', $address, function (\moodle_page $page): void {
            $page->set_course($this->course);
        });

        return self::parse($output->render(
            new \tool_lp\output\user_competency_summary_in_course($this->learner->id, $ids['competencyid'], $ids['courseid'])
        ));
    }

    /**
     * Put one of core's pages in place.
     *
     * @param string $script The script, without its directory.
     * @param array $params Its address.
     * @param \Closure $place Gives the page its context.
     * @return tool_lp_renderer
     */
    private function open(string $script, array $params, \Closure $place): tool_lp_renderer {
        global $OUTPUT, $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_pagetype('admin-tool-lp-' . $script);
        $place($PAGE);
        $PAGE->set_url("/admin/tool/lp/{$script}.php", $params);
        $PAGE->force_theme('dimensions');
        $OUTPUT = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);

        return $PAGE->get_renderer('tool_lp', null, RENDERER_TARGET_GENERAL);
    }

    /**
     * Ask for the content again as the page's script does.
     *
     * @param array $args The arguments; the competency is the first unless named.
     * @param \context|null $context The context; the learner's by default.
     * @return array The service's answer: error, and data or exception.
     */
    private function redraw(array $args, ?\context $context = null): array {
        global $OUTPUT, $PAGE;
        $PAGE = new \moodle_page();
        $OUTPUT = new \core\output\bootstrap_renderer();
        set_config('theme', 'dimensions');
        $_POST['sesskey'] = sesskey();
        $args += ['competencyid' => $this->competencies[0]->get('id')];
        $pairs = [];
        foreach ($args as $name => $value) {
            $pairs[] = ['name' => $name, 'value' => (string) $value];
        }

        return external_api::call_external_function('core_get_fragment', [
            'component' => 'theme_dimensions',
            'callback' => learner_competency::FRAGMENT,
            'contextid' => ($context ?? \context_user::instance($this->learner->id))->id,
            'args' => $pairs,
        ]);
    }

    /**
     * Parse HTML.
     *
     * @param string $html The HTML.
     * @return \DOMXPath
     */
    private static function parse(string $html): \DOMXPath {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>');
        libxml_clear_errors();

        return new \DOMXPath($document);
    }

    /**
     * The words of each element found, on one line.
     *
     * @param \DOMXPath $xpath The page.
     * @param string $query The query.
     * @return array
     */
    private static function words(\DOMXPath $xpath, string $query): array {
        return array_map(
            static fn(\DOMNode $node): string => trim(preg_replace('/\s+/u', ' ', $node->textContent)),
            iterator_to_array($xpath->query($query), false)
        );
    }

    /**
     * What the page says of the rating: the state, its name and the sentence.
     *
     * @param \DOMXPath $xpath The page.
     * @return array
     */
    private static function verdict(\DOMXPath $xpath): array {
        $verdict = '//*[@data-region="dim-comp-learner-verdict"]';

        return [
            $xpath->query($verdict)->item(0)->getAttribute('data-state'),
            ...self::words($xpath, $verdict . '//dd[1]'),
            ...self::words($xpath, $verdict . '/p'),
        ];
    }

    /**
     * The groups of the evidence: the title with its count => the ids shown, as drawn.
     *
     * @param \DOMXPath $xpath The page.
     * @return array
     */
    private static function listed(\DOMXPath $xpath): array {
        $groups = [];
        $titles = self::words($xpath, '//*[@data-region="evidence-listing"]/h4');
        foreach ($xpath->query('//*[@data-region="dim-comp-learner-group"]') as $place => $list) {
            $groups[$titles[$place] ?? ''] = array_map(
                static fn(\DOMElement $piece): int => (int) $piece->getAttribute('data-id'),
                iterator_to_array($xpath->query('./*[@data-region="evidence"]', $list), false)
            );
        }

        return $groups;
    }

    /**
     * The entries of the plan's list, in words.
     *
     * @param \DOMXPath $xpath The page.
     * @return array
     */
    private static function entries(\DOMXPath $xpath): array {
        return self::words($xpath, '//a[@data-region="dim-comp-learner-entry"]');
    }

    /**
     * A reader with a role of their own over the learner alone.
     *
     * @param array $capabilities What the role allows.
     * @return \stdClass
     */
    private function mentor(array $capabilities): \stdClass {
        $mentor = self::getDataGenerator()->create_user();
        $context = \context_user::instance($this->learner->id);
        $roleid = create_role('Mentor', 'dimmentor', '');
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context);
        }
        role_assign($roleid, $mentor->id, $context);
        accesslib_clear_all_caches_for_unit_testing();

        return $mentor;
    }

    /**
     * Rated by hand, proficient, with evidence since: the verdict, who and when, the strip, the groups and the list.
     *
     * @return void
     */
    public function test_proficient_by_hand_with_new_evidence(): void {
        $this->kitchen();
        $rated = $this->rate(3, 0, 0, 'After a classroom observation.');
        $before = $this->linked(-2, 'Menu');
        $after = $this->linked(2);

        $xpath = $this->in_plan();
        $this->assertSame([
            'proficient',
            'Proficient',
            'Meets the level this plan asks for. Rated by Rita Reis on 15 October 2026.',
        ], self::verdict($xpath));
        $this->assertSame(['Yes'], self::words($xpath, '//dt[.="Proficient"]/following-sibling::dd[1]'));
        $this->assertSame(['Since the rating 1' => [$after], 'Behind the rating 2' => [$rated, $before]], self::listed($xpath));
        $this->assertSame(
            ['1 new piece of evidence since this rating. Check whether the rating still holds.'],
            self::words($xpath, '//*[@data-region="dim-comp-learner-new"]')
        );
        $this->assertSame([
            'Salads Proficient 1 new 1 new piece of evidence since this rating.',
            'Desserts Not rated yet',
            'Soups Not rated yet',
        ], self::entries($xpath));
        $piece = "//*[@data-id='{$rated}']";
        $this->assertSame(["Rated 'Proficient' by hand"], self::words($xpath, $piece . '//p[1]'));
        $this->assertSame(['15 October 2026, 12:00 PM · Rita Reis'], self::words($xpath, $piece . '//p[2]'));
        $this->assertSame(['After a classroom observation.'], self::words($xpath, $piece . '//blockquote'));
        $primary = $xpath->query('//button[contains(@class, "btn-primary")]');
        $this->assertSame(1, $primary->length);
        $this->assertStringStartsWith('rate_', $primary->item(0)->getAttribute('id'));
    }

    /**
     * Rated by hand under the level, with nothing since: a warning and no strip.
     *
     * @return void
     */
    public function test_below_the_level(): void {
        $this->kitchen();
        $rated = $this->rate(2);
        $xpath = $this->in_plan();
        $this->assertSame([
            'below',
            'Developing',
            'Below the level this plan asks for. Rated by Rita Reis on 15 October 2026.',
        ], self::verdict($xpath));
        $this->assertSame(['No'], self::words($xpath, '//dt[.="Proficient"]/following-sibling::dd[1]'));
        $this->assertSame(['Behind the rating 1' => [$rated]], self::listed($xpath));
        $this->assertSame(0, $xpath->query('//*[@data-region="dim-comp-learner-new"]')->length);
    }

    /**
     * In a course, a rating an activity set: who did not rate it, the activity's name linked, the rating beside it.
     *
     * Once somebody had rated it by hand before, nobody is not said.
     *
     * @return void
     */
    public function test_set_by_an_activity(): void {
        $this->kitchen();
        $page = self::getDataGenerator()->create_module('page', ['course' => $this->course->id, 'name' => 'Signs & labels']);
        $context = \context_module::instance($page->cmid);
        $url = new \moodle_url('/mod/page/view.php', ['id' => $page->cmid]);
        $completed = 'evidence_coursemodulecompleted';
        $piece = $this->happened(evidence::ACTION_COMPLETE, $completed, 2, $context, 'Signs & labels', 0, $url);

        $this->setUser($this->rater);
        $xpath = $this->in_course();
        $this->assertSame([
            'proficient',
            'Proficient',
            'Proficient. Set by finishing an activity on 17 October 2026. Nobody has rated it by hand.',
        ], self::verdict($xpath));
        $this->assertSame(['Behind the rating 1' => [$piece]], self::listed($xpath));
        $this->assertSame(['Completed Signs & labels'], self::words($xpath, '//*[@data-region="evidence"]//p[1]'));
        $link = $xpath->query('//*[@data-region="evidence"]//a')->item(0);
        $this->assertSame([$url->out(false), 'Signs & labels'], [$link->getAttribute('href'), $link->textContent]);
        $this->assertSame(['Proficient'], self::words($xpath, '//*[@data-region="evidence"]//span[contains(@class, "badge")]'));

        // The activity overrides the rating somebody gave before.
        $this->rate_in_course(2, 0, 1);
        self::dated(api::add_evidence(
            $this->learner->id,
            $this->competencies[1]->get('id'),
            $context,
            evidence::ACTION_COMPLETE,
            $completed,
            'core_competency',
            'Signs & labels',
            overridegrade: true
        ), 2);
        $this->setUser($this->rater);
        $this->assertSame(
            'Proficient. Set by finishing an activity on 17 October 2026.',
            self::verdict($this->in_course(1))[2]
        );
    }

    /**
     * What core sets by itself besides an activity, each in its own words.
     *
     * @return array Core's string and where the rating comes from, before that nobody rated it by hand.
     */
    public static function automatic(): array {
        return [
            'a rule' => ['evidence_competencyrule', 'Set by the rule of the competency on 15 October 2026.'],
            'a course' => ['evidence_coursecompleted', 'Set by finishing the course on 15 October 2026.'],
            'anything else' => ['evidence_evidenceofpriorlearninglinked', 'Set on 15 October 2026.'],
        ];
    }

    /**
     * A rating nobody gave says what gave it.
     *
     * @param string $identifier Core's string of the evidence.
     * @param string $sentence Where the rating comes from.
     * @return void
     */
    #[DataProvider('automatic')]
    public function test_set_by_core(string $identifier, string $sentence): void {
        $this->kitchen();
        $this->happened(evidence::ACTION_COMPLETE, $identifier, 0);
        $this->setUser($this->rater);
        $this->assertSame(
            "Meets the level this plan asks for. {$sentence} Nobody has rated it by hand.",
            self::verdict($this->in_plan())[2]
        );
    }

    /**
     * A rating restored with a course is not its restorer's, and who gave it is not known.
     *
     * @return void
     */
    public function test_a_restored_rating_is_not_the_restorers(): void {
        $this->kitchen();
        self::dated(api::add_evidence(
            $this->learner->id,
            $this->competencies[0]->get('id'),
            \context_course::instance($this->course->id),
            evidence::ACTION_OVERRIDE,
            'evidence_courserestored',
            'core_competency',
            'Kitchen',
            false,
            null,
            2,
            $this->rater->id
        ), 0);
        $this->setUser($this->rater);
        $this->assertSame('Not yet proficient. Restored with a course on 15 October 2026.', self::verdict($this->in_course())[2]);
    }

    /**
     * Not rated: nothing has a place on the scale and the evidence is one group; a rating that was removed says by whom.
     *
     * @return void
     */
    public function test_not_rated(): void {
        $this->kitchen();
        $piece = $this->linked(0);
        $this->setUser($this->rater);
        $xpath = $this->in_plan();
        $this->assertSame(['notrated', 'Not rated yet', 'No rating has been set here yet.'], self::verdict($xpath));
        $this->assertSame(['' => [$piece]], self::listed($xpath));
        $this->assertSame(0, $xpath->query('//*[@data-region="dim-comp-learner-scale"]/li[@aria-current]')->length);

        $this->rate(3, 1);
        // Core's pages give no way back to no rating; its API does, to a plugin.
        $own = \context_user::instance($this->learner->id);
        $taken = api::add_evidence(
            $this->learner->id,
            $this->competencies[0]->get('id'),
            $own,
            evidence::ACTION_OVERRIDE,
            'evidence_manualoverride',
            'core_competency',
            actionuserid: $this->rater->id
        );
        self::dated($taken, 2);
        $this->linked(3);
        $xpath = $this->in_plan();
        $this->assertSame(
            ['notrated', 'Not rated yet', 'The rating was removed by Rita Reis on 17 October 2026.'],
            self::verdict($xpath)
        );
        $this->assertCount(4, self::listed($xpath)['']);
        $this->assertSame(['Rating removed by hand'], self::words($xpath, "//*[@data-id='{$taken->get('id')}']//p[1]"));
        $this->assertSame(0, $xpath->query('//*[@data-region="dim-comp-learner-new"]')->length);
    }

    /**
     * Without the piece that set it, a rating keeps its level and claims nothing else, and the evidence is one group.
     *
     * @return void
     */
    public function test_a_rating_whose_evidence_is_gone_names_nobody(): void {
        $this->kitchen();
        $this->rate(2, 0);
        $set = $this->rate(3, 1);
        $later = $this->linked(2);
        $this->assertSame(
            'Meets the level this plan asks for. Rated by Rita Reis on 16 October 2026.',
            self::verdict($this->in_plan())[2],
            'The control: the piece is there.'
        );
        api::delete_evidence($set);
        $xpath = $this->in_plan();
        $this->assertSame(['proficient', 'Proficient', 'Meets the level this plan asks for.'], self::verdict($xpath));
        $this->assertSame([''], array_keys(self::listed($xpath)));
        $this->assertSame($later, self::listed($xpath)[''][0]);
        $this->assertSame(0, $xpath->query('//*[@data-region="dim-comp-learner-new"]')->length);
        $this->assertSame('Salads Proficient', self::entries($xpath)[0]);
    }

    /**
     * A course that keeps its ratings from the plans does not change whose judgement the plan's is, and the plan says where
     * the other rating was given.
     *
     * @return void
     */
    public function test_a_rating_of_a_course_that_does_not_push(): void {
        $this->kitchen();
        $plans = $this->rate(3, 0);
        $courses = $this->rate_in_course(2, 1);
        $xpath = $this->in_plan();
        $this->assertSame(
            'Meets the level this plan asks for. Rated by Rita Reis on 15 October 2026.',
            self::verdict($xpath)[2]
        );
        $this->assertSame(['Since the rating 1' => [$courses], 'Behind the rating 1' => [$plans]], self::listed($xpath));
        $this->assertSame(
            ['16 October 2026, 12:00 PM · Rita Reis · Course: Kitchen course'],
            self::words($xpath, "//*[@data-id='{$courses}']//p[2]")
        );
        $this->assertStringContainsString('1 new', self::entries($xpath)[0]);
        $this->assertSame('below', self::verdict($this->in_course())[0], 'The course keeps its own.');
    }

    /**
     * What is stored in the second of a rating came with it: it is not new, in a plan, in a course or in the plan's list, and the
     * rating stands over it. A second later it is new.
     *
     * @return void
     */
    public function test_ties_in_one_second(): void {
        global $DB;
        $this->kitchen();
        $context = \context_course::instance($this->course->id);
        $completed = fn(): int => $this->happened(evidence::ACTION_LOG, 'evidence_coursecompleted', 0, $context, 'Kitchen');
        $before = $completed();
        $plans = $this->rate(3, 0);
        $after = $completed();
        $xpath = $this->in_plan();
        $this->assertSame(['Behind the rating 3' => [$plans, $after, $before]], self::listed($xpath));
        $this->assertSame('Salads Proficient', self::entries($xpath)[0]);

        // Of two ratings of one second the one stored last is in force; core lists a course's the other way round.
        $this->rate_in_course(3, 0);
        $courses = $this->rate_in_course(2, 0);
        $last = $completed();
        $xpath = $this->in_course();
        $this->assertSame('Not yet proficient. Rated by Rita Reis on 15 October 2026.', self::verdict($xpath)[2]);
        $this->assertSame([$courses, $last], array_slice(self::listed($xpath)['Behind the rating 5'], 0, 2));

        $DB->set_field('competency_evidence', 'timecreated', strtotime(self::DAY . ' UTC') + 1, ['id' => $after]);
        $xpath = $this->in_plan();
        $this->assertSame([$after], self::listed($xpath)['Since the rating 1']);
        $this->assertStringContainsString('1 new', self::entries($xpath)[0]);
        $this->assertSame([$after], self::listed($this->in_course())['Since the rating 1']);
    }

    /**
     * A completed plan shows the rating it was completed with, says so, and offers nothing.
     *
     * @return void
     */
    public function test_a_completed_plan_is_frozen(): void {
        global $DB;
        $this->kitchen();
        $this->rate(3, 0);
        $this->linked(1);
        $this->assertSame(1, $this->in_plan()->query('//*[@data-region="dim-comp-learner-new"]')->length, 'The control.');
        $this->setAdminUser();
        api::complete_plan($this->plan);
        $DB->set_field('competency_plan', 'timemodified', strtotime(self::DAY . ' UTC') + 2 * DAYSECS);
        $this->plan = new plan($this->plan->get('id'));
        $this->assertSame('Salads Proficient', self::entries($this->in_plan())[0], 'Nobody rates again in it, so nothing is new.');
        // The learner goes on, out of the plan.
        $this->setUser($this->rater);
        self::dated(api::grade_competency($this->learner->id, $this->competencies[0]->get('id'), 1), 3);

        $xpath = $this->in_plan();
        $this->assertSame([
            'proficient',
            'Proficient',
            'Meets the level this plan asks for. Rated by Rita Reis on 15 October 2026.',
        ], self::verdict($xpath));
        $this->assertSame(['Since the rating 1', 'Behind the rating 1'], array_keys(self::listed($xpath)));
        $this->assertSame(
            [get_string('usercompetencyfrozen', 'tool_lp')],
            self::words($xpath, '//*[@data-region="dim-comp-learner-frozen"]')
        );
        $this->assertSame(0, $xpath->query('//*[@data-region="dim-comp-learner-new"]')->length);
        $this->assertSame(0, $xpath->query('//button[starts-with(@id, "rate_")]')->length, 'Core offers none there.');
        $this->assertSame(0, $xpath->query('//*[@data-region="user-competency-status"]')->length);
        $this->assertTrue(evidence::can_delete_user($this->learner->id), 'Precondition: core offers to delete each piece.');
        $this->assertSame(0, $xpath->query('//*[@data-action="delete-evidence"]')->length, 'The record is frozen.');
        $this->assertSame('Salads Proficient', self::entries($xpath)[0]);
    }

    /**
     * The scale is the competency's own, or its framework's: every value in order, the learner's and the first proficient.
     *
     * @return void
     */
    public function test_the_scale(): void {
        $this->kitchen();
        $this->own_scale(1, implode(',', range('A', 'I')) . ', Ten & more', [7, 8, 9, 10]);
        $this->own_scale(2, 'Not yet assured, Assured', [2]);
        $scale = '//*[@data-region="dim-comp-learner-scale"]/li';
        $expected = [
            // A scale of more than four values is numbered.
            [4, ['Not yet evident', 'Developing', 'Proficient the goal', 'Exemplary'], 'Exemplary', 'proficient'],
            [
                10,
                ['1 A', '2 B', '3 C', '4 D', '5 E', '6 F', '7 G the goal', '8 H', '9 I', '10 Ten & more'],
                'Ten & more',
                'proficient',
            ],
            [1, ['Not yet assured', 'Assured the goal'], 'Not yet assured', 'below'],
        ];
        foreach ($expected as $which => [$grade, $values, $name, $state]) {
            $this->rate($grade, 0, $which);
            $xpath = $this->in_plan($which);
            $this->assertSame($values, self::words($xpath, $scale));
            $current = self::words($xpath, $scale . '[@aria-current="true"]');
            $this->assertCount(1, $current);
            $this->assertStringEndsWith($name, $current[0]);
            $this->assertSame(1, $xpath->query($scale . '[contains(@class, "__value--goal")][contains(., "the goal")]')->length);
            $this->assertSame([$state, $name], array_slice(self::verdict($xpath), 0, 2));
        }
        $this->assertSame(
            ['Salads Exemplary', 'Desserts Ten & more', 'Soups Not yet assured'],
            self::entries($xpath),
            'Each in the words of its own scale.'
        );
    }

    /**
     * The learner on their own pages, and a mentor of theirs, read the same facts and are offered what core offers them.
     *
     * @return void
     */
    public function test_each_reader_is_offered_what_core_offers(): void {
        $this->kitchen();
        $this->rate(3, 0, 0, 'A note.');
        $this->linked(1);
        $offered = static fn(\DOMXPath $xpath): array => [
            $xpath->query('//button[starts-with(@id, "rate_")]')->length,
            $xpath->query('//*[@data-action="delete-evidence"]')->length,
            $xpath->query('//button[@data-action="request-review"]')->length,
        ];
        $strip = '//*[@data-region="dim-comp-learner-new"]';
        $xpath = $this->in_plan();
        $said = self::verdict($xpath);
        $this->assertSame([1, 2, 1], $offered($xpath), 'The control: the manager.');
        $this->assertStringContainsString('Check whether', self::words($xpath, $strip)[0]);

        $this->setUser($this->learner);
        $xpath = $this->in_plan();
        $this->assertSame($said, self::verdict($xpath));
        $this->assertSame([0, 0, 1], $offered($xpath));
        $this->assertSame(['1 new piece of evidence since this rating.'], self::words($xpath, $strip));
        $this->assertSame(['A note.'], self::words($xpath, '//blockquote'));
        foreach ($xpath->query('//a[@data-region="dim-comp-learner-entry"]') as $link) {
            $this->assertStringContainsString('noredirect=1', $link->getAttribute('href'), 'Their links stay on core\'s page.');
        }

        $this->setUser($this->mentor(['moodle/competency:planview', 'moodle/competency:usercompetencyview']));
        $xpath = $this->in_plan();
        $this->assertSame($said, self::verdict($xpath));
        $this->assertSame([0, 0, 0], $offered($xpath));
        $link = $xpath->query('//a[@data-region="dim-comp-learner-entry"]')->item(0)->getAttribute('href');
        $this->assertStringNotContainsString('noredirect', $link);
    }

    /**
     * Who may read a draft plan and not the learner's ratings is refused the list.
     *
     * @return void
     */
    public function test_the_list_is_not_for_who_may_not_read_the_ratings(): void {
        $this->kitchen();
        $this->rate(3);
        $this->plan->set('status', plan::STATUS_DRAFT);
        $this->plan->update();
        $this->setUser($this->mentor(['moodle/competency:planviewdraft']));
        $plan = api::read_plan($this->plan->get('id'));
        $this->assertCount(3, api::list_plan_competencies($plan), 'Precondition: core lists the plan to them.');
        try {
            competencylist::of_plan($plan);
            $this->fail('The ratings were listed.');
        } catch (\required_capability_exception $refused) {
            $this->assertSame('nopermissions', $refused->errorcode);
        }
        $this->setUser($this->rater);
        $this->assertSame('Proficient', competencylist::of_plan($plan)[0]['rating']);
    }

    /**
     * What came since a rating is counted in this learner's evidence, whoever else has the competency.
     *
     * @return void
     */
    public function test_the_list_counts_this_learners_evidence(): void {
        $this->kitchen();
        $this->rate(3, 5);
        $this->setAdminUser();
        $other = self::getDataGenerator()->create_user();
        $competencyid = $this->competencies[0]->get('id');
        self::dated(api::grade_competency($other->id, $competencyid, 3), 0);
        $own = \context_user::instance($other->id);
        $linked = [evidence::ACTION_LOG, 'evidence_evidenceofpriorlearninglinked', 'core_competency', 'Photos'];
        self::dated(api::add_evidence($other->id, $competencyid, $own, ...$linked), 9);
        self::dated(api::grade_competency($other->id, $competencyid, 3), 8);
        $this->assertSame(0, competencylist::of_plan($this->plan)[0]['new']);
        $this->linked(6);
        $this->assertSame(1, competencylist::of_plan($this->plan)[0]['new']);
    }

    /**
     * The rater is named as core's own list of the evidence names them to this reader, and with no way to their profile.
     *
     * @return void
     */
    public function test_the_rater_is_named_as_core_names_them(): void {
        global $PAGE;
        $this->kitchen();
        $this->rate(3);
        $this->setUser($this->learner);
        $this->assertFalse(\core\user::can_view_profile($this->rater), 'Precondition.');
        $xpath = $this->in_plan();
        $summary = new \tool_lp\output\user_competency_summary_in_plan(
            $this->competencies[0]->get('id'),
            $this->plan->get('id')
        );
        $core = $summary->export_for_template($PAGE->get_renderer('tool_lp'))->usercompetencysummary->evidence[0]->actionuser;
        $this->assertSame('Rita Reis', $core->fullname);
        $this->assertStringContainsString($core->fullname, self::verdict($xpath)[2]);
        $this->assertSame(0, $xpath->query('//a[contains(@href, "/user/")]')->length);
        $this->assertStringNotContainsString($this->rater->email, $xpath->document->saveHTML());
    }

    /**
     * In a course: its activities and the plans as core lists them, and the other competencies under the title.
     *
     * @return void
     */
    public function test_what_is_beside_a_competency_of_a_course(): void {
        $this->kitchen();
        $page = self::getDataGenerator()->create_module('page', ['course' => $this->course->id, 'name' => 'Signs']);
        self::getDataGenerator()->get_plugin_generator('core_competency')->create_course_module_competency([
            'cmid' => $page->cmid,
            'competencyid' => $this->competencies[1]->get('id'),
        ]);
        $this->setUser($this->rater);
        $xpath = $this->in_course(1);
        $this->assertSame(['Desserts'], self::words($xpath, '//h2'));
        $this->assertSame('Cookery · DISH1', self::words($xpath, '//*[@data-region="competency-summary"]//p')[0]);
        $this->assertSame(['Signs'], self::words($xpath, '//*[@data-region="coursecompetencyactivities"]/li/a'));
        $this->assertSame(['Kitchen plan'], self::words($xpath, '//a[contains(@href, "/admin/tool/lp/plan.php?id=")]'));
        $this->assertSame(['Salads', 'Desserts', 'Soups'], self::words($xpath, '//a[contains(@class, "dropdown-item")]'));
        $this->assertSame(['Desserts'], self::words($xpath, '//a[@aria-current="page"]'));
        $button = '//button[@data-bs-toggle="dropdown"]';
        $this->assertSame('Desserts: choose another competency', $xpath->query($button)->item(0)->getAttribute('aria-label'));
        // Bootstrap looks for the list inside the button's own parent.
        foreach ([$xpath, $this->in_plan()] as $page) {
            $this->assertSame(1, $page->query($button)->length);
            $this->assertSame(1, $page->query($button . '/../div[contains(@class, "dropdown-menu")]')->length);
        }
        $steps = '//nav[@aria-label="Competencies of this course"]';
        $this->assertSame(['2 of 3'], self::words($xpath, $steps . '/span[not(@aria-hidden)]'));
        $found = [];
        foreach ($xpath->query($steps . '/a') as $step) {
            parse_str(parse_url($step->getAttribute('href'), PHP_URL_QUERY), $query);
            $found[$step->getAttribute('aria-label')] = [$query['competencyid'], $query['userid'], $query['courseid']];
        }
        $here = [(string) $this->learner->id, (string) $this->course->id];
        $this->assertSame([
            'Previous competency: Salads' => [(string) $this->competencies[0]->get('id'), ...$here],
            'Next competency: Soups' => [(string) $this->competencies[2]->get('id'), ...$here],
        ], $found);
        $this->assertSame(0, $xpath->query('//details[@data-key="comments"]')->length, 'Core has none in a course.');
        $this->assertSame(0, $xpath->query('//details[@data-key="about"][@open]')->length);
    }

    /**
     * A competency under another says which; one at the top of its framework, the framework.
     *
     * @return void
     */
    public function test_what_a_competency_hangs_from(): void {
        $this->kitchen();
        $this->setAdminUser();
        api::set_parent_competency($this->competencies[1]->get('id'), $this->competencies[0]->get('id'));
        $path = '//*[@data-region="competency-summary"]//p';
        $this->setUser($this->learner);
        $this->assertSame('Salads · DISH1', self::words($this->in_plan(1), $path)[0]);
        $this->assertSame('Cookery · DISH0', self::words($this->in_plan(), $path)[0]);
    }

    /**
     * A reader of the class goes on to another competency in the group the page is read under, and a redraw keeps it.
     *
     * @return void
     */
    public function test_the_links_of_a_course_keep_the_group(): void {
        $this->kitchen();
        update_course((object) ['id' => $this->course->id, 'groupmode' => VISIBLEGROUPS]);
        $this->course = get_course($this->course->id);
        $group = self::getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group->id, $this->learner->id);
        $this->setUser(self::getDataGenerator()->create_and_enrol($this->course, 'teacher'));
        $_GET['group'] = $group->id;
        groups_get_course_group($this->course, true);
        unset($_GET['group']);
        $links = '//a[contains(@class, "dropdown-item")][contains(@href, "group=' . $group->id . '")]';
        $this->assertSame(3, $this->in_course()->query($links)->length);

        $answer = $this->redraw(['courseid' => $this->course->id, 'groupid' => $group->id]);
        $this->assertFalse($answer['error'], json_encode($answer));
        $this->assertSame(3, self::parse($answer['data']['html'])->query($links)->length);
    }

    /**
     * A redraw answers what the page shows, and with its scripts.
     *
     * @return void
     */
    public function test_a_redraw_is_the_page(): void {
        $this->kitchen();
        $this->rate(3);
        $this->linked(1);
        // The ids are of the render, and so are the comments'.
        $plain = static fn(\DOMXPath $xpath): string => preg_replace(
            ['/[0-9a-f]{13,}\w*/', '/\s+/'],
            ['', ' '],
            $xpath->document->saveHTML($xpath->query('//*[@data-region="dim-comp-learner"]')->item(0))
        );
        foreach (['planid' => $this->plan->get('id'), 'courseid' => $this->course->id] as $name => $id) {
            $page = $plain($name === 'planid' ? $this->in_plan() : $this->in_course());
            $answer = $this->redraw([$name => $id, 'groupid' => -1]);
            $this->assertFalse($answer['error'], json_encode($answer));
            $this->assertSame($page, $plain(self::parse($answer['data']['html'])), $name);
            $this->assertStringContainsString('theme_dimensions/learnercompetency', $answer['data']['javascript'], $name);
        }
    }

    /**
     * What the service refuses: each call is the accepted one but for one thing.
     *
     * @return void
     */
    public function test_what_a_redraw_refuses(): void {
        $this->kitchen();
        $this->rate(3);
        $generator = self::getDataGenerator();
        $lpg = $generator->get_plugin_generator('core_competency');
        $this->setAdminUser();
        $other = $generator->create_user();
        $theirs = $lpg->create_plan(['userid' => $other->id, 'status' => plan::STATUS_ACTIVE]);
        $lpg->create_plan_competency(['planid' => $theirs->get('id'), 'competencyid' => $this->competencies[0]->get('id')]);
        $stray = $lpg->create_competency(['competencyframeworkid' => $this->competencies[0]->get('competencyframeworkid')]);
        $plan = ['planid' => $this->plan->get('id')];
        $course = ['courseid' => $this->course->id];
        $refused = function (string $why, array $args, ?\context $context = null): void {
            $answer = $this->redraw($args, $context);
            $this->assertTrue($answer['error'], $why);
            $this->assertArrayNotHasKey('data', $answer, $why);
        };

        $this->setUser($this->rater);
        $this->assertFalse($this->redraw($plan)['error'], 'The control: the plan.');
        $this->assertFalse($this->redraw($course)['error'], 'The control: the course.');
        $refused('A plan of somebody else than the context\'s.', ['planid' => $theirs->get('id')]);
        $refused('A context that is not a person\'s.', $plan, \context_system::instance());
        $refused('A plan and a course.', $plan + $course);
        $refused('Neither.', []);
        $refused('A competency the plan has not.', $plan + ['competencyid' => $stray->get('id')]);
        $refused('A competency the course has not.', $course + ['competencyid' => $stray->get('id')]);
        $refused('Somebody who is not in the course.', $course, \context_user::instance($other->id));
        $teacher = $generator->create_and_enrol($this->course, 'teacher');
        $refused('Somebody the course does not rate.', $course, \context_user::instance($teacher->id));

        $this->setUser($other);
        $refused('Somebody else\'s plan.', $plan);
        $refused('Somebody else in a course.', $course);
        $this->setUser($this->learner);
        $this->assertFalse($this->redraw($plan)['error'], 'The learner, their own.');
    }

    /**
     * The learner is a person's context's and no other's: a course whose number is a learner's names nobody.
     *
     * @return void
     */
    public function test_a_redraw_takes_the_learner_from_a_persons_context_alone(): void {
        global $DB;
        $this->kitchen();
        $this->setAdminUser();
        $twin = clone $this->learner;
        $twin->id = $this->course->id;
        $twin->username = 'twin';
        $DB->import_record('user', array_intersect_key((array) $twin, $DB->get_columns('user')));
        $lpg = self::getDataGenerator()->get_plugin_generator('core_competency');
        $plan = $lpg->create_plan(['userid' => $twin->id, 'status' => plan::STATUS_ACTIVE]);
        $lpg->create_plan_competency(['planid' => $plan->get('id'), 'competencyid' => $this->competencies[0]->get('id')]);
        $args = ['planid' => $plan->get('id')];
        $this->assertFalse($this->redraw($args, \context_user::instance($twin->id))['error'], 'The control.');
        $this->assertTrue($this->redraw($args, \context_course::instance($this->course->id))['error']);
    }

    /**
     * The guest is refused, whatever a guest was let do.
     *
     * @return void
     */
    public function test_a_redraw_is_not_for_the_guest_whatever_the_role(): void {
        $this->kitchen();
        $this->rate(3);
        $guestrole = (int) get_config('moodle', 'guestroleid');
        foreach (['planview', 'usercompetencyview'] as $capability) {
            assign_capability("moodle/competency:{$capability}", CAP_ALLOW, $guestrole, \context_system::instance());
        }
        accesslib_clear_all_caches_for_unit_testing();
        $this->setGuestUser();
        $this->assertTrue(user_competency::can_read_user($this->learner->id), 'Precondition: only the account can refuse.');
        $answer = $this->redraw(['planid' => $this->plan->get('id')]);
        $this->assertTrue($answer['error']);
        $this->assertSame('requireloginerror', $answer['exception']->errorcode);
    }

    /**
     * A tutor of separate groups: core's page shows them another learner in the place of one of another group, and the service
     * refuses that one.
     *
     * @return void
     */
    public function test_a_redraw_keeps_to_the_tutors_group(): void {
        $this->kitchen();
        update_course((object) ['id' => $this->course->id, 'groupmode' => SEPARATEGROUPS]);
        $generator = self::getDataGenerator();
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $mine = $generator->create_group(['courseid' => $this->course->id]);
        $others = $generator->create_group(['courseid' => $this->course->id]);
        groups_add_member($mine->id, $tutor->id);
        groups_add_member($others->id, $this->learner->id);
        $this->setUser($tutor);
        $this->assertTrue(
            user_competency::can_read_user_in_course($this->learner->id, $this->course->id),
            'Precondition: core\'s own service reads anybody of the course to them.'
        );
        foreach ([-1, $mine->id, $others->id, 0] as $groupid) {
            $answer = $this->redraw(['courseid' => $this->course->id, 'groupid' => $groupid]);
            $this->assertTrue($answer['error'], "Group {$groupid}.");
        }
        groups_add_member($mine->id, $this->learner->id);
        $this->assertFalse($this->redraw(['courseid' => $this->course->id, 'groupid' => $mine->id])['error'], 'The control.');
        $answer = $this->redraw(['courseid' => $this->course->id, 'groupid' => $others->id]);
        $this->assertTrue($answer['error'], 'A group of others is not theirs to name.');

        // Whoever is in no group is core's group 0, which is everybody: a mentor, for one.
        groups_remove_member($mine->id, $tutor->id);
        $this->assertFalse($this->redraw(['courseid' => $this->course->id])['error'], 'As core\'s page.');
    }

    /**
     * Who may not read the learner's ratings in the course gets one answer, whoever is in it and in which group, and whether the
     * course exists: it tells nobody who is enrolled where.
     *
     * @return void
     */
    public function test_a_refused_redraw_tells_nothing_of_the_course(): void {
        $this->kitchen();
        update_course((object) ['id' => $this->course->id, 'groupmode' => SEPARATEGROUPS, 'visible' => 0]);
        $generator = self::getDataGenerator();
        $in = $generator->create_group(['courseid' => $this->course->id]);
        $out = $generator->create_group(['courseid' => $this->course->id]);
        groups_add_member($in->id, $this->learner->id);
        $stranger = $generator->create_user();
        $asked = [
            'of the course' => [$this->learner, $this->course->id, -1],
            'of the group named' => [$this->learner, $this->course->id, $in->id],
            'of another group' => [$this->learner, $this->course->id, $out->id],
            'not of the course' => [$stranger, $this->course->id, -1],
            'of a course there is not' => [$this->learner, $this->course->id + 1000, -1],
        ];
        $classmate = $generator->create_and_enrol($this->course, 'student');
        foreach (['a stranger' => $generator->create_user(), 'a classmate' => $classmate] as $who => $reader) {
            $this->setUser($reader);
            $answers = [];
            foreach ($asked as $case => [$learner, $courseid, $groupid]) {
                $args = ['courseid' => $courseid, 'groupid' => $groupid];
                $answer = $this->redraw($args, \context_user::instance($learner->id));
                $this->assertTrue($answer['error'], "{$who}: {$case}");
                $answers[$case] = [$answer['exception']->errorcode, $answer['exception']->message];
            }
            $this->assertCount(1, array_unique($answers, SORT_REGULAR), "{$who}: " . json_encode($answers));
            $this->assertSame('nopermissions', $answers['of the course'][0]);
        }
        $this->setUser($this->rater);
        $this->assertFalse($this->redraw(['courseid' => $this->course->id, 'groupid' => $in->id])['error'], 'The control.');
        $answer = $this->redraw(['courseid' => $this->course->id], \context_user::instance($stranger->id));
        $this->assertSame('invalidparameter', $answer['exception']->errorcode, 'A reader of the class is told who is not in it.');
    }

    /**
     * A membership core hides from a reader is not told: its page would not list the learner under that group, which shows each
     * of its members their own membership alone.
     *
     * @return void
     */
    public function test_a_redraw_does_not_tell_a_hidden_membership(): void {
        $this->kitchen();
        update_course((object) ['id' => $this->course->id, 'groupmode' => VISIBLEGROUPS]);
        $generator = self::getDataGenerator();
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $group = $generator->create_group([
            'courseid' => $this->course->id,
            'visibility' => GROUPS_VISIBILITY_OWN,
            'participation' => false,
        ]);
        groups_add_member($group->id, $this->learner->id);
        groups_add_member($group->id, $tutor->id);
        $context = \context_course::instance($this->course->id);
        $role = create_role('Tutor', 'dimtutor', '');
        assign_capability('moodle/course:viewhiddengroups', CAP_PROHIBIT, $role, $context->id);
        role_assign($role, $tutor->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        $args = ['courseid' => $this->course->id, 'groupid' => $group->id];
        $gradable = 'moodle/competency:coursecompetencygradable';
        $listed = static fn(): array => array_keys(get_enrolled_users($context, $gradable, $group->id, 'u.id'));

        $this->setUser($tutor);
        $this->assertArrayHasKey($group->id, groups_get_all_groups($this->course->id), 'Precondition: they may name the group.');
        $this->assertSame([], $listed(), 'Precondition: core lists nobody of it to them.');
        $this->assertFalse($this->redraw(['groupid' => 0] + $args)['error'], 'The control: under no group.');
        $this->assertTrue($this->redraw($args)['error']);
        $this->setUser($this->rater);
        $this->assertSame([(int) $this->learner->id], $listed(), 'Precondition: core lists them to a manager.');
        $this->assertFalse($this->redraw($args)['error'], 'The control: a reader of hidden memberships.');
    }

    /**
     * Texts people write are escaped once, wherever they are said.
     *
     * @return void
     */
    public function test_texts_are_escaped_once(): void {
        global $DB;
        $this->kitchen();
        $this->setAdminUser();
        foreach ($this->competencies as $competency) {
            $competency->set('shortname', 'Fish & chips');
            $competency->update();
        }
        $this->plan->set('name', 'Plan & menu');
        $this->plan->update();
        $rated = $this->rate(3);
        // Core takes the tags out of a note as it comes in; what is stored is not taken for clean.
        $DB->set_field('competency_evidence', 'note', '<b>Less</b> than 3 < 4 & done', ['id' => $rated]);
        $this->linked(1, 'Menu & <b>photos</b>');
        foreach ([$this->in_plan(), $this->in_course()] as $xpath) {
            $this->assertSame(['Fish & chips'], self::words($xpath, '//h2'));
            $this->assertSame('Fish & chips', self::words($xpath, '//a[contains(@class, "dropdown-item")]')[1]);
            $this->assertStringNotContainsString('&amp;amp;', $xpath->document->saveHTML());
            $this->assertSame(0, $xpath->query('//b|//i[not(@class)]')->length);
        }
        $xpath = $this->in_plan();
        $this->assertSame(['<b>Less</b> than 3 < 4 & done'], self::words($xpath, '//blockquote'));
        $this->assertSame(
            ["The evidence of prior learning 'Menu & photos' was linked."],
            self::words($xpath, '//*[@data-key="since"]//p[1]')
        );
        $this->assertSame(['15 October 2026, 12:00 PM · Rita Reis'], self::words($xpath, '//*[@data-key="behind"]//p[2]'));
    }

    /**
     * The review as core has it: what may be asked, its status with who reviews, and one node around the buttons.
     *
     * @return void
     */
    public function test_the_review(): void {
        $this->kitchen();
        $this->rate(2);
        $status = '//*[@data-region="user-competency-status"]';
        $actions = static fn(\DOMXPath $xpath): array => array_map(
            static fn(\DOMElement $button): string => $button->getAttribute('data-action'),
            iterator_to_array($xpath->query($status . '//button'), false)
        );
        $words = '//*[@data-region="dim-comp-learner-status"]';
        $xpath = $this->in_plan();
        $this->assertSame(['request-review'], $actions($xpath));
        $this->assertSame(0, $xpath->query($words)->length, 'An idle competency has no status to say.');
        $head = '//*[contains(@class, "dim-comp-learner__actions")]';
        $this->assertSame(2, $xpath->query($head . '//button')->length, 'Beside Rate, at the head of the card.');
        $nodes = $xpath->query($status . '//ancestor::*[@data-node="user-competency"]');
        $this->assertSame(1, $nodes->length);
        $this->assertSame([(string) $this->learner->id, (string) $this->competencies[0]->get('id')], [
            $nodes->item(0)->getAttribute('data-userid'),
            $nodes->item(0)->getAttribute('data-competencyid'),
        ]);

        api::user_competency_request_review($this->learner->id, $this->competencies[0]->get('id'));
        $xpath = $this->in_plan();
        $this->assertSame(['start-review', 'cancel-review-request'], $actions($xpath));
        $this->assertSame(['Waiting for review'], self::words($xpath, $words));
        $this->assertSame(1, $xpath->query($head . '//button')->length, 'Rate alone is left at the head.');
        $this->assertSame(1, $xpath->query(
            '//*[@data-region="dim-comp-learner-scale"]/following-sibling::*[@data-region="user-competency-status"]'
        )->length, 'The review is a band under the scale.');
        api::user_competency_start_review($this->learner->id, $this->competencies[0]->get('id'));
        $xpath = $this->in_plan();
        $this->assertSame(['stop-review'], $actions($xpath));
        $this->assertSame(['In review with Rita Reis'], self::words($xpath, $words));
    }

    /**
     * Comments are told to whom core shows them, folded while there are none.
     *
     * @return void
     */
    public function test_the_comments(): void {
        $this->kitchen();
        $this->rate(2);
        $fold = '//details[@data-key="comments"]';
        $xpath = $this->in_plan();
        $this->assertSame([1, 0], [$xpath->query($fold)->length, $xpath->query($fold . '[@open]')->length]);
        $mentor = $this->mentor(['moodle/competency:planview', 'moodle/competency:usercompetencyview']);
        $this->setUser($mentor);
        $this->assertSame(0, $this->in_plan()->query($fold)->length, 'Nothing to read, and they may not write.');
        $this->setUser($this->rater);
        $uc = user_competency::get_record(['userid' => $this->learner->id, 'competencyid' => $this->competencies[0]->get('id')]);
        $uc->get_comment_object()->add('Well done.');
        $xpath = $this->in_plan();
        $this->assertSame(1, $xpath->query($fold . '[@open]')->length);
        $this->assertSame(['1'], self::words($xpath, $fold . '//*[@class="comment-link-count"]'));

        $this->assertSame(1, $xpath->query($fold . '//textarea')->length);
        $this->setUser($mentor);
        $xpath = $this->in_plan();
        $this->assertSame([1, 0], [$xpath->query($fold)->length, $xpath->query($fold . '//textarea')->length]);
    }

    /**
     * A group shows its first twenty pieces and says how many more it opens; the total is in its title.
     *
     * @return void
     */
    public function test_a_long_history_opens_in_place(): void {
        $this->kitchen();
        $this->rate(3, 0);
        for ($i = 1; $i <= 25; $i++) {
            $this->linked($i, "Photo {$i}");
        }
        $xpath = $this->in_plan();
        $groups = self::listed($xpath);
        $this->assertSame(['Since the rating 25', 'Behind the rating 1'], array_keys($groups));
        $this->assertCount(20, $groups['Since the rating 25']);
        $rest = '//details[@data-key="since"]';
        $this->assertSame(['Show 5 more'], self::words($xpath, $rest . '/summary/span[1]'));
        $this->assertSame(5, $xpath->query($rest . '//*[@data-region="evidence"]')->length);
        $this->assertSame(
            ['25 new pieces of evidence since this rating. Check whether the rating still holds.'],
            self::words($xpath, '//*[@data-region="dim-comp-learner-new"]')
        );
        $this->assertSame(0, $xpath->query('//*[@data-region="evidence"]//*[@data-region="evidence"]')->length);
    }

    /**
     * Neither more competencies nor more evidence cost a statement beyond core's own export.
     *
     * @return void
     */
    public function test_the_cost_does_not_grow(): void {
        global $DB, $PAGE;
        $this->kitchen(12);
        $extra = function (bool $plan) use ($DB, &$PAGE): int {
            $plan ? $this->in_plan() : $this->in_course();
            $output = $PAGE->get_renderer('tool_lp');
            $id = $this->competencies[0]->get('id');
            $core = $plan ? new \tool_lp\output\user_competency_summary_in_plan($id, $this->plan->get('id'))
                : new \tool_lp\output\user_competency_summary_in_course($this->learner->id, $id, $this->course->id);
            $start = $DB->perf_get_reads();
            $core->export_for_template($output);
            $cores = $DB->perf_get_reads() - $start;
            $start = $DB->perf_get_reads();
            $output->render($core);

            return $DB->perf_get_reads() - $start - $cores;
        };
        $fill = function (int $which, int $pieces): void {
            $this->rate(3, 0, $which);
            $context = \context_course::instance($this->course->id);
            for ($i = 1; $i <= $pieces; $i++) {
                $this->happened(evidence::ACTION_LOG, 'evidence_coursecompleted', $i, $context, 'Kitchen', $which);
            }
        };
        $fill(0, 1);
        $few = [$extra(true), $extra(false)];
        for ($which = 1; $which < 12; $which++) {
            $fill($which, 3);
        }
        $fill(0, 30);
        $many = [$extra(true), $extra(false)];
        $this->assertEqualsWithDelta($few[0], $many[0], 2, 'In a plan.');
        $this->assertEqualsWithDelta($few[1], $many[1], 2, 'In a course.');
    }

    /**
     * Every hook core's modules and Behat steps read on the two pages is still in core's own templates and in the theme's.
     *
     * @return void
     */
    public function test_cores_hooks_are_kept(): void {
        global $CFG;
        $core = '';
        $names = ['user_competency_summary_in_plan', 'user_competency_summary_in_course', 'evidence_summary', 'competency_summary'];
        foreach ($names as $name) {
            $core .= file_get_contents("{$CFG->dirroot}/admin/tool/lp/templates/{$name}.mustache");
        }
        $own = '';
        foreach (['', '_evidence'] as $part) {
            $own .= file_get_contents("{$CFG->dirroot}/theme/dimensions/templates/competency_learner{$part}.mustache");
        }
        $hooks = [
            'data-region="user-competency-full-info"',
            'data-node="user-competency"',
            'data-region="competency-summary"',
            'data-region="user-competency-status"',
            'data-region="evidence-listing"',
            'data-region="coursecompetencyactivities"',
            'data-region="evidence"',
            'data-action="request-review"',
            'data-action="cancel-review-request"',
            'data-action="start-review"',
            'data-action="stop-review"',
            'data-action="delete-evidence"',
            'id="rate_{{uniqid}}"',
            'id="competency_link_{{',
        ];
        foreach ($hooks as $hook) {
            $this->assertStringContainsString($hook, $core, 'Core no longer writes it.');
            $this->assertStringContainsString($hook, $own);
        }
        $module = file_get_contents("{$CFG->dirroot}/theme/dimensions/amd/src/learnercompetency.js");
        $this->assertStringContainsString("'" . learner_competency::FRAGMENT . "'", $module);
        $this->assertTrue(function_exists('theme_dimensions_output_fragment_' . learner_competency::FRAGMENT));
    }
}
