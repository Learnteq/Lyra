@theme @theme_lyra @mod_scorm
Feature: SCORM activities with Lyra
  In order to take a learning module
  As a learner
  I need the start page of a SCORM activity to open

  Background:
    Given the following config values are set as admin:
      | theme | lyra |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "activities" exist:
      | activity | name      | course | idnumber |
      | scorm    | Package 1 | C1     | scorm1   |

  Scenario: The start page of a SCORM activity opens at the content width
    When I am on the "Package 1" "scorm activity" page logged in as "admin"
    Then "body#page-mod-scorm-view.limitedwidth" "css_element" should exist
