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
 * PHPUnit tests for report_repository labels.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use local_virtuallab\local\batch_manager;
use local_virtuallab\local\course_factory;
use local_virtuallab\local\course_registry;
use local_virtuallab\local\report_exporter;
use local_virtuallab\local\report_repository;

/**
 * Tests the localised component and action labels in the usage report.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class report_repository_test extends advanced_testcase {
    /**
     * A module component reuses its own localised plugin name, not a hardcoded label.
     */
    public function test_component_label_uses_module_pluginname(): void {
        $this->assertSame(
            get_string('pluginname', 'mod_assign'),
            report_repository::component_label('mod_assign')
        );
    }

    /**
     * The 'core' component maps to the plugin string, and unknown components fall back raw.
     */
    public function test_component_label_core_and_fallback(): void {
        $this->assertSame(
            get_string('report_component_core', 'local_virtuallab'),
            report_repository::component_label('core')
        );
        $this->assertSame('mod_unknownxyz', report_repository::component_label('mod_unknownxyz'));
    }

    /**
     * A known action maps to its plugin string; unknown actions fall back to the raw value.
     */
    public function test_action_label_known_and_fallback(): void {
        $this->assertSame(
            get_string('report_action_submitted', 'local_virtuallab'),
            report_repository::action_label('submitted')
        );
        $this->assertSame('somethingelse', report_repository::action_label('somethingelse'));
    }

    /**
     * Enables or disables the standard log store.
     *
     * @param bool $enabled Whether the store is enabled.
     */
    private function set_standard_log(bool $enabled): void {
        set_config('enabled_stores', $enabled ? 'logstore_standard' : '', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        get_log_manager(true);
    }

    /**
     * The activity comes from the enabled log store, and a disabled store is reported instead of read.
     */
    public function test_log_data_follows_the_enabled_store(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->set_standard_log(true);

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        \core\event\course_viewed::create(['context' => \context_course::instance($course->id)])->trigger();

        $repository = new report_repository();
        $this->assertTrue($repository->has_log_reader());
        $summary = $repository->get_log_summary([$course->id], [$student->id]);
        $this->assertSame(1, $summary[$student->id][$course->id]['eventcount']);
        $this->assertCount(1, $repository->get_lab_event_breakdown($course->id, [$student->id]));

        $this->set_standard_log(false);
        $repository = new report_repository();
        $this->assertFalse($repository->has_log_reader());
        $this->assertSame([], $repository->get_log_summary([$course->id], [$student->id]));
        $this->assertSame([], $repository->get_lab_event_breakdown($course->id, [$student->id]));
    }

    /**
     * Without a log store the pages and the exports say so instead of showing "never" and 0.
     */
    public function test_report_without_log_store(): void {
        global $DB, $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $this->set_standard_log(false);

        $teacher = $this->getDataGenerator()->create_user();
        $batchid = (new batch_manager())->create_batch('Report Batch', [$teacher->id], 'Lab');
        $courseid = (new course_factory())->create_labs($batchid, 1)[0];
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $courseid, 'student', 'manual');

        $batch = (new batch_manager())->get_batch($batchid);
        $labid = (int) $DB->get_field('local_virtuallab_courses', 'id', ['courseid' => $courseid], MUST_EXIST);
        $lab = (new course_registry())->get_lab_for_batch($labid, $batchid);
        $repository = new report_repository();
        $renderer = $PAGE->get_renderer('local_virtuallab');
        $warning = get_string('report_log_unavailable', 'local_virtuallab');
        $unavailable = get_string('report_unavailable', 'local_virtuallab');

        $enrolments = $repository->get_batch_enrolments($batchid, 0);
        $overview = $renderer->render_report_batch($batch, $enrolments, [], [], $batchid, false);
        $users = $repository->get_lab_enrolments($labid, $batchid);
        $detail = $renderer->render_report_lab_detail($batch, $lab, $users, [], [], false);

        foreach ([$overview, $detail] as $html) {
            $this->assertStringContainsString($warning, $html);
            $this->assertStringContainsString($unavailable, $html);
        }
        $this->assertStringNotContainsString(get_string('report_never', 'local_virtuallab'), $overview);
        $this->assertStringNotContainsString(get_string('report_no_activity', 'local_virtuallab'), $detail);
        $this->assertStringNotContainsString($warning, $renderer->render_report_batch($batch, $enrolments, [], [], $batchid));

        ob_start();
        (new report_exporter())->export_batch($batch, $batchid, 'csv');
        $overviewcsv = ob_get_clean();
        ob_start();
        (new report_exporter())->export_lab_detail($lab, $batchid, 'csv');
        $detailcsv = ob_get_clean();

        $this->assertStringContainsString($unavailable, $overviewcsv);
        $this->assertStringContainsString($unavailable, $detailcsv);
        $this->assertStringNotContainsString(get_string('report_never', 'local_virtuallab'), $overviewcsv);
    }

    /**
     * The pagination total counts the enrolments of the batch's labs only, and leaves out deleted users.
     */
    public function test_count_batch_enrolments(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $teacher = $this->getDataGenerator()->create_user();
        $batchid = (new batch_manager())->create_batch('Count Batch', [$teacher->id], 'Lab');
        $otherid = (new batch_manager())->create_batch('Other Batch', [$teacher->id], 'Lab');
        $courseids = (new course_factory())->create_labs($batchid, 2);
        $othercourse = (new course_factory())->create_labs($otherid, 1)[0];
        $repository = new report_repository();
        $this->assertSame(0, $repository->count_batch_enrolments($batchid));

        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $gone = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($first->id, $courseids[0], 'student', 'manual');
        $this->getDataGenerator()->enrol_user($first->id, $courseids[1], 'student', 'manual');
        $this->getDataGenerator()->enrol_user($second->id, $courseids[0], 'student', 'manual');
        $this->getDataGenerator()->enrol_user($gone->id, $courseids[0], 'student', 'manual');
        $this->getDataGenerator()->enrol_user($first->id, $othercourse, 'student', 'manual');
        $this->assertSame(4, $repository->count_batch_enrolments($batchid));

        delete_user($gone);
        $this->assertSame(3, $repository->count_batch_enrolments($batchid));
        $this->assertSame(1, $repository->count_batch_enrolments($otherid));
    }

    /**
     * The lab detail shows, on screen and in the export, what each student did in the lab.
     */
    public function test_lab_detail_lists_the_events_of_each_student(): void {
        global $DB, $PAGE;

        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->set_standard_log(true);
        $this->setAdminUser();

        $teacher = $this->getDataGenerator()->create_user();
        $batchid = (new batch_manager())->create_batch('Detail Batch', [$teacher->id], 'Lab');
        $courseid = (new course_factory())->create_labs($batchid, 1)[0];
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $courseid, 'student', 'manual');
        $this->setUser($student);
        \core\event\course_viewed::create(['context' => \context_course::instance($courseid)])->trigger();
        $this->setAdminUser();

        $batch = (new batch_manager())->get_batch($batchid);
        $labid = (int) $DB->get_field('local_virtuallab_courses', 'id', ['courseid' => $courseid], MUST_EXIST);
        $lab = (new course_registry())->get_lab_for_batch($labid, $batchid);
        $repository = new report_repository();
        $users = $repository->get_lab_enrolments($labid, $batchid);
        $breakdown = $repository->get_lab_event_breakdown($courseid, [(int) $student->id]);
        $this->assertCount(1, $breakdown[$student->id]);

        $html = $PAGE->get_renderer('local_virtuallab')->render_report_lab_detail($batch, $lab, $users, [], $breakdown);
        $this->assertStringContainsString(report_repository::action_label('viewed'), $html);

        ob_start();
        (new report_exporter())->export_lab_detail($lab, $batchid, 'csv');
        $csv = ob_get_clean();
        $this->assertStringContainsString(fullname($student), $csv);
        $this->assertStringContainsString(report_repository::action_label('viewed'), $csv);
        $this->assertStringNotContainsString(get_string('report_never', 'local_virtuallab'), $csv);
    }
}
