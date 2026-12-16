# This file is part of Moodle - http://moodle.org/
#
# Moodle is free software: you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#
# Moodle is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with Moodle. If not, see <http://www.gnu.org/licenses/>.
#
# Test to check that no multimedia files appears at a card description content.
#
# @package    theme_snap
# @author     Rafael Becerra rafael.becerrarodriguez@openlms.net
# @copyright  Copyright (c) 2019 Open LMS
# @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later

@theme @theme_snap @theme_snap_activity_cards
# Some scenarios will be testing AX through special steps depending on the needed rules.
# https://github.com/dequelabs/axe-core/blob/v3.5.5/doc/rule-descriptions.md#best-practices-rules.
# Aria attributes: cat.aria, wcag412 tags.
# Unique attributes, mainly ID's: cat.parsing, wcag411 tags.
# Alternate texts: cat.text-alternatives, wcag111, section508, section508.22.a.
Feature: Check functionality in activity cards.
  Background:
    Given the following "users" exist:
      | username  | firstname  | lastname  | email                 |
      | teacher1  | Teacher    | 1         | teacher1@example.com  |
      | student1  | Student    | 1         | student1@example.com  |
    And the following "courses" exist:
      | fullname | shortname | format | initsections |
      | Course 1 | C1        | topics |      1       |
    And the following "course enrolments" exist:
      | user      | course  | role            |
      | teacher1  | C1      | editingteacher  |
      | student1  | C1      | student         |

  @javascript @accessibility
  Scenario: Add an image to an activity card, student and teacher should not see the image in the content.
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I add a folder activity to course "C1" section "1" and I fill the form with:
      | Name         | Test Folder        |
      | Description | <p>Test Content</p><img src="https://download.moodle.org/unittest/test.jpg" alt="test image" width="200" height="150" class="img-responsive atto_image_button_text-bottom"> |
    And I am on "Course 1" course homepage
    And I follow "Section 1"
    And I open "Test Folder" actions menu
    And I click on "Edit settings" "link" in the "Test Folder" activity
    And I wait until the page is ready
    And I set the following fields to these values:
      | Display description on course page | 1 |
    And I press "Save and return to course"
    And "img.img-responsive atto_image_button_text-bottom" "css_element" should not exist
    And I log out
    Given I log in as "student1"
    And I am on "Course 1" course homepage
    And I follow "Section 1"
    And "img.img-responsive atto_image_button_text-bottom" "css_element" should not exist
    # The following accessibility standards tests will be reviewed in INT-21424
    # And the page should meet "cat.aria, wcag412" accessibility standards
    # And the page should meet "cat.parsing, wcag411" accessibility standards

  @javascript @accessibility
  Scenario Outline: Add an image to an activity card, student and teacher should see the image in the content, when activity display is set as list in Snap settings.
    Given I log in as "admin"
    And the following config values are set as admin:
      | resourcedisplay | <Option> | theme_snap |
    And I log out
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I add a folder activity to course "C1" section "1" and I fill the form with:
      | Name         | Test Folder        |
      | Description | <p>Test Content</p><img src="https://download.moodle.org/unittest/test.jpg" alt="test image" width="200" height="150" class="img-responsive atto_image_button_text-bottom"> |
    And I am on "Course 1" course homepage
    And I follow "Section 1"
    And I open "Test Folder" actions menu
    And I click on "Edit settings" "link" in the "Test Folder" activity
    And I wait until the page is ready
    And I set the following fields to these values:
      | Display description on course page | 1 |
    And I press "Save and return to course"
    And "img.img-responsive.atto_image_button_text-bottom" "css_element" should exist
    And I log out
    Given I log in as "student1"
    And I am on "Course 1" course homepage
    And I follow "Section 1"
    And "img.img-responsive.atto_image_button_text-bottom" "css_element" should exist
    # The following accessibility standards tests will be reviewed in INT-21424
    # And the page should meet "cat.aria, wcag412" accessibility standards
    # And the page should meet "cat.parsing, wcag411" accessibility standards
    # And the page should meet "cat.text-alternatives, wcag111, section508, section508.22.a" accessibility standards
    Examples:
      | Option     |
      | 1          |

  @javascript
  Scenario: For activity cards, when the activity is a lesson the card should not display feedback link.
    Given I log in as "admin"
    And I am on "Course 1" course homepage
    And I add a lesson activity to course "C1" section "0" and I fill the form with:
      | Name | Test lesson |
      | Description | Test lesson description |
    And I am on the "Test lesson" "lesson activity" page
    And I follow "Add a question page"
    And I set the field "Select a question type" to "Short answer"
    And I press "Add a question page"
    And I set the following fields to these values:
      | Page title | Short answer question |
      | Page contents | Paper is made from trees. |
      | id_answer_editor_0 | True |
      | id_response_editor_0 | Correct |
      | id_jumpto_0 | Next page |
      | id_answer_editor_1 | False |
      | id_response_editor_1 | Wrong |
      | id_jumpto_1 | This page |
    And I press "Save page"
    And I log out
    Given I log in as "student1"
    And I am on the "Test lesson" "lesson activity" page
    And I set the following fields to these values:
      | id_answer | True |
    And I press "Submit"
    And I press "Continue"
    And I am on "Course 1" course homepage
    Then I should not see "Feedback available"

  @javascript
  Scenario: Activity card dropdown subpanel opens on click
    Given I log in as "admin"
    And the following config values are set as admin:
      | resourcedisplay | card | theme_snap |
    And the following config values are set as admin:
      | allowstealth | 1 |
    And I log out
    Given I log in as "teacher1"
    And the following "activities" exist:
      | activity | name            | course | idnumber  |
      | url      | Test URL 1      | C1     | url1      |
    And I am on "Course 1" course homepage
    And "body.snap-resource-card" "css_element" should exist
    And I click on "li.activity-wrapper.modtype_url [data-bs-toggle='dropdown']" "css_element"
    And "li.activity-wrapper.modtype_url .dropdown-menu.show" "css_element" should exist
    And I click on "li.activity-wrapper.modtype_url [data-bs-toggle='dropdown']" "css_element"
    And I press enter
    And "li.activity-wrapper.modtype_url .dropdown-menu.show" "css_element" should be visible
    And "li.activity-wrapper.modtype_url .dropdown-menu.show[data-popper-placement='top-end']" "css_element" should exist
    And I click on "li.activity-wrapper.modtype_url .dropdown-menu.show a[aria-label='Availability']" "css_element"
    And "li.activity-wrapper.modtype_url .dropdown-subpanel-content.show" "css_element" should be visible
    And "li.activity-wrapper.modtype_url .dropdown-subpanel > a[aria-expanded='true']" "css_element" should exist
    And I should see "Show on course page"
    And I should see "Hide on course page"
    And I should see "Make available but don't show on course page"
    # As in Boost, clicking the menu item again keeps the subpanel open.
    And I click on "li.activity-wrapper.modtype_url .dropdown-menu.show a[aria-label='Availability']" "css_element"
    And "li.activity-wrapper.modtype_url .dropdown-subpanel-content.show" "css_element" should be visible

  @javascript
  Scenario: Availability subpanel of a regular activity reopens on click after closing it with Escape
    Given I log in as "admin"
    And the following config values are set as admin:
      | allowstealth | 1 |
    And the following "activities" exist:
      | activity | name            | course | idnumber |
      | assign   | Test assignment | C1     | assign1  |
    And I am on "Course 1" course homepage
    And I open "Test assignment" actions menu
    And I click on "li.activity.modtype_assign .dropdown-menu.show a[aria-label='Availability']" "css_element"
    And "li.activity.modtype_assign .dropdown-subpanel-content.show" "css_element" should be visible
    And I press the right key
    And I press the escape key
    And "li.activity.modtype_assign .dropdown-subpanel-content.show" "css_element" should not exist
    And "li.activity.modtype_assign .dropdown-menu.show" "css_element" should exist
    # The pointer never left the Availability item, so the click itself must reopen the subpanel.
    When I click on "li.activity.modtype_assign .dropdown-menu.show a[aria-label='Availability']" "css_element"
    Then "li.activity.modtype_assign .dropdown-subpanel-content.show" "css_element" should be visible
    And "li.activity.modtype_assign .dropdown-subpanel > a[aria-expanded='true']" "css_element" should exist
    And I should see "Hide on course page"

  @javascript
  Scenario: Activity card subpanel opens on click when the course content is narrow at page load
    Given I log in as "admin"
    And the following config values are set as admin:
      | resourcedisplay | card | theme_snap |
    And the following config values are set as admin:
      | allowstealth | 1 |
    And the following "activities" exist:
      | activity | name       | course | idnumber |
      | url      | Test URL 1 | C1     | url1     |
    # Course content narrower than 600px at page load, but wider than the extra small breakpoint.
    And I change viewport size to "700x900"
    And I am on "Course 1" course homepage
    And I open "Test URL 1" actions menu
    When I click on "li.activity-wrapper.modtype_url .dropdown-menu.show a[aria-label='Availability']" "css_element"
    Then "li.activity-wrapper.modtype_url .dropdown-subpanel-content.show" "css_element" should be visible
    And I press the right key
    And I press the escape key
    And "li.activity-wrapper.modtype_url .dropdown-subpanel-content.show" "css_element" should not exist
    And "li.activity-wrapper.modtype_url .dropdown-menu.show" "css_element" should exist
    And I click on "li.activity-wrapper.modtype_url .dropdown-menu.show a[aria-label='Availability']" "css_element"
    And "li.activity-wrapper.modtype_url .dropdown-subpanel-content.show" "css_element" should be visible
    And "li.activity-wrapper.modtype_url .dropdown-subpanel > a[aria-expanded='true']" "css_element" should exist

  @javascript
  Scenario: Activity cards does not have the Move Right/Left option available on Snap.
    Given I log in as "admin"
    And the following "activities" exist:
      | activity | name            | course | idnumber  |
      | url      | Test URL 1      | C1     | url1      |
    And I am on "Course 1" course homepage
    And I open "Test URL 1" actions menu
    And I should not see "Move right"
    And I should not see "Move left"
