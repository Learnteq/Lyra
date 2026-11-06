@local @local_lyra
Feature: Lyra form sections
  In order to collect requests
  As a visitor
  I need to send a form and the site manager needs to see the submission

  Background:
    Given the following config values are set as admin:
      | forcelogin | 0 |
    And the following "local_lyra > pages" exist:
      | title   | slug    | patterns     | published |
      | Contact | contact | form-contact | 1         |

  Scenario: Required fields and consent are checked
    When I visit "/local/lyra/page.php?slug=contact"
    And I wait "4" seconds
    And I set the field "Name" to "Ada Lovelace"
    And I press "Send message"
    Then I should see "Please check the marked fields."
    And I should see "Please confirm the consent to send the form."
    And the field "Name" matches value "Ada Lovelace"

  Scenario: A visitor sends the form and the manager sees the submission
    When I visit "/local/lyra/page.php?slug=contact"
    And I wait "4" seconds
    And I set the following fields to these values:
      | Name    | Ada Lovelace                    |
      | Email   | ada@example.org                 |
      | Message | I would like to know more.      |
    And I set the field "I agree that my details are used to answer my request. They are deleted after 180 days." to "1"
    And I press "Send message"
    Then I should see "Thank you, we will get back to you soon."
    And I log in as "admin"
    And I visit "/local/lyra/manage.php"
    And I click on "Submissions" "link" in the "Contact" "table_row"
    And I should see "Ada Lovelace"
    And I should see "ada@example.org"
    And I should see "1 submissions"
