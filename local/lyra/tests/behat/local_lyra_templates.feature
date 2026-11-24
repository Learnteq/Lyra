@local @local_lyra
Feature: Lyra page templates
  In order to start a page quickly
  As an administrator
  I need to pick a page template with a preview when I create a page

  Scenario: The template picker shows every template with a preview image
    Given I log in as "admin"
    When I visit "/local/lyra/manage.php?action=new"
    Then "input[name='preset'][value='']" "css_element" should exist
    And "input[name='preset'][value='studio-startseite']" "css_element" should exist
    And "img[src*='presets/studio-startseite']" "css_element" should exist
    And I should see "Studio: Startseite"

  Scenario: A page created from a template contains the template sections
    Given I log in as "admin"
    And I visit "/local/lyra/manage.php?action=new"
    And I set the field "id_title" to "Studio from template"
    And I set the field "id_slug" to "studio-from-template"
    And I set the field "id_preset_studio-startseite" to "1"
    When I press "Save changes"
    And I visit "/local/lyra/page.php?slug=studio-from-template&preview=1"
    Then I should see "Lernen, das in jeden Tag passt."
    And "section[data-lyra-type='stats'].lyra-variant--tiles" "css_element" should exist
    And "section[data-lyra-type='mediatext'].lyra-variant--panelright" "css_element" should exist

  Scenario: A page without a template starts empty
    Given I log in as "admin"
    And I visit "/local/lyra/manage.php?action=new"
    And I set the field "id_title" to "Empty page"
    And I set the field "id_slug" to "empty-page"
    When I press "Save changes"
    And I visit "/local/lyra/page.php?slug=empty-page&preview=1"
    Then "section[data-lyra-type]" "css_element" should not exist
