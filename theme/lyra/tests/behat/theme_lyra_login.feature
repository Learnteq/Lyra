@theme @theme_lyra
Feature: Lyra login designs
  In order to match the institution's brand
  As an administrator
  I can choose one of three login designs

  Background:
    Given the following config values are set as admin:
      | theme | lyra |

  Scenario Outline: The selected login design is applied
    Given the following config values are set as admin:
      | config      | value    | plugin     |
      | logindesign | <design> | theme_lyra |
      | loginheading | Welcome to the academy | theme_lyra |
    When I visit "/login/index.php"
    Then the "class" attribute of "body" "css_element" should contain "lyra-login-<design>"
    And I should see "Log in"
    And "#region-main" "css_element" should exist

    Examples:
      | design   |
      | split    |
      | centered |
      | fullbg   |

  Scenario: Logging in works with the Lyra login layout
    Given the following "users" exist:
      | username | firstname | lastname |
      | learner  | Lea       | Learner  |
    When I log in as "learner"
    Then "#user-menu-toggle" "css_element" should exist
    And I should not see "Log in" in the ".usermenu" "css_element"
