@theme @theme_lyra
Feature: Find the Lyra settings in the site administration
  In order to design the site
  As an administrator
  I need a link to the Lyra settings on the Appearance tab

  @javascript
  Scenario: The Appearance tab links to the theme settings and the Lyra tools
    Given I log in as "admin"
    And I click on "Site administration" "link"
    And I click on "Appearance" "link" in the "#region-main" "css_element"
    Then I should see "Lyra: live customizer"
    And I should see "Lyra: font library"
    When I click on "Lyra: all theme settings" "link" in the "#region-main" "css_element"
    Then I should see "Brand"
    And I should see "Colours and fonts"
