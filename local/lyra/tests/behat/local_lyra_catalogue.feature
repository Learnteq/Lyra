@local @local_lyra
Feature: Lyra course catalogue and course information page
  In order to find courses
  As a visitor or learner
  I need a catalogue with search and a course information page

  Background:
    Given the following config values are set as admin:
      | forcelogin | 0 |
    And the following "categories" exist:
      | name        | category | idnumber |
      | Data and AI | 0        | DATA     |
    And the following "courses" exist:
      | fullname              | shortname | category | summary                       |
      | Data literacy basics  | DL1       | DATA     | Learn to read charts.         |
      | Leading hybrid teams  | LHT       | 0        | Practical leadership.         |
    And the following "users" exist:
      | username | firstname | lastname |
      | learner  | Lea       | Learner  |
      | mira     | Mira      | Albers   |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | learner | DL1    | student        |
      | mira    | DL1    | editingteacher |

  Scenario: Search and filter the catalogue
    When I visit "/local/lyra/catalogue.php"
    Then I should see "Course catalogue"
    And I should see "Data literacy basics"
    And I should see "Leading hybrid teams"
    And I set the field "Search courses" to "hybrid"
    And I press "Search"
    And I should see "Leading hybrid teams"
    And I should not see "Data literacy basics"
    And I should see "1 courses"

  Scenario: The course information page offers the fitting action
    When I visit the course info page of "Leading hybrid teams" for Lyra
    Then I should see "Practical leadership."
    And I should see "Log in" in the ".lyra-coursepage__box" "css_element"
    And I log in as "learner"
    And I visit the course info page of "Data literacy basics" for Lyra
    And I should see "Open the course" in the ".lyra-coursepage__box" "css_element"

  Scenario: The course information page lists the teachers
    When I visit the course info page of "Data literacy basics" for Lyra
    Then I should see "Mira Albers" in the ".lyra-coursepage__teachers" "css_element"
    And I should not see "Data literacy basics" in the ".lyra-coursepage__teachers" "css_element"

  @javascript
  Scenario: A square course picture is shown whole in the catalogue
    Given the course "DL1" has a square image for Lyra
    When I visit "/local/lyra/catalogue.php"
    Then the Lyra card image is shown whole

  @javascript
  Scenario: A square course picture is shown whole in the course grid
    Given the course "DL1" has a square image for Lyra
    And the following "local_lyra > pages" exist:
      | title   | slug    | patterns       | published |
      | Courses | courses | courses-newest | 1         |
    When I visit "/local/lyra/page.php?slug=courses"
    Then the Lyra card image is shown whole
