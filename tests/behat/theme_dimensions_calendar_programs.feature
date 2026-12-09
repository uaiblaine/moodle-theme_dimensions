@theme @theme_dimensions @theme_dimensions_calendar_programs @mod_subcourse @tool_muprog
Feature: A learner's programs share the calendar's Trilhas view with their trails
  In order to follow a program beside the trails I take
  As a learner allocated to a program and enrolled in a trail
  I need the Trilhas view to draw both, each named by its kind, and a program's step to lead to the program's page

  # A thin smoke test of the program rows (stage P3). What a row draws and why (sets, connectors, states, the popover's
  # lines) is Jest's (js/esm/tests/calendar/TrailView.test.tsx), the reader is PHPUnit's (tests/local/programs). The
  # scenario skips on a site without tool_muprog, as GitHub's CI is: the theme asks for it at run time.

  Background:
    Given the "tool_muprog" plugin is installed
    And the following config values are set as admin:
      | theme  | dimensions |             |
      | active | 1          | tool_muprog |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "courses" exist:
      | fullname            | shortname | customfield_dimensions_model | startdate     | enddate        |
      | Trail of Management | TRAIL     | 3                            | ##yesterday## | ##+1 month##   |
    And the following "courses" exist:
      | fullname          | shortname | startdate     | enddate      |
      | Open Fundamentals | OPEN      | ##yesterday## | ##+1 month## |
      | Program course    | PCOURSE   | ##yesterday## | ##+1 month## |
    And the course "OPEN" is a step of the trail "TRAIL"
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | TRAIL  | student |
    And the following "tool_muprog > programs" exist:
      | fullname      | idnumber | sources |
      | Program Alpha | PALPHA   | manual  |
    # muprog's generator names a course by its full name.
    And the following "tool_muprog > program_items" exist:
      | program       | course         |
      | Program Alpha | Program course |
    And the following "tool_muprog > program_allocations" exist:
      | program       | user     |
      | Program Alpha | student1 |

  @javascript
  Scenario: A learner opens a program's step and follows it to the program's page
    Given I log in as "student1"
    When I visit "/theme/dimensions/calendar.php?view=trail"
    Then I should see "Trail of Management" in the "[data-region='dim-cal-trails']" "css_element"
    And I should see "Program Alpha" in the "[data-region='dim-cal-trails']" "css_element"
    And I should see "Program" in the "[role='group'][aria-label='Program Alpha'] [data-region='dim-cal-trailkind']" "css_element"
    And I should see "Trail" in the "[role='group'][aria-label='Trail of Management'] [data-region='dim-cal-trailkind']" "css_element"
    And I click on "Steps of Program Alpha" "button"
    And I click on "[role='group'][aria-label='Program Alpha'] [data-region='dim-cal-trailrow']" "css_element"
    And I should see "Step 1 of 1 · Program Alpha" in the "[data-region='dim-cal-trailpopover']" "css_element"
    And I click on "View program" "link" in the "[data-region='dim-cal-trailpopover']" "css_element"
    And I should see "Program Alpha"
    And I should not see "Trail of Management"
