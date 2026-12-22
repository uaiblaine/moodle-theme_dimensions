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
 * Theme Dimensions - Tests for the theme's preferences written through core's REST preference route
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\route;

use core\tests\router\route_testcase;
use core_user\route\api\preferences;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use theme_dimensions\output\course_notice;

/**
 * The write core_user/repository's setUserPreference() makes, end to end through core's router.
 *
 * The AMD modules send the JSON boolean the fold reads, with the session key header core/fetch adds and core's
 * router asks of every write from a cookie session; core casts it to an integer before it cleans
 * it against the theme's declaration, so the declaration's type is what decides the status here.
 *
 * @package    theme_dimensions
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversFunction('theme_dimensions_user_preferences')]
final class user_preferences_test extends route_testcase {
    /**
     * The values the course notice's module sends.
     *
     * @return array
     */
    public static function fold_provider(): array {
        return [
            'folded' => [true, 1],
            'unfolded' => [false, 0],
        ];
    }

    /**
     * The course notice's fold is accepted and stored for the person themselves.
     *
     * @param bool $sent The JSON value the module posts.
     * @param int $stored The value the preference holds afterwards.
     */
    #[DataProvider('fold_provider')]
    public function test_course_notice_fold_is_stored(bool $sent, int $stored): void {
        $this->resetAfterTest();
        $this->add_class_routes_to_route_loader(preferences::class);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_user_preference(course_notice::PREFERENCE_COLLAPSED, 1 - $stored);

        $response = $this->process_api_request(
            'POST',
            '/current/preferences/' . course_notice::PREFERENCE_COLLAPSED,
            headers: ['X-Moodle-Sesskey' => sesskey()],
            body: Utils::streamFor(json_encode(['value' => $sent])),
        );

        $this->assert_valid_response($response);
        $this->assertEquals($stored, get_user_preferences(course_notice::PREFERENCE_COLLAPSED, null, $user));
    }
}
