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
 * Pre-uninstallation hook of Virtual Lab.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Removes what the plugin created in tables of the core.
 *
 * The core drops the plugin tables and settings, but not the delegated role nor its assignments,
 * which stay locked to this component in the role screens once the plugin is gone. The categories
 * and courses of the batches are content of the site and are kept.
 *
 * @return bool
 */
function xmldb_local_virtuallab_uninstall(): bool {
    global $CFG, $DB;

    require_once($CFG->libdir . '/accesslib.php');

    role_unassign_all(['component' => 'local_virtuallab']);

    $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'virtuallabmanager']);
    if ($roleid) {
        delete_role($roleid);
        // The core leaves the switch and view rules of a deleted role behind.
        $rules = ['role_allow_switch' => ['roleid', 'allowswitch'], 'role_allow_view' => ['roleid', 'allowview']];
        foreach ($rules as $table => $columns) {
            foreach ($columns as $column) {
                $DB->delete_records($table, [$column => $roleid]);
            }
        }
    }

    return true;
}
