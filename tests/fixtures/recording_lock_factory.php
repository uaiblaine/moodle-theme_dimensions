<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Theme Dimensions - A file lock factory that writes down the locks it grants and releases, for the live status tests
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\tests;

/**
 * Core's file lock factory, which also writes down, in order, each lock it grants and each it releases, and can run a
 * callback once a lock is granted (standing for another process that finished its work while this one waited).
 *
 * Set as $CFG->lock_factory. File locks conflict inside one process, as two processes would on a shared store, which
 * PostgreSQL's re-entrant advisory locks do not.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class recording_lock_factory extends \core\lock\file_lock_factory {
    /** @var string[] What happened, in order: 'get:<resource>' and 'release:<resource>'. */
    public static array $log = [];

    /** @var callable|null Called with the resource once its lock is granted, before the lock is returned. */
    public static $ongranted = null;

    /** @var string[] Lock file handle id => the resource it locks. */
    private static array $resources = [];

    /**
     * Forget what was written down and the callback.
     *
     * @return void
     */
    public static function reset(): void {
        self::$log = [];
        self::$ongranted = null;
        self::$resources = [];
    }

    /**
     * Get a lock as core's file factory does, and write it down when granted.
     *
     * @param string $resource The resource.
     * @param int $timeout The timeout.
     * @param int $maxlifetime The longest a lock may be held.
     * @return \core\lock\lock|false
     */
    public function get_lock($resource, $timeout, $maxlifetime = 86400) {
        $lock = parent::get_lock($resource, $timeout, $maxlifetime);
        if ($lock) {
            self::$resources[get_resource_id($lock->get_key())] = (string) $resource;
            self::$log[] = 'get:' . $resource;
            if (self::$ongranted) {
                (self::$ongranted)((string) $resource);
            }
        }
        return $lock;
    }

    /**
     * Release a lock as core's file factory does, and write it down.
     *
     * @param \core\lock\lock $lock The lock.
     * @return bool
     */
    public function release_lock(\core\lock\lock $lock) {
        $handle = $lock->get_key();
        if (is_resource($handle)) {
            self::$log[] = 'release:' . (self::$resources[get_resource_id($handle)] ?? '?');
        }
        return parent::release_lock($lock);
    }
}
