<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Test snap core renderer page heading
 * @author    Juan Ibarra
 * @copyright Copyright (c) 2021 Open LMS
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace theme_snap;

/**
 * Class theme_snap_core_renderer_testcase
 * @author    Juan Ibarra
 * @copyright Copyright (c) 2021 Open LMS
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer_test extends \advanced_testcase {

    /**
     * Test heading should show only h1 tags on site level.
     */
    public function test_default_heading_on_standard_pagelayout_sitelevel() {
        global $COURSE, $PAGE;

        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $COURSE = $this->getDataGenerator()->create_course();
        $COURSE->id = SITEID; // Simulate site level.

        $PAGE = new \moodle_page();
        $PAGE->set_url('/user/view.php', array('id' => $user->id, 'course' => $COURSE->id));
        $PAGE->set_context(\context_user::instance($user->id));
        $PAGE->set_pagelayout('standard');

        $target = null;
        $corerenderer = new \theme_snap\output\core_renderer($PAGE, $target);
        $heading = $corerenderer->page_heading();

        $this->assertEquals("<h1></h1>", $heading);
    }

    /**
     * Test heading should not show links on sitelevel.
     */
    public function test_course_link_should_not_appear_on_sitelevel() {
        global $COURSE, $PAGE;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $COURSE = $this->getDataGenerator()->create_course();
        $COURSE->id = SITEID; // Simulate site level.

        $PAGE->force_theme('snap');
        $PAGE->set_url('/user/view.php', array('id' => $user->id, 'course' => $COURSE->id));
        $PAGE->set_context(\context_user::instance($user->id));
        $PAGE->set_pagelayout('mypublic');

        $target = null;
        $corerenderer = new \theme_snap\output\core_renderer($PAGE, $target);
        $heading = $corerenderer->page_heading();

        $url = new \core\url('/course/view.php', ['id' => $COURSE->id]);
        $this->assertFalse(strpos($heading, $url->out()));
    }

    /**
     * Test heading should show link to course on courselevel.
     */
    public function test_course_link_should_appear_on_courselevel() {
        global $COURSE, $PAGE;

        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $COURSE = $this->getDataGenerator()->create_course();

        $PAGE = new \moodle_page();
        $PAGE->set_url('/user/view.php', array('id' => $user->id, 'course' => $COURSE->id));
        $PAGE->set_context(\context_user::instance($user->id));
        $PAGE->set_pagelayout('mypublic');
        $PAGE->set_heading($COURSE->fullname);

        $target = null;
        $corerenderer = new \theme_snap\output\core_renderer($PAGE, $target);
        $heading = $corerenderer->page_heading();

        $url = new \core\url('/course/view.php', ['id' => $COURSE->id]);
        $this->assertStringContainsString($url->out(), $heading);
    }

    /**
     * Set up a Snap page and renderer for a teacher who can grade in a course.
     *
     * @return \theme_snap\output\core_renderer
     */
    private function snap_renderer_for_teacher(): \theme_snap\output\core_renderer {
        global $PAGE;
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        set_config('theme', 'snap');
        $PAGE = new \moodle_page();
        $PAGE->set_url('/my/courses.php');
        $PAGE->set_context(\context_system::instance());
        return new \theme_snap\output\core_renderer($PAGE, null);
    }

    public function test_snap_feeds_are_built_once_per_request(): void {
        global $DB;
        $this->resetAfterTest();
        $renderer = $this->snap_renderer_for_teacher();

        $feeds = $renderer->snap_feeds('snapfeedsmenu');
        $this->assertNotEmpty($feeds);

        // The trigger and the drawer reuse the feeds already built, with no further queries.
        $reads = $DB->perf_get_reads();
        $this->assertNotEmpty($renderer->snap_feeds_side_menu_trigger());
        $this->assertStringContainsString($feeds, $renderer->snap_feeds_side_menu());
        $this->assertSame($feeds, $renderer->snap_feeds('snapfeedsmenu'));
        $this->assertEquals($reads, $DB->perf_get_reads());
    }

    public function test_snap_feeds_trigger_and_drawer_are_empty_when_all_feeds_are_disabled(): void {
        $this->resetAfterTest();
        foreach (['deadlinestoggle', 'feedbacktoggle', 'messagestoggle', 'forumpoststoggle'] as $setting) {
            set_config($setting, 0, 'theme_snap');
        }
        $renderer = $this->snap_renderer_for_teacher();

        $this->assertSame('', $renderer->snap_feeds('snapfeedsmenu'));
        $this->assertSame('', $renderer->snap_feeds_side_menu_trigger());
        $this->assertSame('', $renderer->snap_feeds_side_menu());
    }
}
