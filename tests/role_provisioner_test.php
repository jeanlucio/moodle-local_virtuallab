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
 * Tests for the delegated role provisioning and its removal.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use local_virtuallab\local\batch_manager;
use local_virtuallab\local\course_factory;
use local_virtuallab\local\role_provisioner;

/**
 * Tests that provisioning only touches site-level capabilities and that uninstalling leaves no role behind.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_virtuallab\local\role_provisioner
 */
final class role_provisioner_test extends advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Overrides of editingteacher made elsewhere are not copied, and overrides of the
     * delegated role itself survive a new provisioning.
     */
    public function test_provisioning_leaves_other_contexts_alone(): void {
        global $DB;

        $roleid = role_provisioner::ensure_role();
        $teacherid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $course = $this->getDataGenerator()->create_course();
        $category = $this->getDataGenerator()->create_category();
        $coursecontext = \context_course::instance($course->id);
        $categorycontext = \context_coursecat::instance($category->id);
        assign_capability('moodle/course:manageactivities', CAP_PROHIBIT, $teacherid, $coursecontext->id, true);
        assign_capability('moodle/course:view', CAP_PROHIBIT, $roleid, $categorycontext->id, true);

        $this->assertSame($roleid, role_provisioner::ensure_role());

        $this->assertFalse($DB->record_exists('role_capabilities', ['roleid' => $roleid, 'contextid' => $coursecontext->id]));
        $this->assertTrue($DB->record_exists('role_capabilities', [
            'roleid' => $roleid,
            'contextid' => $categorycontext->id,
            'capability' => 'moodle/course:view',
        ]));
        $this->assertTrue($DB->record_exists('role_capabilities', [
            'roleid' => $roleid,
            'contextid' => \context_system::instance()->id,
            'capability' => 'local/virtuallab:manage',
        ]));
    }

    /**
     * Provisioning again writes nothing when the role is already right, and fixes only what drifted:
     * an extra capability goes away and a missing or changed one comes back.
     */
    public function test_reprovisioning_writes_only_the_difference(): void {
        global $DB;

        $roleid = role_provisioner::ensure_role();
        $systemid = \context_system::instance()->id;
        $where = ['roleid' => $roleid, 'contextid' => $systemid];
        $before = $DB->get_records_menu('role_capabilities', $where, 'capability', 'capability, permission');

        $sink = $this->redirectEvents();
        role_provisioner::ensure_role();
        $this->assertCount(0, $sink->get_events());
        $sink->close();

        assign_capability('moodle/site:config', CAP_ALLOW, $roleid, $systemid, true);
        assign_capability('moodle/course:view', CAP_PREVENT, $roleid, $systemid, true);
        unassign_capability('local/virtuallab:manage', $roleid, $systemid);

        $sink = $this->redirectEvents();
        role_provisioner::ensure_role();
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(3, $events);
        $this->assertEquals(
            $before,
            $DB->get_records_menu('role_capabilities', $where, 'capability', 'capability, permission')
        );
    }

    /**
     * Uninstalling removes the delegated role and its assignments, whatever the core leaves, and
     * keeps the assignments of other roles and the categories of the batches.
     */
    public function test_uninstall_removes_the_role_and_its_assignments(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/virtuallab/db/uninstall.php');

        $teacher = $this->getDataGenerator()->create_user();
        $batchid = (new batch_manager())->create_batch('Uninstall batch', [$teacher->id], 'Lab');
        (new course_factory())->create_labs($batchid, 1);
        $roleid = role_provisioner::get_role_id();
        $studentid = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
        $this->assertTrue($DB->record_exists('role_allow_switch', ['roleid' => $roleid]));
        $this->assertTrue($DB->record_exists('role_allow_view', ['roleid' => $roleid]));
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($other->id, $course->id, 'student');
        $categoryid = (int) $DB->get_field('local_virtuallab_batches', 'categoryid', ['id' => $batchid]);
        $this->assertTrue($DB->record_exists('role_assignments', ['roleid' => $roleid, 'component' => 'local_virtuallab']));

        $this->assertTrue(xmldb_local_virtuallab_uninstall());

        $this->assertFalse($DB->record_exists('role', ['id' => $roleid]));
        $this->assertFalse($DB->record_exists('role_assignments', ['component' => 'local_virtuallab']));
        $this->assertFalse($DB->record_exists('role_allow_switch', ['roleid' => $roleid]));
        $this->assertFalse($DB->record_exists('role_allow_view', ['roleid' => $roleid]));
        $this->assertTrue($DB->record_exists('role_assignments', ['roleid' => $studentid, 'userid' => $other->id]));
        $this->assertTrue($DB->record_exists('course_categories', ['id' => $categoryid]));
    }

    /**
     * Uninstalling a site where the role was never created, or was already removed, still succeeds.
     */
    public function test_uninstall_without_a_role_succeeds(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/virtuallab/db/uninstall.php');

        $this->assertFalse($DB->record_exists('role', ['shortname' => 'virtuallabmanager']));
        $this->assertTrue(xmldb_local_virtuallab_uninstall());
    }
}
