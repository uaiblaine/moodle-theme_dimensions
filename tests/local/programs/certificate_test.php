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
}
