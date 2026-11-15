@block @block_sitepet
Feature: Site pet block shows the health of the site to administrators
  In order to keep the site healthy
  As an administrator
  I need a pet that shows what is wrong and links to where I can fix it

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "blocks" exist:
      | blockname | contextlevel | reference | pagetypepattern | defaultregion |
      | sitepet   | System       | 1         | site-index      | side-pre      |
    And the following config values are set as admin:
      | defaulthomepage | 0 |
      | enablemyhome    | 1 |

  @javascript @accessibility
  Scenario: An administrator sees the pet, opens its problem list and follows a fix link
    Given the following config values are set as admin:
      | debug        | 32767 |
      | debugdisplay | 0     |
    And I run the scheduled task "\block_sitepet\task\check_health"
    When I log in as "admin"
    And I am on site homepage
    Then I should see "Site pet"
    And I should see "Last check-up"
    And I should see "Cron feeds today"
    And I click on "Show what is wrong" "text" in the "Site pet" "block"
    And "Developer debugging is on" "link" should exist in the "Site pet" "block"
    And the page should meet accessibility standards with "wcag21aa" extra tests
    And I click on "Developer debugging is on" "link" in the "Site pet" "block"
    And I should see "Debug messages"

  Scenario: Turning debugging off cures the dizziness
    Given the following config values are set as admin:
      | debug        | 32767 |
      | debugdisplay | 0     |
    When I log in as "admin"
    And I am on site homepage
    Then I should see "Developer debugging is on" in the "Site pet" "block"
    And the following config values are set as admin:
      | debug | 0 |
    And I reload the page
    And I should not see "Developer debugging is on" in the "Site pet" "block"

  Scenario: The pet is hidden from users who are not administrators
    When I log in as "student1"
    And I am on site homepage
    Then I should not see "Site pet"
    And I should not see "Show what is wrong"
