@theme @theme_lyra @javascript
Feature: Lyra focus mode
  In order to learn without distraction
  As a learner
  I can switch focus mode on and off on course pages

  Background:
    Given the following config values are set as admin:
      | theme | lyra |
    And the following "courses" exist:
      | fullname        | shortname | enablecompletion |
      | Data literacy   | DL1       | 1                |
    And the following "users" exist:
      | username | firstname | lastname |
      | learner  | Lea       | Learner  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | learner | DL1    | student |

  Scenario: Focus mode is remembered across page loads
    Given I am on the "DL1" "Course" page logged in as "learner"
    And "Focus mode" "button" should exist
    When I click on "Focus mode" "button"
    Then the "aria-pressed" attribute of "Focus mode" "button" should contain "true"
    And I reload the page
    And the "data-lyra-focus" attribute of "html" "css_element" should contain "1"
    And I click on "Focus mode" "button"
    And I reload the page
    And "html[data-lyra-focus]" "css_element" should not exist

  Scenario: Focus mode can be disabled by the administrator
    Given the following config values are set as admin:
      | config    | value | plugin     |
      | focusmode | 0     | theme_lyra |
    When I am on the "DL1" "Course" page logged in as "learner"
    Then "Focus mode" "button" should not exist
