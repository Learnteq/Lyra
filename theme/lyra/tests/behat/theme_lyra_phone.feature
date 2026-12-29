@theme @theme_lyra @javascript
Feature: Lyra pages fit on a phone and hits stay readable
  In order to use the site on a phone and in dark mode
  As a visitor
  I need pages that are not wider than the screen, whole breadcrumbs and readable search hits

  Background:
    Given the following config values are set as admin:
      | theme      | lyra |
      | forcelogin | 0    |
    And the following "categories" exist:
      | name                                                               | category | idnumber |
      | Learnteq Akademie                                                  | 0        | AKA      |
      | Onboarding, Lernpfade und Einarbeitung neuer Kolleginnen           | AKA      | ONB      |
      | Technik, Betrieb, Sicherheit und Informationsschutz im Unternehmen | AKA      | TEC      |
    And the following "courses" exist:
      | fullname                 | shortname | category |
      | Selbstorganisation lernen | SO1      | ONB      |

  Scenario: The course catalogue is not wider than a phone
    Given I am on site homepage
    When I open "/local/lyra/catalogue.php" as a Lyra phone page
    Then the Lyra phone page does not scroll sideways

  Scenario: The lost password page is not wider than a phone
    Given I am on site homepage
    When I open "/login/forgot_password.php" as a Lyra phone page
    Then the Lyra phone page does not scroll sideways

  Scenario: My courses is not wider than a phone
    Given the following "course enrolments" exist:
      | user  | course | role    |
      | admin | SO1    | student |
    And I log in as "admin"
    When I open "/my/courses.php" as a Lyra phone page
    And the Lyra phone page has the course filter row of Moodle 5.0.0
    Then the Lyra phone page does not scroll sideways
    And the Lyra phone page heading has room for a word

  Scenario: Breadcrumbs are whole on a phone
    Given I am on site homepage
    When I open the category "ONB" as a Lyra phone page
    Then the Lyra phone breadcrumbs are not cut off

  Scenario: Search hits are readable in dark mode
    When I visit "/course/search.php?search=Selbstorganisation"
    Then the Lyra search hits are readable in dark mode
