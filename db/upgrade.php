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
 * Upgrade steps for local_virtuallab.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Runs the upgrade steps of local_virtuallab.
 *
 * @param int $oldversion The version the site is upgrading from.
 * @return bool
 */
function xmldb_local_virtuallab_upgrade(int $oldversion): bool {
    if ($oldversion < 2026122100) {
        local_virtuallab_upgrade_remove_orphans();
        upgrade_plugin_savepoint(true, 2026122100, 'local', 'virtuallab');
    }

    if ($oldversion < 2026122101) {
        local_virtuallab_upgrade_allow_role_management();
        local_virtuallab_upgrade_forget_stale_warnings();
        upgrade_plugin_savepoint(true, 2026122101, 'local', 'virtuallab');
    }

    return true;
}

// Step functions are frozen copies of the logic of their version: they never call plugin classes,
// so a later change to those classes cannot alter what an old step does.

/**
 * Removes the rows left behind by deletions that earlier versions did not follow (step 2026122100).
 *
 * That covers batches whose category was deleted through core, teacher and task rows of deleted
 * batches, and labs whose course or batch no longer exists. No course is touched.
 *
 * @return void
 */
function local_virtuallab_upgrade_remove_orphans(): void {
    global $DB;

    $DB->delete_records_select(
        'local_virtuallab_batches',
        'categoryid NOT IN (SELECT id FROM {course_categories})'
    );

    $nobatch = 'batchid NOT IN (SELECT id FROM {local_virtuallab_batches})';
    $DB->delete_records_select('local_virtuallab_batch_teachers', $nobatch);
    $DB->delete_records_select('local_virtuallab_batch_tasks', $nobatch);
    $DB->delete_records_select('local_virtuallab_courses', $nobatch);

    $DB->delete_records_select('local_virtuallab_courses', 'courseid NOT IN (SELECT id FROM {course})');
}

/**
 * Gives the delegated role the roles an editing teacher can manage (step 2026122101).
 *
 * @return void
 */
function local_virtuallab_upgrade_allow_role_management(): void {
    global $DB;

    $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'virtuallabmanager']);
    $sourceid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
    if (!$roleid || !$sourceid) {
        return;
    }

    foreach (['assign', 'override', 'switch', 'view'] as $type) {
        $table = "role_allow_{$type}";
        $column = "allow{$type}";
        $current = $DB->get_fieldset_select($table, $column, 'roleid = ?', [$roleid]);
        foreach (array_diff($DB->get_fieldset_select($table, $column, 'roleid = ?', [$sourceid]), $current) as $targetid) {
            $DB->insert_record($table, (object) ['roleid' => $roleid, $column => $targetid]);
        }
    }
}

/**
 * Forgets the warnings sent before the lifecycle clock of their lab restarted (step 2026122101).
 *
 * Such a warning announced a date that no longer holds, and kept a new one from being sent.
 *
 * @return void
 */
function local_virtuallab_upgrade_forget_stale_warnings(): void {
    global $DB;

    $epoch = (int) get_config('local_virtuallab', 'lifecycle_epoch');
    $DB->set_field_select('local_virtuallab_courses', 'lastwarn', 0, 'lastwarn > 0 AND lastwarn < ?', [$epoch]);

    $restarted = 'lastwarn > 0 AND EXISTS (
        SELECT 1
          FROM {local_virtuallab_batches} b
         WHERE b.id = {local_virtuallab_courses}.batchid
           AND b.lifecyclestart > {local_virtuallab_courses}.lastwarn)';
    $DB->set_field_select('local_virtuallab_courses', 'lastwarn', 0, $restarted);
}
