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

namespace theme_snap\webservice;

/**
 * Access checks shared by the course and section progress web services.
 *
 * @package   theme_snap
 * @copyright Copyright (c) 2026 Open LMS (https://www.openlms.net)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait progress_access {

    /**
     * Check the current user may see the given user's progress in the given course.
     *
     * The caller must be able to access the course. Reading another user's progress also needs
     * report/progress:view and a shared group where group mode applies, the same rules as
     * core_completion_get_activities_completion_status.
     *
     * @param int $courseid
     * @param int $userid
     * @return array [course record, user record]
     */
    protected static function require_progress_access(int $courseid, int $userid): array {
        global $USER;

        $course = get_course($courseid);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        if ($userid != $USER->id) {
            // Check the capability before loading the user, so callers without it can't
            // probe which user ids exist.
            require_capability('report/progress:view', $context);
            if (!groups_user_groups_visible($course, $userid)) {
                throw new \core\exception\moodle_exception('accessdenied', 'admin');
            }
        }

        return [$course, \core_user::get_user($userid, '*', MUST_EXIST)];
    }
}
