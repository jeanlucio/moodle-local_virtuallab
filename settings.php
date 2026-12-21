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
 * Plugin administration settings.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category(
        'local_virtuallab_category',
        get_string('pluginname', 'local_virtuallab')
    ));

    $settings = new admin_settingpage(
        'local_virtuallab',
        get_string('settings', 'moodle')
    );

    $settings->add(new admin_setting_configtext(
        'local_virtuallab/max_teachers_per_lab',
        get_string('settings_max_teachers', 'local_virtuallab'),
        get_string('settings_max_teachers_desc', 'local_virtuallab'),
        \local_virtuallab\local\batch_settings::DEFAULT_MAX_TEACHERS,
        \local_virtuallab\local\batch_settings::POSITIVE_INT_REGEX,
        5
    ));

    $settings->add(new admin_setting_heading(
        'local_virtuallab/heading_lifecycle',
        get_string('settings_lifecycle', 'local_virtuallab'),
        ''
    ));

    $lifecyclemonths = new admin_setting_configtext(
        'local_virtuallab/lifecycle_months',
        get_string('settings_lifecycle_months', 'local_virtuallab'),
        get_string('settings_lifecycle_months_desc', 'local_virtuallab'),
        0,
        \local_virtuallab\local\batch_settings::NON_NEGATIVE_INT_REGEX,
        5
    );
    $lifecyclemonths->set_updatedcallback('local_virtuallab\local\lifecycle::on_global_setting_changed');
    $settings->add($lifecyclemonths);

    $lifecycleaction = new admin_setting_configselect(
        'local_virtuallab/lifecycle_action',
        get_string('settings_lifecycle_action', 'local_virtuallab'),
        get_string('settings_lifecycle_action_desc', 'local_virtuallab'),
        0,
        [
            0 => get_string('settings_lifecycle_action_none', 'local_virtuallab'),
            1 => get_string('settings_lifecycle_action_reset', 'local_virtuallab'),
            2 => get_string('settings_lifecycle_action_delete', 'local_virtuallab'),
        ]
    );
    $lifecycleaction->set_updatedcallback('local_virtuallab\local\lifecycle::on_global_setting_changed');
    $settings->add($lifecycleaction);

    $settings->add(new admin_setting_configtext(
        'local_virtuallab/warning_days_before',
        get_string('settings_warning_days', 'local_virtuallab'),
        get_string('settings_warning_days_desc', 'local_virtuallab'),
        7,
        \local_virtuallab\local\batch_settings::NON_NEGATIVE_INT_REGEX,
        5
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_virtuallab/notify_admin_copy',
        get_string('settings_notify_admin', 'local_virtuallab'),
        get_string('settings_notify_admin_desc', 'local_virtuallab'),
        0
    ));

    $ADMIN->add('local_virtuallab_category', $settings);

    $ADMIN->add('local_virtuallab_category', new admin_externalpage(
        'local_virtuallab_manage',
        get_string('manage_batches', 'local_virtuallab'),
        new moodle_url('/local/virtuallab/manage.php'),
        'moodle/site:config'
    ));
}
