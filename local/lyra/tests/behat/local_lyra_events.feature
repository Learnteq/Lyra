@local @local_lyra
Feature: Lyra events with responses
  In order to plan live sessions
  As a manager and as a learner
  I need to create events and respond to them

  Background:
    Given the following config values are set as admin:
      | eventsenabled | 1 | local_lyra |
    And the following "users" exist:
      | username | firstname | lastname |
      | learner  | Lea       | Learner  |

  Scenario: A manager creates a site event and a learner accepts it
    Given I log in as "admin"
    And I visit "/local/lyra/events.php"
    And I press "New event"
    And I set the following fields to these values:
      | Title    | Information evening |
      | Place    | Room 2              |
      | Places   | 10                  |
    And I press "Save changes"
    Then I should see "Event saved."
    And I should see "Information evening"
    And I should see "10 of 10 places left"
    And I log out
    And I log in as "learner"
    And I visit "/local/lyra/events.php"
    And I click on "Information evening" "link"
    And I press "Yes"
    And I should see "Your response was saved."
    And I should see "9 of 10 places left"
    And "Add to my calendar (.ics)" "link" should exist
