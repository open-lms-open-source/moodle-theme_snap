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
 * pagemod_controller tests.
 *
 * @package   theme_snap
 * @copyright Copyright (c) 2026 Open LMS (https://www.openlms.net)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_snap\controller;

use advanced_testcase;

/**
 * Access checks for the rest.php get_page and read_page actions.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(pagemod_controller::class)]
final class pagemod_controller_test extends advanced_testcase {

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $page;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->page = $this->getDataGenerator()->create_module('page', [
            'course' => $this->course->id,
            'content' => '<p>Secret page content</p>',
        ]);
    }

    /**
     * Set up $PAGE the way rest.php does for the given course module.
     *
     * @param int $cmid
     */
    private function set_page_for_cm(int $cmid): void {
        global $PAGE;
        [$context, $course, $cm] = get_context_info_array(\context_module::instance($cmid)->id);
        $PAGE->set_context($context);
        $PAGE->set_course($course);
        $PAGE->set_cm($cm);
    }

    public function test_get_page_rejects_user_who_is_not_logged_in(): void {
        $this->setUser(0);
        $this->set_page_for_cm($this->page->cmid);

        $this->expectException(\require_login_exception::class);
        (new pagemod_controller())->init('get_page');
    }

    public function test_get_page_rejects_user_not_enrolled_in_course(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->set_page_for_cm($this->page->cmid);

        $this->expectException(\require_login_exception::class);
        (new pagemod_controller())->init('get_page');
    }

    public function test_get_page_rejects_student_when_page_is_hidden(): void {
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_coursemodule_visible($this->page->cmid, 0);
        $this->setUser($student);
        $this->set_page_for_cm($this->page->cmid);

        $this->expectException(\require_login_exception::class);
        (new pagemod_controller())->init('get_page');
    }

    public function test_read_page_rejects_student_when_course_is_hidden(): void {
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        update_course((object) ['id' => $this->course->id, 'visible' => 0]);
        $this->setUser($student);
        $this->set_page_for_cm($this->page->cmid);

        $this->expectException(\require_login_exception::class);
        (new pagemod_controller())->init('read_page');
    }

    public function test_get_page_rejects_module_that_is_not_a_page(): void {
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $this->setAdminUser();
        $this->set_page_for_cm($forum->cmid);

        $this->expectException(\core\exception\invalid_parameter_exception::class);
        (new pagemod_controller())->init('get_page');
    }

    /**
     * Create a page module on the front page.
     *
     * @param array $options Extra module options.
     * @return \stdClass
     */
    private function create_frontpage_page(array $options = []): \stdClass {
        return $this->getDataGenerator()->create_module('page', [
            'course' => SITEID,
            'content' => '<p>Front page content</p>',
        ] + $options);
    }

    public function test_get_page_returns_frontpage_page_to_user_who_is_not_logged_in(): void {
        $page = $this->create_frontpage_page();
        $this->setUser(0);
        $this->set_page_for_cm($page->cmid);

        $controller = new pagemod_controller();
        $controller->init('get_page');
        $response = json_decode($controller->get_page_action());

        $this->assertStringContainsString('Front page content', $response->html);
    }

    public function test_read_page_allows_frontpage_page_for_user_who_is_not_logged_in(): void {
        $page = $this->create_frontpage_page();
        $this->setUser(0);
        $this->set_page_for_cm($page->cmid);

        $controller = new pagemod_controller();
        $controller->init('read_page');
        $response = json_decode($controller->read_page_action());

        $this->assertEquals($page->cmid, $response->cmid);
    }

    public function test_get_page_rejects_frontpage_page_when_forcelogin_is_on(): void {
        set_config('forcelogin', 1);
        $page = $this->create_frontpage_page();
        $this->setUser(0);
        $this->set_page_for_cm($page->cmid);

        $this->expectException(\require_login_exception::class);
        (new pagemod_controller())->init('get_page');
    }

    public function test_get_page_rejects_hidden_frontpage_page_for_user_who_is_not_logged_in(): void {
        $page = $this->create_frontpage_page(['visible' => 0]);
        $this->setUser(0);
        $this->set_page_for_cm($page->cmid);

        $this->expectException(\require_login_exception::class);
        (new pagemod_controller())->init('get_page');
    }

    public function test_get_page_returns_content_to_enrolled_student(): void {
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        $this->set_page_for_cm($this->page->cmid);

        $controller = new pagemod_controller();
        $controller->init('get_page');
        $response = json_decode($controller->get_page_action());

        $this->assertStringContainsString('Secret page content', $response->html);
        $this->assertEquals($this->page->cmid, $response->cmid);
    }
}
