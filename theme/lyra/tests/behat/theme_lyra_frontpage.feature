@theme @theme_lyra @javascript
Feature: Lyra front page with Builder sections
  In order to reach the front page content with any device or screen reader
  As a visitor
  I need the Builder sections to be visible and inside the main landmark

  Background:
    Given the following config values are set as admin:
      | theme        | lyra |
      | forcelogin   | 0    |
      | enablemyhome | 1    |
    And the following "local_lyra > pages" exist:
      | title | slug  | pagetype  | sections                                                                                  | published |
      | Home  | home  | frontpage | [{"type":"richtext","settings":{"content":"<h2>Welcome to the academy</h2>"}}]            | 1         |
    And the following "users" exist:
      | username | firstname | lastname |
      | learner  | Lea       | Learner  |

  Scenario Outline: Builder sections are visible and inside the main landmark
    Given the Lyra page "home" is the front page in "<mode>" mode
    And I log in as "learner"
    When I visit "/?redirect=0"
    Then I should see "Welcome to the academy"
    And "[role='main'] [data-region='lyra-page']" "css_element" should exist
    And "[role='main'] #maincontent" "css_element" should exist

    Examples:
      | mode    |
      | replace |
      | above   |

  Scenario: The front page tabs of an administrator start at the header edge
    Given the Lyra page "home" is the front page in "replace" mode
    And the Lyra browser window is 1775 by 900 pixels
    And I log in as "admin"
    When I visit "/?redirect=0"
    Then the Lyra secondary navigation starts at the header edge
