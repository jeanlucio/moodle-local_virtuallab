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
 * PHPUnit tests for maintenance_task.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use local_virtuallab\local\batch_manager;
use local_virtuallab\local\course_factory;
use local_virtuallab\local\lifecycle;
use local_virtuallab\task\maintenance_task;

/**
 * Tests for the lifecycle scheduled task: disabled states, reset, delete, and date logic.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class maintenance_task_test extends advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        // Off here, so the tests of the action itself are not held back by the notice period.
        set_config('warning_days_before', 0, 'local_virtuallab');
    }

    /**
     * Creates a batch with the given number of labs and returns their IDs.
     *
     * @param int $labcount Number of labs to create.
     * @return array{batchid: int, courseids: int[]}
     */
    private function create_batch_with_labs(int $labcount = 1): array {
        $user     = $this->getDataGenerator()->create_user();
        $mgr      = new batch_manager();
        $batchid  = $mgr->create_batch('Task Test Batch', [$user->id], 'Lab');
        $factory  = new course_factory();
        $courseids = $factory->create_labs($batchid, $labcount);
        return ['batchid' => $batchid, 'courseids' => $courseids];
    }

    /**
     * Sets timecreated of all labs in a batch to $months months in the past.
     *
     * @param int $batchid Target batch.
     * @param int $months  How many months back to set the timestamp.
     */
    private function backdate_labs(int $batchid, int $months): void {
        global $DB;
        $past = mktime(0, 0, 0, (int)date('n') - $months, (int)date('j'), (int)date('Y'));
        $DB->set_field('local_virtuallab_courses', 'timecreated', $past, ['batchid' => $batchid]);
    }

    /**
     * Runs the task, suppressing mtrace output.
     */
    private function run_task(): void {
        ob_start();
        (new maintenance_task())->execute();
        ob_end_clean();
    }

    /**
     * The task does nothing when lifecycle_months = 0 (feature disabled).
     */
    public function test_execute_does_nothing_when_months_zero(): void {
        global $DB;

        set_config('lifecycle_months', 0, 'local_virtuallab');
        set_config('lifecycle_action', 1, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 12);

        $this->run_task();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertEquals(0, (int) $lab->lastreset);
    }

    /**
     * The task does nothing when lifecycle_action = 0 (action disabled).
     */
    public function test_execute_does_nothing_when_action_zero(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', 0, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 12);

        $this->run_task();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertEquals(0, (int) $lab->lastreset);
    }

    /**
     * A per-batch override drives the action even when the global lifecycle is disabled.
     */
    public function test_execute_uses_per_batch_override(): void {
        global $DB;

        set_config('lifecycle_months', 0, 'local_virtuallab');
        set_config('lifecycle_action', 0, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 7);

        $DB->set_field('local_virtuallab_batches', 'lifecyclemonths', 6, ['id' => $batchid]);
        $DB->set_field(
            'local_virtuallab_batches',
            'lifecycleaction',
            maintenance_task::ACTION_RESET,
            ['id' => $batchid]
        );

        $this->run_task();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertGreaterThan(0, (int) $lab->lastreset, 'The per-batch override should trigger the reset.');
    }

    /**
     * An overdue lab is reset (lastreset updated, course kept) when action = reset.
     */
    public function test_execute_resets_overdue_lab(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 7);

        $this->run_task();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertGreaterThan(0, (int) $lab->lastreset, 'lastreset should have been updated.');
        $this->assertTrue($DB->record_exists('course', ['id' => $courseids[0]]), 'Course should still exist after reset.');
    }

    /**
     * An overdue lab is deleted (course and registry row removed) when action = delete.
     */
    public function test_execute_deletes_overdue_lab(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_DELETE, 'local_virtuallab');

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 7);

        $this->run_task();

        $this->assertFalse($DB->record_exists('local_virtuallab_courses', ['batchid' => $batchid]));
        $this->assertFalse($DB->record_exists('course', ['id' => $courseids[0]]));
    }

    /**
     * A lab created recently (within the lifecycle window) is not touched by the task.
     */
    public function test_execute_skips_recent_lab(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        // No backdating: timecreated is now, which is within the 6-month window.

        $this->run_task();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertEquals(0, (int) $lab->lastreset, 'Recent lab should not have been reset.');
    }

    /**
     * The task uses lastreset (not timecreated) when lastreset > 0, so a recently-reset
     * lab with an old timecreated is not processed again.
     */
    public function test_execute_uses_lastreset_over_timecreated(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 12);

        $recentreset = time() - DAYSECS;
        $DB->set_field('local_virtuallab_courses', 'lastreset', $recentreset, ['batchid' => $batchid]);

        $this->run_task();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertEquals($recentreset, (int) $lab->lastreset, 'lastreset should not have changed.');
    }

    /**
     * A lab sitting in the warning window (due within warning_days_before) is warned
     * but not actioned: lastwarn is set and the teacher receives an email.
     */
    public function test_execute_warns_lab_in_window(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');
        set_config('warning_days_before', 7, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        // Backdating exactly 6 months places the reference date at the cutoff: warned, not yet overdue.
        $this->backdate_labs($batchid, 6);

        $sink = $this->redirectEmails();
        $this->run_task();
        $messages = $sink->get_messages();
        $sink->close();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertGreaterThan(0, (int) $lab->lastwarn, 'lastwarn should have been set.');
        $this->assertEquals(0, (int) $lab->lastreset, 'Lab in the warning window should not be reset.');
        $this->assertGreaterThanOrEqual(1, count($messages), 'A warning email should have been sent.');
    }

    /**
     * Runs the task with a reset policy of 6 months and 7 days of notice over one lab.
     *
     * @return int Batch ID of a lab 12 months old, never warned.
     */
    private function create_overdue_batch(): int {
        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');
        set_config('warning_days_before', 7, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 12);

        return $batchid;
    }

    /**
     * Returns a timestamp a number of calendar days in the past.
     *
     * @param int $days How many days ago.
     * @return int
     */
    private function days_ago(int $days): int {
        return mktime((int) date('G'), 0, 0, (int) date('n'), (int) date('j') - $days, (int) date('Y'));
    }

    /**
     * An overdue lab that was never warned is warned first, and the email and the panel
     * promise the end of the notice period, which the task then honours.
     */
    public function test_overdue_lab_is_warned_before_it_is_processed(): void {
        global $DB;

        $batchid = $this->create_overdue_batch();
        $batch   = (new batch_manager())->get_batch($batchid);
        $lab     = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $promised = lifecycle::deadline($batch, $lab);
        $this->assertEquals(lifecycle::notice_end(time(), 7), $promised);

        $sink = $this->redirectEmails();
        $this->run_task();
        $messages = $sink->get_messages();
        $this->run_task();
        $repeated = $sink->get_messages();
        $sink->close();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertEquals(0, (int) $lab->lastreset, 'No lab is processed without its notice period.');
        $this->assertGreaterThan(0, (int) $lab->lastwarn);
        $this->assertEquals($promised, lifecycle::deadline($batch, $lab));
        $this->assertCount(count($messages), $repeated, 'The warning is sent once.');
        $this->assertEquals(
            get_string('email_warning_subject', 'local_virtuallab', (object) [
                'action' => get_string('email_action_reset', 'local_virtuallab'),
                'days'   => (int) ceil(($promised - time()) / DAYSECS),
            ]),
            $messages[0]->subject
        );
    }

    /**
     * The action waits for the last day of the notice period, counted in calendar days.
     */
    public function test_warned_lab_waits_for_the_whole_notice_period(): void {
        global $DB;

        $batchid = $this->create_overdue_batch();
        $where = ['batchid' => $batchid];

        $DB->set_field('local_virtuallab_courses', 'lastwarn', $this->days_ago(6), $where);
        $this->run_task();
        $this->assertEquals(0, (int) $DB->get_field('local_virtuallab_courses', 'lastreset', $where));

        $DB->set_field('local_virtuallab_courses', 'lastwarn', $this->days_ago(7), $where);
        $sink = $this->redirectEmails();
        $this->run_task();
        $sink->close();
        $this->assertGreaterThan(0, (int) $DB->get_field('local_virtuallab_courses', 'lastreset', $where));
    }

    /**
     * A batch policy change restarts the clock and forgets the warning, so another one is
     * sent before the new date.
     */
    public function test_batch_policy_change_sends_a_new_warning(): void {
        global $DB;

        $batchid = $this->create_overdue_batch();
        $where = ['batchid' => $batchid];
        $DB->set_field('local_virtuallab_courses', 'lastwarn', $this->days_ago(30), $where);

        $mgr = new batch_manager();
        $mgr->update_batch($batchid, 'Task Test Batch', array_keys($mgr->get_teachers($batchid)), 'Lab', [
            'lifecyclemonths' => 1,
        ]);

        $this->assertEquals(0, (int) $DB->get_field('local_virtuallab_courses', 'lastwarn', $where));

        // Three days before the new date: inside the warning window again.
        $restart = mktime(0, 0, 0, (int) date('n') - 1, (int) date('j') + 3, (int) date('Y'));
        $DB->set_field('local_virtuallab_batches', 'lifecyclestart', $restart, ['id' => $batchid]);
        $sink = $this->redirectEmails();
        $this->run_task();
        $this->assertNotEmpty($sink->get_messages());
        $sink->close();
        $this->assertGreaterThan(0, (int) $DB->get_field('local_virtuallab_courses', 'lastwarn', $where));
    }

    /**
     * A site policy change also forgets the warnings already sent.
     */
    public function test_global_policy_change_forgets_warnings(): void {
        global $DB;

        $batchid = $this->create_overdue_batch();
        $DB->set_field('local_virtuallab_courses', 'lastwarn', $this->days_ago(30), ['batchid' => $batchid]);

        lifecycle::on_global_setting_changed('s_local_virtuallab_lifecycle_months');

        $this->assertEquals(0, (int) $DB->get_field('local_virtuallab_courses', 'lastwarn', ['batchid' => $batchid]));
    }

    /**
     * A freshly set global epoch protects an already-overdue lab, so enabling the policy
     * never actions an old lab without giving it a fresh window first.
     */
    public function test_execute_global_epoch_protects_overdue_lab(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_DELETE, 'local_virtuallab');

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 12);

        // Policy just enabled: the clock counts from now, so the old lab is not overdue.
        set_config('lifecycle_epoch', time(), 'local_virtuallab');

        $this->run_task();

        $this->assertTrue(
            $DB->record_exists('local_virtuallab_courses', ['batchid' => $batchid]),
            'A lab protected by a fresh epoch must not be deleted.'
        );
        $this->assertTrue($DB->record_exists('course', ['id' => $courseids[0]]));
    }

    /**
     * A per-batch epoch (lifecyclestart) defers the action for that batch's overdue labs.
     */
    public function test_execute_per_batch_epoch_protects_lab(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 12);

        $DB->set_field('local_virtuallab_batches', 'lifecyclestart', time(), ['id' => $batchid]);

        $this->run_task();

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertEquals(0, (int) $lab->lastreset, 'A per-batch epoch must defer the reset.');
    }

    /**
     * A lab already warned (lastwarn > 0) is not warned again in the same cycle.
     */
    public function test_execute_does_not_rewarn(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');
        set_config('warning_days_before', 7, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 6);
        $DB->set_field('local_virtuallab_courses', 'lastwarn', time() - DAYSECS, ['batchid' => $batchid]);

        $sink = $this->redirectEmails();
        $this->run_task();
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(0, $messages, 'No warning email should be sent to an already-warned lab.');
    }

    /**
     * All labs in a batch are processed when multiple labs are overdue.
     */
    public function test_execute_processes_all_overdue_labs(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs(3);
        $this->backdate_labs($batchid, 7);

        $this->run_task();

        $labs = $DB->get_records('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertCount(3, $labs);
        foreach ($labs as $lab) {
            $this->assertGreaterThan(0, (int) $lab->lastreset, "Lab $lab->id should have been reset.");
        }
    }

    /**
     * A negative lifecycle_months must not turn every lab overdue.
     */
    public function test_execute_ignores_negative_months(): void {
        global $DB;

        set_config('lifecycle_months', -3, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_DELETE, 'local_virtuallab');

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs();
        $this->backdate_labs($batchid, 12);

        $this->run_task();

        $this->assertTrue($DB->record_exists('local_virtuallab_courses', ['batchid' => $batchid]));
        $this->assertTrue($DB->record_exists('course', ['id' => $courseids[0]]));
    }

    /**
     * The summary email names a lab through the string filters, as the site does.
     */
    public function test_summary_email_filters_course_name(): void {
        global $CFG, $DB;

        require_once($CFG->libdir . '/filterlib.php');
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs();
        $name = '<span lang="en" class="multilang">Lab one</span><span lang="fr" class="multilang">Labo un</span>';
        $DB->set_field('course', 'fullname', $name, ['id' => $courseids[0]]);
        $this->backdate_labs($batchid, 7);

        $sink = $this->redirectEmails();
        $this->run_task();
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertNotEmpty($messages);
        $body = quoted_printable_decode($messages[0]->body);
        $this->assertStringContainsString('Lab one', $body);
        $this->assertStringNotContainsString('Labo un', $body);
        $this->assertStringNotContainsString('multilang', $body);
    }

    /**
     * With no lifecycle scheduled in any batch, the task reads the batches and nothing else,
     * however many labs the site holds.
     */
    public function test_task_reads_no_labs_when_no_lifecycle_is_scheduled(): void {
        global $DB;

        set_config('lifecycle_months', 0, 'local_virtuallab');
        $this->create_batch_with_labs(3);
        $this->create_batch_with_labs(2);

        $before = $DB->perf_get_reads();
        $this->run_task();

        $this->assertLessThanOrEqual(1, $DB->perf_get_reads() - $before);
    }

    /**
     * Names and editors are loaded only for the labs that are processed, so a night with
     * nothing due reads the batches and their labs and nothing else.
     */
    public function test_task_reads_names_and_editors_only_for_due_labs(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', maintenance_task::ACTION_RESET, 'local_virtuallab');
        ['batchid' => $recent] = $this->create_batch_with_labs(2);
        ['batchid' => $old] = $this->create_batch_with_labs(1);
        set_config('lifecycle_epoch', 1, 'local_virtuallab');

        $before = $DB->perf_get_reads();
        $this->run_task();
        $idle = $DB->perf_get_reads() - $before;
        // The batches, their labs and the plugin settings: no course names and no editors.
        $this->assertLessThanOrEqual(3, $idle);

        $this->backdate_labs($old, 12);
        $sink = $this->redirectEmails();
        $this->run_task();
        $sink->close();

        $this->assertEquals(0, $DB->count_records_select(
            'local_virtuallab_courses',
            'batchid = ? AND lastreset > 0',
            [$recent]
        ));
        $this->assertGreaterThan(0, (int) $DB->get_field('local_virtuallab_courses', 'lastreset', ['batchid' => $old]));
    }

    /**
     * The scheduled task list shows the plugin's own name for the task.
     */
    public function test_task_name(): void {
        $this->assertSame(get_string('task_maintenance', 'local_virtuallab'), (new maintenance_task())->get_name());
    }

    /**
     * A lab that cannot be processed does not stop the labs after it, and the failure is reported.
     */
    public function test_failure_on_one_lab_does_not_stop_the_others(): void {
        global $DB;

        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', 1, 'local_virtuallab');

        ['batchid' => $batchid] = $this->create_batch_with_labs(2);
        $this->backdate_labs($batchid, 12);
        $labs = $DB->get_records('local_virtuallab_courses', ['batchid' => $batchid], 'id');
        [$broken, $healthy] = array_values($labs);
        $DB->set_field('local_virtuallab_courses', 'courseid', 99999999, ['id' => $broken->id]);

        ob_start();
        (new maintenance_task())->execute();
        $output = ob_get_clean();

        $this->assertStringContainsString("Error on lab {$broken->id}", $output);
        $this->assertEquals(0, (int) $DB->get_field('local_virtuallab_courses', 'lastreset', ['id' => $broken->id]));
        $this->assertGreaterThan(0, (int) $DB->get_field('local_virtuallab_courses', 'lastreset', ['id' => $healthy->id]));
    }
}
