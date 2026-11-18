@theme @theme_lyra @javascript
Feature: Lyra front page with Builder sections
  In order to reach the front page content with any device or screen reader
  As a visitor
  I need the Builder sections to be visible and inside the main landmark

  Background:
    Given the following config values are set as admin:
      | theme      | lyra |
      | forcelogin | 0    |
    And the following "local_lyra > pages" exist:
      | title | slug  | pagetype  | sections                                                                                  | published |
      | Home  | home  | frontpage | [{"type":"richtext","settings":{"content":"<h2>Welcome to the academy</h2>"}}]            | 1         |

  Scenario Outline: Builder sections are visible and inside the main landmark
    Given the Lyra page "home" is the front page in "<mode>" mode
    When I am on site homepage
    Then I should see "Welcome to the academy"
    And "[role='main'] [data-region='lyra-page']" "css_element" should exist
    And "[role='main'] #maincontent" "css_element" should exist

    Examples:
      | mode    |
      | replace |
      | above   |
