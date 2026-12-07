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
 * Standard library functions for snap theme.
 *
 * @package   theme_snap
 * @copyright Copyright (c) 2015 Open LMS (https://www.openlms.net)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
use theme_snap\image;
/**
 * Process site cover image.
 *
 * @throws Exception
 * @throws \core\exception\coding_exception
 * @throws dml_exception
 */
function theme_snap_process_site_coverimage() {
    $context = \context_system::instance();
    \theme_snap\local::process_coverimage($context);
    theme_reset_all_caches();
}

/**
 * CSS Processor
 *
 * @param string $css
 * @param \core\output\theme_config $theme
 * @return string
 */
function theme_snap_process_css($css, \core\output\theme_config $theme) {

    $css = theme_snap_set_category_colors($css, $theme);

    // Set the background image for the logo.
    $logo = $theme->setting_file_url('logo', 'logo');
    $css = theme_snap_set_logo($css, $logo);

    // Set the custom css.
    if (!empty($theme->settings->customcss)) {
        $customcss = $theme->settings->customcss;
    } else {
        $customcss = null;
    }
    $css = theme_snap_set_customcss($css, $customcss);

    return $css;
}

/**
 * Adds the custom category colors to the CSS.
 *
 * @param string $css The CSS.
 * @return string The updated CSS
 */
function theme_snap_set_category_colors($css, $theme) {
    global $DB;

    $tag = '/**setting:categorycolors**/';
    $replacement = '';

    // Get custom menu text color from database.
    $dbcustommenutextcolor = get_config("theme_snap", "custommenutext");
    $dbcustommenutextcoloractive = get_config("theme_snap", "customisecustommenu");
    // Get category colors from database.
    $categorycolors = array();
    $dbcategorycolors = get_config("theme_snap", "category_color");
    if (!empty($dbcategorycolors) && $dbcategorycolors != '0') {
        $categorycolors = json_decode($dbcategorycolors, true);
    }

    if (!empty($categorycolors)) {
        $colors = $categorycolors;

        list($insql, $inparams) = $DB->get_in_or_equal(array_keys($colors));
        $categories = $DB->get_records_select(
            'course_categories',
            'id ' . $insql,
            $inparams,
            // Ordered by path ascending so that the colors of child categories overrides,
            // parent categories by coming later in the CSS output.
            'path ASC'
        );

        $themedirectory = realpath(core_component::get_component_directory('theme_snap'));
        $brandscss = file_get_contents($themedirectory . '/scss/_brandcolor.scss');
        foreach ($categories as $category) {
            $compiler = new core_scss();
            // Rewrite wrapper class with current category id.
            $categoryselector = '.category-' . $category->id . ' {';
            $scss = str_replace('.theme-snap {', $categoryselector, $brandscss);
            $compiler->append_raw_scss($scss);
            $compiler->add_variables([
                'brand-primary' => $colors[$category->id],
                'nav-color' => $colors[$category->id],
                'nav-button-color' => $colors[$category->id],
                'nav-login-bg' => $colors[$category->id],
                'nav-text-color' => $colors[$category->id],
                'nav-bg' => '#FFFFFF',
                'nav-login-color' => '#FFFFFF',
                'custom-menu-text-color' => $dbcustommenutextcoloractive ? $dbcustommenutextcolor : '#FFFFFF',
                'gray-light' => '#6a737b',
            ]);

            try {
                $compiled = $compiler->to_css();
            } catch (Exception $e) {
                $compiled = '';
                debugging('Error while compiling SCSS: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
            $replacement = $replacement . $compiled;
        }
    }

    $css = str_replace($tag, $replacement, $css);
    return $css;
}

/**
 * Adds the logo to CSS.
 *
 * @param string $css The CSS.
 * @param string $logo The URL of the logo.
 * @return string The parsed CSS
 */
function theme_snap_set_logo($css, $logo) {
    $tag = '/**setting:logo**/';
    if (is_null($logo)) {
        $replacement = '';
    } else {
        $replacement = "#snap-home.logo, .snap-logo-sitename {background-image: url($logo);}";
    }
    $css = str_replace($tag, $replacement, $css);
    return $css;
}

/**
 * Adds any custom CSS to the CSS before it is cached.
 *
 * @param string $css The original CSS.
 * @param string $customcss The custom CSS to add.
 * @return string The CSS which now contains our custom CSS.
 */
function theme_snap_set_customcss($css, $customcss) {
    $tag = '/**setting:customcss**/';
    $replacement = $customcss;
    if (is_null($replacement)) {
        $replacement = '';
    }
    $css = str_replace($tag, $replacement, $css);
    return $css;
}

/**
 * Based on theme function setting_file_serve.
 * Always sends item 0
 *
 * @param $context
 * @param $filearea
 * @param $args
 * @param $forcedownload
 * @param $options
 * @return bool
 */
function theme_snap_send_file($context, $filearea, $args, $forcedownload, $options) {
    $revision = array_shift($args);
    if ($revision < 0) {
        $lifetime = 0;
    } else {
        $lifetime = DAYSECS * 60;
    }

    $filename = end($args);
    $contextid = $context->id;
    $fullpath = "/$contextid/theme_snap/$filearea/0/$filename";
    $fs = get_file_storage();
    $file = $fs->get_file_by_hash(sha1($fullpath));

    if ($file) {
        send_stored_file($file, $lifetime, 0, $forcedownload, $options);
        return true;
    } else {
        send_file_not_found();
    }
}

/**
 * Serves any files associated with the theme settings.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_snap_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {

    $coverimagecontexts = [CONTEXT_SYSTEM, CONTEXT_COURSE, CONTEXT_COURSECAT];

    // System level file areas.
    $sysfileareas = [
        'logo',
        'favicon',
        'fs_one_image',
        'fs_two_image',
        'fs_three_image',
        'fs_four_image',
        'fs_five_image',
        'fs_six_image',
        'slide_one_image',
        'slide_two_image',
        'slide_three_image',
        'loginbgimg'
    ];

    if ($context->contextlevel == CONTEXT_SYSTEM && in_array($filearea, $sysfileareas)) {
        $theme = \core\output\theme_config::load('snap');
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    } else if (in_array($context->contextlevel, $coverimagecontexts)
            && $filearea == 'coverimage' || $filearea == 'coursecard'|| $filearea == 'croppedimage') {
        theme_snap_send_file($context, $filearea, $args, $forcedownload, $options);
    } else if ($filearea === 'vendorjs') {
        // Path: /{system context}/theme_snap/vendorjs/{theme revision}/snap-custom-elements/snap-ce.js.
        // Only the built bundle is served. The rest of vendorjs is its Angular source and build config.
        $revision = (int) array_shift($args);
        if ($context->contextlevel != CONTEXT_SYSTEM || implode('/', $args) !== 'snap-custom-elements/snap-ce.js') {
            send_file_not_found();
        }
        // The URL changes whenever the theme revision does, so a current URL can be cached for good.
        $cacheable = $revision > 0 && $revision === (int) theme_get_revision();
        send_file(__DIR__ . '/vendorjs/snap-custom-elements/snap-ce.js', 'snap-ce.js',
            $cacheable ? YEARSECS : null, 0, false, false, 'application/javascript', false,
            ['immutable' => $cacheable]);
        return true;
    } else if ($filearea === 'hvp' || $filearea === 'hvpcustomcss') {
        // Call to serve H5P Custom CSS.
        $theme = \core\output\theme_config::load('snap');
        $hvpcustomcss = $theme->settings->hvpcustomcss;
        theme_snap_serve_hvp_css($args[1], $hvpcustomcss);
    } else {
        send_file_not_found();
    }
}

/**
 * Is this Snap, or a child theme of Snap (theme_snap_tenants)?
 *
 * Use this instead of comparing to 'snap' — child themes reuse Snap's renderers and templates,
 * so a name check silently switches features off for them.
 *
 * @param string|\core\output\theme_config|null $theme Theme name or config; null = current page.
 * @return bool
 */
function theme_snap_is_snap_based($theme = null): bool {
    global $PAGE;

    if ($theme === null) {
        $theme = $PAGE->theme;
    }

    if (is_string($theme)) {
        if ($theme === 'snap') {
            // Avoids loading a theme config for the common case.
            return true;
        }
        $theme = \core\output\theme_config::load($theme);
        if (!$theme) {
            return false;
        }
    }

    return $theme->name === 'snap' || in_array('snap', $theme->parents);
}

function theme_snap_myprofile_navigation(core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    global $PAGE;

    if (theme_snap_is_snap_based()) {
        if ($iscurrentuser) {
            $str = get_strings(['preferences']);
            if (isset($tree->nodes['editprofile'])) {
                $after = 'editprofile';
            } else {
                $after = null;
            }
            $url = new \core\url('/user/preferences.php');
            $prefnode = new core_user\output\myprofile\node('contact', 'userpreferences', $str->preferences, $after, $url);

            $tree->add_node($prefnode);
        }
    }
}

function theme_snap_get_main_scss_content($theme) {
    global $CFG;

    // Note, the following code is not fully used yet, only the hardcoded
    // pre and post scss files will be loaded, not any presets defined by
    // settings.

    $scss = '';
    $filename = !empty($theme->settings->preset) ? $theme->settings->preset : null;
    $fs = get_file_storage();

    $context = context_system::instance();
    if ($filename == 'default.scss') {
        // We still load the default preset files directly from the boost theme. No sense in duplicating them.
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    } else if ($filename == 'plain.scss') {
        // We still load the default preset files directly from the boost theme. No sense in duplicating them.
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss');

    } else if ($filename && ($presetfile = $fs->get_file($context->id, 'theme_snap', 'preset', 0, '/', $filename))) {
        // This preset file was fetched from the file area for theme_snap and not theme_boost (see the line above).
        $scss .= $presetfile->get_content();
    } else {
        $scss = '@import "boost";';
    }

    // Pre CSS - this is loaded AFTER any prescss from the setting but before the main scss.
    $pre = file_get_contents($CFG->dirroot . '/theme/snap/scss/pre.scss');
    // Post CSS - this is loaded AFTER the main scss but before the extra scss from the setting.
    $post = file_get_contents($CFG->dirroot . '/theme/snap/scss/post.scss');

    $bs4debugdeprecations = '';

    if (!empty($CFG->bs4debugdeprecations)) {
        $bs4debugdeprecations = '@import "../../boost/scss/moodle/deprecated.scss";';
    }

    // Combine them together.
    return $pre . "\n" . $scss . "\n" . $post . "\n" . $bs4debugdeprecations;
}

/**
 * Get SCSS to prepend.
 *
 * @param \core\output\theme_config $theme The theme config object.
 * @return array
 */
function theme_snap_get_pre_scss($theme) {
    global $CFG;

    $scss = '';

    // Add a new variable to indicate that we are running behat.
    if (defined('BEHAT_SITE_RUNNING')) {
        $scss .= "\$behatsite: true;\n";
        // Force bootstrap to disable animations on Snap behat site.
        $scss .= "\$enable-transitions: false;\n";
        $scss .= "\$enable-smooth-scroll: false;\n";
    }

    $settings['brand-primary'] = !empty($theme->settings->themecolor) ? $theme->settings->themecolor : '#3bcedb';
    $userfontsans  = $theme->settings->headingfont ?? '';
    if (empty($userfontsans) || in_array($userfontsans, ['Roboto', '"Roboto"'])) {
        $userfontsans = '';
    } else {
        $userfontsans .= ",";
    }
    $fallbacksans = 'Roboto, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
    $settings['font-family-feature'] = $userfontsans . $fallbacksans;

    // Expose $theme->settings->customisenavbar for SCSS modifications.
    $scss .= '$customisenavbar: ' . (!empty($theme->settings->customisenavbar) ? 'true' : 'false') . ";\n";

    if (!empty($theme->settings->customisenavbar)) {
        $settings['nav-bg'] = !empty($theme->settings->navbarbg) ? $theme->settings->navbarbg : '#ffffff';
        $settings['nav-color'] = !empty($theme->settings->navbarlink) ? $theme->settings->navbarlink : $settings['brand-primary'];
    }
    if (!empty($theme->settings->customisenavbutton)) {
        $settings['nav-button-bg'] = !empty($theme->settings->navbarbuttoncolor) ? $theme->settings->navbarbuttoncolor : "#ffffff";

        if (!empty($theme->settings->navbarbuttonlink)) {
            $settings['nav-button-color'] = $theme->settings->navbarbuttonlink;
        } else {
            $settings['nav-button-color'] = $settings['brand-primary'];
        }
    }
    if (!empty($theme->settings->customisecustommenu)) {
        if (!empty($theme->settings->custommenutext)) {
            $settings['custom-menu-text-color'] = $theme->settings->custommenutext;
        } else {
            $settings['custom-menu-text-color'] = $settings['brand-primary'];
        }
    }

    $settings['feature-spot-background-color'] = !empty($theme->settings->feature_spot_background_color) ?
        $theme->settings->feature_spot_background_color : '#ffffff';

    $settings['feature-spot-title-color'] = !empty($theme->settings->feature_spot_title_color) ?
        $theme->settings->feature_spot_title_color : '#ff7f41';

    $settings['feature-spot-description-color'] = !empty($theme->settings->feature_spot_description_color) ?
        $theme->settings->feature_spot_description_color : '#565656';

    $settings['snap-footer-bg-color'] = !empty($theme->settings->footerbg) ?
        $theme->settings->footerbg : '#474747';

    $settings['snap-footer-txt-color'] = !empty($theme->settings->footertxt) ?
        $theme->settings->footertxt : '#ffffff';

    $settings['activity-icon-administration-bg'] = !empty($theme->settings->adminactivitiescolor) ?
        $theme->settings->adminactivitiescolor : '#da58ef';

    $settings['activity-icon-assessment-bg'] = !empty($theme->settings->assessactivitiescolor) ?
        $theme->settings->assessactivitiescolor : '#008CBA';

    $settings['activity-icon-collaboration-bg'] = !empty($theme->settings->collabactivitiescolor) ?
        $theme->settings->collabactivitiescolor : '#009B87';

    $settings['activity-icon-communication-bg'] = !empty($theme->settings->commactivitiescolor) ?
        $theme->settings->commactivitiescolor : '#689F38';

    $settings['activity-icon-interactivecontent-bg'] = !empty($theme->settings->interactivitiescolor) ?
        $theme->settings->interactivitiescolor : '#8d3d1b';

    $settings['activity-icon-content-bg'] = !empty($theme->settings->resouactivitiescolor) ?
        $theme->settings->resouactivitiescolor : '#3279B2';

    foreach ($settings as $key => $value) {
        $scss .= '$' . $key . ': ' . $value . ";\n";
    }

    return $scss;
}

/**
 * Inject additional SCSS.
 *
 * @param \core\output\theme_config $theme The theme config object.
 * @return string
 */
function theme_snap_get_extra_scss($theme) {
    return !empty($theme->settings->customscss) ? $theme->settings->customscss : '';
}

/**
 * Snap override of core_courseformat_output_fragment_cmitem
 * In order to make course module render as Snap does.
 * this gets called ONLY ON FRONTPAGE (format_site)
 *
 * Course-module fragment renderer method.
 *
 * The fragment arguments are id and sr (section return).
 *
 * @param array $args The fragment arguments.
 * @return string The rendered cm item.
 *
 * @throws require_login_exception
 */
function theme_snap_output_fragment_cmitem($args): string {
    global $PAGE;

    [$course, $cm] = get_course_and_cm_from_cmid($args['id']);
    if (!can_access_course($course, null, '', true) || !$cm->uservisible) {
        throw new require_login_exception('Activity is not available');
    }

    $format = course_get_format($course);
    if (isset($args['pagesectionid'])) {
        $format->set_sectionid($args['pagesectionid']);
    } else if (isset($args['sr'])) {
        $format->set_sectionnum($args['sr']);
    }

    // Force to use snap renderer instead for core.
     $renderer = new \theme_snap\output\site_renderer($PAGE, null);

    $section = $cm->get_section_info();
    return $renderer->course_section_updated_cm_item($format, $section, $cm);
}

/**
 * Fragment API function to render course sections.
 * @param $args
 * @return string
 */
function theme_snap_output_fragment_section($args) {
    global $PAGE, $CFG;
    if (empty($args['courseid']) || $args['sectionid'] == '') {
        return '';
    }
    $course = get_course($args['courseid']);
    // core_get_fragment only checks access to the context the caller passed, and courseid is a
    // separate argument, so check access to this course here. Visibility of the section and its
    // activities is then handled by the format renderer, as on the course page.
    if (!can_access_course($course, null, '', true)) {
        throw new require_login_exception('Course is not available');
    }
    $PAGE->set_context(\context_course::instance($course->id));
    $format = course_get_format($course);
    $formatname = $format->get_format();
    if ($formatname !== 'weeks' && $formatname !== 'topics' && $formatname !== 'tiles') {
        return $formatname;
    }
    $formatrenderer = $format->get_renderer($PAGE);
    $modinfo = get_fast_modinfo($course);
    $section = $modinfo->get_section_info_by_id($args['sectionid']);
    // Add validation for Empty section id. To avoid PHP errors
    if (!$section) {
        return '';
    }
    $current_section_num = $section->sectionnum;
    $format->set_sectionnum($current_section_num);

    $maxbytes = get_max_upload_file_size($CFG->maxbytes, $course->maxbytes);
    if (has_capability('moodle/course:ignorefilesizelimits', $PAGE->context)) {
        $maxbytes = 0;
    }
    $PAGE->requires->js('/course/dndupload.js');
    $vars = array(
        array('courseid' => $course->id,
            'maxbytes' => $maxbytes,
            'showstatus' => false)
    );
    $PAGE->requires->js_call_amd('theme_snap/dndupload-lazy', 'init', $vars);

    // Create the renderable class.
    $sectionclass = "core_courseformat\output\local\content";
    $sectionrenderable = new $sectionclass($format, $section);

    // Render the HTML of the section.
    $html = $formatrenderer->render($sectionrenderable);

    return $html;
}

/**
 * Fragment API function to render the contents editor of the "Add new section" form.
 *
 * Loaded when the form is first shown so the YUI2-based file picker is not initialised on every course page.
 *
 * @param array $args The fragment arguments: context (course context) and draftitemid.
 * @return string
 */
function theme_snap_output_fragment_new_section_editor($args): string {
    global $CFG, $PAGE;
    require_once($CFG->dirroot . '/repository/lib.php');

    $context = $args['context'];
    if (!$context instanceof context_course) {
        throw new \core\exception\coding_exception('The new section editor needs a course context');
    }
    require_capability('moodle/course:update', $context);

    // The form itself is only rendered on topics and weeks course pages, but new_section_editor() comes from
    // format_section_trait and does not depend on the course format: any Snap renderer using the trait gives the
    // same output. The site renderer is used, as it is the one that does not need the course format to be resolved.
    $renderer = new \theme_snap\output\site_renderer($PAGE, null);
    return $renderer->new_section_editor($context, clean_param($args['draftitemid'], PARAM_INT));
}

function theme_snap_course_module_background_deletion_recommended() {
    // Check if recyclebin is installed.
    $toolplugins = core_plugin_manager::instance()->get_installed_plugins("tool");
    foreach ($toolplugins as $name => $version) {
        if ($name == 'recyclebin') {
            if (\tool_recyclebin\course_bin::is_enabled()) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Serves the H5P Custom CSS.
 *
 * @param type $filename The filename.
 * @param type $hvcustomcss The custom css if exists.
 */
function theme_snap_serve_hvp_css($filename, $hvpcustomcss=false) {
    global $CFG;
    // For min_enable_zlib_compression.
    require_once($CFG->dirroot.'/lib/configonlylib.php');

    if (!empty($hvpcustomcss)) {
        $hvptext = (string)$hvpcustomcss;
        $md5content = md5($hvptext);

        // One day only - the lifetime may get incremented.
        $days = 1;
        $lifetime = 60 * 60 * 24 * $days;

        header('HTTP/1.1 200 OK');
        header('Etag: "' . $md5content . '"');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $lifetime) . ' GMT');
        header('Pragma: ');
        header('Cache-Control: public, max-age=' . $lifetime);
        header('Accept-Ranges: none');
        header('Content-Type: text/css; charset=utf-8');
        if (!min_enable_zlib_compression()) {
            header('Content-Length: ' . strlen($hvptext));
        }

        echo $hvptext;
        die;
    }
}

function theme_snap_resize_bgimage_after_save() {
    if (!empty(get_config('theme_snap', 'loginbgimg'))) {
        $fs = get_file_storage();
        $files = $fs->get_area_files(\context_system::instance()->id, 'theme_snap', 'loginbgimg');
        foreach ($files as $file) {
            image::resize($file, false, 1280, 720);
            $file->delete();
        }
    }
}

/**
 * Print the buttons relating to course requests.
 * Copied from course/lib.php.
 * @param context $context current page context.
 * @deprecated since Moodle 4.0
 * @todo Final deprecation MDL-73976
 */
function snap_print_course_request_buttons($context) {
    global $CFG, $DB, $OUTPUT;
    if (empty($CFG->enablecourserequests)) {
        return;
    }
    if (course_request::can_request($context)) {
        // Print a button to request a new course.
        $params = [];
        if ($context instanceof context_coursecat) {
            $params['category'] = $context->instanceid;
        }
        echo $OUTPUT->single_button(new \core\url('/course/request.php', $params),
            get_string('requestcourse'), 'get');
    }
    // Print a button to manage pending requests.
    if (has_capability('moodle/site:approvecourse', $context)) {
        $disabled = !$DB->record_exists('course_request', array());
        echo $OUTPUT->single_button(new \core\url('/course/pending.php'), get_string('coursespending'),
            'get', array('disabled' => $disabled));
    }
}

/**
 * Get the current user preferences that are available
 *
 * @return array[]
 */
function theme_snap_user_preferences(): array {
    return [
        'snap-feeds-open' => [
            'type' => PARAM_BOOL,
            'null' => NULL_NOT_ALLOWED,
            'default' => false,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        'snap-message-drawer-open' => [
            'type' => PARAM_BOOL,
            'null' => NULL_NOT_ALLOWED,
            'default' => false,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        'snap_my_courses_year_user_preference' => [
            'type' => PARAM_ALPHANUM,
            'null' => NULL_NOT_ALLOWED,
            'default' => 'all',
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        'snap_my_courses_progress_user_preference' => [
            'type' => PARAM_ALPHANUM,
            'null' => NULL_NOT_ALLOWED,
            'default' => 'all',
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}

/**
 * Add checkbox to hide activity from Table of Contents in the activity form.
 *
 * @param moodleform_mod $formwrapper The form wrapper instance
 * @param MoodleQuickForm $mform The form instance
 *
 * @throws coding_exception
 */
function theme_snap_coursemodule_standard_elements(moodleform_mod $formwrapper, MoodleQuickForm $mform): void {
    global $CFG;

    if (!theme_snap_is_snap_based($CFG->theme)) {
        return;
    }
    // Snap-specific settings header.
    $mform->addElement('header', 'snap_toc_settings',get_string('snap_toc_settings', 'theme_snap'));

    // Checkbox to hide activity from the Table of Contents.
    $mform->addElement('advcheckbox', 'snap_hide_in_toc', get_string('hideintoc', 'theme_snap'));
    $mform->addHelpButton('snap_hide_in_toc', 'hideintoc', 'theme_snap');
    $mform->setType('snap_hide_in_toc', PARAM_BOOL);

    $mform->setDefault('snap_hide_in_toc', 0);
}

/**
 * Load existing value when editing a module.
 *
 * @param moodleform_mod $formwrapper The form wrapper instance
 * @param MoodleQuickForm $mform The form instance
 *
 * @throws dml_exception
 */
function theme_snap_coursemodule_definition_after_data(moodleform_mod $formwrapper, MoodleQuickForm $mform): void {
    global $CFG, $DB;

    if (!theme_snap_is_snap_based($CFG->theme)) {
        return;
    }

    // Only apply when editing an existing module.
    $cm = $formwrapper->get_coursemodule();
    if (!$cm || empty($cm->id)) {
        return;
    }

    // Check if the activity is hidden in TOC.
    $hidden = $DB->record_exists(
        'theme_snap_toc_hidden',
        ['cmid' => $cm->id]
    );

    if ($mform->elementExists('snap_hide_in_toc') && !$mform->isSubmitted()) {
        $mform->setDefault('snap_hide_in_toc', $hidden);
    }
}

/**
 * Save or delete the hide-in-TOC setting when a module is created or updated.
 *
 * @param stdClass $moduleinfo The module info object
 * @param stdClass $course The course object
 *
 * @return stdClass The moduleinfo object (unchanged)
 * @throws dml_exception
 */
function theme_snap_coursemodule_edit_post_actions(stdClass $moduleinfo, stdClass $course): stdClass {
    global $CFG, $DB;

    if (!theme_snap_is_snap_based($CFG->theme)) {
        return $moduleinfo;
    }

    $cmid = $moduleinfo->coursemodule ?? 0;
    if (!$cmid) {
        return $moduleinfo;
    }

    if (!empty($moduleinfo->snap_hide_in_toc)) {

        if (!$DB->record_exists('theme_snap_toc_hidden', ['cmid' => $cmid])) {
            $DB->insert_record('theme_snap_toc_hidden', [
                'cmid'        => $cmid,
                'timecreated' => time(),
            ]);
        }

    } else {
        $DB->delete_records('theme_snap_toc_hidden', ['cmid' => $cmid]);
    }

    return $moduleinfo;
}
