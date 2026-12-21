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
 * PHPUnit tests for the upgrade steps.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use local_virtuallab\local\batch_manager;
use local_virtuallab\local\course_factory;

/**
 * Tests the upgrade steps of local_virtuallab.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class upgrade_test extends advanced_testcase {
    /**
     * Creates a batch with two labs.
     *
     * @return \stdClass The batch record, with a courseids property.
     */
    private function create_batch(): \stdClass {
        $teacher = $this->getDataGenerator()->create_user();
        $manager = new batch_manager();
        $batchid = $manager->create_batch('Upgrade Batch', [$teacher->id], 'Lab');
        $courseids = (new course_factory())->create_labs($batchid, 2);

        $batch = $manager->get_batch($batchid);
        $batch->courseids = $courseids;

        return $batch;
    }

    /**
     * Step 2026122100 removes the rows orphaned by earlier versions, keeping healthy data and every course.
     */
    public function test_upgrade_removes_orphan_rows(): void {
        global $CFG, $DB;

        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/local/virtuallab/db/upgrade.php');
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $healthy = $this->create_batch();
        $nocategory = $this->create_batch();
        $target = $this->getDataGenerator()->create_category();

        // Deletions no earlier version followed: a batch category and one lab course, with no observer running.
        $sink = $this->redirectEvents();
        \core_course_category::get($nocategory->categoryid)->delete_move($target->id);
        delete_course($healthy->courseids[1], false);
        $sink->close();

        // Rows of a batch deleted through the plugin, which used to leave these two tables alone.
        $DB->insert_record('local_virtuallab_batch_teachers', (object) ['batchid' => 999999, 'userid' => 2]);
        $DB->insert_record('local_virtuallab_batch_tasks', (object) [
            'batchid' => 999999,
            'title' => 'Orphan',
            'sortorder' => 0,
            'timecreated' => time(),
        ]);

        set_config('version', 2026120300, 'local_virtuallab');
        $this->assertTrue(xmldb_local_virtuallab_upgrade(2026120300));

        $this->assertEquals([$healthy->id], array_keys($DB->get_records('local_virtuallab_batches')));
        $this->assertEquals(
            [$healthy->courseids[0]],
            array_values($DB->get_fieldset_select('local_virtuallab_courses', 'courseid', ''))
        );
        $this->assertFalse($DB->record_exists_select('local_virtuallab_batch_teachers', 'batchid <> ?', [$healthy->id]));
        $this->assertFalse($DB->record_exists_select('local_virtuallab_batch_tasks', 'batchid <> ?', [$healthy->id]));
        $this->assertTrue($DB->record_exists('local_virtuallab_batch_teachers', ['batchid' => $healthy->id]));
        $this->assertTrue($DB->record_exists('course', ['id' => $nocategory->courseids[0]]));
    }

    /**
     * The upgrade gives the delegated role the roles an editing teacher manages, and forgets
     * the warnings sent before the clock of their lab restarted.
     */
    public function test_upgrade_allows_role_management_and_forgets_stale_warnings(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/local/virtuallab/db/upgrade.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $restarted = $this->create_batch();
        $current = $this->create_batch();
        $roleid = (int) get_config('local_virtuallab', 'managerroleid');
        foreach (['assign', 'override', 'switch', 'view'] as $type) {
            $DB->delete_records("role_allow_{$type}", ['roleid' => $roleid]);
        }
        set_config('lifecycle_epoch', 1000, 'local_virtuallab');
        $DB->set_field('local_virtuallab_courses', 'lastwarn', 3000, ['batchid' => $current->id]);
        $DB->set_field('local_virtuallab_courses', 'lastwarn', 3000, ['batchid' => $restarted->id]);
        $DB->set_field('local_virtuallab_batches', 'lifecyclestart', 4000, ['id' => $restarted->id]);

        set_config('version', 2026122100, 'local_virtuallab');
        $this->assertTrue(xmldb_local_virtuallab_upgrade(2026122100));

        $sourceid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        foreach (['assign', 'override', 'switch', 'view'] as $type) {
            $this->assertEqualsCanonicalizing(
                $DB->get_fieldset_select("role_allow_{$type}", "allow{$type}", 'roleid = ?', [$sourceid]),
                $DB->get_fieldset_select("role_allow_{$type}", "allow{$type}", 'roleid = ?', [$roleid])
            );
        }
        $this->assertEquals(0, $DB->count_records_select(
            'local_virtuallab_courses',
            'batchid = ? AND lastwarn > 0',
            [$restarted->id]
        ));
        $this->assertEquals(2, $DB->count_records('local_virtuallab_courses', ['batchid' => $current->id, 'lastwarn' => 3000]));
    }
}
