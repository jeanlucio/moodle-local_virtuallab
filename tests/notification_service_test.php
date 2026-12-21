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
 * PHPUnit tests for notification_service.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use local_virtuallab\local\batch_manager;
use local_virtuallab\local\course_factory;
use local_virtuallab\local\notification_service;
use local_virtuallab\task\maintenance_task;

/**
 * Tests the lifecycle warning and summary email service.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class notification_service_test extends advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Creates a batch with labs and returns the teacher, batch ID and lab rows.
     *
     * @param int $labcount Number of labs to create.
     * @return array{teacher: \stdClass, batchid: int, labs: \stdClass[]}
     */
    private function create_batch_with_labs(int $labcount = 2): array {
        global $DB;

        $teacher  = $this->getDataGenerator()->create_user();
        $mgr      = new batch_manager();
        $batchid  = $mgr->create_batch('Notif Test Batch', [$teacher->id], 'Lab');
        $factory  = new course_factory();
        $factory->create_labs($batchid, $labcount);
        $labs = $DB->get_records('local_virtuallab_courses', ['batchid' => $batchid]);

        return ['teacher' => $teacher, 'batchid' => $batchid, 'labs' => $labs];
    }

    /**
     * Enrols a new user as editingteacher in the given course and returns the user.
     *
     * @param int $courseid Course to enrol the editor into.
     * @return \stdClass The created user.
     */
    private function enrol_editor(int $courseid): \stdClass {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $courseid, 'editingteacher');

        return $user;
    }

    /**
     * send_warnings sends a single email to the responsible teacher.
     */
    public function test_send_warnings_emails_teacher(): void {
        ['teacher' => $teacher, 'labs' => $labs] = $this->create_batch_with_labs();

        $sink = $this->redirectEmails();
        (new notification_service())->send_warnings(
            $labs,
            maintenance_task::ACTION_DELETE,
            new \DateTime('@' . (time() + 7 * DAYSECS))
        );
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(1, $messages, 'One grouped warning email per teacher is expected.');
        $this->assertEquals($teacher->email, $messages[0]->to);
        $expectedsubject = get_string('email_warning_subject', 'local_virtuallab', (object) [
            'action' => get_string('email_action_delete', 'local_virtuallab'),
            'days'   => 7,
        ]);
        $this->assertEquals($expectedsubject, $messages[0]->subject);
    }

    /**
     * When the warned labs share one deadline, the email shows it once and lists plain names.
     */
    public function test_send_warnings_collapses_shared_deadline(): void {
        ['labs' => $labs] = $this->create_batch_with_labs();
        $labs = array_values($labs);

        $deadline = time() + 5 * DAYSECS;
        foreach ($labs as $lab) {
            $lab->lifecycledeadline = $deadline;
        }

        $sink = $this->redirectEmails();
        (new notification_service())->send_warnings($labs, maintenance_task::ACTION_RESET, new \DateTime("@{$deadline}"));
        $messages = $sink->get_messages();
        $sink->close();

        $body = quoted_printable_decode($messages[0]->body);
        $datestr = userdate($deadline, get_string('strftimedate', 'langconfig'));
        $this->assertStringContainsString($datestr, $body, 'The shared date should appear in the intro.');
        $this->assertStringNotContainsString(' — ', $body, 'Per-lab dates should not be repeated when shared.');
    }

    /**
     * When the warned labs have different deadlines, each lab carries its own date.
     */
    public function test_send_warnings_shows_per_lab_dates_when_divergent(): void {
        ['labs' => $labs] = $this->create_batch_with_labs();
        $labs = array_values($labs);

        $early = time() + 3 * DAYSECS;
        $late  = time() + 9 * DAYSECS;
        $labs[0]->lifecycledeadline = $early;
        $labs[1]->lifecycledeadline = $late;

        $sink = $this->redirectEmails();
        (new notification_service())->send_warnings($labs, maintenance_task::ACTION_RESET, new \DateTime("@{$early}"));
        $messages = $sink->get_messages();
        $sink->close();

        $body = quoted_printable_decode($messages[0]->body);
        $this->assertStringContainsString(userdate($early, get_string('strftimedate', 'langconfig')), $body);
        $this->assertStringContainsString(userdate($late, get_string('strftimedate', 'langconfig')), $body);
        $this->assertStringContainsString(' — ', $body, 'Diverging labs should show a per-lab date.');
    }

    /**
     * send_warnings does nothing when given no labs.
     */
    public function test_send_warnings_empty_sends_nothing(): void {
        $sink = $this->redirectEmails();
        (new notification_service())->send_warnings([], maintenance_task::ACTION_RESET, new \DateTime());
        $count = $sink->count();
        $sink->close();

        $this->assertEquals(0, $count);
    }

    /**
     * send_summary copies the administrator when notify_admin_copy is enabled.
     */
    public function test_send_summary_emails_teacher_and_admin(): void {
        set_config('notify_admin_copy', 1, 'local_virtuallab');

        ['teacher' => $teacher, 'labs' => $labs] = $this->create_batch_with_labs();

        $results = [];
        foreach ($labs as $lab) {
            $results[] = [
                'lab'    => $lab,
                'name'   => 'Lab ' . $lab->courseid,
                'action' => 'reset',
                'ok'     => true,
            ];
        }

        $sink = $this->redirectEmails();
        (new notification_service())->send_summary($results);
        $messages = $sink->get_messages();
        $sink->close();

        // One email to the teacher plus one consolidated email to the admin.
        $this->assertCount(2, $messages);
        $recipients = array_map(static fn($m) => $m->to, $messages);
        $this->assertContains($teacher->email, $recipients);
        $this->assertContains(get_admin()->email, $recipients);
    }

    /**
     * The administrator is not copied when notify_admin_copy is off (the default).
     */
    public function test_send_summary_admin_disabled_by_default(): void {
        ['teacher' => $teacher, 'labs' => $labs] = $this->create_batch_with_labs(1);

        $results = [];
        foreach ($labs as $lab) {
            $results[] = ['lab' => $lab, 'name' => 'Lab', 'action' => 'reset', 'ok' => true];
        }

        $sink = $this->redirectEmails();
        (new notification_service())->send_summary($results);
        $messages = $sink->get_messages();
        $sink->close();

        $recipients = array_map(static fn($m) => $m->to, $messages);
        $this->assertContains($teacher->email, $recipients);
        $this->assertNotContains(get_admin()->email, $recipients);
    }

    /**
     * Course editors are warned about their own labs.
     */
    public function test_send_warnings_emails_editors(): void {
        ['teacher' => $teacher, 'labs' => $labs] = $this->create_batch_with_labs(1);
        $lab    = reset($labs);
        $editor = $this->enrol_editor($lab->courseid);

        $sink = $this->redirectEmails();
        (new notification_service())->send_warnings(
            $labs,
            maintenance_task::ACTION_RESET,
            new \DateTime('@' . (time() + 7 * DAYSECS))
        );
        $messages = $sink->get_messages();
        $sink->close();

        $recipients = array_map(static fn($m) => $m->to, $messages);
        $this->assertContains($editor->email, $recipients, 'The course editor should be warned.');
        $this->assertContains($teacher->email, $recipients);

        // The editor email links directly to their course.
        $bodies = implode("\n", array_map(static fn($m) => $m->body, $messages));
        $this->assertStringContainsString('course/view.php', $bodies);
    }

    /**
     * Course editors receive the post-action summary for their own labs.
     */
    public function test_send_summary_emails_editors(): void {
        ['labs' => $labs] = $this->create_batch_with_labs(1);
        $lab    = reset($labs);
        $editor = $this->enrol_editor($lab->courseid);

        $results = [[
            'lab'     => $lab,
            'name'    => 'Lab ' . $lab->courseid,
            'action'  => 'reset',
            'ok'      => true,
            'editors' => [$editor],
        ]];

        $sink = $this->redirectEmails();
        (new notification_service())->send_summary($results);
        $messages = $sink->get_messages();
        $sink->close();

        $recipients = array_map(static fn($m) => $m->to, $messages);
        $this->assertContains($editor->email, $recipients);
    }

    /**
     * send_summary does nothing when given no results.
     */
    public function test_send_summary_empty_sends_nothing(): void {
        $sink = $this->redirectEmails();
        (new notification_service())->send_summary([]);
        $count = $sink->count();
        $sink->close();

        $this->assertEquals(0, $count);
    }

    /**
     * Teacher and editor warnings show the filtered course name, escaped exactly once.
     */
    public function test_send_warnings_filters_and_escapes_course_names(): void {
        global $CFG, $DB;

        require_once($CFG->libdir . '/filterlib.php');
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);

        ['labs' => $labs] = $this->create_batch_with_labs(1);
        $lab = reset($labs);
        $this->enrol_editor($lab->courseid);
        $name = '<span lang="en" class="multilang">Lab one</span><span lang="fr" class="multilang">Labo un</span> A & B';
        $DB->set_field('course', 'fullname', $name, ['id' => $lab->courseid]);

        $sink = $this->redirectEmails();
        (new notification_service())->send_warnings(
            $labs,
            maintenance_task::ACTION_RESET,
            new \DateTime('@' . (time() + 7 * DAYSECS))
        );
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(2, $messages);
        foreach ($messages as $message) {
            $body = quoted_printable_decode($message->body);
            $this->assertStringContainsString('Lab one A &amp; B', $body, $message->to);
            $this->assertStringNotContainsString('Labo un', $body, $message->to);
            $this->assertStringNotContainsString('&amp;amp;', $body, $message->to);
        }
    }
}
