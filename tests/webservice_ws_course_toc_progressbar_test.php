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
use theme_snap\webservice\ws_course_toc_progressbar;
use core_external\external_function_parameters;
use core_external\external_single_structure;

/**
 * Test Course TOC progress bar web service
 * @author    Daniel Cifuentes
 * @copyright Copyright (c) 2025 Open LMS (https://www.openlms.net)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 */
class webservice_ws_course_toc_progressbar_test extends \advanced_testcase {

    public function test_service_parameters() {
        $params = ws_course_toc_progressbar::service_parameters();
        $this->assertTrue($params instanceof external_function_parameters);
    }

    public function test_service_returns() {
        $returns = ws_course_toc_progressbar::service_returns();
        $this->assertTrue($returns instanceof external_single_structure);
    }

    public function test_service() {
        global $DB;

        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => true]);
        $user = $this->getDataGenerator()->create_user();

        $studentrole = $DB->get_record('role', array('shortname' => 'student'));
        $this->getDataGenerator()->enrol_user($user->id,
            $course->id,
            $studentrole->id);

        $assign1 = $this->getDataGenerator()->create_module('assign', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
        ]);

        $assign2 = $this->getDataGenerator()->create_module('assign', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
        ]);

        $this->setUser($user);

        $result = ws_course_toc_progressbar::service(
            $user->id,
            $course->id,
        );

        // No activity has been marked as completed.
        $this->assertEquals("Progress: 0/2", $result["courseprogress"]);
        $this->assertEquals(0, $result["progresspercentage"]);

        $cmassign = get_coursemodule_from_id('assign', $assign1->cmid);
        $completion = new completion_info($course);
        $completion->update_state($cmassign, COMPLETION_COMPLETE, $user->id);

        $result = ws_course_toc_progressbar::service(
            $user->id,
            $course->id,
        );

        // 1 activity was marked as completed.
        $this->assertEquals("Progress: 1/2", $result["courseprogress"]);
        $this->assertEquals(50, $result["progresspercentage"]);

        // Add new activity with completion disabled.
        $assign3 = $this->getDataGenerator()->create_module('assign', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_NONE,
        ]);

        $result = ws_course_toc_progressbar::service(
            $user->id,
            $course->id,
        );

        // Result should not change since we are only considering activities with completion enabled.
        $this->assertEquals("Progress: 1/2", $result["courseprogress"]);
        $this->assertEquals(50, $result["progresspercentage"]);


        // Add new activity with completion enabled.
        $assign4 = $this->getDataGenerator()->create_module('assign', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
        ]);

        $result = ws_course_toc_progressbar::service(
            $user->id,
            $course->id,
        );

        // Result should change. Now we have 3 activities with completion enabled.
        $this->assertEquals("Progress: 1/3", $result["courseprogress"]);
        $this->assertEquals(33.0, $result["progresspercentage"]);

        // Delete 1 activity.
        $cmassign = get_coursemodule_from_id('assign', $assign4->cmid);
        course_delete_module($cmassign->id);

        $result = ws_course_toc_progressbar::service(
            $user->id,
            $course->id,
        );

        // Result should change. Now we have 2 activities with completion enabled.
        $this->assertEquals("Progress: 1/2", $result["courseprogress"]);
        $this->assertEquals(50, $result["progresspercentage"]);
    }

    /**
     * Create a course with two tracked activities, and a student who has completed one of them.
     *
     * @return array [course, student, teacher]
     */
    private function create_course_with_progress(): array {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => true]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $assign = $generator->create_module('assign', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $generator->create_module('assign', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $cm = get_coursemodule_from_id('assign', $assign->cmid);
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, $student->id);
        return [$course, $student, $teacher];
    }

    public function test_service_rejects_another_users_progress_for_student(): void {
        [$course, $student] = $this->create_course_with_progress();
        $classmate = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($classmate);

        $this->expectException(\required_capability_exception::class);
        ws_course_toc_progressbar::service($student->id, $course->id);
    }

    public function test_service_rejects_course_the_user_is_not_enrolled_in(): void {
        [$course] = $this->create_course_with_progress();
        $outsider = $this->getDataGenerator()->create_user();
        $this->setUser($outsider);

        $this->expectException(\require_login_exception::class);
        ws_course_toc_progressbar::service($outsider->id, $course->id);
    }

    public function test_service_rejects_unknown_user_id_without_revealing_it(): void {
        [$course, $student] = $this->create_course_with_progress();
        $this->setUser($student);

        // A student gets the capability error, not a missing record error, for an id that doesn't exist.
        $this->expectException(\required_capability_exception::class);
        ws_course_toc_progressbar::service(-1, $course->id);
    }

    public function test_service_returns_students_progress_to_teacher(): void {
        [$course, $student, $teacher] = $this->create_course_with_progress();
        $this->setUser($teacher);

        $result = ws_course_toc_progressbar::service($student->id, $course->id);

        $this->assertEquals("Progress: 1/2", $result["courseprogress"]);
        $this->assertEquals(50, $result["progresspercentage"]);
    }

    public function test_service_rejects_student_outside_teachers_group_in_separate_groups(): void {
        global $DB;
        [$course, $student] = $this->create_course_with_progress();
        $generator = $this->getDataGenerator();
        // A non-editing teacher has no accessallgroups, so separate groups applies to them.
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $DB->set_field('course', 'groupmode', SEPARATEGROUPS, ['id' => $course->id]);
        $DB->set_field('course', 'groupmodeforce', 1, ['id' => $course->id]);
        $group1 = $generator->create_group(['courseid' => $course->id]);
        $group2 = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group1->id, 'userid' => $student->id]);
        $generator->create_group_member(['groupid' => $group2->id, 'userid' => $teacher->id]);
        $this->setUser($teacher);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('accessdenied', 'admin'));
        ws_course_toc_progressbar::service($student->id, $course->id);
    }
}
