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
 * Tests for the batch editing form.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab\form;

use advanced_testcase;
use local_virtuallab\local\batch_manager;

/**
 * Tests the override hints, validation and teacher choice of the batch editing form.
 *
 * @package    local_virtuallab
 * @covers     \local_virtuallab\form\edit_batch_form
 */
final class edit_batch_form_test extends advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Returns the validation errors for the given override values.
     *
     * @param string $maxteachers     Submitted slot holders override.
     * @param string $lifecyclemonths Submitted lifecycle months override.
     * @param string $warningdays     Submitted warning days override.
     * @return array
     */
    private function validate_overrides(string $maxteachers, string $lifecyclemonths = '', string $warningdays = ''): array {
        $form = new edit_batch_form();
        return $form->validation([
            'maxteachers'     => $maxteachers,
            'lifecyclemonths' => $lifecyclemonths,
            'warningdays'     => $warningdays,
        ], []);
    }

    /**
     * The "default" hints show the values a batch actually inherits: a site warning setting
     * of 0 (warning emails off) is shown as 0, not replaced by 7.
     */
    public function test_default_hints_show_the_inherited_values(): void {
        set_config('max_teachers_per_lab', 4, 'local_virtuallab');
        set_config('warning_days_before', 0, 'local_virtuallab');

        $html = (new edit_batch_form())->render();

        $this->assertStringContainsString(get_string('batch_override_placeholder', 'local_virtuallab', 4), $html);
        $this->assertStringContainsString(get_string('batch_override_placeholder', 'local_virtuallab', 0), $html);
        $this->assertStringNotContainsString(get_string('batch_override_placeholder', 'local_virtuallab', 7), $html);
    }

    /**
     * A slot holders override of 0 is refused, since such a lab would always be full;
     * an empty override (inherit) and a positive one are accepted.
     */
    public function test_slot_holders_override_must_be_at_least_one(): void {
        $this->assertArrayHasKey('maxteachers_grp', $this->validate_overrides('0'));
        $this->assertArrayHasKey('maxteachers_grp', $this->validate_overrides('-2'));
        $this->assertSame([], $this->validate_overrides(''));
        $this->assertSame([], $this->validate_overrides('2'));
    }

    /**
     * The other overrides keep accepting 0: no lifecycle and no warning emails.
     */
    public function test_other_overrides_still_accept_zero(): void {
        $this->assertSame([], $this->validate_overrides('', '0', '0'));
    }

    /**
     * Submits the form as the current user and returns it.
     *
     * @param array $values     Submitted values that differ from an untouched form.
     * @param array $customdata Form custom data.
     * @return edit_batch_form
     */
    private function submit(array $values, array $customdata): edit_batch_form {
        edit_batch_form::mock_submit($values + [
            'name' => 'Turma',
            'nameprefix' => 'Lab',
            'checklisttasks' => '',
            'maxteachers' => '',
            'lifecyclemonths' => '',
            'lifecycleaction' => '',
            'warningdays' => '',
        ]);

        return new edit_batch_form(null, $customdata);
    }

    /**
     * Who can search the site users may choose any of them and has no email field.
     */
    public function test_user_search_is_offered_to_who_may_use_it(): void {
        $teacher = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();

        $this->assertStringNotContainsString('name="teacheremail"', (new edit_batch_form())->render());

        $form = $this->submit(['teacherids' => [$other->id]], ['teachers' => [$teacher->id => fullname($teacher)]]);
        $this->assertEquals([$other->id], $form->get_teacher_ids($form->get_data()));
    }

    /**
     * A delegated teacher, who cannot search the site users, adds a co-responsible by exact
     * email, and cannot choose anyone else by sending an ID.
     */
    public function test_delegated_teacher_adds_co_responsible_by_email(): void {
        $teacher = $this->getDataGenerator()->create_user();
        $colleague = $this->getDataGenerator()->create_user(['email' => 'colleague@example.com']);
        $stranger = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->create_user(['email' => 'suspended@example.com', 'suspended' => 1]);
        $sink = $this->redirectMessages();
        $batchid = (new batch_manager())->create_batch('Turma', [$teacher->id], 'Lab');
        $sink->close();
        $this->setUser($teacher);
        $customdata = ['teachers' => [$teacher->id => fullname($teacher)]];

        $this->assertStringContainsString('name="teacheremail"', (new edit_batch_form(null, $customdata))->render());

        $form = $this->submit([
            'batchid' => $batchid,
            'teacherids' => [$teacher->id, $stranger->id],
            'teacheremail' => 'Colleague@example.com',
        ], $customdata);
        $data = $form->get_data();
        $this->assertNotNull($data);
        $this->assertEquals([$teacher->id, $colleague->id], $form->get_teacher_ids($data));

        foreach (['nobody@example.com', 'suspended@example.com', 'not an address'] as $email) {
            $errors = $form->validation(
                ['teacheremail' => $email, 'maxteachers' => '', 'lifecyclemonths' => '', 'warningdays' => ''],
                []
            );
            $this->assertArrayHasKey('teacheremail', $errors, $email);
        }
        $errors = $form->validation(
            ['teacheremail' => '', 'teacherids' => [], 'maxteachers' => '', 'lifecyclemonths' => '', 'warningdays' => ''],
            []
        );
        $this->assertArrayHasKey('teacherids', $errors);
    }
}
