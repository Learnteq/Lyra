@local @local_lyra
Feature: Lyra news ticker
  In order to point visitors to news
  As an administrator
  I need a ticker with separate messages for visitors and logged in users

  Background:
    Given the following config values are set as admin:
      | tickerenabled  | 1                         | local_lyra |
      | tickerguests   | Open day on Friday        | local_lyra |
      | tickerinternal | Maintenance on Saturday   | local_lyra |

  Scenario: Visitors and logged in users see their messages
    When I visit "/login/index.php"
    Then I should see "Open day on Friday" in the "[data-region='lyra-ticker']" "css_element"
    And I should not see "Maintenance on Saturday"
    And I log in as "admin"
    And I should see "Maintenance on Saturday" in the "[data-region='lyra-ticker']" "css_element"

  Scenario: The ticker can be switched off
    Given the following config values are set as admin:
      | tickerenabled | 0 | local_lyra |
    When I visit "/login/index.php"
    Then "[data-region='lyra-ticker']" "css_element" should not exist

  @javascript
  Scenario: People can close the ticker until the messages change
    Given I log in as "admin"
    And I am on site homepage
    And I should see "Maintenance on Saturday" in the "[data-region='lyra-ticker']" "css_element"
    When I click on "Close the news ticker" "button"
    Then "[data-region='lyra-ticker']" "css_element" should not exist
    And I reload the page
    And "[data-region='lyra-ticker']" "css_element" should not exist
    And the following config values are set as admin:
      | tickerinternal | Maintenance on Sunday | local_lyra |
    And I reload the page
    And I should see "Maintenance on Sunday" in the "[data-region='lyra-ticker']" "css_element"

  Scenario: Closing can be switched off
    Given the following config values are set as admin:
      | tickerclose | 0 | local_lyra |
    When I log in as "admin"
    Then "Close the news ticker" "button" should not exist

  @javascript
  Scenario: Linked and plain messages share one line
    Given the Lyra ticker has a linked and a plain message
    And I log in as "admin"
    And I am on site homepage
    Then the Lyra ticker messages share one line
