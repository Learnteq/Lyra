@theme @theme_lyra
Feature: Find the Lyra settings in the site administration
  In order to design the site
  As an administrator
  I need a link to the Lyra settings on the Appearance tab

  Scenario: The Appearance tab links to the theme settings
    Given I log in as "admin"
    When I visit "/admin/search.php"
    Then "a[href*='section=themesettinglyra']" "css_element" should exist in the "#region-main" "css_element"
    When I click on "a[href*='section=themesettinglyra']" "css_element" in the "#region-main" "css_element"
    Then I should see "Brand"
