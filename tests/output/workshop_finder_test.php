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
 * Theme Dimensions - Tests for the search of the people of a Workshop activity, by who sent a work and by who assessed it
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\local\workshop_fixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/workshop_fixture.php');
require_once(__DIR__ . '/workshop_page_reader.php');

/**
 * What each of the two lists says once the activity is closed, whom a search finds, and whose name it tells to whom.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(workshop_finder::class)]
#[CoversClass(workshop_grades::class)]
#[CoversClass(workshop_staff_page::class)]
#[CoversClass(mod_workshop_renderer::class)]
final class workshop_finder_test extends \advanced_testcase {
    use workshop_fixture;
    use workshop_page_reader;

    /** @var string The card of the grades. */
    private const CARD = '//section[@id="dim-workshop-grades"]';

    /** @var string The works of who sent them, one per row. */
    private const SENT = self::CARD . '/ul[.dim-workshop-sent]/li';

    /** @var string The people who assessed, one per row. */
    private const ASSESSED = self::CARD . '/ul[.dim-workshop-assessed]/li';

    /** @var string The two questions, with their counts. */
    private const TABS = self::CARD . '//nav/a';

    /** @var string The box to type in. */
    private const BOX = self::CARD . '//input[@name="wssearch"]';

    /** @var \stdClass The teacher whose page is read. */
    private \stdClass $teacher;

    /** @var \stdClass A third learner, who left an assessment undone. */
    private \stdClass $third;

    /** @var \stdClass A learner who sent nothing and assessed nothing. */
    private \stdClass $away;

    /** @var \workshop The activity, closed. */
    private \workshop $workshop;

    /** @var array The works by their author: `lena`, `cora` and `zoe`. */
    private array $works;

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->set_up_course();
        $generator = $this->getDataGenerator();
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->third = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Zoé', 'lastname' => 'Third']);
        $this->away = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Abe', 'lastname' => 'Away']);
        $this->setUser($this->teacher);
        $this->workshop = $this->activity(\workshop::PHASE_CLOSED, ['strategy' => 'accumulative', 'grade' => 80]);
        $this->works = [
            'lena' => $this->work($this->workshop, $this->learner, 'Maps < & places'),
            'cora' => $this->work($this->workshop, $this->colleague, 'Fractions'),
            'zoe' => $this->work($this->workshop, $this->third, 'Ballads'),
        ];
        $this->assessment($this->works['lena'], $this->colleague, 100.0, ['gradinggrade' => 50]);
        $this->assessment($this->works['lena'], $this->third, 20.0, ['gradinggrade' => 100]);
        $this->assessment($this->works['cora'], $this->learner, 70.0);
        $this->assessment($this->works['cora'], $this->third);
        $this->assessment($this->works['zoe'], $this->learner, 65.0);
        $this->workshop->aggregate_submission_grades();
        foreach ([[$this->learner, 90], [$this->colleague, 50], [$this->third, 75]] as [$person, $grade]) {
            $DB->insert_record('workshop_aggregations', [
                'workshopid' => $this->workshop->id, 'userid' => $person->id, 'gradinggrade' => $grade,
            ]);
        }
    }

    #[\Override]
    protected function tearDown(): void {
        $_GET = [];
        parent::tearDown();
    }

    /**
     * Give the teachers' role a capability in the activity, or take it away.
     *
     * @param string $capability The capability.
     * @param int $permission CAP_ALLOW or CAP_PREVENT.
     */
    private function teachers_may(string $capability, int $permission): void {
        global $DB;
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability($capability, $permission, $role, $this->workshop->context->id, true);
    }

    /**
     * The titles the list of who sent shows, in its order, for an address.
     *
     * @param array $params What the address asks for.
     * @return array
     */
    private function titles(array $params = []): array {
        return self::texts($this->page($this->workshop, $params), self::SENT . '/span[.dim-workshop-gradelist__work]/a');
    }

    /**
     * The names the list of who assessed shows, in its order, for an address.
     *
     * @param array $params What the address asks for.
     * @return array
     */
    private function names(array $params = []): array {
        return self::texts($this->page($this->workshop, ['wsshow' => 'assessed'] + $params), self::ASSESSED . '//strong');
    }

    /**
     * Each work with its grade and who assessed it, and who sent none; core's report waits folded.
     */
    public function test_who_sent(): void {
        $html = $this->page($this->workshop);
        $this->assertSame(['Who sent 4', 'Who assessed 3'], self::texts($html, self::TABS));
        $this->assertSame(['Who sent 4'], self::texts($html, self::TABS . '[@aria-current="true"]'));
        $row = self::SENT . '[.//a[contains(., "Maps")]]';
        $this->assertSame(['Maps < & places'], self::texts($html, $row . '/span[.dim-workshop-gradelist__work]/a'));
        $this->assertStringNotContainsString('&amp;amp;', $html, 'a title is escaped once');
        $this->assertSame(['Lena Own'], self::texts($html, $row . '//span[.dim-workshop-works__meta]'));
        $this->assertSame(['Cora League 80', 'Zoé Third 16'], self::texts($html, $row . '//div[.dim-workshop-by]//li'));
        $this->assertSame(['Grade of the work: 48 of 80'], self::texts($html, $row . '/span[.dim-workshop-gradelist__grade]'));
        $row = self::SENT . '[.//a[contains(., "Fractions")]]';
        $this->assertSame(['Lena Own 56', 'Zoé Third not done'], self::texts($html, $row . '//div[.dim-workshop-by]//li'));
        $row = self::SENT . '[.//span[.="Abe Away"]]';
        $this->assertSame(['Not sent'], self::texts($html, $row . '//span[.dim-workshop-status]'));
        $this->assertSame([], self::find($html, $row . '//a'));
        $this->assertSame([], self::find($html, '//ul[.dim-workshop-signs]'), 'nothing is left to review');
        $this->assertCount(1, self::find($html, '//details[.dim-workshop-fold][not(@open)]'), 'core\'s report');
    }

    /**
     * Each assessor with the works they were given, the grade they gave to each and what they earned for it.
     */
    public function test_who_assessed(): void {
        $html = $this->page($this->workshop, ['wsshow' => 'assessed']);
        $row = self::ASSESSED . '[.//strong[.="Zoé Third"]]';
        $this->assertSame(
            ['Received 2 works, left 1 undone'],
            self::texts($html, $row . '//span[.dim-workshop-works__meta]')
        );
        $this->assertSame(['15 of 20 as assessor'], self::texts($html, $row . '//span[.dim-workshop-gradelist__grade]'));
        $this->assertSame(
            ['Maps < & places by Lena Own gave 16 of 80 earned 20 of 20', 'Fractions by Cora League Not done'],
            self::texts($html, $row . '/ul/li')
        );
        $this->assertSame([], self::find($html, self::ASSESSED . '[.//strong[.="Abe Away"]]'), 'nobody gave them a work');
    }

    /**
     * What is typed is looked for without its accents or capitals, in the names and the titles, and stays in the box.
     *
     * @param array $params What the address asks for.
     * @param array $titles The works found by who sent them.
     * @param array $names The people found by who assessed.
     */
    #[DataProvider('searches')]
    public function test_a_search(array $params, array $titles, array $names): void {
        $this->assertSame($titles, $this->titles($params));
        $this->assertSame($names, $this->names($params));
        $html = $this->page($this->workshop, $params);
        $this->assertSame([$params['wssearch']], self::texts($html, self::BOX . '/@value'));
    }

    /**
     * What is typed, and what it finds in each list.
     *
     * @return array
     */
    public static function searches(): array {
        return [
            'a name without its accent' => [['wssearch' => 'zoe'], ['Ballads'], ['Zoé Third']],
            'a part of a title' => [['wssearch' => 'FRACT'], ['Fractions'], []],
            'what is in no name' => [['wssearch' => 'nobody'], [], []],
            'a sign with no letter for it' => [['wssearch' => '🎈'], [], []],
        ];
    }

    /**
     * A name that is not in a list is offered in the other one, and only when it is there.
     */
    public function test_the_other_list_is_offered(): void {
        $offered = self::CARD . '//a[contains(., "Look in")]';
        $html = $this->page($this->workshop, ['wsshow' => 'assessed', 'wssearch' => 'abe']);
        $this->assertSame(['Look in "Who sent"'], self::texts($html, $offered));
        $html = $this->page($this->workshop, ['wsshow' => 'assessed', 'wssearch' => 'nobody']);
        $this->assertSame([], self::find($html, $offered));
        $this->assertStringContainsString('Nobody with this name received works to assess.', $html);
    }

    /**
     * A press on an assessor lists their works, and a press on the author of one goes back to that author's work.
     */
    public function test_a_name_leads_to_the_other_list(): void {
        $html = $this->page($this->workshop);
        $link = self::SENT . '[.//a[contains(., "Maps")]]//div[.dim-workshop-by]//a[contains(., "Zoé")]/@href';
        $url = new \core\url(self::texts($html, $link)[0]);
        $this->assertSame('assessed', $url->get_param('wsshow'));
        $html = $this->page($this->workshop, $url->params());
        $this->assertSame(['Zoé Third'], self::texts($html, self::ASSESSED . '//strong'));
        $this->assertSame(['Zoé Third'], self::texts($html, self::BOX . '/@value'), 'the box says who it is');
        $url = new \core\url(self::texts($html, self::ASSESSED . '//a[contains(., "Cora")]/@href')[0]);
        $this->assertSame(['Fractions'], $this->titles($url->params()));
    }

    /**
     * The situations and the orders, where a work without a grade comes last either way.
     */
    public function test_the_situations_and_the_orders(): void {
        $this->assertSame(['Fractions'], $this->titles(['wsstate' => 'left']));
        $html = $this->page($this->workshop, ['wsstate' => 'none']);
        $this->assertSame(['Abe Away'], self::texts($html, self::SENT . '//span[.dim-workshop-works__meta]'));
        $this->assertStringContainsString('1 of 4', self::texts($html, self::CARD)[0]);
        $this->assertSame(['Zoé Third'], $this->names(['wsstate' => 'left']));
        $this->assertCount(3, $this->names(['wsstate' => 'none']), 'a situation of the other list is not asked of this one');
        $this->assertSame(['Fractions', 'Ballads', 'Maps < & places'], $this->titles(['wsorder' => 'high']));
        $this->assertSame(['Maps < & places', 'Ballads', 'Fractions'], $this->titles(['wsorder' => 'low']));
        $this->assertSame(['Lena Own', 'Zoé Third', 'Cora League'], $this->names(['wsorder' => 'high']));
        $html = $this->page($this->workshop, ['wsorder' => 'low']);
        $last = self::find($html, self::SENT);
        $this->assertStringContainsString('Abe Away', end($last)->textContent);
    }

    /**
     * A long list begins with a few rows, and the rest is one press away, in pages.
     */
    public function test_a_long_list_begins_short(): void {
        for ($number = 1; $number <= 20; $number++) {
            $this->work($this->workshop, $this->another(), 'Work ' . $number);
        }
        $html = $this->page($this->workshop);
        $this->assertCount(5, self::find($html, self::SENT));
        $this->assertSame(['Show the other 19'], self::texts($html, self::CARD . '/p/a[.btn]'));
        $url = new \core\url(self::texts($html, self::CARD . '/p/a[.btn]/@href')[0]);
        $html = $this->page($this->workshop, $url->params());
        $this->assertCount(20, self::find($html, self::SENT));
        $html = $this->page($this->workshop, $url->params() + ['wspage' => 1]);
        $this->assertCount(4, self::find($html, self::SENT));
    }

    /**
     * A search for a zero is kept by the links of the page, where an empty one is not carried.
     */
    public function test_a_search_for_a_zero(): void {
        for ($number = 10; $number <= 80; $number += 10) {
            $this->work($this->workshop, $this->another(), 'Work ' . $number);
        }
        $html = $this->page($this->workshop, ['wssearch' => '0']);
        $url = new \core\url(self::texts($html, self::CARD . '/p/a[.btn]/@href')[0]);
        $this->assertSame('0', $url->get_param('wssearch'));
        $this->assertCount(8, $this->titles($url->params()));
        $this->assertStringNotContainsString('wssearch', self::texts($this->page($this->workshop), self::TABS . '/@href')[1]);
    }

    /**
     * Who assessed without being one of the learners is found too, and the sign of what they left leads to them.
     */
    public function test_an_assessor_who_is_no_learner(): void {
        global $DB;
        $this->assessment($this->works['zoe'], $this->teacher);
        $name = fullname($this->teacher);
        $this->assertSame([$name], $this->names(['wsby' => $this->teacher->id]));
        $this->assertSame([$name], $this->names(['wssearch' => $name]));
        $DB->set_field('workshop', 'phase', \workshop::PHASE_EVALUATION, ['id' => $this->workshop->id]);
        $html = $this->page($this->workshop);
        $link = '//ul[.dim-workshop-signs]//a[contains(., "' . $name . '")]/@href';
        $url = new \core\url(self::texts($html, $link)[0]);
        $this->assertSame([$name], $this->names($url->params()));
    }

    /**
     * An assessment nobody will make, which a teacher settled by taking its weight away, is missing in neither list.
     */
    public function test_a_settled_assessment_is_not_missing(): void {
        global $DB;
        $left = fn(): array => [$this->titles(['wsstate' => 'left']), $this->names(['wsstate' => 'left'])];
        $this->assertSame([['Fractions'], ['Zoé Third']], $left(), 'control');
        $settled = ['submissionid' => $this->works['cora'], 'reviewerid' => $this->third->id];
        $DB->set_field('workshop_assessments', 'weight', 0, $settled);
        $this->assertSame([[], []], $left());
    }

    /**
     * Who may not know the assessors has one list, with the grades and without the names, whatever the address says.
     */
    public function test_who_may_not_know_the_assessors(): void {
        $asked = ['wsshow' => 'assessed', 'wsby' => $this->third->id];
        $this->assertSame(['Zoé Third'], $this->names(['wsby' => $this->third->id]), 'control');
        $this->assessment($this->works['zoe'], $this->teacher, 50.0);
        $offered = self::CARD . '//a[contains(., "Look in")]';
        $name = ['wssearch' => fullname($this->teacher)];
        $this->assertCount(1, self::find($this->page($this->workshop, $name), $offered), 'control');
        $this->teachers_may('mod/workshop:viewreviewernames', CAP_PREVENT);
        $this->assertSame([], self::find($this->page($this->workshop, $name), $offered), 'it would tell that they assessed');
        $html = $this->page($this->workshop, $asked);
        $this->assertSame(['Who sent 4'], self::texts($html, self::TABS));
        $this->assertSame([], self::find($html, self::ASSESSED));
        $html = $this->page($this->workshop);
        $this->assertSame([], self::find($html, '//div[.dim-workshop-by]'));
        $this->assertSame(
            ['1 of 2 assessments'],
            self::texts($html, self::SENT . '[.//a[contains(., "Fractions")]]//span[.dim-workshop-status]')
        );
    }

    /**
     * Who may not know the authors finds the works by their titles, and no name in an address tells whose a work is.
     */
    public function test_who_may_not_know_the_authors(): void {
        $this->assertSame(['Ballads'], $this->titles(['wsshow' => 'all', 'wsby' => $this->third->id]), 'control');
        $this->assertSame(['Ballads'], $this->titles(['wssearch' => 'zoe']), 'control');
        $this->teachers_may('mod/workshop:viewauthornames', CAP_PREVENT);
        $all = ['Ballads', 'Fractions', 'Maps < & places'];
        $this->assertSame($all, $this->titles(['wsshow' => 'all', 'wsby' => $this->third->id]));
        $this->assertSame([], $this->titles(['wssearch' => 'zoe']));
        $this->assertSame($all, $this->titles(['wsstate' => 'none']), 'nor who sent nothing');
        $html = $this->page($this->workshop, ['wsshow' => 'assessed', 'wsby' => $this->third->id]);
        $this->assertSame(
            ['Maps < & places gave 16 of 80 earned 20 of 20', 'Fractions Not done'],
            self::texts($html, self::ASSESSED . '/ul/li')
        );
        $this->assertStringNotContainsString('Abe Away', self::texts($html, self::CARD)[0]);
    }

    /**
     * An address with the id of somebody who is not in the activity tells nothing of them.
     */
    public function test_a_stranger_in_the_address(): void {
        $stranger = $this->getDataGenerator()->create_user(['firstname' => 'Hidden', 'lastname' => 'Stranger']);
        foreach (['all', 'assessed'] as $show) {
            $html = $this->page($this->workshop, ['wsshow' => $show, 'wsby' => $this->third->id]);
            $this->assertSame(['Zoé Third'], self::texts($html, self::BOX . '/@value'), 'control');
            $html = $this->page($this->workshop, ['wsshow' => $show, 'wsby' => $stranger->id]);
            $this->assertStringNotContainsString('Stranger', $html);
            $this->assertSame([''], self::texts($html, self::BOX . '/@value'));
        }
    }

    /**
     * A tutor of one group finds its people alone, and an assessor of theirs has works they may not read the title of.
     */
    public function test_a_tutor_finds_their_group(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $this->course->id]);
        foreach ([$this->teacher, $this->learner, $this->third] as $person) {
            groups_add_member($group->id, $person->id);
        }
        $this->assertCount(3, $this->names(), 'control');
        \core_courseformat\formatactions::cm($this->course)->set_groupmode((int) $this->workshop->cm->id, SEPARATEGROUPS);
        $this->teachers_may('moodle/site:accessallgroups', CAP_PREVENT);
        rebuild_course_cache($this->course->id, true);
        $this->assertSame(['Lena Own', 'Zoé Third'], $this->names());
        $this->assertEqualsCanonicalizing(['Maps < & places', 'Ballads'], $this->titles());
        $html = $this->page($this->workshop, ['wsshow' => 'assessed', 'wsby' => $this->third->id]);
        $this->assertStringNotContainsString('Fractions', $html);
        $this->assertSame(
            ['1 more work, by somebody who is not in this list.'],
            self::texts($html, self::ASSESSED . '/p')
        );
        $html = $this->page($this->workshop, ['wsshow' => 'assessed', 'wsby' => $this->colleague->id]);
        $this->assertSame([''], self::texts($html, self::BOX . '/@value'), 'somebody of another group');
        $by = self::SENT . '[.//a[contains(., "Maps")]]//div[.dim-workshop-by]//li';
        $html = $this->page($this->workshop);
        $this->assertSame(['Cora League 80', 'Zoé Third 16'], self::texts($html, $by), 'core names them in its report too');
        $this->assertSame(['Zoé Third'], self::texts($html, $by . '/a'), 'and no list of this group has them');

        $DB->set_field('workshop', 'phase', \workshop::PHASE_EVALUATION, ['id' => $this->workshop->id]);
        $this->assessment($this->works['zoe'], $this->colleague);
        $this->assessment($this->works['zoe'], $this->learner);
        $signs = '//ul[.dim-workshop-signs]/li';
        $html = $this->page($this->workshop);
        $this->assertContains('Cora League did not make 1 assessment', self::texts($html, $signs . '/span'));
        $this->assertSame(['Lena Own did not make 1 assessment'], self::texts($html, $signs . '/a'));
        $DB->set_field('workshop', 'phase', \workshop::PHASE_CLOSED, ['id' => $this->workshop->id]);

        groups_remove_member($group->id, $this->teacher->id);
        $this->assertSame([], self::find($this->page($this->workshop), self::CARD), 'a tutor of no group');
    }

    /**
     * Who may not read the assessments has no list, and who may not read the works gets no address of one.
     */
    public function test_the_rights_of_the_report(): void {
        $read = self::CARD . '//a[contains(@href, "submission.php")]';
        $this->assertCount(3, self::find($this->page($this->workshop), $read), 'control');
        $this->teachers_may('mod/workshop:viewallsubmissions', CAP_PREVENT);
        foreach (['all', 'assessed'] as $show) {
            $html = $this->page($this->workshop, ['wsshow' => $show]);
            $this->assertStringContainsString('Ballads', $html);
            $this->assertSame([], self::find($html, $read));
        }
        $this->teachers_may('mod/workshop:viewallassessments', CAP_PREVENT);
        $html = $this->page($this->workshop);
        $this->assertSame([], self::find($html, self::CARD));
        $this->assertStringNotContainsString('Ballads', $html);
    }

    /**
     * A closed activity opens no work on the page that reviews the grades, which nobody can change any more.
     */
    public function test_nothing_is_reviewed_once_closed(): void {
        $detail = '//h2[@id="dim-workshop-review-title"]';
        $html = $this->page($this->workshop, ['wswork' => $this->works['lena']]);
        $this->assertSame([], self::find($html, $detail));
        $this->assertCount(4, self::find($html, self::SENT));
        foreach (['todo', 'sample'] as $show) {
            $this->assertCount(4, self::find($this->page($this->workshop, ['wsshow' => $show, 'wsseed' => 3]), self::SENT));
        }
    }

    /**
     * An assessment a teacher gave no weight says so, and where only comments are given no grade is told.
     */
    public function test_what_counts_for_nothing(): void {
        global $DB;
        $DB->set_field('workshop_assessments', 'weight', 0, ['reviewerid' => $this->third->id]);
        $by = self::SENT . '[.//a[contains(., "Maps")]]//div[.dim-workshop-by]//li';
        $this->assertSame(['Cora League 80', 'Zoé Third 16, no weight'], self::texts($this->page($this->workshop), $by));
        $DB->set_field('workshop', 'strategy', 'comments', ['id' => $this->workshop->id]);
        $this->assertSame(['Cora League', 'Zoé Third'], self::texts($this->page($this->workshop), $by));
        $html = $this->page($this->workshop, ['wsshow' => 'assessed', 'wsby' => $this->colleague->id]);
        $this->assertSame(['Maps < & places by Lena Own earned 10 of 20'], self::texts($html, self::ASSESSED . '/ul/li'));
    }

    /**
     * The same search stands beside what is left to review while the grades are calculated, and leads to the work in detail.
     */
    public function test_the_search_while_the_grades_are_calculated(): void {
        global $DB;
        $DB->set_field('workshop', 'phase', \workshop::PHASE_EVALUATION, ['id' => $this->workshop->id]);
        $html = $this->page($this->workshop);
        $this->assertSame(['To review 2', 'Who sent 4', 'Who assessed 3'], self::texts($html, self::TABS));
        $this->assertCount(1, self::find($html, self::BOX), 'beside the review');
        $this->assertSame(['all'], self::texts($html, self::CARD . '//form//input[@name="wsshow"]/@value'));
        $html = $this->page($this->workshop, ['wsshow' => 'assessed', 'wsby' => $this->third->id]);
        $url = new \core\url(self::texts($html, self::ASSESSED . '/ul/li[1]//a/@href')[0]);
        $this->assertSame((string) $this->works['lena'], $url->get_param('wswork'));
        $html = $this->page($this->workshop, $url->params());
        $this->assertSame(['Maps < & places'], self::texts($html, '//h2[@id="dim-workshop-review-title"]'));
        $this->assertSame(['1 of 2'], self::texts($html, '//span[.dim-workshop-reviewnav__place]'), 'among the works of Zoé');
    }
}
