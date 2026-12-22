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
 * PHPUnit tests for batch_settings.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab;

use advanced_testcase;
use local_virtuallab\local\batch_settings;

/**
 * Tests resolution of effective per-batch settings.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class batch_settings_test extends advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * NULL overrides fall back to the global defaults.
     */
    public function test_effective_uses_global_default_when_null(): void {
        set_config('max_teachers_per_lab', 4, 'local_virtuallab');
        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('lifecycle_action', 1, 'local_virtuallab');
        set_config('warning_days_before', 7, 'local_virtuallab');

        $batch = (object) [
            'maxteachers'     => null,
            'lifecyclemonths' => null,
            'lifecycleaction' => null,
            'warningdays'     => null,
        ];

        $effective = batch_settings::effective($batch);

        $this->assertSame(4, $effective->maxteachers);
        $this->assertSame(6, $effective->lifecyclemonths);
        $this->assertSame(1, $effective->lifecycleaction);
        $this->assertSame(7, $effective->warningdays);
    }

    /**
     * Set overrides win over the global defaults, including an explicit zero.
     */
    public function test_effective_uses_override_when_set(): void {
        set_config('lifecycle_months', 6, 'local_virtuallab');
        set_config('warning_days_before', 7, 'local_virtuallab');

        $batch = (object) [
            'maxteachers'     => 1,
            'lifecyclemonths' => 12,
            'lifecycleaction' => 2,
            'warningdays'     => 0,
        ];

        $effective = batch_settings::effective($batch);

        $this->assertSame(1, $effective->maxteachers);
        $this->assertSame(12, $effective->lifecyclemonths);
        $this->assertSame(2, $effective->lifecycleaction);
        $this->assertSame(0, $effective->warningdays);
    }

    /**
     * A site warning setting of 0 turns the warning emails off, so the inherited default
     * stays 0 rather than falling back to any other value.
     */
    public function test_site_defaults_keep_warning_days_zero(): void {
        set_config('warning_days_before', 0, 'local_virtuallab');

        $this->assertSame(0, batch_settings::site_defaults()->warningdays);
        $this->assertSame(0, batch_settings::effective((object) ['warningdays' => null])->warningdays);
    }

    /**
     * A missing slot holders setting, or one below 1 saved before the setting was
     * validated, falls back to the default instead of marking every lab as full.
     */
    public function test_unusable_max_teachers_falls_back_to_the_default(): void {
        unset_config('max_teachers_per_lab', 'local_virtuallab');
        $this->assertSame(batch_settings::DEFAULT_MAX_TEACHERS, batch_settings::site_defaults()->maxteachers);

        foreach (['0', '-1'] as $legacy) {
            set_config('max_teachers_per_lab', $legacy, 'local_virtuallab');
            $this->assertSame(batch_settings::DEFAULT_MAX_TEACHERS, batch_settings::site_defaults()->maxteachers);
        }
    }

    /**
     * A slot holders override below 1, saved by an older version or by code, falls back to the
     * site default; a valid override and an empty one keep their meaning.
     */
    public function test_override_below_one_falls_back_to_the_site_default(): void {
        set_config('max_teachers_per_lab', 4, 'local_virtuallab');

        foreach ([0, '0', -2] as $legacy) {
            $this->assertSame(4, batch_settings::effective((object) ['maxteachers' => $legacy])->maxteachers);
        }
        $this->assertSame(2, batch_settings::effective((object) ['maxteachers' => 2])->maxteachers);
        $this->assertSame(4, batch_settings::effective((object) ['maxteachers' => null])->maxteachers);
    }

    /**
     * The admin setting accepts only whole numbers from 1 up.
     */
    public function test_max_teachers_setting_accepts_only_positive_numbers(): void {
        global $CFG;
        // Moodle 4.5 does not load the admin library in the PHPUnit bootstrap.
        require_once($CFG->libdir . '/adminlib.php');

        $this->setAdminUser();
        $setting = admin_get_root(true, true)->locate('local_virtuallab')
            ->settings->{'local_virtuallabmax_teachers_per_lab'};

        foreach (['1', '3', '25'] as $valid) {
            $this->assertTrue($setting->validate($valid), "should accept $valid");
        }
        foreach (['0', '-1', '03', '1.5', 'abc', ''] as $invalid) {
            $this->assertIsString($setting->validate($invalid), "should reject '$invalid'");
        }
    }

    /**
     * A negative number stored by an earlier version, globally or on a batch, counts as 0 (off).
     */
    public function test_negative_values_count_as_zero(): void {
        set_config('lifecycle_months', -3, 'local_virtuallab');
        set_config('lifecycle_action', -1, 'local_virtuallab');
        set_config('warning_days_before', -7, 'local_virtuallab');

        $global = batch_settings::effective((object) []);
        $this->assertSame(0, $global->lifecyclemonths);
        $this->assertSame(0, $global->lifecycleaction);
        $this->assertSame(0, $global->warningdays);

        $batch = batch_settings::effective((object) ['lifecyclemonths' => -2, 'warningdays' => '-5']);
        $this->assertSame(0, $batch->lifecyclemonths);
        $this->assertSame(0, $batch->warningdays);
    }

    /**
     * The settings page refuses negative numbers where 0 turns the feature off.
     */
    public function test_admin_settings_refuse_negative_numbers(): void {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');
        $this->setAdminUser();
        $page = admin_get_root(true, true)->locate('local_virtuallab');

        foreach (['lifecycle_months', 'warning_days_before'] as $name) {
            $setting = $page->settings->{'local_virtuallab' . $name};
            $this->assertNotSame(true, $setting->validate('-3'), $name);
            $this->assertTrue($setting->validate('0'), $name);
            $this->assertTrue($setting->validate('12'), $name);
        }
    }
}
