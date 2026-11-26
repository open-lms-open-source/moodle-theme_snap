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
# along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
#
# @package    theme_snap
# @copyright  Copyright (c) 2015 Open LMS.
# @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later

@theme @theme_snap @theme_snap_course_section
Feature: In the Snap theme, within a course, editing teachers can create a new section by clicking on a
  link in the TOC which reveals a form.
  This requires the course to use the weeks and topics format.

  Background:
    Given the following "courses" exist:
      | fullname               | shortname     | category | groupmode | format         | startdate  | initsecions |
      | Topics course          | course_topics | 0        | 1         | topics         |            |      1      |
      | Weeks course           | course_weeks  | 0        | 1         | weeks          | 1457078400 |      0      |
      | Single activity course | course_single | 0        | 1         | singleactivity |            |      0      |
      | Social course          | course_social | 0        | 1         | social         |            |      0      |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | teacher2 | Teacher   | 2        | teacher2@example.com |
      | student1 | Student   | 1        | student1@example.com |
    And the following "course enrolments" exist:
      | user | course | role           |
      | teacher1 | course_topics | editingteacher |
      | teacher1 | course_weeks  | editingteacher |
      | teacher1 | course_single | editingteacher |
      | teacher1 | course_social | editingteacher |
      | teacher2 | course_topics | teacher        |
      | teacher2 | course_weeks  | teacher        |
      | teacher2 | course_single | teacher        |
      | teacher2 | course_social | teacher        |
      | student1 | course_topics | student        |
      | student1 | course_weeks  | student        |
      | student1 | course_single | student        |
      | student1 | course_social | student        |

  @javascript
  Scenario: For editing teachers, ensure new section creation is available and works for topic courses but
    not single activity or social course formats.
    Then I log in as "teacher1"
    And I create a new section in course "course_topics"
    Then I should see "New section title" in the "#courseindex" "css_element"
    # Negative test - the single activity course should not allow for section creation via the toc.
    And I am on the course main page for "course_single"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    # Negative test - the social course should not allow for section creation via the toc.
    And I am on the course main page for "course_social"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    # Make sure student can see the sections created by the teacher in Topics and Weeks format courses.
    And I log out
    And I log in as "student1"
    And I am on the course main page for "course_topics"
    Then I should see "New section title" in the "#courseindex" "css_element"

  @javascript
  Scenario: For non editing teachers and students, ensure new section creation is not available for any course formats.
    Given I log in as "admin"
    And I am on the course main page for "course_single"
    And I set the following fields to these values:
      | Forum name | Single Forum Course |
    And I press "Save and display"
    And I log out
    Then I log in as "teacher2"
    And I am on the course main page for "course_topics"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    And I am on the course main page for "course_weeks"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    And I am on the course main page for "course_single"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    And I am on the course main page for "course_social"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    And I log out
    And I log in as "student1"
    And I am on the course main page for "course_topics"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    And I am on the course main page for "course_weeks"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    And I am on the course main page for "course_single"
    Then I should not see "Create a new section" in the "#page-header" "css_element"
    And I am on the course main page for "course_social"
    Then I should not see "Create a new section" in the "#page-header" "css_element"

  @javascript
  Scenario: For editing teachers, ensure new section creation is available for week format and creates the section with a default title.
    Given I skip because "It's failing due to New Snap Course sections - INT-21427"
    Given I log in as "admin"
    And I log out
    Then I log in as "teacher1"
    Then I am on the course main page for "course_weeks"
    And I follow "Create a new section"
    Then I should see "Title: 8 April - 14 April"
    And I press "Create section"
    And I log out
    And I log in as "student1"
    And I am on the course main page for "course_weeks"
    Then I should see "8 April - 14 April" in the "#courseindex" "css_element"

  @javascript
  Scenario: For editing teachers, ensure new section creation works when using content.
    Given I skip because "It's failing due to New Snap Course sections - INT-21427"
    Given I log in as "admin"
    And I log out
    Then I log in as "teacher1"
    And I create a new section in course "course_topics" with content
    Then I follow "New section with content"
    Then I should see "New section with content"
    Then "div.summary img" "css_element" should exist


  @javascript
  Scenario: While creating a new section, it should exists a functional cancel button on the form.
    Given I log in as "admin"
    And I am on the course main page for "course_topics"
    And I follow "Create a new section"
    # Visibility of the cancel button.
    And I should see "Cancel"
    And I click on "#cancel-new-section" "css_element"
    # Cancel button should return the user to the main section of the course.
    And I should see "General"
    And I click on ".courseindex .courseindex-section:nth-of-type(5) a.courseindex-link[data-for='section_title']" "css_element"
    # Make Section 4 the current section.
    And I click on "#extra-actions-dropdown-4" "css_element"
    And I click on "#section-4 .snap-highlight" "css_element"
    # Go to a different Section than the highlighted one and open the create a new section form.
    And I click on "#courseindex .courseindex-section:nth-of-type(2)" "css_element"
    And I follow "Create a new section"
    And I click on "#cancel-new-section" "css_element"
    # The redirect of the cancel button should be to the highlighted section.
    And "#courseindex .courseindex-section:nth-of-type(5)" "css_element" should exist

  @javascript
  Scenario: For editing teachers, the new section contents editor is only loaded when the form is opened.
    Given I log in as "teacher1"
    And I am on the course main page for "course_topics"
    Then "#summary-editor" "css_element" should not exist
    And the file picker should not be loaded on the page
    And I follow "Create a new section"
    And I wait until "#summary-editor_ifr" "css_element" exists
    And I set the field "Title" to "Section with contents"
    And I set the field with xpath "//textarea[@id='summary-editor']" to "<p>Contents from the editor</p>"
    And I press "Create section"
    Then I should see "Section with contents" in the "#courseindex" "css_element"
    And I should see "Contents from the editor"
