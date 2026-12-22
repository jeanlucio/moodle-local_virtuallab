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
 * Provisions the delegated batch-manager role.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab\local;

/**
 * Creates and maintains the role assigned to responsible teachers at their batch category.
 *
 * The role carries local/virtuallab:manage plus the standard "view course without
 * participation" capabilities, so a teacher can manage and inspect the labs of their own
 * batch without being enrolled, while being unable to create courses elsewhere.
 */
class role_provisioner {
    /** @var string Shortname of the delegated role. */
    public const ROLE_SHORTNAME = 'virtuallabmanager';

    /**
     * Ensures the delegated role exists with the right capabilities and context levels.
     *
     * The role mirrors the editingteacher capabilities so a responsible teacher can fully
     * manage the content, grades and enrolments of their batch courses, plus course:view
     * to enter without enrolling — but without the category-level visibility a Manager would
     * bring (no global course list, no "manage courses" page). Idempotent: safe to call on
     * install and on every upgrade. Stores the role ID in plugin config and returns it.
     *
     * @return int The delegated role ID.
     */
    public static function ensure_role(): int {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/lib/accesslib.php');

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => self::ROLE_SHORTNAME]);
        if (!$roleid) {
            $roleid = create_role(
                get_string('role_batchmanager', 'local_virtuallab'),
                self::ROLE_SHORTNAME,
                get_string('role_batchmanager_desc', 'local_virtuallab'),
                'editingteacher'
            );
        }

        set_role_contextlevels($roleid, [CONTEXT_COURSECAT]);

        $systemcontext = \context_system::instance();

        // Mirror the editingteacher capabilities (course content, grades, enrolments) in the system
        // context, applied only where the role is assigned (the batch subcategory), plus entering the
        // courses without enrolling and managing the batch. Overrides an administrator set for this
        // role in a category or course are not ours to touch, and neither are those the site made
        // for editingteacher in other contexts.
        $sourceid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $desired = [
            'moodle/course:view' => CAP_ALLOW,
            'moodle/course:viewhiddensections' => CAP_ALLOW,
            'local/virtuallab:manage' => CAP_ALLOW,
        ];
        if ($sourceid) {
            $source = ['roleid' => $sourceid, 'contextid' => $systemcontext->id];
            $mirrored = $DB->get_records_menu('role_capabilities', $source, '', 'capability, permission');
            $desired = $desired + $mirrored;
        }

        // Only the difference is written, so re-provisioning an existing role stays quiet instead
        // of logging an unassign and an assign event for every capability.
        $current = $DB->get_records_menu(
            'role_capabilities',
            ['roleid' => $roleid, 'contextid' => $systemcontext->id],
            '',
            'capability, permission'
        );
        foreach (array_keys(array_diff_key($current, $desired)) as $capability) {
            unassign_capability($capability, $roleid, $systemcontext->id);
        }
        foreach ($desired as $capability => $permission) {
            if (!isset($current[$capability]) || (int) $current[$capability] !== (int) $permission) {
                assign_capability($capability, $permission, $roleid, $systemcontext->id, true);
            }
        }

        if ($sourceid) {
            self::copy_allowed_roles($sourceid, $roleid);
        }

        set_config('managerroleid', $roleid, 'local_virtuallab');

        return $roleid;
    }

    /**
     * Lets a role assign, override, switch to and view the same roles as another one.
     *
     * Without these rows a responsible teacher has the enrolment capabilities but no role to
     * give, so nobody can be enrolled. Only adds what is missing.
     *
     * @param int $sourceid Role to copy from.
     * @param int $roleid   Role to copy to.
     * @return void
     */
    private static function copy_allowed_roles(int $sourceid, int $roleid): void {
        global $DB;

        foreach (['assign', 'override', 'switch', 'view'] as $type) {
            $table = "role_allow_{$type}";
            $column = "allow{$type}";
            $current = $DB->get_fieldset_select($table, $column, 'roleid = ?', [$roleid]);
            $allow = "core_role_set_{$type}_allowed";
            foreach (array_diff($DB->get_fieldset_select($table, $column, 'roleid = ?', [$sourceid]), $current) as $targetid) {
                $allow($roleid, $targetid);
            }
        }
    }

    /**
     * Returns the delegated role ID, provisioning it if necessary.
     *
     * @return int The delegated role ID.
     */
    public static function get_role_id(): int {
        global $DB;

        $roleid = (int) get_config('local_virtuallab', 'managerroleid');
        if ($roleid && $DB->record_exists('role', ['id' => $roleid])) {
            return $roleid;
        }

        return self::ensure_role();
    }
}
