@theme @theme_lyra @javascript @mod_scorm
Feature: Lyra uses the width of the window
  In order to work comfortably on a large screen
  As a learner
  I need course pages and learning modules to use the available width

  Background:
    Given the following config values are set as admin:
      | theme | lyra |
    And the following "courses" exist:
      | fullname | shortname |
      | Customer Success Management bei Learnteq: Qualifizierung Kernteam | C1 |
    And the following "activities" exist:
      | activity | name      | course | idnumber |
      | scorm    | Package 1 | C1     | scorm1   |

  Scenario: The course page is as wide as the header
    Given the Lyra browser window is 1775 by 900 pixels
    When I am on the "C1" "Course" page logged in as "admin"
    Then the Lyra page content is as wide as the header

  Scenario: An administration page is as wide as the header
    Given the Lyra browser window is 1775 by 900 pixels
    When I log in as "admin"
    And I visit "/admin/search.php"
    Then the Lyra page content is as wide as the header

  Scenario: The SCORM player fills its space
    Given the Lyra browser window is 1775 by 900 pixels
    And I am on the "Package 1" "scorm activity" page logged in as "admin"
    When I press "Enter"
    And I wait "3" seconds
    Then the Lyra SCORM player fills its space

  Scenario: The SCORM player fills its space on a phone
    Given the Lyra browser window is 420 by 844 pixels
    And I am on the "Package 1" "scorm activity" page logged in as "admin"
    When I press "Enter"
    And I wait "3" seconds
    Then the Lyra SCORM player fills its space
