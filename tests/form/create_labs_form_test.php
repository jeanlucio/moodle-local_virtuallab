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
 * Tests for the lab creation form.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab\form;

use advanced_testcase;
use local_virtuallab\local\course_factory;

/**
 * Tests the server-side limits of the lab count and that the form offers its fields.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_virtuallab\form\create_labs_form
 */
final class create_labs_form_test extends advanced_testcase {
    /**
     * Returns the validation errors for a submitted lab count.
     *
     * @param array $data Submitted values.
     * @return array
     */
    private function validate(array $data): array {
        $this->resetAfterTest();
        return (new create_labs_form())->validation($data, []);
    }

    /**
     * Counts from one up to the maximum are accepted.
     */
    public function test_counts_within_the_limits_are_accepted(): void {
        $this->assertArrayNotHasKey('labcount', $this->validate(['labcount' => '1']));
        $this->assertArrayNotHasKey('labcount', $this->validate(['labcount' => (string) course_factory::MAX_LABS]));
    }

    /**
     * A count below one, missing or not a number is refused, whatever the browser sent.
     */
    public function test_counts_below_one_are_refused(): void {
        $this->assertArrayHasKey('labcount', $this->validate(['labcount' => '0']));
        $this->assertArrayHasKey('labcount', $this->validate(['labcount' => '-3']));
        $this->assertArrayHasKey('labcount', $this->validate(['labcount' => 'many']));
        $this->assertArrayHasKey('labcount', $this->validate([]));
    }

    /**
     * A count above the maximum is refused with the limit in the message.
     */
    public function test_counts_above_the_maximum_are_refused(): void {
        $errors = $this->validate(['labcount' => (string) (course_factory::MAX_LABS + 1)]);

        $this->assertArrayHasKey('labcount', $errors);
        $this->assertStringContainsString((string) course_factory::MAX_LABS, $errors['labcount']);
        $this->assertArrayHasKey('labcount', $this->validate(['labcount' => '99999999']));
    }

    /**
     * The form shows the prefix and the count, starting at five labs.
     */
    public function test_form_offers_prefix_and_count(): void {
        $this->resetAfterTest();

        $html = (new create_labs_form())->render();

        $this->assertStringContainsString('name="nameprefix"', $html);
        $this->assertStringContainsString('name="labcount"', $html);
        $this->assertStringContainsString('name="batchid"', $html);
        $this->assertStringContainsString('value="5"', $html);
    }
}
