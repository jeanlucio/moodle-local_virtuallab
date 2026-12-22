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
 * Tests for the batch creation form.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab\form;

use advanced_testcase;

/**
 * Tests that the batch creation form offers the name and the teacher selector.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_virtuallab\form\create_batch_form
 */
final class create_batch_form_test extends advanced_testcase {
    /**
     * The name and the responsible teachers are both asked for.
     */
    public function test_form_offers_name_and_teachers(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $html = (new create_batch_form())->render();

        $this->assertStringContainsString('name="name"', $html);
        $this->assertStringContainsString('name="teacherids[]"', $html);
        $this->assertStringContainsString(get_string('create_batch', 'local_virtuallab'), $html);
    }
}
