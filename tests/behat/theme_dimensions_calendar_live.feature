@theme @theme_dimensions @theme_dimensions_calendar @mod_jitsi
Feature: The calendar's Live view shows which rooms are on air today
  In order to join a session that has really started
  As somebody studying on a Dimensions site
  I need the Live view to mark a room on air by who is in it, and to list an occupied room that has no schedule

  # A thin smoke test of the live status (stage G3): that the page's client asks the service, and paints its answer on
  # a scheduled room's mark and in the "On air without a schedule" lane. Who is told what, the counts, the alerts and the cache are
  # PHPUnit's (tests/external/get_guide_live_test.php, tests/local/calendar/live_test.php); the poller and the merge of
  # a fact with the clock are Jest's (js/esm/tests/calendar/live.test.ts). The scheduled room opens around the moment
  # the scenario runs, because the Guide asks only about today; run in the first minutes of a day it opened yesterday, and
  # is on air today all the same (tests/local/calendar/rooms_test.php). Presence rows are written by a step: mod_jitsi writes them
  # from the browser that joined the meeting. Skipped where mod_jitsi keeps no presence.

  Background:
    Given the following "courses" exist:
      | fullname     | shortname | category |
      | Live course  | LIVE1     | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | LIVE1  | student |
    And the following "activities" exist:
      | activity | name           | course | timeopen          | timeclose         |
      | jitsi    | Morning studio | LIVE1  | ##-10 minutes##   | ##+50 minutes##   |
      | jitsi    | Open lounge    | LIVE1  | 0                 | 0                 |

  @javascript
  Scenario: A scheduled room with somebody in it is on air, and an occupied room with no schedule is on air without a schedule
    Given somebody is present in the Jitsi room "Morning studio"
    And somebody is present in the Jitsi room "Open lounge"
    And I log in as "student1"
    When I visit "/theme/dimensions/calendar.php?view=guide"
    Then "//a[@data-cal-item][@data-live='live'][contains(@aria-label, 'Morning studio')]" "xpath_element" should exist
    And I should see "Open lounge" in the "[data-region='dim-cal-guideoff']" "css_element"
    And "//a[contains(@class, 'dim-cal__guideoffroom')][contains(@href, '/mod/jitsi/view.php')]" "xpath_element" should exist
