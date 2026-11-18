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
 * @package   theme_snap
 * @author    Jonathan Garcia Gomez <jonathan.garcia@openlms.net>
 * @copyright Copyright (c) 2024 Open LMS (https://www.openlms.net)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */

namespace theme_snap;

class hook_callbacks {

    /**
     * Add alerts and redirects to the footer from event actions.
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     * @return void
     * @throws \core\exception\coding_exception
     */
    public static function before_footer_html_generation(\core\hook\output\before_footer_html_generation $hook): void {
        global $CFG, $PAGE, $SESSION;

        require_once("{$CFG->dirroot}/theme/snap/lib.php");
        if (!theme_snap_is_snap_based($PAGE->theme)) {
            return;
        }

        // Expose the colourable activity module purposes to the course index reactive component
        // (theme_snap/courseformat/courseindex/cm), which reads cfg.snapModPurposes after boot.
        // The Activities block gets the same data passed straight into its JS init via the
        // blocks_drawer template, so it does not depend on this injection's timing.
        // Also read setting for the Table of Contents in the course.
        $coursetocinitialload = false;
        if ($PAGE->course->id) {
            $courseid = $PAGE->course->id;
            $coursetocinitialload = empty($SESSION->themesnaptocinitialised[$courseid]);
            if ($coursetocinitialload) {
                $SESSION->themesnaptocinitialised[$courseid] = true;
            }
        }
        $PAGE->requires->js_amd_inline("
            require(['core/config'], function(cfg) {
                cfg.snapModPurposes = " . json_encode(\theme_snap\local::get_mod_purposes()) . ";
                cfg.courseTOCCollapsed = " . json_encode(get_config('theme_snap', 'tableofcontentsbehaviour')) . ";
                cfg.courseTOCInitialLoad = " . json_encode($coursetocinitialload) . ";
            });
        ");

        if (empty(get_config('theme_snap', 'advancedfeedsenable'))) {
            return;
        }

        // Serve the bundle from one URL for the whole site, versioned by the theme revision, so
        // browsers download it once and reuse it on every page until the theme caches are purged.
        $paths = [];
        $paths['theme_snap/snapce'] = [
            $CFG->wwwroot . '/pluginfile.php/' . \context_system::instance()->id . '/theme_snap/vendorjs/' .
                theme_get_revision() . '/snap-custom-elements/snap-ce'
        ];

        $PAGE->requires->js_call_amd('theme_snap/wcloader', 'init', [
            'componentPaths' => json_encode($paths)
        ]);
    }
}
