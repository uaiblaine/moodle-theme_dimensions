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
 * Theme Dimensions - Which certificate a learner's program page links, and when it links none.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\local\programs;

use theme_dimensions\local\category\fixture;
use theme_dimensions\local\programfixture;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../category/fixture.php');
require_once(__DIR__ . '/../programfixture.php');
require_once(__DIR__ . '/programshapes.php');

/**
 * {@see certificate::of()}: an issue is linked only when muprog recorded it for this allocation and it is the session
 * user's; another learner's issue, a row naming another person's issue and an issue of another allocation never are.
 *
 * Needs tool_muprog and tool_certificate, so it skips where either is missing (GitHub's CI).
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(certificate::class)]
final class certificate_test extends \advanced_testcase {
    use fixture;
    use programfixture;
    use programshapes;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        self::forget();
        $this->programs_or_skip();
        if (!certificate::available()) {
            $this->markTestSkipped('tool_certificate is not installed.');
        }
    }

    /**
     * A program issuing certificates: muprog's row naming a tool_certificate template.
     *
     * @param string $name The program's name.
     * @return array [program, template]
     */
    private function certified(string $name): array {
        global $DB;

        $program = $this->shaped($name, [['attendance' => 'Aula']]);
        $this->setAdminUser();
        $template = self::getDataGenerator()->get_plugin_generator('tool_certificate')->create_template((object) [
            'name' => $name . ' certificate',
        ]);
        $DB->insert_record('tool_muprog_cert', (object) [
            'programid' => $program->id,
            'templateid' => $template->get_id(),
            'expirydatetype' => 0,
            'expirydateoffset' => null,
            'timecreated' => time(),
        ]);
        return [$program, $template];
    }

    /**
     * Issue a certificate to a user and record it for an allocation, as muprog's cron does.
     *
     * @param \stdClass $program The program.
     * @param \tool_certificate\template $template The template.
     * @param \stdClass $user Whose issue it is.
     * @param \stdClass $allocation The allocation the row names.
     * @return \stdClass The tool_certificate issue.
     */
    private function issue(
        \stdClass $program,
        \tool_certificate\template $template,
        \stdClass $user,
        \stdClass $allocation
    ): \stdClass {
        global $DB;

        $issue = self::getDataGenerator()->get_plugin_generator('tool_certificate')
            ->issue($template, $user, null, [], 'tool_muprog');
        $DB->insert_record('tool_muprog_cert_issue', (object) [
            'programid' => $program->id,
            'allocationid' => $allocation->id,
            'timecompleted' => time(),
            'issueid' => $issue->id,
            'timecreated' => time(),
        ]);
        return $issue;
    }

    /**
     * Mark an allocation complete.
     *
     * @param \stdClass $allocation The allocation.
     * @return \stdClass The allocation, read again.
     */
    private function completed(\stdClass $allocation): \stdClass {
        global $DB;

        $DB->set_field('tool_muprog_allocation', 'timecompleted', time() - HOURSECS, ['id' => $allocation->id]);
        return $DB->get_record('tool_muprog_allocation', ['id' => $allocation->id], '*', MUST_EXIST);
    }

    /**
     * Without muprog's certificate row the program issues none: nothing is said. With it, before completion the page
     * promises one, after completion it is being issued, and once recorded it is linked.
     *
     * @return void
     */
    public function test_the_certificate_follows_the_allocation(): void {
        $learner = self::getDataGenerator()->create_user();
        $plain = $this->shaped('Plain', [['attendance' => 'Aula']]);
        $plainallocation = $this->allocate($plain, $learner);
        [$program, $template] = $this->certified('Certified');
        $allocation = $this->allocate($program, $learner);

        $this->become($learner);
        $this->assertNull(certificate::of($plainallocation));
        $this->assertSame(['state' => certificate::PROMISED, 'url' => null], certificate::of($allocation));
        $allocation = $this->completed($allocation);
        $this->assertSame(['state' => certificate::ISSUING, 'url' => null], certificate::of($allocation));

        $issue = $this->issue($program, $template, $learner, $allocation);
        $this->become($learner);
        $this->assertSame(
            ['state' => certificate::ISSUED, 'url' => \tool_certificate\template::view_url($issue->code)->out(false)],
            certificate::of($allocation)
        );
        $this->assertFalse(certificate::available('tool_certificate\no_such_class'));
    }

    /**
     * Another learner's issue in the same program, a row of this allocation naming somebody else's issue, an issue of
     * another program's allocation and the learner's own issue of an earlier allocation are never linked; the learner's
     * own issue of this allocation, recorded last, is the control.
     *
     * @return void
     */
    public function test_an_issue_that_is_not_this_allocations_and_this_persons_is_never_linked(): void {
        $generator = self::getDataGenerator();
        $learner = $generator->create_user();
        $other = $generator->create_user();
        [$program, $template] = $this->certified('Certified');
        [$second, $secondtemplate] = $this->certified('Second');
        $allocation = $this->completed($this->allocate($program, $learner));
        $otherallocation = $this->completed($this->allocate($program, $other));
        $secondallocation = $this->completed($this->allocate($second, $learner));

        $this->issue($program, $template, $other, $otherallocation);
        $this->issue($second, $secondtemplate, $learner, $secondallocation);
        $this->issue($program, $template, $other, $allocation);
        // The learner's own issue of an earlier allocation to the same program, deleted since: muprog's row keeps its id.
        $earlier = clone $allocation;
        $earlier->id = (int) $allocation->id + 1000;
        $this->issue($program, $template, $learner, $earlier);

        $this->become($learner);
        $this->assertSame(['state' => certificate::ISSUING, 'url' => null], certificate::of($allocation));
        $this->assertNull(certificate::of($otherallocation), 'Another person\'s allocation is answered nothing.');

        $own = $this->issue($program, $template, $learner, $allocation);
        $this->become($learner);
        $this->assertSame(
            ['state' => certificate::ISSUED, 'url' => \tool_certificate\template::view_url($own->code)->out(false)],
            certificate::of($allocation),
            'The control: the learner\'s own issue of this allocation is linked.'
        );
    }

    /**
     * A course-scoped "log in as" session is answered nothing: tool_certificate lets the session's user view their own
     * issue whatever course the session is confined to. The control is the same issue in the learner's own session;
     * a site-wide "log in as" is not confined and is answered as the learner.
     *
     * Audit R7-A1.
     *
     * @return void
     */
    public function test_a_course_scoped_login_as_session_is_answered_nothing(): void {
        $learner = self::getDataGenerator()->create_user();
        $course = self::getDataGenerator()->create_course();
        [$program, $template] = $this->certified('Certified');
        $allocation = $this->completed($this->allocate($program, $learner));
        $issue = $this->issue($program, $template, $learner, $allocation);
        $issued = ['state' => certificate::ISSUED, 'url' => \tool_certificate\template::view_url($issue->code)->out(false)];

        $this->become($learner);
        $this->assertSame($issued, certificate::of($allocation), 'The control: the learner\'s own session.');

        $this->setAdminUser();
        \core\session\manager::loginas((int) $learner->id, \core\context\course::instance($course->id));
        $this->assertNull(certificate::of($allocation));

        $this->setAdminUser();
        \core\session\manager::loginas((int) $learner->id, \core\context\system::instance());
        $this->assertSame($issued, certificate::of($allocation), 'A site-wide session is not confined.');
    }

    /**
     * An issue tool_certificate archived (muprog archives it when the certificate is invalidated) is not linked; the
     * page says the certificate is being issued again. The control is the same issue before it was archived.
     *
     * Audit R7-M2.
     *
     * @return void
     */
    public function test_an_archived_issue_is_not_linked(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        [$program, $template] = $this->certified('Certified');
        $allocation = $this->completed($this->allocate($program, $learner));
        $issue = $this->issue($program, $template, $learner, $allocation);

        $this->become($learner);
        $this->assertSame(
            ['state' => certificate::ISSUED, 'url' => \tool_certificate\template::view_url($issue->code)->out(false)],
            certificate::of($allocation),
            'The control: the live issue is linked.'
        );
        $DB->set_field('tool_certificate_issues', 'archived', 1, ['id' => $issue->id]);
        $this->assertSame(['state' => certificate::ISSUING, 'url' => null], certificate::of($allocation));
    }

    /**
     * An issue is linked only while it can be opened: an issue whose template is gone (tool_certificate's view looks
     * the template up and fails) or whose code is empty (the view's only key) is not linked, and the page says the
     * certificate is being issued. Each refusal has the live issue as its control, in the same test. Defence in depth
     * from audit R8-M2: tool_certificate deletes a template's issues with it and always writes a code.
     *
     * @return void
     */
    public function test_an_issue_that_cannot_be_opened_is_not_linked(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        [$program, $template] = $this->certified('Certified');
        $allocation = $this->completed($this->allocate($program, $learner));
        $issue = $this->issue($program, $template, $learner, $allocation);
        $linked = ['state' => certificate::ISSUED, 'url' => \tool_certificate\template::view_url($issue->code)->out(false)];
        $issuing = ['state' => certificate::ISSUING, 'url' => null];

        $this->become($learner);
        $this->assertSame($linked, certificate::of($allocation), 'The control: the live issue is linked.');

        $DB->set_field('tool_certificate_issues', 'code', '', ['id' => $issue->id]);
        $this->assertSame($issuing, certificate::of($allocation), 'An empty code.');
        $DB->set_field('tool_certificate_issues', 'code', $issue->code, ['id' => $issue->id]);
        $this->assertSame($linked, certificate::of($allocation), 'The control again: the code back.');

        $DB->delete_records('tool_certificate_templates', ['id' => $template->get_id()]);
        $this->assertSame($issuing, certificate::of($allocation), 'A template that is gone.');
    }

    /**
     * An archived allocation is answered nothing: muprog lists it nowhere for its learner, so no page of its own asks,
     * and a caller handing one in is not told of a certificate. The control is the same allocation before it was
     * archived. Defence in depth from audit R8-M2.
     *
     * @return void
     */
    public function test_an_archived_allocation_is_answered_nothing(): void {
        global $DB;

        $learner = self::getDataGenerator()->create_user();
        [$program, $template] = $this->certified('Certified');
        $allocation = $this->completed($this->allocate($program, $learner));
        $this->issue($program, $template, $learner, $allocation);

        $this->become($learner);
        $this->assertSame(certificate::ISSUED, certificate::of($allocation)['state'], 'The control: a live allocation.');

        $DB->set_field('tool_muprog_allocation', 'archived', 1, ['id' => $allocation->id]);
        $allocation = $DB->get_record('tool_muprog_allocation', ['id' => $allocation->id], '*', MUST_EXIST);
        $this->assertNull(certificate::of($allocation));
    }
}
