@theme @theme_dimensions @theme_dimensions_muprog_pages @tool_muprog
Feature: tool_muprog's learner pages are drawn by the theme in a real request
  In order to follow my programs in the theme's own pages
  As a learner allocated to a program
  I need "My programs" to show the theme's cards and its card to lead to the theme's program page

  # The real-request proof of what the PHPUnit tests can only rebuild: muprog's my/index.php and my/program.php set the
  # page type, the user context and the level-2 heading the theme keys on (tests/local/programs/learnerlist_test.php,
  # learnerpage_test.php, muprog_contract_test.php). Every string asserted here is the theme's alone. Skips on a site
  # without tool_muprog, as GitHub's CI is: the theme asks for it at run time.

  Background:
    Given the "tool_muprog" plugin is installed
    And the following config values are set as admin:
      | theme  | dimensions |             |
      | active | 1          | tool_muprog |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "courses" exist:
      | fullname       | shortname | startdate     | enddate      |
      | Program course | PCOURSE   | ##yesterday## | ##+1 month## |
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

  Scenario: A learner's "My programs" shows the theme's card, whose action opens the theme's program page
    Given I log in as "student1"
    When I visit "/admin/tool/muprog/my/index.php"
    Then I should see "All my programs" in the "h2.dim-myprograms__all" "css_element"
    And I should see "Program Alpha" in the "[data-region='dim-myprograms']" "css_element"
    And I should see "0 of 1 items complete" in the "[data-region='dim-myprograms']" "css_element"
    And I click on "Continue" "link" in the "[data-region='dim-myprograms']" "css_element"
    And I should see "Program Alpha" in the ".dimensions-landing__title" "css_element"
    And I should see "0 of 1 items complete" in the "#page-header" "css_element"
    And I should see "Your participation" in the "[data-region='dim-program']" "css_element"
