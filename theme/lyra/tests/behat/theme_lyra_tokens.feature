@theme @theme_lyra
Feature: Lyra design tokens and dark mode
  In order to brand the site without recompiling the theme
  As an administrator
  I can change token settings and they apply immediately, in light and dark mode

  Background:
    Given the following config values are set as admin:
      | theme | lyra |

  Scenario: A changed brand colour is printed as a runtime token
    Given the following config values are set as admin:
      | config  | value   | plugin     |
      | primary | #7a1f5c | theme_lyra |
    When I log in as "admin"
    Then "style#lyra-tokens" "css_element" should exist
    And the "data-lyra-header" attribute of "html" "css_element" should contain "classic"

  Scenario: Lyra follows the core dark colour mode
    Given the Moodle branch is at least "503" for Lyra
    And the following config values are set as admin:
      | config            | value | plugin      |
      | enablecolourmodes | 1     | theme_boost |
      | defaultcolourmode | dark  | theme_boost |
    When I log in as "admin"
    Then the "data-bs-theme" attribute of "html" "css_element" should contain "dark"
    And "style#lyra-tokens" "css_element" should exist

  Scenario: The setup wizard applies a preset
    Given I log in as "admin"
    When I visit "/theme/lyra/setup.php"
    And I set the field with xpath "//input[@name='preset'][@value='university']" to "1"
    And I press "Apply and finish"
    Then I should see "Lyra is set up."
    And the "class" attribute of "body" "css_element" should contain "lyra-preset-university"
