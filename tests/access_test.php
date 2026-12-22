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
 * PHPUnit tests for the capability definitions.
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
 * Tests the risks declared by the capabilities of local_virtuallab.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class access_test extends advanced_testcase {
    /**
     * The role screens warn about personal data, and about data loss for the management capability,
     * and the panel capability counts as a write one because it enrols and unenrols the user.
     */
    public function test_capabilities_declare_their_risks(): void {
        $this->assertEquals(
            RISK_PERSONAL | RISK_DATALOSS,
            get_capability_info('local/virtuallab:manage')->riskbitmask
        );
        $this->assertEquals(RISK_PERSONAL, get_capability_info('local/virtuallab:view')->riskbitmask);
        $this->assertSame('write', get_capability_info('local/virtuallab:view')->captype);
    }

    /**
     * A delegated teacher has roles to give in a lab of the batch, so they can enrol people.
     */
    public function test_delegated_teacher_can_give_course_roles(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $teacher = $this->getDataGenerator()->create_user();
        $batchid = (new batch_manager())->create_batch('Turma', [$teacher->id], 'Lab');
        [$courseid] = (new course_factory())->create_labs($batchid, 1);

        $this->setUser($teacher);
        $assignable = array_keys(get_assignable_roles(\context_course::instance($courseid)));

        foreach (['teacher', 'student'] as $shortname) {
            $this->assertContains((int) $DB->get_field('role', 'id', ['shortname' => $shortname]), $assignable);
        }
    }
}
