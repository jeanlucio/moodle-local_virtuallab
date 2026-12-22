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
 * PHPUnit tests for maintenance_service.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use local_virtuallab\local\batch_manager;
use local_virtuallab\local\course_factory;
use local_virtuallab\local\maintenance_service;

/**
 * Tests for reset and delete operations, including cross-batch ownership checks.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class maintenance_service_test extends advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Creates a batch with the given number of labs and returns IDs.
     *
     * @param int $labcount Number of labs to create.
     * @return array{batchid: int, courseids: int[]}
     */
    private function create_batch_with_labs(int $labcount = 2): array {
        $user     = $this->getDataGenerator()->create_user();
        $mgr      = new batch_manager();
        $batchid  = $mgr->create_batch('Test Batch', [$user->id], 'Lab');
        $factory  = new course_factory();
        $courseids = $factory->create_labs($batchid, $labcount);
        return ['batchid' => $batchid, 'courseids' => $courseids];
    }

    /**
     * Resetting a lab updates lastreset and leaves the course intact.
     */
    public function test_reset_lab_updates_lastreset(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $this->assertEquals(0, (int) $lab->lastreset);

        $service = new maintenance_service();
        $service->reset_lab((int) $lab->id, $batchid);

        $updated = $DB->get_record('local_virtuallab_courses', ['id' => $lab->id]);
        $this->assertGreaterThan(0, (int) $updated->lastreset);
        $this->assertTrue($DB->record_exists('course', ['id' => $lab->courseid]));
    }

    /**
     * Resetting a lab restores the course fullname and shortname a student renamed.
     */
    public function test_reset_lab_restores_original_name(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);

        $lab           = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $originalname  = $lab->originalfullname;
        $originalshort = $lab->originalshortname;
        $this->assertNotEmpty($originalname);

        // Simulate a student renaming their sandbox course.
        $DB->set_field('course', 'fullname', 'Renamed by student', ['id' => $lab->courseid]);
        $DB->set_field('course', 'shortname', 'renamed-short', ['id' => $lab->courseid]);

        $service = new maintenance_service();
        $service->reset_lab((int) $lab->id, $batchid);

        $course = $DB->get_record('course', ['id' => $lab->courseid], 'fullname, shortname');
        $this->assertEquals($originalname, $course->fullname);
        $this->assertEquals($originalshort, $course->shortname);
    }

    /**
     * The shortname is not restored when another course already holds it, so the reset
     * cannot fail on the unique-shortname constraint.
     */
    public function test_reset_lab_keeps_shortname_when_taken(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);
        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);

        // Rename the lab, then let another course occupy the original shortname.
        $DB->set_field('course', 'shortname', 'renamed-short', ['id' => $lab->courseid]);
        $this->getDataGenerator()->create_course(['shortname' => $lab->originalshortname]);

        $service = new maintenance_service();
        $service->reset_lab((int) $lab->id, $batchid);

        $course = $DB->get_record('course', ['id' => $lab->courseid], 'fullname, shortname');
        $this->assertEquals('renamed-short', $course->shortname);
        $this->assertEquals($lab->originalfullname, $course->fullname);
    }

    /**
     * Resetting a lab with a wrong batchid throws because the ownership check fails.
     */
    public function test_reset_lab_wrong_batch_throws(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);
        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);

        $service = new maintenance_service();
        $this->expectException(\dml_missing_record_exception::class);
        $service->reset_lab((int) $lab->id, 99999);
    }

    /**
     * Deleting a lab removes the Moodle course and the registry row.
     */
    public function test_delete_lab_removes_course_and_registry(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);
        $lab      = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        $courseid = (int) $lab->courseid;

        $service = new maintenance_service();
        $service->delete_lab((int) $lab->id, $batchid);

        $this->assertFalse($DB->record_exists('local_virtuallab_courses', ['id' => $lab->id]));
        $this->assertFalse($DB->record_exists('course', ['id' => $courseid]));
    }

    /**
     * Deleting a lab with a wrong batchid throws because the ownership check fails.
     */
    public function test_delete_lab_wrong_batch_throws(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);
        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);

        $service = new maintenance_service();
        $this->expectException(\dml_missing_record_exception::class);
        $service->delete_lab((int) $lab->id, 99999);
    }

    /**
     * Deleting a batch removes every lab course and the batch record itself.
     */
    public function test_delete_batch_removes_all_labs_and_batch(): void {
        global $DB;

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs(3);

        $service = new maintenance_service();
        $service->delete_batch($batchid);

        $this->assertFalse($DB->record_exists('local_virtuallab_batches', ['id' => $batchid]));
        $this->assertEquals(0, $DB->count_records('local_virtuallab_courses', ['batchid' => $batchid]));

        foreach ($courseids as $courseid) {
            $this->assertFalse($DB->record_exists('course', ['id' => $courseid]));
        }
    }

    /**
     * Deletes a lab course the way it happened before the plugin observed course deletions.
     *
     * @param int $courseid Course to delete without running any observer.
     */
    private function delete_course_unobserved(int $courseid): void {
        $sink = $this->redirectEvents();
        delete_course($courseid, false);
        $sink->close();
    }

    /**
     * A batch with a lab whose course is already gone can still be deleted.
     */
    public function test_delete_batch_with_orphan_lab(): void {
        global $DB;

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs(3);
        $this->delete_course_unobserved($courseids[1]);

        (new maintenance_service())->delete_batch($batchid);

        $this->assertFalse($DB->record_exists('local_virtuallab_batches', ['id' => $batchid]));
        $this->assertFalse($DB->record_exists('local_virtuallab_courses', ['batchid' => $batchid]));
        foreach ($courseids as $courseid) {
            $this->assertFalse($DB->record_exists('course', ['id' => $courseid]));
        }
    }

    /**
     * A single lab whose course is already gone can be removed.
     */
    public function test_delete_orphan_lab(): void {
        global $DB;

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs(1);
        $labid = (int) $DB->get_field('local_virtuallab_courses', 'id', ['batchid' => $batchid], MUST_EXIST);
        $this->delete_course_unobserved($courseids[0]);

        (new maintenance_service())->delete_lab($labid, $batchid);

        $this->assertFalse($DB->record_exists('local_virtuallab_courses', ['id' => $labid]));
    }

    /**
     * Deleting a batch leaves no teacher or checklist task row behind.
     */
    public function test_delete_batch_removes_teachers_and_tasks(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);
        (new \local_virtuallab\local\task_manager())->set_tasks_from_text($batchid, "First\nSecond");
        $this->assertSame(1, $DB->count_records('local_virtuallab_batch_teachers', ['batchid' => $batchid]));
        $this->assertSame(2, $DB->count_records('local_virtuallab_batch_tasks', ['batchid' => $batchid]));

        (new maintenance_service())->delete_batch($batchid);

        $this->assertSame(0, $DB->count_records('local_virtuallab_batch_teachers', ['batchid' => $batchid]));
        $this->assertSame(0, $DB->count_records('local_virtuallab_batch_tasks', ['batchid' => $batchid]));
    }

    /**
     * A reset also clears what the occupants left inside the activities: forum posts, comments
     * and groups, while the activities themselves stay.
     */
    public function test_reset_lab_clears_user_data_inside_activities(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/comment/lib.php');

        ['batchid' => $batchid, 'courseids' => $courseids] = $this->create_batch_with_labs(1);
        $courseid = (int) $courseids[0];
        $generator = $this->getDataGenerator();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $courseid, 'student');
        $forum = $generator->create_module('forum', ['course' => $courseid]);
        $generator->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $courseid,
            'forum' => $forum->id,
            'userid' => $student->id,
        ]);
        $generator->create_group(['courseid' => $courseid]);
        $DB->insert_record('comments', (object) [
            'contextid' => \context_course::instance($courseid)->id,
            'component' => 'block_comments',
            'commentarea' => 'page_comments',
            'itemid' => 0,
            'content' => 'Left by a previous occupant',
            'format' => FORMAT_PLAIN,
            'userid' => $student->id,
            'timecreated' => time(),
        ]);
        $this->assertSame(1, $DB->count_records('forum_discussions', ['forum' => $forum->id]));

        $lab = $DB->get_record('local_virtuallab_courses', ['batchid' => $batchid]);
        (new maintenance_service())->reset_lab((int) $lab->id, $batchid);

        $this->assertSame(0, $DB->count_records('forum_discussions', ['forum' => $forum->id]));
        $this->assertSame(0, $DB->count_records('groups', ['courseid' => $courseid]));
        $this->assertSame(0, $DB->count_records('comments', ['contextid' => \context_course::instance($courseid)->id]));
        $this->assertTrue($DB->record_exists('forum', ['id' => $forum->id]));
    }

    /**
     * Deleting a batch whose subcategory has to stay still removes the teachers' role assignments.
     */
    public function test_delete_batch_removes_role_assignments_when_the_category_stays(): void {
        global $DB;

        ['batchid' => $batchid] = $this->create_batch_with_labs(1);
        $categoryid = (int) $DB->get_field('local_virtuallab_batches', 'categoryid', ['id' => $batchid]);
        $this->getDataGenerator()->create_course(['category' => $categoryid]);
        $this->assertTrue($DB->record_exists('role_assignments', ['component' => 'local_virtuallab', 'itemid' => $batchid]));

        (new maintenance_service())->delete_batch($batchid);

        $this->assertTrue($DB->record_exists('course_categories', ['id' => $categoryid]));
        $this->assertFalse($DB->record_exists('role_assignments', ['component' => 'local_virtuallab', 'itemid' => $batchid]));
    }
}
