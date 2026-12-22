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
 * Resolves the effective lifecycle settings for a batch.
 *
 * @package    local_virtuallab
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_virtuallab\local;

/**
 * Merges per-batch overrides with the global defaults.
 *
 * A NULL (or empty) override on the batch means "use the global default".
 */
class batch_settings {
    /** @var int Slot holders per lab when the site setting is missing or unusable. */
    public const DEFAULT_MAX_TEACHERS = 3;

    /** @var string Validation for the slot holders settings: a whole number from 1 up. */
    public const POSITIVE_INT_REGEX = '/^[1-9][0-9]*$/';

    /** @var string Validation for the settings where 0 turns a feature off: a whole number from 0 up. */
    public const NON_NEGATIVE_INT_REGEX = '/^(0|[1-9][0-9]*)$/';

    /**
     * Returns the global defaults a batch inherits when it has no override.
     *
     * This is the single place that reads them, shared by effective() and the batch form's
     * "default" hints, so the hint always shows the value a batch actually inherits.
     *
     * @return \stdClass Object with maxteachers, lifecyclemonths, lifecycleaction and warningdays.
     */
    public static function site_defaults(): \stdClass {
        // A value below 1 would mark every lab as full. The setting now refuses it, but one
        // saved before that falls back to the default, like a missing setting.
        $maxteachers = (int) get_config('local_virtuallab', 'max_teachers_per_lab');

        // A negative number would put the lifecycle cutoff in the future and make every lab overdue,
        // so one saved before the settings refused it counts as 0 (off).
        return (object) [
            'maxteachers'     => $maxteachers >= 1 ? $maxteachers : self::DEFAULT_MAX_TEACHERS,
            'lifecyclemonths' => max(0, (int) get_config('local_virtuallab', 'lifecycle_months')),
            'lifecycleaction' => max(0, (int) get_config('local_virtuallab', 'lifecycle_action')),
            // 0 is a valid value here: it turns the warning emails off.
            'warningdays'     => max(0, (int) get_config('local_virtuallab', 'warning_days_before')),
        ];
    }

    /**
     * Returns the effective settings for a batch, falling back to global defaults.
     *
     * @param \stdClass $batch Batch record (may carry override columns).
     * @return \stdClass Object with maxteachers, lifecyclemonths, lifecycleaction and warningdays.
     */
    public static function effective(\stdClass $batch): \stdClass {
        $defaults = self::site_defaults();

        // An override below 1 would mark every lab as full. Versions before 1.0.4 let a batch save
        // one, and code can still write it, so it falls back to the site default as the setting does.
        $maxteachers = self::resolve($batch->maxteachers ?? null, $defaults->maxteachers);

        return (object) [
            'maxteachers'     => $maxteachers >= 1 ? $maxteachers : $defaults->maxteachers,
            'lifecyclemonths' => max(0, self::resolve($batch->lifecyclemonths ?? null, $defaults->lifecyclemonths)),
            'lifecycleaction' => max(0, self::resolve($batch->lifecycleaction ?? null, $defaults->lifecycleaction)),
            'warningdays'     => max(0, self::resolve($batch->warningdays ?? null, $defaults->warningdays)),
        ];
    }

    /**
     * Returns the override when set, otherwise the default.
     *
     * @param int|string|null $override Per-batch value (NULL or empty means inherit).
     * @param int             $default  Global default.
     * @return int
     */
    private static function resolve($override, int $default): int {
        return ($override === null || $override === '') ? $default : (int) $override;
    }
}
