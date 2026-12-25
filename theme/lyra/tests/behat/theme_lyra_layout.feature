@theme @theme_lyra @javascript
Feature: Lyra pages on phones and large screens
  In order to read and navigate comfortably
  As a learner
  I need headings in whole words and nothing hidden behind the drawer buttons

  Background:
    Given the following config values are set as admin:
      | theme | lyra |
    And the following "courses" exist:
      | fullname                                  | shortname |
      | Selbstorganisation und Projektmanagement  | SO1       |
    And the following "users" exist:
      | username | firstname | lastname |
      | learner  | Lea       | Learner  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | learner | SO1    | student |
    And the following "activities" exist:
      | activity | name                                        | course | idnumber |
      | quiz     | Abschlusstest: Selbstorganisation im Alltag | SO1    | quiz1    |

  Scenario: The drawer buttons cover nothing on a phone
    Given the Lyra browser window is 420 by 844 pixels
    When I am on the "SO1" "Course" page logged in as "learner"
    And I wait "2" seconds
    Then the Lyra drawer buttons cover nothing

  Scenario: The quiz heading is not hyphenated on a large screen
    Given the Lyra browser window is 1775 by 900 pixels
    When I am on the "Abschlusstest: Selbstorganisation im Alltag" "quiz activity" page logged in as "learner"
    Then the Lyra page heading is not hyphenated

  Scenario: A square course picture is shown whole in the course list
    Given the course "SO1" has a square picture
    And I log in as "learner"
    When I visit "/course/index.php?categoryid=1"
    Then the Lyra course picture is shown whole

  Scenario: A square course picture is shown whole on My courses
    Given the course "SO1" has a square picture
    And I log in as "learner"
    When I visit "/my/courses.php"
    Then the Lyra course picture is shown whole

  Scenario: A square course picture is shown whole in the course header
    Given the course "SO1" has a square picture
    When I am on the "SO1" "Course" page logged in as "learner"
    Then the Lyra course picture is shown whole

  Scenario: The notification and message toggles in the header are large enough to hit
    When I am on the "SO1" "Course" page logged in as "learner"
    Then the Lyra header toggles are large enough to hit

  Scenario: The availability note of a restricted activity is readable in dark mode
    Given the activity "quiz1" is restricted for Lyra
    When I am on the "SO1" "Course" page logged in as "learner"
    Then the Lyra availability note is readable in dark mode

  Scenario: The progress text on a course card is readable in dark mode
    Given the course "SO1" tracks completion for Lyra
    And I log in as "learner"
    When I visit "/my/courses.php"
    Then the Lyra course progress text is readable in dark mode

  Scenario: The completion condition of an activity is readable in dark mode
    Given the activity "quiz1" is completed by a grade for Lyra
    When I am on the "Abschlusstest: Selbstorganisation im Alltag" "quiz activity" page logged in as "learner"
    Then the Lyra text in ".automatic-completion-conditions .badge, .automatic-completion-conditions li" is readable in dark mode

  Scenario: The question list of a quiz is readable in dark mode
    Given the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | quiz1     | Lyra questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name       | questiontext              |
      | Lyra questions   | truefalse | Frage eins | Ist eine Liste hilfreich? |
    And quiz "Abschlusstest: Selbstorganisation im Alltag" contains the following questions:
      | question   | page |
      | Frage eins | 1    |
    When I am on the "Abschlusstest: Selbstorganisation im Alltag" "mod_quiz > Edit" page logged in as "admin"
    Then the Lyra text in ".slot .questionname" is readable in dark mode
    And the Lyra text in ".slot .instancemaxmarkcontainer" is readable in dark mode

  Scenario: The highlighted words of the quiz report are readable
    Given I am on the "Abschlusstest: Selbstorganisation im Alltag" "quiz activity" page logged in as "learner"
    When the Lyra page shows a quiz report highlight
    Then the Lyra text in "#page-mod-quiz-report .highlight" is readable
    And the Lyra text in "#page-mod-quiz-report .highlight" is readable in dark mode

  Scenario: Boxes with a fixed light background in a text are readable in dark mode
    Given the following "activities" exist:
      | activity | name        | course | idnumber | content |
      | page     | Notfallkarte | SO1    | page1    | <div class="lyrabox" style="background:#fff;padding:8px"><h4 class="lyraboxhead">Einstufen</h4>Kritisch</div><a class="lyracard" href="#" style="color:inherit;background:#fff;box-shadow:0 6px 18px rgba(14,26,43,.06)">Karte</a><div style="background:linear-gradient(135deg,#0e1a2b,#14365e);color:#fff"><span class="lyrachip" style="background:#ffffff1a">Marke</span></div> |
    When I am on the "Notfallkarte" "page activity" page logged in as "learner"
    Then the Lyra text in ".lyrabox" is readable in dark mode
    And the Lyra text in ".lyraboxhead" is readable in dark mode
    And the Lyra text in ".lyracard" is readable in dark mode
    And the Lyra text in ".lyrachip" is readable in dark mode

  Scenario: The show more button of an availability note is readable
    Given the activity "quiz1" has two restrictions for Lyra
    When I am on the "SO1" "Course" page logged in as "admin"
    Then the Lyra text in ".activity-availability .btn-link .collapsed-content" is readable
    And the Lyra text in ".activity-availability .btn-link .collapsed-content" is readable in dark mode

  Scenario: A restricted activity in the course index is readable in dark mode
    Given the activity "quiz1" is restricted for Lyra
    When I am on the "SO1" "Course" page logged in as "learner"
    Then ".courseindex .courseindex-item.dimmed .courseindex-link" "css_element" should exist
    And the Lyra text in ".courseindex .courseindex-item.dimmed .courseindex-link" is readable in dark mode
