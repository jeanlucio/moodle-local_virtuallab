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
     * The role screens warn about personal data, and about data loss for the management capability.
     */
    public function test_capabilities_declare_their_risks(): void {
        $this->assertEquals(
            RISK_PERSONAL | RISK_DATALOSS,
            get_capability_info('local/virtuallab:manage')->riskbitmask
        );
        $this->assertEquals(RISK_PERSONAL, get_capability_info('local/virtuallab:view')->riskbitmask);
    }
}
