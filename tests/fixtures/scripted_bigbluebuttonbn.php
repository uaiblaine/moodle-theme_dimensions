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
 * Theme Dimensions - A BigBlueButton live adapter whose server and clock a test scripts
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\tests;

use mod_bigbluebuttonbn\instance;
use theme_dimensions\local\calendar\live\bigbluebuttonbn;

/**
 * The BigBlueButton adapter with its two seams scripted: each meeting asked answers "not running" or throws what the
 * test set for that call, and the clock moves by a set amount per call, so a read's stops are shown without a server.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scripted_bigbluebuttonbn extends bigbluebuttonbn {
    /** @var string[] The meetings asked, in order. */
    public array $asked = [];

    /** @var \Exception[] Call number (from 1) => what that call throws. */
    public array $throws = [];

    /** @var float The clock, in seconds. */
    public float $time = 1000.0;

    /** @var float Seconds of the clock each call takes. */
    public float $takes = 0.0;

    /** @var int Real seconds each call sleeps. */
    public int $sleeps = 0;

    /**
     * The scripted answer of one meeting.
     *
     * @param instance $instance The instance, its group set.
     * @return array The answer.
     * @throws \Exception What the test set for this call.
     */
    protected function meeting_info(instance $instance): array {
        $this->asked[] = $instance->get_meeting_id();
        $this->time += $this->takes;
        if ($this->sleeps > 0) {
            sleep($this->sleeps);
        }
        $call = count($this->asked);
        if (isset($this->throws[$call])) {
            throw $this->throws[$call];
        }
        return ['running' => 'false'];
    }

    /**
     * The scripted clock.
     *
     * @return float
     */
    protected function clock(): float {
        return $this->time;
    }
}
