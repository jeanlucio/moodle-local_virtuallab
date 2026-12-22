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
 * Tests for the lab and batch events.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab\event;

use advanced_testcase;

/**
 * Tests the names, descriptions and links the log shows for the batch and lab events.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_virtuallab\event\batch_deleted
 * @covers     \local_virtuallab\event\course_deleted
 * @covers     \local_virtuallab\event\course_reset
 */
final class events_test extends advanced_testcase {
    /**
     * A deleted batch is described with its id and the number of labs removed.
     */
    public function test_batch_deleted(): void {
        $this->resetAfterTest();

        $event = batch_deleted::create([
            'objectid' => 7,
            'context'  => \context_system::instance(),
            'other'    => ['labcount' => 3],
        ]);

        $this->assertSame(get_string('eventbatchdeleted', 'local_virtuallab'), batch_deleted::get_name());
        $this->assertStringContainsString('7', $event->get_description());
        $this->assertStringContainsString('3', $event->get_description());
        $this->assertSame('/local/virtuallab/manage.php', $event->get_url()->out_as_local_url(false));
    }

    /**
     * A deleted lab is described with its course and batch, and links to the batch page.
     */
    public function test_course_deleted(): void {
        $this->resetAfterTest();

        $event = course_deleted::create([
            'objectid' => 11,
            'context'  => \context_system::instance(),
            'other'    => ['courseid' => 42, 'batchid' => 9],
        ]);

        $this->assertSame(get_string('eventcoursedeleted', 'local_virtuallab'), course_deleted::get_name());
        $this->assertStringContainsString('42', $event->get_description());
        $this->assertStringContainsString('9', $event->get_description());
        $this->assertSame('/local/virtuallab/manage.php?batchid=9', $event->get_url()->out_as_local_url(false));
    }

    /**
     * A reset lab is described with its course and batch, and links to the course.
     */
    public function test_course_reset(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();

        $event = course_reset::create([
            'objectid' => $course->id,
            'context'  => \context_course::instance($course->id),
            'other'    => ['batchid' => 5, 'labid' => 6],
        ]);

        $this->assertSame(get_string('eventcoursereset', 'local_virtuallab'), course_reset::get_name());
        $this->assertStringContainsString((string) $course->id, $event->get_description());
        $this->assertStringContainsString('5', $event->get_description());
        $this->assertSame('/course/view.php?id=' . $course->id, $event->get_url()->out_as_local_url(false));
    }
}
