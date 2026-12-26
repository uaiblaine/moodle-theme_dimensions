@theme @theme_dimensions
Feature: Extending Boost Union with the Dimensions grandchild theme
  In order to run the Dimensions customisations
  As an admin
  I need the theme to install itself into the Boost Union settings category

  @javascript
  Scenario: The theme settings page is reachable from the Boost Union tertiary navigation
    When I log in as "admin"
    And I navigate to "Appearance > Boost Union > Accessibility" in site administration
    And I should see "Accessibility" in the ".admin_settingspage_tabs_with_tertiary .dropdown-toggle" "css_element"
    And I set the field "List of Boost Union settings pages" to "Dimensions"
    Then "body#page-admin-setting-theme_dimensions" "css_element" should exist
    And ".admin_settingspage_tabs_with_tertiary" "css_element" should exist
    And ".admin_settingspage_tabs_with_tertiary" "css_element" should be visible
    And I should see "Dimensions" in the ".admin_settingspage_tabs_with_tertiary .dropdown-toggle" "css_element"

  Scenario: The guest account settings are in the general tab, and the theme draws no login page of its own
    Given I log in as "admin"
    When I navigate to "Appearance > Boost Union > Dimensions" in site administration
    Then I should see "Guest account"
    And I should see "Guest home page"
    And I should not see "Login page to show"

  # The tabs are Boost Union's (theme_boost_union/darkmodetabs), which finds the pair by the two settings' names.
  @javascript
  Scenario: The navbar edge colour takes a colour for the dark mode on the tabs of its row
    Given I log in as "admin"
    When I navigate to "Appearance > Boost Union > Dimensions" in site administration
    And I click on "Identity" "link" in the "#adminsettings .nav-tabs" "css_element"
    Then "#admin-navbaredgecolor-darkmodetabs-dark-tab" "css_element" should exist
    And "#id_s_theme_dimensions_navbaredgecolordarkmode" "css_element" should not be visible
    When I click on "#admin-navbaredgecolor-darkmodetabs-dark-tab" "css_element"
    And I set the field "s_theme_dimensions_navbaredgecolordarkmode" to "#ffb000"
    And I press "Save changes"
    Then I should see "Changes saved"
    When I click on "Identity" "link" in the "#adminsettings .nav-tabs" "css_element"
    And I click on "#admin-navbaredgecolor-darkmodetabs-dark-tab" "css_element"
    Then the field "s_theme_dimensions_navbaredgecolordarkmode" matches value "#ffb000"
    And the field "s_theme_dimensions_navbaredgecolor" matches value ""
