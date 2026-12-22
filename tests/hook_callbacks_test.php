<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * PHPUnit tests for hook_callbacks.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use core\hook\navigation\primary_extend;
use core\hook\output\before_standard_top_of_body_html_generation;
use core\navigation\views\primary;
use local_virtuallab\local\batch_manager;
use local_virtuallab\local\course_factory;

/**
 * Tests the navigation entry for Virtual Lab managers and the notice for lab visitors.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class hook_callbacks_test extends advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Runs the primary_extend callback for the current user and reports whether the
     * Virtual Lab management node was added to the primary navigation.
     *
     * @return bool
     */
    private function node_added(): bool {
        global $PAGE;

        $primaryview = new primary($PAGE);
        $hook        = new primary_extend($primaryview);
        hook_callbacks::primary_extend($hook);

        return (bool) $primaryview->get('local_virtuallab_manage');
    }

    /**
     * A site manager (admin) sees the management node.
     */
    public function test_site_manager_sees_node(): void {
        $this->setAdminUser();
        $this->assertTrue($this->node_added());
    }

    /**
     * A responsible teacher of a batch sees the management node.
     */
    public function test_batch_teacher_sees_node(): void {
        $teacher = $this->getDataGenerator()->create_user();

        $sink = $this->redirectMessages();
        (new batch_manager())->create_batch('Turma', [$teacher->id], 'Lab');
        $sink->close();

        $this->setUser($teacher);
        $this->assertTrue($this->node_added());
    }

    /**
     * A regular user with no batch and no capability does not see the node.
     */
    public function test_regular_user_has_no_node(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertFalse($this->node_added());
    }

    /**
     * The guest user never sees the node.
     */
    public function test_guest_has_no_node(): void {
        $this->setGuestUser();
        $this->assertFalse($this->node_added());
    }

    /**
     * A logged-out request never sees the node.
     */
    public function test_logged_out_has_no_node(): void {
        $this->setUser(null);
        $this->assertFalse($this->node_added());
    }

    /**
     * The notice for a visitor of a lab shows the responsible teacher's name as text.
     */
    public function test_visitor_notice_escapes_teacher_names(): void {
        global $DB, $PAGE;

        $this->setAdminUser();
        $teacher = $this->getDataGenerator()->create_user(['lastname' => 'A & B']);
        // Moodle strips tags from names it saves, but not every account reaches the table that way.
        $DB->set_field('user', 'firstname', '<i>Ana</i>', ['id' => $teacher->id]);
        $sink = $this->redirectMessages();
        $batchid = (new batch_manager())->create_batch('Turma', [$teacher->id], 'Lab');
        $sink->close();
        [$courseid] = (new course_factory())->create_labs($batchid, 1);

        $this->setUser($this->getDataGenerator()->create_user());
        $PAGE->set_url('/course/view.php', ['id' => $courseid]);
        $PAGE->set_context(\context_course::instance($courseid));
        $hook = new before_standard_top_of_body_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_top_of_body_html($hook);

        $this->assertStringContainsString('&lt;i&gt;Ana&lt;/i&gt; A &amp; B', $hook->get_output());
        $this->assertStringNotContainsString('<i>Ana</i>', $hook->get_output());
    }

    /**
     * Creates a batch with one lab and returns the lab course.
     *
     * @param array $teacherids Responsible teachers of the batch.
     * @return int The lab course ID.
     */
    private function create_lab(array $teacherids): int {
        $this->setAdminUser();
        $sink = $this->redirectMessages();
        $batchid = (new batch_manager())->create_batch('Turma', $teacherids, 'Lab');
        $sink->close();

        return (new course_factory())->create_labs($batchid, 1)[0];
    }

    /**
     * Runs the visitor notice hook for the current user on the given page and returns what it added.
     *
     * @param string $url     Page URL.
     * @param \context $context Page context.
     * @return string
     */
    private function visitor_notice(string $url, \context $context): string {
        global $PAGE;

        $PAGE->set_url($url);
        $PAGE->set_context($context);
        $hook = new before_standard_top_of_body_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::before_standard_top_of_body_html($hook);

        return $hook->get_output();
    }

    /**
     * A user who is not enrolled in a managed lab is told whom to ask for access.
     */
    public function test_visitor_notice_names_the_teacher(): void {
        $teacher = $this->getDataGenerator()->create_user(['firstname' => 'Maria', 'lastname' => 'Souza']);
        $courseid = $this->create_lab([$teacher->id]);

        $this->setUser($this->getDataGenerator()->create_user());
        $output = $this->visitor_notice('/course/view.php?id=' . $courseid, \context_course::instance($courseid));

        $this->assertStringContainsString('Maria Souza', $output);
    }

    /**
     * Pages outside a course, guests and logged-out requests get no notice.
     */
    public function test_visitor_notice_ignores_other_pages_and_users(): void {
        $teacher = $this->getDataGenerator()->create_user();
        $courseid = $this->create_lab([$teacher->id]);
        $coursecontext = \context_course::instance($courseid);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame('', $this->visitor_notice('/my/', \context_system::instance()));

        $this->setGuestUser();
        $this->assertSame('', $this->visitor_notice('/course/view.php?id=' . $courseid, $coursecontext));

        $this->setUser(null);
        $this->assertSame('', $this->visitor_notice('/course/view.php?id=' . $courseid, $coursecontext));
    }

    /**
     * People who can already enter the lab, enrolled or not, are not told to ask for access.
     */
    public function test_visitor_notice_ignores_people_who_can_enter(): void {
        $teacher = $this->getDataGenerator()->create_user();
        $courseid = $this->create_lab([$teacher->id]);
        $coursecontext = \context_course::instance($courseid);
        $url = '/course/view.php?id=' . $courseid;

        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $courseid, 'student');
        $this->setUser($student);
        $this->assertSame('', $this->visitor_notice($url, $coursecontext));

        $this->setUser($teacher);
        $this->assertSame('', $this->visitor_notice($url, $coursecontext));

        $this->setAdminUser();
        $this->assertSame('', $this->visitor_notice($url, $coursecontext));
    }

    /**
     * A course that is not a lab, and a lab whose batch has no teachers left, get no notice.
     */
    public function test_visitor_notice_ignores_unmanaged_courses_and_batches_without_teachers(): void {
        global $DB;

        $other = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame('', $this->visitor_notice('/course/view.php?id=' . $other->id, \context_course::instance($other->id)));

        $teacher = $this->getDataGenerator()->create_user();
        $courseid = $this->create_lab([$teacher->id]);
        $DB->delete_records('local_virtuallab_batch_teachers', ['userid' => $teacher->id]);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(
            '',
            $this->visitor_notice('/course/view.php?id=' . $courseid, \context_course::instance($courseid))
        );
    }
}
