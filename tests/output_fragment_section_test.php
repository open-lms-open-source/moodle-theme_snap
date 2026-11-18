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

namespace theme_snap;

/**
 * Tests for the theme_snap section fragment.
 *
 * @package   theme_snap
 * @copyright Copyright (c) 2026 Open LMS (https://www.openlms.net)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('theme_snap_output_fragment_section')]
final class output_fragment_section_test extends \advanced_testcase {

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $section;

    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/theme/snap/lib.php');
    }

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1]);
        $this->getDataGenerator()->create_module('page', [
            'course' => $this->course->id,
            'section' => 1,
            'name' => 'Restricted course page',
        ]);
        $this->section = $DB->get_record('course_sections', ['course' => $this->course->id, 'section' => 1]);
    }

    /**
     * Call the fragment the way core_get_fragment does, after validating the given context.
     *
     * @param \context $context The context the caller passes to core_get_fragment.
     * @return string
     */
    private function load_fragment(\context $context): string {
        global $PAGE;
        $PAGE->set_url('/');
        return theme_snap_output_fragment_section([
            'courseid' => $this->course->id,
            'sectionid' => $this->section->id,
            'context' => $context,
        ]);
    }

    public function test_fragment_rejects_course_user_cannot_access_when_called_with_system_context(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\require_login_exception::class);
        $this->load_fragment(\context_system::instance());
    }

    public function test_fragment_rejects_course_user_cannot_access_when_called_with_another_course_context(): void {
        $user = $this->getDataGenerator()->create_user();
        $owncourse = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($user->id, $owncourse->id, 'student');
        $this->setUser($user);

        $this->expectException(\require_login_exception::class);
        $this->load_fragment(\context_course::instance($owncourse->id));
    }

    public function test_fragment_renders_section_for_enrolled_student(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));

        $html = $this->load_fragment(\context_course::instance($this->course->id));

        $this->assertStringContainsString('Restricted course page', $html);
    }
}
