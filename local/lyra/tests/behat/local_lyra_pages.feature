@local @local_lyra
Feature: Lyra builder pages
  In order to present the learning offer
  As an administrator
  I need to publish pages that visitors can see

  Background:
    Given the following config values are set as admin:
      | forcelogin | 0 |
    And the following "local_lyra > pages" exist:
      | title          | slug     | preset     | published |
      | Course launch  | launch   | kursstart  | 1         |
      | Draft page     | draft    | university-home | 0         |

  Scenario: Visitors see published pages only
    When I visit "/local/lyra/page.php?slug=launch"
    Then I should see "Barrierefreie Kurse gestalten"
    And "section[data-lyra-type='countdown']" "css_element" should exist
    And I visit "/local/lyra/page.php?slug=draft"
    And I should see "This page does not exist or is not published."

  Scenario: Administrators manage pages and see the draft preview
    Given I log in as "admin"
    When I visit "/local/lyra/manage.php"
    Then I should see "Course launch"
    And I should see "Draft page"
    And I visit "/local/lyra/page.php?slug=draft&preview=1"
    And I should see "Preview of the draft. Visitors see the published version."

  Scenario: A hidden section is not shown on the published page
    Given the following "local_lyra > pages" exist:
      | title  | slug   | sections                                                                                                                                       | published |
      | Hidden | hidden | [{"type":"richtext","settings":{"content":"<p>Visible text</p>"}},{"type":"richtext","hidden":true,"settings":{"content":"<p>Secret text</p>"}}] | 1         |
    When I visit "/local/lyra/page.php?slug=hidden"
    Then I should see "Visible text"
    And I should not see "Secret text"
