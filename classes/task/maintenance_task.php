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
 * Scheduled task: automatic lifecycle management of lab courses.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab\task;

use local_virtuallab\local\batch_settings;
use local_virtuallab\local\lifecycle;
use local_virtuallab\local\maintenance_service;
use local_virtuallab\local\notification_service;

/**
 * Resets or deletes labs whose last-reset (or creation) date exceeds
 * the configured lifecycle_months threshold.
 *
 * With warning emails on, a lab is only processed once that many days have passed since its
 * warning, so an overdue lab that was never warned is warned first.
 *
 * Runs nightly at 02:00 by default. Does nothing when lifecycle_months = 0
 * or lifecycle_action = 0 (both disable the task without unregistering it).
 */
class maintenance_task extends \core\task\scheduled_task {
    /** @var int Config value for the reset action. */
    const ACTION_RESET = 1;

    /** @var int Config value for the delete action. */
    const ACTION_DELETE = 2;

    /**
     * Returns the task display name shown in the admin scheduled-tasks UI.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_maintenance', 'local_virtuallab');
    }

    /**
     * Executes the lifecycle maintenance task.
     *
     * Each batch is processed with its own effective settings (per-batch override or
     * global default). Labs are processed individually so a single failure does not
     * block the rest.
     *
     * @return void
     */
    public function execute(): void {
        global $DB;

        $batches = array_filter(
            $DB->get_records('local_virtuallab_batches'),
            static function (\stdClass $batch): bool {
                $settings = batch_settings::effective($batch);

                return $settings->lifecyclemonths > 0 && $settings->lifecycleaction > 0;
            }
        );
        $alllabs = [];
        if ($batches) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($batches), SQL_PARAMS_NAMED);
            $alllabs = $DB->get_records_select('local_virtuallab_courses', "batchid $insql", $params);
        }

        if (empty($alllabs)) {
            mtrace('Virtual Lab maintenance: no labs to process.');
            return;
        }

        $labsbybatch = [];
        foreach ($alllabs as $lab) {
            $labsbybatch[$lab->batchid][] = $lab;
        }

        // Capture names and editors for every lab up front, before any deletion removes them.
        $notification    = new notification_service();
        $courseids       = array_map(fn($lab) => $lab->courseid, $alllabs);
        $coursenames     = $notification->get_course_names($courseids);
        $editorsbycourse = $notification->get_course_editors($courseids);

        $service   = new maintenance_service();
        $results   = [];
        $warnedids = [];
        $success   = 0;
        $errors    = 0;

        foreach ($batches as $batch) {
            $settings    = batch_settings::effective($batch);
            $months      = $settings->lifecyclemonths;
            $action      = $settings->lifecycleaction;
            $warningdays = $settings->warningdays;

            $cutoff  = mktime(0, 0, 0, (int)date('n') - $months, (int)date('j'), (int)date('Y'));
            $warnend = mktime(0, 0, 0, (int)date('n') - $months, (int)date('j') + $warningdays, (int)date('Y'));
            $label   = $action === self::ACTION_RESET ? 'reset' : 'delete';

            $warnlabs = [];

            foreach ($labsbybatch[$batch->id] ?? [] as $lab) {
                $ref      = lifecycle::reference($batch, $lab);
                $lastwarn = (int) $lab->lastwarn;
                $noticed  = $warningdays <= 0
                    || ($lastwarn > 0 && lifecycle::notice_end($lastwarn, $warningdays) <= time());

                if ($ref < $cutoff && $noticed) {
                    $name = $coursenames[$lab->courseid] ?? ('#' . $lab->courseid);
                    $ok   = true;
                    try {
                        if ($action === self::ACTION_RESET) {
                            $service->reset_lab($lab->id, $lab->batchid);
                        } else {
                            $service->delete_lab($lab->id, $lab->batchid);
                        }
                        $success++;
                    } catch (\Throwable $e) {
                        mtrace("  Error on lab {$lab->id}: " . $e->getMessage());
                        $errors++;
                        $ok = false;
                    }
                    $results[] = [
                        'lab'     => $lab,
                        'name'    => $name,
                        'action'  => $label,
                        'ok'      => $ok,
                        'editors' => $editorsbycourse[$lab->courseid] ?? [],
                    ];
                } else if ($warningdays > 0 && $lastwarn === 0 && $ref < $warnend) {
                    $warnlabs[] = $lab;
                }
            }

            if ($warnlabs) {
                // Attach each lab's real deadline so the email can show it per lab, and warn
                // with the soonest of them rather than a fixed now + warningdays.
                foreach ($warnlabs as $warnlab) {
                    $warnlab->lifecycledeadline = lifecycle::deadline($batch, $warnlab);
                }
                $deadline = min(array_map(static fn($warnlab) => $warnlab->lifecycledeadline, $warnlabs));
                $notification->send_warnings($warnlabs, $action, new \DateTime("@{$deadline}"));
                foreach ($warnlabs as $warnlab) {
                    $warnedids[] = $warnlab->id;
                }
            }
        }

        if ($warnedids) {
            [$insql, $params] = $DB->get_in_or_equal($warnedids, SQL_PARAMS_NAMED);
            $DB->set_field_select('local_virtuallab_courses', 'lastwarn', time(), "id $insql", $params);
        }

        if ($results) {
            $notification->send_summary($results);
        }

        mtrace("Virtual Lab maintenance: done. {$success} succeeded, {$errors} failed.");
    }
}
