/**
 * The logged-in calendar's services, kept out of the modules the visitor's calendar shares.
 *
 * The page's shell and the blocks' client import them; nothing a visitor's page loads may (the visitor's import walk,
 * tests/local/category/categorypublic_source_test.php, holds that).
 *
 * @module     theme_dimensions/calendar/account
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const RANGE_METHOD = "theme_dimensions_get_calendar_range";
const REMEMBER_METHOD = "theme_dimensions_remember_calendar_state";
const TRAILS_METHOD = "theme_dimensions_get_calendar_trails";
const ROOM_METHOD = "theme_dimensions_get_guide_room";
const LIVE_METHOD = "theme_dimensions_get_guide_live";
export {
  LIVE_METHOD,
  RANGE_METHOD,
  REMEMBER_METHOD,
  ROOM_METHOD,
  TRAILS_METHOD
};
//# sourceMappingURL=account.dev.js.map
