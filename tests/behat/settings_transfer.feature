@theme @theme_dimensions @theme_dimensions_settingstransfer
Feature: An administrator exports the theme's configuration, imports it after a preview and undoes the import
  In order to move the look of a site to another one, or keep a copy of it
  As an administrator
  I need to download the configuration, see what an import would change before it writes, and put it back

  Background:
    Given the following config values are set as admin:
      | theme | dimensions |

  # Without JavaScript the export's answer is the download itself, so the page the browser holds is the file.
  Scenario: The export downloads a transfer file of the settings
    Given I log in as "admin"
    And I visit "/theme/dimensions/settingstransfer.php"
    When I press "Export settings"
    Then the export of the theme settings should contain "theme_dimensions_settingstransfer"
    And the export of the theme settings should contain "theme_boost_union_snippets"

  @javascript @_file_upload
  Scenario: A smart menu of a file is previewed, created, and removed again by restoring the earlier state
    Given I log in as "admin"
    And I visit "/theme/dimensions/settingstransfer.php"
    And I should see "No import has been applied yet."
    When I upload "theme/dimensions/tests/fixtures/settingstransfer_menu.json" file to "Settings file" filemanager
    And I press "Preview the import"
    Then I should see "Preview of the import"
    And I should see "Transfer menu" in the "[data-key='records/theme_boost_union_menus/0']" "css_element"
    And I should see "New" in the "[data-key='records/theme_boost_union_menus/0']" "css_element"
    And I should not see "Transfer menu" in the ".primary-navigation" "css_element"
    And I press "Apply the ticked rows"
    And I should see "1 applied, 0 not applied."
    And I visit "/theme/dimensions/settingstransfer.php"
    And I should see "Transfer menu" in the ".primary-navigation" "css_element"
    When I click on "Restore" "link" in the "section[aria-labelledby='dim-transfer-snapshots-title']" "css_element"
    Then I should see "Preview of the restore"
    And I should see "Removed by the restore" in the "[data-key^='records/theme_boost_union_menus/remove/']" "css_element"
    And I press "Apply the ticked rows"
    And I should see "1 applied, 0 not applied."
    And I visit "/theme/dimensions/settingstransfer.php"
    And I should not see "Transfer menu" in the ".primary-navigation" "css_element"
